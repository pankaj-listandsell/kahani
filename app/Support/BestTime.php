<?php

namespace App\Support;

use App\Models\CardMetric;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * 🎯 Best time par auto-post.
 *
 * Har platform ke liye: pichhle 60 din ke posts se dekho ki kis ghante post kiye gaye posts
 * apne jaise posts ke average se behtar chale, aur roz ke N post unhi ghanto me rakho.
 *
 *  - Score = views + 20 × interactions (Smart Pick wala hi), par har post ka score USKE TYPE ke
 *    average se bhaag diya jaata hai — warna "subah rashifal jaata hai isliye subah achha" jaisa
 *    galat nateeja nikalta.
 *  - Kam data wale ghante ek aam andaze (dopahar 12–2, shaam 6–11 thoda behtar, raat 12–6 kharab)
 *    ki taraf jhuke rehte hain; jis ghante kabhi post nahi hua use thoda bonus milta hai taaki
 *    wo bhi kabhi aazmaya jaaye.
 *
 * ON hone par sirf "pool" content (video / card jo kisi bhi din ja sakta hai) best ghanto par jaata hai.
 * Tarikh wala content (rashifal, panchang) time windows par hi rehta hai — uska samay tay hota hai.
 *
 * $prefix = 'ig' | 'yt' | 'fb'.
 */
class BestTime
{
    /** Roz zyada se zyada itne best-time post (ek ghante me ek). */
    public const MAX_PER_DAY = 12;

    /** Itne posts jitna bharosa aam andaze par (kam data me andaza haavi, zyada me asli numbers). */
    private const PRIOR_WEIGHT = 3;

    /**
     * Na aazmaye ghante ka halka bonus (posts badhne par ghatta hai) — itna hi ki barabari me naya ghanta
     * aazmaya jaaye; jo ghanta asli numbers me achha nikla hai use ye peeche nahi karta.
     */
    private const EXPLORE_BONUS = 0.05;

    public static function enabled(int $uid, string $prefix): bool
    {
        return Setting::getFor($uid, "{$prefix}_best_time", '0') === '1';
    }

    /** Roz kitne post best time par. Set na ho to time windows ke slots jitne (1–12). */
    public static function perDay(int $uid, string $prefix): int
    {
        $saved = (int) Setting::getFor($uid, "{$prefix}_best_per_day", '0');
        $n = $saved > 0 ? $saved : (count(PostSlots::manual($uid, $prefix)) ?: 3);

        return max(1, min(self::MAX_PER_DAY, $n));
    }

    /**
     * Aam andaza (data na ho tab): panel ke "Best" preset jaisa — shaam 6–11 aur dopahar 12–2 behtar,
     * raat 12 se subah 6 kharab. Numbers me halka farq isliye ki bina data ke pehle shaam ke ghante chune jaayein.
     */
    private const PRIOR = [20 => 1.12, 19 => 1.11, 21 => 1.10, 12 => 1.09, 18 => 1.08, 13 => 1.07, 22 => 1.06];

    public static function prior(int $hour): float
    {
        return self::PRIOR[$hour] ?? ($hour <= 5 ? 0.6 : 1.0);
    }

    /**
     * Har ghante (0–23) ka hisaab.
     *
     * @return array<int, array{posts:int, views:float, rel:float, rank:float}>
     *   posts = us ghante ke posts, views = unke average views,
     *   rel = apne type ke average se kitna guna (1.0 = barabar), rank = chunne ka number.
     */
    public static function hourStats(int $uid, string $prefix): array
    {
        try {
            return Cache::remember("besttime.stats.{$uid}.{$prefix}", now()->addHour(), fn () => self::stats(self::posts($uid, $prefix)));
        } catch (\Throwable $e) {
            // Numbers padh nahi paye (DB ki gadbad) — settings page / auto-post na ruke: sirf aam andaza, cache nahi
            return self::stats(collect());
        }
    }

    /** Pichhle 60 din ke gine jaane layak posts: [hour, type, views, score]. */
    private static function posts(int $uid, string $prefix): \Illuminate\Support\Collection
    {
        // 24 ghante se naye posts nahi — unke views abhi badh rahe hote hain
        return CardMetric::query()
            ->join('part_cards', 'part_cards.id', '=', 'card_metrics.part_card_id')
            ->join('parts', 'parts.id', '=', 'part_cards.part_id')
            ->join('stories', 'stories.id', '=', 'parts.story_id')
            ->where('stories.user_id', $uid)
            ->where('card_metrics.platform', $prefix)
            ->whereBetween("part_cards.{$prefix}_posted_at", [now()->subDays(60), now()->subDay()])
            ->get([
                "part_cards.{$prefix}_posted_at as posted_at", 'stories.type',
                'card_metrics.views', 'card_metrics.likes', 'card_metrics.comments', 'card_metrics.saves', 'card_metrics.shares',
            ])
            ->map(fn ($r) => [
                'hour'  => Carbon::parse($r->posted_at)->hour,
                'type'  => $r->type ?: 'story',
                'views' => (int) $r->views,
                'score' => (int) $r->views + 20 * ((int) $r->likes + (int) $r->comments + (int) $r->saves + (int) $r->shares),
            ]);
    }

    /** @return array<int, array{posts:int, views:float, rel:float, rank:float}> */
    private static function stats(\Illuminate\Support\Collection $rows): array
    {
        $overall = max(1.0, (float) $rows->avg('score'));
        // Type ka apna average (kam se kam 3 posts), warna sabka
        $typeMean = $rows->groupBy('type')->filter(fn ($g) => $g->count() >= 3)->map(fn ($g) => max(1.0, (float) $g->avg('score')));
        $byHour = $rows->groupBy('hour');

        $stats = [];
        for ($h = 0; $h < 24; $h++) {
            $g = $byHour->get($h, collect());
            $n = $g->count();
            $sumRel = $g->sum(fn ($r) => $r['score'] / ($typeMean[$r['type']] ?? $overall));
            $rel = ($sumRel + self::PRIOR_WEIGHT * self::prior($h)) / ($n + self::PRIOR_WEIGHT);

            $stats[$h] = [
                'posts' => $n,
                'views' => $n ? round((float) $g->avg('views'), 1) : 0.0,
                'rel'   => round($rel, 3),
                'rank'  => round($rel + self::EXPLORE_BONUS / sqrt($n + 1), 4),
            ];
        }

        return $stats;
    }

    /** Stats me kitne posts gine gaye (page par "kitne data se" dikhane ke liye). */
    public static function sampleSize(int $uid, string $prefix): int
    {
        return (int) array_sum(array_column(self::hourStats($uid, $prefix), 'posts'));
    }

    /**
     * Abhi ke data se sabse achhe N ghante (chhote se bade kram me).
     *
     * @return list<int>
     */
    public static function pick(int $uid, string $prefix, int $count): array
    {
        $stats = self::hourStats($uid, $prefix);
        $hours = array_keys($stats);
        // rank zyada pehle; barabar ho to pehle wala ghanta
        usort($hours, fn (int $a, int $b) => [$stats[$b]['rank'], $a] <=> [$stats[$a]['rank'], $b]);
        $top = array_slice($hours, 0, max(1, min(self::MAX_PER_DAY, $count)));
        sort($top);

        return $top;
    }

    /**
     * Us din ke best ghante. Aaj ke ghante din me ek baar tay hokar save ho jaate hain — warna
     * analytics update hote hi beech din me slot badal jaate (koi post chhoot jaata ya do baar jaata).
     *
     * @return list<int>
     */
    public static function hoursFor(int $uid, string $prefix, ?CarbonInterface $day = null): array
    {
        $day ??= now();
        $count = self::perDay($uid, $prefix);

        if (! $day->isToday()) {
            return self::pick($uid, $prefix, $count); // aage ke din: abhi ka andaza
        }

        $saved = json_decode((string) Setting::getFor($uid, "{$prefix}_best_hours", ''), true);
        if (is_array($saved) && ($saved['date'] ?? '') === $day->toDateString() && (int) ($saved['count'] ?? 0) === $count) {
            return array_values(array_map('intval', (array) ($saved['hours'] ?? [])));
        }

        $hours = self::pick($uid, $prefix, $count);
        Setting::putFor($uid, "{$prefix}_best_hours", json_encode(['date' => $day->toDateString(), 'count' => $count, 'hours' => $hours]));

        return $hours;
    }

    /**
     * Abhi koi best-time slot due hai (is ghante ka slot, jo abhi tak use nahi hua)? Uska samay, warna null.
     * Slot HH:00 par hota hai aur poore ghante (HH:59 tak) pakda ja sakta hai.
     */
    public static function dueSlot(int $uid, string $prefix, CarbonInterface $now): ?CarbonInterface
    {
        if (! self::enabled($uid, $prefix) || ! in_array($now->hour, self::hoursFor($uid, $prefix, $now), true)) {
            return null;
        }

        $slot = $now->copy()->minute(0)->second(0);
        $last = Setting::getFor($uid, self::lastKey($prefix));

        return $last && Carbon::parse($last)->greaterThanOrEqualTo($slot) ? null : $slot;
    }

    /**
     * Auto-post settings form se Best Time ka switch + "roz kitne post" save karo (teeno platform ke form me ek hi).
     * Roz ki ginti badalne par aaj ke ghante dobara chune jaate hain.
     */
    public static function saveFromRequest(\Illuminate\Http\Request $request, int $uid, string $prefix): void
    {
        $count = max(1, min(self::MAX_PER_DAY, (int) $request->input("{$prefix}_best_per_day", self::perDay($uid, $prefix))));

        Setting::putFor($uid, "{$prefix}_best_time", $request->boolean("{$prefix}_best_time") ? '1' : '0');
        Setting::putFor($uid, "{$prefix}_best_per_day", (string) $count);
    }

    /**
     * Settings page ke liye saar: ON hai ya nahi, roz kitne, aaj ke ghante, kitne posts ke data se.
     *
     * @return array{enabled:bool, per_day:int, hours:list<string>, sample:int}
     */
    public static function summary(int $uid, string $prefix): array
    {
        $enabled = self::enabled($uid, $prefix);
        $count = self::perDay($uid, $prefix);
        // OFF ho to sirf andaza dikhao (kuch save nahi hota); ON ho to aaj ke tay ghante
        $hours = $enabled ? self::hoursFor($uid, $prefix) : self::pick($uid, $prefix, $count);

        return [
            'enabled' => $enabled,
            'per_day' => $count,
            'hours'   => array_map(fn (int $h) => sprintf('%02d:00', $h), $hours),
            'sample'  => self::sampleSize($uid, $prefix),
        ];
    }

    /** Best-time (pool) lane ka "aakhri post kab" — time windows wali lane se alag. */
    public static function lastKey(string $prefix): string
    {
        return "{$prefix}_auto_best_last_at";
    }

    public static function forget(int $uid, string $prefix): void
    {
        Cache::forget("besttime.stats.{$uid}.{$prefix}");
    }
}
