{{--
    📈 Growth Tips Video ka animation engine (1080×1920 design coords) — window.GrowthEngine
      speech(it)            → awaaz ke tukde: [hook, har step, result, cta]
      timeline(it, voice)   → { total, cuts, voiceAt }  (awaaz ho to har scene uske tukde ke saath)
      frame(ctx, it, tl, t) → ek frame
      drawCoverAt(canvas, it), coverDataUrl(it)
    Scene: hook (dhundhla vs HD / views graph) → har step phone par (tap + zoom) → result (reel + views) → Follow CTA.
    Screen ke prakaar App\Support\GrowthTips me likhe hain (profile, search, toggle, choice, status, list, insights).
    Phone asli mobile ke anupaat (19.5:9) me; zaroori cheezein Reels ke safe zone (y < 1480) me.
--}}
<script>
window.GrowthEngine = (function () {
    const W = 1080, H = 1920, LEAD = 0.6;
    let ctx = null, FONT = '"Noto Sans Devanagari", sans-serif';
    const UI = '"Segoe UI", Roboto, Arial, "Noto Sans Devanagari", sans-serif';
    const WORD = { hindi: { step: 'स्टेप', blur: 'धुंधली' }, gujarati: { step: 'સ્ટેપ', blur: 'ઝાંખી' } };
    let WD = WORD.hindi;

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const ease = p => { p = clamp(p); return p < .5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2; };
    const out = p => { p = clamp(p); return 1 - Math.pow(1 - p, 3); };
    const back = p => { p = clamp(p); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(p - 1, 3) + c1 * Math.pow(p - 1, 2); };
    const seg = (t, a, b) => clamp((t - a) / (b - a));
    const lerp = (a, b, p) => a + (b - a) * p;
    const rr = (x, y, w, h, r) => { ctx.beginPath(); ctx.roundRect(x, y, w, h, r); };
    const str = v => String(v ?? '').trim();
    const noEmoji = s => str(s).replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}]/gu, '').trim();

    // ---------------- background ----------------
    function bg(t) {
        const g = ctx.createLinearGradient(0, 0, 0, H);
        g.addColorStop(0, '#140c30'); g.addColorStop(1, '#2d0f3f');
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        [['255,61,139', 200 + 80 * Math.sin(t * .4), 420, 650, .32], ['255,155,61', 900, 1500 + 60 * Math.cos(t * .3), 720, .22], ['91,108,255', 820 + 50 * Math.sin(t * .25), 820, 560, .2]]
            .forEach(([rgb, x, y, r, a]) => {
                const rg = ctx.createRadialGradient(x, y, 0, x, y, r);
                rg.addColorStop(0, `rgba(${rgb},${a})`); rg.addColorStop(1, `rgba(${rgb},0)`);
                ctx.fillStyle = rg; ctx.fillRect(0, 0, W, H);
            });
        for (let i = 0; i < 16; i++) {
            const x = (i * 197 + 60) % W, y = H - ((t * (18 + i % 5 * 6) + i * 311) % (H + 100));
            ctx.fillStyle = `rgba(255,255,255,${.04 + (i % 3) * .025})`;
            ctx.beginPath(); ctx.arc(x, y, 6 + (i % 4) * 5, 0, 7); ctx.fill();
        }
    }

    // ---------------- caption ("*shabd*" = peela) ----------------
    function line(text, y, size, color = '#fff', weight = 700, dx = 0) {
        const parts = noEmoji(text).split('*');
        let s = size;
        const width = () => { ctx.font = `${weight} ${s}px ${FONT}`; return parts.reduce((w, p) => w + ctx.measureText(p).width, 0); };
        while (width() > 920 && s > 30) s -= 2;
        const total = width();
        let x = W / 2 - total / 2 + dx;
        ctx.save(); ctx.textBaseline = 'middle'; ctx.textAlign = 'left';
        ctx.shadowColor = 'rgba(0,0,0,.55)'; ctx.shadowBlur = 18; ctx.shadowOffsetY = 4;
        parts.forEach((p, i) => { ctx.fillStyle = i % 2 ? '#ffd84d' : color; ctx.fillText(p, x, y); x += ctx.measureText(p).width; });
        ctx.restore();
        return total;
    }
    function pop(lt, delay, cy, fn) {
        const p = seg(lt, delay, delay + .45);
        if (p <= 0) return;
        ctx.save(); const s = .7 + .3 * back(p);
        ctx.globalAlpha *= clamp(p * 2);
        ctx.translate(W / 2, cy); ctx.scale(s, s); ctx.translate(-W / 2, -cy);
        fn(); ctx.restore();
    }

    // ---------------- photo (dhundhla vs saaf dikhane ke liye barik detail) ----------------
    let PHOTO = null, BLUR = null;
    function photos() {
        if (PHOTO) return;
        const w = 800, h = 1100, c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d');
        const sky = x.createLinearGradient(0, 0, 0, h * .62);
        sky.addColorStop(0, '#2a1d63'); sky.addColorStop(.55, '#ff6f61'); sky.addColorStop(1, '#ffc46b');
        x.fillStyle = sky; x.fillRect(0, 0, w, h);
        const sg = x.createRadialGradient(w * .62, h * .5, 0, w * .62, h * .5, w * .35);
        sg.addColorStop(0, 'rgba(255,245,200,.9)'); sg.addColorStop(1, 'rgba(255,245,200,0)');
        x.fillStyle = sg; x.fillRect(0, 0, w, h);
        x.fillStyle = '#fff6d2'; x.beginPath(); x.arc(w * .62, h * .5, w * .08, 0, 7); x.fill();
        const mount = (pts, col) => { x.fillStyle = col; x.beginPath(); x.moveTo(0, h * .62); pts.forEach(([a, b]) => x.lineTo(a * w, b * h)); x.lineTo(w, h * .62); x.closePath(); x.fill(); };
        mount([[0, .5], [.12, .4], [.25, .52], [.38, .36], [.5, .5], [.62, .45], [.78, .55], [.9, .42], [1, .5]], '#5a2f6e');
        mount([[0, .58], [.1, .5], [.2, .57], [.33, .48], [.46, .6], [.58, .52], [.72, .6], [.86, .5], [1, .58]], '#2e1840');
        x.fillStyle = '#1b0f29';
        for (let i = 0; i < 26; i++) { const px = i * w / 25, ph = h * (.04 + (i * 37 % 7) / 120); x.beginPath(); x.moveTo(px, h * .62); x.lineTo(px + 10, h * .62 - ph); x.lineTo(px + 20, h * .62); x.fill(); }
        const lake = x.createLinearGradient(0, h * .62, 0, h);
        lake.addColorStop(0, '#ff9a6b'); lake.addColorStop(1, '#241544');
        x.fillStyle = lake; x.fillRect(0, h * .62, w, h * .38);
        x.strokeStyle = 'rgba(255,240,200,.75)'; x.lineWidth = 3;
        for (let i = 0; i < 18; i++) { const y = h * .64 + i * h * .018, len = w * (.16 - i * .007); x.beginPath(); x.moveTo(w * .62 - len / 2 + (i % 3) * 8, y); x.lineTo(w * .62 + len / 2, y); x.stroke(); }
        x.fillStyle = '#140a20'; x.beginPath(); x.moveTo(w * .2, h * .8); x.lineTo(w * .36, h * .8); x.lineTo(w * .33, h * .83); x.lineTo(w * .23, h * .83); x.fill();
        x.fillRect(w * .275, h * .7, 4, h * .1);
        x.beginPath(); x.moveTo(w * .28, h * .7); x.lineTo(w * .34, h * .78); x.lineTo(w * .28, h * .78); x.fill();
        x.strokeStyle = '#1b0f29'; x.lineWidth = 4;
        [[.2, .2], [.27, .17], [.33, .23], [.8, .15], [.86, .19]].forEach(([a, b]) => { const bx = a * w, by = b * h; x.beginPath(); x.moveTo(bx - 16, by - 6); x.quadraticCurveTo(bx - 6, by - 10, bx, by); x.quadraticCurveTo(bx + 6, by - 10, bx + 16, by - 6); x.stroke(); });
        PHOTO = c;
        const s = document.createElement('canvas'); s.width = w / 16; s.height = h / 16; s.getContext('2d').drawImage(c, 0, 0, s.width, s.height);
        const b = document.createElement('canvas'); b.width = w; b.height = h; const bx = b.getContext('2d'); bx.imageSmoothingEnabled = true; bx.drawImage(s, 0, 0, w, h);
        BLUR = b;
    }

    // ---------------- chhote icon ----------------
    function tap(x, y, p, from) { // p: 0-.45 ungli aati hai, .5 tap, .5-1 lehar
        if (p <= 0 || p >= 1) return;
        const m = out(seg(p, 0, .45));
        const fx = from ? lerp(from[0], x, m) : x, fy = from ? lerp(from[1], y, m) : y;
        if (p > .5) {
            const r = seg(p, .5, 1);
            ctx.strokeStyle = `rgba(255,216,77,${1 - r})`; ctx.lineWidth = 8;
            ctx.beginPath(); ctx.arc(x, y, 30 + r * 70, 0, 7); ctx.stroke();
        }
        ctx.save(); ctx.globalAlpha = p > .9 ? (1 - p) * 10 : 1;
        ctx.shadowColor = 'rgba(0,0,0,.4)'; ctx.shadowBlur = 14;
        ctx.fillStyle = 'rgba(255,255,255,.92)'; ctx.beginPath(); ctx.arc(fx, fy, p > .45 && p < .6 ? 24 : 30, 0, 7); ctx.fill();
        ctx.shadowBlur = 0; ctx.strokeStyle = '#ff3d8b'; ctx.lineWidth = 6; ctx.stroke();
        ctx.restore();
    }
    function toggle(x, y, on) {
        ctx.fillStyle = `rgb(${lerp(208, 61, on)},${lerp(208, 139, on)},${lerp(213, 253, on)})`;
        rr(x - 40, y - 23, 80, 46, 23); ctx.fill();
        ctx.fillStyle = '#fff'; ctx.shadowColor = 'rgba(0,0,0,.25)'; ctx.shadowBlur = 6;
        ctx.beginPath(); ctx.arc(x - 17 + 34 * on, y, 18, 0, 7); ctx.fill(); ctx.shadowBlur = 0;
    }
    function chevron(x, y, s, col, dir = 1) { ctx.strokeStyle = col; ctx.lineWidth = 4; ctx.lineCap = 'round'; ctx.beginPath(); ctx.moveTo(x - s * dir, y - s); ctx.lineTo(x, y); ctx.lineTo(x - s * dir, y + s); ctx.stroke(); }
    function check(x, y, r, p = 1) {
        ctx.fillStyle = '#22c55e'; ctx.beginPath(); ctx.arc(x, y, r * back(p), 0, 7); ctx.fill();
        if (p > .4) { ctx.strokeStyle = '#fff'; ctx.lineWidth = 4; ctx.lineCap = 'round'; ctx.beginPath(); ctx.moveTo(x - r * .45, y); ctx.lineTo(x - r * .1, y + r * .38); ctx.lineTo(x + r * .5, y - r * .35); ctx.stroke(); }
    }
    function eye(x, y, s, col) { ctx.strokeStyle = col; ctx.lineWidth = 4; ctx.beginPath(); ctx.ellipse(x, y, s, s * .6, 0, 0, 7); ctx.stroke(); ctx.fillStyle = col; ctx.beginPath(); ctx.arc(x, y, s * .3, 0, 7); ctx.fill(); }
    function plane(x, y, s, col) { ctx.strokeStyle = col; ctx.lineWidth = 5; ctx.lineJoin = 'round'; ctx.beginPath(); ctx.moveTo(x - s, y - s * .2); ctx.lineTo(x + s, y - s); ctx.lineTo(x + s * .3, y + s); ctx.lineTo(x - s * .05, y + s * .15); ctx.closePath(); ctx.stroke(); ctx.beginPath(); ctx.moveTo(x - s * .05, y + s * .15); ctx.lineTo(x + s, y - s); ctx.stroke(); }
    function heart(x, y, s, col) { ctx.strokeStyle = col; ctx.lineWidth = 5; ctx.beginPath(); ctx.moveTo(x, y + s * .8); ctx.bezierCurveTo(x - s * 1.4, y - s * .1, x - s * .6, y - s * 1.1, x, y - s * .35); ctx.bezierCurveTo(x + s * .6, y - s * 1.1, x + s * 1.4, y - s * .1, x, y + s * .8); ctx.stroke(); }
    function bubble(x, y, s, col) { ctx.strokeStyle = col; ctx.lineWidth = 5; ctx.beginPath(); ctx.arc(x, y, s * .8, .9, 7.1); ctx.lineTo(x - s * .9, y + s * .9); ctx.closePath(); ctx.stroke(); }
    function person(x, y, r, col) { ctx.fillStyle = col; ctx.beginPath(); ctx.arc(x, y - r * .25, r * .38, 0, 7); ctx.fill(); ctx.beginPath(); ctx.ellipse(x, y + r * .62, r * .66, r * .45, 0, Math.PI, 0); ctx.fill(); }
    function avatar(x, y, r, fb) {
        if (fb) { ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.fill(); }
        else {
            const g = ctx.createLinearGradient(x - r, y + r, x + r, y - r);
            g.addColorStop(0, '#ffb13d'); g.addColorStop(.5, '#ff3d6e'); g.addColorStop(1, '#b13dff');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.fill();
            ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(x, y, r - 6, 0, 7); ctx.fill();
        }
        ctx.fillStyle = '#e4e4ea'; ctx.beginPath(); ctx.arc(x, y, r - 11, 0, 7); ctx.fill();
        ctx.save(); ctx.beginPath(); ctx.arc(x, y, r - 11, 0, 7); ctx.clip(); person(x, y + r * .1, r - 11, '#b9b9c6'); ctx.restore();
    }
    function wrap(text, maxW, size, weight = 400) {
        ctx.font = `${weight} ${size}px ${UI}`;
        const words = str(text).split(/\s+/), lines = [];
        let cur = '';
        for (const w of words) { const t = cur ? cur + ' ' + w : w; if (ctx.measureText(t).width > maxW && cur) { lines.push(cur); cur = w; } else cur = t; }
        if (cur) lines.push(cur);
        return lines.slice(0, 2);
    }

    // ---------------- phone (19.5:9) ----------------
    const P = { x: 275, y: 500, w: 530, h: 1150 };
    const S = { x: P.x + 14, y: P.y + 14, w: P.w - 28, h: P.h - 28 };
    function phone(draw, zoom, dark) {
        ctx.save();
        ctx.fillStyle = '#26262f'; // side buttons
        rr(P.x - 6, P.y + 230, 8, 70, 3); ctx.fill(); rr(P.x - 6, P.y + 320, 8, 110, 3); ctx.fill(); rr(P.x + P.w - 2, P.y + 280, 8, 140, 3); ctx.fill();
        ctx.shadowColor = 'rgba(0,0,0,.55)'; ctx.shadowBlur = 60; ctx.shadowOffsetY = 20;
        ctx.fillStyle = '#0b0b10'; rr(P.x, P.y, P.w, P.h, 78); ctx.fill();
        ctx.shadowBlur = 0; ctx.shadowOffsetY = 0;
        ctx.strokeStyle = '#4a4a58'; ctx.lineWidth = 3; rr(P.x + 1.5, P.y + 1.5, P.w - 3, P.h - 3, 77); ctx.stroke();
        rr(S.x, S.y, S.w, S.h, 64); ctx.clip();
        ctx.fillStyle = dark ? '#000' : '#fff'; ctx.fillRect(S.x, S.y, S.w, S.h);
        if (zoom) { ctx.translate(zoom.x, zoom.y); ctx.scale(zoom.s, zoom.s); ctx.translate(-zoom.x, -zoom.y); }
        draw();
        ctx.restore();
        ctx.fillStyle = '#000'; rr(P.x + P.w / 2 - 62, S.y + 14, 124, 34, 17); ctx.fill(); // dynamic island
        ctx.fillStyle = dark ? 'rgba(255,255,255,.7)' : 'rgba(0,0,0,.75)'; rr(P.x + P.w / 2 - 70, S.y + S.h - 22, 140, 6, 3); ctx.fill(); // home bar
    }
    function text(s, x, y, size, col, weight = 400, align = 'left') { ctx.font = `${weight} ${size}px ${UI}`; ctx.fillStyle = col; ctx.textAlign = align; ctx.textBaseline = 'middle'; ctx.fillText(s, x, y); }
    function status(ox, dark) {
        const c = dark ? '#fff' : '#111';
        text('9:41', ox + 46, S.y + 31, 22, c, 700);
        ctx.strokeStyle = c; ctx.lineWidth = 2; rr(ox + S.w - 80, S.y + 22, 38, 18, 5); ctx.stroke();
        ctx.fillStyle = c; ctx.fillRect(ox + S.w - 77, S.y + 25, 27, 12);
        for (let i = 0; i < 4; i++) ctx.fillRect(ox + S.w - 128 + i * 9, S.y + 38 - (i + 1) * 4, 6, (i + 1) * 4);
    }
    function header(ox, title) { chevron(ox + 36, S.y + 96, 12, '#111', -1); text(title, ox + 66, S.y + 96, 25, '#111', 700); }

    // ---------------- screens: draw(ox, state) + target (screen coords, ox = S.x) ----------------
    const IG_TILES = [['#ff9a8b', '#ff6a88'], ['#7f7fd5', '#86a8e7'], ['#f6d365', '#fda085'], ['#84fab0', '#8fd3f4'], ['#a18cd1', '#fbc2eb'], ['#ffecd2', '#fcb69f'], ['#5ee7df', '#b490ca'], ['#fbc2eb', '#a6c1ee'], ['#fdcbf1', '#e6dee9']];
    const SCREENS = {
        profile: {
            target(sc, it) {
                if (it.platform === 'fb') return [S.x + S.w - 50, S.y + 470];
                return { menu: [S.x + S.w - 44, S.y + 96], plus: [S.x + S.w - 112, S.y + 96], dashboard: [S.x + S.w / 2, S.y + 392] }[sc.target] || [S.x + S.w - 44, S.y + 96];
            },
            draw(ox, sc, it, st) {
                status(ox);
                const [tx, ty] = this.target(sc, it), txo = tx - S.x + ox;
                if (it.platform === 'fb') return this.fb(ox, txo, ty, st);
                text('my_page', ox + 28, S.y + 96, 29, '#111', 700); chevron(ox + 160, S.y + 92, 7, '#111');
                ctx.strokeStyle = '#111'; ctx.lineWidth = 3.5; rr(ox + S.w - 128, S.y + 80, 32, 32, 9); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(ox + S.w - 112, S.y + 88); ctx.lineTo(ox + S.w - 112, S.y + 104); ctx.moveTo(ox + S.w - 120, S.y + 96); ctx.lineTo(ox + S.w - 104, S.y + 96); ctx.stroke();
                const mx = ox + S.w - 44, my = S.y + 96;
                [-10, 0, 10].forEach(d => { ctx.beginPath(); ctx.moveTo(mx - 15, my + d); ctx.lineTo(mx + 15, my + d); ctx.stroke(); });
                avatar(ox + 86, S.y + 205, 62);
                [['128', 'posts'], ['5.2K', 'followers'], ['310', 'following']].forEach(([n, l], i) => {
                    const cx = ox + 228 + i * 100; text(n, cx, S.y + 192, 27, '#111', 700, 'center'); text(l, cx, S.y + 223, 18, '#555', 400, 'center');
                });
                text('My Page', ox + 28, S.y + 298, 22, '#111', 700);
                ctx.fillStyle = '#e6e6ea'; rr(ox + 28, S.y + 320, 280, 13, 6); ctx.fill(); rr(ox + 28, S.y + 343, 190, 13, 6); ctx.fill();
                ctx.fillStyle = '#f2f2f5'; rr(ox + 22, S.y + 368, S.w - 44, 48, 12); ctx.fill();
                text('Professional dashboard', ox + 40, S.y + 386, 19, '#111', 700); text('1.2K accounts reached in the last 30 days.', ox + 40, S.y + 405, 14, '#777');
                [['Edit profile', 22], ['Share profile', 22 + (S.w - 52) / 2 + 8]].forEach(([l, x]) => { ctx.fillStyle = '#efeff2'; rr(ox + x, S.y + 430, (S.w - 52) / 2, 50, 12); ctx.fill(); text(l, ox + x + (S.w - 52) / 4, S.y + 455, 19, '#111', 700, 'center'); });
                for (let i = 0; i < 5; i++) { ctx.strokeStyle = '#d6d6dc'; ctx.lineWidth = 3; ctx.beginPath(); ctx.arc(ox + 62 + i * 96, S.y + 545, 37, 0, 7); ctx.stroke(); ctx.fillStyle = '#f3f3f6'; ctx.beginPath(); ctx.arc(ox + 62 + i * 96, S.y + 545, 30, 0, 7); ctx.fill(); }
                ctx.fillStyle = '#111'; ctx.fillRect(ox, S.y + 612, S.w / 3, 3);
                const tw = (S.w - 4) / 3;
                for (let i = 0; i < 9; i++) {
                    const x = ox + (i % 3) * (tw + 2), y = S.y + 618 + Math.floor(i / 3) * (tw * 1.33 + 2);
                    const g = ctx.createLinearGradient(x, y, x + tw, y + tw); g.addColorStop(0, IG_TILES[i][0]); g.addColorStop(1, IG_TILES[i][1]);
                    ctx.fillStyle = g; ctx.fillRect(x, y, tw, tw * 1.33);
                    ctx.fillStyle = 'rgba(255,255,255,.35)'; ctx.beginPath(); ctx.arc(x + tw / 2, y + tw * .62, tw * .2, 0, 7); ctx.fill();
                }
                this.glow(txo, ty, sc.target === 'dashboard' ? 'bar' : 'dot', st.glow);
            },
            fb(ox, txo, ty, st) {
                const cg = ctx.createLinearGradient(ox, S.y + 60, ox + S.w, S.y + 280);
                cg.addColorStop(0, '#4f7cff'); cg.addColorStop(1, '#a35bff');
                ctx.fillStyle = cg; ctx.fillRect(ox, S.y + 60, S.w, 220);
                avatar(ox + 96, S.y + 280, 74, true);
                text('My Page', ox + 28, S.y + 385, 30, '#111', 700);
                text('5.2K followers · 310 following', ox + 28, S.y + 420, 19, '#65676b');
                ctx.fillStyle = '#0866ff'; rr(ox + 22, S.y + 446, 190, 50, 10); ctx.fill(); text('+ Add to story', ox + 117, S.y + 471, 19, '#fff', 700, 'center');
                ctx.fillStyle = '#e4e6eb'; rr(ox + 222, S.y + 446, 180, 50, 10); ctx.fill(); text('Edit profile', ox + 312, S.y + 471, 19, '#111', 700, 'center');
                rr(ox + S.w - 78, S.y + 446, 56, 50, 10); ctx.fill();
                ctx.fillStyle = '#111'; [-12, 0, 12].forEach(d => { ctx.beginPath(); ctx.arc(ox + S.w - 50 + d, S.y + 471, 4, 0, 7); ctx.fill(); });
                ['Posts', 'Reels', 'Photos'].forEach((l, i) => text(l, ox + 40 + i * 110, S.y + 545, 20, i ? '#65676b' : '#0866ff', 700));
                ctx.fillStyle = '#0866ff'; ctx.fillRect(ox + 28, S.y + 568, 80, 4);
                for (let i = 0; i < 3; i++) { ctx.fillStyle = '#f0f2f5'; rr(ox + 16, S.y + 590 + i * 180, S.w - 32, 164, 14); ctx.fill(); ctx.fillStyle = '#dcdfe4'; rr(ox + 34, S.y + 610 + i * 180, 200, 14, 7); ctx.fill(); rr(ox + 34, S.y + 636 + i * 180, S.w - 100, 90, 10); ctx.fill(); }
                this.glow(txo, ty, 'dot', st.glow);
            },
            glow(x, y, kind, g) {
                if (!(g > 0)) return;
                ctx.fillStyle = `rgba(255,216,77,${.32 + .22 * Math.sin(g * 9)})`;
                if (kind === 'bar') { rr(S.x + 14, y - 30, S.w - 28, 60, 14); ctx.fill(); } else { ctx.beginPath(); ctx.arc(x, y, 36, 0, 7); ctx.fill(); }
            },
        },
        search: {
            target: () => [S.x + S.w / 2 - 60, S.y + 302],
            draw(ox, sc, it, st) {
                status(ox); header(ox, sc.title || 'Settings and activity');
                ctx.fillStyle = '#efeff2'; rr(ox + 22, S.y + 136, S.w - 44, 60, 16); ctx.fill();
                ctx.strokeStyle = '#777'; ctx.lineWidth = 3.5; ctx.beginPath(); ctx.arc(ox + 54, S.y + 164, 11, 0, 7); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(ox + 62, S.y + 172); ctx.lineTo(ox + 71, S.y + 181); ctx.stroke();
                const q = str(sc.query).slice(0, st.typed);
                if (q) text(q, ox + 86, S.y + 167, 24, '#111', 600); else text('Search', ox + 86, S.y + 167, 24, '#888');
                if (st.typed > 0 && st.filt < 1) { ctx.font = `600 24px ${UI}`; ctx.fillStyle = '#3d8bfd'; ctx.fillRect(ox + 88 + ctx.measureText(q).width, S.y + 150, 3, 33); }
                const rows = it.platform === 'fb'
                    ? ['Accounts Center', 'Profile settings', 'Audience and visibility', 'Followers and public content', 'Notifications', 'Your activity', 'Language and region', 'Media', 'Your time on Facebook', 'Browser', 'Dark mode']
                    : ['Accounts Center', 'Saved', 'Archive', 'Your activity', 'Notifications', 'Time management', 'Account privacy', 'Close Friends', 'Blocked', 'Data usage and media quality', 'Accessibility'];
                ctx.save(); ctx.globalAlpha *= 1 - st.filt;
                rows.forEach((r, i) => {
                    const y = S.y + 252 + i * 68;
                    ctx.strokeStyle = '#333'; ctx.lineWidth = 3; ctx.beginPath(); ctx.arc(ox + 48, y, 12, 0, 7); ctx.stroke();
                    text(r, ox + 82, y, 22, '#111'); chevron(ox + S.w - 36, y, 8, '#999');
                });
                ctx.restore();
                if (st.filt > 0) {
                    ctx.save(); ctx.globalAlpha *= st.filt;
                    text('Results', ox + 28, S.y + 236, 19, '#888', 600);
                    const ry = S.y + 302;
                    ctx.fillStyle = 'rgba(61,139,253,.08)'; rr(ox + 12, ry - 44, S.w - 24, 88, 14); ctx.fill();
                    ctx.strokeStyle = '#333'; ctx.lineWidth = 3; ctx.beginPath(); ctx.arc(ox + 48, ry, 12, 0, 7); ctx.stroke();
                    text(str(sc.result), ox + 82, ry - 13, 22, '#111', 700);
                    if (sc.sub) text(str(sc.sub), ox + 82, ry + 17, 18, '#666');
                    chevron(ox + S.w - 36, ry, 8, '#999');
                    ctx.restore();
                }
            },
        },
        toggle: {
            rowY: (sc, i) => S.y + 228 + i * 128,
            target(sc) { return [S.x + S.w - 66, this.rowY(sc, sc.target || 0)]; },
            draw(ox, sc, it, st) {
                status(ox); header(ox, sc.title || 'Settings');
                if (sc.section) text(str(sc.section), ox + 28, S.y + 168, 19, '#888', 600);
                (sc.rows || []).forEach((r, i) => {
                    const y = this.rowY(sc, i), isT = i === (sc.target || 0);
                    if (isT && st.glow > 0) { ctx.fillStyle = `rgba(255,216,77,${.22 + .14 * Math.sin(st.glow * 8)})`; rr(ox + 10, y - 44, S.w - 20, 124, 16); ctx.fill(); }
                    ctx.save(); ctx.beginPath(); ctx.rect(ox, y - 40, S.w - 120, 120); ctx.clip();
                    text(str(r.label), ox + 28, y, 23, '#111', isT ? 700 : 600);
                    wrap(r.desc, S.w - 160, 17).forEach((l, k) => text(l, ox + 28, y + 34 + k * 24, 17, '#666'));
                    ctx.restore();
                    toggle(ox + S.w - 66, y, isT ? st.on : (r.on ? 1 : 0));
                    if (i < sc.rows.length - 1) { ctx.fillStyle = '#eee'; ctx.fillRect(ox + 22, y + 82, S.w - 44, 2); }
                });
            },
        },
        choice: {
            optY: (sc, i) => S.y + 250 + i * 92,
            target(sc) { return [S.x + S.w - 60, this.optY(sc, sc.target || 0)]; },
            button(sc) { return [S.x + S.w / 2, this.optY(sc, (sc.options || []).length) + 40]; },
            draw(ox, sc, it, st) {
                status(ox); header(ox, sc.title || 'Settings');
                if (sc.note) wrap(sc.note, S.w - 60, 19).forEach((l, k) => text(l, ox + 28, S.y + 160 + k * 26, 19, '#666'));
                (sc.options || []).forEach((o, i) => {
                    const y = this.optY(sc, i), isT = i === (sc.target || 0), sel = isT ? st.sel : (i === 0 && (sc.target || 0) !== 0 ? 1 - st.sel : 0);
                    if (isT && st.glow > 0) { ctx.fillStyle = `rgba(255,216,77,${.22 + .14 * Math.sin(st.glow * 8)})`; rr(ox + 10, y - 38, S.w - 20, 76, 14); ctx.fill(); }
                    text(str(o), ox + 28, y, 23, '#111', isT ? 700 : 500);
                    const cx = ox + S.w - 60;
                    ctx.strokeStyle = sel > .5 ? '#0866ff' : '#999'; ctx.lineWidth = 3.5; ctx.beginPath(); ctx.arc(cx, y, 17, 0, 7); ctx.stroke();
                    if (sel > 0) { ctx.fillStyle = '#0866ff'; ctx.beginPath(); ctx.arc(cx, y, 10 * sel, 0, 7); ctx.fill(); }
                });
                const [bx, by] = this.button(sc), press = st.press > 0 && st.press < .3 ? .96 : 1;
                ctx.save(); ctx.translate(ox - S.x + bx, by); ctx.scale(press, press);
                ctx.fillStyle = st.sel > .5 ? '#0866ff' : '#9fbaf5'; rr(-(S.w - 56) / 2, -30, S.w - 56, 60, 14); ctx.fill();
                text(str(sc.button || 'Save'), 0, 1, 22, '#fff', 700, 'center'); ctx.restore();
            },
        },
        status: {
            rowY: (sc, i) => S.y + 300 + i * 96,
            target(sc) { return [S.x + S.w / 2, this.rowY(sc, sc.target || 0)]; },
            draw(ox, sc, it, st) {
                status(ox); header(ox, sc.title || 'Account status');
                ctx.fillStyle = '#ecfdf3'; rr(ox + 20, S.y + 138, S.w - 40, 90, 16); ctx.fill();
                check(ox + 64, S.y + 183, 24, clamp(st.p * 3));
                text('Everything looks good', ox + 104, S.y + 172, 21, '#14532d', 700);
                text('Your account meets our guidelines.', ox + 104, S.y + 199, 16, '#166534');
                (sc.rows || []).forEach((r, i) => {
                    const y = this.rowY(sc, i), isT = i === (sc.target || 0);
                    if (isT && st.glow > 0) { ctx.fillStyle = `rgba(255,216,77,${.22 + .14 * Math.sin(st.glow * 8)})`; rr(ox + 10, y - 40, S.w - 20, 80, 14); ctx.fill(); }
                    text(str(r), ox + 28, y, 21, '#111', isT ? 700 : 500);
                    check(ox + S.w - 56, y, 18, seg(st.p, .15 + i * .14, .3 + i * .14));
                });
            },
        },
        list: {
            rowY: (sc, i) => S.y + 228 + i * 84,
            target(sc) { return [S.x + S.w / 2 - 40, this.rowY(sc, sc.target || 0)]; },
            draw(ox, sc, it, st) {
                status(ox); header(ox, sc.title || 'Settings');
                if (sc.section) text(str(sc.section), ox + 28, S.y + 168, 19, '#888', 600);
                (sc.rows || []).forEach((r, i) => {
                    const y = this.rowY(sc, i), isT = i === (sc.target || 0);
                    if (isT && st.glow > 0) { ctx.fillStyle = `rgba(255,216,77,${.22 + .14 * Math.sin(st.glow * 8)})`; rr(ox + 10, y - 36, S.w - 20, 72, 14); ctx.fill(); }
                    text(str(r), ox + 28, y, 22, '#111', isT ? 700 : 500);
                    if (sc.nums !== false) text(['1.2K', '342', '5.2K', '86'][i % 4], ox + S.w - 64, y, 20, '#666', 600, 'right');
                    chevron(ox + S.w - 34, y, 8, '#999');
                });
            },
        },
        insights: {
            barX: (i, n) => S.x + 50 + i * ((S.w - 100) / n) + ((S.w - 100) / n) / 2,
            target(sc) { const n = (sc.bars || []).length || 8; return [this.barX(sc.target || 0, n), S.y + 560]; },
            draw(ox, sc, it, st) {
                status(ox); header(ox, 'Total followers');
                text(str(sc.title || 'Most active times'), ox + 28, S.y + 170, 23, '#111', 700);
                ['M', 'T', 'W', 'T', 'F', 'S', 'S'].forEach((d, i) => { const on = i === 4; ctx.fillStyle = on ? '#111' : '#f0f0f3'; rr(ox + 26 + i * 64, S.y + 208, 52, 44, 22); ctx.fill(); text(d, ox + 52 + i * 64, S.y + 230, 18, on ? '#fff' : '#555', 700, 'center'); });
                const bars = sc.bars || [], n = bars.length || 8, max = Math.max(...bars, 1), base = S.y + 680, hMax = 330, bw = (S.w - 100) / n * .62;
                ctx.fillStyle = '#eee'; ctx.fillRect(ox + 40, base, S.w - 80, 2);
                bars.forEach((v, i) => {
                    const h = hMax * v / max * out(seg(st.p, i * .05, .5 + i * .05)), x = this.barX(i, n) - S.x + ox, isT = i === (sc.target || 0);
                    ctx.fillStyle = isT && st.glow > 0 ? '#ff3d8b' : '#c7b8ff'; rr(x - bw / 2, base - h, bw, h, 8); ctx.fill();
                    text(['12a', '3a', '6a', '9a', '12p', '3p', '6p', '9p'][i] || '', x, base + 26, 15, '#888', 500, 'center');
                });
                if (st.glow > 0 && sc.label) {
                    const x = this.barX(sc.target || 0, n) - S.x + ox, y = base - hMax * (bars[sc.target || 0] || 0) / max - 46;
                    ctx.fillStyle = '#111'; rr(x - 62, y - 26, 124, 50, 12); ctx.fill(); text(str(sc.label), x, y, 22, '#fff', 700, 'center');
                }
                text('Your followers are most active at', ox + 28, S.y + 760, 18, '#666');
                text(str(sc.label || ''), ox + 28, S.y + 795, 26, '#111', 700);
            },
        },
    };

    // Har step ka plan: samay ke hisaab se screen ki haalat, ungli (tap) aur zoom
    function plan(sc, it, lt, d) {
        const K = SCREENS[sc.kind] ? sc.kind : 'search', Sx = SCREENS[K];
        const tgt = Sx.target(sc, it);
        let st = {}, taps = [], zoom = null;
        if (K === 'profile') {
            const T = Math.max(2.2, d * .7);
            st.glow = lt > .8 && lt < .9 + (T - .9) * .5 ? lt : 0;
            taps.push([tgt, seg(lt, .9, T)]);
            const z = ease(seg(lt, .3, 1));
            zoom = sc.target === 'dashboard' ? { x: tgt[0], y: tgt[1], s: 1 + .1 * z } : it.platform === 'fb' ? { x: tgt[0] - 60, y: tgt[1], s: 1 + .12 * z } : { x: tgt[0] - 10, y: tgt[1] + 20, s: 1 + .4 * z };
        } else if (K === 'search') {
            const T1 = .7 + Math.min(1.6, d * .35), tt = T1 + .6;
            st.typed = Math.round(str(sc.query).length * seg(lt, .7, T1));
            st.filt = seg(lt, T1 + .2, T1 + .6);
            taps.push([tgt, seg(lt, tt, Math.min(d - .1, tt + 1.4))]);
            const z = ease(seg(lt, .2, .7)), m = ease(seg(lt, tt - .6, tt));
            zoom = { x: S.x + 40, y: S.y + 60, s: 1 + lerp(.5, .3, m) * z };
        } else if (K === 'toggle') {
            const tOn = Math.min(1.9, d * .4);
            st.on = ease(seg(lt, tOn, tOn + .25)); st.glow = lt < tOn + .2 ? lt : 0; st.burst = seg(lt, tOn + .1, tOn + 1.2);
            taps.push([tgt, seg(lt, tOn - .9, tOn + .9)]);
            zoom = { x: tgt[0] - 5, y: tgt[1], s: 1 + .32 * ease(seg(lt, .3, 1)) };
        } else if (K === 'choice') {
            const tS = Math.min(1.6, d * .3), tB = Math.min(d - .5, tS + 1.5), btn = Sx.button(sc);
            st.sel = ease(seg(lt, tS, tS + .2)); st.glow = lt < tS + .2 ? lt : 0; st.press = seg(lt, tB, tB + .6);
            taps.push([tgt, seg(lt, tS - .9, tS + .9)], [btn, seg(lt, tB - .7, tB + .8), tgt]);
            zoom = { x: S.x + S.w / 2, y: Sx.optY(sc, 0), s: 1 + .1 * ease(seg(lt, .3, 1)) };
        } else if (K === 'status') {
            st.p = seg(lt, .4, Math.min(d - .5, 2.6)); st.glow = st.p >= 1 ? lt : 0;
            zoom = { x: tgt[0], y: tgt[1], s: 1 + .1 * ease(seg(lt, Math.min(d - .5, 2.6), Math.min(d - .2, 3.3))) };
        } else if (K === 'list') {
            const T = Math.max(2.2, d * .7);
            st.glow = lt > .8 && lt < .9 + (T - .9) * .5 ? lt : 0;
            taps.push([tgt, seg(lt, .9, T)]);
            zoom = { x: S.x + S.w / 2, y: tgt[1], s: 1 + .1 * ease(seg(lt, .3, 1)) };
        } else if (K === 'insights') {
            st.p = seg(lt, .3, 1.5); st.glow = lt > 1.5 ? lt : 0;
            taps.push([tgt, seg(lt, 1.4, Math.min(d - .1, 3))]);
            zoom = { x: S.x + S.w / 2, y: S.y + 450, s: 1 + .1 * ease(seg(lt, .3, 1)) };
        }
        return { draw: ox => Sx.draw(ox, sc, it, st), taps, zoom, st, kind: K, tgt };
    }
    const zmap = (z, x, y) => (z ? [z.x + (x - z.x) * z.s, z.y + (y - z.y) * z.s] : [x, y]);

    // ---------------- scenes ----------------
    function drawHook(it, lt, d) {
        pop(lt, .05, 340, () => line(it.hook, 340, 84));
        pop(lt, .55, 450, () => line(it.hook_sub, 450, 50, '#ffb347'));
        const cx = 140, cy = 560, cw = 800, ch = 800, e = out(seg(lt, .1, .7));
        ctx.save(); ctx.globalAlpha = e; ctx.translate(0, (1 - e) * 120);
        ctx.shadowColor = 'rgba(0,0,0,.5)'; ctx.shadowBlur = 50; ctx.fillStyle = '#0d0b1d'; rr(cx, cy, cw, ch, 40); ctx.fill(); ctx.shadowBlur = 0;
        const pill = (label, x, col) => { ctx.font = `700 38px ${FONT}`; const w = ctx.measureText(label).width + 44; ctx.fillStyle = col; rr(x, cy + 30, w, 64, 32); ctx.fill(); ctx.fillStyle = '#fff'; ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillText(label, x + 22, cy + 63); return w; };
        if (it.hook_visual === 'blur') {
            photos();
            ctx.save(); rr(cx, cy, cw, ch, 40); ctx.clip();
            ctx.drawImage(BLUR, 0, 150, 800, 800, cx, cy, cw, ch);
            const sx = cx + cw * (.5 - .42 * Math.cos(seg(lt, 1, d) * Math.PI * 1.6));
            ctx.save(); ctx.beginPath(); ctx.rect(cx, cy, sx - cx, ch); ctx.clip(); ctx.drawImage(PHOTO, 0, 150, 800, 800, cx, cy, cw, ch); ctx.restore();
            ctx.restore();
            ctx.fillStyle = '#fff'; ctx.fillRect(sx - 3, cy, 6, ch); ctx.beginPath(); ctx.arc(sx, cy + ch / 2, 40, 0, 7); ctx.fill();
            ctx.fillStyle = '#ff3d8b';
            [[-1, -26, -8], [1, 26, 8]].forEach(([, a, b]) => { ctx.beginPath(); ctx.moveTo(sx + a, cy + ch / 2); ctx.lineTo(sx + b, cy + ch / 2 - 14); ctx.lineTo(sx + b, cy + ch / 2 + 14); ctx.fill(); });
            pill('HD ✓', cx + 30, '#22c55e');
            ctx.font = `700 38px ${FONT}`; pill('✗ ' + WD.blur, cx + cw - 30 - (ctx.measureText('✗ ' + WD.blur).width + 44), '#ef4444');
        } else {
            // Views ka graph: pehle seedha (setting OFF), phir upar (ON)
            const p = seg(lt, .6, Math.max(1.6, d - .4)), on = p > .45;
            ctx.strokeStyle = 'rgba(255,255,255,.08)'; ctx.lineWidth = 2;
            for (let i = 1; i < 5; i++) { ctx.beginPath(); ctx.moveTo(cx + 60, cy + 150 + i * 120); ctx.lineTo(cx + cw - 60, cy + 150 + i * 120); ctx.stroke(); }
            eye(cx + 90, cy + 190, 22, '#fff'); text('views', cx + 125, cy + 192, 34, '#fff', 700);
            const pts = [];
            for (let i = 0; i <= 20; i++) {
                const u = i / 20, x = cx + 60 + u * (cw - 120);
                const y = u < .5 ? cy + 690 - 30 * Math.sin(u * 9) * .3 - u * 20 : cy + 690 - 10 - Math.pow((u - .5) * 2, 1.6) * 430;
                pts.push([x, y]);
            }
            const upto = Math.floor(lerp(1, 20, p));
            ctx.lineWidth = 10; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.strokeStyle = '#ef4444'; ctx.beginPath(); pts.slice(0, Math.min(upto, 10) + 1).forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y))); ctx.stroke();
            if (upto > 10) { ctx.strokeStyle = '#22c55e'; ctx.beginPath(); pts.slice(10, upto + 1).forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y))); ctx.stroke(); const [lx, ly] = pts[upto]; ctx.fillStyle = '#22c55e'; ctx.beginPath(); ctx.arc(lx, ly, 16, 0, 7); ctx.fill(); }
            pill('OFF', cx + 60, '#ef4444');
            if (on) { const a = back(seg(p, .45, .6)); ctx.save(); ctx.translate(cx + cw - 180, cy + 62); ctx.scale(a, a); ctx.translate(-(cx + cw - 180), -(cy + 62)); pill('ON ✓', cx + cw - 230, '#22c55e'); ctx.restore(); }
        }
        ctx.strokeStyle = '#fff'; ctx.lineWidth = 6; rr(cx, cy, cw, ch, 40); ctx.stroke();
        ctx.restore();
        const a = seg(lt, 1.2, 1.6);
        if (a > 0) { const y = 1430 + Math.sin(lt * 6) * 14; ctx.fillStyle = `rgba(255,216,77,${a})`; ctx.beginPath(); ctx.moveTo(W / 2 - 40, y - 20); ctx.lineTo(W / 2 + 40, y - 20); ctx.lineTo(W / 2, y + 30); ctx.fill(); }
    }

    function drawStep(it, k, lt, d, tl) {
        const n = it.steps.length, sc = it.steps[k].screen, cap = it.steps[k].caption || [];
        pop(lt, .05, 296, () => {
            const label = `${WD.step} ${k + 1}/${n}`;
            ctx.font = `700 36px ${FONT}`; const w = ctx.measureText(label).width + 60;
            const g = ctx.createLinearGradient(W / 2 - w / 2, 0, W / 2 + w / 2, 0); g.addColorStop(0, '#ff3d8b'); g.addColorStop(1, '#ff9b3d');
            ctx.fillStyle = g; rr(W / 2 - w / 2, 264, w, 64, 32); ctx.fill();
            ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(label, W / 2, 298);
        });
        pop(lt, .2, 384, () => line(cap[0], 384, 56));
        pop(lt, .35, 452, () => line(cap[1], 452, 60));

        const enter = k === 0 ? out(seg(lt, 0, .55)) : 1, slide = k === 0 ? 1 : ease(seg(lt, 0, .45));
        const cur = plan(sc, it, lt, d);
        const dPrev = k > 0 ? tl.cuts[k + 1] - tl.cuts[k] : 0;
        const prev = k > 0 ? plan(it.steps[k - 1].screen, it, dPrev, dPrev) : null;
        const zoom = slide < 1 ? null : cur.zoom;
        ctx.save(); ctx.translate(0, (1 - enter) * 1150);
        phone(() => { if (prev && slide < 1) prev.draw(S.x - slide * S.w); cur.draw(S.x + (1 - slide) * S.w); }, zoom);
        ctx.restore();
        if (slide < 1) return;
        const home = [W / 2 + 130, 1400];
        cur.taps.forEach(([pt, p, from]) => tap(...zmap(zoom, ...pt), p, from ? zmap(zoom, ...from) : home));
        if (cur.kind === 'toggle' && cur.st.burst > 0 && cur.st.burst < 1) {
            const [x, y] = zmap(zoom, ...cur.tgt), b = cur.st.burst;
            for (let i = 0; i < 18; i++) { const a = i / 18 * 6.283, r = 40 + b * 200; ctx.fillStyle = ['#ffd84d', '#ff3d8b', '#4ade80', '#3d8bfd'][i % 4]; ctx.globalAlpha = 1 - b; ctx.beginPath(); ctx.arc(x + Math.cos(a) * r, y + Math.sin(a) * r, 9, 0, 7); ctx.fill(); }
            ctx.globalAlpha = 1;
        }
    }

    function drawResult(it, lt) {
        pop(lt, .05, 318, () => line(it.result[0], 318, 58));
        pop(lt, .2, 394, () => line(it.result[1], 394, 74));
        pop(lt, .9, 466, () => line(it.result_sub, 466, 38, '#ffb347', 600));
        photos();
        phone(() => {
            const s = 1 + lt * .01, ih = S.h, iw = ih * PHOTO.width / PHOTO.height;
            ctx.save(); ctx.translate(S.x + S.w / 2, S.y + S.h / 2); ctx.scale(s, s); ctx.drawImage(PHOTO, -iw / 2, -ih / 2, iw, ih); ctx.restore();
            const g = ctx.createLinearGradient(0, S.y + 500, 0, S.y + 940); g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(1, 'rgba(0,0,0,.55)');
            ctx.fillStyle = g; ctx.fillRect(S.x, S.y + 500, S.w, S.h - 500);
            status(S.x, true); text('Reels', S.x + 30, S.y + 96, 29, '#fff', 700);
            const ix = S.x + S.w - 50, by = S.y + 900; // Reels safe zone ke andar
            heart(ix, by - 330, 21, '#fff'); text('8.4K', ix, by - 290, 17, '#fff', 600, 'center');
            bubble(ix, by - 225, 21, '#fff'); text('312', ix, by - 185, 17, '#fff', 600, 'center');
            plane(ix, by - 120, 21, '#fff'); text('1.9K', ix, by - 80, 17, '#fff', 600, 'center');
            avatar(S.x + 54, by, 26); text('my_page', S.x + 94, by, 21, '#fff', 700);
            const hp = back(seg(lt, .5, 1));
            if (hp > 0) {
                ctx.save(); ctx.translate(S.x + S.w - 100, S.y + 170); ctx.scale(hp, hp);
                ctx.font = `800 30px ${UI}`; const bw = Math.max(110, ctx.measureText(str(it.badge)).width + 40);
                ctx.fillStyle = '#22c55e'; rr(-bw / 2, -32, bw, 64, 18); ctx.fill(); text(str(it.badge), 0, 2, 30, '#fff', 800, 'center'); ctx.restore();
            }
            const vp = ease(seg(lt, .9, 3.2)), v = lerp(1.2, 12.4, vp);
            ctx.fillStyle = 'rgba(0,0,0,.5)'; rr(S.x + 22, S.y + 140, 240, 58, 29); ctx.fill();
            eye(S.x + 58, S.y + 169, 17, '#fff'); text(v.toFixed(1) + 'K views', S.x + 86, S.y + 170, 23, '#fff', 700);
            if (vp > 0) { ctx.fillStyle = '#4ade80'; ctx.beginPath(); ctx.moveTo(S.x + 240, S.y + 158); ctx.lineTo(S.x + 252, S.y + 178); ctx.lineTo(S.x + 228, S.y + 178); ctx.fill(); }
        }, null, true);
    }

    function drawCta(it, lt) {
        pop(lt, .05, 330, () => line(it.cta[0], 330, 58));
        pop(lt, .2, 420, () => line(it.cta[1], 420, 88));
        const e = back(seg(lt, .3, .8));
        ctx.save(); ctx.translate(W / 2, 760); ctx.scale(e, e); avatar(0, 0, 150, it.platform === 'fb'); ctx.restore();
        pop(lt, .5, 965, () => text('my_page', W / 2, 965, 46, '#fff', 700, 'center'));
        const followed = lt > 1.7, pulse = followed ? 1 : 1 + .05 * Math.sin(lt * 8);
        pop(lt, .7, 1090, () => {
            ctx.save(); ctx.translate(W / 2, 1090); ctx.scale(pulse, pulse);
            ctx.fillStyle = followed ? '#3a3a4a' : (it.platform === 'fb' ? '#0866ff' : '#3d8bfd'); rr(-260, -66, 520, 132, 30); ctx.fill();
            text(followed ? 'Following ✓' : 'Follow', 0, 4, 54, '#fff', 800, 'center'); ctx.restore();
        });
        tap(W / 2 + 120, 1100, seg(lt, .8, 2.6), [W / 2 + 260, 1400]);
        pop(lt, 2.0, 1292, () => {
            ctx.font = `700 52px ${FONT}`; const tw = ctx.measureText(noEmoji(it.share)).width;
            plane(W / 2 - tw / 2 - 18, 1292, 28, '#ffd84d');
            line(it.share, 1292, 52, '#fff', 700, 30);
        });
    }

    // ---------------- timeline ----------------
    function speech(it) {
        return [it.say_hook, ...it.steps.map(s => s.say), it.say_result, it.say_cta].map(noEmoji);
    }
    function timeline(it, voice) {
        const segs = speech(it), n = segs.length;
        if (voice && voice.starts && voice.starts.length === n) {
            const cuts = voice.starts.map((s, i) => (i === 0 ? 0 : LEAD + s - .15));
            return { total: LEAD + voice.seconds + 1.0, cuts, voiceAt: LEAD };
        }
        // Bina awaaz: padhne ke andaaze se (har tukda kam se kam utna jitna animation ko chahiye)
        const min = i => (i === 0 ? 4.5 : i === n - 1 ? 4 : i === n - 2 ? 5 : 4.6);
        const cuts = [0];
        segs.forEach((s, i) => { if (i < n - 1) cuts.push(cuts[i] + Math.max(min(i), .6 + str(s).length / 15)); });
        return { total: cuts[n - 1] + Math.max(4, .6 + str(segs[n - 1]).length / 15) + .8, cuts, voiceAt: LEAD };
    }

    function frame(c, it, tl, t) {
        ctx = c;
        FONT = it.language === 'gujarati' ? '"Noto Sans Gujarati", "Noto Sans Devanagari", sans-serif' : '"Noto Sans Devanagari", sans-serif';
        WD = WORD[it.language] || WORD.hindi;
        bg(t);
        const cuts = tl.cuts, n = it.steps.length;
        let i = 0; while (i + 1 < cuts.length && t >= cuts[i + 1]) i++;
        const lt = t - cuts[i], d = (i + 1 < cuts.length ? cuts[i + 1] : tl.total) - cuts[i];
        if (i === 0) drawHook(it, lt, d);
        else if (i <= n) drawStep(it, i - 1, lt, d, tl);
        else if (i === n + 1) drawResult(it, lt);
        else drawCta(it, lt);
        if (i > 0) { const f = 1 - seg(lt, 0, .22); if (f > 0) { ctx.fillStyle = `rgba(255,255,255,${.4 * f})`; ctx.fillRect(0, 0, W, H); } }
        if (t > tl.total - .5) { ctx.fillStyle = `rgba(0,0,0,${seg(t, tl.total - .5, tl.total)})`; ctx.fillRect(0, 0, W, H); }
    }

    // Cover = hook ka wo pal jab dono line dikh rahi hon
    const COVER_T = 2.6;
    function drawCoverAt(canvas, it) {
        const c = canvas.getContext('2d'), s = canvas.width / W;
        c.setTransform(s, 0, 0, s, 0, 0);
        frame(c, it, timeline(it, null), COVER_T);
    }
    function coverDataUrl(it) {
        const cv = document.createElement('canvas'); cv.width = 1080; cv.height = 1920;
        drawCoverAt(cv, it);
        return cv.toDataURL('image/jpeg', 0.9);
    }

    return { LEAD, speech, timeline, frame, drawCoverAt, coverDataUrl };
})();
</script>
