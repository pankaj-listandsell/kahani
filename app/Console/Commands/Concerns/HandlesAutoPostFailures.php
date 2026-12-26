<?php

namespace App\Console\Commands\Concerns;

use App\Models\PartCard;
use App\Models\Setting;
use App\Support\BestTime;
use App\Support\IgTokenAlert;
use Illuminate\Support\Carbon;

/**
 * Auto-post commands (ig / yt / fb) ka failure handling.
 *
 * Pehle: koi bhi error aaye (token expire, quota khatam…) to slot khula rehta tha,
 * aur scheduler har minute AGLA card utha kar use bhi 'failed' kar deta tha —
 * ek window me dozens cards bekaar ho jaate the.
 *
 * Ab:
 *  - fail hone par bhi slot "use" ho jaata hai → agla try agle slot par,
 *  - account-level error (token/quota/permission/host) → card wapas pending,
 *    aur user ke liye auto-post 1 ghanta ruk jaata hai,
 *  - lagaatar N card-level failures → 2 ghante ka cooldown.
 *
 * $prefix = 'ig' | 'yt' | 'fb' — settings keys aur PartCard status column dono isi se.
 */
trait HandlesAutoPostFailures
{
    protected int $maxConsecutiveFailures = 3;

    /**
     * Ek user ka kaam chalao — uska koi bhi unexpected error (DB, kharab setting…) baaki users
     * ki posting na roke. Error log hota hai aur loop agle user par chala jaata hai.
     */
    protected function runIsolated(int $uid, string $prefix, callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("{$prefix} auto-post: user #{$uid} fail", [
                'error' => $e->getMessage(),
                'at'    => $e->getFile() . ':' . $e->getLine(),
            ]);
            $this->error("User #{$uid}: {$prefix} auto-post error — {$e->getMessage()}");
        }
    }

    /**
     * Is slot me card photo jaaye ya reel: '{prefix}_post_type' setting —
     * 'image' | 'reel' | 'mix70' (70% reel) | 'mix50' (50% reel).
     * Mix isliye ki sirf photos se reach kam aur sirf reels se variety kam — Reels monetisation me zyada ginte hain.
     */
    protected function pickPostType(int $uid, string $prefix): string
    {
        $setting = (string) Setting::getFor($uid, "{$prefix}_post_type", 'image');

        if (preg_match('/^mix(\d{1,3})$/', $setting, $m)) {
            return random_int(1, 100) <= min(100, (int) $m[1]) ? 'reel' : 'image';
        }

        return $setting === 'reel' ? 'reel' : 'image';
    }

    /**
     * 🧠 Smart pick: random pool me se agla card.
     * Pehle TYPE chuno (shayari / joke / quiz…) — har type ka barabar mauka, phir jo type is platform
     * par achha chal raha hai (card_metrics: views + interactions) uska weight zyada (max 3x), kamzor
     * ka kam (min 0.4x). Jis type ka abhi data nahi, wo neutral (1x) — naye formats ko bhi mauka mile.
     * Phir us type ke cards me se random. (Pehle seedha random card tha — jis type ke cards zyada, wahi chhaa jaata.)
     *
     * @param  array<int, array{0: PartCard, 1: ?string}>  $pool  [card, story type]
     */
    protected function pickSmart(int $uid, string $prefix, array $pool): ?PartCard
    {
        if (! $pool) {
            return null;
        }

        // 📅 Khaas din ki video: din se 3 din pehle se din tak sabse pehle; door / beete din wali random me kabhi nahi
        [$due, $pool] = \App\Support\KhaasDin::pickDue($pool);
        if ($due) {
            return $due;
        }
        if (! $pool) {
            return null;
        }

        $byType = [];
        foreach ($pool as [$card, $type]) {
            $byType[$type ?: 'story'][] = $card;
        }

        $perf = $this->typeWeights($uid, $prefix);
        $weights = [];
        foreach (array_keys($byType) as $type) {
            $weights[$type] = $perf[$type] ?? 1.0;
        }

        // 🇧🇷 FB translation bonus: awaaz wali video cards alag group me, zyada weight (card / photo wale apne normal weight par)
        if ($prefix === 'fb' && \App\Support\FbDubBoost::active()) {
            foreach (\App\Support\FbDubBoost::TYPES as $type) {
                if (empty($byType[$type])) {
                    continue;
                }
                $videos = array_values(array_filter($byType[$type], fn ($c) => \App\Support\PrebuiltReel::is($c)));
                if (! $videos) {
                    continue;
                }
                $rest = array_values(array_filter($byType[$type], fn ($c) => ! \App\Support\PrebuiltReel::is($c)));
                $byType["{$type}#video"] = $videos;
                $weights["{$type}#video"] = $weights[$type] * \App\Support\FbDubBoost::WEIGHT;
                if ($rest) {
                    $byType[$type] = $rest;
                } else {
                    unset($byType[$type], $weights[$type]);
                }
            }
        }

        $r = mt_rand() / mt_getrandmax() * array_sum($weights);
        foreach ($weights as $type => $w) {
            $r -= $w;
            if ($r <= 0) {
                break;
            }
        }

        return $this->pickByTraits($uid, $prefix, $byType[$type]);
    }

    /**
     * 🧠 Chune hue type ke cards me se ek — jis card ka hook ka andaaz / lambai is platform par zyada chali hai
     * use zyada mauka (ContentInsights::cardWeight, 0.5x – 2x). Seekhne layak data na ho to sab barabar = seedha random.
     *
     * @param  list<PartCard>  $cards
     */
    protected function pickByTraits(int $uid, string $prefix, array $cards): PartCard
    {
        try {
            $weights = \App\Support\ContentInsights::cardWeights($uid, $prefix, $cards);
        } catch (\Throwable $e) {
            $weights = []; // seekhna fail ho to bhi post rukna nahi chahiye
        }
        if (count(array_unique($weights)) <= 1) {
            return $cards[array_rand($cards)];
        }

        $r = mt_rand() / mt_getrandmax() * array_sum($weights);
        foreach ($cards as $i => $card) {
            $r -= $weights[$i];
            if ($r <= 0) {
                return $card;
            }
        }

        return $cards[array_key_last($cards)];
    }

    /**
     * Har type ka performance weight (is user + platform, pichhle 60 din). Kam se kam 3 posts wale types hi.
     *
     * @return array<string, float>
     */
    protected function typeWeights(int $uid, string $prefix): array
    {
        return \Illuminate\Support\Facades\Cache::remember("smartpick.{$uid}.{$prefix}", now()->addHour(), function () use ($uid, $prefix) {
            $rows = \App\Models\CardMetric::query()
                ->join('part_cards', 'part_cards.id', '=', 'card_metrics.part_card_id')
                ->join('parts', 'parts.id', '=', 'part_cards.part_id')
                ->join('stories', 'stories.id', '=', 'parts.story_id')
                ->where('stories.user_id', $uid)
                ->where('card_metrics.platform', $prefix)
                ->where("part_cards.{$prefix}_posted_at", '>=', now()->subDays(60))
                ->groupBy('stories.type')
                ->havingRaw('COUNT(*) >= 3')
                ->selectRaw("COALESCE(stories.type, 'story') as type, COUNT(*) as posts,
                    AVG(COALESCE(card_metrics.views, 0)) as views,
                    AVG(COALESCE(card_metrics.likes, 0) + COALESCE(card_metrics.comments, 0) + COALESCE(card_metrics.saves, 0) + COALESCE(card_metrics.shares, 0)) as inter")
                ->get();

            if ($rows->count() < 2) {
                return []; // compare karne ko kam se kam 2 types chahiye
            }

            // Ek interaction ≈ 20 views jitna keemti (FB par views na milein to sirf interactions se bhi chale)
            $scores = $rows->mapWithKeys(fn ($r) => [$r->type => (float) $r->views + 20 * (float) $r->inter]);
            $mean = max(1.0, $scores->avg());

            return $scores->map(fn ($s) => round(min(3.0, max(0.4, ($s + $mean * 0.2) / ($mean * 1.2))), 2))->all();
        });
    }

    /** Cooldown chal raha ho to uska end-time, warna null. */
    protected function cooldownUntil(int $uid, string $prefix, Carbon $now): ?string
    {
        $until = Setting::getFor($uid, "{$prefix}_auto_cooldown_until");

        return $until && Carbon::parse($until)->greaterThan($now) ? $until : null;
    }

    /**
     * 🎯 Is minute kaunsi "lane" ke slot due hain (kram me try karo).
     *
     * Best Time OFF: ek hi lane 'all' — time window ka slot, kuch bhi ja sakta hai (pehle jaisa).
     * Best Time ON:  'dated' = time window ka slot, sirf tarikh wala content (rashifal / panchang);
     *                'pool'  = best ghante ka slot, baaki sab content.
     * Dono ka "aakhri post" alag rakha jaata hai (laneKey), isliye ek hi minute par dono due hon to
     * is baar ek jaata hai aur agle minute doosra.
     *
     * @param  bool  $windowSlotDue  time window ka slot abhi due hai aur use nahi hua
     * @return list<string>
     */
    protected function dueLanes(int $uid, string $prefix, Carbon $now, bool $windowSlotDue): array
    {
        if (! BestTime::enabled($uid, $prefix)) {
            return $windowSlotDue ? ['all'] : [];
        }

        return array_values(array_filter([
            $windowSlotDue ? 'dated' : null,
            BestTime::dueSlot($uid, $prefix, $now) ? 'pool' : null,
        ]));
    }

    /** Lane ka "is slot me post ho chuka" wala setting key. */
    protected function laneKey(string $prefix, string $lane): string
    {
        return $lane === 'pool' ? BestTime::lastKey($prefix) : "{$prefix}_auto_last_post_at";
    }

    protected function recordSuccess(int $uid, string $prefix, Carbon $now, string $lane = 'all'): void
    {
        Setting::putFor($uid, $this->laneKey($prefix, $lane), $now->toIso8601String());
        if ($prefix === 'ig') {
            IgTokenAlert::clear($uid);   // post ho gaya = token theek
        }

        if ((int) Setting::getFor($uid, "{$prefix}_auto_fail_count", '0') !== 0) {
            Setting::putFor($uid, "{$prefix}_auto_fail_count", '0');
        }
    }

    protected function recordFailure(int $uid, string $prefix, PartCard $card, \Throwable $e, Carbon $now, string $lane = 'all'): void
    {
        // Token cancel / expire → panel me lal chetavni (pehle sirf log me jaata tha)
        if ($prefix === 'ig') {
            IgTokenAlert::record($uid, $e->getMessage());
        }

        // Ye slot use ho gaya — har minute naya card try (aur fail) nahi hoga
        Setting::putFor($uid, $this->laneKey($prefix, $lane), $now->toIso8601String());

        if ($this->isDailyLimitError($e)) {
            // Roz ki limit poori — card ki galti nahi. Google ka quota Pacific aadhi-raat ko reset hota hai,
            // tab tak har slot par try karke cards 'failed' karne ka koi fayda nahi.
            $card->update(["{$prefix}_status" => null, "{$prefix}_error" => null]);
            $reset = $now->copy()->setTimezone('America/Los_Angeles')->addDay()->startOfDay()->addMinutes(5)->setTimezone($now->getTimezone());
            $this->startCooldown($uid, $prefix, $reset->max($now->copy()->addHours(3)), 'roz ki upload limit poori: ' . $e->getMessage());
            Setting::putFor($uid, "{$prefix}_auto_fail_count", '0');

            return;
        }

        if ($this->isAmbiguousTimeout($e)) {
            // Request bhej di gayi thi par jawab nahi aaya — ho sakta hai platform par post LIVE ho chuka ho.
            // Wapas pending kiya to agle slot me DOBARA post hota (double post). Isliye 'failed' rakho:
            // page par check karein, post nahi hua ho to card manually dobara bhejein.
            $card->update([
                "{$prefix}_status" => 'failed',
                "{$prefix}_error"  => mb_substr('Timeout — post shayad ho chuka hai, platform par check karein; nahi hua ho to dobara bhejein. (' . $e->getMessage() . ')', 0, 480),
            ]);
            $this->startCooldown($uid, $prefix, $now->copy()->addHour(), 'network timeout: ' . $e->getMessage());
            Setting::putFor($uid, "{$prefix}_auto_fail_count", '0');

            return;
        }

        if ($this->isAccountError($e)) {
            // Card ki galti nahi — wapas pending, account theek hone par post hoga
            $card->update(["{$prefix}_status" => null]);
            $this->startCooldown($uid, $prefix, $now->copy()->addHour(), 'account/quota error: ' . $e->getMessage());
            Setting::putFor($uid, "{$prefix}_auto_fail_count", '0');

            return;
        }

        $fails = (int) Setting::getFor($uid, "{$prefix}_auto_fail_count", '0') + 1;

        if ($fails >= $this->maxConsecutiveFailures) {
            $this->startCooldown($uid, $prefix, $now->copy()->addHours(2), "{$fails} lagaatar failures");
            $fails = 0;
        }

        Setting::putFor($uid, "{$prefix}_auto_fail_count", (string) $fails);
    }

    protected function startCooldown(int $uid, string $prefix, Carbon $until, string $reason): void
    {
        Setting::putFor($uid, "{$prefix}_auto_cooldown_until", $until->toIso8601String());
        Setting::putFor($uid, "{$prefix}_auto_cooldown_reason", mb_substr($reason, 0, 500)); // page par wajah dikhane ke liye
        $this->warn("User #{$uid}: {$prefix} auto-post {$until->format('d M H:i')} tak ruka — {$reason}");
    }

    /** YouTube / Instagram ki roz ki upload ya API limit poori ho gayi. */
    protected function isDailyLimitError(\Throwable $e): bool
    {
        return \App\Services\YoutubeService::isDailyLimit($e->getMessage());
    }

    /**
     * cURL "Operation timed out" = connection ban chuka tha aur request chali gayi thi, jawab nahi aaya.
     * (Connect / DNS timeout alag messages dete hain — tab request pahunchi hi nahi, retry safe hai.)
     */
    protected function isAmbiguousTimeout(\Throwable $e): bool
    {
        return (bool) preg_match('/Operation timed out/i', $e->getMessage());
    }

    /** Token / quota / permission / hosting jaisi problem — card nahi, account ya setup kharab hai. */
    protected function isAccountError(\Throwable $e): bool
    {
        return (bool) preg_match(
            '/access.?token|oauth|session has expired|invalid_grant|unauthori[sz]ed|quota|rate.?limit|request limit|'
            . 'permission|not configured|configured nahi|dobara connect|token refresh|public host|connection refused|could not resolve host|timed out/i',
            $e->getMessage()
        );
    }
}
