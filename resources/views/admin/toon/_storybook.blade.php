{{--
    📖 Storybook Animation (it.style = 'storybook') — @granthvani inspired 2D Indian storybook reel:
    - Cohesive 2D folk storybook paintings with smooth Ken Burns camera motion + 0.55s cross-dissolve
    - Ambient floating leaves / fireflies / embers / blossoms + subtle paper-grain vignette
    - Minimal viral layout: chhota header + upar ke teesre hisse me safed/sunehre caption (beech ki tasveer khuli)

    `shared` = Storybook UI kit — 🎭 2D Cutout Storybook (_cutout_storybook) bhi yahi istemal karta hai, dono ek jaise dikhte hain.
    Saara text ReelSafe.ZONE ke andar (upar 160 · neeche 1480 · y ≥ 1050 par daayein 950) — warna Reels ke
    naam / caption / button ke neeche chhup jaata hai:
        header 192 · caption 326 · card (seekh / upay) 470 se neeche · us ke neeche 💬 Comment / ↗ Share ke button (outro)
        · neeche ki patti 1412 · soochna 1464
    Kahin bhi `ctx.globalAlpha = x` seedha nahi — hamesha `*=` (cover → video ka fade isi par tika hai).
--}}
<script>
window.ToonStorybookFactory = function (h) {
    const { K, W, H, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, theme,
            GOLD, imgReady, background, subtitles, L } = h;
    const TAU = Math.PI * 2;
    const Z = (window.ReelSafe && window.ReelSafe.ZONE) || { top: 160, bottom: 1480, left: 50, right: 1030, lowFrom: 1050, rightLow: 950 };
    const UI = { headY: 192, capY: 326, cardTop: 470, cardY: 650, lowY: 1412, noteY: 1464, lowMaxW: 2 * (Z.rightLow - 540) - 20 };
    const WORD = {
        upay:  { hindi: '✨ उपाय', gujarati: '✨ ઉપાય' },
        moral: { hindi: '🙏 सीख', gujarati: '🙏 શીખ' },
    };
    const word = (k, lang) => WORD[k][lang] || WORD[k].hindi;
    // 💬 / ↗ Ant ke button (it.cta === false ho to nahi bante — page par "Comment / Share button" ka checkbox)
    const CTA = { hindi: ['कमेंट करें', 'शेयर करें'], gujarati: ['કમેન્ટ કરો', 'શેર કરો'] };
    const CTA_H = 112, CTA_GAP = 18;     // button ki patti ki oonchai + card se doori
    const PARTICLES = Array.from({ length: 24 }, (_, i) => ({
        x: ((i * 211 + 37) % 1000) / 1000,
        y: ((i * 359 + 83) % 1000) / 1000,
        s: 0.7 + (i % 4) * 0.25,
        sp: 22 + (i % 5) * 10,
        ph: i * 1.1,
    }));

    // Subtle paper grain pattern cached once for storybook texture feel
    let grainPattern = null;
    function getGrain(ctx) {
        if (grainPattern) return grainPattern;
        const c = document.createElement('canvas');
        c.width = 120; c.height = 120;
        const g = c.getContext('2d');
        const id = g.createImageData(120, 120);
        for (let i = 0; i < id.data.length; i += 4) {
            const v = 115 + (((i * 29) % 37) - 18);
            id.data[i] = v; id.data[i + 1] = v; id.data[i + 2] = v - 6; id.data[i + 3] = 15;
        }
        g.putImageData(id, 0, 0);
        grainPattern = ctx.createPattern(c, 'repeat');
        return grainPattern;
    }

    function drawCamImage(ctx, img, camera, local, dur, alpha = 1) {
        if (!imgReady(img) || alpha <= 0.01) return false;
        const p = easeInOut(clamp(local / Math.max(1.8, dur)));
        let scale = 1.03, dx = 0, dy = 0;
        if (camera === 'zoom_out') {
            scale = lerp(1.16, 1.02, p);
            dy = lerp(-12, 8, p);
        } else if (camera === 'pan_left') {
            scale = 1.12;
            dx = lerp(38, -38, p);
        } else if (camera === 'pan_right') {
            scale = 1.12;
            dx = lerp(-38, 38, p);
        } else {
            scale = lerp(1.02, 1.16, p);
            dy = lerp(8, -14, p);
        }

        const base = Math.max(W / img.naturalWidth, H / img.naturalHeight);
        const dw = img.naturalWidth * base * scale;
        const dh = img.naturalHeight * base * scale;
        ctx.save();
        ctx.globalAlpha *= clamp(alpha);
        ctx.translate(W / 2 + dx, H / 2 + dy);
        ctx.drawImage(img, -dw / 2, -dh / 2, dw, dh);
        ctx.restore();
        return true;
    }

    /** Udte patte / chingaari / jugnu / pankhudi. Bahar ka alpha (cover fade) bana rehta hai. */
    function drawAmbient(ctx, mode, t, accent) {
        const base = ctx.globalAlpha;
        ctx.save();
        PARTICLES.forEach((p, idx) => {
            if (mode === 'embers') {
                const py = ((p.y * H - t * p.sp * 1.4) % H + H) % H;
                const px = p.x * W + Math.sin(t + p.ph) * 24;
                ctx.globalAlpha = base * (0.25 + 0.4 * (0.5 + 0.5 * Math.sin(t * 2.4 + p.ph)));
                ctx.fillStyle = accent || '#ffc75f';
                ctx.beginPath(); ctx.arc(px, py, 2.2 * p.s, 0, TAU); ctx.fill();
            } else if (mode === 'fireflies') {
                const px = p.x * W + Math.sin(t * 0.7 + p.ph) * 45;
                const py = H * 0.35 + p.y * H * 0.55 + Math.cos(t * 0.6 + p.ph) * 28;
                const glow = 0.2 + 0.65 * Math.max(0, Math.sin(t * 2.2 + p.ph));
                ctx.globalAlpha = base;
                glowDisc(ctx, px, py, 14 * p.s, '#ffd875', glow * 0.45);
                ctx.globalAlpha = base * glow;
                ctx.fillStyle = '#fff5b8';
                ctx.beginPath(); ctx.arc(px, py, 2.8 * p.s, 0, TAU); ctx.fill();
            } else if (mode === 'petals') {
                const py = ((p.y * H + t * p.sp) % H + H) % H;
                const px = p.x * W + Math.sin(t * 1.1 + p.ph) * 36;
                ctx.save();
                ctx.globalAlpha = base * 0.58;
                ctx.translate(px, py); ctx.rotate(t * 0.9 + p.ph);
                ctx.fillStyle = idx % 2 ? '#ffb480' : '#ffd57e';
                ctx.beginPath(); ctx.ellipse(0, 0, 9 * p.s, 5 * p.s, 0, 0, TAU); ctx.fill();
                ctx.restore();
            } else {
                // Heart-shaped Peepal / banyan leaves drifting gently
                const py = ((p.y * H + t * p.sp * 0.85) % H + H) % H;
                const px = p.x * W + Math.sin(t * 0.8 + p.ph) * 34;
                ctx.save();
                ctx.globalAlpha = base * 0.52;
                ctx.translate(px, py); ctx.rotate(Math.sin(t * 1.2 + p.ph) * 0.55 + 0.2);
                ctx.fillStyle = idx % 3 === 0 ? '#d8c852' : '#7fb858';
                const sz = 10 * p.s;
                ctx.beginPath();
                ctx.moveTo(0, sz * 1.1);
                ctx.quadraticCurveTo(sz * 1.1, 0, 0, -sz * 0.9);
                ctx.quadraticCurveTo(-sz * 1.1, 0, 0, sz * 1.1);
                ctx.fill();
                ctx.restore();
            }
        });
        ctx.restore();
    }

    /**
     * Na hilne wali parat (upar-neeche ka scrim + paper grain + chaho to kinaron ka vignette) — har frame dobara
     * banana mehenga tha (poore canvas par pattern), isliye canvas ke size par ek baar bana kar wahi chipkate hain.
     */
    const staticLayers = new Map();
    function staticLayer(ctx, vignette) {
        const cw = ctx.canvas.width, ch = ctx.canvas.height, id = cw + 'x' + ch + (vignette ? 'v' : '');
        let c = staticLayers.get(id);
        if (!c) {
            c = document.createElement('canvas'); c.width = cw; c.height = ch;
            const g = c.getContext('2d');
            g.scale(cw / W, ch / H);
            if (vignette) {
                const v = g.createRadialGradient(540, 1000, 520, 540, 1000, 1180);
                v.addColorStop(0, 'rgba(0,0,0,0)'); v.addColorStop(1, 'rgba(0,0,0,0.42)');
                g.fillStyle = v; g.fillRect(0, 0, W, H);
            }
            // Upper twilight scrim (header + safed/sunehre caption bina dabbe ke saaf padhe jayein)
            const top = g.createLinearGradient(0, 0, 0, 520);
            top.addColorStop(0, 'rgba(6,12,24,0.84)');
            top.addColorStop(0.62, 'rgba(6,12,24,0.54)');      // caption (≈ 280…400) ke peeche — halki AI tasveer par bhi padha jaye
            top.addColorStop(1, 'rgba(6,12,24,0)');
            g.fillStyle = top; g.fillRect(0, 0, W, 520);
            const bot = g.createLinearGradient(0, 1330, 0, H);
            bot.addColorStop(0, 'rgba(5,9,18,0)');
            bot.addColorStop(0.3, 'rgba(5,9,18,0.5)');
            bot.addColorStop(1, 'rgba(5,9,18,0.9)');
            g.fillStyle = bot; g.fillRect(0, 1330, W, H - 1330);
            // Paper-grain overlay
            const pat = getGrain(g);
            if (pat) { g.fillStyle = pat; g.fillRect(0, 0, W, H); }
            staticLayers.set(id, c);
        }
        ctx.save();
        ctx.setTransform(1, 0, 0, 1, 0, 0);      // 1:1 chipkao (globalAlpha — cover ka fade — bana rehta hai)
        ctx.drawImage(c, 0, 0);
        ctx.restore();
    }

    /** Drishya ke upar ka mahaul: scrim + grain (+ vignette) aur udte patte / jugnu / chingaari / pankhudi. */
    function storybookAtmosphere(ctx, it, ambient, t, { vignette = false } = {}) {
        staticLayer(ctx, vignette);
        drawAmbient(ctx, ambient || 'leaves', t, theme(it).accent);
    }

    function renderStage(ctx, it, img, prevImg, camera, ambient, local, dur, t) {
        const cross = local < 0.55 ? easeInOut(clamp(local / 0.55)) : 1;
        const hasCur = imgReady(img);
        const hasPrev = imgReady(prevImg) && prevImg !== img && cross < 1;
        if (!hasCur && !hasPrev) {
            background(ctx, it, t);
            storybookAtmosphere(ctx, it, ambient, t);
            return;
        }
        ctx.fillStyle = '#060c18';
        ctx.fillRect(0, 0, W, H);
        if (hasPrev) drawCamImage(ctx, prevImg, 'zoom_out', dur, dur, 1);
        if (hasCur) drawCamImage(ctx, img, camera, local, dur, hasPrev ? cross : 1);
        storybookAtmosphere(ctx, it, ambient, t);
    }

    // =====================================================================
    //  UI kit (screen par, ReelSafe.ZONE ke andar)
    // =====================================================================
    /** Upar ka chhota header: sawaal ✦ tag — poori video me jigyasa bani rahe. tagOnly = cover (sawaal wahan bada likha hai). */
    function drawMiniHeader(ctx, it, { tagOnly = false } = {}) {
        const tag = K.str(it.tag).trim();
        const head = tagOnly ? (tag ? '✦ ' + tag + ' ✦' : '') : [K.str(it.question_hook || it.title).trim(), tag].filter(Boolean).join('  ✦  ');
        if (!head) return;
        ctx.save();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, head, W - 240, 30, 20);
        const bw = ctx.measureText(head).width + 56;
        ctx.fillStyle = 'rgba(10,12,24,0.46)';
        ctx.beginPath(); ctx.roundRect(540 - bw / 2, UI.headY - 27, bw, 54, 27); ctx.fill();
        ctx.strokeStyle = rgba(GOLD, 0.45); ctx.lineWidth = 2; ctx.stroke();
        ctx.fillStyle = '#ffe9b0';
        ctx.fillText(head, 540, UI.headY + 1);
        ctx.restore();
    }

    /** K.fit + santulit linein — aakhri line me akela shabd na latke (text ko thoda sankra karke dekhte hain). */
    function fitBalanced(ctx, text, opts) {
        let fit = K.fit(ctx, text, opts);
        const n = fit.lines.length;
        if (n >= 2) {
            for (let w = opts.maxW * 0.94; w > opts.maxW * 0.5; w -= opts.maxW * 0.06) {
                const f2 = K.fit(ctx, text, { ...opts, maxW: w, size: fit.size, minSize: fit.size });
                if (f2.lines.length !== n || f2.lines.some(l => l.endsWith('…'))) break;
                fit = f2;
            }
        }
        ctx.font = K.font(fit.size, opts.weight || 'bold');
        return fit;
    }

    /** Goal kinare wali patti (ek line). Lambi line chhoti hoti hai, button ke column (x > 950) me nahi jaati. */
    function plaque(ctx, text, y, { size = 36, minSize = 22, fg = '#ffe7a3', bg = 'rgba(16,18,30,0.8)', border = rgba(GOLD, 0.75), alpha = 1, scale = 1, maxW = UI.lowMaxW } = {}) {
        const s = K.str(text).trim();
        if (!s || alpha <= 0.01 || scale <= 0.01) return;
        ctx.save();
        ctx.globalAlpha *= clamp(alpha);
        ctx.translate(540, y); ctx.scale(scale, scale);
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        K.fitOneLine(ctx, s, maxW - 76, size, minSize);
        const bw = Math.min(maxW, ctx.measureText(s).width + 76), bh = Math.round(size * 1.75);
        ctx.shadowColor = 'rgba(0,0,0,0.45)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 5;
        ctx.fillStyle = bg;
        ctx.beginPath(); ctx.roundRect(-bw / 2, -bh / 2, bw, bh, bh / 2); ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;   // warna text ki dohri chhaya banti hai
        if (border) { ctx.strokeStyle = border; ctx.lineWidth = 2.5; ctx.stroke(); }
        ctx.fillStyle = fg;
        ctx.fillText(s, 0, 2);
        ctx.restore();
    }

    /** Drishya ka naam — pairon ke neeche, Reels ke caption se upar. */
    function drawLowerBadge(ctx, text, local, dur, accent) {
        const a = Math.min(easeOut((local - 0.25) / 0.35), clamp((dur - local) / 0.3));
        plaque(ctx, text, UI.lowY + (1 - a) * 14, { alpha: a, border: rgba(accent || GOLD, 0.7) });
    }

    // Card kahan khatm hote hain (y) — 🎭 cutout isi se tay karta hai ki neeche kirdaar kitne bade rahein
    const STORY_FIT = { maxW: 860 - 110, maxH: 230, size: 58, minSize: 34, lineHeight: 1.28 };
    function storyCardBottom(ctx, text) {
        ctx.save();
        const fit = fitBalanced(ctx, K.str(text).trim(), STORY_FIT);
        ctx.restore();
        return UI.cardTop + 20 + Math.max(160, fit.lines.length * fit.lh + 92);
    }
    const upayBottom = item => UI.cardTop + 92 + 92 * Math.min(3, (item.points || []).filter(p => K.str(p).trim()).length);

    /** Beech ka card (seekh): label + 1-3 line ka text. */
    function storyCard(ctx, label, text, local, accent) {
        const s = K.str(text).trim();
        const a = easeBack((local - 0.2) / 0.5);
        if (!s || a <= 0.01) return;
        const w = 860, acc = accent || GOLD;
        ctx.save();
        ctx.globalAlpha *= clamp(a);
        const fit = fitBalanced(ctx, s, STORY_FIT);
        const hh = Math.max(160, fit.lines.length * fit.lh + 92), cy = UI.cardTop + 20 + hh / 2;   // upar se tika, jaise upay ka card
        ctx.translate(540, cy); ctx.scale(0.9 + 0.1 * a, 0.9 + 0.1 * a); ctx.translate(-540, -cy);
        ctx.shadowColor = 'rgba(0,0,0,0.5)'; ctx.shadowBlur = 34; ctx.shadowOffsetY = 10;
        ctx.fillStyle = 'rgba(14,16,30,0.84)';
        ctx.beginPath(); ctx.roundRect(540 - w / 2, cy - hh / 2, w, hh, 36); ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
        ctx.strokeStyle = rgba(acc, 0.85); ctx.lineWidth = 3.5; ctx.stroke();
        ctx.fillStyle = '#ffe9a8'; ctx.textAlign = 'center';
        K.drawLines(ctx, fit.lines, 540, cy + 12, fit.lh);
        ctx.restore();
        if (label) plaque(ctx, label, cy - hh / 2, { size: 34, fg: '#22130a', bg: rgba(acc, 0.97), border: 'rgba(255,255,255,0.55)', scale: a, maxW: 440 });
    }

    // ---------- 💬 Comment / ↗ Share (outro ke ant me) ----------
    function iconComment(ctx) {      // baat ka gubbara
        ctx.beginPath(); ctx.roundRect(-17, -15, 34, 25, 8);
        ctx.moveTo(-9, 8); ctx.lineTo(-13, 19); ctx.lineTo(1, 9);
        ctx.fill();
        ctx.fillStyle = 'rgba(0,0,0,0.28)';
        [-8, 0, 8].forEach(dx => { ctx.beginPath(); ctx.arc(dx, -3, 2.6, 0, TAU); ctx.fill(); });
    }
    function iconShare(ctx) {        // kaagaz ka jahaaz (bhejo)
        ctx.beginPath(); ctx.moveTo(-17, -13); ctx.lineTo(19, 0); ctx.lineTo(-17, 13); ctx.lineTo(-10, 0); ctx.closePath(); ctx.fill();
        ctx.strokeStyle = 'rgba(0,0,0,0.28)'; ctx.lineWidth = 3; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(-9, 0); ctx.lineTo(6, 0); ctx.stroke();
    }
    /** Buttons kab aayein: seekh padhne ke baad, par ant se kam se kam ~1.8 s pehle (video awaaz ke baad 0.9 s aur chalti hai). */
    const ctaStart = dur => clamp(dur * 0.42, 1.0, Math.max(1.0, dur - 1.8));
    /** Do button ek-ek karke uchhal kar aate hain aur baari-baari dhadakte hain ("yahan dabao"). top = patti ka upar. */
    function ctaRow(ctx, it, top, local, dur, t) {
        const labels = CTA[it.lang] || CTA.hindi, cy = top + CTA_H / 2, start = ctaStart(dur);
        [[-1, '#3d8bff', iconComment], [1, '#2fae5c', iconShare]].forEach(([side, col, icon], i) => {
            const p = easeBack((local - start - i * 0.24) / 0.42);
            if (p <= 0.01) return;
            const beat = Math.max(0, Math.sin((t - i * 0.75) * 4.2));          // baari-baari
            const bw = 392, bh = 98, sc = p * (1 + 0.05 * beat);
            ctx.save();
            ctx.translate(540 + side * 206, cy); ctx.scale(sc, sc);
            ctx.shadowColor = 'rgba(0,0,0,0.5)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 7;
            ctx.fillStyle = 'rgba(14,16,30,0.9)';
            ctx.beginPath(); ctx.roundRect(-bw / 2, -bh / 2, bw, bh, bh / 2); ctx.fill();
            ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
            ctx.strokeStyle = rgba(col, 0.55 + 0.45 * beat); ctx.lineWidth = 3.5; ctx.stroke();
            // rangeen gola + chinh
            const ix = -bw / 2 + 54;
            glowDisc(ctx, ix, 0, 70, col, 0.35 * beat);
            ctx.fillStyle = col; ctx.beginPath(); ctx.arc(ix, 0, 38, 0, TAU); ctx.fill();
            ctx.save(); ctx.translate(ix, 0); ctx.scale(1.2, 1.2); ctx.fillStyle = '#ffffff'; icon(ctx); ctx.restore();
            ctx.fillStyle = '#fff6dc'; ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
            K.fitOneLine(ctx, labels[i], bw - 136, 46, 28);
            ctx.fillText(labels[i], ix + 52, 2);
            ctx.restore();
        });
    }
    /** Outro ke card: 🙏 seekh + (it.cta !== false) 💬 Comment / ↗ Share ke button us ke neeche. */
    function outroCards(ctx, it, local, dur, t) {
        const moral = K.str(it.moral).trim();
        let bottom = UI.cardTop;
        if (moral) { storyCard(ctx, word('moral', it.lang), moral, local, GOLD); bottom = storyCardBottom(ctx, moral); }
        if (it.cta !== false) ctaRow(ctx, it, bottom + CTA_GAP, local, dur, t);
    }
    /** Outro ke card kahan khatm hote hain (y) — 🎭 cutout isi se kirdaaron ka size tay karta hai. null = koi card nahi. */
    function outroBottom(ctx, it) {
        const moral = K.str(it.moral).trim(), cta = it.cta !== false;
        if (!moral && !cta) return null;
        return (moral ? storyCardBottom(ctx, moral) : UI.cardTop) + (cta ? CTA_GAP + CTA_H + 10 : 0);   // +10: dhadakte button ke neeche thodi hawa
    }

    /** ✨ Upay: 1-3 kadam, har ek hare tick ke saath, ek-ek karke aate hain. */
    function upayCard(ctx, it, item, local) {
        const pts = (item.points || []).map(p => K.str(p).trim()).filter(Boolean).slice(0, 3);
        const a = easeBack((local - 0.2) / 0.5);
        if (!pts.length || a <= 0.01) return false;
        // Upar se tika (caption ke theek neeche) — 3 kadam hon to bhi neeche kirdaaron ke sir ke liye jagah bache
        const w = 860, rowH = 92, hh = 92 + pts.length * rowH, top = UI.cardTop, cy = top + hh / 2, acc = theme(it).accent || GOLD;
        ctx.save();
        ctx.globalAlpha *= clamp(a);
        ctx.translate(540, cy); ctx.scale(0.9 + 0.1 * a, 0.9 + 0.1 * a); ctx.translate(-540, -cy);
        ctx.shadowColor = 'rgba(0,0,0,0.5)'; ctx.shadowBlur = 34; ctx.shadowOffsetY = 10;
        ctx.fillStyle = 'rgba(12,26,22,0.86)';
        ctx.beginPath(); ctx.roundRect(540 - w / 2, top, w, hh, 36); ctx.fill();
        ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
        ctx.strokeStyle = rgba('#8ed973', 0.8); ctx.lineWidth = 3.5; ctx.stroke();
        ctx.restore();
        plaque(ctx, word('upay', it.lang), top, { size: 34, fg: '#22130a', bg: rgba(acc, 0.97), border: 'rgba(255,255,255,0.55)', scale: a, maxW: 440 });
        pts.forEach((p, i) => {
            const q = easeOut((local - 0.5 - i * 0.3) / 0.4);
            if (q <= 0.01) return;
            const y = top + 100 + i * rowH, x0 = 540 - w / 2 + 64;
            ctx.save();
            ctx.globalAlpha *= q;
            ctx.translate((1 - q) * -36, 0);
            ctx.fillStyle = '#3fae5c';
            ctx.beginPath(); ctx.arc(x0, y, 24, 0, TAU); ctx.fill();
            ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 6; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(x0 - 11, y + 1); ctx.lineTo(x0 - 3, y + 9); ctx.lineTo(x0 + 12, y - 8); ctx.stroke();
            ctx.fillStyle = '#fff6dc'; ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
            K.fitOneLine(ctx, p, w - 170, 42, 24);
            ctx.fillText(p, x0 + 44, y + 2);
            ctx.restore();
        });
        return true;
    }

    /** Cover ka bada sunehra title (1-2 line) — grid ke 3:4 crop ke andar (y ≈ 300…510). */
    function coverTitle(ctx, text, cy = 405) {
        const s = K.str(text).trim();
        if (!s) return;
        ctx.save();
        ctx.textAlign = 'center';
        const fit = fitBalanced(ctx, s, { maxW: W - 150, maxH: 250, size: 98, minSize: 52, lineHeight: 1.22 });
        ctx.lineJoin = 'round'; ctx.strokeStyle = 'rgba(20,8,4,0.94)'; ctx.lineWidth = Math.round(fit.size / 5);
        const y0 = cy - ((fit.lines.length - 1) * fit.lh) / 2;
        ctx.textBaseline = 'middle';
        fit.lines.forEach((ln, i) => ctx.strokeText(ln, 540, y0 + i * fit.lh));
        ctx.shadowColor = 'rgba(255,190,80,0.6)'; ctx.shadowBlur = 26;
        ctx.fillStyle = '#ffd870';
        fit.lines.forEach((ln, i) => ctx.fillText(ln, 540, y0 + i * fit.lh));
        ctx.restore();
    }

    function drawNote(ctx, it) {
        const note = (L ? L(it.lang).note : '') || '* धार्मिक मान्यताओं पर आधारित';
        ctx.save();
        ctx.globalAlpha *= 0.66;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillStyle = '#f3e6cf';
        K.fitOneLine(ctx, note, 720, 22, 16, 'normal');
        ctx.fillText(note, 540, UI.noteY);
        ctx.restore();
    }

    /** Har frame ke upar: header + awaaz ke caption (shabd-dar-shabd) + soochna. */
    function overlay(ctx, it, { segText, local, dur, highlights, subs }) {
        drawMiniHeader(ctx, it);
        if (subs && segText) {
            subtitles(ctx, segText, local, dur, highlights || [], { y: UI.capY, box: false });
        }
        drawNote(ctx, it);
    }

    return {
        customLayout: true,
        shared: { UI, word, fitBalanced, storyCardBottom, upayBottom, outroCards, outroBottom, drawAmbient, getGrain, drawMiniHeader, drawLowerBadge, storybookAtmosphere, overlay, plaque, storyCard, upayCard, coverTitle, drawNote },
        bg() {},
        intro(ctx, it, { local, t }) {
            renderStage(ctx, it, it._imgEl, null, 'zoom_in', 'fireflies', local, 5, t);
        },
        overview(ctx, it, { local, dur, t }) {
            const nextImg = (it.items[0] && it.items[0]._imgEl) || it._imgEl;
            renderStage(ctx, it, nextImg, it._imgEl, 'zoom_out', 'leaves', local, dur, t);
            const src = K.str(it.source).trim();
            if (src) drawLowerBadge(ctx, '✦ ' + src + ' ✦', local, dur, theme(it).accent);
        },
        item(ctx, it, { j, local, dur, t }) {
            const item = it.items[j];
            const prevImg = j === 0
                ? (it._imgEl || null)
                : ((it.items[j - 1] && it.items[j - 1]._imgEl) || it._imgEl || null);
            const curImg = item._imgEl || prevImg;
            renderStage(ctx, it, curImg, prevImg, item.camera || 'zoom_in', item.ambient || 'leaves', local, dur, t);

            // Upay = card; baaki drishya = neeche naam (AI ne naam na diya ho to patti nahi — hide_badge)
            if (!(item.type === 'upay' && upayCard(ctx, it, item, local)) && !item.hide_badge) {
                drawLowerBadge(ctx, item.name, local, dur, theme(it).accent);
            }
        },
        outro(ctx, it, { local, dur, t }) {
            const last = it.items[it.items.length - 1] || {};
            const img = last._imgEl || it._imgEl;
            renderStage(ctx, it, img, null, 'zoom_out', 'petals', local, dur, t);
            outroCards(ctx, it, local, dur, t);
            const q = K.str(it.question).trim();
            if (q) plaque(ctx, q + ' 👇', UI.lowY, { size: 36, scale: easeBack((local - 0.7) / 0.4) });
        },
        overlay(ctx, it, o) {
            overlay(ctx, it, o);
        },
        cover(ctx, it) {
            const img = it._imgEl || (it.items[0] && it.items[0]._imgEl);
            renderStage(ctx, it, img, null, 'zoom_in', 'fireflies', 2, 6, 0.8);
            drawMiniHeader(ctx, it, { tagOnly: true });
            coverTitle(ctx, it.question_hook || it.title);
            const hook = K.str(it.hook).trim();
            if (hook) plaque(ctx, hook + ' 👇', UI.lowY, { size: 40, fg: '#fff4d6', border: rgba(GOLD, 0.9) });
            drawNote(ctx, it);
        },
    };
};
</script>
