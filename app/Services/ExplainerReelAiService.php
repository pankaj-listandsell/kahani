<?php

namespace App\Services;

/**
 * ✨ Viral Explainer Reel Builder AI — koi bhi Sanatan / Bhakti / Jyotish vishay →
 * animated vertical reel script (beats[], cover, caption, hashtags).
 */
class ExplainerReelAiService extends ShayariStudioAiService
{
    public const PALETTES = ['royal', 'crimson', 'emerald', 'kailash', 'amber'];

    /** Background theme apne aap — har naye video par agla theme (lagatar do video ek jaise nahi). */
    public static function nextPalette(): string
    {
        $cache = \Illuminate\Support\Facades\Cache::store();
        $cache->add('explainer_reel_palette_turn', random_int(0, 4), now()->addYears(5));   // database store: key ke bina increment kaam nahi karta
        $n = (int) $cache->increment('explainer_reel_palette_turn');

        return self::PALETTES[$n % count(self::PALETTES)];
    }

    /** 🎨 Pandit video ke look ki ginti — background + design theme + animation isi se (_pandit_looks), har script par agla. */
    public static function nextLook(): int
    {
        $cache = \Illuminate\Support\Facades\Cache::store();
        $cache->add('pandit_reel_look_turn', random_int(0, 55), now()->addYears(5));

        return (int) $cache->increment('pandit_reel_look_turn');
    }

    /**
     * 🎨 Pandit video ka theme background — topic ke hisaab se poora alag scene (sirf rang nahi).
     * mandir = puja/vrat/aam · dhan = Lakshmi/Kuber/paisa · kailash = Shiv/Mahadev · utsav = naya saal/tyohar
     * nakshatra = rashi/grah/yog · ghar = vastu/ghar/dwar · vrindavan = Krishna/Radha · surya = Surya/subah
     */
    public const SCENES = ['mandir', 'dhan', 'kailash', 'utsav', 'nakshatra', 'ghar', 'vrindavan', 'surya'];

    /** AI ne scene na diya ho to title/caption ke shabdon se (Hindi + Gujarati + Roman). */
    public static function sceneFor(string $text): string
    {
        $t = mb_strtolower($text);
        $map = [
            'utsav'     => ['नया साल', 'नए साल', 'नववर्ष', 'नूतन वर्ष', 'નવું વર્ષ', 'નવા વર્ષ', 'નૂતન વર્ષ', 'new year', 'दिवाली', 'दीपावली', 'દિવાળી', 'होली', 'હોળી', 'उत्सव', 'ઉત્સવ', 'त्योहार', 'તહેવાર', 'जनवरी', 'જાન્યુઆરી'],
            'dhan'      => ['धन', 'कुबेर', 'लक्ष्मी', 'पैसा', 'पैसे', 'तिजोरी', 'ધન', 'કુબેર', 'લક્ષ્મી', 'પૈસા', 'તિજોરી', 'money', 'kuber', 'lakshmi'],
            'kailash'   => ['शिव', 'महादेव', 'भोलेनाथ', 'शंकर', 'सोमवार', 'રુદ્ર', 'शिवलिंग', 'શિવ', 'મહાદેવ', 'ભોળાનાથ', 'સોમવાર', 'shiv', 'mahadev'],
            'vrindavan' => ['कृष्ण', 'श्याम', 'राधा', 'कान्हा', 'गोपाल', 'वृंदावन', 'કૃષ્ણ', 'શ્યામ', 'રાધા', 'કાન્હા', 'ગોપાલ', 'krishna', 'radha'],
            'ghar'      => ['वास्तु', 'मुख्य द्वार', 'दरवाज', 'घर में', 'घर के', 'વાસ્તુ', 'મુખ્ય દ્વાર', 'દરવાજ', 'ઘરમાં', 'ઘરના', 'vastu'],
            'surya'     => ['सूर्य', 'सुबह', 'अर्घ्य', 'સૂર્ય', 'સવારે', 'અર્ઘ્ય', 'surya'],
            'nakshatra' => ['राशि', 'ग्रह', 'योग', 'नक्षत्र', 'गोचर', 'शनि', 'राहु', 'રાશિ', 'ગ્રહ', 'યોગ', 'નક્ષત્ર', 'ગોચર', 'શનિ', 'rashi', 'grah'],
        ];
        foreach ($map as $scene => $words) {
            foreach ($words as $w) {
                if (str_contains($t, $w)) {
                    return $scene;
                }
            }
        }

        return 'mandir';
    }

    public const LANGUAGES = ['hindi', 'gujarati'];   // content sirf Hindi + Gujarati

    public const PRESENTERS = ['pandit', 'deity'];

    // Pandit ke haav-bhaav (pose isi se chuna jaata hai)
    public const GESTURES = ['warn', 'explain', 'namaste', 'bless', 'point', 'think', 'book', 'puja', 'heart'];

    public const PROPS = [
        'none', 'moon_no', 'shivling', 'durva', 'modak', 'lotus', 'diya',
        'shankh', 'granth', 'chakra', 'kalash', 'trishul', 'sun', 'dhatura',
    ];

    public const DEITIES = [
        'none', 'ganesh', 'shiv', 'krishna', 'vishnu', 'hanuman', 'lakshmi',
        'durga', 'ram', 'surya', 'shani', 'saraswati', 'radha', 'sita', 'parvati', 'rishi',
    ];

    public function generate(
        string $topic = '',
        string $language = 'hindi',
        string $palette = '',
        int $beatCount = 7,
        string $youtubeUrl = '',
        string $presenter = 'deity',
    ): array {
        $topic = trim($topic);
        $youtubeUrl = trim($youtubeUrl);
        $canonicalYt = null;

        if ($youtubeUrl !== '') {
            $canonicalYt = $this->normalizeYoutubeUrl($youtubeUrl);
            if (! $canonicalYt) {
                throw new \InvalidArgumentException('Sahi YouTube video / Shorts link daalein (youtube.com ya youtu.be).');
            }
        } elseif ($topic === '') {
            throw new \InvalidArgumentException('Topic ya YouTube video link me se ek zaroor daalein.');
        }

        // 0 = auto: source video me jitne points utne beats (4–10)
        $beatCount = $beatCount > 0 ? max(4, min(10, $beatCount)) : 0;
        $palette = in_array($palette, self::PALETTES, true) ? $palette : self::nextPalette();
        $language = in_array($language, self::LANGUAGES, true) ? $language : 'hindi';
        $presenter = in_array($presenter, self::PRESENTERS, true) ? $presenter : 'deity';

        $prompt = $this->buildPrompt($topic, $language, $beatCount, $canonicalYt !== null, $presenter);

        $raw = [];
        // Video har baar poori dobara jaati hai — isliye 2 hi koshish.
        // WordFilter: sirf local list (AI wala check 1–2 min leta tha, bhakti content me zaroorat nahi)
        for ($try = 0; $try < ($canonicalYt !== null ? 2 : 3); $try++) {
            $responseText = $canonicalYt !== null
                ? \App\Support\WordFilter::cleanLocal($this->callGeminiWithYoutube($canonicalYt, $prompt))
                : $this->callAi($prompt);

            $raw = $this->decodeObject($responseText);
            if ($this->isValid($raw, $language)) {
                return $this->normalize($raw, $topic ?: ($raw['title'] ?? 'Vedic Reel'), $language, $palette, $beatCount, $presenter)
                    + ['look' => self::nextLook()];
            }
        }

        throw new \RuntimeException('AI se Explainer script nahi bani — kripya dobara try karein.');
    }

    public function normalizeYoutubeUrl(string $url): ?string
    {
        $id = $this->extractYoutubeId($url);

        return $id ? "https://www.youtube.com/watch?v={$id}" : null;
    }

    public function extractYoutubeId(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    protected function callGeminiWithYoutube(string $canonicalYtUrl, string $prompt): string
    {
        if (! \App\Support\GeminiClient::hasKeys()) {
            throw new \RuntimeException('YouTube video samajhne ke liye Gemini API key chahiye (Settings me ya .env GEMINI_API_KEY daalein).');
        }

        $payload = [
            'contents' => [[
                'parts' => [
                    // Bola gaya content + screen ka text chahiye — HD frames nahi (low = ~4x kam tokens, kaafi tez)
                    ['fileData' => ['fileUri' => $canonicalYtUrl], 'videoMetadata' => ['fps' => 0.5]],
                    ['text' => $prompt],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature'      => 0.9,
                'maxOutputTokens'  => 8192,
                'mediaResolution'  => 'MEDIA_RESOLUTION_LOW',
            ],
        ];

        // Thinking: Gemini 3 par 'low' (pehle client thinkingConfig hata deta tha → lamba sochta, 90s timeout),
        // 2.5 par band. Har model ka apna setting, isliye ek-ek model.
        $errors = [];
        $models = (array) (config('services.gemini.video_models') ?: config('services.gemini.text_models'));
        $live = array_values(array_filter($models, fn ($m) => ! \Illuminate\Support\Facades\Cache::get('gemini.dead.' . sha1($m))));
        foreach ($live ?: $models as $model) {
            $body = $payload;
            $body['generationConfig']['thinkingConfig'] = str_starts_with($model, 'gemini-2')
                ? ['thinkingBudget' => 0]
                : ['thinkingLevel' => 'low'];
            try {
                $res = \App\Support\GeminiClient::generateContent([$model], $body, 45, [   // sahi model ~12s me deta hai
                    'retry503'             => false,
                    'stripThinkingOnNon25' => false,
                    'accept'               => fn ($r) => (string) $r->json('candidates.0.content.parts.0.text') !== '',
                ]);

                return (string) $res->json('candidates.0.content.parts.0.text');
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        throw new \RuntimeException('YouTube video se script nahi bani: ' . implode(' | ', array_slice($errors, -2)));
    }

    protected function buildPrompt(string $topic, string $language, int $beatCount, bool $fromYoutube = false, string $presenter = 'deity'): string
    {
        $langRule = match ($language) {
            'gujarati' => 'GUJARATI script ONLY (ગુજરાતી લિપિ). Translate/rewrite all spoken concepts cleanly into natural Gujarati. Zero Devanagari/English sentences in narration.',
            default    => 'PURE HINDI in Devanagari script (देवनागरी हिंदी). Translate/rewrite all concepts cleanly into natural Hindi Kathavachak voice — concise, engaging, zero fluff.',
        };

        $propsList = implode(', ', self::PROPS);
        $scenesList = implode(', ', self::SCENES);
        $deitiesList = implode(', ', self::DEITIES);
        $gesturesList = implode(', ', self::GESTURES);

        $sourceBlock = $fromYoutube
            ? <<<SRC
SOURCE VIDEO: Carefully watch and listen to the attached YouTube video regardless of its original language (Hindi, Gujarati, English, Marathi, etc.).
- Capture EVERY exact point, zodiac sign (Rashi), warning, number, mantra, remedy (upay), or story detail explained by the speaker.
- Recreate the exact same topic and helpful takeaways, but REWRITE in fresh, original spoken phrasing (never copy sentences verbatim).
- Keep the SAME order of points as the video. Do not add new points that are not in the video, and do not skip any.
SRC
            : <<<SRC
TOPIC: "{$topic}"
SRC;

        $countRule = $beatCount > 0
            ? "BEATS COUNT: EXACTLY {$beatCount} beats."
            : 'BEATS COUNT: one beat per point of the source video (hook + every point/rashi/step + final upay/CTA) — between 4 and 10 beats total. If the video has more points, merge small ones; never drop one.';

        // 🧠 Is account ke sabse zyada chale video ke hook — naya hook unke andaaz me (Pandit Studio + Video Vault dono)
        $learn = \App\Support\ContentInsights::promptBlock(\App\Support\GeminiClient::currentUserId(), ['pandit_studio', 'custom_reel'], $language);

        $panditHint = $presenter === 'pandit'
            ? '- For each beat, choose "gesture" matching what is said: "warn" (caution/mistake/important — finger up), "explain" (facts/tips), "point" ("you"/"aap" — pointing at viewer), "think" (question/curiosity/why), "book" (shastra/puran/scripture says), "puja" (puja/aarti/remedy steps), "heart" (faith/emotion/shraddha), "bless" (blessing/result/benefit), "namaste" (greeting at start or final CTA). Vary gestures across beats. Keep "badge" crisp with an emoji (e.g. "♊ ૧. મિથુન રાશિ" or "🪔 સરળ ઉપાય") and "line1" short (<= 34 chars).'
            : '- Pick vivid "deity" and "prop" visuals matching the beat.';

        return <<<TXT
Tum ek expert Sanatan Dharma, Jyotish & Vedic Storytelling Reel writer ho (45-85 second viral Shorts/Reels).

{$sourceBlock}
TARGET LANGUAGE: {$langRule}
{$countRule}
{$panditHint}

Structure:
- Beat 1: Powerful 2-second curiosity Hook ("सावधान / કઈ ૩ રાશિ / क्यों / Why / Secret").
- Beats 2..N-1: Clear step-by-step points, zodiac signs/facts, aur practical remedies/upay.
- Final Beat: Simple actionable takeaway/upay recap + engaging comment/share CTA.{$learn}

Return STRICT JSON ONLY:
{
  "title": "Short admin title in target language (4-8 words)",
  "header_label": "Top pill in target language (max 34 chars)",
  "cover_title": "Big thumbnail title in target language (3-6 words)",
  "cover_sub": "Thumbnail hook line in target language (4-8 words)",
  "cover_cta": "Bottom CTA pill in target language (4-7 words)",
  "caption": "Instagram/YouTube post caption in target language (engaging hook + bullet takeaways + comment question, 300-700 chars, devotional emojis allowed)",
  "hashtags": "#SanatanDharma #Rashifal #Astrology #Shorts ... (7-10 crisp tags space-separated)",
  "scene": "one of [{$scenesList}] — background theme matching the MAIN topic: dhan = money/Lakshmi/Kuber/wealth, kailash = Shiv/Mahadev/Somvar, utsav = new year/festival/celebration, nakshatra = rashi/grah/yog/astrology predictions, ghar = vastu/home/main door, vrindavan = Krishna/Radha, surya = Surya/morning/sunrise remedy, mandir = puja/vrat/temple/general",
  "beats": [
    {
      "badge": "Phase pill with 1 emoji (max 28 chars, e.g. ⚠️ ૩ રાશિઓ સાવધાન)",
      "line1": "Visual card subtitle / headline 1 (optional *word* for gold highlight, max 36 chars)",
      "line2": "Visual subline 2 (max 38 chars, can be empty)",
      "say": "Exact voiceover sentence for this beat in TARGET LANGUAGE (14-26 words, smooth spoken phrasing without emojis)",
      "gesture": "one of [{$gesturesList}]",
      "deity": "one of [{$deitiesList}]",
      "prop": "one of [{$propsList}]",
      "alert": "none | forbidden | check",
      "shloka": "Optional short Sanskrit line or empty string",
      "ref": "Optional short citation or empty string"
    }
  ]
}
TXT;
    }

    protected function isValid(array $raw, string $language): bool
    {
        $beats = (array) ($raw['beats'] ?? []);
        if (count($beats) < 4 || trim((string) ($raw['title'] ?? '')) === '') {
            return false;
        }
        $sample = json_encode($beats, JSON_UNESCAPED_UNICODE);
        $deva = preg_match_all('/[\x{0900}-\x{097F}]/u', $sample);
        $guj = preg_match_all('/[\x{0A80}-\x{0AFF}]/u', $sample);
        $lat = preg_match_all('/[A-Za-z]/', $sample);

        return match ($language) {
            'gujarati' => $guj > 30,
            default    => $deva > 30,
        };
    }

    protected function normalize(array $raw, string $topic, string $language, string $palette, int $beatCount, string $presenter = 'deity'): array
    {
        $clean = fn (mixed $v, int $max = 200) => mb_substr(
            trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))),
            0,
            $max
        );

        $beats = [];
        foreach (array_slice((array) ($raw['beats'] ?? []), 0, $beatCount ?: 10) as $row) {
            $r = (array) $row;
            $say = $clean($r['say'] ?? '', 400);
            if ($say === '') {
                continue;
            }
            $deity = (string) ($r['deity'] ?? 'none');
            $prop = (string) ($r['prop'] ?? 'none');
            $alert = (string) ($r['alert'] ?? 'none');
            $gesture = (string) ($r['gesture'] ?? 'explain');

            $beats[] = [
                'badge'   => mb_substr(trim((string) ($r['badge'] ?? '')), 0, 44),
                'line1'   => $clean($r['line1'] ?? '', 60),
                'line2'   => $clean($r['line2'] ?? '', 60),
                'say'     => $say,
                'gesture' => in_array($gesture, self::GESTURES, true) ? $gesture : 'explain',
                'deity'   => in_array($deity, self::DEITIES, true) ? $deity : 'none',
                'prop'    => in_array($prop, self::PROPS, true) ? $prop : 'lotus',
                'alert'   => in_array($alert, ['none', 'forbidden', 'check'], true) ? $alert : 'none',
                'shloka'  => $clean($r['shloka'] ?? '', 110),
                'ref'     => $clean($r['ref'] ?? '', 60),
            ];
        }

        if (empty($beats)) {
            throw new \RuntimeException('AI beats parse nahi ho payein.');
        }

        $hashtags = trim((string) ($raw['hashtags'] ?? '#SanatanDharma #BhaktiReels #VedicWisdom'));
        if (! str_starts_with($hashtags, '#')) {
            $hashtags = '#SanatanDharma ' . $hashtags;
        }

        $defHead = match ($language) {
            'gujarati' => '✦ જ્યોતિષ અને સનાતન વિશેષ ✦',
            default    => '✦ सनातन कथा · विशेष ✦',
        };
        $defSub = match ($language) {
            'gujarati' => 'જરૂરી નિયમો અને સરળ ઉપાય',
            default    => 'जरूरी नियम एवं पौराणिक रहस्य',
        };
        $defCta = match ($language) {
            'gujarati' => 'સંપૂર્ણ માહિતી અને સરળ ઉપાય 👇',
            default    => 'पूरी कथा और सरल उपाय देखें 👇',
        };

        $scene = (string) ($raw['scene'] ?? '');
        if (! in_array($scene, self::SCENES, true)) {
            $scene = self::sceneFor(implode(' ', [$raw['title'] ?? '', $raw['cover_title'] ?? '', $raw['caption'] ?? '', $topic]));
        }

        return [
            'title'        => $clean($raw['title'] ?? $topic, 140),
            'language'     => $language,
            'palette'      => $palette,
            'scene'        => $scene,
            'presenter'    => $presenter,
            'header_label' => mb_substr(trim((string) ($raw['header_label'] ?? $defHead)), 0, 50),
            'cover_title'  => $clean($raw['cover_title'] ?? $topic, 60),
            'cover_sub'    => $clean($raw['cover_sub'] ?? $defSub, 70),
            'cover_cta'    => mb_substr(trim((string) ($raw['cover_cta'] ?? $defCta)), 0, 60),
            'caption'      => mb_substr(trim((string) ($raw['caption'] ?? $topic)), 0, 1500),
            'hashtags'     => mb_substr($hashtags, 0, 500),
            'beats'        => $beats,
        ];
    }
}
