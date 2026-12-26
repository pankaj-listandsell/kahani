<?php

namespace App\Console\Commands;

use App\Models\CardMetric;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\FacebookService;
use App\Services\InstagramService;
use App\Services\YoutubeService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/**
 * Har user ke posted cards ke asli numbers laao aur `card_metrics` me save karo.
 *  - Instagram: likes, comments + insights (views, reach, saved, shares)
 *  - YouTube:   views, likes, comments
 *  - Facebook:  reactions, comments, shares + insights (token me read_insights ho to views/reach)
 * Sirf pichhle N din ke posts (purane posts ke numbers kam badalte hain, API calls bachti hain).
 */
class FetchAnalytics extends Command
{
    protected $signature = 'analytics:fetch {--user= : Sirf is user id ke liye} {--days=60 : Itne din purane posts tak}';

    protected $description = 'Instagram / YouTube / Facebook se har post ke views, likes, comments laakar save karo';

    /** Insights me pehle ye metrics maango; koi metric media type par na chale to chhota set. */
    private const IG_METRICS = ['views,reach,saved,shares', 'reach,saved,shares', 'reach'];

    /** Reel ho to sabse pehle ye: saath me average watch time (millisecond). Photo par ye fail hota hai → upar wale set. */
    private const IG_REEL_METRICS = 'views,reach,saved,shares,ig_reels_avg_watch_time';

    /** Ek run me itne YouTube videos ka retention curve (har video = 1 API call). */
    private const RETENTION_PER_RUN = 10;

    /** FB post insights — Meta metrics ke naam badalte rehte hain, isliye fallback list (pehla jo chale). */
    private const FB_POST_METRICS = ['post_media_view,post_total_media_view_unique', 'post_impressions,post_impressions_unique', 'post_impressions_unique'];

    /** FB video / reel insights. */
    private const FB_VIDEO_METRICS = [
        'blue_reels_play_count,post_impressions_unique,post_video_avg_time_watched', // + average watch time (millisecond)
        'blue_reels_play_count,post_impressions_unique',
        'total_video_views,total_video_impressions_unique',
        'total_video_views',
    ];

    /** card_metrics me watch-time ke column hain? (live par migrate baaki ho to purana kaam chalta rahe) */
    private ?bool $watchColumns = null;

    private function watchColumns(): bool
    {
        return $this->watchColumns ??= \Illuminate\Support\Facades\Schema::hasColumn('card_metrics', 'avg_watch_seconds');
    }

    public function handle(InstagramService $instagram, YoutubeService $youtube, FacebookService $facebook): int
    {
        $since = now()->subDays(max(1, (int) $this->option('days')));

        foreach ($this->userIds() as $uid) {
            // Ek platform ka error baaki platforms / users ko na roke
            foreach ([
                'Instagram' => fn () => $this->fetchInstagram($instagram->forUser($uid), $uid, $since),
                'YouTube'   => fn () => $this->fetchYoutube($youtube->forUser($uid), $uid, $since),
                'Facebook'  => fn () => $this->fetchFacebook($facebook->forUser($uid), $uid, $since),
            ] as $name => $fn) {
                try {
                    $fn();
                } catch (\Throwable $e) {
                    $this->warn("User #{$uid}: {$name} analytics fail — " . $e->getMessage());
                }
            }

            // 🧠 Naye numbers aa gaye — "kya chal raha hai" aur best time dobara ginein
            try {
                $this->rememberLengths($uid, $since);
            } catch (\Throwable $e) {
                $this->warn("User #{$uid}: video ki lambai naap nahi paye — " . $e->getMessage());
            }
            \App\Support\ContentInsights::forget($uid);
            foreach (['ig', 'yt', 'fb'] as $prefix) {
                \App\Support\BestTime::forget($uid, $prefix);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Bane-banaye videos (cards/vp-….mp4) jinki lambai abhi yaad nahi — file se naap kar card par rakh do
     * (naye videos ki lambai studio save karte waqt hi aa jaati hai). Ek run me 40 tak.
     */
    private function rememberLengths(int $uid, $since): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('part_cards', 'traits')) {
            return;
        }

        PartCard::whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
            ->where('image_path', 'like', \App\Support\PrebuiltReel::PREFIX . '%')
            ->where(fn ($q) => $q->where('ig_posted_at', '>=', $since)->orWhere('yt_posted_at', '>=', $since)->orWhere('fb_posted_at', '>=', $since))
            ->get()
            ->filter(fn (PartCard $c) => ! isset($c->traits['seconds']))
            ->take(40)
            ->each(fn (PartCard $c) => \App\Support\VideoTraits::rememberLength($c));
    }

    /**
     * Ek hi post (video id) kai cards par likha ho sakta hai — jaise YouTube Short / FB video jo
     * poore part (3-13 cards) se banta hai. Metric sirf PEHLE card par rakho, warna views N guna gine jaate.
     * Baaki cards ke purane (duplicate) metrics hata do.
     */
    private function onePerPost(Collection $cards, string $idColumn, string $platform): Collection
    {
        $groups = $cards->groupBy($idColumn);

        $dupeIds = $groups->flatMap(fn (Collection $g) => $g->sortBy('id')->slice(1)->pluck('id'))->all();
        if ($dupeIds) {
            CardMetric::whereIn('part_card_id', $dupeIds)->where('platform', $platform)->delete();
        }

        return $groups->map(fn (Collection $g) => $g->sortBy('id')->first())->values();
    }

    /** Jin users ka IG token, YT refresh token ya FB page token hai. */
    private function userIds(): Collection
    {
        $ids = Setting::whereIn('key', ['ig_access_token', 'yt_refresh_token', 'fb_page_token'])
            ->whereNotNull('value')->where('value', '!=', '')
            ->pluck('user_id')->unique();

        if ($only = $this->option('user')) {
            $ids = $ids->filter(fn ($id) => (int) $id === (int) $only);
        }

        return $ids->values();
    }

    private function cardsFor(int $uid, string $prefix, string $idColumn, $since): Collection
    {
        return PartCard::whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
            ->where("{$prefix}_status", 'posted')
            ->whereNotNull($idColumn)
            ->where("{$prefix}_posted_at", '>=', $since)
            ->get();
    }

    private function fetchInstagram(InstagramService $ig, int $uid, $since): void
    {
        if (! $ig->isConfigured()) {
            return;
        }

        $cards = $this->cardsFor($uid, 'ig', 'ig_media_id', $since);
        $base = $ig->apiBase();
        $token = (string) $ig->token();
        $saved = 0;
        // Reel jaati ho tabhi watch time maango (photo par wo metric fail hota hai — ek call bekaar)
        $postsReels = in_array(Setting::getFor($uid, 'ig_post_type', 'image'), ['reel', 'mix70', 'mix50'], true);

        foreach ($cards->chunk(20) as $chunk) {
            // Pool me network error exception ki tarah nahi, value ki tarah aata hai (neeche Response check)
            $fields = Http::pool(fn (Pool $pool) => $chunk->map(
                fn (PartCard $c) => $pool->as((string) $c->id)->timeout(20)
                    ->get("{$base}/{$c->ig_media_id}", ['fields' => 'like_count,comments_count,permalink', 'access_token' => $token])
            )->all());

            foreach ($chunk as $c) {
                $res = $fields[(string) $c->id] ?? null;
                if (! $res instanceof Response || ! $res->successful()) {
                    continue; // post delete ho gaya / token issue
                }

                $insights = $this->igInsights($base, $token, (string) $c->ig_media_id, $postsReels || \App\Support\PrebuiltReel::is($c));

                $attrs = [
                    'likes'      => $res->json('like_count'),
                    'comments'   => $res->json('comments_count'),
                    'permalink'  => $res->json('permalink'),
                    'fetched_at' => now(),
                ];
                // Insights na mile (network/permission) to pichhle saved numbers mat mitao
                if ($insights) {
                    $attrs += [
                        'views'  => $insights['views'] ?? null,
                        'reach'  => $insights['reach'] ?? null,
                        'saves'  => $insights['saved'] ?? null,
                        'shares' => $insights['shares'] ?? null,
                    ];
                    if (isset($insights['ig_reels_avg_watch_time']) && $this->watchColumns()) {
                        $attrs['avg_watch_seconds'] = round($insights['ig_reels_avg_watch_time'] / 1000, 2);
                    }
                }

                CardMetric::updateOrCreate(['part_card_id' => $c->id, 'platform' => 'ig'], $attrs);
                $saved++;
            }
        }

        $this->info("User #{$uid}: Instagram {$saved}/{$cards->count()} posts updated");
    }

    /** @return array<string,int> metric name → value */
    private function igInsights(string $base, string $token, string $mediaId, bool $reel = false): array
    {
        foreach ($reel ? [self::IG_REEL_METRICS, ...self::IG_METRICS] : self::IG_METRICS as $metric) {
            try {
                $res = Http::timeout(20)->get("{$base}/{$mediaId}/insights", ['metric' => $metric, 'access_token' => $token]);
            } catch (\Throwable $e) {
                return []; // network issue — is post ke insights chhod do, baaki chalte rahein
            }
            if (! $res->successful()) {
                continue; // is media type par koi metric support nahi — chhota set try karo
            }

            $out = [];
            foreach ($res->json('data', []) as $m) {
                $value = $m['values'][0]['value'] ?? $m['total_value']['value'] ?? null;
                if (is_numeric($value)) {
                    $out[$m['name']] = (int) $value;
                }
            }

            return $out;
        }

        return [];
    }

    private function fetchYoutube(YoutubeService $yt, int $uid, $since): void
    {
        if (! $yt->isConfigured()) {
            return;
        }

        $cards = $this->onePerPost($this->cardsFor($uid, 'yt', 'yt_video_id', $since), 'yt_video_id', 'yt');
        if ($cards->isEmpty()) {
            return;
        }

        try {
            $stats = $yt->videoStats($cards->pluck('yt_video_id')->all());
        } catch (\Throwable $e) {
            $this->warn("User #{$uid}: YouTube stats fail — " . $e->getMessage());

            return;
        }

        // ⏱ Watch time (YouTube Analytics) — nayi permission ho tabhi. Fail ho to views/likes phir bhi save hon.
        $watch = [];
        $watchError = null;
        $canWatch = $this->watchColumns() && $yt->canAnalytics();
        if ($canWatch) {
            try {
                $watch = $yt->videoWatchStats($cards->pluck('yt_video_id')->all(), $since);
            } catch (\Throwable $e) {
                $watchError = $e->getMessage();
                $this->warn("User #{$uid}: YouTube watch time fail — " . $watchError);
            }
        }

        $saved = 0;
        foreach ($cards as $c) {
            if (! $s = $stats[$c->yt_video_id] ?? null) {
                continue;
            }

            $attrs = [
                'views'      => $s['views'],
                'likes'      => $s['likes'],
                'comments'   => $s['comments'],
                'permalink'  => 'https://youtube.com/shorts/' . $c->yt_video_id,
                'fetched_at' => now(),
            ];
            if ($w = $watch[$c->yt_video_id] ?? null) {
                $attrs += ['avg_watch_seconds' => round($w['avg_seconds'], 2), 'avg_watch_percent' => $w['avg_percent'] !== null ? round($w['avg_percent'], 2) : null];
            }

            CardMetric::updateOrCreate(['part_card_id' => $c->id, 'platform' => 'yt'], $attrs);
            $saved++;
        }

        if ($canWatch && $watchError === null) {
            $watchError = $this->fetchRetention($yt, $cards);
        }
        // Analytics page par dikhane ke liye: watch time aa raha hai ya kyun nahi
        \Illuminate\Support\Facades\Cache::forever("yt_watch_status.{$uid}", [
            'at'    => now()->toIso8601String(),
            'scope' => $yt->canAnalytics(),
            'error' => $watchError,
        ]);

        $this->info("User #{$uid}: YouTube {$saved}/{$cards->count()} videos updated");
    }

    /**
     * Retention curve (log video kahan chhodte hain) — har video ka ek alag call, isliye ek run me thode hi:
     * jinka curve abhi nahi aaya, 3+ din purane (YouTube ka data 2-3 din late aata hai), zyada views wale pehle.
     * Data na mile to khaali [] save hota hai (baar-baar wahi video na poochhein).
     *
     * @return string|null  error (ho to)
     */
    private function fetchRetention(YoutubeService $yt, Collection $cards): ?string
    {
        $byCard = $cards->filter(fn (PartCard $c) => $c->yt_posted_at?->lt(now()->subDays(3)))->keyBy('id');
        $rows = CardMetric::whereIn('part_card_id', $byCard->keys())->where('platform', 'yt')
            ->whereNull('retention')->where('views', '>=', 20)
            ->orderByDesc('views')->limit(self::RETENTION_PER_RUN)->get();

        foreach ($rows as $row) {
            $card = $byCard[$row->part_card_id];
            try {
                $row->update(['retention' => $yt->videoRetention((string) $card->yt_video_id, $card->yt_posted_at->copy()->subDay())]);
            } catch (\Throwable $e) {
                return $e->getMessage(); // permission / API band / limit — is run me aur nahi
            }
        }

        return null;
    }

    /**
     * Facebook Page posts: reactions, comments, shares + insights (views / reach).
     * fb_post_id me "PAGEID_POSTID" = photo/feed post; sirf number = video / reel id.
     */
    private function fetchFacebook(FacebookService $fb, int $uid, $since): void
    {
        if (! $fb->isConfigured()) {
            return;
        }

        $cards = $this->onePerPost($this->cardsFor($uid, 'fb', 'fb_post_id', $since), 'fb_post_id', 'fb');
        $base = $fb->apiBase();
        $token = (string) $fb->token();
        $saved = 0;

        foreach ($cards as $c) {
            $id = (string) $c->fb_post_id;
            $isVideo = ! str_contains($id, '_');

            try {
                $res = Http::timeout(20)->get("{$base}/{$id}", [
                    'fields'       => $isVideo
                        ? 'permalink_url,likes.summary(true).limit(0),comments.summary(true).limit(0)'
                        : 'permalink_url,shares,reactions.summary(true).limit(0),comments.summary(true).limit(0)',
                    'access_token' => $token,
                ]);
            } catch (\Throwable $e) {
                continue; // network — agli baar
            }
            if (! $res->successful()) {
                continue; // post delete / permission
            }

            $insights = $this->fbInsights($base, $token, $id, $isVideo);
            $permalink = (string) $res->json('permalink_url');

            $attrs = [
                'likes'      => $res->json($isVideo ? 'likes.summary.total_count' : 'reactions.summary.total_count'),
                'comments'   => $res->json('comments.summary.total_count'),
                'shares'     => $res->json('shares.count'),
                'permalink'  => $permalink !== '' ? (str_starts_with($permalink, 'http') ? $permalink : 'https://www.facebook.com' . $permalink) : null,
                'fetched_at' => now(),
            ];
            if ($insights) {
                $attrs += [
                    'views' => $insights['blue_reels_play_count'] ?? $insights['total_video_views'] ?? $insights['post_media_view'] ?? $insights['post_impressions'] ?? null,
                    'reach' => $insights['post_impressions_unique'] ?? $insights['post_total_media_view_unique'] ?? $insights['total_video_impressions_unique'] ?? null,
                ];
                if (isset($insights['post_video_avg_time_watched']) && $this->watchColumns()) {
                    $attrs['avg_watch_seconds'] = round($insights['post_video_avg_time_watched'] / 1000, 2);
                }
            }

            CardMetric::updateOrCreate(['part_card_id' => $c->id, 'platform' => 'fb'], $attrs);
            $saved++;
        }

        $this->info("User #{$uid}: Facebook {$saved}/{$cards->count()} posts updated");
    }

    /** @return array<string,int> metric name → value */
    private function fbInsights(string $base, string $token, string $id, bool $isVideo): array
    {
        $edge = $isVideo ? 'video_insights' : 'insights';

        foreach ($isVideo ? self::FB_VIDEO_METRICS : self::FB_POST_METRICS as $metric) {
            try {
                $res = Http::timeout(20)->get("{$base}/{$id}/{$edge}", ['metric' => $metric, 'access_token' => $token]);
            } catch (\Throwable $e) {
                return [];
            }
            if (! $res->successful()) {
                continue; // metric naam purana / is post type par nahi — agla set
            }

            $out = [];
            foreach ($res->json('data', []) as $m) {
                $value = $m['values'][0]['value'] ?? $m['total_value']['value'] ?? null;
                if (is_numeric($value)) {
                    $out[$m['name']] = (int) $value;
                }
            }
            if ($out) {
                return $out;
            }
        }

        return [];
    }
}
