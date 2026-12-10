@extends('layouts.admin')
@section('title', '🎨 Vector Video Studio')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-indigo-950 via-fuchsia-900 to-orange-500 rounded-2xl p-6 text-white shadow-md">
        <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🎨 Remotion · Poori vector animation</span>
        <h1 class="text-2xl font-bold">Vector Video Studio — bhakti reels, har frame code se bana</h1>
        <p class="text-orange-100 text-sm mt-1">
            Kirdaar (Hanuman ji, Ganesh ji, Shiv ji, Krishna ji, Mata Rani, Sai Baba) + mauka + shlok chuno → AI script (shlok pakka paath se) → ✏️ theek karo → 🎨 Video banao.
            Video background me banti hai (~5 min) — page band kar sakte ho, bani video collection me aa jaayegi aur auto-post hogi.
        </p>
    </div>

    {{-- Form --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <h2 class="font-bold">1️⃣ Kya banana hai</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <label class="text-sm">
                <span class="block text-slate-600 mb-1">Kirdaar</span>
                <select id="deity" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    @foreach ($deities as $k => $d)
                        <option value="{{ $k }}">{{ $d['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">
                <span class="block text-slate-600 mb-1">Mauka</span>
                <select id="occasion" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm"></select>
            </label>
            <label class="text-sm lg:col-span-1">
                <span class="block text-slate-600 mb-1">Shlok / Mantra <span class="text-[11px] text-slate-400">(pakka paath — AI nahi likhta)</span></span>
                <select id="verse" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm"></select>
            </label>
            <label class="text-sm">
                <span class="block text-slate-600 mb-1">Bhasha</span>
                <select id="language" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="hindi" selected>हिंदी (Hindi)</option>
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                </select>
            </label>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button id="genBtn" class="bg-fuchsia-700 hover:bg-fuchsia-800 text-white font-bold px-5 py-2.5 rounded-xl shadow">✨ Script banao</button>
            <span id="genStatus" class="text-sm font-semibold text-fuchsia-700"></span>
        </div>
    </div>

    {{-- Script editor --}}
    <div id="editor" class="hidden bg-white rounded-xl border-2 border-orange-300 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold">2️⃣ Script ✏️ <span class="text-xs font-normal text-slate-500">(jo chahe badlo — shlok pakka hai, nahi badlega)</span></h2>
            <span id="edLang" class="text-xs font-semibold px-2 py-1 rounded-full bg-orange-100 text-orange-800"></span>
        </div>

        <div class="grid lg:grid-cols-2 gap-5">
            <div class="space-y-3">
                <p class="text-xs font-bold text-slate-500 uppercase">🖼 Video me dikhega</p>
                <label class="block text-sm"><span class="text-slate-600">Title</span>
                    <input id="f_title" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <label class="block text-sm"><span class="text-slate-600">Subtitle (title ke neeche patti)</span>
                    <input id="f_subtitle" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                <div class="rounded-lg bg-rose-950 text-amber-100 text-center px-4 py-3">
                    <div id="p_label" class="text-amber-400 text-xs font-bold"></div>
                    <div id="p_l1" class="font-semibold"></div>
                    <div id="p_l2" class="font-semibold"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block text-sm"><span class="text-slate-600">Outro — pehli line</span>
                        <input id="f_outro_top" maxlength="30" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                    <label class="block text-sm"><span class="text-slate-600">Outro — mukhya line</span>
                        <input id="f_outro_main" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
                </div>
                <p class="text-sm text-slate-500">Aakhri jaikara: <b id="p_closing" class="text-orange-700"></b></p>
            </div>

            <div class="space-y-3">
                <p class="text-xs font-bold text-slate-500 uppercase">🎙 Awaaz me bolega</p>
                <label class="block text-sm"><span class="text-slate-600">1. Shuru (jaikara)</span>
                    <textarea id="f_say_intro" maxlength="120" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></label>
                <p class="text-sm text-slate-500">2. Shlok — upar wala doha/chaupai hi bola jaayega</p>
                <label class="block text-sm"><span class="text-slate-600">3. Aakhir me</span>
                    <textarea id="f_say_outro" maxlength="240" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></label>
                <label class="block text-sm"><span class="text-slate-600">📝 Post caption (pehli line)</span>
                    <input id="f_caption" maxlength="200" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
            <button id="renderBtn" class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-6 py-2.5 rounded-xl shadow">🎨 Video banao</button>
            <span id="renderStatus" class="text-sm font-semibold text-orange-700"></span>
        </div>
    </div>

    {{-- Jobs --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="font-bold">3️⃣ Ban rahi / bani videos</h2>
            <span class="text-xs text-slate-500">Render ke liye <b>3-autopost.bat</b> chalu hona chahiye (wahi background kaam chalata hai)</span>
        </div>
        <div id="jobs" class="space-y-3">
            <p id="noJobs" class="text-sm text-slate-500 {{ $jobs ? 'hidden' : '' }}">Abhi koi video nahi — upar se script banao.</p>
        </div>
    </div>

    {{-- Collections --}}
    @if ($collections->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold mb-3">📚 Collections</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach ($collections as $c)
                    <a href="{{ route('admin.vector_video.show', $c) }}" class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3 hover:bg-orange-50">
                        <span class="font-semibold">{{ $c->title }}</span>
                        <span class="text-sm text-slate-500">{{ $c->cards_count }} video →</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const CSRF = '{{ csrf_token() }}';
    const URLS = {
        generate: '{{ route('admin.vector_video.generate') }}',
        render: '{{ route('admin.vector_video.render') }}',
        status: '{{ route('admin.vector_video.status') }}',
        show: '{{ url('admin/vector-video') }}/',
        remove: '{{ route('admin.vector_video.job.remove', '__ID__') }}',
    };
    const $ = (id) => document.getElementById(id);
    const FIELDS = ['title', 'subtitle', 'outro_top', 'outro_main', 'say_intro', 'say_outro', 'caption'];
    let script = null;

    const post = async (url, body) => {
        const r = await fetch(url, {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json'},
            body: JSON.stringify(body),
        });
        const d = await r.json().catch(() => ({}));
        if (!r.ok || !d.ok) throw new Error(d.error || d.message || ('HTTP ' + r.status));
        return d;
    };

    // Kirdaar → uske mauke + shlok; mauka badla → uska sabse theek shlok
    const DEITIES = @json($deities);
    const fill = (sel, items) => {
        sel.innerHTML = '';
        Object.entries(items).forEach(([k, v]) => {
            const o = document.createElement('option');
            o.value = k;
            o.textContent = typeof v === 'string' ? v : v.label;
            if (v.verse) o.dataset.verse = v.verse;
            sel.appendChild(o);
        });
    };
    $('deity').addEventListener('change', () => {
        const d = DEITIES[$('deity').value];
        fill($('occasion'), d.occasions);
        fill($('verse'), d.verses);
        $('occasion').dispatchEvent(new Event('change'));
    });
    $('occasion').addEventListener('change', (e) => {
        const v = e.target.selectedOptions[0]?.dataset.verse;
        if (v) $('verse').value = v;
    });
    $('deity').dispatchEvent(new Event('change'));

    // ---------- 1. Script ----------
    $('genBtn').addEventListener('click', async () => {
        const btn = $('genBtn');
        btn.disabled = true;
        $('genStatus').textContent = '⏳ AI script likh raha hai…';
        try {
            const d = await post(URLS.generate, {
                deity: $('deity').value, occasion: $('occasion').value, verse: $('verse').value, language: $('language').value,
            });
            script = d.script;
            FIELDS.forEach((f) => { $('f_' + f).value = script[f] || ''; });
            $('p_label').textContent = script.verse_label;
            $('p_l1').textContent = script.lines[0];
            $('p_l2').textContent = script.lines[1];
            $('p_closing').textContent = script.closing;
            $('edLang').textContent = script.language === 'gujarati' ? 'ગુજરાતી' : 'हिंदी';
            $('editor').classList.remove('hidden');
            $('renderStatus').textContent = '';
            $('genStatus').textContent = '✅ Script taiyaar — neeche dekh lo';
            $('editor').scrollIntoView({behavior: 'smooth', block: 'start'});
        } catch (e) {
            $('genStatus').textContent = '⚠ ' + e.message;
        }
        btn.disabled = false;
    });

    // ---------- 2. Render ----------
    $('renderBtn').addEventListener('click', async () => {
        if (!script) return;
        const btn = $('renderBtn');
        btn.disabled = true;
        $('renderStatus').textContent = '⏳ Line me daal rahe hain…';
        try {
            const body = {deity: script.deity, occasion: script.occasion, verse: script.verse, language: script.language};
            FIELDS.forEach((f) => { body[f] = $('f_' + f).value.trim(); });
            const d = await post(URLS.render, body);
            $('renderStatus').textContent = '✅ Line me lag gayi — neeche progress dekho';
            addJob(d.job, {stage: 'queued', progress: 0, message: '⏳ Line me hai…', title: body.title + (body.subtitle ? ' · ' + body.subtitle.replace(/॥/g, '').trim() : ''), language: script.language, created: new Date().toISOString()}, true);
            poll();
        } catch (e) {
            $('renderStatus').textContent = '⚠ ' + e.message;
        }
        btn.disabled = false;
    });

    // ---------- 3. Jobs + progress ----------
    const ACTIVE = ['queued', 'voice', 'render', 'save'];
    const jobs = {};

    function addJob(id, s, top = false) {
        $('noJobs').classList.add('hidden');
        const el = document.createElement('div');
        el.className = 'rounded-lg border border-slate-200 p-3';
        el.id = 'job-' + id;
        top ? $('jobs').prepend(el) : $('jobs').appendChild(el);
        jobs[id] = s;
        paint(id, s);
    }

    function esc(t) {
        const d = document.createElement('div');
        d.textContent = t ?? '';
        return d.innerHTML;
    }

    function paint(id, s) {
        const el = $('job-' + id);
        if (!el) return;
        const done = s.stage === 'done', failed = s.stage === 'failed';
        const bar = failed ? 'bg-red-500' : (done ? 'bg-emerald-500' : 'bg-orange-500');
        let hint = '';
        if (s.stage === 'queued' && s.created && (Date.now() - new Date(s.created)) > 120000) {
            hint = '<p class="text-xs text-amber-700 mt-1">2 min se line me hai — 3-autopost.bat chal raha hai na?</p>';
        }
        let video = '';
        if (done && s.url) {
            video = '<div class="mt-3 flex flex-wrap gap-4 items-start">'
                + '<video controls playsinline preload="metadata" class="w-40 rounded-lg border border-slate-200" src="' + esc(s.url) + '"></video>'
                + '<div class="text-sm space-y-2">'
                + '<a class="block text-orange-700 font-semibold hover:underline" href="' + URLS.show + esc(String(s.story)) + '">📚 Collection me dekho →</a>'
                + '<a class="block text-slate-600 hover:underline" href="' + esc(s.url) + '" download>⬇ Video download</a>'
                + (s.engine === 'free' ? '<p class="text-xs text-amber-700">🎙 Gemini quota khatam tha — free awaaz lagi</p>' : '')
                + '</div></div>';
        }
        el.innerHTML = '<div class="flex flex-wrap items-center justify-between gap-2">'
            + '<span class="font-semibold text-sm">' + esc(s.title || id) + ' <span class="text-xs font-normal text-slate-400">' + (s.language === 'gujarati' ? 'ગુજરાતી' : 'हिंदी') + '</span></span>'
            + '<span class="text-xs font-semibold ' + (failed ? 'text-red-600' : 'text-slate-600') + '">' + esc(s.message || '') + (done || failed ? '' : ' · ' + (s.progress || 0) + '%') + '</span>'
            + (done || failed ? '<button type="button" data-remove="' + esc(id) + '" class="text-xs font-semibold text-slate-500 hover:text-red-600 border border-slate-200 rounded px-2 py-0.5">✕ Hatao</button>' : '')
            + '</div>'
            + '<div class="h-2 bg-slate-100 rounded-full mt-2 overflow-hidden"><div class="h-full ' + bar + ' transition-all duration-700" style="width:' + (failed ? 100 : (s.progress || 0)) + '%"></div></div>'
            + hint + video;
    }

    // ✕ Hatao: fail / bani job list se (bani video collection me rehti hai)
    $('jobs').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-remove]');
        if (!b) return;
        const id = b.dataset.remove;
        b.disabled = true;
        try {
            await post(URLS.remove.replace('__ID__', id), {});
            $('job-' + id)?.remove();
            delete jobs[id];
            if (!Object.keys(jobs).length) $('noJobs').classList.remove('hidden');
        } catch (err) {
            alert(err.message);
            b.disabled = false;
        }
    });

    let timer = null;
    async function poll() {
        clearTimeout(timer);
        const ids = Object.keys(jobs).filter((id) => ACTIVE.includes(jobs[id].stage));
        if (!ids.length) return;
        try {
            const r = await fetch(URLS.status + '?ids=' + ids.join(','), {headers: {'Accept': 'application/json'}});
            const d = await r.json();
            Object.entries(d.jobs || {}).forEach(([id, s]) => { jobs[id] = s; paint(id, s); });
        } catch (e) {}
        timer = setTimeout(poll, 4000);
    }

    @foreach ($jobs as $j)
        addJob(@json($j['id']), @json(\Illuminate\Support\Arr::except($j, ['id', 'user_id'])));
    @endforeach
    poll();
})();
</script>
@endpush
