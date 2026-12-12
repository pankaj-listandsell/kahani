/*
 * 🙏 Bhagwan ke vector chitra (SVG) — ek hi cartoon-bhakti style me, code se banaye.
 *   node resources/deities/build-deities.cjs       →  public/images/deities/<key>.svg
 * Naya bhagwan jodna: DEITIES me ek entry (rang, mukut, haath ki vastu, mudra) aur dobara chalao.
 * Canvas / video engine me: window.ReelDeities (admin/partials/_reel_deities) — wahi keys.
 * viewBox 400×560: sir ~70…230, pair ~545 tak; beech x = 200.
 * SIT me jo keys hain unka baitha (dhyan) roop bhi banta hai: <key>_sit.svg — aankhen band, haath ghutnon par, aasan.
 * CARRY me jo keys hain unka "haath aage" roop: <key>_carry.svg — daayan haath (328, 306) par khaali; laalten / diya / lota / ghanti
 *   engine canvas par usi haath me banata hai (lau hilti hai, dhara girti hai).
 * index.json me har kirdaar ka chehra-meta (skin, kid, face, eyes, sit…) bhi — engine isi se palak jhapakna / bolta munh banata hai.
 */
const fs = require('fs');
const path = require('path');

const OUT = path.join(__dirname, '..', '..', 'public', 'images', 'deities');
const GOLD = '#f2b632', GOLD_D = '#b5760c', INK = '#2b1a12', HAIR = '#1d1410';

const SKIN = {
    blue:    { base: '#5b90e0', shade: '#3f70c4', line: '#2a4c8f' },
    dkblue:  { base: '#4a74c4', shade: '#355ca3', line: '#223d74' },
    shiv:    { base: '#9dbde9', shade: '#7c9fd4', line: '#47669c' },
    fair:    { base: '#f8d0a8', shade: '#eab182', line: '#b9774a' },
    hanuman: { base: '#ea7a3c', shade: '#cb5e26', line: '#8f3a12' },
    ganesh:  { base: '#f6b18c', shade: '#e6906a', line: '#a85a37' },
    tan:     { base: '#eebd8e', shade: '#d99f6c', line: '#a5693c' },
    shani:   { base: '#5568b4', shade: '#404f94', line: '#1f2a57' },
    asura:   { base: '#9a82c2', shade: '#7b63a6', line: '#3f2f63' },
};

// ---------- chhote helpers ----------
const f = n => Math.round(n * 10) / 10;
const qpt = (a, c, b, t) => [(1 - t) ** 2 * a[0] + 2 * (1 - t) * t * c[0] + t * t * b[0], (1 - t) ** 2 * a[1] + 2 * (1 - t) * t * c[1] + t * t * b[1]];
const sym = (fn) => fn(-1) + fn(1);

function defs(d) {
    return `<defs>
  <radialGradient id="halo" cx="50%" cy="50%" r="50%">
    <stop offset="0" stop-color="#fffbe0" stop-opacity="1"/>
    <stop offset="0.55" stop-color="#ffd76b" stop-opacity="0.85"/>
    <stop offset="1" stop-color="#ffb43c" stop-opacity="0"/>
  </radialGradient>
  <linearGradient id="dress" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="${d.dress}"/><stop offset="1" stop-color="${d.dress2 || d.dress}"/>
  </linearGradient>
  <linearGradient id="gold" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#ffe08a"/><stop offset="0.5" stop-color="${GOLD}"/><stop offset="1" stop-color="#d18f16"/>
  </linearGradient>
</defs>`;
}

function halo() {
    let rays = '';
    for (let i = 0; i < 24; i++) {
        const a = (i / 24) * Math.PI * 2, a1 = a - 0.05, a2 = a + 0.05;
        rays += `M${f(200 + Math.cos(a1) * 96)} ${f(150 + Math.sin(a1) * 96)} L${f(200 + Math.cos(a) * 150)} ${f(150 + Math.sin(a) * 150)} L${f(200 + Math.cos(a2) * 96)} ${f(150 + Math.sin(a2) * 96)}Z `;
    }
    return `<g id="halo"><path d="${rays}" fill="#ffd76b" opacity="0.45"/><circle cx="200" cy="150" r="122" fill="url(#halo)"/>
  <circle cx="200" cy="150" r="104" fill="none" stroke="${GOLD}" stroke-width="3" opacity="0.7"/></g>`;
}

/** ☀️ Surya dev ka prabhamandal: sunehra-laal sooraj ka gola + lambi nukeeli kirnein. */
function sunHalo() {
    let rays = '';
    for (let i = 0; i < 32; i++) {
        const a = (i / 32) * Math.PI * 2, w = 0.06, long = i % 2 ? 168 : 196;
        rays += `M${f(200 + Math.cos(a - w) * 118)} ${f(150 + Math.sin(a - w) * 118)} L${f(200 + Math.cos(a) * long)} ${f(150 + Math.sin(a) * long)} L${f(200 + Math.cos(a + w) * 118)} ${f(150 + Math.sin(a + w) * 118)}Z `;
    }
    return `<g id="halo"><defs><radialGradient id="sun" cx="50%" cy="50%" r="50%">
    <stop offset="0" stop-color="#fff6c2"/><stop offset="0.6" stop-color="#ffb21e"/><stop offset="1" stop-color="#f0571c"/></radialGradient></defs>
  <path d="${rays}" fill="#ff9f1c" opacity="0.85"/><circle cx="200" cy="150" r="128" fill="url(#sun)"/>
  <circle cx="200" cy="150" r="128" fill="none" stroke="#e0443e" stroke-width="5" opacity="0.6"/></g>`;
}

/** Haath: kandhe → kohni → hatheli (moti line, bahar patli rekha) + kangan. */
function arm(sk, s, e, h, { bangle = GOLD, palm = false } = {}) {
    const d = `M${s[0]} ${s[1]} Q${e[0]} ${e[1]} ${h[0]} ${h[1]}`;
    const w = qpt(s, e, h, 0.86);
    return `<path d="${d}" fill="none" stroke="${sk.line}" stroke-width="29" stroke-linecap="round"/>
  <path d="${d}" fill="none" stroke="${sk.base}" stroke-width="23" stroke-linecap="round"/>
  <circle cx="${f(w[0])}" cy="${f(w[1])}" r="12.5" fill="none" stroke="${bangle}" stroke-width="4.5"/>
  ${palm
        ? `<rect x="${h[0] - 14}" y="${h[1] - 22}" width="28" height="34" rx="13" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  <circle cx="${h[0]}" cy="${h[1] - 4}" r="5" fill="#e0443e" opacity="0.8"/>`
        : `<circle cx="${h[0]}" cy="${h[1]}" r="15" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>`}`;
}

// ---------- shareer ----------
function pants(d, sk) {
    return sym(sx => `<path d="M${200 + sx * 8} 380 L${200 + sx * 50} 380 L${200 + sx * 46} 532 L${200 + sx * 14} 532 Z" fill="${d.legs}" stroke="${INK}" stroke-opacity="0.35" stroke-width="3"/>`)
        + `<path d="M142 346 Q200 360 258 346 L270 430 Q200 446 130 430 Z" fill="${d.shirt}" stroke="${INK}" stroke-opacity="0.35" stroke-width="3"/>`;
}
function lower(d) {
    const hem = d.seated ? 470 : 528;
    const pleats = [-30, 0, 30].map(dx => `M${200 + dx * 0.6} 362 L${200 + dx * 1.5} ${hem + 6}`).join(' ');
    return `<path d="M146 346 Q200 360 254 346 L${d.seated ? 300 : 292} ${hem} Q200 ${hem + 20} ${d.seated ? 100 : 108} ${hem} Z" fill="url(#dress)" stroke="${INK}" stroke-opacity="0.35" stroke-width="3"/>
  ${d.stripes ? tigerStripes(hem) : ''}
  <path d="${pleats}" stroke="#000" stroke-opacity="0.13" stroke-width="5" fill="none"/>
  <path d="M${d.seated ? 103 : 110} ${hem - 4} Q200 ${hem + 16} ${d.seated ? 297 : 290} ${hem - 4}" stroke="url(#gold)" stroke-width="9" fill="none"/>
  <path d="M146 346 Q200 362 254 346 L256 364 Q200 380 144 364 Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2"/>
  ${d.sash ? `<path d="M196 368 Q186 420 196 470 L210 470 Q204 420 214 368 Z" fill="${d.sash}" opacity="0.95"/>` : ''}`;
}
function tigerStripes(hem) {
    let s = '';
    for (let i = 0; i < 7; i++) {
        const y = 380 + i * ((hem - 390) / 7), x = i % 2 ? 140 : 180;
        s += `M${x} ${f(y)} q14 6 26 0 M${x + 70} ${f(y + 10)} q14 6 26 0 `;
    }
    return `<path d="${s}" stroke="#2b1a12" stroke-width="6" stroke-linecap="round" fill="none" opacity="0.8"/>`;
}
function feet(sk) {
    return sym(sx => `<ellipse cx="${200 + sx * 32}" cy="540" rx="24" ry="11" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  <path d="M${200 + sx * 32 - 18} 534 Q${200 + sx * 32} 527 ${200 + sx * 32 + 18} 534" stroke="${GOLD}" stroke-width="4" fill="none"/>`);
}
function torso(d, sk) {
    const top = d.shirt ? `fill="${d.shirt}"` : d.female ? `fill="${d.blouse || d.dress}"` : `fill="${sk.base}"`;
    const body = d.belly
        ? `<path d="M134 250 Q200 236 266 250 Q284 262 280 290 L262 362 Q200 378 138 362 L120 290 Q116 262 134 250Z" ${top} stroke="${sk.line}" stroke-width="3"/>
  <ellipse cx="200" cy="322" rx="66" ry="56" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  <ellipse cx="200" cy="332" rx="5" ry="6" fill="${sk.line}" opacity="0.6"/>`
        : `<path d="M138 250 Q200 236 262 250 Q278 258 272 282 L252 360 Q200 372 148 360 L128 282 Q122 258 138 250Z" ${top} stroke="${sk.line}" stroke-width="3"/>`;
    const chest = !d.female && !d.belly && !d.shirt ? `<path d="M168 300 Q184 310 198 300 M202 300 Q216 310 232 300" stroke="${sk.line}" stroke-opacity="0.45" stroke-width="3" fill="none"/>` : '';
    return body + chest;
}
function drape(d) {
    if (d.female) {
        // Saree ka pallu: baayein kandhe se daayein kamar tak
        return `<path d="M132 258 Q170 248 196 252 L258 352 Q238 364 214 362 L140 290 Z" fill="${d.pallu || d.dress}" stroke="${INK}" stroke-opacity="0.3" stroke-width="2"/>
  <path d="M196 252 L258 352" stroke="url(#gold)" stroke-width="8" fill="none"/>`;
    }
    if (d.uttariya) {
        return `<path d="M136 262 Q200 300 268 262 L272 276 Q200 322 132 278 Z" fill="${d.uttariya}" stroke="${INK}" stroke-opacity="0.25" stroke-width="2"/>`;
    }
    return '';
}
function necklace() {
    return `<path d="M164 246 Q200 290 236 246" stroke="url(#gold)" stroke-width="7" fill="none"/>
  <path d="M174 250 Q200 278 226 250" stroke="#e0443e" stroke-width="3" stroke-dasharray="2 7" stroke-linecap="round" fill="none"/>
  <path d="M200 276 l-9 12 l9 12 l9 -12z" fill="#e0443e" stroke="${GOLD_D}" stroke-width="2.5"/>`;
}
function garland(colors = ['#ff7a3c', '#ffd23f', '#ff4d6d']) {
    let s = '';
    for (let i = 0; i <= 18; i++) {
        const t = i / 18, p = qpt([150, 252], [200, 470], [250, 252], t);
        s += `<circle cx="${f(p[0])}" cy="${f(p[1])}" r="7.5" fill="${colors[i % colors.length]}" stroke="#a3361a" stroke-opacity="0.4" stroke-width="1.5"/>`;
    }
    return s;
}
function rudraksha() {
    let s = '';
    for (let i = 0; i <= 16; i++) {
        const p = qpt([156, 250], [200, 330], [244, 250], i / 16);
        s += `<circle cx="${f(p[0])}" cy="${f(p[1])}" r="5.5" fill="#7a3b1c" stroke="#3b1a0a" stroke-width="1.5"/>`;
    }
    return s;
}
function snake() {
    return `<path d="M146 246 Q200 284 254 246" stroke="#2f7d3c" stroke-width="15" stroke-linecap="round" fill="none"/>
  <path d="M146 246 Q200 284 254 246" stroke="#5cc068" stroke-width="7" stroke-dasharray="3 9" stroke-linecap="round" fill="none"/>
  <path d="M254 246 Q268 236 266 216" stroke="#2f7d3c" stroke-width="13" stroke-linecap="round" fill="none"/>
  <path d="M252 214 Q266 190 282 214 Q268 224 252 214Z" fill="#2f7d3c" stroke="#1d5226" stroke-width="2"/>
  <circle cx="262" cy="210" r="2.2" fill="#ffe14a"/><circle cx="272" cy="210" r="2.2" fill="#ffe14a"/>`;
}

// ---------- sir ----------
function hairBack(d) {
    if (d.hairBack === false || d.hair === 'short') return '';
    const hc = d.hairColor || HAIR;
    if (d.hair === 'braids') return sym(sx => `<path d="M${200 + sx * 70} 150 Q${200 + sx * 92} 250 ${200 + sx * 78} 330" stroke="${hc}" stroke-width="26" stroke-linecap="round" fill="none"/><path d="M${200 + sx * 70} 170 Q${200 + sx * 92} 250 ${200 + sx * 78} 320" stroke="#000" stroke-opacity="0.25" stroke-width="3" stroke-dasharray="10 12" fill="none"/><circle cx="${200 + sx * 78}" cy="338" r="9" fill="#e0443e"/>`);
    if (d.hair === 'bun') return `<circle cx="200" cy="72" r="36" fill="${hc}"/><path d="M168 70 Q200 52 232 70" stroke="#ffd23f" stroke-width="5" stroke-dasharray="2 8" stroke-linecap="round" fill="none"/>`;
    const long = d.female ? 330 : 290;
    return `<path d="M124 140 Q104 ${long - 60} 134 ${long} L266 ${long} Q296 ${long - 60} 276 140 Z" fill="${hc}"/>`;
}
function veilBack(d) {
    if (!d.veil) return '';
    return `<path d="M110 176 Q104 56 200 46 Q296 56 290 176 L306 320 Q200 338 94 320 Z" fill="${d.veil}" stroke="${INK}" stroke-opacity="0.3" stroke-width="2"/>
  <path d="M112 184 Q106 62 200 52 Q294 62 288 184" stroke="url(#gold)" stroke-width="9" fill="none"/>`;
}
function ears(sk, d) {
    if (d.face === 'ganesh') return '';
    const r = d.face === 'hanuman' ? 20 : 13;
    return sym(sx => `<ellipse cx="${200 + sx * 74}" cy="160" rx="${r}" ry="${r + 6}" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  ${d.face === 'hanuman' || d.earrings === false ? '' : `<circle cx="${200 + sx * 76}" cy="188" r="9" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2"/><circle cx="${200 + sx * 76}" cy="201" r="4" fill="#e0443e"/>`}`);
}
function eyes(d, y = 158, gap = 30, size = 1) {
    if (d.eyes === 'calm') {
        return sym(sx => {
            const x = 200 + sx * gap;
            return `<path d="M${x - 19} ${y} Q${x} ${y + 11} ${x + 19} ${y}" stroke="${INK}" stroke-width="4" fill="none" stroke-linecap="round"/>
  <path d="M${x + sx * 19} ${y} l${sx * 8} -4" stroke="${INK}" stroke-width="3" stroke-linecap="round"/>
  <path d="M${x - 19} ${y - 22} Q${x} ${y - 31} ${x + 19} ${y - 22}" stroke="${INK}" stroke-width="3.5" fill="none" stroke-linecap="round"/>`;
        });
    }
    const w = 20 * size, hgt = 13 * size;
    return sym(sx => {
        const x = 200 + sx * gap;
        const brow = d.angry
            ? `<path d="M${x + sx * (w + 2)} ${y - 36} L${x - sx * (w - 2)} ${y - 19}" stroke="${INK}" stroke-width="6.5" fill="none" stroke-linecap="round"/>`
            : `<path d="M${x - w} ${y - 25} Q${x} ${y - 35} ${x + w} ${y - 25}" stroke="${INK}" stroke-width="3.5" fill="none" stroke-linecap="round"/>`;
        return `<path d="M${x - w} ${y} Q${x} ${y - hgt - 2} ${x + w} ${y} Q${x} ${y + hgt - 2} ${x - w} ${y} Z" fill="${d.sclera || '#ffffff'}" stroke="${INK}" stroke-width="2.5"/>
  <circle cx="${x + sx * 1}" cy="${y}" r="${f(8.5 * size)}" fill="${d.iris || '#3a2414'}"/>
  <circle cx="${x + sx * 1}" cy="${y}" r="${f(4.5 * size)}" fill="#120a05"/>
  <circle cx="${x + sx * 1 + 3}" cy="${y - 3}" r="${f(2.6 * size)}" fill="#fff"/>
  <path d="M${x - w - 1} ${y - 1} Q${x} ${y - hgt - 5} ${x + w + 1} ${y - 1}" stroke="${INK}" stroke-width="4" fill="none" stroke-linecap="round"/>
  <path d="M${x + sx * (w + 1)} ${y - 1} l${sx * 10} -6" stroke="${INK}" stroke-width="3.2" stroke-linecap="round"/>
  ${brow}`;
    });
}
function tilak(kind) {
    switch (kind) {
        case 'namam':   // Vaishnav U tilak
            return `<path d="M190 104 L194 130 Q200 136 206 130 L210 104" stroke="#fffaf0" stroke-width="4.5" fill="none" stroke-linecap="round"/>
  <path d="M200 106 L200 128" stroke="#e0443e" stroke-width="4" stroke-linecap="round"/>`;
        case 'tripundra':
            return `<path d="M170 110 Q200 104 230 110 M168 118 Q200 112 232 118 M170 126 Q200 120 230 126" stroke="#fffaf0" stroke-width="4" fill="none" stroke-linecap="round"/>
  <ellipse cx="200" cy="118" rx="5" ry="9" fill="#e0443e" stroke="#8f1d1a" stroke-width="1.5"/>`;
        case 'hanuman':
            return `<path d="M200 98 L200 132" stroke="#ff5a1f" stroke-width="8" stroke-linecap="round"/>`;
        case 'ganesh':
            return `<path d="M178 92 Q200 86 222 92 M180 100 Q200 94 220 100" stroke="#e0443e" stroke-width="4" fill="none" stroke-linecap="round"/>`;
        case 'none':
            return '';
        default:        // bindi
            return `<circle cx="200" cy="120" r="6.5" fill="#d61f3c" stroke="#8f1020" stroke-width="1.5"/>`;
    }
}
/** Daadhi + nukeele daant (sirf jin kirdaaron me) — munh ke baad, moochh se pehle. */
function beardFangs(d) {
    return (d.beard ? `<path d="M127 170 Q118 264 200 310 Q282 264 273 170 Q263 208 232 214 Q200 224 168 214 Q137 208 127 170Z" fill="${d.beard}" stroke="#000" stroke-opacity="0.3" stroke-width="2"/>
  <path d="M170 236 Q176 268 196 296 M230 236 Q224 268 204 296 M200 232 L200 300" stroke="#fff" stroke-opacity="0.16" stroke-width="3.5" fill="none" stroke-linecap="round"/>
  ` : '')
        + (d.fangs ? `<path d="M186 198 l5.5 13 l5.5 -11Z M203 200 l5.5 11 l5.5 -13Z" fill="#fffaf0" stroke="#5a3a3a" stroke-width="1.5" stroke-linejoin="round"/>
  ` : '');
}
function face(d, sk) {
    if (d.face === 'ganesh') return ganeshHead(d, sk);
    if (d.face === 'hanuman') return hanumanHead(d, sk);
    const hairCap = d.hairCap === false ? '' : `<path d="M126 152 Q128 70 200 66 Q272 70 274 152 Q262 116 214 108 Q204 106 200 116 Q196 106 186 108 Q138 116 126 152Z" fill="${d.hairColor || HAIR}"/>`;
    return `<rect x="184" y="210" width="32" height="40" rx="10" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  ${ears(sk, d)}
  <ellipse cx="200" cy="150" rx="74" ry="78" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  ${hairCap}
  ${eyes(d)}
  <path d="M197 170 Q200 182 206 178" stroke="${sk.line}" stroke-width="2.8" fill="none" stroke-linecap="round"/>
  <path d="M185 195 Q200 209 215 195" stroke="#b5383a" stroke-width="4" fill="none" stroke-linecap="round"/>
  <circle cx="158" cy="186" r="12" fill="#ff7f8a" opacity="0.35"/><circle cx="242" cy="186" r="12" fill="#ff7f8a" opacity="0.35"/>
  ${tilak(d.tilak)}
  ${beardFangs(d)}${d.mustache ? `<path d="M200 186 Q186 180 172 192 Q186 190 200 192 Q214 190 228 192 Q214 180 200 186Z" fill="${d.mustache}"/>` : ''}
  ${d.glasses ? sym(sx => `<circle cx="${200 + sx * 30}" cy="158" r="25" fill="#fff" fill-opacity="0.12" stroke="#3a2a1a" stroke-width="4"/>`) + '<path d="M175 156 Q200 148 225 156" stroke="#3a2a1a" stroke-width="4" fill="none"/>' : ''}
  ${d.female && d.nath !== false ? `<circle cx="212" cy="181" r="7" fill="none" stroke="${GOLD}" stroke-width="2.5"/>` : ''}`;
}
function hanumanHead(d, sk) {
    return `<rect x="184" y="210" width="32" height="40" rx="10" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  ${ears(sk, d)}
  <ellipse cx="200" cy="150" rx="74" ry="78" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  <path d="M136 132 Q200 96 264 132 Q240 118 200 120 Q160 118 136 132Z" fill="${sk.shade}"/>
  <ellipse cx="200" cy="186" rx="50" ry="38" fill="#f8c890" stroke="${sk.line}" stroke-width="2.5"/>
  ${eyes(d, 148, 30, 0.95)}
  <ellipse cx="192" cy="174" rx="3.5" ry="3" fill="${INK}"/><ellipse cx="208" cy="174" rx="3.5" ry="3" fill="${INK}"/>
  <path d="M176 196 Q200 214 224 196" stroke="#8f3a12" stroke-width="4" fill="none" stroke-linecap="round"/>
  ${tilak('hanuman')}`;
}
function ganeshHead(d, sk) {
    const ear = sx => `<path d="M${200 + sx * 60} 112 Q${200 + sx * 150} 90 ${200 + sx * 138} 186 Q${200 + sx * 128} 236 ${200 + sx * 62} 206 Z" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  <path d="M${200 + sx * 72} 124 Q${200 + sx * 132} 112 ${200 + sx * 122} 182 Q${200 + sx * 114} 218 ${200 + sx * 72} 198 Z" fill="#f59ab0" opacity="0.6"/>`;
    return `${sym(ear)}
  <circle cx="200" cy="150" r="76" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>
  ${eyes({}, 146, 34, 0.75)}
  <path d="M228 196 Q246 214 240 232" stroke="#fffaf0" stroke-width="10" stroke-linecap="round" fill="none"/>
  <path d="M200 168 Q206 236 184 262 Q166 280 150 262" stroke="${sk.line}" stroke-width="35" stroke-linecap="round" fill="none"/>
  <path d="M200 168 Q206 236 184 262 Q166 280 150 262" stroke="${sk.base}" stroke-width="29" stroke-linecap="round" fill="none"/>
  <path d="M196 196 h10 M197 214 h10 M193 232 h10" stroke="${sk.line}" stroke-opacity="0.5" stroke-width="2.5" stroke-linecap="round"/>
  ${tilak('ganesh')}`;
}

// ---------- mukut ----------
function mukut(scale = 1, gem = '#e0443e') {
    return `<g transform="translate(200 108) scale(${scale}) translate(-200 -108)">
  <path d="M142 106 L150 62 L174 84 L200 28 L226 84 L250 62 L258 106 Q200 92 142 106Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="3" stroke-linejoin="round"/>
  <path d="M136 110 Q200 92 264 110 L262 126 Q200 108 138 126Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2.5"/>
  <circle cx="200" cy="62" r="9" fill="${gem}" stroke="${GOLD_D}" stroke-width="2"/>
  <circle cx="172" cy="96" r="5.5" fill="#2fae5c"/><circle cx="228" cy="96" r="5.5" fill="#2fae5c"/>
  <circle cx="160" cy="114" r="3.5" fill="#fff"/><circle cx="200" cy="108" r="4" fill="${gem}"/><circle cx="240" cy="114" r="3.5" fill="#fff"/>
</g>`;
}
function feather(x = 236, y = 52, rot = 22) {
    let fringe = '';
    for (let i = -6; i <= 6; i++) fringe += `M0 ${i * 6} l${i < 0 ? -1 : 1}${Math.abs(i) * 0 + 22} ${i * 2}`;
    return `<g transform="translate(${x} ${y}) rotate(${rot})">
  <path d="M0 70 L0 -30" stroke="#6b4a1e" stroke-width="3"/>
  <ellipse cx="0" cy="-10" rx="20" ry="44" fill="#1f9e6e"/>
  <ellipse cx="0" cy="-4" rx="14" ry="30" fill="#29b8a6"/>
  <ellipse cx="0" cy="-14" rx="10" ry="13" fill="#f2c94c"/>
  <ellipse cx="0" cy="-14" rx="6.5" ry="8.5" fill="#1d3fb3"/>
  <ellipse cx="0" cy="-15" rx="3" ry="4" fill="#0b1440"/>
</g>`;
}
function jata() {
    return `<path d="M128 150 Q126 72 200 66 Q274 72 272 150 Q262 112 200 108 Q138 112 128 150Z" fill="#3a2516"/>
  <ellipse cx="200" cy="56" rx="40" ry="36" fill="#3a2516" stroke="#24150b" stroke-width="2"/>
  <path d="M172 50 Q200 30 228 50 M168 66 Q200 48 232 66 M178 36 Q200 22 222 36" stroke="#5a3a22" stroke-width="4" fill="none"/>
  <path d="M164 82 Q200 72 236 82" stroke="#7a3b1c" stroke-width="6" stroke-dasharray="1 9" stroke-linecap="round" fill="none"/>
  <path d="M232 26 A24 24 0 1 0 250 70 A18 18 0 1 1 232 26Z" fill="#fffbe6" stroke="#e8d9a0" stroke-width="1.5"/>
  <path d="M196 22 Q186 8 198 -4 Q208 -14 200 -26" stroke="#9ad8ff" stroke-width="6" stroke-linecap="round" fill="none"/>
  <path d="M196 22 Q186 8 198 -4" stroke="#e8f7ff" stroke-width="2" fill="none"/>`;
}
/** Sadhu / muni ka joora (bina chandra-ganga ke) + rudraksh ki patti. */
function topknot(hc = '#3a2516', flowers = false) {
    return `<path d="M128 150 Q126 72 200 66 Q274 72 272 150 Q262 112 200 108 Q138 112 128 150Z" fill="${hc}"/>
  <ellipse cx="200" cy="50" rx="34" ry="31" fill="${hc}" stroke="#000" stroke-opacity="0.35" stroke-width="2"/>
  <path d="M176 44 Q200 26 224 44 M172 60 Q200 44 228 60" stroke="#fff" stroke-opacity="0.2" stroke-width="4" fill="none"/>
  ${flowers
        ? '<path d="M166 80 Q200 70 234 80" stroke="#ffd23f" stroke-width="9" stroke-dasharray="1 11" stroke-linecap="round" fill="none"/><path d="M172 80 Q200 72 228 80" stroke="#ff7a3c" stroke-width="9" stroke-dasharray="1 11" stroke-dashoffset="6" stroke-linecap="round" fill="none"/>'
        : '<path d="M166 80 Q200 70 234 80" stroke="#7a3b1c" stroke-width="6" stroke-dasharray="1 9" stroke-linecap="round" fill="none"/>'}`;
}
/** Asura ke seeng + chhota mukut. */
function horns() {
    return sym(sx => `<path d="M${200 + sx * 44} 86 Q${200 + sx * 96} 62 ${200 + sx * 84} 6 Q${200 + sx * 62} 44 ${200 + sx * 22} 70 Z" fill="#f3e2bd" stroke="#8a6a3a" stroke-width="3" stroke-linejoin="round"/>
  <path d="M${200 + sx * 60} 62 Q${200 + sx * 76} 46 ${200 + sx * 80} 28" stroke="#8a6a3a" stroke-opacity="0.45" stroke-width="3" fill="none"/>`)
        + `<path d="M150 104 Q200 84 250 104 L246 118 Q200 100 154 118Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2.5"/><circle cx="200" cy="100" r="7" fill="#c81e1e" stroke="${GOLD_D}" stroke-width="2"/>`;
}
/** Raja ka choga (peeche). */
function cape(c = '#6d2a86') {
    return `<path d="M132 258 Q78 400 92 542 L308 542 Q322 400 268 258 Z" fill="${c}" stroke="${INK}" stroke-opacity="0.35" stroke-width="3"/>
  <path d="M94 534 Q200 552 306 534" stroke="url(#gold)" stroke-width="9" fill="none"/>`;
}
function tiara(gem = '#e0443e') {
    return `<path d="M148 104 Q200 80 252 104 L246 92 L226 96 L212 74 L200 92 L188 74 L174 96 L154 92 Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2.5" stroke-linejoin="round"/>
  <circle cx="200" cy="90" r="6" fill="${gem}"/>
  <path d="M200 98 L200 112" stroke="${GOLD}" stroke-width="2.5"/><circle cx="200" cy="114" r="4.5" fill="${gem}" stroke="${GOLD_D}" stroke-width="1.5"/>`;
}

// ---------- haath ki vastuein ----------
const ITEM = {
    flute: () => `<path d="M228 214 L352 190" stroke="#6b4316" stroke-width="12" stroke-linecap="round"/>
  <path d="M228 214 L352 190" stroke="#a8742e" stroke-width="7" stroke-linecap="round"/>
  <path d="M250 206 l4 14 M336 190 l4 12" stroke="${GOLD}" stroke-width="4"/>
  <circle cx="290" cy="201" r="2.2" fill="#3a220a"/><circle cx="304" cy="198" r="2.2" fill="#3a220a"/><circle cx="318" cy="195" r="2.2" fill="#3a220a"/>
  <path d="M342 196 Q346 222 336 240 M342 196 Q354 220 350 236" stroke="#e0443e" stroke-width="3" fill="none"/>`,
    lotus: (x, y, s = 1) => {
        let p = '';
        [-60, -30, 0, 30, 60].forEach(a => { p += `<ellipse cx="0" cy="-18" rx="11" ry="24" transform="rotate(${a})" fill="${Math.abs(a) === 30 ? '#ff8fb1' : '#ff6f9f'}" stroke="#c43b6e" stroke-width="1.5"/>`; });
        return `<g transform="translate(${x} ${y}) scale(${s})">${p}<ellipse cx="0" cy="2" rx="22" ry="7" fill="#3f9e5a"/><circle cx="0" cy="-6" r="6" fill="#ffd23f"/></g>`;
    },
    trishul: (x, y) => `<g transform="translate(${x} ${y})">
  <path d="M0 -150 L0 270" stroke="#7d7d8a" stroke-width="8" stroke-linecap="round"/>
  <path d="M0 -150 L0 270" stroke="#c9c9d6" stroke-width="3"/>
  <path d="M-34 -170 Q-30 -120 0 -114 Q30 -120 34 -170 L24 -150 Q22 -128 0 -126 Q-22 -128 -24 -150 Z" fill="#c9c9d6" stroke="#6d6d7a" stroke-width="2.5"/>
  <path d="M0 -200 L9 -150 L-9 -150 Z" fill="#c9c9d6" stroke="#6d6d7a" stroke-width="2.5"/>
  <path d="M-16 -96 L16 -60 M16 -96 L-16 -60" stroke="#5a2f8a" stroke-width="0"/>
  <path d="M-15 -100 L15 -100 L-15 -62 L15 -62 Z" fill="#8a4fc4" stroke="#4a2475" stroke-width="2.5"/>
  <path d="M-15 -81 L15 -81" stroke="${GOLD}" stroke-width="3"/>
  <path d="M15 -81 Q30 -76 26 -60" stroke="#e0443e" stroke-width="2.5" fill="none"/><circle cx="26" cy="-58" r="4" fill="#e0443e"/>
</g>`,
    gada: (x, y, rot = 0) => `<g transform="translate(${x} ${y}) rotate(${rot})">
  <path d="M0 0 L0 -150" stroke="${GOLD_D}" stroke-width="11" stroke-linecap="round"/>
  <path d="M0 0 L0 -150" stroke="#ffd36b" stroke-width="5"/>
  <circle cx="0" cy="-180" r="40" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="3.5"/>
  <path d="M-38 -180 Q0 -162 38 -180 M-30 -200 Q0 -186 30 -200 M-30 -160 Q0 -146 30 -160" stroke="${GOLD_D}" stroke-width="3" fill="none"/>
  <path d="M0 -222 L7 -236 L0 -250 L-7 -236 Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2"/>
  <circle cx="0" cy="-180" r="7" fill="#e0443e"/>
</g>`,
    bow: () => `<path d="M96 168 Q22 330 96 492" stroke="#6b3a14" stroke-width="13" stroke-linecap="round" fill="none"/>
  <path d="M96 168 Q22 330 96 492" stroke="#b06a2c" stroke-width="6" stroke-linecap="round" fill="none"/>
  <path d="M96 168 L96 492" stroke="#f3e6c8" stroke-width="2.5"/>
  <path d="M62 318 h12 M62 342 h12" stroke="${GOLD}" stroke-width="5"/>`,
    quiver: () => `<g transform="translate(286 236) rotate(24)">
  <path d="M-8 -84 l-8 -20 l8 6 l8 -6 l-8 20 M8 -84 l-8 -22 l8 6 l8 -6 l-8 22 M-22 -80 l-8 -18 l8 6 l8 -6 l-8 18" fill="#f2f2f2" stroke="#9a9a9a" stroke-width="1.5"/>
  <rect x="-30" y="-86" width="52" height="150" rx="14" fill="#8a4a1c" stroke="#4d2408" stroke-width="3"/>
  <path d="M-30 -60 h52 M-30 40 h52" stroke="${GOLD}" stroke-width="5"/>
</g>`,
    chakra: (x, y) => {
        let spokes = '', teeth = '';
        for (let i = 0; i < 12; i++) {
            const a = (i / 12) * Math.PI * 2;
            spokes += `M${x} ${y} L${f(x + Math.cos(a) * 26)} ${f(y + Math.sin(a) * 26)} `;
            const b = a + Math.PI / 12;
            teeth += `M${f(x + Math.cos(a) * 32)} ${f(y + Math.sin(a) * 32)} L${f(x + Math.cos(b) * 42)} ${f(y + Math.sin(b) * 42)} L${f(x + Math.cos(a + Math.PI / 6) * 32)} ${f(y + Math.sin(a + Math.PI / 6) * 32)} `;
        }
        return `<circle cx="${x}" cy="${y}" r="46" fill="#ffd76b" opacity="0.35"/>
  <path d="${teeth}" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="1.5"/>
  <circle cx="${x}" cy="${y}" r="32" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="3"/>
  <circle cx="${x}" cy="${y}" r="24" fill="none" stroke="${GOLD_D}" stroke-width="2"/>
  <path d="${spokes}" stroke="${GOLD_D}" stroke-width="3"/><circle cx="${x}" cy="${y}" r="7" fill="#e0443e"/>`;
    },
    shankh: (x, y) => `<g transform="translate(${x} ${y}) rotate(-25)">
  <path d="M-26 10 Q-34 -26 0 -40 Q30 -44 34 -10 Q36 20 10 34 Q-6 40 -14 30 Q-22 22 -26 10Z" fill="#fffaf0" stroke="#b9a27a" stroke-width="3"/>
  <path d="M-10 -20 Q8 -30 20 -12 Q24 4 8 12 Q-4 14 -4 4" stroke="#c9b08a" stroke-width="3" fill="none"/>
  <path d="M10 34 L18 50 L2 44 Z" fill="#fffaf0" stroke="#b9a27a" stroke-width="2.5"/>
</g>`,
    modak: (x, y) => `<g transform="translate(${x} ${y})">
  <path d="M-18 10 Q-20 -10 0 -30 Q20 -10 18 10 Q0 18 -18 10Z" fill="#fff1d6" stroke="#c99a5a" stroke-width="2.5"/>
  <path d="M0 -30 L0 12 M-10 -14 Q-8 4 -10 12 M10 -14 Q8 4 10 12" stroke="#d9b07a" stroke-width="2" fill="none"/>
  <ellipse cx="0" cy="13" rx="22" ry="6" fill="${GOLD}" stroke="${GOLD_D}" stroke-width="2"/>
</g>`,
    coins: (x, y) => {
        let c = '';
        [[0, 18], [-8, 46], [6, 74], [-4, 102], [8, 128]].forEach(([dx, dy], i) => {
            c += `<ellipse cx="${x + dx}" cy="${y + dy}" rx="11" ry="${i % 2 ? 5 : 10}" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2"/>`;
        });
        return c;
    },
    veena: () => `<path d="M118 470 L300 226" stroke="#6b3a14" stroke-width="14" stroke-linecap="round"/>
  <path d="M118 470 L300 226" stroke="#b06a2c" stroke-width="8" stroke-linecap="round"/>
  <path d="M130 462 L304 230 M126 456 L300 224" stroke="#f3e6c8" stroke-width="1.5"/>
  <circle cx="122" cy="462" r="42" fill="#c0702e" stroke="#6b3a14" stroke-width="4"/>
  <circle cx="122" cy="462" r="26" fill="none" stroke="${GOLD}" stroke-width="4"/>
  <circle cx="296" cy="230" r="24" fill="#c0702e" stroke="#6b3a14" stroke-width="3.5"/>
  <path d="M180 392 l14 10 M216 344 l14 10 M252 296 l14 10" stroke="${GOLD}" stroke-width="5"/>`,
    tail: () => `<path d="M250 470 Q350 470 344 360 Q340 300 300 300 Q280 302 286 322" stroke="#8f3a12" stroke-width="19" stroke-linecap="round" fill="none"/>
  <path d="M250 470 Q350 470 344 360 Q340 300 300 300 Q280 302 286 322" stroke="#ea7a3c" stroke-width="13" stroke-linecap="round" fill="none"/>`,
    thali: (x, y) => `<g transform="translate(${x} ${y})">
  <ellipse cx="0" cy="6" rx="62" ry="16" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="3"/>
  <ellipse cx="0" cy="3" rx="46" ry="10" fill="none" stroke="${GOLD_D}" stroke-width="1.5"/>
  <circle cx="-30" cy="0" r="7" fill="#ff7a3c"/><circle cx="30" cy="0" r="7" fill="#ffd23f"/><circle cx="-14" cy="4" r="4" fill="#e0443e"/>
  <path d="M-14 -2 Q0 8 14 -2 L10 -10 L-10 -10 Z" fill="#c0702e" stroke="#6b3a14" stroke-width="2"/>
  <ellipse cx="0" cy="-26" rx="9" ry="16" fill="#ffb347" opacity="0.6"/>
  <path d="M0 -36 Q8 -22 0 -12 Q-8 -22 0 -36Z" fill="#ffd23f" stroke="#ff7a1f" stroke-width="2"/>
</g>`,
    stick: (x) => `<path d="M${x} 300 L${x} 548" stroke="#6b3a14" stroke-width="11" stroke-linecap="round"/>
  <path d="M${x} 300 Q${x + 4} 280 ${x + 22} 282" stroke="#6b3a14" stroke-width="11" stroke-linecap="round" fill="none"/>
  <path d="M${x} 300 L${x} 548" stroke="#a8742e" stroke-width="4"/>`,
    scepter: (x) => `<path d="M${x} 262 L${x} 548" stroke="${GOLD_D}" stroke-width="11" stroke-linecap="round"/>
  <path d="M${x} 262 L${x} 548" stroke="#ffd36b" stroke-width="5"/>
  <circle cx="${x}" cy="246" r="20" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="3"/><circle cx="${x}" cy="246" r="8" fill="#e0443e" stroke="${GOLD_D}" stroke-width="2"/>
  <path d="M${x - 14} 270 h28 M${x - 12} 420 h24" stroke="${GOLD_D}" stroke-width="5"/>`,
    dand: (x) => `<path d="M${x} 150 L${x} 548" stroke="#2b2f4a" stroke-width="12" stroke-linecap="round"/>
  <path d="M${x} 150 L${x} 548" stroke="#7d86b8" stroke-width="4"/>
  <path d="M${x - 26} 150 Q${x} 96 ${x + 26} 150 Q${x} 136 ${x - 26} 150Z" fill="#c9c9d6" stroke="#55566d" stroke-width="3"/>
  <circle cx="${x}" cy="166" r="9" fill="#2f7de0" stroke="#1d3f7a" stroke-width="2"/>`,
    kamandalu: (x, y) => `<g transform="translate(${x} ${y})">
  <path d="M-16 -30 Q0 -52 16 -30" stroke="#6b3a14" stroke-width="5" fill="none" stroke-linecap="round"/>
  <path d="M-24 -8 Q-30 30 0 34 Q30 30 24 -8 Q0 -22 -24 -8Z" fill="#c0702e" stroke="#6b3a14" stroke-width="3"/>
  <ellipse cx="0" cy="-12" rx="17" ry="6" fill="#8a4a1c" stroke="#6b3a14" stroke-width="2.5"/>
  <path d="M-20 10 Q0 18 20 10" stroke="${GOLD}" stroke-width="3" fill="none"/>
</g>`,
    lotusSeat: () => {
        let p = '';
        for (let i = -4; i <= 4; i++) p += `<ellipse cx="${200 + i * 26}" cy="${520 - (4 - Math.abs(i)) * 4}" rx="22" ry="40" transform="rotate(${i * 9} ${200 + i * 26} 540)" fill="${i % 2 ? '#ff8fb1' : '#ff6f9f'}" stroke="#c43b6e" stroke-width="2"/>`;
        return `${p}<ellipse cx="200" cy="548" rx="130" ry="14" fill="#3f9e5a" stroke="#2a6f3d" stroke-width="2"/>`;
    },
};

// ---------- mudra (haath kahan) ----------
const L_SH = [140, 262], R_SH = [260, 262];
const POSE = {
    bless:  sk => ({ back: '', front: arm(sk, L_SH, [112, 330], [146, 372]) + arm(sk, R_SH, [300, 330], [282, 298], { palm: true }), lh: [146, 372], rh: [282, 298] }),
    flute:  sk => ({ back: '', front: arm(sk, L_SH, [176, 300], [244, 218]) + arm(sk, R_SH, [306, 290], [322, 196]), over: true }),
    hold:   sk => ({ back: '', front: arm(sk, L_SH, [128, 330], [184, 318]) + arm(sk, R_SH, [272, 330], [216, 318]), both: [200, 304] }),
    veena:  sk => ({ back: '', front: arm(sk, L_SH, [124, 340], [168, 398]) + arm(sk, R_SH, [288, 320], [252, 300]) }),
    gada:   sk => ({ back: '', front: arm(sk, L_SH, [120, 320], [176, 290], { palm: true }) + arm(sk, R_SH, [300, 340], [290, 372]), rh: [290, 372] }),
    // Baayan haath dand / dhanush / lathi pakde (x ≈ 100), daayan aashirvaad
    staff:  sk => ({ back: '', front: arm(sk, L_SH, [104, 300], [100, 336]) + arm(sk, R_SH, [300, 330], [282, 298], { palm: true }) }),
    staffR: sk => ({ back: '', front: arm(sk, L_SH, [112, 330], [146, 372]) + arm(sk, R_SH, [296, 300], [300, 336]) }),
    carry:  sk => ({ back: '', front: arm(sk, L_SH, [112, 330], [146, 372]) + arm(sk, R_SH, [300, 332], [328, 306]) }),
    dhyan:  sk => ({ back: '', front: arm(sk, L_SH, [98, 348], [104, 430], { bangle: 'none' }) + arm(sk, R_SH, [302, 348], [296, 430], { bangle: 'none' }) }),
    namaste: sk => ({ back: '', front: arm(sk, L_SH, [140, 330], [192, 300], { bangle: 'none' }) + arm(sk, R_SH, [260, 330], [208, 300], { bangle: 'none' })
        + `<path d="M200 262 Q186 290 190 318 L210 318 Q214 290 200 262Z" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/><path d="M200 266 L200 316" stroke="${sk.line}" stroke-width="2"/>` }),
};
function fourArms(sk) {
    return arm(sk, [150, 270], [92, 262], [84, 206]) + arm(sk, [250, 270], [308, 262], [316, 206]);
}

// ---------- 🙏 Bhagwan ----------
const DEITIES = {
    krishna:   { name: 'श्री कृष्ण', skin: 'blue', dress: '#ffcc33', dress2: '#f5a623', sash: '#e0443e', uttariya: '#e0443e', pose: 'flute', crown: () => mukut(0.78) + feather(), tilak: 'namam', garland: true },
    radha:     { name: 'राधा रानी', skin: 'fair', female: true, dress: '#ff5c8a', dress2: '#e0336b', blouse: '#ffb020', pallu: '#ff7aa2', veil: '#ff9a3c', pose: 'hold', both: 'lotus', crown: () => tiara(), tilak: 'bindi' },
    shiv:      { name: 'महादेव', skin: 'shiv', dress: '#f39a3b', dress2: '#d9761c', stripes: true, pose: 'staff', crown: jata, hairCap: false, hairBack: true, tilak: 'tripundra', eyes: 'calm', extras: () => rudraksha() + snake() },
    parvati:   { name: 'माता पार्वती', skin: 'fair', female: true, dress: '#2fae6a', dress2: '#1f8a52', blouse: '#e0443e', pallu: '#e0443e', veil: '#e0443e', pose: 'bless', left: 'lotus', crown: () => tiara('#2fae5c'), tilak: 'bindi' },
    ganesh:    { name: 'श्री गणेश', skin: 'ganesh', face: 'ganesh', dress: '#ffcc33', dress2: '#f5a623', uttariya: '#e0443e', belly: true, pose: 'bless', left: 'modak', crown: () => mukut(0.82), hairBack: false },
    hanuman:   { name: 'हनुमान जी', skin: 'hanuman', face: 'hanuman', dress: '#e0443e', dress2: '#b8282a', uttariya: '#ffcc33', pose: 'gada', right: 'gada', crown: () => mukut(0.8), hairBack: false, back: () => ITEM.tail() },
    ram:       { name: 'श्री राम', skin: 'dkblue', dress: '#ffcc33', dress2: '#f5a623', uttariya: '#e0443e', pose: 'staff', crown: () => mukut(0.9), tilak: 'namam', back: () => ITEM.quiver() + ITEM.bow() },
    sita:      { name: 'माता सीता', skin: 'fair', female: true, dress: '#e0443e', dress2: '#b8282a', blouse: '#ffb020', pallu: '#f0645a', veil: '#f5a623', pose: 'hold', both: 'lotus', crown: () => tiara('#2fae5c'), tilak: 'bindi' },
    lakshmi:   { name: 'माता लक्ष्मी', skin: 'fair', female: true, seated: true, dress: '#e8335f', dress2: '#c41f4a', blouse: '#ffb020', pallu: '#ff5c8a', veil: '#ffb020', pose: 'bless', four: ['lotus', 'lotus'], right: 'coins', crown: () => mukut(0.78), tilak: 'bindi' },
    durga:     { name: 'माँ दुर्गा', skin: 'fair', female: true, dress: '#d4202f', dress2: '#a8121f', blouse: '#ffb020', pallu: '#ff4040', veil: '#d4202f', pose: 'bless', four: ['lotus', 'trishul'], crown: () => mukut(0.85), tilak: 'bindi' },
    saraswati: { name: 'माँ सरस्वती', skin: 'fair', female: true, dress: '#fbf7ee', dress2: '#efe6d2', blouse: '#ffcc33', pallu: '#ffffff', veil: '#fff7e0', pose: 'veena', item: 'veena', crown: () => tiara('#2f7de0'), tilak: 'bindi' },
    surya:     { name: 'सूर्य देव', skin: 'fair', dress: '#ff8a1f', dress2: '#e0601a', uttariya: '#ffd23f', pose: 'bless', left: 'lotus', crown: () => mukut(0.95, '#e0443e'), tilak: 'namam', garland: true, sunHalo: true },
    vishnu:    { name: 'भगवान विष्णु', skin: 'blue', dress: '#ffcc33', dress2: '#f5a623', uttariya: '#e0443e', pose: 'bless', four: ['shankh', 'chakra'], left: 'lotus', crown: () => mukut(1), tilak: 'namam', garland: true },

    // 👨‍👩‍👧‍👦 Aam kirdaar (kahani ke log) — bina prabhamandal
    boy:   { name: 'लड़का', human: true, kid: true, skin: 'fair', halo: false, shirt: '#3b82f6', legs: '#f5f0e6', hair: 'short', earrings: false, necklace: false, tilak: 'none', pose: 'namaste' },
    girl:  { name: 'लड़की', human: true, kid: true, skin: 'fair', female: true, nath: false, halo: false, dress: '#ff6fa8', dress2: '#e64c8b', blouse: '#ffd23f', hair: 'braids', necklace: false, tilak: 'bindi', pose: 'namaste' },
    lady:  { name: 'महिला', human: true, skin: 'fair', female: true, halo: false, dress: '#7b3fe4', dress2: '#5b26b8', blouse: '#ffb020', pallu: '#9b5cf0', hair: 'bun', tilak: 'bindi', pose: 'hold', both: 'thali' },
    man:   { name: 'पुरुष', human: true, skin: 'fair', halo: false, shirt: '#ffffff', legs: '#f5f0e6', hair: 'short', mustache: '#1d1410', earrings: false, necklace: false, tilak: 'none', pose: 'namaste' },
    dada:  { name: 'दादाजी', human: true, skin: 'fair', halo: false, shirt: '#fbf7ee', legs: '#fbf7ee', hair: 'short', hairColor: '#e8e4dc', mustache: '#f2efe8', glasses: true, earrings: false, necklace: false, tilak: 'namam', pose: 'staffR', item: 'stick' },
    mother: { name: 'माँ', human: true, skin: 'fair', female: true, halo: false, dress: '#ef6f2e', dress2: '#c94a17', blouse: '#2f9e6a', pallu: '#f79a4a', veil: '#f79a4a', tilak: 'bindi', pose: 'namaste' },
    rishi: { name: 'ऋषि', human: true, skin: 'tan', halo: false, dress: '#f39a2b', dress2: '#d9701a', uttariya: '#f7b24a', pose: 'bless', left: 'kamandalu', crown: () => topknot('#4a3020'), hairCap: false, hairColor: '#4a3020', beard: '#4a3020', mustache: '#3a2516', earrings: false, necklace: false, tilak: 'tripundra',
        extras: () => '<path d="M152 256 Q214 300 246 356" stroke="#fffaf0" stroke-width="4" fill="none"/>' + rudraksha() },
    narad: { name: 'नारद मुनि', human: true, skin: 'fair', halo: false, dress: '#ffcc33', dress2: '#f5a623', uttariya: '#ff7a3c', pose: 'veena', item: 'veena', crown: () => topknot('#1d1410', true), hairCap: false, tilak: 'namam', garland: true, necklace: false },
    king:  { name: 'राजा', human: true, skin: 'fair', halo: false, shirt: '#b3202a', legs: '#f3e3b5', mustache: '#1d1410', pose: 'staffR', item: 'scepter', crown: () => mukut(0.92, '#2f7de0'), tilak: 'bindi', back: () => cape() },
    shani: { name: 'शनि देव', skin: 'shani', dress: '#2e3168', dress2: '#15173a', uttariya: '#6a4fc0', mustache: '#0f0f1a', pose: 'staff', item: 'dand', crown: () => mukut(0.9, '#2f7de0'), tilak: 'tripundra' },
    asura: { name: 'असुर', type: 'other', skin: 'asura', halo: false, dress: '#4a2460', dress2: '#22102e', uttariya: '#b3202a', belly: true, mustache: '#120a14', angry: true, iris: '#c81e1e', sclera: '#ffe9a8', fangs: true, pose: 'gada', right: 'gada', crown: horns, hairColor: '#120a14', tilak: 'none' },
    dadi:  { name: 'दादीजी', human: true, skin: 'fair', female: true, halo: false, dress: '#fbf3df', dress2: '#efe2c2', blouse: '#c98a2e', pallu: '#f5e6c4', veil: '#f5e6c4', hairColor: '#e8e4dc', glasses: true, nath: false, necklace: false, tilak: 'bindi', pose: 'namaste' },
};

/** Baitha (dhyan) roop: palthi + aasan. Rang wahi jo khade roop me neeche ke kapde ka. */
const SIT = ['shiv', 'parvati', 'ganesh', 'hanuman', 'shani', 'rishi', 'narad', 'king', 'asura', 'boy', 'girl', 'man', 'lady', 'dada', 'dadi', 'mother'];
function sitLower(d, sk) {
    const fill = d.legs ? `fill="${d.legs}"` : 'fill="url(#dress)"';
    return `<ellipse cx="200" cy="497" rx="166" ry="21" fill="#b5532a" stroke="#6b2f14" stroke-width="3"/>
  <path d="M52 497 Q200 512 348 497" stroke="#e9a04a" stroke-width="4" stroke-dasharray="14 10" fill="none"/>
  <path d="M146 348 Q200 362 254 348 Q332 374 340 440 Q342 488 286 492 L114 492 Q58 488 60 440 Q68 374 146 348 Z" ${fill} stroke="${INK}" stroke-opacity="0.35" stroke-width="3"/>
  ${d.stripes ? '<path d="M96 420 q14 6 26 0 M150 440 q14 6 26 0 M222 440 q14 6 26 0 M280 420 q14 6 26 0 M120 462 q14 6 26 0 M254 462 q14 6 26 0" stroke="#2b1a12" stroke-width="6" stroke-linecap="round" fill="none" opacity="0.8"/>' : ''}
  <path d="M88 446 Q170 470 240 478 M312 446 Q230 470 160 478" stroke="#000" stroke-opacity="0.16" stroke-width="5" fill="none" stroke-linecap="round"/>
  ${d.legs ? '' : '<path d="M72 476 Q200 500 328 476" stroke="url(#gold)" stroke-width="8" fill="none"/>'}
  ${d.shirt ? `<path d="M142 346 Q200 360 258 346 L266 392 Q200 408 134 392 Z" fill="${d.shirt}" stroke="${INK}" stroke-opacity="0.35" stroke-width="3"/>` : `<path d="M146 346 Q200 362 254 346 L256 364 Q200 380 144 364 Z" fill="url(#gold)" stroke="${GOLD_D}" stroke-width="2"/>`}
  <ellipse cx="168" cy="484" rx="23" ry="10" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/><ellipse cx="232" cy="484" rx="23" ry="10" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>`;
}
const CARRY = ['boy', 'girl', 'man', 'lady', 'dada', 'dadi', 'mother', 'rishi'];
/** Baithe roop ko itna neeche sarkao ki aasan zameen (y ≈ 552) par aaye. */
const sitDy = d => (d.kid ? 28 : 34);

function build(key, d, variant = '') {
    const sk = SKIN[d.skin];
    const sit = variant === 'sit', carry = variant === 'carry';
    if (sit) d = { ...d, eyes: 'calm' };
    if (carry) d = { ...d, item: null, both: null, left: null, right: null };   // haath khaali — vastu engine banata hai
    const pose = POSE[sit ? 'dhyan' : carry ? 'carry' : d.pose](sk);
    const parts = [];
    parts.push(defs(d));
    if (d.halo !== false) parts.push(d.sunHalo ? sunHalo() : halo());
    if (d.back && !sit) parts.push(d.back());
    parts.push(veilBack(d), hairBack(d));
    if (sit) {
        if (key === 'shiv') parts.push(ITEM.trishul(46, 330));
        parts.push(sitLower(d, sk));
    } else {
        if (d.four) {
            parts.push(fourArms(sk));
            const [l, r] = d.four;
            if (l === 'trishul') parts.push(ITEM.trishul(84, 300)); else if (l) parts.push(l === 'lotus' ? ITEM.lotus(84, 200, 1) : ITEM[l](84, 200));
            if (r === 'trishul') parts.push(ITEM.trishul(316, 300)); else if (r) parts.push(r === 'lotus' ? ITEM.lotus(316, 200, 1) : ITEM[r](316, 196));
        }
        parts.push(d.legs ? pants(d, sk) : lower(d));
        if (d.seated) parts.push(ITEM.lotusSeat()); else parts.push(feet(sk));
    }
    parts.push(torso(d, sk), drape(d));
    if (d.necklace !== false) parts.push(necklace());
    if (d.shirt && !d.female) parts.push(`<path d="M200 246 L200 318" stroke="#000" stroke-opacity="0.18" stroke-width="3"/><circle cx="200" cy="266" r="3.5" fill="#fff"/><circle cx="200" cy="288" r="3.5" fill="#fff"/>`);
    if (d.garland) parts.push(garland());
    if (d.extras) parts.push(d.extras());
    if (!sit) {
        if (d.item === 'veena') parts.push(ITEM.veena());
        if (d.item === 'stick') parts.push(ITEM.stick(300));
        if (d.item === 'scepter') parts.push(ITEM.scepter(300));
        if (d.item === 'dand') parts.push(ITEM.dand(100));
        if (d.pose === 'staff' && d.key === 'shiv') parts.push(ITEM.trishul(100, 330));
    }
    if (!pose.over) parts.push(pose.front);
    if (!sit) {
        if (d.both === 'lotus' && pose.both) parts.push(ITEM.lotus(pose.both[0], pose.both[1], 1.25));
        if (d.both === 'thali' && pose.both) parts.push(ITEM.thali(pose.both[0], pose.both[1] + 6));
        if (d.left === 'lotus' && pose.lh) parts.push(ITEM.lotus(pose.lh[0], pose.lh[1] - 10, 1));
        if (d.left === 'modak' && pose.lh) parts.push(ITEM.modak(pose.lh[0], pose.lh[1] - 22));
        if (d.left === 'kamandalu' && pose.lh) parts.push(ITEM.kamandalu(pose.lh[0], pose.lh[1] + 34));
        if (d.right === 'gada' && pose.rh) parts.push(ITEM.gada(pose.rh[0], pose.rh[1], 8));
        if (d.right === 'coins' && pose.rh) parts.push(ITEM.coins(pose.rh[0], pose.rh[1]));
        if (d.leftHand) parts.push(`<circle cx="${d.leftHand[0]}" cy="${d.leftHand[1]}" r="15" fill="${sk.base}" stroke="${sk.line}" stroke-width="3"/>`);
    }
    parts.push(face(d, sk));
    if (d.crown) parts.push(d.crown());
    if (pose.over) { parts.push(ITEM.flute()); parts.push(pose.front); }
    const kid = d.kid ? ' transform="translate(200 552) scale(0.86) translate(-200 -552)"' : '';
    const svg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -30 400 590" width="400" height="590">
<title>${d.name}</title>
${sit ? `<g transform="translate(0 ${sitDy(d)})">` : ''}<g${kid}>
${parts.filter(Boolean).join('\n')}
</g>${sit ? '</g>' : ''}
</svg>
`;
    return svg;
}

fs.mkdirSync(OUT, { recursive: true });
const index = {};
for (const [key, d] of Object.entries(DEITIES)) {
    d.key = key;
    fs.writeFileSync(path.join(OUT, key + '.svg'), build(key, d));
    const sk = SKIN[d.skin];
    // name / type purane jaise; baaki = chehre ka meta (engine: palak, bolta munh, baitha roop)
    index[key] = { name: d.name, type: d.type || (d.human ? 'human' : 'deity'), skin: sk.base, line: sk.line };
    if (d.kid) index[key].kid = true;
    if (d.face) index[key].face = d.face;
    if (d.eyes === 'calm') index[key].eyes = 'calm';
    if (d.fangs) index[key].fangs = true;
    if (SIT.includes(key)) {
        fs.writeFileSync(path.join(OUT, key + '_sit.svg'), build(key, d, 'sit'));
        index[key].sit = sitDy(d);
    }
    if (CARRY.includes(key)) {
        fs.writeFileSync(path.join(OUT, key + '_carry.svg'), build(key, d, 'carry'));
        index[key].carry = true;
    }
}
fs.writeFileSync(path.join(OUT, 'index.json'), JSON.stringify(index, null, 2));
console.log('✓', Object.keys(index).length, 'kirdaar +', SIT.length, 'baithe +', CARRY.length, 'haath-aage roop →', OUT);
