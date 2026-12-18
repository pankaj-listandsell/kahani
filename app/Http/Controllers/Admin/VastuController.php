<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Admin\Concerns\PicksSceneImages;
use App\Http\Controllers\Controller;
use App\Models\AskedQuestion;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\ImageService;
use App\Services\InstagramService;
use App\Services\ViralStudioAiService;
use App\Support\PrebuiltReel;
use App\Support\Vastu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * 🏠 Vastu ke chhote niyam (Hindi + Gujarati) — har topic ki apni AI video.
 *
 *  1. generate → AI script: har niyam = ek drishya (disha, sahi/galat, AI chitra ka prompt), ant me upay
 *  2. har drishya ki photoreal AI tasveer (Cloudflare → Pollinations), page par
 *  3. voice    → poori narration ek WAV
 *  4. browser me Vastu ka apna animation (resources/views/admin/vastu/_vastu.blade.php — 6 alag look,
 *     compass, sahi/galat stamp) → MP4
 *  5. save     → cards/vp-vastu-….mp4 → collection, auto-post IG / FB / YouTube
 */
class VastuController extends Controller
{
    use BuildsVoiceReels;
    use PicksSceneImages; // imageSearch / imagePick / imageUpload (imageAi niche apna)

    public function index()
    {
        $uid = auth()->id();
        $collections = Story::where('user_id', $uid)->where('type', Vastu::TYPE)
            ->withCount('cards')->orderBy('language')->get();
        $made = array_flip(AskedQuestion::recentFor($uid, Vastu::TOPIC, 1000));

        $topics = array_map(fn ($t) => [
            'topic'    => $t,
            'hindi'    => isset($made[Vastu::doneKey($t, 'hindi')]),
            'gujarati' => isset($made[Vastu::doneKey($t, 'gujarati')]),
        ], Vastu::TOPICS);

        // Har nayi video ka look pichhli se alag — kram se aage badhta hai
        $videos = (int) $collections->sum('cards_count');

        return view('admin.vastu.index', compact('collections', 'topics', 'videos'));
    }

    public function generate(Request $request, ViralStudioAiService $ai)
    {
        $data = $request->validate([
            'topic'    => ['required', 'string', 'min:3', 'max:300'],
            'language' => ['required', Rule::in(array_keys(Vastu::LANGUAGES))],
            'source'   => ['nullable', 'array'],
        ]);
        @set_time_limit(420);

        try {
            $script = $ai->generateVastuVideo(trim($data['topic']), $data['language'], $data['source'] ?? null);

            return response()->json(['ok' => true, 'item' => ['lang' => $data['language'], 'topic' => trim($data['topic'])] + $script]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** ✨ Drishya ki photoreal AI tasveer (9:16). */
    public function imageAi(Request $request, ImageService $images)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:300']]);
        @set_time_limit(200);

        try {
            $res = $images->saveToonSceneImage($data['subject'], $this->sceneImageDir(), 720, 1280, auth()->id(), 'vastu');

            return response()->json(['ok' => true, 'path' => $res['path'], 'provider' => $res['provider'], 'url' => asset('storage/' . $res['path'])]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'katha');
    }

    /** Browser ki video (bina awaaz) + voice WAV → final reel MP4, us bhasha ki Vastu collection me card. */
    public function save(Request $request)
    {
        $data = $request->validate([
            'video'    => ['required', 'file', 'max:204800'],
            'cover'    => ['required', 'string', 'max:8000000'],
            'audio'    => ['required', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'lead'     => ['nullable', 'numeric', 'between:0,3'],
            'duration' => ['required', 'numeric', 'between:4,300'],
            'starts'   => ['nullable', 'string', 'max:1000'],
            'sfx'      => ['nullable', 'boolean'],
            'language' => ['required', Rule::in(array_keys(Vastu::LANGUAGES))],
            'topic'    => ['required', 'string', 'max:300'],
            'title'    => ['required', 'string', 'max:200'],
            'text'     => ['required', 'string', 'max:8000'],
            'caption'  => ['nullable', 'string', 'max:2200'],
            'hashtags' => ['nullable', 'string', 'max:2000'],
        ]);
        @set_time_limit(900);

        $disk = Storage::disk('public');
        if (! $disk->exists($data['audio'])) {
            return response()->json(['ok' => false, 'error' => 'Awaaz ki file nahi mili — dobara "Video banao" dabao.'], 422);
        }
        $cover = $this->decodeDataUrl($data['cover']);
        if (! $cover) {
            return response()->json(['ok' => false, 'error' => 'Cover image sahi nahi.'], 422);
        }

        $uid = auth()->id();
        $lang = $data['language'];
        $base = PrebuiltReel::PREFIX . "vastu-{$lang}-" . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $lead = (float) ($data['lead'] ?? 0);
            $synth = [];
            if (! empty($data['sfx'])) {
                foreach (array_slice((array) json_decode((string) ($data['starts'] ?? '[]'), true), 0, 14) as $at) {
                    if (is_numeric($at) && (float) $at > 0.3) {
                        $synth[] = ['kind' => 'whoosh', 'at' => $lead + (float) $at];
                    }
                }
            }
            // Background music nahi (ReelMusic band) — sirf awaaz + transition whoosh
            $this->muxTimeline($request->file('video')->getRealPath(), $disk->path($mp4), (float) $data['duration'],
                [['path' => $disk->path($data['audio']), 'at' => $lead, 'gain' => 1.0, 'voice' => true]], $synth, null);
            $coverProvider = app(ImageService::class)->saveVideoFrameCover($jpg, $mp4, $cover['binary'], 1.0);

            $story = Story::firstOrCreate(
                ['user_id' => $uid, 'type' => Vastu::TYPE, 'language' => $lang],
                ['title' => Vastu::title($lang), 'category' => 'Vastu', 'status' => 'published', 'tts_mode' => 'voice']
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => Vastu::title($lang)]);

            $tags = trim((string) ($data['hashtags'] ?? '')) ?: Vastu::HASHTAGS;
            $note = $lang === 'gujarati' ? '(વાસ્તુ માન્યતાઓ પર આધારિત)' : '(वास्तु मान्यताओं पर आधारित)';
            $save = $lang === 'gujarati' ? '📌 વીડિયો સેવ કરો અને પરિવારને Share કરો 🙏' : '📌 वीडियो सेव करें और परिवार को Share करें 🙏';
            $caption = trim(trim((string) ($data['caption'] ?? '')) . "\n\n{$save}\n{$note}\n\n{$tags}");

            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => trim($data['title']) . "\n\n" . $data['text'],
                'ig_caption' => mb_substr($caption, 0, 2200),
            ]);

            AskedQuestion::remember($uid, Vastu::TOPIC, $lang, Vastu::doneKey($data['topic'], $lang));

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.vastu.show', $story),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function show(Story $story)
    {
        abort_unless($story->type === Vastu::TYPE, 404);
        $this->authorize('view', $story);

        $story->load('parts.cards');
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        return view('admin.vastu.show', compact('story', 'cards'));
    }

    public function destroy(Story $story, InstagramService $instagram)
    {
        abort_unless($story->type === Vastu::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            foreach ($part->cards as $card) {
                $instagram->deleteMediaFiles($card);
            }
        }
        $story->delete();

        return redirect()->route('admin.vastu.index')->with('success', 'Vastu collection delete ho gayi.');
    }
}
