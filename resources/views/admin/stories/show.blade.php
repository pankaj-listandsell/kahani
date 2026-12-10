@extends('layouts.admin')
@section('title', $story->title)

@section('content')
<div class="flex items-start justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.stories.index') }}" class="text-sm text-slate-500 hover:text-rose-700">← All Stories</a>
        <h2 class="text-xl font-bold mt-2">{{ $story->title }}</h2>
        <p class="text-slate-500 mt-1">{{ $story->description }}</p>
    </div>
    <div class="flex flex-col gap-2 text-sm shrink-0">
        <a href="{{ route('admin.stories.edit', $story) }}" class="text-center px-4 py-2 border border-slate-300 rounded-lg hover:bg-slate-50">Edit Story</a>
        {{-- Route na mile (routes/web.php upload na hui / route cache) to page crash na ho — button bas na dikhe --}}
        @if (Route::has('admin.stories.clean_words'))
            <form method="POST" action="{{ route('admin.stories.clean_words', $story) }}"
                  onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='⏳ AI shabd tapasi rahyu che…'">
                @csrf
                <button class="w-full px-4 py-2 border border-amber-300 text-amber-700 rounded-lg hover:bg-amber-50">🚫 Ashleel shabd badlo</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.stories.destroy', $story) }}" onsubmit="return confirm('This will delete the whole story and all its parts. Are you sure?')">
            @csrf @method('DELETE')
            <button class="w-full px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50">Delete Story</button>
        </form>
    </div>
</div>

{{-- Cover Image — 9:16, reel/Short ka cover (khud upload) --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h3 class="font-semibold mb-1">🖼️ Cover Image</h3>
    <p class="text-sm text-slate-500 mb-4">
        9:16 image upload karo. Yahi image Instagram/YouTube <b>reel/Short ka cover</b> (thumbnail) banegi.
    </p>
    <div class="flex flex-col sm:flex-row gap-5">
        <div class="shrink-0">
            @if ($story->cover_image)
                <img src="{{ asset('storage/' . $story->cover_image) }}"
                     class="w-40 rounded-lg border border-slate-200 object-cover" style="aspect-ratio:9/16;" alt="Cover">
                @if (Route::has('admin.stories.cover.remove'))
                    <form method="POST" action="{{ route('admin.stories.cover.remove', $story) }}" class="mt-2"
                          onsubmit="return confirm('Cover image hatani hai?')">
                        @csrf @method('DELETE')
                        <button class="w-40 text-xs font-semibold text-red-600 hover:bg-red-50 border border-red-200 rounded-lg py-1.5 transition">
                            🗑 Remove Cover
                        </button>
                    </form>
                @endif
            @else
                <div class="w-40 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center text-slate-400 text-sm"
                     style="aspect-ratio:9/16;">Koi cover nahi</div>
            @endif
        </div>
        <div class="flex-1 space-y-4">
            {{-- Khud se image upload karo --}}
            <form method="POST" action="{{ route('admin.stories.cover.upload', $story) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-sm font-medium mb-1">📤 Apni image upload karo (best: 9:16, e.g. 1080×1920)</label>
                    <input type="file" name="cover_file" accept="image/*" required
                           class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100 file:px-4 file:py-2 file:text-amber-800">
                    <p class="text-xs text-slate-500 mt-1">JPG/PNG chalega. Reel cover ke liye JPG behtar hai. Max 5 MB.</p>
                </div>
                <button class="bg-slate-800 hover:bg-slate-900 text-white font-medium rounded-lg px-5 py-2.5 text-sm">
                    📤 Upload Cover Image
                </button>
            </form>

            {{-- AI se 9:16 Cover Image banao (Cloudflare Workers AI + Pollinations fallback) --}}
            @if (Route::has('admin.stories.cover.generate'))
                <div class="border-t border-slate-100 pt-4"
                     id="coverAi"
                     data-generate="{{ route('admin.stories.cover.generate', $story) }}">
                    <label class="block text-sm font-medium mb-1">✨ Ya AI se 9:16 Cover Image banao</label>
                    <div class="flex gap-2">
                        <input type="text" id="aiCoverPrompt" maxlength="500"
                               placeholder="Prompt (khaali chhodo to kahani ke title se khud scene banega)"
                               class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="button" id="aiCoverGo"
                                class="bg-violet-600 hover:bg-violet-700 text-white font-medium rounded-lg px-4 py-2 text-sm shrink-0">
                            ✨ AI Cover Banao
                        </button>
                    </div>
                    <p id="aiCoverMsg" class="text-xs text-slate-500 mt-1.5"></p>
                </div>
            @endif

            {{-- Pixabay se free cover photo --}}
            <div class="border-t border-slate-100 pt-4"
                 id="coverPix"
                 data-search="{{ route('admin.stories.cover.search', $story) }}"
                 data-pick="{{ route('admin.stories.cover.pick', $story) }}">
                <label class="block text-sm font-medium mb-1">🔍 Ya Pixabay se free photo chuno</label>
                <div class="flex gap-2">
                    <input type="text" id="pixQ" list="pixList" placeholder="{{ trim($story->category . ' ' . $story->title) }}"
                           class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <datalist id="pixList">
                        @foreach ([
                            'lonely road', 'night sky moon', 'rain window', 'foggy forest', 'old temple',
                            'village india', 'candle dark', 'sunrise mountain', 'empty house', 'train track',
                            'children playing', 'grandmother hands', 'diya lamp', 'river sunset',
                        ] as $s)
                            <option value="{{ $s }}">
                        @endforeach
                    </datalist>
                    <button type="button" id="pixGo"
                            class="bg-amber-600 hover:bg-amber-700 text-white rounded-lg px-4 py-2 text-sm">Search</button>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">
                    💡 Pixabay ANGREZI me hi theek dhoondhta hai — box par click karo to suggestions dikhengi.
                </p>
                <p id="pixMsg" class="text-xs text-slate-500 mt-2"></p>
                <div id="pixGrid" class="grid grid-cols-4 sm:grid-cols-6 gap-2 mt-2"></div>
                <p class="text-[11px] text-slate-400 mt-2">
                    Pixabay License — commercial use allowed, attribution zaroori nahi. Sirf khadi (9:16 jaisi) photos.
                </p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const box = document.getElementById('coverPix');
    if (!box) return;
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const msg = document.getElementById('pixMsg'), grid = document.getElementById('pixGrid');

    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        body: JSON.stringify(body),
    }).then(r => r.json());

    async function search() {
        msg.textContent = '🔍 Dhoondh rahe hain…'; grid.innerHTML = '';
        const d = await post(box.dataset.search, { query: document.getElementById('pixQ').value.trim() });
        if (!d.ok) { msg.textContent = '⚠ ' + (d.error || 'Fail'); return; }
        if (!d.results.length) { msg.textContent = 'Kuch nahi mila — dusre shabd try karo.'; return; }
        msg.textContent = `"${d.query}" — jo pasand ho us par click karo.`;
        grid.innerHTML = d.results.map(r =>
            `<button type="button" class="pk border border-slate-200 rounded-lg overflow-hidden hover:border-amber-500"
                     data-url="${r.full}" title="${r.tags}">
                <img src="${r.preview}" class="w-full h-20 object-cover" alt="">
             </button>`).join('');
    }

    document.getElementById('pixGo').addEventListener('click', search);
    document.getElementById('pixQ').addEventListener('keydown', e => { if (e.key === 'Enter') search(); });

    grid.addEventListener('click', async (e) => {
        const b = e.target.closest('.pk');
        if (!b) return;
        msg.textContent = '⏳ Cover set kar rahe hain…';
        const d = await post(box.dataset.pick, { url: b.dataset.url });
        msg.textContent = d.ok ? '✅ Cover set ho gaya!' : '⚠ ' + (d.error || 'Fail');
        if (d.ok) setTimeout(() => window.location.reload(), 700);
    });

    const aiBox = document.getElementById('coverAi');
    if (aiBox) {
        const aiBtn = document.getElementById('aiCoverGo');
        const aiInput = document.getElementById('aiCoverPrompt');
        const aiMsg = document.getElementById('aiCoverMsg');

        async function genCover() {
            aiBtn.disabled = true;
            aiBtn.textContent = '⏳ Ban raha hai…';
            aiMsg.textContent = '🎨 AI 9:16 cover image bana raha hai (5–15 sec)…';
            try {
                const d = await post(aiBox.dataset.generate, { prompt: aiInput.value.trim() });
                if (!d.ok) {
                    aiMsg.textContent = '⚠ ' + (d.error || 'Fail');
                    return;
                }
                aiMsg.textContent = `✅ Cover ban gaya (${d.provider === 'cloudflare' ? 'Cloudflare Flux' : 'Pollinations'})!`;
                setTimeout(() => window.location.reload(), 600);
            } catch (e) {
                aiMsg.textContent = '⚠ Network error — dobara try karo.';
            } finally {
                aiBtn.disabled = false;
                aiBtn.textContent = '✨ AI Cover Banao';
            }
        }

        aiBtn.addEventListener('click', genCover);
        aiInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); genCover(); } });
    }
})();
</script>
@endpush

@php($part = $story->parts->first())

{{-- Reel & auto-post settings --}}
<div class="mb-4">
    @include('admin.partials._reel_settings')
</div>

{{-- Story ke cards (single part) --}}
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="flex items-center justify-between gap-3 mb-3 flex-wrap">
        <h3 class="text-lg font-semibold">🖼️ Cards</h3>
        @if ($part)
            <a href="{{ route('admin.parts.cards', $part) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg px-4 py-2">
                🖼️ Make / Edit Cards
            </a>
        @endif
    </div>

    @if (! $part)
        <div class="text-center text-slate-500 py-8">
            Story text nahi mila. <a href="{{ route('admin.stories.edit', $story) }}" class="text-rose-600 underline">Edit Story</a> me text daalo.
        </div>
    @else
        {{-- Story text preview --}}
        <p class="kahani-text text-slate-700 text-sm">{{ Str::limit($part->body, 300) }}</p>

        {{-- Saved cards preview --}}
        @if ($part->cards->isNotEmpty())
            <div class="mt-4">
                <p class="text-xs text-slate-500 mb-1">{{ $part->cards->count() }} cards ready:</p>
                <div class="flex gap-3 overflow-x-auto pb-1">
                    @foreach ($part->cards as $card)
                        <div data-fb-share="{{ route('admin.cards.share_caption', $card) }}" class="shrink-0 text-center w-24">
                            <div class="media-slot">
                                <a href="{{ asset('storage/' . $card->image_path) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $card->image_path) }}" class="w-24 rounded-lg border border-slate-200" alt="Card {{ $card->sort_order }}">
                                </a>
                            </div>
                            <button type="button"
                                    class="gen-reel mt-1 w-full text-[11px] bg-violet-600 hover:bg-violet-700 text-white rounded px-1 py-1"
                                    data-url="{{ route('admin.cards.reel', $card) }}">▶ Reel</button>
                            <a href="{{ asset('storage/' . $card->image_path) }}" download class="block text-[11px] text-rose-600 hover:underline mt-1">⬇ Download</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="text-xs text-amber-600 mt-4">⚠️ Abhi tak koi card nahi bana — "Make / Edit Cards" dabao.</p>
        @endif
    @endif
</div>

@push('scripts')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;

    document.querySelectorAll('.gen-reel').forEach(btn => {
        btn.addEventListener('click', async () => {
            const cell = btn.closest('div');
            const lbl = btn.textContent;
            btn.disabled = true;
            btn.textContent = '⏳…';

            try {
                const r = await fetch(btn.dataset.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                const d = await r.json();
                if (d.ok) {
                    const slot = cell.querySelector('.media-slot');
                    slot.innerHTML = '<video controls playsinline class="w-24 rounded-lg border border-slate-200"'
                        + ' src="' + d.url + '?t=' + Date.now() + '"></video>';
                    slot.querySelector('video').play().catch(() => {});
                    if (d.warning) slot.insertAdjacentHTML('beforeend',
                        '<p class="text-[10px] text-amber-600 mt-1 leading-tight">⚠ ' + d.warning + '</p>');
                    btn.textContent = '🔄 Dobara';
                } else {
                    btn.textContent = '⚠ ' + (d.error || 'Fail');
                    setTimeout(() => { btn.textContent = lbl; }, 3000);
                }
            } catch (e) {
                btn.textContent = '⚠ Error';
                setTimeout(() => { btn.textContent = lbl; }, 3000);
            }
            btn.disabled = false;
        });
    });
})();
</script>
@endpush
@endsection
