@extends('layouts.admin')
@section('title', $story->title)

@section('content')
<div class="max-w-5xl">
    <a href="{{ route('admin.rashifal.index') }}" class="text-sm text-slate-500 hover:text-sky-700">← 🔯 Aaj nu Rashifal</a>

    <div class="flex items-start justify-between gap-4 mt-2 mb-6 flex-wrap">
        <div>
            <h2 class="text-xl font-bold">🔯 {{ $story->title }}</h2>
            <p class="text-slate-500 mt-1 text-sm">{{ $cards->count() }} rashi cards · {{ ucfirst($story->status) }}</p>
        </div>
        <form method="POST" action="{{ route('admin.rashifal.destroy', $story) }}"
              onsubmit="return confirm('Ye rashifal delete karein?')">
            @csrf @method('DELETE')
            <button class="px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 text-sm">🗑 Delete</button>
        </form>
    </div>

    @if (in_array($story->type, ['rashifal_short', 'rashifal_week', 'rashifal_daily_video'], true))
        @php
            $isWeek = in_array($story->type, ['rashifal_week', 'rashifal_daily_video'], true);
            $isDailyWide = $story->type === 'rashifal_daily_video';
        @endphp
        {{-- 📺 YouTube Shorts / 🎬 Saptahik & Daily Full video — har part = ek video --}}
        <div class="space-y-4 mb-6">
            @foreach ($story->parts->sortBy('sort_order') as $part)
                @php
                    $first = $part->cards->sortBy('sort_order')->first();
                    $weekMp4Rel = $isWeek ? 'yt/week-' . $part->id . '.mp4' : null;
                    $hasWeekMp4 = $weekMp4Rel && \Illuminate\Support\Facades\Storage::disk('public')->exists($weekMp4Rel);
                    // Browser me bana animated video — server ise dobara waisa nahi bana sakta, isliye button nahi
                    $browserMade = $hasWeekMp4 && (json_decode((string) \Illuminate\Support\Facades\Storage::disk('public')->get('yt/week-' . $part->id . '.json'), true)['source'] ?? '') === 'browser';
                @endphp
                <div class="bg-white rounded-xl border border-red-200 p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-3">
                            @if ($isWeek && $part->image_path)
                                <a href="{{ asset('storage/' . $part->image_path) }}" target="_blank" title="Thumbnail">
                                    <img src="{{ asset('storage/' . $part->image_path) }}" class="h-16 aspect-video object-cover rounded border border-slate-200" alt="Thumbnail">
                                </a>
                            @endif
                            <div>
                            <h3 class="font-bold">{{ \App\Models\Story::rashiShortLabel($part->body) }} — {{ $isWeek ? 'YouTube Video (1 Saath MP4)' : 'YouTube Short' }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $part->cards->count() }} scenes •
                                @if ($hasWeekMp4)
                                    <span class="text-emerald-700 font-semibold">🎬 Poora MP4 Ready</span> •
                                @endif
                                @if ($first?->yt_status === 'posted')
                                    ✅ Upload ho gaya{{ $first->yt_video_id ? ' (' . $first->yt_video_id . ')' : '' }}
                                @elseif ($first?->yt_status === 'failed')
                                    ❌ Fail: {{ \Illuminate\Support\Str::limit($first->yt_error, 120) }}
                                @elseif ($isDailyWide)
                                    ⏳ Auto-post {{ \Illuminate\Support\Carbon::parse($story->category)->format('d M') }} ko ("Kal nu aaj" setting ke hisaab se)
                                @elseif ($isWeek)
                                    ⏳ Auto-post {{ \Illuminate\Support\Carbon::parse($story->category)->format('d M') }} (Somvar) se pehle time slot me upload karega
                                @else
                                    ⏳ Auto-post {{ \Illuminate\Support\Carbon::parse($story->category)->format('d M') }} ko upload karega
                                @endif
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                📘 Facebook {{ $isWeek ? 'video' : 'Reel' }}:
                                @if ($first?->fb_status === 'posted')
                                    ✅ Post ho gaya
                                @elseif ($first?->fb_status === 'failed')
                                    ❌ Fail: {{ \Illuminate\Support\Str::limit($first->fb_error, 120) }}
                                @elseif ($first?->fb_status === 'posting')
                                    ⏳ Post ho raha hai…
                                @else
                                    ⏳ Auto-post YouTube ke baad bhejega
                                @endif
                            </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($hasWeekMp4)
                                <a href="{{ asset('storage/' . $weekMp4Rel) }}" download="{{ $isDailyWide ? 'daily-rashifal' : 'saptahik' }}-{{ $story->category }}.mp4"
                                   class="text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg px-3 py-1.5">⬇ Poora MP4 Download</a>
                                @unless ($browserMade)
                                    <button type="button" class="short-preview text-xs font-semibold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-lg px-3 py-1.5"
                                            data-confirm="Server video ko dobara banayega aur abhi wala video badal jaayega — animation ki jagah still photos aa sakti hain. Banayein?"
                                            data-url="{{ route('admin.rashifal.short.preview', $part) }}?rebuild=1" data-slot="short-video-{{ $part->id }}" data-wide="1">🔄 Dobara server par banao</button>
                                @endunless
                            @else
                                <button type="button" class="short-preview text-xs font-semibold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-lg px-3 py-1.5"
                                        data-url="{{ route('admin.rashifal.short.preview', $part) }}" data-slot="short-video-{{ $part->id }}" data-wide="{{ $isWeek ? 1 : 0 }}">▶ Video dekho</button>
                            @endif
                            @if ($isWeek && $first?->yt_status === 'posted')
                                <form method="POST" action="{{ route('admin.rashifal.short.upload', $part) }}"
                                      onsubmit="if(!confirm('YouTube ne video reject kiya ho (jaise Video is too long) ya aapne delete kiya ho, tabhi dobara upload hoga. Aage badhein?')) return false; this.querySelector('button').disabled=true; this.querySelector('button').textContent='⏳ Check ho raha hai…'">
                                    @csrf
                                    <button class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-lg px-3 py-1.5">🔁 YouTube ne reject kiya? Dobara upload</button>
                                </form>
                            @endif
                            @if ($first?->yt_status !== 'posted')
                                <form method="POST" action="{{ route('admin.rashifal.short.upload', $part) }}"
                                      onsubmit="if(!confirm('Ye {{ $isDailyWide ? 'Daily 12-Rashi Video' : ($isWeek ? 'Saptahik Video' : 'Short') }} abhi YouTube par upload karein?')) return false; this.querySelector('button').disabled=true; this.querySelector('button').textContent='⏳ Upload ho raha hai…'">
                                    @csrf
                                    <button class="text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg px-3 py-1.5">⬆ Abhi YouTube par upload karo</button>
                                </form>
                            @endif
                            @if ($first && $first->fb_status !== 'posted' && ! ($first->fb_status === 'posting' && $first->updated_at?->gt(now()->subMinutes(\App\Models\PartCard::POSTING_STALE_MINUTES))))
                                <form method="POST" action="{{ route('admin.rashifal.short.facebook', $part) }}"
                                      onsubmit="if(!confirm('{{ $isWeek ? 'Ye video' : 'Ye Reel' }} abhi Facebook par bhejein?')) return false; this.querySelector('button').disabled=true; this.querySelector('button').textContent='⏳ Facebook par ja raha hai…'">
                                    @csrf
                                    <button class="text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg px-3 py-1.5">📘 Facebook {{ $isWeek ? 'par Video' : 'Reel' }} bhejo</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <div id="short-video-{{ $part->id }}" class="mt-3">
                        @if ($hasWeekMp4)
                            <video controls playsinline preload="metadata"
                                   @if ($part->image_path) poster="{{ asset('storage/' . $part->image_path) }}" @endif
                                   class="w-full max-w-3xl rounded-xl border border-slate-200 shadow-sm"
                                   src="{{ asset('storage/' . $weekMp4Rel) }}?v={{ \Illuminate\Support\Facades\Storage::disk('public')->lastModified($weekMp4Rel) }}"></video>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($story->type === 'rashifal' && $cards->isNotEmpty())
        @php
            $SK = \App\Models\PartCard::SKIPPED;
            $social = fn (string $col) => [
                'go'     => $cards->filter(fn ($c) => $c->{$col} !== $SK)->count(),
                'posted' => $cards->where($col, 'posted')->count(),
                'failed' => $cards->firstWhere($col, 'failed'),
            ];
            $fb = $social('fb_status');
            $yt = $social('yt_status');
            $hasBest = $cards->contains(fn ($c) => $c->fb_status === $SK || $c->yt_status === $SK);
        @endphp
        {{-- 🍀 Facebook + YouTube: Instagram wali hi rashi video, sirf din ki best 6 (ek-ek Reel / Short) --}}
        <div class="bg-white rounded-xl border border-blue-200 p-4 shadow-sm mb-6">
            <h3 class="font-bold">📘 Facebook + ▶️ YouTube — din ni best {{ \App\Models\Story::RASHI_SOCIAL_LIMIT }} rashi</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                Instagram par saari {{ $cards->count() }} • Facebook (Reel) + YouTube (Short) par e j video,
                {{ $hasBest ? '🍀 nishaan vali rashi' : 'Mesh thi pehli ' . \App\Models\Story::RASHI_SOCIAL_LIMIT . ' (juna save)' }} •
                auto-post {{ \Illuminate\Support\Carbon::parse($story->category)->format('d M') }} ko
            </p>
            <p class="text-xs text-slate-600 mt-1">
                📘 Facebook: {{ $fb['posted'] }} / {{ min($fb['go'], \App\Models\Story::RASHI_SOCIAL_LIMIT) }} post
                @if ($fb['failed']) • ❌ {{ \Illuminate\Support\Str::limit($fb['failed']->fb_error, 100) }} @endif
                &nbsp;·&nbsp;
                ▶️ YouTube: {{ $yt['posted'] }} / {{ min($yt['go'], \App\Models\Story::RASHI_SOCIAL_LIMIT) }} upload
                @if ($yt['failed']) • ❌ {{ \Illuminate\Support\Str::limit($yt['failed']->yt_error, 100) }} @endif
            </p>
        </div>
    @endif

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
                    <input type="checkbox" id="selectAllCards" class="rounded border-slate-300 accent-indigo-600 w-4 h-4 cursor-pointer">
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
                                <input type="checkbox" name="ids[]" value="{{ $card->id }}" class="bulk-card rounded border-slate-300 accent-indigo-600 w-4 h-4 cursor-pointer">
                                <span class="text-[11px] font-bold text-indigo-600">🔯 Card {{ $i + 1 }}</span>
                            </label>
                            @if ($story->type === 'rashifal' && $card->fb_status !== \App\Models\PartCard::SKIPPED && $cards->contains(fn ($c) => $c->fb_status === \App\Models\PartCard::SKIPPED))
                                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-1.5" title="Facebook + YouTube par bhi jase">🍀 FB + YT</span>
                            @endif
                        </div>
                        @php
                            $mp4 = \App\Support\PrebuiltReel::path($card);
                            $hasCover = $mp4 && $card->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($card->image_path);
                        @endphp
                        <div class="media-slot">
                            @if ($mp4)
                                {{-- 🎬 Animated rashi video — auto-post yahi reel bhejta hai --}}
                                <video controls playsinline preload="none" class="w-full rounded-lg border border-slate-100"
                                       @if ($hasCover) poster="{{ asset('storage/' . $card->image_path) }}" @endif src="{{ asset('storage/' . $mp4) }}"></video>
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
                        @if ($mp4)
                            <a href="{{ asset('storage/' . $mp4) }}" download
                               class="block mt-2 text-center text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded px-2 py-1.5">⬇ Video</a>
                            @if ($card->image_path)
                                <a href="{{ asset('storage/' . $card->image_path) }}" download
                                   class="rc-cover-link block text-center text-[11px] text-indigo-600 hover:underline mt-1 font-medium {{ $hasCover ? '' : 'hidden' }}">⬇ Cover</a>
                            @endif
                            @include('admin.partials._reel_cover_actions', ['card' => $card, 'hasCover' => $hasCover])
                        @else
                        <button type="button"
                                class="gen-reel mt-2 w-full text-[11px] bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded px-2 py-1.5"
                                data-url="{{ route('admin.cards.reel', $card) }}">▶ Generate Reel</button>
                        @endif
                        @if (in_array($card->id, $remakeIds, true))
                            {{-- Sirf isi rashi ki mascot + awaaz wali video (Rashifal page par banti hai, phir yahin wapas) --}}
                            <a href="{{ route('admin.rashifal.index', ['remake' => $card->id]) }}"
                               class="block mt-1 text-center text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded px-2 py-1.5">{{ $mp4 ? '🔄 Video dobara banao' : '🎬 Animated video banao' }}</a>
                        @endif
                        <a href="{{ asset('storage/' . $card->image_path) }}" download
                           class="block text-center text-[11px] text-indigo-600 hover:underline mt-1 font-medium">⬇ Image</a>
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

        <p class="text-xs text-slate-400 mt-4">Har card ek rashi ka bhavishya hai — auto-post inhe sirf isi din post karta hai. Auto-post inhe drip post karta hai.</p>
    @endif
</div>

@push('scripts')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;

    // 📺 Short ka video banake dikhao (upload nahi)
    document.querySelectorAll('.short-preview').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (btn.dataset.confirm && !confirm(btn.dataset.confirm)) return;
            const lbl = btn.textContent, slot = document.getElementById(btn.dataset.slot);
            const wide = btn.dataset.wide === '1';
            btn.disabled = true; btn.textContent = wide ? '⏳ Video ban raha hai… (3-8 min, page band mat karo)' : '⏳ Video ban raha hai… (1-2 min)';
            try {
                const r = await fetch(btn.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
                const d = await r.json();
                if (!d.ok) throw new Error(d.error || 'Fail');
                slot.innerHTML = '<video controls playsinline class="w-full ' + (wide ? 'max-w-3xl' : 'max-w-xs') + ' rounded-lg border border-slate-200" src="' + d.url + '"></video>';
                slot.querySelector('video').play().catch(() => {});
                btn.textContent = '🔄 Dobara banao';
            } catch (e) { btn.textContent = '⚠ ' + e.message; setTimeout(() => { btn.textContent = lbl; }, 4000); }
            btn.disabled = false;
        });
    });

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
