<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\AiCaptionService;
use App\Services\FacebookService;
use App\Services\GeminiTtsService;
use App\Services\ImageService;
use App\Services\InstagramService;
use App\Services\YoutubeService;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CardController extends Controller
{
    public function __construct(private InstagramService $instagram)
    {
    }

    /**
     * Card editor page — yahan text cards preview aur generate hote hain.
     */
    public function editor(Part $part)
    {
        $this->authorize('update', $part->story);

        $part->load('cards', 'story');

        return view('admin.cards.editor', compact('part'));
    }

    /**
     * Browser se bana hua ek card (PNG base64) save karo.
     * Pehle card (reset=1) ke saath purane saare cards delete ho jaate hain.
     */
    public function store(Request $request, Part $part)
    {
        $this->authorize('update', $part->story);

        $data = $request->validate([
            'image'  => ['required', 'string'],   // data:image/png;base64,....
            'order'  => ['required', 'integer', 'min:1'],
            'reset'  => ['nullable', 'boolean'],
            'text'   => ['nullable', 'string'],   // card ka raw text (voice-over ke liye)
        ]);

        // Naya set shuru — purane cards + unki saari files (image/JPEG/MP4) hata do
        if ($request->boolean('reset')) {
            foreach ($part->cards as $old) {
                $this->instagram->deleteMediaFiles($old);
            }
            $part->cards()->delete();
        }

        $binary = $this->decodeDataUrl($data['image']);
        if ($binary === null) {
            return response()->json(['ok' => false, 'error' => 'Invalid image data'], 422);
        }

        $path = 'cards/' . Str::uuid() . '.png';
        Storage::disk('public')->put($path, $binary);

        $card = $part->cards()->create([
            'sort_order' => $data['order'],
            'image_path' => $path,
            'text'       => $data['text'] ?? null,
        ]);

        // Auto Instagram caption + hashtags (Studio jaisa) — pehle card (reset) par
        // ek baar AI se banao, baaki cards me wahi reuse karo (quota-friendly).
        // Fail ho to chhod do — card fir bhi save (post ke time default caption banega).
        try {
            $caption = $request->boolean('reset')
                ? app(AiCaptionService::class)->forCard($card, true)
                : $part->cards()->whereNotNull('ig_caption')->value('ig_caption');

            if (filled($caption)) {
                $card->update(['ig_caption' => $caption]);
            }
        } catch (\Throwable $e) {
            // caption optional — card save rahega
        }

        return response()->json([
            'ok'    => true,
            'count' => $part->cards()->count(),
        ]);
    }

    /**
     * Is part ke saare cards delete karo.
     */
    public function clear(Part $part)
    {
        $this->authorize('update', $part->story);

        foreach ($part->cards as $card) {
            $this->instagram->deleteMediaFiles($card);
        }
        $part->cards()->delete();

        return back()->with('success', 'All cards deleted.');
    }

    /**
     * "📤 Facebook pe Share" button ke liye caption (personal profile pe manual share).
     * Wahi caption jo Page auto-post me jaati — saved ig_caption / AI / fallback + FB hashtags.
     */
    public function shareCaption(PartCard $card, FacebookService $facebook)
    {
        $story = $card->part->story;
        $this->authorize('update', $story);

        try {
            $caption = $facebook->forUser($story->user_id)->buildCaption($card);
        } catch (\Throwable $e) {
            $caption = (string) $story->title;
        }

        return response()->json(['caption' => $caption]);
    }

    /**
     * Ek particular card delete karo (uski saari media files ke saath).
     */
    public function destroy(PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        $this->instagram->deleteMediaFiles($card);
        $card->delete();

        return back()->with('success', 'Card deleted.');
    }

    /**
     * Multiple cards ko ek saath delete karo.
     */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:part_cards,id'],
        ]);

        $cards = PartCard::with('part.story')->whereIn('id', $data['ids'])->get();
        $count = 0;

        foreach ($cards as $card) {
            if (! auth()->user()->isAdmin() && $card->part->story->user_id !== auth()->id()) {
                continue;
            }
            $this->instagram->deleteMediaFiles($card);
            $card->delete();
            $count++;
        }

        return back()->with('success', "{$count} cards successfully delete ho gaye.");
    }

    /**
     * Ek card ka reel (720x1280 mp4, voice-mode ON ho to voice-over ke saath)
     * bana ke uska URL do — page par preview/check karne ke liye.
     */
    public function reel(PartCard $card, YoutubeService $youtube, GeminiTtsService $tts)
    {
        $story = $card->part->story;
        $this->authorize('update', $story);

        @set_time_limit(300);

        // Voice mode ON + text ho to pehle voice prime/detect karo — taaki agar
        // Gemini TTS ka quota/limit khatam ho to user ko clear warning mile
        // (warna chup-chaap silent video ban jaata hai). Success par cache ho jaata
        // hai, to neeche mp4ForCard wahi reuse karega (dobara API call nahi).
        $warning = null;
        $mode = Setting::getFor($story->user_id, 'tts_audio_mode', 'music');
        if ($mode !== 'music' && ! $card->hasSilentReel() && filled($card->text) && $tts->isConfigured()) {
            // Style + language wahi hon jo reel builder use karta hai — warna TTS
            // cache miss ho jaata hai aur ek hi card par do Gemini call lag jaati hain.
            $style = $story->voiceStyle();
            try {
                $tts->speak(
                    $card->text,
                    Setting::getFor($story->user_id, 'tts_voice') ?: null,
                    $style,
                    $story->language ?: 'hindi',
                );
            } catch (\Throwable $e) {
                $warning = 'Voice add nahi hui — Gemini TTS ka limit/quota khatam (free tier: 10 voice/din). '
                    . 'Video bina voice ke bana hai.';
            }
        }

        try {
            $mp4 = $youtube->forUser($story->user_id)->mp4ForCard($card);

            return response()->json(['ok' => true, 'url' => asset('storage/' . $mp4), 'warning' => $warning]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Video Reel card ki cover image AI se badlo (same image_path overwrite — video safe rehta hai).
     */
    public function coverGenerate(Request $request, PartCard $card, ImageService $images)
    {
        $story = $card->part?->story;
        $this->authorize('update', $story);

        if (! PrebuiltReel::is($card)) {
            return response()->json(['ok' => false, 'error' => 'Sirf video cards ka cover badal sakte hain.'], 422);
        }

        $data = $request->validate([
            'prompt' => ['nullable', 'string', 'max:500'],
        ]);

        @set_time_limit(180);
        [$w, $h] = ImageService::reelDimensionsFor($story?->type);
        $title   = trim((string) ($data['prompt'] ?? '')) ?: trim(strtok((string) $card->text, "\n") ?: (string) $story?->title);
        $context = trim((string) ($data['prompt'] ?? '')) !== '' ? '' : (string) $card->text;

        try {
            $provider = $images->saveAiReelCover(
                $card->image_path,
                $title,
                $context,
                auth()->id(),
                null,
                ImageService::studioForType($story?->type),
                $w,
                $h,
            );

            return response()->json([
                'ok'       => true,
                'url'      => asset('storage/' . $card->image_path) . '?v=' . time(),
                'provider' => $provider,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Video Reel card ki apni cover image upload karo (exact video size me crop karke overwrite).
     */
    public function coverUpload(Request $request, PartCard $card, ImageService $images)
    {
        $story = $card->part?->story;
        $this->authorize('update', $story);

        if (! PrebuiltReel::is($card)) {
            return response()->json(['ok' => false, 'error' => 'Sirf video cards ka cover badal sakte hain.'], 422);
        }

        $request->validate([
            'cover' => ['required', 'image', 'max:8192'],
        ]);

        $bytes = @file_get_contents($request->file('cover')->getRealPath());
        if ($bytes === false || $bytes === '') {
            return response()->json(['ok' => false, 'error' => 'Image file padh nahi paaye.'], 422);
        }

        [$w, $h] = ImageService::reelDimensionsFor($story?->type);

        try {
            $images->saveUploadedReelCover($card->image_path, $bytes, $w, $h);

            return response()->json([
                'ok'  => true,
                'url' => asset('storage/' . $card->image_path) . '?v=' . time(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Video Reel card ki cover image delete karo — video safe rehta hai aur post par cover nahi jaayegi.
     */
    public function coverRemove(PartCard $card)
    {
        $story = $card->part?->story;
        $this->authorize('update', $story);

        if (! PrebuiltReel::is($card)) {
            return response()->json(['ok' => false, 'error' => 'Sirf video cards ka cover delete kar sakte hain.'], 422);
        }

        $disk = Storage::disk('public');
        if ($card->image_path && $disk->exists($card->image_path)) {
            $disk->delete($card->image_path);
        }

        return response()->json(['ok' => true, 'removed' => true]);
    }

    /**
     * "data:image/png;base64,xxxx" ko binary mein badlo.
     */
    private function decodeDataUrl(string $dataUrl): ?string
    {
        if (! preg_match('/^data:image\/png;base64,/', $dataUrl)) {
            return null;
        }

        $base64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $binary = base64_decode($base64, true);

        return $binary === false ? null : $binary;
    }
}
