<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PartCard;
use App\Models\Story;
use App\Models\User;
use App\Services\GeminiTtsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** 🔯 Roj ka Rashifal video: 🐏 mascot + 🙏 din ke devta + 🎙 AI awaaz. */
class RashifalVideoVoiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        URL::forceRootUrl('http://localhost');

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
            $table->text('yt_caption')->nullable();
            $table->string('ig_status')->nullable();
            $table->string('fb_status')->nullable();
            $table->string('yt_status')->nullable();
            $table->timestamp('ig_posted_at')->nullable();
            $table->timestamp('fb_posted_at')->nullable();
            $table->timestamp('yt_posted_at')->nullable();
            $table->timestamps();
        });
    }

    private function adminUser(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('secret'), 'role' => 'admin']);
    }

    private function rashiCard(User $user): PartCard
    {
        $story = Story::create(['user_id' => $user->id, 'title' => 'आज का राशिफल', 'type' => 'rashifal', 'category' => '2026-12-12', 'language' => 'hindi', 'status' => 'published']);
        $part = Part::create(['story_id' => $story->id, 'sort_order' => 1, 'body' => 'Rashifal']);

        return PartCard::create(['part_id' => $part->id, 'sort_order' => 1, 'image_path' => 'cards/mesh.webp', 'text' => 'मेष']);
    }

    /** cardVideo ko bhejo; ffmpeg ka command lautao. */
    private function postVideo(PartCard $card, User $user, array $extra = []): array
    {
        Http::fake(['*' => Http::response('', 500)]);   // AI cover nahi — canvas wala cover
        $cmd = null;
        Process::fake(function ($process) use (&$cmd) {
            $c = $process->command;
            $out = end($c);
            @mkdir(dirname($out), 0777, true);
            file_put_contents($out, str_repeat('M', 15000));
            if (str_contains(implode(' ', array_map('strval', $c)), 'amix=')) {
                $cmd = $c;
            }

            return Process::result('ok');
        });
        $png = imagecreatetruecolor(1080, 1920);
        ob_start(); imagepng($png); $bytes = (string) ob_get_clean();

        $res = $this->actingAs($user)->post(route('admin.rashifal.card.video', $card), [
            'video'    => UploadedFile::fake()->create('rashi.mp4', 25, 'video/mp4'),
            'cover'    => 'data:image/png;base64,' . base64_encode($bytes),
            'duration' => 46.5,
            'pops'     => [20.1, 20.6],
            'whooshes' => [2.1, 5.4],
            'ding'     => 3.2,
        ] + $extra);

        return [$res, $cmd ? implode(' ', array_map('strval', $cmd)) : ''];
    }

    public function test_facebook_and_youtube_get_only_best_six_rashifal_videos(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $cards = array_map(fn ($o) => ['order' => $o, 'text' => "rashi {$o}", 'image' => $png], range(1, 12));

        $res = $this->actingAs($user)->postJson(route('admin.rashifal.save'), [
            'date' => '2026-12-12', 'language' => 'hindi', 'cards' => $cards, 'best' => [2, 5, 7, 8, 11, 12],
        ])->assertJson(['ok' => true]);

        $story = Story::findOrFail($res->json('collection'));
        $this->assertSame(['instagram', 'facebook', 'youtube'], $story->platforms);
        $all = PartCard::orderBy('sort_order')->get();
        $this->assertSame([2, 5, 7, 8, 11, 12], $all->whereNull('fb_status')->pluck('sort_order')->all());
        $this->assertSame([2, 5, 7, 8, 11, 12], $all->whereNull('yt_status')->pluck('sort_order')->all());
        $this->assertCount(12, $all->whereNull('ig_status'));

        $this->travelTo(\Carbon\Carbon::parse('2026-12-12 09:00'));
        $next = fn (string $p, string $col) => Story::nextRashifalCard($user->id, $p, $col)?->sort_order;
        $this->assertSame(1, $next('instagram', 'ig_status'));   // Instagram: saari 12
        $this->assertSame(2, $next('facebook', 'fb_status'));
        $this->assertSame(2, $next('youtube', 'yt_status'));

        // FB: 6 post ho gayi → 7mi nahi
        PartCard::whereNull('fb_status')->update(['fb_status' => 'posted']);
        $this->assertNull($next('facebook', 'fb_status'));

        // Juna save (bina best, sirf IG + FB): FB/YouTube par pehli 6 j
        $old = Story::create(['user_id' => $user->id, 'title' => 'old', 'slug' => 'old-r', 'type' => 'rashifal', 'category' => '2026-12-12', 'status' => 'published', 'platforms' => ['instagram', 'facebook']]);
        $part = Part::create(['story_id' => $old->id, 'sort_order' => 1, 'body' => 'R']);
        foreach (range(1, 12) as $o) {
            PartCard::create(['part_id' => $part->id, 'sort_order' => $o, 'image_path' => 'cards/x.webp', 'text' => "o{$o}"]);
        }
        PartCard::whereNull('yt_status')->update(['yt_status' => 'posted']);   // naya story YT par puru
        $oldCards = PartCard::where('part_id', $part->id)->orderBy('sort_order')->get();
        PartCard::whereIn('id', $oldCards->pluck('id'))->update(['yt_status' => null]);
        $this->assertSame($oldCards[0]->id, Story::nextRashifalCard($user->id, 'youtube', 'yt_status')?->id);
        PartCard::whereIn('id', $oldCards->take(6)->pluck('id'))->update(['yt_status' => 'posted']);
        $this->assertNull(Story::nextRashifalCard($user->id, 'youtube', 'yt_status'));

        // Card page: best 6 no nishaan
        $this->actingAs($user)->get(route('admin.rashifal.show', $story))->assertOk()->assertSee('🍀 FB + YT');
    }

    public function test_tomorrows_rashifal_posts_this_evening_after_advance_time(): void
    {
        $user = $this->adminUser();
        $mk = function (string $type, string $day, string $text) use ($user) {
            $story = Story::create(['user_id' => $user->id, 'title' => $text, 'slug' => $type . '-' . $day, 'type' => $type, 'category' => $day, 'language' => 'hindi', 'status' => 'published']);
            $part = Part::create(['story_id' => $story->id, 'sort_order' => 1, 'body' => 'Rashifal']);

            return PartCard::create(['part_id' => $part->id, 'sort_order' => 1, 'image_path' => 'cards/x.webp', 'text' => $text]);
        };
        $today = $mk('rashifal', '2026-12-12', 'aaj');
        $tomorrow = $mk('rashifal', '2026-12-13', 'kal');
        $mk('panchang', '2026-12-13', 'kal panchang');   // panchang hamesha usi din

        // Setting nahi: pehle jaisa — sirf aaj ka
        $this->travelTo(\Carbon\Carbon::parse('2026-12-12 19:00'));
        $today->update(['ig_status' => 'posted']);
        $this->assertNull(Story::nextRashifalCard($user->id, 'instagram', 'ig_status'));

        // Saanj 18:00 thi kal nu — 17:59 par nahi, 18:00 par haan
        $this->actingAs($user)->postJson(route('admin.rashifal.advance'), ['from' => '18:00'])->assertJson(['ok' => true]);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-12 17:59'));
        $this->assertNull(Story::nextRashifalCard($user->id, 'instagram', 'ig_status'));
        $this->travelTo(\Carbon\Carbon::parse('2026-12-12 18:00'));
        $this->assertSame($tomorrow->id, Story::nextRashifalCard($user->id, 'instagram', 'ig_status')?->id);

        // Aaj nu bachelu skip: 18:00 pachhi fakt kal nu — aaj nu kyarey nahi
        $today->update(['ig_status' => null]);
        $this->assertSame($tomorrow->id, Story::nextRashifalCard($user->id, 'instagram', 'ig_status')?->id);
        $tomorrow->update(['ig_status' => 'posted']);
        $this->assertNull(Story::nextRashifalCard($user->id, 'instagram', 'ig_status'), 'aaj nu bachelu pachhu nahi aave');
        $tomorrow->update(['ig_status' => null]);

        // Kal savare: kal nu post thai gayu hoy to pharithi nahi
        $today->update(['ig_status' => 'posted']);
        $tomorrow->update(['ig_status' => 'posted']);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-13 07:00'));
        $this->assertSame('kal panchang', Story::nextRashifalCard($user->id, 'instagram', 'ig_status')?->text);

        // Band karo / galat samay
        $this->actingAs($user)->postJson(route('admin.rashifal.advance'), ['from' => ''])->assertJson(['ok' => true]);
        $this->assertSame(['2026-12-13'], Story::rashifalPostDays($user->id));
        $this->actingAs($user)->postJson(route('admin.rashifal.advance'), ['from' => '25:00'])->assertStatus(422);
    }

    public function test_rashifal_page_has_voice_choice_mascots_and_deities(): void
    {
        $res = $this->actingAs($this->adminUser())->get(route('admin.rashifal.index'));

        $res->assertOk();
        $res->assertSee('id="videoVoice"', false);
        $res->assertSee('value="sakhi" selected', false);           // pehle se chuni hui aawaz
        $res->assertSee('id="advanceOn"', false);                    // ⏰ kal nu rashifal aaj sanje
        $res->assertSee('id="advanceFrom" type="time" value="18:00"', false);
        $res->assertSee('name="videoMode" value="card"', false);     // 🖼 card video (bina awaaz)
        $res->assertSee('name="videoMode" value="anim" checked', false);
        $res->assertSee('id="cardSeconds" type="number" min="5" max="60" step="1" value="10"', false);   // default 10 sec
        $res->assertDontSee('Nahi (sirf sound effect)');            // animated = hamesha awaaz
        $res->assertSee('window.RashiMascots', false);             // 🐏 12 rashi ke kirdaar
        $res->assertSee('window.ReelDeities', false);               // 🙏 din ke devta
        $res->assertSee(json_encode(route('admin.rashifal.voice')), false);   // @json \/ escape karta hai
    }

    public function test_card_video_mixes_ai_voice_with_sound_effects(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $card = $this->rashiCard($user);
        $voice = 'tts/' . sha1('mesh-voice') . '.wav';
        Storage::disk('public')->put($voice, 'RIFFfakewav');

        [$res, $cmd] = $this->postVideo($card, $user, ['audio' => $voice, 'voice_at' => 0.35]);

        $this->assertTrue($res->isOk(), 'video save failed: ' . $res->getContent());
        $this->assertStringContainsString(sha1('mesh-voice') . '.wav', $cmd);
        $this->assertStringContainsString('adelay=350|350', $cmd);           // awaaz cover ke 0.35 s baad
        $this->assertStringContainsString('adelay=20100|20100', $cmd);       // meter ki "pop" bhi saath
        $this->assertMatchesRegularExpression('/\[base\](\[[a-z0-9]+\])+amix=inputs=7/', $cmd);   // ding + 2 pop + 2 whoosh + awaaz
        // Music project me band hai (ReelMusic::OFF) — chalu ho to awaaz ke neeche dabta (sidechain), warna seedha mix
        $this->assertSame(\App\Services\ReelMusic::OFF, ! str_contains($cmd, 'sidechaincompress'));
        $this->assertStringContainsString('-t 46.500', $cmd);
        $this->assertStringEndsWith('.jpg', (string) $card->fresh()->image_path);
    }

    public function test_card_video_without_voice_keeps_effects_only_mix(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $card = $this->rashiCard($user);

        [$res, $cmd] = $this->postVideo($card, $user);

        $this->assertTrue($res->isOk(), 'video save failed: ' . $res->getContent());
        $this->assertStringNotContainsString('sidechaincompress', $cmd);
        $this->assertStringNotContainsString('tts/', $cmd);
    }

    public function test_card_video_rejects_missing_voice_file(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $card = $this->rashiCard($user);

        [$res] = $this->postVideo($card, $user, ['audio' => 'tts/' . sha1('nahi-hai') . '.wav', 'voice_at' => 0.35]);

        $res->assertStatus(422);
        $this->assertStringContainsString('Awaaz', (string) $res->json('error'));
        $this->assertSame('cards/mesh.webp', $card->fresh()->image_path);   // card jas ka tas
    }

    public function test_voice_endpoint_reads_hinglish_segments_with_persona(): void
    {
        Storage::fake('public');
        $wav = 'tts/' . sha1('rashi-hinglish') . '.wav';
        Storage::disk('public')->put($wav, 'RIFFfakewav');
        $seen = [];
        $this->app->instance(GeminiTtsService::class, new class($wav, $seen) extends GeminiTtsService {
            public function __construct(private string $wav, private array &$seen) {}

            public function speak(string $text, ?string $voice = null, string $style = 'story', string $language = 'hindi', ?string $persona = null): array
            {
                $this->seen = compact('text', 'style', 'language', 'persona');

                return ['path' => $this->wav, 'seconds' => 21.0];
            }

            public function engineOf(string $wavPath): string
            {
                return 'gemini';
            }
        });
        Process::fake(fn () => Process::result('', "silence_start: 2.1\nsilence_end: 2.5\nsilence_start: 9.0\nsilence_end: 9.4"));

        $res = $this->actingAs($this->adminUser())->postJson(route('admin.rashifal.voice'), [
            'language' => 'hinglish',
            'persona'  => 'sakhi',
            'segments' => ['Mesh rashi, aaj ka rashifal.', 'Aaj ka din paanch mein se chaar sitaron wala hai.', 'Aapki rashi kaunsi hai? Comment karo.'],
        ]);

        $res->assertOk()->assertJsonPath('ok', true)->assertJsonPath('audio', $wav);
        $this->assertCount(3, $res->json('starts'));
        $this->assertSame('hinglish', $seen['language']);
        $this->assertSame('sakhi', $seen['persona']);
        $this->assertStringContainsString('Mesh rashi', $seen['text']);
    }

    public function test_save_week_stores_animated_clips_and_builds_animated_mp4(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

        $frames = [
            ['text' => 'Intro line', 'label' => 'Intro', 'image' => $png],
            ['text' => 'Mesh rashi', 'label' => 'Mesh', 'image' => $png],
            ['text' => 'End line', 'label' => '', 'image' => $png],
        ];
        $clips = [
            \Illuminate\Http\UploadedFile::fake()->createWithContent('week-0.mp4', str_repeat('M', 2000)),
            \Illuminate\Http\UploadedFile::fake()->createWithContent('week-1.mp4', str_repeat('N', 2000)),
            \Illuminate\Http\UploadedFile::fake()->createWithContent('week-2.mp4', str_repeat('O', 2000)),
        ];

        $res = $this->actingAs($user)->post(route('admin.rashifal.week.save'), [
            'week_start'   => '2026-12-14',
            'language'     => 'gujarati',
            'audio'        => 'music',
            'caption'      => 'Saptahik Rashifal [CHAPTERS]',
            'chapter_head' => 'Rashi',
            'thumbnail'    => $png,
            'frames'       => $frames,
            'clips'        => $clips,
        ], ['Accept' => 'application/json']);

        $this->assertTrue((bool) $res->json('ok'), 'HTTP ' . $res->status() . ': ' . ($res->json('error') ?? $res->getContent()));
        $res->assertOk()->assertJsonPath('ok', true);
        $story = Story::findOrFail($res->json('story'));
        $part = $story->parts()->with('cards')->firstOrFail();
        $this->assertCount(3, $part->cards);

        foreach ($part->cards as $card) {
            $anim = \App\Support\PrebuiltReel::path($card);
            $this->assertNotNull($anim);
            $this->assertStringStartsWith('cards/vp-wk-', $anim);
            Storage::disk('public')->assertExists($anim);
        }

        $cmds = [];
        Process::fake(function ($pending) use (&$cmds) {
            $cmds[] = $pending->command;
            $out = end($pending->command);
            if (is_string($out) && str_contains($out, '.mp4')) {
                @mkdir(dirname($out), 0777, true);
                file_put_contents($out, str_repeat('M', 12000));
            }
            return Process::result('', '');
        });

        $yt = app(\App\Services\YoutubeService::class);
        $yt->forUser($user->id);
        $built = $yt->mp4ForWeekVideo($part);
        $this->assertSame('yt/week-' . $part->id . '.mp4', $built['mp4']);

        $streamLoopCmds = array_filter($cmds, fn ($c) => is_array($c) && in_array('-stream_loop', $c, true) && in_array('-t', $c, true));
        $this->assertGreaterThanOrEqual(3, count($streamLoopCmds));
    }

    /** 🔄 Ek rashi ki video fail ho to baad me sirf usi ki dobara banti hai. */
    public function test_single_card_video_can_be_remade_from_saved_item_data(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $user = User::create(['name' => 'A', 'email' => 'remake@example.com', 'password' => bcrypt('x'), 'role' => 'admin']);
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $item = ['_idx' => 0, '_style' => 2, 'rashi' => 'mesh', 'prediction' => 'આજનો દિવસ સારો છે.', 'love' => 'પ્રેમ વધશે', 'love_score' => 7,
            'career' => 'કામ થશે', 'career_score' => 8, 'health' => 'સારું', 'health_score' => 6, 'rating' => 4,
            'lucky_number' => 9, 'lucky_color' => 'લાલ', 'do' => 'દાન', 'dont' => 'ગુસ્સો', 'upay' => 'દીવો કરો'];

        $res = $this->actingAs($user)->postJson(route('admin.rashifal.save'), [
            'date' => '2026-12-16', 'language' => 'gujarati', 'festival' => '', 'panchang' => ['tithi' => 'x'],
            'cards' => [
                ['order' => 1, 'text' => 'Mesh', 'image' => $png, 'item' => $item],
                ['order' => 2, 'text' => 'Vrishabh', 'image' => $png], // data ke bina (purana card)
            ],
        ])->assertOk();
        $story = Story::findOrFail($res->json('collection'));
        $mesh = PartCard::findOrFail($res->json('cards.1'));
        $old = PartCard::findOrFail($res->json('cards.2'));
        $link = fn ($c) => route('admin.rashifal.index', ['remake' => $c->id]);

        $this->get(route('admin.rashifal.show', $story))->assertOk()->assertSee($link($mesh), false)->assertDontSee($link($old), false);

        $page = $this->get($link($mesh))->assertOk();
        $job = $page->viewData('remake');
        $this->assertSame([$mesh->id, 1, '2026-12-16', 'gujarati'], [$job['card'], $job['order'], $job['date'], $job['language']]);
        $this->assertEquals($item, $job['item']);
        $this->assertArrayHasKey('error', $this->get($link($old))->viewData('remake'));

        // Post ho chuka card — na button, na data
        $mesh->forceFill(['fb_status' => 'posted'])->save();
        $this->get(route('admin.rashifal.show', $story))->assertDontSee($link($mesh), false);
        $this->assertArrayHasKey('error', $this->get($link($mesh))->viewData('remake'));

        // Doosre user ka card nahi khulta
        $other = User::create(['name' => 'B', 'email' => 'other@example.com', 'password' => bcrypt('x'), 'role' => 'user', 'menus' => ['rashifal']]);
        $this->actingAs($other)->get($link($mesh))->assertForbidden();

        $this->actingAs($user)->delete(route('admin.rashifal.destroy', $story));
        Storage::disk('local')->assertMissing("rashifal/{$story->id}.json");
    }

    public function test_week_voice_and_save_week_never_silently_drop_voice_when_voice_music_requested(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();

        // Failing/empty TTS must return 422 instead of silently returning with_voice=false
        config([
            'services.gemini.key'       => '',
            'services.gemini.keys'      => '',
            'services.tts.provider'     => 'gemini',
            'services.tts.edge_fallback'=> false,
        ]);

        $this->actingAs($user)->postJson(route('admin.rashifal.week.voice'), [
            'language' => 'gujarati',
            'audio'    => 'voice_music',
            'texts'    => ['Intro', 'Mesh rashi', 'End'],
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Saving an MP4 with audio=voice_music and empty voices must fail cleanly (422)
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $frames = [
            ['text' => 'Intro line', 'label' => 'Intro', 'image' => $png],
            ['text' => 'Mesh rashi', 'label' => 'Mesh', 'image' => $png],
            ['text' => 'End line', 'label' => '', 'image' => $png],
        ];
        $this->actingAs($user)->post(route('admin.rashifal.week.save'), [
            'week_start' => '2026-12-21',
            'language'   => 'gujarati',
            'audio'      => 'voice_music',
            'caption'    => 'Saptahik [CHAPTERS]',
            'thumbnail'  => $png,
            'frames'     => $frames,
            'durations'  => json_encode([10.5, 16.0, 8.0]),
            'voices'     => json_encode([]),
            'with_voice' => '0',
            'video'      => UploadedFile::fake()->createWithContent('week.mp4', str_repeat('V', 5000)),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonPath('ok', false);
    }

    public function test_save_week_muxes_voice_tracks_into_youtube_mp4(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        $wav0 = 'tts/wk-v0.wav';
        $wav1 = 'tts/wk-v1.wav';
        Storage::disk('public')->put($wav0, 'RIFFfakewav0');
        Storage::disk('public')->put($wav1, 'RIFFfakewav1');

        $muxCmd = null;
        Process::fake(function ($pending) use (&$muxCmd) {
            $c = $pending->command;
            $out = end($c);
            if (is_string($out) && str_contains($out, '.mp4')) {
                @mkdir(dirname($out), 0777, true);
                file_put_contents($out, str_repeat('M', 12000));
            }
            $joined = implode(' ', array_map('strval', $c));
            if (str_contains($joined, 'amix=')) {
                $muxCmd = $joined;
            }
            return Process::result('', '');
        });

        $frames = [
            ['text' => 'Intro line', 'label' => 'Intro', 'image' => $png],
            ['text' => 'Mesh rashi', 'label' => 'Mesh', 'image' => $png],
            ['text' => 'End line', 'label' => '', 'image' => $png],
        ];
        $res = $this->actingAs($user)->post(route('admin.rashifal.week.save'), [
            'week_start' => '2026-12-28',
            'language'   => 'gujarati',
            'audio'      => 'voice_music',
            'caption'    => 'Saptahik [CHAPTERS]',
            'thumbnail'  => $png,
            'frames'     => $frames,
            'durations'  => json_encode([10.5, 16.0, 8.0]),
            'voices'     => json_encode([
                ['path' => $wav0, 'first' => 0, 'seconds' => 8.2],
                ['path' => $wav1, 'first' => 1, 'seconds' => 14.0],
            ]),
            'with_voice' => '1',
            'video'      => UploadedFile::fake()->createWithContent('week.mp4', str_repeat('V', 5000)),
        ], ['Accept' => 'application/json']);

        $res->assertOk()->assertJsonPath('ok', true);
        $this->assertNotNull($muxCmd);
        $this->assertStringContainsString('wk-v0.wav', $muxCmd);
        $this->assertStringContainsString('wk-v1.wav', $muxCmd);
        $this->assertStringContainsString('adelay=250|250', $muxCmd);
        $this->assertStringContainsString('adelay=10750|10750', $muxCmd);
    }

    /** Daily 16:9 video (3 frame) jiska MP4 pehle se bana hua hai. */
    private function dailyWide(User $user, string $date, array $meta = []): Part
    {
        $story = Story::create(['user_id' => $user->id, 'title' => 'Daily', 'type' => 'rashifal_daily_video', 'category' => $date,
            'language' => 'hindi', 'status' => 'published', 'platforms' => ['youtube', 'facebook'], 'tts_mode' => 'voice_music']);
        $part = $story->parts()->create(['sort_order' => 1, 'body' => json_encode(['kind' => 'daily'])]);
        foreach ([1, 2, 3] as $i) {
            Storage::disk('public')->put("cards/d{$part->id}-{$i}.png", 'x');
            $part->cards()->create(['sort_order' => $i, 'image_path' => "cards/d{$part->id}-{$i}.png", 'text' => "Line {$i}"]);
        }
        Storage::disk('public')->put("yt/week-{$part->id}.mp4", 'ORIGINAL');
        Storage::disk('public')->put("yt/week-{$part->id}.json", json_encode($meta + ['durations' => [10, 10, 10], 'voice' => true, 'prebuilt' => true]));

        return $part;
    }

    private function saveDaily(User $user, string $date, array $voices)
    {
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

        return $this->actingAs($user)->post(route('admin.rashifal.week.save'), [
            'mode' => 'daily', 'week_start' => $date, 'language' => 'hindi', 'audio' => 'voice_music', 'caption' => 'Daily', 'thumbnail' => $png,
            'frames' => array_map(fn ($x) => ['text' => $x, 'label' => $x, 'image' => $png], ['a', 'b', 'c']),
            'durations' => '[10,10,10]', 'voices' => json_encode($voices), 'with_voice' => '1',
            'video' => UploadedFile::fake()->createWithContent('d.mp4', str_repeat('V', 5000)),
        ], ['Accept' => 'application/json']);
    }

    public function test_prune_keeps_upcoming_wide_videos(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $disk = Storage::disk('public');
        $future = $this->dailyWide($user, now()->addDays(5)->toDateString());
        $past = $this->dailyWide($user, now()->subDays(2)->toDateString());
        foreach ([$future, $past] as $p) {
            touch($disk->path("yt/week-{$p->id}.mp4"), time() - 4 * 86400);
        }

        $this->artisan('media:prune')->assertSuccessful();

        $disk->assertExists("yt/week-{$future->id}.mp4");
        $disk->assertMissing("yt/week-{$past->id}.mp4");
    }

    public function test_rebuild_never_replaces_good_video_with_worse_one(): void
    {
        Storage::fake('public');
        Process::fake();
        $user = $this->adminUser();
        config(['services.tts.provider' => 'edge']);
        $this->mock(\App\Services\EdgeTtsService::class, function ($m) {
            $m->shouldReceive('isAvailable')->andReturn(false);
            $m->shouldReceive('unavailableReason')->andReturn('node nahi hai');
        });

        // Browser wala animated video, aur server wala jab awaaz na bane — dono me purana bacha rahe
        foreach ([['source' => 'browser'], []] as $meta) {
            $part = $this->dailyWide($user, now()->toDateString(), $meta);
            $this->actingAs($user)->postJson(route('admin.rashifal.short.preview', $part) . '?rebuild=1')->assertJsonPath('ok', false);
            $this->assertSame('ORIGINAL', Storage::disk('public')->get("yt/week-{$part->id}.mp4"));
            $page = $this->get(route('admin.rashifal.show', $part->story))->assertOk();
            $meta ? $page->assertDontSee('rebuild=1', false) : $page->assertSee('rebuild=1', false);
        }
    }

    public function test_failed_save_keeps_old_video_and_success_replaces_it(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $disk = Storage::disk('public');
        $old = $this->dailyWide($user, '2026-12-28');
        Process::fake(function ($pending) {
            file_put_contents(last($pending->command), str_repeat('M', 12000));

            return Process::result('', '');
        });

        // Gayab file, aur tts/ ke bahar ki file (maujood hone par bhi) — dono mana
        $disk->put('audio/secret.wav', 'x');
        foreach (['tts/none.wav', 'audio/secret.wav', 'tts/../audio/secret.wav', $disk->path('audio/secret.wav')] as $bad) {
            $this->saveDaily($user, '2026-12-28', [['path' => $bad, 'first' => 0]])->assertStatus(500)->assertJsonPath('ok', false);
            $this->assertSame([$old->story_id], Story::pluck('id')->all());
            $this->assertSame('ORIGINAL', $disk->get("yt/week-{$old->id}.mp4"));
        }
        Process::assertNothingRan();

        $disk->put('tts/ok.wav', 'x');
        $res = $this->saveDaily($user, '2026-12-28', [['path' => 'tts/ok.wav', 'first' => 0]])->assertOk();
        $this->assertSame([$res->json('story')], Story::where('status', 'published')->pluck('id')->all());
        $this->assertSame(1, Story::count());
        $disk->assertMissing("yt/week-{$old->id}.mp4");
        $newPart = Part::where('story_id', $res->json('story'))->firstOrFail();
        $this->assertSame('browser', json_decode($disk->get("yt/week-{$newPart->id}.json"), true)['source']);

        // Upload chal raha ho to badalna mana
        $newPart->cards()->orderBy('sort_order')->first()->update(['yt_status' => 'posting']);
        $this->saveDaily($user, '2026-12-28', [['path' => 'tts/ok.wav', 'first' => 0]])->assertStatus(422);
        $this->assertSame(1, Story::count());
    }

    public function test_daily_wide_frames_are_not_offered_as_single_cards(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $part = $this->dailyWide($user, now()->toDateString());
        $card = $part->cards()->first();

        $this->actingAs($user)->get(route('admin.youtube.index'))->assertOk()
            ->assertDontSee(route('admin.youtube.card.short', $card), false)
            ->assertSee(route('admin.rashifal.short.upload', $part), false);
        $this->get(route('admin.facebook.index'))->assertOk()
            ->assertDontSee(route('admin.facebook.card.photo', $card), false)
            ->assertDontSee(route('admin.facebook.part.reels', $part), false);
    }

    /** 15 min+ video: bina verify channel par upload se pehle ruko; YouTube ne reject kiya ho to dobara upload ho sake. */
    public function test_too_long_wide_video_is_stopped_and_rejected_one_can_be_reuploaded(): void
    {
        Storage::fake('public');
        Schema::table('part_cards', function (Blueprint $table) {
            $table->string('yt_video_id')->nullable();
            $table->text('yt_error')->nullable();
        });
        $user = $this->adminUser();
        foreach (['yt_client_id' => 'c', 'yt_client_secret' => 's', 'yt_refresh_token' => 'r', 'yt_access_token' => 't', 'yt_token_expires' => (string) (time() + 3600)] as $k => $v) {
            \App\Models\Setting::putFor($user->id, $k, $v);
        }
        config(['services.youtube.client_id' => 'c', 'services.youtube.client_secret' => 's']);

        $part = $this->dailyWide($user, now()->toDateString(), ['durations' => [320, 320, 320]]);
        $part->cards()->update(['yt_status' => 'posted', 'yt_video_id' => 'OLD']);
        $upload = 'processed';
        $long = 'eligible';
        Http::fake(function ($req) use (&$upload, &$long) {
            return match (true) {
                str_contains($req->url(), '/upload/youtube/v3/videos') => Http::response([], 200, ['Location' => 'https://up.test/x']),
                str_contains($req->url(), 'up.test')     => Http::response(['id' => 'NEW']),
                str_contains($req->url(), '/v3/videos')  => Http::response(['items' => [['id' => 'OLD', 'status' => ['uploadStatus' => $upload]]]]),
                str_contains($req->url(), '/v3/channels') => Http::response(['items' => [['status' => ['longUploadsStatus' => $long]]]]),
                default => Http::response([], 200),
            };
        });
        $url = route('admin.rashifal.short.upload', $part);
        $first = fn () => $part->cards()->orderBy('sort_order')->first();

        // Video theek hai → duplicate upload nahi
        $this->actingAs($user)->post($url)->assertSessionHas('error');
        $this->assertSame('OLD', $first()->yt_video_id);

        // Reject hua, par channel verified nahi → upload se pehle saaf error
        $upload = 'rejected';
        $this->post($url)->assertSessionHas('error');
        $this->assertSame('failed', $first()->yt_status);
        $this->assertStringContainsString('youtube.com/verify', $first()->yt_error);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/upload/youtube/v3/videos'));

        // Verify ke baad → upload
        $long = 'allowed';
        $this->post($url)->assertSessionHas('success');
        $this->assertSame(['posted', 'NEW'], [$first()->yt_status, $first()->yt_video_id]);
        $code = ['gujarati' => 'gu', 'hindi' => 'hi'][$part->story->language];
        Http::assertSent(fn ($r) => str_contains($r->url(), '/upload/youtube/v3/videos')
            && $r['snippet']['defaultLanguage'] === $code && $r['snippet']['defaultAudioLanguage'] === $code);
    }

    /** ⚡ Browser ki video Reels spec me ho to server sirf awaaz jodta hai (copy); warna pehle jaisa re-encode. */
    public function test_card_video_is_not_reencoded_when_browser_mp4_is_already_reel_ready(): void
    {
        $o = new class {
            use \App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;

            public function go(string $out): void
            {
                $this->muxTimeline('in.mp4', $out, 10, [], [], null, 0.3);
            }

            public function goReel(string $out): void
            {
                $this->muxReel('in.mp4', 'v.wav', $out, 1.0);
            }
        };
        $this->actingAs($this->adminUser());
        Storage::fake('public');
        $out = Storage::disk('public')->path('cards/x.mp4');
        $ready = "  Duration: 00:00:32.70, start: 0.000000, bitrate: 1857 kb/s\n" . '  Stream #0:0[0x1](und): Video: h264 (High) (avc1 / 0x31637661), yuv420p(tv, bt709/bt709/iec61966-2-1, progressive), 720x1280, 1857 kb/s, 30 fps, 30 tbr, 30 tbn (default)';
        $cases = [
            [$ready, 'copy'],
            [str_replace('h264 (High)', 'vp9 (Profile 0)', $ready), 'libx264'],
            [str_replace('720x1280', '1080x1920', $ready), 'libx264'],
            [str_replace('yuv420p(tv', 'yuv420p(pc', $ready), 'libx264'],
            ['', 'libx264'],
        ];
        $info = '';
        $mux = [];
        Process::fake(function ($p) use (&$info, &$mux, $out) {
            if (end($p->command) !== $out) {
                return Process::result('', $info, 1);
            }
            $mux = $p->command;
            file_put_contents($out, str_repeat('M', 12000));

            return Process::result();
        });
        foreach ($cases as [$info, $codec]) {
            $o->go($out);
            $this->assertSame($codec, $mux[array_search('-c:v', $mux, true) + 1], $info);
            $o->goReel($out);   // Katha / Varshphal / Salah wala raasta
            $this->assertSame($codec, $mux[array_search('-c:v', $mux, true) + 1], $info);
            $this->assertSame($codec === 'libx264', in_array('-shortest', $mux, true));
        }
    }

    /** 🗣 Gujarati collection ki caption Gujarati me hi — Hindi AI caption na bane, aur purani bani ho to upload par na jaaye. */
    public function test_captions_follow_collection_language(): void
    {
        $user = $this->adminUser();
        $card = $this->rashiCard($user);
        $card->part->story->update(['language' => 'gujarati']);
        $card->update(['text' => 'મેષ રાશિ. આજે નવો ઉત્સાહ.']);
        $hindi = "17 दिसंबर 2026: आज आपकी किस्मत क्या रंग लाएगी? 🔮\n\n#Shorts #ગુજરાતી";
        $guj = "મેષ રાશિ — આજે નવો ઉત્સાહ ✨\n\n#rashifal #राशिफल";
        config(['services.gemini.key' => '', 'services.gemini.keys' => '']);

        $replies = [$hindi, $guj];
        $prompts = [];
        Http::fake(function ($r) use (&$replies, &$prompts) {
            $prompts[] = rawurldecode($r->url());

            return Http::response(count($replies) > 1 ? array_shift($replies) : $replies[0]);
        });
        $ai = app(\App\Services\AiCaptionService::class);
        $caption = $ai->forYoutube($card->fresh());            // pehla jawab Hindi → dobara poocha
        $this->assertStringStartsWith('મેષ રાશિ', $caption);
        $this->assertCount(2, $prompts);
        $this->assertStringContainsString('sirf Gujarati', $prompts[0]);
        $this->assertStringContainsString('આજે નવો ઉત્સાહ', $prompts[0]);
        $this->assertStringContainsString('#gujaratirashifal', $caption);
        $this->assertStringNotContainsString('kahani', $caption);

        $replies = [$hindi];
        try {
            $ai->forCard($card->fresh());
            $this->fail('Galat bhasha wali caption save nahi honi chahiye');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('galat bhasha', $e->getMessage());
        }

        // Purani Hindi YouTube caption: card ki apni Gujarati caption jaaye; sahi bhasha wali waisi hi
        $yt = app(\App\Services\YoutubeService::class)->forUser($user->id);
        $card->update(['yt_caption' => $hindi, 'ig_caption' => $guj]);
        $this->assertSame('મેષ રાશિ — આજે નવો ઉત્સાહ ✨', $yt->buildTitle($card->fresh()));
        $this->assertStringNotContainsString('किस्मत', $yt->buildDescription($card->fresh()));
        $card->update(['yt_caption' => 'મારું પોતાનું ટાઇટલ']);
        $this->assertSame('મારું પોતાનું ટાઇટલ', $yt->buildTitle($card->fresh()));
        $card->part->story->update(['language' => 'hindi']);
        $card->update(['yt_caption' => $hindi]);
        $this->assertStringStartsWith('17 दिसंबर', $yt->buildTitle($card->fresh()));
    }

    /** 📘 Dashboard par Facebook badge: no-expiry, jaldi khatam, kharab token, network error, connect nahi. */
    public function test_dashboard_shows_facebook_token_health(): void
    {
        $user = $this->adminUser();
        $see = fn (string $text) => $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertSee($text);
        $page = Http::response(['name' => 'Roj nu Rashifal']);
        $debug = null;
        Http::fake(function ($r) use (&$page, &$debug) {
            return str_contains($r->url(), 'debug_token') ? Http::response(['data' => ['expires_at' => $debug]])
                : (str_contains($r->url(), 'graph.facebook.com') ? $page : Http::response([], 500));
        });

        $see('Disconnected (Connect)');
        \App\Models\Setting::putFor($user->id, 'fb_page_id', '123');
        \App\Models\Setting::putFor($user->id, 'fb_page_token', 'EAAtest');
        $debug = 0;
        $see('Roj nu Rashifal')->assertSee('(No expiry)');
        $debug = time() + 3 * 3600 + 60;
        $see('(3 ghante baaki)');
        $debug = time() + 50 * 86400 + 60;
        $see('(50d left)');
        $page = Http::response(['error' => ['code' => 190, 'message' => 'expired']], 400);
        $see('Token Expired (Click to Fix)');
        $page = Http::response(['error' => ['code' => 4, 'message' => 'limit']], 400);
        $see('Check nahi ho paya');
    }

    public function test_page_opens_on_first_day_without_saved_rashifal(): void
    {
        $user = $this->adminUser();
        $open = fn () => $this->actingAs($user)->get(route('admin.rashifal.index'))->assertOk();
        $day = fn (int $n) => now()->addDays($n)->toDateString();
        $make = fn (string $date, int $uid) => Story::create(['user_id' => $uid, 'type' => 'rashifal', 'category' => $date, 'language' => 'gujarati', 'title' => 'x', 'status' => 'published']);
        $open()->assertViewHas('nextDate', $day(1));
        $make($day(1), $user->id);
        $make($day(2), $user->id);
        $make($day(4), $user->id);
        $open()->assertViewHas('nextDate', $day(3))->assertSee('Rashifal + video banao');
    }

    /** 🎙 Lambi video: awaaz tukdon me pehle ban jaati hai, aakhri plan unhi cache wale tukdon se — dobara TTS nahi. */
    public function test_wide_voice_groups_are_prepared_one_by_one_and_reused_by_plan(): void
    {
        Storage::fake('public');
        config(['services.tts.provider' => 'edge']);
        $said = [];
        $this->mock(\App\Services\EdgeTtsService::class, function ($m) use (&$said) {
            $m->shouldReceive('isAvailable')->andReturn(true);
            $m->shouldReceive('fetchPcm')->andReturnUsing(function ($text) use (&$said) {
                $said[] = $text;

                return str_repeat("\0\0", 24000 * 40);   // 40 sec
            });
        });
        Process::fake();
        $texts = ['Intro', 'Special', ...array_map(fn ($i) => "Rashi {$i} ka hafta", range(1, 12)), 'End'];
        $req = ['language' => 'gujarati', 'audio' => 'voice_music', 'texts' => $texts];
        $user = $this->adminUser();

        foreach (range(0, 6) as $k) {
            $this->actingAs($user)->postJson(route('admin.rashifal.week.voice'), $req + ['group' => $k])
                ->assertOk()->assertJson(['ok' => true, 'groups' => 7, 'parallel' => 2]);
        }
        $this->assertCount(7, $said);
        $this->assertStringContainsString('Rashi 12 ka hafta', $said[5]);
        $this->postJson(route('admin.rashifal.week.voice'), $req + ['group' => 7])->assertStatus(422);

        $plan = $this->postJson(route('admin.rashifal.week.voice'), $req)->assertOk()->assertJson(['with_voice' => true]);
        $this->assertCount(7, $said);   // plan ne kuch naya nahi banaya
        $this->assertCount(15, $plan->json('durations'));
        $this->assertCount(7, $plan->json('voices'));
    }
}
