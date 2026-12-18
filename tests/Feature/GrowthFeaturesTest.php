<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CarouselController;
use App\Http\Controllers\Admin\CustomReelController;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\User;
use App\Services\CarouselAiService;
use App\Services\ExplainerReelAiService;
use App\Support\KhaasDin;
use App\Support\Menu;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GrowthFeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');

        foreach (['part_cards', 'parts', 'stories', 'asked_questions', 'settings', 'users'] as $tbl) {
            Schema::dropIfExists($tbl);
        }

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
            $table->string('image_path')->nullable();
            $table->string('answer_image_path')->nullable();
            $table->longText('text')->nullable();
            $table->longText('answer_text')->nullable();
            $table->text('ig_caption')->nullable();
            $table->string('ig_status')->nullable();
            $table->string('ig_media_id')->nullable();
            $table->timestamp('ig_posted_at')->nullable();
            $table->text('ig_error')->nullable();
            $table->string('yt_status')->nullable();
            $table->string('yt_video_id')->nullable();
            $table->timestamp('yt_posted_at')->nullable();
            $table->text('yt_error')->nullable();
            $table->text('yt_caption')->nullable();
            $table->string('fb_status')->nullable();
            $table->string('fb_post_id')->nullable();
            $table->timestamp('fb_posted_at')->nullable();
            $table->text('fb_error')->nullable();
            $table->timestamps();
        });

        Schema::create('asked_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('topic');
            $table->string('language', 20)->default('hindi');
            $table->text('question');
            $table->timestamps();
        });
    }

    private function makeUser(string $role, ?array $menus = null): User
    {
        return User::create([
            'name'     => ucfirst($role),
            'email'    => $role . '-' . uniqid() . '@test.local',
            'password' => bcrypt('secret123'),
            'role'     => $role,
            'menus'    => $menus,
        ]);
    }

    public function test_in_app_viral_explainer_reel_builder_generates_and_saves_to_vault(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');

        // Regular user cannot hit admin explainer endpoints
        $this->actingAs($user)
            ->postJson(route('admin.custom_reels.generate'), ['topic' => 'Shivling'])
            ->assertStatus(403);

        // Mock Gemini response for ExplainerReelAiService
        \Illuminate\Support\Facades\Cache::flush();
        config()->set('word_filter.ai', false);
        config()->set('services.gemini.key', 'test-key-123');
        config()->set('services.gemini.keys', '');
        config()->set('services.gemini.text_models', ['gemini-2.5-flash']);
        config()->set('services.gemini.video_models', ['gemini-2.5-flash']);
        $mockScript = json_encode([
            'title'        => 'शिवलिंग पर न चढ़ाएं ये 5 चीज़ें',
            'header_label' => '✦ शिव पुराण · पूजा नियम ✦',
            'cover_title'  => 'शिवलिंग पूजा 5 नियम',
            'cover_sub'    => '5वीं ग़लती हर कोई करता है!',
            'cover_cta'    => 'सही विकल्प देखें 👇',
            'caption'      => 'शिवलिंग पर कभी हल्दी व तांबे से दूध न चढ़ाएं 🔱',
            'hashtags'     => '#Mahadev #ShivPuran #HarHarMahadev',
            'beats'        => [
                ['badge' => 'नियम १', 'line1' => 'हल्दी *वर्जित* है', 'line2' => 'चंदन चढ़ाएं', 'say' => 'शिवलिंग पर कभी हल्दी नहीं चढ़ानी चाहिए, इसके बदले चंदन लगाएं।', 'deity' => 'shiv', 'prop' => 'shivling', 'alert' => 'forbidden'],
                ['badge' => 'नियम २', 'line1' => 'तुलसी *त्याज्य*', 'line2' => 'बेलपत्र चढ़ाएं', 'say' => 'तुलसी दल के स्थान पर महादेव को पावन बेलपत्र अर्पित करें।', 'deity' => 'shiv', 'prop' => 'durva', 'alert' => 'check'],
                ['badge' => 'नियम ३', 'line1' => 'शंख से जल *नहीं*', 'line2' => 'लोटे से जल', 'say' => 'शंखचूड़ कथा के कारण शंख से शिवलिंग पर जल नहीं चढ़ाते।', 'deity' => 'none', 'prop' => 'shankh', 'alert' => 'forbidden'],
                ['badge' => 'नियम ४', 'line1' => 'केतकी पुष्प *निषेध*', 'line2' => 'धतूरा अर्पित करें', 'say' => 'केतकी की जगह भगवान शिव को धतूरा या आक का फूल चढ़ाएं।', 'deity' => 'shiv', 'prop' => 'dhatura', 'alert' => 'check'],
            ],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => $mockScript]]]]],
            ], 200),
        ]);

        $genRes = $this->actingAs($admin)
            ->postJson(route('admin.custom_reels.generate'), [
                'youtube_url' => 'https://www.youtube.com/shorts/Symiy2kiQNw',   // sirf YouTube link se (topic/beats/theme nahi)
                'presenter'   => 'deity',
            ]);
        $genRes->assertOk()->assertJsonPath('ok', true);
        $this->assertContains($genRes->json('script.palette'), \App\Services\ExplainerReelAiService::PALETTES);   // theme apne aap
        $this->assertGreaterThanOrEqual(4, count($genRes->json('script.beats')));

        // Build animated reel into Vault (fake ffmpeg process creates output mp4 + fake image cover)
        $fakeImg = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($fakeImg, null, 90);
        $jpgBin = ob_get_clean();
        imagedestroy($fakeImg);
        $coverDataUrl = 'data:image/jpeg;base64,' . base64_encode($jpgBin);

        Process::fake(function ($process) {
            // Find the final output path (last argument before/as outAbs inside Storage)
            $cmd = is_array($process->command) ? $process->command : explode(' ', (string) $process->command);
            $outPath = end($cmd);
            if ($outPath && str_ends_with($outPath, '.mp4')) {
                @mkdir(dirname($outPath), 0777, true);
                file_put_contents($outPath, str_repeat('MP4DATA', 2000));
            }
            return Process::result(exitCode: 0, output: 'ok');
        });

        $buildRes = $this->actingAs($admin)->post(route('admin.custom_reels.build'), [
            'video'    => UploadedFile::fake()->create('raw.mp4', 100, 'video/mp4'),
            'cover'    => $coverDataUrl,
            'duration' => 30.5,
            'whooshes' => [5.0, 12.0],
            'title'    => 'शिवलिंग पूजा के 5 नियम',
            'caption'  => 'पूरी जानकारी देखें 🙏',
            'hashtags' => '#Mahadev #ShivPuran',
        ]);

        $buildRes->assertOk()->assertJsonPath('ok', true);
        $card = PartCard::find($buildRes->json('card'));
        $this->assertNotNull($card);
        $this->assertSame(CustomReelController::TYPE, $card->part->story->type);
        $this->assertStringContainsString('#Mahadev #ShivPuran', (string) $card->ig_caption);
    }

    public function test_festival_and_ekadashi_30_day_pregenerator_and_deity_mapping(): void
    {
        $today = Carbon::parse('2026-12-13');
        $window = KhaasDin::upcomingWindow(30, $today);

        $ids = array_column($window, 'id');
        // Verified Ekadashis, Pradosh & Chaturthi in Dec 2026 - Jan 2027 window must exist
        $this->assertContains('2026-12-20-mokshada-ekadashi-gita-jayanti', $ids);
        $this->assertContains('2026-12-21-soma-pradosh-vrat', $ids);
        $this->assertContains('2026-12-26-akhuratha-sankashti-chaturthi', $ids);
        $this->assertContains('2027-01-03-saphala-ekadashi', $ids);

        // Full 2D Deity animation mapping resolves cleanly for Ekadashi, Pradosh & Chaturthi
        $ekadashi = KhaasDin::display(KhaasDin::find('2027-01-03-saphala-ekadashi'), 'hindi');
        $this->assertSame('vishnu', $ekadashi['deity']);

        $pradosh = KhaasDin::display(KhaasDin::find('2026-12-21-soma-pradosh-vrat'), 'hindi');
        $this->assertSame('shiv', $pradosh['deity']);

        $chaturthi = KhaasDin::display(KhaasDin::find('2026-12-26-akhuratha-sankashti-chaturthi'), 'hindi');
        $this->assertSame('ganesh', $chaturthi['deity']);

        // Index exposes 30-day progress stats
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)
            ->get(route('admin.khaas_din.index'))
            ->assertOk()
            ->assertViewHas('window30', fn ($w) => ($w['total'] ?? 0) >= 6 && is_array($w['pendingIds']));
    }

    public function test_saveable_dharma_carousel_generates_stores_downloads_and_publishes_to_instagram(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');
        Setting::putFor($admin->id, 'ig_user_id', '17841400000000001');
        Setting::putFor($admin->id, 'ig_access_token', 'IGAA-test-ig-token');
        Setting::putFor($admin->id, 'ig_token_refreshed_at', now()->toIso8601String());
        Setting::putFor($admin->id, 'public_base_url', 'https://cdn.example.com');

        $this->assertSame('carousels', Menu::keyForRoute('admin.carousels.index'));

        // Mock Gemini carousel generation
        \Illuminate\Support\Facades\Cache::flush();
        config()->set('word_filter.ai', false);
        config()->set('services.gemini.key', 'test-key-123');
        config()->set('services.gemini.keys', '');
        config()->set('services.gemini.text_models', ['gemini-2.5-flash']);
        $mockCarousel = json_encode([
            'title'    => 'शिवलिंग पर न चढ़ाएं ये 5 चीज़ें',
            'caption'  => 'इस पोस्ट को सेव और शेयर करें 🔱',
            'hashtags' => '#Mahadev #Shivling #SaveForLater',
            'slides'   => [
                ['role' => 'cover', 'badge' => 'स्वाइप करें', 'title' => 'शिवलिंग पूजा *5 नियम*', 'body' => 'भूलकर भी न करें ये गलतियाँ', 'deity' => 'shiv', 'prop' => 'shivling', 'alert' => 'none', 'cite' => ''],
                ['role' => 'point', 'badge' => 'नियम ०१', 'title' => 'हल्दी *वर्जित*', 'body' => 'हल्दी की जगह चंदन अर्पित करें।', 'deity' => 'shiv', 'prop' => 'shivling', 'alert' => 'forbidden', 'cite' => ''],
                ['role' => 'point', 'badge' => 'नियम ०२', 'title' => 'तुलसी व *शंख*', 'body' => 'शंखचूड़ कथा के कारण बेलपत्र व जल चढ़ाएं।', 'deity' => 'shiv', 'prop' => 'shankh', 'alert' => 'forbidden', 'cite' => 'शिव पुराण 2.5.40.33'],
                ['role' => 'summary', 'badge' => 'सेव करें', 'title' => 'हर हर *महादेव*', 'body' => 'चंदन, बेलपत्र, जल व पीतल/चाँदी पात्र से दूध।', 'deity' => 'shiv', 'prop' => 'lotus', 'alert' => 'check', 'cite' => ''],
            ],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => $mockCarousel]]]]],
            ], 200),
            'cdn.example.com/*' => Http::response('', 200, [
                'Content-Type'   => 'image/jpeg',
                'Content-Length' => '1024',
            ]),
            'graph.instagram.com/*' => Http::sequence()
                ->push(['id' => 'child_1'], 200)
                ->push(['id' => 'child_2'], 200)
                ->push(['id' => 'child_3'], 200)
                ->push(['id' => 'parent_carousel_99'], 200)
                ->push(['status_code' => 'FINISHED'], 200)
                ->push(['id' => 'published_carousel_777'], 200),
        ]);

        // 1) Generate carousel AI slides
        $this->actingAs($admin)
            ->postJson(route('admin.carousels.generate'), ['topic' => 'शिवलिंग 5 नियम', 'slides' => 4])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(4, 'carousel.slides');

        // 2) Store 3 rendered base64 JPEG slides
        $im = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($im, null, 90);
        $jpgBin = ob_get_clean();
        imagedestroy($im);
        $dataUrl = 'data:image/jpeg;base64,' . base64_encode($jpgBin);

        $storeRes = $this->actingAs($admin)->postJson(route('admin.carousels.store'), [
            'title'    => 'शिवलिंग पर 5 नियम',
            'caption'  => 'सेव करें 🙏',
            'hashtags' => '#Mahadev',
            'slides'   => [$dataUrl, $dataUrl, $dataUrl],
        ]);
        $storeRes->assertOk()->assertJsonPath('ok', true);

        $card = PartCard::find($storeRes->json('card'));
        $slides = CarouselController::decodeSlides($card);
        $this->assertCount(3, $slides);
        foreach ($slides as $s) {
            Storage::disk('public')->assertExists($s);
        }

        // 3) Download individual slide
        $this->actingAs($admin)
            ->get(route('admin.carousels.download_slide', [$card, 1]))
            ->assertOk();

        // 4) Publish Carousel to Instagram via Graph API
        $this->actingAs($admin)
            ->post(route('admin.carousels.publish', $card))
            ->assertRedirect()
            ->assertSessionHas('success');

        $card->refresh();
        $this->assertSame('posted', $card->ig_status);
        $this->assertSame('published_carousel_777', $card->ig_media_id);

        // 5) Delete cleans up slide files
        $this->actingAs($admin)
            ->delete(route('admin.carousels.destroy', $card))
            ->assertRedirect();
        foreach ($slides as $s) {
            Storage::disk('public')->assertMissing($s);
        }
    }

    public function test_salah_card_reel_is_6_seconds_without_voice_and_adds_follow_cta(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');

        // 1) UI defaults to Animated Video for higher retention
        $this->actingAs($admin)
            ->get(route('admin.salah.index'))
            ->assertOk()
            ->assertSee('value="video" selected', false);

        // 2) Saving Salah cards (not video) sets tts_mode=music + natural Follow/Comment CTA in ig_caption
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $saveRes = $this->actingAs($admin)->postJson(route('admin.salah.save'), [
            'language' => 'hindi',
            'category' => 'Marriage',
            'cards'    => [[
                'order'    => 1,
                'text'     => 'सास-बहू के झगड़े में पति को क्या करना चाहिए?',
                'caption'  => 'आप इस स्थिति में क्या सलाह देंगे?',
                'hashtags' => '#Relationship #Family',
                'image'    => $png,
            ]],
        ])->assertOk()->assertJsonPath('ok', true);

        $card = PartCard::find($saveRes->json('cards.1'));
        $this->assertSame('music', $card->part->story->tts_mode);
        $this->assertStringContainsString('फॉलो करें', (string) $card->ig_caption);

        // 3) Purani collection (tts_mode=voice) par bhi card reel bina awaaz, 6 sec — Instagram + YouTube, dono studio
        config()->set('services.gemini.key', 'test-key-123');
        Http::fake();
        $ig = new class extends \App\Services\InstagramService {
            public function resolvedVoice(PartCard $c): ?array
            {
                $this->withAudioMode('voice');
                return $this->voiceFor($c);
            }
        };
        $yt = new class extends \App\Services\YoutubeService {
            public function resolvedVoice(PartCard $c): ?array
            {
                $this->withAudioMode('voice');
                return $this->voiceFor($c);
            }
        };
        foreach (['salah', 'romance'] as $type) {
            $card->part->story->update(['type' => $type, 'tts_mode' => 'voice']);
            $fresh = $card->fresh();
            $this->assertSame(6, $fresh->readingSeconds());
            $this->assertNull($ig->forUser($admin->id)->resolvedVoice($fresh));
            $this->assertNull($yt->forUser($admin->id)->resolvedVoice($fresh));
        }
        Http::assertNothingSent();

        // Baaki studios pehle jaise: 15-30 sec
        $card->part->story->update(['type' => 'shayari']);
        $this->assertSame(15, $card->fresh()->readingSeconds());
    }
}
