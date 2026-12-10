@extends('layouts.admin')
@section('title', $story->title)

@section('content')
<div class="max-w-5xl">
    <a href="{{ route('admin.varshphal.index') }}" class="text-sm text-slate-500 hover:text-sky-700">← 🔮 Varshphal</a>

    <div class="flex items-start justify-between gap-4 mt-2 mb-6 flex-wrap">
        <div>
            <h2 class="text-xl font-bold">🔮 {{ $story->title }}</h2>
            <p class="text-slate-500 mt-1 text-sm">{{ $cards->count() }} cards · {{ ucfirst($story->status) }}</p>
        </div>
        <form method="POST" action="{{ route('admin.varshphal.destroy', $story) }}"
              onsubmit="return confirm('Poori collection delete karein?')">
            @csrf @method('DELETE')
            <button class="px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 text-sm">🗑 Delete</button>
        </form>
    </div>

    {{-- Reel & auto-post settings --}}
    <div class="mb-6">
        @include('admin.partials._reel_settings')
    </div>

    {{-- Auto-post kram --}}
    @php
        $vpUid = auth()->id();
        $vpNext = collect(['instagram' => 'ig_status', 'facebook' => 'fb_status', 'youtube' => 'yt_status'])
            ->map(function ($col) use ($cards) {
                $order = array_map('strtolower', \App\Services\VarshphalService::RASHIS);
                $c = $cards->filter(fn ($c) => $c->{$col} === null)
                    ->sortBy(function ($c) use ($order) {
                        preg_match('#^cards/vp-([a-z]+)-#', (string) $c->image_path, $rm);
                        return array_search($rm[1] ?? '', $order, true);
                    })->first();
                preg_match('#^cards/vp-([a-z]+)-#', (string) $c?->image_path, $rm);
                return $c ? ucfirst($rm[1] ?? '?') : '✅ sab ho gayi';
            });
    @endphp
    <div class="mb-6">@include('admin.varshphal._schedule')</div>

    @if ($cards->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">Koi card nahi.</div>
    @else
        <form id="bulkCardsForm" method="POST" action="{{ route('admin.cards.bulk_destroy') }}">
            @csrf
            <div class="flex items-center justify-between gap-3 mb-4 bg-white border border-slate-200 rounded-xl p-3 shadow-sm flex-wrap">
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none">
                    <input type="checkbox" id="selectAllCards" class="rounded border-slate-300 accent-purple-600 w-4 h-4 cursor-pointer">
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
                                <input type="checkbox" name="ids[]" value="{{ $card->id }}" class="bulk-card rounded border-slate-300 accent-purple-600 w-4 h-4 cursor-pointer">
                                @php
                                    $mp4 = \App\Support\PrebuiltReel::path($card);
                                    $hasCover = $card->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($card->image_path);
                                    preg_match('#^cards/vp-([a-z]+)-#', (string) $card->image_path, $rm);
                                @endphp
                                <span class="text-[11px] font-bold text-purple-600">🔮 {{ ucfirst($rm[1] ?? 'Video ' . ($i + 1)) }}</span>
                            </label>
                        </div>
                        <div class="media-slot">
                            @if ($mp4)
                                <video controls playsinline preload="none" class="w-full rounded-lg border border-slate-100"
                                       @if ($hasCover) poster="{{ asset('storage/' . $card->image_path) }}" @endif src="{{ asset('storage/' . $mp4) }}"></video>
                            @else
                                <img src="{{ asset('storage/' . $card->image_path) }}" class="w-full rounded-lg border border-slate-100" alt="Card">
                            @endif
                        </div>
                        <div class="flex items-center justify-center gap-2 mt-2 text-xs">
                            <span class="{{ $card->isPosted() ? '' : 'opacity-25 grayscale' }}" title="Instagram">📸</span>
                            <span class="{{ $card->isYtPosted() ? '' : 'opacity-25 grayscale' }}" title="YouTube">▶️</span>
                            <span class="{{ $card->isFbPosted() ? '' : 'opacity-25 grayscale' }}" title="Facebook">📘</span>
                        </div>
                        @if ($mp4)
                            <div class="flex items-center justify-center gap-3 mt-2 text-[11px] font-medium text-purple-600">
                                <a href="{{ asset('storage/' . $mp4) }}" download class="hover:underline">⬇ Video</a>
                                @if ($card->image_path)
                                    <a href="{{ asset('storage/' . $card->image_path) }}" download class="rc-cover-link hover:underline {{ $hasCover ? '' : 'hidden' }}">⬇ Cover</a>
                                @endif
                            </div>
                            @include('admin.partials._reel_cover_actions', ['card' => $card, 'hasCover' => $hasCover])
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

        <p class="text-xs text-slate-400 mt-4">Har video ek rashi ka kundli varshphal hai (awaaz video me hi hai — Reel Audio setting iss par asar nahi karti). Auto-post inhe Mesh → Meen kram me, upar di gayi roz ki limit ke saath, reel ki tarah post karta hai. Kisi rashi ki video dobara banani ho to studio se "🎬 Video banao" — purani (agar post nahi hui) badal jaayegi.</p>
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
