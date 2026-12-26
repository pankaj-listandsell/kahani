<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CardMetric;
use App\Models\PartCard;
use App\Models\Story;
use App\Services\FollowerTracker;
use App\Services\YoutubeService;
use App\Support\BestTime;
use App\Support\ContentInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;

/**
 * Sirf ASLI data: post counts DB se, views/likes/comments `card_metrics` se
 * (jo `analytics:fetch` har 6 ghante Instagram / YouTube se laata hai).
 */
class AnalyticsController extends Controller
{
    public function index(Request $request, FollowerTracker $followerTracker)
    {
        $user = auth()->user();
        $scope = fn ($q) => $q->whereHas('part.story', fn ($s) => $user->isAdmin() ? $s : $s->where('user_id', $user->id));

        $counts = [
            'ig_posts' => PartCard::where($scope)->where('ig_status', 'posted')->count(),
            'yt_posts' => PartCard::where($scope)->where('yt_status', 'posted')->count(),
            'fb_posts' => PartCard::where($scope)->where('fb_status', 'posted')->count(),
        ];
        $counts['total_posts'] = array_sum($counts);

        $metrics = CardMetric::with('card.part.story')
            ->whereHas('card', $scope)
            ->get()
            ->filter(fn (CardMetric $m) => $m->card?->part?->story);

        $platform = fn (string $p) => $metrics->where('platform', $p);

        return view('admin.analytics.index', [
            'counts'      => $counts,
            'totals'      => ['ig' => $this->totals($platform('ig')), 'yt' => $this->totals($platform('yt')), 'fb' => $this->totals($platform('fb'))],
            'byType'      => $this->groupStats($metrics, fn (CardMetric $m) => $m->card->part->story->type ?: 'story'),
            'byLanguage'  => $this->groupStats($metrics, fn (CardMetric $m) => $m->card->part->story->language ?: 'hindi'),
            'bestHours'   => $this->bestHours($platform('ig')),
            'topPosts'    => $metrics->sortByDesc(fn (CardMetric $m) => [(int) $m->views, $m->interactions()])->take(10)->values(),
            'lastFetched' => $metrics->max('fetched_at'),
            'followers'   => $followerTracker->summary($user->id, 30),
            // 🎯 Har platform ke best ghante (Best Time auto-post inhi se chalta hai)
            'bestTime'    => $this->bestTime($user->id),
            // ⏱ Watch time + retention
            'watch'       => $this->watch($metrics),
            'ytWatch'     => $this->youtubeWatchStatus($user->id),
            // 🧠 Kaunsa hook / lambai / awaaz chal rahi hai (is user ke apne posts)
            'insights'    => ContentInsights::report($user->id),
            'categoryBreakdown' => Story::when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
                ->selectRaw('category, COUNT(*) as count')
                ->whereNotNull('category')
                ->groupBy('category')
                ->orderByDesc('count')
                ->take(5)
                ->get(),
        ]);
    }

    /**
     * Har platform: Best Time ka saar + data wale sabse achhe 3 ghante (kam se kam 3 posts).
     *
     * @return array<string, array>
     */
    private function bestTime(int $uid): array
    {
        $out = [];
        foreach (['ig' => 'Instagram', 'yt' => 'YouTube', 'fb' => 'Facebook'] as $prefix => $name) {
            $proven = collect(BestTime::hourStats($uid, $prefix))
                ->filter(fn (array $h) => $h['posts'] >= 3)
                ->sortByDesc('rel')->take(3)
                ->map(fn (array $h, int $hour) => ['time' => sprintf('%02d:00', $hour)] + $h)->values()->all();

            $out[$prefix] = ['name' => $name, 'proven' => $proven] + BestTime::summary($uid, $prefix);
        }

        return $out;
    }

    /**
     * Watch time: har platform ka average (jahan mila), aur YouTube ke top videos ka retention curve.
     *
     * @return array{platforms: array<string, array>, curves: Collection}
     */
    private function watch(Collection $metrics): array
    {
        $platforms = [];
        foreach (['ig' => 'Instagram Reels', 'yt' => 'YouTube', 'fb' => 'Facebook Reels'] as $prefix => $name) {
            $rows = $metrics->where('platform', $prefix)->filter(fn (CardMetric $m) => $m->avg_watch_seconds > 0);
            if ($rows->isEmpty()) {
                continue;
            }
            $percent = $rows->filter(fn (CardMetric $m) => $m->avg_watch_percent > 0);
            $platforms[$prefix] = [
                'name'    => $name,
                'posts'   => $rows->count(),
                'seconds' => round($rows->avg('avg_watch_seconds'), 1),
                'percent' => $percent->isNotEmpty() ? (int) round($percent->avg('avg_watch_percent')) : null,
            ];
        }

        $curves = $metrics->where('platform', 'yt')
            ->filter(fn (CardMetric $m) => is_array($m->retention) && count($m->retention) >= 20)
            ->sortByDesc(fn (CardMetric $m) => (int) $m->views)->take(6)
            ->map(fn (CardMetric $m) => ['metric' => $m, 'facts' => $m->retentionFacts(), 'points' => $this->sparkline($m->retention)])
            ->values();

        return ['platforms' => $platforms, 'curves' => $curves];
    }

    /** Retention curve → SVG polyline ke points (160 × 44 ka dabba; 100% upar, 0% neeche). */
    private function sparkline(array $curve, int $w = 160, int $h = 44): string
    {
        $n = count($curve);

        $pad = 3; // line upar / neeche ke kinare par kate nahi

        return collect($curve)->map(fn ($ratio, int $i) => round($i / max(1, $n - 1) * $w, 1) . ','
            . round($pad + (1 - min(1.0, max(0.0, (float) $ratio))) * ($h - 2 * $pad), 1))->implode(' ');
    }

    /**
     * YouTube watch time ka haal: null = channel juda hi nahi; 'scope' = nayi permission chahiye;
     * 'error' = Google ka error (jaise Analytics API band); 'ok'.
     *
     * @return array{state:string, error:?string}|null
     */
    private function youtubeWatchStatus(int $uid): ?array
    {
        $yt = app(YoutubeService::class)->forUser($uid);
        if (! $yt->isConfigured()) {
            return null;
        }
        if (! $yt->canAnalytics()) {
            return ['state' => 'scope', 'error' => null];
        }
        $error = \Illuminate\Support\Facades\Cache::get("yt_watch_status.{$uid}")['error'] ?? null;

        return ['state' => $error ? 'error' : 'ok', 'error' => $error];
    }

    /** "Abhi update karo" — sirf is user ke posts ke numbers turant laao. */
    public function refresh()
    {
        @set_time_limit(300);

        try {
            Artisan::call('analytics:fetch', ['--user' => auth()->id()]);
            app(FollowerTracker::class)->fetch(auth()->id());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Analytics update nahi ho paya: ' . $e->getMessage());
        }

        return back()->with('success', '🔄 Analytics update ho gaya.');
    }

    /** "Abhi check karo" — followers ki ginti turant laao (cron har ghante bhi karta hai). */
    public function refreshFollowers(FollowerTracker $tracker)
    {
        @set_time_limit(120);

        try {
            $tracker->fetch(auth()->id());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Followers check nahi ho paye: ' . $e->getMessage());
        }

        return back()->with('success', '👥 Followers update ho gaye.');
    }

    /** @return array{posts:int,views:int,likes:int,comments:int,saves:int,shares:int} */
    private function totals(Collection $rows): array
    {
        return [
            'posts'    => $rows->count(),
            'views'    => (int) $rows->sum('views'),
            'likes'    => (int) $rows->sum('likes'),
            'comments' => (int) $rows->sum('comments'),
            'saves'    => (int) $rows->sum('saves'),
            'shares'   => (int) $rows->sum('shares'),
        ];
    }

    /**
     * Group (studio type / language) ke hisaab se: posts, avg views, avg interactions.
     *
     * @return Collection<int, array{name:string,posts:int,avg_views:float,avg_interactions:float}>
     */
    private function groupStats(Collection $metrics, \Closure $key): Collection
    {
        return $metrics->groupBy($key)->map(fn (Collection $rows, $name) => [
            'name'             => (string) $name,
            'posts'            => $rows->count(),
            'avg_views'        => round($rows->avg(fn ($m) => (int) $m->views), 1),
            'avg_interactions' => round($rows->avg(fn ($m) => $m->interactions()), 1),
        ])->sortByDesc('avg_views')->values();
    }

    /**
     * Kis ghante post kiye gaye IG posts ko sabse zyada views mile (kam se kam 2 posts wale ghante).
     *
     * @return Collection<int, array{time:string,posts:int,avg_views:float,avg_interactions:float}>
     */
    private function bestHours(Collection $igRows): Collection
    {
        return $igRows->filter(fn ($m) => $m->card->ig_posted_at)
            ->groupBy(fn ($m) => $m->card->ig_posted_at->hour)
            ->filter(fn ($rows) => $rows->count() >= 2)
            ->map(fn ($rows, $hour) => [
                'time'             => sprintf('%02d:00 – %02d:00', $hour, ($hour + 1) % 24),
                'posts'            => $rows->count(),
                'avg_views'        => round($rows->avg(fn ($m) => (int) $m->views), 1),
                'avg_interactions' => round($rows->avg(fn ($m) => $m->interactions()), 1),
            ])
            ->sortByDesc(fn ($r) => [$r['avg_views'], $r['avg_interactions']])
            ->take(5)
            ->values();
    }
}
