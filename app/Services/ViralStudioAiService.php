<?php

namespace App\Services;

use App\Support\GeminiClient;
use Illuminate\Support\Facades\Log;

class ViralStudioAiService
{
    /**
     * 💬 SALAH: Reader ka sawaal + expert jawab + 4 samadhan (advice column card).
     */
    /** Salah / Adult Kahani ke patr me jagah — Gujarat ke saare 34 jille (Vav-Tharad 2025 me bana). */
    public const GUJARAT_CITIES = [
        'અમદાવાદ', 'અમરેલી', 'આણંદ', 'અરવલ્લી', 'બનાસકાંઠા', 'ભરૂચ', 'ભાવનગર', 'બોટાદ', 'છોટા ઉદેપુર',
        'દાહોદ', 'ડાંગ', 'દેવભૂમિ દ્વારકા', 'ગાંધીનગર', 'ગીર સોમનાથ', 'જામનગર', 'જૂનાગઢ', 'ખેડા',
        'કચ્છ', 'મહીસાગર', 'મહેસાણા', 'મોરબી', 'નર્મદા', 'નવસારી', 'પંચમહાલ', 'પાટણ', 'પોરબંદર',
        'રાજકોટ', 'સાબરકાંઠા', 'સુરત', 'સુરેન્દ્રનગર', 'તાપી', 'વડોદરા', 'વલસાડ', 'વાવ-થરાદ',
    ];

    /** Hindi / Hinglish ke liye — Bharat ke main sheher (Gujarat sirf Gujarati page par, teerth-sthal nahi). */
    public const INDIA_CITIES = [
        'Delhi', 'Mumbai', 'Jaipur', 'Lucknow', 'Kanpur', 'Patna', 'Bhopal', 'Indore', 'Pune', 'Nagpur',
        'Kolkata', 'Hyderabad', 'Bengaluru', 'Chennai', 'Chandigarh', 'Noida', 'Gurugram',
    ];

    /**
     * Salah ke sawaal (patr) likhne ke alag-alag andaaz — har card ko alag, taaki saare ek jaise na lagein.
     * Lambai wahi rehti hai (style ke hisaab se), sirf likhne ka tareeka badalta hai.
     */
    public const SALAH_FORMATS = [
        'Classic letter: starts with a respectful greeting to the expert ("Namaste didi,"), introduces self, explains, asks for advice.',
        'Diary entry: written like a page from a personal diary ("Aaje farithi e j thayu…"), raw feelings, ends by deciding to finally ask for advice.',
        'WhatsApp-style message: short broken lines, a few emojis, "please help 🙏", natural chat language — but still a full detailed story.',
        'Starts in the middle of a scene: opens with the exact moment that hurt ("Te raate jyare te ghare aavya…"), then goes back to explain how it all started.',
        'Opens with a quote: begins with a painful / shocking line someone said to them, in quotes, then explains the story behind it.',
        'Timeline: tells it step by step with time markers ("Lagn na 6 mahina pachhi… 2 varsh pachhi… have…").',
        'Dilemma: "Ek taraf … biji taraf …" — clearly lays out two choices and why each is hard, then asks which way to go.',
        'Numbered questions: explains the situation, then lists 2-3 specific questions (1. … 2. … 3. …).',
        'Unsent letter: first addresses the other person directly ("Priya pati, kadach tame aa kyarey nahi vancho…"), then turns to the expert for advice.',
        'Self-intro first: "Hu 34 varsh ni gruhini chhu, 2 balako ni maa…" — background and daily routine first, then the problem that broke the routine.',
        'Secret confession: "Aa vaat me aaj sudhi koine nathi kahi…" — whispering tone, the hidden truth revealed slowly.',
        'Asking on behalf of someone: "Aa mari sakhi / bhai ni vaat chhe…" — tells a close friend or sibling story with worry, and asks how to help them.',
    ];

    /** Bhasha ke hisaab se shahar: Gujarati = Gujarat, Hindi/Hinglish = poora Bharat. */
    protected function citiesFor(string $language, int $count)
    {
        // Cards sheharon se zyaada hon to dobara shuffle karke aage jodo — par lagaatar do card me same sheher nahi
        $list = $language === 'gujarati' ? self::GUJARAT_CITIES : self::INDIA_CITIES;
        $out = [];
        while (count($out) < max(1, $count)) {
            $batch = collect($list)->shuffle()->values()->all();
            if ($out && $batch[0] === end($out) && count($batch) > 1) {
                [$batch[0], $batch[1]] = [$batch[1], $batch[0]];
            }
            $out = array_merge($out, $batch);
        }

        return collect(array_slice($out, 0, max(1, $count)));
    }

    public function generateSalah(int $count = 3, string $language = 'gujarati', string $category = 'Parenting', string $topic = '', string $style = 'normal', int $parts = 1): array
    {
        $langPrompt = $this->langPrompt($language);
        $category = trim($category);
        // Category khaali = sirf topic par (topic hi poora vishay hai)
        if ($category === '') {
            $category = $topic !== '' ? "Whatever fits the topic \"{$topic}\" — stay strictly on this topic" : 'Parenting';
        }
        $topicLine = $topic !== '' ? "Specific topic: {$topic}. Every card must be about this topic (different angles)." : 'Pick a different, common real-life problem for each card.';

        // confession = lambi, dil kholkar likhi kahani (age, sheher, kya hua, kya mehsoos hua) + chhota jawab
        if ($style === 'kahani') {
            return $parts > 1
                ? $this->generateKahaniSeries($count, $langPrompt, $category, $topic, $language, min(3, $parts))
                : $this->generateKahaniCards($count, $langPrompt, $category, $topic, $language);
        }

        $guj = $language === 'gujarati'; // Gujarati = Gujarat ke udaharan, warna poore Bharat ke

        [$questionRule, $askerRule, $answerRule, $solutionsRule, $limit] = $style === 'confession'
            ? [
                '110-140 words, a heartfelt first-person confession told like a story: age, city, living situation, why life felt empty, then HOW THE CLOSENESS BETWEEN THE TWO GREW, step by step (use 5-6 of these steps in order, always including the touch, the hug and the kiss, with small real details): first casual talk → late-night chats / calls that became a habit → sharing secrets and feeling understood → first touch (hand held a moment too long, fingers brushing, his hand on her shoulder / waist, her hair tucked behind her ear) → a hug that did not end (racing heartbeat, warm breath on the neck, perfume that stayed on the clothes) → the first kiss (forehead, cheek, then lips — only mentioned in one short line, never described) → the excitement / utejana she could not control (trembling hands, heat in the cheeks, not wanting to stop, sleepless nights replaying it) → meeting alone (a closed door, rain, an empty house, a hotel lobby) → the night is NOT described, only the next-morning aftermath (bindi on his pillow, bangles near the bed, his shirt on the chair, a broken bangle, a missed call at 2 a.m., silence and secret smiles at breakfast). Then the feelings (guilt, longing, fear of being caught, confusion), and end asking "what should I do?". Follow the writing FORMAT given for that card. Bold, sensual, gossip-worthy and emotionally honest, so an adult reader understands everything — but never explicit.',
                'First name + city (e.g. ' . ($guj ? '"રિયા, અમદાવાદ"' : '"Riya, Jaipur"') . ').',
                '30-45 words: name the psychology behind the feeling (e.g. validation craving, loneliness, emotional dependence) without judging.',
                'Array of exactly 1 object {"heading": 3-6 word step title, "text": 20-30 word explanation} — the single most important step.',
                230,
            ]
            : [
                '55-80 words, first person, realistic detail, ends asking for advice. Follow the writing FORMAT given for that card.',
                'Short anonymous signature: who + city (e.g. ' . ($guj ? '"એક ચિંતિત માતા, વડોદરા"' : '"a worried mother, Lucknow"') . ').',
                '35-50 words: validate the feeling, explain the reason simply.',
                'Array of exactly 1 object {"heading": 3-7 word bold step title, "text": 15-25 word explanation} — the single most important step.',
                190,
            ];

        // Har card ka alag sheher — Gujarati: poore Gujarat se, Hindi/Hinglish: poore Bharat se
        $cities   = $this->citiesFor($language, $count);
        // Har card ka alag likhne ka andaaz (letter / diary / WhatsApp / timeline …)
        $formats = collect(self::SALAH_FORMATS)->shuffle()->take(max(1, $count))->values();
        $formatLine = 'Writing FORMAT of the reader letter (`question`) — a DIFFERENT one for each card, in this order: '
            . $formats->map(fn ($x, $i) => 'card ' . ($i + 1) . ' = ' . $x)->implode(' | ')
            . '. Translate any example phrases into the output language.';

        $cityLine = 'Cities for `asker` (use them in this order, one per card; write the name in the output language/script): '
            . $cities->map(fn ($c, $i) => 'card ' . ($i + 1) . ' = ' . $c)->implode(', ')
            . '. Use the same city inside the letter (`question`) where a city is mentioned. '
            . ($guj ? 'Use exactly the city given for each card.' : 'Use exactly the city given for each card, and do not use Gujarat as the setting.');

        $audience = $guj ? 'Gujarati' : 'Indian (Hindi-speaking, from all over India)';

        // Confession: adult mood, par Instagram / Facebook ke niyam ke andar (post hate nahi, reach kam na ho)
        $platformRule = $style === 'confession' ? <<<RULE

Instagram / Facebook safety (very important — the post must never be removed or down-ranked):
- Hug, holding hands, touch on hand / shoulder / waist / hair, a kiss (forehead, cheek, lips) and the excitement felt (heartbeat, breath, trembling, blushing) MAY be written — always both adults, always mutual and willing. Keep each in one short suggestive line.
- Never describe private body parts, chest / figure, undressing, a long kiss, what happened on the bed or any sexual act — cut to the next morning instead.
- Never use these words or their translations anywhere (title, letter, caption, hashtags): sex, sexy, sexual, nude, naked, bed scene, physical relation, hookup, one night stand, porn, 18+, adult, xxx, affair, cheating, extramarital. Use soft words instead: "nazdeekiyan", "woh raat", "had paar ho gayi", "bhool", "ek galti", "sambandh aage badh gaya".
- No minors, no force or lack of consent, no alcohol/drug as the reason, no violence, no revenge, no real names of famous people.
- `caption` and `hashtags` stay clean and family-safe (emotional / relationship advice tone) — the bold part is only inside the card text.
RULE : '';

        $prompt = <<<PROMPT
You write a popular "reader asks, expert answers" advice column that is posted as Instagram Reels text cards.
Generate {$count} cards in {$langPrompt}.
Category: {$category}.
{$topicLine}
{$cityLine}
{$formatLine}

Tone & safety:
- Warm, respectful, practical — like a trusted elder sister / family counsellor. Relatable to {$audience} families.
- Sensitive topics (health, puberty, marriage, mental health) must be handled tastefully and non-explicitly.
- For health / medical / legal issues, never diagnose or prescribe medicine — recommend consulting a doctor or professional as one of the steps.
- No shaming, no superstition, no fear-mongering.
- Never mention, recommend or name any app, Telegram/WhatsApp bot, website, social media handle or brand — advice must point to real-life solutions (family, friends, hobbies, counsellor).
- Characters are always adults unless the category is about children/parenting; never describe minors in any romantic or sexual context.
{$platformRule}

Fields (all text in {$langPrompt}):
- `title`: Headline, 10-22 words, emotional and curiosity-driven, describes the situation (no quotes around it).
- `question`: The reader's letter, {$questionRule}
- `asker`: {$askerRule}
- `answer`: Empathetic expert reply, {$answerRule}
- `solutions`: {$solutionsRule}
- `takeaway`: One closing line of wisdom, 15-25 words.
- `cta_question`: One strong opinion/debate question asking viewers what they would do in comments, 10-20 words (e.g. "Aap is sthiti me kya karte?" or "Kaun sahi hai — pati ya patni?").
- `caption`: Instagram/Facebook caption, 2-4 short lines, max 3 emojis. LINE 1 = the situation hook (6-12 words). Middle: 1 short empathy line. LAST line = warm question inviting viewers to share their advice in comments + mention following the page for daily advice (avoid robotic spam like "comment YES").
- `hashtags`: 3-5 specific, relevant hashtags in one string (the topic + the language, e.g. #relationshipadvice #gujaratistory) — no generic tags like #viral #trending #fyp.

Keep total text per card under ~{$limit} words so it fits on one 9:16 card.

Return ONLY a raw JSON array of objects with keys: `title`, `question`, `asker`, `answer`, `solutions`, `takeaway`, `cta_question`, `caption`, `hashtags`.
PROMPT;

        return $this->callGeminiJson($prompt, 90);
    }

    /** Adult Kahani ke likhne ke niyam (1 card aur 2-3 card dono me same): asli jeevan, mood, sakht seemayein. */
    protected function kahaniRules(string $life): string
    {
        return <<<RULES
How to make it feel REAL:
- {$life}, common first names, ages 22-40, small concrete details (chai, rain, phone notification, saree, scooter).
- Show feelings through small moments and dialogue: nervous hands, a long glance, heartbeat, hesitation, a whispered line.
- Clear arc: hook in the first line → build-up of attraction/tension → the key moment → an ending (sweet, painful or a twist) that stays with the reader.

Make it BOLD, ROMANTIC and full of MOOD (the most sensual version that is still non-explicit):
- Describe how she looks, sensually but tastefully: her figure (curves, slim waist, the way the saree / kurti / wet dupatta drapes her body), long open hair, kajal eyes, soft lips, glowing skin, her perfume, her walk, the bangles and anklets. One or two lines about him too (broad shoulders, his cologne, strong hands).
- Build desire slowly: lingering eye contact, quickened breath, racing heartbeat, fingers brushing, a hand resting on her waist a moment too long, a whisper near the ear, goosebumps, the silence before the first move.
- The intimate scene is THE moment — write it slowly, step by step, with sensory detail (breath, warmth, touch, scent, sound of rain, dim light):
  first a soft kiss on the forehead or cheek → a long, deep kiss on the lips → kisses on her neck, behind the ear, on the shoulder → his hands on her waist, back and hair, her fingers in his hair, bodies pressed close in an embrace → her shy smile, closed eyes, trembling voice.
- Use warm, mood-setting words in the output language (e.g. Gujarati: "ધબકારા", "શ્વાસ", "સ્પર્શ", "ગરમાવો", "ધ્રુજારી", "નજીક", "આલિંગન", "હોઠ", "ગરદન" …).
- Flirty, teasing dialogue: playful lines, a whispered dare ("aaje raate jaldi na jata…"), a shy "na" that sounds like "ha", a name said softly.
- Stretch the tension: almost-kisses, an interruption (phone ringing, a knock, footsteps), stolen glances in a crowd, the fear of getting caught.
- Title and first line must be a daring, curiosity-driven hook (forbidden, secret, "that night…", "pati na mitra e e raate…").
- End right at the peak with a strong cut-away ("darwajo bandh thayo…", "light bujhai gai…", "e raate badhi maryadao tooti gai — baaki fakt e banne jaane chhe").
- THE AFTERMATH TELLS WHAT HAPPENED (this is the most important trick): never describe the night itself — instead, right after the cut-away, jump to the next morning / a few hours later and let 2-3 small, innocent-looking details make it unmistakable to an adult reader that they spent the night together. Examples of the style (vary them, invent new ones): her red bindi stuck on his pillow; her bangles scattered near the bed; his shirt on the chair and her dupatta on the window; the sound of the shower and her cheeks still red; she wears his shirt to make tea; both silent at breakfast, smiling into their cups; a missed call from the husband / wife at 2 a.m.; the rain stopped, but neither slept. Then the feeling: a secret smile, guilt, "e khotu hatu… pan farithi joie chhe", or the fear that someone will find out.

Hard limits (strict — posted on Instagram/Facebook):
- All characters are adults (22+). Consent is clear and mutual.
- Kisses on lips / neck / shoulder and touching the waist, back, hair and hands are fine. Never describe sexual acts, nudity, undressing, breasts/nipples or private body parts — not directly, not with euphemisms, slang or coded words. Everything beyond the kiss and embrace happens off-page (cut-away).
- No vulgar words. Affairs can be daring but show honest feelings (temptation, guilt, consequence).
RULES;
    }

    /**
     * 💕 1-CARD KAHANI: ek hi 9:16 card me poori romantic / affair / pehli-raat wali kahani.
     * Intimacy sirf ishaare me (kiss/aalingan tak, phir fade-to-black) — IG/FB par chalne layak.
     */
    protected function generateKahaniCards(int $count, string $langPrompt, string $category, string $topic, string $language = 'gujarati'): array
    {
        $topicLine = $topic !== '' ? "Specific topic: {$topic}. Every card must be a different story on this topic." : 'Each card must be a completely different situation and couple.';

        $cities   = $this->citiesFor($language, $count);
        $guj      = $language === 'gujarati';
        // Gujarati page = Gujarati jeevan; Hindi/Hinglish = poore Bharat ka (Gujarat nahi)
        $page     = $guj ? 'a Gujarati' : 'a Hindi (pan-India)';
        $life     = $guj
            ? 'Ordinary middle-class Gujarati life: real places (society, office, college canteen, bus stand, garba ground, monsoon evening)'
            : 'Ordinary middle-class Indian life anywhere in India except Gujarat: real places (mohalla / society, office, college canteen, railway station, local mela, terrace, monsoon evening)';
        $cityLine = 'Cities (one per card, in this order, written in the output language/script): '
            . $cities->map(fn ($c, $i) => 'card ' . ($i + 1) . ' = ' . $c)->implode(', ') . '.';

        $rules    = $this->kahaniRules($life);

        $prompt = <<<PROMPT
You write viral one-card romantic short stories ("sachchi ghatna se prerit") for {$page} Instagram/Facebook page.
Each story must be COMPLETE on a single 9:16 text card. Generate {$count} cards in {$langPrompt}.
Theme / category: {$category}.
{$topicLine}
{$cityLine}

{$rules}
Fields (all text in {$langPrompt}):
- `title`: 6-10 word curiosity hook headline (no quotes) — short, it must fit in 2 lines.
- `story`: the full story, 185-205 words (count them — it must fill exactly one card at a large font; never more than 210), 5-6 short paragraphs separated by \\n\\n, with 2-3 lines of dialogue (whispered, teasing, shy). Keep every sentence rich — fewer words, more mood.
- Write every word only in the output language's own script — never mix letters from another script inside a word.
- `asker`: "— first name, city" style signature of the narrator or the couple.
- `takeaway`: one closing line (12-22 words) — a feeling, lesson or twist.
- `cta_question`: question for comments, 10-20 words.
- `caption`: 2-4 short lines, max 3 emojis. LINE 1 = what the story is about in plain words with a hook (6-12 words) so Facebook understands the topic. Then a genuine question for the comments. Last line: "(Kaalpanik kahani)" in the output language. Never ask people to like, share, tag, follow or "comment YES" (Meta treats that as engagement bait and cuts reach).
- `hashtags`: 3-5 specific, relevant hashtags in one string (the topic + the language, e.g. #relationshipadvice #gujaratistory) — no generic tags like #viral #trending #fyp.

Return ONLY a raw JSON array of objects with keys: `title`, `story`, `asker`, `takeaway`, `cta_question`, `caption`, `hashtags`.
PROMPT;

        $items = $this->callGeminiJson($prompt, 90);

        // AI kabhi Gujarati shabd ke beech doosri lipi ke akshar daal deta hai ("દુ७७ો", "ક॔ઁઈ") — card par
        // ajeeb dikhte hain. Gujarati kahani me Devanagari / Hebrew / Arabic wagairah ke akshar hatao.
        if (str_contains($langPrompt, 'Gujarati')) {
            array_walk_recursive($items, function (&$v) {
                if (is_string($v)) {
                    $v = preg_replace('/[\p{Devanagari}\p{Hebrew}\p{Arabic}\p{Bengali}\p{Gurmukhi}\p{Tamil}\p{Telugu}]+/u', '', $v) ?? $v;
                }
            });
        }

        return array_map(fn ($item) => is_array($item) ? $item + ['style' => 'kahani'] : $item, $items);
    }

    /**
     * 📚 2-3 CARD KAHANI: ek kahani {$parts} card me (har card = ek bhaag). Pehle bhaag cliffhanger par
     * rukte hain — card par "aage padhne ke liye follow karo" view banata hai. Auto-post bhaag kram me bhejta hai.
     * Return: [{title, parts:[bhaag1, bhaag2, …], caption, hashtags, …}, …]
     */
    protected function generateKahaniSeries(int $count, string $langPrompt, string $category, string $topic, string $language, int $parts): array
    {
        $topicLine = $topic !== '' ? "Specific topic: {$topic}. Every story must be a different story on this topic." : 'Each story must be a completely different situation and couple.';

        $cities = $this->citiesFor($language, $count);
        $guj    = $language === 'gujarati';
        $page   = $guj ? 'a Gujarati' : 'a Hindi (pan-India)';
        $life   = $guj
            ? 'Ordinary middle-class Gujarati life: real places (society, office, college canteen, bus stand, garba ground, monsoon evening)'
            : 'Ordinary middle-class Indian life anywhere in India except Gujarat: real places (mohalla / society, office, college canteen, railway station, local mela, terrace, monsoon evening)';
        $cityLine = 'Cities (one per story, in this order, written in the output language/script): '
            . $cities->map(fn ($c, $i) => 'story ' . ($i + 1) . ' = ' . $c)->implode(', ') . '.';
        $rules = $this->kahaniRules($life);

        $plan = $parts === 2
            ? "Part 1 = hook, the characters, the place and growing attraction — STOP at a tense, unfinished moment (a knock, a touch, a whispered question) so readers want part 2.\n  Part 2 = the key intimate moment (as allowed below), the cut-away, then the next-morning AFTERMATH details that tell what happened, and the twist / feeling ending."
            : "Part 1 = hook, the characters, the place and the first spark — STOP at a curious, unfinished moment.\n  Part 2 = attraction grows, tension and temptation build — STOP right before the key moment (cliffhanger).\n  Part 3 = the key intimate moment (as allowed below), the cut-away, then the next-morning AFTERMATH details that tell what happened, and the twist / feeling ending.";

        $timeout = min(240, 90 + $count * $parts * 15);

        $prompt = <<<PROMPT
You write viral romantic short stories ("sachchi ghatna se prerit") for {$page} Instagram/Facebook page.
Each story is told in EXACTLY {$parts} parts; each part fills ONE 9:16 text card and is posted as a separate post.
Generate {$count} stories in {$langPrompt}.
Theme / category: {$category}.
{$topicLine}
{$cityLine}

Story plan:
  {$plan}
- Every part except the last must END on a cliffhanger line that makes the reader desperate for the next part. Do NOT write "follow" / "next part" / "to be continued" yourself — the card adds that.
- Each part must make sense on its own for a new reader: start parts 2+ with one short line recalling what happened (names included).

{$rules}
Fields (all text in {$langPrompt}):
- `title`: 6-10 word curiosity hook headline for the whole story (no quotes) — short, it must fit in 2 lines.
- `parts`: array of EXACTLY {$parts} strings. Each part 165-185 words (count them — it must fill one card at a large font; never more than 190), 4-5 short paragraphs separated by \\n\\n, with 1-2 lines of dialogue.
- Write every word only in the output language's own script — never mix letters from another script inside a word.
- `asker`: "— first name, city" style signature of the narrator or the couple.
- `takeaway`: one closing line (12-22 words) — a feeling, lesson or twist.
- `cta_question`: question for comments, 10-20 words.
- `caption`: 2-4 short lines, max 3 emojis. LINE 1 = what the story is about in plain words with a hook (6-12 words) so Facebook understands the topic. Then a genuine question for the comments. Last line: "(Kaalpanik kahani)" in the output language. Never ask people to like, share, tag, follow or "comment YES" (Meta treats that as engagement bait and cuts reach).
- `hashtags`: 3-5 specific, relevant hashtags in one string (the topic + the language, e.g. #relationshipadvice #gujaratistory) — no generic tags like #viral #trending #fyp.

Return ONLY a raw JSON array of objects with keys: `title`, `parts`, `asker`, `takeaway`, `cta_question`, `caption`, `hashtags`.
PROMPT;

        $items = $this->callGeminiJson($prompt, $timeout);

        if (str_contains($langPrompt, 'Gujarati')) {
            array_walk_recursive($items, function (&$v) {
                if (is_string($v)) {
                    $v = preg_replace('/[\p{Devanagari}\p{Hebrew}\p{Arabic}\p{Bengali}\p{Gurmukhi}\p{Tamil}\p{Telugu}]+/u', '', $v) ?? $v;
                }
            });
        }

        // Bhaag kam/zyada aaye to bhi sahi: khaali hatao, zyada ho to aakhri me jodo
        return array_values(array_filter(array_map(function ($item) use ($parts) {
            if (! is_array($item)) {
                return null;
            }
            $list = array_values(array_filter(array_map(fn ($p) => trim((string) $p), (array) ($item['parts'] ?? [])), 'strlen'));
            if (! $list && filled($item['story'] ?? null)) {
                $list = [trim((string) $item['story'])];
            }
            if (count($list) > $parts) {
                $list = array_merge(array_slice($list, 0, $parts - 1), [implode("\n\n", array_slice($list, $parts - 1))]);
            }

            return $list ? ['parts' => $list, 'style' => 'kahani'] + $item : null;
        }, $items)));
    }

    /**
     * 🔯 RASHIFAL: Ek din ka 12 rashi ka bhavishya (Mesh → Meen, isi kram me).
     */
    /**
     * 🪔 Festival rashifal — key => [English naam (AI ke liye), extra rule].
     * 'navu_varsh' = poore Gujarati naye saal (Vikram Samvat) ka varshik rashifal.
     */
    public const RASHIFAL_FESTIVALS = [
        'dhanteras'    => ['Dhanteras', 'Weave Dhanteras naturally into each sign (what is auspicious to buy — gold, silver, utensils, a new item — Lakshmi-Kuber blessings, money matters).'],
        'kali_chaudas' => ['Kali Chaudas (Narak Chaturdashi)', 'Weave Kali Chaudas naturally (removing negativity, cleaning the home, self-care, protection prayers). Keep it positive, no fear.'],
        'diwali'       => ['Diwali (Lakshmi Puja)', 'Weave Diwali naturally into each sign (Lakshmi puja, diyas, family, sweets, money and new beginnings). Festive, joyful tone; start the prediction with a short Diwali wish.'],
        'navu_varsh'   => ['Gujarati New Year (Bestu Varas, Vikram Samvat 2083)', 'This is a YEARLY horoscope for the whole new Vikram Samvat year, not one day: describe how the full year will go (best months, money, family, career). Start with a short "Saal Mubarak / Nutan Varshabhinandan" style wish. lucky_number and lucky_color are for the whole year.'],
        'bhai_beej'    => ['Bhai Beej', 'Weave Bhai Beej naturally (brother-sister bond, gifts, family love) into each sign.'],
        'labh_pancham' => ['Labh Pancham', 'Weave Labh Pancham naturally (starting business/shop again after Diwali, new account books, profit, Saraswati and Lakshmi blessings).'],
        'dev_diwali'   => ['Dev Diwali (Kartik Purnima)', 'Weave Dev Diwali / Kartik Purnima naturally (diyas, holy dip, charity, devotion) into each sign.'],
    ];

    public function generateRashifal(string $date, string $language = 'gujarati', string $festival = '', ?int $moonIdx = null): array
    {
        $langPrompt = $this->langPrompt($language);
        $day = \Illuminate\Support\Carbon::parse($date)->locale('en')->isoFormat('dddd, D MMMM YYYY');

        [$festName, $festRule] = self::RASHIFAL_FESTIVALS[$festival] ?? [null, null];
        $festLine = $festName ? "\nFESTIVAL SPECIAL: {$day} is {$festName}. {$festRule}\n" : '';

        // 🌙 Chandra gochar (ganit se) — card par badge bhi isi se lagta hai, bhavishya usse mel khaye
        $signs = ['Mesh', 'Vrishabh', 'Mithun', 'Kark', 'Simha', 'Kanya', 'Tula', 'Vrishchik', 'Dhanu', 'Makar', 'Kumbh', 'Meen'];
        if ($moonIdx !== null && $festival !== 'navu_varsh' && isset($signs[$moonIdx])) {
            $moon  = $signs[$moonIdx];
            $eighth = $signs[($moonIdx + 5) % 12]; // jiske liye Chandra 8th bhaav me hai
            $festLine .= "\nASTRO FACT: Today the Moon transits {$moon}. For {$moon}: Moon in their own sign — emotions and intuition are strong, mention it gently. "
                . "For {$eighth}: Chandrashtama (Moon in 8th) — advise patience and avoiding big decisions today, in a calm, non-scary way; its rating is at most 3.\n";
        }

        $prompt = <<<PROMPT
You are a popular, positive daily horoscope (rashifal) writer for Gujarati/Hindi Instagram audiences.
Write the horoscope for {$day} for all 12 Vedic moon signs, in {$langPrompt}.
{$festLine}

Rules:
- Exactly 12 objects, in this exact order: Mesh, Vrishabh, Mithun, Kark, Simha, Kanya, Tula, Vrishchik, Dhanu, Makar, Kumbh, Meen.
- Each sign must feel different (do not repeat the same sentences). Practical, hopeful, relatable daily-life tone.
- No fear-mongering, no death/accident/disease predictions, no paid remedies, no gemstone selling, no superstition that harms anyone.
- `rashi`: the English key exactly as in the list above.
- `prediction`: 35-50 words — overall day, one opportunity and one thing to be careful about.
- `love`, `career`, `health`: 8-15 words each.
- `lucky_number`: one number 1-9 (as string). `lucky_color`: one colour name in {$langPrompt}.
- `caption`: 1-2 short lines, max 2 emojis. LINE 1 = "<rashi name in the output language> rashi — today's rashifal" plus the day's main theme in a few words (so Facebook understands the topic). Line 2 (optional) = a genuine question for the comments about their day. Never ask people to like, share, tag, follow or "comment YES" (Meta treats that as engagement bait and cuts reach).
- `hashtags`: 3-5 hashtags: the rashi name, #rashifal and one language tag (e.g. #gujaratirashifal / #aajkarashifal) — no #viral/#trending.
- `short`: ONE punchy line for a YouTube Short, 8-14 words, the day's main message (no emoji).
- `rating`: how good the day is, integer 1-5. Vary it honestly across signs: exactly 3 signs get 5, the rest 2-4 (never 1).
- `love_score`, `career_score`, `health_score`: integers 3-10, matching the tone of `love`/`career`/`health` and the rating (shown as % meters).
- `do`: one thing to DO today, 4-9 words. `dont`: one thing to AVOID today, 4-9 words.
- `upay`: one FREE, simple remedy, 5-12 words (a short prayer, feeding animals/birds, small charity, wearing a colour). Never anything to buy, gemstones or paid puja.

Return ONLY a raw JSON array of 12 objects with keys: `rashi`, `prediction`, `love`, `career`, `health`, `lucky_number`, `lucky_color`, `caption`, `hashtags`, `short`, `rating`, `love_score`, `career_score`, `health_score`, `do`, `dont`, `upay`.
PROMPT;

        $items = $this->callGeminiJson($prompt, 120);

        // 🇮🇳 Hindi ka rashi video alag engine se banta hai (rashifal/_hindi_engine) — uski apni 4 line alag, chhoti call se.
        // Upar wala prompt har bhasha ke liye jaisa tha waisa hi: pehle hi ~80 sec leta hai, usme aur jodne se 120 sec ki seema paas aa jaati thi.
        return $language === 'hindi'
            ? $this->addHindiVideoLines($items, $date, $festival !== 'navu_varsh' ? $moonIdx : null, $signs)
            : $items;
    }

    /**
     * Roz ke Hindi rashi video ka kram-ank: tareekh + rashi (0–11). Isi se video ka design aur hook ka andaaz tay hota hai.
     * View me yahi hisaab: rashifal/_hindi_engine → serial() — dono ek jaise rahein.
     */
    public static function rashiVideoSerial(string $date, int $rashi): int
    {
        $from = \Illuminate\Support\Carbon::parse('2026-01-01')->startOfDay();
        $days = (int) round($from->diffInDays(\Illuminate\Support\Carbon::parse($date)->startOfDay(), false));

        return max(0, $days) * 12 + $rashi;
    }

    /**
     * Hindi rashi video ki apni lines — hook (pehli line), money, warning, aur Chandra pata ho to grah — 12 rashi ek chhoti (lite) call me.
     * Har rashi ka hook us andaaz me jo us video ke hook ke drishya se mel khata hai (Long Rashifal wale 6 andaaz), aur us rashi ke
     * likhe ja chuke bhavishya se mel khata hua.
     * Call fail ho to items waise hi lautte hain: video purani lines se ban jaati hai (hook = `short`, saavdhani = `dont`) —
     * rashifal banna kabhi nahi rukta.
     */
    protected function addHindiVideoLines(array $items, string $date, ?int $moonIdx, array $signs): array
    {
        $key = fn ($v) => strtolower((string) preg_replace('/[^a-z]/i', '', (string) $v));
        $keys = array_map($key, $signs);
        // Item rashi key se dhoondho (AI ne kram badal diya ho to bhi); key na mile aur poori 12 hon to kram se
        $at = [];
        foreach ($items as $n => $item) {
            if (is_array($item)) {
                $at[$key($item['rashi'] ?? '')] = $n;
            }
        }
        $index = fn (int $i) => $at[$keys[$i] ?? ''] ?? (count($items) === 12 && isset($items[$i]) && is_array($items[$i]) ? $i : null);

        try {
            $readings = array_map(fn ($i) => ($n = $index($i)) !== null ? (string) ($items[$n]['prediction'] ?? '') : '', array_keys($signs));
            // Lite model pehle (12 rashi ~10 sec); sirf 4 model tak — ye call atke to rashifal ko der tak na roke
            $models = array_slice(array_values(array_unique(array_merge(['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite-preview'], (array) config('services.gemini.text_models')))), 0, 4);
            $res = GeminiClient::generateContent($models, [
                'contents'         => [['parts' => [['text' => self::hindiVideoPrompt($date, $moonIdx, $signs, $readings)]]]],
                'generationConfig' => ['temperature' => 0.8, 'thinkingConfig' => ['thinkingBudget' => 0], 'responseMimeType' => 'application/json', 'maxOutputTokens' => 8192],
            ], 45, ['accept' => fn ($r) => is_array(self::decodeAiJson((string) $r->json('candidates.0.content.parts.0.text')))]);
            $lines = self::decodeAiJson((string) $res->json('candidates.0.content.parts.0.text')) ?: [];
            if (! array_is_list($lines)) {   // {"signs": [...]} jaisa lapeta hua jawab
                $lines = collect($lines)->first(fn ($v) => is_array($v) && array_is_list($v)) ?? [];
            }
        } catch (\Throwable $e) {
            Log::warning('Hindi rashi video ki lines nahi bani — video purani lines se banegi', ['date' => $date, 'error' => $e->getMessage()]);

            return $items;
        }

        foreach (array_values(array_filter($lines, 'is_array')) as $pos => $line) {
            $i = array_search($key($line['rashi'] ?? ''), $keys, true);
            $n = $index($i === false ? $pos : $i);
            if ($n === null) {
                continue;
            }
            foreach (['hook', 'grah', 'money', 'warning'] as $field) {
                $text = trim((string) preg_replace('/\s+/u', ' ', (string) ($line[$field] ?? '')));
                if ($text !== '' && ($field !== 'grah' || $moonIdx !== null)) {
                    $items[$n][$field] = \App\Support\WordFilter::cleanLocal($text);
                }
            }
        }

        return $items;
    }

    /** addHindiVideoLines() ka prompt. $readings = har rashi ka likha ja chuka bhavishya (kram Mesh → Meen). */
    public static function hindiVideoPrompt(string $date, ?int $moonIdx, array $signs, array $readings = []): string
    {
        $day  = \Illuminate\Support\Carbon::parse($date)->locale('en')->isoFormat('dddd, D MMMM YYYY');
        $moon = $moonIdx !== null && isset($signs[$moonIdx]) ? $signs[$moonIdx] : null;

        $grah = $moon
            ? "\n- `grah`: ONE sentence of 9-13 words, in plain words: the Moon is in {$moon} today (name the sign in Hindi), which house that is for this sign (given below) and what that means for the day. Mention no other planet."
            : '';
        $rows = '';
        foreach ($signs as $i => $sign) {
            $style   = RashifalLongAiService::HOOK_STYLES[RashifalLongAiService::hookIndex(self::rashiVideoSerial($date, $i))];
            $house   = $moon ? ' the Moon is in house ' . (($moonIdx - $i + 12) % 12 + 1) . ';' : '';
            $reading = trim((string) ($readings[$i] ?? ''));
            $rows .= "\n" . ($i + 1) . ". {$sign}:{$house} hook style = {$style}" . ($reading !== '' ? "\n   reading: {$reading}" : '');
        }
        $keys = '`rashi`, `hook`, ' . ($moon ? '`grah`, ' : '') . '`money`, `warning`';

        return <<<PROMPT
You write the spoken lines of 12 short horoscope videos (one per Vedic moon sign) for {$day}, in Hindi (हिंदी).
Each sign's reading for the day is already written (given below). Your lines must agree with it and never contradict it.

For every sign write:
- `hook`: the FIRST line of the video: ONE short, punchy sentence of 7-11 words, spoken straight to the listener and containing the sign's name in Hindi. It must make them stop scrolling: follow the hook style given for that sign. It FAILS if it greets, gives the date, lists topics ("work, money, family") or explains the Moon. Never threaten, frighten or guarantee anything.{$grah}
- `money`: ONE sentence of 8-12 words about money today: income, spending or lending. Never promise profit, lottery or share-market gains.
- `warning`: ONE sentence of 7-11 words: the one situation today that needs patience, and how to handle it calmly. Never frightening.

The word counts are HARD limits: these lines are spoken in a 40-second video, so count the words of every line and shorten any line that is over (a 15-word hook FAILS).
Every sign must sound different: never reuse a sentence pattern or an opening across signs. No emoji. No paid remedies, gemstones or fear.

The 12 signs, in this order:{$rows}

Return ONLY a raw JSON array of 12 objects with keys: {$keys}. `rashi` = the English key exactly as written above.
PROMPT;
    }

    /**
     * 📸 RASHIFAL POST (alag Instagram account ka 2 carousel, 6+6 slide) — reel wale rashifal se
     * JAAN-BUJHKAR alag likhawat: magazine jaisa paragraph, hook heading, alag angle.
     * Reel ka text kabhi yahan nahi aata (alag AI call), taaki dono account ek jaise na lagein.
     *
     * $part = 0|1|2 → sirf 4 rashi (Mesh–Kark / Simha–Vrishchik / Dhanu–Meen); null = poori 12.
     * Lite model se poori 12 ~12 sec me aa jaati hain (page ek hi call karta hai); hisse (part) zaroorat par.
     * caption_a + hashtags hissa 0 me, caption_b hissa 2 me aata hai.
     *
     * @return array{slides: list<array>, caption_a: string, caption_b: string, hashtags: string}
     */
    public function generateRashifalPost(string $date, string $language = 'gujarati', ?int $moonIdx = null, ?int $part = null): array
    {
        $langPrompt = $this->langPrompt($language);
        $c   = \Illuminate\Support\Carbon::parse($date)->locale('en');
        $day = $c->isoFormat('dddd, D MMMM YYYY');
        // Vaar ke devta — slide ki bhakti line isi se (Somvar Mahadev, Mangal Hanumanji…)
        $deity = ['Surya Dev', 'Mahadev (Shiv)', 'Hanumanji', 'Ganpati', 'Bhagwan Vishnu / Shri Krishna', 'Maa Lakshmi / Kuldevi', 'Shani Dev and Hanumanji'][$c->dayOfWeek];

        $signs = ['Mesh', 'Vrishabh', 'Mithun', 'Kark', 'Simha', 'Kanya', 'Tula', 'Vrishchik', 'Dhanu', 'Makar', 'Kumbh', 'Meen'];
        $want  = $part === null ? $signs : array_slice($signs, $part * 4, 4);
        $count = count($want);
        $list  = implode(', ', $want);

        $astro = '';
        if ($moonIdx !== null && isset($signs[$moonIdx])) {
            $astro = "\nASTRO FACT: The Moon transits {$signs[$moonIdx]} that day. For {$signs[($moonIdx + 5) % 12]} the Moon is in the 8th house — advise patience and no big decisions, calmly, without fear. (Use this only if that sign is in your list.)\n";
        }

        $extraRules = $extraKeys = '';
        if ($part === null || $part === 0) {
            $extraRules .= "- `caption_a`: Instagram caption for the FIRST post (Mesh to Kanya): 2-3 short lines in {$langPrompt}, line 1 = date + \"rashifal Mesh to Kanya\" in the output language, then a genuine question for comments. Max 2 emojis. No like/share/follow/tag requests.\n"
                . "- `hashtags`: 5-7 hashtags in one string (#rashifal, a language tag like #gujaratirashifal or #aajkarashifal, #jyotish …), no #viral/#trending.\n";
            $extraKeys .= ', "caption_a": "...", "hashtags": "..."';
        }
        if ($part === null || $part === 2) {
            $extraRules .= "- `caption_b`: Instagram caption for the SECOND post (Tula to Meen): 2-3 short lines in {$langPrompt}, line 1 = date + \"rashifal Tula to Meen\" in the output language, then a genuine question for comments. Max 2 emojis. No like/share/follow/tag requests.\n";
            $extraKeys .= ', "caption_b": "..."';
        }
        $extraBlock = $extraRules !== '' ? "\nAlso:\n{$extraRules}" : '';

        $prompt = <<<PROMPT
You write a premium daily rashifal for an Instagram PHOTO page (carousel posts that people read slowly and save), in {$langPrompt}.
Write the horoscope for {$day} for these {$count} Vedic moon signs only: {$list}.
{$astro}
Style — this must read like a thoughtful newspaper column, NOT like short video lines:
- Talk directly to the reader ("આજે તમને…" / "आज आपको…"), warm, practical, real daily-life situations: family, office, money decisions, relationships, mood, evening.
- Each sign gets a DIFFERENT angle and different sentence patterns — never reuse a sentence or an opening across signs.
- No fear-mongering, no death/accident/disease predictions, no gemstones, no paid puja, nothing to buy.

For each sign:
- `rashi`: the English key exactly as in the list above, in that order.
- `heading`: one strong hook sentence, 6-10 words, the single most important message of the day (e.g. "આજે તમારો ગુસ્સો તમારી જ મુશ્કેલી વધારી શકે છે"). No emoji.
- `body`: 60-75 words, one flowing paragraph: how the day starts, one situation to handle carefully, one money/work tip, and how the evening goes.
- `upay`: one FREE simple remedy, 8-16 words (a prayer, a chalisa, feeding birds/cows, lighting a diya, small charity). No emoji.
- `bhakti`: one devotional line for the comments, 12-22 words, about {$deity} (the deity of this weekday) — e.g. ask devotees to write "જય ..." in the comments and wish the reader strength. Never ask to like, share, tag or follow. No emoji.
- `lucky_colors`: 1-2 colour names in {$langPrompt}, comma separated.
- `lucky_numbers`: 2-3 different numbers 1-9, comma separated, ascending (e.g. "1, 3, 9").
{$extraBlock}
Return ONLY raw JSON: {"slides": [{$count} objects with keys rashi, heading, body, upay, bhakti, lucky_colors, lucky_numbers]{$extraKeys}}
PROMPT;

        // Lite model: poori 12 rashi ~12 sec (3.5-flash ~80 sec); fail ho to baaki text models
        $models = array_values(array_unique(array_merge(['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite-preview'], (array) config('services.gemini.text_models'))));
        $data = $this->callGeminiJson($prompt, $part === null ? 90 : 60, $models);
        $slides = array_values(array_filter((array) ($data['slides'] ?? []), 'is_array'));
        if (count($slides) !== $count) {
            throw new \RuntimeException("AI ne {$count} rashi poori nahi likhi (" . count($slides) . ' mili) — dobara try karein.');
        }

        return [
            'slides'    => $slides,
            'caption_a' => trim((string) ($data['caption_a'] ?? '')),
            'caption_b' => trim((string) ($data['caption_b'] ?? '')),
            'hashtags'  => trim((string) ($data['hashtags'] ?? '')),
        ];
    }

    /**
     * 🌿 NUSKHA / RECIPE: Gharelu nuskhe ya recipe ke save-worthy cards.
     */
    public function generateNuskha(int $count = 3, string $language = 'gujarati', string $mode = 'nuskha', string $category = '', string $topic = ''): array
    {
        $langPrompt = $this->langPrompt($language);
        $topicLine = $topic !== '' ? "Specific topic: {$topic}. Every card must be about this topic (different variations)." : 'Pick a different, popular item for each card.';

        $modeRules = $mode === 'recipe'
            ? <<<R
Content type: traditional Gujarati / Indian home RECIPES. Category: {$category}.
- `title`: Dish name + a hook, 4-10 words (e.g. "ઘરે બનાવો હોટેલ જેવા ખમણ 😋").
- `intro`: 15-25 words — why this recipe is special, prep time and serves (e.g. "૨૦ મિનિટ · ૪ વ્યક્તિ").
- `items`: 5-10 ingredients with quantity (each 2-8 words).
- `steps`: 4-7 clear cooking steps (each 8-20 words).
- `tip`: one secret tip for perfect taste (10-20 words).
R
            : <<<R
Content type: safe, traditional GHARELU NUSKHE (home remedies / kitchen tips / beauty tips). Category: {$category}.
- Only for minor everyday issues (e.g. cold, cough, acidity, dandruff, tanning, cleaning hacks). Use common, safe kitchen ingredients.
- Never claim to cure serious diseases (diabetes, cancer, BP, thyroid, etc.), never say "stop medicine", no dosages for babies or pregnant women.
- `title`: Problem + solution hook, 5-10 words (e.g. "શરદી-ખાંસીમાં તરત રાહત આપતો દેશી ઉકાળો ☕").
- `intro`: 15-25 words — what it helps with and why it works.
- `items`: 3-7 ingredients/things needed with quantity (each 2-8 words).
- `steps`: 3-6 steps how to make/use (each 8-20 words).
- `tip`: one caution line — e.g. allergy test, and to consult a doctor if the problem lasts more than 2-3 days (10-20 words).
R;

        $prompt = <<<PROMPT
You create highly save-worthy Instagram text cards in {$langPrompt}.
Generate {$count} cards.
{$topicLine}

{$modeRules}
- `caption`: 2-3 short lines with emojis, ask people to SAVE the post and share with family.
- `hashtags`: 8-12 relevant hashtags in one string.

Return ONLY a raw JSON array of objects with keys: `title`, `intro`, `items`, `steps`, `tip`, `caption`, `hashtags`.
PROMPT;

        return $this->callGeminiJson($prompt, 90);
    }

    /** Janm mahine (1-12) ke English naam — AI prompt ke liye. */
    public const MONTHS_EN = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    /**
     * 📅 JANM MAHINA: "December me janme log kaise hote hain" — har chune hue mahine ka ek card.
     * Positive, relatable, thoda mazedaar (ek halki kami bhi) — log khud ko pehchaan kar share karein.
     *
     * @param  int[]  $months  1-12
     */
    public function generateJanmMahina(array $months, string $language = 'gujarati'): array
    {
        $langPrompt = $this->langPrompt($language);
        $months = array_values(array_unique(array_filter(array_map('intval', $months), fn ($m) => $m >= 1 && $m <= 12)));
        $plan = collect($months)->map(fn ($m, $i) => 'Card ' . ($i + 1) . ": month {$m} = " . self::MONTHS_EN[$m])->implode("\n");
        $count = count($months);

        $prompt = <<<PROMPT
You write viral, highly shareable "people born in <month> are like this" personality cards for Instagram/Facebook in {$langPrompt}.
Generate exactly {$count} cards, one per line of this plan, in the same order:
{$plan}

Rules:
- Warm, positive and relatable — readers should feel "this is so me!" and want to share it with friends born in that month. Include ONE light, funny weakness (e.g. stubborn, overthinks, late sleeper) so it feels real, never insulting.
- Specific little everyday details, not generic horoscope lines. Different traits for every month — never repeat the same trait across cards.
- This is fun/entertainment, not a prediction: no claims about health, death, accidents, money guarantees or bad luck. No fear.
- `month`: the month number from the plan (integer 1-12), exactly.
- `month_name`: the month name in the target language/script (e.g. "ડિસેમ્બર", "दिसंबर", "December").
- `hook`: the headline, 5-10 words, e.g. "ડિસેમ્બરમાં જન્મેલા લોકો આવા હોય છે" / "दिसंबर में जन्मे लोग ऐसे होते हैं". No emoji.
- `traits`: exactly 5 personality traits, each 6-14 words, the 5th one is the light funny weakness.
- `love`: one line about them in love/relationships, 8-16 words.
- `career`: one line about their work style / strengths, 8-16 words.
- `lucky_color`: one colour (1-2 words), `lucky_number`: one number 1-9, `lucky_day`: one weekday — in the target language.
- `caption`: 2-3 short lines with emojis, ending with a genuine question like "Aapka janm kis mahine hua? Kitna sach laga?" — do NOT ask people to tag, share, like or "comment YES" (Meta penalises engagement bait).
- `hashtags`: 8-12 relevant hashtags in one string (month name, personality, birthday, language-specific).

Return ONLY a raw JSON array of objects with keys: `month`, `month_name`, `hook`, `traits`, `love`, `career`, `lucky_color`, `lucky_number`, `lucky_day`, `caption`, `hashtags`.
PROMPT;

        $items = $this->callGeminiJson($prompt, 120);

        // Design mahine ke number se chalta hai — AI galat/khaali de to plan wala mahina lagao
        foreach ($items as $i => &$item) {
            $m = (int) ($item['month'] ?? 0);
            if ($m < 1 || $m > 12) {
                $item['month'] = $months[$i] ?? 1;
            }
        }
        unset($item);

        return $items;
    }

    /**
     * 🔮 VARSHPHAL KUNDLI VIDEO ka script: har rashi ke liye intro + har gochar scene ka
     * `result` (neeche ki pill) + `line` (voiceover/subtitle) + outro.
     * Bhaav, tarikhein, ranking aur shubh mahine VarshphalService (ganit) se aate hain —
     * AI sirf unka phal likhta hai, koi tarikh ya grah-sthiti khud nahi banata.
     *
     * @param  array  $rashis  [{rashi_key, name_en, rank, shani_note, best_months_en, scenes:[{ai}]}]
     */
    public function generateVarshphalScript(array $rashis, string $language = 'hindi', string $series = 'kundli'): array
    {
        $langPrompt = $this->langPrompt($language);
        $year = VarshphalService::YEAR;
        $count = count($rashis);
        $series = in_array($series, VarshphalService::SERIES, true) ? $series : 'kundli';

        $plan = collect($rashis)->map(function ($r, $i) {
            $scenes = collect($r['scenes'])->map(fn ($s, $j) => '   Scene ' . ($j + 1) . ': ' . $s['ai'])->implode("\n");

            return 'Rashi ' . ($i + 1) . ": {$r['rashi_key']} ({$r['name_en']}) — luck rank {$r['rank']} of 12."
                . ($r['shani_note'] ? " Shani status: {$r['shani_note']}." : '')
                . " Best months (computed): {$r['best_months_en']}. It has exactly " . count($r['scenes']) . " scenes:\n{$scenes}";
        })->implode("\n\n");

        $seriesBrief = match ($series) {
            'months'  => "SERIES ANGLE — 12-MONTH CALENDAR {$year}: Focus completely on WHICH 3 golden months open big doors and WHICH 2 alert months require patience. Do NOT repeat generic yearly kundli houses — make it feel like a crisp monthly roadmap calendar video!",
            'warning' => "SERIES ANGLE — {$year} SECRET WARNING & REMEDY: Focus on the sign's biggest challenge window (Shani/Rahu/Mangal test), common mistakes to avoid in those tough months, when relief arrives, and the sacred Devta remedy!",
            'lucky'   => "SERIES ANGLE — {$year} LUCKY KIT (RUDRAKSHA, MANTRA & COLOR): Focus on the sign's lucky spiritual kit for {$year}: recommended Mukhi Rudraksha, sacred Vedic mantra, auspicious weekday, lucky color & number, and positive daily ritual!",
            default   => "For each rashi below, the video shows its moon-sign kundli; each scene moves one planet into a house and you explain what it means.",
        };

        // Kundli me bhaav bolna hai; baaki series ke scene me bhaav diya hi nahi — maangoge to AI mann se bana dega
        $lineRule = $series === 'kundli'
            ? 'Name the planet and the house in plain words ("Shani is in your sixth house…"), mention the date window naturally if it is not the whole year, say what changes in daily life, and END with the same idea as `result`. For a TIMELINE scene speak about that life area and its date window instead of a house.'
            : 'Speak only about what the scene brief gives (its months, weekday, mantra, colour, number or remedy). Do NOT mention any house number, degree or planet position that is not written in the brief. Say what it means in daily life, and END with the same idea as `result`.';

        // Har bhasha ka apna udaharan + lipi ka niyam — warna model Hindi/English/Bengali mila deta hai
        [$example, $scriptRule] = match ($language) {
            'gujarati' => ['"કમાણી વધવાના યોગ"', 'Gujarati script (ગુજરાતી લિપિ) ONLY. No Hindi/Devanagari, no Bengali, no English words. Planet names in Gujarati too (શનિ, ગુરુ, રાહુ, કેતુ, શુક્ર, મંગળ, સૂર્ય, ચંદ્ર).'],
            'english'  => ['"Earnings may grow"', 'English (Latin letters) ONLY. Keep Vedic words like Shani, Guru, Rahu, Ketu, Sade Sati in Latin letters. No Devanagari or other scripts.'],
            default    => ['"कमाई बढ़ने के योग"', 'Hindi in Devanagari script ONLY. No English words, no Gujarati, no Bengali script.'],
        };

        $prompt = <<<PROMPT
You are an experienced, trustworthy Vedic astrologer narrating a YEARLY horoscope {$year} reel in {$langPrompt}.
LANGUAGE RULE (most important): every text value — intro, result, line, outro, upay, caption, question — must be in {$scriptRule} Only `rashi` stays as the English key.
{$seriesBrief}
The transits, houses, dates and tones below are computed astronomically (Lahiri) — use them exactly, never invent other dates, houses or planet positions.

{$plan}

How to read: tone "good" = clearly favourable, "mixed" = some effort/care needed, "hard" = a test that brings growth through patience (never scary). The luck rank sets the overall mood: 1-4 clearly positive, 5-8 mixed but hopeful, 9-12 a challenging year that improves with effort.

For every rashi return:
- `rashi`: the English key exactly as given.
- `intro`: voiceover for the opening scene, 14-24 words: greet the sign by name, say {$year} ranks number <rank> among the luckiest signs and the year's main theme.
- `hook`: the year's main theme for this sign in 4-9 words, based on its strongest scenes, worded as a possibility and never as a promise (e.g. "good signs for career after June" / "a favourable time for marriage talks"), no emoji.
- `scenes`: exactly as many objects as that rashi's scenes listed, same order, each with:
    - `result`: 2-6 word outcome shown on screen (e.g. {$example}), no emoji, no full stop.
    - `line`: voiceover 14-24 words. {$lineRule}
    - `tags`: only for TIMELINE scenes — 2 very short words (1-2 words each) shown as chips, e.g. opportunities or things to avoid in that window; otherwise an empty array.
- `outro`: voiceover 18-28 words: the best months (use the computed ones), one FREE simple remedy, and a warm closing line asking them to tell their goals for {$year} in the comments.
- `upay`: the same remedy in 5-12 words (mantra, Saturday/Thursday charity, feeding birds or cows, lamp under peepal). Never gemstones, paid puja or anything to buy.
- `upay_cards`: exactly 2 objects {`day`, `text`} — two easy free remedies for this sign (one can match `upay`); `day` = weekday name, `text` = 2-5 words (e.g. day "Friday", text "Maa Lakshmi puja"), in the output language.
- `caption`: 1-2 short lines for the post (the main theme of the year), max 2 emojis. Never ask to like, share, tag, follow or "comment YES".
- `question`: one genuine question for the comments, 6-12 words.
- `hashtags`: 6-9 hashtags: the sign name, #varshphal{$year}, #horoscope{$year}, #rashifal, language tags. No #viral/#trending.
Voiceover text is read aloud by TTS: write dates in a speakable way, no emoji, no symbols like arrows or dots.
`caption` and `question` are read, not spoken: write the year as digits ({$year}), never in words.
No fear-mongering, no death/accident/disease predictions, no guarantees.
In EVERY text (intro, hook, result, line, outro, caption) describe outcomes as possibilities ("may", "good signs for", "योग", "સંકેત"), never as certain. Never promise money, a job, marriage or success.

Return ONLY a raw JSON array of {$count} objects with keys: `rashi`, `hook`, `intro`, `scenes`, `outro`, `upay`, `upay_cards`, `caption`, `question`, `hashtags`.
PROMPT;

        // Lipi jaancho — galat bhasha/lipi aaye to ek baar saaf chetavni ke saath dobara; phir bhi galat to error
        $items = $this->callGeminiJson($prompt, 240);
        if ($bad = $this->varshphalScriptIssue($items, $language)) {
            $items = $this->callGeminiJson($prompt . "\n\nYOUR PREVIOUS ANSWER WAS REJECTED: it mixed languages/scripts ({$bad}). Rewrite everything strictly in {$scriptRule}", 240);
            if ($bad = $this->varshphalScriptIssue($items, $language)) {
                throw new \RuntimeException("AI ne galat bhasha/lipi me likha ({$bad}) — dobara \"Script banao\" dabao.");
            }
        }

        // Ganit wala data (bhaav/tarikh/rank) hi rahe — AI ka kram/naam gadbad ho to plan se jodo
        $byKey = collect($items)->keyBy(fn ($it) => ucfirst(strtolower(trim((string) ($it['rashi'] ?? '')))));
        $out = [];
        foreach ($rashis as $i => $r) {
            $ai = $byKey->get($r['rashi_key']) ?? ($items[$i] ?? []);
            $ai = is_array($ai) ? $ai : [];
            $tags = is_array($ai['hashtags'] ?? null) ? $ai['hashtags'] : preg_split('/[\s,]+/u', (string) ($ai['hashtags'] ?? ''));
            $aiScenes = array_values(is_array($ai['scenes'] ?? null) ? $ai['scenes'] : []);

            $out[] = [
                'rashi'    => $r['rashi_key'],
                'intro'    => trim((string) ($ai['intro'] ?? '')),
                'outro'    => trim((string) ($ai['outro'] ?? '')),
                'upay'     => trim((string) ($ai['upay'] ?? '')),
                'hook'     => trim((string) ($ai['hook'] ?? '')),
                'upay_cards' => array_values(array_filter(array_map(
                    fn ($c) => is_array($c) && trim((string) ($c['text'] ?? '')) !== ''
                        ? ['day' => trim((string) ($c['day'] ?? '')), 'text' => trim((string) $c['text'])] : null,
                    array_slice(is_array($ai['upay_cards'] ?? null) ? $ai['upay_cards'] : [], 0, 2)
                ))),
                'caption'  => trim((string) ($ai['caption'] ?? '')),
                'question' => trim((string) ($ai['question'] ?? '')),
                'hashtags' => $this->varshphalHashtags($r['rashi_key'], $language, $tags),
                'scenes'   => array_map(fn ($j) => [
                    'result' => trim((string) ($aiScenes[$j]['result'] ?? '')),
                    'line'   => trim((string) ($aiScenes[$j]['line'] ?? '')),
                    'tags'   => array_values(array_slice(array_filter(array_map(
                        fn ($t) => trim((string) $t),
                        is_array($aiScenes[$j]['tags'] ?? null) ? $aiScenes[$j]['tags'] : []
                    ), 'strlen'), 0, 2)),
                ], array_keys($r['scenes'])),
            ];
        }

        return $out;
    }

    /**
     * Varshphal hashtags: pehle is rashi ke pakke tag (apni bhasha + Latin naam + English sign),
     * phir AI ke tag — par kisi DOOSRI rashi ka naam wala tag kabhi nahi (AI ne Vrishabh me #मेषराशि diya tha).
     */
    protected function varshphalHashtags(string $rashiKey, string $language, array $aiTags): string
    {
        $year = VarshphalService::YEAR;
        $idx = array_search($rashiKey, VarshphalService::RASHIS, true);
        $names = VarshphalService::NAMES;
        $clean = fn ($t) => '#' . preg_replace('/[^\p{L}\p{M}\p{N}_]/u', '', ltrim(trim((string) $t), '#'));

        $own = [
            $clean(($language === 'english' ? $names['english'][$idx] : $names[$language][$idx] ?? $names['hindi'][$idx])
                . ($language === 'gujarati' ? 'રાશિ' : ($language === 'english' ? '' : 'राशि'))),
            $clean(strtolower($rashiKey) . 'rashi'),
            $clean(strtolower($names['english'][$idx]) . $year),
            '#varshphal' . $year,
            '#rashifal' . $year,
        ];

        // Doosri rashiyon ke saare naam (har bhasha, Latin key, English sign) — inme se kuch bhi ho to tag hatao
        $others = [];
        foreach (VarshphalService::RASHIS as $i => $key) {
            if ($i === $idx) {
                continue;
            }
            $others[] = mb_strtolower($key);
            foreach ($names as $list) {
                $others[] = mb_strtolower($list[$i]);
            }
        }
        $ai = collect($aiTags)->map($clean)->filter(fn ($t) => mb_strlen($t) > 2)
            ->reject(fn ($t) => collect($others)->contains(fn ($o) => str_contains(mb_strtolower($t), $o)))
            ->reject(fn ($t) => preg_match('/viral|trending|fyp/i', $t));

        return collect($own)->merge($ai)->unique(fn ($t) => mb_strtolower($t))->take(10)->implode(' ');
    }

    /**
     * Varshphal script sahi lipi me hai? Har text me target lipi ke akshar ≥ 85% hon.
     * null = theek; warna chhota kaaran ("Rashi 1 intro: Bengali").
     */
    protected function varshphalScriptIssue(array $items, string $language): ?string
    {
        $ranges = [
            'Devanagari' => '\x{0900}-\x{097F}', 'Gujarati' => '\x{0A80}-\x{0AFF}',
            'Bengali' => '\x{0980}-\x{09FF}', 'Latin' => 'A-Za-z',
        ];
        $target = match ($language) { 'gujarati' => 'Gujarati', 'english' => 'Latin', default => 'Devanagari' };

        foreach (array_values($items) as $i => $it) {
            if (! is_array($it)) {
                return 'Rashi ' . ($i + 1) . ': khaali';
            }
            $texts = ['intro' => $it['intro'] ?? '', 'outro' => $it['outro'] ?? '', 'upay' => $it['upay'] ?? ''];
            foreach (array_values(is_array($it['scenes'] ?? null) ? $it['scenes'] : []) as $j => $s) {
                $texts['scene ' . ($j + 1) . ' result'] = $s['result'] ?? '';
                $texts['scene ' . ($j + 1) . ' line'] = $s['line'] ?? '';
            }
            foreach ($texts as $field => $text) {
                $counts = array_map(fn ($r) => preg_match_all('/[' . $r . ']/u', (string) $text), $ranges);
                $total = array_sum($counts);
                if ($total === 0) {
                    continue;
                }
                if ($counts[$target] / $total < 0.85) {
                    arsort($counts);

                    return 'Rashi ' . ($i + 1) . " {$field}: " . array_key_first($counts);
                }
            }
        }

        return null;
    }

    /* ===================================================================
     |  🎬 ANIMATED KATHA (topic → poori animation wali reel)
     * =================================================================== */

    /** Animation engine ke paas jo cheezein bani hain — AI sirf inme se chunta hai. */
    public const TOON_STYLES = ['mandir', 'granth', 'countdown', 'dos', 'mandala', 'poster'];
    public const TOON_EFFECTS = ['none', 'petals', 'sparkles', 'rays', 'embers', 'bubbles', 'confetti', 'ripple', 'lanterns', 'stars', 'mandala'];
    public const TOON_ENTRIES = ['pop', 'slide', 'flip', 'zoom', 'fade', 'spin', 'drop', 'wipe'];
    public const TOON_THEMES = ['night', 'saffron', 'crimson', 'forest', 'royal', 'lotus', 'peacock', 'sunrise'];
    /** AI ke liye har rang ka mood (prompt me jaata hai). */
    public const TOON_THEME_HINT = 'night = blue night sky; saffron = orange dusk; crimson = deep red (Devi, Hanuman); forest = green (nature, Tulsi); royal = royal blue + gold (Vishnu, Shani, grand topics); lotus = pink-magenta (Lakshmi, Devi, love, beauty); peacock = teal (Krishna, peace); sunrise = dawn pink-orange (Surya, morning, new start, Sankranti)';

    /**
     * Kitne point / drishya: 0 = AI topic ke hisaab se 3-8 khud chune. Anuvaad me pehli bhasha jitne.
     * @return array{0:int,1:string} [normalizer ki upper limit, prompt me "exactly N" / "3-8" wala niyam]
     */
    protected function toonCount(int $count, ?array $source, string $what): array
    {
        if ($source && ! empty($source['items'])) {
            $n = count($source['items']);

            return [$n, "exactly {$n}"];
        }
        if ($count <= 0) {
            return [8, "between 3 and 8 (YOU decide how many the topic really needs: if the topic itself names a number, like \"6 नियम\" or \"5 चीज़ें\", use exactly that number; otherwise pick what fits naturally — never pad with weak {$what} and never cut important ones)"];
        }
        $n = max(3, min(8, $count));

        return [$n, "exactly {$n}"];
    }
    public const TOON_SETTINGS = ['temple', 'nature'];
    public const TOON_HEROES = ['shivling', 'diya', 'kalash', 'tulsi', 'om', 'book', 'lotus'];
    public const TOON_ACTIONS = ['none', 'offer', 'pray'];
    /** Inhi par dhara chadhana sahi lagta hai — diya/kitaab/om par nahi. */
    public const TOON_POURABLE = ['shivling', 'tulsi', 'kalash'];
    public const TOON_ICONS = ['family', 'heart', 'coins', 'health', 'lotus', 'om', 'book', 'shield', 'star', 'home', 'sun', 'meditate', 'drop', 'flame'];
    public const TOON_COLORS = ['water', 'milk', 'ghee', 'honey', 'red', 'green', 'purple', 'orange', 'pink', 'sky'];

    /**
     * Topic → Animated Katha script (intro, overview, N item scenes, outro + caption).
     * $source = pehle bani script (doosri bhasha) — di ho to wahi baat is bhasha me (anuvaad),
     * taaki Hindi aur English video ek jaisi hon.
     */
    public function generateToonKatha(string $topic, string $language = 'hindi', int $count = 0, ?array $source = null): array
    {
        [$count, $countRule] = $this->toonCount($count, $source, 'points');
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : ($language === 'english'
            ? 'natural, simple ENGLISH sentences (Latin letters) ONLY — real English grammar and words, NOT Hindi written in Roman letters (wrong: "Shivling par jal chadhane se man shaant hota hai"; right: "Offering water on the Shivling is believed to calm the mind"). Only names and sacred terms (Shivling, Rudra Samhita, puja, abhishek) stay as they are. No Devanagari.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.');
        $lists = 'style: ' . implode('|', self::TOON_STYLES)
            . "\neffect: " . implode('|', self::TOON_EFFECTS)
            . "\nentry: " . implode('|', self::TOON_ENTRIES)
            . "\ntheme: " . implode('|', self::TOON_THEMES)
            . "\nsetting: " . implode('|', self::TOON_SETTINGS)
            . "\nhero: " . implode('|', self::TOON_HEROES)
            . "\naction: " . implode('|', self::TOON_ACTIONS)
            . "\nicon: " . implode('|', self::TOON_ICONS)
            . "\ncolor: " . implode('|', self::TOON_COLORS);
        $themeHint = self::TOON_THEME_HINT;
        $personas = $this->personaHint();

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word title shown on a scroll banner (e.g. "श्री शिव महापुराण").
- `subtitle`: 2-4 word subtitle under it (e.g. "अभिषेक रहस्य").
- `tag`: 1-3 word category label shown on top (e.g. "शिव पुराण").
- `style`: the video's animation style, pick what fits the CONTENT best:
    "mandir" = temple scene for puja / abhishek / offering topics;
    "granth" = an old holy book whose pages turn — when the content comes from a scripture, katha, mantra or teachings;
    "countdown" = big numbers and sliding cards — numbered tips, habits, benefits, facts;
    "dos" = do / don't cards with ✓ and ✗ — rules where some things should be done and some avoided;
    "mandala" = premium golden mandala, glass cards and word-by-word title — deep spiritual topics, mantras, deities, meditation, festivals;
    "poster" = bold flat poster design with highlighted text and sticker cards — modern, fast, eye-catching facts, myths vs truth, lists for young viewers.
  Use "mandala" and "poster" often (they look the most professional), but always pick what suits the content.
- `persona`: the narrator voice that best fits the topic's mood, one of: {$personas}.
- `theme`, `setting`, `hero`, `action`: one value each from the lists below. theme = colour mood ({$themeHint}). hero = the main object in the middle of the scene (pick the one that fits the topic best).
  action = whether a priest appears in the item scenes: "offer" ONLY when the topic is literally about pouring/offering something onto a Shivling, Tulsi or Kalash (abhishek, jal chadhana); "pray" when the topic is about worship or prayer; "none" for everything else (rules, habits, facts, stories, remedies, health, festivals). When unsure use "none".
- `image_query`: 1-4 simple ENGLISH words to search a stock-photo site for the main picture of the whole topic (a concrete thing, e.g. "shivling", "diya lamp", "tulsi plant").
- `hook`: 4-9 words for the thumbnail, makes people stop scrolling, no emoji.
- `intro`: voiceover 12-22 words — a curiosity hook that opens the topic.
- `source`: 1-4 word heading for the overview scene (where the knowledge comes from, e.g. "रुद्र संहिता"), or "" if not about a text.
- `overview`: voiceover 12-22 words introducing the list (say how many points there are).
- `items`: {$countRule} objects, each:
    - `name`: 2-4 words shown on screen (e.g. "जल की धारा").
    - `result`: 2-5 words outcome shown on screen.
    - `line`: voiceover 14-24 words explaining this item and its traditional meaning.
    - `icon`: from the icon list — the picture that best shows `result`.
    - `color`: from the color list — the colour of what is offered (water=blue, milk=white, ghee=gold…) or the mood.
    - `image_query`: 1-4 simple ENGLISH words to search a stock-photo site for a real picture of THIS item (a concrete object or scene). Always include the topic's main subject word so the search stays on topic (e.g. for a Tulsi topic: "tulsi leaves", "tulsi diya"; for Shivling: "shivling milk"). Never a deity's name alone.
    - `highlight`: 1-2 important words copied exactly from `line` (they glow gold in subtitles).
    - `effect`: from the effect list — a background animation that matches this item's mood (petals = devotion/beauty, sparkles = blessing/magic, rays = divine/energy, embers = fire/diya/power, bubbles = water/calm/health, confetti = joy/festival, ripple = peace/meditation, lanterns = Diwali/deep daan/night festivals, stars = night/destiny/astrology, mandala = mantra/deity/spiritual power). Use different effects across items.
    - `entry`: from the entry list — how the picture appears. Vary it across items.
    - `kind`: "do" if this item is something to DO, "dont" if it is something to AVOID (important for style "dos").
- `outro`: voiceover 14-26 words: a short summary and a genuine question asking viewers which one they choose, in the comments.
- `question`: the same question in 5-10 words, for the screen.
- `caption`: 1-2 short lines for the post, max 2 emojis. Never ask to like, share, follow, tag or "comment YES".
- `hashtags`: 5-8 relevant hashtags. No #viral/#trending/#fyp.

Allowed values:
{$lists}
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this reel script into {$langPrompt}. LANGUAGE RULE: every text value must be in {$scriptRule}
Translate the meaning into proper sentences for an English-speaking viewer — do not transliterate the Hindi.
Keep the same meaning, the same number of items and the same values for style, theme, persona, setting, hero, action, icon, color, image_query, effect, entry and kind.
`highlight` words must be copied exactly from the translated `line`. Hashtags may be in English.
Keep the careful wording: traditions are beliefs ("it is believed", "according to tradition"), never certain promises.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You write short, warm, accurate animated explainer reels for Indian audiences in {$langPrompt}.
LANGUAGE RULE (most important): every text value must be in {$scriptRule}
Topic: {$topic}

Content rules:
- Stay true to the topic and to well-known tradition. If you are not sure that a scripture says something, do not name a verse or chapter — say "it is believed" / "according to tradition" instead.
- Describe benefits as beliefs or possibilities ("माना जाता है", "it is believed"), never as certain results. Never promise money, a job, marriage, children, cures or success.
- No fear, curses or threats. No medical advice that replaces a doctor. Nothing to buy, no paid puja, no gemstones, no links or phone numbers.
- Voiceover lines are read by TTS: no emoji, no symbols, numbers in words where natural.

{$schema}
PROMPT;
        }

        $script = $this->normalizeToonKatha($this->callGeminiJson($prompt, 180), $count);
        if ($source) {
            $script = $this->keepToonVisuals($script, $source);
        }
        // Galat lipi / akshar par do baar tak dobara (har baar kaaran batakar) — phir bhi chhoti galti
        // bache to script rokte nahi, card par chetavni dikhate hain
        for ($try = 0; $try < 2 && ($bad = $this->toonScriptIssue($script, $language)); $try++) {
            $script = $this->normalizeToonKatha($this->callGeminiJson($prompt
                . "\n\nYOUR PREVIOUS ANSWER WAS REJECTED ({$bad}). Rewrite it fully. Every single letter must be in {$scriptRule}", 180), $count);
            if ($source) {
                $script = $this->keepToonVisuals($script, $source);
            }
        }
        if ($bad = $this->toonScriptIssue($script, $language)) {
            if (! str_starts_with($bad, 'galat akshar')) {
                throw new \RuntimeException("AI ki script adhuri ya galat bhasha me hai ({$bad}) — dobara \"Script banao\" dabao.");
            }
            $script['warning'] = $bad;
        }

        return $this->withPersona($script, [], $source);
    }

    /** 📖 Bhakti Kahani ke drishya (engine me har ek ka apna animated scene — cartoon baal bhakt ke saath). */
    public const KAHANI_SCENES = ['walk', 'temple', 'river', 'monkeys', 'night', 'village', 'sunrise', 'pray'];

    /**
     * Topic → 📖 Bhakti Kahani: ek chhote (kaalpanik) baal bhakt ki apni, original kahani — har item = ek drishya.
     * Script ka dhaancha Animated Katha jaisa hi (intro, overview, items, outro) — awaaz, save, auto-post sab wahi.
     * Fark: style = 'kahani', har item me `scene` (KAHANI_SCENES), aur `child` = boy | girl.
     * $source = pehli bhasha ki kahani (anuvaad — scene / child wahi rehte hain).
     */
    public function generateBhaktiKahani(string $topic, string $language = 'hindi', int $count = 0, ?array $source = null): array
    {
        [$count, $countRule] = $this->toonCount($count, $source, 'scenes');
        $themes = implode('|', self::TOON_THEMES);
        $personas = $this->personaHint();
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.';
        $scenes = implode('|', self::KAHANI_SCENES);

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word story title (e.g. "नन्हा भक्त और बंदर").
- `subtitle`: 2-4 word subtitle.
- `tag`: 1-3 word label shown on top (e.g. "भक्ति कहानी").
- `child`: "boy" or "girl" — the little devotee of the story.
- `theme`: one of {$themes} (overall colour mood).
- `persona`: the narrator voice that fits this children's story, one of: {$personas} (dadi, bal or mata usually fit best).
- `hook`: 4-9 words for the thumbnail that makes people stop scrolling, no emoji.
- `intro`: voiceover 12-22 words — opens the story with curiosity ("एक छोटे से गाँव में…").
- `source`: 1-3 word heading for the second scene (e.g. "एक नन्हा भक्त"), or "".
- `overview`: voiceover 12-22 words introducing the child and what they love.
- `items`: {$countRule} story scenes in order (as many as the story naturally needs), each:
    - `scene`: where this happens, from: {$scenes}
        walk = walking through a forest path · temple = offering a flower at a small forest shrine · river = sitting by a river, calm, praying
        monkeys = sharing food with monkeys · night = a diya under the stars · village = in the village with people · sunrise = folded hands to the rising sun · pray = praying at the shrine
      Use at least 3 different scenes; never the same scene twice in a row.
    - `name`: 2-4 words scene title shown on screen.
    - `result`: 2-5 words — the feeling or small lesson of this scene.
    - `line`: voiceover 14-24 words narrating what happens in this scene (simple, warm, visual).
    - `highlight`: 1-2 important words copied exactly from `line`.
    - `effect`: one of petals|sparkles|rays|embers|bubbles|confetti|ripple (mood).
- `outro`: voiceover 14-26 words: the moral of the story in one line + a genuine question to viewers for the comments.
- `question`: the same question in 5-10 words, for the screen.
- `caption`: 1-2 short lines for the post, max 2 emojis. Never ask to like, share, follow, tag or "comment YES".
- `hashtags`: 5-8 relevant hashtags. No #viral/#trending/#fyp.
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this children's devotional story script into {$langPrompt}. LANGUAGE RULE: every text value must be in {$scriptRule}
Keep the same meaning, the same number of scenes and the same values for child, theme, persona, scene and effect.
`highlight` words must be copied exactly from the translated `line`. Hashtags may be in English.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You write short, warm, ORIGINAL animated devotional stories (about 50-70 seconds) for Indian families in {$langPrompt}.
LANGUAGE RULE (most important): every text value must be in {$scriptRule}
Story idea / topic: {$topic}

Story rules:
- The hero is a small fictional child devotee (no name of a real person, saint, actor or film/TV character; you may give a simple village name like "मोहन" / "गौरी").
- Write a NEW story — do not retell a film, TV serial or a copyrighted story. Gods appear only as a shrine, a murti, a bell or a feeling of blessing — never speaking, never as a person on screen.
- Show values through actions: kindness, sharing, patience, honesty, devotion, respect for nature and elders.
- No fear, curses, miracles that promise money/cures, or threats. Nothing to buy, no links.
- Voiceover lines are read by TTS: no emoji, no symbols, numbers in words.

{$schema}
PROMPT;
        }

        $tries = 0;
        $bad = null;
        do {
            $raw = $this->callGeminiJson($prompt . ($tries ? "\n\nYOUR PREVIOUS ANSWER WAS REJECTED ({$bad}). Rewrite it fully. Every single letter must be in {$scriptRule}" : ''), 180);
            $script = $this->kahaniFromRaw($raw, $count, $source);
            $bad = $this->toonScriptIssue($script, $language);
        } while ($bad && ! str_starts_with($bad, 'galat akshar') && ++$tries < 3);

        if ($bad) {
            if (! str_starts_with($bad, 'galat akshar')) {
                throw new \RuntimeException("AI ki kahani adhuri ya galat bhasha me hai ({$bad}) — dobara \"Script banao\" dabao.");
            }
            $script['warning'] = $bad;
        }

        return $script;
    }

    /** 📜 Katha ke drishya (engine me har ek ka apna background). */
    public const STORY_SCENES = ['temple', 'home', 'village', 'forest', 'river', 'kailash', 'devlok', 'night', 'sunrise'];
    public const STORY_ACTIONS = ['talk', 'enter', 'appear', 'bless', 'pray', 'walk'];

    /** 🎙 AI ke liye kirdaar-aawazon ki list (prompt me): "key = andaaz". */
    protected function personaHint(): string
    {
        return collect(GeminiTtsService::PERSONAS)->map(fn ($p, $k) => "{$k} = {$p[1]}")->implode('; ');
    }

    /** AI na chune to: bhagwan / style ke hisaab se sahi aawaz. */
    protected function guessPersona(array $script): string
    {
        $map = [
            'hanuman' => 'veer', 'shiv' => 'pujari', 'ram' => 'kathavachak', 'vishnu' => 'kathavachak', 'ganesh' => 'josh',
            'krishna' => 'sakhi', 'radha' => 'sakhi', 'durga' => 'mata', 'lakshmi' => 'mata', 'parvati' => 'mata', 'sita' => 'mata', 'saraswati' => 'shant',
        ];
        if (! empty($script['deity']) && isset($map[$script['deity']])) {
            return $map[$script['deity']];
        }

        return match ($script['style'] ?? '') { 'kahani' => 'dadi', 'story' => 'kathavachak', default => 'sutradhar' };
    }

    /** AI ka diya persona saaf karo (anjaan → andaaza). */
    protected function withPersona(array $script, array $raw, ?array $source = null): array
    {
        $p = trim((string) ($raw['persona'] ?? $script['persona'] ?? ''));
        $script['persona'] = $source['persona'] ?? (isset(GeminiTtsService::PERSONAS[$p]) ? $p : $this->guessPersona($script));

        return $script;
    }

    /** Katha ke kirdaar = public/images/deities/index.json ki keys (bhagwan + aam log) — naya jodo to apne aap. */
    public static function storyCast(): array
    {
        $idx = json_decode(@file_get_contents(public_path('images/deities/index.json')) ?: '{}', true);

        return is_array($idx) && $idx ? $idx : [];
    }

    public const AI_SCENE_CAMERAS = ['zoom_in', 'zoom_out', 'pan_left', 'pan_right'];
    public const STORYBOOK_AMBIENTS = ['leaves', 'embers', 'fireflies', 'petals'];
    public const CUTOUT_STAGES = ['peepal_night', 'temple_night', 'temple_day', 'forest', 'river', 'ashram', 'palace', 'devlok'];
    public const CUTOUT_CAST = ['girl', 'boy', 'man', 'lady', 'dada', 'dadi', 'mother', 'rishi', 'narad', 'king', 'asura', 'shani', 'shiv', 'parvati', 'ganesh', 'hanuman', 'krishna', 'radha', 'ram', 'sita', 'lakshmi', 'saraswati', 'vishnu', 'durga', 'owl', 'hollow_eyes', 'baby_glow'];
    public const CUTOUT_FOCUSES = ['wide', 'center', 'left', 'right', 'top_hollow'];
    public const CUTOUT_POSES = ['walk_in', 'curious', 'talk', 'explain', 'weeping', 'meditate', 'pray', 'bless', 'appear', 'offer_jal', 'ring_bell'];
    public const CUTOUT_PROPS = ['none', 'lantern', 'diya'];
    public const CUTOUT_OBJECTS = ['none', 'shivling', 'bell', 'diya', 'tulsi', 'havan', 'kalash', 'baby_glow', 'owl_hollow'];

    /** Bina topic di gayi katha ke liye automatic devotional mystery topic prompt. */
    protected function autoKathaTopic(array $recent = []): string
    {
        $gods = array_keys(array_filter(self::storyCast(), fn ($c) => ($c['type'] ?? '') === 'deity'));
        $nudge = $gods ? $gods[array_rand($gods)] : 'shiv';
        $today = now()->format('j F Y');
        $avoid = $recent ? "\nAlready made (do NOT repeat these stories or their main secret):\n- " . implode("\n- ", array_slice($recent, 0, 40)) : '';

        return <<<AUTO
(No topic given — YOU choose.) Pick ONE fascinating, lesser-known but authentic katha or "secret / why" about a Hindu god or goddess that makes viewers curious and emotional,
from the Puranas, Ramayana, Mahabharata or well-known temple tradition (e.g. why Hanuman ji is offered sindoor, why Ganesh ji has an elephant head, why Shiv ji drank poison, the story behind a festival ritual).
Today is {$today}: if a festival or holy day is coming within the next 2 weeks, a katha linked to it is a great choice. Otherwise prefer a story about: {$nudge}.
Pick a topic with a strong "why?" question that people search for.{$avoid}
AUTO;
    }

    /** Shared script retry + script check loop for AI scene & Storybook kathas. */
    protected function generateStoryLoop(string $prompt, string $language, string $scriptRule, callable $parser): array
    {
        $tries = 0;
        $bad = null;
        do {
            $raw = $this->callGeminiJson($prompt . ($tries ? "\n\nYOUR PREVIOUS ANSWER WAS REJECTED ({$bad}). Rewrite it fully. Every non-English field must strictly follow: {$scriptRule}" : ''), 200);
            $script = $parser($raw);
            $bad = $this->toonScriptIssue($script, $language);
        } while ($bad && ! str_starts_with($bad, 'galat akshar') && ++$tries < 3);

        if ($bad) {
            if (! str_starts_with($bad, 'galat akshar')) {
                throw new \RuntimeException("AI ki katha adhuri ya galat bhasha me hai ({$bad}) — dobara \"Script banao\" dabao.");
            }
            $script['warning'] = $bad;
        }

        return $script;
    }

    /**
     * Topic → 📖 Storybook Animation (@granthvani style): conversational hook + cohesive 2D Indian storybook scenes + crisp upper captions.
     */
    public function generateStorybookKatha(string $topic, string $language = 'hindi', int $count = 0, ?array $source = null, array $recent = []): array
    {
        if (trim($topic) === '' && ! $source) {
            $topic = $this->autoKathaTopic($recent);
        }
        [$count, $countRule] = $this->toonCount($count, $source, 'scenes');
        $themes = implode('|', self::TOON_THEMES);
        $cameras = implode('|', self::AI_SCENE_CAMERAS);
        $ambients = implode('|', self::STORYBOOK_AMBIENTS);
        $themeHint = self::TOON_THEME_HINT;
        $personas = $this->personaHint();
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.';

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word curiosity title shown in mini header.
- `subtitle`: 2-4 word subtitle.
- `tag`: 1-2 word devotional brand/series tag (e.g. "भक्ति कथा", "पौराणिक गाथा", "शिव पुराण").
- `theme`: one of {$themes} — colour mood ({$themeHint}). Prefer night/peacock/saffron/royal for atmospheric storybook lighting.
- `persona`: warm storytelling narrator voice from: {$personas}. Prefer dadi/kathavachak/sakhi/mata.
- `image_query`: 16-28 ENGLISH words for the establishing storybook scene (setting, lighting, characters in 2D Indian folk storybook style — NO text/letters).
- `question_hook`: short intrigue question (4-8 words, ends with "?").
- `hook`: 4-8 words curiosity line for thumbnail (no emoji).
- `intro`: voiceover 10-18 words — start like a vivid conversational hook or curious question (e.g. a child asking why something happens at night or in a temple).
- `source`: 1-3 word source heading (e.g. "शिव पुराण", "प्राचीन कथा"), or "".
- `overview`: voiceover 10-18 words — warm answer teasing the secret and transitioning into the past story.
- `items`: {$countRule} storybook beats in smooth chronological order (backstory → trial/tapasya → divine encounter → secret revealed → key takeaway). If an upay fits, only the LAST item may have `type` "upay". Each item:
    - `type`: "story" or "upay" (optional, last item only).
    - `points`: for "upay" only: 1-3 short belief-based points (2-6 words each); [] otherwise.
    - `name`: 1-3 words subtle character/moment label shown cleanly (e.g. "पिप्पलाद", "शनि देव") or "" if not needed.
    - `line`: crisp conversational voiceover 10-20 words per beat (easy to read as dynamic 2-line captions).
    - `highlight`: 1-2 important words copied verbatim from `line` (highlighted gold).
    - `image_query`: 16-28 ENGLISH words describing THIS exact visual moment for 2D Indian folk storybook art (keep recurring setting & character clothes consistent across scenes — e.g. girl in red-yellow dress with brass lantern, sage boy in orange dhoti under Peepal tree; NO text/letters).
    - `camera`: one of {$cameras} — pick "zoom_in" for dramatic close-ups (faces, glowing objects) and "zoom_out" for wide story reveals.
    - `ambient`: one of {$ambients} — subtle floating particles ("leaves" for trees/nature, "embers" for lamps/tapasya, "fireflies" for night mystery, "petals" for divine blessing).
- `moral`: story lesson in 4-10 words.
- `outro`: voiceover 12-22 words: concise moral + warm comment prompt.
- `question`: same question in 4-9 words for screen.
- `caption`: 1-2 short lines for post (max 2 emojis; no "like/follow/share/comment YES").
- `hashtags`: 5-8 relevant hashtags. No #viral/#trending/#fyp.
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this storybook katha script into {$langPrompt}. LANGUAGE RULE: every non-English text field must strictly be in {$scriptRule}
Keep EXACT English values for `theme`, `persona`, `image_query` (top-level & each item), `camera`, `ambient`, `effect`, and `type`.
Keep the same number of items and copy `highlight` words verbatim from translated `line`. Hashtags may be in English.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You write viral, emotional 2D Indian storybook katha reels (45-70 seconds) like popular mythological storytelling channels in {$langPrompt}.
LANGUAGE RULE: every narration/title/label/caption must be in {$scriptRule}. ONLY `image_query`, `theme`, `persona`, `camera`, `ambient`, and `type` stay in English.
Topic: {$topic}

Storytelling rules:
- Start with suspense/curiosity (a real question people wonder about), reveal the sacred mythological story with warmth and emotional depth.
- Keep narration crisp, conversational, and respectful of Hindu scriptures without inventing fake verses or claiming guaranteed rewards/cures.
- Voiceover lines (`intro`, `overview`, `line`, `outro`) are read by TTS: NO emoji, NO symbols, write numbers in words.

{$schema}
PROMPT;
        }

        return $this->generateStoryLoop($prompt, $language, $scriptRule, fn (array $raw) => $this->aiSceneFromRaw($raw, $count, $source, 'storybook'));
    }

    /**
     * Topic → 🎭 2D Cutout Animation (Storybook): @granthvani jaisi layered stage + animated SVG cutouts + camera focus zoom.
     */
    public function generateCutoutStorybookKatha(string $topic, string $language = 'hindi', int $count = 0, ?array $source = null, array $recent = []): array
    {
        if (trim($topic) === '' && ! $source) {
            $topic = $this->autoKathaTopic($recent);
        }
        [$count, $countRule] = $this->toonCount($count, $source, 'scenes');
        $themes = implode('|', self::TOON_THEMES);
        $stages = implode('|', self::CUTOUT_STAGES);
        $castList = implode('|', self::CUTOUT_CAST);
        $focuses = implode('|', self::CUTOUT_FOCUSES);
        $poses = implode('|', self::CUTOUT_POSES);
        $props = implode('|', self::CUTOUT_PROPS);
        $objects = implode('|', self::CUTOUT_OBJECTS);
        $ambients = implode('|', self::STORYBOOK_AMBIENTS);
        $themeHint = self::TOON_THEME_HINT;
        $personas = $this->personaHint();
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.';

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word curiosity title for mini header.
- `subtitle`: 2-4 word subtitle.
- `tag`: 1-2 word devotional series tag (e.g. "भक्ति कथा", "पौराणिक गाथा").
- `theme`: one of {$themes} — sky mood ({$themeHint}). Match story time (sunrise/saffron for morning/temple, night/peacock/royal for night/mystery).
- `stage`: main recurring landmark backdrop from: {$stages}.
- `persona`: warm narrator voice from: {$personas} (prefer dadi/kathavachak/sakhi/mata).
- `question_hook`: short intrigue question (4-8 words, ends with "?").
- `hook`: 4-8 words curiosity line for cover (no emoji).
- `intro`: voiceover 10-18 words — MUST be a curiosity QUESTION (the child asking why / what is the secret), never a statement that already gives the answer.
- `source`: 1-3 word source label (e.g. "शिव पुराण"), or "".
- `overview`: voiceover 10-18 words — warm transition leading into the katha.
- `items`: {$countRule} 2D animated cutout choreography beats in chronological order. Last beat may optionally be `type` "upay".
  CRITICAL: Match EVERY scene's `stage`, `cast`, `actions`, `object`, `speaker`, and `say` directly to what happens in `line`!
  The video opens and closes by itself with the storyteller and a listening child (chosen from `persona`) on the main `stage` — do NOT put them in `cast`; `cast` is only who appears INSIDE the katha.
  Keep it visual: change `stage` when the story moves to another place, and never repeat the same cast + stage + actions in two beats in a row.
  Each beat:
    - `type`: "story" or "upay" (optional, last item only).
    - `points`: for "upay" only: 1-3 short belief takeaways (2-5 words each); [] otherwise.
    - `badges`: optional 1-3 ultra-short 1-2 word names shown on popping green leaves at climax/upay (e.g. ["गाधि", "कौशिक", "पिप्पलाद"]), else [].
    - `stage`: one of {$stages} (match time & setting of this exact beat: temple_day, temple_night, peepal_night, forest, river, ashram, palace, devlok).
    - `cast`: 1-3 exact character keys, ONLY from: {$castList}
      EVERY god or person named in `line` MUST be in `cast` ("माता सीता ने बताया" → sita is on stage). Prefer 2 characters in a beat — one alone on the stage looks empty.
      (Use king for raja/kubera, asura for demon/rakshasa, narad for Narad Muni, rishi for sage/pandit/sudama, man/lady/boy/girl/dada/dadi/mother for people, shiv/krishna/ram/hanuman/ganesh/durga/lakshmi/parvati/saraswati/vishnu/shani/ram/sita/radha for deities).
    - `actions`: object mapping EACH key in `cast` (same spelling as in `cast`) to their own action from {$poses} (e.g. {"boy": "pray", "shiv": "bless"} or {"mother": "weeping", "baby_glow": "appear"} or {"man": "offer_jal", "shiv": "appear"}).
      walk_in = arrives on stage · curious = wonders / asks (a "?" pops) · talk / explain = speaking · weeping = crying · meditate = sits in tapasya with closed eyes (sages, kings, asuras, children, Shiv, Parvati, Hanuman, Ganesh)
      pray = folded hands · bless = gives a boon (golden light flows to the others) · appear = a god appears in divine light · offer_jal = pours water (needs `object` shivling or tulsi) · ring_bell = rings the bell (use `object` bell; whenever `line` talks about a bell ringing, someone must have this action).
    - `pose`: primary action from {$poses}.
    - `speaker`: one key from `cast` who speaks in this beat, or "narrator".
    - `say`: 2-5 crisp words in output language for the speaker's speech bubble (e.g. "जय श्रीराम!", "वरदान मांगो वत्स"), or "" when speaker is "narrator". Give a bubble in most story beats — dialogue keeps people watching.
    - `object`: central interactive stage object matching `line`, from: {$objects} (use shivling for abhishek/jal, bell for temple bell, diya for deep daan, tulsi for tulsi worship, havan for yagna, kalash for puja, baby_glow for infant, owl_hollow for peepal owl, else none).
    - `focus`: camera target from: {$focuses} (use "top_hollow" ONLY when owl/hollow_eyes/owl_hollow is in peepal_night; "left"/"right" to zoom on speaking character; "center" for ritual/object; "wide" for full scene).
    - `prop`: prop held in the hand of the first person in `cast` (girl/boy/man/lady/dada/dadi/mother/rishi), from {$props} ("lantern" for night curiosity, "diya" for worship/storytelling, "none" otherwise).
    - `ambient`: one of {$ambients}.
    - `name`: required 1-3 word character/scene title in the output language (e.g. "पिप्पलाद", "शनि देव", "भक्त की भक्ति").
    - `line`: crisp storytelling narration 10-18 words (natural spoken rhythm).
    - `highlight`: 1-2 important words copied verbatim from `line` (glows gold).
- `moral`: story lesson in 4-10 words.
- `outro`: voiceover 12-22 words: concise moral + comment prompt.
- `question`: same question in 4-9 words for screen.
- `caption`: 1-2 short post lines (max 2 emojis; no "like/follow/share/comment YES").
- `hashtags`: 5-8 relevant hashtags. No #viral/#trending/#fyp.
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this 2D cutout storybook katha into {$langPrompt}. LANGUAGE RULE: every non-English field (including `badges`, `points`, `say`, `name`, `line`, `highlight`, `question_hook`, `moral`) must strictly be in {$scriptRule}
Keep EXACT English values for `theme`, `stage`, `persona`, `cast`, `actions`, `pose`, `speaker`, `object`, `focus`, `prop`, `ambient`, and `type`.
Copy `highlight` words verbatim from translated `line`. Hashtags may be in English.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You choreograph viral 2D cutout animated Indian mythological reels (45-70 seconds) in {$langPrompt}.
LANGUAGE RULE: narration/titles/labels/badges must strictly be in {$scriptRule}. Visual choreography keys (`theme`, `stage`, `persona`, `cast`, `pose`, `focus`, `prop`, `ambient`, `type`) stay in English.
Topic: {$topic}

Choreography & Safety rules:
- Use visual storytelling hooks (e.g. child + elder asking why, or dramatic moment) with consistent characters across scenes.
- Do not invent fake scripture verses or promise guaranteed worldly results; keep devotional respect.
- Voiceover lines (`intro`, `overview`, `line`, `outro`) are read by TTS: NO emoji, NO symbols, write numbers in words.

{$schema}
PROMPT;
        }

        return $this->generateStoryLoop($prompt, $language, $scriptRule, fn (array $raw) => $this->cutoutStorybookFromRaw($raw, $count, $source));
    }

    /**
     * Topic → 🎬 AI Cinematic Video: har drishya ke liye AI image-generation scene prompt + camera motion + katha voiceover.
     */
    public function generateAiSceneKatha(string $topic, string $language = 'hindi', int $count = 0, ?array $source = null, array $recent = []): array
    {
        if (trim($topic) === '' && ! $source) {
            $topic = $this->autoKathaTopic($recent);
        }
        [$count, $countRule] = $this->toonCount($count, $source, 'scenes');
        $themes = implode('|', self::TOON_THEMES);
        $effects = implode('|', self::TOON_EFFECTS);
        $cameras = implode('|', self::AI_SCENE_CAMERAS);
        $themeHint = self::TOON_THEME_HINT;
        $personas = $this->personaHint();
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.';

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word title of the katha.
- `subtitle`: 2-4 word subtitle.
- `tag`: 1-3 word devotional badge shown on top (e.g. "दिव्य कथा", "पौराणिक रहस्य").
- `theme`: one of {$themes} — colour mood ({$themeHint}).
- `persona`: narrator voice fitting the mood, one of: {$personas}.
- `image_query`: 16-28 vivid ENGLISH words describing the main cinematic devotional cover & opening painting (setting, lighting, divine atmosphere, colours — NO text/words/letters).
- `question_hook`: curiosity question shown on screen at the start, 4-10 words, ends with "?".
- `hook`: 4-9 words thumbnail mystery line (no emoji).
- `intro`: voiceover 12-22 words — open with curiosity hook and mystery question.
- `source`: 1-3 word sacred source or scene header (e.g. "प्राचीन कथा", "शिव पुराण"), or "".
- `overview`: voiceover 12-22 words — promise the secret and draw viewers into the story.
- `items`: {$countRule} cinematic story scenes in sequence (setup → turning point → secret reveal → divine blessing). If an upay/takeaway naturally fits at the end, the LAST scene may be `type` "upay". Each scene:
    - `type`: "story" or "upay" (optional, only for last scene).
    - `points`: only for type "upay": 1-3 short belief-based points (3-8 words each); [] otherwise.
    - `name`: 2-4 words short title shown on the scene card.
    - `line`: voiceover 16-28 words narrating this cinematic moment warmly.
    - `highlight`: 1-2 important words copied verbatim from `line`.
    - `image_query`: 16-28 vivid ENGLISH words for AI digital painting of THIS exact scene (subject, Indian temple/nature/mythological setting, dramatic lighting, camera angle, colours — NO text, letters, or numbers). Make every scene visually distinct!
    - `camera`: one of {$cameras} (vary across consecutive scenes for smooth motion).
    - `effect`: one of {$effects}.
- `moral`: story lesson in 4-12 words shown on screen at the end.
- `outro`: voiceover 14-26 words: the lesson + warm question asking viewers to comment.
- `question`: same question in 5-10 words for screen.
- `caption`: 1-2 short post lines (max 2 emojis; no "like/follow/share/comment YES").
- `hashtags`: 5-8 relevant hashtags. No #viral/#trending/#fyp.
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this cinematic Indian katha script into {$langPrompt}. LANGUAGE RULE: every text value in title/subtitle/tag/question_hook/hook/intro/source/overview/name/line/highlight/points/moral/outro/question/caption must be in {$scriptRule}
Keep the EXACT English values for `theme`, `persona`, `image_query` (both top-level and inside each item), `camera`, `effect`, and `type`.
Keep the same number of scenes. `highlight` words must be copied exactly from the translated `line`. Hashtags may be in English.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You are a cinematic Indian spiritual storyteller creating AI-illustrated vertical katha reels (50-80 seconds) in {$langPrompt}.
LANGUAGE RULE (most important): every narration/title/caption text value must be in {$scriptRule}. ONLY `image_query`, `theme`, `persona`, `camera`, `effect`, and `type` stay in English.
Topic: {$topic}

Story & Safety rules:
- Open with a strong curiosity question; reveal the real story secret in the second half.
- Respectful, warm storytelling; keep scriptures authentic without inventing fake verses.
- Traditions are beliefs ("माना जाता है", "कथा के अनुसार"), never certain guarantees of money, marriage, job, or cures. No fear, curses, or paid remedies.
- Voiceover lines (`intro`, `overview`, `line`, `outro`) are read by TTS: NO emoji, NO symbols, write numbers in words.

{$schema}
PROMPT;
        }

        return $this->generateStoryLoop($prompt, $language, $scriptRule, fn (array $raw) => $this->aiSceneFromRaw($raw, $count, $source, 'ai_scene'));
    }

    /**
     * 🏠 Vastu topic → AI Cinematic video script (Animated Katha ka 'ai_scene' engine): har niyam ek drishya,
     * apni AI painting (sundar Indian ghar, sahi disha) + camera motion; ant me upay. Hindi pehle, Gujarati = anuvaad.
     */
    public function generateVastuVideo(string $topic, string $language = 'hindi', ?array $source = null): array
    {
        [$count, $countRule] = $this->toonCount(0, $source, 'vastu rules');
        $themes = implode('|', self::TOON_THEMES);
        $effects = implode('|', self::TOON_EFFECTS);
        $cameras = implode('|', self::AI_SCENE_CAMERAS);
        $themeHint = self::TOON_THEME_HINT;
        $personas = $this->personaHint();
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.';

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word title (e.g. "तिजोरी की सही दिशा").
- `subtitle`: 2-4 word subtitle (e.g. "वास्तु के नियम").
- `tag`: 1-2 word badge, e.g. "वास्तु शास्त्र".
- `theme`: one of {$themes} — colour mood ({$themeHint}).
- `persona`: narrator voice, one of: {$personas}. Prefer a clear, trustworthy explainer voice.
- `image_query`: 18-30 vivid ENGLISH words for the cover & opening image: a beautiful, warm, well-lit Indian home scene that matches the topic (NO text/letters/numbers).
- `question_hook`: big curiosity question on screen at the start, 4-10 words, ends with "?" (e.g. "क्या आपकी तिजोरी गलत दिशा में है?").
- `hook`: 4-9 words cover line (no emoji).
- `intro`: voiceover 12-22 words — a relatable hook that makes the viewer check their own home.
- `source`: 1-3 word heading for the second scene (e.g. "वास्तु शास्त्र के अनुसार").
- `overview`: voiceover 12-22 words — why this part of the home matters in Vastu; promise the rules.
- `items`: {$countRule} Vastu rules, one per scene, clear and practical (direction, placement, do / don't). The LAST item should be `type` "upay": one simple, free remedy. Each item:
    - `type`: "story" (a rule) or "upay" (only the last one).
    - `points`: only for "upay": 1-3 short steps (3-8 words each); [] otherwise.
    - `name`: 2-5 words shown on screen — the rule itself (e.g. "उत्तर दिशा में तिजोरी").
    - `line`: voiceover 16-28 words explaining the rule and its believed benefit.
    - `highlight`: 1-2 important words copied verbatim from `line`.
    - `image_query`: 18-30 vivid ENGLISH words for a photorealistic AI image of THIS exact rule inside an Indian home (the object, the room, the direction/light, e.g. "golden steel locker in a bright north-facing room"). NO text, letters, numbers, arrows or compass labels. Every scene visually different!
    - `dir`: the direction this rule is about, one of north|northeast|east|southeast|south|southwest|west|northwest|center|none (shown on an animated compass).
    - `kind`: "do" (sahi — karein) or "dont" (galat — na karein); mix both across the video.
    - `camera`: one of {$cameras} (vary across consecutive scenes).
    - `effect`: one of {$effects}.
- `moral`: the key takeaway in 4-12 words shown at the end.
- `outro`: voiceover 14-26 words: the takeaway + ask viewers to comment which rule they follow or which room they want next.
- `question`: same question in 5-10 words for the screen.
- `caption`: 1-2 short post lines (max 2 emojis; no "like/follow/share/comment YES").
- `hashtags`: 5-8 relevant hashtags (#vastu #vastutips …). No #viral/#trending/#fyp.
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this Vastu video script into {$langPrompt}. LANGUAGE RULE: every text value in title/subtitle/tag/question_hook/hook/intro/source/overview/name/line/highlight/points/moral/outro/question/caption must be in {$scriptRule}
Keep the EXACT English values for `theme`, `persona`, `image_query` (top-level and in each item), `dir`, `kind`, `camera`, `effect` and `type`.
Keep the same number of items. `highlight` words must be copied exactly from the translated `line`. Hashtags may be in English.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You are a popular Indian Vastu Shastra explainer making short, AI-illustrated vertical videos (40-70 seconds) in {$langPrompt}.
LANGUAGE RULE (most important): every narration/title/caption text value must be in {$scriptRule}. ONLY `image_query`, `theme`, `persona`, `dir`, `kind`, `camera`, `effect` and `type` stay in English.
Topic: {$topic}

Rules:
- Use only well-known, traditional Vastu guidance (directions, placement, cleanliness). Do not invent strange rules.
- Benefits are beliefs ("माना जाता है", "वास्तु के अनुसार"), never guarantees of money, marriage, job or cures. No fear, no curses, no paid remedies, no product selling, no demolition/renovation advice.
- Practical, easy rules a family can check today in their own home.
- Voiceover lines (`intro`, `overview`, `line`, `outro`) are read by TTS: NO emoji, NO symbols, write numbers and directions in words.

{$schema}
PROMPT;
        }

        return $this->generateStoryLoop($prompt, $language, $scriptRule, fn (array $raw) => $this->vastuFromRaw($raw, $count, $source));
    }

    public const VASTU_DIRS = ['north', 'northeast', 'east', 'southeast', 'south', 'southwest', 'west', 'northwest', 'center', 'none'];

    /** AI Cinematic dhaancha + Vastu ke apne field: har niyam ki disha (compass) aur sahi / galat (stamp). */
    protected function vastuFromRaw(array $raw, int $count, ?array $source): array
    {
        $script = $this->aiSceneFromRaw($raw, $count, $source, 'vastu');
        if (array_is_list($raw) && isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0];
        }
        $rawItems = is_array($raw['items'] ?? null) ? array_values($raw['items']) : [];
        foreach ($script['items'] as $i => &$it) {
            $dir = strtolower(str_replace(['-', ' ', '_'], '', (string) ($source['items'][$i]['dir'] ?? $rawItems[$i]['dir'] ?? 'none')));
            $it['dir'] = in_array($dir, self::VASTU_DIRS, true) ? $dir : 'none';
            $kind = (string) ($source['items'][$i]['kind'] ?? $rawItems[$i]['kind'] ?? 'do');
            $it['kind'] = $kind === 'dont' ? 'dont' : 'do';
        }
        unset($it);
        if ($source && isset($source['look'])) {
            $script['look'] = $source['look'];
        }

        return $script;
    }

    /**
     * Topic → 📜 Katha: poori video ek kahani ki tarah (point-wise list nahi) — drishya-dar-drishya,
     * bhagwan + log (vector kirdaar) stage par, bolne wale ke upar speech bubble, ant me seekh (moral).
     * Dhaancha Animated Katha jaisa (intro, overview, items = drishya, outro) — awaaz, save, auto-post sab wahi.
     */
    public function generateStoryKatha(string $topic, string $language = 'hindi', int $count = 0, ?array $source = null, array $recent = []): array
    {
        if (trim($topic) === '' && ! $source) {
            $topic = $this->autoKathaTopic($recent);
        }
        [$count, $countRule] = $this->toonCount($count, $source, 'scenes');
        $cast = self::storyCast();
        $deities = implode('|', array_keys(array_filter($cast, fn ($c) => ($c['type'] ?? '') === 'deity')));
        $humans = implode('|', array_keys(array_filter($cast, fn ($c) => ($c['type'] ?? '') === 'human')));
        $themes = implode('|', self::TOON_THEMES);
        $effects = implode('|', self::TOON_EFFECTS);
        $scenes = implode('|', self::STORY_SCENES);
        $actions = implode('|', self::STORY_ACTIONS);
        $themeHint = self::TOON_THEME_HINT;
        $personas = $this->personaHint();
        $langPrompt = $this->langPrompt($language);
        $scriptRule = $language === 'gujarati'
            ? 'Gujarati script (ગુજરાતી લિપિ) ONLY — natural spoken Gujarati. No Hindi/Devanagari, no English words, no Roman letters.'
            : 'Hindi in Devanagari script ONLY. No English words, no Roman letters.';

        $schema = <<<SCHEMA
Return ONLY one raw JSON object with keys:
- `title`: 2-5 word title of the katha.
- `subtitle`: 2-4 word subtitle.
- `tag`: 1-3 word label shown on top (e.g. "पौराणिक कथा", "भक्ति कथा").
- `theme`: one of {$themes} — colour mood ({$themeHint}).
- `deity`: the main god/goddess of this katha, one of {$deities}, or "none".
- `persona`: the narrator voice that best fits this katha's mood (heroic, motherly, sweet, calm…), one of: {$personas}.
- `image_query`: 12-20 vivid ENGLISH words describing the scenic temple/sacred setting for the opening & cover backdrop (no characters, no text/letters).
- `characters`: object — for EVERY character key you use in any scene, its on-screen name in the output language (2-3 words), e.g. {"shiv": "महादेव", "boy": "छोटा मोहन", "dadi": "दादी माँ"}.
- `question_hook`: the BIG curiosity question shown huge on screen in the first seconds, 4-10 words, ends with "?" (e.g. "मंदिर में घंटी क्यों बजाते हैं?", "हनुमान जी को सिंदूर क्यों चढ़ता है?").
- `hook`: 4-9 words for the thumbnail — a mystery/question that makes people stop scrolling ("इसके पीछे छुपा है बड़ा राज़"), no emoji.
- `intro`: voiceover 12-22 words — OPEN WITH THE QUESTION and curiosity, not with the answer: "क्या आपने कभी सोचा है… ऐसा क्यों होता है? इसके पीछे क्या राज़ है?"
- `source`: 1-3 word heading for the second scene (e.g. "इसका रहस्य", "कथा आरंभ"), or "".
- `overview`: voiceover 12-22 words — promise the secret and lead into the story ("इसका जवाब छुपा है एक प्राचीन कथा में… बहुत समय पहले…"). Keep the viewer waiting for the answer.
- `items`: {$countRule} scenes IN ORDER — one flowing story: setup → problem / twist → the secret is revealed (the answer to the question) → blessing. NOT a list of points or tips; never number them. Reveal the full answer only in the second half, so people keep watching.
  If the topic naturally has an upay / what-to-do (rituals, remedies, rules), the LAST 1 scene may be `type` "upay" (see below); otherwise all scenes are "story". Each scene:
    - `type`: "story" (a story scene) or "upay" (the practical takeaway, max one, at the end).
    - `points`: only for type "upay": 1-3 short practical steps, 3-8 words each (e.g. "पूजा से पहले घंटी बजाएं"), worded as beliefs, never promises. Empty array for story scenes.
    - `scene`: where it happens, from: {$scenes}
        temple = inside a mandir · home = inside a house (family, puja corner) · village = village street · forest = forest path · river = river bank / ghat
        kailash = snowy Mount Kailash · devlok = heaven among golden clouds · night = night sky with diya · sunrise = morning sun
      Change the scene when the story moves; never more than 2 scenes in a row in the same place.
    - `cast`: 1-3 character keys on screen, from gods: {$deities} · people: {$humans}. Keep the same characters through the story (a story usually has 2-3 main characters).
    - `speaker`: the cast key who speaks in this scene, or "narrator".
    - `say`: 2-8 words shown in a speech bubble — the most important words the speaker says (a short dialogue), or "" when speaker is narrator.
    - `action`: one of {$actions} — talk = speaking · enter = arrives · appear = a god appears in divine light · bless = god blesses · pray = folded hands, devotion · walk = going somewhere.
    - `name`: 2-4 words — a short caption of the moment (e.g. "मंदिर की घंटी").
    - `line`: voiceover 16-30 words narrating this scene like a storyteller; may include a short dialogue in quotes.
    - `highlight`: 1-2 important words copied exactly from `line`.
    - `image_query`: 12-20 vivid ENGLISH words describing ONLY the scenic background environment of this scene (lighting, temple/river/forest/sky backdrop — NO characters, NO text).
    - `effect`: one of {$effects} — background mood of the scene.
- `moral`: the lesson of the katha in 4-12 words, shown at the end.
- `outro`: voiceover 14-26 words: the moral in one line + a genuine question to viewers for the comments.
- `question`: the same question in 5-10 words, for the screen.
- `caption`: 1-2 short lines for the post, max 2 emojis. Never ask to like, share, follow, tag or "comment YES".
- `hashtags`: 5-8 relevant hashtags. No #viral/#trending/#fyp.
SCHEMA;

        if ($source) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            $prompt = <<<PROMPT
Translate this animated katha script into {$langPrompt}. LANGUAGE RULE: every text value must be in {$scriptRule}
Keep the same meaning, the same number of scenes and the same values for theme, deity, persona, scene, cast, speaker, action and effect (keys stay in English).
Translate the `characters` names, `say`, `name`, `line`, `points`, `question_hook`, `moral` and all other text. Keep each scene's `type`. `highlight` words must be copied exactly from the translated `line`. Hashtags may be in English.

{$json}

{$schema}
PROMPT;
        } else {
            $prompt = <<<PROMPT
You are a warm Indian kathavachak who makes short animated katha reels (about 50-80 seconds) for families in {$langPrompt}.
LANGUAGE RULE (most important): every text value must be in {$scriptRule}
Topic: {$topic}

Story rules:
- Hook first: the video starts with a "why / what is the secret" question and keeps the answer hidden until the second half (curiosity keeps people watching).
- Tell the WHOLE topic as ONE story with characters and scenes — even if the topic is a question, a rule or a "why" (e.g. "why do we ring the temple bell" → a grandson asks his grandmother at the temple, she tells the old katha, the secret is revealed, then the upay). Never make a numbered list.
- If the topic is a well-known katha from the Puranas / Ramayana / Mahabharata, tell it faithfully and simply in your own words. Do not copy a film or TV serial; do not invent fake scripture verses.
- Gods are shown with deep respect: they may speak a few gentle words and bless. No jokes about gods.
- Traditions are beliefs ("माना जाता है", "कथा के अनुसार"), never certain promises. Never promise money, a job, marriage, children or cures. No fear, curses or threats. Nothing to buy, no links.
- Voiceover lines are read by TTS: no emoji, no symbols, numbers in words.

{$schema}
PROMPT;
        }

        $tries = 0;
        $bad = null;
        do {
            $raw = $this->callGeminiJson($prompt . ($tries ? "\n\nYOUR PREVIOUS ANSWER WAS REJECTED ({$bad}). Rewrite it fully. Every single letter must be in {$scriptRule}" : ''), 200);
            $script = $this->storyFromRaw($raw, $count, $source, $cast);
            $bad = $this->toonScriptIssue($script, $language);
        } while ($bad && ! str_starts_with($bad, 'galat akshar') && ++$tries < 3);

        if ($bad) {
            if (! str_starts_with($bad, 'galat akshar')) {
                throw new \RuntimeException("AI ki katha adhuri ya galat bhasha me hai ({$bad}) — dobara \"Script banao\" dabao.");
            }
            $script['warning'] = $bad;
        }

        return $script;
    }

    /** AI ka JSON → AI Cinematic / Storybook Video script: har drishya ke liye AI painting prompt, camera motion aur seekh. */
    protected function aiSceneFromRaw(array $raw, int $count, ?array $source, string $style = 'ai_scene'): array
    {
        if (array_is_list($raw) && isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0];
        }
        $script = $this->normalizeToonKatha($raw, $count);
        $s = fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) (is_array($v) ? implode(' ', $v) : $v)));
        $rawItems = is_array($raw['items'] ?? null) ? array_values($raw['items']) : [];

        $script['style'] = $style;
        $script['setting'] = 'temple';
        $script['action'] = 'none';
        $script['image_query'] = mb_substr($s($raw['image_query'] ?? '') ?: ($script['image_query'] ?: $script['title']), 0, 180);
        $script['moral'] = mb_substr($s($raw['moral'] ?? ''), 0, 120);
        $script['question_hook'] = mb_substr($s($raw['question_hook'] ?? ''), 0, 90);

        $last = count($script['items']) - 1;
        foreach ($script['items'] as $i => &$it) {
            $r = $rawItems[$i] ?? [];
            $pts = array_values(array_filter(array_map(fn ($p) => mb_substr($s($p), 0, 60), is_array($r['points'] ?? null) ? $r['points'] : [])));
            $it['type'] = $i === $last && $s($r['type'] ?? '') === 'upay' && $pts ? 'upay' : 'story';
            $it['points'] = $it['type'] === 'upay' ? array_slice($pts, 0, 3) : [];
            if ($it['name'] === '' && $it['line'] !== '') {
                $it['name'] = mb_substr(implode(' ', array_slice(preg_split('/\s+/u', $it['line'], -1, PREG_SPLIT_NO_EMPTY), 0, 2)), 0, 30);
                $it['hide_badge'] = true;
            }
            $it['image_query'] = mb_substr($s($r['image_query'] ?? '') ?: ($it['image_query'] ?: $script['image_query']), 0, 180);
            $cam = $s($r['camera'] ?? '');
            $it['camera'] = in_array($cam, self::AI_SCENE_CAMERAS, true)
                ? $cam
                : self::AI_SCENE_CAMERAS[$i % count(self::AI_SCENE_CAMERAS)];
            $amb = $s($r['ambient'] ?? '');
            $it['ambient'] = in_array($amb, self::STORYBOOK_AMBIENTS, true)
                ? $amb
                : self::STORYBOOK_AMBIENTS[$i % count(self::STORYBOOK_AMBIENTS)];
        }
        unset($it);

        if ($source) {
            foreach (['theme', 'image_query'] as $k) {
                $script[$k] = $source[$k] ?? $script[$k];
            }
            foreach ($script['items'] as $i => &$it) {
                foreach (['image_query', 'camera', 'ambient', 'effect', 'type'] as $k) {
                    if (isset($source['items'][$i][$k])) {
                        $it[$k] = $source['items'][$i][$k];
                    }
                }
            }
            unset($it);
        }

        return $this->withPersona($script, $raw, $source);
    }

    /**
     * AI ke diye naam ("hanuman_ji", "Lord Shiva", "narad_muni", "maa", "raja harishchandra") → cutout kirdaar ki key.
     * Shabd-dar-shabd milaan (tukde par nahi): "hari" kabhi "harishchandra" me, ya "man" "woman" me nahi fansta.
     * Pehle wo shabd jo khud ek key hai (hanuman, narad, shiv…), phir upnaam. Kuch na mile to null — galat kirdaar kabhi nahi.
     */
    public const CUTOUT_ALIASES = [
        'shiv'      => ['shiva', 'mahadev', 'mahadeva', 'shankar', 'bholenath', 'bhole', 'neelkanth', 'rudra', 'mahakal'],
        'krishna'   => ['kanha', 'kanhaiya', 'govind', 'gopal', 'murlidhar', 'keshav', 'shyam', 'vasudev'],
        'hanuman'   => ['hanumat', 'bajrang', 'bajrangbali', 'pavanputra', 'maruti', 'anjaney'],
        'ganesh'    => ['ganesha', 'ganpati', 'ganapati', 'vinayak', 'gajanan', 'lambodar'],
        'shani'     => ['shanidev', 'shanidevta'],
        'ram'       => ['rama', 'raghav', 'raghunath', 'shriram'],
        'sita'      => ['janaki', 'vaidehi', 'maithili'],
        'radha'     => ['radhika', 'radharani'],
        'parvati'   => ['gauri', 'uma', 'sati'],
        'durga'     => ['kali', 'ambika', 'amba', 'ambe', 'bhavani', 'chandi', 'devi'],
        'lakshmi'   => ['laxmi', 'mahalakshmi', 'kamala'],
        'saraswati' => ['sharda', 'sharada'],
        'vishnu'    => ['hari', 'narayan', 'narayana'],
        'narad'     => ['narada', 'devarshi'],
        'king'      => ['raja', 'maharaja', 'emperor', 'samrat', 'kubera', 'kuber', 'dashrath', 'dasharath', 'harishchandra', 'janak', 'indra', 'prince', 'rajkumar', 'yama', 'yamraj'],
        'asura'     => ['asur', 'demon', 'rakshasa', 'rakshas', 'ravan', 'ravana', 'hiranyakashipu', 'bhasmasur', 'mahishasur', 'daitya', 'kans', 'kansa'],
        'rishi'     => ['muni', 'sage', 'sadhu', 'guru', 'pandit', 'brahmin', 'brahman', 'pujari', 'priest', 'sant', 'saint', 'tapasvi', 'yogi', 'pippalad', 'sudama', 'valmiki', 'vashishtha', 'vishwamitra', 'durvasa', 'brahma'],
        'boy'       => ['child', 'kid', 'balak', 'son', 'grandson', 'beta', 'prahlad', 'dhruv', 'dhruva', 'nachiketa'],
        'girl'      => ['balika', 'daughter', 'granddaughter', 'beti'],
        'mother'    => ['maa', 'mata', 'mom', 'yashoda', 'kaushalya', 'anjana', 'kunti'],
        'dadi'      => ['grandmother', 'grandma', 'nani', 'bua'],
        'dada'      => ['grandfather', 'grandpa', 'nana', 'babaji'],
        'lady'      => ['woman', 'wife', 'patni', 'shabari', 'sabari', 'meera', 'meerabai', 'bhaktin'],
        'man'       => ['bhakt', 'bhakta', 'devotee', 'villager', 'farmer', 'kisan', 'husband', 'pati', 'merchant', 'sevak'],
        'baby_glow' => ['baby', 'infant', 'shishu', 'newborn'],
        'owl'       => ['ullu', 'bird'],
        'hollow_eyes' => ['eyes'],
    ];

    protected function resolveCutoutActorKey(string $raw): ?string
    {
        $k = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $raw), '_'));
        if ($k === '') {
            return null;
        }
        if (in_array($k, self::CUTOUT_CAST, true)) {
            return $k;
        }
        $words = array_values(array_filter(explode('_', $k), fn ($w) => $w !== ''));
        // "grand_mother" / "old_woman" jaise do shabd → pehle bade rishte pehchaano
        $joined = implode('', $words);
        foreach (['grandmother' => 'dadi', 'grandfather' => 'dada', 'oldwoman' => 'dadi', 'oldman' => 'dada', 'babyglow' => 'baby_glow', 'holloweyes' => 'hollow_eyes'] as $needle => $key) {
            if (str_contains($joined, $needle)) {
                return $key;
            }
        }
        // "demon_king_ravan" → asura (raja nahi): rakshas ka shabd sab se pehle
        if (array_intersect($words, ['asura', ...self::CUTOUT_ALIASES['asura']])) {
            return 'asura';
        }
        // "parvati_mata" → parvati (maa nahi): jo shabd khud key hai wo upnaam se pehle
        foreach ($words as $w) {
            if (in_array($w, self::CUTOUT_CAST, true)) {
                return $w;
            }
        }
        // Naam aksar ant me hota hai ("bhakt_prahlad" → boy, "raja_harishchandra" → king) — peeche se dekho
        foreach (array_reverse($words) as $w) {
            foreach (self::CUTOUT_ALIASES as $key => $names) {
                if (in_array($w, $names, true)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** AI ka JSON → 🎭 2D Cutout Animation Storybook script (stages, actors, poses, focus, props, stage objects, leaf badges). */
    protected function cutoutStorybookFromRaw(array $raw, int $count, ?array $source): array
    {
        if (array_is_list($raw) && isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0];
        }
        $script = $this->normalizeToonKatha($raw, $count);
        $s = fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) (is_array($v) ? implode(' ', $v) : $v)));
        $rawItems = is_array($raw['items'] ?? null) ? array_values($raw['items']) : [];

        $script['style'] = 'storybook_2d';
        $script['setting'] = 'temple';
        $script['action'] = 'none';
        $st = $s($raw['stage'] ?? '');
        $script['stage'] = in_array($st, self::CUTOUT_STAGES, true) ? $st : 'peepal_night';
        $script['moral'] = mb_substr($s($raw['moral'] ?? ''), 0, 120);
        $script['question_hook'] = mb_substr($s($raw['question_hook'] ?? ''), 0, 90);

        $last = count($script['items']) - 1;
        $prevCast = ['rishi'];
        foreach ($script['items'] as $i => &$it) {
            $r = $rawItems[$i] ?? [];
            $pts = array_values(array_filter(array_map(fn ($p) => mb_substr($s($p), 0, 60), is_array($r['points'] ?? null) ? $r['points'] : [])));
            $it['type'] = $i === $last && $s($r['type'] ?? '') === 'upay' && $pts ? 'upay' : 'story';
            $it['points'] = $it['type'] === 'upay' ? array_slice($pts, 0, 3) : [];
            if ($it['name'] === '' && $it['line'] !== '') {
                $it['name'] = mb_substr(implode(' ', array_slice(preg_split('/\s+/u', $it['line'], -1, PREG_SPLIT_NO_EMPTY), 0, 2)), 0, 30);
                $it['hide_badge'] = true;
            }
            $badges = array_values(array_filter(array_map(fn ($b) => mb_substr($s($b), 0, 24), is_array($r['badges'] ?? null) ? $r['badges'] : [])));
            $it['badges'] = array_slice($badges, 0, 3);
            $ist = $s($r['stage'] ?? '');
            $it['stage'] = in_array($ist, self::CUTOUT_STAGES, true) ? $ist : $script['stage'];

            $rawCast = is_array($r['cast'] ?? null) ? $r['cast'] : preg_split('/[\s,|]+/', (string) ($r['cast'] ?? ''));
            $cast = [];
            foreach ($rawCast as $rk) {
                if ($resolved = $this->resolveCutoutActorKey($s($rk))) {
                    $cast[] = $resolved;
                }
            }
            $cast = array_values(array_unique($cast));
            $it['cast'] = $prevCast = array_slice($cast ?: $prevCast, 0, 3);

            $pose = $s($r['pose'] ?? '');
            $it['pose'] = in_array($pose, self::CUTOUT_POSES, true) ? $pose : 'talk';

            // AI aksar actions me wahi kachcha naam likhta hai jo cast me ("shani_dev" => "bless") — use bhi key par lao
            $rawActions = [];
            foreach (is_array($r['actions'] ?? null) ? $r['actions'] : [] as $name => $act) {
                if (($ak = $this->resolveCutoutActorKey((string) $name)) && ! isset($rawActions[$ak])) {
                    $rawActions[$ak] = $s($act);
                }
            }
            $actions = [];
            foreach ($it['cast'] as $ck) {
                $pa = $rawActions[$ck] ?? $it['pose'];
                $actions[$ck] = in_array($pa, self::CUTOUT_POSES, true) ? $pa : $it['pose'];
            }
            $it['actions'] = $actions;

            $sp = $this->resolveCutoutActorKey($s($r['speaker'] ?? '')) ?: 'narrator';
            $it['speaker'] = in_array($sp, $it['cast'], true) ? $sp : 'narrator';
            $it['say'] = mb_substr($s($r['say'] ?? ''), 0, 65);

            $obj = $s($r['object'] ?? '');
            $it['object'] = in_array($obj, self::CUTOUT_OBJECTS, true) ? $obj : 'none';
            $focus = $s($r['focus'] ?? '');
            $it['focus'] = in_array($focus, self::CUTOUT_FOCUSES, true) ? $focus : 'wide';
            // Khokhle ka close-up tabhi jab wahan ullu / aankhen hon — warna camera khaali ped par ja atakta
            if ($it['focus'] === 'top_hollow' && $it['object'] !== 'owl_hollow' && ! array_intersect(['owl', 'hollow_eyes'], $it['cast'])) {
                $it['focus'] = 'center';
            }
            $prop = $s($r['prop'] ?? '');
            $it['prop'] = in_array($prop, self::CUTOUT_PROPS, true) ? $prop : 'none';
            $amb = $s($r['ambient'] ?? '');
            $it['ambient'] = in_array($amb, self::STORYBOOK_AMBIENTS, true) ? $amb : self::STORYBOOK_AMBIENTS[$i % count(self::STORYBOOK_AMBIENTS)];
        }
        unset($it);

        if ($source) {
            foreach (['theme', 'stage'] as $k) {
                $script[$k] = $source[$k] ?? $script[$k];
            }
            foreach ($script['items'] as $i => &$it) {
                foreach (['stage', 'cast', 'actions', 'pose', 'speaker', 'object', 'focus', 'prop', 'ambient', 'type'] as $k) {
                    if (isset($source['items'][$i][$k])) {
                        $it[$k] = $source['items'][$i][$k];
                    }
                }
            }
            unset($it);
        }

        foreach ($script['items'] as &$it) {
            if (($it['speaker'] ?? 'narrator') === 'narrator') {
                $it['say'] = '';
            }
        }
        unset($it);

        return $this->withPersona($script, $raw, $source);
    }

    /** AI ka JSON → Katha script: drishya, kirdaar (sirf jinke chitra hain), bolne wala, seekh. */
    protected function storyFromRaw(array $raw, int $count, ?array $source, array $cast): array
    {
        if (array_is_list($raw) && isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0];
        }
        $script = $this->normalizeToonKatha($raw, $count);
        $s = fn ($v) => trim((string) (is_array($v) ? implode(' ', $v) : $v));
        $rawItems = is_array($raw['items'] ?? null) ? array_values($raw['items']) : [];
        $keys = array_keys($cast);

        $script['style'] = 'story';
        $script['setting'] = 'temple';
        $script['action'] = 'none';
        $script['image_query'] = mb_substr($s($raw['image_query'] ?? '') ?: $script['image_query'], 0, 180);
        $deity = $s($raw['deity'] ?? '');
        $script['deity'] = in_array($deity, $keys, true) && ($cast[$deity]['type'] ?? '') === 'deity' ? $deity : 'none';
        $script['moral'] = mb_substr($s($raw['moral'] ?? ''), 0, 120);
        $script['question_hook'] = mb_substr($s($raw['question_hook'] ?? ''), 0, 90);

        $used = [];
        $prev = [];
        $last = count($script['items']) - 1;
        foreach ($script['items'] as $i => &$it) {
            $r = $rawItems[$i] ?? [];
            // Upay sirf aakhri drishya me (ek hi) — warna kahani beech me tootti
            $pts = array_values(array_filter(array_map(fn ($p) => mb_substr($s($p), 0, 60), is_array($r['points'] ?? null) ? $r['points'] : [])));
            $it['type'] = $i === $last && $s($r['type'] ?? '') === 'upay' && $pts ? 'upay' : 'story';
            $it['points'] = $it['type'] === 'upay' ? array_slice($pts, 0, 3) : [];
            if ($it['name'] === '' && $it['line'] !== '') {
                $it['name'] = mb_substr(implode(' ', array_slice(preg_split('/\s+/u', $it['line'], -1, PREG_SPLIT_NO_EMPTY), 0, 2)), 0, 30);
                $it['hide_badge'] = true;
            }
            $scene = $s($r['scene'] ?? '');
            $it['scene'] = in_array($scene, self::STORY_SCENES, true) ? $scene : self::STORY_SCENES[$i % count(self::STORY_SCENES)];
            $it['image_query'] = mb_substr($s($r['image_query'] ?? '') ?: $it['image_query'], 0, 180);
            $c = array_values(array_unique(array_filter(array_map($s, is_array($r['cast'] ?? null) ? $r['cast'] : preg_split('/[\s,|]+/', (string) ($r['cast'] ?? ''))),
                fn ($k) => in_array($k, $keys, true))));
            $c = array_slice($c ?: ($prev ?: [$script['deity'] !== 'none' ? $script['deity'] : 'boy']), 0, 3);
            $it['cast'] = $prev = $c;
            $sp = $s($r['speaker'] ?? '');
            $it['speaker'] = in_array($sp, $c, true) ? $sp : 'narrator';
            $act = $s($r['action'] ?? '');
            $it['action'] = in_array($act, self::STORY_ACTIONS, true) ? $act : ($it['speaker'] === 'narrator' ? 'enter' : 'talk');
            $it['say'] = $it['speaker'] === 'narrator' ? '' : mb_substr($s($r['say'] ?? ''), 0, 70);
            $used = array_merge($used, $c);
        }
        unset($it);

        $names = is_array($raw['characters'] ?? null) ? $raw['characters'] : [];
        $script['characters'] = [];
        foreach (array_unique($used) as $k) {
            $script['characters'][$k] = mb_substr($s($names[$k] ?? '') ?: (string) ($cast[$k]['name'] ?? $k), 0, 30);
        }

        if ($source) {   // anuvaad: dikhne wali cheezein pehli bhasha jaisi
            foreach (['theme', 'deity', 'image_query'] as $k) {
                $script[$k] = $source[$k] ?? $script[$k];
            }
            foreach ($script['items'] as $i => &$it) {
                foreach (['scene', 'cast', 'speaker', 'action', 'effect', 'type', 'image_query'] as $k) {
                    if (isset($source['items'][$i][$k])) {
                        $it[$k] = $source['items'][$i][$k];
                    }
                }
                if ($it['speaker'] === 'narrator') {
                    $it['say'] = '';
                }
            }
            unset($it);
            foreach (array_keys($source['characters'] ?? []) as $k) {
                $script['characters'][$k] ??= (string) ($cast[$k]['name'] ?? $k);
            }
        }

        return $this->withPersona($script, $raw, $source);
    }

    /** AI ka JSON → Animated Katha jaisi script + kahani ki cheezein (style, scene, child). */
    protected function kahaniFromRaw(array $raw, int $count, ?array $source): array
    {
        if (array_is_list($raw) && isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0];
        }
        $script = $this->normalizeToonKatha($raw, $count);
        $s = fn ($v) => trim((string) (is_array($v) ? implode(' ', $v) : $v));
        $rawItems = is_array($raw['items'] ?? null) ? array_values($raw['items']) : [];

        $script['style'] = 'kahani';
        $script['setting'] = 'nature';
        $script['action'] = 'none';
        $script['child'] = in_array($s($raw['child'] ?? ''), ['boy', 'girl'], true) ? $s($raw['child']) : 'boy';
        $prev = null;
        foreach ($script['items'] as $i => &$it) {
            $scene = $s($rawItems[$i]['scene'] ?? '');
            if (! in_array($scene, self::KAHANI_SCENES, true) || $scene === $prev) {
                // Anjaan ya lagatar dohraya scene → kram se agla (kahani ek jaisi na dikhe)
                $scene = self::KAHANI_SCENES[($i * 3 + 1) % count(self::KAHANI_SCENES)];
                if ($scene === $prev) {
                    $scene = self::KAHANI_SCENES[($i * 3 + 2) % count(self::KAHANI_SCENES)];
                }
            }
            $it['scene'] = $prev = $scene;
        }
        unset($it);

        if ($source) {   // anuvaad: dikhne wali cheezein pehli bhasha jaisi
            $script['child'] = $source['child'] ?? $script['child'];
            $script['theme'] = $source['theme'] ?? $script['theme'];
            foreach ($script['items'] as $i => &$it) {
                foreach (['scene', 'effect', 'icon', 'color'] as $k) {
                    if (isset($source['items'][$i][$k])) {
                        $it[$k] = $source['items'][$i][$k];
                    }
                }
            }
            unset($it);
        }

        return $this->withPersona($script, $raw, $source);
    }

    /** Anuvaad me dikhne wali cheezein (rang, vastu, icon, tasveer) pehli bhasha jaisi hi — dono video ek jaisi dikhen. */
    protected function keepToonVisuals(array $script, array $source): array
    {
        foreach (['style', 'theme', 'setting', 'hero', 'action', 'image_query'] as $k) {
            $script[$k] = $source[$k] ?? $script[$k];
        }
        foreach ($script['items'] as $i => &$it) {
            foreach (['icon', 'color', 'image_query', 'effect', 'entry', 'kind'] as $k) {
                if (isset($source['items'][$i][$k])) {
                    $it[$k] = $source['items'][$i][$k];
                }
            }
        }
        unset($it);

        return $script;
    }

    /** AI ka JSON → saaf script: anjaan values ki jagah default, items ginti tak. */
    protected function normalizeToonKatha(array $raw, int $count): array
    {
        if (array_is_list($raw) && isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0]; // kabhi model object ko array me lapet deta hai
        }
        $s = fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) (is_array($v) ? implode(' ', $v) : $v)));
        $pick = fn ($v, array $allowed) => in_array($s($v), $allowed, true) ? $s($v) : $allowed[0];

        $items = [];
        foreach (array_slice(is_array($raw['items'] ?? null) ? array_values($raw['items']) : [], 0, $count) as $i => $it) {
            $it = is_array($it) ? $it : [];
            $line = $s($it['line'] ?? '');
            $hl = array_values(array_filter(array_map($s, is_array($it['highlight'] ?? null) ? $it['highlight'] : [$it['highlight'] ?? '']),
                fn ($w) => $w !== '' && mb_stripos($line, $w) !== false));
            $items[] = [
                'name'      => $s($it['name'] ?? ''),
                'result'    => $s($it['result'] ?? ''),
                'line'      => $line,
                'icon'      => $pick($it['icon'] ?? '', self::TOON_ICONS),
                'color'     => in_array($s($it['color'] ?? ''), self::TOON_COLORS, true) ? $s($it['color']) : self::TOON_COLORS[$i % count(self::TOON_COLORS)],
                'image_query' => mb_substr($s($it['image_query'] ?? ''), 0, 60),
                // AI na de to bhi har point alag dikhe — kram se alag effect / entry
                'effect'    => in_array($s($it['effect'] ?? ''), self::TOON_EFFECTS, true) ? $s($it['effect']) : self::TOON_EFFECTS[1 + $i % (count(self::TOON_EFFECTS) - 1)],
                'entry'     => in_array($s($it['entry'] ?? ''), self::TOON_ENTRIES, true) ? $s($it['entry']) : self::TOON_ENTRIES[$i % count(self::TOON_ENTRIES)],
                'kind'      => $s($it['kind'] ?? '') === 'dont' ? 'dont' : 'do',
                'highlight' => array_slice($hl ?: array_values(array_filter(preg_split('/\s+/u', $s($it['result'] ?? '')),
                    fn ($w) => mb_strlen($w) > 2 && mb_stripos($line, $w) !== false)), 0, 2),
            ];
        }

        $tags = is_array($raw['hashtags'] ?? null) ? $raw['hashtags'] : preg_split('/[\s,]+/u', (string) ($raw['hashtags'] ?? ''));
        $tags = collect($tags)->map(fn ($t) => '#' . preg_replace('/[^\p{L}\p{M}\p{N}_]/u', '', ltrim(trim((string) $t), '#')))
            ->filter(fn ($t) => mb_strlen($t) > 2)->reject(fn ($t) => preg_match('/viral|trending|fyp/i', $t))
            ->unique(fn ($t) => mb_strtolower($t))->take(8)->implode(' ');

        return [
            'title'    => $s($raw['title'] ?? ''),
            'subtitle' => $s($raw['subtitle'] ?? ''),
            'tag'      => $s($raw['tag'] ?? ''),
            'style'    => $pick($raw['style'] ?? '', self::TOON_STYLES),
            'theme'    => $pick($raw['theme'] ?? '', self::TOON_THEMES),
            'setting'  => $pick($raw['setting'] ?? '', self::TOON_SETTINGS),
            'hero'     => $pick($raw['hero'] ?? '', self::TOON_HEROES),
            'action'   => (function () use ($raw, $pick, $s) {
                $action = $pick($raw['action'] ?? '', self::TOON_ACTIONS);
                // Diye/kitaab/om par dhara girti dikhti thi — wahan pujari haath jode
                return $action === 'offer' && ! in_array($s($raw['hero'] ?? ''), self::TOON_POURABLE, true) ? 'pray' : $action;
            })(),
            'image_query' => mb_substr($s($raw['image_query'] ?? ''), 0, 60),
            'hook'     => $s($raw['hook'] ?? ''),
            'persona'  => isset(GeminiTtsService::PERSONAS[$s($raw['persona'] ?? '')]) ? $s($raw['persona']) : '',
            'intro'    => $s($raw['intro'] ?? ''),
            'source'   => $s($raw['source'] ?? ''),
            'overview' => $s($raw['overview'] ?? ''),
            'items'    => $items,
            'outro'    => $s($raw['outro'] ?? ''),
            'question' => $s($raw['question'] ?? ''),
            'caption'  => trim((string) ($raw['caption'] ?? '')),
            'hashtags' => $tags,
        ];
    }

    /** Script poori aur sahi lipi me? null = theek; warna chhota kaaran. */
    protected function toonScriptIssue(array $script, string $language): ?string
    {
        if ($script['title'] === '' || $script['intro'] === '' || $script['outro'] === '' || count($script['items']) < 3) {
            return 'title/intro/outro ya items khaali';
        }
        $texts = ['intro' => $script['intro'], 'overview' => $script['overview'], 'outro' => $script['outro']];
        foreach ($script['items'] as $i => $it) {
            if ($it['name'] === '' || $it['line'] === '') {
                return 'item ' . ($i + 1) . ' khaali';
            }
            $texts['item ' . ($i + 1)] = $it['line'];
        }
        // Har akshar target lipi ka (matra bhi). Zyadatar doosri lipi = galat bhasha; ek-do shabd me
        // ghusa akshar (AI ki galti, jaise "साधಕ", "मिठाس", dohri matra "अपनीि") = "galat akshar"
        $target = match ($language) { 'english' => 'A-Za-z', 'gujarati' => '\x{0A80}-\x{0AFF}', default => '\x{0900}-\x{097F}' };
        $all = implode(' ', array_merge($texts, [$script['title'], $script['subtitle'], $script['question'], $script['hook'], $script['moral'] ?? ''],
            array_column($script['items'], 'name'), array_column($script['items'], 'result'),
            array_column($script['items'], 'say'), array_values($script['characters'] ?? []), [$script['question_hook'] ?? ''],
            ...array_map(fn ($it) => $it['points'] ?? [], $script['items']),
            ...array_map(fn ($it) => $it['badges'] ?? [], $script['items'])));   // 🍃 patte ke naam bhi sahi lipi me
        $letters = preg_match_all('/[\p{L}\p{M}]/u', $all);
        if ($letters > 0 && preg_match_all('/[' . $target . ']/u', $all) / $letters < 0.9) {
            return 'galat bhasha/lipi';
        }
        preg_match_all('/\S+/u', $all, $m);
        $badWords = array_values(array_unique(array_filter($m[0], fn ($w) => preg_match('/[^' . $target . '\P{L}]|[^' . $target . '\P{M}]/u', $w)
            || preg_match('/[\x{093E}-\x{094C}\x{0962}\x{0963}\x{0ABE}-\x{0ACC}\x{0AE2}\x{0AE3}]{2}/u', $w))));
        if ($badWords) {
            return 'galat akshar: ' . implode(', ', array_slice($badWords, 0, 4));
        }

        // English = asli English, Roman me likhi Hindi (Hinglish) nahi
        if ($language === 'english') {
            $words = preg_split('/\W+/', mb_strtolower(implode(' ', $texts)), -1, PREG_SPLIT_NO_EMPTY);
            $common = ['the', 'is', 'are', 'of', 'and', 'to', 'in', 'a', 'an', 'it', 'this', 'that', 'your', 'you', 'for', 'with', 'on', 'be', 'which', 'believed', 'brings', 'what', 'its'];
            $hits = count(array_filter($words, fn ($w) => in_array($w, $common, true)));
            if ($words && $hits / count($words) < 0.12) {
                return 'English ki jagah Hinglish';
            }
        }

        return null;
    }

    /**
     * 💌 Prem Patra ki love themes (key → AI ke liye matlab). Card ka design (rang/emoji)
     * view me isi key se chunta hai — key badlo to patra/index.blade.php ka THEMES bhi.
     */
    public const PATRA_THEMES = [
        'pehlo_prem'    => 'First love — innocent first love from college days (both adults), shy feelings, the first meeting and first conversation.',
        'pati_patni'    => 'Husband/wife letter — gratitude and deep love for the life partner after years of marriage, small everyday moments together.',
        'long_distance' => 'Long-distance love — partners living in different cities or countries, missing each other, late-night calls, counting days to meet.',
        'judaai'        => 'Separation / breakup — a letter to a love that has ended; pain with dignity, no blame, wishing them happiness, moving on with strength.',
        'ek_tarfi'      => 'One-sided love — a letter never sent, to someone who never knew about this silent love.',
        'maafi'         => 'Sorry letter — apologising to the partner after a fight, admitting the mistake with honesty and promising to change.',
        'proposal'      => 'Confession / proposal — finally admitting love to a close friend and asking them to become the life partner.',
        'anniversary'   => 'Anniversary — celebrating years together, memories from the wedding day until today.',
        'budhapa'       => 'Old-age love — an elderly husband or wife after 40-50 years together; companionship, grey hair, holding hands, still in love.',
        'fauji'         => "Soldier's love — an army man posted at the border writing to his wife (or the wife writing to him); duty, pride and longing.",
        'yaad'          => 'Missing you / memories — remembering beautiful moments together: monsoon rain, old songs, the first gift, a shared cup of tea.',
        'sagai'         => 'Engagement / newly married — dreams for the new life together, nervous excitement, promises for the future.',
    ];

    /**
     * Love letter cards — har card ko ALAG theme. $theme = 'mix' ho to $count alag
     * themes random chuni jaati hain; warna sab cards usi ek theme me (alag kahani).
     */
    public function generatePremPatra(int $count = 3, string $language = 'gujarati', string $theme = 'mix', string $topic = ''): array
    {
        $langPrompt = $this->langPrompt($language);
        $count = max(1, min(12, $count));

        if (isset(self::PATRA_THEMES[$theme])) {
            $assigned = array_fill(0, $count, $theme);
        } else {
            $keys = array_keys(self::PATRA_THEMES);
            shuffle($keys);
            $assigned = array_slice($keys, 0, $count);
        }

        $plan = collect($assigned)
            ->map(fn ($key, $i) => 'Card ' . ($i + 1) . ": theme `{$key}` — " . self::PATRA_THEMES[$key])
            ->implode("\n");
        $topicLine = $topic !== '' ? "Extra direction from the page owner: {$topic}." : '';

        $prompt = <<<PROMPT
You write heart-touching, emotional LOVE LETTERS (prem patra) for Instagram cards in {$langPrompt}.
Generate exactly {$count} letters, one per line of this plan, in the same order. Each letter must clearly feel like its theme:
{$plan}
{$topicLine}

Rules for every letter:
- Written in first person, directly to the beloved ("તું/તમે" or "तुम/आप"), like a real handwritten letter — warm, specific, vivid little details (places, smells, songs, seasons), not generic lines.
- Different story, names and situation in every letter. Vary between a man writing and a woman writing.
- Both people are adults. Never involve minors. Nothing sexual or explicit — romantic and emotional only.
- No real or famous people, no brands, apps, social media handles or phone numbers.
- Sad themes stay hopeful and dignified: no self-harm, no threats, no stalking or obsession.
- `theme`: the theme key from the plan, exactly.
- `hook`: a short line shown above the letter, 4-9 words, makes people stop scrolling (e.g. "એક પત્ર, જે ક્યારેય મોકલી ન શક્યો 💔"). Max 1 emoji, never a flag emoji (flags show as letters on many phones).
- `salutation`: opening address, 2-4 words (e.g. "મારી વહાલી નેહા,").
- `body`: the letter, 90-130 words, 2-3 short paragraphs separated by "\\n\\n".
- `closing`: 2-4 words before the name (e.g. "હંમેશા તારો જ,").
- `signature`: just a common first name (e.g. "આકાશ").
- `caption`: 2-3 short lines with emojis — ask people to tag or send this letter to the person they love, and to save it.
- `hashtags`: 8-12 relevant hashtags (love letter, prem patra, language-specific) in one string.

Return ONLY a raw JSON array of objects with keys: `theme`, `hook`, `salutation`, `body`, `closing`, `signature`, `caption`, `hashtags`.
PROMPT;

        $items = $this->callGeminiJson($prompt, 120);

        // Design theme par chalta hai — AI galat/khaali key de to plan wali key lagao
        foreach ($items as $i => &$item) {
            if (! is_array($item)) {
                continue;
            }
            if (! isset(self::PATRA_THEMES[$item['theme'] ?? ''])) {
                $item['theme'] = $assigned[$i] ?? 'pehlo_prem';
            }
        }
        unset($item);

        return array_values(array_filter($items, 'is_array'));
    }

    /**
     * 🙏 Dharmik Card categories: key → [label (dropdown), about (AI ke liye), anukool templates].
     * Mix mode me har card alag category se. Nayi category bas yahan jodo — dropdown apne aap.
     */
    public const DHARMIK_CATEGORIES = [
        'mantra'    => ['🕉️ Mantra', 'Mantras and stotra lines (Lakshmi, Shiv, Ganesh, Hanuman, Durga, Vishnu, Navgrah, Kuber, Saraswati) — what to chant for what, and how.', ['list']],
        'upay'      => ['🪔 Upay / Totka', 'Simple traditional remedies / upay (diya, tulsi, daan, puja vidhi, what to do on which day) for money, peace at home, career, peace of mind.', ['list']],
        'vastu'     => ['🏠 Vastu Tips', 'Vastu tips for home, main door, kitchen, bedroom, puja room, shop and office — what to keep, where, and what to avoid.', ['list', 'grid']],
        'kem'       => ['❓ Aavu kem karvama aave che?', 'Why do we follow this tradition? (e.g. why touch feet, why ring the temple bell, why tilak, why break a coconut, why tie a raksha sutra) — reasons from scriptures and belief.', ['article']],
        'niyam'     => ['📜 Safalta na niyam', 'Life and success rules / good habits — motivational, practical, wisdom of elders.', ['grid']],
        'chanakya'  => ['🧠 Chanakya Niti', 'Teachings of Chanakya Niti — about money, people to avoid, friendship, success, family (state them as Chanakya\'s teaching, not invented quotes).', ['grid', 'list']],
        'gita'      => ['📖 Bhagavad Gita updesh', 'Teachings of Shri Krishna in the Bhagavad Gita — life lessons, karma, peace of mind (stay true to the Gita; no invented verse numbers).', ['list', 'article']],
        'dev'       => ['🛕 Dev-Devi ni vaato', 'Facts about Gods and Goddesses (Shiv, Krishna, Ram, Hanuman, Ganesh, Mataji, Vishnu) — their symbols, vahan, favourite bhog, names and meanings.', ['article', 'list']],
        'katha'     => ['📜 Pauranik katha', 'A short well-known story from Puranas, Ramayan or Mahabharat with its lesson (Shiv-Parvati, Ganesh, Hanuman, Krishna leela, Prahlad, Dhruv).', ['article']],
        'mandir'    => ['🚩 Prasiddh mandir', 'Famous temples of Gujarat and India (Somnath, Dwarka, Ambaji, Pavagadh, Chotila, Bahucharaji, Shamlaji, Salangpur, Virpur, Dakor, Kashi, Kedarnath) — history, belief, darshan facts.', ['article', 'list']],
        'sant'      => ['🙏 Sant-Mahatma', 'Saints and devotees (Narsinh Mehta, Jalaram Bapa, Mirabai, Bajrang Das Bapa, Sant Tulsidas, Kabir, Sai Baba) — life story and teachings.', ['article', 'list']],
        'graha'     => ['🪐 Navgrah', 'Navgrah beliefs — what each planet gives, its day, colour, daan, mantra, simple ways to make it favourable.', ['list']],
        'rashi'     => ['♈ Rashi swabhav', 'Rashi (zodiac) nature: strengths, lucky colour, lucky number, which deity to worship, which rashi is most loving / hard-working etc. Positive only.', ['grid', 'list']],
        'ank'       => ['🔢 Ank jyotish', 'Numerology (mulank 1-9) — nature, lucky day, colour, deity for each number. Positive only.', ['grid', 'list']],
        'ratna'     => ['💎 Ratna / Rudraksha', 'Gemstones and rudraksha beliefs — which for what, rules of wearing (always advise asking a learned astrologer first; no selling).', ['list']],
        'vruksh'    => ['🌿 Pavitra vruksh-chhod', 'Sacred plants and trees (tulsi, pipal, vad, bili, shami, kela, aanbo) — significance, puja rules, what to do and not do.', ['list', 'article']],
        'puja'      => ['🪷 Puja vidhi / Samagri', 'Puja vidhi and the meaning of puja items (kalash, diya, shankh, nariyal, kumkum, akshat, supari, ghanti, aarti) — how to do puja correctly at home.', ['list', 'article']],
        'vrat'      => ['🌸 Vrat / Tahevar', 'Vrat and festivals — rules, what to do and not do, significance, katha in brief (Ekadashi, Purnima, Pradosh, Navratri, Shravan, Janmashtami).', ['list', 'grid']],
        'daan'      => ['🤲 Daan-Punya', 'Charity — what to donate on which day / for which planet / on which festival and its punya.', ['list', 'grid']],
        'swapna'    => ['💭 Swapna shastra', 'Dream meanings according to Swapna Shastra — auspicious dreams (positive signs only, no fear).', ['list', 'grid']],
        'shubh'     => ['✨ Shubh sanket', 'Auspicious signs and shakun in daily life (what is considered lucky to see / hear / happen). Positive only, no fear of bad omens.', ['list', 'grid']],
        'rasoi'     => ['🍲 Rasoi ane Annapurna', 'Kitchen and food traditions — Annapurna blessings, rules of cooking and eating from tradition, bhog to offer gods.', ['list', 'grid']],
        'sanskar'   => ['👪 Sanskar / Parampara', 'Hindu sanskar and family traditions (16 sanskar, morning routine of elders, greeting elders, rules at home) and their meaning.', ['grid', 'list']],
        'suvichar'  => ['💬 Dharmik suvichar', 'Short devotional / spiritual thoughts for daily life (one line each) — faith, karma, patience, gratitude.', ['grid']],
    ];

    /** Vaar → dev (Somvar=1 … Ravivar=7, Carbon dayOfWeekIso). */
    public const DHARMIK_WEEKDAY_DEV = [
        1 => 'Monday — Lord Shiv (Mahadev)',
        2 => 'Tuesday — Lord Hanuman and Mataji',
        3 => 'Wednesday — Lord Ganesh',
        4 => 'Thursday — Lord Vishnu, Guru and Sai Baba',
        5 => 'Friday — Goddess Lakshmi and Mataji',
        6 => 'Saturday — Shani Dev and Hanuman',
        7 => 'Sunday — Surya Dev',
    ];

    /**
     * 🙏 DHARMIK CARDS: "11 Dhan Akarshan Mantra" (list), "20 Niyam" (grid),
     * "Shivling par mathu kem?" (article) jaisa roj navo dharmik content.
     *
     * @param  string  $template  list | grid | article | mix
     * @param  array   $avoid     pehle bane titles — AI inhe repeat na kare
     */
    public function generateDharmik(int $count = 3, string $language = 'gujarati', string $template = 'mix', string $category = 'auto', string $topic = '', array $avoid = []): array
    {
        $langPrompt = $this->langPrompt($language);
        $count = max(1, min(10, $count));

        $templates = ['list', 'article', 'grid'];
        $fixedTpl = in_array($template, $templates, true);
        $dev = self::DHARMIK_WEEKDAY_DEV[now()->dayOfWeekIso];

        if ($category === 'mix') {
            // 🔀 Dar card alag category — ek card aaj na vaar na dev nu, baaki random;
            // template category ne anukool (mantra → list, niyam → grid, kem → article)
            $keys = array_keys(self::DHARMIK_CATEGORIES);
            shuffle($keys);
            $cats = array_slice(array_merge(['vaar'], $keys, $keys), 0, $count);
            shuffle($cats);

            $assigned = [];
            $planLines = [];
            foreach ($cats as $i => $cat) {
                $tpl = $fixedTpl ? $template : $this->dharmikTemplateFor($cat);
                $assigned[] = $tpl;
                $about = $cat === 'vaar'
                    ? "today's deity ({$dev}) — mantra, upay or a fact"
                    : self::DHARMIK_CATEGORIES[$cat][1];
                $planLines[] = 'Card ' . ($i + 1) . ": template `{$tpl}` — category: {$about}";
            }
            $catLine = 'Every card is from a DIFFERENT category as given in the plan. Inside each category pick a specific, interesting sub-topic (not always the most obvious one).';
            $plan = implode("\n", $planLines);
        } else {
            $assigned = $fixedTpl
                ? array_fill(0, $count, $template)
                : array_map(fn ($i) => $templates[$i % 3], range(0, $count - 1));
            if (! $fixedTpl) {
                shuffle($assigned);
            }
            $catLine = ($category === 'auto' || ! isset(self::DHARMIK_CATEGORIES[$category]))
                ? "Today is {$dev}. Make every card about this day's deity (mix of mantra, upay, why-traditions and facts)."
                : 'Category: ' . self::DHARMIK_CATEGORIES[$category][1];
            $plan = collect($assigned)->map(fn ($t, $i) => 'Card ' . ($i + 1) . ": template `{$t}`")->implode("\n");
        }
        $topicLine = $topic !== '' ? "Specific topic from the page owner: {$topic}. Every card must be about this topic (different angles)." : 'Each card must be a different, popular topic.';

        $avoid = array_values(array_filter(array_map('trim', $avoid)));
        $avoidLine = $avoid
            ? "These titles were already posted — do NOT repeat these topics, pick fresh ones:\n- " . implode("\n- ", array_slice($avoid, 0, 80))
            : '';

        $prompt = <<<PROMPT
You create viral devotional (dharmik) information cards for a Gujarati Facebook/Instagram page about astrology, religion and daily rashifal.
Generate exactly {$count} cards in {$langPrompt}, one per line of this plan, in the same order:
{$plan}

{$catLine}
{$topicLine}
{$avoidLine}

TEMPLATES:
- `list` — a numbered list card, like "11 ધન આકર્ષણ મંત્ર" or "7 ઉપાય જે ઘરમાં સુખ-શાંતિ લાવે".
  `items`: 5-11 entries, each 2-12 words (one mantra / one upay / one point per entry, no numbering).
  `note`: 25-45 words closing paragraph (how to do it with faith and what blessing it brings).
- `grid` — a two-column checklist of short rules, like "ગરીબમાંથી અમીર બનવાનાં 20 નિયમ".
  `items`: an EVEN number between 10 and 20 entries, each only 2-6 words, punchy (no numbering).
  `note`: "" (empty) or max 20 words.
- `article` — a question-and-answer explainer, like "શિવલિંગ પર માથું કેમ ટેકવવામાં આવે છે?".
  `title` must be a curiosity question.
  `intro`: 40-60 words — describe the tradition and ask the question again.
  `body`: 90-140 words, 2-3 paragraphs separated by \\n\\n — the reason from scriptures / belief, ends with a devotional line.
  `items` and `note` may be empty.

RULES:
- MANTRAS: use only authentic, widely known mantras exactly as found in scriptures (e.g. "ॐ नमः शिवाय", "ॐ श्रीं महालक्ष्म्यै नमः", "ॐ गं गणपतये नमः"). Never invent or alter a mantra. Write mantras in the output script (Gujarati script for Gujarati).
- Use soft belief language ("માનવામાં આવે છે", "શાસ્ત્રો અનુસાર") — never guarantee money, cure, job or marriage.
- No fear-mongering, no curses, no black magic / vashikaran / tantra, no paid remedies, no gemstone selling, no medicines or health claims.
- No real living people, brands, apps, phone numbers or website names.
- `title`: 3-9 words, bold hook, may contain a number (e.g. "11 ધન આકર્ષણ મંત્ર"). No quotes, no emoji.
- `cta`: one line asking viewers to comment a devotional phrase, 6-14 words (e.g. "કોમેન્ટમાં શ્રદ્ધાપૂર્વક \"જય મહાલક્ષ્મી માં\" જરૂર લખો.").
- `caption`: 2-4 short lines with a few emojis, asks to share with family and follow the page.
- `hashtags`: 8-12 relevant hashtags in one string.
- `template`: exactly the template from the plan.

Return ONLY a raw JSON array of objects with keys: `template`, `title`, `items`, `intro`, `body`, `note`, `cta`, `caption`, `hashtags`.
PROMPT;

        $items = $this->callGeminiJson($prompt, 120);

        $out = [];
        foreach (array_values(array_filter($items, 'is_array')) as $i => $item) {
            if (! in_array($item['template'] ?? '', $templates, true)) {
                $item['template'] = $assigned[$i] ?? 'list';
            }
            $item['items'] = array_values(array_filter(array_map(
                fn ($x) => trim(is_array($x) ? implode(' ', $x) : (string) $x),
                is_array($item['items'] ?? null) ? $item['items'] : []
            )));
            $out[] = $item;
        }

        return $out;
    }

    /** Category ne anukool template (mix mode me). */
    protected function dharmikTemplateFor(string $cat): string
    {
        // 'vaar' (aaj na dev) → list ke article
        $options = self::DHARMIK_CATEGORIES[$cat][2] ?? ['list', 'article'];

        return $options[array_rand($options)];
    }

    /** Prompt ke liye language ka naam — hinglish = Hindi words, Roman (English) letters me. */
    protected function langPrompt(string $language): string
    {
        return match ($language) {
            'gujarati' => 'Gujarati (ગુજરાતી)',
            'hinglish' => 'Hinglish (Hindi words written in Roman/English letters, e.g. "Aap kya chunoge?")',
            'english'  => 'simple Indian English (keep Vedic terms like Shani, Guru, Rahu, Ketu, Sade Sati, rashi as they are)',
            default    => 'Hindi (हिंदी)',
        };
    }

    /**
     * AI ka JSON text → array. ```json fence, aage/peeche ki faltu line aur trailing comma jaisi
     * chhoti galtiyan khud theek karta hai. Na bane to null.
     */
    public static function decodeAiJson(string $raw): ?array
    {
        $clean = trim($raw);
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
        $clean = trim(preg_replace('/\s*```$/', '', $clean));

        $data = json_decode($clean, true);
        if (is_array($data)) {
            return $data;
        }

        // Sirf pehle [ / { se aakhri ] / } tak ka hissa
        $start = strcspn($clean, '[{');
        $end   = max(strrpos($clean, ']') ?: -1, strrpos($clean, '}') ?: -1);
        if ($start >= strlen($clean) || $end <= $start) {
            return null;
        }
        $clean = substr($clean, $start, $end - $start + 1);
        $clean = preg_replace('/,\s*([\]}])/', '$1', $clean);   // trailing comma

        $data = json_decode($clean, true);

        return is_array($data) ? $data : null;
    }

    /**
     * Gemini JSON Helper
     */
    protected function callGeminiJson(string $prompt, int $timeout = 30, ?array $models = null): array
    {
        $payload = [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature'      => 0.7,
                'thinkingConfig'   => ['thinkingBudget' => 0],
                'responseMimeType' => 'application/json',
                // Gujarati/Hindi me 12 rashi jaisa lamba JSON default limit par beech me kat jata tha
                'maxOutputTokens'  => 32768,
            ],
        ];

        // Adhoora (MAX_TOKENS) ya toota JSON → agla model try karo
        $res = GeminiClient::generateContent(
            $models ?: config('services.gemini.text_models'),
            $payload,
            $timeout,
            ['accept' => fn ($r) => $r->json('candidates.0.finishReason') !== 'MAX_TOKENS'
                && is_array(self::decodeAiJson((string) $r->json('candidates.0.content.parts.0.text')))],
        );

        $raw  = (string) $res->json('candidates.0.content.parts.0.text');
        $data = self::decodeAiJson($raw);
        if (! is_array($data)) {
            \Illuminate\Support\Facades\Log::warning('AI JSON invalid', [
                'finish' => $res->json('candidates.0.finishReason'),
                'len'    => strlen($raw),
                'tail'   => mb_substr($raw, -200),
            ]);
            throw new \RuntimeException('Invalid JSON response from AI.');
        }

        // 🚫 Ashleel shabd har text field me badlo (list + AI, poore jawab ke liye ek AI call)
        return \App\Support\WordFilter::cleanArray($data);
    }
}
