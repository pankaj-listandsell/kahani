@extends('layouts.admin')
@section('title', '🪐 Rashi Yog Video 2027')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-indigo-800 via-purple-700 to-amber-500 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🪐 Rashi × Topic · 2027</span>
                <h1 class="text-2xl font-bold">Rashi Yog Video — yog, dikkat aur upay</h1>
                <p class="text-indigo-100 text-sm mt-1">Har rashi ki alag topic (vivah, paisa, loan, sehat, rajneeti, grah gochar…) → AI script → topic ke hisaab se animation → awaaz → MP4 → auto-post. Hindi + Gujarati.</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-purple-700 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-purple-50 disabled:opacity-50 disabled:cursor-not-allowed transition">
                ⚡ Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="grid sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">♈ Rashi</label>
                <select id="rashi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">
                    <option value="auto" selected>🎲 Auto</option>
                    @foreach ($rashis as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🎯 Topic</label>
                <select id="topic" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">
                    <option value="auto" selected>🎲 Auto</option>
                    @foreach ($topics as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🌐 Bhasha</label>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">
                    <option value="both" selected>हिंदी + ગુજરાતી (dono)</option>
                    <option value="hindi">हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🔢 Kitni video (Auto)</label>
                <select id="count" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">
                    @foreach ([1, 2, 3, 4, 5, 6] as $n)<option value="{{ $n }}" @selected($n === 3)>{{ $n }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button id="genBtn" class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-5 py-2.5 rounded-xl shadow">✨ Script banao</button>
            <label class="text-sm flex items-center gap-2">
                🎙 Awaaz
                <select id="voiceOn" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    <option value="1" selected>AI awaaz ke saath</option>
                    <option value="0">Bina awaaz (chup video)</option>
                </select>
            </label>
            <span id="status" class="hidden text-sm font-semibold text-purple-700"></span>
        </div>
        <p class="text-xs text-slate-500">
            Auto: jo rashi × topic abhi tak nahi bana wo — lagaatar do video na ek rashi ki, na ek topic ki.
            Ban chuke: हिंदी {{ $doneCount['hindi'] ?? 0 }}/{{ $total }} · ગુજરાતી {{ $doneCount['gujarati'] ?? 0 }}/{{ $total }}.
            Grah ki taarikhein panel me pakki likhi hain (Shani 3 Jun Mesh, Guru 26 Jun Simha / 26 Nov Kanya, Rahu Makar) — phir bhi post se pehle ek baar sun lijiye.
        </p>
    </div>

    {{-- Scripts --}}
    <div id="empty" class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500 text-sm">
        Upar se rashi / topic chuno (ya Auto) aur <b>✨ Script banao</b> dabao — har bhasha ki alag video banegi.
    </div>
    <div id="grid" class="hidden grid sm:grid-cols-2 lg:grid-cols-3 gap-5"></div>

    {{-- Collections --}}
    @if ($collections->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold mb-3">📚 Bani hui videos</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach ($collections as $c)
                    <a href="{{ route('admin.rashi_yog.show', $c) }}" class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 hover:bg-purple-50">
                        <span class="font-semibold">{{ $c->title }}</span>
                        <span class="text-sm text-slate-500">{{ $c->cards_count }} video →</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
@include('admin.partials._cover_kit')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_encoder')
@include('admin.rashi_yog._engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const K = window.CanvasKit, R = window.ReelEncoder, E = window.RashiYogEngine, el = id => document.getElementById(id);
    // 🖼 Cover: sirf icon + text, har video ka design alag (CoverKit)
    const coverSpec = it => ({ title: it.rashi_name, sub: it.topic_label, tag: '', icon: ['♈','♉','♊','♋','♌','♍','♎','♏','♐','♑','♒','♓'][it.rashi_index] || '✨', seed: (it.rashi_name || '') + (it.topic_label || '') + it.language });
    const GEN_URL = @json(route('admin.rashi_yog.generate')), VOICE_URL = @json(route('admin.rashi_yog.voice')), SAVE_URL = @json(route('admin.rashi_yog.save'));
    const items = [];
    const SHARE_URL = @json(route('admin.cards.share_caption', '__ID__'));   // 📤 Facebook pe Share (layout ka button)
    let busy = false, sayTimer = null;
    const s = v => K.str(v).trim();
    const ROLE = { hook: '🏷 Hook', yog: '✓ Yog (achhi khabar)', dikkat: '⚠ Dikkat (grah)', upay: '🪔 Upay', area: '🎯 Kshetra', cta: '👉 Follow' };

    function say(t, ms = 0) {
        clearTimeout(sayTimer);
        el('status').classList.toggle('hidden', t === null);
        if (t !== null) el('status').textContent = t;
        if (ms) sayTimer = setTimeout(() => el('status').classList.add('hidden'), ms);
    }
    const post = async (url, body) => {
        const fd = body instanceof FormData;
        const r = await fetch(url, { method: 'POST', body: fd ? body : JSON.stringify(body),
            headers: fd ? { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } : { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
        let d; try { d = await r.json(); } catch (e) { throw new Error('Server error (HTTP ' + r.status + ')'); }
        if (!d.ok) throw new Error(K.saveError(d));
        return d;
    };
    const pending = () => items.filter(it => !it.videoUrl);
    const syncAll = () => { el('makeAllBtn').disabled = busy || !pending().length; };
    const voiceSig = it => JSON.stringify([el('voiceOn').value, E.speech(it)]);
    const LANG = { hindi: 'हिंदी', gujarati: 'ગુજરાતી' };
    const syncCount = () => { el('count').disabled = el('rashi').value !== 'auto' && el('topic').value !== 'auto'; };
    el('rashi').addEventListener('change', syncCount); el('topic').addEventListener('change', syncCount);

    function renderAll() {
        el('empty').classList.toggle('hidden', items.length > 0);
        el('grid').classList.toggle('hidden', !items.length);
        el('grid').innerHTML = '';
        items.forEach((it, idx) => el('grid').appendChild(box(it, idx)));
        syncAll();
    }

    function box(it, idx) {
        const b = document.createElement('div');
        b.className = 'bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col';
        b.innerHTML = `
            <div class="p-3 bg-purple-50 border-b border-purple-100 flex items-center justify-between gap-2 text-xs font-bold text-purple-900">
                <span class="truncate head"></span><button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-purple-300 text-purple-800 hover:bg-purple-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-purple-600 hover:bg-purple-700 text-white py-2">🎬 Video banao</button>
            </div>
            <div class="px-3 pb-2 text-[11px] font-semibold text-slate-500 st"></div>
            <div class="warn mx-3 mb-2 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[11px] text-amber-900 hidden">
                ⚠️ <span class="note"></span>
                <button type="button" class="ok mt-1 block font-bold text-emerald-700 hover:underline">✓ Maine jaanch liya</button>
            </div>
            <details class="border-t border-slate-100 text-xs"><summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Script badlo</summary>
                <div class="p-3 space-y-2 fields"></div></details>`;
        const slot = b.querySelector('.slot'), st = b.querySelector('.st'), head = b.querySelector('.head');
        const setHead = () => { head.textContent = `${LANG[it.language] || ''} · ${s(it.rashi_name)} · ${s(it.topic_label)} · ${s(it.title)}`; };
        setHead();
        it._status = t => { it.status = t; st.textContent = t; };
        it._status(it.status || (it.videoUrl ? '✅ Video save ho gayi — auto-post me shamil' : ''));
        const warn = b.querySelector('.warn'), syncWarn = () => warn.classList.toggle('hidden', it.confirmed || !!it.videoUrl);
        warn.querySelector('.note').textContent = s(it.warning);
        warn.querySelector('.ok').addEventListener('click', () => { it.confirmed = true; syncWarn(); });
        syncWarn();

        if (it.videoUrl && it.cardId) b.dataset.fbShare = SHARE_URL.replace('__ID__', it.cardId);
        if (it.videoUrl) {
            slot.innerHTML = `<video controls playsinline class="w-full rounded-lg" src="${it.videoUrl}"></video>`;
        } else {
            const cv = document.createElement('canvas');
            cv.width = 540; cv.height = 960; cv.className = 'w-full aspect-[9/16] rounded-lg bg-slate-900';
            slot.appendChild(cv);
            window.ReelSafe?.attachOverlay(cv, { sheet: () => { const tl = E.timeline(it, it.voice && it.voiceSig === voiceSig(it) ? it.voice : null); return { total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) }; } });
            it._canvas = cv;
            CoverKit.drawAt(cv, coverSpec(it));
        }
        const redraw = () => { if (it._canvas && !it._player && !it.videoUrl) CoverKit.drawAt(it._canvas, coverSpec(it)); };

        const play = b.querySelector('.play');
        play.addEventListener('click', () => {
            if (it.videoUrl) { slot.querySelector('video')?.play(); return; }
            if (it._player) { it._player.stop(); return; }
            const voice = it.voice && it.voiceSig === voiceSig(it) ? it.voice : null, tl = E.timeline(it, voice);
            play.textContent = '■ Stop';
            it._player = R.play({ canvas: it._canvas, total: tl.total, sounds: voice ? [{ url: voice.url, at: tl.voiceAt }] : [],
                draw: (ctx, t) => E.frame(ctx, it, tl, t),
                onEnd: () => { it._player = null; play.textContent = '▶ Preview'; redraw(); } });
        });
        b.querySelector('.make').addEventListener('click', () => make(it).catch(() => {}));
        b.querySelector('.remove').addEventListener('click', () => { it._player?.stop(); items.splice(idx, 1); renderAll(); });

        if (it.videoUrl) { b.querySelector('details').remove(); return b; }
        // ----- Edit -----
        const fields = b.querySelector('.fields'), changed = () => { it.voice = null; setHead(); redraw(); };
        const field = (label, get, set, rows = 1) => {
            const w = document.createElement('label'); w.className = 'block';
            w.innerHTML = `<span class="font-semibold text-slate-500">${label}</span><textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
            const ta = w.querySelector('textarea'); ta.value = K.str(get());
            ta.addEventListener('input', () => { set(ta.value); changed(); });
            fields.appendChild(w);
        };
        const heading = t => { const h = document.createElement('div'); h.className = 'pt-2 mt-1 border-t border-slate-100 font-bold text-slate-700'; h.textContent = t; fields.appendChild(h); };
        it.scenes.forEach(sc => {
            if (sc.role === 'cta') return;
            heading(ROLE[sc.role] + (sc.n ? ' ' + sc.n : '') + (sc.label ? ' · ' + sc.label : ''));
            field('Line 1' + (sc.role === 'hook' ? ' (badi, *shabd* = peela)' : ''), () => sc.lines[0], v => { sc.lines[0] = v; });
            field('Line 2 (*shabd* = peela)', () => sc.lines[1], v => { sc.lines[1] = v; });
            if (sc.role === 'yog') field('Kab (chhota, jaise: जून के बाद)', () => sc.when, v => { sc.when = v; });
            field('🎙 Awaaz', () => sc.say, v => { sc.say = v; }, 2);
        });
        heading('Post');
        field('Caption ki pehli line', () => it.caption, v => { it.caption = v; }, 2);
        return b;
    }

    const complete = it => it.scenes.every(x => s(x.say) && s(x.lines?.[0]));

    async function make(it) {
        if (it._making || it.videoUrl) return;
        it._making = true; it._player?.stop();
        try {
            if (!complete(it)) throw new Error('Har scene ki line + awaaz bhariye (✏️ Script badlo).');
            if (!it.confirmed) throw new Error('Pehle peeli chetavni padh kar "✓ Maine jaanch liya" dabaiye.');
            if (el('voiceOn').value !== '1') it.voice = null;
            else if (!it.voice || it.voiceSig !== voiceSig(it)) {
                it._status('🎙 AI awaaz ban rahi hai… (10–40 sec)');
                const d = await window.ReelEncoder.turn('voice', () => post(VOICE_URL, { language: it.language, segments: E.speech(it) }));
                it.voice = { audio: d.audio, url: d.url, seconds: d.seconds, starts: d.starts };
                it.voiceSig = voiceSig(it);
            }
            await K.ensureFonts();
            const tl = E.timeline(it, it.voice);
            const blob = await R.encode({ total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) }, p => it._status(`🎬 Video ban rahi hai… ${p}%`));
            it._status('💾 Awaaz jod kar save ho raha hai…');
            const fd = new FormData();
            fd.append('video', blob, `yog.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', CoverKit.dataUrl(coverSpec(it)));
            fd.append('duration', tl.total.toFixed(3));
            if (it.voice) { fd.append('audio', it.voice.audio); fd.append('audio_at', tl.voiceAt.toFixed(3)); }
            fd.append('language', it.language);
            fd.append('rashi', it.rashi);
            fd.append('topic', it.topic);
            fd.append('title', s(it.title) || s(it.scenes[0].lines[0]).replace(/\*/g, ''));
            fd.append('text', it.scenes.filter(x => x.role !== 'cta').map(x => `${s(x.lines[0])} ${s(x.lines[1])}`).join('\n').replace(/\*/g, ''));
            fd.append('caption', s(it.caption));
            const d = await window.ReelEncoder.turn('save', () => post(SAVE_URL, fd));
            it.videoUrl = d.url; it.cardId = d.card;
            it._status('✅ Video save ho gayi — auto-post me shamil');
            renderAll();
        } catch (e) {
            it._status('⚠️ ' + e.message);
            throw e;
        } finally { it._making = false; }
    }

    el('makeAllBtn').addEventListener('click', async () => {
        if (busy) return;
        busy = true; syncAll();
        const todo = pending().filter(it => it.confirmed && complete(it)), skipped = pending().length - todo.length;
        let ok = 0;
        await window.ReelEncoder.pool(todo, async (it, n) => {
            say(`Video ${n + 1}/${todo.length} ban rahi hai…`);
            try { await make(it); ok++; } catch (e) { /* card par error dikh raha hai */ }
        });
        busy = false;
        say(`✅ ${ok}/${todo.length} video ban gayi` + (skipped ? ` · ${skipped} chhodi (chetavni / adhoori script)` : ''), 8000);
        syncAll();
    });

    el('genBtn').addEventListener('click', async () => {
        const btn = el('genBtn');
        if (btn.disabled) return;
        btn.disabled = true; const old = btn.textContent; btn.textContent = 'Bana raha hai…';
        say('AI script likh raha hai… (har video ~20 sec)');
        try {
            const d = await post(GEN_URL, { rashi: el('rashi').value, topic: el('topic').value, language: el('language').value,
                count: parseInt(el('count').value, 10) || 1, skip: items.map(x => `yog:${x.rashi}:${x.topic}|${x.language}`) });
            await K.ensureFonts();
            d.scripts.forEach(x => items.push({ ...x, voice: null, voiceSig: '', videoUrl: null, status: '', confirmed: !s(x.warning) }));
            renderAll();
            say(`✓ ${d.scripts.length} script tayaar — ▶ Preview dekho, phir 🎬 Video banao`, 9000);
            if (d.errors?.length) alert('Ye script nahi bani (dobara "Script banao" dabao):\n' + d.errors.join('\n'));
        } catch (e) {
            say(null); alert('Error: ' + e.message);
        } finally { btn.disabled = false; btn.textContent = old; }
    });
})();
</script>
@endpush
@endsection
