{{--
    🪐 Rashi Yog Video ka animation engine (1080×1920 design coords) — window.RashiYogEngine
      speech(it)            → awaaz ke tukde: har scene ka "say"
      timeline(it, voice)   → { total, cuts, voiceAt }  (awaaz ho to har scene uske tukde ke saath)
      frame(ctx, it, tl, t) → ek frame
      drawCoverAt(canvas, it), coverDataUrl(it)
    Scene (App\Services\RashiYogAiService): hook (rashi chakra) → yog (topic ka chitra, ✓ shubh) → dikkat (grah aata hai, ⚠)
      → upay (diya / jal / daan / tulsi / mantra / peepal / roti) → Follow.  "mix": hook → 3 kshetra (har ek apne theme me) → upay → Follow.
    Har topic ka apna THEME (rang + vector chitra + kan). Zaroori cheezein Reels safe zone (y 160–1480) me.
--}}
<script>
window.RashiYogEngine = (function () {
    const W = 1080, H = 1920, LEAD = 0.6;
    let ctx = null, FONT = '"Noto Sans Devanagari", sans-serif';
    const UI = '"Segoe UI", Roboto, Arial, "Noto Sans Devanagari", sans-serif';
    const WORD = {
        hindi:    { rashi: 'राशि', shubh: 'शुभ योग', care: 'सावधानी', upay: 'उपाय', manyata: 'ज्योतिषीय मान्यता', good: 'शुभ' },
        gujarati: { rashi: 'રાશિ', shubh: 'શુભ યોગ', care: 'સાવધાની', upay: 'ઉપાય', manyata: 'જ્યોતિષીય માન્યતા', good: 'શુભ' },
    };
    let WD = WORD.hindi;

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const ease = p => { p = clamp(p); return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    const out = p => { p = clamp(p); return 1 - Math.pow(1 - p, 3); };
    const back = p => { p = clamp(p); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(p - 1, 3) + c1 * Math.pow(p - 1, 2); };
    const seg = (t, a, b) => clamp((t - a) / (b - a));
    const lerp = (a, b, p) => a + (b - a) * p;
    const rr = (x, y, w, h, r) => { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); };
    const str = v => String(v ?? '').trim();
    const noEmoji = s => str(s).replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}]/gu, '').trim();
    const circle = (x, y, r, col) => { ctx.fillStyle = col; ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.fill(); };
    const glow = (x, y, r, rgb, a) => { const g = ctx.createRadialGradient(x, y, 0, x, y, r); g.addColorStop(0, `rgba(${rgb},${a})`); g.addColorStop(1, `rgba(${rgb},0)`); ctx.fillStyle = g; ctx.fillRect(x - r, y - r, r * 2, r * 2); };
    const hash = i => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };

    // ---------------- themes: rang + kan (particles) ----------------
    const THEMES = {
        vivah:    { bg: ['#3d070f', '#7d1420'], glows: ['255,180,60', '255,70,70', '255,215,120'], accent: '#ffcc4d', part: 'petal' },
        prem:     { bg: ['#360826', '#741446'], glows: ['255,110,180', '255,170,210', '190,90,255'], accent: '#ff8cc6', part: 'heart' },
        career:   { bg: ['#071634', '#0f3470'], glows: ['77,210,255', '90,120,255', '120,255,220'], accent: '#5fd8ff', part: 'plus' },
        paisa:    { bg: ['#1c1204', '#4a3108'], glows: ['255,210,80', '255,160,40', '255,240,170'], accent: '#ffd84d', part: 'spark' },
        loan:     { bg: ['#0d161d', '#22323f'], glows: ['126,224,168', '90,170,255', '200,255,220'], accent: '#7ee0a8', part: 'dot' },
        ghar:     { bg: ['#241205', '#5a2e0e'], glows: ['255,180,92', '255,130,60', '255,225,160'], accent: '#ffb35c', part: 'star' },
        parivaar: { bg: ['#2f1604', '#74370a'], glows: ['255,200,110', '255,140,60', '255,235,180'], accent: '#ffcf70', part: 'firefly' },
        santaan:  { bg: ['#262005', '#5a4b12'], glows: ['255,241,168', '255,200,120', '200,230,255'], accent: '#fff1a8', part: 'star' },
        sehat:    { bg: ['#03241d', '#0a5644'], glows: ['94,255,196', '60,200,255', '200,255,160'], accent: '#5effc4', part: 'leaf' },
        rajneeti: { bg: ['#170a27', '#3a1a5a'], glows: ['255,210,122', '170,120,255', '255,255,255'], accent: '#ffd27a', part: 'ray' },
        gochar:   { bg: ['#04051a', '#13183d'], glows: ['185,166,255', '90,140,255', '255,200,255'], accent: '#c2b2ff', part: 'twinkle' },
        mix:      { bg: ['#140c30', '#2d0f3f'], glows: ['255,61,139', '255,155,61', '91,108,255'], accent: '#ffd84d', part: 'twinkle' },
    };
    const TH = k => THEMES[k] || THEMES.mix;

    // ---------------- har rashi ka apna touch ----------------
    // Topic = chitra + theme; rashi = apna rang, background me apna chinh, tattva ka pattern,
    // chitra aane ki disha (ENTRY) aur scene badalne ka transition (ReelFx). Isliye 144 me se har video alag dikhe.
    const RASHI = [   // [rang, rgb, chinh, tattva] — kram RashiYog::RASHIS jaisa (0 = Mesh … 11 = Meen)
        ['#ff6a4d', '255,106,77',  '♈', 'agni'],
        ['#5fd17a', '95,209,122',  '♉', 'prithvi'],
        ['#ffd84d', '255,216,77',  '♊', 'vayu'],
        ['#8fd0ff', '143,208,255', '♋', 'jal'],
        ['#ffa63d', '255,166,61',  '♌', 'agni'],
        ['#a3dc8c', '163,220,140', '♍', 'prithvi'],
        ['#ff9ccf', '255,156,207', '♎', 'vayu'],
        ['#ff5d7a', '255,93,122',  '♏', 'jal'],
        ['#c3a2ff', '195,162,255', '♐', 'agni'],
        ['#b8c4d6', '184,196,214', '♑', 'prithvi'],
        ['#55dbe8', '85,219,232',  '♒', 'vayu'],
        ['#7fe3d3', '127,227,211', '♓', 'jal'],
    ];
    const ENTRY = ['zoom', 'left', 'right', 'up'];
    let RI = 0;
    const RC = () => RASHI[RI] || RASHI[0];
    const SYMBOL_FONT = '"Segoe UI Symbol", "Noto Sans Symbols 2", "Noto Sans Symbols", "DejaVu Sans", sans-serif';

    // Bada rashi chinh — halka, dheere ghoomta; jod rashi baayein, taak rashi daayein
    function rashiMark(t) {
        const [, rgb, sym] = RC(), left = RI % 2 === 0, x = left ? 190 : W - 190, y = 640 + 30 * Math.sin(t * .35);
        ctx.save(); ctx.translate(x, y); ctx.rotate((left ? -1 : 1) * (.12 + .05 * Math.sin(t * .25)));
        ctx.globalAlpha = .1; ctx.fillStyle = `rgb(${rgb})`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = `400 360px ${SYMBOL_FONT}`; ctx.fillText(sym + '︎', 0, 0);
        ctx.restore();
    }
    // Tattva ka pattern: agni = upar uthte trikon, prithvi = dheere ghoomte hire, vayu = lehrein, jal = tarang
    function tattva(t) {
        const [, rgb, , el] = RC();
        ctx.save(); ctx.strokeStyle = `rgba(${rgb},.16)`; ctx.lineWidth = 4; ctx.lineJoin = 'round';
        if (el === 'agni') {
            for (let i = 0; i < 9; i++) {
                const side = i % 2 ? W - 70 - hash(i) * 120 : 70 + hash(i) * 120, p = (t * .06 + hash(i + 5)) % 1, y = H - p * (H + 200), s = 22 + (i % 3) * 12;
                ctx.globalAlpha = Math.sin(p * Math.PI); ctx.beginPath(); ctx.moveTo(side, y - s); ctx.lineTo(side + s * .9, y + s * .6); ctx.lineTo(side - s * .9, y + s * .6); ctx.closePath(); ctx.stroke();
            }
        } else if (el === 'prithvi') {
            [[110, 300], [W - 110, 1180], [W - 150, 330], [140, 1220]].forEach(([x, y], i) => {
                ctx.save(); ctx.translate(x, y); ctx.rotate(t * .12 * (i % 2 ? -1 : 1) + i);
                for (const s of [70, 46]) { ctx.beginPath(); ctx.moveTo(0, -s); ctx.lineTo(s, 0); ctx.lineTo(0, s); ctx.lineTo(-s, 0); ctx.closePath(); ctx.stroke(); }
                ctx.restore();
            });
        } else if (el === 'vayu') {
            for (const [y0, k] of [[190, 0], [250, 1], [1250, 2], [1310, 3]]) {
                ctx.beginPath();
                for (let x = -20; x <= W + 20; x += 20) { const y = y0 + Math.sin(x / 120 + t * 1.1 + k * 1.7) * 18; x === -20 ? ctx.moveTo(x, y) : ctx.lineTo(x, y); }
                ctx.stroke();
            }
        } else {
            for (let i = 0; i < 4; i++) {
                const p = (t * .22 + i / 4) % 1, x = [180, W - 180, 230, W - 220][i], y = [330, 560, 1230, 1150][i];
                ctx.globalAlpha = 1 - p; ctx.beginPath(); ctx.arc(x, y, 20 + p * 130, 0, 7); ctx.stroke();
                ctx.beginPath(); ctx.arc(x, y, 10 + p * 80, 0, 7); ctx.stroke();
            }
        }
        ctx.restore();
    }

    function bg(theme, t) {
        const th = TH(theme), g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, th.bg[0]); g.addColorStop(1, th.bg[1]);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        // teesri roshni = rashi ka rang (topic ke rang ke saath milkar har rashi ka alag mel)
        [[th.glows[0], 200 + 80 * Math.sin(t * .4), 420, 650, .3], [th.glows[1], 900, 1500 + 60 * Math.cos(t * .3), 720, .22], [RC()[1], RI % 2 ? 860 + 50 * Math.sin(t * .25) : 220 + 50 * Math.sin(t * .25), 820, 600, .2]]
            .forEach(([rgb, x, y, r, a]) => glow(x, y, r, rgb, a));
        rashiMark(t);
        tattva(t);
        particles(th.part, t);
    }
    function particles(kind, t) {
        for (let i = 0; i < 22; i++) {
            const sp = 30 + hash(i) * 50, x0 = hash(i + 7) * W, a = .12 + hash(i + 3) * .25;
            let x = x0, y;
            if (kind === 'petal' || kind === 'leaf') { y = (t * sp + hash(i + 11) * H) % (H + 100) - 50; x = x0 + Math.sin(t * .8 + i) * 40; }
            else if (kind === 'ray') { if (i > 5) break; ctx.save(); ctx.globalAlpha = .06 + .04 * Math.sin(t + i); ctx.fillStyle = '#fff'; ctx.translate(W / 2, -100); ctx.rotate(-.5 + i * .2 + Math.sin(t * .3) * .05); ctx.fillRect(-30, 0, 60, H * 1.2); ctx.restore(); continue; }
            else y = H - ((t * sp + hash(i + 11) * H) % (H + 100));
            ctx.save(); ctx.globalAlpha = a; ctx.translate(x, y);
            if (kind === 'petal') { ctx.rotate(t + i); ctx.fillStyle = i % 2 ? '#ff9a1f' : '#ffd23f'; ctx.beginPath(); ctx.ellipse(0, 0, 14, 8, 0, 0, 7); ctx.fill(); }
            else if (kind === 'heart') heartShape(0, 0, 14 + (i % 3) * 6, '#ff9ccd');
            else if (kind === 'plus') { ctx.fillStyle = '#9fe8ff'; ctx.fillRect(-10, -3, 20, 6); ctx.fillRect(-3, -10, 6, 20); }
            else if (kind === 'spark') star4(0, 0, 10 + (i % 3) * 5, '#ffe88a');
            else if (kind === 'leaf') { ctx.rotate(Math.sin(t + i)); ctx.fillStyle = '#7dffc4'; ctx.beginPath(); ctx.ellipse(0, 0, 16, 7, .6, 0, 7); ctx.fill(); }
            else if (kind === 'firefly') { ctx.globalAlpha = a * (.5 + .5 * Math.sin(t * 3 + i)); glow(0, 0, 26, '255,220,120', .9); }
            else if (kind === 'twinkle' || kind === 'star') { ctx.globalAlpha = a * (.4 + .6 * Math.abs(Math.sin(t * 1.4 + i))); star4(0, 0, 6 + (i % 4) * 3, '#fff'); }
            else circle(0, 0, 5 + (i % 3) * 3, '#cfffe4');
            ctx.restore();
        }
    }

    // ---------------- chhote aakar ----------------
    function heartShape(x, y, s, col) { ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(x, y + s * .9); ctx.bezierCurveTo(x - s * 1.5, y - s * .1, x - s * .65, y - s * 1.2, x, y - s * .4); ctx.bezierCurveTo(x + s * .65, y - s * 1.2, x + s * 1.5, y - s * .1, x, y + s * .9); ctx.fill(); }
    function star4(x, y, s, col) { ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(x, y - s); ctx.quadraticCurveTo(x, y, x + s, y); ctx.quadraticCurveTo(x, y, x, y + s); ctx.quadraticCurveTo(x, y, x - s, y); ctx.quadraticCurveTo(x, y, x, y - s); ctx.fill(); }
    function person(x, y, s, col) { circle(x, y - s * .95, s * .32, col); ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(x - s * .5, y + s * .6); ctx.quadraticCurveTo(x - s * .55, y - s * .5, x, y - s * .55); ctx.quadraticCurveTo(x + s * .55, y - s * .5, x + s * .5, y + s * .6); ctx.closePath(); ctx.fill(); }
    function flame(x, y, s, t, k = 0) {
        const f = 1 + .12 * Math.sin(t * 14 + k) + .06 * Math.sin(t * 23 + k);
        glow(x, y - s * .6, s * 2.4, '255,170,60', .45);
        [['#ff7a1a', 1], ['#ffc53d', .68], ['#fff3c4', .36]].forEach(([c, m]) => {
            const h = s * 1.6 * m * f, w = s * .62 * m;
            ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(x, y - h); ctx.bezierCurveTo(x + w * 1.2, y - h * .45, x + w, y, x, y); ctx.bezierCurveTo(x - w, y, x - w * 1.2, y - h * .45, x, y - h); ctx.fill();
        });
    }
    function coin(x, y, r, tilt = 1) {
        ctx.fillStyle = '#c98a12'; ctx.beginPath(); ctx.ellipse(x, y + r * .12, r, r * tilt, 0, 0, 7); ctx.fill();
        ctx.fillStyle = '#ffd84d'; ctx.beginPath(); ctx.ellipse(x, y, r, r * tilt, 0, 0, 7); ctx.fill();
        ctx.strokeStyle = '#e8a91c'; ctx.lineWidth = r * .1; ctx.beginPath(); ctx.ellipse(x, y, r * .74, r * .74 * tilt, 0, 0, 7); ctx.stroke();
        if (tilt > .5) { ctx.save(); ctx.translate(x, y); ctx.scale(1, tilt); txt('₹', 0, 2, r * 1.05, '#b07408', 800, 'center', UI); ctx.restore(); }
    }
    function txt(s, x, y, size, col, weight = 700, align = 'center', font = null) { ctx.font = `${weight} ${size}px ${font || FONT}`; ctx.fillStyle = col; ctx.textAlign = align; ctx.textBaseline = 'middle'; ctx.fillText(s, x, y); }
    function stroked(fn, col, w) { ctx.strokeStyle = col; ctx.lineWidth = w; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.beginPath(); fn(); ctx.stroke(); }

    // ---------------- grah ka gola ----------------
    const GRAH = {
        surya: ['#ffb300', '255,180,0'], chandra: ['#eef0ff', '220,225,255'], mangal: ['#e0452b', '255,90,60'], budh: ['#3fbf6f', '90,230,140'],
        guru: ['#f2b544', '255,200,90'], shukra: ['#ffe3f0', '255,220,240'], shani: ['#6b86c9', '120,150,255'], rahu: ['#5b4380', '150,110,220'], ketu: ['#7a6450', '200,160,120'],
    };
    function grahBall(x, y, r, key, t) {
        const [col, rgb] = GRAH[key] || GRAH.shani;
        glow(x, y, r * 2.6, rgb, .5);
        if (key === 'ketu') { for (let i = 1; i < 7; i++) circle(x + i * r * .45, y - i * r * .3, r * (1 - i * .12), `rgba(${rgb},${.35 - i * .04})`); }
        if (key === 'surya') { ctx.save(); ctx.translate(x, y); ctx.rotate(t * .3); for (let i = 0; i < 12; i++) { ctx.rotate(Math.PI / 6); ctx.fillStyle = 'rgba(255,200,60,.8)'; ctx.beginPath(); ctx.moveTo(-r * .18, -r * 1.05); ctx.lineTo(0, -r * 1.45); ctx.lineTo(r * .18, -r * 1.05); ctx.fill(); } ctx.restore(); }
        const g = ctx.createRadialGradient(x - r * .35, y - r * .35, r * .1, x, y, r);
        g.addColorStop(0, '#fff'); g.addColorStop(.25, col); g.addColorStop(1, shade(col));
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.fill();
        if (key === 'guru') { ctx.save(); ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.clip(); [-.45, -.1, .3].forEach(d => { ctx.fillStyle = 'rgba(160,90,30,.35)'; ctx.fillRect(x - r, y + d * r, r * 2, r * .16); }); ctx.restore(); }
        if (key === 'shani') { ctx.strokeStyle = 'rgba(220,210,170,.9)'; ctx.lineWidth = r * .14; ctx.beginPath(); ctx.ellipse(x, y, r * 1.7, r * .45, -.35, 0, 7); ctx.stroke(); }
        if (key === 'rahu') { ctx.save(); ctx.globalAlpha = .5; for (let i = 0; i < 5; i++) circle(x + Math.cos(t + i * 1.3) * r * .9, y + Math.sin(t * 1.3 + i) * r * .9, r * .45, 'rgba(60,40,90,.6)'); ctx.restore(); }
        if (key === 'chandra') { circle(x + r * .3, y - r * .2, r * .15, 'rgba(160,160,190,.5)'); circle(x - r * .3, y + r * .3, r * .1, 'rgba(160,160,190,.5)'); }
    }
    function shade(hex) { const n = parseInt(hex.slice(1), 16); const f = c => Math.max(0, Math.round(c * .45)); return `rgb(${f(n >> 16)},${f((n >> 8) & 255)},${f(n & 255)})`; }

    // ---------------- topic ke chitra: illus[theme](cx, cy, lt, t, mood) ----------------
    const ILLUS = {
        vivah(cx, cy, lt, t) {
            for (const sx of [-1, 1]) {
                const x = cx + sx * 255;
                ctx.fillStyle = '#c62f2c'; rr(x - 26, cy - 230, 52, 470, 10); ctx.fill();
                ctx.fillStyle = '#ffcc4d'; for (let i = 0; i < 6; i++) ctx.fillRect(x - 26, cy - 200 + i * 76, 52, 10);
                rr(x - 42, cy + 228, 84, 30, 8); ctx.fill();
            }
            ctx.fillStyle = '#a8101d'; ctx.beginPath(); ctx.moveTo(cx - 310, cy - 228); ctx.quadraticCurveTo(cx, cy - 430, cx + 310, cy - 228); ctx.closePath(); ctx.fill();
            stroked(() => { ctx.moveTo(cx - 310, cy - 228); ctx.quadraticCurveTo(cx, cy - 430, cx + 310, cy - 228); }, '#ffcc4d', 9);
            for (let i = 0; i < 10; i++) { const x = cx - 310 + i * 62 + 31; ctx.fillStyle = i % 2 ? '#ffcc4d' : '#ff8a1f'; ctx.beginPath(); ctx.arc(x, cy - 228, 31, 0, Math.PI); ctx.fill(); }
            for (let g = 0; g < 2; g++) {
                const sag = 70 + g * 55 + Math.sin(t * 1.6 + g) * 10;
                for (let i = 0; i <= 26; i++) { const u = i / 26, x = cx - 255 + u * 510, y = cy - 175 + g * 36 + sag * 4 * u * (1 - u); circle(x, y, 12, i % 3 === 0 ? '#ffe14d' : '#ff8a1f'); }
            }
            ctx.fillStyle = '#7a3a12'; ctx.beginPath(); ctx.moveTo(cx - 120, cy + 200); ctx.lineTo(cx + 120, cy + 200); ctx.lineTo(cx + 90, cy + 258); ctx.lineTo(cx - 90, cy + 258); ctx.fill();
            ctx.fillStyle = '#a5531c'; ctx.fillRect(cx - 130, cy + 186, 260, 18);
            flame(cx - 40, cy + 188, 34, t, 1); flame(cx + 6, cy + 188, 46, t, 2); flame(cx + 48, cy + 188, 30, t, 3);
            const rp = back(seg(lt, .5, 1.1));
            if (rp > 0) {
                ctx.save(); ctx.translate(cx, cy - 10 + Math.sin(t * 2) * 8); ctx.scale(rp, rp);
                glow(0, 0, 220, '255,220,120', .45);
                ctx.lineWidth = 20; ctx.strokeStyle = '#ffd84d'; ctx.beginPath(); ctx.arc(-46, 0, 72, 0, 7); ctx.stroke();
                ctx.strokeStyle = '#ffeaa0'; ctx.beginPath(); ctx.arc(46, 0, 72, 0, 7); ctx.stroke();
                ctx.fillStyle = '#e8f6ff'; ctx.beginPath(); ctx.moveTo(-46, -100); ctx.lineTo(-24, -82); ctx.lineTo(-46, -62); ctx.lineTo(-68, -82); ctx.fill();
                star4(-30 + 40 * Math.sin(t * 3), -110, 16 * (.6 + .4 * Math.sin(t * 6)), '#fff');
                ctx.restore();
            }
        },
        prem(cx, cy, lt, t) {
            const m = ease(seg(lt, .2, 1.6)), gap = lerp(210, 120, m);
            ctx.save(); ctx.globalAlpha = .95;
            person(cx - gap, cy + 120, 190, '#2a0c22'); person(cx + gap, cy + 120, 190, '#2a0c22');
            ctx.restore();
            ctx.strokeStyle = 'rgba(255,170,215,.8)'; ctx.lineWidth = 6;
            [[cx - gap, -1], [cx + gap, 1]].forEach(([x]) => { ctx.beginPath(); ctx.arc(x, cy - 61, 62, 0, 7); ctx.stroke(); });
            const hp = back(seg(lt, .6, 1.2)), pulse = 1 + .07 * Math.sin(t * 5);
            if (hp > 0) { ctx.save(); ctx.translate(cx, cy - 160); ctx.scale(hp * pulse, hp * pulse); glow(0, 0, 200, '255,120,190', .5); heartShape(0, 0, 90, '#ff4f9a'); heartShape(-18, -22, 26, 'rgba(255,255,255,.45)'); ctx.restore(); }
            for (let i = 0; i < 7; i++) { const p = (t * .35 + i / 7) % 1; ctx.save(); ctx.globalAlpha = (1 - p) * .9; heartShape(cx + Math.sin(i * 2.1 + t) * 160, cy - 160 - p * 360, 16 + (i % 3) * 8, '#ff9ccd'); ctx.restore(); }
        },
        career(cx, cy, lt, t) {
            const n = 5, bw = 92, base = cy + 250;
            for (let i = 0; i < n; i++) {
                const h = (90 + i * 85) * out(seg(lt, .1 + i * .12, .7 + i * .12)), x = cx - 260 + i * 118;
                const g = ctx.createLinearGradient(0, base - h, 0, base); g.addColorStop(0, '#5fd8ff'); g.addColorStop(1, '#2a6fd6');
                ctx.fillStyle = g; rr(x, base - h, bw, h, 14); ctx.fill();
            }
            ctx.fillStyle = 'rgba(255,255,255,.25)'; ctx.fillRect(cx - 300, base, 600, 6);
            const ap = out(seg(lt, .6, 1.8));
            if (ap > 0) {
                const pts = [[cx - 260, base - 40], [cx - 120, base - 150], [cx - 20, base - 120], [cx + 120, base - 300], [cx + 250, base - 470]];
                const k = ap * (pts.length - 1), j = Math.floor(k), f = k - j;
                stroked(() => { ctx.moveTo(...pts[0]); for (let i = 1; i <= j; i++) ctx.lineTo(...pts[i]); if (j < pts.length - 1) ctx.lineTo(lerp(pts[j][0], pts[j + 1][0], f), lerp(pts[j][1], pts[j + 1][1], f)); }, '#ffd84d', 14);
                if (ap >= 1) { ctx.fillStyle = '#ffd84d'; ctx.beginPath(); ctx.moveTo(cx + 290, base - 520); ctx.lineTo(cx + 220, base - 500); ctx.lineTo(cx + 268, base - 448); ctx.fill(); }
            }
            const cl = ease(seg(lt, .4, 2.2)), step = Math.min(4, Math.floor(cl * 5));
            person(cx - 214 + step * 118 + (cl * 5 - step) * 30, base - (90 + step * 85) - 8 - Math.abs(Math.sin(t * 6)) * 10, 70, '#0b1a3a');
            const bp = back(seg(lt, 1, 1.5));
            if (bp > 0) { ctx.save(); ctx.translate(cx - 200, cy - 250); ctx.scale(bp, bp); ctx.fillStyle = '#8a5a2b'; rr(-70, -40, 140, 100, 14); ctx.fill(); ctx.strokeStyle = '#8a5a2b'; ctx.lineWidth = 12; rr(-30, -70, 60, 40, 10); ctx.stroke(); ctx.fillStyle = '#ffd84d'; ctx.fillRect(-12, -2, 24, 18); ctx.restore(); }
        },
        paisa(cx, cy, lt, t) {
            glow(cx, cy + 60, 330, '255,210,80', .35);
            for (let i = 0; i < 9; i++) { const p = ((t * .55 + i / 9) % 1); if (lt < i * .12) continue; coin(cx - 60 + hash(i) * 120, cy - 380 + ease(p) * 360, 30, .35 + .65 * Math.abs(Math.cos(t * 4 + i))); }
            ctx.fillStyle = '#9c4a1f'; ctx.beginPath(); ctx.ellipse(cx, cy + 130, 210, 170, 0, 0, 7); ctx.fill();
            ctx.fillStyle = '#b85a26'; ctx.beginPath(); ctx.ellipse(cx - 40, cy + 100, 120, 110, 0, 0, 7); ctx.fill();
            ctx.fillStyle = '#7a3412'; rr(cx - 120, cy - 40, 240, 40, 16); ctx.fill();
            ctx.fillStyle = '#ffd84d'; ctx.beginPath(); ctx.ellipse(cx, cy - 36, 105, 22, 0, 0, 7); ctx.fill();
            ctx.strokeStyle = '#ffcc4d'; ctx.lineWidth = 10; ctx.beginPath(); ctx.ellipse(cx, cy + 130, 200, 40, 0, .2, Math.PI - .2); ctx.stroke();
            txt('₹', cx, cy + 150, 120, '#ffd84d', 800, 'center', UI);
            const sp = out(seg(lt, .4, 1.6));
            for (let i = 0; i < Math.round(sp * 7); i++) coin(cx + 290, cy + 270 - i * 22, 46, .32);
            for (let i = 0; i < Math.round(sp * 5); i++) coin(cx - 300, cy + 270 - i * 22, 40, .32);
            star4(cx + 130 + 20 * Math.sin(t * 2), cy - 90, 20 * Math.abs(Math.sin(t * 4)), '#fff');
        },
        loan(cx, cy, lt, t, mood) {
            ctx.save(); ctx.translate(cx, cy); ctx.rotate(-.05);
            ctx.fillStyle = '#f4f1e8'; rr(-200, -260, 400, 520, 18); ctx.fill();
            ctx.fillStyle = '#d8d2c0'; for (let i = 0; i < 7; i++) rr(-150, -170 + i * 52, i % 3 === 2 ? 180 : 300, 14, 7), ctx.fill();
            txt('₹', -120, -220, 56, '#b03030', 800, 'center', UI); txt('LOAN', 40, -220, 44, '#555', 800, 'center', UI);
            ctx.restore();
            const brk = mood === 'care' ? 0 : ease(seg(lt, 1, 1.6));
            for (const side of [-1, 1]) {
                for (let i = 0; i < 4; i++) {
                    const x = cx + side * (40 + i * 70) + side * brk * (60 + i * 30), y = cy + 10 + side * brk * i * 18 + brk * i * 25;
                    ctx.strokeStyle = '#9aa4ad'; ctx.lineWidth = 16; ctx.beginPath(); ctx.ellipse(x, y, 40, 22, side * brk * .6, 0, 7); ctx.stroke();
                }
            }
            if (brk < .3) { ctx.fillStyle = '#c99a2e'; rr(cx - 50, cy - 10, 100, 86, 14); ctx.fill(); ctx.strokeStyle = '#c99a2e'; ctx.lineWidth = 14; ctx.beginPath(); ctx.arc(cx, cy - 10, 34, Math.PI, 0); ctx.stroke(); circle(cx, cy + 28, 10, '#6b4e10'); }
            if (brk > .5) {
                const sp = back(seg(lt, 1.5, 2));
                ctx.save(); ctx.translate(cx + 100, cy - 120); ctx.rotate(-.25); ctx.scale(sp, sp);
                ctx.strokeStyle = '#22c55e'; ctx.lineWidth = 12; rr(-130, -55, 260, 110, 18); ctx.stroke(); txt('✓ PAID', 0, 4, 58, '#22c55e', 900, 'center', UI);
                ctx.restore();
            }
        },
        ghar(cx, cy, lt, t) {
            const p = ease(seg(lt, .1, 1.4)), L = (a, b) => [a, b];
            const pts = [L(cx - 230, cy + 240), L(cx - 230, cy - 40), L(cx, cy - 250), L(cx + 230, cy - 40), L(cx + 230, cy + 240), L(cx - 230, cy + 240)];
            ctx.fillStyle = `rgba(255,190,110,${.18 * p})`; ctx.beginPath(); pts.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y))); ctx.fill();
            const tot = pts.length - 1, k = p * tot, j = Math.floor(k);
            stroked(() => { ctx.moveTo(...pts[0]); for (let i = 1; i <= j && i <= tot; i++) ctx.lineTo(...pts[i]); if (j < tot) ctx.lineTo(lerp(pts[j][0], pts[j + 1][0], k - j), lerp(pts[j][1], pts[j + 1][1], k - j)); }, '#ffcf8a', 14);
            if (p > .9) {
                ctx.fillStyle = '#c0392b'; ctx.beginPath(); ctx.moveTo(cx - 270, cy - 20); ctx.lineTo(cx, cy - 290); ctx.lineTo(cx + 270, cy - 20); ctx.lineTo(cx + 230, cy - 20); ctx.lineTo(cx, cy - 250); ctx.lineTo(cx - 230, cy - 20); ctx.fill();
                ctx.fillStyle = '#7a3d14'; rr(cx - 50, cy + 90, 100, 150, 10); ctx.fill(); circle(cx + 28, cy + 170, 7, '#ffd84d');
                const lit = seg(lt, 1.5, 1.9);
                [[cx - 170, cy + 20], [cx + 90, cy + 20]].forEach(([x, y], i) => { const on = seg(lit, i * .4, i * .4 + .3); ctx.fillStyle = on > 0 ? `rgb(${lerp(70, 255, on)},${lerp(60, 220, on)},${lerp(60, 120, on)})` : '#463c3c'; rr(x, y, 80, 80, 8); ctx.fill(); if (on > 0) glow(x + 40, y + 40, 90, '255,220,120', .4 * on); ctx.fillStyle = '#7a3d14'; ctx.fillRect(x + 37, y, 6, 80); ctx.fillRect(x, y + 37, 80, 6); });
            }
            const cp = out(seg(lt, 1.6, 2.6));
            if (cp > 0) {
                const x = lerp(cx + 560, cx + 330, cp), y = cy + 230;
                ctx.fillStyle = '#2a8cff'; rr(x - 90, y - 40, 180, 50, 16); ctx.fill(); ctx.beginPath(); ctx.moveTo(x - 60, y - 40); ctx.lineTo(x - 30, y - 80); ctx.lineTo(x + 40, y - 80); ctx.lineTo(x + 70, y - 40); ctx.fill();
                ctx.fillStyle = '#bfe3ff'; ctx.beginPath(); ctx.moveTo(x - 45, y - 44); ctx.lineTo(x - 24, y - 72); ctx.lineTo(x + 10, y - 72); ctx.lineTo(x + 10, y - 44); ctx.fill();
                [x - 50, x + 50].forEach(wx => { circle(wx, y + 12, 24, '#222'); circle(wx, y + 12, 10, '#aaa'); });
            }
            const kp = back(seg(lt, 2.2, 2.7));
            if (kp > 0) { ctx.save(); ctx.translate(cx - 330, cy - 200); ctx.rotate(-.6 + Math.sin(t * 3) * .1); ctx.scale(kp, kp); ctx.strokeStyle = '#ffd84d'; ctx.lineWidth = 14; ctx.beginPath(); ctx.arc(0, 0, 34, 0, 7); ctx.stroke(); ctx.fillStyle = '#ffd84d'; ctx.fillRect(30, -7, 110, 14); ctx.fillRect(110, 0, 14, 30); ctx.fillRect(80, 0, 14, 22); ctx.restore(); }
        },
        parivaar(cx, cy, lt, t) {
            const rp = ease(seg(lt, 0, .8));
            stroked(() => { ctx.moveTo(cx - 330 * rp, cy - 60); ctx.lineTo(cx, cy - 300); ctx.lineTo(cx + 330 * rp, cy - 60); }, '#ffcf70', 16);
            glow(cx, cy + 40, 360, '255,200,120', .35);
            const fam = [[-170, 200, '#3a1a06'], [-55, 120, '#4a2408'], [55, 135, '#4a2408'], [170, 210, '#3a1a06']];
            fam.forEach(([dx, s, c], i) => { const e = back(seg(lt, .3 + i * .15, .8 + i * .15)); if (e <= 0) return; ctx.save(); ctx.translate(cx + dx, cy + 230); ctx.scale(e, e); person(0, -s * .6, s, c); ctx.restore(); });
            ctx.fillStyle = '#a5531c'; ctx.beginPath(); ctx.ellipse(cx, cy + 300, 70, 22, 0, 0, Math.PI); ctx.fill(); ctx.fillRect(cx - 70, cy + 292, 140, 10);
            flame(cx, cy + 290, 26, t);
            for (let i = 0; i < 4; i++) { const p = (t * .3 + i / 4) % 1; ctx.save(); ctx.globalAlpha = (1 - p) * .8; heartShape(cx - 120 + i * 80, cy - 120 - p * 200, 18, '#ffb36b'); ctx.restore(); }
        },
        santaan(cx, cy, lt, t) {
            stroked(() => { ctx.moveTo(cx - 250, cy + 270); ctx.lineTo(cx - 170, cy - 260); ctx.lineTo(cx + 170, cy - 260); ctx.lineTo(cx + 250, cy + 270); }, '#c8a35a', 18);
            const sw = Math.sin(t * 1.8) * .12;
            ctx.save(); ctx.translate(cx, cy - 260); ctx.rotate(sw);
            stroked(() => { ctx.moveTo(-130, 0); ctx.lineTo(-150, 360); ctx.moveTo(130, 0); ctx.lineTo(150, 360); }, '#e8d9b0', 6);
            ctx.fillStyle = '#ffe9a8'; ctx.beginPath(); ctx.moveTo(-190, 340); ctx.quadraticCurveTo(0, 520, 190, 340); ctx.closePath(); ctx.fill();
            ctx.strokeStyle = '#e0b84a'; ctx.lineWidth = 8; ctx.stroke();
            circle(-60, 340, 44, '#ffd9b8'); ctx.fillStyle = '#9ad1ff'; ctx.beginPath(); ctx.ellipse(40, 352, 120, 44, 0, Math.PI, 0); ctx.fill();
            ctx.restore();
            [[-120, -330, 'moon'], [0, -360, 'star'], [120, -330, 'star']].forEach(([dx, dy, k], i) => {
                const y = cy + dy + Math.sin(t * 2 + i) * 10;
                stroked(() => { ctx.moveTo(cx + dx, cy - 420); ctx.lineTo(cx + dx, y); }, 'rgba(255,255,255,.4)', 3);
                if (k === 'moon') { circle(cx + dx, y + 20, 28, '#fff1a8'); circle(cx + dx + 12, y + 12, 24, TH('santaan').bg[0]); } else star4(cx + dx, y + 20, 26, '#fff1a8');
            });
            const fp = seg(lt, 1, 3);
            for (let i = 0; i < Math.floor(fp * 6); i++) { const x = cx - 280 + i * 112, y = cy + 318 + (i % 2) * 22; ctx.fillStyle = 'rgba(255,241,168,.7)'; ctx.beginPath(); ctx.ellipse(x, y, 16, 24, .3, 0, 7); ctx.fill(); [0, 1, 2].forEach(k => circle(x - 12 + k * 11, y - 32, 6, 'rgba(255,241,168,.7)')); }
        },
        sehat(cx, cy, lt, t) {
            for (let i = 0; i < 3; i++) { const p = (t * .45 + i / 3) % 1; ctx.strokeStyle = `rgba(94,255,196,${(1 - p) * .6})`; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(cx, cy - 40, 160 + p * 200, 0, 7); ctx.stroke(); }
            glow(cx, cy - 40, 260, '94,255,196', .3);
            const c = '#063a2e';
            circle(cx, cy - 170, 52, c);
            ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(cx - 80, cy + 60); ctx.quadraticCurveTo(cx - 90, cy - 100, cx, cy - 110); ctx.quadraticCurveTo(cx + 90, cy - 100, cx + 80, cy + 60); ctx.fill();
            ctx.beginPath(); ctx.ellipse(cx, cy + 80, 190, 50, 0, 0, 7); ctx.fill();
            stroked(() => { ctx.moveTo(cx - 70, cy - 60); ctx.quadraticCurveTo(cx - 150, cy + 10, cx - 120, cy + 60); ctx.moveTo(cx + 70, cy - 60); ctx.quadraticCurveTo(cx + 150, cy + 10, cx + 120, cy + 60); }, c, 30);
            circle(cx - 125, cy + 62, 16, '#5effc4'); circle(cx + 125, cy + 62, 16, '#5effc4');
            const y0 = cy + 260, ep = seg(lt, .2, 2.4);
            stroked(() => {
                const n = 60;
                for (let i = 0; i <= Math.floor(n * ep); i++) {
                    const u = i / n, x = cx - 360 + u * 720, ph = (u * 3) % 1;
                    const y = y0 - (ph > .42 && ph < .5 ? -40 : ph > .5 && ph < .58 ? 110 : ph > .58 && ph < .64 ? -30 : 0);
                    i ? ctx.lineTo(x, y) : ctx.moveTo(x, y);
                }
            }, '#5effc4', 8);
        },
        rajneeti(cx, cy, lt, t) {
            ctx.save(); ctx.globalAlpha = .22 + .06 * Math.sin(t * 2); ctx.fillStyle = '#fff6d8';
            ctx.beginPath(); ctx.moveTo(cx - 40, cy - 520); ctx.lineTo(cx + 40, cy - 520); ctx.lineTo(cx + 260, cy + 200); ctx.lineTo(cx - 260, cy + 200); ctx.fill(); ctx.restore();
            ctx.fillStyle = '#5a2d82'; ctx.beginPath(); ctx.moveTo(cx - 170, cy - 40); ctx.lineTo(cx + 170, cy - 40); ctx.lineTo(cx + 130, cy + 200); ctx.lineTo(cx - 130, cy + 200); ctx.fill();
            ctx.fillStyle = '#ffd27a'; ctx.fillRect(cx - 185, cy - 60, 370, 26);
            for (let i = 0; i <= 16; i++) { const u = i / 16; circle(cx - 150 + u * 300, cy + 10 + 60 * 4 * u * (1 - u), 11, i % 2 ? '#ff8a1f' : '#ffe14d'); }
            star4(cx, cy + 120, 40, '#ffd27a');
            stroked(() => { ctx.moveTo(cx + 40, cy - 60); ctx.quadraticCurveTo(cx + 60, cy - 130, cx + 20, cy - 180); }, '#333', 8);
            ctx.fillStyle = '#222'; rr(cx + 2, cy - 225, 36, 60, 18); ctx.fill();
            const pp = back(seg(lt, .2, .7));
            if (pp > 0) { ctx.save(); ctx.translate(cx - 40, cy - 60); ctx.scale(pp, pp); person(0, -110, 150, '#1a0a27'); ctx.restore(); }
            for (let i = 0; i < 9; i++) {
                const x = cx - 400 + i * 100, y = cy + 330 + (i % 2) * 24;
                circle(x, y - 40, 34, '#120820'); ctx.fillStyle = '#120820'; ctx.beginPath(); ctx.ellipse(x, y + 30, 50, 46, 0, Math.PI, 0); ctx.fill();
                if (i % 2 === 0 && lt > .8) { const w = Math.sin(t * 6 + i) * .25; ctx.save(); ctx.translate(x + 30, y - 10); ctx.rotate(-.4 + w); ctx.fillStyle = '#120820'; rr(-10, -110, 20, 110, 10); ctx.fill(); circle(0, -114, 16, '#120820'); ctx.restore(); }
            }
        },
        gochar(cx, cy, lt, t, mood, it, grah) { wheel(cx, cy, 300, lt, t, it, grah); },
        mix(cx, cy, lt, t, mood, it) { wheel(cx, cy, 300, lt, t, it, null); },
    };

    // Rashi chakra: 12 khaane, apni rashi chamakti; grah ghoomte; "grah" diya ho to wo apni rashi ke khaane me aata hai
    function wheel(cx, cy, R, lt, t, it, grah) {
        const ri = it.rashi_index || 0, rot = -Math.PI / 2 - (ri + .5) * Math.PI / 6 + Math.sin(t * .4) * .03;
        glow(cx, cy, R * 1.6, '200,170,255', .3);
        ctx.save(); ctx.translate(cx, cy);
        for (let i = 0; i < 12; i++) {
            const a0 = rot + i * Math.PI / 6, a1 = a0 + Math.PI / 6, me = i === ri;
            ctx.fillStyle = me ? `rgba(255,216,77,${.55 + .2 * Math.sin(t * 4)})` : (i % 2 ? 'rgba(255,255,255,.07)' : 'rgba(255,255,255,.12)');
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.arc(0, 0, R, a0, a1); ctx.closePath(); ctx.fill();
            ctx.strokeStyle = 'rgba(255,255,255,.35)'; ctx.lineWidth = 2; ctx.stroke();
            const am = (a0 + a1) / 2; circle(Math.cos(am) * R * .82, Math.sin(am) * R * .82, me ? 14 : 7, me ? '#fff' : 'rgba(255,255,255,.5)');
        }
        ctx.strokeStyle = '#ffd84d'; ctx.lineWidth = 8; ctx.beginPath(); ctx.arc(0, 0, R, 0, 7); ctx.stroke();
        ctx.lineWidth = 3; ctx.beginPath(); ctx.arc(0, 0, R * .5, 0, 7); ctx.stroke();
        const g = ctx.createRadialGradient(0, 0, 10, 0, 0, R * .5); g.addColorStop(0, '#3a2a7a'); g.addColorStop(1, '#14103a');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, R * .49, 0, 7); ctx.fill();
        ctx.restore();
        txt(str(it.rashi_name), cx, cy - 12, 70, '#fff', 800);
        txt('2027', cx, cy + 58, 40, '#ffd84d', 800, 'center', UI);
        ['guru', 'shani', 'rahu'].forEach((k, i) => {
            if (k === grah) return;
            const a = t * (.25 + i * .1) + i * 2.1, r = R + 70 + i * 26;
            grahBall(cx + Math.cos(a) * r, cy + Math.sin(a) * r * .9, 20, k, t);
        });
        if (grah) {
            const am = -Math.PI / 2, p = ease(seg(lt, .4, 2));
            const sx = cx + 380, sy = cy - 420, ex = cx + Math.cos(am) * R * .8, ey = cy + Math.sin(am) * R * .8;
            grahBall(lerp(sx, ex, p), lerp(sy, ey, p), 44, grah, t);
        }
    }

    // ---------------- upay ke chitra ----------------
    const UPAY = {
        diya(cx, cy, lt, t) {
            glow(cx, cy - 80, 380, '255,170,60', .45);
            ctx.fillStyle = '#b5561d'; ctx.beginPath(); ctx.moveTo(cx - 200, cy + 20); ctx.quadraticCurveTo(cx, cy + 200, cx + 200, cy + 20); ctx.quadraticCurveTo(cx + 240, cy - 10, cx + 260, cy - 30); ctx.lineTo(cx + 180, cy - 10); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#d9772e'; ctx.beginPath(); ctx.ellipse(cx, cy + 20, 200, 44, 0, 0, 7); ctx.fill();
            ctx.fillStyle = '#ffcf5a'; ctx.beginPath(); ctx.ellipse(cx, cy + 20, 160, 28, 0, 0, 7); ctx.fill();
            stroked(() => { ctx.moveTo(cx + 150, cy + 10); ctx.lineTo(cx + 215, cy - 22); }, '#fff', 8);
            flame(cx + 220, cy - 26, 70 * out(seg(lt, .2, .8)), t);
            ctx.fillStyle = '#9c4417'; rr(cx - 120, cy + 150, 240, 30, 12); ctx.fill();
        },
        jal(cx, cy, lt, t) {
            const sx = cx + 170, sy = cy - 300;
            glow(sx, sy, 300, '255,190,60', .5);
            ctx.save(); ctx.translate(sx, sy); ctx.rotate(t * .2); for (let i = 0; i < 16; i++) { ctx.rotate(Math.PI / 8); ctx.fillStyle = 'rgba(255,200,70,.85)'; ctx.beginPath(); ctx.moveTo(-14, -100); ctx.lineTo(0, -150 - 10 * Math.sin(t * 3 + i)); ctx.lineTo(14, -100); ctx.fill(); } ctx.restore();
            circle(sx, sy, 92, '#ffb300'); circle(sx - 20, sy - 20, 50, 'rgba(255,240,180,.6)');
            // Lota daayein jhukta hai, munh ke kinaare se dhaar neeche
            const a = .75 * ease(seg(lt, .2, .9)), lx = cx - 170, ly = cy - 20;
            ctx.save(); ctx.translate(lx, ly); ctx.rotate(a);
            ctx.fillStyle = '#c9952e'; ctx.beginPath(); ctx.ellipse(0, 40, 110, 100, 0, 0, 7); ctx.fill();
            ctx.fillStyle = 'rgba(255,230,160,.35)'; ctx.beginPath(); ctx.ellipse(-40, 10, 30, 50, 0, 0, 7); ctx.fill();
            ctx.fillStyle = '#b07f22'; rr(-56, -70, 112, 50, 12); ctx.fill();
            ctx.fillStyle = '#e8b54a'; ctx.beginPath(); ctx.ellipse(0, -70, 80, 20, 0, 0, 7); ctx.fill();
            ctx.restore();
            if (lt > .9) {
                const mx = lx + 80 * Math.cos(a) + 70 * Math.sin(a), my = ly + 80 * Math.sin(a) - 70 * Math.cos(a);
                stroked(() => { ctx.moveTo(mx, my); ctx.quadraticCurveTo(mx + 50, my + 30, mx + 55, cy + 340); }, 'rgba(120,200,255,.85)', 16);
                for (let i = 0; i < 6; i++) { const p = (t * 1.2 + i / 6) % 1; circle(mx + 48 + Math.sin(i) * 10, my + 30 + p * (cy + 300 - my), 8, 'rgba(190,235,255,.95)'); }
                ctx.fillStyle = 'rgba(120,200,255,.35)'; ctx.beginPath(); ctx.ellipse(mx + 55, cy + 345, 70 + 8 * Math.sin(t * 6), 14, 0, 0, 7); ctx.fill();
            }
        },
        daan(cx, cy, lt, t) {
            ctx.fillStyle = '#8a5a2b'; ctx.beginPath(); ctx.ellipse(cx, cy + 40, 230, 70, 0, 0, Math.PI); ctx.fill(); ctx.beginPath(); ctx.ellipse(cx, cy + 40, 230, 40, 0, 0, 7); ctx.fill();
            ctx.fillStyle = '#f5deb3'; ctx.beginPath(); ctx.ellipse(cx, cy + 30, 200, 34, 0, 0, 7); ctx.fill();
            for (let i = 0; i < 40; i++) circle(cx - 180 + hash(i) * 360, cy + 20 + hash(i + 5) * 24, 6, i % 3 ? '#e8c27a' : '#ffffff');
            const hp = out(seg(lt, .1, .7));
            [-1, 1].forEach(s => { ctx.save(); ctx.translate(cx + s * 120 * hp + s * 30, cy - 160); ctx.scale(s, 1); ctx.fillStyle = '#f0b48a'; ctx.beginPath(); ctx.moveTo(-10, -60); ctx.quadraticCurveTo(-140, -20, -150, 60); ctx.quadraticCurveTo(-60, 100, 0, 60); ctx.closePath(); ctx.fill(); ctx.restore(); });
            if (lt > .7) for (let i = 0; i < 14; i++) { const p = (t * .9 + i / 14) % 1; circle(cx - 40 + hash(i) * 80, cy - 110 + p * 140, 6, '#ffe7a8'); }
            glow(cx, cy - 100, 260, '255,220,150', .25);
        },
        tulsi(cx, cy, lt, t) {
            ctx.fillStyle = '#c0632b'; ctx.beginPath(); ctx.moveTo(cx - 170, cy); ctx.lineTo(cx + 170, cy); ctx.lineTo(cx + 130, cy + 300); ctx.lineTo(cx - 130, cy + 300); ctx.fill();
            ctx.fillStyle = '#e07b3c'; rr(cx - 190, cy - 20, 380, 46, 10); ctx.fill();
            ctx.fillStyle = '#fff2d6'; ctx.beginPath(); ctx.moveTo(cx, cy + 80); ctx.lineTo(cx + 44, cy + 150); ctx.lineTo(cx, cy + 220); ctx.lineTo(cx - 44, cy + 150); ctx.fill();
            const gp = out(seg(lt, .1, 1.2));
            for (let b = 0; b < 5; b++) {
                const a = -Math.PI / 2 + (b - 2) * .38 + Math.sin(t * 1.5 + b) * .05, L = (220 + (b % 2) * 60) * gp;
                const ex = cx + Math.cos(a) * L, ey = cy - 20 + Math.sin(a) * L;
                stroked(() => { ctx.moveTo(cx, cy - 20); ctx.lineTo(ex, ey); }, '#3f7a2a', 10);
                for (let k = 1; k <= 5; k++) { const u = k / 5.5; const lx = lerp(cx, ex, u), ly = lerp(cy - 20, ey, u); [-1, 1].forEach(s => { ctx.save(); ctx.translate(lx, ly); ctx.rotate(a + s * 1.1); ctx.fillStyle = k % 2 ? '#4caf50' : '#66c95a'; ctx.beginPath(); ctx.ellipse(22, 0, 24, 11, 0, 0, 7); ctx.fill(); ctx.restore(); }); }
                circle(ex, ey, 14, '#7b4aa0');
            }
            flame(cx + 240, cy + 260, 26, t); ctx.fillStyle = '#b5561d'; ctx.beginPath(); ctx.ellipse(cx + 240, cy + 268, 50, 16, 0, 0, Math.PI); ctx.fill();
        },
        mantra(cx, cy, lt, t) {
            const p = back(seg(lt, .1, .7)), pulse = 1 + .04 * Math.sin(t * 3);
            glow(cx, cy, 380, '255,200,90', .45);
            ctx.save(); ctx.translate(cx, cy); ctx.rotate(t * .4);
            for (let i = 0; i < 36; i++) { const a = i / 36 * 6.283; circle(Math.cos(a) * 270, Math.sin(a) * 270, i === 0 ? 22 : 14, i === 0 ? '#ff7a1a' : '#a0522d'); }
            ctx.restore();
            ctx.save(); ctx.translate(cx, cy); ctx.scale(p * pulse, p * pulse);
            ctx.shadowColor = 'rgba(255,190,60,.9)'; ctx.shadowBlur = 50;
            txt('ॐ', 0, 10, 300, '#ffd84d', 800, 'center', '"Noto Sans Devanagari", sans-serif');
            ctx.restore();
        },
        peepal(cx, cy, lt, t) {
            const sw = Math.sin(t * 1.4) * .06, p = out(seg(lt, .1, .9));
            ctx.save(); ctx.translate(cx, cy + 260); ctx.rotate(sw); ctx.scale(p, p);
            const g = ctx.createLinearGradient(0, -560, 0, 0); g.addColorStop(0, '#9be36a'); g.addColorStop(1, '#3f8f2f');
            ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo(0, 0);
            ctx.bezierCurveTo(-330, -140, -300, -470, 0, -440); ctx.lineTo(0, -620); ctx.lineTo(0, -440);
            ctx.bezierCurveTo(300, -470, 330, -140, 0, 0); ctx.fill();
            ctx.strokeStyle = 'rgba(230,255,200,.7)'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(0, 30); ctx.lineTo(0, -560); ctx.stroke();
            ctx.lineWidth = 3; for (let i = 1; i < 7; i++) { const y = -i * 70; [-1, 1].forEach(s => { ctx.beginPath(); ctx.moveTo(0, y); ctx.quadraticCurveTo(s * 120, y - 20, s * (220 - i * 22), y - 70); ctx.stroke(); }); }
            stroked(() => { ctx.moveTo(0, 0); ctx.lineTo(0, 60); }, '#3f8f2f', 10);
            ctx.restore();
            flame(cx - 230, cy + 300, 26, t); ctx.fillStyle = '#b5561d'; ctx.beginPath(); ctx.ellipse(cx - 230, cy + 308, 50, 16, 0, 0, Math.PI); ctx.fill();
        },
        roti(cx, cy, lt, t) {
            ctx.fillStyle = '#d9d2c3'; ctx.beginPath(); ctx.ellipse(cx, cy + 80, 280, 90, 0, 0, 7); ctx.fill();
            ctx.fillStyle = '#bfb6a3'; ctx.beginPath(); ctx.ellipse(cx, cy + 80, 230, 66, 0, 0, 7); ctx.fill();
            const p = back(seg(lt, .1, .7));
            ctx.save(); ctx.translate(cx, cy + 40); ctx.scale(p, p);
            ctx.fillStyle = '#e8c48a'; ctx.beginPath(); ctx.ellipse(0, 0, 200, 70, 0, 0, 7); ctx.fill();
            for (let i = 0; i < 14; i++) { ctx.fillStyle = 'rgba(140,80,20,.55)'; ctx.beginPath(); ctx.ellipse(-150 + hash(i) * 300, -40 + hash(i + 2) * 80, 16, 7, 0, 0, 7); ctx.fill(); }
            ctx.restore();
            for (let i = 0; i < 3; i++) {
                const p2 = (t * .15 + i / 3) % 1, x = lerp(cx - 460, cx + 460, p2), y = cy - 330 + Math.sin(p2 * 9 + i) * 40 - i * 60, f = Math.sin(t * 10 + i) * 18;
                stroked(() => { ctx.moveTo(x - 36, y - f); ctx.quadraticCurveTo(x - 14, y - 12, x, y); ctx.quadraticCurveTo(x + 14, y - 12, x + 36, y - f); }, 'rgba(255,255,255,.85)', 7);
            }
            if (lt > .8) for (let i = 0; i < 10; i++) circle(cx - 250 + hash(i + 9) * 500, cy + 180 + hash(i) * 40, 6, '#f2d98a');
        },
    };

    // ---------------- likhavat ("*shabd*" = peela) ----------------
    function line(text, y, size, color = '#fff', weight = 700, dx = 0) {
        const parts = noEmoji(text).split('*');
        let s = size;
        const width = () => { ctx.font = `${weight} ${s}px ${FONT}`; return parts.reduce((w, p) => w + ctx.measureText(p).width, 0); };
        while (width() > 920 && s > 30) s -= 2;
        const total = width();
        let x = W / 2 - total / 2 + dx;
        ctx.save(); ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        ctx.shadowColor = 'rgba(0,0,0,.6)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 4;
        parts.forEach((p, i) => { ctx.fillStyle = i % 2 ? '#ffd84d' : color; ctx.fillText(p, x, y); x += ctx.measureText(p).width; });
        ctx.restore();
        return total;
    }
    function pop(lt, delay, cy, fn) {
        const p = seg(lt, delay, delay + .45);
        if (p <= 0) return;
        ctx.save(); const s = .7 + .3 * back(p);
        ctx.globalAlpha *= clamp(p * 2);
        ctx.translate(W / 2, cy); ctx.scale(s, s); ctx.translate(-W / 2, -cy);
        fn(); ctx.restore();
    }
    function pill(label, y, from, to, size = 36, textCol = '#fff') {
        ctx.font = `700 ${size}px ${FONT}`;
        const w = ctx.measureText(label).width + 64, g = ctx.createLinearGradient(W / 2 - w / 2, 0, W / 2 + w / 2, 0);
        g.addColorStop(0, from); g.addColorStop(1, to);
        ctx.fillStyle = g; rr(W / 2 - w / 2, y - size * .9, w, size * 1.8, size * .9); ctx.fill();
        ctx.fillStyle = textCol; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(label, W / 2, y + 1);
    }
    const topLabel = (it, sc) => `${str(it.rashi_name)} ${WD.rashi} · ${str(sc.label || it.topic_label)}`;
    function header(it, sc, lt, chip) {
        pop(lt, .05, 250, () => pill(chip || topLabel(it, sc), 250, `rgba(${RC()[1]},.38)`, 'rgba(0,0,0,.3)', 32, TH(sc.theme).accent));
        pop(lt, .2, 360, () => line(sc.lines?.[0], 360, 60));
        pop(lt, .35, 440, () => line(sc.lines?.[1], 440, 64));
    }
    function manyata(lt) { ctx.save(); ctx.globalAlpha = .5 * seg(lt, .5, 1); txt(WD.manyata, W / 2, 1450, 24, '#fff', 500); ctx.restore(); }
    // Chitra ka aana — har rashi ki apni disha (zoom / baayein se / daayein se / neeche se)
    function stage(lt, fn) {
        const e = out(seg(lt, 0, .6)), mode = ENTRY[RI % 4], k = 1 - e;
        ctx.save(); ctx.globalAlpha *= e;
        if (mode === 'left') ctx.translate(-280 * k, 0);
        else if (mode === 'right') ctx.translate(280 * k, 0);
        else if (mode === 'up') ctx.translate(0, 240 * k);
        const s = mode === 'zoom' ? .85 + .15 * e : .95 + .05 * e;
        ctx.translate(W / 2, 930); ctx.scale(s, s); ctx.translate(-W / 2, -930);
        fn(); ctx.restore();
    }

    // ---------------- scenes ----------------
    function drawHook(it, sc, lt, t) {
        pop(lt, .05, 230, () => pill(`${str(it.topic_label)} 2027`, 230, '#ff3d8b', '#ff9b3d', 34));
        pop(lt, .15, 345, () => line(sc.lines?.[0], 345, 84));
        pop(lt, .55, 455, () => line(sc.lines?.[1], 455, 50, '#ffb347'));
        stage(lt, () => {
            if (sc.theme === 'gochar' || sc.theme === 'mix') { wheel(W / 2, 930, 290, lt, t, it, null); return; }
            ctx.save(); ctx.translate(W / 2, 930); ctx.scale(.78, .78); ctx.translate(-W / 2, -930);
            (ILLUS[sc.theme] || ILLUS.mix)(W / 2, 960, lt, t, 'good', it);
            ctx.restore();
            const R = 120, x = W / 2, y = 1330;
            const [rhex, rrgb] = RC();   // rashi ka rang
            glow(x, y, R * 1.8, rrgb, .34);
            ctx.save(); ctx.translate(x, y); ctx.rotate(t * .3 * (RI % 2 ? -1 : 1));
            for (let i = 0; i < 12; i++) { ctx.rotate(Math.PI / 6); ctx.fillStyle = i === 0 ? '#fff' : `rgba(${rrgb},.75)`; ctx.fillRect(-3, -R - 4, 6, 18); }
            ctx.restore();
            circle(x, y, R * .86, 'rgba(20,10,40,.85)'); ctx.strokeStyle = rhex; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(x, y, R * .86, 0, 7); ctx.stroke();
            txt(str(it.rashi_name), x, y - 8, 52, '#fff', 800); txt('2027', x, y + 44, 28, rhex, 800, 'center', UI);
        });
    }

    function drawYog(it, sc, lt, t) {
        header(it, sc, lt);
        stage(lt, () => (ILLUS[sc.theme] || ILLUS.mix)(W / 2, 930, lt, t, 'good', it, null));
        pop(lt, .9, 1335, () => pill('✓ ' + WD.shubh + (str(sc.when) ? ' · ' + str(sc.when) : ''), 1335, '#16a34a', '#22c55e', 36));
        manyata(lt);
    }

    function drawDikkat(it, sc, lt, t) {
        stage(lt, () => {
            if (sc.theme === 'gochar') { wheel(W / 2, 930, 290, lt, t, it, sc.grah); return; }
            (ILLUS[sc.theme] || ILLUS.mix)(W / 2, 930, 9, t, 'care', it, null);
            const g = ctx.createRadialGradient(W / 2, 930, 160, W / 2, 930, 900); g.addColorStop(0, 'rgba(10,8,25,.2)'); g.addColorStop(1, 'rgba(10,8,25,.65)');
            ctx.fillStyle = g; ctx.fillRect(-W, -H, W * 3, H * 3);
            const p = ease(seg(lt, .3, 1.6)), x = lerp(W + 120, 800, p), y = lerp(480, 640, p);
            grahBall(x, y, 70, sc.grah, t);
            if (p > .95) { const r = 100 + 12 * Math.sin(t * 5); ctx.strokeStyle = 'rgba(255,184,77,.8)'; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.stroke(); }
        });
        header(it, sc, lt);
        pop(lt, 1.1, sc.theme === 'gochar' ? 720 : 760, () => { const x = sc.theme === 'gochar' ? W / 2 + 260 : 800; ctx.save(); ctx.font = `800 40px ${FONT}`; const w = ctx.measureText(str(sc.grah_name)).width + 44; ctx.fillStyle = 'rgba(0,0,0,.6)'; rr(x - w / 2, (sc.theme === 'gochar' ? 720 : 760) - 32, w, 64, 32); ctx.fill(); ctx.restore(); txt(str(sc.grah_name), x, sc.theme === 'gochar' ? 721 : 761, 40, '#ffd84d', 800); });
        pop(lt, .9, 1335, () => pill('⚠ ' + WD.care, 1335, '#d97706', '#f59e0b', 36));
        manyata(lt);
    }

    function drawUpay(it, sc, lt, t) {
        header(it, sc, lt, `${WD.upay} ${sc.n || 1}/${sc.of || 1} · ${str(it.rashi_name)} ${WD.rashi}`);
        stage(lt, () => (UPAY[sc.icon] || UPAY.diya)(W / 2, 960, lt, t));
        manyata(lt);
    }

    function drawArea(it, sc, lt, t) {
        header(it, sc, lt, `${sc.n || 1}/3 · ${str(sc.label)}`);
        stage(lt, () => {
            ctx.save(); ctx.translate(W / 2, 930); ctx.scale(.9, .9); ctx.translate(-W / 2, -930);
            (ILLUS[sc.theme] || ILLUS.mix)(W / 2, 930, sc.mood === 'care' ? 9 : lt, t, sc.mood, it, null);
            ctx.restore();
        });
        pop(lt, .9, 1335, () => (sc.mood === 'care' ? pill('⚠ ' + WD.care, 1335, '#d97706', '#f59e0b', 36) : pill('✓ ' + WD.good, 1335, '#16a34a', '#22c55e', 36)));
        manyata(lt);
    }

    function drawCta(it, sc, lt, t) {
        pop(lt, .05, 330, () => line(sc.lines?.[0], 330, 58));
        pop(lt, .2, 420, () => line(sc.lines?.[1], 420, 88));
        const e = back(seg(lt, .3, .8));
        ctx.save(); ctx.translate(W / 2, 770); ctx.scale(e * .62, e * .62); ctx.translate(-W / 2, -770); wheel(W / 2, 770, 290, lt, t, it, null); ctx.restore();
        const followed = lt > 1.7, pulse = followed ? 1 : 1 + .05 * Math.sin(lt * 8);
        pop(lt, .7, 1090, () => {
            ctx.save(); ctx.translate(W / 2, 1090); ctx.scale(pulse, pulse);
            ctx.fillStyle = followed ? '#3a3a4a' : '#3d8bfd'; rr(-260, -66, 520, 132, 30); ctx.fill();
            txt(followed ? 'Following ✓' : 'Follow', 0, 4, 54, '#fff', 800, 'center', UI); ctx.restore();
        });
        const tp = seg(lt, .8, 2.6);
        if (tp > 0 && tp < 1) {
            const m = out(seg(tp, 0, .45)), x = lerp(W / 2 + 260, W / 2 + 120, m), y = lerp(1400, 1100, m);
            if (tp > .5) { const r = seg(tp, .5, 1); ctx.strokeStyle = `rgba(255,216,77,${1 - r})`; ctx.lineWidth = 8; ctx.beginPath(); ctx.arc(W / 2 + 120, 1100, 30 + r * 70, 0, 7); ctx.stroke(); }
            ctx.save(); ctx.globalAlpha = tp > .9 ? (1 - tp) * 10 : 1; circle(x, y, tp > .45 && tp < .6 ? 24 : 30, 'rgba(255,255,255,.92)'); ctx.strokeStyle = '#ff3d8b'; ctx.lineWidth = 6; ctx.stroke(); ctx.restore();
        }
        pop(lt, 2.0, 1292, () => line(sc.share, 1292, 52));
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
        segs.forEach((s, i) => { if (i < n - 1) cuts.push(cuts[i] + Math.max(i === 0 ? 4.2 : 3.8, .6 + str(s).length / 15)); });
        return { total: cuts[n - 1] + Math.max(4, .6 + str(segs[n - 1]).length / 15) + .8, cuts, voiceAt: LEAD };
    }

    function frame(c, it, tl, t) {
        ctx = c;
        FONT = it.language === 'gujarati' ? '"Noto Sans Gujarati", "Noto Sans Devanagari", sans-serif' : '"Noto Sans Devanagari", sans-serif';
        WD = WORD[it.language] || WORD.hindi;
        RI = Math.max(0, Math.min(11, parseInt(it.rashi_index, 10) || 0));
        const cuts = tl.cuts;
        let i = 0; while (i + 1 < cuts.length && t >= cuts[i + 1]) i++;
        const sc = it.scenes[i] || it.scenes[0], lt = t - cuts[i];
        bg(sc.theme, t);
        ({ hook: drawHook, yog: drawYog, dikkat: drawDikkat, upay: drawUpay, area: drawArea, cta: drawCta }[sc.role] || drawYog)(it, sc, lt, t);
        // Scene badalne ka transition — har rashi ka apna (ReelFx), rashi ke rang me
        if (window.ReelFx) window.ReelFx.at(ctx, t, cuts.slice(1), window.ReelFx.KINDS[RI % window.ReelFx.KINDS.length], { color: RC()[0] });
        else if (i > 0) { const f = 1 - seg(lt, 0, .22); if (f > 0) { ctx.fillStyle = `rgba(255,255,255,${.4 * f})`; ctx.fillRect(0, 0, W, H); } }
        if (t > tl.total - .5) { ctx.fillStyle = `rgba(0,0,0,${seg(t, tl.total - .5, tl.total)})`; ctx.fillRect(0, 0, W, H); }
    }

    // Cover = hook ka wo pal jab dono line + chitra dikh rahe hon
    const COVER_T = 2.6;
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

    // Chitra doosre engine (Long Rashifal) ke liye: pehle use(ctx, font, rashi), phir ILLUS / UPAY / ball …
    const art = { use(c, font, ri = 0, lang = 'hindi') { ctx = c; FONT = font; RI = ri; WD = WORD[lang] || WORD.hindi; }, ILLUS, UPAY, ball: grahBall, particles, tattva, flame, coin, heart: heartShape, RASHI };
    return { art, LEAD, speech, timeline, frame, drawCoverAt, coverDataUrl, THEMES: Object.keys(THEMES), UPAY: Object.keys(UPAY) };
})();
</script>
