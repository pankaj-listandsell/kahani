<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EdgeTtsService;
use App\Services\FreeTtsService;
use App\Services\GeminiTtsService;
use App\Support\GeminiClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EdgeTtsFallbackTest extends TestCase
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
            $table->string('role')->default('admin');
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

    private function admin(): User
    {
        return User::create([
            'name'     => 'Admin',
            'email'    => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role'     => 'admin',
        ]);
    }

    public function test_edge_tts_service_resolves_languages_personas_and_gender_hints(): void
    {
        $edge = new EdgeTtsService();

        $hiVeer = $edge->resolveProfile('hindi', 'veer', 'katha');
        $this->assertSame('hi-IN-MadhurNeural', $hiVeer['voice']);
        $this->assertSame('+6%', $hiVeer['rate']);

        $guMata = $edge->resolveProfile('gujarati', 'mata', 'katha');
        $this->assertSame('gu-IN-DhwaniNeural', $guMata['voice']);
        $this->assertSame('-5%', $guMata['rate']);

        $enMale = $edge->resolveProfile('english', null, 'rashifal', 'Fenrir');
        $this->assertSame('en-IN-PrabhatNeural', $enMale['voice']);

        $hiFemaleHint = $edge->resolveProfile('hindi', null, 'rashifal', 'Kore');
        $this->assertSame('hi-IN-SwaraNeural', $hiFemaleHint['voice']);
    }

    public function test_gemini_tts_falls_back_to_edge_before_google_translate_on_quota_limit(): void
    {
        Storage::fake('public');
        config()->set('services.gemini.key', 'AIzaSyFakeKeyForTesting12345');
        config()->set('services.tts.provider', 'auto');
        config()->set('services.tts.edge_fallback', true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        $fakePcm = str_repeat("\x01\x02", 24000); // 1 second @ 24kHz mono 16-bit
        $this->mock(EdgeTtsService::class, function ($mock) use ($fakePcm) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('fetchPcm')
                ->once()
                ->withArgs(fn ($text, $lang, $persona) => $lang === 'hindi' && $persona === 'pujari')
                ->andReturn($fakePcm);
        });

        $this->mock(FreeTtsService::class, function ($mock) {
            $mock->shouldNotReceive('fetchPcm');
        });

        $tts = app(GeminiTtsService::class);
        $res = $tts->speak('ॐ नमः शिवाय।', null, 'rashifal', 'hindi', 'pujari');

        $this->assertEqualsWithDelta(1.0, $res['seconds'], 0.01);
        $this->assertSame('edge', $tts->engineOf($res['path']));
        Storage::disk('public')->assertExists($res['path']);
        Storage::disk('public')->assertMissing($res['path'] . '.free');
    }

    public function test_settings_edge_provider_mode_skips_gemini_and_works_without_gemini_keys(): void
    {
        Storage::fake('public');
        $user = $this->admin();

        config()->set('services.gemini.key', '');
        config()->set('services.gemini.keys', '');

        $this->actingAs($user)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Microsoft Edge Neural TTS');

        $this->actingAs($user)
            ->put(route('admin.settings.ttsprovider'), ['tts_provider' => 'edge'])
            ->assertRedirect();

        Http::fake(); // zero Gemini HTTP requests allowed

        $fakePcm = str_repeat("\x03\x04", 12000);
        $this->mock(EdgeTtsService::class, function ($mock) use ($fakePcm) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('fetchPcm')->once()->andReturn($fakePcm);
        });

        $tts = app(GeminiTtsService::class);
        $res = GeminiClient::withUser($user->id, function () use ($tts) {
            $this->assertTrue($tts->isConfigured());
            return $tts->speak('આજનું રાશિફળ શુભ છે.', null, 'rashifal', 'gujarati', 'sutradhar');
        });

        $this->assertEqualsWithDelta(0.5, $res['seconds'], 0.01);
        $this->assertSame('edge', $tts->engineOf($res['path']));
        Http::assertNothingSent();
    }

    public function test_edge_default_never_falls_back_to_gemini_or_blames_gemini_when_edge_unavailable(): void
    {
        config()->set('services.gemini.key', 'AIzaSyFakeKeyForTesting12345');
        config()->set('services.tts.provider', 'edge');
        Http::fake();

        $this->mock(EdgeTtsService::class, function ($mock) {
            $mock->shouldReceive('isAvailable')->andReturn(false);
            $mock->shouldReceive('unavailableReason')->andReturn('server par Node.js aur `npm install` (msedge-tts package) install nahi hai');
        });

        $tts = app(GeminiTtsService::class);
        $this->assertFalse($tts->isConfigured());

        try {
            $tts->speak('नमस्ते दुनिया।', null, 'rashifal', 'hindi');
            $this->fail('Expected RuntimeException when Edge TTS unavailable');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Edge Neural TTS ready nahi hai', $e->getMessage());
            $this->assertStringNotContainsString('Gemini API key set nahi', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    /** Windows par Node bina SystemRoot ke start hote hi crash hota hai — `php artisan serve` me PHP use khud nahi deta. */
    public function test_node_gets_windows_system_root_even_when_php_does_not_pass_it(): void
    {
        $edge = new EdgeTtsService();

        $this->assertSame([], $edge->nodeEnv('Linux'));
        $this->assertNotEmpty($edge->nodeEnv('Windows')['SystemRoot']);

        Storage::fake('public');
        Process::fake(); // nakli process koi audio nahi banata, isliye fetchPcm error dega — yahan sirf env dekhna hai

        try {
            $edge->fetchPcm('नमस्ते');
            $this->fail('Nakli process se audio nahi banna chahiye tha');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Edge TTS fail', $e->getMessage());
        }

        Process::assertRan(fn ($process) => $process->environment === $edge->nodeEnv());
    }
}
