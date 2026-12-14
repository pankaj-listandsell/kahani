{{--
    🎠 Saveable Dharma Carousel Canvas Engine (1080×1350 — Instagram 4:5 Portrait)
    Reuses ReelDeities + custom vector props + luxury gold editorial slide layouts.
--}}
<script>
window.CarouselEngine = (function () {
    const W = 1080, H = 1350, TAU = Math.PI * 2;
    const FONT = '"Noto Sans Devanagari", "Noto Sans Gujarati", sans-serif';
    const PALETTES = {
        royal:   ['#070a24', '#22154a', '#ffd55c', '255,213,92'],
        crimson: ['#20060e', '#591224', '#ffd86b', '255,150,80'],
        emerald: ['#071c16', '#124637', '#86efac', '134,239,172'],
        kailash: ['#060f2b', '#123163', '#93c5fd', '147,197,253'],
        amber:   ['#200d06', '#5e2712', '#fde047', '253,224,71'],
    };

    const drawGlow = (ctx, x, y, r, rgb, a) => {
        const g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, `rgba(${rgb},${a})`);
        g.addColorStop(1, `rgba(${rgb},0)`);
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
    };

    const drawWrap = (ctx, text, x, startY, maxW, lineH, font, color, stroke = false) => {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        if (!words.length) return startY;
        ctx.font = font;
        const lines = []; let cur = '';
        words.forEach(w => {
            const test = cur ? cur + ' ' + w : w;
            if (cur && ctx.measureText(test).width > maxW) { lines.push(cur); cur = w; }
            else cur = test;
        });
        if (cur) lines.push(cur);

        ctx.save(); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        lines.forEach((ln, idx) => {
            const y = startY + idx * lineH;
            if (stroke) {
                ctx.strokeStyle = 'rgba(10,5,14,0.92)'; ctx.lineWidth = 8; ctx.lineJoin = 'round';
                ctx.strokeText(ln, x, y);
            }
            ctx.fillStyle = color;
            ctx.fillText(ln, x, y);
        });
        ctx.restore();
        return startY + lines.length * lineH;
    };

    const drawRichTitle = (ctx, text, cx, cy, maxW, size, accent) => {
        const parts = String(text || '').replace(/\*+/g, m => '*').split('*');
        const full = parts.join('');
        let s = size;
        ctx.font = `900 ${s}px ${FONT}`;
        while (ctx.measureText(full).width > maxW && s > 34) {
            s -= 2; ctx.font = `900 ${s}px ${FONT}`;
        }
        const tot = ctx.measureText(full).width;
        let x = cx - tot / 2;
        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        ctx.strokeStyle = '#12070d'; ctx.lineWidth = 9; ctx.lineJoin = 'round';
        parts.forEach((p, idx) => {
            ctx.strokeText(p, x, cy);
            ctx.fillStyle = idx % 2 === 1 ? accent : '#ffffff';
            ctx.fillText(p, x, cy);
            x += ctx.measureText(p).width;
        });
        ctx.restore();
    };

    const drawBackdrop = (ctx, palKey) => {
        const [c0, c1, accent, rgb] = PALETTES[palKey] || PALETTES.royal;
        const bg = ctx.createLinearGradient(0, 0, 0, H);
        bg.addColorStop(0, c0); bg.addColorStop(0.52, c1); bg.addColorStop(1, c0);
        ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);

        // Ornamental Vedic inner frame
        ctx.save();
        ctx.strokeStyle = `rgba(${rgb},0.34)`; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.roundRect(36, 36, W - 72, H - 72, 34); ctx.stroke();
        ctx.strokeStyle = `rgba(${rgb},0.14)`; ctx.lineWidth = 1.5;
        ctx.beginPath(); ctx.roundRect(52, 52, W - 104, H - 104, 26); ctx.stroke();
        ctx.restore();

        // Subtle stars
        for (let i = 0; i < 45; i++) {
            ctx.fillStyle = `rgba(255,248,220,${0.18 + (i % 4) * 0.14})`;
            ctx.beginPath(); ctx.arc((i * 227 + 41) % W, (i * 149 + 67) % H, 1.5 + (i % 2), 0, TAU); ctx.fill();
        }
        return [accent, rgb];
    };

    function drawSlide(canvas, carousel, idx) {
        const slide = (carousel.slides || [])[idx] || {};
        const total = (carousel.slides || []).length || 1;
        const ctx = canvas.getContext('2d', { alpha: false });
        ctx.setTransform(canvas.width / W, 0, 0, canvas.height / H, 0, 0);

        const [accent, rgb] = drawBackdrop(ctx, carousel.palette || 'royal');
        drawGlow(ctx, W / 2, 500, 320, rgb, 0.25);

        // Slide counter pill top-right + Badge top-left
        ctx.save();
        ctx.font = `800 24px ${FONT}`;
        if (slide.badge) {
            const bw = Math.min(640, ctx.measureText(slide.badge).width + 52);
            ctx.fillStyle = 'rgba(136,24,42,0.9)'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.roundRect(78, 78, bw, 52, 26); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#fff2c9'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(slide.badge, 78 + bw / 2, 105);
        }
        ctx.fillStyle = 'rgba(18,14,42,0.88)'; ctx.strokeStyle = accent; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.roundRect(W - 190, 78, 112, 52, 26); ctx.fill(); ctx.stroke();
        ctx.fillStyle = accent; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(`${idx + 1} / ${total}`, W - 134, 105);
        ctx.restore();

        // Mandala Halo behind hero visual
        ctx.save();
        ctx.translate(W / 2, 470);
        ctx.strokeStyle = `rgba(${rgb},0.28)`; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(0, 0, 210, 0, TAU); ctx.stroke();
        ctx.setLineDash([10, 8]); ctx.beginPath(); ctx.arc(0, 0, 175, 0, TAU); ctx.stroke();
        ctx.restore();

        const hasDeity = slide.deity && slide.deity !== 'none' && window.ReelDeities?.info(slide.deity);
        if (hasDeity && window.ReelDeities) {
            window.ReelDeities.draw(ctx, slide.deity, W / 2, 690, 410, { t: 1.2, aura: true, float: false });
        } else {
            ctx.save(); ctx.translate(W / 2, 470);
            ctx.fillStyle = `rgba(${rgb},0.18)`; ctx.strokeStyle = accent; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(0, 0, 115, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.fillStyle = accent; ctx.font = `900 92px ${FONT}`;
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('ॐ', 0, 6);
            ctx.restore();
        }

        if (slide.alert === 'forbidden') {
            ctx.save(); ctx.translate(W / 2 + 190, 360);
            ctx.fillStyle = '#dc2626'; ctx.strokeStyle = '#fecaca'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(0, 0, 38, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#fff'; ctx.font = `900 40px sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('✕', 0, 2); ctx.restore();
        } else if (slide.alert === 'check') {
            ctx.save(); ctx.translate(W / 2 + 190, 360);
            ctx.fillStyle = '#16a34a'; ctx.strokeStyle = '#bbf7d0'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(0, 0, 38, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#fff'; ctx.font = `900 40px sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('✓', 0, 2); ctx.restore();
        }

        // Main Headline
        const titleY = slide.role === 'cover' ? 790 : 765;
        drawRichTitle(ctx, slide.title || carousel.title || '', W / 2, titleY, 880, slide.role === 'cover' ? 68 : 56, accent);

        // Frosted Dark Narrative Card for Body Text
        if (slide.body) {
            ctx.save();
            ctx.fillStyle = 'rgba(12,10,28,0.82)'; ctx.strokeStyle = `rgba(${rgb},0.55)`; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.roundRect(88, titleY + 62, W - 176, 260, 28); ctx.fill(); ctx.stroke();
            ctx.restore();
            drawWrap(ctx, slide.body, W / 2, titleY + 132, W - 250, 56, `700 36px ${FONT}`, '#f1f5f9', false);
        }

        // Citation or Swipe/Save Footer Pill
        ctx.save();
        ctx.fillStyle = slide.role === 'summary' ? 'rgba(136,24,42,0.92)' : 'rgba(20,16,48,0.9)';
        ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 2.5;
        const footTxt = slide.cite
            ? ('📜 ' + slide.cite)
            : (slide.role === 'cover' ? '👉 आगे देखने के लिए स्वाइप करें →' : (slide.role === 'summary' ? '🔖 इस पोस्ट को सेव और शेयर करें 🙏' : '👉 अगला नियम देखें →'));
        ctx.font = `800 28px ${FONT}`;
        const fw = Math.min(880, ctx.measureText(footTxt).width + 72);
        ctx.beginPath(); ctx.roundRect(W / 2 - fw / 2, 1170, fw, 64, 32); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#fff3d1'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(footTxt, W / 2, 1203);
        ctx.restore();
    }

    function exportSlidesDataUrls(carousel) {
        const cv = document.createElement('canvas');
        cv.width = W; cv.height = H;
        return (carousel.slides || []).map((_, idx) => {
            drawSlide(cv, carousel, idx);
            return cv.toDataURL('image/jpeg', 0.92);
        });
    }

    function preloadDeities(carousel) {
        const keys = [...new Set((carousel.slides || []).map(s => s.deity).filter(d => d && d !== 'none'))];
        return window.ReelDeities ? window.ReelDeities.load(keys) : Promise.resolve();
    }

    return { drawSlide, exportSlidesDataUrls, preloadDeities };
})();
</script>
