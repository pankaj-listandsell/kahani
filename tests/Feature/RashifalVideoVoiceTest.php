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

        // Aaj nu bachelu hoy to pehla te
        $today->update(['ig_status' => null]);
        $this->assertSame($today->id, Story::nextRashifalCard($user->id, 'instagram', 'ig_status')?->id);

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
                file_put_contents($out, 'FAKEMP4');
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
}
