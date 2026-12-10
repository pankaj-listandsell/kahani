<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Story;
use App\Services\ImageService;
use App\Services\InstagramService;
use App\Services\PixabayService;
use App\Services\Scraper\StoryImporter;
use App\Services\StoryAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    public function __construct(
        private ImageService $imageService,
        private InstagramService $instagram,
    ) {
    }

    /**
     * Admin dashboard — saari kahaniyon ki list.
     */
    public function index()
    {
        // Sirf normal kahaniyan — shayari/joke/quote collections "Shayari & Jokes"
        // section me dikhte hain (purani rows type=story hoti hain).
        $query = Story::withCount('parts')
            ->where(fn ($q) => $q->where('type', 'story')->orWhereNull('type'))
            ->latest();

        // Regular user sirf apni stories dekhe; admin sabki
        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        $stories = $query->get();

        // Hataye gaye studios (menu se nikal diye) ka bacha hua data — index par
        // ek box me dikhao taaki ek click me app se delete ho sake.
        // Social par jo post ho chuka hai wo bulk-delete se nahi hatta.
        $removed = Story::withCount('cards')
            ->whereIn('type', Story::REMOVED_TYPES)
            ->when(! auth()->user()->isAdmin(), fn ($q) => $q->where('user_id', auth()->id()))
            ->get();

        return view('admin.stories.index', compact('stories', 'removed'));
    }

    public function create()
    {
        return view('admin.stories.create');
    }

    /**
     * Ek topic se AI (Gemini/Pollinations) se poori Hindi kahani generate karo.
     * JSON return karta hai — create form ke title/description/body fields bharne
     * ke liye (user review karke Save karta hai).
     */
    public function generateFromTopic(Request $request, StoryAiService $ai)
    {
        $data = $request->validate([
            'topic'    => ['nullable', 'string', 'max:500'],
            'genre'    => ['nullable', 'string', 'max:60'],
            'length'   => ['nullable', 'in:short,medium,long,1000,1500,8000,20000'],
            'language' => ['nullable', 'in:hindi,gujarati,hinglish'],
        ]);

        // Topic/type dono khaali → StoryAiService koi bhi real-life type khud chun leta hai
        try {
            $story = $ai->generate(
                $data['topic'] ?? '',
                $data['length'] ?? 'short',
                $data['language'] ?? 'hindi',
                $data['genre'] ?? '',
            );

            return response()->json(['ok' => true] + $story);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Dusri website (URL) se kahani(yan) import karo — Story + Part (draft).
     * Ek story URL, ya index/listing URL (--all) dono chalte hain.
     */
    public function import(Request $request, StoryImporter $importer)
    {
        $data = $request->validate([
            'url'      => ['required', 'url', 'max:500'],
            'all'      => ['nullable', 'boolean'],
            'limit'    => ['nullable', 'integer', 'min:1', 'max:200'],
            'language' => ['nullable', 'in:hindi,gujarati,hinglish'],
        ]);

        if (! $importer->scraperFor($data['url'])) {
            return back()->with('error', 'Is website ke liye abhi scraper nahi hai. (Support: hindikibindi.com)');
        }

        $r = $importer->import(
            url: $data['url'],
            userId: auth()->id(),
            language: $data['language'] ?? 'hindi',
            all: (bool) ($data['all'] ?? false),
            limit: (int) ($data['limit'] ?? 0),
        );

        $msg = "Import done — {$r['imported']} nayi, {$r['skipped']} pehle se thi, {$r['failed']} fail. "
            . 'Sab draft me hain — review karke publish karein.';

        // Fail hui to pehla error bhi dikhao (debug ke liye)
        if (! empty($r['errors'])) {
            $msg .= ' ⚠ ' . $r['errors'][0];
        }

        return back()->with($r['imported'] > 0 ? 'success' : 'error', $msg);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        // 🚫 Paste ki hui kahani — list + AI se ashleel shabd badlo
        [$data['title'], $body] = \App\Support\WordFilter::cleanArray([(string) $data['title'], (string) $data['body']]);
        $data['title'] = mb_substr($data['title'], 0, 255);
        unset($data['body']);

        $story = Story::create($data);

        // Har story ka 1 hi part — poori kahani isi Part 1 me
        $part = $story->parts()->create([
            'sort_order' => 1,
            'body'       => $body,
        ]);

        return redirect()
            ->route('admin.parts.cards', $part)
            ->with('success', 'Story ban gayi! Ab neeche cards banao. 🖼️ ' . \App\Support\WordFilter::lastSummary());
    }

    /**
     * 🚫 Pehle se saved kahani (title + saare parts) me ashleel shabd badlo — list + AI.
     * Bane hue card images purane text se hain — unhe dobara banana padega.
     */
    public function cleanWords(Story $story)
    {
        $this->authorize('update', $story);
        @set_time_limit(180);

        $story->load('parts');
        $parts = $story->parts->values();
        $before = array_merge([(string) $story->title], $parts->map(fn ($p) => (string) $p->body)->all());
        $after = \App\Support\WordFilter::cleanArray($before);

        $story->update(['title' => mb_substr($after[0], 0, 255)]);
        foreach ($parts as $k => $part) {
            $part->update(['body' => $after[$k + 1]]);
        }

        $changed = count(array_diff_assoc($after, $before));
        $summary = \App\Support\WordFilter::lastSummary();

        return back()->with(
            $changed ? 'success' : 'error',
            $changed
                ? "{$summary} Ab cards dobara banao — purane card images me abhi bhi purana text hai."
                : "Koi ashleel shabd nahi mila. {$summary}"
        );
    }

    /**
     * Ek kahani ke saare parts (admin view).
     */
    public function show(Story $story)
    {
        $this->authorize('view', $story);

        $story->load('parts.cards');

        return view('admin.stories.show', compact('story'));
    }

    public function edit(Story $story)
    {
        $this->authorize('update', $story);

        return view('admin.stories.edit', compact('story'));
    }

    public function update(Request $request, Story $story)
    {
        $this->authorize('update', $story);

        $data = $this->validated($request);
        [$data['title'], $body] = \App\Support\WordFilter::cleanArray([(string) $data['title'], (string) $data['body']]);
        $data['title'] = mb_substr($data['title'], 0, 255);
        unset($data['body']);

        $story->update($data);

        // Single part ka text update (na ho to bana do)
        $part = $story->parts()->orderBy('sort_order')->first();
        if ($part) {
            $part->update(['body' => $body]);
        } else {
            $story->parts()->create(['sort_order' => 1, 'body' => $body]);
        }

        return redirect()
            ->route('admin.stories.show', $story)
            ->with('success', 'Story updated. ' . \App\Support\WordFilter::lastSummary());
    }

    /**
     * Pollinations.ai se story-related 9:16 (1080x1920 ratio) cover image banao.
     * Yahi image Instagram reel ka cover (thumbnail) banegi.
     */
    /**
     * Is story/collection ke reels ka audio mode set karo (voice / voice_music /
     * music). null = user ka global setting use ho. Reel generate + auto-post
     * dono me yahi use hota hai.
     */
    public function audioMode(Request $request, Story $story)
    {
        $this->authorize('update', $story);

        $data = $request->validate([
            'tts_mode'  => ['nullable', 'in:voice,voice_music,music'],
            'tts_voice' => ['nullable', 'in:Kore,Aoede,Leda,Zephyr,Puck,Charon,Fenrir,Orus'],
        ]);

        $story->update([
            'tts_mode'  => $data['tts_mode'] ?: null,
            'tts_voice' => $data['tts_voice'] ?: null,
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Is story/collection ko kaunse platforms par auto-post karna hai
     * (instagram / youtube / facebook). null = sab platforms ("All"), [] = kisi par nahi.
     */
    public function platforms(Request $request, Story $story)
    {
        $this->authorize('update', $story);

        $request->validate([
            'platforms'   => ['nullable', 'array'],
            'platforms.*' => ['in:instagram,youtube,facebook'],
        ]);

        $raw = $request->input('platforms');
        $story->update(['platforms' => $raw === null ? null : array_values(array_unique($raw))]);

        return response()->json(['ok' => true]);
    }

    /**
     * Cover ke liye Pixabay par photo dhoondo — AI cover ka free alternative.
     * Query na di ho to story ke title/category se hi dhoondh lete hain.
     */
    public function coverSearch(Request $request, Story $story, PixabayService $pixabay)
    {
        $this->authorize('update', $story);

        $data = $request->validate([
            'query' => ['nullable', 'string', 'max:80'],
        ]);

        $query = trim((string) ($data['query'] ?? '')) ?: trim($story->category . ' ' . $story->title);

        try {
            return response()->json([
                'ok'      => true,
                'query'   => $query,
                'results' => $pixabay->searchPhotos($query),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Chuni hui Pixabay photo ko is story ka cover bana do. */
    public function coverPick(Request $request, Story $story, PixabayService $pixabay)
    {
        $this->authorize('update', $story);

        $data = $request->validate([
            'url' => ['required', 'url', 'max:500'],
        ]);

        try {
            $path = $pixabay->download($data['url'], 'covers');
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        // Purani cover + uska JPEG cache hata do
        $this->deleteOldCover($story);

        $story->update(['cover_image' => $path]);

        return response()->json(['ok' => true, 'url' => asset('storage/' . $path)]);
    }

    /**
     * Cloudflare Workers AI (+ Pollinations fallback) se 9:16 AI cover image banao.
     */
    public function coverGenerate(Request $request, Story $story)
    {
        $this->authorize('update', $story);

        $data = $request->validate([
            'prompt' => ['nullable', 'string', 'max:500'],
        ]);

        @set_time_limit(180);

        try {
            $res = $this->imageService->generateCover($story, $data['prompt'] ?? null, auth()->id());
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        $this->deleteOldCover($story);
        $story->update(['cover_image' => $res['path']]);

        return response()->json([
            'ok'       => true,
            'url'      => asset('storage/' . $res['path']),
            'provider' => $res['provider'],
        ]);
    }

    /**
     * Cover image khud se (file) upload karo — AI ka alternative.
     */
    public function uploadCover(Request $request, Story $story)
    {
        $this->authorize('update', $story);

        $request->validate([
            'cover_file' => ['required', 'image', 'max:5120'],
        ]);

        // Purani cover hata do
        $this->deleteOldCover($story);

        $path = $request->file('cover_file')->store('covers', 'public');
        $story->update(['cover_image' => $path]);

        return back()->with('success', 'Cover image upload ho gayi! 🖼️');
    }

    /** Story ki cover image delete karo. */
    public function removeCover(Story $story)
    {
        $this->authorize('update', $story);

        $this->deleteOldCover($story);
        $story->update(['cover_image' => null]);

        return back()->with('success', 'Cover image hata di gayi.');
    }

    private function deleteOldCover(Story $story): void
    {
        if (! $story->cover_image) {
            return;
        }

        Storage::disk('public')->delete($story->cover_image);
        $old = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $story->cover_image);
        if ($old && $old !== $story->cover_image) {
            Storage::disk('public')->delete($old);
        }
    }

    public function destroy(Story $story)
    {
        $this->authorize('delete', $story);

        $story->load('parts.cards');

        // Har part ki AI image + uske saare cards ki image/JPEG/reel MP4 delete karo
        foreach ($story->parts as $part) {
            $this->imageService->delete($part->image_path);

            foreach ($part->cards as $card) {
                $this->instagram->deleteMediaFiles($card);
            }
        }

        // Cover image + uska JPEG cache (reel cover ke liye banaya gaya)
        if ($story->cover_image) {
            Storage::disk('public')->delete($story->cover_image);

            $coverJpeg = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $story->cover_image);
            if ($coverJpeg && $coverJpeg !== $story->cover_image) {
                Storage::disk('public')->delete($coverJpeg);
            }
        }

        $story->delete(); // parts + cards cascade delete ho jaenge

        return redirect()
            ->route('admin.stories.index')
            ->with('success', 'Story deleted.');
    }

    /**
     * Multiple stories / collections ko ek saath delete karo.
     */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:stories,id'],
        ]);

        $stories = Story::with('parts.cards')->whereIn('id', $data['ids'])->get();
        $count = 0;

        foreach ($stories as $story) {
            if (! auth()->user()->isAdmin() && $story->user_id !== auth()->id()) {
                continue;
            }

            foreach ($story->parts as $part) {
                if ($part->image_path) {
                    Storage::disk('public')->delete($part->image_path);
                }
                foreach ($part->cards as $card) {
                    $this->instagram->deleteMediaFiles($card);
                }
            }

            if ($story->cover_image) {
                Storage::disk('public')->delete($story->cover_image);
                $coverJpeg = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $story->cover_image);
                if ($coverJpeg && $coverJpeg !== $story->cover_image) {
                    Storage::disk('public')->delete($coverJpeg);
                }
            }

            $story->delete();
            $count++;
        }

        return back()->with('success', "{$count} items successfully delete ho gaye.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'body'        => ['required', 'string'],
            'status'      => ['required', 'in:draft,published'],
            'language'    => ['nullable', 'in:hindi,gujarati,hinglish'],
        ]);

        $data['language'] = $data['language'] ?? 'hindi';

        return $data;
    }
}
