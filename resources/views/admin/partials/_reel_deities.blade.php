{{--
    🙏 ReelDeities — bhagwan + aam kirdaar ke vector chitra (public/images/deities/*.svg), saare video engine ke liye.
    SVG banane / naya jodne ke liye: node resources/deities/build-deities.cjs

    ReelDeities.KEYS                          → ['durga','ganesh',…,'boy','girl',…]
    ReelDeities.info(key)                     → { name: 'श्री कृष्ण', type: 'deity' | 'human' }
    ReelDeities.url(key)                      → SVG ka URL (<img> me bhi laga sakte ho)
    await ReelDeities.load(['krishna', …])    → pehle se load (video encode se pehle zaroor)
    ReelDeities.draw(ctx, key, cx, bottomY, height, { t, aura, float, alpha, flip })
        cx / bottomY = pair kahan (beech, neeche), height = kitna lamba (design px)
        aura  = bhagwan ke peeche ghoomti roshni (human par apne aap band), float = halka upar-neeche
    ReelDeities.pick(text)                    → topic ke shabdon se bhagwan ki key (ya null)

    Roop (variant) — sirf jin kirdaaron ke index.json me 'sit' / 'carry' hai (build-deities.cjs ke SIT / CARRY):
        'sit'   = baitha, dhyan me (aankhen band)      'carry' = daayan haath aage (laalten / diya / lota pakadne ko)
    await ReelDeities.load(keys, true)        → roop bhi load (2D Cutout Storybook ke liye)
    ReelDeities.image(key, 'sit' | 'carry')   → taiyar <img> (roop na ho / load na hua ho to khada wala; kuch bhi nahi to null)
    info(key) me chehre ka meta bhi: skin, line, kid, face, eyes, fangs — engine palak / bolta munh isi se banata hai.
--}}
@php
    $deityIndex = json_decode(@file_get_contents(public_path('images/deities/index.json')) ?: '{}', true) ?: [];
@endphp
<script>
window.ReelDeities = window.ReelDeities || (function () {
    const BASE = @json(asset('images/deities')) + '/';
    const INDEX = @json($deityIndex, JSON_UNESCAPED_UNICODE);
    const KEYS = Object.keys(INDEX);
    const AR = 590 / 400;                       // SVG viewBox 400×590
    const HEAD = (150 + 30) / 590;              // sir ka beech (upar se kitna hissa)
    const imgs = {};

    const VARIANTS = ['sit', 'carry'];
    const info = key => INDEX[key] || null;
    const file = (key, v) => (v ? key + '_' + v : key);
    const url = (key, v = '') => BASE + file(key, v) + '.svg';
    const ready = (key, v = '') => { const im = imgs[file(key, v)]; return !!(im && im.complete && im.naturalWidth); };

    function load(keys = KEYS, variants = false) {
        const list = [];
        keys.filter(k => INDEX[k]).forEach(k => {
            list.push([k, '']);
            if (variants) VARIANTS.forEach(v => { if (INDEX[k][v]) list.push([k, v]); });
        });
        return Promise.all(list.map(([k, v]) => new Promise(res => {
            if (ready(k, v)) return res();
            const id = file(k, v), im = imgs[id] || (imgs[id] = new Image());
            if (im.src && im.complete) return res();   // pehle hi load (ya fail) ho chuki — yahan atakna nahi
            // Ek hi image ka kai jagah se intezaar ho sakta hai — onload ko overwrite nahi, sunne wale jodo
            im.addEventListener('load', () => res(), { once: true });
            im.addEventListener('error', () => res(), { once: true });
            if (!im.src) im.src = url(k, v);
        })));
    }

    /** Taiyar <img>: maanga hua roop, warna khada wala, warna null (aur peeche se load shuru). */
    function image(key, variant = '') {
        if (!INDEX[key]) return null;
        const v = variant && INDEX[key][variant] ? variant : '';
        if (ready(key, v)) return imgs[file(key, v)];
        load([key], true);
        return v && ready(key) ? imgs[key] : null;
    }
    /** Kya abhi wahi roop mil raha hai jo maanga (sit / carry)? — overlay ki jagah isi par tiki hai. */
    const has = (key, variant) => !!(INDEX[key] && INDEX[key][variant] && ready(key, variant));

    function aura(ctx, x, y, r, t, alpha) {
        ctx.save();
        ctx.globalAlpha *= alpha;
        ctx.translate(x, y); ctx.rotate(t * 0.25);
        ctx.fillStyle = 'rgba(255,214,110,0.16)';
        for (let k = 0; k < 18; k++) { ctx.rotate(Math.PI / 9); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-r * 0.12, -r * 1.6); ctx.lineTo(r * 0.12, -r * 1.6); ctx.fill(); }
        ctx.restore();
        const g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, `rgba(255,236,170,${0.55 * alpha})`); g.addColorStop(1, 'rgba(255,200,90,0)');
        ctx.fillStyle = g; ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
    }

    function draw(ctx, key, cx, bottomY, height, { t = 0, aura: withAura = true, float = true, alpha = 1, flip = false } = {}) {
        if (!ready(key) || alpha <= 0) { load([key]); return false; }
        const h = height, w = h / AR;
        const dy = float ? Math.sin(t * 1.6) * h * 0.008 : 0;
        const breathe = float ? 1 + Math.sin(t * 1.6 + 1) * 0.006 : 1;
        const top = bottomY - h + dy;
        if (withAura && info(key).type === 'deity') {
            const pulse = 0.85 + 0.15 * Math.sin(t * 2.2);
            aura(ctx, cx, top + h * HEAD, h * 0.32 * pulse, t, alpha);
        }
        ctx.save();
        ctx.globalAlpha *= alpha;
        ctx.translate(cx, bottomY);
        ctx.scale(flip ? -breathe : breathe, breathe);
        ctx.drawImage(imgs[key], -w / 2, -h + dy, w, h);
        ctx.restore();
        return true;
    }

    // Topic ke shabd → bhagwan (Hindi / Gujarati / English)
    const WORDS = {
        shiv: ['शिव', 'महादेव', 'भोले', 'शंकर', 'रुद्र', 'शिवलिंग', 'महाशिवरात्रि', 'શિવ', 'મહાદેવ', 'ભોળા', 'shiv', 'mahadev'],
        krishna: ['कृष्ण', 'कान्हा', 'श्याम', 'गोपाल', 'जन्माष्टमी', 'गीता', 'કૃષ્ણ', 'કાન્હા', 'શ્યામ', 'krishna', 'kanha'],
        radha: ['राधा', 'રાધા', 'radha'],
        ram: ['राम', 'रघु', 'रामायण', 'दशहरा', 'રામ', 'ram'],
        sita: ['सीता', 'जानकी', 'સીતા', 'sita'],
        hanuman: ['हनुमान', 'बजरंग', 'मारुति', 'चालीसा', 'હનુમાન', 'બજરંગ', 'hanuman'],
        ganesh: ['गणेश', 'गणपति', 'विनायक', 'ગણેશ', 'ગણપતિ', 'ganesh', 'ganpati'],
        lakshmi: ['लक्ष्मी', 'धन', 'दिवाली', 'दीपावली', 'લક્ષ્મી', 'દિવાળી', 'lakshmi', 'diwali'],
        durga: ['दुर्गा', 'नवरात्रि', 'देवी', 'माता रानी', 'अंबे', 'काली', 'દુર્ગા', 'નવરાત્રિ', 'અંબે', 'માતાજી', 'durga', 'navratri'],
        saraswati: ['सरस्वती', 'विद्या', 'वसंत पंचमी', 'સરસ્વતી', 'saraswati'],
        vishnu: ['विष्णु', 'नारायण', 'एकादशी', 'सत्यनारायण', 'વિષ્ણુ', 'એકાદશી', 'vishnu', 'ekadashi'],
        parvati: ['पार्वती', 'गौरी', 'तीज', 'પાર્વતી', 'parvati'],
    };
    function pick(text) {
        const s = String(text || '').toLowerCase();
        let best = null, at = Infinity;
        // Shabd ki shuruaat par hi milaan ("राम" → "आराम" me nahi)
        const esc = w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        for (const [key, ws] of Object.entries(WORDS)) {
            for (const w of ws) {
                const m = new RegExp('(^|[\\s,।.!?:;"\'()\\-—|])' + esc(w.toLowerCase())).exec(s);
                if (m && m.index < at) { at = m.index; best = key; }
            }
        }
        return best && INDEX[best] ? best : null;
    }

    return { KEYS, info, url, ready, load, image, has, draw, pick };
})();
</script>
