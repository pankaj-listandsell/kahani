{{--
    🏔 ReelParallax — background me gehraai: 3 parten (door → paas) alag speed se sarakti hain, beech me dhundh.
    Door wali dheere, paas wali tez — camera chalta hua lagta hai, video "flat" nahi lagti.

    ReelParallax.scene(ctx, t, {
        kind:   'hills' | 'mountains' | 'city' | 'forest' | 'temples' | 'dunes' | 'waves' | 'clouds',
        top:    door wali part kahan se (y),   gap: parton ke beech (y),
        colors: [door, beech, paas] (hex),     mist: dhundh ka rang (hex) ya null,
        speed:  1 (camera ki chaal),           lights: true → shehar / mandir me jalti khidkiyan,
        alpha:  1,  seed: 1
    })
    Sab kuch t se tay (random nahi) — preview aur video ek jaise. Text nahi banata (ReelSafe par asar nahi).
--}}
<script>
window.ReelParallax = window.ReelParallax || (function () {
    const W = 1080, H = 1920, TAU = Math.PI * 2;
    const SPEED = [9, 22, 46];                    // px / sec: door, beech, paas
    function rng(seed) { let s = Math.max(1, Math.floor(seed)); return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    function rgba(hex, a) {
        const n = parseInt(String(hex || '#000000').slice(1), 16);
        return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
    }
    /** #hex ko kisi doosre rang ki taraf mix (k = 0…1) — door wali part aasmaan me ghuli dikhe. */
    function mix(a, b, k) {
        const p = x => parseInt(String(x).slice(1), 16), A = p(a), B = p(b);
        const c = s => Math.round(((A >> s) & 255) * (1 - k) + ((B >> s) & 255) * k);
        return '#' + [16, 8, 0].map(s => c(s).toString(16).padStart(2, '0')).join('');
    }
    const mod = (x, m) => ((x % m) + m) % m;

    // Har kind ki ek "tile" (period P) — x par oonchai deti hai; tile dohraane se seamless scroll
    const P = 1080;
    const profiles = {
        hills:     (x, i, r) => Math.sin(x / P * TAU * (1 + i)) * 38 + Math.sin(x / P * TAU * (3 + i) + r) * 18,
        dunes:     (x, i, r) => Math.sin(x / P * TAU * (1 + i) + r) * 26 + Math.sin(x / P * TAU * 2 + i) * 12,
        mountains: (x, i, r) => {
            const k = 2 + i, u = mod(x / P * k + r, 1);        // tikone pahaad
            return -(1 - Math.abs(u * 2 - 1)) * (120 - i * 25) + Math.sin(x / P * TAU * 7 + r) * 10;
        },
    };

    function ridge(ctx, f, base, off, i, r, color) {
        ctx.fillStyle = color;
        ctx.beginPath(); ctx.moveTo(0, H);
        for (let x = 0; x <= W; x += 12) ctx.lineTo(x, base - f(x + off, i, r));
        ctx.lineTo(W, H); ctx.closePath(); ctx.fill();
    }

    // Shehar: har tile me imaaratein (seed se), khidkiyan
    function city(ctx, base, off, i, r, color, lights, t) {
        const R = rng(97 + i * 13 + r * 7), blocks = [];
        let x = 0;
        while (x < P) { const w = 50 + R() * (70 + i * 30); blocks.push([x, w, 80 + R() * (210 - i * 40), R()]); x += w + 6 + R() * 10; }
        ctx.fillStyle = color;
        for (let k = -1; k <= 1; k++) {
            blocks.forEach(([bx, w, h]) => {
                const X = bx - mod(off, P) + k * P;
                if (X > W || X + w < 0) return;
                ctx.fillRect(X, base - h, w, H - base + h);
            });
        }
        if (!lights || i < 1) return;
        for (let k = -1; k <= 1; k++) {
            blocks.forEach(([bx, w, h, q], n) => {
                const X = bx - mod(off, P) + k * P;
                if (X > W || X + w < 0) return;
                for (let wy = base - h + 18; wy < base - 10; wy += 34) {
                    for (let wx = X + 10; wx < X + w - 14; wx += 26) {
                        const on = Math.sin(wx * 0.37 + wy * 0.11 + n + q * 9) > 0.55;
                        if (!on) continue;
                        ctx.fillStyle = `rgba(255,214,120,${0.35 + 0.25 * Math.sin(t * 0.7 + wx + wy)})`;
                        ctx.fillRect(wx, wy, 9, 12);
                    }
                }
            });
        }
    }

    // Jungle: chid ke ped ki qatar
    function forest(ctx, base, off, i, r, color) {
        const R = rng(31 + i * 17 + r * 5), trees = [];
        let x = 0;
        while (x < P) { trees.push([x, 90 + R() * (90 + i * 70)]); x += 34 + R() * (30 + i * 22); }
        ctx.fillStyle = color;
        ctx.fillRect(0, base, W, H - base);
        for (let k = -1; k <= 1; k++) {
            trees.forEach(([tx, h]) => {
                const X = tx - mod(off, P) + k * P, w = h * 0.42;
                if (X - w > W || X + w < 0) return;
                for (let s = 0; s < 3; s++) {
                    const top = base - h + s * h * 0.24, bot = base - h * 0.15 - (2 - s) * h * 0.13, ww = w * (0.55 + s * 0.28);
                    ctx.beginPath(); ctx.moveTo(X, top); ctx.lineTo(X + ww / 2, bot); ctx.lineTo(X - ww / 2, bot); ctx.closePath(); ctx.fill();
                }
            });
        }
    }

    // Mandir ke shikhar (door ke gaon / ghat)
    function temples(ctx, base, off, i, r, color, lights, t) {
        const R = rng(53 + i * 19 + r * 3), list = [];
        let x = 0;
        while (x < P) { list.push([x, 50 + R() * 60, 90 + R() * (120 + i * 60)]); x += 120 + R() * 140; }
        ctx.fillStyle = color;
        ctx.fillRect(0, base, W, H - base);
        for (let k = -1; k <= 1; k++) {
            list.forEach(([tx, w, h]) => {
                const X = tx - mod(off, P) + k * P;
                if (X - w > W || X + w < 0) return;
                ctx.fillStyle = color;
                ctx.beginPath(); ctx.moveTo(X - w / 2, base); ctx.lineTo(X - w / 2, base - h * 0.3);
                ctx.bezierCurveTo(X - w / 2, base - h * 0.75, X - w * 0.15, base - h * 0.92, X, base - h);
                ctx.bezierCurveTo(X + w * 0.15, base - h * 0.92, X + w / 2, base - h * 0.75, X + w / 2, base - h * 0.3);
                ctx.lineTo(X + w / 2, base); ctx.closePath(); ctx.fill();
                ctx.fillRect(X - 1.5, base - h - 26, 3, 26);                         // dhwaj ka danda
                ctx.beginPath(); ctx.moveTo(X + 1.5, base - h - 26); ctx.lineTo(X + 22, base - h - 19); ctx.lineTo(X + 1.5, base - h - 12); ctx.fill();
                if (lights && i === 2) {
                    ctx.fillStyle = `rgba(255,200,110,${0.45 + 0.25 * Math.sin(t * 2 + tx)})`;
                    ctx.beginPath(); ctx.arc(X, base - h * 0.32, 5, 0, TAU); ctx.fill();
                }
            });
        }
    }

    // Lehrein: har part apni lay me hilti bhi hai
    function waves(ctx, base, off, i, r, color, t) {
        ctx.fillStyle = color;
        ctx.beginPath(); ctx.moveTo(0, H);
        for (let x = 0; x <= W; x += 12) {
            const X = x + off;
            ctx.lineTo(x, base + Math.sin(X / P * TAU * (3 + i) + t * (1.1 + i * 0.4) + r) * (10 + i * 7) + Math.sin(X / P * TAU * 7 - t * 0.8) * 5);
        }
        ctx.lineTo(W, H); ctx.closePath(); ctx.fill();
    }

    // Baadal: phoole hue gole
    function clouds(ctx, base, off, i, r, color) {
        const R = rng(71 + i * 11 + r), list = [];
        let x = 0;
        while (x < P) { list.push([x, R() * 60, 0.7 + R() * 0.6]); x += 220 + R() * 200; }
        ctx.fillStyle = color;
        ctx.fillRect(0, base + 40, W, H - base);
        for (let k = -1; k <= 1; k++) {
            list.forEach(([cx, dy, s]) => {
                const X = cx - mod(off, P) + k * P, sc = s * (0.8 + i * 0.35);
                if (X - 300 > W || X + 300 < 0) return;
                ctx.beginPath();
                [[0, 0, 120, 60], [-100, 22, 90, 45], [105, 18, 100, 50], [30, -36, 85, 50]].forEach(([dx, dy2, rx, ry]) => {
                    ctx.moveTo(X + dx * sc + rx * sc, base + dy + dy2 * sc);
                    ctx.ellipse(X + dx * sc, base + dy + dy2 * sc, rx * sc, ry * sc, 0, 0, TAU);
                });
                ctx.fill();
            });
        }
    }

    function scene(ctx, t, { kind = 'hills', top = 1300, gap = 90, colors, mist = null, speed = 1, lights = false, alpha = 1, seed = 1 } = {}) {
        const cols = colors && colors.length >= 3 ? colors : ['#3b4a6b', '#26324d', '#141b2e'];
        ctx.save();
        ctx.globalAlpha = alpha;
        for (let i = 0; i < 3; i++) {
            const base = top + i * gap, off = t * SPEED[i] * speed + seed * 137 * (i + 1), r = seed * 0.37 + i;
            const c = cols[i];
            if (profiles[kind]) ridge(ctx, profiles[kind], base, off, i, r, c);
            else if (kind === 'city') city(ctx, base, off, i, r, c, lights, t);
            else if (kind === 'forest') forest(ctx, base, off, i, r, c);
            else if (kind === 'temples') temples(ctx, base, off, i, r, c, lights, t);
            else if (kind === 'waves') waves(ctx, base, off, i, r, c, t);
            else if (kind === 'clouds') clouds(ctx, base, off, i, r, c);
            // Parton ke beech dhundh — door wali halki, gehraai ka ehsaas
            if (mist && i < 2) {
                const g = ctx.createLinearGradient(0, base - 40, 0, base + gap + 30);
                g.addColorStop(0, rgba(mist, 0)); g.addColorStop(0.55, rgba(mist, 0.28 - i * 0.08)); g.addColorStop(1, rgba(mist, 0));
                ctx.fillStyle = g; ctx.fillRect(0, base - 40, W, gap + 70);
            }
        }
        ctx.restore();
    }

    return { scene, mix, rgba };
})();
</script>
