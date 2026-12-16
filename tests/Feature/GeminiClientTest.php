<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\GeminiClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GeminiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        URL::forceRootUrl('http://localhost');

        Schema::dropIfExists('settings');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('user');
            $table->json('menus')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });
    }

    public function test_uses_env_keys_when_user_has_no_saved_keys(): void
    {
        config()->set('services.gemini.key', 'env-key-1, env-key-2');
        config()->set('services.gemini.keys', "env-key-2\nenv-key-3");

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->assertSame(['env-key-1', 'env-key-2', 'env-key-3'], GeminiClient::keys());
        $this->assertSame('env', GeminiClient::source());
        $this->assertTrue(GeminiClient::hasKeys());
    }

    public function test_user_settings_keys_override_env_and_fallback_when_cleared(): void
    {
        config()->set('services.gemini.key', 'env-fallback-key');

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put('/admin/settings/gemini-keys', [
            'gemini_api_key' => "AIzaUserKeyOne111, AIzaUserKeyTwo222\nAIzaUserKeyOne111",
        ])->assertRedirect();

        $this->assertSame(['AIzaUserKeyOne111', 'AIzaUserKeyTwo222'], GeminiClient::keys());
        $this->assertSame('user', GeminiClient::source());

        // DB me encrypted store hona chahiye
        $rawRow = Setting::where('user_id', $user->id)->where('key', 'gemini_api_key')->first();
        $this->assertNotNull($rawRow);
        $this->assertStringNotContainsString('AIzaUserKeyOne111', (string) $rawRow->value);

        // Settings page HTML me raw key kabhi expose na ho, sirf masked dikhe
        $page = $this->get('/admin/settings');
        $page->assertOk();
        $page->assertDontSee('AIzaUserKeyOne111');
        $page->assertSee('AIzaUs…e111');

        // Clear karne par wapas .env use ho
        $this->put('/admin/settings/gemini-keys', ['clear' => '1'])->assertRedirect();
        $this->assertSame(['env-fallback-key'], GeminiClient::keys());
        $this->assertSame('env', GeminiClient::source());
    }

    public function test_rotates_to_next_key_on_429_and_skips_cooled_down_key_on_next_call(): void
    {
        config()->set('services.gemini.key', 'key-1,key-2,key-3');

        $seenKeys = [];
        Http::fake(function (Request $request) use (&$seenKeys) {
            $key = $request->header('x-goog-api-key')[0] ?? '';
            $seenKeys[] = $key;

            if ($key === 'key-1') {
                return Http::response(['error' => ['message' => 'Quota exceeded']], 429);
            }

            return Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'ok from ' . $key]]],
                ]],
            ], 200);
        });

        // Pehli call: key-1 par 429 → turant key-2 try hogi aur succeed hogi
        $res1 = GeminiClient::generateContent(
            ['gemini-2.5-flash'],
            ['contents' => [['parts' => [['text' => 'hi']]]]],
        );
        $this->assertSame('ok from key-2', $res1->json('candidates.0.content.parts.0.text'));
        $this->assertSame(['key-1', 'key-2'], $seenKeys);

        // Agli call: key-1 cooldown me hai, isliye seedha key-2 chalegi (key-1 waste nahi hogi)
        $seenKeys = [];
        $res2 = GeminiClient::generateContent(
            ['gemini-2.5-flash'],
            ['contents' => [['parts' => [['text' => 'hi again']]]]],
        );
        $this->assertSame('ok from key-2', $res2->json('candidates.0.content.parts.0.text'));
        $this->assertSame(['key-2'], $seenKeys);
    }

    public function test_rotates_on_403_invalid_key_and_switches_model_on_non_key_400(): void
    {
        config()->set('services.gemini.key', 'bad-key,good-key');

        $calls = [];
        Http::fake(function (Request $request) use (&$calls) {
            $key = $request->header('x-goog-api-key')[0] ?? '';
            $url = $request->url();
            $calls[] = [$url, $key];

            if ($key === 'bad-key') {
                return Http::response(['error' => ['message' => 'API key invalid']], 403);
            }

            if (str_contains($url, 'gemini-2.5-flash')) {
                return Http::response(['error' => ['message' => 'Unsupported schema']], 400);
            }

            return Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'fallback model ok']]],
                ]],
            ], 200);
        });

        $res = GeminiClient::generateContent(
            ['gemini-2.5-flash', 'gemini-2.0-flash'],
            ['contents' => [['parts' => [['text' => 'hi']]]]],
        );

        $this->assertSame('fallback model ok', $res->json('candidates.0.content.parts.0.text'));
        // bad-key globally cooldown me gayi, isliye gemini-2.0-flash par seedha good-key use hui
        $this->assertCount(3, $calls);
        $this->assertSame('good-key', $calls[2][1]);
    }

    public function test_retired_model_tries_next_key_and_timeout_or_busy_moves_to_next_model(): void
    {
        config()->set('services.gemini.key', 'new-key,old-key');
        $payload = ['contents' => [['parts' => [['text' => 'hi']]]]];
        $calls = [];

        Http::fake(function (Request $request) use (&$calls) {
            $key = $request->header('x-goog-api-key')[0] ?? '';
            preg_match('#models/([^:]+):#', $request->url(), $m);
            $calls[] = $m[1] . '|' . $key;

            return match (true) {
                $m[1] === 'slow' => throw new \Illuminate\Http\Client\ConnectionException('timed out'),
                $m[1] === 'busy' => Http::response(['error' => ['message' => 'high demand']], 503),
                $m[1] === 'retired' && $key === 'new-key' => Http::response(['error' => ['message' => 'no longer available to new users']], 404),
                default => Http::response(['candidates' => [['content' => ['parts' => [['text' => $m[1] . ' ok']]]]]], 200),
            };
        });

        // 404 → agli key; doosri baar band key par call waste nahi
        GeminiClient::generateContent(['retired'], $payload);
        GeminiClient::generateContent(['retired'], $payload);
        $this->assertSame(['retired|new-key', 'retired|old-key', 'retired|old-key'], $calls);

        // timeout / 503 → agla model
        $res = GeminiClient::generateContent(['slow', 'busy', 'good'], $payload, 60, ['retry503' => false]);
        $this->assertSame('good ok', $res->json('candidates.0.content.parts.0.text'));
    }

    public function test_with_user_scopes_keys_in_background_context(): void
    {
        config()->set('services.gemini.key', 'env-key');
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();
        Setting::putFor($u1->id, 'gemini_api_key', 'u1-key');

        $this->assertSame(['env-key'], GeminiClient::keys());

        $insideU1 = GeminiClient::withUser($u1->id, fn () => GeminiClient::keys());
        $insideU2 = GeminiClient::withUser($u2->id, fn () => GeminiClient::keys());

        $this->assertSame(['u1-key'], $insideU1);
        $this->assertSame(['env-key'], $insideU2);
        $this->assertSame(['env-key'], GeminiClient::keys());
    }

    public function test_skips_deprecated_404_model_and_caches_it_across_calls(): void
    {
        config()->set('services.gemini.key', 'env-key');

        $seenUrls = [];
        Http::fake(function (Request $request) use (&$seenUrls) {
            $seenUrls[] = $request->url();
            if (str_contains($request->url(), 'gemini-2.5-flash')) {
                return Http::response(['error' => ['message' => 'This model models/gemini-2.5-flash is no longer available to new users.']], 404);
            }

            return Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'live-3.5-ok']]]]],
            ], 200);
        });

        $res1 = GeminiClient::generateContent(['gemini-2.5-flash', 'gemini-3.5-flash'], ['contents' => []]);
        $this->assertSame('live-3.5-ok', $res1->json('candidates.0.content.parts.0.text'));
        $this->assertCount(2, $seenUrls);

        // Agli call me deprecated 404 model skip hona chahiye (seedha live model)
        $seenUrls = [];
        $res2 = GeminiClient::generateContent(['gemini-2.5-flash', 'gemini-3.5-flash'], ['contents' => []]);
        $this->assertSame('live-3.5-ok', $res2->json('candidates.0.content.parts.0.text'));
        $this->assertCount(1, $seenUrls);
        $this->assertStringContainsString('gemini-3.5-flash', $seenUrls[0]);
    }
}
