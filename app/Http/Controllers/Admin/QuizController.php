<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Admin\Concerns\PicksSceneImages;
use App\Http\Controllers\Controller;
use App\Models\AskedQuestion;
use App\Models\Setting;
use App\Models\Story;
use App\Services\GeminiTtsService;
use App\Services\InstagramService;
use App\Services\QuizReelService;
use App\Services\ReelMusic;
use App\Services\ShayariStudioAiService;
use App\Support\ConstableGuide;
use App\Support\ConstableMotivation;
use App\Support\ConstableSyllabus;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * 👮 Quiz studio = "Gujarat Constable Special 2026" — Lokrakshak likhit pariksha ke syllabus par
 * animation wali quiz VIDEO (MP4). Ek video = ek sawaal:
 *
 *   hook → sawaal (awaaz ke saath) → 4 option → chhota sa "socho" → sahi jawab + tathya → "comment karo"
 *   (ek hi design: police theme. Countdown / timer nahi.)
 *
 * Flow (Animated Katha jaisa):
 *  1. generate → vishay ({@see ConstableSyllabus}) par AI ke sawaal, pehle poochhe gaye hata kar,
 *                phir jawab ki dobara-jaanch (shak wale par chetavni)
 *  2. voice    → hook + sawaal (+ option) + jawab ki awaaz — sab EK TTS call me (ek jaisi awaaz);
 *                video me uske do hisse apne-apne samay par (beech me sochne ka samay chup)
 *  3. browser quiz animation ko frame-by-frame MP4 me encode karta hai
 *  4. save     → ffmpeg: video + awaaz + pop/ding (+ halka music) → cards/vp-quiz-….mp4 (PrebuiltReel)
 *
 * Card par answer_text ("✅ Sahi jawab: B) …") purane format me hi — isi se Instagram/Facebook ka
 * comment-reply "sahi / galat" batata hai. Purane card wale quiz (image + timer reel) ab bhi
 * show page par dikhte aur post hote hain; naye sirf video bante hain.
 *
 * Isi studio me do aur tarah ki animated video (dono ki apni alag collection — inme sahi / galat wala jawab nahi hota):
 *  📋 Jaankari   — syllabus, daud ke niyam, yogyata, arji… sarkari jaherat ke tathyon par ({@see ConstableGuide}),
 *                  usi police theme me. guideGenerate → script, guideSave → MP4.
 *  💪 Motivation — taiyari kar rahe yuvaon ke liye; har line ka apna animated vector icon aur har video ka alag roop
 *                  ({@see ConstableMotivation}). motivationGenerate → script(s), motivationSave → MP4.
 */
class QuizController extends Controller
{
    use BuildsVoiceReels;
    use PicksSceneImages; // imageSearch / imagePick / imageAi / imageUpload

    /** Is studio ke collection type: quiz, jaankari, motivation. */
    private const TYPES = ['quiz', ConstableGuide::TYPE, ConstableMotivation::TYPE];

    /** "Jawab comment me likho" — caption ki aakhri line. */
    private const CTA = '👇 તમારો જવાબ કોમેન્ટમાં લખો';

    public function __construct(private InstagramService $instagram)
    {
    }

    public function index()
    {
        $query = Story::withCount('cards')
            ->whereIn('type', self::TYPES)
            // NULL category wale quiz bhi dikhen (SQL me NULL NOT IN (...) kabhi true nahi hota)
            ->where(fn ($q) => $q->whereNull('category')
                ->orWhereNotIn('category', ['Puzzle', 'Mind Reading', 'This or That', 'Name Secrets']))
            ->latest();

        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        return view('admin.quiz.index', [
            'collections' => $query->get(),
            'subjects'    => ConstableSyllabus::SUBJECTS,
            // 📋 Jaankari video ke taiyar vishay (tathya studio me dikhte aur badle ja sakte hain)
            'guideTopics' => collect(ConstableGuide::TOPICS)->map(fn ($t) => [
                'label'   => $t['label'],
                'emoji'   => $t['emoji'],
                'layout'  => $t['layout'],
                'deco'    => $t['deco'],
                'tips'    => ! empty($t['tips']),
                'points'  => $t['points'],
                'facts'   => $t['facts'],
                'source'  => ConstableGuide::sourceLine($t),
                'expired' => ConstableGuide::expired($t),
            ])->all(),
            // 💪 Motivation video ke bhaav + icon ke naam (angle sirf server par — AI ke liye)
            'motivationThemes' => collect(ConstableMotivation::THEMES)->map(fn ($t) => ['label' => $t['label'], 'emoji' => $t['emoji']])->all(),
            'motivationIcons'  => array_keys(ConstableMotivation::ICONS),
        ]);
    }

    /** Ek vishay par AI ke sawaal (naye hi — pehle ban chuke hata kar) + jawab ki dobara-jaanch. */
    public function generate(Request $request, ShayariStudioAiService $ai)
    {
        $data = $request->validate([
            'subject'   => ['required', Rule::in(array_keys(ConstableSyllabus::SUBJECTS))],
            'count'     => ['required', 'integer', 'between:1,10'],
            // Isi batch me abhi-abhi mile sawaal (Mix me kai vishay ek ke baad ek aate hain)
            'exclude'   => ['nullable', 'array', 'max:60'],
            'exclude.*' => ['string', 'max:300'],
        ]);
        @set_time_limit(300);

        $subject = ConstableSyllabus::get($data['subject']);

        try {
            // Pehle ban chuke sawaal AI ko dikha do — warna wahi baar-baar aate hain
            // (ye record collection delete hone par bhi rehta hai)
            $asked = AskedQuestion::recentFor(auth()->id(), ConstableSyllabus::topicKey($subject['key']));

            // 2 zyada maango — repeat nikalne ke baad bhi ginti poori rahe
            $items = $ai->generateConstableQuiz(
                $subject,
                min(12, $data['count'] + 2),
                array_merge($data['exclude'] ?? [], $asked),
            );

            // AI mana karne ke baad bhi repeat kar deta hai — hash se pakka check
            $fresh   = AskedQuestion::filterNew(auth()->id(), $items);
            $dropped = count($items) - count($fresh);
            $items   = $ai->verifyQuiz(array_slice(array_values($fresh), 0, $data['count']));

            foreach ($items as &$it) {
                $it['subject']       = $subject['key'];
                $it['subject_label'] = $subject['label'];
                $it['emoji']         = $subject['emoji'];
                $it['think']         = $subject['think'];
            }
            unset($it);

            return response()->json([
                'ok'      => true,
                'items'   => $items,
                'dropped' => $dropped,           // repeat nikal diye
                'asked'   => count($asked),      // is vishay par pehle se kitne
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Narration → ek WAV + har segment ka shuru (BuildsVoiceReels). */
    public function voice(Request $request, GeminiTtsService $tts)
    {
        // Video ki kism ke hisaab se bolne ka andaaz: quiz = josh bhara host, jaankari = shaant shikshak, motivation = coach
        $style = ['guide' => 'guide', 'motivation' => 'motivation'][(string) $request->input('kind')] ?? 'quizhost';

        return $this->narrate($request, $tts, $style);
    }

    /** Browser ki video (bina awaaz) + awaaz/pop/ding ki timeline → final reel MP4, card bana do. */
    public function save(Request $request)
    {
        $wav = ['nullable', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'];
        $at  = ['nullable', 'numeric', 'between:0,120'];

        $data = $request->validate([
            'video'      => ['required', 'file', 'max:204800'], // 200 MB
            'cover'      => ['required', 'string', 'max:8000000'],
            'subject'    => ['required', Rule::in(array_keys(ConstableSyllabus::SUBJECTS))],
            'question'   => ['required', 'string', 'max:400'],
            'options'    => ['required', 'array', 'size:4'],
            'options.*'  => ['required', 'string', 'max:160'],
            'answer'     => ['required', 'in:A,B,C,D'],
            'reason'     => ['nullable', 'string', 'max:400'],
            'caption'    => ['nullable', 'string', 'max:300'],
            'duration'   => ['required', 'numeric', 'between:4,120'],
            // Awaaz: A = hook + sawaal (+ option), B = jawab (optional) — aur video me kab shuru ho.
            // Dono aksar EK hi file ke do hisse hote hain (ek TTS call): A = shuru se audio_to tak, B = audio_b_from se ant tak.
            'audio'        => $wav,
            'audio_at'     => $at,
            'audio_to'     => $at,
            'audio_b'      => $wav,
            'audio_b_at'   => $at,
            'audio_b_from' => $at,
            // Sound effects ke samay (second)
            'pops'       => ['nullable', 'array', 'max:8'],
            'pops.*'     => ['numeric', 'between:0,120'],
            'whooshes'   => ['nullable', 'array', 'max:6'],
            'whooshes.*' => ['numeric', 'between:0,120'],
            'ding'       => $at,
        ]);
        @set_time_limit(900);

        $disk = Storage::disk('public');
        foreach (['audio', 'audio_b'] as $key) {
            if (! empty($data[$key]) && ! $disk->exists($data[$key])) {
                return response()->json(['ok' => false, 'error' => 'Voice file nahi mili — dobara "Video banao" dabao.'], 422);
            }
        }
        $cover = $this->decodeDataUrl($data['cover']);
        if (! $cover) {
            return response()->json(['ok' => false, 'error' => 'Cover image sahi nahi.'], 422);
        }

        $userId  = auth()->id();
        $subject = ConstableSyllabus::get($data['subject']);
        $hash    = substr(AskedQuestion::hashFor($data['question']), 0, 12);
        $base    = PrebuiltReel::PREFIX . "quiz-{$hash}-" . Str::uuid();
        $mp4     = $base . '.mp4';
        $jpg     = $base . '.jpg';

        try {
            [$tracks, $synth] = $this->audioTimeline($data, $userId);
            $this->muxTimeline(
                $request->file('video')->getRealPath(),
                $disk->path($mp4),
                (float) $data['duration'],
                $tracks,
                $synth,
                ReelMusic::path($userId, 'ig_reel_music'), // awaaz ke neeche apne aap dabta hai
            );
            $coverProvider = app(\App\Services\ImageService::class)->saveAiReelCover(
                $jpg,
                $data['question'],
                $subject['label'] ?? '',
                $userId,
                $cover['binary'],
                'quiz',
            );

            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => 'quiz', 'category' => ConstableSyllabus::CATEGORY, 'language' => ConstableSyllabus::LANGUAGE],
                [
                    'title'    => ConstableSyllabus::SERIES,
                    'status'   => 'published',
                    'tts_mode' => 'voice', // video me awaaz pehle se hai
                ]
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => ConstableSyllabus::SERIES]);

            // Isi sawaal ki purani video (jo kahin post nahi hui) badal do
            foreach ($part->cards()->where('image_path', 'like', PrebuiltReel::PREFIX . "quiz-{$hash}-%")->get() as $old) {
                if (! $old->isPosted() && ! $old->isYtPosted() && ! $old->isFbPosted()) {
                    $this->instagram->deleteMediaFiles($old);
                    $old->delete();
                }
            }

            $options = array_values(array_map('trim', $data['options']));
            $letter  = $data['answer'];
            $reason  = trim((string) ($data['reason'] ?? ''));

            $card = $part->cards()->create([
                'sort_order'  => (int) $part->cards()->max('sort_order') + 1,
                'image_path'  => $jpg,
                'text'        => trim($data['question']) . "\n\n"
                    . collect($options)->map(fn ($o, $k) => chr(65 + $k) . ') ' . $o)->implode("\n"),
                // Comment-reply bot isi line se sahi option padhta hai (InstagramWebhookController::correctOption)
                'answer_text' => '✅ Sahi jawab: ' . $letter . ') ' . $options[ord($letter) - 65]
                    . ($reason !== '' ? "\n💡 " . $reason : ''),
                'ig_caption'  => $this->caption((string) ($data['caption'] ?? ''), $subject),
            ]);

            // Ye sawaal dobara na aaye
            AskedQuestion::remember($userId, ConstableSyllabus::topicKey($subject['key']), ConstableSyllabus::LANGUAGE, $data['question']);

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.quiz.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // =====================================================================
    //  📋 Jaankari (details) video
    // =====================================================================

    /**
     * Script: diye gaye tathyon par (taiyar vishay ke, ya user ke apne) AI se sheershak + intro + mudde.
     * Outro aur "comment me poochho" wali line tay hain (AI nahi likhta).
     */
    public function guideGenerate(Request $request, ShayariStudioAiService $ai)
    {
        $data = $request->validate([
            'label'  => ['required', 'string', 'max:120'],
            'facts'  => ['required', 'string', 'min:40', 'max:5000'],
            'count'  => ['required', 'integer', 'between:3,6'],
            'layout' => ['required', 'in:chart,list'],
            'tips'   => ['nullable', 'boolean'],
        ]);
        @set_time_limit(300);

        try {
            $script = $ai->generateConstableGuide(
                trim($data['label']),
                trim($data['facts']),
                (int) $data['count'],
                $data['layout'],
                ! empty($data['tips']),
            );

            return response()->json(['ok' => true, 'script' => $script + [
                'outro'    => ConstableGuide::OUTRO,
                'question' => ConstableGuide::CTA,
            ]]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Browser ki animation + awaaz ki timeline → final reel MP4, "Jaankari" collection me card. */
    public function guideSave(Request $request)
    {
        $data = $request->validate($this->clipRules() + [
            'title'    => ['required', 'string', 'max:160'],
            // Har mudda "naam — ank" (card ke text ke liye; video me to pehle se likha hai)
            'points'   => ['required', 'array', 'between:3,6'],
            'points.*' => ['required', 'string', 'max:300'],
            'caption'  => ['nullable', 'string', 'max:300'],
        ]);
        $title = trim($data['title']);
        $line  = trim((string) ($data['caption'] ?? '')) ?: $title;

        return $this->storeClip(
            $request, $data, ConstableGuide::TYPE, ConstableGuide::TITLE, 'guide', $title,
            $title . "\n\n" . collect(array_values($data['points']))->map(fn ($p, $k) => ($k + 1) . '. ' . trim($p))->implode("\n"),
            // Pehli line se YouTube ka title banta hai (khoj ke shabd); phir series, sawaal ka nyota, sarkari jaherat ki yaad, wahi 5 hashtag
            mb_substr($line . ' | ગુજરાત પોલીસ ભરતી 2026', 0, 95) . "\n"
                . "👮 લોકરક્ષક (કોન્સ્ટેબલ) ભરતી • {$title}\n\n"
                . '👇 ' . ConstableGuide::CTA . "\n"
                . "📌 પૂરી અને તાજી માહિતી માટે OJAS ની સત્તાવાર જાહેરાત જરૂર જુઓ\n\n"
                . ConstableSyllabus::hashtags(),
        );
    }

    // =====================================================================
    //  💪 Motivation video
    // =====================================================================

    /**
     * Script(s): chune hue bhaav (ya user ke apne vichar) par AI se — har video ke liye ek, har line ka apna icon.
     * Pehle ban chuki lines dobara nahi; har video ko agla "look" milta hai (sab ek jaisi na dikhen).
     */
    public function motivationGenerate(Request $request, ShayariStudioAiService $ai)
    {
        $data = $request->validate([
            'theme'  => ['required', Rule::in(array_merge(['mix', 'custom'], array_keys(ConstableMotivation::THEMES)))],
            'idea'   => ['nullable', 'required_if:theme,custom', 'string', 'max:300'],
            'count'  => ['required', 'integer', 'between:1,5'],
            'lines'  => ['required', 'integer', 'between:3,5'],
            'offset' => ['nullable', 'integer', 'between:0,60'], // page par abhi kitni script pehle se (look ka kram aage badhe)
        ]);
        @set_time_limit(300);

        $themes = $data['theme'] === 'custom'
            ? array_fill(0, (int) $data['count'], ['key' => 'custom', 'label' => '', 'emoji' => '💪', 'angle' => trim((string) $data['idea'])])
            : ConstableMotivation::pick($data['theme'], (int) $data['count']);

        try {
            $made    = AskedQuestion::recentFor(auth()->id(), ConstableMotivation::TOPIC, 60);
            $scripts = $ai->generateConstableMotivation(array_column($themes, 'angle'), (int) $data['lines'], $made);
            $looks   = ConstableMotivation::looks(count($scripts), count($made) + (int) ($data['offset'] ?? 0));

            foreach ($scripts as $i => &$s) {
                $s += [
                    'look'        => $looks[$i],
                    'theme'       => $themes[$i]['key'],
                    'theme_label' => $themes[$i]['label'],
                    'emoji'       => $themes[$i]['emoji'],
                    'question'    => ConstableMotivation::CTA,
                    'cta_say'     => ConstableMotivation::CTA_SAY,
                ];
            }
            unset($s);

            return response()->json(['ok' => true, 'scripts' => $scripts]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Browser ki animation + awaaz ki timeline → final reel MP4, "Motivation" collection me card. */
    public function motivationSave(Request $request)
    {
        $data = $request->validate($this->clipRules() + [
            'title'   => ['required', 'string', 'max:160'],
            'lines'   => ['required', 'array', 'between:3,5'],
            'lines.*' => ['required', 'string', 'max:240'],
            'punch'   => ['required', 'string', 'max:160'],
            'caption' => ['nullable', 'string', 'max:300'],
        ]);
        $title = trim($data['title']);
        $punch = trim($data['punch']);
        $line  = trim((string) ($data['caption'] ?? '')) ?: $title;

        $res = $this->storeClip(
            $request, $data, ConstableMotivation::TYPE, ConstableMotivation::TITLE, 'motiv', $title . '|' . $punch,
            $title . "\n\n" . collect($data['lines'])->map(fn ($l) => trim($l))->implode("\n") . "\n\n" . $punch,
            mb_substr($line . ' | ગુજરાત પોલીસ ભરતી 2026', 0, 95) . "\n"
                . "💪 લોકરક્ષક (કોન્સ્ટેબલ) ની તૈયારી કરતા દરેક યુવાન માટે\n\n"
                . '👇 ' . ConstableMotivation::CTA . "\n\n"
                . ConstableSyllabus::hashtags(),
        );

        if ($res->getStatusCode() === 200) {
            // Ye lines dobara na banein
            AskedQuestion::remember(auth()->id(), ConstableMotivation::TOPIC, ConstableSyllabus::LANGUAGE, $title . ' — ' . $punch);
        }

        return $res;
    }

    /** Jaankari / Motivation video ke saajhe validation rules: video, cover, lambai, awaaz, sound ke samay. */
    private function clipRules(): array
    {
        $at = ['nullable', 'numeric', 'between:0,180'];

        return [
            'video'      => ['required', 'file', 'max:204800'], // 200 MB
            'cover'      => ['required', 'string', 'max:8000000'],
            'duration'   => ['required', 'numeric', 'between:4,180'],
            'audio'      => ['nullable', 'string', 'regex:#^tts/[a-f0-9]{40}\.wav$#'],
            'audio_at'   => $at,
            'pops'       => ['nullable', 'array', 'max:8'],
            'pops.*'     => ['numeric', 'between:0,180'],
            'whooshes'   => ['nullable', 'array', 'max:6'],
            'whooshes.*' => ['numeric', 'between:0,180'],
            'ding'       => $at,
        ];
    }

    /**
     * Jaankari / Motivation video ka saajha save: video + awaaz ki timeline → Reels MP4 (PrebuiltReel), aur us type
     * ki collection me card. $slug = file ke naam ka hissa; $key = is video ki pehchaan — wahi dobara bane to
     * purani (jo kahin post nahi hui) badal jaati hai.
     */
    private function storeClip(Request $request, array $data, string $type, string $collection, string $slug, string $key, string $text, string $caption)
    {
        @set_time_limit(900);

        $disk = Storage::disk('public');
        if (! empty($data['audio']) && ! $disk->exists($data['audio'])) {
            return response()->json(['ok' => false, 'error' => 'Voice file nahi mili — dobara "Video banao" dabao.'], 422);
        }
        $cover = $this->decodeDataUrl($data['cover']);
        if (! $cover) {
            return response()->json(['ok' => false, 'error' => 'Cover image sahi nahi.'], 422);
        }

        $userId = auth()->id();
        $hash   = substr(sha1(Str::lower(trim($key))), 0, 12);
        $base   = PrebuiltReel::PREFIX . "{$slug}-{$hash}-" . Str::uuid();
        $mp4    = $base . '.mp4';
        $jpg    = $base . '.jpg';

        try {
            [$tracks, $synth] = $this->audioTimeline($data, $userId);
            $this->muxTimeline(
                $request->file('video')->getRealPath(),
                $disk->path($mp4),
                (float) $data['duration'],
                $tracks,
                $synth,
                ReelMusic::path($userId, 'ig_reel_music'), // awaaz ke neeche apne aap dabta hai
            );
            $coverProvider = app(\App\Services\ImageService::class)->saveAiReelCover(
                $jpg,
                $key,
                $text,
                $userId,
                $cover['binary'],
                'quiz',
            );

            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => $type, 'language' => ConstableSyllabus::LANGUAGE],
                [
                    'title'    => $collection,
                    'category' => ConstableSyllabus::CATEGORY,
                    'status'   => 'published',
                    'tts_mode' => 'voice', // video me awaaz pehle se hai
                ]
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => $collection]);

            foreach ($part->cards()->where('image_path', 'like', PrebuiltReel::PREFIX . "{$slug}-{$hash}-%")->get() as $old) {
                if (! $old->isPosted() && ! $old->isYtPosted() && ! $old->isFbPosted()) {
                    $this->instagram->deleteMediaFiles($old);
                    $old->delete();
                }
            }

            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path' => $jpg,
                'text'       => $text,
                'ig_caption' => $caption,
            ]);

            return response()->json([
                'ok'             => true,
                'card'           => $card->id,
                'url'            => asset('storage/' . $mp4) . '?v=' . time(),
                'cover_url'      => asset('storage/' . $jpg) . '?v=' . time(),
                'cover_provider' => $coverProvider,
                'redirect'       => route('admin.quiz.show', $story),
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$mp4, $jpg]);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Video ki awaaz: voice ke tukde + ding apne samay par, pop / whoosh ffmpeg se.
     * "Sound effects" setting band ho to sirf voice (aur music).
     *
     * @return array{0: array, 1: array}  [tracks, synth]
     */
    private function audioTimeline(array $data, int $userId): array
    {
        $disk   = Storage::disk('public');
        $tracks = [];
        $synth  = [];

        if (! empty($data['audio'])) {
            $tracks[] = ['path' => $disk->path($data['audio']), 'at' => (float) ($data['audio_at'] ?? 0), 'gain' => 1.0, 'voice' => true]
                + (isset($data['audio_to']) ? ['from' => 0.0, 'to' => (float) $data['audio_to']] : []);
        }
        if (! empty($data['audio_b'])) {
            $tracks[] = ['path' => $disk->path($data['audio_b']), 'at' => (float) ($data['audio_b_at'] ?? 0), 'gain' => 1.0, 'voice' => true]
                + (isset($data['audio_b_from']) ? ['from' => (float) $data['audio_b_from']] : []);
        }

        if ((string) Setting::getFor($userId, 'quiz_sfx_enabled', '1') !== '0') {
            $ding = public_path('audio/sfx/ding.wav');

            if (isset($data['ding']) && is_file($ding)) {
                $tracks[] = ['path' => $ding, 'at' => (float) $data['ding'], 'gain' => 1.4];
            }
            foreach (array_values($data['pops'] ?? []) as $i => $t) {
                $synth[] = ['kind' => 'pop', 'at' => (float) $t, 'freq' => 620 + $i * 90]; // har option thoda ooncha sur
            }
            foreach ($data['whooshes'] ?? [] as $t) {
                $synth[] = ['kind' => 'whoosh', 'at' => (float) $t];
            }
        }

        return [$tracks, $synth];
    }

    /**
     * Post ka caption. Settings me "Quiz ka default caption" set ho to wahi (user ki apni branding);
     * warna: hook + series (pehli line se YouTube ka title banta hai, isliye usme khoj ke shabd),
     * comment wali line, aur 5 hashtag (sirf Gujarat Police Constable Bharti 2026 ke). Sawaal ya jawab caption me kabhi nahi.
     */
    private function caption(string $hook, array $subject): string
    {
        $tags    = ConstableSyllabus::hashtags();
        $default = trim((string) Setting::getFor(auth()->id(), 'quiz_caption', ''));
        if ($default !== '') {
            return $default . "\n\n" . $tags;
        }

        $hook = trim($hook) !== '' ? trim($hook) : 'આ સવાલનો જવાબ આવડે છે? 🤔';

        return mb_substr($hook . ' | ગુજરાત પોલીસ ભરતી 2026', 0, 90) . "\n"
            . "👮 લોકરક્ષક (કોન્સ્ટેબલ) લેખિત પરીક્ષા • {$subject['label']} ક્વિઝ\n\n"
            . self::CTA . "\n\n" . $tags;
    }

    /**
     * (Purane card wale quiz) Timer reel ka countdown kitne second ka ho — per-user setting.
     * Naye video quiz me countdown hota hi nahi.
     */
    public function timer(Request $request)
    {
        $data = $request->validate([
            'seconds' => ['required', 'integer', 'min:' . QuizReelService::MIN_TIMER, 'max:' . QuizReelService::MAX_TIMER],
        ]);

        Setting::putFor(auth()->id(), 'quiz_timer_seconds', (string) $data['seconds']);

        return response()->json(['ok' => true, 'seconds' => $data['seconds']]);
    }

    /** Ek quiz collection ki saari videos / cards (gallery). */
    public function show(Story $story)
    {
        abort_unless(in_array($story->type, self::TYPES, true), 404);
        $this->authorize('view', $story);

        $story->load(['parts.cards']);
        $cards = $story->parts->flatMap->cards->sortByDesc('id')->values();

        // Purane card wale quiz: timer reel tabhi banti hai jab card me answer image ho
        $hasTimer = $cards->contains(fn ($c) => filled($c->answer_image_path));
        $timer    = app(QuizReelService::class)->timerSeconds($story->user_id);

        // quiz | guide (jaankari) | motivation — page ke shabd isi se
        $kind = [ConstableGuide::TYPE => 'guide', ConstableMotivation::TYPE => 'motivation'][$story->type] ?? 'quiz';

        return view('admin.quiz.show', compact('story', 'cards', 'hasTimer', 'timer', 'kind'));
    }

    /** Poori quiz collection delete. */
    public function destroy(Story $story)
    {
        abort_unless(in_array($story->type, self::TYPES, true), 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');

        // Har part ki AI image + uske saare cards ki image / video / reel MP4 delete karo
        foreach ($story->parts as $part) {
            if ($part->image_path) {
                Storage::disk('public')->delete($part->image_path);
            }
            foreach ($part->cards as $card) {
                $this->instagram->deleteMediaFiles($card);
            }
        }

        // Cover image + uska JPEG cache (agar ho)
        if ($story->cover_image) {
            Storage::disk('public')->delete($story->cover_image);
            $coverJpeg = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $story->cover_image);
            if ($coverJpeg && $coverJpeg !== $story->cover_image) {
                Storage::disk('public')->delete($coverJpeg);
            }
        }

        $story->delete();

        return redirect()->route('admin.quiz.index')->with('success', 'Collection delete ho gayi.');
    }
}
