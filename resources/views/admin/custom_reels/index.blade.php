@extends('layouts.admin')
@php $studio = $studio ?? false; $rp = $rp ?? 'admin.custom_reels'; @endphp
@section('title', $studio ? '🧘 Pandit Video Studio' : '🎞️ Admin Video Vault')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-slate-900 via-indigo-900 to-purple-900 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                @if ($studio)
                <span class="inline-block px-2.5 py-1 bg-amber-400/20 text-amber-200 border border-amber-300/30 rounded-full text-xs font-bold uppercase tracking-wider mb-2">🧘 YouTube → Pandit Video</span>
                <h1 class="text-2xl font-bold">Pandit Video Studio ({{ $reels->count() }})</h1>
                <p class="text-indigo-200 text-sm mt-1">YouTube video ka link daalo → wahi content Hindi / Gujarati me 2D Pandit ya Deity video ban kar yahan save hoga — MP4 + Cover download karein aur Caption + Hashtags copy karke post karein.</p>
                @else
                <span class="inline-block px-2.5 py-1 bg-amber-400/20 text-amber-200 border border-amber-300/30 rounded-full text-xs font-bold uppercase tracking-wider mb-2">🔒 Admin Only · Private Reels Vault</span>
                <h1 class="text-2xl font-bold">Admin Video Vault ({{ $reels->count() }})</h1>
                <p class="text-indigo-200 text-sm mt-1">Yahan sirf Admin ko dikhne wali ready Reels save hoti hain — 1-click me MP4 video aur Cover download karein, aur Caption + Hashtags copy karke Instagram par post karein.</p>
                @endif
            </div>
            @unless ($studio)
            <div class="flex flex-wrap gap-2 shrink-0">
                <button type="button" onclick="document.getElementById('builderBox').classList.toggle('hidden')"
                        class="bg-emerald-400 hover:bg-emerald-300 text-slate-950 font-bold px-4 py-2.5 rounded-xl shadow transition">
                    ✨ Viral Explainer Studio
                </button>
                <button type="button" onclick="document.getElementById('uploadBox').classList.toggle('hidden')"
                        class="bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold px-4 py-2.5 rounded-xl shadow transition">
                    ➕ Video Upload
                </button>
            </div>
            @endunless
        </div>
    </div>

    {{-- ✨ In-App Viral Explainer Reel Builder --}}
    <div id="builderBox" class="{{ $studio ? '' : 'hidden' }} bg-white rounded-2xl border-2 border-indigo-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="font-bold text-slate-800 text-base">✨ AI Viral Explainer & YouTube → Vector Pandit Studio</h2>
                <p class="text-xs text-slate-500">Kisi bhi language ka YouTube video link daalo → wahi content, wahi points chuni hui bhasha me — AI awaaz + 2D Vector Pandit / Deity video ban kar seedha neeche save hogi.</p>
            </div>
            <span id="exStatus" class="hidden text-xs font-bold px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200"></span>
        </div>


        <div class="grid sm:grid-cols-12 gap-3 text-xs items-end">
            <div class="sm:col-span-12">
                <label class="block font-bold text-slate-700 mb-1">🔗 YouTube Link <span class="font-normal text-slate-500">(kisi bhi language ka video / Short)</span></label>
                <input id="exYoutubeUrl" type="url" class="w-full rounded-lg border border-indigo-300 bg-indigo-50/40 px-3 py-2 text-sm" placeholder="https://www.youtube.com/shorts/...">
            </div>
            <div class="sm:col-span-4">
                <label class="block font-bold text-slate-700 mb-1">🎭 Presenter</label>
                <select id="exPresenter" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm font-semibold">
                    <option value="pandit">🙏 2D Vector Pandit (Lip-Sync)</option>
                    <option value="deity">✨ Deity / Katha Visuals</option>
                </select>
            </div>
            <div class="sm:col-span-4">
                <label class="block font-bold text-slate-700 mb-1">🌐 Output Bhasha</label>
                <select id="exLang" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <option value="gujarati">ગુજરાતી (Gujarati)</option>
                    <option value="hindi" selected>हिंदी (Hindi)</option>
                </select>
            </div>
            <div class="sm:col-span-4">
                <button id="exGenBtn" type="button" class="w-full bg-indigo-700 hover:bg-indigo-800 disabled:opacity-60 disabled:cursor-wait text-white font-bold px-4 py-2 rounded-lg text-sm shadow transition">
                    ✨ Script Banao
                </button>
            </div>
        </div>

        <div id="exProgWrap" class="hidden rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 space-y-1.5">
            <div class="flex items-center justify-between text-xs font-bold text-indigo-900">
                <span id="exProgLabel">⏳ Tayyar ho raha hai...</span>
                <span id="exProgPct">0%</span>
            </div>
            <div class="w-full bg-white rounded-full h-2.5 overflow-hidden border border-indigo-200">
                <div id="exProgBar" class="h-full bg-gradient-to-r from-indigo-600 via-purple-600 to-emerald-500 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>

        <div id="exWorkspace" class="hidden grid lg:grid-cols-12 gap-5 pt-3 border-t border-slate-100">
            <div class="lg:col-span-4 space-y-3">
                <canvas id="exCanvas" width="540" height="960" class="w-full aspect-[9/16] rounded-xl bg-slate-950 border border-slate-300 shadow"></canvas>
                <div class="flex gap-2">
                    <button id="exPreviewBtn" type="button" class="flex-1 text-xs font-bold border border-indigo-300 text-indigo-800 hover:bg-indigo-50 py-2.5 rounded-lg">▶ Preview</button>
                    <button id="exBuildBtn" type="button" class="flex-1 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 rounded-lg shadow">🎬 Build & Save</button>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <label class="block font-semibold text-slate-600">🎙 Persona
                        <select id="exPersona" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            @foreach (\App\Services\GeminiTtsService::PERSONAS as $pk => $pInfo)
                                <option value="{{ $pk }}" {{ $pk === 'kathavachak' ? 'selected' : '' }}>{{ $pInfo[2] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block font-semibold text-slate-600">🔊 Audio
                        <select id="exVoiceOn" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs">
                            <option value="1" selected>🎙 AI Awaaz</option>
                            <option value="0">🔇 Bina awaaz</option>
                        </select>
                    </label>
                </div>
            </div>
            <div class="lg:col-span-8 space-y-3 text-xs">
                {{-- 🎨 Look (sirf Pandit): background + design theme + animation --}}
                <div id="exLook" class="hidden rounded-xl border border-amber-200 bg-amber-50/60 p-3 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-slate-800">🎨 Video ka Look <span id="exLookNow" class="font-normal text-slate-500"></span></span>
                        <button id="exLookNext" type="button" class="font-bold bg-amber-500 hover:bg-amber-600 text-white px-3 py-1.5 rounded-lg">🎲 Naya Look</button>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-2">
                        <label class="block font-semibold text-slate-600">🖌 Design Theme
                            <select id="exSkin" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs"><option value="">🔄 Auto (har video alag)</option></select>
                        </label>
                        <label class="block font-semibold text-slate-600">✨ Animation
                            <select id="exAnim" class="mt-1 w-full rounded border border-slate-300 bg-white px-2 py-1.5 text-xs"><option value="">🔄 Auto (har video alag)</option></select>
                        </label>
                    </div>
                    <div>
                        <span class="block font-semibold text-slate-600 mb-1">🏞 Background</span>
                        <div id="exBgs" class="flex items-start gap-2 overflow-x-auto pb-1.5"></div>
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="block font-bold text-slate-700">📌 Title <input id="exTitle" type="text" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></label>
                    <label class="block font-bold text-slate-700">🖼 Cover Title <input id="exCoverTitle" type="text" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></label>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="block font-bold text-slate-700">✍️ Instagram Caption <textarea id="exCaption" rows="3" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></textarea></label>
                    <label class="block font-bold text-slate-700">#️⃣ Hashtags <textarea id="exHashtags" rows="3" class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 font-normal"></textarea></label>
                </div>
                <div id="exBeatsList" class="max-h-96 overflow-y-auto space-y-2 pr-1"></div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">
            ✅ {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm space-y-1">
            @foreach ($errors->all() as $err)
                <div>⚠️ {{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- Upload Form (sirf Vault) --}}
    @unless ($studio)
    <form id="uploadBox" method="POST" action="{{ route($rp . '.store') }}" enctype="multipart/form-data"
          class="{{ $errors->any() ? '' : 'hidden' }} bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
        @csrf
        <h2 class="font-bold text-slate-800 text-base">📤 Vault me Nayi Reel Save Karein</h2>
        <div class="grid sm:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1">📌 Video Title *</label>
                <input type="text" name="title" required maxlength="180" value="{{ old('title') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="jaise: 12/12 Dwadash Jyotirlinga">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">🎬 Video File (MP4/MOV/WEBM) *</label>
                <input type="file" name="video" required accept="video/mp4,video/quicktime,video/webm"
                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-slate-50">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">🖼 Cover Image (optional — khali to auto-frame)</label>
                <input type="file" name="cover" accept="image/*"
                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-slate-50">
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1">✍️ Instagram Caption</label>
                <textarea name="caption" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Post ka caption yahan likhein...">{{ old('caption') }}</textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">#️⃣ Hashtags</label>
                <textarea name="hashtags" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="#Mahadev #BhaktiReels #SanatanDharma">{{ old('hashtags') }}</textarea>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="bg-indigo-700 hover:bg-indigo-800 text-white font-bold px-5 py-2 rounded-lg text-sm shadow">
                💾 Vault me Save Karein
            </button>
        </div>
    </form>
    @endunless

    {{-- Video Grid --}}
    @if ($reels->isEmpty())
        <div class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
            <span class="text-4xl block mb-2">🎞️</span>
            <p class="font-bold text-slate-600">{{ $studio ? 'Abhi koi video nahi bani' : 'Abhi Vault me koi video nahi hai' }}</p>
            <p class="text-xs mt-1">{{ $studio ? 'Upar YouTube link daal kar "Script Banao" dabao.' : 'Upar "Nayi Video Upload Karein" se apni MP4 + Cover + Caption save karein.' }}</p>
        </div>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($reels as $r)
                @php $card = $r['card']; @endphp
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm flex flex-col">
                    <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm truncate">{{ $r['title'] }}</h3>
                            <p class="text-[11px] text-slate-400">
                                #{{ $card->id }} · {{ $card->created_at?->format('d M Y, h:i A') }}
                                @if ($r['size_mb']) · {{ $r['size_mb'] }} MB @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route($rp . '.destroy', $card) }}" onsubmit="return confirm('Is video ko delete karein?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs px-2 py-1 rounded bg-red-500/20 text-red-200 hover:bg-red-500/40 transition" title="Delete">🗑</button>
                        </form>
                    </div>

                    <div class="p-3 bg-slate-950">
                        @if ($r['video_url'])
                            <video controls playsinline preload="metadata"
                                   @if ($r['cover_url']) poster="{{ $r['cover_url'] }}" @endif
                                   class="w-full aspect-[9/16] rounded-xl bg-black object-contain">
                                <source src="{{ $r['video_url'] }}" type="video/mp4">
                            </video>
                        @elseif ($r['cover_url'])
                            <img src="{{ $r['cover_url'] }}" alt="{{ $r['title'] }}" class="w-full aspect-[9/16] rounded-xl object-cover">
                        @endif
                    </div>

                    {{-- Download Buttons --}}
                    <div class="px-3 pt-3 flex gap-2">
                        @if ($r['video_url'])
                            <a href="{{ route($rp . '.download_video', $card) }}"
                               class="flex-1 text-center text-xs font-bold bg-indigo-700 hover:bg-indigo-800 text-white py-2 px-3 rounded-lg transition">
                                ⬇️ Download Video
                            </a>
                        @endif
                        @if ($r['cover_url'])
                            <a href="{{ route($rp . '.download_cover', $card) }}"
                               class="text-center text-xs font-bold border border-slate-300 text-slate-700 hover:bg-slate-50 py-2 px-3 rounded-lg transition">
                                🖼 Cover JPG
                            </a>
                        @endif
                    </div>

                    {{-- Copy Caption + Hashtags --}}
                    <div class="p-3 space-y-2.5 flex-1 flex flex-col justify-between text-xs">
                        @if ($r['caption'] !== '')
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-600 uppercase text-[10px] tracking-wider">✍️ Caption</span>
                                    <button type="button" data-copy="{{ $r['caption'] }}"
                                            class="copy-btn px-2 py-0.5 rounded bg-purple-100 hover:bg-purple-200 text-purple-800 font-bold text-[11px] transition">
                                        📋 Copy Caption
                                    </button>
                                </div>
                                <p class="text-slate-700 whitespace-pre-line text-[11px] max-h-28 overflow-y-auto leading-relaxed">{{ $r['caption'] }}</p>
                            </div>
                        @endif

                        @if ($r['hashtags'] !== '')
                            <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-amber-800 uppercase text-[10px] tracking-wider">#️⃣ Hashtags</span>
                                    <button type="button" data-copy="{{ $r['hashtags'] }}"
                                            class="copy-btn px-2 py-0.5 rounded bg-amber-200/80 hover:bg-amber-300 text-amber-950 font-bold text-[11px] transition">
                                        📋 Copy Hashtags
                                    </button>
                                </div>
                                <p class="text-amber-900 text-[11px] break-words">{{ $r['hashtags'] }}</p>
                            </div>
                        @endif

                        @if ($r['full_post'] !== '')
                            <button type="button" data-copy="{{ $r['full_post'] }}"
                                    class="copy-btn w-full font-bold bg-gradient-to-r from-purple-700 to-rose-600 hover:from-purple-800 hover:to-rose-700 text-white py-2 rounded-lg shadow-sm transition">
                                📋 Copy Caption + Hashtags (Instagram Ready)
                            </button>
                        @endif

                        <details class="border-t border-slate-100 pt-2">
                            <summary class="cursor-pointer font-semibold text-slate-500 hover:text-slate-800">✏️ Edit Title / Caption / Hashtags</summary>
                            <form method="POST" action="{{ route($rp . '.update', $card) }}" class="mt-2 space-y-2">
                                @csrf @method('PUT')
                                <input type="text" name="title" required value="{{ $r['title'] }}" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                <textarea name="caption" rows="3" class="w-full rounded border border-slate-300 px-2 py-1 text-xs" placeholder="Caption">{{ $r['caption'] }}</textarea>
                                <textarea name="hashtags" rows="2" class="w-full rounded border border-slate-300 px-2 py-1 text-xs" placeholder="#hashtags">{{ $r['hashtags'] }}</textarea>
                                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-1.5 rounded text-xs">Save Changes</button>
                            </form>
                        </details>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
@include('admin.partials._canvas_kit')
@include('admin.partials._reel_deities')
<script src="https://cdn.jsdelivr.net/npm/mp4-muxer@5.1.5/build/mp4-muxer.min.js"></script>
@include('admin.partials._reel_encoder')
@include('admin.custom_reels._explainer_engine')
@include('admin.custom_reels._pandit_looks')
@include('admin.custom_reels._pandit_engine')
<script>
document.querySelectorAll('.copy-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const txt = btn.getAttribute('data-copy') || '';
        const orig = btn.textContent;
        try {
            await navigator.clipboard.writeText(txt);
        } catch (e) {
            const ta = document.createElement('textarea');
            ta.value = txt;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
        btn.textContent = '✅ Copied!';
        setTimeout(() => { btn.textContent = orig; }, 1600);
    });
});

(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const GEN_URL = @json(route($rp . '.generate'));
    const VOICE_URL = @json(route($rp . '.voice'));
    const BUILD_URL = @json(route($rp . '.build'));
    const DEITIES = @json(\App\Services\ExplainerReelAiService::DEITIES);
    const PROPS = @json(\App\Services\ExplainerReelAiService::PROPS);
    const el = id => document.getElementById(id);
    const R = window.ReelEncoder;
    const activeEngine = () => ((cur?.presenter || el('exPresenter')?.value) === 'pandit' && window.PanditEngine)
        ? window.PanditEngine
        : window.ExplainerEngine;
    let cur = null, voiceCache = null, player = null;

    const status = (msg, err = false) => {
        const box = el('exStatus');
        box.classList.toggle('hidden', !msg);
        box.textContent = msg || '';
        box.className = err
            ? 'text-xs font-bold px-3 py-1.5 rounded-full bg-red-50 text-red-700 border border-red-200'
            : 'text-xs font-bold px-3 py-1.5 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200';
    };

    const setProg = (pct, label) => {
        const wrap = el('exProgWrap');
        if (!wrap) return;
        if (pct === null) { wrap.classList.add('hidden'); return; }
        wrap.classList.remove('hidden');
        const clamped = Math.max(0, Math.min(100, Math.round(pct)));
        el('exProgBar').style.width = clamped + '%';
        el('exProgPct').textContent = clamped + '%';
        if (label) el('exProgLabel').textContent = label;
    };

    const redrawCover = async () => {
        if (!cur) return;
        const eng = activeEngine();
        await eng.preloadDeities(cur);
        const cv = el('exCanvas'), c = cv.getContext('2d');
        const img = new Image();
        img.onload = () => {
            if (player) return;   // preview chal raha ho to cover upar mat chadhao
            c.setTransform(1, 0, 0, 1, 0, 0); c.globalAlpha = 1;
            c.clearRect(0, 0, cv.width, cv.height); c.drawImage(img, 0, 0, cv.width, cv.height);
        };
        img.src = eng.coverDataUrl(cur);
    };

    // ---------- 🎨 Look: khali = auto (cur.look se); chuna hua agli script par bhi rehta hai ----------
    const PE = window.PanditEngine, LK = PE.looks, pick = { bg: '', skin: '', anim: '' };
    Object.entries(LK.SKINS).forEach(([k, s]) => el('exSkin').add(new Option(s.name, k)));
    Object.entries(LK.ANIMS).forEach(([k, a]) => el('exAnim').add(new Option(a.name, k)));
    const applyLook = (redraw = true) => {
        el('exLook').classList.toggle('hidden', !cur || (cur.presenter || el('exPresenter').value) !== 'pandit');
        if (!cur) return;
        Object.assign(cur, pick);
        el('exSkin').value = pick.skin;
        el('exAnim').value = pick.anim;
        el('exBgs').querySelectorAll('button').forEach(b => {
            const on = b.dataset.bg === pick.bg;
            b.classList.toggle('border-amber-500', on);
            b.classList.toggle('border-transparent', !on);
            b.setAttribute('aria-pressed', on);
        });
        el('exLookNow').textContent = '— ' + [pick.bg === 'mix' ? '🎞 Har beat me alag' : LK.BGS[LK.bgAt(cur, 0)], LK.skin(cur).name, LK.anim(cur).name].join(' · ');
        if (redraw) redrawCover();
    };
    const buildBgPicker = () => {
        if (el('exBgs').childElementCount) return;
        [['', '🔄 Auto'], ['mix', '🎞 Har beat alag'], ...Object.entries(LK.BGS)].forEach(([k, name]) => {
            const b = document.createElement('button');
            b.type = 'button'; b.dataset.bg = k;
            b.className = 'shrink-0 w-[76px] rounded-lg border-4 border-transparent bg-white overflow-hidden text-[10px] font-semibold text-slate-700';
            if (LK.BGS[k]) {
                const cv = document.createElement('canvas');
                cv.width = 135; cv.height = 240; cv.className = 'w-full aspect-[9/16] block';
                PE.bgThumb(cv, k, cur?.palette);
                b.appendChild(cv);
            } else {
                const d = document.createElement('div');
                d.className = 'w-full aspect-[9/16] flex items-center justify-center text-2xl bg-slate-100';
                d.textContent = name.split(' ')[0];
                b.appendChild(d);
            }
            const s = document.createElement('span');
            s.className = 'block px-0.5 py-1 leading-tight text-center'; s.textContent = name;
            b.appendChild(s);
            b.addEventListener('click', () => { pick.bg = k; applyLook(); });
            el('exBgs').appendChild(b);
        });
    };
    el('exSkin').addEventListener('change', () => { pick.skin = el('exSkin').value; applyLook(); });
    el('exAnim').addEventListener('change', () => { pick.anim = el('exAnim').value; applyLook(); });
    el('exLookNext').addEventListener('click', () => {
        if (!cur) return;
        cur.look = (cur.look || 0) + 1;
        Object.assign(pick, { bg: '', skin: '', anim: '' });
        applyLook();
    });

    const renderBeatsEditor = () => {
        const wrap = el('exBeatsList');
        wrap.innerHTML = '';
        (cur.beats || []).forEach((b, idx) => {
            const d = document.createElement('div');
            d.className = 'p-2.5 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5';
            d.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-2 font-bold text-slate-700"><span>Beat ${idx + 1}</span>
                <div class="flex flex-wrap gap-1.5">
                    <select class="b-gesture rounded border border-slate-300 px-1.5 py-0.5 text-[11px] bg-white">
                        <option value="explain">🤲 Samjhaana</option><option value="warn">☝️ Warning</option><option value="point">👉 Aap / Ishaara</option><option value="think">🤔 Sochna / Kyon</option><option value="book">📖 Shastra</option><option value="puja">🪔 Puja / Upay</option><option value="heart">💛 Shraddha</option><option value="bless">✋ Aashirwad</option><option value="namaste">🙏 Namaste</option>
                    </select>
                    <select class="b-deity rounded border border-slate-300 px-1.5 py-0.5 text-[11px] bg-white"></select>
                    <select class="b-prop rounded border border-slate-300 px-1.5 py-0.5 text-[11px] bg-white"></select>
                    <select class="b-alert rounded border border-slate-300 px-1.5 py-0.5 text-[11px] bg-white">
                        <option value="none">Normal</option><option value="forbidden">❌ Cross</option><option value="check">✓ Check</option>
                    </select>
                </div></div>
                <div class="grid sm:grid-cols-3 gap-1.5">
                    <input class="b-badge rounded border border-slate-300 px-2 py-1 text-[11px]" placeholder="Badge">
                    <input class="b-line1 rounded border border-slate-300 px-2 py-1 text-[11px]" placeholder="Headline 1">
                    <input class="b-line2 rounded border border-slate-300 px-2 py-1 text-[11px]" placeholder="Headline 2">
                </div>
                <textarea rows="2" class="b-say w-full rounded border border-slate-300 px-2 py-1 text-[11px]" placeholder="Voiceover narration"></textarea>`;
            DEITIES.forEach(k => d.querySelector('.b-deity').add(new Option('Deity: ' + k, k)));
            PROPS.forEach(k => d.querySelector('.b-prop').add(new Option('Prop: ' + k, k)));
            const isPandit = (cur.presenter || el('exPresenter').value) === 'pandit';
            d.querySelector('.b-gesture').classList.toggle('hidden', !isPandit);
            d.querySelector('.b-deity').classList.toggle('hidden', isPandit);
            d.querySelector('.b-prop').classList.toggle('hidden', isPandit);
            d.querySelector('.b-gesture').value = b.gesture || 'explain';
            d.querySelector('.b-deity').value = b.deity || 'none';
            d.querySelector('.b-prop').value = b.prop || 'lotus';
            d.querySelector('.b-alert').value = b.alert || 'none';
            d.querySelector('.b-badge').value = b.badge || '';
            d.querySelector('.b-line1').value = b.line1 || '';
            d.querySelector('.b-line2').value = b.line2 || '';
            d.querySelector('.b-say').value = b.say || '';

            const sync = () => {
                b.gesture = d.querySelector('.b-gesture').value;
                b.deity = d.querySelector('.b-deity').value;
                b.prop = d.querySelector('.b-prop').value;
                b.alert = d.querySelector('.b-alert').value;
                b.badge = d.querySelector('.b-badge').value;
                b.line1 = d.querySelector('.b-line1').value;
                b.line2 = d.querySelector('.b-line2').value;
                b.say = d.querySelector('.b-say').value;
                voiceCache = null;
                redrawCover();
            };
            d.querySelectorAll('input,textarea,select').forEach(inp => inp.addEventListener('input', sync));
            wrap.appendChild(d);
        });
    };


    el('exPresenter').addEventListener('change', () => {
        if (cur) { cur.presenter = el('exPresenter').value; voiceCache = null; renderBeatsEditor(); applyLook(); }
    });
    el('exPersona').addEventListener('change', () => { voiceCache = null; });
    el('exTitle').addEventListener('input', () => { if (cur) cur.title = el('exTitle').value; });
    el('exCoverTitle').addEventListener('input', () => { if (cur) { cur.cover_title = el('exCoverTitle').value; redrawCover(); } });
    el('exCaption').addEventListener('input', () => { if (cur) cur.caption = el('exCaption').value; });
    el('exHashtags').addEventListener('input', () => { if (cur) cur.hashtags = el('exHashtags').value; });

    el('exGenBtn').addEventListener('click', async () => {
        const youtubeUrl = el('exYoutubeUrl').value.trim();
        if (!youtubeUrl) return alert('Pehle YouTube video ka link daalein!');
        const btn = el('exGenBtn'), origBtn = btn.textContent;
        btn.disabled = true;
        btn.textContent = '⏳ Script ban rahi hai...';
        const waitMsg = '📺 YouTube video dekh kar script ban rahi hai...';
        status(waitMsg);
        const startedAt = Date.now();
        let pct = 8;
        setProg(pct, waitMsg);
        const timer = setInterval(() => {
            const sec = Math.floor((Date.now() - startedAt) / 1000);
            pct = Math.min(88, pct + (pct < 45 ? 5 : (pct < 72 ? 2.5 : 1)));
            const phase = sec >= 7
                ? `✍️ Chuni hui bhasha me script + captions likh rahe hain (${sec}s)...`
                : `${waitMsg} (${sec}s)`;
            setProg(pct, phase);
        }, 700);
        try {
            const res = await fetch(GEN_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    youtube_url: youtubeUrl,
                    presenter: el('exPresenter').value,
                    language: el('exLang').value,
                }),
            });
            let data;
            try { data = await res.json(); } catch (_) { throw new Error('Server timeout / error (HTTP ' + res.status + ')'); }
            if (!data.ok) throw new Error(data.error || 'Failed');
            cur = data.script; voiceCache = null;
            el('exTitle').value = cur.title;
            el('exCoverTitle').value = cur.cover_title;
            el('exCaption').value = cur.caption;
            el('exHashtags').value = cur.hashtags;
            el('exWorkspace').classList.remove('hidden');
            renderBeatsEditor();
            buildBgPicker();
            applyLook(false);
            await redrawCover();
            setProg(100, '✅ Script & Preview ready! Ab neeche "Build & Save" dabao.');
            status('✅ Script ready! Preview ya Build karein.');
        } catch (e) {
            setProg(null);
            status('❌ ' + e.message, true);
        } finally {
            clearInterval(timer);
            btn.disabled = false;
            btn.textContent = origBtn;
        }
    });

    el('exPreviewBtn').addEventListener('click', async () => {
        if (!cur) return;
        if (player) { player.stop(); return; }
        const eng = activeEngine();
        await eng.preloadDeities(cur);
        const tl = eng.timeline(cur, voiceCache);
        el('exPreviewBtn').textContent = '■ Stop';
        player = R.play({
            canvas: el('exCanvas'),
            total: tl.total,
            sounds: voiceCache ? [{ url: voiceCache.url, at: tl.voiceAt }] : [],
            draw: (ctx, t) => eng.frame(ctx, cur, tl, t),
            onEnd: () => { player = null; el('exPreviewBtn').textContent = '▶ Preview'; redrawCover(); },
        });
    });

    el('exBuildBtn').addEventListener('click', async () => {
        if (!cur) return;
        if (player) player.stop();
        el('exBuildBtn').disabled = true;
        const origBuildTxt = el('exBuildBtn').textContent;
        el('exBuildBtn').textContent = '⏳ Video ban rahi hai...';
        const eng = activeEngine();
        try {
            await eng.preloadDeities(cur);
            if (el('exVoiceOn').value === '1' && !voiceCache) {
                status('🎙 AI voiceover (Edge Neural) generate ho raha hai...');
                setProg(12, '🎙 AI Voiceover (Edge Neural) + Lip-Sync tayyar ho raha hai...');
                const vr = await fetch(VOICE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ language: cur.language || 'hindi', persona: el('exPersona').value, segments: eng.speech(cur) }),
                });
                const vd = await vr.json();
                if (!vd.ok) throw new Error(vd.error || 'Voice error');
                // 👄 lip-sync asli awaaz se: server ka envelope (20fps, 0–100), na mile to browser me WAV se
                if (Array.isArray(vd.envelope) && vd.envelope.length) {
                    const peak = [...vd.envelope].sort((a, b) => a - b)[Math.floor(vd.envelope.length * 0.95)] || 100;
                    vd.env = { fps: 20, values: vd.envelope.map(v => Math.min(1, v / Math.max(1, peak))) };
                } else if (eng.envelope) {
                    vd.env = await eng.envelope(vd.url);
                }
                voiceCache = vd;
            }
            const voice = el('exVoiceOn').value === '1' ? voiceCache : null;
            const tl = eng.timeline(cur, voice);
            const blob = await R.encode({
                ...(eng.encodeOpts || {}),
                total: tl.total,
                draw: (ctx, t) => eng.frame(ctx, cur, tl, t),
            }, pct => {
                const m = `🎬 Video frames render ho rahe hain: ${pct}%`;
                status(m);
                setProg(22 + pct * 0.70, m);
            });

            status('☁️ Server par audio + music mux ho raha hai...');
            setProg(95, '☁️ Server par final MP4 + Cover save ho raha hai...');
            const fd = new FormData();
            fd.append('video', blob, 'explainer.mp4');
            fd.append('cover', eng.coverDataUrl(cur));
            fd.append('duration', String(tl.total));
            fd.append('presenter', cur.presenter || el('exPresenter').value || 'deity');
            fd.append('title', el('exTitle').value || cur.title);
            fd.append('caption', el('exCaption').value || '');
            fd.append('hashtags', el('exHashtags').value || '');
            if (voice) {
                fd.append('audio', voice.audio);
                fd.append('audio_at', String(tl.voiceAt));
            }
            tl.cuts.slice(1, 7).forEach(at => fd.append('whooshes[]', String(at)));

            const br = await fetch(BUILD_URL, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: fd });
            const bd = await br.json();
            if (!bd.ok) throw new Error(bd.error || 'Build error');
            setProg(100, '✅ Video save ho gayi!');
            status('✅ Video save ho gayi! Reloading...');
            setTimeout(() => location.reload(), 800);
        } catch (e) {
            setProg(null);
            status('❌ ' + e.message, true);
        } finally {
            el('exBuildBtn').disabled = false;
            el('exBuildBtn').textContent = origBuildTxt;
        }
    });
})();
</script>
@endpush
@endsection
