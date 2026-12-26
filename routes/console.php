<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Instagram auto-post — har minute chalta hai; command khud check karta hai ki
// auto-post ON hai, abhi kisi time-window me hai, aur interval beet gaya.
// Chalane ke liye ye background me chahiye:  php artisan schedule:work
// withoutOverlapping(30): hosting process ko beech me kill kare to lock 30 min me khud hat jaaye
// (default 24 ghante tha — tab tak auto-post chup-chaap skip hota rehta tha)
Schedule::command('instagram:auto-post')->everyMinute()->withoutOverlapping(30);

// YouTube Shorts auto-post — IG jaisa hi. Command khud check karta hai ki
// auto-post ON hai, time-window me hai, aur slot due hai.
Schedule::command('youtube:auto-post')->everyMinute()->withoutOverlapping(30);

// ⏰ Varshphal studio se schedule ki hui apni video (Reel/Story) — samay aate hi post
Schedule::command('instagram:post-scheduled')->everyMinute()->withoutOverlapping(30)->runInBackground();

// 📸 Rashifal Post (alag account): agle din ke 2 carousel — 18:00 Mesh–Kanya, 20:00 Tula–Meen
Schedule::command('instagram:rashifal-post')->everyMinute()->withoutOverlapping(30)->runInBackground();

// 🎬 Long Rashifal: kal ki tarikh ke 2 rashi video — aaj 18:00 aur 20:00 (page par Auto ON ho to)
Schedule::command('youtube:long-rashifal')->everyMinute()->withoutOverlapping(60)->runInBackground();

// Facebook Page auto-post (photo/reel) — IG jaisa hi.
Schedule::command('facebook:auto-post')->everyMinute()->withoutOverlapping(30);

// Background queue (bulk "All as Reels / Posts") — har minute worker chalao, jobs khatam
// hote hi ruk jaata hai. Lambe reel jobs ke liye overlap lock 60 min.
Schedule::command('queue:work --stop-when-empty --tries=1 --timeout=900 --max-time=3300')
    ->everyMinute()->withoutOverlapping(60)->runInBackground();

// Har 6 ghante Instagram / YouTube se posts ke views, likes, comments laao (Analytics page)
Schedule::command('analytics:fetch')->everySixHours()->withoutOverlapping(60)->runInBackground();

// Roz raat purani reels / voice cache / temp files hatao (disk na bhare).
// Card images aur music kabhi nahi hatte — dekho PruneMedia command.
Schedule::command('media:prune')->dailyAt('03:30')->withoutOverlapping(30);

// Facebook Page comments par auto-reply (Instagram wale templates) — webhook ki jagah har 10 min polling
Schedule::command('facebook:auto-reply')->everyTenMinutes()->withoutOverlapping(15)->runInBackground();

// 💬 YouTube comments par auto-reply (Instagram wale templates) — har 10 min. Ek reply = 50 quota units, command me roz ki seema hai.
Schedule::command('youtube:auto-reply')->everyTenMinutes()->withoutOverlapping(15)->runInBackground();

// 📚 Upload ho chuke YouTube videos ko rashi / vishay ki playlist me jodo — har 30 min (purane videos bhi dheere-dheere)
Schedule::command('youtube:sync-playlists')->everyThirtyMinutes()->withoutOverlapping(30)->runInBackground();

// Instagram Login (IGAA) token 60 din me expire hota hai — refresh karne par naya 60 din.
// Har ghante check hota hai, par command khud sirf 48 ghante me ek baar API call karta hai.
// Pehle ye fix 13:00 baje tha — us waqt scheduler band ho to refresh chhoot jaata tha.
Schedule::command('instagram:refresh-tokens')->hourly()->withoutOverlapping(30);

// Followers ki ginti har ghante — Dashboard ka "aaj kitne follow aaye"
Schedule::command('followers:fetch')->hourly()->withoutOverlapping(30)->runInBackground();

// Scheduler ki dhadkan — YouTube page ka "Auto-post status" isse batata hai ki server ka cron chal raha hai ya nahi
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler:last_run', now()->toIso8601String()))
    ->everyMinute()->name('scheduler-heartbeat')->withoutOverlapping(2);
