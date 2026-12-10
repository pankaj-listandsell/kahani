{{--
    🖼 CoverKit — video ka cover (thumbnail) sirf ICON + TEXT se, har video ka design alag (koi tasveer nahi).
      CoverKit.drawAt(canvas, spec)   → card par preview
      CoverKit.dataUrl(spec)          → save ke liye JPEG data-URL (1080×1920)
    spec = { title, sub, tag, hook, icon, seed }
      title = bada text · sub = doosri line · tag = upar chhota label · hook = neeche ki patti (👇)
      icon  = emoji / chinh (♈ …) · seed = jis text se design chuna jaaye (na do to title)
    8 dhaanche × 12 rang × 5 pattern — seed se chuna, isliye har video ka cover alag dikhe (Facebook "same video" na samjhe),
    aur ek hi video ka cover har baar wahi (Hindi/Gujarati ke liye alag seed do to alag).
    Sab kuch 180…1480 ke beech (upar Reels ka header, neeche naam/caption).
--}}
<script>
window.CoverKit = window.CoverKit || (function () {
    const W = 1080, H = 1920, TAU = Math.PI * 2;
    const STACK = '"Noto Sans Devanagari", "Noto Sans Gujarati", sans-serif';
    const EMOJI = '"Segoe UI Emoji", "Apple Color Emoji", "Noto Color Emoji", "Segoe UI Symbol", sans-serif';
    const font = (s, w = 'bold') => `${w} ${s}px ${STACK}`;
    const str = v => String(v ?? '').replace(/\s+/g, ' ').trim();
    const hash = s => { let h = 2166136261; for (let i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619) >>> 0; } return h; };

    // a→b = background gradient · acc = chamak · ink = bg par title ka rang · dark = gehra bg
    const PAL = [
        { a: '#3a0a0a', b: '#b3261e', acc: '#ffc94a', ink: '#ffffff', dark: true },
        { a: '#0c1a4a', b: '#3c64c8', acc: '#ffd23f', ink: '#ffffff', dark: true },
        { a: '#2a0f3a', b: '#a24ea8', acc: '#ffd1f0', ink: '#ffffff', dark: true },
        { a: '#04261f', b: '#0f766e', acc: '#a7f3d0', ink: '#ffffff', dark: true },
        { a: '#2b1200', b: '#d97706', acc: '#fff3c4', ink: '#ffffff', dark: true },
        { a: '#0a0a1f', b: '#5b1a3a', acc: '#ff4d6d', ink: '#ffffff', dark: true },
        { a: '#041a2e', b: '#0e7490', acc: '#7dd3fc', ink: '#ffffff', dark: true },
        { a: '#fff6e8', b: '#ffc58a', acc: '#c2410c', ink: '#7c2d12', dark: false },
        { a: '#f6fcec', b: '#a7d98a', acc: '#2f7d4f', ink: '#1f4d2e', dark: false },
        { a: '#eef9ff', b: '#9fd8f5', acc: '#0369a1', ink: '#0c3a5e', dark: false },
        { a: '#fff0f6', b: '#f9a8d4', acc: '#be185d', ink: '#701a3f', dark: false },
        { a: '#fdfbea', b: '#facc15', acc: '#a16207', ink: '#422006', dark: false },
    ];

    // ---------- chhote helpers ----------
    function wrap(c, text, maxW) {
        const words = text.split(' '), lines = [];
        let line = '';
        for (const w of words) {
            const t = line ? line + ' ' + w : w;
            if (line && c.measureText(t).width > maxW) { lines.push(line); line = w; } else line = t;
        }
        if (line) lines.push(line);
        return lines;
    }
    /** text ko maxW × maxH me fit karke likho (font chhota karte jao). align: center | left */
    function text(c, s, x, cy, maxW, maxH, size, color, { min = 40, stroke = null, align = 'center', lh = 1.22 } = {}) {
        s = str(s);
        if (!s) return 0;
        let sz = size, lines;
        for (;;) { c.font = font(sz); lines = wrap(c, s, maxW); if (lines.length * sz * lh <= maxH || sz <= min) break; sz -= 3; }
        c.save();
        c.textAlign = align; c.textBaseline = 'middle'; c.lineJoin = 'round';
        lines.forEach((ln, i) => {
            const y = cy + (i - (lines.length - 1) / 2) * sz * lh;
            if (stroke) { c.lineWidth = Math.max(6, sz * 0.14); c.strokeStyle = stroke; c.strokeText(ln, x, y); }
            c.fillStyle = color; c.fillText(ln, x, y);
        });
        c.restore();
        return lines.length * sz * lh;
    }
    function pill(c, s, cx, cy, size, bg, fg, border = null) {
        s = str(s);
        if (!s) return;
        c.save(); c.font = font(size); c.textAlign = 'center'; c.textBaseline = 'middle';
        let sz = size; while (c.measureText(s).width > W - 200 && sz > 24) { sz -= 2; c.font = font(sz); }
        const w = c.measureText(s).width + sz * 1.8, h = sz * 1.85;
        c.shadowColor = 'rgba(0,0,0,0.3)'; c.shadowBlur = 16; c.shadowOffsetY = 5;
        c.fillStyle = bg; c.beginPath(); c.roundRect(cx - w / 2, cy - h / 2, w, h, h / 2); c.fill();
        c.shadowColor = 'transparent';
        if (border) { c.strokeStyle = border; c.lineWidth = 4; c.stroke(); }
        c.fillStyle = fg; c.fillText(s, cx, cy + 2);
        c.restore();
    }
    function icon(c, s, x, y, size, alpha = 1) {
        if (!s) return;
        c.save(); c.globalAlpha *= alpha; c.textAlign = 'center'; c.textBaseline = 'middle';
        c.font = `${size}px ${EMOJI}`; c.fillStyle = '#ffffff'; c.fillText(s, x, y + size * 0.05);
        c.restore();
    }
    /** Gol badge me icon (ring + chamak) */
    function badge(c, p, s, x, y, r) {
        c.save();
        c.shadowColor = 'rgba(0,0,0,0.35)'; c.shadowBlur = 40;
        const g = c.createRadialGradient(x - r * 0.3, y - r * 0.35, 10, x, y, r);
        g.addColorStop(0, '#ffffff'); g.addColorStop(0.7, p.dark ? '#fff4dc' : '#ffffff'); g.addColorStop(1, p.dark ? p.acc : '#f1f5f9');
        c.fillStyle = g; c.beginPath(); c.arc(x, y, r, 0, TAU); c.fill();
        c.shadowColor = 'transparent';
        c.strokeStyle = p.acc; c.lineWidth = 10; c.stroke();
        c.restore();
        icon(c, s, x, y, r * 1.05);
    }
    function sparkle(c, x, y, r, col) {
        c.save(); c.translate(x, y); c.fillStyle = col; c.beginPath();
        for (let k = 0; k < 8; k++) { const rr = k % 2 ? r * 0.3 : r, a = (k / 8) * TAU; c.lineTo(Math.sin(a) * rr, -Math.cos(a) * rr); }
        c.closePath(); c.fill(); c.restore();
    }
    function starburst(c, x, y, r1, r2, n, col, a) {
        c.save(); c.globalAlpha = a; c.fillStyle = col; c.beginPath();
        for (let k = 0; k < n * 2; k++) { const rr = k % 2 ? r1 : r2, ang = (k / (n * 2)) * TAU; c.lineTo(x + Math.sin(ang) * rr, y - Math.cos(ang) * rr); }
        c.closePath(); c.fill(); c.restore();
    }

    // ---------- background + pattern ----------
    function background(c, p, pattern) {
        const g = c.createLinearGradient(0, 0, W * 0.3, H);
        g.addColorStop(0, p.a); g.addColorStop(1, p.b);
        c.fillStyle = g; c.fillRect(0, 0, W, H);
        c.save();
        const col = p.dark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
        c.fillStyle = col; c.strokeStyle = col; c.lineWidth = 6;
        if (pattern === 0) {            // bindu
            for (let y = 40; y < H; y += 70) for (let x = (y / 70) % 2 ? 35 : 0; x < W; x += 70) { c.beginPath(); c.arc(x, y, 7, 0, TAU); c.fill(); }
        } else if (pattern === 1) {     // tirchhi dhaariyan
            c.lineWidth = 26;
            for (let x = -H; x < W; x += 90) { c.beginPath(); c.moveTo(x, 0); c.lineTo(x + H, H); c.stroke(); }
        } else if (pattern === 2) {     // kirne
            c.translate(W / 2, 640);
            for (let k = 0; k < 28; k++) { c.rotate(TAU / 28); c.beginPath(); c.moveTo(-50, 0); c.lineTo(0, -1600); c.lineTo(50, 0); c.fill(); }
        } else if (pattern === 3) {     // gol chhalle
            for (let r = 120; r < 1500; r += 110) { c.beginPath(); c.arc(W / 2, 620, r, 0, TAU); c.stroke(); }
        } else {                        // lehrein
            for (let y = 60; y < H; y += 120) { c.beginPath(); for (let x = -20; x <= W + 20; x += 10) c.lineTo(x, y + Math.sin(x / 60) * 18); c.stroke(); }
        }
        c.restore();
        // Upar-neeche halka andhera (text saaf padhe)
        const v = c.createLinearGradient(0, 0, 0, H);
        v.addColorStop(0, 'rgba(0,0,0,0.18)'); v.addColorStop(0.25, 'rgba(0,0,0,0)'); v.addColorStop(0.8, 'rgba(0,0,0,0)'); v.addColorStop(1, 'rgba(0,0,0,0.22)');
        c.fillStyle = v; c.fillRect(0, 0, W, H);
    }

    // ---------- 8 dhaanche ----------
    const titleStroke = p => p.dark ? 'rgba(0,0,0,0.45)' : 'rgba(255,255,255,0.85)';
    const T = [
        // 0 — Center badge: icon gola upar, bada title, sub
        (c, s, p) => {
            pill(c, s.tag, W / 2, 215, 36, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            badge(c, p, s.icon, W / 2, 480, 160);
            text(c, s.title, W / 2, 800, W - 120, 330, 120, p.ink, { stroke: titleStroke(p) });
            text(c, s.sub, W / 2, 1060, W - 160, 140, 62, p.acc, { stroke: titleStroke(p) });
            [[150, 380, 22], [930, 560, 28], [880, 330, 14]].forEach(([x, y, r]) => sparkle(c, x, y, r, p.acc));
        },
        // 1 — Split: icon baayein, title daayein
        (c, s, p) => {
            pill(c, s.tag, W / 2, 215, 36, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            c.save(); c.strokeStyle = p.acc; for (let k = 0; k < 4; k++) { c.globalAlpha = 0.35 - k * 0.07; c.lineWidth = 8; c.beginPath(); c.arc(250, 520, 175 + k * 55, 0, TAU); c.stroke(); } c.restore();
            badge(c, p, s.icon, 250, 520, 140);
            text(c, s.title, 720, 520, 600, 420, 104, p.ink, { stroke: titleStroke(p) });
            c.fillStyle = p.acc; c.fillRect(100, 780, W - 200, 10);
            text(c, s.sub, W / 2, 900, W - 160, 180, 64, p.ink, { stroke: titleStroke(p) });
            icon(c, s.icon, W / 2, 1180, 260, 0.16);
        },
        // 2 — Banner: sitara + icon, title poori chaudai ki patti me
        (c, s, p) => {
            pill(c, s.tag, W / 2, 205, 36, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            starburst(c, W / 2, 500, 210, 380, 16, p.acc, 0.25);
            badge(c, p, s.icon, W / 2, 500, 165);
            const by = 790, bh = 260;
            c.fillStyle = p.dark ? 'rgba(0,0,0,0.5)' : p.ink; c.fillRect(0, by, W, bh);
            c.fillStyle = p.acc; c.fillRect(0, by - 12, W, 14); c.fillRect(0, by + bh - 2, W, 14);
            text(c, s.title, W / 2, by + bh / 2, W - 120, bh - 40, 110, '#ffffff', { stroke: 'rgba(0,0,0,0.4)' });
            text(c, s.sub, W / 2, 1160, W - 160, 150, 64, p.dark ? p.acc : p.ink, { stroke: titleStroke(p) });
        },
        // 3 — Watermark: bahut bada dhundhla icon, title box
        (c, s, p) => {
            icon(c, s.icon, W / 2, 760, 820, 0.09);
            pill(c, s.tag, W / 2, 215, 36, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            c.save(); c.fillStyle = p.dark ? 'rgba(0,0,0,0.55)' : 'rgba(255,255,255,0.85)';
            c.beginPath(); c.roundRect(60, 360, W - 120, 420, 48); c.fill();
            c.strokeStyle = p.acc; c.lineWidth = 8; c.stroke(); c.restore();
            text(c, s.title, W / 2, 570, W - 200, 360, 116, p.dark ? '#ffe14a' : p.ink, { stroke: p.dark ? 'rgba(0,0,0,0.5)' : null });
            badge(c, p, s.icon, W / 2, 960, 120);
            text(c, s.sub, W / 2, 1180, W - 160, 150, 62, p.ink, { stroke: titleStroke(p) });
        },
        // 4 — Card: safed card, upar rangeen patti (tag), andar icon + title
        (c, s, p) => {
            c.save(); c.shadowColor = 'rgba(0,0,0,0.35)'; c.shadowBlur = 50; c.shadowOffsetY = 18;
            c.fillStyle = '#fffdf8'; c.beginPath(); c.roundRect(80, 280, W - 160, 1040, 50); c.fill(); c.restore();
            c.save(); c.beginPath(); c.roundRect(80, 280, W - 160, 150, [50, 50, 0, 0]); c.fillStyle = p.dark ? p.b : p.acc; c.fill(); c.restore();
            text(c, s.tag || '✦', W / 2, 355, W - 260, 100, 52, '#ffffff');
            icon(c, s.icon, W / 2, 590, 190);
            text(c, s.title, W / 2, 860, W - 280, 340, 104, p.dark ? p.a : p.ink);
            c.fillStyle = p.dark ? p.b : p.acc; c.fillRect(W / 2 - 90, 1060, 180, 8);
            text(c, s.sub, W / 2, 1170, W - 300, 160, 56, p.dark ? p.b : p.acc);
        },
        // 5 — Tirchha: do rang ka tirchha bg, icon kone me, title baayein se
        (c, s, p) => {
            c.save(); c.fillStyle = p.acc; c.globalAlpha = 0.9;
            c.beginPath(); c.moveTo(0, 1150); c.lineTo(W, 910); c.lineTo(W, 1090); c.lineTo(0, 1330); c.closePath(); c.fill(); c.restore();
            badge(c, p, s.icon, 850, 380, 130);
            if (s.tag) pill(c, s.tag, 300, 260, 36, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            text(c, s.title, 100, 700, W - 200, 300, 112, p.ink, { stroke: titleStroke(p), align: 'left' });
            text(c, s.sub, W / 2, 1120, W - 200, 130, 58, p.dark ? '#1a0d00' : '#ffffff');
        },
        // 6 — Frame: dohri kinari + kone ke heere, icon dot-ring me, sub ribbon
        (c, s, p) => {
            c.save(); c.strokeStyle = p.acc; c.lineWidth = 8; c.strokeRect(50, 170, W - 100, 1340);
            c.lineWidth = 3; c.strokeRect(72, 192, W - 144, 1296);
            [[50, 170], [W - 50, 170], [50, 1510], [W - 50, 1510]].forEach(([x, y]) => { c.fillStyle = p.acc; c.beginPath(); c.moveTo(x, y - 22); c.lineTo(x + 22, y); c.lineTo(x, y + 22); c.lineTo(x - 22, y); c.fill(); });
            c.restore();
            pill(c, s.tag, W / 2, 250, 34, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            for (let k = 0; k < 24; k++) { const a = (k / 24) * TAU; c.fillStyle = p.acc; c.beginPath(); c.arc(W / 2 + Math.sin(a) * 200, 500 - Math.cos(a) * 200, 8, 0, TAU); c.fill(); }
            badge(c, p, s.icon, W / 2, 500, 150);
            text(c, s.title, W / 2, 840, W - 200, 330, 112, p.ink, { stroke: titleStroke(p) });
            if (str(s.sub)) {
                const ry = 1130, rw = 820;
                c.save(); c.fillStyle = p.dark ? '#00000088' : p.ink;
                [-1, 1].forEach(sd => { c.beginPath(); c.moveTo(sd * (rw / 2 - 20) + W / 2, ry - 40); c.lineTo(sd * (rw / 2 + 60) + W / 2, ry - 40); c.lineTo(sd * (rw / 2 + 25) + W / 2, ry + 10); c.lineTo(sd * (rw / 2 + 60) + W / 2, ry + 60); c.lineTo(sd * (rw / 2 - 20) + W / 2, ry + 60); c.fill(); });
                c.fillStyle = p.acc; c.fillRect(W / 2 - rw / 2, ry - 55, rw, 105); c.restore();
                text(c, s.sub, W / 2, ry, rw - 80, 90, 52, p.dark ? '#1a0d00' : '#ffffff', { min: 28 });
            }
        },
        // 7 — Bubble: bade speech bubble me title, neeche icon jaise bol raha ho
        (c, s, p) => {
            pill(c, s.tag, W / 2, 215, 36, p.acc, p.dark ? '#1a0d00' : '#ffffff');
            c.save(); c.shadowColor = 'rgba(0,0,0,0.3)'; c.shadowBlur = 40; c.fillStyle = '#ffffff';
            c.beginPath(); c.roundRect(70, 320, W - 140, 560, 70); c.fill();
            c.beginPath(); c.moveTo(470, 870); c.lineTo(540, 990); c.lineTo(610, 870); c.fill(); c.restore();
            text(c, s.title, W / 2, 600, W - 240, 480, 112, p.dark ? p.a : p.ink);
            badge(c, p, s.icon, W / 2, 1130, 140);
            text(c, s.sub, W / 2, 1310, W - 160, 100, 54, p.ink, { stroke: titleStroke(p), min: 30 });
        },
    ];

    function draw(c, spec) {
        const s = Object.assign({}, spec, { title: str(spec.title), sub: str(spec.sub), tag: str(spec.tag), hook: str(spec.hook), icon: str(spec.icon) || '✨' });
        const h = hash(str(spec.seed) || s.title);
        const tpl = spec.tpl ?? h % T.length, p = PAL[spec.pal ?? (h >>> 3) % PAL.length], pattern = spec.pattern ?? (h >>> 7) % 5;
        c.save();
        background(c, p, pattern);
        T[tpl](c, s, p);
        if (s.hook) pill(c, s.hook + ' 👇', W / 2, 1420, 46, p.dark ? 'rgba(0,0,0,0.6)' : p.ink, '#ffffff', p.acc);
        c.restore();
    }

    function drawAt(canvas, spec) {
        const c = canvas.getContext('2d');
        c.setTransform(canvas.width / W, 0, 0, canvas.height / H, 0, 0);
        c.globalAlpha = 1; c.shadowColor = 'transparent';
        draw(c, spec);
    }

    function dataUrl(spec) {
        const cv = document.createElement('canvas'); cv.width = W; cv.height = H;
        draw(cv.getContext('2d'), spec);
        return cv.toDataURL('image/jpeg', 0.9);
    }

    return { draw, drawAt, dataUrl, TEMPLATES: T.length };
})();
</script>
