@extends('layouts.admin')
@section('title', '👮 ' . \App\Support\ConstableSyllabus::SERIES)

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-blue-950 via-blue-900 to-amber-700 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🎬 Animated Video · ગુજરાતી</span>
                <h1 class="text-2xl font-bold">👮 {{ \App\Support\ConstableSyllabus::SERIES }}</h1>
                <p class="text-blue-100 text-sm mt-1">Gujarat Police Lokrakshak (constable) bharti ki taiyari ke liye teen tarah ki animated video: <b>Quiz</b> (syllabus ke sawaal), <b>Jaankari</b> (syllabus, daud, yogyata, arji…) aur <b>Motivation</b> (hausla badhane wali).</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-blue-900 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-blue-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2 shrink-0">
                <span>⚡</span> Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Tab: kis tarah ki video --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['quiz' => '🎯 Quiz video', 'guide' => '📋 Jaankari video', 'motivation' => '💪 Motivation video'] as $mode => $tabLabel)
            <button type="button" data-mode-tab="{{ $mode }}" class="px-5 py-2.5 rounded-xl border font-bold text-sm transition bg-white text-slate-600 border-slate-300">{{ $tabLabel }}</button>
        @endforeach
    </div>

    {{-- ============================== 🎯 Quiz ============================== --}}
    <div data-mode-panel="quiz" class="space-y-6">
    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">📚 Vishay (syllabus)</label>
            <div class="flex flex-wrap gap-2 text-sm" id="subjects">
                <label class="cursor-pointer">
                    <input type="radio" name="subject" value="mix" class="peer sr-only" checked>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border font-semibold border-slate-300 text-slate-600 bg-white transition hover:border-blue-400 peer-checked:bg-blue-900 peer-checked:text-white peer-checked:border-blue-900">🎯 Mix (marks ke hisaab se)</span>
                </label>
                @foreach ($subjects as $key => $s)
                    <label class="cursor-pointer" title="{{ $s['en'] }}">
                        <input type="radio" name="subject" value="{{ $key }}" class="peer sr-only">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border font-semibold border-slate-300 text-slate-600 bg-white transition hover:border-blue-400 peer-checked:bg-blue-900 peer-checked:text-white peer-checked:border-blue-900">{{ $s['emoji'] }} {{ $s['label'] }}</span>
                    </label>
                @endforeach
            </div>
            <p id="mixHint" class="text-[11px] text-slate-500 mt-1.5"></p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🔢 Kitni video</label>
                <input type="number" id="count" value="5" min="1" max="10" autocomplete="off"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none font-medium">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mt-3 mb-1.5">🤔 Sochne ka samay</label>
                <select id="thinkTime" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none font-medium"
                        title="Option aane ke baad jawab kitni der me khule (video me ghadi / countdown nahi dikhta)">
                    <option value="" selected>Auto — 4 sec (ganit / reasoning 6)</option>
                    <option value="3">3 sec</option>
                    <option value="5">5 sec</option>
                    <option value="7">7 sec</option>
                    <option value="10">10 sec</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🔊 Awaaz</label>
                <select id="voiceMode" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none font-medium">
                    <option value="all" selected>🎙 Poori awaaz — sawaal + chaaron option + jawab</option>
                    <option value="qa">🎙 Sawaal + jawab (option nahi padhta — video ~6 sec chhoti)</option>
                    <option value="question">🎙 Sirf sawaal ki awaaz</option>
                    <option value="none">🔇 Bina awaaz — sirf music + sound effect</option>
                </select>
                <p class="mt-2 text-[11px] text-slate-500">Har video me <b>1 hi AI awaaz</b> lagti hai (sawaal, option aur jawab ek saath bante hain — awaaz ek jaisi rehti hai).</p>
            </div>
            <div class="flex flex-col justify-end gap-2">
                <button id="genBtn" class="w-full bg-gradient-to-r from-blue-800 to-amber-600 hover:from-blue-900 hover:to-amber-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">
                    <span id="genText">🎯 Sawaal banao</span>
                </button>
                <button id="addBtn" type="button" class="w-full border border-blue-300 text-blue-800 hover:bg-blue-50 font-semibold py-1.5 px-4 rounded-lg text-sm transition">➕ Apna sawaal jodo</button>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            1) <b>Sawaal banao</b> → AI syllabus ke sawaal deta hai aur har jawab ki <b>dobara jaanch</b> karta hai (shak ho to peeli chetavni). ▶ se preview dekho, ✏️ se badlo.
            2) <b>🎬 Video banao</b> → animation + awaaz se MP4, apne aap save aur auto-post me shamil.
            Gemini ki achhi awaaz din me ~10-15 video tak hi milti hai, phir saadhaaran (Google) awaaz lagti hai (poori video me ek hi awaaz rehti hai).
            Video yahi browser tab banata hai (Chrome ya Edge, ~1 min / video) — tab khula rakho.
            <b>Current affairs</b> AI se mat banwaiye (uski jaankari purani ho sakti hai) — "➕ Apna sawaal jodo" se khud likhiye; pichhle saal ke asli paper ke sawaal bhi aise hi daal sakte hain.
        </p>

        <div id="progressBox" class="hidden pt-1">
            <div class="text-xs font-semibold text-slate-600 mb-1"><span id="progressText"></span></div>
            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div id="progressBar" class="bg-gradient-to-r from-blue-800 to-amber-600 h-2 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <div id="emptyState" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">👮</span>
        <p class="font-bold text-slate-600">Abhi koi sawaal nahi</p>
        <p class="text-xs mt-1">Vishay chuno aur "Sawaal banao" dabao.</p>
    </div>

    <div id="previewGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>
    </div>

    @include('admin.quiz._clip_panels')

    {{-- Saved --}}
    <div class="mt-10 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="font-bold text-slate-800 flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
            <span>💾</span> Saved collections ({{ $collections->count() }})
        </h3>
        @forelse ($collections as $c)
            @php
                $isSeries = $c->category === \App\Support\ConstableSyllabus::CATEGORY;
                $icon = [\App\Support\ConstableGuide::TYPE => '📋', \App\Support\ConstableMotivation::TYPE => '💪'][$c->type] ?? ($isSeries ? '👮' : '🎯');
            @endphp
            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 mb-2.5 hover:border-blue-400 transition gap-3">
                <a href="{{ route('admin.quiz.show', $c) }}" class="flex-1 flex items-center justify-between gap-3 group">
                    <span class="font-bold text-slate-800 group-hover:text-blue-800 transition">{{ $icon }} {{ $c->title }}</span>
                    <span class="text-xs text-slate-500 font-medium">{{ $c->cards_count }} {{ $isSeries ? 'videos' : 'cards (purana)' }} · {{ ucfirst($c->status) }}</span>
                </a>
                <form method="POST" action="{{ route('admin.quiz.destroy', $c) }}" onsubmit="return confirm('Poori collection (saari videos / cards) delete karein?')">
                    @csrf @method('DELETE')
                    <button class="text-xs font-semibold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1.5 rounded-lg transition">🗑 Delete</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-500 text-center py-4">Abhi koi video save nahi hai — upar se banayein! 👮</p>
        @endforelse
    </div>
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
@include('admin.partials._cover_kit')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_encoder')
@include('admin.partials._scene_images')
@include('admin.quiz._police_theme')
@include('admin.quiz._police_icons')
@include('admin.quiz._engine')
@include('admin.quiz._guide_engine')
@include('admin.quiz._motivation_engine')
@include('admin.quiz._clip_studio')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.quiz.generate'));
    const VOICE_URL = @json(route('admin.quiz.voice'));
    const SAVE_URL = @json(route('admin.quiz.save'));
    const SUBJECTS = @json($subjects);
    const LANGUAGE = @json(\App\Support\ConstableSyllabus::LANGUAGE);
    const DING_URL = @json(asset('audio/sfx/ding.wav'));

    const K = window.CanvasKit, E = window.QuizEngine, R = window.ReelEncoder;

    // 🖼 Cover: sirf icon + text, har video ka design alag (CoverKit)

    const coverSpec = it => ({ title: it.question, sub: '', tag: it.subject_label, hook: it.hook, icon: it.emoji || '❓', seed: (it.question || '') + (it.level || '') });
    const el = id => document.getElementById(id);
    let items = [];
    let busy = false;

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
    const IMG = window.SceneImages({
        searchUrl: @json(route('admin.quiz.image.search')),
        pickUrl: @json(route('admin.quiz.image.pick')),
        uploadUrl: @json(route('admin.quiz.image.upload')),
        aiUrl: @json(route('admin.quiz.image.ai')),
        post,
    });

    // ---------- Controls (pichhli pasand yaad rahe) ----------
    const subjectKey = () => document.querySelector('input[name=subject]:checked').value;
    const countVal = () => Math.max(1, Math.min(10, parseInt(el('count').value, 10) || 5));
    try {
        const s = localStorage.getItem('quizv.subject');
        if (s) { const r = document.querySelector(`input[name=subject][value="${s}"]`); if (r) r.checked = true; }
        const v = localStorage.getItem('quizv.voice'); if (v && el('voiceMode').querySelector(`option[value="${v}"]`)) el('voiceMode').value = v;
        const th = localStorage.getItem('quizv.thinkTime'); if (th !== null) el('thinkTime').value = th;
    } catch (e) {}
    const remember = () => {
        try {
            localStorage.setItem('quizv.subject', subjectKey());
            localStorage.setItem('quizv.voice', el('voiceMode').value);
            localStorage.setItem('quizv.thinkTime', el('thinkTime').value);
        } catch (e) {}
    };

    /** "Mix": videos ko vishayon me marks ke anupaat me baanto (server ke ConstableSyllabus::mix jaisa). */
    function mix(count) {
        const keys = Object.keys(SUBJECTS), total = keys.reduce((a, k) => a + SUBJECTS[k].weight, 0);
        const exact = keys.map(k => count * SUBJECTS[k].weight / total), out = exact.map(Math.floor);
        let left = count - out.reduce((a, b) => a + b, 0);
        exact.map((e, i) => [e - Math.floor(e), i]).sort((a, b) => b[0] - a[0]).forEach(([, i]) => { if (left-- > 0) out[i]++; });
        const plan = {};
        keys.forEach((k, i) => { if (out[i] > 0) plan[k] = out[i]; });
        return plan;
    }
    const planFor = () => subjectKey() === 'mix' ? mix(countVal()) : { [subjectKey()]: countVal() };
    function syncControls() {
        el('mixHint').textContent = subjectKey() === 'mix'
            ? 'Is baar: ' + Object.entries(planFor()).map(([k, n]) => `${SUBJECTS[k].label} ${n}`).join(' · ')
            : '';
        remember();
    }
    document.querySelectorAll('input[name=subject]').forEach(r => r.addEventListener('change', syncControls));
    ['count', 'voiceMode', 'thinkTime'].forEach(id => el(id).addEventListener('change', syncControls));
    syncControls();

    const newItem = it => ({ ...it, voice: null, voiceSig: '', videoUrl: null, status: '', image: '', confirmed: it.check !== 'doubt' });
    /** Jawab se pehle sochne ka samay: studio ka chunav, warna vishay ka apna (ganit / reasoning me zyada). */
    const applyThink = it => { it.think = parseFloat(el('thinkTime').value) || SUBJECTS[it.subject].think; };
    const refreshButtons = () => window.StudioModes.sync();

    // ---------- Sawaal (AI) ----------
    el('genBtn').addEventListener('click', async () => {
        if (busy) return;
        const plan = Object.entries(planFor());
        busy = true;
        el('genBtn').disabled = true;
        el('genText').textContent = 'Bana raha hai…';
        const got = [];
        let dropped = 0, failed = [];
        try {
            for (const [n, [key, count]] of plan.entries()) {
                progress(`AI sawaal bana raha hai aur jawab jaanch raha hai… ${SUBJECTS[key].label} (${n + 1}/${plan.length})`, 5 + 90 * n / plan.length);
                try {
                    const d = await post(GEN_URL, { subject: key, count, exclude: [...items, ...got].map(x => x.question).slice(-40) });
                    got.push(...d.items);
                    dropped += d.dropped || 0;
                } catch (e) {
                    failed.push(`${SUBJECTS[key].label}: ${e.message}`); // ek vishay fail ho to baaki chalte rahein
                }
            }
            if (!got.length) throw new Error(failed.join(' | ') || 'Koi sawaal nahi bana.');
            const fresh = got.map(newItem);
            items = [...items, ...fresh];
            await K.ensureFonts();
            renderAll();
            const doubt = fresh.filter(x => !x.confirmed).length;
            progress(`✓ ${fresh.length} sawaal tayaar` + (dropped ? ` · ${dropped} repeat hataye` : '') + (doubt ? ` · ⚠ ${doubt} ka jawab dobara dekhiye` : '')
                + (failed.length ? ` · fail: ${failed.join(' | ')}` : ''), 100);
            setTimeout(() => progress(null), failed.length || doubt ? 9000 : 4000);
            autoImages(fresh); // peeche chalta hai — sawaal dikh jaate hain, tasveerein aati rehti hain
        } catch (e) {
            alert('Error: ' + e.message);
            progress(null);
        } finally {
            busy = false;
            el('genBtn').disabled = false;
            el('genText').textContent = '🎯 Sawaal banao';
        }
    });

    // ---------- Apna sawaal (current affairs / asli paper ke sawaal) ----------
    el('addBtn').addEventListener('click', async () => {
        const key = subjectKey() === 'mix' ? 'gk' : subjectKey(), s = SUBJECTS[key];
        items.push(newItem({
            subject: key, subject_label: s.label, emoji: s.emoji, think: s.think,
            question: '', options: ['', '', '', ''], answer: 'A', reason: '', hook: '', caption: '', image_query: '', level: 2,
            check: '', check_note: '', manual: true,
        }));
        await K.ensureFonts();
        renderAll();
        const box = el('previewGrid').lastElementChild;
        box.querySelector('details').open = true;
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // ---------- Tasveer (jawab ki — tathya wale card me dikhti hai) ----------
    function loadImg(it, url) {
        it.image = url || '';
        if (!url) { it._imgEl = null; return Promise.resolve(); }
        const img = new Image();
        it._imgEl = img;
        return new Promise(res => { img.onload = res; img.onerror = res; img.src = url; });
    }
    const imgReady = it => (it._imgEl && !it._imgEl.complete ? new Promise(r => { it._imgEl.onload = r; it._imgEl.onerror = r; }) : Promise.resolve());
    /**
     * Sawaal bante hi: AI ke diye English shabdon se jawab ki tasveer — sirf tab jab SAARE shabd tasveer ke
     * tags me milen. Quiz me galat tasveer (jaise Lothal ki jagah koi aur khandhar) galat jaankari hai.
     */
    async function autoImages(fresh) {
        for (const it of fresh) {
            if (!K.str(it.image_query).trim() || it.image) continue;
            try {
                const url = await IMG.best(it.image_query, 0);
                if (url && !it.image) { await loadImg(it, url); it._imgRow && it._imgRow.set(url); }
            } catch (e) { /* tasveer na mile to tathya sirf text me */ }
        }
    }

    // ---------- Cards ----------
    function renderAll() {
        el('emptyState').classList.toggle('hidden', items.length > 0);
        const grid = el('previewGrid');
        grid.classList.toggle('hidden', !items.length);
        grid.innerHTML = '';
        items.forEach((it, idx) => grid.appendChild(buildBox(it, idx)));
        refreshButtons();
    }
    const complete = it => K.str(it.question).trim() && (it.options || []).length === 4 && it.options.every(o => K.str(o).trim());

    function buildBox(it, idx) {
        const box = document.createElement('div');
        box.className = 'bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col';
        box.innerHTML = `
            <div class="p-3 bg-blue-50 border-b border-blue-100 flex items-center justify-between gap-2 text-xs font-bold text-blue-950">
                <span class="truncate head"></span>
                <button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 media-slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-blue-300 text-blue-800 hover:bg-blue-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-blue-900 hover:bg-blue-950 text-white py-2">🎬 Video banao</button>
            </div>
            <div class="px-3 pb-2 text-[11px] font-semibold text-slate-500 status"></div>
            <div class="doubt mx-3 mb-2 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[11px] text-amber-900 hidden">
                ⚠️ <b>Jawab dobara jaanchiye.</b> <span class="note"></span>
                <button type="button" class="confirm mt-1 block font-bold text-emerald-700 hover:underline">✓ Maine dekh liya — jawab sahi hai</button>
            </div>
            <details class="border-t border-slate-100 text-xs">
                <summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Sawaal badlo</summary>
                <div class="p-3 space-y-2 fields"></div>
            </details>`;
        const slot = box.querySelector('.media-slot'), status = box.querySelector('.status'), head = box.querySelector('.head');
        const setHead = () => { head.textContent = `${it.emoji || '🎯'} ${it.subject_label} · ${it.answer}) ${K.str((it.options || [])[('ABCD').indexOf(it.answer)] || '')}`; };
        setHead();
        it._status = t => { it.status = t; status.textContent = t; };
        it._status(it.status || (it.videoUrl ? '✅ Video save ho gayi' : ''));

        const doubt = box.querySelector('.doubt');
        const syncDoubt = () => doubt.classList.toggle('hidden', it.confirmed || !!it.videoUrl);
        doubt.querySelector('.note').textContent = K.str(it.check_note);
        doubt.querySelector('.confirm').addEventListener('click', () => { it.confirmed = true; syncDoubt(); });
        syncDoubt();

        if (it.videoUrl) {
            slot.innerHTML = `<video controls playsinline class="w-full rounded-lg" src="${it.videoUrl}"></video>`;
        } else {
            const cv = document.createElement('canvas');
            cv.width = 540; cv.height = 960;
            cv.className = 'w-full aspect-[9/16] rounded-lg bg-slate-900';
            slot.appendChild(cv); window.ReelSafe?.attachOverlay(cv, {   // 📱 Reels UI + 🖼 6 frame ki jhalak (wahi timeline jo preview / video me)
                sheet: () => { it.readOptions = el('voiceMode').value === 'all'; applyThink(it); const tl = E.timeline(it, it.voice && it.voiceSig === voiceSig(it) ? it.voice : null); return { total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) }; },
            });
            it._canvas = cv;
            CoverKit.drawAt(cv, coverSpec(it));
        }
        const redraw = () => { if (it._canvas && !it._player && !it.videoUrl) CoverKit.drawAt(it._canvas, coverSpec(it)); };

        // Preview: awaaz bani ho to uske saath (aur "ding"), warna andaaze ke samay par
        const playBtn = box.querySelector('.play');
        playBtn.addEventListener('click', () => {
            if (it.videoUrl) { slot.querySelector('video')?.play(); return; }
            if (it._player) { it._player.stop(); return; }
            it.readOptions = el('voiceMode').value === 'all';
            applyThink(it);
            const voice = it.voice && it.voiceSig === voiceSig(it) ? it.voice : null;
            const tl = E.timeline(it, voice), sounds = [{ url: DING_URL, at: tl.revAt, gain: 1.2 }];
            if (voice && voice.a) sounds.push({ url: voice.a.url, at: tl.voiceAt, offset: 0, duration: voice.a.to || 0 });
            if (voice && voice.b) sounds.push({ url: voice.b.url, at: tl.voiceBAt, offset: voice.b.from || 0 });
            playBtn.textContent = '■ Stop';
            it._player = R.play({
                canvas: it._canvas, total: tl.total, sounds,
                draw: (ctx, t) => E.frame(ctx, it, tl, t),
                onEnd: () => { it._player = null; playBtn.textContent = '▶ Preview'; redraw(); },
            });
        });
        box.querySelector('.make').addEventListener('click', () => makeVideo(it).catch(() => {}));
        box.querySelector('.remove').addEventListener('click', () => {
            it._player?.stop();
            items.splice(idx, 1);
            renderAll();
        });

        // ----- Edit -----
        if (it.videoUrl) { box.querySelector('details').remove(); return box; }
        const fields = box.querySelector('.fields');
        const changed = () => { it.voice = null; setHead(); redraw(); };
        const addField = (label, get, set, rows = 2) => {
            const wrap = document.createElement('label');
            wrap.className = 'block';
            wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                <textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
            const ta = wrap.querySelector('textarea');
            ta.value = K.str(get());
            ta.addEventListener('input', () => { set(ta.value); changed(); });
            fields.appendChild(wrap);
        };
        const addSelect = (label, options, get, set, parent = fields) => {
            const wrap = document.createElement('label');
            wrap.className = 'block';
            wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                <select class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs">${options.map(([v, t]) => `<option value="${v}">${K.esc(t)}</option>`).join('')}</select>`;
            const sel = wrap.querySelector('select');
            sel.value = String(get());
            sel.addEventListener('change', () => { set(sel.value); changed(); });
            parent.appendChild(wrap);
        };
        const row = document.createElement('div');
        row.className = 'grid grid-cols-2 gap-2';
        fields.appendChild(row);
        addSelect('📚 Vishay', Object.entries(SUBJECTS).map(([k, s]) => [k, `${s.emoji} ${s.label}`]), () => it.subject, v => {
            it.subject = v; it.subject_label = SUBJECTS[v].label; it.emoji = SUBJECTS[v].emoji; it.think = SUBJECTS[v].think;
        }, row);
        addSelect('⭐ Level', [['1', '1 · સરળ'], ['2', '2 · મધ્યમ'], ['3', '3 · અઘરો']], () => it.level || 2, v => { it.level = parseInt(v, 10); }, row);
        addField('✨ Hook (video ki pehli line — khaali chhod sakte hain)', () => it.hook, v => { it.hook = v; }, 1);
        addField('❓ Sawaal', () => it.question, v => { it.question = v; }, 2);
        ['A', 'B', 'C', 'D'].forEach((L, k) => addField(`Option ${L}`, () => it.options[k], v => { it.options[k] = v; }, 1));
        addSelect('✅ Sahi jawab', ['A', 'B', 'C', 'D'].map(L => [L, L]), () => it.answer, v => { it.answer = v; });
        addField('💡 Tathya (jawab ke baad 1 line)', () => it.reason, v => { it.reason = v; }, 2);
        addField('Caption ki pehli line (post ke liye)', () => it.caption, v => { it.caption = v; }, 1);

        const imgHead = document.createElement('div');
        imgHead.className = 'pt-2 mt-1 border-t border-slate-100 font-bold text-slate-700';
        imgHead.innerHTML = '🖼 Jawab ki tasveer <span class="font-normal text-slate-400">(tathya ke saath dikhti hai — zaroori nahi)</span>';
        fields.appendChild(imgHead);
        it._imgRow = IMG.row({
            label: 'Tasveer', query: K.str(it.image_query), image: it.image,
            onQuery: v => { it.image_query = v; },
            onPick: url => loadImg(it, url),
        });
        fields.appendChild(it._imgRow.el);
        return box;
    }

    // ---------- Awaaz → video → save ----------
    /** Jawab bhi bolna hai? (all = sawaal + option + jawab, qa = sawaal + jawab) */
    const withAnswer = () => ['all', 'qa'].includes(el('voiceMode').value);
    /** Awaaz kis text / mode se bani thi — text ya mode badle to dobara banegi. */
    const voiceSig = it => JSON.stringify([el('voiceMode').value, E.speechA(it), withAnswer() ? E.speechB(it) : null]);
    /**
     * Ek hi awaaz (ek TTS call) ke do hisse: a = pehle nA segment (hook + sawaal + option), b = baaki (jawab…).
     * Video me a shuru me bajta hai aur b jawab khulne par — beech ka "socho" wala samay chup. Kaat pause ke beech hoti hai.
     */
    function splitVoice(d, nA) {
        const st = d.starts || [0], base = { audio: d.audio, url: d.url };
        if (st.length <= nA) return { a: { ...base, seconds: d.seconds, starts: st, to: null }, b: null };
        const cut = st[nA];
        return {
            a: { ...base, seconds: cut, starts: st.slice(0, nA), to: cut },
            b: { ...base, seconds: d.seconds - cut, starts: st.slice(nA).map(s => +(s - cut).toFixed(3)), from: cut },
        };
    }

    async function makeVideo(it) {
        if (it._making || it.videoUrl) return;
        it._making = true;
        it._player?.stop();
        try {
            if (!complete(it)) throw new Error('Sawaal aur chaaron option bhariye (✏️ Sawaal badlo).');
            if (!it.confirmed) throw new Error('Pehle jawab jaanchiye, phir "✓ Maine dekh liya" dabaiye.');

            const mode = el('voiceMode').value;
            it.readOptions = mode === 'all';
            applyThink(it);
            if (mode === 'none') it.voice = null;
            else if (!it.voice || it.voiceSig !== voiceSig(it)) {
                it._status('🎙 AI awaaz ban rahi hai… (10–40 sec)');
                // Sawaal (+ option) aur jawab EK hi call me — poori video me ek jaisi awaaz, aur AI ki limit bhi kam kharch
                const segA = E.speechA(it), segB = withAnswer() ? E.speechB(it) : [];
                const d = await window.ReelEncoder.turn('voice', () => post(VOICE_URL, { language: LANGUAGE, segments: [...segA, ...segB] }));
                it.voice = splitVoice(d, segA.length);
                it.voiceSig = voiceSig(it);
            }

            await K.ensureFonts();
            await imgReady(it);
            const tl = E.timeline(it, it.voice), cues = E.cues(it, tl);
            const blob = await R.encode({ total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) },
                pct => it._status(`🎬 Animation video ban rahi hai… ${pct}%`));

            it._status('💾 Awaaz jod kar save ho raha hai…');
            const fd = new FormData();
            fd.append('video', blob, `quiz.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', CoverKit.dataUrl(coverSpec(it)));
            fd.append('subject', it.subject);
            fd.append('question', K.str(it.question).trim());
            it.options.forEach(o => fd.append('options[]', K.str(o).trim()));
            fd.append('answer', it.answer);
            fd.append('reason', K.str(it.reason).trim());
            fd.append('caption', K.str(it.caption).trim());
            fd.append('duration', cues.duration.toFixed(3));
            if (it.voice && it.voice.a) {
                fd.append('audio', it.voice.a.audio); fd.append('audio_at', cues.audioAt.toFixed(3));
                if (it.voice.a.to) fd.append('audio_to', it.voice.a.to.toFixed(3));
            }
            if (it.voice && it.voice.b) {
                fd.append('audio_b', it.voice.b.audio); fd.append('audio_b_at', cues.audioBAt.toFixed(3));
                fd.append('audio_b_from', (it.voice.b.from || 0).toFixed(3));
            }
            cues.pops.forEach(t => fd.append('pops[]', t.toFixed(3)));
            cues.whooshes.forEach(t => fd.append('whooshes[]', t.toFixed(3)));
            fd.append('ding', cues.ding.toFixed(3));
            const d = await window.ReelEncoder.turn('save', () => post(SAVE_URL, fd));

            it.videoUrl = d.url;
            it._status('✅ Video save ho gayi — auto-post me shamil');
            renderAll();
        } catch (e) {
            it._status('⚠️ ' + e.message);
            throw e;
        } finally {
            it._making = false;
        }
    }

    async function makeAll() {
        if (busy) return;
        busy = true;
        el('makeAllBtn').disabled = true;
        const pending = items.filter(it => !it.videoUrl);
        // Jinke jawab par shak hai (aur aapne "dekh liya" nahi dabaya) ya jo adhoore hain — chhod do
        const todo = pending.filter(it => it.confirmed && complete(it)), skipped = pending.length - todo.length;
        let ok = 0;
        await window.ReelEncoder.pool(todo, async (it, n) => {
            progress(`Video ${n + 1}/${todo.length}: ${it.subject_label}…`, 100 * n / Math.max(1, todo.length));
            try { await makeVideo(it); ok++; } catch (e) { /* card par error dikh raha hai — agli */ }
        });
        progress(`✅ ${ok}/${todo.length} video ban gayi` + (skipped ? ` · ${skipped} chhodi (jawab jaanchna baaki / adhoora sawaal)` : ''), 100);
        setTimeout(() => progress(null), skipped ? 9000 : 4000);
        busy = false;
        refreshButtons();
    }
    // Upar ka "⚡ Sab ki video banao": jab Quiz tab khula ho
    window.StudioModes.register('quiz', { pending: () => items.filter(it => !it.videoUrl).length, makeAll });
})();
</script>
@endpush
@endsection
