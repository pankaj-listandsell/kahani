<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RenderVectorVideoJob;
use App\Models\Story;
use App\Services\InstagramService;
use App\Services\VectorVideoAiService;
use App\Support\VectorVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * 🎨 Vector Video Studio — Remotion se poori vector animation wali bhakti reels (Hindi / Gujarati).
 *
 *  1. generate → kirdaar + mauka + shlok → AI script (shlok pakka, {@see VectorVideo::DEITIES})
 *  2. render   → script ✏️ theek karke "Video banao" → queue job ({@see RenderVectorVideoJob})
 *  3. status   → page har 4 sec poochta hai (awaaz → render % → save)
 *  4. bani video → "Vector Video" collection me card → auto-post / ⬇ / 📤 Facebook share
 */
class VectorVideoController extends Controller
{
    /** Ek user ki line me ek saath kitni videos */
    private const MAX_PENDING = 5;

    public function __construct(private InstagramService $instagram)
    {
    }

    public function index()
    {
        $collections = Story::where('user_id', auth()->id())->where('type', VectorVideo::TYPE)
            ->withCount('cards')->orderBy('language')->get();

        // Page ke dropdowns: kirdaar → uske mauke + shlok (Hindi lipi me pehli line)
        $deities = [];
        foreach (VectorVideo::DEITIES as $k => $d) {
            $deities[$k] = [
                'label'     => $d['label'],
                'occasions' => array_map(fn ($o) => ['label' => $o['label'], 'verse' => $o['verse']], $d['occasions']),
                'verses'    => array_map(fn ($v) => $v[0] . ' — ' . $v[1], $d['verses']),
            ];
        }

        return view('admin.vector_video.index', [
            'collections' => $collections,
            'deities'     => $deities,
            'jobs'        => VectorVideo::recentJobs(auth()->id()),
        ]);
    }

    /** AI script (abhi render nahi) — user ✏️ me dekh / badal sake */
    public function generate(Request $request, VectorVideoAiService $ai)
    {
        $data = $request->validate([
            'deity'    => ['required', Rule::in(array_keys(VectorVideo::DEITIES))],
            'occasion' => ['required', 'string', 'max:40'],
            'verse'    => ['required', 'string', 'max:40'],
            'language' => ['required', Rule::in(array_keys(VectorVideo::LANGUAGES))],
        ]);
        if ($err = $this->badPick($data)) {
            return response()->json(['ok' => false, 'error' => $err], 422);
        }
        @set_time_limit(180);

        try {
            return response()->json(['ok' => true, 'script' => $ai->forVideo($data['deity'], $data['occasion'], $data['verse'], $data['language'])]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Theek ki hui script → render job line me */
    public function render(Request $request)
    {
        $data = $request->validate([
            'deity'      => ['required', Rule::in(array_keys(VectorVideo::DEITIES))],
            'occasion'   => ['required', 'string', 'max:40'],
            'verse'      => ['required', 'string', 'max:40'],
            'language'   => ['required', Rule::in(array_keys(VectorVideo::LANGUAGES))],
            'title'      => ['required', 'string', 'max:40'],
            'subtitle'   => ['nullable', 'string', 'max:40'],
            'outro_top'  => ['required', 'string', 'max:30'],
            'outro_main' => ['required', 'string', 'max:40'],
            'say_intro'  => ['required', 'string', 'max:120'],
            'say_outro'  => ['required', 'string', 'max:240'],
            'caption'    => ['nullable', 'string', 'max:200'],
        ]);

        if ($err = $this->badPick($data)) {
            return response()->json(['ok' => false, 'error' => $err], 422);
        }

        $userId = auth()->id();
        $pending = collect(VectorVideo::recentJobs($userId, 30))->whereIn('stage', ['queued', 'voice', 'render', 'save'])->count();
        if ($pending >= self::MAX_PENDING) {
            return response()->json(['ok' => false, 'error' => "Pehle se {$pending} video line me hain — unke banne ka intezaar karein."], 422);
        }

        // Shlok, label, closing hamesha server se — koi badal na sake
        $lang = $data['language'];
        [$label, $l1, $l2] = VectorVideo::verse($data['deity'], $data['verse'], $lang);
        $clean = fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) $v));
        $script = [
            'deity'       => $data['deity'],
            'occasion'    => $data['occasion'],
            'verse'       => $data['verse'],
            'language'    => $lang,
            'title'       => $clean($data['title']),
            'subtitle'    => $clean($data['subtitle'] ?? ''),
            'verse_label' => '॥ ' . $label . ' ॥',
            'lines'       => [$l1, $l2],
            'outro_top'   => $clean($data['outro_top']),
            'outro_main'  => $clean($data['outro_main']),
            'closing'     => VectorVideo::deity($data['deity'])['closing'][$lang],
            'say_intro'   => $clean($data['say_intro']),
            'say_verse'   => $l1 . "\n" . $l2,
            'say_outro'   => $clean($data['say_outro']),
            'caption'     => $clean($data['caption'] ?? ''),
        ];

        $id = VectorVideo::newJobId();
        Storage::disk('local')->put(VectorVideo::jobDir($id) . '/script.json', json_encode($script, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        VectorVideo::setStatus($id, [
            'user_id'  => $userId,
            'stage'    => 'queued',
            'progress' => 0,
            'message'  => '⏳ Line me hai…',
            'title'    => $script['title'] . ($script['subtitle'] ? ' · ' . VectorVideo::bare($script['subtitle']) : ''),
            'language' => $lang,
            'created'  => now()->toIso8601String(),
        ]);
        RenderVectorVideoJob::dispatch($id);

        return response()->json(['ok' => true, 'job' => $id]);
    }

    /** Mauka / shlok us kirdaar ka hi ho */
    private function badPick(array $data): ?string
    {
        if (! VectorVideo::hasOccasion($data['deity'], $data['occasion'])) {
            return 'Ye mauka is kirdaar ka nahi.';
        }

        return VectorVideo::hasVerse($data['deity'], $data['verse']) ? null : 'Ye shlok is kirdaar ka nahi.';
    }

    /** Fail / bani hui job ko list se hatao (sirf apni; chalti job nahi). Bani video collection me rehti hai. */
    public function removeJob(string $job)
    {
        $s = VectorVideo::validJobId($job) ? VectorVideo::status($job) : null;
        if (! $s || (int) ($s['user_id'] ?? 0) !== auth()->id()) {
            return response()->json(['ok' => false, 'error' => 'Job nahi mili.'], 404);
        }
        if (! in_array($s['stage'] ?? '', ['failed', 'done'], true)) {
            return response()->json(['ok' => false, 'error' => 'Chalti video nahi hata sakte.'], 422);
        }
        Storage::disk('local')->deleteDirectory(VectorVideo::jobDir($job));

        return response()->json(['ok' => true]);
    }

    /** Ek ya kai jobs ka status (?ids=a,b) */
    public function status(Request $request)
    {
        $ids = array_slice(array_filter(explode(',', (string) $request->query('ids')), [VectorVideo::class, 'validJobId']), 0, 20);
        $out = [];
        foreach ($ids as $id) {
            $s = VectorVideo::status($id);
            if ($s && (int) ($s['user_id'] ?? 0) === auth()->id()) {
                unset($s['user_id']);
                $out[$id] = $s;
            }
        }

        return response()->json(['ok' => true, 'jobs' => $out]);
    }

    public function show(Story $story)
    {
        abort_unless($story->type === VectorVideo::TYPE, 404);
        $this->authorize('view', $story);

        $story->load('parts.cards');
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        return view('admin.vector_video.show', compact('story', 'cards'));
    }

    public function destroy(Story $story)
    {
        abort_unless($story->type === VectorVideo::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            foreach ($part->cards as $card) {
                $this->instagram->deleteMediaFiles($card);
            }
        }
        $story->delete();

        return redirect()->route('admin.vector_video.index')->with('success', 'Collection delete ho gayi.');
    }
}
