{{--
    🎬 Salah + Adult Kahani — animated video engine (card wala design alag hai, wo waise hi rehta hai).

    SalahVideo.build(item, { kind: 'salah' | 'romance', lang, brand, labels }) → video object:
        segments          → AI awaaz ke tukde (har tukda = ek drishya / bubble / samadhan)
        estimate()        → bina awaaz ka andaaza { seconds, starts }
        total(timing)     → poori video kitne sec
        frame(ctx, timing, t) → ek frame (1080×1920 design coords)
        cover()           → thumbnail (hook ka frame) dataURL
    Awaaz (narrate) ke starts aate hi drishya usi samay badalte hain — LEAD sec ki shuruaat me sirf title.

    💬 Salah: hook (title + highlighter) → WhatsApp jaisi chat (sawaal bubble-dar-bubble, phir jawab)
             → samadhan card ek-ek karke → saar → comment + follow.   Bhasha ke hisaab se kaagaz ka rang.
    🔞 Kahani: hook (raat, dhadkan) → har paragraph ek mahaul (shehar / baarish / mombatti / train / office /
             hotel / garba / subah) + neeche subtitle → nazdeeki = sirf haath + mombatti bujhna + fade-to-black
             → cliffhanger / follow.  Log sirf silhouette me — koi sharirik drashya nahi.
    Zaroorat: CanvasKit (+ ReelFx, ReelParallax) aur ReelEncoder pehle load hon.
--}}
<script>
window.SalahVideo = (function () {
    const K = window.CanvasKit;
    const W = 1080, H = 1920, TAU = Math.PI * 2;
    const LEAD = 0.6, TAIL = 1.6;
    const SANS = '"Noto Sans Devanagari", "Noto Sans Gujarati", "Segoe UI Emoji", sans-serif';
    const SERIF = '"Noto Serif Devanagari", "Noto Serif Gujarati", "Noto Sans Devanagari", "Noto Sans Gujarati", "Segoe UI Emoji", serif';
    const F = (s, w = 700, fam = SANS) => `${w} ${s}px ${fam}`;
    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const ease = p => 1 - Math.pow(1 - clamp(p), 3);
    const easeIO = p => { p = clamp(p); return p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    const back = p => { p = clamp(p); const c = 1.7; return 1 + (c + 1) * Math.pow(p - 1, 3) + c * Math.pow(p - 1, 2); };
    const prog = (t, a, d) => clamp((t - a) / d);
    const lerp = (a, b, k) => a + (b - a) * k;
    const str = v => (K ? K.str(v) : String(v ?? '')).trim();
    const words = s => str(s).split(/\s+/).filter(Boolean).length;
    const noEmoji = s => str(s).replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}]/gu, '').replace(/\s+/g, ' ').trim();
    const rr = (ctx, x, y, w, h, r) => { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); };

    const LABELS = {
        hindi: {
            tag: '💬 पाठक का सवाल', read: 'पूरा पढ़ें और सलाह जानें 👇', typing: 'टाइप हो रहा है…', online: 'ऑनलाइन',
            reply: '✅ जवाब', expert: '✅ एक्सपर्ट की सलाह', saar: '💡 सार', follow: '➕ फॉलो करें — रोज़ नई सलाह',
            adult: '🔞 18+ • एडल्ट कहानी', watch: 'आखिर तक ज़रूर देखें…', msg: '1 नया मैसेज', knock: 'ठक… ठक…',
            next: 'आगे की कहानी के लिए फॉलो करें', nextSub: 'भाग {n} जल्द आएगा…', end: 'ऐसी और कहानियों के लिए फॉलो करें',
            endSub: 'कहानी पसंद आई हो तो शेयर करें', followBtn: '➕ फॉलो करें', part: 'भाग', digits: '०१२३४५६७८९',
        },
        gujarati: {
            tag: '💬 વાચકનો પ્રશ્ન', read: 'પૂરું વાંચો અને સલાહ જાણો 👇', typing: 'લખી રહ્યાં છે…', online: 'ઓનલાઇન',
            reply: '✅ જવાબ', expert: '✅ નિષ્ણાતની સલાહ', saar: '💡 સાર', follow: '➕ ફોલો કરો — રોજ નવી સલાહ',
            adult: '🔞 18+ • એડલ્ટ કહાની', watch: 'છેલ્લે સુધી જરૂર જુઓ…', msg: '1 નવો મેસેજ', knock: 'ઠક… ઠક…',
            next: 'આગળની કહાની માટે ફોલો કરો', nextSub: 'ભાગ {n} જલ્દી આવશે…', end: 'આવી વધુ કહાનીઓ માટે ફોલો કરો',
            endSub: 'કહાની ગમી હોય તો શેર કરો', followBtn: '➕ ફોલો કરો', part: 'ભાગ', digits: '૦૧૨૩૪૫૬૭૮૯',
        },
        hinglish: {
            tag: '💬 Reader ka Sawaal', read: 'Poora padhein aur salah jaanein 👇', typing: 'typing…', online: 'online',
            reply: '✅ Jawab', expert: '✅ Expert ki Salah', saar: '💡 Saar', follow: '➕ Follow karein — roz nayi salah',
            adult: '🔞 18+ • Adult Kahani', watch: 'Aakhir tak zaroor dekhein…', msg: '1 naya message', knock: 'Thak… thak…',
            next: 'Aage ki kahani ke liye Follow karein', nextSub: 'Part {n} jald aayega…', end: 'Aisi aur kahaniyon ke liye Follow karein',
            endSub: 'Kahani pasand aayi ho to Share karein', followBtn: '➕ Follow karein', part: 'Part', digits: '0123456789',
        },
    };
    // Salah: card jaisa hi bhasha ka rang (Gujarati peela kaagaz · Hindi gulabi notebook · Hinglish firozi)
    const PAPER = {
        gujarati: { bg: ['#f7ecd3', '#ead6ad'], rule: 'rgba(120,85,40,0.13)', margin: 'rgba(180,83,9,0.45)', ink: '#21180e', hl: 'rgba(253,224,71,0.9)', acc: '#b45309', acc2: '#7c2d12', soft: '#fbf3e1', deco: '#92400e' },
        hindi:    { bg: ['#fff8f6', '#f6d3cf'], rule: 'rgba(59,130,246,0.13)', margin: 'rgba(225,29,72,0.4)', ink: '#1f1b3a', hl: 'rgba(251,113,133,0.42)', acc: '#be123c', acc2: '#881337', soft: '#fff1f3', deco: '#be123c' },
        hinglish: { bg: ['#f8fafc', '#d9e2ec'], rule: 'rgba(15,23,42,0.08)', margin: 'rgba(13,148,136,0.45)', ink: '#0f172a', hl: 'rgba(45,212,191,0.45)', acc: '#0d9488', acc2: '#115e59', soft: '#effaf8', deco: '#0f766e' },
    };
    const NIGHT = {
        hindi:    { glow: '#e11d48', soft: '#fecdd3' },
        gujarati: { glow: '#ec4899', soft: '#fbcfe8' },
        hinglish: { glow: '#8b5cf6', soft: '#ddd6fe' },
    };

    // ---------- Text helpers (shabd-shabd layout: reveal ke waqt line nahi hilti) ----------
    function layout(ctx, text, maxW, font, lh, align = 'center', cx = W / 2) {
        ctx.font = font;
        const ws = str(text).split(/\s+/).filter(Boolean), sp = ctx.measureText(' ').width;
        const lines = [[]]; let lw = 0;
        for (const w of ws) {
            const ww = ctx.measureText(w).width;
            if (lines[lines.length - 1].length && lw + sp + ww > maxW) { lines.push([]); lw = 0; }
            const L = lines[lines.length - 1];
            lw += (L.length ? sp : 0) + ww; L.push({ w, ww });
        }
        const out = [];
        lines.forEach((L, li) => {
            const tot = L.reduce((s, o, i) => s + o.ww + (i ? sp : 0), 0);
            const lx = align === 'center' ? cx - tot / 2 : cx;
            let x = lx;
            L.forEach(o => { out.push({ ...o, x, y: li * lh, line: li, lineW: tot, lx }); x += o.ww + sp; });
        });
        const n = ws.length ? lines.length : 0;
        return { words: out, lines: n, h: n * lh, lh, font };
    }
    /** maxH me fit hone tak font chhota. */
    function fitLayout(ctx, text, maxW, maxH, size, minSize, weight = 700, fam = SANS, lhK = 1.45, align = 'center', cx = W / 2) {
        let L;
        for (let s = size; s >= minSize; s -= 2) {
            L = layout(ctx, text, maxW, F(s, weight, fam), Math.round(s * lhK), align, cx);
            if (L.h <= maxH) break;
        }
        return L;
    }
    function drawWords(ctx, L, x0, y0, k, color, shadow = null) {
        ctx.save();
        ctx.font = L.font; ctx.textBaseline = 'top'; ctx.textAlign = 'left'; ctx.fillStyle = color;
        if (shadow) { ctx.shadowColor = shadow; ctx.shadowBlur = 16; }
        const base = ctx.globalAlpha;
        L.words.forEach((o, i) => {
            const a = clamp(k - i);
            if (a <= 0) return;
            ctx.globalAlpha = base * a;
            ctx.fillText(o.w, x0 + o.x, y0 + o.y + (1 - a) * 8);
        });
        ctx.restore();
    }
    function pill(ctx, text, cx, cy, size, bg, fg, padX = 30, h = 0) {
        ctx.save();
        ctx.font = F(size, 700);
        const hh = h || Math.round(size * 1.8);
        let w = ctx.measureText(text).width + padX * 2;
        if (w > 900) { const s2 = Math.floor(size * 860 / (w - padX * 2)); ctx.font = F(s2, 700); w = ctx.measureText(text).width + padX * 2; }
        ctx.fillStyle = bg; rr(ctx, cx - w / 2, cy - hh / 2, w, hh, hh / 2); ctx.fill();
        ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(text, cx, cy + 2);
        ctx.restore();
        return w;
    }
    /** Lambe text ko ~maxWords ke tukdon me (vakya ke ant par). */
    function chunks(text, maxWords = 30, maxChars = 420) {
        const paras = str(text).split(/\n\s*\n|\n/).map(p => p.trim()).filter(Boolean);
        const out = [];
        paras.forEach(p => {
            const sents = p.match(/[^।.!?॥]+[।.!?॥]*["'”’]?\s*/g) || [p];
            let cur = '';
            sents.forEach(s => {
                const next = (cur + ' ' + s).trim();
                if (cur && (words(next) > maxWords || next.length > maxChars)) { out.push(cur); cur = s.trim(); }
                else cur = next;
            });
            if (cur) out.push(cur);
        });
        // bahut chhote tukde pichhle me jodo
        const merged = [];
        out.forEach(c => {
            if (merged.length && words(c) < 6 && words(merged[merged.length - 1]) + words(c) <= maxWords + 8) merged[merged.length - 1] += ' ' + c;
            else merged.push(c);
        });
        return merged.map(c => c.slice(0, 580));
    }
    /** Bina awaaz: ~2.4 shabd / sec. */
    function estimate(segs) {
        const starts = []; let t = 0;
        segs.forEach(s => { starts.push(t); t += Math.max(1.8, 0.6 + words(s) / 2.4); });
        return { seconds: t, starts };
    }

    /* ═════════════════════════ 💬 SALAH ═════════════════════════ */
    function salah(item, o) {
        const L = o.labels, P = PAPER[o.lang] || PAPER.gujarati;
        const sols = (Array.isArray(item.solutions) ? item.solutions : [])
            .map(s => typeof s === 'string' ? { heading: '', text: str(s) } : { heading: str(s.heading), text: str(s.text) })
            .filter(s => s.heading || s.text).slice(0, 5);
        const qChunks = chunks(item.question || item.story, 26, 360).slice(0, 6);
        const answer = str(item.answer);
        const takeaway = str(item.takeaway), cta = str(item.cta_question);

        const hookTitle = str(item.title) || str(item.question || item.story).slice(0, 90) || L.tag;
        // Drishya + awaaz ke tukde (ek-ek)
        const scenes = [{ kind: 'hook', say: hookTitle }];
        qChunks.forEach((c, i) => scenes.push({ kind: 'chat', msg: i, say: c }));
        if (answer) scenes.push({ kind: 'chat', msg: qChunks.length, say: answer });
        sols.forEach((s, i) => scenes.push({ kind: 'sol', idx: i, say: [s.heading, s.text].filter(Boolean).join('। ') }));
        if (takeaway) scenes.push({ kind: 'take', say: takeaway });
        const ctaSpoken = [cta, noEmoji(L.follow)].filter(Boolean).join('. ');
        scenes.push({ kind: 'cta', say: ctaSpoken });
        const segments = scenes.map(s => noEmoji(s.say) || '…');

        const msgs = qChunks.map(c => ({ side: 'in', text: c }));
        if (answer) msgs.push({ side: 'out', text: answer });

        function tl(timing) {
            const st = scenes.map((s, i) => LEAD + (timing.starts[i] ?? 0));
            const total = LEAD + timing.seconds + TAIL;
            const end = i => (i + 1 < st.length ? st[i + 1] : total - TAIL * 0.4);
            return { st, end, total };
        }
        const firstOf = kind => scenes.findIndex(s => s.kind === kind);

        function paper(ctx, t) {
            const g = ctx.createLinearGradient(0, 0, 0, H);
            g.addColorStop(0, P.bg[0]); g.addColorStop(1, P.bg[1]);
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            const off = (t * 14) % 64;
            ctx.strokeStyle = P.rule; ctx.lineWidth = 2;
            for (let y = 150 - off; y < H; y += 64) { ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke(); }
            ctx.strokeStyle = P.margin; ctx.lineWidth = 3;
            [44, 54].forEach(x => { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke(); });
            ctx.save();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = P.deco;
            for (let i = 0; i < 9; i++) {
                const x = (i * 241 + 90) % W, y = H - ((t * (18 + i * 3) + i * 233) % (H + 200)) + 100;
                ctx.globalAlpha = 0.06; ctx.font = F(70 + (i % 3) * 30, 700);
                ctx.fillText(i % 2 ? '?' : '♥', x + Math.sin(t + i) * 20, y);
            }
            ctx.restore();
        }
        function highlight(ctx, text, cy, size, t0, t, maxW = 860, maxH = 520, instant = false) {
            const Lt = fitLayout(ctx, '"' + text + '"', maxW, maxH, size, 44, 700, SERIF, 1.35);
            const y0 = cy - Lt.h / 2;
            for (let li = 0; li < Lt.lines; li++) {
                const w = Lt.words.find(x => x.line === li);
                if (!w) continue;
                const p = instant ? 1 : ease(prog(t, t0 + 0.1 + li * 0.25, 0.4));
                ctx.fillStyle = P.hl; ctx.fillRect(w.lx - 14, y0 + li * Lt.lh + Lt.lh * 0.16, (w.lineW + 28) * Math.max(0.25, p), Lt.lh * 0.78);
            }
            drawWords(ctx, Lt, 0, y0, 999, P.ink);
            return y0 + Lt.h;
        }
        function header(ctx, t, from) {
            ctx.save();
            ctx.globalAlpha = ease(prog(t, from, 0.5));
            pill(ctx, L.tag, W / 2, 196, 28, P.acc, '#fff', 24, 54);
            const Lt = fitLayout(ctx, str(item.title), 880, 110, 40, 30, 700, SERIF, 1.3);
            drawWords(ctx, Lt, 0, 240, 999, P.ink);
            ctx.restore();
        }

        // Chat: bubble ek ke neeche ek; zyada hon to upar sarakti hai
        const CH = { x: 90, y: 400, w: 860, head: 120, bottom: 1450 };
        let chatCache = null;
        function chatLayout(ctx) {
            if (chatCache) return chatCache;
            let y = 0;
            const list = msgs.map(m => {
                const Lm = layout(ctx, m.text, 600, F(38, 500), 56, 'left', 0);
                const bw = Math.min(680, Math.max(...Lm.words.map(w => w.x + w.ww), 120) + 70);
                const bh = Lm.h + 64 + (m.side === 'out' ? 46 : 0);
                const r = { ...m, L: Lm, y, bw, bh };
                y += bh + 26;
                return r;
            });
            return (chatCache = list);
        }
        function chat(ctx, t, T) {
            const list = chatLayout(ctx);
            const i0 = firstOf('chat');
            const a = ease(prog(t, T.st[i0], 0.45));
            ctx.save(); ctx.globalAlpha = a; ctx.translate(0, (1 - a) * 50);
            const { x, y, w, head, bottom } = CH;
            ctx.save(); ctx.shadowColor = 'rgba(0,0,0,0.16)'; ctx.shadowBlur = 36;
            ctx.fillStyle = '#efeae2'; rr(ctx, x, y, w, bottom - y, 34); ctx.fill(); ctx.restore();
            // doodle jaali
            ctx.save(); rr(ctx, x, y, w, bottom - y, 34); ctx.clip();
            ctx.fillStyle = 'rgba(0,0,0,0.035)';
            for (let yy = y + head; yy < bottom; yy += 44) for (let xx = x + ((yy / 44) % 2) * 22; xx < x + w; xx += 44) { ctx.beginPath(); ctx.arc(xx, yy, 3, 0, TAU); ctx.fill(); }
            // bubbles
            const view = { top: y + head + 24, bottom: bottom - 24 };
            let shown = -1;
            scenes.forEach((s, si) => { if (s.kind === 'chat' && t >= T.st[si] - 0.05) shown = s.msg; });
            const firstStart = T.st[i0];
            const typing = t < firstStart + 0.7;
            // scroll: aakhri dikhti bubble ka neeche view me rahe
            const target = shown >= 0 ? list[shown].y + list[shown].bh : 0;
            const prevT = shown > 0 ? list[shown - 1].y + list[shown - 1].bh : target;
            const si = scenes.findIndex(s => s.kind === 'chat' && s.msg === shown);
            const sp = si >= 0 ? easeIO(prog(t, T.st[si], 0.5)) : 1;
            const need = Math.max(0, lerp(prevT, target, sp) - (view.bottom - view.top));
            ctx.save(); ctx.beginPath(); ctx.rect(x, view.top - 20, w, view.bottom - view.top + 20); ctx.clip();
            list.forEach((m, mi) => {
                if (mi > shown || (mi === 0 && typing)) return;
                const s = scenes.findIndex(z => z.kind === 'chat' && z.msg === mi);
                const st = T.st[s] + (mi === 0 ? 0.7 : 0), en = T.end(s);
                const pa = back(prog(t, st, 0.35));
                const by = view.top + m.y - need;
                const bx = m.side === 'in' ? x + 30 : x + w - 30 - m.bw;
                ctx.save();
                ctx.translate(bx + (m.side === 'in' ? 0 : m.bw), by); ctx.scale(pa, pa); ctx.translate(-(m.side === 'in' ? 0 : m.bw), 0);
                ctx.fillStyle = m.side === 'in' ? '#ffffff' : '#d9fdd3';
                ctx.shadowColor = 'rgba(0,0,0,0.08)'; ctx.shadowBlur = 6;
                rr(ctx, 0, 0, m.bw, m.bh, 26); ctx.fill(); ctx.shadowBlur = 0;
                let ty = 32;
                if (m.side === 'out') { ctx.fillStyle = '#15803d'; ctx.font = F(30, 700); ctx.textAlign = 'left'; ctx.textBaseline = 'top'; ctx.fillText(L.reply, 35, 24); ty = 74; }
                const k = (t - st - 0.15) / Math.max(0.8, (en - st) * 0.82) * m.L.words.length;
                drawWords(ctx, m.L, 35, ty, k, '#111b21');
                ctx.restore();
            });
            if (typing) {
                const by = view.top;
                ctx.fillStyle = '#fff'; rr(ctx, x + 30, by, 160, 84, 28); ctx.fill();
                for (let i = 0; i < 3; i++) {
                    ctx.fillStyle = '#9ca3af'; ctx.globalAlpha = a * (0.35 + 0.65 * Math.abs(Math.sin(t * 5 - i * 0.7)));
                    ctx.beginPath(); ctx.arc(x + 72 + i * 38, by + 42, 11, 0, TAU); ctx.fill();
                }
                ctx.globalAlpha = a;
            }
            ctx.restore();
            ctx.restore(); // clip
            // upar ki patti (WhatsApp jaisi)
            ctx.fillStyle = '#075e54'; rr(ctx, x, y, w, head, [34, 34, 0, 0]); ctx.fill();
            ctx.fillStyle = P.soft; ctx.beginPath(); ctx.arc(x + 72, y + head / 2, 38, 0, TAU); ctx.fill();
            ctx.font = F(42, 400); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('👤', x + 72, y + head / 2 + 3);
            ctx.textAlign = 'left'; ctx.fillStyle = '#fff';
            const asker = str(item.asker) || L.tag.replace(/^\S+\s/, '');
            K.fitOneLine(ctx, asker, w - 180, 34, 22); ctx.fillText(asker, x + 130, y + 44);
            ctx.font = F(24, 400); ctx.fillStyle = '#c8f1e9';
            ctx.fillText(typing ? L.typing : L.online, x + 130, y + 86);
            ctx.restore();
        }

        let solCache = null;
        function solLayout(ctx) {
            if (solCache) return solCache;
            const avail = 1440 - 520 - (sols.length - 1) * 20;
            let res;
            for (let s = 36; s >= 26; s -= 2) {
                res = sols.map(x => {
                    const Lh = layout(ctx, x.heading, 660, F(s + 6, 700), Math.round((s + 6) * 1.3), 'left', 0);
                    const Lb = layout(ctx, x.text, 660, F(s, 500), Math.round(s * 1.45), 'left', 0);
                    return { Lh, Lb, h: Math.max(150, Lh.h + Lb.h + 64 + (Lh.lines && Lb.lines ? 10 : 0)) };
                });
                if (res.reduce((a, r) => a + r.h, 0) <= avail) break;
            }
            return (solCache = res);
        }
        function solutions(ctx, t, T) {
            const i0 = firstOf('sol');
            const hp = back(prog(t, T.st[i0] - 0.1, 0.5));
            ctx.save(); ctx.translate(W / 2, 450); ctx.scale(hp, hp); pill(ctx, L.expert, 0, 0, 42, '#166534', '#fff', 34, 80); ctx.restore();
            const lay = solLayout(ctx);
            let y = 520;
            sols.forEach((s, i) => {
                const si = i0 + i, t0 = T.st[si], en = T.end(si), r = lay[i];
                const p = ease(prog(t, t0, 0.5));
                const yy = y; y += r.h + 20;
                if (p <= 0) return;
                const x = 80, w = 870, h = r.h, active = t < en || i === sols.length - 1;
                ctx.save(); ctx.globalAlpha = p * (active ? 1 : 0.82); ctx.translate((1 - p) * 300, 0);
                ctx.shadowColor = 'rgba(0,0,0,0.12)'; ctx.shadowBlur = active ? 28 : 8;
                ctx.fillStyle = active ? '#fff' : P.soft; rr(ctx, x, yy, w, h, 26); ctx.fill(); ctx.shadowBlur = 0;
                ctx.fillStyle = P.acc; rr(ctx, x, yy, 14, h, [26, 0, 0, 26]); ctx.fill();
                const np = back(prog(t, t0 + 0.15, 0.4));
                ctx.save(); ctx.translate(x + 82, yy + h / 2); ctx.scale(np, np);
                ctx.fillStyle = P.acc; ctx.beginPath(); ctx.arc(0, 0, 42, 0, TAU); ctx.fill();
                ctx.fillStyle = '#fff'; ctx.font = F(46, 700); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(String(i + 1).replace(/\d/g, d => L.digits[d]), 0, 3);
                ctx.restore();
                const ty = yy + (h - r.Lh.h - r.Lb.h - (r.Lh.lines && r.Lb.lines ? 10 : 0)) / 2;
                drawWords(ctx, r.Lh, x + 150, ty, 999, P.ink);
                const k = active && i < sols.length ? (t - t0 - 0.3) / Math.max(0.8, (en - t0) * 0.8) * r.Lb.words.length : 999;
                drawWords(ctx, r.Lb, x + 150, ty + r.Lh.h + (r.Lh.lines ? 10 : 0), t >= en ? 999 : k, '#4b4060');
                ctx.restore();
            });
        }

        function frame(ctx, timing, t) {
            const T = tl(timing);
            let si = 0;
            for (let i = 0; i < scenes.length; i++) if (t >= T.st[i] || i === 0) si = i;
            const kind = t < T.st[1] ? 'hook' : scenes[si].kind;
            paper(ctx, t);
            if (kind === 'hook') {
                // Pehle hi frame (t=0) aur 1s cover par poora tag + highlighted title + CTA saaf dikhe (kabhi khaali ? na aaye)
                const pa = 0.94 + 0.06 * back(prog(t, 0.0, 0.4));
                ctx.save(); ctx.translate(W / 2, 320); ctx.scale(pa, pa); pill(ctx, L.tag, 0, 0, 38, P.acc, '#fff', 32, 72); ctx.restore();
                const z = 1 + t * 0.012;
                ctx.save(); ctx.translate(W / 2, 775); ctx.scale(z, z); ctx.translate(-W / 2, -775);
                ctx.globalAlpha = 1;
                highlight(ctx, hookTitle, 775, 78, 0.0, t, 860, 520, t < 0.15);
                ctx.restore();
                const s = 1 + Math.sin(t * 6) * 0.06;
                ctx.save(); ctx.translate(W / 2, 1180); ctx.scale(s, s);
                ctx.fillStyle = P.acc; ctx.beginPath(); ctx.arc(0, 0, 88, 0, TAU); ctx.fill();
                ctx.fillStyle = '#fff'; ctx.font = F(118, 700); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('?', 0, 8);
                ctx.restore();
                ctx.save(); ctx.globalAlpha = 0.88 + 0.12 * ease(prog(t, 0.2, 0.4)); ctx.fillStyle = P.ink; ctx.font = F(40, 700);
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(L.read, W / 2, 1360); ctx.restore();
            } else if (kind === 'chat') {
                header(ctx, t, T.st[1]);
                chat(ctx, t, T);
            } else if (kind === 'sol') {
                header(ctx, t, T.st[1]);
                solutions(ctx, t, T);
            } else if (kind === 'take') {
                const st = T.st[si], p = back(prog(t, st, 0.55));
                ctx.save(); ctx.translate(W / 2, 860); ctx.scale(p, p); ctx.translate(-W / 2, -860);
                ctx.shadowColor = P.acc; ctx.shadowBlur = 40 + Math.sin(t * 4) * 14;
                ctx.fillStyle = '#fff'; rr(ctx, 100, 540, 880, 640, 44); ctx.fill(); ctx.shadowBlur = 0;
                ctx.strokeStyle = P.acc; ctx.lineWidth = 6; rr(ctx, 100, 540, 880, 640, 44); ctx.stroke();
                pill(ctx, L.saar, W / 2, 540, 42, P.acc, '#fff', 38, 80);
                highlight(ctx, takeaway, 870, 66, st + 0.4, t, 740, 520);
                ctx.restore();
            } else { // cta
                const st = T.st[si], a = ease(prog(t, st, 0.5));
                ctx.save(); ctx.globalAlpha = a;
                ctx.font = F(150, 400); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText('💬', W / 2, 520 + Math.sin(t * 3) * 14);
                const Lc = fitLayout(ctx, cta || L.follow, 840, 360, 60, 40, 700, SERIF, 1.4);
                drawWords(ctx, Lc, 0, 660, (t - st - 0.2) / Math.max(0.8, (T.end(si) - st) * 0.7) * Lc.words.length, P.ink);
                const bp = back(prog(t, st + 0.9, 0.5)), followed = t > st + 2.0, s = followed ? 1 : (1 + Math.sin(t * 5) * 0.04);
                ctx.save(); ctx.translate(W / 2, 1200); ctx.scale(s * bp, s * bp);
                ctx.shadowColor = followed ? '#16a34a' : P.acc; ctx.shadowBlur = 30;
                pill(ctx, followed ? '✓ Following · ' + o.brand : L.follow, 0, 0, 42, followed ? '#16a34a' : P.acc, '#fff', 42, 100);
                ctx.restore();
                ctx.globalAlpha = a * 0.75; ctx.fillStyle = P.ink; ctx.font = F(34, 700); ctx.textAlign = 'center';
                ctx.fillText(o.brand, W / 2, 1330);
                ctx.restore();
            }
            const cuts = [T.st[1], T.st[firstOf('sol')], T.st[firstOf('take')], T.st[firstOf('cta')]].filter(x => x > 0.5);
            window.ReelFx?.at(ctx, t, cuts, 'leak', { dur: 0.6, color: P.acc });
        }
        return { scenes, segments, tl, frame };
    }

    /* ═════════════════════════ 🔞 ADULT KAHANI ═════════════════════════ */
    const MOODS = [
        ['hands',   /चूम|चुम्ब|किस|होंठ|होठ|गले लग|आलिंगन|बाहों|सीने से|ચુંબન|ચૂમ|હોઠ|બાહોમાં|ભેટી|આલિંગન|\bkiss|hoth|baaho|gale lag|aalingan/i],
        ['rain',    /बारिश|बरसात|भीग|ਮੀਂਹ|વરસાદ|ભીંજ|baarish|barish|varsad|bheeg|\brain/i],
        ['train',   /ट्रेन|रेल|बस में|सफ़र|सफर|ટ્રેન|બસમાં|મુસાફરી|\btrain|\bbus\b|safar/i],
        ['office',  /ऑफिस|ऑफ़िस|दफ्तर|दफ़्तर|बॉस|मीटिंग|ઓફિસ|બોસ|મીટિંગ|office|\bboss|meeting/i],
        ['hotel',   /होटल|रिसॉर्ट|बालकनी|हनीमून|હોટલ|હોટેલ|બાલ્કની|હનીમૂન|hotel|resort|balcony|honeymoon/i],
        ['garba',   /गरबा|डांडिया|नवरात्र|ગરબા|દાંડિયા|નવરાત્ર|garba|dandiya|navratri/i],
        ['candle',  /मोमबत्ती|दीया|अंधेरा|अँधेरा|बिजली चली|મીણબત્તી|અંધારું|દીવો|લાઇટ ગઈ|candle|andhera|light chali/i],
        ['morning', /सुबह|सवेरे|नाश्ता|सवेरा|સવાર|નાસ્તો|subah|savar|morning|nashta/i],
        ['city',    /रात|शहर|चांद|चाँद|રાત|શહેર|ચાંદ|\braat|shehar|night/i],
    ];
    const ROTATE = ['city', 'candle', 'rain', 'hotel', 'morning', 'city'];
    function pickMoods(list) {
        const out = [];
        list.forEach((c, i) => {
            let m = (MOODS.find(([, re]) => re.test(c)) || [])[0];
            if (!m && out[i - 1] === 'hands') m = 'morning';             // nazdeeki ke baad — agli subah
            if (!m || (m === out[i - 1] && m !== 'hands')) m = ROTATE.find(r => r !== out[i - 1] && r !== m) || 'city';
            if (m === 'hands' && out.includes('hands')) m = 'candle';   // fade-to-black ek hi baar
            out.push(m);
        });
        return out;
    }

    function romance(item, o) {
        const L = o.labels, N = NIGHT[o.lang] || NIGHT.hindi;
        const series = item.total > 1, last = !series || item.part >= item.total;
        const num = n => String(n).replace(/\d/g, d => L.digits[d]);
        const partLabel = series ? L.part + ' ' + num(item.part) + '/' + num(item.total) : '';
        const parts = chunks(item.story, 32, 440).slice(0, 10);
        const moods = pickMoods(parts);
        const endMain = last ? L.end : L.next;
        const endSub = last ? L.endSub : L.nextSub.replace('{n}', num((item.part || 1) + 1));
        const scenes = [{ kind: 'hook', say: str(item.title) }]
            .concat(parts.map((p, i) => ({ kind: 'story', idx: i, mood: moods[i], say: p })))
            .concat([{ kind: 'end', say: endMain }]);
        const segments = scenes.map(s => noEmoji(s.say) || '…');
        function tl(timing) {
            const st = scenes.map((s, i) => LEAD + (timing.starts[i] ?? 0));
            const total = LEAD + timing.seconds + TAIL + 0.6;
            const end = i => (i + 1 < st.length ? st[i + 1] : total);
            return { st, end, total };
        }

        // ---- mahaul (background) ----
        function stars(ctx, t, n = 70, alpha = 1) {
            for (let i = 0; i < n; i++) {
                const x = (i * 337) % W, y = (i * 191) % 900 + 60, a = 0.3 + 0.7 * Math.abs(Math.sin(t * 1.5 + i));
                ctx.fillStyle = `rgba(255,240,255,${a * alpha * 0.8})`; ctx.fillRect(x, y, 3, 3);
            }
        }
        function vignette(ctx, c = 'rgba(0,0,0,0.75)') {
            const g = ctx.createRadialGradient(W / 2, H / 2, 400, W / 2, H / 2, 1250);
            g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(1, c); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        }
        function sky(ctx, a = '#0b0620', b = '#2a0f3d', c = '#4a1942') {
            const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, a); g.addColorStop(0.6, b); g.addColorStop(1, c);
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        }
        function moon(ctx, x, y) {
            ctx.save(); ctx.fillStyle = '#fde7f3'; ctx.shadowColor = '#fbcfe8'; ctx.shadowBlur = 60;
            ctx.beginPath(); ctx.arc(x, y, 70, 0, TAU); ctx.fill(); ctx.restore();
            ctx.fillStyle = '#25103a'; ctx.beginPath(); ctx.arc(x + 25, y - 15, 62, 0, TAU); ctx.fill();
        }
        function city(ctx, t, warm = true) {
            sky(ctx); stars(ctx, t); moon(ctx, 820, 380);
            window.ReelParallax?.scene(ctx, t, { kind: 'city', top: 1180, gap: 130, colors: ['#3b1a52', '#26103a', '#120821'], mist: '#7e3a7a', lights: true, speed: 0.6, seed: 3 });
            if (warm) {
                const a = 0.7 + Math.sin(t * 2) * 0.1;
                ctx.save(); ctx.fillStyle = `rgba(255,190,110,${a})`; ctx.shadowColor = '#ffb46b'; ctx.shadowBlur = 40;
                ctx.fillRect(300, 1500, 90, 120); ctx.restore();
                ctx.fillStyle = '#120821'; ctx.fillRect(342, 1500, 6, 120); ctx.fillRect(300, 1557, 90, 6);
                ctx.fillStyle = 'rgba(40,10,30,0.85)'; ctx.beginPath(); ctx.arc(330, 1560, 14, 0, TAU); ctx.fill(); ctx.fillRect(318, 1572, 24, 48);
            }
        }
        function person(ctx, x, base, s, female, rim, dir, standing = false) {
            ctx.save(); ctx.translate(x, base); ctx.scale(s * dir, s);
            ctx.fillStyle = '#0c0610';
            const bodyH = standing ? 520 : 262;
            ctx.beginPath();
            ctx.moveTo(-95, 0); ctx.bezierCurveTo(-110, -bodyH * 0.6, -80, -bodyH * 0.95, 0, -bodyH); ctx.bezierCurveTo(80, -bodyH * 0.95, 105, -bodyH * 0.6, 90, 0); ctx.closePath(); ctx.fill();
            ctx.beginPath(); ctx.arc(0, -bodyH - 58, 52, 0, TAU); ctx.fill();
            if (female) {
                ctx.beginPath(); ctx.arc(-40, -bodyH - 88, 32, 0, TAU); ctx.fill();
                ctx.beginPath(); ctx.moveTo(-50, -bodyH - 58); ctx.quadraticCurveTo(-90, -bodyH + 60, -70, -bodyH + 110); ctx.lineTo(-40, -bodyH + 10); ctx.fill();
            }
            if (rim) {
                ctx.strokeStyle = rim; ctx.lineWidth = 6;
                ctx.beginPath(); ctx.arc(0, -bodyH - 58, 52, -0.9, 0.9); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(78, -bodyH * 0.88); ctx.bezierCurveTo(100, -bodyH * 0.55, 98, -bodyH * 0.3, 90, 0); ctx.stroke();
            }
            ctx.restore();
        }
        function candle(ctx, x, y, t, life = 1) {
            ctx.fillStyle = '#f3e3c3'; ctx.fillRect(x - 22, y, 44, 110);
            ctx.fillStyle = '#3a2a1a'; ctx.fillRect(x - 2, y - 14, 4, 16);
            if (life <= 0) return;
            const fl = 1 + Math.sin(t * 17) * 0.08 + Math.sin(t * 7.3) * 0.06;
            const g = ctx.createRadialGradient(x, y - 40, 10, x, y - 40, 520 * life);
            g.addColorStop(0, `rgba(255,190,100,${0.55 * life})`); g.addColorStop(1, 'rgba(255,150,60,0)');
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            ctx.save(); ctx.translate(x, y - 14); ctx.scale(fl * life, fl * life);
            ctx.fillStyle = '#ffb347'; ctx.beginPath(); ctx.moveTo(0, -70); ctx.quadraticCurveTo(26, -20, 0, 0); ctx.quadraticCurveTo(-26, -20, 0, -70); ctx.fill();
            ctx.fillStyle = '#fff4c2'; ctx.beginPath(); ctx.moveTo(0, -40); ctx.quadraticCurveTo(11, -12, 0, 0); ctx.quadraticCurveTo(-11, -12, 0, -40); ctx.fill();
            ctx.restore();
        }
        function cup(ctx, x, y, steam, t) {
            ctx.fillStyle = '#1c1210'; ctx.beginPath(); ctx.moveTo(x - 34, y - 60); ctx.lineTo(x + 34, y - 60); ctx.lineTo(x + 26, y); ctx.lineTo(x - 26, y); ctx.fill();
            ctx.strokeStyle = '#1c1210'; ctx.lineWidth = 9; ctx.beginPath(); ctx.arc(x + 38, y - 34, 15, -1.3, 1.3); ctx.stroke();
            if (steam) for (let k = 0; k < 2; k++) {
                ctx.strokeStyle = 'rgba(255,230,200,0.25)'; ctx.lineWidth = 5; ctx.beginPath();
                for (let j = 0; j < 12; j++) { const yy = y - 70 - j * 9, xx = x - 10 + k * 20 + Math.sin(t * 3 + j * 0.6 + k) * 8; j ? ctx.lineTo(xx, yy) : ctx.moveTo(xx, yy); }
                ctx.stroke();
            }
        }
        function rain(ctx, t, s, e, text) {
            ctx.fillStyle = '#0a1224'; ctx.fillRect(0, 0, W, H);
            const d = e - s, flash = Math.max(0, 1 - Math.abs(t - (s + d * 0.22)) * 6, 1 - Math.abs(t - (s + d * 0.6)) * 7);
            const g = ctx.createLinearGradient(0, 300, 0, 1500); g.addColorStop(0, '#1b2a4a'); g.addColorStop(1, '#0d1830');
            ctx.fillStyle = g; ctx.fillRect(140, 300, 800, 1150);
            if (flash > 0) { ctx.fillStyle = `rgba(200,220,255,${flash * 0.8})`; ctx.fillRect(140, 300, 800, 1150); }
            ctx.strokeStyle = 'rgba(170,200,255,0.35)'; ctx.lineWidth = 2;
            for (let i = 0; i < 90; i++) {
                const x = 140 + ((i * 97) % 800), y = 300 + ((t * 1400 + i * 211) % 1150);
                ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x - 8, y + 50); ctx.stroke();
            }
            for (let i = 0; i < 40; i++) {
                const x = 160 + ((i * 173) % 760), y = 320 + ((i * 263 + t * (30 + (i % 5) * 25)) % 1100);
                ctx.fillStyle = 'rgba(200,225,255,0.4)'; ctx.beginPath(); ctx.ellipse(x, y, 6, 9, 0, 0, TAU); ctx.fill();
            }
            ctx.strokeStyle = '#2b1d14'; ctx.lineWidth = 34; ctx.strokeRect(140, 300, 800, 1150);
            ctx.lineWidth = 20; ctx.beginPath(); ctx.moveTo(540, 300); ctx.lineTo(540, 1450); ctx.moveTo(140, 875); ctx.lineTo(940, 875); ctx.stroke();
            ctx.fillStyle = '#1a110b'; ctx.fillRect(100, 1450, 880, 50);
            if (/दस्तक|दरवाज|खटखट|બારણ|ખખડ|દરવાજ|darwaz|knock|khatkhat/i.test(text)) {
                const kt = s + d * 0.5;
                for (let k = 0; k < 2; k++) {
                    const p = prog(t, kt + k * 0.45, 0.8);
                    if (p <= 0 || p >= 1) continue;
                    ctx.strokeStyle = `rgba(255,214,150,${1 - p})`; ctx.lineWidth = 6;
                    ctx.beginPath(); ctx.arc(540, 700, 60 + p * 260, 0, TAU); ctx.stroke();
                }
                const a = clamp(prog(t, kt, 0.2)) * clamp(1 - prog(t, kt + 1.6, 0.6));
                if (a > 0) {
                    ctx.save(); ctx.globalAlpha = a; ctx.fillStyle = '#ffd696'; ctx.font = F(76, 700); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                    ctx.fillText(L.knock, 540, 700); ctx.restore();
                }
            }
        }
        function candleRoom(ctx, t) {
            ctx.fillStyle = '#120a08'; ctx.fillRect(0, 0, W, H);
            ctx.fillStyle = '#1e120c'; ctx.fillRect(0, 1250, W, H - 1250);
            candle(ctx, 540, 1110, t);
            ctx.fillStyle = '#2a1a10'; ctx.fillRect(160, 1220, 760, 30);
            cup(ctx, 420, 1220, true, t); cup(ctx, 660, 1220, true, t);
            const lean = Math.sin(t * 0.8) * 4;
            person(ctx, 250 + lean, 1250, 1.25, true, 'rgba(255,170,90,0.75)', 1);
            person(ctx, 830 - lean, 1250, 1.3, false, 'rgba(255,170,90,0.75)', -1);
        }
        function hands(ctx, t, s, e) {
            const d = e - s;
            ctx.fillStyle = '#120a08'; ctx.fillRect(0, 0, W, H);
            const out = prog(t, s + d * 0.55, d * 0.15);
            candle(ctx, 540, 760, t, 1 - out);
            if (out >= 1) {
                for (let j = 0; j < 14; j++) {
                    ctx.fillStyle = `rgba(200,190,180,${0.18 * (1 - j / 14) * clamp(1 - prog(t, s + d * 0.75, d * 0.2))})`;
                    ctx.beginPath(); ctx.arc(540 + Math.sin(t * 2 + j * 0.5) * 20, 740 - j * 22 - (t - s - d * 0.7) * 30, 10 + j, 0, TAU); ctx.fill();
                }
            }
            const p = easeIO(prog(t, s + d * 0.08, d * 0.4));
            const gx = lerp(330, 515, p), bx = lerp(750, 565, p), y = 1000, rim = `rgba(255,170,90,${0.7 * (1 - out)})`;
            ctx.fillStyle = '#0c0610'; ctx.strokeStyle = rim; ctx.lineWidth = 5;
            ctx.beginPath(); ctx.roundRect(-40, y - 38, gx + 40, 76, 38); ctx.fill(); ctx.stroke();
            ctx.beginPath(); ctx.ellipse(gx, y, 52, 40, 0, 0, TAU); ctx.fill();
            for (let k = 0; k < 3; k++) { ctx.strokeStyle = `rgba(255,200,120,${0.8 * (1 - out)})`; ctx.beginPath(); ctx.ellipse(gx - 150 - k * 16, y, 8, 44, 0, 0, TAU); ctx.stroke(); }
            ctx.strokeStyle = rim;
            ctx.beginPath(); ctx.roundRect(bx, y - 42, W + 40 - bx, 84, 40); ctx.fill(); ctx.stroke();
            ctx.beginPath(); ctx.ellipse(bx, y, 56, 44, 0, 0, TAU); ctx.fill();
            ctx.fillStyle = `rgba(0,0,0,${easeIO(prog(t, s + d * 0.6, d * 0.25)) * 0.96})`; ctx.fillRect(0, 0, W, H);
        }
        function morning(ctx, t, s, e, text) {
            const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, '#ffd8a8'); g.addColorStop(0.55, '#f7a26b'); g.addColorStop(1, '#6b3a2a');
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            ctx.save(); ctx.globalCompositeOperation = 'lighter';
            for (let i = 0; i < 5; i++) {
                ctx.fillStyle = `rgba(255,240,200,${0.08 + 0.03 * Math.sin(t + i)})`;
                ctx.beginPath(); ctx.moveTo(80 + i * 70, 150); ctx.lineTo(140 + i * 70, 150); ctx.lineTo(620 + i * 150, 1300); ctx.lineTo(480 + i * 150, 1300); ctx.fill();
            }
            ctx.restore();
            ctx.fillStyle = '#4a2a1c'; ctx.fillRect(0, 1250, W, 50); ctx.fillStyle = '#3a2016'; ctx.fillRect(0, 1300, W, H);
            cup(ctx, 300, 1250, false, t); cup(ctx, 430, 1250, false, t);
            const d = e - s, phone = /मैसेज|फ़ोन|फोन|कॉल|મેસેજ|ફોન|કૉલ|કોલ|message|phone|\bcall/i.test(text);
            const vib = phone && t > s + d * 0.3 && t < s + d * 0.42 ? Math.sin(t * 90) * 5 : 0;
            ctx.fillStyle = '#111'; rr(ctx, 620 + vib, 1180, 300, 70, 16); ctx.fill();
            if (!phone) return;
            ctx.fillStyle = `rgba(120,200,255,${0.6 * prog(t, s + d * 0.3, 0.3)})`; rr(ctx, 630 + vib, 1188, 280, 54, 10); ctx.fill();
            const np = back(prog(t, s + d * 0.35, 0.6));
            if (np > 0) {
                ctx.save(); ctx.translate(W / 2, 560); ctx.scale(np, np);
                ctx.shadowColor = 'rgba(0,0,0,0.3)'; ctx.shadowBlur = 40;
                ctx.fillStyle = 'rgba(255,255,255,0.96)'; rr(ctx, -360, -80, 720, 160, 36); ctx.fill(); ctx.shadowBlur = 0;
                ctx.fillStyle = '#25d366'; rr(ctx, -330, -50, 100, 100, 24); ctx.fill();
                ctx.font = F(54, 400); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('💬', -280, 3);
                ctx.textAlign = 'left'; ctx.fillStyle = '#111'; ctx.font = F(44, 700); ctx.fillText(L.msg, -200, 3);
                ctx.restore();
            }
        }
        function train(ctx, t) {
            ctx.fillStyle = '#100a14'; ctx.fillRect(0, 0, W, H);
            const g = ctx.createLinearGradient(0, 420, 0, 1100); g.addColorStop(0, '#1d1640'); g.addColorStop(1, '#3a1d4a');
            ctx.save(); rr(ctx, 150, 420, 780, 640, 90); ctx.clip();
            ctx.fillStyle = g; ctx.fillRect(150, 420, 780, 640);
            stars(ctx, t, 30);
            for (let i = 0; i < 14; i++) { // bahar gujarti roshni
                const x = 1000 - ((t * 900 + i * 260) % 1300), y = 760 + (i % 4) * 60;
                ctx.fillStyle = `rgba(255,${180 + (i % 3) * 25},120,0.8)`; ctx.fillRect(x, y, 70, 6);
            }
            window.ReelParallax?.scene(ctx, t, { kind: 'hills', top: 900, gap: 50, colors: ['#2a1745', '#1c0f30', '#0e0718'], speed: 8, seed: 5 });
            ctx.restore();
            ctx.strokeStyle = '#2e2236'; ctx.lineWidth = 40; rr(ctx, 150, 420, 780, 640, 90); ctx.stroke();
            ctx.fillStyle = '#1d1424'; ctx.fillRect(0, 1100, W, H);
            const bob = Math.sin(t * 9) * 3;
            ctx.save(); ctx.translate(0, bob);
            person(ctx, 330, 1330, 1.15, true, 'rgba(180,160,255,0.55)', 1);
            person(ctx, 760, 1330, 1.2, false, 'rgba(180,160,255,0.55)', -1);
            ctx.restore();
        }
        function office(ctx, t) {
            sky(ctx, '#05070f', '#0b1222', '#111a2e');
            for (let i = 0; i < 60; i++) { // khidki ke bahar imaaratein
                const x = (i * 97) % W, y = 300 + ((i * 53) % 500);
                ctx.fillStyle = `rgba(255,220,150,${0.15 + 0.25 * Math.abs(Math.sin(i * 1.7 + t * 0.2))})`; ctx.fillRect(x, y, 16, 22);
            }
            ctx.fillStyle = '#0a0d16'; ctx.fillRect(0, 0, W, 260); ctx.fillRect(0, 900, W, H);
            ctx.fillStyle = '#161b2b'; ctx.fillRect(0, 1180, W, 40);
            // monitor + lamp
            ctx.fillStyle = '#0d1220'; rr(ctx, 360, 900, 360, 230, 14); ctx.fill();
            const mg = ctx.createRadialGradient(540, 1015, 20, 540, 1015, 420); mg.addColorStop(0, 'rgba(110,170,255,0.35)'); mg.addColorStop(1, 'rgba(110,170,255,0)');
            ctx.fillStyle = mg; ctx.fillRect(0, 600, W, 900);
            ctx.fillStyle = 'rgba(140,190,255,0.85)'; rr(ctx, 378, 918, 324, 194, 8); ctx.fill();
            ctx.fillStyle = '#0d1220'; ctx.fillRect(525, 1130, 30, 50);
            const lg = ctx.createRadialGradient(860, 1000, 10, 860, 1000, 380); lg.addColorStop(0, 'rgba(255,200,120,0.45)'); lg.addColorStop(1, 'rgba(255,200,120,0)');
            ctx.fillStyle = lg; ctx.fillRect(400, 600, 680, 800);
            ctx.strokeStyle = '#1a1f2e'; ctx.lineWidth = 12; ctx.beginPath(); ctx.moveTo(860, 1180); ctx.lineTo(900, 1040); ctx.lineTo(840, 960); ctx.stroke();
            ctx.fillStyle = '#ffcf8a'; ctx.beginPath(); ctx.moveTo(800, 990); ctx.lineTo(880, 930); ctx.lineTo(900, 990); ctx.fill();
            person(ctx, 210, 1400, 1.2, true, 'rgba(140,190,255,0.6)', 1);
            person(ctx, 900, 1400, 1.25, false, 'rgba(255,200,120,0.6)', -1);
        }
        function hotel(ctx, t) {
            sky(ctx, '#0b0620', '#3a1240', '#6b2048'); stars(ctx, t); moon(ctx, 260, 360);
            window.ReelParallax?.scene(ctx, t, { kind: 'city', top: 1000, gap: 110, colors: ['#4a1d4f', '#2c1036', '#160822'], mist: '#a04a7a', lights: true, speed: 0.4, seed: 7 });
            ctx.fillStyle = '#0c0610'; ctx.fillRect(0, 1330, W, H); // balcony
            ctx.strokeStyle = '#0c0610'; ctx.lineWidth = 12;
            ctx.beginPath(); ctx.moveTo(0, 1180); ctx.lineTo(W, 1180); ctx.stroke();
            for (let x = 30; x < W; x += 70) { ctx.lineWidth = 8; ctx.beginPath(); ctx.moveTo(x, 1180); ctx.lineTo(x, 1330); ctx.stroke(); }
            const sway = Math.sin(t * 0.7) * 6;
            person(ctx, 450 + sway, 1500, 0.95, true, 'rgba(255,170,200,0.6)', -1, true);
            person(ctx, 610 - sway, 1500, 1.0, false, 'rgba(255,170,200,0.6)', 1, true);
        }
        function garba(ctx, t) {
            sky(ctx, '#12041f', '#2c0838', '#4b0d3a');
            const cols = ['#f97316', '#facc15', '#ec4899', '#22d3ee', '#a3e635'];
            for (let r = 0; r < 4; r++) { // jhoolti light ki ladiyan
                const y0 = 300 + r * 140;
                for (let i = 0; i < 18; i++) {
                    const x = i * 64 + ((r % 2) * 32), y = y0 + Math.sin(i / 17 * Math.PI) * 60;
                    const a = 0.5 + 0.5 * Math.abs(Math.sin(t * 3 + i + r));
                    ctx.save(); ctx.fillStyle = cols[(i + r) % 5]; ctx.globalAlpha = a; ctx.shadowColor = cols[(i + r) % 5]; ctx.shadowBlur = 20;
                    ctx.beginPath(); ctx.arc(x, y, 8, 0, TAU); ctx.fill(); ctx.restore();
                }
            }
            for (let i = 0; i < 26; i++) { // bokeh
                const x = (i * 211 + t * 20) % W, y = 900 + ((i * 137) % 600), rad = 30 + (i % 4) * 25;
                const g = ctx.createRadialGradient(x, y, 0, x, y, rad); g.addColorStop(0, cols[i % 5] + '55'); g.addColorStop(1, cols[i % 5] + '00');
                ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, rad, 0, TAU); ctx.fill();
            }
            ctx.fillStyle = '#0c0610'; ctx.fillRect(0, 1520, W, H);
            // ghoomti jodi
            const a = t * 1.2;
            [[0, true], [Math.PI, false]].forEach(([ph, f]) => {
                const x = 540 + Math.cos(a + ph) * 150, sc = 0.9 + Math.sin(a + ph) * 0.06;
                person(ctx, x, 1560, sc, f, 'rgba(250,204,21,0.55)', Math.cos(a + ph) > 0 ? -1 : 1, true);
            });
        }

        function subtitle(ctx, sc, s, e, t) {
            const Ls = fitLayout(ctx, sc.say, 780, 430, 48, 36, 600, SANS, 1.5);
            const h = Ls.h + 70, y = 1450 - h;
            const a = ease(prog(t, s + 0.15, 0.35)) * clamp((e - t) / 0.3);
            ctx.save(); ctx.globalAlpha = a;
            ctx.fillStyle = sc.mood === 'morning' ? 'rgba(40,16,8,0.62)' : 'rgba(10,4,14,0.72)';
            rr(ctx, 90, y, 860, h, 30); ctx.fill();
            drawWords(ctx, Ls, -20, y + 35, (t - s - 0.2) / Math.max(0.8, (e - s) * 0.85) * Ls.words.length, '#fff', 'rgba(0,0,0,0.6)');
            ctx.restore();
        }

        function frame(ctx, timing, t) {
            const T = tl(timing);
            let si = 0;
            for (let i = 0; i < scenes.length; i++) if (t >= T.st[i]) si = i;
            if (t < T.st[1]) si = 0;
            const sc = scenes[si];
            if (sc.kind === 'hook') {
                city(ctx, t, false);
                const beat = Math.pow(Math.max(0, Math.sin(t * 7.5)), 8);
                ctx.fillStyle = `rgba(190,18,60,${0.18 * beat})`; ctx.fillRect(0, 0, W, H);
                vignette(ctx);
                const tp = 0.94 + 0.06 * back(prog(t, 0.0, 0.4));
                ctx.save(); ctx.translate(W / 2, 250); ctx.scale(tp, tp); pill(ctx, series ? '❤️ ' + partLabel : L.adult, 0, 0, 36, N.glow, '#fff', 30, 70); ctx.restore();
                const hookHeadline = str(item.title) || str(item.story).slice(0, 80) || L.adult;
                const Lt = fitLayout(ctx, hookHeadline, 880, 560, 90, 50, 700, SERIF, 1.3);
                const span = Math.max(1.2, (T.st[1] - 0.3) * 0.8);
                drawWords(ctx, Lt, 0, 820 - Lt.h / 2, t < 0.25 ? 999 : ((t - 0.15) / span * Lt.words.length), '#fff', N.glow);
                ctx.save(); ctx.globalAlpha = 0.88 + 0.12 * ease(prog(t, 0.2, 0.4)); ctx.fillStyle = '#fde68a'; ctx.font = F(40, 600);
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(L.watch, W / 2, 1250); ctx.restore();
            } else if (sc.kind === 'story') {
                const s = T.st[si], e = T.end(si), z = 1 + (t - s) * 0.01;
                ctx.save(); ctx.translate(W / 2, H / 2); ctx.scale(z, z); ctx.translate(-W / 2, -H / 2);
                ({
                    city: () => city(ctx, t, true), rain: () => rain(ctx, t, s, e, sc.say), candle: () => candleRoom(ctx, t),
                    hands: () => hands(ctx, t, s, e), morning: () => morning(ctx, t, s, e, sc.say), train: () => train(ctx, t),
                    office: () => office(ctx, t), hotel: () => hotel(ctx, t), garba: () => garba(ctx, t),
                }[sc.mood] || (() => city(ctx, t, true)))();
                ctx.restore();
                vignette(ctx, sc.mood === 'morning' ? 'rgba(60,20,0,0.45)' : 'rgba(0,0,0,0.75)');
                ctx.save(); ctx.globalAlpha = 0.92;
                pill(ctx, series ? '❤️ ' + partLabel + ' • ' + o.brand : '❤️ ' + o.brand, W / 2, 196, 30, N.glow + 'dd', '#fff', 26, 58);
                ctx.restore();
                subtitle(ctx, sc, s, e, t);
            } else { // ant
                const s = T.st[si];
                ctx.fillStyle = '#07030b'; ctx.fillRect(0, 0, W, H);
                stars(ctx, t, 40, 0.5); vignette(ctx);
                const Lt = fitLayout(ctx, str(item.title), 860, 300, 58, 40, 700, SERIF, 1.35);
                drawWords(ctx, Lt, 0, 480, 999, N.soft, N.glow);
                const bp = back(prog(t, s + 0.2, 0.5));
                ctx.save(); ctx.translate(W / 2, 920); ctx.scale(bp, bp);
                ctx.shadowColor = N.glow; ctx.shadowBlur = 40 + Math.sin(t * 4) * 15;
                pill(ctx, last ? '❤️ ' + o.brand : endSub, 0, 0, 50, N.glow, '#fff', 44, 104); ctx.restore();
                const Le = fitLayout(ctx, endMain, 820, 180, 46, 34, 600, SANS, 1.4);
                ctx.save(); ctx.globalAlpha = ease(prog(t, s + 0.6, 0.5)); drawWords(ctx, Le, 0, 1040, 999, '#fde68a'); ctx.restore();
                const fp = back(prog(t, s + 1.0, 0.5)), k = 1 + Math.sin(t * 5) * 0.04;
                ctx.save(); ctx.translate(W / 2, 1300); ctx.scale(fp * k, fp * k);
                pill(ctx, L.followBtn, 0, 0, 46, '#fff', N.glow, 44, 100); ctx.restore();
            }
            const cuts = scenes.map((_, i) => T.st[i]).filter((x, i) => i > 0);
            window.ReelFx?.at(ctx, t, cuts, 'film', { dur: 0.6, color: N.glow });
        }
        return { scenes, segments, tl, frame };
    }

    function build(item, opts = {}) {
        const lang = LABELS[opts.lang] ? opts.lang : 'hindi';
        const o = { kind: opts.kind || 'salah', lang, brand: str(opts.brand) || '', labels: Object.assign({}, LABELS[lang], opts.labels || {}) };
        const v = (o.kind === 'romance' ? romance : salah)(item, o);
        return {
            segments: v.segments,
            estimate: () => estimate(v.segments),
            total: timing => v.tl(timing).total,
            frame: (ctx, timing, t) => v.frame(ctx, timing, t),
            /** Thumbnail: hook ka frame (title poora dikhe). */
            cover(timing) {
                const c = document.createElement('canvas'); c.width = W; c.height = H;
                const ctx = c.getContext('2d');
                const tm = timing || estimate(v.segments);
                const t = Math.max(0.5, Math.min(LEAD + (tm.starts[1] ?? 2) - 0.25, 2.6));
                window.ReelEncoder?.prep(ctx, c);
                v.frame(ctx, tm, t);
                return c.toDataURL('image/jpeg', 0.9);
            },
        };
    }

    return { build, LEAD, LABELS };
})();
</script>
