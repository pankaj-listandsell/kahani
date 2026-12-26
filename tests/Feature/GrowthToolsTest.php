<?php

namespace Tests\Feature;

use App\Models\AiUsage;
use App\Models\CardMetric;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\InstagramService;
use App\Support\BestTime;
use App\Support\ContentCalendar;
use App\Support\GeminiClient;
use App\Support\PostSlots;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** 🤖 AI Quota, 🎯 Best time par auto-post, 🗓️ Content Calendar. */
class GrowthToolsTest extends TestCase
{
    /** @var list<string> "10:00 → pool 1" */
    private array $log = [];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        URL::forceRootUrl('http://localhost');

        foreach (['ai_usages', 'card_metrics', 'part_cards', 'parts', 'stories', 'settings', 'users'] as $t) {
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
            $t->string('image_path')->nullable(); $t->longText('text')->nullable(); $t->longText('answer_text')->nullable();
            $t->text('ig_caption')->nullable(); $t->text('yt_caption')->nullable();
            $t->string('ig_media_id')->nullable(); $t->string('yt_video_id')->nullable(); $t->string('fb_post_id')->nullable();
            foreach (['ig', 'fb', 'yt'] as $p) {
                $t->string("{$p}_status")->nullable(); $t->timestamp("{$p}_posted_at")->nullable(); $t->text("{$p}_error")->nullable();
            }
            $t->json('traits')->nullable();
            $t->timestamps();
        });
        Schema::create('card_metrics', function (Blueprint $t) {
            $t->id(); $t->foreignId('part_card_id'); $t->string('platform', 4);
            foreach (['views', 'reach', 'likes', 'comments', 'saves', 'shares'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            $t->decimal('avg_watch_seconds', 8, 2)->nullable(); $t->decimal('avg_watch_percent', 6, 2)->nullable(); $t->json('retention')->nullable();
            $t->string('permalink', 500)->nullable(); $t->timestamp('fetched_at')->nullable(); $t->timestamps();
        });
        Schema::create('ai_usages', function (Blueprint $t) {
            $t->id(); $t->date('day'); $t->unsignedBigInteger('user_id')->default(0);
            $t->string('key_hash', 40); $t->string('key_mask', 24)->nullable(); $t->string('model', 80); $t->string('feature', 60);
            foreach (['requests', 'ok_count', 'limit_count', 'daily_limit_count', 'error_count'] as $c) {
                $t->unsignedInteger($c)->default(0);
            }
            $t->unsignedBigInteger('tokens')->default(0); $t->unsignedInteger('day_limit')->nullable(); $t->timestamps();
            $t->unique(['day', 'user_id', 'key_hash', 'model', 'feature'], 'ai_usages_unique');
        });
    }

    private function user(string $email = 'a@example.com', string $role = 'admin'): User
    {
        return User::create(['name' => 'A', 'email' => $email, 'password' => 'x', 'role' => $role]);
    }

    /** @return list<PartCard> */
    private function cards(User $user, string $type, int $count, array $story = [], array $card = []): array
    {
        static $n = 0;
        $n++;
        $s = Story::create($story + ['user_id' => $user->id, 'title' => "{$type} {$n}", 'slug' => "{$type}-{$n}", 'type' => $type, 'status' => 'published']);
        $part = Part::create(['story_id' => $s->id, 'sort_order' => 1, 'body' => 'x']);

        return array_map(fn (int $o) => PartCard::create($card + ['part_id' => $part->id, 'sort_order' => $o, 'text' => "{$type} {$o}"]), range(1, $count));
    }

    /* ===================================================================
     |  🤖 AI Quota
     * =================================================================== */

    /** Google ka asli 429 jawab (log se): roz ki limit 20, model gemini-3.5-flash. */
    private function quota429(): array
    {
        return ['error' => [
            'code'    => 429,
            'message' => "You exceeded your current quota.\n* Quota exceeded for metric: generativelanguage.googleapis.com/generate_content_free_tier_requests, limit: 20, model: gemini-3.5-flash\nPlease retry in 39s.",
            'status'  => 'RESOURCE_EXHAUSTED',
            'details' => [
                ['@type' => 'type.googleapis.com/google.rpc.QuotaFailure', 'violations' => [[
                    'quotaMetric' => 'generativelanguage.googleapis.com/generate_content_free_tier_requests',
                    'quotaId'     => 'GenerateRequestsPerDayPerProjectPerModel-FreeTier',
                    'quotaValue'  => '20',
                ]]],
                ['@type' => 'type.googleapis.com/google.rpc.RetryInfo', 'retryDelay' => '39s'],
            ],
        ]];
    }

    public function test_every_gemini_request_is_counted_per_key_model_and_studio(): void
    {
        config()->set('services.gemini.key', 'key-AAAA-1111,key-BBBB-2222');
        config()->set('services.gemini.keys', '');
        Http::fake(fn ($request) => $request->header('x-goog-api-key')[0] === 'key-AAAA-1111'
            ? Http::response($this->quota429(), 429)
            : Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]], 'usageMetadata' => ['totalTokenCount' => 123]]));

        $ask = fn () => GeminiClient::generateContent('gemini-3.5-flash', ['contents' => []], 10, ['feature' => 'rashifal']);
        $this->assertTrue($ask()->successful());
        $this->assertTrue($ask()->successful()); // key A ab cooldown me — sirf key B chalti hai

        $a = AiUsage::where('key_hash', sha1('key-AAAA-1111'))->sole();
        $this->assertSame([1, 0, 1, 1, 20], [$a->requests, $a->ok_count, $a->limit_count, $a->daily_limit_count, $a->day_limit]);
        $this->assertSame('rashifal', $a->feature);
        $this->assertSame(AiUsage::today(), substr((string) $a->day, 0, 10));
        $this->assertStringNotContainsString('AAAA-1111', (string) $a->key_mask . $a->key_hash); // poori key kahin nahi

        $b = AiUsage::where('key_hash', sha1('key-BBBB-2222'))->sole();
        $this->assertSame([2, 2, 0, 246], [$b->requests, $b->ok_count, $b->limit_count, (int) $b->tokens]);
    }

    public function test_usage_table_missing_never_breaks_the_ai_call(): void
    {
        Schema::drop('ai_usages'); // live par migrate abhi na chala ho
        config()->set('services.gemini.key', 'key-AAAA-1111');
        Http::fake(['*' => Http::response(['candidates' => []])]);

        $this->assertTrue(GeminiClient::generateContent('gemini-3.5-flash', ['contents' => []])->successful());
    }

    public function test_ai_quota_page_shows_limit_left_and_studio_and_hides_other_users(): void
    {
        $admin = $this->user();
        $other = $this->user('b@example.com', 'user');
        config()->set('services.gemini.key', 'key-AAAA-1111');
        $row = fn (array $x) => AiUsage::create($x + ['day' => AiUsage::today(), 'key_hash' => sha1('key-AAAA-1111'), 'key_mask' => 'key-AA…1111', 'model' => 'gemini-3.5-flash']);
        $row(['user_id' => $admin->id, 'feature' => 'rashifal', 'requests' => 9, 'ok_count' => 8, 'limit_count' => 1, 'day_limit' => 20, 'tokens' => 5000]);
        $row(['user_id' => $other->id, 'feature' => 'pandit_studio', 'requests' => 4, 'ok_count' => 4]);

        // Admin: sabka — 12 safal, limit 20 → 8 bachi
        $this->actingAs($admin)->get(route('admin.ai_usage.index'))->assertOk()
            ->assertSee('Roz ki limit')->assertSee('Rashifal')->assertSee('Pandit Video Studio')
            ->assertViewHas('keys', fn ($keys) => $keys[0]['models'][0]['ok'] === 12 && $keys[0]['models'][0]['left'] === 8)
            ->assertViewHas('totals', fn ($t) => $t['requests'] === 13 && $t['limited'] === 1);

        // Doosra user: studio ka hisaab sirf apna. Par key server ki shared hai — uski limit sabke istemal se
        // ghatti hai, isliye key ki line me sabka jod (12), aur server key ke akshar use nahi dikhte.
        $this->actingAs($other)->get(route('admin.ai_usage.index'))->assertOk()
            ->assertSee('Pandit Video Studio')->assertDontSee('🔯 Rashifal')->assertDontSee('key-AA')
            ->assertViewHas('totals', fn ($t) => $t['requests'] === 4)
            ->assertViewHas('keys', fn ($keys) => $keys[0]['models'][0]['ok'] === 12 && $keys[0]['models'][0]['left'] === 8
                && $keys[0]['mask'] === 'server ki key');
    }

    public function test_daily_limit_hit_means_nothing_left_until_reset(): void
    {
        $admin = $this->user();
        config()->set('services.gemini.key', 'key-AAAA-1111');
        AiUsage::create(['day' => AiUsage::today(), 'user_id' => $admin->id, 'key_hash' => sha1('key-AAAA-1111'), 'model' => 'gemini-3.5-flash',
            'feature' => 'rashifal', 'requests' => 6, 'ok_count' => 5, 'limit_count' => 1, 'daily_limit_count' => 1, 'day_limit' => 20]);

        $this->actingAs($admin)->get(route('admin.ai_usage.index'))->assertOk()
            ->assertSee('aaj ki khatam')
            ->assertViewHas('keys', fn ($keys) => $keys[0]['models'][0]['left'] === 0 && $keys[0]['models'][0]['day_over']);
    }

    /* ===================================================================
     |  🎯 Best time
     * =================================================================== */

    /** Ek post: $hour baje gaya tha, itne views. */
    private function metric(User $user, string $type, int $hour, int $views): void
    {
        [$card] = $this->cards($user, $type, 1, [], ['ig_status' => 'posted', 'ig_posted_at' => now()->subDays(5)->setTime($hour, 5)]);
        CardMetric::create(['part_card_id' => $card->id, 'platform' => 'ig', 'views' => $views]);
    }

    public function test_without_data_best_hours_are_the_usual_evening_and_lunch(): void
    {
        $user = $this->user();

        $this->assertSame([19, 20, 21], BestTime::pick($user->id, 'ig', 3));
        $this->assertSame([12, 19, 20, 21], BestTime::pick($user->id, 'ig', 4));
        $this->assertSame(0, BestTime::sampleSize($user->id, 'ig'));
    }

    public function test_best_hours_follow_real_views_compared_within_the_same_content_type(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 10:00'));
        $user = $this->user();

        // Rashifal hamesha zyada views laata hai (raat 9 baje jaata hai) — par apne hi type se tulna me wo aam hai.
        // Shayari subah 8 baje apne average se 3 guna chalti hai, raat 9 baje kamzor.
        foreach (range(1, 4) as $i) {
            $this->metric($user, 'rashifal', 21, 5000);
            $this->metric($user, 'shayari', 8, 900);
            $this->metric($user, 'shayari', 21, 100);
            $this->metric($user, 'shayari', 15, 100);
        }

        $stats = BestTime::hourStats($user->id, 'ig');
        $this->assertSame(4, $stats[8]['posts']);
        $this->assertGreaterThan($stats[21]['rel'], $stats[8]['rel'], 'subah 8 > raat 9, bhale raat 9 ke kul views zyada hain');
        $this->assertContains(8, BestTime::pick($user->id, 'ig', 2));
        $this->assertNotContains(15, BestTime::pick($user->id, 'ig', 6), 'kamzor ghanta nahi chuna jaata');
    }

    /** Instagram: 18:00 / 18:30 / 19:00 ki window, aaj ka rashifal (2 card) + pool (shayari). */
    private function seedInstagram(bool $bestTime): User
    {
        $user = $this->user();
        $set = fn (string $k, string $v) => Setting::putFor($user->id, $k, $v);
        $set('ig_access_token', 't');
        $set('ig_auto_enabled', '1');
        $set('ig_auto_windows', json_encode([['start' => '18:00', 'end' => '19:00', 'interval' => 30]]));
        if ($bestTime) {
            $set('ig_best_time', '1');
            $set('ig_best_per_day', '1');
            $set('ig_best_hours', json_encode(['date' => '2026-12-26', 'count' => 1, 'hours' => [10]]));
        }

        $this->cards($user, 'rashifal', 2, ['category' => '2026-12-26']);
        $this->cards($user, 'shayari', 3);

        $this->mock(InstagramService::class, function ($m) {
            $m->shouldReceive('forUser')->andReturnSelf();
            $m->shouldReceive('isConfigured')->andReturn(true);
            $m->shouldReceive('postCard')->andReturnUsing(function (PartCard $card) {
                $card->update(['ig_status' => 'posted']);
                $this->log[] = now()->format('H:i') . ' → ' . $card->part->story->type;

                return 'id';
            });
        });

        return $user;
    }

    private function runInstagram(string $from, string $to): void
    {
        for ($t = Carbon::parse($from); $t->lte(Carbon::parse($to)); $t->addMinutes(15)) {
            $this->travelTo($t->copy());
            Artisan::call('instagram:auto-post');
        }
    }

    public function test_best_time_off_posts_everything_on_the_time_windows(): void
    {
        $this->seedInstagram(false);
        $this->runInstagram('2026-12-26 09:00', '2026-12-26 20:00');

        $this->assertSame(['18:00 → rashifal', '18:30 → rashifal', '19:00 → shayari'], $this->log);
    }

    public function test_best_time_on_sends_pool_at_best_hour_and_keeps_rashifal_on_windows(): void
    {
        $user = $this->seedInstagram(true);
        $this->runInstagram('2026-12-26 09:00', '2026-12-26 20:00');

        // 10 baje (best ghanta) sirf ek pool post; rashifal apni window par; 19:00 ka window-slot pool se nahi bharta
        $this->assertSame(['10:00 → shayari', '18:00 → rashifal', '18:30 → rashifal'], $this->log);
        $this->assertSame(
            [['min' => 600, 'lane' => 'pool'], ['min' => 1080, 'lane' => 'dated'], ['min' => 1110, 'lane' => 'dated'], ['min' => 1140, 'lane' => 'dated']],
            PostSlots::forDay($user->id, 'ig', Carbon::parse('2026-12-26'))
        );
    }

    public function test_best_time_slot_is_caught_later_in_the_same_hour_but_never_twice(): void
    {
        $this->seedInstagram(true);
        $this->runInstagram('2026-12-26 10:30', '2026-12-26 12:00'); // cron 10:00 par band tha

        $this->assertSame(['10:30 → shayari'], $this->log);
    }

    public function test_best_time_setting_is_saved_from_the_auto_post_form(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put(route('admin.facebook.autopost'), ['fb_auto_enabled' => '1', 'fb_best_time' => '1', 'fb_best_per_day' => '40'])
            ->assertRedirect();
        $this->assertTrue(BestTime::enabled($user->id, 'fb'));
        $this->assertSame(BestTime::MAX_PER_DAY, BestTime::perDay($user->id, 'fb'));

        $this->actingAs($user)->put(route('admin.facebook.autopost'), ['fb_auto_enabled' => '1'])->assertRedirect();
        $this->assertFalse(BestTime::enabled($user->id, 'fb'));
    }

    /* ===================================================================
     |  🗓️ Content Calendar
     * =================================================================== */

    public function test_calendar_fills_slots_from_pool_and_warns_when_content_runs_out(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 09:00'));
        $user = $this->user();
        Setting::putFor($user->id, 'fb_page_token', 't');
        Setting::putFor($user->id, 'fb_auto_enabled', '1');
        Setting::putFor($user->id, 'fb_auto_windows', json_encode([['start' => '18:00', 'end' => '20:00', 'interval' => 60]]));
        $this->cards($user, 'shayari', 4); // roz 3 slot → kal ke 2 slot khaali

        $fb = ContentCalendar::build($user->id)['platforms']['fb'];
        $kinds = fn (string $date) => array_column($fb['days'][$date]['items'], 'kind');

        $this->assertSame(['pool', 'pool', 'pool'], $kinds('2026-12-26'));
        $this->assertSame(['pool', 'empty', 'empty'], $kinds('2026-12-27'));
        $this->assertSame([4, 3, '2026-12-27', 1], [$fb['pool_total'], $fb['slots_day'], $fb['first_empty'], $fb['days_left']]);

        $this->actingAs($user)->get(route('admin.calendar.index'))->assertOk()
            ->assertSee('Facebook: sirf aaj ka content bacha hai')
            ->assertSee('Khaali')
            ->assertSee('connect nahi'); // Instagram / YouTube jude nahi
    }

    public function test_calendar_puts_rashifal_first_and_marks_unsaved_days_instead_of_draining_pool(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 09:00'));
        $user = $this->user();
        Setting::putFor($user->id, 'ig_access_token', 't');
        Setting::putFor($user->id, 'ig_auto_enabled', '1');
        Setting::putFor($user->id, 'ig_auto_windows', json_encode([['start' => '18:00', 'end' => '18:10', 'interval' => 5]]));
        Setting::putFor($user->id, Story::RASHI_ADVANCE_KEY, '18:00'); // shaam 6 se kal ka rashifal
        $this->cards($user, 'rashifal', 2, ['category' => '2026-12-27']);
        $this->cards($user, 'shayari', 1);

        $cal = ContentCalendar::build($user->id);
        $ig = $cal['platforms']['ig'];

        // Aaj shaam: kal (27) ka rashifal, phir pool
        $this->assertSame(['🔯 Rashifal 27 Dec', '🔯 Rashifal 27 Dec', '🎲 Pool me se'], array_column($ig['days']['2026-12-26']['items'], 'label'));
        // Kal shaam: 28 ka rashifal abhi save nahi → uske 2 slot "abhi save nahi", teesra khaali (pool khatam)
        $this->assertSame(['expected', 'expected', 'empty'], array_column($ig['days']['2026-12-27']['items'], 'kind'));
        // Aaj (26) ka rashifal save nahi — yaad dilao; kal (27) ka hai
        $texts = array_column($cal['alerts'], 'text');
        $this->assertNotEmpty(array_filter($texts, fn ($t) => str_contains($t, 'Aaj (26 Dec) ka rashifal save nahi')));
        $this->assertEmpty(array_filter($texts, fn ($t) => str_contains($t, 'Kal (27 Dec)')));
    }

    public function test_calendar_hides_slots_that_already_passed_today_and_counts_posts_done(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 19:30'));
        $user = $this->user();
        Setting::putFor($user->id, 'yt_refresh_token', 't');
        Setting::putFor($user->id, 'yt_auto_enabled', '1');
        Setting::putFor($user->id, 'yt_auto_windows', json_encode([['start' => '18:00', 'end' => '21:00', 'interval' => 60]]));
        $this->cards($user, 'varshphal', 5);
        $this->cards($user, 'shayari', 5); // YouTube par "sirf jyotish" — ye pool me nahi
        $this->cards($user, 'varshphal', 1, [], ['yt_status' => 'posted', 'yt_video_id' => 'v1', 'yt_posted_at' => now()->subHour()]);

        $yt = ContentCalendar::build($user->id)['platforms']['yt'];

        $this->assertSame(['varshphal' => 5], $yt['pool']);
        $this->assertSame(['20:00', '21:00'], array_column($yt['days']['2026-12-26']['items'], 'time'));
        $this->assertSame(1, $yt['days']['2026-12-26']['posted']);
    }
}
