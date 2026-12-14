<?php

namespace App\Services;

/**
 * ✨ Viral Explainer Reel Builder AI — koi bhi Sanatan / Bhakti / Jyotish vishay →
 * animated vertical reel script (beats[], cover, caption, hashtags).
 */
class ExplainerReelAiService extends ShayariStudioAiService
{
    public const PALETTES = ['royal', 'crimson', 'emerald', 'kailash', 'amber'];

    public const PROPS = [
        'none', 'moon_no', 'shivling', 'durva', 'modak', 'lotus', 'diya',
        'shankh', 'granth', 'chakra', 'kalash', 'trishul', 'sun', 'dhatura',
    ];

    public const DEITIES = [
        'none', 'ganesh', 'shiv', 'krishna', 'vishnu', 'hanuman', 'lakshmi',
        'durga', 'ram', 'surya', 'shani', 'saraswati', 'radha', 'sita', 'parvati', 'rishi',
    ];

    public function generate(
        string $topic,
        string $language = 'hindi',
        string $palette = 'royal',
        int $beatCount = 7,
    ): array {
        $topic = trim($topic);
        if ($topic === '') {
            throw new \InvalidArgumentException('Topic khali nahi ho sakta.');
        }

        $beatCount = max(5, min(10, $beatCount));
        $palette = in_array($palette, self::PALETTES, true) ? $palette : 'royal';
        $language = in_array($language, ['hindi', 'gujarati'], true) ? $language : 'hindi';

        $prompt = $this->buildPrompt($topic, $language, $beatCount);

        $raw = [];
        for ($try = 0; $try < 3; $try++) {
            $raw = $this->decodeObject($this->callAi($prompt));
            if ($this->isValid($raw, $language)) {
                return $this->normalize($raw, $topic, $language, $palette, $beatCount);
            }
        }

        throw new \RuntimeException('AI se Explainer script nahi bani — kripya dobara try karein.');
    }

    protected function buildPrompt(string $topic, string $language, int $beatCount): string
    {
        $langRule = $language === 'gujarati'
            ? 'GUJARATI script ONLY (ગુજરાતી લિપિ). Zero Devanagari/English sentences in narration.'
            : 'PURE HINDI in Devanagari script (देवनागरी हिंदी). Natural storyteller Kathavachak voice — concise, engaging, zero fluff.';

        $propsList = implode(', ', self::PROPS);
        $deitiesList = implode(', ', self::DEITIES);

        return <<<TXT
Tum ek expert Sanatan Dharma & Vedic Storytelling Reel writer ho (60-85 second viral Instagram Reels).

TOPIC: "{$topic}"
LANGUAGE: {$langRule}
BEATS COUNT: EXACTLY {$beatCount} beats.

Structure (beat 1 se {$beatCount}):
- Beat 1: Powerful 2-second curiosity Hook ("क्यों / सावधान / 5 गलतियाँ / रहस्य").
- Beats 2..N-1: Deep katha, facts, authentic scripture context, aur practical points/upay (har beat me vivid visual cue).
- Final Beat: Devotional Mantra / Actionable Recap + Engaging Comment CTA (jaise "हर हर महादेव" / "गणपति बप्पा मोरया" / comment question).

Return STRICT JSON ONLY:
{
  "title": "Short admin title (4-8 words)",
  "header_label": "Top pill (max 34 chars, e.g. ✦ शिव पुराण · पूजा नियम ✦)",
  "cover_title": "Big thumbnail title (3-5 words)",
  "cover_sub": "Thumbnail hook line (4-7 words)",
  "cover_cta": "Bottom pill (e.g. 3 ज़रूरी उपाय + कथा)",
  "caption": "Instagram post caption (engaging hook + bullet takeaways + comment question, 300-700 chars, devotional emojis allowed)",
  "hashtags": "#SanatanDharma #BhaktiReels #Mahadev ... (7-10 crisp tags space-separated)",
  "beats": [
    {
      "badge": "Phase pill (max 28 chars, e.g. ⚠️ सावधान · चंद्र निषेध)",
      "line1": "Visual headline line 1 (optional *word* for gold highlight, max 36 chars)",
      "line2": "Visual subline 2 (max 38 chars, can be empty)",
      "say": "Exact voiceover sentence for this beat (16-28 words, smooth spoken Hindi/Gujarati without emojis)",
      "deity": "one of [{$deitiesList}]",
      "prop": "one of [{$propsList}]",
      "alert": "none | forbidden | check",
      "shloka": "Optional short Sanskrit line or empty string",
      "ref": "Optional short citation (e.g. शिव पुराण 1.8.15) or empty string"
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

        return $language === 'gujarati' ? $guj > 30 : $deva > 30;
    }

    protected function normalize(array $raw, string $topic, string $language, string $palette, int $beatCount): array
    {
        $clean = fn (mixed $v, int $max = 200) => mb_substr(
            trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))),
            0,
            $max
        );

        $beats = [];
        foreach (array_slice((array) ($raw['beats'] ?? []), 0, $beatCount) as $row) {
            $r = (array) $row;
            $say = $clean($r['say'] ?? '', 400);
            if ($say === '') {
                continue;
            }
            $deity = (string) ($r['deity'] ?? 'none');
            $prop = (string) ($r['prop'] ?? 'none');
            $alert = (string) ($r['alert'] ?? 'none');

            $beats[] = [
                'badge'  => mb_substr(trim((string) ($r['badge'] ?? '')), 0, 44),
                'line1'  => $clean($r['line1'] ?? '', 60),
                'line2'  => $clean($r['line2'] ?? '', 60),
                'say'    => $say,
                'deity'  => in_array($deity, self::DEITIES, true) ? $deity : 'none',
                'prop'   => in_array($prop, self::PROPS, true) ? $prop : 'lotus',
                'alert'  => in_array($alert, ['none', 'forbidden', 'check'], true) ? $alert : 'none',
                'shloka' => $clean($r['shloka'] ?? '', 110),
                'ref'    => $clean($r['ref'] ?? '', 60),
            ];
        }

        if (empty($beats)) {
            throw new \RuntimeException('AI beats parse nahi ho payein.');
        }

        $hashtags = trim((string) ($raw['hashtags'] ?? '#SanatanDharma #BhaktiReels #VedicWisdom'));
        if (! str_starts_with($hashtags, '#')) {
            $hashtags = '#SanatanDharma ' . $hashtags;
        }

        return [
            'title'        => $clean($raw['title'] ?? $topic, 140),
            'language'     => $language,
            'palette'      => $palette,
            'header_label' => mb_substr(trim((string) ($raw['header_label'] ?? '✦ सनातन कथा · विशेष ✦')), 0, 50),
            'cover_title'  => $clean($raw['cover_title'] ?? $topic, 60),
            'cover_sub'    => $clean($raw['cover_sub'] ?? 'जरूरी नियम एवं पौराणिक रहस्य', 70),
            'cover_cta'    => mb_substr(trim((string) ($raw['cover_cta'] ?? 'पूरी कथा और सरल उपाय देखें 👇')), 0, 60),
            'caption'      => mb_substr(trim((string) ($raw['caption'] ?? $topic)), 0, 1500),
            'hashtags'     => mb_substr($hashtags, 0, 500),
            'beats'        => $beats,
        ];
    }
}
