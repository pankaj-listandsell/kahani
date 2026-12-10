<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Google AI Studio (Gemini) TTS se text ko Hindi voice-over (WAV) me badalta hai.
 *
 * Gemini TTS raw PCM (signed 16-bit LE, mono, 24kHz) deta hai — usko WAV header
 * ke saath file me likhte hain taaki ffmpeg use kar sake. Result cache hota hai
 * (same text+voice = dobara API call nahi).
 *
 * Free API key: https://aistudio.google.com/apikey  → .env GEMINI_API_KEY
 */
class GeminiTtsService
{
    private const SAMPLE_RATE = 24000; // Gemini TTS output rate
    private const CHANNELS = 1;
    private const BITS = 16;

    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * Text → voice WAV. Storage-relative path + duration (seconds) return karta hai.
     *
     * @return array{path:string, seconds:float}
     * @throws \RuntimeException
     */
    /**
     * 🎙 Kirdaar-aawazein — video ki kahani ke hisaab se (AI chunta hai, editor me badal sakte ho).
     * key => [Gemini voice, andaaz (chhota — lamba instruction dene par TTS 400 deta hai), label]
     * Koi bhi engine: $tts->speak($text, null, 'katha', $lang, 'veer').
     */
    public const PERSONAS = [
        'kathavachak' => ['Charon', 'deep, warm and calm male storyteller', '🙏 Kathavachak (gehri purush aawaz)'],
        'pujari'      => ['Algenib', 'deep, resonant and devotional elderly male', '🔔 Pujari (gambhir, bhaktimay)'],
        'veer'        => ['Fenrir', 'powerful, energetic and heroic male', '🔥 Veer (josh — Hanuman, yuddh)'],
        'sutradhar'   => ['Iapetus', 'clear, confident and friendly male narrator', '🎙 Sutradhar (saaf, samjhane wali)'],
        'josh'        => ['Puck', 'cheerful, upbeat and lively male', '🎉 Josh (tyohaar, khushi)'],
        'mata'        => ['Sulafat', 'warm, loving and motherly female', '🌺 Mata (mamta bhari — Devi katha)'],
        'sakhi'       => ['Despina', 'sweet, smooth and melodious female', '🪈 Sakhi (madhur — Radha-Krishna)'],
        'dadi'        => ['Gacrux', 'mature and affectionate grandmother-like female', '👵 Dadi (kahani sunane wali)'],
        'bal'         => ['Leda', 'bright, youthful and innocent female', '🧒 Bal (bachchon ki kahani)'],
        'shant'       => ['Vindemiatrix', 'soft, gentle and peaceful female', '🕉 Shant (dhyan, mantra)'],
    ];

    public function speak(string $text, ?string $voice = null, string $style = 'story', string $language = 'hindi', ?string $persona = null): array
    {
        $persona = $persona && isset(self::PERSONAS[$persona]) ? $persona : null;
        if ($persona) {
            $voice = self::PERSONAS[$persona][0];   // kirdaar-aawaz global Settings voice se upar
        }
        // Emoji/symbols hata do — warna TTS "red heart", "face with tears" bol deta
        $text = $this->stripForSpeech($text);
        if ($text === '') {
            throw new \RuntimeException('Voice ke liye text khaali hai.');
        }
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Gemini API key set nahi (.env GEMINI_API_KEY).');
        }

        $voice = $voice ?: (string) config('services.gemini.tts_voice', 'Kore');
        $disk  = Storage::disk('public');

        // Style + language bhi cache key me — alag narration = alag audio
        $wavPath = 'tts/' . sha1($voice . '|' . $style . '|' . $language . '|' . ($persona ?? '') . '|' . $text) . '.wav';
        if ($disk->exists($wavPath)) {
            return ['path' => $wavPath, 'seconds' => $this->durationOf($disk->path($wavPath))];
        }

        try {
            $pcm = $this->fetchPcm($text, $voice, $persona ? $this->personaInstruction($persona, $language) : $this->instructionFor($style, $language));
        } catch (\Throwable $e) {
            // Gemini fail (10/din quota / 429) → free Google TTS par gir jao (unlimited)
            if (! config('services.tts.free_fallback', true)) {
                throw $e;
            }
            Log::warning('Gemini TTS fail, free TTS fallback', ['error' => $e->getMessage()]);
            $pcm = app(FreeTtsService::class)->fetchPcm($text, $language);
            $free = true;
        }

        $disk->makeDirectory('tts');
        $disk->put($wavPath, $this->wrapWav($pcm));
        // Free (fallback) awaaz ka nishaan — {@see engineOf()}
        if (! empty($free)) {
            $disk->put($wavPath . '.free', '1');
        } else {
            $disk->delete($wavPath . '.free');
        }

        return ['path' => $wavPath, 'seconds' => $this->pcmSeconds(strlen($pcm))];
    }

    /**
     * Ye WAV kis awaaz se bani — 'gemini' ya 'free' (Google Translate wali fallback awaaz).
     * Jis video me do alag TTS call lagte hain (Quiz: sawaal + jawab) wahan dono ek hi awaaz ke hon, isliye.
     */
    public function engineOf(string $wavPath): string
    {
        return Storage::disk('public')->exists($wavPath . '.free') ? 'free' : 'gemini';
    }

    /**
     * Gemini API se raw PCM audio bytes laao.
     */
    protected function fetchPcm(string $text, string $voice, string $instruction): string
    {
        $model = (string) config('services.gemini.tts_model', 'gemini-2.5-flash-preview-tts');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::timeout(120)
            ->retry(2, 2000, throw: false)
            ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->post($url, [
                'contents' => [[
                    'parts' => [[
                        // Style instruction + text
                        'text' => $instruction . "\n\n" . $text,
                    ]],
                ]],
                'generationConfig' => [
                    'responseModalities' => ['AUDIO'],
                    'speechConfig' => [
                        'voiceConfig' => [
                            'prebuiltVoiceConfig' => ['voiceName' => $voice],
                        ],
                    ],
                ],
            ]);

        if (! $response->successful()) {
            Log::error('Gemini TTS failed', ['status' => $response->status(), 'body' => $response->json() ?: $response->body()]);
            throw new \RuntimeException($response->json('error.message') ?? ('Gemini TTS error (HTTP ' . $response->status() . ').'));
        }

        $b64 = $response->json('candidates.0.content.parts.0.inlineData.data');
        if (! $b64) {
            Log::error('Gemini TTS: no audio in response', ['body' => $response->json()]);
            throw new \RuntimeException('Gemini se audio nahi mila.');
        }

        $pcm = base64_decode($b64, true);
        if ($pcm === false || $pcm === '') {
            throw new \RuntimeException('Gemini audio decode nahi hua.');
        }

        return $pcm;
    }

    /**
     * Content type ke hisaab se narration ka andaaz (style instruction).
     * Shayari/quote = dheere, gehre ehsaas ke saath; joke = comic timing;
     * warna normal kahani-sunane wala andaaz.
     */
    /** Kirdaar-aawaz ka chhota, saaf "sirf padho" instruction (rashifal / katha jaisa dhaancha — TTS 400 se bachne ke liye). */
    protected function personaInstruction(string $persona, string $language): string
    {
        $lang = match ($language) { 'gujarati' => 'Gujarati', 'english' => 'Indian English', default => 'Hindi' };
        $tone = self::PERSONAS[$persona][1];

        return "Read the following {$lang} story aloud exactly as written, in a {$tone} voice "
            . 'at a natural, steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:';
    }

    protected function instructionFor(string $style, string $language = 'hindi'): string
    {
        $lang = match ($language) {
            'gujarati' => 'Gujarati',
            'english'  => 'Indian English',
            'hinglish' => 'Hindi (jo Roman/English letters me likhi hai — use Hindi pronunciation me hi padho)',
            default    => 'Hindi',
        };

        return match ($style) {
            'shayari' => "Neeche di gayi {$lang} shayari ko bahut dheere, gehre ehsaas aur thehraav ke saath, "
                . 'har line ke baad halka pause lete hue, dil se — jaise ek mushayare me sunate hain — padho:',
            'quote'   => "Is {$lang} suvichar ko shaant, prerak aur gambhir andaaz me, thehraav ke saath, "
                . 'har shabd par zor dete hue padho:',
            'joke'    => "Is {$lang} joke ko halke-phulke, mazedaar andaaz me, achhi comic timing ke saath padho — "
                . 'punchline se thoda pehle chhota pause do:',
            'yoga'    => "Ye {$lang} yoga instructions bachchon ko samjha rahe ho — bahut shaant, dheeme, "
                . 'pyaar bhare andaaz me padho. Har step ke baad chhota pause do taaki bachcha follow kar sake:',
            'quiz'    => "Tum ek quiz-master ho. Is {$lang} sawaal ko saaf, spasht aur thoda dramatic andaaz me padho — "
                . 'har option ke baad chhota pause do taaki sunne wala soch sake:',
            'ukhana'  => "Ye {$lang} paheli bachchon ko suna rahe ho — chulbule, khilandare andaaz me, "
                . 'har line ke baad chhota pause dete hue padho, aur aakhir me utsukta banaye rakho:',
            // Saaf "sirf padho" wala instruction — lamba/hukm jaisa instruction dene par Gemini TTS
            // "Model tried to generate text" (400) deta hai aur robot-awaaz wale fallback par girta hai
            'rashifal' => "Read the following {$lang} horoscope text aloud exactly as written, in a warm, clear and confident voice "
                . 'at a steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:',
            // Quiz video ka host: hook + sawaal (aur chaho to option / jawab) — josh bhara par saaf
            'quizhost' => "Read the following {$lang} quiz script aloud exactly as written, in an energetic, clear quiz-host voice "
                . 'at a steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:',
            // Constable "Jaankari" video: ank aur niyam saaf, aaraam se
            'guide' => "Read the following {$lang} information script aloud exactly as written, in a clear, friendly teacher voice "
                . 'at a calm, steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:',
            // Constable "Motivation" video: josh aur bharosa — coach jaisa
            'motivation' => "Read the following {$lang} motivational script aloud exactly as written, in a strong, warm and inspiring coach voice "
                . 'at a steady pace, with a clear pause after each sentence. Do not add, skip or change any words. Text:',
            // Vector Video (bhakti reel): jaikara, shlok aur prarthana — shraddha bhari, thehri hui awaaz
            'bhakti' => "Read the following {$lang} devotional script aloud exactly as written, in a warm, reverent and uplifting voice "
                . 'at a calm, steady pace. Recite the verse slowly and melodiously, with a clear pause after each line. Do not add, skip or change any words. Text:',
            'katha' => "Read the following {$lang} explainer aloud exactly as written, in a warm, calm storyteller voice "
                . 'at a steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:',
            // Salah video: reader ka sawaal + samadhan — samajhdaar, apnapan bhari counsellor jaisi awaaz
            'salah' => "Read the following {$lang} advice script aloud exactly as written, in a caring, warm and clear counsellor voice "
                . 'at a calm, steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:',
            // Adult Kahani video: dheemi, bhavuk kahani-sunane wali awaaz
            'romance' => "Read the following {$lang} short story aloud exactly as written, in a soft, emotional storyteller voice "
                . 'at a natural, steady pace, with a short pause after each sentence. Do not add, skip or change any words. Text:',
            default   => "Is {$lang} kahani ko ek natural, expressive kahani-sunane wale andaaz me padho:",
        };
    }

    /**
     * Voice-over se pehle text saaf karo — emoji/pictographs/symbols hata do taaki
     * TTS unhe naam se ("red heart", "face with tears") na bole. Devanagari text +
     * normal punctuation aur newlines (natural pause) intact rehte hain.
     */
    protected function stripForSpeech(string $text): string
    {
        $clean = preg_replace(
            '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2300}-\x{23FF}'
            . '\x{2190}-\x{21FF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{1F1E6}-\x{1F1FF}]/u',
            '',
            $text
        ) ?? $text;

        // Spaces tidy (newlines rakho — natural pause ke liye)
        $clean = preg_replace('/[ \t]+/', ' ', $clean);
        $clean = preg_replace('/ *\n */', "\n", $clean);
        $clean = trim($clean);

        // Agar sab kuch emoji hi tha (khaali ho gaya) to original hi rakho
        return $clean !== '' ? $clean : trim($text);
    }

    /** Saara cached TTS audio delete karo (voice badalne par). */
    public function clearCache(): void
    {
        $disk = Storage::disk('public');
        foreach ($disk->files('tts') as $file) {
            $disk->delete($file);
        }
    }

    protected function pcmSeconds(int $byteLen): float
    {
        return $byteLen / (self::SAMPLE_RATE * self::CHANNELS * (self::BITS / 8));
    }

    protected function durationOf(string $absWavPath): float
    {
        $bytes = max(0, filesize($absWavPath) - 44); // WAV header hataao
        return $this->pcmSeconds($bytes);
    }

    /**
     * Raw PCM ko ek valid WAV file (44-byte header) me lapet do.
     */
    protected function wrapWav(string $pcm): string
    {
        $dataLen   = strlen($pcm);
        $byteRate  = self::SAMPLE_RATE * self::CHANNELS * (self::BITS / 8);
        $blockAlign = self::CHANNELS * (self::BITS / 8);

        $header = 'RIFF'
            . pack('V', 36 + $dataLen)          // ChunkSize
            . 'WAVE'
            . 'fmt '
            . pack('V', 16)                     // Subchunk1Size (PCM)
            . pack('v', 1)                      // AudioFormat = PCM
            . pack('v', self::CHANNELS)
            . pack('V', self::SAMPLE_RATE)
            . pack('V', $byteRate)
            . pack('v', $blockAlign)
            . pack('v', self::BITS)
            . 'data'
            . pack('V', $dataLen);

        return $header . $pcm;
    }
}
