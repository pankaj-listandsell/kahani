<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Services\ImageService;
use App\Services\PixabayService;
use Illuminate\Http\Request;

/**
 * 🖼 Animation wale studios (Animated Katha, Quiz) ke scene ki tasveer:
 * Pixabay par dhoondo → chuni hui apne server par lao, AI se vector banao, ya apni upload karo.
 *
 * Tasveer apne hi domain se aani chahiye — doosre domain ki image canvas ko "taint" kar deti hai
 * aur browser usse video nahi bana pata. Files `toon-img/` me jaati hain (sirf video banate waqt
 * chahiye — media:prune ek hafte baad saaf kar deta hai).
 */
trait PicksSceneImages
{
    /** Pixabay par dhoondo (preview + full URL — chunne par hi download). */
    public function imageSearch(Request $request, PixabayService $pixabay)
    {
        $data = $request->validate(['query' => ['required', 'string', 'max:80']]);

        try {
            return response()->json(['ok' => true, 'results' => $pixabay->search($data['query'], 'all', 12)]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Chuni hui Pixabay tasveer apne server par. */
    public function imagePick(Request $request, PixabayService $pixabay)
    {
        $data = $request->validate(['url' => ['required', 'url', 'max:500']]);

        try {
            $path = $pixabay->download($data['url'], $this->sceneImageDir());

            return response()->json(['ok' => true, 'path' => $path, 'url' => asset('storage/' . $path)]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** ✨ Pixabay me sahi na mile to AI se flat vector tasveer (zaroorat par, button se). */
    public function imageAi(Request $request, ImageService $images)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:160']]);
        @set_time_limit(200);

        try {
            $path = $images->vector($data['subject'], $this->sceneImageDir());

            return response()->json(['ok' => true, 'path' => $path, 'url' => asset('storage/' . $path)]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Apni tasveer upload. */
    public function imageUpload(Request $request)
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192']]);
        $path = $request->file('image')->store($this->sceneImageDir(), 'public');

        return response()->json(['ok' => true, 'path' => $path, 'url' => asset('storage/' . $path)]);
    }

    protected function sceneImageDir(): string
    {
        return 'toon-img';
    }
}
