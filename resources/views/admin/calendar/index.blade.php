@extends('layouts.admin')
@section('title', 'Content Calendar')

@php
    // Har tarah ke item ka rang
    $chip = [
        'dated'    => 'bg-amber-100 text-amber-900 border-amber-200',
        'pool'     => 'bg-indigo-50 text-indigo-800 border-indigo-200',
        'empty'    => 'bg-red-50 text-red-700 border-red-300 border-dashed font-semibold',
        'expected' => 'bg-amber-50 text-amber-800 border-amber-300 border-dashed',
        'idle'     => 'bg-slate-50 text-slate-400 border-slate-200 border-dashed',
        'fixed'    => 'bg-violet-50 text-violet-800 border-violet-200',
        'manual'   => 'bg-slate-100 text-slate-600 border-slate-300',
        'done'     => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'failed'   => 'bg-red-100 text-red-800 border-red-300',
    ];
    $settingsRoute = ['ig' => 'admin.instagram.index', 'yt' => 'admin.youtube.index', 'fb' => 'admin.facebook.index'];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="bg-gradient-to-r from-emerald-600 to-teal-700 rounded-2xl p-6 text-white shadow-md">
        <span class="inline-block px-2.5 py-1 bg-white/20 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">🗓️ Agle 7 din</span>
        <h1 class="text-2xl font-bold">Content Calendar</h1>
        <p class="text-emerald-100 text-sm mt-1">
            Auto-post ke slot aur un par jaane wala content — {{ $days->first()->format('d M') }} se {{ $days->last()->format('d M') }} tak.
        </p>
    </div>

    {{-- Chetavni --}}
    @foreach ($alerts as $alert)
        <div class="rounded-xl px-4 py-3 text-sm font-medium border {{ $alert['level'] === 'danger' ? 'bg-red-50 border-red-300 text-red-800' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
            {{ $alert['level'] === 'danger' ? '⚠️' : '🔔' }} {{ $alert['text'] }}
        </div>
    @endforeach

    {{-- Har platform ka saar --}}
    <div class="grid md:grid-cols-3 gap-4">
        @foreach ($platforms as $p)
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="font-bold text-slate-800">{{ $p['icon'] }} {{ $p['name'] }}</span>
                    @if (! $p['connected'])
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[11px] font-semibold">connect nahi</span>
                    @elseif (! $p['enabled'])
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[11px] font-semibold">Auto Post OFF</span>
                    @elseif ($p['best'])
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-semibold">🎯 Best time ON</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-semibold">Auto Post ON</span>
                    @endif
                </div>
                <p class="text-3xl font-extrabold text-slate-800">{{ $p['pool_total'] }} <span class="text-sm font-semibold text-slate-400">pool cards</span></p>
                <p class="text-xs mt-1 {{ $p['days_left'] !== null && $p['days_left'] <= 2 && $p['connected'] && $p['enabled'] && $p['slots_day'] ? 'text-red-600 font-semibold' : 'text-slate-500' }}">
                    @if (! $p['connected'] || ! $p['enabled'] || ! $p['slots_day'])
                        Roz {{ $p['slots_day'] }} slot — <a class="text-indigo-600 hover:underline" href="{{ route($settingsRoute[$p['prefix']]) }}">settings</a> me Auto Post aur time window lagao.
                    @elseif ($p['days_left'] === null)
                        Roz {{ $p['slots_day'] }} slot • 30 din se zyada ka content hai ✅
                    @elseif ($p['days_left'] === 0)
                        Roz {{ $p['slots_day'] }} slot • aaj hi slot khaali ja rahe hain
                    @else
                        Roz {{ $p['slots_day'] }} slot • {{ \Illuminate\Support\Carbon::parse($p['first_empty'])->format('d M') }} se slot khaali ({{ $p['days_left'] }} din ka content)
                    @endif
                </p>
                @if ($p['pool'])
                    <p class="text-[11px] text-slate-400 mt-2 leading-relaxed">
                        @foreach (array_slice($p['pool'], 0, 5, true) as $type => $count)
                            {{ \App\Support\ContentCalendar::typeLabel($type) }} {{ $count }}@if (! $loop->last) • @endif
                        @endforeach
                    </p>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Hafte ki grid --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-xs min-w-[920px] table-fixed">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <th class="w-28 px-3 py-2.5 text-left font-semibold">Platform</th>
                    @foreach ($days as $day)
                        <th class="px-2 py-2.5 text-left font-semibold {{ $loop->first ? 'bg-emerald-50 text-emerald-800' : '' }}">
                            {{ $loop->first ? 'Aaj' : ($loop->index === 1 ? 'Kal' : $day->translatedFormat('D')) }}
                            <span class="block text-[11px] font-normal text-slate-400">{{ $day->format('d M') }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($platforms as $p)
                    <tr class="align-top">
                        <td class="px-3 py-3 font-bold text-slate-700">{{ $p['icon'] }} {{ $p['name'] }}</td>
                        @foreach ($p['days'] as $date => $cell)
                            <td class="px-2 py-3 {{ $loop->first ? 'bg-emerald-50/40' : '' }}">
                                @if ($cell['posted'])
                                    <div class="mb-1 text-[11px] font-semibold text-emerald-700">✅ {{ $cell['posted'] }} ja chuke</div>
                                @endif
                                @forelse ($cell['items'] as $item)
                                    <div class="mb-1 rounded border px-1.5 py-1 leading-tight {{ $chip[$item['kind']] ?? $chip['idle'] }}">
                                        <span class="font-bold">{{ $item['time'] }}</span>
                                        @if ($item['lane'] === 'pool') <span title="Best time slot">🎯</span> @endif
                                        <span class="block">{{ $item['label'] }}</span>
                                    </div>
                                @empty
                                    @unless ($cell['posted'])
                                        <span class="text-slate-300">—</span>
                                    @endunless
                                @endforelse
                            </td>
                        @endforeach
                    </tr>
                @endforeach

                @foreach ($extras as $row)
                    <tr class="align-top bg-slate-50/50">
                        <td class="px-3 py-3 font-bold text-slate-700">{{ $row['name'] }}</td>
                        @foreach ($row['days'] as $items)
                            <td class="px-2 py-3">
                                @forelse ($items as $item)
                                    <div class="mb-1 rounded border px-1.5 py-1 leading-tight {{ $chip[$item['kind']] ?? $chip['idle'] }}">
                                        <span class="font-bold">{{ $item['time'] }}</span>
                                        <span class="block">{{ $item['label'] }}</span>
                                    </div>
                                @empty
                                    <span class="text-slate-300">—</span>
                                @endforelse
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Rang ka matlab --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm text-xs text-slate-600">
        <div class="flex flex-wrap gap-2 mb-2">
            <span class="rounded border px-2 py-1 {{ $chip['dated'] }}">Tarikh wala (rashifal / panchang) — save hai</span>
            <span class="rounded border px-2 py-1 {{ $chip['expected'] }}">Rashifal ka slot — abhi save nahi</span>
            <span class="rounded border px-2 py-1 {{ $chip['pool'] }}">Pool me se ek</span>
            <span class="rounded border px-2 py-1 {{ $chip['empty'] }}">Khaali — content nahi</span>
            <span class="rounded border px-2 py-1 {{ $chip['fixed'] }}">Tay samay (Long Rashifal / carousel / schedule)</span>
        </div>
        <p class="text-slate-400">
            Ye andaza hai. Pool = wo cards / videos jo kisi bhi din ja sakte hain; unme se kaunsa jaayega ye us waqt Smart Pick tay karta hai, isliye yahan sirf ginti hai.
            Beete hue slot nahi dikhte. 🎯 = Best time ka slot.
        </p>
    </div>
</div>
@endsection
