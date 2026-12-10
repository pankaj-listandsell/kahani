<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * 🇧🇷 Facebook "Meta AI translation" bonus (Dec 2026): dub hone layak reels ko Facebook auto-post me zyada mauka.
 *
 * Dubbing ki shart: reel me sirf ek ki awaaz, koi doosra bolne wala ya sound effect nahi. Isliye sirf
 * AI-awaaz wali videos (TYPES + bani-banayi MP4) ko boost — text card / photo wali reels dub nahi hoti
 * (unme awaaz hi nahi), Quiz / Rashifal me pop-whoosh hai. UNTIL ke baad apne-aap purana mix.
 * Instagram / YouTube par koi asar nahi.
 */
class FbDubBoost
{
    /** Is waqt (app timezone) ke baad boost band. */
    public const UNTIL = '2026-12-31 23:59:59';

    /** Sirf awaaz wali videos ke types (music pehle se band — ReelMusic::OFF). */
    public const TYPES = ['growth_tips', 'salah', 'romance', 'toon_katha', 'rashi_yog', 'khaas_din', 'vector_video'];

    /** In videos ka chance kitne guna. */
    public const WEIGHT = 3.0;

    public static function active(?Carbon $now = null): bool
    {
        return ($now ?? now())->lessThanOrEqualTo(Carbon::parse(self::UNTIL, config('app.timezone')));
    }
}
