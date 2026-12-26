{{--
    🎬 RashifalVideoHindi — roz ka rashi video, sirf HINDI ke liye (9:16, 1080×1920, awaaz ke saath ~35–45 sec).
    Gujarati wala engine (rashifal/_video_engine → RashifalVideo) jaisa tha waisa hi hai; bhasha Hindi ho to page ye engine leta hai.

    Animation Long Rashifal wali (rashifal/_long_engine ka `kit`): 11 rang ke theme · 7 background · 5 transition ·
    6 hook ke drishya · Pandit ji ke pose · bade chitra (Rashi Yog / Khaas Din / kundli) · bolta mascot.
    Design tareekh + rashi se tay hota hai (serial → LongRashifal.design) — random nahi, isliye preview = video,
    ek din ke 12 video aapas me alag aur agle din phir alag.

    Content bhi alag: har drishya (beat) = ek line, wahi screen par aur wahi awaaz me —
        hook → [Chandra kahan · kaam / paisa / prem / sehat me se 3 · saavdhani] (kram har video ka alag) → shubh rang + ank → upay → ant.
    AI ke Hindi-only field: hook, grah, money, warning — alag chhoti call se (ViralStudioAiService::addHindiVideoLines).
    Ye na hon (purana item, ya wo call fail) to hook = `short`, saavdhani = `dont`, aur jo line nahi hai wo drishya nahi banta.

    Interface wahi jo RashifalVideo ka (page ko farq nahi padta):
        timeline(item, info, voice?) · frame(ctx, item, info, tl, t) · cues(tl) · voiceSegments(item, info)
    + load() → Pandit ke pose / kirdaar (encode se pehle zaroor) · look(tl) → theme ka naam (VideoTraits).
    info me page se: idx, name, date, dateIso, rating, num(), colorHex, cta, follow, note, devta, mascotStyle, panchang { chandra, planets, shubh, tithi }.

    Zaroorat: CanvasKit, ReelSafe, ReelParallax, ReelDeities, RashiMascots, WeekRashifalVideo, RashiYogEngine, KhaasDinEngine,
    KundliEngine, VarshphalSeriesEngine, LongRashifal — sab pehle load hon. Text ReelSafe.ZONE ke andar (upar 160, neeche 1480, neeche-daayein 950).
--}}
<script>
window.RashifalVideoHindi = (function () {
    const K = window.CanvasKit, LR = window.LongRashifal, k = LR && LR.kit, PX = window.ReelParallax;
    if (!K || !k || !PX || !window.RashiMascots) return undefined;                   // page purane engine par chalega
    const W = 1080, H = 1920, TAU = Math.PI * 2;
    const RY = () => window.RashiYogEngine.art, KD = () => window.KhaasDinEngine.art, VS = () => window.VarshphalSeriesEngine.art, WK = () => window.WeekRashifalVideo.art;

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, p) => a + (b - a) * p;
    const seg = (t, a, b) => clamp((t - a) / (b - a));
    const out = p => 1 - Math.pow(1 - clamp(p), 3);
    const inOut = p => { p = clamp(p); return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    const back = p => { p = clamp(p) - 1; return 1 + 2.70158 * p * p * p + 1.70158 * p * p; };
    const hash = i => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };
    const rgba = (hex, a) => PX.rgba(hex, a), mix = (a, b, q) => PX.mix(a, b, q);
    const str = v => K.str(v).replace(/\s+/g, ' ').trim();
    const TT = { ...k.T({ lang: 'hindi' }) };                                        // Long wale Hindi shabd (sec, names, color, num, shubh…)

    // ---------------- kram-ank: tareekh + rashi → design (PHP: ViralStudioAiService::rashiVideoSerial — dono ek jaise rahein) ----------------
    const EPOCH = Date.UTC(2026, 0, 1);
    function serial(dateIso, idx) {
        const [y, m, d] = String(dateIso || '').split('-').map(Number), days = Math.round((Date.UTC(y, (m || 1) - 1, d || 1) - EPOCH) / 864e5);
        return Math.max(0, Number.isFinite(days) ? days : 0) * 12 + (parseInt(idx, 10) || 0);
    }

    // ---------------- SCRIPT: item → beats [{ key, text (screen), say (awaaz) }] ----------------
    const SAYL = { career: 'कामकाज', money: 'पैसा', love: 'प्रेम', health: 'सेहत', warning: 'सावधानी', upay: 'उपाय' };
    const NUMW = ['शून्य', 'एक', 'दो', 'तीन', 'चार', 'पाँच', 'छह', 'सात', 'आठ', 'नौ', 'दस'];
    // Beech ke drishyon ka kram — har video me agla (Long ke ORDERS jaisa)
    const ORDERS = [
        ['grah', 'career', 'money', 'love', 'health', 'warning'],
        ['love', 'grah', 'money', 'career', 'warning', 'health'],
        ['grah', 'money', 'career', 'warning', 'love', 'health'],
        ['warning', 'grah', 'career', 'love', 'money', 'health'],
        ['grah', 'love', 'health', 'career', 'money', 'warning'],
        ['career', 'money', 'grah', 'warning', 'love', 'health'],
        ['love', 'grah', 'health', 'money', 'career', 'warning'],
    ];
    /** Emoji / chinh hata kar bolne layak (TTS "red heart" na bole). */
    const speak = v => str(v).replace(/[\p{Extended_Pictographic}\u{FE0F}\u{200D}]/gu, '').replace(/[:：]\s*$/, '').replace(/\s+/g, ' ').trim();
    const endWith = s => (s === '' || /[.।!?]$/.test(s) ? s : s + '।');
    const firstSentence = v => (str(v).split(/(?<=[।.!?])\s+/)[0] || '').trim();

    function script(item, info, n) {
        const name = str(info.name), has = f => !!str(item[f]);
        const hook = str(item.hook) || str(item.short) || firstSentence(item.prediction) || `${name} ${TT.rashi}`;
        const beats = [{ key: 'hook', text: hook, say: endWith(hook.includes(name) ? speak(hook) : `${name} ${TT.rashi} — ${speak(hook)}`) }];
        // 4 me se 3 kshetra (video ~40 sec rahe) — kaunsa chhootega ye har rashi / din alag
        let areas = ['career', 'money', 'love', 'health'].filter(has);
        if (areas.length > 3) { const drop = ['health', 'love', 'career', 'money'][(n + Math.floor(n / 12)) % 4]; areas = areas.filter(a => a !== drop); }
        const warn = str(item.warning) || str(item.dont);
        ORDERS[n % ORDERS.length].forEach(key => {
            if (key === 'grah') { if (has('grah')) beats.push({ key, text: str(item.grah), say: endWith(speak(item.grah)) }); }
            else if (key === 'warning') { if (warn) beats.push({ key, text: warn, say: `${SAYL.warning} — ${endWith(speak(warn))}` }); }
            else if (areas.includes(key)) beats.push({ key, text: str(item[key]), say: `${SAYL[key]} — ${endWith(speak(item[key]))}` });
        });
        if (has('lucky_number') || has('lucky_color')) {
            const num = str(item.lucky_number), q = parseInt(num, 10), word = String(q) === num && q >= 0 && q <= 10 ? NUMW[q] : num;
            beats.push({ key: 'lucky', text: `${TT.color}: ${str(item.lucky_color) || '—'} · ${TT.num}: ${num || '—'}`, say: `आज का शुभ रंग ${speak(item.lucky_color) || '—'} और शुभ अंक ${word || '—'}।` });
        }
        if (has('upay')) beats.push({ key: 'upay', text: str(item.upay), say: `${SAYL.upay} — ${endWith(speak(item.upay))}` });
        const cta = str(info.cta) || `${TT.comment}`;
        beats.push({ key: 'outro', text: cta, say: endWith(speak(cta)) });
        return beats;
    }
    function voiceSegments(item, info) {
        return script(item, info, serial(info.dateIso, info.idx)).map(b => ({ scene: b.key, text: b.say }));
    }

    /** Long ke chitra / kirdaar ko jo `it` chahiye (rashi, facts, script) — roz ke item + panchang se. */
    function makeIt(item, info, n, D) {
        const P = info.panchang || {}, idx = parseInt(info.idx, 10) || 0, moon = Number.isInteger(P.chandra) ? P.chandra : idx;
        const hex = /^#[0-9a-f]{6}$/i.test(String(info.colorHex || '')) ? info.colorHex : D.ac, num = str(item.lucky_number);
        return {
            rashi: idx, lang: 'hindi', date: info.dateIso, n,
            facts: {
                moon, moon_name: TT.names[moon], moon_house: (moon - idx + 12) % 12 + 1, hasMoon: Number.isInteger(P.chandra),
                planets: P.planets && !Array.isArray(P.planets) ? P.planets : {}, shubh: P.shubh || null, rahu: P.rahu || null, tithi: str(P.tithi),
                kit: { devta: (info.devta && info.devta.key) || 'vishnu', mukhi: 5, mantra: '' },
            },
            script: { rating: clamp(parseInt(info.rating, 10) || 3, 1, 5), lucky: { color: str(item.lucky_color), number: num ? (typeof info.num === 'function' ? info.num(num) : num) : '—', hex } },
        };
    }

    // ---------------- YOJANA: kaunsa beat kaise dikhega (drishya + chitra) ----------------
    // Kaam / paisa / prem / sehat ke 3 drishya — teeno alag andaaz me (card = chitra + dabba, full = poori screen, pandit, mascot)
    const AREA_VIEWS = [['card', 'mascot', 'full'], ['full', 'card', 'pandit'], ['mascot', 'full', 'card'], ['card', 'pandit', 'full'], ['pandit', 'card', 'mascot']];
    function plan(beats, D, it) {
        const used = new Set(), f = it.facts; let who = 0, area = 0;
        const pick = list => { const r = list.map((_, q) => list[(q + D.art) % list.length]); return r.find(a => !used.has(a)) || r[0]; };
        return beats.map((b, i) => {
            if (b.key === 'hook' || b.key === 'outro') return { view: b.key };
            if (b.key === 'lucky') return { view: 'lucky', art: 'color' };
            const flip = (i + (D.layout > 2 ? 1 : 0)) % 2 === 1;
            let art = null, view = 'card';
            // Line me ye shabd ho to wahi chitra (tulsi, diya, bill, phone, neend…)
            for (const [re, a, only] of k.WORDS) if ((only ? only === b.key : !['upay', 'grah'].includes(b.key)) && re.test(b.text) && !used.has(a)) { art = a; break; }
            if (b.key === 'grah') {
                art = pick([...(f.hasMoon ? ['wheel'] : []), ...(f.hasMoon && f.moon !== it.rashi ? ['guest'] : []), ...(Object.keys(f.planets).length ? ['planets'] : []),
                    ...(f.hasMoon && window.KundliEngine ? ['kundli'] : []), 'N:chandra']);
            } else if (b.key === 'upay') {
                art = art || pick(['U:diya', 'deity', 'mantra']); view = art === 'deity' ? 'full' : 'card';
            } else if (b.key === 'warning') {
                art = art || pick(k.ART.warning[(D.art + i) % k.ART.warning.length]);
                view = AREA_VIEWS[D.views % 5].includes('pandit') ? 'card' : 'pandit';      // Pandit ji har video me ek baar zaroor
            } else {
                const lists = k.ART[b.key] || k.ART.career;
                art = art || pick(lists[(D.art + i) % lists.length]); view = AREA_VIEWS[D.views % 5][area++ % 3];
            }
            used.add(art);
            if (view === 'pandit') who++;
            return { view, art, flip, who, poseKey: b.key };
        });
    }

    // ---------------- BACKGROUND (khada): Long ke 7 motif ----------------
    const STILL = {};
    function still(D) {
        if (STILL[D.n]) return STILL[D.n];
        const c = document.createElement('canvas'); c.width = W; c.height = H;
        const x = c.getContext('2d'), g = x.createLinearGradient(0, 0, 0, H);
        D.bg.forEach((b, i) => g.addColorStop(i / 2, b)); x.fillStyle = g; x.fillRect(0, 0, W, H);
        k.glow(x, 200, 430, 900, D.ac2, D.light ? .16 : .2); k.glow(x, 900, 1500, 900, D.ac, D.light ? .16 : .14);
        const line = D.light ? D.ac2 : D.ac;
        if (D.motif === 'jaali') {
            x.strokeStyle = rgba(line, .13); x.lineWidth = 3;
            for (let j = -1; j < 14; j++) for (let i = -1; i < 9; i++) { const px = i * 150 + (j % 2 ? 75 : 0), py = j * 150; x.beginPath(); for (let q = 0; q < 8; q++) { const a = q * TAU / 8; x.moveTo(px, py); x.quadraticCurveTo(px + Math.cos(a - .3) * 60, py + Math.sin(a - .3) * 60, px + Math.cos(a) * 88, py + Math.sin(a) * 88); } x.arc(px, py, 30, 0, TAU); x.stroke(); }
        } else if (D.motif === 'cosmos') {
            for (let i = 0; i < 170; i++) { x.fillStyle = rgba(D.light ? D.ac2 : '#ffffff', .1 + hash(i) * .35); const s = 1 + hash(i + 9) * 3; x.fillRect(hash(i + 3) * W, hash(i + 77) * H, s, s); }
        } else if (D.motif === 'clouds') {
            k.glow(x, 850, 420, 520, D.light ? '#ffffff' : D.ac, .5); x.fillStyle = rgba(D.light ? '#fff7d6' : D.ac, .8); x.beginPath(); x.arc(850, 420, 92, 0, TAU); x.fill();
        }
        if (Object.keys(STILL).length > 5) Object.keys(STILL).forEach(q => delete STILL[q]);
        return (STILL[D.n] = c);
    }
    const PARTS = ['spark', 'petal', 'twinkle', 'firefly', 'leaf', 'star', 'petal'];
    function background(ctx, it, D, t) {
        ctx.drawImage(still(D), 0, 0);
        const deep = D.light ? [mix(D.bg[2], '#ffffff', .25), D.bg[2], mix(D.bg[2], D.ac2, .3)] : [mix(D.bg[1], '#000000', .15), mix(D.bg[1], '#000000', .4), mix(D.bg[0], '#000000', .35)];
        const line = D.light ? D.ac2 : D.ac, scene = (kind, top, colors, lights = false, tt = t) => PX.scene(ctx, tt, { kind, top, gap: 84, colors, mist: null, lights, seed: D.n % 9 + 1, speed: .7 });
        if (D.motif === 'cosmos') k.zodiac(ctx, D, it, W / 2, 900, 600, t * .03, -1, .13);
        else if (D.motif === 'mandala') { VS().mandala(ctx, 30, 250, 470, 16, line, .2, t * .05); VS().mandala(ctx, W - 30, 1650, 520, 16, line, .2, -t * .04); }
        else if (D.motif === 'temple') { scene('temples', 1500, deep, true); for (let i = 0; i < 6; i++) VS().diya(ctx, 90 + i * 180, 1896, .6, t + i); }
        else if (D.motif === 'rays') {
            ctx.save(); ctx.translate(W / 2, H + 140); ctx.rotate(t * .025); ctx.fillStyle = rgba(line, .075);
            for (let i = 0; i < 22; i++) { ctx.rotate(TAU / 22); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-110, -2500); ctx.lineTo(110, -2500); ctx.fill(); } ctx.restore();
        }
        else if (D.motif === 'river') { scene('mountains', 1410, deep, false, t * .4); scene('waves', 1580, deep.map(c => mix(c, D.ac2, .22))); }
        else if (D.motif === 'clouds') scene('clouds', 1470, D.light ? ['#ffffff', '#f4fbff', '#e3f3ff'] : deep.map(c => mix(c, D.ac2, .16)));
        else for (let i = 0; i <= 19; i++) { const u = (i % 7) / 7, x = i * 57, y = 12 + Math.sin(u * Math.PI) * 44 + Math.sin(t * 1.3 + i * .4) * 4; VS().marigold(ctx, x, y, 21, i % 2 ? ['#f59e0b', '#fde68a'] : ['#ea580c', '#fdba74']); }   // jaali + jhoolta toran
        // udte kan + rashi ke tattva ka pattern (Rashi Yog se — 1080×1920 ke liye hi bane hain)
        ctx.save(); ctx.globalAlpha = D.light ? .8 : 1; RY().use(ctx, K.STACK, it.rashi, it.lang); RY().particles(PARTS[D.n % 7], t); ctx.restore();
        ctx.save(); ctx.globalAlpha = .55; RY().tattva(t); ctx.restore();
    }

    // ---------------- DABBA + CHIP ----------------
    function chip(ctx, D, key, x, y, lt, align = 'left') {
        const s = TT.sec[key]; if (!s) return;
        k.pill(ctx, D, s, x, y, 40, { align, p: seg(lt, .05, .5), bg: key === 'warning' ? '#dc2626' : D.ac, fg: key === 'warning' ? '#fff' : undefined, maxW: 620 });
    }
    /** Text ka dabba — 5 andaaz (D.layout): kinaari · lipta patra · upar patti · baayein rekha · genda wale kone */
    function box(ctx, D, x, y, w, h) {
        const L = D.layout;
        ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 36; ctx.shadowOffsetY = 12; k.rr(ctx, x, y, w, h, L === 1 ? 10 : 40, rgba(D.card, .95)); ctx.restore();
        if (L === 1) { k.rr(ctx, x - 14, y - 14, w + 28, 26, 13, D.ac); k.rr(ctx, x - 14, y + h - 12, w + 28, 26, 13, D.ac); }
        else if (L === 2) { ctx.save(); ctx.beginPath(); ctx.roundRect(x, y, w, h, 40); ctx.clip(); ctx.fillStyle = D.ac; ctx.fillRect(x, y, w, 16); ctx.restore(); }
        else if (L === 3) k.rr(ctx, x + 20, y + 28, 12, h - 56, 6, D.ac);
        else { ctx.strokeStyle = D.ac; ctx.lineWidth = 5; ctx.beginPath(); ctx.roundRect(x, y, w, h, 40); ctx.stroke(); if (L === 4) for (const [a, q] of [[x, y], [x + w, y], [x, y + h], [x + w, y + h]]) VS().marigold(ctx, a, q, 24, ['#f59e0b', '#fde68a']); }
    }

    // ---------------- DRISHYA ----------------
    // Stage: y 280 → 1400 (upar HUD, neeche progress). Jo text y ≥ 1050 par hai wo x ≤ 940 tak (Reels ke button).
    function viewCard(ctx, D, it, b, i, P, lt, dur, t) {
        const top = !P.flip, cy = top ? 615 : 1085, drift = 1 + .03 * lt / Math.max(4, dur);                // top = chitra upar, dabba neeche
        k.plate(ctx, D, W / 2, cy, 296, t, lt, P.art); k.drawArt(ctx, D, it, P.art, W / 2, cy, .78 * drift, lt, t);
        const ex = b.key === 'grah' && it.facts.tithi ? 58 : 0, tw = top ? 800 : 840, mh = ex ? 210 : 270;
        const f = k.fit(ctx, b.text, tw, mh, 72, 38, 1.3), h = f.h + 176 + ex, x = 70, w = 940, y = top ? 952 : 292, p = out(seg(lt, .05, .5));
        ctx.save(); ctx.globalAlpha *= clamp(p * 1.6); ctx.translate(0, (1 - p) * (top ? 110 : -110));
        if (D.layout === 4) { ctx.translate(W / 2, y + h / 2); ctx.rotate(-.012); ctx.translate(-W / 2, -y - h / 2); }
        box(ctx, D, x, y, w, h); chip(ctx, D, b.key, x + 54, y + 66, lt);
        k.kinetic(ctx, D, b.text, W / 2, y + 120 + f.h / 2, { maxW: tw, maxH: mh, size: 72, align: 'center', color: D.cardFg, lt: lt - .35 });
        if (ex) k.one(ctx, it.facts.tithi, W / 2, y + 120 + f.h + 30, 36, D.cardFg, { align: 'center', maxW: tw, a: seg(lt, .9, 1.4) * .85 });
        ctx.restore();
    }
    function viewFull(ctx, D, it, b, i, P, lt, dur, t) {                              // Khaas Din ka aasmaan poori screen par + bada chitra + neeche patti
        const p = out(seg(lt, 0, .5)), [p0, p1] = k.tone(D, P.art);
        ctx.save(); ctx.globalAlpha *= p; const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, p1); g.addColorStop(.45, p0); g.addColorStop(1, p1); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        ctx.save(); KD().use(ctx, D.neon, K.STACK); KD().sky(['rays', 'stars', 'mandala', 'waves'][(D.art + i) % 4], t); ctx.restore();
        VS().mandala(ctx, W / 2, 700, 480, 20, D.light ? '#ffe9b0' : D.ac, .3, t * .06);
        const z = 1.02 + .05 * lt / Math.max(4, dur); k.drawArt(ctx, D, it, P.art, W / 2, 700, z * 1.02, lt, t);
        ctx.restore();
        const f = k.fit(ctx, b.text, 780, 210, 64, 36, 1.3), w = Math.min(880, Math.max(520, f.w + 110)), hh = f.h + 64, cy = 1284, q = out(seg(lt, .2, .65)), x = W / 2 - w / 2, y0 = cy - hh / 2;   // fit = kinetic wala hi (lh 1.3)
        ctx.save(); ctx.globalAlpha *= clamp(q * 2); ctx.beginPath(); ctx.rect(W / 2 - (w + 80) * q / 2, y0 - 20, (w + 80) * q, hh + 40); ctx.clip();
        ctx.fillStyle = D.ac; ctx.beginPath(); ctx.moveTo(x - 34, y0); ctx.lineTo(x + w + 34, y0); ctx.lineTo(x + w, cy); ctx.lineTo(x + w + 34, y0 + hh); ctx.lineTo(x - 34, y0 + hh); ctx.lineTo(x, cy); ctx.fill();
        k.rr(ctx, x + 12, y0 + 8, w - 24, hh - 16, 14, D.card); ctx.restore();
        k.kinetic(ctx, D, b.text, W / 2, cy, { maxW: 780, maxH: 210, size: 64, align: 'center', color: D.cardFg, lt: lt - .5 });
        chip(ctx, D, b.key, W / 2, y0 - 50, lt, 'center');
    }
    /** Bolne wale ka gubbara (upar) — nok neeche tailX par */
    function quote(ctx, D, b, lt, tailX) {
        const x = 80, y = 292, w = 920, f = k.fit(ctx, b.text, w - 120, 270, 74, 38, 1.3), h = f.h + 176, p = back(seg(lt, .1, .5));
        ctx.save(); ctx.translate(tailX, y + h); ctx.scale(p, p); ctx.translate(-tailX, -y - h);
        ctx.fillStyle = rgba(D.card, .96); ctx.strokeStyle = D.ac; ctx.lineWidth = 6; ctx.beginPath(); ctx.roundRect(x, y, w, h, 44); ctx.fill(); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(tailX - 36, y + h - 4); ctx.lineTo(tailX, y + h + 56); ctx.lineTo(tailX + 36, y + h - 4); ctx.fill();
        ctx.beginPath(); ctx.moveTo(tailX - 36, y + h); ctx.lineTo(tailX, y + h + 56); ctx.lineTo(tailX + 36, y + h); ctx.stroke();
        chip(ctx, D, b.key, x + 54, y + 66, lt); k.kinetic(ctx, D, b.text, x + 60, y + 120 + f.h / 2, { maxW: w - 120, maxH: 270, size: 74, color: D.cardFg, lt: lt - .35 });
        ctx.restore();
    }
    function sideArt(ctx, D, it, P, x, lt, t) {                                       // bolne wale ke paas chhota chitra
        if (!P.art) return;
        ctx.save(); ctx.globalAlpha *= seg(lt, .6, 1); k.plate(ctx, { ...D, frame: 0 }, x, 1215, 112, t, lt - .6, P.art); k.drawArt(ctx, D, it, P.art, x, 1215, .27, lt - .6, t); ctx.restore();
    }
    const seated = id => (k.POSES[id] || {}).post === 'seated';
    /** Gubbare ki nok se zameen (1430) tak kitni jagah — bolne wala utna bada (chhoti line = bada kirdaar) */
    const room = (ctx, b) => 1430 - (292 + k.fit(ctx, b.text, 800, 270, 74, 38, 1.3).h + 176 + 56) + 30;
    function viewPandit(ctx, D, it, b, i, P, lt, dur, t, talk) {
        const left = !P.flip, px = left ? 400 : 680, id = k.poseOf(D, P.poseKey, P.who), r = room(ctx, b);
        k.pandit(ctx, D, id, px, 1430, seated(id) ? clamp(r - 40, 520, 660) : clamp(r, 600, 840), t, lt, talk, { side: left ? -1 : 1, mid: W / 2 });
        quote(ctx, D, b, lt, px); sideArt(ctx, D, it, P, left ? 845 : 235, lt, t);
    }
    function viewMascot(ctx, D, it, b, i, P, lt, dur, t, talk) {
        const left = !P.flip, px = left ? 420 : 660, h = clamp(room(ctx, b) - 30, 480, 700);
        ctx.save(); ctx.globalAlpha *= .9; k.zodiac(ctx, D, it, px, 1420 - h * .55, 350, t * .06 - it.rashi * TAU / 12, it.rashi, seg(lt, 0, .4) * .5); ctx.restore();
        k.mascot(ctx, D, it, px, 1420, h, t, lt, talk, { star: it.script.rating > 3 && b.key !== 'warning' });
        quote(ctx, D, b, lt, px); sideArt(ctx, D, it, P, left ? 845 : 235, lt, t);
    }
    function viewLucky(ctx, D, it, b, i, P, lt, dur, t) {                             // shubh rang ka kamal + ank, neeche rang / ank / shubh samay
        k.plate(ctx, D, W / 2, 600, 290, t, lt, 'color'); k.drawArt(ctx, D, it, 'color', W / 2, 600, .76, lt, t);
        const l = it.script.lucky, s = it.facts.shubh, time = s && s.from && s.to, x = 90, w = 900, y = 955, h = time ? 430 : 330, p = out(seg(lt, .05, .5));
        ctx.save(); ctx.globalAlpha *= clamp(p * 1.6); ctx.translate(0, (1 - p) * 110);
        box(ctx, D, x, y, w, h); chip(ctx, D, 'lucky', x + 54, y + 66, lt);
        [[TT.color, l.color || '—'], [TT.num, l.number]].forEach(([a, v], q) => k.one(ctx, `${a}: ${v}`, x + 60, y + 158 + q * 84, 60, D.cardFg, { align: 'left', maxW: 760, a: seg(lt, .7 + q * .45, 1.1 + q * .45) }));
        if (time) k.pill(ctx, D, `${TT.shubh}  ${LR.clock12(s.from)} – ${LR.clock12(s.to)}`, x + 56, y + 348, 44, { align: 'left', bg: '#16a34a', fg: '#fff', p: seg(lt, 1.5, 1.9), maxW: 640 });
        ctx.restore();
    }
    function viewOutro(ctx, D, it, b, i, P, lt, dur, t, talk, info) {
        k.burst(ctx, D, W / 2, 900, t, .12); k.emblem(ctx, D, it.rashi, W / 2, 390, 105 * back(seg(lt, .2, .6)), t);
        k.kinetic(ctx, D, b.text, W / 2, 660, { maxW: 860, maxH: 280, size: 80, align: 'center', color: D.fg, hi: D.light ? D.ac2 : D.ac, lt: lt - .3 });   // halke theme par ac2 (seedha background par saaf padha jaye)
        const id = k.poseOf(D, 'outro'); k.pandit(ctx, D, id, 310, 1430, seated(id) ? 470 : 540, t, lt, talk, { side: -1, mid: W / 2 });
        k.mascot(ctx, D, it, 770, 1425, 450, t, lt - .3, 0, { mood: 5, wave: true, star: true });
        if (str(info.follow)) k.pill(ctx, D, str(info.follow), W / 2, 862, 40, { align: 'center', bg: rgba(D.card, .95), fg: D.cardFg, p: seg(lt, 1.2, 1.6), maxW: 760 });
    }

    // ---------------- 🎣 HOOK: pehla frame hi zabardast — bade shabd upar, drishya neeche (6 andaaz, Long wale) ----------------
    const big = (ctx, D, txt, lt) => k.bigText(ctx, D, txt, W / 2, 478, 900, lt, 'center', 118, 370);
    const HOOK = {
        slam(ctx, D, it, txt, lt, t, talk) {                                       // rashi ka sikka girta hai, zameen hilti hai
            const p = seg(lt, 0, .3), r = lerp(420, 285, p * p), q = Math.exp(-5 * Math.max(0, lt - .3)) * (lt > .3 ? 20 : 0);
            ctx.save(); ctx.translate(Math.sin(t * 90) * q, Math.cos(t * 70) * q); k.burst(ctx, D, W / 2, 1020, t); k.shock(ctx, D, W / 2, 1020, lt);
            k.emblem(ctx, D, it.rashi, W / 2, 1020, r, t); if (lt > .9) k.mascot(ctx, D, it, 830, 1425, 370, t, lt - .9, talk, { wave: true }); big(ctx, D, txt, lt); ctx.restore();
        },
        pandit(ctx, D, it, txt, lt, t, talk) {                                     // Pandit ji bilkul paas se, rok kar bolte hue
            k.burst(ctx, D, W / 2, 1150, t, .16); const z = 1 + .06 * out(seg(lt, 0, 5)), id = k.poseOf(D, 'mistake'), st = seated(id);
            ctx.save(); ctx.translate(W / 2, 1500); ctx.scale(z, z); ctx.translate(-W / 2, -1500); k.pandit(ctx, D, id, W / 2, st ? 1900 : 2330, st ? 1180 : 1640, t, lt + .4, talk, { mid: W / 2 }); ctx.restore();
            const g = ctx.createRadialGradient(W / 2, H / 2, 560, W / 2, H / 2, 1180); g.addColorStop(0, 'rgba(160,0,0,0)'); g.addColorStop(1, `rgba(170,10,10,${.45 + .15 * Math.sin(t * 6)})`); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H); big(ctx, D, txt, lt);
        },
        door(ctx, D, it, txt, lt, t, talk) {                                       // mandir ke darwaze khulte hain
            const o = inOut(seg(lt, .25, 1.5)); ctx.fillStyle = '#2a1206'; ctx.fillRect(0, 0, W, H); k.glow(ctx, W / 2, 800, 1100, '#ffd873', .95); k.burst(ctx, { ...D, ac: '#fff3c4' }, W / 2, 800, t, .3); VS().mandala(ctx, W / 2, 790, 420, 20, '#b45309', .5, t * .1);
            k.mascot(ctx, D, it, W / 2, 1080, 540, t, Math.max(.3, lt - .5), talk, { mood: 5, star: true });
            for (const s of [-1, 1]) { const w = (W / 2) * (1 - .8 * o), x = s < 0 ? 0 : W - w, g = ctx.createLinearGradient(x, 0, x + w, 0); g.addColorStop(s < 0 ? 0 : 1, '#5a2509'); g.addColorStop(s < 0 ? 1 : 0, '#a4531b'); ctx.fillStyle = g; ctx.fillRect(x, 0, w, H); ctx.strokeStyle = '#f0b64a'; ctx.lineWidth = 12; ctx.strokeRect(x + 12, 12, w - 24, H - 24);
                for (let r = 0; r < 6; r++) for (let c = 0; c < 2; c++) VS().lotus(ctx, x + w * (.28 + c * .44), 330 + r * 290, Math.min(58, w * .16), '#d98a2b', '#ffe08a'); }
            k.rr(ctx, 90, 1150, 900, 250, 40, 'rgba(38,12,4,.9)'); ctx.strokeStyle = '#ffd873'; ctx.lineWidth = 6; ctx.stroke();
            k.bigText(ctx, { ...D, light: false, ac: '#ffd873' }, txt, W / 2, 1275, 780, lt, 'center', 92, 200);
        },
        cards(ctx, D, it, txt, lt, t, talk) {                                      // teen raaz: teesra chamakta hai
            k.burst(ctx, D, W / 2, 1060, t, .15);
            ['1', '2', '3'].forEach((n, i) => { const p = back(seg(lt + .25, i * .22, .4 + i * .22)), x = W / 2 + (i - 1) * 318, hot = i === 2, y = 1050 + (1 - p) * 700 + Math.sin(t * 2 + i) * 10; ctx.save(); ctx.translate(x, y); ctx.rotate((i - 1) * .07 + (hot ? Math.sin(t * 9) * .012 : 0)); const s = (hot ? 1.1 + .03 * Math.sin(t * 5) : .92) * .86; ctx.scale(s, s); if (hot) k.glow(ctx, 0, 0, 420, D.ac, .8);
                k.rr(ctx, -165, -235, 330, 470, 34, hot ? D.ac : D.plate[1]); ctx.strokeStyle = hot ? '#fff' : D.ac; ctx.lineWidth = 9; ctx.stroke(); VS().mandala(ctx, 0, 0, 150, 12, hot ? '#5a1a08' : D.ac, .45, t * (hot ? .6 : .2)); ctx.fillStyle = hot ? (D.light ? '#fff' : '#3a1206') : '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.font = K.font(230); ctx.fillText(hot && lt > 1.4 ? '?' : n, 0, 12); ctx.restore(); });
            big(ctx, D, txt, lt);
        },
        clock(ctx, D, it, txt, lt, t, talk) {                                      // ghadi tezi se ghoomti hai, din ki roshni badalti hai
            const p = out(seg(lt, 0, 2.6)), q = (1 - p) * 2; ctx.fillStyle = rgba(['#ff9a5a', '#3fa9f5', '#5b2a86'][Math.floor((1 - p) * 8) % 3], .22); ctx.fillRect(0, 0, W, H); k.burst(ctx, D, W / 2, 1040, t, .14);
            ctx.save(); ctx.translate(W / 2, 1040); const s = 1.1 + .03 * Math.sin(t * 4); ctx.scale(s, s); ctx.fillStyle = '#fff9ea'; ctx.beginPath(); ctx.arc(0, 0, 310, 0, TAU); ctx.fill(); ctx.strokeStyle = D.ac; ctx.lineWidth = 26; ctx.stroke(); for (let i = 0; i < 12; i++) { const a = i * TAU / 12; ctx.fillStyle = '#4a2412'; ctx.beginPath(); ctx.arc(Math.sin(a) * 262, -Math.cos(a) * 262, i % 3 ? 8 : 16, 0, TAU); ctx.fill(); }
            ctx.lineCap = 'round'; for (const [v, l, w] of [[1, 235, 22], [9, 285, 13]]) { const a = -q * TAU * v * 1.2 + (v > 1 ? 1.1 : 4.1); ctx.strokeStyle = 'rgba(160,20,20,.9)'; ctx.lineWidth = w; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(Math.sin(a) * l, -Math.cos(a) * l); ctx.stroke(); }
            window.RashiMascots.draw(ctx, it.rashi, 0, 200, 330, { t, mood: 4, talk: talk > .03 ? talk : null, style: D.mascot, wave: true }); ctx.restore(); big(ctx, D, txt, lt);
        },
        wheel(ctx, D, it, txt, lt, t, talk) {                                      // chakra ghoom kar isi rashi par rukta hai
            const p = out(seg(lt, 0, 1.7)), rot = -it.rashi * TAU / 12 - (1 - p) * 14; k.burst(ctx, D, W / 2, 1040, t, .14); ctx.save(); ctx.translate(W / 2, 1040); const z = 1 + .05 * Math.sin(seg(lt, 1.6, 2) * Math.PI); ctx.scale(z, z); k.zodiac(ctx, D, it, 0, 0, 350, rot, lt > 1.3 ? it.rashi : 99);
            window.RashiMascots.draw(ctx, it.rashi, 0, 195, 400 * (.4 + .6 * back(seg(lt, 1.1, 1.6))), { t, mood: 5, star: true, talk: talk > .03 ? talk : null, style: D.mascot, wave: true }); ctx.fillStyle = '#ef4444'; ctx.strokeStyle = '#fff'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(-34, -398); ctx.lineTo(34, -398); ctx.lineTo(0, -330); ctx.closePath(); ctx.fill(); ctx.stroke(); ctx.restore(); k.shock(ctx, D, W / 2, 1040, lt, 1.6); big(ctx, D, txt, lt);
        },
    };
    function viewHook(ctx, D, it, b, i, P, lt, dur, t, talk, info) {
        (HOOK[D.hook] || HOOK.slam)(ctx, D, it, b.text, lt, t, talk);
        k.pill(ctx, D, `${str(info.name)} ${TT.rashi}`, W / 2, 216, 56, { align: 'center', p: 1, maxW: 700 });   // kis rashi ki baat hai — pehle hi pal
    }
    const VIEW = { card: viewCard, full: viewFull, pandit: viewPandit, mascot: viewMascot, lucky: viewLucky, hook: viewHook, outro: viewOutro };

    // ---------------- UPAR KI PATTI (rashi + tareekh) + neeche progress ----------------
    function hud(ctx, D, it, info, t, over) {
        const bg = over ? 'rgba(0,0,0,.5)' : rgba(D.card, .88), fg = over ? '#ffffff' : D.cardFg, ac = over ? '#ffd873' : D.ac, name = `${str(info.name)} ${TT.rashi}`, date = str(info.date), y = 212;
        const wn = k.fit(ctx, name, 380, 42 * 1.35, 42, 20).w, wd = date ? k.fit(ctx, date, 440, 30 * 1.35, 30, 20).w : 0;
        ctx.save();
        if (D.hud === 2 || !date) {
            const w = wn + (date ? wd + 150 : 126), x = W / 2 - w / 2; k.rr(ctx, x, y - 38, w, 76, 38, bg); k.emblem(ctx, D, it.rashi, x + 42, y, 29, t);
            k.one(ctx, name, x + 88, y + 1, 42, ac, { align: 'left', maxW: 380 }); if (date) k.one(ctx, date, x + w - 34, y + 1, 30, fg, { align: 'right', maxW: 440 });
        } else {
            const L1 = D.hud === 0, w1 = wn + 126, x1 = L1 ? 60 : W - 60 - w1, w2 = wd + 56, x2 = L1 ? W - 60 - w2 : 60;
            k.rr(ctx, x1, y - 38, w1, 76, 38, bg); k.emblem(ctx, D, it.rashi, x1 + 42, y, 29, t); k.one(ctx, name, x1 + 88, y + 1, 42, ac, { align: 'left', maxW: 380 });
            k.rr(ctx, x2, y - 31, w2, 62, 31, bg); k.one(ctx, date, x2 + w2 / 2, y + 1, 30, fg, { align: 'center', maxW: 440 });
        }
        ctx.restore();
    }
    function progress(ctx, D, tl, t) {
        const x0 = 70, span = 870; let x = x0;
        tl.beats.forEach(b => { const w = (b.end - b.at) / tl.total * span; k.rr(ctx, x + 3, 1424, w - 6, 10, 5, 'rgba(0,0,0,.35)'); const q = (w - 6) * seg(t, b.at, b.end); if (q > 1) k.rr(ctx, x + 3, 1424, q, 10, 5, D.ac); x += w; });
    }
    /** Long ke transition 1920×1080 ke liye bane hain — 90° ghuma kar khadi screen par */
    function transition(ctx, kind, p, D) { ctx.save(); ctx.translate(W / 2, H / 2); ctx.rotate(Math.PI / 2); ctx.translate(-960, -540); WK().transition(ctx, kind, p, D); ctx.restore(); }

    // ---------------- SAMAY ----------------
    const words = s => str(s).split(/\s+/).filter(Boolean).length;
    function timeline(item, info, voice = null) {
        const n = serial(info.dateIso, info.idx), base = LR.design(n);
        const D = { ...base, mascot: Number.isInteger(info.mascotStyle) ? info.mascotStyle : base.mascot };          // mascot wahi andaaz jo card par hai
        const it = makeIt(item, info, n, D), beats = script(item, info, n);
        const ok = !!voice && Array.isArray(voice.starts) && voice.starts.length === beats.length && voice.seconds > 0, lead = ok ? (+voice.lead || 0) : 0;
        let at = 0;
        beats.forEach((b, i) => {
            if (ok) b.at = i ? Math.max(beats[i - 1].at + 1.2, lead + (+voice.starts[i] || 0) - .15) : 0;
            else { b.at = at; at += clamp(words(b.say) / 2.6 + .9, 3, 7.5); }                       // awaaz na ho to padhne layak samay
        });
        const total = ok ? Math.max(beats[beats.length - 1].at + 2.6, lead + voice.seconds + .9) : at + .4;
        beats.forEach((b, i) => { b.end = i + 1 < beats.length ? beats[i + 1].at : total; });
        // Bada transition: hook ke baad, beech me, shubh rang par aur ant par — baaki jagah halka fade
        const find = key => beats.findIndex(b => b.key === key), cuts = [...new Set([1, Math.round((beats.length - 1) / 2), find('lucky'), find('outro')])].filter(q => q > 0 && q < beats.length).sort((a, b) => a - b);
        const tl = { total, beats, D, it, n, plan: plan(beats, D, it), cuts: cuts.filter((q, j) => !j || q - cuts[j - 1] > 1 || beats[q].key === 'outro'), voiced: ok, lead };
        if (ok) {
            tl.voiceEnd = lead + voice.seconds;
            tl.env = Array.isArray(voice.envelope) && voice.envelope.length ? voice.envelope : null;                 // server ka 20 fps "munh kitna khula" (0–100)
            tl.talk = beats.map((_, i) => [lead + (+voice.starts[i] || 0), (i + 1 < beats.length ? lead + (+voice.starts[i + 1] || 0) : tl.voiceEnd) - .25]);
        }
        return tl;
    }
    /** Munh kitna khula (0–1): awaaz ke envelope se; awaaz na ho to band. */
    function talkAt(tl, t) {
        if (!tl.voiced) return 0;
        if (tl.env) { const q = (t - tl.lead) * 20, i = Math.floor(q); return i < 0 || i >= tl.env.length ? 0 : clamp(lerp(tl.env[i], tl.env[i + 1] ?? 0, q - i) / 100 * 1.15 - .08); }
        return tl.talk.some(([a, b]) => t >= a && t <= b) ? (Math.sin(t * 3.1) > -.55 ? .25 + .75 * Math.abs(Math.sin(t * 10.5)) : .06) : 0;
    }
    /** Sound ke samay — server isi se pop / whoosh / ding jodta hai. */
    function cues(tl) {
        const cut = new Set(tl.cuts), pops = [.3], whooshes = [];
        tl.beats.forEach((b, i) => { if (i) (cut.has(i) ? whooshes : pops).push(Math.max(0, b.at + (cut.has(i) ? -.25 : .15))); });
        const lucky = tl.beats.find(b => b.key === 'lucky');
        return { duration: tl.total, pops: pops.slice(0, 8), whooshes: whooshes.slice(0, 6), ding: lucky ? lucky.at + 1.0 : .3 };
    }

    // ---------------- EK FRAME ----------------
    function frame(ctx, item, info, tl, t) {
        const D = tl.D, it = tl.it; let i = tl.beats.findIndex(b => t < b.end); if (i < 0) i = tl.beats.length - 1;
        const b = tl.beats[i], P = tl.plan[i], lt = t - b.at, dur = b.end - b.at, talk = talkAt(tl, t), over = P.view === 'full' || (b.key === 'hook' && D.hook === 'door');
        background(ctx, it, D, t);
        ctx.save(); if (i < tl.beats.length - 1) ctx.globalAlpha = 1 - seg(lt, dur - .18, dur);
        VIEW[P.view](ctx, D, it, b, i, P, lt, dur, t, talk, info); ctx.restore();
        ctx.globalAlpha = 1;
        if (b.key !== 'hook') hud(ctx, D, it, info, t, over);
        progress(ctx, D, tl, t);
        // Chhoti soochna (jyotish = anumaan) — 1480 se upar, warna Reels ka caption dhak leta hai
        if (str(info.note)) { ctx.save(); ctx.globalAlpha = .6; ctx.fillStyle = D.light && !over ? D.fg : '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; K.fitDraw(ctx, str(info.note), W / 2, 1459, { maxW: 780, maxH: 30, size: 22, minSize: 15, lineHeight: 1.2, weight: 'normal' }); ctx.restore(); }
        tl.cuts.some((q, j) => { const p = (t - tl.beats[q].at + .4) / .8; if (p <= 0 || p >= 1) return false; transition(ctx, k.TRANS[(D.trans + j) % 5], p, D); return true; });
    }

    let loaded = null;
    /** Pandit ke pose + kirdaar + font — video banne se pehle (na ho paye to video bina Pandit ke banti hai). */
    async function load() {
        loaded = loaded || LR.load().catch(e => { loaded = null; console.warn('RashifalVideoHindi.load', e); });
        await loaded;
    }
    /** Is video ka design (Analytics ke "kya chal raha hai" ke liye): hi-<theme>. */
    const look = tl => 'hi-' + String(tl.D.neon || 'pandit').toLowerCase().replace(/[^a-z0-9_-]/g, '').slice(0, 24);

    return { W, H, serial, script, timeline, cues, frame, voiceSegments, load, look };
})();
</script>
