@extends('layouts.admin')
@section('title', '🎠 Dharma Carousels')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-indigo-900 via-purple-900 to-rose-800 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-amber-400/20 text-amber-200 border border-amber-300/30 rounded-full text-xs font-bold uppercase tracking-wider mb-2">📌 Save & Share Booster · 1080×1350</span>
                <h1 class="text-2xl font-bold">Instagram Saveable Dharma Carousels</h1>
                <p class="text-purple-100 text-sm mt-1">Topic chuno → AI 4–8 swipeable devotional slides banayega → 1080×1350 JPG save karein, download karein ya 1-click me seedha Instagram par Carousel post karein.</p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">✅ {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm font-medium">⚠️ {{ session('error') }}</div>
    @endif

    {{-- Carousel Generator --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-slate-800">✨ Nayi Saveable Carousel Banayein</h2>
            <span id="cStatus" class="hidden text-xs font-bold px-3 py-1 rounded-full bg-purple-50 text-purple-800 border border-purple-200"></span>
        </div>

        <div class="flex flex-wrap gap-2 text-xs">
            @foreach ([
                'शिवलिंग पर भूलकर भी न चढ़ाएं ये 5 चीज़ें + सही विकल्प',
                '12 राशियाँ, उनके स्वामी ग्रह, शुभ दिन और आराध्य भगवान',
                'विनायक चतुर्थी: शाम को चाँद क्यों न देखें + 3 शुभ उपाय',
                '12 ज्योतिर्लिंगों के पावन नाम, स्थान और महिमा',
                'एकादशी व्रत के 5 अचूक नियम और पारण विधि',
            ] as $p)
                <button type="button" class="c-preset px-3 py-1 rounded-full bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 font-semibold transition"
                        data-topic="{{ $p }}">{{ Str::limit($p, 46) }}</button>
            @endforeach
        </div>

        <div class="grid sm:grid-cols-12 gap-3 text-xs items-end">
            <div class="sm:col-span-5">
                <label class="block font-bold text-slate-700 mb-1">📌 Topic *</label>
                <input id="cTopic" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="jaise: Pradosh Vrat ke 5 niyam aur Shiv puja...">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">🌐 Language</label>
                <select id="cLang" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <option value="hindi">हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">🎨 Theme</label>
                <select id="cPalette" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <option value="royal">Royal Indigo</option>
                    <option value="crimson">Temple Crimson</option>
                    <option value="emerald">Emerald Vrat</option>
                    <option value="kailash">Midnight Kailash</option>
                    <option value="amber">Vedic Amber</option>
                </select>
            </div>
            <div class="sm:col-span-1">
                <label class="block font-bold text-slate-700 mb-1">📑 Slides</label>
                <select id="cSlidesCount" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="4">4</option>
                    <option value="5" selected>5</option>
                    <option value="6">6</option>
                    <option value="7">7</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <button id="cGenBtn" type="button" class="w-full bg-purple-700 hover:bg-purple-800 text-white font-bold px-4 py-2 rounded-lg text-sm shadow">
                    ✨ Slides Banao
                </button>
            </div>
        </div>

        {{-- Live Preview + Editor --}}
        <div id="cWorkspace" class="hidden space-y-4 pt-3 border-t border-slate-100">
            <div class="grid sm:grid-cols-3 gap-3 text-xs">
                <label class="block font-bold text-slate-700">📌 Title <input id="cTitle" type="text" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></label>
                <label class="block font-bold text-slate-700">✍️ Instagram Caption <textarea id="cCaption" rows="2" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></textarea></label>
                <label class="block font-bold text-slate-700">#️⃣ Hashtags <textarea id="cHashtags" rows="2" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></textarea></label>
            </div>

            <div id="cSlideGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4"></div>

            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <button id="cSaveBtn" type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm shadow">
                    💾 Save Carousel (Ready to Publish / Download)
                </button>
            </div>
        </div>
    </div>

    {{-- Saved Carousels Gallery --}}
    @if ($carousels->isNotEmpty())
        <div class="space-y-4">
            <h2 class="font-bold text-slate-800 text-lg">📚 Saved Dharma Carousels ({{ $carousels->count() }})</h2>
            <div class="grid gap-6">
                @foreach ($carousels as $item)
                    @php $card = $item['card']; @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                        <div class="px-4 py-3 bg-slate-900 text-white flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-sm">{{ $item['title'] }}</h3>
                                <p class="text-[11px] text-slate-400">
                                    #{{ $card->id }} · {{ count($item['urls']) }} slides ·
                                    @if ($card->ig_status === 'posted')
                                        <span class="text-emerald-300 font-bold">✅ Published on IG ({{ $card->ig_media_id }})</span>
                                    @elseif ($card->ig_status === 'failed')
                                        <span class="text-red-300 font-bold">⚠️ {{ $card->ig_error }}</span>
                                    @else
                                        <span>Ready</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.carousels.publish', $card) }}" onsubmit="return confirm('Is multi-slide Carousel ko seedha Instagram par post karein?')">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold px-3.5 py-1.5 rounded-lg bg-gradient-to-r from-purple-600 to-rose-600 hover:from-purple-700 hover:to-rose-700 text-white shadow">
                                        📸 Publish Carousel to IG
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.carousels.destroy', $card) }}" onsubmit="return confirm('Is carousel ko delete karein?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs px-2.5 py-1.5 rounded-lg bg-red-500/20 text-red-200 hover:bg-red-500/40">🗑</button>
                                </form>
                            </div>
                        </div>

                        <div class="p-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 bg-slate-50">
                            @foreach ($item['urls'] as $idx => $url)
                                <div class="space-y-1.5">
                                    <img src="{{ $url }}" alt="Slide {{ $idx + 1 }}" class="w-full aspect-[4/5] object-cover rounded-xl border border-slate-200 shadow-sm">
                                    <a href="{{ route('admin.carousels.download_slide', [$card, $idx]) }}"
                                       class="block text-center text-[11px] font-bold bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 py-1 rounded-lg">
                                        ⬇️ Slide {{ $idx + 1 }}
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        @if ($item['full_post'] !== '')
                            <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                <p class="text-slate-600 line-clamp-2 flex-1">{{ $item['full_post'] }}</p>
                                <button type="button" data-copy="{{ $item['full_post'] }}"
                                        class="copy-btn shrink-0 px-4 py-2 rounded-lg bg-purple-100 hover:bg-purple-200 text-purple-900 font-bold">
                                    📋 Copy Caption + Hashtags
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@push('scripts')
@include('admin.partials._reel_deities')
@include('admin.carousels._engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.carousels.generate'));
    const STORE_URL = @json(route('admin.carousels.store'));
    const DEITIES = @json(\App\Services\ExplainerReelAiService::DEITIES);
    const el = id => document.getElementById(id);
    const CE = window.CarouselEngine;
    let cur = null;

    const status = (msg, err = false) => {
        const box = el('cStatus');
        box.classList.toggle('hidden', !msg);
        box.textContent = msg || '';
        box.className = err
            ? 'text-xs font-bold px-3 py-1 rounded-full bg-red-50 text-red-700 border border-red-200'
            : 'text-xs font-bold px-3 py-1 rounded-full bg-purple-50 text-purple-800 border border-purple-200';
    };

    const drawAllSlides = async () => {
        if (!cur) return;
        await CE.preloadDeities(cur);
        const grid = el('cSlideGrid');
        grid.innerHTML = '';
        (cur.slides || []).forEach((s, idx) => {
            const card = document.createElement('div');
            card.className = 'rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-2 flex flex-col';
            card.innerHTML = `<canvas width="540" height="675" class="w-full aspect-[4/5] rounded-lg bg-slate-900 border border-slate-200"></canvas>
                <div class="space-y-1 text-[11px]">
                    <select class="s-deity w-full rounded border border-slate-300 px-1.5 py-1 bg-white"></select>
                    <input class="s-badge w-full rounded border border-slate-300 px-2 py-1" placeholder="Badge">
                    <input class="s-title w-full rounded border border-slate-300 px-2 py-1 font-bold" placeholder="Title">
                    <textarea rows="2" class="s-body w-full rounded border border-slate-300 px-2 py-1" placeholder="Body text"></textarea>
                    <input class="s-cite w-full rounded border border-slate-300 px-2 py-1" placeholder="Optional Cite">
                </div>`;
            const cv = card.querySelector('canvas');
            const sel = card.querySelector('.s-deity');
            DEITIES.forEach(d => sel.add(new Option('Deity: ' + d, d)));
            sel.value = s.deity || 'none';
            card.querySelector('.s-badge').value = s.badge || '';
            card.querySelector('.s-title').value = s.title || '';
            card.querySelector('.s-body').value = s.body || '';
            card.querySelector('.s-cite').value = s.cite || '';
            CE.drawSlide(cv, cur, idx);

            const refresh = async () => {
                s.deity = sel.value;
                s.badge = card.querySelector('.s-badge').value;
                s.title = card.querySelector('.s-title').value;
                s.body = card.querySelector('.s-body').value;
                s.cite = card.querySelector('.s-cite').value;
                await CE.preloadDeities(cur);
                CE.drawSlide(cv, cur, idx);
            };
            card.querySelectorAll('input,textarea,select').forEach(inp => inp.addEventListener('input', refresh));
            grid.appendChild(card);
        });
    };

    document.querySelectorAll('.c-preset').forEach(b => b.addEventListener('click', () => { el('cTopic').value = b.dataset.topic; }));
    el('cPalette').addEventListener('change', () => { if (cur) { cur.palette = el('cPalette').value; drawAllSlides(); } });

    el('cGenBtn').addEventListener('click', async () => {
        const topic = el('cTopic').value.trim();
        if (!topic) return alert('Pehle topic likhein!');
        el('cGenBtn').disabled = true;
        status('✨ AI Carousel slides bana raha hai...');
        try {
            const res = await fetch(GEN_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    topic, language: el('cLang').value, palette: el('cPalette').value, slides: parseInt(el('cSlidesCount').value, 10),
                }),
            });
            const d = await res.json();
            if (!d.ok) throw new Error(d.error || 'Failed');
            cur = d.carousel;
            el('cTitle').value = cur.title;
            el('cCaption').value = cur.caption;
            el('cHashtags').value = cur.hashtags;
            el('cWorkspace').classList.remove('hidden');
            await drawAllSlides();
            status('✅ Slides ready! Edit karein ya Save karein.');
        } catch (e) {
            status('❌ ' + e.message, true);
        } finally {
            el('cGenBtn').disabled = false;
        }
    });

    el('cSaveBtn').addEventListener('click', async () => {
        if (!cur) return;
        el('cSaveBtn').disabled = true;
        status('💾 High-res 1080×1350 slides save ho rahi hain...');
        try {
            await CE.preloadDeities(cur);
            const slides = CE.exportSlidesDataUrls(cur);
            const res = await fetch(STORE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    title: el('cTitle').value || cur.title,
                    language: cur.language || 'hindi',
                    caption: el('cCaption').value || '',
                    hashtags: el('cHashtags').value || '',
                    slides,
                }),
            });
            const d = await res.json();
            if (!d.ok) throw new Error(d.error || 'Save failed');
            status('✅ Carousel save ho gayi! Reloading...');
            setTimeout(() => location.reload(), 700);
        } catch (e) {
            status('❌ ' + e.message, true);
        } finally {
            el('cSaveBtn').disabled = false;
        }
    });

    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const orig = btn.textContent;
            await navigator.clipboard.writeText(btn.dataset.copy || '').catch(() => {});
            btn.textContent = '✅ Copied!';
            setTimeout(() => { btn.textContent = orig; }, 1600);
        });
    });
})();
</script>
@endpush
@endsection
