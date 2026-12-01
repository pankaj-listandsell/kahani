{{--
    🔮 Varshphal Kundli Video engine — har frame canvas par (1080×1920 design coords), phir
    WebCodecs (H.264) + mp4-muxer se MP4. WebCodecs na ho to MediaRecorder (webm, real-time).
    Timing: { seconds, starts[] } — starts = har segment (intro, scenes…, outro) ka shuru (sec).
--}}
<script>
window.KundliEngine = (function () {
    const K = window.CanvasKit;
    const W = 1080, H = 1920, FPS = 30;
    const api = { YEAR: new Date().getFullYear() + 1 };

    // ---------- Rang / naam ----------
    const C = {
        bg: '#f4ecdd', bgHi: '#fbf6ec', bgLo: '#e8dbc3', ink: '#3d2a1c', brown: '#5b3a1e', orange: '#c2410c',
        muted: '#c4b59e', line: '#9a8263', frame: '#c8b28c', chart: '#fcf8f0', num: '#a8967d', gold: '#d4a017',
    };
    const TONE = {
        good:  { fill: 'rgba(47,133,90,0.30)',  stroke: '#2f855a', pill: '#2f7d4f', icon: '+' },
        mixed: { fill: 'rgba(214,158,46,0.32)', stroke: '#b7791f', pill: '#b7791f', icon: '✦' },
        hard:  { fill: 'rgba(180,73,60,0.26)',  stroke: '#b4493c', pill: '#a8432f', icon: '!' },
    };
    // Bhasha key: hindi | english | gujarati (koi aur aaye to hindi)
    const LK = lang => ['english', 'gujarati'].includes(lang) ? lang : 'hindi';
    const PLANET = {
        shani:   { c: '#25356b', t: '#fff',    hindi: 'श', english: 'Sa', gujarati: 'શ', name: { hindi: 'शनि', english: 'Shani (Saturn)', gujarati: 'શનિ' }, emoji: '🪐' },
        guru:    { c: '#d49b1c', t: '#fff',    hindi: 'गु', english: 'Ju', gujarati: 'ગુ', name: { hindi: 'गुरु', english: 'Guru (Jupiter)', gujarati: 'ગુરુ' }, emoji: '🟡' },
        rahu:    { c: '#4a4a5a', t: '#fff',    hindi: 'रा', english: 'Ra', gujarati: 'રા', name: { hindi: 'राहु', english: 'Rahu', gujarati: 'રાહુ' }, emoji: '🐍' },
        ketu:    { c: '#7a4b2a', t: '#fff',    hindi: 'के', english: 'Ke', gujarati: 'કે', name: { hindi: 'केतु', english: 'Ketu', gujarati: 'કેતુ' }, emoji: '☄️' },
        shukra:  { c: '#d2467e', t: '#fff',    hindi: 'शु', english: 'Ve', gujarati: 'શુ', name: { hindi: 'शुक्र', english: 'Shukra (Venus)', gujarati: 'શુક્ર' }, emoji: '💖' },
        mangal:  { c: '#c0392b', t: '#fff',    hindi: 'मं', english: 'Ma', gujarati: 'મં', name: { hindi: 'मंगल', english: 'Mangal (Mars)', gujarati: 'મંગળ' }, emoji: '🔴' },
        surya:   { c: '#e0791d', t: '#fff',    hindi: 'सू', english: 'Su', gujarati: 'સૂ', name: { hindi: 'सूर्य', english: 'Surya (Sun)', gujarati: 'સૂર્ય' }, emoji: '☀️' },
        chandra: { c: '#e3e9f7', t: '#2d3a5a', hindi: 'चं', english: 'Mo', gujarati: 'ચં', name: { hindi: 'चंद्र', english: 'Chandra (Moon)', gujarati: 'ચંદ્ર' }, emoji: '🌙' },
    };
    const BADGE = {
        neech:    { hindi: '↓ नीच',      english: '↓ Debilitated', gujarati: '↓ નીચ',      c: '#b4493c' },
        uchcha:   { hindi: '↑ उच्च',      english: '↑ Exalted',     gujarati: '↑ ઉચ્ચ',      c: '#2f7d4f' },
        swarashi: { hindi: '↑ स्वराशि',   english: '↑ Own sign',    gujarati: '↑ સ્વરાશિ',   c: '#2f7d4f' },
        asta:     { hindi: 'अस्त',        english: 'Combust',       gujarati: 'અસ્ત',        c: '#7c6f64' },
        lord:     { hindi: 'राशि स्वामी', english: 'Rashi lord',    gujarati: 'રાશિ સ્વામી', c: '#c2417a' },
    };
    const TEXT = {
        english: {
            title: it => it.name_en,
            sub: it => `${it.rashi_key} Rashi · Horoscope ${api.YEAR}`,
            rank: n => `🏆 #${n} among the luckiest signs`,
            moon: 'Moon sign', bestMonths: 'Best months', upay: 'Remedy',
            ask: 'Which rashi are you? Comment 👇',
            note: '* Transits per Lahiri (Vedic) calculation · for information only',
            rahuKetu: 'Rahu-Ketu',
            coverYear: `Horoscope ${api.YEAR}`, coverHook: 'How will your whole year go? 👇',
        },
        hindi: {
            title: it => `${it.name_hi} राशि`,
            sub: () => `वार्षिक राशिफल ${api.YEAR}`,
            rank: n => `🏆 भाग्यशाली राशियों में नंबर ${n}`,
            moon: 'चंद्र राशि', bestMonths: 'शुभ महीने', upay: 'उपाय',
            ask: 'आपकी राशि कौन सी है? कमेंट करें 👇',
            note: '* लाहिरी गणना पर आधारित गोचर · केवल जानकारी हेतु',
            rahuKetu: 'राहु-केतु',
            coverYear: `वर्षफल ${api.YEAR}`, coverHook: 'पूरा साल कैसा रहेगा? 👇',
        },
        gujarati: {
            title: it => `${it.name} રાશિ`,
            sub: () => `વાર્ષિક રાશિફળ ${api.YEAR}`,
            rank: n => `🏆 ભાગ્યશાળી રાશિઓમાં નંબર ${n}`,
            moon: 'ચંદ્ર રાશિ', bestMonths: 'શુભ મહિના', upay: 'ઉપાય',
            ask: 'તમારી રાશિ કઈ છે? કમેન્ટ કરો 👇',
            note: '* લાહિરી ગણતરી આધારિત ગોચર · ફક્ત માહિતી માટે',
            rahuKetu: 'રાહુ-કેતુ',
            coverYear: `વર્ષફળ ${api.YEAR}`, coverHook: 'આખું વર્ષ કેવું જશે? 👇',
        },
    };
    const L = lang => TEXT[LK(lang)];
    const sceneTitle = (s, lang) => s.id === 'rahu_ketu' ? L(lang).rahuKetu : PLANET[s.planets[0].planet].name[LK(lang)];
    const sceneEmoji = s => PLANET[s.planets[0].planet].emoji;
    const segments = it => [it.intro, ...it.scenes.map(s => s.line), it.outro].map(s => K.str(s).trim() || '…');

    // ---------- Easing ----------
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeInOut = t => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const easeBack = t => { t = clamp(t); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(t - 1, 3) + c1 * Math.pow(t - 1, 2); };

    // ---------- Kundli geometry (North Indian) ----------
    // Layout (1920 height): rashi tag 150 · title 250 · date 340 · pill 420 · kundli 500–1380 · result 1475 · subtitle 1600–1700 · note 1800
    const S = 880, X0 = (W - S) / 2, Y0 = 500;
    const Y = { tag: 150, title: 255, date: 342, pill: 420, result: 1475, sub: 1610, note: 1800 };

    // Upar ke chips — scene ka kshetra bhar jaata hai (reference reel jaisa)
    const AREAS = [
        ['career',    '#b06a1c', { hindi: 'करियर', english: 'Career', gujarati: 'કારકિર્દી' },    'bag'],
        ['money',     '#a17a12', { hindi: 'पैसा', english: 'Money', gujarati: 'પૈસા' },      'rupee'],
        ['health',    '#2f7d4f', { hindi: 'सेहत', english: 'Health', gujarati: 'સ્વાસ્થ્ય' },     'plus'],
        ['love',      '#c2417a', { hindi: 'प्यार', english: 'Love', gujarati: 'પ્રેમ' },      'heart'],
        ['relations', '#3b4a8c', { hindi: 'रिश्ते', english: 'Relations', gujarati: 'સંબંધો' }, 'rings'],
    ];
    const HOUSES = {
        1: [[.5, 0], [.75, .25], [.5, .5], [.25, .25]], 2: [[0, 0], [.5, 0], [.25, .25]], 3: [[0, 0], [.25, .25], [0, .5]],
        4: [[0, .5], [.25, .25], [.5, .5], [.25, .75]], 5: [[0, .5], [.25, .75], [0, 1]], 6: [[0, 1], [.25, .75], [.5, 1]],
        7: [[.5, 1], [.25, .75], [.5, .5], [.75, .75]], 8: [[.5, 1], [.75, .75], [1, 1]], 9: [[1, 1], [.75, .75], [1, .5]],
        10: [[1, .5], [.75, .75], [.5, .5], [.75, .25]], 11: [[1, .5], [.75, .25], [1, 0]], 12: [[1, 0], [.75, .25], [.5, 0]],
    };
    const INNER = { 1: [.5, .5], 4: [.5, .5], 7: [.5, .5], 10: [.5, .5], 2: [.25, .25], 3: [.25, .25], 5: [.25, .75], 6: [.25, .75], 8: [.75, .75], 9: [.75, .75], 11: [.75, .25], 12: [.75, .25] };
    const P = ([x, y]) => [X0 + x * S, Y0 + y * S];
    const centroid = h => { const v = HOUSES[h]; return [v.reduce((a, p) => a + p[0], 0) / v.length, v.reduce((a, p) => a + p[1], 0) / v.length]; };
    // Number andar wale kone ke paas (reference jaisa), grah ghar ke beech — dono takrate nahi
    const numPos = h => { const c = centroid(h), i = INNER[h], k = h % 3 === 1 ? 0.3 : 0.38; return P([lerp(i[0], c[0], k), lerp(i[1], c[1], k)]); };
    const LINES = [[[0, 0], [1, 1]], [[1, 0], [0, 1]], [[.5, 0], [1, .5]], [[1, .5], [.5, 1]], [[.5, 1], [0, .5]], [[0, .5], [.5, 0]]];

    /** Scene ke grah + Chandra (ghar 1) — ek ghar me kai hon to agal-bagal. key → [x, y] */
    function layout(scene) {
        const list = [{ planet: 'chandra', house: 1 }, ...(scene ? scene.planets : [])];
        const byHouse = {};
        list.forEach(p => (byHouse[p.house] = byHouse[p.house] || []).push(p.planet));
        const pos = {};
        // Gola ~0.1 S chauda — gap 0.11 taaki na takraayein. Baaju ke patle triangle (3,5,9,11) me upar-neeche.
        Object.entries(byHouse).forEach(([h, ps]) => {
            const [cx, cy] = centroid(+h);
            const vertical = [3, 5, 9, 11].includes(+h);
            ps.forEach((p, i) => {
                const off = (i - (ps.length - 1) / 2) * 0.11;
                pos[p] = P(vertical ? [cx, cy + off] : [cx + off, cy]);
            });
        });
        return pos;
    }

    // ---------- Drawing primitives ----------
    const noiseCache = new WeakMap();
    function background(ctx) {
        const g = ctx.createRadialGradient(W / 2, H * 0.42, 120, W / 2, H * 0.45, H * 0.75);
        g.addColorStop(0, C.bgHi); g.addColorStop(0.6, C.bg); g.addColorStop(1, C.bgLo);
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);
        // Kagaz jaisa halka daana (har canvas ke liye ek baar banta hai)
        let pat = noiseCache.get(ctx);
        if (!pat) {
            const n = document.createElement('canvas'); n.width = n.height = 220;
            const nc = n.getContext('2d');
            let seed = 7;
            const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
            for (let i = 0; i < 1400; i++) {
                nc.fillStyle = rnd() > 0.5 ? 'rgba(120,90,50,0.05)' : 'rgba(255,255,255,0.10)';
                nc.fillRect(rnd() * 220, rnd() * 220, 1.6, 1.6);
            }
            pat = ctx.createPattern(n, 'repeat');
            noiseCache.set(ctx, pat);
        }
        ctx.fillStyle = pat;
        ctx.fillRect(0, 0, W, H);
    }

    function chart(ctx, it, prog = 1, numAlpha = 1) {
        const pr = easeInOut(prog);
        ctx.save();
        ctx.globalAlpha *= clamp(prog * 3);
        // Bahar ka double frame + kone ke chhote heere
        ctx.fillStyle = C.chart;
        ctx.shadowColor = 'rgba(90,60,20,0.18)'; ctx.shadowBlur = 30; ctx.shadowOffsetY = 8;
        ctx.fillRect(X0 - 16, Y0 - 16, S + 32, S + 32);
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = C.frame; ctx.lineWidth = 3;
        ctx.strokeRect(X0 - 16, Y0 - 16, S + 32, S + 32);
        ctx.strokeStyle = C.line; ctx.lineWidth = 2.5;
        ctx.strokeRect(X0, Y0, S, S);
        ctx.fillStyle = C.frame;
        [[X0 - 16, Y0 - 16], [X0 + S + 16, Y0 - 16], [X0 - 16, Y0 + S + 16], [X0 + S + 16, Y0 + S + 16]].forEach(([x, y]) => {
            ctx.beginPath(); ctx.moveTo(x, y - 9); ctx.lineTo(x + 9, y); ctx.lineTo(x, y + 9); ctx.lineTo(x - 9, y); ctx.closePath(); ctx.fill();
        });
        ctx.restore();

        ctx.save();
        ctx.strokeStyle = C.line; ctx.lineWidth = 2.5; ctx.lineCap = 'round';
        LINES.forEach(([a, b]) => {
            const [x1, y1] = P(a), [x2, y2] = P(b);
            ctx.beginPath(); ctx.moveTo(x1, y1); ctx.lineTo(lerp(x1, x2, pr), lerp(y1, y2, pr)); ctx.stroke();
        });
        if (numAlpha > 0) {
            ctx.globalAlpha *= numAlpha;
            ctx.fillStyle = C.num; ctx.font = K.font(32, '400'); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            for (let h = 1; h <= 12; h++) {
                const [x, y] = numPos(h);
                ctx.fillText(String(((it.rashi_idx + h - 1) % 12) + 1), x, y);
            }
        }
        ctx.restore();
    }

    function highlight(ctx, h, tone, a) {
        if (a <= 0) return;
        const T = TONE[tone] || TONE.mixed;
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.beginPath();
        HOUSES[h].forEach((p, i) => { const [x, y] = P(p); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); });
        ctx.closePath();
        ctx.fillStyle = T.fill; ctx.fill();
        ctx.strokeStyle = T.stroke; ctx.lineWidth = 4; ctx.lineJoin = 'round'; ctx.stroke();
        ctx.restore();
    }

    function token(ctx, planet, x, y, scale, lang, glow = 0) {
        if (scale <= 0.01) return;
        const p = PLANET[planet];
        const r = 44 * scale;
        ctx.save();
        if (glow > 0) {
            const g = ctx.createRadialGradient(x, y, r * 0.6, x, y, r * 2.4);
            g.addColorStop(0, p.c + '66'); g.addColorStop(1, p.c + '00');
            ctx.globalAlpha *= glow;
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r * 2.4, 0, Math.PI * 2); ctx.fill();
            ctx.globalAlpha /= glow;
        }
        ctx.shadowColor = 'rgba(40,30,20,0.35)'; ctx.shadowBlur = 14 * scale; ctx.shadowOffsetY = 4 * scale;
        // Halki chamak sirf kinare ki taraf — akshar ke upar safed dhabba nahi
        const g2 = ctx.createRadialGradient(x - r * 0.45, y - r * 0.55, 0, x, y, r * 1.05);
        g2.addColorStop(0, 'rgba(255,255,255,0.55)'); g2.addColorStop(0.12, p.c); g2.addColorStop(1, p.c);
        ctx.fillStyle = g2;
        ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = 'rgba(255,255,255,0.85)'; ctx.lineWidth = 3 * scale; ctx.stroke();
        ctx.fillStyle = p.t; ctx.font = K.font(Math.round(36 * scale)); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(p[LK(lang)], x, y + 2 * scale);
        ctx.restore();
    }

    function pill(ctx, text, x, y, { bg, fg = '#fff', size = 30, border = null, scale = 1, alpha = 1, padX = 22, h = null } = {}) {
        if (scale <= 0.01 || alpha <= 0 || !text) return;
        ctx.save();
        ctx.globalAlpha *= alpha;
        ctx.translate(x, y); ctx.scale(scale, scale);
        ctx.font = K.font(size);
        const w = Math.min(W - 80, ctx.measureText(text).width + padX * 2), hh = h || size * 1.75;
        ctx.beginPath(); ctx.roundRect(-w / 2, -hh / 2, w, hh, hh / 2);
        if (bg) { ctx.fillStyle = bg; ctx.shadowColor = 'rgba(60,40,20,0.22)'; ctx.shadowBlur = 10; ctx.shadowOffsetY = 3; ctx.fill(); ctx.shadowColor = 'transparent'; }
        if (border) { ctx.strokeStyle = border; ctx.lineWidth = 3; ctx.stroke(); }
        ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, text, w - padX * 1.6, size, 18);
        ctx.fillText(text, 0, 2);
        ctx.restore();
    }

    function tick(ctx, x, y, scale) {
        if (scale <= 0.01) return;
        ctx.save();
        ctx.translate(x, y); ctx.scale(scale, scale);
        ctx.fillStyle = '#e07b24'; ctx.strokeStyle = '#fff'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(0, 0, 19, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
        ctx.strokeStyle = '#fff'; ctx.lineWidth = 4.5; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); ctx.moveTo(-8, 0); ctx.lineTo(-2, 7); ctx.lineTo(9, -7); ctx.stroke();
        ctx.restore();
    }

    /** Chhote vector icon (emoji font par nirbhar nahi) — chip ke andar. */
    function chipIcon(ctx, kind, x, y, s, color) {
        ctx.save();
        ctx.translate(x, y);
        ctx.strokeStyle = color; ctx.fillStyle = color; ctx.lineWidth = 2.6; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        if (kind === 'bag') {
            ctx.beginPath(); ctx.roundRect(-s, -s * 0.45, s * 2, s * 1.35, 3); ctx.stroke();
            ctx.beginPath(); ctx.roundRect(-s * 0.45, -s * 0.85, s * 0.9, s * 0.45, 2); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(-s, s * 0.15); ctx.lineTo(s, s * 0.15); ctx.stroke();
        } else if (kind === 'rupee') {
            ctx.font = K.font(Math.round(s * 2.1)); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('₹', 0, 1);
        } else if (kind === 'plus') {
            ctx.lineWidth = s * 0.55;
            ctx.beginPath(); ctx.moveTo(-s, 0); ctx.lineTo(s, 0); ctx.moveTo(0, -s); ctx.lineTo(0, s); ctx.stroke();
        } else if (kind === 'heart') {
            ctx.beginPath();
            ctx.moveTo(0, s * 0.9);
            ctx.bezierCurveTo(-s * 1.3, -s * 0.1, -s * 0.6, -s * 1.1, 0, -s * 0.4);
            ctx.bezierCurveTo(s * 0.6, -s * 1.1, s * 1.3, -s * 0.1, 0, s * 0.9);
            ctx.fill();
        } else if (kind === 'rings') {
            ctx.beginPath(); ctx.arc(-s * 0.42, 0, s * 0.62, 0, Math.PI * 2); ctx.stroke();
            ctx.beginPath(); ctx.arc(s * 0.42, 0, s * 0.62, 0, Math.PI * 2); ctx.stroke();
        }
        ctx.restore();
    }

    /** Category chips ki line; active = scene ka kshetra (bhara hua), baaki halke. */
    function chips(ctx, lang, active, a = 1) {
        if (a <= 0) return;
        const size = 28, ic = 11, padX = 20, gap = 14, h = 54;
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.font = K.font(size);
        const widths = AREAS.map(([, , lbl]) => ctx.measureText(lbl[LK(lang)]).width + padX * 2 + ic * 2 + 10);
        let total = widths.reduce((s, w) => s + w, 0) + gap * (AREAS.length - 1);
        const scale = Math.min(1, (W - 60) / total);
        ctx.translate(W / 2, Y.tag); ctx.scale(scale, scale);
        let x = -total / 2;
        AREAS.forEach(([key, color, lbl, icon], i) => {
            const w = widths[i], on = key === active;
            ctx.beginPath(); ctx.roundRect(x, -h / 2, w, h, h / 2);
            if (on) {
                ctx.fillStyle = color; ctx.shadowColor = color + '66'; ctx.shadowBlur = 14; ctx.fill(); ctx.shadowColor = 'transparent';
            } else {
                ctx.fillStyle = 'rgba(255,253,248,0.85)'; ctx.fill();
                ctx.strokeStyle = color + 'aa'; ctx.lineWidth = 2.5; ctx.stroke();
            }
            const fg = on ? '#ffffff' : color;
            chipIcon(ctx, icon, x + padX + ic, 0, ic, fg);
            ctx.fillStyle = fg; ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.font = K.font(size);
            ctx.fillText(lbl[LK(lang)], x + padX + ic * 2 + 10, 2);
            x += w + gap;
        });
        ctx.restore();
    }

    /** Naam ke bagal me grah ka chamakta gola + chhota sitara. */
    function orb(ctx, planet, x, y, r) {
        const p = PLANET[planet];
        ctx.save();
        const halo = ctx.createRadialGradient(x, y, r * 0.5, x, y, r * 2.2);
        halo.addColorStop(0, p.c + '55'); halo.addColorStop(1, p.c + '00');
        ctx.fillStyle = halo; ctx.beginPath(); ctx.arc(x, y, r * 2.2, 0, Math.PI * 2); ctx.fill();
        const g = ctx.createRadialGradient(x - r * 0.4, y - r * 0.45, r * 0.05, x, y, r);
        g.addColorStop(0, '#ffffff'); g.addColorStop(0.35, p.c); g.addColorStop(1, shade(p.c, -0.35));
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
        sparkle(ctx, x + r * 0.95, y - r * 0.95, r * 0.55, p.c === '#e3e9f7' ? '#8a9bd0' : p.c);
        ctx.restore();
    }

    function sparkle(ctx, x, y, s, color) {
        ctx.save();
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.moveTo(x, y - s);
        ctx.quadraticCurveTo(x, y, x + s, y); ctx.quadraticCurveTo(x, y, x, y + s);
        ctx.quadraticCurveTo(x, y, x - s, y); ctx.quadraticCurveTo(x, y, x, y - s);
        ctx.fill();
        ctx.restore();
    }

    /** #rrggbb ko gaadha/halka (amt -1…1). */
    function shade(hex, amt) {
        const n = parseInt(hex.slice(1), 16);
        const f = c => Math.round(amt < 0 ? c * (1 + amt) : c + (255 - c) * amt);
        return '#' + [f(n >> 16), f((n >> 8) & 255), f(n & 255)].map(v => v.toString(16).padStart(2, '0')).join('');
    }

    function header(ctx, title, date, pillText, tone, a, planet = null) {
        if (a <= 0) return;
        const dy = (1 - easeOut(a)) * 24;
        ctx.save();
        ctx.globalAlpha *= easeOut(a);
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillStyle = C.brown;
        const ts = K.fitOneLine(ctx, title, W - (planet ? 240 : 120), 92, 50);
        if (planet) {
            // Gola + naam ek saath beech me
            const tw = ctx.measureText(title).width, r = ts * 0.3, space = 26;
            const start = W / 2 - (2 * r + space + tw) / 2;
            orb(ctx, planet, start + r, Y.title + dy - 4, r);
            ctx.fillStyle = C.brown; ctx.font = K.font(ts); ctx.textAlign = 'left';
            ctx.fillText(title, start + 2 * r + space, Y.title + dy);
            ctx.textAlign = 'center';
        } else {
            ctx.fillText(title, W / 2, Y.title + dy);
        }
        if (date) {
            ctx.fillStyle = C.orange;
            K.fitOneLine(ctx, date, W - 200, 46, 28);
            ctx.fillText(date, W / 2, Y.date + dy);
            const dw = ctx.measureText(date).width;
            sparkle(ctx, W / 2 - dw / 2 - 30, Y.date + dy, 10, C.orange);
            sparkle(ctx, W / 2 + dw / 2 + 30, Y.date + dy, 10, C.orange);
        }
        ctx.restore();
        if (pillText) {
            const T = TONE[tone] || TONE.mixed;
            pill(ctx, pillText, W / 2, Y.pill + dy, { bg: T.fill.replace(/[\d.]+\)$/, '0.14)'), fg: T.stroke, border: T.stroke, size: 34, padX: 32, alpha: easeOut(a) });
        }
    }

    // ---------- Karaoke subtitle ----------
    /**
     * Awaaz ke saath subtitle: vakya ke poore tukde (2 line tak), bole gaye shabd gaadhe,
     * abhi wala narangi, aage wale halke. Text kabhi kat-ta nahi — jagah kam ho to font chhota.
     */
    const SUB = { maxW: W - 120, maxLines: 2, size: 64, minSize: 40, lh: 1.32 };
    function wrapWords(ctx, words, idxs, maxW) {
        const space = ctx.measureText(' ').width;
        const lines = []; let line = [], w = 0;
        idxs.forEach(i => {
            const ww = ctx.measureText(words[i]).width;
            if (line.length && w + space + ww > maxW) { lines.push(line); line = []; w = 0; }
            w += (line.length ? space : 0) + ww;
            line.push(i);
        });
        if (line.length) lines.push(line);
        return lines;
    }
    function karaoke(ctx, text, local, dur, y = Y.sub) {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        if (!words.length) return;
        const a0 = 0.12, a1 = Math.max(a0 + 0.6, dur - 0.35);
        const wts = words.map(w => w.length + 1), tot = wts.reduce((a, b) => a + b, 0);
        const starts = []; let acc = 0;
        wts.forEach(w => { starts.push(a0 + (a1 - a0) * acc / tot); acc += w; });
        let cur = -1;
        starts.forEach((s, i) => { if (local >= s) cur = i; });

        // Tukde: 2 line me jitna aaye (SUB.size par), viraam-chinh par pehle todo
        ctx.font = K.font(SUB.size);
        const chunks = []; let c = [];
        words.forEach((w, i) => {
            const test = [...c, i];
            if (c.length && wrapWords(ctx, words, test, SUB.maxW).length > SUB.maxLines) { chunks.push(c); c = [i]; }
            else c = test;
            // vakya/comma ke baad, agar tukda aadha bhar chuka ho, wahin todo
            if (/[,।.!?;:]$/.test(w) && c.map(j => words[j]).join(' ').length > 22) { chunks.push(c); c = []; }
        });
        if (c.length) chunks.push(c);
        const ci = Math.max(0, chunks.findIndex(ch => ch.includes(Math.max(0, cur))));
        const chunk = chunks[ci];
        const fade = ci === 0 ? 1 : easeOut((local - starts[chunk[0]] + 0.15) / 0.18);

        // Font: 2 line me poora aaye tab tak chhota (kabhi "…" nahi)
        let size = SUB.size, lines;
        for (;;) {
            ctx.font = K.font(size);
            lines = wrapWords(ctx, words, chunk, SUB.maxW);
            if (lines.length <= SUB.maxLines || size <= SUB.minSize) break;
            size -= 2;
        }
        const lh = size * SUB.lh;
        const top = y - ((lines.length - 1) * lh) / 2;

        ctx.save();
        ctx.globalAlpha *= fade;
        ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        ctx.font = K.font(size);
        const space = ctx.measureText(' ').width;
        lines.forEach((ln, li) => {
            const lw = ln.reduce((a, i, k) => a + ctx.measureText(words[i]).width + (k ? space : 0), 0);
            let x = (W - lw) / 2;
            ln.forEach(i => {
                ctx.fillStyle = i < cur ? C.ink : i === cur ? C.orange : C.muted;
                ctx.fillText(words[i], x, top + li * lh + (1 - fade) * 10);
                x += ctx.measureText(words[i]).width + space;
            });
        });
        ctx.restore();
    }

    /** Neeche ek saaf, padhne layak note-pill (page ka naam nahi — sirf jaankari ka strot). */
    function footer(ctx, it) {
        const note = 'ⓘ  ' + L(it.lang).note.replace(/^\*\s*/, '');
        pill(ctx, note, W / 2, Y.note, { bg: 'rgba(255,250,240,0.9)', fg: '#6b4a2b', border: 'rgba(160,125,80,0.45)', size: 30, padX: 34 });
    }

    // ---------- Scenes ----------
    function drawIntro(ctx, it, local) {
        const Lx = L(it.lang);
        header(ctx, Lx.title(it), Lx.sub(it), null, 'good', local / 0.5);
        const rp = easeBack((local - 0.45) / 0.45);
        if (rp > 0.01) {
            ctx.save();
            ctx.translate(W / 2, Y.pill); ctx.scale(rp, rp);
            const g = ctx.createLinearGradient(-400, 0, 400, 0);
            g.addColorStop(0, '#e9a92a'); g.addColorStop(0.5, '#fde68a'); g.addColorStop(1, '#e9a92a');
            ctx.fillStyle = g; ctx.shadowColor = 'rgba(90,60,20,0.3)'; ctx.shadowBlur = 16;
            ctx.beginPath(); ctx.roundRect(-410, -40, 820, 80, 40); ctx.fill();
            ctx.shadowColor = 'transparent';
            ctx.fillStyle = '#4a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const txt = Lx.rank(it.rank);
            K.fitOneLine(ctx, txt, 760, 42, 26);
            ctx.fillText(txt, 0, 3);
            ctx.restore();
        }
        chart(ctx, it, (local - 0.3) / 1.3, clamp((local - 1.2) / 0.5));
        highlight(ctx, 1, 'good', clamp((local - 1.7) / 0.5) * 0.55);
        const pos = layout(null).chandra;
        token(ctx, 'chandra', pos[0], pos[1], easeBack((local - 1.5) / 0.45), it.lang, clamp((local - 1.6) / 0.6));
        pill(ctx, Lx.moon, pos[0], pos[1] - 78, { bg: '#5b6b9a', size: 26, scale: easeBack((local - 1.9) / 0.4) });
    }

    function drawScene(ctx, it, j, local) {
        const s = it.scenes[j], prev = j > 0 ? it.scenes[j - 1] : null;
        header(ctx, sceneTitle(s, it.lang), s.date, s.pill, s.tone, local / 0.35, s.planets[0].planet);
        chart(ctx, it, 1, 1);

        const pulse = 0.85 + 0.15 * Math.sin(local * 3.2);
        s.houses.forEach(h => highlight(ctx, h, s.tone, clamp((local - 0.45) / 0.5) * pulse));

        const now = layout(s), before = layout(prev);
        // Pichhle scene ke grah jo ab nahi hain — chhote hokar gayab
        (prev ? prev.planets : []).forEach(p => {
            if (!s.planets.some(q => q.planet === p.planet)) {
                const [x, y] = before[p.planet];
                token(ctx, p.planet, x, y, 1 - easeOut(local / 0.3), it.lang);
            }
        });
        // Chandra (ghar 1) — agar kisi grah ke saath baitha ho to khisak kar jagah deta hai
        const m = easeInOut((local - 0.1) / 0.6);
        token(ctx, 'chandra', lerp(before.chandra[0], now.chandra[0], m), lerp(before.chandra[1], now.chandra[1], m), 1, it.lang);

        s.planets.forEach((p, i) => {
            const [tx, ty] = now[p.planet];
            const from = prev && prev.planets.some(q => q.planet === p.planet) ? before[p.planet] : null;
            let x = tx, y = ty, sc = 1;
            if (from) {
                const mv = easeInOut((local - 0.15) / 0.8);
                x = lerp(from[0], tx, mv); y = lerp(from[1], ty, mv) - Math.sin(Math.PI * mv) * 40; // halka arc
            } else {
                sc = easeBack((local - 0.2 - i * 0.15) / 0.45);
            }
            token(ctx, p.planet, x, y, sc, it.lang, clamp((local - 0.6) / 0.5));
        });

        // Badge + tick pehle grah ke upar
        const [bx, by] = now[s.planets[0].planet];
        if (s.tone === 'good') tick(ctx, bx + 38, by - 34, easeBack((local - 0.95) / 0.35));
        s.badges.forEach((b, i) => {
            const B = BADGE[b];
            if (!B) return;
            const yy = by - 82 - i * 56;
            pill(ctx, B[LK(it.lang)], clamp(bx, 170, W - 170), Math.max(Y0 + 20, yy),
                { bg: B.c, size: 26, scale: easeBack((local - 1.0 - i * 0.15) / 0.4) });
        });

        const T = TONE[s.tone] || TONE.mixed;
        const res = K.str(s.result).trim();
        if (res) pill(ctx, `${T.icon}  ${res}`, W / 2, Y.result, { bg: T.pill, size: 40, padX: 34, scale: easeBack((local - 1.2) / 0.4) });
    }

    function drawOutro(ctx, it, local) {
        const Lx = L(it.lang);
        header(ctx, Lx.title(it), Lx.sub(it), null, 'good', 1);
        ctx.save();
        ctx.globalAlpha = 1 - 0.85 * easeOut(local / 0.5);
        chart(ctx, it, 1, 1);
        ctx.restore();

        const a = easeOut((local - 0.15) / 0.5), dy = (1 - a) * 60;
        if (a <= 0) return;
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.translate(0, dy);
        ctx.fillStyle = 'rgba(255,251,243,0.96)'; ctx.strokeStyle = C.frame; ctx.lineWidth = 3;
        ctx.shadowColor = 'rgba(90,60,20,0.18)'; ctx.shadowBlur = 30;
        ctx.beginPath(); ctx.roundRect(X0 - 16, Y0 - 16, S + 32, S + 32, 40); ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.stroke();
        ctx.restore();

        // Panel ke andar: rank · shubh mahine · upay · sawaal (barabar doori par)
        pill(ctx, Lx.rank(it.rank), W / 2, Y0 + 80 + dy, { bg: '#e9a92a', fg: '#4a2a05', size: 38, padX: 34, alpha: a });
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillStyle = C.orange; ctx.font = K.font(42);
        ctx.fillText('📅 ' + Lx.bestMonths, W / 2, Y0 + 220 + dy);
        ctx.fillStyle = C.ink;
        K.fitDraw(ctx, it.best_months, W / 2, Y0 + 305 + dy, { maxW: S - 100, maxH: 150, size: 60, minSize: 30, lineHeight: 1.25 });
        ctx.strokeStyle = 'rgba(160,130,90,0.35)'; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.moveTo(X0 + 120, Y0 + 405 + dy); ctx.lineTo(X0 + S - 120, Y0 + 405 + dy); ctx.stroke();
        ctx.fillStyle = C.orange; ctx.font = K.font(42);
        ctx.fillText('🙏 ' + Lx.upay, W / 2, Y0 + 480 + dy);
        ctx.fillStyle = C.ink;
        K.fitDraw(ctx, K.str(it.upay).trim() || '—', W / 2, Y0 + 610 + dy, { maxW: S - 100, maxH: 220, size: 50, minSize: 26, lineHeight: 1.3 });
        ctx.fillStyle = C.brown;
        K.fitOneLine(ctx, Lx.ask, S - 80, 42, 22);
        ctx.fillText(Lx.ask, W / 2, Y0 + 790 + dy);
        ctx.restore();
    }

    /** Ek frame: t (sec) par poora drawing (ctx pehle se 1080×1920 scale par). */
    function frame(ctx, it, timing, t, { subtitles = true } = {}) {
        background(ctx);
        const segs = segments(it), st = timing.starts;
        let seg = 0;
        for (let i = 0; i < st.length; i++) if (t >= st[i]) seg = i;
        seg = Math.min(seg, segs.length - 1);
        const local = t - st[seg];
        const dur = (st[seg + 1] ?? timing.seconds) - st[seg];

        // Chips: intro me dheere aate hain (koi bhara nahi), scene me us scene ka kshetra bhara
        if (seg === 0) { chips(ctx, it.lang, null, clamp((local - 0.8) / 0.5)); drawIntro(ctx, it, local); }
        else if (seg <= it.scenes.length) { chips(ctx, it.lang, it.scenes[seg - 1].area || null); drawScene(ctx, it, seg - 1, local); }
        else { chips(ctx, it.lang, null); drawOutro(ctx, it, local); }

        if (subtitles) karaoke(ctx, segs[seg], local, dur);
        footer(ctx, it);
    }

    // ---------- 🖼 Cover (thumbnail) ----------
    // Video ki shuruaat me itne sec cover dikhta hai (YouTube/IG pehla frame = cover). Server awaaz utni der se shuru karta hai.
    const COVER_LEAD = 1.0;
    const ZODIAC = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];

    function drawCover(ctx, it) {
        const Lx = L(it.lang);
        background(ctx);
        // Halki sunehri kirnein — thumbnail me nazar khinche
        ctx.save();
        ctx.translate(W / 2, 560);
        for (let k = 0; k < 24; k++) {
            ctx.rotate(Math.PI / 12);
            ctx.fillStyle = k % 2 ? 'rgba(233,169,42,0.10)' : 'rgba(194,65,12,0.05)';
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-90, -1300); ctx.lineTo(90, -1300); ctx.closePath(); ctx.fill();
        }
        ctx.restore();

        // Upar: "Tula Rashi · 2027"
        pill(ctx, `${it.rashi_key} Rashi · ${api.YEAR}`, W / 2, 150, { bg: C.orange, size: 34, padX: 36 });

        // Bada rashi chinh — sunehra gola
        const cy = 440, r = 165;
        ctx.save();
        ctx.shadowColor = 'rgba(194,120,20,0.55)'; ctx.shadowBlur = 60;
        const g = ctx.createRadialGradient(W / 2 - 50, cy - 60, 20, W / 2, cy, r);
        g.addColorStop(0, '#fff3c4'); g.addColorStop(0.55, '#f2b632'); g.addColorStop(1, '#c9831a');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(W / 2, cy, r, 0, Math.PI * 2); ctx.fill();
        ctx.restore();
        ctx.save();
        ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 8; ctx.beginPath(); ctx.arc(W / 2, cy, r, 0, Math.PI * 2); ctx.stroke();
        ctx.fillStyle = '#4a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = '190px "Segoe UI Symbol", "Noto Sans Symbols 2", serif';
        ctx.fillText(ZODIAC[it.rashi_idx] + '\uFE0E', W / 2, cy + 10);
        ctx.restore();

        // Rashi naam (bahut bada, safed outline) + "Varshphal 2027"
        const big = (text, y, size, min, color) => {
            ctx.save();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const sz = K.fitOneLine(ctx, text, W - 100, size, min);
            ctx.lineJoin = 'round'; ctx.strokeStyle = '#fffaf0'; ctx.lineWidth = Math.round(sz / 7);
            ctx.shadowColor = 'rgba(90,60,20,0.25)'; ctx.shadowBlur = 18;
            ctx.strokeText(text, W / 2, y);
            ctx.shadowColor = 'transparent';
            ctx.fillStyle = color; ctx.fillText(text, W / 2, y);
            ctx.restore();
        };
        big(Lx.title(it), 760, 150, 70, C.brown);
        big(Lx.coverYear, 905, 112, 60, C.orange);

        // 🏆 Rank ribbon
        ctx.save();
        ctx.translate(W / 2, 1040);
        const rg = ctx.createLinearGradient(-430, 0, 430, 0);
        rg.addColorStop(0, '#e9a92a'); rg.addColorStop(0.5, '#fde68a'); rg.addColorStop(1, '#e9a92a');
        ctx.fillStyle = rg; ctx.shadowColor = 'rgba(90,60,20,0.35)'; ctx.shadowBlur = 20;
        ctx.beginPath(); ctx.roundRect(-440, -52, 880, 104, 52); ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.fillStyle = '#4a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        const rt = Lx.rank(it.rank);
        K.fitOneLine(ctx, rt, 820, 50, 28);
        ctx.fillText(rt, 0, 4);
        ctx.restore();

        // Chhoti kundli (poori kundli ko 0.5 scale par) + Chandra
        ctx.save();
        ctx.translate(W / 2, 1410); ctx.scale(0.5, 0.5); ctx.translate(-W / 2, -(Y0 + S / 2));
        chart(ctx, it, 1, 1);
        highlight(ctx, 1, 'good', 0.6);
        const m = layout(null).chandra;
        token(ctx, 'chandra', m[0], m[1], 1.2, it.lang, 1);
        ctx.restore();

        // Neeche sawaal
        pill(ctx, Lx.coverHook, W / 2, 1735, { bg: C.brown, size: 42, padX: 44 });
        footer(ctx, it);
    }

    /** Video ka frame: pehle COVER_LEAD sec cover (aakhri 0.25 sec me intro me ghulta), phir animation. */
    function videoFrame(ctx, it, timing, t) {
        if (t >= COVER_LEAD) { frame(ctx, it, timing, t - COVER_LEAD); return; }
        const fade = clamp((COVER_LEAD - t) / 0.25);
        if (fade < 1) frame(ctx, it, timing, 0);
        ctx.save();
        ctx.globalAlpha = fade;
        drawCover(ctx, it);
        ctx.restore();
    }

    function drawCoverAt(canvas, it) {
        const ctx = canvas.getContext('2d');
        prep(ctx, canvas);
        drawCover(ctx, it);
    }

    function prep(ctx, canvas) {
        const s = canvas.width / W;
        ctx.setTransform(s, 0, 0, s, 0, 0);
        ctx.globalAlpha = 1; ctx.shadowBlur = 0; ctx.shadowColor = 'transparent';
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    }

    /** Awaaz na ho to andaaze ka timing (~13 akshar/sec). */
    function estimateTiming(segs) {
        const starts = []; let t = 0;
        segs.forEach(s => { starts.push(t); t += Math.max(3.5, s.length / 13 + 0.7); });
        return { seconds: t, starts };
    }

    function drawAt(canvas, it, t) {
        const ctx = canvas.getContext('2d');
        prep(ctx, canvas);
        frame(ctx, it, estimateTiming(segments(it)), t, { subtitles: false });
    }

    function coverDataUrl(it) {
        const c = document.createElement('canvas'); c.width = 1080; c.height = 1920;
        drawCoverAt(c, it);
        return c.toDataURL('image/jpeg', 0.9);
    }

    /** Canvas par live preview (awaaz ho to uske saath sync). */
    function play(canvas, it, timing, audioUrl, onEnd) {
        const ctx = canvas.getContext('2d');
        const total = timing.seconds + 0.9;
        const audio = audioUrl ? new Audio(audioUrl) : null;
        let raf = null, t0 = performance.now(), stopped = false;
        if (audio) audio.play().catch(() => {});
        const stop = () => {
            if (stopped) return;
            stopped = true;
            cancelAnimationFrame(raf);
            audio?.pause();
            drawCoverAt(canvas, it);
            onEnd && onEnd();
        };
        const loop = () => {
            const t = audio && !audio.paused ? audio.currentTime : (performance.now() - t0) / 1000;
            if (t >= total || (audio && audio.ended && t >= timing.seconds)) { stop(); return; }
            prep(ctx, canvas);
            frame(ctx, it, timing, t);
            raf = requestAnimationFrame(loop);
        };
        loop();
        return { stop };
    }

    /** Poori video → Blob (MP4 via WebCodecs; warna webm via MediaRecorder). Awaaz server jodta hai. */
    async function encode(it, timing, onProgress) {
        const canvas = document.createElement('canvas');
        canvas.width = 720; canvas.height = 1280;
        const ctx = canvas.getContext('2d', { alpha: false });
        const total = COVER_LEAD + timing.seconds + 0.9;
        const n = Math.ceil(total * FPS);

        if (window.VideoEncoder && window.Mp4Muxer) {
            let cfg = null;
            for (const codec of ['avc1.640028', 'avc1.4d0028', 'avc1.42e028', 'avc1.42001f']) {
                const c = { codec, width: 720, height: 1280, bitrate: 5_000_000, framerate: FPS, avc: { format: 'avc' } };
                try { if ((await VideoEncoder.isConfigSupported(c)).supported) { cfg = c; break; } } catch (e) {}
            }
            if (cfg) {
                const muxer = new Mp4Muxer.Muxer({
                    target: new Mp4Muxer.ArrayBufferTarget(),
                    video: { codec: 'avc', width: 720, height: 1280, frameRate: FPS },
                    fastStart: 'in-memory',
                });
                let err = null;
                const enc = new VideoEncoder({ output: (chunk, meta) => muxer.addVideoChunk(chunk, meta), error: e => { err = e; } });
                enc.configure(cfg);
                for (let i = 0; i < n; i++) {
                    if (err) throw err;
                    prep(ctx, canvas);
                    videoFrame(ctx, it, timing, i / FPS);
                    const vf = new VideoFrame(canvas, { timestamp: Math.round(i * 1e6 / FPS), duration: Math.round(1e6 / FPS) });
                    enc.encode(vf, { keyFrame: i % (FPS * 2) === 0 });
                    vf.close();
                    while (enc.encodeQueueSize > 6) await new Promise(r => setTimeout(r, 0));
                    if (i % 15 === 0) { onProgress && onProgress(Math.round(100 * i / n)); await new Promise(r => setTimeout(r, 0)); }
                }
                await enc.flush();
                enc.close();
                if (err) throw err;
                muxer.finalize();
                onProgress && onProgress(100);
                return new Blob([muxer.target.buffer], { type: 'video/mp4' });
            }
        }

        // Fallback: real-time recording (video jitni lambi utna time lagega)
        if (!canvas.captureStream || !window.MediaRecorder) throw new Error('Is browser me video nahi ban sakti — Chrome ya Edge use karo.');
        const mime = ['video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'].find(m => MediaRecorder.isTypeSupported(m));
        const rec = new MediaRecorder(canvas.captureStream(FPS), { mimeType: mime, videoBitsPerSecond: 5_000_000 });
        const parts = [];
        rec.ondataavailable = e => e.data.size && parts.push(e.data);
        const done = new Promise(r => { rec.onstop = r; });
        rec.start(1000);
        const t0 = performance.now();
        await new Promise(resolve => {
            const loop = () => {
                const t = (performance.now() - t0) / 1000;
                prep(ctx, canvas);
                videoFrame(ctx, it, timing, Math.min(t, total));
                onProgress && onProgress(Math.min(99, Math.round(100 * t / total)));
                if (t >= total) { resolve(); return; }
                requestAnimationFrame(loop);
            };
            loop();
        });
        rec.stop();
        await done;
        return new Blob(parts, { type: 'video/webm' });
    }

    return Object.assign(api, { COVER_LEAD, drawCoverAt, L, segments, sceneTitle, sceneEmoji, estimateTiming, drawAt, coverDataUrl, play, encode, frame, prep });
})();
</script>
