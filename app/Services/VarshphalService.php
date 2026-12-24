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

    public const SERIES = ['kundli', 'months', 'warning', 'lucky'];

    private const KIT_BY_LORD = [
        'mangal' => [
            'mukhi' => 3, 'color_hex' => '#ef4444', 'devta' => 'hanuman',
            'mantra' => ['hindi' => 'ॐ क्रां क्रीं क्रौं सः भौमाय नमः', 'gujarati' => 'ૐ ક્રાં ક્રીં ક્રૌં સઃ ભૌમાય નમઃ', 'english' => 'Om Kraam Kreem Kraum Sah Bhaumaya Namah'],
            'color'  => ['hindi' => 'लाल व केसरिया', 'gujarati' => 'લાલ અને કેસરી', 'english' => 'Red & Saffron'],
            'day'    => ['hindi' => 'मंगलवार', 'gujarati' => 'મંગળવાર', 'english' => 'Tuesday'],
            'num'    => 9,
        ],
        'shukra' => [
            'mukhi' => 6, 'color_hex' => '#f8fafc', 'devta' => 'lakshmi',
            'mantra' => ['hindi' => 'ॐ शुं शुक्राय नमः', 'gujarati' => 'ૐ શું શુક્રાય નમઃ', 'english' => 'Om Shum Shukraya Namah'],
            'color'  => ['hindi' => 'सफ़ेद व क्रीम', 'gujarati' => 'સફેદ અને ક્રીમ', 'english' => 'White & Cream'],
            'day'    => ['hindi' => 'शुक्रवार', 'gujarati' => 'શુક્રવાર', 'english' => 'Friday'],
            'num'    => 6,
        ],
        'budh' => [
            'mukhi' => 4, 'color_hex' => '#22c55e', 'devta' => 'ganesh',
            'mantra' => ['hindi' => 'ॐ ब्रां ब्रीं ब्रौं सः बुधाय नमः', 'gujarati' => 'ૐ બ્રાં બ્રીં બ્રૌં સઃ બુધાય નમઃ', 'english' => 'Om Braam Breem Braum Sah Budhaya Namah'],
            'color'  => ['hindi' => 'हरा', 'gujarati' => 'લીલો', 'english' => 'Emerald Green'],
            'day'    => ['hindi' => 'बुधवार', 'gujarati' => 'બુધવાર', 'english' => 'Wednesday'],
            'num'    => 5,
        ],
        'chandra' => [
            'mukhi' => 2, 'color_hex' => '#93c5fd', 'devta' => 'shiv',
            'mantra' => ['hindi' => 'ॐ नमः शिवाय', 'gujarati' => 'ૐ નમઃ શિવાય', 'english' => 'Om Namah Shivaya'],
            'color'  => ['hindi' => 'सफ़ेद व मोतिया', 'gujarati' => 'સફેદ અને મોતી', 'english' => 'Pearl White'],
            'day'    => ['hindi' => 'सोमवार', 'gujarati' => 'સોમવાર', 'english' => 'Monday'],
            'num'    => 2,
        ],
        'surya' => [
            'mukhi' => 1, 'color_hex' => '#f59e0b', 'devta' => 'surya',
            'mantra' => ['hindi' => 'ॐ घृणि सूर्याय नमः', 'gujarati' => 'ૐ ઘૃણિ સૂર્યાય નમઃ', 'english' => 'Om Ghrini Suryaya Namah'],
            'color'  => ['hindi' => 'सुनहरा व नारंगी', 'gujarati' => 'સોનેરી અને નારંગી', 'english' => 'Gold & Orange'],
            'day'    => ['hindi' => 'रविवार', 'gujarati' => 'રવિવાર', 'english' => 'Sunday'],
            'num'    => 1,
        ],
        'guru' => [
            'mukhi' => 5, 'color_hex' => '#facc15', 'devta' => 'vishnu',
            'mantra' => ['hindi' => 'ॐ नमो भगवते वासुदेवाय', 'gujarati' => 'ૐ નમો ભગવતે વાસુદેવાય', 'english' => 'Om Namo Bhagavate Vasudevaya'],
            'color'  => ['hindi' => 'पीला', 'gujarati' => 'પીળો', 'english' => 'Bright Yellow'],
            'day'    => ['hindi' => 'गुरुवार', 'gujarati' => 'ગુરુવાર', 'english' => 'Thursday'],
            'num'    => 3,
        ],
        'shani' => [
            'mukhi' => 7, 'color_hex' => '#6366f1', 'devta' => 'shani',
            'mantra' => ['hindi' => 'ॐ शं शनैश्चराय नमः', 'gujarati' => 'ૐ શં શનૈશ્ચરાય નમઃ', 'english' => 'Om Sham Shanaischaraya Namah'],
            'color'  => ['hindi' => 'नीला व बैंगनी', 'gujarati' => 'વાદળી અને જાંબલી', 'english' => 'Indigo & Royal Blue'],
            'day'    => ['hindi' => 'शनिवार', 'gujarati' => 'શનિવાર', 'english' => 'Saturday'],
            'num'    => 8,
        ],
    ];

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

    /** Rashi ke swami grah ki kit ek bhasha me: mantra, rang, din, ank, devta (Long Rashifal bhi isi se). */
    public static function kitFor(int $rashi, string $lang): array
    {
        $lord = self::LORDS[$rashi];
        $kit = self::KIT_BY_LORD[$lord];

        return [
            'lord' => $lord, 'devta' => $kit['devta'], 'mukhi' => $kit['mukhi'], 'num' => $kit['num'], 'color_hex' => $kit['color_hex'],
            'mantra' => $kit['mantra'][$lang], 'color' => $kit['color'][$lang], 'day' => $kit['day'][$lang],
        ];
    }

    /** Bhaav (1-12) => points. Guru 2/5/7/9/11 shubh; Shani & Rahu 3/6/11 shubh, Shani 12/1/2 = Sade Sati. */
    private const POINTS = [
        'shani' => [1 => -3, 2 => -3, 3 => 3, 4 => -2, 5 => -1, 6 => 3, 7 => -1, 8 => -2, 9 => -1, 10 => 0, 11 => 3, 12 => -3],
        'guru'  => [1 => -1, 2 => 3, 3 => -1, 4 => -2, 5 => 3, 6 => -1, 7 => 3, 8 => -2, 9 => 3, 10 => -1, 11 => 3, 12 => -2],
        'rahu'  => [1 => -1, 2 => -1, 3 => 2, 4 => -1, 5 => -1, 6 => 2, 7 => -1, 8 => -1, 9 => -1, 10 => 1, 11 => 2, 12 => -1],
        'ketu'  => [1 => -1, 2 => 0, 3 => 1, 4 => 0, 5 => 0, 6 => 1, 7 => 0, 8 => -1, 9 => 0, 10 => 0, 11 => 1, 12 => 0],
    ];

    private const WEIGHT = ['shani' => 1.0, 'guru' => 1.0, 'rahu' => 0.6, 'ketu' => 0.4];

    /**
     * 🎬 Kundli video ke gochar-scene (catalogue). Har rashi me inme se kuch hi chune jaate hain
     * (planScenes) — sab rashiyon ki video ek jaisi nahi. Tarikhein ephemeris (Lahiri, IST) se:
     *   Shani Mesh me 9 Aug se vakri; Guru Kark me 13 Apr tak vakri, Simha me 16 Aug–15 Sep asta;
     *   Shukra 15 Apr–10 May Meen (uchcha), 6 Jul–17 Sep asta (beech me Kark me);
     *   Mangal 10 Jan–1 Apr vakri, 10 Mar–26 Apr Kark (neech), 8 Oct–18 Nov Vrishchik (swarashi);
     *   Budh 10 Jun–4 Jul Mithun me vakri, 31 Aug–21 Sep Kanya (uchcha); Surya 17 Aug–16 Sep Simha;
     *   2 Aug 2027 poorn surya grahan, Surya Kark me (Ketu ke paas) — Bharat me aanshik (Delhi ~8%).
     *   (2027 ke teeno chandra grahan upchhaya/penumbral — dharmik mahatva nahi, isliye nahi.)
     * planets: [grah, rashi index]; tone_by: shubh/ashubh rang kis niyam se; from: kram ke liye.
     */
    public const EVENTS = [
        'shani_meen' => ['planets' => [['shani', 11]], 'tone_by' => 'shani', 'badges' => [], 'from' => '2027-01-01',
            'date' => ['hindi' => 'साल का ज़्यादातर हिस्सा', 'english' => 'Most of the year', 'gujarati' => 'વર્ષનો મોટો ભાગ'],
            'ai' => 'Shani in Meen (1 Jan–2 Jun and again 20 Oct–31 Dec, i.e. most of the year)'],
        'shani_mesh' => ['planets' => [['shani', 0]], 'tone_by' => 'shani', 'badges' => ['neech'], 'from' => '2027-06-03',
            'date' => ['hindi' => '3 जून – 19 अक्टूबर', 'english' => '3 June – 19 October', 'gujarati' => '3 જૂન – 19 ઑક્ટોબર'],
            'ai' => 'Shani in Mesh (3 Jun–19 Oct; debilitated, retrograde from 9 Aug)'],
        'guru_kark' => ['planets' => [['guru', 3]], 'tone_by' => 'guru', 'badges' => ['uchcha'], 'from' => '2027-01-25',
            'date' => ['hindi' => '25 जनवरी – 25 जून', 'english' => '25 January – 25 June', 'gujarati' => '25 જાન્યુઆરી – 25 જૂન'],
            'ai' => 'Guru in Kark (25 Jan–25 Jun; exalted, retrograde until 13 Apr)'],
        'guru_simha' => ['planets' => [['guru', 4]], 'tone_by' => 'guru', 'badges' => [], 'from' => '2027-06-26',
            'date' => ['hindi' => '26 जून – 25 नवंबर', 'english' => '26 June – 25 November', 'gujarati' => '26 જૂન – 25 નવેમ્બર'],
            'ai' => 'Guru in Simha (26 Jun–25 Nov, also 1–24 Jan; combust 16 Aug–15 Sep)'],
        'rahu_ketu' => ['planets' => [['rahu', 9], ['ketu', 3]], 'tone_by' => 'rahu', 'badges' => [], 'from' => '2027-01-01',
            'date' => ['hindi' => 'पूरा साल', 'english' => 'Whole year', 'gujarati' => 'આખું વર્ષ'],
            'ai' => 'Rahu in Makar and Ketu in Kark (whole year)'],
        'mangal_kark' => ['planets' => [['mangal', 3]], 'tone_by' => 'mangal_neech', 'badges' => ['neech'], 'from' => '2027-03-10',
            'date' => ['hindi' => '10 मार्च – 26 अप्रैल', 'english' => '10 March – 26 April', 'gujarati' => '10 માર્ચ – 26 એપ્રિલ'],
            'ai' => 'Mangal debilitated in Kark (10 Mar–26 Apr, retrograde until 1 Apr) — weak Mars: anger, haste, minor injuries; stay calm and careful'],
        'shukra_meen' => ['planets' => [['shukra', 11]], 'tone_by' => 'shukra', 'badges' => ['uchcha'], 'from' => '2027-04-15',
            'date' => ['hindi' => '15 अप्रैल – 10 मई', 'english' => '15 April – 10 May', 'gujarati' => '15 એપ્રિલ – 10 મે'],
            'ai' => 'Shukra exalted in Meen (15 Apr–10 May)'],
        'budh_vakri' => ['planets' => [['budh', 2]], 'tone_by' => 'mixed', 'badges' => ['vakri'], 'from' => '2027-06-10',
            'date' => ['hindi' => '10 जून – 4 जुलाई', 'english' => '10 June – 4 July', 'gujarati' => '10 જૂન – 4 જુલાઈ'],
            'ai' => 'Budh retrograde in Mithun (10 Jun–4 Jul) — re-check papers, emails, contracts and words; delays in communication'],
        'shukra_asta' => ['planets' => [['shukra', 3], ['surya', 3]], 'tone_by' => 'mixed', 'badges' => ['asta'], 'from' => '2027-07-06',
            'date' => ['hindi' => '6 जुलाई – 17 सितंबर · अस्त', 'english' => '6 July – 17 September · Combust', 'gujarati' => '6 જુલાઈ – 17 સપ્ટેમ્બર · અસ્ત'],
            'ai' => 'Shukra combust (asta) 6 Jul–17 Sep, close to the Sun (mostly in Kark) — love, comfort and luxury matters slow down; avoid starting marriage or big purchases in this window'],
        'grahan' => ['kind' => 'eclipse', 'planets' => [['surya', 3], ['ketu', 3], ['rahu', 9]], 'tone_by' => 'mixed', 'badges' => [], 'from' => '2027-08-02',
            'date' => ['hindi' => '2 अगस्त 2027', 'english' => '2 August 2027', 'gujarati' => '2 ઑગસ્ટ 2027'],
            'ai' => 'Total solar eclipse on 2 Aug 2027, Sun in Kark next to Ketu, partially visible in India — avoid travel and new starts around that day; prayer and charity help'],
        'surya_simha' => ['planets' => [['surya', 4]], 'tone_by' => 'surya', 'badges' => ['swarashi'], 'from' => '2027-08-17',
            'date' => ['hindi' => '17 अगस्त – 16 सितंबर', 'english' => '17 August – 16 September', 'gujarati' => '17 ઑગસ્ટ – 16 સપ્ટેમ્બર'],
            'ai' => 'Surya in own sign Simha (17 Aug–16 Sep) — confidence, recognition, father and government matters'],
        'budh_kanya' => ['planets' => [['budh', 5]], 'tone_by' => 'budh', 'badges' => ['uchcha'], 'from' => '2027-08-31',
            'date' => ['hindi' => '31 अगस्त – 21 सितंबर', 'english' => '31 August – 21 September', 'gujarati' => '31 ઑગસ્ટ – 21 સપ્ટેમ્બર'],
            'ai' => 'Budh exalted in Kanya (31 Aug–21 Sep) — sharp mind, business, writing and communication'],
        'mangal_vrishchik' => ['planets' => [['mangal', 7]], 'tone_by' => 'mangal', 'badges' => ['swarashi'], 'from' => '2027-10-08',
            'date' => ['hindi' => '8 अक्टूबर – 18 नवंबर', 'english' => '8 October – 18 November', 'gujarati' => '8 ઑક્ટોબર – 18 નવેમ્બર'],
            'ai' => 'Mangal in own sign Vrishchik (8 Oct–18 Nov; strong)'],
    ];

    /** Timeline scene ke liye har event ki asli tarikh (ISO). */
    private const EVENT_RANGE = [
        'guru_kark' => ['2027-01-25', '2027-06-25'], 'guru_simha' => ['2027-06-26', '2027-11-25'],
        'shukra_meen' => ['2027-04-15', '2027-05-10'], 'mangal_kark' => ['2027-03-10', '2027-04-26'],
        'mangal_vrishchik' => ['2027-10-08', '2027-11-18'], 'budh_kanya' => ['2027-08-31', '2027-09-21'],
        'surya_simha' => ['2027-08-17', '2027-09-16'],
    ];

    /** 1 Jan 2027 ko grahon ki rashi (opening scene me poori kundli ke liye). */
    public const JAN1 = ['surya' => 8, 'mangal' => 4, 'budh' => 8, 'guru' => 4, 'shukra' => 6, 'shani' => 11, 'rahu' => 9, 'ketu' => 3];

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

    /** Ek video me zyada se zyada itne scene (intro/outro ke alawa) — ~70-80 sec. */
    private const MAX_SCENES = 9;

    /** Kshetra → ghar (timeline scene: "paisa ki sabse sunehri khidki" kab). */
    private const AREA_HOUSES = ['money' => [2, 11], 'career' => [10, 6], 'love' => [5, 7]];

    /**
     * Ek rashi ke video scenes — har rashi ke liye alag chunav aur kram:
     *  - hamesha: Guru (dono), Rahu-Ketu, aur Shani (aakhir me — "sabse zaroori sandesh")
     *  - rashi swami ke khaas gochar (Shukra / Mangal / Budh / Surya / grahan)
     *  - baaki tabhi jab us rashi ke khaas ghar me pade (Shukra uchcha, Mangal swarashi, grahan, Budh uchcha)
     *  - shuru me ek timeline (sabse achhi khidki), Mangal kamzor ho to sehat ki chetavani timeline
     * Effects: Guru ki drishti ka teer, paisa-ghar me sikke, Rahu ka teer + aksh-rekha, Sade Sati ke charan.
     * AI har scene me sirf `result` + `line` (timeline me `tags` bhi) bharta hai.
     */
    public static function scenes(int $rashi, string $lang): array
    {
        $lang = self::lang($lang);
        $h = fn (int $sign) => self::house($rashi, $sign);
        $lord = self::LORDS[$rashi];
        $ev = fn (string $key) => self::eventScene($key, $rashi, $lang);
        $toneRank = fn (array $s) => ['good' => 3, 'mixed' => 2, 'hard' => 1][$s['tone']] ?? 2;

        // Guru: dono ka asar alag ho ya Guru rashi swami ho → dono; warna sirf jiska asar zyada (drishti wala)
        // — har rashi ko wahi 2 Guru scene na dikhen (Facebook "same video" na samjhe)
        $g1 = $ev('guru_kark');
        $g2 = $ev('guru_simha');
        if ($lord === 'guru' || $g1['tone'] !== $g2['tone']) {
            $guru = [$g1, $g2];
        } else {
            $score = fn (array $s) => $toneRank($s) * 2 + (isset(((array) $s['effects'])['drishti']) ? 1 : 0);
            $guru = [$score($g1) === $score($g2) ? ($rashi % 2 ? $g1 : $g2) : ($score($g1) > $score($g2) ? $g1 : $g2)];
        }

        // Shani: Sade Sati / Dhaiya ho ya Shani rashi swami ho → dono; warna sirf ek (jo zyada chetavani de, barabar ho to naya — Mesh)
        $s1 = $ev('shani_meen');
        $s2 = $ev('shani_mesh');
        $phase = fn (array $s) => isset(((array) $s['effects'])['sadesati']);
        if ($lord === 'shani' || $phase($s1) || $phase($s2)) {
            $shani = [$s1, $s2];
        } else {
            $shani = [$toneRank($s1) < $toneRank($s2) ? $s1 : $s2];
        }

        $lordKeys = [
            'shukra' => ['shukra_meen', 'shukra_asta'], 'mangal' => ['mangal_kark', 'mangal_vrishchik'],
            'budh' => ['budh_vakri', 'budh_kanya'], 'surya' => ['surya_simha'], 'chandra' => ['grahan'],
        ][$lord] ?? [];

        // Video ~70-80 sec rahe: kul scene max 9. Guru, Shani, Rahu-Ketu, rashi-swami wale pehle; extra sirf bachi jagah me.
        [$best, $caution] = self::timelines($rashi, $lang);
        $room = self::MAX_SCENES - count($guru) - count($shani) - 1 - ($best ? 1 : 0) - ($caution ? 1 : 0) - count($lordKeys);

        // Baaki khaas gochar — sirf jab is rashi ke kaam ke ghar me hon. Kram har rashi ke liye ghooma hua
        // (jagah kam ho to har rashi alag extra chune).
        $extras = [
            'shukra_meen'      => in_array($h(11), [1, 2, 5, 7, 11], true),
            'grahan'           => in_array($h(3), [1, 4, 7, 8, 10, 12], true),
            'mangal_vrishchik' => in_array($h(7), [3, 6, 10, 11], true),
            'budh_kanya'       => in_array($h(5), [10, 11], true),
            'surya_simha'      => in_array($h(4), [1, 3, 6, 10, 11], true),
            'mangal_kark'      => in_array($h(3), [1, 4, 7, 8], true),
            'budh_vakri'       => in_array($h(2), [1, 3, 7, 10], true),
            'shukra_asta'      => in_array($h(3), [1, 5, 7], true),
        ];
        $keys = array_keys($extras);
        $keys = array_merge(array_slice($keys, $rashi % count($keys)), array_slice($keys, 0, $rashi % count($keys)));
        $extra = [];
        foreach ($keys as $key) {
            if ($extras[$key] && ! in_array($key, $lordKeys, true) && count($extra) < $room) {
                $extra[] = $key;
            }
        }
        $byDate = fn (array $list) => collect($list)->sortBy(fn ($s) => self::EVENTS[$s['id']]['from'] ?? '')->values()->all();
        $lordScenes = $byDate(array_map($ev, $lordKeys));
        $middle = $byDate(array_merge($guru, array_map($ev, $extra)));
        $rahu = [$ev('rahu_ketu')];
        $best = $best ? [$best] : [];
        $caution = $caution ? [$caution] : [];

        // Kahani ka kram har rashi me alag (4 dhaanche) — sab video ek hi line me na chalein
        $order = match ($rashi % 4) {
            0 => [$best, $lordScenes, $middle, $rahu, $caution, $shani],          // achhi khabar pehle, Shani aakhir me
            1 => [$shani, $lordScenes, $middle, $rahu, $caution, $best],          // sabse badi chetavani pehle, sukhad ant
            2 => [$lordScenes, $best, $middle, $shani, $caution, $rahu],          // rashi swami pehle
            default => [$best, $rahu, $middle, $lordScenes, $caution, $shani],    // khidki, phir Rahu-Ketu
        };

        return array_values(array_merge(...$order));
    }

    /** Ek gochar-scene: bhaav, shubh/ashubh, badge, kshetra, effects + AI ke liye saaf tathya. */
    private static function eventScene(string $key, int $rashi, string $lang): array
    {
        $s = self::EVENTS[$key];
        $planets = [];
        $badges = $s['badges'];
        foreach ($s['planets'] as [$planet, $sign]) {
            $planets[] = ['planet' => $planet, 'sign' => $sign, 'house' => self::house($rashi, $sign)];
            if (self::LORDS[$rashi] === $planet) {
                $badges[] = 'lord';
            }
        }
        $house = $planets[0]['house'];
        $main = $planets[0]['planet'];

        $tone = match ($s['tone_by']) {
            'mixed'        => 'mixed',
            'mangal_neech' => in_array($house, [1, 4, 7, 8, 12], true) ? 'hard' : 'mixed',
            'budh'         => in_array($house, [2, 4, 6, 8, 10, 11], true) ? 'good' : 'mixed',
            'surya'        => in_array($house, [3, 6, 10, 11], true) ? 'good' : 'mixed',
            'shukra', 'mangal' => in_array($house, self::GOOD_HOUSES[$s['tone_by']], true) ? 'good' : 'mixed',
            default        => self::toneOf(self::POINTS[$s['tone_by']][$house]),
        };
        $area = $main === 'shukra' ? 'love' : self::HOUSE_AREA[$house];
        $pill = self::HOUSE_MEANING[$lang][$house];
        $effects = [];
        $ai = $s['ai'] . ' = house ' . implode(' and ', array_column($planets, 'house')) . ' from this moon sign';

        if ($main === 'guru') {
            // Guru ki 5/7/9 drishti — sabse kaam ka ghar (shaadi, laabh, dhan, santaan, bhagya…)
            $aspects = array_map(fn ($n) => (($house + $n - 2) % 12) + 1, [5, 7, 9]);
            foreach ([7, 11, 2, 5, 9, 1, 10] as $want) {
                if (in_array($want, $aspects, true)) {
                    $effects['drishti'] = $want;
                    $ai .= "; Guru also aspects (drishti) house {$want} (" . self::HOUSE_AREA[$want] . ')';
                    break;
                }
            }
        }
        if ($area === 'money' && $tone === 'good') {
            $effects['coins'] = true;
        }
        if ($key === 'rahu_ketu' || $key === 'grahan') {
            $effects['axis'] = true;
            if ($key === 'rahu_ketu' && in_array($house, [3, 9, 12], true)) {
                $effects['arrow'] = true; // yatra / videsh
                $ai .= '; Rahu here means long journeys / abroad';
            }
        }
        if ($main === 'shani' && ($phase = self::shaniPhase($house))) {
            $effects['sadesati'] = $phase;
            $pill = self::PHASE_LABEL[$lang][$phase];
            $ai .= '; Shani status here: ' . str_replace('_', ' ', $phase);
        }

        return [
            'id'      => $key,
            'kind'    => $s['kind'] ?? 'transit',
            'area'    => $area,
            'planets' => $planets,
            'badges'  => array_values(array_unique($badges)),
            'tone'    => $tone,
            'date'    => $s['date'][$lang],
            'pill'    => $pill,
            'houses'  => array_values(array_unique(array_column($planets, 'house'))),
            'effects' => $effects ?: (object) [],
            'ai'      => $ai . "; tone {$tone}; life area to focus on: {$area}" . (in_array('lord', $badges, true) ? '; this planet is the rashi lord' : ''),
        ];
    }

    /**
     * Timeline scenes: [sabse achhi khidki (paisa/career/prem), sehat-chetavani ya null].
     * Score: Guru us kshetra ke ghar me (+3) ya drishti (+2), Shukra uchcha (+2), Mangal/Budh/Surya mazboot (+1).
     */
    private static function timelines(int $rashi, string $lang): array
    {
        $h = fn (int $sign) => self::house($rashi, $sign);
        $best = null;
        foreach (self::AREA_HOUSES as $area => $houses) {
            foreach (self::EVENT_RANGE as $key => $range) {
                $evHouse = $h(self::EVENTS[$key]['planets'][0][1]);
                $planet = self::EVENTS[$key]['planets'][0][0];
                $pts = 0;
                if ($planet === 'guru') {
                    $aspects = array_map(fn ($n) => (($evHouse + $n - 2) % 12) + 1, [5, 7, 9]);
                    $pts = in_array($evHouse, $houses, true) ? 3 : (array_intersect($aspects, $houses) ? 2 : 0);
                } elseif ($key === 'shukra_meen' && in_array($evHouse, $houses, true)) {
                    $pts = $area === 'love' ? 3 : 2;
                } elseif (in_array($key, ['mangal_vrishchik', 'budh_kanya', 'surya_simha'], true)
                    && $area !== 'love' && in_array($evHouse, $houses, true)) {
                    $pts = 1;
                }
                if ($pts > ($best['pts'] ?? 1)) {
                    $best = compact('area', 'key', 'pts', 'planet', 'evHouse');
                }
            }
        }

        $scene = function (string $area, string $key, string $tone, string $why) use ($lang) {
            [$from, $to] = self::EVENT_RANGE[$key];
            $planet = self::EVENTS[$key]['planets'][0][0];

            return [
                'id' => 'timeline_' . $area, 'kind' => 'timeline', 'area' => $area, 'tone' => $tone,
                'planets' => [['planet' => $planet, 'sign' => self::EVENTS[$key]['planets'][0][1], 'house' => 0]],
                'badges' => [], 'houses' => [], 'effects' => (object) [],
                'range' => [$from, $to], 'months' => self::MONTHS[$lang],
                'date' => self::fullDate($from, $lang) . ' – ' . self::fullDate($to, $lang),
                'pill' => '', 'event' => $key,
                'ai' => "TIMELINE scene for life area {$area}: {$why} ({$from} to {$to}); tone {$tone}. Also give `tags`: 2 short words for this window",
            ];
        };

        $bestScene = $best
            ? $scene($best['area'], $best['key'], 'good', 'the best window of the year because of ' . self::EVENTS[$best['key']]['ai'] . " (house {$best['evHouse']} from moon sign)")
            : null;

        // Mangal neech (10 Mar–26 Apr): rashi swami ho ya sehat ke ghar me ho to chetavani
        $mHouse = $h(self::EVENTS['mangal_kark']['planets'][0][1]);
        $caution = (self::LORDS[$rashi] === 'mangal' || in_array($mHouse, [1, 6, 8], true))
            ? $scene('health', 'mangal_kark', 'hard', 'caution window: debilitated Mars' . (self::LORDS[$rashi] === 'mangal' ? ' (the rashi lord is weak)' : " in house {$mHouse}"))
            : null;

        return [$bestScene, $caution];
    }

    /** "13 अप्रैल" — poore mahine ke naam ke saath. */
    private static function fullDate(string $ymd, string $lang): string
    {
        $c = Carbon::parse($ymd);

        return $c->day . ' ' . self::MONTH_FULL[$lang][$c->month - 1];
    }

    private const MONTH_FULL = [
        'english'  => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'gujarati' => ['જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઑગસ્ટ', 'સપ્ટેમ્બર', 'ઑક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'],
        'hindi'    => ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
    ];

    /** Sade Sati / Dhaiya scene ki pill. */
    private const PHASE_LABEL = [
        'hindi'    => ['sade_sati_1' => 'साढ़ेसाती · पहला चरण', 'sade_sati_2' => 'साढ़ेसाती · दूसरा चरण', 'sade_sati_3' => 'साढ़ेसाती · अंतिम चरण', 'dhaiya' => 'शनि की ढैय्या'],
        'english'  => ['sade_sati_1' => 'Sade Sati · Phase 1', 'sade_sati_2' => 'Sade Sati · Phase 2', 'sade_sati_3' => 'Sade Sati · Last phase', 'dhaiya' => 'Shani Dhaiya'],
        'gujarati' => ['sade_sati_1' => 'સાડાસાતી · પહેલો તબક્કો', 'sade_sati_2' => 'સાડાસાતી · બીજો તબક્કો', 'sade_sati_3' => 'સાડાસાતી · છેલ્લો તબક્કો', 'dhaiya' => 'શનિની નાની પનોતી'],
    ];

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

    /** 12 mahino ka score (35..96) + top 3 shubh + top 2 savdhan mahine (ganit se). */
    public static function monthBreakdown(int $rashi, string $lang): array
    {
        $lang = self::lang($lang);
        $raw = [];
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
            $raw[$m] = $score;
        }
        $sorted = array_keys($raw);
        usort($sorted, fn ($a, $b) => [$raw[$b], $a] <=> [$raw[$a], $b]);
        $best = array_slice($sorted, 0, 3);
        sort($best);
        $alert = array_slice(array_reverse($sorted), 0, 2);
        sort($alert);

        $short = self::MONTHS[$lang];
        $full = self::MONTH_FULL[$lang];
        $minS = min($raw);
        $span = max(0.5, max($raw) - $minS);
        $cells = [];
        foreach (range(1, 12) as $m) {
            $cells[] = [
                'm'     => $m,
                'short' => $short[$m - 1],
                'name'  => $full[$m - 1],
                'pct'   => (int) round(42 + (($raw[$m] - $minS) / $span) * 54),
                'kind'  => in_array($m, $best, true) ? 'best' : (in_array($m, $alert, true) ? 'alert' : 'mid'),
            ];
        }

        return [
            'cells'       => $cells,
            'best_nums'   => $best,
            'alert_nums'  => $alert,
            'best_names'  => implode(', ', array_map(fn ($m) => $full[$m - 1], $best)),
            'alert_names' => implode(', ', array_map(fn ($m) => $full[$m - 1], $alert)),
            'best_en'     => implode(', ', array_map(fn ($m) => self::MONTH_FULL['english'][$m - 1], $best)),
            'alert_en'    => implode(', ', array_map(fn ($m) => self::MONTH_FULL['english'][$m - 1], $alert)),
        ];
    }

    /**
     * 🎬 Ek rashi ke video ka poora ganit wala data (kundli | months | warning | lucky).
     */
    public static function videoPlan(int $rashi, string $lang, array $ranking, string $series = 'kundli'): array
    {
        $lang = self::lang($lang);
        $series = in_array($series, self::SERIES, true) ? $series : 'kundli';

        $phases = [];
        foreach (self::PERIODS['shani'] as [$sign, $from, $to]) {
            if ($p = self::shaniPhase(self::house($rashi, $sign))) {
                $phases[] = [$p, $from, $to];
            }
        }

        $lord = self::LORDS[$rashi];
        $kitRaw = self::KIT_BY_LORD[$lord] ?? self::KIT_BY_LORD['guru'];
        $kit = [
            'lord'      => $lord,
            'mukhi'     => $kitRaw['mukhi'],
            'color_hex' => $kitRaw['color_hex'],
            'devta'     => $kitRaw['devta'],
            'mantra'    => $kitRaw['mantra'][$lang],
            'color'     => $kitRaw['color'][$lang],
            'day'       => $kitRaw['day'][$lang],
            'num'       => $kitRaw['num'],
        ];
        $mb = self::monthBreakdown($rashi, $lang);

        $scenes = match ($series) {
            'months' => [
                [
                    'id' => 'calendar_grid', 'kind' => 'calendar_grid', 'area' => 'career', 'tone' => 'mixed',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => (string) self::YEAR, 'pill' => '', 'tags' => [],
                    'ai' => "Overview of the whole 12-month score map for {$mb['best_en']} (best) vs {$mb['alert_en']} (careful)",
                ],
                [
                    'id' => 'best_months', 'kind' => 'best_months', 'area' => 'money', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $mb['best_names'], 'pill' => '', 'tags' => [],
                    'ai' => "Why the 3 golden months ({$mb['best_en']}) bring strong financial, career or personal opportunities",
                ],
                [
                    'id' => 'alert_months', 'kind' => 'alert_months', 'area' => 'health', 'tone' => 'hard',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $mb['alert_names'], 'pill' => '', 'tags' => [],
                    'ai' => "Why the 2 careful months ({$mb['alert_en']}) need patience in spending, travel or health",
                ],
                [
                    'id' => 'year_tip', 'kind' => 'year_tip', 'area' => 'relations', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $kit['day'], 'pill' => '', 'tags' => [],
                    'ai' => "One actionable golden rule for making " . self::YEAR . " successful using these best months",
                ],
            ],
            'warning' => [
                [
                    'id' => 'alert_focus', 'kind' => 'alert_focus', 'area' => 'career', 'tone' => 'hard',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $mb['alert_names'], 'pill' => '', 'tags' => [],
                    'ai' => "Main test/caution in " . self::YEAR . " (Shani phase: " . ($phases ? self::phaseNote($phases, 'english') : "Rahu/Ketu in Makar-Kark") . ") during {$mb['alert_en']}",
                ],
                [
                    'id' => 'mistake_watch', 'kind' => 'mistake_watch', 'area' => 'money', 'tone' => 'hard',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $mb['alert_names'], 'pill' => '', 'tags' => [],
                    'ai' => "The biggest mistake to avoid (haste, unplanned loans, anger or loose words) during tough months",
                ],
                [
                    'id' => 'turning_point', 'kind' => 'turning_point', 'area' => 'money', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $mb['best_names'], 'pill' => '', 'tags' => [],
                    'ai' => "Relief and turning point arriving in {$mb['best_en']} as Jupiter and supportive transits help",
                ],
                [
                    'id' => 'deity_upay', 'kind' => 'deity_upay', 'area' => 'relations', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $kit['day'], 'pill' => '', 'tags' => [],
                    'ai' => "Simple free Vedic remedy/prayer on {$kit['day']} to stay protected and calm all year",
                ],
            ],
            'lucky' => [
                [
                    'id' => 'lucky_rudraksha', 'kind' => 'lucky_rudraksha', 'area' => 'health', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $kit['mukhi'] . ['hindi' => ' मुखी', 'gujarati' => ' મુખી', 'english' => ' Mukhi'][$lang], 'pill' => '', 'tags' => [],
                    'ai' => "Why the {$kit['mukhi']} Mukhi Rudraksha (or 5 Mukhi) aligns with this sign's ruling planet {$lord} for " . self::YEAR,
                ],
                [
                    'id' => 'lucky_mantra', 'kind' => 'lucky_mantra', 'area' => 'relations', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $kit['day'], 'pill' => '', 'tags' => [],
                    'ai' => "Chanting the sign's Vedic mantra ({$kit['mantra']}) calmly in the morning for clarity and peace",
                ],
                [
                    'id' => 'lucky_day_color', 'kind' => 'lucky_day_color', 'area' => 'money', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $kit['day'] . ' · #' . $kit['num'], 'pill' => '', 'tags' => [],
                    'ai' => "How wearing auspicious color ({$kit['color']}) and prioritizing important work on {$kit['day']} with lucky number {$kit['num']} helps",
                ],
                [
                    'id' => 'lucky_blessing', 'kind' => 'lucky_blessing', 'area' => 'career', 'tone' => 'good',
                    'planets' => [], 'badges' => [], 'houses' => [], 'effects' => (object) [],
                    'date' => $mb['best_names'], 'pill' => '', 'tags' => [],
                    'ai' => "Divine blessing and positive mindset for the golden months ({$mb['best_en']}) in " . self::YEAR,
                ],
            ],
            default => self::scenes($rashi, $lang),
        };

        return [
            'series'         => $series,
            'rashi_key'      => self::RASHIS[$rashi],
            'rashi_idx'      => $rashi,
            'lang'           => $lang,
            'name'           => self::NAMES[$lang][$rashi],
            'name_en'        => self::NAMES['english'][$rashi],
            'name_hi'        => self::NAMES['hindi'][$rashi],
            'rank'           => $ranking[$rashi],
            'shani_note'     => self::phaseNote($phases, $lang),
            'shani_note_en'  => self::phaseNote($phases, 'english'),
            'best_months'    => $mb['best_names'],
            'best_months_en' => $mb['best_en'],
            'alert_months'   => $mb['alert_names'],
            'months_grid'    => $mb['cells'],
            'kit'            => $kit,
            'scenes'         => $scenes,
            'intro_style'    => $rashi % 2 === 0 ? 'planets' : 'areas',
            'jan1'           => array_map(fn ($sign) => self::house($rashi, $sign), self::JAN1),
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

