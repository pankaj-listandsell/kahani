<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\AskedQuestion;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
use App\Services\KhaasDinAiService;
use App\Services\ReelMusic;
use App\Support\KhaasDin;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * 📅 Khaas Din Video — grah ka gochar / vakri / margi, grahan, sankranti, vrat-tyohar: har din ki apni animated video
 * (apna rang, chitra, background). Hindi aur Gujarati (alag collection).
 *
 *  1. generate → din ({@see KhaasDin}, pakki taarikh) → AI script
 *  2. voice    → poori narration ek WAV
 *  3. browser animation ko MP4 me encode karta hai (resources/views/admin/khaas_din/_engine.blade.php)
 *  4. save     → cards/vp-din-YYYYMMDD-….mp4 → auto-post din se 3 din pehle se din tak sabse pehle ({@see KhaasDin::pickDue})
 */
class KhaasDinController extends Controller
{
    use BuildsVoiceReels;

    public function __construct(private InstagramService $instagram)
    {
    }

    public function index()
    {
        $collections = Story::where('user_id', auth()->id())->where('type', KhaasDin::TYPE)
            ->withCount('cards')->orderBy('language')->get();
        $made = array_unique(AskedQuestion::recentFor(auth()->id(), KhaasDin::TOPIC, 600));

        $rows = [];
        foreach (array_slice(KhaasDin::upcoming(), 0, 40) as $e) {
            [$theme, $icon] = KhaasDin::look($e);
            $rows[] = [
                'id'      => $e['id'],
                'date'    => Carbon::parse($e['date'])->format('d M Y'),
                'days'    => (int) now()->startOfDay()->diffInDays(Carbon::parse($e['date']), false),
                'name'    => KhaasDin::name($e, 'hindi'),
                'kind'    => $e['kind'],
                'warn'    => $e['confidence'] !== 'verified',
                'hindi'   => in_array(KhaasDin::doneKey($e['id'], 'hindi'), $made, true),
                'gujarati'=> in_array(KhaasDin::doneKey($e['id'], 'gujarati'), $made, true),
            ];
        }

        $upcoming30 = KhaasDin::upcomingWindow(30);
        $pending30 = [];
        $done30 = 0;
        foreach ($upcoming30 as $e30) {
            $hasHi = in_array(KhaasDin::doneKey($e30['id'], 'hindi'), $made, true);
            $hasGu = in_array(KhaasDin::doneKey($e30['id'], 'gujarati'), $made, true);
            if ($hasHi && $hasGu) {
                $done30++;
            } else {
                $pending30[] = $e30['id'];
            }
        }
        $window30 = [
            'total'      => count($upcoming30),
            'done'       => $done30,
            'pendingIds' => $pending30,
        ];

        return view('admin.khaas_din.index', [
            'collections' => $collections,
            'rows'        => $rows,
            'lead'        => KhaasDin::LEAD_DAYS,
            'window30'    => $window30,
        ]);
    }

    /** Script(s): har chune din × har bhasha ke liye ek. */
    public function generate(Request $request, KhaasDinAiService $ai)
    {
        $data = $request->validate([
            'ids'      => ['required', 'array', 'min:1', 'max:15'],
            'ids.*'    => ['string', 'max:80'],
            'language' => ['required', Rule::in(['hindi', 'gujarati', 'both'])],
        ]);
        @set_time_limit(400);

        $langs = $data['language'] === 'both' ? ['hindi', 'gujarati'] : [$data['language']];
        $scripts = [];
        $errors = [];
        foreach (array_unique($data['ids']) as $id) {
            if (! KhaasDin::find($id)) {
                $errors[] = "{$id}: list me nahi";
                continue;
            }
            foreach ($langs as $l) {
                try {
                    $scripts[] = $ai->forEvent($id, $l);
                } catch (\Throwable $e) {
                    $errors[] = KhaasDin::name(KhaasDin::find($id), 'hindi') . " ({$l}): " . $e->getMessage();
                }
            }
        }
        if (! $scripts) {
            return response()->json(['ok' => false, 'error' => implode(' | ', $errors) ?: 'Script nahi bani.'], 422);
        }

        return response()->json(['ok' => true, 'scripts' => $scripts, 'errors' => $errors]);
    }

    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'rashifal');
    }

    /** Browser ki video + awaaz → Reels MP4, us bhasha ki "Khaas Din" collection me card. */
    public function save(Request $request)
    {
        $data = $request->validate([
            'video'    => ['required', 'file', 'max:204800'],
            'cover'    => ['required', 'string', 'max:8000000'],
            'duration' => ['required', 'numeric', 'between:4,180'],
            'audio'    => ['nullable', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'audio_at' => ['nullable', 'numeric', 'between:0,10'],
            'whooshes' => ['nullable', 'array', 'max:12'],
            'whooshes.*' => ['numeric', 'between:0,180'],
            'language' => ['required', Rule::in(array_keys(KhaasDin::LANGUAGES))],
            'event'    => ['required', 'string', 'max:80'],
            'title'    => ['required', 'string', 'max:160'],
            'text'     => ['required', 'string', 'max:3000'],
            'caption'  => ['nullable', 'string', 'max:300'],
        ]);
        @set_time_limit(900);

        $e = KhaasDin::find($data['event']);
        if (! $e) {
            return response()->json(['ok' => false, 'error' => 'Ye din list me nahi hai.'], 422);
        }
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
        $hash = substr(sha1($e['id'] . '|' . $lang), 0, 12);
        $stem = KhaasDin::fileStem($e['date'], $hash);
        $base = $stem . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        try {
            $tracks = empty($data['audio']) ? [] : [[
                'path' => $disk->path($data['audio']), 'at' => (float) ($data['audio_at'] ?? 0), 'gain' => 1.0, 'voice' => true,
            ]];
            $synth = [];
            foreach (array_slice((array) ($data['whooshes'] ?? []), 0, 8) as $at) {
                $synth[] = ['kind' => 'whoosh', 'at' => (float) $at];
            }
            $this->muxTimeline($request->file('video')->getRealPath(), $disk->path($mp4), (float) $data['duration'], $tracks, $synth,
                ReelMusic::path($userId, 'ig_reel_music'));
            $coverProvider = app(\App\Services\ImageService::class)->saveVideoFrameCover(
                $jpg,
                $mp4,
                $cover['binary'],
                1.0,
            );

            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => KhaasDin::TYPE, 'language' => $lang],
                ['title' => KhaasDin::title($lang), 'category' => 'Khaas Din', 'status' => 'published', 'tts_mode' => 'voice']
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => KhaasDin::title($lang)]);

            // Wahi din dobara bana to purani (jo kahin post nahi hui) hata do
            foreach ($part->cards()->where('image_path', 'like', $stem . '%')->get() as $old) {
                if (! $old->isPosted() && ! $old->isYtPosted() && ! $old->isFbPosted()) {
                    $this->instagram->deleteMediaFiles($old);
                    $old->delete();
                }
            }

            $guj = $lang === 'gujarati';
            $line = trim((string) ($data['caption'] ?? '')) ?: trim($data['title']);
            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => trim($data['text']),
                'ig_caption' => mb_substr($line, 0, 150) . "\n\n"
                    . '📅 ' . KhaasDin::dateLabel($e['date'], $lang) . ' ' . Carbon::parse($e['date'])->year . ' · ' . KhaasDin::name($e, $lang) . "\n"
                    . ($guj ? '📌 વીડિયો સેવ કરો અને પરિવારને Share કરો 🙏' : '📌 वीडियो सेव करें और परिवार को Share करें 🙏')
                    . "\n" . ($guj ? '(જ્યોતિષીય માન્યતા પર આધારિત)' : '(ज्योतिषीय मान्यता पर आधारित)')
                    . "\n\n" . KhaasDin::HASHTAGS,
            ]);

            AskedQuestion::remember($userId, KhaasDin::TOPIC, $lang, KhaasDin::doneKey($e['id'], $lang));

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.khaas_din.show', $story),
            ]);
        } catch (\Throwable $ex) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $ex->getMessage()], 500);
        }
    }

    public function show(Story $story)
    {
        abort_unless($story->type === KhaasDin::TYPE, 404);
        $this->authorize('view', $story);

        $story->load('parts.cards');
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        return view('admin.khaas_din.show', compact('story', 'cards'));
    }

    public function destroy(Story $story)
    {
        abort_unless($story->type === KhaasDin::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            foreach ($part->cards as $card) {
                $this->instagram->deleteMediaFiles($card);
            }
        }
        $story->delete();

        return redirect()->route('admin.khaas_din.index')->with('success', 'Collection delete ho gayi.');
    }
}
