{{--
    🎬 VarshphalSeriesEngine — varshphal ke 3 animated series:
       1. 'months'  : 12 mahino ka calendar (3 shubh + 2 savdhan mahine + golden rule)
       2. 'warning' : savdhani ka samay, galti, raahat + dev upay
       3. 'lucky'   : lucky kit (rudraksha, mantra, din / rang / ank + dev ashirwad)
    Look: mandir ki mehraab (stage) + gende ka toran + diye. 4 rang (THEMES) rashi ke hisaab se ghoomte hain.

    Layout (1080×1920, ReelSafe.ZONE ke andar): tag 195 · naam 276 · mehraab 340–1045 · nateeja 1103
    · subtitle 1165–1415 · progress 1429 · note 1460. y > 1050 par sab kuch x 130–950 me (daayein Reels ke button).
--}}
<script>
window.VarshphalSeriesEngine = (function () {
    const K = window.CanvasKit;
    const W = 1080, H = 1920, CX = W / 2, FPS = 30, TAU = Math.PI * 2;
    const COVER_LEAD = 1.2;
    const LOW_W = 820;                                   // y > 1050 par zyada se zyada chaudai
    const ARCH = { x0: 92, x1: 988, top: 340, spring: 505, base: 1045 };
    const EMOJI = '"Segoe UI Emoji", "Apple Color Emoji", "Noto Color Emoji", sans-serif';

    const RASHI_GLYPHS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
    const glyphOf = it => RASHI_GLYPHS[((+it?.rashi_idx || 0) % 12 + 12) % 12] + '︎';   // FE0E = emoji dabba nahi, saada chinh

    // gold = kinari / sajawat · title = naam ka gradient · panel = card · ink = us par likhai
    const THEMES = [
        {
            name: 'Neel Ratri', dark: true, bg: ['#0a1136', '#22357f', '#080c28'], stage: ['#182a72', '#0b1340'],
            gold: '#e8b84a', title: ['#fff3c9', '#f3c65a'], panel: '#101a4d', ink: '#fffaf0', sub: '#d5dcff',
            hi: '#ffd76a', good: '#15764c', warn: '#bd2c47', warnSoft: '#ffb3bf',
        },
        {
            name: 'Mandir Sindoor', dark: true, bg: ['#2b0711', '#8a1730', '#1c040a'], stage: ['#7a1229', '#36081a'],
            gold: '#efbd55', title: ['#fff1c9', '#f7c65b'], panel: '#45091b', ink: '#fff8ea', sub: '#ffdcc0',
            hi: '#ffd76a', good: '#15764c', warn: '#c93a1e', warnSoft: '#ffc0ae',
        },
        {
            name: 'Panna Mahal', dark: true, bg: ['#02241c', '#0d6a50', '#01150f'], stage: ['#0b5b45', '#03281f'],
            gold: '#e6bd5c', title: ['#fff6d2', '#f0cb66'], panel: '#053a2c', ink: '#f7fff9', sub: '#c9f2de',
            hi: '#ffdc73', good: '#12804f', warn: '#bb3826', warnSoft: '#ffc3b3',
        },
        {
            name: 'Kesar Patra', dark: false, bg: ['#fff6e2', '#fbd79b', '#f2a95c'], stage: ['#fffaf0', '#ffe9c4'],
            gold: '#b9781c', title: ['#a31621', '#6d0f1b'], panel: '#fffdf7', ink: '#45160c', sub: '#7a3515',
            hi: '#b3261e', good: '#19784c', warn: '#b92f22', warnSoft: '#a82419',
        },
    ];

    const COPY = {
        hindi: {
            months: { tag: 'वर्ष 2027 · महीनों का हाल', head: 'शुभ और सावधान महीने', hook: 'आपका सबसे अच्छा महीना कौन सा?' },
            warning: { tag: 'वर्ष 2027 · सावधानी', head: 'सावधानी और सरल उपाय', hook: 'इन महीनों में संभलकर चलें' },
            lucky: { tag: 'वर्ष 2027 · लकी किट', head: 'रुद्राक्ष · मंत्र · शुभ रंग', hook: 'जानिए 2027 में क्या है शुभ' },
            rashi: n => `${n} राशि`, rank: n => `भाग्यशाली राशियों में नंबर ${n}`, best: 'शुभ', alert: 'सावधान',
            dayLbl: 'शुभ दिन', colorLbl: 'शुभ रंग', numLbl: 'शुभ अंक', mukhi: n => `${n} मुखी रुद्राक्ष`,
            avoidTag: 'इनसे बचें', keepTag: 'ये अपनाएं',
            avoidList: ['जल्दबाज़ी', 'बिना सोचे उधार', 'कड़वे बोल'], keepList: ['धैर्य और योजना', 'लिखित हिसाब', 'शांत वाणी'],
            upay: 'सरल उपाय', bestMonths: 'शुभ महीने', ask: 'आपकी राशि कौन सी है?',
            note: '* ज्योतिषीय मान्यता पर आधारित · परिणाम की गारंटी नहीं',
        },
        gujarati: {
            months: { tag: 'વર્ષ 2027 · મહિનાઓનો હાલ', head: 'શુભ અને સાવધાન મહિના', hook: 'તમારો સૌથી સારો મહિનો કયો?' },
            warning: { tag: 'વર્ષ 2027 · સાવધાની', head: 'સાવધાની અને સરળ ઉપાય', hook: 'આ મહિનાઓમાં સાચવીને ચાલો' },
            lucky: { tag: 'વર્ષ 2027 · લકી કિટ', head: 'રુદ્રાક્ષ · મંત્ર · શુભ રંગ', hook: 'જાણો 2027 માં શું છે શુભ' },
            rashi: n => `${n} રાશિ`, rank: n => `ભાગ્યશાળી રાશિઓમાં નંબર ${n}`, best: 'શુભ', alert: 'સાવધાન',
            dayLbl: 'શુભ વાર', colorLbl: 'શુભ રંગ', numLbl: 'શુભ અંક', mukhi: n => `${n} મુખી રુદ્રાક્ષ`,
            avoidTag: 'આનાથી બચો', keepTag: 'આ અપનાવો',
            avoidList: ['ઉતાવળ', 'વગર વિચાર્યે ઉધાર', 'કડવા વેણ'], keepList: ['ધીરજ અને આયોજન', 'લેખિત હિસાબ', 'શાંત વાણી'],
            upay: 'સરળ ઉપાય', bestMonths: 'શુભ મહિના', ask: 'તમારી રાશિ કઈ છે?',
            note: '* જ્યોતિષીય માન્યતા પર આધારિત · પરિણામની ગેરંટી નથી',
        },
        english: {
            months: { tag: '2027 · MONTH BY MONTH', head: 'Good & Careful Months', hook: 'Which is your best month?' },
            warning: { tag: '2027 · TAKE CARE', head: 'Caution & Simple Remedy', hook: 'Go gently in these months' },
            lucky: { tag: '2027 · LUCKY KIT', head: 'Rudraksha · Mantra · Colour', hook: 'What is auspicious for you in 2027?' },
            rashi: n => n, rank: n => `No. ${n} among the luckiest signs`, best: 'Good', alert: 'Careful',
            dayLbl: 'Lucky day', colorLbl: 'Lucky colour', numLbl: 'Lucky number', mukhi: n => `${n} Mukhi Rudraksha`,
            avoidTag: 'Avoid', keepTag: 'Choose',
            avoidList: ['Rushed decisions', 'Risky lending', 'Harsh words'], keepList: ['Calm planning', 'Clear records', 'Kind speech'],
            upay: 'Simple remedies', bestMonths: 'Good months', ask: 'Which is your rashi?',
            note: '* Based on astrological belief · results are not guaranteed',
        },
    };

    const api = { YEAR: 2027 };
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const lerp = (a, b, k) => a + (b - a) * k;
    const easeOut = p => 1 - Math.pow(1 - clamp(p), 3);
    const easeBack = p => { if (p <= 0) return 0; const x = clamp(p) - 1; return 1 + 2.7 * x * x * x + 1.7 * x * x; };
    const rgba = (hex, a) => { const n = parseInt(hex.slice(1), 16); return `rgba(${n >> 16 & 255},${n >> 8 & 255},${n & 255},${a})`; };

    const SCENE_TITLES = {
        hindi: {
            calendar_grid: '12 महीनों का स्कोरकार्ड', best_months: '3 सबसे शुभ महीने', alert_months: '2 सावधान महीने', year_tip: '2027 गोल्डन नियम',
            alert_focus: 'मुख्य सावधानी समय', mistake_watch: 'इस गलती से बचें', turning_point: 'राहत और मोड़', deity_upay: 'सरल वैदिक उपाय',
            lucky_rudraksha: 'शुभ रुद्राक्ष', lucky_mantra: 'दैनिक शुभ मंत्र', lucky_day_color: 'शुभ दिन · रंग · अंक', lucky_blessing: 'देव आशीर्वाद',
        },
        gujarati: {
            calendar_grid: '12 મહિનાનું સ્કોરકાર્ડ', best_months: '3 સૌથી શુભ મહિના', alert_months: '2 સાવધાન મહિના', year_tip: '2027 ગોલ્ડન નિયમ',
            alert_focus: 'મુખ્ય સાવચેતી સમય', mistake_watch: 'આ ભૂલ ટાળો', turning_point: 'રાહત અને વળાંક', deity_upay: 'સરળ વૈદિક ઉપાય',
            lucky_rudraksha: 'શુભ રુદ્રાક્ષ', lucky_mantra: 'રોજિંદો શુભ મંત્ર', lucky_day_color: 'શુભ વાર · રંગ · અંક', lucky_blessing: 'દેવ આશીર્વાદ',
        },
        english: {
            calendar_grid: '12-Month Scorecard', best_months: 'Top 3 Golden Months', alert_months: '2 Careful Months', year_tip: '2027 Golden Rule',
            alert_focus: 'Caution Window', mistake_watch: 'Avoid This Mistake', turning_point: 'Turning Point', deity_upay: 'Simple Remedy',
            lucky_rudraksha: 'Aligned Rudraksha', lucky_mantra: 'Sacred Mantra', lucky_day_color: 'Lucky Day · Color · No.', lucky_blessing: 'Divine Blessing',
        },
    };
    const SCENE_EMOJIS = {
        calendar_grid: '📅', best_months: '🏆', alert_months: '🛡️', year_tip: '💡',
        alert_focus: '⚠️', mistake_watch: '🚫', turning_point: '🌅', deity_upay: '🙏',
        lucky_rudraksha: '📿', lucky_mantra: '🕉️', lucky_day_color: '💎', lucky_blessing: '🪷',
    };

    const pOf = (it, key, fallback = null) => (it && it[key] !== undefined ? it[key] : (it?.plan && it.plan[key] !== undefined ? it.plan[key] : fallback));

    function seriesOf(it) {
        const s = pOf(it, 'series', 'months');
        return (s === 'months' || s === 'warning' || s === 'lucky') ? s : 'months';
    }

    function langOf(it) {
        const l = String(pOf(it, 'lang', 'hindi')).toLowerCase();
        return COPY[l] ? l : 'hindi';
    }

    function themeOf(it) {
        const shift = it?._theme ?? ((Number(it?.rashi_idx || 0) + (seriesOf(it) === 'warning' ? 1 : seriesOf(it) === 'lucky' ? 2 : 0)) % THEMES.length);
        return THEMES[((shift % THEMES.length) + THEMES.length) % THEMES.length];
    }

    function Lx(it) { return COPY[langOf(it)]; }

    function segments(it) {
        return [it.intro, ...(it.scenes || []).map(s => s?.line ?? s), it.outro]
            .map(s => K.str(s).trim() || '…');
    }

    function sceneTitle(s, lang) {
        const l = String(lang || 'hindi').toLowerCase();
        const map = SCENE_TITLES[l] || SCENE_TITLES.hindi;
        const kind = typeof s === 'object' ? (s?.kind || s?.id) : String(s || '');
        return map[kind] || kind || 'Scene';
    }

    function sceneEmoji(s) {
        const kind = typeof s === 'object' ? (s?.kind || s?.id) : String(s || '');
        return SCENE_EMOJIS[kind] || '✨';
    }

    function estimateTiming(segs) {
        const starts = [];
        let t = 0;
        segs.forEach(s => { starts.push(t); t += Math.max(3.4, String(s || '').length / 13 + 0.7); });
        return { seconds: t, starts };
    }

    function prep(ctx, canvas) {
        const s = canvas.width / W;
        ctx.setTransform(s, 0, 0, s, 0, 0);
        ctx.globalAlpha = 1; ctx.shadowBlur = 0; ctx.shadowColor = 'transparent';
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    }

    // ---------- Chhote hisse ----------
    function rrect(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.roundRect(x, y, w, h, Math.min(r, w / 2, h / 2)); }

    /** Ek line, (x, y) par — size jagah ke hisaab se chhota hota hai. */
    function text(ctx, str, x, y, { size, color, maxW = 840, min = 28, align = 'center', weight = 'bold' }) {
        ctx.textAlign = align; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, str, maxW, size, min, weight);
        ctx.fillStyle = color;
        ctx.fillText(str, x, y);
    }

    function emoji(ctx, ch, x, y, size) {
        ctx.save();
        ctx.fillStyle = '#000';            // adha-paardarshi fillStyle par emoji bhi dhundhla banta hai
        ctx.font = `${size}px ${EMOJI}`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(ch, x, y);
        ctx.restore();
    }

    /** Naam jaisa bada text: gradient + halki parchhai. */
    function titleText(ctx, th, str, x, y, size, maxW = 900, min = 44) {
        ctx.save();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        const s = K.fitOneLine(ctx, str, maxW, size, min);
        const g = ctx.createLinearGradient(0, y - s * 0.6, 0, y + s * 0.5);
        g.addColorStop(0, th.title[0]); g.addColorStop(1, th.title[1]);
        if (th.dark) { ctx.shadowColor = 'rgba(0,0,0,0.55)'; ctx.shadowBlur = 16; ctx.shadowOffsetY = 4; }
        ctx.fillStyle = g;
        ctx.fillText(str, x, y);
        ctx.restore();
    }

    /** Gol patti. Lambi line do line me toot jaati hai (dab kar chipakti nahi). */
    function chip(ctx, str, cx, cy, { bg, fg, border = null, size = 42, maxW = LOW_W, maxH = 110, scale = 1 }) {
        if (!str || scale <= 0.01) return;
        ctx.save();
        ctx.translate(cx, cy); ctx.scale(scale, scale);
        const r = K.fit(ctx, str, { maxW: maxW - 72, maxH, size, minSize: 30, lineHeight: 1.3 });
        const w = Math.max(...r.lines.map(l => ctx.measureText(l).width)) + 72;
        const h = r.lines.length * r.lh + 22;
        rrect(ctx, -w / 2, -h / 2, w, h, 44);
        ctx.shadowColor = 'rgba(0,0,0,0.28)'; ctx.shadowBlur = 16; ctx.shadowOffsetY = 5;
        ctx.fillStyle = bg; ctx.fill();
        ctx.shadowColor = 'transparent';
        if (border) { ctx.strokeStyle = border; ctx.lineWidth = 3; ctx.stroke(); }
        ctx.fillStyle = fg; ctx.textAlign = 'center';
        K.drawLines(ctx, r.lines, 0, 3, r.lh);
        ctx.restore();
    }

    function panel(ctx, th, x, y, w, h, border = th.gold) {
        ctx.save();
        rrect(ctx, x, y, w, h, 28);
        ctx.shadowColor = 'rgba(0,0,0,0.3)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 8;
        ctx.fillStyle = th.panel; ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = border; ctx.lineWidth = 4; ctx.stroke();
        ctx.restore();
    }

    function star(ctx, x, y, r, color) {
        ctx.beginPath();
        for (let k = 0; k < 10; k++) {
            const a = -Math.PI / 2 + k * Math.PI / 5, q = k % 2 ? r * 0.45 : r;
            ctx.lineTo(x + Math.cos(a) * q, y + Math.sin(a) * q);
        }
        ctx.closePath(); ctx.fillStyle = color; ctx.fill();
    }

    function lotus(ctx, x, y, r, color, core = '#ffe08a') {
        ctx.save(); ctx.translate(x, y);
        for (const len of [1, 0.68]) {
            for (let k = 0; k < 8; k++) {
                ctx.save(); ctx.rotate((k + (len < 1 ? 0.5 : 0)) * TAU / 8);
                ctx.fillStyle = color;
                ctx.beginPath(); ctx.moveTo(0, 0);
                ctx.quadraticCurveTo(r * 0.48 * len, -r * 0.55 * len, 0, -r * len);
                ctx.quadraticCurveTo(-r * 0.48 * len, -r * 0.55 * len, 0, 0);
                ctx.fill();
                if (len === 1) { ctx.fillStyle = 'rgba(0,0,0,0.12)'; ctx.fill(); }
                ctx.strokeStyle = 'rgba(0,0,0,0.22)'; ctx.lineWidth = 2; ctx.stroke();
                ctx.restore();
            }
        }
        ctx.fillStyle = core; ctx.beginPath(); ctx.arc(0, 0, r * 0.2, 0, TAU); ctx.fill();
        ctx.restore();
    }

    // ---------- Manch: background + mehraab + toran + diye ----------
    function archPath(ctx, inset = 0) {
        const { x0, x1, top, spring, base } = ARCH;
        const rx = (x1 - x0) / 2 - inset, ry = spring - top - inset, N = 10;
        const pt = k => { const a = Math.PI - (k / N) * Math.PI; return [CX + Math.cos(a) * rx, spring - Math.sin(a) * ry]; };
        ctx.beginPath();
        ctx.moveTo(x0 + inset, base - inset);
        ctx.lineTo(x0 + inset, spring);
        for (let k = 1; k <= N; k++) {              // phool-patti wali (cusped) mehraab
            const a = pt(k - 1), b = pt(k), mx = (a[0] + b[0]) / 2, my = (a[1] + b[1]) / 2;
            const d = Math.hypot(mx - CX, my - spring - 80) || 1;
            ctx.quadraticCurveTo(mx + (mx - CX) / d * 34, my + (my - spring - 80) / d * 34, b[0], b[1]);
        }
        ctx.lineTo(x1 - inset, base - inset);
        ctx.closePath();
    }

    function mandala(ctx, x, y, r, n, color, alpha, rot) {
        ctx.save();
        ctx.translate(x, y); ctx.rotate(rot);
        ctx.globalAlpha *= alpha; ctx.strokeStyle = color; ctx.lineWidth = 3;
        const q = r * 0.28, petals = new Path2D();
        [1, 0.72, 0.44].forEach((k, ring) => {
            const R = r * k;
            petals.moveTo(R - q, 0); petals.arc(0, 0, R - q, 0, TAU);
            for (let i = 0; i < n; i++) {
                const a = (i + ring / 2) * TAU / n, half = Math.PI / n;
                const p = (rad, ang) => [Math.cos(ang) * rad, Math.sin(ang) * rad];
                petals.moveTo(...p(R - q, a - half));
                petals.quadraticCurveTo(...p(R - q * 0.3, a - half), ...p(R, a));
                petals.quadraticCurveTo(...p(R - q * 0.3, a + half), ...p(R - q, a + half));
                const d = p(R - q * 0.55, a);
                petals.moveTo(d[0] + 5, d[1]); petals.arc(d[0], d[1], 5, 0, TAU);
            }
        });
        ctx.stroke(petals);
        ctx.restore();
    }

    function marigold(ctx, x, y, r, c) {
        ctx.fillStyle = c[0];
        for (let k = 0; k < 8; k++) { const a = k * TAU / 8; ctx.beginPath(); ctx.arc(x + Math.cos(a) * r * 0.6, y + Math.sin(a) * r * 0.6, r * 0.48, 0, TAU); ctx.fill(); }
        ctx.fillStyle = c[1]; ctx.beginPath(); ctx.arc(x, y, r * 0.5, 0, TAU); ctx.fill();
    }

    function paintStatic(ctx, th, cover) {
        let g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, th.bg[0]); g.addColorStop(0.42, th.bg[1]); g.addColorStop(1, th.bg[2]);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

        // Deewar par halke buti (block print)
        ctx.save(); ctx.globalAlpha = th.dark ? 0.05 : 0.1;
        for (let r = 0; r < 15; r++) for (let c = 0; c < 8; c++) lotus(ctx, c * 154 + (r % 2) * 77, r * 134 + 20, 30, th.gold, th.gold);
        ctx.restore();

        // Neeche aadha mandala + kamal
        mandala(ctx, CX, 1910, 400, 16, th.gold, th.dark ? 0.4 : 0.55, 0);
        lotus(ctx, CX, 1900, 170, '#ea6f9f');

        // Upar gende ka toran
        const marks = [['#ff8a14', '#ffb347'], ['#f2b705', '#ffe27a']];
        for (let s = 0; s < 4; s++) {
            for (let k = 0; k <= 12; k++) {
                const u = k / 12;
                marigold(ctx, (s + u) * 270, 22 + Math.sin(u * Math.PI) * 66, 17, marks[k % 2]);
            }
        }
        for (let s = 0; s <= 4; s++) {
            const x = s * 270;
            ctx.fillStyle = '#2f8f46';
            [-0.45, 0, 0.45].forEach(q => { ctx.save(); ctx.translate(x, 30); ctx.rotate(q); ctx.beginPath(); ctx.ellipse(0, 46, 13, 44, 0, 0, TAU); ctx.fill(); ctx.restore(); });
            marigold(ctx, x, 32, 26, marks[0]);
        }

        if (cover) return;
        // Mehraab: andar ka rang, dohri sunehri kinari
        g = ctx.createRadialGradient(CX, 690, 60, CX, 720, 620);
        g.addColorStop(0, th.stage[0]); g.addColorStop(1, th.stage[1]);
        ctx.save();
        archPath(ctx); ctx.shadowColor = 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 40; ctx.fillStyle = g; ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = th.gold; ctx.lineWidth = 7; ctx.stroke();
        archPath(ctx, 17); ctx.globalAlpha = 0.55; ctx.lineWidth = 2.5; ctx.stroke();
        ctx.restore();
    }

    // Sthir hissa ek hi baar banta hai — har frame par sirf drawImage
    const cache = new Map();
    function backdrop(ctx, it, th, t, cover = false) {
        const w = ctx.canvas.width, key = [THEMES.indexOf(th), cover ? 1 : 0, w].join('-');
        let c = cache.get(key);
        if (!c) {
            c = document.createElement('canvas'); c.width = w; c.height = Math.round(w * H / W);
            const x = c.getContext('2d'); x.scale(w / W, w / W);
            paintStatic(x, th, cover);
            if (cache.size >= 8) cache.delete(cache.keys().next().value);
            cache.set(key, c);
        }
        ctx.drawImage(c, 0, 0, W, H);

        ctx.save();
        if (!cover) { archPath(ctx, 20); ctx.clip(); }
        mandala(ctx, CX, cover ? 790 : 690, cover ? 500 : 430, 12 + ((+it.rashi_idx || 0) % 3) * 4, th.gold, th.dark ? 0.2 : 0.28, t * 0.06);
        ctx.restore();

        [130, 320, 760, 950].forEach((x, i) => diya(ctx, x, 1650 + (i % 3 ? 70 : 0), 1, t + i * 1.7));

        for (let i = 0; i < 12; i++) {       // girti pankhudiyan
            const y = ((i * 271 + t * (55 + (i % 4) * 18)) % (H + 80)) - 40;
            const x = (i * 197 + 60 + Math.sin(t * 0.9 + i) * 38) % W;
            ctx.save(); ctx.translate(x, y); ctx.rotate(t * 0.8 + i);
            ctx.globalAlpha *= 0.5; ctx.fillStyle = i % 3 ? '#ffb02e' : '#f47fa8';
            ctx.beginPath(); ctx.ellipse(0, 0, 11, 6, 0, 0, TAU); ctx.fill();
            ctx.restore();
        }
    }

    function diya(ctx, x, y, s, t) {
        ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
        const f = 1 + 0.1 * Math.sin(t * 9) + 0.05 * Math.sin(t * 23);
        const g = ctx.createRadialGradient(0, -50, 4, 0, -50, 120);
        g.addColorStop(0, 'rgba(255,200,90,0.5)'); g.addColorStop(1, 'rgba(255,170,50,0)');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, -50, 120, 0, TAU); ctx.fill();
        for (const [c, k] of [['#ff9416', 1], ['#fff0a8', 0.55]]) {
            const tip = -12 - 66 * f * k;
            ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(0, tip);
            ctx.quadraticCurveTo(30 * k, -24, 0, -10); ctx.quadraticCurveTo(-30 * k, -24, 0, tip); ctx.fill();
        }
        ctx.fillStyle = '#b4532a'; ctx.beginPath(); ctx.moveTo(-58, -12); ctx.quadraticCurveTo(0, 62, 58, -12); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#e9b44c'; ctx.beginPath(); ctx.ellipse(0, -12, 58, 9, 0, 0, TAU); ctx.fill();
        ctx.restore();
    }

    const metal = (ctx, r) => {
        const g = ctx.createLinearGradient(-r, -r, r, r);
        g.addColorStop(0, '#fff0b8'); g.addColorStop(0.45, '#d99a2b'); g.addColorStop(0.6, '#f9d978'); g.addColorStop(1, '#a8660f');
        return g;
    };

    /** Rashi ka sikka: sunehri kangoore + chinh. */
    function medallion(ctx, it, th, cx, cy, r, t) {
        if (r <= 1) return;
        ctx.save(); ctx.translate(cx, cy);
        ctx.save(); ctx.rotate(t * 0.12); ctx.fillStyle = th.gold;
        for (let k = 0; k < 28; k++) { const a = k * TAU / 28; ctx.beginPath(); ctx.arc(Math.cos(a) * r * 1.06, Math.sin(a) * r * 1.06, r * 0.085, 0, TAU); ctx.fill(); }
        ctx.restore();
        ctx.shadowColor = 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 34;
        ctx.fillStyle = metal(ctx, r); ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.fill();
        ctx.shadowColor = 'transparent';
        const g = ctx.createRadialGradient(0, -r * 0.3, r * 0.1, 0, 0, r * 0.85);
        g.addColorStop(0, th.dark ? th.bg[1] : '#b3261e'); g.addColorStop(1, th.dark ? th.bg[0] : '#6d0f1b');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, r * 0.84, 0, TAU); ctx.fill();
        ctx.fillStyle = '#ffe9a8'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = `${Math.round(r * 1.05)}px "Segoe UI Symbol", "Noto Sans Symbols 2", serif`;
        ctx.fillText(glyphOf(it), 0, r * 0.06);
        ctx.restore();
    }

    function header(ctx, it, th, C) {
        text(ctx, C.tag, CX, 195, { size: 38, color: th.sub, maxW: 640 });
        const half = ctx.measureText(C.tag).width / 2 + 24;
        ctx.save(); ctx.strokeStyle = ctx.fillStyle = th.gold; ctx.lineWidth = 3;
        [-1, 1].forEach(d => {
            ctx.beginPath(); ctx.moveTo(CX + d * half, 195); ctx.lineTo(CX + d * (half + 90), 195); ctx.stroke();
            ctx.save(); ctx.translate(CX + d * (half + 102), 195); ctx.rotate(Math.PI / 4); ctx.fillRect(-7, -7, 14, 14); ctx.restore();
        });
        ctx.restore();
        titleText(ctx, th, Lx(it).rashi(pOf(it, 'name', '')), CX, 276, 84);
    }

    const toneOf = (th, kind) => (kind === 'best' ? th.good : kind === 'alert' ? th.warn : null);

    // ---------- Series 1: mahine ----------
    /** 12 mahino ke dabbe. Score 1–5 bindu me — barabar score wale mahine barabar hi dikhte hain. */
    function drawMonthsGrid(ctx, it, th, e) {
        const cw = 262, ch = 124, gap = 14, x0 = CX - (cw * 3 + gap * 2) / 2, y0 = 478;
        (pOf(it, 'months_grid', []) || []).forEach((m, i) => {
            const a = easeBack((e - 0.15 - i * 0.07) / 0.45);
            if (a <= 0.01) return;
            const k = toneOf(th, m.kind), s = k ? a * (1 + 0.015 * Math.sin(e * 4 + i)) : a;
            ctx.save();
            ctx.translate(x0 + (i % 3) * (cw + gap) + cw / 2, y0 + Math.floor(i / 3) * (ch + gap) + ch / 2); ctx.scale(s, s);
            rrect(ctx, -cw / 2, -ch / 2, cw, ch, 22);
            ctx.fillStyle = k || th.panel; ctx.fill();
            ctx.strokeStyle = k ? '#ffe6a0' : rgba(th.gold, 0.6); ctx.lineWidth = k ? 4 : 2.5; ctx.stroke();
            text(ctx, m.short, -cw / 2 + 24, -18, { size: 44, color: k ? '#ffffff' : th.ink, align: 'left', maxW: cw - 100 });
            if (m.kind === 'best') star(ctx, cw / 2 - 42, -18, 24, '#ffe27a');
            if (m.kind === 'alert') text(ctx, '!', cw / 2 - 42, -16, { size: 52, color: '#ffe27a' });
            const lvl = clamp(Math.round((m.pct - 42) / 54 * 4) + 1, 1, 5);
            for (let d = 0; d < 5; d++) {
                ctx.beginPath(); ctx.arc(-cw / 2 + 34 + d * 30, 32, 9, 0, TAU);
                ctx.fillStyle = d < lvl ? (k ? '#ffffff' : th.gold) : (k ? 'rgba(255,255,255,0.28)' : rgba(th.gold, 0.22)); ctx.fill();
            }
            ctx.restore();
        });
    }

    /** Dori se latke calendar ke panne. */
    function drawMonthPages(ctx, it, th, e, mode) {
        const L = Lx(it), color = toneOf(th, mode);
        const list = (pOf(it, 'months_grid', []) || []).filter(m => m.kind === mode);
        const n = Math.max(1, list.length), cw = n > 2 ? 254 : 330, ch = 400, gap = n > 2 ? 20 : 50;
        ctx.save();
        archPath(ctx, 20); ctx.clip();
        list.forEach((m, i) => {
            const a = easeBack((e - 0.15 - i * 0.22) / 0.6);
            if (a <= 0.01) return;
            const drop = (n > 2 && i === 1 ? 190 : 160);
            ctx.save();
            ctx.translate(CX + (i - (n - 1) / 2) * (cw + gap), 370); ctx.rotate(Math.sin(e * 1.5 + i * 0.9) * 0.016);
            ctx.translate(0, drop - (1 - a) * 640);
            ctx.strokeStyle = th.gold; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.moveTo(-cw * 0.3, 18); ctx.lineTo(0, -drop - 30); ctx.lineTo(cw * 0.3, 18); ctx.stroke();
            ctx.save();
            rrect(ctx, -cw / 2, 0, cw, ch, 24);
            ctx.shadowColor = 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 26; ctx.shadowOffsetY = 10;
            ctx.fillStyle = '#fffaf0'; ctx.fill(); ctx.shadowColor = 'transparent'; ctx.clip();
            ctx.fillStyle = color; ctx.fillRect(-cw / 2, 0, cw, 104);
            ctx.restore();
            rrect(ctx, -cw / 2, 0, cw, ch, 24); ctx.strokeStyle = th.gold; ctx.lineWidth = 4; ctx.stroke();
            [-0.3, 0.3].forEach(q => { ctx.fillStyle = '#ffe6a0'; ctx.beginPath(); ctx.arc(cw * q, 18, 8, 0, TAU); ctx.fill(); });
            text(ctx, String(api.YEAR), 0, 60, { size: 52, color: '#ffffff' });
            if (mode === 'best') lotus(ctx, 0, 192, 66, '#ef7fa9'); else shield(ctx, 0, 194, 0.42, color);
            text(ctx, m.name, 0, 304, { size: 62, color: '#45160c', maxW: cw - 28, min: 32 });
            text(ctx, mode === 'best' ? L.best : L.alert, 0, 362, { size: 36, color, maxW: cw - 40 });
            ctx.restore();
        });
        ctx.restore();
    }

    // ---------- Series 2: savdhani ----------
    function shield(ctx, x, y, s, color, mark = '!') {
        if (s <= 0.01) return;
        ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
        const path = k => {
            ctx.beginPath(); ctx.moveTo(0, -165 * k);
            ctx.quadraticCurveTo(70 * k, -112 * k, 140 * k, -112 * k); ctx.quadraticCurveTo(150 * k, 80 * k, 0, 170 * k);
            ctx.quadraticCurveTo(-150 * k, 80 * k, -140 * k, -112 * k); ctx.quadraticCurveTo(-70 * k, -112 * k, 0, -165 * k); ctx.closePath();
        };
        ctx.shadowColor = 'rgba(0,0,0,0.4)'; ctx.shadowBlur = 24;
        path(1); ctx.fillStyle = metal(ctx, 160); ctx.fill(); ctx.shadowColor = 'transparent';
        path(0.86); ctx.fillStyle = color; ctx.fill();
        ctx.save(); path(0.86); ctx.clip(); ctx.fillStyle = 'rgba(255,255,255,0.14)'; ctx.fillRect(-150, -170, 150, 360); ctx.restore();
        if (mark) text(ctx, mark, 0, 2, { size: 170, color: '#fff6dc' });
        ctx.restore();
    }

    function drawWarning(ctx, it, th, e) {
        const note = K.str(pOf(it, 'shani_note', '')).trim(), cy = note ? 575 : 630;
        ctx.save(); archPath(ctx, 20); ctx.clip();
        for (let k = 0; k < 3; k++) {
            const u = (e * 0.35 + k / 3) % 1;
            ctx.save(); ctx.globalAlpha *= (1 - u) * 0.6; ctx.strokeStyle = th.warnSoft; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(CX, cy, 120 + u * 190, 0, TAU); ctx.stroke(); ctx.restore();
        }
        ctx.restore();
        shield(ctx, CX, cy, (note ? 0.88 : 1.05) * easeBack(e / 0.6) * (1 + 0.02 * Math.sin(e * 3)), th.warn);
        chip(ctx, pOf(it, 'alert_months', ''), CX, note ? 800 : 900, { bg: '#fffaf0', fg: '#8f1d16', border: th.gold, size: 58, scale: easeBack((e - 0.5) / 0.45) });
        if (note) {
            ctx.save(); ctx.globalAlpha *= easeOut((e - 0.9) / 0.5); ctx.fillStyle = th.ink; ctx.textAlign = 'center';
            // Do charan ho to har ek nayi line se — jitna bada aa sake utna bada
            const parts = note.split(' · ');
            let s = 42, lines;
            do { s -= 2; ctx.font = K.font(s); lines = parts.flatMap(p => K.wrapLines(ctx, p, 800)); } while (s > 28 && lines.length * s * 1.25 > 172);
            K.drawLines(ctx, lines, CX, 945, s * 1.25);
            ctx.restore();
        }
    }

    function drawMistake(ctx, L, th, e) {
        [[L.avoidTag, L.avoidList, th.warn, false], [L.keepTag, L.keepList, th.good, true]].forEach(([tag, list, color, ok], row) => {
            const a = easeOut((e - 0.15 - row * 0.5) / 0.5), w = 404, h = 510, x = row ? CX + 8 : CX - w - 8, y = 488;
            ctx.save(); ctx.globalAlpha *= a; ctx.translate((row ? 1 : -1) * (1 - a) * 40, 0);
            panel(ctx, th, x, y, w, h, color);
            ctx.save(); rrect(ctx, x, y, w, h, 28); ctx.clip(); ctx.fillStyle = color; ctx.fillRect(x, y, w, 104); ctx.restore();
            text(ctx, tag, x + w / 2, y + 54, { size: 50, color: '#ffffff', maxW: w - 40 });
            list.forEach((line, i) => {
                const b = easeBack((e - 0.5 - row * 0.5 - i * 0.18) / 0.35), ly = y + 180 + i * 126;
                if (b <= 0.01) return;
                ctx.save(); ctx.translate(x + 50, ly); ctx.scale(b, b);
                ctx.fillStyle = color; ctx.beginPath(); ctx.arc(0, 0, 27, 0, TAU); ctx.fill();
                ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 6; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.beginPath();
                if (ok) { ctx.moveTo(-11, 1); ctx.lineTo(-3, 10); ctx.lineTo(12, -9); } else { ctx.moveTo(-9, -9); ctx.lineTo(9, 9); ctx.moveTo(9, -9); ctx.lineTo(-9, 9); }
                ctx.stroke(); ctx.restore();
                ctx.save(); ctx.globalAlpha *= clamp(b); ctx.fillStyle = th.ink; ctx.textAlign = 'left';
                K.fitDraw(ctx, line, x + 92, ly, { maxW: w - 108, maxH: 116, size: 44, minSize: 30, lineHeight: 1.22 });
                ctx.restore();
            });
            ctx.restore();
        });
    }

    /** Mehraab ki khidki se suryoday. */
    function drawSunrise(ctx, it, th, e) {
        const up = easeOut(e / 2.4), sy = 900 - up * 230;
        ctx.save();
        archPath(ctx, 20); ctx.clip();
        let g = ctx.createLinearGradient(0, 360, 0, 960);
        g.addColorStop(0, '#2b3f8f'); g.addColorStop(0.45, '#d9668a'); g.addColorStop(0.75, '#ff9d4d'); g.addColorStop(1, '#ffe08a');
        ctx.fillStyle = g; ctx.fillRect(0, 300, W, 760);
        ctx.save(); ctx.translate(CX, sy); ctx.rotate(e * 0.08);
        ctx.fillStyle = `rgba(255,240,180,${0.2 * up})`;
        for (let k = 0; k < 16; k++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-52, -720); ctx.lineTo(52, -720); ctx.fill(); }
        ctx.restore();
        g = ctx.createRadialGradient(CX, sy, 30, CX, sy, 270);
        g.addColorStop(0, 'rgba(255,250,210,0.95)'); g.addColorStop(1, 'rgba(255,210,110,0)');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(CX, sy, 270, 0, TAU); ctx.fill();
        ctx.fillStyle = '#fff3b0'; ctx.beginPath(); ctx.arc(CX, sy, 108, 0, TAU); ctx.fill();
        // Pahaad + mandir ke shikhar
        [['#8c3f6b', 850, 46, 0.006], ['#5b2757', 905, 38, 0.009]].forEach(([c, y, amp, f], i) => {
            ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(0, 1060);
            for (let x = 0; x <= W; x += 20) ctx.lineTo(x, y + Math.sin(x * f + i * 2) * amp);
            ctx.lineTo(W, 1060); ctx.fill();
        });
        ctx.fillStyle = '#33173f';
        ctx.beginPath(); ctx.moveTo(0, 1060); ctx.quadraticCurveTo(260, 890, 560, 960); ctx.quadraticCurveTo(820, 1010, W, 940); ctx.lineTo(W, 1060); ctx.fill();
        [[270, 1], [200, 0.65], [340, 0.65]].forEach(([x, s]) => {
            const b = 955;
            ctx.beginPath(); ctx.moveTo(x - 46 * s, b); ctx.lineTo(x - 46 * s, b - 90 * s);
            ctx.quadraticCurveTo(x - 34 * s, b - 200 * s, x, b - 235 * s); ctx.quadraticCurveTo(x + 34 * s, b - 200 * s, x + 46 * s, b - 90 * s);
            ctx.lineTo(x + 46 * s, b); ctx.fill(); ctx.fillRect(x - 2, b - 275 * s, 4, 45 * s);
        });
        ctx.fillStyle = '#ff8a1f'; ctx.beginPath(); ctx.moveTo(272, 680); ctx.lineTo(318 + Math.sin(e * 5) * 4, 692); ctx.lineTo(272, 706); ctx.fill();
        ctx.strokeStyle = '#3a1c46'; ctx.lineWidth = 5; ctx.lineCap = 'round';
        for (let b = 0; b < 4; b++) {
            const x = 660 + b * 62 + e * 9, y = 520 + (b % 2) * 44, f = Math.sin(e * 6 + b) * 8;
            ctx.beginPath(); ctx.moveTo(x - 22, y - f); ctx.quadraticCurveTo(x - 8, y - 12, x, y); ctx.quadraticCurveTo(x + 8, y - 12, x + 22, y - f); ctx.stroke();
        }
        ctx.restore();
        chip(ctx, pOf(it, 'best_months', ''), CX, 976, { bg: '#fffaf0', fg: '#14603c', border: th.gold, size: 52, scale: easeBack((e - 0.8) / 0.45) });
    }

    // ---------- Series 3: lucky kit ----------
    function bead(ctx, x, y, r) {
        const g = ctx.createRadialGradient(x - r * 0.3, y - r * 0.35, r * 0.1, x, y, r);
        g.addColorStop(0, '#e0985a'); g.addColorStop(0.5, '#9a4d1f'); g.addColorStop(1, '#4e200a');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
    }

    function rudraksha(ctx, x, y, r, mukhi) {
        if (r <= 1) return;
        ctx.save(); ctx.translate(x, y);
        const g = ctx.createRadialGradient(-r * 0.3, -r * 0.35, r * 0.08, 0, 0, r * 1.08);
        g.addColorStop(0, '#e09a56'); g.addColorStop(0.45, '#9a4d1d'); g.addColorStop(1, '#3d1806');
        ctx.beginPath();                      // khurdura kinara
        for (let k = 0; k <= 120; k++) { const a = k / 120 * TAU, q = r * (1 + 0.022 * Math.sin(a * 17) + 0.016 * Math.sin(a * 31)); ctx.lineTo(Math.cos(a) * q, Math.sin(a) * q); }
        ctx.closePath(); ctx.shadowColor = 'rgba(0,0,0,0.5)'; ctx.shadowBlur = 30; ctx.fillStyle = g; ctx.fill(); ctx.shadowColor = 'transparent';
        ctx.clip();
        for (let b = 0; b < 130; b++) {       // daane
            const a = b * 2.39996, d = Math.sqrt(b / 130) * r * 0.98, px = Math.cos(a) * d, py = Math.sin(a) * d, s = r * 0.07 * (1.15 - d / r * 0.45);
            ctx.fillStyle = 'rgba(50,18,4,0.5)'; ctx.beginPath(); ctx.arc(px + 2, py + 3, s, 0, TAU); ctx.fill();
            ctx.fillStyle = 'rgba(232,160,96,0.42)'; ctx.beginPath(); ctx.arc(px - 1, py - 2, s * 0.72, 0, TAU); ctx.fill();
        }
        for (let m = 0; m < mukhi; m++) {     // mukh = upar se neeche ki dhaariyan
            const off = mukhi === 1 ? 0 : ((m + 0.5) / mukhi * 2 - 1) * r * 1.75;
            [['#260d02', r * 0.075, 0], ['rgba(255,205,140,0.6)', r * 0.022, r * 0.05]].forEach(([c, w, dx]) => {
                ctx.strokeStyle = c; ctx.lineWidth = w; ctx.beginPath(); ctx.moveTo(dx, -r); ctx.quadraticCurveTo(off + dx, 0, dx, r); ctx.stroke();
            });
        }
        ctx.restore();
    }

    const mukhiOf = it => clamp(Number(pOf(it, 'kit', {})?.mukhi || 5), 1, 7);

    function drawRudraksha(ctx, it, th, e) {
        const mukhi = mukhiOf(it), cy = 690;
        ctx.save();
        archPath(ctx, 20); ctx.clip();
        const glow = ctx.createRadialGradient(CX, cy, 60, CX, cy, 330);
        glow.addColorStop(0, 'rgba(255,205,100,0.5)'); glow.addColorStop(1, 'rgba(255,190,80,0)');
        ctx.fillStyle = glow; ctx.fillRect(100, 340, 880, 700);
        ctx.translate(CX, 340); ctx.rotate(Math.sin(e * 1.6) * 0.025); ctx.translate(-CX, -340);
        // Dono taraf mala, beech me bada daana
        for (let k = 0; k <= 10; k++) [-1, 1].forEach(d => {
            const u = k / 10, q = 1 - u;
            bead(ctx, CX + d * (q * q * 360 + 2 * q * u * 330 + u * u * 34), q * q * 370 + 2 * q * u * 500 + u * u * 520, 21);
        });
        ctx.fillStyle = '#e9b44c'; rrect(ctx, CX - 40, cy - 166, 80, 30, 12); ctx.fill();
        rudraksha(ctx, CX, cy, 148 * easeBack(e / 0.7), mukhi);
        ctx.fillStyle = '#e9b44c'; rrect(ctx, CX - 40, cy + 138, 80, 26, 12); ctx.fill();
        ctx.strokeStyle = '#d81f2a'; ctx.lineWidth = 5;
        for (let k = -4; k <= 4; k++) { ctx.beginPath(); ctx.moveTo(CX + k * 6, cy + 164); ctx.lineTo(CX + k * 9 + Math.sin(e * 2 + k) * 2, cy + 214); ctx.stroke(); }
        ctx.restore();
        chip(ctx, Lx(it).mukhi(mukhi), CX, 966, { bg: '#fffaf0', fg: '#6b2a0c', border: th.gold, size: 58, scale: easeBack((e - 0.5) / 0.45) });
    }

    function drawMantra(ctx, it, th, e) {
        const cy = 610, r = 186, n = 36;
        const g = ctx.createRadialGradient(CX, cy, 20, CX, cy, 240);
        g.addColorStop(0, 'rgba(255,210,110,0.55)'); g.addColorStop(1, 'rgba(255,190,80,0)');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(CX, cy, 240, 0, TAU); ctx.fill();
        for (let i = 0; i < n && i <= easeOut(e) * n; i++) {
            const a = i / n * TAU + e * 0.15;
            bead(ctx, CX + Math.cos(a) * r, cy + Math.sin(a) * r, i ? 16 : 25);
        }
        const s = 1 + 0.03 * Math.sin(e * 2.4);
        ctx.save(); ctx.translate(CX, cy); ctx.scale(s, s);
        titleText(ctx, th, langOf(it) === 'gujarati' ? 'ૐ' : 'ॐ', 0, 10, 190); ctx.restore();
        ctx.save(); ctx.globalAlpha *= easeOut((e - 0.4) / 0.6); ctx.fillStyle = th.ink; ctx.textAlign = 'center';
        K.fitDraw(ctx, pOf(it, 'kit', {})?.mantra || '', CX, 928, { maxW: 800, maxH: 180, size: 68, minSize: 40, lineHeight: 1.25 });
        ctx.restore();
    }

    const DAY_ICON = { surya: '🌞', chandra: '🌙', mangal: '🚩', budh: '🌿', guru: '🌼', shukra: '🌸', shani: '🪐' };
    function drawLucky(ctx, it, L, th, e) {
        const kit = pOf(it, 'kit', {}) || {}, w = 808, h = 170, x = CX - w / 2;
        [[L.dayLbl, kit.day], [L.colorLbl, kit.color], [L.numLbl, kit.num]].forEach(([lbl, val], i) => {
            const a = easeOut((e - 0.1 - i * 0.3) / 0.5), y = 478 + i * (h + 18);
            ctx.save(); ctx.globalAlpha *= a; ctx.translate(0, (1 - a) * 50);
            panel(ctx, th, x, y, w, h);
            const mx = x + 106, my = y + h / 2;
            ctx.save(); ctx.translate(mx, my); ctx.fillStyle = metal(ctx, 70); ctx.beginPath(); ctx.arc(0, 0, 70, 0, TAU); ctx.fill(); ctx.restore();
            ctx.fillStyle = th.dark ? th.bg[0] : '#6d0f1b'; ctx.beginPath(); ctx.arc(mx, my, 61, 0, TAU); ctx.fill();
            if (i === 0) emoji(ctx, DAY_ICON[kit.lord] || '🪔', mx, my + 5, 70);
            else if (i === 1) lotus(ctx, mx, my, 56, kit.color_hex || th.gold);
            else text(ctx, String(val ?? ''), mx, my + 5, { size: 90, color: '#ffe08a' });
            text(ctx, lbl, x + 212, y + 50, { size: 36, color: th.sub, align: 'left', maxW: w - 250 });
            text(ctx, K.str(val), x + 212, y + 112, { size: 62, color: th.ink, align: 'left', maxW: w - 250, min: 36 });
            ctx.restore();
        });
    }

    function drawDeity(ctx, it, th, e, t, label) {
        const key = pOf(it, 'kit', {})?.devta || 'ganesh', bottom = 905;
        ctx.save(); ctx.translate(CX, bottom); ctx.scale(1, 0.3); lotus(ctx, 0, 0, 235, '#ec7aa6'); ctx.restore();
        ctx.save(); archPath(ctx, 20); ctx.clip();
        const ok = window.ReelDeities?.draw(ctx, key, CX, bottom + 8, 520, { t, aura: true, float: true, alpha: easeOut(e / 0.5) });
        ctx.restore();
        if (!ok && !window.ReelDeities?.ready(key)) medallion(ctx, it, th, CX, 650, 170, t);
        diya(ctx, 215, 925, 0.95, t); diya(ctx, 865, 925, 0.95, t + 2);
        chip(ctx, label, CX, 985, { bg: '#fffaf0', fg: '#6b2a0c', border: th.gold, size: 48, scale: easeBack((e - 0.4) / 0.45) });
    }

    // ---------- Shuruaat / ant ----------
    function drawIntro(ctx, it, th, C, L, e, t) {
        medallion(ctx, it, th, CX, 615, 178, t);
        ctx.save(); ctx.globalAlpha *= easeOut((e - 0.2) / 0.5);
        text(ctx, C.head, CX, 872, { size: 62, color: th.ink, maxW: 820, min: 38 }); ctx.restore();
        if (pOf(it, 'rank')) chip(ctx, `🏆 ${L.rank(pOf(it, 'rank'))}`, CX, 970, { bg: '#fffaf0', fg: '#6b2a0c', border: th.gold, size: 46, scale: easeBack((e - 0.6) / 0.45) });
    }

    /** AI ke likhe do muft upay + shubh mahine. */
    function drawOutro(ctx, it, th, L, e) {
        const cards = ((it.upay_cards || []).length ? it.upay_cards : [{ day: '', text: K.str(it.upay) }])
            .filter(c => c && K.str(c.text).trim()).slice(0, 2);
        const w = 808, x = CX - w / 2;
        if (cards.length) text(ctx, L.upay, CX, 462, { size: 60, color: th.hi });
        cards.forEach((c, i) => {
            const a = easeOut((e - 0.2 - i * 0.35) / 0.5), y = 512 + i * 184;
            ctx.save(); ctx.globalAlpha *= a; ctx.translate(0, (1 - a) * 40);
            panel(ctx, th, x, y, w, 166);
            diya(ctx, x + 96, y + 108, 0.95, e + i);
            if (c.day) text(ctx, K.str(c.day), x + 190, y + 46, { size: 40, color: th.hi, align: 'left', maxW: w - 220 });
            ctx.fillStyle = th.ink; ctx.textAlign = 'left';
            K.fitDraw(ctx, K.str(c.text), x + 190, y + (c.day ? 110 : 83), { maxW: w - 215, maxH: c.day ? 92 : 140, size: 48, minSize: 30, lineHeight: 1.2 });
            ctx.restore();
        });
        // Upay likha na ho to mahine hi beech me
        const y = cards.length === 2 ? 914 : cards.length ? 820 : 660;
        ctx.save(); ctx.globalAlpha *= easeOut((e - 0.9) / 0.5);
        text(ctx, L.bestMonths, CX, y, { size: 36, color: th.sub });
        text(ctx, pOf(it, 'best_months', ''), CX, y + 62, { size: 58, color: th.ink, maxW: 820, min: 34 });
        ctx.restore();
    }

    // ---------- Cover (frame 0 = thumbnail, sab kuch turant dikhta hai) ----------
    /** 12 mahino ka chakra: shubh hare, savdhan laal. */
    function monthWheel(ctx, it, th, cx, cy, R) {
        const r0 = R * 0.6;
        (pOf(it, 'months_grid', []) || []).forEach((m, i) => {
            const a0 = i * TAU / 12 - Math.PI / 2 - TAU / 24, k = toneOf(th, m.kind), out = k ? R + 18 : R;
            ctx.beginPath(); ctx.arc(cx, cy, out, a0, a0 + TAU / 12); ctx.arc(cx, cy, r0, a0 + TAU / 12, a0, true); ctx.closePath();
            ctx.fillStyle = k || th.panel; ctx.fill(); ctx.strokeStyle = th.gold; ctx.lineWidth = 4; ctx.stroke();
            const a = a0 + TAU / 24, q = (out + r0) / 2;
            text(ctx, m.short, cx + Math.cos(a) * q, cy + Math.sin(a) * q, { size: 38, color: k ? '#ffffff' : th.ink, maxW: 104, min: 28 });
        });
    }

    function drawCover(ctx, it, t = 0) {
        const ser = seriesOf(it), th = themeOf(it), L = Lx(it), C = L[ser], kit = pOf(it, 'kit', {}) || {}, cy = 800;
        backdrop(ctx, it, th, t, true);
        text(ctx, C.tag, CX, 186, { size: 46, color: th.sub, maxW: 860 });
        titleText(ctx, th, L.rashi(pOf(it, 'name', '')), CX, 324, 144, 940, 80);
        text(ctx, C.head, CX, 442, { size: 64, color: th.ink, maxW: 920, min: 40 });

        if (ser === 'months') {
            monthWheel(ctx, it, th, CX, cy, 290);
            medallion(ctx, it, th, CX, cy, 140, t);
        } else if (ser === 'warning') {
            [1, 2, 3].forEach(k => {
                ctx.save(); ctx.globalAlpha *= 0.6 - k * 0.12; ctx.strokeStyle = th.warnSoft; ctx.lineWidth = 5;
                ctx.beginPath(); ctx.arc(CX, cy, 212 + k * 32 + Math.sin(t * 3) * 5, 0, TAU); ctx.stroke(); ctx.restore();
            });
            shield(ctx, CX, cy, 1.5, th.warn, '');
            medallion(ctx, it, th, CX, cy - 14, 126, t);
        } else {
            for (let i = 0; i < 44; i++) { const a = i / 44 * TAU + t * 0.1; bead(ctx, CX + Math.cos(a) * 290, cy + Math.sin(a) * 290, 18); }
            if (!window.ReelDeities?.draw(ctx, kit.devta || 'ganesh', CX, cy + 262, 510, { t, aura: true, float: true })) medallion(ctx, it, th, CX, cy, 170, t);
            rudraksha(ctx, 215, 1000, 96, mukhiOf(it));
            medallion(ctx, it, th, 865, 1000, 84, t);
        }

        const paper = { bg: '#fffaf0', border: th.gold, size: 50 };
        if (ser === 'months') chip(ctx, `⭐ ${pOf(it, 'best_months', '')}`, CX, 1192, { ...paper, fg: '#14603c' });
        else if (ser === 'warning') chip(ctx, `⚠️ ${pOf(it, 'alert_months', '')}`, CX, 1192, { ...paper, fg: '#8f1d16' });
        else chip(ctx, `${L.mukhi(mukhiOf(it))} · ${kit.day || ''}`, CX, 1192, { ...paper, fg: '#6b2a0c' });

        ctx.save(); ctx.textAlign = 'center'; ctx.fillStyle = th.hi;
        K.fitDraw(ctx, K.str(it.hook).trim() || C.hook, CX, 1358, { maxW: LOW_W, maxH: 200, size: 76, minSize: 42, lineHeight: 1.22 });
        ctx.restore();
    }

    // ---------- Subtitle + progress ----------
    function drawSubtitles(ctx, str, dur, e, th) {
        const x = CX - LOW_W / 2, y = 1165, h = 250;
        ctx.save();
        rrect(ctx, x, y, LOW_W, h, 30);
        ctx.fillStyle = th.dark ? '#0d0a18' : '#fffdf7'; ctx.fill();
        ctx.strokeStyle = rgba(th.gold, 0.7); ctx.lineWidth = 3; ctx.stroke();
        const words = str.split(/\s+/).filter(Boolean);
        const now = Math.min(words.length - 1, Math.floor(clamp(e / dur) * words.length));
        // Saare shabd bold — bola ja raha shabd sirf rang badalta hai (warna line baar-baar tootti / hilti hai)
        const paras = [words.map((w, i) => ({ t: w, b: true, c: i === now ? th.hi : th.ink }))];
        const lay = K.fitRich(ctx, paras, LOW_W - 64, h - 34, 46, 28, { lineHeight: 1.32 });
        K.drawRich(ctx, lay, x + 32, y + (h - lay.height) / 2);
        ctx.restore();
    }

    function drawProgress(ctx, th, starts, total, t) {
        const x = CX - LOW_W / 2, gap = 8, w = (LOW_W - gap * (starts.length - 1)) / starts.length;
        starts.forEach((s, i) => {
            const px = x + i * (w + gap), u = clamp((t - s) / Math.max(0.1, (starts[i + 1] ?? total) - s));
            rrect(ctx, px, 1427, w, 8, 4); ctx.fillStyle = rgba(th.gold, 0.28); ctx.fill();
            if (u > 0) { rrect(ctx, px, 1427, w * u, 8, 4); ctx.fillStyle = th.gold; ctx.fill(); }
        });
    }

    // ---------- Ek frame ----------
    function frame(ctx, it, timing, t, opts = {}) {
        const ser = seriesOf(it), th = themeOf(it), L = Lx(it), C = L[ser], segs = segments(it);
        const starts = timing?.starts || [0], total = timing?.seconds || 18;
        let idx = 0;
        starts.forEach((s, i) => { if (t >= s) idx = i; });
        idx = Math.min(idx, segs.length - 1);
        const e = t - starts[idx], dur = Math.max(0.5, (starts[idx + 1] ?? total) - starts[idx]);

        backdrop(ctx, it, th, t);
        header(ctx, it, th, C);

        const sc = idx > 0 && idx < segs.length - 1 ? it.scenes[idx - 1] : null;
        if (idx === 0) drawIntro(ctx, it, th, C, L, e, t);
        else if (!sc) drawOutro(ctx, it, th, L, e);
        else {
            const kind = sc.kind || sc.id;
            if (kind === 'calendar_grid') drawMonthsGrid(ctx, it, th, e);
            else if (kind === 'best_months') drawMonthPages(ctx, it, th, e, 'best');
            else if (kind === 'alert_months') drawMonthPages(ctx, it, th, e, 'alert');
            else if (kind === 'alert_focus') drawWarning(ctx, it, th, e);
            else if (kind === 'mistake_watch') drawMistake(ctx, L, th, e);
            else if (kind === 'turning_point') drawSunrise(ctx, it, th, e);
            else if (kind === 'lucky_rudraksha') drawRudraksha(ctx, it, th, e);
            else if (kind === 'lucky_mantra') drawMantra(ctx, it, th, e);
            else if (kind === 'lucky_day_color') drawLucky(ctx, it, L, th, e);
            else drawDeity(ctx, it, th, e, t, kind === 'deity_upay' ? pOf(it, 'kit', {})?.day : pOf(it, 'best_months', ''));
        }

        // AI ka likha nateeja (form me "screen par nateeja") / ant me sawaal
        const line = sc ? K.str(sc.result).trim() : (idx === 0 ? '' : L.ask);
        const tone = sc ? (sc.tone === 'hard' ? th.warn : sc.tone === 'good' ? th.good : '#8a4b0f') : '#8a4b0f';
        chip(ctx, line, CX, 1103, { bg: tone, fg: '#ffffff', border: '#ffe6a0', size: 50, maxH: 70, scale: easeBack((e - 0.7) / 0.4) });

        if (opts.subtitles !== false) drawSubtitles(ctx, segs[idx], dur, e, th);
        drawProgress(ctx, th, starts, total, t);
        text(ctx, L.note, CX, 1459, { size: 26, color: th.dark ? th.sub : th.ink, maxW: LOW_W, min: 22, weight: '400' });

        window.ReelFx?.at?.(ctx, t, starts.slice(1), window.ReelFx.pick((it.rashi_key || 'vp') + '-' + ser), { dur: 0.36, color: th.gold });
    }

    function videoFrame(ctx, it, timing, t) {
        if (t >= COVER_LEAD) { frame(ctx, it, timing, t - COVER_LEAD); return; }
        const fade = clamp((COVER_LEAD - t) / 0.25);
        if (fade < 1) frame(ctx, it, timing, 0);
        ctx.save();
        ctx.globalAlpha = fade;
        drawCover(ctx, it, t);
        ctx.restore();
    }

    function drawCoverAt(canvas, it) {
        const ctx = canvas.getContext('2d');
        prep(ctx, canvas);
        drawCover(ctx, it, 0);
        // Bhagwan ka chitra abhi load nahi hua to aane par ek baar dobara (tab tak preview na chal raha ho)
        const devta = pOf(it, 'kit', {})?.devta;
        if (seriesOf(it) === 'lucky' && devta && window.ReelDeities && !window.ReelDeities.ready(devta)) {
            window.ReelDeities.load([devta]).then(() => {
                if (!canvas._vpPlaying && window.ReelDeities.ready(devta)) { prep(ctx, canvas); drawCover(ctx, it, 0); }
            });
        }
    }

    function drawAt(canvas, it, t) {
        const ctx = canvas.getContext('2d');
        prep(ctx, canvas);
        frame(ctx, it, estimateTiming(segments(it)), t, { subtitles: false });
    }

    function coverDataUrl(it) {
        const c = document.createElement('canvas'); c.width = W; c.height = H;
        drawCoverAt(c, it);
        return c.toDataURL('image/jpeg', 0.9);
    }

    async function preloadAssets(it) {
        await K.ensureFonts();
        const devta = pOf(it, 'kit', {})?.devta;
        if (devta && window.ReelDeities?.load) {
            await window.ReelDeities.load([devta]);
        }
    }

    function play(canvas, it, timing, audioUrl, onEnd) {
        const ctx = canvas.getContext('2d');
        const total = timing.seconds + 0.9;
        const audio = audioUrl ? new Audio(audioUrl) : null;
        let raf = null, t0 = 0, stopped = false;
        canvas._vpPlaying = true;
        const stop = () => {
            if (stopped) return;
            stopped = true;
            canvas._vpPlaying = false;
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
        // Chitra + font taiyar hone par hi ghadi shuru — warna awaaz aur tasveer aage-peeche
        preloadAssets(it).then(() => {
            if (stopped) return;
            t0 = performance.now();
            audio?.play().catch(() => {});
            loop();
        });
        return { stop };
    }

    async function encode(it, timing, onProgress) {
        await preloadAssets(it);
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

        if (!canvas.captureStream || !window.MediaRecorder) throw new Error('Browser video support missing — Chrome ya Edge use karo.');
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

    return Object.assign(api, { THEMES, COVER_LEAD, drawCoverAt, segments, sceneTitle, sceneEmoji, estimateTiming, drawAt, coverDataUrl, play, encode, frame, prep });
})();
</script>
