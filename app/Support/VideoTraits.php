<?php

namespace App\Support;

use App\Models\PartCard;
use App\Services\GeminiTtsService;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * 🎬 Video ki chhoti jaankari (PartCard::traits) — lambai, awaaz ka engine, design / presenter.
 * ContentInsights isi se seekhta hai ki kitni lambi video aur kaunsi awaaz zyada chalti hai.
 */
class VideoTraits
{
    /**
     * Studio jab video save karta hai to request me `duration` (second) aur `audio` (tts/<sha1>.wav) aate hain —
     * unse traits. Aisi request na ho (ya console ho) to [].
     *
     * @return array{seconds?:int, voice?:string, theme?:string}
     */
    public static function fromRequest(): array
    {
        $request = request();
        $out = [];

        $duration = $request->input('duration');
        if (is_numeric($duration) && $duration > 0) {
            $out['seconds'] = (int) round((float) $duration);
        }

        $audio = $request->input('audio');
        if (is_string($audio) && preg_match('#^tts/[a-f0-9]{40}\.wav$#', $audio)) {
            $out['voice'] = app(GeminiTtsService::class)->engineOf($audio); // edge | gemini | free
        }

        if (! $out) {
            return []; // ye video save wali request nahi
        }

        // Design / presenter — jis studio me jo naam ho
        foreach (['presenter', 'series', 'style', 'look', 'theme'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && preg_match('/^[a-z0-9_-]{1,30}$/i', $value)) {
                $out['theme'] = strtolower($value);
                break;
            }
        }

        return $out;
    }

    /**
     * Purane bane-banaye video (cards/vp-….mp4) ki lambai file se naap kar yaad rakho.
     * Lautata hai second, ya null (prebuilt video nahi / naap nahi paye).
     */
    public static function rememberLength(PartCard $card): ?int
    {
        if (isset($card->traits['seconds'])) {
            return (int) $card->traits['seconds'];
        }

        $mp4 = PrebuiltReel::path($card);
        $seconds = $mp4 ? self::probeSeconds(Storage::disk('public')->path($mp4)) : null;
        if ($seconds) {
            $card->mergeTraits(['seconds' => $seconds]);
        }

        return $seconds;
    }

    /** ffmpeg se video ki lambai (second). */
    public static function probeSeconds(string $absPath): ?int
    {
        try {
            $out = Process::timeout(30)->run([config('services.ffmpeg.path', 'ffmpeg'), '-hide_banner', '-i', $absPath]);
            if (preg_match('/Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)/', $out->errorOutput() . $out->output(), $m)) {
                return max(1, (int) round((int) $m[1] * 3600 + (int) $m[2] * 60 + (float) $m[3]));
            }
        } catch (\Throwable $e) {
            // naap nahi paye — koi baat nahi
        }

        return null;
    }
}
