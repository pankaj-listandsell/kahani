<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * Auto-post ke slots ek jagah se — Content Calendar aur Best Time dono isi se padhte hain.
 * Hisaab wahi hai jo teeno auto-post commands (ig / yt / fb) ka hai:
 * har time window me start se shuru, har `interval` minute par ek slot, end tak.
 */
class PostSlots
{
    /** [kam se kam interval, default interval] minute — commands jaisa hi. */
    public const INTERVALS = ['ig' => [5, 30], 'yt' => [5, 60], 'fb' => [15, 30]];

    /**
     * User ki time windows, minutes me.
     *
     * @return list<array{start:int, end:int, interval:int}>
     */
    public static function windows(int $uid, string $prefix): array
    {
        [$min, $default] = self::INTERVALS[$prefix];
        $out = [];

        foreach (json_decode((string) Setting::getFor($uid, "{$prefix}_auto_windows", '[]'), true) ?: [] as $w) {
            $start = self::toMinutes((string) ($w['start'] ?? ''));
            $end = self::toMinutes((string) ($w['end'] ?? ''));
            if ($start === null || $end === null) {
                continue;
            }
            $out[] = ['start' => $start, 'end' => $end, 'interval' => max($min, (int) ($w['interval'] ?? $default))];
        }

        return $out;
    }

    /**
     * Din ke saare time-window slots (aadhi-raat se minute), chhote se bade.
     *
     * @return list<int>
     */
    public static function manual(int $uid, string $prefix): array
    {
        $slots = [];
        foreach (self::windows($uid, $prefix) as $w) {
            for ($m = $w['start']; $m <= $w['end']; $m += $w['interval']) {
                $slots[$m] = true;
            }
        }
        ksort($slots);

        return array_keys($slots);
    }

    /**
     * Us din ke saare slots, "lane" ke saath:
     *   all   = time window ka slot — kuch bhi ja sakta hai (Best Time OFF)
     *   dated = time window ka slot — sirf tarikh wala content: rashifal / panchang (Best Time ON)
     *   pool  = best ghante ka slot — baaki sab content (Best Time ON)
     *
     * @return list<array{min:int, lane:string}>
     */
    public static function forDay(int $uid, string $prefix, CarbonInterface $day): array
    {
        $best = BestTime::enabled($uid, $prefix);
        $slots = array_map(fn (int $m) => ['min' => $m, 'lane' => $best ? 'dated' : 'all'], self::manual($uid, $prefix));

        if ($best) {
            foreach (BestTime::hoursFor($uid, $prefix, $day) as $hour) {
                $slots[] = ['min' => $hour * 60, 'lane' => 'pool'];
            }
        }

        // ek hi minute par: pehle tarikh wala (commands bhi pehle wahi dekhte hain)
        usort($slots, fn (array $a, array $b) => [$a['min'], $a['lane']] <=> [$b['min'], $b['lane']]);

        return $slots;
    }

    public static function toMinutes(string $hhmm): ?int
    {
        return preg_match('/^(\d{1,2}):(\d{2})$/', $hhmm, $m) ? (int) $m[1] * 60 + (int) $m[2] : null;
    }

    /** 1140 → "19:00" */
    public static function label(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
