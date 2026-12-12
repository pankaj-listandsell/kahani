{{-- Posting pages (Instagram / Facebook / YouTube) ka chhota card thumbnail.
     Video card ka cover delete ho gaya ho to tooti image ki jagah video ka pehla frame dikhao. --}}
@php
    $thumbDisk = \Illuminate\Support\Facades\Storage::disk('public');
    $thumbHasImg = $card->image_path && $thumbDisk->exists($card->image_path);
    $thumbMp4 = $thumbHasImg ? null : \App\Support\PrebuiltReel::path($card);
@endphp
@if ($thumbHasImg)
    <img src="{{ asset('storage/' . $card->image_path) }}" class="h-28 w-28 object-cover rounded-lg border border-slate-200" alt="">
@elseif ($thumbMp4)
    <div class="relative h-28 w-28" title="Cover nahi hai — video ka pehla frame">
        <video src="{{ asset('storage/' . $thumbMp4) }}#t=0.5" preload="metadata" muted playsinline
               class="h-28 w-28 object-cover rounded-lg border border-slate-200 bg-slate-100"></video>
        <span class="absolute bottom-1 left-1 text-[9px] font-semibold bg-black/60 text-white rounded px-1">🎬 No cover</span>
    </div>
@else
    <div class="h-28 w-28 flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-slate-400">
        <span class="text-2xl">🖼</span>
        <span class="text-[10px] mt-1">Image nahi mili</span>
    </div>
@endif
