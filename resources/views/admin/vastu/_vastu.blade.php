{{--
    🏠 Vastu Video (it.style = 'vastu') — Animated Katha engine me apna alag renderer (customLayout).
    Har video ka apna "look" (it.look): blueprint | mandir | minimal | neon | mitti | royal — rang, frame, layout,
    particles sab alag. Har niyam: AI photoreal chitra (Ken Burns + crossfade), "नियम 2/5" patti, ghoomta
    disha-compass (it.items[j].dir), ✓ सही / ✗ गलत stamp (kind), upay = tick hoti checklist.
    Intro me ghar ka naksha line-by-line banta hai, overview me 8 dishaon wala bada compass.
--}}
<script>
// ---------- 🎨 6 look ----------
// layout: 'window' = chitra frame ke andar (pattern wala background) · 'full' = poori screen chitra
window.VastuLooks = {
    blueprint: { label: '📐 Blueprint Naksha', layout: 'window', bg: ['#071a33', '#0b2545', '#13315c'], panel: 'rgba(7,26,51,0.86)', ink: '#eaf6ff', sub: '#a9d6ff', accent: '#5ad1ff', accent2: '#ffd166', frame: 'dashed', particles: 'grid', nameY: 1150, cmp: [860, 470], stp: [210, 470], coverY: 1110 },
    mandir:    { label: '🛕 Sunehra Mandir',  layout: 'full',   bg: ['#1f0d03', '#3b1a06', '#6b3410'], panel: 'rgba(40,16,4,0.80)',  ink: '#fff3d6', sub: '#ffd98a', accent: '#f6c453', accent2: '#ff8a3d', frame: 'ornate', particles: 'dust', nameY: 380, cmp: [860, 1080], stp: [210, 1080], coverY: 520 },
    minimal:   { label: '🤍 Modern Minimal',  layout: 'window', bg: ['#fbf6ef', '#f3eadf', '#eaddcc'], panel: 'rgba(255,251,245,0.95)', ink: '#2b2118', sub: '#6b5a48', accent: '#c2562b', accent2: '#2f7d5b', frame: 'clean', particles: 'none', light: true, box: [110, 300, 860, 760], nameY: 1150, cmp: [230, 860], stp: [850, 860], coverY: 1150 },
    neon:      { label: '🌙 Raat ki Roshni',  layout: 'full',   bg: ['#03050c', '#070b1a', '#0d1430'], panel: 'rgba(6,10,22,0.78)',  ink: '#eafffb', sub: '#9ff5e2', accent: '#3ef0c8', accent2: '#ff4fa3', frame: 'glow', particles: 'orbs', nameY: 1110, cmp: [860, 420], stp: [210, 420], coverY: 1080 },
    mitti:     { label: '🏺 Terracotta Mitti', layout: 'window', bg: ['#4a2414', '#6b3420', '#8a4a2c'], panel: 'rgba(74,36,20,0.88)', ink: '#fff1e0', sub: '#ffd2a8', accent: '#e9a15b', accent2: '#9fd17a', frame: 'arch', particles: 'leaves', nameY: 1150, cmp: [860, 560], stp: [210, 560], coverY: 1110 },
    royal:     { label: '👑 Royal Maroon',    layout: 'full',   bg: ['#22040e', '#3d0a1a', '#5c1229'], panel: 'rgba(48,6,20,0.82)',  ink: '#fff0dc', sub: '#ffd9a0', accent: '#e8b64c', accent2: '#ffffff', frame: 'royal', particles: 'sparkle', nameY: 400, cmp: [220, 1060], stp: [860, 1060], coverY: 560 },
};

window.ToonVastuFactory = function (h) {
    const { K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, imgReady, subtitles, num } = h;
    const TAU = Math.PI * 2;

    const LOOKS = window.VastuLooks;
    const LOOK_KEYS = Object.keys(LOOKS);
    const look = it => LOOKS[it.look] || LOOKS.blueprint;

    // ---------- 🗣 Bhasha ----------
    const TXT = {
        hindi: {
            brand: 'वास्तु शास्त्र', rule: 'नियम', upay: 'आसान उपाय', do: 'सही', dont: 'गलत', comment: 'कमेंट करें',
            note: '* वास्तु मान्यताओं पर आधारित · परिणाम की गारंटी नहीं',
            dirs: { north: 'उत्तर', northeast: 'ईशान', east: 'पूर्व', southeast: 'आग्नेय', south: 'दक्षिण', southwest: 'नैऋत्य', west: 'पश्चिम', northwest: 'वायव्य', center: 'ब्रह्मस्थान' },
            short: { N: 'उ', E: 'पू', S: 'द', W: 'प' },
        },
        gujarati: {
            brand: 'વાસ્તુ શાસ્ત્ર', rule: 'નિયમ', upay: 'સરળ ઉપાય', do: 'સાચું', dont: 'ખોટું', comment: 'કમેન્ટ કરો',
            note: '* વાસ્તુ માન્યતાઓ પર આધારિત · પરિણામની ગેરંટી નથી',
            dirs: { north: 'ઉત્તર', northeast: 'ઈશાન', east: 'પૂર્વ', southeast: 'અગ્નિ', south: 'દક્ષિણ', southwest: 'નૈઋત્ય', west: 'પશ્ચિમ', northwest: 'વાયવ્ય', center: 'બ્રહ્મસ્થાન' },
            short: { N: 'ઉ', E: 'પૂ', S: 'દ', W: 'પ' },
        },
    };
    const T = it => TXT[it.lang] || TXT.hindi;
    // Compass: uttar upar, ghadi ki disha me
    const ANG = { north: 0, northeast: 45, east: 90, southeast: 135, south: 180, southwest: 225, west: 270, northwest: 315 };

    // ---------- Background + particles ----------
    function bgFill(ctx, it, t) {
        const L = look(it);
        const g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, L.bg[0]); g.addColorStop(0.55, L.bg[1]); g.addColorStop(1, L.bg[2]);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        if (L.particles === 'grid') {
            ctx.save();
            ctx.strokeStyle = rgba(L.accent, 0.10); ctx.lineWidth = 1;
            for (let x = 0; x <= W; x += 54) { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke(); }
            for (let y = 0; y <= H; y += 54) { ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke(); }
            ctx.strokeStyle = rgba(L.accent, 0.2); ctx.lineWidth = 2;
            for (let x = 0; x <= W; x += 270) { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke(); }
            // halki chalti scan-line
            const sy = (t * 160) % (H + 200) - 100;
            const sg = ctx.createLinearGradient(0, sy - 80, 0, sy + 80);
            sg.addColorStop(0, rgba(L.accent, 0)); sg.addColorStop(0.5, rgba(L.accent, 0.10)); sg.addColorStop(1, rgba(L.accent, 0));
            ctx.fillStyle = sg; ctx.fillRect(0, sy - 80, W, 160);
            ctx.restore();
        } else if (L.light) {
            ctx.save();
            ctx.fillStyle = rgba(L.accent, 0.07);
            ctx.beginPath(); ctx.arc(W + 60, 180, 420, 0, TAU); ctx.fill();
            ctx.fillStyle = rgba(L.accent2, 0.06);
            ctx.beginPath(); ctx.arc(-80, H - 260, 460, 0, TAU); ctx.fill();
            ctx.restore();
        } else if (L.frame === 'arch') {
            ctx.save();
            ctx.fillStyle = 'rgba(255,220,180,0.05)';
            for (let i = 0; i < 9; i++) { ctx.beginPath(); ctx.arc(540, H + 300, 400 + i * 140, Math.PI, TAU); ctx.lineWidth = 40; ctx.strokeStyle = 'rgba(255,210,170,0.035)'; ctx.stroke(); }
            ctx.restore();
        }
    }

    function particles(ctx, it, t) {
        const L = look(it);
        if (['none', 'grid'].includes(L.particles)) return;
        ctx.save();
        for (let i = 0; i < 26; i++) {
            const sx = ((i * 197 + 43) % 1000) / 1000, sy = ((i * 313 + 71) % 1000) / 1000, sp = 22 + (i % 5) * 11;
            const x = sx * W + Math.sin(t * 0.7 + i) * 24;
            const y = ((sy * H - t * sp) % H + H) % H;
            const tw = 0.5 + 0.5 * Math.sin(t * 2.3 + i);
            if (L.particles === 'dust') { glowDisc(ctx, x, y, 7 + (i % 3) * 3, L.accent, 0.55 * tw); }
            else if (L.particles === 'orbs') { glowDisc(ctx, x, y, 10 + (i % 4) * 5, i % 2 ? L.accent : L.accent2, 0.35 * tw); }
            else if (L.particles === 'sparkle') {
                ctx.globalAlpha = 0.75 * tw; ctx.fillStyle = L.accent;
                ctx.save(); ctx.translate(x, y); ctx.rotate(t + i);
                ctx.beginPath(); for (let k = 0; k < 8; k++) { const r = k % 2 ? 3 : 11; ctx.lineTo(Math.cos(k * Math.PI / 4) * r, Math.sin(k * Math.PI / 4) * r); } ctx.fill();
                ctx.restore();
            } else if (L.particles === 'leaves') {
                ctx.globalAlpha = 0.55; ctx.fillStyle = i % 2 ? L.accent2 : L.accent;
                ctx.save(); ctx.translate(x, H - y); ctx.rotate(Math.sin(t + i) * 1.2);
                ctx.beginPath(); ctx.ellipse(0, 0, 14, 6, 0, 0, TAU); ctx.fill();
                ctx.restore();
            }
        }
        ctx.restore();
    }

    // ---------- 🖼 Chitra: Ken Burns + crossfade ----------
    function camDraw(ctx, img, camera, p, x, y, w, h) {
        let s = 1.05, dx = 0, dy = 0;
        if (camera === 'zoom_out') { s = lerp(1.16, 1.03, p); dy = lerp(-10, 6, p); }
        else if (camera === 'pan_left') { s = 1.14; dx = lerp(40, -40, p); }
        else if (camera === 'pan_right') { s = 1.14; dx = lerp(-40, 40, p); }
        else { s = lerp(1.03, 1.16, p); dy = lerp(8, -12, p); }
        const base = Math.max(w / img.naturalWidth, h / img.naturalHeight) * s;
        const dw = img.naturalWidth * base, dh = img.naturalHeight * base;
        ctx.drawImage(img, x + (w - dw) / 2 + dx, y + (h - dh) / 2 + dy, dw, dh);
    }
    /** Chitra kis jagah (layout ke hisaab se) + uska frame. */
    function box(it) {
        const L = look(it);
        if (L.layout === 'full') return { x: 0, y: 0, w: W, h: H };
        const [x, y, w, hh] = L.box || [70, 330, W - 140, 860];
        return { x, y, w, h: hh };
    }
    function framePath(ctx, L, b) {
        ctx.beginPath();
        if (L.frame === 'arch') {
            const r = b.w / 2;
            ctx.moveTo(b.x, b.y + b.h); ctx.lineTo(b.x, b.y + r * 0.62);
            ctx.ellipse(b.x + r, b.y + r * 0.62, r, r * 0.62, 0, Math.PI, TAU);
            ctx.lineTo(b.x + b.w, b.y + b.h); ctx.closePath();
        } else {
            ctx.roundRect(b.x, b.y, b.w, b.h, L.frame === 'clean' ? 44 : 18);
        }
    }
    function scene(ctx, it, img, prevImg, camera, local, dur) {
        const L = look(it), b = box(it);
        const p = easeInOut(clamp(local / Math.max(2, dur)));
        ctx.save();
        if (L.layout === 'window') {
            if (L.frame === 'clean') { ctx.shadowColor = 'rgba(60,40,20,0.28)'; ctx.shadowBlur = 50; ctx.shadowOffsetY = 18; ctx.fillStyle = '#fff'; framePath(ctx, L, b); ctx.fill(); ctx.shadowColor = 'transparent'; }
            framePath(ctx, L, b); ctx.clip();
            ctx.fillStyle = L.bg[1]; ctx.fillRect(b.x, b.y, b.w, b.h);
        }
        const fadeIn = clamp(local / 0.55);
        if (prevImg && prevImg !== img && imgReady(prevImg) && fadeIn < 1) camDraw(ctx, prevImg, camera, 1, b.x, b.y, b.w, b.h);
        if (imgReady(img)) { ctx.globalAlpha = prevImg && prevImg !== img ? fadeIn : 1; camDraw(ctx, img, camera, p, b.x, b.y, b.w, b.h); ctx.globalAlpha = 1; }
        ctx.restore();

        if (L.layout === 'full') {
            // Upar-neeche andhera — text padhne layak
            const g = ctx.createLinearGradient(0, 0, 0, H);
            g.addColorStop(0, 'rgba(0,0,0,0.55)'); g.addColorStop(0.22, 'rgba(0,0,0,0.05)');
            g.addColorStop(0.55, 'rgba(0,0,0,0.12)'); g.addColorStop(1, 'rgba(0,0,0,0.85)');
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            if (L.frame === 'ornate' || L.frame === 'royal') {
                ctx.save();
                ctx.strokeStyle = rgba(L.accent, 0.9); ctx.lineWidth = 5;
                ctx.strokeRect(34, 34, W - 68, H - 68);
                ctx.strokeStyle = rgba(L.accent, 0.45); ctx.lineWidth = 2;
                ctx.strokeRect(50, 50, W - 100, H - 100);
                [[34, 34], [W - 34, 34], [34, H - 34], [W - 34, H - 34]].forEach(([cx, cy]) => {
                    ctx.fillStyle = L.accent; ctx.beginPath();
                    for (let k = 0; k < 8; k++) { const r = k % 2 ? 9 : 24; ctx.lineTo(cx + Math.cos(k * Math.PI / 4) * r, cy + Math.sin(k * Math.PI / 4) * r); }
                    ctx.fill();
                });
                ctx.restore();
            } else if (L.frame === 'glow') {
                ctx.save();
                ctx.shadowColor = L.accent; ctx.shadowBlur = 30;
                ctx.strokeStyle = rgba(L.accent, 0.8); ctx.lineWidth = 3;
                ctx.beginPath(); ctx.roundRect(40, 40, W - 80, H - 80, 40); ctx.stroke();
                ctx.restore();
            }
        } else {
            ctx.save();
            framePath(ctx, L, b);
            if (L.frame === 'dashed') { ctx.setLineDash([22, 14]); ctx.strokeStyle = rgba(L.accent, 0.95); ctx.lineWidth = 4; ctx.stroke(); ctx.setLineDash([]); cornerTicks(ctx, L, b); }
            else if (L.frame === 'arch') { ctx.strokeStyle = L.accent; ctx.lineWidth = 8; ctx.stroke(); ctx.strokeStyle = rgba(L.accent2, 0.6); ctx.lineWidth = 2; ctx.stroke(); }
            else { ctx.strokeStyle = rgba(L.accent, 0.25); ctx.lineWidth = 2; ctx.stroke(); }
            ctx.restore();
        }
    }
    function cornerTicks(ctx, L, b) {
        ctx.strokeStyle = L.accent2; ctx.lineWidth = 6;
        [[b.x, b.y, 1, 1], [b.x + b.w, b.y, -1, 1], [b.x, b.y + b.h, 1, -1], [b.x + b.w, b.y + b.h, -1, -1]].forEach(([x, y, sx, sy]) => {
            ctx.beginPath(); ctx.moveTo(x + sx * 60, y); ctx.lineTo(x, y); ctx.lineTo(x, y + sy * 60); ctx.stroke();
        });
    }

    // ---------- 🧭 Compass ----------
    function compass(ctx, it, cx, cy, r, dir, a, t) {
        if (a <= 0.01) return;
        const L = look(it), tx = T(it);
        ctx.save();
        ctx.globalAlpha *= clamp(a);
        ctx.translate(cx, cy); ctx.scale(easeBack(a), easeBack(a));
        ctx.fillStyle = L.light ? 'rgba(255,255,255,0.94)' : rgba('#000000', 0.62);
        ctx.strokeStyle = L.accent; ctx.lineWidth = 5;
        ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.fill(); ctx.stroke();
        // ticks
        for (let k = 0; k < 32; k++) {
            const an = k * TAU / 32, long = k % 4 === 0;
            ctx.strokeStyle = rgba(L.light ? '#2b2118' : '#ffffff', long ? 0.8 : 0.35); ctx.lineWidth = long ? 3 : 1.5;
            ctx.beginPath(); ctx.moveTo(Math.sin(an) * (r - 8), -Math.cos(an) * (r - 8)); ctx.lineTo(Math.sin(an) * (r - (long ? 24 : 16)), -Math.cos(an) * (r - (long ? 24 : 16))); ctx.stroke();
        }
        // highlighted disha ka hissa
        const target = ANG[dir];
        if (target !== undefined) {
            const s0 = (target - 22.5 - 90) * Math.PI / 180, s1 = (target + 22.5 - 90) * Math.PI / 180;
            ctx.fillStyle = rgba(L.accent2, 0.35 + 0.15 * Math.sin(t * 4));
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.arc(0, 0, r - 26, s0, s1); ctx.closePath(); ctx.fill();
        }
        // N E S W
        ctx.fillStyle = L.light ? L.ink : '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = K.font(Math.round(r * 0.22));
        [['N', 0], ['E', 90], ['S', 180], ['W', 270]].forEach(([k, an]) => {
            const rad = an * Math.PI / 180;
            ctx.fillStyle = k === 'N' ? L.accent2 : (L.light ? L.ink : '#ffffff');
            ctx.fillText(tx.short[k], Math.sin(rad) * (r * 0.62), -Math.cos(rad) * (r * 0.62) + 2);
        });
        // sui: pehle ghoomti, phir disha par tik jaati (halki thirkan)
        const settle = easeOut(clamp((a - 0.25) / 0.75));
        const ang = target === undefined ? t * 40 : lerp(target + 300, target, settle) + Math.sin(t * 6) * (1 - settle) * 8;
        ctx.rotate(ang * Math.PI / 180);
        ctx.fillStyle = L.accent2;
        ctx.beginPath(); ctx.moveTo(0, -r * 0.78); ctx.lineTo(r * 0.11, 0); ctx.lineTo(-r * 0.11, 0); ctx.closePath(); ctx.fill();
        ctx.fillStyle = L.light ? '#9b8d7c' : '#cfd6e6';
        ctx.beginPath(); ctx.moveTo(0, r * 0.62); ctx.lineTo(r * 0.09, 0); ctx.lineTo(-r * 0.09, 0); ctx.closePath(); ctx.fill();
        ctx.rotate(-ang * Math.PI / 180);
        ctx.fillStyle = L.accent; ctx.beginPath(); ctx.arc(0, 0, r * 0.08, 0, TAU); ctx.fill();
        ctx.restore();
    }

    // ---------- ✓ / ✗ stamp ----------
    function stamp(ctx, it, kind, cx, cy, local) {
        const p = clamp((local - 0.9) / 0.35);
        if (p <= 0) return;
        const ok = kind !== 'dont', col = ok ? '#22b45a' : '#e5383b', tx = T(it);
        const s = lerp(1.9, 1, easeOut(p));
        ctx.save();
        ctx.globalAlpha *= clamp(p * 1.6);
        ctx.translate(cx, cy); ctx.rotate(-0.2); ctx.scale(s, s);
        ctx.fillStyle = rgba(col, 0.92);
        ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 6;
        ctx.beginPath(); ctx.arc(0, 0, 92, 0, TAU); ctx.fill(); ctx.stroke();
        ctx.strokeStyle = 'rgba(255,255,255,0.6)'; ctx.lineWidth = 2;
        ctx.beginPath(); ctx.arc(0, 0, 78, 0, TAU); ctx.stroke();
        ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = K.font(70); ctx.fillText(ok ? '✓' : '✗', 0, -16);
        K.fitOneLine(ctx, ok ? tx.do : tx.dont, 130, 34, 20); ctx.fillText(ok ? tx.do : tx.dont, 0, 44);
        ctx.restore();
    }

    // ---------- Text panels ----------
    function panel(ctx, it, x, y, w, h, a, { accentBar = true } = {}) {
        const L = look(it);
        ctx.save();
        ctx.globalAlpha *= a;
        if (L.frame === 'clean') { ctx.shadowColor = 'rgba(60,40,20,0.22)'; ctx.shadowBlur = 36; ctx.shadowOffsetY = 12; }
        if (L.frame === 'glow') { ctx.shadowColor = L.accent; ctx.shadowBlur = 24; }
        ctx.fillStyle = L.panel;
        ctx.beginPath(); ctx.roundRect(x, y, w, h, L.frame === 'clean' ? 36 : 24); ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = rgba(L.accent, L.light ? 0.35 : 0.85); ctx.lineWidth = L.frame === 'royal' || L.frame === 'ornate' ? 4 : 3;
        ctx.stroke();
        if (accentBar) { ctx.fillStyle = L.accent; ctx.beginPath(); ctx.roundRect(x + 26, y + h - 10, Math.min(180, w * 0.3), 6, 3); ctx.fill(); }
        ctx.restore();
    }
    function ruleBadge(ctx, it, j, local) {
        const L = look(it), tx = T(it), item = it.items[j];
        const a = easeOut((local - 0.05) / 0.35);
        if (a <= 0.01) return;
        const total = it.items.filter(x => x.type !== 'upay').length;
        const label = item.type === 'upay' ? '✨ ' + tx.upay : `${tx.rule} ${num(j + 1, it.lang)} / ${num(total, it.lang)}`;
        pill(ctx, label, 540, Y.tag + 20, { bg: L.accent, fg: L.light ? '#ffffff' : '#141414', size: 36, scale: easeBack(a), padX: 34 });
    }
    function brand(ctx, it) {
        const L = look(it);
        pill(ctx, '🏠 ' + T(it).brand, 540, Y.tag + 20, { bg: L.light ? 'rgba(255,255,255,0.92)' : 'rgba(0,0,0,0.5)', fg: L.light ? L.accent : L.sub, border: rgba(L.accent, 0.8), size: 30 });
    }
    function note(ctx, it) {
        const L = look(it);
        ctx.save();
        ctx.globalAlpha = 0.75; ctx.fillStyle = L.light ? L.sub : '#f1e9dc'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, T(it).note, W - 140, 24, 16, 'normal');
        ctx.fillText(T(it).note, 540, Y.note);
        ctx.restore();
    }

    // ---------- 🏠 Ghar ka naksha (intro) ----------
    function houseSketch(ctx, it, cx, cy, s, p) {
        const L = look(it);
        const pts = [[-1, 0.2], [-1, 1], [1, 1], [1, 0.2], [0, -0.75], [-1, 0.2], [1, 0.2]];
        const door = [[-0.22, 1], [-0.22, 0.48], [0.22, 0.48], [0.22, 1]];
        const win = [[0.45, 0.4], [0.8, 0.4], [0.8, 0.7], [0.45, 0.7], [0.45, 0.4]];
        const win2 = win.map(([x, y]) => [-x, y]);
        const all = [pts, door, win, win2];
        const lens = all.map(path => path.slice(1).reduce((a, q, i) => a + Math.hypot(q[0] - path[i][0], q[1] - path[i][1]), 0));
        const total = lens.reduce((a, b) => a + b, 0);
        let budget = p * total;
        ctx.save();
        ctx.translate(cx, cy);
        ctx.strokeStyle = L.accent; ctx.lineWidth = 9; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.shadowColor = L.accent; ctx.shadowBlur = L.light ? 0 : 22;
        all.forEach(path => {
            if (budget <= 0) return;
            ctx.beginPath(); ctx.moveTo(path[0][0] * s, path[0][1] * s);
            for (let i = 1; i < path.length && budget > 0; i++) {
                const [x0, y0] = path[i - 1], [x1, y1] = path[i];
                const seg = Math.hypot(x1 - x0, y1 - y0), f = Math.min(1, budget / seg);
                ctx.lineTo(lerp(x0, x1, f) * s, lerp(y0, y1, f) * s);
                budget -= seg;
            }
            ctx.stroke();
        });
        if (p >= 1) glowDisc(ctx, 0, 0.05 * s, s * 0.6, L.accent2, 0.25);
        ctx.restore();
    }

    function hookCard(ctx, it, text, y, a) {
        if (a <= 0.01 || !K.str(text).trim()) return;
        const L = look(it);
        ctx.save();
        ctx.translate(540, y); ctx.scale(easeBack(a), easeBack(a)); ctx.translate(-540, -y);
        panel(ctx, it, 80, y - 150, W - 160, 300, clamp(a * 1.5));
        textBox(ctx, text, 540, y, W - 240, 250, 70, L.ink, { minSize: 36 });
        ctx.restore();
    }

    function subs(ctx, it, o, y) {
        if (o.subs) subtitles(ctx, o.segText, o.local, o.dur, o.highlights || [], { y: y ?? Y.sub, box: true });
    }

    // =====================================================================
    return {
        customLayout: true,
        LOOKS, LOOK_KEYS,
        bg(ctx, it, t) { bgFill(ctx, it, t); },

        intro(ctx, it, o) {
            const { local, dur, t } = o, L = look(it);
            scene(ctx, it, it._imgEl, null, 'zoom_in', local, dur);
            if (L.layout === 'full') { ctx.fillStyle = 'rgba(0,0,0,0.35)'; ctx.fillRect(0, 0, W, H); }
            particles(ctx, it, t);
            houseSketch(ctx, it, 540, 640, 230, easeInOut(clamp(local / 1.6)));
            hookCard(ctx, it, K.str(it.question_hook).trim() || it.title, 1060, easeOut((local - 0.9) / 0.5));
            brand(ctx, it); subs(ctx, it, o); note(ctx, it);
        },

        overview(ctx, it, o) {
            const { local, dur, t } = o, L = look(it), tx = T(it);
            const img = (it.items[0] && it.items[0]._imgEl) || it._imgEl;
            scene(ctx, it, img, it._imgEl, 'zoom_out', local, dur);
            ctx.fillStyle = L.light ? 'rgba(251,246,239,0.55)' : 'rgba(0,0,0,0.45)'; ctx.fillRect(0, 0, W, H);
            particles(ctx, it, t);
            const src = K.str(it.source).trim();
            if (src) pill(ctx, src, 540, 330, { bg: L.panel, fg: L.ink, border: L.accent, size: 44, padX: 44, scale: easeBack(local / 0.45) });
            // Bada compass + 8 dishaon ke naam ek-ek karke
            compass(ctx, it, 540, 800, 250, null, easeOut(local / 0.6), t);
            Object.keys(ANG).forEach((d, k) => {
                const a = easeOut((local - 0.5 - k * 0.12) / 0.3);
                if (a <= 0) return;
                const rad = ANG[d] * Math.PI / 180, R = 345;
                pill(ctx, tx.dirs[d], 540 + Math.sin(rad) * R, 800 - Math.cos(rad) * R, { bg: L.accent, fg: L.light ? '#fff' : '#141414', size: 28, padX: 18, scale: easeBack(a) });
            });
            brand(ctx, it); subs(ctx, it, o); note(ctx, it);
        },

        item(ctx, it, o) {
            const { j, local, dur, t } = o, L = look(it), item = it.items[j], tx = T(it);
            const prev = j === 0 ? it._imgEl : ((it.items[j - 1] && it.items[j - 1]._imgEl) || it._imgEl);
            const img = item._imgEl || prev;
            scene(ctx, it, img, prev, item.camera || 'zoom_in', local, dur);
            particles(ctx, it, t);
            ruleBadge(ctx, it, j, local);

            if (item.type === 'upay') {
                // ✨ Upay: checklist, har kadam par tick
                const pts = (item.points || []).slice(0, 3);
                const top = L.layout === 'window' ? 760 : 700;
                const hBox = 170 + pts.length * 110;
                const a = easeOut((local - 0.2) / 0.4);
                panel(ctx, it, 90, top - 40, W - 180, hBox, a);
                if (a > 0.01) {
                    ctx.save(); ctx.globalAlpha *= a;
                    textBox(ctx, item.name, 540, top + 40, W - 260, 90, 52, L.accent, { minSize: 30 });
                    pts.forEach((p, k) => {
                        const pa = easeOut((local - 0.7 - k * 0.55) / 0.35);
                        if (pa <= 0) return;
                        const py = top + 150 + k * 110;
                        ctx.save(); ctx.globalAlpha *= pa;
                        ctx.fillStyle = '#22b45a'; ctx.beginPath(); ctx.arc(170, py, 30, 0, TAU); ctx.fill();
                        ctx.fillStyle = '#fff'; ctx.font = K.font(36); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('✓', 170, py + 2);
                        textBox(ctx, p, 580, py, W - 440, 96, 40, L.ink, { minSize: 24, align: 'center' });
                        ctx.restore();
                    });
                    ctx.restore();
                }
            } else {
                // Niyam ka naam — window me chitra ke neeche, full me upar
                const a = easeOut((local - 0.15) / 0.4);
                const ny = L.nameY;
                if (a > 0.01 && !item.hide_badge) {
                    ctx.save(); ctx.translate(0, (1 - a) * 30);
                    panel(ctx, it, 90, ny - 85, W - 180, 170, a);
                    ctx.globalAlpha *= a;
                    textBox(ctx, item.name, 540, ny, W - 260, 140, 62, L.ink, { minSize: 32 });
                    ctx.restore();
                }
                const hasDir = item.dir && item.dir !== 'none';
                const [cx, cy] = L.cmp, [sx, sy] = L.stp;
                if (hasDir) {
                    compass(ctx, it, cx, cy, 120, item.dir, easeOut((local - 0.35) / 0.6), t);
                    const da = easeOut((local - 0.9) / 0.3);
                    if (da > 0 && tx.dirs[item.dir]) pill(ctx, tx.dirs[item.dir], cx, cy + 160, { bg: L.accent2, fg: L.light ? '#fff' : '#141414', size: 32, padX: 22, scale: easeBack(da) });
                }
                stamp(ctx, it, item.kind, hasDir ? sx : cx, hasDir ? sy : cy, local);
            }
            subs(ctx, it, o); note(ctx, it);
        },

        outro(ctx, it, o) {
            const { local, dur, t } = o, L = look(it), tx = T(it);
            const last = it.items[it.items.length - 1] || {};
            scene(ctx, it, it._imgEl || last._imgEl, last._imgEl || null, 'zoom_out', local, dur);
            ctx.fillStyle = L.light ? 'rgba(251,246,239,0.5)' : 'rgba(0,0,0,0.4)'; ctx.fillRect(0, 0, W, H);
            particles(ctx, it, t);
            houseSketch(ctx, it, 540, 470, 150, 1);
            hookCard(ctx, it, K.str(it.moral).trim() || it.title, 860, easeOut((local - 0.1) / 0.5));
            const q = K.str(it.question).trim();
            if (q) pill(ctx, q + ' 👇', 540, 1150, { bg: L.accent2, fg: L.light ? '#fff' : '#141414', size: 38, padX: 34, scale: easeBack((local - 0.8) / 0.45) });
            pill(ctx, '💬 ' + tx.comment, 540, 1250, { bg: 'rgba(0,0,0,0.55)', fg: '#ffffff', border: L.accent, size: 32, scale: easeBack((local - 1.2) / 0.45) });
            brand(ctx, it); subs(ctx, it, o); note(ctx, it);
        },

        cover(ctx, it) {
            const L = look(it);
            scene(ctx, it, it._imgEl || (it.items[0] && it.items[0]._imgEl), null, 'zoom_in', 2, 6);
            if (L.layout === 'full') { ctx.fillStyle = 'rgba(0,0,0,0.25)'; ctx.fillRect(0, 0, W, H); }
            brand(ctx, it);
            const by = L.coverY;
            panel(ctx, it, 70, by - 170, W - 140, 340, 1);
            textBox(ctx, it.title, 540, by - 50, W - 200, 160, 104, L.accent, { minSize: 50 });
            textBox(ctx, it.subtitle, 540, by + 85, W - 200, 80, 56, L.ink, { minSize: 30 });
            const first = it.items.find(x => x.dir && x.dir !== 'none');
            compass(ctx, it, L.cmp[0], L.cmp[1], 115, first ? first.dir : 'north', 1, 1.2);
            const hook = K.str(it.hook).trim();
            if (hook) pill(ctx, hook + ' 👇', 540, by + 240, { bg: L.accent2, fg: L.light ? '#fff' : '#141414', size: 42, padX: 36 });
        },
    };
};
</script>
