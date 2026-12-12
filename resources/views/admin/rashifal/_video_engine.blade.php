{{--
    🎬 Rashifal video engine — ek rashi = ek animated MP4 (~20-26 sec, sirf music + sound effect):
        cover (bada rashi chinh + naam + tareekh) → aaj ka din ★ (+ chandra) → bhavishya (shabd-dar-shabd)
        → prem / kaamkaaj / swasthya ke meter → shubh ank + shubh rang → karo / na karo → upay → "rashi comment karo"
    Har rashi ka tattva ke hisaab se alag background (🔥 agni: chingariyan · 🌿 prithvi: udte patte · 🌬 vayu: hawa ki lakeerein
    · 💧 jal: bulbule + lehrein) aur page ke design (bhasha) ka rang — 12 video ek jaisi na lagen.

    Page apni bhasha / design ka data `info` me deta hai (index.blade.php → videoInfo):
      { idx, lang, symbol, name, letters, head, date, sky: [3 rang], accent, labels: { day, love, career, health, num, color, do, dont, upay },
        rating (1-5), scores: { love, career, health } (0-100), num: fn (ank → bhasha ke ank), colorHex, moon: text | '',
        cta, follow, note, devta: { key, line } | null }
    timeline(item, info, voice?) → har drishya kab (second);  frame(ctx, item, info, tl, t);  cues(tl) → pop / whoosh / ding ke samay.

    🐏 Rashi ka mascot (RashiMascots, _mascots): cover par poora kirdaar (haath hilata), phir chhota ho kar upar baayein
       gol avatar ban jaata hai — beech ka card us ka bolta bubble. Din ki rating = chehra (5 = chamakti aankhen + taare,
       2 = sambhal ke). "Na karein" par sir hilata hai, ant me haath hilata hai.
    🙏 Din ke devta (info.devta = { key, line }): upay ke drishya me aashirvaad dete (ReelDeities, wahi vaar wala message).
    🎙 Awaaz: voiceSegments(item, info) → har drishya ki line (bhasha anusaar, ank shabdon me). Server ki TTS ke
       { starts, seconds } (+ lead) timeline(…, voice) ko dene par har drishya awaaz ke saath badalta hai aur mascot ka
       munh bolte waqt hilta hai. Awaaz na ho to pehle jaisa: padhne layak samay + sound effect.
    Zaroorat: CanvasKit + ReelEncoder pehle load hon (mascot / devta na hon to purana medal + diya).
--}}
<script>
window.RashifalVideo = (function () {
    const K = window.CanvasKit, RS = window.ReelSafe;
    const W = 1080, H = 1920, TAU = Math.PI * 2;
    const SYMBOLS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeIn = t => Math.pow(clamp(t), 3);
    const easeBack = t => { t = clamp(t); const c = 1.7; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };
    const str = v => K.str(v).trim();
    function rgba(hex, a) {
        const n = parseInt(String(hex).slice(1), 16);
        return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
    }
    function rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); }
    function glow(ctx, x, y, r, color, a) {
        const g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, rgba(color, a)); g.addColorStop(1, rgba(color, 0));
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
    }
    function star5(ctx, x, y, r, fill) {
        ctx.fillStyle = fill; ctx.beginPath();
        for (let k = 0; k < 10; k++) { const q = k % 2 ? r * 0.42 : r, a = -Math.PI / 2 + k * Math.PI / 5; ctx.lineTo(x + Math.cos(a) * q, y + Math.sin(a) * q); }
        ctx.closePath(); ctx.fill();
    }
    function rng(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    const PTS = (() => { const r = rng(4321); return Array.from({ length: 60 }, () => ({ x: r(), y: r(), s: r(), p: r() * TAU, v: 0.4 + r() })); })();

    // =====================================================================
    //  Timeline
    // =====================================================================
    /** Padhne layak samay: lambai ke hisaab se (kam se kam ReelSafe.readSec + 0.6 s aane-jaane ka), min..max ke beech. */
    const readTime = (text, min, max) => clamp(Math.max(str(text).length / 13 + 1.3, RS.readSec(text) + 0.6), min, max);

    // ---------- 🎙 Awaaz ki lines (har drishya ki ek) ----------
    const NUMW = {
        hindi:    ['शून्य', 'एक', 'दो', 'तीन', 'चार', 'पाँच', 'छह', 'सात', 'आठ', 'नौ', 'दस'],
        gujarati: ['શૂન્ય', 'એક', 'બે', 'ત્રણ', 'ચાર', 'પાંચ', 'છ', 'સાત', 'આઠ', 'નવ', 'દસ'],
        hinglish: ['shunya', 'ek', 'do', 'teen', 'char', 'paanch', 'chhah', 'saat', 'aath', 'nau', 'das'],
    };
    const SAY = {
        hindi: {
            cover: (name, head) => `${name} राशि, ${head}।`,
            stars: n => `आज का दिन पाँच में से ${n} सितारों वाला है।`,
            meter: (l, c, h) => `प्रेम में ${l}, कामकाज में ${c} और स्वास्थ्य में ${h} अंक।`,
            lucky: (n, col) => `आज का शुभ अंक ${n} और शुभ रंग ${col}।`,
            doL: 'यह करें', dontL: 'यह न करें', upayL: 'उपाय', end: '।',
        },
        gujarati: {
            cover: (name, head) => `${name} રાશિ, ${head}.`,
            stars: n => `આજનો દિવસ પાંચમાંથી ${n} તારાનો છે.`,
            meter: (l, c, h) => `પ્રેમમાં ${l}, કામકાજમાં ${c} અને સ્વાસ્થ્યમાં ${h} ગુણ.`,
            lucky: (n, col) => `આજનો શુભ અંક ${n} અને શુભ રંગ ${col}.`,
            doL: 'આ કરો', dontL: 'આ ન કરો', upayL: 'ઉપાય', end: '.',
        },
        hinglish: {
            cover: (name, head) => `${name} rashi, ${head}.`,
            stars: n => `Aaj ka din paanch mein se ${n} sitaron wala hai.`,
            meter: (l, c, h) => `Prem mein ${l}, kaamkaaj mein ${c} aur swasthya mein ${h} ank.`,
            lucky: (n, col) => `Aaj ka shubh ank ${n} aur shubh rang ${col}.`,
            doL: 'Ye karein', dontL: 'Ye na karein', upayL: 'Upay', end: '.',
        },
    };
    /** Emoji / chinh hata kar bolne layak (TTS "red heart" na bole). */
    const speakable = v => str(v).replace(/[\p{Extended_Pictographic}\u{FE0F}\u{200D}👇]/gu, '').replace(/[:：]\s*$/, '').replace(/\s+/g, ' ').trim();
    const endWith = (s, e) => (s === '' || /[.।!?]$/.test(s) ? s : s + e);
    /**
     * Awaaz ke tukde — timeline ke drishyon ke kram me: cover, stars, pred, meter, lucky, (do), (upay), cta.
     * Server inhi ko jod kar ek WAV banata hai aur har tukde ka shuru (starts) lautata hai.
     */
    function voiceSegments(item, info) {
        const S = SAY[info.lang] || SAY.hindi, W = NUMW[info.lang] || NUMW.hindi;
        const word = n => { const k = parseInt(n, 10); return String(k) === str(n) && k >= 0 && k <= 10 ? W[k] : str(n); };
        const out = [];
        out.push({ scene: 'cover', text: S.cover(info.name, speakable(info.head)) });
        const n = clamp(parseInt(info.rating, 10) || 3, 1, 5);
        out.push({ scene: 'stars', text: [S.stars(word(n)), endWith(speakable(info.moon), S.end)].filter(Boolean).join(' ') });
        out.push({ scene: 'pred', text: endWith(speakable(item.prediction), S.end) });
        const sc = info.scores || {};
        out.push({ scene: 'meter', text: S.meter(word(Math.round((sc.love || 0) / 10)), word(Math.round((sc.career || 0) / 10)), word(Math.round((sc.health || 0) / 10))) });
        out.push({ scene: 'lucky', text: S.lucky(word(item.lucky_number), speakable(item.lucky_color) || '—') });
        if (str(item.do) || str(item.dont)) {
            out.push({ scene: 'do', text: [str(item.do) ? `${S.doL} — ${endWith(speakable(item.do), S.end)}` : '', str(item.dont) ? `${S.dontL} — ${endWith(speakable(item.dont), S.end)}` : ''].filter(Boolean).join(' ') });
        }
        if (str(item.upay)) {
            const dv = info.devta && str(info.devta.line) ? endWith(speakable(info.devta.line), S.end) + ' ' : '';
            out.push({ scene: 'upay', text: `${dv}${S.upayL} — ${endWith(speakable(item.upay), S.end)}`, lead: dv });
        }
        out.push({ scene: 'cta', text: endWith(speakable(info.cta), S.end) });
        return out;
    }

    function timeline(item, info, voice = null) {
        const tl = { coverEnd: 2.4 };
        let t = tl.coverEnd;
        const add = (key, d) => { tl[key] = t; t += d; };
        add('starsAt', info.moon ? 2.4 : 1.8);
        add('predAt', readTime(item.prediction, 3.4, 9.5));
        add('meterAt', 3.4);
        add('luckyAt', 2.6);
        tl.hasDo = !!(str(item.do) || str(item.dont));
        if (tl.hasDo) add('doAt', readTime(str(item.do) + ' ' + str(item.dont), 3.0, 6.5));
        tl.hasUpay = !!str(item.upay);
        if (tl.hasUpay) add('upayAt', readTime(item.upay, 2.8, 6.5));
        add('ctaAt', 2.6);
        tl.total = t + 0.2;
        // Drishya ki soochi [shuru, ant, naam] — progress ke bindu aur badlaav isi se
        const keys = [['starsAt', 'stars'], ['predAt', 'pred'], ['meterAt', 'meter'], ['luckyAt', 'lucky']]
            .concat(tl.hasDo ? [['doAt', 'do']] : []).concat(tl.hasUpay ? [['upayAt', 'upay']] : []).concat([['ctaAt', 'cta']]);

        // 🎙 Awaaz ho to har drishya usi ke tukde ke saath (thoda pehle aata hai), aakhir me 0.9 s thehrav
        const segs = voice ? voiceSegments(item, info) : null;
        if (segs && Array.isArray(voice.starts) && voice.starts.length === segs.length && voice.seconds > 0) {
            const lead = +voice.lead || 0, at = i => lead + (+voice.starts[i] || 0);
            tl.voiced = true;
            tl.coverEnd = Math.max(1.8, at(1) - 0.15);
            keys.forEach(([k], i) => { tl[k] = Math.max(i ? tl[keys[i - 1][0]] + 1.2 : tl.coverEnd, at(i + 1) - 0.15); });
            tl.total = Math.max(tl.ctaAt + 2.2, lead + voice.seconds + 0.9);
            // Munh kab hile: har tukde ke shuru se agle tukde se thoda pehle tak
            tl.talk = segs.map((_, i) => [at(i), (i + 1 < segs.length ? at(i + 1) : lead + voice.seconds) - 0.3]);
            tl.upayLead = (segs.find(x => x.scene === 'upay') || {}).lead || '';
        }
        tl.scenes = keys.map(([k, name], i, all) => ({ name, at: tl[k], end: i + 1 < all.length ? tl[all[i + 1][0]] : tl.total }));
        return tl;
    }

    /** Sound ke samay — server isi se pop / whoosh / ding jodta hai. */
    function cues(tl) {
        const pops = [], whooshes = [Math.max(0, tl.coverEnd - 0.35)];
        tl.scenes.forEach(s => { if (s.name !== 'stars') whooshes.push(s.at); });
        [0, 1, 2].forEach(i => pops.push(tl.meterAt + 0.5 + i * 0.45));
        pops.push(tl.luckyAt + 1.0);
        return { duration: tl.total, pops: pops.slice(0, 8), whooshes: whooshes.slice(0, 6), ding: tl.starsAt + 0.9 };
    }

    // =====================================================================
    //  Background: aasmaan + ghoomta rashi-chakra + tattva ke kan
    // =====================================================================
    function background(ctx, info, t) {
        const [c1, c2, c3] = info.sky;
        const g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, c1); g.addColorStop(0.55, c2); g.addColorStop(1, c3);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

        // Taare
        PTS.slice(0, 40).forEach(p => {
            ctx.globalAlpha = 0.2 + 0.6 * Math.abs(Math.sin(t * (0.8 + p.v) + p.p));
            ctx.fillStyle = '#ffffff'; ctx.beginPath(); ctx.arc(p.x * W, p.y * H, 1.3 + p.s * 2.4, 0, TAU); ctx.fill();
        });
        ctx.globalAlpha = 1;

        // Tattva ke kan
        const el = info.idx % 4;
        if (el === 0) {          // 🔥 chingariyan upar uthti hain
            glow(ctx, 540, H + 120, 900, '#f97316', 0.32);
            PTS.forEach((p, i) => {
                const ph = (t * 0.09 * p.v + p.y) % 1, y = H - ph * (H + 100), x = p.x * W + Math.sin(t * 1.4 + p.p) * 30;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.8;
                ctx.fillStyle = i % 3 ? '#fb923c' : '#fde68a'; ctx.beginPath(); ctx.arc(x, y, 2 + p.s * 4.5, 0, TAU); ctx.fill();
            });
        } else if (el === 1) {   // 🌿 patte dheere girte hain
            PTS.slice(0, 22).forEach((p, i) => {
                const ph = (t * 0.05 * p.v + p.y) % 1, y = -60 + ph * (H + 120), x = p.x * W + Math.sin(t * 0.9 + p.p) * 60;
                ctx.save();
                ctx.globalAlpha = 0.55; ctx.translate(x, y); ctx.rotate(t * 0.8 * (i % 2 ? 1 : -1) + p.p);
                ctx.fillStyle = i % 3 ? '#86efac' : '#facc15';
                ctx.beginPath(); ctx.ellipse(0, 0, 9 + p.s * 10, 4 + p.s * 4, 0, 0, TAU); ctx.fill();
                ctx.restore();
            });
        } else if (el === 2) {   // 🌬 hawa ki lakeerein
            ctx.lineCap = 'round';
            PTS.slice(0, 18).forEach(p => {
                const ph = (t * 0.12 * p.v + p.x) % 1, x = -300 + ph * (W + 600), y = p.y * H;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.35;
                ctx.strokeStyle = '#e0f2fe'; ctx.lineWidth = 3 + p.s * 3;
                ctx.beginPath(); ctx.moveTo(x, y); ctx.quadraticCurveTo(x + 90, y - 18, x + 200 + p.s * 120, y); ctx.stroke();
            });
        } else {                 // 💧 bulbule + neeche lehrein
            PTS.slice(0, 26).forEach(p => {
                const ph = (t * 0.06 * p.v + p.y) % 1, y = H + 40 - ph * (H + 80), x = p.x * W + Math.sin(t * 1.2 + p.p) * 22;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.5;
                ctx.strokeStyle = '#a5f3fc'; ctx.lineWidth = 2.5;
                ctx.beginPath(); ctx.arc(x, y, 5 + p.s * 12, 0, TAU); ctx.stroke();
            });
        }
        ctx.globalAlpha = 1;

        // 🏔 Neeche tattva ka drishya, 3 parten (parallax): 🔥 pahaad · 🌿 jungle · 🌬 baadal · 💧 lehrein
        const PX = window.ReelParallax;
        if (PX) {
            const dark = '#04050d', base = el === 3 ? '#1e6f9f' : c3;
            PX.scene(ctx, t, {
                kind: ['mountains', 'forest', 'clouds', 'waves'][el], top: el === 3 ? 1500 : 1440, gap: el === 3 ? 95 : 115,
                colors: [PX.mix(base, dark, 0.3), PX.mix(base, dark, 0.55), PX.mix(base, dark, 0.8)],
                mist: PX.mix(c2, '#ffffff', 0.35), speed: 0.8, seed: info.idx + 1, alpha: el === 2 ? 0.9 : 1,
            });
        }
    }

    /** Ghoomta rashi-chakra (12 chinh); is rashi ka chinh chamakta hai. */
    function wheel(ctx, info, cx, cy, R, t, a) {
        if (a <= 0.01) return;
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.translate(cx, cy); ctx.rotate(t * 0.12);
        ctx.strokeStyle = rgba(info.accent, 0.35); ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(0, 0, R, 0, TAU); ctx.stroke();
        ctx.beginPath(); ctx.arc(0, 0, R * 0.78, 0, TAU); ctx.stroke();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        for (let i = 0; i < 12; i++) {
            const ang = i * TAU / 12 - Math.PI / 2;
            ctx.strokeStyle = rgba(info.accent, 0.22); ctx.lineWidth = 2;
            ctx.beginPath(); ctx.moveTo(Math.cos(ang + Math.PI / 12) * R * 0.78, Math.sin(ang + Math.PI / 12) * R * 0.78); ctx.lineTo(Math.cos(ang + Math.PI / 12) * R, Math.sin(ang + Math.PI / 12) * R); ctx.stroke();
            const on = i === info.idx;
            ctx.save();
            ctx.translate(Math.cos(ang) * R * 0.89, Math.sin(ang) * R * 0.89); ctx.rotate(-t * 0.12);
            ctx.font = `${on ? 'bold ' : ''}${R * (on ? 0.15 : 0.11)}px "Segoe UI Symbol", sans-serif`;
            ctx.fillStyle = on ? info.accent : 'rgba(255,255,255,0.45)';
            ctx.fillText(SYMBOLS[i], 0, 0);
            ctx.restore();
        }
        ctx.restore();
    }

    /** Sunehra medal par rashi chinh. */
    function medal(ctx, info, cx, cy, r, t) {
        glow(ctx, cx, cy, r * 2.1, info.accent, 0.35);
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(t * 0.4);
        ctx.fillStyle = rgba(info.accent, 0.16);
        for (let k = 0; k < 16; k++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(-r * 0.12, -r * 1.05); ctx.lineTo(0, -r * 1.55); ctx.lineTo(r * 0.12, -r * 1.05); ctx.closePath(); ctx.fill(); }
        ctx.restore();
        const g = ctx.createRadialGradient(cx - r * 0.3, cy - r * 0.35, r * 0.1, cx, cy, r);
        g.addColorStop(0, '#fff7d6'); g.addColorStop(0.55, info.accent); g.addColorStop(1, rgba(info.accent, 0.75));
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, r, 0, TAU); ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.75)'; ctx.lineWidth = r * 0.05; ctx.stroke();
        ctx.strokeStyle = 'rgba(0,0,0,0.25)'; ctx.lineWidth = r * 0.025; ctx.beginPath(); ctx.arc(cx, cy, r * 0.84, 0, TAU); ctx.stroke();
        ctx.fillStyle = 'rgba(30,10,40,0.85)'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = `bold ${r * 1.05}px "Segoe UI Symbol", sans-serif`;
        ctx.fillText(SYMBOLS[info.idx], cx, cy + r * 0.06);
    }

    // =====================================================================
    //  Text helpers
    // =====================================================================
    /** Shabd-dar-shabd (bole jaane ki jagah chalta hua sunehra shabd). */
    function karaoke(ctx, text, cx, cy, maxW, maxH, size, t, s, e, accent) {
        const words = str(text).split(/\s+/).filter(Boolean);
        let fs = size, lines;
        for (;; fs -= 2) {
            ctx.font = K.font(fs);
            lines = []; let cur = [], w = 0; const sp = ctx.measureText(' ').width;
            words.forEach((wd, i) => {
                const ww = ctx.measureText(wd).width;
                if (cur.length && w + sp + ww > maxW) { lines.push({ idx: cur, w }); cur = []; w = 0; }
                w += (cur.length ? sp : 0) + ww; cur.push(i);
            });
            if (cur.length) lines.push({ idx: cur, w });
            if (lines.length * fs * 1.3 <= maxH || fs <= 30) break;
        }
        const tot = words.reduce((a, w) => a + w.length + 1, 0), f = clamp((t - s) / Math.max(0.5, e - s));
        let acc = 0, curIdx = t < s ? -1 : 0;
        words.forEach((w, i) => { if (acc / tot <= f) curIdx = i; acc += w.length + 1; });
        const lh = fs * 1.3, y0 = cy - ((lines.length - 1) * lh) / 2, sp = ctx.measureText(' ').width;
        ctx.save();
        ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        lines.forEach((ln, li) => {
            let x = cx - ln.w / 2;
            ln.idx.forEach(i => {
                ctx.globalAlpha = i <= curIdx ? 1 : 0.45;
                ctx.fillStyle = i === curIdx ? accent : '#ffffff';
                ctx.fillText(words[i], x, y0 + li * lh);
                x += ctx.measureText(words[i]).width + sp;
            });
        });
        ctx.restore();
    }
    /** Card; tail = { x0, x1, tx, ty } ho to upar ek nok (mascot ka bolta bubble). */
    function bubblePath(ctx, x, y, w, h, r, tail) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        if (tail) { ctx.lineTo(tail.x0, y); ctx.lineTo(tail.tx, tail.ty); ctx.lineTo(tail.x1, y); }
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }
    function card(ctx, info, x, y, w, h, a = 0.5, tail = null) {
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.4)'; ctx.shadowBlur = 30; ctx.shadowOffsetY = 10;
        bubblePath(ctx, x, y, w, h, 36, tail); ctx.fillStyle = `rgba(8,6,28,${a})`; ctx.fill();
        ctx.restore();
        bubblePath(ctx, x, y, w, h, 36, tail); ctx.strokeStyle = rgba(info.accent, 0.75); ctx.lineWidth = 4; ctx.lineJoin = 'round'; ctx.stroke();
    }
    function label(ctx, info, text, y) {
        ctx.save();
        ctx.font = K.font(40);
        const w = Math.min(860, ctx.measureText(text).width + 70);
        rr(ctx, 540 - w / 2, y - 36, w, 72, 36); ctx.fillStyle = info.accent; ctx.fill();
        ctx.fillStyle = '#1a0b2e'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, text, w - 40, 40, 24);
        ctx.fillText(text, 540, y + 2);
        ctx.restore();
    }

    // =====================================================================
    //  Drishya (scenes) — har ek ko k (shuru se second) aur d (lambai)
    // =====================================================================
    // Beech ka card: 1400 par khatam (neeche Reels ka caption); neeche wale hisse me text daayein 940 tak (button) — ReelSafe.ZONE
    const SC = { x: 60, y: 480, w: 960, h: 920 };
    const TXT_R = 940;
    const SCENES = {
        stars(ctx, item, info, k) {
            label(ctx, info, info.labels.day, SC.y + 150);
            const n = clamp(parseInt(info.rating, 10) || 3, 1, 5);
            for (let i = 0; i < 5; i++) {
                const p = easeBack((k - 0.3 - i * 0.16) / 0.4), on = i < n, x = 540 + (i - 2) * 160, y = SC.y + 400;
                if (on && p > 0.5) glow(ctx, x, y, 110, info.accent, 0.35 * p);
                ctx.save(); ctx.translate(x, y); ctx.scale(Math.max(0.01, p), Math.max(0.01, p));
                star5(ctx, 0, 0, 70, on ? info.accent : 'rgba(255,255,255,0.18)');
                ctx.restore();
            }
            ctx.save();
            ctx.globalAlpha = clamp((k - 1.2) / 0.4);
            ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = K.font(72); ctx.fillText(info.num(n) + ' / ' + info.num(5), 540, SC.y + 600);
            if (info.moon) {
                ctx.fillStyle = info.accent;
                K.fitDraw(ctx, info.moon, 540, SC.y + 790, { maxW: (TXT_R - 540) * 2, maxH: 130, size: 46, minSize: 28, lineHeight: 1.25 });
            }
            ctx.restore();
        },
        pred(ctx, item, info, k, d) {
            label(ctx, info, info.head, SC.y + 90);
            karaoke(ctx, item.prediction, 540, SC.y + SC.h / 2 + 50, (TXT_R - 540) * 2, SC.h - 260, 76, k, 0.2, d - 0.6, info.accent);
        },
        meter(ctx, item, info, k) {
            const rows = [['❤️', info.labels.love, info.scores.love, '#f472b6'], ['💼', info.labels.career, info.scores.career, '#60a5fa'], ['🩺', info.labels.health, info.scores.health, '#4ade80']];
            rows.forEach(([icon, name, pct, col], i) => {
                const y = SC.y + 160 + i * 280, p = easeOut((k - 0.4 - i * 0.45) / 0.9), a = clamp((k - 0.2 - i * 0.45) / 0.3);
                ctx.save();
                ctx.globalAlpha = a;
                ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
                ctx.font = '72px "Segoe UI Emoji", sans-serif'; ctx.fillText(icon, 120, y);
                ctx.fillStyle = '#ffffff'; ctx.font = K.font(52); ctx.fillText(String(name).replace(/:$/, ''), 220, y);
                ctx.textAlign = 'right'; ctx.fillStyle = col; ctx.font = K.font(56);
                ctx.fillText(info.num(Math.round((pct / 10) * p)) + '/' + info.num(10), TXT_R - 10, y);
                const bw = TXT_R - 10 - 120;
                rr(ctx, 120, y + 70, bw, 48, 24); ctx.fillStyle = 'rgba(255,255,255,0.14)'; ctx.fill();
                if (p > 0) {
                    const g = ctx.createLinearGradient(120, 0, 120 + bw, 0);
                    g.addColorStop(0, rgba(col, 0.6)); g.addColorStop(1, col);
                    rr(ctx, 120, y + 70, Math.max(48, bw * pct / 100 * p), 48, 24); ctx.fillStyle = g; ctx.fill();
                }
                ctx.restore();
            });
        },
        lucky(ctx, item, info, k) {
            // Shubh ank: ghoomte ank → ruk kar khulta hai
            const cx1 = 310, cx2 = 760, cy = SC.y + 430, settle = k >= 1.0;
            const pa = easeBack(k / 0.45), pb = easeBack((k - 0.25) / 0.45);
            ctx.save();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            if (pa > 0.01) {
                ctx.save(); ctx.translate(cx1, cy); ctx.scale(pa, pa);
                glow(ctx, 0, 0, 230, info.accent, 0.3);
                ctx.fillStyle = 'rgba(8,6,28,0.7)'; ctx.beginPath(); ctx.arc(0, 0, 165, 0, TAU); ctx.fill();
                ctx.strokeStyle = info.accent; ctx.lineWidth = 8; ctx.stroke();
                const real = str(item.lucky_number) || '—';
                const shown = settle ? info.num(real) : info.num(Math.floor((k * 23) % 9) + 1);
                ctx.fillStyle = settle ? info.accent : '#ffffff';
                ctx.font = K.font(settle ? 140 : 120);
                K.fitOneLine(ctx, shown, 280, settle ? 140 : 120, 50);
                ctx.fillText(shown, 0, 8);
                ctx.restore();
                ctx.fillStyle = '#ffffff'; ctx.font = K.font(46); ctx.fillText(info.labels.num, cx1, cy + 240);
            }
            if (pb > 0.01) {
                const hex = info.colorHex || info.accent, fill = clamp((k - 0.5) / 0.8);
                ctx.save(); ctx.translate(cx2, cy); ctx.scale(pb, pb);
                glow(ctx, 0, 0, 230, hex.length === 7 ? hex : info.accent, 0.3);
                ctx.fillStyle = 'rgba(8,6,28,0.7)'; ctx.beginPath(); ctx.arc(0, 0, 165, 0, TAU); ctx.fill();
                ctx.save(); ctx.beginPath(); ctx.arc(0, 0, 150, 0, TAU); ctx.clip();
                ctx.fillStyle = hex; ctx.fillRect(-150, 150 - 300 * easeOut(fill), 300, 300);
                ctx.restore();
                ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 8; ctx.beginPath(); ctx.arc(0, 0, 165, 0, TAU); ctx.stroke();
                ctx.restore();
                ctx.fillStyle = '#ffffff'; ctx.font = K.font(46); ctx.fillText(info.labels.color, cx2, cy + 240);
                ctx.fillStyle = info.accent;
                K.fitOneLine(ctx, str(item.lucky_color), (TXT_R - cx2) * 2, 48, 26);
                ctx.fillText(str(item.lucky_color), cx2, cy + 310);
            }
            ctx.restore();
        },
        do(ctx, item, info, k) {
            [[info.labels.do, item.do, '#22c55e'], [info.labels.dont, item.dont, '#ef4444']].forEach(([lab, text, col], i) => {
                if (!str(text)) return;
                const p = easeOut((k - 0.15 - i * 0.5) / 0.45), y = SC.y + 50 + i * 440;
                ctx.save();
                ctx.globalAlpha = p; ctx.translate((1 - p) * (i ? 260 : -260), 0);
                rr(ctx, 110, y, 860, 400, 30); ctx.fillStyle = rgba(col, 0.16); ctx.fill();
                ctx.strokeStyle = col; ctx.lineWidth = 5; ctx.stroke();
                ctx.fillStyle = col; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                K.fitOneLine(ctx, lab, 780, 50, 28); ctx.fillText(lab, 540, y + 64);
                ctx.fillStyle = '#ffffff';
                K.fitDraw(ctx, str(text), 540, y + 235, { maxW: (TXT_R - 540) * 2, maxH: 250, size: 60, minSize: 32, lineHeight: 1.28 });
                ctx.restore();
            });
        },
        upay(ctx, item, info, k, d, tl) {
            // 🙏 Din ke devta aashirvaad dete — bolne wali line ke baad upay ke shabd chalte hain
            const dv = info.devta, RD = window.ReelDeities;
            if (dv && RD && RD.ready(dv.key)) {
                const p = easeBack((k - 0.1) / 0.6), base = SC.y + 440;
                glow(ctx, 540, base - 190, 320, '#ffd875', 0.42 * clamp(p));
                ctx.save();
                ctx.translate(540, base); ctx.scale(Math.max(0.01, p), Math.max(0.01, p)); ctx.translate(-540, -base);
                RD.draw(ctx, dv.key, 540, base, 350, { t: k + 2, aura: true });
                ctx.restore();
                label(ctx, info, info.labels.upay, SC.y + 70);
                [390, 690].forEach((x, i) => {
                    const fl = 1 + 0.1 * Math.sin(k * 13 + i * 2);
                    glow(ctx, x, base - 30, 70, '#fbbf24', 0.5);
                    ctx.fillStyle = '#b45309'; ctx.beginPath(); ctx.ellipse(x, base - 6, 34, 12, 0, 0, Math.PI); ctx.fill();
                    ctx.save(); ctx.translate(x, base - 10); ctx.scale(1, fl);
                    ctx.fillStyle = '#fde68a'; ctx.beginPath(); ctx.moveTo(0, -38); ctx.quadraticCurveTo(14, -10, 0, 0); ctx.quadraticCurveTo(-14, -10, 0, -38); ctx.fill();
                    ctx.restore();
                });
                ctx.save();
                ctx.globalAlpha *= clamp((k - 0.4) / 0.4);
                ctx.fillStyle = info.accent; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                K.fitOneLine(ctx, str(dv.line), (TXT_R - 540) * 2, 42, 26); ctx.fillText(str(dv.line), 540, base + 46);
                ctx.restore();
                const lead = tl && tl.upayLead ? str(tl.upayLead).length / Math.max(1, str(tl.upayLead).length + str(item.upay).length + 6) : 0;
                const s0 = 0.3 + (d - 0.8) * lead;
                karaoke(ctx, item.upay, 540, SC.y + 720, (TXT_R - 540) * 2, 300, 62, k, s0, d - 0.5, info.accent);
                return;
            }
            label(ctx, info, info.labels.upay, SC.y + 100);
            // Diya
            const fx = 540, fy = SC.y + 300, fl = 1 + 0.08 * Math.sin(k * 12);
            glow(ctx, fx, fy - 40, 200, '#fbbf24', 0.45);
            ctx.fillStyle = '#b45309'; ctx.beginPath(); ctx.ellipse(fx, fy + 30, 110, 40, 0, 0, Math.PI); ctx.fill();
            ctx.fillStyle = '#f59e0b'; ctx.beginPath(); ctx.ellipse(fx, fy + 30, 110, 22, 0, 0, TAU); ctx.fill();
            ctx.save(); ctx.translate(fx, fy + 10); ctx.scale(1, fl);
            ctx.fillStyle = '#fde68a'; ctx.beginPath(); ctx.moveTo(0, -110); ctx.quadraticCurveTo(44, -30, 0, 0); ctx.quadraticCurveTo(-44, -30, 0, -110); ctx.fill();
            ctx.fillStyle = '#fb923c'; ctx.beginPath(); ctx.moveTo(0, -70); ctx.quadraticCurveTo(22, -20, 0, 0); ctx.quadraticCurveTo(-22, -20, 0, -70); ctx.fill();
            ctx.restore();
            karaoke(ctx, item.upay, 540, SC.y + 650, (TXT_R - 540) * 2, 400, 64, k, 0.3, d - 0.5, info.accent);
        },
        cta(ctx, item, info, k) {
            const p = easeBack(k / 0.5);
            ctx.save();
            ctx.translate(540, SC.y + 360); ctx.scale(p, p);
            ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center';
            K.fitDraw(ctx, info.cta, 0, 0, { maxW: SC.w - 100, maxH: 340, size: 84, minSize: 40, lineHeight: 1.25 });
            ctx.restore();
            const ay = SC.y + 640 + Math.abs(Math.sin(k * 5)) * 22;
            ctx.strokeStyle = info.accent; ctx.lineWidth = 14; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(540, ay - 50); ctx.lineTo(540, ay + 40); ctx.moveTo(500, ay); ctx.lineTo(540, ay + 40); ctx.lineTo(580, ay); ctx.stroke();
            ctx.save();
            ctx.globalAlpha = clamp((k - 0.6) / 0.4); ctx.fillStyle = info.accent; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            K.fitOneLine(ctx, info.follow, (TXT_R - 540) * 2, 46, 26); ctx.fillText(info.follow, 540, SC.y + 840);
            ctx.restore();
        },
    };

    // =====================================================================
    //  🐏 Mascot: cover par poora → header me gol avatar (bolta, palak, chehra = din)
    // =====================================================================
    const AV = { x: 180, y: 330, r: 112 };           // header ka avatar (purane medal ki jagah)
    const COVER_FEET = 1085, COVER_H = 640;
    /** Is pal mascot ka haal: mood (rating), bolna (awaaz ke waqt), taare wali aankhen, sir hilana, haath hilana. */
    function mascotState(item, info, tl, t) {
        const mood = clamp(parseInt(info.rating, 10) || 3, 1, 5);
        const sc = (tl.scenes || []).find(x => t >= x.at && t < x.end), k = sc ? t - sc.at : 0;
        let talk = null;
        (tl.talk || []).some(([a, b]) => {
            if (t < a || t > b) return false;
            talk = Math.sin(t * 3.1 + info.idx) > -0.55 ? 0.25 + 0.75 * Math.abs(Math.sin(t * 10.5 + info.idx)) : 0.08;
            return true;
        });
        return {
            t, mood, talk,
            star: !!sc && sc.name === 'stars' && mood >= 5 && k > 0.8 && k < 2.8,
            shake: sc && sc.name === 'do' && str(item.dont) && k > 0.75 && k < 1.6 ? Math.sin((k - 0.75) * 18) * 0.14 * (1 - (k - 0.75) / 0.85) : 0,
            wave: t < tl.coverEnd - 0.7 || (!!sc && sc.name === 'cta'),
        };
    }
    function mascotLayer(ctx, item, info, tl, t, m) {
        const R = window.RashiMascots, [hx, hy, hr] = R.HEAD[info.idx];
        const s0 = COVER_H / 600, s1 = AV.r * 1.08 / hr;
        const s = lerp(s0, s1, m);
        const fx = lerp(540, AV.x - hx * s1, m), fy = lerp(COVER_FEET, AV.y + 6 - hy * s1, m);
        const cx = lerp(540 + hx * s0, AV.x, m), cy = lerp(COVER_FEET + hy * s0, AV.y, m), cr = lerp(1100, AV.r, Math.sqrt(m));
        if (m > 0.01) {
            ctx.save();
            ctx.globalAlpha *= m;
            glow(ctx, cx, cy, cr * 1.5, info.accent, 0.3);
            const g = ctx.createLinearGradient(0, cy - cr, 0, cy + cr);
            g.addColorStop(0, rgba(info.sky[1], 0.95)); g.addColorStop(1, rgba(info.sky[2], 0.95));
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, cr, 0, TAU); ctx.fill();
            ctx.restore();
        }
        ctx.save();
        ctx.beginPath(); ctx.arc(cx, cy, cr, 0, TAU); ctx.clip();
        R.draw(ctx, info.idx, fx, fy, 600 * s, mascotState(item, info, tl, t));
        ctx.restore();
        if (m > 0.01) {
            ctx.save();
            ctx.globalAlpha *= m;
            ctx.strokeStyle = info.accent; ctx.lineWidth = 7;
            ctx.beginPath(); ctx.arc(cx, cy, cr, 0, TAU); ctx.stroke();
            // Rashi chinh ka chhota sikka (kone me)
            const bx = cx + cr * 0.74, by = cy + cr * 0.74, br = 34;
            ctx.fillStyle = info.accent; ctx.beginPath(); ctx.arc(bx, by, br, 0, TAU); ctx.fill();
            ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 4; ctx.stroke();
            ctx.fillStyle = 'rgba(30,10,40,0.9)'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = `bold ${br * 1.15}px "Segoe UI Symbol", sans-serif`; ctx.fillText(SYMBOLS[info.idx], bx, by + 2);
            ctx.restore();
        }
    }

    // =====================================================================
    //  Ek frame
    // =====================================================================
    function frame(ctx, item, info, tl, t) {
        const m = easeOut((t - (tl.coverEnd - 0.5)) / 0.6);       // 0 = cover, 1 = drishya wala layout
        background(ctx, info, t);

        // Cover → upar ka header: chakra chhota ho kar baayein upar; beech me mascot (na ho to purana medal)
        const mx = lerp(540, 180, m), my = lerp(705, 330, m), mr = lerp(210, AV.r, m);
        wheel(ctx, info, mx, my, mr * lerp(1.9, 1.6, m), t, lerp(1, 0.75, m));   // cover par chakra tareekh (268) aur naam (1235) ke beech
        if (window.RashiMascots) mascotLayer(ctx, item, info, tl, t, m);
        else medal(ctx, info, mx, my, mr, t);

        // Naam + akshar + tareekh
        ctx.save();
        ctx.textBaseline = 'middle';
        const nameX = lerp(540, 610, m), align = m > 0.5 ? 'left' : 'center';
        ctx.textAlign = 'center';
        if (m < 0.5) {
            ctx.globalAlpha = 1 - m * 2;
            // Upar 160px Reels ka "Reels" / camera — sheershak usse neeche
            ctx.fillStyle = info.accent; ctx.font = K.font(56); ctx.fillText(info.head, 540, 205);
            ctx.fillStyle = 'rgba(255,255,255,0.85)'; ctx.font = K.font(42); ctx.fillText(info.date, 540, 268);
            ctx.lineJoin = 'round'; ctx.strokeStyle = 'rgba(0,0,0,0.45)'; ctx.lineWidth = 14; ctx.font = K.font(150);
            ctx.strokeText(info.name, 540, 1235); ctx.fillStyle = '#ffffff'; ctx.fillText(info.name, 540, 1235);
            ctx.fillStyle = info.accent;
            K.fitOneLine(ctx, info.letters, 820, 46, 26); ctx.fillText(info.letters, 540, 1338);
            // Cover par aaj ke sitare bhi (pehla frame hi poora cover lage)
            const n = clamp(parseInt(info.rating, 10) || 3, 1, 5);
            for (let i = 0; i < 5; i++) star5(ctx, 540 + (i - 2) * 96, 1408, 38, i < n ? info.accent : 'rgba(255,255,255,0.2)');
        } else {
            ctx.globalAlpha = (m - 0.5) * 2; ctx.textAlign = align;
            ctx.fillStyle = '#ffffff'; ctx.font = K.font(96); ctx.fillText(info.name, 370, 280);
            ctx.fillStyle = info.accent; K.fitOneLine(ctx, info.head, 640, 40, 24); ctx.fillText(info.head, 372, 375);
            ctx.fillStyle = 'rgba(255,255,255,0.8)'; K.fitOneLine(ctx, info.date, 640, 34, 20, 'normal'); ctx.fillText(info.date, 372, 430);
        }
        ctx.restore();

        // Drishya
        if (m > 0.01) {
            ctx.save();
            ctx.globalAlpha = m;
            card(ctx, info, SC.x, SC.y, SC.w, SC.h, 0.5, window.RashiMascots ? { x0: AV.x - 40, x1: AV.x + 52, tx: AV.x + 8, ty: AV.y + AV.r + 8 } : null);
            ctx.restore();
            tl.scenes.forEach(s => {
                if (t < s.at || t >= s.end + 0.001) return;
                const k = t - s.at, d = s.end - s.at, inA = clamp(k / 0.35), outA = s.name === 'cta' ? 1 : 1 - clamp((k - (d - 0.3)) / 0.3);
                ctx.save();
                ctx.globalAlpha = Math.min(inA, outA) * m;
                ctx.translate(0, (1 - easeOut(inA)) * 50 - easeIn(1 - outA) * 40);
                SCENES[s.name](ctx, item, info, k, d, tl);
                ctx.restore();
            });
            // Progress bindu
            const n = tl.scenes.length;
            tl.scenes.forEach((s, i) => {
                const on = t >= s.at, x = 540 + (i - (n - 1) / 2) * 46;
                ctx.globalAlpha = m;
                ctx.fillStyle = on ? info.accent : 'rgba(255,255,255,0.3)';
                ctx.beginPath(); ctx.arc(x, SC.y + SC.h + 26, on ? 11 : 8, 0, TAU); ctx.fill();
            });
            ctx.globalAlpha = 1;
        }

        // Chhoti soochna (jyotish = anumaan) — 1480 se upar, warna Reels ka caption dhak leta hai
        ctx.save();
        ctx.globalAlpha = 0.6; ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitDraw(ctx, info.note, 540, 1460, { maxW: 820, maxH: 30, size: 22, minSize: 15, lineHeight: 1.2, weight: 'normal' });
        ctx.restore();

        // ✨ Cover → drishya, meter aur aakhri "comment karo" par transition — har rashi / din ka alag (ReelFx.pick)
        window.ReelFx?.at(ctx, t, [tl.coverEnd - 0.2, tl.meterAt, tl.ctaAt], window.ReelFx.pick(info.name + info.date), { color: info.accent });
    }

    return { timeline, cues, frame, voiceSegments };
})();
</script>
