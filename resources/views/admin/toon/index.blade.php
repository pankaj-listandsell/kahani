@extends('layouts.admin')
@section('title', '🎬 Animated Katha')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-indigo-900 via-purple-800 to-amber-700 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🎬 Animated Reel · हिंदी + ગુજરાતી</span>
                <h1 class="text-2xl font-bold">Animated Katha</h1>
                <p class="text-indigo-100 text-sm mt-1">Koi bhi topic likho — AI script likhega, aur poori animation (mandir/prakriti, pujari, dhara, icons, kamal) AI awaaz ke saath video banegi.</p>
            </div>
            <button id="makeAllBtn" disabled class="bg-white text-purple-800 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-purple-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2">
                <span>⚡</span> Sab ki video banao
            </button>
        </div>
    </div>

    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">✍️ Topic <span class="normal-case font-normal text-slate-400">(optional — khaali chhodo to AI khud bhagwan ki rochak katha chunega)</span></label>
            <textarea id="topic" rows="2" maxlength="300"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none"
                      placeholder="Khaali chhodo = 🤖 AI khud chunega · ya likho, jaise: हनुमान जी को सिंदूर क्यों चढ़ाते हैं"></textarea>
            <div class="flex flex-wrap gap-2 mt-2 text-xs" id="examples">
                @foreach ([
                    'हनुमान जी को सिंदूर क्यों चढ़ाते हैं',
                    'गणेश जी का सिर हाथी का क्यों है',
                    'शिव जी ने विष क्यों पिया — नीलकंठ की कथा',
                    'मंदिर में घंटी क्यों बजाते हैं — असली कारण',
                    'मकर संक्रांति पर क्या दान करें',
                    'खरमास में शुभ काम क्यों नहीं करते',
                    'तुलसी जी को विष्णु प्रिया क्यों कहते हैं',
                    'कृष्ण ने बांसुरी क्यों बजाई — राधा की कथा',
                ] as $ex)
                    <button type="button" class="ex px-2.5 py-1 rounded-full border border-purple-200 text-purple-700 hover:bg-purple-50">{{ $ex }}</button>
                @endforeach
            </div>
        </div>
        <div class="grid sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🎭 Kis tarah ki video</label>
                <select id="mode" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none font-medium">
                    <option value="storybook_2d" selected>🎭 2D Cutout Animation (Storybook)</option>
                    <option value="storybook">📖 AI Illustrated Storybook</option>
                    <option value="ai_scene">🎬 AI Cinematic Video (Har scene AI art)</option>
                    <option value="story">📜 Katha (kirdaar + AI backdrop)</option>
                    <option value="katha">🔢 Point wise (gyaan / niyam)</option>
                    <option value="kahani">📖 Bhakti Kahani (cartoon baal bhakt)</option>
                </select>
            </div>
            <div id="designWrap" class="hidden">
                {{-- Sirf Point wise ke liye · ginti AI topic ke hisaab se khud tay karta hai (3-8) --}}
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🎨 Design</label>
                <select id="design" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none font-medium">
                    <option value="">🤖 Auto (topic ke hisaab se)</option>
                    <option value="mandala">✨ Divya Mandala</option>
                    <option value="poster">🟧 Bold Poster</option>
                    <option value="countdown">🔢 Countdown</option>
                    <option value="dos">✅❌ Karein / Na karein</option>
                    <option value="granth">📜 Granth</option>
                    <option value="mandir">🛕 Mandir</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🌐 Language</label>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none font-medium">
                    <option value="hindi,gujarati">Dono — हिंदी + ગુજરાતી</option>
                    <option value="hindi" selected>हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                </select>
            </div>
            <div class="flex items-end">
                <button id="genBtn" class="w-full bg-gradient-to-r from-purple-700 to-amber-600 hover:from-purple-800 hover:to-amber-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">
                    <span id="genText">Script banao</span>
                </button>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-4 pt-2 border-t border-slate-100 text-xs">
            <label class="flex items-center gap-2 font-semibold text-slate-700">
                <span>🎵 Background Music:</span>
                <select id="bgm" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium focus:ring-2 focus:ring-purple-500 focus:outline-none">
                    <option value="inspiration" selected>✨ Soft Devotional (Inspiration)</option>
                    <option value="lofi">🌙 Calm Lo-Fi</option>
                    <option value="suspense">⚡ Dramatic Mystery</option>
                    <option value="none">🔇 No Music (Sirf Awaaz)</option>
                </select>
            </label>
            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer select-none">
                <input type="checkbox" id="sfx" checked class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                <span>✨ Scene Transition Whoosh SFX</span>
            </label>
            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer select-none" title="🎭 2D Cutout aur 📖 Storybook video ke ant me seekh ke neeche Comment + Share ke button">
                <input type="checkbox" id="cta" checked class="rounded border-slate-300 text-purple-600 focus:ring-purple-500">
                <span>💬 Ant me Comment / Share button</span>
            </label>
        </div>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            1) <b>Script banao</b> → preview (▶ dabao, bina awaaz ke dekh lo; ✏️ se text badlo). 2) <b>🎬 Video banao</b> → AI awaaz + animation se final reel, apne aap save aur auto-post me shamil.
            Video yahi browser tab banata hai (1–2 min/video, Chrome ya Edge) — tab khula rakho.
            Script me labh "मान्यता है" ki bhasha me aate hain, pakke vaade nahi — post se pehle ek baar padh lijiye.
        </p>

        <div id="progressBox" class="hidden pt-1">
            <div class="text-xs font-semibold text-slate-600 mb-1"><span id="progressText"></span></div>
            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div id="progressBar" class="bg-gradient-to-r from-purple-700 to-amber-600 h-2 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <div id="emptyState" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">🎬</span>
        <p class="font-bold text-slate-600">Abhi koi script nahi bani</p>
        <p class="text-xs mt-1">Topic likho aur "Script banao" dabao.</p>
    </div>

    <div id="previewGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>

    {{-- Saved --}}
    <div class="mt-10 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="font-bold text-slate-800 flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
            <span>💾</span> Saved Collections ({{ $collections->count() }})
        </h3>
        @forelse ($collections as $c)
            <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 mb-2.5 hover:border-purple-400 transition gap-3">
                <a href="{{ route('admin.toon.show', $c) }}" class="flex-1 flex items-center justify-between gap-3 group">
                    <span class="font-bold text-slate-800 group-hover:text-purple-700 transition">🎬 {{ $c->title }}</span>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-purple-100 text-purple-800 rounded-full">{{ ucfirst($c->status) }}</span>
                </a>
                <form method="POST" action="{{ route('admin.toon.destroy', $c) }}" onsubmit="return confirm('Poori collection (saari videos) delete karein?')">
                    @csrf @method('DELETE')
                    <button class="text-xs font-semibold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1.5 rounded-lg transition">🗑 Delete</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-500 text-center py-4">Abhi koi video save nahi hai — upar se banayein! 🎬</p>
        @endforelse
    </div>
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_deities')
@include('admin.toon._kahani')
@include('admin.toon._story')
@include('admin.toon._ai_scene')
@include('admin.toon._storybook')
@include('admin.toon._cutout_storybook')
@include('admin.toon._designer')
@include('admin.partials._reel_encoder')
@include('admin.toon._engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.toon.generate'));
    const VOICE_URL = @json(route('admin.toon.voice'));
    const SAVE_URL = @json(route('admin.toon.save'));
    const IMG_SEARCH_URL = @json(route('admin.toon.image.search'));
    const IMG_PICK_URL = @json(route('admin.toon.image.pick'));
    const IMG_UPLOAD_URL = @json(route('admin.toon.image.upload'));
    const IMG_AI_URL = @json(route('admin.toon.image.ai'));
    const ICONS = @json(\App\Services\ViralStudioAiService::TOON_ICONS);
    const COLORS = @json(\App\Services\ViralStudioAiService::TOON_COLORS);
    const HEROES = @json(\App\Services\ViralStudioAiService::TOON_HEROES);
    const THEMES = @json(\App\Services\ViralStudioAiService::TOON_THEMES);
    const STYLES = @json(\App\Services\ViralStudioAiService::TOON_STYLES);
    const EFFECTS = @json(\App\Services\ViralStudioAiService::TOON_EFFECTS);
    const ENTRIES = @json(\App\Services\ViralStudioAiService::TOON_ENTRIES);
    const STYLE_LABEL = { mandir: '🛕 Mandir', granth: '📜 Granth', countdown: '🔢 Countdown', dos: '✅❌ Karein / Na karein', kahani: '📖 Bhakti Kahani', mandala: '✨ Divya Mandala', poster: '🟧 Bold Poster', story: '📜 Katha', ai_scene: '🎬 AI Cinematic', storybook: '📖 Storybook', storybook_2d: '🎭 2D Cutout Storybook' };
    const STORY_SCENES = @json(\App\Services\ViralStudioAiService::STORY_SCENES);
    const STORY_ACTIONS = @json(\App\Services\ViralStudioAiService::STORY_ACTIONS);
    const AI_SCENE_CAMERAS = @json(\App\Services\ViralStudioAiService::AI_SCENE_CAMERAS);
    const STORYBOOK_AMBIENTS = @json(\App\Services\ViralStudioAiService::STORYBOOK_AMBIENTS);
    const CUTOUT_STAGES = @json(\App\Services\ViralStudioAiService::CUTOUT_STAGES);
    const CUTOUT_CAST = @json(\App\Services\ViralStudioAiService::CUTOUT_CAST);
    const CUTOUT_FOCUSES = @json(\App\Services\ViralStudioAiService::CUTOUT_FOCUSES);
    const CUTOUT_POSES = @json(\App\Services\ViralStudioAiService::CUTOUT_POSES);
    const CUTOUT_PROPS = @json(\App\Services\ViralStudioAiService::CUTOUT_PROPS);
    const CUTOUT_OBJECTS = @json(\App\Services\ViralStudioAiService::CUTOUT_OBJECTS);
    const PERSONAS = @json(collect(\App\Services\GeminiTtsService::PERSONAS)->map(fn ($p) => $p[2]), JSON_UNESCAPED_UNICODE);   // key → label
    const STORY_CAST = Object.keys(@json(\App\Services\ViralStudioAiService::storyCast(), JSON_UNESCAPED_UNICODE));
    const KAHANI_SCENES = @json(\App\Services\ViralStudioAiService::KAHANI_SCENES);

    const K = window.CanvasKit;
    const E = window.ToonEngine;
    const el = id => document.getElementById(id);
    const LANG_TAG = { hindi: 'HI', gujarati: 'GU' };
    let items = [];
    let busy = false;

    document.querySelectorAll('#examples .ex').forEach(b => b.addEventListener('click', () => { el('topic').value = b.textContent.trim(); }));
    // 🎨 Design sirf Point wise me
    el('mode').addEventListener('change', () => el('designWrap').classList.toggle('hidden', el('mode').value !== 'katha'));
    // 💬 Comment / Share button: jo video abhi bani nahi un sab par turant lagu (🎭 2D Cutout + 📖 Storybook ka outro)
    el('cta').addEventListener('change', () => items.forEach(it => { if (!it.videoUrl) it.cta = el('cta').checked; }));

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

    // ---------- Script ----------
    el('genBtn').addEventListener('click', async () => {
        if (busy) return;
        const topic = el('topic').value.trim();
        const mode = el('mode').value;
        // 🎭 2D Cutout Storybook, 📖 Storybook, 🎬 AI Cinematic aur 📜 Katha me topic optional
        if (!['story', 'ai_scene', 'storybook', 'storybook_2d'].includes(mode) && topic.length < 3) { alert('Is mode me topic likho (ya 🎭 2D Cutout Storybook / 📖 Storybook / 📜 Katha chuno).'); return; }
        const languages = el('language').value.split(',');
        busy = true;
        el('genBtn').disabled = true;
        el('genText').textContent = 'Likh raha hai…';
        try {
            let genItems = [];
            if (languages.length > 1) {
                progress(`1/2: AI ${languages[0]} script likh raha hai…`, 22);
                const d1 = await post(GEN_URL, { topic, count: 0, languages: [languages[0]], mode });
                genItems.push(...d1.items);
                progress(`2/2: ${languages[1]} anuvaad taiyar kar raha hai…`, 60);
                const d2 = await post(GEN_URL, { topic, count: 0, languages: [languages[1]], mode, source: d1.items[0] });
                genItems.push(...d2.items);
            } else {
                progress(`AI script likh raha hai… (${languages[0]})`, 35);
                const d = await post(GEN_URL, { topic, count: 0, languages, mode });
                genItems = d.items;
            }
            const group = 'g' + Date.now();
            const design = mode === 'katha' ? el('design').value : '';   // khaali = AI ka chuna style
            const fresh = genItems.map(it => ({ ...it, ...(design ? { style: design } : {}), cta: el('cta').checked, group, voice: null, videoUrl: null, status: '' }));
            items = [...items, ...fresh];
            await Promise.all([K.ensureFonts(), window.ReelDeities ? window.ReelDeities.load(undefined, true) : null]);   // + baithe / haath-aage roop (2D cutout)
            renderAll();
            autoImages(fresh.filter(x => x.style !== 'kahani' && x.style !== 'storybook_2d')); // kahani & 2D cutout vector instant render hote hain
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

    function caption(it) {
        return [K.str(it.caption).trim(), K.str(it.question).trim()].filter(Boolean).join('\n\n');
    }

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
            <div class="p-3 bg-purple-50 border-b border-purple-100 flex items-center justify-between gap-2 text-xs font-bold text-purple-900">
                <span class="truncate">${STYLE_LABEL[it.style] || '🎬'} · ${K.esc(it.title)} · ${LANG_TAG[it.lang] || ''}</span>
                <button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
            </div>
            <div class="p-3 media-slot relative"></div>
            <div class="px-3 pb-2 flex gap-2">
                <button type="button" class="play flex-1 text-xs font-bold rounded-lg border border-purple-300 text-purple-700 hover:bg-purple-50 py-2">▶ Preview</button>
                <button type="button" class="make flex-1 text-xs font-bold rounded-lg bg-purple-700 hover:bg-purple-800 text-white py-2">🎬 Video banao</button>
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
            slot.appendChild(cv); window.ReelSafe?.attachOverlay(cv, {   // 📱 Reels UI + 🖼 6 frame ki jhalak (cover + video, jaise MP4 me)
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
            it._player = E.play(it._canvas, it, timing, it.voice ? it.voice.url : null, () => {
                it._player = null;
                playBtn.textContent = '▶ Preview';
            });
        });
        box.querySelector('.make').addEventListener('click', () => makeVideo(it).catch(() => {}));
        box.querySelector('.remove').addEventListener('click', () => {
            it._player?.stop();
            items.splice(idx, 1);
            el('makeAllBtn').disabled = !items.some(x => !x.videoUrl);
            renderAll();
        });

        // Edit — text badla to purani awaaz bekaar (dobara banegi)
        const fields = box.querySelector('.fields');
        // 🎭 2D cutout: jis drishya ko edit kiya (it._peek = segment) wahi turant canvas par — badlaav dekhne ko poora preview na chalana pade
        const changed = () => {
            it.voice = null;
            if (!it._canvas || it._player) return;
            if (it.style === 'storybook_2d' && it._peek != null) {
                const tm = E.estimateTiming(E.segments(it)), i = Math.min(it._peek, tm.starts.length - 1);
                const dur = (tm.starts[i + 1] ?? tm.seconds) - tm.starts[i];
                const ctx = it._canvas.getContext('2d');
                E.prep(ctx, it._canvas);
                E.frame(ctx, it, tm, tm.starts[i] + dur * 0.62);
            } else {
                E.drawCoverAt(it._canvas, it);
            }
        };
        if (!it.videoUrl && it.style !== 'storybook_2d') imageSection(fields, it);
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
        const addSelect = (label, options, get, set) => {
            const wrap = document.createElement('label');
            wrap.className = 'block';
            wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                <select class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs">${options.map(o => `<option value="${o}">${o}</option>`).join('')}</select>`;
            const sel = wrap.querySelector('select');
            sel.value = get();
            sel.addEventListener('change', () => { set(sel.value); changed(); });
            fields.appendChild(wrap);
        };
        const row = document.createElement('div');
        row.className = 'grid grid-cols-2 gap-2';
        fields.appendChild(row);
        const into = fn => { const before = fields.lastChild; fn(); const added = fields.lastChild; if (added !== before) row.appendChild(added); };
        if (it.style === 'storybook_2d') { cutoutStorybookFields(it, fields, into, addField, addSelect); return box; }
        if (it.style === 'ai_scene' || it.style === 'storybook') { aiSceneFields(it, fields, into, addField, addSelect); return box; }
        if (it.style === 'story') { storyFields(it, fields, into, addField, addSelect); return box; }
        into(() => addSelect('🎬 Style', it.style === 'kahani' ? [...STYLES, 'kahani'] : STYLES, () => it.style || 'mandir', v => { it.style = v; }));
        if (it.style === 'kahani') into(() => addSelect('👦 Baal bhakt', ['boy', 'girl'], () => it.child || 'boy', v => { it.child = v; }));
        into(() => addSelect('🎨 Rang', THEMES, () => it.theme, v => { it.theme = v; }));
        into(() => addSelect('🎙 Aawaz', Object.keys(PERSONAS), () => it.persona || 'kathavachak', v => { it.persona = v; }));
        into(() => addSelect('🛕 Jagah', ['temple', 'nature'], () => it.setting, v => { it.setting = v; }));
        into(() => addSelect('⭐ Beech ki vastu', HEROES, () => it.hero, v => { it.hero = v; }));
        into(() => addSelect('🙏 Pujari', ['none', 'offer', 'pray'], () => it.action, v => { it.action = v; }));
        addField('🏷 Upar ka label', () => it.tag, v => { it.tag = v; }, 1);
        addField('📜 Title', () => it.title, v => { it.title = v; }, 1);
        addField('Subtitle', () => it.subtitle, v => { it.subtitle = v; }, 1);
        addField('✨ Hook (cover)', () => it.hook, v => { it.hook = v; }, 1);
        addField('🎙 Intro (awaaz)', () => it.intro, v => { it.intro = v; }, 3);
        addField('📖 Overview heading', () => it.source, v => { it.source = v; }, 1);
        addField('🎙 Overview (awaaz)', () => it.overview, v => { it.overview = v; }, 3);
        it.items.forEach((x, j) => {
            const head = document.createElement('div');
            head.className = 'pt-2 mt-2 border-t border-slate-100 font-bold text-purple-700';
            head.textContent = `${j + 1}. ${x.name}`;
            fields.appendChild(head);
            addField('Screen par naam', () => x.name, v => { x.name = v; }, 1);
            addField('Nateeja (screen)', () => x.result, v => { x.result = v; }, 1);
            addField('🎙 Awaaz', () => x.line, v => { x.line = v; }, 3);
            if (it.style === 'kahani') addSelect('🎭 Drishya', KAHANI_SCENES, () => x.scene || 'walk', v => { x.scene = v; });
            const r2 = document.createElement('div');
            r2.className = 'grid grid-cols-2 gap-2';
            fields.appendChild(r2);
            addSelect('Icon', ICONS, () => x.icon, v => { x.icon = v; });
            r2.appendChild(fields.lastChild);
            addSelect('Dhara ka rang', COLORS, () => x.color, v => { x.color = v; });
            r2.appendChild(fields.lastChild);
            const r3 = document.createElement('div');
            r3.className = 'grid grid-cols-3 gap-2';
            fields.appendChild(r3);
            addSelect('✨ Effect', EFFECTS, () => x.effect || 'none', v => { x.effect = v; });
            r3.appendChild(fields.lastChild);
            addSelect('Aane ka tareeka', ENTRIES, () => x.entry || 'pop', v => { x.entry = v; });
            r3.appendChild(fields.lastChild);
            addSelect('Karein / Na karein', ['do', 'dont'], () => x.kind || 'do', v => { x.kind = v; });
            r3.appendChild(fields.lastChild);
            addField('Sunehre shabd (comma se)', () => (x.highlight || []).join(', '), v => { x.highlight = v.split(',').map(s => s.trim()).filter(Boolean); }, 1);
        });
        addField('🙏 Outro (awaaz)', () => it.outro, v => { it.outro = v; }, 3);
        addField('Screen sawaal', () => it.question, v => { it.question = v; }, 1);
        addField('Caption', () => it.caption, v => { it.caption = v; }, 2);
        addField('Hashtags', () => it.hashtags, v => { it.hashtags = v; }, 2);
        return box;
    }

    /** 🎬 AI Cinematic Video ke edit fields. */
    function aiSceneFields(it, fields, into, addField, addSelect) {
        into(() => addSelect('🎨 Rang mood', THEMES, () => it.theme, v => { it.theme = v; }));
        into(() => addSelect('🎙 Aawaz', Object.keys(PERSONAS), () => it.persona || 'kathavachak', v => { it.persona = v; }));
        addField('❓ Bada sawaal (shuru me)', () => it.question_hook, v => { it.question_hook = v; }, 1);
        addField('🏷 Upar ka label', () => it.tag, v => { it.tag = v; }, 1);
        addField('📜 Title', () => it.title, v => { it.title = v; }, 1);
        addField('Subtitle', () => it.subtitle, v => { it.subtitle = v; }, 1);
        addField('✨ Hook (cover)', () => it.hook, v => { it.hook = v; }, 1);
        addField('🎙 Intro (awaaz)', () => it.intro, v => { it.intro = v; }, 3);
        addField('🔍 Doosre drishya ka heading', () => it.source, v => { it.source = v; }, 1);
        addField('🎙 Overview (awaaz)', () => it.overview, v => { it.overview = v; }, 3);
        it.items.forEach((x, j) => {
            const head = document.createElement('div');
            head.className = 'pt-2 mt-2 border-t border-slate-100 font-bold text-purple-700';
            head.textContent = `${x.type === 'upay' ? '✨ Upay' : '🎬 AI Scene ' + (j + 1)} · ${x.name}`;
            fields.appendChild(head);
            const r = document.createElement('div');
            r.className = 'grid grid-cols-2 gap-2';
            fields.appendChild(r);
            addSelect('🎥 Camera motion', AI_SCENE_CAMERAS, () => x.camera || 'zoom_in', v => { x.camera = v; }); r.appendChild(fields.lastChild);
            if (it.style === 'storybook') {
                addSelect('🌿 Ambient FX', STORYBOOK_AMBIENTS, () => x.ambient || 'leaves', v => { x.ambient = v; }); r.appendChild(fields.lastChild);
            } else {
                addSelect('✨ Effect', EFFECTS, () => x.effect || 'sparkles', v => { x.effect = v; }); r.appendChild(fields.lastChild);
            }
            addField('Screen caption', badgeName(x), setBadgeName(x), 1);
            addField('🎙 Awaaz', () => x.line, v => { x.line = v; }, 3);
            if (x.type === 'upay') addField('✅ Upay ke kadam (har line ek)', () => (x.points || []).join('\n'), v => { x.points = v.split('\n').map(s => s.trim()).filter(Boolean).slice(0, 3); }, 3);
            addField('Sunehre shabd (comma se)', () => (x.highlight || []).join(', '), v => { x.highlight = v.split(',').map(s => s.trim()).filter(Boolean); }, 1);
        });
        addField('🙏 Seekh (screen)', () => it.moral, v => { it.moral = v; }, 1);
        addField('🎙 Outro (awaaz)', () => it.outro, v => { it.outro = v; }, 3);
        addField('Screen sawaal', () => it.question, v => { it.question = v; }, 1);
        addField('Caption', () => it.caption, v => { it.caption = v; }, 2);
        addField('Hashtags', () => it.hashtags, v => { it.hashtags = v; }, 2);
    }

    // Drishya ka naam: AI ne na diya ho to server line ke pehle shabd rakh kar hide_badge lagata hai (screen par nahi dikhta).
    // Yahan wo khaali dikhe; kuch likhte hi patti chalu, mita do to band.
    const badgeName = x => () => (x.hide_badge ? '' : x.name);
    const setBadgeName = x => v => { if (v.trim()) { x.name = v; x.hide_badge = false; } else { x.hide_badge = true; } };

    /** 🎭 2D Cutout Animation Storybook edit fields (stage, cast, poses, camera focus, props, leaf badges). */
    function cutoutStorybookFields(it, fields, into, addField0, addSelect0) {
        // peek: kaun sa segment canvas par dikhe (null = cover · 0 intro · 1 overview · j + 2 drishya · last = outro)
        let peek = null;
        // pk = field bante waqt ka peek (closure me `peek` khud baad me badal jaata hai)
        const addField = (label, get, set, rows) => { const pk = peek; addField0(label, get, v => { it._peek = pk; set(v); }, rows); };
        const addSelect = (label, options, get, set) => { const pk = peek; addSelect0(label, options, get, v => { it._peek = pk; set(v); }); };
        into(() => addSelect('🎨 Rang mood', THEMES, () => it.theme, v => { it.theme = v; }));
        into(() => addSelect('🏞 Main Stage', CUTOUT_STAGES, () => it.stage || 'peepal_night', v => { it.stage = v; }));
        into(() => addSelect('🎙 Aawaz', Object.keys(PERSONAS), () => it.persona || 'dadi', v => { it.persona = v; }));
        addField('❓ Bada sawaal (shuru me)', () => it.question_hook, v => { it.question_hook = v; }, 1);
        addField('🏷 Upar ka tag', () => it.tag, v => { it.tag = v; }, 1);
        addField('📜 Title', () => it.title, v => { it.title = v; }, 1);
        addField('✨ Hook (cover)', () => it.hook, v => { it.hook = v; }, 1);
        peek = 0;
        addField('🎙 Intro (awaaz)', () => it.intro, v => { it.intro = v; }, 3);
        peek = 1;
        addField('🔍 Source / heading', () => it.source, v => { it.source = v; }, 1);
        addField('🎙 Overview (awaaz)', () => it.overview, v => { it.overview = v; }, 3);
        it.items.forEach((x, j) => {
            peek = j + 2;
            const head = document.createElement('div');
            head.className = 'pt-2 mt-2 border-t border-slate-100 font-bold text-purple-700';
            head.textContent = `${x.type === 'upay' ? '✨ Upay' : '🎭 Scene ' + (j + 1)} · ${x.hide_badge ? (x.cast || []).join(', ') : (x.name || (x.cast || []).join(', '))}`;
            fields.appendChild(head);
            const r = document.createElement('div'); r.className = 'grid grid-cols-3 gap-2'; fields.appendChild(r);
            addSelect('🏞 Stage', CUTOUT_STAGES, () => x.stage || it.stage || 'peepal_night', v => { x.stage = v; }); r.appendChild(fields.lastChild);
            addSelect('🎥 Camera', CUTOUT_FOCUSES, () => x.focus || 'wide', v => { x.focus = v; }); r.appendChild(fields.lastChild);
            addSelect('🌿 Ambient', STORYBOOK_AMBIENTS, () => x.ambient || 'leaves', v => { x.ambient = v; }); r.appendChild(fields.lastChild);
            const r2 = document.createElement('div'); r2.className = 'grid grid-cols-3 gap-2'; fields.appendChild(r2);
            addSelect('🏮 Haath me', CUTOUT_PROPS, () => x.prop || 'none', v => { x.prop = v; }); r2.appendChild(fields.lastChild);
            addSelect('🗿 Stage Object', CUTOUT_OBJECTS, () => x.object || 'none', v => { x.object = v; }); r2.appendChild(fields.lastChild);
            // Engine har kirdaar ka apna action padhta hai (x.actions) — "sab ka action" sab par ek saath lagata hai
            const actText = () => (x.cast || []).map(k => `${k}: ${(x.actions || {})[k] || x.pose || 'talk'}`).join(', ');
            let actBox = null;
            addSelect('💃 Sab ka action', CUTOUT_POSES, () => x.pose || 'talk', v => {
                x.pose = v;
                x.actions = Object.fromEntries((x.cast || []).map(k => [k, v]));
                if (actBox) actBox.value = actText();
            }); r2.appendChild(fields.lastChild);
            addField(`👥 Cast (comma se, max 3: ${CUTOUT_CAST.join(', ')})`, () => (x.cast || []).join(', '), v => {
                const picked = [...new Set(v.split(',').map(s => s.trim().toLowerCase()).filter(k => CUTOUT_CAST.includes(k)))].slice(0, 3);
                x.cast = picked.length ? picked : ['rishi'];
                if (actBox) actBox.value = actText();
            }, 1);
            addField(`🎬 Har kirdaar ka action (key: action — ${CUTOUT_POSES.join(', ')})`, actText, v => {
                const next = {};
                v.split(',').forEach(pair => {
                    const m = pair.match(/^\s*([a-z_]+)\s*:\s*([a-z_]+)\s*$/i);
                    if (m && (x.cast || []).includes(m[1].toLowerCase()) && CUTOUT_POSES.includes(m[2].toLowerCase())) next[m[1].toLowerCase()] = m[2].toLowerCase();
                });
                x.actions = next;      // jo kirdaar chhoot gaya uska action = "sab ka action"
            }, 1);
            actBox = fields.lastChild.querySelector('textarea');
            addField('🗣 Speaker & Bubble (key: dialogue)', () => x.speaker && x.speaker !== 'narrator' ? `${x.speaker}: ${x.say || ''}` : '', v => {
                const m = v.match(/^([a-z_]+)\s*:\s*(.*)$/i);
                if (m && (x.cast || []).includes(m[1].trim())) { x.speaker = m[1].trim(); x.say = m[2].trim(); }
                else { x.speaker = 'narrator'; x.say = ''; }
            }, 1);
            addField('🏷 Neeche ka naam (khaali = nahi dikhega)', badgeName(x), setBadgeName(x), 1);
            addField('🍃 Leaf pop badges (comma se, max 3)', () => (x.badges || []).join(', '), v => {
                x.badges = v.split(',').map(s => s.trim()).filter(Boolean).slice(0, 3);
            }, 1);
            addField('🎙 Awaaz', () => x.line, v => { x.line = v; }, 3);
            if (x.type === 'upay') addField('✅ Upay ke kadam (har line ek)', () => (x.points || []).join('\n'), v => { x.points = v.split('\n').map(s => s.trim()).filter(Boolean).slice(0, 3); }, 3);
            addField('Sunehre shabd (comma se)', () => (x.highlight || []).join(', '), v => { x.highlight = v.split(',').map(s => s.trim()).filter(Boolean); }, 1);
        });
        peek = it.items.length + 2;
        addField('🙏 Seekh (screen)', () => it.moral, v => { it.moral = v; }, 1);
        addField('🎙 Outro (awaaz)', () => it.outro, v => { it.outro = v; }, 3);
        addField('Screen sawaal', () => it.question, v => { it.question = v; }, 1);
        peek = null;
        addField('Caption', () => it.caption, v => { it.caption = v; }, 2);
        addField('Hashtags', () => it.hashtags, v => { it.hashtags = v; }, 2);
    }

    /** 📜 Katha ke edit fields — sawaal, bhagwan, drishya (jagah / kirdaar / bolne wala / bubble), upay, seekh. */
    function storyFields(it, fields, into, addField, addSelect) {
        const csv = a => (a || []).join(', ');
        const keys = s => s.split(',').map(x => x.trim()).filter(k => STORY_CAST.includes(k)).slice(0, 3);
        into(() => addSelect('🎨 Rang', THEMES, () => it.theme, v => { it.theme = v; }));
        into(() => addSelect('🎙 Aawaz', Object.keys(PERSONAS), () => it.persona || 'kathavachak', v => { it.persona = v; }));
        into(() => addSelect('🙏 Mukhya bhagwan', ['none', ...STORY_CAST.filter(k => window.ReelDeities && ReelDeities.info(k) && ReelDeities.info(k).type === 'deity')], () => it.deity || 'none', v => { it.deity = v; }));
        addField('❓ Bada sawaal (shuru me)', () => it.question_hook, v => { it.question_hook = v; }, 1);
        addField('🏷 Upar ka label', () => it.tag, v => { it.tag = v; }, 1);
        addField('📜 Title', () => it.title, v => { it.title = v; }, 1);
        addField('✨ Hook (cover)', () => it.hook, v => { it.hook = v; }, 1);
        addField('🎙 Intro (awaaz)', () => it.intro, v => { it.intro = v; }, 3);
        addField('🔍 Doosre drishya ka heading', () => it.source, v => { it.source = v; }, 1);
        addField('🎙 Overview (awaaz)', () => it.overview, v => { it.overview = v; }, 3);
        addField('👥 Kirdaaron ke naam (key=naam, comma se)', () => Object.entries(it.characters || {}).map(([k, v]) => `${k}=${v}`).join(', '), v => {
            it.characters = Object.fromEntries(v.split(',').map(p => p.split('=').map(s => s.trim())).filter(([k, n]) => STORY_CAST.includes(k) && n));
        }, 1);
        it.items.forEach((x, j) => {
            const head = document.createElement('div');
            head.className = 'pt-2 mt-2 border-t border-slate-100 font-bold text-purple-700';
            head.textContent = `${x.type === 'upay' ? '✨ Upay' : '🎬 Drishya ' + (j + 1)} · ${x.name}`;
            fields.appendChild(head);
            const r = document.createElement('div');
            r.className = 'grid grid-cols-3 gap-2';
            fields.appendChild(r);
            addSelect('🏞 Jagah', STORY_SCENES, () => x.scene || 'temple', v => { x.scene = v; }); r.appendChild(fields.lastChild);
            addSelect('🎭 Kya ho raha', STORY_ACTIONS, () => x.action || 'talk', v => { x.action = v; }); r.appendChild(fields.lastChild);
            addSelect('✨ Effect', EFFECTS, () => x.effect || 'none', v => { x.effect = v; }); r.appendChild(fields.lastChild);
            addField(`👥 Kirdaar (1-3, comma se: ${STORY_CAST.join(', ')})`, () => csv(x.cast), v => { x.cast = keys(v); }, 1);
            addField('🗣 Kaun bolega (key ya narrator)', () => x.speaker || 'narrator', v => { x.speaker = (x.cast || []).includes(v.trim()) ? v.trim() : 'narrator'; }, 1);
            addField('💬 Bubble me (chhota)', () => x.say, v => { x.say = v; }, 1);
            addField('Screen caption', () => x.name, v => { x.name = v; }, 1);
            addField('🎙 Awaaz', () => x.line, v => { x.line = v; }, 3);
            if (x.type === 'upay') addField('✅ Upay ke kadam (har line ek)', () => (x.points || []).join('\n'), v => { x.points = v.split('\n').map(s => s.trim()).filter(Boolean).slice(0, 3); }, 3);
            addField('Sunehre shabd (comma se)', () => (x.highlight || []).join(', '), v => { x.highlight = v.split(',').map(s => s.trim()).filter(Boolean); }, 1);
        });
        addField('🙏 Seekh (screen)', () => it.moral, v => { it.moral = v; }, 1);
        addField('🎙 Outro (awaaz)', () => it.outro, v => { it.outro = v; }, 3);
        addField('Screen sawaal', () => it.question, v => { it.question = v; }, 1);
        addField('Caption', () => it.caption, v => { it.caption = v; }, 2);
        addField('Hashtags', () => it.hashtags, v => { it.hashtags = v; }, 2);
    }

    // ---------- 🖼 Tasveerein (Pixabay / upload) ----------
    // pos: -1 = poori story ki tasveer (intro + cover), 0..n = us point ki. Ek group (Hindi + English) me dono ko same.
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
        siblings(it).forEach(x => {
            if (x._canvas && !x._player) E.drawCoverAt(x._canvas, x);
        });
        document.querySelectorAll(`[data-thumb="${it.group}:${pos}"]`).forEach(im => {
            im.src = url || ''; im.classList.toggle('invisible', !url);
        });
    }
    function imagesReady(it) {
        const imgs = [it._imgEl, ...it.items.map(x => x._imgEl)].filter(Boolean);
        return Promise.all(imgs.map(img => img.complete ? null : new Promise(r => { img.onload = r; img.onerror = r; })));
    }
    async function searchImages(query) {
        return (await post(IMG_SEARCH_URL, { query })).results || [];
    }
    async function pickImage(fullUrl) {
        return (await post(IMG_PICK_URL, { url: fullUrl })).url;
    }

    /** Script bante hi: AI Cinematic / Katha me Cloudflare 9:16 AI paintings, baaki me Pixabay tasveerein (Hindi/Gujarati dono me same). */
    async function autoImages(fresh) {
        const it = fresh[0];
        if (!it) return;
        const useAiScene = it.style === 'ai_scene' || it.style === 'storybook' || it.style === 'story';
        const aiStyle = it.style === 'storybook' ? 'storybook' : (it.style === 'ai_scene' ? 'ai_scene' : 'default');
        const slots = [-1, ...it.items.map((_, j) => j)];
        let done = 0;
        for (const pos of slots) {
            fresh.forEach(x => x._status && x._status(
                useAiScene
                    ? `🎨 ${it.style === 'storybook' ? 'Storybook illustration' : 'AI scene'} ban rahi hai… ${done}/${slots.length}`
                    : `🖼 Tasveerein aa rahi hain… ${done}/${slots.length}`
            ));
            try {
                const q = queryOf(it, pos);
                if (useAiScene) {
                    const d = await post(IMG_AI_URL, { subject: q, ratio: '9:16', style: aiStyle });
                    await setImage(it, pos, d.url);
                } else {
                    const words = q.toLowerCase().split(/\s+/).filter(w => w.length > 2);
                    // Tag ka POORA shabd mile ("sweet" ≠ "cottoncandy sweets" ka tukda nahi, "paan" ≠ "japan")
                    const score = h => {
                        const tagWords = new Set(h.tags.toLowerCase().split(/[\s,]+/).filter(Boolean));
                        return words.filter(w => tagWords.has(w) || tagWords.has(w + "s") || tagWords.has(w.replace(/s$/, ""))).length;
                    };
                    const need = Math.max(1, words.length - 1); // 2+ shabd ho to zyada se zyada ek chhoote
                    const hits = (await searchImages(q)).map((h, i) => ({ ...h, m: score(h), s: score(h) * 100 - i })).sort((a, b) => b.s - a.s);
                    if (hits[0] && hits[0].m >= need) await setImage(it, pos, await pickImage(hits[0].full));
                }
            } catch (e) { /* is slot ki tasveer nahi mili — gradient/icon design chalega */ }
            done++;
        }
        fresh.forEach(x => x._status && x._status(
            useAiScene
                ? `🎨 ${done} AI scene paintings taiyar — pasand na aaye to ✏️ Edit me ✨ dabao`
                : `🖼 ${done} tasveerein lag gayi — pasand na aaye to ✏️ Edit me badlo`
        ));
    }

    function imageSection(fields, it) {
        const sec = document.createElement('div');
        sec.className = 'space-y-2 pb-2 mb-2 border-b border-slate-100';
        sec.innerHTML = `<div class="font-bold text-slate-700">🖼 Tasveerein <span class="font-normal text-slate-400">(Hindi + Gujarati dono video me)</span></div>`;
        const slots = [-1, ...it.items.map((_, j) => j)];
        slots.forEach(pos => {
            const tgt = targetOf(it, pos);
            const rowEl = document.createElement('div');
            rowEl.className = 'border border-slate-200 rounded-lg p-2';
            rowEl.innerHTML = `
                <div class="flex items-center gap-2">
                    <img data-thumb="${it.group}:${pos}" class="w-14 h-14 rounded object-cover bg-slate-100 ${tgt.image ? '' : 'invisible'}" src="${tgt.image || ''}" alt="">
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold text-slate-600 truncate">${pos < 0 ? '📜 Story (intro + cover)' : (pos + 1) + '. ' + K.esc(tgt.name)}</div>
                        <div class="flex gap-1 mt-1">
                            <input type="text" class="q flex-1 min-w-0 rounded border border-slate-300 px-1.5 py-0.5 text-[11px]" value="${K.esc(queryOf(it, pos))}" placeholder="search (English)">
                            <button type="button" class="find px-1.5 rounded border border-purple-300 text-purple-700 hover:bg-purple-50" title="Pixabay par dhoondo">🔍</button>
                            <button type="button" class="ai px-1.5 rounded border border-amber-300 text-amber-700 hover:bg-amber-50" title="AI se vector tasveer banao (search ke shabdon se)">✨</button>
                            <label class="px-1.5 rounded border border-slate-300 text-slate-600 hover:bg-slate-50 cursor-pointer" title="Apni tasveer upload karo">⬆<input type="file" accept="image/*" class="up hidden"></label>
                            <button type="button" class="clear px-1.5 rounded border border-slate-300 text-slate-500 hover:bg-red-50" title="Tasveer hatao (icon wala design)">✕</button>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-4 gap-1 mt-2 results hidden"></div>
                <div class="msg text-[11px] text-slate-500"></div>`;
            const q = rowEl.querySelector('.q'), res = rowEl.querySelector('.results'), msg = rowEl.querySelector('.msg');
            q.addEventListener('input', () => { tgt.image_query = q.value; });
            rowEl.querySelector('.find').addEventListener('click', async () => {
                msg.textContent = '🔍 Dhoondh raha hai…';
                try {
                    const hits = await searchImages(q.value.trim() || queryOf(it, pos));
                    res.innerHTML = '';
                    res.classList.toggle('hidden', !hits.length);
                    msg.textContent = hits.length ? 'Pasand ki tasveer par click karo' : 'Kuch nahi mila — doosre shabd likho (English)';
                    hits.forEach(h => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.innerHTML = `<img src="${h.preview}" class="w-full h-16 object-cover rounded hover:ring-2 hover:ring-purple-500" alt="">`;
                        b.addEventListener('click', async () => {
                            msg.textContent = '⏳ Laga raha hai…';
                            try { await setImage(it, pos, await pickImage(h.full)); msg.textContent = '✅ Lag gayi'; res.classList.add('hidden'); }
                            catch (e) { msg.textContent = '⚠️ ' + e.message; }
                        });
                        res.appendChild(b);
                    });
                } catch (e) { msg.textContent = '⚠️ ' + e.message; }
            });
            rowEl.querySelector('.ai').addEventListener('click', async ev => {
                const btn = ev.currentTarget;
                if (btn.disabled) return;
                btn.disabled = true;
                msg.textContent = '✨ AI artwork ban rahi hai…';
                try {
                    const ratio = (it.style === 'ai_scene' || it.style === 'storybook' || it.style === 'story') ? '9:16' : '1:1';
                    const aiStyle = it.style === 'storybook' ? 'storybook' : (it.style === 'ai_scene' ? 'ai_scene' : 'default');
                    const d = await post(IMG_AI_URL, { subject: q.value.trim() || queryOf(it, pos), ratio, style: aiStyle });
                    await setImage(it, pos, d.url);
                    msg.textContent = `✅ AI tasveer lag gayi (${d.provider || 'ai'})`;
                } catch (e) { msg.textContent = '⚠️ ' + e.message; }
                btn.disabled = false;
            });
            rowEl.querySelector('.up').addEventListener('change', async ev => {
                const file = ev.target.files[0];
                if (!file) return;
                msg.textContent = '⏳ Upload ho raha hai…';
                try {
                    const fd = new FormData(); fd.append('image', file);
                    const d = await post(IMG_UPLOAD_URL, fd);
                    await setImage(it, pos, d.url);
                    msg.textContent = '✅ Lag gayi';
                } catch (e) { msg.textContent = '⚠️ ' + e.message; }
                ev.target.value = '';
            });
            rowEl.querySelector('.clear').addEventListener('click', () => { setImage(it, pos, null); msg.textContent = 'Hata di — is point par icon dikhega'; });
            sec.appendChild(rowEl);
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
                const d = await window.ReelEncoder.turn('voice', () => post(VOICE_URL, { language: it.lang, segments: E.segments(it), persona: it.persona || null }));   // 🎙 kahani ke hisaab se aawaz
                it.voice = { audio: d.audio, url: d.url, seconds: d.seconds, starts: d.starts };
            }
            await K.ensureFonts();
            await imagesReady(it);
            const blob = await E.encode(it, it.voice, pct => it._status(`🎬 Animation video ban rahi hai… ${pct}%`));

            it._status('💾 Awaaz jod kar save ho raha hai…');
            const fd = new FormData();
            fd.append('video', blob, `toon.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', E.coverDataUrl(it));
            fd.append('audio', it.voice.audio);
            fd.append('lead', E.COVER_LEAD);
            fd.append('duration', (E.COVER_LEAD + (it.voice.seconds || 0) + 0.9).toFixed(2));
            fd.append('starts', JSON.stringify(it.voice.starts || []));
            fd.append('bgm', el('bgm')?.value || 'none');
            fd.append('sfx', el('sfx')?.checked ? '1' : '0');
            fd.append('language', it.lang);
            fd.append('title', K.str(it.title) || 'Animated Katha');
            fd.append('text', E.segments(it).join('\n\n'));
            fd.append('caption', caption(it));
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
            try { await makeVideo(it); ok++; } catch (e) { /* card par error dikh raha hai — agli */ }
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
