@extends('layouts.admin')
@section('title', '🎞️ Admin Video Vault')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-slate-900 via-indigo-900 to-purple-900 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-amber-400/20 text-amber-200 border border-amber-300/30 rounded-full text-xs font-bold uppercase tracking-wider mb-2">🔒 Admin Only · Private Reels Vault</span>
                <h1 class="text-2xl font-bold">Admin Video Vault ({{ $reels->count() }})</h1>
                <p class="text-indigo-200 text-sm mt-1">Yahan sirf Admin ko dikhne wali ready Reels save hoti hain — 1-click me MP4 video aur Cover download karein, aur Caption + Hashtags copy karke Instagram par post karein.</p>
            </div>
            <button type="button" onclick="document.getElementById('uploadBox').classList.toggle('hidden')"
                    class="bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold px-5 py-2.5 rounded-xl shadow transition shrink-0">
                ➕ Nayi Video Upload Karein
            </button>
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

    {{-- Upload Form --}}
    <form id="uploadBox" method="POST" action="{{ route('admin.custom_reels.store') }}" enctype="multipart/form-data"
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

    {{-- Video Grid --}}
    @if ($reels->isEmpty())
        <div class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
            <span class="text-4xl block mb-2">🎞️</span>
            <p class="font-bold text-slate-600">Abhi Vault me koi video nahi hai</p>
            <p class="text-xs mt-1">Upar "Nayi Video Upload Karein" se apni MP4 + Cover + Caption save karein.</p>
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
                        <form method="POST" action="{{ route('admin.custom_reels.destroy', $card) }}" onsubmit="return confirm('Is video ko Vault se delete karein?')">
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
                            <a href="{{ route('admin.custom_reels.download_video', $card) }}"
                               class="flex-1 text-center text-xs font-bold bg-indigo-700 hover:bg-indigo-800 text-white py-2 px-3 rounded-lg transition">
                                ⬇️ Download Video
                            </a>
                        @endif
                        @if ($r['cover_url'])
                            <a href="{{ route('admin.custom_reels.download_cover', $card) }}"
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
                            <form method="POST" action="{{ route('admin.custom_reels.update', $card) }}" class="mt-2 space-y-2">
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
</script>
@endpush
@endsection
