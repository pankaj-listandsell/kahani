{{--
    📱 ReelSafe — Instagram Reels / Facebook Reels / YouTube Shorts ka "safe zone" + padhne ka samay.
    Reel par upar "Reels" + camera, neeche naam + caption + gaana, aur daayein like / comment / share ke
    button aate hain — wahan likha text chhup jaata hai. Saare video engine apna text ZONE ke andar rakhte hain.

    ZONE (1080×1920 design coords):  upar 160 · neeche 1480 · baayein 50 · daayein 1030,
                                      aur y ≥ 1050 par daayein 950 (button ka column).
    readSec(text)   → ek line ko kam se kam kitni der dikhna chahiye: 0.5 s + 0.3 s har shabd (HyperFrames ka niyam).
    attachOverlay(canvas, { sheet }) → preview ke upar "📱 Reels UI" button: dabane par wo hissa laal dikhta hai jo chhupega;
                    sheet diya ho to "🖼 6 frame" bhi — poori video ke 6 frame ek saath + apne aap jaanch (check).
    audit(drawFrame, times) → test ke liye: har fillText ka dabba naapta hai aur ZONE ke bahar wale lautata hai.
--}}
<script>
window.ReelSafe = window.ReelSafe || (function () {
    const ZONE = { top: 160, bottom: 1480, left: 50, right: 1030, lowFrom: 1050, rightLow: 950 };
    const LAST_HOLD = 2.0;

    const words = text => String(text ?? '').trim().split(/\s+/).filter(Boolean).length;
    /** Line ko padhne ke liye kam se kam samay (second). */
    const readSec = (text, min = 1.2) => Math.max(min, 0.5 + 0.3 * words(text));

    /** Dabba (design coords) ZONE me hai? Bahar ho to kaun si taraf. */
    function where(b) {
        const out = [];
        if (b.y0 < ZONE.top) out.push('upar');
        if (b.y1 > ZONE.bottom) out.push('neeche');
        if (b.x0 < ZONE.left) out.push('baayein');
        const right = b.y1 > ZONE.lowFrom ? ZONE.rightLow : ZONE.right;
        if (b.x1 > right) out.push('daayein (button)');
        return out;
    }

    /**
     * Text ke peeche halka gehra panel — halke background par safed text bhi saaf padha jaye.
     * (x, y, w, h) design coords; a = kitna gehra (0–1).
     */
    function backdrop(ctx, x, y, w, h, a = 0.45, r = 28) {
        ctx.save();
        ctx.fillStyle = `rgba(8,12,24,${a})`;
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(x, y, w, h, r); else ctx.rect(x, y, w, h);
        ctx.fill();
        ctx.restore();
    }

    /** Kisi rang ki chamak (0 = kaala, 1 = safed) — WCAG relative luminance. */
    function luminance(hex) {
        const m = String(hex).replace('#', '');
        if (m.length < 6) return 0.5;
        const c = [0, 2, 4].map(i => parseInt(m.slice(i, i + 2), 16) / 255)
            .map(v => (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4)));
        return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
    }
    /** Do rang ka contrast (1–21). Text ke liye kam se kam 3 chahiye. */
    function contrast(a, b) {
        const la = luminance(a), lb = luminance(b);
        return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
    }

    // ---------------------------------------------------------------------
    //  Test: har fillText ka dabba naapo (transform ke saath), ZONE ke bahar wale lautao
    // ---------------------------------------------------------------------
    /** fillStyle (hex / rgb / rgba) → [r,g,b] (0-255), gradient ho to null */
    function parseColor(v) {
        if (typeof v !== 'string') return null;
        let m = v.match(/^#([0-9a-f]{6})/i);
        if (m) return [0, 2, 4].map(i => parseInt(m[1].slice(i, i + 2), 16));
        m = v.match(/^#([0-9a-f]{3})$/i);
        if (m) return [...m[1]].map(h => parseInt(h + h, 16));
        m = v.match(/rgba?\(([^)]+)\)/i);
        if (m) { const p = m[1].split(',').map(Number); if (p.length > 3 && p[3] < 0.6) return null; return p.slice(0, 3); }
        return null;
    }
    const lumRgb = c => { const [r, g, b] = c.map(v => v / 255).map(v => (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4))); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };

    /**
     * ignore: regex ki soochi — sajawat wala text (ghoomta rashi-chakra, chalti patti…) jo padhne ke liye nahi.
     * Lautata hai ZONE ke bahar wala text + kam contrast (< 3:1) wala text (kind: 'zone' | 'contrast').
     */
    function audit(drawFrame, times, { width = 1080, height = 1920, ignore = [] } = {}) {
        const c = document.createElement('canvas'); c.width = width; c.height = height;
        const ctx = c.getContext('2d', { willReadFrequently: true });
        const scale = width / 1080, found = new Map();
        let now = 0;
        const orig = ctx.fillText.bind(ctx);
        const note = (key, rec) => {
            const prev = found.get(key);
            if (!prev) found.set(key, { ...rec, t: [+now.toFixed(2)] });
            else if (prev.t.length < 4) prev.t.push(+now.toFixed(2));
        };
        ctx.fillText = function (txt, x, y, maxW) {
            const s = String(txt ?? '').trim();
            if (!s || ctx.globalAlpha < 0.15 || ignore.some(r => r.test(s))) { orig(txt, x, y, maxW); return; }
            const m = ctx.measureText(s);
            const xs = [x - m.actualBoundingBoxLeft, x + m.actualBoundingBoxRight];
            const ys = [y - m.actualBoundingBoxAscent, y + m.actualBoundingBoxDescent];
            const T = ctx.getTransform();
            const px = [], py = [];
            xs.forEach(X => ys.forEach(Y => { px.push((T.a * X + T.c * Y + T.e) / scale); py.push((T.b * X + T.d * Y + T.f) / scale); }));
            const b = { x0: Math.min(...px), x1: Math.max(...px), y0: Math.min(...py), y1: Math.max(...py) };
            const onFrame = !(b.x1 < 0 || b.x0 > 1080 || b.y1 < 0 || b.y0 > 1920);   // bahar = aa/ja raha hai

            // Contrast: text ke peeche ka ausat rang (likhne se pehle) vs text ka rang
            const fg = parseColor(ctx.fillStyle);
            if (onFrame && fg && ctx.globalAlpha > 0.6 && b.y1 - b.y0 > 18 && !/\p{Extended_Pictographic}/u.test(s)) {   // emoji apne rang ka hota hai
                const X = Math.max(0, Math.floor(b.x0 * scale)), Y = Math.max(0, Math.floor(b.y0 * scale));
                const Wd = Math.min(width - X, Math.ceil((b.x1 - b.x0) * scale)), Hd = Math.min(height - Y, Math.ceil((b.y1 - b.y0) * scale));
                if (Wd > 4 && Hd > 4) {
                    const d = ctx.getImageData(X, Y, Wd, Hd).data;
                    let r = 0, g = 0, bl = 0, n = 0;
                    for (let i = 0; i < d.length; i += 16) { r += d[i]; g += d[i + 1]; bl += d[i + 2]; n++; }
                    const bg = [r / n, g / n, bl / n], la = lumRgb(fg), lb = lumRgb(bg);
                    const cr = (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
                    if (cr < 3) note(s.slice(0, 40) + '|contrast', { kind: 'contrast', text: s.slice(0, 60), where: ['contrast ' + cr.toFixed(2) + ':1'], box: b });
                }
            }
            orig(txt, x, y, maxW);
            if (!onFrame) return;
            const w = where(b);
            if (w.length) note(s.slice(0, 40) + '|' + w.join(','), { kind: 'zone', text: s.slice(0, 60), where: w, box: b });
        };
        times.forEach(t => {
            now = t;
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, width, height);
            ctx.setTransform(scale, 0, 0, scale, 0, 0);
            drawFrame(ctx, t);
        });
        return [...found.values()];
    }

    // ---------------------------------------------------------------------
    //  Preview: Reels UI ka overlay (canvas ke upar alag div — video me kabhi nahi aata)
    // ---------------------------------------------------------------------
    const SVG = `
<svg viewBox="0 0 1080 1920" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;inset:0;width:100%;height:100%">
  <g fill="rgba(239,68,68,0.28)">
    <rect x="0" y="0" width="1080" height="${ZONE.top}"/>
    <rect x="0" y="${ZONE.bottom}" width="1080" height="${1920 - ZONE.bottom}"/>
    <rect x="${ZONE.rightLow}" y="${ZONE.lowFrom}" width="${1080 - ZONE.rightLow}" height="${ZONE.bottom - ZONE.lowFrom}"/>
  </g>
  <rect x="${ZONE.left}" y="${ZONE.top}" width="${ZONE.right - ZONE.left}" height="${ZONE.bottom - ZONE.top}" fill="none" stroke="rgba(34,197,94,0.9)" stroke-width="5" stroke-dasharray="22 14"/>
  <g fill="#fff" font-family="sans-serif" font-weight="700">
    <text x="48" y="120" font-size="58">Reels</text>
    <circle cx="1000" cy="104" r="34" fill="none" stroke="#fff" stroke-width="7"/>
  </g>
  <g fill="none" stroke="#fff" stroke-width="8" stroke-linecap="round" stroke-linejoin="round">
    <path d="M1012 1236 c-26 -30 -64 -10 -50 22 c10 22 50 46 50 46 s40 -24 50 -46 c14 -32 -24 -52 -50 -22z" transform="translate(-14 0)"/>
    <path d="M968 1400 a40 36 0 1 1 18 30 l-26 10 8 -24z"/>
    <path d="M962 1540 l84 -36 -30 84 -14 -34z"/>
    <circle cx="1004" cy="1680" r="9" fill="#fff" stroke="none"/><circle cx="1004" cy="1650" r="9" fill="#fff" stroke="none"/><circle cx="1004" cy="1710" r="9" fill="#fff" stroke="none"/>
  </g>
  <g fill="#fff" font-family="sans-serif">
    <circle cx="86" cy="1640" r="38" fill="rgba(255,255,255,0.85)"/>
    <text x="144" y="1656" font-size="40" font-weight="700">your_page  · Follow</text>
    <text x="48" y="1736" font-size="36">Caption ki pehli line yahan aati hai… more</text>
    <text x="48" y="1810" font-size="32">♫ Original audio</text>
  </g>
</svg>`;

    // ---------------------------------------------------------------------
    //  🖼 6 frame ki jhalak (post se pehle) + apne aap jaanch: text chhupega? padhna mushkil?
    // ---------------------------------------------------------------------
    /** Sajawat wala text (rashi-chakra, ★, ₹, kundli ke number, chalti patti) — jaanch me nahi gina jaata. */
    const DECOR = [/^[\p{S}\p{P}\d\s]{1,3}$/u, /^.{1,2}$/u, /★.*★/u];

    function frameSheet({ total, draw, count = 6 }) {
        const n = Math.max(2, count), cols = 3, rows = Math.ceil(n / cols), w = 300, h = 533, gap = 10;
        const times = Array.from({ length: n }, (_, i) => +(Math.min(0.6, total / 4) + (Math.max(0.1, total - 1.0) - Math.min(0.6, total / 4)) * i / (n - 1)).toFixed(2));
        const out = document.createElement('canvas');
        out.width = cols * w + (cols - 1) * gap; out.height = rows * (h + 34) + (rows - 1) * gap;
        const ox = out.getContext('2d');
        ox.fillStyle = '#ffffff'; ox.fillRect(0, 0, out.width, out.height);
        const c = document.createElement('canvas'); c.width = 540; c.height = 960;
        const ctx = c.getContext('2d');
        times.forEach((t, i) => {
            ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, 540, 960);
            ctx.setTransform(0.5, 0, 0, 0.5, 0, 0);
            ctx.globalAlpha = 1; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            try { draw(ctx, t); } catch (e) { console.warn('sheet frame', e); }
            // ZONE ki halki rekha (sirf is jhalak me)
            ctx.setTransform(0.5, 0, 0, 0.5, 0, 0); ctx.globalAlpha = 1;
            ctx.strokeStyle = 'rgba(239,68,68,0.85)'; ctx.lineWidth = 4; ctx.setLineDash([22, 14]);
            ctx.beginPath(); ctx.moveTo(0, ZONE.top); ctx.lineTo(1080, ZONE.top); ctx.moveTo(0, ZONE.bottom); ctx.lineTo(1080, ZONE.bottom);
            ctx.moveTo(ZONE.rightLow, ZONE.lowFrom); ctx.lineTo(ZONE.rightLow, ZONE.bottom); ctx.stroke(); ctx.setLineDash([]);
            const x = (i % cols) * (w + gap), y = Math.floor(i / cols) * (h + 34 + gap);
            ox.drawImage(c, x, y, w, h);
            ox.fillStyle = '#334155'; ox.font = 'bold 18px sans-serif'; ox.textAlign = 'center'; ox.textBaseline = 'middle';
            ox.fillText(`${i + 1}  ·  ${t.toFixed(1)} sec`, x + w / 2, y + h + 17);
        });
        return out;
    }

    /** Poori video ki jaanch: sirf wahi jo kam se kam 2 baar (≈0.5 s) dikhe — aate-jaate animation nahi gine jaate. */
    function check({ total, draw, step = 0.25 }) {
        const times = [];
        for (let t = 0; t <= total; t += step) times.push(t);
        return audit(draw, times, { ignore: DECOR }).filter(i => i.t.length >= 2);
    }

    function showSheet({ total, draw, title = '🖼 Video ki jhalak' }) {
        const wrap = document.createElement('div');
        Object.assign(wrap.style, { position: 'fixed', inset: 0, zIndex: 9999, background: 'rgba(15,23,42,0.72)', display: 'flex', alignItems: 'flex-start', justifyContent: 'center', overflowY: 'auto', padding: '24px 12px' });
        wrap.innerHTML = `<div style="background:#fff;border-radius:16px;max-width:960px;width:100%;padding:16px;box-shadow:0 20px 60px rgba(0,0,0,.4)">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px">
                <b style="font-size:16px;color:#0f172a">${title}</b>
                <button type="button" class="close" style="font-size:22px;line-height:1;color:#475569;padding:2px 8px">✕</button>
            </div>
            <div class="msg" style="font-size:13px;color:#475569;margin-bottom:10px">⏳ Frame ban rahe hain…</div>
            <div class="img"></div>
            <div style="font-size:12px;color:#64748b;margin-top:8px">Laal dashed rekha ke bahar (upar, neeche, aur neeche-daayein) ka hissa Instagram / YouTube ke button aur caption ke neeche chhup jaata hai.</div>
        </div>`;
        const close = () => { wrap.remove(); document.removeEventListener('keydown', onKey); };
        const onKey = e => { if (e.key === 'Escape') close(); };
        wrap.addEventListener('click', e => { if (e.target === wrap) close(); });
        wrap.querySelector('.close').addEventListener('click', close);
        document.addEventListener('keydown', onKey);
        document.body.appendChild(wrap);

        setTimeout(() => {
            const cv = frameSheet({ total, draw });
            cv.style.width = '100%'; cv.style.height = 'auto'; cv.style.borderRadius = '10px';
            wrap.querySelector('.img').appendChild(cv);
            const msg = wrap.querySelector('.msg');
            let issues = [];
            try { issues = check({ total, draw }); } catch (e) { console.warn('ReelSafe check', e); }
            const esc = s => String(s).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
            if (!issues.length) {
                msg.innerHTML = '<span style="color:#15803d;font-weight:700">✅ Jaanch: koi text chhupne wali jagah par nahi, sab padhne layak.</span>';
            } else {
                msg.innerHTML = `<div style="color:#b45309;font-weight:700;margin-bottom:4px">⚠️ ${issues.length} jagah dhyan dein:</div>` +
                    issues.slice(0, 8).map(i => `<div>• <b>${i.kind === 'contrast' ? 'Padhna mushkil' : 'Chhup sakta hai (' + esc(i.where.join(', ')) + ')'}</b> — "${esc(i.text)}" · ${i.t[0].toFixed(1)} sec</div>`).join('');
            }
        }, 30);
    }

    /**
     * canvas ke paas "📱 Reels UI" toggle (+ sheet diya ho to "🖼 6 frame"). Canvas ka parent position:relative ho jaata hai.
     * sheet: () => ({ total, draw }) — wahi jo preview / encode me jaata hai.
     */
    function attachOverlay(canvas, { label = '📱 Reels UI dikhao', sheet = null } = {}) {
        if (!canvas || canvas._reelSafe) return;
        canvas._reelSafe = true;
        const host = canvas.parentElement;
        if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
        const ov = document.createElement('div');
        ov.innerHTML = SVG;
        Object.assign(ov.style, { position: 'absolute', pointerEvents: 'none', display: 'none', zIndex: 5 });
        host.appendChild(ov);
        const place = () => {
            Object.assign(ov.style, { left: canvas.offsetLeft + 'px', top: canvas.offsetTop + 'px', width: canvas.offsetWidth + 'px', height: canvas.offsetHeight + 'px' });
        };
        const bar = document.createElement('div');
        Object.assign(bar.style, { position: 'absolute', zIndex: 6, right: '6px', top: '6px', display: 'flex', gap: '4px', flexWrap: 'wrap', justifyContent: 'flex-end' });
        const mk = (text, title) => {
            const b = document.createElement('button');
            b.type = 'button'; b.textContent = text; b.title = title;
            b.className = 'text-xs px-2 py-1 rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
            b.style.opacity = 0.92;
            bar.appendChild(b);
            return b;
        };
        const btn = mk(label, 'Laal hissa Instagram / YouTube ke button aur caption ke neeche chhup jaata hai');
        btn.addEventListener('click', () => {
            const on = ov.style.display === 'none';
            if (on) place();
            ov.style.display = on ? 'block' : 'none';
            btn.textContent = on ? '📱 Reels UI chhupao' : label;
        });
        if (typeof sheet === 'function') {
            mk('🖼 6 frame', 'Poori video ke 6 frame ek saath + jaanch (text chhupega? padhna mushkil?)').addEventListener('click', () => {
                const s = sheet();
                if (s && s.total > 0 && typeof s.draw === 'function') showSheet(s);
            });
        }
        host.appendChild(bar);
        window.addEventListener('resize', () => { if (ov.style.display !== 'none') place(); });
    }

    return { ZONE, LAST_HOLD, DECOR, words, readSec, where, backdrop, luminance, contrast, audit, check, frameSheet, showSheet, attachOverlay };
})();
</script>
