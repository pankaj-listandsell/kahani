<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\FacebookService;
use App\Services\YoutubeService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** ⏰ "Kal nu aaj": asli youtube:auto-post / facebook:auto-post command, kai din ki ghadi ke saath. */
class RashifalAdvanceAutoPostTest extends TestCase
{
    /** @var array<string, list<string>> platform => ["12 18:00 → 13 daily", …] */
    private array $log = [];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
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
    }

    /** 12 se 16 Dec tak har din: daily full video + best 6 rashi. */
    private function seedDays(string $window, int $interval, string $advance): User
    {
        $user = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'x', 'role' => 'admin']);
        $set = fn ($k, $v) => Setting::putFor($user->id, $k, $v);
        [$from, $to] = explode('-', $window);
        foreach (['yt', 'fb'] as $p) {
            $set("{$p}_auto_enabled", '1');
            $set("{$p}_auto_windows", json_encode([['start' => $from, 'end' => $to, 'interval' => $interval]]));
        }
        $set('yt_refresh_token', 'r');
        $set('fb_page_token', 't');
        $set(Story::RASHI_ADVANCE_KEY, $advance);

        foreach (range(12, 16) as $d) {
            foreach (['rashifal_daily_video' => 1, 'rashifal' => 6] as $type => $n) {
                $story = Story::create(['user_id' => $user->id, 'title' => "{$type} {$d}", 'slug' => "{$type}-{$d}", 'type' => $type,
                    'category' => "2026-12-{$d}", 'status' => 'published']);
                $part = Part::create(['story_id' => $story->id, 'sort_order' => 1, 'body' => 'R']);
                foreach (range(1, $n) as $o) {
                    PartCard::create(['part_id' => $part->id, 'sort_order' => $o, 'text' => $type === 'rashifal' ? "{$d} rashi{$o}" : "{$d} daily"]);
                }
                if ($n === 1) {
                    Storage::disk('public')->put("yt/week-{$part->id}.mp4", 'x');
                }
            }
        }

        $done = function (string $p, PartCard $card) {
            $card->update(["{$p}_status" => 'posted']);
            $this->log[$p][] = now()->format('d H:i') . ' → ' . $card->text;

            return 'id';
        };
        $this->mock(YoutubeService::class, function ($m) use ($done) {
            $m->shouldReceive('forUser')->andReturnSelf();
            $m->shouldReceive('isConfigured')->andReturn(true);
            $m->shouldReceive('postCard')->andReturnUsing(fn ($c) => $done('yt', $c));
            $m->shouldReceive('postWeekVideo')->andReturnUsing(fn ($p) => $done('yt', $p->cards->first()));
        });
        $this->mock(FacebookService::class, function ($m) use ($done) {
            $m->shouldReceive('forUser')->andReturnSelf();
            $m->shouldReceive('isConfigured')->andReturn(true);
            $m->shouldReceive('postReel')->andReturnUsing(fn ($c) => $done('fb', $c));
            $m->shouldReceive('postWeekVideo')->andReturnUsing(fn ($p) => $done('fb', $p->cards->first()));
        });

        return $user;
    }

    private function runClock(string $from, string $to): void
    {
        for ($t = Carbon::parse($from); $t->lte(Carbon::parse($to)); $t->addMinutes(15)) {
            $this->travelTo($t->copy());
            Artisan::call('youtube:auto-post');
            Artisan::call('facebook:auto-post');
        }
    }

    public function test_evening_window_posts_tomorrow_first_every_day(): void
    {
        $this->seedDays('18:00-23:00', 60, '18:00'); // 6 slot, 7 video roz
        $this->runClock('2026-12-12 17:00', '2026-12-14 23:45');

        foreach (['yt', 'fb'] as $p) {
            $this->assertCount(18, $this->log[$p]);
            foreach ([12, 13, 14] as $i => $d) {
                $k = $d + 1;
                $this->assertSame(
                    ["{$d} 18:00 → {$k} daily", ...array_map(fn ($n) => "{$d} " . (18 + $n) . ":00 → {$k} rashi{$n}", range(1, 5))],
                    array_slice($this->log[$p], $i * 6, 6), "{$p} din {$d}"
                );
            }
        }
    }

    /** Dopahar + shaam ki windows (9 slot): roz sab kuch ek baar, kal wala shaam 6 se. */
    public function test_day_and_evening_windows_post_everything_once(): void
    {
        $user = $this->seedDays('12:00-23:00', 60, '18:00');
        $this->runClock('2026-12-12 11:00', '2026-12-13 23:45');

        foreach (['yt', 'fb'] as $p) {
            $this->assertSame('12 12:00 → 12 daily', $this->log[$p][0]);
            $this->assertSame('12 17:00 → 12 rashi5', $this->log[$p][5]);
            $this->assertSame('12 18:00 → 13 daily', $this->log[$p][6]);
            $this->assertSame('13 12:00 → 13 rashi6', $this->log[$p][12]);
            $texts = array_map(fn ($l) => explode(' → ', $l)[1], $this->log[$p]);
            $this->assertSame($texts, array_values(array_unique($texts)), 'duplicate post');
        }
    }

    /** Advance time ke baad sirf kal ka jaata hai — aaj ka bacha skip (kabhi upload nahi); setting band ho to kal ka kabhi nahi. */
    public function test_after_advance_time_todays_leftovers_are_skipped_and_off_means_same_day_only(): void
    {
        $user = $this->seedDays('18:00-23:30', 30, '18:00');
        $this->runClock('2026-12-12 18:00', '2026-12-12 23:45');
        foreach (['yt', 'fb'] as $p) {
            // 12 slot khaali the, par sirf 13 ke 7 (daily + 6 rashi) gaye — 12 ka ek bhi nahi
            $this->assertSame(
                ['12 18:00 → 13 daily', ...array_map(fn ($n) => '12 ' . sprintf('%02d:%02d', 18 + intdiv($n * 30, 60), ($n * 30) % 60) . " → 13 rashi{$n}", range(1, 6))],
                $this->log[$p], $p
            );
        }
        // Agle din bhi 12 ka bacha nahi jaata
        $this->log = [];
        $this->runClock('2026-12-13 00:00', '2026-12-13 17:45');
        $this->assertSame([], $this->log, '12 ke bache video skip hi rahe');

        Setting::putFor($user->id, Story::RASHI_ADVANCE_KEY, '');
        $this->log = [];
        $this->runClock('2026-12-14 18:00', '2026-12-14 23:45');
        foreach (['yt', 'fb'] as $p) {
            $this->assertCount(7, $this->log[$p]);
            $this->assertStringEndsWith('→ 14 rashi6', end($this->log[$p]));
        }
    }
}
