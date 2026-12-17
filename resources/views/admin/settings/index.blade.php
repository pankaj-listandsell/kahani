@extends('layouts.admin')
@section('title', 'Settings')

@section('content')
<div class="max-w-2xl space-y-6">

    {{-- Profile --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-4">👤 Profile</h2>
        <form method="POST" action="{{ route('admin.settings.profile') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium mb-1">Name</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-rose-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Email (login)</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-rose-400 focus:outline-none">
            </div>
            <button class="bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg px-5 py-2.5">Save Profile</button>
        </form>
    </div>

    {{-- Password --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-4">🔒 Change Password</h2>
        <form method="POST" action="{{ route('admin.settings.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium mb-1">Current Password</label>
                <input type="password" name="current_password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-rose-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">New Password</label>
                <input type="password" name="password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-rose-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Confirm New Password</label>
                <input type="password" name="password_confirmation" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-rose-400 focus:outline-none">
            </div>
            <button class="bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg px-5 py-2.5">Change Password</button>
        </form>
    </div>

    {{-- Gemini AI Keys (Multi-key rotation) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-1">🤖 Gemini AI Keys (Multi-Key Rotation)</h2>
        <p class="text-sm text-slate-500 mb-3">
            Ek ya zyada Gemini API keys daalein (comma ya nayi line se alag karein). Pehli key ki limit khatam (429) hone par apne-aap agli key chalegi.
            Khaali chhodne par <code>.env</code> wali default key use hoti hai.
        </p>

        @if ($geminiSource === 'user')
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800">
                ✓ <b>Aapki saved keys active hain ({{ count($geminiUserMask) }}):</b>
                <span class="font-mono">{{ implode(', ', $geminiUserMask) }}</span>
            </div>
        @elseif ($geminiSource === 'env')
            <div class="mb-4 rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700">
                🌐 <b>Abhi <code>.env</code> default use ho rahi hai</b> ({{ $geminiEnvCount }} key{{ $geminiEnvCount > 1 ? 's' : '' }}). Apni alag keys chahiye to neeche daalein.
            </div>
        @else
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800">
                ⚠️ Koi Gemini API key set nahi (na Settings me, na <code>.env</code> me). Free key:
                <a href="https://aistudio.google.com/apikey" target="_blank" class="underline">aistudio.google.com/apikey</a>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.geminikeys') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <textarea name="gemini_api_key" rows="3" maxlength="5000"
                      placeholder="AIzaSy...1, AIzaSy...2&#10;ya har line me ek key"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-rose-400 focus:outline-none"></textarea>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg px-5 py-2 text-sm">
                    Save Keys
                </button>
                @if ($geminiSource === 'user')
                    <button type="submit" name="clear" value="1"
                            onclick="return confirm('Saved Gemini keys hata kar .env default use karna hai?')"
                            class="border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium rounded-lg px-4 py-2 text-sm">
                        Use .env Default
                    </button>
                @endif
            </div>
        </form>
    </div>

    {{-- Microsoft Edge Neural TTS (Free Unlimited Natural Voices) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-1">🎙 Voice Engine (Gemini + Microsoft Edge Neural TTS)</h2>
        <p class="text-sm text-slate-500 mb-3">
            Gemini ki daily TTS limit khatam hone par ab purani robotic Google Translate voice ki jagah
            <b>Microsoft Edge Neural TTS</b> (Hindi Madhur/Swara, Gujarati Niranjan/Dhwani, Indian English) chalegi — bilkul free aur unlimited!
        </p>

        @if ($edgeTtsReady ?? false)
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800">
                ✓ <b>Microsoft Edge Neural TTS ready hai</b> (<code>msedge-tts</code> via Node.js).
            </div>
        @else
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800 space-y-1">
                <div>⚠️ <b>Edge Neural TTS server par install nahi hai:</b> <code>node_modules/msedge-tts</code> missing hai.</div>
                <div>Server SSH / terminal me project folder ke andar <code>npm install msedge-tts</code> chalayein (Node.js 18+ hona chahiye).</div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.ttsprovider') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <select name="tts_provider" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-400 focus:outline-none font-medium">
                <option value="edge" @selected(($ttsProvider ?? 'edge') === 'edge')>🎙 Edge Neural TTS (Default · 100% Free Unlimited Natural Voices)</option>
                <option value="auto" @selected(($ttsProvider ?? 'edge') === 'auto')>⚡ Smart Auto: Pehle Gemini TTS → Limit khatam ho to Edge Neural TTS</option>
                <option value="gemini" @selected(($ttsProvider ?? 'edge') === 'gemini')>🤖 Gemini TTS Only (Edge fallback band)</option>
            </select>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-lg px-5 py-2 text-sm">
                    Save Voice Mode
                </button>
                <button type="submit" name="clear_cache" value="1"
                        onclick="return confirm('Purani saved TTS voice files delete karni hain taaki nayi natural voice bane?')"
                        class="border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium rounded-lg px-4 py-2 text-sm">
                    Clear Cached Voices
                </button>
            </div>
        </form>
    </div>

    {{-- Cloudflare Workers AI (Cover Images) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-1">☁️ Cloudflare Workers AI (Cover Images)</h2>
        <p class="text-sm text-slate-500 mb-3">
            Story ke 9:16 AI cover images banane ke liye Account ID aur Workers AI API Token daalein (roz 10,000 Neurons free).
            Khaali chhodne par <code>.env</code> wali default values use hoti hain.
        </p>

        @if ($cfSource === 'user')
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800">
                ✓ <b>Aapke Cloudflare credentials active hain:</b>
                Account <span class="font-mono">{{ $cfAccountMask }}</span> · Token <span class="font-mono">{{ $cfTokenMask }}</span>
            </div>
        @elseif ($cfSource === 'env')
            <div class="mb-4 rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700">
                🌐 <b>Abhi <code>.env</code> default use ho rahi hai.</b> Apne alag Cloudflare credentials chahiye to neeche daalein.
            </div>
        @else
            <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800">
                ⚠️ Cloudflare credentials set nahi (na Settings me, na <code>.env</code> me) — cover AI Pollinations backup try karega.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.cloudflare') }}" class="space-y-3">
            @csrf
            @method('PUT')
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium mb-1">Account ID</label>
                    <input type="text" name="cf_account_id" maxlength="120" required
                           placeholder="32-char Cloudflare Account ID"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-rose-400 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Workers AI API Token</label>
                    <input type="password" name="cf_api_token" maxlength="500" required
                           placeholder="Cloudflare API Token"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-rose-400 focus:outline-none">
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg px-5 py-2 text-sm">
                    Save Cloudflare
                </button>
                @if ($cfSource === 'user')
                    <button type="submit" name="clear" value="1" formnovalidate
                            onclick="return confirm('Saved Cloudflare credentials hata kar .env default use karna hai?')"
                            class="border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium rounded-lg px-4 py-2 text-sm">
                        Use .env Default
                    </button>
                @endif
            </div>
        </form>
    </div>

    {{-- Quiz caption --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-1">🎯 Quiz Caption (default)</h2>
        <p class="text-sm text-slate-500 mb-4">
            Yahan kuch likhoge to har quiz post par <b>yahi</b> caption jaayega.
            Khaali chhod do to AI har sawaal ke liye alag hook line banayega.
            Hashtags dono case me apne aap neeche jud jaate hain.
        </p>
        <form method="POST" action="{{ route('admin.settings.quizcaption') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <textarea name="quiz_caption" rows="5" maxlength="1000"
                      placeholder="&#10;🎯 રોજ એક નવો GK સવાલ&#10;&#10;👇 તમારો જવાબ કોમેન્ટમાં લખો&#10;🔔 Follow for daily GK — GPSC | Talati | Bin Sachivalay"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-violet-400 focus:outline-none">{{ \App\Models\Setting::getFor(auth()->id(), 'quiz_caption', '') }}</textarea>
            <p class="text-xs text-slate-400">
                ⚠️ Sawaal aur jawab caption me jaan-boojh kar nahi jaate — jawab reel ke andar
                dikhta hai, taaki log guess karke comment karein.
            </p>
            <button class="bg-violet-600 hover:bg-violet-700 text-white font-medium rounded-lg px-5 py-2.5">Save Caption</button>
        </form>
    </div>

    {{-- Reel end "Follow karo" outro --}}
    @php
        $uid = auth()->id();
        $o = fn ($k, $d = '') => \App\Models\Setting::getFor($uid, 'reel_outro_' . $k, $d);
        $outroImg = $o('image') ? \Illuminate\Support\Facades\Storage::disk('public')->url($o('image')) : null;
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold mb-1">🔔 Reel ke end me "Follow karo"</h2>
        <p class="text-sm text-slate-500 mb-4">
            ON karoge to har nayi reel (Instagram, Facebook, YouTube) ke aakhir me ye card 2-3 second dikhega,
            voice line ke saath. Reel dekhne wale ko seedha follow karne ka ishara milta hai.
        </p>

        <div class="grid sm:grid-cols-2 gap-5">
            <div class="space-y-3">
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" id="oEnabled" class="rounded" @checked($o('enabled', '0') === '1')> Outro ON
                </label>
                <div>
                    <label class="block text-xs font-medium mb-1">Badi line</label>
                    <input id="oHeadline" maxlength="120" value="{{ $o('headline', 'આવી વાતો રોજ જોવી છે?') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Chhoti line</label>
                    <input id="oSub" maxlength="120" value="{{ $o('sub', 'અત્યારે જ Follow કરો 👇') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Page ka naam / handle</label>
                    <input id="oHandle" maxlength="60" value="{{ $o('handle') }}" placeholder="@aapka.page"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Voice line (AI bolega — khaali = bina voice)</label>
                    <input id="oVoice" maxlength="200" value="{{ $o('voice', 'આવી વધુ વાતો માટે, અત્યારે જ ફોલો કરો!') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Kitne second (voice lambi ho to apne aap badhega)</label>
                    <select id="oSeconds" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (['2.5', '3', '4', '5'] as $s)
                            <option value="{{ $s }}" @selected($o('seconds', '3') === $s)>{{ $s }} sec</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="oSave" class="bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg px-5 py-2.5">Save Outro</button>
                <p id="oMsg" class="text-sm"></p>
            </div>
            <div>
                <canvas id="oCanvas" width="1080" height="1920" class="w-full max-w-[240px] mx-auto rounded-lg border border-slate-200"></canvas>
                @if ($outroImg)
                    <p class="text-xs text-slate-400 text-center mt-2">Saved: <a href="{{ $outroImg }}" target="_blank" class="underline">abhi wala card</a></p>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
@include('admin.partials._canvas_kit')
<script>
(() => {
    const K = window.CanvasKit;
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const $ = id => document.getElementById(id);
    const cv = $('oCanvas'), ctx = cv.getContext('2d');
    const EMOJI = '"Segoe UI Emoji", "Apple Color Emoji", "Noto Color Emoji"';

    function roundRect(x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    async function draw() {
        await K.ensureFonts();
        K.reset(ctx);
        const W = 1080, H = 1920;

        const g = ctx.createLinearGradient(0, 0, W, H);
        g.addColorStop(0, '#4c1d95');
        g.addColorStop(0.55, '#be185d');
        g.addColorStop(1, '#f59e0b');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);

        // halke gol dhabbe
        ctx.fillStyle = 'rgba(255,255,255,0.07)';
        [[160, 260, 220], [930, 560, 260], [180, 1650, 280], [960, 1700, 160]].forEach(([x, y, r]) => {
            ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.fill();
        });

        // bell
        ctx.fillStyle = 'rgba(255,255,255,0.18)';
        ctx.beginPath(); ctx.arc(W / 2, 520, 150, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.font = `150px ${EMOJI}`;
        ctx.fillText('🔔', W / 2, 530);

        // badi line
        ctx.fillStyle = '#ffffff';
        ctx.shadowColor = 'rgba(0,0,0,0.35)'; ctx.shadowBlur = 18;
        const head = K.fit(ctx, $('oHeadline').value, { maxW: 900, maxH: 330, size: 96, minSize: 54, lineHeight: 1.3 });
        K.drawLines(ctx, head.lines, W / 2, 860, head.size * 1.3);
        ctx.shadowBlur = 0;

        // chhoti line
        ctx.fillStyle = '#fde68a';
        const sub = K.fit(ctx, $('oSub').value, { maxW: 900, maxH: 160, size: 62, minSize: 40, lineHeight: 1.3 });
        K.drawLines(ctx, sub.lines, W / 2, 1150, sub.size * 1.3);

        // Follow button
        ctx.shadowColor = 'rgba(0,0,0,0.3)'; ctx.shadowBlur = 30;
        ctx.fillStyle = '#ffffff';
        roundRect(W / 2 - 300, 1300, 600, 150, 75);
        ctx.fill();
        ctx.shadowBlur = 0;
        ctx.fillStyle = '#be185d';
        ctx.font = 'bold 76px "Segoe UI", Arial, sans-serif';
        ctx.fillText('+ FOLLOW', W / 2, 1378);

        // pointing hand
        ctx.font = `110px ${EMOJI}`;
        ctx.fillText('👆', W / 2 + 250, 1530);

        // handle
        const handle = $('oHandle').value.trim();
        if (handle) {
            ctx.fillStyle = '#ffffff';
            K.fitOneLine(ctx, handle, 900, 58, 32);
            ctx.fillText(handle, W / 2, 1680);
        }
    }

    ['oHeadline', 'oSub', 'oHandle'].forEach(id => $(id).addEventListener('input', draw));
    draw();

    $('oSave').addEventListener('click', async () => {
        const btn = $('oSave'), msg = $('oMsg');
        btn.disabled = true; msg.textContent = 'Save ho raha hai…'; msg.className = 'text-sm text-slate-500';
        try {
            await draw();
            const r = await fetch(@json(route('admin.settings.reeloutro')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    enabled: $('oEnabled').checked,
                    headline: $('oHeadline').value, sub: $('oSub').value, handle: $('oHandle').value,
                    voice: $('oVoice').value, seconds: $('oSeconds').value,
                    image: cv.toDataURL('image/png'),
                }),
            });
            const d = await r.json();
            if (!d.ok) throw new Error(K.saveError(d));
            msg.textContent = $('oEnabled').checked ? '✅ Save ho gaya — ab nayi reels ke end me ye dikhega.' : '✅ Save ho gaya (outro OFF hai).';
            msg.className = 'text-sm text-emerald-600';
        } catch (e) {
            msg.textContent = '❌ ' + e.message; msg.className = 'text-sm text-rose-600';
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>
@endpush
