{{--
    📋 Jaankari (details) video engine — "Gujarat Constable Special 2026". Ek video = ek vishay ke 3-6 mudde:
        cover (bada sheershak) → mudde ek-ek karke khulte hain (number, naam, mukhya ank + awaaz ki line shabd-dar-shabd)
        → saare mudde ek saath (save karne layak) + "sawaal comment me poochho"
    Design: PoliceTheme (_police_theme) — wahi ek design, ek rang jo quiz me hai.

    g = { title, subtitle, intro, points: [{ name, value, num, line }], outro, question, source, tips,
          emoji, layout: 'chart' (marks ki bar) | 'list', deco: 'run' (neeche daudta khiladi) | 'none' }
    timeline(g, voice) → har cheez kab hoti hai (second). voice = { seconds, starts } — EK awaaz: [intro, mudde…, outro] — ya null.
    cues(g, tl) → server ke liye sound ke samay (whoosh / pop / ding).
    Zaroorat: CanvasKit, PoliceTheme aur ReelEncoder pehle load hon.
--}}
<script>
window.GuideEngine = (function () {
    const K = window.CanvasKit, P = window.PoliceTheme, RS = window.ReelSafe;
    const { W, H, C, clamp, lerp, easeOut, easeInOut, easeBack, str, rgba, glowDisc, rr } = P;

    // ---------- Text (Gujarati) ----------
    const T = {
        label: 'માહિતી',
        chip: 'ભરતીની માહિતી',
        chipTips: 'તૈયારીની ટિપ્સ',
        cta: 'તમારો સવાલ કોમેન્ટમાં પૂછો',
        save: 'સેવ કરો · મિત્રોને મોકલો',
        tape: 'પોલીસ ભરતી માહિતી   ★   લોકરક્ષક ૨૦૨૬   ★   ',
    };

    // ---------- Layout (design coords) ----------
    const HEAD = { x: 70, y: 540, w: 940, h: 200 };       // sheershak (ant me "comment karo")
    // Neeche wale hisse (y > 1050) daayein 950 tak aur 1480 se upar — Reels ke button / caption (ReelSafe.ZONE)
    const TEASER = { x: 110, y: 1285, w: 820, h: 175 };   // cover par intro ki jhalak (yahi badh kar HEAD banta hai)
    const EMBLEM = { x: 895, y: 388, r: 104 };            // ★ → mudde ka number → ant me ✓
    const ROW_X = 80, ROW_W = 870, GAP = 12, ROWS_TOP = 772;
    const ROWS_BOTTOM = 1470, RUN_BOTTOM = 1366;          // 'run' me neeche daud ki patti ki jagah
    const LANE = { x: 80, y: 1400, w: 870, h: 68 };
    const COVER_SILENT = 1.9, OPEN_IN = 0.45;
    const LEAD = 0.9;                                     // pehle mudde se itna pehle cover → layout ka badlaav shuru

    // =====================================================================
    //  Awaaz ka text + timeline
    // =====================================================================
    /** [kya, text] — kya = 'intro' | mudde ka index | 'outro'. Khaali hisse nahi. */
    function parts(g) {
        const out = [];
        if (str(g.intro)) out.push(['intro', str(g.intro)]);
        (g.points || []).forEach((p, i) => out.push([i, str(p.line) || `${str(p.name)} ${str(p.value)}`.trim()]));
        if (str(g.outro)) out.push(['outro', str(g.outro)]);
        return out;
    }
    /** Awaaz ke segment (ek hi TTS call): [intro?, mudda 1, mudda 2, …, outro?] */
    const speech = g => parts(g).map(p => p[1]);

    function timeline(g, voice) {
        const pts = g.points || [], n = pts.length, ps = parts(g);
        const hasIntro = ps.length > 0 && ps[0][0] === 'intro', hasOutro = ps.length > 0 && ps[ps.length - 1][0] === 'outro';
        const tl = { n, pointAt: [], voiceAt: null };

        if (voice) {
            let st = voice.starts || [];
            if (st.length !== ps.length) {       // (hona nahi chahiye) — akshar ke anupaat me baant do
                const w = ps.map(p => p[1].length + 8), sum = w.reduce((a, b) => a + b, 0);
                let acc = 0;
                st = w.map(x => { const s = voice.seconds * acc / sum; acc += x; return s; });
            }
            const k0 = hasIntro ? 1 : 0;
            tl.voiceAt = hasIntro ? 0.3 : COVER_SILENT;      // intro na ho to pehle cover (bina awaaz)
            tl.pointAt = pts.map((p, i) => tl.voiceAt + st[k0 + i]);
            tl.coverEnd = tl.pointAt[0];
            tl.outAt = hasOutro ? tl.voiceAt + st[k0 + n] : tl.voiceAt + voice.seconds + 0.25;
            tl.end = Math.max(tl.outAt + 3.0, tl.voiceAt + voice.seconds + 0.6);
        } else {
            // Bina awaaz: padhne layak samay
            tl.coverEnd = Math.max(2.2, str(g.intro).length / 14 + 1.0, RS.readSec(g.intro));
            let t = tl.coverEnd;
            pts.forEach(p => { tl.pointAt.push(t); t += Math.max(2.8, str(p.line).length / 13 + 1.0, RS.readSec(p.line) + 0.6); });   // +0.6: patti khulne ka samay
            tl.outAt = t;
            tl.end = tl.outAt + 3.4;
        }
        tl.pointEnd = pts.map((p, i) => (i + 1 < n ? tl.pointAt[i + 1] : tl.outAt));
        tl.total = tl.end + 0.3;
        return tl;
    }

    /** Sound ke samay (second) — server isi se whoosh / pop / ding jodta hai. */
    function cues(g, tl) {
        return {
            duration: tl.total,
            audioAt: tl.voiceAt,
            whooshes: [Math.max(0, tl.coverEnd - LEAD)],
            pops: tl.pointAt.map(t => t + 0.05),
            ding: tl.outAt,
        };
    }

    // =====================================================================
    //  Mudde ki pattiyan
    // =====================================================================
    /**
     * t par har patti ki jagah. Jo mudda bola ja raha hai uski patti khuli (badi — neeche awaaz ki line),
     * baaki band (naam + ank); ant me sab barabar. → [{ x, y, w, h, a: kitni khuli, band: upari hisse ki oonchai, full }]
     */
    function rowLayout(g, tl, t) {
        const n = tl.n, avail = (g.deco === 'run' ? RUN_BOTTOM : ROWS_BOTTOM) - ROWS_TOP - GAP * (n - 1);
        const hc = clamp((avail - 270) / Math.max(1, n - 1), 58, 100);      // band patti
        const ha = clamp(avail - hc * (n - 1), 210, 340);                    // khuli patti
        const hs = Math.min(132, avail / n);                                 // ant me
        const s = easeInOut((t - tl.outAt) / 0.5);
        let y = ROWS_TOP;
        return tl.pointAt.map((at, i) => {
            const a = easeInOut((t - at) / 0.4) * (1 - easeInOut((t - tl.pointEnd[i]) / 0.4));
            const band = lerp(hc, hs, s), h = band + (ha - hc) * a * (1 - s);
            const r = { x: ROW_X, y, w: ROW_W, h, a, band, full: ha };
            y += h + GAP;
            return r;
        });
    }

    /**
     * Ek mudda. st = { mode: locked | open | done, a: kitni khuli (0→1), band, full, rev: naam kitna khul chuka (0→1),
     *                  k: khulne se second, share: marks ka anupaat (chart; 0 = bar nahi), speak: [shuru, ant] }
     * locked = patti dikhti hai par text band ("• • •") — taaki pata rahe kitne mudde aane wale hain.
     */
    function pointRow(ctx, r, i, p, st, t) {
        const locked = st.mode === 'locked', open = st.a, band = st.band, cy = r.y + band / 2, bx = r.x + 62;
        const fs = clamp(band * 0.5, 30, 54), value = str(p.value), nameX = r.x + 118, right = r.x + r.w - 34;
        let vw = 0;
        if (value) { K.fitOneLine(ctx, value, 420, fs * 1.06, 24); vw = ctx.measureText(value).width; }
        const valueFont = ctx.font;
        ctx.save();
        if (open > 0.01) { ctx.shadowColor = rgba(C.gold, 0.5 * open); ctx.shadowBlur = 28 * open; }
        rr(ctx, r.x, r.y, r.w, r.h, 28);
        ctx.fillStyle = locked ? 'rgba(255,255,255,0.045)' : 'rgba(255,255,255,0.09)'; ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0;
        if (open > 0.01) { rr(ctx, r.x, r.y, r.w, r.h, 28); ctx.fillStyle = `rgba(6,14,38,${0.78 * open})`; ctx.fill(); }   // khuli patti gehri — text saaf padhe

        // Chart: marks ki bar (patti ke upari hisse me, baayein se badhti hai)
        if (st.share > 0 && !locked) {
            const w = (r.w - vw - 34 - 26) * st.share * easeOut(st.k / 0.7);
            ctx.save();
            rr(ctx, r.x, r.y, r.w, r.h, 28); ctx.clip();
            const gr = ctx.createLinearGradient(r.x, 0, r.x + Math.max(1, w), 0);
            gr.addColorStop(0, rgba(C.gold, 0.1)); gr.addColorStop(1, rgba(C.gold, 0.36));
            ctx.fillStyle = gr; ctx.fillRect(r.x, r.y, w, band);
            ctx.fillStyle = C.gold; ctx.fillRect(r.x + w - 5, r.y, 5, band);
            ctx.restore();
        }
        rr(ctx, r.x, r.y, r.w, r.h, 28);
        ctx.strokeStyle = locked ? 'rgba(255,255,255,0.16)' : (open > 0.01 ? rgba(C.gold, 0.3 + 0.7 * open) : 'rgba(255,255,255,0.28)');
        ctx.lineWidth = 3 + 2 * open; ctx.stroke();

        // Number ka shield
        const ss = clamp(band * 0.36, 22, 42);
        ctx.save();
        if (locked) ctx.globalAlpha *= 0.6;
        P.shieldPath(ctx, bx, cy + 2, ss); ctx.fillStyle = C.gold; ctx.fill();
        ctx.strokeStyle = C.ink; ctx.lineWidth = 2; ctx.stroke();
        ctx.fillStyle = C.ink; ctx.font = K.font(ss); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(String(i + 1), bx, cy);
        ctx.restore();

        if (locked) {
            ctx.fillStyle = 'rgba(255,255,255,0.28)';
            [0, 1, 2].forEach(q => { ctx.beginPath(); ctx.arc(r.x + 146 + q * 34, cy + 2, 7, 0, Math.PI * 2); ctx.fill(); });
            ctx.restore();
            return;
        }

        // Naam (baayein) + mukhya ank (daayein, sunehra) — khulte waqt baayein se daayein
        ctx.save();
        if (st.rev < 1) { ctx.beginPath(); ctx.rect(r.x + 100, r.y, (r.w - 100) * easeOut(st.rev), band); ctx.clip(); }
        ctx.textBaseline = 'middle';
        if (value) {
            ctx.font = valueFont; ctx.fillStyle = C.gold; ctx.textAlign = 'right';
            ctx.fillText(value, right, cy + 2);
        }
        ctx.fillStyle = C.text; ctx.textAlign = 'left';
        K.fitDraw(ctx, str(p.name), nameX, cy + 2, { maxW: right - nameX - (vw ? vw + 28 : 0), maxH: Math.min(band - 10, fs * 2.3), size: fs, minSize: 24, lineHeight: 1.14 });
        ctx.restore();

        // Khuli patti: awaaz ki line, shabd-dar-shabd (bina awaaz dekhne wale bhi padh saken)
        if (open > 0.02 && r.h - band > 30) {
            const top = r.y + band, hh = st.full - band;
            ctx.save();
            rr(ctx, r.x, r.y, r.w, r.h, 28); ctx.clip();
            ctx.globalAlpha *= clamp((open - 0.35) / 0.5);
            ctx.strokeStyle = rgba(C.gold, 0.4); ctx.lineWidth = 2;
            ctx.beginPath(); ctx.moveTo(r.x + 40, top); ctx.lineTo(r.x + r.w - 40, top); ctx.stroke();
            const L = P.layoutWords(ctx, str(p.line), r.w - 90, hh - 26, 44, 26, 1.26);
            P.drawWords(ctx, L, r.x + r.w / 2, top + hh / 2 - 2, P.spokenIndex(L.words, t, st.speak[0], st.speak[1]));
            ctx.restore();
        }
        ctx.restore();
    }

    // =====================================================================
    //  🏃 Daud ki patti (daud wale vishay): khiladi shuru se "finish" tak — video jitni aage, khiladi utna aage
    // =====================================================================
    function finishFlag(ctx, x, y, t) {
        ctx.save();
        ctx.strokeStyle = '#e5e7eb'; ctx.lineWidth = 6; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x, y - 122); ctx.stroke();
        const sq = 13, sway = Math.sin(t * 4) * 3;
        for (let cx = 0; cx < 4; cx++) for (let ry = 0; ry < 3; ry++) {
            ctx.fillStyle = (cx + ry) % 2 ? C.ink : '#ffffff';
            ctx.fillRect(x + 3 + cx * sq, y - 120 + ry * sq + sway * (cx / 3), sq, sq);
        }
        ctx.restore();
    }
    function runTrack(ctx, tl, t, a) {
        if (a <= 0.01) return;
        const r = LANE, cy = r.y + r.h / 2, done = t >= tl.outAt;
        const prog = clamp((t - tl.coverEnd) / Math.max(1, tl.outAt - tl.coverEnd));
        ctx.save();
        ctx.globalAlpha *= a;
        rr(ctx, r.x, r.y, r.w, r.h, 20); ctx.fillStyle = rgba(C.khaki, 0.22); ctx.fill();
        ctx.strokeStyle = rgba(C.gold, 0.75); ctx.lineWidth = 3; ctx.stroke();
        ctx.save();
        ctx.beginPath(); ctx.rect(r.x + 10, r.y, r.w - 20, r.h); ctx.clip();
        ctx.strokeStyle = 'rgba(255,255,255,0.5)'; ctx.lineWidth = 4; ctx.setLineDash([28, 22]); ctx.lineDashOffset = done ? 0 : t * 110;
        ctx.beginPath(); ctx.moveTo(r.x, cy); ctx.lineTo(r.x + r.w, cy); ctx.stroke();
        ctx.restore();
        // Tay ho chuka rasta sunehra
        const x0 = r.x + 56, x1 = r.x + r.w - 104, x = lerp(x0, x1, prog);
        ctx.strokeStyle = rgba(C.gold, 0.85); ctx.lineWidth = 6; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(x0 - 30, r.y + r.h - 12); ctx.lineTo(x, r.y + r.h - 12); ctx.stroke();
        finishFlag(ctx, r.x + r.w - 76, r.y + r.h - 6, t);
        P.runner(ctx, x, r.y + r.h - 8, 0.86, t, done);
        ctx.restore();
    }

    // =====================================================================
    //  Upar "strot" ki line(ein) + ant ka "comment karo"
    // =====================================================================
    function sourceLines(ctx, g, a) {
        const lines = str(g.source).split('\n').map(s => s.trim()).filter(Boolean).slice(0, 2);
        if (a <= 0.01 || !lines.length) return;
        ctx.save();
        ctx.globalAlpha *= a; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        lines.forEach((ln, i) => {
            ctx.fillStyle = i ? C.gold : C.sub;
            K.fitOneLine(ctx, ln, 380, i ? 34 : 30, 18, i ? 'bold' : 'normal');
            ctx.fillText(ln, 540, (lines.length > 1 ? 392 : 412) + i * 46);
        });
        ctx.restore();
    }
    function headCta(ctx, g, e, a) {
        if (a <= 0.01) return;
        const cx = HEAD.x + HEAD.w / 2, q = str(g.question) || T.cta;
        ctx.save();
        ctx.globalAlpha *= a;
        ctx.fillStyle = C.text; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, q, HEAD.w - 220, 58, 32);
        const tw = ctx.measureText(q).width;
        ctx.fillText(q, cx - 34, HEAD.y + 86);
        const ax = cx - 34 + tw / 2 + 52, ay = HEAD.y + 80 + Math.abs(Math.sin(e * 5)) * 14;
        ctx.strokeStyle = C.gold; ctx.lineWidth = 8; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        ctx.beginPath(); ctx.moveTo(ax, ay - 22); ctx.lineTo(ax, ay + 18); ctx.moveTo(ax - 16, ay + 2); ctx.lineTo(ax, ay + 18); ctx.lineTo(ax + 16, ay + 2); ctx.stroke();
        ctx.fillStyle = C.gold;
        K.fitOneLine(ctx, T.save, HEAD.w - 160, 38, 26);
        ctx.fillText(T.save, cx, HEAD.y + 156);
        ctx.restore();
    }

    // =====================================================================
    //  Ek frame: t (sec) par poori drawing (ctx pehle se 1080×1920 scale par)
    //  o.still = true → cover (thumbnail)
    // =====================================================================
    function frame(ctx, g, tl, t, o = {}) {
        const still = !!o.still, at = still ? 0.6 : t, n = tl.n, pts = (g.points || []).slice(0, n);
        // m: 0 = cover wala drishya, 1 = muddon ka layout (pehla mudda bolne se pehle jam jaata hai)
        const m = still ? 0 : easeInOut((t - (tl.coverEnd - LEAD)) / 0.6);
        const out = !still && t >= tl.outAt, ko = t - tl.outAt;
        let cur = -1;
        tl.pointAt.forEach((s, i) => { if (t >= s) cur = i; });

        P.background(ctx, at);
        P.tape(ctx, at, T.tape);
        P.seriesBadge(ctx);
        P.chip(ctx, `${g.emoji || '📋'} ${g.tips ? T.chipTips : T.chip}`, lerp(540, 560, m), lerp(290, 302, m), lerp(1.2, 1, m));
        sourceLines(ctx, g, m);

        const coverA = clamp(1 - m * 1.9);
        if (coverA > 0.01) glowDisc(ctx, 540, 1060, 560, C.gold, 0.16 * coverA);
        P.hookBlock(ctx, str(g.title), t, coverA, still);
        P.floaters(ctx, '★', at, coverA);

        // Mascot — har naye mudde par haath badalta hai, ant me salaami
        const seq = [[0, 'wave'], [tl.coverEnd - LEAD, 'point']];
        tl.pointAt.forEach((s, i) => { if (i > 0) seq.push([s, i % 2 ? 'down' : 'point']); });
        seq.push([tl.outAt, 'salute']);
        P.mascot(ctx, lerp(540, 200, m), lerp(1352, 548, m), lerp(1.3, 0.6, m), still ? { from: 'wave', to: 'wave', p: 1 } : P.poseFrom(seq, t), at);

        // Shield: ★ → chal rahe mudde ka number → ant me ✓
        if (m > 0.02) {
            const sc = easeBack(m);
            ctx.save();
            ctx.translate(EMBLEM.x, EMBLEM.y); ctx.scale(sc, sc); ctx.translate(-EMBLEM.x, -EMBLEM.y);
            P.emblem(ctx, EMBLEM.x, EMBLEM.y, EMBLEM.r, { glyph: cur < 0 ? '★' : String(cur + 1), think: false, done: out, k: ko }, t);
            ctx.restore();
        }

        // Sheershak ka panel (cover me intro ki jhalak → sheershak → ant me "comment karo")
        const pr = { x: lerp(TEASER.x, HEAD.x, m), y: lerp(TEASER.y, HEAD.y, m), w: lerp(TEASER.w, HEAD.w, m), h: lerp(TEASER.h, HEAD.h, m) };
        P.panel(ctx, pr, T.label);
        if (m < 0.4) {
            ctx.save();
            ctx.globalAlpha = clamp(1 - m * 2.5);
            if (still) {
                ctx.fillStyle = C.gold; ctx.textAlign = 'center';
                K.fitDraw(ctx, str(g.subtitle) || str(g.intro), pr.x + pr.w / 2, pr.y + pr.h / 2 + 10, { maxW: TEASER.w - 90, maxH: TEASER.h - 60, size: 58, minSize: 30, lineHeight: 1.2 });
            } else {
                const L = P.layoutWords(ctx, str(g.intro) || str(g.subtitle), TEASER.w - 90, TEASER.h - 56, 48, 28, 1.25), v0 = tl.voiceAt ?? 0.3;
                P.drawWords(ctx, L, pr.x + pr.w / 2, pr.y + pr.h / 2 + 10, P.spokenIndex(L.words, t, v0, Math.max(v0 + 0.8, tl.coverEnd - LEAD - 0.25)));
            }
            ctx.restore();
        }
        if (m > 0.55) {
            const a = clamp((m - 0.55) / 0.4), cta = clamp(ko / 0.35), sub = str(g.subtitle);
            ctx.save();
            ctx.globalAlpha = a * (1 - cta);
            ctx.fillStyle = C.text; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            K.fitDraw(ctx, str(g.title), 540, pr.y + (sub ? 86 : 108), { maxW: HEAD.w - 100, maxH: sub ? 100 : 136, size: 62, minSize: 34, lineHeight: 1.16 });
            if (sub) {
                ctx.fillStyle = C.gold;
                K.fitOneLine(ctx, sub, HEAD.w - 120, 40, 24);
                ctx.fillText(sub, 540, pr.y + 160);
            }
            ctx.restore();
            ctx.save();
            headCta(ctx, g, ko, a * cta);
            ctx.restore();
        }

        // Mudde: band pattiyan pehle aa jaati hain, phir ek-ek karke khulti hain
        const barsAt = tl.coverEnd - 0.4;
        if (!still && t >= barsAt) {
            const rows = rowLayout(g, tl, t), maxNum = Math.max(1, ...pts.map(p => parseFloat(p.num) || 0));
            pts.forEach((p, i) => {
                const b0 = barsAt + i * 0.07, at0 = tl.pointAt[i], r = rows[i];
                if (t < b0) return;
                const rev = clamp((t - at0) / OPEN_IN), mode = t < at0 ? 'locked' : (t < tl.pointEnd[i] ? 'open' : 'done');
                ctx.save();
                ctx.globalAlpha *= clamp((t - b0) / 0.2);
                const pop = mode !== 'locked' && rev < 1 ? 1 + 0.03 * Math.sin(rev * Math.PI) : 1;
                if (pop !== 1) { const cy = r.y + r.h / 2; ctx.translate(540, cy); ctx.scale(pop, pop); ctx.translate(-540, -cy); }
                pointRow(ctx, { ...r, x: r.x + (1 - easeOut((t - b0) / 0.45)) * (i % 2 ? 320 : -320) }, i, p, {
                    mode, a: r.a, band: r.band, full: r.full, rev, k: t - at0,
                    share: g.layout === 'chart' ? (parseFloat(p.num) || 0) / maxNum : 0,
                    speak: [at0 + 0.05, tl.pointEnd[i] - 0.3],
                }, t);
                ctx.restore();
            });
        }

        if (g.deco === 'run') runTrack(ctx, tl, t, m);

        // Ant: rangeen kagaz + halki chamak
        if (out) {
            P.confetti(ctx, EMBLEM.x, EMBLEM.y, ko);
            if (ko < 0.3) { ctx.fillStyle = `rgba(255,255,255,${0.3 * (1 - ko / 0.3)})`; ctx.fillRect(0, 0, W, H); }
        }

        P.footNote(ctx);
        // ✨ Cover → mudde, aur mudde → "comment karo" par transition (har vishay ka apna — ReelFx.pick)
        if (!o.still) window.ReelFx?.at(ctx, t, [tl.coverEnd - LEAD + 0.3, tl.outAt], window.ReelFx.pick(str(g.title)), { color: C.gold });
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

    return { T, speech, timeline, cues, frame, drawCoverAt, coverDataUrl };
})();
</script>
