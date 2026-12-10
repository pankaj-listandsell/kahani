<?php

namespace App\Jobs;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Models\Setting;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\ReelMusic;
use App\Support\VectorVideo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🎨 Vector Video ka render — background (queue) me, kyunki Remotion ko 24 sec ki video me ~5 min lagte hain.
 *
 *  1. awaaz  → intro + shlok + outro ek hi TTS call (Gemini, quota khatam to free) + har hisse ka shuru
 *  2. props  → video-studio/public/jobs/{id}/ me awaaz, storage/app/vector-video/{id}/props.json
 *  3. render → `remotion render BhaktiReel` (progress status.json me)
 *  4. save   → Reels spec MP4 + cover → cards/vp-vv-….mp4 ({@see \App\Support\PrebuiltReel}) → collection me card
 *
 * Status: storage/app/vector-video/{id}/status.json — page har kuch second me poochta hai.
 */
class RenderVectorVideoJob implements ShouldQueue
{
    use Queueable, BuildsVoiceReels;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public string $jobId)
    {
    }

    public function handle(GeminiTtsService $tts): void
    {
        $id = $this->jobId;
        $local = Storage::disk('local');
        $public = Storage::disk('public');
        $status = VectorVideo::status($id) ?? [];
        $userId = (int) ($status['user_id'] ?? 0);
        $script = json_decode((string) $local->get(VectorVideo::jobDir($id) . '/script.json'), true);

        $studioRel = 'jobs/' . $id;
        $studioDir = VectorVideo::studioPath('public/' . $studioRel);
        $rendered = VectorVideo::studioPath('out/jobs/' . $id . '.mp4');
        $base = 'cards/vp-vv-' . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            if (! $script || ! $userId) {
                throw new \RuntimeException('Job ki script nahi mili.');
            }
            $lang = $script['language'];

            // ---------- 1. Awaaz ----------
            VectorVideo::setStatus($id, ['stage' => 'voice', 'progress' => 3, 'message' => '🎙 Awaaz ban rahi hai…']);
            $segments = array_map(fn ($s) => trim(preg_replace('/\s+/u', ' ', (string) $s)), [$script['say_intro'], $script['say_verse'], $script['say_outro']]);
            $wav = \App\Support\GeminiClient::withUser(
                $userId,
                fn () => $tts->speak(implode("\n\n", $segments), Setting::getFor($userId, 'tts_voice') ?: null, 'bhakti', $lang),
            );
            $wavAbs = $public->path($wav['path']);
            $seconds = (float) $wav['seconds'];
            $starts = $this->segmentStarts($wavAbs, $segments, $seconds);

            File::ensureDirectoryExists($studioDir);
            File::copy($wavAbs, $studioDir . DIRECTORY_SEPARATOR . 'voice.wav');
            $music = ReelMusic::path($userId, 'ig_reel_music'); // abhi OFF = null (koi background music nahi)
            if ($music) {
                File::copy($music, $studioDir . DIRECTORY_SEPARATOR . 'music.mp3');
            }

            // ---------- 2. Props ----------
            $props = [
                'language'   => $lang,
                'deity'      => $script['deity'],
                'title'      => $script['title'],
                'subtitle'   => $script['subtitle'],
                'verseLabel' => $script['verse_label'],
                'lines'      => array_values($script['lines']),
                'outroTop'   => $script['outro_top'],
                'outroMain'  => $script['outro_main'],
                'closing'    => $script['closing'],
                'voice'      => ['src' => $studioRel . '/voice.wav', 'seconds' => round($seconds, 3), 'starts' => $starts],
                'music'      => $music ? $studioRel . '/music.mp3' : null,
            ];
            $propsRel = VectorVideo::jobDir($id) . '/props.json';
            $local->put($propsRel, json_encode($props, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            // ---------- 3. Render ----------
            VectorVideo::setStatus($id, ['stage' => 'render', 'progress' => 8, 'message' => '🎨 Animation render ho rahi hai…',
                'engine' => $tts->engineOf($wav['path'])]);
            File::ensureDirectoryExists(dirname($rendered));
            $this->render($local->path($propsRel), $rendered);

            // ---------- 4. Save ----------
            VectorVideo::setStatus($id, ['stage' => 'save', 'progress' => 94, 'message' => '💾 Video save ho rahi hai…']);
            $duration = $this->normalize($rendered, $public->path($mp4));
            $this->cover($public->path($mp4), $public->path($jpg), max(1.0, $duration - 2.5));
            app(\App\Services\ImageService::class)->saveAiReelCover(
                $jpg,
                (string) $script['title'],
                implode(' ', (array) ($script['lines'] ?? [])),
                $userId,
                $public->exists($jpg) ? $public->get($jpg) : null,
                'vector_video',
                1080,
                1920,
            );

            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => VectorVideo::TYPE, 'language' => $lang],
                ['title' => VectorVideo::title($lang), 'category' => 'Vector Video', 'status' => 'published', 'tts_mode' => 'voice']
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => VectorVideo::title($lang)]);

            $guj = $lang === 'gujarati';
            $line = trim((string) ($script['caption'] ?? '')) ?: $script['title'];
            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => trim($script['title'] . ' · ' . VectorVideo::bare($script['subtitle'])) . "\n" . implode("\n", $script['lines']),
                'ig_caption' => mb_substr($line, 0, 150) . "\n\n"
                    . '🙏 ' . implode(' ', $script['lines']) . "\n\n"
                    . ($guj ? '📌 વીડિયો સેવ કરો અને પરિવારને Share કરો 🙏' : '📌 वीडियो सेव करें और परिवार को Share करें 🙏')
                    . "\n\n" . (VectorVideo::deity($script['deity'])['hashtags'] ?? '#bhakti #reels'),
            ]);

            VectorVideo::setStatus($id, [
                'stage' => 'done', 'progress' => 100, 'message' => '✅ Video taiyaar',
                'card' => $card->id, 'story' => $story->id, 'url' => asset('storage/' . $mp4), 'seconds' => round($duration, 1),
            ]);
        } catch (\Throwable $e) {
            $public->delete([$mp4, $jpg]);
            VectorVideo::setStatus($id, ['stage' => 'failed', 'message' => '⚠ ' . mb_substr($e->getMessage(), 0, 500)]);
        } finally {
            File::deleteDirectory($studioDir);
            File::delete($rendered);
        }
    }

    /** Timeout / worker crash — status "failed" ho jaaye, page atka na rahe */
    public function failed(?\Throwable $e): void
    {
        $s = VectorVideo::status($this->jobId);
        if ($s && ! in_array($s['stage'] ?? '', ['done', 'failed'], true)) {
            VectorVideo::setStatus($this->jobId, ['stage' => 'failed', 'message' => '⚠ ' . mb_substr($e?->getMessage() ?: 'Render ruk gaya', 0, 300)]);
        }
    }

    /** `remotion render` — output se "x/y" frame padh kar progress (8% → 92%) */
    protected function render(string $propsAbs, string $outAbs): void
    {
        $cmd = [
            (string) config('services.video_studio.node', 'node'),
            VectorVideo::studioPath('node_modules/@remotion/cli/remotion-cli.js'),
            'render', 'src/index.ts', 'BhaktiReel', $outAbs,
            '--props=' . $propsAbs, '--codec=h264', '--crf=20',
        ];
        $last = 0.0;
        $log = '';
        $res = Process::path(VectorVideo::studioPath())->timeout(1700)->run($cmd, function (string $type, string $buf) use (&$last, &$log) {
            $log = mb_substr($log . $buf, -200000);
            if (preg_match_all('/(\d+)\s*\/\s*(\d+)/', $buf, $m, PREG_SET_ORDER) && microtime(true) - $last > 3) {
                [$_, $done, $total] = end($m);
                if ((int) $total > 30) {
                    $last = microtime(true);
                    VectorVideo::setStatus($this->jobId, ['progress' => (int) min(92, 8 + 84 * (int) $done / (int) $total)]);
                }
            }
        });

        if (! $res->successful() || ! is_file($outAbs) || filesize($outAbs) < 10000) {
            // Poora log job folder me (storage/app/vector-video/{id}/render.log) — status me sirf asli wajah
            $full = trim($res->output() . "\n" . $res->errorOutput()) ?: $log;
            Storage::disk('local')->put(VectorVideo::jobDir($this->jobId) . '/render.log', $full);
            throw new \RuntimeException('Remotion render fail: ' . self::renderReason($full));
        }
    }

    /**
     * Remotion ke lambe output me se asli wajah: stack trace ("at …") hata kar error wali lines.
     * Jaani-pehchaani dikkaton par seedha upay bhi.
     */
    public static function renderReason(string $out): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $out)), fn ($l) => $l !== '' && ! str_starts_with($l, 'at ')));
        $hits = array_values(array_filter($lines, fn ($l) => preg_match('/error|cannot|could not|not found|enoent|eacces|failed|missing|denied|killed|signal|lib\w+\.so/i', $l)));
        $msg = mb_substr(implode(' | ', array_slice($hits ?: array_slice($lines, -3), 0, 3)), 0, 380);

        $hint = match (true) {
            (bool) preg_match('/compositor|@remotion\/compositor-|esbuild|another platform|Module build failed/i', $out) => ' 👉 node_modules dusre OS (Windows) se copy hua lagta hai — server par video-studio me `rm -rf node_modules && npm ci` chalayein.',
            (bool) preg_match('/lib\w+\.so|shared librar/i', $out) => ' 👉 Server par Chrome ki system libraries nahi hain (libnss3 jaisi) — hosting par install karwani hongi.',
            (bool) preg_match('/browser|chrome|headless/i', $out) => ' 👉 Server par `npx remotion browser ensure` chalayein (video-studio folder me).',
            (bool) preg_match('/killed|SIGKILL|out of memory|ENOMEM/i', $out) => ' 👉 Server ne memory/CPU limit par render rok diya.',
            (bool) preg_match('/EACCES|permission denied/i', $out) => ' 👉 File permission ki dikkat — video-studio folder web user ke liye likhne layak ho.',
            default => '',
        };

        return ($msg ?: 'koi wajah nahi mili — render.log dekhein') . $hint;
    }

    /** Instagram Reels spec (H.264 High, closed GOP, AAC 44.1k stereo, faststart). Lambai (sec) lautata hai. */
    protected function normalize(string $in, string $out): float
    {
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        Storage::disk('public')->makeDirectory('cards');
        $res = Process::timeout(900)->run([
            $ffmpeg, '-y', '-i', $in,
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-threads', '2',
            '-profile:v', 'high', '-level', '4.1',
            '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '30',
            '-g', '60', '-keyint_min', '60', '-sc_threshold', '0', '-flags', '+cgop',
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
            '-movflags', '+faststart',
            $out,
        ]);
        if (! $res->successful() || ! is_file($out) || filesize($out) < 10000) {
            throw new \RuntimeException('Video save me dikkat (ffmpeg): ' . mb_substr(trim($res->errorOutput()), -400));
        }
        preg_match('/Duration: (\d+):(\d+):([\d.]+)/', $res->errorOutput(), $m);

        return $m ? $m[1] * 3600 + $m[2] * 60 + (float) $m[3] : 20.0;
    }

    /** Outro ka ek frame → cover JPG */
    protected function cover(string $mp4, string $jpg, float $at): void
    {
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        Process::timeout(120)->run([$ffmpeg, '-y', '-ss', number_format($at, 2, '.', ''), '-i', $mp4, '-frames:v', '1', '-q:v', '3', $jpg]);
        if (! is_file($jpg)) {
            throw new \RuntimeException('Cover image nahi bani.');
        }
    }
}
