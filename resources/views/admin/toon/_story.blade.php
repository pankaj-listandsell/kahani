{{--
    📜 Katha (it.style = 'story') — poori video ek kahani: sawaal (hook) → rahasya ki or → drishya-dar-drishya katha
    → (upay) → seekh. Point-wise list nahi.
    Kirdaar = ReelDeities (bhagwan + aam log, vector SVG). Har drishya (item):
        scene   temple | home | village | forest | river | kailash | devlok | night | sunrise
        cast    1-3 kirdaar keys · speaker (bolne wala, speech bubble) · action talk|enter|appear|bless|pray|walk
        type    story | upay (points = 1-3 kadam, card par)
    Toon engine: STYLES.story = ToonStoryFactory(helpers) → { bg, intro, overview, item, outro, cover }.
    Background har segment khud banata hai (camera zoom ke andar) — isliye bg() khaali hai.
    Subtitle (Y.sub), tag aur soochna engine likhta hai; yahan ka content 230…1320 ke beech.
--}}
<script>
window.ToonStoryFactory = function (h) {
    const { K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme,
            effect, mandala, GOLD, background, kahaniBg } = h;
    const TAU = Math.PI * 2, GY = 1240;
    const D = () => window.ReelDeities;
    function rng(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }
    const FLAKES = (() => { const r = rng(313); return Array.from({ length: 60 }, () => ({ x: r(), y: r(), s: r(), p: r() * TAU, v: 0.4 + r() })); })();
    const WORD = {
        upay:   { hindi: '✨ उपाय', gujarati: '✨ ઉપાય', english: '✨ Upay' },
        moral:  { hindi: '🙏 सीख', gujarati: '🙏 શીખ', english: '🙏 Lesson' },
        secret: { hindi: '🔍 रहस्य', gujarati: '🔍 રહસ્ય', english: '🔍 The secret' },
    };
    const word = (k, lang) => WORD[k][lang] || WORD[k].hindi;
    const isDeity = key => !!(D() && D().info(key) && D().info(key).type === 'deity');
    const charName = (it, key) => (it.characters && it.characters[key]) || (D() && D().info(key) ? D().info(key).name : key);
    const castOf = it => {
        const all = [];
        (it.items || []).forEach(x => (x.cast || []).forEach(k => { if (!all.includes(k)) all.push(k); }));
        return all;
    };
    const mainDeity = it => (it.deity && it.deity !== 'none') ? it.deity : castOf(it).find(isDeity) || null;
    const mainHuman = it => { const h = castOf(it).filter(k => !isDeity(k)); return h.find(k => k === 'boy' || k === 'girl') || h[0] || null; };   // sawaal poochne wala: bachcha pehle

    // =====================================================================
    //  🏞 Drishya ke background
    // =====================================================================
    function puffs(ctx, x, y, s, col) {
        ctx.fillStyle = col;
        [[0, 0, 60], [55, -22, 48], [105, 4, 52], [-52, 8, 44], [40, 22, 50]].forEach(([dx, dy, r]) => {
            ctx.beginPath(); ctx.arc(x + dx * s, y + dy * s, r * s, 0, TAU); ctx.fill();
        });
    }
    function darkFloor(ctx, top, c0, c1 = '#07050a') {
        const g = ctx.createLinearGradient(0, top, 0, H);
        g.addColorStop(0, c0); g.addColorStop(0.3, c1); g.addColorStop(1, '#050308');
        ctx.fillStyle = g; ctx.fillRect(0, top, W, H - top);
    }
    function homeBg(ctx, it, t) {
        const wall = ctx.createLinearGradient(0, 0, 0, GY);
        wall.addColorStop(0, '#7a3b2a'); wall.addColorStop(0.5, '#b8613e'); wall.addColorStop(1, '#d9894f');
        ctx.fillStyle = wall; ctx.fillRect(0, 0, W, GY);
        // Khidki (baayein) — bahar shaam ka aasmaan
        ctx.save();
        ctx.fillStyle = '#4a2416'; ctx.fillRect(90, 330, 300, 380);
        const sky = ctx.createLinearGradient(0, 350, 0, 690);
        sky.addColorStop(0, '#2b2a6b'); sky.addColorStop(1, '#f39a5b');
        ctx.fillStyle = sky; ctx.fillRect(110, 350, 260, 340);
        glowDisc(ctx, 300, 560, 90, '#fff1c1', 0.6);
        ctx.strokeStyle = '#4a2416'; ctx.lineWidth = 12; ctx.beginPath(); ctx.moveTo(240, 350); ctx.lineTo(240, 690); ctx.moveTo(110, 520); ctx.lineTo(370, 520); ctx.stroke();
        const sway = Math.sin(t * 0.9) * 8;
        ctx.fillStyle = '#c2364a';
        ctx.beginPath(); ctx.moveTo(80, 320); ctx.quadraticCurveTo(150 + sway, 520, 120, 730); ctx.lineTo(80, 730); ctx.fill();
        ctx.beginPath(); ctx.moveTo(400, 320); ctx.quadraticCurveTo(330 + sway, 520, 360, 730); ctx.lineTo(400, 730); ctx.fill();
        ctx.restore();
        // Pooja kona (daayein): lakdi ki shelf + chhota mandir + diya
        ctx.save();
        ctx.fillStyle = '#5a2e18'; ctx.fillRect(660, 760, 340, 26);
        ctx.fillStyle = '#e9b04a'; ctx.strokeStyle = '#8a5a14'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(720, 760); ctx.lineTo(720, 600); ctx.lineTo(830, 520); ctx.lineTo(940, 600); ctx.lineTo(940, 760); ctx.closePath(); ctx.fill(); ctx.stroke();
        ctx.fillStyle = '#7a1f12'; ctx.beginPath(); ctx.roundRect(775, 620, 110, 140, [50, 50, 0, 0]); ctx.fill();
        ctx.fillStyle = '#ffd36b'; ctx.font = K.font(64); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('ॐ', 830, 690);
        const fl = 1 + 0.12 * Math.sin(t * 13);
        glowDisc(ctx, 700, 730, 110, '#ffb347', 0.55);
        ctx.fillStyle = '#b45309'; ctx.beginPath(); ctx.ellipse(700, 752, 28, 10, 0, 0, TAU); ctx.fill();
        ctx.save(); ctx.translate(700, 746); ctx.scale(1, fl);
        ctx.fillStyle = '#fde68a'; ctx.beginPath(); ctx.moveTo(0, -36); ctx.quadraticCurveTo(14, -10, 0, 0); ctx.quadraticCurveTo(-14, -10, 0, -36); ctx.fill();
        ctx.restore();
        ctx.restore();
        // Toran (aam ke patte + genda) — upar halka jhoolta
        ctx.save();
        ctx.strokeStyle = '#6b3a14'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(0, 250); ctx.quadraticCurveTo(540, 300, W, 250); ctx.stroke();
        for (let i = 0; i <= 18; i++) {
            const x = i * 60, y = 250 + Math.sin((x / W) * Math.PI) * 50, sw = Math.sin(t * 1.5 + i) * 0.12;
            ctx.save(); ctx.translate(x, y); ctx.rotate(sw);
            if (i % 2) { ctx.fillStyle = '#2f8a3c'; ctx.beginPath(); ctx.moveTo(-12, 0); ctx.quadraticCurveTo(0, 70, 12, 0); ctx.fill(); }
            else { ctx.fillStyle = '#ff9d1a'; ctx.beginPath(); ctx.arc(0, 16, 14, 0, TAU); ctx.fill(); ctx.fillStyle = '#ffc21a'; ctx.beginPath(); ctx.arc(0, 16, 6, 0, TAU); ctx.fill(); }
            ctx.restore();
        }
        ctx.restore();
        // Farsh + rangoli
        darkFloor(ctx, GY - 20, '#6b3a1c', '#2a160c');
        ctx.save(); ctx.translate(540, GY + 60); ctx.scale(1, 0.32); ctx.rotate(t * 0.05);
        ['#e0443e', '#ffd23f', '#2fae5c', '#5ec8ff'].forEach((c, k) => {
            ctx.fillStyle = rgba(c, 0.55);
            for (let i = 0; i < 8; i++) { ctx.rotate(TAU / 8); ctx.beginPath(); ctx.ellipse(0, -(150 - k * 34), 26 - k * 4, 56 - k * 10, 0, 0, TAU); ctx.fill(); }
        });
        ctx.restore();
    }
    function kailashBg(ctx, it, t) {
        const g = ctx.createLinearGradient(0, 0, 0, GY);
        g.addColorStop(0, '#141f4a'); g.addColorStop(0.55, '#4b6db8'); g.addColorStop(1, '#c9daf2');
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        FLAKES.slice(0, 30).forEach(f => { ctx.globalAlpha = 0.5 * (0.5 + 0.5 * Math.sin(t * 2 + f.p)); ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(f.x * W, f.y * 500, 1.5 + f.s * 2, 0, TAU); ctx.fill(); });
        ctx.globalAlpha = 1;
        glowDisc(ctx, 540, 640, 380, '#ffffff', 0.18);
        // Bada Kailash parvat
        ctx.fillStyle = '#5d74a8'; ctx.beginPath(); ctx.moveTo(140, GY); ctx.lineTo(540, 470); ctx.lineTo(940, GY); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#7f95c6'; ctx.beginPath(); ctx.moveTo(540, 470); ctx.lineTo(940, GY); ctx.lineTo(600, GY); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#f4f8ff'; ctx.beginPath(); ctx.moveTo(540, 470); ctx.lineTo(650, 640); ctx.lineTo(600, 620); ctx.lineTo(560, 660); ctx.lineTo(520, 615); ctx.lineTo(470, 650); ctx.lineTo(430, 640); ctx.closePath(); ctx.fill();
        ctx.save(); ctx.globalAlpha = 0.25 + 0.1 * Math.sin(t * 1.5); ctx.fillStyle = '#fff6d0'; ctx.font = K.font(90); ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('ॐ', 540, 780); ctx.restore();
        const P = window.ReelParallax;
        if (P) P.scene(ctx, t, { kind: 'mountains', top: 1020, gap: 50, colors: ['#9fb3dc', '#8299c9', '#6a80b5'], mist: '#dfe9f8', speed: 0.3, seed: 12 });
        // Barf girti
        FLAKES.forEach(f => {
            const y = ((f.y * 1300 + t * 60 * f.v) % 1300), x = f.x * W + Math.sin(t + f.p) * 30;
            ctx.fillStyle = 'rgba(255,255,255,0.85)'; ctx.beginPath(); ctx.arc(x, y, 2 + f.s * 4, 0, TAU); ctx.fill();
        });
        const fg = ctx.createLinearGradient(0, GY - 30, 0, H);
        fg.addColorStop(0, '#eef4fc'); fg.addColorStop(0.18, '#7e93bd'); fg.addColorStop(0.45, '#1a2340'); fg.addColorStop(1, '#070a14');
        ctx.fillStyle = fg; ctx.beginPath(); ctx.moveTo(0, GY - 20);
        for (let x = 0; x <= W; x += 40) ctx.lineTo(x, GY - 20 + Math.sin(x / 80) * 10);
        ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();
    }
    /** Do hex rang milao (k = 0 → a, 1 → b). */
    const hexRgb = c => [1, 3, 5].map(i => parseInt(c.slice(i, i + 2), 16) || 0);
    const mix = (a, b, k) => { const A = hexRgb(a), B = hexRgb(b); return '#' + A.map((v, i) => Math.round(v + (B[i] - v) * k).toString(16).padStart(2, '0')).join(''); };
    /** Har video ka apna look (0-3) — drishya/kirdaar/theme se, isliye Hindi-Gujarati dono me same. it.look de do to wahi. */
    const lookOf = it => {
        if (Number.isInteger(it.look)) return ((it.look % 4) + 4) % 4;
        const s = (it.theme || '') + '|' + (it.deity || '') + '|' + (it.items || []).map(x => (x.scene || '') + (x.cast || []).join(',')).join('/');
        let h = 7; for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
        return h % 4;
    };
    function devlokBg(ctx, it, t) {
        // Theme ke rang me swarg (crimson = laal, royal = neela, peacock = hara-neela…) — har bhagwan ki video alag dikhe
        const th = theme(it);
        const g = ctx.createLinearGradient(0, 0, 0, GY);
        g.addColorStop(0, th.sky[1]); g.addColorStop(0.5, mix(th.sky[2], '#ffffff', 0.22)); g.addColorStop(1, mix(th.accent, '#fff3d6', 0.35));
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        ctx.save(); ctx.translate(540, 560); ctx.rotate(t * 0.06);
        ctx.fillStyle = rgba(mix(th.moon, '#ffffff', 0.2), 0.10);
        for (let k = 0; k < 20; k++) { ctx.rotate(TAU / 20); ctx.beginPath(); ctx.moveTo(-40, 0); ctx.lineTo(0, -1400); ctx.lineTo(40, 0); ctx.fill(); }
        ctx.restore();
        glowDisc(ctx, 540, 560, 420, '#fff1c1', 0.45);
        mandala(ctx, 540, 560, 330, t * 0.5, '#fff1c1', 0.18, 1);
        [[0.35, 380, 1.1, 14], [0.8, 520, 0.9, 9], [0.15, 700, 1.3, 11], [0.65, 860, 1.0, 7]].forEach(([x0, y, s, sp], i) => {
            const x = ((x0 * (W + 500) + t * sp) % (W + 500)) - 250;
            puffs(ctx, x, y, s, rgba(mix('#fff0d7', th.moon, 0.5), i % 2 ? 0.55 : 0.45));
        });
        // Baadalon ka farsh (neeche gehra — subtitle saaf padhe)
        const cloud = mix('#fff6e8', th.accent, 0.12);
        for (let i = -1; i < 9; i++) puffs(ctx, i * 140 + Math.sin(t * 0.4 + i) * 10, GY - 10 + (i % 2) * 18, 1.25, cloud);
        darkFloor(ctx, GY + 50, mix(th.sky[2], '#000000', 0.25), th.floor[0]);
        for (let i = -1; i < 9; i++) puffs(ctx, i * 140 + 70 + Math.sin(t * 0.5 + i) * 10, GY + 40, 0.7, rgba(cloud, 0.35));
    }
    const KAHANI_OF = { forest: 'walk', village: 'village', river: 'river', night: 'night', sunrise: 'sunrise' };
    const imgReady = img => !!(img && img.complete && img.naturalWidth > 0);
    function sceneBg(ctx, it, scene, t, local = 0, imgEl = null) {
        if (imgReady(imgEl)) {
            const z = 1.03 + 0.06 * clamp(local / 8);
            const s = Math.max(W / imgEl.naturalWidth, H / imgEl.naturalHeight) * z;
            const dw = imgEl.naturalWidth * s, dh = imgEl.naturalHeight * s;
            ctx.save();
            ctx.drawImage(imgEl, (W - dw) / 2, (H - dh) / 2, dw, dh);
            const top = ctx.createLinearGradient(0, 0, 0, 520);
            top.addColorStop(0, 'rgba(10,6,14,0.62)'); top.addColorStop(1, 'rgba(10,6,14,0)');
            ctx.fillStyle = top; ctx.fillRect(0, 0, W, 520);
            darkFloor(ctx, GY - 30, 'rgba(16,10,20,0.72)', 'rgba(6,4,10,0.92)');
            ctx.restore();
            return;
        }
        if (scene === 'home') return homeBg(ctx, it, t);
        if (scene === 'kailash') return kailashBg(ctx, it, t);
        if (scene === 'devlok') return devlokBg(ctx, it, t);
        if (KAHANI_OF[scene] && kahaniBg) return kahaniBg(ctx, it, t, { item: { scene: KAHANI_OF[scene] }, local });
        return background(ctx, Object.assign(Object.create(it), { setting: 'temple' }), t);
    }

    // =====================================================================
    //  🎭 Kirdaar, bubble, camera
    // =====================================================================
    const slots = n => n <= 1 ? [540] : n === 2 ? [320, 760] : [215, 540, 865];
    /** Sir ka upar ka hissa (bachche SVG me 0.86 scale par hain) */
    const headTop = (key, hgt) => hgt * (key === 'boy' || key === 'girl' ? 0.84 : 0.98);
    const heightOf = (key, n) => (isDeity(key) ? 640 : 560) * (n >= 3 ? 0.86 : 1);

    function bubble(ctx, text, x, headY, p, { think = false, minY = 330 } = {}) {
        if (p <= 0.01 || !K.str(text).trim()) return;
        ctx.save();
        ctx.font = K.font(46);
        const tw = Math.min(560, ctx.measureText(text).width + 70), lines = ctx.measureText(text).width > 500 ? 2 : 1;
        const bw = Math.max(think ? 120 : 170, tw), bh = lines === 2 ? 150 : 100;
        const bx = clamp(x, 70 + bw / 2, W - 70 - bw / 2), by = Math.max(minY + bh / 2, headY - 60 - bh / 2);
        ctx.translate(x, headY - 20); ctx.scale(easeBack(p), easeBack(p)); ctx.translate(-x, -(headY - 20));
        ctx.shadowColor = 'rgba(0,0,0,0.35)'; ctx.shadowBlur = 24; ctx.shadowOffsetY = 8;
        ctx.fillStyle = '#fffaf0';
        ctx.beginPath(); ctx.roundRect(bx - bw / 2, by - bh / 2, bw, bh, 44); ctx.fill();
        if (think) {
            [[0.55, 18], [0.8, 11]].forEach(([k, r]) => { ctx.beginPath(); ctx.arc(lerp(bx, x, k), lerp(by + bh / 2, headY - 10, k), r, 0, TAU); ctx.fill(); });
        } else {
            ctx.beginPath(); ctx.moveTo(clamp(x, bx - bw / 2 + 40, bx + bw / 2 - 40) - 22, by + bh / 2 - 4);
            ctx.lineTo(x, headY - 14); ctx.lineTo(clamp(x, bx - bw / 2 + 40, bx + bw / 2 - 40) + 22, by + bh / 2 - 4); ctx.fill();
        }
        ctx.shadowColor = 'transparent';
        textBox(ctx, text, bx, by, bw - 50, bh - 24, 46, '#2a1608', { minSize: 26 });
        ctx.restore();
    }
    function namePill(ctx, it, key, x, headY, p) {
        if (p <= 0.01) return;
        pill(ctx, charName(it, key), x, headY - 40, { bg: 'rgba(15,9,6,0.72)', fg: '#ffe6a8', border: rgba(theme(it).accent, 0.9), size: 34, scale: easeBack(p) });
    }
    /** Kirdaar ek drishya me: aana (slide / divya prakat), bolna (uchhal), chalna. Lauta: { x, headY } har key ka. */
    function drawCast(ctx, it, item, local, dur, t, { prev = [], names = false } = {}) {
        const R = D(), cast = (item && item.cast) || [];
        const out = {};
        if (!R || !cast.length) return out;
        const xs = slots(cast.length), act = item.action || 'talk', speaker = item.speaker;
        const order = cast.map((k, i) => i).sort((a, b) => (cast[a] === speaker) - (cast[b] === speaker));   // bolne wala sabse aage
        order.forEach(i => {
            const key = cast[i], hgt = heightOf(key, cast.length) * (key === speaker ? 1.04 : 1);
            let x = xs[i], y = GY, alpha = 1, scale = 1;
            const fresh = !prev.includes(key);
            const delay = 0.12 + i * 0.18;
            const deityAppear = isDeity(key) && (act === 'appear' || (fresh && act !== 'walk'));
            if (deityAppear) {
                const p = clamp((local - delay) / 0.9);
                alpha = easeOut(p); scale = lerp(0.7, 1, easeBack(p));
                if (p < 1) {
                    glowDisc(ctx, x, GY - hgt * 0.55, hgt * 0.75 * (0.6 + p), '#fff1c1', 0.85 * (1 - p * 0.6));
                    mandala(ctx, x, GY - hgt * 0.62, hgt * 0.5, t, '#ffe6a6', 0.6 * (1 - p), easeOut(p * 1.4));
                }
            } else if (fresh || act === 'enter') {
                const p = easeOut((local - delay) / 0.8), from = x < 540 ? -260 : x > 540 ? W + 260 : -260;
                x = lerp(from, x, p); y = GY - (p < 1 ? Math.abs(Math.sin(local * 9)) * 14 : 0);
            }
            if (act === 'walk') { x += lerp(-60, 60, clamp(local / Math.max(1, dur))); y = GY - Math.abs(Math.sin(local * 8)) * 12; }
            const talking = key === speaker && local > 0.5 && local < dur - 0.3;
            if (talking) y -= Math.abs(Math.sin(local * 7.5)) * 9;
            if (act === 'pray' && !isDeity(key)) y += Math.sin(local * 2) * 3;
            if (act === 'bless' && isDeity(key)) glowDisc(ctx, x, GY - hgt * 0.6, hgt * 0.7, '#ffe08a', 0.35 + 0.15 * Math.sin(t * 3));
            ctx.save();
            if (scale !== 1) { ctx.translate(x, GY); ctx.scale(scale, scale); ctx.translate(-x, -GY); }
            ctx.fillStyle = 'rgba(0,0,0,0.25)'; ctx.beginPath(); ctx.ellipse(x, GY + 4, hgt * 0.17, 14, 0, 0, TAU); ctx.fill();
            R.draw(ctx, key, x, y, hgt, { t: t + i, alpha, float: !talking });
            ctx.restore();
            out[key] = { x, headY: GY - headTop(key, hgt) };
            if (names) namePill(ctx, it, key, x, out[key].headY, (local - delay - 0.5) / 0.4);
        });
        if (act === 'bless') {
            const d = cast.find(isDeity);
            if (d && out[d]) effect(ctx, 'sparkles', out[d].x, GY - 400, local, t, GOLD);
        }
        return out;
    }
    /** Camera: dheere bolne wale ki taraf zoom (cinematic push-in). */
    function camera(ctx, local, dur, fx, fn) {
        const k = easeInOut(clamp(local / Math.max(1, dur)));
        const s = 1 + 0.06 * k, px = lerp(540, fx, 0.6), py = 900;
        ctx.save();
        ctx.translate(px, py); ctx.scale(s, s); ctx.translate(-px, -py);
        fn();
        ctx.restore();
    }
    function cut(ctx, local) {   // drishya badalne par film jaisa halka andhera
        const a = clamp(1 - local / 0.35);
        if (a <= 0) return;
        ctx.fillStyle = `rgba(0,0,0,${0.85 * a})`; ctx.fillRect(0, 0, W, H);
    }
    function caption(ctx, it, text, local, dur) {
        const a = Math.min(easeOut((local - 0.3) / 0.4), clamp((Math.min(dur, 3.2) - local) / 0.5));
        if (a <= 0.01 || !K.str(text).trim()) return;
        pill(ctx, '✦ ' + text + ' ✦', 540, Y.header, { bg: 'rgba(15,9,6,0.6)', fg: '#fff3d6', border: rgba(theme(it).accent, 0.8), size: 36, alpha: a });
    }
    function shade(ctx, a) { ctx.fillStyle = `rgba(10,6,20,${a})`; ctx.fillRect(0, 0, W, H); }

    // =====================================================================
    //  Segments
    // =====================================================================
    const firstScene = it => (it.items && it.items[0] && it.items[0].scene) || 'temple';
    function bigQuestion(ctx, it, local, t, cy = 560) {
        const q = K.str(it.question_hook).trim() || K.str(it.title);
        // Peeche bada ghoomta "?"
        ctx.save();
        ctx.translate(540, cy + 30); ctx.rotate(Math.sin(t * 0.8) * 0.06);
        ctx.font = K.font(720); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.globalAlpha = 0.16 * easeOut(local / 0.6); ctx.fillStyle = theme(it).accent; ctx.fillText('?', 0, 0);
        ctx.restore();
        const p = easeBack((local - 0.15) / 0.5);
        if (p > 0.01) {
            ctx.save(); ctx.translate(540, cy); ctx.scale(p, p); ctx.translate(-540, -cy);
            ctx.fillStyle = 'rgba(12,8,22,0.62)'; ctx.beginPath(); ctx.roundRect(70, cy - 170, 940, 340, 46); ctx.fill();
            ctx.strokeStyle = rgba(theme(it).accent, 0.9); ctx.lineWidth = 4; ctx.stroke();
            textBox(ctx, q, 540, cy, 860, 300, 92, '#ffffff', { minSize: 46, shadow: 'rgba(255,190,80,0.7)' });
            ctx.restore();
        }
        pill(ctx, word('secret', it.lang), 540, cy - 210, { bg: rgba(theme(it).accent, 0.95), fg: '#2a1406', size: 38, scale: easeBack((local - 0.6) / 0.4) });
    }

    function upayCard(ctx, it, item, local, t) {
        const pts = item.points || [], acc = theme(it).accent;
        const top = 320, rowH = 130, hgt = 150 + Math.max(1, pts.length) * rowH;
        const p = easeBack((local - 0.2) / 0.5);
        if (p <= 0.01) return;
        ctx.save(); ctx.translate(540, top + hgt / 2); ctx.scale(p, p); ctx.translate(-540, -(top + hgt / 2));
        card(ctx, 90, top, 900, hgt, rgba(acc, 0.95));
        pill(ctx, word('upay', it.lang), 540, top + 70, { bg: rgba(acc, 0.95), fg: '#2a1406', size: 46, padX: 44 });
        ctx.restore();
        pts.forEach((pt, i) => {
            const q = easeOut((local - 0.7 - i * 0.45) / 0.4);
            if (q <= 0) return;
            const cy = top + 160 + i * rowH + rowH / 2 - 20;
            ctx.save(); ctx.globalAlpha *= q; ctx.translate((1 - q) * 80, 0);
            ctx.fillStyle = '#2fae5c'; ctx.beginPath(); ctx.arc(170, cy, 36, 0, TAU); ctx.fill();
            ctx.strokeStyle = '#fff'; ctx.lineWidth = 8; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(154, cy); ctx.lineTo(166, cy + 13); ctx.lineTo(188, cy - 12); ctx.stroke();
            textBox(ctx, pt, 590, cy, 720, rowH - 20, 48, '#ffffff', { minSize: 26, align: 'center' });
            ctx.restore();
        });
    }

    return {
        bg() {},
        // 1) Hook: bada sawaal + sochta kirdaar
        intro(ctx, it, { local, t }) {
            const scene = firstScene(it), who = mainHuman(it) || mainDeity(it);
            camera(ctx, local, 6, 540, () => {
                sceneBg(ctx, it, scene, t, local, it._imgEl);
                shade(ctx, 0.35);
                if (who && D()) {
                    const hgt = isDeity(who) ? 560 : 470, x = 540, p = easeOut((local - 0.4) / 0.7);
                    ctx.save(); ctx.globalAlpha *= p;
                    D().draw(ctx, who, x, GY + (1 - p) * 60, hgt, { t, aura: false });
                    ctx.restore();
                    if (!isDeity(who)) bubble(ctx, '?', x + 120, GY - headTop(who, hgt), (local - 1.2) / 0.4, { think: true, minY: 660 });
                }
            });
            bigQuestion(ctx, it, local, t, 460);
        },
        // 2) Rahasya ki or: kirdaar ek-ek karke, naam ke saath
        overview(ctx, it, { local, dur, t }) {
            const cast = castOf(it).slice(0, 3), scene = firstScene(it);
            camera(ctx, local, dur, 540, () => {
                sceneBg(ctx, it, scene, t, local, it._imgEl);
                drawCast(ctx, it, { cast, action: 'enter', speaker: null }, local, dur, t, { names: true });
            });
            const src = K.str(it.source).trim();
            if (src) pill(ctx, '✦ ' + src + ' ✦', 540, Y.header, { bg: 'rgba(15,9,6,0.62)', fg: '#ffe6a8', border: rgba(theme(it).accent, 0.8), size: 44, scale: easeBack(local / 0.5), padX: 44 });
            cut(ctx, local);
        },
        // 3) Katha ke drishya (+ aakhri upay)
        item(ctx, it, { j, local, dur, t }) {
            const item = it.items[j], prev = j > 0 ? (it.items[j - 1].cast || []) : castOf(it).slice(0, 3);
            if (item.type === 'upay') {
                camera(ctx, local, dur, 540, () => { sceneBg(ctx, it, item.scene, t, local, item._imgEl || it._imgEl); shade(ctx, 0.4); });
                const d = mainDeity(it);
                if (d && D()) D().draw(ctx, d, 540, GY, 360, { t });
                effect(ctx, item.effect || 'sparkles', 540, 700, local, t, theme(it).accent);
                upayCard(ctx, it, item, local, t);
                cut(ctx, local);
                return;
            }
            let pos = {};
            const sx = (() => { const i = (item.cast || []).indexOf(item.speaker); return i >= 0 ? slots(item.cast.length)[i] : 540; })();
            camera(ctx, local, dur, sx, () => {
                sceneBg(ctx, it, item.scene, t, local, item._imgEl || it._imgEl);
                effect(ctx, item.effect, 540, 760, local, t, theme(it).accent);
                pos = drawCast(ctx, it, item, local, dur, t, { prev });
                const sp = pos[item.speaker];
                if (sp && item.say) bubble(ctx, item.say, sp.x, sp.headY, (local - 0.6) / 0.4);
            });
            if (!item.hide_badge) caption(ctx, it, item.name, local, dur);   // hide_badge = naam AI ka nahi (line ke pehle shabd)
            cut(ctx, local);
        },
        // 4) Seekh + aashirvaad + sawaal
        outro(ctx, it, { local, dur, t }) {
            const d = mainDeity(it), last = it.items[it.items.length - 1] || {};
            camera(ctx, local, dur, 540, () => {
                sceneBg(ctx, it, d ? 'devlok' : (last.scene || 'temple'), t, local, it._imgEl || last._imgEl);
                if (d && D()) {
                    mandala(ctx, 540, GY - 300, 300, t, '#fff1c1', 0.35 * clamp(local / 0.8), 1);
                    D().draw(ctx, d, 540, GY, 500, { t });
                } else {
                    const hm = mainHuman(it);
                    if (hm && D()) D().draw(ctx, hm, 540, GY, 500, { t });
                }
                effect(ctx, 'sparkles', 540, 800, local, t, GOLD);
            });
            const moral = K.str(it.moral).trim();
            const a = easeBack((local - 0.2) / 0.5);
            if (moral && a > 0.01) {
                ctx.save(); ctx.translate(540, 450); ctx.scale(a, a); ctx.translate(-540, -450);
                card(ctx, 90, 320, 900, 260, rgba(theme(it).accent, 0.95));
                pill(ctx, word('moral', it.lang), 540, 320, { bg: rgba(theme(it).accent, 0.95), fg: '#2a1406', size: 40, padX: 40 });
                textBox(ctx, moral, 540, 462, 820, 200, 60, '#ffffff', { minSize: 30 });
                ctx.restore();
            }
            const q = K.str(it.question).trim();
            if (q) pill(ctx, q + ' 👇', 540, 660, { bg: 'rgba(122,31,18,0.9)', fg: '#fff3d6', border: rgba(GOLD, 0.9), size: 40, scale: easeBack((local - 1.2) / 0.45) });
            cut(ctx, local);
        },
        // 🖼 Cover: dekhte hi rukna — bada chamakta sawaal, divya roshni me bada bhagwan, sochta bhakt, "रहस्य" ribbon
        // Har video ka look alag (lookOf): 0 = kirne · 1 = ulta (bhagwan baayein) + rings · 2 = drishya ka bg + chakra, bhagwan beech · 3 = sitara + dohri kinari
        cover(ctx, it) {
            const th = theme(it), acc = th.accent, d = mainDeity(it), hm = mainHuman(it), look = lookOf(it);
            const scene = firstScene(it);
            sceneBg(ctx, it, d && !(look === 2 && scene !== 'home') ? 'devlok' : scene, 0.7, 0, it._imgEl);
            shade(ctx, look === 2 ? 0.3 : 0.18);
            const side = look === 1 ? -1 : 1;   // 1: bhagwan daayein, -1: baayein
            const dx = !hm ? 540 : look === 2 ? 600 : 540 + 110 * side;
            const hx = look === 2 ? 175 : 540 - 300 * side, hh = look === 2 ? 440 : 520;
            const light = mix(th.moon, '#ffffff', 0.3);
            // Bhagwan ke peeche divya roshni — har look me alag
            ctx.save(); ctx.translate(dx, 880);
            if (look === 0) {
                ctx.fillStyle = rgba(light, 0.22);
                for (let k = 0; k < 24; k++) { ctx.rotate(TAU / 24); ctx.beginPath(); ctx.moveTo(-30, 0); ctx.lineTo(0, -1200); ctx.lineTo(30, 0); ctx.fill(); }
            } else if (look === 1) {
                for (let k = 0; k < 6; k++) { ctx.strokeStyle = rgba(k % 2 ? light : acc, 0.5 - k * 0.07); ctx.lineWidth = 14 - k * 2; ctx.beginPath(); ctx.arc(0, 0, 230 + k * 95, 0, TAU); ctx.stroke(); }
            } else if (look === 2) {
                for (let k = 0; k < 16; k++) { ctx.fillStyle = k % 2 ? rgba(acc, 0.24) : rgba(light, 0.1); ctx.beginPath(); ctx.moveTo(0, 0); ctx.arc(0, 0, 1300, (k / 16) * TAU, ((k + 1) / 16) * TAU); ctx.closePath(); ctx.fill(); }
            } else {
                ctx.fillStyle = rgba(light, 0.2);
                for (let k = 0; k < 40; k++) { ctx.rotate(TAU / 40); ctx.fillRect(-5, -1200, 10, 1200); }
                ctx.fillStyle = rgba(acc, 0.3); ctx.beginPath();
                for (let k = 0; k < 16; k++) { const r = k % 2 ? 250 : 470, a = (k / 16) * TAU; ctx.lineTo(Math.sin(a) * r, -Math.cos(a) * r); }
                ctx.closePath(); ctx.fill();
            }
            ctx.restore();
            glowDisc(ctx, dx, 860, 520, look === 1 ? light : '#fff1c1', 0.75);
            if (look !== 1) mandala(ctx, dx, 860, look === 3 ? 300 : 360, 0.6, light, 0.55, 1);
            if (D()) {
                if (d) D().draw(ctx, d, dx, GY + 20, look === 2 ? 790 : 740, { t: 0.7, float: false });
                if (hm) {
                    D().draw(ctx, hm, hx, GY + 20, hh, { t: 0.7, float: false, aura: false });
                    bubble(ctx, '?', hx + (hx < 540 ? 90 : -90), GY + 20 - headTop(hm, hh), 1, { think: true, minY: 640 });
                }
            }
            // Sawaal ka box — har look ki apni shaili
            const q = K.str(it.question_hook).trim() || K.str(it.title);
            const dark = mix(th.sky[1], '#000000', 0.35);
            ctx.save();
            if (look === 2) {
                ctx.fillStyle = 'rgba(8,5,14,0.72)'; ctx.fillRect(0, 262, W, 336);
                ctx.fillStyle = acc; ctx.fillRect(0, 256, W, 9); ctx.fillRect(0, 595, W, 9);
            } else {
                ctx.fillStyle = look === 1 ? rgba(dark, 0.88) : 'rgba(12,6,18,0.8)';
                ctx.beginPath(); ctx.roundRect(50, 255, 980, 345, look === 3 ? 26 : 50); ctx.fill();
                ctx.strokeStyle = acc; ctx.lineWidth = 7; ctx.stroke();
                if (look === 3) { ctx.strokeStyle = 'rgba(255,255,255,0.75)'; ctx.lineWidth = 3; ctx.beginPath(); ctx.roundRect(68, 273, 944, 309, 16); ctx.stroke(); }
            }
            ctx.restore();
            const qStyle = [
                ['#ffe14a', 'rgba(255,150,30,0.85)'],
                ['#ffffff', rgba(acc, 0.9)],
                [mix(acc, '#ffffff', 0.25), 'rgba(0,0,0,0.85)'],
                ['#ffffff', rgba(acc, 0.85)],
            ][look];
            textBox(ctx, q, 540, 438, 900, 290, 112, qStyle[0], { minSize: 54, shadow: qStyle[1] });
            const sec = [
                { bg: '#d4202f', fg: '#ffffff', border: '#ffd36b' },
                { bg: acc, fg: '#2a1406', border: '#ffffff' },
                { bg: '#ffffff', fg: '#b8121f', border: acc },
                { bg: dark, fg: acc, border: acc },
            ][look];
            pill(ctx, word('secret', it.lang), 540, 258, Object.assign({ size: 44, padX: 40 }, sec));
            const hook = K.str(it.hook).trim();
            const hookBg = ['#b8121f', dark, 'rgba(10,8,14,0.9)', mix(th.sky[2], '#000000', 0.4)][look];
            if (hook) pill(ctx, hook + ' 👇', 540, 1400, { bg: hookBg, fg: '#ffffff', border: look === 0 ? '#ffd36b' : acc, size: 50, padX: 44 });
        },
    };
};
</script>
