{{--
    🙏 2D Vector Pandit Talking-Avatar Reel Engine (1080×1920 design coords) — window.PanditEngine

    Ek hi high-res pandit (public/images/pandit-presenter.png, 1024×1024, transparent) poori video me —
    pose badalne ki jagah CAMERA badalta hai (namaste = wide, explain = medium, warn = chehre ka close-up),
    beat badalne par smooth zoom/pan. Saans, halka jhoolna, asli jaisi palak jhapakna.
    Lip-sync: awaaz ki WAV se loudness envelope (envelope()), munh usi hisaab se khulta hai — chup = band.
    Munh / palak tasveer ke upar canvas se banti hain (chehre ke landmark niche FACE me).
    Hook aur subtitle Reels ki safe jagah (ReelSafe ZONE: y 160–1480) ke andar; beat ka dabba jaan-boojhkar uske neeche (y 1540).
--}}
<script>
window.PanditEngine = (function () {
    const W = 1080, H = 1920, TAU = Math.PI * 2, LEAD = 0.9;
    const FONT = '"Noto Sans Devanagari", "Noto Sans Gujarati", "Nirmala UI", sans-serif';
    const SRC = @json(asset('images/pandit-presenter.png'));
    // Wahi tasveer do layer me: shareer (haath ki jagah bhari hui) + utha haath (kalai se ghoomta hai)
    const SRC_BODY = @json(asset('images/pandit-presenter-body.png'));
    const SRC_ARM = @json(asset('images/pandit-presenter-arm.png'));
    const WRIST = [250, 588];           // haath yahin se ghoomta hai (1024 tasveer me)

    // pandit-presenter.png (1024×1024) par chehre ke landmark (pixel se naape)
    const FACE = {
        size: 1024,
        eyes: [[467, 149], [545, 150]], eyeRx: 21, eyeRy: 10,
        mouth: [505, 214], mouthW: 30,
        mustacheBottom: 211,            // munh iske neeche hi khulta hai (moonchh dhakti nahi)
        lid: '#ec9a5e', lash: '#2a1408', lip: '#c3602f', inside: '#3d0f0a', teeth: '#f7efe4', tongue: '#c2413a',
    };

    // Camera: z = zoom (wide = 1), fx/fy = tasveer ka kaun sa bindu stage ke beech (540, 815) par
    const SHOTS = {
        wide:   { z: 1.00, fx: 512, fy: 540 },
        medium: { z: 1.20, fx: 512, fy: 440 },
        close:  { z: 1.55, fx: 505, fy: 300 },
    };
    const SHOT_OF = { namaste: 'wide', explain: 'medium', warn: 'close' };
    const STAGE = { x: 540, y: 815, base: 900 / 1024 };

    // Har video me pandit ji alag jagah / size / disha me (title se tay — preview aur final video ek jaise)
    const STAGINGS = [
        { x: 540, y: 815, base: 900, mirror: false },   // beech me
        { x: 420, y: 835, base: 860, mirror: false },   // baayen, mandir daayen dikhe
        { x: 660, y: 835, base: 860, mirror: true },    // daayen, ulti disha
        { x: 540, y: 905, base: 1040, mirror: true },   // paas se, bada
        { x: 520, y: 800, base: 820, mirror: false },   // thoda door, poora scene
    ];
    // 🧍 Pose library (public/images/pandit-poses): baithe + khade, har pose ka gesture aur munh ki jagah
    const POSE_BASE = @json(asset('images/pandit-poses')) + '/';
    const POSES = @json(json_decode(@file_get_contents(public_path('images/pandit-poses/poses.json')) ?: '{}', true));
    const POSE_IMG = {};
    // Har video ka andaaz: hd = HD baitha (haath hilta), seated / standing = library ke pose, mixed = baithe-khade dono
    const MODES = ['hd', 'standing', 'seated', 'mixed'];
    function hashOf(it, salt = 0) {
        const key = String(it.title || it.cover_title || '') + salt;
        let h = 0;
        for (let i = 0; i < key.length; i++) h = (h * 31 + key.charCodeAt(i)) >>> 0;
        return h;
    }
    function modeOf(it) {
        if (MODES.includes(it.pose_mode)) return it.pose_mode;
        if (!Object.keys(POSES).length) return 'hd';
        return MODES[hashOf(it, 'mode') % MODES.length];
    }
    // Gesture → milta-julta gesture (jab us posture me exact pose na ho)
    const NEAR = { bless: ['namaste'], puja: ['bless', 'namaste'], heart: ['namaste', 'bless'], point: ['explain'], think: ['explain'], book: ['explain'], warn: ['point', 'explain'], namaste: ['bless'], explain: ['point'] };
    const planCache = new Map();
    /** Har beat ka pose id (gesture + posture se), lagatar do beat me ek hi pose nahi. */
    function posePlan(it) {
        const beats = it.beats || [];
        const key = modeOf(it) + '|' + (it.title || '') + '|' + beats.map(b => b.gesture).join(',');
        if (planCache.has(key)) return planCache.get(key);
        const mode = modeOf(it), h = hashOf(it, 'pose'), ids = Object.keys(POSES), plan = [];
        beats.forEach((b, i) => {
            let post = mode === 'seated' ? 'seated' : 'standing';
            if (mode === 'mixed') post = (i === 0 || i === beats.length - 1) ? 'standing' : ((i + h) % 2 ? 'seated' : 'standing');
            const g = b.gesture || 'explain';
            let pool = [];
            for (const gg of [g, ...(NEAR[g] || []), 'explain']) {
                pool = ids.filter(id => POSES[id].post === post && POSES[id].g.includes(gg));
                if (pool.length) break;
            }
            if (!pool.length) pool = ids.filter(id => POSES[id].post === post);
            // HD pose (saaf, bade) ko do guna mauka
            const hdIds = pool.filter(id => POSES[id].hd);
            if (hdIds.length) pool = [...hdIds, ...hdIds, ...pool.filter(id => !POSES[id].hd)];
            let pick = pool[(h + i * 7) % pool.length];
            if (plan[i - 1] === pick && pool.length > 1) pick = pool[(pool.indexOf(pick) + 1) % pool.length];
            plan.push(pick);
        });
        planCache.set(key, plan);
        return plan;
    }

    function stagingOf(it) {
        if (Number.isInteger(it.stage) && STAGINGS[it.stage]) return STAGINGS[it.stage];
        const key = String(it.title || it.cover_title || '');
        let h = 0;
        for (let i = 0; i < key.length; i++) h = (h * 31 + key.charCodeAt(i)) >>> 0;
        return STAGINGS[h % STAGINGS.length];
    }

    // Har theme ka apna scene: aasmaan, dhalaan, jhaadiyan, patte, mandir ki chhaya, sooraj
    const MOODS = {
        royal:   { sky: ['#fef3c7', '#dcfce7', '#14532d', '#052e16'], bush: ['#166534', '#15803d', '#166534', '#14532d', '#0f3f22'], leaf: ['#15803d', '#22c55e'], temple: 'rgba(20,83,45,0.22)', sun: '254, 240, 138', fade: '2, 18, 10' },
        crimson: { sky: ['#ffe4d6', '#fecaca', '#7f1d1d', '#2b0709'], bush: ['#9f1239', '#be123c', '#881337', '#7f1d1d', '#4c0519'], leaf: ['#e11d48', '#fb7185'], temple: 'rgba(127,29,29,0.30)', sun: '254, 215, 170', fade: '30, 4, 8' },
        emerald: { sky: ['#ecfeff', '#ccfbf1', '#115e59', '#042f2e'], bush: ['#0f766e', '#0d9488', '#115e59', '#134e4a', '#083d3a'], leaf: ['#14b8a6', '#5eead4'], temple: 'rgba(17,94,89,0.26)', sun: '236, 254, 255', fade: '2, 22, 20' },
        kailash: { sky: ['#e0f2fe', '#c7d2fe', '#1e3a8a', '#0a1438'], bush: ['#334155', '#475569', '#1e3a8a', '#312e81', '#172554'], leaf: ['#6366f1', '#a5b4fc'], temple: 'rgba(30,58,138,0.30)', sun: '224, 242, 254', fade: '6, 10, 36' },
        amber:   { sky: ['#fff7ed', '#fde68a', '#78350f', '#291005'], bush: ['#b45309', '#d97706', '#92400e', '#78350f', '#451a03'], leaf: ['#f59e0b', '#fcd34d'], temple: 'rgba(120,53,15,0.28)', sun: '254, 215, 120', fade: '30, 14, 3' },
    };

    // ───────── 🎨 Theme scenes (topic ke hisaab se poora alag background — it.scene) ─────────
    // Pandit beech me (x 300–780, y 400–1500) — scene ka asli hissa upar + dono side me.
    function vGrad(ctx, stops) {
        const g = ctx.createLinearGradient(0, 0, 0, H);
        stops.forEach((c, i) => g.addColorStop(i / (stops.length - 1), c));
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    }
    function glow(ctx, x, y, r, rgb, a) {
        const g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, `rgba(${rgb}, ${a})`); g.addColorStop(1, `rgba(${rgb}, 0)`);
        ctx.fillStyle = g; ctx.fillRect(x - r, y - r, r * 2, r * 2);
    }
    function rays(ctx, x, y, n, len, rot, col) {
        ctx.save(); ctx.translate(x, y); ctx.rotate(rot); ctx.fillStyle = col;
        for (let i = 0; i < n; i++) {
            ctx.rotate(TAU / n);
            ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(len, -len * 0.07); ctx.lineTo(len, len * 0.07); ctx.closePath(); ctx.fill();
        }
        ctx.restore();
    }
    function diya(ctx, x, y, s, t, ph) {
        ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
        glow(ctx, 0, -38, 70, '255, 190, 80', 0.55 + 0.15 * Math.sin(t * 9 + ph));
        ctx.fillStyle = '#b45309';
        ctx.beginPath(); ctx.ellipse(0, 0, 42, 18, 0, 0, Math.PI); ctx.fill();
        ctx.fillStyle = '#f59e0b'; ctx.beginPath(); ctx.ellipse(0, 0, 42, 8, 0, 0, TAU); ctx.fill();
        const fl = 1 + 0.12 * Math.sin(t * 11 + ph);
        ctx.fillStyle = '#fde047';
        ctx.beginPath(); ctx.moveTo(0, -4); ctx.quadraticCurveTo(14, -22 * fl, 0, -50 * fl); ctx.quadraticCurveTo(-14, -22 * fl, 0, -4); ctx.fill();
        ctx.fillStyle = '#fff7ed';
        ctx.beginPath(); ctx.ellipse(0, -16, 4, 10 * fl, 0, 0, TAU); ctx.fill();
        ctx.restore();
    }
    function genda(ctx, x, y, r, col) {   // gende ka phool
        ctx.fillStyle = col; ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
        ctx.fillStyle = 'rgba(120,40,0,0.25)'; ctx.beginPath(); ctx.arc(x, y, r * 0.45, 0, TAU); ctx.fill();
    }
    function toran(ctx, x0, x1, y, sag, t) {   // gende + aam ke patte ki maala
        const n = 13;
        for (let i = 0; i <= n; i++) {
            const k = i / n, x = x0 + (x1 - x0) * k, yy = y + Math.sin(k * Math.PI) * sag + Math.sin(t * 1.5 + i) * 3;
            if (i % 2 === 1) {
                ctx.save(); ctx.translate(x, yy + 18); ctx.rotate(Math.sin(t * 1.8 + i) * 0.12);
                ctx.fillStyle = '#15803d';
                ctx.beginPath(); ctx.moveTo(-13, 0); ctx.quadraticCurveTo(0, 50, 13, 0); ctx.closePath(); ctx.fill();
                ctx.restore();
            }
            genda(ctx, x, yy, 17, i % 2 ? '#f97316' : '#facc15');
        }
    }
    function shikhar(ctx, cx, base, w, h, col) {   // mandir ka shikhar + kalash
        ctx.fillStyle = col;
        ctx.beginPath();
        ctx.moveTo(cx - w / 2, base);
        ctx.quadraticCurveTo(cx - w * 0.42, base - h * 0.55, cx - w * 0.12, base - h * 0.92);
        ctx.lineTo(cx + w * 0.12, base - h * 0.92);
        ctx.quadraticCurveTo(cx + w * 0.42, base - h * 0.55, cx + w / 2, base);
        ctx.closePath(); ctx.fill();
        ctx.beginPath(); ctx.ellipse(cx, base - h * 0.95, w * 0.14, h * 0.05, 0, 0, TAU); ctx.fill();
        ctx.beginPath(); ctx.arc(cx, base - h * 1.02, w * 0.05, 0, TAU); ctx.fill();
    }
    function bottomFade(ctx, rgb) {
        const g = ctx.createLinearGradient(0, H * 0.5, 0, H);
        g.addColorStop(0, `rgba(${rgb}, 0)`); g.addColorStop(0.46, `rgba(${rgb}, 0.72)`); g.addColorStop(1, `rgba(${rgb}, 0.96)`);
        ctx.fillStyle = g; ctx.fillRect(0, H * 0.5, W, H * 0.5);
    }
    function rnd(n) { const x = Math.sin(n * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); }
    function stars(ctx, t, n, maxY, seed = 1) {
        for (let i = 0; i < n; i++) {
            const x = rnd(i * 3 + seed) * W, y = rnd(i * 7 + seed) * maxY, r = 1.5 + rnd(i * 11 + seed) * 3.5;
            ctx.fillStyle = `rgba(255,255,240,${0.35 + 0.6 * Math.abs(Math.sin(t * (0.8 + rnd(i)) + i))})`;
            ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
        }
    }

    const SCENE_DRAW = {
        // 🛕 Mandir: kesariya subah, bada shikhar, dhwaja, ghante, toran, diye
        mandir(ctx, t) {
            vGrad(ctx, ['#fff1d6', '#fdba74', '#c2410c', '#5a1a06', '#1f0803']);
            glow(ctx, 540, 520, 700, '255, 237, 180', 0.75);
            shikhar(ctx, 175, 1000, 300, 560, 'rgba(110,32,8,0.38)');
            shikhar(ctx, 905, 1000, 300, 560, 'rgba(110,32,8,0.38)');
            shikhar(ctx, 540, 980, 560, 820, 'rgba(124,45,18,0.42)');
            // dhwaja
            ctx.fillStyle = 'rgba(90,26,6,0.6)'; ctx.fillRect(538, 70, 5, 120);
            ctx.fillStyle = '#ea580c';
            ctx.beginPath(); ctx.moveTo(543, 74);
            ctx.quadraticCurveTo(600, 80 + Math.sin(t * 4) * 12, 660, 98 + Math.sin(t * 4 + 1) * 10);
            ctx.lineTo(543, 140); ctx.closePath(); ctx.fill();
            // ghante (jhoolte)
            [[150, 0], [930, 1.6]].forEach(([bx, ph]) => {
                ctx.save(); ctx.translate(bx, 230); ctx.rotate(Math.sin(t * 2.2 + ph) * 0.18);
                ctx.strokeStyle = '#a16207'; ctx.lineWidth = 4; ctx.beginPath(); ctx.moveTo(0, -230); ctx.lineTo(0, 0); ctx.stroke();
                ctx.fillStyle = '#eab308';
                ctx.beginPath(); ctx.moveTo(-34, 70); ctx.quadraticCurveTo(-30, 0, 0, 0); ctx.quadraticCurveTo(30, 0, 34, 70); ctx.closePath(); ctx.fill();
                ctx.fillStyle = '#a16207'; ctx.beginPath(); ctx.arc(0, 76, 9, 0, TAU); ctx.fill();
                ctx.restore();
            });
            toran(ctx, -20, W + 20, 30, 70, t);
            bottomFade(ctx, '31, 8, 3');
            [90, 230, 850, 990].forEach((x, i) => diya(ctx, x, 1080, 1.1, t, i));
        },

        // 💰 Dhan: sunehri kirne, kalash, girte sikke
        dhan(ctx, t) {
            vGrad(ctx, ['#fff7d1', '#fcd34d', '#b45309', '#4a1d04', '#1c0a02']);
            rays(ctx, 540, 640, 20, 1300, t * 0.12, 'rgba(255,240,170,0.20)');
            glow(ctx, 540, 640, 560, '255, 228, 140', 0.8);
            // kalash (dono taraf) — sikkon se bhare
            [[150, 1.0], [930, -1.0]].forEach(([kx]) => {
                ctx.save(); ctx.translate(kx, 900);
                ctx.fillStyle = '#b45309';
                ctx.beginPath(); ctx.ellipse(0, 0, 105, 120, 0, 0, TAU); ctx.fill();
                ctx.fillStyle = '#d97706'; ctx.fillRect(-55, -150, 110, 40);
                ctx.fillStyle = '#facc15';
                for (let i = 0; i < 7; i++) { ctx.beginPath(); ctx.ellipse(-48 + i * 16, -160 - (i % 3) * 10, 20, 9, 0, 0, TAU); ctx.fill(); }
                ctx.strokeStyle = '#fde68a'; ctx.lineWidth = 6;
                ctx.beginPath(); ctx.ellipse(0, -10, 80, 24, 0, 0, Math.PI); ctx.stroke();
                ctx.restore();
            });
            // girte sikke
            for (let i = 0; i < 26; i++) {
                const x = rnd(i * 5) * W, sp = 120 + rnd(i * 9) * 140;
                const y = ((rnd(i * 13) * H + t * sp) % (H + 100)) - 50;
                const sq = Math.abs(Math.cos(t * 3 + i));
                ctx.fillStyle = '#facc15'; ctx.strokeStyle = '#a16207'; ctx.lineWidth = 3;
                ctx.beginPath(); ctx.ellipse(x, y, 22 * Math.max(0.15, sq), 22, 0, 0, TAU); ctx.fill(); ctx.stroke();
            }
            bottomFade(ctx, '28, 10, 2');
        },

        // 🔱 Kailash: raat, chaand, barf wale pahaad, trishul, girti barf
        kailash(ctx, t) {
            vGrad(ctx, ['#0b1030', '#1e2a6b', '#3b4fa0', '#141a45', '#05060f']);
            stars(ctx, t, 60, 700, 3);
            // ardh-chandra
            glow(ctx, 860, 230, 260, '220, 230, 255', 0.45);
            ctx.fillStyle = '#f1f5ff'; ctx.beginPath(); ctx.arc(860, 230, 92, 0, TAU); ctx.fill();
            ctx.fillStyle = '#16205a'; ctx.beginPath(); ctx.arc(900, 205, 84, 0, TAU); ctx.fill();
            // pahaad
            [[0, 1060, 360, 560, '#334a8f'], [330, 1000, 420, 640, '#2b3c7a'], [640, 1060, 460, 600, '#3a529c']].forEach(([x, base, w, h, c]) => {
                ctx.fillStyle = c;
                ctx.beginPath(); ctx.moveTo(x - 80, base); ctx.lineTo(x + w / 2, base - h); ctx.lineTo(x + w + 80, base); ctx.closePath(); ctx.fill();
                ctx.fillStyle = '#eef2ff';
                ctx.beginPath(); ctx.moveTo(x + w / 2, base - h); ctx.lineTo(x + w / 2 - 90, base - h + 150);
                ctx.lineTo(x + w / 2 - 30, base - h + 120); ctx.lineTo(x + w / 2 + 20, base - h + 160); ctx.lineTo(x + w / 2 + 92, base - h + 150); ctx.closePath(); ctx.fill();
            });
            // trishul (baayein)
            ctx.save(); ctx.translate(140, 330); ctx.fillStyle = 'rgba(226,232,255,0.85)';
            ctx.fillRect(-7, 0, 14, 520);
            ctx.beginPath(); ctx.moveTo(0, -110); ctx.lineTo(16, -20); ctx.lineTo(-16, -20); ctx.closePath(); ctx.fill();
            ctx.lineWidth = 12; ctx.strokeStyle = 'rgba(226,232,255,0.85)';
            ctx.beginPath(); ctx.moveTo(-60, -90); ctx.quadraticCurveTo(-60, 10, 0, 10); ctx.quadraticCurveTo(60, 10, 60, -90); ctx.stroke();
            ctx.fillStyle = '#c4b5fd'; ctx.beginPath(); ctx.ellipse(0, 110, 34, 22, 0, 0, TAU); ctx.fill();   // damru jaisa
            ctx.restore();
            // barf
            for (let i = 0; i < 40; i++) {
                const x = (rnd(i * 4) * W + Math.sin(t + i) * 25) % W, y = (rnd(i * 6) * H + t * (40 + rnd(i) * 50)) % H;
                ctx.fillStyle = 'rgba(255,255,255,0.7)'; ctx.beginPath(); ctx.arc(x, y, 2 + rnd(i * 2) * 4, 0, TAU); ctx.fill();
            }
            bottomFade(ctx, '5, 6, 18');
        },

        // 🎆 Utsav: raat ka aasmaan, aatishbaazi, roshni ki ladi, confetti
        utsav(ctx, t) {
            vGrad(ctx, ['#12052e', '#3b0a5c', '#6b1356', '#2a0626', '#0a0210']);
            stars(ctx, t, 40, 900, 9);
            const cols = ['255,214,102', '255,120,160', '120,220,255', '190,255,150', '255,170,90'];
            for (let k = 0; k < 4; k++) {
                const P = 2.6, ph = k * 0.65, cyc = Math.floor((t + ph) / P), local = ((t + ph) % P) / P;
                const bx = 120 + rnd(cyc * 7 + k) * 840, by = 160 + rnd(cyc * 11 + k) * 520, col = cols[(cyc + k) % cols.length];
                const r = 40 + local * 210, a = Math.max(0, 1 - local * 1.15);
                for (let j = 0; j < 22; j++) {
                    const ang = j / 22 * TAU;
                    ctx.fillStyle = `rgba(${col}, ${a})`;
                    ctx.beginPath(); ctx.arc(bx + Math.cos(ang) * r, by + Math.sin(ang) * r + local * local * 60, 6 * (1 - local * 0.5), 0, TAU); ctx.fill();
                }
                glow(ctx, bx, by, r * 0.8, col, a * 0.25);
            }
            // roshni ki ladi (do lehrein)
            [[90, 60], [190, 50]].forEach(([y0, sag], row) => {
                ctx.strokeStyle = 'rgba(40,20,40,0.6)'; ctx.lineWidth = 3;
                ctx.beginPath(); ctx.moveTo(-10, y0); ctx.quadraticCurveTo(W / 2, y0 + sag * 2, W + 10, y0); ctx.stroke();
                for (let i = 0; i <= 16; i++) {
                    const k = i / 16, x = k * W, y = y0 + 4 * sag * k * (1 - k) + 10;
                    const on = 0.45 + 0.55 * Math.abs(Math.sin(t * 3 + i * 0.9 + row));
                    const c = cols[(i + row) % cols.length];
                    glow(ctx, x, y, 34, c, on * 0.6);
                    ctx.fillStyle = `rgba(${c}, ${on})`; ctx.beginPath(); ctx.arc(x, y, 9, 0, TAU); ctx.fill();
                }
            });
            for (let i = 0; i < 30; i++) {
                const x = rnd(i * 2) * W + Math.sin(t * 2 + i) * 30, y = (rnd(i * 8) * H + t * (70 + rnd(i) * 60)) % H;
                ctx.save(); ctx.translate(x, y); ctx.rotate(t * 3 + i);
                ctx.fillStyle = `rgba(${cols[i % cols.length]}, 0.8)`; ctx.fillRect(-7, -3, 14, 6); ctx.restore();
            }
            bottomFade(ctx, '10, 2, 16');
        },

        // ♈ Nakshatra: brahmand, ghoomta rashi chakra, grah
        nakshatra(ctx, t) {
            vGrad(ctx, ['#020617', '#1e1b4b', '#312e81', '#1e1b4b', '#020617']);
            stars(ctx, t, 90, H * 0.7, 5);
            glow(ctx, 540, 640, 620, '129, 140, 248', 0.35);
            const SIGNS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
            ctx.save(); ctx.translate(540, 640); ctx.rotate(t * 0.08);
            ctx.strokeStyle = 'rgba(253,224,71,0.55)'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(0, 0, 480, 0, TAU); ctx.stroke();
            ctx.beginPath(); ctx.arc(0, 0, 380, 0, TAU); ctx.stroke();
            ctx.lineWidth = 2; ctx.strokeStyle = 'rgba(253,224,71,0.35)';
            ctx.font = '600 58px "Segoe UI Symbol", "Noto Sans Symbols", "DejaVu Sans", sans-serif';
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            for (let i = 0; i < 12; i++) {
                const a = i / 12 * TAU;
                ctx.beginPath(); ctx.moveTo(Math.cos(a) * 380, Math.sin(a) * 380); ctx.lineTo(Math.cos(a) * 480, Math.sin(a) * 480); ctx.stroke();
                const m = a + TAU / 24;
                ctx.save(); ctx.translate(Math.cos(m) * 430, Math.sin(m) * 430); ctx.rotate(m + Math.PI / 2);
                ctx.fillStyle = 'rgba(254,240,138,0.9)'; ctx.fillText(SIGNS[i] + '\uFE0E', 0, 0); ctx.restore();
            }
            ctx.restore();
            // grah: shani (chhalla) + laal mangal
            ctx.save(); ctx.translate(170, 230);
            ctx.fillStyle = '#d6b370'; ctx.beginPath(); ctx.arc(0, 0, 62, 0, TAU); ctx.fill();
            ctx.strokeStyle = 'rgba(240,220,170,0.85)'; ctx.lineWidth = 10;
            ctx.beginPath(); ctx.ellipse(0, 0, 118, 30, -0.35, 0, TAU); ctx.stroke(); ctx.restore();
            glow(ctx, 920, 1060, 90, '248, 113, 113', 0.5);
            ctx.fillStyle = '#ef4444'; ctx.beginPath(); ctx.arc(920 + Math.sin(t * 0.5) * 10, 1060, 38, 0, TAU); ctx.fill();
            bottomFade(ctx, '2, 6, 23');
        },

        // 🏠 Ghar (Vastu): darwaza + toran, khidkiyan, rangoli
        ghar(ctx, t) {
            vGrad(ctx, ['#fff8e1', '#fde68a', '#d97706', '#5b2a06', '#1c0d02']);
            // deewar
            ctx.fillStyle = '#fbe3b0'; ctx.fillRect(0, 300, W, 900);
            ctx.fillStyle = 'rgba(180,83,9,0.18)';
            for (let y = 330; y < 1200; y += 60) ctx.fillRect(0, y, W, 3);
            // darwaze ka mehraab (pandit beech me khada)
            ctx.fillStyle = '#7c2d12';
            ctx.beginPath(); ctx.moveTo(250, 1200); ctx.lineTo(250, 560); ctx.quadraticCurveTo(540, 260, 830, 560); ctx.lineTo(830, 1200); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#fef3c7';
            ctx.beginPath(); ctx.moveTo(290, 1200); ctx.lineTo(290, 580); ctx.quadraticCurveTo(540, 320, 790, 580); ctx.lineTo(790, 1200); ctx.closePath(); ctx.fill();
            glow(ctx, 540, 700, 420, '255, 236, 170', 0.9);
            // khidkiyan
            [70, 870].forEach(x => {
                ctx.fillStyle = '#92400e'; rr(ctx, x, 480, 140, 200, 70); ctx.fill();
                ctx.fillStyle = '#fde68a'; rr(ctx, x + 14, 494, 112, 172, 56); ctx.fill();
                ctx.fillStyle = '#92400e'; ctx.fillRect(x + 66, 494, 8, 172); ctx.fillRect(x + 14, 590, 112, 8);
            });
            toran(ctx, 240, 840, 420, 40, t);
            // shubh chinh: dono taraf kalash
            [140, 940].forEach(x => {
                ctx.fillStyle = '#c2410c'; ctx.beginPath(); ctx.ellipse(x, 1000, 60, 70, 0, 0, TAU); ctx.fill();
                ctx.fillStyle = '#15803d';
                for (let i = -2; i <= 2; i++) { ctx.beginPath(); ctx.ellipse(x + i * 18, 912, 11, 34, i * 0.35, 0, TAU); ctx.fill(); }
                ctx.fillStyle = '#a16207'; ctx.beginPath(); ctx.arc(x, 900, 26, 0, TAU); ctx.fill();
            });
            bottomFade(ctx, '28, 13, 2');
            // rangoli (neeche, dheere ghoomti)
            [[150, 1240], [930, 1240]].forEach(([x, y], k) => {
                ctx.save(); ctx.translate(x, y); ctx.rotate(t * 0.2 * (k ? -1 : 1));
                ['#f43f5e', '#f59e0b', '#22c55e'].forEach((c, j) => {
                    ctx.fillStyle = c;
                    for (let i = 0; i < 8; i++) { ctx.rotate(TAU / 8); ctx.beginPath(); ctx.ellipse(0, 40 - j * 12, 14 - j * 3, 34 - j * 9, 0, 0, TAU); ctx.fill(); }
                });
                ctx.fillStyle = '#fde047'; ctx.beginPath(); ctx.arc(0, 0, 14, 0, TAU); ctx.fill();
                ctx.restore();
            });
        },

        // 🦚 Vrindavan: Yamuna, kadamb ke ped, mor pankh, kamal
        vrindavan(ctx, t) {
            vGrad(ctx, ['#e0f2fe', '#a5f3fc', '#34d399', '#065f46', '#022c22']);
            glow(ctx, 540, 380, 520, '255, 255, 230', 0.6);
            // kadamb ke ped
            [[110, 640], [970, 600]].forEach(([x, y], k) => {
                ctx.fillStyle = '#5b3a1e'; ctx.fillRect(x - 22, y, 44, 460);
                [[0, 0, 190], [-110, 70, 130], [110, 70, 130], [0, -110, 140]].forEach(([dx, dy, r], j) => {
                    ctx.fillStyle = j % 2 ? '#047857' : '#065f46';
                    ctx.beginPath(); ctx.arc(x + dx + Math.sin(t + j + k) * 5, y + dy, r, 0, TAU); ctx.fill();
                });
                ctx.fillStyle = '#fbbf24';
                for (let i = 0; i < 8; i++) { ctx.beginPath(); ctx.arc(x - 120 + rnd(i + k * 9) * 240, y - 120 + rnd(i * 3 + k) * 220, 10, 0, TAU); ctx.fill(); }
            });
            // Yamuna
            const ry = 1010;
            const rv = ctx.createLinearGradient(0, ry, 0, ry + 260);
            rv.addColorStop(0, '#0ea5e9'); rv.addColorStop(1, '#1e3a8a');
            ctx.fillStyle = rv; ctx.fillRect(0, ry, W, 260);
            ctx.strokeStyle = 'rgba(255,255,255,0.45)'; ctx.lineWidth = 4;
            for (let r = 0; r < 4; r++) {
                ctx.beginPath();
                for (let x = 0; x <= W; x += 20) { const y = ry + 30 + r * 55 + Math.sin(x * 0.02 + t * 2 + r) * 8; x ? ctx.lineTo(x, y) : ctx.moveTo(x, y); }
                ctx.stroke();
            }
            // mor pankh (upar ke kone)
            [[70, 120, 0.5], [1010, 120, -0.5]].forEach(([x, y, a], k) => {
                ctx.save(); ctx.translate(x, y); ctx.rotate(a + Math.sin(t * 1.3 + k) * 0.08);
                ctx.strokeStyle = '#166534'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(0, -60); ctx.lineTo(0, 300); ctx.stroke();
                ctx.fillStyle = 'rgba(21,128,61,0.75)'; ctx.beginPath(); ctx.ellipse(0, 40, 80, 130, 0, 0, TAU); ctx.fill();
                ctx.fillStyle = '#ca8a04'; ctx.beginPath(); ctx.ellipse(0, 10, 50, 66, 0, 0, TAU); ctx.fill();
                ctx.fillStyle = '#0891b2'; ctx.beginPath(); ctx.ellipse(0, 6, 34, 44, 0, 0, TAU); ctx.fill();
                ctx.fillStyle = '#1e3a8a'; ctx.beginPath(); ctx.ellipse(0, 2, 18, 24, 0, 0, TAU); ctx.fill();
                ctx.restore();
            });
            bottomFade(ctx, '2, 30, 24');
            // kamal
            [[160, 1180], [900, 1200]].forEach(([x, y], k) => {
                ctx.save(); ctx.translate(x, y + Math.sin(t * 1.5 + k) * 6);
                ctx.fillStyle = '#16a34a'; ctx.beginPath(); ctx.ellipse(0, 18, 90, 20, 0, 0, TAU); ctx.fill();
                ctx.fillStyle = '#f472b6';
                for (let i = -2; i <= 2; i++) { ctx.save(); ctx.rotate(i * 0.4); ctx.beginPath(); ctx.ellipse(0, -30, 16, 42, 0, 0, TAU); ctx.fill(); ctx.restore(); }
                ctx.restore();
            });
        },

        // 🌅 Surya: ugta sooraj, ghoomti kirne, ghaat, udte panchhi
        surya(ctx, t) {
            vGrad(ctx, ['#fef3c7', '#fdba74', '#f97316', '#7c2d12', '#1c0a03']);
            rays(ctx, 540, 720, 24, 1400, t * 0.1, 'rgba(255,247,210,0.22)');
            glow(ctx, 540, 720, 640, '255, 236, 170', 0.85);
            ctx.fillStyle = '#fde047'; ctx.beginPath(); ctx.arc(540, 720, 300, 0, TAU); ctx.fill();
            ctx.fillStyle = 'rgba(251,146,60,0.45)'; ctx.beginPath(); ctx.arc(540, 720, 300, 0, TAU); ctx.lineWidth = 18; ctx.strokeStyle = 'rgba(255,255,255,0.35)'; ctx.stroke();
            // panchhi
            ctx.strokeStyle = 'rgba(60,20,5,0.7)'; ctx.lineWidth = 5; ctx.lineCap = 'round';
            for (let i = 0; i < 6; i++) {
                const x = ((rnd(i * 4) * W + t * (60 + i * 8)) % (W + 200)) - 100, y = 160 + rnd(i * 9) * 260 + Math.sin(t * 2 + i) * 10;
                const f = 12 + Math.sin(t * 8 + i) * 8;
                ctx.beginPath(); ctx.moveTo(x - 26, y - f); ctx.quadraticCurveTo(x - 10, y - 4, x, y); ctx.quadraticCurveTo(x + 10, y - 4, x + 26, y - f); ctx.stroke();
            }
            // nadi + ghaat ki seedhiyan
            const ry = 1000;
            ctx.fillStyle = '#c2410c'; ctx.fillRect(0, ry, W, 300);
            ctx.strokeStyle = 'rgba(254,240,138,0.5)'; ctx.lineWidth = 6;
            for (let i = 0; i < 6; i++) {
                const w = 260 - i * 30, y = ry + 20 + i * 34;
                ctx.beginPath(); ctx.moveTo(540 - w / 2 + Math.sin(t * 2 + i) * 12, y); ctx.lineTo(540 + w / 2 + Math.sin(t * 2 + i) * 12, y); ctx.stroke();
            }
            ctx.fillStyle = '#7c2d12';
            for (let s = 0; s < 4; s++) { ctx.fillRect(0, ry - 40 + s * 40, 220 - s * 40, 40); ctx.fillRect(W - 220 + s * 40, ry - 40 + s * 40, 220 - s * 40, 40); }
            bottomFade(ctx, '28, 10, 3');
            [110, 970].forEach((x, i) => diya(ctx, x, 1030, 1.0, t, i + 3));
        },
    };

    const PARTICLES = Array.from({ length: 24 }, (_, i) => ({
        x: ((i * 257) % W), y: ((i * 389) % H), r: 4 + (i % 6) * 2.5, sp: 16 + (i % 5) * 9, ph: i * 0.7, gold: i % 3 === 0,
    }));

    let pandit = null, body = null, arm = null, loadPromise = null;
    let customBgImg = null, customBgSrc = '';

    function preloadDeities(it) {
        if (!loadPromise) {
            const load = (src, set) => new Promise(res => {
                const img = new Image();
                img.onload = () => { set(img); res(); };
                img.onerror = () => res();
                img.src = src;
            });
            loadPromise = Promise.all([
                ...Object.keys(POSES).map(id => load(POSE_BASE + id + '.png', i => { POSE_IMG[id] = i; })),
                load(SRC, i => { pandit = i; }),
                load(SRC_BODY, i => { body = i; }),
                load(SRC_ARM, i => { arm = i; }),
            ]);
        }
        const fonts = window.CanvasKit ? window.CanvasKit.ensureFonts() : null;
        const bgUrl = it?.bgDataUrl || '';
        if (!bgUrl) {
            customBgImg = null; customBgSrc = '';
            return Promise.all([loadPromise, fonts]);
        }
        if (bgUrl === customBgSrc && customBgImg) return Promise.all([loadPromise, fonts]);
        const bgP = new Promise(res => {
            const img = new Image();
            img.onload = () => { customBgImg = img; customBgSrc = bgUrl; res(); };
            img.onerror = () => { customBgImg = null; customBgSrc = ''; res(); };
            img.src = bgUrl;
        });
        return Promise.all([loadPromise, fonts, bgP]);
    }

    /**
     * 🎙 Awaaz ki WAV → loudness envelope (fps per second, 0..1) — lip-sync isi se.
     * Browser me hi decode hota hai, server ko kuch nahi bhejna.
     */
    async function envelope(url, fps = 30) {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC || !url) return null;
        const ac = new AC();
        try {
            const buf = await ac.decodeAudioData(await (await fetch(url)).arrayBuffer());
            const data = buf.getChannelData(0), step = Math.max(1, Math.floor(buf.sampleRate / fps));
            const out = [];
            for (let i = 0; i < data.length; i += step) {
                let s = 0;
                const end = Math.min(data.length, i + step);
                for (let k = i; k < end; k++) s += data[k] * data[k];
                out.push(Math.sqrt(s / Math.max(1, end - i)));
            }
            const sorted = [...out].sort((a, b) => a - b);
            const peak = sorted[Math.floor(sorted.length * 0.95)] || 1;
            return { fps, values: out.map(v => Math.min(1, v / peak)) };
        } catch (e) {
            return null;
        } finally {
            ac.close?.();
        }
    }

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeInOut = t => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const easeBack = t => { t = clamp(t); const c = 1.6; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };

    function rr(ctx, x, y, w, h, r) { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); }

    // 🎨 Background / design theme / animation (_pandit_looks) — it.bg, it.skin, it.anim; khali = auto (it.look)
    const LK = window.PanditLooks({ W, H, TAU, vGrad, glow, rays, diya, toran, shikhar, bottomFade, stars, rnd, rr, clamp, lerp, easeOut, easeInOut, easeBack });
    Object.assign(SCENE_DRAW, LK.scenes);

    /** Ek line ko maxW me fit karo — font chhota karke (text kabhi pichkaya nahi jaata). */
    function fitFont(ctx, text, weight, size, minSize, maxW) {
        let s = size;
        for (;;) {
            ctx.font = `${weight} ${s}px ${FONT}`;
            if (ctx.measureText(text).width <= maxW || s <= minSize) return s;
            s -= 2;
        }
    }

    // ---------- 👄 Munh kitna khula (0..1) ----------
    function mouthOpen(voice, vt, local, dur) {
        const env = voice && voice.env;
        if (env && env.values.length) {
            const f = vt * env.fps, i = Math.floor(f);
            if (i >= env.values.length - 1) return 0;
            // attack tez, release dheere — munh jhatke se band nahi hota
            const v = lerp(env.values[Math.max(0, i)], env.values[i + 1], f - i);
            const prev = env.values[Math.max(0, i - 2)] || 0;
            const lvl = Math.max(v, prev * 0.6);
            return clamp((lvl - 0.12) / 0.62);
        }
        // Awaaz abhi bani nahi (preview): bolne jaisa — sirf beat ke bolne wale hisse me
        if (local < 0.15 || local > dur - 0.45) return 0;
        const s = Math.abs(Math.sin(vt * 10.5) * Math.sin(vt * 3.3 + 1.1));
        return clamp((s - 0.15) * 1.3);
    }

    // ---------- 👁 Palak: har ~3–4.5 sec, 0.15 sec ki ----------
    function blinkAmount(t) {
        let at = 1.3, k = 0;
        while (at < t + 1) {
            const d = t - at;
            if (d >= 0 && d < 0.16) return d < 0.07 ? d / 0.07 : 1 - (d - 0.07) / 0.09;
            at += 2.8 + ((k * 7919) % 17) / 10;   // 2.8–4.4 sec, bina pattern ke
            k++;
        }
        return 0;
    }

    /** Camera ki chaal ke saath; 'mix' me beat badalne par purana background 0.4 sec me ghul jaata hai. */
    function drawBackdrop(ctx, it, t, seg = 0, since = 9) {
        const id = LK.bgAt(it, seg), prev = seg > 0 ? LK.bgAt(it, seg - 1) : id, p = clamp(since / 0.4);
        const layer = (bg, a) => { ctx.save(); LK.camera(ctx, LK.anim(it), t); ctx.globalAlpha = a; drawScene(ctx, it, t, bg); ctx.restore(); };
        if (!customBgImg && prev !== id && p < 1) {
            // Scene khud alpha set nahi karte, isliye globalAlpha poore scene par lagta hai
            layer(prev, 1); layer(id, p);
        } else layer(id, 1);
    }

    function drawScene(ctx, it, t, bg) {
        if (customBgImg) {
            const zoom = 1.03 + 0.02 * Math.sin(t * 0.35);
            const iw = customBgImg.naturalWidth || W, ih = customBgImg.naturalHeight || H;
            const sc = Math.max(W / iw, H / ih) * zoom;
            const dw = iw * sc, dh = ih * sc;
            ctx.drawImage(customBgImg, (W - dw) / 2, (H - dh) / 2, dw, dh);
            const scrim = ctx.createLinearGradient(0, 0, 0, H);
            scrim.addColorStop(0, 'rgba(0,0,0,0.22)');
            scrim.addColorStop(0.5, 'rgba(0,0,0,0.12)');
            scrim.addColorStop(1, 'rgba(2,10,8,0.92)');
            ctx.fillStyle = scrim; ctx.fillRect(0, 0, W, H);
        } else if (SCENE_DRAW[bg]) {
            ctx.save();
            SCENE_DRAW[bg](ctx, t);
            ctx.restore();
            return;   // scene ke apne particles (sikke/barf/confetti) — upar wale dhool-kan nahi
        } else {
            const M = MOODS[it.palette] || MOODS.royal;
            const [sky0, sky1, bushDark, botDark] = M.sky;
            const sky = ctx.createLinearGradient(0, 0, 0, H);
            sky.addColorStop(0, sky0); sky.addColorStop(0.28, sky1);
            sky.addColorStop(0.65, bushDark); sky.addColorStop(1, botDark);
            ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);

            const sun = ctx.createRadialGradient(W * 0.85, H * 0.14, 15, W * 0.85, H * 0.14, 620);
            sun.addColorStop(0, `rgba(${M.sun}, 0.88)`);
            sun.addColorStop(0.4, `rgba(${M.sun}, 0.32)`);
            sun.addColorStop(1, `rgba(${M.sun}, 0)`);
            ctx.fillStyle = sun; ctx.fillRect(0, 0, W, H * 0.6);

            // Door mandir ka shikhar
            ctx.save();
            ctx.fillStyle = M.temple;
            ctx.beginPath();
            ctx.moveTo(705, 840); ctx.lineTo(810, 585); ctx.lineTo(840, 532);
            ctx.lineTo(870, 585); ctx.lineTo(975, 840); ctx.closePath(); ctx.fill();
            ctx.fillRect(837, 495, 6, 45);
            ctx.beginPath(); ctx.moveTo(843, 498); ctx.lineTo(882, 510); ctx.lineTo(843, 524); ctx.fill();
            ctx.restore();

            const sway = Math.sin(t * 1.1) * 7;
            [
                [135 + sway * 0.5, 645, 232, M.bush[0]],
                [330 - sway * 0.3, 705, 210, M.bush[1]],
                [915 - sway * 0.5, 645, 247, M.bush[2]],
                [765 + sway * 0.4, 735, 195, M.bush[3]],
                [540, 840, 330, M.bush[4]],
            ].forEach(([bx, by, br, col]) => {
                ctx.fillStyle = col;
                ctx.beginPath(); ctx.arc(bx, by, br, 0, TAU); ctx.fill();
            });
            for (let i = 0; i < 9; i++) {
                const lx = i < 4 ? (52 + i * 72) : (W - 52 - (i - 4) * 66);
                const ly = 315 + (i % 3) * 57 + Math.sin(t * 1.4 + i) * 6;
                ctx.save();
                ctx.translate(lx, ly);
                ctx.rotate((i < 4 ? 0.35 : -0.35) + Math.sin(t + i) * 0.05);
                ctx.fillStyle = M.leaf[i % 2];
                ctx.beginPath(); ctx.ellipse(0, 0, 62, 24, 0, 0, TAU); ctx.fill();
                ctx.restore();
            }
            const botGrad = ctx.createLinearGradient(0, H * 0.5, 0, H);
            botGrad.addColorStop(0, `rgba(${M.fade}, 0)`);
            botGrad.addColorStop(0.46, `rgba(${M.fade}, 0.72)`);
            botGrad.addColorStop(1, `rgba(${M.fade}, 0.96)`);
            ctx.fillStyle = botGrad; ctx.fillRect(0, H * 0.5, W, H * 0.5);
        }

        PARTICLES.forEach(p => {
            const py = ((p.y - t * p.sp) % H + H) % H;
            const px = p.x + Math.sin(t * 0.9 + p.ph) * 20;
            ctx.fillStyle = p.gold ? 'rgba(253, 224, 71, 0.28)' : 'rgba(255, 255, 255, 0.14)';
            ctx.beginPath(); ctx.arc(px, py, p.r, 0, TAU); ctx.fill();
        });
    }

    /** Is beat ka camera (pichhle beat ke shot se smooth badlaav + beat ke andar halka push-in). */
    /**
     * 🙋 Haath + shareer content ke hisaab se: angle (radian, minus = haath bahar), lift (px), lean (shareer jhukna).
     *  explain = bolte hue haath hilta hai (awaaz jitni tez, utna) · warn = ungli/hatheli se "na-na" ·
     *  namaste = aashirwad: hatheli aage, sthir · intro = namaskar me halka hilana
     */
    // HD pandit ke paas 3 hi andaaz — naye gesture unme se kisi par
    const HD_G = { bless: 'namaste', puja: 'namaste', heart: 'namaste', point: 'warn', think: 'explain', book: 'explain' };
    function gestureMotion(g, t, lvl, speaking) {
        g = HD_G[g] || g;
        if (g === 'warn') return { a: -0.03 + 0.11 * Math.sin(t * 6.2) * (0.35 + 0.65 * speaking), lift: -8, lean: 0.010, hs: 1.02 };
        if (g === 'namaste') return { a: 0.05 + 0.02 * Math.sin(t * 1.3), lift: -12, lean: -0.006, hs: 1.05 };
        if (g === 'hello') return { a: -0.06 + 0.14 * Math.sin(t * 8), lift: -6, lean: 0, hs: 1.0 };
        return { a: -0.03 - 0.14 * lvl + 0.03 * Math.sin(t * 1.9), lift: -10 * lvl, lean: 0.006 * Math.sin(t * 0.9) + 0.004 * lvl, hs: 1 + 0.02 * lvl };
    }

    function motion(it, tl, seg, t, local, dur, intro) {
        if (intro) return gestureMotion('hello', t, 0, 0);
        const beats = it.beats || [];
        const vt = Math.max(0, t - LEAD);
        // pichhle 0.35s ki awaaz ka ausat (haath jhatke se nahi hilta)
        let lvl = 0;
        for (let k = 0; k < 5; k++) lvl += mouthOpen(tl.voice, Math.max(0, vt - k * 0.07), local - k * 0.07, dur);
        lvl /= 5;
        const speaking = local > 0.15 && local < dur - 0.45 ? 1 : 0;
        const cur = gestureMotion((beats[seg] || {}).gesture || 'explain', t, lvl, speaking);
        const prev = seg === 0 ? gestureMotion('hello', t, 0, 0) : gestureMotion((beats[seg - 1] || {}).gesture || 'explain', t, lvl, speaking);
        const p = easeInOut(local / 0.55);
        return { a: lerp(prev.a, cur.a, p), lift: lerp(prev.lift, cur.lift, p), lean: lerp(prev.lean, cur.lean, p), hs: lerp(prev.hs, cur.hs, p) };
    }

    function camera(it, seg, local, dur, intro) {
        const beats = it.beats || [];
        const gOf = i => { const g = (beats[i] || {}).gesture || 'explain'; return HD_G[g] || g; };
        const shotOf = i => SHOTS[SHOT_OF[gOf(i)] || 'medium'];
        // Content ke hisaab se jagah: samjhaana = baari-baari baayen/daayen, warn/aashirwad = beech me
        const shiftOf = i => gOf(i) === 'explain' ? (i % 2 ? -115 : 115) : 0;
        if (intro) return { ...SHOTS.wide, dx: 0 };
        const to = shotOf(seg), from = seg === 0 ? SHOTS.wide : shotOf(seg - 1);
        const p = easeInOut(local / 0.85);
        const push = 1 + 0.03 * clamp(local / Math.max(1, dur));
        return {
            z: lerp(from.z, to.z, p) * push, fx: lerp(from.fx, to.fx, p), fy: lerp(from.fy, to.fy, p),
            dx: lerp(seg === 0 ? 0 : shiftOf(seg - 1), shiftOf(seg), p),
        };
    }

    function drawPandit(ctx, t, cam, open, blink, warn, mo = null, stg = STAGINGS[0], skin = null) {
        if (!pandit) return;
        mo = mo || { a: 0, lift: 0, lean: 0, hs: 1 };
        // Close-up me chehra beech ki taraf khiske (side wala staging bhi close me centred)
        const pull = clamp((cam.z - 1) / 0.55);
        // staging (video) + beat ki jagah (content); side wala staging khisakne par bhi frame me rahe
        const sx = clamp(lerp(stg.x, 540, pull) + (cam.dx || 0) * (1 - pull), 380, 700), sy = lerp(stg.y, STAGE.y, pull);
        const s = (stg.base / 1024) * cam.z;
        const x0 = sx - cam.fx * s, y0 = sy - cam.fy * s;
        const map = (px, py) => [x0 + px * s, y0 + py * s];

        // Sir ke peeche roshni (warning par laal)
        const [hx, hy] = map(505, 190);
        if (skin) LK.aura(ctx, skin, hx, hy, t);
        const halo = ctx.createRadialGradient(hx, hy, 30, hx, hy, 420 * cam.z);
        halo.addColorStop(0, warn ? 'rgba(254, 202, 202, 0.55)' : 'rgba(254, 240, 138, 0.62)');
        halo.addColorStop(0.55, warn ? 'rgba(239, 68, 68, 0.18)' : 'rgba(251, 191, 36, 0.20)');
        halo.addColorStop(1, 'rgba(251, 191, 36, 0)');
        ctx.fillStyle = halo;
        ctx.beginPath(); ctx.arc(hx, hy, 420 * cam.z, 0, TAU); ctx.fill();

        ctx.save();
        if (stg.mirror) { ctx.translate(sx, 0); ctx.scale(-1, 1); ctx.translate(-sx, 0); }
        // Saans + dheere jhoolna + content ke hisaab se aage/peeche jhukna
        const [bx, by] = map(512, 1000);
        ctx.translate(bx, by);
        ctx.rotate(Math.sin(t * 0.8) * 0.006 + mo.lean);
        ctx.scale(1, 1 + Math.sin(t * 2.2) * 0.005);
        ctx.translate(-bx, -by);

        if (body && arm) {
            ctx.drawImage(body, x0, y0, FACE.size * s, FACE.size * s);
            const [wx, wy] = map(WRIST[0], WRIST[1]);
            ctx.save();
            ctx.translate(wx, wy + mo.lift * s);
            ctx.rotate(mo.a);
            ctx.scale(mo.hs, mo.hs);
            ctx.translate(-wx, -wy);
            ctx.drawImage(arm, x0, y0, FACE.size * s, FACE.size * s);
            ctx.restore();
        } else {
            ctx.drawImage(pandit, x0, y0, FACE.size * s, FACE.size * s);
        }

        // 👁 Palak
        if (blink > 0.02) {
            FACE.eyes.forEach(([ex, ey]) => {
                const [cx, cy] = map(ex, ey);
                const rx = FACE.eyeRx * s, ry = FACE.eyeRy * s;
                const top = cy - ry * 1.15, lidY = top + ry * 2.3 * blink;
                ctx.save();
                ctx.beginPath(); ctx.ellipse(cx, cy, rx * 1.12, ry * 1.25, 0, 0, TAU); ctx.clip();
                ctx.fillStyle = FACE.lid;
                ctx.fillRect(cx - rx * 1.2, top - 2, rx * 2.4, lidY - top + 2);
                ctx.restore();
                ctx.strokeStyle = FACE.lash; ctx.lineWidth = Math.max(1.5, 2.6 * s); ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(cx - rx * 1.05, lidY - ry * 0.15);
                ctx.quadraticCurveTo(cx, lidY + ry * 0.35 * (1 - blink * 0.5), cx + rx * 1.05, lidY - ry * 0.15);
                ctx.stroke();
            });
        }

        // 👄 Munh — moonchh ke neeche khulta hai: andar ka andhera, upar daant, neeche jeebh aur hont
        if (open > 0.04) {
            const [mx, my] = map(FACE.mouth[0], FACE.mouth[1]);
            const w = (FACE.mouthW - 4 * open) * s, h = (3 + 20 * open) * s;
            const top = map(0, FACE.mustacheBottom)[1];
            const cy = Math.max(top + h * 0.5, my + h * 0.32);
            // Neeche ka hont (khule munh ke saath neeche aata hai)
            ctx.fillStyle = FACE.lip;
            ctx.beginPath(); ctx.ellipse(mx, cy + h * 0.5, w * 0.48, Math.max(2, 4.2 * s), 0, 0, TAU); ctx.fill();
            ctx.save();
            ctx.beginPath(); ctx.ellipse(mx, cy, w / 2, h / 2, 0, 0, TAU); ctx.clip();
            ctx.fillStyle = FACE.inside; ctx.fillRect(mx - w, cy - h, w * 2, h * 2);
            if (open > 0.25) { ctx.fillStyle = FACE.teeth; ctx.fillRect(mx - w / 2, cy - h / 2, w, h * 0.24); }
            if (open > 0.45) { ctx.fillStyle = FACE.tongue; ctx.beginPath(); ctx.ellipse(mx, cy + h * 0.42, w * 0.3, h * 0.24, 0, 0, TAU); ctx.fill(); }
            ctx.restore();
        }
        ctx.restore();
    }

    /** Library ka ek pose: khade = poora shareer (pair neeche card ke peeche), baithe = aasan par. */
    function poseBox(id, stg, shift) {
        const P = POSES[id];
        const standing = P.post === 'standing';
        const sc = standing ? 1120 / P.h : 740 / P.h;
        const bottom = standing ? 1530 : 1228;
        const cx = clamp(stg.x + shift, 300, 780);
        return { P, sc, bottom, cx, top: bottom - P.h * sc, left: cx - (P.w * sc) / 2, standing, mirror: stg.mirror && P.mirror };
    }

    function drawOnePose(ctx, id, box, t, alpha, pop, open, lvl, warn, skin = null) {
        const img = POSE_IMG[id];
        if (!img || alpha <= 0.01) return;
        const { P, sc, bottom, cx, top, left, standing, mirror } = box;
        const dw = P.w * sc, dh = P.h * sc;
        ctx.save();
        ctx.globalAlpha = alpha;
        // zameen: khade = parchhai, baithe = laal aasan
        if (standing) {
            ctx.fillStyle = 'rgba(0,0,0,0.32)';
            ctx.beginPath(); ctx.ellipse(cx, bottom - 6, dw * 0.38, 22, 0, 0, TAU); ctx.fill();
        } else {
            ctx.fillStyle = '#7f1d1d';
            ctx.beginPath(); ctx.ellipse(cx, bottom - 18, dw * 0.56, 46, 0, 0, TAU); ctx.fill();
            ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 5; ctx.stroke();
        }
        // sir ke peeche roshni
        const hy = top + (P.mouth[1] - 14) * sc;
        if (skin) LK.aura(ctx, skin, cx, hy, t);
        const halo = ctx.createRadialGradient(cx, hy, 20, cx, hy, 300);
        halo.addColorStop(0, warn ? 'rgba(254, 202, 202, 0.55)' : 'rgba(254, 240, 138, 0.6)');
        halo.addColorStop(1, 'rgba(251, 191, 36, 0)');
        ctx.fillStyle = halo; ctx.beginPath(); ctx.arc(cx, hy, 300, 0, TAU); ctx.fill();

        // saans + halka jhoolna (pairon se) + bolte hue halki hilchal + badalte waqt pop
        ctx.translate(cx, bottom);
        ctx.rotate(Math.sin(t * 0.8) * 0.008 + (warn ? Math.sin(t * 5.5) * 0.004 : 0));
        ctx.scale(pop, pop * (1 + Math.sin(t * 2.2) * 0.006));
        ctx.translate(0, -lvl * 4);
        if (mirror) ctx.scale(-1, 1);
        ctx.translate(-dw / 2, -dh);
        ctx.drawImage(img, 0, 0, dw, dh);
        // 👄 lip-sync: moonchh ke neeche
        if (open > 0.05) {
            const mx = P.mouth[0] * sc, my = P.mouth[1] * sc;
            // moonchh ki chaudai ke hisaab se (chhote sheet pose aur HD pose dono par ek jaisa)
            const w = P.mw * sc * 0.5 * (1 - 0.12 * open), h = P.mw * sc * (0.05 + 0.28 * open);
            const cy = my + h * 0.35;
            ctx.fillStyle = '#b4532a';
            ctx.beginPath(); ctx.ellipse(mx, cy + h * 0.5, w * 0.46, Math.max(1.5, P.mw * sc * 0.055), 0, 0, TAU); ctx.fill();
            ctx.fillStyle = '#3d0f0a';
            ctx.beginPath(); ctx.ellipse(mx, cy, w / 2, h / 2, 0, 0, TAU); ctx.fill();
            if (open > 0.3) { ctx.fillStyle = '#f7efe4'; ctx.fillRect(mx - w * 0.38, cy - h / 2 + 0.5, w * 0.76, h * 0.22); }
        }
        ctx.restore();
    }

    /** Library mode: beat ke pose par cut (0.3s crossfade + pop), beat ke andar halka zoom, warn par close. */
    function drawLibrary(ctx, it, tl, seg, t, local, dur, intro) {
        const plan = posePlan(it), stg = stagingOf(it), beats = it.beats || [];
        if (!plan.length) return;
        const b = beats[seg] || {};
        const vt = Math.max(0, t - LEAD);
        const open = intro ? 0 : mouthOpen(tl.voice, vt, local, dur);
        let lvl = 0;
        for (let k = 0; k < 4; k++) lvl += intro ? 0 : mouthOpen(tl.voice, Math.max(0, vt - k * 0.08), local - k * 0.08, dur);
        lvl /= 4;
        const shiftOf = i => ['explain', 'point', 'think', 'book'].includes((beats[i] || {}).gesture || 'explain') ? (i % 2 ? -110 : 110) : 0;
        const cur = poseBox(plan[seg], stg, shiftOf(seg));
        const warn = !intro && (b.gesture === 'warn' || b.gesture === 'point');

        // camera: beat ke andar dheere paas, warn/point par chehre ki taraf zoom
        const zIn = intro ? 1 : (warn ? lerp(1, 1.16, easeInOut(local / 0.8)) : 1 + 0.035 * clamp(local / Math.max(1, dur)));
        const fy = cur.top + cur.P.mouth[1] * cur.sc + 120;
        ctx.save();
        ctx.translate(cur.cx, fy); ctx.scale(zIn, zIn); ctx.translate(-cur.cx, -fy);

        const fade = intro ? easeOut(t / 0.45) : (seg === 0 ? 1 : easeInOut(local / 0.18));
        if (!intro && seg > 0 && fade < 1) {
            drawOnePose(ctx, plan[seg - 1], poseBox(plan[seg - 1], stg, shiftOf(seg - 1)), t, 1 - fade, 1, 0, 0, false);
        }
        const pop = intro ? lerp(0.94, 1, easeBack(t / 0.6)) : (seg === 0 ? 1 : lerp(0.96, 1, easeBack(local / 0.45)));
        drawOnePose(ctx, plan[seg], cur, t, fade, pop, fade > 0.6 ? open : 0, lvl, warn, LK.skin(it));
        ctx.restore();
    }

    function drawTopHook(ctx, it) {
        const S = LK.skin(it);
        const rows = [it.cover_title || it.title || '', it.cover_sub || ''].filter(Boolean);
        ctx.save();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        rows.forEach((line, idx) => {
            const size = fitFont(ctx, line, 800, idx === 0 ? 46 : 38, 26, W - 200);
            const bw = Math.min(W - 120, ctx.measureText(line).width + 72), bh = idx === 0 ? 82 : 70;
            const bx = (W - bw) / 2, by = 182 + idx * 96;
            ctx.save();
            const [fill, edge, ink] = S.hook[idx];
            ctx.shadowColor = S.neon ? edge : 'rgba(0,0,0,0.35)'; ctx.shadowBlur = S.neon ? 30 : 18; ctx.shadowOffsetY = S.neon ? 0 : 6;
            ctx.fillStyle = fill;
            LK.path(ctx, bx, by, bw, bh, S.shape); ctx.fill();
            ctx.restore();
            ctx.strokeStyle = edge; ctx.lineWidth = 4.5;
            LK.path(ctx, bx, by, bw, bh, S.shape); ctx.stroke();
            ctx.font = `800 ${size}px ${FONT}`;
            ctx.fillStyle = ink;
            ctx.fillText(line, W / 2, by + bh / 2 + 2);
        });
        ctx.restore();
    }

    /** Badge ke shuru ka emoji icon ban jaata hai (text me dobara nahi). ❌ / ✓ alert ho to wahi icon. */
    function splitBadge(b, idx) {
        const raw = String(b.badge || '').trim() || ('Point ' + (idx + 1));
        const m = raw.match(/^(\p{Extended_Pictographic}\uFE0F?|\p{Regional_Indicator}{2}|[♈-♓]\uFE0F?)\s*/u);
        return { icon: m ? m[1] : '✨', text: m ? raw.slice(m[0].length) : raw };
    }

    function drawBeatCard(ctx, b, local, idx, it) {
        if (easeOut(local / 0.35) <= 0.01) return;
        const S = LK.skin(it), [fill, line, head, body2] = S.card;
        const y = 1540, cx = 60, cw = W - 120, ch = 132;   // subtitle aur progress ke neeche — Pandit ji par nahi chadhta
        const { icon, text } = splitBadge(b, idx);
        const sub = String(b.line1 || b.line2 || '').replace(/\*/g, '').trim();
        const alertIcon = b.alert === 'forbidden' ? '✗' : (b.alert === 'check' ? '✓' : null);
        const circle = b.alert === 'forbidden' || b.gesture === 'warn' ? '#dc2626' : (b.alert === 'check' || b.gesture === 'namaste' ? '#047857' : '#d97706');

        ctx.save();
        LK.enter(ctx, LK.anim(it), local, W / 2, y + ch / 2);
        ctx.shadowColor = S.neon ? line : 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 24;
        ctx.fillStyle = fill;
        LK.path(ctx, cx, y, cw, ch, S.shape); ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = line; ctx.lineWidth = 4.5;
        LK.path(ctx, cx, y, cw, ch, S.shape); ctx.stroke();

        ctx.fillStyle = circle;
        ctx.beginPath(); ctx.arc(cx + 76, y + ch / 2, 44, 0, TAU); ctx.fill();
        ctx.strokeStyle = '#fde68a'; ctx.lineWidth = 3.5; ctx.stroke();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = '#ffffff';
        ctx.font = `800 ${alertIcon ? 52 : 44}px ${FONT}`;
        ctx.fillText(alertIcon || icon, cx + 76, y + ch / 2 + 2);

        ctx.textAlign = 'left';
        const maxW = cw - 170;
        fitFont(ctx, text, 800, 40, 26, maxW); ctx.fillStyle = head;
        ctx.fillText(text, cx + 140, y + (sub ? 46 : ch / 2 + 2));
        if (sub) {
            fitFont(ctx, sub, 600, 31, 22, maxW); ctx.fillStyle = body2;
            ctx.fillText(sub, cx + 140, y + 94);
        }
        ctx.restore();
    }

    /** Karaoke: 4-4 shabd, bola ja raha shabd peela. Reels ke neeche wale UI se upar (y ≤ 1480). */
    function drawKaraoke(ctx, text, local, dur, it) {
        const S = LK.skin(it), A = LK.anim(it), [pill, ink, on, edge] = S.kar;
        const words = String(text || '').trim().split(/\s+/).filter(Boolean);
        if (!words.length) return;
        const p = clamp(local / Math.max(0.5, dur - 0.3), 0, 0.999);
        const weights = words.map(w => Math.max(2, w.length));
        const totalW = weights.reduce((a, b) => a + b, 0);
        let target = p * totalW, activeIdx = words.length - 1, acc = 0;
        for (let i = 0; i < words.length; i++) { acc += weights[i]; if (target <= acc) { activeIdx = i; break; } }
        const page = Math.floor(activeIdx / 4);
        const slice = words.slice(page * 4, page * 4 + 4);
        const localActive = activeIdx - page * 4;

        ctx.save();
        ctx.font = `800 50px ${FONT}`;
        ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        const gap = 18;
        const widths = slice.map(w => ctx.measureText(w).width);
        const lineW = widths.reduce((a, b) => a + b, 0) + gap * Math.max(0, slice.length - 1);
        const scale = Math.min(1, (W - 160) / lineW);
        const pillW = lineW * scale + 64;
        ctx.fillStyle = pill;
        rr(ctx, (W - pillW) / 2, 1392, pillW, 84, 24); ctx.fill();
        ctx.translate(W / 2, 1435);
        ctx.scale(scale, scale);
        let x = -lineW / 2;
        slice.forEach((word, k) => {
            const act = k === localActive, m = act ? LK.word(A, local) : { s: 1, dy: 0 };
            ctx.save();
            ctx.translate(x + widths[k] / 2, m.dy); ctx.scale(m.s, m.s);
            ctx.lineJoin = 'round'; ctx.lineWidth = 10; ctx.strokeStyle = edge;
            ctx.strokeText(word, -widths[k] / 2, 0);
            if (act && A.word === 'glow') { ctx.shadowColor = on; ctx.shadowBlur = 26; }
            ctx.fillStyle = act ? on : ink;
            ctx.fillText(word, -widths[k] / 2, 0);
            ctx.restore();
            x += widths[k] + gap;
        });
        ctx.restore();
    }

    function drawProgress(ctx, p, it) {
        ctx.save();
        ctx.fillStyle = 'rgba(255, 255, 255, 0.22)';
        rr(ctx, 90, 1500, W - 180, 8, 4); ctx.fill();
        ctx.fillStyle = LK.skin(it).bar;
        rr(ctx, 90, 1500, (W - 180) * clamp(p), 8, 4); ctx.fill();
        ctx.restore();
    }

    function speech(it) {
        return (it.beats || []).map(b => String(b.say || '').trim());
    }

    /** cuts[i] = beat i kab shuru (video ka samay, LEAD ke saath; cuts[0] = 0). */
    function timeline(it, voice) {
        const segs = speech(it), n = Math.max(1, segs.length);
        if (voice && voice.starts && voice.starts.length === n) {
            const cuts = voice.starts.map((s, i) => (i === 0 ? 0 : LEAD + s - 0.12));
            return { total: LEAD + voice.seconds + 0.8, cuts, voiceAt: LEAD, voice };
        }
        const cuts = [0];
        let at = LEAD;
        for (let i = 0; i < n - 1; i++) { at += Math.max(4.0, (segs[i]?.length || 30) / 14 + 0.7); cuts.push(at); }
        return { total: at + Math.max(4.2, (segs[n - 1]?.length || 30) / 14 + 0.9), cuts, voiceAt: LEAD, voice: null };
    }

    function frame(ctx, it, tl, t) {
        // Pandit ki PNG badi karke banti hai — browser ki default (low) scaling se dhundhli ho jaati hai
        ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
        const beats = it.beats || [];
        const vt = Math.max(0, t - LEAD);
        let seg = 0;
        for (let i = 1; i < tl.cuts.length; i++) if (t >= tl.cuts[i]) seg = i;
        const b = beats[seg] || beats[0] || {};
        const segStart = seg === 0 ? LEAD : tl.cuts[seg];
        const segEnd = tl.cuts[seg + 1] ?? tl.total;
        const local = Math.max(0, t - segStart);
        const dur = Math.max(1.0, segEnd - segStart);
        const intro = t < LEAD;

        const since = seg > 0 ? t - tl.cuts[seg] : 9, until = tl.cuts[seg + 1] !== undefined ? tl.cuts[seg + 1] - t : 9;
        drawBackdrop(ctx, it, t, seg, since);
        if (modeOf(it) !== 'hd' && Object.keys(POSE_IMG).length) {
            drawLibrary(ctx, it, tl, seg, t, local, dur, intro);
        } else {
        const cam = camera(it, seg, local, dur, intro);
        drawPandit(ctx, t, cam, intro ? 0 : mouthOpen(tl.voice, vt, local, dur), blinkAmount(t), !intro && b.gesture === 'warn',
            motion(it, tl, seg, t, local, dur, intro), stagingOf(it), LK.skin(it));
        }
        ctx.save(); LK.transition(ctx, LK.anim(it), LK.skin(it), since, until, seg); ctx.restore();
        drawTopHook(ctx, it);
        drawBeatCard(ctx, b, intro ? 0 : local, seg, it);
        if (!intro) drawKaraoke(ctx, b.say, local, dur, it);
        drawProgress(ctx, t / Math.max(1, tl.total), it);
    }

    function coverDataUrl(it) {
        const cv = document.createElement('canvas');
        cv.width = 720; cv.height = 1280;
        const ctx = cv.getContext('2d', { alpha: false });
        ctx.setTransform(720 / W, 0, 0, 1280 / H, 0, 0);
        ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
        drawBackdrop(ctx, it, 1.0);
        if (modeOf(it) !== 'hd' && Object.keys(POSE_IMG).length) {
            drawLibrary(ctx, it, { voice: null, cuts: [0], total: 10 }, 0, LEAD + 1.0, 1.0, 5, false);
        } else {
            drawPandit(ctx, 1.0, { ...SHOTS.wide }, 0, 0, false, gestureMotion('namaste', 1.0, 0, 0), stagingOf(it), LK.skin(it));
        }
        drawTopHook(ctx, it);
        drawBeatCard(ctx, (it.beats || [])[0] || {}, 1, 0, it);
        const cta = String(it.cover_cta || '').trim();
        if (cta) {
            ctx.save();
            const size = fitFont(ctx, cta, 800, 38, 24, W - 260);
            const pw = Math.min(W - 160, ctx.measureText(cta).width + 80);
            ctx.fillStyle = 'rgba(136,24,42,0.94)'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 4;
            rr(ctx, (W - pw) / 2, 1392, pw, 84, 42); ctx.fill(); ctx.stroke();
            ctx.font = `800 ${size}px ${FONT}`;
            ctx.fillStyle = '#fff5dc'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(cta, W / 2, 1436);
            ctx.restore();
        }
        return cv.toDataURL('image/jpeg', 0.92);
    }

    // HD: poora 1080×1920 canvas + 6 Mbps (720p / 2 Mbps par chehra aur kapde dhundhle the)
    const encodeOpts = { width: 1080, height: 1920, bitrate: 6_000_000 };

    /** Panel ke chhote chitra ke liye: sirf background. */
    function bgThumb(canvas, bg, palette = 'royal') {
        const ctx = canvas.getContext('2d', { alpha: false }), keep = customBgImg;
        ctx.setTransform(canvas.width / W, 0, 0, canvas.height / H, 0, 0);
        customBgImg = null;
        drawScene(ctx, { palette }, 1.5, bg);
        customBgImg = keep;
    }

    return { looks: LK, bgThumb, LEAD, speech, timeline, frame, coverDataUrl, preloadDeities, envelope, encodeOpts };
})();
</script>
