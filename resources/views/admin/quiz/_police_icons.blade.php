{{--
    🎨 Police theme ke animated vector icon — motivation video ki har line ka apna drishya.
    Sab canvas par bane (bahar ki koi image nahi), theme ke hi rang: navy, khaki, gold (+ thoda laal / hara).
    PoliceIcons.draw(ctx, naam, cx, cy, scale, t, k)  — t = video ka samay (lagataar halchal), k = icon aane se second (banne ki animation)
    Har icon ±200 ke dabbe me bana hai (scale 1 = 400px).  PoliceIcons.list = saare naam.
    Naya icon: yahan function jodo + ConstableMotivation::ICONS me naam aur matlab.
    Zaroorat: PoliceTheme pehle load ho.
--}}
<script>
window.PoliceIcons = (function () {
    const P = window.PoliceTheme;
    const { C, clamp, lerp, easeOut, easeBack, rgba, rr } = P;
    const TAU = Math.PI * 2;
    const WHITE = '#f8fafc', NAVY = '#22407f', NAVY_DK = '#0a1838', RED = '#ef4444', GREEN = '#22c55e', SKIN = '#e2a877';

    function heartPath(ctx, x, y, s) {
        ctx.beginPath(); ctx.moveTo(x, y + s * 0.9);
        ctx.bezierCurveTo(x - s * 1.5, y - s * 0.1, x - s * 0.75, y - s * 1.05, x, y - s * 0.35);
        ctx.bezierCurveTo(x + s * 0.75, y - s * 1.05, x + s * 1.5, y - s * 0.1, x, y + s * 0.9);
        ctx.closePath();
    }
    /** Tedhi-medhi lakeer ka pehla p (0→1) hissa → [bindu…] (aakhri = abhi tak ka sira). */
    function partial(pts, p) {
        const len = pts.slice(1).map((q, i) => Math.hypot(q[0] - pts[i][0], q[1] - pts[i][1]));
        let left = len.reduce((a, b) => a + b, 0) * clamp(p);
        const out = [pts[0]];
        for (let i = 0; i < len.length; i++) {
            if (left >= len[i]) { out.push(pts[i + 1]); left -= len[i]; continue; }
            const f = left / len[i];
            out.push([lerp(pts[i][0], pts[i + 1][0], f), lerp(pts[i][1], pts[i + 1][1], f)]);
            break;
        }
        return out;
    }
    /** Aas-paas timtimate sunehre sitare. */
    function sparkles(ctx, t, pts) {
        pts.forEach(([x, y, s], i) => {
            ctx.save();
            ctx.globalAlpha *= 0.3 + 0.7 * Math.abs(Math.sin(t * 2.4 + i * 1.7));
            P.star4(ctx, x, y, s * (0.75 + 0.25 * Math.sin(t * 3 + i)), C.gold);
            ctx.restore();
        });
    }

    const ICONS = {
        // 👮 Vardi ki topi — sapna
        cap(ctx, t) {
            ctx.translate(0, 10 + Math.sin(t * 2) * 8);
            const g = ctx.createLinearGradient(0, -150, 0, 30);
            g.addColorStop(0, '#dcc08a'); g.addColorStop(1, '#a98652');
            ctx.fillStyle = g;
            ctx.beginPath(); ctx.moveTo(-170, 30); ctx.bezierCurveTo(-272, 0, -215, -152, 0, -152); ctx.bezierCurveTo(215, -152, 272, 0, 170, 30); ctx.closePath(); ctx.fill();
            ctx.save();                                           // topi par se guzarti chamak
            ctx.clip();
            const sx = (((t * 0.45) % 1.5) - 0.25) * 620 - 310;
            ctx.fillStyle = 'rgba(255,255,255,0.26)';
            ctx.beginPath(); ctx.moveTo(sx, -170); ctx.lineTo(sx + 64, -170); ctx.lineTo(sx - 24, 44); ctx.lineTo(sx - 88, 44); ctx.closePath(); ctx.fill();
            ctx.restore();
            ctx.fillStyle = '#2a1d14'; rr(ctx, -170, 18, 340, 58, 12); ctx.fill();
            ctx.fillStyle = '#17110c'; ctx.beginPath(); ctx.moveTo(-170, 74); ctx.quadraticCurveTo(0, 152, 170, 74); ctx.quadraticCurveTo(0, 56, -170, 74); ctx.fill();
            ctx.strokeStyle = 'rgba(255,255,255,0.25)'; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(-124, 90); ctx.quadraticCurveTo(0, 130, 124, 90); ctx.stroke();
            ctx.fillStyle = '#e9c15a'; ctx.beginPath(); ctx.arc(0, -44, 42, 0, TAU); ctx.fill();
            P.star5(ctx, 0, -44, 26, '#8a5a12');
            sparkles(ctx, t, [[-190, -120, 16], [200, -90, 20], [150, -170, 12]]);
        },

        // 🛡 Shield — farz, garv, khud par bharosa
        shield(ctx, t, k) {
            const b = 1 + 0.035 * Math.sin(t * 3);
            ctx.scale(b, b);
            P.shieldPath(ctx, 0, 0, 172);
            const g = ctx.createLinearGradient(0, -172, 0, 172);
            g.addColorStop(0, '#2c4f9c'); g.addColorStop(1, NAVY_DK);
            ctx.save(); ctx.shadowColor = C.gold; ctx.shadowBlur = 40; ctx.fillStyle = g; ctx.fill(); ctx.restore();
            ctx.strokeStyle = C.gold; ctx.lineWidth = 12; ctx.lineJoin = 'round'; ctx.stroke();
            P.shieldPath(ctx, 0, 0, 142); ctx.strokeStyle = rgba(C.khaki, 0.6); ctx.lineWidth = 4; ctx.stroke();
            P.star5(ctx, 0, -8, 86 * easeBack(k / 0.5), C.gold);
            P.chevrons(ctx, 0, 92, 52, rgba(C.gold, 0.8), 2);
        },

        // 🏃 Daud — sharirik taiyari
        run(ctx, t) {
            ctx.strokeStyle = rgba(C.gold, 0.85); ctx.lineWidth = 8; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(-215, 152); ctx.lineTo(215, 152); ctx.stroke();
            ctx.save();
            ctx.beginPath(); ctx.rect(-215, 156, 430, 40); ctx.clip();
            ctx.strokeStyle = 'rgba(255,255,255,0.5)'; ctx.lineWidth = 6; ctx.setLineDash([36, 30]); ctx.lineDashOffset = t * 280;
            ctx.beginPath(); ctx.moveTo(-240, 176); ctx.lineTo(240, 176); ctx.stroke();
            ctx.restore();
            ctx.strokeStyle = 'rgba(255,255,255,0.5)'; ctx.lineWidth = 7;       // hawa ki lakeerein
            [0, 1, 2].forEach(i => {
                const ph = ((t * 1.6 + i * 0.37) % 1), x = -70 - ph * 130, y = -96 + i * 62;
                ctx.save(); ctx.globalAlpha *= Math.sin(ph * Math.PI);
                ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x - 56, y); ctx.stroke();
                ctx.restore();
            });
            P.runner(ctx, 34, 152, 2.35, t, false);
        },

        // ⏰ Ghadi — samay, subah jaldi, anushasan
        clock(ctx, t) {
            const ring = Math.sin(t * 2.2) > 0.25 ? Math.sin(t * 40) * 0.05 : 0;      // ruk-ruk kar bajti hai
            ctx.translate(0, 14); ctx.rotate(ring);
            ctx.strokeStyle = C.khakiDk; ctx.lineWidth = 16; ctx.lineCap = 'round';
            [-1, 1].forEach(d => { ctx.beginPath(); ctx.moveTo(d * 92, 118); ctx.lineTo(d * 126, 170); ctx.stroke(); });
            ctx.fillStyle = C.gold;
            [-1, 1].forEach(d => { ctx.save(); ctx.translate(d * 102, -130); ctx.rotate(d * 0.62); ctx.beginPath(); ctx.arc(0, 0, 48, Math.PI, 0); ctx.closePath(); ctx.fill(); ctx.restore(); });
            ctx.beginPath(); ctx.moveTo(0, -148); ctx.lineTo(0, -180); ctx.stroke();
            ctx.fillStyle = C.gold; ctx.beginPath(); ctx.arc(0, 0, 150, 0, TAU); ctx.fill();
            ctx.fillStyle = WHITE; ctx.beginPath(); ctx.arc(0, 0, 126, 0, TAU); ctx.fill();
            ctx.fillStyle = NAVY_DK;
            for (let i = 0; i < 12; i++) { const a = i * TAU / 12; ctx.beginPath(); ctx.arc(Math.sin(a) * 104, -Math.cos(a) * 104, i % 3 ? 5 : 9, 0, TAU); ctx.fill(); }
            const hand = (ang, len, w, col) => { ctx.strokeStyle = col; ctx.lineWidth = w; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(Math.sin(ang) * len, -Math.cos(ang) * len); ctx.stroke(); };
            hand(TAU * 5 / 12, 62, 14, NAVY_DK);                  // subah ke 5
            hand(t * 0.9, 94, 9, NAVY);
            ctx.fillStyle = RED; ctx.beginPath(); ctx.arc(0, 0, 12, 0, TAU); ctx.fill();
            if (ring) {
                ctx.strokeStyle = C.gold; ctx.lineWidth = 8;
                [-1, 1].forEach(d => { ctx.beginPath(); ctx.arc(d * 152, -152, 50, d > 0 ? -1.25 : Math.PI - 0.35, d > 0 ? 0.35 : Math.PI + 1.25); ctx.stroke(); });
            }
        },

        // 📖 Kitaab — padhai, revision
        book(ctx, t) {
            ctx.translate(0, 24);
            ctx.fillStyle = C.khakiDk; rr(ctx, -204, -92, 408, 222, 16); ctx.fill();
            const page = (f, lift, col) => {
                ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(0, -84);
                ctx.quadraticCurveTo(95 * f, -116 - lift * 0.6, 188 * f, -90 - lift); ctx.lineTo(188 * f, 104 - lift);
                ctx.quadraticCurveTo(95 * f, 78 - lift * 0.6, 0, 110); ctx.closePath(); ctx.fill();
            };
            page(-1, 0, WHITE); page(1, 0, WHITE);
            ctx.strokeStyle = 'rgba(34,64,127,0.32)'; ctx.lineWidth = 7; ctx.lineCap = 'round';
            [-1, 1].forEach(d => { for (let i = 0; i < 5; i++) { const y = -52 + i * 30, w = 126 - (i % 2) * 34; ctx.beginPath(); ctx.moveTo(d * 30, y - 4); ctx.lineTo(d * (30 + w), y - 9); ctx.stroke(); } });
            const ph = (t * 0.5) % 1;                              // palatta panna (daayein se baayein)
            page(Math.cos(ph * Math.PI), Math.sin(ph * Math.PI) * 48, '#e2e8f0');
            ctx.strokeStyle = C.khakiDk; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(0, -84); ctx.lineTo(0, 110); ctx.stroke();
            sparkles(ctx, t, [[-150, -150, 18], [0, -176, 24], [150, -150, 18]]);
        },

        // 🎯 Nishana — lakshya, dhyan
        target(ctx, t, k) {
            const hit = clamp((k - 0.3) / 0.25), e = k - 0.55;
            const shake = hit >= 1 ? Math.sin(e * 42) * Math.max(0, 1 - e * 2.4) * 9 : 0;
            ctx.save();
            ctx.translate(-16 + shake, 12);
            [[172, WHITE], [138, RED], [104, WHITE], [70, RED], [36, C.gold]].forEach(([r, c]) => { ctx.fillStyle = c; ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.fill(); });
            ctx.strokeStyle = NAVY_DK; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(0, 0, 172, 0, TAU); ctx.stroke();
            if (hit >= 1 && e < 0.6) { ctx.strokeStyle = rgba(C.gold, 1 - e / 0.6); ctx.lineWidth = 10; ctx.beginPath(); ctx.arc(0, 0, 60 + e * 330, 0, TAU); ctx.stroke(); }
            ctx.restore();
            // Teer: upar-daayein se aakar beech me lagta hai
            const q = easeOut(hit);
            ctx.save();
            ctx.translate(lerp(330, -16, q) + shake, lerp(-330, 12, q)); ctx.rotate(Math.PI * 0.76);
            ctx.strokeStyle = C.khakiDk; ctx.lineWidth = 12; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(-190, 0); ctx.lineTo(-8, 0); ctx.stroke();
            ctx.fillStyle = '#cbd5e1'; ctx.beginPath(); ctx.moveTo(4, 0); ctx.lineTo(-34, -15); ctx.lineTo(-34, 15); ctx.closePath(); ctx.fill();
            ctx.fillStyle = C.gold;
            [-1, 1].forEach(d => { ctx.beginPath(); ctx.moveTo(-196, 0); ctx.lineTo(-226, d * 26); ctx.lineTo(-176, d * 26); ctx.lineTo(-150, 0); ctx.closePath(); ctx.fill(); });
            ctx.restore();
        },

        // 🏅 Medal — mehnat ka phal
        medal(ctx, t, k) {
            ctx.translate(0, -196); ctx.rotate(Math.sin(t * 2.4) * 0.11);
            [[-1, C.blue], [1, C.red]].forEach(([d, c]) => {
                ctx.fillStyle = c;
                ctx.beginPath(); ctx.moveTo(d * 106, 0); ctx.lineTo(d * 44, 0); ctx.lineTo(d * -24, 206); ctx.lineTo(d * 38, 206); ctx.closePath(); ctx.fill();
            });
            ctx.translate(0, 262);
            ctx.save(); ctx.shadowColor = C.gold; ctx.shadowBlur = 34; ctx.fillStyle = C.gold; ctx.beginPath(); ctx.arc(0, 0, 100, 0, TAU); ctx.fill(); ctx.restore();
            ctx.strokeStyle = '#a16207'; ctx.lineWidth = 7; ctx.beginPath(); ctx.arc(0, 0, 80, 0, TAU); ctx.stroke();
            P.star5(ctx, 0, 0, 52 * easeBack(k / 0.5), '#a16207');
            ctx.save();                                           // medal par ghoomti chamak
            ctx.beginPath(); ctx.arc(0, 0, 100, 0, TAU); ctx.clip();
            ctx.rotate(t * 1.3); ctx.fillStyle = 'rgba(255,255,255,0.3)'; ctx.fillRect(-16, -110, 32, 220);
            ctx.restore();
        },

        // 🌅 Ugta suraj — nayi shuruaat, ummeed
        sunrise(ctx, t, k) {
            const sy = lerp(150, -40, easeOut(k / 1.6));
            ctx.save();
            ctx.beginPath(); ctx.rect(-240, -260, 480, 366); ctx.clip();          // kshitij ke upar hi dikhe
            ctx.save();
            ctx.translate(0, sy); ctx.rotate(t * 0.3); ctx.fillStyle = rgba(C.gold, 0.55);
            for (let i = 0; i < 12; i++) { ctx.rotate(TAU / 12); ctx.beginPath(); ctx.moveTo(-15, -128); ctx.lineTo(0, -196 - 16 * Math.sin(t * 3 + i)); ctx.lineTo(15, -128); ctx.closePath(); ctx.fill(); }
            ctx.restore();
            const g = ctx.createRadialGradient(0, sy, 10, 0, sy, 112);
            g.addColorStop(0, '#fff3c4'); g.addColorStop(1, C.gold);
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, sy, 112, 0, TAU); ctx.fill();
            ctx.restore();
            const hills = () => { ctx.beginPath(); ctx.moveTo(-240, 104); ctx.quadraticCurveTo(-125, 38, -10, 104); ctx.quadraticCurveTo(112, 30, 240, 104); };
            hills(); ctx.lineTo(240, 176); ctx.lineTo(-240, 176); ctx.closePath(); ctx.fillStyle = NAVY_DK; ctx.fill();
            hills(); ctx.strokeStyle = C.gold; ctx.lineWidth = 6; ctx.stroke();
        },

        // ❤️ Ghar + dil — parivaar, maa-baap
        heart(ctx, t) {
            ctx.translate(0, 26); ctx.scale(0.94, 0.94);
            ctx.fillStyle = C.khaki; rr(ctx, -132, -20, 264, 190, 14); ctx.fill();
            ctx.fillStyle = C.khakiDk; ctx.beginPath(); ctx.moveTo(-176, -8); ctx.lineTo(0, -152); ctx.lineTo(176, -8); ctx.closePath(); ctx.fill();
            ctx.fillStyle = NAVY_DK; rr(ctx, -36, 72, 72, 98, 8); ctx.fill();
            ctx.fillStyle = '#fff3c4'; [-1, 1].forEach(d => { rr(ctx, d * 86 - 27, 20, 54, 48, 6); ctx.fill(); });       // khidki ki roshni
            const b = 1 + 0.14 * Math.max(0, Math.sin(t * 5.2));                                                         // dhadkan
            ctx.save();
            ctx.translate(0, -178); ctx.scale(b, b);
            heartPath(ctx, 0, 0, 50); ctx.shadowColor = RED; ctx.shadowBlur = 28; ctx.fillStyle = RED; ctx.fill();
            ctx.restore();
        },

        // ⛰ Pahad — mushkil, sangharsh, ooncha lakshya
        mountain(ctx, t, k) {
            ctx.translate(-6, 14);
            ctx.fillStyle = '#1b3570'; ctx.beginPath(); ctx.moveTo(-232, 168); ctx.lineTo(-94, -44); ctx.lineTo(44, 168); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#2f55a8'; ctx.beginPath(); ctx.moveTo(-124, 168); ctx.lineTo(70, -132); ctx.lineTo(236, 168); ctx.closePath(); ctx.fill();
            ctx.fillStyle = WHITE; ctx.beginPath(); ctx.moveTo(70, -132); ctx.lineTo(28, -66); ctx.lineTo(54, -82); ctx.lineTo(72, -54); ctx.lineTo(92, -84); ctx.lineTo(113, -62); ctx.closePath(); ctx.fill();
            // Chadhai ka rasta dheere-dheere banta hai, uske sire par chadhne wala
            const p = clamp(k / 2.4), pts = partial([[-84, 160], [12, 112], [-14, 62], [74, 20], [48, -40], [70, -126]], p), tip = pts[pts.length - 1];
            ctx.strokeStyle = C.gold; ctx.lineWidth = 7; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.setLineDash([4, 16]);
            ctx.beginPath(); pts.forEach((q, i) => (i ? ctx.lineTo(q[0], q[1]) : ctx.moveTo(q[0], q[1]))); ctx.stroke();
            ctx.setLineDash([]);
            if (p < 1) { ctx.fillStyle = WHITE; ctx.beginPath(); ctx.arc(tip[0], tip[1] - 6 - Math.abs(Math.sin(t * 9)) * 6, 11, 0, TAU); ctx.fill(); }
            else {      // chotee par jhandi
                const e = easeBack((k - 2.4) / 0.4);
                ctx.strokeStyle = '#e5e7eb'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(70, -130); ctx.lineTo(70, -130 - 76 * e); ctx.stroke();
                ctx.fillStyle = C.gold; ctx.beginPath(); ctx.moveTo(70, -206 * e - 130 * (1 - e)); ctx.lineTo(70 + 62 * e, -186 + Math.sin(t * 6) * 5); ctx.lineTo(70, -166 * e - 130 * (1 - e)); ctx.closePath(); ctx.fill();
            }
        },

        // 🔥 Aag — josh, himmat, dobara khade hona
        fire(ctx, t) {
            const flame = (s, col, ph) => {
                ctx.save();
                ctx.translate(Math.sin(t * 5 + ph) * 8, 172);
                ctx.scale(s * (1 + 0.05 * Math.sin(t * 9 + ph)), s * (1 + 0.09 * Math.sin(t * 7 + ph * 2)));
                ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(0, 0);
                ctx.bezierCurveTo(-172, -10, -176, -170, -72, -250);
                ctx.bezierCurveTo(-82, -200, -44, -178, -30, -150);
                ctx.bezierCurveTo(-42, -262, 20, -330, 40, -392);
                ctx.bezierCurveTo(62, -300, 152, -250, 152, -130);
                ctx.bezierCurveTo(176, -40, 110, 0, 0, 0);
                ctx.fill();
                ctx.restore();
            };
            ctx.save(); ctx.shadowColor = '#f97316'; ctx.shadowBlur = 40; flame(0.92, '#f97316', 0); ctx.restore();
            flame(0.66, C.gold, 1.3); flame(0.38, '#fff7d6', 2.1);
            [0, 1, 2, 3].forEach(i => {                          // udti chingariyan
                const ph = (t * 0.7 + i * 0.27) % 1;
                ctx.save(); ctx.globalAlpha *= 1 - ph;
                ctx.fillStyle = C.gold; ctx.beginPath(); ctx.arc(-110 + i * 74 + Math.sin(t * 3 + i) * 12, 40 - ph * 250, 7 * (1 - ph * 0.5), 0, TAU); ctx.fill();
                ctx.restore();
            });
        },

        // 🏋 Dumbbell — taakat, kasrat
        dumbbell(ctx, t) {
            const up = Math.sin(t * 3.2);
            ctx.strokeStyle = 'rgba(255,255,255,0.4)'; ctx.lineWidth = 7; ctx.lineCap = 'round';       // gati ki lakeerein
            [-1, 1].forEach(d => { [0, 1].forEach(i => { const x = d * (120 + i * 46); ctx.beginPath(); ctx.moveTo(x, 150 - i * 14); ctx.lineTo(x, 108 - i * 14 - Math.max(0, up) * 40); ctx.stroke(); }); });
            ctx.translate(0, -8 - up * 48); ctx.rotate(up * 0.1);
            ctx.fillStyle = '#cbd5e1'; rr(ctx, -150, -13, 300, 26, 10); ctx.fill();
            [-1, 1].forEach(d => {
                ctx.fillStyle = NAVY_DK; rr(ctx, d * 150 - 27, -86, 54, 172, 14); ctx.fill();
                ctx.strokeStyle = C.gold; ctx.lineWidth = 6; ctx.stroke();
                ctx.fillStyle = NAVY; rr(ctx, d * 197 - 18, -60, 36, 120, 10); ctx.fill(); ctx.stroke();
            });
        },

        // 📅 Calendar — roz-roz, niyamitata, pariksha ke din
        calendar(ctx, t, k) {
            ctx.translate(0, 14);
            ctx.fillStyle = WHITE; rr(ctx, -172, -150, 344, 322, 24); ctx.fill();
            ctx.save(); rr(ctx, -172, -150, 344, 322, 24); ctx.clip(); ctx.fillStyle = NAVY; ctx.fillRect(-172, -150, 344, 86); ctx.restore();
            ctx.fillStyle = C.gold; [-92, 0, 92].forEach(x => { rr(ctx, x - 9, -178, 18, 56, 9); ctx.fill(); });
            for (let r = 0; r < 3; r++) for (let c = 0; c < 4; c++) {     // 11 din ek-ek karke ✓, aakhri = bada din
                const i = r * 4 + c, x = -126 + c * 84, y = -18 + r * 68, last = i === 11;
                ctx.fillStyle = last ? C.gold : '#e2e8f0'; rr(ctx, x - 31, y - 26, 62, 52, 10); ctx.fill();
                if (last) P.star5(ctx, x, y, 18 * (1 + 0.12 * Math.sin(t * 5)), NAVY_DK);
                else P.tickMark(ctx, x, y, 34, GREEN, clamp(k / 2.6 * 11 - i), 8);
            }
        },

        // 🪜 Seedhiyan — dheere-dheere tarakki, ek-ek kadam
        steps(ctx, t) {
            const n = 5, w = 80, h = 54, x0 = -200, y0 = 162;
            for (let i = 0; i < n; i++) {
                const x = x0 + i * w, y = y0 - (i + 1) * h;
                ctx.fillStyle = i % 2 ? '#2f55a8' : NAVY; ctx.fillRect(x, y, w + 1, (i + 1) * h);
                ctx.fillStyle = C.gold; ctx.fillRect(x, y, w + 1, 9);
            }
            P.star5(ctx, x0 + (n - 0.5) * w, y0 - n * h - 92 + Math.sin(t * 3) * 7, 34, C.gold);
            const prog = (t * 1.1) % (n + 1.2), i = Math.min(n - 1, Math.floor(prog)), f = prog >= n ? 1 : prog - i;   // har seedhi par ek uchhal, upar thoda rukna
            const ax = x0 + (i - 0.5) * w, ay = y0 - i * h, bx = x0 + (i + 0.5) * w, by = y0 - (i + 1) * h;
            const x = lerp(ax, bx, f), y = lerp(ay, by, f) - Math.sin(f * Math.PI) * 44;
            ctx.fillStyle = WHITE; rr(ctx, x - 15, y - 48, 30, 40, 10); ctx.fill();                                   // chadhne wala
            ctx.strokeStyle = C.gold; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(x - 15, y - 30); ctx.lineTo(x + 15, y - 30); ctx.stroke();
            ctx.fillStyle = SKIN; ctx.beginPath(); ctx.arc(x, y - 62, 15, 0, TAU); ctx.fill();
        },

        // 📵 Mobile se doori — dhyan bhatkane wali cheezein band
        phone(ctx, t, k) {
            ctx.save();
            ctx.rotate(-0.1);
            ctx.fillStyle = NAVY_DK; rr(ctx, -98, -168, 196, 336, 30); ctx.fill();
            ctx.strokeStyle = '#cbd5e1'; ctx.lineWidth = 8; ctx.stroke();
            ctx.fillStyle = NAVY; rr(ctx, -80, -138, 160, 266, 12); ctx.fill();
            [0, 1, 2].forEach(i => {                               // aati-jaati notification
                ctx.save(); ctx.globalAlpha *= 0.25 + 0.5 * Math.abs(Math.sin(t * 2 + i * 1.1));
                ctx.fillStyle = WHITE; rr(ctx, -62, -112 + i * 62, 124, 42, 10); ctx.fill();
                ctx.restore();
            });
            ctx.restore();
            const p = clamp((k - 0.25) / 0.5), q = clamp((k - 0.75) / 0.25);      // laal "mana" ka chinh banta hai
            ctx.strokeStyle = RED; ctx.lineWidth = 24; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.arc(0, 0, 184, -Math.PI / 2, -Math.PI / 2 + TAU * p); ctx.stroke();
            if (q > 0) { ctx.beginPath(); ctx.moveTo(-130, -130); ctx.lineTo(lerp(-130, 130, q), lerp(-130, 130, q)); ctx.stroke(); }
        },
    };

    /** naam na mile to shield. */
    function draw(ctx, name, cx, cy, scale, t, k) {
        ctx.save();
        ctx.translate(cx, cy); ctx.scale(scale, scale);
        ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        (ICONS[name] || ICONS.shield)(ctx, t, Math.max(0, k));
        ctx.restore();
    }

    return { list: Object.keys(ICONS), draw };
})();
</script>
