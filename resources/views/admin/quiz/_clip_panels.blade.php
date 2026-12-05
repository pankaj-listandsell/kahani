{{--
    Quiz studio ke do aur tab: 📋 Jaankari (details) video aur 💪 Motivation video — controls + preview grid.
    JS: _clip_studio (saajha card / preview / video banana) + _clip_init (in dono tab ka apna hissa).
    Zaroorat: $guideTopics, $motivationThemes (QuizController@index).
--}}
@php
    $chip = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border font-semibold border-slate-300 text-slate-600 bg-white transition hover:border-blue-400 peer-checked:bg-blue-900 peer-checked:text-white peer-checked:border-blue-900';
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none';
    $label = 'block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5';
@endphp

{{-- ============================== 📋 Jaankari ============================== --}}
<div data-mode-panel="guide" class="hidden space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <label class="{{ $label }}">📋 Vishay</label>
            <div class="flex flex-wrap gap-2 text-sm">
                @foreach ($guideTopics as $key => $t)
                    <label class="cursor-pointer">
                        <input type="radio" name="guideTopic" value="{{ $key }}" class="peer sr-only" @checked($loop->first)>
                        <span class="{{ $chip }}">{{ $t['emoji'] }} {{ $t['label'] }}@if ($t['expired']) <span title="Tareekh nikal chuki">⌛</span>@endif</span>
                    </label>
                @endforeach
                <label class="cursor-pointer">
                    <input type="radio" name="guideTopic" value="custom" class="peer sr-only">
                    <span class="{{ $chip }}">✍️ Apna vishay</span>
                </label>
            </div>
            <p id="guideExpired" class="hidden mt-2 text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                ⌛ Is vishay ki tareekh nikal chuki hai (jaise arji ki aakhri tareekh) — video banane se pehle tathya naye kar lijiye.
            </p>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 space-y-3">
                <div>
                    <label class="{{ $label }}">Vishay ka naam (Gujarati)</label>
                    <input type="text" id="guideLabel" maxlength="120" autocomplete="off" class="{{ $input }} font-medium" placeholder="જેમ કે: દોડ અને શારીરિક કસોટી">
                </div>
                <div>
                    <label class="{{ $label }}">📑 Tathya — AI <span class="text-emerald-700">sirf inhi</span> se script likhega</label>
                    <textarea id="guideFacts" rows="8" maxlength="5000" class="{{ $input }} leading-relaxed"
                              placeholder="Yahan sahi tathya likhiye (sarkari jaherat / notification se). AI apni taraf se koi ank, tareekh ya niyam nahi jodega."></textarea>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Taiyar vishayon ke tathya Gujarat Police Bharti Board ki sarkari jaherat <b>{{ \App\Support\ConstableGuide::SOURCE }}</b> (OJAS) se liye gaye hain.
                        Board koi sudhaar ya nayi tareekh nikale to yahin badal lijiye — video usi se banegi.
                    </p>
                </div>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="{{ $label }}">🔢 Kitne mudde</label>
                    <select id="guidePoints" class="{{ $input }} font-medium">
                        @foreach ([3, 4, 5, 6] as $n)
                            <option value="{{ $n }}">{{ $n }} mudde</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">📊 Design</label>
                    <select id="guideLayout" class="{{ $input }} font-medium">
                        <option value="list">Soochi — naam + mukhya ank</option>
                        <option value="chart">Marks ki bar — vishay + marks</option>
                    </select>
                    <label class="flex items-center gap-2 mt-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" id="guideRun" class="accent-blue-700"> 🏃 Neeche daudta khiladi (daud wale vishay)
                    </label>
                    <label class="flex items-center gap-2 mt-1 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" id="guideTips" class="accent-blue-700"> Isme taiyari ki salah bhi hai (sarkari niyam nahi)
                    </label>
                </div>
                <div>
                    <label class="{{ $label }}">🔊 Awaaz</label>
                    <select id="guideVoice" class="{{ $input }} font-medium">
                        <option value="1" selected>🎙 AI awaaz (1 / video)</option>
                        <option value="0">🔇 Bina awaaz — sirf music + sound effect</option>
                    </select>
                </div>
                <button id="guideGenBtn" class="w-full bg-gradient-to-r from-blue-800 to-amber-600 hover:from-blue-900 hover:to-amber-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">📋 Script banao</button>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            1) <b>Script banao</b> → AI tathyon se sheershak + mudde likhta hai aur har line ko tathyon se <b>dobara milata</b> hai (kuch alag mile to peeli chetavni).
            2) ▶ se preview, ✏️ se badlo. 3) <b>🎬 Video banao</b> → animation + awaaz se MP4, alag "Jaankari" collection me save aur auto-post me shamil.
            Video me upar "strot" (sarkari jaherat ka kramank) aur ant me "poori jaankari OJAS par dekhein" apne aap aata hai.
        </p>
        <div id="guideStatus" class="hidden text-xs font-semibold text-blue-900 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2"></div>
    </div>

    <div id="guideEmpty" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">📋</span>
        <p class="font-bold text-slate-600">Abhi koi script nahi</p>
        <p class="text-xs mt-1">Vishay chuno aur "Script banao" dabao — syllabus, daud ke niyam, yogyata, arji…</p>
    </div>
    <div id="guideGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>
</div>

{{-- ============================== 💪 Motivation ============================== --}}
<div data-mode-panel="motivation" class="hidden space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div>
            <label class="{{ $label }}">💪 Bhaav (kis baat par hausla)</label>
            <div class="flex flex-wrap gap-2 text-sm">
                <label class="cursor-pointer">
                    <input type="radio" name="motivTheme" value="mix" class="peer sr-only" checked>
                    <span class="{{ $chip }}">🎲 Mix (har video alag bhaav)</span>
                </label>
                @foreach ($motivationThemes as $key => $t)
                    <label class="cursor-pointer">
                        <input type="radio" name="motivTheme" value="{{ $key }}" class="peer sr-only">
                        <span class="{{ $chip }}">{{ $t['emoji'] }} {{ $t['label'] }}</span>
                    </label>
                @endforeach
                <label class="cursor-pointer">
                    <input type="radio" name="motivTheme" value="custom" class="peer sr-only">
                    <span class="{{ $chip }}">✍️ Apna vichar</span>
                </label>
            </div>
            <input type="text" id="motivIdea" maxlength="300" autocomplete="off" class="{{ $input }} mt-2 hidden"
                   placeholder="Apna vichar likhiye (Hindi / Gujarati / Hinglish) — jaise: pichhli bharti me daud me reh gaye, is baar pehle se taiyari">
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="{{ $label }}">🔢 Kitni video</label>
                <input type="number" id="motivCount" value="3" min="1" max="5" autocomplete="off" class="{{ $input }} font-medium">
            </div>
            <div>
                <label class="{{ $label }}">📝 Lines / video</label>
                <select id="motivLines" class="{{ $input }} font-medium">
                    <option value="3">3 line (chhoti video)</option>
                    <option value="4" selected>4 line</option>
                    <option value="5">5 line</option>
                </select>
            </div>
            <div>
                <label class="{{ $label }}">🎨 Roop (look)</label>
                <select id="motivLook" class="{{ $input }} font-medium" title="Har video alag dikhe — Auto me roop apne aap badalte rehte hain"></select>
            </div>
            <div>
                <label class="{{ $label }}">🔊 Awaaz</label>
                <select id="motivVoice" class="{{ $input }} font-medium">
                    <option value="1" selected>🎙 AI awaaz (1 / video)</option>
                    <option value="0">🔇 Bina awaaz — sirf music</option>
                </select>
            </div>
            <div class="flex flex-col justify-end">
                <button id="motivGenBtn" class="w-full bg-gradient-to-r from-blue-800 to-amber-600 hover:from-blue-900 hover:to-amber-700 text-white font-bold py-2 px-4 rounded-lg shadow transition">💪 Script banao</button>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 leading-relaxed">
            Har line ke saath uska <b>animated vector icon</b> (topi, daud, ghadi, kitaab, nishana, medal, suraj, pahad, aag…) aata hai, aur har video ka
            <b>roop alag</b> hota hai (Police · Subah · Raat · Khaki notebook · Josh) — card ke ✏️ me roop aur icon badal sakte hain.
            Ye motivation hai, jaankari nahi: script me ank / tareekh / "pakka selection" jaisa daava aaye to peeli chetavni dikhegi.
            Ant me "કોમેન્ટમાં લખો: હું કરીશ" aata hai — comment badhte hain aur auto-reply hausla badhata hai.
        </p>
        <div id="motivStatus" class="hidden text-xs font-semibold text-blue-900 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2"></div>
    </div>

    <div id="motivEmpty" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center text-slate-400">
        <span class="text-4xl block mb-2">💪</span>
        <p class="font-bold text-slate-600">Abhi koi script nahi</p>
        <p class="text-xs mt-1">Bhaav chuno aur "Script banao" dabao.</p>
    </div>
    <div id="motivGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 hidden"></div>
</div>
