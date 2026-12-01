{{-- 📤 Apni video (jaise intro reel) → ek click me Instagram Reel + Story --}}
<details class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
    <summary class="cursor-pointer font-bold text-slate-800 text-sm">📤 Apni video Instagram par post karo (Reel + Story, ek click me)</summary>
    <form method="POST" action="{{ route('admin.varshphal.post_custom') }}" enctype="multipart/form-data"
          class="mt-4 grid gap-4 sm:grid-cols-2 text-sm"
          onsubmit="const b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='⏳ Post ho raha hai… (1–3 min, page band mat kariye)';">
        @csrf
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">🎬 Video (MP4, 60 sec tak — Story ke liye)</label>
            <input type="file" name="video" accept="video/mp4,video/quicktime" required
                   class="block w-full text-xs border border-slate-300 rounded-lg p-2">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">🖼 Cover image (optional — na do to pehla frame)</label>
            <input type="file" name="cover" accept="image/*"
                   class="block w-full text-xs border border-slate-300 rounded-lg p-2">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-bold text-slate-600 mb-1">✍️ Caption (hashtag bhi yahin)</label>
            <textarea name="caption" rows="6" maxlength="2200" class="w-full border border-slate-300 rounded-lg p-2 text-sm"
                      placeholder="🔮 साल 2027 आपकी राशि के लिए कैसा रहेगा?…">{{ old('caption') }}</textarea>
        </div>
        <div class="sm:col-span-2 flex flex-wrap items-center gap-5">
            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="reel" value="1" checked class="w-4 h-4 accent-purple-600"> 🎞 Reel</label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="story" value="1" checked class="w-4 h-4 accent-purple-600"> ⭕ Story</label>
            <button type="submit" class="ml-auto px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-semibold disabled:opacity-60">📤 Abhi post karo</button>
        </div>
        <p class="sm:col-span-2 text-xs text-slate-500">
            Jis account se login hain usi ke Instagram par jaayegi. Ye video auto-post me nahi jaati — sirf is button se.
            Post ke baad profile par reel ko Pin aap Instagram app se kariye (API se pin nahi hota).
        </p>
    </form>
</details>
