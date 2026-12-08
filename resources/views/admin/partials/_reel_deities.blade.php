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

    const info = key => INDEX[key] || null;
    const url = key => BASE + key + '.svg';
    const ready = key => !!(imgs[key] && imgs[key].complete && imgs[key].naturalWidth);

    function load(keys = KEYS) {
        return Promise.all(keys.filter(k => INDEX[k]).map(k => new Promise(res => {
            if (ready(k)) return res();
            const im = imgs[k] || (imgs[k] = new Image());
            im.onload = () => res(); im.onerror = () => res();
            if (!im.src) im.src = url(k);
        })));
    }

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

    return { KEYS, info, url, ready, load, draw, pick };
})();
</script>
