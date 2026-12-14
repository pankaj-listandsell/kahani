<?php

namespace App\Support;

use App\Models\PartCard;
use Illuminate\Support\Carbon;

/**
 * 📅 Khaas Din Video — wo din jo jeevan par asar daalte hain: grah ka rashi badalna / vakri / margi, grahan,
 * sankranti, bade vrat-tyohar. Har din ki apni animated video (apna rang, chitra, background).
 *
 * Taarikhein resources/data/khaas_din.json se — Drik Panchang (New Delhi, IST) se jaanchi hui, grah ki badi
 * ghatnayein ek aur srot se milayi hui. AI taarikh nahi likhta, sirf bolne ki baat.
 *
 * Auto-post: din ki video us din se {@see LEAD_DAYS} din pehle se us din tak SABSE PEHLE jaati hai; usse pehle
 * ruki rehti hai, din nikal jaane ke baad kabhi nahi ({@see pickDue}). Taarikh card ki file ke naam me hai
 * (vp-din-YYYYMMDD-…), isliye database me alag column nahi chahiye.
 */
class KhaasDin
{
    public const TYPE = 'khaas_din';

    public const TOPIC = 'khaas_din: made';

    public const LANGUAGES = ['hindi' => 'हिंदी', 'gujarati' => 'ગુજરાતી'];

    /** Din se kitne din pehle post shuru ho sakti hai. */
    public const LEAD_DAYS = 3;

    public const FILE_PREFIX = 'din-';

    public const MONTHS = [
        'hindi'    => ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
        'gujarati' => ['જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઑગસ્ટ', 'સપ્ટેમ્બર', 'ઑક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'],
    ];

    public const WEEKDAYS = [
        'hindi'    => ['रविवार', 'सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार'],
        'gujarati' => ['રવિવાર', 'સોમવાર', 'મંગળવાર', 'બુધવાર', 'ગુરુવાર', 'શુક્રવાર', 'શનિવાર'],
    ];

    /**
     * Tyohar / vrat ka chitra aur theme — naam (English) ke shabd se. Pehla mel jeetta hai.
     * [shabd (regex), theme, chitra]
     */
    public const FESTIVAL_LOOK = [
        ['vivah panchami', 'devi', 'kalash'],
        ['gita jayanti|mokshada', 'krishna', 'pustak'],
        ['dattatreya', 'purnima', 'pustak'],
        ['makar sankranti|uttarayan', 'sankranti', 'kite'],
        ['vasant panchami', 'guru', 'pustak'],
        ['shivaratri|shivratri', 'shiv', 'shivling'],
        ['holika', 'mangal', 'holi'],
        ['holi', 'holi', 'holi'],
        ['chaitra navratri|gudi padwa', 'devi', 'kalash'],
        ['ram navami', 'ram', 'dhanush'],
        ['hanuman', 'hanuman', 'gada'],
        ['akshaya', 'lakshmi', 'kalash'],
        ['shani jayanti', 'shani', 'shani'],
        ['vat savitri|vat purnima', 'tulsi', 'vat'],
        ['guru purnima', 'purnima', 'pustak'],
        ['nag panch', 'naag', 'naag'],
        ['raksha bandhan', 'rakhi', 'rakhi'],
        ['janmashtami', 'krishna', 'matki'],
        ['ganesh', 'ganesh', 'ganesh'],
        ['pitru|mahalaya|shraddh', 'pitru', 'pitru'],
        ['sharad navratri|navratri', 'devi', 'kalash'],
        ['dussehra|vijayadashami', 'ram', 'dhanush'],
        ['sharad purnima', 'purnima', 'kheer'],
        ['karva', 'karva', 'karva'],
        ['dhanteras', 'lakshmi', 'lakshmi'],
        ['narak|kali chaudas', 'diwali', 'diya'],
        ['diwali|lakshmi puja', 'diwali', 'diya'],
        ['govardhan|annakut', 'tulsi', 'parvat'],
        ['new year|bestu', 'navvarsh', 'swastik'],
        ['bhai dooj|bhai beej', 'rakhi', 'diya'],
        ['dev uthani|prabodhini', 'tulsi', 'tulsi'],
        ['kartik purnima|dev deepawali', 'purnima', 'diya'],
        ['kharmas', 'surya', 'surya'],
        ['pradosh', 'shiv', 'shivling'],
        ['chaturthi|sakat', 'ganesh', 'ganesh'],
        ['amavasya', 'pitru', 'pitru'],
        ['purnima', 'purnima', 'kheer'],
        ['ekadashi', 'tulsi', 'tulsi'],
    ];

    /** Theme -> ReelDeities vector character key (full 2D animated character stage). */
    public const DEITY_BY_THEME = [
        'shiv'      => 'shiv',
        'chandra'   => 'shiv',
        'ganesh'    => 'ganesh',
        'krishna'   => 'krishna',
        'tulsi'     => 'vishnu',
        'guru'      => 'vishnu',
        'purnima'   => 'vishnu',
        'ram'       => 'ram',
        'hanuman'   => 'hanuman',
        'mangal'    => 'hanuman',
        'devi'      => 'durga',
        'lakshmi'   => 'lakshmi',
        'diwali'    => 'lakshmi',
        'surya'     => 'surya',
        'sankranti' => 'surya',
        'shani'     => 'shani',
        'naag'      => 'shiv',
        'karva'     => 'parvati',
        'tyohar'    => 'ganesh',
    ];

    /** Asar (jeevan ke kshetra) ke chitra — AI inme se chunta hai. */
    public const ASAR_ICONS = [
        'kaam' => 'kaam / naukri / vyapar', 'paisa' => 'paisa / kharch / bachat', 'rishta' => 'rishte / vivah / prem',
        'sehat' => 'sehat', 'ghar' => 'ghar / parivaar', 'man' => 'man / tanav / faisle', 'yatra' => 'yatra / naya rasta', 'padhai' => 'padhai / gyaan',
    ];

    /** Upay ke chitra. */
    public const UPAY_ICONS = [
        'diya' => 'diya jalana', 'jal' => 'jal chadhana (Surya / Shivling / peepal)', 'daan' => 'daan (til, anaaj, kapda)',
        'mantra' => 'mantra jaap', 'peepal' => 'peepal ki pooja', 'tulsi' => 'tulsi ki pooja', 'roti' => 'kaue / gaay / kutte ko roti',
    ];

    public const CTA = [
        'hindi'    => ['lines' => ['वीडियो *सेव* करें', 'परिवार को भेजें'], 'say' => 'इस वीडियो को सेव कर लीजिए ताकि ये दिन याद रहे, और परिवार को भेजिए।'],
        'gujarati' => ['lines' => ['વીડિયો *સેવ* કરો', 'પરિવારને મોકલો'], 'say' => 'આ વીડિયો સેવ કરી લો જેથી આ દિવસ યાદ રહે, અને પરિવારને મોકલો.'],
    ];

    public const HASHTAGS = '#jyotish #rashifal #astrology #panchang #hindufestival #vedicastrology';

    /** @var array<int, array>|null */
    private static ?array $events = null;

    /** Saare din (taarikh ke kram me). */
    public static function events(): array
    {
        if (self::$events === null) {
            $rows = json_decode((string) @file_get_contents(resource_path('data/khaas_din.json')), true) ?: [];
            usort($rows, fn ($a, $b) => strcmp($a['date'], $b['date']));
            self::$events = $rows;
        }

        return self::$events;
    }

    public static function find(string $id): ?array
    {
        foreach (self::events() as $e) {
            if ($e['id'] === $id) {
                return $e;
            }
        }

        return null;
    }

    /** Aaj ya aage ke din. */
    public static function upcoming(?Carbon $today = null): array
    {
        $d = ($today ?? now())->toDateString();

        return array_values(array_filter(self::events(), fn ($e) => $e['date'] >= $d));
    }

    /** Agle N din (default 30) me aane wale festivals, Ekadashi aur khaas din. */
    public static function upcomingWindow(int $days = 30, ?Carbon $today = null): array
    {
        $start = ($today ?? now())->copy()->startOfDay();
        $end = $start->copy()->addDays(max(1, $days))->toDateString();
        $d0 = $start->toDateString();

        return array_values(array_filter(self::events(), fn ($e) => $e['date'] >= $d0 && $e['date'] <= $end));
    }

    public static function title(string $language): string
    {
        return $language === 'gujarati' ? '📅 ખાસ દિવસ — ગુજરાતી' : '📅 खास दिन — हिंदी';
    }

    public static function doneKey(string $id, string $language): string
    {
        return "din:{$id}|{$language}";
    }

    /** Naam ka chhota roop: "होली (धुलेंडी)" → "होली". */
    public static function name(array $e, string $language): string
    {
        $n = $language === 'gujarati' ? ($e['name_gu'] ?? '') : ($e['name_hi'] ?? '');
        $n = trim(preg_replace('/\s*\(.*?\)\s*/u', ' ', $n));

        return $n !== '' ? $n : $e['name_en'];
    }

    public static function dateLabel(string $date, string $language): string
    {
        $c = Carbon::parse($date);

        return $c->day . ' ' . self::MONTHS[$language][$c->month - 1];
    }

    /** Theme + chitra: grah ki ghatna → us grah ka; grahan → grahan; tyohar → naam se. */
    public static function look(array $e): array
    {
        $kind = $e['kind'];
        if ($kind === 'grahan') {
            return ['grahan', ($e['grah'] ?? '') === 'chandra' ? 'ketu' : 'grahan'];
        }
        if (in_array($kind, ['gochar', 'vakri', 'margi'], true) && $e['grah']) {
            return [$e['grah'], in_array($e['grah'], ['shani', 'guru', 'mangal', 'shukra', 'budh', 'surya', 'chandra'], true) ? $e['grah'] : 'surya'];
        }
        $name = strtolower($e['name_en']);
        foreach (self::FESTIVAL_LOOK as [$re, $theme, $icon]) {
            if (preg_match('/' . $re . '/', $name)) {
                return [$theme, $icon];
            }
        }

        return $kind === 'sankranti' ? ['surya', 'surya'] : ['tyohar', 'diya'];
    }

    /** Engine ke liye taarikh / samay-rekha / chakra ki jaankari (bhasha me). */
    public static function display(array $e, string $language): array
    {
        $c = Carbon::parse($e['date']);
        [$theme, $icon] = self::look($e);
        $rashis = array_keys(RashiYog::RASHIS);
        $rName = fn ($k) => $k && isset(RashiYog::RASHIS[$k]) ? RashiYog::RASHIS[$k][$language === 'gujarati' ? 2 : 1] : null;
        $month = fn ($d) => self::MONTHS[$language][Carbon::parse($d)->month - 1];
        // Ek hi mahine me shuru-khatam (jaise Budh vakri 7–28 Oct) → poori taarikh, warna sirf mahina
        $span = fn ($a, $b) => substr($a, 0, 7) === substr($b, 0, 7)
            ? [self::dateLabel($a, $language), self::dateLabel($b, $language)] : [$month($a), $month($b)];

        $from = $to = null;
        $fromIdx = $toIdx = null;
        if (in_array($e['kind'], ['gochar', 'sankranti'], true) && $e['from_rashi'] && $e['to_rashi'] && $e['from_rashi'] !== $e['to_rashi']) {
            $from = $rName($e['from_rashi']);
            $to = $rName($e['to_rashi']);
            $fromIdx = array_search($e['from_rashi'], $rashis, true);
            $toIdx = array_search($e['to_rashi'], $rashis, true);
        } elseif ($e['kind'] === 'vakri' && $e['end']) {
            [$from, $to] = $span($e['date'], $e['end']);
        } elseif ($e['kind'] === 'margi') {
            // Isi grah ka vakri jo aaj khatam hua — kab se ulti chaal thi
            foreach (self::events() as $v) {
                if ($v['kind'] === 'vakri' && $v['grah'] === $e['grah'] && $v['end'] === $e['date']) {
                    [$from, $to] = $span($v['date'], $e['date']);
                }
            }
            if (! $from && $e['grah'] === 'shani' && $e['date'] === '2026-12-11') {
                [$from, $to] = [$month('2026-07-27'), $month($e['date'])]; // vakri 27 Jul 2026 (list se pehle ka)
            }
        }

        return [
            'event_id'      => $e['id'],
            'kind'          => $e['kind'],
            'grah'          => $e['grah'],
            'theme'         => $theme,
            'deity'         => self::DEITY_BY_THEME[$theme] ?? null,
            'icon'          => $icon,
            'date'          => $e['date'],
            'date_label'    => self::dateLabel($e['date'], $language),
            'day_num'       => (string) $c->day,
            'month_label'   => self::MONTHS[$language][$c->month - 1] . ' ' . $c->year,
            'weekday_label' => self::WEEKDAYS[$language][$c->dayOfWeek],
            'event_label'   => self::name($e, $language),
            'from_label'    => $from,
            'to_label'      => $to,
            'from_index'    => $fromIdx === false ? null : $fromIdx,
            'to_index'      => $toIdx === false ? null : $toIdx,
            'rashi_names'   => array_map(fn ($k) => $rName($k), $rashis),
        ];
    }

    /** Index page ke dropdown ke liye: [id => "11 Dec · Shani margi …"] (aage ke din). */
    public static function options(): array
    {
        $out = [];
        foreach (self::upcoming() as $e) {
            [$theme] = self::look($e);
            $out[$e['id']] = Carbon::parse($e['date'])->format('d M Y') . ' · ' . self::name($e, 'hindi') . ($e['confidence'] !== 'verified' ? ' ⚠' : '');
        }

        return $out;
    }

    // -------------------------------------------------------------------------------- auto-post

    public static function fileStem(string $date, string $hash): string
    {
        return PrebuiltReel::PREFIX . self::FILE_PREFIX . str_replace('-', '', $date) . "-{$hash}-";
    }

    /** Card ki file ke naam se din ki taarikh (Y-m-d), na mile to null. */
    public static function cardDate(PartCard $card): ?string
    {
        if (! preg_match('#' . preg_quote(PrebuiltReel::PREFIX . self::FILE_PREFIX, '#') . '(\d{4})(\d{2})(\d{2})-#', (string) $card->image_path, $m)) {
            return null;
        }

        return "{$m[1]}-{$m[2]}-{$m[3]}";
    }

    /**
     * Auto-post pool me se khaas din ke card alag karo.
     *  - din aa gaya (LEAD_DAYS pehle se din tak) → sabse paas wala din pehle lauta do (sabse pehle post)
     *  - abhi door hai ya nikal gaya → pool se bahar (random me kabhi nahi)
     *
     * @param  array<int, array{0: PartCard, 1: ?string}>  $pool
     * @return array{0: ?PartCard, 1: array} [aaj post hone wala card, baaki pool]
     */
    public static function pickDue(array $pool, ?Carbon $now = null): array
    {
        $today = ($now ?? now())->toDateString();
        $due = null;
        $dueDate = null;
        $rest = [];
        foreach ($pool as $row) {
            [$card, $type] = $row;
            if ($type !== self::TYPE) {
                $rest[] = $row;
                continue;
            }
            $date = self::cardDate($card);
            if (! $date || $date < $today) {
                continue; // din nikal gaya
            }
            if (Carbon::parse($date)->subDays(self::LEAD_DAYS)->toDateString() > $today) {
                continue; // abhi jaldi hai
            }
            if ($dueDate === null || $date < $dueDate) {
                [$due, $dueDate] = [$card, $date];
            }
        }

        return [$due, $rest];
    }
}
