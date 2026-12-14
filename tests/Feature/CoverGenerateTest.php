<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\InstagramService;
use App\Support\PrebuiltReel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CoverGenerateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        URL::forceRootUrl('http://localhost');

        Schema::dropIfExists('part_cards');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('stories');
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

        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('source_url')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('status')->default('draft');
            $table->string('type')->default('story');
            $table->string('category')->nullable();
            $table->string('language')->default('hindi');
            $table->string('tts_mode')->nullable();
            $table->string('tts_voice')->nullable();
            $table->json('platforms')->nullable();
            $table->timestamps();
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('part_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('image_path');
            $table->text('text')->nullable();
            $table->string('ig_status')->nullable();
            $table->string('yt_status')->nullable();
            $table->string('fb_status')->nullable();
            $table->timestamps();
        });
    }

    private function sampleJpegBytes(int $w = 1024, int $h = 1024): string
    {
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, 180, 90, 40);
        imagefill($im, 0, 0, $bg);
        ob_start();
        imagejpeg($im, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    public function test_generates_9_by_16_cover_via_cloudflare_using_user_settings_and_cleans_old_cover(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/old-cover.jpg', 'old');

        config()->set('services.gemini.key', null);
        config()->set('services.cloudflare.account_id', 'env-acc');
        config()->set('services.cloudflare.token', 'env-tok');

        $user = User::factory()->create();
        $this->actingAs($user);

        // Save per-user Cloudflare credentials
        $this->put('/admin/settings/cloudflare', [
            'cf_account_id' => 'user-acc-123456',
            'cf_api_token'  => 'user-tok-secret-999',
        ])->assertRedirect();

        $rawTok = Setting::where('user_id', $user->id)->where('key', 'cf_api_token')->first();
        $this->assertNotNull($rawTok);
        $this->assertStringNotContainsString('user-tok-secret-999', (string) $rawTok->value);

        $story = Story::create([
            'user_id'     => $user->id,
            'title'       => 'Village Moon Night',
            'description' => 'An emotional village night',
            'cover_image' => 'covers/old-cover.jpg',
            'status'      => 'draft',
            'type'        => 'story',
        ]);

        $fakeImg = $this->sampleJpegBytes(1024, 1024);

        Http::fake(function (Request $request) use ($fakeImg) {
            $this->assertStringContainsString('/accounts/user-acc-123456/ai/run/', $request->url());
            $this->assertSame('Bearer user-tok-secret-999', $request->header('Authorization')[0] ?? '');

            return Http::response([
                'success' => true,
                'result'  => ['image' => base64_encode($fakeImg)],
            ], 200);
        });

        $res = $this->postJson("/admin/stories/{$story->slug}/cover/generate", [
            'prompt' => 'moonlit Indian village path with lantern',
        ]);

        $res->assertOk()->assertJson([
            'ok'       => true,
            'provider' => 'cloudflare',
        ]);

        $story->refresh();
        $this->assertNotSame('covers/old-cover.jpg', $story->cover_image);
        Storage::disk('public')->assertMissing('covers/old-cover.jpg');
        Storage::disk('public')->assertExists($story->cover_image);

        // Verify exact 720x1280 9:16 JPEG
        $saved = Storage::disk('public')->get($story->cover_image);
        $info  = getimagesizefromstring($saved);
        $this->assertSame(720, $info[0]);
        $this->assertSame(1280, $info[1]);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
    }

    public function test_falls_back_to_env_cloudflare_and_then_pollinations_when_cloudflare_fails(): void
    {
        Storage::fake('public');

        config()->set('services.gemini.key', null);
        config()->set('services.cloudflare.account_id', 'env-acc-999');
        config()->set('services.cloudflare.token', 'env-tok-999');

        $user = User::factory()->create();
        $this->actingAs($user);

        $story = Story::create([
            'user_id' => $user->id,
            'title'   => 'Rainy Evening',
            'status'  => 'draft',
            'type'    => 'story',
        ]);

        $fakeImg = $this->sampleJpegBytes(768, 1344);
        $seenUrls = [];

        Http::fake(function (Request $request) use ($fakeImg, &$seenUrls) {
            $seenUrls[] = $request->url();

            if (str_contains($request->url(), 'api.cloudflare.com')) {
                return Http::response(['errors' => [['message' => 'Daily neuron limit reached']]], 429);
            }

            return Http::response($fakeImg, 200, ['Content-Type' => 'image/jpeg']);
        });

        $res = $this->postJson("/admin/stories/{$story->slug}/cover/generate", []);

        $res->assertOk()->assertJson([
            'ok'       => true,
            'provider' => 'pollinations',
        ]);

        $this->assertStringContainsString('/accounts/env-acc-999/ai/run/', $seenUrls[0]);
        $this->assertStringContainsString('image.pollinations.ai/prompt/', $seenUrls[1]);
    }

    public function test_other_user_cannot_generate_cover(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $story = Story::create([
            'user_id' => $owner->id,
            'title'   => 'Private Story',
            'status'  => 'draft',
            'type'    => 'story',
        ]);

        $this->actingAs($other)
            ->postJson("/admin/stories/{$story->slug}/cover/generate", [])
            ->assertForbidden();
    }

    public function test_save_ai_reel_cover_uses_cloudflare(): void
    {
        Storage::fake('public');

        config()->set('services.gemini.key', null);
        config()->set('services.cloudflare.account_id', 'cf-acc');
        config()->set('services.cloudflare.token', 'cf-tok');

        $images  = app(\App\Services\ImageService::class);
        $aiBytes = $this->sampleJpegBytes(1024, 1024);

        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'success' => true,
                'result'  => ['image' => base64_encode($aiBytes)],
            ], 200),
        ]);

        $provider = $images->saveAiReelCover(
            'cards/vp-libra-hindi-1.jpg',
            'Libra Rashi Varshphal 2027',
            'Rank 2 lucky year',
            null,
            'CANVAS_FALLBACK',
            'varshphal',
        );

        $this->assertSame('cloudflare', $provider);
        Storage::disk('public')->assertExists('cards/vp-libra-hindi-1.jpg');
        $info = getimagesizefromstring(Storage::disk('public')->get('cards/vp-libra-hindi-1.jpg'));
        $this->assertSame(720, $info[0]);
        $this->assertSame(1280, $info[1]);
    }

    public function test_save_ai_reel_cover_falls_back_to_canvas_when_ai_fails(): void
    {
        Storage::fake('public');

        config()->set('services.gemini.key', null);
        config()->set('services.cloudflare.account_id', 'cf-acc');
        config()->set('services.cloudflare.token', 'cf-tok');

        $images = app(\App\Services\ImageService::class);

        Http::fake([
            'api.cloudflare.com/*'    => Http::response(['errors' => [['message' => 'Limit reached']]], 429),
            'image.pollinations.ai/*' => Http::response('rate limit', 429),
        ]);

        $fallbackProvider = $images->saveAiReelCover(
            'cards/vp-growth-1.jpg',
            'Instagram Reel Tip',
            'Turn on HD upload',
            null,
            'CANVAS_FALLBACK_BYTES',
            'growth',
        );

        $this->assertSame('canvas', $fallbackProvider);
        $this->assertSame('CANVAS_FALLBACK_BYTES', Storage::disk('public')->get('cards/vp-growth-1.jpg'));
    }

    public function test_story_cover_can_be_removed(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/story-c.jpg', 'img');

        $user = User::factory()->create();
        $story = Story::create([
            'user_id'     => $user->id,
            'title'       => 'Story With Cover',
            'cover_image' => 'covers/story-c.jpg',
            'status'      => 'draft',
            'type'        => 'story',
        ]);

        $this->actingAs($user)
            ->delete("/admin/stories/{$story->slug}/cover")
            ->assertRedirect();

        $story->refresh();
        $this->assertNull($story->cover_image);
        Storage::disk('public')->assertMissing('covers/story-c.jpg');
    }

    public function test_reel_card_cover_can_be_changed_uploaded_and_deleted_without_sending_cover_on_post(): void
    {
        Storage::fake('public');
        config()->set('services.gemini.key', null);
        config()->set('services.cloudflare.account_id', 'cf-acc');
        config()->set('services.cloudflare.token', 'cf-tok');

        $user = User::factory()->create();
        $this->actingAs($user);

        $story = Story::create([
            'user_id' => $user->id,
            'title'   => 'Varshphal 2027 Hindi',
            'status'  => 'published',
            'type'    => 'varshphal',
        ]);
        $part = Part::create(['story_id' => $story->id, 'sort_order' => 1, 'body' => 'Varshphal']);
        $card = PartCard::create([
            'part_id'    => $part->id,
            'sort_order' => 1,
            'image_path' => 'cards/vp-tula-hindi-test.jpg',
            'text'       => 'Tula Rashi 2027',
        ]);

        Storage::disk('public')->put('cards/vp-tula-hindi-test.mp4', 'FAKE_MP4');
        Storage::disk('public')->put('cards/vp-tula-hindi-test.jpg', 'OLD_COVER');

        // 1) Change via AI
        $aiImg = $this->sampleJpegBytes(1024, 1024);
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'success' => true,
                'result'  => ['image' => base64_encode($aiImg)],
            ], 200),
        ]);

        $this->postJson("/admin/cards/{$card->id}/cover/generate", ['prompt' => 'golden zodiac wheel'])
            ->assertOk()
            ->assertJson(['ok' => true, 'provider' => 'cloudflare']);

        Storage::disk('public')->assertExists('cards/vp-tula-hindi-test.jpg');
        $info = getimagesizefromstring(Storage::disk('public')->get('cards/vp-tula-hindi-test.jpg'));
        $this->assertSame(720, $info[0]);
        $this->assertSame(1280, $info[1]);

        // 2) Change via Upload
        $upload = UploadedFile::fake()->image('custom.png', 1000, 1000);
        $this->postJson("/admin/cards/{$card->id}/cover/upload", ['cover' => $upload])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $info2 = getimagesizefromstring(Storage::disk('public')->get('cards/vp-tula-hindi-test.jpg'));
        $this->assertSame(720, $info2[0]);
        $this->assertSame(1280, $info2[1]);

        // 3) Delete cover -> jpg removed, mp4 intact, coverUrlFor returns null (no cover sent on IG post!)
        $this->deleteJson("/admin/cards/{$card->id}/cover")
            ->assertOk()
            ->assertJson(['ok' => true, 'removed' => true]);

        Storage::disk('public')->assertMissing('cards/vp-tula-hindi-test.jpg');
        Storage::disk('public')->assertExists('cards/vp-tula-hindi-test.mp4');
        $this->assertTrue(PrebuiltReel::is($card->fresh()));

        $ig = new class extends InstagramService {
            public function exposedCoverUrl(PartCard $c): ?string
            {
                return $this->coverUrlFor($c);
            }
        };
        $this->assertNull($ig->exposedCoverUrl($card->fresh()));
    }

    public function test_save_video_frame_cover_extracts_1s_frame_without_calling_ai(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();

        $mp4Rel = 'cards/vp-demo-reel.mp4';
        $jpgRel = 'cards/vp-demo-reel.jpg';
        Storage::disk('public')->put($mp4Rel, str_repeat('MP4', 500));

        $frameJpg = $this->sampleJpegBytes(720, 1280);
        \Illuminate\Support\Facades\Process::fake(function ($process) use ($frameJpg) {
            $cmd = is_array($process->command) ? $process->command : explode(' ', (string) $process->command);
            $outPath = end($cmd);
            if ($outPath && str_ends_with($outPath, '.jpg')) {
                file_put_contents($outPath, $frameJpg);
            }

            return \Illuminate\Support\Facades\Process::result(exitCode: 0, output: 'ok');
        });

        $provider = app(\App\Services\ImageService::class)->saveVideoFrameCover($jpgRel, $mp4Rel, null, 1.0, 720, 1280);

        $this->assertSame('video_frame', $provider);
        Storage::disk('public')->assertExists($jpgRel);
        $info = getimagesizefromstring(Storage::disk('public')->get($jpgRel));
        $this->assertSame(720, $info[0]);
        $this->assertSame(1280, $info[1]);

        \Illuminate\Support\Facades\Process::assertRan(function ($process) {
            $cmd = implode(' ', is_array($process->command) ? $process->command : [$process->command]);

            return str_contains($cmd, '-ss 1.00') && str_contains($cmd, '-vframes 1');
        });
    }
}
