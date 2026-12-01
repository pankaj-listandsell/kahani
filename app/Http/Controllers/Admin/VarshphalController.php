<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
use App\Services\ReelMusic;
use App\Services\VarshphalService;
use App\Services\ViralStudioAiService;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🔮 Varshphal Kundli Video — "Tula Rashi Varshphal 2027 | Bhagyashali rashiyon me Nambar 2 🏆".
 *
 * Flow (har rashi):
 *  1. generate → ganit wala plan (VarshphalService) + AI script (intro, har scene ka result/line, outro)
 *  2. voice    → poori narration ek TTS call me (Gemini ka din ka quota bachane ke liye);
 *                scene kahan badalta hai wo awaaz ke pause (silencedetect) se
 *  3. browser kundli animation ko frame-by-frame MP4 me encode karta hai (WebCodecs)
 *  4. save     → ffmpeg: browser video + voice (+ halka music) → cards/vp-….mp4 (PrebuiltReel)
 * Auto-post IG / FB / YouTube par yahi MP4 jaata hai (collection = random order).
 */
class VarshphalController extends Controller
{
    private const TYPE = 'varshphal';

    public function index()
    {
        $query = Story::withCount('parts')->where('type', self::TYPE)->latest();

        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        $ranking = VarshphalService::ranking();
        asort($ranking);

        return view('admin.varshphal.index', [
            'collections' => $query->get(),
            'ranking'     => $ranking, // rashi index => rank, rank ke kram me
            'year'        => VarshphalService::YEAR,
        ]);
    }

    public function show(Story $story)
    {
        abort_unless($story->type === self::TYPE, 404);
        $this->authorize('view', $story);

        $story->load(['parts.cards']);
        $cards = $story->parts->flatMap->cards->sortBy('sort_order')->values();

        return view('admin.varshphal.show', compact('story', 'cards'));
    }

    /**
     * 📤 Apni bani-banayi video (jaise intro reel) → ek click me Instagram Reel + Story.
     * Alag collection (platforms = []) me rakhi jaati hai, taaki auto-post ise dobara na uthaye.
     */
    public function postCustom(Request $request, InstagramService $instagram)
    {
        $data = $request->validate([
            'video'   => ['required', 'file', 'mimetypes:video/mp4,video/quicktime', 'max:102400'], // 100 MB
            'cover'   => ['nullable', 'image', 'max:8192'],
            'caption' => ['nullable', 'string', 'max:2200'],
            'reel'    => ['nullable', 'boolean'],
            'story'   => ['nullable', 'boolean'],
            'schedule_at' => ['nullable', 'date', 'after:now'],
        ], ['schedule_at.after' => 'Schedule ka samay aage ka hona chahiye.']);
        $reel = $request->boolean('reel');
        $story = $request->boolean('story');
        if (! $reel && ! $story) {
            return back()->with('error', 'Reel ya Story — kam se kam ek chuniye.');
        }
        if (! $instagram->forUser(auth()->id())->isConfigured()) {
            return back()->with('error', 'Is account ka Instagram abhi juda nahi — pehle Instagram page par connect kariye.');
        }
        @set_time_limit(900);

        $disk = Storage::disk('public');
        $base = PrebuiltReel::PREFIX . 'custom-' . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        $disk->makeDirectory('cards');

        try {
            // Instagram ke spec me dobara encode (9:16, 30fps, H.264 + AAC) — koi bhi phone video chale
            $res = Process::timeout(900)->run([
                $ffmpeg, '-y', '-i', $request->file('video')->getRealPath(),
                '-map', '0:v:0', '-map', '0:a:0?',
                '-vf', 'scale=720:1280:force_original_aspect_ratio=decrease,pad=720:1280:(ow-iw)/2:(oh-ih)/2:color=black,fps=30,format=yuv420p',
                '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-threads', '2',
                '-profile:v', 'high', '-level', '4.0', '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '30',
                '-g', '60', '-keyint_min', '60', '-sc_threshold', '0', '-flags', '+cgop',
                '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
                '-movflags', '+faststart', $disk->path($mp4),
            ]);
            if (! $res->successful() || ! $disk->exists($mp4)) {
                throw new \RuntimeException('Video taiyaar nahi hui (ffmpeg): ' . mb_substr(trim($res->errorOutput()), -300));
            }

            // Cover: di gayi image, warna video ka pehla frame
            $coverSrc = $request->file('cover')?->getRealPath();
            $res = Process::timeout(60)->run($coverSrc
                ? [$ffmpeg, '-y', '-i', $coverSrc, '-vf', 'scale=1080:1920:force_original_aspect_ratio=decrease,pad=1080:1920:(ow-iw)/2:(oh-ih)/2:color=white', '-q:v', '3', $disk->path($jpg)]
                : [$ffmpeg, '-y', '-ss', '0.3', '-i', $disk->path($mp4), '-frames:v', '1', '-q:v', '3', $disk->path($jpg)]);
            if (! $res->successful() || ! $disk->exists($jpg)) {
                throw new \RuntimeException('Cover image nahi bani.');
            }

            $col = Story::firstOrCreate(
                ['user_id' => auth()->id(), 'type' => 'custom_reel', 'category' => 'Apni Video'],
                ['title' => 'Apni Video (button se post)', 'status' => 'published', 'tts_mode' => 'voice', 'platforms' => []]
            );
            $part = $col->parts()->first() ?? $col->parts()->create(['sort_order' => 1, 'body' => 'Apni Video']);
            $caption = trim((string) ($data['caption'] ?? ''));
            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => $caption,
                'ig_caption' => $caption !== '' ? $caption : null,
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return back()->with('error', $e->getMessage());
        }

        // ⏰ Schedule: queue me daalo, cron (instagram:post-scheduled) us waqt post karega
        if (! empty($data['schedule_at'])) {
            $at = \Illuminate\Support\Carbon::parse($data['schedule_at'], config('app.timezone'));
            $queue = self::customQueue(auth()->id());
            $queue[] = ['card' => $card->id, 'at' => $at->toIso8601String(), 'reel' => $reel, 'story' => $story];
            usort($queue, fn ($a, $b) => strcmp($a['at'], $b['at']));
            Setting::putFor(auth()->id(), self::QUEUE_KEY, json_encode($queue));

            return back()->with('success', '⏰ Schedule ho gaya: ' . $at->format('d M Y, h:i A') . ' par Instagram par jaayegi'
                . ' (server ka cron chalna zaroori hai).');
        }

        try {
            [$ok, $msg] = $instagram->postPrebuilt($card, $reel, $story);
        } catch (\Throwable $e) {
            return back()->with('error', 'Instagram par post nahi hua: ' . $e->getMessage());
        }

        return back()->with($ok ? 'success' : 'error', $msg);
    }

    public const QUEUE_KEY = 'custom_post_queue';

    /** Schedule ki hui apni videos: [{card, at, reel, story}] (samay ke kram me). */
    public static function customQueue(int $userId): array
    {
        return json_decode((string) Setting::getFor($userId, self::QUEUE_KEY, '[]'), true) ?: [];
    }

    /** Schedule ki hui video cancel — card aur uski files bhi hata do. */
    public function cancelCustom(int $card, InstagramService $instagram)
    {
        $queue = self::customQueue(auth()->id());
        $left = array_values(array_filter($queue, fn ($q) => (int) $q['card'] !== $card));
        if (count($left) === count($queue)) {
            return back()->with('error', 'Ye schedule nahi mila (shayad post ho chuka).');
        }
        Setting::putFor(auth()->id(), self::QUEUE_KEY, json_encode($left));
        if ($c = \App\Models\PartCard::find($card)) {
            if ($c->part?->story?->user_id === auth()->id() && ! $c->isPosted()) {
                $instagram->deleteMediaFiles($c);
                $c->delete();
            }
        }

        return back()->with('success', 'Schedule cancel ho gaya.');
    }

    /** Auto-post kram: roz kitni Varshphal video, aur kitne baje se pehle nahi. */
    public function schedule(Request $request)
    {
        $data = $request->validate([
            'vp_per_day'    => ['required', 'integer', 'between:0,6'],
            'vp_not_before' => ['nullable', 'date_format:H:i'],
        ]);
        Setting::putFor(auth()->id(), 'vp_per_day', (string) $data['vp_per_day']);
        Setting::putFor(auth()->id(), 'vp_not_before', $data['vp_not_before'] ?? '');

        return back()->with('success', $data['vp_per_day'] > 0
            ? "Varshphal auto-post: roz {$data['vp_per_day']} video, Mesh → Meen kram me."
            : 'Varshphal auto-post band.');
    }

    public function destroy(Story $story, InstagramService $instagram)
    {
        abort_unless($story->type === self::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            foreach ($part->cards as $card) {
                $instagram->deleteMediaFiles($card); // cover jpg + prebuilt mp4 dono
            }
        }

        $story->delete();

        return redirect()->route('admin.varshphal.index')->with('success', 'Varshphal collection delete ho gayi.');
    }

    /** Ganit plan + AI script — ek baar me 1-4 rashi (bada JSON AI se tootta nahi). */
    public function generate(Request $request, ViralStudioAiService $ai)
    {
        $data = $request->validate([
            'rashis'   => ['required', 'array', 'min:1', 'max:4'],
            'rashis.*' => ['integer', 'between:0,11'],
            'language' => ['required', 'in:hindi,english,gujarati'],
        ]);

        try {
            $ranking = VarshphalService::ranking();
            $plans = array_map(
                fn ($r) => VarshphalService::videoPlan((int) $r, $data['language'], $ranking),
                array_values(array_unique($data['rashis']))
            );

            $scripts = $ai->generateVarshphalScript(array_map(fn ($p) => [
                'rashi_key'      => $p['rashi_key'],
                'name_en'        => $p['name_en'],
                'rank'           => $p['rank'],
                'shani_note'     => $p['shani_note_en'],
                'best_months_en' => $p['best_months_en'],
                'scenes'         => $p['scenes'],
            ], $plans), $data['language']);

            $items = [];
            foreach ($plans as $i => $plan) {
                $script = $scripts[$i];
                foreach ($plan['scenes'] as $j => &$scene) {
                    unset($scene['ai']);
                    $scene['result'] = $script['scenes'][$j]['result'] ?? '';
                    $scene['line'] = $script['scenes'][$j]['line'] ?? '';
                    $scene['tags'] = $script['scenes'][$j]['tags'] ?? []; // sirf timeline scene me
                }
                unset($scene);
                unset($script['scenes'], $script['rashi']);
                $items[] = array_merge($plan, $script);
            }

            return response()->json(['ok' => true, 'items' => $items]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Poori narration → ek WAV (Gemini TTS, fail ho to free TTS). Har segment (intro, scenes, outro)
     * kab shuru hota hai: akshar-gintee se andaaza, phir sabse paas wale pause par chipka do.
     */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        $data = $request->validate([
            'language'   => ['required', 'in:hindi,english,gujarati'],
            'segments'   => ['required', 'array', 'min:2', 'max:20'],
            'segments.*' => ['required', 'string', 'max:600'],
        ]);
        @set_time_limit(300);

        try {
            $segments = array_map(fn ($s) => trim(preg_replace('/\s+/u', ' ', $s)), $data['segments']);
            $voice = Setting::get('tts_voice') ?: null;
            $wav = $tts->speak(implode("\n\n", $segments), $voice, 'rashifal', $data['language']);

            $abs = Storage::disk('public')->path($wav['path']);
            $starts = $this->segmentStarts($abs, $segments, (float) $wav['seconds']);

            return response()->json([
                'ok'      => true,
                'audio'   => $wav['path'],
                'url'     => asset('storage/' . $wav['path']),
                'seconds' => round((float) $wav['seconds'], 3),
                'starts'  => $starts,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Browser ki video (bina awaaz) + voice WAV → final reel MP4, card bana do. */
    public function save(Request $request)
    {
        $data = $request->validate([
            'video'    => ['required', 'file', 'max:204800'], // 200 MB
            'cover'    => ['required', 'string', 'max:8000000'],
            'audio'    => ['required', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'lead'     => ['nullable', 'numeric', 'between:0,3'], // shuru me cover kitne sec (awaaz utni der se)
            'rashi'    => ['required', 'integer', 'between:0,11'],
            'language' => ['required', 'in:hindi,english,gujarati'],
            'text'     => ['required', 'string', 'max:8000'],
            'caption'  => ['nullable', 'string', 'max:2200'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
        ]);
        @set_time_limit(900);

        $disk = Storage::disk('public');
        if (! $disk->exists($data['audio'])) {
            return response()->json(['ok' => false, 'error' => 'Voice file nahi mili — dobara "Video banao" dabao.'], 422);
        }
        $cover = $this->decodeDataUrl($data['cover']);
        if (! $cover) {
            return response()->json(['ok' => false, 'error' => 'Cover image sahi nahi.'], 422);
        }

        $key = strtolower(VarshphalService::RASHIS[$data['rashi']]);
        $base = PrebuiltReel::PREFIX . "{$key}-{$data['language']}-" . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $this->muxReel($request->file('video')->getRealPath(), $disk->path($data['audio']), $disk->path($mp4), (float) ($data['lead'] ?? 0));
            $disk->put($jpg, $cover['binary']);

            $year = VarshphalService::YEAR;
            $lang = $data['language'];
            $story = Story::firstOrCreate(
                ['user_id' => auth()->id(), 'type' => self::TYPE, 'language' => $lang, 'category' => "Varshphal {$year} Video"],
                [
                    'title'    => "Varshphal {$year} — Kundli Video — " . ucfirst($lang),
                    'status'   => 'published',
                    'tts_mode' => 'voice', // video me awaaz pehle se hai
                ]
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => "Varshphal {$year}"]);

            // Isi rashi ka purana video (jo kahin post nahi hua) badal do
            foreach ($part->cards()->where('image_path', 'like', PrebuiltReel::PREFIX . "{$key}-{$lang}-%")->get() as $old) {
                if (! $old->isPosted() && ! $old->isYtPosted() && ! $old->isFbPosted()) {
                    app(InstagramService::class)->deleteMediaFiles($old);
                    $old->delete();
                }
            }

            $tags = trim((string) ($data['hashtags'] ?? ''));
            $caption = trim(($data['caption'] ?? '') . ($tags !== '' ? "\n\n" . $tags : ''));
            $ranking = VarshphalService::ranking();

            $card = $part->cards()->create([
                'sort_order' => 13 - $ranking[$data['rashi']], // countdown: Nambar 12 pehle … Nambar 1 aakhri
                'image_path' => $jpg,
                'text'       => $data['text'],
                'ig_caption' => $caption !== '' ? mb_substr($caption, 0, 2200) : null,
            ]);

            return response()->json([
                'ok'       => true,
                'card'     => $card->id,
                'url'      => asset('storage/' . $mp4) . '?v=' . time(),
                'redirect' => route('admin.varshphal.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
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
        $res = Process::timeout(120)->run([$ffmpeg, '-hide_banner', '-i', $wavAbs, '-af', 'silencedetect=noise=-35dB:d=0.12', '-f', 'null', '-']);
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

        $cmd = [$ffmpeg, '-y', '-i', $videoAbs, '-i', $wavAbs];
        $filter = '[0:v]scale=720:1280:flags=lanczos,fps=30,format=yuv420p[v];'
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
            '-map', '[v]', '-map', '[a]', '-shortest',
            // Instagram Reels spec: H.264 High, closed GOP, yuv420p (tv range), AAC 44.1k stereo
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-threads', '2',
            '-profile:v', 'high', '-level', '4.0',
            '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '30',
            '-g', '60', '-keyint_min', '60', '-sc_threshold', '0', '-flags', '+cgop',
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
            '-movflags', '+faststart',
            $outAbs,
        ]);

        Storage::disk('public')->makeDirectory('cards');
        $res = Process::timeout(900)->run($cmd);
        if (! $res->successful() || ! is_file($outAbs) || filesize($outAbs) < 10000) {
            // ffmpeg ki asli wajah aakhri lines me hoti hai (shuru me sirf version/config)
            throw new \RuntimeException('Video jodne me dikkat (ffmpeg): ' . mb_substr(trim($res->errorOutput()), -400));
        }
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
