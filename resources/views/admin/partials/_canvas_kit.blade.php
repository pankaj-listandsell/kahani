{{-- Text-card studios (Salah / Rashifal / Nuskhe) ke shared canvas helpers --}}
<script>
window.CanvasKit = window.CanvasKit || (function () {
    const STACK = '"Noto Sans Devanagari", "Noto Sans Gujarati", sans-serif';
    const font = (size, weight = 'bold') => `${weight} ${size}px ${STACK}`;

    // Google Fonts unicode-range subsets me aate hain — sample text dena zaroori hai,
    // warna sirf latin subset load hota hai aur canvas fallback font me ban jaata hai.
    let fontsReady = null;
    function ensureFonts() {
        if (!fontsReady) {
            fontsReady = (async () => {
                for (const f of [
                    '400 48px "Noto Sans Devanagari"', '700 48px "Noto Sans Devanagari"',
                    '400 48px "Noto Sans Gujarati"', '700 48px "Noto Sans Gujarati"',
                ]) { try { await document.fonts.load(f, 'अआक કખગ 0123'); } catch (e) {} }
                await document.fonts.ready;
            })();
        }
        return fontsReady;
    }

    // Har draw se pehle — same offscreen canvas kai cards ke liye reuse hota hai,
    // pichhle card ka path/shadow/align agle card me leak na ho.
    function reset(ctx) {
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.globalAlpha = 1;
        ctx.shadowBlur = 0;
        ctx.shadowColor = 'transparent';
        ctx.lineWidth = 1;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.beginPath();
    }

    function wrapLines(ctx, text, maxW) {
        const words = String(text ?? '').trim().split(/\s+/).filter(Boolean);
        const lines = [];
        let line = '';
        for (const w of words) {
            const test = line ? line + ' ' + w : w;
            if (line && ctx.measureText(test).width > maxW) {
                lines.push(line);
                line = w;
            } else {
                line = test;
            }
        }
        if (line) lines.push(line);
        return lines;
    }

    /** Text ko maxW × maxH box me fit karo: font chhota karte jao; minSize par bhi na aaye to aakhri line "…" */
    function fit(ctx, text, { maxW, maxH, size, minSize = 24, lineHeight = 1.3, weight = 'bold' }) {
        let s = size, lines;
        for (;;) {
            ctx.font = font(s, weight);
            lines = wrapLines(ctx, text, maxW);
            if (lines.length * s * lineHeight <= maxH || s <= minSize) break;
            s = Math.max(minSize, s - 2);
        }
        const lh = s * lineHeight;
        const maxLines = Math.max(1, Math.floor(maxH / lh));
        if (lines.length > maxLines) {
            lines = lines.slice(0, maxLines);
            let last = lines[maxLines - 1];
            while (last && ctx.measureText(last + '…').width > maxW) last = last.slice(0, -1);
            lines[maxLines - 1] = last.trimEnd() + '…';
        }
        return { lines, size: s, lh };
    }

    /** Lines ko (x, cy) ke around vertically center karke likho. */
    function drawLines(ctx, lines, x, cy, lh) {
        const prev = ctx.textBaseline;
        ctx.textBaseline = 'middle';
        const y0 = cy - ((lines.length - 1) * lh) / 2;
        lines.forEach((l, i) => ctx.fillText(l, x, y0 + i * lh));
        ctx.textBaseline = prev;
    }

    /** fit + drawLines ek call me. */
    function fitDraw(ctx, text, x, cy, opts) {
        const r = fit(ctx, text, opts);
        drawLines(ctx, r.lines, x, cy, r.lh);
        return r;
    }

    /** Ek line ka text maxW se bada ho to font chhota karo (minSize tak). ctx.font set ho jaata hai. */
    function fitOneLine(ctx, text, maxW, size, minSize = 24, weight = 'bold') {
        let s = size;
        ctx.font = font(s, weight);
        while (s > minSize && ctx.measureText(String(text ?? '')).width > maxW) {
            s -= 2;
            ctx.font = font(s, weight);
        }
        return s;
    }

    /**
     * Mixed bold/regular paragraphs ko left-aligned wrap karo.
     * paras = [[{t, b, c?}], ...]  (c = is hisse ka rang, warna ctx.fillStyle)
     * → { lines: [{words:[{t,b,c,x}], gapBefore}], size, lh, height }
     */
    function layoutRich(ctx, paras, maxW, size, { lineHeight = 1.38, paraGap = 0.45 } = {}) {
        const lh = size * lineHeight, gap = size * paraGap;
        const lines = [];
        paras.forEach((segs, pi) => {
            let cur = [], x = 0;
            const push = () => { if (cur.length) lines.push({ words: cur, gapBefore: 0 }); cur = []; x = 0; };
            const start = lines.length;
            segs.forEach(seg => {
                ctx.font = font(size, seg.b ? 'bold' : '400');
                const space = ctx.measureText(' ').width;
                String(seg.t || '').split(/\s+/).filter(Boolean).forEach(word => {
                    const w = ctx.measureText(word).width;
                    const needed = (cur.length ? space : 0) + w;
                    if (cur.length && x + needed > maxW) push();
                    const wx = x + (cur.length ? space : 0);
                    cur.push({ t: word, b: seg.b, c: seg.c, x: wx });
                    x = wx + w;
                });
            });
            push();
            if (pi > 0 && lines[start]) lines[start].gapBefore = gap;
        });
        const height = lines.reduce((h, l) => h + lh + l.gapBefore, 0);
        return { lines, size, lh, height };
    }

    /** layoutRich ko maxH me fit hone tak font chhota karo (minSize tak). */
    function fitRich(ctx, paras, maxW, maxH, size, minSize = 24, opts = {}) {
        let s = size, layout;
        for (;;) {
            layout = layoutRich(ctx, paras, maxW, s, opts);
            if (layout.height <= maxH || s <= minSize) return layout;
            s -= 1;
        }
    }

    /** layoutRich ka result (x, top) se likho — rang ctx.fillStyle ya har hisse ka apna. */
    function drawRich(ctx, layout, x, top) {
        const base = ctx.fillStyle;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        let y = top;
        layout.lines.forEach(line => {
            y += line.gapBefore;
            line.words.forEach(w => {
                ctx.font = font(layout.size, w.b ? 'bold' : '400');
                ctx.fillStyle = w.c || base;
                ctx.fillText(w.t, x + w.x, y + layout.lh / 2);
            });
            y += layout.lh;
        });
        ctx.fillStyle = base;
    }

    /** AI text ko innerHTML me daalne se pehle escape. */
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /** AI kabhi list (["#a","#b"]) bhejta hai, kabhi text — server ko hamesha text. */
    function str(v) {
        return Array.isArray(v) ? v.join(' ') : (v == null ? '' : String(v));
    }

    /** Save ka error — Laravel validation (422) `message` deta hai, hamara code `error`. */
    function saveError(d) {
        const first = d && d.errors ? Object.values(d.errors)[0] : null;
        return (d && d.error) || (first && first[0]) || (d && d.message) || 'Failed to save';
    }

    return { STACK, font, ensureFonts, reset, wrapLines, fit, drawLines, fitDraw, fitOneLine, layoutRich, fitRich, drawRich, esc, str, saveError };
})();
</script>
@include('admin.partials._reel_safe')
@include('admin.partials._reel_fx')
@include('admin.partials._reel_parallax')
