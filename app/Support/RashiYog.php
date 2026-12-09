<?php

namespace App\Support;

/**
 * 🪐 Rashi Yog Video — har rashi ki alag-alag topic par chhoti animated video (2027):
 *   "achhi khabar (yog) → par ek dikkat (grah) → ye saral upay" — Hindi / Gujarati.
 *
 * Grah ki taarikhein yahin PAKKI likhi hain (Lahiri / Vedic, Dec 2026 me kai panchang se milayi) — AI sirf
 * inhi me se chunta hai, khud taarikh nahi gadhta. Bhaav (house) aur Sade Sati / Dhaiya code khud nikalta hai.
 *
 * Video ka chitra: resources/views/admin/rashi_yog/_engine.blade.php — har topic ka apna rang + vector animation.
 */
class RashiYog
{
    /** stories.type */
    public const TYPE = 'rashi_yog';

    /** AskedQuestion topic — kaunsa rashi × topic kis bhasha me ban chuka. */
    public const TOPIC = 'rashi_yog: made';

    public const YEAR = 2027;

    public const LANGUAGES = ['hindi' => 'हिंदी', 'gujarati' => 'ગુજરાતી'];

    /** key => [latin, hindi, gujarati, swami grah] — kram Mesh se Meen (index = rashi number - 1). */
    public const RASHIS = [
        'mesh'      => ['Mesh', 'मेष', 'મેષ', 'mangal'],
        'vrishabh'  => ['Vrishabh', 'वृषभ', 'વૃષભ', 'shukra'],
        'mithun'    => ['Mithun', 'मिथुन', 'મિથુન', 'budh'],
        'kark'      => ['Kark', 'कर्क', 'કર્ક', 'chandra'],
        'simha'     => ['Simha', 'सिंह', 'સિંહ', 'surya'],
        'kanya'     => ['Kanya', 'कन्या', 'કન્યા', 'budh'],
        'tula'      => ['Tula', 'तुला', 'તુલા', 'shukra'],
        'vrishchik' => ['Vrishchik', 'वृश्चिक', 'વૃશ્ચિક', 'mangal'],
        'dhanu'     => ['Dhanu', 'धनु', 'ધન', 'guru'],
        'makar'     => ['Makar', 'मकर', 'મકર', 'shani'],
        'kumbh'     => ['Kumbh', 'कुंभ', 'કુંભ', 'shani'],
        'meen'      => ['Meen', 'मीन', 'મીન', 'guru'],
    ];

    /** Grah ke naam (engine me grah ka gola / rang key se). */
    public const GRAHS = [
        'surya'   => ['Surya (Sun)', 'सूर्य', 'સૂર્ય'],
        'chandra' => ['Chandra (Moon)', 'चंद्र', 'ચંદ્ર'],
        'mangal'  => ['Mangal (Mars)', 'मंगल', 'મંગળ'],
        'budh'    => ['Budh (Mercury)', 'बुध', 'બુધ'],
        'guru'    => ['Guru (Jupiter)', 'गुरु', 'ગુરુ'],
        'shukra'  => ['Shukra (Venus)', 'शुक्र', 'શુક્ર'],
        'shani'   => ['Shani (Saturn)', 'शनि', 'શનિ'],
        'rahu'    => ['Rahu', 'राहु', 'રાહુ'],
        'ketu'    => ['Ketu', 'केतु', 'કેતુ'],
    ];

    /**
     * Topic: [hindi label, gujarati label, AI ke liye kya dekhna hai (Hinglish), bhaav jo is topic ke hain, khaas grah].
     * Har topic ka engine me apna theme (rang + chitra) — key wahi.
     * 'mix' = ek hi video me 3 kshetra (paisa / prem / sehat jaise), har ek apne theme me.
     */
    public const TOPICS = [
        'vivah'    => ['विवाह योग', 'લગ્ન યોગ', 'Shaadi ka yog — rishta pakka hona, shaadi me deri ya rukawat, vivahit jeevan me mel', [7, 2, 11], ['guru', 'shukra']],
        'prem'     => ['प्रेम जीवन', 'પ્રેમ જીવન', 'Prem / love life — naya rishta, purane rishte me mithas, galatfehmi, partner ka saath', [5, 7, 11], ['shukra', 'chandra']],
        'career'   => ['नौकरी-कारोबार', 'નોકરી-ધંધો', 'Naukri / business — promotion, nayi naukri, tabadla, business me badhat ya mehnat', [10, 6, 11], ['shani', 'surya']],
        'paisa'    => ['धन लाभ', 'ધન લાભ', 'Paisa — aamdani badhna, bachat, ruka paisa milna, faltu kharcha', [2, 11, 9], ['guru', 'shukra']],
        'loan'     => ['कर्ज़ से मुक्ति', 'દેવામાંથી મુક્તિ', 'Karz / loan — purana karz utarna, naya loan lene me sawdhani, EMI ka bojh', [6, 8, 12], ['shani', 'rahu']],
        'ghar'     => ['घर-वाहन', 'ઘર-વાહન', 'Ghar / property / vahan — naya ghar ya gaadi, property ke kaam, ghar ki marammat', [4, 11, 2], ['mangal', 'shukra']],
        'parivaar' => ['परिवार', 'પરિવાર', 'Parivaar — ghar me shanti, mata-pita ka saath, bhai-behen se rishte, ghar ke jhagde', [4, 2, 3], ['chandra', 'guru']],
        'santaan'  => ['संतान सुख', 'સંતાન સુખ', 'Santaan — santaan prapti ka yog, bachchon ki padhai aur tarakki, bachchon ki chinta', [5, 9, 11], ['guru', 'chandra']],
        'sehat'    => ['सेहत', 'તબિયત', 'Sehat — taakat aur urja, purani bimari me rahat, kis cheez ka dhyan rakhein (bina dawai ki salah ke)', [1, 6, 8], ['surya', 'shani']],
        'rajneeti' => ['राजनीति-मान सम्मान', 'રાજકારણ-માન સન્માન', 'Rajneeti / samaj me naam — pad, chunav, samaj seva, maan-samman, virodhi (kisi party ka naam nahi)', [10, 11, 1], ['surya', 'rahu']],
        'gochar'   => ['ग्रह गोचर', 'ગ્રહ ગોચર', 'Is saal ka sabse bada grah gochar is rashi ke liye — kaunsa grah aa raha hai / ja raha hai, kya achha, kya sambhalna', [], []],
        'mix'      => ['पूरा साल', 'આખું વર્ષ', '2027 ki 3 khaas baatein — 3 alag kshetra (jaise paisa, prem, sehat), har ek ki ek line', [], []],
    ];

    /** Mix video me kshetra (theme) jo AI chun sakta hai. */
    public const AREAS = ['vivah', 'prem', 'career', 'paisa', 'loan', 'ghar', 'parivaar', 'santaan', 'sehat', 'rajneeti'];

    /** Upay ke chitra (engine me har ek ka vector animation). */
    public const UPAY_ICONS = [
        'diya'   => 'diya / deepak jalana',
        'jal'    => 'Surya ko jal (arghya) ya Shivling par jal',
        'daan'   => 'daan — anaj, kapda, til, gud (garib / mandir)',
        'tulsi'  => 'Tulsi ki pooja / jal',
        'mantra' => 'mantra jaap (jaise Om Namah Shivay, Hanuman Chalisa)',
        'peepal' => 'Peepal ke ped ki pooja / diya',
        'roti'   => 'gaay / kutte / pakshi ko roti-daana',
    ];

    /**
     * 2027 ke bade grah gochar (Lahiri). [grah, rashi index 0-11, se, tak, note]
     * Shani: Meen → 3 Jun 2027 Mesh → ~20 Oct 2027 vakri hokar wapas Meen (2028 me phir Mesh).
     * Guru: Simha (31 Oct 2026 se) → 25 Jan 2027 vakri Kark → 26 Jun 2027 Simha → 26 Nov 2027 Kanya.
     * Rahu Makar / Ketu Kark — 5 Dec 2026 se poore 2027.
     */
    public const GOCHAR = [
        ['shani', 11, '2027-01-01', '2027-06-02', ''],
        ['shani', 0, '2027-06-03', '2027-10-19', 'Mesh me Shani neech ka'],
        ['shani', 11, '2027-10-20', '2027-12-31', 'vakri hokar wapas Meen'],
        ['guru', 4, '2027-01-01', '2027-01-24', ''],
        ['guru', 3, '2027-01-25', '2027-06-25', 'vakri; Kark me Guru uchch ka'],
        ['guru', 4, '2027-06-26', '2027-11-25', ''],
        ['guru', 5, '2027-11-26', '2027-12-31', ''],
        ['rahu', 9, '2027-01-01', '2027-12-31', ''],
        ['ketu', 3, '2027-01-01', '2027-12-31', ''],
    ];

    public const HASHTAGS = '#rashifal2027 #varshphal2027 #jyotish #astrology #rashifal';

    public const CTA = [
        'hindi'    => ['lines' => ['अपनी राशि का 2027', '*Follow* करो'], 'share' => 'परिवार को Share करो',
            'say' => 'अपनी राशि की ऐसी और बातें जानने के लिए Follow करो, और ये वीडियो अपने परिवार को भेजो।'],
        'gujarati' => ['lines' => ['તમારી રાશિનું 2027', '*Follow* કરો'], 'share' => 'પરિવારને Share કરો',
            'say' => 'તમારી રાશિની આવી બીજી વાતો જાણવા માટે Follow કરો, અને આ વીડિયો તમારા પરિવારને મોકલો.'],
    ];

    /** Collection ka naam (bhasha ke hisaab se alag). */
    public static function title(string $language): string
    {
        return '🪐 Rashi Yog 2027 — ' . ($language === 'gujarati' ? 'Gujarati' : 'Hindi');
    }

    public static function rashiName(string $rashi, string $language): string
    {
        return self::RASHIS[$rashi][$language === 'gujarati' ? 2 : 1] ?? $rashi;
    }

    public static function topicLabel(string $topic, string $language): string
    {
        return self::TOPICS[$topic][$language === 'gujarati' ? 1 : 0] ?? $topic;
    }

    public static function grahName(string $grah, string $language): string
    {
        return self::GRAHS[$grah][$language === 'gujarati' ? 2 : 1] ?? $grah;
    }

    public static function doneKey(string $rashi, string $topic, string $language): string
    {
        return "yog:{$rashi}:{$topic}|{$language}";
    }

    /** Rashi index (0 = Mesh) se grah wali rashi kaunsa bhaav (1-12). */
    public static function house(int $rashiIdx, int $grahIdx): int
    {
        return (($grahIdx - $rashiIdx + 12) % 12) + 1;
    }

    /**
     * Is rashi ke liye 2027 ke grah gochar — AI ko dene wali pakki lines (Hinglish).
     *
     * @return list<string>
     */
    public static function gocharFacts(string $rashi): array
    {
        $idx = array_search($rashi, array_keys(self::RASHIS), true);
        $names = array_column(self::RASHIS, 0);
        $fmt = fn ($d) => date('j M', strtotime($d));
        $lines = [];
        foreach (self::GOCHAR as [$grah, $sign, $from, $to, $note]) {
            $h = self::house($idx, $sign);
            $line = self::GRAHS[$grah][0] . ': ' . $fmt($from) . ' – ' . $fmt($to) . " {$names[$sign]} rashi me = aapki rashi se {$h}va bhaav"
                . ($note ? " ({$note})" : '');
            if ($grah === 'shani') {
                $line .= in_array($h, [12, 1, 2], true) ? ' → SADE SATI chalegi' : (in_array($h, [4, 8], true) ? ' → Shani ki DHAIYA chalegi' : '');
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /** Admin dropdown ke liye. */
    public static function rashiOptions(): array
    {
        return array_map(fn ($r) => "{$r[1]} ({$r[0]})", self::RASHIS);
    }

    public static function topicOptions(): array
    {
        return array_map(fn ($t) => $t[0], self::TOPICS);
    }

    /**
     * Auto: jo rashi × topic is bhasha me abhi nahi bana, wo — aise kram me ki lagaatar do video
     * na ek rashi ki hon na ek topic ki. Rashi / topic tay ho to sirf usi me se.
     *
     * @param  list<string>  $made  AskedQuestion::recentFor() (naye pehle) + page par pehle se bane
     * @return list<array{0: string, 1: string}>  [rashi, topic]
     */
    public static function nextPairs(string $language, int $count, array $made, ?string $rashi = null, ?string $topic = null): array
    {
        $rk = array_keys(self::RASHIS);
        $tk = array_keys(self::TOPICS);
        $all = [];
        // (13q + r) % 12 — har (rashi, topic) jodi theek ek baar, aur pados me alag rashi + alag topic
        for ($q = 0; $q < 12; $q++) {
            for ($r = 0; $r < 12; $r++) {
                $all[] = [$rk[$r], $tk[(13 * $q + $r) % 12]];
            }
        }
        $all = array_values(array_filter($all, fn ($p) => (! $rashi || $p[0] === $rashi) && (! $topic || $p[1] === $topic)));
        $fresh = array_values(array_filter($all, fn ($p) => ! in_array(self::doneKey($p[0], $p[1], $language), $made, true)));
        // Sab ban chuke: jo sabse pehle bana tha wo pehle
        $old = [];
        foreach (array_reverse($made) as $m) {
            if (preg_match('/^yog:([a-z]+):([a-z]+)\|' . preg_quote($language, '/') . '$/', $m, $x)) {
                $old[] = [$x[1], $x[2]];
            }
        }
        $old = array_values(array_filter($old, fn ($p) => in_array($p, $all, true)));
        $order = [];
        foreach (array_merge($fresh, $old, $all) as $p) {
            if (! in_array($p, $order, true)) {
                $order[] = $p;
            }
        }

        return array_slice($order, 0, max(1, min($count, count($order))));
    }
}
