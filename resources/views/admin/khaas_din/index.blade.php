@extends('layouts.admin')
@section('title', '📅 Khaas Din Video')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-slate-900 via-indigo-900 to-amber-600 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">📅 Grah · Grahan · Sankranti · Tyohar</span>
                <h1 class="text-2xl font-bold">Khaas Din Video — wo din jo jeevan par asar daalte hain</h1>
                <p class="text-indigo-100 text-sm mt-1">Din chuno → AI script (taarikh panchang se pakki) → us din ka apna rang + chitra + animation → awaaz → MP4. Post din se {{ $lead }} din pehle se din tak sabse pehle jaati hai.</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-indigo-800 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-indigo-50 disabled:opacity-50 disabled:cursor-not-allowed transition">
                ⚡ Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Din ki list + 30-Day Pre-Generator --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold">🗓 Festival & Ekadashi 30-Day Pre-Generator <span class="text-xs font-normal text-slate-500">(ek saath 15 tak chuno · Full 2D Deity + Animation)</span></h2>
                <p class="text-xs text-emerald-700 font-semibold mt-0.5">📊 Next 30 Days Ready: {{ $window30['done'] }} / {{ $window30['total'] }} festivals & ekadashi pre-generated</p>
            </div>
            <div class="flex items-center gap-2">
                @if (! empty($window30['pendingIds']))
                    <button id="pick30Btn" type="button" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 transition">
                        ⚡ Select All Pending (Next 30 Days)
                    </button>
                @endif
                <span id="pickCount" class="text-xs font-semibold text-indigo-700">0 chune</span>
            </div>
        </div>
        <div class="max-h-96 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
            @forelse ($rows as $r)
                <label class="flex items-center gap-3 px-3 py-2 text-sm hover:bg-indigo-50 cursor-pointer">
                    <input type="checkbox" class="pick w-4 h-4 accent-indigo-600 shrink-0" value="{{ $r['id'] }}">
                    <span class="w-24 shrink-0 font-semibold text-slate-700">{{ $r['date'] }}</span>
                    <span class="flex-1 min-w-0">
                        <span class="font-medium">{{ $r['name'] }}</span>
                        @if ($r['warn'])<span class="text-amber-700 text-xs" title="Panchang srot me matbhed">⚠ jaanch lein</span>@endif
                        <span class="block text-xs text-slate-500">
                            {{ ['gochar' => '🪐 Gochar', 'vakri' => '↩ Vakri', 'margi' => '↪ Margi', 'sankranti' => '☀ Sankranti', 'grahan' => '🌑 Grahan', 'tyohar' => '🪔 Tyohar', 'vrat' => '🙏 Vrat'][$r['kind']] ?? $r['kind'] }}
                            · {{ $r['days'] <= 0 ? 'aaj' : ($r['days'] === 1 ? 'kal' : $r['days'] . ' din baad') }}
                            @if ($r['days'] <= $lead) <b class="text-red-600">· abhi post hone ka samay</b> @endif
                        </span>
                    </span>
                    <span class="shrink-0 text-xs text-right leading-5">
                        <span class="{{ $r['hindi'] ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">{{ $r['hindi'] ? '✓' : '○' }} हिं</span><br>
                        <span class="{{ $r['gujarati'] ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">{{ $r['gujarati'] ? '✓' : '○' }} ગુ</span>
                    </span>
                </label>
            @empty
                <p class="p-4 text-sm text-slate-500">Aage koi din list me nahi.</p>
            @endforelse
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-sm flex items-center gap-2">🌐
                <select id="language" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    <option value="both" selected>हिंदी + ગુજરાતી (dono)</option>
                    <option value="hindi">हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                </select>
            </label>
            <label class="text-sm flex items-center gap-2">🎙
                <select id="voiceOn" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    <option value="1" selected>AI awaaz ke saath</option>
                    <option value="0">Bina awaaz (chup video)</option>
                </select>
            </label>
            <button id="genBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-5 py-2.5 rounded-xl shadow">✨ Script banao</button>
            <span id="status" class="hidden text-sm font-semibold text-indigo-700"></span>
        </div>
        <p class="text-xs text-slate-500">
            Taarikhein Drik Panchang (IST) se jaanchi hui hain, grah ki badi ghatnayein ek aur srot se milayi hui. "⚠ jaanch lein" wale din par srot me matbhed hai — wahan video me kya bola hai, ek baar sun lijiye.
            Har din ki video din se {{ $lead }} din pehle se din tak hi post hogi — din nikal gaya to apne aap ruk jaayegi.
        </p>
    </div>

    {{-- Scripts --}}
    <div id="empty" class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500 text-sm">
        Upar se din chuno aur <b>✨ Script banao</b> dabao — har din ka apna rang aur animation, har bhasha ki alag video.
    </div>
    <div id="grid" class="hidden grid sm:grid-cols-2 lg:grid-cols-3 gap-5"></div>

    {{-- Collections --}}
    @if ($collections->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold mb-3">📚 Bani hui videos</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach ($collections as $c)
                    <a href="{{ route('admin.khaas_din.show', $c) }}" class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 hover:bg-indigo-50">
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
@include('admin.partials._reel_deities')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_encoder')
@include('admin.khaas_din._engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const PENDING_30 = @json($window30['pendingIds']);
    const K = window.CanvasKit, R = window.ReelEncoder, E = window.KhaasDinEngine, el = id => document.getElementById(id);
    // 🖼 Cover: sirf icon + text, har video ka design alag (CoverKit)
    const coverSpec = it => ({ title: it.event_label, sub: it.date_label, tag: '', icon: ({ shani: '🪐', guru: '🌟', surya: '☀️', chandra: '🌙', mangal: '🔴', shukra: '💖', budh: '🟢', rahu: '🐍', ketu: '☄️', grahan: '🌑', diya: '🪔', kite: '🪁', shivling: '🔱', kalash: '🏺', holi: '🎨', dhanush: '🏹', gada: '🚩', rakhi: '🧵', matki: '🍯', ganesh: '🐘', pitru: '🙏', crow: '🐦', lakshmi: '🪷', parvat: '🏔️', karva: '🌕', tulsi: '🌿', vat: '🌳', pustak: '📖', naag: '🐍' })[it.icon] || '✨', seed: (it.event_label || '') + it.language });
    const GEN_URL = @json(route('admin.khaas_din.generate')), VOICE_URL = @json(route('admin.khaas_din.voice')), SAVE_URL = @json(route('admin.khaas_din.save'));
    const items = [];
    const SHARE_URL = @json(route('admin.cards.share_caption', '__ID__'));   // 📤 Facebook pe Share (layout ka button)
    let busy = false, sayTimer = null;
    const s = v => K.str(v).trim();
    const ROLE = { hook: '🏷 Hook', kya: '❓ Kya ho raha hai', asar: '🎯 Asar', upay: '🪔 Upay', cta: '👉 Save' };
    const LANG = { hindi: 'हिंदी', gujarati: 'ગુજરાતી' };

    // ----- din chunna (max 15) -----
    const picks = () => [...document.querySelectorAll('.pick:checked')].map(x => x.value);
    const syncPickCount = () => { el('pickCount').textContent = picks().length + ' chune'; };
    document.querySelectorAll('.pick').forEach(cb => cb.addEventListener('change', () => {
        if (picks().length > 15) { cb.checked = false; alert('Ek saath 15 din tak.'); }
        syncPickCount();
    }));
    el('pick30Btn')?.addEventListener('click', () => {
        const set = new Set(PENDING_30.slice(0, 15));
        document.querySelectorAll('.pick').forEach(cb => { cb.checked = set.has(cb.value); });
        syncPickCount();
    });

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
            <div class="p-3 bg-indigo-50 border-b border-indigo-100 flex items-center justify-between gap-2 text-xs font-bold text-indigo-900">
                <span class="truncate head"></span><button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-indigo-300 text-indigo-800 hover:bg-indigo-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white py-2">🎬 Video banao</button>
            </div>
            <div class="px-3 pb-2 text-[11px] font-semibold text-slate-500 st"></div>
            <div class="warn mx-3 mb-2 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[11px] text-amber-900 hidden">
                ⚠️ <span class="note"></span>
                <button type="button" class="ok mt-1 block font-bold text-emerald-700 hover:underline">✓ Maine jaanch liya</button>
            </div>
            <details class="border-t border-slate-100 text-xs"><summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Script badlo</summary>
                <div class="p-3 space-y-2 fields"></div></details>`;
        const slot = b.querySelector('.slot'), st = b.querySelector('.st'), head = b.querySelector('.head');
        const setHead = () => { head.textContent = `${LANG[it.language] || ''} · ${s(it.date_label)} · ${s(it.event_label)}`; };
        setHead();
        it._status = t => { it.status = t; st.textContent = t; };
        it._status(it.status || (it.videoUrl ? '✅ Video save ho gayi — din se pehle apne aap post hogi' : ''));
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
        heading('📅 Din');
        field('Badi taarikh', () => it.date_label, v => { it.date_label = v; });
        field('Din ka naam', () => it.event_label, v => { it.event_label = v; });
        it.scenes.forEach(sc => {
            if (sc.role === 'cta') return;
            heading(ROLE[sc.role] + (sc.n ? ' ' + sc.n : ''));
            field('Line 1 (*shabd* = sunehra)', () => sc.lines[0], v => { sc.lines[0] = v; });
            field('Line 2', () => sc.lines[1], v => { sc.lines[1] = v; });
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
            await E.preloadDeities(it);
            const tl = E.timeline(it, it.voice);
            const blob = await R.encode({ total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) }, p => it._status(`🎬 Video ban rahi hai… ${p}%`));
            it._status('💾 Awaaz + SFX jod kar save ho raha hai…');
            const fd = new FormData();
            fd.append('video', blob, `din.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', CoverKit.dataUrl(coverSpec(it)));
            fd.append('duration', tl.total.toFixed(3));
            if (it.voice) { fd.append('audio', it.voice.audio); fd.append('audio_at', tl.voiceAt.toFixed(3)); }
            tl.cuts.slice(1, 7).forEach(at => fd.append('whooshes[]', at.toFixed(3)));
            fd.append('language', it.language);
            fd.append('event', it.event_id);
            fd.append('title', s(it.title) || s(it.event_label));
            fd.append('text', it.scenes.filter(x => x.role !== 'cta').map(x => `${s(x.lines[0])} ${s(x.lines[1])}`).join('\n').replace(/\*/g, ''));
            fd.append('caption', s(it.caption));
            const d = await window.ReelEncoder.turn('save', () => post(SAVE_URL, fd));
            it.videoUrl = d.url; it.cardId = d.card;
            it._status('✅ Video save ho gayi — din se pehle apne aap post hogi');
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
        if (!picks().length) { alert('Upar list se kam se kam ek din chuno.'); return; }
        btn.disabled = true; const old = btn.textContent; btn.textContent = 'Bana raha hai…';
        say('AI script likh raha hai… (har video ~20 sec)');
        try {
            const d = await post(GEN_URL, { ids: picks(), language: el('language').value });
            await K.ensureFonts();
            await Promise.all(d.scripts.map(x => E.preloadDeities(x)));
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
