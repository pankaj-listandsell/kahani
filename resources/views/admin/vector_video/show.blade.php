@extends('layouts.admin')
@section('title', $story->title)

@section('content')
<div class="max-w-5xl">
    <a href="{{ route('admin.vector_video.index') }}" class="text-sm text-slate-500 hover:text-orange-700">← 🎨 Vector Video Studio</a>

    <div class="flex items-start justify-between gap-4 mt-2 mb-6 flex-wrap">
        <div>
            <h2 class="text-xl font-bold">{{ $story->title }}</h2>
            <p class="text-slate-500 mt-1 text-sm">{{ $cards->count() }} video · {{ ucfirst($story->status) }}</p>
        </div>
        <form method="POST" action="{{ route('admin.vector_video.destroy', $story) }}" onsubmit="return confirm('Poori collection (saari videos) delete karein?')">
            @csrf @method('DELETE')
            <button class="px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50 text-sm">🗑 Delete</button>
        </form>
    </div>

    <div class="mb-6">@include('admin.partials._reel_settings')</div>

    @if ($cards->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">Koi video nahi.</div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
            @foreach ($cards as $card)
                @php
                    $mp4 = \App\Support\PrebuiltReel::path($card);
                    $hasCover = $card->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($card->image_path);
                @endphp
                <div data-fb-share="{{ route('admin.cards.share_caption', $card) }}" class="bg-white rounded-xl border border-slate-200 p-2">
                    <p class="text-[11px] font-medium text-orange-700 line-clamp-2 mb-1">🎬 {{ \Illuminate\Support\Str::limit(strtok((string) $card->text, "\n"), 70) }}</p>
                    @if ($mp4)
                        <video controls playsinline preload="none" class="w-full rounded-lg border border-slate-100"
                               @if ($hasCover) poster="{{ asset('storage/' . $card->image_path) }}" @endif src="{{ asset('storage/' . $mp4) }}"></video>
                    @else
                        <img src="{{ asset('storage/' . $card->image_path) }}" class="w-full rounded-lg border border-slate-100" alt="Card">
                    @endif
                    <div class="flex items-center justify-center gap-2 mt-2 text-xs">
                        <span class="{{ $card->isPosted() ? '' : 'opacity-25 grayscale' }}" title="Instagram">📸</span>
                        <span class="{{ $card->isYtPosted() ? '' : 'opacity-25 grayscale' }}" title="YouTube">▶️</span>
                        <span class="{{ $card->isFbPosted() ? '' : 'opacity-25 grayscale' }}" title="Facebook">📘</span>
                    </div>
                    @if ($mp4)
                        <div class="flex items-center justify-center gap-3 mt-2 text-[11px] font-medium text-orange-700">
                            <a href="{{ asset('storage/' . $mp4) }}" download class="hover:underline">⬇ Video</a>
                            @if ($card->image_path)
                                <a href="{{ asset('storage/' . $card->image_path) }}" download class="rc-cover-link hover:underline {{ $hasCover ? '' : 'hidden' }}">⬇ Cover</a>
                            @endif
                        </div>
                        @include('admin.partials._reel_cover_actions', ['card' => $card, 'hasCover' => $hasCover])
                    @endif
                    <form method="POST" action="{{ route('admin.cards.destroy', $card) }}" onsubmit="return confirm('Ye video delete karein?')">
                        @csrf @method('DELETE')
                        <button class="w-full text-[11px] text-red-600 hover:bg-red-50 rounded px-2 py-1 mt-1 font-semibold">🗑 Remove</button>
                    </form>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-400 mt-4">🎬 = animation wali video (awaaz video me hi hai). Auto-post inhe reel ki tarah post karta hai. Icon highlight = post ho chuka.</p>
    @endif
</div>
@endsection
