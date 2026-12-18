<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Story;
use App\Support\GeminiClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * AI se image banane ke liye service.
 * Story covers ke liye Cloudflare Workers AI (Flux.1 Schnell) + Pollinations fallback,
 * aur part/scene vectors ke liye Pollinations.ai use karta hai.
 */
class ImageService
{
    /** Studio key → English visual style hint for 9:16 AI cover images. */
    private const STUDIO_THEMES = [
        'varshphal'    => 'mystical Vedic astrology cosmos, glowing golden zodiac wheel and constellations, auspicious Indian planetary aura',
        'rashi_yog'    => 'celestial Hindu astrology planets and zodiac mandala glowing in deep cosmic sky, sacred golden light',
        'khaas_din'    => 'auspicious Hindu festival and temple diya light, sacred cosmic alignment, warm spiritual glow',
        'toon_katha'   => 'vibrant Indian devotional illustration, serene temple glow, sacred mythology atmosphere',
        'vector_video' => 'devotional Indian sacred art illustration, glowing golden aura, warm temple atmosphere',
        'growth'       => 'modern vibrant smartphone creator studio, glowing upward growth energy, bold social media aesthetic',
        'quiz'         => 'dramatic Indian police exam and knowledge spotlight, bold golden focus rays, dark navy studio background',
        'rashifal'     => 'mystical zodiac stars and glowing golden moon, Vedic astrology aesthetic',
        'salah'        => 'warm empathetic Indian lifestyle illustration, thoughtful evening window light',
        'romance'      => 'romantic Indian evening atmosphere, soft lantern glow and rose petals, dreamy bokeh',
        'reel'         => 'cinematic vibrant Indian social media reel background, dramatic lighting',
    ];

    /** Map Story::$type to a visual cover theme key. */
    public static function studioForType(?string $type): string
    {
        return match ($type) {
            'growth_tips'                           => 'growth',
            'constable_guide', 'constable_motivation' => 'quiz',
            default                                 => $type ?: 'reel',
        };
    }

    /** Exact cover pixel dimensions [width, height] matching the rendered video for a Story type. */
    public static function reelDimensionsFor(?string $type): array
    {
        return $type === 'vector_video' ? [1080, 1920] : [720, 1280];
    }

    /** Crop/resize uploaded image bytes and save as JPEG at $destJpg. */
    public function saveUploadedReelCover(string $destJpg, string $bytes, int $width = 720, int $height = 1280): void
    {
        Storage::disk('public')->put($destJpg, $this->cropToJpeg($bytes, $width, $height));
    }

    /**
     * Story ke liye 9:16 (720×1280) AI cover image banao:
     * Cloudflare Workers AI (pehle) → fail/unconfigured par Pollinations.ai fallback.
     *
     * @return array{path:string, provider:string}
     */
    public function generateCover(Story $story, ?string $customPrompt = null, ?int $userId = null): array
    {
        $uid    = $userId ?? $story->user_id ?? Auth::id();
        $prompt = $this->buildCoverPrompt($story, $customPrompt, $uid);

        ['bytes' => $bytes, 'provider' => $provider] = $this->generateCoverBytes($prompt, $uid);

        $jpeg     = $this->cropToJpeg($bytes, 720, 1280);
        $filename = 'covers/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($filename, $jpeg);

        return ['path' => $filename, 'provider' => $provider];
    }

    /**
     * Video MP4 ke ~1 sec par aane wali screen (frame) se seedha cover JPEG banao.
     * AI image generation bilkul nahi — 1s frame extract (ya <1s clip par 0.1s),
     * aur agar test/temp video par ffmpeg frame na de sake to $fallbackBinary save hota hai.
     *
     * @return string 'video_frame' | 'canvas'
     */
    public function saveVideoFrameCover(
        string $destJpg,
        ?string $mp4Path = null,
        ?string $fallbackBinary = null,
        float $atSeconds = 1.0,
        int $width = 720,
        int $height = 1280,
    ): string {
        $disk = Storage::disk('public');
        $mp4Rel = $mp4Path ?: (string) preg_replace('/\.jpe?g$/i', '.mp4', $destJpg);
        $mp4Abs = $mp4Rel !== '' && $disk->exists($mp4Rel) ? $disk->path($mp4Rel) : null;

        if ($mp4Abs && is_file($mp4Abs)) {
            $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
            $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vframe_' . Str::uuid() . '.jpg';

            foreach (array_unique([max(0.0, $atSeconds), 0.1]) as $seek) {
                try {
                    $res = Process::timeout(30)->run([
                        $ffmpeg, '-y', '-ss', number_format((float) $seek, 2, '.', ''),
                        '-i', $mp4Abs, '-vframes', '1', '-q:v', '2', $tmp,
                    ]);
                    if ($res->successful() && is_file($tmp) && filesize($tmp) > 500) {
                        $bytes = file_get_contents($tmp);
                        @unlink($tmp);
                        if (is_string($bytes) && $bytes !== '') {
                            $disk->put($destJpg, $this->cropToJpeg($bytes, $width, $height));

                            return 'video_frame';
                        }
                    }
                } catch (\Throwable) {
                    // Fallback below if ffmpeg unavailable
                }
                @unlink($tmp);
            }
        }

        if ($fallbackBinary !== null && $fallbackBinary !== '') {
            $disk->put($destJpg, $fallbackBinary);

            return 'canvas';
        }

        throw new \RuntimeException('Video ke 1 sec frame se cover image extract nahi ho saki.');
    }

    /**
     * Kisi bhi Reel video ke liye AI se 9:16 (720×1280) cover image banao aur $destJpg par save karo.
     * Cloudflare Workers AI (pehle) → Pollinations → fail ho to $fallbackBinary (canvas/frame cover)
     * rakh deta hai taaki video save kabhi na ruke.
     *
     * @return string 'cloudflare' | 'pollinations' | 'canvas'
     */
    public function saveAiReelCover(
        string $destJpg,
        string $title,
        string $context = '',
        ?int $userId = null,
        ?string $fallbackBinary = null,
        string $studio = 'reel',
        int $width = 720,
        int $height = 1280,
    ): string {
        $uid    = $userId ?? Auth::id();
        $prompt = $this->buildReelCoverPrompt($title, $context, $studio, $uid);

        try {
            ['bytes' => $bytes, 'provider' => $provider] = $this->generateCoverBytes($prompt, $uid);
            Storage::disk('public')->put($destJpg, $this->cropToJpeg($bytes, $width, $height));

            return $provider;
        } catch (\Throwable $e) {
            if ($fallbackBinary !== null && $fallbackBinary !== '') {
                Log::warning('AI reel cover fail, canvas fallback used', ['studio' => $studio, 'error' => $e->getMessage()]);
                Storage::disk('public')->put($destJpg, $fallbackBinary);

                return 'canvas';
            }

            throw $e;
        }
    }

    /**
     * Animated Katha scene ke liye AI painting (Cloudflare Flux.1 Schnell → Pollinations fallback).
     * Vertical 9:16 (720×1280) ya square (768×768) JPEG me crop karke public disk par save karta hai.
     *
     * @return array{path:string, provider:string}
     */
    public function saveToonSceneImage(
        string $subject,
        string $folder = 'toon-img',
        int $width = 720,
        int $height = 1280,
        ?int $userId = null,
        ?string $style = null,
    ): array {
        $uid   = $userId ?? Auth::id();
        $clean = trim(preg_replace('/\s+/', ' ', $subject));
        $framing = $height > $width ? 'vertical 9:16 portrait composition' : 'balanced square composition';

        if ($clean !== '' && preg_match('/[^\x20-\x7E]/', $clean)) {
            $prompt = $this->buildReelCoverPrompt($clean, '', 'toon_katha', $uid);
            if ($height <= $width) {
                $prompt = str_replace('vertical 9:16 portrait composition', $framing, $prompt);
            }
            if ($style === 'storybook') {
                $prompt = "2D Indian folk storybook vector illustration, subtle paper grain texture, clean dark ink outlines, warm amber lantern light and deep twilight teal tones, {$prompt}";
            }
        } else {
            $base = $clean !== '' ? $clean : 'serene Indian Hindu temple courtyards with glowing oil lamps';
            $prompt = $style === 'vastu'
                // 🏠 Vastu video: asli jaisa sundar Indian ghar — painting nahi, cinematic photoreal render
                ? "cinematic photorealistic interior photograph of a beautiful clean modern Indian home, {$base}, soft warm natural sunlight, harmonious calm atmosphere, rich realistic detail, shallow depth of field, {$framing}, no people, no text, no letters, no words, no numbers, no watermark"
                : ($style === 'storybook'
                ? "2D Indian folk storybook vector illustration, {$base}, clean dark ink outlines, expressive stylized characters, subtle warm paper grain texture, glowing warm amber highlights over deep twilight teal atmosphere, clean upper sky space, {$framing}, no text, no letters, no words, no watermark"
                : "cinematic Indian devotional digital painting, {$base}, divine warm golden light, rich detailed artwork, {$framing}, no text, no letters, no words, no watermark");
        }

        ['bytes' => $bytes, 'provider' => $provider] = $this->generateCoverBytes($prompt, $uid);
        $path = trim($folder, '/') . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($path, $this->cropToJpeg($bytes, $width, $height));

        return ['path' => $path, 'provider' => $provider];
    }

    /**
     * Shared AI image fetch: Cloudflare Workers AI (pehle) → Pollinations.ai fallback.
     *
     * @return array{bytes:string, provider:string}
     */
    protected function generateCoverBytes(string $prompt, ?int $userId = null): array
    {
        $bytes    = null;
        $provider = null;
        $errors   = [];

        if ($creds = $this->cloudflareCredentials($userId)) {
            try {
                $bytes    = $this->cloudflareImage($prompt, $creds['account_id'], $creds['token']);
                $provider = 'cloudflare';
            } catch (\Throwable $e) {
                Log::warning('Cloudflare cover generation failed, Pollinations fallback', ['error' => $e->getMessage()]);
                $errors[] = 'Cloudflare: ' . $e->getMessage();
            }
        }

        if ($bytes === null) {
            try {
                $bytes    = $this->pollinationsCoverBytes($prompt);
                $provider = 'pollinations';
            } catch (\Throwable $e) {
                $errors[] = 'Pollinations: ' . $e->getMessage();
            }
        }

        if ($bytes === null) {
            throw new \RuntimeException($errors !== [] ? implode(' | ', $errors) : 'AI cover generate nahi ho paya.');
        }

        return ['bytes' => $bytes, 'provider' => $provider];
    }

    protected function buildReelCoverPrompt(string $title, string $context, string $studio, ?int $userId): string
    {
        $theme = self::STUDIO_THEMES[$studio] ?? self::STUDIO_THEMES['reel'];
        $raw   = trim($title . '. ' . Str::limit(strip_tags($context), 220));

        if ($raw !== '' && GeminiClient::hasKeys($userId)) {
            try {
                $ask = "Convert this Indian video topic into ONE vivid English image-generation prompt (max 40 words) for a vertical 9:16 social media reel cover matching this aesthetic ({$theme}). Describe visual elements, lighting and mood without any text, letters, numbers or logos. Return ONLY the English prompt:\n\n" . $raw;
                $res = GeminiClient::generateContent(
                    config('services.gemini.text_models'),
                    ['contents' => [['parts' => [['text' => $ask]]]], 'generationConfig' => ['temperature' => 0.7, 'thinkingConfig' => ['thinkingBudget' => 0]]],
                    25,
                    ['userId' => $userId, 'retry503' => false],
                );
                $eng = trim((string) $res->json('candidates.0.content.parts.0.text'));
                if ($eng !== '') {
                    return $eng . ', vertical 9:16 portrait composition, cinematic lighting, no text, no letters, no watermark';
                }
            } catch (\Throwable) {
                // Gemini optional — seedha fallback prompt use karo
            }
        }

        $ascii = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^\x20-\x7E]+/', ' ', $title)));

        return trim(($ascii !== '' ? "{$ascii}, " : '') . "{$theme}, vertical 9:16 portrait framing, cinematic lighting, rich detail, no text, no letters, no watermark");
    }

    /** User Settings me Cloudflare credentials hon to wo, warna `.env` fallback. */
    public function cloudflareCredentials(?int $userId = null): ?array
    {
        $uid = $userId ?? Auth::id();
        if ($uid) {
            $acc = trim((string) Setting::getFor($uid, 'cf_account_id', ''));
            $tok = trim((string) Setting::getFor($uid, 'cf_api_token', ''));
            if ($acc !== '' && $tok !== '') {
                return ['account_id' => $acc, 'token' => $tok];
            }
        }

        $acc = trim((string) config('services.cloudflare.account_id', ''));
        $tok = trim((string) config('services.cloudflare.token', ''));

        return ($acc !== '' && $tok !== '') ? ['account_id' => $acc, 'token' => $tok] : null;
    }

    protected function cloudflareImage(string $prompt, string $accountId, string $token): string
    {
        $model = (string) config('services.cloudflare.image_model', '@cf/black-forest-labs/flux-1-schnell');
        $url   = "https://api.cloudflare.com/client/v4/accounts/{$accountId}/ai/run/{$model}";

        $res = Http::timeout(120)
            ->withToken($token)
            ->post($url, [
                'prompt' => Str::limit($prompt, 2000, ''),
                'steps'  => 4,
            ]);

        if (! $res->successful()) {
            $err = $res->json('errors.0.message') ?? $res->json('error') ?? ('HTTP ' . $res->status());
            throw new \RuntimeException((string) $err);
        }

        if (str_starts_with((string) $res->header('Content-Type'), 'image/') && strlen($res->body()) > 1000) {
            return $res->body();
        }

        $b64 = $res->json('result.image');
        if (is_string($b64) && $b64 !== '') {
            $bin = base64_decode($b64, true);
            if ($bin !== false && strlen($bin) > 1000) {
                return $bin;
            }
        }

        throw new \RuntimeException('Cloudflare se valid image nahi mili.');
    }

    protected function pollinationsCoverBytes(string $prompt): string
    {
        $url = 'https://image.pollinations.ai/prompt/' . rawurlencode($prompt);
        $req = Http::timeout(150);
        if ($key = config('services.pollinations.key')) {
            $req = $req->withToken($key);
        }

        $res = $req->get($url, [
            'width'  => 768,
            'height' => 1344,
            'nologo' => 'true',
            'model'  => 'flux',
            'seed'   => random_int(1, 999999),
        ]);

        if ($res->status() === 402 || $res->status() === 429) {
            throw new \RuntimeException('Pollinations free limit (45s me 1 image) — thodi der baad try karein.');
        }

        if (! $res->successful() || ! str_starts_with((string) $res->header('Content-Type'), 'image/') || strlen($res->body()) < 1000) {
            throw new \RuntimeException('Pollinations image error (HTTP ' . $res->status() . ').');
        }

        // Keyless Pollinations bottom patti watermark trim
        $src = @imagecreatefromstring($res->body());
        if (! $src) {
            return $res->body();
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $trim = config('services.pollinations.key') ? 0 : min(72, (int) round($h * 0.06));
        $out  = imagecreatetruecolor($w, max(1, $h - $trim));
        imagecopy($out, $src, 0, 0, 0, 0, $w, max(1, $h - $trim));
        ob_start();
        imagejpeg($out, null, 92);
        $bytes = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($out);

        return $bytes;
    }

    protected function buildCoverPrompt(Story $story, ?string $customPrompt, ?int $userId): string
    {
        $custom = trim((string) $customPrompt);
        $base   = $custom !== '' ? $custom : trim($story->title . '. ' . Str::limit(strip_tags((string) $story->description), 220));

        // Non-ASCII (Hindi/Gujarati) ya auto-title ho aur Gemini key ho to crisp English visual scene banwao
        if (($custom === '' || preg_match('/[^\x20-\x7E]/', $base)) && GeminiClient::hasKeys($userId)) {
            try {
                $ask = "Convert this Indian story idea into ONE vivid English image-generation prompt (max 45 words) for a vertical 9:16 dramatic book/reel cover illustration. Describe scenery, mood, lighting, characters without any text, letters, or words in the image. Return ONLY the English prompt:\n\n" . $base;
                $res = GeminiClient::generateContent(
                    config('services.gemini.text_models'),
                    ['contents' => [['parts' => [['text' => $ask]]]], 'generationConfig' => ['temperature' => 0.7, 'thinkingConfig' => ['thinkingBudget' => 0]]],
                    30,
                    ['userId' => $userId, 'retry503' => false],
                );
                $eng = trim((string) $res->json('candidates.0.content.parts.0.text'));
                if ($eng !== '') {
                    return $eng . ', vertical 9:16 portrait composition, cinematic lighting, rich Indian atmosphere, no text, no letters, no watermark';
                }
            } catch (\Throwable) {
                // Gemini optional — seedha fallback prompt use karo
            }
        }

        $safe = preg_replace('/[^\x20-\x7E]+/', ' ', $base);
        $safe = trim((string) preg_replace('/\s+/', ' ', (string) $safe));
        if ($safe === '') {
            $safe = 'emotional Indian village and family story scene at golden hour';
        }

        return "dramatic Indian story cover illustration, {$safe}, cinematic moody lighting, vertical 9:16 portrait framing, rich detail, no text, no letters, no watermark";
    }

    /** Raw image bytes ko center-crop + resample karke exact W×H JPEG banao. */
    protected function cropToJpeg(string $bytes, int $targetW = 720, int $targetH = 1280): string
    {
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            throw new \RuntimeException('Generated image decode nahi ho paayi.');
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $srcRatio    = $srcW / max(1, $srcH);
        $targetRatio = $targetW / max(1, $targetH);

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
            $cropX = (int) round(($srcW - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
            $cropX = 0;
            $cropY = (int) round(($srcH - $cropH) / 2);
        }

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);

        ob_start();
        imagejpeg($dst, null, 90);
        $jpeg = (string) ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return $jpeg;
    }
    /**
     * Diye gaye prompt se image banao aur storage/app/public/<folder> mein save karo.
     *
     * @param  int     $width   Image width  (default 1024)
     * @param  int     $height  Image height (default 768). Cover 9:16 ke liye 720x1280.
     * @param  string  $folder  Kahan save karein — "parts" ya "covers".
     *
     * @return string  Saved image ka path (jaise "covers/abcd.jpg")
     *
     * @throws \RuntimeException agar image nahi ban paayi.
     */
    public function generate(string $prompt, int $width = 1024, int $height = 768, string $folder = 'parts'): string
    {
        $prompt = trim($prompt);

        if ($prompt === '') {
            throw new \RuntimeException('Image prompt khaali hai.');
        }

        // Har baar naya result mile isliye random seed
        $seed = random_int(1, 999999);

        $url = 'https://image.pollinations.ai/prompt/' . rawurlencode($prompt);

        $response = Http::timeout(150)
            ->retry(2, 2000, throw: false)
            ->get($url, [
                'width'   => $width,
                'height'  => $height,
                'nologo'  => 'true',
                'model'   => 'flux',
                'enhance' => 'true', // Pollinations LLM prompt ko aur behtar/cinematic banata hai
                'seed'    => $seed,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('AI image service ne error diya (HTTP ' . $response->status() . '). Thodi der baad try karein.');
        }

        $bytes = $response->body();

        // Kabhi-kabhi service HTML/error text de deti hai — verify karo ki image hai
        if (strlen($bytes) < 1000 || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            throw new \RuntimeException('AI service se valid image nahi mili. Prompt badal kar try karein.');
        }

        $filename = trim($folder, '/') . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($filename, $bytes);

        return $filename;
    }

    /**
     * ✨ Flat vector style AI tasveer (Animated Katha ke scene) — square, neeche ka watermark kaat kar.
     * Bina key free seema: 1 tasveer / 45 sec per IP — tab saaf message.
     *
     * @return string  storage path
     */
    public function vector(string $subject, string $folder = 'toon-img'): string
    {
        $subject = trim($subject);
        if ($subject === '') {
            throw new \RuntimeException('Tasveer ka vishay khaali hai.');
        }
        $prompt = "flat vector illustration of {$subject}, Indian devotional theme, simple clean shapes, soft gradients, warm glowing colours, centered subject, minimal cartoon style, no text, no letters, no watermark";
        $size = 768;
        $extra = 64; // itna lamba banao, phir neeche se kaat do (watermark wahin hota hai)

        $req = Http::timeout(150);
        if ($key = config('services.pollinations.key')) {
            $req = $req->withToken($key);
        }
        $res = $req->get('https://image.pollinations.ai/prompt/' . rawurlencode($prompt), [
            'width' => $size, 'height' => $size + $extra, 'nologo' => 'true', 'model' => 'flux', 'seed' => random_int(1, 999999),
        ]);

        if ($res->status() === 402 || $res->status() === 429) {
            throw new \RuntimeException('AI ki free seema: 45 second me 1 tasveer — thoda ruk kar dobara dabaiye.');
        }
        if (! $res->successful() || ! str_starts_with((string) $res->header('Content-Type'), 'image/') || strlen($res->body()) < 1000) {
            throw new \RuntimeException('AI tasveer nahi bani (HTTP ' . $res->status() . ') — thodi der baad try karein.');
        }

        $src = @imagecreatefromstring($res->body());
        if (! $src) {
            throw new \RuntimeException('AI ki tasveer padh nahi paaye.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h - (int) round($extra * $h / ($size + $extra)));
        $out = imagecreatetruecolor($side, $side);
        imagecopy($out, $src, 0, 0, (int) (($w - $side) / 2), 0, $side, $side); // upar se square — neeche ki patti (watermark) bahar
        ob_start();
        imagejpeg($out, null, 90);
        $bytes = ob_get_clean();
        imagedestroy($src);
        imagedestroy($out);

        $filename = trim($folder, '/') . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($filename, $bytes);

        return $filename;
    }

    /**
     * Purani image delete karo (agar hai).
     */
    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
