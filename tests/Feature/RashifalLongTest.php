<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\RashifalLongController as Long;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\RashifalLongAiService;
use App\Services\YoutubeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/** 🎬 Long Rashifal: roz ki 2 rashi, samay (ek din pehle 18:00 / 20:00), Auto OFF/ON, save / badalna. */
class RashifalLongTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Cache::flush();
        Storage::fake('public');
        foreach (['part_cards', 'parts', 'stories', 'settings', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password');
            $t->string('role')->default('admin'); $t->json('menus')->nullable(); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable(); $t->string('key'); $t->text('value')->nullable(); $t->timestamps();
        });
        Schema::create('stories', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable(); $t->string('title'); $t->string('slug');
            $t->string('status')->default('draft'); $t->string('type')->default('story'); $t->string('category')->nullable();
            $t->string('language')->default('hindi'); $t->string('tts_mode')->nullable(); $t->string('tts_voice')->nullable();
            $t->json('platforms')->nullable(); $t->timestamps();
        });
        Schema::create('parts', function (Blueprint $t) {
            $t->id(); $t->foreignId('story_id'); $t->unsignedInteger('sort_order')->default(1);
            $t->string('title')->nullable(); $t->longText('body')->nullable(); $t->string('image_path')->nullable(); $t->timestamps();
        });
        Schema::create('part_cards', function (Blueprint $t) {
            $t->id(); $t->foreignId('part_id'); $t->unsignedInteger('sort_order')->default(1);
            $t->string('image_path')->nullable(); $t->longText('text')->nullable();
            $t->text('ig_caption')->nullable(); $t->text('yt_caption')->nullable();
            foreach (['ig', 'fb', 'yt'] as $p) {
                $t->string("{$p}_status")->nullable(); $t->timestamp("{$p}_posted_at")->nullable(); $t->text("{$p}_error")->nullable();
            }
            $t->timestamps();
        });
        $this->user = $this->user('a@example.com');
    }

    protected function tearDown(): void
    {
        foreach ($this->uploads as $id) {
            foreach (glob(storage_path("app/long-upload/*-{$id}.part")) ?: [] as $f) {
                @unlink($f);
            }
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $email): User
    {
        return User::create(['name' => 'A', 'email' => $email, 'password' => 'x', 'role' => 'admin']);
    }

    private function make(string $date, int $slot = 1, int $rashi = 0, ?string $status = null): Story
    {
        $story = Story::create(['user_id' => $this->user->id, 'type' => Long::TYPE, 'category' => $date, 'language' => 'gujarati', 'title' => 'x', 'status' => 'draft', 'platforms' => []]);
        $part = $story->parts()->create(['sort_order' => 1, 'image_path' => 'cards/x.jpg', 'body' => json_encode(['rashi' => $rashi, 'slot' => $slot, 'seconds' => 400, 'hook' => 'h'])]);
        $part->cards()->create(['sort_order' => 1, 'image_path' => 'cards/x.jpg', 'text' => 't', 'yt_caption' => 'c', 'yt_status' => $status, 'ig_status' => 'skipped', 'fb_status' => 'skipped']);
        Storage::disk('public')->put("yt/week-{$part->id}.mp4", 'mp4');

        return $story->fresh('parts.cards');
    }

    private function youtube(array &$sent): void
    {
        $yt = Mockery::mock(YoutubeService::class)->makePartial();
        $yt->shouldReceive('forUser')->andReturnSelf();
        $yt->shouldReceive('postWeekVideo')->andReturnUsing(function ($part) use (&$sent) {
            $sent[] = $part->story_id;
            $part->cards->first()->update(['yt_status' => 'posted']);

            return 'vid';
        });
        $this->app->instance(YoutubeService::class, $yt);
    }

    public function test_six_days_cover_all_signs_and_serial_never_repeats(): void
    {
        $this->assertSame([1 => 0, 2 => 1], Long::rashisFor('2026-12-25'));
        $all = $serials = [];
        for ($d = 0; $d < 6; $d++) {
            $date = Carbon::parse('2026-12-25')->addDays($d)->toDateString();
            array_push($all, ...array_values(Long::rashisFor($date)));
            array_push($serials, Long::serial($date, 1), Long::serial($date, 2));
        }
        sort($all);
        $this->assertSame(range(0, 11), $all);
        $this->assertSame(range(0, 11), $serials);
        $this->assertSame([1 => 0, 2 => 1], Long::rashisFor('2026-12-31'));
    }

    public function test_hook_style_changes_every_video_and_for_same_sign_next_cycle(): void
    {
        for ($n = 0; $n < 60; $n++) {
            $this->assertNotSame(RashifalLongAiService::hookIndex($n), RashifalLongAiService::hookIndex($n + 12));
            if ($n % 12 !== 11) {
                $this->assertNotSame(RashifalLongAiService::hookIndex($n), RashifalLongAiService::hookIndex($n + 1));
            }
        }
    }

    public function test_nothing_goes_out_while_auto_is_off(): void
    {
        $sent = [];
        $this->youtube($sent);
        $this->make('2026-12-26');
        Carbon::setTestNow('2026-12-25 23:00:00');
        $this->artisan('youtube:long-rashifal')->assertSuccessful();
        $this->assertSame([], $sent);
    }

    public function test_auto_sends_each_slot_one_day_before_at_its_own_time_and_only_once(): void
    {
        $sent = [];
        $this->youtube($sent);
        Setting::putFor($this->user->id, Long::AUTO_KEY, '1');
        $a = $this->make('2026-12-26', 1, 2);
        $b = $this->make('2026-12-26', 2, 3);
        foreach (['17:59' => [], '18:00' => [$a->id], '19:59' => [$a->id], '20:00' => [$a->id, $b->id], '20:01' => [$a->id, $b->id]] as $at => $want) {
            Carbon::setTestNow("2026-12-25 {$at}:00");
            $this->artisan('youtube:long-rashifal');
            $this->assertSame($want, $sent, $at);
        }
    }

    public function test_old_date_and_failed_video_are_not_sent_by_auto(): void
    {
        $sent = [];
        $this->youtube($sent);
        Setting::putFor($this->user->id, Long::AUTO_KEY, '1');
        $this->make('2026-12-24');
        $this->make('2026-12-26', 1, 0, 'failed');
        Carbon::setTestNow('2026-12-25 21:00:00');
        $this->artisan('youtube:long-rashifal');
        $this->assertSame([], $sent);
    }

    public function test_daily_upload_limit_keeps_video_waiting_and_auto_retries_hourly(): void
    {
        $tries = [];
        $full = true;
        $yt = Mockery::mock(YoutubeService::class)->makePartial();
        $yt->shouldReceive('forUser')->andReturnSelf();
        $yt->shouldReceive('postWeekVideo')->andReturnUsing(function ($part) use (&$tries, &$full) {
            $tries[] = $part->story_id;
            $part->cards->first()->update($full ? ['yt_status' => 'failed', 'yt_error' => 'x'] : ['yt_status' => 'posted', 'yt_error' => null]);
            if ($full) {
                throw new \RuntimeException('The user has exceeded the number of videos they may upload.');
            }

            return 'vid';
        });
        $this->app->instance(YoutubeService::class, $yt);
        Setting::putFor($this->user->id, Long::AUTO_KEY, '1');
        $a = $this->make('2026-12-26', 1, 2);
        $b = $this->make('2026-12-26', 2, 3);
        $status = fn (Story $s) => $s->fresh('parts.cards')->parts->first()->cards->first()->yt_status;

        // Button: saaf wajah dikhe, card 'failed' na ho
        Carbon::setTestNow('2026-12-25 20:00:00');
        $this->actingAs($this->user)->post(route('admin.rashifal.long.upload', $a))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'upload limit poori'));
        $this->assertNull($status($a));
        $this->actingAs($this->user)->get(route('admin.rashifal.long.index'))->assertOk()->assertSee('Har ghante apne aap dobara try hoga');

        Carbon::setTestNow('2026-12-25 20:59:00');
        $this->artisan('youtube:long-rashifal');
        $this->assertSame([$a->id], $tries);

        // Ghante baad ek hi koshish (doosra video bhi limit par nahi maarta)
        Carbon::setTestNow('2026-12-25 21:01:00');
        $this->artisan('youtube:long-rashifal');
        $this->assertSame([$a->id, $a->id], $tries);
        $this->assertNull($status($a));

        $full = false;
        Carbon::setTestNow('2026-12-25 22:02:00');
        $this->artisan('youtube:long-rashifal');
        $this->assertSame(['posted', 'posted'], [$status($a), $status($b)]);
    }

    private array $uploads = [];

    /** Video do tukdon me bhejta hai (doosra tukda dobara bhi — net atakne jaisa). */
    private function sendVideo(): string
    {
        $this->uploads[] = $id = (string) \Illuminate\Support\Str::uuid();
        foreach ([[0, 'AAAAA'], [5, 'BBB'], [5, 'BBB']] as [$at, $data]) {
            $this->actingAs($this->user)->post(route('admin.rashifal.long.chunk'), ['upload_id' => $id, 'offset' => $at, 'chunk' => UploadedFile::fake()->createWithContent('p.bin', $data)], ['Accept' => 'application/json'])->assertOk();
        }

        return $id;
    }

    private function payload(array $over = []): array
    {
        return $over + [
            'date' => '2026-12-26', 'rashi' => 2, 'slot' => 1, 'language' => 'gujarati', 'caption' => "T\n\n[CHAPTERS]", 'text' => 'x', 'hook' => 'h',
            'thumbnail' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            'sections' => json_encode(array_map(fn ($i) => ['label' => "S{$i}", 'duration' => 20, 'path' => "tts/a{$i}.wav"], range(1, 3))),
            'upload_id' => $over['upload_id'] ?? $this->sendVideo(), 'size' => 8,
        ];
    }

    private function muxMock(): void
    {
        $yt = Mockery::mock(YoutubeService::class)->makePartial();
        $yt->shouldReceive('forUser')->andReturnSelf();
        $yt->shouldReceive('muxWeekAudio')->andReturnUsing(fn ($v, $out) => copy($v, $out));
        $this->app->instance(YoutubeService::class, $yt);
    }

    public function test_save_keeps_draft_and_replaces_the_same_slot(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $this->muxMock();
        $old = $this->make('2026-12-26', 1, 7);
        $other = $this->make('2026-12-26', 2, 3);
        $this->actingAs($this->user)->post(route('admin.rashifal.long.save'), $this->payload(), ['Accept' => 'application/json'])->assertOk()->assertJson(['ok' => true, 'seconds' => 60]);

        $this->assertNull(Story::find($old->id));
        $this->assertNotNull(Story::find($other->id));
        $new = Story::where('type', Long::TYPE)->latest('id')->with('parts.cards')->first();
        $this->assertSame('draft', $new->status);
        $this->assertSame([], $new->platforms);
        $this->assertSame(['S1', 'S2', 'S3'], Long::meta($new)['chapters']);
        $this->assertNull($new->parts[0]->cards[0]->yt_status);
        $this->assertSame('2026-12-25 18:00', Long::postAt($new)->format('Y-m-d H:i'));
        $this->assertSame('AAAAABBB', Storage::disk('public')->get(Long::mp4($new)));
    }

    public function test_long_voice_tells_engine_and_edge_flag_skips_gemini(): void
    {
        \App\Models\Setting::putFor($this->user->id, 'tts_provider', 'auto');
        \App\Models\Setting::putFor($this->user->id, 'gemini_api_key', 'AIzaTEST');
        config(['services.gemini.key' => 'AIzaTEST']);
        $gemini = 0;
        \Illuminate\Support\Facades\Http::fake(function () use (&$gemini) {
            $gemini++;

            return \Illuminate\Support\Facades\Http::response(['candidates' => [['content' => ['parts' => [['inlineData' => ['data' => base64_encode(str_repeat("\1\0", 48000))]]]]]]]);
        });
        \Illuminate\Support\Facades\Process::fake();
        $this->mock(\App\Services\EdgeTtsService::class, function ($m) {
            $m->shouldReceive('isAvailable')->andReturn(true);
            $m->shouldReceive('fetchPcm')->andReturn(str_repeat("\0\0", 48000));
        });
        $say = fn (array $x = []) => $this->actingAs($this->user)->postJson(route('admin.rashifal.long.voice'), $x + ['language' => 'gujarati', 'beats' => ['ek', 'do']])->assertOk();
        $say()->assertJson(['engine' => 'gemini']);
        $this->assertSame(1, $gemini);
        $say(['edge' => true])->assertJson(['engine' => 'edge']);
        $this->assertSame(1, $gemini);   // Edge wale me Gemini ko poocha hi nahi
        $say()->assertJson(['engine' => 'gemini']);   // dono ki cache alag
    }

    public function test_incomplete_video_is_not_saved(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $this->muxMock();
        $old = $this->make('2026-12-26', 1, 7);
        $this->actingAs($this->user)->post(route('admin.rashifal.long.save'), ['size' => 99] + $this->payload(), ['Accept' => 'application/json'])->assertStatus(422);
        $this->assertNotNull(Story::find($old->id));
    }

    public function test_posted_video_cannot_be_replaced(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $this->muxMock();
        $old = $this->make('2026-12-26', 1, 7, 'posted');
        $this->actingAs($this->user)->post(route('admin.rashifal.long.save'), $this->payload(), ['Accept' => 'application/json'])->assertStatus(422);
        $this->assertNotNull(Story::find($old->id));
        $this->assertSame(1, Story::where('type', Long::TYPE)->count());
    }

    public function test_page_opens_on_first_day_whose_two_videos_are_not_made(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $open = fn () => $this->actingAs($this->user)->get(route('admin.rashifal.long.index'))->assertOk();
        $open()->assertViewHas('next', '2026-12-26');
        $this->make('2026-12-26', 1, 2);
        $open()->assertViewHas('next', '2026-12-26')->assertViewHas('done', ['2026-12-26' => [1]]);   // sirf doosra banega
        $this->make('2026-12-26', 2, 3);
        $open()->assertViewHas('next', '2026-12-27')->assertViewHas('plan', fn ($p) => $p['2026-12-27'] === [4, 5]);
        foreach (range(27, 31) as $d) {
            $this->make("2026-12-{$d}", 1, 0);
            $this->make("2026-12-{$d}", 2, 1);
        }
        foreach (range(1, 6) as $d) {
            $this->make("2027-01-0{$d}", 1, 0);
            $this->make("2027-01-0{$d}", 2, 1);
        }
        $open()->assertViewHas('next', '2027-01-07')->assertViewHas('plan', fn ($p) => isset($p['2027-01-07']));
    }

    public function test_page_menu_and_other_users_video(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $story = $this->make('2026-12-26');
        $this->actingAs($this->user)->get(route('admin.rashifal.long.index'))->assertOk()->assertSee('Long Rashifal')->assertSee(route('admin.rashifal.index'))->assertSee('Auto OFF hai');
        $this->actingAs(tap($this->user('b@example.com'))->update(['role' => 'user', 'menus' => ['rashifal']]))->delete(route('admin.rashifal.long.destroy', $story))->assertStatus(403);
        $this->assertNotNull(Story::find($story->id));
    }

    public function test_clearing_video_cache_keeps_waiting_long_video(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $story = $this->make('2026-12-26');
        Storage::disk('public')->put('yt/week-9999.mp4', 'old');
        app(YoutubeService::class)->clearVideoCache();
        Storage::disk('public')->assertExists(Long::mp4($story));
        Storage::disk('public')->assertMissing('yt/week-9999.mp4');
    }
}
