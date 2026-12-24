{{--
    📅 Khaas Din Video ka animation engine (1080×1920 design coords) — window.KhaasDinEngine
      speech(it)            → awaaz ke tukde: har scene ka "say"
      timeline(it, voice)   → { total, cuts, voiceAt }
      frame(ctx, it, tl, t) → ek frame
      drawCoverAt(canvas, it), coverDataUrl(it)
    Look: andhera stage, upar se roshni ki kirnein, SONE ki chamakti line-art jo apne aap banti hai (neon),
    badi chamakti taarikh, neeche sunehri border wala subtitle box.
    Scene (App\Services\KhaasDinAiService): hook (taarikh + ghatna) → kya (gochar = rashi chakra · vakri/margi = ret-ghadi
      + ulti/seedhi chaal · grahan = surya/chandra dhakna · tyohar = calendar ka panna) → 3 asar → 1-2 upay → save/follow.
    Zaroori cheezein Reels safe zone (y 160–1480) me.
--}}
<script>
window.KhaasDinEngine = (function () {
    const W = 1080, H = 1920, LEAD = 0.6, TAU = Math.PI * 2;
    let ctx = null, FONT = '"Noto Sans Devanagari", sans-serif';
    const UI = '"Segoe UI", Roboto, Arial, "Noto Sans Devanagari", sans-serif';
    const WORD = {
        hindi:    { upay: 'उपाय', asar: ['पहली बात', 'दूसरी बात', 'तीसरी बात'], save: 'सेव करें', manyata: 'ज्योतिषीय मान्यता', kya: 'क्या हो रहा है' },
        gujarati: { upay: 'ઉપાય', asar: ['પહેલી વાત', 'બીજી વાત', 'ત્રીજી વાત'], save: 'સેવ કરો', manyata: 'જ્યોતિષીય માન્યતા', kya: 'શું થઈ રહ્યું છે' },
    };
    let WD = WORD.hindi;

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const ease = p => { p = clamp(p); return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    const out = p => { p = clamp(p); return 1 - Math.pow(1 - p, 3); };
    const back = p => { p = clamp(p); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(p - 1, 3) + c1 * Math.pow(p - 1, 2); };
    const seg = (t, a, b) => clamp((t - a) / (b - a));
    const lerp = (a, b, p) => a + (b - a) * p;
    const str = v => String(v ?? '').trim();
    const noEmoji = s => str(s).replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}]/gu, '').trim();
    const hash = i => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };
    const seedOf = s => { let h = 7; for (const ch of String(s ?? '')) h = (h * 31 + ch.codePointAt(0)) >>> 0; return h; };

    // ---------------- THEME: har din ka apna rang + background + kan ----------------
    // line = chitra ki chamakti rekha, ac = taarikh / khaas cheez ki chamak, bg = upar→neeche, sky = background ka drishya,
    // part = udte kan. Theme ki chaabi PHP deta hai (it.theme — din ke chitra / grah se), na mile to grah, phir 'tyohar'.
    const THEMES = {
        shani:   { bg: ['#03050d', '#0d1530'], line: ['#a9c1ff', '169,193,255'], ac: ['#7fa2ff', '110,150,255'], sky: 'rays',    part: 'dust' },
        guru:    { bg: ['#120a02', '#3a2406'], line: ['#ffd27a', '255,210,122'], ac: ['#ffe44d', '255,220,70'],  sky: 'mandala', part: 'spark' },
        rahu:    { bg: ['#07030f', '#1e0c33'], line: ['#cfb2ff', '207,178,255'], ac: ['#b48cff', '180,140,255'], sky: 'stars',   part: 'smoke' },
        ketu:    { bg: ['#0c0503', '#2e130a'], line: ['#ffb894', '255,184,148'], ac: ['#ff8a5c', '255,138,92'],  sky: 'stars',   part: 'smoke' },
        mangal:  { bg: ['#120302', '#3d0b06'], line: ['#ff9a7a', '255,154,122'], ac: ['#ff5a3c', '255,90,60'],   sky: 'rays',    part: 'ember' },
        shukra:  { bg: ['#12040f', '#3a0f33'], line: ['#ffc9ee', '255,201,238'], ac: ['#ff8fd8', '255,143,216'], sky: 'mandala', part: 'petal' },
        budh:    { bg: ['#021209', '#07331c'], line: ['#9dffcb', '157,255,203'], ac: ['#4dffa0', '77,255,160'],  sky: 'waves',   part: 'leaf' },
        surya:   { bg: ['#1a0702', '#5a1f05'], line: ['#ffd08a', '255,208,138'], ac: ['#ff9a2e', '255,154,46'],  sky: 'sunrise', part: 'spark' },
        chandra: { bg: ['#02040c', '#0f1a36'], line: ['#e3ecff', '227,236,255'], ac: ['#bcd4ff', '188,212,255'], sky: 'stars',   part: 'twinkle' },
        grahan:  { bg: ['#060102', '#2a0508'], line: ['#ffb0a0', '255,176,160'], ac: ['#ff4d4d', '255,77,77'],   sky: 'eclipse', part: 'dust' },
        diwali:  { bg: ['#120302', '#4a0d0a'], line: ['#ffd27a', '255,210,122'], ac: ['#ffb347', '255,179,71'],  sky: 'diyas',   part: 'ember' },
        holi:    { bg: ['#0e0418', '#2b0b3d'], line: ['#ffe1f0', '255,225,240'], ac: ['#ff5fa8', '255,95,168'],  sky: 'colors',  part: 'color' },
        shiv:    { bg: ['#02030c', '#101a3d'], line: ['#bfe3ff', '191,227,255'], ac: ['#7fd3ff', '127,211,255'], sky: 'stars',   part: 'snow' },
        devi:    { bg: ['#140208', '#4a0820'], line: ['#ffc2c8', '255,194,200'], ac: ['#ff4d6d', '255,77,109'],  sky: 'mandala', part: 'petal' },
        krishna: { bg: ['#020818', '#06244a'], line: ['#9ff0ff', '159,240,255'], ac: ['#36c9ff', '54,201,255'],  sky: 'stars',   part: 'firefly' },
        ram:     { bg: ['#140802', '#4a2005'], line: ['#ffdca0', '255,220,160'], ac: ['#ff9f1c', '255,159,28'],  sky: 'sunrise', part: 'spark' },
        hanuman: { bg: ['#160501', '#4d1404'], line: ['#ffc08a', '255,192,138'], ac: ['#ff7a1a', '255,122,26'],  sky: 'rays',    part: 'ember' },
        ganesh:  { bg: ['#160602', '#4d1a06'], line: ['#ffd4a3', '255,212,163'], ac: ['#ff8c42', '255,140,66'],  sky: 'mandala', part: 'petal' },
        kite:    { bg: ['#0a2a52', '#5aa8e0'], line: ['#ffffff', '255,255,255'], ac: ['#ffe14d', '255,225,77'],  sky: 'day',     part: 'cloud' },
        rakhi:   { bg: ['#16040c', '#4d1030'], line: ['#ffd1e6', '255,209,230'], ac: ['#ffb347', '255,179,71'],  sky: 'mandala', part: 'heart' },
        pitru:   { bg: ['#050505', '#22201c'], line: ['#e6dccb', '230,220,203'], ac: ['#c9b48a', '201,180,138'], sky: 'rays',    part: 'dust' },
        karva:   { bg: ['#07031a', '#24104a'], line: ['#f0e6ff', '240,230,255'], ac: ['#ffd6a0', '255,214,160'], sky: 'stars',   part: 'twinkle' },
        tulsi:   { bg: ['#021006', '#0a3316'], line: ['#c9ffcf', '201,255,207'], ac: ['#7dff8f', '125,255,143'], sky: 'waves',   part: 'leaf' },
        naag:    { bg: ['#010d0a', '#063326'], line: ['#a8ffe0', '168,255,224'], ac: ['#3dffb0', '61,255,176'],  sky: 'waves',   part: 'firefly' },
        purnima: { bg: ['#03050f', '#141f3d'], line: ['#f2f6ff', '242,246,255'], ac: ['#fff3c4', '255,243,196'], sky: 'moon',    part: 'twinkle' },
        lakshmi: { bg: ['#140a01', '#4a2c04'], line: ['#ffe39a', '255,227,154'], ac: ['#ffd23f', '255,210,63'],  sky: 'diyas',   part: 'coin' },
        navvarsh:{ bg: ['#14030a', '#4a0a24'], line: ['#ffd6a8', '255,214,168'], ac: ['#ff6fa0', '255,111,160'], sky: 'colors',  part: 'spark' },
        sankranti:{bg: ['#1a0a02', '#663005'], line: ['#ffe0a0', '255,224,160'], ac: ['#ffb02e', '255,176,46'],  sky: 'sunrise', part: 'spark' },
        tyohar:  { bg: ['#07050a', '#1e130a'], line: ['#ffcf7a', '255,207,122'], ac: ['#ffcf7a', '255,190,90'],  sky: 'rays',    part: 'dust' },
    };
    let TH = THEMES.tyohar, GOLD = TH.line[0], GOLD_RGB = TH.line[1], AC = TH.ac;
    function useTheme(it) {
        TH = THEMES[it.theme] || THEMES[it.kind === 'grahan' ? 'grahan' : it.grah] || THEMES.tyohar;
        GOLD = TH.line[0]; GOLD_RGB = TH.line[1]; AC = TH.ac;
    }

    // ---------------- neon line: path ko p (0..1) tak banao — line khud banti dikhti hai ----------------
    function neon(pathFn, p, w = 5, col = GOLD, rgb = GOLD_RGB, len = 3000) {
        if (p <= 0) return;
        ctx.save();
        ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        if (p < 1) ctx.setLineDash([len * p, len * 2]);
        for (const [lw, a, blur] of [[w * 3.6, .16, 28], [w * 1.9, .34, 12], [w, 1, 0]]) {
            ctx.strokeStyle = a === 1 ? col : `rgba(${rgb},${a})`; ctx.lineWidth = lw; ctx.shadowColor = `rgba(${rgb},.9)`; ctx.shadowBlur = blur;
            ctx.beginPath(); pathFn(); ctx.stroke();
        }
        ctx.restore();
    }
    const N = (p, w, len) => fn => neon(fn, p, w, GOLD, GOLD_RGB, len);           // sunehri
    const NA = (p, w, len) => fn => neon(fn, p, w, AC[0], AC[1], len);            // accent rang
    function fillGlow(fn, col, a = 1) { ctx.save(); ctx.globalAlpha *= a; ctx.fillStyle = col; ctx.shadowColor = col; ctx.shadowBlur = 30; ctx.beginPath(); fn(); ctx.fill(); ctx.restore(); }
    function glowText(s, x, y, size, col, rgb, a = 1, weight = 800, font = null) {
        if (a <= 0 || !s) return;
        ctx.save(); ctx.globalAlpha *= a; ctx.font = `${weight} ${size}px ${font || FONT}`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.shadowColor = `rgba(${rgb},.95)`; ctx.shadowBlur = 42; ctx.fillStyle = col; ctx.fillText(s, x, y); ctx.shadowBlur = 12; ctx.fillText(s, x, y); ctx.restore();
    }
    const fit = (s, size, maxW, weight = 800) => { let z = size; ctx.font = `${weight} ${z}px ${FONT}`; while (ctx.measureText(s).width > maxW && z > 28) { z -= 2; ctx.font = `${weight} ${z}px ${FONT}`; } return z; };

    // ---------------- stage: andhera + roshni ki kirnein + dhool ----------------
    function bg(t) {
        const g0 = ctx.createLinearGradient(0, 0, 0, H); g0.addColorStop(0, TH.bg[0]); g0.addColorStop(1, TH.bg[1]);
        ctx.fillStyle = g0; ctx.fillRect(0, 0, W, H);
        const g = ctx.createRadialGradient(W / 2, 1050, 40, W / 2, 1050, 950); g.addColorStop(0, `rgba(${AC[1]},.16)`); g.addColorStop(1, `rgba(${AC[1]},0)`);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        sky(TH.sky, t);
        particles(TH.part, t);
        // zameen ki chamakti rekha (har scene me)
        neon(() => { ctx.moveTo(90, 1300); ctx.lineTo(990, 1300); }, 1, 2);
        const fl = ctx.createLinearGradient(0, 1300, 0, 1500); fl.addColorStop(0, `rgba(${AC[1]},.12)`); fl.addColorStop(1, 'rgba(0,0,0,0)'); ctx.fillStyle = fl; ctx.fillRect(0, 1300, W, 200);
    }
    // Background ka drishya — har theme ka alag
    function sky(kind, t) {
        ctx.save();
        if (kind === 'rays') {                                                    // upar se spotlight ki kirnein
            glow(W / 2, 160, 520, AC[1], .1); ctx.globalCompositeOperation = 'lighter';
            for (let i = 0; i < 5; i++) { const a = -.32 + i * .16 + Math.sin(t * .4 + i) * .02; ctx.save(); ctx.translate(W / 2, -60); ctx.rotate(a);
                const lg = ctx.createLinearGradient(0, 0, 0, 1550); lg.addColorStop(0, `rgba(${GOLD_RGB},.11)`); lg.addColorStop(1, `rgba(${GOLD_RGB},0)`);
                ctx.fillStyle = lg; ctx.beginPath(); ctx.moveTo(-12, 0); ctx.lineTo(12, 0); ctx.lineTo(120, 1550); ctx.lineTo(-120, 1550); ctx.fill(); ctx.restore(); }
        } else if (kind === 'stars' || kind === 'moon') {                        // taaron bhara aasmaan (+ poora chaand)
            for (let i = 0; i < 90; i++) { const a = .15 + .6 * Math.abs(Math.sin(t * (.6 + hash(i) * 1.4) + i)); ctx.fillStyle = `rgba(255,255,255,${a * .7})`; ctx.fillRect(hash(i) * W, hash(i + 50) * 1250, 2 + (i % 3), 2 + (i % 3)); }
            if (kind === 'moon') { glow(820, 250, 320, '255,250,220', .22); fillGlow(() => ctx.arc(820, 250, 90, 0, TAU), 'rgba(255,250,225,.85)', 1); }
            else glow(W / 2, 200, 600, AC[1], .1);
        } else if (kind === 'mandala') {                                          // peeche dheere ghoomta mandala
            glow(W / 2, 900, 700, AC[1], .12);
            ctx.translate(W / 2, 900); ctx.rotate(t * .05); ctx.globalAlpha = .13;
            for (let r = 0; r < 3; r++) { const R = 330 + r * 140, n = 12 + r * 6;
                ctx.strokeStyle = TH.line[0]; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc(0, 0, R, 0, TAU); ctx.stroke();
                for (let i = 0; i < n; i++) { ctx.save(); ctx.rotate(i * TAU / n); ctx.beginPath(); ctx.moveTo(0, -R); ctx.quadraticCurveTo(28, -R - 60, 0, -R - 110); ctx.quadraticCurveTo(-28, -R - 60, 0, -R); ctx.stroke(); ctx.restore(); } }
        } else if (kind === 'sunrise') {                                          // kshitij par ugta suraj + kirnein
            const y = 1300, r = 260 + 10 * Math.sin(t * .5);
            glow(W / 2, y, 900, AC[1], .32);
            ctx.globalAlpha = .18; ctx.fillStyle = TH.line[0];
            for (let i = 0; i < 18; i++) { const a = Math.PI + i * Math.PI / 17 + Math.sin(t * .2) * .03; ctx.beginPath(); ctx.moveTo(W / 2, y); ctx.lineTo(W / 2 + Math.cos(a - .025) * 1600, y + Math.sin(a - .025) * 1600); ctx.lineTo(W / 2 + Math.cos(a + .025) * 1600, y + Math.sin(a + .025) * 1600); ctx.fill(); }
            ctx.globalAlpha = .5; ctx.beginPath(); ctx.arc(W / 2, y, r, Math.PI, TAU); ctx.fillStyle = `rgba(${AC[1]},.45)`; ctx.fill();
        } else if (kind === 'diyas') {                                            // neeche diyon ki kataar
            glow(W / 2, 1250, 800, AC[1], .2);
            for (let i = 0; i < 9; i++) { const x = 70 + i * 117, y = 1250 + (i % 2) * 22; ctx.fillStyle = `rgba(${GOLD_RGB},.35)`; ctx.beginPath(); ctx.ellipse(x, y, 34, 12, 0, 0, Math.PI); ctx.fill(); flame(x, y - 6, .45, t + i, .75); }
            for (let i = 0; i < 40; i++) { const a = .1 + .3 * Math.abs(Math.sin(t + i)); ctx.fillStyle = `rgba(${AC[1]},${a})`; ctx.fillRect(hash(i) * W, hash(i + 20) * 1100, 3, 3); }
        } else if (kind === 'colors') {                                           // rang ki bauchhar (Holi / naya saal)
            ['255,95,168', '80,200,255', '255,215,80', '120,255,150', '190,120,255'].forEach((c, i) => {
                glow(W / 2 + Math.cos(t * .3 + i * 1.3) * 380, 700 + Math.sin(t * .25 + i * 2) * 450, 420, c, .2); });
        } else if (kind === 'day') {                                              // din ka saaf aasmaan + suraj + baadal
            glow(860, 230, 380, '255,240,180', .5); fillGlow(() => ctx.arc(860, 230, 80, 0, TAU), 'rgba(255,245,200,.95)', 1);
        } else if (kind === 'waves') {                                            // halki lehrein
            glow(W / 2, 900, 650, AC[1], .12); ctx.strokeStyle = `rgba(${GOLD_RGB},.14)`; ctx.lineWidth = 3;
            for (let k = 0; k < 6; k++) { ctx.beginPath(); for (let x = -20; x <= W + 20; x += 20) { const y = 220 + k * 210 + Math.sin(x / 140 + t * .9 + k) * 22; x === -20 ? ctx.moveTo(x, y) : ctx.lineTo(x, y); } ctx.stroke(); }
        } else if (kind === 'eclipse') {                                          // upar kona: dhaka hua suraj, laal aabha
            glow(W / 2, 260, 520, AC[1], .22);
            ctx.globalAlpha = .9; ctx.strokeStyle = `rgba(${AC[1]},.6)`; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(W / 2, 200, 70, 0, TAU); ctx.stroke();
        }
        ctx.restore();
    }
    // Udte kan — har theme ke alag
    function particles(kind, t) {
        const n = kind === 'snow' || kind === 'twinkle' ? 40 : 28;
        for (let i = 0; i < n; i++) {
            const sp = 22 + hash(i) * 45, x0 = hash(i + 7) * W, a = .14 + hash(i + 3) * .28;
            const fall = ['petal', 'leaf', 'snow', 'color', 'coin', 'heart'].includes(kind);
            const y = fall ? (t * sp + hash(i + 11) * 1500) % 1560 - 40 : 1500 - ((t * sp + hash(i + 11) * 1500) % 1560);
            const x = x0 + Math.sin(t * .7 + i) * 35;
            ctx.save(); ctx.globalAlpha = a; ctx.translate(x, y);
            if (kind === 'petal') { ctx.rotate(t + i); ctx.fillStyle = i % 2 ? AC[0] : TH.line[0]; ctx.beginPath(); ctx.ellipse(0, 0, 13, 7, 0, 0, TAU); ctx.fill(); }
            else if (kind === 'leaf') { ctx.rotate(Math.sin(t + i)); ctx.fillStyle = AC[0]; ctx.beginPath(); ctx.ellipse(0, 0, 15, 6, .6, 0, TAU); ctx.fill(); }
            else if (kind === 'ember') { ctx.globalAlpha = a * (.5 + .5 * Math.sin(t * 4 + i)); fillGlow(() => ctx.arc(0, 0, 3 + (i % 3), 0, TAU), AC[0], 1); }
            else if (kind === 'spark' || kind === 'twinkle') { ctx.globalAlpha = a * (.3 + .7 * Math.abs(Math.sin(t * 1.5 + i))); ctx.fillStyle = kind === 'spark' ? AC[0] : '#fff'; const s = 5 + (i % 4) * 3; ctx.beginPath(); ctx.moveTo(0, -s); ctx.quadraticCurveTo(0, 0, s, 0); ctx.quadraticCurveTo(0, 0, 0, s); ctx.quadraticCurveTo(0, 0, -s, 0); ctx.quadraticCurveTo(0, 0, 0, -s); ctx.fill(); }
            else if (kind === 'firefly') { ctx.globalAlpha = a * (.4 + .6 * Math.sin(t * 3 + i)); glow(0, 0, 24, AC[1], .9); }
            else if (kind === 'smoke') { glow(0, 0, 60 + (i % 3) * 20, TH.line[1], .08); }
            else if (kind === 'snow') { ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(0, 0, 2 + (i % 3), 0, TAU); ctx.fill(); }
            else if (kind === 'color') { ctx.fillStyle = ['#ff5fa8', '#50c8ff', '#ffd750', '#78ff96', '#be78ff'][i % 5]; ctx.globalAlpha = a + .15; ctx.beginPath(); ctx.arc(0, 0, 6 + (i % 3) * 3, 0, TAU); ctx.fill(); }
            else if (kind === 'coin') { ctx.strokeStyle = AC[0]; ctx.lineWidth = 3; ctx.beginPath(); ctx.ellipse(0, 0, 14, 14 * Math.abs(Math.cos(t * 3 + i)) + 2, 0, 0, TAU); ctx.stroke(); }
            else if (kind === 'heart') { ctx.fillStyle = AC[0]; const s = 10; ctx.beginPath(); ctx.moveTo(0, s * .9); ctx.bezierCurveTo(-s * 1.5, -s * .1, -s * .65, -s * 1.2, 0, -s * .4); ctx.bezierCurveTo(s * .65, -s * 1.2, s * 1.5, -s * .1, 0, s * .9); ctx.fill(); }
            else if (kind === 'cloud') { if (i < 5) { ctx.globalAlpha = .5; ctx.translate(((t * 18 + hash(i) * W) % (W + 300)) - x - 150, -y + 200 + i * 230); ctx.fillStyle = '#fff'; for (const [dx, r] of [[-50, 40], [0, 58], [55, 42]]) { ctx.beginPath(); ctx.arc(dx, 0, r, 0, TAU); ctx.fill(); } } }
            else { ctx.fillStyle = `rgba(${GOLD_RGB},.8)`; ctx.fillRect(0, 0, 3, 3); }
            ctx.restore();
        }
    }
    function glow(x, y, r, rgb, a) { const g = ctx.createRadialGradient(x, y, 0, x, y, r); g.addColorStop(0, `rgba(${rgb},${a})`); g.addColorStop(1, `rgba(${rgb},0)`); ctx.fillStyle = g; ctx.fillRect(x - r, y - r, r * 2, r * 2); }

    // ---------------- line-art chitra (cx, cy = beech; p = banne ki pragati 0..1; t = samay) ----------------
    // Har chitra 'p' ke saath dheere-dheere banta hai, phir halka-halka hilta / chamakta rehta hai.
    const ARC = (x, y, r, a0 = 0, a1 = TAU) => () => { ctx.moveTo(x + r * Math.cos(a0), y + r * Math.sin(a0)); ctx.arc(x, y, r, a0, a1); };
    function orb(cx, cy, r, p, t, kind) {            // grah ka gola (line-art), har grah ki apni pehchaan
        NA(p, 5)(ARC(cx, cy, r));
        const q = seg(p, .4, 1);
        if (kind === 'shani') { N(q, 4, 2400)(() => { ctx.ellipse(cx, cy, r * 1.7, r * .42, -.35, 0, TAU); }); }
        else if (kind === 'guru') { N(q, 3)(() => { for (const k of [-.45, -.12, .2, .5]) { const w = Math.sqrt(1 - k * k) * r; ctx.moveTo(cx - w, cy + k * r); ctx.lineTo(cx + w, cy + k * r); } }); }
        else if (kind === 'mangal') { N(q, 4)(() => { ctx.moveTo(cx + r * .7, cy - r * .7); ctx.lineTo(cx + r * 1.5, cy - r * 1.5); ctx.moveTo(cx + r * 1.5, cy - r * 1.5); ctx.lineTo(cx + r * 1.0, cy - r * 1.5); ctx.moveTo(cx + r * 1.5, cy - r * 1.5); ctx.lineTo(cx + r * 1.5, cy - r * 1.0); }); }
        else if (kind === 'shukra') { N(q, 4)(() => { ctx.moveTo(cx, cy + r); ctx.lineTo(cx, cy + r * 1.7); ctx.moveTo(cx - r * .35, cy + r * 1.35); ctx.lineTo(cx + r * .35, cy + r * 1.35); }); }
        else if (kind === 'budh') { N(q, 4)(() => { ctx.moveTo(cx - r * .55, cy - r * 1.4); ctx.quadraticCurveTo(cx, cy - r * .7, cx + r * .55, cy - r * 1.4); ctx.moveTo(cx, cy + r); ctx.lineTo(cx, cy + r * 1.6); ctx.moveTo(cx - r * .3, cy + r * 1.3); ctx.lineTo(cx + r * .3, cy + r * 1.3); }); }
        else if (kind === 'surya') { N(q, 4)(() => { for (let i = 0; i < 12; i++) { const a = i * TAU / 12 + t * .2; ctx.moveTo(cx + Math.cos(a) * r * 1.2, cy + Math.sin(a) * r * 1.2); ctx.lineTo(cx + Math.cos(a) * r * (i % 2 ? 1.45 : 1.65), cy + Math.sin(a) * r * (i % 2 ? 1.45 : 1.65)); } }); }
        else if (kind === 'chandra') { fillGlow(() => { ctx.arc(cx, cy, r * .96, 0, TAU); ctx.arc(cx + r * .45, cy - r * .2, r * .86, 0, TAU, true); }, 'rgba(223,234,255,.5)', q); }
        else if (kind === 'rahu' || kind === 'ketu') { N(q, 4)(() => { ctx.moveTo(cx - r * 1.6, cy + r * .2); ctx.bezierCurveTo(cx - r, cy - r * 1.1, cx + r, cy + r * 1.3, cx + r * 1.6, cy - r * .2); }); }
        fillGlow(() => ctx.arc(cx - r * .35, cy - r * .35, r * .12, 0, TAU), 'rgba(255,255,255,.8)', q);
    }
    function figure(cx, cy, s, p, t, opts = {}) {     // devta / insaan ki seedhi line-art (prabhamandal + mukut + vastra)
        const by = cy - 300 * s;
        if (opts.halo !== false) NA(p * 1.3, 3)(ARC(cx, by, 120 * s));
        N(p * 1.3, 4)(() => { ctx.moveTo(cx - 55 * s, by - 40 * s); ctx.lineTo(cx - 45 * s, by - 105 * s); ctx.lineTo(cx - 20 * s, by - 70 * s); ctx.lineTo(cx, by - 125 * s); ctx.lineTo(cx + 20 * s, by - 70 * s); ctx.lineTo(cx + 45 * s, by - 105 * s); ctx.lineTo(cx + 55 * s, by - 40 * s); ctx.closePath(); });
        N(p * 1.2, 4)(() => ctx.ellipse(cx, by + 15 * s, 52 * s, 64 * s, 0, 0, TAU));
        N(p, 4)(() => { ctx.moveTo(cx - 30 * s, by + 80 * s); ctx.quadraticCurveTo(cx - 150 * s, by + 120 * s, cx - 135 * s, by + 400 * s); ctx.lineTo(cx - 160 * s, by + 640 * s); ctx.lineTo(cx + 160 * s, by + 640 * s); ctx.lineTo(cx + 135 * s, by + 400 * s); ctx.quadraticCurveTo(cx + 150 * s, by + 120 * s, cx + 30 * s, by + 80 * s); });
        N(p * .9, 3)(() => { ctx.moveTo(cx - 135 * s, by + 400 * s); ctx.quadraticCurveTo(cx, by + 450 * s, cx + 135 * s, by + 400 * s); ctx.moveTo(cx - 125 * s, by + 520 * s); ctx.quadraticCurveTo(cx, by + 560 * s, cx + 125 * s, by + 520 * s); });
        const e = seg(p, .7, 1); const blink = Math.sin(t * 1.3) > .97 ? .2 : 1;
        fillGlow(() => { ctx.arc(cx - 18 * s, by + 8 * s, 5 * s, 0, TAU); ctx.arc(cx + 18 * s, by + 8 * s, 5 * s, 0, TAU); }, GOLD, e * blink);
        return by;
    }
    const ICON = {
        // ----- grah / ghatna -----
        shani(cx, cy, p, t) {
            const s = .95, by = figure(cx - 30, cy, s, p, t);
            N(p * 1.1, 4)(() => { const x = cx + 200; ctx.moveTo(x, cy + 340); ctx.lineTo(x, by + 40); ctx.moveTo(x - 45, by + 60); ctx.quadraticCurveTo(x - 40, by + 120, x, by + 120); ctx.quadraticCurveTo(x + 40, by + 120, x + 45, by + 60); ctx.moveTo(x, by + 120); ctx.lineTo(x, by + 20); });
            const q = seg(p, .55, 1), bob = Math.sin(t * 2) * 6;                   // kaua
            N(q, 3)(() => { const x = cx - 260, y = cy + 300 + bob; ctx.moveTo(x - 50, y + 30); ctx.quadraticCurveTo(x - 70, y - 40, x - 20, y - 60); ctx.lineTo(x + 5, y - 80); ctx.lineTo(x - 8, y - 50); ctx.quadraticCurveTo(x + 50, y - 20, x + 30, y + 30); ctx.closePath(); });
        },
        guru(cx, cy, p, t) {
            figure(cx, cy, .95, p, t);
            const q = seg(p, .5, 1);                                               // haath me pustak
            N(q, 4)(() => { const x = cx + 210, y = cy - 40; ctx.moveTo(x - 70, y); ctx.lineTo(x, y + 20); ctx.lineTo(x + 70, y); ctx.lineTo(x + 70, y + 90); ctx.lineTo(x, y + 110); ctx.lineTo(x - 70, y + 90); ctx.closePath(); ctx.moveTo(x, y + 20); ctx.lineTo(x, y + 110); });
        },
        surya(cx, cy, p, t) { orb(cx, cy - 40, 170, p, t, 'surya'); glow(cx, cy - 40, 340, AC[1], .18 * p); },
        chandra(cx, cy, p, t) { orb(cx, cy - 40, 170, p, t, 'chandra'); for (let i = 0; i < 6; i++) fillGlow(() => ctx.arc(cx - 300 + hash(i) * 600, cy - 380 + hash(i + 4) * 600, 4 + (i % 3) * 2, 0, TAU), '#fff', seg(p, .5, 1) * (.4 + .6 * Math.abs(Math.sin(t + i)))); },
        mangal(cx, cy, p, t) { orb(cx - 20, cy, 160, p, t, 'mangal'); },
        shukra(cx, cy, p, t) { orb(cx, cy - 80, 160, p, t, 'shukra'); },
        budh(cx, cy, p, t) { orb(cx, cy - 40, 150, p, t, 'budh'); },
        rahu(cx, cy, p, t) { ICON.grahan(cx, cy, p, t, 'surya'); },
        ketu(cx, cy, p, t) { ICON.grahan(cx, cy, p, t, 'chandra'); },
        grahan(cx, cy, p, t, body = 'surya') {                                 // surya / chandra par chhaya
            const y = cy - 40, r = 190, sun = body !== 'chandra';
            if (sun) { NA(p, 5)(ARC(cx, y, r)); N(seg(p, .3, 1), 3)(() => { for (let i = 0; i < 16; i++) { const a = i * TAU / 16 + t * .15; ctx.moveTo(cx + Math.cos(a) * r * 1.15, y + Math.sin(a) * r * 1.15); ctx.lineTo(cx + Math.cos(a) * r * 1.4, y + Math.sin(a) * r * 1.4); } }); }
            else { N(p, 5)(ARC(cx, y, r)); fillGlow(() => ctx.arc(cx, y, r - 8, 0, TAU), 'rgba(223,234,255,.25)', p); }
            const m = ease(seg(p, .35, 1)), mx = lerp(cx - 380, cx + 40 * Math.sin(t * .4), m);
            ctx.save(); ctx.beginPath(); ctx.arc(cx, y, r - 4, 0, TAU); ctx.clip();
            fillGlow(() => ctx.arc(mx, y, r * .98, 0, TAU), sun ? 'rgba(10,6,4,.96)' : 'rgba(120,20,20,.75)', m);
            ctx.restore();
            if (m > .9) glow(cx, y, r * 1.6, AC[1], .22);
        },
        // ----- tyohar / vrat -----
        diya(cx, cy, p, t) {
            N(p, 5)(() => { ctx.moveTo(cx - 200, cy + 60); ctx.quadraticCurveTo(cx, cy + 260, cx + 200, cy + 60); ctx.quadraticCurveTo(cx + 230, cy + 40, cx + 250, cy + 10); ctx.moveTo(cx - 200, cy + 60); ctx.quadraticCurveTo(cx, cy + 110, cx + 200, cy + 60); });
            flame(cx + 240, cy - 40, 1.4, t, seg(p, .6, 1));
        },
        kite(cx, cy, p, t) {
            const sw = Math.sin(t * 1.5) * 18, x = cx + sw, y = cy - 120;
            N(p, 5)(() => { ctx.moveTo(x, y - 230); ctx.lineTo(x + 170, y); ctx.lineTo(x, y + 230); ctx.lineTo(x - 170, y); ctx.closePath(); ctx.moveTo(x, y - 230); ctx.lineTo(x, y + 230); ctx.moveTo(x - 170, y); ctx.quadraticCurveTo(x, y - 90, x + 170, y); });
            NA(seg(p, .4, 1), 3)(() => { ctx.moveTo(x, y + 230); ctx.bezierCurveTo(x - 80, y + 330, x + 90, y + 400, x - 30 + sw, y + 520); });
            orb(cx + 330, cy - 420, 70, seg(p, .5, 1), t, 'surya');
        },
        shivling(cx, cy, p, t) {
            N(p, 5)(() => { ctx.ellipse(cx, cy + 180, 260, 70, 0, 0, TAU); ctx.moveTo(cx + 260, cy + 180); ctx.lineTo(cx + 380, cy + 160); ctx.moveTo(cx - 110, cy + 160); ctx.lineTo(cx - 110, cy - 120); ctx.quadraticCurveTo(cx - 110, cy - 280, cx, cy - 280); ctx.quadraticCurveTo(cx + 110, cy - 280, cx + 110, cy - 120); ctx.lineTo(cx + 110, cy + 160); });
            NA(seg(p, .5, 1), 4)(() => { for (const dy of [-150, -115, -80]) { ctx.moveTo(cx - 80, cy + dy); ctx.lineTo(cx + 80, cy + dy); } });
            fillGlow(() => ctx.arc(cx, cy - 115, 12, 0, TAU), '#ff6b6b', seg(p, .8, 1));
            for (let i = 0; i < 5; i++) { const q = (t * .6 + i / 5) % 1; fillGlow(() => ctx.arc(cx + (hash(i) - .5) * 40, cy - 420 + q * 140, 7, 0, TAU), 'rgba(190,235,255,.9)', seg(p, .7, 1) * (1 - q)); }
            N(seg(p, .6, 1), 4)(() => { ctx.moveTo(cx - 40, cy - 470); ctx.quadraticCurveTo(cx, cy - 430, cx + 40, cy - 470); ctx.moveTo(cx - 40, cy - 470); ctx.lineTo(cx + 40, cy - 470); });
        },
        kalash(cx, cy, p, t) {
            N(p, 5)(() => { ctx.moveTo(cx - 90, cy - 120); ctx.quadraticCurveTo(cx - 250, cy + 40, cx - 120, cy + 250); ctx.lineTo(cx + 120, cy + 250); ctx.quadraticCurveTo(cx + 250, cy + 40, cx + 90, cy - 120); ctx.closePath(); ctx.moveTo(cx - 110, cy - 150); ctx.lineTo(cx + 110, cy - 150); });
            NA(seg(p, .4, 1), 4)(() => { for (let i = -2; i <= 2; i++) { ctx.moveTo(cx + i * 40, cy - 150); ctx.quadraticCurveTo(cx + i * 70, cy - 260, cx + i * 95, cy - 220); } ctx.ellipse(cx, cy - 250, 60, 70, 0, 0, TAU); });
            N(seg(p, .6, 1), 3)(() => { ctx.moveTo(cx - 60, cy + 60); ctx.lineTo(cx + 60, cy + 60); ctx.moveTo(cx, cy); ctx.lineTo(cx, cy + 120); });
        },
        holi(cx, cy, p, t) {
            ICON.diya(cx, cy + 120, p, t);
            const cols = ['255,90,140', '90,200,255', '255,215,80', '120,255,150'];
            for (let i = 0; i < 4; i++) { const a = i * TAU / 4 + .4, r = 220 + 30 * Math.sin(t + i), q = seg(p, .3 + i * .1, .8 + i * .05); glow(cx + Math.cos(a) * r, cy - 200 + Math.sin(a) * r * .6, 170 * q, cols[i], .5 * q); }
        },
        dhanush(cx, cy, p, t) {
            N(p, 5)(() => { ctx.moveTo(cx - 60, cy - 380); ctx.quadraticCurveTo(cx + 300, cy - 60, cx - 60, cy + 300); ctx.moveTo(cx - 60, cy - 380); ctx.lineTo(cx - 60, cy + 300); });
            const pull = seg(p, .5, 1);
            NA(pull, 5)(() => { ctx.moveTo(cx - 60 - 90 * pull, cy - 40); ctx.lineTo(cx + 320, cy - 40); ctx.moveTo(cx + 320, cy - 40); ctx.lineTo(cx + 280, cy - 70); ctx.moveTo(cx + 320, cy - 40); ctx.lineTo(cx + 280, cy - 10); });
        },
        gada(cx, cy, p, t) {
            ctx.save(); ctx.translate(cx, cy); ctx.rotate(-.35 + Math.sin(t) * .03); ctx.translate(-cx, -cy);
            N(p, 5)(() => { ctx.ellipse(cx, cy - 200, 120, 150, 0, 0, TAU); ctx.moveTo(cx - 20, cy - 50); ctx.lineTo(cx - 20, cy + 330); ctx.moveTo(cx + 20, cy - 50); ctx.lineTo(cx + 20, cy + 330); });
            NA(seg(p, .4, 1), 3)(() => { for (const dy of [-280, -200, -120]) { ctx.moveTo(cx - 105, cy + dy); ctx.quadraticCurveTo(cx, cy + dy + 25, cx + 105, cy + dy); } });
            ctx.restore();
        },
        rakhi(cx, cy, p, t) {
            N(p, 4)(() => { ctx.moveTo(cx - 420, cy + 20); ctx.bezierCurveTo(cx - 200, cy - 20, cx + 200, cy + 60, cx + 420, cy + 20); });
            const r = 120 + 6 * Math.sin(t * 2);
            NA(seg(p, .3, 1), 5)(() => { for (let i = 0; i < 8; i++) { const a = i * TAU / 8 + t * .2; ctx.moveTo(cx, cy); ctx.quadraticCurveTo(cx + Math.cos(a + .4) * r, cy + Math.sin(a + .4) * r, cx + Math.cos(a) * r * 1.2, cy + Math.sin(a) * r * 1.2); } });
            N(seg(p, .5, 1), 4)(ARC(cx, cy, 50));
        },
        matki(cx, cy, p, t) {
            const sw = Math.sin(t * 1.2) * .06;
            ctx.save(); ctx.translate(cx, cy - 420); ctx.rotate(sw); ctx.translate(-cx, -(cy - 420));
            N(p, 4)(() => { ctx.moveTo(cx, cy - 560); ctx.lineTo(cx, cy - 300); ctx.moveTo(cx - 70, cy - 300); ctx.quadraticCurveTo(cx - 230, cy - 160, cx - 90, cy); ctx.lineTo(cx + 90, cy); ctx.quadraticCurveTo(cx + 230, cy - 160, cx + 70, cy - 300); ctx.closePath(); });
            ctx.restore();
            NA(seg(p, .4, 1), 5)(() => { ctx.moveTo(cx - 330, cy + 220); ctx.lineTo(cx + 330, cy + 120); });
            N(seg(p, .6, 1), 3)(() => { for (let i = 0; i < 6; i++) { const x = lerp(cx - 260, cx + 220, i / 5), y = lerp(cy + 205, cy + 135, i / 5); ctx.moveTo(x + 10, y); ctx.arc(x, y, 10, 0, TAU); } });
            orb(cx + 330, cy + 30, 34, seg(p, .7, 1), t, 'mor');
        },
        ganesh(cx, cy, p, t) {                                                   // modak ki thaali + ॐ
            glowText('ॐ', cx, cy - 300, 260, GOLD, GOLD_RGB, out(seg(p, .1, .7)), 700);
            N(p, 5)(() => { ctx.ellipse(cx, cy + 200, 300, 60, 0, 0, TAU); });
            for (let i = 0; i < 3; i++) { const x = cx - 120 + i * 120; N(seg(p, .3 + i * .15, .8 + i * .07), 4)(() => { ctx.moveTo(x - 60, cy + 160); ctx.quadraticCurveTo(x - 60, cy + 60, x, cy); ctx.quadraticCurveTo(x + 60, cy + 60, x + 60, cy + 160); ctx.closePath(); ctx.moveTo(x - 30, cy + 155); ctx.quadraticCurveTo(x - 15, cy + 60, x, cy + 10); ctx.moveTo(x + 30, cy + 155); ctx.quadraticCurveTo(x + 15, cy + 60, x, cy + 10); }); }
        },
        pitru(cx, cy, p, t) {                                                    // jal dete haath + kush + kaua
            N(p, 5)(() => { ctx.moveTo(cx - 230, cy - 60); ctx.quadraticCurveTo(cx - 100, cy + 40, cx, cy - 30); ctx.quadraticCurveTo(cx + 100, cy + 40, cx + 230, cy - 60); ctx.moveTo(cx - 230, cy - 60); ctx.lineTo(cx - 260, cy - 160); ctx.moveTo(cx + 230, cy - 60); ctx.lineTo(cx + 260, cy - 160); });
            for (let i = 0; i < 7; i++) { const q = (t * 1.1 + i / 7) % 1; fillGlow(() => ctx.arc(cx + Math.sin(i) * 12, cy + 10 + q * 260, 7, 0, TAU), 'rgba(190,235,255,.9)', seg(p, .6, 1) * (1 - q)); }
            NA(seg(p, .4, 1), 3)(() => { for (let i = -3; i <= 3; i++) { ctx.moveTo(cx + i * 30, cy + 300); ctx.quadraticCurveTo(cx + i * 45, cy + 200, cx + i * 60, cy + 140); } });
            ICON.crow(cx + 300, cy + 260, seg(p, .6, 1), t);
        },
        crow(x, y, p, t) { const bob = Math.sin(t * 2) * 6; N(p, 3)(() => { y += bob; ctx.moveTo(x - 50, y + 30); ctx.quadraticCurveTo(x - 70, y - 40, x - 20, y - 60); ctx.lineTo(x + 5, y - 80); ctx.lineTo(x - 8, y - 50); ctx.quadraticCurveTo(x + 50, y - 20, x + 30, y + 30); ctx.closePath(); }); },
        lakshmi(cx, cy, p, t) {                                                  // kamal + sikke
            N(p, 5)(() => { for (let i = -2; i <= 2; i++) { const a = i * .42; ctx.save(); ctx.translate(cx, cy + 120); ctx.rotate(a); ctx.moveTo(0, 0); ctx.quadraticCurveTo(-90, -150, 0, -290); ctx.quadraticCurveTo(90, -150, 0, 0); ctx.restore(); } });
            N(seg(p, .4, 1), 4)(() => { ctx.ellipse(cx, cy + 140, 300, 50, 0, 0, TAU); });
            for (let i = 0; i < 6; i++) { const q = (t * .45 + i / 6) % 1; NA(seg(p, .6, 1) * (1 - q), 3)(() => { ctx.ellipse(cx - 250 + hash(i) * 500, cy - 380 + q * 400, 26, 26 * Math.abs(Math.cos(t * 3 + i)) + 4, 0, 0, TAU); }); }
        },
        parvat(cx, cy, p, t) {                                                   // Govardhan — ungli par parvat
            const lift = Math.sin(t * 1.4) * 8;
            N(p, 5)(() => { ctx.moveTo(cx - 360, cy - 80 + lift); ctx.lineTo(cx - 170, cy - 330 + lift); ctx.lineTo(cx - 40, cy - 200 + lift); ctx.lineTo(cx + 90, cy - 380 + lift); ctx.lineTo(cx + 360, cy - 80 + lift); ctx.closePath(); });
            NA(seg(p, .5, 1), 5)(() => { ctx.moveTo(cx, cy - 75 + lift); ctx.lineTo(cx, cy + 300); ctx.moveTo(cx - 40, cy + 300); ctx.quadraticCurveTo(cx, cy + 200, cx + 40, cy + 300); });
        },
        karva(cx, cy, p, t) {                                                    // chaand + chhalni
            orb(cx + 150, cy - 330, 110, p, t, 'chandra');
            N(seg(p, .3, 1), 5)(ARC(cx - 60, cy + 40, 200));
            N(seg(p, .5, 1), 2)(() => { for (let i = -4; i <= 4; i++) { const w = Math.sqrt(1 - (i / 5) ** 2) * 190; ctx.moveTo(cx - 60 - w, cy + 40 + i * 38); ctx.lineTo(cx - 60 + w, cy + 40 + i * 38); ctx.moveTo(cx - 60 + i * 38, cy + 40 - w); ctx.lineTo(cx - 60 + i * 38, cy + 40 + w); } });
        },
        tulsi(cx, cy, p, t) {
            N(p, 5)(() => { ctx.moveTo(cx - 170, cy + 80); ctx.lineTo(cx - 130, cy + 300); ctx.lineTo(cx + 130, cy + 300); ctx.lineTo(cx + 170, cy + 80); ctx.closePath(); ctx.moveTo(cx, cy + 80); ctx.lineTo(cx, cy - 220); });
            for (let i = 0; i < 8; i++) { const side = i % 2 ? 1 : -1, y = cy + 40 - i * 34, sw = Math.sin(t * 1.5 + i) * .08; NA(seg(p, .3 + i * .07, .7 + i * .04), 3)(() => { ctx.save(); ctx.translate(cx, y); ctx.rotate(side * (.9 + sw)); ctx.moveTo(0, 0); ctx.quadraticCurveTo(28, -22, 70 - i * 4, 0); ctx.quadraticCurveTo(28, 22, 0, 0); ctx.restore(); }); }
        },
        vat(cx, cy, p, t) {                                                      // bargad
            N(p, 5)(() => { ctx.moveTo(cx - 40, cy + 300); ctx.lineTo(cx - 30, cy - 60); ctx.moveTo(cx + 40, cy + 300); ctx.lineTo(cx + 30, cy - 60); for (const dx of [-200, -120, 120, 200]) { ctx.moveTo(cx + dx, cy - 40); ctx.lineTo(cx + dx * 1.05, cy + 300); } });
            NA(seg(p, .3, 1), 4)(() => { for (const [dx, dy, r] of [[0, -250, 170], [-200, -150, 130], [200, -150, 130], [-110, -330, 110], [110, -330, 110]]) { ctx.moveTo(cx + dx + r, cy + dy); ctx.arc(cx + dx, cy + dy, r, 0, TAU); } });
            N(seg(p, .6, 1), 3)(() => { ctx.moveTo(cx - 130, cy + 30); ctx.bezierCurveTo(cx - 40, cy + 70, cx + 40, cy - 10, cx + 130, cy + 30); });
        },
        pustak(cx, cy, p, t) {                                                   // Guru Purnima — pustak + poora chaand
            orb(cx + 230, cy - 360, 90, p, t, 'chandra');
            N(seg(p, .2, 1), 5)(() => { ctx.moveTo(cx, cy - 40); ctx.quadraticCurveTo(cx - 160, cy - 110, cx - 330, cy - 60); ctx.lineTo(cx - 330, cy + 200); ctx.quadraticCurveTo(cx - 160, cy + 150, cx, cy + 220); ctx.quadraticCurveTo(cx + 160, cy + 150, cx + 330, cy + 200); ctx.lineTo(cx + 330, cy - 60); ctx.quadraticCurveTo(cx + 160, cy - 110, cx, cy - 40); ctx.lineTo(cx, cy + 220); });
            NA(seg(p, .5, 1), 2)(() => { for (let i = 0; i < 4; i++) { ctx.moveTo(cx - 280, cy - 10 + i * 45); ctx.quadraticCurveTo(cx - 150, cy - 50 + i * 45, cx - 50, cy - 10 + i * 45); ctx.moveTo(cx + 50, cy - 10 + i * 45); ctx.quadraticCurveTo(cx + 150, cy - 50 + i * 45, cx + 280, cy - 10 + i * 45); } });
        },
        naag(cx, cy, p, t) {
            const w = Math.sin(t * 2) * 12;
            N(p, 6, 4000)(() => { ctx.moveTo(cx - 300, cy + 280); ctx.bezierCurveTo(cx - 100, cy + 200 + w, cx + 200, cy + 320 - w, cx + 150, cy + 120); ctx.bezierCurveTo(cx + 100, cy - 60, cx - 120, cy + 20, cx - 40, cy - 160); ctx.quadraticCurveTo(cx + 40, cy - 300, cx + 120, cy - 240); });
            NA(seg(p, .6, 1), 4)(() => { ctx.ellipse(cx + 120, cy - 250, 120, 70, -.2, Math.PI * 1.05, Math.PI * 1.95); });
        },
        kheer(cx, cy, p, t) {                                                    // Sharad Purnima — chaand + kheer
            orb(cx + 200, cy - 350, 120, p, t, 'chandra');
            N(seg(p, .3, 1), 5)(() => { ctx.moveTo(cx - 260, cy + 40); ctx.quadraticCurveTo(cx, cy + 340, cx + 260, cy + 40); ctx.closePath(); ctx.moveTo(cx - 120, cy + 270); ctx.lineTo(cx + 120, cy + 270); });
            for (let i = 0; i < 3; i++) N(seg(p, .6, 1), 3)(() => { const x = cx - 80 + i * 80, o = Math.sin(t * 2 + i) * 15; ctx.moveTo(x, cy - 10); ctx.bezierCurveTo(x - 30 + o, cy - 70, x + 30 - o, cy - 110, x, cy - 170); });
        },
        swastik(cx, cy, p, t) {                                                  // naya saal — toran + swastik
            N(p, 4)(() => { ctx.moveTo(cx - 420, cy - 430); ctx.quadraticCurveTo(cx, cy - 330, cx + 420, cy - 430); });
            for (let i = 0; i < 9; i++) NA(seg(p, .2 + i * .05, .6 + i * .04), 3)(() => { const x = cx - 360 + i * 90, y = cy - 430 + Math.sin((i / 8) * Math.PI) * 75; ctx.moveTo(x, y); ctx.quadraticCurveTo(x - 25, y + 50, x, y + 90); ctx.quadraticCurveTo(x + 25, y + 50, x, y); });
            ctx.save(); ctx.translate(cx, cy + 20); ctx.rotate(Math.sin(t * .5) * .03); const s = 150;
            N(seg(p, .3, 1), 7)(() => { ctx.moveTo(0, -s); ctx.lineTo(0, s); ctx.moveTo(-s, 0); ctx.lineTo(s, 0); ctx.moveTo(0, -s); ctx.lineTo(s, -s); ctx.moveTo(s, 0); ctx.lineTo(s, s); ctx.moveTo(0, s); ctx.lineTo(-s, s); ctx.moveTo(-s, 0); ctx.lineTo(-s, -s); });
            for (const [x, y] of [[-s / 2, -s / 2], [s / 2, -s / 2], [s / 2, s / 2], [-s / 2, s / 2]]) fillGlow(() => ctx.arc(x, y, 12, 0, TAU), GOLD, seg(p, .8, 1));
            ctx.restore();
        },
        // ----- asar (jeevan ke kshetra) -----
        kaam(cx, cy, p, t) { N(p, 5)(() => { ctx.roundRect(cx - 230, cy - 120, 460, 300, 30); ctx.moveTo(cx - 80, cy - 120); ctx.lineTo(cx - 80, cy - 190); ctx.lineTo(cx + 80, cy - 190); ctx.lineTo(cx + 80, cy - 120); ctx.moveTo(cx - 230, cy); ctx.lineTo(cx + 230, cy); }); NA(seg(p, .5, 1), 5)(() => { ctx.moveTo(cx - 260, cy + 330); ctx.lineTo(cx - 80, cy + 260); ctx.lineTo(cx + 40, cy + 300); ctx.lineTo(cx + 260, cy + 200); ctx.moveTo(cx + 260, cy + 200); ctx.lineTo(cx + 200, cy + 200); ctx.moveTo(cx + 260, cy + 200); ctx.lineTo(cx + 250, cy + 255); }); },
        paisa(cx, cy, p, t) { for (let i = 0; i < 5; i++) N(seg(p, i * .12, .5 + i * .1), 4)(() => { const y = cy + 220 - i * 60; ctx.ellipse(cx - 120, y, 110, 30, 0, 0, TAU); }); for (let i = 0; i < 3; i++) NA(seg(p, .3 + i * .15, .8 + i * .07), 4)(() => { const y = cy + 220 - i * 60; ctx.ellipse(cx + 140, y, 110, 30, 0, 0, TAU); }); const q = (t * .6) % 1; NA(seg(p, .7, 1) * (1 - q), 4)(() => ctx.ellipse(cx + 140, cy - 260 + q * 240, 50, 50 * Math.abs(Math.cos(t * 4)) + 6, 0, 0, TAU)); },
        rishta(cx, cy, p, t) { NA(p, 6)(ARC(cx - 80, cy, 140)); N(seg(p, .2, 1), 6)(ARC(cx + 80, cy, 140)); const b = 1 + .06 * Math.sin(t * 3); N(seg(p, .6, 1), 4)(() => { const x = cx, y = cy - 270, s = 50 * b; ctx.moveTo(x, y + s * .9); ctx.bezierCurveTo(x - s * 1.5, y - s * .1, x - s * .65, y - s * 1.2, x, y - s * .4); ctx.bezierCurveTo(x + s * .65, y - s * 1.2, x + s * 1.5, y - s * .1, x, y + s * .9); }); },
        sehat(cx, cy, p, t) { figure(cx, cy + 40, .8, p, t, { halo: false }); const q = seg(p, .4, 1); NA(q, 4, 2000)(() => { const y = cy - 360; ctx.moveTo(cx - 300, y); ctx.lineTo(cx - 120, y); ctx.lineTo(cx - 80, y - 60); ctx.lineTo(cx - 30, y + 60); ctx.lineTo(cx + 20, y - 100); ctx.lineTo(cx + 60, y); ctx.lineTo(cx + 300, y); }); },
        ghar(cx, cy, p, t) { N(p, 5)(() => { ctx.moveTo(cx - 280, cy - 20); ctx.lineTo(cx, cy - 280); ctx.lineTo(cx + 280, cy - 20); ctx.moveTo(cx - 220, cy - 60); ctx.lineTo(cx - 220, cy + 280); ctx.lineTo(cx + 220, cy + 280); ctx.lineTo(cx + 220, cy - 60); ctx.moveTo(cx - 50, cy + 280); ctx.lineTo(cx - 50, cy + 120); ctx.lineTo(cx + 50, cy + 120); ctx.lineTo(cx + 50, cy + 280); }); const lit = seg(p, .6, 1); fillGlow(() => { ctx.rect(cx - 170, cy + 10, 80, 70); ctx.rect(cx + 90, cy + 10, 80, 70); }, `rgba(${GOLD_RGB},${.35 + .2 * Math.sin(t * 2)})`, lit); },
        man(cx, cy, p, t) { N(p, 5)(() => { ctx.moveTo(cx - 60, cy + 280); ctx.lineTo(cx - 60, cy + 150); ctx.quadraticCurveTo(cx - 230, cy + 120, cx - 200, cy - 80); ctx.quadraticCurveTo(cx - 170, cy - 290, cx + 20, cy - 290); ctx.quadraticCurveTo(cx + 220, cy - 280, cx + 210, cy - 60); ctx.lineTo(cx + 260, cy + 40); ctx.lineTo(cx + 200, cy + 60); ctx.lineTo(cx + 190, cy + 180); ctx.lineTo(cx + 60, cy + 180); ctx.lineTo(cx + 60, cy + 280); }); const q = seg(p, .5, 1); NA(q, 4)(() => { for (let i = 0; i < 3; i++) { const r = 40 + i * 35 + 6 * Math.sin(t * 2 + i); ctx.moveTo(cx + r, cy - 110); ctx.arc(cx, cy - 110, r, 0, TAU); } }); },
        yatra(cx, cy, p, t) { N(p, 5, 4000)(() => { ctx.moveTo(cx - 320, cy + 300); ctx.bezierCurveTo(cx - 100, cy + 200, cx - 300, cy - 20, cx - 20, cy - 80); ctx.bezierCurveTo(cx + 220, cy - 130, cx + 80, cy - 280, cx + 300, cy - 330); }); const q = ease(seg(p, .4, 1)); NA(q, 4)(() => { const x = lerp(cx - 300, cx + 280, q), y = lerp(cy + 290, cy - 320, q); ctx.moveTo(x, y - 40); ctx.arc(x, y - 70, 30, Math.PI * .5, Math.PI * 2.5); ctx.moveTo(x, y - 40); ctx.lineTo(x, y + 10); }); },
        padhai(cx, cy, p, t) { ICON.pustak(cx, cy + 60, p, t); },
        // ----- upay -----
        jal(cx, cy, p, t) { N(p, 5)(() => { ctx.moveTo(cx - 60, cy - 330); ctx.quadraticCurveTo(cx - 180, cy - 200, cx - 90, cy - 110); ctx.lineTo(cx + 90, cy - 110); ctx.quadraticCurveTo(cx + 180, cy - 200, cx + 60, cy - 330); ctx.closePath(); ctx.moveTo(cx + 90, cy - 300); ctx.lineTo(cx + 170, cy - 340); }); for (let i = 0; i < 8; i++) { const q = (t * 1.2 + i / 8) % 1; fillGlow(() => ctx.arc(cx + 172 + Math.sin(i) * 8, cy - 330 + q * 560, 7, 0, TAU), 'rgba(190,235,255,.95)', seg(p, .5, 1) * (1 - q * .7)); } N(seg(p, .5, 1), 4)(() => ctx.ellipse(cx + 170, cy + 260, 180, 40, 0, 0, TAU)); },
        daan(cx, cy, p, t) { N(p, 5)(() => { ctx.moveTo(cx - 300, cy + 80); ctx.quadraticCurveTo(cx - 140, cy + 200, cx, cy + 120); ctx.quadraticCurveTo(cx + 140, cy + 200, cx + 300, cy + 80); ctx.moveTo(cx - 180, cy + 40); ctx.quadraticCurveTo(cx, cy + 180, cx + 180, cy + 40); ctx.closePath(); }); for (let i = 0; i < 12; i++) fillGlow(() => ctx.arc(cx - 120 + hash(i) * 240, cy + 40 - hash(i + 3) * 60, 7, 0, TAU), GOLD, seg(p, .5 + i * .03, .9)); },
        mantra(cx, cy, p, t) { glowText('ॐ', cx, cy - 80, 300, GOLD, GOLD_RGB, out(seg(p, 0, .7)), 700); N(seg(p, .3, 1), 3, 4000)(() => { for (let i = 0; i < 27; i++) { const a = i * TAU / 27 + t * .3, x = cx + Math.cos(a) * 280, y = cy - 80 + Math.sin(a) * 280; ctx.moveTo(x + 12, y); ctx.arc(x, y, 12, 0, TAU); } }); },
        peepal(cx, cy, p, t) { const sw = Math.sin(t * 1.2) * .05; ctx.save(); ctx.translate(cx, cy + 260); ctx.rotate(sw); ctx.translate(-cx, -(cy + 260)); N(p, 5)(() => { ctx.moveTo(cx, cy + 260); ctx.lineTo(cx, cy + 150); ctx.bezierCurveTo(cx - 330, cy + 60, cx - 200, cy - 280, cx, cy - 380); ctx.bezierCurveTo(cx + 200, cy - 280, cx + 330, cy + 60, cx, cy + 150); }); NA(seg(p, .4, 1), 3)(() => { ctx.moveTo(cx, cy + 150); ctx.lineTo(cx, cy - 360); for (let i = 1; i <= 4; i++) { const y = cy + 150 - i * 100; ctx.moveTo(cx, y); ctx.lineTo(cx - 150 + i * 20, y - 70); ctx.moveTo(cx, y); ctx.lineTo(cx + 150 - i * 20, y - 70); } }); ctx.restore(); },
        roti(cx, cy, p, t) { N(p, 5)(() => ctx.ellipse(cx - 60, cy + 120, 210, 60, 0, 0, TAU)); NA(seg(p, .3, 1), 3)(() => { for (let i = 0; i < 5; i++) { const x = cx - 180 + i * 60; ctx.moveTo(x, cy + 105); ctx.arc(x, cy + 110, 6, 0, TAU); } }); ICON.crow(cx + 230, cy + 60, seg(p, .5, 1), t); ICON.crow(cx - 300, cy - 200, seg(p, .65, 1), t + 1); },
        // ----- extra -----
        save(cx, cy, p, t) { N(p, 6)(() => { ctx.moveTo(cx - 120, cy - 200); ctx.lineTo(cx + 120, cy - 200); ctx.lineTo(cx + 120, cy + 200); ctx.lineTo(cx, cy + 100); ctx.lineTo(cx - 120, cy + 200); ctx.closePath(); }); fillGlow(() => { ctx.moveTo(cx - 120, cy - 200); ctx.lineTo(cx + 120, cy - 200); ctx.lineTo(cx + 120, cy + 200); ctx.lineTo(cx, cy + 100); ctx.lineTo(cx - 120, cy + 200); ctx.closePath(); }, `rgba(${GOLD_RGB},.35)`, seg(p, .6, 1) * (.6 + .4 * Math.sin(t * 3))); },
        calendar(cx, cy, p, t, it) {                                             // tyohar: calendar ka panna palatkar is din par
            N(p, 5)(() => { ctx.roundRect(cx - 230, cy - 260, 460, 500, 34); ctx.moveTo(cx - 230, cy - 140); ctx.lineTo(cx + 230, cy - 140); ctx.moveTo(cx - 120, cy - 300); ctx.lineTo(cx - 120, cy - 220); ctx.moveTo(cx + 120, cy - 300); ctx.lineTo(cx + 120, cy - 220); });
            const f = seg(p, .45, .9);
            if (f > 0 && f < 1) { ctx.save(); ctx.translate(cx, cy - 140); ctx.scale(1, Math.cos(f * Math.PI)); N(1, 4)(() => ctx.rect(-220, 0, 440, 370)); ctx.restore(); }
            const q = seg(p, .85, 1);
            glowText(str(it?.day_num), cx, cy + 50, 210, '#fff1d0', AC[1], out(q), 800, UI);
            glowText(str(it?.month_label), cx, cy - 200, 52, GOLD, GOLD_RGB, out(seg(p, .3, .7)), 700);
            glowText(str(it?.weekday_label), cx, cy + 190, 46, GOLD, GOLD_RGB, out(q), 700);
        },
        mor(cx, cy, p, t) { NA(p, 3)(() => ctx.ellipse(cx, cy, 34, 52, .5, 0, TAU)); fillGlow(() => ctx.ellipse(cx, cy, 14, 22, .5, 0, TAU), 'rgba(80,140,255,.8)', p); },
    };
    function flame(x, y, s, t, a = 1) {
        if (a <= 0) return;
        const f = 1 + .08 * Math.sin(t * 13) + .05 * Math.sin(t * 7.3);
        glow(x, y, 120 * s, '255,170,60', .45 * a);
        fillGlow(() => { ctx.moveTo(x, y - 70 * s * f); ctx.quadraticCurveTo(x + 32 * s, y - 10 * s, x, y + 20 * s); ctx.quadraticCurveTo(x - 32 * s, y - 10 * s, x, y - 70 * s * f); }, '#ffb347', a);
        fillGlow(() => { ctx.moveTo(x, y - 40 * s * f); ctx.quadraticCurveTo(x + 15 * s, y - 2 * s, x, y + 14 * s); ctx.quadraticCurveTo(x - 15 * s, y - 2 * s, x, y - 40 * s * f); }, '#fff3c4', a);
    }

    // ---------------- "kya ho raha hai" ke khaas drishya ----------------
    function wheel(cx, cy, R, p, t, it) {                                    // gochar: grah from → to rashi
        const names = it.rashi_names || [], fi = it.from_index, ti = it.to_index;
        N(p, 4, 4000)(ARC(cx, cy, R)); N(seg(p, .2, 1), 2, 4000)(ARC(cx, cy, R * .62));
        N(seg(p, .3, 1), 2)(() => { for (let i = 0; i < 12; i++) { const a = -Math.PI / 2 + i * TAU / 12; ctx.moveTo(cx + Math.cos(a) * R * .62, cy + Math.sin(a) * R * .62); ctx.lineTo(cx + Math.cos(a) * R, cy + Math.sin(a) * R); } });
        const mid = i => -Math.PI / 2 + (i + .5) * TAU / 12;
        const tp = out(seg(p, .5, .9));
        names.forEach((n, i) => {
            const a = mid(i), on = i === fi || i === ti;
            ctx.save(); ctx.globalAlpha = tp * (on ? 1 : .55); ctx.font = `${on ? 800 : 600} ${on ? 34 : 26}px ${FONT}`; ctx.fillStyle = i === ti ? AC[0] : on ? '#fff' : GOLD; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            if (on) { ctx.shadowColor = `rgba(${AC[1]},.9)`; ctx.shadowBlur = 20; }
            ctx.fillText(n, cx + Math.cos(a) * R * .81, cy + Math.sin(a) * R * .81); ctx.restore();
        });
        if (fi == null || ti == null) return;
        let d = ti - fi; if (d > 6) d -= 12; if (d < -6) d += 12;
        const m = ease(seg(p, .8, 1.6)), a = mid(fi) + d * TAU / 12 * m, r = R * 1.18;
        neon(() => { ctx.arc(cx, cy, r, mid(fi), a, d < 0); }, seg(p, .8, 1.6) > 0 ? 1 : 0, 3, AC[0], AC[1]);
        orb(cx + Math.cos(a) * r, cy + Math.sin(a) * r, 48, 1, t, it.grah);
    }
    function hourglass(cx, cy, s, p, t) {
        N(p, 5)(() => { ctx.moveTo(cx - 130 * s, cy - 210 * s); ctx.lineTo(cx + 130 * s, cy - 210 * s); ctx.moveTo(cx - 130 * s, cy + 210 * s); ctx.lineTo(cx + 130 * s, cy + 210 * s);
            ctx.moveTo(cx - 105 * s, cy - 190 * s); ctx.lineTo(cx - 10 * s, cy); ctx.lineTo(cx - 105 * s, cy + 190 * s); ctx.moveTo(cx + 105 * s, cy - 190 * s); ctx.lineTo(cx + 10 * s, cy); ctx.lineTo(cx + 105 * s, cy + 190 * s); });
        const q = seg(p, .6, 1); if (q <= 0) return;
        const k = .25 + .5 * ((t * .07) % 1);                                 // kitni ret neeche aa chuki (0..1)
        ctx.save(); ctx.globalAlpha = q; ctx.fillStyle = 'rgba(214,150,60,.8)';
        const top = (1 - k) * 170 * s, half = h => 10 * s + (95 * s) * (h / (190 * s));
        ctx.beginPath(); ctx.moveTo(cx - half(top), cy - top); ctx.lineTo(cx + half(top), cy - top); ctx.lineTo(cx + 10 * s, cy - 4); ctx.lineTo(cx - 10 * s, cy - 4); ctx.fill();
        const bot = k * 150 * s; ctx.beginPath(); ctx.moveTo(cx - 105 * s, cy + 190 * s); ctx.lineTo(cx + 105 * s, cy + 190 * s); ctx.lineTo(cx + half(190 * s - bot), cy + 190 * s - bot); ctx.lineTo(cx - half(190 * s - bot), cy + 190 * s - bot); ctx.fill();
        ctx.fillRect(cx - 2, cy, 4, 190 * s - bot); ctx.restore();
    }
    function chaal(cx, cy, p, t, it) {                                       // vakri / margi: ret-ghadi + grah ki ulti / seedhi chaal
        hourglass(cx - 250, cy, .85, p, t);
        const x0 = cx + 30, x1 = cx + 400, y = cy - 120, margi = it.kind === 'margi';
        N(seg(p, .2, .7), 3)(() => { ctx.moveTo(x0, y + 120); ctx.lineTo(x1, y + 120); });
        const ph = seg(p, .5, 1.8);
        // margi: pehle peeche (vakri), ruk kar, phir aage. vakri: pehle aage, phir peeche.
        let x = margi ? lerp(x1 - 60, x0 + 60, ease(seg(ph, 0, .45))) : lerp(x0 + 60, x1 - 60, ease(seg(ph, 0, .45)));
        if (ph > .55) x = margi ? lerp(x0 + 60, x1 - 60, ease(seg(ph, .55, 1))) : lerp(x1 - 60, x0 + 60, ease(seg(ph, .55, 1)));
        orb(x, y, 60, seg(p, .3, .8), t, it.grah);
        const dir = ph > .55 ? (margi ? 1 : -1) : (margi ? -1 : 1), ax = (x0 + x1) / 2, a = out(seg(ph, .6, 1));
        neon(() => { ctx.moveTo(ax - 90 * dir, y + 190); ctx.lineTo(ax + 90 * dir, y + 190); ctx.moveTo(ax + 90 * dir, y + 190); ctx.lineTo(ax + 55 * dir, y + 165); ctx.moveTo(ax + 90 * dir, y + 190); ctx.lineTo(ax + 55 * dir, y + 215); }, a, 5, AC[0], AC[1]);
        figure(cx + 215, cy + 330, .42, seg(p, .2, 1), t);
    }

    // ---------------- likhavat ----------------
    function textLine(text, y, size, color = '#fff', weight = 700, maxW = 800) {   // "*shabd*" = sunehra
        const parts = noEmoji(text).split('*');
        let s = size;
        const width = () => { ctx.font = `${weight} ${s}px ${FONT}`; return parts.reduce((w, q) => w + ctx.measureText(q).width, 0); };
        while (width() > maxW && s > 28) s -= 2;
        let x = W / 2 - width() / 2;
        ctx.save(); ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        parts.forEach((q, i) => { ctx.fillStyle = i % 2 ? GOLD : color; ctx.fillText(q, x, y); x += ctx.measureText(q).width; });
        ctx.restore();
    }
    function subBox(lines, lt, delay = .25) {                                // neeche sunehri border wala box
        const a = out(seg(lt, delay, delay + .45)); if (a <= 0) return;
        const l0 = str(lines?.[0]), l1 = str(lines?.[1]); if (!l0 && !l1) return;
        ctx.save(); ctx.globalAlpha *= a; ctx.translate(0, (1 - a) * 28);
        ctx.fillStyle = 'rgba(8,6,10,.86)'; ctx.strokeStyle = `rgba(${GOLD_RGB},.85)`; ctx.lineWidth = 3;
        ctx.shadowColor = `rgba(${AC[1]},.35)`; ctx.shadowBlur = 24;
        ctx.beginPath(); ctx.roundRect(130, 1330, 820, l1 ? 150 : 100, 26); ctx.fill(); ctx.shadowBlur = 0; ctx.stroke();
        textLine(l0, l1 ? 1378 : 1380, 46); if (l1) textLine(l1, 1438, 46);
        ctx.restore();
    }
    function chip(label, y, a, col = GOLD) {
        if (a <= 0 || !label) return;
        ctx.save(); ctx.globalAlpha *= a; ctx.font = `700 32px ${FONT}`;
        const w = ctx.measureText(label).width + 56;
        ctx.strokeStyle = `rgba(${GOLD_RGB},.7)`; ctx.lineWidth = 2; ctx.fillStyle = 'rgba(0,0,0,.45)';
        ctx.beginPath(); ctx.roundRect(W / 2 - w / 2, y - 30, w, 60, 30); ctx.fill(); ctx.stroke();
        ctx.fillStyle = col; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(label, W / 2, y + 1); ctx.restore();
    }
    function timelineTop(it, lt) {                                           // from ●──── to (mahine / rashi)
        const a = out(seg(lt, .1, 1)); if (a <= 0 || !str(it.from_label) || !str(it.to_label)) return false;
        glowText(str(it.from_label), 240, 300, 58, GOLD, GOLD_RGB, a);
        glowText(str(it.to_label), 840, 300, 58, AC[0], AC[1], a);
        neon(() => { ctx.moveTo(390, 300); ctx.lineTo(690, 300); }, a, 2);
        const dx = 390 + 300 * out(seg(lt, .8, 2.6));
        fillGlow(() => ctx.arc(dx, 300, 11, 0, TAU), '#fff6dc', a);
        return true;
    }
    const dateChip = it => `${str(it.date_label)} · ${str(it.event_label)}`;
    function manyata(lt) { ctx.save(); ctx.globalAlpha = .45 * seg(lt, .5, 1); ctx.font = `500 22px ${FONT}`; ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.fillText(WD.manyata, W / 2, 1300 - 18); ctx.restore(); }

    // Chitra ka aana: har ghatna (event id se) apni disha — zoom / baayein / daayein / neeche
    let ENTRY = 'zoom';
    function stage(lt, fn) {
        const e = out(seg(lt, 0, .7)), k = 1 - e;
        ctx.save(); ctx.globalAlpha *= clamp(e * 1.4);
        if (ENTRY === 'left') ctx.translate(-240 * k, 0); else if (ENTRY === 'right') ctx.translate(240 * k, 0); else if (ENTRY === 'up') ctx.translate(0, 200 * k);
        const s = ENTRY === 'zoom' ? .88 + .12 * e : 1;
        ctx.translate(W / 2, 940); ctx.scale(s, s); ctx.translate(-W / 2, -940);
        fn(); ctx.restore();
    }
    const draw = (key, cx, cy, p, t, it) => (ICON[key] || ICON.diya)(cx, cy, p, t, it);

    // ---------------- FULL 2D ANIMATION HELPERS (Deity + Mandala + Live Subtitles) ----------------
    function drawMandalaHalo(cx, cy, r, t) {
        ctx.save();
        ctx.translate(cx, cy); ctx.rotate(t * 0.2);
        ctx.strokeStyle = `rgba(${GOLD_RGB},0.34)`; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.stroke();
        ctx.setLineDash([12, 10]); ctx.beginPath(); ctx.arc(0, 0, r * 0.84, 0, TAU); ctx.stroke();
        ctx.setLineDash([]);
        for (let k = 0; k < 2; k++) {
            ctx.save(); ctx.rotate(k * Math.PI / 4);
            const s = r * 0.68; ctx.strokeRect(-s, -s, s * 2, s * 2); ctx.restore();
        }
        ctx.restore();
    }
    function drawDeityStage(key, cx, bottomY, height, lt, t) {
        if (!key || !window.ReelDeities || !window.ReelDeities.info(key)) return false;
        drawMandalaHalo(cx, bottomY - height * 0.56, height * 0.44, t);
        return window.ReelDeities.draw(ctx, key, cx, bottomY, height, {
            t, aura: true, float: true, alpha: out(seg(lt, 0.15, 0.7)),
        });
    }
    function drawLiveSpeech(text, lt, dur) {
        const words = str(text).split(/\s+/).filter(Boolean);
        if (!words.length) return;
        const a0 = 0.08, a1 = Math.max(a0 + 0.5, dur - 0.16);
        const wts = words.map(w => w.length + 1), tot = wts.reduce((a, b) => a + b, 0);
        const st = []; let acc = 0;
        wts.forEach(w => { st.push(a0 + (a1 - a0) * acc / tot); acc += w; });
        let cur = -1; st.forEach((s, i) => { if (lt >= s) cur = i; });
        ctx.font = `800 44px ${FONT}`;
        const space = ctx.measureText(' ').width + 6;
        const chunks = []; let c = [];
        words.forEach((w, i) => {
            const test = [...c, i];
            const tw = test.reduce((a, k, p) => a + ctx.measureText(words[k]).width + (p ? space : 0), 0);
            if (c.length && tw > 880) { chunks.push(c); c = [i]; } else c = test;
            if (/[,।.!?—]$/.test(w) && c.map(j => words[j]).join(' ').length > 18) { chunks.push(c); c = []; }
        });
        if (c.length) chunks.push(c);
        const ch = chunks[Math.max(0, chunks.findIndex(x => x.includes(Math.max(0, cur))))] || chunks[0];
        const lines = [[]]; let lw = 0;
        ch.forEach(i => {
            const ww = ctx.measureText(words[i]).width;
            if (lines[lines.length - 1].length && lw + space + ww > 840) { lines.push([i]); lw = ww; }
            else { lw += (lines[lines.length - 1].length ? space : 0) + ww; lines[lines.length - 1].push(i); }
        });
        const yTop = 1585 - ((lines.length - 1) * 58) / 2;
        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        lines.forEach((ln, li) => {
            const lineW = ln.reduce((a, i, k) => a + ctx.measureText(words[i]).width + (k ? space : 0), 0);
            let x = (W - lineW) / 2; const cy = yTop + li * 58;
            ln.forEach(i => {
                const ww = ctx.measureText(words[i]).width, active = i === cur;
                ctx.save(); ctx.globalAlpha = i <= cur ? 1 : 0.65; ctx.translate(x + ww / 2, cy);
                if (active) ctx.scale(1.08, 1.08);
                ctx.strokeStyle = 'rgba(8,4,12,0.95)'; ctx.lineWidth = 8; ctx.lineJoin = 'round';
                ctx.strokeText(words[i], -ww / 2, 0);
                ctx.fillStyle = active ? '#ffd452' : '#ffffff';
                ctx.fillText(words[i], -ww / 2, 0);
                ctx.restore();
                x += ww + space;
            });
        });
        ctx.restore();
    }

    // ---------------- scenes ----------------
    function drawHook(it, sc, lt, t) {
        const hasTl = timelineTop(it, lt);
        const dy = hasTl ? 0 : -60, dp = out(seg(lt, .4, 1.2));
        const ds = fit(str(it.date_label), 124 * (.85 + .15 * dp), 900);
        glowText(str(it.date_label), W / 2, 430 + dy, ds, '#fff1d0', AC[1], dp);
        glowText(str(it.event_label), W / 2, 545 + dy, fit(str(it.event_label), 62, 900, 800), GOLD, AC[1], out(seg(lt, .8, 1.6)));
        stage(lt, () => {
            if (it.deity && drawDeityStage(it.deity, 360, 1230, 520, lt, t)) {
                ctx.save(); ctx.translate(740, 990); ctx.scale(.5, .5); ctx.translate(-740, -990); draw(it.icon, 740, 990, seg(lt, .4, 2.6), t, it); ctx.restore();
            } else {
                ctx.save(); ctx.translate(W / 2, 1000); ctx.scale(.64, .64); ctx.translate(-W / 2, -1000); draw(it.icon, W / 2, 1000, seg(lt, .5, 3), t, it); ctx.restore();
            }
        });
        subBox(sc.lines, lt, 1.2);
    }
    function drawKya(it, sc, lt, t) {
        chip(dateChip(it), 230, out(seg(lt, 0, .5)), AC[0]);
        const p = seg(lt, .1, 2.6);
        stage(lt, () => {
            if ((it.kind === 'gochar' || it.kind === 'sankranti') && it.from_index != null) wheel(W / 2, 800, 330, p, t, it);
            else if (it.kind === 'vakri' || it.kind === 'margi') { ctx.save(); ctx.translate(W / 2, 820); ctx.scale(.9, .9); ctx.translate(-W / 2, -820); chaal(W / 2, 820, p, t, it); ctx.restore(); }
            else if (it.kind === 'grahan') draw('grahan', W / 2, 860, p, t, it.grah === 'chandra' ? 'chandra' : 'surya');
            else {
                draw('calendar', 330, 820, p, t, it);
                if (it.deity) drawDeityStage(it.deity, 745, 1140, 480, lt, t);
            }
        });
        subBox(sc.lines, lt, .45);
    }
    function drawAsar(it, sc, lt, t) {
        chip(`${WD.asar[(sc.n || 1) - 1] || ''} · ${str(it.event_label)}`, 230, out(seg(lt, 0, .5)), AC[0]);
        const n = sc.n || 1, a = back(seg(lt, .1, .6));
        ctx.save(); ctx.translate(200, 420); ctx.scale(a, a); neon(ARC(0, 0, 64), 1, 4, AC[0], AC[1]); glowText(String(n), 0, 4, 72, '#fff', AC[1], 1, 800, UI); ctx.restore();
        stage(lt, () => { ctx.save(); ctx.translate(W / 2, 880); ctx.scale(.9, .9); ctx.translate(-W / 2, -880); draw(sc.icon, W / 2, 880, seg(lt, .2, 2.4), t, it); ctx.restore(); });
        subBox(sc.lines, lt, .35);
        manyata(lt);
    }
    function drawUpay(it, sc, lt, t) {
        chip(`${WD.upay}${(sc.of || 1) > 1 ? ' ' + (sc.n || 1) + '/' + sc.of : ''} · ${str(it.date_label)}`, 230, out(seg(lt, 0, .5)), '#9dffc4');
        stage(lt, () => {
            if (it.deity && drawDeityStage(it.deity, 325, 1180, 470, lt, t)) {
                ctx.save(); ctx.translate(725, 920); ctx.scale(.72, .72); ctx.translate(-725, -920); draw(sc.icon, 725, 920, seg(lt, .2, 2.4), t, it); ctx.restore();
            } else {
                ctx.save(); ctx.translate(W / 2, 900); ctx.scale(.92, .92); ctx.translate(-W / 2, -900); draw(sc.icon, W / 2, 900, seg(lt, .2, 2.4), t, it); ctx.restore();
            }
        });
        subBox(sc.lines, lt, .35);
        manyata(lt);
    }
    function drawCta(it, sc, lt, t) {
        glowText(str(it.date_label), W / 2, 310, fit(str(it.date_label), 88, 900), '#fff1d0', AC[1], out(seg(lt, 0, .6)));
        glowText(str(it.event_label), W / 2, 410, fit(str(it.event_label), 50, 900, 800), GOLD, AC[1], out(seg(lt, .2, .8)));
        stage(lt, () => {
            if (it.deity) drawDeityStage(it.deity, 370, 1020, 440, lt, t);
            ctx.save(); ctx.translate(it.deity ? 730 : W / 2, 790); ctx.scale(.65, .65); ctx.translate(-(it.deity ? 730 : W / 2), -790); draw('save', it.deity ? 730 : W / 2, 790, seg(lt, .3, 1.4), t, it); ctx.restore();
            flame(230, 1030, .85, t, out(seg(lt, .3, .9)));
            flame(850, 1030, .85, t + 1.2, out(seg(lt, .3, .9)));
        });
        const followed = lt > 2.2, pulse = followed ? 1 : 1 + .05 * Math.sin(lt * 8), e = back(seg(lt, .9, 1.4));
        if (e > 0) { ctx.save(); ctx.translate(W / 2, 1130); ctx.scale(e * pulse, e * pulse);
            ctx.fillStyle = followed ? '#3a3a4a' : '#3d8bfd'; ctx.beginPath(); ctx.roundRect(-250, -62, 500, 124, 30); ctx.fill();
            ctx.font = `800 52px ${UI}`; ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(followed ? 'Following ✓' : 'Follow', 0, 4); ctx.restore(); }
        subBox(sc.lines, lt, .5);
    }

    // ---------------- timeline ----------------
    function speech(it) { return it.scenes.map(s => noEmoji(s.say)); }
    function timeline(it, voice) {
        const segs = speech(it), n = segs.length;
        if (voice && voice.starts && voice.starts.length === n) {
            const cuts = voice.starts.map((s, i) => (i === 0 ? 0 : LEAD + s - .15));
            return { total: LEAD + voice.seconds + 1.0, cuts, voiceAt: LEAD };
        }
        const cuts = [0];
        segs.forEach((s, i) => { if (i < n - 1) cuts.push(cuts[i] + Math.max(i === 0 ? 4.6 : 3.8, .6 + str(s).length / 15)); });
        return { total: cuts[n - 1] + Math.max(4, .6 + str(segs[n - 1]).length / 15) + .8, cuts, voiceAt: LEAD };
    }

    function frame(c, it, tl, t) {
        ctx = c;
        FONT = it.language === 'gujarati' ? '"Noto Sans Gujarati", "Noto Sans Devanagari", sans-serif' : '"Noto Sans Devanagari", sans-serif';
        WD = WORD[it.language] || WORD.hindi;
        useTheme(it);
        const seed = seedOf(it.event_id || it.event_label);
        ENTRY = ['zoom', 'left', 'right', 'up'][seed % 4];
        const cuts = tl.cuts;
        let i = 0; while (i + 1 < cuts.length && t >= cuts[i + 1]) i++;
        const sc = it.scenes[i] || it.scenes[0], lt = t - cuts[i];
        const segDur = (cuts[i + 1] ?? tl.total) - cuts[i];
        bg(t);
        ({ hook: drawHook, kya: drawKya, asar: drawAsar, upay: drawUpay, cta: drawCta }[sc.role] || drawAsar)(it, sc, lt, t);
        if (sc.say) drawLiveSpeech(sc.say, lt, segDur);
        if (window.ReelFx) window.ReelFx.at(ctx, t, cuts.slice(1), window.ReelFx.KINDS[seed % window.ReelFx.KINDS.length], { color: AC[0] });
        if (t > tl.total - .5) { ctx.fillStyle = `rgba(0,0,0,${seg(t, tl.total - .5, tl.total)})`; ctx.fillRect(0, 0, W, H); }
    }

    const preloadDeities = it => (it?.deity && window.ReelDeities) ? window.ReelDeities.load([it.deity]) : Promise.resolve();

    // Cover = hook ka wo pal jab taarikh + ghatna + chitra + box sab dikh rahe hon
    const COVER_T = 3.4;
    function drawCoverAt(canvas, it) {
        const c = canvas.getContext('2d'), s = canvas.width / W;
        c.setTransform(s, 0, 0, s, 0, 0);
        frame(c, it, timeline(it, null), COVER_T);
    }
    function coverDataUrl(it) {
        const cv = document.createElement('canvas'); cv.width = 1080; cv.height = 1920;
        drawCoverAt(cv, it);
        return cv.toDataURL('image/jpeg', 0.9);
    }

    // Neon chitra doosre engine (Long Rashifal) ke liye: pehle use(ctx, theme, font), phir icon / wheel …
    const art = { use(c, theme, font) { ctx = c; FONT = font; useTheme({ theme }); }, icon: draw, orb, figure, wheel, hourglass, sky, particles, halo: drawMandalaHalo, neon, glowText };
    return { art, LEAD, speech, timeline, frame, drawCoverAt, coverDataUrl, preloadDeities, ICONS: Object.keys(ICON) };
})();
</script>
