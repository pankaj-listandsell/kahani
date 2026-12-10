@extends('layouts.admin')
@section('title', $story->title)

@section('content')
<div class="max-w-5xl">
    @php
        $routeBase = $routeBase ?? 'admin.salah';
        $isRomance = $routeBase === 'admin.romance';
        $isDharmik = $routeBase === 'admin.dharmik';
        $icon = $isRomance ? '🔞' : ($isDharmik ? '🙏' : '💬');
        $studio = $isRomance ? 'Adult Kahani' : ($isDharmik ? 'Dharmik Card Studio' : 'Salah Studio');
    @endphp
    <a href="{{ route($routeBase . '.index') }}" class="text-sm text-slate-500 hover:text-sky-700">← {{ $icon }} {{ $studio }}</a>

    <div class="flex items-start justify-between gap-4 mt-2 mb-6 flex-wrap">
        <div>
            <h2 class="text-xl font-bold">{{ $icon }} {{ $story->title }}</h2>
            <p class="text-slate-500 mt-1 text-sm">{{ $cards->count() }} {{ $isRomance ? 'kahani' : ($isDharmik ? 'dharmik' : 'advice') }} cards · {{ ucfirst($story->status) }}</p>
        </div>
        <form method="POST" action="{{ route($routeBase . '.destroy', $story) }}"
              onsubmit="return confirm('Poori collection delete karein?')">
            @csrf @method('DELETE')
            <button class="px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 text-sm">🗑 Delete</button>
        </form>
    </div>

    {{-- Reel & auto-post settings --}}
    <div class="mb-6">
        @include('admin.partials._reel_settings')
    </div>

    @if ($cards->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">Koi card nahi.</div>
    @else
        <form id="bulkCardsForm" method="POST" action="{{ route('admin.cards.bulk_destroy') }}">
            @csrf
            <div class="flex items-center justify-between gap-3 mb-4 bg-white border border-slate-200 rounded-xl p-3 shadow-sm flex-wrap">
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none">
                    <input type="checkbox" id="selectAllCards" class="rounded border-slate-300 accent-amber-600 w-4 h-4 cursor-pointer">
                    <span>Select All Cards ({{ $cards->count() }})</span>
                </label>
                <button type="button" id="bulkDeleteCardsBtn" disabled
                        class="text-xs font-bold text-white bg-red-600 hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed px-3.5 py-1.5 rounded-lg shadow-sm transition flex items-center gap-1.5">
                    <span>🗑</span> Delete Selected Cards (<span id="selectedCardsCount">0</span>)
                </button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                @foreach ($cards as $i => $card)
                    <div data-fb-share="{{ route('admin.cards.share_caption', $card) }}" class="bg-white rounded-xl border border-slate-200 p-2 shadow-sm relative">
                        <div class="flex items-center justify-between mb-1">
                            <label class="flex items-center gap-1 cursor-pointer">
                                <input type="checkbox" name="ids[]" value="{{ $card->id }}" class="bulk-card rounded border-slate-300 accent-amber-600 w-4 h-4 cursor-pointer">
                                <span class="text-[11px] font-bold text-amber-600">{{ $icon }} Card {{ $i + 1 }}</span>
                            </label>
                        </div>
                        @php
                            $prebuilt = \App\Support\PrebuiltReel::path($card);
                            $hasCover = $prebuilt && $card->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($card->image_path);
                        @endphp
                        <div class="media-slot">
                            @if ($prebuilt)
                                {{-- 🎬 Animated video (cover = poster) — auto-post yahi MP4 bhejta hai --}}
                                <video controls playsinline preload="none" @if ($hasCover) poster="{{ asset('storage/' . $card->image_path) }}" @endif
                                       src="{{ asset('storage/' . $prebuilt) }}" class="w-full rounded-lg border border-slate-100"></video>
                            @else
                            <a href="{{ asset('storage/' . $card->image_path) }}" target="_blank">
                                <img src="{{ asset('storage/' . $card->image_path) }}" class="w-full rounded-lg border border-slate-100" alt="Card">
                            </a>
                            @endif
                        </div>
                        <div class="flex items-center justify-center gap-2 mt-2 text-xs">
                            <span class="{{ $card->isPosted() ? '' : 'opacity-25 grayscale' }}" title="Instagram">📸</span>
                            <span class="{{ $card->isYtPosted() ? '' : 'opacity-25 grayscale' }}" title="YouTube">▶️</span>
                            <span class="{{ $card->isFbPosted() ? '' : 'opacity-25 grayscale' }}" title="Facebook">📘</span>
                        </div>
                        @if ($prebuilt)
                            <a href="{{ asset('storage/' . $prebuilt) }}" download
                               class="block mt-2 text-center text-[11px] bg-fuchsia-600 hover:bg-fuchsia-700 text-white font-bold rounded px-2 py-1.5">⬇ Video (MP4)</a>
                            @if ($card->image_path)
                                <a href="{{ asset('storage/' . $card->image_path) }}" download
                                   class="rc-cover-link block text-center text-[11px] text-fuchsia-600 hover:underline mt-1 font-medium {{ $hasCover ? '' : 'hidden' }}">⬇ Cover</a>
                            @endif
                            @include('admin.partials._reel_cover_actions', ['card' => $card, 'hasCover' => $hasCover])
                        @else
                        <button type="button"
                                class="gen-reel mt-2 w-full text-[11px] bg-amber-600 hover:bg-amber-700 text-white font-bold rounded px-2 py-1.5"
                                data-url="{{ route('admin.cards.reel', $card) }}">▶ Generate Reel</button>
                        <a href="{{ asset('storage/' . $card->image_path) }}" download
                           class="block text-center text-[11px] text-amber-600 hover:underline mt-1 font-medium">⬇ Image</a>
                        @endif
                        <button type="button" onclick="if(confirm('Ye card delete karein?')) document.getElementById('card-del-{{ $card->id }}').submit();"
                                class="w-full text-[11px] text-red-600 hover:bg-red-50 rounded px-2 py-1 mt-1 font-semibold">
                            🗑 Remove
                        </button>
                    </div>
                @endforeach
            </div>
        </form>

        {{-- Hidden Individual Card Delete Forms --}}
        @foreach ($cards as $card)
            <form id="card-del-{{ $card->id }}" method="POST" action="{{ route('admin.cards.destroy', $card) }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endforeach

        <p class="text-xs text-slate-400 mt-4">{{ $isRomance ? 'Har card ek poori kahani hai.' : ($isDharmik ? 'Har card ek dharmik mahiti card hai.' : 'Har card ek reader ka sawaal + salah hai.') }} Auto-post inhe drip post karta hai.</p>
    @endif
</div>

@push('scripts')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    document.querySelectorAll('.gen-reel').forEach(btn => {
        btn.addEventListener('click', async () => {
            const cell = btn.closest('div'); const lbl = btn.textContent;
            btn.disabled = true; btn.textContent = '⏳ Reel ban rahi hai…';
            try {
                const r = await fetch(btn.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
                const d = await r.json();
                if (d.ok) {
                    const slot = cell.querySelector('.media-slot');
                    slot.innerHTML = '<video controls playsinline class="w-full rounded-lg border border-slate-100" src="' + d.url + '?t=' + Date.now() + '"></video>';
                    slot.querySelector('video').play().catch(() => {});
                    btn.textContent = '🔄 Dobara banao';
                } else { btn.textContent = '⚠ ' + (d.error || 'Fail'); setTimeout(() => { btn.textContent = lbl; }, 3000); }
            } catch (e) { btn.textContent = '⚠ Error'; setTimeout(() => { btn.textContent = lbl; }, 3000); }
            btn.disabled = false;
        });
    });

    // ---------- Bulk Delete Cards ----------
    const selectAllCards = document.getElementById('selectAllCards');
    const bulkDeleteCardsBtn = document.getElementById('bulkDeleteCardsBtn');
    const selectedCardsCount = document.getElementById('selectedCardsCount');
    const bulkCardsForm = document.getElementById('bulkCardsForm');

    if (selectAllCards && bulkCardsForm) {
        const updateCardsState = () => {
            const items = bulkCardsForm.querySelectorAll('.bulk-card');
            const checked = bulkCardsForm.querySelectorAll('.bulk-card:checked');
            if (selectedCardsCount) selectedCardsCount.textContent = checked.length;
            if (bulkDeleteCardsBtn) bulkDeleteCardsBtn.disabled = checked.length === 0;
            if (selectAllCards) {
                selectAllCards.checked = items.length > 0 && checked.length === items.length;
                selectAllCards.indeterminate = checked.length > 0 && checked.length < items.length;
            }
        };

        selectAllCards.addEventListener('change', () => {
            bulkCardsForm.querySelectorAll('.bulk-card').forEach(cb => cb.checked = selectAllCards.checked);
            updateCardsState();
        });

        bulkCardsForm.querySelectorAll('.bulk-card').forEach(cb => {
            cb.addEventListener('change', updateCardsState);
        });

        if (bulkDeleteCardsBtn) {
            bulkDeleteCardsBtn.addEventListener('click', () => {
                const count = bulkCardsForm.querySelectorAll('.bulk-card:checked').length;
                if (count > 0 && confirm(`Kya aap sach me chune hue ${count} cards ko delete karna chahte hain?`)) {
                    bulkDeleteCardsBtn.disabled = true;
                    bulkDeleteCardsBtn.textContent = '⏳ Deleting…';
                    bulkCardsForm.submit();
                }
            });
        }
    }
})();
</script>
@endpush
@endsection
