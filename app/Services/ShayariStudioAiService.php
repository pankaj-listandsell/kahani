<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Ek topic/category par ek saath kai Hindi shayari / jokes / suvichar (quotes)
 * AI se generate karta hai — Studio ke batch generator ke liye. Gemini (agar key)
 * warna Pollinations (free) par gir jaata hai. Har item = ek card banega.
 */
class ShayariStudioAiService
{
    /**
     * Har item ke hashtags ke saath jodne wale trending/viral hashtags
     * (Instagram reels + YouTube shorts niche). AI ke relevant hashtags ke
     * saath merge hote hain — duplicates hat jaate hain aur total 30 tag ki
     * Instagram limit ke andar rehte hain.
     */
    private const TRENDING_HASHTAGS = [
        '#jantarmantar', '#trending', '#viral', '#reels', '#reelsinstagram',
        '#explore', '#explorepage', '#foryou', '#fyp', '#viralvideo',
        '#trendingreels', '#shorts', '#viralpost', '#instagram', '#india',
    ];

    /**
     * @return list<array{text:string, punchline?:string}>
     * @throws \RuntimeException
     */
    public function generateBatch(string $type, string $category, int $count, string $language = 'hindi'): array
    {
        $type     = in_array($type, ['shayari', 'joke', 'quote', 'status', 'fact', 'ukhana'], true) ? $type : 'shayari';
        $count    = max(1, min(30, $count));
        $category = trim($category) ?: 'general';

        $raw   = $this->callAi($this->prompt($type, $category, $count, $language));
        $items = $this->parseItems($raw, $type);

        if (empty($items)) {
            throw new \RuntimeException('AI se content nahi bana. Dobara try karein.');
        }

        return array_slice($items, 0, $count);
    }

    /**
     * Quiz (MCQ) generate karo — competitive-exam style.
     *
     * @return list<array{question:string, options:list<string>, answer:string, reason:string, hashtags:string}>
     * @throws \RuntimeException
     */
    public function generateQuiz(string $category, int $count, string $language = 'hindi', array $exclude = [], bool $levels = false): array
    {
        $count    = max(1, min(30, $count));
        $category = trim($category) ?: 'general knowledge';

        $prompt = $this->quizPrompt($category, $count, $language, $exclude);
        if ($levels) {
            // 🔥 Level Quiz — 3-3 ke group, aasaan → kathin
            $prompt .= "
EXTRA: Har item me \"level\" bhi do — 1 (aasaan), 2 (madhyam) ya 3 (kathin). "
                . "Sawaal barabar baanto: ek-tihaai level 1, ek-tihaai level 2, ek-tihaai level 3. "
                . "Level 1 itna aasaan ki zyada log sahi karein, level 3 sach me mushkil (sirf jaankar sahi karein).";
        }
        $items  = $this->parseQuiz($this->callAi($prompt));

        // Kabhi model galat format deta hai — ek baar dobara try karo
        if (empty($items)) {
            $raw = $this->callAi($prompt);
            Log::warning('Quiz parse empty, retry', ['raw' => mb_substr($raw, 0, 400)]);
            $items = $this->parseQuiz($raw);
        }

        if (empty($items)) {
            throw new \RuntimeException('AI se quiz nahi bana. Dobara try karein.');
        }

        return array_slice($items, 0, $count);
    }

    protected function quizPrompt(string $category, int $count, string $language, array $exclude = []): string
    {
        $lang = StoryAiService::langRule($language);

        // Ek hi topic par kai batch maangne par model wahi sawaal dohra deta hai.
        // Pichhle sawaal dikha dene se naye sawaal aate hain. Sirf aakhri 40 —
        // isse zyada bhejne par prompt bahut lamba ho jaata hai.
        $avoid = '';
        if (! empty($exclude)) {
            $list = collect($exclude)
                ->filter(fn ($q) => is_string($q) && trim($q) !== '')
                ->take(-40)
                ->map(fn ($q) => '- ' . Str::limit(trim($q), 90, ''))
                ->implode("\n");

            if ($list !== '') {
                $avoid = "\nYe sawaal PEHLE SE ban chuke hain — inme se koi bhi dobara mat likhna, "
                    . "na hi inka thoda badla hua roop. Bilkul NAYE sawaal do:\n{$list}\n";
            }
        }

        return <<<TXT
        Tum ek expert quiz-master ho jo competitive exam (jaise "{$category}") ki taiyari karwate ho.
        "{$category}" topic par {$count} multiple-choice questions (MCQ) banao — factual aur accurate.
        {$lang}
        {$avoid}
        Rules (har question ke liye):
        - EXACTLY 4 options do.
        - "answer" me sahi option ka letter do: "A", "B", "C" ya "D".
        - "reason" me ek chhoti 1-line wajah do (kyun sahi hai).
        - EMOJI: "question" me 1-2 topic-relevant emoji daalo (jaise 🤔🧠📚🌍🔬🏆) aur "reason" me
          1 emoji (jaise ✅💡). Options plain rakho — unme emoji mat daalo.
        - "image_query" me 2-4 shabd ANGREZI (English) me do — is sawaal se judi photo dhoondhne ke liye
          (jaise "himalaya mountains", "indian parliament", "solar system", "cricket stadium").
          Sirf aisi cheez likho jiski asli photo milti ho — abstract baat nahi.
        - "caption" me ek chhoti, curiosity/challenge wali HOOK line do — usi bhasha me jo upar rule me
          di gayi hai. Social media par log ruk kar padhein aisi. 1 line, max 12 shabd, 1-2 emoji.
          Jaise: "90% લોકો આ સવાલમાં ખોટા પડે છે! 🤯" / "તમે GPSC ની તૈયારી કરો છો? આ સવાલ ટ્રાય કરો 🎯"
          BAHUT ZAROORI: caption me sawaal ya jawab BILKUL mat likhna — sirf hook.
        - "hook" — card ke UPAR bade akshar me dikhne wali challenge line, usi bhasha me. 3 se 7 shabd,
          max 1 emoji, caption se ALAG. Dekhne wala 1 second me ruk jaye aisi.
          Jaise: "૯૯% લોકો આમાં ખોટા પડે છે 😱" / "ફક્ત જિનિયસ જ સાચું કહી શકે 🧠".
          Isme bhi sawaal ya jawab mat likhna.
        - "hashtags" SIRF ANGREZI/Roman letters me — Gujarati/Hindi lipi me ek bhi hashtag nahi.
          6-10 safe, relevant tags (banned/sensitive nahi).
        SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi), bilkul is format me:
        [{"question":"prashn yahan? 🤔", "options":["pehla","dusra","teesra","chautha"], "answer":"B", "reason":"chhoti wajah ✅", "image_query":"himalaya mountains", "caption":"hook line yahan 🤯", "hook":"chhoti challenge line 😱", "hashtags":"#gpsc #talati #gujaratgk"}]
        TXT;
    }

    /* ===================================================================
     |  👮 Gujarat Constable Special — syllabus ke vishay par video-quiz ke sawaal
     * =================================================================== */

    /**
     * Ek vishay ({@see \App\Support\ConstableSyllabus}) par MCQ — video ke liye chhote, bolne layak.
     * Har item: question, options[4], answer (A-D), reason, hook, caption, image_query, level.
     *
     * @param  array  $subject  ConstableSyllabus::get() ka data
     */
    public function generateConstableQuiz(array $subject, int $count, array $exclude = []): array
    {
        $count  = max(1, min(12, $count));
        $prompt = $this->constablePrompt($subject, $count, $exclude);
        $items  = $this->parseQuiz($this->callAi($prompt));

        if (empty($items)) {
            $raw = $this->callAi($prompt);
            Log::warning('Constable quiz parse empty, retry', ['raw' => mb_substr($raw, 0, 400)]);
            $items = $this->parseQuiz($raw);
        }
        if (empty($items)) {
            throw new \RuntimeException('AI se sawaal nahi bane. Dobara try karein.');
        }

        $clean = fn (string $s) => trim(preg_replace('/\s+/u', ' ', $this->stripPictographs($s)));
        $out = [];
        foreach ($items as $it) {
            if (count($it['options']) !== 4) {
                continue; // video me hamesha 4 option — adhoora sawaal chhod do
            }
            $out[] = [
                'question'    => $clean($it['question']),
                'options'     => array_map($clean, $it['options']),
                'answer'      => $it['answer'],
                'reason'      => $clean($it['reason']),
                'hook'        => $clean($it['hook']),
                'caption'     => trim($it['caption']),
                'image_query' => mb_substr($clean($it['image_query']), 0, 60),
                'level'       => $it['level'] ?: 2,
            ];
        }
        if (empty($out)) {
            throw new \RuntimeException('AI ne adhoore sawaal diye (4 option nahi). Dobara try karein.');
        }

        return array_slice($out, 0, $count);
    }

    protected function constablePrompt(array $subject, int $count, array $exclude): string
    {
        $lang = StoryAiService::langRule(\App\Support\ConstableSyllabus::LANGUAGE);

        $avoid = '';
        $list = collect($exclude)
            ->filter(fn ($q) => is_string($q) && trim($q) !== '')
            ->take(-40)
            ->map(fn ($q) => '- ' . Str::limit(trim($q), 90, ''))
            ->implode("\n");
        if ($list !== '') {
            $avoid = "\nYe sawaal PEHLE SE ban chuke hain — inme se koi bhi dobara mat likhna, na hi thoda badla hua roop:\n{$list}\n";
        }

        $calc = ! empty($subject['calc'])
            ? "- Ye ganit/tark ka vishay hai: har sawaal ko khud hal karke dekho, phir hi likho. Ank chhote rakho. \"reason\" me 1 line ka hal likho (jaise \"250 નો 20% = 50\").\n"
            : "- Har sawaal ek pakka, nirvivaad tathya ho. Jis baat par zara bhi shak ho wo sawaal mat banao.\n";

        return <<<TXT
        Tum Gujarat Police Constable (Lokrakshak / LRD) bharti ki likhit pariksha ke anubhavi paper-setter ho.
        Vishay: "{$subject['en']}" ({$subject['label']}).
        Syllabus ke ye hisse lo: {$subject['topics']}.
        Is vishay par {$count} MCQ banao — usi level ke jo is pariksha me aate hain. Alag-alag hisson se lo, sab ek hi topic par nahi.
        {$lang}
        {$avoid}
        Rules (har sawaal ke liye):
        {$calc}        - Badalne wali cheezein BILKUL nahi: taaza current affairs, abhi ke mantri/adhikari, naye award vijeta, jansankhya ke naye aankde.
        - Sawaal chhota — zyada se zyada 16 shabd, ek saans me bolne layak. Emoji ya symbol nahi.
        - EXACTLY 4 options, har option chhota (1 se 4 shabd). "Uparna badha" / "ekpan nahi" jaise option nahi.
        - Sahi jawab ki jagah badalte raho (A, B, C, D sab barabar aayein).
        - "answer": sahi option ka letter — "A", "B", "C" ya "D".
        - "reason": 1 line, max 14 shabd — sahi jawab ka yaad rakhne layak tathya. Emoji nahi.
        - "hook": video ki pehli line, 3 se 7 shabd — vishay se judi jigyasa ya chunauti. Sawaal ya jawab isme nahi. Har sawaal ka alag. Emoji nahi.
          Jhoothi ginti ya bina saboot ka daava mat likho ("99% log galat", "વારંવાર પૂછાય છે", "har saal aata hai" jaisa nahi — hook aur caption dono me). Achhe udaharan: "પોલીસ ભરતીમાં આ પૂછાઈ શકે!" / "આ સવાલનો જવાબ આવડે છે?" / "ગુજરાતનો આ ઇતિહાસ જાણો છો?"
        - "caption": post ke liye 1 line (max 12 shabd, 1 emoji chalega) — sirf hook, sawaal ya jawab nahi.
        - "image_query": 2-3 shabd ANGREZI me — SAHI JAWAB se judi asli photo dhoondhne ke liye (jaise "somnath temple", "gir lion", "narmada dam"). Aisi photo na milti ho to "".
        - "level": 1 (aasaan), 2 (madhyam) ya 3 (kathin).
        SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi), bilkul is format me:
        [{"question":"…?", "options":["…","…","…","…"], "answer":"B", "reason":"…", "hook":"…", "caption":"…", "image_query":"…", "level":2}]
        TXT;
    }

    /**
     * 🔎 Jawab ki dobara-jaanch: AI ko sawaal BINA jawab ke do, wo khud hal kare. Uska jawab alag
     * nikle ya use pakka na ho → item par check = 'doubt' (studio me peeli chetavni; user dekh kar hi video banaye).
     * Jaanch khud fail ho to items jaise the waise (check = '').
     */
    public function verifyQuiz(array $items): array
    {
        if (empty($items)) {
            return $items;
        }

        $list = collect($items)->values()->map(function ($it, $i) {
            $opts = collect($it['options'])->values()->map(fn ($o, $k) => chr(65 + $k) . ') ' . $o)->implode('   ');

            return ($i + 1) . '. ' . $it['question'] . "\n   " . $opts;
        })->implode("\n");

        $prompt = <<<TXT
        Tum ek sakht exam-checker ho (Gujarat Police Constable pariksha ki taiyari ke sawaal).
        Neeche MCQ hain — jawab NAHI diya gaya. Har sawaal ko khud hal karo (ganit ho to hisaab lagao).
        Har sawaal ke liye batao:
        - "answer": tumhare hisaab se sahi option ka letter (A/B/C/D).
        - "sure": true agar jawab pakka aur nirvivaad hai; false agar sawaal aspasht hai, do option sahi ho sakte hain,
          koi option sahi nahi, tathya vivaadit ya samay ke saath badalne wala hai, ya tumhe pakka yaad nahi.
        - "note": sure false ho to chhota kaaran (Hinglish, max 12 shabd), warna "".
        SIRF ek valid JSON array return karo: [{"i":1,"answer":"B","sure":true,"note":""}]

        {$list}
        TXT;

        try {
            $rows = $this->decodeArray($this->callAi($prompt));
        } catch (\Throwable $e) {
            Log::warning('Quiz verify fail (skip)', ['error' => $e->getMessage()]);
            $rows = [];
        }

        $byIndex = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['i'])) {
                $byIndex[(int) $row['i']] = $row;
            }
        }

        foreach (array_values($items) as $i => $it) {
            $row = $byIndex[$i + 1] ?? null;
            $check = '';
            $note  = '';
            if ($row) {
                $ans  = strtoupper(trim($this->asString($row['answer'] ?? '')));
                $sure = filter_var($row['sure'] ?? true, FILTER_VALIDATE_BOOLEAN);
                if ($ans !== '' && $ans !== $it['answer']) {
                    $check = 'doubt';
                    $note  = "Dobara jaanch me jawab {$ans} aaya" . (($n = $this->asString($row['note'] ?? '')) !== '' ? " — {$n}" : '');
                } elseif (! $sure) {
                    $check = 'doubt';
                    $note  = $this->asString($row['note'] ?? '') ?: 'AI ko jawab pakka nahi';
                } else {
                    $check = 'ok';
                }
            }
            $items[$i]['check'] = $check;
            $items[$i]['check_note'] = $note;
        }

        return $items;
    }

    /**
     * 📋 "Jaankari" (details) video ki script: sheershak + chhota intro + 3-6 point — SIRF diye gaye tathyon par
     * (sarkari jaherat se; {@see \App\Support\ConstableGuide}). Outro aur "comment me poochho" wali line AI nahi
     * likhta — wo tay hain (ConstableGuide::OUTRO / ::CTA), controller jodta hai.
     *
     * AI apni taraf se kuch na jode, isliye chaar jaanch — jo bhi mile wo `warning` me (studio me card par dikhta
     * hai; user dekh kar theek kare, tabhi video bane):
     *   1. Gujarati ke alawa kisi aur lipi ke akshar      2. angrezi shabd jo tathyon me nahi (Hinglish ghus aana)
     *   3. ank jo tathyon me nahi                          4. AI fact-checker: har line ka tathyon se milaan
     *
     * @param  string  $layout  'chart' = har point ke marks (bar ke liye `num`), 'list' = point + mukhya ank
     * @param  bool    $tips    taiyari ki aam salah (tathyon ke "salah" wale hisse se) chalegi ya nahi
     * @return array{title: string, subtitle: string, intro: string, points: list<array>, caption: string, warning: string}
     */
    public function generateConstableGuide(string $label, string $facts, int $count = 5, string $layout = 'list', bool $tips = false): array
    {
        $count  = max(3, min(6, $count));
        $prompt = $this->guidePrompt($label, $facts, $count, $layout, $tips);
        // Bhasha ki gadbadi: galat lipi ke akshar + tathyon ke bahar ke angrezi shabd
        $langIssues = fn (array $s) => array_merge($this->foreignWords($this->guideText($s)), $this->latinNotIn($this->guideText($s), $facts));

        $script = $this->normalizeGuide($this->decodeObject($this->callAi($prompt)), $count);
        if ($this->guideIssue($script) !== null || $langIssues($script)) {
            // Ek baar aur — aur dono me se jo behtar ho wo
            $again = $this->normalizeGuide($this->decodeObject($this->callAi($prompt
                . "\n\nPICHHLA JAWAB REJECT HUA: script adhuri thi, ya usme Gujarati ke alawa doosri lipi ke akshar / Hinglish shabd the. Har shabd Gujarati lipi me likho.")), $count);
            if ($this->guideIssue($again) === null
                && ($this->guideIssue($script) !== null || count($langIssues($again)) < count($langIssues($script)))) {
                $script = $again;
            }
        }
        if (($bad = $this->guideIssue($script)) !== null) {
            throw new \RuntimeException("AI ki script adhuri hai ({$bad}) — dobara \"Script banao\" dabao.");
        }

        $warn = [];
        if ($bad = $langIssues($script)) {
            $warn[] = 'Ye shabd Gujarati me nahi / tathya me nahi: ' . implode(', ', array_slice($bad, 0, 5));
        }
        if ($extra = $this->numbersNotIn($this->guideText($script), $facts)) {
            $warn[] = 'Ye ank tathya me nahi: ' . implode(', ', array_slice($extra, 0, 6));
        }
        foreach ($this->factCheckGuide($script, $facts) as $issue) {
            $warn[] = $issue;
        }
        $script['warning'] = implode(' · ', $warn);

        return $script;
    }

    protected function guidePrompt(string $label, string $facts, int $count, string $layout, bool $tips): string
    {
        $lang = StoryAiService::langRule(\App\Support\ConstableSyllabus::LANGUAGE);
        $tipRule = $tips
            ? 'Taiyari ki salah sirf TATHYA ke "salah" wale hisse se lo aur use salah ki tarah kaho ("કરી શકો"), niyam ki tarah nahi.'
            : 'Sirf tathya batao — apni taraf se salah, anumaan ya tulna nahi.';
        $chartRule = $layout === 'chart'
            ? "\n- Is vishay me har point ek vishay / hissa aur uske MARKS hain: \"value\" me marks (jaise \"50 ગુણ\") aur \"num\" me wahi ank do. Points ko marks ke ghatte kram me rakho."
            : '';

        return <<<TXT
        Tum Gujarat Police Constable (Lokrakshak) bharti ki taiyari karwane wale ek bharosemand margdarshak ho.
        Ek chhoti animated reel ki script likho.
        {$lang}
        Script ka HAR shabd Gujarati lipi me ho (Hindi / Hinglish nahi). Sirf wahi angrezi naam chalenge jo TATHYA me angrezi me likhe hain (jaise MCQ, Part A, OMR, "E").
        Vishay: "{$label}"

        TATHYA — script SIRF inhi par aadharit ho:
        {$facts}

        Sakht niyam:
        - Koi bhi ank, tareekh, rakam ya niyam jo upar TATHYA me nahi hai, BILKUL mat likho. Apni yaad se koi sarkari jaankari mat jodo.
        - TATHYA ke ank jaise hain waise rakho — badlo mat, gol mat karo, naya hisaab mat lagao.
        - Kis par kaun sa niyam lagta hai (purush / mahila / maji sainik, SC / ST, Part A / Part B) — TATHYA jaisa hi rakho, adla-badli nahi.
        - {$tipRule}
        - Koi guarantee ya daava nahi ("pakka selection" jaisa kuch nahi). Darr paida karne wali bhasha nahi.
        - "intro" aur "line" BOLNE ke liye hain: emoji ya symbol nahi; tareekh mahine ke naam ke saath (jaise "16 ડિસેમ્બર 2026", "16-12-2026" nahi); "સે.મી." ki jagah "સેન્ટિમીટર"; "₹100" ki jagah "100 રૂપિયા".{$chartRule}
        SIRF ek valid JSON object return karo (koi markdown, koi backticks nahi), bilkul is format me:
        {"title":"cover ka bada sheershak, 2 se 5 shabd", "subtitle":"chhoti doosri line, 2 se 5 shabd",
         "intro":"awaaz ki pehli line, 6 se 11 shabd — vishay ki jigyasa jagaye (sawaal ki tarah bhi ho sakti hai)",
         "points":[{"name":"1 se 4 shabd", "value":"mukhya ank + ikai (jaise 25 મિનિટ); na ho to khaali", "num":0, "line":"awaaz ki line, 9 se 20 shabd — is point ka tathya saaf shabdon me"}],
         "caption":"post ke liye 1 line, max 12 shabd, 1 emoji chalega"}
        "points" me EXACTLY {$count} item do.
        TXT;
    }

    /** AI ka JSON object (kabhi array me lipta, kabhi code-fence me). */
    protected function decodeObject(string $raw): array
    {
        $clean = trim(preg_replace('/^```(?:json)?|```$/mi', '', trim($raw)));
        if (! preg_match('/\{.*\}/s', $clean, $m)) {
            return [];
        }
        foreach ([$m[0], $this->repairJsonControlChars($m[0])] as $cand) {
            $obj = json_decode($cand, true);
            if (is_array($obj)) {
                return array_is_list($obj) ? (is_array($obj[0] ?? null) ? $obj[0] : []) : $obj;
            }
        }

        return [];
    }

    protected function normalizeGuide(array $raw, int $count): array
    {
        // Ank hamesha 0-9 me (tathya bhi aise hi hain) — ek video me do tarah ke ank na dikhen
        $digits = ['૦' => '0', '૧' => '1', '૨' => '2', '૩' => '3', '૪' => '4', '૫' => '5', '૬' => '6', '૭' => '7', '૮' => '8', '૯' => '9'];
        $s = fn ($v) => trim(preg_replace('/\s+/u', ' ', strtr($this->stripPictographs($this->asString($v)), $digits)));

        $points = [];
        foreach (array_slice(is_array($raw['points'] ?? null) ? array_values($raw['points']) : [], 0, $count) as $p) {
            $p = is_array($p) ? $p : [];
            if ($s($p['name'] ?? '') === '' || $s($p['line'] ?? '') === '') {
                continue;
            }
            $points[] = [
                'name'  => $s($p['name']),
                'value' => $s($p['value'] ?? ''),
                'num'   => max(0, (float) (is_numeric($p['num'] ?? null) ? $p['num'] : 0)),
                'line'  => $s($p['line']),
            ];
        }

        return [
            'title'    => $s($raw['title'] ?? ''),
            'subtitle' => $s($raw['subtitle'] ?? ''),
            'intro'    => $s($raw['intro'] ?? ''),
            'points'   => $points,
            'caption'  => trim(strtr($this->asString($raw['caption'] ?? ''), $digits)),
        ];
    }

    /** Script poori hai? null = theek. */
    protected function guideIssue(array $script): ?string
    {
        if ($script['title'] === '' || $script['intro'] === '' || count($script['points']) < 3) {
            return 'sheershak / intro ya points kam';
        }

        return null;
    }

    /**
     * Wo shabd jinme Gujarati / Latin ke alawa kisi aur lipi ka akshar hai (jaise "चरण", "ક્વોલિফাইંગ").
     *
     * @return list<string>
     */
    protected function foreignWords(string $text): array
    {
        preg_match_all('/\S+/u', $text, $m);

        return array_values(array_unique(array_filter(
            $m[0],
            fn ($w) => preg_match('/[^\x{0A80}-\x{0AFF}A-Za-z\P{L}]|[^\x{0A80}-\x{0AFF}\P{M}]/u', $w) === 1
        )));
    }

    /**
     * Angrezi (Latin) shabd jo tathyon me nahi hain — AI kabhi Gujarati ki jagah Hinglish likh deta hai
     * ("jaankari sarkari jaherat me dekhein"). Tathyon me likhe naam (MCQ, Part A, OMR…) chalte hain.
     *
     * @return list<string>
     */
    protected function latinNotIn(string $text, string $facts): array
    {
        $known = mb_strtolower($facts . ' ' . \App\Support\ConstableGuide::SOURCE . ' ojas ojas.gujarat.gov.in gprb lrd');
        preg_match_all('/[A-Za-z][A-Za-z.\-]+/', $text, $m);

        return array_values(array_unique(array_filter(
            $m[0],
            fn ($w) => ! str_contains($known, mb_strtolower(rtrim($w, '.-')))
        )));
    }

    /**
     * 🔎 Script ki har line ko tathyon se milao (AI se, sakht fact-checker ki tarah): galat ank, galat shreni
     * (ST ki jagah SC), purush / mahila ki adla-badli, naya daava. Jaanch khud fail ho to khaali list.
     *
     * @return list<string>  chhoti chetavniyan ("Point 4: …")
     */
    protected function factCheckGuide(array $script, string $facts): array
    {
        $lines = ['Sheershak: ' . $script['title'] . ' — ' . $script['subtitle'], 'Intro: ' . $script['intro']];
        foreach ($script['points'] as $i => $p) {
            $lines[] = 'Point ' . ($i + 1) . ': ' . $p['name'] . ' [' . $p['value'] . '] — ' . $p['line'];
        }
        $numbered = collect($lines)->map(fn ($l, $i) => ($i + 1) . '. ' . $l)->implode("\n");

        $prompt = <<<TXT
        Tum ek sakht fact-checker ho. Neeche TATHYA aur ek reel ki SCRIPT hai — dono Gujarati me.
        Script ki har line ko TATHYA se milao. SIRF wo lines batao jinme koi baat TATHYA se ALAG hai ya TATHYA me hai hi nahi:
        galat ank ya ikai, galat shreni (jaise "અનુસૂચિત જનજાતિ / ST" ki jagah "અનુસૂચિત જાતિ / SC"), purush-mahila ki adla-badli,
        galat Part, ya koi naya sarkari daava. Shabdon ka chunav, sankshep, jigyasa jagane wala sawaal ya TATHYA me likhi salah — ye galti NAHI hain.
        SIRF ek valid JSON array return karo: [{"i": line ka number, "issue": "kya galat hai — chhota, Hinglish me (max 14 shabd)"}]
        Sab theek ho to [] return karo.

        TATHYA:
        {$facts}

        SCRIPT:
        {$numbered}
        TXT;

        try {
            $raw  = trim(preg_replace('/^```(?:json)?|```$/mi', '', trim($this->callAi($prompt))));
            $rows = preg_match('/\[.*\]/s', $raw, $m) ? json_decode($m[0], true) : [];
        } catch (\Throwable $e) {
            Log::warning('Guide fact-check fail (skip)', ['error' => $e->getMessage()]);
            $rows = [];
        }

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $i = is_array($row) ? (int) ($row['i'] ?? 0) : 0;
            $issue = is_array($row) ? $this->asString($row['issue'] ?? '') : '';
            if ($issue === '' || ! isset($lines[$i - 1])) {
                continue;
            }
            $out[] = strtok($lines[$i - 1], ':') . ': ' . Str::limit($issue, 110);
        }

        return array_slice($out, 0, 4);
    }

    protected function guideText(array $script): string
    {
        $parts = [$script['title'], $script['subtitle'], $script['intro'], $script['caption']];
        foreach ($script['points'] as $p) {
            array_push($parts, $p['name'], $p['value'], $p['line']);
        }

        return implode(' ', $parts);
    }

    /**
     * $text ke wo ank jo $facts me nahi hain (Gujarati / Devanagari ank → 0-9; "12,752" = "12752").
     * Jaherat ka kramank (GPRB/202627/1) aur 2026 / 2027 (series ka saal) hamesha chalte hain.
     *
     * @return list<string>
     */
    protected function numbersNotIn(string $text, string $facts): array
    {
        $digits = function (string $s): array {
            $s = strtr(str_replace(\App\Support\ConstableGuide::SOURCE, ' ', $s), [
                '૦' => '0', '૧' => '1', '૨' => '2', '૩' => '3', '૪' => '4', '૫' => '5', '૬' => '6', '૭' => '7', '૮' => '8', '૯' => '9',
                '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9',
            ]);
            preg_match_all('/\d+(?:[.,]\d+)*/', $s, $m);

            return array_map(fn ($n) => rtrim(str_replace(',', '', $n), '.'), $m[0]);
        };
        $known = array_flip(array_merge($digits($facts), ['2026', '2027']));

        return array_values(array_unique(array_filter($digits($text), fn ($n) => ! isset($known[$n]))));
    }
    /**
     * 💪 Motivation video ki script(s) — taiyari kar rahe yuvaon ka hausla badhane ke liye. Har bhaav (angle) ki ek:
     * badi pehli line + 3-5 chhoti line + yaadgaar aakhri line ({@see \App\Support\ConstableMotivation}).
     *
     * Ye motivation hai, jaankari nahi: script me ank / tareekh / angrezi shabd / guarantee aaye to `warning`
     * (studio me card par dikhta hai; user dekh kar theek kare, tabhi video bane).
     *
     * @param  list<string>  $angles  har video ka bhaav (Hinglish — AI ke liye)
     * @param  list<string>  $avoid   pehle ban chuki lines (dobara na aayein)
     * @return list<array{title: string, lines: list<string>, punch: string, caption: string, warning: string}>
     */
    public function generateConstableMotivation(array $angles, int $lines = 4, array $avoid = []): array
    {
        $angles = array_slice(array_values(array_filter(array_map('trim', $angles))), 0, 5);
        $lines  = max(3, min(5, $lines));
        if (! $angles) {
            throw new \RuntimeException('Bhaav (theme) chuniye.');
        }
        $prompt = $this->motivationPrompt($angles, $lines, $avoid);

        // Kitni script me gadbadi (Hinglish / ank / guarantee) hai
        $bad = fn (array $list) => count(array_filter($list, fn ($s) => (bool) $this->motivationIssues($s)));

        $out = $this->normalizeMotivation($this->decodeList($this->callAi($prompt)), $lines);
        if (count($out) < count($angles) || $bad($out) > 0) {
            // AI kabhi Gujarati ki jagah Roman (Hinglish) me likh deta hai, ya kam script deta hai → ek baar aur, jo behtar ho wo
            $again = $this->normalizeMotivation($this->decodeList($this->callAi($prompt
                . "\n\nPICHHLA JAWAB REJECT HUA: script adhuri thi ya Gujarati lipi me nahi thi (Roman / Hinglish me thi)."
                . ' "title", "text", "punch" aur "caption" ka HAR shabd ગુજરાતી લિપિ me likho — A-Z akshar sirf "icon" ke naam me.')), $lines);
            if (! $out || (count($again) >= count($out) && $bad($again) <= $bad($out))) {
                $out = $again ?: $out;
            }
        }
        if (! $out) {
            throw new \RuntimeException('AI se script nahi bani — dobara "Script banao" dabao.');
        }

        foreach ($out as &$s) {
            $s['warning'] = implode(' · ', $this->motivationIssues($s));
        }
        unset($s);

        return array_slice($out, 0, count($angles));
    }

    protected function motivationPrompt(array $angles, int $lines, array $avoid): string
    {
        $lang  = StoryAiService::langRule(\App\Support\ConstableSyllabus::LANGUAGE);
        $count = count($angles);
        $list  = collect($angles)->map(fn ($a, $i) => ($i + 1) . '. ' . $a)->implode("\n");
        $icons = collect(\App\Support\ConstableMotivation::ICONS)->map(fn ($hint, $key) => "{$key} ({$hint})")->implode('; ');

        $old = collect($avoid)->filter(fn ($q) => is_string($q) && trim($q) !== '')->take(-30)
            ->map(fn ($q) => '- ' . Str::limit(trim($q), 90, ''))->implode("\n");
        $old = $old !== '' ? "\nYe lines PEHLE ban chuki hain — inhe ya inke thode badle roop ko mat dohrao:\n{$old}\n" : '';

        return <<<TXT
        Tum Gujarat Police Constable (Lokrakshak) bharti ki taiyari kar rahe yuvaon ke coach ho — sachche, apnepan se bolne wale.
        Unke liye {$count} chhoti MOTIVATION reel ki script likho. Har script ka bhaav alag:
        {$list}
        {$lang}
        Har shabd Gujarati lipi me (Hindi / Hinglish / angrezi shabd nahi; Roman A-Z akshar sirf "icon" ke naam me). Saral, bolchaal ki bhasha — gaon-sheher ka har yuva samjhe. Chhote vakya, seedhi baat.
        Bhasha aur andaaz ka udaharan (inhe mat dohrao): title "વર્દીનું સપનું જોયું છે?" · line "સવારની દોડ આજે થકવશે, કાલે તાકાત બનશે." · punch "આજની મહેનત, કાલની વર્દી"
        {$old}
        Sakht niyam:
        - Koi ank, tareekh, jagahon ki sankhya, niyam ya sarkari jaankari BILKUL nahi — ye motivation hai, jaankari nahi.
        - Koi guarantee nahi ("pakka selection", "zaroor safal" jaisa nahi). Mehnat, niyamitata, dhairya, parivaar aur khud par bharose ki baat karo.
        - Kisi ko neecha mat dikhao (jo pichhli baar reh gaye, kamzor, gareeb, ladka / ladki) — sharm ya darr se nahi, hausle se prerit karo. Dharm, jaati, rajneeti nahi.
        - Sehat ke khilaaf salah nahi ("neend chhod do", "dard me bhi daudo" jaisa nahi).
        - Ghise-pite vakya mat dohrao; har script ki lines ek-doosre se judi hon, jaise ek chhoti baat-cheet.
        - Emoji ya symbol nahi (sirf "caption" me 1 emoji chalega).
        - Har line ke saath ek "icon" (video me us line ka animated chitra) — line ke matlab se milta hua, SIRF in me se:
          {$icons}.
          Ek script me har line ka icon ALAG ho. "punch_icon" = aakhri line ka icon (aksar cap, shield ya medal).
        SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi) — EXACTLY {$count} object, upar ke kram me:
        [{"title":"video ki pehli BADI line, 2 se 5 shabd — dil ko chhoo le ya sawaal poochhe",
          "lines":[{"text":"bolne wali line, 5 se 11 shabd", "icon":"run"}],
          "punch":"aakhri yaadgaar line, 3 se 7 shabd", "punch_icon":"cap",
          "caption":"post ke liye 1 line, max 12 shabd"}]
        Har "lines" me EXACTLY {$lines} line.
        TXT;
    }

    /** AI ka JSON array (kabhi code-fence me, kabhi object me lipta). */
    protected function decodeList(string $raw): array
    {
        $clean = trim(preg_replace('/^```(?:json)?|```$/mi', '', trim($raw)));
        if (! preg_match('/\[.*\]/s', $clean, $m)) {
            return [];
        }
        foreach ([$m[0], $this->repairJsonControlChars($m[0])] as $cand) {
            $arr = json_decode($cand, true);
            if (is_array($arr)) {
                return array_values(array_filter($arr, 'is_array'));
            }
        }

        return [];
    }

    protected function normalizeMotivation(array $rows, int $lines): array
    {
        $s   = fn ($v) => trim(preg_replace('/\s+/u', ' ', $this->stripPictographs($this->asString($v))));
        $all = array_keys(\App\Support\ConstableMotivation::ICONS);

        $out = [];
        foreach ($rows as $row) {
            $used = [];
            $ls   = [];
            foreach (array_slice(is_array($row['lines'] ?? null) ? array_values($row['lines']) : [], 0, $lines) as $l) {
                $text = $s(is_array($l) ? ($l['text'] ?? '') : $l);
                if ($text === '') {
                    continue;
                }
                $icon = is_array($l) ? strtolower(trim($this->asString($l['icon'] ?? ''))) : '';
                // Galat naam ya dohraya hua icon → koi aisa jo is video me abhi tak nahi aaya
                if (! in_array($icon, $all, true) || in_array($icon, $used, true)) {
                    $icon = collect($all)->diff($used)->shuffle()->first() ?? $all[0];
                }
                $used[] = $icon;
                $ls[]   = ['text' => $text, 'icon' => $icon];
            }
            $punchIcon = strtolower(trim($this->asString($row['punch_icon'] ?? '')));
            $one = [
                'title'      => $s($row['title'] ?? ''),
                'lines'      => $ls,
                'punch'      => $s($row['punch'] ?? ''),
                'punch_icon' => in_array($punchIcon, $all, true) ? $punchIcon : 'cap',
                'caption'    => trim($this->asString($row['caption'] ?? '')),
            ];
            if ($one['title'] !== '' && $one['punch'] !== '' && count($ls) >= 3) {
                $out[] = $one;
            }
        }

        return $out;
    }

    /**
     * Motivation script ki jaanch: galat lipi / angrezi shabd, ank (jaankari ghus aayi), guarantee jaise daave.
     *
     * @return list<string>
     */
    protected function motivationIssues(array $script): array
    {
        $text = implode(' ', array_merge([$script['title'], $script['punch']], array_column($script['lines'], 'text')));
        $warn = [];

        preg_match_all('/[A-Za-z]{2,}/', $text, $latin);
        if ($bad = array_values(array_unique(array_merge($this->foreignWords($text), $latin[0])))) {
            $warn[] = 'Ye shabd Gujarati me nahi: ' . implode(', ', array_slice($bad, 0, 5));
        }
        if (preg_match('/[0-9૦-૯०-९]/u', $text)) {
            $warn[] = 'Script me ank hai — motivation me ank / tareekh / jaankari mat rakhiye';
        }
        if (preg_match('/ગેરંટી|ગેરેંટી|ગેરન્ટી|સો ટકા|પાક્કું સિલેક્શન|પાક્કી પસંદગી|ચોક્કસ સફળ|ચોક્કસ પસંદ|જરૂર સફળ|સફળતા નક્કી|પસંદગી નક્કી/u', $text)) {
            $warn[] = 'Guarantee jaisa daava hai (ગેરંટી / સો ટકા / સફળતા નક્કી) — hata dijiye';
        }

        return $warn;
    }
    /** Emoji / pictograph hata do — video ke text aur awaaz dono saaf rahein. */
    protected function stripPictographs(string $text): string
    {
        return preg_replace(
            '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2300}-\x{23FF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{1F1E6}-\x{1F1FF}]/u',
            '',
            $text
        ) ?? $text;
    }

    protected function prompt(string $type, string $category, int $count, string $language = 'hindi'): string
    {
        // Bhasha/script rule — StoryAiService ke saath consistent
        $lang = StoryAiService::langRule($language);

        // Har item ke saath caption ke liye hashtags — safe & relevant
        $tagRule = 'Har item ke saath "hashtags" bhi do — 6 se 10 relevant, popular hashtags '
            . '(Instagram/YouTube ke liye). SIRF SAFE hashtags — koi banned/sensitive/adult/self-harm '
            . 'wale nahi. Ek string me, space se alag, har tag # se shuru.';

        return match ($type) {
            'joke' => <<<TXT
            Tum ek mazedaar comedy writer ho. "{$category}" topic par {$count} chhote, saaf-suthre (family-friendly) jokes likho.
            {$lang}
            Har joke me ek setup aur ek punchline ho.
            Content ke hisab se 1-2 relevant emoji bhi daalo (jaise 😂🤣😅) — natural tarah se, khaaskar punchline me.
            {$tagRule}
            SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi), bilkul is format me:
            [{"text":"setup line 😅", "punchline":"punchline line 😂", "hashtags":"#jokes #comedy #hindi #funny #viral"}]
            Koi adult/offensive/political content nahi.
            TXT,
            'quote' => <<<TXT
            Tum ek prerak (motivational) lekhak ho. "{$category}" bhaav par {$count} chhote, dil chhoo lene wale original suvichar/quotes likho.
            {$lang}
            Har ek 1-2 line ka ho — powerful aur meaningful.
            Har quote me 1-2 relevant emoji daalo jo bhaav se match kare (jaise ✨🌟💪🙏🔥).
            {$tagRule}
            SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi):
            [{"text":"quote yahan ✨", "hashtags":"#suvichar #motivation #hindi #quotes #life"}]
            TXT,
            'status' => <<<TXT
            Tum ek trendy social-media writer ho. "{$category}" par {$count} chhote, catchy WhatsApp/Instagram STATUS likho.
            {$lang}
            Har status sirf 1 line (max 2 short lines) ka ho — punchy, relatable aur shareable.
            Bhaav ke hisab se 1-2 relevant emoji daalo (zyada nahi).
            {$tagRule}
            SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi):
            [{"text":"status line yahan 🔥", "hashtags":"#status #whatsappstatus #attitude #viral #trending"}]
            TXT,
            'ukhana' => <<<TXT
            Tum bachchon ke liye ukhana/paheli (riddle) likhne wale ho — "ઓળખી બતાવો" wali paramparik shaili.
            "{$category}" par {$count} chhoti, mazedaar paheliyan likho.
            {$lang}
            Har paheli ke rules:
            - 1 se 3 line ki ho, laya/tuk (rhyme) ke saath — bachcha sun kar yaad rakh le.
            - Cheez ka naam SEEDHA mat likhna — sirf uske ishaare do (rang, aawaz, kaam, jagah).
            - Jawab ek hi shabd ya do shabd ka ho, aur bilkul saaf ho — do jawab wali paheli nahi.
            - Jawab roz-marra ki cheez ho jo bachcha jaanta ho (jeebh, chaand, aankh, ghadi, aag, kitaab...).
            - "answer" me sirf jawab likho, koi wakya nahi.
            - EMOJI BILKUL NAHI — na paheli me, na jawab me. Koi bhi emoji/symbol/pictograph mat likho.
              (Emoji se jawab ka ishaara mil jaata hai aur paheli ka maza khatam ho jaata hai.)
            {$tagRule}
            SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi):
            [{"text":"paheli ki pehli line\\ndusri line", "answer":"jawab", "hashtags":"#ukhana #paheli #riddle #kids #gujarati"}]
            Koi darawni ya adult cheez nahi — sab bachchon ke layak.
            TXT,
            'fact' => <<<TXT
            Tum ek rochak-tathya (interesting facts) writer ho. "{$category}" par {$count} chaunkane wale, sacche aur verified facts likho.
            {$lang}
            Har fact 1-2 line ka ho — "Kya aap jaante hain?" style, curiosity jagane wala. Sirf accurate facts.
            Content ke hisab se 1-2 relevant emoji daalo (jaise 🤯🌍🧠🔬).
            {$tagRule}
            SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi):
            [{"text":"rochak fact yahan 🤯", "hashtags":"#facts #didyouknow #gk #amazingfacts #hindi"}]
            TXT,
            default => <<<TXT
            Tum ek behtareen shayar ho. "{$category}" bhaav/mausam par {$count} khoobsurat, original shayari likho.
            {$lang}
            Har shayari 2 se 4 line ki ho — emotional aur gehri. Har line alag ho (line breaks ke saath).
            Bhaav ke hisab se 1-2 relevant emoji bhi daalo (jaise pyaar ❤️🌹, dard 💔😢, chaand 🌙) — natural tarah se, zyada nahi.
            {$tagRule}
            SIRF ek valid JSON array return karo (koi markdown, koi backticks nahi):
            [{"text":"pehli line ❤️\ndusri line", "hashtags":"#shayari #love #hindi #ishq #viral"}]
            TXT,
        };
    }

    /* ===================================================================
     |  AI call (Gemini → Pollinations)
     * =================================================================== */

    protected function callAi(string $prompt): string
    {
        if (filled(config('services.gemini.key'))) {
            try {
                return \App\Support\WordFilter::clean($this->callGemini($prompt));
            } catch (\Throwable $e) {
                Log::warning('Studio AI: Gemini fail, Pollinations fallback', ['error' => $e->getMessage()]);
            }
        }

        // 🚫 config/word_filter.php ke shabd badlo
        return \App\Support\WordFilter::clean($this->callPollinations($prompt));
    }

    protected function callGemini(string $prompt): string
    {
        $payload = [
            'contents'         => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature'      => 1.0,
                'maxOutputTokens'  => 8192,
                'thinkingConfig'   => [
                    'thinkingBudget' => 0,
                ],
            ],
        ];

        $lastError = 'Gemini generation fail.';

        // Models config se (services.gemini.text_models) — pehla fail ho to agla
        foreach (config('services.gemini.text_models') as $model) {
            // thinkingBudget sirf 2.5 models samajhte hain — Gemini 3+ apna default use kare
            $body = $payload;
            if (! str_starts_with($model, 'gemini-2.5')) {
                unset($body['generationConfig']['thinkingConfig']);
            }
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
            $res = Http::timeout(60)
                ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->post($url, $body);

            if ($res->successful()) {
                $text = (string) $res->json('candidates.0.content.parts.0.text');
                if ($text !== '') {
                    return $text;
                }
            }

            $lastError = $res->json('error.message') ?? $lastError;
            Log::warning('Studio AI Gemini model fail', ['model' => $model, 'status' => $res->status()]);
        }

        throw new \RuntimeException($lastError);
    }

    protected function callPollinations(string $prompt): string
    {
        $url = 'https://text.pollinations.ai/' . rawurlencode($prompt);
        $status = 0;

        // openai-fast clean JSON deta hai; openai backup (mistral/llama Pollinations ne hata diye)
        foreach (['openai-fast', 'openai'] as $i => $model) {
            $res = Http::timeout(120)->get($url, ['model' => $model]);

            if ($res->successful()) {
                $body = $this->unwrapChat(trim($res->body()));
                // Reasoning/error wrapper na ho — asli usable text
                if ($body !== '' && ! preg_match('/^\{\s*"(role|reasoning|error)"/', $body)) {
                    return $body;
                }
            }

            $status = $res->status() ?: $status;
            if ($status === 429 && $i < 2) {
                sleep(3);
            }
        }

        throw new \RuntimeException(
            'AI service abhi bahut busy hai (HTTP ' . $status . '). 1-2 minute baad dobara try karein — '
            . 'ya reliable ke liye Gemini API billing enable karein.'
        );
    }

    /**
     * Pollinations kabhi plain text ke bajaye chat-object deta hai
     * ({"content":"..."} / {"choices":[...]} / reasoning wrapper) — usme se actual
     * text nikaalo.
     */
    protected function unwrapChat(string $body): string
    {
        if (! str_starts_with($body, '{')) {
            return $body;
        }
        $obj = json_decode($body, true);
        if (! is_array($obj)) {
            return $body;
        }

        foreach ([
            $obj['choices'][0]['message']['content'] ?? null,
            $obj['choices'][0]['text'] ?? null,
            $obj['content'] ?? null,
            $obj['message']['content'] ?? null,
            $obj['text'] ?? null,
            $obj['response'] ?? null,
            is_string($obj['message'] ?? null) ? $obj['message'] : null,
        ] as $p) {
            if (is_string($p) && trim($p) !== '') {
                return trim($p);
            }
        }

        return $body;
    }

    /* ===================================================================
     |  Parse — JSON array nikaalo (robust)
     * =================================================================== */

    /**
     * AI ke jawab me se JSON array nikaal kar items do. JSON invalid/truncated
     * ho to raw newlines escape karke ya lines ko items maan kar recover karta hai.
     *
     * @return list<array{text:string, punchline?:string}>
     */
    protected function parseItems(string $raw, string $type): array
    {
        $clean = preg_replace('/^```(?:json)?|```$/mi', '', trim($raw));

        // Pehla [ se aakhri ] tak (truncated ho to [ se aage sab)
        $block = null;
        if (preg_match('/\[.*\]/s', $clean, $m)) {
            $block = $m[0];
        } elseif (($p = strpos($clean, '[')) !== false) {
            $block = substr($clean, $p);
        }

        $decoded = null;
        if ($block !== null) {
            foreach ([$block, $this->repairJsonControlChars($block)] as $candidate) {
                $try = json_decode($candidate, true);
                if (is_array($try)) {
                    $decoded = $try;
                    break;
                }
            }
        }

        // JSON na mila — do line-break se alag karke items maan lo
        if (! is_array($decoded)) {
            $decoded = collect(preg_split('/\n{2,}/', $clean))
                ->map(fn ($l) => trim($l))
                ->filter()
                ->map(fn ($l) => ['text' => $l])
                ->values()
                ->all();
        }

        $items = [];
        foreach ($decoded as $row) {
            if (is_string($row)) {
                $text  = trim($row);
                $punch = null;
                $tags  = '';
                $ans   = '';
            } elseif (is_array($row)) {
                $text  = trim((string) ($row['text'] ?? $row['setup'] ?? $row['shayari'] ?? $row['quote'] ?? $row['paheli'] ?? ''));
                $punch = isset($row['punchline']) ? trim((string) $row['punchline']) : null;
                $tags  = trim((string) ($row['hashtags'] ?? ''));
                $ans   = $this->asString($row['answer'] ?? $row['jawab'] ?? $row['jawaab'] ?? '');
            } else {
                continue;
            }

            if ($text === '') {
                continue;
            }

            $item = ['text' => $text];
            if ($type === 'joke' && filled($punch)) {
                $item['punchline'] = $punch;
            }
            // Paheli me emoji jawab ka ishaara de deta hai (👅 dekh kar "jeebh"
            // saaf pata chal jaata hai). Prompt me mana kiya hua hai, par model
            // aksar phir bhi daal deta hai — isliye yahan zabardasti hata dete hain.
            if ($type === 'ukhana') {
                $item['text'] = $this->stripEmoji($item['text']);
                if (filled($ans)) {
                    // Jawab card par NAHI aata — caption me jaata hai taaki log
                    // comment me guess karein (isi se engagement aata hai).
                    $item['answer'] = $this->stripEmoji($ans);
                }
            }
            $tags = $this->withTrending($tags);
            if (filled($tags)) {
                $item['hashtags'] = $tags;
            }
            $items[] = $item;
        }

        return $items;
    }

    /**
     * Quiz JSON parse — {question, options[4], answer, reason, hashtags}.
     *
     * @return list<array{question:string, options:list<string>, answer:string, reason:string, hashtags:string}>
     */
    protected function parseQuiz(string $raw): array
    {
        $items = [];

        foreach ($this->decodeArray($raw) as $row) {
            if (! is_array($row)) {
                continue;
            }

            // Question — alag-alag models alag keys use karte hain
            $question = $this->asString(
                $row['question'] ?? $row['q'] ?? $row['prashn'] ?? $row['title'] ?? $row['ques'] ?? ''
            );

            // Options — har ek ko safely string banao (AI kabhi object/nested deta hai)
            $rawOpts = $row['options'] ?? $row['choices'] ?? $row['answers'] ?? $row['opts'] ?? [];
            $options = [];
            foreach ((array) $rawOpts as $o) {
                $s = $this->asString($o);
                if ($s !== '') {
                    $options[] = $s;
                }
            }

            if ($question === '' || count($options) < 2) {
                continue;
            }

            // Sirf pehle 4 options; answer letter A–D normalize
            $options = array_slice($options, 0, 4);
            $ans     = strtoupper($this->asString(
                $row['answer'] ?? $row['correct'] ?? $row['correct_answer'] ?? $row['ans'] ?? 'A'
            ));
            if (! preg_match('/^[A-D]$/', $ans)) {
                // number (1-4) ya option-text bhi handle karo
                if (preg_match('/^[1-4]$/', $ans)) {
                    $ans = chr(64 + (int) $ans); // 1->A
                } else {
                    $idx = array_search($ans, array_map('strtoupper', $options), true);
                    $ans = $idx !== false ? chr(65 + $idx) : 'A';
                }
            }
            // Answer index options ki range me ho
            if (ord($ans) - 65 >= count($options)) {
                $ans = 'A';
            }

            $items[] = [
                'question' => $question,
                'options'  => $options,
                'answer'   => $ans,
                'reason'   => $this->asString($row['reason'] ?? $row['explanation'] ?? $row['reasoning'] ?? ''),
                // Pixabay English me hi theek dhoondhta hai — Gujarati/Hindi sawaal
                // se kuch nahi milta, isliye AI se alag English keyword lete hain
                'image_query' => $this->asString($row['image_query'] ?? $row['imageQuery'] ?? ''),
                // Caption ki hook line (sawaal/jawab nahi — sirf dhyan kheenchne wali line)
                'caption'  => $this->asString($row['caption'] ?? $row['hook'] ?? ''),
                // Card ke upar dikhne wali chhoti hook line ("99% log galat...")
                'hook'     => $this->asString($row['hook'] ?? $row['screen_hook'] ?? ''),
                'level'    => max(0, min(3, (int) ($row['level'] ?? $row['difficulty'] ?? 0))),
                'hashtags' => $this->withQuizTags($this->asString($row['hashtags'] ?? $row['tags'] ?? '')),
            ];
        }

        return $items;
    }

    /**
     * Quiz ke hashtags — Gujarat exam + viral, isi PRIORITY order me.
     *
     * Order maayne rakhta hai: Instagram par 30 tag ki limit hai aur AI ke apne
     * tags pehle jud jaate hain, isliye list ke aakhir wale tags kat sakte hain.
     * Exam ke naam sabse pehle (wahan se sahi audience aati hai), phir viral
     * tags (reach), aur shehar ke naam aakhir me (sabse pehle katne wale).
     */
    private const QUIZ_HASHTAGS = [
        // 1) Exams — sabse targeted
        '#gpsc', '#gsssb', '#talati', '#binsachivalay', '#gujaratpolice',
        '#psi', '#constable', '#forestguard', '#tet', '#tat', '#ojas',
        // 2) Subject / prep
        '#gujaratgk', '#gkquiz', '#currentaffairs', '#competitiveexam', '#examprep',
        // 3) Viral — reach ke liye
        '#viral', '#trending', '#reels', '#explore', '#foryou', '#fyp', '#shorts',
        // 4) State / geo — jagah bache to
        '#gujarat', '#ahmedabad', '#surat', '#rajkot', '#vadodara', '#gandhinagar',
    ];

    /**
     * Quiz item ke hashtags — sirf English tags rakho aur Gujarat exam set jodo.
     * AI kabhi Gujarati lipi ke tag de deta hai; unse reach nahi milti kyunki
     * students English me hi search/follow karte hain.
     */
    protected function withQuizTags(string $tags): string
    {
        // Devanagari/Gujarati wale tags hata do
        preg_match_all('/#[\p{L}\p{N}_]+/u', trim($tags), $m);
        $kept = array_values(array_filter(
            $m[0],
            fn ($t) => ! preg_match('/[^\x00-\x7F]/', $t)
        ));

        $existing = array_map(fn ($t) => Str::lower($t), $kept);

        foreach (self::QUIZ_HASHTAGS as $tag) {
            if (count($kept) >= 30) {
                break;
            }
            if (! in_array(Str::lower($tag), $existing, true)) {
                $kept[]     = $tag;
                $existing[] = Str::lower($tag);
            }
        }

        return implode(' ', $kept);
    }

    /**
     * AI ke diye hashtags ke saath trending/viral hashtags jodo — jo pehle se
     * present nahi hain sirf wahi, aur total 30 tag (Instagram limit) ke andar.
     * Case-insensitive dedup. Tags khaali ho to bhi trending add ho jaate hain.
     */
    protected function withTrending(string $tags): string
    {
        $tags = trim($tags);

        // Pehle se maujood hashtags (case-insensitive)
        preg_match_all('/#[\p{L}\p{N}_]+/u', $tags, $m);
        $existing = array_map(fn ($h) => Str::lower($h), $m[0]);

        $toAdd = array_values(array_filter(
            self::TRENDING_HASHTAGS,
            fn ($tag) => ! in_array(Str::lower($tag), $existing, true)
        ));

        $room  = max(0, 30 - count($existing));
        $toAdd = array_slice($toAdd, 0, $room);

        if (empty($toAdd)) {
            return $tags;
        }

        return trim($tags . ' ' . implode(' ', $toAdd));
    }

    /**
     * Emoji / pictograph / symbol hata do (Devanagari-Gujarati text aur normal
     * punctuation waise hi rehte hain). Same range jo TTS bhi use karta hai.
     */
    protected function stripEmoji(string $text): string
    {
        $clean = preg_replace(
            '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2300}-\x{23FF}'
            . '\x{2190}-\x{21FF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{1F1E6}-\x{1F1FF}]/u',
            '',
            $text
        ) ?? $text;

        // Emoji hatne se bache extra space saaf karo (newlines rehne do)
        $clean = preg_replace('/[ \t]{2,}/', ' ', $clean);
        $clean = preg_replace('/[ \t]+(\R)/', '$1', $clean);

        return trim($clean) !== '' ? trim($clean) : trim($text);
    }

    /**
     * Kisi bhi AI value ko safely string banao — scalar hi, warna array me se
     * text/value nikaalo ya join karo. "Array to string conversion" se bachne ke liye.
     */
    protected function asString(mixed $v): string
    {
        if (is_scalar($v)) {
            return trim((string) $v);
        }

        if (is_array($v)) {
            // Kabhi option {"text": "..."} / {"option": "..."} jaisa aata hai
            foreach (['text', 'value', 'label', 'option', 'answer', 'title'] as $k) {
                if (isset($v[$k]) && is_scalar($v[$k])) {
                    return trim((string) $v[$k]);
                }
            }
            // Flat scalars ko jodo
            $flat = array_filter($v, 'is_scalar');

            return trim(implode(' ', array_map('strval', $flat)));
        }

        return '';
    }

    /** AI ke jawab me se items array nikaalo (repair ke saath, robust). */
    protected function decodeArray(string $raw): array
    {
        $clean = trim(preg_replace('/^```(?:json)?|```$/mi', '', trim($raw)));

        $firstBracket = strpos($clean, '[');
        $firstBrace   = strpos($clean, '{');

        // Response '[' se shuru (array) — seedha list
        if ($firstBracket !== false && ($firstBrace === false || $firstBracket < $firstBrace)) {
            if (preg_match('/\[.*\]/s', $clean, $m)) {
                foreach ([$m[0], $this->repairJsonControlChars($m[0])] as $cand) {
                    $try = json_decode($cand, true);
                    if (is_array($try) && $try !== []) {
                        return $try;
                    }
                }
            }
        }

        // Response '{' se shuru (object) — nested array ya single item
        if ($firstBrace !== false && preg_match('/\{.*\}/s', $clean, $m)) {
            foreach ([$m[0], $this->repairJsonControlChars($m[0])] as $cand) {
                $obj = json_decode($cand, true);
                if (! is_array($obj)) {
                    continue;
                }
                foreach (['questions', 'items', 'quiz', 'data', 'mcqs', 'result'] as $k) {
                    if (isset($obj[$k]) && is_array($obj[$k]) && $obj[$k] !== []) {
                        return $obj[$k];
                    }
                }
                if (isset($obj['question']) || isset($obj['text']) || isset($obj['q'])) {
                    return [$obj];
                }
            }
        }

        // Last resort — koi bhi array block
        if (preg_match('/\[.*\]/s', $clean, $m)) {
            $try = json_decode($this->repairJsonControlChars($m[0]), true);
            if (is_array($try) && $try !== []) {
                return $try;
            }
        }

        return [];
    }

    /**
     * JSON string values ke andar ke raw control-chars (newline/tab) escape karo
     * taaki json_decode fail na ho. Bytes-wise safe (UTF-8 Devanagari bytes >= 0x80).
     */
    protected function repairJsonControlChars(string $s): string
    {
        $out = '';
        $inStr = false;
        $esc = false;
        $len = strlen($s);

        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];

            if ($esc) {
                $out .= $c;
                $esc = false;
                continue;
            }
            if ($c === '\\') {
                $out .= $c;
                $esc = true;
                continue;
            }
            if ($c === '"') {
                $inStr = ! $inStr;
                $out .= $c;
                continue;
            }
            if ($inStr && $c < ' ') {
                $out .= match ($c) {
                    "\n"    => '\\n',
                    "\r"    => '\\r',
                    "\t"    => '\\t',
                    default => sprintf('\\u%04x', ord($c)),
                };
                continue;
            }
            $out .= $c;
        }

        return $out;
    }
}
