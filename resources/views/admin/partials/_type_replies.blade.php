{{-- 📂 Post type ke hisaab se comment reply — Instagram + Facebook dono me same (is account ka) --}}
<details class="mt-4 rounded-lg border border-violet-200 bg-violet-50/50">
    <summary class="px-3 py-2 cursor-pointer text-sm font-semibold text-slate-800">📂 Post type ke hisaab se reply (Salah, Kahani, Nuskha…)</summary>
    <div class="px-3 pb-3 space-y-3">
        <p class="text-[11px] text-slate-500">Is type ki post par comment aaye to yahan ka reply jaata hai (quiz wala "jawab note ho gaya" nahi). Har line = ek reply, har baar random ek. Ye <b>Instagram aur Facebook dono</b> me same chalta hai — sirf is account ke liye. Khaali chhodo to default.</p>
        @foreach (\App\Http\Controllers\Admin\InstagramWebhookController::typeReplySettings() as $group => $tr)
            <div>
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ $tr['label'] }}</label>
                <textarea name="reply_tpl_{{ $group }}" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:ring-2 focus:ring-violet-400 focus:outline-none">{{ old('reply_tpl_' . $group, $tr['value']) }}</textarea>
            </div>
        @endforeach
        <p class="text-[11px] text-slate-400">Quiz, Shayari, Joke jaise baaki posts par "Baaki sab comments ka reply" (Instagram settings) jaata hai.</p>
    </div>
</details>
