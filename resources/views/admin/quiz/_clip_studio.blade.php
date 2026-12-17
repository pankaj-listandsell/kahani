{{--
    Quiz studio ka saajha JS:
      StudioModes — teen tab (quiz / guide / motivation) + upar ka "⚡ Sab ki video banao" button (jo tab khula ho uska)
      ClipStudio  — "script → card → preview → video → save" ka saajha dhaancha (Jaankari aur Motivation dono isi par)
      + in dono tab ka apna hissa (controls, script banana, edit ke khaane).
    Quiz tab ka JS index.blade.php me hai (usme tasveer, jawab ki jaanch, awaaz ke mode alag hain).
    Zaroorat: CanvasKit, ReelEncoder, PoliceTheme, PoliceIcons, GuideEngine, MotivationEngine pehle load hon.
--}}
<script>
// ---------------------------------------------------------------------------------------------------------
//  Tab + "Sab ki video banao"
// ---------------------------------------------------------------------------------------------------------
window.StudioModes = (function () {
    const modes = {}, btn = document.getElementById('makeAllBtn');
    let active = 'quiz';
    const sync = () => { const m = modes[active]; btn.disabled = !(m && m.pending() > 0); };
    function show(mode) {
        active = mode;
        document.querySelectorAll('[data-mode-panel]').forEach(p => p.classList.toggle('hidden', p.dataset.modePanel !== mode));
        document.querySelectorAll('[data-mode-tab]').forEach(b => {
            const on = b.dataset.modeTab === mode;
            ['bg-blue-900', 'text-white', 'border-blue-900', 'shadow'].forEach(c => b.classList.toggle(c, on));
            ['bg-white', 'text-slate-600', 'border-slate-300'].forEach(c => b.classList.toggle(c, !on));
        });
        try { localStorage.setItem('quizv.mode', mode); } catch (e) {}
        sync();
    }
    document.querySelectorAll('[data-mode-tab]').forEach(b => b.addEventListener('click', () => show(b.dataset.modeTab)));
    btn.addEventListener('click', () => modes[active] && modes[active].makeAll());
    let first = 'quiz';
    try { first = localStorage.getItem('quizv.mode') || 'quiz'; } catch (e) {}
    show(document.querySelector(`[data-mode-tab="${first}"]`) ? first : 'quiz');
    return { register(name, api) { modes[name] = api; sync(); }, sync, show, active: () => active };
})();

// ---------------------------------------------------------------------------------------------------------
//  ClipStudio: script ke card (cover, ▶ preview, 🎬 video, chetavni, ✏️ edit) + awaaz → encode → save
//  cfg = { name, kind, engine, grid, empty, status, post, voiceUrl, saveUrl, language, dingUrl,
//          voiceOn(), head(it), complete(it), incomplete: 'kya bharna hai', fields(it, ui), saveForm(it, fd) }
// ---------------------------------------------------------------------------------------------------------
window.ClipStudio = function (cfg) {
    const K = window.CanvasKit, R = window.ReelEncoder, E = cfg.engine;
    // 🖼 Cover: sirf icon + text, har video ka design alag (CoverKit)
    const coverSpec = it => ({ title: it.title || it.question, sub: it.subtitle || it.punch || '', tag: it.theme_label || '', icon: it.emoji || (cfg.kind === 'motivation' ? '🔥' : '📘'), seed: (it.title || it.question || '') + cfg.kind });
    const items = [];
    let busy = false, timer = null;

    /** Tab ki status line (ms baad apne aap hat jaati hai; null = hatao). */
    function say(text, ms = 0) {
        clearTimeout(timer);
        cfg.status.classList.toggle('hidden', text === null);
        if (text !== null) cfg.status.textContent = text;
        if (ms) timer = setTimeout(() => cfg.status.classList.add('hidden'), ms);
    }
    const pending = () => items.filter(it => !it.videoUrl);

    function add(list) {
        list.forEach(it => items.push({ ...it, voice: null, voiceSig: '', videoUrl: null, status: '', confirmed: !K.str(it.warning).trim() }));
        renderAll();
    }
    function renderAll() {
        cfg.empty.classList.toggle('hidden', items.length > 0);
        cfg.grid.classList.toggle('hidden', !items.length);
        cfg.grid.innerHTML = '';
        items.forEach((it, idx) => cfg.grid.appendChild(buildBox(it, idx)));
        window.StudioModes.sync();
    }
    const voiceSig = it => JSON.stringify([cfg.voiceOn(), E.speech(it)]);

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
            <div class="warn mx-3 mb-2 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[11px] text-amber-900 hidden">
                ⚠️ <b>Script jaanchiye.</b> <span class="note"></span>
                <button type="button" class="confirm mt-1 block font-bold text-emerald-700 hover:underline">✓ Maine jaanch liya / theek kar diya</button>
            </div>
            <details class="border-t border-slate-100 text-xs">
                <summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Script badlo</summary>
                <div class="p-3 space-y-2 fields"></div>
            </details>`;
        const slot = box.querySelector('.media-slot'), status = box.querySelector('.status'), head = box.querySelector('.head');
        const setHead = () => { head.textContent = cfg.head(it); };
        setHead();
        it._status = t => { it.status = t; status.textContent = t; };
        it._status(it.status || (it.videoUrl ? '✅ Video save ho gayi' : ''));

        const warn = box.querySelector('.warn');
        const syncWarn = () => warn.classList.toggle('hidden', it.confirmed || !!it.videoUrl);
        warn.querySelector('.note').textContent = K.str(it.warning);
        warn.querySelector('.confirm').addEventListener('click', () => { it.confirmed = true; syncWarn(); });
        syncWarn();

        if (it.videoUrl) {
            slot.innerHTML = `<video controls playsinline class="w-full rounded-lg" src="${it.videoUrl}"></video>`;
        } else {
            const cv = document.createElement('canvas');
            cv.width = 540; cv.height = 960;
            cv.className = 'w-full aspect-[9/16] rounded-lg bg-slate-900';
            slot.appendChild(cv); window.ReelSafe?.attachOverlay(cv, {   // 📱 Reels UI + 🖼 6 frame ki jhalak (wahi timeline jo preview / video me)
                sheet: () => { const tl = E.timeline(it, it.voice && it.voiceSig === voiceSig(it) ? it.voice : null); return { total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) }; },
            });
            it._canvas = cv;
            CoverKit.drawAt(cv, coverSpec(it));
        }
        const redraw = () => { if (it._canvas && !it._player && !it.videoUrl) CoverKit.drawAt(it._canvas, coverSpec(it)); };

        // Preview: awaaz bani ho to uske saath, warna padhne ke andaaze wale samay par
        const playBtn = box.querySelector('.play');
        playBtn.addEventListener('click', () => {
            if (it.videoUrl) { slot.querySelector('video')?.play(); return; }
            if (it._player) { it._player.stop(); return; }
            const voice = it.voice && it.voiceSig === voiceSig(it) ? it.voice : null;
            const tl = E.timeline(it, voice), cues = E.cues(it, tl), sounds = [{ url: cfg.dingUrl, at: cues.ding, gain: 1.2 }];
            if (voice) sounds.push({ url: voice.url, at: tl.voiceAt });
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
        const ui = {
            text(label, get, set, rows = 2, parent = fields) {
                const wrap = document.createElement('label');
                wrap.className = 'block';
                wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                    <textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
                const ta = wrap.querySelector('textarea');
                ta.value = K.str(get());
                ta.addEventListener('input', () => { set(ta.value); changed(); });
                parent.appendChild(wrap);
                return wrap;
            },
            select(label, options, get, set, parent = fields) {
                const wrap = document.createElement('label');
                wrap.className = 'block';
                wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                    <select class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs">${options.map(([v, t]) => `<option value="${K.esc(v)}">${K.esc(t)}</option>`).join('')}</select>`;
                const sel = wrap.querySelector('select');
                sel.value = String(get());
                sel.addEventListener('change', () => { set(sel.value); changed(); });
                parent.appendChild(wrap);
                return wrap;
            },
            heading(html) {
                const h = document.createElement('div');
                h.className = 'pt-2 mt-1 border-t border-slate-100 font-bold text-slate-700';
                h.innerHTML = html;
                fields.appendChild(h);
            },
            row(cols = 2) {
                const r = document.createElement('div');
                r.className = `grid gap-2 ${cols === 3 ? 'grid-cols-3' : 'grid-cols-2'}`;
                fields.appendChild(r);
                return r;
            },
        };
        cfg.fields(it, ui);
        return box;
    }

    // ---------- Awaaz → video → save ----------
    async function makeVideo(it) {
        if (it._making || it.videoUrl) return;
        it._making = true;
        it._player?.stop();
        try {
            if (!cfg.complete(it)) throw new Error(cfg.incomplete);
            if (!it.confirmed) throw new Error('Pehle peeli chetavni dekh kar script theek kijiye, phir "✓ Maine jaanch liya" dabaiye.');

            if (!cfg.voiceOn()) it.voice = null;
            else if (!it.voice || it.voiceSig !== voiceSig(it)) {
                it._status('🎙 AI awaaz ban rahi hai… (10–40 sec)');
                const d = await window.ReelEncoder.turn('voice', () => cfg.post(cfg.voiceUrl, { language: cfg.language, kind: cfg.kind, segments: E.speech(it) }));
                it.voice = { audio: d.audio, url: d.url, seconds: d.seconds, starts: d.starts };
                it.voiceSig = voiceSig(it);
            }

            await K.ensureFonts();
            const tl = E.timeline(it, it.voice), cues = E.cues(it, tl);
            const blob = await R.encode({ total: tl.total, draw: (ctx, t) => E.frame(ctx, it, tl, t) },
                pct => it._status(`🎬 Animation video ban rahi hai… ${pct}%`));

            it._status('💾 Awaaz jod kar save ho raha hai…');
            const fd = new FormData();
            fd.append('video', blob, `clip.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
            fd.append('cover', CoverKit.dataUrl(coverSpec(it)));
            fd.append('duration', cues.duration.toFixed(3));
            if (it.voice) { fd.append('audio', it.voice.audio); fd.append('audio_at', cues.audioAt.toFixed(3)); }
            cues.pops.forEach(t => fd.append('pops[]', t.toFixed(3)));
            cues.whooshes.forEach(t => fd.append('whooshes[]', t.toFixed(3)));
            fd.append('ding', cues.ding.toFixed(3));
            cfg.saveForm(it, fd);
            const d = await window.ReelEncoder.turn('save', () => cfg.post(cfg.saveUrl, fd));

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
        // Jin par chetavni hai (aur aapne "jaanch liya" nahi dabaya) ya jo adhoori hain — chhod do
        const todo = pending().filter(it => it.confirmed && cfg.complete(it)), skipped = pending().length - todo.length;
        let ok = 0;
        await window.ReelEncoder.pool(todo, async (it, n) => {
            say(`Video ${n + 1}/${todo.length} ban rahi hai…`);
            try { await makeVideo(it); ok++; } catch (e) { /* card par error dikh raha hai — agli */ }
        });
        say(`✅ ${ok}/${todo.length} video ban gayi` + (skipped ? ` · ${skipped} chhodi (chetavni jaanchna baaki / adhoori script)` : ''), skipped ? 9000 : 5000);
        busy = false;
        window.StudioModes.sync();
    }

    window.StudioModes.register(cfg.name, { pending: () => pending().length, makeAll });
    return { items, add, renderAll, say };
};

// ---------------------------------------------------------------------------------------------------------
//  📋 Jaankari + 💪 Motivation tab
// ---------------------------------------------------------------------------------------------------------
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const K = window.CanvasKit, el = id => document.getElementById(id);
    const LANGUAGE = @json(\App\Support\ConstableSyllabus::LANGUAGE);
    const VOICE_URL = @json(route('admin.quiz.voice')), DING_URL = @json(asset('audio/sfx/ding.wav'));
    const TOPICS = @json($guideTopics), THEMES = @json($motivationThemes), ICONS = @json($motivationIcons);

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
    const s = v => K.str(v).trim();
    /** Button ko kaam ke dauraan band rakho. */
    async function working(btn, text, fn) {
        if (btn.disabled) return;
        const old = btn.textContent;
        btn.disabled = true; btn.textContent = text;
        try { await fn(); } finally { btn.disabled = false; btn.textContent = old; }
    }

    // ===================== 📋 Jaankari =====================
    const guide = window.ClipStudio({
        name: 'guide', kind: 'guide', engine: window.GuideEngine,
        grid: el('guideGrid'), empty: el('guideEmpty'), status: el('guideStatus'),
        post, voiceUrl: VOICE_URL, saveUrl: @json(route('admin.quiz.guide.save')), language: LANGUAGE, dingUrl: DING_URL,
        voiceOn: () => el('guideVoice').value === '1',
        head: it => `${it.emoji || '📋'} ${s(it.title)}`,
        complete: it => s(it.title) && s(it.intro) && (it.points || []).length >= 3 && it.points.every(p => s(p.name) && s(p.line)),
        incomplete: 'Sheershak, intro aur har mudde ka naam + line bhariye (✏️ Script badlo).',
        fields(it, ui) {
            ui.text('🏷 Sheershak (cover ki badi line)', () => it.title, v => { it.title = v; }, 1);
            ui.text('Doosri line (chhoti)', () => it.subtitle, v => { it.subtitle = v; }, 1);
            ui.text('🎙 Intro (awaaz ki pehli line)', () => it.intro, v => { it.intro = v; }, 2);
            (it.points || []).forEach((p, i) => {
                ui.heading(`Mudda ${i + 1}`);
                const r = ui.row(it.layout === 'chart' ? 3 : 2);
                ui.text('Naam', () => p.name, v => { p.name = v; }, 1, r);
                ui.text('Mukhya ank (daayein, sunehra)', () => p.value, v => { p.value = v; }, 1, r);
                if (it.layout === 'chart') ui.text('Marks (bar)', () => p.num, v => { p.num = parseFloat(v) || 0; }, 1, r);
                ui.text('🎙 Awaaz ki line (video me shabd-dar-shabd dikhti hai)', () => p.line, v => { p.line = v; }, 2);
            });
            ui.heading('Ant');
            ui.text('🎙 Aakhri line (awaaz)', () => it.outro, v => { it.outro = v; }, 2);
            ui.text('Ant ki badi line (screen par)', () => it.question, v => { it.question = v; }, 1);
            ui.text('Upar "strot" ki 2 line (khaali = nahi dikhegi)', () => it.source, v => { it.source = v; }, 2);
            ui.text('Caption ki pehli line (post ke liye)', () => it.caption, v => { it.caption = v; }, 1);
        },
        saveForm(it, fd) {
            fd.append('title', s(it.title));
            it.points.forEach(p => fd.append('points[]', s(p.name) + (s(p.value) ? ' — ' + s(p.value) : '')));
            fd.append('caption', s(it.caption));
        },
    });

    const topicKey = () => document.querySelector('input[name=guideTopic]:checked').value;
    function loadTopic() {
        const t = TOPICS[topicKey()];
        el('guideLabel').value = t ? t.label : '';
        el('guideFacts').value = t ? t.facts : '';
        el('guidePoints').value = t ? t.points : 5;
        el('guideLayout').value = t ? t.layout : 'list';
        el('guideRun').checked = !!t && t.deco === 'run';
        el('guideTips').checked = !!t && t.tips;
        el('guideExpired').classList.toggle('hidden', !(t && t.expired));
        if (!t) el('guideLabel').focus();
    }
    document.querySelectorAll('input[name=guideTopic]').forEach(r => r.addEventListener('change', loadTopic));
    loadTopic();

    el('guideGenBtn').addEventListener('click', () => working(el('guideGenBtn'), 'Bana raha hai…', async () => {
        const key = topicKey(), t = TOPICS[key], label = s(el('guideLabel').value), facts = s(el('guideFacts').value);
        if (!label || facts.length < 40) { alert('Vishay ka naam aur tathya (kam se kam 2-3 line) bhariye.'); return; }
        guide.say('AI script likh raha hai aur har line ko tathyon se mila raha hai… (20–60 sec)');
        try {
            const tips = el('guideTips').checked;
            const d = await post(@json(route('admin.quiz.guide.generate')), {
                label, facts, count: parseInt(el('guidePoints').value, 10), layout: el('guideLayout').value, tips,
            });
            await K.ensureFonts();
            guide.add([{
                ...d.script, topic: key, emoji: t ? t.emoji : '📋', layout: el('guideLayout').value, deco: el('guideRun').checked ? 'run' : 'none', tips,
                // Taiyar vishay (tathya jaise the) → sarkari strot ki line; apna vishay / badle hue tathya → khaali (khud bharein)
                source: t && facts === s(t.facts) ? t.source : '',
            }]);
            guide.say(d.script.warning ? '⚠ Script ban gayi — peeli chetavni dekh kar jaanch lijiye.' : '✓ Script tayaar — ▶ se preview dekhiye.', 7000);
        } catch (e) {
            guide.say(null);
            alert('Error: ' + e.message);
        }
    }));

    // ===================== 💪 Motivation =====================
    const LOOKS = window.MotivationEngine.looks;
    const lookLabel = k => (LOOKS.find(l => l.key === k) || LOOKS[0]).label;
    const ICON_LABEL = {
        cap: '👮 Topi (vardi)', shield: '🛡 Shield', run: '🏃 Daud', clock: '⏰ Ghadi', book: '📖 Kitaab', target: '🎯 Nishana', medal: '🏅 Medal',
        sunrise: '🌅 Ugta suraj', heart: '❤️ Ghar / parivaar', mountain: '⛰ Pahad', fire: '🔥 Aag / josh', dumbbell: '🏋 Dumbbell',
        calendar: '📅 Calendar', steps: '🪜 Seedhiyan', phone: '📵 Mobile se doori',
    };
    const iconOptions = ICONS.map(k => [k, ICON_LABEL[k] || k]);
    el('motivLook').innerHTML = '<option value="">🎲 Auto — har video alag</option>' + LOOKS.map(l => `<option value="${l.key}">${K.esc(l.label)}</option>`).join('');

    const motiv = window.ClipStudio({
        name: 'motivation', kind: 'motivation', engine: window.MotivationEngine,
        grid: el('motivGrid'), empty: el('motivEmpty'), status: el('motivStatus'),
        post, voiceUrl: VOICE_URL, saveUrl: @json(route('admin.quiz.motivation.save')), language: LANGUAGE, dingUrl: DING_URL,
        voiceOn: () => el('motivVoice').value === '1',
        head: it => `${it.emoji || '💪'} ${s(it.title)} · ${lookLabel(it.look).split(' — ')[0]}`,
        complete: it => s(it.title) && s(it.punch) && (it.lines || []).length >= 3 && it.lines.every(l => s(l.text)),
        incomplete: 'Pehli line, har line aur aakhri line bhariye (✏️ Script badlo).',
        fields(it, ui) {
            ui.select('🎨 Roop (look) — badalte hi cover badal jaata hai', LOOKS.map(l => [l.key, l.label]), () => it.look, v => { it.look = v; });
            ui.text('🏷 Pehli badi line (cover)', () => it.title, v => { it.title = v; }, 1);
            (it.lines || []).forEach((l, i) => {
                const r = ui.row(2);
                ui.text(`Line ${i + 1}`, () => l.text, v => { l.text = v; }, 2, r);
                ui.select('Icon (animated)', iconOptions, () => l.icon, v => { l.icon = v; }, r);
            });
            const r = ui.row(2);
            ui.text('⭐ Aakhri yaadgaar line', () => it.punch, v => { it.punch = v; }, 2, r);
            ui.select('Icon', iconOptions, () => it.punch_icon || 'cap', v => { it.punch_icon = v; }, r);
            ui.heading('Ant');
            ui.text('Button ki line (screen par)', () => it.question, v => { it.question = v; }, 1);
            ui.text('🎙 Wahi baat awaaz me', () => it.cta_say, v => { it.cta_say = v; }, 1);
            ui.text('Caption ki pehli line (post ke liye)', () => it.caption, v => { it.caption = v; }, 1);
        },
        saveForm(it, fd) {
            fd.append('title', s(it.title));
            it.lines.forEach(l => fd.append('lines[]', s(l.text)));
            fd.append('punch', s(it.punch));
            fd.append('caption', s(it.caption));
        },
    });

    const themeKey = () => document.querySelector('input[name=motivTheme]:checked').value;
    document.querySelectorAll('input[name=motivTheme]').forEach(r => r.addEventListener('change', () => {
        el('motivIdea').classList.toggle('hidden', themeKey() !== 'custom');
        if (themeKey() === 'custom') el('motivIdea').focus();
    }));

    el('motivGenBtn').addEventListener('click', () => working(el('motivGenBtn'), 'Bana raha hai…', async () => {
        const theme = themeKey(), idea = s(el('motivIdea').value);
        if (theme === 'custom' && idea.length < 8) { alert('Apna vichar likhiye.'); return; }
        motiv.say('AI motivation script likh raha hai… (15–40 sec)');
        try {
            const d = await post(@json(route('admin.quiz.motivation.generate')), {
                theme, idea, count: Math.max(1, Math.min(5, parseInt(el('motivCount').value, 10) || 3)),
                lines: parseInt(el('motivLines').value, 10), offset: motiv.items.length,
            });
            const look = el('motivLook').value;
            await K.ensureFonts();
            motiv.add(d.scripts.map(x => ({ ...x, look: look || x.look })));
            const warn = d.scripts.filter(x => x.warning).length;
            motiv.say(`✓ ${d.scripts.length} script tayaar` + (warn ? ` · ⚠ ${warn} par chetavni — jaanch lijiye` : ' — ▶ se preview dekhiye, ✏️ me roop / icon badal sakte hain.'), 8000);
        } catch (e) {
            motiv.say(null);
            alert('Error: ' + e.message);
        }
    }));
})();
</script>
