<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\ReelMusic;
use App\Support\PrebuiltReel;
use App\Http\Controllers\Controller;
use App\Models\Part;
use App\Models\Story;
use App\Services\FacebookService;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
use App\Services\ViralStudioAiService;
use App\Services\YoutubeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🔯 Aaj nu Rashifal — ek din ke 12 rashi cards. Story.category me din ('Y-m-d') rehta hai;
 * auto-post (Story::nextRashifalCard) inhe sirf usi din, Mesh→Meen kram me post karta hai.
 */
class RashifalController extends Controller
{
    use BuildsVoiceReels; // muxTimeline / decodeDataUrl (animated rashi video)

    /** AI ka poora data (score, ank, rang, upay…) — ek rashi ki video baad me dobara banane ke liye. */
    private static function itemsFile(Story $story): string
    {
        return "rashifal/{$story->id}.json";
    }

    private static function readItems(Story $story): array
    {
        $disk = Storage::disk('local');
        $file = self::itemsFile($story);

        return $disk->exists($file) ? (json_decode((string) $disk->get($file), true) ?: []) : [];
    }

    private static function isPostedAnywhere(PartCard $card): bool
    {
        return $card->isPosted() || $card->isFbPosted() || $card->isYtPosted();
    }

    /** ?remake={card} → is ek card ki animated video ka data (page khulte hi banana shuru karta hai). */
    private function remakePayload(int $cardId): ?array
    {
        $card = PartCard::with('part.story')->find($cardId);
        $story = $card?->part?->story;
        if (! $story || $story->type !== 'rashifal') {
            return null;
        }
        $this->authorize('update', $story);
        $saved = self::readItems($story);
        $item = $saved['items'][$card->sort_order] ?? null;
        $back = route('admin.rashifal.show', $story);
        if (! $item || self::isPostedAnywhere($card)) {
            return ['error' => $item ? 'Ye card post ho chuka hai — video nahi badal sakte.' : 'Is purane card ka data save nahi hai — video dobara nahi ban sakti.', 'back' => $back];
        }

        return [
            'card'     => $card->id,
            'order'    => $card->sort_order,
            'item'     => $item,
            'date'     => $story->category,
            'language' => $story->language,
            'festival' => $saved['festival'] ?? '',
            'panchang' => $saved['panchang'] ?? null,
            'back'     => $back,
        ];
    }

    public function index(Request $request)
    {
        $query = Story::withCount('parts')->whereIn('type', ['rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video'])->orderByDesc('category')->latest();

        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        // 🎬 Saptahik videos — pichhle 2 hafte + aage ke sab (naya pehle), har ek ka YouTube status
        $weeks = Story::where('type', 'rashifal_week')->where('user_id', auth()->id())
            ->where('category', '>=', now()->startOfWeek(Carbon::MONDAY)->subWeeks(2)->toDateString())
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderByDesc('category')->latest('id')->get()
            ->unique('category')->values();

        return view('admin.rashifal.index', [
            'collections'  => $query->get(),
            'weeks'        => $weeks,
            'remake'       => $request->filled('remake') ? $this->remakePayload((int) $request->query('remake')) : null,
            'advanceFrom'  => (string) Setting::getFor(auth()->id(), Story::RASHI_ADVANCE_KEY, ''),
        ]);
    }

    /** ⏰ Agle din ka rashifal aaj kis samay se post ho ("HH:MM"; khaali = sirf usi din, pehle jaisa). */
    public function advance(Request $request)
    {
        $data = $request->validate(['from' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/']]);
        Setting::putFor(auth()->id(), Story::RASHI_ADVANCE_KEY, (string) ($data['from'] ?? ''));

        return response()->json(['ok' => true, 'from' => (string) ($data['from'] ?? '')]);
    }

    public function show(Story $story)
    {
        abort_unless(in_array($story->type, ['rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video'], true), 404);
        $this->authorize('view', $story);

        $story->load(['parts.cards']);
        $cards = $story->parts->flatMap->cards->values();

        // Jin cards ki video (dobara) ban sakti hai: data save hai aur abhi kahin post nahi hue
        $items = $story->type === 'rashifal' ? (self::readItems($story)['items'] ?? []) : [];
        $remakeIds = $cards->filter(fn ($c) => isset($items[$c->sort_order]) && ! self::isPostedAnywhere($c))->pluck('id')->all();

        return view('admin.rashifal.show', compact('story', 'cards', 'remakeIds'));
    }

    public function destroy(Story $story, InstagramService $instagram)
    {
        abort_unless(in_array($story->type, ['rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video'], true), 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            if ($part->image_path) {
                Storage::disk('public')->delete($part->image_path);
            }
            foreach ($part->cards as $card) {
                $instagram->deleteMediaFiles($card);
            }
            Storage::disk('public')->delete(['yt/part-' . $part->id . '.mp4', 'yt/week-' . $part->id . '.mp4', 'yt/week-' . $part->id . '.json']);
        }

        Storage::disk('local')->delete(self::itemsFile($story));
        $story->delete();

        return redirect()->route('admin.rashifal.index')->with('success', 'Rashifal delete ho gaya.');
    }

    public function generate(Request $request, ViralStudioAiService $ai)
    {
        $data = $request->validate([
            'date'          => ['required', 'date_format:Y-m-d'],
            'language'      => ['required', 'in:gujarati,hindi,hinglish'],
            'skip_existing' => ['nullable', 'boolean'],
            // 🪔 Festival theme (khaali = roz wala)
            // auto = tarikh se tyohar khud pehchano (panchang ke ganit se)
            'festival'      => ['nullable', 'in:auto,' . implode(',', array_keys(ViralStudioAiService::RASHIFAL_FESTIVALS))],
        ]);

        try {
            $exists = Story::where('type', 'rashifal')
                ->where('user_id', auth()->id())
                ->where('category', $data['date'])
                ->exists();

            // "7 din" button: jo din pehle se save hai uska AI call bachao
            if ($exists && ($data['skip_existing'] ?? false)) {
                return response()->json(['ok' => true, 'skipped' => true, 'items' => [], 'exists' => true]);
            }

            $festival = (string) ($data['festival'] ?? '');
            if ($festival === 'auto') {
                $festival = app(\App\Services\PanchangService::class)->festival($data['date']);
            }

            $panchang = $this->panchangFor($data['date'], $data['language']);
            $items = $ai->generateRashifal($data['date'], $data['language'], $festival, $panchang['chandra']);

            return response()->json(['ok' => true, 'items' => $items, 'exists' => $exists, 'festival' => $festival, 'panchang' => $panchang]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Card ke liye ganit wala data (Gujarat / Ahmedabad): Chandra kis rashi me (suryoday par),
     * tithi + nakshatra ki line, din ka shubh choghadiya aur Rahu kaal.
     */
    protected function panchangFor(string $date, string $language): array
    {
        $p     = app(\App\Services\PanchangService::class);
        $hindi = $language === 'hindi';
        $astro = $p->astro($date, 'ahmedabad', $hindi ? 'hindi' : 'gujarati');
        $times = $p->compute($date);

        $good  = collect($times['day'])->where('good', 1);
        $shubh = $good->first(fn ($s) => $s['from'] >= '08:00') ?? $good->first();

        // Hinglish card Latin me hai — tithi/nakshatra ke naam Gujarati/Hindi lipi me hi milte hain, isliye line nahi
        $tithi = '';
        if ($language !== 'hinglish') {
            $paksha = $astro['paksha'] === 'sud' ? ($hindi ? 'शुक्ल' : 'સુદ') : ($hindi ? 'कृष्ण' : 'વદ');
            $tithi  = "{$astro['maas']} {$paksha} {$astro['tithi_name']} • {$astro['nakshatra_name']} " . ($hindi ? 'नक्षत्र' : 'નક્ષત્ર');
        }

        return [
            'chandra' => $astro['chandra_idx'],
            'tithi'   => $tithi,
            'shubh'   => $shubh,
            'rahu'    => $times['rahu'],
            // Shorts ka Poonam/Amas theme
            'moon'    => $astro['is_poonam'] ? 'poonam' : ($astro['is_amas'] ? 'amas' : ''),
        ];
    }

    /** Is tarikh ka tyohar (dropdown me dikhane ke liye). */
    public function festival(Request $request)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        return response()->json(['ok' => true, 'festival' => app(\App\Services\PanchangService::class)->festival($data['date'])]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'date'            => ['required', 'date_format:Y-m-d'],
            'language'        => ['nullable', 'in:hindi,gujarati,hinglish'],
            'cards'           => ['required', 'array', 'min:1', 'max:13'],
            'cards.*.order'   => ['required', 'integer', 'min:1'],
            'cards.*.text'    => ['required', 'string'],
            'cards.*.caption' => ['nullable', 'string', 'max:2200'], // Instagram caption limit
            'cards.*.hashtags'=> ['nullable', 'string', 'max:2000'],
            'cards.*.image'   => ['required', 'string'],
            'cards.*.item'    => ['nullable', 'array'],            // AI ka poora data — video dobara banane ke liye
            'festival'        => ['nullable', 'string', 'max:60'],
            'panchang'        => ['nullable', 'array'],
            'best'            => ['nullable', 'array', 'max:12'],   // 🍀 din ki best 6 (card order) — FB + YouTube ke liye
            'best.*'          => ['integer', 'between:1,13'],
        ]);

        try {
            $cardsInput = $data['cards'];
            $best = array_map('intval', $data['best'] ?? []);

            $story = Story::create([
                'user_id'  => auth()->id(),
                'title'    => 'Rashifal — ' . Carbon::parse($data['date'])->format('d M Y'),
                'type'     => 'rashifal',
                'category' => $data['date'],
                // Instagram par 12; Facebook + YouTube par yahi video, sirf din ki best 6 (baaki 'skipped')
                'platforms' => ['instagram', 'facebook', 'youtube'],
                'language' => $data['language'] ?? 'gujarati',
                'status'   => 'published',
                'tts_mode' => 'music', // naye cards: Reel Audio pehle se "Music only" (page par badal sakte ho)
            ]);
            $part = $story->parts()->create(['sort_order' => 1, 'body' => $cardsInput[0]['text'] ?? 'Rashifal']);

            $ids = [];
            foreach ($cardsInput as $cardItem) {
                $decoded = $this->decodeDataUrl($cardItem['image']);
                if (! $decoded) continue;

                $path = 'cards/' . Str::uuid() . '.' . $decoded['ext'];
                Storage::disk('public')->put($path, $decoded['binary']);

                $tags = trim((string) ($cardItem['hashtags'] ?? ''));
                $caption = trim(($cardItem['caption'] ?? '') . ($tags !== '' ? "\n\n" . $tags : ''));

                $ids[$cardItem['order']] = $part->cards()->create([
                    'sort_order' => $cardItem['order'],
                    'image_path' => $path,
                    'text'       => $cardItem['text'],
                    'ig_caption' => $caption !== '' ? $caption : null,
                ] + ($best && ! in_array((int) $cardItem['order'], $best, true)
                    ? ['fb_status' => PartCard::SKIPPED, 'yt_status' => PartCard::SKIPPED]
                    : []))->id;
            }

            $saveItems = collect($cardsInput)->filter(fn ($c) => ! empty($c['item']))->mapWithKeys(fn ($c) => [(int) $c['order'] => $c['item']])->all();
            if ($saveItems) {
                Storage::disk('local')->put(self::itemsFile($story), json_encode([
                    'festival' => $data['festival'] ?? '',
                    'panchang' => $data['panchang'] ?? null,
                    'items'    => $saveItems,
                ], JSON_UNESCAPED_UNICODE));
            }

            return response()->json([
                'ok'         => true,
                'collection' => $story->id,
                'cards'      => $ids, // order (1-12) => card id — animated video isi se judti hai
                'redirect'   => route('admin.rashifal.show', $story),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * 📺 YouTube-only Rashifal Shorts — ek din ke parts: 1 theme (13 me se) + 12 ek-rashi (view banata hai).
     * Har part ke frames (intro + rashi + Like/Share/Subscribe) ek Short bante hain.
     * Us din ke purane Shorts (jo abhi upload nahi hue) badal diye jaate hain.
     */
    public function saveShort(Request $request, InstagramService $instagram)
    {
        $data = $request->validate([
            'date'                  => ['required', 'date_format:Y-m-d'],
            'language'              => ['nullable', 'in:hindi,gujarati,hinglish'],
            'parts'                 => ['required', 'array', 'min:1', 'max:13'], // 1 theme + 12 ek-rashi
            'parts.*.kind'          => ['required', 'in:' . implode(',', array_keys(Story::RASHI_SHORT_LABELS))],
            'parts.*.caption'       => ['nullable', 'string', 'max:5000'],
            'parts.*.frames'        => ['required', 'array', 'min:2', 'max:16'],
            'parts.*.frames.*.text' => ['required', 'string'],
            'parts.*.frames.*.image'=> ['required', 'string'],
        ]);

        try {
            $old = Story::where('type', 'rashifal_short')->where('user_id', auth()->id())
                ->where('category', $data['date'])->with('parts.cards')->get();
            foreach ($old as $s) {
                if ($s->parts->flatMap->cards->contains(fn ($c) => $c->yt_status === 'posted')) {
                    return response()->json(['ok' => true, 'skipped' => true]); // pehle hi upload ho chuka — mat chhedo
                }
                foreach ($s->parts as $part) {
                    foreach ($part->cards as $card) {
                        $instagram->deleteMediaFiles($card);
                    }
                    Storage::disk('public')->delete('yt/part-' . $part->id . '.mp4');
                }
                $s->delete();
            }

            $story = Story::create([
                'user_id'   => auth()->id(),
                'title'     => 'Rashifal Shorts — ' . Carbon::parse($data['date'])->format('d M Y'),
                'type'      => 'rashifal_short',
                'category'  => $data['date'],
                'language'  => $data['language'] ?? 'gujarati',
                'status'    => 'published',
                'platforms' => ['youtube'],
                'tts_mode'  => 'music',
            ]);

            foreach (array_values($data['parts']) as $pi => $p) {
                $part = $story->parts()->create(['sort_order' => $pi + 1, 'body' => 'short:' . $p['kind']]);
                foreach (array_values($p['frames']) as $i => $frame) {
                    $decoded = $this->decodeDataUrl($frame['image']);
                    if (! $decoded) continue;

                    $path = 'cards/' . Str::uuid() . '.' . $decoded['ext'];
                    Storage::disk('public')->put($path, $decoded['binary']);
                    $part->cards()->create([
                        'sort_order' => $i + 1,
                        'image_path' => $path,
                        'text'       => $frame['text'],
                        // Pehle frame par YouTube title + description (buildTitle/buildDescription isi se)
                        'yt_caption' => $i === 0 ? ($p['caption'] ?? null) : null,
                    ]);
                }
            }

            return response()->json(['ok' => true, 'story' => $story->id]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * 🎬 Saptahik rashifal (YouTube ka lamba video) — AI se us hafte (Somvar–Ravivar) ka 12 rashi ka bhavishya.
     * Frames browser me bante hain (16:9), phir saveWeek().
     */
    public function generateWeek(Request $request, ViralStudioAiService $ai)
    {
        $data = $request->validate([
            'date'     => ['required', 'date_format:Y-m-d'],
            'language' => ['required', 'in:gujarati,hindi,hinglish'],
        ]);

        try {
            $monday = Carbon::parse($data['date'])->startOfWeek(Carbon::MONDAY);
            $exists = Story::where('type', 'rashifal_week')->where('user_id', auth()->id())
                ->where('category', $monday->toDateString())->exists();

            $items = $ai->generateWeeklyRashifal($monday->toDateString(), $data['language']);

            // Is hafte koi tyohar? (video ka "special" hissa us tyohar ka banta hai)
            $festival = '';
            $panchang = app(\App\Services\PanchangService::class);
            for ($d = 0; $d < 7 && $festival === ''; $d++) {
                $festival = $panchang->festival($monday->copy()->addDays($d)->toDateString());
            }

            return response()->json([
                'ok'         => true,
                'items'      => $items,
                'week_start' => $monday->toDateString(),
                'week_end'   => $monday->copy()->addDays(6)->toDateString(),
                'festival'   => $festival,
                'exists'     => $exists,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Saptahik video ke liye voice-over + har scene ka exact timing (1 saath poora MP4 banane se pehle).
     */
    public function weekVoice(Request $request, YoutubeService $youtube)
    {
        $data = $request->validate([
            'language' => ['required', 'in:hindi,gujarati,hinglish'],
            'audio'    => ['required', 'in:music,voice_music'],
            'texts'    => ['required', 'array', 'min:3', 'max:20'],
            'texts.*'  => ['required', 'string'],
            'group'    => ['nullable', 'integer', 'between:0,20'],   // sirf ye tukda banao (cache) — plan baad me
        ]);
        @set_time_limit(300);

        try {
            $uid = auth()->id();
            $youtube->forUser($uid)->withAudioMode($data['audio']);
            if (isset($data['group'])) {
                return response()->json(['ok' => true]
                    + $youtube->prepareWeekVoiceGroup(array_values($data['texts']), (int) $data['group'], $data['language'], $uid));
            }
            $plan = $youtube->buildWeekVoicePlan(
                array_values($data['texts']),
                $data['language'],
                $data['audio'],
                $uid
            );

            if ($data['audio'] !== 'music' && empty($plan['with_voice'])) {
                $why = trim((string) ($plan['voice_error'] ?? ''));
                return response()->json([
                    'ok'    => false,
                    'error' => '🎙 AI Voice tayyar nahi ho paayi' . ($why !== '' ? ': ' . $why : '') . ' — bina awaaz video nahi banaya gaya. Settings me TTS check karo ya "Sirf music" chuno.',
                ], 422);
            }

            return response()->json(['ok' => true, ...$plan]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Saptahik / Daily Full 16:9 video save:
     * mode = 'week' (rashifal_week, category = Somvar) ya mode = 'daily' (rashifal_daily_video, category = Y-m-d).
     * Browser poora 16:9 video ek saath encode karke bhejta hai (`video`) → server fast `-c:v copy` se
     * awaaz + SFX + optional music jod kar seedha `yt/week-{part}.mp4` tayyar kar deta hai.
     */
    public function saveWeek(Request $request, InstagramService $instagram, YoutubeService $youtube)
    {
        $data = $request->validate([
            'mode'            => ['nullable', 'in:week,daily'],
            'week_start'      => ['required', 'date_format:Y-m-d'],
            'language'        => ['nullable', 'in:hindi,gujarati,hinglish'],
            'audio'           => ['nullable', 'in:music,voice_music'],
            'caption'         => ['required', 'string', 'max:4500'],
            'chapter_head'    => ['nullable', 'string', 'max:120'],
            'thumbnail'       => ['required', 'string'],
            'frames'          => ['required', 'array', 'min:3', 'max:20'],
            'frames.*.text'   => ['required', 'string'],
            'frames.*.label'  => ['nullable', 'string', 'max:80'],
            'frames.*.image'  => ['required', 'string'],
            'video'           => ['nullable', 'file', 'max:512000'],
            'durations'       => ['nullable', 'string'],
            'voices'          => ['nullable', 'string'],
            'with_voice'      => ['nullable'],
            'clips'           => ['nullable', 'array'],
            'clips.*'         => ['nullable', 'file', 'max:51200'],
        ]);
        if ($request->hasFile('video') && ($data['audio'] ?? 'voice_music') !== 'music') {
            $voicesIn = json_decode((string) ($data['voices'] ?? '[]'), true);
            $hasVoices = is_array($voicesIn) && $voicesIn !== [] && ($data['with_voice'] ?? '1') !== '0';
            if (! $hasVoices) {
                return response()->json([
                    'ok'    => false,
                    'error' => 'AI Voice files missing hain — bina awaaz YouTube MP4 save nahi hoga.',
                ], 422);
            }
        }

        @set_time_limit(900);

        $isDaily = ($data['mode'] ?? 'week') === 'daily';
        $storyType = $isDaily ? 'rashifal_daily_video' : 'rashifal_week';
        $createdStory = null;
        try {
            $category = $isDaily
                ? Carbon::parse($data['week_start'])->toDateString()
                : Carbon::parse($data['week_start'])->startOfWeek(Carbon::MONDAY)->toDateString();

            $findOld = fn (?int $exceptId = null) => Story::where('type', $storyType)->where('user_id', auth()->id())
                ->where('category', $category)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
                ->with('parts.cards')->get();
            $lockedMsg = function ($stories) use ($isDaily) {
                $statuses = $stories->flatMap->parts->flatMap->cards->pluck('yt_status');
                $what = $isDaily ? 'Is din ka full video' : 'Is hafte ka video';

                return $statuses->contains('posted') ? "{$what} pehle hi YouTube par upload ho chuka hai — badla nahi."
                    : ($statuses->contains('posting') ? "{$what} abhi YouTube par upload ho raha hai — badla nahi." : null);
            };
            if ($msg = $lockedMsg($findOld())) {
                return response()->json(['ok' => false, 'error' => $msg], 422);
            }

            $thumb = $this->decodeDataUrl($data['thumbnail']);
            if (! $thumb) {
                throw new \RuntimeException('Thumbnail sahi nahi aaya.');
            }
            $thumbPath = 'cards/' . Str::uuid() . '.' . $thumb['ext'];
            Storage::disk('public')->put($thumbPath, $thumb['binary']);

            $title = $isDaily
                ? 'Daily Rashifal Video — ' . Carbon::parse($category)->format('d M Y')
                : 'Saptahik Rashifal — ' . Carbon::parse($category)->format('d M') . ' – ' . Carbon::parse($category)->addDays(6)->format('d M Y');

            $story = Story::create([
                'user_id'   => auth()->id(),
                'title'     => $title,
                'type'      => $storyType,
                'category'  => $category,
                'language'  => $data['language'] ?? 'gujarati',
                'status'    => 'draft', // video poora ban jaye tab 'published' — cron adhoora na utha le
                'platforms' => $isDaily ? ['youtube', 'facebook'] : ['youtube'],
                'tts_mode'  => $data['audio'] ?? 'voice_music',
            ]);
            $createdStory = $story;

            $frames = array_values($data['frames']);
            $part = $story->parts()->create([
                'sort_order' => 1,
                'image_path' => $thumbPath,
                'body'       => json_encode([
                    'kind'     => $isDaily ? 'daily' : 'week',
                    'head'     => $data['chapter_head'] ?? '',
                    'chapters' => array_map(fn ($f) => filled($f['label'] ?? null) ? $f['label'] : null, $frames),
                ], JSON_UNESCAPED_UNICODE),
            ]);

            $clips = $request->file('clips', []);
            foreach ($frames as $i => $frame) {
                $decoded = $this->decodeDataUrl($frame['image']);
                if (! $decoded) {
                    throw new \RuntimeException('Frame ' . ($i + 1) . ' ki image sahi nahi aayi.');
                }
                $uuid = (string) Str::uuid();
                $clip = $clips[$i] ?? null;
                $hasClip = $clip && $clip->isValid();
                $path = $hasClip
                    ? \App\Support\PrebuiltReel::PREFIX . 'wk-' . $uuid . '.' . $decoded['ext']
                    : 'cards/' . $uuid . '.' . $decoded['ext'];
                Storage::disk('public')->put($path, $decoded['binary']);

                if ($hasClip) {
                    $animRel = \App\Support\PrebuiltReel::siblingMp4($path);
                    if ($animRel) {
                        Storage::disk('public')->putFileAs(dirname($animRel), $clip, basename($animRel));
                    }
                }

                $part->cards()->create([
                    'sort_order' => $i + 1,
                    'image_path' => $path,
                    'text'       => $frame['text'],
                    'yt_caption' => $i === 0 ? $data['caption'] : null, // title + description ([CHAPTERS] upload par bharta hai)
                ]);
            }

            $videoUrl = null;
            if ($request->hasFile('video') && $request->file('video')->isValid()) {
                $disk = Storage::disk('public');
                $disk->makeDirectory('yt');
                $mp4 = 'yt/week-' . $part->id . '.mp4';
                $tmpOut = 'yt/week-' . $part->id . '-mux-' . Str::lower(Str::random(6)) . '.mp4';

                $durs = json_decode((string) ($data['durations'] ?? '[]'), true);
                if (! is_array($durs) || count($durs) !== count($frames)) {
                    throw new \RuntimeException('Video timing data sahi nahi aaya.');
                }
                $durs = array_map(fn ($d) => max(5.0, (float) $d), $durs);
                $starts = [];
                $acc = 0.0;
                foreach ($durs as $d) {
                    $starts[] = round($acc, 3);
                    $acc += $d;
                }
                $voices = json_decode((string) ($data['voices'] ?? '[]'), true);
                $voices = is_array($voices) ? $voices : [];
                $withVoice = ! empty($voices) && ($data['with_voice'] ?? '1') !== '0';

                if (($data['audio'] ?? 'voice_music') !== 'music' && ! $withVoice) {
                    throw new \RuntimeException('AI Voice files missing hain — bina awaaz YouTube MP4 save nahi hoga.');
                }

                $uid = auth()->id();
                $music = ReelMusic::path($uid, 'yt_music');
                $withSfx = (string) Setting::getFor($uid, 'quiz_sfx_enabled', '1') !== '0';

                try {
                    $youtube->forUser($uid)->muxWeekAudio(
                        $request->file('video')->getRealPath(),
                        $disk->path($tmpOut),
                        $acc,
                        $voices,
                        $starts,
                        $music,
                        $withVoice,
                        array_slice($starts, 1),
                        $withSfx
                    );
                    $disk->delete($mp4);
                    if (! @rename($disk->path($tmpOut), $disk->path($mp4))) {
                        throw new \RuntimeException('Final MP4 save nahi ho paaya.');
                    }
                    $disk->put('yt/week-' . $part->id . '.json', json_encode([
                        'durations' => $durs,
                        'voice'     => $withVoice,
                        'prebuilt'  => true,
                        'source'    => 'browser',
                    ]));
                    $videoUrl = asset('storage/' . $mp4) . '?v=' . time();
                } finally {
                    $disk->delete($tmpOut);
                }
            }

            // Naya video tayyar — ab hi purana hatao (pehle hatate to fail hone par dono chale jaate)
            $old = $findOld($story->id);
            if ($msg = $lockedMsg($old)) {
                throw new \RuntimeException($msg);
            }
            \Illuminate\Support\Facades\DB::transaction(function () use ($old, $story) {
                $old->each->delete();
                $story->update(['status' => 'published']);
            });
            $createdStory = null; // ab naya video pakka hai — neeche ki safai fail ho to bhi ise mat hatao
            foreach ($old->flatMap->parts as $oldPart) {
                if ($oldPart->image_path) {
                    Storage::disk('public')->delete($oldPart->image_path);
                }
                foreach ($oldPart->cards as $card) {
                    $instagram->deleteMediaFiles($card);
                }
                Storage::disk('public')->delete(['yt/week-' . $oldPart->id . '.mp4', 'yt/week-' . $oldPart->id . '.json']);
            }

            return response()->json([
                'ok'        => true,
                'story'     => $story->id,
                'video_url' => $videoUrl,
                'redirect'  => route('admin.rashifal.show', $story),
            ]);
        } catch (\Throwable $e) {
            if ($createdStory) {
                try {
                    foreach ($createdStory->parts as $part) {
                        if ($part->image_path) Storage::disk('public')->delete($part->image_path);
                        foreach ($part->cards as $card) $instagram->deleteMediaFiles($card);
                        Storage::disk('public')->delete(['yt/week-' . $part->id . '.mp4', 'yt/week-' . $part->id . '.json']);
                    }
                    $createdStory->delete();
                } catch (\Throwable) {
                }
            }

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** Short / Saptahik / Daily 16:9 video banake dikhao (upload nahi) — check karne ke liye. */
    public function previewShort(Request $request, Part $part, YoutubeService $youtube)
    {
        $type = $part->story?->type;
        $isWide = in_array($type, ['rashifal_week', 'rashifal_daily_video'], true);
        abort_unless($isWide || $type === 'rashifal_short', 404);
        $this->authorize('update', $part->story);
        @set_time_limit(900);

        try {
            $part->load(['story', 'cards' => fn ($q) => $q->orderBy('sort_order')]);
            $youtube->forUser($part->story->user_id);
            $mp4 = $isWide
                ? $youtube->mp4ForWeekVideo($part, $request->boolean('rebuild'))['mp4']
                : $youtube->mp4ForPart($part);

            return response()->json(['ok' => true, 'url' => asset('storage/' . $mp4) . '?v=' . time()]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Short / Saptahik / Daily 16:9 video abhi YouTube par upload karo (auto-post ka intezaar kiye bina). */
    public function uploadShort(Part $part, YoutubeService $youtube)
    {
        $type = $part->story?->type;
        $isWide = in_array($type, ['rashifal_week', 'rashifal_daily_video'], true);
        abort_unless($isWide || $type === 'rashifal_short', 404);
        $this->authorize('update', $part->story);
        @set_time_limit(1200);

        try {
            if ($isWide && $part->cards()->orderBy('sort_order')->value('yt_status') === 'posted' && ! $youtube->clearIfRejected($part)) {
                return back()->with('error', 'Ye video YouTube par theek hai (reject / delete nahi hua) — dobara upload nahi kiya.');
            }
            $id = $isWide ? $youtube->postWeekVideo($part) : $youtube->postPart($part);
            $label = $type === 'rashifal_daily_video' ? '🎬 Daily 12-Rashi video' : ($type === 'rashifal_week' ? '🎬 Saptahik video' : '▶️ Short');

            return back()->with('success', "{$label} YouTube par upload ho gaya (video id: {$id}).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Upload nahi hua: ' . $e->getMessage());
        }
    }

    /** 📘 Aaj ke rashi cards (jo Facebook par nahi gaye) → abhi ek album post. */
    public function facebookAlbum(Story $story, FacebookService $facebook)
    {
        abort_unless($story->type === 'rashifal', 404);
        $this->authorize('update', $story);
        @set_time_limit(600);

        $part = $story->parts()->orderBy('sort_order')->first();
        $cards = $part?->cards()->orderBy('sort_order')->get()->filter(fn ($c) => $c->fb_status !== 'posted')->values();
        if (! $part || $cards->isEmpty()) {
            return back()->with('error', 'Facebook par bhejne ke liye koi card baaki nahi.');
        }

        try {
            $id = $facebook->postRashifalAlbum($part, $cards);

            return back()->with('success', "📘 {$cards->count()} photo ka album Facebook par post ho gaya (post id: {$id}).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Facebook par post nahi hua: ' . $e->getMessage());
        }
    }

    /** 📘 Short → Facebook Reel / Saptahik & Daily Full video → Facebook video, abhi. */
    public function facebookShort(Part $part, FacebookService $facebook)
    {
        $type = $part->story?->type;
        $isWide = in_array($type, ['rashifal_week', 'rashifal_daily_video'], true);
        abort_unless($isWide || $type === 'rashifal_short', 404);
        $this->authorize('update', $part->story);
        @set_time_limit(1800);

        try {
            $id = $isWide ? $facebook->postWeekVideo($part) : $facebook->postShortPart($part);
            $label = $type === 'rashifal_daily_video' ? '📘 Daily 12-Rashi video' : ($type === 'rashifal_week' ? '📘 Saptahik video' : '📘 Reel');

            return back()->with('success', "{$label} Facebook par post ho gaya (id: {$id}).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Facebook par post nahi hua: ' . $e->getMessage());
        }
    }

    /**
     * 🎙 Ek rashi video ki AI awaaz: drishyon ki lines (RashifalVideo.voiceSegments) → ek WAV + har line ka shuru.
     * Browser isi ke hisaab se drishya badalta hai, phir cardVideo() me awaaz video ke saath judti hai.
     */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        return $this->narrate($request, $tts, 'rashifal');
    }

    /**
     * 🎬 Ek rashi card ki animated video: browser ki MP4 (bina awaaz) + music + sound effect → Reels spec MP4.
     * audio (voice() ka WAV) ho to wo bhi, voice_at second par (music chalu ho to awaaz ke neeche dab jaata hai).
     * Card ab "PrebuiltReel" ban jaata hai (cards/vp-rashi-….jpg + .mp4) — auto-post image ki jagah yahi video
     * reel ki tarah bhejta hai (wahi din, wahi Mesh→Meen kram). Cover = wahi rashi card (JPEG).
     */
    public function cardVideo(Request $request, PartCard $card)
    {
        $story = $card->part?->story;
        abort_unless($story && $story->type === 'rashifal', 404);
        $this->authorize('update', $story);

        $data = $request->validate([
            'video'      => ['required', 'file', 'max:204800'],
            'cover'      => ['required', 'string', 'max:8000000'],
            'duration'   => ['required', 'numeric', 'between:4,150'],   // awaaz ke saath ~45-60 sec
            'audio'      => ['nullable', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'voice_at'   => ['nullable', 'numeric', 'between:0,5'],
            'pops'       => ['nullable', 'array', 'max:8'],
            'pops.*'     => ['numeric', 'between:0,90'],
            'whooshes'   => ['nullable', 'array', 'max:8'],
            'whooshes.*' => ['numeric', 'between:0,90'],
            'ding'       => ['nullable', 'numeric', 'between:0,90'],
        ]);
        @set_time_limit(600);

        if (self::isPostedAnywhere($card)) {
            return response()->json(['ok' => false, 'error' => 'Ye card post ho chuka hai — video nahi badli.'], 422);
        }
        $cover = $this->decodeDataUrl($data['cover']);
        if (! $cover) {
            return response()->json(['ok' => false, 'error' => 'Cover image sahi nahi.'], 422);
        }

        $disk = Storage::disk('public');
        $voiceAbs = null;
        if (! empty($data['audio'])) {
            if (! $disk->exists($data['audio'])) {
                return response()->json(['ok' => false, 'error' => 'Awaaz ki file nahi mili — dobara banao.'], 422);
            }
            $voiceAbs = $disk->path($data['audio']);
        }
        $base = PrebuiltReel::PREFIX . 'rashi-' . Str::uuid();
        $mp4  = $base . '.mp4';
        $jpg  = $base . '.jpg';

        try {
            $userId = auth()->id();
            $tracks = [];
            $synth  = [];
            if ((string) Setting::getFor($userId, 'quiz_sfx_enabled', '1') !== '0') {
                $ding = public_path('audio/sfx/ding.wav');
                if (isset($data['ding']) && is_file($ding)) {
                    $tracks[] = ['path' => $ding, 'at' => (float) $data['ding'], 'gain' => 1.1];
                }
                foreach (array_values($data['pops'] ?? []) as $i => $t) {
                    $synth[] = ['kind' => 'pop', 'at' => (float) $t, 'freq' => 620 + $i * 90];
                }
                foreach ($data['whooshes'] ?? [] as $t) {
                    $synth[] = ['kind' => 'whoosh', 'at' => (float) $t];
                }
            }
            if ($voiceAbs) {
                $tracks[] = ['path' => $voiceAbs, 'at' => (float) ($data['voice_at'] ?? 0), 'gain' => 1.0, 'voice' => true];
            }
            // Awaaz ho to music dheema (aur awaaz ke neeche aur dabta hai); na ho to poori video me saaf, thoda ooncha
            $this->muxTimeline($request->file('video')->getRealPath(), $disk->path($mp4), (float) $data['duration'],
                $tracks, $synth, ReelMusic::path($userId, 'ig_reel_music'), $voiceAbs ? 0.3 : 0.45);
            $coverProvider = app(\App\Services\ImageService::class)->saveVideoFrameCover(
                $jpg,
                $mp4,
                $cover['binary'],
                1.0,
            );

            $old = $card->image_path;
            $card->update(['image_path' => $jpg]);
            if ($old && $old !== $jpg) {
                $disk->delete($old);
                if ($oldMp4 = PrebuiltReel::siblingMp4($old)) {
                    $disk->delete($oldMp4);
                }
            }

            return response()->json(['ok' => true, 'url' => asset('storage/' . $mp4) . '?v=' . time()]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    protected function decodeDataUrl(string $dataUrl): ?array
    {
        if (preg_match('/^data:image\/(png|webp|jpeg|jpg);base64,(.+)$/s', trim($dataUrl), $m)) {
            $binary = base64_decode(str_replace(' ', '+', $m[2]), true);
            if ($binary === false) return null;
            $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
            return ['ext' => $ext, 'binary' => $binary];
        }
        return null;
    }
}
