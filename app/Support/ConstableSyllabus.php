<?php

namespace App\Support;

/**
 * 👮 Gujarat Constable Special 2026 — Quiz studio ka syllabus.
 *
 * Gujarat Police Lokrakshak (constable) ki likhit pariksha: 200 MCQ / 200 marks, Gujarati me.
 *   Part A (80): Reasoning & Data Interpretation 30 · Quantitative Aptitude 30 · Gujarati Comprehension 20
 *   Part B (120): Constitution of India 30 · Current Affairs, Science & Tech, GK 40 · History, Cultural Heritage, Geography 50
 * (kanoon — IPC/CrPC/Evidence — is pattern me nahi.)
 *
 * `weight` = "Mix" me is vishay ka hissa (marks ke anupaat me). Current Affairs yahan NAHI —
 * AI ki jaankari purani/galat ho sakti hai; wo sawaal "Apna sawaal" se haath se daalein.
 * `topics` AI prompt me jaata hai (English — model isi me sabse saaf samajhta hai).
 * `think` = option aane ke baad jawab se pehle kitne second ka thehrav — dekhne wale ko sochne ka samay mile
 * (video me koi countdown / ghadi nahi; ganit aur tark me thoda zyada). Studio se badal bhi sakte hain.
 */
class ConstableSyllabus
{
    public const SERIES = 'Gujarat Constable Special 2026';

    /** Video ke upar dikhne wali patti. */
    public const SERIES_GU = 'ગુજરાત કોન્સ્ટેબલ સ્પેશિયલ ૨૦૨૬';

    /** stories.category — is series ki collection isi se pehchani jaati hai. */
    public const CATEGORY = 'Gujarat Constable 2026';

    public const LANGUAGE = 'gujarati';

    /**
     * Har post ke hashtag — sirf Gujarat Police Constable Bharti 2026 se jude (vishay ke aam tag nahi).
     * 5 hi: Instagram ab 3-5 relevant tags ki salah deta hai aur dheere-dheere 5 ki seema laga raha hai.
     */
    public const TAGS = ['#gujaratpolicebharti2026', '#gujaratpoliceconstable', '#policeconstable2026', '#lokrakshak', '#gujaratpolice'];

    public const SUBJECTS = [
        'history' => [
            'label' => 'ઇતિહાસ', 'en' => 'History of Gujarat and India', 'emoji' => '🏛️', 'weight' => 20, 'think' => 4,
            'topics' => 'Indus Valley sites of Gujarat (Lothal, Dholavira, Rangpur), Maurya / Gupta / Maitraka / Chavda / Solanki / Vaghela dynasties, Gujarat Sultanate, Mughal and Maratha period, British rule and 1857 in Gujarat, freedom movement in Gujarat (Gandhiji, Sardar Patel, Kheda, Bardoli, Dandi March), Mahagujarat movement and formation of Gujarat state in 1960, major milestones of Indian history',
        ],
        'culture' => [
            'label' => 'સાંસ્કૃતિક વારસો', 'en' => 'Cultural heritage of Gujarat', 'emoji' => '🪔', 'weight' => 12, 'think' => 4,
            'topics' => 'fairs and festivals of Gujarat (Tarnetar, Bhavnath, Vautha, Navratri, Uttarayan), folk dances and music (Garba, Raas, Bhavai, Dayro), handicrafts (Patola, Bandhani, Rogan, Kutch embroidery), temples / stepwells / monuments and UNESCO sites (Rani ki Vav, Champaner, Ahmedabad, Dholavira), Gujarati literature and authors (Narsinh Mehta, Narmad, Govardhanram, Meghani, Umashankar Joshi), saints and reformers, tribal life, museums',
        ],
        'geography' => [
            'label' => 'ભૂગોળ', 'en' => 'Geography of Gujarat and India', 'emoji' => '🗺️', 'weight' => 18, 'think' => 4,
            'topics' => 'districts and their headquarters, rivers and dams (Narmada, Tapi, Sabarmati, Mahi, Sardar Sarovar), mountains and hills (Girnar, Saputara, Aravalli), Rann of Kutch, coastline and ports (Kandla, Mundra, Pipavav), soils and crops, minerals and industries, national parks and sanctuaries (Gir, Velavadar, Marine National Park), climate, borders and neighbours, key physical geography of India',
        ],
        'constitution' => [
            'label' => 'ભારતનું બંધારણ', 'en' => 'Constitution of India', 'emoji' => '⚖️', 'weight' => 30, 'think' => 4,
            'topics' => 'making of the Constitution and its sources, Preamble, salient features, Fundamental Rights, Directive Principles, Fundamental Duties, President / Vice-President / Prime Minister, Parliament and state legislature, Governor and Chief Minister, Supreme Court and High Courts, federal structure and centre-state relations, emergency provisions, amendment procedure and landmark amendments (42nd, 44th, 73rd, 74th), constitutional bodies (Election Commission, CAG, UPSC, Finance Commission), Panchayati Raj, important articles and schedules',
        ],
        'science' => [
            'label' => 'વિજ્ઞાન અને ટેકનોલોજી', 'en' => 'General Science, Technology and Environment', 'emoji' => '🔬', 'weight' => 15, 'think' => 4,
            'topics' => 'everyday physics (motion, force, light, sound, electricity, heat), chemistry (acids, bases, salts, metals, common compounds), biology (human body, vitamins and deficiency diseases, micro-organisms, plants), units and measuring instruments, inventions and scientists, space (ISRO missions that are settled history, solar system), computer basics, environment (pollution, biodiversity, renewable energy)',
        ],
        'gk' => [
            'label' => 'સામાન્ય જ્ઞાન', 'en' => 'Static General Knowledge', 'emoji' => '🧠', 'weight' => 15, 'think' => 4,
            'topics' => 'firsts in Gujarat and India, national symbols, important days, books and authors, sports basics (terms, trophies, number of players), classical dances and states, headquarters of organisations, nicknames of cities, awards (what they are given for, not the latest winners), basic economics terms (GDP, inflation, RBI, budget), police ranks and insignia basics',
        ],
        'reasoning' => [
            'label' => 'રીઝનિંગ', 'en' => 'Reasoning', 'emoji' => '🧩', 'weight' => 30, 'think' => 6,
            'topics' => 'number series, letter series, coding-decoding, analogy, odd one out, blood relations, direction and distance, ranking and order, calendar and clock, simple syllogism — text only, no figures or diagrams, each solvable mentally in under 15 seconds',
            'calc' => true,
        ],
        'maths' => [
            'label' => 'ગણિત', 'en' => 'Quantitative Aptitude (Maths)', 'emoji' => '➗', 'weight' => 30, 'think' => 6,
            'topics' => 'percentage, profit and loss, ratio and proportion, average, simple and compound interest, time-speed-distance, time and work, LCM and HCF, number system, simplification, ages, area and perimeter — small friendly numbers, each solvable in two short steps',
            'calc' => true,
        ],
        'gujarati' => [
            'label' => 'ગુજરાતી ભાષા', 'en' => 'Gujarati language (vocabulary and grammar for comprehension)', 'emoji' => '📖', 'weight' => 20, 'think' => 4,
            'topics' => 'synonyms (સમાનાર્થી), antonyms (વિરુદ્ધાર્થી), meaning of idioms (રૂઢિપ્રયોગ) and proverbs (કહેવત), one word for a phrase (શબ્દસમૂહ માટે એક શબ્દ), correct spelling (જોડણી), basic sandhi / samas / alankar, identify the grammatical form',
        ],
    ];

    /** Vishay ka data (key ke saath) ya null. */
    public static function get(?string $key): ?array
    {
        return isset(self::SUBJECTS[$key]) ? ['key' => $key] + self::SUBJECTS[$key] : null;
    }

    /** AskedQuestion.topic — vishay ke hisaab se "pehle poochhe gaye" sawaal alag rahein. */
    public static function topicKey(string $key): string
    {
        return 'constable: ' . $key;
    }

    /** Post ke hashtag (ek line). */
    public static function hashtags(): string
    {
        return implode(' ', self::TAGS);
    }

    /**
     * "Mix": $count videos ko vishayon me marks ke anupaat me baanto (largest remainder).
     *
     * @return array<string, int>  vishay key => kitne sawaal (0 wale nahi)
     */
    public static function mix(int $count): array
    {
        $count = max(1, $count);
        $total = array_sum(array_column(self::SUBJECTS, 'weight'));
        $exact = array_map(fn ($s) => $count * $s['weight'] / $total, self::SUBJECTS);
        $out   = array_map('intval', array_map('floor', $exact));
        $left  = $count - array_sum($out);

        // Bache hue sawaal un vishayon ko jinka dashamlav hissa sabse bada hai
        $frac = array_map(fn ($e) => $e - floor($e), $exact);
        arsort($frac);
        foreach (array_keys($frac) as $key) {
            if ($left-- <= 0) {
                break;
            }
            $out[$key]++;
        }

        return array_filter($out);
    }
}
