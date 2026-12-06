{{--
    📖 Bhakti Kahani — Animated Katha ka ek style (it.style = 'kahani'): ek kaalpanik baal bhakt (baalak / baalika)
    ki apni kahani, har item = ek drishya (item.scene):
        walk    — jungle ki pagdandi par chalta        temple  — van ke chhote sthaan par phool chadhata
        river   — nadi kinare chattan par dhyaan       monkeys — bandaron ko kela khilata
        night   — taaron ke neeche diya                village — gaon ke ghar / mandir ke beech
        sunrise — ugte suraj ko haath jodta             pray    — sthaan ke saamne prarthana
    Sab kuch canvas par code se (koi tasveer nahi); background ReelParallax ki 3 parten (gehraai).
    Toon engine isse STYLES.kahani banata hai: ToonKahaniFactory(helpers) → { bg, intro, overview, item, outro, cover }.
    Subtitle (Y.sub) aur tag / soochna toon engine khud likhta hai — yahan ka text ReelSafe ZONE ke andar.
--}}
<script>
window.ToonKahaniFactory = function (h) {
    const { K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme } = h;
    const TAU = Math.PI * 2, GY = 1240;                        // GY = zameen (paon yahan)
    const PX = () => window.ReelParallax;
    const mix = (a, b, k) => (PX() ? PX().mix(a, b, k) : a);
    function rng(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    const DOTS = (() => { const r = rng(4242); return Array.from({ length: 70 }, () => ({ x: r(), y: r(), s: r(), p: r() * TAU, v: 0.4 + r() })); })();

    const SKY = {
        day:     ['#f8dca6', '#c3dfc4', '#76a483'],
        sunset:  ['#3b2a5c', '#e2735a', '#ffc46b'],
        night:   ['#060b22', '#14204b', '#2b2c5c'],
        sunrise: ['#1d1846', '#a14d78', '#f8b36a'],
    };
    const SCENE_SKY = { walk: 'day', temple: 'day', monkeys: 'day', village: 'day', pray: 'day', river: 'sunset', night: 'night', sunrise: 'sunrise' };
    /** Is waqt kaun sa drishya: intro/overview = jungle, outro = suryoday, cover = sthaan. */
    function sceneOf(it, o) {
        if (o && o.item) return o.item.scene || 'walk';
        if (o && typeof o.j === 'number') return o.j < 0 ? 'walk' : 'sunrise';
        return 'sunrise';   // cover: gehra suryoday — safed sheershak saaf padhe
    }

    // =====================================================================
    //  👦 Baal bhakt (paon = (x, y); s = scale ~ 1 → 430 px oonchai)
    //  pose: walk | stand | wave | offer | pray | sit | feed      k = pose ki pragati (0→1)
    // =====================================================================
    function child(ctx, x, y, s, pose, t, { girl = false, face = 1, k = 1 } = {}) {
        const skin = '#c98a5a', hair = '#1d1411', saf = '#e8781e', safD = '#c25a12', cloth = '#f3ead6';
        const walk = pose === 'walk', sit = pose === 'sit';
        const bob = walk ? Math.abs(Math.sin(t * 8)) * -6 : Math.sin(t * 2) * 2;
        ctx.save();
        ctx.translate(x, y + bob); ctx.scale(s * face, s);

        // Parchhai
        ctx.fillStyle = 'rgba(0,0,0,0.22)'; ctx.beginPath(); ctx.ellipse(0, 4 - bob / s, sit ? 120 : 70, 14, 0, 0, TAU); ctx.fill();

        const limb = (x1, y1, ang, len, w, col) => {
            ctx.save(); ctx.translate(x1, y1); ctx.rotate(ang);
            ctx.strokeStyle = col; ctx.lineWidth = w; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, len); ctx.stroke();
            ctx.restore();
        };
        const lift = sit ? 140 : 0;                                   // baithne par sharir neeche
        // ---- Paon ----
        if (sit) {
            ctx.fillStyle = girl ? '#d9467a' : cloth;
            ctx.beginPath(); ctx.ellipse(0, -28, 100, 32, 0, 0, TAU); ctx.fill();
            ctx.fillStyle = '#b97a4e';
            ctx.beginPath(); ctx.ellipse(-56, -18, 22, 11, 0, 0, TAU); ctx.ellipse(56, -18, 22, 11, 0, 0, TAU); ctx.fill();
        } else {
            const sw = walk ? Math.sin(t * 8) * 0.38 : 0;
            [[-14, sw], [14, -sw]].forEach(([hx, a]) => {
                ctx.save(); ctx.translate(hx, -165); ctx.rotate(a);
                ctx.strokeStyle = girl ? '#b97a4e' : cloth; ctx.lineWidth = 26; ctx.lineCap = 'round';
                ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, 150); ctx.stroke();
                ctx.fillStyle = '#9a6038'; ctx.beginPath(); ctx.ellipse(8, 158, 20, 9, 0, 0, TAU); ctx.fill();
                ctx.restore();
            });
        }
        ctx.translate(0, lift);
        // ---- Kapde ----
        if (girl) {
            ctx.fillStyle = '#d9467a';                                 // ghaghra
            ctx.beginPath(); ctx.moveTo(-40, -230); ctx.lineTo(40, -230); ctx.lineTo(sit ? 70 : 78, sit ? -175 : -120); ctx.lineTo(sit ? -70 : -78, sit ? -175 : -120); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#ffd36b'; ctx.fillRect(-76, (sit ? -182 : -128), 152, 8);
        } else {
            ctx.fillStyle = cloth;                                      // dhoti
            ctx.beginPath(); ctx.moveTo(-46, -205); ctx.lineTo(46, -205); ctx.lineTo(40, -150); ctx.lineTo(-40, -150); ctx.closePath(); ctx.fill();
        }
        ctx.fillStyle = girl ? '#f59e0b' : saf;                          // kurta / choli
        ctx.beginPath(); ctx.moveTo(-48, -205); ctx.quadraticCurveTo(-56, -262, -40, -300); ctx.quadraticCurveTo(0, -318, 40, -300); ctx.quadraticCurveTo(56, -262, 48, -205); ctx.closePath(); ctx.fill();
        ctx.fillStyle = girl ? '#be185d' : safD;                         // dupatta / shawl
        ctx.beginPath(); ctx.moveTo(-40, -300); ctx.lineTo(50, -208); ctx.lineTo(30, -202); ctx.lineTo(-46, -278); ctx.closePath(); ctx.fill();

        // ---- Haath ----
        const SH = [[-38, -290], [38, -290]];
        let back = 0.15, front = -0.15;
        if (walk) { back = Math.sin(t * 8) * 0.45; front = -Math.sin(t * 8) * 0.45; }
        if (pose === 'wave') front = -2.6 + Math.sin(t * 9) * 0.35;
        if (pose === 'offer') front = lerp(-0.15, -2.0, easeInOut(k));
        if (pose === 'feed') front = lerp(-0.15, -1.45, easeInOut(k));
        if (pose === 'pray' || sit) {
            // Haath jode (namaste) / baithkar dhyaan mudra
            ctx.strokeStyle = skin; ctx.lineWidth = 17; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            if (sit) {
                ctx.beginPath(); ctx.moveTo(-38, -290); ctx.quadraticCurveTo(-74, -236, -50, -194); ctx.moveTo(38, -290); ctx.quadraticCurveTo(74, -236, 50, -194); ctx.stroke();
            } else {
                ctx.beginPath(); ctx.moveTo(-38, -290); ctx.lineTo(-20, -232); ctx.lineTo(0, -262); ctx.moveTo(38, -290); ctx.lineTo(20, -232); ctx.lineTo(0, -262); ctx.stroke();
                ctx.fillStyle = skin; ctx.beginPath(); ctx.ellipse(0, -268, 9, 20, 0, 0, TAU); ctx.fill();
            }
        } else {
            limb(SH[0][0], SH[0][1], back, 92, 17, skin);
            limb(SH[1][0], SH[1][1], front, 92, 17, skin);
        }
        // Haath me cheez (feed = kela, offer = genda) — o.hold se bahar se bhi
        if (pose === 'feed' && k > 0.6) {
            const hx = SH[1][0] - Math.sin(front) * 96, hy = SH[1][1] + Math.cos(front) * 96;
            ctx.save(); ctx.translate(hx, hy); ctx.rotate(-0.5);
            ctx.fillStyle = '#facc15'; ctx.beginPath(); ctx.ellipse(18, 0, 30, 10, 0.3, 0, TAU); ctx.fill();
            ctx.restore();
        }

        // ---- Sir ----
        ctx.fillStyle = skin; ctx.fillRect(-11, -314, 22, 22);
        ctx.save(); ctx.translate(0, -345);
        ctx.rotate(pose === 'pray' || sit ? 0.06 : Math.sin(t * 1.6) * 0.04);
        ctx.fillStyle = hair;
        if (girl) {
            ctx.beginPath(); ctx.arc(0, -4, 48, Math.PI, TAU); ctx.fill();
            ctx.beginPath(); ctx.arc(-34, 22, 16, 0, TAU); ctx.fill();          // choti ka hissa
            ctx.save(); ctx.translate(-40, 30); ctx.rotate(0.15 + Math.sin(t * 2) * 0.05);
            for (let i = 0; i < 4; i++) { ctx.beginPath(); ctx.ellipse(0, i * 26, 12, 15, 0, 0, TAU); ctx.fill(); }
            ctx.fillStyle = '#ff6b9d'; ctx.beginPath(); ctx.arc(0, 108, 9, 0, TAU); ctx.fill();
            ctx.restore();
        } else {
            [[-38, -15, 20], [-24, -43, 22], [4, -51, 22], [30, -39, 21], [44, -11, 18], [-46, 13, 16], [46, 17, 14]].forEach(([cx, cy, r]) => { ctx.beginPath(); ctx.arc(cx, cy, r, 0, TAU); ctx.fill(); });
        }
        ctx.fillStyle = skin; ctx.beginPath(); ctx.arc(0, 2, 42, 0, TAU); ctx.fill();
        ctx.fillStyle = hair;
        if (girl) { ctx.beginPath(); ctx.ellipse(0, -30, 44, 16, 0, Math.PI, TAU); ctx.fill(); }
        else { ctx.beginPath(); ctx.arc(-14, -37, 15, 0, TAU); ctx.arc(14, -39, 15, 0, TAU); ctx.fill(); }
        // Tilak / bindi
        if (girl) { ctx.fillStyle = '#dc2626'; ctx.beginPath(); ctx.arc(0, -16, 5, 0, TAU); ctx.fill(); }
        else {
            ctx.strokeStyle = '#fff'; ctx.lineWidth = 4; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(-6, -27); ctx.lineTo(-2, -7); ctx.moveTo(6, -27); ctx.lineTo(2, -7); ctx.stroke();
            ctx.strokeStyle = '#d4161b'; ctx.beginPath(); ctx.moveTo(0, -24); ctx.lineTo(0, -9); ctx.stroke();
        }
        // Aankhein: dhyaan / prarthana me band, warna khuli (palak jhapakti)
        ctx.strokeStyle = '#3a2416'; ctx.fillStyle = '#2a1a10'; ctx.lineWidth = 3.5; ctx.lineCap = 'round';
        const closed = pose === 'pray' || sit || (Math.sin(t * 1.3) > 0.985);
        if (closed) { ctx.beginPath(); ctx.moveTo(-24, 5); ctx.quadraticCurveTo(-16, 11, -8, 5); ctx.moveTo(8, 5); ctx.quadraticCurveTo(16, 11, 24, 5); ctx.stroke(); }
        else { ctx.beginPath(); ctx.arc(-16, 4, 5, 0, TAU); ctx.arc(16, 4, 5, 0, TAU); ctx.fill(); }
        ctx.strokeStyle = '#7a3b22'; ctx.beginPath(); ctx.moveTo(-10, 25); ctx.quadraticCurveTo(0, 33, 10, 25); ctx.stroke();
        ctx.fillStyle = 'rgba(244,114,182,0.35)'; ctx.beginPath(); ctx.arc(-28, 18, 8, 0, TAU); ctx.arc(28, 18, 8, 0, TAU); ctx.fill();
        ctx.restore();
        ctx.restore();
    }

    // =====================================================================
    //  Saath ki cheezein
    // =====================================================================
    function monkey(ctx, x, y, s, t, ph = 0, face = 1) {
        const hop = Math.max(0, Math.sin(t * 4 + ph)) * 22;
        ctx.save(); ctx.translate(x, y - hop); ctx.scale(s * face, s);
        ctx.fillStyle = 'rgba(0,0,0,0.2)'; ctx.beginPath(); ctx.ellipse(0, hop / s + 4, 50, 10, 0, 0, TAU); ctx.fill();
        ctx.strokeStyle = '#7c4a21'; ctx.lineWidth = 12; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(-40, -50); ctx.bezierCurveTo(-110, -60, -110, -150, -70, -160 + Math.sin(t * 3 + ph) * 10); ctx.stroke();   // poonchh
        ctx.fillStyle = '#8b5a2b'; ctx.beginPath(); ctx.ellipse(0, -60, 48, 58, 0, 0, TAU); ctx.fill();
        ctx.fillStyle = '#d4a373'; ctx.beginPath(); ctx.ellipse(6, -52, 28, 38, 0, 0, TAU); ctx.fill();
        ctx.fillStyle = '#8b5a2b'; ctx.beginPath(); ctx.arc(10, -140, 40, 0, TAU); ctx.arc(-26, -146, 14, 0, TAU); ctx.arc(46, -146, 14, 0, TAU); ctx.fill();
        ctx.fillStyle = '#e9c19a'; ctx.beginPath(); ctx.ellipse(16, -132, 26, 24, 0, 0, TAU); ctx.fill();
        ctx.fillStyle = '#2a1a10'; ctx.beginPath(); ctx.arc(6, -140, 4.5, 0, TAU); ctx.arc(26, -140, 4.5, 0, TAU); ctx.fill();
        ctx.strokeStyle = '#2a1a10'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(8, -122); ctx.quadraticCurveTo(16, -116, 24, -122); ctx.stroke();
        ctx.strokeStyle = '#8b5a2b'; ctx.lineWidth = 13;
        ctx.beginPath(); ctx.moveTo(-20, -20); ctx.lineTo(-26, 2); ctx.moveTo(20, -20); ctx.lineTo(26, 2); ctx.stroke();
        ctx.restore();
    }

    function shrine(ctx, x, y, s, t, accent, glow = 0) {
        ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
        if (glow > 0.01) glowDisc(ctx, 0, -190, 300, '#ffd36b', 0.55 * glow);
        ctx.strokeStyle = '#6b4a2a'; ctx.lineWidth = 9; ctx.beginPath(); ctx.moveTo(120, 0); ctx.lineTo(120, -420); ctx.stroke();
        const wv = Math.sin(t * 4) * 8;
        ctx.fillStyle = '#f2711c'; ctx.beginPath(); ctx.moveTo(120, -416); ctx.quadraticCurveTo(170, -400 + wv, 215, -384 + wv); ctx.lineTo(120, -346); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#6f7466'; ctx.beginPath(); ctx.moveTo(-180, 0); ctx.quadraticCurveTo(-190, -260, -90, -330); ctx.quadraticCurveTo(0, -380, 90, -330); ctx.quadraticCurveTo(190, -260, 180, 0); ctx.closePath(); ctx.fill();
        ctx.fillStyle = 'rgba(79,122,74,0.85)'; ctx.beginPath(); ctx.ellipse(-150, -40, 50, 90, 0.2, 0, TAU); ctx.ellipse(150, -30, 46, 80, -0.2, 0, TAU); ctx.fill();
        ctx.fillStyle = '#a8562e'; ctx.strokeStyle = '#7d3c1c'; ctx.lineWidth = 8;
        ctx.beginPath(); ctx.moveTo(-95, -20); ctx.lineTo(-95, -200); ctx.quadraticCurveTo(0, -300, 95, -200); ctx.lineTo(95, -20); ctx.closePath(); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#e9a05d'; ctx.strokeStyle = '#7d3c1c'; ctx.lineWidth = 4;     // gada
        ctx.beginPath(); ctx.roundRect(-7, -150, 14, 110, 6); ctx.fill(); ctx.stroke();
        ctx.beginPath(); ctx.ellipse(0, -165, 32, 38, 0, 0, TAU); ctx.fill(); ctx.stroke();
        ctx.beginPath(); ctx.arc(0, -210, 8, 0, TAU); ctx.fill();
        ctx.fillStyle = '#ffd9a8'; ctx.font = K.font(40); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText('ॐ', 0, -244);
        diya(ctx, -60, -12, 0.55, t);
        ctx.restore();
    }

    function diya(ctx, x, y, s, t) {
        ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
        const f = 1 + 0.12 * Math.sin(t * 13) + 0.06 * Math.sin(t * 7.3);
        glowDisc(ctx, 0, -50, 150, '#fbbf24', 0.5);
        ctx.fillStyle = '#b45309'; ctx.beginPath(); ctx.ellipse(0, 10, 70, 26, 0, 0, Math.PI); ctx.fill();
        ctx.fillStyle = '#f59e0b'; ctx.beginPath(); ctx.ellipse(0, 10, 70, 15, 0, 0, TAU); ctx.fill();
        ctx.save(); ctx.translate(0, 2); ctx.scale(1, f);
        ctx.fillStyle = '#fde68a'; ctx.beginPath(); ctx.moveTo(0, -80); ctx.quadraticCurveTo(30, -22, 0, 0); ctx.quadraticCurveTo(-30, -22, 0, -80); ctx.fill();
        ctx.fillStyle = '#fb923c'; ctx.beginPath(); ctx.moveTo(0, -50); ctx.quadraticCurveTo(16, -14, 0, 0); ctx.quadraticCurveTo(-16, -14, 0, -50); ctx.fill();
        ctx.restore();
        ctx.restore();
    }

    function marigold(ctx, x, y, r) {
        ctx.save(); ctx.translate(x, y);
        for (let i = 0; i < 12; i++) { const a = (i / 12) * TAU; ctx.fillStyle = '#ff9d1a'; ctx.beginPath(); ctx.ellipse(Math.cos(a) * r * 0.55, Math.sin(a) * r * 0.55, r * 0.42, r * 0.26, a, 0, TAU); ctx.fill(); }
        ctx.fillStyle = '#ffc21a'; ctx.beginPath(); ctx.arc(0, 0, r * 0.42, 0, TAU); ctx.fill();
        ctx.restore();
    }

    /** Item ka mood: petals | sparkles | rays | embers | bubbles | confetti | ripple */
    function effect(ctx, kind, t, a = 1) {
        if (a <= 0.01) return;
        ctx.save(); ctx.globalAlpha *= a;
        if (kind === 'rays') {
            ctx.translate(540, 520); ctx.rotate(t * 0.15); ctx.fillStyle = 'rgba(255,240,190,0.10)';
            for (let i = 0; i < 16; i++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(-40, 0); ctx.lineTo(0, -1300); ctx.lineTo(40, 0); ctx.fill(); }
        } else {
            DOTS.slice(0, 40).forEach((d, i) => {
                const up = kind === 'embers' || kind === 'bubbles' || kind === 'sparkles';
                const ph = (t * (up ? 0.07 : 0.05) * d.v + d.y) % 1, x = d.x * W + Math.sin(t * 1.1 + d.p) * 40;
                const y = up ? 1300 - ph * 1200 : 80 + ph * 1200;
                ctx.globalAlpha = a * Math.sin(ph * Math.PI) * 0.85;
                if (kind === 'petals' || kind === 'confetti') {
                    ctx.save(); ctx.translate(x, y); ctx.rotate(t * 1.5 + d.p);
                    ctx.fillStyle = kind === 'confetti' ? ['#f472b6', '#facc15', '#60a5fa', '#4ade80'][i % 4] : (i % 3 ? '#ff9d1a' : '#ffc21a');
                    ctx.beginPath(); ctx.ellipse(0, 0, 12, 7, 0, 0, TAU); ctx.fill(); ctx.restore();
                } else if (kind === 'bubbles') {
                    ctx.strokeStyle = 'rgba(186,230,253,0.9)'; ctx.lineWidth = 2.5; ctx.beginPath(); ctx.arc(x, y, 6 + d.s * 12, 0, TAU); ctx.stroke();
                } else if (kind === 'embers') {
                    ctx.fillStyle = i % 2 ? '#fb923c' : '#fde68a'; ctx.beginPath(); ctx.arc(x, y, 2 + d.s * 4, 0, TAU); ctx.fill();
                } else if (kind === 'ripple') {
                    if (i < 4) { const r = ((t * 60 + i * 90) % 360); ctx.globalAlpha = a * (1 - r / 360) * 0.6; ctx.strokeStyle = '#e0f2fe'; ctx.lineWidth = 3; ctx.beginPath(); ctx.ellipse(540, GY + 20, r * 1.4, r * 0.3, 0, 0, TAU); ctx.stroke(); }
                } else {   // sparkles
                    ctx.fillStyle = '#fff7cc'; const r = 3 + d.s * 6;
                    ctx.beginPath(); ctx.moveTo(x, y - r * 2); ctx.lineTo(x + r * 0.5, y); ctx.lineTo(x, y + r * 2); ctx.lineTo(x - r * 0.5, y); ctx.closePath(); ctx.fill();
                }
            });
        }
        ctx.restore();
    }

    function birds(ctx, t, y0 = 420) {
        ctx.save(); ctx.strokeStyle = 'rgba(30,30,40,0.7)'; ctx.lineWidth = 5; ctx.lineCap = 'round';
        [0, 1, 2].forEach(i => {
            const x = ((t * 40 + i * 330) % 1400) - 160, y = y0 + i * 50 + Math.sin(t * 1.5 + i) * 12, f = Math.sin(t * 8 + i) * 10;
            ctx.beginPath(); ctx.moveTo(x - 22, y - f); ctx.quadraticCurveTo(x - 9, y - 9, x, y); ctx.quadraticCurveTo(x + 9, y - 9, x + 22, y - f); ctx.stroke();
        });
        ctx.restore();
    }

    // =====================================================================
    //  Background — drishya ke hisaab se aasmaan + 3 parten + zameen
    // =====================================================================
    function bg(ctx, it, t, o) {
        const scene = sceneOf(it, o), sky = SKY[SCENE_SKY[scene]] || SKY.day, P = PX();
        const g = ctx.createLinearGradient(0, 0, 0, GY);
        g.addColorStop(0, sky[0]); g.addColorStop(0.55, sky[1]); g.addColorStop(1, sky[2]);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

        const night = scene === 'night';
        if (night || scene === 'sunrise' || scene === 'river') {
            DOTS.forEach(d => {
                ctx.globalAlpha = (night ? 0.9 : 0.35) * (0.4 + 0.6 * Math.abs(Math.sin(t * (0.8 + d.v) + d.p)));
                ctx.fillStyle = '#ffffff'; ctx.beginPath(); ctx.arc(d.x * W, d.y * 700, 1.2 + d.s * 2.2, 0, TAU); ctx.fill();
            });
            ctx.globalAlpha = 1;
        }
        // Suraj / chaand
        if (night) {
            glowDisc(ctx, 820, 330, 260, '#fdf6d8', 0.3);
            ctx.fillStyle = '#fdf6d8'; ctx.beginPath(); ctx.arc(820, 330, 80, 0, TAU); ctx.fill();
            ctx.fillStyle = sky[0]; ctx.beginPath(); ctx.arc(790, 316, 72, 0, TAU); ctx.fill();
        } else {
            const sy = scene === 'sunrise' ? lerp(1080, 940, clamp((o && o.local || 0) / 5)) : scene === 'river' ? 980 : 360;
            const sx = scene === 'sunrise' || scene === 'river' ? 540 : 800;
            glowDisc(ctx, sx, sy, 420, '#fff1c1', scene === 'day' ? 0.35 : 0.55);
            ctx.fillStyle = scene === 'river' ? '#ffe2a8' : '#fff4cf'; ctx.beginPath(); ctx.arc(sx, sy, scene === 'sunrise' || scene === 'river' ? 150 : 90, 0, TAU); ctx.fill();
            if (scene === 'sunrise') {
                ctx.save(); ctx.translate(sx, sy); ctx.rotate(t * 0.1); ctx.fillStyle = 'rgba(255,236,170,0.12)';
                for (let k = 0; k < 16; k++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(-36, -170); ctx.lineTo(0, -1000); ctx.lineTo(36, -170); ctx.fill(); }
                ctx.restore();
            }
        }
        if (!night && scene !== 'river') birds(ctx, t, scene === 'sunrise' ? 560 : 420);

        // 3 parten (parallax)
        if (P) {
            const base = sky[2], dark = night ? '#03040c' : '#14221a';
            const cols = k => [P.mix(base, dark, 0.35 + k), P.mix(base, dark, 0.55 + k), P.mix(base, dark, 0.75 + k)];
            if (scene === 'walk' || scene === 'temple' || scene === 'pray') P.scene(ctx, t, { kind: 'forest', top: 930, gap: 95, colors: cols(0), mist: sky[1], speed: scene === 'walk' ? 1.4 : 0.4, seed: 4 });
            else if (scene === 'monkeys') P.scene(ctx, t, { kind: 'hills', top: 1000, gap: 80, colors: cols(0), mist: sky[1], speed: 0.4, seed: 6 });
            else if (scene === 'village') P.scene(ctx, t, { kind: 'temples', top: 1020, gap: 80, colors: cols(0), mist: sky[1], speed: 0.6, lights: true, seed: 8 });
            else if (scene === 'river') P.scene(ctx, t, { kind: 'mountains', top: 1010, gap: 50, colors: ['#6a4a6e', '#523a5c', '#3c2a48'], mist: '#ffb38a', speed: 0.3, seed: 9 });
            else if (scene === 'night') P.scene(ctx, t, { kind: 'hills', top: 1040, gap: 70, colors: ['#121a3c', '#0c1330', '#070b20'], mist: '#3b4a8a', speed: 0.3, seed: 10 });
            else P.scene(ctx, t, { kind: 'hills', top: 1030, gap: 70, colors: ['#7a3f7e', '#4a2560', '#2a1640'], mist: '#f8b36a', speed: 0.5, seed: 11 });
        }

        // Zameen (subtitle isi par — gehra, taaki text saaf padhe)
        if (scene === 'river') {
            const wg = ctx.createLinearGradient(0, 1150, 0, H);
            wg.addColorStop(0, '#f3a35f'); wg.addColorStop(0.2, '#3f7f93'); wg.addColorStop(1, '#0d2a38');
            ctx.fillStyle = wg; ctx.fillRect(0, 1150, W, H - 1150);
            ctx.strokeStyle = 'rgba(255,226,176,0.35)'; ctx.lineWidth = 3;
            for (let i = 0; i < 7; i++) { const y = 1180 + i * 46, off = (t * (30 + i * 8)) % 240; ctx.beginPath(); for (let x = -240; x <= W + 240; x += 60) ctx.lineTo(x - off, y + Math.sin((x - off) / 40 + i) * 5); ctx.stroke(); }
            ctx.fillStyle = '#4d5a4c'; ctx.beginPath(); ctx.ellipse(540, GY + 30, 260, 70, 0, 0, TAU); ctx.fill();
            ctx.fillStyle = '#66755f'; ctx.beginPath(); ctx.ellipse(540, GY + 8, 230, 44, 0, 0, TAU); ctx.fill();
        } else {
            const fg = ctx.createLinearGradient(0, GY - 30, 0, H);
            fg.addColorStop(0, night ? '#101830' : '#3e6b4a'); fg.addColorStop(0.25, night ? '#0a1024' : '#24402c'); fg.addColorStop(1, '#070b0a');
            ctx.fillStyle = fg; ctx.beginPath(); ctx.moveTo(0, GY - 20);
            for (let x = 0; x <= W; x += 40) ctx.lineTo(x, GY - 20 + Math.sin(x / 90) * 8);
            ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();
            if (scene === 'walk') {   // pagdandi
                ctx.fillStyle = 'rgba(201,167,116,0.55)';
                ctx.beginPath(); ctx.moveTo(380, H); ctx.quadraticCurveTo(520, 1400, 540, GY - 14); ctx.quadraticCurveTo(560, 1400, 700, H); ctx.closePath(); ctx.fill();
            }
        }
    }

    const childOpts = (it, extra = {}) => ({ girl: it.child === 'girl', ...extra });
    /** Sheershak ke peeche halka gehra panel — din ke halke aasmaan par bhi safed text saaf. */
    function titlePanel(ctx, y, h) {
        ctx.save(); ctx.fillStyle = 'rgba(12,8,22,0.5)'; ctx.beginPath(); ctx.roundRect(80, y, 920, h, 44); ctx.fill(); ctx.restore();
    }
    function header(ctx, it, item, j, local) {
        const a = easeOut((local - 0.05) / 0.4);
        if (a <= 0) return;
        const acc = theme(it).accent;
        pill(ctx, `${j + 1}  ·  ${K.str(item.name)}`, 540, Y.header, { bg: 'rgba(15,9,6,0.62)', fg: '#fff7e6', border: rgba(acc, 0.85), size: 40, alpha: a, padX: 40 });
        const r = K.str(item.result).trim();
        if (r) pill(ctx, '✦ ' + r, 540, Y.header + 92, { bg: 'rgba(15,9,6,0.62)', fg: '#ffe6a8', border: rgba(acc, 0.7), size: 32, scale: easeBack((local - 0.9) / 0.4) });
    }

    // =====================================================================
    //  Drishya
    // =====================================================================
    const SCENES = {
        walk(ctx, it, o) { child(ctx, 540, GY, 1.15, 'walk', o.t, childOpts(it)); },
        temple(ctx, it, o) {
            const k = clamp((o.local - 1.0) / 0.7), fly = clamp((o.local - 1.7) / 0.9), lit = clamp((o.local - 2.4) / 0.6);
            shrine(ctx, 760, GY, 0.95, o.t, theme(it).accent, lit * (0.8 + 0.2 * Math.sin(o.t * 3)));
            child(ctx, 300, GY, 1.05, o.local < 2.6 ? 'offer' : 'pray', o.t, childOpts(it, { k: o.local < 2.6 ? k : 1 }));
            if (fly > 0 && fly < 1) marigold(ctx, lerp(428, 700, easeInOut(fly)), lerp(GY - 345, GY - 30, easeInOut(fly)) - Math.sin(fly * Math.PI) * 120, 26);
            if (fly >= 1) marigold(ctx, 700, GY - 28, 24);
            if (lit > 0) effect(ctx, 'petals', o.t, lit);
        },
        pray(ctx, it, o) {
            shrine(ctx, 760, GY, 0.95, o.t, theme(it).accent, 0.7 + 0.3 * Math.sin(o.t * 2.5));
            child(ctx, 320, GY, 1.05, 'pray', o.t, childOpts(it));
        },
        river(ctx, it, o) {
            glowDisc(ctx, 540, GY - 230, 260, '#ffd36b', 0.25 + 0.12 * Math.sin(o.t * 2));
            child(ctx, 540, GY + 10, 1.0, 'sit', o.t, childOpts(it));
        },
        monkeys(ctx, it, o) {
            const k = clamp((o.local - 0.6) / 0.6);
            child(ctx, 330, GY, 1.05, 'feed', o.t, childOpts(it, { k }));
            monkey(ctx, 640 + Math.max(0, 1 - o.local / 1.2) * 300, GY, 0.95, o.t, 0, -1);
            monkey(ctx, 860 + Math.max(0, 1 - o.local / 1.6) * 260, GY + 10, 0.75, o.t, 1.7, -1);
        },
        night(ctx, it, o) {
            DOTS.slice(0, 14).forEach(d => {   // jugnu
                const x = d.x * W + Math.sin(o.t * d.v + d.p) * 40, y = 900 + d.y * 300 + Math.cos(o.t * d.v * 1.3) * 30;
                glowDisc(ctx, x, y, 14, '#f6f08a', 0.5 * (0.5 + 0.5 * Math.sin(o.t * 3 + d.p)));
            });
            diya(ctx, 690, GY - 6, 0.9, o.t);
            child(ctx, 440, GY + 10, 1.0, 'sit', o.t, childOpts(it));
        },
        village(ctx, it, o) {
            child(ctx, 540, GY, 1.1, o.local < 2 ? 'wave' : 'stand', o.t, childOpts(it));
        },
        sunrise(ctx, it, o) { child(ctx, 540, GY, 1.1, 'pray', o.t, childOpts(it, { face: -1 })); },
    };

    return {
        bg,
        intro(ctx, it, { local, t }) {
            const a = easeOut(local / 0.6);
            ctx.save(); ctx.globalAlpha *= a;
            titlePanel(ctx, 400, 360);
            textBox(ctx, it.title, 540, 520 - (1 - a) * 40, W - 140, 260, 108, '#fff7e6', { minSize: 54, shadow: 'rgba(0,0,0,0.75)' });
            textBox(ctx, it.subtitle, 540, 700, W - 200, 110, 58, '#ffd36b', { minSize: 32, shadow: 'rgba(0,0,0,0.75)' });
            ctx.restore();
            child(ctx, 540, GY, 1.15, 'wave', t, childOpts(it));
        },
        overview(ctx, it, { local, t }) {
            const src = K.str(it.source).trim();
            if (src) pill(ctx, '✦ ' + src + ' ✦', 540, Y.header + 20, { bg: 'rgba(15,9,6,0.62)', fg: '#ffe6a8', border: rgba(theme(it).accent, 0.8), size: 44, scale: easeBack(local / 0.5), padX: 44 });
            child(ctx, 540, GY, 1.15, 'walk', t, childOpts(it));
        },
        item(ctx, it, o) {
            const item = o.item || {}, scene = item.scene || 'walk';
            effect(ctx, item.effect, o.t, 0.7 * clamp(o.local / 0.6));
            (SCENES[scene] || SCENES.walk)(ctx, it, o);
            header(ctx, it, item, o.j, o.local);
        },
        outro(ctx, it, { local, t }) {
            child(ctx, 540, GY, 1.1, 'pray', t, childOpts(it, { face: -1 }));
            effect(ctx, 'sparkles', t, clamp(local / 0.8));
            const q = K.str(it.question).trim();
            const a = easeBack((local - 0.6) / 0.5);
            if (q && a > 0.01) {
                ctx.save(); ctx.translate(540, 560); ctx.scale(a, a); ctx.translate(-540, -560);
                card(ctx, 110, 430, 860, 260, rgba(theme(it).accent, 0.8));
                textBox(ctx, q + ' 👇', 540, 560, 780, 220, 58, '#ffffff', { minSize: 30 });
                ctx.restore();
            }
        },
        cover(ctx, it) {
            titlePanel(ctx, 270, 400);
            textBox(ctx, it.title, 540, 400, W - 120, 300, 120, '#fff7e6', { minSize: 56, shadow: 'rgba(0,0,0,0.8)' });
            textBox(ctx, it.subtitle, 540, 590, W - 200, 110, 64, '#ffd36b', { minSize: 34, shadow: 'rgba(0,0,0,0.8)' });
            shrine(ctx, 780, GY, 0.85, 0.7, theme(it).accent, 0.8);
            child(ctx, 330, GY, 1.1, 'wave', 0.7, childOpts(it));
            const hook = K.str(it.hook).trim();
            if (hook) {   // 130–950 ke andar (daayein Reels button se door)
                card(ctx, 130, 1330, 820, 130, 'rgba(246,196,83,0.9)');
                textBox(ctx, hook + ' 👇', 540, 1395, 760, 110, 46, '#fff3d6', { minSize: 28 });
            }
        },
    };
};
</script>
