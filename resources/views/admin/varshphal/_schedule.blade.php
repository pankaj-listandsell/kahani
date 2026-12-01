{{-- 🔮 Varshphal auto-post kram: roz kitni video + kitne baje se pehle nahi (har account ki apni) --}}
@php $vpUid = auth()->id(); @endphp
<form method="POST" action="{{ route('admin.varshphal.schedule') }}"
      class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4 text-sm">
    @csrf
    <div>
        <label class="block text-xs font-bold text-slate-600 mb-1">📅 Auto-post: roz kitni video (har platform)</label>
        <select name="vp_per_day" class="border border-slate-300 rounded-lg px-3 py-1.5">
            @foreach ([0 => 'Band', 1 => '1 (recommended)', 2 => '2 (peak: 25 Dec–7 Jan)', 3 => '3'] as $v => $l)
                <option value="{{ $v }}" @selected((int) \App\Models\Setting::getFor($vpUid, 'vp_per_day', '1') === $v)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-bold text-slate-600 mb-1">⏰ Is time se pehle nahi</label>
        <input type="time" name="vp_not_before" value="{{ \App\Models\Setting::getFor($vpUid, 'vp_not_before', '') }}"
               class="border border-slate-300 rounded-lg px-3 py-1.5">
    </div>
    <button class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-semibold">Save</button>
    <p class="w-full text-xs text-slate-500">
        Videos <b>Mesh → Meen kram</b> me jaati hain (caption ki "अगला वर्षफल" line se mel). Post auto-post ke window/slot me hi hota hai.
        @isset($vpNext)
            Agli: 📸 {{ $vpNext['instagram'] }} · 📘 {{ $vpNext['facebook'] }} · ▶️ {{ $vpNext['youtube'] }}
        @endisset
    </p>
</form>
