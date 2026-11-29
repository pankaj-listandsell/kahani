<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Story;
use App\Services\InstagramService;
use App\Services\ViralStudioAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 📅 Janm Mahina Studio — "December me janme log kaise hote hain" wale personality cards.
 * Har mahine ka ek card (apna rang + emoji). Log khud ko pehchaan kar share karte hain.
 * Reel normal card→reel pipeline se banti hai; auto-post random order me (collection).
 */
class JanmMahinaController extends Controller
{
    private const TYPE = 'janm_mahina';

    public function index()
    {
        $query = Story::withCount('parts')->where('type', self::TYPE)->latest();

        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        return view('admin.janm_mahina.index', ['collections' => $query->get()]);
    }

    public function show(Story $story)
    {
        abort_unless($story->type === self::TYPE, 404);
        $this->authorize('view', $story);

        $story->load(['parts.cards']);
        $cards = $story->parts->flatMap->cards->values();

        return view('admin.janm_mahina.show', compact('story', 'cards'));
    }

    public function destroy(Story $story, InstagramService $instagram)
    {
        abort_unless($story->type === self::TYPE, 404);
        $this->authorize('delete', $story);

        $story->load('parts.cards');
        foreach ($story->parts as $part) {
            if ($part->image_path) {
                Storage::disk('public')->delete($part->image_path);
            }
            foreach ($part->cards as $card) {
                $instagram->deleteMediaFiles($card);
            }
        }

        if ($story->cover_image) {
            Storage::disk('public')->delete($story->cover_image);
        }

        $story->delete();

        return redirect()->route('admin.janm_mahina.index')->with('success', 'Janm Mahina collection delete ho gayi.');
    }

    public function generate(Request $request, ViralStudioAiService $ai)
    {
        $data = $request->validate([
            'months'   => ['required', 'array', 'min:1', 'max:12'],
            'months.*' => ['integer', 'between:1,12'],
            'language' => ['required', 'in:gujarati,hindi,hinglish'],
        ]);

        try {
            $items = $ai->generateJanmMahina($data['months'], $data['language']);

            return response()->json(['ok' => true, 'items' => $items]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'language'         => ['nullable', 'in:hindi,gujarati,hinglish'],
            'cards'            => ['required', 'array', 'min:1', 'max:12'],
            'cards.*.order'    => ['required', 'integer', 'min:1'],
            'cards.*.text'     => ['required', 'string', 'max:5000'],
            'cards.*.caption'  => ['nullable', 'string', 'max:2200'], // Instagram caption limit
            'cards.*.hashtags' => ['nullable', 'string', 'max:2000'],
            'cards.*.image'    => ['required', 'string', 'max:15000000'], // ~10MB base64
        ]);

        try {
            $cardsInput = $data['cards'];

            $story = Story::create([
                'user_id'  => auth()->id(),
                'title'    => 'Janm Mahina — ' . count($cardsInput) . ' mahine — ' . now()->format('d M'),
                'type'     => self::TYPE,
                'category' => 'Janm Mahina',
                'language' => $data['language'] ?? 'gujarati',
                'status'   => 'published',
                'tts_mode' => 'music', // naye cards: Reel Audio pehle se "Music only" (page par badal sakte ho)
            ]);
            $part = $story->parts()->create(['sort_order' => 1, 'body' => 'Janm Mahina']);

            foreach ($cardsInput as $cardItem) {
                $decoded = $this->decodeDataUrl($cardItem['image']);
                if (! $decoded) {
                    continue;
                }

                $path = 'cards/' . Str::uuid() . '.' . $decoded['ext'];
                Storage::disk('public')->put($path, $decoded['binary']);

                $tags = trim((string) ($cardItem['hashtags'] ?? ''));
                $caption = trim(($cardItem['caption'] ?? '') . ($tags !== '' ? "\n\n" . $tags : ''));

                $part->cards()->create([
                    'sort_order' => $cardItem['order'],
                    'image_path' => $path,
                    'text'       => $cardItem['text'],
                    'ig_caption' => $caption !== '' ? $caption : null,
                ]);
            }

            return response()->json([
                'ok'         => true,
                'collection' => $story->id,
                'redirect'   => route('admin.janm_mahina.show', $story),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    protected function decodeDataUrl(string $dataUrl): ?array
    {
        if (preg_match('/^data:image\/(png|webp|jpeg|jpg);base64,(.+)$/s', trim($dataUrl), $m)) {
            $binary = base64_decode(str_replace(' ', '+', $m[2]), true);
            if ($binary === false) {
                return null;
            }
            $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);

            return ['ext' => $ext, 'binary' => $binary];
        }

        return null;
    }
}
