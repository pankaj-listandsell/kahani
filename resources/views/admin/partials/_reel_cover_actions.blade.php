{{-- Video Reel card ke liye Cover Change (AI / Upload) aur Delete (bina cover ke post) controls --}}
@if (Route::has('admin.cards.cover.generate') && \App\Support\PrebuiltReel::is($card))
@php $hasCover = $hasCover ?? ($card->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($card->image_path)); @endphp
<details class="mt-1.5 text-[11px] reel-cover-box border border-slate-200 rounded-lg bg-slate-50/70">
    <summary class="cursor-pointer px-2 py-1 font-semibold text-slate-600 hover:text-slate-800 select-none text-center">
        🖼 Cover Badlo / Delete
    </summary>
    <div class="p-2 pt-1.5 space-y-1.5 border-t border-slate-200">
        <input type="text" maxlength="500" placeholder="Custom prompt (optional)"
               class="rc-prompt w-full rounded border border-slate-300 bg-white px-2 py-1 text-[11px]">
        <button type="button" data-url="{{ route('admin.cards.cover.generate', $card) }}"
                class="rc-gen w-full bg-violet-600 hover:bg-violet-700 text-white font-semibold rounded px-2 py-1 transition">
            🔄 Naya AI Cover
        </button>
        <div class="flex gap-1">
            <label class="flex-1 cursor-pointer text-center bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold rounded px-1.5 py-1 transition">
                📤 Upload
                <input type="file" accept="image/*" data-url="{{ route('admin.cards.cover.upload', $card) }}" class="rc-file hidden">
            </label>
            <button type="button" data-url="{{ route('admin.cards.cover.remove', $card) }}"
                    title="Cover image delete karo — post karte waqt cover nahi jaayegi"
                    class="rc-rm flex-1 bg-white hover:bg-red-50 border border-red-200 text-red-600 font-semibold rounded px-1.5 py-1 transition {{ $hasCover ? '' : 'hidden' }}">
                🗑 Delete Cover
            </button>
        </div>
        <p class="rc-msg text-[10px] text-slate-500 text-center empty:hidden"></p>
    </div>
</details>

@once
@push('scripts')
<script>
(function () {
    if (window.__reelCoverBound) return;
    window.__reelCoverBound = true;
    const CSRF = document.querySelector('meta[name=csrf-token]')?.content || '';

    function applyCover(box, url, text) {
        const card = box.closest('[data-fb-share]');
        const video = card?.querySelector('video');
        if (video) {
            if (url) video.setAttribute('poster', url);
            else video.removeAttribute('poster');
        }
        const dl = card?.querySelector('.rc-cover-link');
        if (dl) {
            if (url) { dl.setAttribute('href', url); dl.classList.remove('hidden'); }
            else { dl.classList.add('hidden'); }
        }
        const rm = box.querySelector('.rc-rm');
        if (rm) rm.classList.toggle('hidden', !url);

        const msg = box.querySelector('.rc-msg');
        if (msg) { msg.textContent = text; msg.className = 'rc-msg text-[10px] text-emerald-700 text-center'; }
    }

    function setErr(box, text) {
        const msg = box.querySelector('.rc-msg');
        if (msg) { msg.textContent = '⚠ ' + text; msg.className = 'rc-msg text-[10px] text-red-600 text-center'; }
    }

    document.addEventListener('click', async (e) => {
        const gen = e.target.closest('.rc-gen');
        if (gen) {
            const box = gen.closest('.reel-cover-box');
            const msg = box.querySelector('.rc-msg');
            const orig = gen.textContent;
            gen.disabled = true; gen.textContent = '⏳ Ban raha hai…';
            if (msg) { msg.textContent = 'AI cover bana raha hai…'; msg.className = 'rc-msg text-[10px] text-slate-500 text-center'; }
            try {
                const prompt = box.querySelector('.rc-prompt')?.value?.trim() || '';
                const r = await fetch(gen.dataset.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ prompt }),
                });
                const d = await r.json();
                if (!d.ok) { setErr(box, d.error || 'Fail'); }
                else { applyCover(box, d.url, `✅ Cover badal gaya (${d.provider === 'cloudflare' ? 'Cloudflare' : 'Pollinations'})`); }
            } catch (err) { setErr(box, 'Network error'); }
            gen.disabled = false; gen.textContent = orig;
            return;
        }

        const rm = e.target.closest('.rc-rm');
        if (rm) {
            if (!confirm('Cover image delete karni hai? Post karte waqt cover image nahi jaayegi.')) return;
            const box = rm.closest('.reel-cover-box');
            const orig = rm.textContent;
            rm.disabled = true; rm.textContent = '⏳…';
            try {
                const r = await fetch(rm.dataset.url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                const d = await r.json();
                if (!d.ok) { setErr(box, d.error || 'Fail'); }
                else { applyCover(box, null, '✅ Cover delete ho gaya — post par cover nahi jaayegi'); }
            } catch (err) { setErr(box, 'Network error'); }
            rm.disabled = false; rm.textContent = orig;
        }
    });

    document.addEventListener('change', async (e) => {
        const inp = e.target.closest('.rc-file');
        if (!inp || !inp.files?.length) return;
        const box = inp.closest('.reel-cover-box');
        const msg = box.querySelector('.rc-msg');
        if (msg) { msg.textContent = '⏳ Upload ho raha hai…'; msg.className = 'rc-msg text-[10px] text-slate-500 text-center'; }
        const fd = new FormData();
        fd.append('cover', inp.files[0]);
        try {
            const r = await fetch(inp.dataset.url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: fd,
            });
            const d = await r.json();
            if (!d.ok) { setErr(box, d.error || 'Upload fail'); }
            else { applyCover(box, d.url, '✅ Naya cover upload ho gaya'); }
        } catch (err) { setErr(box, 'Upload error'); }
        inp.value = '';
    });
})();
</script>
@endpush
@endonce
@endif
