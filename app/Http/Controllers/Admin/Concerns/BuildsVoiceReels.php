<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Setting;
use App\Services\GeminiTtsService;
use App\Services\ReelMusic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Browser me bani animation video + AI awaaz wale studios (Varshphal, Animated Katha, Quiz) ka saajha kaam:
 * narration WAV + har segment ka shuru, aur browser video + awaaz (+ music) → Reels spec MP4.
 */
trait BuildsVoiceReels
{
    /**
     * Poori narration → ek WAV (Gemini TTS, fail ho to free TTS). Har segment (intro, scenes, outro)
     * kab shuru hota hai: akshar-gintee se andaaza, phir sabse paas wale pause par chipka do.
     */
    protected function narrate(Request $request, GeminiTtsService $tts, string $style)
    {
        $data = $request->validate([
            'language'   => ['required', 'in:hindi,english,gujarati,hinglish'],
            'segments'   => ['required', 'array', 'min:1', 'max:20'],
            'segments.*' => ['required', 'string', 'max:600'],
            'persona'    => ['nullable', 'string', 'in:' . implode(',', array_keys(GeminiTtsService::PERSONAS))],   // 🎙 kirdaar-aawaz
        ]);
        @set_time_limit(300);

        try {
            $segments = array_map(fn ($s) => trim(preg_replace('/\s+/u', ' ', $s)), $data['segments']);
            $voice = Setting::get('tts_voice') ?: null;
            $wav = $tts->speak(implode("\n\n", $segments), $voice, $style, $data['language'], $data['persona'] ?? null);

            $abs = Storage::disk('public')->path($wav['path']);
            $starts = $this->segmentStarts($abs, $segments, (float) $wav['seconds']);

            return response()->json([
                'ok'       => true,
                'audio'    => $wav['path'],
                'url'      => asset('storage/' . $wav['path']),
                'seconds'  => round((float) $wav['seconds'], 3),
                'starts'   => $starts,
                'envelope' => $this->speechEnvelope($abs),
                'engine'   => $tts->engineOf($wav['path']), // 'gemini' | 'edge' | 'free'
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Extract 20fps RMS mouth openness [0..100] from a 16-bit mono PCM WAV for lip-sync. */
    protected function speechEnvelope(string $wavAbs, int $fps = 20): array
    {
        if (! is_file($wavAbs) || filesize($wavAbs) <= 44) {
            return [];
        }
        $fh = @fopen($wavAbs, 'rb');
        if (! $fh) {
            return [];
        }
        try {
            $hdr = fread($fh, 44);
            if (strlen($hdr) < 44 || substr($hdr, 0, 4) !== 'RIFF') {
                return [];
            }
            $sampleRate = max(8000, (int) (unpack('V', substr($hdr, 24, 4))[1] ?? 24000));
            $perFrame = max(200, intdiv($sampleRate, $fps));
            $env = [];
            while (! feof($fh) && count($env) < 4000) {
                $chunk = fread($fh, $perFrame * 2);
                $len = strlen($chunk);
                if ($len < 4) {
                    break;
                }
                $samples = unpack('s*', $chunk);
                $sumSq = 0.0;
                foreach ($samples as $s) {
                    $v = $s / 32768.0;
                    $sumSq += $v * $v;
                }
                $rms = sqrt($sumSq / max(1, count($samples)));
                $env[] = (int) round(min(100, max(0, ($rms - 0.012) / 0.14 * 100)));
            }

            return $env;
        } finally {
            fclose($fh);
        }
    }

    /**
     * Har segment ka start (seconds). Andaaza akshar-gintee se; phir har seema ko
     * ±2.5 sec ke andar sabse paas wale pause (≥0.25s chup) ke beech par le jao.
     */
    protected function segmentStarts(string $wavAbs, array $segments, float $total): array
    {
        $weights = array_map(fn ($s) => max(1, mb_strlen($s)) + 8, $segments);
        $sum = array_sum($weights);
        $n = count($segments);

        // Andaaza: akshar-gintee ke hisaab se (poori awaaz ka anupaat)
        $guess = [];
        $acc = 0;
        for ($i = 1; $i < $n; $i++) {
            $acc += $weights[$i - 1];
            $guess[$i] = $total * $acc / $sum;
        }

        // Har seema ke vikalp: koi pause (seema = pause ka ant) ya "pause nahi mila" (andaaza hi).
        // Lagat = andaaze se doori² − pause ki lambai (vakya ke ant ka pause comma se lamba hota hai).
        $cands = array_map(fn ($s) => ['t' => $s[1] - 0.08, 'mid' => ($s[0] + $s[1]) / 2, 'len' => $s[1] - $s[0]], $this->silences($wavAbs));
        $options = [];
        for ($i = 1; $i < $n; $i++) {
            $opts = [['t' => $guess[$i], 'cost' => 0.9]];
            foreach ($cands as $c) {
                $d = abs($c['mid'] - $guess[$i]);
                if ($d <= 3.0) {
                    // Comma ka pause ~0.15-0.25s, segment ke beech ~0.3s+ — lambe pause ko kaafi zyada wazan
                    $opts[] = ['t' => $c['t'], 'cost' => ($d / 2.5) ** 2 - 10 * max(0, min(0.5, $c['len']) - 0.1)];
                }
            }
            $options[$i] = $opts;
        }

        // DP: saari seemaayein ek saath — kram me badhti hui, beech me kam se kam 1 sec
        $best = [0 => [['t' => 0.0, 'cost' => 0.0, 'from' => null]]];
        for ($i = 1; $i < $n; $i++) {
            $best[$i] = [];
            foreach ($options[$i] as $o) {
                $pick = null;
                foreach ($best[$i - 1] as $k => $p) {
                    if ($o['t'] >= $p['t'] + 1.0 && ($pick === null || $p['cost'] < $best[$i - 1][$pick]['cost'])) {
                        $pick = $k;
                    }
                }
                if ($pick !== null) {
                    $best[$i][] = ['t' => $o['t'], 'cost' => $best[$i - 1][$pick]['cost'] + $o['cost'], 'from' => $pick];
                }
            }
            if (! $best[$i]) { // kuch fit nahi hua — seedha andaaza
                return array_merge([0.0], array_map(fn ($g) => round($g, 3), array_values($guess)));
            }
        }

        $k = collect($best[$n - 1])->sortBy('cost')->keys()->first();
        $starts = [];
        for ($i = $n - 1; $i >= 1; $i--) {
            $starts[$i] = round(min($total - 0.5, $best[$i][$k]['t']), 3);
            $k = $best[$i][$k]['from'];
        }
        ksort($starts);

        return array_merge([0.0], array_values($starts));
    }

    /** ffmpeg silencedetect → [[start, end], ...] */
    protected function silences(string $wavAbs): array
    {
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        try {
            $res = Process::timeout(120)->run([$ffmpeg, '-hide_banner', '-i', $wavAbs, '-af', 'silencedetect=noise=-35dB:d=0.12', '-f', 'null', '-']);
        } catch (\Throwable) {
            return []; // pause na mile to bhi chalega — segmentStarts akshar-gintee ka andaaza le lega
        }
        $log = $res->errorOutput() . $res->output();

        preg_match_all('/silence_start: ([\d.]+)/', $log, $s);
        preg_match_all('/silence_end: ([\d.]+)/', $log, $e);

        $out = [];
        foreach ($s[1] as $i => $start) {
            if (isset($e[1][$i])) {
                $out[] = [(float) $start, (float) $e[1][$i]];
            }
        }

        return $out;
    }

    /** Video (browser) + voice (+ music agar set ho) → Instagram Reels spec MP4. */
    protected function muxReel(string $videoAbs, string $wavAbs, string $outAbs, float $lead = 0.0): void
    {
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        $music = ReelMusic::path(auth()->id(), 'ig_reel_music');
        $ready = $this->reelReadySeconds($videoAbs);   // null = re-encode zaroori

        $cmd = [$ffmpeg, '-y', '-i', $videoAbs, '-i', $wavAbs];
        $filter = ($ready ? '' : '[0:v]scale=720:1280:flags=lanczos,fps=30,format=yuv420p[v];')
            . '[1:a]aresample=44100,aformat=sample_rates=44100:channel_layouts=stereo'
            . ($lead > 0 ? ',adelay=' . ($ms = (int) round($lead * 1000)) . '|' . $ms : '') // cover ke dauraan chup
            . ',apad[sp]';
        if ($music) {
            $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $music]);
            $filter .= ';[2:a]aresample=44100,aformat=sample_rates=44100:channel_layouts=stereo,volume=0.08[mus];'
                . '[sp][mus]amix=inputs=2:duration=first:normalize=0[a]';
        } else {
            $filter .= ';[sp]anull[a]';
        }

        $cmd = array_merge($cmd, [
            '-filter_complex', $filter,
            '-map', $ready ? '0:v:0' : '[v]', '-map', '[a]',
            // Copy me -shortest bharose ka nahi (awaaz lambi reh jaati hai) — video ki lambai par kaato
            ...($ready ? ['-t', number_format($ready, 3, '.', '')] : ['-shortest']),
            ...$this->reelVideoCodec((bool) $ready),
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
            '-movflags', '+faststart',
            $outAbs,
        ]);

        Storage::disk('public')->makeDirectory('cards');
        $res = $this->runFfmpeg($cmd);
        if (! $res->successful() || ! is_file($outAbs) || filesize($outAbs) < 10000) {
            // ffmpeg ki asli wajah aakhri lines me hoti hai (shuru me sirf version/config)
            throw new \RuntimeException('Video jodne me dikkat (ffmpeg): ' . mb_substr(trim($res->errorOutput()), -400));
        }
    }

    /**
     * Bhaari ffmpeg encode — ek waqt me sirf ek (saare studios milakar). Kai rashi/video ek saath
     * banane par kai ffmpeg chalte the, memory khatam hoti thi aur OS unhe maar deta tha
     * ("The process has been signaled with signal 9"). Ab baaki line me intezaar karte hain,
     * aur agar phir bhi koi maara jaaye to thodi der baad ek baar dobara.
     */
    protected function runFfmpeg(array $cmd, int $timeout = 900): \Illuminate\Contracts\Process\ProcessResult
    {
        $run = function () use ($cmd, $timeout) {
            for ($try = 1; ; $try++) {
                try {
                    return Process::timeout($timeout)->run($cmd);
                } catch (\Symfony\Component\Process\Exception\ProcessSignaledException $e) {
                    if ($try >= 2) {
                        throw new \RuntimeException('Server ki memory kam pad gayi — video encode beech me ruk gaya (signal ' . $e->getSignal() . '). Thodi der baad "Video banao" dobara dabao.', 0, $e);
                    }
                    sleep(5);
                }
            }
        };

        try {
            return \Illuminate\Support\Facades\Cache::lock('ffmpeg-reel-encode', $timeout + 60)->block(600, $run);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            throw new \RuntimeException('Doosri video abhi encode ho rahi hai — 1-2 minute baad dobara try karo.');
        }
    }

    /**
     * Browser video (bina awaaz) + awaaz ki TIMELINE → Instagram Reels spec MP4.
     * Quiz jaisi video ke liye: awaaz ke tukde, ding aur chhote sound apne-apne samay par.
     *
     * Music: jahan awaaz (voice) hai wahan apne aap dab jaata hai, baaki samay saaf sunai deta hai —
     * taaki awaaz khatam hone ke baad video chup na lage.
     *
     * @param  float  $duration  poori video kitne second ki
     * @param  array  $tracks    [['path' => abs file, 'at' => sec, 'gain' => 1.0, 'voice' => bool, 'from' => sec, 'to' => sec], …]
     *                           — awaaz / sound files; from / to = file ka sirf wahi hissa (ek awaaz ke do tukde alag samay par)
     * @param  array  $synth     [['kind' => 'pop'|'whoosh', 'at' => sec, 'freq' => 660], …] — ffmpeg se bane chhote sound
     * @param  string|null  $music  background music (loop) ya null
     */
    protected function muxTimeline(string $videoAbs, string $outAbs, float $duration, array $tracks, array $synth = [], ?string $music = null, float $musicGain = 0.32): void
    {
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        // Browser ki video pehle se Reels spec me ho to dobara encode nahi — sirf awaaz judti hai (second bhar me)
        $copyVideo = $this->reelReadySeconds($videoAbs) !== null;
        $num = fn (float $n) => number_format($n, 3, '.', '');
        $fmt = 'aresample=44100,aformat=sample_rates=44100:channel_layouts=stereo';
        $dur = $num(max(1.0, $duration));
        // Poori lambai ki chuppi — har bus video jitni lambi rahe (koi sound na ho tab bhi)
        $silence = "anullsrc=channel_layout=stereo:sample_rate=44100,atrim=duration={$dur}";

        $cmd = [$ffmpeg, '-y', '-i', $videoAbs];
        $filters = ["{$silence}[base]"];
        if (! $copyVideo) {
            array_unshift($filters, '[0:v]scale=720:1280:flags=lanczos,fps=30,format=yuv420p[v]');
        }
        $voice = [];            // awaaz ki bus (music isi se dabta hai)
        $mix = ['[base]'];      // baaki sab
        $idx = 1;

        foreach (array_values($tracks) as $n => $tr) {
            $cmd[] = '-i';
            $cmd[] = $tr['path'];
            $ms = max(0, (int) round(((float) $tr['at']) * 1000));
            // File ka ek hissa: kaat kar, kinaron par bahut chhota fade (kat ki "tik" na aaye)
            $cut = '';
            if (isset($tr['from']) || isset($tr['to'])) {
                $from = max(0.0, (float) ($tr['from'] ?? 0));
                $cut = 'atrim=start=' . $num($from) . (isset($tr['to']) ? ':end=' . $num((float) $tr['to']) : '') . ',asetpts=PTS-STARTPTS,afade=t=in:st=0:d=0.02,';
                if (isset($tr['to']) && (float) $tr['to'] - $from > 0.2) {
                    $cut .= 'afade=t=out:st=' . $num((float) $tr['to'] - $from - 0.05) . ':d=0.05,';
                }
            }
            $filters[] = "[{$idx}:a]{$cut}{$fmt},volume=" . $num((float) ($tr['gain'] ?? 1.0)) . ",adelay={$ms}|{$ms}[t{$n}]";
            if (! empty($tr['voice'])) {
                $voice[] = "[t{$n}]";
            } else {
                $mix[] = "[t{$n}]";
            }
            $idx++;
        }

        foreach (array_values($synth) as $n => $s) {
            $ms = max(0, (int) round(((float) $s['at']) * 1000));
            // `sine` ka apna amplitude 1/8 hota hai — isliye volume 2.8 (≈ -9 dB ki chhoti "pop")
            $src = ($s['kind'] ?? 'pop') === 'whoosh'
                ? 'anoisesrc=d=0.5:c=white:a=0.6,bandpass=f=1600:width_type=o:w=2.2,afade=t=in:st=0:d=0.28,afade=t=out:st=0.28:d=0.22,volume=1.1'
                : 'sine=frequency=' . max(200, min(3000, (int) ($s['freq'] ?? 660))) . ':duration=0.11,afade=t=in:st=0:d=0.008,afade=t=out:st=0.02:d=0.09,volume=2.8';
            $filters[] = "{$src},{$fmt},adelay={$ms}|{$ms}[s{$n}]";
            $mix[] = "[s{$n}]";
        }

        if ($music) {
            $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $music]);
            $filters[] = "[{$idx}:a]{$fmt},volume=" . $num($musicGain) . ",atrim=duration={$dur}[mus0]";
            $idx++;
        }
        if ($voice && $music) {
            // Awaaz ki bus do jagah: mix me, aur music ko dabane ke liye (sidechain)
            $filters[] = "{$silence}[vbase]";
            $filters[] = '[vbase]' . implode('', $voice) . 'amix=inputs=' . (count($voice) + 1) . ':duration=longest:normalize=0,asplit=2[vox][voxsc]';
            $filters[] = '[mus0][voxsc]sidechaincompress=threshold=0.02:ratio=10:attack=15:release=450[mus]';
            $mix[] = '[vox]';
            $mix[] = '[mus]';
        } else {
            $mix = array_merge($mix, $voice, $music ? ['[mus0]'] : []);
        }

        $filters[] = implode('', $mix) . 'amix=inputs=' . count($mix) . ":duration=longest:normalize=0,atrim=duration={$dur},alimiter=limit=0.95[a]";

        $cmd = array_merge($cmd, [
            '-filter_complex', implode(';', $filters),
            '-map', $copyVideo ? '0:v:0' : '[v]', '-map', '[a]', '-t', $dur,
            ...$this->reelVideoCodec($copyVideo),
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
            '-movflags', '+faststart',
            $outAbs,
        ]);

        Storage::disk('public')->makeDirectory('cards');
        $res = $this->runFfmpeg($cmd);
        if (! $res->successful() || ! is_file($outAbs) || filesize($outAbs) < 10000) {
            throw new \RuntimeException('Video jodne me dikkat (ffmpeg): ' . mb_substr(trim($res->errorOutput()), -400));
        }
    }

    /** Instagram Reels spec: H.264 High, closed GOP, yuv420p (tv range) — ya browser ki taiyaar video seedha copy. */
    protected function reelVideoCodec(bool $copy): array
    {
        return $copy ? ['-c:v', 'copy'] : [
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-threads', '2',
            '-profile:v', 'high', '-level', '4.0',
            '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '30',
            '-g', '60', '-keyint_min', '60', '-sc_threshold', '0', '-flags', '+cgop',
        ];
    }

    /**
     * Video H.264, 720×1280, 30 fps, yuv420p (tv range) ho to uski lambai (sec) — tabhi bina re-encode
     * Instagram / Facebook / YouTube par jaa sakti hai; warna null.
     */
    protected function reelReadySeconds(string $videoAbs): ?float
    {
        try {
            // Bina output ke ffmpeg sirf jaankari chhapta hai (exit code 1 normal hai)
            $info = \Illuminate\Support\Facades\Process::timeout(30)
                ->run([config('services.ffmpeg.path', 'ffmpeg'), '-hide_banner', '-i', $videoAbs])->errorOutput();
        } catch (\Throwable) {
            return null;
        }

        $ok = preg_match('/Stream #0:\d+.*Video: (.+)/', $info, $m) === 1
            && preg_match('/^h264 \((High|Main|Constrained Baseline)\)/', $m[1]) === 1
            && preg_match('/yuv420p(?!\(pc)[(,]/', $m[1]) === 1
            // 720p (baaki studios) ya 1080p (Pandit HD) — dono Reels spec, dobara scale nahi
            && preg_match('/\b(720x1280|1080x1920)\b/', $m[1]) === 1
            && preg_match('/\b30 fps\b/', $m[1]) === 1
            && preg_match('/Duration: (\d+):(\d+):([\d.]+)/', $info, $d) === 1;

        return $ok ? $d[1] * 3600 + $d[2] * 60 + (float) $d[3] : null;
    }

    protected function decodeDataUrl(string $dataUrl): ?array
    {
        if (preg_match('/^data:image\/(png|webp|jpeg|jpg);base64,(.+)$/s', trim($dataUrl), $m)) {
            $binary = base64_decode(str_replace(' ', '+', $m[2]), true);
            if ($binary === false) {
                return null;
            }
            $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);

            return ['ext' => $ext, 'binary' => $binary];
        }

        return null;
    }
}
