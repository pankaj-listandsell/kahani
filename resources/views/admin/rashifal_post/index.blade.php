@extends('layouts.admin')
@section('title', '📸 Rashifal Post — Carousel')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 rounded-2xl p-6 text-white shadow-md">
        <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">📸 Photo Post · Alag Account</span>
        <h1 class="text-2xl font-bold">Rashifal Post — 2 Carousel (6 + 6 slide)</h1>
        <p class="text-amber-50 text-sm mt-1">
            Ek click: AI <b>alag content</b> likhega (reel wala nahi) → 12 slide banengi → save.
            Instagram par apne aap: <b>Mesh–Kanya pichhle din {{ $times[1] }}</b>, <b>Tula–Meen {{ $times[2] }}</b>.
        </p>
    </div>

    @unless ($igReady)
        <div class="rounded-xl border border-red-300 bg-red-50 text-red-800 px-4 py-3 text-sm">
            ⚠️ Is user ka Instagram connect nahi hai — post nahi jaayega. Pehle <a href="{{ route('admin.instagram.index') }}" class="underline font-semibold">Instagram settings</a> me account jodo.
        </div>
    @endunless

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="grid sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🏷 Brand naam <span class="font-normal normal-case text-slate-400">(slide par upar)</span></label>
                <input id="brand" type="text" maxlength="40" value="Mahakal Bhakat"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none font-medium">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">📅 Rashifal ki tarikh</label>
                <input id="date" type="date" value="{{ now()->addDay()->toDateString() }}" min="{{ now()->toDateString() }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none font-medium">
                <p id="whenHint" class="text-[11px] text-slate-500 mt-1"></p>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🌐 Bhasha</label>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:outline-none font-medium">
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                    <option value="hindi" selected>हिंदी (Hindi)</option>
                </select>
            </div>
            <div class="flex items-end">
                <button id="genBtn" class="w-full bg-gradient-to-r from-orange-500 to-rose-600 hover:from-orange-600 hover:to-rose-700 text-white font-bold py-2 px-4 rounded-lg shadow transition disabled:opacity-50">
                    📸 Post banao
                </button>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 pt-1 border-t border-slate-100">
            <button id="weekBtn" class="shrink-0 bg-gradient-to-r from-fuchsia-600 to-purple-700 hover:from-fuchsia-700 hover:to-purple-800 text-white font-bold py-2 px-4 rounded-lg shadow transition disabled:opacity-50">
                📅 Agle 7 din banao
            </button>
            <p class="text-xs text-slate-500">Upar ki tarikh se 7 din ke post ek click me ban ke <b>seedha schedule</b> ho jayenge (jo din pehle se bana hai wo skip). Har din ke 2 carousel apne pichhle din {{ $times[1] }} / {{ $times[2] }} ko jaayenge. Page band mat karna.</p>
        </div>
        <div id="progressBox" class="hidden">
            <div class="text-xs font-semibold text-slate-600 mb-1" id="progressText"></div>
            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div id="progressBar" class="bg-gradient-to-r from-orange-500 to-rose-600 h-2 transition-all duration-300" style="width:0%"></div>
            </div>
        </div>
        <div id="previewGrid" class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-3 hidden"></div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <h2 class="font-bold text-slate-800 px-5 py-3 border-b border-slate-100">🗓 Bane hue post</h2>
        @forelse ($posts as $post)
            @php($s = $post['story'])
            <div class="px-5 py-4 border-b border-slate-100 last:border-0 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="font-semibold text-slate-800">
                        🔯 {{ \Illuminate\Support\Carbon::parse($s->category)->format('d-m-Y') }}
                        <span class="text-xs font-normal text-slate-500">· {{ $s->language === 'hindi' ? 'हिंदी' : 'ગુજરાતી' }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.rashifal_post.destroy', $s) }}" onsubmit="return confirm('Is din ka post delete karein?')">
                        @csrf @method('DELETE')
                        <button class="text-xs text-red-600 hover:underline">🗑 Delete</button>
                    </form>
                </div>
                @foreach ($post['cards'] as $row)
                    @php($c = $row['card'])
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="sm:w-56 shrink-0 text-sm">
                            <div class="font-semibold text-slate-700">{{ $c->text }}</div>
                            <div class="text-xs text-slate-500">⏰ {{ $row['at']->format('d-m-Y H:i') }}</div>
                            <div class="mt-1">
                                @if ($c->ig_status === 'posted')
                                    <span class="text-xs font-semibold text-emerald-700">✅ Post ho gaya {{ $c->ig_posted_at?->format('d-m H:i') }}</span>
                                    @if ($c->ig_media_id)
                                        <a href="{{ route('admin.rashifal_post.channel', $c) }}" target="_blank" rel="noopener" data-channel="{{ $row['line'] }}"
                                            class="mt-1.5 block w-fit text-sm font-semibold bg-pink-600 text-white rounded-lg px-3 py-2 hover:bg-pink-700">📲 Channel par bhejo</a>
                                        <div class="text-[11px] text-slate-500 mt-1" data-channel-note>Line copy hogi aur post khulegi → Share ✈ → apna channel → paste → Send</div>
                                    @endif
                                @elseif ($c->ig_status === 'posting')
                                    <span class="text-xs font-semibold text-blue-700">⏳ Ja raha hai…</span>
                                @elseif ($c->ig_status === 'failed')
                                    <span class="text-xs font-semibold text-red-700">❌ Fail</span>
                                    <form method="POST" action="{{ route('admin.rashifal_post.retry', $c) }}" class="inline" onsubmit="this.querySelector('button').disabled = true">
                                        @csrf
                                        <button class="ml-1 text-xs bg-red-600 text-white rounded px-2 py-0.5 hover:bg-red-700 disabled:opacity-50">🔁 Dobara bhejo</button>
                                    </form>
                                    <div class="text-[11px] text-red-600 mt-0.5 break-words">{{ \Illuminate\Support\Str::limit((string) $c->ig_error, 160) }}</div>
                                @elseif ($row['at']->isPast())
                                    <span class="text-xs font-semibold text-amber-700">⏳ Agle minute jaayega</span>
                                @else
                                    <span class="text-xs font-semibold text-slate-600">🕒 Schedule hai</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex gap-1.5 overflow-x-auto">
                            @foreach ($row['slides'] as $url)
                                <a href="{{ $url }}" target="_blank"><img src="{{ $url }}" class="h-24 aspect-[4/5] object-cover rounded border border-slate-200" alt=""></a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-slate-400">Abhi koi post nahi bana. Tarikh chuno aur "📸 Post banao" dabao.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials._canvas_kit')
<script>
// 📲 Channel par bhejo: line copy, phir link apne aap post kholta hai. execCommand isliye ki http par navigator.clipboard nahi hota.
document.querySelectorAll('[data-channel]').forEach(a => a.addEventListener('click', () => {
    const t = document.createElement('textarea');
    t.value = a.dataset.channel;
    t.readOnly = true;
    t.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
    document.body.appendChild(t);
    t.select();
    t.setSelectionRange(0, t.value.length);
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) {}
    t.remove();
    const note = a.parentElement.querySelector('[data-channel-note]');
    note.textContent = ok ? '✅ Line copy ho gayi. Post me: Share ✈ → apna channel → paste → Send' : '⚠ Copy nahi hui — ye line khud copy karo: ' + a.dataset.channel;
}));
</script>
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.rashifal_post.generate'));
    const STORE_URL = @json(route('admin.rashifal_post.store'));
    const ART_SRC = {
        ganesh: @json(asset('images/rashifal-post/ganesh.png')), om: @json(asset('images/rashifal-post/om.png')), leaves: @json(asset('images/rashifal-post/leaves.png')),
    };
    const TIMES = @json($times);
    // Jin dino ka post pehle se bana hai: date => koi card ja chuka hai?
    const EXISTING = @json($existing);

    const K = window.CanvasKit;
    const W = 1080, H = 1350, SS = 2; // SS = supersampling (2x par bana kar chhota)
    const el = id => document.getElementById(id);
    const SANS = '"Noto Sans Gujarati", "Noto Sans Devanagari", sans-serif';
    const SERIF = '"Noto Serif Gujarati", "Noto Serif Devanagari", serif';
    const F = (size, weight = 700, fam = SANS) => `${weight} ${size}px ${fam}`;

    const NAVY = '#14254d', GOLD = '#f8c630';
    const SYMBOLS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
    const L = {
        gujarati: {
            names: ['મેષ', 'વૃષભ', 'મિથુન', 'કર્ક', 'સિંહ', 'કન્યા', 'તુલા', 'વૃશ્ચિક', 'ધન', 'મકર', 'કુંભ', 'મીન'],
            letters: ['અ, લ, ઈ', 'બ, વ, ઉ', 'ક, છ, ઘ', 'ડ, હ', 'મ, ટ', 'પ, ઠ, ણ', 'ર, ત', 'ન, ય', 'ભ, ધ, ફ, ઢ', 'ખ, જ', 'ગ, શ, સ, ષ', 'દ, ચ, ઝ, થ'],
            days: ['રવિવાર', 'સોમવાર', 'મંગળવાર', 'બુધવાર', 'ગુરુવાર', 'શુક્રવાર', 'શનિવાર'],
            elems: ['અગ્નિ તત્ત્વ', 'પૃથ્વી તત્ત્વ', 'વાયુ તત્ત્વ', 'જળ તત્ત્વ'],
            brand: 'આજનું રાશિફળ', upay: 'આજનો ઉપાય', color: 'શુભ રંગ', num: 'શુભ અંક',
            follow: 'રોજના રાશિફળ માટે ફોલો કરો',
            note: 'આ રાશિફળ માત્ર જ્યોતિષીય માન્યતાઓ પર આધારિત સામાન્ય અનુમાન છે. તેને ચોક્કસ ભવિષ્યવાણી ન માનવી.',
            digits: '૦૧૨૩૪૫૬૭૮૯',
        },
        hindi: {
            names: ['मेष', 'वृषभ', 'मिथुन', 'कर्क', 'सिंह', 'कन्या', 'तुला', 'वृश्चिक', 'धनु', 'मकर', 'कुंभ', 'मीन'],
            letters: ['अ, ल, ई', 'ब, व, उ', 'क, छ, घ', 'ड, ह', 'म, ट', 'प, ठ, ण', 'र, त', 'न, य', 'भ, ध, फ, ढ', 'ख, ज', 'ग, श, स, ष', 'द, च, झ, थ'],
            days: ['रविवार', 'सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार'],
            elems: ['अग्नि तत्व', 'पृथ्वी तत्व', 'वायु तत्व', 'जल तत्व'],
            brand: 'आज का राशिफल', upay: 'आज का उपाय', color: 'शुभ रंग', num: 'शुभ अंक',
            follow: 'रोज़ के राशिफल के लिए फ़ॉलो करें',
            note: 'यह राशिफल केवल ज्योतिषीय मान्यताओं पर आधारित सामान्य अनुमान है। इसे निश्चित भविष्यवाणी न मानें।',
            digits: '०१२३४५६७८९',
        },
    };
    const localDigits = (s, t) => String(s ?? '').replace(/[0-9]/g, d => t.digits[d]);

    // ⏰ Kab jaayega — tarikh badalte hi dikhao
    const showWhen = () => {
        const d = el('date').value;
        if (!d) return;
        const prev = new Date(d + 'T00:00:00'); prev.setDate(prev.getDate() - 1);
        const p = prev.toLocaleDateString('en-GB').replace(/\//g, '-');
        el('whenHint').textContent = `Instagram par: ${p} ko ${TIMES[1]} (Mesh–Kanya) aur ${TIMES[2]} (Tula–Meen)`;
    };
    try { const b = localStorage.getItem('rashifalPost.brand'); if (b !== null) el('brand').value = b; } catch (e) {}
    el('date').addEventListener('change', showWhen);
    showWhen();

    function rr(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
    }

    /** Shabd wrap — har paragraph ki aakhri line chhod kar baaki justify. */
    function layout(ctx, paras, maxW, size, { fam = SANS, w = 500, wb = 800, lh = 1.5, gap = 0.9 } = {}) {
        const lines = [];
        paras.forEach((segs, pi) => {
            let cur = [], x = 0;
            const push = (last) => { if (cur.length) lines.push({ words: cur, width: x, last, gap: 0 }); cur = []; x = 0; };
            const start = lines.length;
            segs.forEach(seg => {
                ctx.font = F(size, seg.b ? wb : w, fam);
                const space = ctx.measureText(' ').width;
                String(seg.t || '').split(/\s+/).filter(Boolean).forEach(word => {
                    const ww = ctx.measureText(word).width;
                    if (cur.length && x + space + ww > maxW) push(false);
                    const wx = x + (cur.length ? space : 0);
                    cur.push({ t: word, b: seg.b, c: seg.c, x: wx });
                    x = wx + ww;
                });
            });
            push(true);
            if (pi > 0 && lines[start]) lines[start].gap = size * gap;
        });
        const lhPx = size * lh;
        return { lines, size, lh: lhPx, fam, w, wb, maxW, height: lines.reduce((h, l) => h + lhPx + l.gap, 0) };
    }

    /** layout ko likho; align = 'justify' | 'center'. Neeche ka y lautao. */
    function drawLayout(ctx, lay, x, top, color, align = 'justify') {
        ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
        let y = top;
        lay.lines.forEach(line => {
            y += line.gap;
            const n = line.words.length;
            let extra = align === 'justify' && !line.last && n > 1 ? (lay.maxW - line.width) / (n - 1) : 0;
            if (extra > lay.size * 0.55) extra = 0; // bahut khula justify (2-3 shabd ki line) bura lagta hai — tab seedha baayen
            const off = align === 'center' ? (lay.maxW - line.width) / 2 : 0;
            line.words.forEach((wd, i) => {
                ctx.font = F(lay.size, wd.b ? lay.wb : lay.w, lay.fam);
                ctx.fillStyle = wd.c || color;
                ctx.fillText(wd.t, x + off + wd.x + extra * i, y + lay.lh / 2);
            });
            y += lay.lh;
        });
        return y;
    }

    // 🌿 Patti (pattiyon ki daali) — kono ki sajavat
    function leaf(ctx, x, y, len, ang) {
        ctx.save(); ctx.translate(x, y); ctx.rotate(ang);
        const g = ctx.createLinearGradient(0, -len * 0.3, 0, len * 0.3);
        g.addColorStop(0, '#7cc24a'); g.addColorStop(1, '#2f6f1c');
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.moveTo(0, 0);
        ctx.quadraticCurveTo(len * 0.45, -len * 0.34, len, 0);
        ctx.quadraticCurveTo(len * 0.45, len * 0.34, 0, 0); ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.35)'; ctx.lineWidth = 1.5;
        ctx.beginPath(); ctx.moveTo(len * 0.05, 0); ctx.lineTo(len * 0.9, 0); ctx.stroke();
        ctx.restore();
    }
    /** Patti wali image: (cx, cy) par, w chaudi, rot radian ghumi, flip = ulti (daayen kone ke liye). */
    function sprig(ctx, img, cx, cy, w, rot, flip) {
        const h = w * img.naturalHeight / img.naturalWidth;
        ctx.save(); ctx.translate(cx, cy); ctx.rotate(rot); if (flip) ctx.scale(-1, 1);
        ctx.drawImage(img, -w / 2, -h / 2, w, h);
        ctx.restore();
    }
    function branch(ctx, x, y, ang, sc = 1) {
        const len = 250 * sc, dx = Math.cos(ang), dy = Math.sin(ang);
        ctx.strokeStyle = '#4d7f26'; ctx.lineWidth = 4 * sc; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x + dx * len, y + dy * len); ctx.stroke();
        [0.2, 0.38, 0.56, 0.74, 0.9].forEach((p, i) => {
            const side = i % 2 ? 1 : -1;
            leaf(ctx, x + dx * len * p, y + dy * len * p, (78 - i * 6) * sc, ang + side * 0.75);
        });
        leaf(ctx, x + dx * len, y + dy * len, 70 * sc, ang);
    }


    function drawSlide(ctx, it, idx, lang, date, art = {}, brand = "") {
        const t = L[lang] || L.gujarati;
        K.reset(ctx);
        // canvas W se bada ho (2x HD) to usi hisaab se scale — baaki sab 1080×1350 ke naap me
        const scale = ctx.canvas.width / W;
        ctx.setTransform(scale, 0, 0, scale, 0, 0);
        ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = "high";

        // ☀️ Halka cream-peela background
        const bg = ctx.createRadialGradient(540, 520, 80, 540, 620, 900);
        bg.addColorStop(0, '#fffdf2'); bg.addColorStop(1, '#f9e9b8');
        ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);


        // 🌿 Kono me pattiyan (image; na mile to canvas wali daali)
        if (art.leaves) {
            sprig(ctx, art.leaves, 110, 150, 330, 0.55, false);
            sprig(ctx, art.leaves, 1045, 318, 200, 2.6, false);
            sprig(ctx, art.leaves, 110, 1232, 290, -0.3, false);
            sprig(ctx, art.leaves, 970, 1232, 290, 0.3, true);
        } else {
            branch(ctx, -10, 110, 0.6, 0.85);
            branch(ctx, 1090, 330, 2.4, 0.55);
            branch(ctx, -10, 1290, -0.6, 0.85);
            branch(ctx, 1090, 1290, -2.55, 0.85);
        }

        // 🌊 Neeche navy lehar + sone ki line
        ctx.fillStyle = NAVY;
        ctx.beginPath(); ctx.moveTo(0, 1290);
        ctx.bezierCurveTo(260, 1250, 520, 1330, 780, 1286); ctx.bezierCurveTo(900, 1266, 1000, 1262, W, 1272);
        ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();
        ctx.strokeStyle = GOLD; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(0, 1290);
        ctx.bezierCurveTo(260, 1250, 520, 1330, 780, 1286); ctx.bezierCurveTo(900, 1266, 1000, 1262, W, 1272); ctx.stroke();

        // 🐘 Ganesh ji (daayen) — apni roshni wali image; peeche halka glow
        const halo = ctx.createRadialGradient(905, 230, 10, 905, 230, 170);
        halo.addColorStop(0, 'rgba(255,214,90,0.55)'); halo.addColorStop(1, 'rgba(255,214,90,0)');
        ctx.fillStyle = halo; ctx.beginPath(); ctx.arc(905, 230, 170, 0, Math.PI * 2); ctx.fill();
        if (art.ganesh) {
            const gh = 272, gw = gh * art.ganesh.naturalWidth / art.ganesh.naturalHeight;
            ctx.drawImage(art.ganesh, 905 - gw / 2, 94, gw, gh);
        }

        // 🕉 Dono taraf sunehra Om (image; na mile to akshar)
        [[160, 52], [935, 50]].forEach(([ox, oy]) => {
            if (art.om) {
                const ow = 92, oh = ow * art.om.naturalHeight / art.om.naturalWidth;
                ctx.drawImage(art.om, ox - ow / 2, oy - oh / 2, ow, oh);
            } else {
                ctx.fillStyle = '#e8a514'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.font = '700 70px "Noto Sans Devanagari", sans-serif'; ctx.fillText('ॐ', ox, oy);
            }
        });

        // 🏷 Brand naam (upar beech) — sone ki lakeeron ke saath
        if (brand) {
            ctx.font = F(40, 800);
            const bw = Math.min(520, ctx.measureText(brand).width + 80), byy = 42;
            ctx.strokeStyle = GOLD; ctx.lineWidth = 4; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(250, byy); ctx.lineTo(510 - bw / 2 - 10, byy); ctx.moveTo(510 + bw / 2 + 10, byy); ctx.lineTo(770, byy); ctx.stroke();
            ctx.fillStyle = NAVY; rr(ctx, 510 - bw / 2, byy - 32, bw, 64, 32); ctx.fill();
            ctx.strokeStyle = GOLD; ctx.lineWidth = 4; ctx.stroke();
            ctx.fillStyle = '#ffffff'; K.fitOneLine(ctx, brand, bw - 50, 40, 26, '800');
            ctx.fillText(brand, 510, byy + 2);
        }

        // 📅 Tarikh + vaar (navy dabba)
        const d = new Date(date + 'T00:00:00');
        const dateTxt = `${String(d.getDate()).padStart(2, '0')}-${String(d.getMonth() + 1).padStart(2, '0')}-${d.getFullYear()}`;
        ctx.save(); ctx.shadowColor = 'rgba(0,0,0,0.25)'; ctx.shadowBlur = 16; ctx.shadowOffsetY = 6;
        ctx.fillStyle = NAVY; rr(ctx, 262, 86, 496, 154, 48); ctx.fill(); ctx.restore();
        ctx.strokeStyle = GOLD; ctx.lineWidth = 6; rr(ctx, 262, 86, 496, 154, 48); ctx.stroke();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillStyle = '#ffffff'; ctx.font = F(72, 800); ctx.fillText(dateTxt, 510, 134);
        ctx.fillStyle = GOLD; K.fitOneLine(ctx, t.days[d.getDay()], 440, 64, 40, '800');
        ctx.fillText(t.days[d.getDay()], 510, 202);
        ctx.fillStyle = GOLD; // ◆ neeche
        ctx.beginPath(); ctx.moveTo(510, 232); ctx.lineTo(521, 243); ctx.lineTo(510, 254); ctx.lineTo(499, 243); ctx.closePath(); ctx.fill();

        // 🟡 Rashi pill + dono taraf lakeer
        const py = 300, pill = `${t.names[idx]} (${t.letters[idx]})`;
        ctx.font = F(58, 800);
        const pw = Math.min(620, ctx.measureText(pill).width + 110);
        ctx.strokeStyle = NAVY; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(150, py); ctx.lineTo(510 - pw / 2 - 12, py); ctx.moveTo(510 + pw / 2 + 12, py); ctx.lineTo(720, py); ctx.stroke();
        const pg = ctx.createLinearGradient(0, py - 46, 0, py + 46);
        pg.addColorStop(0, '#ffe774'); pg.addColorStop(1, '#f7c21c');
        ctx.fillStyle = pg; rr(ctx, 510 - pw / 2, py - 42, pw, 84, 42); ctx.fill();
        ctx.strokeStyle = NAVY; ctx.lineWidth = 4; ctx.stroke();
        ctx.fillStyle = NAVY; K.fitOneLine(ctx, pill, pw - 70, 58, 36, '800');
        ctx.fillText(pill, 510, py + 3);

        // 🔵 Heading banner (pehli line safed, doosri sunehri)
        let hs = 48, hl;
        for (;;) { ctx.font = F(hs, 800); hl = K.wrapLines(ctx, it.heading, 820); if (hl.length <= 2 || hs <= 34) break; hs -= 2; }
        hl = hl.slice(0, 2);
        const by = 362, bh = hl.length * hs * 1.28 + 36;
        ctx.save(); ctx.shadowColor = 'rgba(0,0,0,0.22)'; ctx.shadowBlur = 14; ctx.shadowOffsetY = 5;
        ctx.fillStyle = NAVY; rr(ctx, 90, by, 900, bh, 42); ctx.fill(); ctx.restore();
        ctx.strokeStyle = GOLD; ctx.lineWidth = 5; rr(ctx, 90, by, 900, bh, 42); ctx.stroke();
        hl.forEach((l, i) => {
            ctx.fillStyle = i === 0 && hl.length > 1 ? '#ffffff' : (hl.length > 1 ? GOLD : '#ffffff');
            ctx.font = F(hs, 800); ctx.fillText(l, 540, by + 18 + hs * 0.66 + i * hs * 1.28);
        });
        ctx.strokeStyle = GOLD; ctx.lineWidth = 5; ctx.lineCap = 'round'; // ☀ kirne
        [[-0.5, 0], [0, 0], [0.5, 0]].forEach(([a]) => {
            const cyy = by + bh / 2;
            [[62, 1], [1018, -1]].forEach(([x, s]) => {
                ctx.beginPath(); ctx.moveTo(x - s * 4, cyy + a * 60); ctx.lineTo(x - s * 28, cyy + a * 60 * 1.5); ctx.stroke();
            });
        });

        // 📜 Matter + 3 line (upay / bhakti / shubh) — font fit
        const top = by + bh + 16, bottomLimit = 1160;
        const nums = localDigits(it.lucky_numbers, t);
        const rowsOf = s => [
            [{ t: t.upay + ':', b: true, c: '#c81e1e' }, { t: it.upay }],
            [{ t: it.bhakti }],
            [{ t: t.color + ':', b: true, c: '#2b8a3e' }, { t: it.lucky_colors }, { t: '|', c: '#94a3b8' }, { t: t.num + ':', b: true, c: '#2b8a3e' }, { t: nums }],
        ].map(segs => {
            const lay = layout(ctx, [segs], 966, s, { w: 600, lh: 1.38 });
            return { lay, h: Math.max(72, lay.height + 28) };
        });
        // Sabse bada font jo fit ho (46 → 22), phir bachi jagah 5 gap me barabar baanto (upar/neeche khaali na rahe)
        const avail = bottomLimit - top;
        let s = 46, body, rows, total;
        for (;;) {
            body = layout(ctx, [[{ t: it.body }]], 966, s, { w: 600, lh: 1.45 });
            rows = rowsOf(s - 2);
            total = body.height + 40 + rows.reduce((a, r) => a + r.h, 0);
            if (total + 3 * 10 <= avail || s <= 22) break;
            s -= 1;
        }
        const gap = Math.max(10, Math.min(34, (avail - total) / 5)); // 3 andar ke gap; baaki upar-neeche barabar
        let y = top + Math.max(0, (avail - total - gap * 3) / 2);
        const boxH = body.height + 40;
        ctx.fillStyle = 'rgba(255,253,243,0.92)'; rr(ctx, 30, y, 1020, boxH, 28); ctx.fill();
        ctx.strokeStyle = '#e3b23c'; ctx.lineWidth = 4; ctx.stroke();
        ctx.fillStyle = GOLD; ctx.beginPath(); ctx.moveTo(540, y + boxH - 11); ctx.lineTo(556, y + boxH); ctx.lineTo(540, y + boxH + 11); ctx.lineTo(524, y + boxH); ctx.closePath(); ctx.fill();
        drawLayout(ctx, body, 57, y + 20, '#1b1b33');
        y += boxH + gap;
        rows.forEach(r => {
            ctx.fillStyle = '#fff4cf'; rr(ctx, 30, y, 1020, r.h, 24); ctx.fill();
            ctx.strokeStyle = '#e3b23c'; ctx.lineWidth = 3; ctx.stroke();
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            drawLayout(ctx, r.lay, 57, y + (r.h - r.lay.height) / 2, '#1b1b33', 'left');
            y += r.h + gap;
        });

        // 📣 Follow pill
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.font = F(46, 800);
        const fw = ctx.measureText(t.follow).width + 110, fy = 1212;
        ctx.strokeStyle = NAVY; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(130, fy); ctx.lineTo(540 - fw / 2 - 14, fy); ctx.moveTo(540 + fw / 2 + 14, fy); ctx.lineTo(950, fy); ctx.stroke();
        ctx.fillStyle = NAVY; rr(ctx, 540 - fw / 2, fy - 44, fw, 88, 44); ctx.fill();
        ctx.strokeStyle = GOLD; ctx.lineWidth = 5; ctx.stroke();
        ctx.fillStyle = GOLD; ctx.fillText(t.follow, 540, fy + 2);

        // Lehar par: disclaimer + slide number
        ctx.fillStyle = 'rgba(255,255,255,0.72)';
        K.fitOneLine(ctx, t.note, 840, 19, 13, '500');
        ctx.fillText(t.note, 520, 1322);
        ctx.fillStyle = GOLD; ctx.font = F(26, 800); ctx.textAlign = 'right';
        ctx.fillText(localDigits(`${idx + 1}/12`, t), W - 34, 1322);
    }

    function setProg(pct, msg) {
        el('progressBox').classList.remove('hidden');
        el('progressBar').style.width = pct + '%';
        el('progressText').textContent = msg;
    }

    async function postJson(url, body) {
        const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, body: JSON.stringify(body) });
        const d = await r.json().catch(() => ({}));
        if (!r.ok || !d.ok) throw new Error(d.error || d.message || ('Server error ' + r.status));
        return d;
    }

    const loadImg = src => new Promise(res => { const i = new Image(); i.onload = () => res(i); i.onerror = () => res(null); i.src = src; });
    const loadArt = async () => {
        const keys = Object.keys(ART_SRC);
        const imgs = await Promise.all(keys.map(k => loadImg(ART_SRC[k])));
        return Object.fromEntries(keys.map((k, i) => [k, imgs[i]]));
    };
    window.__drawSlide = drawSlide; window.__loadArt = loadArt; // (test ke liye)

    /** Ek din: AI (alag content) → 12 slide → save (2 carousel schedule). prog(pct, msg) progress batata hai. */
    async function makeDay(date, language, brand, art, prog, showPreview) {
        prog(8, '✍️ AI alag rashifal likh raha hai… (~15 sec)');
        const ai = await postJson(GEN_URL, { date, language });

        prog(55, '🎨 12 slide ban rahi hain…');
        // 🖼 HD: pehle 2x (2160×2700) par banao, phir high-quality smoothing se 1080×1350 (Instagram ka poora size)
        const big = document.createElement('canvas'); big.width = W * SS; big.height = H * SS;
        const bctx = big.getContext('2d');
        const cv = document.createElement('canvas'); cv.width = W; cv.height = H;
        const ctx = cv.getContext('2d');
        const grid = el('previewGrid');
        if (showPreview) { grid.innerHTML = ''; grid.classList.remove('hidden'); }
        const slides = ai.slides.map((it, i) => {
            drawSlide(bctx, it, i, language, date, art, brand);
            ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(big, 0, 0, W, H);
            const url = cv.toDataURL('image/jpeg', 0.97);
            if (showPreview) {
                const img = document.createElement('img');
                img.src = url; img.className = 'w-full rounded border border-slate-200';
                grid.appendChild(img);
            }
            return url;
        });

        prog(80, '💾 Save + schedule ho raha hai…');
        await postJson(STORE_URL, { date, language, slides, caption_a: ai.caption_a, caption_b: ai.caption_b, hashtags: K.str(ai.hashtags), items: ai.slides });
    }

    const readForm = () => {
        const brand = el('brand').value.trim();
        try { localStorage.setItem('rashifalPost.brand', brand); } catch (e) {}
        return { date: el('date').value, language: el('language').value, brand };
    };
    const lock = on => { el('genBtn').disabled = on; el('weekBtn').disabled = on; };
    const addDays = (ymd, n) => { const d = new Date(ymd + 'T00:00:00'); d.setDate(d.getDate() + n); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
    const dmy = ymd => ymd.split('-').reverse().join('-');

    el('genBtn').addEventListener('click', async () => {
        const { date, language, brand } = readForm();
        if (!date) return alert('Tarikh chuno');
        if (date in EXISTING) {
            if (EXISTING[date]) return alert('Is din ka post Instagram par ja chuka hai — dobara nahi bana sakte.');
            if (!confirm('Is din ka post pehle se bana hai. Naya banakar purana badal dein?')) return;
        }
        lock(true);
        try {
            const [art] = await Promise.all([loadArt(), K.ensureFonts()]);
            await makeDay(date, language, brand, art, setProg, true);
            setProg(100, '✅ Ban gaya! Samay par apne aap Instagram par jaayega.');
            setTimeout(() => location.reload(), 1200);
        } catch (e) {
            setProg(0, '❌ ' + e.message);
            lock(false);
        }
    });

    // 📅 Agle 7 din: upar ki tarikh se 7 din, jo din pehle se bana hai wo skip; ek din fail ho to ek baar dobara, phir aage
    el('weekBtn').addEventListener('click', async () => {
        const { date, language, brand } = readForm();
        if (!date) return alert('Tarikh chuno');
        const days = Array.from({ length: 7 }, (_, i) => addDays(date, i));
        const todo = days.filter(d => !(d in EXISTING));
        if (!todo.length) return alert('In 7 dino ke post pehle se bane hain.');
        if (!confirm(`${todo.length} din ke post banenge (${dmy(todo[0])} se ${dmy(todo[todo.length - 1])}). ${days.length - todo.length ? (days.length - todo.length) + ' din pehle se bane hain — skip. ' : ''}Lagbhag ${todo.length * 1.5} minute lagenge — page band mat karna. Shuru karein?`)) return;

        lock(true);
        const done = [], failed = [];
        try {
            const [art] = await Promise.all([loadArt(), K.ensureFonts()]);
            for (const [n, d] of todo.entries()) {
                const prog = (pct, msg) => setProg(Math.round(((n + pct / 100) / todo.length) * 100), `📅 ${dmy(d)} (${n + 1}/${todo.length}) — ${msg}`);
                let ok = false;
                for (let attempt = 1; attempt <= 2 && !ok; attempt++) {
                    try { await makeDay(d, language, brand, art, prog, false); ok = true; }
                    catch (e) { if (attempt === 2) failed.push(`${dmy(d)}: ${e.message}`); }
                }
                if (ok) done.push(dmy(d));
            }
        } catch (e) {
            failed.push(e.message);
        }
        setProg(100, `✅ ${done.length} din ban gaye${failed.length ? ` • ❌ ${failed.length} fail: ${failed.join(' | ')}` : ''}`);
        if (!failed.length) setTimeout(() => location.reload(), 1500);
        else lock(false);
    });
})();
</script>
@endpush
