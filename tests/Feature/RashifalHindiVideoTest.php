<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RashifalLongAiService;
use App\Services\ViralStudioAiService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * 🇮🇳 Roz ka rashi video — Hindi ka apna engine (Long Rashifal wali animation + alag content).
 * Gujarati ka prompt aur engine jaisa tha waisa hi rehna chahiye.
 */
class RashifalHindiVideoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        URL::forceRootUrl('http://localhost');
        config(['services.gemini.key' => 'test-key', 'services.gemini.keys' => '']);

        foreach (['part_cards', 'parts', 'stories', 'settings', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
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
            $table->longText('text')->nullable();
            $table->text('ig_caption')->nullable();
            $table->timestamps();
        });
    }

    private function adminUser(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret'), 'role' => 'admin']);
    }

    private const SIGNS = ['Mesh', 'Vrishabh', 'Mithun', 'Kark', 'Simha', 'Kanya', 'Tula', 'Vrishchik', 'Dhanu', 'Makar', 'Kumbh', 'Meen'];

    /**
     * Gemini ka nakli jawab. Mukhya rashifal (12 rashi, bina video line ke) alag; Hindi video ki lines ka jawab $video
     * (null = 12 rashi ki seedhi lines, false = call fail). Bheje gaye prompt: $prompts['main' | 'video' | 'filter'].
     */
    private function fakeGemini(array &$prompts, array|false|null $video = null): void
    {
        $items = array_map(fn ($s) => ['rashi' => $s, 'prediction' => "{$s} का दिन अच्छा है", 'short' => 'आज धैर्य रखें', 'dont' => 'बहस न करें'], self::SIGNS);
        $video ??= array_map(fn ($s) => ['rashi' => $s, 'hook' => "{$s} वालों, आज रुकिए", 'grah' => "{$s} के लिए चंद्र", 'money' => 'खर्च संभालें', 'warning' => 'जल्दबाज़ी न करें'], self::SIGNS);
        $reply = fn ($data) => Http::response(['candidates' => [[
            'finishReason' => 'STOP',
            'content'      => ['parts' => [['text' => json_encode($data, JSON_UNESCAPED_UNICODE)]]],
        ]]]);
        Http::fake(function ($request) use (&$prompts, $items, $video, $reply) {
            $prompt = (string) data_get($request->data(), 'contents.0.parts.0.text');
            if (str_contains($prompt, 'spoken lines of 12 short horoscope videos')) {
                $prompts['video'][] = $prompt;

                return $video === false ? Http::response(['error' => ['message' => 'boom']], 500) : $reply($video);
            }
            if (str_contains($prompt, 'daily horoscope')) {
                $prompts['main'][] = $prompt;

                return $reply($items);
            }
            $prompts['filter'][] = $prompt;   // WordFilter ka apna call

            return $reply(new \stdClass);
        });
    }

    public function test_hindi_gets_video_lines_from_a_second_small_call_matched_to_hook_and_moon_house(): void
    {
        $prompts = [];
        $this->fakeGemini($prompts);

        $items = app(ViralStudioAiService::class)->generateRashifal('2026-12-27', 'hindi', '', 3);   // Chandra Kark me

        $this->assertCount(12, $items);
        $this->assertSame('Mesh वालों, आज रुकिए', $items[0]['hook']);
        $this->assertSame('Meen के लिए चंद्र', $items[11]['grah']);
        $this->assertSame('खर्च संभालें', $items[5]['money']);
        $this->assertSame('जल्दबाज़ी न करें', $items[5]['warning']);
        $this->assertSame('Mesh का दिन अच्छा है', $items[0]['prediction']);   // mukhya jawab waisa hi

        // Mukhya prompt Hindi ke liye bhi pehle jaisa: video ki lines usme nahi
        $this->assertCount(1, $prompts['main']);
        $this->assertStringNotContainsString('`hook`', $prompts['main'][0]);
        $this->assertStringEndsWith('`do`, `dont`, `upay`.', $prompts['main'][0]);

        $this->assertCount(1, $prompts['video']);
        $prompt = $prompts['video'][0];
        $this->assertStringContainsString('Sunday, 27 December 2026', $prompt);
        // Mesh ke liye Chandra (Kark) 4th bhaav; 27 Dec 2026 ko Mesh ka hook = pehla andaaz (video ka "slam" drishya)
        $this->assertStringContainsString('1. Mesh: the Moon is in house 4; hook style = ' . RashifalLongAiService::HOOK_STYLES[0] . "\n   reading: Mesh का दिन अच्छा है", $prompt);
        $this->assertStringContainsString('2. Vrishabh: the Moon is in house 3; hook style = ' . RashifalLongAiService::HOOK_STYLES[1], $prompt);
        $this->assertStringContainsString('4. Kark: the Moon is in house 1; hook style = ' . RashifalLongAiService::HOOK_STYLES[3], $prompt);
        $this->assertStringContainsString('with keys: `rashi`, `hook`, `grah`, `money`, `warning`.', $prompt);
    }

    public function test_hindi_video_lines_skip_moon_when_unknown_or_new_year_special(): void
    {
        $prompts = [];
        $this->fakeGemini($prompts);
        $ai = app(ViralStudioAiService::class);

        $noMoon = $ai->generateRashifal('2026-12-27', 'hindi', '', null);
        $newYear = $ai->generateRashifal('2026-12-27', 'hindi', 'navu_varsh', 3);

        $this->assertCount(2, $prompts['video']);
        foreach ($prompts['video'] as $prompt) {
            $this->assertStringContainsString('- `hook`:', $prompt);
            $this->assertStringNotContainsString('`grah`', $prompt);
            $this->assertStringNotContainsString('the Moon is in house', $prompt);
            $this->assertStringContainsString('1. Mesh: hook style = ', $prompt);
        }
        foreach ([$noMoon, $newYear] as $items) {
            $this->assertSame('Mesh वालों, आज रुकिए', $items[0]['hook']);
            $this->assertArrayNotHasKey('grah', $items[0]);   // AI ne bhej bhi di ho to nahi li jaati
        }
    }

    public function test_hindi_video_lines_are_matched_by_sign_even_when_ai_reorders_or_wraps_them(): void
    {
        $prompts = [];
        $lines = array_map(fn ($s) => ['rashi' => strtoupper($s) . ' ', 'hook' => "  {$s}  का\nहुक ", 'money' => '', 'warning' => 'रुकें'], array_reverse(self::SIGNS));
        $this->fakeGemini($prompts, ['signs' => $lines]);

        $items = app(ViralStudioAiService::class)->generateRashifal('2026-12-27', 'hindi', '', 3);

        $this->assertSame('Mesh', $items[0]['rashi']);
        $this->assertSame('Mesh का हुक', $items[0]['hook']);       // ulte kram ke bawajood sahi rashi, faltu jagah saaf
        $this->assertSame('Meen का हुक', $items[11]['hook']);
        $this->assertArrayNotHasKey('money', $items[0]);            // khaali line nahi jodi jaati
        $this->assertSame('रुकें', $items[3]['warning']);
    }

    public function test_rashifal_is_still_written_when_the_video_lines_call_fails(): void
    {
        $prompts = [];
        $this->fakeGemini($prompts, false);

        $items = app(ViralStudioAiService::class)->generateRashifal('2026-12-27', 'hindi', '', 3);

        $this->assertCount(12, $items);
        $this->assertNotEmpty($prompts['video']);
        $this->assertSame('Mesh का दिन अच्छा है', $items[0]['prediction']);
        $this->assertSame('आज धैर्य रखें', $items[0]['short']);   // video ka hook isi se ban jaata hai
        $this->assertArrayNotHasKey('hook', $items[0]);
    }

    public function test_gujarati_prompt_is_unchanged_and_makes_no_extra_call(): void
    {
        $prompts = [];
        $this->fakeGemini($prompts);

        $items = app(ViralStudioAiService::class)->generateRashifal('2026-12-27', 'gujarati', '', 3);

        $this->assertArrayNotHasKey('video', $prompts);
        $this->assertArrayNotHasKey('hook', $items[0]);
        $prompt = $prompts['main'][0];
        foreach (['`hook`', '`money`', '`warning`', '`grah`', 'hook style'] as $hindiOnly) {
            $this->assertStringNotContainsString($hindiOnly, $prompt);
        }
        $this->assertStringContainsString("paid puja.\n\nReturn ONLY a raw JSON array of 12 objects with keys: `rashi`, `prediction`", $prompt);
        $this->assertStringEndsWith('`do`, `dont`, `upay`.', $prompt);
    }

    public function test_video_serial_changes_design_per_sign_and_per_day(): void
    {
        // View ka serial() (rashifal/_hindi_engine) yahi hisaab karta hai: 1 Jan 2026 se din × 12 + rashi
        $this->assertSame(5, ViralStudioAiService::rashiVideoSerial('2026-01-01', 5));
        $this->assertSame(4320, ViralStudioAiService::rashiVideoSerial('2026-12-27', 0));
        $this->assertSame(4343, ViralStudioAiService::rashiVideoSerial('2026-12-28', 11));
        $this->assertSame(2, ViralStudioAiService::rashiVideoSerial('2025-06-01', 2));   // pehle ki tareekh: 0 se neeche nahi

        $engine = file_get_contents(resource_path('views/admin/rashifal/_hindi_engine.blade.php'));
        $this->assertStringContainsString('const EPOCH = Date.UTC(2026, 0, 1);', $engine);
        $this->assertStringContainsString('* 12 + (parseInt(idx, 10) || 0)', $engine);

        // Ek din me 6 hook ke andaaz 2-2 rashi ko; agle din har rashi ka andaaz badal jaata hai
        $day = fn (string $d) => array_map(fn ($i) => RashifalLongAiService::hookIndex(ViralStudioAiService::rashiVideoSerial($d, $i)), range(0, 11));
        $this->assertSame([0, 1, 2, 3, 4, 5, 0, 1, 2, 3, 4, 5], $day('2026-12-27'));
        $this->assertSame([1, 2, 3, 4, 5, 0, 1, 2, 3, 4, 5, 0], $day('2026-12-28'));
    }

    public function test_generate_sends_slow_planets_for_the_hindi_video_art(): void
    {
        $prompts = [];
        $this->fakeGemini($prompts);

        $res = $this->actingAs($this->adminUser())->postJson(route('admin.rashifal.generate'), ['date' => '2026-12-27', 'language' => 'hindi']);

        $res->assertOk()->assertJsonPath('ok', true)->assertJsonCount(12, 'items');
        $this->assertSame(['shani' => 11, 'guru' => 4, 'rahu' => 9, 'ketu' => 3], $res->json('panchang.planets'));
        $this->assertIsInt($res->json('panchang.chandra'));
        $this->assertStringContainsString('hook style = ', $prompts['video'][0]);
        $this->assertSame('Mesh वालों, आज रुकिए', $res->json('items.0.hook'));

        // Tay samay ke bahar grah nahi — khaali object (array nahi), page isi par bharosa karta hai
        $old = $this->actingAs(User::first())->postJson(route('admin.rashifal.generate'), ['date' => '2026-11-01', 'language' => 'gujarati']);
        $old->assertOk();
        $this->assertStringContainsString('"planets":{}', $old->getContent());
    }

    public function test_rashifal_page_loads_hindi_engine_next_to_the_old_one(): void
    {
        $res = $this->actingAs($this->adminUser())->get(route('admin.rashifal.index'));

        $res->assertOk();
        $res->assertSee('window.RashifalVideo = (function', false);        // Gujarati / baaki bhasha ka engine jaisa tha
        $res->assertSee('window.RashifalVideoHindi = (function', false);
        $res->assertSee('window.LongRashifal = (function', false);         // Long Rashifal ki animation yahin se
        $res->assertSee("(lang === 'hindi' && window.RashifalVideoHindi) || window.RashifalVideo", false);
        $res->assertSee('id="hindiLookHint"', false);
        $res->assertSee('dateIso: itemsDate, panchang: itemsPanchang', false);
        // 🎣 Hindi: hook card ke upar dikhta hai aur video ki 4 lines "Edit" me badli ja sakti hain
        $res->assertSee('class="hook-line hidden', false);
        foreach (["['hook', '🎣 Video ka hook — pehli line'", "['grah', '🌙 Video: Chandra kahan hai'", "['money', '💰 Video: paisa'", "['warning', '⚠️ Video: saavdhani'"] as $field) {
            $res->assertSee($field, false);
        }
        $res->assertSee('(hindiVideo() ? [...VIDEO_FIELDS, ...FIELDS] : FIELDS)', false);   // baaki bhasha me Edit pehle jaisa
        // Page ke kisi bhi <script> me Blade ka adhoora tag na reh jaye
        $this->assertStringNotContainsString('@include(', $res->getContent());
    }
}
