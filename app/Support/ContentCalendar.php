<?php

namespace App\Support;

use App\Console\Commands\YoutubeAutoPost;
use App\Http\Controllers\Admin\RashifalLongController as Long;
use App\Http\Controllers\Admin\RashifalPostController as Post;
use App\Http\Controllers\Admin\VarshphalController;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 🗓️ Content Calendar — agle 7 din me Instagram / YouTube / Facebook par kab kya jaayega.
 *
 * Auto-post commands jaisa hi hisaab, bas aage ke liye "chala kar" dekhte hain:
 * har slot par pehle us din ka tarikh wala content (rashifal / panchang), warna pool me se ek.
 * Pool = wo cards / videos jo kisi bhi din ja sakte hain. Pool me se KAUNSA jaayega ye us waqt
 * Smart Pick tay karta hai — isliye yahan pool ki sirf ginti hai, naam nahi.
 */
class ContentCalendar
{
    /** Page par itne din dikhte hain. */
    public const DAYS = 7;

    /** "Content kab khatam hoga" itne din aage tak dekha jaata hai. */
    private const HORIZON = 30;

    /** prefix => [platform (Story::targetsPlatform), naam, icon, token ki setting, post id ka column] */
    public const PLATFORMS = [
        'ig' => ['instagram', 'Instagram', '📸', 'ig_access_token', 'ig_media_id'],
        'yt' => ['youtube', 'YouTube', '▶️', 'yt_refresh_token', 'yt_video_id'],
        'fb' => ['facebook', 'Facebook', '📘', 'fb_page_token', 'fb_post_id'],
    ];

    /** Tarikh wala content — pool me nahi gina jaata. */
    private const DATED_TYPES = ['rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video', 'panchang'];

    /**
     * @return array{days: Collection, platforms: array<string, array>, extras: list<array>, alerts: list<array{level:string, text:string}>}
     */
    public static function build(int $uid, ?\Carbon\CarbonInterface $now = null): array
    {
        $now = Carbon::instance($now ?? now());
        $days = collect(range(0, self::DAYS - 1))->map(fn (int $i) => $now->copy()->startOfDay()->addDays($i));

        $stories = Story::where('user_id', $uid)
            ->where(fn ($q) => $q->where('status', 'published')
                ->orWhereIn('type', [...Story::AUTOPOST_DRAFT_TYPES, Long::TYPE, Post::TYPE]))
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('id')
            ->get();

        $platforms = [];
        $alerts = [];
        foreach (array_keys(self::PLATFORMS) as $prefix) {
            $platforms[$prefix] = self::platform($uid, $prefix, $stories, $now);
            if ($alert = self::poolAlert($platforms[$prefix])) {
                $alerts[] = $alert;
            }
        }

        // 🎬 Long Rashifal apne tay samay par (slots se alag) — YouTube ki line me dikhao
        foreach (self::longRashifal($uid, $stories, $now) as $date => $items) {
            if (isset($platforms['yt']['days'][$date])) {
                $platforms['yt']['days'][$date]['items'] = self::sortItems([...$platforms['yt']['days'][$date]['items'], ...$items]);
            }
        }
        // ⏰ Varshphal studio se schedule ki hui apni video — Instagram ki line me
        foreach (self::scheduledCustom($uid, $now) as $date => $items) {
            if (isset($platforms['ig']['days'][$date])) {
                $platforms['ig']['days'][$date]['items'] = self::sortItems([...$platforms['ig']['days'][$date]['items'], ...$items]);
            }
        }

        return [
            'days'      => $days,
            'platforms' => $platforms,
            'extras'    => self::rashifalPost($stories, $days),
            'alerts'    => [...$alerts, ...self::rashifalAlerts($stories, $now)],
        ];
    }

    /** Ek platform ka poora hafta. */
    private static function platform(int $uid, string $prefix, Collection $stories, Carbon $now): array
    {
        [$platform, $name, $icon, $tokenKey, $idCol] = self::PLATFORMS[$prefix];
        $col = "{$prefix}_status";

        $connected = filled(Setting::getFor($uid, $tokenKey));
        $enabled = Setting::getFor($uid, "{$prefix}_auto_enabled", '0') === '1';
        $pool = self::pool($uid, $prefix, $platform, $col, $stories);
        $poolLeft = array_sum($pool);
        $advance = PostSlots::toMinutes(trim((string) Setting::getFor($uid, Story::RASHI_ADVANCE_KEY, '')));

        // Tarikh wala content: har tarikh ki qatar (jis kram me jaayega)
        $queues = [];
        $queue = function (string $date) use (&$queues, $stories, $platform, $col): array {
            return $queues[$date] ??= self::datedQueue($stories, $platform, $col, $date);
        };
        $weekPending = $prefix !== 'ig' && self::weekVideoPending($stories, $col, $now);
        $monday = $now->copy()->startOfWeek(Carbon::MONDAY);
        // Roz rashifal banane wala account: jis din ka abhi save nahi, uske slot pool se mat bharo —
        // wahan rashifal hi jaayega (bas abhi bana nahi). Warna "content khatam" ki jhoothi chetavni aati.
        $typical = self::typicalRashifal($stories, $platform, $now);
        $saved = $stories->where('type', 'rashifal')->pluck('category')->flip();
        $expected = [];

        $out = [];
        $firstEmpty = null;   // pehla slot jo pool khatam hone se khaali jaayega
        $slotsPerDay = 0;

        for ($i = 0; $i < self::HORIZON; $i++) {
            $day = $now->copy()->startOfDay()->addDays($i);
            $date = $day->toDateString();
            $slots = $connected && $enabled ? PostSlots::forDay($uid, $prefix, $day) : [];
            if ($i === 1) {
                $slotsPerDay = count($slots); // kal = poora din (aaj ke kuch slot beet chuke hote hain)
            }
            $items = [];

            foreach ($slots as $slot) {
                $at = $day->copy()->addMinutes($slot['min']);
                if ($at->lt($now->copy()->startOfMinute())) {
                    continue; // aaj ka beeta hua slot
                }

                // "Kal nu aaj": is samay ke baad sirf agle din ka rashifal
                $target = $advance !== null && $slot['min'] >= $advance ? $day->copy()->addDay()->toDateString() : $date;
                $item = null;

                if ($slot['lane'] !== 'pool') {
                    if ($weekPending && $day->copy()->startOfWeek(Carbon::MONDAY)->equalTo($monday)) {
                        $weekPending = false;
                        $item = ['kind' => 'dated', 'label' => '🎬 Saptahik video'];
                    } else {
                        $q = $queue($target);
                        foreach ($q as $k => $entry) {
                            if ($entry['same_day'] && $target !== $date) {
                                continue; // panchang sirf apne hi din
                            }
                            $item = ['kind' => 'dated', 'label' => $entry['label']];
                            unset($queues[$target][$k]);
                            break;
                        }
                        if (! $item && ! isset($saved[$target]) && ($expected[$target] ?? 0) < $typical) {
                            $expected[$target] = ($expected[$target] ?? 0) + 1;
                            $item = ['kind' => 'expected', 'label' => '🔯 Rashifal ' . Carbon::parse($target)->format('d M') . ' — abhi save nahi'];
                        }
                    }
                }

                if (! $item && $slot['lane'] !== 'dated') {
                    if ($poolLeft > 0) {
                        $poolLeft--;
                        $item = ['kind' => 'pool', 'label' => '🎲 Pool me se'];
                    } else {
                        $firstEmpty ??= $date;
                        $item = ['kind' => 'empty', 'label' => 'Khaali'];
                    }
                }
                $item ??= ['kind' => 'idle', 'label' => 'Tarikh wale content ka slot'];

                $items[] = $item + ['time' => PostSlots::label($slot['min']), 'lane' => $slot['lane']];
            }

            if ($i < self::DAYS) {
                $out[$date] = [
                    'items'  => $items,
                    'empty'  => count(array_filter($items, fn (array $it) => $it['kind'] === 'empty')),
                    'posted' => $i === 0 ? self::postedToday($uid, $prefix, $idCol, $now) : null,
                ];
            }
        }

        return [
            'prefix'      => $prefix,
            'name'        => $name,
            'icon'        => $icon,
            'connected'   => $connected,
            'enabled'     => $enabled,
            'best'        => BestTime::enabled($uid, $prefix),
            'pool'        => $pool,
            'pool_total'  => array_sum($pool),
            'slots_day'   => $slotsPerDay,
            'has_dated'   => $stories->whereIn('type', self::DATED_TYPES)->isNotEmpty(),
            'first_empty' => $firstEmpty,
            // aaj se kitne poore din ka content hai (0 = aaj hi khatam). null = 30 din se zyada
            'days_left'   => $firstEmpty !== null ? (int) $now->copy()->startOfDay()->diffInDays(Carbon::parse($firstEmpty)) : null,
            'days'        => $out,
        ];
    }

    /**
     * Pool: is platform par kisi bhi din ja sakne wale pending cards, type ke hisaab se.
     * Wahi shartein jo auto-post commands ki hain (target platform, YouTube par "sirf jyotish").
     *
     * @return array<string, int>
     */
    private static function pool(int $uid, string $prefix, string $platform, string $col, Collection $stories): array
    {
        $onlyAstro = $prefix === 'yt' && Setting::getFor($uid, 'yt_only_astro', '1') === '1';
        $pool = [];

        foreach ($stories as $story) {
            $postable = $story->status === 'published' || in_array($story->type, Story::AUTOPOST_DRAFT_TYPES, true);
            if (! $postable || in_array($story->type, self::DATED_TYPES, true) || ! $story->targetsPlatform($platform)) {
                continue;
            }
            if ($onlyAstro && ! in_array($story->type, YoutubeAutoPost::ASTRO_TYPES, true)) {
                continue;
            }
            $pending = $story->parts->flatMap->cards->filter(fn (PartCard $c) => $c->{$col} === null)->count();
            if ($pending > 0) {
                $type = $story->type ?: 'story';
                $pool[$type] = ($pool[$type] ?? 0) + $pending;
            }
        }
        arsort($pool);

        return $pool;
    }

    /**
     * Ek tarikh ka tarikh wala content, jis kram me commands bhejte hain:
     * (YouTube / Facebook) Daily full video → Panchang (sirf usi din) → Rashifal ki rashiyan.
     *
     * @return list<array{label:string, same_day:bool}>
     */
    private static function datedQueue(Collection $stories, string $platform, string $col, string $date): array
    {
        $short = Carbon::parse($date)->format('d M');
        $on = fn (string $type) => $stories->filter(fn (Story $s) => $s->type === $type && $s->category === $date && $s->status === 'published');
        $out = [];

        if ($platform !== 'instagram') {
            foreach ($on('rashifal_daily_video') as $story) {
                foreach ($story->parts as $part) {
                    if ($part->cards->first() && $part->cards->first()->{$col} === null) {
                        $out[] = ['label' => "🎬 Daily video {$short}", 'same_day' => false];
                    }
                }
            }
        }

        foreach ($on('panchang') as $story) {
            if (! $story->targetsPlatform($platform)) {
                continue;
            }
            foreach ($story->parts->flatMap->cards as $card) {
                if ($card->{$col} === null) {
                    $out[] = ['label' => "📅 Panchang {$short}", 'same_day' => true];
                }
            }
        }

        foreach ($on('rashifal') as $story) {
            $cards = $story->parts->flatMap->cards;
            $pending = $cards->filter(fn (PartCard $c) => $c->{$col} === null)->count();
            if ($platform !== 'instagram') {
                // Facebook + YouTube: ek din ke rashifal se zyada se zyada 6
                $started = $cards->filter(fn (PartCard $c) => ! in_array($c->{$col}, [null, PartCard::SKIPPED], true))->count();
                $pending = min($pending, max(0, Story::RASHI_SOCIAL_LIMIT - $started));
            }
            for ($n = 0; $n < $pending; $n++) {
                $out[] = ['label' => "🔯 Rashifal {$short}", 'same_day' => false];
            }
        }

        return $out;
    }

    /**
     * Roz ka rashifal is platform par aam taur par kitne slot leta hai (Instagram: saari rashiyan,
     * Facebook / YouTube: zyada se zyada 6). Pichhle 3 din me rashifal na bana ho to 0.
     */
    private static function typicalRashifal(Collection $stories, string $platform, Carbon $now): int
    {
        $latest = $stories->where('type', 'rashifal')
            ->where('category', '>=', $now->copy()->subDays(3)->toDateString())
            ->sortByDesc('category')->first();
        if (! $latest) {
            return 0;
        }

        $cards = $latest->parts->flatMap->cards;

        return $platform === 'instagram'
            ? $cards->count()
            : min(Story::RASHI_SOCIAL_LIMIT, $cards->count());
    }

    /** Pool ke type ka chhota naam (page ke liye). */
    public static function typeLabel(string $type): string
    {
        return [
            'story' => 'Kahani', 'shayari' => 'Shayari', 'joke' => 'Jokes', 'quote' => 'Quotes', 'quiz' => 'Quiz',
            'salah' => 'Salah', 'romance' => 'Adult Kahani', 'dharmik' => 'Dharmik Card', 'nuskha' => 'Nuskhe',
            'janm_mahina' => 'Janm Mahina', 'varshphal' => 'Varshphal', 'toon_katha' => 'Animated Katha',
            'constable_guide' => 'Constable Jaankari', 'constable_motivation' => 'Constable Motivation',
            'growth_tips' => 'Growth Tips', 'rashi_yog' => 'Rashi Yog', 'khaas_din' => 'Khaas Din',
            'vastu' => 'Vastu', 'pandit_studio' => 'Pandit Studio', 'prem_patra' => 'Prem Patra',
        ][$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    private static function weekVideoPending(Collection $stories, string $col, Carbon $now): bool
    {
        $monday = $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString();

        return $stories->contains(fn (Story $s) => $s->type === 'rashifal_week' && $s->category === $monday && $s->status === 'published'
            && $s->parts->contains(fn ($p) => $p->cards->first() && $p->cards->first()->{$col} === null));
    }

    /** Aaj ab tak kitne post gaye (ek video kai cards par ho to ek hi gino). */
    private static function postedToday(int $uid, string $prefix, string $idCol, Carbon $now): int
    {
        return PartCard::whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
            ->where("{$prefix}_status", 'posted')
            ->whereBetween("{$prefix}_posted_at", [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->get([$idCol, 'id'])
            ->unique(fn (PartCard $c) => $c->{$idCol} ?: 'card-' . $c->id)
            ->count();
    }

    /** "Sirf N din ka content bacha hai" — pool jald khatam ho raha ho to. */
    private static function poolAlert(array $p): ?array
    {
        if (! $p['connected'] || ! $p['enabled'] || $p['slots_day'] === 0 || $p['days_left'] === null || $p['days_left'] > 2) {
            return null;
        }
        // Sirf rashifal wala account (pool kabhi tha hi nahi): roz ka rashifal alag se dekha jaata hai
        if ($p['pool_total'] === 0 && $p['has_dated']) {
            return null;
        }

        $when = match ($p['days_left']) {
            0 => 'aaj hi slot khaali ja rahe hain',
            1 => 'sirf aaj ka content bacha hai — kal se slot khaali jaayenge',
            default => "sirf {$p['days_left']} din ka content bacha hai",
        };

        return [
            'level' => 'danger',
            'text'  => "{$p['icon']} {$p['name']}: {$when} (pool me {$p['pool_total']} cards, roz {$p['slots_day']} slot).",
        ];
    }

    /** Rashifal banane wale account me aaj / kal ka rashifal save na ho to yaad dilao. */
    private static function rashifalAlerts(Collection $stories, Carbon $now): array
    {
        $rashifal = $stories->where('type', 'rashifal');
        // pichhle hafte me rashifal bana ho tabhi — baaki accounts ko ye chetavni nahi
        if ($rashifal->where('category', '>=', $now->copy()->subDays(7)->toDateString())->isEmpty()) {
            return [];
        }

        $alerts = [];
        foreach (['Aaj' => $now->copy(), 'Kal' => $now->copy()->addDay()] as $word => $day) {
            if ($rashifal->where('category', $day->toDateString())->isEmpty()) {
                $alerts[] = ['level' => 'warn', 'text' => "🔯 {$word} ({$day->format('d M')}) ka rashifal save nahi hai — Rashifal page se banao."];
            }
        }

        return $alerts;
    }

    /**
     * 🎬 Long Rashifal: tarikh => items (YouTube).
     *
     * @return array<string, list<array>>
     */
    private static function longRashifal(int $uid, Collection $stories, Carbon $now): array
    {
        $auto = Setting::getFor($uid, Long::AUTO_KEY, '0') === '1';
        $out = [];

        foreach ($stories->where('type', Long::TYPE) as $story) {
            $card = $story->parts->first()?->cards->first();
            if (! $card) {
                continue;
            }
            $at = Long::postAt($story);
            if ($at->lt($now->copy()->startOfDay())) {
                continue;
            }
            $out[$at->toDateString()][] = self::fixedItem($at, '🎬 Long Rashifal ' . Carbon::parse($story->category)->format('d M'), $card->yt_status, $auto);
        }

        return $out;
    }

    /**
     * ⏰ Schedule ki hui apni video: tarikh => items (Instagram).
     *
     * @return array<string, list<array>>
     */
    private static function scheduledCustom(int $uid, Carbon $now): array
    {
        $out = [];
        foreach (VarshphalController::customQueue($uid) as $q) {
            $at = Carbon::parse($q['at'] ?? 'now');
            if ($at->gte($now->copy()->startOfDay())) {
                $out[$at->toDateString()][] = self::fixedItem($at, '⏰ Schedule ki hui video', null, true);
            }
        }

        return $out;
    }

    /**
     * 📸 Rashifal Post (alag Instagram account ke carousel) — apni alag line.
     *
     * @return list<array{name:string, days: array<string, list<array>>}>
     */
    private static function rashifalPost(Collection $stories, Collection $days): array
    {
        $byDate = [];
        foreach ($stories->where('type', Post::TYPE) as $story) {
            foreach ($story->parts->flatMap->cards as $card) {
                $at = Post::postAt($story, $card);
                $byDate[$at->toDateString()][] = self::fixedItem($at, '📸 Carousel ' . Carbon::parse($story->category)->format('d M'), $card->ig_status, true);
            }
        }

        $row = [];
        foreach ($days as $day) {
            $row[$day->toDateString()] = self::sortItems($byDate[$day->toDateString()] ?? []);
        }

        return array_filter($row) ? [['name' => '📸 Rashifal Post (carousel)', 'days' => $row]] : [];
    }

    /** Tay samay wala item (slot se alag): status ke hisaab se rang. */
    private static function fixedItem(Carbon $at, string $label, ?string $status, bool $auto): array
    {
        return [
            'time'  => $at->format('H:i'),
            'lane'  => 'fixed',
            'kind'  => match ($status) {
                'posted' => 'done',
                'failed' => 'failed',
                default  => $auto ? 'fixed' : 'manual',
            },
            'label' => $label . match ($status) {
                'posted'  => ' ✅',
                'failed'  => ' ❌ fail',
                'posting' => ' ⏳',
                default   => $auto ? '' : ' (Auto OFF)',
            },
        ];
    }

    private static function sortItems(array $items): array
    {
        usort($items, fn (array $a, array $b) => $a['time'] <=> $b['time']);

        return $items;
    }
}
