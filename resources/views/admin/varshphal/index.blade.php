@extends('layouts.admin')
@section('title', '🔮 Varshphal ' . $year . ' — Kundli Video')

@php
    $rashiNames = \App\Services\VarshphalService::NAMES;
    $rashiKeys = \App\Services\VarshphalService::RASHIS;
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-amber-800 via-orange-700 to-rose-700 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🎬 Animated Reel</span>
                <h1 class="text-2xl font-bold">Varshphal {{ $year }} — Kundli Video</h1>
                <p class="text-orange-100 text-sm mt-1">Har rashi ki kundli par grah ek-ek karke apne ghar me aate hain, AI awaaz ke saath shabd highlight hote hain. Gochar ki tarikhein ganit se, phal AI se.</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-orange-800 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-orange-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2">
                <span>⚡</span> Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Auto-post kram (video bane se pehle bhi set ho sake) --}}
    @include('admin.varshphal._schedule')
    @include('admin.varshphal._post_custom')

    {{-- Ranking (ganit se) --}}
    <details class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <summary class="cursor-pointer font-bold text-slate-800 text-sm">🏆 {{ $year }} ki ranking (gochar ke ganit se — Guru/Shani/Rahu/Ketu ka bhaav × kitne din)</summary>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2 mt-3 text-xs">
            @foreach ($ranking as $idx => $rank)
                <div class="rounded-lg border border-slate-200 px-2.5 py-2 {{ $rank <= 3 ? 'bg-amber-50 border-amber-300' : 'bg-slate-50' }}">
                    <span class="font-bold text-orange-700">#{{ $rank }}</span>
                    <span class="font-semibold text-slate-700">{{ $rashiNames['hindi'][$idx] }}</span>
                    <span class="text-slate-400">· {{ $rashiNames['english'][$idx] }}</span>
                </div>
            @endforeach
        </div>
        <p class="text-[11px] text-slate-400 mt-2">
            Gochar {{ $year }} (Lahiri): Shani Meen → 3 Jun Mesh (neech, 9 Aug se vakri) → 20 Oct wapas Meen · Guru 25 Jan–25 Jun Kark (uchcha) → 26 Jun Simha →
            26 Nov Kanya · Rahu Makar, Ketu Kark · Shukra 15 Apr–10 May Meen (uchcha), 6 Jul–17 Sep asta · Mangal 8 Oct–18 Nov Vrishchik (swarashi).
        </p>
    </details>

    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide">♈ Rashi chuno</label>
                <div class="flex gap-2 text-xs">
                    <button type="button" id="pickAll" class="px-2.5 py-1 rounded-lg border border-orange-300 text-orange-700 hover:bg-orange-50 font-semibold">Saari 12</button>
                    <button type="button" id="pickTop" class="px-2.5 py-1 rounded-lg border border-orange-300 text-orange-700 hover:bg-orange-50 font-semibold">Top 3</button>
                    <button type="button" id="pickNone" class="px-2.5 py-1 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 font-semibold">Clear</button>
                </div>
            </div>
            <div id="rashiGrid" class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-12 gap-2"></div>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🎬 Video Series (naya content &amp; animation)</label>
                <select id="series" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none font-medium">
                    @foreach(($seriesList ?? ['kundli' => '🔮 Classic Kundli']) as $sKey => $sLbl)
                        <option value="{{ $sKey }}" @selected($sKey === 'months')>{{ $sLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🌐 Language</label>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none font-medium">
                    <option value="all" selected>Teeno — हिंदी + ગુજરાતી + English</option>
                    <option value="hindi,english">हिंदी + English</option>
                    <option value="hindi">हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                    <option value="english">English</option>
                </select>
            </div>
            <div class="flex items-end">
                <button id="genBtn" class="w-full bg-gradient-to-r from-orange-600 to-rose-600 hover:from-orange-700 hover:to-rose-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">
                    <span id="genText">Script banao</span>
                </button>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            1) <b>Script banao</b> → har rashi ka preview (▶ dabao, bina awaaz ke dekh lo). 2) <b>🎬 Video banao</b> → AI awaaz + animation se final reel, apne aap save.
            Gemini ki free awaaz din me ~10 baar hi milti hai — uske baad free (Google) awaaz lagti hai. Isliye roz kuch rashiyon ki video banao.
            Video yahi browser tab banata hai (1–2 min/rashi) — tab khula rakho.
        </p>

        <div id="progressBox" class="hidden pt-1">
            <div class="text-xs font-semibold text-slate-600 mb-1"><span id="progressText"></span></div>
            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div id="progressBar" class="bg-gradient-to-r from-orange-600 to-rose-600 h-2 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <div id="emptyState" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">🔮</span>
        <p class="font-bold text-slate-600">Abhi koi script nahi bani</p>
        <p class="text-xs mt-1">Rashi chuno aur "Script banao" dabao.</p>
    </div>

    <div id="previewGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>

    {{-- Saved --}}
    <div class="mt-10 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <form id="bulkForm" method="POST" action="{{ route('admin.stories.bulk_destroy') }}">
            @csrf
            <div class="flex items-center justify-between gap-4 mb-4 flex-wrap pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <span>💾</span> Saved Collections ({{ $collections->count() }})
                </h3>
                @if ($collections->isNotEmpty())
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" id="selectAll" class="rounded border-slate-300 accent-orange-600 w-4 h-4 cursor-pointer">
                            <span>Select All</span>
                        </label>
                        <button type="button" id="bulkDeleteBtn" disabled
                                class="text-xs font-bold text-white bg-red-600 hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed px-3.5 py-1.5 rounded-lg shadow-sm transition flex items-center gap-1.5">
                            <span>🗑</span> Delete Selected (<span id="selectedCount">0</span>)
                        </button>
                    </div>
                @endif
            </div>

            @forelse ($collections as $c)
                <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 mb-2.5 hover:border-orange-400 hover:bg-orange-50/20 transition gap-3">
                    <input type="checkbox" name="ids[]" value="{{ $c->id }}" class="bulk-item rounded border-slate-300 accent-orange-600 w-4 h-4 cursor-pointer">
                    <a href="{{ route('admin.varshphal.show', $c) }}" class="flex-1 flex items-center justify-between gap-3 group">
                        <span class="font-bold text-slate-800 group-hover:text-orange-700 transition">🔮 {{ $c->title }}</span>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-orange-100 text-orange-800 rounded-full">{{ ucfirst($c->status) }}</span>
                    </a>
                    <button type="button" onclick="if(confirm('Kya aap sach me ye collection delete karna chahte hain?')) document.getElementById('single-del-{{ $c->id }}').submit();" class="text-xs font-semibold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                        <span>🗑</span> Delete
                    </button>
                </div>
            @empty
                <p class="text-sm text-slate-500 text-center py-4">Abhi koi video save nahi hai — upar se banayein! 🔮</p>
            @endforelse
        </form>

        @foreach ($collections as $c)
            <form id="single-del-{{ $c->id }}" method="POST" action="{{ route('admin.varshphal.destroy', $c) }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endforeach
    </div>
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
@include('admin.partials._reel_deities')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_encoder')
@include('admin.varshphal._kundli_engine')
@include('admin.varshphal._series_engine')
<script>
(function() {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.varshphal.generate'));
    const VOICE_URL = @json(route('admin.varshphal.voice'));
    const SAVE_URL = @json(route('admin.varshphal.save'));
    const YEAR = @json($year);
    const RANK = @json((object) $ranking);
    const NAMES = @json($rashiNames);
    const KEYS = @json($rashiKeys);

    const K = window.CanvasKit;
    const E = window.KundliEngine;
    const S = window.VarshphalSeriesEngine;
    E.YEAR = YEAR;
    if (S) S.YEAR = YEAR;
    const engineOf = it => (it?.series && it.series !== 'kundli' && S) ? S : E;
    const PERSONA = { months: 'sutradhar', warning: 'veer', lucky: 'pujari' };
    const SERIES_TAG = {
        months:  { hindi: '12 महीने कैलेंडर मैप', gujarati: '12 મહિના કેલેન્ડર મેપ', english: '12-Month Calendar Map' },
        warning: { hindi: 'गुप्त चेतावनी व उपाय', gujarati: 'ખાસ ચેતવણી અને ઉપાય', english: 'Secret Warning & Remedy' },
        lucky:   { hindi: 'लकी किट (रुद्राक्ष · मंत्र)', gujarati: 'લકી કિટ (રુદ્રાક્ષ · મંત્ર)', english: 'Lucky Kit (Rudraksha & Mantra)' },
    };
    let items = [];
    let busy = false;
    const el = id => document.getElementById(id);
    const GLYPH = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
    const LANG_LABEL = { hindi: 'Hindi', gujarati: 'Gujarati', english: 'English' };
    const LANG_TAG = { hindi: 'HI', gujarati: 'GU', english: 'EN' };
    const nameOf = it => it.lang === 'english' ? it.name_en : it.name; // apni bhasha me rashi ka naam

    // ---------- Rashi picker ----------
    el('rashiGrid').innerHTML = KEYS.map((k, i) => `<label class="cursor-pointer">
            <input type="checkbox" class="rpick peer sr-only" value="${i}">
            <span class="flex flex-col items-center gap-0.5 px-2 py-2 rounded-lg border text-xs font-semibold border-slate-300 text-slate-600 bg-white transition hover:border-orange-400 peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600">
                <span class="text-base">${GLYPH[i]}</span>${NAMES.hindi[i]}
                <span class="text-[10px] opacity-75">#${RANK[i]}</span>
            </span></label>`).join('');
    const picks = () => [...document.querySelectorAll('.rpick')];
    const setPicks = fn => picks().forEach(c => { c.checked = fn(parseInt(c.value, 10)); });
    el('pickAll').addEventListener('click', () => setPicks(() => true));
    el('pickNone').addEventListener('click', () => setPicks(() => false));
    el('pickTop').addEventListener('click', () => setPicks(i => RANK[i] <= 3));
    setPicks(i => RANK[i] <= 3);


    const progress = (text, pct) => {
        el('progressBox').classList.toggle('hidden', text === null);
        if (text !== null) { el('progressText').textContent = text; el('progressBar').style.width = pct + '%'; }
    };
    const post = async (url, body) => {
        const r = await fetch(url, {
            method: 'POST',
            headers: body instanceof FormData
                ? { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
                : { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: body instanceof FormData ? body : JSON.stringify(body),
        });
        let d;
        try { d = await r.json(); } catch (e) { throw new Error('Server error (HTTP ' + r.status + ')'); }
        if (!d.ok) throw new Error(K.saveError(d));
        return d;
    };

    // ---------- Script generate ----------
    el('genBtn').addEventListener('click', async () => {
        if (busy) return;
        // Countdown kram: Nambar 12 pehle … Nambar 1 aakhri
        const rashis = picks().filter(c => c.checked).map(c => parseInt(c.value, 10)).sort((a, b) => RANK[b] - RANK[a]);
        if (!rashis.length) { alert('Kam se kam ek rashi chuno.'); return; }
        const langs = el('language').value === 'all' ? ['hindi', 'gujarati', 'english'] : el('language').value.split(',');

        const batches = [];
        langs.forEach(lang => { for (let i = 0; i < rashis.length; i += 3) batches.push([lang, rashis.slice(i, i + 3)]); });

        busy = true;
        el('genBtn').disabled = true;
        el('genText').textContent = 'Likh raha hai…';
        try {
            const series = el('series') ? el('series').value : 'kundli';
            const shift = series === 'warning' ? 1 : series === 'lucky' ? 2 : 0;
            const got = [];
            for (const [n, [lang, part]] of batches.entries()) {
                progress(`AI script likh raha hai… (${n + 1}/${batches.length}, ${LANG_LABEL[lang]}, 30–90 sec)`, 5 + 90 * n / batches.length);
                const d = await post(GEN_URL, { rashis: part, language: lang, series });
                got.push(...d.items);
            }
            items = got.map(it => ({ ...it, series: it.series || series, _theme: (Number(it.rashi_idx || 0) + shift) % 4, voice: null, videoUrl: null, status: '' }));
            await K.ensureFonts();
            renderAll();
            el('makeAllBtn').disabled = !items.length;
            progress(null);
        } catch (e) {
            alert('Error: ' + e.message);
            progress(null);
        } finally {
            busy = false;
            el('genBtn').disabled = false;
            el('genText').textContent = 'Script banao';
        }
    });

    // ---------- Text helpers ----------
    const segments = it => [it.intro, ...it.scenes.map(s => s.line), it.outro].map(s => K.str(s).trim() || '…');

    function caption(it) {
        const L = E.L(it.lang);
        const eng = engineOf(it);
        const ser = it.series || 'kundli';
        const serLbl = SERIES_TAG[ser]?.[it.lang] || '';
        // Pehli line = YouTube title: search ke shabd (rashi + varshphal + saal) + is rashi ka hook
        const hook = K.str(it.hook).trim();
        const head = {
            english:  `${it.name_en} ${serLbl ? serLbl : 'Horoscope'} ${YEAR}${hook ? ': ' + hook : ''} ✨`,
            gujarati: `${it.name} રાશિ ${serLbl ? serLbl : 'વર્ષફળ'} ${YEAR}${hook ? ': ' + hook : ''} ✨`,
            hindi:    `${it.name_hi} राशि ${serLbl ? serLbl : 'वर्षफल'} ${YEAR}${hook ? ': ' + hook : ''} ✨`,
        }[it.lang] || '';
        // Doosri line: dono bhasha ke search shabd + rank (reference reels jaisa)
        const title = {
            english:  `${it.rashi_key} Rashi ${YEAR} | ${it.name_en} Horoscope ${YEAR} | Transit ranking: ${it.rank}/12`,
            gujarati: `${it.rashi_key} Rashi ${YEAR} | ${it.name_en} Horoscope ${YEAR} | ગોચર ગણતરીમાં સ્થાન: ${it.rank}/12`,
            hindi:    `${it.rashi_key} Rashi ${YEAR} | ${it.name_en} Horoscope ${YEAR} | गोचर गणना में स्थान: ${it.rank}/12`,
        }[it.lang] || '';
        // Agla varshphal (Mesh → Meen) — follow/like maangna nahi (Meta reach kaatta hai), sirf jaankari
        const nextIdx = (it.rashi_idx + 1) % 12;
        const nextName = (it.lang === 'english' ? NAMES.english : NAMES[it.lang] || NAMES.hindi)[nextIdx];
        const next = { english: `🔔 Next: ${nextName} Horoscope ${YEAR}`, gujarati: `🔔 આગળ: ${nextName} રાશિ વર્ષફળ ${YEAR}`, hindi: `🔔 अगला वर्षफल: ${nextName} राशि` }[it.lang];
        const upays = (it.upay_cards || []).map(c => [c.day, c.text].filter(Boolean).join(': ')).join(', ') || K.str(it.upay).trim();
        const lines = it.scenes.map(s => `${eng.sceneEmoji(s)} ${eng.sceneTitle(s, it.lang)} (${s.date}): ${K.str(s.result).trim()}`);
        const extra = ser === 'lucky' && it.kit
            ? `📿 ${it.kit.mukhi} ${{ hindi: 'मुखी रुद्राक्ष', gujarati: 'મુખી રુદ્રાક્ષ' }[it.lang] || 'Mukhi Rudraksha'} · 🕉️ ${it.kit.mantra} · 📆 ${it.kit.day} · 🎨 ${it.kit.color} · #${it.kit.num}`
            : (ser !== 'kundli' && it.alert_months ? `⚠️ ${{ hindi: 'सावधान महीने', gujarati: 'સાવધાન મહિના' }[it.lang] || 'Careful months'}: ${it.alert_months}` : '');
        return [
            [head, title],
            [K.str(it.caption).trim()],
            [...lines, it.shani_note ? '⚠️ ' + it.shani_note : ''],
            [`📅 ${L.bestMonths}: ${it.best_months}`, extra, `🙏 ${L.upay}: ${upays}`],
            [K.str(it.question).trim(), next, L.note],
        ].map(sec => sec.filter(Boolean).join('\n')).filter(Boolean).join('\n\n');
    }

    // ---------- Cards ----------
    function renderAll() {
        el('emptyState').classList.add('hidden');
        const grid = el('previewGrid');
        grid.classList.remove('hidden');
        grid.innerHTML = '';
        items.forEach((it, idx) => grid.appendChild(buildBox(it, idx)));
    }

    function buildBox(it, idx) {
        const eng = engineOf(it);
        const serBadge = it.series && it.series !== 'kundli' ? ` · ${it.series.toUpperCase()}` : '';
        const box = document.createElement('div');
        box.className = 'bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col';
        box.innerHTML = `
            <div class="p-3 bg-orange-50 border-b border-orange-100 flex items-center justify-between gap-2 text-xs font-bold text-orange-900">
                <span class="truncate">${GLYPH[it.rashi_idx]} #${it.rank} ${K.esc(nameOf(it))} · ${LANG_TAG[it.lang] || ''}${serBadge}</span>
                <button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 media-slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-orange-300 text-orange-700 hover:bg-orange-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-orange-600 hover:bg-orange-700 text-white py-2">🎬 Video banao</button>
            </div>
            <div class="px-3 pb-2 text-[11px] font-semibold text-slate-500 status"></div>
            <details class="border-t border-slate-100 text-xs">
                <summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Edit script</summary>
                <div class="p-3 space-y-2 fields"></div>
            </details>`;

        const slot = box.querySelector('.media-slot');
        const status = box.querySelector('.status');
        it._status = t => { it.status = t; status.textContent = t; };
        it._status(it.status || (it.videoUrl ? '✅ Video save ho gayi' : ''));

        if (it.videoUrl) {
            slot.innerHTML = `<video controls playsinline class="w-full rounded-lg" src="${it.videoUrl}"></video>`;
        } else {
            const cv = document.createElement('canvas');
            cv.width = 540; cv.height = 960;
            cv.className = 'w-full aspect-[9/16] rounded-lg';
            slot.appendChild(cv); window.ReelSafe?.attachOverlay(cv, {   // 📱 Reels UI + 🖼 6 frame ki jhalak
                sheet: () => { const tm = it.voice || eng.estimateTiming(eng.segments(it)); return { total: tm.seconds, draw: (ctx, t) => eng.frame(ctx, it, tm, t) }; },
            });
            it._canvas = cv;
            eng.drawCoverAt(cv, it); // poster = video ka cover (thumbnail)
        }

        // Live preview: awaaz bani ho to uske saath, warna andaaze ke timing par chup-chaap
        const playBtn = box.querySelector('.play');
        playBtn.addEventListener('click', () => {
            if (it.videoUrl) { slot.querySelector('video')?.play(); return; }
            if (it._player) { it._player.stop(); return; }
            const timing = it.voice || eng.estimateTiming(segments(it));
            playBtn.textContent = '■ Stop';
            it._player = eng.play(it._canvas, it, timing, it.voice ? it.voice.url : null, () => {
                it._player = null;
                playBtn.textContent = '▶ Preview';
            });
        });
        box.querySelector('.make').addEventListener('click', () => makeVideo(it).catch(() => {}));
        box.querySelector('.remove').addEventListener('click', () => {
            it._player?.stop();
            items.splice(idx, 1);
            el('makeAllBtn').disabled = !items.length;
            renderAll();
        });

        // Edit fields — text badla to purani awaaz bekaar (dobara banegi)
        const fields = box.querySelector('.fields');
        const addField = (label, get, set, rows = 2) => {
            const wrap = document.createElement('label');
            wrap.className = 'block';
            wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                <textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
            const ta = wrap.querySelector('textarea');
            ta.value = K.str(get());
            ta.addEventListener('input', () => {
                set(ta.value);
                it.voice = null;
                if (it._canvas) eng.drawCoverAt(it._canvas, it);
            });
            fields.appendChild(wrap);
        };
        addField('✨ Hook (cover + caption ki pehli line)', () => it.hook, v => it.hook = v, 1);
        addField('🎙 Intro (awaaz)', () => it.intro, v => it.intro = v, 3);
        it.scenes.forEach((s, j) => {
            addField(`${eng.sceneEmoji(s)} ${j + 1}. ${eng.sceneTitle(s, it.lang)} — screen par nateeja`, () => s.result, v => s.result = v, 1);
            addField(`${eng.sceneEmoji(s)} ${j + 1}. awaaz`, () => s.line, v => s.line = v, 3);
            if (s.kind === 'timeline') {
                addField(`${E.sceneEmoji(s)} ${j + 1}. tags (har line ek, 2)`, () => (s.tags || []).join('\n'),
                    v => { s.tags = v.split('\n').map(x => x.trim()).filter(Boolean).slice(0, 2); }, 2);
            }
        });
        addField('🙏 Outro (awaaz)', () => it.outro, v => it.outro = v, 3);
        addField('Upay (screen)', () => it.upay, v => it.upay = v, 2);
        addField('Caption', () => it.caption, v => it.caption = v, 2);
        addField('Caption sawaal', () => it.question, v => it.question = v, 1);
        addField('Hashtags', () => it.hashtags, v => it.hashtags = v, 2);
        return box;
    }

    // ---------- Voice → video → save ----------
    // Awaaz / encode / save — har kaam ek waqt me ek hi (ReelEncoder.turn): kai ek saath chalne se server ka ffmpeg
    // memory khatam karke maara jaata tha (signal 9)
    function makeVideo(it) {
        if (it._making) return it._making;
        it._status('⏳ Line me hai — apni baari aate hi shuru hogi…');
        it._making = makeVideoNow(it).finally(() => { it._making = null; });
        return it._making;
    }

    async function makeVideoNow(it) {
        it._player?.stop();
        const eng = engineOf(it);
        try {
            if (!it.voice) {
                const payload = { language: it.lang, segments: segments(it) };
                if (PERSONA[it.series]) payload.persona = PERSONA[it.series];
                const d = await window.ReelEncoder.turn('voice', () => {
                    it._status('🎙 AI awaaz ban rahi hai… (20–60 sec)');
                    return post(VOICE_URL, payload);
                });
                it.voice = { audio: d.audio, url: d.url, seconds: d.seconds, starts: d.starts };
            }
            await K.ensureFonts();
            const blob = await eng.encode(it, it.voice, pct => it._status(`🎬 Animation video ban rahi hai… ${pct}%`));

            it._status('💾 Awaaz jod kar save ho raha hai…');
            const cover = eng.coverDataUrl(it);
            const fd = new FormData();
            fd.append('video', blob, `vp-${it.rashi_key}-${it.series || 'kundli'}.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', cover);
            fd.append('audio', it.voice.audio);
            fd.append('lead', eng.COVER_LEAD); // video ki shuruaat me cover — awaaz itni der baad
            fd.append('rashi', it.rashi_idx);
            fd.append('language', it.lang);
            fd.append('series', it.series || 'kundli');
            fd.append('text', segments(it).join('\n\n'));
            fd.append('caption', caption(it));
            fd.append('hashtags', K.str(it.hashtags));
            const d = await window.ReelEncoder.turn('save', () => post(SAVE_URL, fd));

            it.videoUrl = d.url;
            it._status('✅ Video save ho gayi — auto-post me shamil');
            renderAll();
        } catch (e) {
            it._status('⚠️ ' + e.message);
            throw e;
        }
    }

    el('makeAllBtn').addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        el('makeAllBtn').disabled = true;
        const todo = items.filter(it => !it.videoUrl);
        let ok = 0;
        await window.ReelEncoder.pool(todo, async (it, n) => {
            progress(`Video ${n + 1}/${todo.length}: ${nameOf(it)} (${LANG_LABEL[it.lang]})…`, 100 * n / todo.length);
            try { await makeVideo(it); ok++; } catch (e) { /* card par error dikh raha hai — agli rashi */ }
        });
        progress(`✅ ${ok}/${todo.length} video ban gayi`, 100);
        setTimeout(() => progress(null), 4000);
        busy = false;
        el('makeAllBtn').disabled = false;
    });

    // ---------- Bulk Delete ----------
    const selectAll = el('selectAll');
    const bulkBtn = el('bulkDeleteBtn');
    const countSpan = el('selectedCount');
    const form = el('bulkForm');

    if (selectAll && form) {
        const updateBulkState = () => {
            const all = form.querySelectorAll('.bulk-item');
            const checked = form.querySelectorAll('.bulk-item:checked');
            if (countSpan) countSpan.textContent = checked.length;
            if (bulkBtn) bulkBtn.disabled = checked.length === 0;
            selectAll.checked = all.length > 0 && checked.length === all.length;
            selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
        };

        selectAll.addEventListener('change', () => {
            form.querySelectorAll('.bulk-item').forEach(cb => cb.checked = selectAll.checked);
            updateBulkState();
        });
        form.querySelectorAll('.bulk-item').forEach(cb => cb.addEventListener('change', updateBulkState));

        if (bulkBtn) {
            bulkBtn.addEventListener('click', () => {
                const count = form.querySelectorAll('.bulk-item:checked').length;
                if (count > 0 && confirm(`Kya aap sach me chuni hui ${count} collections delete karna chahte hain?`)) {
                    bulkBtn.disabled = true;
                    bulkBtn.textContent = '⏳ Deleting…';
                    form.submit();
                }
            });
        }
    }
})();
</script>
@endpush
@endsection
