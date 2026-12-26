<?php

namespace Tests\Feature;

use App\Console\Commands\Concerns\HandlesAutoPostFailures;
use App\Models\CardMetric;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\YoutubeService;
use App\Support\ContentInsights;
use App\Support\YoutubePlaylists;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** ⏱ Watch time + retention, 📚 YouTube playlists, 💬 comment auto-reply, 🧠 hook / design learning. */
class YoutubeGrowthTest extends TestCase
{
    private const ALL_SCOPES = 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly '
        . 'https://www.googleapis.com/auth/youtube.force-ssl https://www.googleapis.com/auth/yt-analytics.readonly';

    private const OLD_SCOPES = 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        URL::forceRootUrl('http://localhost');
        $this->travelTo(Carbon::parse('2026-12-26 12:00'));
        config()->set('services.youtube.client_id', 'cid');
        config()->set('services.youtube.client_secret', 'secret');

        foreach (['card_metrics', 'part_cards', 'parts', 'stories', 'settings', 'users'] as $t) {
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
            $t->text('description')->nullable(); $t->string('cover_image')->nullable();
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
    }

    private function user(string $scopes = self::ALL_SCOPES): User
    {
        $user = User::create(['name' => 'A', 'email' => uniqid() . '@example.com', 'password' => 'x', 'role' => 'admin']);
        foreach ([
            'yt_refresh_token' => 'r', 'yt_access_token' => 'tok', 'yt_token_expires' => (string) (time() + 3600),
            'yt_channel_id' => 'UC-me', 'yt_scopes' => $scopes,
        ] as $k => $v) {
            Setting::putFor($user->id, $k, $v);
        }

        return $user;
    }

    private function card(User $user, string $type, array $card = [], array $story = [], array $part = []): PartCard
    {
        static $n = 0;
        $n++;
        $s = Story::create($story + ['user_id' => $user->id, 'title' => "{$type} {$n}", 'slug' => "{$type}-{$n}", 'type' => $type, 'status' => 'published']);
        $p = Part::create($part + ['story_id' => $s->id, 'sort_order' => 1, 'body' => 'x']);

        return PartCard::create($card + ['part_id' => $p->id, 'sort_order' => 1, 'text' => "{$type} {$n}"]);
    }

    private function ytCard(User $user, string $type, string $video, array $card = [], array $story = [], array $part = []): PartCard
    {
        return $this->card($user, $type, $card + ['yt_status' => 'posted', 'yt_video_id' => $video, 'yt_posted_at' => now()->subDays(5)], $story, $part);
    }

    /* ===================================================================
     |  Nayi permission
     * =================================================================== */

    public function test_connect_asks_for_new_permissions_and_remembers_what_google_granted(): void
    {
        $user = $this->user(self::OLD_SCOPES);
        $yt = app(YoutubeService::class)->forUser($user->id);

        $this->assertStringContainsString(urlencode('https://www.googleapis.com/auth/youtube.force-ssl'), $yt->authUrl('s'));
        $this->assertStringContainsString(urlencode('https://www.googleapis.com/auth/yt-analytics.readonly'), $yt->authUrl('s'));
        $this->assertFalse($yt->canManage());   // purana connection
        $this->assertFalse($yt->canAnalytics());

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'new', 'refresh_token' => 'r2', 'expires_in' => 3600, 'scope' => self::ALL_SCOPES]),
            'www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [['id' => 'UC-me', 'snippet' => ['title' => 'Mera Channel']]]]),
        ]);
        $yt->exchangeCode('code');

        $this->assertTrue($yt->canManage());
        $this->assertTrue($yt->canAnalytics());

        // YouTube page: purane connection par "nayi permission do" dikhe, naye par nahi
        $old = $this->user(self::OLD_SCOPES);
        $this->actingAs($old)->get(route('admin.youtube.index'))->assertOk()->assertSee('Nayi permission do')->assertSee('YouTube Analytics API');
        $this->actingAs($user)->get(route('admin.youtube.index'))->assertOk()->assertDontSee('Nayi permission do')->assertSee('sabki permission hai');
    }

    /* ===================================================================
     |  ⏱ Watch time + retention
     * =================================================================== */

    private function fakeYoutubeAnalytics(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/youtube/v3/videos')) {
                return Http::response(['items' => [['id' => 'vid1', 'statistics' => ['viewCount' => '900', 'likeCount' => '40', 'commentCount' => '3']]]]);
            }
            if (str_contains($url, 'youtubeanalytics.googleapis.com/v2/reports')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
                if ($q['dimensions'] === 'video') {
                    return Http::response([
                        'columnHeaders' => [['name' => 'video'], ['name' => 'views'], ['name' => 'estimatedMinutesWatched'], ['name' => 'averageViewDuration'], ['name' => 'averageViewPercentage']],
                        'rows'          => [['vid1', 900, 180, 12, 60.0]],
                    ]);
                }

                // Retention: 100 point — shuru me 100%, 30% par ek dum girav, ant me 20%
                return Http::response(['rows' => array_map(
                    fn (int $i) => [round(($i + 1) / 100, 2), $i < 30 ? 1.0 - $i * 0.005 : ($i < 35 ? 0.85 - ($i - 29) * 0.08 : max(0.2, 0.45 - ($i - 35) * 0.004))],
                    range(0, 99)
                )]);
            }

            return Http::response([], 404);
        });
    }

    public function test_youtube_watch_time_and_retention_are_saved_when_permission_exists(): void
    {
        $user = $this->user();
        $card = $this->ytCard($user, 'varshphal', 'vid1');
        $this->fakeYoutubeAnalytics();

        Artisan::call('analytics:fetch', ['--user' => $user->id]);

        $m = CardMetric::where('part_card_id', $card->id)->where('platform', 'yt')->sole();
        $this->assertSame([900, 12.0, 60.0], [(int) $m->views, $m->avg_watch_seconds, $m->avg_watch_percent]);
        $this->assertSame(20.0, $m->videoSeconds());           // 12 sec = 60% → video 20 sec ka
        $this->assertCount(100, $m->retention);

        $facts = $m->retentionFacts();
        $this->assertSame(93, $facts['hook']);                 // 3 sec = video ka 15% → 93% bache
        $this->assertSame(35, $facts['half_at']);              // 35% par aadhe log ja chuke
        $this->assertEqualsWithDelta(31, $facts['drop_at'], 2); // sabse bada girav 30% ke aas-paas
        $this->assertNull(Cache::get("yt_watch_status.{$user->id}")['error']);

        // Analytics page par dikhe
        $this->actingAs($user)->get(route('admin.analytics.index'))->assertOk()
            ->assertSee('Log kitna dekhte hain')->assertSee('Shuru ke 3 sec ke baad')->assertSee('Sabse bada girav')
            ->assertDontSee('nayi permission chahiye');
    }

    public function test_without_new_permission_views_still_update_and_analytics_api_is_not_called(): void
    {
        $user = $this->user(self::OLD_SCOPES);
        $card = $this->ytCard($user, 'varshphal', 'vid1');
        $this->fakeYoutubeAnalytics();

        Artisan::call('analytics:fetch', ['--user' => $user->id]);

        $m = CardMetric::where('part_card_id', $card->id)->sole();
        $this->assertSame(900, (int) $m->views);
        $this->assertNull($m->avg_watch_seconds);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'youtubeanalytics'));
        $this->actingAs($user)->get(route('admin.analytics.index'))->assertOk()->assertSee('nayi permission chahiye');
    }

    public function test_google_error_is_shown_instead_of_breaking_the_fetch(): void
    {
        $user = $this->user();
        $card = $this->ytCard($user, 'varshphal', 'vid1');
        Http::fake(fn ($request) => str_contains($request->url(), 'youtubeanalytics')
            ? Http::response(['error' => ['message' => 'YouTube Analytics API has not been used in project 123 before or it is disabled.']], 403)
            : Http::response(['items' => [['id' => 'vid1', 'statistics' => ['viewCount' => '50']]]]));

        Artisan::call('analytics:fetch', ['--user' => $user->id]);

        $this->assertSame(50, (int) CardMetric::where('part_card_id', $card->id)->sole()->views);
        $this->actingAs($user)->get(route('admin.analytics.index'))->assertOk()
            ->assertSee('has not been used in project 123')->assertSee('YouTube Analytics API');
    }

    public function test_instagram_reel_watch_time_is_saved_in_seconds_and_photo_posts_still_work(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'ig@example.com', 'password' => 'x', 'role' => 'admin']);
        Setting::putFor($user->id, 'ig_access_token', 'IGAAtest');
        Setting::putFor($user->id, 'ig_post_type', 'mix50');
        $reel = $this->card($user, 'shayari', ['ig_status' => 'posted', 'ig_media_id' => 'reel1', 'ig_posted_at' => now()->subDays(2)]);
        $photo = $this->card($user, 'shayari', ['ig_status' => 'posted', 'ig_media_id' => 'photo1', 'ig_posted_at' => now()->subDays(2)]);

        Http::fake(function ($request) {
            $url = urldecode($request->url());
            if (! str_contains($url, '/insights')) {
                return Http::response(['like_count' => 5, 'comments_count' => 1, 'permalink' => 'https://instagram.com/p/x']);
            }
            // Photo par watch-time wala metric chalta hi nahi → poori request fail
            if (str_contains($url, 'photo1') && str_contains($url, 'ig_reels_avg_watch_time')) {
                return Http::response(['error' => ['message' => 'metric not supported']], 400);
            }
            $data = [['name' => 'views', 'values' => [['value' => 700]]], ['name' => 'reach', 'values' => [['value' => 500]]]];
            if (str_contains($url, 'ig_reels_avg_watch_time')) {
                $data[] = ['name' => 'ig_reels_avg_watch_time', 'values' => [['value' => 8400]]]; // millisecond
            }

            return Http::response(['data' => $data]);
        });

        Artisan::call('analytics:fetch', ['--user' => $user->id]);

        $this->assertSame(8.4, CardMetric::where('part_card_id', $reel->id)->sole()->avg_watch_seconds);
        $photoMetric = CardMetric::where('part_card_id', $photo->id)->sole();
        $this->assertSame([700, null], [(int) $photoMetric->views, $photoMetric->avg_watch_seconds]);
    }

    /* ===================================================================
     |  📚 Playlists
     * =================================================================== */

    public function test_each_rashi_gets_its_own_playlist_per_language(): void
    {
        $user = $this->user();
        $mesh = $this->ytCard($user, 'rashifal', 'v1', ['sort_order' => 1], ['language' => 'gujarati']);
        $meenLong = $this->ytCard($user, 'rashifal_long', 'v2', [], ['language' => 'hindi'], ['body' => json_encode(['rashi' => 11])]);
        $tulaVarsh = $this->ytCard($user, 'varshphal', 'v3', ['image_path' => 'cards/vp-tula-hindi-abc.jpg'], ['language' => 'hindi']);
        $vastu = $this->ytCard($user, 'vastu', 'v4', [], ['language' => 'gujarati']);
        $shayari = $this->ytCard($user, 'shayari', 'v5');

        $this->assertSame(['rashi-0-gujarati', 'મેષ રાશિ — રાશિફળ અને ભવિષ્ય'], array_values(array_intersect_key(YoutubePlaylists::for($mesh), ['key' => 1, 'title' => 1])));
        $this->assertSame('rashi-11-hindi', YoutubePlaylists::for($meenLong)['key']);
        $this->assertSame(['rashi-6-hindi', 'तुला राशि — राशिफल और भविष्य'], array_values(array_intersect_key(YoutubePlaylists::for($tulaVarsh), ['key' => 1, 'title' => 1])));
        $this->assertSame('વાસ્તુ ટિપ્સ', YoutubePlaylists::for($vastu)['title']);
        $this->assertNull(YoutubePlaylists::for($shayari));
    }

    public function test_uploaded_videos_are_added_to_playlists_once_and_playlist_is_reused(): void
    {
        $user = $this->user();
        $a = $this->ytCard($user, 'rashifal', 'v1', ['sort_order' => 1], ['language' => 'gujarati']);
        $b = $this->ytCard($user, 'rashifal', 'v2', ['sort_order' => 1], ['language' => 'gujarati']);
        $other = $this->ytCard($user, 'shayari', 'v9');

        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/playlistItems')) {
                return Http::response(['id' => 'item']);
            }
            if ($request->method() === 'GET') {
                return Http::response(['items' => [['id' => 'PL-old', 'snippet' => ['title' => 'Kuch aur']]]]); // channel par ye naam nahi hai
            }

            return Http::response(['id' => 'PL-mesh']); // nayi playlist bani
        });

        Artisan::call('youtube:sync-playlists', ['--user' => $user->id]);

        $this->assertSame('PL-mesh', $a->fresh()->traits['yt_playlist']);
        $this->assertSame('PL-mesh', $b->fresh()->traits['yt_playlist']);
        $this->assertSame('-', $other->fresh()->traits['yt_playlist']); // iski koi playlist nahi
        Http::assertSentCount(4); // 1 list + 1 playlist banana + 2 video jodna
        Http::assertSent(fn ($r) => str_contains($r->url(), '/playlistItems') && $r['snippet']['resourceId']['videoId'] === 'v1'
            && $r['snippet']['playlistId'] === 'PL-mesh' && $r['snippet']['position'] === 0);
        $this->assertSame(2, Cache::get("yt_playlist_status.{$user->id}")['added']);

        // Dobara chalane par kuch nahi jaata
        Artisan::call('youtube:sync-playlists', ['--user' => $user->id]);
        Http::assertSentCount(4);
    }

    public function test_playlists_do_nothing_without_permission_or_when_switched_off(): void
    {
        $old = $this->user(self::OLD_SCOPES);
        $this->ytCard($old, 'rashifal', 'v1', ['sort_order' => 1]);
        $off = $this->user();
        Setting::putFor($off->id, 'yt_playlists_enabled', '0');
        $this->ytCard($off, 'rashifal', 'v2', ['sort_order' => 1]);
        Http::fake();

        Artisan::call('youtube:sync-playlists');

        Http::assertNothingSent();
        $this->assertStringContainsString('dobara connect', Cache::get("yt_playlist_status.{$old->id}")['error']);
    }

    /* ===================================================================
     |  💬 Comment auto-reply
     * =================================================================== */

    private function thread(string $id, string $text, array $x = []): array
    {
        return [
            'id' => "t-{$id}",
            'snippet' => [
                'videoId' => $x['video'] ?? 'v1', 'totalReplyCount' => $x['replies'] ?? 0, 'canReply' => true,
                'topLevelComment' => ['id' => $id, 'snippet' => [
                    'textOriginal' => $text, 'authorChannelId' => ['value' => $x['author'] ?? 'UC-viewer'],
                    'publishedAt' => ($x['at'] ?? now()->subMinutes(5))->toIso8601String(),
                ]],
            ],
        ];
    }

    public function test_new_comments_get_one_reply_without_dm_line_and_old_or_answered_are_skipped(): void
    {
        $user = $this->user();
        Setting::putFor($user->id, 'yt_auto_reply_enabled', '1');
        Setting::putFor($user->id, 'yt_auto_reply_since', now()->subHour()->toIso8601String());
        Setting::putFor($user->id, 'ig_rashi_reply_enabled', '1');
        $this->ytCard($user, 'rashifal', 'v1', ['sort_order' => 1]);

        Http::fake(fn ($request) => $request->method() === 'GET'
            ? Http::response(['items' => [
                $this->thread('c-new', 'Mesh'),                                  // ✅ reply
                $this->thread('c-own', 'Dhanyavaad sabko', ['author' => 'UC-me']), // apna comment
                $this->thread('c-done', 'Tula', ['replies' => 1]),                 // koi jawab de chuka
                $this->thread('c-old', 'Kark', ['at' => now()->subHours(5)]),      // auto-reply ON hone se pehle ka
            ]])
            : Http::response(['id' => 'reply']));

        Artisan::call('youtube:auto-reply');

        Http::assertSentCount(2); // 1 list + 1 reply
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['snippet']['parentId'] === 'c-new'
            && str_contains($r['snippet']['textOriginal'], 'Mesh') && ! preg_match('/\bDM\b|📩/u', $r['snippet']['textOriginal']));
        $this->assertSame(1, Cache::get("yt_auto_reply_status.{$user->id}")['sent']);

        // Agle run me wahi comment dobara nahi (YouTube ne abhi reply count update na kiya ho tab bhi)
        Artisan::call('youtube:auto-reply');
        Http::assertSentCount(3); // sirf list
    }

    public function test_auto_reply_needs_the_switch_and_the_permission(): void
    {
        $noSwitch = $this->user();
        $old = $this->user(self::OLD_SCOPES);
        Setting::putFor($old->id, 'yt_auto_reply_enabled', '1');
        Http::fake();

        Artisan::call('youtube:auto-reply');

        Http::assertNothingSent();
        $this->assertNull(Cache::get("yt_auto_reply_status.{$noSwitch->id}"));
        $this->assertStringContainsString('dobara connect', Cache::get("yt_auto_reply_status.{$old->id}")['error']);

        // Switch form se ON hota hai aur "since" abhi ka lagta hai
        $this->actingAs($noSwitch)->put(route('admin.youtube.autopost'), ['yt_auto_reply_enabled' => '1'])->assertRedirect();
        $this->assertSame('1', Setting::getFor($noSwitch->id, 'yt_auto_reply_enabled'));
        $this->assertNotNull(Setting::getFor($noSwitch->id, 'yt_auto_reply_since'));
        $this->assertSame('0', Setting::getFor($noSwitch->id, 'yt_playlists_enabled')); // form me tick nahi tha
    }

    /* ===================================================================
     |  🧠 Hook / design learning
     * =================================================================== */

    public function test_hook_style_is_recognised_in_hindi_gujarati_and_roman(): void
    {
        $style = fn (string $h) => ContentInsights::hookStyle($h);

        $this->assertSame('chetavni', $style('सावधान! इन 3 राशियों को आज संभलकर रहना होगा'));
        $this->assertSame('chetavni', $style('આ ભૂલ ક્યારેય ન કરો'));
        $this->assertSame('sawaal', $style('क्या आपकी राशि में धन योग है?'));
        $this->assertSame('sawaal', $style('શું તમારી રાશિ નસીબદાર છે'));
        $this->assertSame('ginti', $style('૫ ઉપાય જે ધન લાવે'));
        $this->assertSame('ginti', $style('Top 3 lucky rashi'));
        $this->assertSame('raaz', $style('तुला राशि का रहस्य जानिए'));
        $this->assertSame('seedha', $style('आज का राशिफल — मेष'));
    }

    /** $count posts: is hook ke saath, itne views (Instagram, 5 din purane). */
    private function posts(User $user, string $hook, int $views, int $count = 4, array $traits = []): void
    {
        foreach (range(1, $count) as $i) {
            $card = $this->card($user, 'varshphal', ['ig_caption' => "{$hook} {$i}\n\n#rashifal", 'ig_status' => 'posted', 'ig_posted_at' => now()->subDays(5), 'traits' => $traits ?: null]);
            CardMetric::create(['part_card_id' => $card->id, 'platform' => 'ig', 'views' => $views]);
        }
    }

    public function test_report_smart_pick_and_ai_prompt_all_learn_from_the_best_hooks(): void
    {
        $user = $this->user();
        $this->posts($user, 'क्या आपकी राशि में ये योग है?', 3000, 4, ['seconds' => 25]);   // sawaal — khoob chala
        $this->posts($user, 'आज का दिन शुभ रहेगा', 400, 4, ['seconds' => 75]);              // seedha — kamzor
        $this->posts($user, 'सावधान रहें इस हफ्ते', 600, 4, ['seconds' => 75]);              // chetavni — theek

        // 1) Analytics report: sawaal sabse upar
        $report = ContentInsights::report($user->id);
        $this->assertSame(12, $report['posts']);
        $this->assertSame('sawaal', $report['dimensions']['style']['buckets'][0]['key']);
        $this->assertGreaterThan(1.5, $report['dimensions']['style']['buckets'][0]['rel']);
        $this->assertSame('s30', $report['dimensions']['length']['buckets'][0]['key']); // chhoti video behtar
        $this->assertStringContainsString('क्या आपकी राशि', $report['top'][0]['hook']);

        // 2) Smart Pick: sawaal wale card ka weight zyada, seedhe ka kam
        $q = $this->card($user, 'varshphal', ['ig_caption' => 'क्या तुला राशि का भाग्य बदलेगा?']);
        $plain = $this->card($user, 'varshphal', ['ig_caption' => 'तुला राशि वर्षफल']);
        $this->assertGreaterThan(1.2, ContentInsights::cardWeight($user->id, 'ig', $q));
        $this->assertLessThan(0.9, ContentInsights::cardWeight($user->id, 'ig', $plain));

        $picker = new class
        {
            use HandlesAutoPostFailures;

            public function pick(int $uid, array $cards): PartCard
            {
                return $this->pickByTraits($uid, 'ig', $cards);
            }
        };
        $picked = collect(range(1, 300))->map(fn () => $picker->pick($user->id, [$q, $plain])->id)->countBy();
        $this->assertGreaterThan($picked[$plain->id] * 1.5, $picked[$q->id], 'achha hook zyada baar chuna jaaye');

        // 3) AI prompt: usi type + bhasha ke top hook; doosri bhasha / type ke liye kuch nahi
        $block = ContentInsights::promptBlock($user->id, 'varshphal', 'hindi');
        $this->assertStringContainsString('क्या आपकी राशि में ये योग है?', $block);
        $this->assertStringNotContainsString('आज का दिन शुभ रहेगा', $block);
        $this->assertStringContainsString('Sawaal', $block);
        $this->assertSame('', ContentInsights::promptBlock($user->id, 'varshphal', 'gujarati'));
        $this->assertSame('', ContentInsights::promptBlock($user->id, 'shayari', 'hindi'));

        // 4) Analytics page par
        $this->actingAs($user)->get(route('admin.analytics.index'))->assertOk()
            ->assertSee('Kya chal raha hai')->assertSee('Sawaal')->assertSee('Sabse achhe hook');
    }

    public function test_ai_caption_prompt_carries_the_winning_hooks(): void
    {
        $user = $this->user();
        $this->posts($user, 'क्या आपकी राशि में ये योग है?', 3000);
        $this->posts($user, 'आज का दिन शुभ रहेगा', 300);
        $card = $this->card($user, 'varshphal', ['text' => 'तुला राशि वर्षफल 2027']);
        config()->set('services.gemini.key', 'k');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => "क्या तुला का भाग्य बदलेगा?\n\n#rashifal"]]]]]])]);

        app(\App\Services\AiCaptionService::class)->forCard($card);

        Http::assertSent(fn ($r) => str_contains($r['contents'][0]['parts'][0]['text'], "LEARN FROM THIS ACCOUNT'S BEST PERFORMERS")
            && str_contains($r['contents'][0]['parts'][0]['text'], 'क्या आपकी राशि में ये योग है?'));
    }

    public function test_studio_save_remembers_video_length_voice_engine_and_presenter(): void
    {
        $user = $this->user();
        $audio = 'tts/' . str_repeat('a', 40) . '.wav';
        Storage::disk('public')->put($audio . '.engine', 'edge');
        $this->app->instance('request', Request::create('/admin/pandit-studio/build', 'POST', ['duration' => '42.4', 'audio' => $audio, 'presenter' => 'pandit']));

        $card = $this->card($user, 'pandit_studio');

        $this->assertSame(['seconds' => 42, 'voice' => 'edge', 'theme' => 'pandit'], $card->fresh()->traits);

        // Aam request (video save nahi) me kuch nahi judta
        $this->app->instance('request', Request::create('/admin/stories', 'POST', ['title' => 'x']));
        $this->assertNull($this->card($user, 'shayari')->fresh()->traits);
    }
}
