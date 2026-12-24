<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Kahani Admin</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Noto+Serif+Devanagari:wght@400;500;600;700&family=Noto+Sans+Gujarati:wght@400;500;600;700&family=Noto+Serif+Gujarati:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Noto Sans Devanagari', sans-serif; }
        .kahani-text { font-family: 'Noto Serif Devanagari', serif; line-height: 2.1; }
        .nav-link.active { background: rgba(255,255,255,.15); color: #fff; }
        #sbNav { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.3) transparent; }
        /* Mobile: grid/flex ke andar lamba option, title ya input screen se bahar na dhakele */
        main .grid > *, main .flex-1 { min-width: 0; }
        main select { max-width: 100%; text-overflow: ellipsis; }
        main { overflow-wrap: break-word; }
        /* Saved collections list (sab studio): phone par title poori line le, badge neeche aaye */
        @media (max-width: 639px) {
            main a.flex-1.group { flex-wrap: wrap; row-gap: .375rem; }
            main a.flex-1.group > .min-w-0 { flex: 1 1 100%; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800">

@php
    // User-wise menu — poori list app/Support/Menu.php me hai (Users menu sirf admin ko)
    $nav = \App\Support\Menu::forUser(auth()->user());
@endphp

<div class="min-h-screen flex">
    {{-- Sidebar --}}
    <aside id="sidebar"
           class="fixed lg:sticky top-0 left-0 z-30 w-64 max-w-[85vw] h-[100dvh] lg:h-screen shrink-0 bg-gradient-to-b from-rose-700 to-rose-900 text-rose-100 flex flex-col
                  -translate-x-full lg:translate-x-0 transition-transform duration-200 shadow-2xl lg:shadow-none">
        <div class="p-5 border-b border-white/10 shrink-0 relative">
            <button type="button" id="sbClose" class="lg:hidden absolute top-3 right-3 w-9 h-9 rounded-full hover:bg-white/10 text-2xl leading-none text-white" aria-label="Menu band karo">✕</button>
            <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold text-white flex items-center gap-2">
                📖 Kahani
            </a>
            <p class="text-xs text-rose-200 mt-1">Admin Panel</p>
        </div>

        <nav id="sbNav" class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-3 space-y-1">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}"
                   class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm hover:bg-white/10 transition {{ empty($item['children']) && request()->routeIs($item['active']) ? 'active' : '' }}">
                    <span class="text-lg">{{ $item['icon'] }}</span>
                    {{ $item['label'] }}
                </a>
                @foreach ($item['children'] ?? [] as $sub)
                    <a href="{{ route($sub['route']) }}"
                       class="nav-link flex items-center gap-2 ml-8 px-3 py-2 rounded-lg text-sm hover:bg-white/10 transition {{ request()->routeIs($sub['active']) && ! (isset($sub['except']) && request()->routeIs($sub['except'])) ? 'active' : '' }}">
                        <span>{{ $sub['icon'] }}</span> {{ $sub['label'] }}
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="p-3 border-t border-white/10 shrink-0">
            <div class="flex items-center gap-3 px-3 py-2">
                <div class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center font-semibold">
                    {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-rose-200 truncate">{{ auth()->user()->email }}</p>
                </div>
            </div>
            @if (auth()->user()->isAdmin() && Route::has('admin.cache.clear'))
                <form method="POST" action="{{ route('admin.cache.clear') }}">
                    @csrf
                    <button class="w-full mt-1 text-left px-3 py-2 rounded-lg text-sm hover:bg-white/10 flex items-center gap-3"
                            title="Server par nayi files daalne ke baad dabao">
                        <span class="text-lg">🧹</span> Clear Cache
                    </button>
                </form>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full mt-1 text-left px-3 py-2 rounded-lg text-sm hover:bg-white/10 flex items-center gap-3">
                    <span class="text-lg">🚪</span> Logout
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile overlay --}}
    <div id="overlay" class="fixed inset-0 bg-black/40 z-20 hidden lg:hidden"></div>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
            <div class="px-4 sm:px-6 py-3 flex items-center gap-3">
                <button id="menuBtn" class="lg:hidden text-2xl text-slate-600">☰</button>
                <h1 class="text-lg font-semibold">@yield('title', 'Dashboard')</h1>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-6xl w-full mx-auto">
            @if (session()->has('impersonator_id'))
                <div class="mb-4 rounded-lg bg-amber-100 border border-amber-300 text-amber-800 px-4 py-3 flex items-center justify-between gap-3 flex-wrap">
                    <span>👤 Aap <b>{{ auth()->user()->name }}</b> ki tarah logged-in ho (impersonation).</span>
                    <form method="POST" action="{{ route('admin.users.returnToAdmin') }}">
                        @csrf
                        <button class="text-sm bg-amber-600 hover:bg-amber-700 text-white rounded-lg px-3 py-1.5">↩ Admin par wapas</button>
                    </form>
                </div>
            @endif
            @php $igAlert = \App\Support\IgTokenAlert::get(auth()->id()); @endphp
            @if ($igAlert)
                {{-- 🔴 Instagram token cancel / expire — auto-post ruka hua hai (instagram:refresh-tokens / auto-post likhte hain) --}}
                <div class="mb-4 rounded-lg bg-red-50 border-2 border-red-400 text-red-900 px-4 py-3">
                    <div class="flex items-start justify-between gap-3 flex-wrap">
                        <div class="min-w-0">
                            <div class="font-bold">🔴 Instagram token kaam nahi kar raha — auto-post ruka hua hai</div>
                            <div class="text-sm mt-1">{{ $igAlert['reason'] }}</div>
                            <div class="text-xs mt-1 text-red-700/80 break-words">
                                Meta ka jawab: "{{ \Illuminate\Support\Str::limit($igAlert['message'], 180) }}"
                                @if ($igAlert['at']) · {{ \Illuminate\Support\Carbon::parse($igAlert['at'])->diffForHumans() }} @endif
                            </div>
                        </div>
                        @unless (request()->routeIs('admin.instagram.index'))
                            <a href="{{ route('admin.instagram.index') }}" class="shrink-0 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-3 py-2">Naya token daalo →</a>
                        @endunless
                    </div>
                </div>
            @endif
            @if (session('success'))
                <div class="mb-4 rounded-lg bg-green-100 border border-green-300 text-green-800 px-4 py-3">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-lg bg-red-100 border border-red-300 text-red-800 px-4 py-3">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-100 border border-red-300 text-red-800 px-4 py-3">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    (() => {
        const sb = document.getElementById('sidebar');
        const ov = document.getElementById('overlay');
        const nav = document.getElementById('sbNav');
        const isOpen = () => !sb.classList.contains('-translate-x-full');
        const open = () => {
            sb.classList.remove('-translate-x-full');
            ov.classList.remove('hidden');
            document.body.classList.add('overflow-hidden', 'lg:overflow-auto'); // peeche ka page na hile
            nav?.querySelector('.nav-link.active')?.scrollIntoView({ block: 'center' });
        };
        const close = () => {
            sb.classList.add('-translate-x-full');
            ov.classList.add('hidden');
            document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        };
        document.getElementById('menuBtn')?.addEventListener('click', () => (isOpen() ? close() : open()));
        document.getElementById('sbClose')?.addEventListener('click', close);
        ov?.addEventListener('click', close);
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && isOpen()) close(); });
        // Menu link dabate hi band (naya page khulne tak drawer khula na dikhe)
        nav?.addEventListener('click', e => { if (e.target.closest('a') && window.innerWidth < 1024) close(); });
        // Phone ghuma kar / window badi karne par desktop size me atka state saaf
        window.addEventListener('resize', () => { if (window.innerWidth >= 1024) close(); });
        // Desktop par bhi active menu dikh jaye (lamba menu)
        if (window.innerWidth >= 1024) nav?.querySelector('.nav-link.active')?.scrollIntoView({ block: 'center' });
    })();
</script>

{{--
    📤 Facebook pe Share — personal profile ke liye (Page nahi hai to API se post nahi ho sakta).
    Har [data-fb-share] card box me MP4 mile to button lagta hai. Phone par Web Share API se video
    seedha Facebook app ke share screen me jaata hai; caption clipboard me copy hota hai (Facebook
    share se aaya text khud nahi bharta). Tap 1 = video + caption taiyaar, Tap 2 = share menu
    (iPhone Safari share sirf taaze tap par allow karta hai, lambe download ke baad nahi).
    PC par (ya jahan file-share support nahi / http): video download + caption copy + facebook.com.
--}}
<script>
(() => {
    const MP4 = /\.mp4(\?|#|$)/i;
    // Sirf phone/tablet par share menu. PC (Windows Edge/Chrome) ka share dialog me Facebook hota hi nahi,
    // isliye PC par hamesha download + caption copy + facebook.com wala raasta.
    const isMobile = (navigator.userAgentData && navigator.userAgentData.mobile)
        || /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); // iPadOS
    const canShareFiles = isMobile && (() => {
        try {
            return !!(navigator.canShare && navigator.canShare({ files: [new File([''], 'v.mp4', { type: 'video/mp4' })] }));
        } catch (e) { return false; }
    })();

    const toast = (msg, ms = 3500) => {
        let el = document.getElementById('fbShareToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'fbShareToast';
            el.className = 'fixed bottom-4 left-1/2 -translate-x-1/2 z-50 bg-slate-900 text-white text-sm rounded-lg px-4 py-2 shadow-lg max-w-[90vw] text-center';
            document.body.appendChild(el);
        }
        el.textContent = msg;
        el.style.display = 'block';
        clearTimeout(el._t);
        el._t = setTimeout(() => { el.style.display = 'none'; }, ms);
    };

    const copy = async (text) => {
        if (!text) return false;
        try { await navigator.clipboard.writeText(text); return true; } catch (e) {}
        // Purana tareeka (http / bina permission)
        const ta = document.createElement('textarea');
        ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        let ok = false;
        try { ok = document.execCommand('copy'); } catch (e) {}
        ta.remove();
        return ok;
    };

    const videoUrl = (cell) => {
        const a = [...cell.querySelectorAll('a[download]')].find(x => MP4.test(x.getAttribute('href') || ''));
        if (a) return a.href;
        const v = [...cell.querySelectorAll('video')].find(x => MP4.test(x.currentSrc || x.getAttribute('src') || ''));
        return v ? (v.currentSrc || v.src) : null;
    };

    const fileName = (url) => {
        try { return decodeURIComponent(new URL(url).pathname.split('/').pop()) || 'video.mp4'; }
        catch (e) { return 'video.mp4'; }
    };

    const getCaption = async (cell) => {
        try {
            const r = await fetch(cell.dataset.fbShare, { headers: { 'Accept': 'application/json' } });
            const d = await r.json();
            return d.caption || '';
        } catch (e) { return ''; }
    };

    const LABEL = '📤 Facebook pe Share';
    const setBtn = (btn, text, ready = false) => {
        btn.textContent = text;
        btn.classList.toggle('bg-blue-600', !ready);
        btn.classList.toggle('hover:bg-blue-700', !ready);
        btn.classList.toggle('bg-emerald-600', ready);
        btn.classList.toggle('hover:bg-emerald-700', ready);
    };

    async function onClick(btn, cell) {
        const url = videoUrl(cell);
        if (!url) { toast('Video nahi mila — pehle reel banao'); return; }

        // ---- Tap 2: sab taiyaar hai → share menu (taaze tap ke andar, koi await pehle nahi) ----
        if (btn._prep && btn._prep.url === url) {
            const { file, caption } = btn._prep;
            copy(caption);
            try {
                await navigator.share({ files: [file], text: caption });
                toast('✅ Facebook me caption box par long-press → Paste karein');
            } catch (e) {
                if (e.name !== 'AbortError') toast('⚠ Share nahi hua: ' + (e.message || e.name));
            }
            btn._prep = null;
            setBtn(btn, LABEL);
            return;
        }

        // ---- Fallback (PC / http): download + caption copy + Facebook kholo ----
        if (!canShareFiles) {
            const a = document.createElement('a');
            a.href = url; a.download = fileName(url);
            document.body.appendChild(a); a.click(); a.remove();
            btn.disabled = true; setBtn(btn, '⏳ Caption…');
            const ok = await copy(await getCaption(cell));
            btn.disabled = false; setBtn(btn, LABEL);
            toast((ok ? '✅ Video download + caption copy ho gaya. ' : '⬇ Video download ho gaya. ')
                + 'Facebook me "Photo/Video" se upload karke caption Paste karein.', 6000);
            setTimeout(() => window.open('https://www.facebook.com/', '_blank', 'noopener'), 600);
            return;
        }

        // ---- Tap 1: video file + caption taiyaar karo ----
        btn.disabled = true; setBtn(btn, '⏳ Video taiyaar ho raha hai…');
        try {
            const [blob, caption] = await Promise.all([
                fetch(url).then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.blob(); }),
                getCaption(cell),
            ]);
            const file = new File([blob], fileName(url), { type: 'video/mp4' });
            if (!navigator.canShare({ files: [file] })) throw new Error('Ye phone is video ko share nahi kar sakta');
            btn._prep = { url, file, caption };
            setBtn(btn, '✅ Taiyaar — ab dabao, Facebook chuno', true);
        } catch (e) {
            setBtn(btn, LABEL);
            toast('⚠ ' + (e.message || 'Video load nahi hua'));
        }
        btn.disabled = false;
    }

    function scan() {
        document.querySelectorAll('[data-fb-share]').forEach(cell => {
            if (cell.querySelector('.fb-share-btn') || !videoUrl(cell)) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fb-share-btn mt-1 w-full text-[11px] text-white font-bold rounded px-2 py-1.5';
            setBtn(btn, LABEL);
            btn.addEventListener('click', () => onClick(btn, cell));
            const mp4Link = [...cell.querySelectorAll('a[download]')].find(x => MP4.test(x.getAttribute('href') || ''));
            const anchor = mp4Link || cell.querySelector('.gen-reel');
            anchor ? anchor.after(btn) : cell.appendChild(btn);
        });
    }

    // "▶ Generate Reel" ke baad naya <video> aata hai — use bhi pakdo
    let queued = false;
    new MutationObserver(() => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; scan(); });
    }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['src'] });

    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', scan) : scan();
})();
</script>
@stack('scripts')
</body>
</html>
