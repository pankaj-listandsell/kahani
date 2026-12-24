<?php

namespace App\Support;

use App\Models\Story;

/**
 * 🔥 Har video ke caption me viral / trending hashtags — Instagram, Facebook, YouTube teeno par.
 *
 * Post hone se theek pehle (services me) lagta hai, isliye har module ka video cover hota hai
 * (auto-post ho ya button). Jo tag pehle se caption me ho use dobara nahi jodta, aur platform
 * ki limit ka dhyaan rakhta hai: IG/FB 30 hashtag (zyada par post fail), YouTube 15 (zyada par
 * YouTube saare tags ignore kar deta hai).
 */
class TrendingTags
{
    /** Platform ke viral tags (pehle wale sabse zaroori). */
    public const PLATFORM = [
        'instagram'    => ['#viral', '#trending', '#reels', '#explore', '#explorepage', '#reelsinstagram', '#viralreels', '#instagood'],
        'facebook'     => ['#viral', '#trending', '#reels', '#fbreels', '#facebookreels', '#viralreels', '#reelsvideo'],
        'youtube'      => ['#shorts', '#viral', '#trending', '#youtubeshorts', '#shortsfeed'],
        'youtube_long' => ['#viral', '#trending'],
    ];

    /** Content ke hisaab se (story type → tags). */
    public const TOPIC = [
        'bhakti'   => ['#sanatandharma', '#bhakti', '#jyotish', '#astrology', '#hindu'],
        'rashi'    => ['#rashifal', '#horoscope', '#jyotish', '#astrology', '#zodiac'],
        'vastu'    => ['#vastu', '#vastutips', '#vastushastra', '#jyotish', '#sanatandharma'],
        'kahani'   => ['#kahani', '#story', '#emotionalstory', '#lifelessons'],
        'shayari'  => ['#shayari', '#love', '#poetry', '#sadshayari'],
        'nuskha'   => ['#gharelunuskhe', '#healthtips', '#ayurveda', '#homeremedies'],
        'gk'       => ['#gk', '#gujaratgk', '#competitiveexam', '#gpsc', '#police'],
        'motivate' => ['#motivation', '#success', '#inspiration', '#quotes'],
        'funny'    => ['#comedy', '#funny', '#jokes', '#memes'],
        'fact'     => ['#facts', '#amazingfacts', '#knowledge'],
    ];

    private const TYPE_TOPIC = [
        'rashifal' => 'rashi', 'rashifal_daily_video' => 'rashi', 'rashifal_long' => 'rashi', 'rashi_yog' => 'rashi', 'varshphal' => 'rashi', 'janm_mahina' => 'rashi',
        'panchang' => 'bhakti', 'dharmik' => 'bhakti', 'khaas_din' => 'bhakti', 'toon_katha' => 'bhakti', 'custom_reel' => 'bhakti',
        'pandit_studio' => 'bhakti', 'dharma_carousel' => 'bhakti',
        'vastu' => 'vastu',
        'story' => 'kahani', 'romance' => 'kahani', 'prem_patra' => 'kahani', 'salah' => 'kahani',
        'shayari' => 'shayari', 'nuskha' => 'nuskha',
        'quiz' => 'gk', 'constable_guide' => 'gk', 'constable_motivation' => 'motivate',
        'growth_tips' => 'motivate', 'quote' => 'motivate', 'status' => 'motivate',
        'joke' => 'funny', 'ukhana' => 'funny', 'fact' => 'fact',
    ];

    private const LANGUAGE = [
        'hindi'    => ['#hindi', '#india'],
        'gujarati' => ['#gujarati', '#gujju', '#gujarat'],
    ];

    /** Platform ki kul hashtag limit, aur ek baar me kitne naye jodne. */
    private const LIMIT = ['instagram' => [30, 12], 'facebook' => [30, 10], 'youtube' => [15, 8], 'youtube_long' => [15, 6]];

    /** Caption me trending hashtags jodo (jo pehle se hain unhe chhod kar). */
    public static function add(?string $caption, string $platform, ?Story $story = null, ?string $type = null): string
    {
        $caption = self::stripForeign(rtrim((string) $caption), $platform);
        $existing = self::tagsIn($caption);
        [$max, $perPost] = self::LIMIT[$platform] ?? [30, 10];

        $room = min($perPost, $max - count($existing));
        if ($room <= 0) {
            return $caption;
        }

        $new = [];
        foreach (self::wanted($platform, $type ?? $story?->type, self::languageOf($caption, $story)) as $tag) {
            $key = mb_strtolower($tag);
            if (isset($existing[$key]) || isset($new[$key])) {
                continue;
            }
            $new[$key] = $tag;
            if (count($new) >= $room) {
                break;
            }
        }
        if (! $new) {
            return $caption;
        }

        $line = implode(' ', $new);
        // Aakhri line pehle se hashtags ki ho to usi me jodo, warna nayi line
        $lines = preg_split('/\R/u', $caption);
        $last = trim((string) end($lines));
        if ($last !== '' && preg_match('/^(#\S+\s*)+$/u', $last)) {
            return $caption . ' ' . $line;
        }

        return $caption === '' ? $line : $caption . "\n\n" . $line;
    }

    /**
     * Doosre platform ke khaas tags hatao — har platform ka apna caption: FB par #explore/#instagood
     * nahi, IG par #fbreels/#shorts nahi, lambe YouTube video par #shorts nahi.
     */
    public static function stripForeign(string $caption, string $platform): string
    {
        $own = array_map('mb_strtolower', self::PLATFORM[$platform] ?? []);
        $foreign = [];
        foreach (self::PLATFORM as $p => $tags) {
            foreach ($tags as $t) {
                if ($p !== $platform && ! in_array(mb_strtolower($t), $own, true)) {
                    $foreign[mb_strtolower($t)] = true;
                }
            }
        }

        $lines = [];
        foreach (preg_split('/\R/u', $caption) as $line) {
            $before = $line;
            $hadTag = str_contains($line, '#');
            $line = preg_replace_callback('/(^|\s)(#[\p{L}\p{M}\p{N}_]+)(?=\s|$)/u',
                fn ($m) => isset($foreign[mb_strtolower($m[2])]) ? $m[1] : $m[0], $line);
            $line = preg_replace('/[ \t]{2,}/', ' ', $line);
            $line = $line === $before ? rtrim($line) : trim($line);
            // Sirf hata-ye gaye tags wali line khaali ho gayi to use bhi hatao
            if ($hadTag && trim($line) === '') {
                continue;
            }
            $lines[] = $line;
        }

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }

    /** Kaun se tags, kis kram me: platform ke 4 sabse zaroori → content → bhasha → baaki viral. */
    private static function wanted(string $platform, ?string $type, string $language): array
    {
        $viral = self::PLATFORM[$platform] ?? self::PLATFORM['instagram'];
        $topic = self::TOPIC[self::TYPE_TOPIC[(string) $type] ?? 'bhakti'] ?? [];

        return [...array_slice($viral, 0, 4), ...array_slice($topic, 0, 3), ...(self::LANGUAGE[$language] ?? []), ...array_slice($viral, 4), ...array_slice($topic, 3)];
    }

    /** Caption ki script se bhasha (Gujarati akshar → gujarati), warna story ki. */
    private static function languageOf(string $caption, ?Story $story): string
    {
        if (preg_match('/[\x{0A80}-\x{0AFF}]/u', $caption)) {
            return 'gujarati';
        }
        if (preg_match('/[\x{0900}-\x{097F}]/u', $caption)) {
            return 'hindi';
        }

        return in_array($story?->language, ['hindi', 'gujarati'], true) ? $story->language : 'hindi';
    }

    /** @return array<string, true> lowercase tag => true */
    private static function tagsIn(string $caption): array
    {
        preg_match_all('/#[\p{L}\p{M}\p{N}_]+/u', $caption, $m);

        return array_fill_keys(array_map('mb_strtolower', $m[0]), true);
    }
}
