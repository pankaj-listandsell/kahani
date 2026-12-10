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
        muted: '#c4b59e', mutedText: '#8f7d63', line: '#9a8263', frame: '#c8b28c', chart: '#fcf8f0', num: '#a8967d', gold: '#d4a017',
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
        budh:    { c: '#2f8a4f', t: '#fff',    hindi: 'बु', english: 'Me', gujarati: 'બુ', name: { hindi: 'बुध', english: 'Budh (Mercury)', gujarati: 'બુધ' }, emoji: '🟢' },
        surya:   { c: '#e0791d', t: '#fff',    hindi: 'सू', english: 'Su', gujarati: 'સૂ', name: { hindi: 'सूर्य', english: 'Surya (Sun)', gujarati: 'સૂર્ય' }, emoji: '☀️' },
        chandra: { c: '#e3e9f7', t: '#2d3a5a', hindi: 'चं', english: 'Mo', gujarati: 'ચં', name: { hindi: 'चंद्र', english: 'Chandra (Moon)', gujarati: 'ચંદ્ર' }, emoji: '🌙' },
    };
    const BADGE = {
        neech:    { hindi: '↓ नीच',      english: '↓ Debilitated', gujarati: '↓ નીચ',      c: '#b4493c' },
        uchcha:   { hindi: '↑ उच्च',      english: '↑ Exalted',     gujarati: '↑ ઉચ્ચ',      c: '#2f7d4f' },
        swarashi: { hindi: '↑ स्वराशि',   english: '↑ Own sign',    gujarati: '↑ સ્વરાશિ',   c: '#2f7d4f' },
        asta:     { hindi: 'अस्त',        english: 'Combust',       gujarati: 'અસ્ત',        c: '#7c6f64' },
        lord:     { hindi: 'राशि स्वामी', english: 'Rashi lord',    gujarati: 'રાશિ સ્વામી', c: '#c2417a' },
        vakri:    { hindi: '↺ वक्री',     english: '↺ Retrograde',  gujarati: '↺ વક્રી',     c: '#7c3aed' },
    };
    const TEXT = {
        english: {
            title: it => it.name_en,
            sub: it => `${it.rashi_key} Rashi · Horoscope ${api.YEAR}`,
            rank: n => `🏆 #${n} among the luckiest signs`,
            moon: 'Moon sign', bestMonths: 'Best months', upay: 'Remedy',
            ask: 'Which rashi are you? Comment 👇',
            note: '* Based on astrological belief · results are not guaranteed',
            rahuKetu: 'Rahu-Ketu', eclipse: 'Solar Eclipse', twoTasks: 'Two easy steps',
            golden: 'Best window of the year', caution: 'Time to be careful',
            coverYear: `Horoscope ${api.YEAR}`, coverHook: 'How will your whole year go? 👇',
        },
        hindi: {
            title: it => `${it.name_hi} राशि`,
            sub: () => `वार्षिक राशिफल ${api.YEAR}`,
            rank: n => `🏆 भाग्यशाली राशियों में नंबर ${n}`,
            moon: 'चंद्र राशि', bestMonths: 'शुभ महीने', upay: 'उपाय',
            ask: 'आपकी राशि कौन सी है? कमेंट करें 👇',
            note: '* ज्योतिषीय मान्यता पर आधारित · परिणाम की गारंटी नहीं',
            rahuKetu: 'राहु-केतु', eclipse: 'सूर्य ग्रहण', twoTasks: 'दो आसान काम',
            golden: 'सबसे सुनहरी खिड़की', caution: 'सावधानी का समय',
            coverYear: `वर्षफल ${api.YEAR}`, coverHook: 'पूरा साल कैसा रहेगा? 👇',
        },
        gujarati: {
            title: it => `${it.name} રાશિ`,
            sub: () => `વાર્ષિક રાશિફળ ${api.YEAR}`,
            rank: n => `🏆 ભાગ્યશાળી રાશિઓમાં નંબર ${n}`,
            moon: 'ચંદ્ર રાશિ', bestMonths: 'શુભ મહિના', upay: 'ઉપાય',
            ask: 'તમારી રાશિ કઈ છે? કમેન્ટ કરો 👇',
            note: '* જ્યોતિષીય માન્યતા પર આધારિત · પરિણામની ગેરંટી નથી',
            rahuKetu: 'રાહુ-કેતુ', eclipse: 'સૂર્ય ગ્રહણ', twoTasks: 'બે સરળ કામ',
            golden: 'વર્ષનો સૌથી સારો સમય', caution: 'સાવધાનીનો સમય',
            coverYear: `વર્ષફળ ${api.YEAR}`, coverHook: 'આખું વર્ષ કેવું જશે? 👇',
        },
    };
    const L = lang => TEXT[LK(lang)];
    const AREA_EMOJI = { career: '💼', money: '💰', health: '🩺', love: '💕', relations: '💍' };
    // Anjaan grah aaye (naya data, purana engine) to crash nahi — saada gola
    const FALLBACK_PLANET = { c: '#8a7a66', t: '#fff', hindi: '?', english: '?', gujarati: '?', name: { hindi: 'ग्रह', english: 'Planet', gujarati: 'ગ્રહ' }, emoji: '🔮' };
    const planetOf = key => PLANET[key] || FALLBACK_PLANET;
    const sceneTitle = (s, lang) => s.kind === 'timeline' ? ((AREAS.find(a => a[0] === s.area) || [, , {}])[2][LK(lang)] || s.area)
        : s.kind === 'eclipse' ? L(lang).eclipse
        : s.id === 'rahu_ketu' ? L(lang).rahuKetu : planetOf(s.planets?.[0]?.planet).name[LK(lang)];
    const sceneEmoji = s => s.kind === 'timeline' ? (AREA_EMOJI[s.area] || '📅') : s.kind === 'eclipse' ? '🌑' : planetOf(s.planets?.[0]?.planet).emoji;
    const segments = it => [it.intro, ...it.scenes.map(s => s.line), it.outro].map(s => K.str(s).trim() || '…');

    // ---------- Easing ----------
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeInOut = t => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const easeBack = t => { t = clamp(t); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(t - 1, 3) + c1 * Math.pow(t - 1, 2); };

    // ---------- Kundli geometry (North Indian) ----------
    // Layout (1920 height): chips 182 · title 272 · date 352 · pill 426 · kundli 470–1170 · result 1222 · subtitle 1290–1430 · note 1455
    // Sab kuch 160–1480 ke beech: upar Reels ka "Reels"/camera, neeche naam + caption, daayein button (ReelSafe.ZONE)
    const S = 700, X0 = (W - S) / 2, Y0 = 470;
    const Y = { tag: 182, title: 272, date: 352, pill: 426, result: 1222, sub: 1352, note: 1455 };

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
    // 🎨 Har rashi ka apna look — Facebook ko har video alag dikhe (rang, tattva pattern, cover layout).
    //   bg   = video ka halka background (text gehra hi rahe) · cov = cover ka gradient (dark → safed/halka text)
    //   tattva: agni (jwala) · prithvi (patte) · vayu (hawa) · jal (lehrein) · layout = cover ka dhaancha 0-3
    const LOOKS = [
        { bg: ['#fff3ee', '#fbe2d8', '#f0c6b6'], cov: ['#3a0a0a', '#b3261e'], dark: true,  acc: '#ffb703', orb: ['#fff1c4', '#ff7b39', '#b3261e'], ink: '#fff6e6', layout: 0, deep: '#5a1410', hot: '#c2410c' }, // Mesh
        { bg: ['#f3f9ee', '#e3efd6', '#c9dfb5'], cov: ['#f6fcec', '#b9dd9a'], dark: false, acc: '#2f7d4f', orb: ['#ffffff', '#7cc47f', '#2f7d4f'], ink: '#1f4d2e', layout: 1, deep: '#1f4d2e', hot: '#2f7d4f' }, // Vrishabh
        { bg: ['#f2f5ff', '#e0e7fb', '#c6d2f2'], cov: ['#0c1a4a', '#3c64c8'], dark: true,  acc: '#ffd23f', orb: ['#ffffff', '#8fb3ff', '#3c64c8'], ink: '#ffffff', layout: 2, deep: '#13235e', hot: '#3c64c8' }, // Mithun
        { bg: ['#effbfa', '#d8f1ef', '#b4e0dc'], cov: ['#effdfb', '#8fd6cf'], dark: false, acc: '#0f766e', orb: ['#ffffff', '#dfe7f7', '#8ea3cf'], ink: '#0b4f4a', layout: 3, deep: '#0b4f4a', hot: '#0f766e' }, // Kark
        { bg: ['#fff8e8', '#fdebc8', '#f6d79a'], cov: ['#2b1200', '#d97706'], dark: true,  acc: '#fde68a', orb: ['#fff3c4', '#f2b632', '#c9831a'], ink: '#fff4d6', layout: 1, deep: '#5b2c00', hot: '#d97706' }, // Simha
        { bg: ['#fbf6ec', '#f4ecdd', '#e8dbc3'], cov: ['#fbf7ee', '#d9c7a1'], dark: false, acc: '#8a5a14', orb: ['#ffffff', '#a3c97a', '#5a7d2a'], ink: '#5b3a1e', layout: 2, deep: '#5b3a1e', hot: '#c2410c' }, // Kanya
        { bg: ['#fcf2fc', '#f2dff2', '#e2c2e2'], cov: ['#2a0f3a', '#a24ea8'], dark: true,  acc: '#ffd1f0', orb: ['#ffffff', '#f08ccf', '#a24ea8'], ink: '#ffffff', layout: 3, deep: '#4a1656', hot: '#a24ea8' }, // Tula
        { bg: ['#f8eff4', '#ecd9e3', '#d9b9c9'], cov: ['#0a0a1f', '#5b1a3a'], dark: true,  acc: '#ff4d6d', orb: ['#ffd6de', '#e0445e', '#5b1a3a'], ink: '#ffffff', layout: 0, deep: '#4a0f26', hot: '#be123c' }, // Vrishchik
        { bg: ['#fff6ec', '#fde5cc', '#f5c99c'], cov: ['#fff6e8', '#ffc58a'], dark: false, acc: '#c2410c', orb: ['#fff3c4', '#f59e0b', '#b45309'], ink: '#7c2d12', layout: 2, deep: '#7c2d12', hot: '#c2410c' }, // Dhanu
        { bg: ['#f2f5f0', '#e1e7dc', '#c6d1bf'], cov: ['#0f1a14', '#3d5a3a'], dark: true,  acc: '#d4b26a', orb: ['#f5f0dc', '#b6c2a2', '#3d5a3a'], ink: '#f5ecd2', layout: 3, deep: '#1f3320', hot: '#4d7c0f' }, // Makar
        { bg: ['#f0f9ff', '#dcefff', '#bcdcf5'], cov: ['#eef9ff', '#9fd8f5'], dark: false, acc: '#0369a1', orb: ['#ffffff', '#5ec8ff', '#0369a1'], ink: '#0c3a5e', layout: 0, deep: '#0c3a5e', hot: '#0369a1' }, // Kumbh
        { bg: ['#edfbff', '#d3f2fa', '#acdfee'], cov: ['#041a2e', '#0e7490'], dark: true,  acc: '#7dd3fc', orb: ['#e0fbff', '#38bdf8', '#0e7490'], ink: '#ecfeff', layout: 1, deep: '#083344', hot: '#0e7490' }, // Meen
    ];
    const lookOf = it => LOOKS[((+it.rashi_idx || 0) % 12 + 12) % 12];
    // Video ke andar bhi rashi ke rang: C (title, tareekh, kundli) har frame se pehle us rashi ka
    const C0 = Object.assign({}, C);
    const mixHex = (a, b, k) => { const p = h => [1, 3, 5].map(j => parseInt(h.slice(j, j + 2), 16)); const A = p(a), B = p(b); return "#" + A.map((v, j) => Math.round(v + (B[j] - v) * k).toString(16).padStart(2, "0")).join(""); };
    let chartStyle = 0;
    function usePalette(it) {
        if (!it || it.rashi_idx === undefined) { Object.assign(C, C0); chartStyle = 0; return; }
        const lk = lookOf(it);
        Object.assign(C, {
            bg: lk.bg[1], bgHi: lk.bg[0], bgLo: lk.bg[2], ink: lk.deep, brown: lk.deep, orange: lk.hot,
            line: mixHex(lk.deep, "#ffffff", 0.4), frame: mixHex(lk.hot, "#ffffff", 0.45), chart: mixHex(lk.bg[0], "#ffffff", 0.6),
            num: mixHex(lk.deep, "#ffffff", 0.5), mutedText: mixHex(lk.deep, "#ffffff", 0.45), muted: mixHex(lk.deep, "#ffffff", 0.65),
        });
        chartStyle = lk.layout;
    }
    const tattvaOf = it => ['fire', 'earth', 'air', 'water'][((+it.rashi_idx || 0) % 4 + 4) % 4];
    /** Tattva ka halka pattern (a = gehrai). t = samay (video me dheere chale). */
    function tattvaPattern(ctx, it, color, a, t = 0) {
        ctx.save();
        ctx.globalAlpha = a; ctx.strokeStyle = color; ctx.fillStyle = color; ctx.lineWidth = 6; ctx.lineCap = 'round';
        const kind = tattvaOf(it);
        if (kind === 'fire') {           // upar uthti jwala
            for (let i = 0; i < 9; i++) {
                const x = 60 + i * 120, base = H + 40, hgt = 260 + (i % 3) * 90, sw = Math.sin(t * 2 + i) * 18;
                ctx.beginPath(); ctx.moveTo(x - 50, base);
                ctx.quadraticCurveTo(x - 60 + sw, base - hgt * 0.5, x + sw, base - hgt);
                ctx.quadraticCurveTo(x + 60 + sw, base - hgt * 0.5, x + 50, base); ctx.fill();
            }
        } else if (kind === 'earth') {   // patton ki jaali
            for (let r = 0; r < 9; r++) for (let c = 0; c < 6; c++) {
                const x = c * 200 + (r % 2) * 100, y = r * 230 + 60;
                ctx.save(); ctx.translate(x, y); ctx.rotate((r + c) % 2 ? 0.7 : -0.7);
                ctx.beginPath(); ctx.ellipse(0, 0, 22, 48, 0, 0, Math.PI * 2); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(0, -44); ctx.lineTo(0, 44); ctx.stroke();
                ctx.restore();
            }
        } else if (kind === 'air') {     // hawa ke ghumaav
            for (let r = 0; r < 8; r++) {
                const y = 140 + r * 240, off = ((t * 40) + r * 90) % 300;
                ctx.beginPath();
                for (let x = -300 + off; x < W + 300; x += 10) ctx.lineTo(x, y + Math.sin(x / 70) * 22);
                ctx.stroke();
                ctx.beginPath(); ctx.arc(160 + (r * 330) % 900, y - 50, 34, Math.PI * 0.2, Math.PI * 1.7); ctx.stroke();
            }
        } else {                         // paani ki lehrein
            for (let r = 0; r < 14; r++) {
                const y = 80 + r * 140, off = Math.sin(t + r) * 30;
                ctx.beginPath();
                for (let x = -40; x <= W + 40; x += 80) ctx.arc(x + off + (r % 2) * 40, y, 40, Math.PI, 0);
                ctx.stroke();
            }
        }
        ctx.restore();
    }

    const noiseCache = new WeakMap();
    function background(ctx, it = null, t = 0) {
        const bg = it ? lookOf(it).bg : [C.bgHi, C.bg, C.bgLo];
        const g = ctx.createRadialGradient(W / 2, H * 0.42, 120, W / 2, H * 0.45, H * 0.75);
        g.addColorStop(0, bg[0]); g.addColorStop(0.6, bg[1]); g.addColorStop(1, bg[2]);
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);
        if (it) tattvaPattern(ctx, it, bg[2], 0.35, t);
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
        // Frame ka style rashi ke hisaab se: 0 = dohra + heere · 1 = gol kone · 2 = moti rangeen kinari · 3 = bindu + kone ke gole
        ctx.fillStyle = C.chart;
        ctx.shadowColor = 'rgba(60,40,20,0.18)'; ctx.shadowBlur = 30; ctx.shadowOffsetY = 8;
        ctx.beginPath(); ctx.roundRect(X0 - 16, Y0 - 16, S + 32, S + 32, chartStyle === 1 ? 34 : 0); ctx.fill();
        ctx.shadowColor = 'transparent';
        if (chartStyle === 2) { ctx.strokeStyle = C.orange; ctx.lineWidth = 12; ctx.strokeRect(X0 - 22, Y0 - 22, S + 44, S + 44); }
        else if (chartStyle === 3) { ctx.setLineDash([4, 14]); ctx.lineCap = 'round'; ctx.strokeStyle = C.frame; ctx.lineWidth = 6; ctx.strokeRect(X0 - 16, Y0 - 16, S + 32, S + 32); ctx.setLineDash([]); }
        else { ctx.strokeStyle = C.frame; ctx.lineWidth = chartStyle === 1 ? 5 : 3; ctx.beginPath(); ctx.roundRect(X0 - 16, Y0 - 16, S + 32, S + 32, chartStyle === 1 ? 34 : 0); ctx.stroke(); }
        ctx.strokeStyle = C.line; ctx.lineWidth = 2.5;
        ctx.strokeRect(X0, Y0, S, S);
        ctx.fillStyle = C.frame;
        [[X0 - 16, Y0 - 16], [X0 + S + 16, Y0 - 16], [X0 - 16, Y0 + S + 16], [X0 + S + 16, Y0 + S + 16]].forEach(([x, y]) => {
            if (chartStyle === 1) return;
            ctx.beginPath();
            if (chartStyle === 3) ctx.arc(x, y, 12, 0, Math.PI * 2);
            else if (chartStyle === 2) { ctx.fillStyle = C.orange; ctx.rect(x - 14, y - 14, 28, 28); }
            else { ctx.moveTo(x, y - 9); ctx.lineTo(x + 9, y); ctx.lineTo(x, y + 9); ctx.lineTo(x - 9, y); ctx.closePath(); }
            ctx.fill();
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
        const p = planetOf(planet);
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
        const p = planetOf(planet);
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
            pill(ctx, pillText, W / 2, Y.pill + dy, { bg: T.fill.replace(/[\d.]+\)$/, '0.14)'), fg: shade(T.stroke, -0.25), border: T.stroke,   /* fg gaadha: contrast 3:1+ */ size: 34, padX: 32, alpha: easeOut(a) });
        }
    }

    // ---------- Karaoke subtitle ----------
    /**
     * Awaaz ke saath subtitle: vakya ke poore tukde (2 line tak), bole gaye shabd gaadhe,
     * abhi wala narangi, aage wale halke. Text kabhi kat-ta nahi — jagah kam ho to font chhota.
     */
    const SUB = { maxW: 820, maxLines: 2, size: 64, minSize: 40, lh: 1.32 };   // 820: daayein Reels ke button tak na jaye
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
                ctx.fillStyle = i < cur ? C.ink : i === cur ? C.orange : C.mutedText;   // aage ke shabd halke par padhne layak (contrast 3:1+)
                ctx.fillText(words[i], x, top + li * lh + (1 - fade) * 10);
                x += ctx.measureText(words[i]).width + space;
            });
        });
        ctx.restore();
    }

    /** Neeche ek saaf, padhne layak note-pill (page ka naam nahi — sirf jaankari ka strot). */
    function footer(ctx, it) {
        const note = 'ⓘ  ' + L(it.lang).note.replace(/^\*\s*/, '');
        pill(ctx, note, W / 2, Y.note, { bg: 'rgba(255,250,240,0.9)', fg: '#6b4a2b', border: 'rgba(160,125,80,0.45)', size: 24, padX: 28 });
    }

    // ---------- Scenes ----------
    // Opening ke "kshetra" style me har kshetra ka ghar + icon (Kanya reel jaisa)
    const AREA_MARKS = [[11, 'money', 'rupee'], [10, 'career', 'bag'], [6, 'health', 'plus'], [5, 'love', 'heart'], [7, 'relations', 'rings']];
    const areaColor = key => (AREAS.find(a => a[0] === key) || [, '#b06a1c'])[1];
    const PLANET_ORDER = ['surya', 'mangal', 'budh', 'guru', 'shukra', 'shani', 'rahu', 'ketu'];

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

        if (it.intro_style === 'areas') {
            // Har kshetra ka ghar halke rang + icon ke saath ek-ek karke
            AREA_MARKS.forEach(([h, key, icon], k) => {
                const a = clamp((local - 1.9 - k * 0.3) / 0.4);
                if (a <= 0) return;
                const col = areaColor(key);
                ctx.save();
                ctx.globalAlpha = a * 0.16;
                ctx.beginPath();
                HOUSES[h].forEach((p, i) => { const [x, y] = P(p); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); });
                ctx.closePath(); ctx.fillStyle = col; ctx.fill();
                ctx.restore();
                const [cx, cy] = P(centroid(h));
                ctx.save();
                ctx.translate(cx, cy); ctx.scale(easeBack(a), easeBack(a));
                chipIcon(ctx, icon, 0, 0, 24, col);
                ctx.restore();
            });
        } else {
            // 1 January ki poori kundli — grah ek-ek karke apni jagah
            const sc = { planets: PLANET_ORDER.filter(p => it.jan1 && it.jan1[p]).map(p => ({ planet: p, house: it.jan1[p] })) };
            const pos = layout(sc);
            sc.planets.forEach((p, k) => {
                const [x, y] = pos[p.planet];
                token(ctx, p.planet, x, y, 0.82 * easeBack((local - 1.9 - k * 0.22) / 0.4), it.lang);
            });
        }

        highlight(ctx, 1, 'good', clamp((local - 1.7) / 0.5) * 0.45);
        const pos = it.intro_style === 'areas' ? layout(null).chandra
            : layout({ planets: PLANET_ORDER.filter(p => it.jan1 && it.jan1[p]).map(p => ({ planet: p, house: it.jan1[p] })) }).chandra;
        token(ctx, 'chandra', pos[0], pos[1], easeBack((local - 1.5) / 0.45), it.lang, clamp((local - 1.6) / 0.6));
        pill(ctx, Lx.moon, pos[0], pos[1] - 78, { bg: '#5b6b9a', size: 26, scale: easeBack((local - 1.9) / 0.4) });
    }

    /** Bindu-rekha (dashed) a→b; p (0-1) tak hi; arrow=true ho to ant me teer. */
    function dashedPath(ctx, pts, p, color, arrow = false) {
        if (p <= 0) return;
        // pts = [[x,y], [cx,cy], [x2,y2]] quadratic; sample karke p tak
        const q = t => [
            (1 - t) * (1 - t) * pts[0][0] + 2 * (1 - t) * t * pts[1][0] + t * t * pts[2][0],
            (1 - t) * (1 - t) * pts[0][1] + 2 * (1 - t) * t * pts[1][1] + t * t * pts[2][1],
        ];
        ctx.save();
        ctx.strokeStyle = color; ctx.lineWidth = 5; ctx.lineCap = 'round';
        ctx.setLineDash([4, 14]);
        ctx.beginPath();
        const n = 40;
        for (let i = 0; i <= n * p; i++) { const [x, y] = q(i / n); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); }
        ctx.stroke();
        ctx.setLineDash([]);
        if (arrow && p >= 0.98) {
            const [x1, y1] = q(0.93), [x2, y2] = q(1);
            const ang = Math.atan2(y2 - y1, x2 - x1);
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.moveTo(x2 + Math.cos(ang) * 6, y2 + Math.sin(ang) * 6);
            ctx.lineTo(x2 - Math.cos(ang - 0.5) * 26, y2 - Math.sin(ang - 0.5) * 26);
            ctx.lineTo(x2 - Math.cos(ang + 0.5) * 26, y2 - Math.sin(ang + 0.5) * 26);
            ctx.closePath(); ctx.fill();
        }
        ctx.restore();
    }

    /** Paisa-ghar me ₹ ke sikke uchhalte hain (Kanya reel jaisa). */
    function coins(ctx, x, y, t) {
        if (t <= 0 || t > 2.6) return;
        for (let k = 0; k < 9; k++) {
            const r1 = Math.sin(k * 12.9898) * 43758.5453 % 1, r2 = Math.sin(k * 78.233) * 12345.678 % 1;
            const vx = (Math.abs(r1) - 0.5) * 260, vy = 380 + Math.abs(r2) * 260;
            const tt = Math.max(0, t - k * 0.06);
            const cx = x + vx * tt, cy = y - vy * tt + 520 * tt * tt;
            const a = clamp(1.4 - tt * 0.6);
            if (a <= 0 || tt <= 0) continue;
            ctx.save();
            ctx.globalAlpha = a;
            const g = ctx.createRadialGradient(cx - 6, cy - 6, 2, cx, cy, 22);
            g.addColorStop(0, '#fff3b0'); g.addColorStop(1, '#d99a1e');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, 20, 0, Math.PI * 2); ctx.fill();
            ctx.strokeStyle = '#b07812'; ctx.lineWidth = 2.5; ctx.stroke();
            ctx.fillStyle = '#7a4d05'; ctx.font = K.font(24); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('₹', cx, cy + 1);
            ctx.restore();
        }
    }

    /** Sade Sati: kundli ki upar wali rekha par 12-1-2 ghar ke upar ①②③, abhi wala bhara. */
    function sadeSatiMarks(ctx, phase, a) {
        if (a <= 0) return;
        const marks = [[12, 0.75, 1, 'sade_sati_1'], [1, 0.5, 2, 'sade_sati_2'], [2, 0.25, 3, 'sade_sati_3']];
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.strokeStyle = '#3b4a8c'; ctx.lineWidth = 3; ctx.setLineDash([6, 8]);
        ctx.beginPath(); ctx.moveTo(X0 + 0.25 * S, Y0); ctx.lineTo(X0 + 0.75 * S, Y0); ctx.stroke();
        ctx.setLineDash([]);
        marks.forEach(([, fx, n, key]) => {
            const on = key === phase, x = X0 + fx * S;
            ctx.fillStyle = on ? '#3b4a8c' : '#ffffff';
            ctx.strokeStyle = '#3b4a8c'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.arc(x, Y0, on ? 26 : 21, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
            ctx.fillStyle = on ? '#ffffff' : '#3b4a8c';
            ctx.font = K.font(on ? 28 : 24); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(String(n), x, Y0 + 1);
        });
        ctx.restore();
    }

    function drawScene(ctx, it, j, local) {
        const s = it.scenes[j];
        // Timeline scene ke grah kundli par nahi — unke baad wala scene naye sire se
        const prevRaw = j > 0 ? it.scenes[j - 1] : null;
        const prev = prevRaw && prevRaw.kind !== 'timeline' ? prevRaw : null;
        const fx = s.effects || {};
        const eclipse = s.kind === 'eclipse';
        header(ctx, sceneTitle(s, it.lang), s.date, s.pill, s.tone, local / 0.35, eclipse ? 'surya' : s.planets[0].planet);
        chart(ctx, it, 1, 1);

        const pulse = 0.85 + 0.15 * Math.sin(local * 3.2);
        const lit = eclipse ? [s.planets[0].house] : s.houses;
        lit.forEach(h => highlight(ctx, h, s.tone, clamp((local - 0.45) / 0.5) * pulse));
        if (fx.sadesati && fx.sadesati !== 'dhaiya') {
            [12, 1, 2].forEach(h => { if (!lit.includes(h)) highlight(ctx, h, 'mixed', clamp((local - 0.6) / 0.5) * 0.35); });
        }

        const now = layout(s), before = layout(prev);
        // Rahu-Ketu aksh-rekha (grahan me bhi)
        if (fx.axis && now.rahu && now.ketu) {
            dashedPath(ctx, [now.rahu, [(now.rahu[0] + now.ketu[0]) / 2, (now.rahu[1] + now.ketu[1]) / 2], now.ketu], clamp((local - 0.7) / 0.7), 'rgba(74,74,90,0.55)');
        }
        // Guru ki drishti — teer + us ghar par halki roshni
        if (fx.drishti) {
            const [tx, ty] = P(centroid(fx.drishti));
            const [gx, gy] = now[s.planets[0].planet];
            const p = clamp((local - 1.3) / 0.9);
            if (p > 0.6) highlight(ctx, fx.drishti, 'good', clamp((p - 0.6) / 0.4) * 0.6 * pulse);
            dashedPath(ctx, [[gx, gy], [(gx + tx) / 2 + (gy - ty) * 0.25, (gy + ty) / 2 - (gx - tx) * 0.25], [tx, ty]], p, '#b7791f', true);
        }

        // Pichhle scene ke grah jo ab nahi hain — chhote hokar gayab
        (prev ? prev.planets : []).forEach(p => {
            if (!s.planets.some(q => q.planet === p.planet) && before[p.planet]) {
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

        // 🌑 Grahan: Surya ke upar kaala chandra sarakta hai, chaaron or sunehri prabha
        if (eclipse && now.surya) {
            const [sx, sy] = now.surya;
            const e = easeInOut((local - 0.9) / 1.2);
            if (e > 0) {
                ctx.save();
                const halo = ctx.createRadialGradient(sx, sy, 30, sx, sy, 120);
                halo.addColorStop(0, `rgba(255,190,80,${0.55 * e})`); halo.addColorStop(1, 'rgba(255,190,80,0)');
                ctx.fillStyle = halo; ctx.beginPath(); ctx.arc(sx, sy, 120, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#1c1b22';
                ctx.beginPath(); ctx.arc(sx + (1 - e) * 70, sy - (1 - e) * 20, 42, 0, Math.PI * 2); ctx.fill();
                ctx.restore();
            }
        }
        // Rahu ka teer — door ki yatra (kundli se bahar ki or)
        if (fx.arrow && now.rahu) {
            const [rx, ry] = now.rahu, cxm = X0 + S / 2, cym = Y0 + S / 2;
            const len = Math.hypot(rx - cxm, ry - cym) || 1, ux = (rx - cxm) / len, uy = (ry - cym) / len;
            dashedPath(ctx, [[rx + ux * 50, ry + uy * 50], [rx + ux * 110 + uy * 30, ry + uy * 110 - ux * 30], [rx + ux * 175, ry + uy * 175]], clamp((local - 1.1) / 0.6), '#3b4a8c', true);
        }
        if (fx.sadesati && fx.sadesati !== 'dhaiya') sadeSatiMarks(ctx, fx.sadesati, clamp((local - 0.8) / 0.4));

        // Badge + tick pehle grah ke upar
        const [bx, by] = now[s.planets[0].planet];
        if (s.tone === 'good') tick(ctx, bx + 38, by - 34, easeBack((local - 0.95) / 0.35));
        s.badges.forEach((b, i) => {
            const B = BADGE[b];
            if (!B) return;
            const yy = by - 82 - i * 56;
            pill(ctx, B[LK(it.lang)], clamp(bx, 170, W - 170), Math.max(Y0 + 40, yy),
                { bg: B.c, size: 26, scale: easeBack((local - 1.0 - i * 0.15) / 0.4) });
        });
        if (fx.coins) coins(ctx, bx, by, local - 1.1);

        const T = TONE[s.tone] || TONE.mixed;
        const res = K.str(s.result).trim();
        if (res) pill(ctx, `${T.icon}  ${res}`, W / 2, Y.result, { bg: T.pill, size: 40, padX: 34, scale: easeBack((local - 1.2) / 0.4) });
    }

    /** 📅 Timeline: bada kshetra ka naam, 12 mahine ki patti par sunehri/laal khidki, upar grah ⬇, tags. */
    function drawTimeline(ctx, it, j, local) {
        const s = it.scenes[j], Lx = L(it.lang);
        const area = AREAS.find(a => a[0] === s.area) || AREAS[1];
        const good = s.tone !== 'hard';
        const col = good ? '#b7791f' : '#b4493c';
        header(ctx, area[2][LK(it.lang)], good ? Lx.golden : Lx.caution, null, s.tone, local / 0.35);

        const x0 = 150, x1 = W - 90, by = 860, months = s.months || [];
        const doy = d => { const t = new Date(d + 'T00:00:00Z'); return (t - Date.UTC(t.getUTCFullYear(), 0, 1)) / 86400000; };
        const fx = d => x0 + (x1 - x0) * doy(d) / 365;
        const a = clamp((local - 0.25) / 0.5);

        ctx.save();
        ctx.globalAlpha *= a;
        // Patti + mahine
        ctx.strokeStyle = C.line; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(x0, by); ctx.lineTo(x1, by); ctx.stroke();
        ctx.fillStyle = C.brown; ctx.font = K.font(30); ctx.textAlign = 'right'; ctx.textBaseline = 'middle';
        ctx.fillText(String(api.YEAR), x0 - 18, by);
        ctx.textAlign = 'center';
        months.forEach((mname, k) => {
            const x = x0 + (x1 - x0) * (k + 0.5) / 12;
            ctx.strokeStyle = C.line; ctx.lineWidth = 2;
            ctx.beginPath(); ctx.moveTo(x0 + (x1 - x0) * k / 12, by - 12); ctx.lineTo(x0 + (x1 - x0) * k / 12, by + 12); ctx.stroke();
            ctx.fillStyle = C.brown; ctx.font = K.font(26, '400');
            K.fitOneLine(ctx, mname, (x1 - x0) / 12 - 4, 26, 16, '400');
            ctx.fillText(mname, x, by + 72); // dabbe ke neeche, takraaye nahi
        });
        ctx.restore();

        // Khidki (badhti hui) + tarikh
        if (s.range) {
            const xa = fx(s.range[0]), xb = fx(s.range[1]);
            const g = easeOut((local - 0.7) / 0.7);
            if (g > 0) {
                ctx.save();
                ctx.fillStyle = good ? 'rgba(233,169,42,0.35)' : 'rgba(180,73,60,0.25)';
                ctx.strokeStyle = col; ctx.lineWidth = 3;
                ctx.beginPath(); ctx.roundRect(xa, by - 34, Math.max(8, (xb - xa) * g), 68, 14); ctx.fill(); ctx.stroke();
                ctx.restore();
                ctx.save();
                ctx.globalAlpha *= clamp((local - 1.2) / 0.4);
                ctx.fillStyle = col; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                K.fitOneLine(ctx, s.date, W - 160, 36, 24);
                ctx.fillText(s.date, clamp((xa + xb) / 2, 260, W - 260), by + 140);
                ctx.restore();
                // Grah upar se aata hai + chhota teer
                const pl = s.planets[0].planet, px = (xa + xb) / 2;
                const drop = easeBack((local - 0.9) / 0.5);
                token(ctx, pl, px, by - 170 + (1 - drop) * -80, drop, it.lang, 0.6);
                if (drop > 0.9) {
                    ctx.save();
                    ctx.strokeStyle = col; ctx.fillStyle = col; ctx.lineWidth = 5;
                    const bob = Math.sin(local * 5) * 6;
                    ctx.beginPath(); ctx.moveTo(px, by - 115 + bob); ctx.lineTo(px, by - 70 + bob); ctx.stroke();
                    ctx.beginPath(); ctx.moveTo(px - 14, by - 82 + bob); ctx.lineTo(px, by - 60 + bob); ctx.lineTo(px + 14, by - 82 + bob); ctx.fill();
                    ctx.restore();
                }
            }
        }

        // Tags (do chhote shabd)
        (s.tags || []).slice(0, 2).forEach((t, k, arr) => {
            const x = W / 2 + (k - (arr.length - 1) / 2) * 300;
            pill(ctx, t, x, 1160, { bg: 'rgba(255,253,248,0.95)', fg: col, border: col, size: 38, padX: 36, scale: easeBack((local - 1.6 - k * 0.2) / 0.4) });
        });

        const res = K.str(s.result).trim();
        const T = TONE[s.tone] || TONE.mixed;
        if (res) pill(ctx, `${T.icon}  ${res}`, W / 2, Y.result, { bg: T.pill, size: 40, padX: 34, scale: easeBack((local - 1.9) / 0.4) });
    }

    /** Din ke hisaab se upay card ka icon. */
    function dayIcon(day) {
        const d = String(day || '').toLowerCase();
        const map = [
            [['रवि', 'ravi', 'sun', 'રવિ'], '☀️'], [['सोम', 'som', 'mon', 'સોમ'], '🌙'], [['मंगल', 'mangal', 'tue', 'મંગળ'], '🚩'],
            [['बुध', 'budh', 'wed', 'બુધ'], '🌿'], [['गुरु', 'guru', 'brihas', 'thu', 'ગુરુ'], '🌼'], [['शुक्र', 'shukra', 'fri', 'શુક્ર'], '🪷'],
            [['शनि', 'shani', 'sat', 'શનિ'], '🪐'],
        ];
        const hit = map.find(([keys]) => keys.some(k => d.includes(k)));
        return hit ? hit[1] : '🙏';
    }

    /** Outro: "उपाय — दो आसान काम" cards (din + icon + ✓), phir shubh mahine aur sawaal. */
    function drawOutro(ctx, it, local) {
        const Lx = L(it.lang);
        header(ctx, Lx.upay, Lx.twoTasks, null, 'good', local / 0.4);
        const cards = (it.upay_cards && it.upay_cards.length ? it.upay_cards : [{ day: '', text: K.str(it.upay) }]).slice(0, 2);
        const cw = W - 220, ch = 190;
        cards.forEach((c, k) => {
            const a = easeOut((local - 0.3 - k * 0.35) / 0.45);
            if (a <= 0) return;
            const y = 560 + k * 230 + (1 - a) * 40;
            ctx.save();
            ctx.globalAlpha *= a;
            ctx.fillStyle = 'rgba(255,252,246,0.97)'; ctx.strokeStyle = k ? 'rgba(59,74,140,0.35)' : 'rgba(194,65,122,0.35)'; ctx.lineWidth = 3;
            ctx.shadowColor = 'rgba(90,60,20,0.15)'; ctx.shadowBlur = 22;
            ctx.beginPath(); ctx.roundRect(110, y - ch / 2, cw, ch, 30); ctx.fill();
            ctx.shadowColor = 'transparent'; ctx.stroke();
            ctx.font = '84px "Segoe UI Emoji", "Apple Color Emoji", "Noto Color Emoji", sans-serif';
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(dayIcon(c.day), 210, y + 4);
            ctx.textAlign = 'left';
            const tx = 290, tw = cw - 290;
            if (c.day) {
                ctx.fillStyle = C.ink; K.fitOneLine(ctx, c.day, tw, 54, 30);
                ctx.fillText(c.day, tx, y - 30);
                ctx.fillStyle = k ? '#3b4a8c' : '#c2417a'; K.fitOneLine(ctx, c.text, tw, 38, 22);
                ctx.fillText(c.text, tx, y + 34);
            } else {
                ctx.fillStyle = C.ink;
                K.fitOneLine(ctx, c.text, tw, 40, 22);
                ctx.fillText(c.text, tx, y);
            }
            ctx.restore();
            tick(ctx, 110 + cw - 50, y - ch / 2 + 46, easeBack((local - 0.8 - k * 0.35) / 0.35));
        });

        const b = easeOut((local - 1.3) / 0.5);
        if (b > 0) {
            ctx.save();
            ctx.globalAlpha *= b;
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillStyle = C.orange; ctx.font = K.font(40);
            ctx.fillText('📅 ' + Lx.bestMonths, W / 2, 1035);
            ctx.fillStyle = C.ink;
            K.fitOneLine(ctx, it.best_months, W - 200, 56, 30);
            ctx.fillText(it.best_months, W / 2, 1105);
            ctx.restore();
        }
        pill(ctx, Lx.ask, W / 2, 1205, { bg: C.brown, size: 38, padX: 40, scale: easeBack((local - 1.7) / 0.4) });
    }

    /** Ek frame: t (sec) par poora drawing (ctx pehle se 1080×1920 scale par). */
    function frame(ctx, it, timing, t, { subtitles = true } = {}) {
        usePalette(it);
        background(ctx, it, t);
        const segs = segments(it), st = timing.starts;
        let seg = 0;
        for (let i = 0; i < st.length; i++) if (t >= st[i]) seg = i;
        seg = Math.min(seg, segs.length - 1);
        const local = t - st[seg];
        const dur = (st[seg + 1] ?? timing.seconds) - st[seg];

        // Chips: intro me dheere aate hain (koi bhara nahi), scene me us scene ka kshetra bhara
        if (seg === 0) { chips(ctx, it.lang, null, clamp((local - 0.8) / 0.5)); drawIntro(ctx, it, local); }
        else if (seg <= it.scenes.length) {
            const s = it.scenes[seg - 1];
            chips(ctx, it.lang, s.area || null);
            (s.kind === 'timeline' ? drawTimeline : drawScene)(ctx, it, seg - 1, local);
        }
        else { chips(ctx, it.lang, null); drawOutro(ctx, it, local); }

        if (subtitles) karaoke(ctx, segs[seg], local, dur);
        footer(ctx, it);
        // ✨ Intro → pehla grah, aur upay (outro) par transition — har rashi ka apna (ReelFx.pick)
        if (window.ReelFx && st.length > 2) window.ReelFx.at(ctx, t, [st[1], st[st.length - 1]], window.ReelFx.pick(K.str(it.rashi_key) + 'vp'), { color: C.gold });
    }

    // ---------- 🖼 Cover (thumbnail) ----------
    // Video ki shuruaat me itne sec cover dikhta hai (YouTube/IG pehla frame = cover). Server awaaz utni der se shuru karta hai.
    const COVER_LEAD = 1.0;
    const ZODIAC = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];

    // Har rashi ka cover alag: rang (LOOKS), tattva pattern, aur 4 bilkul alag dhaanche (layout) —
    //   0 = Classic: chinh upar, naam, gold rank patti, chhoti kundli
    //   1 = Split:   chinh baayein + naam daayein, badi kundli
    //   2 = Banner:  bada chinh + sitara, naam poori chaudai ki patti me, rank gol medal me (kundli nahi)
    //   3 = Poster:  peeche bahut bada rank number, chinh heere ke frame me, poonch wali ribbon (kundli nahi)
    function drawCover(ctx, it) {
        usePalette(it);
        const Lx = L(it.lang), lk = lookOf(it), lay = lk.layout, sym = ZODIAC[it.rashi_idx] + '︎';
        const TAU = Math.PI * 2;
        // Rashi ke rang ka gradient + tattva pattern
        const bgG = ctx.createLinearGradient(0, 0, 0, H);
        bgG.addColorStop(0, lk.cov[0]); bgG.addColorStop(1, lk.cov[1]);
        ctx.fillStyle = bgG; ctx.fillRect(0, 0, W, H);
        tattvaPattern(ctx, it, lk.dark ? '#ffffff' : lk.acc, lk.dark ? 0.08 : 0.12, 0.5);

        const gold = (x0, x1) => { const g = ctx.createLinearGradient(x0, 0, x1, 0); g.addColorStop(0, '#e9a92a'); g.addColorStop(0.5, '#fde68a'); g.addColorStop(1, '#e9a92a'); return g; };
        const big = (text, x, y, maxW, size, min, color, stroke = lk.dark ? 'rgba(0,0,0,0.55)' : '#fffaf0') => {
            ctx.save();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const sz = K.fitOneLine(ctx, text, maxW, size, min);
            ctx.lineJoin = 'round'; ctx.strokeStyle = stroke; ctx.lineWidth = Math.round(sz / 7);
            ctx.shadowColor = 'rgba(0,0,0,0.25)'; ctx.shadowBlur = 18;
            ctx.strokeText(text, x, y);
            ctx.shadowColor = 'transparent';
            ctx.fillStyle = color; ctx.fillText(text, x, y);
            ctx.restore();
        };
        const orb = (ox, oy, r) => {
            ctx.save();
            ctx.shadowColor = lk.dark ? 'rgba(0,0,0,0.5)' : 'rgba(60,40,20,0.35)'; ctx.shadowBlur = 60;
            const g = ctx.createRadialGradient(ox - r * 0.3, oy - r * 0.36, 20, ox, oy, r);
            g.addColorStop(0, lk.orb[0]); g.addColorStop(0.55, lk.orb[1]); g.addColorStop(1, lk.orb[2]);
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(ox, oy, r, 0, TAU); ctx.fill();
            ctx.restore();
            ctx.save();
            ctx.strokeStyle = lk.dark ? lk.acc : '#ffffff'; ctx.lineWidth = 8; ctx.beginPath(); ctx.arc(ox, oy, r, 0, TAU); ctx.stroke();
            ctx.fillStyle = '#ffffff'; ctx.strokeStyle = 'rgba(0,0,0,0.35)'; ctx.lineWidth = 6; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = `${Math.round(r * 1.15)}px "Segoe UI Symbol", "Noto Sans Symbols 2", serif`;
            ctx.strokeText(sym, ox, oy + r * 0.06); ctx.fillText(sym, ox, oy + r * 0.06);
            ctx.restore();
        };
        const rankPill = (y, w = 880) => {
            ctx.save(); ctx.translate(W / 2, y);
            ctx.fillStyle = gold(-w / 2, w / 2); ctx.shadowColor = 'rgba(0,0,0,0.35)'; ctx.shadowBlur = 20;
            ctx.beginPath(); ctx.roundRect(-w / 2, -52, w, 104, 52); ctx.fill();
            ctx.shadowColor = 'transparent'; ctx.fillStyle = '#4a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const rt = Lx.rank(it.rank); K.fitOneLine(ctx, rt, w - 60, 50, 28); ctx.fillText(rt, 0, 4);
            ctx.restore();
        };
        const kundli = (y, s) => {
            ctx.save();
            ctx.translate(W / 2, y); ctx.scale(s, s); ctx.translate(-W / 2, -(Y0 + S / 2));
            chart(ctx, it, 1, 1);
            highlight(ctx, 1, 'good', 0.6);
            const m = layout(null).chandra;
            token(ctx, 'chandra', m[0], m[1], 1.2, it.lang, 1);
            ctx.restore();
        };
        const topPill = y => pill(ctx, `${it.rashi_key} Rashi · ${api.YEAR}`, W / 2, y,
            { bg: lk.dark ? lk.acc : lk.ink, fg: lk.dark ? '#1a0d00' : '#ffffff', size: 34, padX: 36 });

        if (lay === 0) {                       // ---------- Classic
            ctx.save(); ctx.translate(W / 2, 440);
            for (let k = 0; k < 24; k++) {
                ctx.rotate(Math.PI / 12);
                ctx.fillStyle = k % 2 ? 'rgba(255,255,255,0.10)' : 'rgba(0,0,0,0.04)';
                ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-90, -1300); ctx.lineTo(90, -1300); ctx.closePath(); ctx.fill();
            }
            ctx.restore();
            topPill(195);
            orb(W / 2, 440, 165);
            big(Lx.title(it), W / 2, 760, W - 100, 150, 56, lk.ink);
            big(Lx.coverYear, W / 2, 905, W - 100, 112, 48, lk.acc);
            rankPill(1040);
            kundli(1238, 0.4);
        } else if (lay === 1) {                // ---------- Split
            ctx.save(); ctx.translate(285, 480);
            for (let k = 0; k < 6; k++) { ctx.strokeStyle = lk.acc; ctx.globalAlpha = 0.35 - k * 0.05; ctx.lineWidth = 10 - k; ctx.beginPath(); ctx.arc(0, 0, 190 + k * 70, 0, TAU); ctx.stroke(); }
            ctx.restore();
            topPill(195);
            orb(285, 480, 150);
            big(Lx.title(it), 735, 430, 560, 120, 56, lk.ink);
            big(Lx.coverYear, 735, 560, 560, 92, 48, lk.acc);
            rankPill(760);
            kundli(1095, 0.6);
        } else if (lay === 2) {                // ---------- Banner + medal
            const oy = 520, r = 175;
            ctx.save(); ctx.translate(W / 2, oy); ctx.fillStyle = lk.acc; ctx.globalAlpha = 0.25; ctx.beginPath();
            for (let k = 0; k < 24; k++) { const rr = k % 2 ? r + 60 : r + 220, a = (k / 24) * TAU; ctx.lineTo(Math.sin(a) * rr, -Math.cos(a) * rr); }
            ctx.closePath(); ctx.fill(); ctx.restore();
            topPill(185);
            orb(W / 2, oy, r);
            // Poori chaudai ki patti — naam iske andar
            const by = 780, bh = 200;
            ctx.save();
            ctx.fillStyle = lk.dark ? 'rgba(0,0,0,0.5)' : lk.ink; ctx.fillRect(0, by, W, bh);
            ctx.fillStyle = lk.dark ? lk.acc : gold(0, W); ctx.fillRect(0, by - 10, W, 14); ctx.fillRect(0, by + bh - 4, W, 14);
            ctx.restore();
            big(Lx.title(it), W / 2, by + bh / 2 + 4, W - 120, 140, 56, '#ffffff', 'rgba(0,0,0,0.45)');
            big(Lx.coverYear, W / 2, 1090, W - 100, 116, 48, lk.acc);
            // Gol medal: #rank
            const mx = 860, my = 330, mr = 92;
            ctx.save();
            ctx.fillStyle = '#b91c1c'; ctx.beginPath(); ctx.moveTo(mx - 50, my + 40); ctx.lineTo(mx - 80, my + 170); ctx.lineTo(mx - 30, my + 140); ctx.lineTo(mx - 10, my + 180); ctx.lineTo(mx, my + 60); ctx.fill();
            ctx.beginPath(); ctx.moveTo(mx + 50, my + 40); ctx.lineTo(mx + 80, my + 170); ctx.lineTo(mx + 30, my + 140); ctx.lineTo(mx + 10, my + 180); ctx.lineTo(mx, my + 60); ctx.fill();
            const mg = ctx.createRadialGradient(mx - 30, my - 30, 10, mx, my, mr);
            mg.addColorStop(0, '#fff6c4'); mg.addColorStop(0.6, '#f2b632'); mg.addColorStop(1, '#b7791f');
            ctx.shadowColor = 'rgba(0,0,0,0.4)'; ctx.shadowBlur = 24;
            ctx.fillStyle = mg; ctx.beginPath(); ctx.arc(mx, my, mr, 0, TAU); ctx.fill();
            ctx.shadowColor = 'transparent';
            ctx.strokeStyle = '#fff3c4'; ctx.lineWidth = 5; ctx.beginPath(); ctx.arc(mx, my, mr - 12, 0, TAU); ctx.stroke();
            ctx.fillStyle = '#4a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.font = K.font(76);
            ctx.fillText('#' + it.rank, mx, my + 4);
            ctx.restore();
            pill(ctx, Lx.rank(it.rank).replace(/^🏆\s*/, ''), W / 2, 1230, { bg: gold(-400, 400), fg: '#4a2a05', size: 40, padX: 40 });
        } else {                               // ---------- Poster: bada number
            ctx.save();
            ctx.globalAlpha = lk.dark ? 0.16 : 0.13; ctx.fillStyle = lk.dark ? '#ffffff' : lk.ink;
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.font = K.font(it.rank >= 10 ? 560 : 720);
            ctx.fillText('#' + it.rank, W / 2, 620);
            ctx.restore();
            topPill(195);
            // Heere (diamond) ka frame — kundli jaisa
            const oy = 560;
            ctx.save(); ctx.translate(W / 2, oy); ctx.rotate(Math.PI / 4);
            ctx.strokeStyle = lk.acc; ctx.lineWidth = 10; ctx.strokeRect(-190, -190, 380, 380);
            ctx.globalAlpha = 0.5; ctx.lineWidth = 4; ctx.strokeRect(-225, -225, 450, 450);
            ctx.restore();
            orb(W / 2, oy, 150);
            big(Lx.title(it), W / 2, 930, W - 100, 150, 56, lk.ink);
            big(Lx.coverYear, W / 2, 1070, W - 100, 108, 48, lk.acc);
            // Poonch wali ribbon
            const ry = 1225, rw = 820;
            ctx.save(); ctx.translate(W / 2, ry);
            ctx.fillStyle = '#9a3412';
            [-1, 1].forEach(sd => { ctx.beginPath(); ctx.moveTo(sd * (rw / 2 - 30), -30); ctx.lineTo(sd * (rw / 2 + 60), -30); ctx.lineTo(sd * (rw / 2 + 25), 18); ctx.lineTo(sd * (rw / 2 + 60), 66); ctx.lineTo(sd * (rw / 2 - 30), 66); ctx.fill(); });
            ctx.fillStyle = gold(-rw / 2, rw / 2); ctx.shadowColor = 'rgba(0,0,0,0.35)'; ctx.shadowBlur = 16;
            ctx.fillRect(-rw / 2, -50, rw, 96);
            ctx.shadowColor = 'transparent'; ctx.fillStyle = '#4a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const rt = Lx.rank(it.rank); K.fitOneLine(ctx, rt, rw - 60, 46, 26); ctx.fillText(rt, 0, 0);
            ctx.restore();
        }

        // Neeche sawaal — 1420 par: Reels ke caption ke upar, aur profile grid (3:4) me bhi dikhe
        // Har rashi ka apna hook (AI, ganit ke strongest scenes se) — na ho to aam sawaal
        pill(ctx, K.str(it.hook).trim() ? K.str(it.hook).trim() + ' 👇' : Lx.coverHook, W / 2, 1420,
            lk.dark ? { bg: 'rgba(0,0,0,0.55)', fg: '#ffffff', border: lk.acc, size: 42, padX: 44 } : { bg: lk.ink, size: 42, padX: 44 });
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
