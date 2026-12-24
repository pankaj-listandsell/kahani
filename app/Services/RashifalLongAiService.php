<?php

namespace App\Services;

use App\Models\Story;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * 🎬 Long Rashifal — ek rashi ka us din ka poora (6–7 min) rashifal, 16:9 YouTube video ki script.
 *
 * Script = sections; har section me "beats": {show: screen ki line, say: awaaz}. Har beat ~8–10 sec,
 * video me har beat par drishya badalta hai (rashifal/_long_engine).
 * Grah / tithi / samay ganit se aate hain (PanchangService, VarshphalService) — AI unhe khud nahi banata.
 */
class RashifalLongAiService extends ViralStudioAiService
{
    /** Beech ke hisson ka kram — har video me agla (hook hamesha pehle, upay + ant aakhir me). */
    public const ORDERS = [
        ['grah', 'din', 'career', 'money', 'love', 'health', 'warning', 'lucky'],
        ['din', 'love', 'grah', 'money', 'career', 'warning', 'health', 'lucky'],
        ['grah', 'money', 'career', 'warning', 'din', 'love', 'health', 'lucky'],
        ['warning', 'grah', 'career', 'love', 'money', 'health', 'din', 'lucky'],
        ['grah', 'love', 'health', 'din', 'career', 'money', 'lucky', 'warning'],
        ['career', 'money', 'grah', 'din', 'warning', 'love', 'lucky', 'health'],
        ['love', 'grah', 'din', 'lucky', 'money', 'career', 'health', 'warning'],
    ];

    /** Hook ka andaaz — video ki pehli line. Har video me agla (view ke HOOKS ke saath-saath ghoomta hai). */
    public const HOOK_STYLES = [
        'a direct question about a feeling or situation this sign will recognise today',
        'a small mistake this sign is likely to make today, stated plainly',
        'a door that may open today: an opportunity and the one thing that could close it',
        'three things about the day, of which the third is the most important (say what the third is about, not its answer)',
        'one particular part of the day that can turn the whole day, named as morning, afternoon or evening',
        'a contradiction: what looks like bad news or a delay today may work in their favour',
    ];

    /** Kahani ka nazariya — udaharan kis duniya se aayein. */
    public const ANGLES = [
        'a family elder telling things over morning tea', 'a shopkeeper\'s busy day', 'a young person in their first job',
        'a homemaker who holds the whole house together', 'a farmer or craftsman and the rhythm of patient work',
        'a traveller on the road: turns, signals, halts', 'a cricket match: overs, patience, the right shot',
        'a kitchen: ingredients, slow heat, the right moment', 'a river and its banks through the day',
        'a student before an exam', 'a festival house being prepared', 'a small team finishing something together', 'a garden after winter',
    ];

    /** AI wale sections => kitne beat (hook alag se: askHook) */
    private const BATCHES = [
        ['grah' => 3, 'din' => 4, 'career' => 4, 'money' => 4],
        ['love' => 4, 'health' => 4, 'warning' => 3, 'upay' => 3],
    ];

    private const BRIEF = [
        'grah'    => 'beat 1: where the Moon is and which house that is for this sign, in plain words. beat 2: what that house means for the day. beat 3: the slow planets from the facts and their background influence. Use ONLY the facts given.',
        'din'     => 'beat 1 morning, beat 2 midday/afternoon, beat 3 evening, beat 4 night — a concrete picture of how each part of the day feels and what to do in it.',
        'career'  => 'beat 1 people with a job, beat 2 business / shop owners, beat 3 students and job seekers, beat 4 one clear working tip for the day.',
        'money'   => 'beat 1 income / pending payments, beat 2 spending, beat 3 saving and lending caution, beat 4 one practical money tip. Never promise profit, lottery or share-market gains.',
        'love'    => 'beat 1 married couples, beat 2 people in love, beat 3 single people, beat 4 parents, children and the home.',
        'health'  => 'beat 1 energy level, beat 2 food and water, beat 3 sleep and mental peace, beat 4 a light exercise or breathing habit. No disease predictions, no medical claims.',
        'warning' => 'beat 1 what to avoid, beat 2 which situation needs patience, beat 3 how to handle it calmly. Never frightening.',
        'upay'    => 'beat 1 one FREE simple remedy and how to do it, beat 2 the mantra from the facts and when to chant it (say its name naturally), beat 3 a warm blessing.',
    ];

    /** Hook ka number (0–5). +intdiv: wahi rashi 6 din baad (n + 12) aaye to bhi hook alag. Engine me yahi hisaab: hookIndex(). */
    public static function hookIndex(int $n): int
    {
        return ($n + intdiv($n, 12)) % count(self::HOOK_STYLES);
    }

    /** Dheere chalne wale grah abhi kis rashi me: 6 Dec 2026 – 31 Dec 2027 (VarshphalService::PERIODS). Bahar = khaali. */
    public static function slowPlanets(string $date): array
    {
        if ($date < '2026-12-06' || $date > '2027-12-31') {
            return [];
        }
        // Dec 2026 ke aakhri din: sab grah wahi jo 1 Jan 2027 ko (Rahu 6 Dec 2026 se Makar me)
        $d = max($date, '2027-01-01');
        $out = [];
        foreach (VarshphalService::PERIODS as $planet => $rows) {
            foreach ($rows as [$rashi, $from, $to]) {
                if ($d >= $from && $d <= $to) {
                    $out[$planet] = $rashi;
                }
            }
        }

        return $out;
    }

    /** Is rashi + din ke pakke tathya (ganit). */
    public function facts(string $date, int $rashi, string $language, ?int $userId = null): array
    {
        $lang = $language === 'hindi' ? 'hindi' : 'gujarati';
        $p = app(PanchangService::class);
        $astro = $p->astro($date, 'ahmedabad', $lang);
        $times = $p->compute($date);
        $moon = (int) $astro['chandra_idx'];
        $good = collect($times['day'])->where('good', 1);
        $shubh = $good->first(fn ($s) => $s['from'] >= '08:00') ?? $good->first();

        return [
            'date'       => $date,
            'rashi'      => $rashi,
            'name'       => VarshphalService::NAMES[$lang][$rashi],
            'moon'       => $moon,
            'moon_name'  => VarshphalService::NAMES[$lang][$moon],
            'moon_house' => ($moon - $rashi + 12) % 12 + 1,
            'planets'    => self::slowPlanets($date),
            'tithi'      => $astro['maas'] . ' ' . ($astro['paksha'] === 'sud' ? ($lang === 'hindi' ? 'शुक्ल' : 'સુદ') : ($lang === 'hindi' ? 'कृष्ण' : 'વદ')) . ' ' . $astro['tithi_name'],
            'nakshatra'  => $astro['nakshatra_name'],
            'festival'   => $p->festival($date),
            'shubh'      => ['from' => $shubh['from'] ?? '', 'to' => $shubh['to'] ?? ''],
            'rahu'       => $times['rahu'],
            'kit'        => VarshphalService::kitFor($rashi, $lang),
            'daily'      => $this->dailyItem($date, $rashi, $lang, $userId),
        ];
    }

    /** Usi din ka saved 12-rashi rashifal ho to us rashi ka hissa — dono video ek hi baat bolein. */
    private function dailyItem(string $date, int $rashi, string $lang, ?int $userId): ?array
    {
        $story = $userId ? Story::where('type', 'rashifal')->where('user_id', $userId)->where('category', $date)
            ->where('language', $lang)->latest('id')->first() : null;
        $file = $story ? "rashifal/{$story->id}.json" : null;
        if (! $file || ! Storage::disk('local')->exists($file)) {
            return null;
        }
        $item = (json_decode((string) Storage::disk('local')->get($file), true) ?: [])['items'][$rashi + 1] ?? null;

        return is_array($item) ? $item : null;
    }

    /**
     * Poori script 3 kadam me — har kadam 1 AI call (page har kadam alag request me bhejta hai, warna server timeout).
     * 1 = pehle hisse, 2 = baaki hisse, 3 = HOOK (poori script dekh kar) + aakhri kram. $draft = pichhle kadam ka jawab.
     */
    public function step(int $step, array $facts, string $language, int $n, array $recent = [], array $draft = []): array
    {
        if ($step === 1) {
            return $this->askBatch($facts, $language, 0, [], $n);
        }
        if ($step === 2) {
            $second = $this->askBatch($facts, $language, 1, $draft['sections'], $n);

            return ['sections' => $draft['sections'] + $second['sections']] + $draft;
        }

        return $this->finish($facts, $language, $n, $draft, $this->askHook($facts, $language, $n, $draft['sections'], $recent));
    }

    /** @return array{sections: list<array{key:string, beats:list<array{show:string, say:string}>}>, title:string, hook:string, rating:int, lucky:array} */
    public function generateLong(array $facts, string $language, int $n = 0, array $recent = []): array
    {
        $draft = [];
        foreach ([1, 2, 3] as $step) {
            $draft = $this->step($step, $facts, $language, $n, $recent, $draft);
        }

        return $draft;
    }

    private function finish(array $facts, string $language, int $n, array $draft, array $hook): array
    {
        $daily = $facts['daily'] ?? [];
        $lucky = [
            'color'  => trim((string) ($daily['lucky_color'] ?? '')) ?: trim((string) ($draft['lucky_color'] ?? '')) ?: $facts['kit']['color'],
            'number' => trim((string) ($daily['lucky_number'] ?? '')) ?: (string) max(1, min(9, (int) ($draft['lucky_number'] ?? $facts['kit']['num']))),
            'hex'    => preg_match('/^#[0-9a-f]{6}$/i', (string) ($draft['lucky_color_hex'] ?? '')) ? $draft['lucky_color_hex'] : $facts['kit']['color_hex'],
        ];
        $all = ['hook' => $hook['beats'], 'lucky' => $this->luckyBeats($facts, $lucky, $language), 'outro' => $this->outroBeats($language)] + $draft['sections'];

        return [
            'sections' => array_map(fn ($k) => ['key' => $k, 'beats' => $all[$k]], ['hook', ...self::ORDERS[$n % count(self::ORDERS)], 'upay', 'outro']),
            'title'    => $hook['title'],
            'hook'     => $hook['thumb'],
            'rating'   => max(1, min(5, (int) ($daily['rating'] ?? $draft['rating'] ?? 3))),
            'lucky'    => $lucky,
        ];
    }

    /** 🎣 Video ke pehle 15 second. Poori script ke baad likha jaata hai (jo waada kare wo video me ho): 5 namoone, sabse tez chuna jaata hai. */
    private function askHook(array $facts, string $language, int $n, array $sections, array $recent): array
    {
        $langPrompt = $this->langPrompt($language);
        $sign = VarshphalService::RASHIS[$facts['rashi']];
        $style = self::HOOK_STYLES[self::hookIndex($n)];
        $body = '';
        foreach ($sections as $key => $beats) {
            $body .= "[{$key}] " . implode(' ', array_column($beats, 'say')) . "\n";
        }
        $avoid = $recent ? "\nHooks already used in our recent videos. Use a different idea and a different first word:\n- " . implode("\n- ", $recent) . "\n" : '';

        $prompt = <<<PROMPT
You write the first 15 seconds of a YouTube video: today's horoscope for ONE sign, {$sign} (say it as "{$facts['name']}"), in {$langPrompt}.
Viewers decide in 3 seconds. These lines are the most important lines of the whole video.

THE FINISHED SCRIPT OF THE VIDEO (the hook may only use and promise what is in here):
{$body}{$avoid}
STEP 1. In the script find the single most concrete, human moment: a message, a bill, a sentence said in anger, a call from someone, a delay. Not a topic, a MOMENT.
STEP 2. Write 5 different opening lines about such moments. The style for this video: {$style}.
STEP 3. Score each from 1 to 10 for: do I need to know what happens next? Take the highest, sharpen it once more, removing every word that is not needed. It must make a {$sign} person stop scrolling. Build the hook from it.

An opening line works when it
- is 7-11 words, one breath, spoken the way people really talk;
- contains "{$facts['name']}" and one concrete picture the listener can see;
- has a STAKE: something the listener may gain, lose, spoil or finally understand today. An event alone is not a hook ("will you talk about old work over tea?" fails, nobody cares). The same moment with a stake works ("one sentence you say over tea this morning can make or break an old friendship");
- leaves one question open in the listener's mind that the video later answers.
An opening line FAILS when it lists topics ("today work, money and family are important"), greets, gives the date, explains the Moon or a house, or says "in this video". Never threaten or frighten, never guarantee: no "sure-shot" or "unfailing" remedy, no "fate will change", no "huge loss", no "you will regret it", no "beware". The three beats must tell ONE consistent moment and never contradict each other. Curiosity comes from the moment, not from big words.

The hook is exactly 3 beats:
- beat 1: the chosen opening line.
- beat 2: 9-13 words. Tighten the same moment: what makes today different, or what most people would do wrong. Do NOT answer the open question. The Moon may be mentioned in at most a few plain words, no house numbers.
- beat 3: 10-15 words. Promise the answer is coming, and that the good time and the easy remedy are at the end, so they stay.
Each beat has `say` (spoken) and `show` (2-5 words in huge letters, punchy, no full stop; for beat 1 the most gripping words of the line, not a label, WITHOUT the sign name because it is already on screen; a viewer with the sound off must get curious from these words alone).

Also:
- `thumb`: thumbnail text, 2-4 words, makes one curious, truthful.
- `title`: YouTube title part, 5-9 words, same moment as the hook, only in the output language and its script, no Latin letters, no emoji, no date, no sign name.

Return ONLY raw JSON: {"candidates": ["...", "...", "...", "...", "..."], "beats": [{"show": "...", "say": "..."}, {"show": "...", "say": "..."}, {"show": "...", "say": "..."}], "thumb": "...", "title": "..."}
PROMPT;

        // AI aksar shabd-seema tod deta hai (33 second ka hook) — lamba ho to ek baar aur, phir jo chhota ho wahi
        $data = $beats = [];
        $best = PHP_INT_MAX;
        foreach (['', "\n\nYour last answer was too long. Count the words: beat 1 at most 11, beat 2 at most 12, beat 3 at most 13. Shorter is stronger."] as $note) {
            try {
                $try = $this->callGeminiJson($prompt . $note, 60);
            } catch (\Throwable $e) {
                if ($beats) {
                    break; // pehla jawab lamba sahi, par poora hai
                }
                throw $e;
            }
            $got = [];
            foreach ((array) ($try['beats'] ?? []) as $b) {
                $say = trim((string) ($b['say'] ?? ''));
                if ($say !== '') {
                    $got[] = ['show' => trim((string) ($b['show'] ?? '')) ?: mb_substr($say, 0, 30), 'say' => $say];
                }
            }
            $words = count(preg_split('/\s+/u', implode(' ', array_column(array_slice($got, 0, 3), 'say'))));
            if (count($got) >= 3 && $words < $best) {
                [$data, $beats, $best] = [$try, $got, $words];
            }
            if ($best <= 38) {
                break;
            }
        }
        if (count($beats) < 3) {
            throw new \RuntimeException('AI ne hook poora nahi likha — dobara try karo.');
        }

        return [
            'beats' => array_slice($beats, 0, 3),
            'thumb' => trim((string) ($data['thumb'] ?? '')) ?: $beats[0]['show'],
            // AI kabhi title ke peeche "Vrishabh" jaisa angrezi naam jod deta hai
            'title' => trim((string) preg_replace('/\s+/u', ' ', preg_replace('/[A-Za-z]+/', '', (string) ($data['title'] ?? ''))), " \t\n-:|,") ?: $beats[0]['show'],
        ];
    }

    /** $n = video ka kram-ank (RashifalLongController::serial). */
    private function askBatch(array $facts, string $language, int $batch, array $before = [], int $n = 0): array
    {
        $langPrompt = $this->langPrompt($language);
        $signs = VarshphalService::RASHIS;
        $sign = $signs[$facts['rashi']];
        $day = Carbon::parse($facts['date'])->locale('en')->isoFormat('dddd, D MMMM YYYY');
        $want = self::BATCHES[$batch];

        $lines = ["Moon at sunrise: {$signs[$facts['moon']]} = house {$facts['moon_house']} from {$sign}."];
        foreach ($facts['planets'] as $pl => $r) {
            $lines[] = ucfirst($pl) . " in {$signs[$r]} = house " . (($r - $facts['rashi'] + 12) % 12 + 1) . " from {$sign}.";
        }
        $lines[] = "Tithi: {$facts['tithi']}. Nakshatra: {$facts['nakshatra']}.";
        $lines[] = "Good time: {$facts['shubh']['from']}-{$facts['shubh']['to']}. Rahu kaal: {$facts['rahu']['from']}-{$facts['rahu']['to']} (Ahmedabad).";
        $lines[] = "Mantra of the sign lord: {$facts['kit']['mantra']}.";
        if ($facts['festival'] !== '') {
            $lines[] = "Festival that day: {$facts['festival']}.";
        }
        $factText = '- ' . implode("\n- ", $lines);

        $daily = $facts['daily'] ?? [];
        $agree = $daily ? "\nOur short video already said this for the same sign and day. Agree with it, do not contradict it, but do not copy its sentences: "
            . json_encode(array_intersect_key($daily, array_flip(['prediction', 'love', 'career', 'health', 'do', 'dont', 'upay'])), JSON_UNESCAPED_UNICODE) . "\n" : '';
        $done = $before ? "\nThe first half of the video already says the following. Do NOT repeat its ideas, examples or phrases:\n"
            . implode(' ', array_map(fn ($b) => implode(' ', array_column($b, 'say')), $before)) . "\n" : '';

        $angle = self::ANGLES[$n % count(self::ANGLES)];

        $spec = '';
        foreach ($want as $key => $count) {
            $spec .= "- `{$key}`: exactly {$count} beats. " . self::BRIEF[$key] . "\n";
        }
        $extra = $batch === 0 ? <<<'TXT'

Also return:
- `rating`: how good the day is, integer 2-5.
- `lucky_number`: one digit 1-9 as a string. `lucky_color`: one colour name in the output language. `lucky_color_hex`: its hex code.
TXT : '';

        $prompt = <<<PROMPT
You write the voice-over of a detailed daily horoscope video (6-7 minutes, ONE zodiac sign only) for a YouTube channel, in {$langPrompt}.
Sign: {$sign}. Day: {$day}.

ASTRO FACTS (calculated, the only astronomical statements allowed):
{$factText}
{$agree}{$done}
Style:
- Colour of THIS video: take the everyday examples and comparisons mostly from {$angle} (use it lightly, never explain it).
- Speak warmly and directly to one listener, like a wise family astrologer. Natural spoken sentences, simple everyday words.
- Specific, relatable situations (a colleague's message, a pending bill, tea with family), not vague lines. Every beat must add something NEW.
- Say predictions as possibilities, not guarantees. No death, accident or disease predictions, no fear, no gemstones, nothing to buy, no paid puja.
- The mantra and the good time belong only in `upay`; never mention them in other sections. Rahu kaal only in `warning`, if at all.
- Write numbers and times as words the way people speak them. No emoji, no brackets, no English words when a normal {$langPrompt} word exists.

Write these sections:
{$spec}
Each beat is an object:
- `say`: 17-23 words, never more than 24 (the voice is slow), spoken aloud. Complete sentences.
- `show`: 3-7 words shown on screen, the essence of that beat. No full stop.
{$extra}

Return ONLY raw JSON: {"sections": {"<section>": [{"show": "...", "say": "..."}]}} plus the extra keys at the top level if asked.
PROMPT;

        $data = $this->callGeminiJson($prompt, 120);
        $out = [];
        foreach ($want as $key => $n) {
            $beats = [];
            foreach ((array) ($data['sections'][$key] ?? []) as $b) {
                $say = trim((string) ($b['say'] ?? ''));
                $show = trim((string) ($b['show'] ?? ''));
                if ($say !== '') {
                    $beats[] = ['show' => $show !== '' ? $show : mb_substr($say, 0, 40), 'say' => $say];
                }
            }
            if (count($beats) < $n - 1 || ! $beats) {
                throw new \RuntimeException("AI ne script ka \"{$key}\" hissa poora nahi likha — dobara try karo.");
            }
            $out[$key] = array_slice($beats, 0, $n);
        }

        return ['sections' => $out] + $data;
    }

    /** "14:05" → "બપોરે 2:05" */
    public static function clock(string $hm, string $language): string
    {
        [$h, $m] = array_map('intval', explode(':', $hm . ':0'));
        $part = $h < 12 ? 0 : ($h < 16 ? 1 : ($h < 20 ? 2 : 3));
        $w = $language === 'hindi' ? ['सुबह', 'दोपहर', 'शाम', 'रात'] : ['સવારે', 'બપોરે', 'સાંજે', 'રાત્રે'];

        return $w[$part] . ' ' . (($h + 11) % 12 + 1) . ':' . str_pad((string) $m, 2, '0', STR_PAD_LEFT);
    }

    private function luckyBeats(array $f, array $lucky, string $language): array
    {
        [$a, $b, $ra, $rb] = array_map(fn ($t) => self::clock((string) $t, $language), [$f['shubh']['from'], $f['shubh']['to'], $f['rahu']['from'], $f['rahu']['to']]);

        return $language === 'hindi' ? [
            ['show' => 'आज का शुभ रंग और अंक', 'say' => "अब जानते हैं आज की शुभ बातें. {$f['name']} राशि के लिए आज का शुभ रंग है {$lucky['color']}, और शुभ अंक है {$lucky['number']}. इस रंग का कपड़ा या रुमाल आज अपने साथ रख सकते हैं."],
            ['show' => 'शुभ समय और राहु काल', 'say' => "शुभ समय {$a} से {$b} तक है. ज़रूरी काम की शुरुआत इसी समय करें. राहु काल {$ra} से {$rb} तक रहेगा, इस दौरान नया काम शुरू न करें."],
        ] : [
            ['show' => 'આજનો શુભ રંગ અને અંક', 'say' => "હવે જાણીએ આજની શુભ બાબતો. {$f['name']} રાશિ માટે આજનો શુભ રંગ છે {$lucky['color']}, અને શુભ અંક છે {$lucky['number']}. આ રંગનું કપડું કે રૂમાલ આજે તમારી સાથે રાખી શકો છો."],
            ['show' => 'શુભ સમય અને રાહુ કાળ', 'say' => "શુભ સમય {$a} થી {$b} સુધી છે. મહત્વના કામની શરૂઆત આ સમયમાં કરો. રાહુ કાળ {$ra} થી {$rb} સુધી રહેશે, એ દરમિયાન નવું કામ શરૂ ન કરવું."],
        ];
    }

    private function outroBeats(string $language): array
    {
        return $language === 'hindi'
            ? [['show' => 'आपका दिन शुभ हो', 'say' => 'यह था आपका आज का विस्तृत राशिफल. आपकी राशि कौन सी है, कमेंट में ज़रूर लिखें. रोज़ का राशिफल पाने के लिए चैनल को सब्सक्राइब करें. आपका दिन शुभ हो.']]
            : [['show' => 'તમારો દિવસ શુભ રહે', 'say' => 'આ હતું તમારું આજનું વિગતવાર રાશિફળ. તમારી રાશિ કઈ છે, કોમેન્ટમાં જરૂર લખો. રોજનું રાશિફળ જોવા માટે ચેનલને સબસ્ક્રાઇબ કરો. તમારો દિવસ શુભ રહે.']];
    }
}
