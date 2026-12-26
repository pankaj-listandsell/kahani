@extends('layouts.admin')
@section('title', 'AI Quota')

@php
    $n = fn ($v) => number_format((int) $v);
    // Bade token numbers chhote me: 12,34,567 → 1.2M
    $short = fn ($v) => $v >= 1000000 ? round($v / 1000000, 1) . 'M' : ($v >= 1000 ? round($v / 1000, 1) . 'K' : (string) (int) $v);
    $maxWeek = max(1, (int) $features->max(fn ($f) => $f['week']['requests']));
    $maxDay  = max(1, (int) $days->max('requests'));
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-sky-600 to-indigo-700 rounded-2xl p-6 text-white shadow-md">
        <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🤖 Gemini</span>
        <h1 class="text-2xl font-bold">AI Quota — aaj kitna chala, kahan limit lagi</h1>
        <p class="text-sky-100 text-sm mt-1">
            Google ki free limit roz <b>{{ $resetAt->format('h:i A') }}</b> par reset hoti hai (agli baar {{ $resetAt->diffForHumans() }}).
            Yahan "aaj" usi hisaab se gina jaata hai.
        </p>
    </div>

    {{-- Sach: limit ka number kahan se aata hai --}}
    <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm px-4 py-3">
        ℹ️ Google ye nahi batata ki kitni limit bachi hai. <b>"Roz ki limit"</b> wo number hai jo Google ne pichhli baar limit lagne par khud bataya,
        aur <b>"Bachi"</b> = wo limit − aaj ki safal requests (andaza). Jis key par abhi tak limit nahi lagi, uski limit "pata nahi" dikhegi.
    </div>

    {{-- Aaj ka jod --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Aaj ki requests</p>
            <p class="text-3xl font-extrabold text-slate-800">{{ $n($totals['requests']) }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $n($totals['ok']) }} safal</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Limit lagi (429)</p>
            <p class="text-3xl font-extrabold {{ $totals['limited'] ? 'text-red-600' : 'text-emerald-600' }}">{{ $n($totals['limited']) }}</p>
            <p class="text-xs text-slate-400 mt-1">itni baar Google ne mana kiya</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Doosri galtiyan</p>
            <p class="text-3xl font-extrabold text-amber-600">{{ $n($totals['errors']) }}</p>
            <p class="text-xs text-slate-400 mt-1">busy / timeout / galat key</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Tokens</p>
            <p class="text-3xl font-extrabold text-indigo-600">{{ $short($totals['tokens']) }}</p>
            <p class="text-xs text-slate-400 mt-1">aaj AI ne jitna padha + likha</p>
        </div>
    </div>

    {{-- Har key --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between gap-3 flex-wrap mb-1">
            <h2 class="font-bold text-slate-800 text-sm">🔑 Har key ka haal (aaj)</h2>
            <a href="{{ route('admin.settings.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Keys badlo / jodo →</a>
        </div>
        <p class="text-[11px] text-slate-400 mb-3">
            Keys {{ $keySource === 'user' ? 'aapki Settings se' : ($keySource === 'env' ? 'server ki .env se' : 'set nahi hain') }}.
            Ek hi Google project ki do keys ki limit ek hi hoti hai — alag limit ke liye alag Google account ki key jodo.
        </p>

        @forelse ($keys as $key)
            <div class="border border-slate-200 rounded-lg mb-3 overflow-hidden">
                <div class="bg-slate-50 px-3 py-2 flex items-center justify-between gap-2 flex-wrap text-sm">
                    <span class="font-semibold text-slate-800">
                        {{ $key['no'] ? 'Key ' . $key['no'] : 'Purani key' }}
                        <code class="text-xs text-slate-500 font-normal">{{ $key['mask'] }}</code>
                        @unless ($key['no'])
                            <span class="text-[11px] font-normal text-slate-400">(ab Settings me nahi)</span>
                        @endunless
                    </span>
                    <span class="text-xs text-slate-500">{{ $n($key['requests']) }} requests aaj</span>
                </div>
                @if ($key['models']->isEmpty())
                    <p class="px-3 py-3 text-xs text-slate-400">Aaj ye key abhi tak nahi chali.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 text-slate-400 uppercase font-semibold">
                                    <th class="px-3 py-2">Model</th>
                                    <th class="px-3 py-2 text-right">Safal</th>
                                    <th class="px-3 py-2 text-right">Roz ki limit</th>
                                    <th class="px-3 py-2">Bachi (andaza)</th>
                                    <th class="px-3 py-2 text-right">Limit lagi</th>
                                    <th class="px-3 py-2">Abhi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($key['models'] as $m)
                                    @php $pct = $m['limit'] ? min(100, round($m['ok'] / $m['limit'] * 100)) : null; @endphp
                                    <tr>
                                        <td class="px-3 py-2">
                                            <span class="font-semibold text-slate-800">{{ $m['model'] }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ $m['kind'] }}</span>
                                        </td>
                                        <td class="px-3 py-2 text-right font-bold text-slate-700">{{ $n($m['ok']) }}</td>
                                        <td class="px-3 py-2 text-right text-slate-600">
                                            @if ($m['limit'] === null) <span class="text-slate-400">pata nahi</span>
                                            @elseif ($m['limit'] === 0) <span class="text-red-600 font-semibold">0 (free me band)</span>
                                            @else {{ $n($m['limit']) }} @endif
                                        </td>
                                        <td class="px-3 py-2 min-w-[140px]">
                                            @if ($m['left'] === null)
                                                <span class="text-slate-400">—</span>
                                            @else
                                                <span class="font-bold {{ $m['left'] === 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $n($m['left']) }}</span>
                                                @if ($m['day_over'] && $m['limit'] !== 0) <span class="text-[11px] text-red-600">aaj ki khatam</span> @endif
                                                @if ($pct !== null)
                                                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden mt-1">
                                                        <div class="h-1.5 {{ $pct >= 90 ? 'bg-red-500' : ($pct >= 60 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $pct }}%"></div>
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-right {{ $m['limited'] ? 'text-red-600 font-bold' : 'text-slate-400' }}">{{ $n($m['limited']) }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            @if ($m['state'] === null)
                                                <span class="text-slate-400">—</span>
                                            @elseif ($m['state']['state'] === 'invalid')
                                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">❌ key galat / band</span>
                                            @elseif ($m['day_over'])
                                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">⛔ {{ $resetAt->format('h:i A') }} tak khatam</span>
                                            @elseif ($m['state']['state'] === 'cooldown')
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">⏳ {{ \Illuminate\Support\Carbon::createFromTimestamp($m['state']['until'], config('app.timezone'))->format('h:i A') }} tak ruki</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold">✅ chal rahi</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-400 py-6 text-center">Koi Gemini key set nahi hai — Settings me key daalo.</p>
        @endforelse
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Studio wise --}}
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold text-slate-800 text-sm mb-1">🏭 Kaunsa studio sabse zyada kha raha hai</h2>
            <p class="text-[11px] text-slate-400 mb-3">Pichhle 7 din ki requests (bar), saath me aaj ki. ⏱ = cron / background ka kaam.</p>
            @if ($features->isEmpty())
                <p class="text-sm text-slate-400 py-6 text-center">Abhi koi hisaab nahi — koi bhi AI wala kaam chalte hi yahan aa jayega.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($features as $f)
                        <div class="text-xs">
                            <div class="flex items-center justify-between gap-2 mb-1 flex-wrap">
                                <span class="font-semibold text-slate-700">{{ $f['label'] }}</span>
                                <span class="text-slate-600">
                                    <b>{{ $n($f['week']['requests']) }}</b> (7 din) • aaj <b>{{ $n($f['today']['requests']) }}</b>
                                    • {{ $short($f['week']['tokens']) }} tokens
                                    @if ($f['week']['limited']) • <span class="text-red-600 font-semibold">{{ $n($f['week']['limited']) }} baar limit</span> @endif
                                </span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-2 bg-gradient-to-r from-sky-500 to-indigo-600" style="width: {{ round($f['week']['requests'] / $maxWeek * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Roz ka --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="font-bold text-slate-800 text-sm mb-1">📅 Pichhle 7 din</h3>
            <p class="text-[11px] text-slate-400 mb-3">Har line = 24 ghante, jo likhe hue samay par (limit reset) khatam hote hain.</p>
            <div class="space-y-2">
                @foreach ($days as $d)
                    <div class="text-xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-medium text-slate-700">{{ $d['ends']->format('d M, h:i A') }} tak{{ $d['day'] === $today ? ' (abhi wala)' : '' }}</span>
                            <span class="text-slate-600">{{ $n($d['requests']) }}@if ($d['limited']) <span class="text-red-600 font-semibold">• {{ $n($d['limited']) }} limit</span>@endif</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-1.5 bg-sky-500" style="width: {{ round($d['requests'] / $maxDay * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
