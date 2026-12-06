{{--
    🎯 Quiz video engine — "Gujarat Constable Special 2026". Ek video = ek sawaal, poori animation:
        hook (cover jaisa pehla frame) → sawaal → 4 option ek-ek karke → chhota sa "socho" → sahi jawab + tathya → "comment karo"
    Design: PoliceTheme (_police_theme) — ek hi design, ek hi rang. Countdown / timer nahi.

    timeline(it, voice) → har cheez kab hoti hai (second). voice = { a: {seconds, starts}, b: {…} } ya null:
        a = hook + sawaal (+ option) ki awaaz, video ke shuru se;  b = jawab + tathya + outro ki awaaz, khulase ke baad.
    a aur b alag file hain — option aane aur sochne ke dauraan awaaz nahi hoti, isliye beech me kaatna nahi padta.
    cues(it, tl) → server ke liye sound ke samay (pop / ding / whoosh).
    Zaroorat: CanvasKit, PoliceTheme aur ReelEncoder pehle load hon.
--}}
<script>
window.QuizEngine = (function () {
    const K = window.CanvasKit, P = window.PoliceTheme, RS = window.ReelSafe;
    const { W, H, C, clamp, lerp, easeOut, easeIn, easeInOut, easeBack, str, rgba, glowDisc, rr } = P;

    // ---------- Text (Gujarati — pariksha isi bhasha me hai) ----------
    const T = {
        qLabel: 'પ્રશ્ન',
        defaultHook: 'આ સવાલનો જવાબ આવડે છે?',
        read: 'ધ્યાનથી વાંચો',
        think: 'વિચારો… તમારો જવાબ કોમેન્ટમાં લખો',
        know: 'જાણવા જેવું',
        right: 'સાચો જવાબ',
        levels: ['સરળ', 'મધ્યમ', 'અઘરો'],
        ctaTitle: 'તમારો જવાબ સાચો હતો?',
        ctaYes: 'સાચો', ctaNo: 'ખોટો',
        ctaSub: 'કોમેન્ટમાં લખો',
        // Awaaz ke liye
        letters: ['એ', 'બી', 'સી', 'ડી'],
        answerSay: (letter, opt) => `સાચો જવાબ છે ${letter}, ${opt}.`,
        outroSay: 'તમારો જવાબ સાચો હતો? કોમેન્ટમાં જણાવો.',
    };
    const LETTERS = ['A', 'B', 'C', 'D'];
    const ansIdx = it => clamp('ABCD'.indexOf(String(it.answer || 'A').toUpperCase()), 0, 3);

    // ---------- Layout (design coords) ----------
    // Neeche wale hisse (y > 1050) daayein 950 tak — wahan Reels ke like/comment/share button aate hain (ReelSafe.ZONE)
    const PANEL = { x: 70, y: 540, w: 940, h: 350 };      // sawaal
    const TEASER = { x: 110, y: 1285, w: 820, h: 175 };   // hook ke dauraan sawaal ki jhalak (yahi badh kar PANEL banta hai)
    const ROW_X = 80, ROW_W = 870, ROW_H = 112, ROW_Y = [925, 1055, 1185, 1315];
    const CARD = { x: 80, y: 1068, w: 870, h: 364 };      // tathya / "comment karo"
    const EMBLEM = { x: 895, y: 388, r: 104 };            // "?" wala shield → jawab par ✓
    const OPT_GAP = 0.42, OPT_IN = 0.45, HOOK_SILENT = 1.3;

    // =====================================================================
    //  Awaaz ka text + timeline
    // =====================================================================
    /** Awaaz A ke segment: [hook?, sawaal, (એ…, બી…, સી…, ડી…)?] */
    function speechA(it) {
        const segs = [];
        if (str(it.hook)) segs.push(str(it.hook));
        segs.push(str(it.question));
        if (it.readOptions) it.options.forEach((o, i) => segs.push(`${T.letters[i]}, ${str(o)}.`));
        return segs;
    }
    /** Awaaz B ke segment: [jawab, tathya?, outro] */
    function speechB(it) {
        const i = ansIdx(it), segs = [T.answerSay(T.letters[i], str(it.options[i]))];
        if (str(it.reason)) segs.push(str(it.reason));
        segs.push(T.outroSay);
        return segs;
    }

    function timeline(it, voice) {
        const hook = str(it.hook), hasHook = !!hook, q = str(it.question), reason = str(it.reason);
        const A = voice && voice.a ? voice.a : null, B = voice && voice.b ? voice.b : null;
        const tl = { hasHook };

        if (A) {
            const st = A.starts || [0];
            let k = 0;
            // Hook na ho to pehle cover jaisa drishya (bina awaaz), phir sawaal ki awaaz
            tl.voiceAt = hasHook ? 0.25 : HOOK_SILENT - 0.2;
            if (hasHook) { tl.hookEnd = tl.voiceAt + (st[1] ?? A.seconds); k = 1; } else tl.hookEnd = HOOK_SILENT;
            tl.qStart = tl.voiceAt + (st[k] || 0);
            if (it.readOptions && st.length >= k + 5) {
                tl.qEnd = tl.voiceAt + st[k + 1];
                tl.optAt = [1, 2, 3, 4].map(i => tl.voiceAt + st[k + i]);
                tl.optEnd = tl.voiceAt + A.seconds + 0.3;
            } else {
                tl.qEnd = tl.voiceAt + A.seconds + 0.15;
            }
        } else {
            tl.voiceAt = null;
            // Bina awaaz: padhne layak samay (kam se kam ReelSafe.readSec — 0.5 s + 0.3 s har shabd)
            tl.hookEnd = hasHook ? Math.max(1.9, hook.length / 14 + 1.0, RS.readSec(hook)) : HOOK_SILENT;
            tl.qStart = tl.hookEnd;
            tl.qEnd = tl.qStart + Math.max(2.4, q.length / 15 + 1.0, RS.readSec(q));
        }
        if (!tl.optAt) {
            tl.optAt = [0, 1, 2, 3].map(i => tl.qEnd + 0.1 + i * OPT_GAP);
            tl.optEnd = tl.optAt[3] + OPT_IN + 0.25;
        }

        // Sochne ka samay (koi ghadi / countdown nahi) — dekhne wala apna jawab soch le; ganit / tark me zyada
        tl.holdAt = tl.optEnd;
        tl.revAt = tl.holdAt + clamp(parseFloat(it.think) || 4, 1, 12);      // ding + sahi jawab
        tl.expAt = tl.revAt + 1.15;                                          // galat option hatte hain, tathya ka card aata hai

        if (B) {
            const st = B.starts || [0];
            tl.voiceBAt = tl.revAt + 0.55;
            tl.reasonAt = reason ? tl.voiceBAt + (st[1] ?? 1.5) : null;
            tl.reasonEnd = tl.voiceBAt + (st[reason ? 2 : 1] ?? Math.max(0, B.seconds - 2.5));
            tl.outAt = Math.max(tl.expAt + 1.2, tl.reasonEnd);
            tl.end = Math.max(tl.outAt + 2.2, tl.voiceBAt + B.seconds + 0.5);
        } else {
            tl.voiceBAt = null;
            tl.reasonAt = reason ? tl.expAt + 0.55 : null;
            tl.reasonEnd = reason ? tl.reasonAt + Math.max(1.4, reason.length / 16, RS.readSec(reason)) : tl.expAt + 1.2;
            tl.outAt = tl.reasonEnd + (reason ? 0.9 : 0.2);
            tl.end = tl.outAt + 2.8;
        }
        tl.total = tl.end + 0.3;
        return tl;
    }

    /** Sound ke samay (second) — server isi se pop / ding / whoosh jodta hai. */
    function cues(it, tl) {
        return {
            duration: tl.total,
            audioAt: tl.voiceAt, audioBAt: tl.voiceBAt,
            whooshes: [Math.max(0, tl.hookEnd - 0.3), tl.expAt],
            pops: tl.optAt.map(t => t + 0.05),
            ding: tl.revAt,
        };
    }

    // =====================================================================
    //  Quiz ke apne hisse
    // =====================================================================
    /**
     * st = { mode: locked | idle | scan | correct | wrong, k: khulase se second, rev: text kitna khul chuka (0→1) }
     * locked = patti dikhti hai par text abhi band ("• • •") — sawaal padhte waqt neeche khaali na lage.
     */
    function optionRow(ctx, r, i, text, st, t) {
        const cy = r.y + r.h / 2, ok = st.mode === 'correct', locked = st.mode === 'locked', bx = r.x + 66;
        const rev = st.rev ?? 1;
        ctx.save();
        if (st.mode === 'wrong') ctx.globalAlpha *= lerp(1, 0.4, clamp(st.k / 0.3));
        let fill = locked ? 'rgba(255,255,255,0.045)' : 'rgba(255,255,255,0.09)', bd = locked ? 'rgba(255,255,255,0.16)' : 'rgba(255,255,255,0.28)';
        if (st.mode === 'idle' && rev < 1) bd = rgba(C.gold, 1 - rev * 0.7); // text khulte waqt sunehri chamak
        if (st.mode === 'scan') { fill = rgba(C.gold, 0.18); bd = C.gold; }
        if (ok) {
            const g = ctx.createLinearGradient(r.x, 0, r.x + r.w, 0);
            g.addColorStop(0, C.goodDk); g.addColorStop(1, C.good);
            fill = g; bd = '#bbf7d0';
            ctx.shadowColor = 'rgba(34,197,94,0.75)'; ctx.shadowBlur = 30 + 14 * Math.sin(t * 6);
        }
        rr(ctx, r.x, r.y, r.w, r.h, 30); ctx.fillStyle = fill; ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0;
        ctx.strokeStyle = bd; ctx.lineWidth = st.mode === 'scan' || ok || (st.mode === 'idle' && rev < 1) ? 5 : 3; ctx.stroke();
        // Akshar ka shield-badge
        ctx.save();
        if (locked) ctx.globalAlpha *= 0.6;
        P.shieldPath(ctx, bx, cy + 2, 42); ctx.fillStyle = ok ? '#ffffff' : C.gold; ctx.fill();
        ctx.strokeStyle = ok ? '#bbf7d0' : C.ink; ctx.lineWidth = 2; ctx.stroke();
        ctx.fillStyle = ok ? C.goodDk : C.ink; ctx.font = K.font(42); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(LETTERS[i], bx, cy);
        ctx.restore();
        if (locked) {
            ctx.fillStyle = 'rgba(255,255,255,0.28)';
            [0, 1, 2].forEach(q => { ctx.beginPath(); ctx.arc(r.x + 150 + q * 34, cy + 2, 7, 0, Math.PI * 2); ctx.fill(); });
        } else {
            // Text — ek line me fit, na aaye to 2 chhoti line; khulte waqt baayein se daayein
            const maxW = r.w - 128 - (ok || st.mode === 'wrong' ? 110 : 30);
            ctx.save();
            if (rev < 1) { ctx.beginPath(); ctx.rect(r.x + 110, r.y, (maxW + 30) * easeOut(rev), r.h); ctx.clip(); }
            ctx.fillStyle = C.text; ctx.textAlign = 'left';
            K.fitDraw(ctx, str(text), r.x + 128, cy + 2, { maxW, maxH: 92, size: 46, minSize: 28, lineHeight: 1.16 });
            ctx.restore();
        }
        if (ok) P.tickMark(ctx, r.x + r.w - 62, cy, 56, '#ffffff', (st.k - 0.1) / 0.35);
        if (st.mode === 'wrong') P.crossMark(ctx, r.x + r.w - 58, cy, 40, C.bad);
        ctx.restore();
    }

    function levelRow(ctx, level, x, y, a) {
        if (a <= 0.01) return;
        const lv = clamp(parseInt(level, 10) || 2, 1, 3);
        ctx.save();
        ctx.globalAlpha *= a;
        for (let k = 0; k < 3; k++) P.star5(ctx, x - 118 + k * 50, y, 21, k < lv ? C.gold : 'rgba(255,255,255,0.22)');
        ctx.fillStyle = C.sub; ctx.font = K.font(36); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        ctx.fillText(T.levels[lv - 1], x + 30, y + 2);
        ctx.restore();
    }
    const imgOf = it => (it._imgEl && it._imgEl.complete && it._imgEl.naturalWidth > 0 ? it._imgEl : null);

    /** Tathya ka card: 💡 jaankari + (ho to) jawab ki tasveer. */
    function explainContent(ctx, it, r, tl, t, a) {
        if (a <= 0.01) return;
        const reason = str(it.reason), img = imgOf(it), i = ansIdx(it);
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.font = K.font(34); ctx.fillStyle = C.gold; ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        ctx.fillText('💡 ' + (reason ? T.know : T.right), r.x + 42, r.y + 54);
        let tx = r.x + 42, tw = r.w - 84;
        if (img) {
            const ix = r.x + 38, iy = r.y + 92, iw = 280, ih = 240, e = t - tl.expAt;
            ctx.save();
            rr(ctx, ix, iy, iw, ih, 22); ctx.clip();
            const z = 1.06 + 0.1 * clamp(e / 7), s = Math.max(iw / img.naturalWidth, ih / img.naturalHeight) * z;
            ctx.drawImage(img, ix + iw / 2 - img.naturalWidth * s / 2 + Math.sin(e * 0.4) * 8, iy + ih / 2 - img.naturalHeight * s / 2, img.naturalWidth * s, img.naturalHeight * s);
            ctx.restore();
            rr(ctx, ix, iy, iw, ih, 22); ctx.strokeStyle = C.gold; ctx.lineWidth = 5; ctx.stroke();
            tx = ix + iw + 34; tw = r.x + r.w - 42 - tx;
        }
        const L = P.layoutWords(ctx, reason || `${LETTERS[i]}) ${str(it.options[i])}`, tw, 236, img ? 44 : 50, 28, 1.28);
        const cur = tl.reasonAt === null ? L.words.length : P.spokenIndex(L.words, t, tl.reasonAt, tl.reasonEnd);
        P.drawWords(ctx, L, r.x + r.w / 2, r.y + 92 + 120, cur, img ? 'left' : 'center', tx);
        ctx.restore();
    }
    /** Aakhri card: "tamaro javab sacho hato?" ✅ / ❌ + comment ki taraf teer. */
    function ctaContent(ctx, r, e, a) {
        if (a <= 0.01) return;
        const cx = r.x + r.w / 2;
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.fillStyle = C.text; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, T.ctaTitle, r.w - 80, 58, 34);
        ctx.fillText(T.ctaTitle, cx, r.y + 76);
        [[T.ctaYes, C.goodDk, -1], [T.ctaNo, C.bad, 1]]   /* goodDk: safed text saaf padhe (contrast) */.forEach(([label, col, d], i) => {
            const sc = easeBack((e - 0.15 - i * 0.15) / 0.4) * (1 + 0.05 * Math.sin(e * 6 + i * Math.PI));
            if (sc <= 0.01) return;
            ctx.save();
            ctx.translate(cx + d * 200, r.y + 186); ctx.scale(sc, sc);
            rr(ctx, -165, -50, 330, 100, 50); ctx.fillStyle = col; ctx.fill();
            ctx.fillStyle = '#ffffff'; ctx.beginPath(); ctx.arc(-108, 0, 30, 0, Math.PI * 2); ctx.fill();
            if (d < 0) P.tickMark(ctx, -108, 0, 40, col, 1); else P.crossMark(ctx, -108, 0, 34, col);
            ctx.fillStyle = '#ffffff'; ctx.font = K.font(48); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(label, 30, 2);
            ctx.restore();
        });
        ctx.fillStyle = C.gold; ctx.font = K.font(42);
        ctx.fillText(T.ctaSub, cx - 30, r.y + 304);
        const ax = cx - 30 + ctx.measureText(T.ctaSub).width / 2 + 46, ay = r.y + 296 + Math.abs(Math.sin(e * 5)) * 14;
        ctx.strokeStyle = C.gold; ctx.lineWidth = 8; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); ctx.moveTo(ax, ay - 22); ctx.lineTo(ax, ay + 18); ctx.moveTo(ax - 16, ay + 2); ctx.lineTo(ax, ay + 18); ctx.lineTo(ax + 16, ay + 2); ctx.stroke();
        ctx.restore();
    }

    // =====================================================================
    //  Ek frame: t (sec) par poori drawing (ctx pehle se 1080×1920 scale par)
    //  o.still = true → cover: shuruaati animation poori, sab dikhta hua
    // =====================================================================
    function frame(ctx, it, tl, t, o = {}) {
        const still = !!o.still, ai = ansIdx(it), at = still ? 0.6 : t;
        // m: 0 = hook / cover wala drishya, 1 = quiz ka layout
        const m = still ? 0 : easeInOut((t - (tl.hookEnd - 0.3)) / 0.6);

        P.background(ctx, at);
        P.tape(ctx, at);
        P.seriesBadge(ctx);
        P.chip(ctx, `${it.emoji || '🎯'} ${str(it.subject_label)}`, lerp(540, 560, m), lerp(290, 302, m), lerp(1.2, 1, m));
        levelRow(ctx, it.level, 560, 384, m);

        // Hook jaldi halka ho (transition me sawaal ke upar na chadhe); mascot ke peeche sunehri roshni
        const hookA = clamp(1 - m * 1.9);
        if (hookA > 0.01) glowDisc(ctx, 540, 1060, 560, C.gold, 0.16 * hookA);
        P.hookBlock(ctx, str(it.hook) || T.defaultHook, t, hookA, still);
        P.floaters(ctx, '?', at, hookA);

        // Mascot — panel ke peeche se jhaankta hai (panel baad me bante hain)
        const pose = still ? { from: 'wave', to: 'wave', p: 1 }
            : P.poseFrom([[0, 'wave'], [tl.hookEnd - 0.3, 'point'], [tl.optAt[0], 'think'], [tl.revAt, 'salute'], [tl.outAt, 'down']], t);
        P.mascot(ctx, lerp(540, 200, m), lerp(1352, 548, m), lerp(1.3, 0.6, m), pose, at);

        // "?" wala shield → jawab par ✓
        if (m > 0.02) {
            const sc = easeBack(m);
            ctx.save();
            ctx.translate(EMBLEM.x, EMBLEM.y); ctx.scale(sc, sc); ctx.translate(-EMBLEM.x, -EMBLEM.y);
            P.emblem(ctx, EMBLEM.x, EMBLEM.y, EMBLEM.r, { glyph: '?', think: t >= tl.holdAt && t < tl.revAt, done: t >= tl.revAt, k: t - tl.revAt }, t);
            ctx.restore();
        }

        // Sawaal ka panel (hook me chhoti jhalak → poora sawaal)
        const pr = { x: lerp(TEASER.x, PANEL.x, m), y: lerp(TEASER.y, PANEL.y, m), w: lerp(TEASER.w, PANEL.w, m), h: lerp(TEASER.h, PANEL.h, m) };
        P.panel(ctx, pr, T.qLabel);
        if (m < 0.4) {
            ctx.save();
            ctx.globalAlpha = clamp(1 - m * 2.5); ctx.fillStyle = C.text; ctx.textAlign = 'center';
            K.fitDraw(ctx, str(it.question), pr.x + pr.w / 2, pr.y + pr.h / 2 + 10, { maxW: TEASER.w - 90, maxH: TEASER.h - 60, size: 46, minSize: 30, lineHeight: 1.25 });
            ctx.restore();
        }
        if (m > 0.55) {
            const L = P.layoutWords(ctx, it.question, PANEL.w - 100, PANEL.h - 86, 62, 38);
            ctx.save();
            ctx.globalAlpha = clamp((m - 0.55) / 0.4);
            P.drawWords(ctx, L, PANEL.x + PANEL.w / 2, PANEL.y + 52 + (PANEL.h - 86) / 2, P.spokenIndex(L.words, t, tl.qStart, tl.qEnd - 0.25));
            ctx.restore();
        }

        // Options: khaali pattiyan sawaal ke saath hi aa jaati hain, text ek-ek karke khulta hai;
        // sochte waqt baari-baari chamakte hain; jawab par sahi hara
        const barsAt = tl.hookEnd + 0.1;
        (it.options || []).slice(0, 4).forEach((opt, i) => {
            const b0 = barsAt + i * 0.09, at0 = tl.optAt[i];
            if (t < b0) return;
            let x = ROW_X + (1 - easeOut((t - b0) / 0.45)) * (i % 2 ? 320 : -320), y = ROW_Y[i], alpha = clamp((t - b0) / 0.2);
            const rev = clamp((t - at0) / OPT_IN);
            let mode = t < at0 ? 'locked' : 'idle', k = 0;
            if (t >= tl.revAt) { mode = i === ai ? 'correct' : 'wrong'; k = t - tl.revAt; }
            else if (t >= tl.holdAt && Math.floor((t - tl.holdAt) / 0.42) % 4 === i) mode = 'scan';
            if (t >= tl.expAt) {
                const e = t - tl.expAt;
                if (i === ai) y = lerp(ROW_Y[i], ROW_Y[0], easeInOut((e - 0.1) / 0.5));
                else { const q = easeIn(e / 0.4); if (q >= 1) return; x += (i % 2 ? 1 : -1) * 1150 * q; alpha *= 1 - q; }
            }
            ctx.save();
            ctx.globalAlpha *= alpha;
            // Uchhaal: sahi jawab par bada, text khulte waqt halka
            const pop = mode === 'correct' ? 1 + 0.06 * Math.sin(clamp(k / 0.5) * Math.PI)
                : (mode === 'idle' && rev < 1 ? 1 + 0.035 * Math.sin(rev * Math.PI) : 1);
            if (pop !== 1) { ctx.translate(540, y + ROW_H / 2); ctx.scale(pop, pop); ctx.translate(-540, -(y + ROW_H / 2)); }
            optionRow(ctx, { x, y, w: ROW_W, h: ROW_H }, i, opt, { mode, k, rev }, t);
            ctx.restore();
        });

        // Neeche ki line: "dhyan se padho" → "vicharo… javab comment ma lakho" + uchhalte bindu (ghadi nahi)
        if (t >= barsAt && t < tl.revAt) {
            const think = t >= tl.holdAt;
            ctx.save();
            ctx.globalAlpha = clamp((t - barsAt) / 0.4);
            ctx.fillStyle = think ? C.gold : C.sub; ctx.font = K.font(38); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(think ? T.think : T.read, 540, 1470);
            if (think) {
                [-1, 0, 1].forEach(d => {
                    const up = Math.max(0, Math.sin((t - tl.holdAt) * 5 - (d + 1) * 0.7));
                    ctx.beginPath(); ctx.arc(540 + d * 34, 1522 - up * 12, 8, 0, Math.PI * 2); ctx.fill();
                });
            }
            ctx.restore();
        }

        // Khulasa: chamak + rangeen kagaz aur sitare
        if (t >= tl.revAt) {
            const k = t - tl.revAt;
            P.confetti(ctx, 540, ROW_Y[ai] + ROW_H / 2, k);
            if (k < 0.3) { ctx.fillStyle = `rgba(255,255,255,${0.42 * (1 - k / 0.3)})`; ctx.fillRect(0, 0, W, H); }
        }

        // Tathya ka card → "comment karo"
        if (t >= tl.expAt + 0.2) {
            const e = t - tl.expAt - 0.2, r = { x: CARD.x, y: CARD.y + (1 - easeOut(e / 0.45)) * 90, w: CARD.w, h: CARD.h };
            const cta = clamp((t - tl.outAt) / 0.35);
            ctx.save();
            ctx.globalAlpha *= clamp(e / 0.3);
            P.panel(ctx, r);
            explainContent(ctx, it, r, tl, t, 1 - cta);
            ctaContent(ctx, r, t - tl.outAt, cta);
            ctx.restore();
        }

        P.footNote(ctx);
        // ✨ Bade badlaav par transition (har sawaal ka apna — ReelFx.pick)
        if (!still) window.ReelFx?.at(ctx, t, [tl.hookEnd, tl.outAt], window.ReelFx.pick(str(it.question)), { color: C.gold });
    }

    // ---------- Cover (thumbnail) = hook wala drishya, sab kuch apni jagah ----------
    function drawCoverAt(canvas, it) {
        const ctx = canvas.getContext('2d');
        window.ReelEncoder.prep(ctx, canvas);
        frame(ctx, it, timeline(it, null), 0.6, { still: true });
    }
    function coverDataUrl(it) {
        const c = document.createElement('canvas'); c.width = 1080; c.height = 1920;
        drawCoverAt(c, it);
        return c.toDataURL('image/jpeg', 0.9);
    }

    return { T, speechA, speechB, timeline, cues, frame, drawCoverAt, coverDataUrl };
})();
</script>
