<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\HandlesAutoPostFailures;
use App\Exceptions\CardBusyException;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\YoutubeService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class YoutubeAutoPost extends Command
{
    use HandlesAutoPostFailures;

    protected $signature = 'youtube:auto-post {--force : Window/interval check ignore karke abhi ek upload karo} {--user= : Sirf is user id ke liye}';

    protected $description = 'Har user ke YouTube channel par next pending card/part ko Short bana ke auto-upload karo (unke time windows me)';

    /** "Sirf Rashifal/Varshphal" ON ho to card-pool me sirf ye types (rashifal/short/week/panchang alag raste se aate hain). */
    private const ASTRO_TYPES = ['varshphal'];

    public function handle(YoutubeService $youtube): int
    {
        $force = (bool) $this->option('force');
        $now = Carbon::now();

        // Dhadkan — YouTube page batata hai ki ye command sach me chal raha hai (lock me atka nahi)
        Cache::forever('autopost:yt:last_run', $now->toIso8601String());

        // Jin users ne YouTube connect kiya hai (refresh token maujood)
        $userIds = Setting::where('key', 'yt_refresh_token')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->pluck('user_id')
            ->unique();

        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        if ($userIds->isEmpty()) {
            $this->info('Kisi user ne YouTube connect nahi kiya.');

            return self::SUCCESS;
        }

        foreach (User::whereIn('id', $userIds)->get() as $user) {
            $this->runIsolated($user->id, 'yt', fn () => $this->runForUser($youtube, $user, $now, $force));
        }

        return self::SUCCESS;
    }

    protected function runForUser(YoutubeService $youtube, User $user, Carbon $now, bool $force): void
    {
        $uid = $user->id;
        $this->note($uid, 'shuru hua (is line par atka = beech me crash/kill hua)');

        if (! $force && Setting::getFor($uid, 'yt_auto_enabled', '0') !== '1') {
            $this->note($uid, 'Auto Post OFF — skip');

            return;
        }

        if (! $youtube->forUser($uid)->isConfigured()) {
            $this->warn("User #{$uid}: YouTube configured nahi.");
            $this->note($uid, 'YouTube configured nahi — skip');

            return;
        }

        if (! $force && $until = $this->cooldownUntil($uid, 'yt', $now)) {
            $this->warn("User #{$uid}: YouTube cooldown (until {$until}) — skip.");
            $this->note($uid, "cooldown {$until} tak — skip");

            return;
        }

        if (! $force) {
            $window = $this->activeWindow($uid, $now);
            if (! $window) {
                $this->note($uid, 'abhi koi time window nahi — skip');

                return;
            }

            $slot = $this->currentSlot($window, $now);
            if ($slot === null) {
                $this->note($uid, 'slot nahi mila — skip');

                return;
            }

            // Ek slot = ek upload (Instagram command jaisa hi align logic)
            $slotTime = $now->copy()->startOfDay()->addMinutes($slot);
            $last = Setting::getFor($uid, 'yt_auto_last_post_at');
            if ($last && Carbon::parse($last)->greaterThanOrEqualTo($slotTime)) {
                $this->note($uid, 'is slot (' . $slotTime->format('H:i') . ') me upload ho chuka — agle slot ka intezaar');

                return;
            }
        }

        // 🎬 Is hafte ka Saptahik video (lamba, 16:9) sabse pehle — Somvar ke pehle slot me
        if ($part = Story::nextRashifalWeekPart($uid)) {
            $first = $part->cards->first();
            $this->note($uid, "Saptahik video (part #{$part->id}) ban ke upload ho raha (5-10 min; is line par atka = server ne process kill kiya)");
            Log::info('YT auto-post: Saptahik video shuru', ['user' => $uid, 'part' => $part->id]);

            try {
                $id = $youtube->postWeekVideo($part);
                $this->info("User #{$uid}: uploaded Saptahik video (part #{$part->id}) → {$id}");
                $this->recordSuccess($uid, 'yt', $now);
                $this->note($uid, "Saptahik video (part #{$part->id}) upload ho gaya → {$id}");
                Log::info('YT auto-post: Saptahik video ho gaya', ['user' => $uid, 'part' => $part->id, 'video' => $id]);
            } catch (CardBusyException $e) {
                $this->note($uid, 'Saptahik video busy: ' . $e->getMessage());
            } catch (\Throwable $e) {
                $this->error("User #{$uid} Saptahik video (part #{$part->id}) failed: " . $e->getMessage());
                $this->recordFailure($uid, 'yt', $first, $e, $now);
                $this->note($uid, "Saptahik video (part #{$part->id}) fail: " . $e->getMessage());
            }

            return;
        }

        // Aaj ke Rashifal Shorts (roz 1 theme + 12 ek-rashi) — har ek poora part = ek Short
        if ($part = Story::nextRashifalShortPart($uid)) {
            $first = $part->cards->first();
            $this->note($uid, "Rashifal Short (part #{$part->id}) upload shuru (is line par atka = server ne process kill kiya)");
            Log::info('YT auto-post: Rashifal Short shuru', ['user' => $uid, 'part' => $part->id]);

            try {
                $id = $youtube->postPart($part);
                $this->info("User #{$uid}: uploaded Rashifal Short (part #{$part->id}) → {$id}");
                $this->recordSuccess($uid, 'yt', $now);
                $this->note($uid, "Rashifal Short (part #{$part->id}) upload ho gaya → {$id}");
                Log::info('YT auto-post: Rashifal Short ho gaya', ['user' => $uid, 'part' => $part->id, 'video' => $id]);
            } catch (CardBusyException $e) {
                $this->note($uid, 'Rashifal Short busy: ' . $e->getMessage());
            } catch (\Throwable $e) {
                $this->error("User #{$uid} Rashifal Short (part #{$part->id}) failed: " . $e->getMessage());
                $this->recordFailure($uid, 'yt', $first, $e, $now);
                $this->note($uid, "Rashifal Short (part #{$part->id}) fail: " . $e->getMessage());
            }

            return;
        }

        $card = $this->nextPendingCard($uid);
        if (! $card) {
            $this->note($uid, 'koi pending card nahi mila');

            return;
        }

        $this->note($uid, "card #{$card->id} upload shuru (is line par atka = video banate/upload karte waqt server ne process kill kiya)");
        Log::info('YT auto-post: upload shuru', ['user' => $uid, 'card' => $card->id]);

        try {
            $id = $youtube->postCard($card);
            $this->info("User #{$uid}: uploaded Short (card #{$card->id}) → {$id}");
            $this->recordSuccess($uid, 'yt', $now);
            $this->note($uid, "card #{$card->id} upload ho gaya → {$id}");
            Log::info('YT auto-post: upload ho gaya', ['user' => $uid, 'card' => $card->id, 'video' => $id]);
        } catch (CardBusyException $e) {
            $this->warn("User #{$uid}: " . $e->getMessage()); // button se upload ho raha hai — slot rehne do
            $this->note($uid, 'card busy: ' . $e->getMessage());
        } catch (\Throwable $e) {
            $this->error("User #{$uid} card #{$card->id} YouTube upload failed: " . $e->getMessage());
            $this->recordFailure($uid, 'yt', $card, $e, $now);
            $this->note($uid, "card #{$card->id} fail: " . $e->getMessage());
        }
    }

    /** Is user ke liye command ka aakhri faisla — YouTube page ke status box me dikhta hai. */
    protected function note(int $uid, string $msg): void
    {
        Cache::forever("autopost:yt:note:{$uid}", now()->format('d M H:i:s') . ' — ' . mb_substr($msg, 0, 400));
    }

    /* ================= scheduling helpers (IG command jaise) ================= */

    protected function activeWindow(int $userId, Carbon $now): ?array
    {
        $windows = json_decode((string) Setting::getFor($userId, 'yt_auto_windows', '[]'), true) ?: [];
        $mins = $now->hour * 60 + $now->minute;

        foreach ($windows as $w) {
            $start = $this->toMinutes($w['start'] ?? '');
            $end   = $this->toMinutes($w['end'] ?? '');
            if ($start === null || $end === null) {
                continue;
            }
            if ($mins >= $start && $mins <= $end) {
                return [
                    'start'    => $w['start'],
                    'end'      => $w['end'],
                    'interval' => max(5, (int) ($w['interval'] ?? 60)),
                ];
            }
        }

        return null;
    }

    protected function currentSlot(array $window, Carbon $now): ?int
    {
        $start = $this->toMinutes($window['start']);
        $end   = $this->toMinutes($window['end']);
        $iv    = max(5, (int) $window['interval']);

        if ($start === null || $end === null) {
            return null;
        }

        $nowMin = $now->hour * 60 + $now->minute;
        if ($nowMin < $start || $nowMin > $end) {
            return null;
        }

        $slot = $start + intdiv($nowMin - $start, $iv) * $iv;

        return $slot <= $end ? $slot : null;
    }

    protected function toMinutes(string $hhmm): ?int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})$/', $hhmm, $m)) {
            return null;
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }

    /* ================= next pending card ================= */

    /** Pehla card jise abhi tak YouTube par post nahi kiya. */
    protected function nextPendingCard(int $userId): ?PartCard
    {
        // Aaj ka rashifal sabse pehle (sirf apne din, Mesh→Meen kram me)
        if ($rashi = Story::nextRashifalCard($userId, 'youtube', 'yt_status')) {
            return $rashi;
        }

        // 🔮 Varshphal video: Mesh → Meen kram me, roz ki limit (vp_per_day) ke saath — random pool me kabhi nahi
        if ($vp = Story::nextVarshphalCard($userId, 'youtube', 'yt_status')) {
            return $vp;
        }

        $randomPool = []; // shayari/joke/quote/quiz — random order me post honge
        // 🔯 Channel sirf jyotish ka (default ON): rashifal/panchang upar aa chuke, yahan sirf Varshphal video
        $onlyAstro = Setting::getFor($userId, 'yt_only_astro', '1') === '1';

        foreach ($this->publishedStories($userId) as $story) {
            if (! $story->targetsPlatform('youtube')) {
                continue; // ye story YouTube ke liye target nahi
            }
            if ($onlyAstro && ! in_array($story->type, self::ASTRO_TYPES, true)) {
                continue;
            }
            if (in_array($story->type, ['rashifal', 'rashifal_short', 'rashifal_week', 'panchang', 'varshphal'], true)) {
                continue; // upar nextRashifalShortPart() / nextRashifalCard() sambhalte hain — doosre din ka kabhi nahi
            }
            $isCollection = $story->isCollection();
            foreach ($story->parts as $part) {
                // 📚 Series (2-3 card ki Adult Kahani): kram me — shuru ho chuki ho to pehle wahi poori karo,
                // warna sirf uska pehla bhaag random pool me (aadhi kahani beech se kabhi na jaaye)
                if ($isCollection && Story::isSeriesPart($part)) {
                    $series = $part->cards->sortBy('sort_order')->values();
                    $next = $series->first(fn ($c) => $c->yt_status === null);
                    if ($next) {
                        if ($series->contains(fn ($c) => $c->yt_status !== null)) {
                            return $next;
                        }
                        $randomPool[] = [$next, $story->type];
                    }
                    continue;
                }
                foreach ($part->cards as $card) {
                    // 'posting' 30+ min purana = pichhla upload beech me kill hua — dobara NAHI (duplicate ka khatra),
                    // 'failed' karke chhod do; user channel check karke khud bheje
                    $card->failIfStuck('yt_status');
                    if ($card->yt_status !== null) {
                        continue;
                    }
                    if ($isCollection) {
                        $randomPool[] = [$card, $story->type];
                    } else {
                        return $card; // story: sequence me
                    }
                }
            }
        }

        // Story cards khatam — collection se RANDOM ek
        return $this->pickSmart($userId, "yt", $randomPool); // type-wise, performance-weighted pick
    }

    protected function publishedStories(int $userId)
    {
        return Story::where('status', 'published')
            ->where('user_id', $userId)
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('id')
            ->get();
    }
}
