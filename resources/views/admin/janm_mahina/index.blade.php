@extends('layouts.admin')
@section('title', '🎂 Janm Mahina Swabhav Studio')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-fuchsia-600 via-purple-600 to-indigo-600 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🔥 Shares Booster</span>
                <h1 class="text-2xl font-bold">Janm Mahina se Swabhav</h1>
                <p class="text-purple-100 text-sm mt-1">"December me janme log kaise hote hain" — har mahine ka ek card. Log khud ko pehchaan kar dosto ko bhejte hain.</p>
            </div>
            <button id="saveBtn" disabled class="bg-white text-purple-800 font-bold px-5 py-2.5 rounded-xl shadow hover:bg-purple-50 disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center gap-2">
                <span>💾</span> Save All Cards
            </button>
        </div>
    </div>

    {{-- Controls --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide">📅 Mahine chuno</label>
                <div class="flex gap-2 text-xs">
                    <button type="button" id="pickAll" class="px-2.5 py-1 rounded-lg border border-purple-300 text-purple-700 hover:bg-purple-50 font-semibold">Saare 12</button>
                    <button type="button" id="pickNow" class="px-2.5 py-1 rounded-lg border border-purple-300 text-purple-700 hover:bg-purple-50 font-semibold">Is mahine + agle 2</button>
                    <button type="button" id="pickNone" class="px-2.5 py-1 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 font-semibold">Clear</button>
                </div>
            </div>
            <div id="monthGrid" class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-12 gap-2"></div>
            <p class="text-[11px] text-slate-400 mt-1">Tip: jis mahine me hain, uska card pehle post karo — "December me janme log" December me sabse zyada chalta hai.</p>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🌐 Language</label>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none font-medium">
                    <option value="gujarati" selected>ગુજરાતી (Gujarati)</option>
                    <option value="hindi">हिंदी (Hindi)</option>
                    <option value="hinglish">Hinglish</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">🏷 Page / Brand Name</label>
                <input id="brand" type="text" maxlength="30" placeholder="e.g. QuoteNest"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none font-medium">
            </div>
            <div class="flex items-end">
                <button id="genBtn" class="w-full bg-gradient-to-r from-fuchsia-500 to-indigo-600 hover:from-fuchsia-600 hover:to-indigo-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">
                    <span id="genText">Generate Cards</span>
                </button>
            </div>
        </div>

        <div id="progressBox" class="hidden pt-2">
            <div class="text-xs font-semibold text-slate-600 mb-1"><span id="progressText">AI likh raha hai… (20–60 sec)</span></div>
            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div id="progressBar" class="bg-gradient-to-r from-fuchsia-500 to-indigo-600 h-2 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <div id="emptyState" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">🎂</span>
        <p class="font-bold text-slate-600">Abhi koi card nahi bana</p>
        <p class="text-xs mt-1">Mahine chuno aur "Generate Cards" dabao — har card ke neeche ✏️ Edit se text sudhaar sakte ho.</p>
    </div>

    <div id="previewGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>

    {{-- Saved --}}
    <div class="mt-10 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <form id="bulkForm" method="POST" action="{{ route('admin.stories.bulk_destroy') }}">
            @csrf
            <div class="flex items-center justify-between gap-4 mb-4 flex-wrap pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <span>💾</span> Saved Collections ({{ $collections->count() }})
                </h3>
                @if ($collections->isNotEmpty())
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" id="selectAll" class="rounded border-slate-300 accent-purple-600 w-4 h-4 cursor-pointer">
                            <span>Select All</span>
                        </label>
                        <button type="button" id="bulkDeleteBtn" disabled
                                class="text-xs font-bold text-white bg-red-600 hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed px-3.5 py-1.5 rounded-lg shadow-sm transition flex items-center gap-1.5">
                            <span>🗑</span> Delete Selected (<span id="selectedCount">0</span>)
                        </button>
                    </div>
                @endif
            </div>

            @forelse ($collections as $c)
                <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 mb-2.5 hover:border-purple-400 hover:bg-purple-50/20 transition gap-3">
                    <input type="checkbox" name="ids[]" value="{{ $c->id }}" class="bulk-item rounded border-slate-300 accent-purple-600 w-4 h-4 cursor-pointer">
                    <a href="{{ route('admin.janm_mahina.show', $c) }}" class="flex-1 flex items-center justify-between gap-3 group">
                        <div>
                            <span class="font-bold text-slate-800 group-hover:text-purple-700 transition">🎂 {{ $c->title }}</span>
                            <span class="text-xs text-slate-500 ml-2">({{ ucfirst($c->language ?? 'gujarati') }})</span>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-purple-100 text-purple-800 rounded-full">
                            {{ ucfirst($c->status) }}
                        </span>
                    </a>
                    <button type="button" onclick="if(confirm('Kya aap sach me ye collection delete karna chahte hain?')) document.getElementById('single-del-{{ $c->id }}').submit();" class="text-xs font-semibold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                        <span>🗑</span> Delete
                    </button>
                </div>
            @empty
                <p class="text-sm text-slate-500 text-center py-4">Abhi koi collection save nahi hai — upar se naya banayein! 🎂</p>
            @endforelse
        </form>

        @foreach ($collections as $c)
            <form id="single-del-{{ $c->id }}" method="POST" action="{{ route('admin.janm_mahina.destroy', $c) }}" class="hidden">
                @csrf @method('DELETE')
            </form>
        @endforeach
    </div>
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
<script>
(function() {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route('admin.janm_mahina.generate'));
    const SAVE_URL = @json(route('admin.janm_mahina.save'));

    const K = window.CanvasKit;
    const W = 1080, H = 1920;
    let items = [];
    let itemsLang = 'gujarati';
    const el = id => document.getElementById(id);

    // Har mahine ka apna look: [upar ka rang, neeche ka rang, accent, emoji]
    const MONTH_STYLE = {
        1:  ['#0c1e4a', '#2563eb', '#93c5fd', '❄️'],
        2:  ['#4c0519', '#e11d48', '#fda4af', '💝'],
        3:  ['#3b0764', '#c026d3', '#f0abfc', '🌸'],
        4:  ['#14532d', '#16a34a', '#bbf7d0', '🌼'],
        5:  ['#7c2d12', '#f97316', '#fed7aa', '☀️'],
        6:  ['#134e4a', '#0d9488', '#99f6e4', '🌧️'],
        7:  ['#082f49', '#0284c7', '#bae6fd', '🌊'],
        8:  ['#1a2e05', '#65a30d', '#d9f99d', '🦋'],
        9:  ['#451a03', '#b45309', '#fde68a', '🍂'],
        10: ['#450a0a', '#dc2626', '#fecaca', '🪔'],
        11: ['#1e1b4b', '#4f46e5', '#c7d2fe', '🌙'],
        12: ['#3f0d12', '#9f1239', '#fde047', '🎄'],
    };

    const MONTH_NAMES = {
        gujarati: ['જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઓગસ્ટ', 'સપ્ટેમ્બર', 'ઓક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'],
        hindi:    ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
        hinglish: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    };

    const I18N = {
        gujarati: { badge: '🎂 જન્મ મહિના પ્રમાણે સ્વભાવ', love: '❤️ પ્રેમમાં:', career: '💼 કામમાં:',
                    color: 'લકી રંગ', number: 'લકી અંક', day: 'લકી દિવસ', ask: 'તમારો જન્મ કયા મહિને થયો? 👇',
                    note: '* માત્ર મનોરંજન માટે', digits: '૦૧૨૩૪૫૬૭૮૯', brand: 'QuoteNest' },
        hindi:    { badge: '🎂 जन्म महीने के अनुसार स्वभाव', love: '❤️ प्यार में:', career: '💼 काम में:',
                    color: 'लकी रंग', number: 'लकी अंक', day: 'लकी दिन', ask: 'आपका जन्म किस महीने हुआ? 👇',
                    note: '* केवल मनोरंजन के लिए', digits: '०१२३४५६७८९', brand: 'QuoteNest' },
        hinglish: { badge: '🎂 Janm Mahine se Swabhav', love: '❤️ Pyaar mein:', career: '💼 Kaam mein:',
                    color: 'Lucky Rang', number: 'Lucky Ank', day: 'Lucky Din', ask: 'Aapka janm kis mahine hua? 👇',
                    note: '* Sirf manoranjan ke liye', digits: '0123456789', brand: 'QuoteNest' },
    };
    const tr = () => I18N[itemsLang] || I18N.gujarati;
    const num = n => String(n).replace(/\d/g, d => tr().digits[d]);
    const brandName = () => el('brand').value.trim() || tr().brand;
    const list = v => (Array.isArray(v) ? v : String(v ?? '').split('\n')).map(K.str).map(s => s.trim()).filter(Boolean);
    const monthOf = item => Math.min(12, Math.max(1, parseInt(item.month, 10) || 1));
    const monthName = item => K.str(item.month_name).trim() || (MONTH_NAMES[itemsLang] || MONTH_NAMES.gujarati)[monthOf(item) - 1];

    // ---------- Month picker ----------
    const nowMonth = new Date().getMonth() + 1;
    el('monthGrid').innerHTML = MONTH_NAMES.hinglish.map((m, i) => {
        const n = i + 1;
        return `<label class="cursor-pointer">
            <input type="checkbox" class="mpick peer sr-only" value="${n}" ${n === nowMonth ? 'checked' : ''}>
            <span class="flex flex-col items-center gap-0.5 px-2 py-2 rounded-lg border text-xs font-semibold border-slate-300 text-slate-600 bg-white transition hover:border-purple-400 peer-checked:bg-purple-600 peer-checked:text-white peer-checked:border-purple-600">
                <span class="text-base">${MONTH_STYLE[n][3]}</span>${m.slice(0, 3)}
            </span></label>`;
    }).join('');
    const picks = () => [...document.querySelectorAll('.mpick')];
    const setPicks = fn => picks().forEach(c => { c.checked = fn(parseInt(c.value, 10)); });
    el('pickAll').addEventListener('click', () => setPicks(() => true));
    el('pickNone').addEventListener('click', () => setPicks(() => false));
    el('pickNow').addEventListener('click', () => setPicks(n => [0, 1, 2].some(k => ((nowMonth - 1 + k) % 12) + 1 === n)));

    // Brand naam yaad rakho (Salah studio wali hi key — sab studios me ek hi naam)
    try { el('brand').value = localStorage.getItem('salahBrand') || ''; } catch (e) {}
    el('brand').addEventListener('input', () => {
        try { localStorage.setItem('salahBrand', el('brand').value); } catch (e) {}
        if (items.length) renderAllPreviews();
    });

    el('genBtn').addEventListener('click', async () => {
        const months = picks().filter(c => c.checked).map(c => parseInt(c.value, 10));
        if (!months.length) { alert('Kam se kam ek mahina chuno.'); return; }

        const btn = el('genBtn');
        btn.disabled = true;
        el('genText').textContent = 'Generating…';
        el('progressBox').classList.remove('hidden');
        el('progressText').textContent = `AI ${months.length} mahine likh raha hai… (20–90 sec)`;
        el('progressBar').style.width = '40%';

        try {
            const r = await fetch(GEN_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({ months, language: el('language').value }),
            });
            const d = await r.json();
            if (!d.ok) throw new Error(K.saveError(d));

            items = Array.isArray(d.items) ? d.items : [];
            if (!items.length) throw new Error('AI ne koi card nahi diya — dobara try karo.');
            itemsLang = el('language').value;
            el('progressBar').style.width = '80%';
            await K.ensureFonts();
            renderAllPreviews();

            el('progressBar').style.width = '100%';
            el('saveBtn').disabled = false;
            setTimeout(() => el('progressBox').classList.add('hidden'), 500);
        } catch (e) {
            alert('Error: ' + e.message);
            el('progressBox').classList.add('hidden');
        } finally {
            btn.disabled = false;
            el('genText').textContent = 'Generate Cards';
        }
    });

    // ---------- Previews + edit ----------
    const FIELDS = [
        ['month_name', 'Mahina', 1], ['hook', 'Headline', 2], ['traits', 'Swabhav (har line ek, 5)', 6],
        ['love', 'Pyaar', 2], ['career', 'Kaam', 2],
        ['lucky_color', 'Lucky rang', 1], ['lucky_number', 'Lucky ank', 1], ['lucky_day', 'Lucky din', 1],
        ['caption', 'Caption', 3],
    ];

    function renderAllPreviews() {
        el('emptyState').classList.add('hidden');
        const grid = el('previewGrid');
        grid.classList.remove('hidden');
        grid.innerHTML = '';

        items.forEach((item, idx) => {
            const box = document.createElement('div');
            box.className = 'bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col';
            box.innerHTML = `
                <div class="p-3 bg-purple-50 border-b border-purple-100 flex items-center justify-between gap-2 text-xs font-bold text-purple-900">
                    <span class="truncate">${MONTH_STYLE[monthOf(item)][3]} ${K.esc(monthName(item))}</span>
                    <button type="button" class="remove shrink-0 text-red-600 hover:underline">✕</button>
                </div>
                <div class="p-3 canvas-slot"></div>
                <details class="border-t border-slate-100 text-xs">
                    <summary class="px-3 py-2 cursor-pointer font-semibold text-slate-600 hover:bg-slate-50">✏️ Edit text</summary>
                    <div class="p-3 space-y-2 fields"></div>
                </details>`;

            const canvas = document.createElement('canvas');
            canvas.width = W; canvas.height = H;
            canvas.className = 'w-full aspect-[9/16] rounded-lg';
            box.querySelector('.canvas-slot').appendChild(canvas);
            drawCard(canvas, item);

            const fields = box.querySelector('.fields');
            FIELDS.forEach(([key, label, rows]) => {
                const isList = key === 'traits';
                const wrap = document.createElement('label');
                wrap.className = 'block';
                wrap.innerHTML = `<span class="font-semibold text-slate-500">${label}</span>
                    <textarea rows="${rows}" class="mt-0.5 w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>`;
                const ta = wrap.querySelector('textarea');
                ta.value = isList ? list(item[key]).join('\n') : K.str(item[key]);
                ta.addEventListener('input', () => {
                    item[key] = isList ? list(ta.value) : ta.value;
                    drawCard(canvas, item);
                });
                fields.appendChild(wrap);
            });

            box.querySelector('.remove').addEventListener('click', () => {
                items.splice(idx, 1);
                el('saveBtn').disabled = !items.length;
                renderAllPreviews();
            });
            grid.appendChild(box);
        });
    }

    // ---------- Card drawing ----------
    function drawCard(c, item) {
        const ctx = c.getContext('2d');
        const L = tr();
        const [top, bottom, accent, emoji] = MONTH_STYLE[monthOf(item)];
        K.reset(ctx);

        // Background gradient + halka bada emoji watermark
        const g = ctx.createLinearGradient(0, 0, W, H);
        g.addColorStop(0, top);
        g.addColorStop(1, bottom);
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);
        ctx.save();
        ctx.globalAlpha = 0.12;
        ctx.font = '420px sans-serif';
        ctx.fillText(emoji, W - 150, 260);
        ctx.restore();

        // Badge
        ctx.font = K.font(38);
        const bw = Math.min(W - 120, ctx.measureText(L.badge).width + 80);
        ctx.fillStyle = 'rgba(255,255,255,0.18)';
        ctx.beginPath(); ctx.roundRect(W / 2 - bw / 2, 70, bw, 80, 40); ctx.fill();
        ctx.fillStyle = '#ffffff';
        K.fitOneLine(ctx, L.badge, bw - 50, 38, 26);
        ctx.fillText(L.badge, W / 2, 110);

        // Mahina — bada
        ctx.fillStyle = accent;
        K.fitOneLine(ctx, monthName(item), W - 160, 150, 80);
        ctx.fillText(monthName(item), W / 2, 265);

        // Headline
        ctx.fillStyle = '#ffffff';
        const hk = K.fit(ctx, K.str(item.hook), { maxW: W - 140, maxH: 150, size: 56, minSize: 36, lineHeight: 1.25 });
        K.drawLines(ctx, hk.lines, W / 2, 400, hk.lh);

        // Safed panel — swabhav + pyaar + kaam
        const px = 60, pw = W - 120, py = 500, ph = 1000;
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.25)';
        ctx.shadowBlur = 40;
        ctx.fillStyle = '#ffffff';
        ctx.beginPath(); ctx.roundRect(px, py, pw, ph, 44); ctx.fill();
        ctx.restore();

        const paras = [];
        list(item.traits).slice(0, 6).forEach(s => paras.push([{ t: '✦', b: true, c: bottom }, { t: s, b: false }]));
        if (K.str(item.love).trim()) paras.push([{ t: L.love, b: true, c: '#be123c' }, { t: K.str(item.love), b: false }]);
        if (K.str(item.career).trim()) paras.push([{ t: L.career, b: true, c: '#1d4ed8' }, { t: K.str(item.career), b: false }]);

        ctx.fillStyle = '#1e293b';
        const layout = K.fitRich(ctx, paras, pw - 100, ph - 90, 46, 24, { paraGap: 0.42, lineHeight: 1.36 });
        // Panel me vertically center
        K.drawRich(ctx, layout, px + 50, py + 45 + Math.max(0, (ph - 90 - layout.height) / 2));

        // Lucky chips
        const chips = [
            [L.color, K.str(item.lucky_color)],
            [L.number, num(K.str(item.lucky_number))],
            [L.day, K.str(item.lucky_day)],
        ];
        const cw = (W - 120 - 40) / 3, cy = 1540, ch = 150;
        chips.forEach(([label, value], i) => {
            const cx = 60 + i * (cw + 20);
            ctx.fillStyle = 'rgba(255,255,255,0.16)';
            ctx.beginPath(); ctx.roundRect(cx, cy, cw, ch, 28); ctx.fill();
            ctx.textAlign = 'center';
            ctx.fillStyle = accent;
            K.fitOneLine(ctx, label, cw - 30, 30, 20, '400');
            ctx.fillText(label, cx + cw / 2, cy + 45);
            ctx.fillStyle = '#ffffff';
            K.fitOneLine(ctx, value || '—', cw - 30, 46, 26);
            ctx.fillText(value || '—', cx + cw / 2, cy + 102);
        });

        // Sawaal + brand + disclaimer
        ctx.textAlign = 'center';
        ctx.fillStyle = '#ffffff';
        K.fitOneLine(ctx, L.ask, W - 160, 44, 28);
        ctx.fillText(L.ask, W / 2, 1755);
        ctx.fillStyle = 'rgba(255,255,255,0.75)';
        K.fitOneLine(ctx, '— ' + brandName() + ' —', W - 200, 32, 22, '400');
        ctx.fillText('— ' + brandName() + ' —', W / 2, 1830);
        ctx.fillStyle = 'rgba(255,255,255,0.5)';
        ctx.font = K.font(22, '400');
        ctx.fillText(L.note, W / 2, 1880);
    }

    /** Reel voiceover: headline + swabhav + pyaar + kaam. */
    function voiceText(item) {
        const L = tr();
        return [
            K.str(item.hook), ...list(item.traits),
            L.love.replace(/^\S+\s/, '') + ' ' + K.str(item.love),
            L.career.replace(/^\S+\s/, '') + ' ' + K.str(item.career),
        ].map(s => s.trim()).filter(Boolean).join('. ');
    }

    // ---------- Save ----------
    el('saveBtn').addEventListener('click', async () => {
        if (!items.length) return;
        const btn = el('saveBtn');
        btn.disabled = true;
        el('progressBox').classList.remove('hidden');
        el('progressText').textContent = 'Saving…';
        el('progressBar').style.width = '30%';
        await K.ensureFonts();

        const off = document.createElement('canvas'); off.width = W; off.height = H;
        const cardsToSave = items.map((item, idx) => {
            drawCard(off, item);
            return {
                order: idx + 1,
                text: voiceText(item),
                caption: K.str(item.caption),
                hashtags: K.str(item.hashtags),
                image: off.toDataURL('image/webp', 0.92),
            };
        });

        el('progressBar').style.width = '75%';

        try {
            const r = await fetch(SAVE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({ language: itemsLang, cards: cardsToSave }),
            });
            const d = await r.json();
            if (!d.ok) throw new Error(K.saveError(d));

            el('progressBar').style.width = '100%';
            setTimeout(() => window.location = d.redirect, 400);
        } catch (e) {
            alert('Save error: ' + e.message);
            btn.disabled = false;
            el('progressBox').classList.add('hidden');
        }
    });

    // ---------- Bulk Delete ----------
    const selectAll = el('selectAll');
    const bulkBtn = el('bulkDeleteBtn');
    const countSpan = el('selectedCount');
    const form = el('bulkForm');

    if (selectAll && form) {
        const updateBulkState = () => {
            const all = form.querySelectorAll('.bulk-item');
            const checked = form.querySelectorAll('.bulk-item:checked');
            if (countSpan) countSpan.textContent = checked.length;
            if (bulkBtn) bulkBtn.disabled = checked.length === 0;
            selectAll.checked = all.length > 0 && checked.length === all.length;
            selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
        };

        selectAll.addEventListener('change', () => {
            form.querySelectorAll('.bulk-item').forEach(cb => cb.checked = selectAll.checked);
            updateBulkState();
        });
        form.querySelectorAll('.bulk-item').forEach(cb => cb.addEventListener('change', updateBulkState));

        if (bulkBtn) {
            bulkBtn.addEventListener('click', () => {
                const count = form.querySelectorAll('.bulk-item:checked').length;
                if (count > 0 && confirm(`Kya aap sach me chuni hui ${count} collections delete karna chahte hain?`)) {
                    bulkBtn.disabled = true;
                    bulkBtn.textContent = '⏳ Deleting…';
                    form.submit();
                }
            });
        }
    }
})();
</script>
@endpush
@endsection
