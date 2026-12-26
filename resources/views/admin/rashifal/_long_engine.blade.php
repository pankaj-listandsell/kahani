{{--
    🎬 LongRashifal — 1 rashi ka poora din, 16:9 (1920×1080) lambi video ka engine.

    it = { rashi, date, lang, n, facts, script }        n = video ka kram-ank (RashifalLongController::serial)
      design(n)                 → is video ka rang + background + layout + hook ka drishya (random nahi — preview = video)
      await load(it)            → font, Pandit pose, bhagwan / kirdaar
      timeline(it, voices)      → { total, secs: [{ key, start, dur, beats, env, path, url }] }   voices na ho to andaaza
      frame(ctx, it, tl, t)     → ek frame        thumb(canvas, it) → thumbnail
      hookIndex(n)              → RashifalLongAiService::hookIndex() jaisa (hook ka drishya = hook ka andaaz)

    Rashi ka jo bhi project me hai sab yahan milta hai: RashiMascots, RashiYogEngine + KhaasDinEngine ke chitra (art),
    KundliEngine ki kundli, VarshphalSeriesEngine ke rudraksha / kamal / dhaal, ReelDeities, Pandit ji ke pose,
    ReelParallax ke drishya, WeekRashifalVideo ke transition.
--}}
@php
    $panditPoses = json_decode(@file_get_contents(public_path('images/pandit-poses/poses.json')) ?: '{}', true) ?: [];
@endphp
<script>
window.LongRashifal = (function () {
    const K = window.CanvasKit, W = 1920, H = 1080, TAU = Math.PI * 2;
    const POSES = @json($panditPoses), POSE_BASE = @json(asset('images/pandit-poses')) + '/';
    const RY = () => window.RashiYogEngine.art, KD = () => window.KhaasDinEngine.art, KU = () => window.KundliEngine.art;
    const VS = () => window.VarshphalSeriesEngine.art, WK = () => window.WeekRashifalVideo.art, DEI = () => window.ReelDeities;

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, p) => a + (b - a) * p;
    const seg = (t, a, b) => clamp((t - a) / (b - a));
    const out = p => 1 - Math.pow(1 - clamp(p), 3);
    const inOut = p => { p = clamp(p); return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    const back = p => { p = clamp(p) - 1; return 1 + 2.70158 * p * p * p + 1.70158 * p * p; };
    const hash = i => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };
    const rgba = (hex, a) => window.ReelParallax.rgba(hex, a), mix = (a, b, k) => window.ReelParallax.mix(a, b, k);
    const SYM = '"Segoe UI Symbol", "Noto Sans Symbols 2", "Noto Sans Symbols", "DejaVu Sans", sans-serif';
    const GLYPH = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'].map(g => g + '\uFE0E');

    // ---------------- shabd ----------------
    const L = {
        gujarati: {
            sec: { hook: '', grah: 'ગ્રહોની સ્થિતિ', din: 'સવારથી રાત', career: 'નોકરી અને ધંધો', money: 'પૈસા', love: 'પ્રેમ અને પરિવાર', health: 'આરોગ્ય', warning: 'સાવધાની', lucky: 'શુભ રંગ અને સમય', upay: 'સરળ ઉપાય', outro: '' },
            rashi: 'રાશિ', color: 'શુભ રંગ', num: 'શુભ અંક', shubh: 'શુભ સમય', rahu: 'રાહુ કાળ', part: ['સવાર', 'બપોર', 'સાંજ', 'રાત'], sub: 'સબસ્ક્રાઇબ', end: 'છેલ્લે', moon: 'ચંદ્ર',
            planets: { shani: 'શનિ', guru: 'ગુરુ', rahu: 'રાહુ', ketu: 'કેતુ', chandra: 'ચંદ્ર' }, full: 'સંપૂર્ણ રાશિફળ', mantra: 'મંત્ર', comment: 'તમારી રાશિ લખો',
            months: ['જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઓગસ્ટ', 'સપ્ટેમ્બર', 'ઓક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'],
            days: ['રવિવાર', 'સોમવાર', 'મંગળવાર', 'બુધવાર', 'ગુરુવાર', 'શુક્રવાર', 'શનિવાર'],
            names: ['મેષ', 'વૃષભ', 'મિથુન', 'કર્ક', 'સિંહ', 'કન્યા', 'તુલા', 'વૃશ્ચિક', 'ધન', 'મકર', 'કુંભ', 'મીન'],
        },
        hindi: {
            sec: { hook: '', grah: 'ग्रहों की स्थिति', din: 'सुबह से रात', career: 'नौकरी और व्यापार', money: 'पैसा', love: 'प्रेम और परिवार', health: 'सेहत', warning: 'सावधानी', lucky: 'शुभ रंग और समय', upay: 'आसान उपाय', outro: '' },
            rashi: 'राशि', color: 'शुभ रंग', num: 'शुभ अंक', shubh: 'शुभ समय', rahu: 'राहु काल', part: ['सुबह', 'दोपहर', 'शाम', 'रात'], sub: 'सब्सक्राइब', end: 'अंत में', moon: 'चंद्र',
            planets: { shani: 'शनि', guru: 'गुरु', rahu: 'राहु', ketu: 'केतु', chandra: 'चंद्र' }, full: 'पूरा राशिफल', mantra: 'मंत्र', comment: 'अपनी राशि लिखें',
            months: ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
            days: ['रविवार', 'सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार'],
            names: ['मेष', 'वृषभ', 'मिथुन', 'कर्क', 'सिंह', 'कन्या', 'तुला', 'वृश्चिक', 'धनु', 'मकर', 'कुंभ', 'मीन'],
        },
    };
    const T = it => L[it.lang] || L.gujarati;
    const nameOf = it => T(it).names[it.rashi];
    function dateLabel(it, day = true) {
        const [y, m, d] = it.date.split('-').map(Number), w = T(it);
        return `${d} ${w.months[m - 1]}` + (day ? `, ${w.days[new Date(y, m - 1, d).getDay()]}` : '');
    }
    /** "14:05" → "બપોરે 2:05" jaisa chhota roop */
    const clock12 = hm => { const [h, m] = String(hm || '0:0').split(':').map(Number); return `${(h + 11) % 12 + 1}:${String(m || 0).padStart(2, '0')}`; };

    // ---------------- DESIGN: har kram-ank ka alag mel ----------------
    // bg = [upar, beech, neeche] · ac = khaas rang · ac2 = doosra · fg = likhawat · card/cardFg = dabba · plate = chitra ke peeche · neon = KhaasDin theme
    const THEMES = [
        { bg: ['#2a0508', '#6b1210', '#1c0304'], ac: '#ffc247', ac2: '#ff6a3d', fg: '#fff6e0', card: '#3d0a0c', cardFg: '#fff1cf', plate: ['#a8402a', '#4a100f'], neon: 'hanuman', kind: 'ravi' },
        { bg: ['#fff4d6', '#ffe0a3', '#f6b860'], ac: '#c2410c', ac2: '#8a1538', fg: '#4a1206', card: '#fffaf0', cardFg: '#5a1a08', plate: ['#b4501f', '#5e1a0c'], neon: 'ram', light: true },
        { bg: ['#030a22', '#0b2358', '#050b24'], ac: '#ffd45e', ac2: '#58b7ff', fg: '#f3f7ff', card: '#0c1f4d', cardFg: '#ffffff', plate: ['#2b5cb0', '#0b1d4a'], neon: 'shani' },
        { bg: ['#02201a', '#07594a', '#021813'], ac: '#d7f25e', ac2: '#3fe0b0', fg: '#f1fff6', card: '#053a30', cardFg: '#f4ffee', plate: ['#1f8a6c', '#06392e'], neon: 'tulsi' },
        { bg: ['#1a0533', '#571a7d', '#16042b'], ac: '#ff9de2', ac2: '#ffd166', fg: '#fdf2ff', card: '#33104f', cardFg: '#ffeefe', plate: ['#8a3fb8', '#30104d'], neon: 'rahu' },
        { bg: ['#dff4ff', '#a9ddff', '#5cb4ec'], ac: '#d6336c', ac2: '#0b4f8a', fg: '#062a4f', card: '#ffffff', cardFg: '#07335f', plate: ['#2f7fc0', '#0b3a6e'], neon: 'krishna', light: true },
        { bg: ['#04161c', '#0c4a56', '#031015'], ac: '#ff8a5c', ac2: '#5ce1e6', fg: '#effeff', card: '#073038', cardFg: '#eaffff', plate: ['#1f8794', '#07323b'], neon: 'naag' },
        { bg: ['#ffeef3', '#ffc9d8', '#f08fb0'], ac: '#9d174d', ac2: '#7c2d12', fg: '#55082b', card: '#fffafb', cardFg: '#6b0f37', plate: ['#b8336a', '#5c0f33'], neon: 'shukra', light: true },
        { bg: ['#0b0b0d', '#2a2521', '#070708'], ac: '#ffb000', ac2: '#ff5c39', fg: '#fffaf0', card: '#1d1a18', cardFg: '#fff6e3', plate: ['#6b5130', '#241d17'], neon: 'tyohar' },
        { bg: ['#07052b', '#2c1f8a', '#05041f'], ac: '#62f0ff', ac2: '#ff7ad9', fg: '#f2f1ff', card: '#181152', cardFg: '#f4f3ff', plate: ['#4f45c9', '#1a1358'], neon: 'chandra' },
        { bg: ['#f0fbe9', '#c4ecb4', '#7cc576'], ac: '#b45309', ac2: '#14532d', fg: '#0f3b1d', card: '#fdfff8', cardFg: '#14452a', plate: ['#3a8a4a', '#11401f'], neon: 'budh', light: true },
    ];
    const MOTIFS = ['cosmos', 'mandala', 'temple', 'rays', 'river', 'clouds', 'jaali'];
    const TRANS = ['portal', 'prism', 'starburst', 'curtain', 'ripple'];
    const HOOKS = ['slam', 'pandit', 'door', 'cards', 'clock', 'wheel'];
    // Har section ke beats kaise dikhenge: card = chitra + dabba, full = poora drishya, pandit = Pandit ji, mascot = rashi ka kirdaar
    const VIEWS = [
        ['card', 'pandit', 'full', 'card'], ['full', 'card', 'mascot', 'card'], ['card', 'full', 'card', 'pandit'],
        ['pandit', 'card', 'card', 'full'], ['mascot', 'card', 'full', 'card'],
    ];
    const hookIndex = n => (n + Math.floor(n / 12)) % 6;

    const DESIGNS = {};
    function design(n) {
        if (DESIGNS[n]) return DESIGNS[n];
        const c = Math.floor(n / 12), D = { ...THEMES[n % 11], n };          // c: wahi rashi 12 video baad aaye to bhi alag
        D.motif = MOTIFS[n % 7]; D.layout = (n + c) % 5; D.frame = (n * 2 + c + 1) % 5; D.head = (n + c) % 4; D.subs = (n + 2) % 5;
        D.trans = n % 5; D.hook = HOOKS[hookIndex(n)]; D.mascot = [0, 4, 1, 3][(n + c) % 4]; D.hud = n % 3; D.views = (n * 3 + c) % 5; D.art = n + c;
        // WeekRashifalVideo ke transition ko jo chahiye
        D.accent = D.ac; D.medal = [D.ac, D.ac2]; D.stroke = D.light ? D.ac2 : D.bg[0]; D.a = a => rgba(D.ac, a); D.ink = '#2a1206';
        return (DESIGNS[n] = D);
    }

    // ---------------- likhawat (naap yaad rakhte hain — 10,000 frame) ----------------
    const FIT = new Map();
    function fit(ctx, text, maxW, maxH, size, min = 28, lh = 1.28) {
        const k = `${text}|${maxW}|${maxH}|${size}|${lh}`;
        let r = FIT.get(k);
        if (!r) {
            r = K.fit(ctx, text, { maxW, maxH, size, minSize: min, lineHeight: lh });
            const sp = ctx.measureText(' ').width; let i = 0;
            r.rows = r.lines.map(l => { const ws = l.split(' ').map(w => ({ w, wd: ctx.measureText(w).width, i: i++ })); return { ws, wd: ws.reduce((s, x) => s + x.wd, 0) + sp * (ws.length - 1) }; });
            r.sp = sp; r.n = i; r.w = Math.max(...r.rows.map(x => x.wd), 0); r.h = r.lines.length * r.lh;
            if (FIT.size > 900) FIT.clear();
            FIT.set(k, r);
        }
        ctx.font = K.font(r.size);
        return r;
    }
    function one(ctx, text, x, y, size, color, { align = 'center', maxW = 1600, min = 20, stroke = null, a = 1 } = {}) {
        if (a <= 0) return 0;
        const f = fit(ctx, text, maxW, size * 1.35, size, min);
        ctx.save(); ctx.globalAlpha *= a; ctx.textAlign = align; ctx.textBaseline = 'middle';
        if (stroke) { ctx.strokeStyle = stroke; ctx.lineWidth = size * .16; ctx.lineJoin = 'round'; ctx.strokeText(f.lines[0] || '', x, y); }
        ctx.fillStyle = color; ctx.fillText(f.lines[0] || '', x, y); ctx.restore();
        return f.w;
    }
    /** Shabd ek-ek karke aate hain — 4 andaaz (D.head). hi = aakhri shabd khaas rang me. */
    function kinetic(ctx, D, text, x, cy, { maxW, maxH, size, align = 'left', color, hi = D.ac, lt, mode = D.head, step = .1, stroke = null, box = false }) {
        const f = fit(ctx, text, maxW, maxH, size, 34, 1.3), y0 = cy - (f.rows.length - 1) * f.lh / 2;
        const from = f.n > 1 ? f.n - (f.n > 5 ? 2 : 1) : f.n;
        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        f.rows.forEach((row, r) => {
            let px = align === 'center' ? x - row.wd / 2 : x;
            const y = y0 + r * f.lh;
            row.ws.forEach(({ w, wd, i }) => {
                const p = seg(lt, i * step, i * step + .34), on = i >= from;
                if (p > 0) {
                    ctx.save(); ctx.translate(px + wd / 2, y);
                    if (mode === 0) { ctx.globalAlpha *= p; ctx.translate(0, (1 - out(p)) * f.size * .7); }
                    else if (mode === 1) { ctx.globalAlpha *= clamp(p * 3); const s = lerp(2.1, 1, out(p)); ctx.scale(s, s); }
                    else if (mode === 2) { ctx.beginPath(); ctx.rect(-wd / 2 - 8, -f.lh, (wd + 16) * out(p), f.lh * 2); ctx.clip(); }
                    else { ctx.globalAlpha *= clamp(p * 2); ctx.rotate((1 - back(p)) * (i % 2 ? .3 : -.3)); const s = back(p); ctx.scale(s, s); }
                    if (on && box) { ctx.fillStyle = hi; ctx.beginPath(); ctx.roundRect(-wd / 2 - 16, -f.size * .84, wd + 32, f.size * 1.4, 16); ctx.fill(); }
                    if (stroke && !(on && box)) { ctx.strokeStyle = stroke; ctx.lineWidth = f.size * .16; ctx.lineJoin = 'round'; ctx.strokeText(w, -wd / 2, 0); }
                    ctx.fillStyle = on ? (box ? (D.light ? '#fff' : '#1c0a04') : hi) : color; ctx.fillText(w, -wd / 2, 0);
                    ctx.restore();
                }
                px += wd + f.sp;
            });
        });
        ctx.restore();
        return f;
    }
    function pill(ctx, D, text, x, y, size, { align = 'left', bg = D.ac, fg = D.light ? '#fff' : '#1c0a04', p = 1, maxW = 800 } = {}) {
        if (p <= 0) return 0;
        const f = fit(ctx, text, maxW, size * 1.35, size, 22), w = f.w + size * 1.3, h = size * 1.72, cx = align === 'left' ? x + w / 2 : align === 'right' ? x - w / 2 : x;
        ctx.save(); ctx.translate(cx, y); ctx.scale(back(p), back(p)); ctx.globalAlpha *= clamp(p * 2);
        ctx.fillStyle = bg; ctx.beginPath(); ctx.roundRect(-w / 2, -h / 2, w, h, h / 2); ctx.fill();
        ctx.font = K.font(f.size); ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(f.lines[0] || '', 0, 2); ctx.restore();
        return w;
    }
    function glow(ctx, x, y, r, hex, a) {
        const g = ctx.createRadialGradient(x, y, 0, x, y, r); g.addColorStop(0, rgba(hex, a)); g.addColorStop(1, rgba(hex, 0));
        ctx.fillStyle = g; ctx.fillRect(x - r, y - r, r * 2, r * 2);
    }

    // ---------------- BACKGROUND ----------------
    const STILL = {};
    /** Na hilne wala hissa ek baar bana kar rakhte hain. */
    function still(D) {
        const k = `${D.n}`;
        if (STILL[k]) return STILL[k];
        const c = document.createElement('canvas'); c.width = W; c.height = H;
        const x = c.getContext('2d'), g = x.createLinearGradient(0, 0, 0, H);
        D.bg.forEach((b, i) => g.addColorStop(i / 2, b)); x.fillStyle = g; x.fillRect(0, 0, W, H);
        glow(x, 380, 260, 900, D.ac2, D.light ? .16 : .2); glow(x, 1600, 860, 900, D.ac, D.light ? .16 : .14);
        const line = D.light ? D.ac2 : D.ac;
        if (D.motif === 'jaali') {
            x.strokeStyle = rgba(line, .13); x.lineWidth = 3;
            for (let j = -1; j < 8; j++) for (let i = -1; i < 14; i++) { const px = i * 150 + (j % 2 ? 75 : 0), py = j * 150; x.beginPath(); for (let k2 = 0; k2 < 8; k2++) { const a = k2 * TAU / 8; x.moveTo(px, py); x.quadraticCurveTo(px + Math.cos(a - .3) * 60, py + Math.sin(a - .3) * 60, px + Math.cos(a) * 88, py + Math.sin(a) * 88); } x.arc(px, py, 30, 0, TAU); x.stroke(); }
        } else if (D.motif === 'cosmos') {
            for (let i = 0; i < 160; i++) { x.fillStyle = rgba(D.light ? D.ac2 : '#ffffff', .1 + hash(i) * .35); const s = 1 + hash(i + 9) * 3; x.fillRect(hash(i + 3) * W, hash(i + 77) * H, s, s); }
        } else if (D.motif === 'clouds') {
            glow(x, 1500, 240, 520, D.light ? '#ffffff' : D.ac, .5); x.fillStyle = rgba(D.light ? '#fff7d6' : D.ac, .8); x.beginPath(); x.arc(1500, 240, 92, 0, TAU); x.fill();
        }
        if (Object.keys(STILL).length > 4) Object.keys(STILL).forEach(q => delete STILL[q]);
        return (STILL[k] = c);
    }
    function parallax(ctx, D, t, kind, y, cols, lights = false) {                 // ReelParallax 1080 chauda hai → 1920
        ctx.save(); const s = W / 1080; ctx.scale(s, s);
        window.ReelParallax.scene(ctx, t, { kind, top: y / s, gap: 46, colors: cols, mist: null, lights, seed: D.n % 9 + 1, speed: .7 }); ctx.restore();
    }
    const PARTS = ['spark', 'petal', 'twinkle', 'firefly', 'leaf', 'star', 'petal'];
    function background(ctx, it, D, t) {
        ctx.drawImage(still(D), 0, 0);
        const deep = D.light ? [mix(D.bg[2], '#ffffff', .25), D.bg[2], mix(D.bg[2], D.ac2, .3)] : [mix(D.bg[1], '#000000', .15), mix(D.bg[1], '#000000', .4), mix(D.bg[0], '#000000', .35)];
        const line = D.light ? D.ac2 : D.ac;
        if (D.motif === 'cosmos') { zodiac(ctx, D, it, W / 2, H / 2, 640, t * .03, -1, .13); }
        else if (D.motif === 'mandala') { VS().mandala(ctx, 60, 60, 520, 16, line, .2, t * .05); VS().mandala(ctx, W - 60, H - 40, 560, 16, line, .2, -t * .04); }
        else if (D.motif === 'temple') { parallax(ctx, D, t, 'temples', 860, deep, true); for (let i = 0; i < 9; i++) VS().diya(ctx, 110 + i * 212, 1046, .55, t + i); }
        else if (D.motif === 'rays') {
            ctx.save(); ctx.translate(W / 2, H + 120); ctx.rotate(t * .025); ctx.fillStyle = rgba(line, .075);
            for (let i = 0; i < 22; i++) { ctx.rotate(TAU / 22); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-90, -1700); ctx.lineTo(90, -1700); ctx.fill(); } ctx.restore();
        }
        else if (D.motif === 'river') { parallax(ctx, D, t * .4, 'mountains', 760, deep); parallax(ctx, D, t, 'waves', 890, deep.map(c => mix(c, D.ac2, .22))); }
        else if (D.motif === 'clouds') { parallax(ctx, D, t, 'clouds', 860, D.light ? ['#ffffff', '#f4fbff', '#e3f3ff'] : deep.map(c => mix(c, D.ac2, .16))); }
        else {                                                                    // jaali + jhoolta toran
            for (let i = 0; i <= 34; i++) { const u = (i % 7) / 7, x = i * 57, y = 6 + Math.sin(u * Math.PI) * 44 + Math.sin(t * 1.3 + i * .4) * 4; VS().marigold(ctx, x, y, 21, i % 2 ? ['#f59e0b', '#fde68a'] : ['#ea580c', '#fdba74']); }
        }
        // udte kan + rashi ke tattva ka pattern (Rashi Yog se)
        for (const dx of [0, 840]) { ctx.save(); ctx.translate(dx, 0); ctx.globalAlpha = D.light ? .8 : 1; RY().use(ctx, K.STACK, it.rashi, it.lang); RY().particles(PARTS[D.n % 7], t + dx); ctx.restore(); }
        ctx.save(); ctx.globalAlpha = .55; ctx.translate(it.rashi % 2 ? 840 : 0, -260); RY().tattva(t); ctx.restore();
    }

    // ---------------- rashi ke bade chinh ----------------
    function emblem(ctx, D, idx, x, y, r, t = 0) {
        if (r <= 2) return;
        ctx.save(); ctx.translate(x, y); ctx.rotate(t * .12); ctx.fillStyle = D.ac;
        for (let k = 0; k < 28; k++) { const a = k * TAU / 28; ctx.beginPath(); ctx.arc(Math.cos(a) * r * 1.09, Math.sin(a) * r * 1.09, r * .07, 0, TAU); ctx.fill(); }
        ctx.restore();
        const g = ctx.createRadialGradient(x - r * .3, y - r * .35, r * .1, x, y, r); g.addColorStop(0, '#fffdf0'); g.addColorStop(.35, '#ffd873'); g.addColorStop(1, '#c47a12');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
        ctx.fillStyle = D.light ? D.ac : D.card; ctx.beginPath(); ctx.arc(x, y, r * .85, 0, TAU); ctx.fill();
        ctx.fillStyle = '#ffe9a8'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.font = `${Math.round(r * 1.05)}px ${SYM}`; ctx.fillText(GLYPH[idx], x, y + r * .06);
    }
    /** 12 rashi ka chakra. hi = chamakta khaana, rot = ghumav (hi upar aaye: rot = -hi * 30°). */
    function zodiac(ctx, D, it, cx, cy, R, rot, hi = -1, a = 1) {
        const line = D.light ? D.ac2 : D.ac;
        ctx.save(); ctx.globalAlpha *= a; ctx.translate(cx, cy); ctx.rotate(rot);
        ctx.strokeStyle = line; ctx.lineWidth = R * .014; for (const k of [1, .68]) { ctx.beginPath(); ctx.arc(0, 0, R * k, 0, TAU); ctx.stroke(); }
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        for (let i = 0; i < 12; i++) {
            const a0 = -Math.PI / 2 + (i - .5) * TAU / 12, a1 = a0 + TAU / 12, m = (a0 + a1) / 2;
            if (hi >= 0) { ctx.fillStyle = i === hi ? D.ac : rgba(i % 2 ? D.plate[0] : D.plate[1], .9); ctx.beginPath(); ctx.arc(0, 0, R, a0, a1); ctx.arc(0, 0, R * .68, a1, a0, true); ctx.fill(); }
            ctx.beginPath(); ctx.moveTo(Math.cos(a0) * R * .68, Math.sin(a0) * R * .68); ctx.lineTo(Math.cos(a0) * R, Math.sin(a0) * R); ctx.stroke();
            ctx.save(); ctx.translate(Math.cos(m) * R * .84, Math.sin(m) * R * .84); ctx.rotate(-rot);
            ctx.fillStyle = i === hi ? (D.light ? '#fff' : '#2a1206') : hi >= 0 ? '#fff' : line; ctx.font = `${Math.round(R * (i === hi ? .2 : .15))}px ${SYM}`; ctx.fillText(GLYPH[i], 0, 0); ctx.restore();
        }
        ctx.restore();
    }

    // ---------------- KIRDAAR ----------------
    const IMG = {};
    const GEST = { hook: ['p03', 'p25', 'p27'], ask: ['p06', 'p07', 'p19'], grah: ['p12', 'p21', 'p14'], din: ['p04', 'p17', 'p20'], career: ['p25', 'p04', 'p11'], money: ['p27', 'p20', 'p14'],
        love: ['p16', 'p23', 'p02'], health: ['p09', 'p19', 'p17'], warning: ['p05', 'p15', 'p26', 'p22', 'p28'], lucky: ['p03', 'p25'], upay: ['p08', 'p18', 'p10'], outro: ['p01', 'p13', 'p24', 'p29'], mistake: ['p15', 'p05', 'p26'] };
    const poseOf = (D, key, b = 0) => { const g = (GEST[key] || GEST.din).filter(p => IMG[p]); return g[(D.art + b) % Math.max(1, g.length)]; };
    /** Pandit ji. h = lambai, bottom = pair / aasan. talk 0–1 = munh kitna khula. */
    function pandit(ctx, D, id, cx, bottom, h, t, lt, talk, { side = 1, halo = true, mid = W / 2 } = {}) {   // mid: screen ka beech (khadi video me 540)
        const img = IMG[id], P = POSES[id]; if (!img || !P) return;
        const s = h / P.h, dw = P.w * s, p = seg(lt, 0, .45);
        ctx.save(); ctx.globalAlpha *= clamp(p * 2);
        if (halo) { const r = h * .4; glow(ctx, cx, bottom - h * .72, r * 1.5, D.ac, .45); VS().mandala(ctx, cx, bottom - h * .7, r, 14, D.light ? D.ac2 : D.ac, .6, t * .12); }
        if (P.post === 'seated') { ctx.fillStyle = '#7f1d1d'; ctx.beginPath(); ctx.ellipse(cx, bottom - 16, dw * .54, 40, 0, 0, TAU); ctx.fill(); ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 5; ctx.stroke(); }
        else { ctx.fillStyle = 'rgba(0,0,0,.28)'; ctx.beginPath(); ctx.ellipse(cx, bottom - 4, dw * .4, 20, 0, 0, TAU); ctx.fill(); }
        ctx.translate(cx + side * (1 - out(p)) * 160, bottom); ctx.rotate(Math.sin(t * .8) * .008); ctx.scale(1, 1 + Math.sin(t * 2.2) * .006); ctx.translate(0, -talk * 4);
        if (P.mirror && side > 0 && cx > mid) ctx.scale(-1, 1);
        ctx.translate(-dw / 2, -h); ctx.drawImage(img, 0, 0, dw, h);
        if (talk > .05) {
            const mx = P.mouth[0] * s, w = P.mw * s * .5 * (1 - .12 * talk), mh = P.mw * s * (.05 + .28 * talk), my = P.mouth[1] * s + mh * .35;
            ctx.fillStyle = '#b4532a'; ctx.beginPath(); ctx.ellipse(mx, my + mh * .5, w * .46, Math.max(1.5, P.mw * s * .055), 0, 0, TAU); ctx.fill();
            ctx.fillStyle = '#3d0f0a'; ctx.beginPath(); ctx.ellipse(mx, my, w / 2, mh / 2, 0, 0, TAU); ctx.fill();
            if (talk > .3) { ctx.fillStyle = '#f7efe4'; ctx.fillRect(mx - w * .38, my - mh / 2 + .5, w * .76, mh * .22); }
        }
        ctx.restore();
    }
    function mascot(ctx, D, it, x, feet, h, t, lt, talk, opt = {}) {
        const p = seg(lt, 0, .5); ctx.save(); ctx.globalAlpha *= clamp(p * 2.5); ctx.translate(x, feet); ctx.scale(back(p), back(p));
        glow(ctx, 0, -h * .55, h * .75, D.light ? '#ffffff' : D.ac, D.light ? .7 : .3);
        window.RashiMascots.draw(ctx, opt.idx ?? it.rashi, 0, 0, h, { t, mood: opt.mood ?? (it.script.rating || 3), talk: talk > .03 ? talk : null, wave: opt.wave ?? lt < 2.5, star: opt.star, style: opt.style ?? D.mascot }); ctx.restore();
    }
    const person = (ctx, key, x, bottom, h, t, lt = 9, opt = {}) => DEI().draw(ctx, key, x, bottom, h, { t, aura: false, float: false, alpha: out(seg(lt, 0, .4)), ...opt });

    // ---------------- NAYE CHITRA: (ctx, lt, t, D, it) — ±360 ke dabbe me ----------------
    const rr = (ctx, x, y, w, h, r, f) => { ctx.fillStyle = f; ctx.beginPath(); ctx.roundRect(x, y, w, h, r); ctx.fill(); };
    const NEW = {
        birds(c, lt, t) {                                                          // pakshiyon ko daana + paani
            c.fillStyle = '#8a5a2b'; c.fillRect(-340, 230, 680, 34); c.fillStyle = '#c96f33'; c.beginPath(); c.moveTo(-150, 130); c.quadraticCurveTo(0, 290, 150, 130); c.fill(); c.fillStyle = '#7cc8ff'; c.beginPath(); c.ellipse(0, 130, 150, 30, 0, 0, TAU); c.fill();
            for (let i = 0; i < 34; i++) { c.fillStyle = i % 2 ? '#ffd873' : '#f0a93b'; c.beginPath(); c.arc(-320 + hash(i) * 640, 218 + hash(i + 8) * 14, 6, 0, TAU); c.fill(); }
            [[-235, '#5b8def', 1], [240, '#f28b50', -1], [-20, '#58b368', 1]].forEach(([x, col, d], i) => {
                const p = out(seg(lt, .1 + i * .35, 1 + i * .35)), fly = p < 1, peck = !fly && i < 2 ? Math.max(0, Math.sin(t * 5 + i * 2)) * .5 : 0, y0 = i === 2 ? 60 : 165;
                c.save(); c.translate(lerp(x - d * 420, x, p), lerp(-420, y0, p)); c.scale(d * 1.15, 1.15); c.rotate(peck);
                c.strokeStyle = '#7a4a1c'; c.lineWidth = 6; if (!fly) for (const q of [-12, 14]) { c.beginPath(); c.moveTo(q, 36); c.lineTo(q, 60); c.stroke(); }
                c.fillStyle = mix(col, '#000000', .25); c.beginPath(); c.moveTo(-50, 0); c.lineTo(-125, -34); c.lineTo(-108, 12); c.fill();
                c.fillStyle = col; c.beginPath(); c.ellipse(0, 0, 72, 46, -.15, 0, TAU); c.fill(); c.beginPath(); c.arc(56, -42, 34, 0, TAU); c.fill(); c.fillStyle = '#fff6e0'; c.beginPath(); c.ellipse(18, 16, 40, 24, -.2, 0, TAU); c.fill();
                c.fillStyle = '#ffb02e'; c.beginPath(); c.moveTo(86, -50); c.lineTo(120, -36); c.lineTo(86, -28); c.fill(); c.fillStyle = '#fff'; c.beginPath(); c.arc(64, -50, 11, 0, TAU); c.fill(); c.fillStyle = '#1b1b1b'; c.beginPath(); c.arc(67, -50, 6, 0, TAU); c.fill();
                c.fillStyle = mix(col, '#000000', .18); c.save(); c.translate(-8, -12); c.rotate(fly ? Math.sin(t * 26) * 1.1 - .6 : .2); c.beginPath(); c.ellipse(-26, 0, 54, 24, .1, 0, TAU); c.fill(); c.restore(); c.restore(); });
        },
        phone(c, lt, t, D) {                                                       // sandesh aata hai
            c.save(); c.rotate(-.06 + Math.sin(t * 22) * .012 * (lt % 3 < .5 ? 1 : 0));
            rr(c, -165, -320, 330, 640, 46, '#10131c'); rr(c, -145, -296, 290, 592, 30, '#eaf2ff'); rr(c, -50, -308, 100, 18, 9, '#10131c');
            [[-125, -210, 190, '#ffffff'], [-65, -90, 190, '#b9f3c5'], [-125, 30, 150, '#ffffff']].forEach(([x, y, w, col], i) => { const p = back(seg(lt, .3 + i * .7, .7 + i * .7)); if (p <= 0) return; c.save(); c.translate(x + w / 2, y + 45); c.scale(p, p); rr(c, -w / 2, -45, w, 90, 22, col); c.fillStyle = 'rgba(20,40,80,.35)'; for (let k = 0; k < 2; k++) c.fillRect(-w / 2 + 22, -20 + k * 26, w - 44 - k * 46, 11); c.restore(); });
            if (lt > 2.4) for (let i = 0; i < 3; i++) { c.fillStyle = '#6b7a99'; c.beginPath(); c.arc(-95 + i * 34, 195 + Math.sin(t * 7 + i) * 8, 10, 0, TAU); c.fill(); }
            c.restore(); const b = back(seg(lt, .4, .8)); c.fillStyle = '#ef4444'; c.beginPath(); c.arc(170, -290, 48 * b, 0, TAU); c.fill(); if (b > .5) { c.fillStyle = '#fff'; c.font = K.font(54); c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillText('1', 170, -286); }
        },
        tea(c, lt, t) {
            for (let i = 0; i < 3; i++) { c.strokeStyle = 'rgba(255,255,255,.6)'; c.lineWidth = 14; c.lineCap = 'round'; c.beginPath(); for (let k = 0; k <= 12; k++) c.lineTo(-90 + i * 80 + Math.sin(k * .7 - t * 3 + i) * 18, -60 - k * 17 * out(seg(lt, .2, 1.4))); c.stroke(); }
            c.fillStyle = '#f7f1e3'; c.beginPath(); c.ellipse(0, 250, 290, 48, 0, 0, TAU); c.fill(); c.strokeStyle = '#d9a441'; c.lineWidth = 8; c.stroke();
            c.strokeStyle = '#fff6e6'; c.lineWidth = 34; c.beginPath(); c.arc(190, 90, 72, -1.4, 1.5); c.stroke();
            c.fillStyle = '#fff6e6'; c.beginPath(); c.moveTo(-200, -20); c.quadraticCurveTo(-180, 240, 0, 240); c.quadraticCurveTo(180, 240, 200, -20); c.fill();
            c.fillStyle = '#c2410c'; c.fillRect(-190, 44, 380, 20); c.fillStyle = '#9a5a24'; c.beginPath(); c.ellipse(0, -20, 200, 42, 0, 0, TAU); c.fill(); c.strokeStyle = '#fff'; c.lineWidth = 8; c.stroke();
        },
        bill(c, lt, t) {
            const h = 560 * out(seg(lt, 0, 1.2)); c.save(); c.rotate(.04); c.beginPath(); c.rect(-220, -300, 440, h + 20); c.clip(); c.fillStyle = '#fffdf5'; c.beginPath(); c.moveTo(-200, -290); c.lineTo(200, -290); c.lineTo(200, 260);
            for (let i = 0; i < 10; i++) c.lineTo(200 - (i + .5) * 40, 260 + (i % 2 ? 0 : 26)); c.lineTo(-200, 260); c.fill();
            c.fillStyle = '#334155'; for (let i = 0; i < 6; i++) { const y = -200 + i * 58; c.fillRect(-160, y, 150 + hash(i) * 60, 14); c.fillRect(90, y, 70, 14); } c.fillStyle = '#dc2626'; c.fillRect(-160, 160, 320, 8);
            c.font = K.font(76); c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillText('₹', 0, 212); c.restore();
            for (let i = 0; i < 4; i++) { RY().coin(-270 + i * 180, 300 - Math.abs(Math.sin(t * 2.4 + i)) * 60, 34, .9); }
        },
        shop(c, lt, t, D) {
            rr(c, -290, -110, 580, 400, 8, '#f3dfb8'); rr(c, -250, -40, 330, 190, 8, '#5b3a1e'); rr(c, 120, -40, 130, 330, 8, '#7c4a21');
            for (let i = 0; i < 4; i++) { rr(c, -230 + i * 78, 40 + Math.sin(t * 1.5 + i) * 3, 56, 104, 10, ['#ef4444', '#f59e0b', '#22c55e', '#3b82f6'][i]); }
            for (let i = 0; i < 8; i++) { c.fillStyle = i % 2 ? '#fff8ea' : '#d9382a'; c.beginPath(); c.moveTo(-320 + i * 80, -230); c.lineTo(-240 + i * 80, -230); c.lineTo(-240 + i * 80, -110); c.arc(-280 + i * 80, -110, 40, 0, Math.PI); c.fill(); }
            rr(c, -190, -320, 380, 80, 16, '#7a1d12'); c.fillStyle = '#ffd873'; for (let i = 0; i < 5; i++) { c.beginPath(); c.arc(-110 + i * 55, -280, 13, 0, TAU); c.fill(); }
            person(c, 'man', -80, 300, 330, t, lt);
        },
        target(c, lt, t) {
            [['#fff', 300], ['#ef4444', 236], ['#fff', 172], ['#ef4444', 108], ['#ffd54a', 50]].forEach(([f, r], i) => { c.fillStyle = f; c.beginPath(); c.arc(0, 10, r * back(seg(lt, i * .08, .4 + i * .08)), 0, TAU); c.fill(); });
            const p = inOut(seg(lt, .8, 1.15)), k = Math.exp(-6 * Math.max(0, lt - 1.15)) * Math.sin(t * 40) * .05; c.save(); c.translate(0, 10); c.rotate(-.62 + k); c.translate(lerp(620, 0, p), 0);
            c.fillStyle = '#5b3412'; c.fillRect(0, -8, 330, 16); c.fillStyle = '#334155'; c.beginPath(); c.moveTo(-30, 0); c.lineTo(20, -20); c.lineTo(20, 20); c.fill(); c.fillStyle = '#22c55e'; for (const s of [-1, 1]) { c.beginPath(); c.moveTo(260, 0); c.lineTo(345, s * 44); c.lineTo(365, 0); c.fill(); } c.restore();
        },
        food(c, lt, t) {
            c.fillStyle = '#d9dee6'; c.beginPath(); c.ellipse(-60, 120, 270, 120, 0, 0, TAU); c.fill(); c.strokeStyle = '#9aa7b8'; c.lineWidth = 10; c.stroke();
            [['#f59e0b', -190, 90], ['#16a34a', -100, 50], ['#b91c1c', 10, 60]].forEach(([f, x, y], i) => { const p = back(seg(lt, .2 + i * .2, .6 + i * .2)); c.fillStyle = '#eef2f7'; c.beginPath(); c.ellipse(x, y, 62 * p, 34 * p, 0, 0, TAU); c.fill(); c.fillStyle = f; c.beginPath(); c.ellipse(x, y - 4, 48 * p, 22 * p, 0, 0, TAU); c.fill(); });
            c.fillStyle = '#e8c07a'; c.beginPath(); c.ellipse(-60, 165, 110, 42, 0, 0, TAU); c.fill(); c.fillStyle = '#b8803a'; for (let i = 0; i < 6; i++) { c.beginPath(); c.arc(-130 + i * 28, 160 + (i % 2) * 14, 7, 0, TAU); c.fill(); }
            const f = .3 + .55 * out(seg(lt, .5, 2)); c.fillStyle = 'rgba(210,240,255,.35)'; c.beginPath(); c.moveTo(170, -240); c.lineTo(330, -240); c.lineTo(310, 160); c.lineTo(190, 160); c.fill();
            c.save(); c.clip(); c.fillStyle = 'rgba(70,170,255,.85)'; c.beginPath(); c.moveTo(150, 170); for (let x = 150; x <= 350; x += 10) c.lineTo(x, 160 - 400 * f + Math.sin(x * .05 + t * 4) * 8); c.lineTo(350, 170); c.fill(); c.restore(); c.strokeStyle = '#fff'; c.lineWidth = 8; c.stroke();
        },
        sleep(c, lt, t) {
            glow(c, 150, -190, 260, '#fff3c4', .5); c.fillStyle = '#fff3c4'; c.beginPath(); c.arc(150, -190, 92, 0, TAU); c.fill(); c.fillStyle = '#26356b'; c.beginPath(); c.arc(190, -215, 80, 0, TAU); c.fill();
            for (let i = 0; i < 12; i++) { c.fillStyle = `rgba(255,255,255,${.3 + .6 * Math.abs(Math.sin(t + i))})`; c.beginPath(); c.arc(-330 + hash(i) * 660, -330 + hash(i + 5) * 230, 4, 0, TAU); c.fill(); }
            rr(c, -320, 130, 640, 90, 14, '#6b3f1d'); rr(c, -340, 0, 40, 270, 12, '#553015'); rr(c, 300, 60, 40, 210, 12, '#553015'); rr(c, -290, 80, 160, 70, 34, '#fff');
            c.fillStyle = '#f0c39a'; c.beginPath(); c.arc(-200, 66, 52, 0, TAU); c.fill(); c.fillStyle = '#231815'; c.beginPath(); c.arc(-206, 52, 54, Math.PI * .95, TAU * .97); c.fill(); c.strokeStyle = '#231815'; c.lineWidth = 5; c.beginPath(); c.arc(-180, 66, 10, .2, Math.PI - .2); c.stroke();
            c.fillStyle = '#4f7be0'; c.beginPath(); c.moveTo(-150, 145); c.quadraticCurveTo(-80, 20 + Math.sin(t * 1.6) * 8, 60, 60); c.quadraticCurveTo(300, 60, 300, 145); c.fill();
            for (let i = 0; i < 3; i++) { const p = (t * .35 + i / 3) % 1; c.globalAlpha = Math.sin(p * Math.PI); c.fillStyle = '#fff'; c.font = `bold ${44 + i * 16}px sans-serif`; c.textAlign = 'center'; c.fillText('Z', -130 + p * 110, -20 - p * 170); } c.globalAlpha = 1;
        },
        breath(c, lt, t, D) {
            const b = .5 + .5 * Math.sin(t * 1.2); for (let i = 0; i < 4; i++) { c.strokeStyle = rgba(D.ac, .7 - i * .15); c.lineWidth = 8 - i; c.beginPath(); c.arc(0, -10, 170 + i * 48 + b * 26, 0, TAU); c.stroke(); }
            VS().lotus(c, 0, 250, 150, '#f29bbf'); const img = DEI().image('rishi', 'sit'); if (img) c.drawImage(img, -225, -330 - b * 8, 450, 664);
        },
        clock(c, lt, t, D, it) {
            c.fillStyle = '#fff9ea'; c.beginPath(); c.arc(0, 0, 310, 0, TAU); c.fill(); c.strokeStyle = D.ac; c.lineWidth = 22; c.stroke();
            for (let i = 0; i < 12; i++) { const a = i * TAU / 12; c.fillStyle = '#4a2412'; c.beginPath(); c.arc(Math.sin(a) * 262, -Math.cos(a) * 262, i % 3 ? 8 : 15, 0, TAU); c.fill(); }
            const arc = (r, col, p) => { if (!r?.from) return; const f = r.from.split(':').map(Number), e = r.to.split(':').map(Number), A = (h, m) => ((h % 12) + m / 60) * TAU / 12 - Math.PI / 2, a0 = A(...f); let a1 = A(...e); if (a1 < a0) a1 += TAU; c.strokeStyle = col; c.lineWidth = 46; c.beginPath(); c.arc(0, 0, 205, a0, lerp(a0, a1, p)); c.stroke(); };
            arc(it.facts.shubh, '#16a34a', inOut(seg(lt, .4, 1.4))); arc(it.facts.rahu, '#dc2626', inOut(seg(lt, 1.6, 2.6)));
            const [h, m] = (it.facts.shubh?.from || '9:0').split(':').map(Number), p = out(seg(lt, 0, 1.4)), ah = ((h % 12) + m / 60) * TAU / 12 - (1 - p) * 7, am = m * TAU / 60 - (1 - p) * 30;
            c.lineCap = 'round'; for (const [a, l, w] of [[ah, 130, 20], [am, 185, 12]]) { c.strokeStyle = '#3b1a0c'; c.lineWidth = w; c.beginPath(); c.moveTo(0, 0); c.lineTo(Math.sin(a) * l, -Math.cos(a) * l); c.stroke(); } c.fillStyle = D.ac; c.beginPath(); c.arc(0, 0, 20, 0, TAU); c.fill();
        },
        color(c, lt, t, D, it) {                                                   // shubh rang ka kamal + ank
            const s = out(seg(lt, 0, .8)), col = it.script.lucky.hex; glow(c, 0, -30, 380, col, .55); c.save(); c.rotate(t * .1); VS().lotus(c, 0, 0, 330 * s, col); c.restore();
            c.fillStyle = '#fffaf0'; c.beginPath(); c.arc(0, 0, 130 * back(seg(lt, .8, 1.3)), 0, TAU); c.fill(); c.strokeStyle = D.ac; c.lineWidth = 10; c.stroke();
            if (lt > 1) { c.fillStyle = '#7a1d12'; c.textAlign = 'center'; c.textBaseline = 'middle'; c.font = K.font(170 * back(seg(lt, 1, 1.5))); c.fillText(it.script.lucky.number, 0, 10); }
        },
        mantra(c, lt, t, D, it) {                                                  // ghoomti rudraksha mala + bada daana + mantra
            for (let i = 0; i < 27; i++) { const a = i * TAU / 27 + t * .18, p = seg(lt, i * .03, i * .03 + .3); if (p > 0) VS().bead(c, Math.cos(a) * 320, Math.sin(a) * 320, 31 * p); }
            glow(c, 0, -20, 280, '#ffb347', .55); VS().rudraksha(c, 0, -30, 190 * out(seg(lt, .3, 1)), it.facts.kit.mukhi || 5);
        },
        deity(c, lt, t, D, it) { const k = it.facts.kit.devta; c.save(); KD().use(c, D.neon, K.STACK); KD().halo(0, -60, 330, t); c.restore(); DEI().draw(c, k, 0, 345, 670, { t, aura: true, float: true, alpha: out(seg(lt, 0, .5)) }); for (const x of [-270, 270]) VS().diya(c, x, 310, 1.05, t + x); },
        shield(c, lt, t, D) { const p = back(seg(lt, 0, .5)); glow(c, 0, 0, 380, '#ff5a3c', .4 + .12 * Math.sin(t * 5)); for (let i = 0; i < 2; i++) { const q = (t * .5 + i / 2) % 1; c.strokeStyle = `rgba(255,140,90,${1 - q})`; c.lineWidth = 8; c.beginPath(); c.arc(0, 0, 170 + q * 190, 0, TAU); c.stroke(); } VS().shield(c, 0, 0, 1.75 * p, '#b91c1c', '!'); },
        hourglass(c, lt, t, D) { KD().use(c, D.neon, K.STACK); KD().hourglass(0, 0, 1.45, seg(lt, 0, 1.3), t); },
        kundli(c, lt, t, D, it) {                                                  // asli kundli: Chandra + dheere grah
            const k = KU(), q = { rashi_idx: it.rashi }, f = it.facts; c.save(); c.scale(.94, .94); c.translate(-540, -820); k.usePalette(q); k.chart(c, q, seg(lt, 0, 1), seg(lt, .7, 1.1));
            k.highlight(c, f.moon_house, 'good', seg(lt, 1.1, 1.5) * (.75 + .25 * Math.sin(t * 4)));
            const H2 = r => (r - it.rashi + 12) % 12 + 1, at = {}; const put = (pl, h, d) => { const [x, y] = k.housePos(h), i = at[h] = (at[h] || 0) + 1; k.token(c, pl, x + (i - 1) * 74 - (i > 1 ? 20 : 0), y, back(seg(lt, d, d + .4)) * 1.12, it.lang, pl === 'chandra' ? 1 : 0); };
            put('chandra', f.moon_house, 1.3); Object.entries(f.planets || {}).forEach(([p, r], i) => put(p, H2(r), 2 + i * .35)); c.restore();
        },
        wheel(c, lt, t, D, it) {                                                   // chakra ghoom kar Chandra wali rashi par rukta hai
            const p = out(seg(lt, 0, 1.8)), m = it.facts.moon; zodiac(c, D, it, 0, 0, 345, -m * TAU / 12 - (1 - p) * 9, m); RY().use(c, K.STACK, it.rashi, it.lang); RY().ball(0, -20, 105 * back(seg(lt, .9, 1.4)), 'chandra', t);
            if (lt > 1.6) { c.font = K.font(54); c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillStyle = '#fff'; c.fillText(it.facts.moon_name, 0, 150); }
        },
        planets(c, lt, t, D, it) {                                                 // dheere grah apni rashi ke saath
            RY().use(c, K.STACK, it.rashi, it.lang); const ps = Object.entries(it.facts.planets || {}); c.strokeStyle = rgba('#ffffff', .25); c.lineWidth = 3;
            for (const r of [150, 260]) { c.beginPath(); c.ellipse(0, 0, r * 1.2, r, 0, 0, TAU); c.stroke(); } RY().ball(0, 0, 62, 'surya', t);
            ps.forEach(([k, r], i) => { const p = back(seg(lt, .3 + i * .4, .8 + i * .4)); if (p <= 0) return; const a = -2.35 + i * TAU / ps.length + Math.sin(t * .4 + i) * .05, x = Math.cos(a) * 270, y = Math.sin(a) * 235 - 20; RY().ball(x, y, 56 * p, k, t); c.fillStyle = '#fff'; c.textAlign = 'center'; c.textBaseline = 'middle'; c.font = K.font(38); c.fillText(`${T(it).planets[k]} · ${T(it).names[r]}`, x, y + 92); });
        },
        guest(c, lt, t, D, it) {                                                   // Chandra jis rashi ka mehmaan hai uska kirdaar
            RY().use(c, K.STACK, it.rashi, it.lang); RY().ball(0, -235, 74, 'chandra', t); c.setLineDash([6, 16]); c.lineCap = 'round'; c.strokeStyle = '#fff'; c.lineWidth = 6; c.beginPath(); c.moveTo(-150, -70); c.quadraticCurveTo(0, -250, 150, -70); c.stroke(); c.setLineDash([]);
            window.RashiMascots.draw(c, it.rashi, -165, 330, 380, { t, mood: 4, style: D.mascot, wave: true }); window.RashiMascots.draw(c, it.facts.moon, 165, 330, 380, { t: t + 1, mood: 5, style: D.mascot });
        },
        couple(c, lt, t) { person(c, 'man', -135, 345, 600, t, lt); person(c, 'lady', 135, 345, 580, t, lt - .2); RY().use(c, K.STACK); RY().heart(0, -230 + Math.sin(t * 2) * 10, 56 * back(seg(lt, .6, 1)) * (1 + .07 * Math.sin(t * 5)), '#ff4d7d'); },
        family(c, lt, t) { [['dada', -250, 480], ['mother', -90, 530], ['man', 90, 560], ['dadi', 250, 460]].forEach(([k, x, h], i) => person(c, k, x, 330, h, t, lt - i * .15)); person(c, 'girl', -10, 350, 330, t, lt - .7); },
        student(c, lt, t, D) { KD().use(c, D.neon, K.STACK); KD().icon('pustak', 0, 150, seg(lt, 0, 1.3), t, {}); person(c, 'boy', -130, 190, 480, t, lt); person(c, 'girl', 130, 190, 470, t, lt - .25); },
        lakshmi(c, lt, t, D) { DEI().draw(c, 'lakshmi', 0, 345, 670, { t, aura: true, float: true, alpha: out(seg(lt, 0, .5)) }); RY().use(c, K.STACK); for (let i = 0; i < 9; i++) { const p = (t * .32 + hash(i)) % 1; RY().coin(-320 + hash(i + 4) * 640, -340 + p * 660, 24, Math.abs(Math.cos(t * 3 + i)) * .8 + .15); } },
    };
    /** Chitra ki chaabi: "I:" Rashi Yog ka topic · "U:" uska upay · "N:" Khaas Din ka neon · baaki NEW */
    function drawArt(ctx, D, it, key, cx, cy, s, lt, t) {
        ctx.save(); ctx.translate(cx, cy); ctx.scale(s, s); ctx.lineCap = 'butt';
        const [m, k] = key.includes(':') ? key.split(':') : ['', key];
        if (m === 'N') { KD().use(ctx, D.neon, K.STACK); const z = { pustak: .85, lakshmi: .95, dhanush: .85 }[k] || .92; ctx.scale(z, z); KD().icon(k, 0, 20, seg(lt, 0, 1.5), t, {}); }
        else if (m) { RY().use(ctx, K.STACK, it.rashi, it.lang); const z = { vivah: .9, loan: .82, rajneeti: .9, ghar: .85 }[k] || .95; ctx.scale(z, z); (m === 'I' ? RY().ILLUS : RY().UPAY)[k](0, m === 'U' ? -10 : 20, lt, t, 'good', {}, null); }
        else { RY().use(ctx, K.STACK, it.rashi, it.lang); (NEW[k] || NEW.shield)(ctx, lt, t, D, it); }
        ctx.restore();
    }
    // Section + beat → kaunse chitra chalenge. Har video aage wale se shuru karti hai.
    const ART = {
        hook: [['phone', 'N:man', 'tea'], ['guest', 'phone', 'tea'], ['kundli']],
        grah: [['kundli', 'wheel', 'guest'], ['guest', 'wheel', 'N:chandra', 'kundli'], ['planets']],
        career: [['I:career', 'N:kaam', 'target'], ['shop', 'N:kaam', 'I:paisa'], ['student', 'N:pustak'], ['target', 'N:dhanush', 'N:man']],
        money: [['I:paisa', 'lakshmi', 'N:lakshmi'], ['bill', 'shop', 'I:ghar'], ['N:paisa', 'shield', 'I:paisa'], ['N:kalash', 'I:paisa', 'target', 'N:paisa']],
        love: [['couple', 'I:vivah', 'N:rishta'], ['I:prem', 'phone'], ['N:rishta', 'couple', 'phone'], ['family', 'I:parivaar', 'I:ghar', 'N:ghar']],
        health: [['I:sehat', 'N:surya'], ['food', 'N:kheer'], ['sleep', 'N:chandra'], ['breath', 'I:sehat', 'N:surya']],
        warning: [['shield', 'N:rahu', 'N:grahan'], ['hourglass', 'N:man'], ['breath', 'tea', 'N:man']],
        lucky: [['color'], ['clock']], upay: [['U:diya'], ['mantra'], ['deity']], outro: [['deity']],
    };
    // Beat ki baat me ye shabd ho to wahi chitra. Poora shabd hi (W): "અડચણો" me "ચણ" ya "સાચા" me "ચા" nahi ginna. E = shabd wahin khatam.
    const W0 = '(?:^|[^\\p{L}\\p{M}])', E0 = '(?![\\p{L}\\p{M}])', word = (a, end = false) => new RegExp(`${W0}(?:${a})${end ? E0 : ''}`, 'u');
    const WORDS = [[word('તુલસી|तुलसी'), 'U:tulsi', 'upay'], [word('પીપળ|पीपल'), 'U:peepal', 'upay'], [word('પક્ષી|ચકલી|કબૂતર|पक्षी|पंछी|कबूतर|चिड़िय'), 'birds', 'upay'], [word('રોટલી|रोटी'), 'U:roti', 'upay'],
        [word('દાન|दान', true), 'U:daan', 'upay'], [word('દીવ|દીપ|दीप|दीय|दिय[ाे]'), 'U:diya', 'upay'], [word('જળ|સૂર્ય|जल|सूर्य'), 'U:jal', 'upay'],
        [word('બિલ|બીલ|बिल', true), 'bill'], [word('સંદેશ|મેસેજ|ફોન|संदेश|मैसेज|फ़ोन|फोन'), 'phone'], [word('ઊંઘ|नींद'), 'sleep'], [word('ચા|चाय', true), 'tea']];

    // ---------------- YOJANA: kaunsa beat kaise dikhega ----------------
    const PLANS = new WeakMap();
    function plan(it) {
        if (PLANS.has(it.script)) return PLANS.get(it.script);
        const D = design(it.n), used = new Set(); let who = 0;
        const res = it.script.sections.map((s, i) => s.beats.map((b, j) => {
            const list = ((ART[s.key] || ART.hook)[j] || ['target']).filter(a => a !== 'guest' || it.facts.moon !== it.rashi); let art = null;
            for (const [re, a, only] of WORDS) if ((only ? only === s.key && j === 0 : !['upay', 'lucky', 'grah', 'outro', 'din'].includes(s.key)) && (re.test(b.show) || re.test(b.say)) && !used.has(a)) { art = a; break; }
            if (!art) { const r = list.map((_, k) => list[(k + D.art) % list.length]); art = r.find(a => !used.has(a)) || r[0]; }
            if (s.key !== 'hook' || j === 1) used.add(art);                        // hook ke pehle aur teesre beat ka apna drishya hai
            // Lamba beat: aadhe raste me doosra chitra (screen ruki hui na lage)
            const art2 = !['upay', 'lucky', 'hook', 'outro', 'grah', 'din'].includes(s.key) ? list.find(a => a !== art && !used.has(a)) || list.find(a => a !== art) || null : null;
            let view = VIEWS[(D.views + i) % 5][j % 4];
            if (s.key === 'grah' || s.key === 'lucky') view = j === 1 && s.key === 'grah' ? 'pandit' : 'card';        // kundli / ghadi dikhni hi chahiye
            if (s.key === 'din') view = 'day';
            if (s.key === 'upay') view = ['card', 'card', 'full'][j];
            if (s.key === 'warning' && j === 0) view = 'pandit';
            if (s.key === 'hook' || s.key === 'outro') view = s.key;
            if (view === 'pandit') who++;
            return { view, art, art2, flip: (i + (D.layout > 2 ? 1 : 0)) % 2 === 1, pose: poseOf(D, s.key, who) };
        }));
        PLANS.set(it.script, res);
        return res;
    }

    // ---------------- CHITRA KA FRAME + DABBA ----------------
    /** Neon chitra ke peeche gehra, baaki ke peeche khula rang */
    const tone = (D, key) => String(key).startsWith('N:') || key === 'hourglass' ? [mix(D.plate[1], '#000000', .25), mix(D.plate[1], '#000000', .72)] : D.plate;
    function plate(ctx, D, cx, cy, r, t, lt, key) {
        const p = back(seg(lt, 0, .5)), R = r * p; if (R <= 4) return;
        if (key === 'kundli') { VS().mandala(ctx, cx, cy, R * 1.32, 18, D.light ? D.ac2 : D.ac, .3, t * .06); return; }
        const g = ctx.createRadialGradient(cx, cy - R * .2, R * .1, cx, cy, R * 1.15); const [p0, p1] = tone(D, key); g.addColorStop(0, p0); g.addColorStop(1, p1);
        ctx.save(); ctx.fillStyle = g; ctx.strokeStyle = D.ac; ctx.lineWidth = 9;
        const f = D.frame; ctx.beginPath();
        if (f === 0) { ctx.arc(cx, cy, R, 0, TAU); ctx.fill(); ctx.stroke(); for (let i = 0; i < 28; i++) { const a = i * TAU / 28 + t * .08; VS().marigold(ctx, cx + Math.cos(a) * R, cy + Math.sin(a) * R, 15, i % 2 ? ['#f59e0b', '#fde68a'] : ['#ea580c', '#fdba74']); } }
        else if (f === 1) { ctx.roundRect(cx - R * 1.08, cy - R * .96, R * 2.16, R * 1.92, 46); ctx.fill(); ctx.stroke(); ctx.lineWidth = 3; ctx.beginPath(); ctx.roundRect(cx - R * 1.08 + 18, cy - R * .96 + 18, R * 2.16 - 36, R * 1.92 - 36, 32); ctx.stroke(); }
        else if (f === 2) { const w = R * .98, b = cy + R * .98; ctx.moveTo(cx - w, b); ctx.lineTo(cx - w, cy - R * .3); ctx.quadraticCurveTo(cx - w, cy - R * .8, cx - w * .4, cy - R * .88); ctx.quadraticCurveTo(cx - w * .1, cy - R * .92, cx, cy - R * 1.08); ctx.quadraticCurveTo(cx + w * .1, cy - R * .92, cx + w * .4, cy - R * .88); ctx.quadraticCurveTo(cx + w, cy - R * .8, cx + w, cy - R * .3); ctx.lineTo(cx + w, b); ctx.closePath(); ctx.fill(); ctx.stroke(); }
        else if (f === 3) { VS().mandala(ctx, cx, cy, R * 1.12, 16, D.light ? D.ac2 : D.ac, .75, t * .1); ctx.beginPath(); ctx.arc(cx, cy, R * .93, 0, TAU); ctx.fill(); }
        else { for (let i = 0; i < 8; i++) { const a = Math.PI / 8 + i * TAU / 8; ctx.lineTo(cx + Math.cos(a) * R * 1.05, cy + Math.sin(a) * R * 1.05); } ctx.closePath(); ctx.fill(); ctx.stroke(); ctx.setLineDash([2, 22]); ctx.lineCap = 'round'; ctx.lineWidth = 10; ctx.beginPath(); ctx.arc(cx, cy, R * .9, t * .1, TAU + t * .1); ctx.stroke(); }
        ctx.restore();
    }
    function secChip(ctx, D, it, key, x, y, lt, align = 'left') { const s = T(it).sec[key]; if (s) pill(ctx, D, s, x, y, 38, { align, p: seg(lt, .05, .5), bg: key === 'warning' ? '#dc2626' : D.ac, fg: key === 'warning' ? '#fff' : undefined }); }
    /** Extra jaankari: rang / samay / mantra — card ke neeche */
    function extras(ctx, D, it, key, j, x, y, w, lt, align) {
        const f = it.facts, l = it.script.lucky, w1 = T(it), X = align === 'center' ? x + w / 2 : x, fg = D.cardFg;
        if (key === 'lucky' && j === 0) return void [[w1.color, l.color], [w1.num, l.number]].forEach(([a, b], i) => one(ctx, `${a}: ${b}`, X, y + i * 62, 46, i ? fg : fg, { align, maxW: w, a: seg(lt, .8 + i * .5, 1.2 + i * .5) }));
        if (key === 'lucky' && j === 1) return void [[w1.shubh, f.shubh, '#16a34a'], [w1.rahu, f.rahu, '#dc2626']].forEach(([a, r, c], i) => pill(ctx, D, `${a}  ${clock12(r.from)} – ${clock12(r.to)}`, X, y + i * 88, 44, { align, bg: c, fg: '#fff', p: seg(lt, .5 + i * 1.2, .9 + i * 1.2), maxW: w - 80 }));
        if (key === 'grah' && !j) return void one(ctx, `${f.tithi} · ${f.nakshatra}`, X, y + 6, 44, fg, { align, maxW: w, a: seg(lt, .9, 1.4) });
        if (key === 'upay' && j === 1) { const q = fit(ctx, f.kit.mantra, w, 130, 48, 28); ctx.save(); ctx.globalAlpha *= seg(lt, .7, 1.2); ctx.fillStyle = D.ac; ctx.textAlign = align; K.drawLines(ctx, q.lines, X, y + 30, q.lh); ctx.restore(); }
    }
    const hasExtra = (key, j) => key === 'grah' && !j ? 80 : key === 'lucky' ? 170 : key === 'upay' && j === 1 ? 140 : 0;

    function viewCard(ctx, D, it, s, j, P, lt, dur, t) {
        const b = s.beats[j], wide = D.layout === 2 && !hasExtra(s.key, j), left = D.layout === 0 || D.layout === 3 ? !P.flip : P.flip;   // left = chitra baayein
        const cx = wide ? W / 2 : left ? 490 : W - 490, cy = wide ? 408 : 500, S = wide ? .74 : .93, drift = 1 + .025 * lt / Math.max(4, dur);
        plate(ctx, D, cx, cy, wide ? 280 : 372, t, P.al ?? lt, P.art); drawArt(ctx, D, it, P.art, cx, cy, S * drift, P.al ?? lt, t);
        if (wide) {
            secChip(ctx, D, it, s.key, 90, 170, lt);
            const f = fit(ctx, b.show, 1500, 150, 74, 34, 1.3), w = Math.min(1720, Math.max(760, f.w + 140)), p = out(seg(lt, .1, .5));
            ctx.save(); ctx.globalAlpha *= p; rr(ctx, W / 2 - w / 2, 716 + (1 - p) * 60, w, 172, 34, rgba(D.card, .94)); ctx.strokeStyle = D.ac; ctx.lineWidth = 5; ctx.stroke(); ctx.restore();
            kinetic(ctx, D, b.show, W / 2, 803, { maxW: 1500, maxH: 150, size: 74, align: 'center', color: D.cardFg, lt: lt - .3 }); return;
        }
        const x = left ? 940 : 90, w = 890, ex = hasExtra(s.key, j), f = fit(ctx, b.show, w - 130, 360, 100, 40, 1.3), h = f.h + 210 + ex, y = 500 - h / 2, p = out(seg(lt, .05, .5)), open = D.layout === 3;
        ctx.save(); ctx.globalAlpha *= clamp(p * 1.6); ctx.translate((1 - p) * (left ? 140 : -140), 0);
        if (D.layout === 4) { ctx.translate(x + w / 2, 500); ctx.rotate(-.014); ctx.translate(-x - w / 2, -500); }
        if (!open) {
            ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 36; ctx.shadowOffsetY = 12; rr(ctx, x, y, w, h, D.layout === 1 ? 10 : 40, rgba(D.card, .95)); ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
            if (D.layout === 1) { rr(ctx, x - 16, y - 16, w + 32, 26, 13, D.ac); rr(ctx, x - 16, y + h - 10, w + 32, 26, 13, D.ac); }        // lipta hua patra
            else { ctx.strokeStyle = D.ac; ctx.lineWidth = 5; ctx.beginPath(); ctx.roundRect(x, y, w, h, 40); ctx.stroke(); if (D.layout === 4) for (const [a, q] of [[x, y], [x + w, y], [x, y + h], [x + w, y + h]]) VS().marigold(ctx, a, q, 26, ['#f59e0b', '#fde68a']); }
        } else rr(ctx, x, y + 14, 12, h - 28, 6, D.ac);
        const col = open ? D.fg : D.cardFg; secChip(ctx, D, it, s.key, x + 60, y + 74, lt);
        kinetic(ctx, D, b.show, x + 62, y + 132 + f.h / 2, { maxW: w - 130, maxH: 360, size: 100, color: col, lt: lt - .35, hi: open ? D.ac : D.light ? D.ac : D.ac });
        const DD = open ? { ...D, cardFg: D.fg } : D; extras(ctx, DD, it, s.key, j, x + 62, y + 190 + f.h, w - 130, lt, 'left');
        if (!ex) for (let i = 0; i < s.beats.length; i++) rr(ctx, x + 62 + i * 56, y + h - 44, 42, 9, 5, i <= j ? D.ac : rgba(col, .25));
        ctx.restore();
    }
    function viewFull(ctx, D, it, s, j, P, lt, dur, t) {                              // Khaas Din ka aasmaan poori screen par + bada chitra + neeche patti
        const p = out(seg(lt, 0, .5)); ctx.save(); ctx.globalAlpha *= p; const g = ctx.createLinearGradient(0, 0, 0, H); const [p0, p1] = tone(D, P.art); g.addColorStop(0, p1); g.addColorStop(.6, p0); g.addColorStop(1, p1); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        ctx.save(); ctx.scale(W / 1080, W / 1080); ctx.translate(0, -560); KD().use(ctx, D.neon, K.STACK); KD().sky(['rays', 'stars', 'mandala', 'waves'][(D.art + j) % 4], t); ctx.restore();
        VS().mandala(ctx, W / 2, 392, 440, 20, D.light ? '#ffe9b0' : D.ac, .3, t * .06);
        const z = 1.02 + .05 * lt / Math.max(4, dur); drawArt(ctx, D, it, P.art, W / 2, 392, z * .77, P.al ?? lt, t);
        if (['I:', 'N:', 'U:'].includes(P.art.slice(0, 2))) { mascot(ctx, D, it, P.flip ? 300 : W - 300, 690, 400, t, lt - .4, 0); }
        ctx.restore();
        const f = fit(ctx, b(s, j), 1380, 110, 72, 34, 1.25), w = Math.min(1700, f.w + 210), q = out(seg(lt, .2, .65)), x = W / 2 - w / 2;
        ctx.save(); ctx.globalAlpha *= clamp(q * 2); ctx.beginPath(); ctx.rect(W / 2 - w * q / 2 - 60, 680, w * q + 120, 240); ctx.clip();
        ctx.fillStyle = D.ac; ctx.beginPath(); ctx.moveTo(x - 40, 756); ctx.lineTo(x + w + 40, 756); ctx.lineTo(x + w, 822); ctx.lineTo(x + w + 40, 888); ctx.lineTo(x - 40, 888); ctx.lineTo(x, 822); ctx.fill();
        rr(ctx, x + 14, 764, w - 28, 116, 14, D.card); ctx.restore();
        kinetic(ctx, D, b(s, j), W / 2, 824, { maxW: 1380, maxH: 110, size: 72, align: 'center', color: D.cardFg, lt: lt - .5 }); secChip(ctx, D, it, s.key, W / 2, 716, lt, 'center');
    }
    const b = (s, j) => s.beats[j].show;
    function viewPandit(ctx, D, it, s, j, P, lt, dur, t, talk) {
        const left = !P.flip, px = left ? 480 : W - 480; pandit(ctx, D, P.pose, px, 905, POSES[P.pose]?.post === 'seated' ? 690 : 780, t, lt, talk, { side: left ? -1 : 1 });
        const x = left ? 900 : 90, w = 930; drawQuote(ctx, D, it, s, b(s, j), x, w, lt, left);
        ctx.save(); const ix = left ? 1690 : 850; ctx.globalAlpha *= seg(lt, .6, 1); plate(ctx, { ...D, frame: 0 }, ix, 745, 108, t, P.al ?? lt - .6, P.art); drawArt(ctx, D, it, P.art, ix, 745, .25, P.al ?? lt - .6, t); ctx.restore();
    }
    function drawQuote(ctx, D, it, s, text, x, w, lt, left) {                         // bolne wale ka gubbara
        const f = fit(ctx, text, w - 130, 300, 84, 40, 1.3), h = f.h + 180, y = 400 - h / 2, p = back(seg(lt, .1, .5)); ctx.save(); ctx.translate(left ? x : x + w, 400); ctx.scale(p, p); ctx.translate(left ? -x : -x - w, -400);
        ctx.fillStyle = rgba(D.card, .96); ctx.strokeStyle = D.ac; ctx.lineWidth = 6; ctx.beginPath(); ctx.roundRect(x, y, w, h, 44); ctx.fill(); ctx.stroke();
        const e = left ? x : x + w, d = left ? -1 : 1; ctx.beginPath(); ctx.moveTo(e - d * 4, 370); ctx.lineTo(e + d * 62, 420); ctx.lineTo(e - d * 4, 450); ctx.fill(); ctx.beginPath(); ctx.moveTo(e, 370); ctx.lineTo(e + d * 62, 420); ctx.lineTo(e, 450); ctx.stroke();
        secChip(ctx, D, it, s.key, x + 60, y + 72, lt); kinetic(ctx, D, text, x + 64, y + 122 + f.h / 2, { maxW: w - 130, maxH: 300, size: 84, color: D.cardFg, lt: lt - .35 }); ctx.restore();
    }
    function viewMascot(ctx, D, it, s, j, P, lt, dur, t, talk) {
        const left = !P.flip, px = left ? 470 : W - 470; ctx.save(); ctx.globalAlpha *= .9; zodiac(ctx, D, it, px, 470, 400, t * .06 - it.rashi * TAU / 12, it.rashi, seg(lt, 0, .4) * .5); ctx.restore();
        mascot(ctx, D, it, px, 890, 690, t, lt, talk, { star: it.script.rating > 3 && s.key !== 'warning' }); drawQuote(ctx, D, it, s, b(s, j), left ? 900 : 90, 930, lt, left);
        ctx.save(); const ix = left ? 1690 : 850; ctx.globalAlpha *= seg(lt, .6, 1); plate(ctx, { ...D, frame: 0 }, ix, 745, 108, t, P.al ?? lt - .6, P.art); drawArt(ctx, D, it, P.art, ix, 745, .25, P.al ?? lt - .6, t); ctx.restore();
    }
    // Subah → raat: aasmaan ka rang, suraj / chaand ki chaal, gaon–shehar, us samay ka kaam
    const SKY = [['#ff9a5a', '#ffd9a0', '#7a3b2e'], ['#3fa9f5', '#bfe8ff', '#2f6b3a'], ['#5b2a86', '#ff7a59', '#3a1840'], ['#050a26', '#1d2c66', '#0a1030']];
    function viewDay(ctx, D, it, s, j, P, lt, dur, t, talk) {
        const k = Math.min(3, j), prev = SKY[Math.max(0, k - 1)], now = SKY[k], q = k ? inOut(seg(lt, 0, 1.2)) : 1, c = i => mix(prev[i], now[i], q);
        ctx.save(); const g = ctx.createLinearGradient(0, 0, 0, 900); g.addColorStop(0, c(0)); g.addColorStop(1, c(1)); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        if (k === 3) for (let i = 0; i < 80; i++) { ctx.fillStyle = `rgba(255,255,255,${q * (.2 + .7 * Math.abs(Math.sin(t * (.5 + hash(i)) + i)))})`; ctx.fillRect(hash(i) * W, hash(i + 40) * 640, 4, 4); }
        const u = (k + out(seg(lt, 0, dur)) * .8 + .1) / 3.4, a = Math.PI * (1 + Math.min(1.02, u * 1.05)), sx = W / 2 + Math.cos(k === 3 ? Math.PI * (1.25 + .12 * seg(lt, 0, dur)) : a) * 780, sy = 720 + Math.sin(k === 3 ? Math.PI * 1.36 : a) * 520; RY().use(ctx, K.STACK, it.rashi, it.lang); RY().ball(sx, sy, k === 3 ? 82 : 96, k === 3 ? 'chandra' : 'surya', t);
        const base = c(2), cols = [mix(base, c(1), .55), mix(base, c(1), .25), base], kinds = ['hills', 'city', 'temples', 'forest', 'mountains']; parallax(ctx, D, t, kinds[(D.art) % 5], 650, cols, k > 1); parallax(ctx, D, t, kinds[(D.art + 2) % 5], 760, cols.map(z => mix(z, '#000000', .2)), k > 1); ctx.fillStyle = mix(base, '#000000', .35); ctx.fillRect(0, 880, W, 200);
        const left = !P.flip, px = left ? 470 : W - 470;
        if ((D.art + j) % 3 === 0) pandit(ctx, D, P.pose, px, 900, 690, t, lt, talk, { side: left ? -1 : 1 }); else mascot(ctx, D, it, px, 900, 560, t, lt, talk, { star: k === 1, mood: 4 });
        const x = left ? 900 : 110, w = 900, f = fit(ctx, b(s, j), w - 120, 280, 82, 40, 1.3), h = f.h + 190, p = out(seg(lt, .15, .6)), y = 470 - h / 2; ctx.globalAlpha *= p; ctx.translate(0, (1 - p) * 60); rr(ctx, x, y, w, h, 36, rgba(D.light ? '#ffffff' : D.card, .92)); ctx.strokeStyle = D.ac; ctx.lineWidth = 5; ctx.stroke();
        const col = D.light ? D.cardFg : D.cardFg; T(it).part.forEach((n, i) => pill(ctx, D, n, x + 60 + i * 200, y + 72, 36, { p: 1, bg: i === k ? D.ac : rgba(col, .14), fg: i === k ? undefined : col, maxW: 150 }));
        kinetic(ctx, D, b(s, j), x + 60, y + 130 + f.h / 2, { maxW: w - 120, maxH: 280, size: 82, color: col, lt: lt - .4 }); ctx.restore();
    }

    // ---------------- 🎣 HOOK: pehla frame hi zabardast; har video ka drishya alag ----------------
    /** Bade shabd: turant dikhte hain (t = 0 par bhi pehla shabd), halki dhadkan. */
    function bigText(ctx, D, text, x, cy, w, lt, align = 'left', size = 168, maxH = 520) {
        const z = 1 + .012 * Math.sin(lt * 5) + .02 * seg(lt, 0, 6); ctx.save(); ctx.translate(x, cy); ctx.scale(z, z);
        kinetic(ctx, D, text, 0, 0, { maxW: w, maxH, size, align, color: D.light ? D.fg : '#ffffff', lt: lt + .2, mode: 1, step: .16, box: true, stroke: D.light ? '#ffffff' : 'rgba(0,0,0,.65)' }); ctx.restore();
    }
    function shock(ctx, D, x, y, lt, at = .3) { for (let i = 0; i < 3; i++) { const p = seg(lt, at + i * .12, at + .9 + i * .12); if (p > 0 && p < 1) { ctx.strokeStyle = rgba(D.ac, 1 - p); ctx.lineWidth = 26 * (1 - p); ctx.beginPath(); ctx.arc(x, y, 120 + out(p) * 900, 0, TAU); ctx.stroke(); } } }
    function burst(ctx, D, x, y, t, a = .22) { ctx.save(); ctx.translate(x, y); ctx.rotate(t * .18); ctx.fillStyle = rgba(D.ac, a); for (let i = 0; i < 16; i++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-110, -2000); ctx.lineTo(110, -2000); ctx.fill(); } ctx.restore(); }
    const HOOK = {
        slam(ctx, D, it, txt, lt, t, talk) {                                       // rashi ka sikka girta hai, zameen hilti hai
            const p = seg(lt, 0, .3), r = lerp(430, 300, p * p), k = Math.exp(-5 * Math.max(0, lt - .3)) * (lt > .3 ? 22 : 0); ctx.save(); ctx.translate(Math.sin(t * 90) * k, Math.cos(t * 70) * k); burst(ctx, D, 500, 500, t); shock(ctx, D, 500, 500, lt);
            emblem(ctx, D, it.rashi, 500, 490, r, t); if (lt > .9) mascot(ctx, D, it, 740, 900, 420, t, lt - .9, talk, { wave: true }); bigText(ctx, D, txt, 940, 470, 860, lt); ctx.restore();
        },
        pandit(ctx, D, it, txt, lt, t, talk) {                                     // Pandit ji bilkul paas se, rok kar bolte hue
            burst(ctx, D, 1420, 520, t, .16); const z = 1 + .06 * out(seg(lt, 0, 5)); ctx.save(); ctx.translate(1420, 900); ctx.scale(z, z); ctx.translate(-1420, -900); const id = poseOf(D, 'mistake'); pandit(ctx, D, id, 1420, POSES[id]?.post === 'seated' ? 1120 : 1520, POSES[id]?.post === 'seated' ? 1010 : 1420, t, lt + .4, talk); ctx.restore();
            const g = ctx.createRadialGradient(W / 2, H / 2, 500, W / 2, H / 2, 1150); g.addColorStop(0, 'rgba(160,0,0,0)'); g.addColorStop(1, `rgba(170,10,10,${.45 + .15 * Math.sin(t * 6)})`); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H); bigText(ctx, D, txt, 110, 470, 900, lt);
        },
        door(ctx, D, it, txt, lt, t, talk) {                                       // mandir ke darwaze khulte hain
            const o = inOut(seg(lt, .25, 1.5)); ctx.fillStyle = '#2a1206'; ctx.fillRect(0, 0, W, H); glow(ctx, W / 2, 470, 1100, '#ffd873', .95); burst(ctx, { ...D, ac: '#fff3c4' }, W / 2, 470, t, .3); VS().mandala(ctx, W / 2, 440, 430, 20, '#b45309', .5, t * .1);
            mascot(ctx, D, it, W / 2, 668, 520, t, Math.max(.3, lt - .5), talk, { mood: 5, star: true });
            for (const s of [-1, 1]) { const w = (W / 2) * (1 - .8 * o), x = s < 0 ? 0 : W - w, g = ctx.createLinearGradient(x, 0, x + w, 0); g.addColorStop(s < 0 ? 0 : 1, '#5a2509'); g.addColorStop(s < 0 ? 1 : 0, '#a4531b'); ctx.fillStyle = g; ctx.fillRect(x, 0, w, H); ctx.strokeStyle = '#f0b64a'; ctx.lineWidth = 12; ctx.strokeRect(x + 14, 14, w - 28, H - 28);
                for (let r = 0; r < 4; r++) for (let c = 0; c < 3; c++) { const bx = x + w * (.22 + c * .28), by = 150 + r * 255; VS().lotus(ctx, bx, by, Math.min(62, w * .11), '#d98a2b', '#ffe08a'); } }
            const q = seg(lt, .6, 1.1); ctx.save(); ctx.globalAlpha *= Math.max(lt < .6 ? 1 : 0, q); rr(ctx, 120, 690, W - 240, 220, 40, 'rgba(38,12,4,.86)'); ctx.strokeStyle = '#ffd873'; ctx.lineWidth = 6; ctx.stroke(); ctx.restore(); bigText(ctx, { ...D, light: false, ac: '#ffd873' }, txt, W / 2, 800, 1500, lt, 'center', 140, 200);
        },
        cards(ctx, D, it, txt, lt, t, talk) {                                      // teen raaz: teesra chamakta hai
            burst(ctx, D, W / 2, 620, t, .15); const NUM = ['1', '2', '3'];
            NUM.forEach((n, i) => { const p = back(seg(lt + .25, i * .22, .4 + i * .22)), x = W / 2 + (i - 1) * 440, big = i === 2, y = 640 + (1 - p) * 500 + Math.sin(t * 2 + i) * 10; ctx.save(); ctx.translate(x, y); ctx.rotate((i - 1) * .07 + (big ? Math.sin(t * 9) * .012 : 0)); const s = big ? 1.12 + .03 * Math.sin(t * 5) : .94; ctx.scale(s, s); if (big) glow(ctx, 0, 0, 420, D.ac, .8);
                rr(ctx, -165, -235, 330, 470, 34, big ? D.ac : D.plate[1]); ctx.strokeStyle = big ? '#fff' : D.ac; ctx.lineWidth = 9; ctx.stroke(); VS().mandala(ctx, 0, 0, 150, 12, big ? '#5a1a08' : D.ac, .45, t * (big ? .6 : .2)); ctx.fillStyle = big ? (D.light ? '#fff' : '#3a1206') : '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.font = K.font(230); ctx.fillText(big && lt > 1.4 ? '?' : n, 0, 12); ctx.restore(); });
            emblem(ctx, D, it.rashi, 190, 720, 120, t); bigText(ctx, D, txt, W / 2, 235, 1640, lt, 'center', 140, 250);
        },
        clock(ctx, D, it, txt, lt, t, talk) {                                      // ghadi tezi se ghoomti hai, din ki roshni badalti hai
            const p = out(seg(lt, 0, 2.6)), k = (1 - p) * 2; ctx.fillStyle = rgba(['#ff9a5a', '#3fa9f5', '#5b2a86'][Math.floor((1 - p) * 8) % 3], .22); ctx.fillRect(0, 0, W, H); burst(ctx, D, 1400, 500, t, .14);
            ctx.save(); ctx.translate(1400, 500); const s = 1.2 + .03 * Math.sin(t * 4); ctx.scale(s, s); ctx.fillStyle = '#fff9ea'; ctx.beginPath(); ctx.arc(0, 0, 310, 0, TAU); ctx.fill(); ctx.strokeStyle = D.ac; ctx.lineWidth = 26; ctx.stroke(); for (let i = 0; i < 12; i++) { const a = i * TAU / 12; ctx.fillStyle = '#4a2412'; ctx.beginPath(); ctx.arc(Math.sin(a) * 262, -Math.cos(a) * 262, i % 3 ? 8 : 16, 0, TAU); ctx.fill(); }
            ctx.lineCap = 'round'; for (const [v, l, w] of [[1, 235, 22], [9, 285, 13]]) { const a = -k * TAU * v * 1.2 + (v > 1 ? 1.1 : 4.1); ctx.strokeStyle = 'rgba(160,20,20,.9)'; ctx.lineWidth = w; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(Math.sin(a) * l, -Math.cos(a) * l); ctx.stroke(); }
            window.RashiMascots.draw(ctx, it.rashi, 0, 200, 330, { t, mood: 4, talk: talk > .03 ? talk : null, style: D.mascot, wave: true }); ctx.restore();
            bigText(ctx, D, txt, 110, 480, 860, lt);
        },
        wheel(ctx, D, it, txt, lt, t, talk) {                                      // chakra ghoom kar isi rashi par rukta hai
            const p = out(seg(lt, 0, 1.7)), rot = -it.rashi * TAU / 12 - (1 - p) * 14; burst(ctx, D, 500, 540, t, .14); ctx.save(); ctx.translate(500, 520); const z = 1.18 + .05 * Math.sin(seg(lt, 1.6, 2) * Math.PI); ctx.scale(z, z); zodiac(ctx, D, it, 0, 0, 370, rot, lt > 1.3 ? it.rashi : 99);
            window.RashiMascots.draw(ctx, it.rashi, 0, 205, 420 * (.4 + .6 * back(seg(lt, 1.1, 1.6))), { t, mood: 5, star: true, talk: talk > .03 ? talk : null, style: D.mascot, wave: true }); ctx.fillStyle = '#ef4444'; ctx.strokeStyle = '#fff'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(-34, -420); ctx.lineTo(34, -420); ctx.lineTo(0, -350); ctx.closePath(); ctx.fill(); ctx.stroke(); ctx.restore(); shock(ctx, D, 500, 520, lt, 1.6); bigText(ctx, D, txt, 1010, 480, 820, lt);
        },
    };
    function viewHook(ctx, D, it, s, j, P, lt, dur, t, talk) {
        const txt = b(s, j);
        if (j === 0) {
            HOOK[D.hook](ctx, D, it, txt, lt, t, talk);
            const hx = { slam: [500, 'center'], pandit: [110, 'left'], door: [W / 2, 'center'], cards: [W / 2, 'center'], clock: [110, 'left'], wheel: [1010, 'left'] }[D.hook], y = { door: 70, cards: 70, slam: 90 }[D.hook] || 120;   // kis rashi ki baat hai — pehle hi pal
            pill(ctx, D, `${nameOf(it)} ${T(it).rashi}`, hx[0], y, 58, { align: hx[1], p: 1 }); return;
        }
        if (j === 1) {                                                               // wahi pal, bada karke
            burst(ctx, D, 1380, 500, t, .12); plate(ctx, D, 1400, 480, 390, t, lt, P.art); drawArt(ctx, D, it, P.art, 1400, 480, .98 + .08 * seg(lt, 0, dur), lt, t);
            if (D.hook === 'pandit') mascot(ctx, D, it, 930, 900, 400, t, lt - .3, talk); else { const id = poseOf(D, 'ask'); pandit(ctx, D, id, 960, 905, 520, t, lt - .3, talk, { halo: false }); }
            bigText(ctx, D, txt, 100, 400, 760, lt, 'left', 124, 480); return;
        }
        // teesra: is video me kya-kya — chapter ek-ek karke, upay par taala
        const keys = it.script.sections.map(x => x.key).filter(k => !['hook', 'outro', 'grah', 'lucky', 'upay'].includes(k)).slice(0, 4), ic = { din: 'N:surya', career: 'I:career', money: 'I:paisa', love: 'I:prem', health: 'I:sehat', warning: 'shield', upay: 'U:diya' };
        bigText(ctx, D, txt, W / 2, 230, 1500, lt, 'center', 112, 220);
        [...keys, 'upay'].forEach((k, i) => { const p = seg(lt, .3 + i * .45, .7 + i * .45), x = 250 + i * 355, last = k === 'upay', y = 600; if (p <= 0) return; ctx.save(); ctx.translate(x, y); ctx.scale(back(p) * (last ? 1.08 : 1), back(p) * (last ? 1.08 : 1)); if (last) glow(ctx, 0, 0, 260, D.ac, .6 + .2 * Math.sin(t * 5)); plate(ctx, { ...D, frame: last ? 0 : 1 }, 0, 0, 148, t, 9, ''); drawArt(ctx, D, it, ic[k], 0, 0, .34, 3, t + 3); pill(ctx, D, last ? T(it).end : T(it).sec[k], 0, 196, 34, { align: 'center', maxW: 300, bg: last ? '#16a34a' : D.ac, fg: last ? '#fff' : undefined }); ctx.restore(); });
    }
    function viewOutro(ctx, D, it, s, j, P, lt, dur, t, talk) {
        burst(ctx, D, W / 2, 520, t, .12); const id = poseOf(D, 'outro'); pandit(ctx, D, id, 420, 900, POSES[id]?.post === 'seated' ? 640 : 740, t, lt, talk, { side: -1 }); mascot(ctx, D, it, W - 400, 895, 560, t, lt - .3, 0, { mood: 5, wave: true, star: true }); emblem(ctx, D, it.rashi, W / 2, 230, 120 * back(seg(lt, .2, .6)), t);
        kinetic(ctx, D, b(s, j), W / 2, 460, { maxW: 700, maxH: 200, size: 78, align: 'center', color: D.fg, lt: lt - .4 });
        const q = seg(lt, 3.5, 4); if (q > 0) { const k = 1 + .04 * Math.sin(t * 6); ctx.save(); ctx.translate(W / 2, 680); ctx.scale(k, k); pill(ctx, D, `▶  ${T(it).sub}`, 0, 0, 58, { align: 'center', bg: '#dc2626', fg: '#fff', p: q }); ctx.restore(); }
        pill(ctx, D, `${T(it).comment}: ${nameOf(it)}`, W / 2, 810, 38, { align: 'center', bg: rgba(D.card, .95), fg: D.cardFg, p: seg(lt, 1.8, 2.2) });
    }
    const VIEW = { card: viewCard, full: viewFull, pandit: viewPandit, mascot: viewMascot, day: viewDay, hook: viewHook, outro: viewOutro };

    // ---------------- UPAR KI PATTI + SUBTITLE ----------------
    function hud(ctx, D, it, tl, t, over) {
        const c = over ? '#ffffff' : D.fg, bg = over ? 'rgba(0,0,0,.45)' : rgba(D.card, .82), name = `${nameOf(it)} ${T(it).rashi}`, d = dateLabel(it);
        ctx.save();
        const fg = over ? '#fff' : D.cardFg, f = fit(ctx, name, 420, 60, 40), wn = f.w, fd = fit(ctx, d, 520, 50, 32), wd = fd.w;
        if (D.hud === 2) { const w = wn + wd + 190; rr(ctx, W / 2 - w / 2, 26, w, 74, 37, bg); emblem(ctx, D, it.rashi, W / 2 - w / 2 + 40, 63, 29, t); one(ctx, name, W / 2 - w / 2 + 88, 64, 40, over ? "#ffd873" : D.ac, { align: 'left' }); one(ctx, d, W / 2 + w / 2 - 36, 64, 32, fg, { align: 'right' }); }
        else { const L1 = D.hud === 0; rr(ctx, L1 ? 60 : W - 60 - wn - 130, 26, wn + 130, 74, 37, bg); const x = L1 ? 60 : W - 60 - wn - 130; emblem(ctx, D, it.rashi, x + 42, 63, 29, t); one(ctx, name, x + 90, 64, 40, over ? "#ffd873" : D.ac, { align: 'left' }); rr(ctx, L1 ? W - 60 - wd - 60 : 60, 32, wd + 60, 62, 31, bg); one(ctx, d, L1 ? W - 90 : 90, 64, 32, fg, { align: L1 ? 'right' : 'left' }); }
        // neeche chapter wali progress
        let x = 0; tl.secs.forEach(s => { const w = s.dur / tl.total * W; ctx.fillStyle = 'rgba(0,0,0,.35)'; ctx.fillRect(x + 2, H - 12, w - 4, 12); ctx.fillStyle = D.ac; ctx.fillRect(x + 2, H - 12, Math.max(0, (w - 4) * seg(t, s.start, s.start + s.dur)), 12); x += w; });
        ctx.restore();
    }
    const CHUNK = new Map();
    function chunks(say) {
        let r = CHUNK.get(say); if (r) return r;
        const ws = String(say).trim().split(/\s+/); r = []; let cur = [], n = 0;
        ws.forEach((w, i) => { cur.push(w); n += w.length + 1; if (n > 44 || (/[,.।!?]$/.test(w) && n > 20) || i === ws.length - 1) { r.push(cur); cur = []; n = 0; } });
        if (r.length > 1 && r[r.length - 1].length === 1) { const l = r.pop(); r[r.length - 1].push(...l); }
        const wt = w => w.length + (/[,.।!?]$/.test(w) ? 5 : 1.6), sum = ws.reduce((s, w) => s + wt(w), 0); let a = 0; r = r.map(c => c.map(w => { const s0 = a / sum; a += wt(w); return { w, s: s0, e: a / sum }; })); CHUNK.set(say, r); return r;
    }
    function subtitles(ctx, D, say, lt, dur) {
        const p = clamp((lt - .1) / Math.max(1, dur - .35)), cs = chunks(say), c = cs.find(x => p < x[x.length - 1].e) || cs[cs.length - 1], text = c.map(x => x.w).join(' '), st = D.subs;
        const f = fit(ctx, text, 1560, 70, 50, 30), y = 984; let x = W / 2 - f.w / 2;
        const bg = ['rgba(0,0,0,.72)', D.ac, 'rgba(255,255,255,.94)', rgba(D.ac2, .95), 'rgba(0,0,0,.72)'][st], lum = h => { const n = parseInt(h.slice(1), 16); return (n >> 16) * .3 + ((n >> 8) & 255) * .59 + (n & 255) * .11; }, dark = st === 2 || (st === 1 && lum(D.ac) > 140) || (st === 3 && lum(D.ac2) > 140), fg = dark ? '#1c0f08' : '#ffffff';
        if (st === 4) { ctx.fillStyle = bg; ctx.fillRect(0, y - 46, W, 92); } else rr(ctx, x - 44, y - 46, f.w + 88, 92, st === 2 ? 14 : 46, bg);
        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.font = K.font(f.size);
        f.rows[0].ws.forEach((q, i) => { const on = c[i] && p >= c[i].s, now = on && p < c[i].e; ctx.globalAlpha = on ? 1 : .5; if (now) rr(ctx, x - 9, y - 36, q.wd + 18, 72, 12, dark ? 'rgba(0,0,0,.16)' : 'rgba(255,255,255,.2)'); ctx.fillStyle = now && !dark && st !== 1 && st !== 3 && lum(D.ac) > 120 ? D.ac : fg; ctx.fillText(q.w, x, y + 2); x += q.wd + f.sp; }); ctx.restore();
    }

    // ---------------- SAMAY ----------------
    function timeline(it, voices = null) {
        let at = 0;
        const secs = it.script.sections.map((s, i) => {
            const v = voices?.[i], est = s.beats.map(q => Math.max(3, q.say.split(/\s+/).length / 2.35 + .35)); let beats = [0], dur;
            if (v) { beats = v.beats; dur = v.duration; } else { est.forEach((e, k) => { if (k < est.length - 1) beats.push(beats[k] + e); }); dur = est.reduce((a, c) => a + c, 0) + 1; }
            const r = { key: s.key, start: at, dur, beats, env: v?.env || null, path: v?.path || null, url: v?.url || null }; at += dur; return r;
        });
        return { total: at, secs };
    }
    /** WAV ki aawaz kitni tez — 20 baar har second; munh isi se khulta hai. */
    async function envelope(url) {
        try {
            const AC = window.OfflineAudioContext || window.webkitOfflineAudioContext, buf = await new AC(1, 44100, 44100).decodeAudioData(await (await fetch(url)).arrayBuffer()), d = buf.getChannelData(0), w = Math.floor(buf.sampleRate / 20), o = [];
            for (let i = 0; i < d.length; i += w) { let s = 0, c = 0; for (let k = i; k < Math.min(d.length, i + w); k += 4) { s += d[k] * d[k]; c++; } o.push(Math.sqrt(s / Math.max(1, c))); }
            const m = [...o].sort((a, c) => a - c)[Math.floor(o.length * .95)] || 1; return o.map(v => clamp(v / m));
        } catch (e) { return null; }
    }
    function talkAt(sec, lt, dur) { if (lt < .1 || lt > dur - .7) return 0; if (!sec.env) return Math.max(0, Math.sin(lt * 17) * .5 + Math.sin(lt * 11.3) * .4) * .8; const q = (lt - .25) * 20, i = Math.floor(q); if (i < 0 || i >= sec.env.length) return 0; return clamp(lerp(sec.env[i], sec.env[i + 1] ?? 0, q - i) * 1.05 - .1); }

    function frame(ctx, it, tl, t) {
        const D = design(it.n), P = plan(it); let i = tl.secs.findIndex(s => t < s.start + s.dur); if (i < 0) i = tl.secs.length - 1;
        const sec = tl.secs[i], s = it.script.sections[i], st = t - sec.start; let j = 0; while (j < s.beats.length - 1 && st >= (sec.beats[j + 1] ?? 1e9)) j++;
        const b0 = sec.beats[j] || 0, b1 = j < s.beats.length - 1 ? sec.beats[j + 1] : sec.dur, lt = st - b0, dur = b1 - b0, half = P[i][j].art2 && dur > 8 && lt > dur * .55, q = half ? { ...P[i][j], art: P[i][j].art2, al: lt - dur * .55 } : P[i][j], talk = talkAt(sec, st, sec.dur);
        background(ctx, it, D, t);
        ctx.save(); if (j < s.beats.length - 1 && q.view !== 'day') ctx.globalAlpha = 1 - seg(lt, dur - .18, dur); VIEW[q.view](ctx, D, it, s, j, q, lt, dur, t, talk); ctx.restore();
        ctx.globalAlpha = 1;
        if (!(s.key === 'hook' && j === 0)) hud(ctx, D, it, tl, t, q.view === 'day' || q.view === 'full');
        subtitles(ctx, D, s.beats[j].say, lt, j === s.beats.length - 1 ? dur - .8 : dur);
        for (let k = 1; k < tl.secs.length; k++) { const p = (t - tl.secs[k].start + .4) / .8; if (p > 0 && p < 1) { WK().transition(ctx, TRANS[(D.trans + k) % 5], p, D); break; } }
    }

    // ---------------- THUMBNAIL ----------------
    function thumb(canvas, it) {
        canvas.width = 1280; canvas.height = 720; const ctx = canvas.getContext('2d'), D = design(it.n), t = 3.2, k = D.art % 3; window.ReelEncoder.prep(ctx, canvas, W);
        background(ctx, it, D, t); burst(ctx, D, k === 1 ? 500 : 1420, 560, t, .26); const right = k !== 1, px = right ? 1430 : 430, tx = right ? 90 : 1020, id = poseOf(D, 'hook');
        if (k === 2) { zodiac(ctx, D, it, px, 520, 470, -it.rashi * TAU / 12, it.rashi); window.RashiMascots.draw(ctx, it.rashi, px, 900, 720, { t, mood: 5, star: true, style: D.mascot }); }
        else { pandit(ctx, D, id, px, 1560, 1500, t, 9, 0); window.RashiMascots.draw(ctx, it.rashi, right ? px - 420 : px + 370, 1040, 400, { t, mood: 5, star: true, style: D.mascot }); }
        emblem(ctx, D, it.rashi, tx + 95, 150, 88, 0); one(ctx, `${nameOf(it)} ${T(it).rashi}`, tx + 220, 150, 108, D.light ? D.ac : '#ffffff', { align: 'left', maxW: 640, stroke: D.light ? '#fff' : 'rgba(0,0,0,.7)' });
        kinetic(ctx, D, it.script.hook || b(it.script.sections[0], 0), tx, 540, { maxW: 820, maxH: 600, size: 215, color: D.light ? D.fg : '#ffffff', lt: 9, mode: 0, box: true, stroke: D.light ? '#ffffff' : 'rgba(0,0,0,.8)' });
        pill(ctx, D, dateLabel(it, false), tx, 960, 66, { bg: '#dc2626', fg: '#fff', p: 1 });
    }

    let loaded = null;
    /** Pandit ke sab pose + saare kirdaar (video shuru hone se pehle zaroor). */
    async function load() {
        loaded = loaded || Promise.all([K.ensureFonts(), DEI().load(undefined, true), ...[...new Set(Object.values(GEST).flat())].filter(p => POSES[p]).map(p => new Promise(r => { const im = new Image(); im.onload = () => { IMG[p] = im; r(); }; im.onerror = () => r(); im.src = POSE_BASE + p + '.png'; }))]);
        await loaded;
    }

    // kit: naap se azaad hisse — roz ka Hindi rashi video (9:16, rashifal/_hindi_engine) inhi se banta hai
    const kit = { T, fit, one, kinetic, pill, glow, emblem, zodiac, pandit, mascot, drawArt, plate, tone, bigText, shock, burst, poseOf, rr, POSES, ART, WORDS, TRANS };
    return { W, H, L, design, hookIndex, load, plan, timeline, envelope, frame, thumb, dateLabel, nameOf, clock12, kit };
})();
</script>
