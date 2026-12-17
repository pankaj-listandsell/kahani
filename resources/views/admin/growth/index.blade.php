@extends('layouts.admin')
@section('title', '📈 Growth Tips Video')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-fuchsia-700 via-pink-600 to-orange-500 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">📈 Views &amp; Followers Tips</span>
                <h1 class="text-2xl font-bold">Growth Tips Video — Facebook / Instagram settings</h1>
                <p class="text-pink-100 text-sm mt-1">AI script likhta hai → phone ki screen par step-by-step animation (tap + zoom) → awaaz → MP4 → auto-post. Hindi + Gujarati.</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-pink-700 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-pink-50 disabled:opacity-50 disabled:cursor-not-allowed transition">
                ⚡ Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="grid sm:grid-cols-4 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">💡 Tip</label>
                <select id="tip" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">
                    <option value="auto" selected>🎲 Auto — jo abhi tak nahi bana, wo</option>
                    @foreach ($tips as $key => $label)
                        @php $d = $done[$key] ?? []; @endphp
                        <option value="{{ $key }}">{{ $label }}{{ $d ? '  ✓ ' . implode(', ', array_map(fn ($l) => $l === 'gujarati' ? 'Guj' : 'Hin', $d)) : '' }}</option>
                    @endforeach
                    <option value="custom">✍️ Apna topic (AI steps bhi khud banayega)</option>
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
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🔢 Kitne tip (Auto)</label>
                <select id="count" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">
                    @foreach ([1, 2, 3, 4, 5] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                </select>
            </div>
        </div>
        <textarea id="idea" rows="2" maxlength="300" placeholder="Jaise: Instagram par close friends story kaise lagaye, ya Facebook par reel ko schedule kaise kare"
                  class="hidden w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        <div class="flex flex-wrap items-center gap-3">
            <button id="genBtn" class="bg-pink-600 hover:bg-pink-700 text-white font-bold px-5 py-2.5 rounded-xl shadow">✨ Script banao</button>
            <label class="text-sm flex items-center gap-2">
                🎙 Awaaz
                <select id="voiceOn" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    <option value="1" selected>AI awaaz ke saath</option>
                    <option value="0">Bina awaaz (chup video)</option>
                </select>
            </label>
            <span id="status" class="hidden text-sm font-semibold text-pink-700"></span>
        </div>
        <p class="text-xs text-slate-500">
            Taiyar tip me raasta (kaunsi screen, kya search karna) pehle se tay hai — AI sirf bolne aur likhne ke shabd banata hai.
            "Apna topic" me AI raasta bhi khud banata hai, isliye post se pehle ek baar jaanch lijiye. Facebook / Instagram apne menu badalte rehte hain.
        </p>
    </div>

    {{-- Scripts --}}
    <div id="empty" class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500 text-sm">
        Upar se tip chuno aur <b>✨ Script banao</b> dabao — har bhasha ki alag video banegi.
    </div>
    <div id="grid" class="hidden grid sm:grid-cols-2 lg:grid-cols-3 gap-5"></div>

    {{-- Collections --}}
    @if ($collections->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold mb-3">📚 Bani hui videos</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach ($collections as $c)
                    <a href="{{ route('admin.growth.show', $c) }}" class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 hover:bg-pink-50">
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
@include('admin.growth._engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const K = window.CanvasKit, R = window.ReelEncoder, E = window.GrowthEngine, el = id => document.getElementById(id);
    // 🖼 Cover: sirf icon + text, har video ka design alag (CoverKit)
    const coverSpec = it => ({ title: it.hook, sub: it.hook_sub, tag: it.badge, icon: ['📈', '🚀', '💡', '🎯'][(it.hook || '').length % 4], seed: (it.hook || '') + it.language });
    const GEN_URL = @json(route('admin.growth.generate')), VOICE_URL = @json(route('admin.growth.voice')), SAVE_URL = @json(route('admin.growth.save'));
    const items = [];
    let busy = false, sayTimer = null;
    const s = v => K.str(v).trim();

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

    el('tip').addEventListener('change', () => {
        el('idea').classList.toggle('hidden', el('tip').value !== 'custom');
        el('count').disabled = el('tip').value !== 'auto';
    });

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
            <div class="p-3 bg-pink-50 border-b border-pink-100 flex items-center justify-between gap-2 text-xs font-bold text-pink-900">
                <span class="truncate head"></span><button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-pink-300 text-pink-800 hover:bg-pink-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-pink-600 hover:bg-pink-700 text-white py-2">🎬 Video banao</button>
            </div>
            <div class="px-3 pb-2 text-[11px] font-semibold text-slate-500 st"></div>
            <div class="warn mx-3 mb-2 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[11px] text-amber-900 hidden">
                ⚠️ <span class="note"></span>
                <button type="button" class="ok mt-1 block font-bold text-emerald-700 hover:underline">✓ Maine jaanch liya</button>
            </div>
            <details class="border-t border-slate-100 text-xs"><summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Script badlo</summary>
                <div class="p-3 space-y-2 fields"></div></details>`;
        const slot = b.querySelector('.slot'), st = b.querySelector('.st'), head = b.querySelector('.head');
        const setHead = () => { head.textContent = `${LANG[it.language] || ''} · ${it.platform === 'fb' ? 'Facebook' : 'Instagram'} · ${s(it.title)}`; };
        setHead();
        it._status = t => { it.status = t; st.textContent = t; };
        it._status(it.status || (it.videoUrl ? '✅ Video save ho gayi — auto-post me shamil' : ''));
        const warn = b.querySelector('.warn'), syncWarn = () => warn.classList.toggle('hidden', it.confirmed || !!it.videoUrl);
        warn.querySelector('.note').textContent = s(it.warning);
        warn.querySelector('.ok').addEventListener('click', () => { it.confirmed = true; syncWarn(); });
        syncWarn();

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
        const field = (label, get, set, rows = 1, parent = fields) => {
            const w = document.createElement('label'); w.className = 'block';
            w.innerHTML = `<span class="font-semibold text-slate-500">${label}</span><textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
            const ta = w.querySelector('textarea'); ta.value = K.str(get());
            ta.addEventListener('input', () => { set(ta.value); changed(); });
            parent.appendChild(w);
        };
        const heading = t => { const h = document.createElement('div'); h.className = 'pt-2 mt-1 border-t border-slate-100 font-bold text-slate-700'; h.textContent = t; fields.appendChild(h); };
        field('🏷 Hook (badi line, *shabd* = peela)', () => it.hook, v => { it.hook = v; });
        field('Hook ki chhoti line', () => it.hook_sub, v => { it.hook_sub = v; });
        field('🎙 Hook ki awaaz', () => it.say_hook, v => { it.say_hook = v; }, 2);
        it.steps.forEach((stp, i) => {
            heading(`Step ${i + 1}`);
            field('Screen par line 1', () => stp.caption[0], v => { stp.caption[0] = v; });
            field('Screen par line 2 (*shabd* = peela)', () => stp.caption[1], v => { stp.caption[1] = v; });
            field('🎙 Awaaz', () => stp.say, v => { stp.say = v; }, 2);
        });
        heading('Result');
        field('Line 1', () => it.result[0], v => { it.result[0] = v; });
        field('Badi line (*shabd* = peela)', () => it.result[1], v => { it.result[1] = v; });
        field('Faayda (chhoti line)', () => it.result_sub, v => { it.result_sub = v; });
        field('🎙 Result ki awaaz', () => it.say_result, v => { it.say_result = v; }, 2);
        field('Badge (phone par, jaise HD ✓)', () => it.badge, v => { it.badge = v; });
        heading('Post');
        field('Caption ki pehli line', () => it.caption, v => { it.caption = v; }, 2);
        return b;
    }

    const complete = it => s(it.hook) && s(it.say_hook) && s(it.say_result) && it.steps.every(x => s(x.say) && s(x.caption[0]));

    async function make(it) {
        if (it._making || it.videoUrl) return;
        it._making = true; it._player?.stop();
        try {
            if (!complete(it)) throw new Error('Hook, har step ki line + awaaz, aur result ki awaaz bhariye (✏️ Script badlo).');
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
            fd.append('video', blob, `growth.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', CoverKit.dataUrl(coverSpec(it)));
            fd.append('duration', tl.total.toFixed(3));
            if (it.voice) { fd.append('audio', it.voice.audio); fd.append('audio_at', tl.voiceAt.toFixed(3)); }
            fd.append('language', it.language);
            fd.append('key', it.key);
            fd.append('title', s(it.title) || s(it.hook).replace(/\*/g, ''));
            fd.append('text', [s(it.hook), ...it.steps.map((x, i) => `${i + 1}. ${s(x.caption[0])} ${s(x.caption[1])}`), s(it.result.join(' '))].join('\n').replace(/\*/g, ''));
            fd.append('caption', s(it.caption));
            const d = await window.ReelEncoder.turn('save', () => post(SAVE_URL, fd));
            it.videoUrl = d.url;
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
        const tip = el('tip').value, idea = s(el('idea').value);
        if (tip === 'custom' && idea.length < 8) { alert('Apna topic likhiye.'); return; }
        btn.disabled = true; const old = btn.textContent; btn.textContent = 'Bana raha hai…';
        say('AI script likh raha hai… (20–60 sec)');
        try {
            const d = await post(GEN_URL, { tip, idea, language: el('language').value, count: parseInt(el('count').value, 10) || 1,
                skip: items.filter(x => x.key !== 'custom').map(x => `tip:${x.key}|${x.language}`) });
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
