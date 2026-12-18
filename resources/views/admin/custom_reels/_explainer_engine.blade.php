{{--
    ✨ In-App Viral Explainer Reel Engine (1080×1920 design coords) — window.ExplainerEngine
    Reuses ReelDeities + ReelEncoder for full 2D animated storytelling reels straight in Admin Video Vault.
--}}
<script>
window.ExplainerEngine = (function () {
    const W = 1080, H = 1920, TAU = Math.PI * 2, LEAD = 0.9;
    const FONT = '"Noto Sans Devanagari", "Noto Sans Gujarati", sans-serif';

    const PALETTES = {
        royal:   ['#060921', '#211648', '#ffd55c', '255,213,92'],
        crimson: ['#1d050c', '#581224', '#ffd86b', '255,150,80'],
        emerald: ['#061b16', '#124637', '#86efac', '134,239,172'],
        kailash: ['#050e28', '#112f5e', '#93c5fd', '147,197,253'],
        amber:   ['#1f0c06', '#5c2512', '#fde047', '253,224,71'],
    };

    const STARS = Array.from({ length: 75 }, (_, i) => ({
        x: (i * 217 + 29) % W, y: (i * 151 + 43) % 1180, r: 1.4 + (i % 3), ph: i * 0.65,
    }));
    const EMBERS = Array.from({ length: 20 }, (_, i) => ({
        x: ((i * 223 + 37) % W) / W, y: ((i * 313 + 61) % 1500) / 1500, s: 0.8 + (i % 4) * 0.25, sp: 40 + (i % 5) * 14, ph: i * 1.1,
    }));

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeBack = t => { t = clamp(t); const c = 1.65; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };

    function glow(ctx, x, y, r, rgb, a) {
        const g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, `rgba(${rgb},${a})`);
        g.addColorStop(1, `rgba(${rgb},0)`);
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
    }

    function drawBackdrop(ctx, palKey, t) {
        const [c0, c1, accent, rgb] = PALETTES[palKey] || PALETTES.royal;
        const bg = ctx.createLinearGradient(0, 0, 0, H);
        bg.addColorStop(0, c0); bg.addColorStop(0.55, c1); bg.addColorStop(1, c0);
        ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);

        // Diagonal shaft light
        ctx.save();
        const rayG = ctx.createLinearGradient(260, 0, 820, 1260);
        rayG.addColorStop(0, `rgba(${rgb},0.12)`); rayG.addColorStop(1, `rgba(${rgb},0)`);
        ctx.fillStyle = rayG;
        ctx.beginPath(); ctx.moveTo(300, 0); ctx.lineTo(780, 0); ctx.lineTo(1040, 1260); ctx.lineTo(40, 1260); ctx.closePath(); ctx.fill();
        ctx.restore();

        STARS.forEach(s => {
            ctx.globalAlpha = 0.22 + 0.55 * (0.5 + 0.5 * Math.sin(t * 2.1 + s.ph));
            ctx.fillStyle = '#fff8dc';
            ctx.beginPath(); ctx.arc(s.x, s.y, s.r, 0, TAU); ctx.fill();
        });
        ctx.globalAlpha = 1;

        EMBERS.forEach((p, idx) => {
            const py = ((p.y * H + t * p.sp) % H + H) % H;
            const px = p.x * W + Math.sin(t + p.ph) * 32;
            ctx.save();
            ctx.globalAlpha = 0.4;
            ctx.fillStyle = idx % 2 === 0 ? accent : '#ff994f';
            ctx.beginPath(); ctx.arc(px, py, 4 * p.s, 0, TAU); ctx.fill();
            ctx.restore();
        });

        const bot = ctx.createLinearGradient(0, 1280, 0, H);
        bot.addColorStop(0, 'rgba(5,4,12,0)');
        bot.addColorStop(0.52, 'rgba(5,4,12,0.78)');
        bot.addColorStop(1, 'rgba(4,2,9,0.96)');
        ctx.fillStyle = bot; ctx.fillRect(0, 1280, W, H - 1280);
    }

    function drawMandala(ctx, cx, cy, r, t, col) {
        ctx.save();
        ctx.translate(cx, cy); ctx.rotate(t * 0.2);
        ctx.strokeStyle = col; ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.stroke();
        ctx.setLineDash([12, 10]);
        ctx.beginPath(); ctx.arc(0, 0, r * 0.84, 0, TAU); ctx.stroke();
        ctx.setLineDash([]);
        for (let i = 0; i < 12; i++) {
            ctx.rotate(TAU / 12);
            ctx.beginPath(); ctx.ellipse(0, -r * 0.92, 12, 26, 0, 0, TAU); ctx.stroke();
        }
        ctx.restore();
    }

    function drawProp(ctx, prop, cx, cy, t) {
        if (!prop || prop === 'none') return;
        ctx.save();
        ctx.translate(cx, cy);
        glow(ctx, 0, 0, 170, '255,205,95', 0.32);

        if (prop === 'moon_no') {
            ctx.fillStyle = '#e2e8f0';
            ctx.beginPath(); ctx.arc(0, 0, 96, 0, TAU); ctx.fill();
            ctx.strokeStyle = '#ef4444'; ctx.lineWidth = 14;
            ctx.beginPath(); ctx.arc(0, 0, 114, 0, TAU); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(-78, -78); ctx.lineTo(78, 78); ctx.stroke();
        } else if (prop === 'shivling') {
            ctx.fillStyle = '#334155'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 3.5;
            ctx.beginPath(); ctx.ellipse(0, 48, 125, 32, 0, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#1e293b';
            ctx.beginPath(); ctx.roundRect(-48, -92, 96, 140, [48, 48, 10, 10]); ctx.fill(); ctx.stroke();
            ctx.strokeStyle = '#fde047'; ctx.lineWidth = 5;
            [-36, -20, -4].forEach(dy => { ctx.beginPath(); ctx.moveTo(-26, dy); ctx.lineTo(26, dy); ctx.stroke(); });
            ctx.fillStyle = '#ef4444'; ctx.beginPath(); ctx.arc(0, -20, 7, 0, TAU); ctx.fill();
        } else if (prop === 'durva') {
            for (let i = -8; i <= 8; i++) {
                ctx.save(); ctx.rotate(i * 0.08 + Math.sin(t * 2 + i) * 0.02);
                ctx.strokeStyle = i % 2 === 0 ? '#22c55e' : '#4ade80'; ctx.lineWidth = 6; ctx.lineCap = 'round';
                ctx.beginPath(); ctx.moveTo(0, 50); ctx.quadraticCurveTo(i * 3, -35, i * 6, -105); ctx.stroke();
                ctx.restore();
            }
            ctx.strokeStyle = '#f97316'; ctx.lineWidth = 10;
            ctx.beginPath(); ctx.moveTo(-20, 32); ctx.lineTo(20, 32); ctx.stroke();
        } else if (prop === 'modak') {
            ctx.fillStyle = '#d97706'; ctx.strokeStyle = '#fff3c4'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.ellipse(0, 36, 130, 32, 0, 0, TAU); ctx.fill(); ctx.stroke();
            [[-54, 16], [54, 16], [0, -14]].forEach(([mx, my]) => {
                ctx.fillStyle = '#fbbf24'; ctx.strokeStyle = '#78350f'; ctx.lineWidth = 3;
                ctx.beginPath(); ctx.moveTo(mx - 30, my + 12); ctx.quadraticCurveTo(mx, my - 46, mx + 30, my + 12); ctx.closePath(); ctx.fill(); ctx.stroke();
            });
        } else if (prop === 'shankh') {
            ctx.fillStyle = '#f8fafc'; ctx.strokeStyle = '#cbd5e1'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.ellipse(0, 0, 96, 54, -0.25, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.strokeStyle = '#94a3b8'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.arc(-18, -6, 26, 0, Math.PI * 1.5); ctx.stroke();
        } else if (prop === 'kalash') {
            ctx.fillStyle = '#b45309'; ctx.strokeStyle = '#fde047'; ctx.lineWidth = 3.5;
            ctx.beginPath(); ctx.ellipse(0, 26, 72, 58, 0, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.beginPath(); ctx.roundRect(-36, -42, 72, 26, 10); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#22c55e';
            [-0.5, 0, 0.5].forEach(a => { ctx.save(); ctx.translate(0, -45); ctx.rotate(a); ctx.beginPath(); ctx.ellipse(0, -24, 12, 28, 0, 0, TAU); ctx.fill(); ctx.restore(); });
        } else if (prop === 'diya') {
            ctx.fillStyle = '#b45309'; ctx.strokeStyle = '#fcd34d'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(-76, 12); ctx.quadraticCurveTo(0, 62, 76, 12); ctx.closePath(); ctx.fill(); ctx.stroke();
            const fl = Math.sin(t * 10) * 6;
            ctx.fillStyle = '#f97316';
            ctx.beginPath(); ctx.moveTo(0, 6); ctx.quadraticCurveTo(30, -34, fl, -86); ctx.quadraticCurveTo(-30, -34, 0, 6); ctx.fill();
            ctx.fillStyle = '#fef08a';
            ctx.beginPath(); ctx.moveTo(0, 2); ctx.quadraticCurveTo(14, -24, fl * 0.5, -58); ctx.quadraticCurveTo(-14, -24, 0, 2); ctx.fill();
        } else if (prop === 'granth') {
            ctx.fillStyle = '#451a03'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 3.5;
            ctx.beginPath(); ctx.roundRect(-130, -68, 260, 136, 18); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#fef3c7';
            ctx.beginPath(); ctx.roundRect(-118, -56, 114, 112, 10); ctx.fill();
            ctx.beginPath(); ctx.roundRect(4, -56, 114, 112, 10); ctx.fill();
        } else if (prop === 'sun' || prop === 'chakra') {
            ctx.save(); ctx.rotate(t * 0.45);
            ctx.fillStyle = '#f59e0b'; ctx.strokeStyle = '#fef08a'; ctx.lineWidth = 4;
            for (let i = 0; i < 12; i++) {
                ctx.rotate(TAU / 12);
                ctx.beginPath(); ctx.moveTo(-14, -76); ctx.lineTo(0, -118); ctx.lineTo(14, -76); ctx.closePath(); ctx.fill();
            }
            ctx.beginPath(); ctx.arc(0, 0, 74, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.restore();
        } else {
            // lotus / dhatura
            ctx.fillStyle = prop === 'dhatura' ? '#f8fafc' : '#f472b6';
            ctx.strokeStyle = '#fde047'; ctx.lineWidth = 3;
            for (let i = -2; i <= 2; i++) {
                ctx.save(); ctx.rotate(i * 0.34);
                ctx.beginPath(); ctx.ellipse(0, -28, 24, 62, 0, 0, TAU); ctx.fill(); ctx.stroke();
                ctx.restore();
            }
        }
        ctx.restore();
    }

    // onDeity = bhagwan ke upar kabhi cross nahi — tab chhota 🚫 badge side me
    function drawAlertBadge(ctx, alert, cx, cy, t, onDeity = false) {
        if (alert === 'forbidden') {
            ctx.save(); ctx.translate(onDeity ? cx + 205 : cx, onDeity ? cy - 185 : cy);
            const p = (onDeity ? 0.42 : 1) * (1 + 0.05 * Math.sin(t * 5));
            ctx.scale(p, p);
            if (onDeity) { ctx.fillStyle = 'rgba(255,255,255,0.92)'; ctx.beginPath(); ctx.arc(0, 0, 125, 0, TAU); ctx.fill(); }
            ctx.strokeStyle = '#ef4444'; ctx.lineWidth = 14;
            ctx.beginPath(); ctx.arc(0, 0, 118, 0, TAU); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(-72, -72); ctx.lineTo(72, 72); ctx.stroke();
            ctx.restore();
        } else if (alert === 'check') {
            ctx.save(); ctx.translate(cx + 100, cy - 100);
            ctx.fillStyle = '#16a34a'; ctx.strokeStyle = '#bbf7d0'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(0, 0, 38, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.strokeStyle = '#fff'; ctx.lineWidth = 7; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(-16, 2); ctx.lineTo(-4, 14); ctx.lineTo(18, -12); ctx.stroke();
            ctx.restore();
        }
    }

    function drawHighlightedLine(ctx, text, y, size, maxW, accent) {
        if (!text) return;
        const parts = String(text).split('*');
        let s = size;
        const totalW = () => {
            ctx.font = `900 ${s}px ${FONT}`;
            return parts.reduce((a, p) => a + ctx.measureText(p).width, 0);
        };
        while (totalW() > maxW && s > 30) s -= 2;
        let x = W / 2 - totalW() / 2;
        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        ctx.strokeStyle = '#14080e'; ctx.lineWidth = 8; ctx.lineJoin = 'round';
        parts.forEach((p, idx) => {
            ctx.strokeText(p, x, y);
            ctx.fillStyle = idx % 2 === 1 ? accent : '#ffffff';
            ctx.fillText(p, x, y);
            x += ctx.measureText(p).width;
        });
        ctx.restore();
    }

    function drawSubtitles(ctx, text, local, dur) {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        if (!words.length) return;
        const a0 = 0.08, a1 = Math.max(a0 + 0.5, dur - 0.16);
        const wts = words.map(w => w.length + 1), tot = wts.reduce((a, b) => a + b, 0);
        const starts = []; let acc = 0;
        wts.forEach(w => { starts.push(a0 + (a1 - a0) * acc / tot); acc += w; });
        let cur = -1;
        starts.forEach((s, i) => { if (local >= s) cur = i; });

        ctx.font = `800 50px ${FONT}`;
        const space = ctx.measureText(' ').width + 6;
        const chunks = []; let c = [];
        words.forEach((w, i) => {
            const test = [...c, i];
            const tw = test.reduce((a, k, p) => a + ctx.measureText(words[k]).width + (p ? space : 0), 0);
            if (c.length && tw > 880) { chunks.push(c); c = [i]; } else c = test;
            if (/[,।.!?—]$/.test(w) && c.map(j => words[j]).join(' ').length > 20) { chunks.push(c); c = []; }
        });
        if (c.length) chunks.push(c);

        const ci = Math.max(0, chunks.findIndex(ch => ch.includes(Math.max(0, cur))));
        const ch = chunks[ci];
        const lines = [[]]; let lw = 0;
        ch.forEach(i => {
            const ww = ctx.measureText(words[i]).width;
            if (lines[lines.length - 1].length && lw + space + ww > 840) { lines.push([i]); lw = ww; }
            else { lw += (lines[lines.length - 1].length ? space : 0) + ww; lines[lines.length - 1].push(i); }
        });

        const yTop = 1385 - ((lines.length - 1) * 66) / 2;
        ctx.save(); ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        lines.forEach((ln, li) => {
            const lineW = ln.reduce((a, i, k) => a + ctx.measureText(words[i]).width + (k ? space : 0), 0);
            let x = (W - lineW) / 2;
            const cy = yTop + li * 66;
            ln.forEach(i => {
                const ww = ctx.measureText(words[i]).width;
                const active = i === cur;
                ctx.save();
                ctx.globalAlpha = i <= cur ? 1 : 0.65;
                ctx.translate(x + ww / 2, cy);
                if (active) ctx.scale(1.08, 1.08);
                ctx.strokeStyle = 'rgba(8,4,12,0.95)'; ctx.lineWidth = 9; ctx.lineJoin = 'round';
                ctx.strokeText(words[i], -ww / 2, 0);
                ctx.fillStyle = active ? '#ffd452' : '#ffffff';
                ctx.fillText(words[i], -ww / 2, 0);
                ctx.restore();
                x += ww + space;
            });
        });
        ctx.restore();
    }

    const NOTE = {
        hindi: '* पौराणिक एवं पारंपरिक मान्यताओं पर आधारित',
        gujarati: '* પૌરાણિક અને પરંપરાગત માન્યતાઓ પર આધારિત',
    };

    function drawHeader(ctx, label, lang) {
        ctx.save();
        ctx.fillStyle = 'rgba(18,12,38,0.78)';
        ctx.strokeStyle = 'rgba(246,196,83,0.7)'; ctx.lineWidth = 3;
        const txt = label || '✦ सनातन कथा · विशेष ✦';
        ctx.font = `800 30px ${FONT}`;
        const pw = ctx.measureText(txt).width + 64;
        ctx.beginPath(); ctx.roundRect(W / 2 - pw / 2, 176, pw, 60, 30); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#ffe7a6'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(txt, W / 2, 207);

        ctx.font = `600 20px ${FONT}`;
        ctx.fillStyle = 'rgba(255,244,214,0.55)';
        ctx.fillText(NOTE[lang] || NOTE.hindi, W / 2, 1468);
        ctx.restore();
    }

    function speech(it) {
        return (it.beats || []).map(b => String(b.say || '').trim());
    }

    function timeline(it, voice) {
        const segs = speech(it), n = Math.max(1, segs.length);
        if (voice && voice.starts && voice.starts.length === n) {
            const cuts = voice.starts.map((s, i) => (i === 0 ? 0 : LEAD + s - 0.12));
            return { total: LEAD + voice.seconds + 0.9, cuts, voiceAt: LEAD };
        }
        // cuts[i] = video ka samay (LEAD ke saath) — awaaz wale timeline jaisa hi
        const cuts = [0];
        let at = LEAD;
        for (let i = 0; i < n - 1; i++) { at += Math.max(4.4, (segs[i]?.length || 30) / 14 + 0.8); cuts.push(at); }
        return { total: at + Math.max(4.5, (segs[n - 1]?.length || 30) / 14 + 1.0), cuts, voiceAt: LEAD };
    }

    function drawCoverFrame(ctx, it) {
        const pal = it.palette || 'royal';
        const [, , accent, rgb] = PALETTES[pal] || PALETTES.royal;
        drawBackdrop(ctx, pal, 1.3);
        drawMandala(ctx, W / 2, 860, 290, 1.3, `rgba(${rgb},0.3)`);

        const firstDeity = (it.beats || []).map(b => b.deity).find(d => d && d !== 'none' && window.ReelDeities?.info(d));
        if (firstDeity && window.ReelDeities) {
            window.ReelDeities.draw(ctx, firstDeity, W / 2, 1180, 520, { t: 1.3, aura: true, float: false });
        } else {
            const firstProp = (it.beats || []).map(b => b.prop).find(p => p && p !== 'none') || 'lotus';
            drawProp(ctx, firstProp, W / 2, 880, 1.3);
        }

        drawHighlightedLine(ctx, it.cover_title || it.title || '', 305, 84, 920, accent);
        drawHighlightedLine(ctx, it.cover_sub || '', 410, 48, 900, '#fff3d6');

        ctx.save();
        ctx.fillStyle = 'rgba(136,24,42,0.94)'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.roundRect(140, 1345, 800, 92, 46); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#fff5dc'; ctx.font = `800 36px ${FONT}`;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(it.cover_cta || 'पूरी कथा और सरल उपाय देखें 👇', W / 2, 1392);
        ctx.restore();

        drawHeader(ctx, it.header_label, it.language);
    }

    function frame(ctx, it, tl, t) {
        if (t < LEAD) {
            const fade = clamp((LEAD - t) / 0.28);
            frame(ctx, it, tl, LEAD);
            if (fade > 0.01) {
                ctx.save(); ctx.globalAlpha = fade; drawCoverFrame(ctx, it); ctx.restore();
            }
            return;
        }

        const vt = t - LEAD;
        const beats = it.beats || [];
        let seg = 0;
        for (let i = 0; i < tl.cuts.length; i++) if (vt >= Math.max(0, tl.cuts[i] - LEAD)) seg = i;
        const b = beats[seg] || beats[0] || {};
        const segStart = seg === 0 ? 0 : Math.max(0, tl.cuts[seg] - LEAD);
        const segEnd = (tl.cuts[seg + 1] !== undefined ? tl.cuts[seg + 1] - LEAD : tl.total - LEAD);
        const local = Math.max(0, vt - segStart);
        const dur = Math.max(1.0, segEnd - segStart);

        const pal = it.palette || 'royal';
        const [, , accent, rgb] = PALETTES[pal] || PALETTES.royal;
        drawBackdrop(ctx, pal, t);

        // Beat badge pill
        if (b.badge) {
            const pop = easeBack(local / 0.35);
            ctx.save();
            ctx.translate(W / 2, 300); ctx.scale(pop, pop); ctx.translate(-W / 2, -300);
            ctx.font = `800 32px ${FONT}`;
            const pw = ctx.measureText(b.badge).width + 72;
            ctx.fillStyle = 'rgba(136,24,42,0.9)'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.roundRect(W / 2 - pw / 2, 266, pw, 68, 34); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#fff2c9'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(b.badge, W / 2, 301);
            ctx.restore();
        }

        // Visual center stage: Deity + Prop side-by-side or single centered hero
        const hasDeity = b.deity && b.deity !== 'none' && window.ReelDeities?.info(b.deity);
        const hasProp = b.prop && b.prop !== 'none';
        const cyHero = 760;

        if (hasDeity && hasProp) {
            drawMandala(ctx, 360, cyHero, 230, t, `rgba(${rgb},0.3)`);
            window.ReelDeities.draw(ctx, b.deity, 360, cyHero + 260, 500, { t, aura: true, float: true, alpha: easeOut(local / 0.4) });
            drawProp(ctx, b.prop, 745, cyHero + Math.cos(t * 2.2) * 10, t);
            drawAlertBadge(ctx, b.alert, 745, cyHero, t);
        } else if (hasDeity) {
            drawMandala(ctx, W / 2, cyHero, 250, t, `rgba(${rgb},0.3)`);
            window.ReelDeities.draw(ctx, b.deity, W / 2, cyHero + 275, 540, { t, aura: true, float: true, alpha: easeOut(local / 0.4) });
            drawAlertBadge(ctx, b.alert, W / 2, cyHero, t, true);
        } else {
            drawMandala(ctx, W / 2, cyHero, 235, t, `rgba(${rgb},0.3)`);
            drawProp(ctx, hasProp ? b.prop : 'lotus', W / 2, cyHero + Math.sin(t * 2) * 10, t);
            drawAlertBadge(ctx, b.alert, W / 2, cyHero, t);
        }

        // Headline lines or Sanskrit Shloka citation
        if (b.shloka) {
            const p = easeBack((local - 0.25) / 0.4);
            ctx.save();
            ctx.translate(W / 2, 1180); ctx.scale(p, p); ctx.translate(-W / 2, -1180);
            ctx.fillStyle = 'rgba(20,12,44,0.92)'; ctx.strokeStyle = '#ffd56b'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.roundRect(100, 1110, 880, 140, 26); ctx.fill(); ctx.stroke();
            ctx.fillStyle = '#fde68a'; ctx.font = `800 32px ${FONT}`;
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(b.shloka, W / 2, 1160, 840);
            if (b.ref) {
                ctx.fillStyle = '#cbd5e1'; ctx.font = `700 26px ${FONT}`;
                ctx.fillText('📜 ' + b.ref, W / 2, 1215, 840);
            }
            ctx.restore();
        } else {
            drawHighlightedLine(ctx, b.line1, 1150, 48, 900, accent);
            drawHighlightedLine(ctx, b.line2, 1218, 42, 880, '#e2e8f0');
        }

        drawSubtitles(ctx, b.say, local, dur);
        drawHeader(ctx, it.header_label, it.language);
    }

    function coverDataUrl(it) {
        const cv = document.createElement('canvas');
        cv.width = 720; cv.height = 1280;
        const ctx = cv.getContext('2d', { alpha: false });
        ctx.setTransform(720 / W, 0, 0, 1280 / H, 0, 0);
        drawCoverFrame(ctx, it);
        return cv.toDataURL('image/jpeg', 0.92);
    }

    function preloadDeities(it) {
        const keys = [...new Set((it.beats || []).map(b => b.deity).filter(d => d && d !== 'none'))];
        return Promise.all([
            window.ReelDeities ? window.ReelDeities.load(keys) : null,
            window.CanvasKit ? window.CanvasKit.ensureFonts() : null,
        ]);
    }

    return { LEAD, speech, timeline, frame, coverDataUrl, preloadDeities };
})();
</script>
