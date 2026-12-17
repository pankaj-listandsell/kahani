{{--
    🎬 Salah / Adult Kahani page ka video hissa (card wala code alag hai — wo waise hi chalta hai).
    Page me <select id="outputMode"> (card | video | both) hona chahiye.

    const studio = SalahVideoStudio({ kind, voiceUrl, videoUrl: '…/card/__ID__/video', lang: () => …, brand: () => … });
      studio.mode()                         → 'card' | 'video' | 'both'  (is browser me yaad rehta hai)
      studio.attach(slot, canvas, item, redrawCard)  → preview canvas ke neeche "🎬 Video preview" + 📱/🖼 jaanch
      studio.cover(item)                    → video ka thumbnail (dataURL)
      await studio.makeAll(items, cardIds, onStep)   → har card: AI awaaz → animation MP4 → server (awaaz jod kar save)
    Zaroorat: CanvasKit, ReelEncoder, SalahVideo pehle load hon.
--}}
<script>
window.SalahVideoStudio = function ({ kind, voiceUrl, videoUrl, lang, brand }) {
    const K = window.CanvasKit, R = window.ReelEncoder, V = window.SalahVideo;
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const sel = document.getElementById('outputMode');
    const KEY = kind + '.outputMode';
    try { const v = localStorage.getItem(KEY); if (v && sel) sel.value = v; } catch (e) {}
    sel?.addEventListener('change', () => { try { localStorage.setItem(KEY, sel.value); } catch (e) {} });
    const mode = () => (sel ? sel.value : 'card');

    const build = item => V.build(item, { kind, lang: lang(), brand: brand() });
    const sigOf = v => v.segments.join('\n');
    const ttsLang = () => (lang() === 'gujarati' ? 'gujarati' : 'hindi'); // Hinglish → Hindi uchchaaran

    async function post(url, body) {
        const isForm = body instanceof FormData;
        const r = await fetch(url, {
            method: 'POST',
            headers: Object.assign({ 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, isForm ? {} : { 'Content-Type': 'application/json' }),
            body: isForm ? body : JSON.stringify(body),
        });
        let d = null;
        try { d = await r.json(); } catch (e) { throw new Error('Server error (' + r.status + ')'); }
        if (!d.ok) throw new Error(K.saveError(d));
        return d;
    }

    /** Text badla ho to purani awaaz bekaar. */
    function timingOf(item, v) {
        if (item._voice && item._voice.sig === sigOf(v)) return item._voice;
        return v.estimate();
    }

    function attach(slot, canvas, item, redrawCard) {
        let player = null;
        const bar = document.createElement('div');
        bar.className = 'video-bar mt-2 flex gap-2 items-center';
        bar.innerHTML = `<button type="button" class="vplay text-xs font-bold px-3 py-1.5 rounded-lg bg-fuchsia-600 hover:bg-fuchsia-700 text-white">🎬 Video preview</button>
            <span class="vnote text-[11px] text-slate-500"></span>`;
        slot.appendChild(bar);
        const btn = bar.querySelector('.vplay'), note = bar.querySelector('.vnote');
        const sync = () => { bar.style.display = mode() === 'card' ? 'none' : 'flex'; };
        sync(); sel?.addEventListener('change', sync);
        btn.addEventListener('click', async () => {
            if (player) { player.stop(); return; }
            await K.ensureFonts();
            const v = build(item), tm = timingOf(item, v), total = v.total(tm);
            note.textContent = `~${Math.round(total)} sec` + (item._voice && item._voice.sig === sigOf(v) ? ' · awaaz ke saath' : ' · bina awaaz (andaaza)');
            btn.textContent = '⏹ Rokein';
            player = R.play({
                canvas, total, draw: (ctx, t) => v.frame(ctx, tm, t),
                sounds: item._voice && item._voice.sig === sigOf(v) ? [{ url: item._voice.url, at: V.LEAD }] : [],
                onEnd: () => { player = null; btn.textContent = '🎬 Video preview'; redrawCard(); },
            });
        });
        window.ReelSafe?.attachOverlay(canvas, {
            sheet: () => { const v = build(item), tm = timingOf(item, v); return { total: v.total(tm), draw: (ctx, t) => v.frame(ctx, tm, t) }; },
        });
    }

    const cover = item => { const v = build(item); return v.cover(timingOf(item, v)); };

    async function makeOne(item, cardId, step) {
        const v = build(item);
        if (!item._voice || item._voice.sig !== sigOf(v)) {
            step('🎙 AI awaaz ban rahi hai… (20–60 sec)');
            try {
                const d = await R.turn('voice', () => post(voiceUrl, { language: ttsLang(), segments: v.segments }));
                item._voice = { sig: sigOf(v), audio: d.audio, url: d.url, seconds: d.seconds, starts: d.starts };
            } catch (e) {
                item._voice = null;
                step('⚠️ Awaaz nahi bani (' + e.message + ') — bina awaaz video bana rahe hain…');
            }
        }
        const tm = item._voice || v.estimate(), total = v.total(tm);
        await K.ensureFonts();
        const blob = await R.encode({ total, draw: (ctx, t) => v.frame(ctx, tm, t) }, pct => step(`🎬 Animation video… ${pct}%`));
        step('💾 Awaaz jod kar save ho raha hai…');
        const fd = new FormData();
        fd.append('video', blob, `${kind}.${blob.type.includes('webm') ? 'webm' : 'mp4'}`);
        // 🖼 Video ka thumbnail: sirf icon + text, har video ka design alag (CoverKit) — card ki tasveer wahi purani
        const t0 = item.title || item.question || '';
        const icons = kind === 'romance' ? ['💕', '💌', '🌹', '💞'] : ['💡', '🧠', '🤝', '🌱'];
        fd.append('cover', window.CoverKit
            ? CoverKit.dataUrl({ title: t0, sub: item.takeaway || '', tag: item.part ? (item.part + (item.total ? '/' + item.total : '')) : '', icon: icons[t0.length % icons.length], seed: t0 + kind })
            : v.cover(tm));
        if (item._voice) { fd.append('audio', item._voice.audio); fd.append('lead', V.LEAD); }
        fd.append('duration', total.toFixed(2));
        return R.turn('save', () => post(videoUrl.replace('__ID__', cardId), fd));
    }

    /** cardIds: { order: id } — order = items me index + 1. */
    async function makeAll(items, cardIds, onStep) {
        let ok = 0; const fails = [];
        await R.pool(items, async (item, i) => {
            const id = cardIds[i + 1];
            if (!id) { fails.push(i + 1); return; }
            try {
                await makeOne(item, id, text => onStep(`Video ${i + 1}/${items.length}: ${text}`, (ok + fails.length + 0.5) / items.length));
                ok++;
            } catch (e) {
                fails.push(i + 1);
                onStep(`Video ${i + 1}/${items.length}: ⚠️ ${e.message}`, (ok + fails.length) / items.length);
            }
        });
        return { ok, fails: fails.sort((a, b) => a - b) };
    }

    return { mode, attach, cover, makeAll };
};
</script>
