<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * 🔮 Varshphal 2027 — saal bhar ka gochar (ganit se, AI se nahi) + "bhagyashali rashiyon" ki ranking.
 *
 * Tarikhein sidereal (Lahiri ayanamsa — PanchangService wala hi) me nikaali gayi hain,
 * astronomy-engine ephemeris se, IST me (6 ghante ki accuracy, din ke hisaab se kaafi):
 *   Shani: Meen → 3 Jun 2027 Mesh → 20 Oct 2027 vakri hokar wapas Meen (23 Feb 2028 phir Mesh)
 *   Guru:  Simha (31 Oct 2026 se) → 25 Jan 2027 vakri Kark → 26 Jun 2027 Simha → 26 Nov 2027 Kanya
 *   Rahu (mean): 6 Dec 2026 se poore 2027 Makar; Ketu hamesha Rahu se 7th = Kark
 * Naya saal banana ho to YEAR + PERIODS badlo (aur tarikhein phir se ephemeris se nikaalo).
 *
 * Ranking: Chandra rashi se har grah ka bhaav → classical gochar phal ke points,
 * jitne din grah us bhaav me hai utna weight. Sabse zyada score = Nambar 1.
 */
class VarshphalService
{
    public const YEAR = 2027;

    /** Project me rashi keys (Mesh → Meen) — RashifalController / AI isi spelling ko use karte hain. */
    public const RASHIS = ['Mesh', 'Vrishabh', 'Mithun', 'Kark', 'Simha', 'Kanya', 'Tula', 'Vrishchik', 'Dhanu', 'Makar', 'Kumbh', 'Meen'];

    public const NAMES = [
        'hindi'   => ['मेष', 'वृषभ', 'मिथुन', 'कर्क', 'सिंह', 'कन्या', 'तुला', 'वृश्चिक', 'धनु', 'मकर', 'कुंभ', 'मीन'],
        'english' => ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'],
        'gujarati' => ['મેષ', 'વૃષભ', 'મિથુન', 'કર્ક', 'સિંહ', 'કન્યા', 'તુલા', 'વૃશ્ચિક', 'ધન', 'મકર', 'કુંભ', 'મીન'],
    ];

    public const LANGS = ['hindi', 'english', 'gujarati'];

    public static function lang(string $lang): string
    {
        return in_array($lang, self::LANGS, true) ? $lang : 'hindi';
    }

    /** Grah => [[rashi index 0-11, from, to], ...] — sirf YEAR ke andar ke din. */
    public const PERIODS = [
        'shani' => [[11, '2027-01-01', '2027-06-02'], [0, '2027-06-03', '2027-10-19'], [11, '2027-10-20', '2027-12-31']],
        'guru'  => [[4, '2027-01-01', '2027-01-24'], [3, '2027-01-25', '2027-06-25'], [4, '2027-06-26', '2027-11-25'], [5, '2027-11-26', '2027-12-31']],
        'rahu'  => [[9, '2027-01-01', '2027-12-31']],
        'ketu'  => [[3, '2027-01-01', '2027-12-31']],
    ];

    /** Bhaav (1-12) => points. Guru 2/5/7/9/11 shubh; Shani & Rahu 3/6/11 shubh, Shani 12/1/2 = Sade Sati. */
    private const POINTS = [
        'shani' => [1 => -3, 2 => -3, 3 => 3, 4 => -2, 5 => -1, 6 => 3, 7 => -1, 8 => -2, 9 => -1, 10 => 0, 11 => 3, 12 => -3],
        'guru'  => [1 => -1, 2 => 3, 3 => -1, 4 => -2, 5 => 3, 6 => -1, 7 => 3, 8 => -2, 9 => 3, 10 => -1, 11 => 3, 12 => -2],
        'rahu'  => [1 => -1, 2 => -1, 3 => 2, 4 => -1, 5 => -1, 6 => 2, 7 => -1, 8 => -1, 9 => -1, 10 => 1, 11 => 2, 12 => -1],
        'ketu'  => [1 => -1, 2 => 0, 3 => 1, 4 => 0, 5 => 0, 6 => 1, 7 => 0, 8 => -1, 9 => 0, 10 => 0, 11 => 1, 12 => 0],
    ];

    private const WEIGHT = ['shani' => 1.0, 'guru' => 1.0, 'rahu' => 0.6, 'ketu' => 0.4];

    /**
     * 🎬 Kundli video ke scenes (intro aur outro ke beech) — sab rashiyon ke liye same gochar,
     * sirf bhaav badalta hai. Tarikhein ephemeris (Lahiri) se:
     *   Shani Mesh me 9 Aug se vakri; Guru Kark me 13 Apr tak vakri;
     *   Shukra 6 Jul–17 Sep asta (beech me Kark me, Surya ke saath); Mangal 8 Oct–18 Nov Vrishchik.
     * planets: [grah, rashi index]; tone_by: kis grah ke points se shubh/ashubh rang.
     */
    public const SCENES = [
        ['id' => 'shani_meen', 'planets' => [['shani', 11]], 'tone_by' => 'shani', 'badges' => [],
            'date' => ['hindi' => 'साल का ज़्यादातर हिस्सा', 'english' => 'Most of the year', 'gujarati' => 'વર્ષનો મોટો ભાગ'],
            'ai' => 'Shani in Meen (1 Jan–2 Jun and again 20 Oct–31 Dec, i.e. most of the year)'],
        ['id' => 'shani_mesh', 'planets' => [['shani', 0]], 'tone_by' => 'shani', 'badges' => ['neech'],
            'date' => ['hindi' => '3 जून – 19 अक्टूबर', 'english' => '3 June – 19 October', 'gujarati' => '3 જૂન – 19 ઑક્ટોબર'],
            'ai' => 'Shani in Mesh (3 Jun–19 Oct; debilitated, retrograde from 9 Aug)'],
        ['id' => 'guru_kark', 'planets' => [['guru', 3]], 'tone_by' => 'guru', 'badges' => ['uchcha'],
            'date' => ['hindi' => '25 जनवरी – 25 जून', 'english' => '25 January – 25 June', 'gujarati' => '25 જાન્યુઆરી – 25 જૂન'],
            'ai' => 'Guru in Kark (25 Jan–25 Jun; exalted, retrograde until 13 Apr)'],
        ['id' => 'guru_simha', 'planets' => [['guru', 4]], 'tone_by' => 'guru', 'badges' => [],
            'date' => ['hindi' => '26 जून – 25 नवंबर', 'english' => '26 June – 25 November', 'gujarati' => '26 જૂન – 25 નવેમ્બર'],
            'ai' => 'Guru in Simha (26 Jun–25 Nov, also 1–24 Jan; combust 16 Aug–15 Sep)'],
        ['id' => 'rahu_ketu', 'planets' => [['rahu', 9], ['ketu', 3]], 'tone_by' => 'rahu', 'badges' => [],
            'date' => ['hindi' => 'पूरा साल', 'english' => 'Whole year', 'gujarati' => 'આખું વર્ષ'],
            'ai' => 'Rahu in Makar and Ketu in Kark (whole year)'],
        ['id' => 'shukra_meen', 'planets' => [['shukra', 11]], 'tone_by' => 'shukra', 'badges' => ['uchcha'],
            'date' => ['hindi' => '15 अप्रैल – 10 मई', 'english' => '15 April – 10 May', 'gujarati' => '15 એપ્રિલ – 10 મે'],
            'ai' => 'Shukra in Meen (15 Apr–10 May; exalted)'],
        ['id' => 'shukra_asta', 'planets' => [['shukra', 3], ['surya', 3]], 'tone_by' => 'asta', 'badges' => ['asta'],
            'date' => ['hindi' => '6 जुलाई – 17 सितंबर · अस्त', 'english' => '6 July – 17 September · Combust', 'gujarati' => '6 જુલાઈ – 17 સપ્ટેમ્બર · અસ્ત'],
            'ai' => 'Shukra combust (asta) 6 Jul–17 Sep, close to the Sun (mostly in Kark) — love, comfort and luxury matters slow down; avoid starting marriage or big purchases in this window'],
        ['id' => 'mangal_vrishchik', 'planets' => [['mangal', 7]], 'tone_by' => 'mangal', 'badges' => ['swarashi'],
            'date' => ['hindi' => '8 अक्टूबर – 18 नवंबर', 'english' => '8 October – 18 November', 'gujarati' => '8 ઑક્ટોબર – 18 નવેમ્બર'],
            'ai' => 'Mangal in Vrishchik (8 Oct–18 Nov; own sign, strong)'],
    ];

    /** Rashi swami (Mesh → Meen). */
    public const LORDS = ['mangal', 'shukra', 'budh', 'chandra', 'surya', 'budh', 'shukra', 'mangal', 'guru', 'shani', 'shani', 'guru'];

    /** Shukra / Mangal ke shubh bhaav (Chandra se, classical gochar). */
    private const GOOD_HOUSES = [
        'shukra' => [1, 2, 3, 4, 5, 8, 9, 11, 12],
        'mangal' => [3, 6, 11],
    ];

    /** Ghar → jeevan ka kshetra (video ke upar chips: career / money / health / love / relations). */
    public const HOUSE_AREA = [
        1 => 'health', 2 => 'money', 3 => 'career', 4 => 'relations', 5 => 'love', 6 => 'health',
        7 => 'relations', 8 => 'health', 9 => 'career', 10 => 'career', 11 => 'money', 12 => 'money',
    ];

    public const HOUSE_MEANING = [
        'hindi' => [
            1 => 'पहला घर · शरीर और स्वभाव', 2 => 'दूसरा घर · धन और परिवार', 3 => 'तीसरा घर · साहस, भाई-बहन',
            4 => 'चौथा घर · घर, माता, सुख', 5 => 'पाँचवाँ घर · संतान, पढ़ाई, प्रेम', 6 => 'छठा घर · सेहत, कर्ज़, विरोधी',
            7 => 'सातवाँ घर · विवाह, साझेदारी', 8 => 'आठवाँ घर · अचानक बदलाव', 9 => 'नौवाँ घर · भाग्य और धर्म',
            10 => 'दसवाँ घर · करियर, मान-सम्मान', 11 => 'ग्यारहवाँ घर · लाभ और इच्छापूर्ति', 12 => 'बारहवाँ घर · खर्च, विदेश',
        ],
        'english' => [
            1 => '1st house · Self & personality', 2 => '2nd house · Money & family', 3 => '3rd house · Courage & siblings',
            4 => '4th house · Home, mother, comfort', 5 => '5th house · Children, studies, love', 6 => '6th house · Health, debts, rivals',
            7 => '7th house · Marriage & partnership', 8 => '8th house · Sudden changes', 9 => '9th house · Luck & dharma',
            10 => '10th house · Career & status', 11 => '11th house · Gains & wishes', 12 => '12th house · Expenses & abroad',
        ],
        'gujarati' => [
            1 => 'પહેલું ઘર · શરીર અને સ્વભાવ', 2 => 'બીજું ઘર · ધન અને પરિવાર', 3 => 'ત્રીજું ઘર · સાહસ, ભાઈ-બહેન',
            4 => 'ચોથું ઘર · ઘર, માતા, સુખ', 5 => 'પાંચમું ઘર · સંતાન, અભ્યાસ, પ્રેમ', 6 => 'છઠ્ઠું ઘર · સ્વાસ્થ્ય, દેવું, વિરોધી',
            7 => 'સાતમું ઘર · લગ્ન, ભાગીદારી', 8 => 'આઠમું ઘર · અચાનક ફેરફાર', 9 => 'નવમું ઘર · ભાગ્ય અને ધર્મ',
            10 => 'દસમું ઘર · કારકિર્દી, માન-સન્માન', 11 => 'અગિયારમું ઘર · લાભ અને ઇચ્છાપૂર્તિ', 12 => 'બારમું ઘર · ખર્ચ, વિદેશ',
        ],
    ];

    /**
     * Ek rashi ke video scenes — ganit wale hisse (bhaav, tarikh, badge, shubh/ashubh).
     * AI inme sirf `result` + `line` (narration) bharta hai.
     */
    public static function scenes(int $rashi, string $lang): array
    {
        $lang = self::lang($lang);
        $out = [];
        foreach (self::SCENES as $s) {
            $planets = [];
            $badges = $s['badges'];
            foreach ($s['planets'] as [$planet, $sign]) {
                $planets[] = ['planet' => $planet, 'sign' => $sign, 'house' => self::house($rashi, $sign)];
                if (self::LORDS[$rashi] === $planet) {
                    $badges[] = 'lord';
                }
            }
            $house = $planets[0]['house'];

            $tone = match ($s['tone_by']) {
                'asta' => 'mixed',
                'shukra', 'mangal' => in_array($house, self::GOOD_HOUSES[$s['tone_by']], true) ? 'good' : 'mixed',
                default => self::toneOf(self::POINTS[$s['tone_by']][$house]),
            };

            // Upar ke chips (करियर/पैसा/सेहत/प्यार/रिश्ते) me kaunsa jale — Shukra = prem, warna ghar se
            $area = $planets[0]['planet'] === 'shukra' ? 'love' : self::HOUSE_AREA[$house];

            $out[] = [
                'id'      => $s['id'],
                'area'    => $area,
                'planets' => $planets,
                'badges'  => array_values(array_unique($badges)),
                'tone'    => $tone,
                'date'    => $s['date'][$lang],
                'pill'    => self::HOUSE_MEANING[$lang][$house],
                'houses'  => array_values(array_unique(array_column($planets, 'house'))),
                'ai'      => $s['ai'] . ' = house ' . implode(' and ', array_column($planets, 'house'))
                    . " from this moon sign; tone {$tone}; life area to focus on: {$area}" . (in_array('lord', $badges, true) ? '; this planet is the rashi lord' : ''),
            ];
        }

        return $out;
    }

    private static function toneOf(int $points): string
    {
        return $points >= 2 ? 'good' : ($points <= -2 ? 'hard' : 'mixed');
    }

    private const MONTHS = [
        'hindi'   => ['जन.', 'फ़र.', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अग.', 'सित.', 'अक्टू.', 'नव.', 'दिस.'],
        'english' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'gujarati' => ['જાન્યુ.', 'ફેબ્રુ.', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઑગ.', 'સપ્ટે.', 'ઑક્ટો.', 'નવે.', 'ડિસે.'],
    ];

    public static function house(int $rashi, int $sign): int
    {
        return (($sign - $rashi + 12) % 12) + 1;
    }

    /** rashi index => rank (1 = sabse bhagyashali). Barabar score par Guru ka score aage. */
    public static function ranking(): array
    {
        $rows = [];
        foreach (range(0, 11) as $r) {
            $total = 0.0;
            $guru = 0.0;
            foreach (self::PERIODS as $planet => $periods) {
                foreach ($periods as [$sign, $from, $to]) {
                    $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
                    $pts = self::POINTS[$planet][self::house($r, $sign)] * self::WEIGHT[$planet] * $days / 365;
                    $total += $pts;
                    if ($planet === 'guru') {
                        $guru += $pts;
                    }
                }
            }
            $rows[] = ['rashi' => $r, 'score' => round($total, 3), 'guru' => $guru];
        }

        usort($rows, fn ($a, $b) => [$b['score'], $b['guru'], $a['rashi']] <=> [$a['score'], $a['guru'], $b['rashi']]);

        $rank = [];
        foreach ($rows as $i => $row) {
            $rank[$row['rashi']] = $i + 1;
        }
        ksort($rank);

        return $rank;
    }

    /**
     * Sabse shubh 3 mahine (har mahine ki 15 tarikh par grahon ke bhaav ka score) — kram se.
     * AI ise ganit ke ulat likh deta tha (Guru 6th me ho tab bhi wahi mahina), isliye yahin se.
     */
    public static function bestMonths(int $rashi, string $lang): string
    {
        $scores = [];
        foreach (range(1, 12) as $m) {
            $day = sprintf('%d-%02d-15', self::YEAR, $m);
            $score = 0.0;
            foreach (self::PERIODS as $planet => $periods) {
                foreach ($periods as [$sign, $from, $to]) {
                    if ($day >= $from && $day <= $to) {
                        $score += self::POINTS[$planet][self::house($rashi, $sign)] * self::WEIGHT[$planet];
                    }
                }
            }
            $scores[$m] = $score;
        }
        // Score ke kram me (barabar ho to pehle wala mahina), top 3 → calendar kram
        uksort($scores, fn ($a, $b) => [$scores[$b], $a] <=> [$scores[$a], $b]);
        $top = array_slice(array_keys($scores), 0, 3);
        sort($top);

        $names = match (self::lang($lang)) {
            'english'  => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            'gujarati' => ['જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઑગસ્ટ', 'સપ્ટેમ્બર', 'ઑક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'],
            default    => ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
        };

        return implode(', ', array_map(fn ($m) => $names[$m - 1], $top));
    }

    /** Sade Sati / Dhaiya ka haal (Shani ka bhaav se). null = koi nahi. */
    public static function shaniPhase(int $house): ?string
    {
        return match ($house) {
            12 => 'sade_sati_1', 1 => 'sade_sati_2', 2 => 'sade_sati_3',
            4, 8 => 'dhaiya',
            default => null,
        };
    }

    /**
     * 🎬 Ek rashi ke kundli video ka poora ganit wala data (AI prompt, animation, caption teeno isi se).
     */
    public static function videoPlan(int $rashi, string $lang, array $ranking): array
    {
        $lang = self::lang($lang);

        $phases = [];
        foreach (self::PERIODS['shani'] as [$sign, $from, $to]) {
            if ($p = self::shaniPhase(self::house($rashi, $sign))) {
                $phases[] = [$p, $from, $to];
            }
        }

        return [
            'rashi_key'      => self::RASHIS[$rashi],
            'rashi_idx'      => $rashi,
            'lang'           => $lang,
            'name'           => self::NAMES[$lang][$rashi],
            'name_en'        => self::NAMES['english'][$rashi],
            'name_hi'        => self::NAMES['hindi'][$rashi],
            'rank'           => $ranking[$rashi],
            'shani_note'     => self::phaseNote($phases, $lang),
            'shani_note_en'  => self::phaseNote($phases, 'english'),
            'best_months'    => self::bestMonths($rashi, $lang),
            'best_months_en' => self::bestMonths($rashi, 'english'),
            'scenes'         => self::scenes($rashi, $lang),
        ];
    }

    private static function date(string $ymd, string $lang): string
    {
        $c = Carbon::parse($ymd);

        return $c->day . ' ' . self::MONTHS[$lang][$c->month - 1];
    }

    /** "साढ़ेसाती: अंतिम चरण (1 जन.–2 जून, 20 अक्टू.–31 दिस.)" — khaali = koi nahi. */
    private static function phaseNote(array $phases, string $lang): string
    {
        if (! $phases) {
            return '';
        }
        $label = [
            'hindi'   => ['sade_sati_1' => 'साढ़ेसाती: पहला चरण', 'sade_sati_2' => 'साढ़ेसाती: दूसरा (मध्य) चरण', 'sade_sati_3' => 'साढ़ेसाती: अंतिम चरण', 'dhaiya' => 'शनि की ढैय्या'],
            'english' => ['sade_sati_1' => 'Sade Sati: phase 1', 'sade_sati_2' => 'Sade Sati: phase 2 (peak)', 'sade_sati_3' => 'Sade Sati: last phase', 'dhaiya' => 'Shani Dhaiya'],
            'gujarati' => ['sade_sati_1' => 'સાડાસાતી: પહેલો તબક્કો', 'sade_sati_2' => 'સાડાસાતી: બીજો (મધ્ય) તબક્કો', 'sade_sati_3' => 'સાડાસાતી: છેલ્લો તબક્કો', 'dhaiya' => 'શનિની નાની પનોતી'],
        ][$lang];

        // Ek hi phase do baar (vakri wapsi) ho to tarikhein jodo
        $grouped = [];
        foreach ($phases as [$p, $from, $to]) {
            $grouped[$p][] = self::date($from, $lang) . '–' . self::date($to, $lang);
        }

        return implode(' · ', array_map(
            fn ($p, $ranges) => $label[$p] . ' (' . implode(', ', $ranges) . ')',
            array_keys($grouped), $grouped
        ));
    }
}

