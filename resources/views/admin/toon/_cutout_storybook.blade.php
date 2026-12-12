{{--
    🎭 2D Cutout Animation Storybook (it.style = 'storybook_2d') — parat-dar-parat vector manch + kirdaar + camera.

    Kirdaar  = ReelDeities ke SVG (bhagwan + log + rishi / narad / raja / asura / shani / maa) — ek hi cartoon style.
               Upar se canvas par: palak jhapakna, bolta munh, aansu, "?" / ॐ, haath ki vastu (laalten / diya / lota / ghanti).
               Roop: 'sit' (dhyan me baitha) · 'carry' (haath aage) — resources/deities/build-deities.cjs.
    Manch    = peepal_night · temple_night · temple_day · forest · river · ashram · palace · devlok (har ek alag drishya).
    Camera   = focus (wide / center / left / right / top_hollow) ki taraf dheere badhta hai; door ki parat kam hilti hai
               (gehraai). View kabhi manch ke bahar nahi jaata — kinare par khaali patti nahi aati.
    Dhaancha = intro: kathavachak + bachcha (bachcha sawaal poochta hai) → overview: kathavachak katha shuru karta hai
               → items: AI ke drishya → outro: wahi jodi + seekh + 💬 Comment / ↗ Share ke button (it.cta === false to nahi).
               Drishyon ke beech panna palatne jaisa wipe.
    Text     = Storybook UI kit (_storybook ka `shared`) — sab ReelSafe.ZONE ke andar. Bubble / patte / card screen par
               bante hain (camera ke bahar), isliye zoom me bhi saaf aur poore dikhte hain.
    Kahin bhi `ctx.globalAlpha = x` seedha nahi — hamesha `*=` (cover → video ka fade).
--}}
<script>
window.ToonCutoutStorybookFactory = function (h) {
    const { K, W, H, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, theme, GOLD, heroes } = h;
    const TAU = Math.PI * 2;
    const GY = 1372;                                   // zameen — kirdaaron ke pair yahan
    const HOLLOW = [540, 705];                         // peepal ka khokhla (ullu / aankhen)
    const D = () => window.ReelDeities;
    const kit = () => (h.sharedStorybook ? h.sharedStorybook() : null);
    const hexN = c => parseInt(String(c).slice(1), 16);
    function mix(a, b, k) {
        const A = hexN(a), B = hexN(b), c = s => Math.round(((A >> s) & 255) * (1 - k) + ((B >> s) & 255) * k);
        return '#' + [16, 8, 0].map(s => c(s).toString(16).padStart(2, '0')).join('');
    }
    const fillP = (ctx, fill, fn) => { ctx.fillStyle = fill; ctx.beginPath(); fn(); ctx.fill(); };

    // =====================================================================
    //  🎥 Camera
    // =====================================================================
    // focus → [kis x ki taraf, zoom]. Zoom hamesha zameen (GY) ko screen par wahin rakhta hai — kirdaar upar ki taraf bade hote
    // hain, pair aur neeche ki naam-patti apni jagah rehte hain (patti kabhi pairon / diye ke upar nahi chadhti).
    const FOCUS = { wide: [540, 1.07], center: [540, 1.22], left: [330, 1.2], right: [750, 1.2], hollow_cast: [HOLLOW[0], 1.15] };
    const HOLLOW_ZOOM = 1.85;                          // sirf khokhla (ullu ka close-up) — yahan zameen nahi dikhti
    const groundCy = s => GY - (GY - 960) / s;
    function cameraAt(focus, local, dur, speakerX, maxZoom = 9) {
        const p = easeInOut(clamp(local / Math.max(2.4, dur)));
        if (focus === 'top_hollow') {
            const s = lerp(1.025, HOLLOW_ZOOM, p), hw = W / (2 * s), hh = H / (2 * s);
            return { s, cx: clamp(lerp(540, HOLLOW[0], p), hw, W - hw), cy: clamp(lerp(groundCy(1.025), HOLLOW[1] + 20, p), hh, H - hh), free: true };
        }
        let [fx, z] = FOCUS[focus] || FOCUS.wide;
        if ((focus === 'left' || focus === 'right') && speakerX != null) fx = speakerX;      // bolne wale ki taraf
        const s = lerp(1.025, Math.min(z, maxZoom), p), hw = W / (2 * s);
        return { s, cx: clamp(lerp(540, fx, p) + Math.sin(local * 0.55) * 5, hw, W - hw), cy: groundCy(s) };
    }
    /**
     * Koi kirdaar / vastu aadhi na kate: zoom itna hi ki sab (x0 … x1) view me aa jayein, aur pan unhe bahar na dhakele.
     * Isliye door-door khade kirdaaron par camera sirf halka andar aata hai; paas khade hon to bolne wale ki taraf sarakta hai.
     */
    function keepInView(cam, x0, x1) {
        if (cam.free) return cam;
        const s = Math.min(cam.s, Math.max(1.025, W / (x1 - x0)));
        const hw = W / (2 * s);
        const lo = Math.max(hw, x1 - hw), hi = Math.min(W - hw, x0 + hw);
        return { s, cx: lo <= hi ? clamp(cam.cx, lo, hi) : 540, cy: groundCy(s) };
    }
    /** Door ki parat (d < 1) camera ke saath kam hilti hai. d ≤ 1 par view manch ke andar hi rehta hai. */
    const layer = (cam, d) => ({ s: 1 + (cam.s - 1) * d, cx: 540 + (cam.cx - 540) * d, cy: 960 + (cam.cy - 960) * d });
    function withCam(ctx, cam, fn) {
        ctx.save();
        ctx.translate(W / 2, H / 2); ctx.scale(cam.s, cam.s); ctx.translate(-cam.cx, -cam.cy);
        fn();
        ctx.restore();
    }
    const project = (cam, x, y) => [(x - cam.cx) * cam.s + W / 2, (y - cam.cy) * cam.s + H / 2];

    // =====================================================================
    //  🎨 Rang / mood
    // =====================================================================
    function moodOf(it, stage) {
        const th = theme(it), day = stage === 'temple_day';
        const sky = day ? ['#2b2a5e', '#b85c4a', '#f7b267'] : th.sky;
        return {
            th, day, sky,
            hill: day ? '#6a3a3e' : th.hill,
            orb: day ? '#ffe7a0' : (th.moon || '#fff2c4'),
            accent: th.accent || GOLD,
            cloud: day ? 'rgba(255,214,170,0.20)' : th.cloud,
            ground: mix('#2c5a34', sky[2], day ? 0.28 : 0.42),
        };
    }

    // ---------- chhote chitra ----------
    function flame(ctx, x, y, s, t, ph = 0) {
        const fl = 1 + 0.12 * Math.sin(t * 13 + ph) + 0.06 * Math.sin(t * 7.1 + ph * 2), sw = Math.sin(t * 9 + ph) * 2.5;
        glowDisc(ctx, x, y - 16 * s, 70 * s, '#ffb347', 0.5);
        ctx.save();
        ctx.translate(x, y); ctx.scale(s, s * fl);
        fillP(ctx, '#ff8c1a', () => { ctx.moveTo(-10, 0); ctx.quadraticCurveTo(-13, -18, sw, -40); ctx.quadraticCurveTo(13, -18, 10, 0); ctx.quadraticCurveTo(0, 7, -10, 0); });
        fillP(ctx, '#fff3a8', () => { ctx.moveTo(-5, -2); ctx.quadraticCurveTo(-6, -12, sw * 0.6, -24); ctx.quadraticCurveTo(6, -12, 5, -2); ctx.quadraticCurveTo(0, 3, -5, -2); });
        ctx.restore();
    }
    function smallDiya(ctx, x, y, s, t, ph = 0) {
        flame(ctx, x, y - 8 * s, s, t, ph);
        ctx.fillStyle = '#a8471c'; ctx.strokeStyle = '#3a1608'; ctx.lineWidth = 2.5 * s;
        ctx.beginPath(); ctx.moveTo(x - 24 * s, y - 8 * s); ctx.quadraticCurveTo(x, y + 14 * s, x + 24 * s, y - 8 * s); ctx.closePath(); ctx.fill(); ctx.stroke();
    }
    /** Peepal ka patta (dil jaisa, neeche nok) — danthal (0,0) se latakta. */
    function leaf(ctx, x, y, s, rot, fill, vein = null) {
        ctx.save();
        ctx.translate(x, y); ctx.rotate(rot); ctx.scale(s, s);
        fillP(ctx, fill, () => { ctx.moveTo(0, 0); ctx.bezierCurveTo(-30, -24, -44, 14, 0, 50); ctx.bezierCurveTo(44, 14, 30, -24, 0, 0); });
        fillP(ctx, fill, () => { ctx.moveTo(-5, 44); ctx.quadraticCurveTo(0, 66, 3, 76); ctx.quadraticCurveTo(4, 60, 5, 44); });
        if (vein) { ctx.strokeStyle = vein; ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(0, 2); ctx.lineTo(0, 48); ctx.stroke(); }
        ctx.restore();
    }
    function blob(ctx, fill, pts) {
        ctx.fillStyle = fill;
        ctx.beginPath();
        pts.forEach(([x, y, r]) => { ctx.moveTo(x + r, y); ctx.arc(x, y, r, 0, TAU); });
        ctx.fill();
    }
    /** Mandir ka shikhar (chhota / bada). */
    function shikhar(ctx, x, base, w, hgt, c0, c1, trim) {
        const g = ctx.createLinearGradient(x - w / 2, 0, x + w / 2, 0);
        g.addColorStop(0, c1); g.addColorStop(0.45, c0); g.addColorStop(1, c1);
        fillP(ctx, g, () => {
            ctx.moveTo(x - w / 2, base);
            ctx.bezierCurveTo(x - w * 0.46, base - hgt * 0.42, x - w * 0.24, base - hgt * 0.8, x, base - hgt);
            ctx.bezierCurveTo(x + w * 0.24, base - hgt * 0.8, x + w * 0.46, base - hgt * 0.42, x + w / 2, base);
        });
        ctx.strokeStyle = rgba(trim, 0.4); ctx.lineWidth = Math.max(2, w / 110);
        for (let k = 1; k <= 5; k++) {
            const u = k / 6, hw = (w / 2) * Math.pow(1 - u, 0.72);
            ctx.beginPath(); ctx.moveTo(x - hw, base - hgt * u); ctx.lineTo(x + hw, base - hgt * u); ctx.stroke();
        }
        fillP(ctx, rgba(trim, 0.16), () => {
            ctx.moveTo(x - w * 0.09, base);
            ctx.bezierCurveTo(x - w * 0.08, base - hgt * 0.5, x - w * 0.03, base - hgt * 0.85, x, base - hgt);
            ctx.bezierCurveTo(x + w * 0.03, base - hgt * 0.85, x + w * 0.08, base - hgt * 0.5, x + w * 0.09, base);
        });
        fillP(ctx, c1, () => ctx.ellipse(x, base - hgt, w * 0.09, w * 0.035, 0, 0, TAU));           // aamalak
        fillP(ctx, '#f2b632', () => ctx.arc(x, base - hgt - w * 0.06, w * 0.04, 0, TAU));           // kalash
    }
    function flag(ctx, x, top, len, t, color = '#ff6d1f') {
        ctx.strokeStyle = '#ffd15c'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(x, top + len); ctx.lineTo(x, top); ctx.stroke();
        const w = Math.sin(t * 4.2) * 7;
        fillP(ctx, color, () => { ctx.moveTo(x, top + 2); ctx.quadraticCurveTo(x + 40, top + 6 + w, x + 78, top + 22 + w * 0.6); ctx.quadraticCurveTo(x + 38, top + 30 + w * 0.4, x, top + 40); });
    }
    /** Zameen ki oonchai kisi x par (ghaas wali golai). */
    const groundY = x => { const u = clamp((x + 90) / (W + 180)); return GY + 6 - 200 * u * (1 - u); };

    // =====================================================================
    //  🌌 Aasmaan + door ki pahadiyan
    // =====================================================================
    const STARS = Array.from({ length: 52 }, (_, i) => ({ x: (i * 197 + 61) % W, y: 150 + (i * 131 + 17) % 800, r: 1.3 + (i % 3) * 0.9, p: i * 1.7 }));
    function sky(ctx, m, t) {
        const g = ctx.createLinearGradient(0, 0, 0, GY);
        g.addColorStop(0, m.sky[0]); g.addColorStop(0.55, m.sky[1]); g.addColorStop(1, m.sky[2]);
        ctx.fillStyle = g; ctx.fillRect(-80, -80, W + 160, H + 160);
        if (!m.day) {
            const base = ctx.globalAlpha;
            ctx.save();
            ctx.fillStyle = '#fff6d6';
            STARS.forEach(s => {
                ctx.globalAlpha = base * (0.3 + 0.6 * (0.5 + 0.5 * Math.sin(t * 1.8 + s.p)));
                ctx.beginPath(); ctx.arc(s.x, s.y, s.r, 0, TAU); ctx.fill();
            });
            ctx.restore();
        }
        // Chaand / sooraj — caption (≈ 230…410) ke neeche, taaki shabd uske upar na padein
        const ox = 862, oy = m.day ? 640 : 585, r = m.day ? 72 : 60;
        glowDisc(ctx, ox, oy, r * 5.2, m.orb, m.day ? 0.5 : 0.24);
        glowDisc(ctx, ox, oy, r * 2.4, m.orb, 0.4);
        fillP(ctx, m.orb, () => ctx.arc(ox, oy, r, 0, TAU));
        if (!m.day) {
            ctx.fillStyle = 'rgba(190,170,130,0.22)';
            [[-20, -14, 13], [18, 10, 9], [-6, 26, 7]].forEach(([dx, dy, cr]) => { ctx.beginPath(); ctx.arc(ox + dx, oy + dy, cr, 0, TAU); ctx.fill(); });
        }
        // Dheere sarakte baadal
        [[0.0, 520, 1.0, 7], [0.5, 760, 1.25, 5], [0.8, 640, 0.8, 9]].forEach(([o, y, sc, sp]) => {
            const x = ((o * (W + 520) + t * sp) % (W + 520)) - 260;
            blob(ctx, m.cloud, [[x, y, 62 * sc], [x - 78 * sc, y + 14 * sc, 44 * sc], [x + 84 * sc, y + 12 * sc, 50 * sc], [x + 24 * sc, y - 26 * sc, 46 * sc]]);
        });
    }
    function hills(ctx, m) {
        fillP(ctx, mix(m.hill, m.sky[2], 0.58), () => {
            ctx.moveTo(-90, 1150); ctx.quadraticCurveTo(170, 950, 440, 1090); ctx.quadraticCurveTo(720, 930, 1170, 1120);
            ctx.lineTo(1170, H + 90); ctx.lineTo(-90, H + 90);
        });
        const mist = ctx.createLinearGradient(0, 1060, 0, 1260);
        mist.addColorStop(0, rgba(m.sky[2], 0)); mist.addColorStop(0.6, rgba(m.sky[2], 0.3)); mist.addColorStop(1, rgba(m.sky[2], 0));
        ctx.fillStyle = mist; ctx.fillRect(-90, 1060, W + 180, 200);
        fillP(ctx, mix(m.hill, m.sky[2], 0.26), () => {
            ctx.moveTo(-90, 1240); ctx.quadraticCurveTo(260, 1090, 570, 1215); ctx.quadraticCurveTo(850, 1100, 1170, 1225);
            ctx.lineTo(1170, H + 90); ctx.lineTo(-90, H + 90);
        });
    }

    // =====================================================================
    //  🌱 Zameen
    // =====================================================================
    function grassFloor(ctx, m, t) {
        const g = ctx.createLinearGradient(0, GY - 46, 0, H);
        g.addColorStop(0, m.ground); g.addColorStop(0.2, mix(m.ground, '#05080a', 0.5)); g.addColorStop(1, mix(m.ground, '#05080a', 0.88));
        fillP(ctx, g, () => { ctx.moveTo(-90, GY + 6); ctx.quadraticCurveTo(540, GY - 94, W + 90, GY + 6); ctx.lineTo(W + 90, H + 90); ctx.lineTo(-90, H + 90); });
        ctx.strokeStyle = rgba(mix(m.ground, '#ffffff', 0.4), 0.55); ctx.lineWidth = 3;
        ctx.beginPath(); ctx.moveTo(-90, GY + 6); ctx.quadraticCurveTo(540, GY - 94, W + 90, GY + 6); ctx.stroke();
        // Pagdandi — kirdaaron ke neeche halki mitti
        ctx.save();
        ctx.translate(540, GY + 44); ctx.scale(1, 0.15);
        const pg = ctx.createRadialGradient(0, 0, 20, 0, 0, 500);
        pg.addColorStop(0, rgba(mix(m.ground, '#e2bd86', 0.6), 0.55)); pg.addColorStop(1, rgba('#e2bd86', 0));
        fillP(ctx, pg, () => ctx.arc(0, 0, 500, 0, TAU));
        ctx.restore();
        // Ghaas ke guchchhe + chhote phool
        const blade = mix(m.ground, '#ffffff', 0.22);
        for (let i = 0, gx = -50; gx < W + 60; gx += 56, i++) {
            const y = groundY(gx) + 6, sw = Math.sin(t * 1.9 + i * 1.3) * 6;
            ctx.strokeStyle = blade; ctx.lineWidth = 3.5; ctx.lineCap = 'round';
            [-12, 0, 13].forEach((dx, k) => {
                ctx.beginPath(); ctx.moveTo(gx + dx * 0.4, y);
                ctx.quadraticCurveTo(gx + dx * 0.7 + sw * 0.4, y - 18, gx + dx + sw, y - 28 - (k === 1 ? 10 : 0)); ctx.stroke();
            });
            if (i % 4 === 1) fillP(ctx, i % 8 === 1 ? '#ffd27a' : '#ff9ec2', () => ctx.arc(gx + 20, y - 6, 5, 0, TAU));
        }
    }
    /** Patthar ka farsh (mandir / ghat / mahal): seedhi rekha + door milti lakeerein. */
    function slabFloor(ctx, top, c0, c1, line) {
        const g = ctx.createLinearGradient(0, top, 0, H);
        g.addColorStop(0, c0); g.addColorStop(0.3, mix(c0, c1, 0.6)); g.addColorStop(1, c1);
        ctx.fillStyle = g; ctx.fillRect(-90, top, W + 180, H - top + 90);
        ctx.strokeStyle = line; ctx.lineWidth = 2.5;
        [34, 96, 190, 330].forEach(dy => { ctx.beginPath(); ctx.moveTo(-90, top + dy); ctx.lineTo(W + 90, top + dy); ctx.stroke(); });
        for (let k = -7; k <= 7; k++) { ctx.beginPath(); ctx.moveTo(540 + k * 92, top); ctx.lineTo(540 + k * 250, H + 90); ctx.stroke(); }
        ctx.strokeStyle = rgba(mix(c0, '#ffffff', 0.5), 0.6); ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(-90, top); ctx.lineTo(W + 90, top); ctx.stroke();
    }
    /** Aage ki ghaas (sab se paas ki parat) — neeche ke kone. */
    function fgGrass(ctx, m, t) {
        ctx.fillStyle = mix(m.ground, '#030506', 0.8);
        [[-30, 1], [70, 0.8], [160, 0.6], [930, 0.7], [1020, 0.9], [1110, 1]].forEach(([x, s], i) => {
            const sw = Math.sin(t * 1.4 + i) * 12 * s;
            [-34, -10, 16, 40].forEach((dx, k) => {
                ctx.beginPath(); ctx.moveTo(x + dx - 12 * s, H + 40);
                ctx.quadraticCurveTo(x + dx + sw * 0.4, H - 180 * s, x + dx * 1.5 + sw, H - (260 + k * 34) * s);
                ctx.quadraticCurveTo(x + dx + 10 + sw * 0.4, H - 170 * s, x + dx + 16 * s, H + 40);
                ctx.fill();
            });
        });
    }

    // =====================================================================
    //  🌳 Peepal (raat) — khokhla, mauli, chabutra, diya
    // =====================================================================
    function peepalSet(ctx, m, t) {
        grassFloor(ctx, m, t);
        const dark = mix('#173a24', m.sky[1], 0.35), mid = mix('#2f6a34', m.sky[1], 0.18), lit = '#86b34a';
        blob(ctx, dark, [[70, 560, 190], [270, 440, 200], [540, 400, 230], [810, 440, 200], [1010, 560, 190], [400, 520, 150], [690, 520, 150]]);
        // Daaliyan
        ctx.strokeStyle = '#4a2f1e'; ctx.lineCap = 'round';
        [[470, 600, 370, 470, 190, 430, 74], [610, 600, 720, 470, 900, 440, 66], [540, 580, 545, 470, 610, 360, 50], [450, 640, 330, 600, 120, 640, 40], [640, 640, 770, 610, 980, 650, 38]]
            .forEach(([x0, y0, cx, cy, x1, y1, w]) => { ctx.lineWidth = w; ctx.beginPath(); ctx.moveTo(x0, y0); ctx.quadraticCurveTo(cx, cy, x1, y1); ctx.stroke(); });
        // Tana (jadon ke saath)
        const trunk = new Path2D();
        trunk.moveTo(424, 560);
        trunk.bezierCurveTo(414, 760, 404, 1000, 318, 1180);
        trunk.quadraticCurveTo(262, 1300, 150, GY + 12);
        trunk.lineTo(330, GY + 12); trunk.quadraticCurveTo(386, 1326, 440, GY + 12);
        trunk.lineTo(640, GY + 12); trunk.quadraticCurveTo(694, 1326, 750, GY + 12);
        trunk.lineTo(930, GY + 12);
        trunk.quadraticCurveTo(818, 1300, 762, 1180);
        trunk.bezierCurveTo(676, 1000, 666, 760, 656, 560);
        trunk.closePath();
        const tg = ctx.createLinearGradient(300, 0, 790, 0);
        tg.addColorStop(0, '#33200f'); tg.addColorStop(0.3, '#6a452c'); tg.addColorStop(0.62, '#8a5c38'); tg.addColorStop(1, '#3a2414');
        ctx.fillStyle = tg; ctx.fill(trunk);
        ctx.save();
        ctx.clip(trunk);
        // Chhaal ki lakeerein
        ctx.lineWidth = 5; ctx.lineCap = 'round';
        [[452, 0.5, '#2b1a0c'], [498, 0.22, '#c79a6a'], [600, 0.45, '#2b1a0c'], [634, 0.2, '#c79a6a'], [556, 0.3, '#2b1a0c']].forEach(([x, a, c], i) => {
            ctx.strokeStyle = rgba(c, a);
            ctx.beginPath(); ctx.moveTo(x, 860 + i * 14); ctx.bezierCurveTo(x - 12, 980, x + 16 - i * 8, 1120, x - 40 + i * 24, 1330); ctx.stroke();
        });
        // Mauli (laal-peela dhaaga) — pavitra ped ki pehchaan
        [[1040, '#d8262c', 9], [1058, '#ffd23f', 6], [1073, '#d8262c', 5]].forEach(([y, c, w]) => {
            ctx.strokeStyle = c; ctx.lineWidth = w;
            ctx.beginPath(); ctx.moveTo(330, y - 16); ctx.quadraticCurveTo(540, y + 26, 750, y - 16); ctx.stroke();
        });
        ctx.restore();
        // Khokhla
        const [hx, hy] = HOLLOW;
        const hg = ctx.createRadialGradient(hx, hy + 10, 10, hx, hy, 118);
        hg.addColorStop(0, '#030205'); hg.addColorStop(0.8, '#0e0806'); hg.addColorStop(1, '#2a180c');
        fillP(ctx, hg, () => ctx.ellipse(hx, hy, 100, 114, 0, 0, TAU));
        ctx.strokeStyle = '#2a180c'; ctx.lineWidth = 7; ctx.beginPath(); ctx.ellipse(hx, hy, 100, 114, 0, 0, TAU); ctx.stroke();
        ctx.strokeStyle = rgba('#d9a66e', 0.55); ctx.lineWidth = 5;
        ctx.beginPath(); ctx.ellipse(hx, hy, 104, 118, 0, 0.35, Math.PI - 0.35); ctx.stroke();
        // Aage ke patte (halke hilte)
        [[150, 470], [290, 420], [420, 500], [660, 500], [790, 420], [930, 470], [70, 610], [1010, 610], [220, 590], [860, 590]].forEach(([lx, ly], i) => {
            const sw = Math.sin(t * 1.3 + i * 0.9) * 0.16;
            for (let k = 0; k < 4; k++) {
                leaf(ctx, lx + (k - 1.5) * 44, ly + (k % 2) * 30, 0.82 + (k % 3) * 0.14, sw + (k - 1.5) * 0.18, k % 3 === 0 ? lit : mid, 'rgba(20,50,20,0.5)');
            }
        });
        // Chabutra (patthar) + diya + phool
        const pg = ctx.createLinearGradient(0, GY - 62, 0, GY + 14);
        pg.addColorStop(0, '#9a8d82'); pg.addColorStop(1, '#4a423c');
        ctx.fillStyle = pg; ctx.strokeStyle = '#2b2622'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.roundRect(236, GY - 62, 608, 76, 16); ctx.fill(); ctx.stroke();
        fillP(ctx, '#b3a79b', () => ctx.roundRect(236, GY - 62, 608, 20, [16, 16, 4, 4]));
        ctx.strokeStyle = 'rgba(30,24,20,0.45)'; ctx.lineWidth = 2.5;
        for (let x = 300; x < 840; x += 78) { ctx.beginPath(); ctx.moveTo(x, GY - 40); ctx.lineTo(x, GY + 12); ctx.stroke(); }
        [[300, '#ff9d1a'], [322, '#ffd23f'], [760, '#ff9d1a'], [784, '#ff4d6d'], [806, '#ffd23f']].forEach(([x, c]) => fillP(ctx, c, () => ctx.arc(x, GY - 70, 11, 0, TAU)));
        smallDiya(ctx, 372, GY - 66, 1.05, t, 0.7);
        smallDiya(ctx, 706, GY - 66, 1.05, t, 2.3);
    }

    // =====================================================================
    //  🛕 Mandir (din / raat)
    // =====================================================================
    function templeSet(ctx, m, t) {
        const P = m.day
            ? { w0: '#dc9a62', w1: '#a8623a', dk: '#5e2c1a', trim: '#ffe0aa', f0: '#b98a66', f1: '#2e1c14' }
            : { w0: mix('#5a4c8a', m.sky[1], 0.25), w1: mix('#33295a', m.sky[0], 0.3), dk: '#150f28', trim: '#b5a6e6', f0: mix('#4a4270', m.sky[2], 0.3), f1: '#0a0812' };
        slabFloor(ctx, GY - 34, P.f0, P.f1, rgba(P.dk, 0.35));
        // Chhote mandir (dono taraf)
        [190, 890].forEach(x => {
            shikhar(ctx, x, 1150, 150, 250, P.w0, P.w1, P.trim);
            const g = ctx.createLinearGradient(x - 80, 0, x + 80, 0);
            g.addColorStop(0, P.w1); g.addColorStop(0.5, P.w0); g.addColorStop(1, P.w1);
            ctx.fillStyle = g; ctx.fillRect(x - 80, 1150, 160, GY - 1184);
            fillP(ctx, P.dk, () => ctx.roundRect(x - 34, 1220, 68, GY - 1254, [34, 34, 0, 0]));
            glowDisc(ctx, x, GY - 80, 90, '#ffb347', m.day ? 0.25 : 0.5);
        });
        // Bada shikhar
        shikhar(ctx, 540, 905, 470, 440, P.w0, P.w1, P.trim);
        flag(ctx, 540, 372, 78, t);
        // Mandap
        const bg = ctx.createLinearGradient(275, 0, 805, 0);
        bg.addColorStop(0, P.w1); bg.addColorStop(0.5, P.w0); bg.addColorStop(1, P.w1);
        ctx.fillStyle = bg; ctx.fillRect(280, 905, 520, GY - 965);
        fillP(ctx, P.trim, () => ctx.roundRect(258, 884, 564, 30, 8));
        fillP(ctx, rgba(P.dk, 0.3), () => ctx.rect(258, 914, 564, 10));
        // Khambhe
        [300, 398, 652, 750].forEach(x => {
            const g = ctx.createLinearGradient(x, 0, x + 34, 0);
            g.addColorStop(0, P.w1); g.addColorStop(0.5, mix(P.w0, '#ffffff', 0.18)); g.addColorStop(1, P.w1);
            ctx.fillStyle = g; ctx.fillRect(x, 924, 34, GY - 984);
            fillP(ctx, P.trim, () => { ctx.rect(x - 6, 924, 46, 14); ctx.rect(x - 6, GY - 74, 46, 14); });
        });
        // Garbh-grih ka dwaar (andar ki roshni)
        fillP(ctx, P.dk, () => ctx.roundRect(440, 962, 200, GY - 1022, [100, 100, 0, 0]));
        ctx.save();
        ctx.beginPath(); ctx.roundRect(440, 962, 200, GY - 1022, [100, 100, 0, 0]); ctx.clip();
        glowDisc(ctx, 540, GY - 110, 230, '#ffb347', m.day ? 0.55 : 0.85);
        glowDisc(ctx, 540, GY - 150, 90, '#fff1c1', 0.5);
        ctx.restore();
        ctx.strokeStyle = P.trim; ctx.lineWidth = 7;
        ctx.beginPath(); ctx.roundRect(440, 962, 200, GY - 1022, [100, 100, 0, 0]); ctx.stroke();
        // Toran (genda + aam ke patte)
        for (let i = 0; i <= 12; i++) {
            const a = Math.PI + (i / 12) * Math.PI, x = 540 + Math.cos(a) * 112, y = 1066 + Math.sin(a) * 112;
            fillP(ctx, i % 2 ? '#ff9d1a' : '#ffd23f', () => ctx.arc(x, y, 9, 0, TAU));
        }
        // Chabutra + seedhiyan
        fillP(ctx, mix(P.w0, P.dk, 0.25), () => ctx.rect(220, GY - 60, 640, 30));
        fillP(ctx, P.trim, () => ctx.rect(220, GY - 64, 640, 8));
        [[360, 360, -30], [330, 420, -14], [300, 480, 2]].forEach(([x, w, dy], i) => {
            fillP(ctx, mix(P.w0, P.dk, 0.12 + i * 0.12), () => ctx.rect(x, GY + dy, w, 18));
            fillP(ctx, rgba(P.trim, 0.55), () => ctx.rect(x, GY + dy, w, 4));
        });
        // Kone ki ghantiyan
        [318, 762].forEach((x, i) => {
            const a = Math.sin(t * 1.9 + i * 1.4) * 0.12;
            ctx.save(); ctx.translate(x, 924); ctx.rotate(a);
            ctx.strokeStyle = '#d9b25c'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, 44); ctx.stroke();
            fillP(ctx, '#e8b23c', () => { ctx.moveTo(-6, 44); ctx.quadraticCurveTo(-8, 62, -22, 78); ctx.lineTo(22, 78); ctx.quadraticCurveTo(8, 62, 6, 44); });
            fillP(ctx, '#8a5a12', () => ctx.arc(0, 84, 5, 0, TAU));
            ctx.restore();
        });
        // Raat: seedhiyon par diye
        if (!m.day) [322, 400, 680, 758].forEach((x, i) => smallDiya(ctx, x, GY - 2, 0.8, t, i * 1.3));
        glowDisc(ctx, 540, GY - 20, 330, '#ffb347', m.day ? 0.12 : 0.26);
    }

    // =====================================================================
    //  🌲 Van
    // =====================================================================
    function forestFar(ctx, m) {
        const c = mix(mix('#12301f', m.sky[1], 0.5), m.sky[2], 0.25);
        [[70, 0.95], [235, 0.72], [395, 0.85], [690, 0.78], [850, 0.92], [1000, 0.74]].forEach(([x, s]) => {
            ctx.fillStyle = c; ctx.fillRect(x - 16 * s, 760, 32 * s, 560);
            blob(ctx, c, [[x, 700, 110 * s], [x - 70 * s, 760, 80 * s], [x + 74 * s, 750, 84 * s], [x + 10, 610, 84 * s]]);
        });
    }
    function forestSet(ctx, m, t) {
        grassFloor(ctx, m, t);
        const bark = '#3b2616', barkL = '#6a4930', dark = mix('#153820', m.sky[1], 0.3), mid = mix('#2e6a36', m.sky[1], 0.15), lit = '#8dbb52';
        // Roshni ki kirnein (pedon ke beech se)
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        [[430, 250, 0.10], [600, 200, 0.07], [760, 170, 0.08]].forEach(([x, w, a]) => {
            const g = ctx.createLinearGradient(0, 380, 0, GY);
            g.addColorStop(0, rgba(m.orb, a)); g.addColorStop(1, rgba(m.orb, 0));
            fillP(ctx, g, () => { ctx.moveTo(x + 220, 380); ctx.lineTo(x + 220 + w * 0.4, 380); ctx.lineTo(x + w - 160, GY); ctx.lineTo(x - 160, GY); });
        });
        ctx.restore();
        // Dono taraf ke bade ped (frame)
        [[-1, 96], [1, 984]].forEach(([dir, x]) => {
            const g = ctx.createLinearGradient(x - 80, 0, x + 80, 0);
            g.addColorStop(0, bark); g.addColorStop(0.5, barkL); g.addColorStop(1, bark);
            fillP(ctx, g, () => {
                ctx.moveTo(x - 62, 420); ctx.bezierCurveTo(x - 70, 800, x - 76, 1150, x - 130, GY + 14);
                ctx.lineTo(x + 130, GY + 14); ctx.bezierCurveTo(x + 76, 1150, x + 70, 800, x + 62, 420);
            });
            ctx.strokeStyle = bark; ctx.lineCap = 'round'; ctx.lineWidth = 52;
            ctx.beginPath(); ctx.moveTo(x, 520); ctx.quadraticCurveTo(x - dir * 150, 440, x - dir * 330, 470); ctx.stroke();
            ctx.lineWidth = 34;
            ctx.beginPath(); ctx.moveTo(x, 700); ctx.quadraticCurveTo(x - dir * 120, 660, x - dir * 230, 700); ctx.stroke();
            ctx.strokeStyle = 'rgba(20,12,6,0.4)'; ctx.lineWidth = 4;
            [-28, 6, 34].forEach(dx => { ctx.beginPath(); ctx.moveTo(x + dx, 700); ctx.quadraticCurveTo(x + dx - 8, 1000, x + dx * 1.6, 1300); ctx.stroke(); });
        });
        blob(ctx, dark, [[60, 440, 210], [300, 400, 180], [540, 370, 170], [780, 400, 180], [1020, 440, 210], [180, 560, 130], [900, 560, 130]]);
        blob(ctx, mid, [[130, 500, 110], [330, 470, 96], [750, 470, 96], [950, 500, 110]]);
        // Latakti belein
        [[250, 520, 190], [420, 470, 140], [660, 470, 150], [830, 520, 200]].forEach(([x, y, len], i) => {
            const sw = Math.sin(t * 1.1 + i * 1.7) * 14;
            ctx.strokeStyle = mid; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.moveTo(x, y); ctx.quadraticCurveTo(x + sw * 0.5, y + len * 0.5, x + sw, y + len); ctx.stroke();
            for (let k = 1; k <= 4; k++) leaf(ctx, x + sw * (k / 4), y + len * (k / 4), 0.5, (k % 2 ? 0.7 : -0.7) + sw * 0.01, k % 2 ? lit : mid);
        });
        // Jhaadiyan + phool
        blob(ctx, dark, [[40, GY - 30, 90], [150, GY - 10, 70], [930, GY - 10, 70], [1040, GY - 30, 90]]);
        blob(ctx, mid, [[70, GY - 50, 54], [1010, GY - 50, 54]]);
        [[60, GY - 86], [112, GY - 58], [968, GY - 58], [1020, GY - 86]].forEach(([x, y], i) => fillP(ctx, i % 2 ? '#ffd27a' : '#ff9ec2', () => ctx.arc(x, y, 8, 0, TAU)));
    }

    // =====================================================================
    //  🌊 Nadi / ghat
    // =====================================================================
    function riverFar(ctx, m, t) {
        const c = mix(m.hill, m.sky[2], 0.2);
        fillP(ctx, c, () => { ctx.moveTo(-90, 1062); ctx.quadraticCurveTo(300, 1024, 600, 1050); ctx.quadraticCurveTo(900, 1026, 1170, 1058); ctx.lineTo(1170, 1110); ctx.lineTo(-90, 1110); });
        [[150, 60, 110], [260, 44, 76], [640, 52, 96], [760, 70, 130], [930, 46, 80]].forEach(([x, w, hh], i) => {
            fillP(ctx, c, () => {
                ctx.moveTo(x - w / 2, 1056); ctx.bezierCurveTo(x - w * 0.45, 1056 - hh * 0.5, x - w * 0.2, 1056 - hh * 0.85, x, 1056 - hh);
                ctx.bezierCurveTo(x + w * 0.2, 1056 - hh * 0.85, x + w * 0.45, 1056 - hh * 0.5, x + w / 2, 1056);
            });
            if (!m.day) glowDisc(ctx, x, 1040, 22, '#ffc56b', 0.5 + 0.2 * Math.sin(t * 2 + i));
        });
    }
    function riverSet(ctx, m, t) {
        // Paani
        const top = 1060, bot = GY - 30;
        const wg = ctx.createLinearGradient(0, top, 0, bot);
        wg.addColorStop(0, mix(m.sky[2], '#0e3a55', 0.55)); wg.addColorStop(1, mix(m.sky[0], '#06202f', 0.6));
        ctx.fillStyle = wg; ctx.fillRect(-90, top, W + 180, bot - top + 40);
        // Chaand / sooraj ki parchhai
        for (let i = 0; i < 12; i++) {
            const y = top + 16 + i * 22, w = 60 + i * 13 + Math.sin(t * 2.2 + i) * 16;
            fillP(ctx, rgba(m.orb, 0.34 - i * 0.02), () => ctx.roundRect(862 - w / 2 + Math.sin(t * 1.6 + i * 0.8) * 8, y, w, 5, 3));
        }
        // Lehrein
        ctx.lineWidth = 3;
        for (let r = 0; r < 8; r++) {
            const y = top + 26 + r * 34;
            ctx.strokeStyle = rgba('#ffffff', 0.08 + (r % 2) * 0.05);
            ctx.beginPath();
            for (let x = -90; x <= W + 90; x += 30) ctx.lineTo(x, y + Math.sin(x * 0.018 + t * 1.8 + r * 1.3) * 5);
            ctx.stroke();
        }
        // Naav
        const bx = 210 + Math.sin(t * 0.3) * 20, by = top + 42 + Math.sin(t * 1.5) * 3;
        fillP(ctx, mix(m.hill, '#000000', 0.4), () => { ctx.moveTo(bx - 80, by); ctx.quadraticCurveTo(bx, by + 34, bx + 80, by); ctx.lineTo(bx + 56, by + 14); ctx.lineTo(bx - 56, by + 14); });
        ctx.strokeStyle = mix(m.hill, '#000000', 0.4); ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(bx, by + 4); ctx.lineTo(bx, by - 74); ctx.stroke();
        fillP(ctx, rgba('#fff1d6', 0.55), () => { ctx.moveTo(bx + 4, by - 72); ctx.lineTo(bx + 52, by - 14); ctx.lineTo(bx + 4, by - 10); });
        // Behte diye (patte ki naav)
        [[330, top + 132, 0], [640, top + 186, 1.7], [770, top + 96, 3.1], [480, top + 232, 4.4]].forEach(([x, y, ph]) => {
            const dx = x + Math.sin(t * 0.5 + ph) * 26, dy = y + Math.sin(t * 1.7 + ph) * 3;
            fillP(ctx, rgba('#ffb347', 0.25), () => ctx.ellipse(dx, dy + 12, 46, 9, 0, 0, TAU));
            fillP(ctx, '#3f8c3a', () => ctx.ellipse(dx, dy + 2, 26, 8, 0, 0, TAU));
            smallDiya(ctx, dx, dy, 0.62, t, ph);
        });
        // Ghat: seedhiyan + farsh + deep-stambh
        const P = m.day ? ['#c9a184', '#33221a'] : [mix('#5a547a', m.sky[2], 0.3), '#0b0912'];
        [[-52, 0.32], [-34, 0.16]].forEach(([dy, k]) => {
            fillP(ctx, mix(P[0], P[1], k), () => ctx.rect(-90, GY + dy, W + 180, 20));
            fillP(ctx, rgba('#ffffff', 0.22), () => ctx.rect(-90, GY + dy, W + 180, 3));
        });
        slabFloor(ctx, GY - 16, P[0], P[1], rgba('#000000', 0.22));
        [92, 988].forEach((x, i) => {
            const g = ctx.createLinearGradient(x - 30, 0, x + 30, 0);
            g.addColorStop(0, mix(P[0], P[1], 0.55)); g.addColorStop(0.5, P[0]); g.addColorStop(1, mix(P[0], P[1], 0.55));
            ctx.fillStyle = g; ctx.fillRect(x - 24, 1040, 48, GY - 1040 - 12);
            fillP(ctx, P[0], () => { ctx.rect(x - 36, GY - 40, 72, 28); ctx.rect(x - 34, 1022, 68, 20); });
            smallDiya(ctx, x, 1018, 1.25, t, i * 2.1);
        });
    }

    // =====================================================================
    //  🛖 Aashram
    // =====================================================================
    function ashramSet(ctx, m, t) {
        grassFloor(ctx, m, t);
        const dark = mix('#173a24', m.sky[1], 0.32), mid = mix('#2f6a34', m.sky[1], 0.16), lit = '#86b34a';
        // Daayein bada ped
        const g = ctx.createLinearGradient(820, 0, 1010, 0);
        g.addColorStop(0, '#33200f'); g.addColorStop(0.5, '#7a5233'); g.addColorStop(1, '#33200f');
        fillP(ctx, g, () => {
            ctx.moveTo(872, 520); ctx.bezierCurveTo(862, 820, 852, 1120, 770, GY + 14);
            ctx.lineTo(1100, GY + 14); ctx.bezierCurveTo(1010, 1120, 990, 820, 980, 520);
        });
        ctx.strokeStyle = '#4a2f1e'; ctx.lineCap = 'round'; ctx.lineWidth = 46;
        ctx.beginPath(); ctx.moveTo(900, 600); ctx.quadraticCurveTo(760, 520, 600, 540); ctx.stroke();
        blob(ctx, dark, [[1010, 460, 220], [800, 420, 190], [600, 470, 150], [470, 540, 110], [1060, 620, 130]]);
        blob(ctx, mid, [[900, 440, 110], [690, 470, 96], [540, 530, 70]]);
        [[560, 590], [700, 560], [830, 570]].forEach(([lx, ly], i) => {
            const sw = Math.sin(t * 1.3 + i) * 0.16;
            for (let k = 0; k < 3; k++) leaf(ctx, lx + (k - 1) * 44, ly + (k % 2) * 26, 0.8, sw + (k - 1) * 0.2, k % 2 ? lit : mid, 'rgba(20,50,20,0.5)');
        });
        // Kutiya
        const wall = ctx.createLinearGradient(130, 0, 500, 0);
        wall.addColorStop(0, '#8a5e3e'); wall.addColorStop(0.5, '#d19b6c'); wall.addColorStop(1, '#9a6a46');
        fillP(ctx, wall, () => { ctx.moveTo(150, GY - 6); ctx.lineTo(150, 1050); ctx.quadraticCurveTo(315, 1016, 480, 1050); ctx.lineTo(480, GY - 6); });
        fillP(ctx, '#7a4f33', () => ctx.rect(150, GY - 40, 330, 34));
        fillP(ctx, '#2a160c', () => ctx.roundRect(270, 1130, 96, GY - 1136, [48, 48, 0, 0]));
        ctx.save();
        ctx.beginPath(); ctx.roundRect(270, 1130, 96, GY - 1136, [48, 48, 0, 0]); ctx.clip();
        glowDisc(ctx, 318, GY - 60, 120, '#ffb347', 0.75);
        ctx.restore();
        fillP(ctx, '#2a160c', () => ctx.roundRect(400, 1120, 52, 56, 8));
        glowDisc(ctx, 426, 1148, 46, '#ffc56b', 0.6);
        // Chhappar
        const roof = ctx.createLinearGradient(0, 800, 0, 1080);
        roof.addColorStop(0, '#e2bd6c'); roof.addColorStop(1, '#8f6a2a');
        fillP(ctx, roof, () => { ctx.moveTo(84, 1082); ctx.lineTo(315, 806); ctx.lineTo(546, 1082); ctx.quadraticCurveTo(315, 1034, 84, 1082); });
        ctx.strokeStyle = 'rgba(90,60,18,0.5)'; ctx.lineWidth = 3;
        for (let k = -6; k <= 6; k++) { ctx.beginPath(); ctx.moveTo(315 + k * 8, 830 + Math.abs(k) * 9); ctx.lineTo(315 + k * 34, 1066 - (6 - Math.abs(k)) * 5); ctx.stroke(); }
        ctx.strokeStyle = '#6b4a1c'; ctx.lineWidth = 9; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(84, 1082); ctx.quadraticCurveTo(315, 1034, 546, 1082); ctx.stroke();
        flag(ctx, 315, 716, 92, t);
        // Baans ki baad
        ctx.strokeStyle = '#b08a4e'; ctx.lineCap = 'round';
        for (let x = 520; x <= 790; x += 45) { ctx.lineWidth = 9; ctx.beginPath(); ctx.moveTo(x, GY - 4); ctx.lineTo(x, GY - 96); ctx.stroke(); }
        ctx.lineWidth = 6;
        [GY - 76, GY - 36].forEach(y => { ctx.beginPath(); ctx.moveTo(506, y); ctx.lineTo(804, y); ctx.stroke(); });
        // Matke
        [[108, GY - 6, 1], [60, GY, 0.78]].forEach(([x, y, s]) => {
            ctx.fillStyle = '#b5532a'; ctx.strokeStyle = '#4a1f0c'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.ellipse(x, y - 38 * s, 40 * s, 38 * s, 0, 0, TAU); ctx.fill(); ctx.stroke();
            fillP(ctx, '#8a3a18', () => ctx.ellipse(x, y - 76 * s, 20 * s, 7 * s, 0, 0, TAU));
        });
    }

    // =====================================================================
    //  🏰 Mahal (darbar)
    // =====================================================================
    function palaceSet(ctx, m, t) {
        const c0 = mix('#7a2440', m.sky[1], 0.3), c1 = mix('#3a1028', m.sky[0], 0.35), gold = '#e8b23c';
        // Deewar — teen mehrab ki khidkiyan (peeche aasmaan dikhe)
        const wall = ctx.createLinearGradient(0, 380, 0, GY);
        wall.addColorStop(0, c1); wall.addColorStop(0.55, c0); wall.addColorStop(1, mix(c0, '#000000', 0.35));
        ctx.fillStyle = wall;
        ctx.beginPath();
        ctx.rect(-90, -90, W + 180, GY + 90);
        [230, 540, 850].forEach(cx => { ctx.moveTo(cx - 100, 1070); ctx.lineTo(cx - 100, 800); ctx.arc(cx, 800, 100, Math.PI, 0); ctx.lineTo(cx + 100, 1070); ctx.closePath(); });
        ctx.fill('evenodd');
        [230, 540, 850].forEach(cx => {
            ctx.strokeStyle = gold; ctx.lineWidth = 9;
            ctx.beginPath(); ctx.moveTo(cx - 100, 1070); ctx.lineTo(cx - 100, 800); ctx.arc(cx, 800, 100, Math.PI, 0); ctx.lineTo(cx + 100, 1070); ctx.stroke();
            for (let i = 0; i <= 8; i++) { const a = Math.PI + (i / 8) * Math.PI; fillP(ctx, c0, () => ctx.arc(cx + Math.cos(a) * 100, 800 + Math.sin(a) * 100, 15, 0, TAU)); }
            // Jharokhe ki jaali
            fillP(ctx, mix(c0, '#000000', 0.2), () => ctx.rect(cx - 100, 1016, 200, 54));
            ctx.strokeStyle = gold; ctx.lineWidth = 3;
            for (let x = cx - 84; x <= cx + 84; x += 28) { ctx.beginPath(); ctx.moveTo(x, 1070); ctx.lineTo(x, 1040); ctx.arc(x + 14, 1040, 14, Math.PI, 0); ctx.stroke(); }
            fillP(ctx, gold, () => ctx.rect(cx - 106, 1010, 212, 8));
        });
        // Upar ki patti + jhaalar
        fillP(ctx, mix(c1, '#000000', 0.25), () => ctx.rect(-90, 560, W + 180, 54));
        fillP(ctx, gold, () => { ctx.rect(-90, 556, W + 180, 6); ctx.rect(-90, 612, W + 180, 5); });
        for (let x = -60; x < W + 90; x += 60) fillP(ctx, rgba(gold, 0.75), () => { ctx.moveTo(x, 587); ctx.lineTo(x + 15, 572); ctx.lineTo(x + 30, 587); ctx.lineTo(x + 15, 602); });
        for (let i = 0; i < 6; i++) {
            const x0 = -40 + i * 200, sw = Math.sin(t * 1.2 + i) * 4;
            fillP(ctx, i % 2 ? '#8f1d2c' : '#b3202a', () => { ctx.moveTo(x0, 420); ctx.lineTo(x0 + 200, 420); ctx.lineTo(x0 + 200, 470); ctx.quadraticCurveTo(x0 + 100, 560 + sw, x0, 470); });
            ctx.strokeStyle = gold; ctx.lineWidth = 5;
            ctx.beginPath(); ctx.moveTo(x0, 470); ctx.quadraticCurveTo(x0 + 100, 560 + sw, x0 + 200, 470); ctx.stroke();
            fillP(ctx, gold, () => ctx.arc(x0, 478, 11, 0, TAU));
        }
        // Khambhe
        [70, 385, 695, 1010].forEach(x => {
            const g = ctx.createLinearGradient(x - 36, 0, x + 36, 0);
            g.addColorStop(0, mix(c1, '#000000', 0.2)); g.addColorStop(0.5, mix(c0, '#ffffff', 0.25)); g.addColorStop(1, mix(c1, '#000000', 0.2));
            ctx.fillStyle = g; ctx.fillRect(x - 34, 617, 68, GY - 617 - 20);
            fillP(ctx, gold, () => { ctx.roundRect(x - 46, 617, 92, 26, 6); ctx.roundRect(x - 46, GY - 52, 92, 34, 6); });
            ctx.strokeStyle = rgba(gold, 0.4); ctx.lineWidth = 3;
            [-14, 0, 14].forEach(dx => { ctx.beginPath(); ctx.moveTo(x + dx, 650); ctx.lineTo(x + dx, GY - 58); ctx.stroke(); });
        });
        // Latakte deepak
        [230, 850].forEach((x, i) => {
            const sw = Math.sin(t * 1.3 + i * 2) * 5;
            ctx.strokeStyle = gold; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(x, 617); ctx.lineTo(x + sw, 706); ctx.stroke();
            glowDisc(ctx, x + sw, 730, 130, '#ffc56b', 0.5 + 0.08 * Math.sin(t * 9 + i));
            fillP(ctx, gold, () => { ctx.moveTo(x + sw - 22, 706); ctx.lineTo(x + sw + 22, 706); ctx.lineTo(x + sw + 14, 752); ctx.lineTo(x + sw - 14, 752); });
            fillP(ctx, '#fff3a8', () => ctx.roundRect(x + sw - 11, 714, 22, 30, 5));
        });
        // Farsh (sangmarmar) + laal kaaleen
        slabFloor(ctx, GY - 24, mix('#8a4a5a', m.sky[2], 0.25), '#12080e', 'rgba(255,220,160,0.14)');
        fillP(ctx, '#a61e2c', () => { ctx.moveTo(430, GY - 24); ctx.lineTo(650, GY - 24); ctx.lineTo(830, H + 90); ctx.lineTo(250, H + 90); });
        ctx.strokeStyle = gold; ctx.lineWidth = 6;
        ctx.beginPath(); ctx.moveTo(444, GY - 24); ctx.lineTo(276, H + 90); ctx.moveTo(636, GY - 24); ctx.lineTo(804, H + 90); ctx.stroke();
        // Sinhasan (chabutre par) + chhatra
        fillP(ctx, mix(c0, '#000000', 0.3), () => { ctx.rect(380, GY - 58, 320, 36); ctx.rect(412, GY - 92, 256, 36); });
        fillP(ctx, gold, () => { ctx.rect(380, GY - 60, 320, 6); ctx.rect(412, GY - 94, 256, 6); });
        const tg = ctx.createLinearGradient(450, 0, 630, 0);
        tg.addColorStop(0, '#b5760c'); tg.addColorStop(0.5, '#ffe08a'); tg.addColorStop(1, '#b5760c');
        fillP(ctx, tg, () => ctx.roundRect(448, 1010, 184, GY - 1104, [92, 92, 8, 8]));
        fillP(ctx, '#8f1d2c', () => ctx.roundRect(470, 1036, 140, GY - 1140, [70, 70, 6, 6]));
        fillP(ctx, '#c8323e', () => ctx.roundRect(462, GY - 132, 156, 38, 10));
        fillP(ctx, '#e0443e', () => ctx.arc(540, 1024, 12, 0, TAU));
        ctx.strokeStyle = gold; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(540, 1010); ctx.lineTo(540, 950); ctx.stroke();
        fillP(ctx, '#b3202a', () => { ctx.moveTo(446, 958); ctx.quadraticCurveTo(540, 878, 634, 958); ctx.quadraticCurveTo(540, 936, 446, 958); });
        ctx.strokeStyle = gold; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(446, 958); ctx.quadraticCurveTo(540, 936, 634, 958); ctx.stroke();
        fillP(ctx, gold, () => ctx.arc(540, 906, 9, 0, TAU));
    }

    // =====================================================================
    //  ☁️ Devlok
    // =====================================================================
    function devlokFar(ctx, m, t) {
        glowDisc(ctx, 540, 760, 760, '#ffe08a', 0.5);
        ctx.save();
        ctx.translate(540, 780); ctx.rotate(t * 0.05);
        ctx.fillStyle = 'rgba(255,236,170,0.09)';
        for (let k = 0; k < 20; k++) { ctx.rotate(TAU / 20); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-46, -1100); ctx.lineTo(46, -1100); ctx.fill(); }
        ctx.restore();
        // Door ka sunehra mahal (dhundh me)
        const c = rgba('#ffe7ae', 0.55);
        fillP(ctx, c, () => { ctx.rect(250, 1010, 580, 140); ctx.arc(540, 1010, 130, Math.PI, 0); ctx.arc(330, 1010, 74, Math.PI, 0); ctx.arc(750, 1010, 74, Math.PI, 0); });
        [[540, 880, 60], [330, 936, 40], [750, 936, 40]].forEach(([x, y, l]) => { fillP(ctx, c, () => { ctx.moveTo(x - 9, y); ctx.lineTo(x, y - l); ctx.lineTo(x + 9, y); }); });
    }
    function cloudBank(ctx, y, c, t, sp, seed) {
        const pts = [];
        for (let i = 0; i < 9; i++) {
            const x = -120 + i * 165 + Math.sin(t * sp + i * 1.9 + seed) * 16;
            pts.push([x, y + ((i * 37 + seed * 11) % 40), 96 + ((i * 53 + seed * 7) % 44)]);
        }
        blob(ctx, c, pts);
        ctx.fillStyle = c; ctx.fillRect(-120, y + 40, W + 240, H - y + 120);
    }
    function devlokSet(ctx, m, t) {
        cloudBank(ctx, 1170, rgba(mix('#fff0cf', m.sky[2], 0.35), 0.75), t, 0.25, 1);
        // Swarna toran (dwaar) — kirdaaron ka frame
        const gold = ctx.createLinearGradient(0, 480, 0, GY);
        gold.addColorStop(0, '#fff0b8'); gold.addColorStop(0.5, '#f2b632'); gold.addColorStop(1, '#c98a16');
        [110, 970].forEach(x => {
            ctx.fillStyle = gold; ctx.fillRect(x - 34, 700, 68, GY - 700);
            fillP(ctx, '#ffe9a8', () => { ctx.roundRect(x - 50, 676, 100, 30, 8); ctx.roundRect(x - 50, GY - 70, 100, 40, 8); });
            ctx.strokeStyle = 'rgba(160,100,10,0.45)'; ctx.lineWidth = 3;
            [-14, 0, 14].forEach(dx => { ctx.beginPath(); ctx.moveTo(x + dx, 712); ctx.lineTo(x + dx, GY - 76); ctx.stroke(); });
        });
        ctx.strokeStyle = gold; ctx.lineWidth = 44; ctx.lineCap = 'butt';
        ctx.beginPath(); ctx.moveTo(110, 700); ctx.quadraticCurveTo(540, 400, 970, 700); ctx.stroke();
        ctx.strokeStyle = 'rgba(160,100,10,0.5)'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(110, 722); ctx.quadraticCurveTo(540, 424, 970, 722); ctx.stroke();
        for (let i = 1; i < 12; i++) {
            const u = i / 12, x = (1 - u) * (1 - u) * 110 + 2 * u * (1 - u) * 540 + u * u * 970, y = (1 - u) * (1 - u) * 700 + 2 * u * (1 - u) * 400 + u * u * 700;
            const sw = Math.sin(t * 1.6 + i) * 5;
            ctx.strokeStyle = '#ffd36b'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(x, y + 22); ctx.lineTo(x + sw, y + 62); ctx.stroke();
            fillP(ctx, i % 2 ? '#ff9ec2' : '#fff3a8', () => ctx.arc(x + sw, y + 70, 10, 0, TAU));
        }
        fillP(ctx, '#fff3a8', () => ctx.arc(540, 528, 26, 0, TAU));
        glowDisc(ctx, 540, 528, 120, '#fff3a8', 0.6);
        // Baadalon ka farsh
        cloudBank(ctx, GY - 6, mix('#fff6e0', m.sky[2], 0.22), t, 0.35, 4);
        cloudBank(ctx, GY + 90, mix('#ffe9c4', m.sky[1], 0.4), t, 0.45, 9);
        const fade = ctx.createLinearGradient(0, GY + 120, 0, H);
        fade.addColorStop(0, rgba(m.sky[0], 0)); fade.addColorStop(1, rgba(m.sky[0], 0.75));
        ctx.fillStyle = fade; ctx.fillRect(-120, GY + 120, W + 240, H - GY);
    }

    const STAGES = {
        peepal_night: { set: peepalSet, fg: fgGrass, hollow: true },
        forest:       { far: forestFar, set: forestSet, fg: fgGrass },
        ashram:       { set: ashramSet, fg: fgGrass },
        temple_night: { set: templeSet, bellTop: 914 },
        temple_day:   { set: templeSet, bellTop: 914 },
        river:        { far: riverFar, set: riverSet },
        palace:       { set: palaceSet, indoor: true },
        devlok:       { far: devlokFar, set: devlokSet },
    };

    // =====================================================================
    //  🗿 Manch ki vastuein
    // =====================================================================
    const GROUND_OBJ = ['shivling', 'diya', 'tulsi', 'havan', 'kalash', 'baby_glow'];
    const POURABLE = ['shivling', 'tulsi'];
    /** Engine ke "hero" chitra (shivling / diya / kalash / tulsi) chhote karke manch par. Lautata hai upar ka sira (y). */
    function heroObject(ctx, kind, x, t, s, baseDy, topDy) {
        fillP(ctx, 'rgba(0,0,0,0.3)', () => ctx.ellipse(x, GY + 6, 150 * s, 20 * s, 0, 0, TAU));
        if (!heroes || !heroes[kind]) return GY - 120;
        ctx.save();
        ctx.translate(x, GY); ctx.scale(s, s);
        heroes[kind](ctx, 0, baseDy, t);
        ctx.restore();
        return GY + topDy * s;
    }
    function havan(ctx, x, t) {
        glowDisc(ctx, x, GY - 110, 300, '#ff8a1a', 0.42);
        fillP(ctx, 'rgba(0,0,0,0.3)', () => ctx.ellipse(x, GY + 6, 170, 20, 0, 0, TAU));
        [[150, 0, 36, '#8b3e1f'], [124, 36, 32, '#a34a24'], [98, 68, 28, '#bd5a2c']].forEach(([hw, dy, hh, c]) => {
            ctx.fillStyle = c; ctx.strokeStyle = '#3a1608'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.roundRect(x - hw, GY - dy - hh, hw * 2, hh, 6); ctx.fill(); ctx.stroke();
        });
        ctx.strokeStyle = '#ffd23f'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(x - 110, GY - 18); ctx.lineTo(x + 110, GY - 18); ctx.stroke();
        ctx.strokeStyle = '#5a3418'; ctx.lineWidth = 12; ctx.lineCap = 'round';
        [[-70, 46], [-20, -52], [40, 58]].forEach(([a, b]) => { ctx.beginPath(); ctx.moveTo(x + a, GY - 98); ctx.lineTo(x + b, GY - 112); ctx.stroke(); });
        [[-40, 1.6, 0], [0, 2.9, 1.3], [40, 1.8, 2.1], [-18, 2.2, 3.4], [20, 2.3, 4.2]].forEach(([dx, s, ph]) => flame(ctx, x + dx, GY - 100, s, t, ph));
        for (let i = 0; i < 10; i++) {
            const p = (t * 0.55 + i * 0.137) % 1;
            fillP(ctx, `rgba(255,${Math.round(200 - p * 90)},90,${(1 - p) * 0.9})`, () => ctx.arc(x + Math.sin(i * 2.4 + t * 1.3) * 60 * p + (i - 4.5) * 10, GY - 190 - p * 300, 3.6 - p * 2.2, 0, TAU));
        }
        return GY - 220;
    }
    function babyGlow(ctx, x, t) {
        const y = GY - 6;
        glowDisc(ctx, x, y - 60, 240 + Math.sin(t * 3) * 16, '#ffe082', 0.6);
        fillP(ctx, 'rgba(0,0,0,0.28)', () => ctx.ellipse(x, GY + 8, 130, 18, 0, 0, TAU));
        // Tokri
        ctx.fillStyle = '#b07a3a'; ctx.strokeStyle = '#5a3414'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(x - 118, y - 66); ctx.quadraticCurveTo(x, y + 44, x + 118, y - 66); ctx.closePath(); ctx.fill(); ctx.stroke();
        ctx.strokeStyle = 'rgba(90,52,20,0.55)'; ctx.lineWidth = 3;
        for (let k = -3; k <= 3; k++) { ctx.beginPath(); ctx.moveTo(x + k * 30, y - 64); ctx.quadraticCurveTo(x + k * 26, y - 30, x + k * 18, y - 12 + Math.abs(k) * -6); ctx.stroke(); }
        // Kapde me lipta shishu
        ctx.fillStyle = '#ffd66e'; ctx.strokeStyle = '#a8701c'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.ellipse(x - 16, y - 78, 84, 36, -0.06, 0, TAU); ctx.fill(); ctx.stroke();
        ctx.strokeStyle = '#e09a2b'; ctx.lineWidth = 3;
        [-56, -22, 12].forEach(dx => { ctx.beginPath(); ctx.moveTo(x + dx, y - 108); ctx.quadraticCurveTo(x + dx + 18, y - 78, x + dx + 4, y - 48); ctx.stroke(); });
        ctx.fillStyle = '#f8d0a8'; ctx.strokeStyle = '#b9774a'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(x + 62, y - 92, 34, 0, TAU); ctx.fill(); ctx.stroke();
        fillP(ctx, '#1d1410', () => ctx.arc(x + 64, y - 100, 33, -Math.PI * 0.95, -0.1));
        ctx.strokeStyle = '#2b1a12'; ctx.lineWidth = 3; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.arc(x + 52, y - 88, 6, 0.2, Math.PI - 0.2); ctx.stroke();
        ctx.beginPath(); ctx.arc(x + 76, y - 88, 6, 0.2, Math.PI - 0.2); ctx.stroke();
        ctx.strokeStyle = '#b5383a'; ctx.beginPath(); ctx.arc(x + 64, y - 78, 7, 0.3, Math.PI - 0.3); ctx.stroke();
        for (let i = 0; i < 6; i++) {
            const a = t * 0.9 + i * (TAU / 6), r = 150 + Math.sin(t * 2 + i) * 16;
            fillP(ctx, rgba('#fff6c8', 0.5 + 0.4 * Math.sin(t * 3 + i * 2)), () => ctx.arc(x + Math.cos(a) * r, y - 70 + Math.sin(a) * r * 0.55, 4, 0, TAU));
        }
        return y - 120;
    }
    /** Latakti peetal ki ghanti. frame = lakdi ka toran (jahan mandir nahi). ring = zor se bajti + tarangein. */
    function bigBell(ctx, x, top, t, ring, frame) {
        if (frame) {
            const g = ctx.createLinearGradient(0, top - 40, 0, GY);
            g.addColorStop(0, '#8a5a30'); g.addColorStop(1, '#3a2210');
            ctx.fillStyle = g;
            [x - 190, x + 150].forEach(px => ctx.fillRect(px, top - 10, 40, GY - top + 14));
            fillP(ctx, '#6b4220', () => ctx.roundRect(x - 230, top - 44, 460, 44, 10));
            fillP(ctx, '#e8b23c', () => { ctx.rect(x - 230, top - 8, 460, 6); ctx.arc(x - 210, top - 22, 9, 0, TAU); ctx.arc(x + 210, top - 22, 9, 0, TAU); });
        }
        const ang = Math.sin(t * (ring ? 7 : 1.7)) * (ring ? 0.3 : 0.06);
        ctx.save();
        ctx.translate(x, top); ctx.rotate(ang);
        ctx.strokeStyle = '#e8c56b'; ctx.lineWidth = 6; ctx.setLineDash([10, 6]);
        ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(0, 62); ctx.stroke(); ctx.setLineDash([]);
        const g = ctx.createLinearGradient(-66, 0, 66, 0);
        g.addColorStop(0, '#8a5a12'); g.addColorStop(0.42, '#ffe08a'); g.addColorStop(0.7, '#e8a82c'); g.addColorStop(1, '#8a5a12');
        ctx.fillStyle = g; ctx.strokeStyle = '#5c3408'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(-15, 62); ctx.quadraticCurveTo(-20, 104, -62, 158); ctx.lineTo(62, 158); ctx.quadraticCurveTo(20, 104, 15, 62); ctx.closePath(); ctx.fill(); ctx.stroke();
        ctx.beginPath(); ctx.roundRect(-70, 152, 140, 18, 9); ctx.fill(); ctx.stroke();
        fillP(ctx, '#f2b632', () => ctx.arc(0, 58, 12, 0, TAU));
        fillP(ctx, '#6b4510', () => ctx.arc(-ang * 60, 184, 13, 0, TAU));
        ctx.restore();
        if (ring) {
            for (let w = 0; w < 3; w++) {
                const ph = (t * 1.3 + w / 3) % 1;
                ctx.strokeStyle = rgba('#ffd56b', (1 - ph) * 0.6); ctx.lineWidth = 5;
                ctx.beginPath(); ctx.arc(x, top + 150, 90 + ph * 190, 0, TAU); ctx.stroke();
            }
        }
    }
    function owlEyes(ctx, x, y, s, t) {
        const a = 0.7 + 0.3 * Math.sin(t * 2.5), blink = (t % 3.1) > 2.95;
        ctx.save();
        ctx.translate(x, y); ctx.scale(s, s);
        [-26, 26].forEach(ex => {
            glowDisc(ctx, ex, 0, 40, '#ff981a', 0.7 * a);
            if (blink) { ctx.strokeStyle = '#ffb838'; ctx.lineWidth = 4; ctx.beginPath(); ctx.moveTo(ex - 12, 0); ctx.lineTo(ex + 12, 0); ctx.stroke(); return; }
            fillP(ctx, '#ffc24a', () => ctx.ellipse(ex, 0, 13, 10, 0, 0, TAU));
            fillP(ctx, '#2b1204', () => ctx.ellipse(ex, 0, 4, 8, 0, 0, TAU));
        });
        ctx.restore();
    }
    function owl(ctx, x, y, s, t) {
        const tilt = Math.sin(t * 1.4) * 0.07, blink = ((t + 0.8) % 2.9) > 2.76;
        ctx.save();
        ctx.translate(x, y); ctx.scale(s, s); ctx.rotate(tilt);
        glowDisc(ctx, 0, 0, 130, '#ffcf66', 0.26);
        ctx.strokeStyle = '#2a170a'; ctx.lineWidth = 3.5;
        const bg = ctx.createLinearGradient(-54, 0, 54, 0);
        bg.addColorStop(0, '#7a4a1a'); bg.addColorStop(0.5, '#b8762c'); bg.addColorStop(1, '#7a4a1a');
        ctx.fillStyle = bg; ctx.beginPath(); ctx.ellipse(0, 14, 56, 70, 0, 0, TAU); ctx.fill(); ctx.stroke();
        fillP(ctx, '#edd5a6', () => ctx.ellipse(0, 34, 35, 42, 0, 0, TAU));
        ctx.strokeStyle = 'rgba(150,100,40,0.6)'; ctx.lineWidth = 3;
        [[-12, 22], [12, 22], [0, 40], [-14, 54], [14, 54]].forEach(([dx, dy]) => { ctx.beginPath(); ctx.arc(dx, dy, 7, 0.2, Math.PI - 0.2); ctx.stroke(); });
        ctx.strokeStyle = '#2a170a'; ctx.lineWidth = 3.5;
        fillP(ctx, '#9e6224', () => { ctx.moveTo(-46, -50); ctx.lineTo(-56, -84); ctx.lineTo(-22, -64); ctx.moveTo(46, -50); ctx.lineTo(56, -84); ctx.lineTo(22, -64); });
        ctx.fillStyle = '#b8762c'; ctx.beginPath(); ctx.ellipse(0, -34, 50, 40, 0, 0, TAU); ctx.fill(); ctx.stroke();
        [-21, 21].forEach(ex => {
            ctx.fillStyle = '#f6c85e'; ctx.beginPath(); ctx.arc(ex, -34, 20, 0, TAU); ctx.fill(); ctx.stroke();
            if (blink) { ctx.beginPath(); ctx.moveTo(ex - 13, -34); ctx.quadraticCurveTo(ex, -28, ex + 13, -34); ctx.stroke(); return; }
            fillP(ctx, '#ffe36e', () => ctx.arc(ex, -34, 13, 0, TAU));
            fillP(ctx, '#0c0806', () => ctx.arc(ex + 1, -34, 7, 0, TAU));
            fillP(ctx, '#ffffff', () => ctx.arc(ex + 4, -38, 2.6, 0, TAU));
        });
        ctx.fillStyle = '#e87a1c'; ctx.beginPath(); ctx.moveTo(-8, -22); ctx.lineTo(8, -22); ctx.lineTo(0, -8); ctx.closePath(); ctx.fill(); ctx.stroke();
        ctx.restore();
    }
    /** Ullu / aankhen: khokhle me (peepal) ya ek daal par (baaki manch). mode: 'owl' | 'eyes' | 'reveal' (pehle aankhen, phir ullu). */
    function perch(ctx, mode, hollow, local, t) {
        const [x, y] = HOLLOW;
        if (!hollow) {
            ctx.strokeStyle = '#4a2f1e'; ctx.lineWidth = 34; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(-60, y + 150); ctx.quadraticCurveTo(300, y + 70, x + 150, y + 96); ctx.stroke();
            [[x + 120, y + 96], [x - 150, y + 92]].forEach(([lx, ly], i) => leaf(ctx, lx, ly, 0.8, Math.sin(t * 1.3 + i) * 0.2, i ? '#2f6a34' : '#86b34a'));
        }
        if (mode === 'eyes' || (mode === 'reveal' && local < 1.0)) { owlEyes(ctx, x, y - 6, 1.5, t); return; }
        const pop = mode === 'reveal' ? easeBack((local - 1.0) / 0.4) : 1;
        if (pop > 0.01) owl(ctx, x, y + (hollow ? 6 : 12), 1.5 * pop, t);
    }

    // =====================================================================
    //  🧍 Kirdaar (ReelDeities SVG + chehre / haath ke overlay)
    // =====================================================================
    const ACT_H = 590, VB_FEET = 552;                 // SVG viewBox 400×590, pair y ≈ 552
    const FACE = {                                    // aankh / munh (viewBox coords) — build-deities.cjs ke face()
        std:     { ey: 158, gap: 30, sz: 1,    my: 202, patch: null },
        hanuman: { ey: 148, gap: 30, sz: 0.95, my: 205, patch: '#f8c890' },
        ganesh:  { ey: 146, gap: 34, sz: 0.75, my: null, patch: null },
    };
    const HAND = { carry: [328, 306], rest: [200, 296] };
    // SVG ko har frame vector se banana mehenga hai (3 kirdaar × 30 fps) — ek baar bitmap bana kar wahi chipkate hain.
    // Bitmap canvas ke hisaab se: video / preview (≤ 720 chauda) ke liye 640 px, cover (1080) ke liye 900 px — zoom ke baad bhi ~1:1.
    const sprites = new Map();
    const bigCanvas = ctx => ctx.canvas.width > 760;   // cover / jaanch (1080) — video 720, preview 540
    function sprite(ctx, key, variant) {
        const img = D() ? D().image(key, variant) : null;
        if (!img) return null;
        const hgt = bigCanvas(ctx) ? 900 : 640, id = hgt + '|' + img.src;   // roop load na hua ho to image() khada wala deta hai — key = asli src
        let c = sprites.get(id);
        if (!c) {
            if (sprites.size > 60) sprites.clear();      // lambe session me memory na badhti jaye
            c = document.createElement('canvas');
            c.width = Math.round(hgt * 400 / 590); c.height = hgt;
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            sprites.set(id, c);
        }
        return c;
    }
    const metaOf = key => (D() && D().info(key)) || {};
    const isDeity = key => metaOf(key).type === 'deity';
    /** viewBox (vx, vy) → manch ke coords (kirdaar ke pair (x, y) par, k = scale). Bachche SVG me 0.86 chhote hain. */
    function toStage(a, vx, vy) {
        const meta = metaOf(a.key);
        if (meta.kid) { vx = 200 + (vx - 200) * 0.86; vy = VB_FEET + (vy - VB_FEET) * 0.86; }
        return [a.x + (a.flip ? -1 : 1) * (vx - 200) * a.k, a.y - (VB_FEET - vy) * a.k];
    }

    function faceFx(ctx, meta, { closed, talk, tears, t }) {
        const F = FACE[meta.face] || FACE.std, skin = meta.skin || '#f8d0a8';
        if (closed && meta.eyes !== 'calm') {
            [-1, 1].forEach(sx => {
                const x = 200 + sx * F.gap, w = 20 * F.sz, hh = 13 * F.sz;
                fillP(ctx, skin, () => ctx.ellipse(x, F.ey - 2, w + 4, hh + 5, 0, 0, TAU));
                ctx.strokeStyle = '#2b1a12'; ctx.lineWidth = 4; ctx.lineCap = 'round';
                ctx.beginPath(); ctx.moveTo(x - w + 1, F.ey); ctx.quadraticCurveTo(x, F.ey + 10 * F.sz, x + w - 1, F.ey); ctx.stroke();
            });
        }
        if (tears) {
            [-1, 1].forEach((sx, i) => {
                const x = 200 + sx * (F.gap + 4);
                for (let d = 0; d < 2; d++) {
                    const p = (t * 0.9 + d * 0.5 + i * 0.27) % 1;
                    fillP(ctx, `rgba(170,225,255,${0.95 * (1 - p * 0.6)})`, () => {
                        const y = F.ey + 14 + p * 62;
                        ctx.moveTo(x, y - 9); ctx.quadraticCurveTo(x + 7, y + 3, x, y + 7); ctx.quadraticCurveTo(x - 7, y + 3, x, y - 9);
                    });
                }
            });
        }
        if (talk != null && F.my != null) {
            fillP(ctx, F.patch || skin, () => ctx.ellipse(200, F.my, 20, 8.5, 0, 0, TAU));
            ctx.fillStyle = '#7a1d22'; ctx.strokeStyle = '#4a0f14'; ctx.lineWidth = 2;
            ctx.beginPath(); ctx.ellipse(200, F.my, 11 - talk * 2, 2.4 + talk * 6.4, 0, 0, TAU); ctx.fill(); ctx.stroke();
            if (talk > 0.45) fillP(ctx, '#e8727a', () => ctx.ellipse(200, F.my + 2 + talk * 2.4, 5.5, 2.4 * talk, 0, 0, TAU));
            if (meta.fangs) fillP(ctx, '#fffaf0', () => { ctx.moveTo(188, F.my - 4); ctx.lineTo(193, F.my + 7); ctx.lineTo(198, F.my - 3); ctx.moveTo(202, F.my - 3); ctx.lineTo(207, F.my + 7); ctx.lineTo(212, F.my - 4); });
        }
    }

    /** Haath ki vastu — viewBox coords me, haath (hx, hy) par. */
    function handItem(ctx, kind, hx, hy, t, pour) {
        if (kind === 'lantern') {
            const sw = Math.sin(t * 2.6) * 0.13;
            ctx.save(); ctx.translate(hx, hy + 6); ctx.rotate(sw);
            glowDisc(ctx, 0, 62, 190, '#ffcf5c', 0.5 + 0.06 * Math.sin(t * 11));
            ctx.strokeStyle = '#5c3c1e'; ctx.lineWidth = 4; ctx.beginPath(); ctx.arc(0, 16, 16, Math.PI, 0); ctx.stroke();
            ctx.fillStyle = '#8b572a'; ctx.strokeStyle = '#24140a'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.roundRect(-22, 16, 44, 13, 5); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#ffe585'; ctx.beginPath(); ctx.roundRect(-19, 29, 38, 52, 7); ctx.fill(); ctx.stroke();
            ctx.strokeStyle = 'rgba(36,20,10,0.6)'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.moveTo(-6, 29); ctx.lineTo(-6, 81); ctx.moveTo(6, 29); ctx.lineTo(6, 81); ctx.stroke();
            flame(ctx, 0, 72, 0.72, t, 1.1);
            ctx.fillStyle = '#6e4219'; ctx.strokeStyle = '#24140a'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.roundRect(-25, 81, 50, 12, 5); ctx.fill(); ctx.stroke();
            ctx.restore();
        } else if (kind === 'diya') {
            glowDisc(ctx, hx, hy - 30, 150, '#ffcf5c', 0.42);
            smallDiya(ctx, hx, hy - 16, 1.15, t, 2.2);
        } else if (kind === 'lota') {
            ctx.save(); ctx.translate(hx + 6, hy - 14); ctx.rotate(0.25 + 0.65 * pour);
            ctx.fillStyle = '#d98a3a'; ctx.strokeStyle = '#6b3a14'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(-17, -22); ctx.quadraticCurveTo(-34, 6, -12, 22); ctx.lineTo(12, 22); ctx.quadraticCurveTo(34, 6, 17, -22); ctx.closePath(); ctx.fill(); ctx.stroke();
            fillP(ctx, '#f2b05a', () => ctx.ellipse(0, -22, 21, 7, 0, 0, TAU));
            ctx.stroke();
            ctx.strokeStyle = '#ffd98a'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(-22, 2); ctx.quadraticCurveTo(0, 10, 22, 2); ctx.stroke();
            ctx.restore();
        } else if (kind === 'ghanti') {
            const a = Math.sin(t * 13) * 0.5;
            ctx.save(); ctx.translate(hx, hy + 8); ctx.rotate(a);
            ctx.fillStyle = '#e8b23c'; ctx.strokeStyle = '#5c3408'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.roundRect(-5, -8, 10, 20, 4); ctx.fill(); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(-9, 12); ctx.quadraticCurveTo(-12, 34, -32, 52); ctx.lineTo(32, 52); ctx.quadraticCurveTo(12, 34, 9, 12); ctx.closePath(); ctx.fill(); ctx.stroke();
            fillP(ctx, '#6b4510', () => ctx.arc(-a * 20, 60, 7, 0, TAU));
            ctx.restore();
            for (let w = 0; w < 2; w++) {
                const ph = (t * 1.6 + w / 2) % 1;
                ctx.strokeStyle = rgba('#ffd56b', (1 - ph) * 0.7); ctx.lineWidth = 4;
                ctx.beginPath(); ctx.arc(hx, hy + 44, 44 + ph * 80, -0.9, 0.9); ctx.stroke();
                ctx.beginPath(); ctx.arc(hx, hy + 44, 44 + ph * 80, Math.PI - 0.9, Math.PI + 0.9); ctx.stroke();
            }
        }
    }

    /**
     * Ek kirdaar. a = { key, x, y, h, action, enter, speaking, hand, flip, ph }
     * action: idle | talk | explain | curious | pray | bless | weeping | meditate | offer_jal | ring_bell
     * enter:  'walk' (baahar se chal kar) | 'appear' (roshni me prakat) | null
     * Lautata hai manch ke coords: { x, top, head, hand, alpha } (bubble / dhara / aashirvaad ke liye).
     */
    function actor(ctx, a, local, t) {
        const meta = metaOf(a.key), deity = meta.type === 'deity';
        const sit = a.action === 'meditate';
        const variant = sit ? 'sit' : (a.hand ? 'carry' : '');
        const img = sprite(ctx, a.key, variant);
        const gotVariant = !!(variant && D() && D().has(a.key, variant));
        const k = a.h / 590;
        let x = a.x, hop = 0, alpha = 1, pop = 1, lean = 0, sqy = 1, lift = 0;

        if (a.enter === 'walk') {
            const p = easeOut(clamp(local / 1.0));
            x = lerp(a.x < 560 ? -220 : W + 220, a.x, p);
            hop = p < 1 ? Math.abs(Math.sin(local * 9.5)) * 22 : 0;
            lean = (a.x < 560 ? 1 : -1) * 0.05 * (1 - p);
        } else if (a.enter === 'appear') {
            const p = clamp(local / 0.9);
            alpha = clamp(p * 1.4); pop = lerp(0.72, 1, easeBack(p));
            const [cx0, cy0] = [a.x, a.y - 300 * k];
            glowDisc(ctx, cx0, cy0, a.h * 0.9, '#ffe9a8', (1 - p) * 0.85);
            if (p < 1) {
                ctx.save(); ctx.translate(cx0, cy0); ctx.rotate(local * 1.2);
                ctx.fillStyle = rgba('#fff3c4', 0.35 * (1 - p));
                for (let r = 0; r < 14; r++) { ctx.rotate(TAU / 14); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-22, -a.h * (0.5 + p * 0.7)); ctx.lineTo(22, -a.h * (0.5 + p * 0.7)); ctx.fill(); }
                ctx.restore();
            }
        }
        // Chaal-dhaal
        const br = Math.sin(t * 1.7 + a.ph);
        sqy = 1 + 0.008 * br;
        if (a.speaking) { lean += Math.sin(t * 4.6 + a.ph) * 0.014; sqy += 0.006 * Math.sin(t * 9.2 + a.ph); }
        if (a.action === 'explain') sqy -= 0.014 * Math.max(0, Math.sin(t * 2.6 + a.ph));
        if (a.action === 'curious') lean += Math.sin(t * 1.5 + a.ph) * 0.045;
        if (a.action === 'pray' || a.action === 'offer_jal') sqy -= 0.022 * (0.5 + 0.5 * Math.sin(t * 1.3 + a.ph));
        if (a.action === 'weeping') { lift = -Math.abs(Math.sin(t * 5.4)) * 4; lean -= 0.03; }
        if (a.action === 'ring_bell') hop += Math.abs(Math.sin(t * 7)) * 8;
        if (a.action === 'bless' || deity) lift += 6 + Math.sin(t * 1.5 + a.ph) * 5;
        if (sit) lift = Math.sin(t * 1.2 + a.ph) * 3;

        ctx.save();
        ctx.globalAlpha *= alpha;
        // Peeche ki roshni
        if (deity) {
            const [gx, gy] = [x, a.y - 400 * k];
            glowDisc(ctx, gx, gy, a.h * 0.62, '#ffd875', 0.3 + 0.06 * Math.sin(t * 2.2 + a.ph));
            ctx.save(); ctx.translate(gx, gy); ctx.rotate(t * 0.18 + a.ph);
            ctx.fillStyle = 'rgba(255,224,130,0.10)';
            for (let r = 0; r < 16; r++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-a.h * 0.045, -a.h * 0.62); ctx.lineTo(a.h * 0.045, -a.h * 0.62); ctx.fill(); }
            ctx.restore();
        }
        if (a.action === 'bless') glowDisc(ctx, x, a.y - 330 * k, a.h * 0.55, '#ffe58f', 0.34 + 0.1 * Math.sin(t * 3));
        if (sit) {
            for (let r = 0; r < 3; r++) {
                const ph = (t * 0.32 + r / 3) % 1;
                ctx.strokeStyle = rgba('#ffe08a', (1 - ph) * 0.55); ctx.lineWidth = 5;
                ctx.beginPath(); ctx.arc(x, a.y - 250 * k, (120 + ph * 250) * k, 0, TAU); ctx.stroke();
            }
            glowDisc(ctx, x, a.y - 250 * k, a.h * 0.6, '#ffd875', 0.32);
        }
        if (a.speaking) glowDisc(ctx, x, a.y - 300 * k, a.h * 0.46, '#fff0c0', 0.16);
        // Parchhai
        fillP(ctx, 'rgba(0,0,0,0.3)', () => ctx.ellipse(x, a.y + 6, a.h * (sit ? 0.27 : 0.2), 15, 0, 0, TAU));

        if (img) {
            ctx.save();
            ctx.translate(x, a.y - hop - lift);
            ctx.rotate(lean);
            ctx.scale((a.flip ? -1 : 1) * pop, pop * sqy);
            ctx.scale(k, k); ctx.translate(-200, -VB_FEET);
            if (bigCanvas(ctx)) ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(img, 0, -30, 400, 590);
            // Chehra + haath (viewBox coords; baitha roop neeche sarka hota hai, bachche 0.86)
            ctx.save();
            if (sit && gotVariant) ctx.translate(0, meta.sit || 0);
            if (meta.kid) { ctx.translate(200, VB_FEET); ctx.scale(0.86, 0.86); ctx.translate(-200, -VB_FEET); }
            const blink = ((t + a.ph * 0.9) % 3.3) > 3.16;
            const closed = !(sit && gotVariant) && (blink || a.action === 'weeping' || sit);
            const talk = a.speaking && local > 0.3
                ? (Math.sin(t * 3.1 + a.ph) > -0.55 ? 0.25 + 0.75 * Math.abs(Math.sin(t * 10.5 + a.ph)) : 0.08)
                : null;
            faceFx(ctx, meta, { closed, talk, tears: a.action === 'weeping', t });
            if (a.hand) {
                const [hx, hy] = gotVariant ? HAND.carry : HAND.rest;
                handItem(ctx, a.hand, hx, hy, t, a.pour || 0);
            }
            ctx.restore();
            ctx.restore();
        }
        ctx.restore();

        const eff = { ...a, x };
        const head = toStage(eff, 200, sit ? 150 + (gotVariant ? meta.sit || 0 : 0) : 150);
        const top = toStage(eff, 200, (sit && gotVariant ? (meta.sit || 0) : 0) + (deity ? 20 : 56));
        const hand = toStage(eff, ...(a.hand && gotVariant ? HAND.carry : HAND.rest));
        return { x, head: [head[0], head[1] - hop - lift], top: top[1] - hop - lift, hand: [hand[0], hand[1] - hop - lift], alpha };
    }

    /** Sir ke upar "?" (jigyasa) ya ॐ (dhyan). */
    function headMark(ctx, kind, x, y, local, t) {
        const p = easeBack((local - 0.5) / 0.4);
        if (p <= 0.01) return;
        ctx.save();
        ctx.translate(x, y - 34 + Math.sin(t * 2.4) * 6); ctx.scale(p, p);
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        if (kind === '?') {
            ctx.rotate(Math.sin(t * 2.1) * 0.12);
            ctx.font = K.font(110);
            ctx.lineJoin = 'round'; ctx.strokeStyle = 'rgba(30,14,4,0.9)'; ctx.lineWidth = 14;
            ctx.strokeText('?', 0, 0);
            ctx.fillStyle = '#ffd24c'; ctx.fillText('?', 0, 0);
        } else {
            glowDisc(ctx, 0, 0, 90, '#ffe08a', 0.5);
            ctx.globalAlpha *= 0.75 + 0.25 * Math.sin(t * 2);
            ctx.font = K.font(84);
            ctx.fillStyle = '#fff1c1'; ctx.fillText('ॐ', 0, 0);
        }
        ctx.restore();
    }
    /** Aashirvaad: sunehre kan ek kirdaar se doosre tak behte hain. */
    function blessFlow(ctx, from, to, t) {
        const mx = (from[0] + to[0]) / 2, my = Math.min(from[1], to[1]) - 150;
        for (let i = 0; i < 9; i++) {
            const u = (t * 0.42 + i / 9) % 1, v = 1 - u;
            const x = v * v * from[0] + 2 * u * v * mx + u * u * to[0], y = v * v * from[1] + 2 * u * v * my + u * u * to[1];
            const r = 4 + 5 * Math.sin(u * Math.PI);
            glowDisc(ctx, x, y, r * 4.5, '#ffe08a', 0.5 * Math.sin(u * Math.PI));
            fillP(ctx, rgba('#fffbe0', 0.9 * Math.sin(u * Math.PI)), () => {
                ctx.moveTo(x, y - r * 1.6); ctx.quadraticCurveTo(x, y, x + r * 1.6, y); ctx.quadraticCurveTo(x, y, x, y + r * 1.6);
                ctx.quadraticCurveTo(x, y, x - r * 1.6, y); ctx.quadraticCurveTo(x, y, x, y - r * 1.6);
            });
        }
    }
    /** Jal ki dhara: lote se vastu ke sire tak (ya zameen par), neeche chheente. */
    function jalStream(ctx, from, to, local, t) {
        const flow = clamp((local - 0.7) / 0.5);
        if (flow <= 0) return;
        const cx = lerp(from[0], to[0], 0.55), cy = from[1] - 40;
        const pt = u => { const v = 1 - u; return [v * v * from[0] + 2 * u * v * cx + u * u * to[0], v * v * from[1] + 2 * u * v * cy + u * u * to[1]]; };
        ctx.lineCap = 'round';
        [[14, 'rgba(120,205,255,0.55)'], [7, 'rgba(225,246,255,0.95)']].forEach(([w, c]) => {
            ctx.strokeStyle = c; ctx.lineWidth = w;
            ctx.beginPath(); ctx.moveTo(from[0], from[1]);
            for (let u = 0.05; u <= flow + 0.001; u += 0.05) { const [x, y] = pt(u); ctx.lineTo(x + Math.sin(t * 14 + u * 20) * 1.5, y); }
            ctx.stroke();
        });
        if (flow >= 1) {
            for (let i = 0; i < 7; i++) {
                const p = (t * 1.5 + i / 7) % 1, a = -Math.PI / 2 + (i - 3) * 0.36;
                fillP(ctx, `rgba(190,235,255,${0.9 * (1 - p)})`, () => ctx.arc(to[0] + Math.cos(a) * 62 * p, to[1] + Math.sin(a) * 52 * p + 60 * p * p, 5 - p * 3, 0, TAU));
            }
        }
    }

    // =====================================================================
    //  💬 Screen par (camera ke bahar): bubble, patte ke naam, panna-palat
    // =====================================================================
    function speechBubble(ctx, text, sx, sy, local, alpha = 1) {
        const s = K.str(text).trim(), p = easeBack((local - 0.5) / 0.4), C = kit();
        if (!s || p <= 0.01 || alpha <= 0.01) return;
        ctx.save();
        ctx.globalAlpha *= clamp(alpha);
        const fit = (C ? C.fitBalanced : K.fit)(ctx, s, { maxW: 430, maxH: 150, size: 44, minSize: 30, lineHeight: 1.25 });
        const tw = Math.max(...fit.lines.map(l => ctx.measureText(l).width));
        const bw = Math.max(170, tw + 66), bh = fit.lines.length * fit.lh + 40;
        const bx = clamp(sx, 70 + bw / 2, W - 70 - bw / 2);
        const by = Math.max(450 + bh / 2, sy - 44 - bh / 2);
        const tipY = Math.max(by + bh / 2 + 18, sy - 4), tx = clamp(sx, bx - bw / 2 + 44, bx + bw / 2 - 44);
        ctx.translate(tx, tipY); ctx.scale(p, p); ctx.translate(-tx, -tipY);
        ctx.shadowColor = 'rgba(0,0,0,0.4)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 7;
        ctx.fillStyle = '#fff8e8';
        ctx.beginPath(); ctx.roundRect(bx - bw / 2, by - bh / 2, bw, bh, 34);
        ctx.moveTo(tx - 20, by + bh / 2 - 2); ctx.lineTo(tx, tipY); ctx.lineTo(tx + 20, by + bh / 2 - 2);
        ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;     // warna text dohra dikhta hai
        ctx.strokeStyle = 'rgba(120,70,20,0.35)'; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.roundRect(bx - bw / 2, by - bh / 2, bw, bh, 34); ctx.stroke();
        ctx.fillStyle = '#2a1608'; ctx.textAlign = 'center';
        K.drawLines(ctx, fit.lines, bx, by + 3, fit.lh);
        ctx.restore();
    }
    /** 🍃 Patte par naam (1-3) — upar ki bel se latakte, ek-ek karke khilte hain. */
    const badgeList = item => (item.type === 'upay' ? [] : (item.badges || []).map(b => K.str(b).trim()).filter(Boolean).slice(0, 3));
    /** Patte kab khilen: bubble (samvaad) ke baad — dono ek saath aa kar ek doosre ko na dhakein. */
    const badgeStart = dur => Math.max(0.3, Math.min(dur * 0.45, dur - 2.2));
    function leafBadges(ctx, list, local, t) {
        if (!list.length) return;
        const xs = list.length === 1 ? [540] : list.length === 2 ? [340, 740] : [215, 540, 865];
        const vine = easeOut(local / 0.5);
        if (vine > 0) {
            ctx.save();
            ctx.globalAlpha *= vine;
            ctx.strokeStyle = '#4f8f3a'; ctx.lineWidth = 6; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(60, 452); ctx.quadraticCurveTo(540, 492, W - 60, 452); ctx.stroke();
            for (let x = 110; x < W - 80; x += 96) leaf(ctx, x, 458 + Math.sin(x * 0.012) * 10, 0.42, Math.sin(t * 1.5 + x) * 0.3 + (x % 192 ? 0.5 : -0.5), '#6fae4a');
            ctx.restore();
        }
        list.forEach((lbl, i) => {
            const p = easeBack((local - 0.3 - i * 0.3) / 0.45);
            if (p <= 0.01) return;
            const x = xs[i], y = 478 + (list.length === 3 && i === 1 ? 18 : 6), sw = Math.sin(t * 1.4 + i * 1.3) * 0.07;
            ctx.save();
            ctx.translate(x, y); ctx.rotate(sw); ctx.scale(p, p);
            glowDisc(ctx, 0, 110, 150, '#8fe36d', 0.3);
            const g = ctx.createLinearGradient(0, 10, 0, 210);
            g.addColorStop(0, '#5fa843'); g.addColorStop(1, '#2f6f2a');
            ctx.fillStyle = g; ctx.strokeStyle = '#c8f0a0'; ctx.lineWidth = 5; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(0, 14); ctx.bezierCurveTo(-120, -36, -168, 96, 0, 196); ctx.bezierCurveTo(168, 96, 120, -36, 0, 14); ctx.fill(); ctx.stroke();
            fillP(ctx, '#2f6f2a', () => { ctx.moveTo(-9, 186); ctx.quadraticCurveTo(0, 222, 5, 236); ctx.quadraticCurveTo(8, 214, 9, 186); });
            ctx.strokeStyle = 'rgba(200,240,160,0.35)'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(0, 20); ctx.lineTo(0, 62); ctx.moveTo(0, 138); ctx.lineTo(0, 190); ctx.stroke();
            ctx.fillStyle = '#fffbe0'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            K.fitOneLine(ctx, lbl, 196, 40, 20);
            ctx.fillText(lbl, 0, 100);
            ctx.restore();
        });
    }
    /** Drishya badalna = panna palatna: gehra parda daayein se aata hai, cut par poora dhakta hai, baayein nikal jaata hai. */
    function pageTurn(ctx, p, m) {
        if (p <= 0 || p >= 1) return;
        const x0 = lerp(W + 40, -2 * W - 40, easeInOut(p));
        ctx.save();
        const g = ctx.createLinearGradient(x0, 0, x0 + 2 * W, 0);
        g.addColorStop(0, mix(m.sky[0], '#000000', 0.25)); g.addColorStop(0.5, mix(m.sky[1], '#000000', 0.45)); g.addColorStop(1, mix(m.sky[0], '#000000', 0.25));
        ctx.fillStyle = g; ctx.fillRect(x0, 0, 2 * W, H);
        [x0, x0 + 2 * W].forEach((ex, i) => {
            const sh = ctx.createLinearGradient(ex, 0, ex + (i ? 70 : -70), 0);
            sh.addColorStop(0, 'rgba(0,0,0,0.45)'); sh.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = sh; ctx.fillRect(i ? ex : ex - 70, 0, 70, H);
            ctx.fillStyle = rgba(m.accent, 0.9); ctx.fillRect(ex - 3, 0, 6, H);
        });
        ctx.restore();
    }
    // =====================================================================
    //  🎬 Drishya
    // =====================================================================
    const ACTIONS = ['walk_in', 'curious', 'talk', 'explain', 'weeping', 'meditate', 'pray', 'bless', 'appear', 'offer_jal', 'ring_bell'];
    const stageOf = (it, s) => (STAGES[s] ? s : (STAGES[it.stage] ? it.stage : 'peepal_night'));
    const isNight = (it, stage) => stage !== 'temple_day' && !['saffron', 'sunrise'].includes(it.theme);

    /** AI ka item → saaf drishya: ullu / aankhen = khokhle ki cheez, baby_glow = vastu, baaki zameen ke kirdaar. */
    function sceneOf(it, item) {
        const stage = stageOf(it, item.stage);
        const raw = (Array.isArray(item.cast) ? item.cast : []).filter(k => typeof k === 'string');
        let object = item.object || 'none';
        let perchMode = raw.includes('owl') ? 'owl' : raw.includes('hollow_eyes') ? 'eyes' : null;
        if (object === 'owl_hollow') { perchMode = raw.includes('hollow_eyes') ? 'eyes' : 'reveal'; object = 'none'; }
        if (raw.includes('baby_glow') && object === 'none') object = 'baby_glow';
        let cast = raw.filter(k => !['owl', 'hollow_eyes', 'baby_glow'].includes(k)).slice(0, 3);
        if (!cast.length && !perchMode && object === 'none') cast = ['rishi'];
        const acts = item.actions || {};
        const fallback = ACTIONS.includes(item.pose) ? item.pose : 'talk';
        const speaker = cast.includes(item.speaker) ? item.speaker : null;
        return {
            stage, object, perch: perchMode,
            cast: cast.map(key => ({ key, action: ACTIONS.includes(acts[key]) ? acts[key] : fallback })),
            prop: ['lantern', 'diya'].includes(item.prop) ? item.prop : null,
            focus: item.focus || 'wide',
            speaker, say: speaker ? K.str(item.say).trim() : '',
            ambient: item.ambient || 'leaves',
        };
    }
    /** 🎙 Aawaz ke hisaab se kathavachak + sunne wala bachcha (intro / overview / outro me). */
    const DUO = {
        dadi: ['dadi', 'girl'], mata: ['mother', 'boy'], sakhi: ['lady', 'girl'], bal: ['girl', 'boy'], shant: ['lady', 'girl'],
        kathavachak: ['rishi', 'boy'], pujari: ['rishi', 'boy'], sutradhar: ['man', 'girl'], veer: ['man', 'boy'], josh: ['man', 'boy'],
    };
    const duoOf = it => DUO[it.persona] || DUO.dadi;
    function frameScene(it, part) {
        const [elder, child] = duoOf(it), stage = stageOf(it, it.stage), night = isNight(it, stage);
        const first = (it.items || [])[0] || {};
        const mystery = STAGES[stage].hollow && (first.object === 'owl_hollow' || (first.cast || []).some(k => k === 'owl' || k === 'hollow_eyes'));
        const base = { stage, object: 'none', perch: part === 'intro' && mystery ? 'eyes' : null, prop: null };
        if (part === 'intro') {
            return { ...base, focus: 'right', speaker: child, say: K.str(it.question_hook).trim(), ambient: night ? 'fireflies' : 'leaves',
                cast: [{ key: elder, action: 'idle', hand: night ? 'diya' : null }, { key: child, action: 'curious', enter: 'walk', hand: night ? 'lantern' : null }] };
        }
        if (part === 'overview') {
            return { ...base, focus: 'left', speaker: elder, say: '', ambient: night ? 'fireflies' : 'leaves',
                cast: [{ key: elder, action: 'explain', hand: night ? 'diya' : null }, { key: child, action: 'idle', hand: night ? 'lantern' : null }] };
        }
        return { ...base, focus: 'wide', speaker: elder, say: '', ambient: 'petals',
            cast: [{ key: elder, action: 'bless' }, { key: child, action: 'pray' }] };
    }
    function layoutOf(n, groundObj) {
        if (groundObj) return n <= 1 ? { xs: [350], ox: 705 } : n === 2 ? { xs: [205, 875], ox: 540 } : { xs: [150, 400, 925], ox: 672 };
        return { xs: n <= 1 ? [540] : n === 2 ? [300, 780] : [190, 540, 890], ox: 540 };
    }

    /**
     * Poora drishya: aasmaan → door → manch → vastu + kirdaar → aage ki ghaas → roshni → (screen) mahaul, bubble.
     * ui(cam) = screen par card / patte (camera ke bahar). still = cover (koi aana-jaana / wipe nahi).
     */
    function renderScene(ctx, it, sc, { local, dur, t, first = false, last = false, still = false, ui = null, bubbleUntil = null, calm = null }) {
        const S = STAGES[sc.stage], m = moodOf(it, sc.stage), C = kit();
        const n = sc.cast.length, groundObj = GROUND_OBJ.includes(sc.object);
        const lay = layoutOf(n, groundObj), xs = lay.xs.slice(0, n);
        // Jal chadhane wala vastu ke paas wali jagah le — dhara kisi doosre kirdaar ke aar-paar na jaye
        const pourer = sc.cast.findIndex(c => c.action === 'offer_jal');
        if (groundObj && pourer >= 0 && n > 1) {
            const near = xs.reduce((best, x, i) => (Math.abs(x - lay.ox) < Math.abs(xs[best] - lay.ox) ? i : best), 0);
            [xs[near], xs[pourer]] = [xs[pourer], xs[near]];
        }
        const spIdx = sc.cast.findIndex(c => c.key === sc.speaker);
        let focus = sc.focus;
        if (focus === 'top_hollow') focus = !sc.perch ? 'center' : (n ? 'hollow_cast' : 'top_hollow');
        // calm = { bottom, zoom }: upar card (upay / seekh) ya patte hain → zoom kam, aur kirdaar utne hi chhote ki sab se
        // ooncha sir (bhagwan ka mukut) us ke neeche rahe. Chhota card ho to kirdaar bade hi rehte hain.
        let scale = n >= 3 ? 0.9 : n === 2 ? 1 : 1.08;
        if (calm && n) {
            const tallest = Math.max(...sc.cast.map(c => (isDeity(c.key) ? 566 * 1.08 : 496)));   // viewBox: pair se sir / mukut / jata (Ganga ki dhara) tak
            scale = clamp((GY - calm.bottom - 24) / (tallest * calm.zoom), 0.72, scale);
        }
        // Har kirdaar kitna chauda (aadha): baitha (dhyan) roop aasan ki wajah se chauda hota hai, bhagwan thode bade.
        // Kinare wale ko itna andar sarkao ki manch se bahar na nikle; camera bhi inhi kinaron ko dekh kar chalta hai.
        const halves = sc.cast.map(c => (c.action === 'meditate' && metaOf(c.key).sit ? 200 : 138) * scale * (isDeity(c.key) ? 1.08 : 1));
        xs.forEach((x, i) => { xs[i] = clamp(x, 12 + halves[i], W - 12 - halves[i]); });
        let cam = still ? { s: 1.03, cx: 540, cy: groundCy(1.03) }
            : cameraAt(focus, local, dur, spIdx >= 0 ? xs[spIdx] : null, calm ? calm.zoom : 9);
        if (!still && n) {
            const lo = Math.min(...xs.map((x, i) => x - halves[i]), groundObj ? lay.ox - 140 : W);
            const hi = Math.max(...xs.map((x, i) => x + halves[i]), groundObj ? lay.ox + 140 : 0);
            cam = keepInView(cam, lo, hi);
        }

        withCam(ctx, layer(cam, 0.18), () => sky(ctx, m, t));
        withCam(ctx, layer(cam, 0.5), () => { hills(ctx, m); if (S.far) S.far(ctx, m, t); });
        const seen = [];
        withCam(ctx, cam, () => {
            S.set(ctx, m, t);
            if (sc.perch) perch(ctx, sc.perch, !!S.hollow, still ? 9 : local, t);

            // Ghanti: koi baja raha ho to lagataar; warna bhi (drishya ki vastu hai) har ~3 sec me ek baar gunjti hai
            const ringing = sc.cast.some(c => c.action === 'ring_bell') || (!still && sc.object === 'bell' && (local % 3.2) > 0.6 && (local % 3.2) < 2.0);
            // Vastu
            let objTop = null;
            const ox = lay.ox;
            if (sc.object === 'shivling') objTop = heroObject(ctx, 'shivling', ox, t, 0.62, -46, -296);
            else if (sc.object === 'tulsi') objTop = heroObject(ctx, 'tulsi', ox, t, 0.6, 0, -330);
            else if (sc.object === 'kalash') objTop = heroObject(ctx, 'kalash', ox, t, 0.52, -10, -350);
            else if (sc.object === 'diya') objTop = heroObject(ctx, 'diya', ox, t, 0.42, -30, -250);
            else if (sc.object === 'havan') objTop = havan(ctx, ox, t);
            else if (sc.object === 'baby_glow') objTop = babyGlow(ctx, ox, t);
            else if (sc.object === 'bell') bigBell(ctx, 540, S.bellTop || 800, t, ringing, !S.bellTop);

            // Kirdaar (baayein se daayein; bolne wala sab se aage)
            const order = sc.cast.map((c, i) => i).sort((a, b) => (a === spIdx) - (b === spIdx));
            let propGiven = false;
            const specs = sc.cast.map((c, i) => {
                const x = xs[i], deity = isDeity(c.key), meta = metaOf(c.key);
                let action = c.action, enter = c.enter || null, hand = c.hand || null;
                if (action === 'walk_in') { enter = 'walk'; action = 'talk'; }
                if (action === 'appear') { enter = 'appear'; action = deity ? 'bless' : 'idle'; }
                if (still) enter = null;
                if (action === 'offer_jal') hand = 'lota';
                else if (action === 'ring_bell' && sc.object !== 'bell') hand = 'ghanti';
                else if (!hand && sc.prop && !propGiven && meta.carry && action !== 'meditate') { hand = sc.prop; propGiven = true; }
                if (hand && !meta.carry && hand !== 'lota' && hand !== 'ghanti') hand = null;
                const target = groundObj ? ox : 540;
                const a = {
                    key: c.key, x, y: GY, h: ACT_H * scale * (deity ? 1.08 : 1), action, enter, hand,
                    speaking: !still && c.key === sc.speaker, ph: i * 1.9 + 0.4,
                    flip: !!hand && x > target + 20,
                    pour: action === 'offer_jal' ? clamp((local - 0.5) / 0.5) : 0,
                };
                a.k = a.h / 590;
                return a;
            });
            if (sc.prop && !propGiven && !still) {      // kisi ke haath me nahi aa saki → zameen par
                const px = n ? xs[0] + 150 : 540;
                if (sc.prop === 'diya') smallDiya(ctx, px, GY + 8, 1.5, t, 0.4);
                else { ctx.save(); ctx.translate(px, GY - 96); ctx.scale(1.25, 1.25); handItem(ctx, 'lantern', 0, 0, t, 0); ctx.restore(); }
            }
            order.forEach(i => { seen[i] = actor(ctx, specs[i], still ? 9 : local, t); });

            // Kirdaaron ke beech / upar
            specs.forEach((a, i) => {
                const pos = seen[i];
                if (a.action === 'curious') headMark(ctx, '?', pos.x, pos.top, still ? 9 : local, t);
                if (a.action === 'meditate') headMark(ctx, 'om', pos.x, pos.top, still ? 9 : local, t);
                if (a.action === 'bless') specs.forEach((b, j) => { if (j !== i && !isDeity(b.key)) blessFlow(ctx, [pos.x, pos.head[1] + 60 * a.k], seen[j].head, t); });
                if (a.action === 'offer_jal') {
                    const dir = a.flip ? -1 : 1;
                    const from = [pos.hand[0] + dir * 30 * a.k, pos.hand[1] - 6 * a.k];
                    const to = POURABLE.includes(sc.object) && objTop != null ? [ox, objTop + 16] : [pos.hand[0] + dir * 150 * a.k, GY + 4];
                    jalStream(ctx, from, to, still ? 9 : local, t);
                }
            });
        });
        if (S.fg) withCam(ctx, layer(cam, 1.12), () => S.fg(ctx, m, t));

        // ---- screen ----
        if (C) C.storybookAtmosphere(ctx, it, sc.ambient, t, { vignette: true });   // scrim + grain + kinaron ka andhera (cache) + udte kan
        if (!still && spIdx >= 0 && sc.say && seen[spIdx]) {
            const [sx, sy] = project(cam, seen[spIdx].x, seen[spIdx].top);
            speechBubble(ctx, sc.say, sx, sy, local, bubbleUntil == null ? 1 : clamp((bubbleUntil - local) / 0.25));
        }
        if (ui) ui(C, m);
        if (!still) {
            if (!first && local < 0.32) pageTurn(ctx, 0.5 + 0.5 * (local / 0.32), m);
            if (!last && dur - local < 0.24) pageTurn(ctx, 0.5 * (1 - (dur - local) / 0.24), m);
        }
    }

    /** Cover ke liye sab se "dikhne layak" drishya: jisme bhagwan ho, warna pehla. */
    function coverScene(it) {
        const items = it.items || [];
        const pick = items.find(x => (x.cast || []).some(isDeity)) || items[0];
        return pick ? sceneOf(it, pick) : frameScene(it, 'outro');
    }

    return {
        customLayout: true,
        bg() {},
        intro(ctx, it, { local, dur, t }) {
            renderScene(ctx, it, frameScene(it, 'intro'), { local, dur, t, first: true });
        },
        overview(ctx, it, { local, dur, t }) {
            const src = K.str(it.source).trim();
            renderScene(ctx, it, frameScene(it, 'overview'), {
                local, dur, t,
                ui: C => { if (C && src) C.drawLowerBadge(ctx, '✦ ' + src + ' ✦', local, dur, theme(it).accent); },
            });
        },
        item(ctx, it, { j, local, dur, t }) {
            const item = it.items[j], badges = badgeList(item), from = badgeStart(dur);
            const upay = item.type === 'upay' && (item.points || []).length > 0;
            renderScene(ctx, it, sceneOf(it, item), {
                local, dur, t,
                bubbleUntil: upay ? 0 : (badges.length ? from : null),      // upay me card hi bolta hai; patte bubble ke baad
                calm: upay && kit() ? { bottom: kit().upayBottom(item), zoom: 1.04 } : (badges.length ? { bottom: 700, zoom: 1.08 } : null),
                ui: C => {
                    if (!C) return;
                    if (upay && C.upayCard(ctx, it, item, local)) return;
                    leafBadges(ctx, badges, local - from, t);
                    if (!item.hide_badge) C.drawLowerBadge(ctx, item.name, local, dur, theme(it).accent);
                },
            });
        },
        outro(ctx, it, { local, dur, t }) {
            const cardsEnd = kit() ? kit().outroBottom(ctx, it) : null;      // seekh + 💬 / ↗ button kahan tak
            renderScene(ctx, it, frameScene(it, 'outro'), {
                local, dur, t, last: true, calm: cardsEnd != null ? { bottom: cardsEnd, zoom: 1.04 } : null,
                ui: C => {
                    if (!C) return;
                    C.outroCards(ctx, it, local, dur, t);
                    const q = K.str(it.question).trim();
                    if (q) C.plaque(ctx, q + ' 👇', C.UI.lowY, { size: 36, scale: easeBack((local - 0.8) / 0.4) });
                },
            });
        },
        overlay(ctx, it, o) {
            const C = kit();
            if (C) C.overlay(ctx, it, o);
        },
        cover(ctx, it) {
            renderScene(ctx, it, coverScene(it), {
                local: 3, dur: 6, t: 1.0, still: true,
                ui: C => {
                    if (!C) return;
                    C.drawMiniHeader(ctx, it, { tagOnly: true });
                    C.coverTitle(ctx, it.question_hook || it.title);
                    const hook = K.str(it.hook).trim();
                    if (hook) C.plaque(ctx, hook + ' 👇', C.UI.lowY, { size: 40, fg: '#fff4d6', border: rgba(GOLD, 0.9) });
                    C.drawNote(ctx, it);
                },
            });
        },
    };
};
</script>
