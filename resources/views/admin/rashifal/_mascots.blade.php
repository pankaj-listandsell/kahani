{{--
    🐏 RashiMascots — 12 rashi ke cartoon kirdaar (canvas par, ek hi chibi style): मेष मेमना · वृषभ नंदी · मिथुन जुड़वां ·
    कर्क केकड़ा · सिंह शेर · कन्या कन्या · तुला तराजू वाला · वृश्चिक बिच्छू · धनु धनुर्धर · मकर मगर · कुंभ घड़ा वाला · मीन दो मछलियां.

    RashiMascots.draw(ctx, idx, x, feetY, height, st)
        x / feetY = pair kahan (beech, neeche) · height = poora kirdaar kitna lamba (px)
        st = { t, mood: 1-5 (din ki rating), talk: null | 0-1 (munh kitna khula), star: true = taare wali aankhen,
               shake: sir ka jhatka (radian), wave: haath hilana }
    RashiMascots.HEAD[idx] → [x, y, r] (kirdaar ke apne coords, pair = 0,0, lambai 600) — avatar ke gol frame ke liye.
    Palak apne aap jhapakti hai (t se). Sab kuch t se tay — preview aur video ek jaise.
--}}
<script>
window.RashiMascots = window.RashiMascots || (function () {
    const TAU = Math.PI * 2, INK = '#2b1a12', LW = 6;
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const hexN = c => parseInt(String(c).slice(1), 16);
    function mix(a, b, k) {
        const A = hexN(a), B = hexN(b), c = s => Math.round(((A >> s) & 255) * (1 - k) + ((B >> s) & 255) * k);
        return '#' + [16, 8, 0].map(s => c(s).toString(16).padStart(2, '0')).join('');
    }
    const rgba = (hex, a) => { const n = hexN(hex); return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`; };

    // ---------------------------------------------------------------------
    //  🎨 Auto 5 Styles: 0=chibi · 1=neon · 2=emblem · 3=pastel · 4=vedic
    // ---------------------------------------------------------------------
    let ST_MODE = 0;
    const STYLE_COUNT = 5;

    function rgbToHsl(r, g, b) {
        r /= 255; g /= 255; b /= 255;
        const max = Math.max(r, g, b), min = Math.min(r, g, b);
        let h = 0, s = 0, l = (max + min) / 2;
        if (max !== min) {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            h = max === r ? (g - b) / d + (g < b ? 6 : 0) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
            h /= 6;
        }
        return [h, s, l];
    }
    function hslToHex(h, s, l) {
        const q = l < 0.5 ? l * (1 + s) : l + s - l * s, p = 2 * l - q;
        const f = t => {
            t = (t + 1) % 1;
            if (t < 1 / 6) return p + (q - p) * 6 * t;
            if (t < 1 / 2) return q;
            if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;
            return p;
        };
        return '#' + [f(h + 1 / 3), f(h), f(h - 1 / 3)].map(v => Math.round(clamp(v) * 255).toString(16).padStart(2, '0')).join('');
    }
    function themeHex(c) {
        if (!ST_MODE || typeof c !== 'string' || !/^#[0-9a-f]{6}$/i.test(c)) return c;
        const n = hexN(c);
        const r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
        let [h, s, l] = rgbToHsl(r, g, b);
        if (ST_MODE === 1) { // Neon Pop: rich midnight cosmos + vivid cyan/pink electric saturation
            if (l > 0.90) return mix('#67e8f9', '#f0abfc', (h % 0.5) * 2);
            if (l < 0.16) return '#1e1b4b';
            return hslToHex((h + 0.52) % 1, Math.min(1, Math.max(0.75, s * 1.35)), clamp(l * 0.85, 0.28, 0.72));
        }
        if (ST_MODE === 3) { // Kawaii Pastel: soft marshmallow brights
            return hslToHex((h + 0.08) % 1, Math.min(0.78, s * 0.85), Math.max(0.68, Math.min(0.92, l * 0.55 + 0.42)));
        }
        if (ST_MODE === 4) { // Sacred Vedic: warm saffron, kumkum, temple gold, chandan ivory
            const vh = (h < 0.18 || h > 0.85) ? h : ((h * 0.35 + 0.06) % 1);
            return hslToHex(vh, Math.min(0.92, Math.max(0.45, s)), clamp(l, 0.25, 0.90));
        }
        return c;
    }
    function activeInk() {
        if (ST_MODE === 1) return '#38bdf8';
        if (ST_MODE === 3) return '#7c5c8a';
        if (ST_MODE === 4) return '#581c0c';
        return INK;
    }
    function activeLw(lw) {
        if (!lw) return 0;
        if (ST_MODE === 1) return lw * 1.15;
        if (ST_MODE === 3) return lw * 0.72;
        return lw;
    }

    // ---------------------------------------------------------------------
    //  Rang + rekha
    // ---------------------------------------------------------------------
    /** Upar halka → neeche gehra (ek hi rang ka) — flat cartoon me thodi golai. */
    function grad(ctx, base, y0, y1) {
        const b = themeHex(base);
        const g = ctx.createLinearGradient(0, y0, 0, y1);
        g.addColorStop(0, mix(b, '#ffffff', 0.22)); g.addColorStop(0.55, b); g.addColorStop(1, mix(b, '#000000', 0.16));
        return g;
    }
    /** Path banao (fn), bharo, phir syahi ki rekha. */
    function shape(ctx, fill, fn, lw = LW, keepRaw = false) {
        const f = keepRaw ? fill : themeHex(fill);
        const ink = activeInk(), strokeW = activeLw(lw);
        ctx.beginPath(); fn();
        if (f) { ctx.fillStyle = f; ctx.fill(); }
        if (strokeW) {
            ctx.save();
            if (ST_MODE === 1) { ctx.shadowColor = '#22d3ee'; ctx.shadowBlur = 12; }
            ctx.strokeStyle = ink; ctx.lineWidth = strokeW; ctx.lineJoin = 'round'; ctx.lineCap = 'round'; ctx.stroke();
            ctx.restore();
        }
    }
    const ell = (ctx, x, y, rx, ry, rot = 0) => () => ctx.ellipse(x, y, rx, ry, rot, 0, TAU);
    const circ = (ctx, x, y, r) => () => ctx.arc(x, y, r, 0, TAU);
    const rrect = (ctx, x, y, w, h, r) => () => ctx.roundRect(x, y, w, h, r);
    /** Kai gole mila kar ek baadal / oon / ayaal — bahar ek hi saaf rekha. */
    function cloud(ctx, pts, fill, lw = LW) {
        const f = themeHex(fill), ink = activeInk(), strokeW = activeLw(lw);
        ctx.save();
        if (ST_MODE === 1) { ctx.shadowColor = '#22d3ee'; ctx.shadowBlur = 12; }
        ctx.fillStyle = ink;
        pts.forEach(([x, y, r]) => { ctx.beginPath(); ctx.arc(x, y, r + strokeW * 0.75, 0, TAU); ctx.fill(); });
        ctx.restore();
        ctx.fillStyle = f;
        pts.forEach(([x, y, r]) => { ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill(); });
    }
    /** Moti rekha (haath / pair / seeng): pehle syahi, phir rang. */
    function limb(ctx, pts, w, color, cap = 'round') {
        const c = themeHex(color), ink = activeInk(), sw = activeLw(LW);
        const line = () => { ctx.beginPath(); ctx.moveTo(pts[0][0], pts[0][1]); for (let i = 1; i < pts.length; i++) ctx.lineTo(pts[i][0], pts[i][1]); };
        ctx.lineCap = cap; ctx.lineJoin = 'round';
        line(); ctx.strokeStyle = ink; ctx.lineWidth = w + sw * 1.5; ctx.stroke();
        line(); ctx.strokeStyle = c; ctx.lineWidth = w; ctx.stroke();
    }
    function curve(ctx, fn, w, color) {
        const c = themeHex(color), ink = activeInk(), sw = activeLw(LW);
        ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); fn(); ctx.strokeStyle = ink; ctx.lineWidth = w + sw * 1.5; ctx.stroke();
        ctx.beginPath(); fn(); ctx.strokeStyle = c; ctx.lineWidth = w; ctx.stroke();
    }
    function star4(ctx, x, y, r, color) {
        ctx.fillStyle = color; ctx.beginPath();
        for (let k = 0; k < 8; k++) { const q = k % 2 ? r * 0.3 : r, a = k * Math.PI / 4; ctx.lineTo(x + Math.cos(a) * q, y + Math.sin(a) * q); }
        ctx.closePath(); ctx.fill();
    }

    // ---------------------------------------------------------------------
    //  Chehra: aankh · bhauh · munh · gaal
    // ---------------------------------------------------------------------
    function eye(ctx, x, y, r, st, { iris = '#2b1a12', lash = false, side = 1 } = {}) {
        if (st.blink) {
            ctx.strokeStyle = INK; ctx.lineWidth = r * 0.22; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(x - r * 0.9, y); ctx.quadraticCurveTo(x, y + r * 0.6, x + r * 0.9, y); ctx.stroke();
            return;
        }
        if (st.star) {           // ⭐ aaj ka din badhiya — aankhon me taare
            star4(ctx, x, y, r * 1.35, '#ffd23f');
            star4(ctx, x, y, r * 0.8, '#fff6c2');
            return;
        }
        shape(ctx, '#ffffff', ell(ctx, x, y, r * 0.92, r * 1.08), r * 0.16, true);
        const lx = (st.look || 0) * r * 0.18;
        shape(ctx, ST_MODE === 1 ? '#06b6d4' : iris, circ(ctx, x + lx, y + r * 0.08, r * 0.66), 0, true);
        shape(ctx, '#000000', circ(ctx, x + lx, y + r * 0.12, r * 0.34), 0, true);
        shape(ctx, '#ffffff', circ(ctx, x + lx - r * 0.24, y - r * 0.24, r * 0.27), 0, true);
        shape(ctx, '#ffffff', circ(ctx, x + lx + r * 0.22, y + r * 0.3, r * 0.11), 0, true);
        if (st.mood >= 5) star4(ctx, x + lx + r * 0.3, y - r * 0.38, r * 0.2, '#ffffff');   // chamakti aankh
        if (lash) {
            ctx.strokeStyle = INK; ctx.lineWidth = r * 0.14; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(x + side * r * 0.8, y - r * 0.6); ctx.lineTo(x + side * r * 1.15, y - r * 0.95); ctx.stroke();
        }
    }
    function brow(ctx, x, y, w, st, side) {
        ctx.strokeStyle = INK; ctx.lineWidth = w * 0.16; ctx.lineCap = 'round';
        ctx.beginPath();
        if (st.mood <= 2) {          // aaj sambhal ke — andar ke sire upar (chinta)
            ctx.moveTo(x - side * w * 0.5, y - w * 0.22); ctx.quadraticCurveTo(x, y - w * 0.05, x + side * w * 0.5, y + w * 0.08);
        } else {
            const lift = st.mood >= 5 ? 0.28 : st.mood >= 4 ? 0.2 : 0.12;
            ctx.moveTo(x - w * 0.5, y); ctx.quadraticCurveTo(x, y - w * lift, x + w * 0.5, y);
        }
        ctx.stroke();
    }
    function mouth(ctx, x, y, w, st) {
        ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        if (st.talk != null) {                       // 🎙 bol raha hai
            const o = clamp(st.talk), rx = w * (0.34 - 0.06 * o), ry = w * (0.08 + 0.24 * o);
            shape(ctx, '#8a1c26', ell(ctx, x, y + ry * 0.3, rx, ry), w * 0.1);
            if (o > 0.35) { ctx.save(); ctx.beginPath(); ctx.ellipse(x, y + ry * 0.3, rx, ry, 0, 0, TAU); ctx.clip(); shape(ctx, '#ef7a86', ell(ctx, x, y + ry * 1.05, rx * 0.7, ry * 0.5), 0); ctx.restore(); }
            return;
        }
        if (st.mood >= 5) {                          // khula hua bada smile
            shape(ctx, '#8a1c26', () => { ctx.moveTo(x - w * 0.5, y - w * 0.04); ctx.quadraticCurveTo(x, y - w * 0.16, x + w * 0.5, y - w * 0.04); ctx.quadraticCurveTo(x + w * 0.4, y + w * 0.55, x, y + w * 0.56); ctx.quadraticCurveTo(x - w * 0.4, y + w * 0.55, x - w * 0.5, y - w * 0.04); }, w * 0.1);
            ctx.save(); ctx.beginPath(); ctx.moveTo(x - w * 0.5, y - w * 0.04); ctx.quadraticCurveTo(x, y - w * 0.16, x + w * 0.5, y - w * 0.04); ctx.quadraticCurveTo(x + w * 0.4, y + w * 0.55, x, y + w * 0.56); ctx.quadraticCurveTo(x - w * 0.4, y + w * 0.55, x - w * 0.5, y - w * 0.04); ctx.clip();
            shape(ctx, '#ef7a86', ell(ctx, x, y + w * 0.52, w * 0.3, w * 0.2), 0); ctx.restore();
            return;
        }
        ctx.strokeStyle = INK; ctx.lineWidth = w * 0.12;
        ctx.beginPath();
        if (st.mood >= 4) { ctx.moveTo(x - w * 0.46, y); ctx.quadraticCurveTo(x, y + w * 0.42, x + w * 0.46, y); }
        else if (st.mood >= 3) { ctx.moveTo(x - w * 0.3, y + w * 0.02); ctx.quadraticCurveTo(x, y + w * 0.26, x + w * 0.3, y + w * 0.02); }
        else { ctx.moveTo(x - w * 0.24, y + w * 0.12); ctx.quadraticCurveTo(x - w * 0.08, y + w * 0.02, x, y + w * 0.1); ctx.quadraticCurveTo(x + w * 0.1, y + w * 0.18, x + w * 0.24, y + w * 0.08); }
        ctx.stroke();
    }
    function blush(ctx, x1, x2, y, r) {
        [x1, x2].forEach(x => { ctx.fillStyle = 'rgba(255,110,130,0.38)'; ctx.beginPath(); ctx.ellipse(x, y, r, r * 0.62, 0, 0, TAU); ctx.fill(); });
    }
    /** Poora chehra: dono aankh (cx ± gap), bhauh, munh, gaal. */
    function face(ctx, st, { cx = 0, ey, gap, er, my, mw, by = null, bg = null, iris, lash = false }) {
        eye(ctx, cx - gap, ey, er, st, { iris, lash, side: -1 });
        eye(ctx, cx + gap, ey, er, st, { iris, lash, side: 1 });
        if (!st.star) { brow(ctx, cx - gap, ey - er * 1.45, er * 1.4, st, -1); brow(ctx, cx + gap, ey - er * 1.45, er * 1.4, st, 1); }
        mouth(ctx, cx, my, mw, st);
        blush(ctx, cx - (bg || gap * 1.55), cx + (bg || gap * 1.55), by ?? (ey + er * 1.35), er * 0.78);
    }
    /** Sir ko pivot (px, py) par ghumao (jhatka / halka jhoolna). */
    function head(ctx, st, px, py, fn) {
        const tilt = (st.shake || 0) + Math.sin(st.t * 1.3 + (st.ph || 0)) * 0.035 + (st.talk != null ? Math.sin(st.t * 5) * 0.025 : 0);
        ctx.save(); ctx.translate(px, py); ctx.rotate(tilt); ctx.translate(-px, -py); fn(); ctx.restore();
    }
    const SKIN = '#f8d0a8', SKIN_D = '#e8b088', HAIR = '#1d1410';
    /** Bachche (insaan) ke liye: sir + baal (kind: short | parted | buns | turban | topknot). */
    function kidHead(ctx, st, cx, cy, r, hair, extra) {
        // kaan
        shape(ctx, SKIN, ell(ctx, cx - r * 0.98, cy + r * 0.05, r * 0.16, r * 0.22));
        shape(ctx, SKIN, ell(ctx, cx + r * 0.98, cy + r * 0.05, r * 0.16, r * 0.22));
        shape(ctx, grad(ctx, SKIN, cy - r, cy + r), ell(ctx, cx, cy, r, r * 0.95));
        // baal
        if (hair === 'turban') {
            shape(ctx, '#ff8a1f', () => { ctx.moveTo(cx - r * 1.02, cy - r * 0.2); ctx.quadraticCurveTo(cx - r * 1.1, cy - r * 1.25, cx, cy - r * 1.28); ctx.quadraticCurveTo(cx + r * 1.1, cy - r * 1.25, cx + r * 1.02, cy - r * 0.2); ctx.quadraticCurveTo(cx, cy - r * 0.5, cx - r * 1.02, cy - r * 0.2); });
            ctx.strokeStyle = 'rgba(160,60,0,0.45)'; ctx.lineWidth = r * 0.06;
            [0.45, 0.75].forEach(k => { ctx.beginPath(); ctx.moveTo(cx - r * 0.95, cy - r * (0.2 + k * 0.5)); ctx.quadraticCurveTo(cx, cy - r * (0.62 + k * 0.5), cx + r * 0.95, cy - r * (0.2 + k * 0.5)); ctx.stroke(); });
            shape(ctx, '#e0443e', circ(ctx, cx, cy - r * 0.78, r * 0.12));
            curve(ctx, () => { ctx.moveTo(cx + r * 0.05, cy - r * 0.86); ctx.quadraticCurveTo(cx + r * 0.25, cy - r * 1.45, cx + r * 0.05, cy - r * 1.62); }, r * 0.1, '#ffd23f');
        } else {
            shape(ctx, HAIR, () => {
                ctx.moveTo(cx - r * 0.98, cy + r * 0.05);
                ctx.quadraticCurveTo(cx - r * 1.05, cy - r * 1.08, cx, cy - r * 1.02);
                ctx.quadraticCurveTo(cx + r * 1.05, cy - r * 1.08, cx + r * 0.98, cy + r * 0.05);
                if (hair === 'parted') { ctx.quadraticCurveTo(cx + r * 0.7, cy - r * 0.62, cx, cy - r * 0.58); ctx.quadraticCurveTo(cx - r * 0.7, cy - r * 0.62, cx - r * 0.98, cy + r * 0.05); }
                else { ctx.quadraticCurveTo(cx + r * 0.75, cy - r * 0.42, cx + r * 0.2, cy - r * 0.5); ctx.quadraticCurveTo(cx - r * 0.1, cy - r * 0.32, cx - r * 0.35, cy - r * 0.52); ctx.quadraticCurveTo(cx - r * 0.8, cy - r * 0.42, cx - r * 0.98, cy + r * 0.05); }
            });
            if (hair === 'topknot') cloud(ctx, [[cx, cy - r * 1.1, r * 0.32]], HAIR, LW);
            if (hair === 'buns') [-1, 1].forEach(sx => { cloud(ctx, [[cx + sx * r * 0.88, cy - r * 0.78, r * 0.3]], HAIR, LW); shape(ctx, '#e0443e', ell(ctx, cx + sx * r * 0.7, cy - r * 0.62, r * 0.14, r * 0.08, sx * 0.6)); });
        }
        if (extra) extra();
    }
    /** Bachche ka dhad: kurta / frock + haath + pair. */
    function kidBody(ctx, st, { top = -290, color, color2, legs = '#f5f0e6', frock = false, belt = null }) {
        // pair
        if (!frock) { shape(ctx, legs, rrect(ctx, -58, -112, 46, 108, 20)); shape(ctx, legs, rrect(ctx, 12, -112, 46, 108, 20)); }
        shape(ctx, SKIN, ell(ctx, -36, -6, 34, 14)); shape(ctx, SKIN, ell(ctx, 36, -6, 34, 14));
        const bot = frock ? -28 : -96;
        shape(ctx, grad(ctx, color, top, bot), () => {
            ctx.moveTo(-62, top + 10); ctx.quadraticCurveTo(0, top - 12, 62, top + 10);
            ctx.lineTo(frock ? 118 : 78, bot); ctx.quadraticCurveTo(0, bot + (frock ? 26 : 14), frock ? -118 : -78, bot); ctx.closePath();
        });
        if (color2) shape(ctx, color2, () => { ctx.moveTo(frock ? -114 : -76, bot - 22); ctx.quadraticCurveTo(0, bot - 2, frock ? 114 : 76, bot - 22); ctx.lineTo(frock ? 118 : 78, bot); ctx.quadraticCurveTo(0, bot + (frock ? 26 : 14), frock ? -118 : -78, bot); ctx.closePath(); }, 0);
        if (belt) shape(ctx, belt, rrect(ctx, -70, top + 118, 140, 18, 9), 3);
    }

    // ---------------------------------------------------------------------
    //  12 kirdaar (pair = 0,0 · lambai ≈ 600 · sir ≈ -390)
    // ---------------------------------------------------------------------
    const M = [];

    // ♈ मेष — oon wala memna, ghoomte seeng, laal patta + ghanti
    M[0] = (ctx, st) => {
        shape(ctx, '#6b4a36', rrect(ctx, -64, -118, 40, 116, 18)); shape(ctx, '#6b4a36', rrect(ctx, 24, -118, 40, 116, 18));
        shape(ctx, '#3a2416', rrect(ctx, -68, -26, 48, 26, 11)); shape(ctx, '#3a2416', rrect(ctx, 20, -26, 48, 26, 11));
        cloud(ctx, [[0, -205, 108], [-92, -168, 72], [92, -168, 72], [-66, -262, 64], [66, -262, 64], [0, -132, 86], [-110, -230, 50], [110, -230, 50]], '#fffaf0');
        ctx.strokeStyle = 'rgba(200,185,160,0.6)'; ctx.lineWidth = 4;
        [[-40, -190], [40, -210], [-10, -150], [70, -160], [-75, -230]].forEach(([x, y]) => { ctx.beginPath(); ctx.arc(x, y, 16, 0.3, Math.PI * 1.4); ctx.stroke(); });
        const wave = st.wave ? Math.sin(st.t * 8) * 0.5 : 0;
        limb(ctx, [[-118, -238], [-150 - wave * 30, -300 - wave * 40]], 34, '#6b4a36');
        limb(ctx, [[118, -238], [150, -192]], 34, '#6b4a36');
        shape(ctx, '#e0443e', () => { ctx.moveTo(-70, -300); ctx.quadraticCurveTo(0, -272, 70, -300); ctx.lineTo(66, -280); ctx.quadraticCurveTo(0, -252, -66, -280); ctx.closePath(); }, 4);
        shape(ctx, '#f2b632', () => { ctx.moveTo(-14, -270); ctx.quadraticCurveTo(-18, -238, -26, -228); ctx.lineTo(26, -228); ctx.quadraticCurveTo(18, -238, 14, -270); ctx.closePath(); }, 4);
        head(ctx, st, 0, -300, () => {
            [-1, 1].forEach(sx => {
                shape(ctx, '#f3d9c4', ell(ctx, sx * 128, -382, 52, 24, sx * 0.35));
                shape(ctx, '#f7a7b4', ell(ctx, sx * 128, -382, 32, 12, sx * 0.35), 0);
            });
            shape(ctx, grad(ctx, '#f8e1c8', -490, -290), ell(ctx, 0, -388, 114, 102));
            [-1, 1].forEach(sx => {
                curve(ctx, () => { ctx.moveTo(sx * 56, -462); ctx.bezierCurveTo(sx * 150, -520, sx * 205, -420, sx * 168, -352); ctx.bezierCurveTo(sx * 146, -312, sx * 100, -330, sx * 112, -376); ctx.bezierCurveTo(sx * 120, -404, sx * 150, -398, sx * 146, -378); }, 26, '#d99a4e');
                ctx.strokeStyle = 'rgba(120,70,20,0.5)'; ctx.lineWidth = 4;
                [[sx * 118, -486], [sx * 160, -472], [sx * 184, -420]].forEach(([x, y]) => { ctx.beginPath(); ctx.moveTo(x - 10, y - 8); ctx.lineTo(x + 10, y + 8); ctx.stroke(); });
            });
            cloud(ctx, [[0, -478, 46], [-46, -464, 36], [46, -464, 36], [-24, -506, 32], [24, -506, 32]], '#fffaf0');
            face(ctx, st, { ey: -392, gap: 44, er: 26, my: -336, mw: 50 });
            shape(ctx, '#f28a9a', () => { ctx.moveTo(-12, -360); ctx.quadraticCurveTo(0, -352, 12, -360); ctx.quadraticCurveTo(0, -342, -12, -360); }, 3);
        });
    };

    // ♉ वृषभ — Nandi bachhda: safed, rangeen jhool, ghanti, tilak, rangeen seeng
    M[1] = (ctx, st) => {
        shape(ctx, '#ece7df', rrect(ctx, -66, -120, 44, 118, 18)); shape(ctx, '#ece7df', rrect(ctx, 22, -120, 44, 118, 18));
        shape(ctx, '#4a3a30', rrect(ctx, -70, -26, 52, 26, 11)); shape(ctx, '#4a3a30', rrect(ctx, 18, -26, 52, 26, 11));
        shape(ctx, grad(ctx, '#f4f1ec', -300, -80), ell(ctx, 0, -188, 118, 118));
        shape(ctx, '#c8202c', () => { ctx.moveTo(-104, -230); ctx.quadraticCurveTo(0, -260, 104, -230); ctx.lineTo(112, -132); ctx.quadraticCurveTo(0, -100, -112, -132); ctx.closePath(); }, 4);
        ctx.strokeStyle = '#f2b632'; ctx.lineWidth = 8;
        ctx.beginPath(); ctx.moveTo(-108, -142); ctx.quadraticCurveTo(0, -110, 108, -142); ctx.stroke();
        [-70, -35, 0, 35, 70].forEach(x => shape(ctx, '#ffd23f', circ(ctx, x, -196 + Math.abs(x) * 0.18, 8), 2));
        [-1, 1].forEach(sx => { shape(ctx, '#2f7de0', ell(ctx, sx * 52, -170, 14, 10), 2); });
        const wave = st.wave ? Math.sin(st.t * 8) * 0.5 : 0;
        limb(ctx, [[-112, -228], [-150 - wave * 30, -296 - wave * 40]], 36, '#ece7df');
        limb(ctx, [[112, -228], [150, -186]], 36, '#ece7df');
        shape(ctx, '#4a3a30', circ(ctx, 152, -182, 18), 3);
        shape(ctx, '#e0443e', () => { ctx.moveTo(-74, -296); ctx.quadraticCurveTo(0, -268, 74, -296); ctx.lineTo(70, -276); ctx.quadraticCurveTo(0, -248, -70, -276); ctx.closePath(); }, 4);
        const bs = Math.sin(st.t * 3) * 0.15;
        ctx.save(); ctx.translate(0, -262); ctx.rotate(bs);
        shape(ctx, grad(ctx, '#f2b632', 0, 60), () => { ctx.moveTo(-16, 0); ctx.quadraticCurveTo(-20, 32, -34, 46); ctx.lineTo(34, 46); ctx.quadraticCurveTo(20, 32, 16, 0); ctx.closePath(); }, 4);
        shape(ctx, '#8a5a12', circ(ctx, 0, 52, 8), 3);
        ctx.restore();
        head(ctx, st, 0, -300, () => {
            [-1, 1].forEach(sx => {
                curve(ctx, () => { ctx.moveTo(sx * 64, -460); ctx.quadraticCurveTo(sx * 92, -500, sx * 98, -548); }, 30, '#f2b632');
                ctx.strokeStyle = '#e0443e'; ctx.lineWidth = 9; ctx.beginPath(); ctx.moveTo(sx * 68, -478); ctx.lineTo(sx * 92, -484); ctx.stroke();
                shape(ctx, '#ece7df', ell(ctx, sx * 136, -404, 56, 24, sx * 0.25));
                shape(ctx, '#f7a7b4', ell(ctx, sx * 136, -404, 34, 11, sx * 0.25), 0);
            });
            shape(ctx, grad(ctx, '#f7f4ef', -500, -290), ell(ctx, 0, -396, 116, 108));
            shape(ctx, '#e0443e', rrect(ctx, -7, -488, 14, 40, 7), 0);
            shape(ctx, '#ffd23f', circ(ctx, 0, -440, 8), 0);
            face(ctx, st, { ey: -412, gap: 48, er: 24, my: -310, mw: 36, by: -378, bg: 86 });
            shape(ctx, grad(ctx, '#f6b9b2', -380, -300), ell(ctx, 0, -338, 72, 48));
            shape(ctx, '#8a3a3a', ell(ctx, -26, -344, 10, 14), 0); shape(ctx, '#8a3a3a', ell(ctx, 26, -344, 10, 14), 0);
            mouth(ctx, 0, -314, 36, st);
        });
    };

    // ♊ मिथुन — jud़वां bhai-behen haath pakde
    M[2] = (ctx, st) => {
        const pair = [[-96, '#3b82f6', '#1e5fbf', false, 'short'], [96, '#ff6fa8', '#e64c8b', true, 'buns']];
        pair.forEach(([x, c1, c2, frock, hair], i) => {
            ctx.save(); ctx.translate(x, 0); ctx.scale(0.82, 0.82);
            const s2 = { ...st, t: st.t + i * 0.7, ph: i * 2.1, talk: st.talk != null ? clamp(st.talk * (i ? 0.7 : 1)) : null, shake: (st.shake || 0) * (i ? -1 : 1) };
            kidBody(ctx, s2, { top: -300, color: c1, color2: c2, frock });
            const out = i ? 1 : -1, wave = st.wave ? Math.sin(st.t * 8 + i) * 0.5 : 0;
            limb(ctx, [[out * 66, -268], [out * (104 + wave * 20), -186 - wave * 80]], 30, SKIN);
            limb(ctx, [[-out * 60, -268], [-out * 112, -196]], 30, SKIN);
            head(ctx, s2, 0, -300, () => kidHead(ctx, s2, 0, -420, 118, hair, () => {
                face(ctx, s2, { ey: -414, gap: 44, er: 25, my: -356, mw: 44, lash: frock });
                if (frock) shape(ctx, '#e0443e', circ(ctx, 0, -470, 8), 0);
            }));
            ctx.restore();
        });
        shape(ctx, SKIN, circ(ctx, 0, -162, 22));        // jude haath
    };

    // ♋ कर्क — laal kekda: dandi par aankhen, uthe hue panje
    M[3] = (ctx, st) => {
        [-1, 1].forEach(sx => [0, 1, 2].forEach(k => curve(ctx, () => { const y = -150 + k * 34; ctx.moveTo(sx * 140, y); ctx.quadraticCurveTo(sx * (200 + k * 8), y + 10, sx * (196 + k * 10), y + 80 - k * 6); }, 16, '#e2572e')));
        const wave = Math.sin(st.t * (st.wave ? 8 : 2.4)) * (st.wave ? 0.35 : 0.12);
        [-1, 1].forEach(sx => {
            ctx.save(); ctx.translate(sx * 150, -230); ctx.rotate(sx * wave);
            curve(ctx, () => { ctx.moveTo(0, 0); ctx.quadraticCurveTo(sx * 50, -50, sx * 70, -120); }, 26, '#f06a3a');
            ctx.translate(sx * 74, -150);
            shape(ctx, grad(ctx, '#f06a3a', -60, 50), () => { ctx.moveTo(0, 46); ctx.bezierCurveTo(sx * -64, 30, sx * -60, -54, sx * -8, -62); ctx.lineTo(sx * 4, -10); ctx.lineTo(sx * 30, -54); ctx.bezierCurveTo(sx * 70, -30, sx * 56, 40, 0, 46); });
            ctx.restore();
        });
        head(ctx, st, 0, -200, () => {
            [-1, 1].forEach(sx => {
                curve(ctx, () => { ctx.moveTo(sx * 48, -290); ctx.quadraticCurveTo(sx * 46, -350, sx * 64, -392); }, 16, '#f06a3a');
                shape(ctx, '#ffffff', circ(ctx, sx * 66, -420, 46), 0);
            });
            shape(ctx, grad(ctx, '#f06a3a', -320, -70), ell(ctx, 0, -196, 178, 126));
            shape(ctx, '#ffb08a', ell(ctx, 0, -150, 110, 62), 0);
            ctx.strokeStyle = 'rgba(160,40,10,0.35)'; ctx.lineWidth = 5;
            [-1, 1].forEach(sx => { ctx.beginPath(); ctx.arc(sx * 120, -230, 26, 0.4, 2.4); ctx.stroke(); });
            eye(ctx, -66, -420, 34, st); eye(ctx, 66, -420, 34, st);
            if (!st.star) { brow(ctx, -66, -470, 48, st, -1); brow(ctx, 66, -470, 48, st, 1); }
            mouth(ctx, 0, -170, 62, st);
            blush(ctx, -96, 96, -182, 22);
        });
    };

    // ♌ सिंह — sunehra sher, ayaal, chhota mukut, poonchh
    M[4] = (ctx, st) => {
        const tw = Math.sin(st.t * 2.2) * 0.25;
        ctx.save(); ctx.translate(86, -90); ctx.rotate(tw);
        curve(ctx, () => { ctx.moveTo(0, 0); ctx.quadraticCurveTo(110, 10, 100, -120); }, 18, '#f0a93a');
        cloud(ctx, [[100, -130, 26], [116, -146, 18], [86, -150, 18]], '#b5541e');
        ctx.restore();
        shape(ctx, '#f0a93a', rrect(ctx, -66, -120, 44, 118, 18)); shape(ctx, '#f0a93a', rrect(ctx, 22, -120, 44, 118, 18));
        shape(ctx, '#f7d48a', ell(ctx, -44, -8, 30, 14)); shape(ctx, '#f7d48a', ell(ctx, 44, -8, 30, 14));
        shape(ctx, grad(ctx, '#f5b53a', -300, -80), ell(ctx, 0, -190, 110, 116));
        shape(ctx, '#fbe3a8', ell(ctx, 0, -168, 66, 82), 0);
        const wave = st.wave ? Math.sin(st.t * 8) * 0.5 : 0;
        limb(ctx, [[-106, -228], [-146 - wave * 30, -292 - wave * 40]], 36, '#f5b53a');
        limb(ctx, [[106, -228], [146, -184]], 36, '#f5b53a');
        head(ctx, st, 0, -300, () => {
            const mane = [];
            for (let i = 0; i < 16; i++) { const a = i / 16 * TAU; mane.push([Math.cos(a) * 140, -398 + Math.sin(a) * 132, 54]); }
            cloud(ctx, mane, '#d9692a');
            ctx.fillStyle = '#e8843a';
            mane.forEach(([x, y], i) => { if (i % 2) { ctx.beginPath(); ctx.arc(x * 0.92, -398 + (y + 398) * 0.92, 34, 0, TAU); ctx.fill(); } });
            [-1, 1].forEach(sx => { shape(ctx, '#f7c14d', circ(ctx, sx * 82, -482, 32)); shape(ctx, '#f7a7b4', circ(ctx, sx * 82, -482, 16), 0); });
            shape(ctx, grad(ctx, '#f7c14d', -510, -290), ell(ctx, 0, -396, 114, 108));
            shape(ctx, '#fff1cc', ell(ctx, -28, -346, 36, 30), 0); shape(ctx, '#fff1cc', ell(ctx, 28, -346, 36, 30), 0);
            face(ctx, st, { ey: -414, gap: 46, er: 25, my: -322, mw: 40, by: -366, bg: 82 });
            shape(ctx, '#5a2a14', () => { ctx.moveTo(-18, -372); ctx.quadraticCurveTo(0, -380, 18, -372); ctx.quadraticCurveTo(4, -350, 0, -350); ctx.quadraticCurveTo(-4, -350, -18, -372); }, 3);
            ctx.fillStyle = '#8a4a1a'; [[-50, -342], [-62, -330], [50, -342], [62, -330]].forEach(([x, y]) => { ctx.beginPath(); ctx.arc(x, y, 3.5, 0, TAU); ctx.fill(); });
            shape(ctx, grad(ctx, '#ffd23f', -580, -520), () => { ctx.moveTo(-44, -520); ctx.lineTo(-50, -566); ctx.lineTo(-22, -546); ctx.lineTo(0, -580); ctx.lineTo(22, -546); ctx.lineTo(50, -566); ctx.lineTo(44, -520); ctx.closePath(); }, 4);
            shape(ctx, '#e0443e', circ(ctx, 0, -540, 7), 0);
        });
    };

    // ♍ कन्या — kanya: lehenga, choti, maang-tikka, haath me kamal + dhaan ki baali
    M[5] = (ctx, st) => {
        curve(ctx, () => { ctx.moveTo(60, -380); ctx.quadraticCurveTo(110, -300, 96, -170); }, 30, HAIR);
        shape(ctx, '#e0443e', ell(ctx, 96, -152, 12, 22), 3);
        kidBody(ctx, st, { top: -300, color: '#2fae6a', color2: '#f2b632', frock: true });
        shape(ctx, '#ffb020', () => { ctx.moveTo(-62, -292); ctx.quadraticCurveTo(0, -312, 62, -292); ctx.lineTo(58, -236); ctx.quadraticCurveTo(0, -224, -58, -236); ctx.closePath(); }, 4);
        shape(ctx, '#ff7aa2', () => { ctx.moveTo(-64, -290); ctx.lineTo(-20, -292); ctx.lineTo(70, -150); ctx.lineTo(36, -132); ctx.closePath(); }, 3);
        // dhaan ki baali (baayan haath)
        const sw = Math.sin(st.t * 1.6) * 0.06;
        ctx.save(); ctx.translate(-118, -200); ctx.rotate(-0.25 + sw);
        [-14, 0, 14].forEach((dx, k) => { curve(ctx, () => { ctx.moveTo(dx * 0.3, 0); ctx.quadraticCurveTo(dx, -80, dx * 1.6, -150 - k * 6); }, 6, '#c98a16'); for (let g = 0; g < 5; g++) shape(ctx, '#f2c94c', ell(ctx, dx * (1.1 + g * 0.1), -100 - g * 12 - k * 4, 7, 12, dx * 0.02), 2); });
        ctx.restore();
        const wave = st.wave ? Math.sin(st.t * 8) * 0.5 : 0;
        limb(ctx, [[-60, -270], [-112, -206]], 28, SKIN);
        limb(ctx, [[60, -270], [118 + wave * 20, -206 - wave * 70]], 28, SKIN);
        // kamal (daayan haath)
        ctx.save(); ctx.translate(124 + wave * 20, -214 - wave * 70);
        [-0.9, -0.45, 0, 0.45, 0.9].forEach(a => { ctx.save(); ctx.rotate(a); shape(ctx, a === 0 ? '#ff8fb1' : '#ff6f9f', ell(ctx, 0, -26, 12, 26), 3); ctx.restore(); });
        shape(ctx, '#ffd23f', circ(ctx, 0, -8, 8), 2);
        ctx.restore();
        head(ctx, st, 0, -300, () => kidHead(ctx, st, 0, -414, 120, 'parted', () => {
            face(ctx, st, { ey: -406, gap: 44, er: 26, my: -348, mw: 42, lash: true });
            shape(ctx, '#e0443e', circ(ctx, 0, -462, 8), 0);
            ctx.strokeStyle = '#f2b632'; ctx.lineWidth = 4; ctx.beginPath(); ctx.moveTo(0, -530); ctx.lineTo(0, -490); ctx.stroke();
            shape(ctx, '#f2b632', circ(ctx, 0, -484, 9), 3);
            [-1, 1].forEach(sx => { shape(ctx, '#f2b632', circ(ctx, sx * 118, -376, 10), 3); shape(ctx, '#e0443e', circ(ctx, sx * 118, -358, 6), 0); });
        }));
    };

    // ♎ तुला — pagdi wala bachcha, sunehra taraazu (dono palde santulit)
    M[6] = (ctx, st) => {
        kidBody(ctx, st, { top: -300, color: '#7b3fe4', color2: '#5b26b8', belt: '#f2b632' });
        limb(ctx, [[-60, -272], [-40, -214]], 28, SKIN); limb(ctx, [[60, -272], [40, -214]], 28, SKIN);
        const tilt = Math.sin(st.t * 1.4) * 0.08;
        ctx.save(); ctx.translate(0, -300);
        curve(ctx, () => { ctx.moveTo(0, 110); ctx.lineTo(0, 0); }, 10, '#f2b632');
        ctx.rotate(tilt);
        curve(ctx, () => { ctx.moveTo(-160, 0); ctx.lineTo(160, 0); }, 10, '#f2b632');
        shape(ctx, '#ffd23f', circ(ctx, 0, 0, 14), 4);
        [-1, 1].forEach(sx => {
            ctx.save(); ctx.translate(sx * 156, 0); ctx.rotate(-tilt);
            ctx.strokeStyle = '#b5760c'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-36, 92); ctx.moveTo(0, 0); ctx.lineTo(36, 92); ctx.stroke();
            shape(ctx, grad(ctx, '#f2b632', 88, 118), () => { ctx.moveTo(-46, 92); ctx.quadraticCurveTo(0, 130, 46, 92); ctx.closePath(); }, 4);
            ctx.restore();
        });
        ctx.restore();
        shape(ctx, SKIN, circ(ctx, -16, -200, 20)); shape(ctx, SKIN, circ(ctx, 16, -200, 20));
        head(ctx, st, 0, -320, () => kidHead(ctx, st, 0, -432, 116, 'turban', () => face(ctx, st, { ey: -422, gap: 44, er: 25, my: -366, mw: 42 })));
    };

    // ♏ वृश्चिक — baingani bichhoo: peeche se uthi poonchh sir ke upar mudti hai (dil wala dank), uthe panje
    M[7] = (ctx, st) => {
        [-1, 1].forEach(sx => [0, 1, 2].forEach(k => curve(ctx, () => { const y = -120 + k * 30; ctx.moveTo(sx * 100, y); ctx.quadraticCurveTo(sx * 160, y - 6, sx * (170 + k * 6), y + 70 - k * 4); }, 14, '#7a3a96')));
        // Poonchh (sab se peeche): khand-dar-khand, chhoti hoti hui
        const sway = Math.sin(st.t * 1.8) * 0.07;
        ctx.save(); ctx.translate(30, -150); ctx.rotate(sway);
        const seg = [[0, 0, 48], [70, -62, 44], [118, -148, 40], [128, -244, 36], [104, -330, 32], [58, -384, 28], [6, -398, 24]];
        seg.forEach(([x, y, r]) => shape(ctx, grad(ctx, '#9b4dc4', y - r, y + r), circ(ctx, x, y, r)));
        ctx.strokeStyle = 'rgba(60,10,80,0.35)'; ctx.lineWidth = 4;
        seg.slice(1).forEach(([x, y, r]) => { ctx.beginPath(); ctx.arc(x, y, r * 0.62, 0.3, 2.6); ctx.stroke(); });
        shape(ctx, '#e84393', () => { ctx.moveTo(-18, -398); ctx.bezierCurveTo(-46, -420, -70, -388, -48, -366); ctx.lineTo(-30, -340); ctx.lineTo(-16, -366); ctx.bezierCurveTo(-2, -384, -6, -402, -18, -398); }, 4);
        ctx.restore();
        shape(ctx, grad(ctx, '#9b4dc4', -260, -60), ell(ctx, 0, -150, 128, 92));
        ctx.strokeStyle = 'rgba(60,10,80,0.35)'; ctx.lineWidth = 5;
        [-120, -160].forEach(y => { ctx.beginPath(); ctx.moveTo(-110, y + 40); ctx.quadraticCurveTo(0, y + 60, 110, y + 40); ctx.stroke(); });
        const wave = Math.sin(st.t * (st.wave ? 8 : 2.2)) * (st.wave ? 0.3 : 0.1);
        [-1, 1].forEach(sx => {
            ctx.save(); ctx.translate(sx * 96, -200); ctx.rotate(sx * wave);
            curve(ctx, () => { ctx.moveTo(0, 0); ctx.quadraticCurveTo(sx * 70, -20, sx * 90, -90); }, 20, '#9b4dc4');
            ctx.translate(sx * 94, -118);
            shape(ctx, '#b866e0', () => { ctx.moveTo(0, 34); ctx.bezierCurveTo(sx * -46, 24, sx * -44, -40, sx * -6, -46); ctx.lineTo(sx * 2, -8); ctx.lineTo(sx * 22, -40); ctx.bezierCurveTo(sx * 52, -22, sx * 42, 30, 0, 34); });
            ctx.restore();
        });
        head(ctx, st, 0, -250, () => {
            shape(ctx, grad(ctx, '#b866e0', -400, -190), ell(ctx, 0, -300, 118, 102));
            face(ctx, st, { ey: -310, gap: 46, er: 28, my: -250, mw: 44, iris: '#3a0a4a' });
        });
    };

    // ♐ धनु — dhanurdhaari bachcha: dhanush, peeth par tarkash, patka
    M[8] = (ctx, st) => {
        shape(ctx, '#8a4a1c', rrect(ctx, 30, -330, 56, 150, 18), LW);
        [42, 58, 74].forEach((x, k) => { ctx.strokeStyle = '#6b3a14'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(x, -330); ctx.lineTo(x + 4, -390); ctx.stroke(); shape(ctx, k % 2 ? '#e0443e' : '#ffffff', () => { ctx.moveTo(x + 4, -392); ctx.lineTo(x - 8, -420); ctx.lineTo(x + 16, -420); ctx.closePath(); }, 2); });
        kidBody(ctx, st, { top: -300, color: '#2fae6a', color2: '#1f8a52', belt: '#ffb020' });
        shape(ctx, '#ffb020', () => { ctx.moveTo(-64, -290); ctx.lineTo(-24, -294); ctx.lineTo(68, -160); ctx.lineTo(40, -146); ctx.closePath(); }, 3);
        const draw = st.wave ? 0.5 + 0.5 * Math.sin(st.t * 4) : 0.25 + 0.15 * Math.sin(st.t * 1.6);
        // dhanush baayein haath me
        ctx.save(); ctx.translate(-150, -250);
        curve(ctx, () => { ctx.moveTo(0, -130); ctx.quadraticCurveTo(-70, 0, 0, 130); }, 12, '#b06a2c');
        ctx.strokeStyle = '#f3e6c8'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.moveTo(0, -128); ctx.lineTo(30 + draw * 40, 0); ctx.lineTo(0, 128); ctx.stroke();
        ctx.strokeStyle = '#6b3a14'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(-60, 0); ctx.lineTo(30 + draw * 40, 0); ctx.stroke();
        shape(ctx, '#c9c9d6', () => { ctx.moveTo(-60, 0); ctx.lineTo(-42, -10); ctx.lineTo(-42, 10); ctx.closePath(); }, 2);
        ctx.restore();
        limb(ctx, [[-60, -272], [-150, -252]], 28, SKIN);
        limb(ctx, [[60, -272], [-100 + draw * 40, -250]], 28, SKIN);
        head(ctx, st, 0, -300, () => kidHead(ctx, st, 0, -414, 118, 'topknot', () => {
            shape(ctx, '#e0443e', () => { ctx.moveTo(-114, -446); ctx.quadraticCurveTo(0, -486, 114, -446); ctx.lineTo(112, -428); ctx.quadraticCurveTo(0, -466, -112, -428); ctx.closePath(); }, 4);
            face(ctx, st, { ey: -402, gap: 44, er: 25, my: -346, mw: 42 });
            ctx.strokeStyle = '#fffaf0'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(0, -462); ctx.lineTo(0, -440); ctx.stroke();
        }));
    };

    // ♑ मकर — hara magar: moti thuthni, nanhe daant, peeli pet, poonchh
    M[9] = (ctx, st) => {
        const tw = Math.sin(st.t * 1.8) * 0.12;
        ctx.save(); ctx.translate(70, -80); ctx.rotate(tw);
        shape(ctx, grad(ctx, '#4caf50', -60, 40), () => { ctx.moveTo(0, -50); ctx.quadraticCurveTo(150, -30, 230, 60); ctx.quadraticCurveTo(140, 30, 0, 40); ctx.closePath(); });
        [60, 110, 160].forEach(x => shape(ctx, '#2e7d32', () => { ctx.moveTo(x - 14, -40 + x * 0.25); ctx.lineTo(x, -66 + x * 0.25); ctx.lineTo(x + 14, -38 + x * 0.25); ctx.closePath(); }, 3));
        ctx.restore();
        shape(ctx, '#43a047', rrect(ctx, -68, -120, 46, 118, 18)); shape(ctx, '#43a047', rrect(ctx, 22, -120, 46, 118, 18));
        shape(ctx, '#2e7d32', ell(ctx, -45, -8, 32, 14)); shape(ctx, '#2e7d32', ell(ctx, 45, -8, 32, 14));
        shape(ctx, grad(ctx, '#4caf50', -300, -80), ell(ctx, 0, -188, 112, 118));
        shape(ctx, '#f3e3a1', ell(ctx, 0, -170, 70, 88), 0);
        ctx.strokeStyle = 'rgba(160,130,40,0.5)'; ctx.lineWidth = 4;
        [-220, -190, -160, -130].forEach(y => { ctx.beginPath(); ctx.moveTo(-56, y); ctx.quadraticCurveTo(0, y + 10, 56, y); ctx.stroke(); });
        const wave = st.wave ? Math.sin(st.t * 8) * 0.5 : 0;
        limb(ctx, [[-108, -228], [-148 - wave * 30, -292 - wave * 40]], 34, '#4caf50');
        limb(ctx, [[108, -228], [148, -186]], 34, '#4caf50');
        head(ctx, st, 0, -300, () => {
            shape(ctx, grad(ctx, '#5cbf60', -520, -300), ell(ctx, 0, -420, 120, 96));
            [-1, 1].forEach(sx => shape(ctx, grad(ctx, '#5cbf60', -530, -460), circ(ctx, sx * 56, -486, 44)));
            eye(ctx, -56, -486, 30, st); eye(ctx, 56, -486, 30, st);
            if (!st.star) { brow(ctx, -56, -530, 40, st, -1); brow(ctx, 56, -530, 40, st, 1); }
            shape(ctx, grad(ctx, '#66c96a', -400, -280), rrect(ctx, -128, -398, 256, 112, 52));
            shape(ctx, '#2e7d32', ell(ctx, -26, -378, 9, 6), 0); shape(ctx, '#2e7d32', ell(ctx, 26, -378, 9, 6), 0);
            if (st.talk != null) mouth(ctx, 0, -338, 70, st);
            else {
                ctx.strokeStyle = INK; ctx.lineWidth = 6; ctx.lineCap = 'round';
                const smile = st.mood >= 4 ? 0.22 : st.mood >= 3 ? 0.12 : 0.02;
                ctx.beginPath(); ctx.moveTo(-104, -332); ctx.quadraticCurveTo(0, -332 + 220 * smile, 104, -332); ctx.stroke();
                for (let k = -3; k <= 3; k++) { if (!k) continue; const x = k * 26, y = -332 + 220 * smile * (1 - (x / 104) ** 2) * 0.98; shape(ctx, '#ffffff', () => { ctx.moveTo(x - 7, y - 2); ctx.lineTo(x, y + 11); ctx.lineTo(x + 7, y - 2); ctx.closePath(); }, 2); }
            }
            blush(ctx, -96, 96, -352, 20);
        });
    };

    // ♒ कुंभ — taambe ka ghada leke jal daalta bachcha
    M[10] = (ctx, st) => {
        kidBody(ctx, st, { top: -300, color: '#38bdf8', color2: '#0284c7', belt: '#ffd23f' });
        const tilt = 0.55 + Math.sin(st.t * 1.2) * 0.08;
        const px = 118, py = -236;
        // dhara
        const mx = px + Math.cos(tilt - 0.9) * 96, my = py + Math.sin(tilt - 0.9) * 96;
        ctx.lineCap = 'round';
        [[18, 'rgba(110,200,255,0.55)'], [8, 'rgba(225,246,255,0.95)']].forEach(([w, c]) => {
            ctx.strokeStyle = c; ctx.lineWidth = w; ctx.beginPath(); ctx.moveTo(mx, my);
            ctx.quadraticCurveTo(mx + 60, my - 10, mx + 70 + Math.sin(st.t * 9) * 3, -6); ctx.stroke();
        });
        for (let i = 0; i < 6; i++) { const p = (st.t * 1.3 + i / 6) % 1, a = -Math.PI / 2 + (i - 2.5) * 0.5; shape(ctx, rgba('#bfe9ff', 1 - p), circ(ctx, mx + 70 + Math.cos(a) * 46 * p, -6 + Math.sin(a) * 40 * p + 30 * p * p, 6 - p * 4), 0); }
        ctx.save(); ctx.translate(px, py); ctx.rotate(tilt);
        shape(ctx, grad(ctx, '#d9773a', -80, 80), () => { ctx.moveTo(-30, -70); ctx.bezierCurveTo(-100, -50, -96, 70, 0, 76); ctx.bezierCurveTo(96, 70, 100, -50, 30, -70); ctx.closePath(); });
        shape(ctx, '#b85a22', rrect(ctx, -34, -96, 68, 30, 10));
        shape(ctx, '#8a3a12', ell(ctx, 0, -96, 34, 10), 3);
        ctx.strokeStyle = '#ffd23f'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(-82, 0); ctx.quadraticCurveTo(0, 22, 82, 0); ctx.stroke();
        ctx.restore();
        limb(ctx, [[-60, -270], [56, -192]], 28, SKIN); limb(ctx, [[60, -270], [110, -300]], 28, SKIN);
        head(ctx, st, 0, -300, () => kidHead(ctx, st, 0, -414, 118, 'short', () => {
            face(ctx, st, { ey: -404, gap: 44, er: 25, my: -348, mw: 42 });
            ctx.strokeStyle = '#fffaf0'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(-6, -470); ctx.lineTo(-6, -446); ctx.moveTo(6, -470); ctx.lineTo(6, -446); ctx.stroke();
            ctx.strokeStyle = '#e0443e'; ctx.beginPath(); ctx.moveTo(0, -468); ctx.lineTo(0, -448); ctx.stroke();
        }));
    };

    // ♓ मीन — do machhliyan gol ghoomti hui, bulbule
    M[11] = (ctx, st) => {
        for (let i = 0; i < 7; i++) { const p = (st.t * 0.35 + i / 7) % 1; ctx.strokeStyle = rgba('#bfe9ff', (1 - p) * 0.9); ctx.lineWidth = 4; ctx.beginPath(); ctx.arc(Math.sin(i * 2.3) * 160 + Math.sin(st.t + i) * 10, -40 - p * 520, 8 + (i % 3) * 5, 0, TAU); ctx.stroke(); }
        const a0 = st.t * 0.7;
        [[0, '#ff8a3c', '#ffd166'], [Math.PI, '#3d8bff', '#9fd0ff']].forEach(([off, c1, c2], i) => {
            const a = a0 + off, x = Math.cos(a) * 112, y = -300 + Math.sin(a) * 92;
            const dir = -Math.sin(a) >= 0 ? 1 : -1;            // ghoomne ki disha me munh
            ctx.save(); ctx.translate(x, y); ctx.scale(dir, 1); ctx.rotate(Math.cos(a) * 0.25);
            const sw = Math.sin(st.t * 7 + i) * 0.25;
            ctx.save(); ctx.translate(-92, 0); ctx.rotate(sw);
            shape(ctx, c2, () => { ctx.moveTo(10, 0); ctx.lineTo(-64, -54); ctx.quadraticCurveTo(-46, 0, -64, 54); ctx.closePath(); });
            ctx.restore();
            shape(ctx, grad(ctx, c1, -70, 70), ell(ctx, 0, 0, 104, 70));
            shape(ctx, c2, () => { ctx.moveTo(-20, -60); ctx.quadraticCurveTo(10, -112, 40, -62); ctx.closePath(); });
            ctx.strokeStyle = rgba(mix(c1, '#000000', 0.3), 0.5); ctx.lineWidth = 4;
            [-30, -6].forEach(x2 => { ctx.beginPath(); ctx.arc(x2, 0, 30, -0.9, 0.9); ctx.stroke(); });
            const s2 = { ...st, t: st.t + i, look: 1 };
            eye(ctx, 48, -14, 26, s2);
            ctx.save(); ctx.translate(86, 18); ctx.rotate(-0.25);
            mouth(ctx, 0, 0, 30, s2.talk != null ? { ...s2, talk: clamp(s2.talk * (i ? 0.7 : 1)) } : s2);
            ctx.restore();
            blush(ctx, 30, 30, 22, 14);
            ctx.restore();
        });
    };

    // Avatar ke gol frame ke liye: [x, y, r] (sir + thoda kandha)
    const HEAD = [
        [0, -392, 188], [0, -404, 188], [0, -360, 210], [0, -300, 200], [0, -400, 196], [0, -400, 184],
        [0, -400, 196], [0, -300, 196], [0, -380, 196], [0, -410, 196], [0, -380, 196], [0, -300, 210],
    ];

    /** Mood ki sajawat: 5 = sir ke aas-paas chamakte taare · 2 = paseene ki boond (aaj sambhal ke). */
    function moodFx(ctx, idx, st) {
        const [hx, hy, hr] = HEAD[idx];
        if (st.mood >= 5) {
            for (let k = 0; k < 5; k++) {
                const a = -Math.PI / 2 + (k - 2) * 0.62, tw = 0.5 + 0.5 * Math.sin(st.t * 3.4 + k * 1.7);
                star4(ctx, hx + Math.cos(a) * hr * 1.05, hy + Math.sin(a) * hr * 0.95, 14 + 12 * tw, rgba('#ffe08a', 0.55 + 0.45 * tw));
            }
        } else if (st.mood <= 2) {
            const p = (st.t * 0.5) % 1, x = hx + hr * 0.62, y = hy - hr * 0.42 + p * 30;
            shape(ctx, rgba('#bfe9ff', 1 - p * 0.6), () => { ctx.moveTo(x, y - 22); ctx.quadraticCurveTo(x + 16, y + 4, x, y + 12); ctx.quadraticCurveTo(x - 16, y + 4, x, y - 22); }, 4);
        }
    }

    // =====================================================================
    //  Style 2: Royal 3D Gold & Ruby Zodiac Emblem (centered at HEAD[idx])
    // =====================================================================
    const EMB_SYM = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
    function drawRoyalEmblem(ctx, idx, st) {
        const [hx, hy, hr] = HEAD[idx];
        const cx = hx, cy = hy + 38, r = Math.max(hr * 1.15, 225);
        const tilt = (st.shake || 0) + Math.sin(st.t * 1.4 + idx) * 0.04;
        const pulse = st.talk != null ? (1 + clamp(st.talk) * 0.045) : (st.wave ? 1 + Math.sin(st.t * 4) * 0.025 : 1);

        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(tilt);
        ctx.scale(pulse, pulse);

        // Spinning sacred 16-petal lotus sun halo
        ctx.save();
        ctx.rotate(st.t * 0.35);
        for (let k = 0; k < 16; k++) {
            ctx.rotate(TAU / 16);
            ctx.fillStyle = k % 2 ? 'rgba(253,224,71,0.22)' : 'rgba(245,158,11,0.34)';
            ctx.beginPath(); ctx.moveTo(-24, -r * 0.94); ctx.lineTo(0, -r * 1.24); ctx.lineTo(24, -r * 0.94); ctx.closePath(); ctx.fill();
        }
        ctx.restore();

        // Heavy 3D brushed gold rim + jewel studs
        const goldRing = ctx.createLinearGradient(-r, -r, r, r);
        goldRing.addColorStop(0, '#fffbeb'); goldRing.addColorStop(0.35, '#fbbf24'); goldRing.addColorStop(0.7, '#b45309'); goldRing.addColorStop(1, '#fde047');
        ctx.fillStyle = goldRing; ctx.strokeStyle = '#78350f'; ctx.lineWidth = 7;
        ctx.beginPath(); ctx.arc(0, 0, r * 0.94, 0, TAU); ctx.fill(); ctx.stroke();

        // Ruby/Sapphire inner royal enamel dial
        const dial = ctx.createRadialGradient(-r * 0.25, -r * 0.3, 12, 0, 0, r * 0.8);
        dial.addColorStop(0, idx % 2 ? '#1e3a8a' : '#881337');
        dial.addColorStop(1, '#12081c');
        ctx.fillStyle = dial; ctx.strokeStyle = '#fde68a'; ctx.lineWidth = 5;
        ctx.beginPath(); ctx.arc(0, 0, r * 0.78, 0, TAU); ctx.fill(); ctx.stroke();

        // 8 Jewel studs around gold bezel
        for (let j = 0; j < 8; j++) {
            const a = j * TAU / 8;
            ctx.fillStyle = j % 2 ? '#ef4444' : '#38bdf8';
            ctx.strokeStyle = '#fffbeb'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.arc(Math.cos(a) * r * 0.86, Math.sin(a) * r * 0.86, 8, 0, TAU); ctx.fill(); ctx.stroke();
        }

        // Custom gold sculptural Zodiac motif per Rashi + gleaming Symbol
        ctx.strokeStyle = '#fde047'; ctx.fillStyle = '#fde047'; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.lineWidth = 10;
        if (idx === 0) { // Aries curving gold horns
            [-1, 1].forEach(s => { ctx.beginPath(); ctx.moveTo(0, 48); ctx.bezierCurveTo(s * 18, -32, s * 104, -90, s * 78, -28); ctx.stroke(); });
        } else if (idx === 1) { // Vrishabh crescent bull horns
            ctx.beginPath(); ctx.arc(0, -14, 68, 0.2, Math.PI - 0.2, true); ctx.stroke();
        } else if (idx === 4) { // Simha radiant sun crown
            for (let m = 0; m < 12; m++) { const a = m * TAU / 12; ctx.beginPath(); ctx.moveTo(Math.cos(a) * 68, Math.sin(a) * 68); ctx.lineTo(Math.cos(a) * 96, Math.sin(a) * 96); ctx.stroke(); }
        } else if (idx === 6) { // Tula golden justice beam
            ctx.beginPath(); ctx.moveTo(-76, -34); ctx.lineTo(76, -34); ctx.moveTo(0, -56); ctx.lineTo(0, 60); ctx.stroke();
        } else if (idx === 8) { // Dhanu cosmic bow & arrow
            ctx.beginPath(); ctx.arc(-18, 0, 74, -1.1, 1.1); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(-40, 0); ctx.lineTo(72, 0); ctx.lineTo(50, -18); ctx.moveTo(72, 0); ctx.lineTo(50, 18); ctx.stroke();
        }

        // Radiant embossed zodiac sign center
        ctx.save();
        ctx.shadowColor = 'rgba(253,224,71,0.8)'; ctx.shadowBlur = 18;
        ctx.fillStyle = goldRing;
        ctx.font = `900 ${Math.round(r * 0.62)}px "Segoe UI Symbol", sans-serif`;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(EMB_SYM[idx], 0, 8);
        ctx.restore();

        // Top royal crown crest
        ctx.fillStyle = '#fde047'; ctx.strokeStyle = '#78350f'; ctx.lineWidth = 4;
        ctx.beginPath();
        ctx.moveTo(-42, -r * 0.90); ctx.lineTo(-52, -r * 1.12); ctx.lineTo(-18, -r * 1.00);
        ctx.lineTo(0, -r * 1.18); ctx.lineTo(18, -r * 1.00); ctx.lineTo(52, -r * 1.12);
        ctx.lineTo(42, -r * 0.90); ctx.closePath(); ctx.fill(); ctx.stroke();
        ctx.restore();
    }

    function drawStyleBackdrop(ctx, idx, st) {
        const [hx, hy, hr] = HEAD[idx];
        if (ST_MODE === 1) { // Neon dual-ring glow aura
            ctx.save();
            ctx.strokeStyle = '#22d3ee'; ctx.lineWidth = 8; ctx.shadowColor = '#22d3ee'; ctx.shadowBlur = 22;
            ctx.beginPath(); ctx.arc(hx, hy + 45, hr * 1.24, 0, TAU); ctx.stroke();
            ctx.strokeStyle = '#f472b6'; ctx.lineWidth = 4; ctx.shadowColor = '#f472b6'; ctx.shadowBlur = 18;
            ctx.beginPath(); ctx.arc(hx, hy + 45, hr * 1.38, 0, TAU); ctx.stroke();
            ctx.restore();
        } else if (ST_MODE === 3) { // Soft pastel marshmallow halo + cloud
            ctx.save();
            ctx.fillStyle = 'rgba(255,228,242,0.22)';
            ctx.beginPath(); ctx.arc(hx, hy + 45, hr * 1.34, 0, TAU); ctx.fill();
            ctx.strokeStyle = 'rgba(255,255,255,0.65)'; ctx.lineWidth = 4; ctx.setLineDash([12, 10]);
            ctx.beginPath(); ctx.arc(hx, hy + 45, hr * 1.44, st.t * 0.4, st.t * 0.4 + TAU); ctx.stroke();
            ctx.restore();
        } else if (ST_MODE === 4) { // Vedic Prabhamandal arch + Blooming Lotus Pedestal
            ctx.save();
            const g = ctx.createRadialGradient(hx, hy + 20, 20, hx, hy + 20, hr * 1.5);
            g.addColorStop(0, 'rgba(253,224,71,0.48)'); g.addColorStop(1, 'rgba(251,146,60,0)');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(hx, hy + 20, hr * 1.5, 0, TAU); ctx.fill();
            ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 6;
            ctx.beginPath(); ctx.arc(hx, hy + 20, hr * 1.26, Math.PI * 0.85, Math.PI * 2.15); ctx.stroke();
            // Sacred Kamalasan lotus petals under feet (0, 0)
            [-2, -1, 0, 1, 2].forEach(k => {
                ctx.fillStyle = k % 2 ? '#fb7185' : '#f43f5e'; ctx.strokeStyle = '#fde047'; ctx.lineWidth = 3;
                ctx.beginPath(); ctx.ellipse(k * 42, 4, 34, 18, k * 0.18, 0, TAU); ctx.fill(); ctx.stroke();
            });
            ctx.restore();
        }
    }

    function drawStyleForeground(ctx, idx, st) {
        const [hx, hy, hr] = HEAD[idx];
        if (ST_MODE === 3) { // Floating pastel stars/hearts
            [-1, 1].forEach(s => star4(ctx, hx + s * hr * 1.15, hy - hr * 0.55 + Math.sin(st.t * 3 + s) * 10, 18, s < 0 ? '#f9a8d4' : '#a5f3fc'));
        } else if (ST_MODE === 4) { // Sacred saffron Chandan Tilak at forehead top
            ctx.save();
            ctx.fillStyle = '#f97316'; ctx.strokeStyle = '#fde047'; ctx.lineWidth = 2;
            ctx.beginPath(); ctx.roundRect(hx - 7, hy - hr * 0.58, 14, 30, 7); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#dc2626'; ctx.beginPath(); ctx.arc(hx, hy - hr * 0.44, 6, 0, TAU); ctx.fill();
            ctx.restore();
        }
    }

    /** Kirdaar banao: pair (x, feetY) par, poori lambai height px. */
    function draw(ctx, idx, x, feetY, height, st = {}) {
        const i = ((idx % 12) + 12) % 12;
        const fn = M[i];
        const s = height / 600, t = st.t || 0;
        const ph = i * 0.83;
        const full = { mood: 3, talk: null, ...st, t, ph, blink: ((t + ph) % 3.4) > 3.27 };
        const bob = Math.sin(t * 2.2 + ph) * 5 + (full.mood >= 5 ? Math.abs(Math.sin(t * 3.2)) * -8 : 0);
        const mode = ((Number(st.style) || 0) % STYLE_COUNT + STYLE_COUNT) % STYLE_COUNT;

        ctx.save();
        ctx.translate(x, feetY); ctx.scale(s, s);
        if (mode !== 2 && mode !== 4) {
            ctx.fillStyle = 'rgba(0,0,0,0.22)'; ctx.beginPath(); ctx.ellipse(0, 6, 150, 20, 0, 0, TAU); ctx.fill();
        }
        ctx.translate(0, bob);

        ST_MODE = mode;
        try {
            if (mode === 2) {
                drawRoyalEmblem(ctx, i, full);
            } else {
                drawStyleBackdrop(ctx, i, full);
                fn(ctx, full);
                drawStyleForeground(ctx, i, full);
            }
        } finally {
            ST_MODE = 0;
        }
        moodFx(ctx, i, full);
        ctx.restore();
    }

    return { draw, HEAD, COUNT: 12, STYLE_COUNT };
})();
</script>
