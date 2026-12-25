@extends('layouts.admin')
@section('title', '🎬 Long Rashifal — 1 rashi, poora din')

@section('content')
@php
    $pending = $videos->filter(fn ($v) => $v['card']?->yt_status === null && $v['story']->category >= now()->toDateString())->count();
    $tomorrow = now()->addDay()->toDateString();
@endphp
<div class="space-y-6">
    <div class="bg-gradient-to-r from-slate-900 via-red-900 to-amber-600 rounded-2xl p-6 text-white shadow-md">
        <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold tracking-wider mb-2">🎬 YouTube · 16:9 · 6–7 minute</span>
        <h1 class="text-2xl font-bold">Long Rashifal — roz 2 video, har video me 1 rashi</h1>
        <p class="text-amber-100 text-sm mt-1">Rashifal ki tarikh se 1 din pehle: pehla video 18:00, doosra 20:00. Har video ka hook, rang, design aur chitra alag. Rashi roz apne aap badalti hai (6 din me poori 12).</p>
    </div>

    <div class="rounded-xl border p-4 flex flex-wrap items-center gap-3 {{ $auto ? 'bg-emerald-50 border-emerald-300' : 'bg-red-50 border-red-300' }}">
        <label class="flex items-center gap-2 font-bold {{ $auto ? 'text-emerald-800' : 'text-red-800' }}">
            <input id="auto" type="checkbox" class="w-5 h-5 accent-emerald-600" @checked($auto)> ⏰ Apne aap YouTube par bhejo (18:00 aur 20:00)
        </label>
        <span class="text-sm {{ $auto ? 'text-emerald-700' : 'text-red-700' }}">
            {{ $auto ? 'ON — neeche save kiye video apne samay par jayenge.' : ($pending ? "OFF — {$pending} video taiyar hai par apne aap NAHI jayega." : 'OFF — video sirf save honge, apne aap nahi jayenge.') }}
        </span>
        @unless ($ytReady)<span class="text-sm font-semibold text-red-700">⚠ YouTube channel juda nahi hai — pehle Settings me connect karo.</span>@endunless
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-end gap-4">
            <label class="text-sm font-semibold">📅 Rashifal ki tarikh
                <select id="date" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($plan as $d => $r)
                        <option value="{{ $d }}" @selected($d === $next)>{{ \Illuminate\Support\Carbon::parse($d)->format('d M, D') }}{{ $d === $tomorrow ? ' (kal)' : '' }}{{ count(array_unique($done[$d] ?? [])) >= 2 ? ' ✅' : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">🌐 Bhasha
                <select id="language" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2"><option value="gujarati">ગુજરાતી</option><option value="hindi">हिंदी</option></select>
            </label>
            <label class="text-sm font-semibold">🎞 Quality
                <select id="quality" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2"><option value="1080">1080p Full HD</option><option value="720">720p (jaldi banta hai)</option></select>
            </label>
            <button id="bothBtn" class="bg-red-600 hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-xl shadow disabled:opacity-50">🚀 Dono video banao</button>
        </div>
        <p class="text-xs text-slate-500 mt-3">Bas button dabao — script, awaaz, video, save sab apne aap. Dono ban jaye to agla din aur agli 2 rashi khud aa jayegi. Banne tak ye page khula rakho.</p>
    </div>

    <div id="slots" class="grid lg:grid-cols-2 gap-5"></div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="font-bold mb-3">📼 Bane hue video</h2>
        @forelse ($videos as $v)
            @php $st = $v['card']?->yt_status; @endphp
            <div class="flex flex-wrap items-center gap-4 py-3 border-t border-slate-100">
                <img src="{{ asset('storage/' . $v['story']->parts->first()?->image_path) }}" class="w-40 rounded-lg border" alt="">
                <div class="flex-1 min-w-[220px] text-sm">
                    <div class="font-bold">{{ $names[$v['story']->language][$v['meta']['rashi'] ?? 0] ?? '' }} · {{ \Illuminate\Support\Carbon::parse($v['story']->category)->format('d M Y') }}</div>
                    <div class="text-slate-600">{{ $v['meta']['hook'] ?? '' }}</div>
                    <div class="mt-1">
                        @if ($st === 'posted') <span class="text-emerald-700 font-semibold">✅ YouTube par hai</span>
                        @elseif ($st === 'posting') <span class="text-blue-700 font-semibold">⏳ Upload ho raha hai</span>
                        @elseif ($st === 'failed') <span class="text-red-700 font-semibold">❌ {{ $v['card']->yt_error }}</span>
                        @elseif (! $v['url']) <span class="text-red-700 font-semibold">⚠ Video file nahi mili — dobara banao</span>
                        @else <span class="{{ $auto ? 'text-amber-700' : 'text-red-700' }} font-semibold">{{ $auto ? '🕕 Jayega' : '⏸ Auto OFF hai · samay' }}: {{ $v['at']->format('d M, h:i A') }}</span>
                            @if ($v['card']?->yt_error) <span class="block text-red-700">⚠ {{ $v['card']->yt_error }}{{ $auto ? ' Har ghante apne aap dobara try hoga.' : '' }}</span> @endif
                        @endif
                        <span class="text-slate-400">· {{ gmdate('i:s', $v['meta']['seconds'] ?? 0) }} min</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-sm">
                    @if ($v['url'])
                        <a href="{{ $v['url'] }}" target="_blank" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">▶ Dekho</a>
                        <a href="{{ $v['url'] }}" download="long-rashifal-{{ $v['story']->category }}-{{ $v['meta']['slot'] ?? 1 }}.mp4" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">⬇ Download</a>
                    @endif
                    @if ($v['url'] && ! in_array($st, ['posted', 'posting'], true))
                        <form method="POST" action="{{ route('admin.rashifal.long.upload', $v['story']) }}" onsubmit="return confirm('Ye video abhi YouTube par public bhejna hai?') && (this.querySelector('button').disabled = true, true)">@csrf
                            <button class="px-3 py-2 rounded-lg bg-red-600 text-white font-bold">{{ $st === 'failed' ? '🔁 Dobara bhejo' : '⬆ Abhi upload' }}</button></form>
                    @endif
                    @if ($st !== 'posting')
                        <form method="POST" action="{{ route('admin.rashifal.long.destroy', $v['story']) }}" onsubmit="return confirm('Yahan se ye video hatana hai? (YouTube par gaya video wahin rahega)')">@csrf @method('DELETE')
                            <button class="px-3 py-2 rounded-lg border border-red-200 text-red-700">🗑</button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Abhi koi video nahi bana.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials._canvas_kit')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_encoder')
@include('admin.partials._reel_deities')
@include('admin.rashifal._mascots')
@include('admin.rashifal._week_video_engine')
@include('admin.rashi_yog._engine')
@include('admin.khaas_din._engine')
@include('admin.varshphal._kundli_engine')
@include('admin.varshphal._series_engine')
@include('admin.rashifal._long_engine')
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const URLS = { script: @json(route('admin.rashifal.long.script')), voice: @json(route('admin.rashifal.long.voice')), chunk: @json(route('admin.rashifal.long.chunk')), save: @json(route('admin.rashifal.long.save')), auto: @json(route('admin.rashifal.long.auto')), storage: @json(asset('storage')) + '/' };
    const NAMES = @json($names, JSON_UNESCAPED_UNICODE), PLAN = @json($plan), DONE = @json((object) $done), MAX_UPLOAD = @json($maxUpload), FPS = 25, TIMES = ['18:00', '20:00'];
    const LR = window.LongRashifal, RE = window.ReelEncoder, K = window.CanvasKit, $ = id => document.getElementById(id), esc = K.esc;
    const START = { gujarati: 'શરૂઆત', hindi: 'शुरुआत' }, END = { gujarati: 'આશીર્વાદ', hindi: 'आशीर्वाद' };
    const slots = []; let playing = null;

    async function post(url, body, json = true) {
        const r = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json', ...(json ? { 'Content-Type': 'application/json' } : {}) }, body: json ? JSON.stringify(body) : body });
        const d = await r.json().catch(() => null);
        if (r.status === 413) throw new Error('Server itni badi file nahi leta — upload limit badhao.');
        if (!d) throw new Error(`Server se sahi jawab nahi aaya (${r.status}).`);
        if (!r.ok || d.ok === false) throw new Error(K.saveError(d));
        return d;
    }

    const wait = ms => new Promise(r => setTimeout(r, ms));
    /** AI kabhi adhoora jawab deta hai / net atakta hai — bina button dabaye wahi kaam dobara. */
    async function again(S, times, job) {
        for (let go = 1; ; go++) {
            try { return await job(); } catch (e) { if (go >= times) throw e; say(S, `🔁 Dobara koshish ${go + 1}/${times}…`); await wait(go * 2000); }
        }
    }

    // ---------- ek video ka dabba ----------
    function makeSlot(i) {
        const el = document.createElement('div'); el.className = 'bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3';
        el.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">Video ${i + 1} <span data-when class="text-xs font-normal text-slate-500"></span></h2>
                <select data-rashi class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold"></select>
            </div>
            <canvas data-canvas width="1280" height="720" class="w-full rounded-lg bg-slate-900" style="aspect-ratio:16/9"></canvas>
            <div data-status class="text-sm font-semibold text-indigo-700 min-h-[20px]"></div>
            <div class="h-2 rounded bg-slate-100 overflow-hidden"><div data-bar class="h-full bg-red-600" style="width:0"></div></div>
            <details class="space-y-3"><summary class="cursor-pointer text-sm text-slate-500">⚙ Khud badalna ho to (zaroori nahi)</summary>
            <div class="flex flex-wrap gap-2 text-sm mt-3">
                <button data-act="script" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-bold disabled:opacity-40">✨ Script</button>
                <button data-act="voice" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-bold disabled:opacity-40">🎙 Awaaz</button>
                <button data-act="play" class="px-3 py-2 rounded-lg border border-slate-300 font-bold disabled:opacity-40">▶ Preview</button>
                <button data-act="thumb" class="px-3 py-2 rounded-lg border border-slate-300 disabled:opacity-40">🖼 Thumbnail</button>
                <button data-act="make" class="px-3 py-2 rounded-lg bg-red-600 text-white font-bold disabled:opacity-40">🎬 Video banao + save</button>
            </div>
            <div data-hook class="hidden space-y-2 rounded-lg bg-amber-50 border border-amber-200 p-3"></div>
            <details data-more class="hidden"><summary class="cursor-pointer text-sm font-semibold">✏ Baaki script aur caption (badal sakte ho)</summary><div data-body class="space-y-3 mt-3 max-h-[480px] overflow-y-auto"></div></details></details>`;
        $('slots').appendChild(el);
        const q = n => el.querySelector(`[data-${n}]`), S = { i, el, q, it: null, voices: [], busy: false, saved: false };
        q('rashi').addEventListener('change', () => reset(S));
        el.addEventListener('click', e => {
            const act = e.target.closest('[data-act]')?.dataset.act; if (!act) return;
            if (act === 'play') return play(S); if (act === 'thumb') return drawThumb(S);
            run(S, { script: makeScript, voice: makeVoice, make: makeVideo }[act]).catch(() => {});
        });
        return S;
    }
    const say = (S, m, p = null, bad = false) => { S.q('status').textContent = m; S.q('status').className = 'text-sm font-semibold min-h-[20px] ' + (bad ? 'text-red-600' : 'text-indigo-700'); if (p !== null) S.q('bar').style.width = p + '%'; };
    const isBusy = () => slots.some(s => s.busy);
    function buttons() {
        const any = isBusy();
        slots.forEach(S => { S.el.querySelectorAll('[data-act]').forEach(b => { b.disabled = any || (!S.it && ['voice', 'play', 'thumb'].includes(b.dataset.act)); }); S.q('rashi').disabled = any; S.el.querySelectorAll('textarea,[data-edit]').forEach(b => { b.disabled = S.busy; }); });
        ['bothBtn', 'date', 'language', 'quality'].forEach(i => { $(i).disabled = any; });
    }
    async function run(S, fn) {
        if (isBusy()) return; stop(); S.busy = true; buttons();
        try { await fn(S); } catch (e) { say(S, '❌ ' + e.message, null, true); throw e; } finally { S.busy = false; buttons(); }
    }
    const key = S => `longRashifal:${$('date').value}:${$('language').value}:${S.i + 1}:${S.q('rashi').value}`;
    /** Script + awaaz ke raste yaad rakho — page band ho jaye to kaam dobara na ho. */
    const keep = S => { try { localStorage.setItem(key(S), JSON.stringify({ it: S.it, caption: S.caption, voices: S.voices.map(v => v && { ...v, env: undefined }) })); } catch (e) {} };

    function reset(S) {
        stop(); S.it = null; S.voices = []; S.caption = ''; S.saved = false; S.q('hook').classList.add('hidden'); S.q('more').classList.add('hidden'); say(S, '', 0);
        const c = S.q('canvas'); c.getContext('2d').clearRect(0, 0, c.width, c.height);
        try { const d = JSON.parse(localStorage.getItem(key(S)) || 'null'); if (d?.it) { S.it = d.it; S.voices = d.voices || []; S.caption = d.caption; showScript(S); drawThumb(S); say(S, '📄 Pehle ki script mil gayi.'); } } catch (e) {}
        buttons();
    }
    function refresh() {
        const date = $('date').value, lang = $('language').value, prev = new Date(date + 'T00:00:00'); prev.setDate(prev.getDate() - 1);
        slots.forEach((S, i) => {
            S.q('rashi').innerHTML = NAMES[lang].map((n, k) => `<option value="${k}" ${k === PLAN[date][i] ? 'selected' : ''}>${esc(n)}</option>`).join('');
            S.q('when').textContent = `YouTube: ${prev.getDate()}/${prev.getMonth() + 1} ko ${TIMES[i]}`; reset(S);
            if ((DONE[date] || []).includes(i + 1)) { S.saved = true; say(S, '✅ Is din ka ye video ban chuka hai.', 100); }
        });
    }

    // ---------- 1. script ----------
    async function makeScript(S) {
        const body = { date: $('date').value, rashi: +S.q('rashi').value, language: $('language').value, slot: S.i + 1 }, msg = ['Grah + din + career + paisa likh raha hu…', 'Prem + sehat + upay likh raha hu…', '🎣 Hook likh raha hu (sabse zaroori)…'];
        let d = null, draft; S.it = null; S.voices = []; S.saved = false;
        for (let step = 1; step <= 3; step++) { say(S, `✨ ${step}/3 ${msg[step - 1]}`, step * 25); d = await again(S, 3, () => post(URLS.script, { ...body, step, ...(draft ? { draft } : {}) })); draft = d.script; }
        S.it = { rashi: body.rashi, date: body.date, lang: body.language, n: d.serial, facts: d.facts, script: d.script };
        S.caption = caption(S.it); showScript(S); keep(S); await drawThumb(S); say(S, '✅ Script taiyar — hook padh lo, phir Awaaz ya seedha Video banao.', 100);
    }
    const tags = it => it.lang === 'hindi' ? '#राशिफल #आजकाराशिफल #Rashifal #Horoscope' : '#રાશિફળ #આજનુંરાશિફળ #Rashifal #Horoscope';
    function caption(it) {
        const g = it.lang !== 'hindi', nm = LR.nameOf(it), d = LR.dateLabel(it, false), f = it.facts, s = it.script, c = r => `${LR.clock12(r.from)} – ${LR.clock12(r.to)}`;
        const head = `${nm} ${g ? 'રાશિ' : 'राशि'} ${d}: `; let t = s.title; while (t && (head + t).length > 90) t = t.includes(' ') ? t.slice(0, t.lastIndexOf(' ')) : '';
        return [head + t, '', s.sections[0].beats.map(b => b.say).join(' '), '',
            g ? `🔯 ${nm} રાશિનું ${d}નું સંપૂર્ણ રાશિફળ: નોકરી, ધંધો, પૈસા, પ્રેમ, પરિવાર, આરોગ્ય અને સરળ ઉપાય.` : `🔯 ${nm} राशि का ${d} का पूरा राशिफल: नौकरी, व्यापार, पैसा, प्रेम, परिवार, सेहत और आसान उपाय.`, '',
            g ? `🎨 શુભ રંગ: ${s.lucky.color}\n🔢 શુભ અંક: ${s.lucky.number}\n✅ શુભ સમય: ${c(f.shubh)}\n⛔ રાહુ કાળ: ${c(f.rahu)} (અમદાવાદ)` : `🎨 शुभ रंग: ${s.lucky.color}\n🔢 शुभ अंक: ${s.lucky.number}\n✅ शुभ समय: ${c(f.shubh)}\n⛔ राहु काल: ${c(f.rahu)} (अहमदाबाद)`, '',
            '[CHAPTERS]', '', g ? 'આ રાશિફળ ચંદ્ર રાશિ અને જ્યોતિષીય માન્યતા પર આધારિત છે.' : 'यह राशिफल चंद्र राशि और ज्योतिषीय मान्यता पर आधारित है.', '', tags(it)].join('\n');
    }
    const label = (it, k) => LR.L[it.lang].sec[k] || (k === 'hook' ? START : END)[it.lang];
    function showScript(S) {
        const it = S.it, row = (s, i) => s.beats.map((b, j) => `<div class="grid gap-1"><input data-edit data-s="${i}" data-b="${j}" data-f="show" value="${esc(b.show)}" maxlength="90" class="w-full rounded border border-slate-300 px-2 py-1 text-sm font-bold"><textarea data-edit data-s="${i}" data-b="${j}" data-f="say" rows="2" maxlength="1200" class="w-full rounded border border-slate-300 px-2 py-1 text-sm">${esc(b.say)}</textarea></div>`).join('');
        S.q('hook').innerHTML = `<div class="text-sm font-bold text-amber-900">🎣 Hook — pehle 15 second</div>${row(it.script.sections[0], 0)}<label class="block text-xs font-semibold text-amber-900">Thumbnail ka text<input data-edit data-t="hook" value="${esc(it.script.hook)}" maxlength="50" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-sm font-bold"></label>`;
        S.q('body').innerHTML = it.script.sections.map((s, i) => i ? `<div class="space-y-2"><div class="text-sm font-bold text-slate-700">${esc(label(it, s.key))}</div>${row(s, i)}</div>` : '').join('') + `<label class="block text-sm font-bold">YouTube caption (pehli line = title)<textarea data-edit data-t="caption" rows="12" maxlength="4500" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-sm font-normal">${esc(S.caption)}</textarea></label>`;
        S.q('hook').classList.remove('hidden'); S.q('more').classList.remove('hidden');
        S.el.querySelectorAll('[data-edit]').forEach(x => x.addEventListener('change', () => {
            const v = x.value.trim();
            if (x.dataset.t === 'caption') S.caption = v; else if (!v) { x.value = x.dataset.t ? it.script.hook : it.script.sections[x.dataset.s].beats[x.dataset.b][x.dataset.f]; return; }
            else if (x.dataset.t === 'hook') { it.script.hook = v; drawThumb(S); }
            else it.script.sections[x.dataset.s].beats[x.dataset.b][x.dataset.f] = v;
            it.script = { ...it.script }; S.saved = false; keep(S);          // naya object = chitron ki yojana dobara
        }));
    }

    // ---------- 2. awaaz ----------
    const textOf = s => s.beats.map(b => b.say).join('|');
    async function makeVoice(S) {
        const ss = S.it.script.sections;
        // Ek video = ek awaaz. Koi hissa Gemini ka nahi bana (limit) to poora video Edge se.
        let edge = S.voices.some(v => v && v.engine && v.engine !== 'gemini');
        for (let i = 0; i < ss.length; i++) {
            let v = S.voices[i];
            if (!v || v.text !== textOf(ss[i]) || !v.engine || (edge && v.engine !== 'edge')) {
                say(S, `🎙 Awaaz ${i + 1}/${ss.length} — ${label(S.it, ss[i].key)}`, Math.round(100 * i / ss.length)); S.voices[i] = null;
                const d = await again(S, 2, () => RE.turn('voice', () => post(URLS.voice, { language: S.it.lang, beats: ss[i].beats.map(b => b.say), edge })).then(d => { if (edge && d.engine !== 'edge') throw new Error('Edge ki awaaz abhi nahi ban rahi — thodi der baad dobara dabao.'); return d; }));
                v = { path: d.path, seconds: d.seconds, duration: d.duration, beats: d.beats, engine: d.engine, text: textOf(ss[i]) }; S.voices[i] = v; S.saved = false; keep(S);
                if (!edge && d.engine !== 'gemini') { edge = true; i = -1; continue; }   // pehle ke hisse bhi Edge me dobara
            }
            if (!v.env) { v.url = URLS.storage + v.path; v.env = await LR.envelope(v.url); if (!v.env) { S.voices[i] = null; i--; if ((S.miss = (S.miss || 0) + 1) > 3) { S.miss = 0; throw new Error('Awaaz ki file nahi khuli — dobara Awaaz dabao.'); } } }
        }
        S.voices.length = ss.length; S.miss = 0; const T = LR.timeline(S.it, S.voices); say(S, `✅ Awaaz taiyar — ${Math.floor(T.total / 60)}:${String(Math.round(T.total % 60)).padStart(2, '0')} minute`, 100);
    }
    const voiced = S => S.voices.length === S.it.script.sections.length && S.voices.every((v, i) => v?.env && v.text === textOf(S.it.script.sections[i]));

    // ---------- 3. preview / thumbnail ----------
    function stop() { const p = playing; playing = null; p && p.stop(); }
    async function drawThumb(S) { if (!S.it) return; stop(); await LR.load(); LR.thumb(S.q('canvas'), S.it); }
    async function play(S) {
        if (playing) return stop(); await LR.load(); const ok = voiced(S), tl = LR.timeline(S.it, ok ? S.voices : null), c = S.q('canvas'), btn = S.el.querySelector('[data-act=play]'); c.width = 1280; c.height = 720;
        btn.textContent = '⏹ Rok do'; if (!ok) say(S, 'Bina awaaz ka preview (samay andaaze se).');
        playing = RE.play({ canvas: c, total: tl.total, designWidth: LR.W, draw: (x, t) => LR.frame(x, S.it, tl, t), sounds: ok ? tl.secs.map(s => ({ url: s.url, at: s.start + .25 })) : [], onEnd: () => { btn.textContent = '▶ Preview'; playing = null; } });
    }

    // ---------- 4. video + save ----------
    const uuid = () => window.crypto?.randomUUID?.() || 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, () => Math.floor(Math.random() * 16).toString(16));   // randomUUID sirf https par
    /** 4 MB ke tukde; net atke to wahi tukda 4 baar tak dobara. */
    async function sendChunks(S, blob) {
        const id = uuid(), step = Math.max(256 * 1024, Math.floor(Math.min(4 * 1048576, MAX_UPLOAD ? MAX_UPLOAD * .7 : Infinity))), mb = n => Math.round(n / 1048576);
        for (let at = 0; at < blob.size; at += step) {
            for (let go = 1; ; go++) {
                say(S, `⬆ Server par bhej raha hu ${mb(at)} / ${mb(blob.size)} MB` + (go > 1 ? ` (koshish ${go})` : ''), Math.round(100 * at / blob.size));
                const f = new FormData(); f.append('upload_id', id); f.append('offset', at); f.append('chunk', blob.slice(at, at + step), 'part.bin');
                try { await post(URLS.chunk, f, false); break; } catch (e) { if (go >= 4) throw e; await wait(go * 2000); }
            }
        }
        return id;
    }
    async function makeVideo(S) {
        if (!S.it) await makeScript(S);
        await makeVoice(S); await LR.load();
        const it = S.it, tl = LR.timeline(it, S.voices), hd = $('quality').value === '1080', w = hd ? 1920 : 1280, h = hd ? 1080 : 720;
        const t0 = performance.now(), blob = await RE.encode({ total: tl.total, fps: FPS, width: w, height: h, designWidth: LR.W, bitrate: hd ? 2_600_000 : 1_500_000, draw: (x, t) => LR.frame(x, it, tl, t) },
            p => { const left = p > 3 ? (performance.now() - t0) / 1000 * (100 - p) / p : 0; say(S, `🎬 Video ban raha hai ${p}%` + (left ? ` · ${left > 90 ? Math.ceil(left / 60) + ' minute' : Math.ceil(left) + ' second'} baaki` : ''), p); });
        const id = await sendChunks(S, blob);
        say(S, '🎵 Awaaz + music jod raha hu…', 100);
        const c = document.createElement('canvas'); LR.thumb(c, it);
        const f = new FormData(), add = (k, v) => f.append(k, v); add('date', it.date); add('rashi', it.rashi); add('slot', S.i + 1); add('language', it.lang); add('caption', S.caption);
        add('text', it.script.sections.flatMap(s => s.beats.map(b => b.say)).join('\n')); add('thumbnail', c.toDataURL('image/jpeg', .9)); add('head', ''); add('hook', it.script.sections[0].beats[0].say.slice(0, 290));
        add('sections', JSON.stringify(it.script.sections.map((s, i) => ({ label: label(it, s.key), duration: S.voices[i].duration, path: S.voices[i].path })))); add('upload_id', id); add('size', blob.size);
        const d = await RE.turn('save', () => post(URLS.save, f, false)); S.saved = true;
        S.q('status').innerHTML = `✅ Save ho gaya — <a class="underline" target="_blank" href="${esc(d.video_url)}">video dekho</a>`; S.q('bar').style.width = '100%';
    }

    $('bothBtn').addEventListener('click', async () => { for (const S of slots) { if (S.saved) continue; try { await run(S, s => again(s, 2, () => makeVideo(s))); } catch (e) {} } if (slots.every(s => s.saved)) location.reload(); });
    $('date').addEventListener('change', refresh); $('language').addEventListener('change', refresh);
    $('auto').addEventListener('change', async e => { const on = e.target.checked; if (on && !confirm('Auto ON karne par save kiye video apne samay par YouTube par public chale jayenge. ON karu?')) { e.target.checked = false; return; } try { await post(URLS.auto, { on }); if (isBusy()) return; location.reload(); } catch (x) { e.target.checked = !on; alert(x.message); } });
    window.addEventListener('beforeunload', e => { if (isBusy()) { e.preventDefault(); e.returnValue = ''; } });

    slots.push(makeSlot(0), makeSlot(1)); refresh();
})();
</script>
@endpush
