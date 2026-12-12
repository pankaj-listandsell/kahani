{{--
    🎬 Animated Katha engine — har frame canvas par (1080×1920 design coords), phir
    WebCodecs (H.264) + mp4-muxer se MP4. WebCodecs na ho to MediaRecorder (webm, real-time).
    Timing: { seconds, starts[] } — starts = har segment (intro, overview, items…, outro) ka shuru (sec).
    Saari drawing yahin hai (koi bahar ki image nahi) — isliye har topic par alag rang/vastu/icon.
--}}
<script>
window.ToonEngine = (function () {
    const K = window.CanvasKit;
    const W = 1080, H = 1920, FPS = 30;

    // ---------- Rang ----------
    const THEMES = {
        night:   { sky: ['#070d24', '#15204d', '#2d2c5e'], cloud: 'rgba(120,130,190,0.16)', hill: '#10163a', temple: '#0a0e26', floor: ['#14111f', '#040308'], moon: '#fff3cf', glow: 'rgba(255,214,140,', accent: '#f4b942' },
        saffron: { sky: ['#1d0d22', '#5e2a2d', '#c86a32'], cloud: 'rgba(255,170,110,0.15)', hill: '#2b1418', temple: '#1f0d12', floor: ['#1c0f0c', '#060303'], moon: '#ffe9b0', glow: 'rgba(255,190,110,', accent: '#ffb547' },
        crimson: { sky: ['#1a0610', '#4d0f22', '#8f2a2a'], cloud: 'rgba(255,120,120,0.14)', hill: '#260812', temple: '#1b050c', floor: ['#1a0709', '#050203'], moon: '#ffe2c4', glow: 'rgba(255,170,130,', accent: '#ffc14d' },
        forest:  { sky: ['#03140f', '#0d3326', '#2e5b3c'], cloud: 'rgba(170,230,190,0.13)', hill: '#06231a', temple: '#041a13', floor: ['#07150e', '#020604'], moon: '#f6f4d2', glow: 'rgba(230,240,170,', accent: '#e9d26a' },
        // 🎨 Naye rang
        royal:   { sky: ['#050a2e', '#13236b', '#2f3f9e'], cloud: 'rgba(150,170,255,0.14)', hill: '#0a1446', temple: '#060c30', floor: ['#0b1030', '#03040e'], moon: '#fff1c2', glow: 'rgba(255,215,130,', accent: '#ffcf4a' },
        lotus:   { sky: ['#1e0618', '#5a1446', '#b23a7a'], cloud: 'rgba(255,160,210,0.15)', hill: '#300a26', temple: '#22061b', floor: ['#1c0816', '#060206'], moon: '#ffe6f0', glow: 'rgba(255,190,220,', accent: '#ffb3d1' },
        peacock: { sky: ['#021418', '#07414a', '#0f7a78'], cloud: 'rgba(140,240,230,0.13)', hill: '#04262b', temple: '#031b1f', floor: ['#051416', '#010506'], moon: '#f0ffe8', glow: 'rgba(190,255,220,', accent: '#5ee0c0' },
        sunrise: { sky: ['#24123e', '#a3416a', '#f59a5b'], cloud: 'rgba(255,200,160,0.18)', hill: '#3a1636', temple: '#2a0f28', floor: ['#1f0d1c', '#070307'], moon: '#fff4d6', glow: 'rgba(255,210,150,', accent: '#ffd166' },
    };
    const COLORS = {
        water: '#5ec8ff', milk: '#f7f3ea', ghee: '#f4c14e', honey: '#e39a2a', red: '#ec5a4f',
        green: '#5ccb6c', purple: '#ab82f5', orange: '#ff9a3c', pink: '#f585b8', sky: '#93d8ff',
    };
    const GOLD = '#f6c453';
    const TEXT = {
        hindi:   { note: '* धार्मिक मान्यताओं पर आधारित · परिणाम की गारंटी नहीं', ask: 'आप कौन सा चुनेंगे? कमेंट करें' },
        gujarati: { note: '* ધાર્મિક માન્યતાઓ પર આધારિત · પરિણામની ગેરંટી નથી', ask: 'તમે કયું પસંદ કરશો? કમેન્ટ કરો' },
        english: { note: '* Based on traditional beliefs · results not guaranteed', ask: 'Which one will you choose? Comment' },
    };
    const L = lang => TEXT[lang] || TEXT.hindi;
    const DIGITS = { hindi: '०१२३४५६७८९', gujarati: '૦૧૨૩૪૫૬૭૮૯' };
    const num = (n, lang) => DIGITS[lang] ? String(n).replace(/\d/g, d => DIGITS[lang][d]) : String(n);
    const theme = it => THEMES[it.theme] || THEMES.night;
    const colorOf = item => COLORS[item && item.color] || GOLD;

    // ---------- Chhote helpers ----------
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeInOut = t => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const easeBack = t => { t = clamp(t); const c = 1.7; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };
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
    const segments = it => [it.intro, it.overview, ...(it.items || []).map(x => x.line), it.outro].map(s => K.str(s).trim() || '…');

    // Layout (design coords)
    // Reels: upar 160 tak "Reels"/camera, 1480 se neeche naam + caption — tag, subtitle aur soochna isi ke andar (ReelSafe.ZONE)
    const Y = { tag: 182, header: 262, vig: 560, result: 790, floor: 1235, base: 1262, sub: 1368, note: 1462 };
    const HERO_X = 575;

    // ---------- Background ----------
    const STARS = (() => { const r = rng(7); return Array.from({ length: 90 }, () => ({ x: r() * W, y: r() * 1100, s: 1.2 + r() * 2.6, p: r() * 6.28, sp: 0.8 + r() * 1.6 })); })();
    const FLIES = (() => { const r = rng(21); return Array.from({ length: 16 }, () => ({ x: r() * W, y: 700 + r() * 600, p: r() * 6.28, sp: 0.4 + r() * 0.8 })); })();

    function cloud(ctx, x, y, s, color) {
        ctx.fillStyle = color;
        ctx.beginPath();
        [[0, 0, 120, 34], [-90, 12, 80, 26], [95, 10, 90, 28], [30, -22, 80, 30]].forEach(([dx, dy, rx, ry]) => {
            ctx.moveTo(x + dx * s + rx * s, y + dy * s);
            ctx.ellipse(x + dx * s, y + dy * s, rx * s, ry * s, 0, 0, Math.PI * 2);
        });
        ctx.fill();
    }

    function shikhar(ctx, x, base, w, h, color, accent, t, i) {
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.moveTo(x - w / 2, base);
        ctx.lineTo(x - w / 2, base - h * 0.28);
        ctx.bezierCurveTo(x - w / 2, base - h * 0.75, x - w * 0.16, base - h * 0.92, x, base - h);
        ctx.bezierCurveTo(x + w * 0.16, base - h * 0.92, x + w / 2, base - h * 0.75, x + w / 2, base - h * 0.28);
        ctx.lineTo(x + w / 2, base);
        ctx.closePath(); ctx.fill();
        // Patli dhaariyan (tower ke tal)
        ctx.strokeStyle = 'rgba(255,255,255,0.05)'; ctx.lineWidth = 3;
        for (let k = 1; k <= 4; k++) {
            const yy = base - h * (0.28 + k * 0.13), half = (w / 2) * (1 - k * 0.17);
            ctx.beginPath(); ctx.moveTo(x - half, yy); ctx.lineTo(x + half, yy); ctx.stroke();
        }
        // Kalash ki chamak
        const tw = 0.55 + 0.45 * Math.sin(t * 2 + i);
        glowDisc(ctx, x, base - h - 10, 26, accent, 0.5 * tw);
        ctx.fillStyle = accent; ctx.beginPath(); ctx.arc(x, base - h - 8, 5, 0, Math.PI * 2); ctx.fill();
    }

    function tree(ctx, x, base, s, color) {
        ctx.fillStyle = color;
        ctx.fillRect(x - 9 * s, base - 120 * s, 18 * s, 120 * s);
        ctx.beginPath();
        [[0, -190, 85], [-60, -150, 65], [62, -145, 68], [0, -260, 60]].forEach(([dx, dy, r]) => {
            ctx.moveTo(x + dx * s + r * s, base + dy * s);
            ctx.arc(x + dx * s, base + dy * s, r * s, 0, Math.PI * 2);
        });
        ctx.fill();
    }

    function bell(ctx, x, top, len, t, i, accent) {
        const ang = Math.sin(t * 1.7 + i * 1.3) * 0.07;
        ctx.save();
        ctx.translate(x, top); ctx.rotate(ang);
        ctx.strokeStyle = 'rgba(210,170,90,0.7)'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, len); ctx.stroke();
        const g = ctx.createLinearGradient(-40, 0, 40, 0);
        g.addColorStop(0, '#8a5a12'); g.addColorStop(0.45, '#f7d27a'); g.addColorStop(1, '#9a6614');
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.moveTo(-12, len); ctx.quadraticCurveTo(-16, len + 30, -40, len + 62); ctx.lineTo(40, len + 62);
        ctx.quadraticCurveTo(16, len + 30, 12, len); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#6b4510'; ctx.beginPath(); ctx.arc(0, len + 68, 8, 0, Math.PI * 2); ctx.fill();
        glowDisc(ctx, 0, len + 50, 70, accent, 0.12);
        ctx.restore();
    }

    function diya(ctx, x, y, t, i, s = 1) {
        const fl = 1 + 0.09 * Math.sin(t * 13 + i * 2) + 0.05 * Math.sin(t * 7.3 + i);
        glowDisc(ctx, x, y - 30 * s, 120 * s, '#ffb347', 0.45);
        ctx.fillStyle = '#8a4b22';
        ctx.beginPath(); ctx.ellipse(x, y, 42 * s, 15 * s, 0, 0, Math.PI); ctx.fill();
        ctx.fillStyle = '#a65d2b';
        ctx.beginPath(); ctx.ellipse(x, y, 42 * s, 9 * s, 0, 0, Math.PI * 2); ctx.fill();
        ctx.save();
        ctx.translate(x, y - 6 * s); ctx.scale(s, s * fl);
        const g = ctx.createRadialGradient(0, -14, 2, 0, -14, 30);
        g.addColorStop(0, '#fffbe6'); g.addColorStop(0.4, '#ffd257'); g.addColorStop(1, 'rgba(255,120,30,0)');
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.moveTo(0, -46); ctx.quadraticCurveTo(15, -18, 0, 0); ctx.quadraticCurveTo(-15, -18, 0, -46); ctx.fill();
        ctx.restore();
    }

    function background(ctx, it, t) {
        const th = theme(it);
        const sky = ctx.createLinearGradient(0, 0, 0, Y.floor);
        sky.addColorStop(0, th.sky[0]); sky.addColorStop(0.55, th.sky[1]); sky.addColorStop(1, th.sky[2]);
        ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);

        STARS.forEach(s => {
            ctx.globalAlpha = 0.25 + 0.75 * (0.5 + 0.5 * Math.sin(t * s.sp + s.p));
            ctx.fillStyle = '#fffbe8';
            ctx.beginPath(); ctx.arc(s.x, s.y, s.s, 0, Math.PI * 2); ctx.fill();
        });
        ctx.globalAlpha = 1;

        // Chaand
        const my = 420;
        ctx.fillStyle = th.glow + '0.10)'; ctx.beginPath(); ctx.arc(540, my, 300, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = th.glow + '0.16)'; ctx.beginPath(); ctx.arc(540, my, 170, 0, Math.PI * 2); ctx.fill();
        ctx.save();
        ctx.shadowColor = th.moon; ctx.shadowBlur = 60;
        ctx.fillStyle = th.moon; ctx.beginPath(); ctx.arc(540, my, 82, 0, Math.PI * 2); ctx.fill();
        ctx.restore();
        ctx.fillStyle = 'rgba(200,180,140,0.18)';
        [[-25, -18, 14], [22, 10, 10], [-8, 30, 8]].forEach(([dx, dy, r]) => { ctx.beginPath(); ctx.arc(540 + dx, my + dy, r, 0, Math.PI * 2); ctx.fill(); });

        // Chalte baadal
        [[0.8, 330, 1.0, 9], [0.55, 560, 1.3, 6], [0.7, 250, 0.8, 12]].forEach(([s, y, sc, sp], i) => {
            const x = ((i * 430 + t * sp) % (W + 500)) - 250;
            cloud(ctx, x, y, sc * s * 1.4, th.cloud);
        });

        // 🏔 Parallax: door ke pahaad (aasmaan me ghule) dheere, pahadiyan thodi tez, aage mandir / ped halke hilte — gehraai
        if (window.ReelParallax) {
            const PX = window.ReelParallax;
            PX.scene(ctx, t, { kind: 'mountains', top: 1010, gap: 30, colors: [PX.mix(th.hill, th.sky[2], 0.6), PX.mix(th.hill, th.sky[2], 0.45), PX.mix(th.hill, th.sky[2], 0.3)], speed: 0.35, seed: 2 });
        }
        const hx = t * 12;
        ctx.fillStyle = th.hill;
        ctx.beginPath(); ctx.moveTo(0, Y.floor);
        for (let x = 0; x <= W; x += 30) ctx.lineTo(x, 1090 + Math.sin((x + hx) / 140) * 40 + Math.sin((x + hx) / 57) * 14);
        ctx.lineTo(W, Y.floor); ctx.closePath(); ctx.fill();

        ctx.save();
        ctx.translate(Math.sin(t * 0.22) * 16, 0);   // paas wali part — camera ka halka jhool
        if (it.setting === 'nature') {
            [[70, 1.15], [210, 0.8], [880, 0.85], [1010, 1.2]].forEach(([x, s]) => tree(ctx, x, Y.floor + 5, s, th.temple));
        } else {
            [[110, 70, 230], [235, 60, 170], [370, 95, 330], [790, 95, 320], [920, 62, 180], [1035, 72, 240]].forEach(([x, w, h], i) =>
                shikhar(ctx, x, Y.floor + 5, w, h, th.temple, th.accent, t, i));
        }
        ctx.restore();

        // Zameen
        const fl = ctx.createLinearGradient(0, Y.floor, 0, H);
        fl.addColorStop(0, th.floor[0]); fl.addColorStop(1, th.floor[1]);
        ctx.fillStyle = fl; ctx.fillRect(0, Y.floor, W, H - Y.floor);
        ctx.strokeStyle = rgba(th.accent, 0.35); ctx.lineWidth = 3;
        ctx.beginPath(); ctx.moveTo(0, Y.floor); ctx.lineTo(W, Y.floor); ctx.stroke();

        if (it.setting === 'nature') {
            FLIES.forEach(f => {
                const x = f.x + Math.sin(t * f.sp + f.p) * 40, y = f.y + Math.cos(t * f.sp * 1.3 + f.p) * 30;
                glowDisc(ctx, x, y, 16, '#f6f08a', 0.5 * (0.5 + 0.5 * Math.sin(t * 3 + f.p)));
            });
        } else {
            // Mandir ke khambhe + ghante
            ['left', 'right'].forEach(side => {
                const x0 = side === 'left' ? 0 : W - 64;
                const g = ctx.createLinearGradient(x0, 0, x0 + 64, 0);
                g.addColorStop(0, '#120b08'); g.addColorStop(0.5, '#2a1a10'); g.addColorStop(1, '#100906');
                ctx.fillStyle = g; ctx.fillRect(x0, 0, 64, Y.floor);
                ctx.strokeStyle = rgba(th.accent, 0.5); ctx.lineWidth = 3;
                [150, 520, 900].forEach(y => { ctx.beginPath(); ctx.moveTo(x0, y); ctx.lineTo(x0 + 64, y); ctx.stroke(); });
            });
            ctx.strokeStyle = rgba(th.accent, 0.55); ctx.lineWidth = 4;
            ctx.beginPath(); ctx.moveTo(0, 40); ctx.quadraticCurveTo(540, 120, W, 40); ctx.stroke();
            bell(ctx, 210, 58, 150, t, 0, th.accent);
            bell(ctx, 870, 58, 150, t, 1, th.accent);
        }
        diya(ctx, 135, 1300, t, 0);
        diya(ctx, 945, 1300, t, 1);
    }

    // ---------- Beech ki vastu (hero) ----------
    function marigolds(ctx, cx, cy, rx, ry, n) {
        for (let k = 0; k < n; k++) {
            const a = Math.PI * (0.05 + 0.9 * k / (n - 1));
            ctx.fillStyle = k % 2 ? '#ffb11f' : '#ff7a1a';
            ctx.beginPath(); ctx.arc(cx - Math.cos(a) * rx, cy + Math.sin(a) * ry, 15, 0, Math.PI * 2); ctx.fill();
        }
    }
    function leaf(ctx, x, y, len, ang, color) {
        ctx.save(); ctx.translate(x, y); ctx.rotate(ang);
        ctx.fillStyle = color;
        ctx.beginPath(); ctx.moveTo(0, 0); ctx.quadraticCurveTo(len * 0.5, -len * 0.35, len, 0); ctx.quadraticCurveTo(len * 0.5, len * 0.35, 0, 0); ctx.fill();
        ctx.restore();
    }

    const HEROES = {
        shivling(ctx, x, b) {
            // Yoni (aadhar) + jaladhari
            ctx.fillStyle = '#1d1d24';
            ctx.beginPath(); ctx.moveTo(x + 150, b - 12); ctx.lineTo(x + 270, b - 4); ctx.lineTo(x + 270, b + 14); ctx.lineTo(x + 150, b + 20); ctx.fill();
            const yg = ctx.createLinearGradient(0, b - 40, 0, b + 40);
            yg.addColorStop(0, '#4a4a55'); yg.addColorStop(1, '#16161c');
            ctx.fillStyle = yg; ctx.beginPath(); ctx.ellipse(x, b, 200, 46, 0, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#2c2c34'; ctx.beginPath(); ctx.ellipse(x, b - 10, 170, 32, 0, 0, Math.PI * 2); ctx.fill();
            // Ling
            const lg = ctx.createLinearGradient(x - 80, 0, x + 80, 0);
            lg.addColorStop(0, '#5c5c68'); lg.addColorStop(0.35, '#3a3a44'); lg.addColorStop(1, '#17171d');
            ctx.fillStyle = lg;
            ctx.beginPath(); ctx.moveTo(x - 78, b - 14); ctx.lineTo(x - 78, b - 200);
            ctx.bezierCurveTo(x - 78, b - 290, x + 78, b - 290, x + 78, b - 200); ctx.lineTo(x + 78, b - 14); ctx.closePath(); ctx.fill();
            // Tripund + tilak
            ctx.strokeStyle = '#f4f1ea'; ctx.lineWidth = 9; ctx.lineCap = 'round';
            [-185, -163, -141].forEach(dy => { ctx.beginPath(); ctx.moveTo(x - 46, b + dy); ctx.quadraticCurveTo(x, b + dy + 8, x + 46, b + dy); ctx.stroke(); });
            ctx.fillStyle = '#e8261b'; ctx.beginPath(); ctx.arc(x, b - 160, 9, 0, Math.PI * 2); ctx.fill();
            marigolds(ctx, x, b - 22, 92, 16, 9);
            leaf(ctx, x - 150, b - 18, 60, -2.6, '#2f7d3b'); leaf(ctx, x + 150, b - 18, 60, -0.5, '#2f7d3b');
            return b - 250; // upar ka sira (dhara yahan girti hai)
        },
        diya(ctx, x, b, t) {
            ctx.fillStyle = '#6b3a1a'; ctx.beginPath(); ctx.ellipse(x, b, 150, 30, 0, 0, Math.PI * 2); ctx.fill();
            const g = ctx.createLinearGradient(0, b - 110, 0, b);
            g.addColorStop(0, '#d0782f'); g.addColorStop(1, '#7a3d16');
            ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo(x - 160, b - 100); ctx.quadraticCurveTo(x, b + 40, x + 160, b - 100); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#e8a04c'; ctx.beginPath(); ctx.ellipse(x, b - 100, 160, 30, 0, 0, Math.PI * 2); ctx.fill();
            diya(ctx, x, b - 100, t, 4, 2.4);
            return b - 220;
        },
        kalash(ctx, x, b, t) {
            const g = ctx.createRadialGradient(x - 40, b - 150, 10, x, b - 110, 150);
            g.addColorStop(0, '#f7b46a'); g.addColorStop(0.6, '#c8662a'); g.addColorStop(1, '#7d3712');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, b - 110, 120, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#9a4a1c'; ctx.fillRect(x - 55, b - 250, 110, 40);
            ctx.strokeStyle = '#e8261b'; ctx.lineWidth = 8; ctx.beginPath(); ctx.ellipse(x, b - 150, 112, 26, 0, 0, Math.PI); ctx.stroke();
            [-1.2, -0.6, 0, 0.6, 1.2].forEach((a, k) => leaf(ctx, x, b - 250, 120, -Math.PI / 2 + a + Math.sin(t + k) * 0.03, '#2f8a3e'));
            ctx.fillStyle = '#6b4022'; ctx.beginPath(); ctx.ellipse(x, b - 285, 55, 62, 0, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#8a5a30'; ctx.beginPath(); ctx.ellipse(x, b - 330, 22, 14, 0, 0, Math.PI * 2); ctx.fill();
            return b - 340;
        },
        tulsi(ctx, x, b, t) {
            ctx.fillStyle = '#b5532a';
            ctx.beginPath(); ctx.moveTo(x - 130, b - 170); ctx.lineTo(x + 130, b - 170); ctx.lineTo(x + 100, b); ctx.lineTo(x - 100, b); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#e0a04a'; ctx.fillRect(x - 122, b - 130, 244, 26);
            ctx.fillStyle = '#e8261b'; [-60, 0, 60].forEach(dx => { ctx.beginPath(); ctx.arc(x + dx, b - 117, 7, 0, Math.PI * 2); ctx.fill(); });
            ctx.strokeStyle = '#3e5a1e'; ctx.lineWidth = 8;
            const r = rng(5);
            for (let k = 0; k < 7; k++) {
                const a = -Math.PI / 2 + (k - 3) * 0.28 + Math.sin(t * 1.2 + k) * 0.03, len = 150 + r() * 90;
                const ex = x + Math.cos(a) * len, ey = b - 170 + Math.sin(a) * len;
                ctx.beginPath(); ctx.moveTo(x, b - 170); ctx.lineTo(ex, ey); ctx.stroke();
                for (let j = 0; j < 4; j++) {
                    const p = 0.35 + j * 0.2;
                    leaf(ctx, x + (ex - x) * p, b - 170 + (ey - b + 170) * p, 34, a - 0.9, '#3f9b45');
                    leaf(ctx, x + (ex - x) * p, b - 170 + (ey - b + 170) * p, 34, a + 0.9, '#358a3b');
                }
            }
            return b - 330;
        },
        om(ctx, x, b, t) {
            ctx.fillStyle = '#3a2516'; ctx.fillRect(x - 120, b - 60, 240, 60);
            ctx.save();
            ctx.translate(x, b - 230);
            ctx.rotate(t * 0.15);
            ctx.fillStyle = 'rgba(246,196,83,0.18)';
            for (let k = 0; k < 16; k++) { ctx.rotate(Math.PI / 8); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-20, -230); ctx.lineTo(20, -230); ctx.fill(); }
            ctx.restore();
            const g = ctx.createRadialGradient(x - 40, b - 270, 10, x, b - 230, 150);
            g.addColorStop(0, '#fff2c0'); g.addColorStop(0.6, '#f2b632'); g.addColorStop(1, '#b8780f');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, b - 230, 150, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#5a2a05'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = K.font(190); ctx.fillText('ॐ', x, b - 220);
            return b - 380;
        },
        book(ctx, x, b) {
            ctx.strokeStyle = '#5a3418'; ctx.lineWidth = 16; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(x - 110, b); ctx.lineTo(x + 70, b - 150); ctx.moveTo(x + 110, b); ctx.lineTo(x - 70, b - 150); ctx.stroke();
            ['left', 'right'].forEach(s => {
                const d = s === 'left' ? -1 : 1;
                ctx.fillStyle = '#7a1f12';
                ctx.beginPath(); ctx.moveTo(x, b - 150); ctx.lineTo(x + d * 190, b - 185); ctx.lineTo(x + d * 190, b - 330); ctx.lineTo(x, b - 300); ctx.closePath(); ctx.fill();
                ctx.fillStyle = '#fbefd0';
                ctx.beginPath(); ctx.moveTo(x, b - 160); ctx.lineTo(x + d * 175, b - 192); ctx.lineTo(x + d * 175, b - 322); ctx.lineTo(x, b - 292); ctx.closePath(); ctx.fill();
                ctx.strokeStyle = 'rgba(120,80,40,0.45)'; ctx.lineWidth = 4;
                for (let k = 0; k < 5; k++) { ctx.beginPath(); ctx.moveTo(x + d * 25, b - 280 + k * 22); ctx.lineTo(x + d * 150, b - 304 + k * 22); ctx.stroke(); }
            });
            return b - 330;
        },
        lotus(ctx, x, b, t) {
            ctx.fillStyle = 'rgba(80,140,200,0.35)'; ctx.beginPath(); ctx.ellipse(x, b, 230, 40, 0, 0, Math.PI * 2); ctx.fill();
            leaf(ctx, x - 40, b, 170, Math.PI - 0.1, '#2f7d3b'); leaf(ctx, x + 40, b, 170, 0.1, '#2f7d3b');
            lotus(ctx, x, b - 90, 1, t, 1.15);
            return b - 220;
        },
    };

    function hero(ctx, it, t, glow = 0) {
        const fn = HEROES[it.hero] || HEROES.shivling;
        if (glow > 0) glowDisc(ctx, HERO_X, Y.base - 150, 330, theme(it).accent, 0.35 * glow);
        ctx.save();
        ctx.fillStyle = 'rgba(0,0,0,0.35)'; ctx.beginPath(); ctx.ellipse(HERO_X, Y.base + 30, 240, 30, 0, 0, Math.PI * 2); ctx.fill();
        const top = fn(ctx, HERO_X, Y.base, t);
        ctx.restore();
        return top;
    }

    // ---------- Pujari ----------
    function priest(ctx, it, t, local, item) {
        const x = 255, b = Y.base + 30;
        const enter = easeOut(local / 0.6);
        ctx.save();
        ctx.globalAlpha *= enter;
        ctx.translate((1 - enter) * -120, 0);
        // Dhoti (ghutno ke bal)
        const dg = ctx.createLinearGradient(x - 110, b - 90, x + 110, b);
        dg.addColorStop(0, '#e2662f'); dg.addColorStop(1, '#a8361a');
        ctx.fillStyle = dg; ctx.beginPath(); ctx.ellipse(x, b - 45, 120, 55, 0, 0, Math.PI * 2); ctx.fill();
        // Dhad
        const skin = '#d9976a', skinDk = '#b8764c';
        ctx.fillStyle = skin;
        ctx.beginPath(); ctx.roundRect(x - 48, b - 225, 96, 175, 40); ctx.fill();
        ctx.strokeStyle = '#f2c46a'; ctx.lineWidth = 7;
        ctx.beginPath(); ctx.moveTo(x - 38, b - 210); ctx.lineTo(x + 40, b - 80); ctx.stroke();
        ctx.fillStyle = '#e8762f'; ctx.beginPath(); ctx.moveTo(x - 50, b - 215); ctx.lineTo(x - 5, b - 220); ctx.lineTo(x - 50, b - 120); ctx.fill();
        // Sir
        const hx = x + 8, hy = b - 272;
        ctx.fillStyle = '#1f140e'; ctx.beginPath(); ctx.arc(hx - 34, hy - 30, 22, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = skin; ctx.beginPath(); ctx.arc(hx, hy, 46, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#1f140e'; ctx.beginPath(); ctx.arc(hx, hy - 6, 47, Math.PI * 0.95, Math.PI * 1.75); ctx.lineTo(hx, hy - 6); ctx.fill();
        ctx.fillStyle = skinDk; ctx.beginPath(); ctx.arc(hx - 8, hy + 4, 9, 0, Math.PI * 2); ctx.fill();
        const blink = (t % 3.7) < 0.12 ? 0.2 : 1;
        ctx.fillStyle = '#20140d'; ctx.beginPath(); ctx.ellipse(hx + 28, hy - 2, 5, 6 * blink, 0, 0, Math.PI * 2); ctx.fill();
        ctx.strokeStyle = '#fbf6ea'; ctx.lineWidth = 3;
        [-26, -20, -14].forEach(dy => { ctx.beginPath(); ctx.moveTo(hx + 14, hy + dy); ctx.lineTo(hx + 40, hy + dy); ctx.stroke(); });
        ctx.fillStyle = '#e8261b'; ctx.beginPath(); ctx.arc(hx + 28, hy - 20, 3.5, 0, Math.PI * 2); ctx.fill();

        const sx = x + 22, sy = b - 205; // kandha
        ctx.strokeStyle = skin; ctx.lineCap = 'round'; ctx.lineWidth = 28;
        if (it.action === 'pray' || !POURABLE.includes(it.hero)) {
            // Haath jode
            const bob = Math.sin(t * 1.5) * 3;
            ctx.beginPath(); ctx.moveTo(sx, sy); ctx.lineTo(sx + 40, sy + 70); ctx.lineTo(sx + 80, sy - 10 + bob); ctx.stroke();
            ctx.fillStyle = skin; ctx.beginPath(); ctx.ellipse(sx + 86, sy - 28 + bob, 13, 30, 0.2, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
            return;
        }
        // Lota se dhara: haath uthta hai, lota jhukta hai, dhara girti hai
        const raise = easeInOut((local - 0.35) / 0.7);
        const sway = Math.sin(t * 2.2) * 0.03 * raise;
        const a1 = lerp(1.25, -0.72, raise) + sway, a2 = lerp(0.7, -0.38, raise) + sway;
        const ex = sx + Math.cos(a1) * 92, ey = sy + Math.sin(a1) * 92;
        const hx2 = ex + Math.cos(a2) * 86, hy2 = ey + Math.sin(a2) * 86;
        ctx.beginPath(); ctx.moveTo(sx, sy); ctx.lineTo(ex, ey); ctx.lineTo(hx2, hy2); ctx.stroke();
        const tilt = lerp(0, 1.1, raise);
        ctx.save();
        ctx.translate(hx2 + 10, hy2 - 8); ctx.rotate(tilt);
        const lg = ctx.createLinearGradient(-36, 0, 36, 0);
        lg.addColorStop(0, '#9a6412'); lg.addColorStop(0.45, '#f6d27c'); lg.addColorStop(1, '#a86f16');
        ctx.fillStyle = lg;
        ctx.beginPath(); ctx.arc(0, 8, 36, 0, Math.PI * 2); ctx.fill();
        ctx.fillRect(-18, -40, 36, 22);
        ctx.beginPath(); ctx.ellipse(0, -42, 26, 8, 0, 0, Math.PI * 2); ctx.fill();
        ctx.restore();
        ctx.fillStyle = skin; ctx.beginPath(); ctx.arc(hx2, hy2, 16, 0, Math.PI * 2); ctx.fill();
        ctx.restore();

        // Dhara (stream) — lote ke munh se hero ke sire tak
        const flow = clamp((local - 0.9) / 0.35) * enter;
        if (flow <= 0) return;
        const mx = hx2 + 10 + Math.cos(tilt - Math.PI / 2) * 44 + (1 - enter) * -120, my = hy2 - 8 + Math.sin(tilt - Math.PI / 2) * 44;
        const tx = HERO_X - 10, ty = item._top + 18;
        const col = colorOf(item);
        const cx = (mx + tx) / 2, cy = Math.min(my, ty) - 70;
        ctx.save();
        ctx.lineCap = 'round';
        ctx.shadowColor = col; ctx.shadowBlur = 30;
        ctx.strokeStyle = rgba(col, 0.55); ctx.lineWidth = 22;
        const path = () => { ctx.beginPath(); ctx.moveTo(mx, my); ctx.quadraticCurveTo(cx, cy, lerp(mx, tx, flow), lerp(my, ty, flow * flow)); };
        path(); ctx.stroke();
        ctx.shadowBlur = 0;
        ctx.strokeStyle = rgba('#ffffff', 0.85); ctx.lineWidth = 6;
        ctx.setLineDash([26, 22]); ctx.lineDashOffset = -t * 220;
        path(); ctx.stroke();
        ctx.setLineDash([]);
        if (flow >= 1) {
            // Chhinte
            for (let k = 0; k < 7; k++) {
                const ph = (t * 1.6 + k / 7) % 1;
                const dx = (k - 3) * 22 * ph, dy = -Math.sin(ph * Math.PI) * 50;
                ctx.globalAlpha = 1 - ph;
                ctx.fillStyle = col; ctx.beginPath(); ctx.arc(tx + dx, ty + dy, 7, 0, Math.PI * 2); ctx.fill();
            }
        }
        ctx.restore();
    }

    // ---------- Icons (har item ka nateeja) ----------
    function lotus(ctx, x, y, open, t, s = 1) {
        ctx.save();
        ctx.translate(x, y); ctx.scale(s, s);
        const layer = (n, len, w, c1, c2, rot, lift) => {
            for (let k = 0; k < n; k++) {
                const a = -Math.PI / 2 + (k - (n - 1) / 2) * (Math.PI / (n + 1)) * (0.35 + 0.65 * open) + rot;
                ctx.save(); ctx.rotate(a + Math.PI / 2);
                const g = ctx.createLinearGradient(0, 0, 0, -len);
                g.addColorStop(0, c1); g.addColorStop(1, c2);
                ctx.fillStyle = g;
                ctx.beginPath(); ctx.moveTo(0, lift); ctx.quadraticCurveTo(w, -len * 0.5, 0, -len); ctx.quadraticCurveTo(-w, -len * 0.5, 0, lift); ctx.fill();
                ctx.restore();
            }
        };
        layer(9, 150 * (0.6 + 0.4 * open), 46, '#f27fae', '#ffd7e6', 0, 0);
        layer(7, 120 * (0.6 + 0.4 * open), 40, '#ffb347', '#fff1b8', 0, -6);
        layer(5, 90 * (0.6 + 0.4 * open), 32, '#ff86b4', '#ffe0ee', 0, -10);
        glowDisc(ctx, 0, -30, 70, '#fff2b0', 0.8 * open);
        ctx.restore();
    }

    function figure(ctx, x, y, h, color) {
        ctx.fillStyle = color;
        ctx.beginPath(); ctx.arc(x, y - h * 0.82, h * 0.17, 0, Math.PI * 2); ctx.fill();
        ctx.beginPath(); ctx.roundRect(x - h * 0.2, y - h * 0.6, h * 0.4, h * 0.6, [h * 0.2, h * 0.2, 6, 6]); ctx.fill();
    }

    const ICONS = {
        family(ctx, s) {
            ctx.strokeStyle = GOLD; ctx.lineWidth = 5; ctx.beginPath(); ctx.arc(0, 30, s * 0.95, Math.PI, 0); ctx.stroke();
            figure(ctx, -s * 0.42, s * 0.55, s * 1.2, '#9b3434'); figure(ctx, s * 0.42, s * 0.55, s * 1.2, '#c0485c'); figure(ctx, 0, s * 0.55, s * 0.8, '#f29b38');
        },
        heart(ctx, s, t) {
            const p = 1 + 0.06 * Math.sin(t * 5);
            ctx.scale(p, p);
            const g = ctx.createLinearGradient(0, -s, 0, s); g.addColorStop(0, '#ff7a8a'); g.addColorStop(1, '#d6233f');
            ctx.fillStyle = g;
            ctx.beginPath(); ctx.moveTo(0, s * 0.8);
            ctx.bezierCurveTo(-s * 1.3, -s * 0.1, -s * 0.6, -s * 1.1, 0, -s * 0.45);
            ctx.bezierCurveTo(s * 0.6, -s * 1.1, s * 1.3, -s * 0.1, 0, s * 0.8); ctx.fill();
        },
        coins(ctx, s) {
            [[-s * 0.55, 3], [0, 5], [s * 0.55, 4]].forEach(([dx, n]) => {
                for (let k = 0; k < n; k++) {
                    const y = s * 0.7 - k * s * 0.22;
                    ctx.fillStyle = '#b8860b'; ctx.beginPath(); ctx.ellipse(dx, y + 6, s * 0.36, s * 0.12, 0, 0, Math.PI * 2); ctx.fill();
                    ctx.fillStyle = '#f6c453'; ctx.beginPath(); ctx.ellipse(dx, y, s * 0.36, s * 0.12, 0, 0, Math.PI * 2); ctx.fill();
                }
            });
            ctx.fillStyle = '#7a5208'; ctx.font = K.font(s * 0.5); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('₹', 0, s * 0.7 - 4 * s * 0.22);
        },
        health(ctx, s) {
            leaf(ctx, -s * 0.9, s * 0.3, s * 1.8, -0.5, '#4cb85c');
            ctx.fillStyle = '#ffffff'; ctx.beginPath(); ctx.arc(s * 0.35, -s * 0.35, s * 0.45, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#2f9e52'; ctx.fillRect(s * 0.35 - s * 0.08, -s * 0.35 - s * 0.28, s * 0.16, s * 0.56); ctx.fillRect(s * 0.35 - s * 0.28, -s * 0.35 - s * 0.08, s * 0.56, s * 0.16);
        },
        lotus(ctx, s, t) { lotus(ctx, 0, s * 0.5, 1, t, s / 130); },
        om(ctx, s) {
            ctx.fillStyle = GOLD; ctx.shadowColor = GOLD; ctx.shadowBlur = 30;
            ctx.font = K.font(s * 1.7); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('ॐ', 0, s * 0.1);
        },
        book(ctx, s) {
            ['l', 'r'].forEach(k => {
                const d = k === 'l' ? -1 : 1;
                ctx.fillStyle = '#fbefd0';
                ctx.beginPath(); ctx.moveTo(0, -s * 0.5); ctx.quadraticCurveTo(d * s * 0.5, -s * 0.75, d * s, -s * 0.55); ctx.lineTo(d * s, s * 0.6); ctx.quadraticCurveTo(d * s * 0.5, s * 0.4, 0, s * 0.62); ctx.closePath(); ctx.fill();
                ctx.strokeStyle = 'rgba(120,80,40,0.5)'; ctx.lineWidth = 4;
                for (let j = 0; j < 4; j++) { ctx.beginPath(); ctx.moveTo(d * s * 0.15, -s * 0.3 + j * s * 0.22); ctx.lineTo(d * s * 0.85, -s * 0.35 + j * s * 0.22); ctx.stroke(); }
            });
        },
        shield(ctx, s) {
            const g = ctx.createLinearGradient(0, -s, 0, s); g.addColorStop(0, '#6fb6ff'); g.addColorStop(1, '#2a5fb8');
            ctx.fillStyle = g; ctx.strokeStyle = GOLD; ctx.lineWidth = 8;
            ctx.beginPath(); ctx.moveTo(0, -s); ctx.lineTo(s * 0.85, -s * 0.6); ctx.quadraticCurveTo(s * 0.8, s * 0.6, 0, s); ctx.quadraticCurveTo(-s * 0.8, s * 0.6, -s * 0.85, -s * 0.6); ctx.closePath(); ctx.fill(); ctx.stroke();
            ctx.strokeStyle = '#fff'; ctx.lineWidth = 14; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(-s * 0.35, 0); ctx.lineTo(-s * 0.05, s * 0.3); ctx.lineTo(s * 0.4, -s * 0.25); ctx.stroke();
        },
        star(ctx, s, t) {
            ctx.rotate(Math.sin(t) * 0.08);
            const g = ctx.createRadialGradient(0, 0, 5, 0, 0, s); g.addColorStop(0, '#fff6c8'); g.addColorStop(1, '#f0a81c');
            ctx.fillStyle = g; ctx.beginPath();
            for (let k = 0; k < 10; k++) { const r = k % 2 ? s * 0.45 : s; const a = -Math.PI / 2 + k * Math.PI / 5; ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r); }
            ctx.closePath(); ctx.fill();
        },
        home(ctx, s) {
            ctx.fillStyle = '#e9a45a'; ctx.fillRect(-s * 0.7, -s * 0.1, s * 1.4, s * 0.9);
            ctx.fillStyle = '#b5422a'; ctx.beginPath(); ctx.moveTo(-s * 0.95, -s * 0.05); ctx.lineTo(0, -s * 0.9); ctx.lineTo(s * 0.95, -s * 0.05); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#5a3418'; ctx.fillRect(-s * 0.18, s * 0.3, s * 0.36, s * 0.5);
            ctx.fillStyle = '#ffe9a0'; ctx.fillRect(s * 0.32, s * 0.1, s * 0.25, s * 0.25);
        },
        sun(ctx, s, t) {
            ctx.save(); ctx.rotate(t * 0.4);
            ctx.strokeStyle = '#ffb02e'; ctx.lineWidth = 10; ctx.lineCap = 'round';
            for (let k = 0; k < 12; k++) { ctx.rotate(Math.PI / 6); ctx.beginPath(); ctx.moveTo(0, -s * 0.7); ctx.lineTo(0, -s); ctx.stroke(); }
            ctx.restore();
            const g = ctx.createRadialGradient(-s * 0.15, -s * 0.15, 5, 0, 0, s * 0.55); g.addColorStop(0, '#fff3b0'); g.addColorStop(1, '#ff9a1f');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, s * 0.55, 0, Math.PI * 2); ctx.fill();
        },
        meditate(ctx, s, t) {
            glowDisc(ctx, 0, 0, s * 1.3, '#ff5a3c', 0.35 + 0.1 * Math.sin(t * 2));
            ctx.fillStyle = '#5a1a14';
            ctx.beginPath(); ctx.arc(0, -s * 0.62, s * 0.24, 0, Math.PI * 2); ctx.fill();
            ctx.beginPath(); ctx.moveTo(-s * 0.3, -s * 0.35); ctx.lineTo(s * 0.3, -s * 0.35); ctx.lineTo(s * 0.45, s * 0.35); ctx.lineTo(-s * 0.45, s * 0.35); ctx.closePath(); ctx.fill();
            ctx.beginPath(); ctx.ellipse(0, s * 0.45, s * 0.8, s * 0.22, 0, 0, Math.PI * 2); ctx.fill();
        },
        drop(ctx, s) {
            const g = ctx.createLinearGradient(0, -s, 0, s); g.addColorStop(0, '#bfeaff'); g.addColorStop(1, '#2f8fdc');
            ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo(0, -s); ctx.bezierCurveTo(s * 0.9, 0, s * 0.75, s * 0.85, 0, s * 0.85); ctx.bezierCurveTo(-s * 0.75, s * 0.85, -s * 0.9, 0, 0, -s); ctx.fill();
            ctx.fillStyle = 'rgba(255,255,255,0.7)'; ctx.beginPath(); ctx.ellipse(-s * 0.25, s * 0.2, s * 0.1, s * 0.22, 0.3, 0, Math.PI * 2); ctx.fill();
        },
        flame(ctx, s, t) {
            const f = 1 + 0.07 * Math.sin(t * 12);
            ctx.scale(1, f);
            const g = ctx.createRadialGradient(0, s * 0.2, 5, 0, 0, s); g.addColorStop(0, '#fffbe0'); g.addColorStop(0.45, '#ffc93c'); g.addColorStop(1, '#ff5a1f');
            ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo(0, -s); ctx.quadraticCurveTo(s * 0.8, 0, 0, s * 0.8); ctx.quadraticCurveTo(-s * 0.8, 0, 0, -s); ctx.fill();
        },
    };

    // ---------- 🖼 Tasveer (Pixabay / upload) — sunehra frame + dheere zoom/pan (Ken Burns) ----------
    const POURABLE = ['shivling', 'tulsi', 'kalash'];
    const imgReady = img => !!(img && img.complete && img.naturalWidth > 0);
    function framedImage(ctx, img, cx, cy, w, h, a, local, col) {
        if (a <= 0.01) return;
        const e = easeOut(a);
        ctx.save();
        ctx.globalAlpha *= clamp(a * 1.4);
        ctx.translate(cx, cy);
        ctx.scale(lerp(0.86, 1, e), lerp(0.86, 1, e));
        glowDisc(ctx, 0, 0, Math.max(w, h) * 0.78, col, 0.32);
        const r = 40;
        ctx.save();
        ctx.beginPath(); ctx.roundRect(-w / 2, -h / 2, w, h, r); ctx.clip();
        // cover-fit + dheere andar zoom aur halka pan
        const z = 1.05 + 0.1 * clamp(local / 8), pan = Math.sin(local * 0.35) * w * 0.03;
        const s = Math.max(w / img.naturalWidth, h / img.naturalHeight) * z;
        const iw = img.naturalWidth * s, ih = img.naturalHeight * s;
        ctx.drawImage(img, -iw / 2 + pan, -ih / 2, iw, ih);
        const sh = ctx.createLinearGradient(0, h * 0.15, 0, h / 2);
        sh.addColorStop(0, 'rgba(0,0,0,0)'); sh.addColorStop(1, 'rgba(0,0,0,0.35)');
        ctx.fillStyle = sh; ctx.fillRect(-w / 2, -h / 2, w, h);
        ctx.restore();
        ctx.strokeStyle = GOLD; ctx.lineWidth = 8;
        ctx.beginPath(); ctx.roundRect(-w / 2, -h / 2, w, h, r); ctx.stroke();
        ctx.strokeStyle = 'rgba(255,240,200,0.45)'; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.roundRect(-w / 2 + 12, -h / 2 + 12, w - 24, h - 24, r - 10); ctx.stroke();
        ctx.restore();
    }

    function vignette(ctx, item, local, t) {
        const col = colorOf(item);
        if (imgReady(item._imgEl)) {
            const a = clamp((local - 0.15) / 0.5);
            framedImage(ctx, item._imgEl, 540, Y.vig + 10, 520, 500, a, local, col);
            // Icon chhota badge ban kar kone me
            const b = easeBack((local - 0.6) / 0.4);
            if (b > 0.01) {
                ctx.save();
                ctx.translate(540 + 235, Y.vig + 10 + 225); ctx.scale(b, b);
                ctx.fillStyle = 'rgba(20,12,8,0.85)'; ctx.strokeStyle = GOLD; ctx.lineWidth = 5;
                ctx.beginPath(); ctx.arc(0, 0, 62, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
                ctx.scale(0.42, 0.42);
                (ICONS[item.icon] || ICONS.star)(ctx, 110, t);
                ctx.restore();
            }
            return;
        }
        const a = easeBack((local - 0.25) / 0.5);
        if (a <= 0.01) return;
        const bob = Math.sin(t * 2) * 8;
        ctx.save();
        ctx.translate(540, Y.vig + bob);
        glowDisc(ctx, 0, 0, 230, col, 0.35 * clamp(a));
        ctx.save();
        ctx.rotate(t * 0.3);
        ctx.strokeStyle = rgba(col, 0.6); ctx.lineWidth = 4; ctx.setLineDash([14, 16]);
        ctx.beginPath(); ctx.arc(0, 0, 175 * a, 0, Math.PI * 2); ctx.stroke();
        ctx.restore();
        ctx.scale(a, a);
        (ICONS[item.icon] || ICONS.star)(ctx, 110, t);
        ctx.restore();
    }

    // ---------- Text: pills, scroll, subtitles ----------
    function pill(ctx, text, x, y, { bg = 'rgba(20,12,8,0.6)', fg = '#fff', size = 34, border = null, scale = 1, alpha = 1, padX = 30 } = {}) {
        if (scale <= 0.01 || alpha <= 0 || !text) return;
        ctx.save();
        ctx.globalAlpha *= alpha;
        ctx.translate(x, y); ctx.scale(scale, scale);
        ctx.font = K.font(size);
        const w = Math.min(W - 100, ctx.measureText(text).width + padX * 2), h = size * 1.8;
        ctx.beginPath(); ctx.roundRect(-w / 2, -h / 2, w, h, h / 2);
        ctx.fillStyle = bg; ctx.fill();
        if (border) { ctx.strokeStyle = border; ctx.lineWidth = 3; ctx.stroke(); }
        ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, text, w - padX * 1.6, size, 18);
        ctx.fillText(text, 0, 2);
        ctx.restore();
    }

    function itemHeader(ctx, it, j, local) {
        const a = easeOut((local - 0.05) / 0.4);
        if (a <= 0) return;
        const item = it.items[j];
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.translate(0, (1 - a) * -30);
        const w = 760, h = 92, x = (W - w) / 2, y = Y.header - h / 2;
        ctx.fillStyle = 'rgba(15,9,6,0.62)'; ctx.strokeStyle = rgba(GOLD, 0.8); ctx.lineWidth = 3;
        ctx.beginPath(); ctx.roundRect(x, y, w, h, h / 2); ctx.fill(); ctx.stroke();
        ctx.fillStyle = GOLD; ctx.beginPath(); ctx.arc(x + 50, Y.header, 34, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#3a2203'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = K.font(38); ctx.fillText(num(j + 1, it.lang), x + 50, Y.header + 2);
        ctx.fillStyle = '#fff7e6';
        K.fitOneLine(ctx, item.name, w - 150, 44, 24);
        ctx.fillText(item.name, x + w / 2 + 35, Y.header + 2);
        ctx.restore();
    }

    function scroll(ctx, it, prog, cy = Y.vig, hMax = 300) {
        const open = easeInOut(prog);
        if (open <= 0) return;
        const w = 840, h = hMax * open;
        ctx.save();
        const g = ctx.createLinearGradient(0, cy - h / 2, 0, cy + h / 2);
        g.addColorStop(0, '#f2c66d'); g.addColorStop(0.5, '#fde9b3'); g.addColorStop(1, '#f0bf60');
        ctx.shadowColor = 'rgba(255,200,100,0.45)'; ctx.shadowBlur = 50;
        ctx.fillStyle = g; ctx.fillRect(540 - w / 2, cy - h / 2, w, h);
        ctx.shadowBlur = 0;
        [cy - h / 2, cy + h / 2].forEach(ry => {
            const rg = ctx.createLinearGradient(0, ry - 16, 0, ry + 16);
            rg.addColorStop(0, '#a5651f'); rg.addColorStop(0.5, '#6b3a10'); rg.addColorStop(1, '#4a2808');
            ctx.fillStyle = rg; ctx.beginPath(); ctx.roundRect(540 - w / 2 - 30, ry - 16, w + 60, 32, 16); ctx.fill();
            ctx.fillStyle = GOLD;
            [540 - w / 2 - 34, 540 + w / 2 + 34].forEach(kx => { ctx.beginPath(); ctx.arc(kx, ry, 18, 0, Math.PI * 2); ctx.fill(); });
        });
        if (open > 0.6) {
            ctx.globalAlpha = (open - 0.6) / 0.4;
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillStyle = '#7a1f12';
            const title = `॥ ${K.str(it.title)} ॥`;
            K.fitOneLine(ctx, title, w - 90, 66, 30);
            ctx.fillText(title, 540, cy - (it.subtitle ? hMax * 0.1 : 0));
            if (it.subtitle) {
                ctx.fillStyle = '#a14d10';
                K.fitOneLine(ctx, it.subtitle, w - 140, 42, 22);
                ctx.fillText(it.subtitle, 540, cy + hMax * 0.17);
            }
        }
        ctx.restore();
    }

    // Subtitle: 2 line tak ke tukde, bole ja chuke shabd poore safed, aage wale halke; highlight shabd sunehre
    const SUB = { maxW: 820, maxLines: 2, size: 66, minSize: 40, lh: 1.32, gap: 4 };   // 820: daayein Reels ke button tak na jaye · gap: shabdon ke beech thodi khuli jagah
    function wrapWords(ctx, words, idxs, maxW) {
        const space = ctx.measureText(' ').width + SUB.gap;   // wahi gap jo likhte waqt — warna line maxW se bahar nikal jaati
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
    const bare = w => w.replace(/[^\p{L}\p{M}\p{N}]/gu, '').toLowerCase();
    function subtitles(ctx, text, local, dur, highlights = [], opts = {}) {
        const yBase = opts.y ?? Y.sub;
        const showBox = opts.box !== false;
        const words = String(text || '').split(/\s+/).filter(Boolean);
        if (!words.length) return;
        const hl = new Set(highlights.flatMap(h => String(h).split(/\s+/)).map(bare).filter(Boolean));
        const a0 = 0.1, a1 = Math.max(a0 + 0.6, dur - 0.3);
        const wts = words.map(w => w.length + 1), tot = wts.reduce((a, b) => a + b, 0);
        const starts = []; let acc = 0;
        wts.forEach(w => { starts.push(a0 + (a1 - a0) * acc / tot); acc += w; });
        let cur = -1;
        starts.forEach((s, i) => { if (local >= s) cur = i; });

        ctx.font = K.font(SUB.size);
        const chunks = []; let c = [];
        words.forEach((w, i) => {
            const test = [...c, i];
            if (c.length && wrapWords(ctx, words, test, SUB.maxW).length > SUB.maxLines) { chunks.push(c); c = [i]; }
            else c = test;
            if (/[,।.!?;:]$/.test(w) && c.map(j => words[j]).join(' ').length > 20) { chunks.push(c); c = []; }
        });
        if (c.length) chunks.push(c);
        const ci = Math.max(0, chunks.findIndex(ch => ch.includes(Math.max(0, cur))));
        const chunk = chunks[ci];
        const fade = ci === 0 ? easeOut(local / 0.2) : easeOut((local - starts[chunk[0]] + 0.15) / 0.18);

        let size = SUB.size, lines;
        for (;;) {
            ctx.font = K.font(size);
            lines = wrapWords(ctx, words, chunk, SUB.maxW);
            if (lines.length <= SUB.maxLines || size <= SUB.minSize) break;
            size -= 2;
        }
        const lh = size * SUB.lh, top = yBase - ((lines.length - 1) * lh) / 2;
        ctx.save();
        ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        ctx.font = K.font(size);
        ctx.lineJoin = 'round';
        ctx.shadowColor = 'rgba(0,0,0,0.9)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 3;
        const space = ctx.measureText(' ').width + SUB.gap;
        const yOff = (1 - fade) * 10;

        // Subtle translucent backdrop pill behind subtitle block (disabled in clean storybook layout)
        if (showBox) {
            const maxLineW = Math.max(...lines.map(ln => ln.reduce((a, i, k) => a + ctx.measureText(words[i]).width + (k ? space : 0), 0)), 120);
            ctx.save();
            ctx.globalAlpha = fade * 0.48;
            ctx.fillStyle = '#08050d';
            ctx.beginPath();
            ctx.roundRect((W - maxLineW) / 2 - 26, top - lh / 2 - 8 + yOff, maxLineW + 52, lines.length * lh + 16, 22);
            ctx.fill();
            ctx.restore();
        }

        lines.forEach((ln, li) => {
            const lw = ln.reduce((a, i, k) => a + ctx.measureText(words[i]).width + (k ? space : 0), 0);
            let x = (W - lw) / 2;
            const cy = top + li * lh + yOff;
            ln.forEach(i => {
                const w = words[i];
                const ww = ctx.measureText(w).width;
                const active = i === cur;
                const gold = active || hl.has(bare(w));
                const scale = active ? 1.09 : 1;
                ctx.save();
                ctx.globalAlpha = fade * (i <= cur ? 1 : 0.62);
                ctx.translate(x + ww / 2, cy);
                if (scale !== 1) ctx.scale(scale, scale);
                ctx.strokeStyle = 'rgba(12,6,4,0.92)';
                ctx.lineWidth = Math.max(5, Math.round(size / 9));
                ctx.strokeText(w, -ww / 2, 0);
                ctx.fillStyle = gold ? '#ffd24c' : '#ffffff';
                ctx.fillText(w, -ww / 2, 0);
                ctx.restore();
                x += ww + space;
            });
        });
        ctx.restore();
    }

    function chrome(ctx, it) {
        if (it.tag) pill(ctx, '✦ ' + it.tag + ' ✦', 540, Y.tag, { bg: 'rgba(20,12,8,0.45)', fg: '#ffe6a8', border: rgba(GOLD, 0.7), size: 30 });
        ctx.save();
        ctx.globalAlpha = 0.72; ctx.fillStyle = '#f3e6cf'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        const note = L(it.lang).note;
        K.fitOneLine(ctx, note, W - 140, 26, 16, 'normal');
        ctx.fillText(note, 540, Y.note);
        ctx.restore();
    }

    // ---------- Scenes ----------
    function orbs(ctx, it, local, dur, t) {
        const n = it.items.length;
        const step = Math.min(0.55, Math.max(0.2, (dur - 1.6) / n));
        it.items.forEach((item, i) => {
            const a = -Math.PI / 2 + i * (Math.PI * 2 / n);
            const x = 540 + Math.cos(a) * 320, y = Y.vig + Math.sin(a) * 215 + Math.sin(t * 1.8 + i) * 8;
            const sc = easeBack((local - 0.5 - i * step) / 0.45);
            if (sc <= 0.01) return;
            const col = colorOf(item);
            glowDisc(ctx, x, y, 90 * sc, col, 0.45);
            ctx.save();
            ctx.translate(x, y); ctx.scale(sc, sc);
            const g = ctx.createRadialGradient(-12, -14, 4, 0, 0, 48);
            g.addColorStop(0, '#ffffff'); g.addColorStop(0.35, col); g.addColorStop(1, rgba(col, 0.85));
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, 48, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#2a1a08'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = K.font(42); ctx.fillText(num(i + 1, it.lang), 0, 3);
            ctx.restore();
        });
        const heading = it.source ? `॥ ${it.source} ॥` : K.str(it.title);
        const ha = easeOut((local - 0.1) / 0.5);
        if (heading && ha > 0) {
            ctx.save();
            ctx.globalAlpha = ha; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.shadowColor = 'rgba(255,190,80,0.8)'; ctx.shadowBlur = 24;
            ctx.fillStyle = '#ffd36b';
            K.fitOneLine(ctx, heading, W - 160, 70, 34);
            ctx.fillText(heading, 540, Y.header + 10);
            ctx.restore();
        }
    }

    function drawOutro(ctx, it, local, t) {
        const open = easeOut((local - 0.2) / 1.3);
        for (let k = 0; k < 3; k++) {
            const ph = ((t * 0.5 + k / 3) % 1);
            ctx.strokeStyle = rgba(GOLD, 0.5 * (1 - ph) * open); ctx.lineWidth = 3;
            ctx.beginPath(); ctx.arc(540, Y.vig, 160 + ph * 220, 0, Math.PI * 2); ctx.stroke();
        }
        ctx.save();
        ctx.translate(540, Y.vig + 70); ctx.rotate(Math.sin(t * 0.6) * 0.04);
        lotus(ctx, 0, 0, open, t, 1.25);
        ctx.restore();
        const q = K.str(it.question).trim() || L(it.lang).ask;
        pill(ctx, q + ' 👇', 540, 900, { bg: 'rgba(122,31,18,0.85)', fg: '#fff3d6', border: rgba(GOLD, 0.8), size: 40, scale: easeBack((local - 1.4) / 0.45) });
    }

    // =====================================================================
    //  ✨ EFFECTS — AI har point ke liye chunta hai (har video alag dikhe)
    // =====================================================================
    const PARTS = (() => { const r = rng(99); return Array.from({ length: 42 }, () => ({ x: r(), y: r(), s: r(), p: r() * 6.28, v: 0.5 + r() })); })();
    const CONFETTI = ['#ff5a5f', '#ffc94a', '#5ccb6c', '#5ec8ff', '#ab82f5', '#ff9a3c'];
    function star4(ctx, x, y, s, c) {
        ctx.fillStyle = c; ctx.beginPath();
        ctx.moveTo(x, y - s); ctx.quadraticCurveTo(x, y, x + s, y); ctx.quadraticCurveTo(x, y, x, y + s);
        ctx.quadraticCurveTo(x, y, x - s, y); ctx.quadraticCurveTo(x, y, x, y - s); ctx.fill();
    }
    /** 🕉 Mandala (sacred geometry) — prog = kitna khincha (0..1, draw-on), alpha = halkapan. */
    function mandala(ctx, cx, cy, r, t, col, alpha = 0.2, prog = 1) {
        if (prog <= 0 || alpha <= 0) return;
        const TAU = Math.PI * 2;
        ctx.save();
        ctx.translate(cx, cy);
        ctx.globalAlpha *= alpha;
        ctx.strokeStyle = col; ctx.fillStyle = col; ctx.lineWidth = Math.max(1.5, r / 160);
        [1, 0.82, 0.55, 0.3].forEach(k => { ctx.beginPath(); ctx.arc(0, 0, r * k, -Math.PI / 2, -Math.PI / 2 + TAU * prog); ctx.stroke(); });
        ctx.save(); ctx.rotate(t * 0.08);
        const n1 = Math.round(16 * prog);
        for (let i = 0; i < n1; i++) {     // bahar ki pankhudiyan
            ctx.save(); ctx.rotate(i * TAU / 16);
            ctx.beginPath(); ctx.moveTo(0, -r * 0.55);
            ctx.quadraticCurveTo(r * 0.1, -r * 0.7, 0, -r * 0.82);
            ctx.quadraticCurveTo(-r * 0.1, -r * 0.7, 0, -r * 0.55); ctx.stroke();
            ctx.beginPath(); ctx.arc(0, -r * 0.91, r * 0.018, 0, TAU); ctx.fill();
            ctx.restore();
        }
        ctx.restore();
        ctx.save(); ctx.rotate(-t * 0.12);
        const n2 = Math.round(8 * prog);
        for (let i = 0; i < n2; i++) {     // andar ki badi pankhudiyan (ulti ghoomti)
            ctx.save(); ctx.rotate(i * TAU / 8 + TAU / 16);
            ctx.beginPath(); ctx.moveTo(0, -r * 0.3);
            ctx.bezierCurveTo(r * 0.16, -r * 0.38, r * 0.1, -r * 0.5, 0, -r * 0.55);
            ctx.bezierCurveTo(-r * 0.1, -r * 0.5, -r * 0.16, -r * 0.38, 0, -r * 0.3); ctx.stroke();
            ctx.restore();
        }
        const n3 = Math.round(24 * prog);
        for (let i = 0; i < n3; i++) { ctx.rotate(TAU / 24); ctx.beginPath(); ctx.moveTo(0, r * 0.12); ctx.lineTo(0, r * 0.28); ctx.stroke(); }
        ctx.restore();
        ctx.restore();
    }

    function effect(ctx, kind, cx, cy, local, t, col) {
        const a = clamp(local / 0.6);
        if (!kind || kind === 'none' || a <= 0) return;
        ctx.save();
        ctx.globalAlpha *= a;
        if (kind === 'petals') {
            PARTS.forEach((q, i) => {
                const y = ((q.y * 1500 + t * 110 * q.v) % 1500) + 150, x = q.x * W + Math.sin(t * 1.3 + q.p) * 40;
                ctx.save(); ctx.translate(x, y); ctx.rotate(t * q.v + q.p);
                ctx.fillStyle = i % 3 ? 'rgba(255,150,190,0.85)' : 'rgba(255,180,70,0.85)';
                ctx.beginPath(); ctx.ellipse(0, 0, 13 + q.s * 8, 6 + q.s * 4, 0, 0, Math.PI * 2); ctx.fill();
                ctx.restore();
            });
        } else if (kind === 'sparkles') {
            PARTS.slice(0, 28).forEach(q => {
                const ang = q.p + t * 0.25 * q.v, r = 250 + q.s * 210;
                const tw = 0.4 + 0.6 * (0.5 + 0.5 * Math.sin(t * 4 + q.p * 3));
                star4(ctx, cx + Math.cos(ang) * r, cy + Math.sin(ang) * r * 0.85, (10 + q.s * 16) * tw, '#fff3c0');
            });
        } else if (kind === 'rays') {
            ctx.translate(cx, cy); ctx.rotate(t * 0.22);
            ctx.fillStyle = rgba(col, 0.12);
            for (let k = 0; k < 18; k++) { ctx.rotate(Math.PI / 9); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-55, -950); ctx.lineTo(55, -950); ctx.fill(); }
        } else if (kind === 'embers') {
            PARTS.forEach(q => {
                const life = (t * 0.12 * q.v + q.y) % 1, y = cy + 480 - life * 980;
                glowDisc(ctx, cx + (q.x - 0.5) * 760 + Math.sin(t * 2 + q.p) * 22, y, 9 + q.s * 12, '#ff9a3c', 0.75 * (1 - life));
            });
        } else if (kind === 'bubbles') {
            PARTS.slice(0, 26).forEach(q => {
                const life = (t * 0.09 * q.v + q.y) % 1, y = 1450 - life * 1250;
                ctx.strokeStyle = rgba(col, 0.55 * (1 - life)); ctx.lineWidth = 3;
                ctx.beginPath(); ctx.arc(q.x * W + Math.sin(t + q.p) * 30, y, 10 + q.s * 26, 0, Math.PI * 2); ctx.stroke();
            });
        } else if (kind === 'confetti') {
            PARTS.forEach((q, i) => {
                const y = ((q.y * 1500 + t * 170 * q.v) % 1500) + 120, x = q.x * W + Math.sin(t * 2 + q.p) * 30;
                ctx.save(); ctx.translate(x, y); ctx.rotate(t * 3 * q.v + q.p); ctx.scale(1, Math.cos(t * 4 + q.p));
                ctx.fillStyle = CONFETTI[i % CONFETTI.length]; ctx.fillRect(-9, -5, 18, 10);
                ctx.restore();
            });
        } else if (kind === 'ripple') {
            for (let k = 0; k < 4; k++) {
                const ph = (t * 0.45 + k / 4) % 1;
                ctx.strokeStyle = rgba(col, 0.55 * (1 - ph)); ctx.lineWidth = 4;
                ctx.beginPath(); ctx.arc(cx, cy, 170 + ph * 330, 0, Math.PI * 2); ctx.stroke();
            }
        } else if (kind === 'lanterns') {
            // 🏮 Udte deep / kandil — neeche se upar, halka jhoolte
            PARTS.slice(0, 16).forEach(q => {
                const life = (t * 0.06 * q.v + q.y) % 1, y = 1420 - life * 1300, x = q.x * W + Math.sin(t * 0.8 + q.p) * 30;
                const a = life > 0.8 ? (1 - life) / 0.2 : Math.min(1, life / 0.1), s = 0.7 + q.s * 0.6;
                ctx.save(); ctx.globalAlpha *= a;
                glowDisc(ctx, x, y, 60 * s, '#ffb347', 0.45);
                ctx.translate(x, y); ctx.rotate(Math.sin(t + q.p) * 0.08); ctx.scale(s, s);
                const g = ctx.createLinearGradient(0, -24, 0, 24);
                g.addColorStop(0, '#ff7a2f'); g.addColorStop(1, '#ffd66b');
                ctx.fillStyle = g; ctx.beginPath(); ctx.roundRect(-16, -24, 32, 46, 10); ctx.fill();
                ctx.fillStyle = 'rgba(120,40,10,0.6)'; ctx.fillRect(-16, 16, 32, 6);
                ctx.restore();
            });
        } else if (kind === 'stars') {
            // 🌠 Tootte taare + timtimahat
            PARTS.slice(0, 22).forEach(q => star4(ctx, q.x * W, 220 + q.y * 1000, (5 + q.s * 9) * (0.4 + 0.6 * (0.5 + 0.5 * Math.sin(t * 3 + q.p * 4))), '#fff7d6'));
            for (let k = 0; k < 3; k++) {
                const ph = (t * 0.3 + k / 3) % 1;
                if (ph > 0.35) continue;
                const pp = ph / 0.35, x0 = W * 0.95 - k * 260, y0 = 230 + k * 170;
                const hx = x0 - 900 * pp, hy = y0 + 540 * pp;
                const g = ctx.createLinearGradient(hx, hy, hx + 220, hy - 132);
                g.addColorStop(0, rgba('#fff7d6', 0.9 * (1 - pp))); g.addColorStop(1, 'rgba(255,247,214,0)');
                ctx.strokeStyle = g; ctx.lineWidth = 5; ctx.lineCap = 'round';
                ctx.beginPath(); ctx.moveTo(hx, hy); ctx.lineTo(hx + 220, hy - 132); ctx.stroke();
                star4(ctx, hx, hy, 14, '#ffffff');
            }
        } else if (kind === 'mandala') {
            mandala(ctx, cx, cy, 430, t, col, 0.3, 1);
            mandala(ctx, cx, cy, 250, -t * 1.5, col, 0.22, 1);
        }
        ctx.restore();
    }

    /** Point ki tasveer (sunehre frame me) ya icon (halo me) — AI ki chuni "entry" animation ke saath. */
    function visual(ctx, item, cx, cy, w, h, local, t, delay = 0.15, backdrop = 0) {
        const p = clamp((local - delay) / 0.6);
        if (p <= 0) return;
        const e = easeOut(p), col = colorOf(item);
        ctx.save();
        const about = fn => { ctx.translate(cx, cy); fn(); ctx.translate(-cx, -cy); };
        switch (item.entry) {
            case 'slide': ctx.translate((1 - e) * 760, 0); break;
            case 'flip': about(() => ctx.scale(Math.max(0.02, e), 1)); break;
            case 'zoom': ctx.globalAlpha *= p; about(() => ctx.scale(lerp(1.7, 1, e), lerp(1.7, 1, e))); break;
            case 'fade': ctx.globalAlpha *= p; break;
            case 'spin': about(() => { ctx.rotate((1 - e) * -1.1); ctx.scale(Math.max(0.02, e), Math.max(0.02, e)); }); break;
            case 'drop': ctx.translate(0, (1 - easeBack(p)) * -700); break;   // upar se girta, halka uchhal
            case 'wipe': ctx.beginPath(); ctx.arc(cx, cy, Math.max(1, e * Math.hypot(w, h) * 0.62), 0, Math.PI * 2); ctx.clip(); break;   // gol khulta parda
            default: about(() => { const s = Math.max(0.02, easeBack(p)); ctx.scale(s, s); });
        }
        if (imgReady(item._imgEl)) {
            framedImage(ctx, item._imgEl, cx, cy, w, h, 1, local, col);
        } else {
            const r = Math.min(w, h) / 2;
            glowDisc(ctx, cx, cy, r * 1.25, col, 0.35);
            ctx.save();
            ctx.translate(cx, cy);
            if (backdrop > 0) {
                ctx.fillStyle = `rgba(28,14,8,${backdrop})`; ctx.beginPath(); ctx.arc(0, 0, r * 0.82, 0, Math.PI * 2); ctx.fill();
                ctx.strokeStyle = GOLD; ctx.lineWidth = 5; ctx.stroke();
            }
            ctx.save(); ctx.rotate(t * 0.3);
            ctx.strokeStyle = rgba(col, 0.65); ctx.lineWidth = 4; ctx.setLineDash([14, 16]);
            ctx.beginPath(); ctx.arc(0, 0, r * 0.82, 0, Math.PI * 2); ctx.stroke();
            ctx.restore();
            ctx.translate(0, Math.sin(t * 2) * 6);
            (ICONS[item.icon] || ICONS.star)(ctx, r * 0.5, t);
            ctx.restore();
        }
        ctx.restore();
    }

    /** Bada text, box me fit (kai line). */
    function textBox(ctx, text, x, cy, maxW, maxH, size, color, { minSize = 26, align = 'center', weight = 'bold', shadow = null } = {}) {
        if (!K.str(text).trim()) return;
        ctx.save();
        ctx.fillStyle = color; ctx.textAlign = align;
        if (shadow) { ctx.shadowColor = shadow; ctx.shadowBlur = 18; }
        K.fitDraw(ctx, K.str(text), x, cy, { maxW, maxH, size, minSize, lineHeight: 1.25, weight });
        ctx.restore();
    }
    const KIND_LABEL = {
        do:   { hindi: '✓ करें', gujarati: '✓ કરો', english: '✓ Do' },
        dont: { hindi: '✗ न करें', gujarati: '✗ ન કરો', english: '✗ Don\'t' },
    };
    const kindOf = item => item && item.kind === 'dont' ? 'dont' : 'do';
    const OK_C = '#2fae5c', NO_C = '#e0443e';

    // =====================================================================
    //  📜 STYLE: GRANTH — purani pothi, har point ek panna
    // =====================================================================
    const BOOK = { x: 50, y: 330, w: 980, h: 960 };
    function woodBg(ctx, it, t) {
        const g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, '#2b170b'); g.addColorStop(0.6, '#1a0d06'); g.addColorStop(1, '#0b0503');
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        ctx.strokeStyle = 'rgba(255,200,140,0.05)'; ctx.lineWidth = 3;
        for (let k = 0; k < 26; k++) {
            ctx.beginPath();
            for (let x = 0; x <= W; x += 40) ctx.lineTo(x, k * 76 + Math.sin(x / 120 + k) * 10);
            ctx.stroke();
        }
        glowDisc(ctx, 540, 800, 900, '#ffb35c', 0.16);
        PARTS.slice(0, 20).forEach(q => {
            const x = (q.x * W + t * 8 * q.v) % W, y = q.y * 1500 + Math.sin(t * 0.5 + q.p) * 30;
            glowDisc(ctx, x, y, 4 + q.s * 5, '#ffe2a8', 0.4 * (0.5 + 0.5 * Math.sin(t * 2 + q.p)));
        });
        diya(ctx, 120, 1420, t, 0, 1.2); diya(ctx, 960, 1420, t, 1, 1.2);
    }
    function page(ctx, x, y, w, h, side) {
        const g = ctx.createLinearGradient(side === 'left' ? x + w : x, 0, side === 'left' ? x : x + w, 0);
        g.addColorStop(0, '#d9bd86'); g.addColorStop(0.12, '#f6e6c2'); g.addColorStop(1, '#efd9a8');
        ctx.fillStyle = g; ctx.fillRect(x, y, w, h);
        ctx.strokeStyle = 'rgba(140,90,40,0.10)'; ctx.lineWidth = 2;
        for (let k = 1; k < 18; k++) { ctx.beginPath(); ctx.moveTo(x + 30, y + k * h / 18); ctx.lineTo(x + w - 30, y + k * h / 18); ctx.stroke(); }
        ctx.strokeStyle = 'rgba(122,31,18,0.35)'; ctx.lineWidth = 3;
        ctx.strokeRect(x + 18, y + 18, w - 36, h - 36);
    }
    function openBook(ctx) {
        const { x, y, w, h } = BOOK;
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.6)'; ctx.shadowBlur = 50; ctx.shadowOffsetY = 20;
        ctx.fillStyle = '#5e160d'; ctx.beginPath(); ctx.roundRect(x - 14, y - 14, w + 28, h + 28, 20); ctx.fill();
        ctx.restore();
        page(ctx, x, y, w / 2, h, 'left');
        page(ctx, x + w / 2, y, w / 2, h, 'right');
        const sp = ctx.createLinearGradient(540 - 40, 0, 540 + 40, 0);
        sp.addColorStop(0, 'rgba(90,50,20,0)'); sp.addColorStop(0.5, 'rgba(90,50,20,0.45)'); sp.addColorStop(1, 'rgba(90,50,20,0)');
        ctx.fillStyle = sp; ctx.fillRect(500, y, 80, h);
    }
    function pageTurn(ctx, p) {
        if (p <= 0 || p >= 1) return;
        const { y, w, h } = BOOK, half = w / 2;
        const right = p < 0.5, k = right ? 1 - p * 2 : (p - 0.5) * 2, pw = half * k;
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.35)'; ctx.shadowBlur = 30;
        const x0 = right ? 540 : 540 - pw;
        const g = ctx.createLinearGradient(x0, 0, x0 + Math.max(1, pw), 0);
        g.addColorStop(0, right ? '#f3e2bd' : '#cfae72'); g.addColorStop(1, right ? '#cfae72' : '#f3e2bd');
        ctx.fillStyle = g; ctx.fillRect(x0, y - 6, pw, h + 12);
        ctx.restore();
    }
    function bookCover(ctx, it, cx, cy, w, h, a, local) {
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.translate(cx, cy); ctx.scale(lerp(0.9, 1, easeOut(a)), lerp(0.9, 1, easeOut(a)));
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.6)'; ctx.shadowBlur = 50; ctx.shadowOffsetY = 20;
        const g = ctx.createLinearGradient(-w / 2, 0, w / 2, 0);
        g.addColorStop(0, '#5a130b'); g.addColorStop(0.5, '#8a2414'); g.addColorStop(1, '#5a130b');
        ctx.fillStyle = g; ctx.beginPath(); ctx.roundRect(-w / 2, -h / 2, w, h, 26); ctx.fill();
        ctx.restore();
        ctx.strokeStyle = GOLD; ctx.lineWidth = 6; ctx.strokeRect(-w / 2 + 34, -h / 2 + 34, w - 68, h - 68);
        ctx.lineWidth = 2; ctx.strokeRect(-w / 2 + 50, -h / 2 + 50, w - 100, h - 100);
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([sx, sy]) => star4(ctx, sx * (w / 2 - 60), sy * (h / 2 - 60), 26, GOLD));
        if (imgReady(it._imgEl)) {
            const r = Math.min(w, h) * 0.24, my = -h * 0.17;
            ctx.save(); ctx.beginPath(); ctx.arc(0, my, r, 0, Math.PI * 2); ctx.clip();
            const img = it._imgEl, s = Math.max(2 * r / img.naturalWidth, 2 * r / img.naturalHeight) * (1.05 + 0.05 * clamp(local / 6));
            ctx.drawImage(img, -img.naturalWidth * s / 2, my - img.naturalHeight * s / 2, img.naturalWidth * s, img.naturalHeight * s);
            ctx.restore();
            ctx.strokeStyle = GOLD; ctx.lineWidth = 7; ctx.beginPath(); ctx.arc(0, my, r, 0, Math.PI * 2); ctx.stroke();
            textBox(ctx, `॥ ${K.str(it.title)} ॥`, 0, h * 0.18, w - 160, 190, 74, '#ffd36b', { minSize: 36, shadow: 'rgba(0,0,0,0.6)' });
            textBox(ctx, it.subtitle, 0, h * 0.34, w - 180, 70, 44, '#fff0d0', { minSize: 24 });
        } else {
            ctx.fillStyle = 'rgba(246,196,83,0.85)'; ctx.font = K.font(150); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('ॐ', 0, -h * 0.22);
            textBox(ctx, `॥ ${K.str(it.title)} ॥`, 0, h * 0.06, w - 160, 230, 84, '#ffd36b', { minSize: 36, shadow: 'rgba(0,0,0,0.6)' });
            textBox(ctx, it.subtitle, 0, h * 0.27, w - 180, 80, 48, '#fff0d0', { minSize: 24 });
        }
        ctx.restore();
    }
    const INK = '#4a2310', INK2 = '#8a2a12';
    const GRANTH = {
        bg: woodBg,
        intro(ctx, it, { local }) { bookCover(ctx, it, 540, 820, 820, 1000, clamp(local / 0.7), local); },
        overview(ctx, it, { local, dur }) {
            openBook(ctx);
            const L0 = BOOK.x + 50, Lw = BOOK.w / 2 - 100;
            const head = it.source ? `॥ ${it.source} ॥` : K.str(it.title);
            ctx.save();
            ctx.globalAlpha = clamp(local / 0.5);
            ctx.fillStyle = 'rgba(122,31,18,0.8)'; ctx.font = K.font(120); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('ॐ', L0 + Lw / 2, 620);
            textBox(ctx, head, L0 + Lw / 2, 860, Lw, 260, 60, INK2, { minSize: 30 });
            ctx.restore();
            const R0 = 540 + 50, Rw = BOOK.w / 2 - 100, n = it.items.length, step = Math.min(0.6, Math.max(0.25, (dur - 1.2) / n));
            const rowH = Math.min(150, (BOOK.h - 140) / n);
            it.items.forEach((item, i) => {
                const p = clamp((local - 0.5 - i * step) / 0.5);
                if (p <= 0) return;
                const y = BOOK.y + 90 + rowH * (i + 0.5);
                ctx.save();
                ctx.beginPath(); ctx.rect(R0, y - rowH / 2, Rw * p, rowH); ctx.clip(); // likhawat jaisa dheere khulna
                ctx.fillStyle = INK2; ctx.font = K.font(44); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
                ctx.fillText(num(i + 1, it.lang) + '.', R0 + 10, y);
                ctx.fillStyle = INK; K.fitOneLine(ctx, item.name, Rw - 90, 44, 24);
                ctx.fillText(item.name, R0 + 80, y);
                ctx.restore();
            });
        },
        item(ctx, it, { j, local, t }) {
            const item = it.items[j];
            openBook(ctx);
            const L0 = BOOK.x + 50, Lw = BOOK.w / 2 - 100, cxL = L0 + Lw / 2;
            const a = clamp((local - 0.5) / 0.4);
            ctx.save();
            ctx.globalAlpha *= a;
            ctx.fillStyle = INK2; ctx.beginPath(); ctx.arc(cxL, 520, 72, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#ffe9b8'; ctx.font = K.font(80); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(num(j + 1, it.lang), cxL, 526);
            textBox(ctx, item.name, cxL, 730, Lw, 230, 66, INK, { minSize: 32 });
            ctx.strokeStyle = 'rgba(122,31,18,0.5)'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(cxL - 120, 880); ctx.lineTo(cxL + 120, 880); ctx.stroke();
            star4(ctx, cxL, 880, 14, INK2);
            textBox(ctx, item.result, cxL, 1010, Lw, 200, 50, INK2, { minSize: 28 });
            ctx.restore();
            effect(ctx, item.effect, 785, 780, local - 0.5, t, colorOf(item));
            visual(ctx, item, 785, 780, 400, 470, local, t, 0.6, 0.88);
            pageTurn(ctx, local / 0.55);
        },
        outro(ctx, it, { local, t }) {
            openBook(ctx);
            const L0 = BOOK.x + 50, Lw = BOOK.w / 2 - 100;
            const q = K.str(it.question).trim() || L(it.lang).ask;
            ctx.save();
            ctx.globalAlpha = clamp((local - 0.3) / 0.6);
            textBox(ctx, q + ' 👇', L0 + Lw / 2, 810, Lw, 520, 64, INK2, { minSize: 32 });
            ctx.restore();
            ctx.save(); ctx.translate(785, 860); lotus(ctx, 0, 0, easeOut((local - 0.2) / 1.3), t, 1.05); ctx.restore();
            effect(ctx, 'sparkles', 785, 760, local, t, GOLD);
        },
        cover(ctx, it) {
            bookCover(ctx, it, 540, 790, 860, 1060, 1, 0);
            const hook = K.str(it.hook).trim();
            if (hook) pill(ctx, hook + ' 👇', 540, 1440, { bg: 'rgba(122,31,18,0.95)', fg: '#fff3d6', border: rgba(GOLD, 0.9), size: 46, padX: 40 });
        },
    };

    // =====================================================================
    //  🔢 STYLE: COUNTDOWN — bade ank, slide hote cards, progress
    // =====================================================================
    function burstBg(ctx, it, t) {
        const th = theme(it);
        const g = ctx.createRadialGradient(540, 700, 50, 540, 700, 1500);
        g.addColorStop(0, th.sky[2]); g.addColorStop(0.5, th.sky[1]); g.addColorStop(1, th.sky[0]);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        ctx.save();
        ctx.translate(540, 700); ctx.rotate(t * 0.08);
        ctx.fillStyle = 'rgba(255,255,255,0.045)';
        for (let k = 0; k < 16; k++) { ctx.rotate(Math.PI / 8); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-120, -1500); ctx.lineTo(120, -1500); ctx.fill(); }
        ctx.restore();
        ctx.save();
        ctx.strokeStyle = 'rgba(255,255,255,0.035)'; ctx.lineWidth = 40;
        const off = (t * 40) % 160;
        for (let x = -H; x < W + H; x += 160) { ctx.beginPath(); ctx.moveTo(x + off, 0); ctx.lineTo(x + off - H, H); ctx.stroke(); }
        ctx.restore();
        PARTS.slice(0, 18).forEach(q => glowDisc(ctx, q.x * W, ((q.y * H) - t * 30 * q.v + H * 10) % H, 6 + q.s * 8, th.accent, 0.35));
    }
    function progressDots(ctx, it, j) {
        const n = it.items.length, w = 700, gap = 14, seg = (w - gap * (n - 1)) / n, x0 = 540 - w / 2;
        for (let i = 0; i < n; i++) {
            ctx.fillStyle = i <= j ? theme(it).accent : 'rgba(255,255,255,0.22)';
            ctx.beginPath(); ctx.roundRect(x0 + i * (seg + gap), 178, seg, 12, 6); ctx.fill();
        }
    }
    function bigNumber(ctx, text, x, y, size, color, p) {
        if (p <= 0) return;
        ctx.save();
        ctx.translate(x, y); ctx.scale(1, Math.max(0.02, easeBack(p)));
        ctx.font = K.font(size); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.lineJoin = 'round'; ctx.lineWidth = size / 9; ctx.strokeStyle = 'rgba(0,0,0,0.55)'; ctx.strokeText(text, 0, 0);
        ctx.shadowColor = color; ctx.shadowBlur = 40; ctx.fillStyle = color; ctx.fillText(text, 0, 0);
        ctx.restore();
    }
    function card(ctx, x, y, w, h, border) {
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.5)'; ctx.shadowBlur = 40; ctx.shadowOffsetY = 14;
        ctx.fillStyle = 'rgba(18,10,24,0.78)'; ctx.beginPath(); ctx.roundRect(x, y, w, h, 40); ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = border; ctx.lineWidth = 5; ctx.stroke();
        ctx.restore();
    }
    const COUNTDOWN = {
        bg: burstBg,
        intro(ctx, it, { local }) {
            const words = K.str(it.title).split(/\s+/).filter(Boolean);
            ctx.save();
            ctx.font = K.font(120);
            const lines = []; let line = '';
            words.forEach(w => { const test = line ? line + ' ' + w : w; if (line && ctx.measureText(test).width > W - 140) { lines.push(line); line = w; } else line = test; });
            if (line) lines.push(line);
            lines.forEach((ln, li) => {
                const y = 520 + li * 145 - (lines.length - 1) * 72;
                const p = easeBack((local - 0.15 - li * 0.25) / 0.45);
                if (p <= 0.01) return;
                ctx.save(); ctx.translate(540, y); ctx.scale(p, p);
                const sz = K.fitOneLine(ctx, ln, W - 120, 120, 60);
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.lineJoin = 'round'; ctx.lineWidth = sz / 7; ctx.strokeStyle = 'rgba(0,0,0,0.6)'; ctx.strokeText(ln, 0, 0);
                ctx.fillStyle = '#ffffff'; ctx.fillText(ln, 0, 0);
                ctx.restore();
            });
            ctx.restore();
            if (it.subtitle) pill(ctx, it.subtitle, 540, 800, { bg: rgba(theme(it).accent, 0.9), fg: '#2a1406', size: 44, scale: easeBack((local - 0.7) / 0.4) });
            const p = clamp((local - 1.0) / 0.5);
            if (p > 0) {
                glowDisc(ctx, 540, 1110, 260 * p, theme(it).accent, 0.5);
                bigNumber(ctx, num(it.items.length, it.lang), 540, 1110, 330, theme(it).accent, p);
            }
        },
        overview(ctx, it, { local, dur }) {
            const n = it.items.length, step = Math.min(0.5, Math.max(0.2, (dur - 1) / n)), rowH = Math.min(150, 1100 / n);
            it.items.forEach((item, i) => {
                const p = easeOut((local - 0.3 - i * step) / 0.45);
                if (p <= 0) return;
                const y = 330 + rowH * i, dir = i % 2 ? 1 : -1, ch = rowH - 24;
                ctx.save();
                ctx.translate(dir * (1 - p) * 900, 0); ctx.globalAlpha *= p;
                card(ctx, 110, y, 860, ch, rgba(colorOf(item), 0.9));
                ctx.fillStyle = colorOf(item); ctx.beginPath(); ctx.arc(190, y + ch / 2, ch * 0.36, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#1a0d04'; ctx.font = K.font(Math.min(54, rowH * 0.4)); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(num(i + 1, it.lang), 190, y + ch / 2 + 2);
                ctx.fillStyle = '#fff'; ctx.textAlign = 'left';
                K.fitOneLine(ctx, item.name, 680, Math.min(52, rowH * 0.38), 24);
                ctx.fillText(item.name, 260, y + ch / 2 + 2);
                ctx.restore();
            });
        },
        item(ctx, it, { j, local, t }) {
            const item = it.items[j], col = colorOf(item);
            progressDots(ctx, it, j);
            effect(ctx, item.effect, 540, 860, local, t, col);
            bigNumber(ctx, num(j + 1, it.lang), 540, 380, 280, col, clamp(local / 0.45));
            const p = easeOut((local - 0.3) / 0.5);
            if (p > 0) {
                const dx = (1 - p) * 1000;
                ctx.save(); ctx.translate(dx, 0); card(ctx, 90, 560, 900, 840, rgba(col, 0.95)); ctx.restore();
                visual(ctx, item, 540 + dx, 830, 560, 440, local, t, 0.55);
                ctx.save(); ctx.translate(dx, 0); textBox(ctx, item.name, 540, 1145, 820, 120, 64, '#ffffff', { minSize: 32 }); ctx.restore();
                pill(ctx, item.result, 540, 1290, { bg: rgba(col, 0.25), fg: '#fff7e6', border: rgba(col, 0.95), size: 40, scale: easeBack((local - 1.0) / 0.4) });
            }
        },
        outro(ctx, it, { local, t }) {
            effect(ctx, 'confetti', 540, 800, local, t, GOLD);
            const n = it.items.length, gap = Math.min(170, 880 / n);
            it.items.forEach((item, i) => {
                const p = easeBack((local - 0.2 - i * 0.12) / 0.4);
                if (p <= 0.01) return;
                const x = 540 + (i - (n - 1) / 2) * gap;
                ctx.save(); ctx.translate(x, 520); ctx.scale(p, p);
                ctx.fillStyle = colorOf(item); ctx.beginPath(); ctx.arc(0, 0, Math.min(70, gap * 0.42), 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#1a0d04'; ctx.font = K.font(Math.min(70, gap * 0.45)); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(num(i + 1, it.lang), 0, 3);
                ctx.restore();
            });
            const q = K.str(it.question).trim() || L(it.lang).ask;
            const a = easeBack((local - 1.0) / 0.45);
            if (a > 0.01) {
                ctx.save(); ctx.translate(540, 880); ctx.scale(a, a); ctx.translate(-540, -880);
                card(ctx, 100, 720, 880, 330, rgba(theme(it).accent, 0.95));
                textBox(ctx, q + ' 👇', 540, 885, 800, 280, 62, '#ffffff', { minSize: 30 });
                ctx.restore();
            }
        },
        cover(ctx, it) {
            const th = theme(it);
            glowDisc(ctx, 540, 860, 520, th.accent, 0.45);
            bigNumber(ctx, num(it.items.length, it.lang), 540, 860, 560, th.accent, 1);
            textBox(ctx, it.title, 540, 360, W - 120, 300, 120, '#ffffff', { minSize: 56, shadow: 'rgba(0,0,0,0.7)' });
            if (it.subtitle) pill(ctx, it.subtitle, 540, 1230, { bg: rgba(th.accent, 0.95), fg: '#2a1406', size: 50, padX: 40 });
            const hook = K.str(it.hook).trim();
            if (hook) pill(ctx, hook + ' 👇', 540, 1400, { bg: 'rgba(20,10,30,0.9)', fg: '#fff3d6', border: rgba(th.accent, 0.9), size: 44, padX: 40 });
        },
    };

    // =====================================================================
    //  ✅❌ STYLE: KYA KAREIN / KYA NA KAREIN
    // =====================================================================
    function dosBg(ctx, it, t, tint = null) {
        const g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, '#101624'); g.addColorStop(1, '#05070c');
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        if (tint) glowDisc(ctx, 540, 780, 950, tint, 0.28);
        ctx.strokeStyle = 'rgba(255,255,255,0.04)'; ctx.lineWidth = 2;
        for (let x = 0; x <= W; x += 90) { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke(); }
        for (let y = 0; y <= H; y += 90) { ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke(); }
        PARTS.slice(0, 14).forEach(q => glowDisc(ctx, q.x * W, (q.y * H + Math.sin(t * 0.4 + q.p) * 40), 5 + q.s * 6, '#ffffff', 0.12));
    }
    function mark(ctx, kind, x, y, r, p, shake = 0) {
        if (p <= 0.01) return;
        const c = kind === 'dont' ? NO_C : OK_C;
        ctx.save();
        ctx.translate(x, y); ctx.rotate(shake); ctx.scale(p, p);
        glowDisc(ctx, 0, 0, r * 1.6, c, 0.45);
        ctx.fillStyle = c; ctx.beginPath(); ctx.arc(0, 0, r, 0, Math.PI * 2); ctx.fill();
        ctx.strokeStyle = '#fff'; ctx.lineWidth = r * 0.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath();
        if (kind === 'dont') { ctx.moveTo(-r * 0.38, -r * 0.38); ctx.lineTo(r * 0.38, r * 0.38); ctx.moveTo(r * 0.38, -r * 0.38); ctx.lineTo(-r * 0.38, r * 0.38); }
        else { ctx.moveTo(-r * 0.42, 0); ctx.lineTo(-r * 0.1, r * 0.32); ctx.lineTo(r * 0.45, -r * 0.3); }
        ctx.stroke();
        ctx.restore();
    }
    const DOS = {
        bg(ctx, it, t, o) { dosBg(ctx, it, t, o && o.item ? (kindOf(o.item) === 'dont' ? NO_C : OK_C) : null); },
        intro(ctx, it, { local }) {
            textBox(ctx, it.title, 540, 470, W - 140, 300, 110, '#ffffff', { minSize: 52, shadow: 'rgba(0,0,0,0.6)' });
            if (it.subtitle) pill(ctx, it.subtitle, 540, 700, { bg: 'rgba(255,255,255,0.12)', fg: '#ffffff', border: 'rgba(255,255,255,0.4)', size: 42, scale: easeBack((local - 0.5) / 0.4) });
            const p1 = easeBack((local - 0.8) / 0.45), p2 = easeBack((local - 1.1) / 0.45);
            mark(ctx, 'do', 320, 1030, 150, p1, Math.sin(local * 3) * 0.05);
            mark(ctx, 'dont', 760, 1030, 150, p2, -Math.sin(local * 3) * 0.05);
            pill(ctx, KIND_LABEL.do[it.lang] || KIND_LABEL.do.hindi, 320, 1260, { bg: OK_C, size: 44, scale: p1 });
            pill(ctx, KIND_LABEL.dont[it.lang] || KIND_LABEL.dont.hindi, 760, 1260, { bg: NO_C, size: 44, scale: p2 });
        },
        overview(ctx, it, { local }) {
            const cols = { do: it.items.filter(x => kindOf(x) === 'do'), dont: it.items.filter(x => kindOf(x) === 'dont') };
            [['do', 290], ['dont', 790]].forEach(([k, x], ci) => {
                const c = k === 'dont' ? NO_C : OK_C;
                const p = easeOut((local - 0.2 - ci * 0.25) / 0.45);
                if (p <= 0) return;
                ctx.save(); ctx.globalAlpha *= p;
                ctx.fillStyle = rgba(c, 0.14); ctx.strokeStyle = rgba(c, 0.8); ctx.lineWidth = 4;
                ctx.beginPath(); ctx.roundRect(x - 230, 300, 460, 1120, 36); ctx.fill(); ctx.stroke();
                ctx.restore();
                mark(ctx, k, x, 400, 70, p);
                pill(ctx, KIND_LABEL[k][it.lang] || KIND_LABEL[k].hindi, x, 530, { bg: c, size: 40, scale: p });
                const rowH = Math.min(150, 820 / Math.max(1, cols[k].length));
                cols[k].forEach((item, i) => {
                    const q = easeOut((local - 0.7 - ci * 0.3 - i * 0.3) / 0.4);
                    if (q <= 0) return;
                    ctx.save(); ctx.globalAlpha *= q; ctx.translate(0, (1 - q) * 30);
                    textBox(ctx, item.name, x, 640 + rowH * (i + 0.5), 400, rowH - 16, 44, '#ffffff', { minSize: 24 });
                    ctx.restore();
                });
            });
        },
        item(ctx, it, { j, local, t }) {
            const item = it.items[j], k = kindOf(item), c = k === 'dont' ? NO_C : OK_C;
            pill(ctx, KIND_LABEL[k][it.lang] || KIND_LABEL[k].hindi, 540, 250, { bg: c, size: 50, padX: 44, scale: easeBack(local / 0.4) });
            effect(ctx, item.effect, 540, 720, local, t, c);
            visual(ctx, Object.assign(Object.create(item), { color: k === 'dont' ? 'red' : 'green' }), 540, 720, 600, 540, local, t, 0.25);
            // Thappa (stamp): bada ✓/✗ upar se girta hai, halka jhatka
            const sp = clamp((local - 0.9) / 0.3);
            if (sp > 0) {
                const s = lerp(2.2, 1, easeOut(sp));
                const after = Math.max(0, local - 1.2), shake = Math.sin(after * 30) * 0.06 * Math.max(0, 1 - after * 3);
                ctx.save(); ctx.globalAlpha *= sp;
                mark(ctx, k, 540 + 250, 720 + 220, 90 * s, 1, -0.15 + shake);
                ctx.restore();
            }
            textBox(ctx, item.name, 540, 1110, 900, 130, 68, '#ffffff', { minSize: 34, shadow: 'rgba(0,0,0,0.6)' });
            pill(ctx, item.result, 540, 1260, { bg: rgba(c, 0.25), fg: '#ffffff', border: rgba(c, 0.95), size: 40, scale: easeBack((local - 1.1) / 0.4) });
        },
        outro(ctx, it, { local }) {
            const nDo = it.items.filter(x => kindOf(x) === 'do').length, nNo = it.items.length - nDo;
            const p1 = easeBack((local - 0.2) / 0.45), p2 = easeBack((local - 0.45) / 0.45);
            mark(ctx, 'do', 330, 560, 120, p1); mark(ctx, 'dont', 750, 560, 120, p2);
            if (p1 > 0) bigNumber(ctx, num(nDo, it.lang), 330, 760, 110, OK_C, p1);
            if (p2 > 0) bigNumber(ctx, num(nNo, it.lang), 750, 760, 110, NO_C, p2);
            const q = K.str(it.question).trim() || L(it.lang).ask;
            const a = easeBack((local - 1.0) / 0.45);
            if (a > 0.01) {
                ctx.save(); ctx.translate(540, 1080); ctx.scale(a, a); ctx.translate(-540, -1080);
                card(ctx, 100, 930, 880, 300, 'rgba(255,255,255,0.6)');
                textBox(ctx, q + ' 👇', 540, 1080, 800, 250, 60, '#ffffff', { minSize: 30 });
                ctx.restore();
            }
        },
        cover(ctx, it) {
            ctx.save();
            ctx.fillStyle = rgba(OK_C, 0.32); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(W, 0); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();
            ctx.fillStyle = rgba(NO_C, 0.32); ctx.beginPath(); ctx.moveTo(W, 0); ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();
            ctx.restore();
            mark(ctx, 'do', 300, 860, 190, 1); mark(ctx, 'dont', 780, 1060, 190, 1);
            textBox(ctx, it.title, 540, 380, W - 120, 320, 118, '#ffffff', { minSize: 56, shadow: 'rgba(0,0,0,0.8)' });
            const hook = K.str(it.hook).trim();
            if (hook) pill(ctx, hook + ' 👇', 540, 1400, { bg: 'rgba(10,12,20,0.92)', fg: '#ffffff', border: 'rgba(255,255,255,0.6)', size: 44, padX: 40 });
        },
    };

    const STYLES = { granth: GRANTH, countdown: COUNTDOWN, dos: DOS };
    // 📖 Bhakti Kahani (cartoon baal bhakt) — alag file (_kahani), yahan ke helpers ke saath
    if (window.ToonKahaniFactory) {
        STYLES.kahani = window.ToonKahaniFactory({ K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme });
    }
    // 📜 Katha (kahani roop: sawaal → katha → upay → seekh) — alag file (_story), ReelDeities kirdaar
    if (window.ToonStoryFactory) {
        STYLES.story = window.ToonStoryFactory({ K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme,
            effect, mandala, GOLD, background, kahaniBg: STYLES.kahani ? STYLES.kahani.bg : null });
    }
    // 🎬 AI Cinematic Video (har drishya AI painting + Ken Burns motion + crossfade) — alag file (_ai_scene)
    if (window.ToonAiSceneFactory) {
        STYLES.ai_scene = window.ToonAiSceneFactory({ K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme,
            effect, mandala, GOLD, imgReady, background });
    }
    // 📖 Storybook Animation (@granthvani style — clean upper captions, paper grain, ambient leaves/fireflies)
    if (window.ToonStorybookFactory) {
        STYLES.storybook = window.ToonStorybookFactory({ K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme,
            effect, mandala, GOLD, imgReady, background, subtitles, L });
    }
    // 🎭 2D Cutout Animation (Storybook) — parat-dar-parat manch, ReelDeities ke kirdaar (palak / bolta munh), camera focus.
    //    Text ka UI kit Storybook wala hi (sharedStorybook); shivling / diya / kalash / tulsi = upar ke HEROES.
    if (window.ToonCutoutStorybookFactory) {
        STYLES.storybook_2d = window.ToonCutoutStorybookFactory({ K, W, H, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, theme,
            GOLD, imgReady, heroes: HEROES, sharedStorybook: () => STYLES.storybook?.shared });
    }
    // 🎨 Designer styles (✨ Divya Mandala, 🟧 Bold Poster) — alag file (_designer)
    if (window.ToonDesignFactory) {
        Object.assign(STYLES, window.ToonDesignFactory({ K, W, H, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, theme,
            effect, visual, num, colorOf, L, GOLD, mandala }));
    }

    /** Ek frame: t (sec) par poori drawing (ctx pehle se 1080×1920 scale par). */
    function frame(ctx, it, timing, t, { subtitles: subs = true } = {}) {
        const segs = segments(it), st = timing.starts;
        let seg = 0;
        for (let i = 0; i < st.length; i++) if (t >= st[i]) seg = i;
        seg = Math.min(seg, segs.length - 1);
        const local = t - st[seg];
        const dur = (st[seg + 1] ?? timing.seconds) - st[seg];
        const n = it.items.length;
        const isItem = seg >= 2 && seg < 2 + n;

        // Naye styles (Granth / Countdown / Kya karein) — apna background aur scene
        const S = STYLES[it.style];
        if (S) {
            const j = seg - 2, hl = isItem ? it.items[j].highlight || [] : [];
            const o = { j, local, dur, t, item: isItem ? it.items[j] : null, segText: segs[seg], highlights: hl, subs };
            S.bg(ctx, it, t, o);
            if (seg === 0) S.intro(ctx, it, o);
            else if (seg === 1) S.overview(ctx, it, o);
            else if (isItem) S.item(ctx, it, o);
            else S.outro(ctx, it, o);
            if (S.customLayout) {
                S.overlay?.(ctx, it, o);
            } else {
                if (subs) subtitles(ctx, segs[seg], local, dur, hl);
                chrome(ctx, it);
                fx(ctx, it, st, t);
            }
            return;
        }

        background(ctx, it, t);
        const top = hero(ctx, it, t, isItem ? 0.35 : 0.6 + 0.2 * Math.sin(t * 2));

        if (seg === 0) {
            if (imgReady(it._imgEl)) {
                framedImage(ctx, it._imgEl, 540, 500, 620, 560, local / 0.6, local, theme(it).accent);
                scroll(ctx, it, (local - 0.5) / 0.9, 870, 230);
            } else scroll(ctx, it, (local - 0.2) / 0.9);
        }
        else if (seg === 1) orbs(ctx, it, local, dur, t);
        else if (isItem) {
            const j = seg - 2, item = it.items[j];
            item._top = top;
            itemHeader(ctx, it, j, local);
            effect(ctx, item.effect, 540, Y.vig, local, t, colorOf(item));
            vignette(ctx, item, local, t);
            pill(ctx, item.result, 540, imgReady(item._imgEl) ? 890 : Y.result, { bg: rgba(colorOf(item), 0.22), fg: '#fff7e6', border: rgba(colorOf(item), 0.9), size: 38, scale: easeBack((local - 0.9) / 0.4) });
            if (it.action !== 'none') priest(ctx, it, t, local, item);
        } else drawOutro(ctx, it, local, t);

        if (subs) subtitles(ctx, segs[seg], local, dur, isItem ? it.items[seg - 2].highlight || [] : []);
        chrome(ctx, it);
        fx(ctx, it, st, t);
    }

    /** ✨ Intro → overview, pehli vastu aur outro par transition — har katha ka apna (ReelFx.pick). */
    function fx(ctx, it, st, t) {
        if (!window.ReelFx || !st || st.length < 3) return;
        window.ReelFx.at(ctx, t, [st[1], st[2], st[st.length - 1]].filter(c => c > 0.3), window.ReelFx.pick(K.str(it.title)), { color: theme(it).accent });
    }

    // ---------- 🖼 Cover (thumbnail) ----------
    const COVER_LEAD = 1.0;
    function drawCover(ctx, it) {
        const S = STYLES[it.style];
        if (S) { S.bg(ctx, it, 0.7, {}); S.cover(ctx, it); if (!S.customLayout) chrome(ctx, it); return; }
        background(ctx, it, 0.7);
        if (imgReady(it._imgEl)) {
            framedImage(ctx, it._imgEl, 540, 850, 700, 640, 1, 0, theme(it).accent);
            coverText(ctx, it, 300, 425, 1270);
            return;
        }
        hero(ctx, it, 0.7, 0.9);
        ctx.save();
        ctx.translate(540, 520);
        ctx.fillStyle = 'rgba(255,214,120,0.10)';
        for (let k = 0; k < 24; k++) { ctx.rotate(Math.PI / 12); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-70, -900); ctx.lineTo(70, -900); ctx.fill(); }
        ctx.restore();
        coverText(ctx, it, 470, 610, 800);
    }

    function coverText(ctx, it, yTitle, ySub, yHook) {
        const big = (text, y, size, min, color) => {
            if (!text) return;
            ctx.save();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            const sz = K.fitOneLine(ctx, text, W - 110, size, min);
            ctx.lineJoin = 'round'; ctx.strokeStyle = '#2a1206'; ctx.lineWidth = Math.round(sz / 6);
            ctx.strokeText(text, 540, y);
            ctx.shadowColor = 'rgba(255,190,80,0.7)'; ctx.shadowBlur = 30;
            ctx.fillStyle = color; ctx.fillText(text, 540, y);
            ctx.restore();
        };
        big(K.str(it.title), yTitle, 120, 60, '#ffd36b');
        big(K.str(it.subtitle), ySub, 84, 44, '#fff3d6');
        const hook = K.str(it.hook).trim();
        if (hook) pill(ctx, hook + ' 👇', 540, yHook, { bg: 'rgba(122,31,18,0.9)', fg: '#fff3d6', border: rgba(GOLD, 0.9), size: 46, padX: 40 });
        chrome(ctx, it);
    }

    function videoFrame(ctx, it, timing, t) {
        if (t >= COVER_LEAD) { frame(ctx, it, timing, t - COVER_LEAD); return; }
        const fade = clamp((COVER_LEAD - t) / 0.25);
        if (fade < 1) frame(ctx, it, timing, 0);
        ctx.save();
        ctx.globalAlpha = fade;
        drawCover(ctx, it);
        ctx.restore();
    }

    function prep(ctx, canvas) {
        const s = canvas.width / W;
        ctx.setTransform(s, 0, 0, s, 0, 0);
        ctx.globalAlpha = 1; ctx.shadowBlur = 0; ctx.shadowColor = 'transparent'; ctx.shadowOffsetY = 0;
        ctx.setLineDash([]);
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    }
    function drawCoverAt(canvas, it) { const ctx = canvas.getContext('2d'); prep(ctx, canvas); drawCover(ctx, it); }
    function coverDataUrl(it) {
        const c = document.createElement('canvas'); c.width = 1080; c.height = 1920;
        drawCoverAt(c, it);
        return c.toDataURL('image/jpeg', 0.9);
    }

    /** Awaaz na ho to andaaze ka timing (~13 akshar/sec). */
    function estimateTiming(segs) {
        const starts = []; let t = 0;
        segs.forEach(s => { starts.push(t); t += Math.max(3.5, s.length / 13 + 0.7); });
        return { seconds: t, starts };
    }

    /** Canvas par live preview (awaaz ho to uske saath sync). */
    function play(canvas, it, timing, audioUrl, onEnd) {
        const ctx = canvas.getContext('2d');
        const total = timing.seconds + 0.9;
        const audio = audioUrl ? new Audio(audioUrl) : null;
        let raf = null, stopped = false;
        const t0 = performance.now();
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
        if (window.ReelDeities) await window.ReelDeities.load(undefined, true);   // 📜 Katha / 🎭 cutout ke kirdaar (+ roop) — frame se pehle taiyaar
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

    return { COVER_LEAD, segments, estimateTiming, drawCoverAt, coverDataUrl, play, encode, frame, videoFrame, prep, L };
})();
</script>
