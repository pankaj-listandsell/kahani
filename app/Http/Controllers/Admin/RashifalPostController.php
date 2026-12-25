<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\PartCard;
use App\Models\Story;
use App\Services\InstagramService;
use App\Services\PanchangService;
use App\Services\ViralStudioAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 📸 Rashifal Post — alag Instagram account (alag app user) ke liye agle din ka rashifal,
 * 2 photo carousel (Instagram API me ek carousel = max 10 slide):
 *   card 1 = Mesh–Kanya (6 slide) → pichhle din 18:00
 *   card 2 = Tula–Meen  (6 slide) → pichhle din 20:00
 * AI ka content reel wale rashifal se alag hai (generateRashifalPost).
 * Normal auto-post inhe kabhi nahi uthata (status draft + platforms []) — sirf
 * `instagram:rashifal-post` command samay par bhejta hai.
 */
class RashifalPostController extends Controller
{
    use BuildsVoiceReels; // decodeDataUrl

    public const TYPE = 'rashifal_post';

    /** card sort_order => pichhle din kis samay post ho */
    public const TIMES = [1 => '18:00', 2 => '20:00'];

    /** Card kab post hoga: rashifal ki tarikh se ek din pehle, TIMES ke samay. */
    public static function postAt(Story $story, PartCard $card): Carbon
    {
        return Carbon::parse($story->category)->subDay()
            ->setTimeFromTimeString(self::TIMES[$card->sort_order] ?? '18:00');
    }

    public function index()
    {
        $stories = Story::where('type', self::TYPE)
            ->where('user_id', auth()->id())
            ->where('category', '>=', now()->subDays(7)->toDateString())
            ->with(['parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderByDesc('category')
            ->get();

        $posts = $stories->map(fn (Story $s) => [
            'story' => $s,
            'cards' => $s->parts->flatMap->cards->sortBy('sort_order')->values()->map(fn (PartCard $c) => [
                'card'   => $c,
                'at'     => self::postAt($s, $c),
                'line'   => self::channelLine($s, $c),
                'slides' => array_map(fn ($p) => asset('storage/' . $p) . '?v=' . $c->updated_at?->timestamp, CarouselController::decodeSlides($c)),
            ]),
        ]);

        return view('admin.rashifal_post.index', [
            'posts'   => $posts,
            'times'   => self::TIMES,
            'igReady' => app(InstagramService::class)->forUser(auth()->id())->isConfigured(),
            // date => us din ka koi carousel ja chuka / ja raha hai? (page par "badal dein?" poochne ke liye)
            'existing' => $posts->mapWithKeys(fn ($p) => [
                $p['story']->category => $p['cards']->contains(fn ($r) => in_array($r['card']->ig_status, ['posted', 'posting'], true)),
            ]),
        ]);
    }

    public function generate(Request $request, ViralStudioAiService $ai, PanchangService $panchang)
    {
        $data = $request->validate([
            'date'     => ['required', 'date_format:Y-m-d'],
            'language' => ['required', 'in:gujarati,hindi'],
            'part'     => ['nullable', 'integer', 'in:0,1,2'], // 4-4 rashi ke 3 hisse — page ek saath mangta hai
        ]);
        @set_time_limit(200);

        try {
            $moon = $panchang->astro($data['date'], 'ahmedabad', $data['language'])['chandra_idx'] ?? null;
            $out = $ai->generateRashifalPost($data['date'], $data['language'], $moon, isset($data['part']) ? (int) $data['part'] : null);

            return response()->json(['ok' => true] + $out);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * 12 slide (Mesh→Meen) save → 2 carousel card. Us din ka purana post (jo abhi gaya nahi) badal jaata hai.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'date'      => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'language'  => ['required', 'in:gujarati,hindi'],
            'slides'    => ['required', 'array', 'size:12'],
            'slides.*'  => ['required', 'string', 'max:8000000'],
            'caption_a' => ['nullable', 'string', 'max:1800'],
            'caption_b' => ['nullable', 'string', 'max:1800'],
            'hashtags'  => ['nullable', 'string', 'max:400'],
            'items'     => ['nullable', 'array'],
        ]);

        $userId = auth()->id();
        $old = Story::where('type', self::TYPE)->where('user_id', $userId)->where('category', $data['date'])
            ->with('parts.cards')->get();
        $sent = $old->flatMap(fn ($s) => $s->parts->flatMap->cards)->first(fn ($c) => in_array($c->ig_status, ['posted', 'posting'], true));
        if ($sent) {
            return response()->json(['ok' => false, 'error' => 'Is din ka post Instagram par ja chuka hai (ya abhi ja raha hai) — ab badal nahi sakte.'], 422);
        }

        $disk = Storage::disk('public');
        $dir = 'carousels/rashifal-post-' . Str::uuid();
        $disk->makeDirectory($dir);

        try {
            $paths = [];
            foreach (array_values($data['slides']) as $i => $url) {
                $decoded = $this->decodeDataUrl($url);
                if (! $decoded) {
                    throw new \RuntimeException('Slide #' . ($i + 1) . ' image sahi nahi hai.');
                }
                $rel = "{$dir}/slide_" . ($i + 1) . '.' . $decoded['ext'];
                $disk->put($rel, $decoded['binary']);
                $paths[] = $rel;
            }

            $story = Story::create([
                'user_id'   => $userId,
                'title'     => 'Rashifal Post — ' . Carbon::parse($data['date'])->format('d M Y'),
                'type'      => self::TYPE,
                'category'  => $data['date'],
                'language'  => $data['language'],
                // draft + koi platform nahi = IG/FB/YT ka normal auto-post kabhi nahi uthayega
                'status'    => 'draft',
                'platforms' => [],
                'tts_mode'  => 'music',
            ]);
            $part = $story->parts()->create(['sort_order' => 1, 'body' => 'Rashifal Post']);

            $tags = trim((string) ($data['hashtags'] ?? ''));
            foreach ([1 => [0, 6, 'caption_a'], 2 => [6, 6, 'caption_b']] as $order => [$from, $len, $capKey]) {
                $slides = array_slice($paths, $from, $len);
                $cap = trim((string) ($data[$capKey] ?? ''));
                $full = trim($cap . ($cap !== '' && $tags !== '' ? "\n\n" : '') . $tags);
                $part->cards()->create([
                    'sort_order'  => $order,
                    'image_path'  => $slides[0],
                    'text'        => $order === 1 ? 'Mesh – Kanya' : 'Tula – Meen',
                    'answer_text' => json_encode($slides, JSON_UNESCAPED_SLASHES),
                    'ig_caption'  => $full !== '' ? mb_substr($full, 0, 2200) : null,
                    // FB / YouTube par kabhi nahi
                    'fb_status'   => PartCard::SKIPPED,
                    'yt_status'   => PartCard::SKIPPED,
                ]);
            }

            if (! empty($data['items'])) {
                Storage::disk('local')->put("rashifal_post/{$story->id}.json", json_encode($data['items'], JSON_UNESCAPED_UNICODE));
            }

            // Purana (abhi tak na gaya) post hatao — naya uski jagah
            foreach ($old as $o) {
                $this->wipe($o);
            }

            return response()->json(['ok' => true, 'story' => $story->id]);
        } catch (\Throwable $e) {
            $disk->deleteDirectory($dir);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** ❌ Fail hua carousel abhi dobara bhejo. */
    public function retry(PartCard $card, InstagramService $instagram)
    {
        $story = $this->ensurePostCard($card);
        $this->authorize('update', $story);

        if ($card->isPosted()) {
            return back()->with('error', 'Ye carousel pehle hi post ho chuka hai.');
        }

        try {
            $id = $instagram->postCarousel($card, CarouselController::decodeSlides($card), (string) $card->ig_caption);

            return back()->with('success', "📸 Carousel Instagram par chala gaya (Media ID: {$id})");
        } catch (\Throwable $e) {
            return back()->with('error', 'Instagram par nahi gaya: ' . $e->getMessage());
        }
    }

    /** Instagram channel me post ke saath bhejne ki line (channel ka API nahi hai — share phone se haath se hota hai). */
    public static function channelLine(Story $story, PartCard $card): string
    {
        $date = Carbon::parse($story->category);
        $first = (int) $card->sort_order === 1;

        return $story->language === 'hindi'
            ? "🔮 {$date->locale('hi')->translatedFormat('j F')} का राशिफल आ गया! " . ($first ? 'मेष से कन्या' : 'तुला से मीन') . " — अपनी राशि देखें और ❤️ दें 🙏"
            : "🔮 {$date->locale('gu')->translatedFormat('j F')}નું રાશિફળ આવી ગયું! " . ($first ? 'મેષથી કન્યા' : 'તુલાથી મીન') . " — તમારી રાશિ જુઓ અને ❤️ આપો 🙏";
    }

    /** 📲 Live Instagram post kholo — wahan se Share → apna channel. */
    public function channel(PartCard $card, InstagramService $instagram)
    {
        $story = $this->ensurePostCard($card);
        $this->authorize('update', $story);

        if (! $card->isPosted() || ! $card->ig_media_id) {
            return redirect()->route('admin.rashifal_post.index')->with('error', 'Ye carousel abhi Instagram par live nahi hai.');
        }

        try {
            return redirect()->away($instagram->forUser($story->user_id)->permalink($card));
        } catch (\Throwable $e) {
            return redirect()->route('admin.rashifal_post.index')->with('error', 'Post ka link nahi mila: ' . $e->getMessage());
        }
    }

    public function destroy(Story $story)
    {
        abort_unless($story->type === self::TYPE, 404);
        $this->authorize('delete', $story);

        $this->wipe($story);

        return back()->with('success', 'Rashifal post delete ho gaya.');
    }

    private function wipe(Story $story): void
    {
        $story->loadMissing('parts.cards');
        $disk = Storage::disk('public');
        foreach ($story->parts->flatMap->cards as $card) {
            $slides = CarouselController::decodeSlides($card);
            foreach ($slides as $rel) {
                $disk->delete($rel);
            }
            $dir = $slides ? dirname($slides[0]) : '';
            if (str_starts_with($dir, 'carousels/rashifal-post-') && ! $disk->files($dir)) {
                $disk->deleteDirectory($dir);
            }
        }
        Storage::disk('local')->delete("rashifal_post/{$story->id}.json");
        $story->delete();
    }

    private function ensurePostCard(PartCard $card): Story
    {
        $story = $card->loadMissing('part.story')->part?->story;
        abort_unless($story?->type === self::TYPE, 404);

        return $story;
    }
}
