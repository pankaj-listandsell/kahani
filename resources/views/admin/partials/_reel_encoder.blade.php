{{--
    🎞 Reel encoder — canvas animation ko MP4 me badalna aur awaaz ke saath preview chalana.
    Animation wale studios (Quiz…) apna `draw(ctx, t)` dete hain (1080×1920 design coords), baaki kaam yahan:
      ReelEncoder.encode({ total, draw }, onProgress)  → Blob (MP4 via WebCodecs; warna webm via MediaRecorder)
      ReelEncoder.play({ canvas, total, draw, sounds, onEnd }) → { stop } — sounds = [{ url, at, gain, offset, duration }]
                                                              (offset / duration = file ka sirf ek hissa)
    Awaaz final video me server jodta hai; preview me wahi sound Web Audio se usi samay par bajte hain.
    Zaroorat: mp4-muxer (CDN) pehle load ho.
--}}
<script>
window.ReelEncoder = (function () {
    const DW = 1080;

    /** ctx ko design coords (default 1080 chauda, 16:9 me 1920) par set karo aur pichhle frame ki state saaf karo. */
    function prep(ctx, canvas, designWidth = DW) {
        const s = canvas.width / designWidth;
        ctx.setTransform(s, 0, 0, s, 0, 0);
        ctx.globalAlpha = 1; ctx.shadowBlur = 0; ctx.shadowColor = 'transparent'; ctx.shadowOffsetX = 0; ctx.shadowOffsetY = 0;
        ctx.setLineDash([]); ctx.lineDashOffset = 0;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    }

    /** Ek saans: page / progress ko mauka do. setTimeout nahi — doosra tab kholne par browser use 1 sec+ tak rok deta hai. */
    const breathe = (() => {
        const ch = new MessageChannel(), waiting = [];
        ch.port1.onmessage = () => { const r = waiting.shift(); r && r(); };
        return () => new Promise(r => { waiting.push(r); ch.port2.postMessage(0); });
    })();

    /**
     * Ek naam ka kaam ek waqt me ek hi — baaki line me. Studios: turn('voice' | 'save', fn); encode khud line me lagta hai.
     * (Server par kai ffmpeg / TTS ek saath = memory khatam, signal 9 — isliye har kism ka sirf ek.)
     */
    const lines = {};
    function turn(name, fn) {
        const job = (lines[name] || Promise.resolve()).then(fn);
        lines[name] = job.catch(() => {});
        return job;
    }

    /**
     * Kai video: ek ki awaaz ban rahi ho, doosri encode ho rahi ho aur teesri save — teeno saath (turn ke sahare).
     * fn(item, index) khud apni galti sambhale; kram wahi rehta hai.
     */
    async function pool(list, fn, size = 3) {
        let next = 0;
        const worker = async () => { while (next < list.length) { const i = next++; await fn(list[i], i); } };
        await Promise.all(Array.from({ length: Math.min(size, list.length) }, worker));
    }

    /** Poori video → Blob. total = second, draw(ctx, t). Ek waqt me ek hi encode. */
    const encode = (opts, onProgress) => turn('encode', () => encodeNow(opts, onProgress));

    // Server ab dobara encode nahi karta (copy) — yahi bitrate final file ka size hai
    async function encodeNow({ total, draw, fps = 30, width = 720, height = 1280, designWidth = DW, bitrate = 2_000_000 }, onProgress) {
        const canvas = document.createElement('canvas');
        canvas.width = width; canvas.height = height;
        const ctx = canvas.getContext('2d', { alpha: false });
        const n = Math.ceil(total * fps);

        if (window.VideoEncoder && window.Mp4Muxer) {
            let cfg = null;
            for (const codec of ['avc1.640028', 'avc1.4d0028', 'avc1.42e028', 'avc1.42001f']) {
                const c = { codec, width, height, bitrate, framerate: fps, avc: { format: 'avc' } };
                try { if ((await VideoEncoder.isConfigSupported(c)).supported) { cfg = c; break; } } catch (e) {}
            }
            if (cfg) {
                const muxer = new Mp4Muxer.Muxer({
                    target: new Mp4Muxer.ArrayBufferTarget(),
                    video: { codec: 'avc', width, height, frameRate: fps },
                    fastStart: 'in-memory',
                });
                let err = null, wake = null;
                const enc = new VideoEncoder({ output: (chunk, meta) => muxer.addVideoChunk(chunk, meta), error: e => { err = e; wake && wake(); } });
                enc.configure(cfg);
                const canDequeue = 'ondequeue' in enc;
                if (canDequeue) enc.ondequeue = () => { wake && wake(); };
                for (let i = 0; i < n; i++) {
                    if (err) throw err;
                    prep(ctx, canvas, designWidth);
                    draw(ctx, i / fps);
                    const vf = new VideoFrame(canvas, { timestamp: Math.round(i * 1e6 / fps), duration: Math.round(1e6 / fps) });
                    enc.encode(vf, { keyFrame: i % (fps * 2) === 0 });
                    vf.close();
                    while (!err && enc.encodeQueueSize > 6) await (canDequeue ? new Promise(r => { wake = r; }) : breathe());
                    if (i % 15 === 0) { onProgress && onProgress(Math.round(100 * i / n), i / fps); await breathe(); }
                }
                await enc.flush();
                enc.close();
                if (err) throw err;
                muxer.finalize();
                onProgress && onProgress(100);
                return new Blob([muxer.target.buffer], { type: 'video/mp4' });
            }
        }

        // Fallback: real-time recording (video jitni lambi utna time lagega)
        if (!canvas.captureStream || !window.MediaRecorder) throw new Error('Is browser me video nahi ban sakti — Chrome ya Edge use karo.');
        const mime = ['video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'].find(m => MediaRecorder.isTypeSupported(m));
        const rec = new MediaRecorder(canvas.captureStream(fps), { mimeType: mime, videoBitsPerSecond: bitrate });
        const parts = [];
        rec.ondataavailable = e => e.data.size && parts.push(e.data);
        const done = new Promise(r => { rec.onstop = r; });
        rec.start(1000);
        const t0 = performance.now();
        await new Promise(resolve => {
            const loop = () => {
                const t = (performance.now() - t0) / 1000;
                prep(ctx, canvas, designWidth);
                draw(ctx, Math.min(t, total));
                onProgress && onProgress(Math.min(99, Math.round(100 * t / total)));
                if (t >= total) { resolve(); return; }
                requestAnimationFrame(loop);
            };
            loop();
        });
        rec.stop();
        await done;
        return new Blob(parts, { type: 'video/webm' });
    }

    // Sound files ek baar hi download/decode hon (tick / ding har preview me wahi)
    const buffers = new Map();
    let audioCtx = null;
    function loadBuffer(ac, url) {
        if (!buffers.has(url)) {
            buffers.set(url, fetch(url).then(r => r.arrayBuffer()).then(b => ac.decodeAudioData(b)).catch(() => null));
        }
        return buffers.get(url);
    }

    /**
     * Canvas par live preview. sounds diye hon to Web Audio ki ghadi se chalta hai (awaaz aur
     * animation ek saath); warna sirf animation. Koi sound load na ho to bhi preview chalta hai.
     */
    function play({ canvas, total, draw, sounds = [], designWidth = DW, onEnd }) {
        const ctx = canvas.getContext('2d');
        let raf = null, stopped = false, nodes = [], clock = null;
        const stop = () => {
            if (stopped) return;
            stopped = true;
            cancelAnimationFrame(raf);
            nodes.forEach(n => { try { n.stop(); } catch (e) {} });
            onEnd && onEnd();
        };
        const start = () => {
            if (stopped) return;
            const loop = () => {
                const t = clock();
                if (t >= total) { stop(); return; }
                prep(ctx, canvas, designWidth);
                draw(ctx, Math.max(0, t));
                raf = requestAnimationFrame(loop);
            };
            loop();
        };

        const AC = window.AudioContext || window.webkitAudioContext;
        if (sounds.length && AC) {
            audioCtx = audioCtx || new AC();
            const ac = audioCtx;
            Promise.all([ac.resume(), ...sounds.map(s => loadBuffer(ac, s.url))]).then(([, ...bufs]) => {
                if (stopped) return;
                const t0 = ac.currentTime + 0.12;
                bufs.forEach((buf, i) => {
                    if (!buf) return;
                    const src = ac.createBufferSource(), gain = ac.createGain();
                    src.buffer = buf; gain.gain.value = sounds[i].gain ?? 1;
                    src.connect(gain).connect(ac.destination);
                    const s = sounds[i], off = Math.max(0, s.offset || 0);
                    if (s.duration > 0) src.start(t0 + Math.max(0, s.at), off, s.duration); else src.start(t0 + Math.max(0, s.at), off);
                    nodes.push(src);
                });
                clock = () => ac.currentTime - t0;
                start();
            }).catch(() => { const p0 = performance.now(); clock = () => (performance.now() - p0) / 1000; start(); });
        } else {
            const p0 = performance.now();
            clock = () => (performance.now() - p0) / 1000;
            start();
        }
        return { stop };
    }

    return { prep, encode, play, turn, pool };
})();
</script>
