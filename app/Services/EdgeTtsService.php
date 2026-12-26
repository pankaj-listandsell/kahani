<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Microsoft Edge Neural TTS (via local Node + msedge-tts) → raw PCM (24kHz mono s16le).
 *
 * Bina API key ke free & unlimited natural Neural voices (Madhur/Swara Hindi,
 * Niranjan/Dhwani Gujarati, Prabhat/Neerja Indian English), persona-wise pitch
 * aur speed tuning ke saath. Gemini quota khatam hone par ya direct mode me chalta hai.
 */
class EdgeTtsService
{
    private const VOICES = [
        'hindi'    => ['male' => 'hi-IN-MadhurNeural',   'female' => 'hi-IN-SwaraNeural'],
        'hinglish' => ['male' => 'hi-IN-MadhurNeural',   'female' => 'hi-IN-SwaraNeural'],
        'gujarati' => ['male' => 'gu-IN-NiranjanNeural', 'female' => 'gu-IN-DhwaniNeural'],
        'english'  => ['male' => 'en-IN-PrabhatNeural',  'female' => 'en-IN-NeerjaNeural'],
    ];

    /** [gender, rate, pitch] per kirdaar persona */
    private const PERSONA_PROFILE = [
        'kathavachak' => ['male', '-6%', '-6Hz'],
        'pujari'      => ['male', '-8%', '-8Hz'],
        'veer'        => ['male', '+6%', '+2Hz'],
        'sutradhar'   => ['male', '+2%', '+0Hz'],
        'josh'        => ['male', '+8%', '+5Hz'],
        'mata'        => ['female', '-5%', '-4Hz'],
        'sakhi'       => ['female', '+0%', '+3Hz'],
        'dadi'        => ['female', '-8%', '-6Hz'],
        'bal'         => ['female', '+5%', '+8Hz'],
        'shant'       => ['female', '-10%', '-4Hz'],
    ];

    /** [gender, rate, pitch] fallback jab persona set na ho */
    private const STYLE_PROFILE = [
        'shayari'    => ['female', '-10%', '-4Hz'],
        'quote'      => ['male', '-5%', '-4Hz'],
        'joke'       => ['male', '+6%', '+4Hz'],
        'yoga'       => ['female', '-8%', '-2Hz'],
        'quiz'       => ['male', '+4%', '+2Hz'],
        'quizhost'   => ['male', '+6%', '+2Hz'],
        'ukhana'     => ['female', '+3%', '+4Hz'],
        'rashifal'   => ['male', '+3%', '+0Hz'],
        'guide'      => ['male', '+0%', '+0Hz'],
        'motivation' => ['male', '+5%', '+2Hz'],
        'katha'      => ['male', '-4%', '-4Hz'],
        'salah'      => ['female', '-2%', '+0Hz'],
        'romance'    => ['female', '-6%', '-3Hz'],
    ];

    private const FEMALE_GEMINI_VOICES = [
        'kore', 'aoede', 'leda', 'zephyr', 'sulafat', 'despina', 'gacrux', 'vindemiatrix',
    ];

    /**
     * Node + bin/edge-tts.mjs available hai ya nahi.
     */
    public function isAvailable(): bool
    {
        return is_file(base_path('bin/edge-tts.mjs'))
            && is_dir(base_path('node_modules/msedge-tts'));
    }

    /**
     * Server par Edge TTS kyun ready nahi hai — saaf Hindi/Hinglish error message.
     */
    public function unavailableReason(): string
    {
        if (! is_file(base_path('bin/edge-tts.mjs'))) {
            return 'bin/edge-tts.mjs file missing hai';
        }
        if (! is_dir(base_path('node_modules/msedge-tts'))) {
            return 'server par Node.js aur `npm install` (msedge-tts package) install nahi hai';
        }

        return 'Node.js binary nahi mili';
    }

    /**
     * Apache/PHP-FPM me minimal PATH hone par common Node binary paths check karo.
     */
    public function resolveNodeBinary(): string
    {
        $cfg = trim((string) config('services.video_studio.node', 'node'));
        if ($cfg !== '' && $cfg !== 'node' && @is_file($cfg)) {
            return $cfg;
        }
        foreach ([
            '/usr/local/bin/node',
            '/usr/bin/node',
            '/opt/homebrew/bin/node',
            'C:\\Program Files\\nodejs\\node.exe',
        ] as $cand) {
            if (@is_file($cand)) {
                return $cand;
            }
        }

        return $cfg !== '' ? $cfg : 'node';
    }

    /**
     * Windows par Node ko `SystemRoot` chahiye — iske bina wo start hote hi crash hota hai
     * ("Assertion failed: ncrypto::CSPRNG(nullptr, 0)" … node::InitializeOncePerProcess), aur awaaz
     * chup-chaap robotic Google TTS par chali jaati thi.
     *
     * `php artisan serve` ki web request me $_SERVER me system ke variables nahi hote, isliye PHP
     * child process ko sirf .env wale variables deta hai (cron / queue me sab milte hain — wahan theek tha).
     * Isliye zaroori Windows variables yahan khud dete hain. Linux / Mac par kuch nahi badalta.
     *
     * @return array<string, string>
     */
    public function nodeEnv(?string $osFamily = null): array
    {
        if (($osFamily ?? PHP_OS_FAMILY) !== 'Windows') {
            return [];
        }

        $env = [];
        foreach (['SystemRoot', 'windir', 'TEMP', 'TMP'] as $name) {
            $value = getenv($name);
            if (is_string($value) && $value !== '') {
                $env[$name] = $value;
            }
        }
        $env['SystemRoot'] ??= $env['windir'] ?? 'C:\\Windows';

        return $env;
    }

    /**
     * Language + persona + style se sahi Edge Neural voice aur prosody chuno.
     *
     * @return array{voice:string, rate:string, pitch:string}
     */
    public function resolveProfile(string $language = 'hindi', ?string $persona = null, string $style = 'story', ?string $voiceHint = null): array
    {
        $lang = match (strtolower(trim($language))) {
            'gujarati' => 'gujarati',
            'english'  => 'english',
            'hinglish' => 'hinglish',
            default    => 'hindi',
        };

        $profile = null;
        if ($persona && isset(self::PERSONA_PROFILE[$persona])) {
            $profile = self::PERSONA_PROFILE[$persona];
        } else {
            $profile = self::STYLE_PROFILE[$style] ?? ['male', '+0%', '+0Hz'];
            if ($voiceHint && in_array(strtolower(trim($voiceHint)), self::FEMALE_GEMINI_VOICES, true)) {
                $profile[0] = 'female';
            }
        }

        [$gender, $rate, $pitch] = $profile;
        $voice = self::VOICES[$lang][$gender] ?? self::VOICES['hindi']['male'];

        return compact('voice', 'rate', 'pitch');
    }

    /**
     * Text → raw PCM bytes (signed 16-bit LE, mono, 24kHz).
     *
     * @throws \RuntimeException
     */
    public function fetchPcm(string $text, string $language = 'hindi', ?string $persona = null, string $style = 'story', ?string $voiceHint = null): string
    {
        $text = trim($text);
        if ($text === '') {
            throw new \RuntimeException('Edge TTS: text khaali hai.');
        }

        $script = base_path('bin/edge-tts.mjs');
        if (! is_file($script)) {
            throw new \RuntimeException('Edge TTS script missing (bin/edge-tts.mjs).');
        }

        $profile = $this->resolveProfile($language, $persona, $style, $voiceHint);
        $disk    = Storage::disk('public');
        $disk->makeDirectory('tts/tmp');

        $base   = 'tts/tmp/' . Str::uuid();
        $txtAbs = $disk->path($base . '.txt');
        $mp3Abs = $disk->path($base . '.mp3');
        $pcmAbs = $disk->path($base . '.pcm');

        try {
            file_put_contents($txtAbs, $text);

            $node = $this->resolveNodeBinary();
            $res  = Process::timeout(90)->env($this->nodeEnv())->run([
                $node,
                $script,
                '--voice', $profile['voice'],
                '--rate', $profile['rate'],
                '--pitch', $profile['pitch'],
                '--text-file', $txtAbs,
                '--out', $mp3Abs,
            ]);

            if (! $res->successful() || ! is_file($mp3Abs) || filesize($mp3Abs) < 200) {
                $err = trim($res->errorOutput() ?: $res->output());
                throw new \RuntimeException('Edge TTS fail: ' . mb_substr($err !== '' ? $err : 'audio nahi bana', -300));
            }

            return app(FreeTtsService::class)->mp3sToPcm([$mp3Abs], $pcmAbs);
        } finally {
            @unlink($txtAbs);
            @unlink($mp3Abs);
            @unlink($pcmAbs);
            @unlink(preg_replace('/\.pcm$/', '.txt', $pcmAbs));
        }
    }
}
