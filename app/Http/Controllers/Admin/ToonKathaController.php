<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Admin\Concerns\PicksSceneImages;
use App\Http\Controllers\Controller;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
use App\Services\ViralStudioAiService;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🎬 Animated Katha (Hindi + Gujarati) — koi bhi topic ("Shivling par kaun si dhara chadhayein") → poori animation wali reel.
 *
 * Flow (Varshphal jaisa):
 *  1. generate → AI script (title, intro, overview, N item scenes, outro) — Hindi, phir usi ka Gujarati anuvaad
 *  2. voice    → poori narration ek TTS call me; scene kab badalta hai wo awaaz ke pause se
 *  3. browser animation (toon engine) ko frame-by-frame MP4 me encode karta hai
 *  4. save     → ffmpeg: browser video + voice (+ halka music) → cards/vp-toon-….mp4 (PrebuiltReel)
 * Auto-post IG / FB / YouTube par yahi MP4 jaata hai (collection = random order).
 */
class ToonKathaController extends Controller
{
    use BuildsVoiceReels;
    use PicksSceneImages; // imageSearch / imagePick / imageAi / imageUpload

    private const TYPE = 'toon_katha';

    public function index()
    {
        $query = Story::withCount('parts')->where('type', self::TYPE)->latest();

        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        return view('admin.toon.index', ['collections' => $query->get()]);
    }

    public function show(Story $story)
    {
        abort_unless($story->type === self::TYPE, 404);
        $this->authorize('view', $story);

        $story->load(['parts.cards']);
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        return view('admin.toon.show', compact('story', 'cards'));
    }

    /** Topic → script. Dono bhasha chuni hon to pehle Hindi, phir usi script ka Gujarati anuvaad. */
    public function generate(Request $request, ViralStudioAiService $ai)
    {
        $data = $request->validate([
            'topic'       => ['nullable', 'string', 'max:300'],   // khaali = AI khud rochak katha chune
            'count'       => ['nullable', 'integer', 'between:0,8'],   // 0 / khaali = AI topic ke hisaab se (3-8)
            'languages'   => ['required', 'array', 'min:1', 'max:2'],
            'languages.*' => ['in:hindi,gujarati'],
            'mode'        => ['nullable', 'in:story,katha,kahani'],   // story = 📜 Katha (kahani roop) · katha = point-wise · kahani = 📖 Bhakti Kahani
        ]);
        @set_time_limit(420);

        try {
            $langs = array_values(array_intersect(['hindi', 'gujarati'], $data['languages']));
            $mode = $data['mode'] ?? 'story';
            $count = (int) ($data['count'] ?? 0);
            $topic = trim((string) ($data['topic'] ?? ''));
            if ($topic === '' && $mode !== 'story') {
                return response()->json(['ok' => false, 'error' => 'Is mode me topic likhna zaroori hai (bina topic sirf 📜 Katha me).'], 422);
            }
            $data['topic'] = $topic;
            // Bina topic: pichhli videos ke title AI ko — wahi katha dobara na bane
            $recent = $topic === '' ? $this->recentTitles() : [];
            $items = [];
            $first = null;
            foreach ($langs as $lang) {
                $script = match ($mode) {
                    'kahani' => $ai->generateBhaktiKahani($data['topic'], $lang, $count, $first),
                    'katha'  => $ai->generateToonKatha($data['topic'], $lang, $count, $first),
                    default  => $ai->generateStoryKatha($data['topic'], $lang, $count, $first, $recent),
                };
                $first ??= $script;
                $items[] = ['lang' => $lang] + $script;
            }

            return response()->json(['ok' => true, 'items' => $items]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Is user ki pichhli ~40 Animated Katha videos ke title (card text ki pehli line). */
    private function recentTitles(): array
    {
        return \App\Models\PartCard::query()
            ->whereHas('part.story', fn ($q) => $q->where('type', self::TYPE)->where('user_id', auth()->id()))
            ->latest('id')->limit(40)->pluck('text')
            ->map(fn ($t) => trim(strtok((string) $t, "\n")))
            ->filter()->unique()->values()->all();
    }

    /** Poori narration → ek WAV + har segment ka shuru (BuildsVoiceReels). */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'katha');
    }

    /** Browser ki video (bina awaaz) + voice WAV → final reel MP4, card bana do. */
    public function save(Request $request)
    {
        $data = $request->validate([
            'video'    => ['required', 'file', 'max:204800'], // 200 MB
            'cover'    => ['required', 'string', 'max:8000000'],
            'audio'    => ['required', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'lead'     => ['nullable', 'numeric', 'between:0,3'],
            'language' => ['required', 'in:hindi,gujarati'],
            'title'    => ['required', 'string', 'max:200'],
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

        $lang = $data['language'];
        $base = PrebuiltReel::PREFIX . "toon-{$lang}-" . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $this->muxReel($request->file('video')->getRealPath(), $disk->path($data['audio']), $disk->path($mp4), (float) ($data['lead'] ?? 0));
            $coverProvider = app(\App\Services\ImageService::class)->saveAiReelCover(
                $jpg,
                $data['title'],
                $data['text'],
                auth()->id(),
                $cover['binary'],
                'toon_katha',
            );

            $story = Story::firstOrCreate(
                ['user_id' => auth()->id(), 'type' => self::TYPE, 'language' => $lang, 'category' => 'Animated Katha'],
                [
                    'title'    => 'Animated Katha — ' . ucfirst($lang),
                    'status'   => 'published',
                    'tts_mode' => 'voice', // video me awaaz pehle se hai
                ]
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => 'Animated Katha']);

            $tags = trim((string) ($data['hashtags'] ?? ''));
            $caption = trim(($data['caption'] ?? '') . ($tags !== '' ? "\n\n" . $tags : ''));

            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => trim($data['title']) . "\n\n" . $data['text'],
                'ig_caption' => $caption !== '' ? mb_substr($caption, 0, 2200) : null,
            ]);

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.toon.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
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

        return redirect()->route('admin.toon.index')->with('success', 'Animated Katha collection delete ho gayi.');
    }
}
