{{--
    🎨 Pandit video ke "look" — window.PanditLooks(helpers) (sirf _pandit_engine ise bulata hai, isse pehle include ho)

    Look = background (scene) + design theme (dabbe / rang / sir ke peeche ka chakra) + animation (transition / entry / camera).
    it.bg / it.skin / it.anim = user ka chuna hua; khali = auto: it.look (server ka ginti number) se — har nayi video alag.
    it.bg = 'mix' → har beat me background badalta hai.
    Sab kuch t se tay (random nahi) — preview aur final video ek jaise. Text ki jagah engine wali hi (ReelSafe).
--}}
<script>
window.PanditLooks = function (h) {
    const { W, H, TAU, vGrad, glow, rays, diya, toran, shikhar, bottomFade, stars, rnd, rr, clamp, lerp, easeOut, easeInOut, easeBack } = h;

    // ───────── 🏞 BACKGROUNDS ─────────
    const BGS = {
        mandir: '🛕 Mandir', ganga: '🌊 Ganga Aarti', hawan: '🔥 Hawan Ashram', mandala: '🏵 Mandala', mahal: '🏰 Raj Mahal',
        swarg: '☁️ Swarg Lok', savan: '🌧 Savan', granth: '📚 Granthalay', kamal: '🪷 Kamal Sarovar', dhan: '💰 Dhan Varsha',
        kailash: '🔱 Kailash', utsav: '🎆 Utsav', nakshatra: '♈ Nakshatra', ghar: '🏠 Ghar / Vastu', vrindavan: '🦚 Vrindavan',
        surya: '🌅 Suryoday', baag: '🌿 Baag',
    };
    // Topic (AI ka scene) → us par jachne wale background; auto inhi me ghoomta hai
    const TOPIC = {
        mandir:    ['mandir', 'ganga', 'hawan', 'mandala', 'mahal', 'granth', 'swarg'],
        dhan:      ['dhan', 'mahal', 'kamal', 'mandala', 'mandir'],
        kailash:   ['kailash', 'savan', 'ganga', 'hawan', 'mandala'],
        utsav:     ['utsav', 'mahal', 'ganga', 'mandir', 'mandala'],
        nakshatra: ['nakshatra', 'mandala', 'granth', 'swarg', 'ganga', 'surya'],
        ghar:      ['ghar', 'mahal', 'granth', 'mandir', 'hawan'],
        vrindavan: ['vrindavan', 'kamal', 'savan', 'swarg', 'baag'],
        surya:     ['surya', 'swarg', 'ganga', 'kamal', 'hawan'],
    };

    function cloud(ctx, x, y, s, col) {
        ctx.fillStyle = col; ctx.beginPath();
        [[-95, 12, 52], [-40, -22, 70], [32, -30, 78], [98, 8, 56], [0, 22, 74]].forEach(([dx, dy, r]) => { ctx.moveTo(x + dx * s + r * s, y + dy * s); ctx.arc(x + dx * s, y + dy * s, r * s, 0, TAU); });
        ctx.fill();
    }
    function lotus(ctx, x, y, s, col, core) {
        ctx.save(); ctx.translate(x, y); ctx.scale(s, s);
        ctx.fillStyle = '#15803d'; ctx.beginPath(); ctx.ellipse(0, 20, 120, 24, 0, 0, TAU); ctx.fill();
        for (const [n, len, w, c] of [[3, 96, 25, col], [2, 82, 24, core]]) {
            for (let i = -n; i <= n; i++) { ctx.save(); ctx.translate(0, 16); ctx.rotate(i * 0.38); ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(0, 0); ctx.quadraticCurveTo(w, -len * 0.55, 0, -len); ctx.quadraticCurveTo(-w, -len * 0.55, 0, 0); ctx.fill(); ctx.restore(); }
        }
        ctx.restore();
    }
    function flame(ctx, x, y, s, t, ph) {
        glow(ctx, x, y - 90 * s, 300 * s, '255, 150, 50', 0.5 + 0.1 * Math.sin(t * 8 + ph));
        [['#dc2626', 1, 74], ['#f97316', 0.78, 56], ['#fde047', 0.5, 34]].forEach(([c, k, w], j) => {
            const top = (200 + 22 * Math.sin(t * 7 + ph + j)) * k * s, sw = Math.sin(t * 5 + ph + j * 1.4) * 18 * s;
            ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(x - w * s, y);
            ctx.bezierCurveTo(x - w * 1.1 * s, y - top * 0.5, x - w * 0.2 * s + sw * 0.4, y - top * 0.55, x + sw, y - top);
            ctx.bezierCurveTo(x + w * 0.3 * s + sw * 0.4, y - top * 0.5, x + w * 1.1 * s, y - top * 0.4, x + w * s, y);
            ctx.closePath(); ctx.fill();
        });
    }
    /** Ghoomta mandala: rgb rang, har parat ulti disha me. */
    function mandala(ctx, x, y, R, t, rgb, a) {
        ctx.save(); ctx.translate(x, y); ctx.lineWidth = 4;
        [[1, 24, 0.10], [0.78, 16, -0.14], [0.56, 12, 0.2], [0.36, 8, -0.3]].forEach(([k, n, sp], j) => {
            ctx.save(); ctx.rotate(t * sp);
            const r = R * k, inner = R * (k - 0.2);
            ctx.strokeStyle = `rgba(${rgb}, ${a})`; ctx.fillStyle = `rgba(${rgb}, ${a * (j % 2 ? 0.34 : 0.2)})`;
            for (let i = 0; i < n; i++) {
                ctx.rotate(TAU / n); const w = r * Math.PI / n * 0.95;
                ctx.beginPath(); ctx.moveTo(0, -inner); ctx.quadraticCurveTo(w, -(inner + r) / 2, 0, -r); ctx.quadraticCurveTo(-w, -(inner + r) / 2, 0, -inner); ctx.fill(); ctx.stroke();
                ctx.fillRect(-4, -r - 16, 8, 8);
            }
            ctx.beginPath(); ctx.arc(0, 0, inner, 0, TAU); ctx.stroke(); ctx.restore();
        });
        ctx.restore();
    }

    const scenes = {
        // 🌊 Ganga aarti: raat ka ghaat, us paar mandir, tairte diye, bade aarti deep
        ganga(ctx, t) {
            vGrad(ctx, ['#0b1040', '#3b1d6e', '#b4476a', '#1b1748', '#070617']);
            stars(ctx, t, 50, 560, 4);
            glow(ctx, 230, 250, 240, '255, 244, 214', 0.5);
            ctx.fillStyle = '#fff4d6'; ctx.beginPath(); ctx.arc(230, 250, 74, 0, TAU); ctx.fill();
            glow(ctx, 540, 900, 760, '255, 170, 90', 0.55);
            [[70, 190, 250], [220, 150, 180], [370, 210, 330], [710, 210, 330], [860, 150, 180], [1010, 190, 250]].forEach(([x, w, hh]) => shikhar(ctx, x, 912, w, hh, '#2a1148'));
            ctx.fillStyle = '#2a1148'; ctx.fillRect(0, 890, W, 34);
            for (let i = 0; i < 18; i++) { ctx.fillStyle = `rgba(255, 210, 120, ${0.5 + 0.4 * Math.sin(t * 3 + i * 2)})`; ctx.fillRect(24 + i * 61, 898, 10, 14); }
            const rv = ctx.createLinearGradient(0, 924, 0, 1400); rv.addColorStop(0, '#a8486c'); rv.addColorStop(0.3, '#3a2368'); rv.addColorStop(1, '#0b0a26');
            ctx.fillStyle = rv; ctx.fillRect(0, 924, W, H - 924);
            ctx.strokeStyle = 'rgba(255, 214, 150, 0.35)'; ctx.lineWidth = 4;
            for (let r = 0; r < 7; r++) for (let i = 0; i < 6; i++) { const y = 950 + r * 46, x = ((i * 210 + r * 97 + t * (14 + r * 5)) % (W + 160)) - 80; ctx.beginPath(); ctx.moveTo(x - 34 - r * 4, y); ctx.quadraticCurveTo(x, y - 9, x + 34 + r * 4, y); ctx.stroke(); }
            for (let i = 0; i < 9; i++) { const d = i % 3, x = ((rnd(i * 5) * W + t * (12 + d * 9)) % (W + 160)) - 80; diya(ctx, x, 985 + d * 84 + Math.sin(t * 1.6 + i) * 5, 0.55 + d * 0.2, t, i); }
            bottomFade(ctx, '7, 6, 23');
            [118, 962].forEach((x, k) => {                                        // panch-manzil aarti deep
                ctx.fillStyle = '#b7791f'; ctx.fillRect(x - 8, 640, 16, 560);
                for (let r = 0; r < 4; r++) { const w = 46 + r * 20, y = 700 + r * 120; ctx.fillStyle = '#d69e2e'; ctx.beginPath(); ctx.ellipse(x, y, w, 15, 0, 0, TAU); ctx.fill(); for (const s of [-1, 0, 1]) diya(ctx, x + s * w * 0.8, y - 6, 0.5, t, r + s + k * 3); }
            });
        },

        // 🔥 Hawan: van ka ashram, kutiya, do hawan kund, udti chingari
        hawan(ctx, t) {
            vGrad(ctx, ['#fde9b8', '#f0a45a', '#7a4a1e', '#2b2410', '#0d0a05']);
            glow(ctx, 540, 520, 700, '255, 236, 170', 0.7);
            [[-20, 0.42], [170, 0.3], [900, 0.32], [1090, 0.44]].forEach(([x, a], k) => {
                ctx.fillStyle = `rgba(58, 42, 16, ${a + 0.3})`; ctx.fillRect(x - 26, 0, 52, 1200);
                for (let j = 0; j < 6; j++) { ctx.fillStyle = j % 2 ? '#5d6b22' : '#46561b'; ctx.beginPath(); ctx.arc(x + (rnd(j + k * 7) - 0.5) * 250 + Math.sin(t * 0.9 + j) * 6, 60 + rnd(j * 3 + k) * 250, 80 + rnd(j * 5 + k) * 46, 0, TAU); ctx.fill(); }
            });
            [[190, 1010, 1], [890, 1010, -1]].forEach(([x, y]) => {               // kutiya
                ctx.fillStyle = '#7c4a1c'; ctx.fillRect(x - 130, y - 190, 260, 210); ctx.fillStyle = '#2f1a09'; rr(ctx, x - 44, y - 140, 88, 160, 44); ctx.fill();
                ctx.fillStyle = '#b98335'; ctx.beginPath(); ctx.moveTo(x - 190, y - 170); ctx.lineTo(x, y - 400); ctx.lineTo(x + 190, y - 170); ctx.closePath(); ctx.fill();
                ctx.strokeStyle = 'rgba(90, 52, 14, 0.55)'; ctx.lineWidth = 5; for (let i = -4; i <= 4; i++) { ctx.beginPath(); ctx.moveTo(x, y - 396); ctx.lineTo(x + i * 44, y - 172); ctx.stroke(); }
            });
            ctx.fillStyle = '#5a3a17'; ctx.fillRect(0, 1020, W, 900);
            bottomFade(ctx, '13, 10, 5');
            [130, 950].forEach((x, k) => {
                flame(ctx, x, 1130, 1, t, k * 2);
                [[170, '#9a3412'], [210, '#7c2d12'], [250, '#5f210c']].forEach(([w, c], j) => { ctx.fillStyle = c; ctx.fillRect(x - w / 2, 1120 + j * 30, w, 30); ctx.fillStyle = '#fbbf24'; ctx.fillRect(x - w / 2, 1120 + j * 30, w, 4); });
            });
            for (let i = 0; i < 34; i++) { const u = (t * (0.16 + rnd(i) * 0.14) + rnd(i * 3)) % 1, x = (i % 2 ? 130 : 950) + Math.sin(t * 1.5 + i) * (30 + u * 110); ctx.fillStyle = `rgba(255, ${170 + (i % 4) * 20}, 70, ${(1 - u) * 0.95})`; ctx.beginPath(); ctx.arc(x, 1090 - u * 900, 5 - u * 2.5, 0, TAU); ctx.fill(); }
        },

        // 🏵 Mandala: gehra laal-baingani, ghoomte mandala
        mandala(ctx, t) {
            vGrad(ctx, ['#4a0d2e', '#7a1639', '#b0402f', '#3b0a24', '#15030d']);
            glow(ctx, 540, 660, 760, '255, 180, 90', 0.5);
            mandala(ctx, 540, 660, 620, t, '255, 214, 130', 0.55);
            mandala(ctx, 0, 60, 300, -t, '255, 160, 130', 0.5);
            mandala(ctx, W, 60, 300, t, '255, 160, 130', 0.5);
            for (let i = 0; i < 26; i++) { const a = i * 2.4 + t * 0.1, r = 330 + rnd(i) * 420; ctx.fillStyle = `rgba(255, 232, 170, ${0.3 + 0.6 * Math.abs(Math.sin(t * 1.4 + i))})`; ctx.beginPath(); ctx.arc(540 + Math.cos(a) * r, 660 + Math.sin(a) * r, 4 + rnd(i * 3) * 4, 0, TAU); ctx.fill(); }
            bottomFade(ctx, '21, 3, 13');
        },

        // 🏰 Mahal: gulabi patthar, mehraab, khambe, parde, jhoomar
        mahal(ctx, t) {
            vGrad(ctx, ['#7f2447', '#c65b6a', '#f3b48b', '#6d1f3c', '#22060f']);
            glow(ctx, 540, 640, 640, '255, 232, 190', 0.85);
            [[330, 170, 220], [540, 230, 330], [750, 170, 220]].forEach(([x, w, hh]) => shikhar(ctx, x, 900, w, hh, 'rgba(133, 45, 76, 0.45)'));
            ctx.fillStyle = 'rgba(133, 45, 76, 0.45)'; ctx.fillRect(180, 895, 720, 400);
            // deewar me kati mehraab
            ctx.fillStyle = '#9c3353'; ctx.beginPath(); ctx.rect(0, 0, W, 1300);
            ctx.moveTo(170, 1300); ctx.lineTo(170, 620);
            [[215, 500], [290, 400], [385, 325], [540, 215], [695, 325], [790, 400], [865, 500], [910, 620]].reduce(([px, py], [x, y]) => { ctx.quadraticCurveTo(px < 540 ? px : x, px < 540 ? y : py, x, y); return [x, y]; }, [170, 620]);
            ctx.lineTo(910, 1300); ctx.closePath(); ctx.fill('evenodd');
            ctx.strokeStyle = 'rgba(255, 214, 130, 0.35)'; ctx.lineWidth = 3;      // jaali
            for (let r = 0; r < 5; r++) for (let c = 0; c < 13; c++) { const x = c * 90, y = 40 + r * 84, dx = Math.abs(x - 540); if (y > 190 + dx * 0.45 + 40) continue; if (dx < 330 && y > 170 + dx * 0.4) continue; ctx.beginPath(); ctx.moveTo(x, y - 34); ctx.lineTo(x + 34, y); ctx.lineTo(x, y + 34); ctx.lineTo(x - 34, y); ctx.closePath(); ctx.stroke(); }
            [84, 996].forEach(x => {
                const g = ctx.createLinearGradient(x - 62, 0, x + 62, 0); g.addColorStop(0, '#8a2947'); g.addColorStop(0.45, '#e58a82'); g.addColorStop(1, '#7a2140');
                ctx.fillStyle = g; ctx.fillRect(x - 54, 560, 108, 740); ctx.fillStyle = '#eab308'; for (const y of [545, 600, 1110]) { rr(ctx, x - 68, y, 136, 24, 10); ctx.fill(); }
            });
            [[0, 1], [W, -1]].forEach(([x, d]) => {                               // parde
                const s = Math.sin(t * 1.1) * 10; ctx.fillStyle = '#b91c1c';
                ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x + d * 330, 0); ctx.quadraticCurveTo(x + d * (250 + s), 330, x + d * 24, 610); ctx.lineTo(x, 640); ctx.closePath(); ctx.fill();
                ctx.strokeStyle = 'rgba(80, 5, 15, 0.4)'; ctx.lineWidth = 8; for (let i = 1; i < 4; i++) { ctx.beginPath(); ctx.moveTo(x + d * i * 80, 0); ctx.quadraticCurveTo(x + d * (i * 62 + s), 300, x + d * 14, 590); ctx.stroke(); }
                ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 9; ctx.beginPath(); ctx.moveTo(x + d * 330, 0); ctx.quadraticCurveTo(x + d * (250 + s), 330, x + d * 24, 610); ctx.stroke();
            });
            [250, 830].forEach((x, k) => { ctx.save(); ctx.translate(x, 0); ctx.rotate(Math.sin(t * 1.2 + k) * 0.05); ctx.fillStyle = '#d69e2e'; ctx.fillRect(-3, 0, 6, 460); rr(ctx, -34, 456, 68, 20, 8); ctx.fill(); diya(ctx, 0, 510, 1, t, k); ctx.restore(); });
            bottomFade(ctx, '34, 6, 15');
        },

        // ☁️ Swarg: neela aasmaan, sunehri kirne, badal ki parten, indradhanush
        swarg(ctx, t) {
            vGrad(ctx, ['#3b82d6', '#8cc8f5', '#fde9c4', '#7fb0dc', '#16355c']);
            rays(ctx, 540, 520, 18, 1500, t * 0.05, 'rgba(255, 250, 220, 0.24)');
            glow(ctx, 540, 520, 620, '255, 246, 205', 0.9);
            ctx.lineWidth = 20; ['239,68,68', '251,146,60', '250,204,21', '74,222,128', '56,189,248', '139,92,246'].forEach((c, i) => { ctx.strokeStyle = `rgba(${c}, 0.3)`; ctx.beginPath(); ctx.arc(540, 960, 660 - i * 20, Math.PI, TAU); ctx.stroke(); });
            for (let i = 0; i < 15; i++) {
                const d = i % 3, x = ((rnd(i * 5) * (W + 600) + t * (10 + d * 13)) % (W + 600)) - 300, y = [240, 700, 1040][d] + rnd(i * 9) * [260, 240, 170][d];
                cloud(ctx, x, y, [0.75, 1.1, 1.7][d], ['rgba(255,255,255,0.6)', 'rgba(255,255,255,0.8)', 'rgba(255,250,240,0.95)'][d]);
            }
            for (let i = 0; i < 24; i++) { const x = rnd(i * 4) * W + Math.sin(t + i) * 24, y = (rnd(i * 6) * H + t * (36 + rnd(i) * 40)) % H; ctx.save(); ctx.translate(x, y); ctx.rotate(t + i); ctx.fillStyle = i % 2 ? 'rgba(251, 146, 60, 0.85)' : 'rgba(244, 114, 182, 0.85)'; ctx.beginPath(); ctx.ellipse(0, 0, 13, 7, 0, 0, TAU); ctx.fill(); ctx.restore(); }
            bottomFade(ctx, '16, 38, 68');
        },

        // 🌧 Savan: kaale badal, barish, hare pahaad, kele ke patte
        savan(ctx, t) {
            vGrad(ctx, ['#1f3a4d', '#4b7a83', '#7fae93', '#17483a', '#041a14']);
            glow(ctx, 540, 640, 620, '220, 255, 235', 0.4);
            for (let i = 0; i < 7; i++) cloud(ctx, ((i * 230 + t * 16) % (W + 500)) - 250, 90 + (i % 3) * 70, 1.5, ['#2c4656', '#38586a', '#233a49'][i % 3]);
            [[820, 60, '#5d9182'], [930, 90, '#357561'], [1040, 60, '#1d5a46']].forEach(([y, amp, c], j) => { ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(0, H); for (let x = 0; x <= W; x += 20) ctx.lineTo(x, y - Math.sin(x * 0.005 + j * 2) * amp - Math.sin(x * 0.012 + j) * amp * 0.4); ctx.lineTo(W, H); ctx.closePath(); ctx.fill(); });
            shikhar(ctx, 170, 940, 200, 330, '#1b4a41'); shikhar(ctx, 910, 920, 180, 300, '#1b4a41');
            [[0, 1], [W, -1]].forEach(([x, d], k) => { for (let i = 0; i < 4; i++) { ctx.save(); ctx.translate(x, 700 + i * 60); ctx.scale(d, 1); ctx.rotate(-1.15 + i * 0.42 + Math.sin(t * 1.6 + i + k) * 0.04); ctx.fillStyle = i % 2 ? '#2f9e55' : '#1c7a42'; ctx.beginPath(); ctx.moveTo(0, 0); ctx.quadraticCurveTo(170, -80, 330, 0); ctx.quadraticCurveTo(170, 80, 0, 0); ctx.fill(); ctx.strokeStyle = 'rgba(220,255,210,0.6)'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(320, 0); ctx.stroke(); ctx.restore(); } });
            ctx.strokeStyle = 'rgba(225, 245, 255, 0.42)'; ctx.lineWidth = 3; ctx.beginPath();
            for (let i = 0; i < 90; i++) { const sp = 1100 + rnd(i) * 500, y = (rnd(i * 7) * 1500 + t * sp) % 1500 - 60, x = rnd(i * 3) * (W + 200) - y * 0.1; ctx.moveTo(x, y); ctx.lineTo(x - 6, y + 58); } ctx.stroke();
            bottomFade(ctx, '4, 26, 20');
            for (let i = 0; i < 9; i++) { const u = (t * 0.9 + rnd(i)) % 1; ctx.strokeStyle = `rgba(220, 255, 245, ${0.6 * (1 - u)})`; ctx.beginPath(); ctx.ellipse(rnd(i * 11) * W, 1120 + rnd(i * 5) * 110, 12 + u * 54, 4 + u * 13, 0, 0, TAU); ctx.stroke(); }
        },

        // 📚 Granthalay: lakdi ki almari me granth, deepak ki roshni, udte ॐ
        granth(ctx, t) {
            vGrad(ctx, ['#4a2a12', '#8a5a2b', '#c99552', '#3a1f0c', '#120803']);
            const cols = ['#9f1239', '#b45309', '#166534', '#1e3a8a', '#7c2d12', '#6b21a8', '#a16207'];
            [[0, 250], [W - 250, 250]].forEach(([x, w], k) => {
                ctx.fillStyle = '#2f1808'; ctx.fillRect(x, 0, w, 1260);
                for (let r = 0; r < 7; r++) {
                    const y = 40 + r * 172; let bx = x + 14, i = 0;
                    while (bx < x + w - 34) { const n = r * 13 + i * 5 + k * 91, bw = 24 + rnd(n) * 20, bh = 104 + rnd(n + 2) * 38; ctx.fillStyle = cols[Math.floor(rnd(n + 7) * 7)]; ctx.fillRect(bx, y + 146 - bh, bw, bh); ctx.fillStyle = 'rgba(253, 224, 130, 0.75)'; ctx.fillRect(bx, y + 162 - bh, bw, 5); ctx.fillRect(bx, y + 122, bw, 5); bx += bw + 4; i++; }
                    ctx.fillStyle = '#6b3d17'; ctx.fillRect(x, y + 146, w, 18);
                }
                ctx.fillStyle = '#8a5423'; ctx.fillRect(k ? x - 14 : x + w, 0, 14, 1260);
            });
            glow(ctx, 540, 640, 620, '255, 232, 165', 0.85);
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            for (let i = 0; i < 12; i++) { const u = (t * 0.05 + rnd(i * 3)) % 1, s = 40 + rnd(i) * 46; ctx.font = `700 ${Math.round(s)}px "Noto Sans Devanagari", "Nirmala UI", sans-serif`; ctx.fillStyle = `rgba(255, 246, 200, ${0.8 * Math.sin(u * Math.PI)})`; ctx.fillText('ॐ', 290 + rnd(i * 7) * 500 + Math.sin(t + i) * 18, 1180 - u * 1080); }
            bottomFade(ctx, '18, 8, 3');
            [130, 950].forEach((x, i) => diya(ctx, x, 1170, 1.4, t, i));
        },

        // 🪷 Kamal sarovar: gulabi shaam, bade kamal, hans, jugnu
        kamal(ctx, t) {
            vGrad(ctx, ['#5b2a86', '#d6679b', '#ffc9a3', '#4a4a9a', '#0f1238']);
            glow(ctx, 540, 660, 620, '255, 236, 200', 0.8);
            ctx.fillStyle = 'rgba(255, 244, 214, 0.9)'; ctx.beginPath(); ctx.arc(540, 560, 230, 0, TAU); ctx.fill();
            for (let i = 0; i < 6; i++) cloud(ctx, ((i * 260 + t * 9) % (W + 400)) - 200, 170 + (i % 3) * 120, 0.8, 'rgba(255, 225, 235, 0.4)');
            ctx.fillStyle = '#6a3f86'; ctx.beginPath(); ctx.moveTo(0, 940); for (let x = 0; x <= W; x += 20) ctx.lineTo(x, 850 - Math.abs(Math.sin(x * 0.006 + 1)) * 120); ctx.lineTo(W, 940); ctx.closePath(); ctx.fill();
            const wt = ctx.createLinearGradient(0, 930, 0, 1500); wt.addColorStop(0, '#f3a6a8'); wt.addColorStop(0.35, '#7c5bb0'); wt.addColorStop(1, '#191c4e'); ctx.fillStyle = wt; ctx.fillRect(0, 930, W, H - 930);
            ctx.strokeStyle = 'rgba(255, 240, 225, 0.45)'; ctx.lineWidth = 4;
            for (let r = 0; r < 6; r++) { const y = 960 + r * 48; ctx.beginPath(); for (let x = 0; x <= W; x += 24) { const yy = y + Math.sin(x * 0.016 + t * 1.4 + r * 2) * 6; x ? ctx.lineTo(x, yy) : ctx.moveTo(x, yy); } ctx.stroke(); }
            [[210, 985, 1, 0], [870, 1000, -1, 2]].forEach(([x, y, d, ph]) => {     // hans
                ctx.save(); ctx.translate(x + Math.sin(t * 0.35 + ph) * 46, y + Math.sin(t * 1.4 + ph) * 4); ctx.scale(d, 1); ctx.fillStyle = '#ffffff';
                ctx.beginPath(); ctx.moveTo(-88, -30); ctx.quadraticCurveTo(-50, 36, 24, 26); ctx.quadraticCurveTo(66, 16, 48, -22); ctx.quadraticCurveTo(0, -52, -88, -30); ctx.fill();
                ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 17; ctx.lineCap = 'round'; ctx.beginPath(); ctx.moveTo(42, -6); ctx.bezierCurveTo(96, -40, 20, -84, 60, -116); ctx.stroke();
                ctx.beginPath(); ctx.arc(64, -116, 15, 0, TAU); ctx.fill(); ctx.fillStyle = '#f97316'; ctx.beginPath(); ctx.moveTo(74, -122); ctx.lineTo(106, -108); ctx.lineTo(74, -106); ctx.fill(); ctx.restore();
            });
            bottomFade(ctx, '15, 18, 56');
            [[120, 1180, 1.25, '#ec4899', '#fbcfe8'], [960, 1190, 1.25, '#db2777', '#fce7f3'], [320, 1225, 0.7, '#f9a8d4', '#ffffff'], [770, 1230, 0.7, '#f9a8d4', '#ffffff']].forEach(([x, y, s, a, b], i) => lotus(ctx, x, y + Math.sin(t * 1.3 + i) * 6, s, a, b));
            for (let i = 0; i < 26; i++) { const x = rnd(i * 5) * W + Math.sin(t * 0.7 + i) * 50, y = 300 + rnd(i * 9) * 850 + Math.cos(t * 0.6 + i * 2) * 36, a = Math.abs(Math.sin(t * 1.7 + i)); glow(ctx, x, y, 26, '255, 240, 150', a * 0.7); ctx.fillStyle = `rgba(255, 252, 215, ${a})`; ctx.beginPath(); ctx.arc(x, y, 4, 0, TAU); ctx.fill(); }
        },
    };

    // ───────── 🎨 DESIGN THEMES: hook = upar ke 2 dabbe [bharav, kinara, likhawat], card = neeche ka dabba, kar = subtitle ─────────
    // shape: round | cut | patra | ribbon | pill · aura = sir ke peeche: none | rays | mandala | ring | lotus
    const SKINS = {
        classic: { name: '⭐ Classic Peela', shape: 'round', hook: [['#fef08a', '#dc2626', '#991b1b'], ['#ffffff', '#f59e0b', '#111827']], card: ['rgba(15, 23, 42, 0.90)', '#fbbf24', '#fde047', '#f8fafc'], kar: ['rgba(0, 0, 0, 0.58)', '#ffffff', '#fde047', '#09090b'], bar: '#fbbf24', aura: 'none', rgb: '251, 191, 36' },
        kesariya: { name: '🧡 Kesariya Dhwaja', shape: 'ribbon', hook: [['#ea580c', '#fde68a', '#ffffff'], ['#fff7ed', '#ea580c', '#7c2d12']], card: ['rgba(124, 45, 18, 0.95)', '#fdba74', '#ffedd5', '#ffffff'], kar: ['rgba(67, 20, 7, 0.78)', '#ffffff', '#fdba74', '#2a0c03'], bar: '#fb923c', aura: 'rays', rgb: '255, 190, 100' },
        patra: { name: '📜 Prachin Patra', shape: 'patra', hook: [['#f7e3b5', '#8a4b17', '#5b2307'], ['#fffaf0', '#b7791f', '#4a2408']], card: ['rgba(250, 235, 200, 0.97)', '#8a4b17', '#8f1d1d', '#3b1d08'], kar: ['rgba(59, 29, 8, 0.80)', '#fff8e6', '#ffd37a', '#1f0e03'], bar: '#d9a441', aura: 'mandala', rgb: '255, 224, 150' },
        neon: { name: '💠 Neon Jyotish', shape: 'cut', hook: [['#0b1140', '#22d3ee', '#a5f3fc'], ['#1b0b3b', '#e879f9', '#fae8ff']], card: ['rgba(8, 12, 46, 0.93)', '#22d3ee', '#67e8f9', '#ffffff'], kar: ['rgba(6, 8, 34, 0.78)', '#ffffff', '#67e8f9', '#020617'], bar: '#22d3ee', aura: 'ring', rgb: '103, 232, 249', neon: true },
        gulabi: { name: '🌸 Gulabi Kamal', shape: 'pill', hook: [['#fdf2f8', '#db2777', '#9d174d'], ['#be185d', '#fbcfe8', '#ffffff']], card: ['rgba(255, 247, 251, 0.97)', '#db2777', '#be185d', '#4a0a29'], kar: ['rgba(80, 7, 36, 0.76)', '#ffffff', '#fbcfe8', '#2f0315'], bar: '#f472b6', aura: 'lotus', rgb: '251, 190, 220' },
        tulsi: { name: '🌿 Tulsi Hara', shape: 'patra', hook: [['#14532d', '#bef264', '#f7fee7'], ['#f7fee7', '#4d7c0f', '#14532d']], card: ['rgba(5, 46, 22, 0.94)', '#a3e635', '#d9f99d', '#ffffff'], kar: ['rgba(3, 32, 15, 0.76)', '#ffffff', '#bef264', '#031a0c'], bar: '#a3e635', aura: 'mandala', rgb: '217, 249, 157' },
        shahi: { name: '👑 Shahi Laal-Sona', shape: 'cut', hook: [['#7f1d1d', '#facc15', '#fef9c3'], ['#facc15', '#7f1d1d', '#5f1010']], card: ['rgba(88, 12, 18, 0.95)', '#facc15', '#fef08a', '#fffbeb'], kar: ['rgba(50, 5, 8, 0.78)', '#ffffff', '#facc15', '#240204'], bar: '#facc15', aura: 'rays', rgb: '253, 224, 71' },
        neelam: { name: '💎 Neelam', shape: 'ribbon', hook: [['#1e3a8a', '#fbbf24', '#ffffff'], ['#eff6ff', '#2563eb', '#172554']], card: ['rgba(239, 246, 255, 0.97)', '#2563eb', '#1e40af', '#172554'], kar: ['rgba(10, 22, 70, 0.78)', '#ffffff', '#fcd34d', '#050b2c'], bar: '#60a5fa', aura: 'ring', rgb: '191, 219, 254' },
    };

    function path(ctx, x, y, w, hh, shape) {
        if (shape === 'pill') { ctx.beginPath(); ctx.roundRect(x, y, w, hh, hh / 2); return; }
        if (shape === 'cut') { const c = 24; ctx.beginPath(); ctx.moveTo(x + c, y); ctx.lineTo(x + w - c, y); ctx.lineTo(x + w, y + c); ctx.lineTo(x + w, y + hh - c); ctx.lineTo(x + w - c, y + hh); ctx.lineTo(x + c, y + hh); ctx.lineTo(x, y + hh - c); ctx.lineTo(x, y + c); ctx.closePath(); return; }
        if (shape === 'patra') { const c = 20; ctx.beginPath(); ctx.moveTo(x + c, y); ctx.lineTo(x + w - c, y); ctx.arc(x + w, y, c, Math.PI, Math.PI / 2, true); ctx.lineTo(x + w, y + hh - c); ctx.arc(x + w, y + hh, c, -Math.PI / 2, Math.PI, true); ctx.lineTo(x + c, y + hh); ctx.arc(x, y + hh, c, 0, -Math.PI / 2, true); ctx.lineTo(x, y + c); ctx.arc(x, y, c, Math.PI / 2, 0, true); ctx.closePath(); return; }
        if (shape === 'ribbon') { const e = 26; ctx.beginPath(); ctx.moveTo(x - e, y); ctx.lineTo(x + w + e, y); ctx.lineTo(x + w, y + hh / 2); ctx.lineTo(x + w + e, y + hh); ctx.lineTo(x - e, y + hh); ctx.lineTo(x, y + hh / 2); ctx.closePath(); return; }
        ctx.beginPath(); ctx.roundRect(x, y, w, hh, Math.min(30, hh * 0.29));
    }

    /** Sir ke peeche ka ghoomta chakra (Pandit se pehle banta hai). */
    function aura(ctx, S, x, y, t) {
        if (S.aura === 'rays') rays(ctx, x, y, 16, 560, t * 0.16, `rgba(${S.rgb}, 0.16)`);
        else if (S.aura === 'mandala') mandala(ctx, x, y, 350, t * 1.4, S.rgb, 0.5);
        else if (S.aura === 'ring') {
            ctx.save(); ctx.translate(x, y); ctx.lineWidth = 7;
            [[300, 0.5, 5], [345, -0.35, 9], [260, -0.7, 3]].forEach(([r, sp, n]) => { ctx.strokeStyle = `rgba(${S.rgb}, 0.65)`; for (let i = 0; i < n; i++) { const a = t * sp + i * TAU / n; ctx.beginPath(); ctx.arc(0, 0, r, a, a + TAU / n * 0.6); ctx.stroke(); } });
            ctx.restore(); glow(ctx, x, y, 380, S.rgb, 0.22);
        } else if (S.aura === 'lotus') {
            ctx.save(); ctx.translate(x, y); ctx.rotate(t * 0.12); const b = 1 + 0.04 * Math.sin(t * 1.8);
            for (let i = 0; i < 24; i++) { const big = i % 2; ctx.rotate(TAU / 24); ctx.fillStyle = `rgba(${S.rgb}, ${big ? 0.34 : 0.22})`; ctx.beginPath(); ctx.ellipse(0, -(big ? 235 : 285) * b, 34, 92, 0, 0, TAU); ctx.fill(); }
            ctx.restore();
        }
    }

    // ───────── ✨ ANIMATION STYLES: trans = beat badalne par, card = dabba kaise aaye, word = bola ja raha shabd, cam = background ki chaal ─────────
    const ANIMS = {
        classic: { name: '▫️ Saada', trans: 'none',    card: 'rise',  word: 'none',   cam: 'still' },
        portal:  { name: '🌀 Portal', trans: 'portal',  card: 'pop',   word: 'pop',    cam: 'zoom' },
        petals:  { name: '🌺 Phool Varsha', trans: 'petals', card: 'swing', word: 'bounce', cam: 'drift' },
        curtain: { name: '🎭 Mandir ka Parda', trans: 'curtain', card: 'flip', word: 'pop', cam: 'zoom' },
        light:   { name: '⚡ Divya Prakash', trans: 'light', card: 'slide', word: 'glow',  cam: 'pan' },
        stars:   { name: '🌟 Sitare', trans: 'stars',   card: 'pop',   word: 'glow',   cam: 'drift' },
        swipe:   { name: '🏷 Rangeen Patti', trans: 'swipe', card: 'slide', word: 'bounce', cam: 'pan' },
    };

    /** Background ki camera chaal (kinara kabhi nahi dikhta: zoom hamesha khisakne se zyada). */
    function camera(ctx, A, t) {
        if (A.cam === 'still') return;
        const z = A.cam === 'zoom' ? 1.06 + 0.05 * Math.sin(t * 0.4) : 1.08;
        const dx = A.cam === 'pan' ? Math.sin(t * 0.32) * 40 : (A.cam === 'drift' ? Math.sin(t * 0.25) * 28 : 0);
        const dy = A.cam === 'drift' ? Math.cos(t * 0.3) * 30 : 0;
        ctx.translate(W / 2 + dx, H / 2 + dy); ctx.scale(z, z); ctx.translate(-W / 2, -H / 2);
    }

    /** Neeche ke dabbe ki entry; (cx, cy) = dabbe ka beech. */
    function enter(ctx, A, local, cx, cy) {
        const p = local / 0.5;
        ctx.globalAlpha *= clamp(p * 2.5);
        if (A.card === 'rise') { ctx.globalAlpha = easeOut(local / 0.35); ctx.translate(0, (1 - easeOut(local / 0.35)) * 40); return; }
        if (A.card === 'slide') { ctx.translate((1 - easeOut(p)) * -W * 0.8, 0); return; }
        ctx.translate(cx, cy);
        if (A.card === 'pop') { const s = lerp(0.5, 1, easeBack(p)); ctx.scale(s, s); }
        else if (A.card === 'flip') ctx.scale(1, Math.max(0.02, easeBack(p)));
        else { ctx.rotate((1 - easeBack(p)) * -0.14); ctx.translate(0, (1 - easeOut(p)) * 60); }
        ctx.translate(-cx, -cy);
    }

    /** Bola ja raha shabd: {s: size, dy}. */
    function word(A, t) {
        if (A.word === 'pop') return { s: 1.1, dy: 0 };
        if (A.word === 'bounce') return { s: 1.04, dy: -6 * Math.abs(Math.sin(t * 9)) };
        return { s: 1, dy: 0 };
    }

    /** Beat ka cut: since = cut ke baad kitna samay, until = agle cut tak. Pandit ke upar, likhawat ke neeche. */
    function transition(ctx, A, S, since, until, idx) {
        if (A.trans === 'none') return;
        const c1 = `rgba(${S.rgb}, `;
        if (A.trans === 'curtain') {
            const k = until < 0.26 ? easeInOut(1 - until / 0.26) : (since < 0.5 ? 1 - easeInOut(since / 0.5) : 0);
            if (k <= 0) return;
            const w = (W / 2 + 6) * k;
            for (const d of [0, 1]) {
                ctx.save(); if (d) { ctx.translate(W, 0); ctx.scale(-1, 1); }
                ctx.fillStyle = '#9f1239'; ctx.fillRect(0, 0, w, H);
                for (let i = 0; i < 6; i++) { ctx.fillStyle = i % 2 ? 'rgba(60, 0, 20, 0.35)' : 'rgba(255, 150, 160, 0.12)'; ctx.fillRect(w * i / 6, 0, w / 6, H); }
                ctx.fillStyle = '#fbbf24'; ctx.fillRect(Math.max(0, w - 16), 0, Math.min(16, w), H); ctx.restore();
            }
            return;
        }
        if (since > 1.1) return;
        const p = clamp(since / 0.75);
        if (A.trans === 'portal') {
            for (let i = 0; i < 4; i++) { const q = clamp((since - i * 0.09) / 0.7); if (q <= 0 || q >= 1) continue; ctx.strokeStyle = c1 + (1 - q) + ')'; ctx.lineWidth = 46 * (1 - q) + 4; ctx.beginPath(); ctx.arc(W / 2, 760, 80 + easeOut(q) * 1050, 0, TAU); ctx.stroke(); }
        } else if (A.trans === 'petals') {
            const q = since / 1.1;
            for (let i = 0; i < 46; i++) { const x = rnd(i * 3 + idx) * W + Math.sin(since * 5 + i) * 40, y = -200 + rnd(i * 7 + idx) * 900 + q * 1500; ctx.save(); ctx.translate(x, y); ctx.rotate(since * 5 + i); ctx.globalAlpha = clamp((1 - q) * 2); ctx.fillStyle = ['#f97316', '#facc15', '#f43f5e', '#fda4af'][i % 4]; ctx.beginPath(); ctx.ellipse(0, 0, 26, 13, 0, 0, TAU); ctx.fill(); ctx.restore(); }
        } else if (A.trans === 'light') {
            if (p >= 1) return;                                                   // tirchhi roshni ki patti (poori screen ki jhapak nahi)
            const x = lerp(-700, W + 700, easeInOut(p)); ctx.save(); ctx.translate(x, H / 2); ctx.rotate(0.32);
            const g = ctx.createLinearGradient(-330, 0, 330, 0); g.addColorStop(0, 'rgba(255,255,255,0)'); g.addColorStop(0.35, c1 + '0.55)'); g.addColorStop(0.5, 'rgba(255,255,255,0.9)'); g.addColorStop(0.65, c1 + '0.55)'); g.addColorStop(1, 'rgba(255,255,255,0)');
            ctx.fillStyle = g; ctx.fillRect(-330, -1500, 660, 3000); ctx.restore();
        } else if (A.trans === 'stars') {
            if (p >= 1) return;
            for (let i = 0; i < 34; i++) {
                const a = i * 2.399 + idx, r = easeOut(p) * (260 + rnd(i) * 760), s = (16 + rnd(i * 5) * 34) * (1 - p);
                ctx.save(); ctx.translate(W / 2 + Math.cos(a) * r, 760 + Math.sin(a) * r); ctx.rotate(a + since * 3); ctx.fillStyle = i % 3 ? c1 + '0.95)' : '#ffffff'; ctx.beginPath();
                for (let k = 0; k < 8; k++) { const q = k * TAU / 8, l = k % 2 ? s * 0.32 : s; ctx.lineTo(Math.cos(q) * l, Math.sin(q) * l); } ctx.closePath(); ctx.fill(); ctx.restore();
            }
        } else if (A.trans === 'swipe') {
            [S.bar, S.hook[0][0], S.hook[0][1]].forEach((c, i) => { const q = clamp((since - i * 0.07) / 0.6); if (q >= 1) return; const x = lerp(-300, W + 500, easeInOut(q)); ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x + 170, 0); ctx.lineTo(x - 130, H); ctx.lineTo(x - 300, H); ctx.closePath(); ctx.fill(); });
        }
    }

    // ───────── Look chunna ─────────
    const SK = Object.keys(SKINS), AN = Object.keys(ANIMS);
    const no = it => Number.isInteger(it.look) ? it.look : 0;
    const topic = it => TOPIC[it.scene] || TOPIC.mandir;
    const bgAt = (it, seg) => {
        if (it.bg === 'mix') { const l = topic(it); return l[(no(it) + seg) % l.length]; }
        if (BGS[it.bg]) return it.bg;
        const l = topic(it); return l[no(it) % l.length];
    };
    const skinId = it => SKINS[it.skin] ? it.skin : SK[no(it) % SK.length];       // 8 × 7 — 56 video tak theme + animation ka mel nahi dohrata
    const animId = it => ANIMS[it.anim] ? it.anim : AN[no(it) % AN.length];

    return { BGS, SKINS, ANIMS, scenes, bgAt, skinId, animId, skin: it => SKINS[skinId(it)], anim: it => ANIMS[animId(it)], path, aura, camera, enter, word, transition };
};
</script>
