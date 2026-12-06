{{--
    👮 Police theme — "Gujarat Constable Special 2026" ki dono tarah ki video (Quiz + Jaankari) ka saajha design.
    Ek hi design, ek hi rang: navy + khaki + gold, upar siren ki laal-neeli roshni, shield wale badge,
    neeche peeli "police line" patti aur cartoon constable (aam vardi — kisi sarkari chinh ki nakal nahi).
    Sab kuch canvas par (1080×1920 design coords); bahar ki koi image nahi.
    Zaroorat: CanvasKit (_canvas_kit) pehle load ho.
--}}
<script>
window.PoliceTheme = (function () {
    const K = window.CanvasKit;
    const W = 1080, H = 1920;

    // ---------- Chhote helpers ----------
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeIn = t => Math.pow(clamp(t), 3);
    const easeInOut = t => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const easeBack = t => { t = clamp(t); const c = 1.7; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };
    const str = v => K.str(v).trim();
    const D2R = Math.PI / 180;
    function rng(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    function rgba(hex, a) {
        const n = parseInt(hex.slice(1), 16);
        return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
    }
    function glowDisc(ctx, x, y, r, color, a) {
        const g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, rgba(color, a)); g.addColorStop(1, rgba(color, 0));
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
    }
    function rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); }
    const PARTS = (() => { const r = rng(77); return Array.from({ length: 26 }, () => ({ x: r(), y: r(), s: r(), p: r() * 6.28, v: 0.5 + r() })); })();

    // ---------- Rang ----------
    const C = {
        bg1: '#07142e', bg2: '#16316a',            // navy
        khaki: '#c8a56a', khakiDk: '#a5824a',      // vardi
        gold: '#f6c453',                           // badge
        text: '#ffffff', sub: '#c9d4f2',
        panel: 'rgba(6,14,38,0.86)', outline: 'rgba(4,10,28,0.92)', ink: '#1a1205',
        good: '#22c55e', goodDk: '#15803d', bad: '#ef4444',
        red: '#ff3b3b', blue: '#3b7bff',           // siren
    };
    const CONFETTI = [C.gold, C.khaki, '#ffffff', '#60a5fa', '#4ade80'];

    // Dono video me aane wala text
    const TXT = {
        series: 'ગુજરાત કોન્સ્ટેબલ સ્પેશિયલ ૨૦૨૬',
        tape: 'પોલીસ ભરતી ક્વિઝ   ★   લોકરક્ષક ૨૦૨૬   ★   ',
        note: '* પરીક્ષાની તૈયારી માટે · માહિતી સત્તાવાર સ્ત્રોતથી ચકાસી લેવી',
    };

    // =====================================================================
    //  Shapes
    // =====================================================================
    function shieldPath(ctx, x, y, s) {
        ctx.beginPath();
        ctx.moveTo(x, y - s);
        ctx.lineTo(x + s * 0.82, y - s * 0.66);
        ctx.lineTo(x + s * 0.82, y + s * 0.08);
        ctx.quadraticCurveTo(x + s * 0.78, y + s * 0.66, x, y + s);
        ctx.quadraticCurveTo(x - s * 0.78, y + s * 0.66, x - s * 0.82, y + s * 0.08);
        ctx.lineTo(x - s * 0.82, y - s * 0.66);
        ctx.closePath();
    }
    function star5(ctx, x, y, r, color) {
        ctx.fillStyle = color; ctx.beginPath();
        for (let k = 0; k < 10; k++) { const q = k % 2 ? r * 0.42 : r, a = -Math.PI / 2 + k * Math.PI / 5; ctx.lineTo(x + Math.cos(a) * q, y + Math.sin(a) * q); }
        ctx.closePath(); ctx.fill();
    }
    function star4(ctx, x, y, s, c) {
        ctx.fillStyle = c; ctx.beginPath();
        ctx.moveTo(x, y - s); ctx.quadraticCurveTo(x, y, x + s, y); ctx.quadraticCurveTo(x, y, x, y + s);
        ctx.quadraticCurveTo(x, y, x - s, y); ctx.quadraticCurveTo(x, y, x, y - s); ctx.fill();
    }
    /** Vardi ki baanh wali patti (chevron) — sajawat. */
    function chevrons(ctx, x, y, s, color, n = 3) {
        ctx.save();
        ctx.strokeStyle = color; ctx.lineWidth = s * 0.22; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        for (let k = 0; k < n; k++) {
            const yy = y + k * s * 0.42;
            ctx.beginPath(); ctx.moveTo(x - s * 0.5, yy); ctx.lineTo(x, yy + s * 0.32); ctx.lineTo(x + s * 0.5, yy); ctx.stroke();
        }
        ctx.restore();
    }
    /** ✓ jo p (0→1) ke saath banta hai. */
    function tickMark(ctx, x, y, s, color, p = 1, lw = null) {
        if (p <= 0) return;
        const a = [x - s * 0.45, y + s * 0.02], b = [x - s * 0.12, y + s * 0.36], e = [x + s * 0.5, y - s * 0.34];
        const p1 = clamp(p / 0.4), p2 = clamp((p - 0.4) / 0.6);
        ctx.save();
        ctx.strokeStyle = color; ctx.lineWidth = lw || s * 0.22; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); ctx.moveTo(a[0], a[1]); ctx.lineTo(lerp(a[0], b[0], p1), lerp(a[1], b[1], p1));
        if (p2 > 0) ctx.lineTo(lerp(b[0], e[0], p2), lerp(b[1], e[1], p2));
        ctx.stroke();
        ctx.restore();
    }
    function crossMark(ctx, x, y, s, color, lw = null) {
        ctx.save();
        ctx.strokeStyle = color; ctx.lineWidth = lw || s * 0.22; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(x - s * 0.36, y - s * 0.36); ctx.lineTo(x + s * 0.36, y + s * 0.36);
        ctx.moveTo(x + s * 0.36, y - s * 0.36); ctx.lineTo(x - s * 0.36, y + s * 0.36); ctx.stroke();
        ctx.restore();
    }

    const CONF = (() => { const r = rng(4242); return Array.from({ length: 90 }, () => ({ a: -Math.PI * r(), v: 500 + r() * 1100, rot: r() * 6, w: 14 + r() * 16, dx: (r() - 0.5) * 700 })); })();
    function confetti(ctx, x, y, k) {
        if (k < 0 || k > 2.6) return;
        CONF.forEach((q, i) => {
            const px = x + q.dx * 0.35 + Math.cos(q.a) * q.v * k * (1 - 0.22 * k);
            const py = y + Math.sin(q.a) * q.v * k + 950 * k * k;
            ctx.save();
            ctx.globalAlpha = clamp(1.9 - k * 0.8);
            ctx.translate(px, py); ctx.rotate(q.rot + k * 7); ctx.scale(1, Math.cos(k * 9 + q.rot));
            if (i % 5 === 0) star5(ctx, 0, 0, q.w * 0.7, C.gold);
            else { ctx.fillStyle = CONFETTI[i % CONFETTI.length]; ctx.fillRect(-q.w / 2, -q.w / 4, q.w, q.w / 2); }
            ctx.restore();
        });
    }

    // =====================================================================
    //  Shabd-dar-shabd text (awaaz ke saath shabd chamakte hain)
    // =====================================================================
    function layoutWords(ctx, text, maxW, maxH, size, minSize, lhK = 1.3) {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        for (let s = size; ; s -= 2) {
            ctx.font = K.font(s);
            const space = ctx.measureText(' ').width, lines = [];
            let line = [], w = 0;
            words.forEach((wd, i) => {
                const ww = ctx.measureText(wd).width;
                if (line.length && w + space + ww > maxW) { lines.push({ idx: line, w }); line = []; w = 0; }
                w += (line.length ? space : 0) + ww;
                line.push(i);
            });
            if (line.length) lines.push({ idx: line, w });
            if (lines.length * s * lhK <= maxH || s <= minSize) return { words, lines, size: s, lh: s * lhK, space };
        }
    }
    /** start..end ke beech kaun sa shabd bola ja raha hai (akshar ke anupaat me). -1 = abhi shuru nahi. */
    function spokenIndex(words, t, start, end) {
        if (t < start) return -1;
        if (t >= end) return words.length - 1;
        const tot = words.reduce((a, w) => a + w.length + 1, 0), f = (t - start) / Math.max(0.2, end - start);
        let acc = 0, cur = 0;
        words.forEach((w, i) => { if (acc / tot <= f) cur = i; acc += w.length + 1; });
        return cur;
    }
    function drawWords(ctx, L, cx, cy, cur, align = 'center', left = 0) {
        ctx.save();
        ctx.font = K.font(L.size); ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        const y0 = cy - ((L.lines.length - 1) * L.lh) / 2;
        L.lines.forEach((ln, li) => {
            let x = align === 'center' ? cx - ln.w / 2 : left;
            ln.idx.forEach(i => {
                ctx.globalAlpha = i <= cur ? 1 : 0.42;
                ctx.fillStyle = i === cur ? C.gold : C.text;
                ctx.fillText(L.words[i], x, y0 + li * L.lh);
                x += ctx.measureText(L.words[i]).width + L.space;
            });
        });
        ctx.restore();
    }

    // =====================================================================
    //  👮 Mascot — cartoon constable
    // =====================================================================
    const ARM = { U: 80, F: 95 };
    // r / l = [upari baanh, nichli baanh] ke kon (degree; 0 = baahar ki taraf, 90 = neeche)
    const POSES = {
        rest:   { r: [100, 95],   l: [100, 95], eyes: [0, 0],      mouth: 'smile' },
        wave:   { r: [-60, -95],  l: [100, 95], eyes: [0, 0],      mouth: 'open' },
        point:  { r: [15, 5],     l: [100, 95], eyes: [0.7, 0.3],  mouth: 'smile', finger: true },
        think:  { r: [95, -125],  l: [100, 95], eyes: [0.5, -0.8], mouth: 'hmm', brow: true },
        salute: { r: [-50, -140], l: [100, 95], eyes: [0, 0],      mouth: 'smile', happy: true },
        down:   { r: [60, 75],    l: [100, 95], eyes: [0.4, 0.8],  mouth: 'open', finger: true },
        fist:   { r: [-42, -108], l: [100, 95], eyes: [0, 0],      mouth: 'open' },                    // mutthi upar — "kar dikhao"
        cheer:  { r: [-62, -100], l: [-62, -100], eyes: [0, 0],    mouth: 'open', happy: true },       // dono haath upar
    };
    const SKIN = '#e2a877', SKIN_DK = '#c98b5c', NAVY = '#1d2947', DARK = '#2a1d14';
    function arm(ctx, side, a, finger, wob = 0) {
        const sx = side * 100, sy = -150;
        const a1 = a[0] * D2R, a2 = (a[1] + wob) * D2R;
        const ex = sx + side * ARM.U * Math.cos(a1), ey = sy + ARM.U * Math.sin(a1);
        const hx = ex + side * ARM.F * Math.cos(a2), hy = ey + ARM.F * Math.sin(a2);
        ctx.strokeStyle = C.khakiDk; ctx.lineWidth = 52; ctx.beginPath(); ctx.moveTo(sx, sy); ctx.lineTo(ex, ey); ctx.stroke();
        ctx.strokeStyle = C.khaki; ctx.lineWidth = 44; ctx.beginPath(); ctx.moveTo(sx, sy); ctx.lineTo(ex, ey); ctx.stroke();
        ctx.strokeStyle = SKIN; ctx.lineWidth = 34; ctx.beginPath(); ctx.moveTo(ex, ey); ctx.lineTo(hx, hy); ctx.stroke();
        if (finger) {
            ctx.lineWidth = 15; ctx.beginPath(); ctx.moveTo(hx, hy);
            ctx.lineTo(hx + side * 46 * Math.cos(a2), hy + 46 * Math.sin(a2)); ctx.stroke();
        }
        ctx.fillStyle = SKIN; ctx.beginPath(); ctx.arc(hx, hy, 25, 0, Math.PI * 2); ctx.fill();
    }
    /** pose = { from, to, p } — baanh pichhle pose se naye pose me dheere jaati hai. (x, y) = seene ka nichla beech. */
    function mascot(ctx, x, y, s, pose, t) {
        const A = POSES[pose.from] || POSES.rest, B = POSES[pose.to] || POSES.rest, p = easeOut(pose.p);
        const ang = k => [lerp(A[k][0], B[k][0], p), lerp(A[k][1], B[k][1], p)];
        const hy = -258;
        ctx.save();
        ctx.translate(x, y); ctx.scale(s, s);
        ctx.translate(0, Math.sin(t * 2.2) * 4);
        ctx.lineJoin = 'round'; ctx.lineCap = 'round';

        // Dhad (khaki vardi)
        const tg = ctx.createLinearGradient(-150, 0, 150, 0);
        tg.addColorStop(0, C.khakiDk); tg.addColorStop(0.5, C.khaki); tg.addColorStop(1, C.khakiDk);
        ctx.fillStyle = tg;
        ctx.beginPath(); ctx.moveTo(-152, 40); ctx.lineTo(-138, -112); ctx.quadraticCurveTo(-126, -168, -62, -176);
        ctx.lineTo(62, -176); ctx.quadraticCurveTo(126, -168, 138, -112); ctx.lineTo(152, 40); ctx.closePath(); ctx.fill();
        ctx.fillStyle = SKIN_DK; ctx.fillRect(-30, -200, 60, 44);
        ctx.fillStyle = C.khakiDk;
        [-1, 1].forEach(d => { ctx.beginPath(); ctx.moveTo(0, -148); ctx.lineTo(d * 66, -182); ctx.lineTo(d * 40, -116); ctx.closePath(); ctx.fill(); });
        ctx.strokeStyle = 'rgba(90,65,30,0.5)'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(0, -146); ctx.lineTo(0, 40); ctx.stroke();
        ctx.fillStyle = '#7a5a2e'; [-108, -58, -8].forEach(by => { ctx.beginPath(); ctx.arc(0, by, 6, 0, Math.PI * 2); ctx.fill(); });
        ctx.strokeStyle = 'rgba(90,65,30,0.55)'; ctx.lineWidth = 4;
        [-1, 1].forEach(d => {
            rr(ctx, d * 68 - 34, -104, 68, 64, 8); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(d * 68 - 34, -84); ctx.lineTo(d * 68, -74); ctx.lineTo(d * 68 + 34, -84); ctx.stroke();
        });
        ctx.fillStyle = '#111827'; rr(ctx, 42, -126, 54, 14, 3); ctx.fill();                                   // naam ki patti
        ctx.strokeStyle = '#c0392b'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(-104, -166); ctx.quadraticCurveTo(-124, -108, -72, -100); ctx.stroke(); // seeti ki dori
        [-1, 1].forEach(d => {                                                                                 // kandhe ki patti
            ctx.save(); ctx.translate(d * 100, -168); ctx.rotate(d * 0.16);
            ctx.fillStyle = NAVY; rr(ctx, -34, -12, 68, 24, 6); ctx.fill();
            ctx.fillStyle = '#e5c15a'; [-20, -4, 12].forEach(q => ctx.fillRect(q, -4, 8, 8));
            ctx.restore();
        });

        // Sir
        ctx.fillStyle = SKIN_DK; [-1, 1].forEach(d => { ctx.beginPath(); ctx.arc(d * 80, hy + 8, 15, 0, Math.PI * 2); ctx.fill(); });
        ctx.fillStyle = DARK;
        [-1, 1].forEach(d => { ctx.beginPath(); ctx.moveTo(d * 58, hy - 56); ctx.quadraticCurveTo(d * 92, hy - 30, d * 79, hy + 10); ctx.lineTo(d * 68, hy - 4); ctx.closePath(); ctx.fill(); });
        ctx.fillStyle = SKIN; ctx.beginPath(); ctx.arc(0, hy, 80, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = 'rgba(214,110,90,0.28)'; [-1, 1].forEach(d => { ctx.beginPath(); ctx.arc(d * 50, hy + 30, 15, 0, Math.PI * 2); ctx.fill(); });
        const blink = ((t + 1.7) % 3.4) < 0.12, [lx, ly] = B.eyes;   // pehli palak 1.7 sec par — pehle frame (cover) me aankhein khuli
        [-1, 1].forEach(d => {
            const ex = d * 30, ey = hy + 4;
            if (B.happy) { ctx.strokeStyle = DARK; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(ex, ey + 6, 13, Math.PI * 1.12, Math.PI * 1.88); ctx.stroke(); return; }
            ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.ellipse(ex, ey, 14, blink ? 2 : 16, 0, 0, Math.PI * 2); ctx.fill();
            if (!blink) {
                ctx.fillStyle = DARK; ctx.beginPath(); ctx.arc(ex + lx * 5, ey + ly * 5, 7.5, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(ex + lx * 5 + 2.5, ey + ly * 5 - 3, 2.5, 0, Math.PI * 2); ctx.fill();
            }
        });
        ctx.strokeStyle = DARK; ctx.lineWidth = 6;
        [-1, 1].forEach(d => {
            const up = B.brow && d === 1 ? -7 : 0;
            ctx.beginPath(); ctx.moveTo(d * 46, hy - 20 + up); ctx.quadraticCurveTo(d * 30, hy - 28 + up, d * 16, hy - 21 + up); ctx.stroke();
        });
        ctx.strokeStyle = SKIN_DK; ctx.lineWidth = 4; ctx.beginPath(); ctx.moveTo(-3, hy + 16); ctx.quadraticCurveTo(6, hy + 26, -4, hy + 30); ctx.stroke();
        ctx.strokeStyle = DARK; ctx.lineWidth = 10;                                                             // moonchh
        [-1, 1].forEach(d => { ctx.beginPath(); ctx.moveTo(0, hy + 40); ctx.quadraticCurveTo(d * 20, hy + 36, d * 36, hy + 48); ctx.stroke(); });
        const my = hy + 58;
        if (B.mouth === 'open') { ctx.fillStyle = '#7a1f1f'; ctx.beginPath(); ctx.ellipse(0, my - 2, 18, 12, 0, 0, Math.PI); ctx.fill(); }
        else if (B.mouth === 'hmm') { ctx.strokeStyle = DARK; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(-12, my + 2); ctx.lineTo(14, my - 3); ctx.stroke(); }
        else { ctx.strokeStyle = DARK; ctx.lineWidth = 5; ctx.beginPath(); ctx.arc(0, my - 14, 20, Math.PI * 0.2, Math.PI * 0.8); ctx.stroke(); }

        // Topi (khaki, kaali patti, sunehra sitara)
        const cg = ctx.createLinearGradient(0, -420, 0, -336);
        cg.addColorStop(0, '#d2b178'); cg.addColorStop(1, '#a98652');
        ctx.fillStyle = cg;
        ctx.beginPath(); ctx.moveTo(-96, -334); ctx.bezierCurveTo(-152, -350, -122, -420, 0, -420);
        ctx.bezierCurveTo(122, -420, 152, -350, 96, -334); ctx.closePath(); ctx.fill();
        ctx.fillStyle = DARK; rr(ctx, -96, -340, 192, 34, 8); ctx.fill();
        ctx.fillStyle = '#17110c'; ctx.beginPath(); ctx.moveTo(-96, -308); ctx.quadraticCurveTo(0, -268, 96, -308); ctx.quadraticCurveTo(0, -318, -96, -308); ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.22)'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(-70, -300); ctx.quadraticCurveTo(0, -278, 70, -300); ctx.stroke();
        ctx.fillStyle = '#e9c15a'; ctx.beginPath(); ctx.arc(0, -366, 21, 0, Math.PI * 2); ctx.fill();
        star5(ctx, 0, -366, 13, '#8a5a12');

        // Baahein (sir ke upar — salaami / soch me haath chehre tak jaata hai)
        arm(ctx, -1, ang('l'), false);
        arm(ctx, 1, ang('r'), B.finger && pose.p > 0.5, pose.to === 'wave' ? Math.sin(t * 9) * 20 : 0);

        // Soch ke "?" bulbule
        if (pose.to === 'think') {
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            [[100, -410, 40], [142, -470, 54], [190, -545, 70]].forEach(([qx, qy, qs], i) => {
                const ph = (t * 0.8 + i * 0.33) % 1;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * pose.p;
                ctx.font = K.font(qs); ctx.fillStyle = C.gold;
                ctx.fillText('?', qx, qy - ph * 22);
            });
            ctx.globalAlpha = 1;
        }
        ctx.restore();
    }
    // =====================================================================
    //  🏃 Khiladi (daud) — jaankari video ki daud-patti aur motivation ke "run" icon me
    // =====================================================================
    /** (x, y) = pairon ki zameen. win = jeet (haath upar, uchhal). */
    function runner(ctx, x, y, s, t, win) {
        const ph = t * 11, hop = win ? Math.abs(Math.sin(t * 7)) * 14 : Math.abs(Math.sin(ph)) * 5;
        ctx.save();
        ctx.translate(x, y - hop * s); ctx.scale(s, s);
        ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        const hip = [0, -62], sh = [win ? 0 : 9, -106], head = [win ? 0 : 14, -130];
        const limb = (from, a1, l1, a2, l2, w, col, shoe) => {
            const k = [from[0] + Math.sin(a1) * l1, from[1] + Math.cos(a1) * l1], e = [k[0] + Math.sin(a2) * l2, k[1] + Math.cos(a2) * l2];
            ctx.strokeStyle = col; ctx.lineWidth = w;
            ctx.beginPath(); ctx.moveTo(from[0], from[1]); ctx.lineTo(k[0], k[1]); ctx.lineTo(e[0], e[1]); ctx.stroke();
            if (shoe) { ctx.strokeStyle = C.gold; ctx.lineWidth = w + 1; ctx.beginPath(); ctx.moveTo(e[0] - 2, e[1]); ctx.lineTo(e[0] + 13, e[1] + 1); ctx.stroke(); }
        };
        const leg = (q, col) => {
            if (win) { limb(hip, q ? -0.16 : 0.16, 31, q ? -0.1 : 0.1, 31, 13, col, true); return; }
            const a = 0.95 * Math.sin(ph + q), b = a - 0.3 - 1.0 * Math.max(0, Math.sin(ph + q - 1.9));
            limb(hip, a, 31, b, 31, 13, col, true);
        };
        const arm = (q, col) => {
            if (win) { limb(sh, Math.PI + (q ? 0.55 : -0.55), 24, Math.PI + (q ? 0.25 : -0.25), 22, 10, col, false); return; }
            const a = -0.9 * Math.sin(ph + q);
            limb(sh, a, 23, a + 1.35, 21, 10, col, false);
        };
        leg(Math.PI, SKIN_DK); arm(Math.PI, SKIN_DK);                              // peeche wale ang (thode gehre)
        ctx.strokeStyle = '#f8fafc'; ctx.lineWidth = 27; ctx.beginPath(); ctx.moveTo(hip[0], hip[1] - 6); ctx.lineTo(sh[0], sh[1] + 4); ctx.stroke();   // ganji
        ctx.strokeStyle = C.gold; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(hip[0] - 9, hip[1] - 26); ctx.lineTo(sh[0] + 9, sh[1] + 22); ctx.stroke();
        ctx.strokeStyle = NAVY; ctx.lineWidth = 28; ctx.beginPath(); ctx.moveTo(hip[0], hip[1] - 4); ctx.lineTo(hip[0], hip[1] + 6); ctx.stroke();        // nikkar
        ctx.fillStyle = SKIN; ctx.beginPath(); ctx.arc(head[0], head[1], 17, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = DARK; ctx.beginPath(); ctx.arc(head[0] - 2, head[1] - 4, 17, Math.PI * 0.95, Math.PI * 1.9); ctx.fill();
        leg(0, SKIN); arm(0, SKIN);
        ctx.restore();
    }

    /** seq = [[samay, pose], …] se t par pose (pichhle se naye me 0.35 sec ka badlaav). */
    function poseFrom(seq, t) {
        let k = 0;
        seq.forEach((s, i) => { if (t >= s[0]) k = i; });
        return { from: seq[Math.max(0, k - 1)][1], to: seq[k][1], p: k === 0 ? 1 : clamp((t - seq[k][0]) / 0.35) };
    }

    // =====================================================================
    //  Background, patti, panel, badge
    // =====================================================================
    function background(ctx, t) {
        const g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, C.bg1); g.addColorStop(0.5, C.bg2); g.addColorStop(1, C.bg1);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

        // Khaki ki tirchhi dhaariyan (dheere chalti)
        ctx.save();
        ctx.strokeStyle = rgba(C.khaki, 0.075); ctx.lineWidth = 46;
        const off = (t * 36) % 184;
        for (let x = -H; x < W + H; x += 184) { ctx.beginPath(); ctx.moveTo(x + off, 0); ctx.lineTo(x + off - H * 0.7, H); ctx.stroke(); }
        ctx.restore();

        // Bada shield (halka) + sitara
        ctx.save();
        ctx.globalAlpha = 0.065 + 0.015 * Math.sin(t * 1.2);
        shieldPath(ctx, 540, 1050, 450); ctx.fillStyle = '#ffffff'; ctx.fill();
        ctx.globalAlpha = 0.05; star5(ctx, 540, 1010, 190, C.bg1);
        ctx.restore();

        // Siren: laal aur neeli roshni baari-baari
        const a = 0.5 + 0.5 * Math.sin(t * 5.2), b = 1 - a;
        glowDisc(ctx, 0, 0, 640, C.red, 0.44 * a);
        glowDisc(ctx, W, 0, 640, C.blue, 0.44 * b);
        glowDisc(ctx, -120, 760, 460, C.red, 0.13 * a);
        glowDisc(ctx, W + 120, 760, 460, C.blue, 0.13 * b);
        // Upar light-bar
        const bw = 440, bh = 36, bx = 540 - bw / 2, by = 30;
        rr(ctx, bx - 10, by - 7, bw + 20, bh + 14, 16); ctx.fillStyle = '#060b18'; ctx.fill();
        ctx.save();
        ctx.shadowBlur = 40;
        ctx.shadowColor = C.red; rr(ctx, bx, by, bw / 2 - 34, bh, 10); ctx.fillStyle = rgba(C.red, 0.3 + 0.7 * a); ctx.fill();
        ctx.shadowColor = C.blue; rr(ctx, bx + bw / 2 + 34, by, bw / 2 - 34, bh, 10); ctx.fillStyle = rgba(C.blue, 0.3 + 0.7 * b); ctx.fill();
        ctx.restore();
        rr(ctx, 540 - 28, by - 3, 56, bh + 6, 8); ctx.fillStyle = '#cbd5e1'; ctx.fill();

        // 🏙 Neeche shehar ki 3 parten (parallax) — door wali dheere, paas wali tez, jalti khidkiyan
        if (window.ReelParallax) window.ReelParallax.scene(ctx, t, { kind: 'city', top: 1440, gap: 100, colors: ['#17306a', '#0f2252', '#09163a'], mist: '#3b5ba8', lights: true, speed: 0.8, seed: 3 });

        // Uthte sunehre sitare
        PARTS.forEach(q => {
            const y = ((q.y * H - t * 28 * q.v) % H + H) % H;
            ctx.globalAlpha = 0.22 + 0.3 * (0.5 + 0.5 * Math.sin(t * 2 + q.p));
            star4(ctx, q.x * W, y, 5 + q.s * 8, C.gold);
        });
        ctx.globalAlpha = 1;
    }

    /** Neeche "police line" jaisi peeli patti — likha hua dheere sarakta hai (sirf sajawat, theme ke liye). */
    function tape(ctx, t, text = TXT.tape) {
        ctx.save();
        ctx.translate(540, 1572); ctx.rotate(-0.028);
        ctx.shadowColor = 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 8;
        ctx.fillStyle = '#e9b93a'; ctx.fillRect(-640, -31, 1280, 62);
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
        ctx.fillStyle = C.ink; ctx.fillRect(-640, -31, 1280, 5); ctx.fillRect(-640, 26, 1280, 5);
        ctx.beginPath(); ctx.rect(-640, -26, 1280, 52); ctx.clip();
        ctx.font = K.font(32); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        const uw = ctx.measureText(text).width, off = (t * 64) % uw;
        for (let x = -640 - off; x < 640; x += uw) ctx.fillText(text, x, 2);
        ctx.restore();
    }

    /** Navy panel, sunehri kinaari. label diya ho to upar khaki naam-patti + kone me chevron. */
    function panel(ctx, r, label = '') {
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.5)'; ctx.shadowBlur = 36; ctx.shadowOffsetY = 12;
        rr(ctx, r.x, r.y, r.w, r.h, 34); ctx.fillStyle = C.panel; ctx.fill();
        ctx.restore();
        rr(ctx, r.x, r.y, r.w, r.h, 34); ctx.strokeStyle = C.gold; ctx.lineWidth = 4; ctx.stroke();
        rr(ctx, r.x + 10, r.y + 10, r.w - 20, r.h - 20, 26); ctx.strokeStyle = rgba(C.khaki, 0.35); ctx.lineWidth = 2; ctx.stroke();
        if (label) {
            ctx.font = K.font(34);
            const tw = Math.max(160, ctx.measureText(label).width + 56);
            rr(ctx, r.x + 36, r.y - 30, tw, 60, 14); ctx.fillStyle = C.khaki; ctx.fill();
            ctx.strokeStyle = C.ink; ctx.lineWidth = 2; ctx.stroke();
            ctx.fillStyle = C.ink; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(label, r.x + 36 + tw / 2, r.y + 1);
            chevrons(ctx, r.x + r.w - 64, r.y + 22, 40, rgba(C.gold, 0.55));
        }
    }

    /**
     * Upar-daaye ka shield. st = { glyph: '?' | '★' …, think: tez dhadke, done: hara ✓, k: done se second }
     */
    function emblem(ctx, cx, cy, r, st, t) {
        ctx.save();
        ctx.translate(cx, cy);
        ctx.save();
        ctx.rotate(t * 0.35);
        ctx.fillStyle = rgba(st.done ? C.good : C.gold, 0.13);
        for (let k = 0; k < 12; k++) { ctx.rotate(Math.PI / 6); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-22, -r * 1.75); ctx.lineTo(22, -r * 1.75); ctx.closePath(); ctx.fill(); }
        ctx.restore();
        const beat = st.done ? 1 + 0.08 * Math.sin(clamp(st.k / 0.5) * Math.PI) : 1 + (st.think ? 0.05 : 0.02) * Math.sin(t * (st.think ? 9 : 3));
        ctx.scale(beat, beat);
        ctx.shadowColor = st.done ? C.good : C.gold; ctx.shadowBlur = st.done ? 46 : 26;
        shieldPath(ctx, 0, 0, r);
        const g = ctx.createLinearGradient(0, -r, 0, r);
        if (st.done) { g.addColorStop(0, C.good); g.addColorStop(1, C.goodDk); } else { g.addColorStop(0, '#22407f'); g.addColorStop(1, '#0a1838'); }
        ctx.fillStyle = g; ctx.fill();
        ctx.shadowBlur = 0; ctx.shadowColor = 'transparent';
        ctx.strokeStyle = st.done ? '#bbf7d0' : C.gold; ctx.lineWidth = 7; ctx.stroke();
        shieldPath(ctx, 0, 0, r - 16); ctx.strokeStyle = rgba(st.done ? '#ffffff' : C.khaki, 0.5); ctx.lineWidth = 2.5; ctx.stroke();
        if (st.done) tickMark(ctx, 0, 0, r * 1.05, '#ffffff', st.k / 0.4);
        else if (st.glyph === '★') star5(ctx, 0, 0, r * 0.52, C.gold);
        else {
            ctx.rotate(Math.sin(t * (st.think ? 6 : 2)) * (st.think ? 0.12 : 0.05));
            ctx.fillStyle = C.gold; ctx.font = K.font(r * 1.25); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(st.glyph || '?', 0, 2);
        }
        ctx.restore();
    }

    function seriesBadge(ctx) {
        ctx.save();
        ctx.font = K.font(34);
        const tw = ctx.measureText(TXT.series).width, w = tw + 118, h = 66, Y = 186, x = 540 - w / 2, y = Y - h / 2;   // Y: Reels ke upar wale "Reels"/camera se neeche (ReelSafe.ZONE.top)
        ctx.shadowColor = 'rgba(0,0,0,0.4)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 6;
        rr(ctx, x, y, w, h, h / 2); ctx.fillStyle = 'rgba(5,12,34,0.88)'; ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
        ctx.strokeStyle = C.gold; ctx.lineWidth = 3; ctx.stroke();
        shieldPath(ctx, x + 46, Y, 24); ctx.fillStyle = C.gold; ctx.fill();
        star5(ctx, x + 46, Y - 2, 11, C.ink);
        ctx.fillStyle = C.text; ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        ctx.fillText(TXT.series, x + 84, Y + 2);
        ctx.restore();
    }
    function chip(ctx, text, x, y, sc) {
        ctx.save();
        ctx.translate(x, y); ctx.scale(sc, sc);
        ctx.font = K.font(38);
        const w = Math.min(520, ctx.measureText(text).width + 64), h = 70;
        rr(ctx, -w / 2, -h / 2, w, h, h / 2); ctx.fillStyle = rgba(C.khaki, 0.22); ctx.fill();
        ctx.strokeStyle = C.khaki; ctx.lineWidth = 3; ctx.stroke();
        ctx.fillStyle = C.text; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, text, w - 44, 38, 22);
        ctx.fillText(text, 0, 2);
        ctx.restore();
    }
    /** Cover ki badi line(ein) — pehle frame par bhi dikhti hain (halka "punch"), taaki pehla frame hi cover lage. */
    function hookBlock(ctx, text, t, a, still) {
        if (a <= 0.01) return;
        ctx.save();
        ctx.globalAlpha *= a;
        // maxW 900 + punch 1.1 → sabse chaudi line bhi pehle frame par kinare se nahi katti
        const r = K.fit(ctx, text, { maxW: 900, maxH: 400, size: 116, minSize: 60, lineHeight: 1.22 });
        const y0 = 575 - ((r.lines.length - 1) * r.lh) / 2;
        r.lines.forEach((ln, i) => {
            const p = still ? 1 : clamp((t - i * 0.12) / 0.3);
            const sc = lerp(1.1, 1, easeOut(p)) * (still ? 1 : 1 + 0.012 * Math.sin(t * 3 + i));
            ctx.save();
            ctx.translate(540, y0 + i * r.lh - (1 - a) * 170); ctx.scale(sc, sc);
            ctx.font = K.font(r.size); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.lineJoin = 'round'; ctx.lineWidth = r.size / 6; ctx.strokeStyle = C.outline; ctx.strokeText(ln, 0, 0);
            ctx.fillStyle = i % 2 ? C.gold : C.text; ctx.fillText(ln, 0, 0);
            ctx.restore();
        });
        ctx.restore();
    }
    /** Cover par mascot ke aas-paas tairte chinh ("?" quiz me, "★" jaankari me). */
    function floaters(ctx, glyph, t, a) {
        if (a <= 0.01) return;
        ctx.save();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = C.gold;
        [[190, 900, 96, -0.25], [900, 880, 120, 0.22], [130, 1130, 74, 0.12], [960, 1150, 84, -0.14], [300, 800, 60, 0.3], [790, 790, 66, -0.3]].forEach(([x, y, s, rot], i) => {
            ctx.save();
            ctx.translate(x, y + Math.sin(t * 2 + i * 1.3) * 14); ctx.rotate(rot + Math.sin(t * 1.4 + i) * 0.08);
            ctx.globalAlpha = a * (0.55 + 0.35 * Math.sin(t * 2.4 + i));
            if (glyph === '★') star5(ctx, 0, 0, s * 0.42, C.gold);
            else { ctx.font = K.font(s); ctx.fillText(glyph, 0, 0); }
            ctx.restore();
        });
        ctx.restore();
    }
    /**
     * Chhoti soochna (taiyari ke liye — sarkari strot se jaanch lein). Pehle sabse neeche thi, par wahan Reels ka
     * caption aa jaata hai — ab series badge ke theek neeche (ReelSafe ZONE ke andar).
     */
    function footNote(ctx) {
        ctx.save();
        ctx.globalAlpha = 0.6; ctx.fillStyle = C.sub; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, TXT.note, 820, 22, 16, 'normal');
        ctx.fillText(TXT.note, 540, 238);
        ctx.restore();
    }

    return {
        W, H, C, TXT, clamp, lerp, easeOut, easeIn, easeInOut, easeBack, str, rgba, glowDisc, rr,
        shieldPath, star5, star4, chevrons, tickMark, crossMark, confetti,
        layoutWords, spokenIndex, drawWords, mascot, poseFrom, runner,
        background, tape, panel, emblem, seriesBadge, chip, hookBlock, floaters, footNote,
    };
})();
</script>
