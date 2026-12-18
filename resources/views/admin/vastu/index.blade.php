@extends('layouts.admin')
@section('title', '🏠 Vastu Video')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-emerald-900 via-teal-800 to-amber-600 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🏠 AI Video · हिंदी + ગુજરાતી</span>
                <h1 class="text-2xl font-bold">Vastu ke Chhote Niyam</h1>
                <p class="text-emerald-50 text-sm mt-1">Topic chuno → AI script + har niyam ki AI tasveer → ghoomta disha-compass, ✓ सही / ✗ गलत stamp aur AI awaaz wali video. Har video ka look alag (6 theme).</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-teal-800 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-teal-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2">
                <span>⚡</span> Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide">✍️ Topic</label>
                <button type="button" id="nextTopic" class="text-xs font-semibold text-teal-700 hover:underline">🎲 Agla naya topic</button>
            </div>
            <textarea id="topic" rows="2" maxlength="300"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 focus:outline-none"
                      placeholder="Neeche se chuno ya apna likho, jaise: घर में तिजोरी किस दिशा में रखें"></textarea>
            <div class="flex flex-wrap gap-2 mt-2 text-xs" id="examples">
                @foreach ($topics as $t)
                    <button type="button" data-topic="{{ $t['topic'] }}" data-done="{{ $t['hindi'] && $t['gujarati'] ? 1 : 0 }}"
                            class="ex px-2.5 py-1 rounded-full border {{ $t['hindi'] || $t['gujarati'] ? 'border-slate-200 text-slate-400 bg-slate-50' : 'border-teal-200 text-teal-800 hover:bg-teal-50' }}">
                        {{ $t['topic'] }}
                        @if ($t['hindi'])<span class="ml-1 text-emerald-600 font-bold">✓HI</span>@endif
                        @if ($t['gujarati'])<span class="ml-1 text-emerald-600 font-bold">✓GU</span>@endif
                    </button>
                @endforeach
            </div>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🎨 Look</label>
                <select id="look" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 focus:outline-none font-medium">
                    <option value="" selected>🔄 Auto — har video alag</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🌐 Language</label>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500 focus:outline-none font-medium">
                    <option value="hindi,gujarati">Dono — हिंदी + ગુજરાતી</option>
                    <option value="hindi" selected>हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                </select>
            </div>
            <div class="flex items-end">
                <button id="genBtn" class="w-full bg-gradient-to-r from-teal-700 to-amber-600 hover:from-teal-800 hover:to-amber-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">
                    <span id="genText">Script banao</span>
                </button>
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer select-none">
            <input type="checkbox" id="sfx" checked class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
            <span>✨ Scene badalne par whoosh</span>
        </label>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            1) <b>Script banao</b> → har niyam ki AI tasveer apne aap banti hai → ▶ Preview (bina awaaz), ✏️ se text / disha / sahi-galat badlo.
            2) <b>🎬 Video banao</b> → AI awaaz + animation se final reel, apne aap save aur auto-post (Instagram / Facebook / YouTube) me shamil.
            Video yahi browser tab banata hai (1–2 min/video, Chrome ya Edge) — tab khula rakho. Labh "माना जाता है" ki bhasha me aate hain — post se pehle ek baar padh lijiye.
        </p>
        <div id="progressBox" class="hidden pt-1">
            <div class="text-xs font-semibold text-slate-600 mb-1"><span id="progressText"></span></div>
            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div id="progressBar" class="bg-gradient-to-r from-teal-700 to-amber-600 h-2 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <div id="emptyState" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">🏠</span>
        <p class="font-bold text-slate-600">Abhi koi script nahi bani</p>
        <p class="text-xs mt-1">Topic chuno aur "Script banao" dabao.</p>
    </div>

    <div id="previewGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>

    {{-- Saved --}}
    <div class="mt-10 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="font-bold text-slate-800 flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
            <span>💾</span> Saved Collections ({{ $collections->count() }})
        </h3>
        @forelse ($collections as $c)
            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 mb-2.5 hover:border-teal-400 transition gap-3">
                <a href="{{ route('admin.vastu.show', $c) }}" class="flex-1 flex items-center justify-between gap-3 group">
                    <span class="font-bold text-slate-800 group-hover:text-teal-700 transition">🏠 {{ $c->title }}</span>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-teal-100 text-teal-800 rounded-full">{{ $c->cards_count }} videos</span>
                </a>
                <form method="POST" action="{{ route('admin.vastu.destroy', $c) }}" onsubmit="return confirm('Poori collection (saari videos) delete karein?')">
                    @csrf @method('DELETE')
                    <button class="text-xs font-semibold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1.5 rounded-lg transition">🗑 Delete</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-500 text-center py-4">Abhi koi video save nahi hai — upar se banayein! 🏠</p>
        @endforelse
    </div>
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.vastu._vastu')
@include('admin.partials._reel_encoder')
@include('admin.toon._engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.vastu.generate'));
    const VOICE_URL = @json(route('admin.vastu.voice'));
    const SAVE_URL = @json(route('admin.vastu.save'));
    const IMG_AI_URL = @json(route('admin.vastu.image.ai'));
    const IMG_UPLOAD_URL = @json(route('admin.vastu.image.upload'));
    const PERSONAS = @json(collect(\App\Services\GeminiTtsService::PERSONAS)->map(fn ($p) => $p[2]), JSON_UNESCAPED_UNICODE);
    const CAMERAS = @json(\App\Services\ViralStudioAiService::AI_SCENE_CAMERAS);
    const DIRS = @json(\App\Services\ViralStudioAiService::VASTU_DIRS);
    let videoNo = {{ (int) $videos }};   // Auto look: har nayi video agla look

    const K = window.CanvasKit;
    const E = window.ToonEngine;
    const LOOKS = window.VastuLooks;
    const LOOK_KEYS = Object.keys(LOOKS);
    const el = id => document.getElementById(id);
    const LANG_TAG = { hindi: 'HI', gujarati: 'GU' };
    let items = [];
    let busy = false;

    LOOK_KEYS.forEach(k => el('look').insertAdjacentHTML('beforeend', `<option value="${k}">${LOOKS[k].label}</option>`));
    document.querySelectorAll('#examples .ex').forEach(b => b.addEventListener('click', () => { el('topic').value = b.dataset.topic; }));
    el('nextTopic').addEventListener('click', () => {
        const free = [...document.querySelectorAll('#examples .ex')].filter(b => b.dataset.done !== '1');
        const pick = free.find(b => !b.classList.contains('text-slate-400')) || free[0];
        if (pick) el('topic').value = pick.dataset.topic; else alert('Saare taiyar topic ban chuke — apna topic likho.');
    });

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
    const nextLook = () => el('look').value || LOOK_KEYS[(videoNo++) % LOOK_KEYS.length];

    // ---------- Script ----------
    el('genBtn').addEventListener('click', async () => {
        if (busy) return;
        const topic = el('topic').value.trim();
        if (topic.length < 3) { alert('Topic chuno ya likho.'); return; }
        const languages = el('language').value.split(',');
        busy = true;
        el('genBtn').disabled = true;
        el('genText').textContent = 'Likh raha hai…';
        try {
            const got = [];
            let source = null;
            for (let i = 0; i < languages.length; i++) {
                progress(i === 0 ? `AI ${languages[i]} script likh raha hai…` : `${languages[i]} anuvaad…`, 20 + i * 40);
                const d = await post(GEN_URL, { topic, language: languages[i], source });
                source ??= d.item;
                got.push(d.item);
            }
            const group = 'g' + Date.now();
            const fresh = got.map(it => ({ ...it, style: 'vastu', look: nextLook(), group, voice: null, videoUrl: null, status: '' }));
            items = [...items, ...fresh];
            await K.ensureFonts();
            renderAll();
            autoImages(fresh);
            el('makeAllBtn').disabled = !items.some(it => !it.videoUrl);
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

    // ---------- Cards ----------
    function renderAll() {
        el('emptyState').classList.toggle('hidden', items.length > 0);
        const grid = el('previewGrid');
        grid.classList.toggle('hidden', !items.length);
        grid.innerHTML = '';
        items.forEach((it, idx) => grid.appendChild(buildBox(it, idx)));
    }

    function buildBox(it, idx) {
        const box = document.createElement('div');
        box.className = 'bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col';
        box.innerHTML = `
            <div class="p-3 bg-teal-50 border-b border-teal-100 flex items-center justify-between gap-2 text-xs font-bold text-teal-900">
                <span class="truncate">${(LOOKS[it.look] || {}).label || '🏠'} · ${K.esc(it.title)} · ${LANG_TAG[it.lang] || ''}</span>
                <button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 media-slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-teal-300 text-teal-700 hover:bg-teal-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-teal-700 hover:bg-teal-800 text-white py-2">🎬 Video banao</button>
            </div>
            <div class="px-3 pb-2 text-[11px] font-semibold text-slate-500 status"></div>
            ${it.warning && !it.videoUrl ? `<div class="mx-3 mb-2 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[11px] text-amber-800">⚠️ AI ki chhoti galti — ✏️ Edit me theek karein: ${K.esc(it.warning)}</div>` : ''}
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
            cv.className = 'w-full aspect-[9/16] rounded-lg bg-slate-900';
            slot.appendChild(cv);
            window.ReelSafe?.attachOverlay(cv, {
                sheet: () => { const tm = it.voice || E.estimateTiming(E.segments(it)); return { total: tm.seconds + E.COVER_LEAD, draw: (ctx, t) => E.videoFrame(ctx, it, tm, t) }; },
            });
            it._canvas = cv;
            E.drawCoverAt(cv, it);
        }

        const playBtn = box.querySelector('.play');
        playBtn.addEventListener('click', () => {
            if (it.videoUrl) { slot.querySelector('video')?.play(); return; }
            if (it._player) { it._player.stop(); return; }
            const timing = it.voice || E.estimateTiming(E.segments(it));
            playBtn.textContent = '■ Stop';
            it._player = E.play(it._canvas, it, timing, it.voice ? it.voice.url : null, () => { it._player = null; playBtn.textContent = '▶ Preview'; });
        });
        box.querySelector('.make').addEventListener('click', () => makeVideo(it).catch(() => {}));
        box.querySelector('.remove').addEventListener('click', () => {
            it._player?.stop();
            items.splice(idx, 1);
            el('makeAllBtn').disabled = !items.some(x => !x.videoUrl);
            renderAll();
        });

        if (it.videoUrl) return box;
        const fields = box.querySelector('.fields');
        const redraw = () => { if (it._canvas && !it._player) E.drawCoverAt(it._canvas, it); };
        const changedText = () => { it.voice = null; redraw(); };   // text badla = awaaz dobara
        const addField = (label, get, set, rows = 2, voiceText = true) => {
            const wrap = document.createElement('label');
            wrap.className = 'block';
            wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span><textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
            const ta = wrap.querySelector('textarea');
            ta.value = K.str(get());
            ta.addEventListener('input', () => { set(ta.value); voiceText ? changedText() : redraw(); });
            fields.appendChild(wrap);
            return wrap;
        };
        const addSelect = (label, options, get, set) => {
            const wrap = document.createElement('label');
            wrap.className = 'block';
            wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span><select class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs">${options.map(([v, l]) => `<option value="${v}">${l}</option>`).join('')}</select>`;
            const sel = wrap.querySelector('select');
            sel.value = get();
            sel.addEventListener('change', () => { set(sel.value); redraw(); });
            return wrap;
        };
        const row = (...nodes) => { const r = document.createElement('div'); r.className = 'grid grid-cols-2 gap-2'; nodes.forEach(n => r.appendChild(n)); fields.appendChild(r); };

        imageSection(fields, it);
        row(
            addSelect('🎨 Look', LOOK_KEYS.map(k => [k, LOOKS[k].label]), () => it.look, v => { it.look = v; renderAll(); }),
            addSelect('🎙 Aawaz', Object.entries(PERSONAS), () => it.persona || 'sutradhar', v => { it.persona = v; it.voice = null; }),
        );
        addField('❓ Bada sawaal (shuru me)', () => it.question_hook, v => { it.question_hook = v; }, 1, false);
        addField('📜 Title', () => it.title, v => { it.title = v; }, 1, false);
        addField('Subtitle', () => it.subtitle, v => { it.subtitle = v; }, 1, false);
        addField('✨ Hook (cover)', () => it.hook, v => { it.hook = v; }, 1, false);
        addField('🎙 Intro (awaaz)', () => it.intro, v => { it.intro = v; }, 3);
        addField('🧭 Doosre drishya ka heading', () => it.source, v => { it.source = v; }, 1, false);
        addField('🎙 Overview (awaaz)', () => it.overview, v => { it.overview = v; }, 3);
        const dirLabel = { north: 'उत्तर (N)', northeast: 'ईशान (NE)', east: 'पूर्व (E)', southeast: 'आग्नेय (SE)', south: 'दक्षिण (S)', southwest: 'नैऋत्य (SW)', west: 'पश्चिम (W)', northwest: 'वायव्य (NW)', center: 'ब्रह्मस्थान (beech)', none: '— compass nahi' };
        it.items.forEach((x, j) => {
            const head = document.createElement('div');
            head.className = 'pt-2 mt-2 border-t border-slate-100 font-bold text-teal-700';
            head.textContent = `${x.type === 'upay' ? '✨ Upay' : '🏠 Niyam ' + (j + 1)} · ${x.name}`;
            fields.appendChild(head);
            if (x.type !== 'upay') {
                row(
                    addSelect('🧭 Disha', DIRS.map(d => [d, dirLabel[d] || d]), () => x.dir || 'none', v => { x.dir = v; }),
                    addSelect('✓ / ✗', [['do', '✓ Sahi (karein)'], ['dont', '✗ Galat (na karein)']], () => x.kind || 'do', v => { x.kind = v; }),
                );
            }
            fields.appendChild(addSelect('🎥 Camera', CAMERAS.map(c => [c, c]), () => x.camera || 'zoom_in', v => { x.camera = v; }));
            addField('Screen par niyam', () => x.name, v => { x.name = v; x.hide_badge = !v.trim(); }, 1, false);
            addField('🎙 Awaaz', () => x.line, v => { x.line = v; }, 3);
            if (x.type === 'upay') addField('✅ Upay ke kadam (har line ek)', () => (x.points || []).join('\n'), v => { x.points = v.split('\n').map(s => s.trim()).filter(Boolean).slice(0, 3); }, 3, false);
            addField('Peele shabd (comma se)', () => (x.highlight || []).join(', '), v => { x.highlight = v.split(',').map(s => s.trim()).filter(Boolean); }, 1, false);
        });
        addField('🙏 Seekh (screen)', () => it.moral, v => { it.moral = v; }, 1, false);
        addField('🎙 Outro (awaaz)', () => it.outro, v => { it.outro = v; }, 3);
        addField('Screen sawaal', () => it.question, v => { it.question = v; }, 1, false);
        addField('Caption', () => it.caption, v => { it.caption = v; }, 2, false);
        addField('Hashtags', () => it.hashtags, v => { it.hashtags = v; }, 2, false);
        return box;
    }

    // ---------- 🖼 AI tasveerein (Hindi + Gujarati dono me wahi) ----------
    const targetOf = (it, pos) => pos < 0 ? it : it.items[pos];
    const queryOf = (it, pos) => K.str(targetOf(it, pos).image_query).trim() || (pos < 0 ? K.str(it.title) : K.str(it.items[pos].name));
    const siblings = it => items.filter(x => x.group === it.group);
    function loadImg(target, url) {
        target.image = url;
        if (!url) { target._imgEl = null; return Promise.resolve(); }
        const img = new Image();
        target._imgEl = img;
        return new Promise(res => { img.onload = res; img.onerror = res; img.src = url; });
    }
    async function setImage(it, pos, url) {
        await Promise.all(siblings(it).map(x => targetOf(x, pos) ? loadImg(targetOf(x, pos), url) : null));
        siblings(it).forEach(x => { if (x._canvas && !x._player) E.drawCoverAt(x._canvas, x); });
        document.querySelectorAll(`[data-thumb="${it.group}:${pos}"]`).forEach(im => { im.src = url || ''; im.classList.toggle('invisible', !url); });
    }
    function imagesReady(it) {
        const imgs = [it._imgEl, ...it.items.map(x => x._imgEl)].filter(Boolean);
        return Promise.all(imgs.map(img => img.complete ? null : new Promise(r => { img.onload = r; img.onerror = r; })));
    }
    async function autoImages(fresh) {
        const it = fresh[0];
        if (!it) return;
        const slots = [-1, ...it.items.map((_, j) => j)];
        let done = 0, fail = 0;
        for (const pos of slots) {
            fresh.forEach(x => x._status && x._status(`🎨 AI tasveer ban rahi hai… ${done}/${slots.length}`));
            try { await setImage(it, pos, (await post(IMG_AI_URL, { subject: queryOf(it, pos) })).url); }
            catch (e) { fail++; }
            done++;
        }
        fresh.forEach(x => x._status && x._status(fail
            ? `⚠️ ${slots.length - fail}/${slots.length} tasveer bani — baaki ✏️ Edit me ✨ dabao`
            : `🎨 ${done} AI tasveer taiyar — pasand na aaye to ✏️ Edit me ✨ dabao`));
    }
    function imageSection(fields, it) {
        const sec = document.createElement('div');
        sec.className = 'space-y-2 pb-2 mb-2 border-b border-slate-100';
        sec.innerHTML = `<div class="font-bold text-slate-700">🖼 AI tasveerein <span class="font-normal text-slate-400">(Hindi + Gujarati dono me)</span></div>`;
        [-1, ...it.items.map((_, j) => j)].forEach(pos => {
            const tgt = targetOf(it, pos);
            const r = document.createElement('div');
            r.className = 'border border-slate-200 rounded-lg p-2';
            r.innerHTML = `
                <div class="flex items-center gap-2">
                    <img data-thumb="${it.group}:${pos}" class="w-12 h-20 rounded object-cover bg-slate-100 ${tgt.image ? '' : 'invisible'}" src="${tgt.image || ''}" alt="">
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold text-slate-600 truncate">${pos < 0 ? '🏠 Cover + intro' : (pos + 1) + '. ' + K.esc(tgt.name)}</div>
                        <div class="flex gap-1 mt-1">
                            <input type="text" class="q flex-1 min-w-0 rounded border border-slate-300 px-1.5 py-0.5 text-[11px]" value="${K.esc(queryOf(it, pos))}" placeholder="tasveer ka varnan (English)">
                            <button type="button" class="ai px-1.5 rounded border border-amber-300 text-amber-700 hover:bg-amber-50" title="Nayi AI tasveer">✨</button>
                            <label class="px-1.5 rounded border border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer" title="Apni tasveer">⬆<input type="file" accept="image/*" class="up hidden"></label>
                        </div>
                    </div>
                </div>
                <div class="msg text-[11px] text-slate-500"></div>`;
            const q = r.querySelector('.q'), msg = r.querySelector('.msg');
            q.addEventListener('input', () => { tgt.image_query = q.value; });
            r.querySelector('.ai').addEventListener('click', async ev => {
                const btn = ev.currentTarget;
                if (btn.disabled) return;
                btn.disabled = true; msg.textContent = '✨ AI tasveer ban rahi hai…';
                try { const d = await post(IMG_AI_URL, { subject: q.value.trim() || queryOf(it, pos) }); await setImage(it, pos, d.url); msg.textContent = `✅ Lag gayi (${d.provider || 'ai'})`; }
                catch (e) { msg.textContent = '⚠️ ' + e.message; }
                btn.disabled = false;
            });
            r.querySelector('.up').addEventListener('change', async ev => {
                const file = ev.target.files[0];
                if (!file) return;
                msg.textContent = '⏳ Upload ho raha hai…';
                try { const fd = new FormData(); fd.append('image', file); const d = await post(IMG_UPLOAD_URL, fd); await setImage(it, pos, d.url); msg.textContent = '✅ Lag gayi'; }
                catch (e) { msg.textContent = '⚠️ ' + e.message; }
                ev.target.value = '';
            });
            sec.appendChild(r);
        });
        fields.appendChild(sec);
    }

    // ---------- Voice → video → save ----------
    async function makeVideo(it) {
        if (it._making) return;
        it._making = true;
        it._player?.stop();
        try {
            if (!it.voice) {
                it._status('🎙 AI awaaz ban rahi hai… (20–60 sec)');
                const d = await window.ReelEncoder.turn('voice', () => post(VOICE_URL, { language: it.lang, segments: E.segments(it), persona: it.persona || null }));
                it.voice = { audio: d.audio, url: d.url, seconds: d.seconds, starts: d.starts };
            }
            await K.ensureFonts();
            await imagesReady(it);
            const blob = await E.encode(it, it.voice, pct => it._status(`🎬 Video ban rahi hai… ${pct}%`));

            it._status('💾 Awaaz jod kar save ho raha hai…');
            const fd = new FormData();
            fd.append('video', blob, `vastu.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', E.coverDataUrl(it));
            fd.append('audio', it.voice.audio);
            fd.append('lead', E.COVER_LEAD);
            fd.append('duration', (E.COVER_LEAD + (it.voice.seconds || 0) + 0.9).toFixed(2));
            fd.append('starts', JSON.stringify(it.voice.starts || []));
            fd.append('sfx', el('sfx').checked ? '1' : '0');
            fd.append('language', it.lang);
            fd.append('topic', it.topic);
            fd.append('title', K.str(it.title) || 'Vastu');
            fd.append('text', E.segments(it).join('\n\n'));
            fd.append('caption', [K.str(it.caption).trim(), K.str(it.question).trim()].filter(Boolean).join('\n\n'));
            fd.append('hashtags', K.str(it.hashtags));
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

    el('makeAllBtn').addEventListener('click', async () => {
        if (busy) return;
        busy = true;
        el('makeAllBtn').disabled = true;
        const todo = items.filter(it => !it.videoUrl);
        let ok = 0;
        await window.ReelEncoder.pool(todo, async (it, n) => {
            progress(`Video ${n + 1}/${todo.length}: ${it.title} (${LANG_TAG[it.lang]})…`, 100 * n / todo.length);
            try { await makeVideo(it); ok++; } catch (e) { /* card par error dikh raha hai */ }
        });
        progress(`✅ ${ok}/${todo.length} video ban gayi`, 100);
        setTimeout(() => progress(null), 4000);
        busy = false;
        el('makeAllBtn').disabled = !items.some(it => !it.videoUrl);
    });
})();
</script>
@endpush
@endsection
