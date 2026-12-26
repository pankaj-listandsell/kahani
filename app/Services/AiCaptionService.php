<?php

namespace App\Services;

use App\Models\PartCard;
use App\Support\GeminiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Instagram caption + hashtags AI se banata hai.
 * Pollinations.ai ka text API use karta hai — bilkul free, koi API key nahi.
 */
class AiCaptionService
{
    /**
     * Har caption ke saath jodne wale trending/viral hashtags (reels + Hindi
     * kahani niche). AI ke relevant hashtags ke saath merge hote hain —
     * duplicates hat jaate hain aur Instagram ki 30-hashtag limit ka dhyan
     * rakha jaata hai.
     */
    private const TRENDING_HASHTAGS = [
        '#jantarmantar', '#reels', '#reelsinstagram', '#trending', '#viral', '#explore',
        '#explorepage', '#foryou', '#fyp', '#instareels', '#trendingreels',
        '#viralvideo', '#reelitfeelit', '#storytime', '#hindikahani', '#kahani',
    ];

    /**
     * YouTube Shorts ke liye trending hashtags (Hindi kahani niche).
     * #Shorts sabse zaroori — isi se YouTube video ko Short maanta hai.
     */
    private const YOUTUBE_TRENDING_HASHTAGS = [
        '#jantarmantar', '#shorts', '#youtubeshorts', '#ytshorts', '#shortsfeed', '#shortvideo',
        '#viral', '#trending', '#trendingshorts', '#viralshorts', '#storytime',
        '#hindikahani', '#kahani', '#moralstory', '#story', '#hindistory',
    ];

    /** Jyotish wale collections — "kahani" nahi, rashifal ki tarah caption + hashtags. */
    private const ASTRO_TYPES = [
        'rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video', 'panchang', 'varshphal', 'rashi_yog', 'janm_mahina',
    ];

    /**
     * Ek card ke liye caption + hashtags, collection ki apni bhasha me.
     *
     * @param  bool  $wholePart  true = yahi caption part ke saare cards par lagegi (kisi ek card ki baat mat likho)
     *
     * @throws \RuntimeException agar AI se caption na bane.
     */
    public function forCard(PartCard $card, bool $wholePart = false): string
    {
        [$lang, $what, $details] = $this->context($card, $wholePart);

        $prompt = <<<TXT
        Tum ek expert social media manager ho. Neeche di gayi {$what} ke liye ek Instagram caption likho.

        Rules:
        - BHASHA: poori caption sirf {$lang} me likho, kisi aur bhasha ya lipi me nahi (title kisi aur bhasha me ho tab bhi).
        - 2-3 chhoti aakarshak lines jo curiosity badhaye.
        - Emojis ka halka use karo.
        - Uske baad ek khaali line, phir 10-12 relevant + trending/viral hashtags ({$lang} + English mix, sab # ke saath, ek hi line me).
        - Sirf caption do — koi explanation, quotes ya "Caption:" jaisa label mat likho.

        {$details}
        TXT;

        return $this->generate($card, $prompt, self::TRENDING_HASHTAGS, 28);
    }

    /** @return array{0:string, 1:string, 2:string} [bhasha, kya cheez hai, details] */
    private function context(PartCard $card, bool $wholePart): array
    {
        $part  = $card->part;
        $story = $part?->story;
        $astro = in_array($story?->type, self::ASTRO_TYPES, true);

        $lang = match ($story?->language) {
            'gujarati' => 'Gujarati (ગુજરાતી lipi)',
            'hinglish' => 'Hinglish (Hindi, par Roman/English aksharon me)',
            'english'  => 'simple Indian English',
            default    => 'Hindi (Devanagari)',
        };

        $details = ['Title: ' . ($story?->title ?: 'Kahani'), 'Part number: ' . ($part?->sort_order ?? 1)];
        if ($story?->description) {
            $details[] = 'Details: ' . Str::limit(strip_tags($story->description), 300);
        }
        // Collection me har card alag post hai (jaise ek rashi) — caption usi ki baat kare
        if (! $wholePart && ($astro || $story?->isCollection()) && filled($card->text)) {
            $details[] = 'Is post ka text: ' . Str::limit(preg_replace('/\s+/u', ' ', strip_tags($card->text)), 500);
        }

        return [$lang, $astro ? 'rashifal / jyotish post' : ($story?->isCollection() ? 'post' : 'kahani'), implode("\n        ", $details)];
    }

    /** AI caption + hashtags; galat bhasha me aaye to ek baar dobara, phir bhi galat to error (galat bhasha kabhi save nahi). */
    private function generate(PartCard $card, string $prompt, array $tags, int $maxTags): string
    {
        $story = $card->part?->story;
        if (in_array($story?->type, self::ASTRO_TYPES, true)) {
            $tags = array_merge(
                array_values(array_filter($tags, fn ($t) => ! preg_match('/kahani|story/i', $t))),
                ['#rashifal', '#astrology', '#jyotish', $story?->language === 'gujarati' ? '#gujaratirashifal' : '#aajkarashifal'],
            );
        } elseif (! in_array($story?->language, [null, 'hindi', 'hinglish'], true)) {
            $tags = array_values(array_filter($tags, fn ($t) => ! str_contains($t, 'hindi')));
        }

        // 🧠 Is account ke isi type ke sabse zyada chale hook — AI unke andaaz me pehli line / title likhe
        $prompt .= \App\Support\ContentInsights::promptBlock($story?->user_id, (string) ($story?->type ?: 'story'), $story?->language);

        return GeminiClient::withUser($story?->user_id, function () use ($prompt, $tags, $maxTags, $story) {
            for ($try = 1; $try <= 2; $try++) {
                $caption = $this->callAi($prompt);
                if (! self::wrongScript($caption, $story?->language)) {
                    return $this->appendHashtags($caption, $tags, $maxTags);
                }
                Log::warning('Caption AI: galat bhasha', ['language' => $story?->language, 'caption' => Str::limit($caption, 120)]);
            }

            throw new \RuntimeException('AI ne caption galat bhasha me di — dobara try karein.');
        });
    }

    /** Caption collection ki bhasha ki lipi me nahi hai? (hashtags nahi ginte — wo mix ho sakte hain) */
    public static function wrongScript(?string $caption, ?string $language): bool
    {
        $text = preg_replace('/#\S+/u', '', (string) $caption);
        // Sirf akshar — "।" dono lipiyon me chalta hai
        $deva = preg_match_all('/[\x{0900}-\x{0963}\x{0966}-\x{097F}]/u', $text);
        $guj  = preg_match_all('/[\x{0A80}-\x{0AFF}]/u', $text);

        return match ($language) {
            'gujarati'            => $deva > $guj,
            'hinglish', 'english' => $deva + $guj > preg_match_all('/[A-Za-z]/', $text),
            default               => $guj > $deva,
        };
    }

    /**
     * Ek card ke liye YouTube Shorts caption (title-line + description + YouTube
     * trending hashtags) generate karo.
     *
     * @throws \RuntimeException agar AI se caption na bane.
     */
    public function forYoutube(PartCard $card, bool $wholePart = false): string
    {
        [$lang, $what, $details] = $this->context($card, $wholePart);

        $prompt = <<<TXT
        Tum ek expert YouTube Shorts creator ho. Neeche di gayi {$what} ke liye ek YouTube Short ka caption likho.

        Rules:
        - BHASHA: title aur description sirf {$lang} me likho, kisi aur bhasha ya lipi me nahi (title kisi aur bhasha me ho tab bhi).
        - Pehli line: ek chhota, curiosity-driven TITLE (max 80 characters, halka emoji chalega).
        - Uske baad 1-2 lines ka chhota description jo viewer ko dekhne par majboor kare.
        - Phir ek khaali line, phir 8-10 relevant YouTube Shorts hashtags ({$lang} + English mix, sab # ke saath, ek hi line me, #Shorts zaroor ho).
        - Sirf caption do — koi explanation, quotes ya "Title:"/"Caption:" jaisa label mat likho.

        {$details}
        TXT;

        return $this->generate($card, $prompt, self::YOUTUBE_TRENDING_HASHTAGS, 15);
    }

    /**
     * Pollinations text API ko prompt bhejo aur saaf caption text wapas lao.
     *
     * @throws \RuntimeException
     */
    private function callAi(string $prompt): string
    {
        // Gemini (agar key ho) — behtar + reliable; warna Pollinations par fallback
        if (GeminiClient::hasKeys()) {
            try {
                return $this->callGemini($prompt);
            } catch (\Throwable $e) {
                Log::warning('Caption AI: Gemini fail, Pollinations fallback', ['error' => $e->getMessage()]);
            }
        }

        return $this->callPollinations($prompt);
    }

    private function callGemini(string $prompt): string
    {
        $payload = [
            'contents'         => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 1.0],
        ];

        $res = GeminiClient::generateContent(
            config('services.gemini.text_models'),
            $payload,
            60,
            [
                'retry503'             => false,
                'stripThinkingOnNon25' => false,
                'accept'               => fn ($r) => trim((string) $r->json('candidates.0.content.parts.0.text')) !== '',
            ],
        );

        return $this->cleanCaption(trim((string) $res->json('candidates.0.content.parts.0.text')));
    }

    private function callPollinations(string $prompt): string
    {
        $url = 'https://text.pollinations.ai/' . rawurlencode($prompt);
        $status = 0;

        // openai-fast clean text; openai backup (mistral/llama Pollinations ne hata diye)
        foreach (['openai-fast', 'openai'] as $i => $model) {
            $res = Http::timeout(60)->get($url, ['model' => $model]);
            $caption = $this->unwrapChat(trim($res->body()));

            if ($res->successful() && $caption !== '' && ! Str::startsWith($caption, ['<', '{'])) {
                return $this->cleanCaption($caption);
            }
            $status = $res->status() ?: $status;
            if ($status === 429 && $i < 2) {
                sleep(2);
            }
        }

        throw new \RuntimeException('AI caption service abhi busy hai (HTTP ' . $status . '). Thodi der baad try karein.');
    }

    /** Pollinations kabhi chat-object / reasoning wrapper deta hai — actual text nikaalo. */
    private function unwrapChat(string $body): string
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

    /** Aage/peeche ke quote marks hata do agar AI ne laga diye. */
    private function cleanCaption(string $caption): string
    {
        return trim($caption, "\"' \n\r\t");
    }

    /**
     * Caption ke ant me trending hashtags jodo — jo pehle se present nahi hain
     * sirf wahi, aur `$maxTotal` hashtag limit ke andar rehte hue.
     */
    private function appendHashtags(string $caption, array $tags, int $maxTotal): string
    {
        // Caption me pehle se maujood hashtags (case-insensitive)
        preg_match_all('/#[\p{L}\p{N}_]+/u', $caption, $matches);
        $existing = array_map(fn ($h) => Str::lower($h), $matches[0]);

        $toAdd = array_values(array_filter(
            $tags,
            fn ($tag) => ! in_array(Str::lower($tag), $existing, true)
        ));

        $room = max(0, $maxTotal - count($existing));
        $toAdd = array_slice($toAdd, 0, $room);

        if (empty($toAdd)) {
            return $caption;
        }

        return rtrim($caption) . "\n" . implode(' ', $toAdd);
    }
}
