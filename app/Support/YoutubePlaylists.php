<?php

namespace App\Support;

use App\Models\PartCard;
use App\Services\VarshphalService;

/**
 * 📚 YouTube video kis playlist me jaaye.
 *
 * Har rashi ki apni playlist (roz ka rashifal + Long Rashifal + Varshphal ek saath) — Mesh wala darshak
 * agla video bhi Mesh ka hi dekhe. Baaki jyotish content apne vishay ki playlist me.
 * Jis content ka yahan koi niyam nahi, wo kisi playlist me nahi jaata.
 */
class YoutubePlaylists
{
    /** Vishay wali playlists: story type => [hindi naam, gujarati naam]. */
    private const TOPICS = [
        'varshphal'     => ['वर्षफल 2027 — सभी राशियाँ', 'વર્ષફળ 2027 — બધી રાશિઓ'],
        'rashi_yog'     => ['राशि योग 2027', 'રાશિ યોગ 2027'],
        'khaas_din'     => ['खास दिन — व्रत, त्योहार और ग्रहण', 'ખાસ દિવસ — વ્રત, તહેવાર અને ગ્રહણ'],
        'vastu'         => ['वास्तु टिप्स', 'વાસ્તુ ટિપ્સ'],
        'pandit_studio' => ['पंडित जी की बातें', 'પંડિતજીની વાતો'],
        'panchang'      => ['आज का पंचांग', 'આજનું પંચાંગ'],
    ];

    /**
     * Card (video) ki playlist: ['key' => hamari pehchaan, 'title', 'description', 'language'] — ya null.
     *
     * @return array{key:string, title:string, description:string, language:string}|null
     */
    public static function for(PartCard $card): ?array
    {
        $story = $card->part?->story;
        if (! $story) {
            return null;
        }
        // Content sirf Hindi + Gujarati me banta hai; baaki (hinglish…) Hindi naam ke saath
        $gujarati = $story->language === 'gujarati';
        $language = $gujarati ? 'gujarati' : 'hindi';

        $rashi = self::rashiOf($card);
        if ($rashi !== null) {
            $name = VarshphalService::NAMES[$language][$rashi];

            return [
                'key'         => "rashi-{$rashi}-{$language}",
                'title'       => $gujarati ? "{$name} રાશિ — રાશિફળ અને ભવિષ્ય" : "{$name} राशि — राशिफल और भविष्य",
                'description' => $gujarati
                    ? "{$name} રાશિનું રોજનું રાશિફળ, વાર્ષિક ભવિષ્ય અને ઉપાય — નવો વીડિયો સૌથી ઉપર."
                    : "{$name} राशि का रोज़ का राशिफल, वार्षिक भविष्य और उपाय — नया वीडियो सबसे ऊपर।",
                'language'    => $language,
            ];
        }

        if ($topic = self::TOPICS[$story->type] ?? null) {
            return [
                'key'         => "topic-{$story->type}-{$language}",
                'title'       => $topic[$gujarati ? 1 : 0],
                'description' => '',
                'language'    => $language,
            ];
        }

        return null;
    }

    /** Card kis rashi ka hai: 0 = Mesh … 11 = Meen. Kisi ek rashi ka na ho to null. */
    public static function rashiOf(PartCard $card): ?int
    {
        $part = $card->part;

        switch ($part?->story?->type) {
            case 'rashifal': // roz ke card: sort_order 1–12 = Mesh … Meen
                return $card->sort_order >= 1 && $card->sort_order <= 12 ? $card->sort_order - 1 : null;

            case 'rashifal_long': // part.body me {"rashi": 0-11}
                $rashi = json_decode((string) $part->body, true)['rashi'] ?? null;

                return is_int($rashi) && $rashi >= 0 && $rashi <= 11 ? $rashi : null;

            case 'varshphal': // file ka naam: cards/vp-<rashi>-…
                if (! preg_match('#^cards/vp-([a-z]+)-#', (string) $card->image_path, $m)) {
                    return null;
                }
                $index = array_search($m[1], array_map('strtolower', VarshphalService::RASHIS), true);

                return $index === false ? null : $index;
        }

        return null;
    }
}
