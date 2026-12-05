<?php

namespace App\Support;

/**
 * 💪 Gujarat Constable Special 2026 — "Motivation" wali animated video: taiyari kar rahe yuvaon ka hausla badhane ke liye.
 *
 * Ek video = badi pehli line → 3-5 chhoti line, har line ka apna animated vector drishya (topi, daud, ghadi, kitaab…)
 * → yaadgaar aakhri line → "comment me likho: હું કરીશ".
 * Har video ALAG dikhe, isliye kai roop (LOOKS): police / subah / raat / khaki notebook / josh — apne aap badalte rehte hain.
 *
 * Ye motivation hai, jaankari nahi — script me koi ank / tareekh / sarkari daava nahi hota, aur "pakka selection"
 * jaisi guarantee bhi nahi (ShayariStudioAiService::generateConstableMotivation isi par chetavni deta hai).
 */
class ConstableMotivation
{
    /** stories.type — quiz se alag, taaki comment par hausla badhane wala jawab jaaye (sahi / galat wala nahi). */
    public const TYPE = 'constable_motivation';

    public const TITLE = 'Gujarat Constable Special 2026 — Motivation';

    /** AskedQuestion ka topic — ban chuki lines dobara na aayein. */
    public const TOPIC = 'constable: motivation';

    /** Aakhri drishya ki line: comment me ye likhne ko kaho (comment badhte hain; auto-reply hausla deta hai). */
    public const CTA = 'કોમેન્ટમાં લખો: "હું કરીશ"';

    /** Wahi baat awaaz me. */
    public const CTA_SAY = 'તમે પણ તૈયાર છો? તો કોમેન્ટમાં લખો, હું કરીશ.';

    /**
     * Video ke roop (look) — resources/views/admin/quiz/_motivation_engine.blade.php ke LOOKS se mel khaate hain.
     * Naya look: wahan function + yahan naam.
     */
    public const LOOKS = ['police', 'sunrise', 'night', 'khaki', 'fire'];

    /**
     * Har line ka animated vector icon (_police_icons.blade.php) — naam => matlab (AI ke liye, Hinglish).
     * Naya icon: wahan function + yahan naam aur matlab.
     */
    public const ICONS = [
        'cap'      => 'vardi ki topi — police banne ka sapna',
        'shield'   => 'farz, suraksha, garv, khud par bharosa',
        'run'      => 'daud, sharirik taiyari',
        'clock'    => 'samay, subah jaldi uthna, anushasan',
        'book'     => 'padhai, revision',
        'target'   => 'lakshya, dhyan, focus',
        'medal'    => 'mehnat ka phal, safalta',
        'sunrise'  => 'nayi shuruaat, ummeed, subah',
        'heart'    => 'parivaar, maa-baap, ghar',
        'mountain' => 'mushkil, sangharsh, ooncha lakshya',
        'fire'     => 'josh, himmat, dobara khade hona',
        'dumbbell' => 'taakat, kasrat, mazbooti',
        'calendar' => 'roz-roz, niyamitata, pariksha ke din',
        'steps'    => 'dheere-dheere tarakki, ek-ek kadam',
        'phone'    => 'mobile / dhyan bhatkane wali cheezon se doori',
    ];

    /**
     * $count video ke liye look: pichhli video se aage ka (har video alag dikhe). $offset = ab tak kitni ban chuki.
     *
     * @return list<string>
     */
    public static function looks(int $count, int $offset = 0): array
    {
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = self::LOOKS[($offset + $i) % count(self::LOOKS)];
        }

        return $out;
    }

    /**
     * Bhaav (theme). `angle` AI ke liye hai (Hinglish) — video me nahi dikhta.
     */
    public const THEMES = [
        'vardi' => ['label' => 'વર્દીનું સપનું', 'emoji' => '👮',
            'angle' => 'Vardi pehenne ka sapna — wahi sapna roz ki mehnat ki wajah hai; sapne ko roz thoda-thoda kamaana padta hai'],
        'running' => ['label' => 'દોડની મહેનત', 'emoji' => '🏃',
            'angle' => 'Subah ki daud: shuru me saans phoolti hai, par roz thoda aage — sharir dheere-dheere taiyaar hota hai; aaj ka ek chakkar kal ki taakat'],
        'discipline' => ['label' => 'રોજની શિસ્ત', 'emoji' => '⏰',
            'angle' => 'Roz ka chhota niyam (time-table, mobile se thodi doori, roz padhna) — josh kabhi-kabhi aata hai, anushasan roz kaam karta hai'],
        'comeback' => ['label' => 'ફરી ઊભા થાવ', 'emoji' => '🔥',
            'angle' => 'Pichhli baar na hua to kya — haar ant nahi, seekh hai; galti samjho aur dobara khade ho jao'],
        'family' => ['label' => 'માતા-પિતાનું ગૌરવ', 'emoji' => '❤️',
            'angle' => 'Maa-baap ki aankhon ka garv aur ghar ki ummeed — unki mehnat ko yaad karke apni mehnat jaari rakhna'],
        'focus' => ['label' => 'પોતાની તૈયારી પર ધ્યાન', 'emoji' => '🎯',
            'angle' => 'Doosron se tulna chhodo; kal ke apne aap se behtar bano — ek din, ek lakshya, ek kadam'],
        'exam_near' => ['label' => 'પરીક્ષા નજીક છે', 'emoji' => '📅',
            'angle' => 'Pariksha paas aa rahi hai: ghabrahat nahi — revision, poori neend aur ab tak ki mehnat par bharosa'],
        'morning' => ['label' => 'સવારની શરૂઆત', 'emoji' => '🌅',
            'angle' => 'Subah jaldi uthna din ki pehli jeet hai — aaj ka din poori lagan se, kal ki chinta kal'],
        'selfbelief' => ['label' => 'પોતાના પર વિશ્વાસ', 'emoji' => '💪',
            'angle' => 'Gaon ya saadharan ghar se ho to bhi — mehnat ka raasta sabke liye khula hai; khud par bharosa rakho, shuruaat chhoti hi sahi'],
    ];

    /** Bhaav ka data (key ke saath) ya null. */
    public static function get(?string $key): ?array
    {
        return isset(self::THEMES[$key]) ? ['key' => $key] + self::THEMES[$key] : null;
    }

    /**
     * $count video ke liye bhaav chuno: 'mix' = alag-alag (random), warna wahi bhaav har video me.
     *
     * @return list<array>
     */
    public static function pick(string $key, int $count): array
    {
        if ($key !== 'mix' && ($one = self::get($key))) {
            return array_fill(0, $count, $one);
        }
        $keys = array_keys(self::THEMES);
        shuffle($keys);
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = self::get($keys[$i % count($keys)]);
        }

        return $out;
    }
}
