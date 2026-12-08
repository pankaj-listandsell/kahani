{{--
    🎨 Designer styles — Animated Katha ke 2 "graphic designer" jaise look (it.style):
        mandala — ✨ Divya Mandala: sunehra ghoomta mandala, glass card, shabd-dar-shabd title, ring draw-on, light sweep
        poster  — 🟧 Bold Poster: flat rang ke panel, marker-highlight text, sticker card, bade outline number,
                  har point par diagonal wipe transition
    Toon engine isse STYLES.mandala / STYLES.poster banata hai: ToonDesignFactory(helpers) → { mandala, poster },
    har ek { bg, intro, overview, item, outro, cover }. Subtitle (Y.sub), tag aur soochna engine khud likhta hai —
    isliye yahan ka content 230…1300 ke beech (ReelSafe ZONE).
--}}
<script>
window.ToonDesignFactory = function (h) {
    const { K, W, H, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, theme,
            effect, visual, num, colorOf, L, GOLD, mandala } = h;
    const TAU = Math.PI * 2;
    function rng(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    const DUST = (() => { const r = rng(777); return Array.from({ length: 46 }, () => ({ x: r(), y: r(), s: r(), p: r() * TAU, v: 0.4 + r() })); })();

    /** Do hex rang milao (k = 0 → a, 1 → b). */
    function mix(a, b, k) {
        const pa = parseInt(a.slice(1), 16), pb = parseInt(b.slice(1), 16);
        const c = sh => Math.round(lerp((pa >> sh) & 255, (pb >> sh) & 255, k));
        return `rgb(${c(16)},${c(8)},${c(0)})`;
    }

    /** Shabd line me baanto — font chhota karte jao jab tak maxLines me na aa jaye. */
    function layoutWords(ctx, text, maxW, size, minSize, maxLines) {
        const words = K.str(text).split(/\s+/).filter(Boolean);
        let s = size, lines = [];
        for (;;) {
            ctx.font = K.font(s);
            const sp = ctx.measureText(' ').width;
            lines = []; let cur = [], w = 0;
            words.forEach(wd => {
                const ww = ctx.measureText(wd).width;
                if (cur.length && w + sp + ww > maxW) { lines.push({ ws: cur, w }); cur = [wd]; w = ww; }
                else { w = cur.length ? w + sp + ww : ww; cur.push(wd); }
            });
            if (cur.length) lines.push({ ws: cur, w });
            if (lines.length <= maxLines || s <= minSize) break;
            s -= 4;
        }
        return { size: s, lines };
    }

    // =====================================================================
    //  ✨ STYLE: DIVYA MANDALA
    // =====================================================================
    function lightSweep(ctx, t, period = 5.5) {
        const p = (t % period) / period;
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        ctx.translate(lerp(-500, W + 500, p), H / 2); ctx.rotate(0.38);
        const g = ctx.createLinearGradient(-160, 0, 160, 0);
        g.addColorStop(0, 'rgba(255,236,190,0)'); g.addColorStop(0.5, 'rgba(255,236,190,0.08)'); g.addColorStop(1, 'rgba(255,236,190,0)');
        ctx.fillStyle = g; ctx.fillRect(-160, -H, 320, H * 2);
        ctx.restore();
    }
    function corner(ctx, x, y, sx, sy, col, p) {
        if (p <= 0) return;
        ctx.save();
        ctx.translate(x, y); ctx.scale(sx, sy);
        ctx.strokeStyle = col; ctx.lineWidth = 3; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(0, 150 * p); ctx.lineTo(0, 0); ctx.lineTo(150 * p, 0); ctx.stroke();
        ctx.lineWidth = 2;
        ctx.beginPath(); ctx.arc(30, 30, 18, Math.PI, Math.PI + TAU * p); ctx.stroke();
        ctx.fillStyle = col;
        ctx.beginPath(); ctx.moveTo(0, -11); ctx.lineTo(11, 0); ctx.lineTo(0, 11); ctx.lineTo(-11, 0); ctx.closePath(); ctx.fill();
        ctx.restore();
    }
    function frameLines(ctx, col, p = 1) {
        ctx.save();
        ctx.strokeStyle = rgba(col, 0.35 * p); ctx.lineWidth = 2;
        ctx.strokeRect(34, 34, W - 68, H - 68);
        ctx.restore();
        corner(ctx, 34, 34, 1, 1, rgba(col, 0.9), p);
        corner(ctx, W - 34, 34, -1, 1, rgba(col, 0.9), p);
        corner(ctx, 34, H - 34, 1, -1, rgba(col, 0.9), p);
        corner(ctx, W - 34, H - 34, -1, -1, rgba(col, 0.9), p);
    }
    function glass(ctx, x, y, w, h, r, col) {
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 40; ctx.shadowOffsetY = 12;
        ctx.fillStyle = 'rgba(255,255,255,0.08)';
        ctx.beginPath(); ctx.roundRect(x, y, w, h, r); ctx.fill();
        ctx.shadowColor = 'transparent';
        const g = ctx.createLinearGradient(0, y, 0, y + h);
        g.addColorStop(0, 'rgba(255,255,255,0.14)'); g.addColorStop(0.4, 'rgba(255,255,255,0.02)'); g.addColorStop(1, 'rgba(0,0,0,0.18)');
        ctx.fillStyle = g; ctx.fill();
        ctx.strokeStyle = rgba(col, 0.75); ctx.lineWidth = 2.5; ctx.stroke();
        ctx.restore();
    }
    function medallion(ctx, x, y, r, label, col, t, p) {
        if (p <= 0.01) return;
        ctx.save();
        ctx.translate(x, y); const s = Math.max(0.02, easeBack(p)); ctx.scale(s, s);
        glowDisc(ctx, 0, 0, r * 1.8, col, 0.35);
        const g = ctx.createRadialGradient(-r * 0.35, -r * 0.35, r * 0.1, 0, 0, r);
        g.addColorStop(0, '#fff6d8'); g.addColorStop(0.45, col); g.addColorStop(1, rgba(col, 0.85));
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.fill();
        ctx.strokeStyle = '#fff3c4'; ctx.lineWidth = r * 0.07; ctx.stroke();
        ctx.save(); ctx.rotate(t * 0.6);
        ctx.strokeStyle = rgba(col, 0.85); ctx.lineWidth = 3;
        for (let k = 0; k < 24; k++) { ctx.rotate(TAU / 24); ctx.beginPath(); ctx.moveTo(r * 1.16, 0); ctx.lineTo(r * (k % 2 ? 1.24 : 1.3), 0); ctx.stroke(); }
        ctx.restore();
        ctx.fillStyle = '#2a1406'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = K.font(Math.round(r * 0.95));
        ctx.fillText(label, 0, r * 0.05);
        ctx.restore();
    }
    /** Shabd ek-ek karke neeche se uthte hain (kinetic typography). */
    function kineticTitle(ctx, text, cy, size, local, delay, { color = '#ffffff', glow = 'rgba(255,200,110,0.6)', maxLines = 3, minSize = 56 } = {}) {
        const { size: s, lines } = layoutWords(ctx, text, W - 160, size, minSize, maxLines);
        const lh = s * 1.22, top = cy - ((lines.length - 1) * lh) / 2;
        ctx.save();
        ctx.font = K.font(s); ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.lineJoin = 'round';
        const sp = ctx.measureText(' ').width;
        let k = 0;
        lines.forEach((ln, li) => {
            let x = (W - ln.w) / 2;
            ln.ws.forEach(wd => {
                const p = easeOut((local - delay - k * 0.09) / 0.45); k++;
                const ww = ctx.measureText(wd).width;
                if (p > 0) {
                    ctx.save();
                    ctx.globalAlpha *= p;
                    const y = top + li * lh + (1 - p) * 60;
                    ctx.lineWidth = s / 8; ctx.strokeStyle = 'rgba(20,8,4,0.7)'; ctx.strokeText(wd, x, y);
                    ctx.shadowColor = glow; ctx.shadowBlur = 28;
                    ctx.fillStyle = color; ctx.fillText(wd, x, y);
                    ctx.restore();
                }
                x += ww + sp;
            });
        });
        ctx.restore();
        return { bottom: top + (lines.length - 1) * lh + s * 0.6, width: Math.max(...lines.map(l => l.w), 0) };
    }
    /** Beech se dono taraf khulti sunehri line, beech me heera. */
    function goldLine(ctx, cx, y, w, p, col) {
        if (p <= 0) return;
        const hw = (w / 2) * easeOut(p);
        ctx.save();
        const g = ctx.createLinearGradient(cx - hw, 0, cx + hw, 0);
        g.addColorStop(0, rgba(col, 0)); g.addColorStop(0.5, rgba(col, 1)); g.addColorStop(1, rgba(col, 0));
        ctx.strokeStyle = g; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(cx - hw, y); ctx.lineTo(cx + hw, y); ctx.stroke();
        ctx.fillStyle = col; ctx.translate(cx, y); ctx.rotate(Math.PI / 4);
        const d = 10 * easeBack(p); ctx.fillRect(-d, -d, d * 2, d * 2);
        ctx.restore();
    }
    /** Gol ring jo ghadi ki tarah khinchti hai, aage chamakta bindu. */
    function ringDraw(ctx, cx, cy, r, p, col, t) {
        if (p <= 0) return;
        const a0 = -Math.PI / 2, a1 = a0 + TAU * easeInOut(p);
        ctx.save();
        ctx.strokeStyle = col; ctx.lineWidth = 6; ctx.lineCap = 'round';
        ctx.shadowColor = col; ctx.shadowBlur = 24;
        ctx.beginPath(); ctx.arc(cx, cy, r, a0, a1); ctx.stroke();
        ctx.strokeStyle = rgba(col.startsWith('#') ? col : GOLD, 0.4); ctx.lineWidth = 2; ctx.shadowBlur = 0;
        ctx.beginPath(); ctx.arc(cx, cy, r + 18, a0, a1); ctx.stroke();
        ctx.restore();
        const hx = cx + Math.cos(a1) * r, hy = cy + Math.sin(a1) * r;
        glowDisc(ctx, hx, hy, 34 * (0.7 + 0.3 * Math.sin(t * 8)), '#fff3c4', p < 1 ? 0.9 : 0.5);
    }
    function letterSpaced(ctx, text, cx, cy, size, col, p, spacing = 8) {
        if (p <= 0 || !K.str(text).trim()) return;
        ctx.save();
        ctx.globalAlpha *= p;
        ctx.font = K.font(size, '600'); ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        const chars = Array.from(K.str(text));
        // Devanagari/Gujarati me akshar todne se matra toot jaati — sirf ASCII me letter-spacing
        const ascii = chars.every(c => c.charCodeAt(0) < 128);
        const sp = ascii ? spacing * (1 + (1 - easeOut(p)) * 2) : 0;
        if (!ascii) { ctx.textAlign = 'center'; ctx.fillStyle = col; ctx.fillText(text, cx, cy); ctx.restore(); return; }
        const total = chars.reduce((a, c) => a + ctx.measureText(c).width + sp, -sp);
        let x = cx - total / 2;
        ctx.fillStyle = col;
        chars.forEach(c => { ctx.fillText(c, x, cy); x += ctx.measureText(c).width + sp; });
        ctx.restore();
    }

    const MANDALA = {
        bg(ctx, it, t) {
            const th = theme(it);
            const g = ctx.createRadialGradient(540, 760, 40, 540, 760, 1350);
            g.addColorStop(0, th.sky[2]); g.addColorStop(0.45, th.sky[1]); g.addColorStop(1, th.sky[0]);
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            mandala(ctx, 540, 760, 640, t * 0.6, th.accent, 0.12, 1);
            mandala(ctx, 540, 760, 360, -t, th.accent, 0.09, 1);
            DUST.forEach(q => {
                const y = (((q.y * H - t * 22 * q.v) % H) + H) % H;
                glowDisc(ctx, q.x * W + Math.sin(t * 0.7 + q.p) * 26, y, 3 + q.s * 6, th.accent, 0.4 * (0.5 + 0.5 * Math.sin(t * 2.2 + q.p)));
            });
            lightSweep(ctx, t);
            const v = ctx.createRadialGradient(540, 900, 420, 540, 900, 1250);
            v.addColorStop(0, 'rgba(0,0,0,0)'); v.addColorStop(1, 'rgba(0,0,0,0.6)');
            ctx.fillStyle = v; ctx.fillRect(0, 0, W, H);
            frameLines(ctx, th.accent, 1);
        },
        intro(ctx, it, { local, t }) {
            const th = theme(it);
            const k = kineticTitle(ctx, it.title, 450, 116, local, 0.1);
            goldLine(ctx, 540, k.bottom + 40, Math.min(W - 200, k.width + 120), (local - 0.6) / 0.6, th.accent);
            letterSpaced(ctx, it.subtitle, 540, k.bottom + 105, 46, '#fff1cf', easeOut((local - 0.8) / 0.5));
            const p = clamp((local - 0.9) / 1.2);
            if (p > 0) {
                mandala(ctx, 540, 1030, 215, t * 1.2, th.accent, 0.85, easeOut(p));
                glowDisc(ctx, 540, 1030, 190 * easeOut(p), th.accent, 0.45);
                medallion(ctx, 540, 1030, 95, num(it.items.length, it.lang), th.accent, t, (local - 1.4) / 0.5);
            }
        },
        overview(ctx, it, { local, dur, t }) {
            const th = theme(it), n = it.items.length;
            const heading = it.source ? `॥ ${it.source} ॥` : K.str(it.title);
            const ha = easeOut((local - 0.05) / 0.45);
            if (ha > 0) {
                ctx.save(); ctx.globalAlpha *= ha;
                ctx.fillStyle = '#ffe2a0'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.shadowColor = rgba(th.accent, 0.8); ctx.shadowBlur = 24;
                K.fitOneLine(ctx, heading, W - 180, 66, 34);
                ctx.fillText(heading, 540, 290);
                ctx.restore();
            }
            goldLine(ctx, 540, 345, 620, (local - 0.2) / 0.5, th.accent);
            const step = Math.min(0.5, Math.max(0.2, (dur - 1) / n)), rowH = Math.min(150, 900 / n), y0 = 400;
            // Timeline: medallions ko jodti sunehri line, neeche badhti hui
            const lp = clamp((local - 0.3) / (step * n + 0.3));
            if (lp > 0) {
                ctx.save(); ctx.strokeStyle = rgba(th.accent, 0.6); ctx.lineWidth = 3;
                ctx.beginPath(); ctx.moveTo(185, y0 + rowH / 2); ctx.lineTo(185, y0 + rowH / 2 + (n - 1) * rowH * lp); ctx.stroke();
                ctx.restore();
            }
            it.items.forEach((item, i) => {
                const p = easeOut((local - 0.35 - i * step) / 0.45);
                if (p <= 0) return;
                const cy = y0 + rowH * i + rowH / 2, bh = rowH - 26;
                ctx.save();
                ctx.globalAlpha *= p; ctx.translate((1 - p) * 120, 0);
                glass(ctx, 250, cy - bh / 2, 730, bh, bh / 2, colorOf(item));
                textBox(ctx, item.name, 615, cy + 2, 640, bh - 10, Math.min(50, rowH * 0.36), '#ffffff', { minSize: 24 });
                ctx.restore();
                medallion(ctx, 185, cy, Math.min(48, rowH * 0.32), num(i + 1, it.lang), colorOf(item), t, p);
            });
        },
        item(ctx, it, { j, local, t }) {
            const th = theme(it), item = it.items[j], col = colorOf(item), cy = 720;
            medallion(ctx, 540, 285, 48, num(j + 1, it.lang), th.accent, t, local / 0.4);
            effect(ctx, item.effect, 540, cy, local, t, col);
            const hp = easeOut(local / 0.8);
            if (hp > 0) {
                mandala(ctx, 540, cy, 340, t * 0.8, col, 0.32 * hp, 1);
                glowDisc(ctx, 540, cy, 330, col, 0.22 * hp);
            }
            visual(ctx, item, 540, cy, 460, 460, local, t, 0.3, 0.55);
            ringDraw(ctx, 540, cy, 345, (local - 0.2) / 1.0, GOLD, t);
            const tp = easeOut((local - 0.6) / 0.45);
            if (tp > 0) {
                ctx.save(); ctx.globalAlpha *= tp; ctx.translate(0, (1 - tp) * 40);
                textBox(ctx, item.name, 540, 1135, 900, 120, 70, '#ffffff', { minSize: 34, shadow: 'rgba(0,0,0,0.8)' });
                ctx.restore();
            }
            goldLine(ctx, 540, 1195, 520, (local - 0.8) / 0.5, th.accent);
            pill(ctx, item.result, 540, 1258, { bg: 'rgba(255,255,255,0.10)', fg: '#fff3d6', border: rgba(th.accent, 0.95), size: 38, scale: easeBack((local - 1.0) / 0.4) });
        },
        outro(ctx, it, { local, t }) {
            const th = theme(it), n = it.items.length;
            const p = clamp((local - 0.1) / 1.0);
            mandala(ctx, 540, 600, 300, t * 1.2, th.accent, 0.8, easeOut(p));
            glowDisc(ctx, 540, 600, 260, th.accent, 0.35 * p);
            it.items.forEach((item, i) => {
                const a = -Math.PI / 2 + i * (TAU / n) + t * 0.25;
                medallion(ctx, 540 + Math.cos(a) * 300, 600 + Math.sin(a) * 300, 40, num(i + 1, it.lang), colorOf(item), t, (local - 0.3 - i * 0.1) / 0.4);
            });
            ctx.save(); ctx.globalAlpha *= easeOut((local - 0.4) / 0.5);
            ctx.font = K.font(110); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('🙏', 540, 610);
            ctx.restore();
            const q = K.str(it.question).trim() || L(it.lang).ask;
            const a = easeBack((local - 1.0) / 0.45);
            if (a > 0.01) {
                ctx.save(); ctx.translate(540, 1090); ctx.scale(a, a); ctx.translate(-540, -1090);
                glass(ctx, 100, 960, 880, 260, 40, th.accent);
                textBox(ctx, q + ' 👇', 540, 1090, 800, 220, 58, '#ffffff', { minSize: 30 });
                ctx.restore();
            }
        },
        cover(ctx, it) {
            const th = theme(it);
            glowDisc(ctx, 540, 900, 460, th.accent, 0.4);
            mandala(ctx, 540, 900, 330, 0.5, th.accent, 0.9, 1);
            medallion(ctx, 540, 900, 150, num(it.items.length, it.lang), th.accent, 0.5, 1);
            kineticTitle(ctx, it.title, 400, 124, 10, 0, { color: '#ffe6a6' });
            if (it.subtitle) letterSpaced(ctx, it.subtitle, 540, 1290, 50, '#fff1cf', 1);
            const hook = K.str(it.hook).trim();
            if (hook) pill(ctx, hook + ' 👇', 540, 1400, { bg: 'rgba(20,10,30,0.88)', fg: '#fff3d6', border: rgba(th.accent, 0.95), size: 44, padX: 40 });
        },
    };

    // =====================================================================
    //  🟧 STYLE: BOLD POSTER (flat design + kinetic typography)
    // =====================================================================
    const INK = '#15101d', PAPER = '#fffaf0';
    const EDGE = { l: 1290, r: 1180 };     // panel ki tirchhi kinari (neeche subtitle dark par)
    function panelCol(it, item) {
        const th = theme(it), base = item ? colorOf(item) : th.accent;
        return mix(base, th.sky[0], 0.42);
    }
    function halftone(ctx, x0, y0, cols, rows, gap, col) {
        ctx.fillStyle = col;
        for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) {
            const s = gap * 0.32 * (1 - (r + c) / (rows + cols));
            if (s < 1) continue;
            ctx.beginPath(); ctx.arc(x0 + c * gap, y0 + r * gap, s, 0, TAU); ctx.fill();
        }
    }
    function shapes(ctx, t, accent) {
        ctx.save();
        // Ghoomta ring (upar daayein)
        ctx.strokeStyle = rgba(accent, 0.55); ctx.lineWidth = 26;
        ctx.beginPath(); ctx.arc(960, 330 + Math.sin(t * 0.8) * 14, 120, t * 0.4, t * 0.4 + TAU * 0.72); ctx.stroke();
        // Tirchha trikon (baayein)
        ctx.save(); ctx.translate(110, 820 + Math.sin(t * 0.9 + 1) * 18); ctx.rotate(t * 0.25);
        ctx.strokeStyle = 'rgba(255,255,255,0.35)'; ctx.lineWidth = 8;
        ctx.beginPath(); ctx.moveTo(0, -60); ctx.lineTo(55, 40); ctx.lineTo(-55, 40); ctx.closePath(); ctx.stroke();
        ctx.restore();
        // Zigzag
        ctx.strokeStyle = 'rgba(255,255,255,0.3)'; ctx.lineWidth = 7; ctx.lineJoin = 'round';
        ctx.beginPath();
        for (let k = 0; k <= 6; k++) ctx.lineTo(820 + k * 30 + Math.sin(t) * 10, 1010 + (k % 2 ? -22 : 22));
        ctx.stroke();
        // Plus nishaan
        [[200, 300, 0], [880, 760, 1.3], [160, 1120, 2.1]].forEach(([x, y, ph]) => {
            ctx.save(); ctx.translate(x, y + Math.sin(t * 1.2 + ph) * 12); ctx.rotate(t * 0.5 + ph);
            ctx.fillStyle = rgba(accent, 0.8); ctx.fillRect(-18, -5, 36, 10); ctx.fillRect(-5, -18, 10, 36);
            ctx.restore();
        });
        ctx.restore();
    }
    /** Marker se highlight: rang ka dabba baayein se khulta hai, text uske saath dikhta hai. */
    function marker(ctx, text, cx, cy, size, minSize, maxW, boxCol, txtCol, p, rot = 0) {
        if (p <= 0 || !K.str(text).trim()) return 0;
        ctx.save();
        const s = K.fitOneLine(ctx, text, maxW, size, minSize);
        const w = ctx.measureText(text).width + s * 0.7, hh = s * 1.4, e = easeOut(p);
        ctx.translate(cx, cy); ctx.rotate(rot);
        ctx.fillStyle = 'rgba(0,0,0,0.35)'; ctx.fillRect(-w / 2 + 12, -hh / 2 + 12, w * e, hh);   // flat hard shadow
        ctx.fillStyle = boxCol; ctx.fillRect(-w / 2, -hh / 2, w * e, hh);
        ctx.beginPath(); ctx.rect(-w / 2, -hh / 2, w * e, hh); ctx.clip();
        ctx.fillStyle = txtCol; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(text, 0, s * 0.04);
        ctx.restore();
        return hh;
    }
    function outlineNum(ctx, text, x, y, size, col, lw = 6) {
        ctx.save();
        ctx.font = K.font(size); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.lineJoin = 'round'; ctx.lineWidth = lw; ctx.strokeStyle = col;
        ctx.strokeText(text, x, y);
        ctx.restore();
    }
    function starburst(ctx, x, y, r, col, label, p, rot = 0) {
        if (p <= 0.01) return;
        ctx.save();
        ctx.translate(x, y); ctx.rotate(rot); const s = Math.max(0.02, easeBack(p)); ctx.scale(s, s);
        ctx.fillStyle = 'rgba(0,0,0,0.35)';
        const path = (ox) => { ctx.beginPath(); for (let k = 0; k < 32; k++) { const a = k * TAU / 32, rr = k % 2 ? r * 0.82 : r; ctx.lineTo(ox + Math.cos(a) * rr, ox + Math.sin(a) * rr); } ctx.closePath(); };
        path(8); ctx.fill();
        ctx.fillStyle = col; path(0); ctx.fill();
        ctx.fillStyle = INK; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, label, r * 1.3, r * 0.8, 20);
        ctx.fillText(label, 0, r * 0.04);
        ctx.restore();
    }
    /** Point badalne par diagonal patti screen par se guzarti hai (designer transition). */
    function wipe(ctx, local, c1, c2) {
        const p = local / 0.6;
        if (p >= 1 || p < 0) return;
        const band = (x, col) => {
            ctx.fillStyle = col;
            ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x + 700, 0); ctx.lineTo(x + 700 - 500, H); ctx.lineTo(x - 500, H); ctx.closePath(); ctx.fill();
        };
        ctx.save();
        band(lerp(-1300, W + 600, easeInOut(p)), c1);
        band(lerp(-1300, W + 600, easeInOut(p - 0.12)), c2);
        ctx.restore();
    }
    function bubble(ctx, x, y, w, h) {
        ctx.save();
        const path = (o) => {
            ctx.beginPath(); ctx.roundRect(x + o, y + o, w, h, 44);
            ctx.moveTo(x + w * 0.62 + o, y + h + o - 2); ctx.lineTo(x + w * 0.72 + o, y + h + 70 + o); ctx.lineTo(x + w * 0.5 + o, y + h + o - 2);
        };
        ctx.fillStyle = 'rgba(0,0,0,0.35)'; path(14); ctx.fill();
        ctx.fillStyle = PAPER; path(0); ctx.fill();
        ctx.restore();
    }

    const POSTER = {
        bg(ctx, it, t, o) {
            const th = theme(it), item = o && o.item;
            ctx.fillStyle = INK; ctx.fillRect(0, 0, W, H);
            ctx.save();
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(W, 0); ctx.lineTo(W, EDGE.r); ctx.lineTo(0, EDGE.l); ctx.closePath();
            ctx.fillStyle = panelCol(it, item); ctx.fill();
            ctx.clip();
            halftone(ctx, 60, 1020, 9, 6, 34, 'rgba(255,255,255,0.13)');
            halftone(ctx, 760, 230, 8, 5, 34, 'rgba(0,0,0,0.16)');
            shapes(ctx, t, th.accent);
            ctx.restore();
            // Kinari par accent patti
            ctx.save();
            ctx.strokeStyle = th.accent; ctx.lineWidth = 16;
            ctx.beginPath(); ctx.moveTo(0, EDGE.l + 4); ctx.lineTo(W, EDGE.r + 4); ctx.stroke();
            ctx.strokeStyle = 'rgba(255,255,255,0.5)'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.moveTo(0, EDGE.l + 26); ctx.lineTo(W, EDGE.r + 26); ctx.stroke();
            ctx.restore();
        },
        intro(ctx, it, { local, t }) {
            const th = theme(it);
            const { size, lines } = layoutWords(ctx, it.title, W - 220, 120, 56, 3);
            const lh = size * 1.55, top = 470 - ((lines.length - 1) * lh) / 2;
            lines.forEach((ln, i) => {
                const light = i % 2 === 0;
                marker(ctx, ln.ws.join(' '), 540, top + i * lh, size, 40, W - 200, light ? PAPER : th.accent, INK,
                    (local - 0.1 - i * 0.22) / 0.45, i % 2 ? 0.025 : -0.025);
            });
            const sy = top + (lines.length - 1) * lh + size + 40;
            if (it.subtitle) pill(ctx, it.subtitle, 540, sy, { bg: INK, fg: '#ffffff', border: th.accent, size: 42, scale: easeBack((local - 0.8) / 0.4) });
            const p = easeBack((local - 1.0) / 0.5);
            if (p > 0.01) {
                ctx.save(); ctx.translate(540, 1030); ctx.scale(p, p);
                outlineNum(ctx, num(it.items.length, it.lang), 14, 14, 400, 'rgba(0,0,0,0.35)', 14);
                outlineNum(ctx, num(it.items.length, it.lang), 0, 0, 400, PAPER, 14);
                ctx.restore();
            }
        },
        overview(ctx, it, { local, dur }) {
            const th = theme(it), n = it.items.length;
            const step = Math.min(0.5, Math.max(0.2, (dur - 1) / n)), rowH = Math.min(150, 920 / n);
            marker(ctx, it.source || it.title, 540, 290, 56, 30, W - 220, INK, '#ffffff', local / 0.4, -0.02);
            it.items.forEach((item, i) => {
                const p = easeBack((local - 0.3 - i * step) / 0.45);
                if (p <= 0.01) return;
                const cy = 400 + rowH * i + rowH / 2, bh = rowH - 26, rot = i % 2 ? 0.015 : -0.015;
                ctx.save();
                ctx.translate(540, cy); ctx.rotate(rot); ctx.scale(p, p);
                ctx.fillStyle = 'rgba(0,0,0,0.35)'; ctx.fillRect(-420 + 12, -bh / 2 + 12, 840, bh);
                ctx.fillStyle = PAPER; ctx.fillRect(-420, -bh / 2, 840, bh);
                ctx.fillStyle = colorOf(item); ctx.fillRect(-420, -bh / 2, bh, bh);
                ctx.fillStyle = INK; ctx.font = K.font(Math.min(56, bh * 0.55)); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(num(i + 1, it.lang), -420 + bh / 2, 3);
                ctx.restore();
                ctx.save(); ctx.translate(540, cy); ctx.rotate(rot); ctx.globalAlpha *= clamp(p);
                textBox(ctx, item.name, bh / 2 + 10, 2, 760 - bh, bh - 10, Math.min(48, rowH * 0.36), INK, { minSize: 22 });
                ctx.restore();
            });
            void th;
        },
        item(ctx, it, { j, local, t }) {
            const th = theme(it), item = it.items[j], col = colorOf(item), rot = j % 2 ? 0.035 : -0.035;
            // Peeche bada outline number, dheere sarakta
            outlineNum(ctx, num(j + 1, it.lang), 760 - local * 18, 640, 820, 'rgba(255,255,255,0.16)', 8);
            effect(ctx, item.effect, 540, 680, local, t, col);
            const p = easeBack((local - 0.15) / 0.55);
            if (p > 0.01) {
                const dy = (1 - p) * 700;
                ctx.save();
                ctx.translate(540, 680 + dy); ctx.rotate(rot);
                ctx.fillStyle = 'rgba(0,0,0,0.4)'; ctx.fillRect(-320 + 20, -300 + 20, 640, 600);
                ctx.fillStyle = PAPER; ctx.fillRect(-320, -300, 640, 600);
                ctx.fillStyle = INK; ctx.fillRect(-296, -276, 592, 552);
                ctx.restore();
                ctx.save(); ctx.translate(540, 680 + dy); ctx.rotate(rot); ctx.translate(-540, -680);
                ctx.beginPath(); ctx.rect(244, 404, 592, 552); ctx.clip();
                visual(ctx, item, 540, 680, 500, 470, local, t, 0.45);
                ctx.restore();
                starburst(ctx, 250, 410 + dy, 82, th.accent, '#' + num(j + 1, it.lang), (local - 0.55) / 0.4, Math.sin(t * 1.5) * 0.12);
            }
            marker(ctx, item.name, 540, 1075, 68, 32, W - 180, PAPER, INK, (local - 0.7) / 0.45, -0.02);
            marker(ctx, item.result, 540, 1180, 42, 24, W - 240, col, INK, (local - 1.0) / 0.45, 0.02);
            if (j > 0) wipe(ctx, local, th.accent, PAPER);
        },
        outro(ctx, it, { local, t }) {
            const th = theme(it), n = it.items.length, gap = Math.min(160, 880 / n);
            effect(ctx, 'confetti', 540, 700, local, t, th.accent);
            it.items.forEach((item, i) => {
                starburst(ctx, 540 + (i - (n - 1) / 2) * gap, 420, Math.min(66, gap * 0.45), colorOf(item), num(i + 1, it.lang),
                    (local - 0.2 - i * 0.1) / 0.4, Math.sin(t * 1.4 + i) * 0.15);
            });
            const q = K.str(it.question).trim() || L(it.lang).ask;
            const a = easeBack((local - 0.8) / 0.45);
            if (a > 0.01) {
                ctx.save(); ctx.translate(540, 800); ctx.scale(a, a); ctx.rotate(-0.02); ctx.translate(-540, -800);
                bubble(ctx, 110, 640, 860, 320);
                textBox(ctx, q + ' 👇', 540, 800, 780, 280, 62, INK, { minSize: 30 });
                ctx.restore();
            }
        },
        cover(ctx, it) {
            const th = theme(it);
            const { size, lines } = layoutWords(ctx, it.title, W - 220, 124, 56, 3);
            const lh = size * 1.55, top = 400 - ((lines.length - 1) * lh) / 2;
            lines.forEach((ln, i) => marker(ctx, ln.ws.join(' '), 540, top + i * lh, size, 40, W - 200, i % 2 ? th.accent : PAPER, INK, 1, i % 2 ? 0.025 : -0.025));
            outlineNum(ctx, num(it.items.length, it.lang), 554, 984, 520, 'rgba(0,0,0,0.35)', 16);
            ctx.save();
            ctx.font = K.font(520); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillStyle = th.accent; ctx.fillText(num(it.items.length, it.lang), 540, 970);
            ctx.restore();
            outlineNum(ctx, num(it.items.length, it.lang), 540, 970, 520, PAPER, 14);
            const hook = K.str(it.hook).trim();
            if (hook) marker(ctx, hook + ' 👇', 540, 1400, 48, 26, W - 140, PAPER, INK, 1, -0.02);
        },
    };

    return { mandala: MANDALA, poster: POSTER };
};
</script>
