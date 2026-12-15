<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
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
 *  4. save     → ffmpeg: browser video + voice (bina music) → cards/vp-….mp4 (PrebuiltReel)
 * Auto-post IG / FB / YouTube par yahi MP4 jaata hai (collection = random order).
 */
class VarshphalController extends Controller
{
    use BuildsVoiceReels;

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
            'seriesList'  => [
                'months'  => '📅 Series 1: 2027 शुभ व सावधान महीने (Calendar)',
                'warning' => '⚠️ Series 2: 2027 चेतावनी व अचूक देव उपाय',
                'lucky'   => '📿 Series 3: 2027 लकी किट (रुद्राक्ष · मंत्र · रंग)',
                'kundli'  => '🔮 Classic: कुंडली गोचर वीडियो (पहली वाली)',
            ],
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
            'series'   => ['nullable', 'in:' . implode(',', VarshphalService::SERIES)],
        ]);
        $series = $data['series'] ?? 'kundli';

        try {
            $ranking = VarshphalService::ranking();
            $plans = array_map(
                fn ($r) => VarshphalService::videoPlan((int) $r, $data['language'], $ranking, $series),
                array_values(array_unique($data['rashis']))
            );

            $scripts = $ai->generateVarshphalScript(array_map(fn ($p) => [
                'rashi_key'      => $p['rashi_key'],
                'name_en'        => $p['name_en'],
                'rank'           => $p['rank'],
                'shani_note'     => $p['shani_note_en'],
                'best_months_en' => $p['best_months_en'],
                'scenes'         => $p['scenes'],
            ], $plans), $data['language'], $series);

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

    /** Poori narration → ek WAV + har segment ka shuru (BuildsVoiceReels). */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'rashifal');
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
            'series'   => ['nullable', 'in:' . implode(',', VarshphalService::SERIES)],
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

        $series = $data['series'] ?? 'kundli';
        $key = strtolower(VarshphalService::RASHIS[$data['rashi']]);
        $prefixKey = $series === 'kundli' ? "{$key}-{$data['language']}-" : "{$key}-{$series}-{$data['language']}-";
        $base = PrebuiltReel::PREFIX . $prefixKey . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $this->muxReel($request->file('video')->getRealPath(), $disk->path($data['audio']), $disk->path($mp4), (float) ($data['lead'] ?? 0));
            $year = VarshphalService::YEAR;
            $coverProvider = app(\App\Services\ImageService::class)->saveVideoFrameCover(
                $jpg,
                $mp4,
                $cover['binary'],
                1.0,
            );

            $lang = $data['language'];
            [$catLabel, $titleLabel] = match ($series) {
                'months'  => ["Varshphal {$year} — Calendar Months", "Varshphal {$year} — Shubh Mahine — " . ucfirst($lang)],
                'warning' => ["Varshphal {$year} — Warning & Upay", "Varshphal {$year} — Chetavni Upay — " . ucfirst($lang)],
                'lucky'   => ["Varshphal {$year} — Lucky Kit", "Varshphal {$year} — Lucky Kit — " . ucfirst($lang)],
                default   => ["Varshphal {$year} Video", "Varshphal {$year} — Kundli Video — " . ucfirst($lang)],
            };
            $story = Story::firstOrCreate(
                ['user_id' => auth()->id(), 'type' => self::TYPE, 'language' => $lang, 'category' => $catLabel],
                [
                    'title'    => $titleLabel,
                    'status'   => 'published',
                    'tts_mode' => 'voice', // video me awaaz pehle se hai
                ]
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => $catLabel]);

            // Isi rashi + series ka purana video (jo kahin post nahi hua) badal do
            foreach ($part->cards()->where('image_path', 'like', PrebuiltReel::PREFIX . $prefixKey . '%')->get() as $old) {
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
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.varshphal.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
