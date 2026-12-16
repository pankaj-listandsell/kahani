import fs from 'node:fs';
import { MsEdgeTTS, OUTPUT_FORMAT } from 'msedge-tts';

function arg(name, fallback = '') {
    const idx = process.argv.indexOf(`--${name}`);
    return idx !== -1 && process.argv[idx + 1] !== undefined ? process.argv[idx + 1] : fallback;
}

const rawVoice = arg('voice', 'hi-IN-MadhurNeural');
const rate = arg('rate', '+0%');
const pitch = arg('pitch', '+0Hz');
const outPath = arg('out');
const textFile = arg('text-file');

if (!outPath || !textFile || !fs.existsSync(textFile)) {
    console.error('Usage: node bin/edge-tts.mjs --voice <voice> --rate <rate> --pitch <pitch> --text-file <utf8.txt> --out <out.mp3>');
    process.exit(2);
}

const rawText = fs.readFileSync(textFile, 'utf8').replace(/^\uFEFF/, '').trim();
if (!rawText) {
    console.error('Edge TTS: empty text input.');
    process.exit(2);
}

// Microsoft Edge Read Aloud expects "Microsoft Server Speech Text to Speech Voice (locale, Name)".
function resolveVoice(v) {
    const m = /^([a-z]{2,}-[A-Z]{2})-(.+)$/.exec(v);
    if (m) {
        return {
            name: `Microsoft Server Speech Text to Speech Voice (${m[1]}, ${m[2]})`,
            locale: m[1],
        };
    }
    const lm = /\(([a-z]{2,}-[A-Z]{2}),/.exec(v);
    return { name: v, locale: lm ? lm[1] : 'hi-IN' };
}

const escapeXml = (s) => String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');

function chunkText(text, maxChars = 1600) {
    const parts = text.split(/(?<=[।.!?\n])\s+/).filter(Boolean);
    const out = [];
    let cur = '';
    for (const p of parts) {
        if (p.length > maxChars) {
            if (cur) { out.push(cur); cur = ''; }
            for (let i = 0; i < p.length; i += maxChars) {
                out.push(p.slice(i, i + maxChars));
            }
            continue;
        }
        const next = cur ? `${cur} ${p}` : p;
        if (next.length > maxChars && cur) {
            out.push(cur);
            cur = p;
        } else {
            cur = next;
        }
    }
    if (cur) out.push(cur);
    return out.length ? out : [text];
}

function streamToBuffer(readable) {
    return new Promise((resolve, reject) => {
        const chunks = [];
        readable.on('data', (d) => chunks.push(Buffer.isBuffer(d) ? d : Buffer.from(d)));
        readable.on('end', () => resolve(Buffer.concat(chunks)));
        readable.on('error', reject);
    });
}

async function synthesizeOnce(voiceName, locale, chunks) {
    const tts = new MsEdgeTTS({ connectionTimeoutMs: 15000, synthesisTimeoutMs: 60000 });
    try {
        await tts.setMetadata(voiceName, OUTPUT_FORMAT.AUDIO_24KHZ_48KBITRATE_MONO_MP3, { voiceLocale: locale });
        const buffers = [];
        for (const piece of chunks) {
            const { audioStream } = tts.toStream(escapeXml(piece), { rate, pitch });
            const buf = await streamToBuffer(audioStream);
            if (buf.length > 0) buffers.push(buf);
        }
        const combined = Buffer.concat(buffers);
        if (combined.length < 200) {
            throw new Error('Edge TTS returned empty audio.');
        }
        return combined;
    } finally {
        try { tts.close(); } catch {}
    }
}

async function run() {
    const { name: voiceName, locale } = resolveVoice(rawVoice);
    const chunks = chunkText(rawText);

    let lastErr = null;
    for (let attempt = 1; attempt <= 3; attempt++) {
        try {
            const combined = await synthesizeOnce(voiceName, locale, chunks);
            fs.writeFileSync(outPath, combined);
            return;
        } catch (err) {
            lastErr = err;
            if (attempt < 3) {
                await new Promise((r) => setTimeout(r, 400 * attempt));
            }
        }
    }
    throw lastErr;
}

run().catch((err) => {
    console.error(err?.stack || err?.message || String(err));
    process.exit(1);
});
