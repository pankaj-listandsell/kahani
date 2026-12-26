<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\HandlesAutoPostFailures;
use App\Exceptions\CardBusyException;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class FacebookAutoPost extends Command
{
    use HandlesAutoPostFailures;

    protected $signature = 'facebook:auto-post {--force : Window/interval check ignore karke abhi ek post karo} {--user= : Sirf is user id ke liye}';

    protected $description = 'Har user ke Facebook Page par next pending card auto-post karo (unke time windows me)';

    public function handle(FacebookService $facebook): int
    {
        $force = (bool) $this->option('force');
        $now = Carbon::now();

        $userIds = Setting::where('key', 'fb_page_token')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->pluck('user_id')
            ->unique();

        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        if ($userIds->isEmpty()) {
            $this->info('Kisi user ne Facebook configure nahi kiya.');

            return self::SUCCESS;
        }

        foreach (User::whereIn('id', $userIds)->get() as $user) {
            $this->runIsolated($user->id, 'fb', fn () => $this->runForUser($facebook, $user, $now, $force));
        }

        return self::SUCCESS;
    }

    protected function runForUser(FacebookService $facebook, User $user, Carbon $now, bool $force): void
    {
        $uid = $user->id;

        if (! $force && Setting::getFor($uid, 'fb_auto_enabled', '0') !== '1') {
            return;
        }

        if (! $facebook->forUser($uid)->isConfigured()) {
            $this->warn("User #{$uid}: Facebook configured nahi.");

            return;
        }

        // Cooldown active hai? (FB rate-limit, ya lagaatar failures)
        if ($cooldown = $this->cooldownUntil($uid, 'fb', $now)) {
            $this->warn("User #{$uid}: Facebook cooldown (until {$cooldown}) — skip.");

            return;
        }

        $lanes = ['all']; // --force: slot / lane ki koi shart nahi
        if (! $force) {
            // 🎯 Best Time ON ho to: time window = sirf rashifal/panchang, best ghante = baaki content
            $lanes = $this->dueLanes($uid, 'fb', $now, $this->windowSlotDue($uid, $now));
            if (! $lanes) {
                return;
            }
        }

        $job = null;
        $lane = 'all';
        foreach ($lanes as $lane) {
            if ($job = $this->nextJob($uid, $facebook, $lane)) {
                break;
            }
        }
        if (! $job) {
            return;
        }
        [$label, $card, $post] = $job;

        try {
            $id = $post();
            $this->recordSuccess($uid, 'fb', $now, $lane);
            $this->info("User #{$uid}: posted {$label} → {$id}");
        } catch (\App\Exceptions\FacebookRateLimitException $e) {
            // FB ne "We limit how often you can post…" diya — 2 ghante ruk jao.
            // Card 'failed' nahi hua (pending hai), cooldown ke baad dobara try hoga.
            $this->startCooldown($uid, 'fb', $now->copy()->addHours(2), 'rate-limit: ' . $e->getMessage());
        } catch (CardBusyException $e) {
            $this->warn("User #{$uid}: " . $e->getMessage()); // button se post ho raha hai — slot rehne do
        } catch (\Throwable $e) {
            $this->error("User #{$uid} {$label} failed: " . $e->getMessage());
            $this->recordFailure($uid, 'fb', $card, $e, $now, $lane);
            // Album: account/limit error par pehla card wapas pending hua → baaki bhi, warna agla album aadha banega
            if (! empty($job[3]) && $card->fresh()?->fb_status === null) {
                PartCard::whereIn('id', collect($job[3])->pluck('id'))->update(['fb_status' => null, 'fb_error' => null]);
            }
        }
    }

    /**
     * Is slot me kya post karna hai — [label, status wala card, fn() => post id].
     * Kram: 🎬 Saptahik video → 📅 Panchang / 🔯 aaj ka Rashifal (best 6 rashi, ek-ek Reel) → baaki cards.
     *
     * @param  string  $lane  all = sab kuch | dated = sirf rashifal / panchang / saptahik | pool = unke siwa sab
     */
    protected function nextJob(int $uid, FacebookService $facebook, string $lane = 'all'): ?array
    {
        if ($lane === 'pool') {
            $card = $this->nextPendingCard($uid);

            return $card ? $this->cardJob($uid, $card, $facebook) : null;
        }

        // 1) Is hafte ka Saptahik video (YouTube wala hi video)
        $ready = fn (Part $p) => $this->videoReady($uid, $p, 'yt/week-' . $p->id . '.mp4');
        $week = Story::nextRashifalWeekPart($uid, 'fb_status');
        if ($week && $ready($week)) {
            return ["Saptahik video (part #{$week->id})", $week->cards->first(), fn () => $facebook->postWeekVideo($week)];
        }

        // 2) Din ka rashifal: Daily full video, phir Panchang (ek photo) / best 6 rashi, ek-ek Reel
        //    ("Kal nu aaj" ka samay ho chuka ho to sirf kal ka set — aaj ka bacha skip)
        $next = Story::nextRashifalForSlot($uid, 'facebook', 'fb_status', $ready);
        if ($next instanceof Part) {
            return ["Daily 12-Rashi video (part #{$next->id})", $next->cards->first(), fn () => $facebook->postWeekVideo($next)];
        }
        if ($card = $next) {
            if ($card->part?->story?->type === 'rashifal') {
                return ["Rashifal reel card #{$card->id}", $card, fn () => $facebook->postReel($card)];
            }

            return $this->cardJob($uid, $card, $facebook);
        }
        if ($lane === 'dated') {
            return null;
        }

        $card = $this->nextPendingCard($uid);

        return $card ? $this->cardJob($uid, $card, $facebook) : null;
    }

    protected function cardJob(int $uid, PartCard $card, FacebookService $facebook): array
    {
        // photo / reel / mix ratio — par bani-banayi video (Varshphal) hamesha reel
        $type = \App\Support\PrebuiltReel::is($card) ? 'reel' : $this->pickPostType($uid, 'fb');

        return ["{$type} card #{$card->id}", $card, fn () => $type === 'reel' ? $facebook->postReel($card) : $facebook->postPhoto($card)];
    }

    /**
     * Video YouTube ke liye ban chuka ho to wahi reuse. Agar YouTube auto-post chalu hai aur
     * abhi upload baaki / chal raha hai to ruko — warna video do baar banega (aur weekly me
     * Gemini voice ki free limit do baar lagegi). YouTube band ho to Facebook khud bana lega.
     */
    protected function videoReady(int $uid, Part $part, string $mp4): bool
    {
        $ytStatus = $part->cards->first()?->yt_status;
        $ytActive = Setting::getFor($uid, 'yt_auto_enabled', '0') === '1'
            && filled(Setting::getFor($uid, 'yt_refresh_token'));

        // YouTube abhi bana/upload kar raha — file adhoori ho sakti hai
        if ($ytActive && $ytStatus === 'posting') {
            return false;
        }
        if (Storage::disk('public')->exists($mp4)) {
            return true;
        }

        return ! ($ytActive && $ytStatus === null);
    }

    /** Time window ka slot abhi due hai aur use nahi hua? (Ek slot = ek post.) */
    protected function windowSlotDue(int $uid, Carbon $now): bool
    {
        $window = $this->activeWindow($uid, $now);
        if (! $window) {
            return false;
        }

        $slot = $this->currentSlot($window, $now);
        if ($slot === null) {
            return false;
        }

        $slotTime = $now->copy()->startOfDay()->addMinutes($slot);
        $last = Setting::getFor($uid, 'fb_auto_last_post_at');

        return ! ($last && Carbon::parse($last)->greaterThanOrEqualTo($slotTime));
    }

    protected function activeWindow(int $userId, Carbon $now): ?array
    {
        $windows = json_decode((string) Setting::getFor($userId, 'fb_auto_windows', '[]'), true) ?: [];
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
                    'interval' => max(15, (int) ($w['interval'] ?? 30)),
                ];
            }
        }

        return null;
    }

    protected function currentSlot(array $window, Carbon $now): ?int
    {
        $start = $this->toMinutes($window['start']);
        $end   = $this->toMinutes($window['end']);
        $iv    = max(15, (int) $window['interval']);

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

    /** Sirf is user ki published stories → parts → cards: pehla fb-unposted card. */
    protected function nextPendingCard(int $userId): ?PartCard
    {
        // 🔮 Varshphal video: Mesh → Meen kram me agli wali — baaki content ke saath random pool me (slot ke hisab se)
        $vp = Story::nextVarshphalCard($userId, 'facebook', 'fb_status');

        $stories = Story::autoPostable()
            ->where('user_id', $userId)
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('id')
            ->get();

        $randomPool = []; // shayari/joke/quote/quiz — random order me post honge

        foreach ($stories as $story) {
            if (! $story->targetsPlatform('facebook')) {
                continue; // ye story Facebook ke liye target nahi
            }
            if (in_array($story->type, ['rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video', 'panchang', 'varshphal'], true)) {
                continue; // upar nextJob() sambhalta hai — doosre din ka rashifal kabhi nahi
            }
            $isCollection = $story->isCollection();
            foreach ($story->parts as $part) {
                // 📚 Series (2-3 card ki Adult Kahani): kram me — shuru ho chuki ho to pehle wahi poori karo,
                // warna sirf uska pehla bhaag random pool me (aadhi kahani beech se kabhi na jaaye)
                if ($isCollection && Story::isSeriesPart($part)) {
                    $series = $part->cards->sortBy('sort_order')->values();
                    $next = $series->first(fn ($c) => $c->fb_status === null);
                    if ($next) {
                        if ($series->contains(fn ($c) => $c->fb_status !== null)) {
                            return $next;
                        }
                        $randomPool[] = [$next, $story->type];
                    }
                    continue;
                }
                foreach ($part->cards as $card) {
                    if ($card->fb_status !== null) {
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
        if ($vp) {
            $randomPool[] = [$vp, 'varshphal'];
        }

        return $this->pickSmart($userId, "fb", $randomPool); // type-wise, performance-weighted pick
    }
}
