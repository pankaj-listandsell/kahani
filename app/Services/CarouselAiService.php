<?php

namespace App\Services;

/**
 * 🎠 Saveable Dharma Carousels AI — 4-8 swipeable educational slides (1080×1350 Instagram Carousel)
 * high-save devotional checklist / scriptural facts + saveable caption/hashtags.
 */
class CarouselAiService extends ShayariStudioAiService
{
    public const PALETTES = ['royal', 'crimson', 'emerald', 'kailash', 'amber'];

    public function generate(
        string $topic,
        string $language = 'hindi',
        int $slideCount = 5,
        string $palette = 'royal',
    ): array {
        $topic = trim($topic);
        if ($topic === '') {
            throw new \InvalidArgumentException('Topic khali nahi ho sakta.');
        }

        $slideCount = max(4, min(8, $slideCount));
        $language = in_array($language, ['hindi', 'gujarati'], true) ? $language : 'hindi';
        $palette = in_array($palette, self::PALETTES, true) ? $palette : 'royal';

        $prompt = $this->buildPrompt($topic, $language, $slideCount);

        $raw = [];
        for ($try = 0; $try < 3; $try++) {
            $raw = $this->decodeObject($this->callAi($prompt));
            if ($this->isValid($raw, $language)) {
                return $this->normalize($raw, $topic, $language, $palette, $slideCount);
            }
        }

        throw new \RuntimeException('AI se Carousel slides nahi banin — kripya dobara try karein.');
    }

    protected function buildPrompt(string $topic, string $language, int $slideCount): string
    {
        $langRule = $language === 'gujarati'
            ? 'GUJARATI script ONLY (ગુજરાતી લિપિ).'
            : 'PURE HINDI in Devanagari script (देवनागरी हिंदी). Short, scannable, high-retention typography lines.';

        $deitiesList = implode(', ', ExplainerReelAiService::DEITIES);
        $propsList = implode(', ', ExplainerReelAiService::PROPS);

        return <<<TXT
Tum Instagram ke top Sanatan Dharma Carousel designer ho (1080x1350 Saveable Swipe Cards).

TOPIC: "{$topic}"
LANGUAGE: {$langRule}
SLIDE COUNT: EXACTLY {$slideCount} slides.

Slide design rules:
- Slide 1 (role: "cover"): Eye-catching bold hook title + subtitle ("स्वाइप करें →" feel).
- Slides 2..N-1 (role: "point"): Crisp rule / secret / jyotirlinga / rashi breakdown — clear badge, punchy title, 2 short readable lines + optional shloka/praman cite.
- Final Slide (role: "summary"): Quick Golden Checklist recap + "📌 इस पोस्ट को सेव और परिवार से शेयर करें!" CTA.

Return STRICT JSON ONLY:
{
  "title": "Short carousel title (4-8 words)",
  "caption": "Engaging saveable Instagram caption with hook + quick summary + save/share CTA (300-800 chars, devotional emojis allowed)",
  "hashtags": "#SanatanDharma #BhaktiCarousel #Hinduism ... (7-10 crisp tags)",
  "slides": [
    {
      "role": "cover | point | summary",
      "badge": "Top pill (max 28 chars, e.g. नियम ०१ · हल्दी निषेध)",
      "title": "Bold slide headline (max 38 chars, use *word* for gold highlight)",
      "body": "Readable explanation in 1-2 short sentences (max 140 chars)",
      "deity": "one of [{$deitiesList}]",
      "prop": "one of [{$propsList}]",
      "alert": "none | forbidden | check",
      "cite": "Optional short scripture source (e.g. शिव पुराण 1.8.15) or empty string"
    }
  ]
}
TXT;
    }

    protected function isValid(array $raw, string $language): bool
    {
        $slides = (array) ($raw['slides'] ?? []);
        if (count($slides) < 3 || trim((string) ($raw['title'] ?? '')) === '') {
            return false;
        }
        $sample = json_encode($slides, JSON_UNESCAPED_UNICODE);
        $deva = preg_match_all('/[\x{0900}-\x{097F}]/u', $sample);
        $guj = preg_match_all('/[\x{0A80}-\x{0AFF}]/u', $sample);

        return $language === 'gujarati' ? $guj > 25 : $deva > 25;
    }

    protected function normalize(array $raw, string $topic, string $language, string $palette, int $slideCount): array
    {
        $clean = fn (mixed $v, int $max = 200) => mb_substr(
            trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))),
            0,
            $max
        );

        $slides = [];
        foreach (array_slice((array) ($raw['slides'] ?? []), 0, $slideCount) as $idx => $row) {
            $r = (array) $row;
            $role = (string) ($r['role'] ?? ($idx === 0 ? 'cover' : ($idx === $slideCount - 1 ? 'summary' : 'point')));
            if (! in_array($role, ['cover', 'point', 'summary'], true)) {
                $role = 'point';
            }
            $deity = (string) ($r['deity'] ?? 'none');
            $prop = (string) ($r['prop'] ?? 'lotus');
            $alert = (string) ($r['alert'] ?? 'none');

            $slides[] = [
                'role'  => $role,
                'badge' => mb_substr(trim((string) ($r['badge'] ?? '')), 0, 44),
                'title' => $clean($r['title'] ?? $topic, 60),
                'body'  => $clean($r['body'] ?? '', 170),
                'deity' => in_array($deity, ExplainerReelAiService::DEITIES, true) ? $deity : 'none',
                'prop'  => in_array($prop, ExplainerReelAiService::PROPS, true) ? $prop : 'lotus',
                'alert' => in_array($alert, ['none', 'forbidden', 'check'], true) ? $alert : 'none',
                'cite'  => $clean($r['cite'] ?? '', 60),
            ];
        }

        $hashtags = trim((string) ($raw['hashtags'] ?? '#SanatanDharma #BhaktiPost #SaveForLater'));
        if (! str_starts_with($hashtags, '#')) {
            $hashtags = '#SanatanDharma ' . $hashtags;
        }

        return [
            'title'    => $clean($raw['title'] ?? $topic, 140),
            'language' => $language,
            'palette'  => $palette,
            'caption'  => mb_substr(trim((string) ($raw['caption'] ?? $topic)), 0, 1500),
            'hashtags' => mb_substr($hashtags, 0, 500),
            'slides'   => $slides,
        ];
    }
}
