{{--
    🎯 Best time par post — Instagram / YouTube / Facebook ke auto-post form me (param: $prefix = ig | yt | fb).
    Save: BestTime::saveFromRequest().
--}}
@php $bt = \App\Support\BestTime::summary(auth()->id(), $prefix); @endphp
<div class="border-t pt-4">
    <div class="flex items-start justify-between gap-4 flex-wrap">
        <div class="min-w-0 flex-1">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="{{ $prefix }}_best_time" value="1" class="sr-only peer" @checked($bt['enabled'])>
                <span class="relative w-11 h-6 bg-slate-300 rounded-full peer-checked:bg-green-500 transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition peer-checked:after:translate-x-5"></span>
                <span class="font-medium">🎯 Best time par post karo</span>
            </label>
            <p class="text-sm text-slate-500 mt-1">
                ON = video / cards un ghanto me jaayenge jab aapke posts ko sabse zyada views milte hain (pichhle 60 din ka data).
                Rashifal / Panchang jaisa tarikh wala content neeche ki Time Windows par hi jaata hai; baaki content tab windows par nahi, best time par jaata hai.
            </p>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Roz kitne post</label>
            <input type="number" name="{{ $prefix }}_best_per_day" min="1" max="{{ \App\Support\BestTime::MAX_PER_DAY }}" value="{{ $bt['per_day'] }}"
                   class="w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>
    <p class="text-xs mt-2 rounded-lg px-3 py-2 {{ $bt['enabled'] ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-50 text-slate-600 border border-slate-200' }}">
        {{ $bt['enabled'] ? 'Aaj ke best slot' : 'ON karne par slot' }}: <b>{{ implode(', ', $bt['hours']) }}</b>
        — {{ $bt['sample'] }} posts ke data se.
        @if ($bt['sample'] < 20)
            Data abhi kam hai, isliye aam andaza (dopahar 12–2, shaam 6–11) zyada chal raha hai; posts badhne par ye apne aap sudharta jaayega.
        @endif
    </p>
</div>
