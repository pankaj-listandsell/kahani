{{-- 📤 Apni video (jaise intro reel) → ek click me Instagram Reel + Story --}}
<details class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
    <summary class="cursor-pointer font-bold text-slate-800 text-sm">📤 Apni video Instagram par post karo (Reel + Story, ek click me)</summary>
    <form method="POST" action="{{ route('admin.varshphal.post_custom') }}" enctype="multipart/form-data"
          class="mt-4 grid gap-4 sm:grid-cols-2 text-sm"
          onsubmit="const b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent=this.schedule_at.value ? '⏳ Video taiyaar ho rahi hai…' : '⏳ Post ho raha hai… (1–3 min, page band mat kariye)';">
        @csrf
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">🎬 Video (MP4, 60 sec tak — Story ke liye)</label>
            <input type="file" name="video" accept="video/mp4,video/quicktime" required
                   class="block w-full text-xs border border-slate-300 rounded-lg p-2">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">🖼 Cover image (optional — na do to pehla frame)</label>
            <input type="file" name="cover" accept="image/*"
                   class="block w-full text-xs border border-slate-300 rounded-lg p-2">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-bold text-slate-600 mb-1">✍️ Caption (hashtag bhi yahin)</label>
            <textarea name="caption" rows="6" maxlength="2200" class="w-full border border-slate-300 rounded-lg p-2 text-sm"
                      placeholder="🔮 साल 2027 आपकी राशि के लिए कैसा रहेगा?…">{{ old('caption') }}</textarea>
        </div>
        <div class="sm:col-span-2 flex flex-wrap items-end gap-5">
            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="reel" value="1" checked class="w-4 h-4 accent-purple-600"> 🎞 Reel</label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="story" value="1" checked class="w-4 h-4 accent-purple-600"> ⭕ Story</label>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">⏰ Schedule (khaali = abhi post)</label>
                <input type="datetime-local" name="schedule_at" id="cpSchedule" value="{{ old('schedule_at') }}"
                       min="{{ now()->addMinutes(2)->format('Y-m-d\TH:i') }}"
                       class="border border-slate-300 rounded-lg px-3 py-1.5">
            </div>
            <button type="submit" id="cpSubmit" class="ml-auto px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-semibold disabled:opacity-60">📤 Abhi post karo</button>
        </div>
        <script>
            (function () {
                const s = document.getElementById('cpSchedule'), b = document.getElementById('cpSubmit');
                const sync = () => { b.textContent = s.value ? '⏰ Schedule karo' : '📤 Abhi post karo'; };
                s.addEventListener('input', sync); sync();
            })();
        </script>
        <p class="sm:col-span-2 text-xs text-slate-500">
            Jis account se login hain usi ke Instagram par jaayegi. Ye video auto-post me nahi jaati — sirf is button se.
            Post ke baad profile par reel ko Pin aap Instagram app se kariye (API se pin nahi hota).
        </p>
    </form>

    {{-- Schedule ki hui videos + pichhla nateeja --}}
    @php
        $cpQueue = \App\Http\Controllers\Admin\VarshphalController::customQueue(auth()->id());
        $cpCards = \App\Models\PartCard::whereIn('id', array_column($cpQueue, 'card'))->get()->keyBy('id');
        $cpLast = json_decode((string) \App\Models\Setting::getFor(auth()->id(), 'custom_post_last', ''), true);
    @endphp
    @if ($cpQueue)
        <div class="mt-5 border-t border-slate-100 pt-4">
            <p class="text-xs font-bold text-slate-600 mb-2">⏰ Schedule ki hui ({{ count($cpQueue) }})</p>
            <div class="space-y-2">
                @foreach ($cpQueue as $q)
                    @php $qc = $cpCards[$q['card']] ?? null; @endphp
                    <div class="flex items-center gap-3 text-xs bg-slate-50 border border-slate-200 rounded-lg p-2">
                        @if ($qc)<img src="{{ asset('storage/' . $qc->image_path) }}" class="w-9 h-16 object-cover rounded" alt="">@endif
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-700">{{ \Illuminate\Support\Carbon::parse($q['at'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                                · {{ collect(['Reel' => $q['reel'], 'Story' => $q['story']])->filter()->keys()->join(' + ') }}</p>
                            <p class="text-slate-500 truncate">{{ \Illuminate\Support\Str::limit((string) $qc?->ig_caption, 90) ?: '(bina caption)' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.varshphal.post_custom.cancel', $q['card']) }}" onsubmit="return confirm('Ye schedule cancel karein?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:bg-red-50 rounded px-2 py-1 font-semibold">✕ Cancel</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    @if ($cpLast)
        <p class="mt-3 text-xs {{ $cpLast['ok'] ? 'text-green-700' : 'text-red-600' }}">
            Pichhli scheduled post ({{ \Illuminate\Support\Carbon::parse($cpLast['at'])->timezone(config('app.timezone'))->format('d M, h:i A') }}): {{ $cpLast['msg'] }}
        </p>
    @endif
</details>
