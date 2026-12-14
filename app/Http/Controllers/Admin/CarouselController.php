<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\PartCard;
use App\Models\Story;
use App\Services\CarouselAiService;
use App\Services\InstagramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🎠 Instagram Saveable Dharma Carousels — 4-8 swipeable slides (1080×1350 JPG) studio +
 * Download + Copy Caption/Hashtags + 1-click Publish Carousel to Instagram.
 */
class CarouselController extends Controller
{
    use BuildsVoiceReels;

    public const TYPE = 'dharma_carousel';

    public function index()
    {
        $user = auth()->user();
        $cards = PartCard::query()
            ->whereHas('part.story', function ($q) use ($user) {
                $q->where('type', self::TYPE);
                if (! $user->isAdmin()) {
                    $q->where('user_id', $user->id);
                }
            })
            ->latest('id')
            ->get()
            ->map(function (PartCard $card) {
                $slides = self::decodeSlides($card);
                [$caption, $hashtags] = CustomReelController::splitCaptionAndHashtags((string) $card->ig_caption);

                return [
                    'card'      => $card,
                    'title'     => trim((string) $card->text),
                    'slides'    => $slides,
                    'urls'      => array_map(fn ($p) => asset('storage/' . $p) . '?v=' . $card->updated_at?->timestamp, $slides),
                    'caption'   => $caption,
                    'hashtags'  => $hashtags,
                    'full_post' => trim((string) $card->ig_caption),
                ];
            });

        return view('admin.carousels.index', ['carousels' => $cards]);
    }

    public function generate(Request $request, CarouselAiService $ai)
    {
        $data = $request->validate([
            'topic'   => ['required', 'string', 'max:250'],
            'language'=> ['nullable', 'in:hindi,gujarati'],
            'palette' => ['nullable', 'in:' . implode(',', CarouselAiService::PALETTES)],
            'slides'  => ['nullable', 'integer', 'between:4,8'],
        ]);
        @set_time_limit(200);

        try {
            $carousel = $ai->generate(
                $data['topic'],
                $data['language'] ?? 'hindi',
                (int) ($data['slides'] ?? 5),
                $data['palette'] ?? 'royal',
            );

            return response()->json(['ok' => true, 'carousel' => $carousel]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => ['required', 'string', 'max:180'],
            'language' => ['nullable', 'in:hindi,gujarati'],
            'caption'  => ['nullable', 'string', 'max:1800'],
            'hashtags' => ['nullable', 'string', 'max:800'],
            'slides'   => ['required', 'array', 'min:2', 'max:10'],
            'slides.*' => ['required', 'string', 'max:8000000'],
        ]);

        $disk = Storage::disk('public');
        $dir = 'carousels/' . Str::uuid();
        $disk->makeDirectory($dir);
        $paths = [];

        try {
            foreach (array_values($data['slides']) as $i => $dataUrl) {
                $decoded = $this->decodeDataUrl($dataUrl);
                if (! $decoded) {
                    throw new \RuntimeException('Slide #' . ($i + 1) . ' image valid nahi hai.');
                }
                $rel = "{$dir}/slide_" . ($i + 1) . '.' . $decoded['ext'];
                $disk->put($rel, $decoded['binary']);
                $paths[] = $rel;
            }

            $userId = auth()->id();
            $lang = $data['language'] ?? 'hindi';
            $story = Story::firstOrCreate(
                ['user_id' => $userId, 'type' => self::TYPE, 'language' => $lang],
                ['title' => 'Dharma Carousels (' . ucfirst($lang) . ')', 'category' => 'Carousel', 'status' => 'draft', 'tts_mode' => 'music']
            );
            $part = $story->parts()->orderBy('sort_order')->first()
                ?? $story->parts()->create(['sort_order' => 1, 'body' => 'Dharma Carousels']);

            $cap = trim((string) ($data['caption'] ?? ''));
            $tags = trim((string) ($data['hashtags'] ?? ''));
            $full = trim($cap . ($cap !== '' && $tags !== '' ? "\n\n" : '') . $tags);

            $card = $part->cards()->create([
                'sort_order' => (int) $part->cards()->max('sort_order') + 1,
                'image_path'  => $paths[0],
                'text'        => trim($data['title']),
                'answer_text' => json_encode($paths, JSON_UNESCAPED_SLASHES),
                'ig_caption'  => $full !== '' ? mb_substr($full, 0, 2200) : null,
            ]);

            return response()->json(['ok' => true, 'card' => $card->id]);
        } catch (\Throwable $e) {
            $disk->deleteDirectory($dir);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function publish(PartCard $card, InstagramService $instagram)
    {
        $this->ensureCarouselCard($card);
        $this->authorize('update', $card->part->story);

        $slides = self::decodeSlides($card);
        if (count($slides) < 2) {
            return back()->with('error', 'Carousel me kam se kam 2 slides honi chahiye.');
        }

        try {
            $mediaId = $instagram->postCarousel($card, $slides, (string) $card->ig_caption);

            return back()->with('success', "🎠 Carousel Instagram par publish ho gayi! (Media ID: {$mediaId})");
        } catch (\Throwable $e) {
            return back()->with('error', 'Instagram Carousel publish fail: ' . $e->getMessage());
        }
    }

    public function downloadSlide(PartCard $card, int $index)
    {
        $this->ensureCarouselCard($card);
        $this->authorize('view', $card->part->story);

        $slides = self::decodeSlides($card);
        $rel = $slides[$index] ?? null;
        abort_unless($rel && Storage::disk('public')->exists($rel), 404);

        $slug = Str::slug((string) $card->text) ?: 'carousel-' . $card->id;

        return Storage::disk('public')->download($rel, "{$slug}-slide-" . ($index + 1) . '.jpg');
    }

    public function destroy(PartCard $card)
    {
        $this->ensureCarouselCard($card);
        $this->authorize('delete', $card->part->story);

        $slides = self::decodeSlides($card);
        $disk = Storage::disk('public');
        foreach ($slides as $rel) {
            $disk->delete($rel);
        }
        if (! empty($slides[0])) {
            $dir = dirname($slides[0]);
            if (str_starts_with($dir, 'carousels/')) {
                $disk->deleteDirectory($dir);
            }
        }
        $card->delete();

        return back()->with('success', 'Carousel delete ho gayi.');
    }

    /** @return list<string> */
    public static function decodeSlides(PartCard $card): array
    {
        $arr = json_decode((string) $card->answer_text, true);
        if (is_array($arr) && ! empty($arr)) {
            return array_values(array_filter($arr, 'is_string'));
        }

        return $card->image_path ? [$card->image_path] : [];
    }

    private function ensureCarouselCard(PartCard $card): void
    {
        $card->loadMissing('part.story');
        abort_unless($card->part?->story?->type === self::TYPE, 404);
    }
}
