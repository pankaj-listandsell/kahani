<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * AI se image banane ke liye service.
 * Pollinations.ai use karta hai — bilkul free, koi API key nahi chahiye.
 */
class ImageService
{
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
