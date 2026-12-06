{{--
    💪 Motivation video engine — "Gujarat Constable Special 2026". Taiyari kar rahe yuvaon ka hausla badhane wali
    ek behti hui animated video:
        cover (badi pehli line) → har line ka apna animated vector drishya (topi, daud, ghadi, kitaab, nishana…)
        + line shabd-dar-shabd → yaadgaar aakhri line → "comment me likho: હું કરીશ"

    Har video ALAG dikhe, isliye 5 roop (look) — rang, background, layout aur animation sab alag:
        police  = navy + siren, constable mascot, drishya ka panel + line ka panel
        sunrise = ugta suraj, pahadiyan, pahadi par daudta khiladi
        night   = taaron bhari raat, chaand, shabd ek-ek karke uchhalte hain
        khaki   = khaki notebook: lines ek-ek karke likhi jaati hain (highlighter), ant me mohar
        fire    = gehra + chingariyan, har line dhamaake se aati hai
    Naya look: neeche ek function (lookXxx) likho aur LOOKS me jodo (+ ConstableMotivation::LOOKS).

    g = { look, title, lines: [{ text, icon }], punch, punch_icon, question, cta_say, emoji, theme_label }
    timeline(g, voice) → har cheez kab hoti hai (second). voice = { seconds, starts } — EK awaaz:
        [pehli line, lines…, aakhri line, "comment me likho…"] — ya null.
    cues(g, tl) → server ke liye sound ke samay (whoosh / pop / ding).
    Zaroorat: CanvasKit, PoliceTheme, PoliceIcons aur ReelEncoder pehle load hon.
--}}
<script>
window.MotivationEngine = (function () {
    const K = window.CanvasKit, P = window.PoliceTheme, I = window.PoliceIcons, RS = window.ReelSafe;
    const { W, H, C, clamp, lerp, easeOut, easeIn, easeInOut, easeBack, str, rgba, glowDisc, rr } = P;
    const TAU = Math.PI * 2;

    // ---------- Text (Gujarati) ----------
    const T = {
        label: 'પ્રેરણા',
        chip: 'મોટિવેશન',
        tape: 'મહેનત   ★   શિસ્ત   ★   વર્દી   ★   ',
        cta: 'કોમેન્ટમાં લખો: "હું કરીશ"',
    };

    const COVER_SILENT = 1.9, LEAD = 0.9, SWAP = 0.26, FIRST_EARLY = 0.35;
    const lineText = l => str(l && typeof l === 'object' ? l.text : l);
    const lineIcon = l => (l && typeof l === 'object' && l.icon) || 'shield';
    function rng(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    const DOTS = (() => { const r = rng(911); return Array.from({ length: 70 }, () => ({ x: r(), y: r(), s: r(), p: r() * 6.28, v: 0.4 + r() })); })();

    // =====================================================================
    //  Awaaz ka text + timeline (saare look ke liye ek)
    // =====================================================================
    /** [kya, text] — kya = 'title' | line ka index | 'punch' | 'cta'. Khaali hisse nahi. */
    function parts(g) {
        const out = [];
        if (str(g.title)) out.push(['title', str(g.title)]);
        (g.lines || []).forEach((l, i) => out.push([i, lineText(l)]));
        if (str(g.punch)) out.push(['punch', str(g.punch)]);
        if (str(g.cta_say)) out.push(['cta', str(g.cta_say)]);
        return out;
    }
    /** Awaaz ke segment (ek hi TTS call). */
    const speech = g => parts(g).map(p => p[1]);

    function timeline(g, voice) {
        const lines = g.lines || [], n = lines.length, ps = parts(g);
        const idx = k => ps.findIndex(p => p[0] === k);
        const tl = { n, lineAt: [], voiceAt: null };

        if (voice) {
            let st = voice.starts || [];
            if (st.length !== ps.length) {       // (hona nahi chahiye) — akshar ke anupaat me baant do
                const w = ps.map(p => p[1].length + 8), sum = w.reduce((a, b) => a + b, 0);
                let acc = 0;
                st = w.map(x => { const s = voice.seconds * acc / sum; acc += x; return s; });
            }
            tl.voiceAt = idx('title') >= 0 ? 0.3 : COVER_SILENT;     // pehli line na ho to pehle cover (bina awaaz)
            const at = k => tl.voiceAt + st[idx(k)], vEnd = tl.voiceAt + voice.seconds;
            tl.lineAt = lines.map((l, i) => at(i));
            tl.coverEnd = tl.lineAt[0];
            tl.punchAt = idx('punch') >= 0 ? at('punch') : vEnd + 0.2;
            tl.outAt = idx('cta') >= 0 ? at('cta') : Math.max(tl.punchAt + 2.4, vEnd + 0.2);
            tl.end = Math.max(tl.outAt + 3.0, vEnd + 0.6);
        } else {
            // Bina awaaz: padhne layak samay
            tl.coverEnd = Math.max(2.2, str(g.title).length / 12 + 1.1, RS.readSec(g.title));
            let t = tl.coverEnd;
            lines.forEach(l => { tl.lineAt.push(t); t += Math.max(2.8, lineText(l).length / 12 + 1.1, RS.readSec(lineText(l)) + 0.5); });   // +0.5: icon badalne ka samay
            tl.punchAt = t;
            tl.outAt = tl.punchAt + Math.max(2.6, str(g.punch).length / 11 + 1.3, RS.readSec(g.punch) + 0.5);
            tl.end = tl.outAt + 3.4;
        }
        tl.lineEnd = lines.map((l, i) => (i + 1 < n ? tl.lineAt[i + 1] : tl.punchAt));
        tl.total = tl.end + 0.3;
        return tl;
    }

    /** Sound ke samay (second) — server isi se whoosh / pop / ding jodta hai. */
    function cues(g, tl) {
        return {
            duration: tl.total,
            audioAt: tl.voiceAt,
            whooshes: [Math.max(0, tl.coverEnd - LEAD)],
            pops: tl.lineAt.map(t => t + 0.05),
            ding: tl.punchAt,
        };
    }

    /** Drishya: har line + aakhri line. → [{ at, end, text, icon, punch }] */
    function scenesOf(g, tl) {
        const out = (g.lines || []).slice(0, tl.n).map((l, i) => ({ at: tl.lineAt[i], end: tl.lineEnd[i], text: lineText(l), icon: lineIcon(l), punch: false }));
        out.push({ at: tl.punchAt, end: Infinity, text: str(g.punch), icon: g.punch_icon || 'cap', punch: true });
        return out;
    }
    /** Har frame ki saajhi ginti. m: 0 = cover, 1 = video ka layout (pehli line se pehle jam jaata hai). */
    function state(tl, t, o) {
        const still = !!o.still;
        return {
            still, at: still ? 0.6 : t,
            m: still ? 0 : easeInOut((t - (tl.coverEnd - LEAD)) / 0.6),
            prog: still ? 0.2 : clamp(t / tl.total),
            punch: !still && t >= tl.punchAt, kp: t - tl.punchAt, ko: t - tl.outAt,
        };
    }

    // =====================================================================
    //  Saajhe hisse: icon ka badalna, shabd-dar-shabd text, taraqqi ki patti, "comment me likho"
    // =====================================================================
    /**
     * Har drishya ka animated icon. Purana apne ant se theek pehle nikal jaata hai, phir naya aata hai.
     * mode: 'slide' (daayein se aana, baayein jaana) | 'zoom' | 'rise' (neeche se) | 'spin'
     */
    function icons(ctx, g, tl, t, cx, cy, scale, mode, a) {
        if (a <= 0.01) return;
        scenesOf(g, tl).forEach((s, i) => {
            const s0 = s.at - (i ? 0 : FIRST_EARLY);
            if (t < s0 || t > s.end) return;
            const inP = clamp((t - s0) / 0.45), outP = s.punch ? 0 : clamp((t - (s.end - SWAP)) / SWAP);
            let x = cx, y = cy, sc = scale, rot = 0;
            if (mode === 'slide') { x += (1 - easeBack(inP)) * 560 - easeIn(outP) * 560; sc *= lerp(0.82, 1, easeOut(inP)); }
            else if (mode === 'zoom') sc *= lerp(0.3, 1, easeBack(inP)) * (1 + outP * 0.5);
            else if (mode === 'rise') y += (1 - easeOut(inP)) * 130 - easeIn(outP) * 90;
            else if (mode === 'spin') { rot = (1 - easeOut(inP)) * -0.9; sc *= lerp(0.4, 1, easeBack(inP)) * (1 - outP * 0.4); }
            if (s.punch) sc *= 1 + 0.03 * Math.sin((t - s0) * 6);
            ctx.save();
            ctx.globalAlpha *= a * clamp(inP * 2.5) * (1 - outP);
            if (rot) { ctx.translate(x, y); ctx.rotate(rot); ctx.translate(-x, -y); }
            I.draw(ctx, s.icon, x, y, sc, t, t - s0);
            ctx.restore();
        });
    }

    /** Shabd-dar-shabd text apne rang me. st = { base, hi, dim: aage ke shabd ki alpha, outline } */
    function kWords(ctx, L, cx, cy, cur, st) {
        ctx.save();
        ctx.font = K.font(L.size); ctx.textBaseline = 'middle'; ctx.textAlign = 'left'; ctx.lineJoin = 'round';
        const y0 = cy - ((L.lines.length - 1) * L.lh) / 2;
        L.lines.forEach((ln, li) => {
            let x = cx - ln.w / 2;
            ln.idx.forEach(i => {
                const w = ctx.measureText(L.words[i]).width;
                ctx.globalAlpha = i <= cur ? 1 : (st.dim ?? 0.42);
                if (st.outline) { ctx.lineWidth = L.size / 6; ctx.strokeStyle = st.outline; ctx.strokeText(L.words[i], x, y0 + li * L.lh); }
                ctx.fillStyle = i === cur ? st.hi : st.base;
                ctx.fillText(L.words[i], x, y0 + li * L.lh);
                x += w + L.space;
            });
        });
        ctx.restore();
    }

    /** "comment me likho" ka button (uchhal kar aata hai, teer neeche ki taraf). col = { fill, ink } */
    function ctaPill(ctx, g, cx, cy, e, col = {}) {
        const sc = easeBack(e / 0.45) * (1 + 0.035 * Math.sin(e * 6));
        if (sc <= 0.01) return;
        const q = str(g.question) || T.cta, fill = col.fill || C.gold, ink = col.ink || C.ink;
        ctx.save();
        ctx.translate(cx, cy); ctx.scale(sc, sc);
        K.fitOneLine(ctx, q, 690, 52, 30);
        const w = ctx.measureText(q).width + 150, h = 104;
        ctx.shadowColor = rgba(C.gold, 0.7); ctx.shadowBlur = 30;
        rr(ctx, -w / 2, -h / 2, w, h, h / 2); ctx.fillStyle = fill; ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0;
        ctx.strokeStyle = ink; ctx.lineWidth = 3; ctx.stroke();
        ctx.fillStyle = ink; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(q, -32, 2);
        const ax = w / 2 - 58, ay = -6 + Math.abs(Math.sin(e * 5)) * 12;
        ctx.strokeStyle = ink; ctx.lineWidth = 8; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); ctx.moveTo(ax, ay - 20); ctx.lineTo(ax, ay + 18); ctx.moveTo(ax - 15, ay + 3); ctx.lineTo(ax, ay + 18); ctx.lineTo(ax + 15, ay + 3); ctx.stroke();
        ctx.restore();
    }

    /**
     * Ek dabbe (r) me: line shabd-dar-shabd → aakhri line (badi) → "comment me likho" (aakhri line chhoti ho kar upar).
     * st = { base, hi, dim, outline, size, punch: rang, punchSize, slam: dhamaake se aana, cta: { fill, ink } }
     */
    function caption(ctx, g, tl, t, r, st) {
        const cx = r.x + r.w / 2, cy = r.y + r.h / 2, ko = t - tl.outAt;
        scenesOf(g, tl).forEach(s => {
            if (t < s.at || t > s.end) return;
            if (!s.punch) {
                const inP = clamp((t - s.at) / (st.slam ? 0.2 : 0.3)), outP = clamp((t - (s.end - 0.24)) / 0.24);
                const L = P.layoutWords(ctx, s.text, r.w - 100, r.h - 80, st.size || 76, 40, 1.28);
                ctx.save();
                ctx.globalAlpha *= clamp(inP * 2) * (1 - outP);
                if (st.slam) { const z = lerp(2.1, 1, easeOut(inP)); ctx.translate(cx, cy); ctx.scale(z, z); ctx.translate(-cx, -cy); }
                kWords(ctx, L, cx, cy + (st.slam ? 0 : (1 - easeOut(inP)) * 44) - outP * 30, P.spokenIndex(L.words, t, s.at + 0.05, s.end - 0.5), st);
                ctx.restore();
                return;
            }
            const k = t - s.at, cta = easeInOut(ko / 0.45);
            const R = K.fit(ctx, s.text, { maxW: r.w - 100, maxH: r.h - 100, size: st.punchSize || 98, minSize: 44, lineHeight: 1.2 });
            const sc = lerp(st.slam ? 2.4 : 1.18, 1, easeOut(k / (st.slam ? 0.22 : 0.4))) * lerp(1, 0.64, cta), y0 = -((R.lines.length - 1) * R.lh) / 2;
            ctx.save();
            ctx.globalAlpha *= clamp(k / 0.2);
            ctx.translate(cx, lerp(cy, r.y + r.h * 0.29, cta)); ctx.scale(sc, sc);
            ctx.font = K.font(R.size); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.lineJoin = 'round';
            ctx.lineWidth = R.size / 6; ctx.strokeStyle = st.outline || C.outline; ctx.fillStyle = st.punch || C.gold;
            R.lines.forEach((ln, i) => { ctx.strokeText(ln, 0, y0 + i * R.lh); ctx.fillText(ln, 0, y0 + i * R.lh); });
            ctx.restore();
            if (ko > 0) ctaPill(ctx, g, cx, r.y + r.h * 0.72, ko, st.cta);
        });
    }

    /** Upar "story" jaisi patti: har drishya ka ek tukda, chalte-chalte bharta hai. */
    function segments(ctx, g, tl, t, y, on, off, a) {
        if (a <= 0.01) return;
        const sc = scenesOf(g, tl), n = sc.length, gap = 12, x0 = 90, w = (900 - gap * (n - 1)) / n;
        ctx.save();
        ctx.globalAlpha *= a;
        sc.forEach((s, i) => {
            const f = clamp((t - s.at) / Math.max(0.3, (s.punch ? tl.outAt : s.end) - s.at)), x = x0 + i * (w + gap);
            rr(ctx, x, y, w, 12, 6); ctx.fillStyle = off; ctx.fill();
            if (f > 0) { rr(ctx, x, y, Math.max(12, w * f), 12, 6); ctx.fillStyle = on; ctx.fill(); }
        });
        ctx.restore();
    }
    /** Cover par chhoti line: "💪 મોટિવેશન · bhaav". */
    function coverTag(ctx, g, y, a, col, bg) {
        if (a <= 0.01) return;
        const text = `${g.emoji || '💪'} ${T.chip}` + (str(g.theme_label) ? ` · ${str(g.theme_label)}` : '');
        ctx.save();
        ctx.globalAlpha *= a;
        K.fitOneLine(ctx, text, 820, 44, 26);
        const w = ctx.measureText(text).width + 70;
        rr(ctx, 540 - w / 2, y - 42, w, 84, 42); ctx.fillStyle = bg; ctx.fill();
        ctx.strokeStyle = col; ctx.lineWidth = 3; ctx.stroke();
        ctx.fillStyle = col; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(text, 540, y + 2);
        ctx.restore();
    }

    // =====================================================================
    //  LOOK 1 — police: navy + siren, mascot, drishya ka panel + line ka panel
    // =====================================================================
    function lookPolice(ctx, g, tl, t, o) {
        const S = state(tl, t, o), m = S.m;
        const STAGE = { x: 70, y: 540, w: 940, h: 520 }, TEASER = { x: 110, y: 1335, w: 860, h: 175 }, TEXT = { x: 70, y: 1094, w: 940, h: 400 };

        P.background(ctx, S.at);
        P.tape(ctx, S.at, T.tape);
        P.seriesBadge(ctx);
        P.chip(ctx, `${g.emoji || '💪'} ${T.chip}`, lerp(540, 560, m), lerp(290, 302, m), lerp(1.2, 1, m));

        // Taraqqi ke sitare: har line par ek jalta hai
        if (m > 0.01) {
            const n = tl.n + 1, gap = Math.min(66, 380 / n), x0 = 540 - ((n - 1) * gap) / 2;
            ctx.save();
            ctx.globalAlpha *= m;
            for (let i = 0; i < n; i++) {
                const k = t - (i < tl.n ? tl.lineAt[i] : tl.punchAt), on = k >= 0, x = x0 + i * gap;
                if (on) glowDisc(ctx, x, 412, 46, C.gold, 0.3);
                P.star5(ctx, x, 412, (i === n - 1 ? 27 : 22) * (on ? 1 + 0.5 * Math.sin(clamp(k / 0.45) * Math.PI) : 1), on ? C.gold : 'rgba(255,255,255,0.2)');
            }
            ctx.restore();
        }

        const coverA = clamp(1 - m * 1.9);
        if (coverA > 0.01) glowDisc(ctx, 540, 1060, 560, C.gold, 0.16 * coverA);
        P.hookBlock(ctx, str(g.title), t, coverA, S.still);
        P.floaters(ctx, '★', S.at, coverA);

        const seq = [[0, 'wave'], [tl.coverEnd - LEAD, 'point']];
        tl.lineAt.forEach((s, i) => { if (i > 0) seq.push([s, i % 2 ? 'fist' : 'point']); });
        seq.push([tl.punchAt, 'salute'], [tl.outAt, 'cheer']);
        P.mascot(ctx, lerp(540, 200, m), lerp(1352, 548, m), lerp(1.3, 0.6, m), S.still ? { from: 'wave', to: 'wave', p: 1 } : P.poseFrom(seq, t), S.at);

        if (m > 0.02) {
            const sc = easeBack(m);
            ctx.save();
            ctx.translate(895, 388); ctx.scale(sc, sc); ctx.translate(-895, -388);
            P.emblem(ctx, 895, 388, 104, { glyph: '★', think: S.punch, done: false, k: 0 }, t);
            ctx.restore();
        }

        const pr = { x: lerp(TEASER.x, STAGE.x, m), y: lerp(TEASER.y, STAGE.y, m), w: lerp(TEASER.w, STAGE.w, m), h: lerp(TEASER.h, STAGE.h, m) };
        P.panel(ctx, pr, T.label);
        if (m < 0.4) {
            ctx.save();
            ctx.globalAlpha = clamp(1 - m * 2.5); ctx.fillStyle = C.gold; ctx.textAlign = 'center';
            K.fitDraw(ctx, str(g.theme_label) || T.chip, pr.x + pr.w / 2, pr.y + pr.h / 2 + 10, { maxW: TEASER.w - 90, maxH: TEASER.h - 60, size: 58, minSize: 30, lineHeight: 1.2 });
            ctx.restore();
        }
        if (!S.still) {
            // Drishya: ghoomti kirnein + icon
            const a = clamp((m - 0.55) / 0.4), cx = pr.x + pr.w / 2, cy = pr.y + pr.h / 2 + 6;
            if (a > 0.01) {
                ctx.save();
                ctx.globalAlpha *= a;
                rr(ctx, pr.x + 6, pr.y + 6, pr.w - 12, pr.h - 12, 28); ctx.clip();
                glowDisc(ctx, cx, cy, 400, C.gold, S.punch ? 0.3 : 0.2);
                ctx.save();
                ctx.translate(cx, cy); ctx.rotate(t * 0.25); ctx.fillStyle = rgba(C.gold, S.punch ? 0.11 : 0.07);
                for (let k = 0; k < 14; k++) { ctx.rotate(Math.PI / 7); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-46, -640); ctx.lineTo(46, -640); ctx.closePath(); ctx.fill(); }
                ctx.restore();
                ctx.fillStyle = 'rgba(0,0,0,0.26)'; ctx.beginPath(); ctx.ellipse(cx, pr.y + pr.h - 40, 215, 20, 0, 0, TAU); ctx.fill();
                icons(ctx, g, tl, t, cx, cy, 1.08, 'slide', 1);
                ctx.restore();
            }
            // Line ka panel
            const ta = clamp((m - 0.6) / 0.4), r = { x: TEXT.x, y: TEXT.y + (1 - easeOut(ta)) * 70, w: TEXT.w, h: TEXT.h };
            if (ta > 0.01) {
                ctx.save();
                ctx.globalAlpha *= ta;
                if (S.punch) {      // aakhri line par panel sunehra chamakta hai
                    ctx.save();
                    ctx.shadowColor = C.gold; ctx.shadowBlur = 44 + 14 * Math.sin(t * 5);
                    rr(ctx, r.x, r.y, r.w, r.h, 34); ctx.fillStyle = C.panel; ctx.fill();
                    ctx.restore();
                }
                P.panel(ctx, r);
                rr(ctx, r.x + 8, r.y + 8, r.w - 16, r.h - 16, 26); ctx.clip();
                caption(ctx, g, tl, t, r, { base: C.text, hi: C.gold, punch: C.gold, outline: null });
                ctx.restore();
            }
        }
        if (S.punch) {
            P.confetti(ctx, 540, STAGE.y + STAGE.h / 2, S.kp);
            if (S.kp < 0.3) { ctx.fillStyle = `rgba(255,255,255,${0.34 * (1 - S.kp / 0.3)})`; ctx.fillRect(0, 0, W, H); }
        }
    }

    // =====================================================================
    //  LOOK 2 — sunrise: ugta suraj (poori video me dheere-dheere upar), pahadiyan, pahadi par daudta khiladi
    // =====================================================================
    function lookSunrise(ctx, g, tl, t, o) {
        const S = state(tl, t, o), m = S.m, INK = '#140c2e';
        const sky = ctx.createLinearGradient(0, 0, 0, 1380);
        sky.addColorStop(0, '#16103a'); sky.addColorStop(0.42, '#5b2a6e'); sky.addColorStop(0.78, '#e2683c'); sky.addColorStop(1, '#f9c86a');
        ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);
        DOTS.slice(0, 34).forEach(d => {       // subah hote-hote taare bujhte hain
            ctx.globalAlpha = (0.5 + 0.5 * Math.sin(S.at * 2 + d.p)) * (1 - S.prog) * 0.8;
            ctx.fillStyle = '#ffffff'; ctx.beginPath(); ctx.arc(d.x * W, d.y * 560, 1.5 + d.s * 2.5, 0, TAU); ctx.fill();
        });
        ctx.globalAlpha = 1;

        const sy = lerp(1400, 1120, easeOut(S.prog * 1.2)) - (S.punch ? easeOut(S.kp / 0.9) * 80 : 0);      // suraj
        ctx.save();
        ctx.translate(540, sy); ctx.rotate(S.at * 0.12); ctx.fillStyle = `rgba(255,236,170,${S.punch ? 0.24 : 0.15})`;
        for (let k = 0; k < 16; k++) { ctx.rotate(TAU / 16); ctx.beginPath(); ctx.moveTo(-42, -240); ctx.lineTo(0, -1000); ctx.lineTo(42, -240); ctx.closePath(); ctx.fill(); }
        ctx.restore();
        glowDisc(ctx, 540, sy, 540, '#ffe9a8', 0.5);
        const sg = ctx.createRadialGradient(540, sy, 20, 540, sy, 250);
        sg.addColorStop(0, '#fffbe6'); sg.addColorStop(1, '#f6c453');
        ctx.fillStyle = sg; ctx.beginPath(); ctx.arc(540, sy, 250, 0, TAU); ctx.fill();

        // 🏔 Parallax: pahadiyan alag speed se sarakti hain (door dheere, paas tez) — daudta khiladi paas wali par
        const hillY = (x, y, amp, ph, sp = 0) => { const X = x + S.at * sp; return y - amp * (0.5 + 0.5 * Math.sin(X * 0.006 + ph)) - amp * 0.3 * Math.sin(X * 0.017 + ph * 2); };
        const hill = (y, amp, col, ph, sp = 0) => {
            ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(0, H);
            for (let x = 0; x <= W; x += 30) ctx.lineTo(x, hillY(x, y, amp, ph, sp));
            ctx.lineTo(W, H); ctx.closePath(); ctx.fill();
        };
        const NEAR = 34;
        hill(1330, 150, '#7a3f7e', 1.7, 6);
        hill(1400, 120, '#3a1d5c', 0.6, 14);
        [0, 1, 2].forEach(i => {                // udte panchhi
            const x = ((S.at * 26 + i * 380) % 1300) - 110, y = 360 + i * 54 + Math.sin(S.at * 1.5 + i) * 10, f = Math.sin(S.at * 7 + i) * 9;
            ctx.strokeStyle = 'rgba(20,12,46,0.75)'; ctx.lineWidth = 5; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(x - 20, y - f); ctx.quadraticCurveTo(x - 8, y - 8, x, y); ctx.quadraticCurveTo(x + 8, y - 8, x + 20, y - f); ctx.stroke();
        });
        hill(1500, 90, INK, 2.1, NEAR);
        const rx = lerp(110, 950, S.prog);      // pahadi par khiladi — video ke saath aage
        P.runner(ctx, rx, hillY(rx, 1500, 90, 2.1, NEAR) + 6, 0.72, S.at, S.punch);

        P.seriesBadge(ctx);
        segments(ctx, g, tl, t, 254, '#fff3c4', 'rgba(255,255,255,0.28)', m);

        const coverA = clamp(1 - m * 1.9);
        P.hookBlock(ctx, str(g.title), t, coverA, S.still);
        coverTag(ctx, g, 300, coverA, '#fff3c4', 'rgba(20,12,46,0.55)');

        if (!S.still) {
            const a = clamp((m - 0.5) / 0.45), r = { x: 80, y: 852, w: 920, h: 360 };
            if (a > 0.01) {
                glowDisc(ctx, 540, 570, 330, '#ffffff', 0.16 * a);
                icons(ctx, g, tl, t, 540, 574, 1.1, 'rise', a);
                ctx.save();
                ctx.globalAlpha *= a;
                rr(ctx, r.x, r.y, r.w, r.h, 40); ctx.fillStyle = 'rgba(20,12,46,0.66)'; ctx.fill();      // kaanch jaisa card
                ctx.strokeStyle = S.punch ? '#ffe08a' : 'rgba(255,224,138,0.5)'; ctx.lineWidth = S.punch ? 5 : 3; ctx.stroke();
                rr(ctx, r.x, r.y, r.w, r.h, 40); ctx.clip();
                caption(ctx, g, tl, t, r, { base: '#ffffff', hi: '#ffd766', punch: '#ffd766', outline: null, cta: { fill: '#ffd766', ink: INK } });
                ctx.restore();
            }
        }
        if (S.punch && S.kp < 0.35) { ctx.fillStyle = `rgba(255,240,200,${0.4 * (1 - S.kp / 0.35)})`; ctx.fillRect(0, 0, W, H); }
    }

    // =====================================================================
    //  LOOK 3 — night: taaron bhari raat, chaand, jalti khidki; shabd ek-ek karke uchhal kar aate hain
    // =====================================================================
    /** Shabd apne samay par uchhal kar aate hain (jo abhi bola nahi gaya wo dikhta hi nahi). all = sab dikhao. */
    function kinetic(ctx, text, cx, cy, maxW, maxH, size, t, s, e, st, all) {
        const L = P.layoutWords(ctx, text, maxW, maxH, size, 48, 1.22), tot = L.words.reduce((a, w) => a + w.length + 1, 0);
        let acc = 0;
        const at = L.words.map(w => { const x = s + (acc / tot) * Math.max(0.3, e - s); acc += w.length + 1; return x; });
        ctx.save();
        ctx.font = K.font(L.size); ctx.textBaseline = 'middle'; ctx.textAlign = 'center'; ctx.lineJoin = 'round';
        const y0 = cy - ((L.lines.length - 1) * L.lh) / 2;
        L.lines.forEach((ln, li) => {
            let x = cx - ln.w / 2;
            ln.idx.forEach(i => {
                const w = ctx.measureText(L.words[i]).width, k = all ? 1 : clamp((t - at[i]) / 0.2);
                const cur = !all && t >= at[i] && (i === L.words.length - 1 || t < at[i + 1]);
                if (k > 0) {
                    const z = lerp(0.5, 1, easeBack(k)) * (cur ? 1.06 : 1);
                    ctx.save();
                    ctx.translate(x + w / 2, y0 + li * L.lh); ctx.scale(z, z);
                    ctx.globalAlpha *= clamp(k * 2);
                    ctx.lineWidth = L.size / 7; ctx.strokeStyle = st.outline; ctx.strokeText(L.words[i], 0, 0);
                    ctx.fillStyle = cur || st.allHi ? st.hi : st.base; ctx.fillText(L.words[i], 0, 0);
                    ctx.restore();
                }
                x += w + L.space;
            });
        });
        ctx.restore();
    }
    function lookNight(ctx, g, tl, t, o) {
        const S = state(tl, t, o), m = S.m, SKY = '#081230', CY = '#7dd3fc';
        const sky = ctx.createLinearGradient(0, 0, 0, H);
        sky.addColorStop(0, '#040816'); sky.addColorStop(0.6, '#0b1b3f'); sky.addColorStop(1, '#14306a');
        ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);
        DOTS.forEach(d => {
            ctx.globalAlpha = 0.25 + 0.75 * Math.abs(Math.sin(S.at * (0.8 + d.v) + d.p));
            ctx.fillStyle = '#ffffff'; ctx.beginPath(); ctx.arc(d.x * W, d.y * 1450, 1.4 + d.s * 2.8, 0, TAU); ctx.fill();
        });
        ctx.globalAlpha = 1;
        const sh = (S.at % 5.5) / 0.9;          // kabhi-kabhi toot-ta taara
        if (sh < 1) {
            ctx.strokeStyle = `rgba(255,255,255,${0.8 * Math.sin(sh * Math.PI)})`; ctx.lineWidth = 4; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(180 + sh * 520, 300 + sh * 210); ctx.lineTo(80 + sh * 520, 260 + sh * 210); ctx.stroke();
        }
        // Chaand (cover me bada, sheershak ke neeche; phir upar kone me)
        const mx = lerp(760, 900, m), my = lerp(1010, 300, m), mr = lerp(150, 78, m);
        glowDisc(ctx, mx, my, mr * 3.2, '#fdf6d8', 0.28);
        ctx.fillStyle = '#fdf6d8'; ctx.beginPath(); ctx.arc(mx, my, mr, 0, TAU); ctx.fill();
        ctx.fillStyle = '#071027'; ctx.beginPath(); ctx.arc(mx - mr * 0.42, my - mr * 0.14, mr * 0.9, 0, TAU); ctx.fill();
        // Door ka shehar (parallax, jalti khidkiyan) — paas wale gharon ke peeche
        if (window.ReelParallax) window.ReelParallax.scene(ctx, S.at, { kind: 'city', top: 1400, gap: 55, colors: ['#13285a', '#0d1d44', '#091532'], mist: '#3b5ba8', lights: true, speed: 0.6, seed: 7 });
        // Neeche gharon ki parchhaiyan — ek khidki me roshni (raat ko padhai)
        const blocks = [[0, 1560, 170], [170, 1500, 150], [320, 1590, 190], [510, 1470, 170], [680, 1560, 160], [840, 1510, 240]];
        ctx.fillStyle = '#040a1c';
        blocks.forEach(([x, y, w]) => ctx.fillRect(x, y, w + 1, H - y));
        const lamp = 0.8 + 0.2 * Math.sin(S.at * 3);
        glowDisc(ctx, 595, 1560, 150, '#f6c453', 0.3 * lamp);
        ctx.fillStyle = `rgba(246,196,83,${lamp})`; rr(ctx, 560, 1520, 70, 80, 6); ctx.fill();
        ctx.strokeStyle = '#040a1c'; ctx.lineWidth = 6; ctx.beginPath(); ctx.moveTo(595, 1520); ctx.lineTo(595, 1600); ctx.moveTo(560, 1560); ctx.lineTo(630, 1560); ctx.stroke();

        P.seriesBadge(ctx);
        const coverA = clamp(1 - m * 1.9);
        P.hookBlock(ctx, str(g.title), t, coverA, S.still);
        coverTag(ctx, g, 300, coverA, CY, 'rgba(4,8,22,0.6)');

        if (!S.still) {
            const a = clamp((m - 0.5) / 0.45);
            if (a > 0.01) {
                // Icon ka gola + neeche taraqqi ke bindu
                ctx.save();
                ctx.globalAlpha *= a;
                glowDisc(ctx, 540, 500, 300, CY, 0.16);
                ctx.fillStyle = 'rgba(8,18,48,0.85)'; ctx.beginPath(); ctx.arc(540, 500, 190, 0, TAU); ctx.fill();
                ctx.strokeStyle = S.punch ? C.gold : CY; ctx.lineWidth = 6; ctx.stroke();
                ctx.save();
                ctx.translate(540, 500); ctx.rotate(t * 0.5); ctx.strokeStyle = rgba(C.gold, 0.8); ctx.lineWidth = 7; ctx.setLineDash([60, 536]);
                ctx.beginPath(); ctx.arc(0, 0, 206, 0, TAU); ctx.stroke();
                ctx.restore();
                ctx.save();
                ctx.beginPath(); ctx.arc(540, 500, 186, 0, TAU); ctx.clip();
                icons(ctx, g, tl, t, 540, 500, 0.74, 'spin', 1);
                ctx.restore();
                const sc = scenesOf(g, tl), n = sc.length;
                sc.forEach((s, i) => {
                    const on = t >= s.at, x = 540 - ((n - 1) * 44) / 2 + i * 44;
                    ctx.fillStyle = on ? C.gold : 'rgba(255,255,255,0.25)'; ctx.beginPath(); ctx.arc(x, 752, on ? 11 : 8, 0, TAU); ctx.fill();
                });
                // Shabd
                sc.forEach(s => {
                    if (t < s.at || t > s.end) return;
                    if (!s.punch) {
                        ctx.save();
                        ctx.globalAlpha *= 1 - clamp((t - (s.end - 0.24)) / 0.24);
                        kinetic(ctx, s.text, 540, 1090, 800, 560, 112, t,   /* 800: daayein Reels button tak na jaye */ s.at + 0.05, s.end - 0.5, { base: '#ffffff', hi: C.gold, outline: SKY });
                        ctx.restore();
                    } else {
                        const cta = easeInOut(S.ko / 0.45), z = lerp(1, 0.72, cta);
                        ctx.save();
                        ctx.translate(540, lerp(1090, 960, cta)); ctx.scale(z, z);
                        kinetic(ctx, s.text, 0, 0, 800, 520, 124, t, s.at + 0.05, Math.min(tl.outAt, s.at + 2.2) - 0.4, { base: C.gold, hi: '#fff3c4', outline: SKY, allHi: false });
                        ctx.restore();
                        if (S.ko > 0) ctaPill(ctx, g, 540, 1300, S.ko);
                    }
                });
                ctx.restore();
            }
        }
        if (S.punch && S.kp < 0.3) { ctx.fillStyle = `rgba(253,246,216,${0.3 * (1 - S.kp / 0.3)})`; ctx.fillRect(0, 0, W, H); }
    }

    // =====================================================================
    //  LOOK 4 — khaki notebook: lines ek-ek karke likhi jaati hain (highlighter ke saath), ant me laal mohar
    // =====================================================================
    function lookKhaki(ctx, g, tl, t, o) {
        const S = state(tl, t, o), m = S.m, INK = '#1a2440', BAND = '#0f1e45', RED = '#9b1c1c';
        const pg = ctx.createLinearGradient(0, 0, 0, H);
        pg.addColorStop(0, '#dcc592'); pg.addColorStop(1, '#c4a66e');
        ctx.fillStyle = pg; ctx.fillRect(0, 0, W, H);
        ctx.strokeStyle = 'rgba(90,60,20,0.17)'; ctx.lineWidth = 2;                       // notebook ki lakeerein
        for (let y = 440; y < H; y += 70) { ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke(); }
        ctx.strokeStyle = 'rgba(155,28,28,0.4)'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(58, 0); ctx.lineTo(58, H); ctx.stroke();   // laal haashiya

        // Upar ki navy patti (cover me badi, phir chhoti)
        const bandH = lerp(940, 372, m);
        ctx.fillStyle = BAND; ctx.fillRect(0, 0, W, bandH);
        ctx.save();
        ctx.beginPath(); ctx.rect(0, 0, W, bandH); ctx.clip();
        ctx.strokeStyle = 'rgba(200,165,106,0.09)'; ctx.lineWidth = 40;
        const off = (S.at * 30) % 170;
        for (let x = -bandH; x < W + bandH; x += 170) { ctx.beginPath(); ctx.moveTo(x + off, 0); ctx.lineTo(x + off - bandH * 0.6, bandH); ctx.stroke(); }
        ctx.restore();
        ctx.fillStyle = C.gold; ctx.fillRect(0, bandH - 12, W, 12);
        [150, 930].forEach((x, i) => P.star5(ctx, x, 172, 22 + 3 * Math.sin(S.at * 3 + i), C.gold));

        P.seriesBadge(ctx);
        const coverA = clamp(1 - m * 1.9);
        P.hookBlock(ctx, str(g.title), t, coverA, S.still);
        coverTag(ctx, g, 300, coverA, C.gold, 'rgba(4,10,28,0.55)');
        if (coverA > 0.01) {        // cover: kagaz par pehla icon, navy gole me
            ctx.save();
            ctx.globalAlpha *= coverA;
            ctx.fillStyle = BAND; ctx.beginPath(); ctx.arc(540, 1240, 230, 0, TAU); ctx.fill();
            ctx.strokeStyle = C.gold; ctx.lineWidth = 8; ctx.stroke();
            I.draw(ctx, lineIcon((g.lines || [])[0]), 540, 1240, 0.82, S.at, 3);
            ctx.restore();
        }

        if (!S.still && m > 0.5) {
            const a = clamp((m - 0.5) / 0.45), cta = clamp(S.ko / 0.35);
            // Patti me chhota sheershak → ant me "comment me likho"
            ctx.save();
            ctx.globalAlpha *= a * (1 - cta); ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center';
            K.fitDraw(ctx, str(g.title), 540, 286, { maxW: 900, maxH: 116, size: 58, minSize: 34, lineHeight: 1.15 });
            ctx.restore();
            if (S.ko > 0) ctaPill(ctx, g, 540, 286, S.ko);

            // Lines: ek-ek karke — icon ka gola, syaahi ka text, bole gaye shabdon par peela highlighter, ho jaane par ✓
            const rows = scenesOf(g, tl).filter(s => !s.punch), n = rows.length, top = 420, rh = Math.min(204, 830 / Math.max(1, n));
            rows.forEach((s, i) => {
                if (t < s.at) return;
                const k = t - s.at, inP = clamp(k / 0.4), cy = top + i * rh + rh / 2, dx = (1 - easeOut(inP)) * -90, done = t >= s.end;
                ctx.save();
                ctx.globalAlpha *= a * clamp(inP * 2);
                ctx.translate(dx, 0);
                ctx.fillStyle = BAND; ctx.beginPath(); ctx.arc(160, cy, 64 * easeBack(inP), 0, TAU); ctx.fill();
                ctx.strokeStyle = C.gold; ctx.lineWidth = 5; ctx.stroke();
                I.draw(ctx, s.icon, 160, cy, 0.25 * easeBack(inP), t, k);
                const L = P.layoutWords(ctx, s.text, 660, rh - 34, 52, 30, 1.24), cur = done ? L.words.length : P.spokenIndex(L.words, t, s.at + 0.05, s.end - 0.4);
                ctx.font = K.font(L.size); ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
                const y0 = cy - ((L.lines.length - 1) * L.lh) / 2;
                L.lines.forEach((ln, li) => {
                    let x = 252;
                    ln.idx.forEach(wi => {
                        const w = ctx.measureText(L.words[wi]).width;
                        if (wi <= cur && !done) { ctx.fillStyle = 'rgba(246,196,83,0.85)'; rr(ctx, x - 7, y0 + li * L.lh - L.size * 0.58, w + 14, L.size * 1.16, 8); ctx.fill(); }
                        ctx.fillStyle = wi <= cur ? INK : 'rgba(26,36,64,0.4)';
                        ctx.fillText(L.words[wi], x, y0 + li * L.lh);
                        x += w + L.space;
                    });
                });
                if (done) P.tickMark(ctx, 972, cy, 60, '#15803d', (t - s.end) / 0.3, 12);
                ctx.restore();
            });

            // Aakhri line = laal mohar (thap se lagti hai)
            if (S.punch) {
                const z = lerp(2.3, 1, easeOut(S.kp / 0.2));
                ctx.save();
                ctx.globalAlpha *= clamp(S.kp / 0.1);
                ctx.translate(540, 1392); ctx.rotate(-0.06); ctx.scale(z, z);
                const R = K.fit(ctx, str(g.punch), { maxW: 800, maxH: 180, size: 82, minSize: 40, lineHeight: 1.15 });
                const bw = Math.min(940, Math.max(...R.lines.map(ln => ctx.measureText(ln).width)) + 120), bh = R.lines.length * R.lh + 76;
                rr(ctx, -bw / 2, -bh / 2, bw, bh, 22); ctx.fillStyle = 'rgba(155,28,28,0.1)'; ctx.fill();
                ctx.strokeStyle = RED; ctx.lineWidth = 10; ctx.stroke();
                rr(ctx, -bw / 2 + 15, -bh / 2 + 15, bw - 30, bh - 30, 14); ctx.lineWidth = 3; ctx.stroke();
                ctx.fillStyle = RED; ctx.textAlign = 'center';
                K.drawLines(ctx, R.lines, 0, 2, R.lh);
                ctx.restore();
            }
        }
        if (S.punch && S.kp < 0.25) { ctx.fillStyle = `rgba(255,255,255,${0.3 * (1 - S.kp / 0.25)})`; ctx.fillRect(0, 0, W, H); }
    }

    // =====================================================================
    //  LOOK 5 — fire: gehra + neeche se aag ki roshni, udti chingariyan; har line dhamaake se aati hai
    // =====================================================================
    function lookFire(ctx, g, tl, t, o) {
        const S = state(tl, t, o), m = S.m, OR = '#f97316';
        const bg = ctx.createLinearGradient(0, 0, 0, H);
        bg.addColorStop(0, '#0b0707'); bg.addColorStop(0.7, '#1d0d08'); bg.addColorStop(1, '#3b1408');
        ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);
        glowDisc(ctx, 540, 1760, 1150, OR, 0.5 + 0.08 * Math.sin(S.at * 4));
        glowDisc(ctx, 540, 1640, 620, C.gold, 0.2);
        ctx.save();                              // tirchhi halki lakeerein
        ctx.strokeStyle = 'rgba(249,115,22,0.05)'; ctx.lineWidth = 60;
        for (let x = -H; x < W + H; x += 220) { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x - H * 0.5, H); ctx.stroke(); }
        ctx.restore();
        DOTS.forEach((d, i) => {                 // chingariyan upar uthti hain
            const ph = (S.at * 0.07 * d.v + d.y) % 1, y = 1820 - ph * 1750, x = d.x * W + Math.sin(S.at * 1.3 + d.p) * 34;
            ctx.globalAlpha = Math.sin(ph * Math.PI) * (0.5 + 0.5 * Math.sin(S.at * 6 + d.p));
            ctx.fillStyle = i % 3 ? OR : C.gold; ctx.beginPath(); ctx.arc(x, y, 2 + d.s * 5, 0, TAU); ctx.fill();
        });
        ctx.globalAlpha = 1;
        // 🏔 Aag ki roshni me pahaadon ki parten (parallax)
        if (window.ReelParallax) window.ReelParallax.scene(ctx, S.at, { kind: 'mountains', top: 1500, gap: 110, colors: ['#4a1a10', '#2c100a', '#160705'], mist: '#f97316', speed: 0.9, seed: 5 });

        // Har nayi line par halka jhatka
        let shake = 0;
        if (!S.still) scenesOf(g, tl).forEach(s => { const k = t - s.at; if (k >= 0 && k < 0.24) shake = Math.sin(k * 95) * (1 - k / 0.24) * 11; });
        ctx.save();
        ctx.translate(shake, shake * 0.4);

        P.seriesBadge(ctx);
        segments(ctx, g, tl, t, 254, OR, 'rgba(255,255,255,0.2)', m);
        const coverA = clamp(1 - m * 1.9);
        P.hookBlock(ctx, str(g.title), t, coverA, S.still);
        coverTag(ctx, g, 300, coverA, '#fdba74', 'rgba(11,7,7,0.6)');
        if (coverA > 0.01) { ctx.save(); ctx.globalAlpha *= coverA; I.draw(ctx, 'fire', 540, 1210, 1.25, S.at, 3); ctx.restore(); }

        if (!S.still) {
            const a = clamp((m - 0.5) / 0.45);
            if (a > 0.01) {
                // Icon: tirchhe chaukor (diamond) me
                ctx.save();
                ctx.globalAlpha *= a;
                glowDisc(ctx, 540, 590, 380, OR, 0.22);
                ctx.translate(540, 590); ctx.rotate(Math.PI / 4 + Math.sin(t * 0.8) * 0.02);
                rr(ctx, -190, -190, 380, 380, 36); ctx.fillStyle = 'rgba(11,7,7,0.82)'; ctx.fill();
                ctx.strokeStyle = S.punch ? C.gold : OR; ctx.lineWidth = 8; ctx.stroke();
                rr(ctx, -166, -166, 332, 332, 26); ctx.strokeStyle = 'rgba(253,186,116,0.35)'; ctx.lineWidth = 3; ctx.stroke();
                ctx.restore();
                icons(ctx, g, tl, t, 540, 590, 0.8, 'zoom', a);
                ctx.save();
                ctx.globalAlpha *= a;
                caption(ctx, g, tl, t, { x: 100, y: 880, w: 880, h: 520 }, {   // 100–980 → text 150–930 (Reels button se door)
                    base: '#ffffff', hi: '#fb923c', dim: 0.36, outline: '#000000', size: 86, punch: '#fbbf24', punchSize: 110, slam: true,
                    cta: { fill: OR, ink: '#160a05' },
                });
                ctx.restore();
            }
        }
        ctx.restore();
        if (S.punch && S.kp < 0.3) { ctx.fillStyle = `rgba(249,115,22,${0.42 * (1 - S.kp / 0.3)})`; ctx.fillRect(0, 0, W, H); }
    }

    // =====================================================================
    //  Look ki soochi + ek frame
    // =====================================================================
    const LOOKS = {
        police:  { label: 'Police — navy + siren, constable', draw: lookPolice },
        sunrise: { label: 'Subah — ugta suraj, pahadi par daud', draw: lookSunrise },
        night:   { label: 'Raat — taare, chaand, uchhalte shabd', draw: lookNight },
        khaki:   { label: 'Khaki notebook — highlighter + mohar', draw: lookKhaki },
        fire:    { label: 'Josh — aag, dhamaakedaar lines', draw: lookFire },
    };
    const looks = Object.entries(LOOKS).map(([key, v]) => ({ key, label: v.label }));

    /** t (sec) par poori drawing (ctx pehle se 1080×1920 scale par). o.still = true → cover (thumbnail). */
    function frame(ctx, g, tl, t, o = {}) {
        (LOOKS[g.look] || LOOKS.police).draw(ctx, g, tl, t, o);
        // ✨ Cover → pehli line, aur aakhri (yaadgaar) line par transition — har video ka apna (ReelFx.pick)
        if (!o.still) window.ReelFx?.at(ctx, t, [tl.coverEnd - LEAD + 0.3, tl.punchAt], window.ReelFx.pick(str(g.title) + (g.look || '')), { color: C.gold });
    }

    // ---------- Cover (thumbnail) ----------
    function drawCoverAt(canvas, g) {
        const ctx = canvas.getContext('2d');
        window.ReelEncoder.prep(ctx, canvas);
        frame(ctx, g, timeline(g, null), 0.6, { still: true });
    }
    function coverDataUrl(g) {
        const c = document.createElement('canvas'); c.width = 1080; c.height = 1920;
        drawCoverAt(c, g);
        return c.toDataURL('image/jpeg', 0.9);
    }

    return { T, looks, speech, timeline, cues, frame, drawCoverAt, coverDataUrl };
})();
</script>
