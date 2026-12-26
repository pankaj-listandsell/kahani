<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\HandlesAutoPostFailures;
use App\Exceptions\CardBusyException;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use App\Services\InstagramService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class InstagramAutoPost extends Command
{
    use HandlesAutoPostFailures;

    protected $signature = 'instagram:auto-post {--force : Ignore enabled + window + interval checks and post one now} {--user= : Sirf is user id ke liye chalao}';

    protected $description = 'Har user ke apne Instagram account par next pending card auto-post karo (unke time windows ke andar)';

    public function handle(InstagramService $instagram): int
    {
        $force = (bool) $this->option('force');
        $now = Carbon::now();

        // Jin users ne apna IG access token set kiya hai, unhi ke liye chalao.
        $userIds = Setting::where('key', 'ig_access_token')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->pluck('user_id')
            ->unique();

        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        if ($userIds->isEmpty()) {
            $this->info('Kisi user ne Instagram configure nahi kiya.');

            return self::SUCCESS;
        }

        foreach (User::whereIn('id', $userIds)->get() as $user) {
            $this->runIsolated($user->id, 'ig', fn () => $this->runForUser($instagram, $user, $now, $force));
        }

        return self::SUCCESS;
    }

    /**
     * Ek user ke liye poori auto-post logic.
     */
    protected function runForUser(InstagramService $instagram, User $user, Carbon $now, bool $force): void
    {
        $uid = $user->id;

        if (! $force && Setting::getFor($uid, 'ig_auto_enabled', '0') !== '1') {
            return;
        }

        if (! $instagram->forUser($uid)->isConfigured()) {
            $this->warn("User #{$uid}: Instagram configured nahi.");

            return;
        }

        if (! $force && $until = $this->cooldownUntil($uid, 'ig', $now)) {
            $this->warn("User #{$uid}: Instagram cooldown (until {$until}) — skip.");

            return;
        }

        $lanes = ['all']; // --force: slot / lane ki koi shart nahi
        if (! $force) {
            // 🎯 Best Time ON ho to: time window = sirf rashifal/panchang, best ghante = baaki content
            $lanes = $this->dueLanes($uid, 'ig', $now, $this->windowSlotDue($uid, $now));
            if (! $lanes) {
                return; // abhi koi slot due nahi
            }
        }

        $card = null;
        $lane = 'all';
        foreach ($lanes as $lane) {
            if ($card = $this->nextPendingCard($uid, $lane)) {
                break;
            }
        }
        if (! $card) {
            return; // is user ki saari cards post ho chuki
        }

        // photo / reel / mix ratio — par bani-banayi video (Varshphal) hamesha reel
        $type = \App\Support\PrebuiltReel::is($card) ? 'reel' : $this->pickPostType($uid, 'ig');

        try {
            $id = $type === 'reel' ? $instagram->postReel($card) : $instagram->postCard($card);
            $this->recordSuccess($uid, 'ig', $now, $lane);
            $this->info("User #{$uid}: posted {$type} card #{$card->id} → media {$id}");
        } catch (CardBusyException $e) {
            $this->warn("User #{$uid}: " . $e->getMessage()); // button se post ho raha hai — slot rehne do
        } catch (\Throwable $e) {
            $this->error("User #{$uid} card #{$card->id} failed: " . $e->getMessage());
            $this->recordFailure($uid, 'ig', $card, $e, $now, $lane);
        }
    }

    /**
     * Time window ka slot abhi due hai aur use nahi hua?
     *
     * Post sirf FIXED clock-slots par ho: window start se interval ke exact multiples
     * (jaise 2:00, 2:10, 2:20 … 3:00). Agar last post is slot ke time par ya uske baad hua hai,
     * matlab ye slot pehle hi serve ho chuka — dobara nahi. (Ek slot = ek post.)
     */
    protected function windowSlotDue(int $uid, Carbon $now): bool
    {
        $window = $this->activeWindow($uid, $now);
        if (! $window) {
            return false; // is user ke window ke bahar
        }

        $slot = $this->currentSlot($window, $now);
        if ($slot === null) {
            return false;
        }

        $slotTime = $now->copy()->startOfDay()->addMinutes($slot);
        $last = Setting::getFor($uid, 'ig_auto_last_post_at');

        return ! ($last && Carbon::parse($last)->greaterThanOrEqualTo($slotTime));
    }

    /**
     * Is user ke abhi ke time par active window (agar koi hai).
     */
    protected function activeWindow(int $userId, Carbon $now): ?array
    {
        $windows = json_decode((string) Setting::getFor($userId, 'ig_auto_windows', '[]'), true) ?: [];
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
                    'interval' => max(5, (int) ($w['interval'] ?? 30)),
                ];
            }
        }

        return null;
    }

    /**
     * Abhi ke time par is window ka current fixed slot (minutes-from-midnight),
     * ya null agar koi slot due nahi.
     *
     * Slots = start, start+interval, start+2·interval, … (<= end).
     * Return karta hai sabse recent slot jo `now` par ya usse pehle aa chuka
     * — isse ek tick miss hone par bhi catch-up ho jaata hai, par post hamesha
     * slot-time se align rehta hai.
     */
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
            return null; // window ke bahar
        }

        // now par ya usse pehle aane wala sabse recent slot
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

    /**
     * Sirf is user ki published stories → parts (order) → cards (order): pehla unposted card.
     *
     * @param  string  $lane  all = sab kuch | dated = sirf rashifal / panchang | pool = unke siwa sab
     */
    protected function nextPendingCard(int $userId, string $lane = 'all')
    {
        // Aaj ka rashifal sabse pehle (sirf apne din, Mesh→Meen kram me)
        if ($lane !== 'pool' && $rashi = Story::nextRashifalCard($userId, 'instagram', 'ig_status')) {
            return $rashi;
        }
        if ($lane === 'dated') {
            return null;
        }

        // 🔮 Varshphal video: Mesh → Meen kram me agli wali — baaki content ke saath random pool me (slot ke hisab se)
        $vp = Story::nextVarshphalCard($userId, 'instagram', 'ig_status');

        $stories = Story::autoPostable()
            ->where('user_id', $userId)
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards'])
            ->orderBy('id')
            ->get();

        $randomPool = []; // shayari/joke/quote/quiz — random order me post honge

        foreach ($stories as $story) {
            if (! $story->targetsPlatform('instagram')) {
                continue; // ye story Instagram ke liye target nahi
            }
            if (in_array($story->type, ['rashifal', 'panchang', 'varshphal'], true)) {
                continue; // upar nextRashifalCard() sambhalta hai — doosre din ka rashifal kabhi nahi
            }
            $isCollection = $story->isCollection();
            foreach ($story->parts as $part) {
                // 📚 Series (2-3 card ki Adult Kahani): kram me — shuru ho chuki ho to pehle wahi poori karo,
                // warna sirf uska pehla bhaag random pool me (aadhi kahani beech se kabhi na jaaye)
                if ($isCollection && Story::isSeriesPart($part)) {
                    $series = $part->cards->sortBy('sort_order')->values();
                    $next = $series->first(fn ($c) => $c->ig_status === null);
                    if ($next) {
                        if ($series->contains(fn ($c) => $c->ig_status !== null)) {
                            return $next;
                        }
                        $randomPool[] = [$next, $story->type];
                    }
                    continue;
                }
                foreach ($part->cards as $card) {
                    // Sirf fresh cards (jo abhi tak kabhi post/queue/fail nahi hue).
                    if ($card->ig_status !== null) {
                        continue;
                    }
                    if ($isCollection) {
                        $randomPool[] = [$card, $story->type]; // baad me random se ek chunenge
                    } else {
                        return $card; // story: sequence (line-by-line) me
                    }
                }
            }
        }

        // Story cards khatam — collection (shayari/joke/quote/quiz) se RANDOM ek
        if ($vp) {
            $randomPool[] = [$vp, 'varshphal'];
        }

        return $this->pickSmart($userId, "ig", $randomPool); // type-wise, performance-weighted pick
    }
}
