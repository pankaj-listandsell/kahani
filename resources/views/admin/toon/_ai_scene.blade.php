{{--
    🎬 AI Cinematic Video (it.style = 'ai_scene') — har drishya ke liye Cloudflare AI vertical 9:16 painting,
    Ken Burns camera motion (zoom_in | zoom_out | pan_left | pan_right), smooth cross-dissolve transitions,
    golden embers, glassmorphic cards aur seekh.
--}}
<script>
window.ToonAiSceneFactory = function (h) {
    const { K, W, H, Y, clamp, lerp, easeOut, easeInOut, easeBack, rgba, glowDisc, pill, textBox, card, theme,
            effect, mandala, GOLD, imgReady, background } = h;
    const TAU = Math.PI * 2;
    const EMBERS = Array.from({ length: 28 }, (_, i) => ({
        x: ((i * 197 + 43) % 1000) / 1000,
        y: ((i * 313 + 71) % 1000) / 1000,
        r: 2 + (i % 4) * 1.4,
        sp: 18 + (i % 5) * 9,
        ph: i * 0.9,
    }));

    /** Cover-fit AI painting + Ken Burns camera motion (zoom/pan). */
    function drawCamImage(ctx, img, camera, local, dur, alpha = 1) {
        if (!imgReady(img) || alpha <= 0.01) return false;
        const p = easeInOut(clamp(local / Math.max(2, dur)));
        let scale = 1.04, dx = 0, dy = 0;
        if (camera === 'zoom_out') {
            scale = lerp(1.15, 1.02, p);
            dy = lerp(-14, 6, p);
        } else if (camera === 'pan_left') {
            scale = 1.13;
            dx = lerp(42, -42, p);
        } else if (camera === 'pan_right') {
            scale = 1.13;
            dx = lerp(-42, 42, p);
        } else {
            scale = lerp(1.02, 1.15, p);
            dy = lerp(10, -14, p);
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

    /** Cinematic dark vignette + golden dust particles (keeps text crisp over AI paintings). */
    function atmosphere(ctx, it, t) {
        const top = ctx.createLinearGradient(0, 0, 0, 540);
        top.addColorStop(0, 'rgba(8,5,12,0.72)');
        top.addColorStop(0.55, 'rgba(8,5,12,0.22)');
        top.addColorStop(1, 'rgba(8,5,12,0)');
        ctx.fillStyle = top;
        ctx.fillRect(0, 0, W, 540);

        const bot = ctx.createLinearGradient(0, 1020, 0, H);
        bot.addColorStop(0, 'rgba(6,4,10,0)');
        bot.addColorStop(0.4, 'rgba(6,4,10,0.48)');
        bot.addColorStop(0.8, 'rgba(5,3,8,0.88)');
        bot.addColorStop(1, 'rgba(5,3,8,0.94)');
        ctx.fillStyle = bot;
        ctx.fillRect(0, 1020, W, H - 1020);

        const th = theme(it);
        ctx.save();
        EMBERS.forEach(e => {
            const py = ((e.y * H - t * e.sp) % H + H) % H;
            const px = e.x * W + Math.sin(t * 0.9 + e.ph) * 28;
            ctx.globalAlpha = 0.25 + 0.35 * (0.5 + 0.5 * Math.sin(t * 2 + e.ph));
            ctx.fillStyle = th.accent || GOLD;
            ctx.beginPath();
            ctx.arc(px, py, e.r, 0, TAU);
            ctx.fill();
        });
        ctx.restore();
    }

    /** Smooth scene backdrop with cross-dissolve from previous image + fallback to theme gradient. */
    function sceneLayer(ctx, it, img, prevImg, camera, local, dur, t) {
        const cross = local < 0.48 ? easeInOut(clamp(local / 0.48)) : 1;
        const hasCur = imgReady(img);
        const hasPrev = imgReady(prevImg) && prevImg !== img && cross < 1;

        if (!hasCur && !hasPrev) {
            background(ctx, it, t);
            mandala(ctx, 540, 620, 340, t * 0.2, theme(it).accent, 0.22, 1);
            atmosphere(ctx, it, t);
            return;
        }
        ctx.fillStyle = '#07050c';
        ctx.fillRect(0, 0, W, H);
        if (hasPrev) {
            drawCamImage(ctx, prevImg, 'zoom_out', dur, dur, 1);
        }
        if (hasCur) {
            drawCamImage(ctx, img, camera, local, dur, hasPrev ? cross : 1);
        }
        atmosphere(ctx, it, t);
    }

    function hookCard(ctx, it, text, local, cy = 480) {
        const s = K.str(text).trim();
        if (!s) return;
        const a = easeBack(local / 0.55);
        if (a <= 0.01) return;
        const th = theme(it);
        ctx.save();
        ctx.globalAlpha *= clamp(a);
        ctx.translate(540, cy);
        ctx.scale(a, a);
        ctx.translate(-540, -cy);
        ctx.fillStyle = 'rgba(14,8,12,0.72)';
        ctx.strokeStyle = rgba(th.accent || GOLD, 0.85);
        ctx.lineWidth = 4;
        ctx.shadowColor = 'rgba(0,0,0,0.65)';
        ctx.shadowBlur = 32;
        ctx.beginPath();
        ctx.roundRect(96, cy - 150, W - 192, 300, 42);
        ctx.fill();
        ctx.stroke();
        ctx.shadowBlur = 0;
        textBox(ctx, s, 540, cy, W - 260, 230, 64, '#fff7e0', { minSize: 32, shadow: 'rgba(0,0,0,0.7)' });
        ctx.restore();
    }

    function upayPanel(ctx, it, item, local) {
        const a = easeBack((local - 0.15) / 0.5);
        if (a <= 0.01) return;
        const th = theme(it);
        const pts = (item.points || []).slice(0, 3);
        const hBox = 180 + Math.max(1, pts.length) * 110;
        const cy = 690;
        ctx.save();
        ctx.globalAlpha *= clamp(a);
        ctx.translate(540, cy);
        ctx.scale(a, a);
        ctx.translate(-540, -cy);
        ctx.fillStyle = 'rgba(12,7,14,0.82)';
        ctx.strokeStyle = rgba(th.accent || GOLD, 0.9);
        ctx.lineWidth = 4;
        ctx.beginPath();
        ctx.roundRect(84, cy - hBox / 2, W - 168, hBox, 38);
        ctx.fill();
        ctx.stroke();
        ctx.restore();

        pill(ctx, '✨ ' + (item.name || 'उपाय'), 540, cy - hBox / 2, {
            bg: rgba(th.accent || GOLD, 0.95), fg: '#200f06', size: 38, padX: 38, scale: a,
        });
        pts.forEach((p, idx) => {
            const q = easeOut((local - 0.35 - idx * 0.25) / 0.4);
            if (q <= 0.01) return;
            const py = cy - hBox / 2 + 120 + idx * 105;
            ctx.save();
            ctx.globalAlpha *= q;
            ctx.fillStyle = rgba(th.accent || GOLD, 0.18);
            ctx.beginPath();
            ctx.roundRect(130, py - 40, W - 260, 82, 22);
            ctx.fill();
            textBox(ctx, (idx + 1) + '. ' + p, 540, py, W - 310, 66, 36, '#fff8eb', { minSize: 24 });
            ctx.restore();
        });
    }

    return {
        bg() {},
        intro(ctx, it, { local, t }) {
            sceneLayer(ctx, it, it._imgEl, null, 'zoom_in', local, 6, t);
            effect(ctx, 'rays', 540, 560, local, t, theme(it).accent);
            hookCard(ctx, it, K.str(it.question_hook).trim() || K.str(it.title), local, 470);
        },
        overview(ctx, it, { local, dur, t }) {
            const firstSceneImg = (it.items[0] && it.items[0]._imgEl) || it._imgEl;
            sceneLayer(ctx, it, firstSceneImg, it._imgEl, 'zoom_out', local, dur, t);
            mandala(ctx, 540, 620, 310, t * 0.25, theme(it).accent, 0.22, easeOut(local / 0.7));
            const src = K.str(it.source).trim();
            if (src) {
                pill(ctx, '✦ ' + src + ' ✦', 540, Y.header + 30, {
                    bg: 'rgba(14,8,14,0.78)', fg: '#ffe6a8', border: rgba(theme(it).accent || GOLD, 0.85),
                    size: 42, scale: easeBack(local / 0.45), padX: 42,
                });
            }
        },
        item(ctx, it, { j, local, dur, t }) {
            const item = it.items[j];
            const prevImg = j === 0
                ? (it._imgEl || null)
                : ((it.items[j - 1] && it.items[j - 1]._imgEl) || it._imgEl || null);
            const curImg = item._imgEl || prevImg;
            sceneLayer(ctx, it, curImg, prevImg, item.camera || 'zoom_in', local, dur, t);
            effect(ctx, item.effect || 'sparkles', 540, 820, local, t, theme(it).accent);
            if (item.type === 'upay') {
                upayPanel(ctx, it, item, local);
            } else if (!item.hide_badge && K.str(item.name).trim()) {   // hide_badge = naam AI ka nahi (line ke pehle shabd)
                const a = Math.min(easeOut((local - 0.15) / 0.35), clamp((dur - local) / 0.35));
                if (a > 0.01) {
                    pill(ctx, item.name, 540, Y.header, {
                        bg: 'rgba(14,8,14,0.72)', fg: '#fff4d6', border: rgba(theme(it).accent || GOLD, 0.85),
                        size: 38, alpha: a, padX: 40,
                    });
                }
            }
        },
        outro(ctx, it, { local, dur, t }) {
            const last = it.items[it.items.length - 1] || {};
            const img = it._imgEl || last._imgEl;
            sceneLayer(ctx, it, img, last._imgEl || null, 'zoom_out', local, dur, t);
            mandala(ctx, 540, 560, 320, t * 0.25, '#ffe8a8', 0.24 * clamp(local / 0.6), 1);
            effect(ctx, 'sparkles', 540, 740, local, t, GOLD);
            const moral = K.str(it.moral).trim();
            if (moral) {
                hookCard(ctx, it, moral, local - 0.15, 480);
            }
            const q = K.str(it.question).trim();
            if (q) {
                pill(ctx, q + ' 👇', 540, 720, {
                    bg: 'rgba(122,31,18,0.92)', fg: '#fff3d6', border: rgba(GOLD, 0.9),
                    size: 38, scale: easeBack((local - 0.9) / 0.45), padX: 36,
                });
            }
        },
        cover(ctx, it) {
            const firstImg = it._imgEl || (it.items[0] && it.items[0]._imgEl);
            sceneLayer(ctx, it, firstImg, null, 'zoom_in', 2, 6, 0.7);
            const th = theme(it);
            glowDisc(ctx, 540, 520, 420, th.accent || GOLD, 0.28);
            const title = K.str(it.title).trim();
            const sub = K.str(it.subtitle).trim();
            const big = (txt, y, sz, min, fg) => {
                if (!txt) return;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                const f = K.fitOneLine(ctx, txt, W - 110, sz, min);
                ctx.lineJoin = 'round';
                ctx.strokeStyle = 'rgba(20,8,4,0.92)';
                ctx.lineWidth = Math.round(f / 5);
                ctx.strokeText(txt, 540, y);
                ctx.shadowColor = 'rgba(255,190,80,0.75)';
                ctx.shadowBlur = 28;
                ctx.fillStyle = fg;
                ctx.fillText(txt, 540, y);
                ctx.restore();
            };
            big(title, 390, 114, 56, '#ffd870');
            big(sub, 515, 76, 40, '#fff3d8');
            const hook = K.str(it.hook).trim();
            if (hook) {
                pill(ctx, hook + ' 👇', 540, 1280, {
                    bg: 'rgba(122,31,18,0.92)', fg: '#fff3d6', border: rgba(GOLD, 0.92), size: 44, padX: 40,
                });
            }
        },
    };
};
</script>
