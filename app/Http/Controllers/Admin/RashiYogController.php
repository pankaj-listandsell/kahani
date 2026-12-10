<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\AskedQuestion;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
use App\Services\RashiYogAiService;
use App\Services\ReelMusic;
use App\Support\PrebuiltReel;
use App\Support\RashiYog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * 🪐 Rashi Yog Video — har rashi × topic (vivah, paisa, loan, sehat, rajneeti, grah gochar…) ki alag animated video,
 * "yog → dikkat → upay" ke saath. Hindi aur Gujarati (alag-alag collection).
 *
 *  1. generate → rashi × topic ({@see RashiYog}) → AI script (pakke grah gochar ke saath)
 *  2. voice    → poori narration ek WAV (rashifal wali awaaz), har scene ka start
 *  3. browser animation ko MP4 me encode karta hai (resources/views/admin/rashi_yog/_engine.blade.php)
 *  4. save     → ffmpeg: video + awaaz → cards/vp-yog-….mp4 (PrebuiltReel) → auto-post
 */
class RashiYogController extends Controller
{
    use BuildsVoiceReels;

    public function __construct(private InstagramService $instagram)
    {
    }

    public function index()
    {
        $collections = Story::where('user_id', auth()->id())->where('type', RashiYog::TYPE)
            ->withCount('cards')->orderBy('language')->get();
        $made = AskedQuestion::recentFor(auth()->id(), RashiYog::TOPIC, 400);

        // Kitne rashi × topic kis bhasha me ban chuke (12 × 12 = 144)
        $doneCount = [];
        foreach (array_keys(RashiYog::LANGUAGES) as $l) {
            $doneCount[$l] = count(array_filter(array_unique($made), fn ($m) => str_starts_with($m, 'yog:') && str_ends_with($m, "|{$l}")));
        }

        return view('admin.rashi_yog.index', [
            'collections' => $collections,
            'rashis'      => RashiYog::rashiOptions(),
            'topics'      => RashiYog::topicOptions(),
            'doneCount'   => $doneCount,
            'total'       => count(RashiYog::RASHIS) * count(RashiYog::TOPICS),
        ]);
    }

    /** Script(s): har chuni rashi × topic jodi × har bhasha ke liye ek. */
    public function generate(Request $request, RashiYogAiService $ai)
    {
        $data = $request->validate([
            'rashi'    => ['required', 'string', Rule::in(array_merge(['auto'], array_keys(RashiYog::RASHIS)))],
            'topic'    => ['required', 'string', Rule::in(array_merge(['auto'], array_keys(RashiYog::TOPICS)))],
            'language' => ['required', Rule::in(['hindi', 'gujarati', 'both'])],
            'count'    => ['nullable', 'integer', 'between:1,6'],
            'skip'     => ['nullable', 'array', 'max:60'], // page par pehle se bane (auto unhe dobara na chune)
            'skip.*'   => ['string', 'max:60'],
        ]);
        @set_time_limit(400);

        $rashi = $data['rashi'] === 'auto' ? null : $data['rashi'];
        $topic = $data['topic'] === 'auto' ? null : $data['topic'];
        $count = $rashi && $topic ? 1 : (int) ($data['count'] ?? 1);
        $langs = $data['language'] === 'both' ? ['hindi', 'gujarati'] : [$data['language']];
        $made = array_merge(AskedQuestion::recentFor(auth()->id(), RashiYog::TOPIC, 400), $data['skip'] ?? []);

        // Dono bhasha me wahi jodi (Hindi + Gujarati ek hi rashi × topic) — Hindi ke hisaab se chuno
        $pairs = RashiYog::nextPairs($langs[0], $count, $made, $rashi, $topic);
        $scripts = [];
        $errors = [];
        foreach ($pairs as [$r, $t]) {
            foreach ($langs as $l) {
                try {
                    $scripts[] = $ai->forPair($r, $t, $l);
                } catch (\Throwable $e) {
                    $errors[] = RashiYog::RASHIS[$r][0] . ' · ' . RashiYog::TOPICS[$t][0] . " ({$l}): " . $e->getMessage();
                }
            }
        }
        if (! $scripts) {
            return response()->json(['ok' => false, 'error' => implode(' | ', $errors) ?: 'Script nahi bani.'], 422);
        }

        return response()->json(['ok' => true, 'scripts' => $scripts, 'errors' => $errors]);
    }

    /** Poori narration ek WAV me (rashifal wali garam, saaf awaaz). */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'rashifal');
    }

    /** Browser ki video + awaaz → Reels MP4, us bhasha ki "Rashi Yog" collection me card. */
    public function save(Request $request)
    {
        $data = $request->validate([
            'video'    => ['required', 'file', 'max:204800'], // 200 MB
            'cover'    => ['required', 'string', 'max:8000000'],
            'duration' => ['required', 'numeric', 'between:4,180'],
            'audio'    => ['nullable', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'audio_at' => ['nullable', 'numeric', 'between:0,10'],
            'language' => ['required', Rule::in(array_keys(RashiYog::LANGUAGES))],
            'rashi'    => ['required', Rule::in(array_keys(RashiYog::RASHIS))],
            'topic'    => ['required', Rule::in(array_keys(RashiYog::TOPICS))],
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
        $hash = substr(sha1($data['rashi'] . '|' . $data['topic'] . '|' . $lang), 0, 12);
        $base = PrebuiltReel::PREFIX . "yog-{$hash}-" . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $tracks = empty($data['audio']) ? [] : [[
                'path' => $disk->path($data['audio']), 'at' => (float) ($data['audio_at'] ?? 0), 'gain' => 1.0, 'voice' => true,
            ]];
            $this->muxTimeline($request->file('video')->getRealPath(), $disk->path($mp4), (float) $data['duration'], $tracks, [],
                ReelMusic::path($userId, 'ig_reel_music'));
            $rashiEn = RashiYog::RASHIS[$data['rashi']][0] ?? $data['rashi'];
            $topicEn = RashiYog::TOPICS[$data['topic']][0] ?? $data['topic'];
            $coverProvider = app(\App\Services\ImageService::class)->saveAiReelCover(
                $jpg,
                "{$rashiEn} Rashi {$topicEn} 2027",
                $data['title'] . ' ' . $data['text'],
                $userId,
                $cover['binary'],
                'rashi_yog',
            );

            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => RashiYog::TYPE, 'language' => $lang],
                ['title' => RashiYog::title($lang), 'category' => 'Rashi Yog 2027', 'status' => 'published', 'tts_mode' => 'voice']
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => RashiYog::title($lang)]);

            // Wahi rashi × topic dobara bana to purani (jo kahin post nahi hui) hata do
            foreach ($part->cards()->where('image_path', 'like', PrebuiltReel::PREFIX . "yog-{$hash}-%")->get() as $old) {
                if (! $old->isPosted() && ! $old->isYtPosted() && ! $old->isFbPosted()) {
                    $this->instagram->deleteMediaFiles($old);
                    $old->delete();
                }
            }

            $latin = RashiYog::RASHIS[$data['rashi']][0];
            $line = trim((string) ($data['caption'] ?? '')) ?: trim($data['title']);
            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => trim($data['text']),
                'ig_caption' => mb_substr($line, 0, 140) . "\n\n"
                    . ($lang === 'gujarati' ? '👉 તમારી રાશિ કોમેન્ટમાં લખો અને પરિવારને Share કરો 🙏' : '👉 अपनी राशि कमेंट में लिखो और परिवार को Share करो 🙏')
                    . "\n" . ($lang === 'gujarati' ? '(જ્યોતિષીય માન્યતા પર આધારિત)' : '(ज्योतिषीय मान्यता पर आधारित)')
                    . "\n\n" . RashiYog::HASHTAGS . ' #' . Str::lower($latin) . 'rashi #' . Str::lower($latin) . '2027',
            ]);

            AskedQuestion::remember($userId, RashiYog::TOPIC, $lang, RashiYog::doneKey($data['rashi'], $data['topic'], $lang));

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.rashi_yog.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function show(Story $story)
    {
        abort_unless($story->type === RashiYog::TYPE, 404);
        $this->authorize('view', $story);

        $story->load('parts.cards');
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        return view('admin.rashi_yog.show', compact('story', 'cards'));
    }

    public function destroy(Story $story)
    {
        abort_unless($story->type === RashiYog::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            foreach ($part->cards as $card) {
                $this->instagram->deleteMediaFiles($card);
            }
        }
        $story->delete();

        return redirect()->route('admin.rashi_yog.index')->with('success', 'Collection delete ho gayi.');
    }
}
