<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\AskedQuestion;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\GrowthTipsAiService;
use App\Services\InstagramService;
use App\Services\ReelMusic;
use App\Support\GrowthTips;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * 📈 Growth Tips Video — Facebook / Instagram ki settings (views / followers badhane wali) phone ki screen par
 * step-by-step animation + awaaz ke saath. Hindi aur Gujarati (alag-alag collection).
 *
 *  1. generate → tip ({@see GrowthTips}) ya apna topic → AI script (har bhasha ki alag)
 *  2. voice    → poori narration ek WAV (shaant shikshak jaisi awaaz), har scene ka start
 *  3. browser animation ko MP4 me encode karta hai (resources/views/admin/growth/_engine.blade.php)
 *  4. save     → ffmpeg: video + awaaz (+ halka music) → cards/vp-growth-….mp4 (PrebuiltReel) → auto-post
 */
class GrowthController extends Controller
{
    use BuildsVoiceReels;

    public function __construct(private InstagramService $instagram)
    {
    }

    public function index()
    {
        $collections = Story::where('user_id', auth()->id())->where('type', GrowthTips::TYPE)
            ->withCount('cards')->orderBy('language')->get();
        $made = AskedQuestion::recentFor(auth()->id(), GrowthTips::TOPIC, 200);

        // Har tip kis bhasha me ban chuka (dropdown me ✓)
        $done = [];
        foreach (array_keys(GrowthTips::TIPS) as $k) {
            foreach (array_keys(GrowthTips::LANGUAGES) as $l) {
                if (in_array(GrowthTips::doneKey($k, $l), $made, true)) {
                    $done[$k][] = $l;
                }
            }
        }

        return view('admin.growth.index', [
            'collections' => $collections,
            'tips'        => GrowthTips::labels(),
            'done'        => $done,
        ]);
    }

    /** Script(s): har chune tip × har bhasha ke liye ek. */
    public function generate(Request $request, GrowthTipsAiService $ai)
    {
        $data = $request->validate([
            'tip'      => ['required', 'string', Rule::in(array_merge(['auto', 'custom'], array_keys(GrowthTips::TIPS)))],
            'idea'     => ['nullable', 'required_if:tip,custom', 'string', 'max:300'],
            'language' => ['required', Rule::in(['hindi', 'gujarati', 'both'])],
            'count'    => ['nullable', 'integer', 'between:1,5'],
            'skip'     => ['nullable', 'array', 'max:40'], // page par pehle se bane (auto unhe dobara na chune)
            'skip.*'   => ['string', 'max:60'],
        ]);
        @set_time_limit(300);

        $langs = $data['language'] === 'both' ? ['hindi', 'gujarati'] : [$data['language']];
        $made = array_merge(AskedQuestion::recentFor(auth()->id(), GrowthTips::TOPIC, 200), $data['skip'] ?? []);
        $scripts = [];
        $errors = [];

        try {
            if ($data['tip'] === 'custom') {
                foreach ($langs as $l) {
                    $scripts[] = $ai->forIdea(trim((string) $data['idea']), $l);
                }
            } else {
                $count = $data['tip'] === 'auto' ? (int) ($data['count'] ?? 1) : 1;
                foreach ($langs as $l) {
                    $keys = $data['tip'] === 'auto' ? GrowthTips::nextKeys($l, $count, $made) : [$data['tip']];
                    foreach ($keys as $k) {
                        try {
                            $scripts[] = $ai->forTip($k, $l);
                        } catch (\Throwable $e) {
                            $errors[] = GrowthTips::TIPS[$k]['label'] . ': ' . $e->getMessage();
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
        if (! $scripts) {
            return response()->json(['ok' => false, 'error' => implode(' | ', $errors) ?: 'Script nahi bani.'], 422);
        }

        return response()->json(['ok' => true, 'scripts' => $scripts, 'errors' => $errors]);
    }

    /** Poori narration ek WAV me (shaant shikshak jaisa andaaz). */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'guide');
    }

    /** Browser ki video + awaaz → Reels MP4, us bhasha ki "Growth Tips" collection me card. */
    public function save(Request $request)
    {
        $data = $request->validate([
            'video'    => ['required', 'file', 'max:204800'], // 200 MB
            'cover'    => ['required', 'string', 'max:8000000'],
            'duration' => ['required', 'numeric', 'between:4,180'],
            'audio'    => ['nullable', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'audio_at' => ['nullable', 'numeric', 'between:0,10'],
            'language' => ['required', Rule::in(array_keys(GrowthTips::LANGUAGES))],
            'key'      => ['required', 'string', 'max:40'],
            'title'    => ['required', 'string', 'max:160'],
            'text'     => ['required', 'string', 'max:3000'],
            'caption'  => ['nullable', 'string', 'max:300'],
        ]);
        @set_time_limit(900);

        $disk = Storage::disk('public');
        if (! empty($data['audio']) && ! $disk->exists($data['audio'])) {
            return response()->json(['ok' => false, 'error' => 'Awaaz ki file nahi mili — dobara "Video banao" dabao.'], 422);
        }
        $cover = $this->decodeDataUrl($data['cover']);
        if (! $cover) {
            return response()->json(['ok' => false, 'error' => 'Cover image sahi nahi.'], 422);
        }

        $userId = auth()->id();
        $lang = $data['language'];
        $hash = substr(sha1($data['key'] . '|' . $lang . '|' . Str::lower(trim($data['title']))), 0, 12);
        $base = PrebuiltReel::PREFIX . "growth-{$hash}-" . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $tracks = empty($data['audio']) ? [] : [[
                'path' => $disk->path($data['audio']), 'at' => (float) ($data['audio_at'] ?? 0), 'gain' => 1.0, 'voice' => true,
            ]];
            $this->muxTimeline($request->file('video')->getRealPath(), $disk->path($mp4), (float) $data['duration'], $tracks, [],
                ReelMusic::path($userId, 'ig_reel_music')); // music awaaz ke neeche apne aap dabta hai
            $coverProvider = app(\App\Services\ImageService::class)->saveAiReelCover(
                $jpg,
                $data['title'],
                $data['text'],
                $userId,
                $cover['binary'],
                'growth',
            );

            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => GrowthTips::TYPE, 'language' => $lang],
                ['title' => GrowthTips::title($lang), 'category' => 'Growth Tips', 'status' => 'published', 'tts_mode' => 'voice']
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => GrowthTips::title($lang)]);

            // Wahi tip dobara bana to purani (jo kahin post nahi hui) hata do
            foreach ($part->cards()->where('image_path', 'like', PrebuiltReel::PREFIX . "growth-{$hash}-%")->get() as $old) {
                if (! $old->isPosted() && ! $old->isYtPosted() && ! $old->isFbPosted()) {
                    $this->instagram->deleteMediaFiles($old);
                    $old->delete();
                }
            }

            $line = trim((string) ($data['caption'] ?? '')) ?: trim($data['title']);
            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => trim($data['text']),
                'ig_caption' => mb_substr($line, 0, 120) . "\n\n"
                    . ($lang === 'gujarati' ? '👉 આવી બીજી ટિપ્સ માટે Follow કરો અને મિત્રને Share કરો' : '👉 ऐसी और टिप्स के लिए Follow करो और दोस्त को Share करो')
                    . "\n\n" . GrowthTips::HASHTAGS,
            ]);

            if (isset(GrowthTips::TIPS[$data['key']])) {
                AskedQuestion::remember($userId, GrowthTips::TOPIC, $lang, GrowthTips::doneKey($data['key'], $lang));
            }

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.growth.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function show(Story $story)
    {
        abort_unless($story->type === GrowthTips::TYPE, 404);
        $this->authorize('view', $story);

        $story->load('parts.cards');
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        return view('admin.growth.show', compact('story', 'cards'));
    }

    public function destroy(Story $story)
    {
        abort_unless($story->type === GrowthTips::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            foreach ($part->cards as $card) {
                $this->instagram->deleteMediaFiles($card);
            }
        }
        $story->delete();

        return redirect()->route('admin.growth.index')->with('success', 'Collection delete ho gayi.');
    }
}
