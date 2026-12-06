{{--
    ✨ ReelFx — scene badalne ke transition (saare video engine ke liye saajhe).
    Har video apne naam / rashi se EK transition chunti hai (pick) — isliye lagatar aane wali videos ek jaisi nahi lagtin.
    Transition frame ke UPAR chadhta hai, cut ke theek beech (p = 0.5) par poora dhak leta hai, phir hat jaata hai:
        flash  — safed chamak            leak  — garam roshni ki lehar (light leak)
        iris   — gol khidki band → khuli  wipe  — tirchhi rangeen patti
        burst  — beech se kirnein + chamak film — upar-neeche se shutter
    ReelFx.at(ctx, t, cuts, kind, { dur, color })  → frame ke ant me bulao (cover / still par nahi).
--}}
<script>
window.ReelFx = window.ReelFx || (function () {
    const W = 1080, H = 1920, TAU = Math.PI * 2;
    const KINDS = ['flash', 'leak', 'iris', 'wipe', 'burst', 'film'];
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const ease = p => (p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2);

    /** Text (naam / sawaal) se ek transition — wahi text = wahi transition (preview aur video me same). */
    function pick(seed) {
        if (typeof seed === 'number') return KINDS[Math.abs(Math.floor(seed)) % KINDS.length];
        let h = 7;
        for (const ch of String(seed ?? '')) h = (h * 31 + ch.codePointAt(0)) >>> 0;
        return KINDS[h % KINDS.length];
    }

    function rgba(hex, a) {
        const n = parseInt(String(hex || '#ffffff').slice(1), 16);
        return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
    }

    /** p: 0 → 1 (0.5 = cut). */
    function draw(ctx, kind, p, color) {
        const peak = Math.sin(clamp(p) * Math.PI);        // 0 → 1 → 0
        if (peak <= 0.001) return;
        ctx.save();
        ctx.globalAlpha = 1; ctx.shadowBlur = 0; ctx.shadowColor = 'transparent';
        switch (kind) {
            case 'flash':
                ctx.fillStyle = `rgba(255,255,255,${0.9 * peak})`; ctx.fillRect(0, 0, W, H);
                break;
            case 'leak': {
                ctx.globalCompositeOperation = 'lighter';
                const x = -400 + ease(p) * (W + 800);
                [['#ff8a3d', 0], ['#ff3d7f', 260], ['#ffd36b', -240]].forEach(([c, dy]) => {
                    const g = ctx.createRadialGradient(x, H * 0.45 + dy, 0, x, H * 0.45 + dy, 900);
                    g.addColorStop(0, rgba(c, 0.75 * peak)); g.addColorStop(1, rgba(c, 0));
                    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
                });
                ctx.globalCompositeOperation = 'source-over';
                ctx.fillStyle = `rgba(255,240,220,${0.55 * Math.pow(peak, 3)})`; ctx.fillRect(0, 0, W, H);
                break;
            }
            case 'iris': {
                const r = Math.abs(p - 0.5) * 2 * 1150;           // 1150 → 0 → 1150
                ctx.beginPath(); ctx.rect(0, 0, W, H); ctx.arc(W / 2, H * 0.45, Math.max(0, r), 0, TAU, true);
                ctx.fillStyle = color ? rgba(color, 1) : '#05070f'; ctx.fill();
                if (r > 2) { ctx.beginPath(); ctx.arc(W / 2, H * 0.45, r, 0, TAU); ctx.strokeStyle = 'rgba(255,255,255,0.5)'; ctx.lineWidth = 6; ctx.stroke(); }
                break;
            }
            case 'wipe': {
                // Tirchhi patti: baayein-neeche se aati hai, p=0.5 par poori screen, phir daayein-upar nikal jaati hai
                const span = W + H, cx = -span / 2 + ease(p) * (span * 2), half = span * 0.55 * peak;
                ctx.translate(W / 2, H / 2); ctx.rotate(-0.5); ctx.translate(-W / 2, -H / 2);
                const g = ctx.createLinearGradient(cx - half, 0, cx + half, 0);
                const c = color || '#f6c453';
                g.addColorStop(0, rgba(c, 0)); g.addColorStop(0.12, rgba(c, 1)); g.addColorStop(0.88, rgba(c, 1)); g.addColorStop(1, rgba(c, 0));
                ctx.fillStyle = g; ctx.fillRect(cx - half, -H, half * 2, H * 3);
                break;
            }
            case 'burst': {
                ctx.save();
                ctx.translate(W / 2, H * 0.45); ctx.rotate(p * 0.6);
                ctx.fillStyle = `rgba(255,255,255,${0.35 * peak})`;
                for (let k = 0; k < 28; k++) {
                    ctx.rotate(TAU / 28);
                    const w = 26 + (k % 3) * 18, len = 400 + 1400 * ease(p);
                    ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-w, -len); ctx.lineTo(w, -len); ctx.closePath(); ctx.fill();
                }
                ctx.restore();
                ctx.fillStyle = `rgba(255,255,255,${0.75 * Math.pow(peak, 2)})`; ctx.fillRect(0, 0, W, H);
                break;
            }
            case 'film': {
                const h = (H / 2) * ease(peak);
                ctx.fillStyle = '#05050a';
                ctx.fillRect(0, 0, W, h); ctx.fillRect(0, H - h, W, h);
                ctx.fillStyle = color ? rgba(color, 0.9) : 'rgba(246,196,83,0.9)';
                if (h > 6 && h < H / 2 - 4) { ctx.fillRect(0, h - 6, W, 6); ctx.fillRect(0, H - h, W, 6); }
                break;
            }
        }
        ctx.restore();
    }

    /** cuts = [sec…]; t cut se ±dur/2 ke andar ho to transition. */
    function at(ctx, t, cuts, kind, { dur = 0.5, color = null } = {}) {
        if (!kind || !cuts) return;
        for (const c of cuts) {
            if (c == null || !isFinite(c)) continue;
            const p = (t - (c - dur / 2)) / dur;
            if (p > 0 && p < 1) { draw(ctx, kind, p, color); return; }
        }
    }

    return { KINDS, pick, draw, at };
})();
</script>
