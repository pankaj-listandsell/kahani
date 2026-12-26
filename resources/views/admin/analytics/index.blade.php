@extends('layouts.admin')
@section('title', 'Social Media Analytics & Performance')

@php
    $typeLabels = [
        'story' => '📖 Kahani', 'shayari' => '✍️ Shayari', 'joke' => '😂 Jokes', 'quote' => '💬 Quotes',
        'status' => '📱 Status', 'fact' => '🤯 Facts', 'ukhana' => '🧩 Ukhana', 'quiz' => '🎯 Quiz',
        'yoga' => '🧘 Yoga', 'puzzle' => '🔍 Puzzle', 'mind_reader' => '🔮 Mind Reader',
        'this_or_that' => '⚖️ This or That', 'name_secret' => '🔤 Name Secrets',
        'janm_mahina' => '🎂 Janm Mahina', 'varshphal' => '🔮 Varshphal', 'toon_katha' => '🎬 Animated Katha', 'constable_guide' => '👮 Constable Jaankari', 'constable_motivation' => '💪 Constable Motivation', 'growth_tips' => '📈 Growth Tips', 'rashi_yog' => '🪐 Rashi Yog', 'khaas_din' => '📅 Khaas Din', 'vector_video' => '🎨 Vector Video', 'vastu' => '🏠 Vastu',
    ];
    $n = fn ($v) => number_format((int) $v);
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-violet-600 to-indigo-700 rounded-2xl p-6 text-white shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">📊 Performance</span>
                <h1 class="text-2xl font-bold">Social Reach &amp; Audience Insights</h1>
                <p class="text-violet-100 text-sm mt-1">
                    Instagram / YouTube ke asli numbers (pichhle 60 din ke posts, har 6 ghante update).
                    @if ($lastFetched)
                        Last update: {{ $lastFetched->diffForHumans() }}.
                    @else
                        Abhi tak data nahi aaya — "Abhi update karo" dabao.
                    @endif
                </p>
            </div>
            <form method="POST" action="{{ route('admin.analytics.refresh') }}" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='⏳ Update ho raha hai…'">
                @csrf
                <button class="bg-white text-indigo-700 font-bold px-4 py-2.5 rounded-xl shadow hover:bg-indigo-50 transition whitespace-nowrap">🔄 Abhi update karo</button>
            </form>
        </div>
    </div>

    {{-- Followers ka roz ka badhaav --}}
    @include('admin.partials._followers', ['chart' => true])

    {{-- Totals --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider">Total Published</span><span class="text-lg">📢</span>
            </div>
            <p class="text-3xl font-extrabold text-slate-800">{{ $n($counts['total_posts']) }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $counts['ig_posts'] }} IG • {{ $counts['yt_posts'] }} YT • {{ $counts['fb_posts'] }} FB</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider">Views</span><span class="text-lg">👁️</span>
            </div>
            <p class="text-3xl font-extrabold text-indigo-600">{{ $n($totals['ig']['views'] + $totals['yt']['views'] + $totals['fb']['views']) }}</p>
            <p class="text-xs text-slate-400 mt-1">IG {{ $n($totals['ig']['views']) }} • YT {{ $n($totals['yt']['views']) }} • FB {{ $n($totals['fb']['views']) }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider">Likes</span><span class="text-lg">❤️</span>
            </div>
            <p class="text-3xl font-extrabold text-rose-600">{{ $n($totals['ig']['likes'] + $totals['yt']['likes'] + $totals['fb']['likes']) }}</p>
            <p class="text-xs text-slate-400 mt-1">IG {{ $n($totals['ig']['likes']) }} • YT {{ $n($totals['yt']['likes']) }} • FB {{ $n($totals['fb']['likes']) }}</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-bold uppercase tracking-wider">Comments / Saves / Shares</span><span class="text-lg">💬</span>
            </div>
            <p class="text-3xl font-extrabold text-amber-600">{{ $n($totals['ig']['comments'] + $totals['yt']['comments'] + $totals['fb']['comments']) }}</p>
            <p class="text-xs text-slate-400 mt-1">IG saves {{ $n($totals['ig']['saves']) }} • shares {{ $n($totals['ig']['shares'] + $totals['fb']['shares']) }}</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Studio wise --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold text-slate-800 text-sm mb-1">🏆 Kaunsa content sabse achha chal raha hai</h2>
            <p class="text-[11px] text-slate-400 mb-3">Har post ke average views aur interactions (likes + comments + saves + shares).</p>
            @if ($byType->isEmpty())
                <p class="text-sm text-slate-400 py-6 text-center">Abhi data nahi — "Abhi update karo" dabao.</p>
            @else
                @php $maxViews = max(1, $byType->max('avg_views')); @endphp
                <div class="space-y-2.5">
                    @foreach ($byType as $row)
                        <div class="text-xs">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-semibold text-slate-700">{{ $typeLabels[$row['name']] ?? ucfirst($row['name']) }} <span class="text-slate-400 font-normal">({{ $row['posts'] }} posts)</span></span>
                                <span class="text-slate-600"><b>{{ $n($row['avg_views']) }}</b> views • <b>{{ $row['avg_interactions'] }}</b> interactions / post</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-2 bg-gradient-to-r from-violet-500 to-indigo-600" style="width: {{ round($row['avg_views'] / $maxViews * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Best time + language --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h3 class="font-bold text-slate-800 text-sm mb-1">⏰ Best Time to Post</h3>
                <p class="text-[11px] text-slate-400 mb-3">Aapke IG posts — kis ghante post kiye gaye posts ko sabse zyada views mile.</p>
                @if ($bestHours->isEmpty())
                    <p class="text-xs text-slate-400">Abhi kaafi data nahi — har ghante ke kam se kam 2 posts chahiye.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($bestHours as $h)
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 text-xs flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $h['time'] }}</span>
                                <span class="text-slate-500">{{ $n($h['avg_views']) }} views • {{ $h['posts'] }} posts</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- 🎯 Best time auto-post: har platform ke chune hue ghante --}}
                <div class="mt-4 pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">🎯 Best time auto-post</p>
                    @foreach ($bestTime as $bt)
                        <div class="text-xs">
                            <span class="font-semibold text-slate-700">{{ $bt['name'] }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $bt['enabled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $bt['enabled'] ? 'ON' : 'OFF' }}</span>
                            <span class="block text-slate-500">
                                {{ $bt['enabled'] ? 'Aaj ke slot' : 'ON karne par' }}: <b>{{ implode(', ', $bt['hours']) }}</b>
                                <span class="text-slate-400">({{ $bt['sample'] }} posts se)</span>
                            </span>
                            @if ($bt['proven'])
                                <span class="block text-slate-400">
                                    Asli data:
                                    @foreach ($bt['proven'] as $h)
                                        {{ $h['time'] }} ({{ number_format($h['rel'], 1) }}×, {{ $h['posts'] }} posts)@if (! $loop->last), @endif
                                    @endforeach
                                </span>
                            @endif
                        </div>
                    @endforeach
                    <p class="text-[11px] text-slate-400">× = us ghante ke posts apne jaise posts ke average se kitna guna chale. ON / OFF har platform ke Auto Post settings me hai.</p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h3 class="font-bold text-slate-800 text-sm mb-3">🌐 Language</h3>
                @forelse ($byLanguage as $row)
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-50">
                        <span class="font-medium text-slate-700">{{ ucfirst($row['name']) }} <span class="text-slate-400">({{ $row['posts'] }})</span></span>
                        <span class="text-slate-600">{{ $n($row['avg_views']) }} views / post</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Abhi data nahi.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ⏱ Watch time + retention --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="font-bold text-slate-800 text-sm mb-1">⏱ Log kitna dekhte hain, kahan chhodte hain</h2>
        <p class="text-[11px] text-slate-400 mb-3">Average watch time har platform se; "kahan chhodte hain" wala graph sirf YouTube deta hai (video 3 din purana hone ke baad).</p>

        @if ($ytWatch && $ytWatch['state'] === 'scope')
            <div class="mb-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs px-3 py-2 flex items-center justify-between gap-3 flex-wrap">
                <span>YouTube ka watch time dekhne ke liye channel ko nayi permission chahiye.</span>
                <a href="{{ route('admin.youtube.index') }}" class="font-semibold text-amber-800 underline">YouTube page → "🔁 Nayi permission do"</a>
            </div>
        @elseif ($ytWatch && $ytWatch['state'] === 'error')
            <div class="mb-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-xs px-3 py-2">
                YouTube watch time nahi aaya — Google ka jawab: "{{ \Illuminate\Support\Str::limit($ytWatch['error'], 220) }}"
                <span class="block text-red-700/80 mt-0.5">"has not been used" / "disabled" likha ho to Google Cloud project me <b>YouTube Analytics API</b> Enable karo.</span>
            </div>
        @endif

        @if (! $watch['platforms'])
            <p class="text-sm text-slate-400 py-4 text-center">Abhi watch time ka data nahi — "Abhi update karo" dabao (Reels / videos post hone ke baad aata hai).</p>
        @else
            <div class="grid sm:grid-cols-3 gap-3 mb-4">
                @foreach ($watch['platforms'] as $p)
                    <div class="rounded-lg bg-slate-50 border border-slate-100 p-3">
                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ $p['name'] }}</p>
                        <p class="text-2xl font-extrabold text-slate-800">{{ $p['seconds'] }}<span class="text-sm font-semibold text-slate-400"> sec</span></p>
                        <p class="text-[11px] text-slate-400">average dekha{{ $p['percent'] !== null ? ' • video ka ' . $p['percent'] . '%' : '' }} • {{ $p['posts'] }} videos</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($watch['curves']->isNotEmpty())
            <div class="grid md:grid-cols-2 gap-3">
                @foreach ($watch['curves'] as $c)
                    @php
                        $m = $c['metric']; $f = $c['facts']; $len = $m->videoSeconds();
                        $at = fn (int $pct) => $len ? ' (' . (int) round($len * $pct / 100) . ' sec par)' : '';
                    @endphp
                    <div class="rounded-lg border border-slate-200 p-3 text-xs">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800 truncate">{{ \Illuminate\Support\Str::limit(\App\Support\ContentInsights::hookOf($m->card) ?: $m->card->part->story->title, 60) }}</p>
                                <p class="text-slate-400">{{ $n($m->views) }} views{{ $m->avg_watch_seconds ? ' • avg ' . round($m->avg_watch_seconds) . ' sec' : '' }}{{ $m->avg_watch_percent ? ' (' . round($m->avg_watch_percent) . '%)' : '' }}</p>
                            </div>
                            <svg viewBox="0 0 160 44" class="w-40 h-11 shrink-0" preserveAspectRatio="none" role="img" aria-label="Retention graph">
                                <line x1="0" y1="22" x2="160" y2="22" stroke="#e2e8f0" stroke-dasharray="3 3"/>
                                <polyline points="{{ $c['points'] }}" fill="none" stroke="#4f46e5" stroke-width="2"/>
                            </svg>
                        </div>
                        @if ($f)
                            <ul class="mt-2 space-y-0.5 text-slate-600">
                                <li>🎣 Shuru ke 3 sec ke baad <b>{{ $f['hook'] }}%</b> log bache{{ $f['hook'] < 60 ? ' — hook kamzor hai' : '' }}</li>
                                <li>
                                    @if ($f['half_at'] === null) 👏 Aadhe se zyada log ant tak dekhte hain
                                    @else ✂️ Aadhe log video ke <b>{{ $f['half_at'] }}%</b>{{ $at($f['half_at']) }} tak ja chuke hote hain @endif
                                </li>
                                @if ($f['drop_loss'] >= 5)
                                    <li>📉 Sabse bada girav <b>{{ $f['drop_at'] }}%</b>{{ $at($f['drop_at']) }} — wahan {{ $f['drop_loss'] }}% log gaye</li>
                                @endif
                            </ul>
                        @endif
                        @if ($m->permalink)
                            <a href="{{ $m->permalink }}" target="_blank" rel="noopener" class="inline-block mt-1 text-indigo-600 hover:underline font-semibold">Dekho ↗</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 🧠 Kya chal raha hai --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="font-bold text-slate-800 text-sm mb-1">🧠 Kya chal raha hai — hook, lambai, awaaz</h2>
        <p class="text-[11px] text-slate-400 mb-3">
            Aapke pichhle 90 din ke {{ $insights['posts'] }} posts se. <b>×</b> = apne hi type ke posts ke average se kitna guna (1.0× = barabar).
            Smart Pick achhe andaaz wale cards ko zyada mauka deta hai, aur AI caption / Pandit Studio ka hook inhi top posts se seekhta hai.
        </p>
        @if (! $insights['dimensions'])
            <p class="text-sm text-slate-400 py-4 text-center">Abhi tulna layak data nahi — har group me kam se kam 3 posts chahiye (post 1 din purana hone ke baad gina jaata hai).</p>
        @else
            <div class="grid md:grid-cols-2 gap-5">
                @foreach ($insights['dimensions'] as $dim)
                    @php $maxRel = max(1, max(array_column($dim['buckets'], 'rel'))); @endphp
                    <div>
                        <h3 class="font-semibold text-slate-700 text-xs mb-2">{{ $dim['title'] }}</h3>
                        <div class="space-y-2">
                            @foreach ($dim['buckets'] as $b)
                                <div class="text-xs">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="text-slate-700">{{ $b['label'] }}</span>
                                        <span class="shrink-0 {{ $b['rel'] >= 1.1 ? 'text-emerald-700 font-bold' : ($b['rel'] <= 0.9 ? 'text-red-600 font-semibold' : 'text-slate-600') }}">{{ number_format($b['rel'], 2) }}× <span class="font-normal text-slate-400">• {{ $b['posts'] }} posts</span></span>
                                    </div>
                                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-1.5 {{ $b['rel'] >= 1.1 ? 'bg-emerald-500' : ($b['rel'] <= 0.9 ? 'bg-red-400' : 'bg-slate-400') }}" style="width: {{ round($b['rel'] / $maxRel * 100) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($insights['top'])
            <h3 class="font-semibold text-slate-700 text-xs mt-5 mb-2">🏅 Sabse achhe hook (AI inhi se seekhta hai)</h3>
            <ol class="space-y-1 text-xs text-slate-700 list-decimal list-inside">
                @foreach ($insights['top'] as $r)
                    <li>
                        "{{ $r['hook'] }}"
                        <span class="text-slate-400">— {{ number_format($r['rel'], 1) }}× • {{ $n($r['views']) }} views • {{ strtoupper($r['platform']) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    {{-- Top posts --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="font-bold text-slate-800 text-sm mb-4">🔥 Top 10 Posts</h2>
        @if ($topPosts->isEmpty())
            <p class="text-sm text-slate-400 py-6 text-center">Abhi data nahi — "Abhi update karo" dabao.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 uppercase font-semibold">
                            <th class="pb-2.5">Post</th>
                            <th class="pb-2.5">Type</th>
                            <th class="pb-2.5 text-right">Views</th>
                            <th class="pb-2.5 text-right">Likes</th>
                            <th class="pb-2.5 text-right">Comments</th>
                            <th class="pb-2.5 text-right">Saves</th>
                            <th class="pb-2.5 text-right">Avg dekha</th>
                            <th class="pb-2.5 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($topPosts as $m)
                            @php $story = $m->card->part->story; @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 font-semibold text-slate-800 max-w-[220px] truncate">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $m->platform === 'yt' ? 'bg-red-100 text-red-700' : ($m->platform === 'fb' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700') }}">{{ strtoupper($m->platform) }}</span>
                                    {{ $story->title }}
                                </td>
                                <td class="py-2.5 text-slate-500">{{ $typeLabels[$story->type] ?? ucfirst((string) $story->type) }}</td>
                                <td class="py-2.5 text-right font-bold text-indigo-600">{{ $m->views !== null ? $n($m->views) : '—' }}</td>
                                <td class="py-2.5 text-right text-rose-600">{{ $m->likes !== null ? $n($m->likes) : '—' }}</td>
                                <td class="py-2.5 text-right text-amber-600">{{ $m->comments !== null ? $n($m->comments) : '—' }}</td>
                                <td class="py-2.5 text-right text-slate-600">{{ $m->saves !== null ? $n($m->saves) : '—' }}</td>
                                <td class="py-2.5 text-right text-slate-600 whitespace-nowrap">{{ $m->avg_watch_seconds ? round($m->avg_watch_seconds) . ' sec' . ($m->avg_watch_percent ? ' • ' . round($m->avg_watch_percent) . '%' : '') : '—' }}</td>
                                <td class="py-2.5 text-right">
                                    @if ($m->permalink)
                                        <a href="{{ $m->permalink }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline font-semibold">Dekho ↗</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Topics --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="font-bold text-slate-800 text-sm mb-3">🗂 Most Generated Topics</h3>
        @forelse ($categoryBreakdown as $cat)
            <div class="flex items-center justify-between text-xs py-1 border-b border-slate-50">
                <span class="font-medium text-slate-700 capitalize">🎯 {{ $cat->category }}</span>
                <span class="px-2 py-0.5 bg-violet-50 text-violet-700 font-bold rounded-full">{{ $cat->count }}</span>
            </div>
        @empty
            <p class="text-xs text-slate-400">No categories found.</p>
        @endforelse
    </div>
</div>
@endsection
