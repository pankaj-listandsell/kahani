<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\InstagramService;
use App\Support\IgTokenAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Instagram Login (IGAA…) long-lived token 60 din me expire hota hai. Use refresh na karo to
 * auto-post chup-chaap har ghante "token expired" cooldown me atka rehta hai.
 * Ye command har user ka IG Login token refresh karta hai (naya 60 din).
 * Facebook Graph (EAA…) Page tokens par refresh lagu nahi — wo alag tareeke se long-lived hote hain.
 *
 * Saath me har 6 ghante HAR token (IGAA aur EAA dono) ki jaanch: Meta token cancel kar de (password badla,
 * security check…) to refresh se wapas nahi aata — tab panel me lal chetavni (IgTokenAlert), taaki
 * naya token daala ja sake. Token theek ho to chetavni hat jaati hai.
 */
class RefreshInstagramTokens extends Command
{
    protected $signature = 'instagram:refresh-tokens {--user= : Sirf is user id ke liye} {--force : 2 din wala gap aur 6 ghante wali jaanch ka gap ignore karo}';

    /** Itne ghante me ek baar refresh kaafi hai (token 60 din chalta hai). */
    private const MIN_HOURS_BETWEEN = 48;

    /** Token ki jaanch (ek halki GET request) itne ghante me ek baar. */
    private const CHECK_HOURS = 6;

    protected $description = 'Instagram tokens: IGAA refresh (60 din aage) + har token ki jaanch, kharab ho to panel me chetavni';

    public function handle(): int
    {
        $userIds = Setting::where('key', 'ig_access_token')
            ->whereNotNull('value')->where('value', '!=', '')
            ->pluck('user_id')->unique();

        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        foreach ($userIds as $uid) {
            $uid = (int) $uid;
            $token = (string) Setting::getFor($uid, 'ig_access_token');
            if ($token === '') {
                continue;
            }

            $this->healthCheck($uid);

            if (! str_starts_with($token, 'IG')) {
                continue; // Facebook Graph token — refresh ka ye tareeka nahi (jaanch upar ho gayi)
            }

            // Ye har ghante schedule hota hai (PC/scheduler band rehne par bhi agli baar pakad le) —
            // haal hi me refresh hua hai to API ko dobara mat chhedo
            $last = Setting::getFor($uid, 'ig_token_refreshed_at');
            if (! $this->option('force') && $last && now()->diffInHours($last, true) < self::MIN_HOURS_BETWEEN) {
                continue;
            }

            try {
                $res = Http::timeout(20)->get('https://graph.instagram.com/refresh_access_token', [
                    'grant_type'   => 'ig_refresh_token',
                    'access_token' => $token,
                ]);

                $new = $res->json('access_token');
                if ($res->failed() || ! $new) {
                    $err = $res->json('error.message') ?? ('HTTP ' . $res->status());
                    Log::warning('IG token refresh fail', ['user' => $uid, 'error' => $err]);
                    $this->warn("User #{$uid}: refresh fail — {$err}");
                    if (IgTokenAlert::record($uid, $err)) {
                        $this->warn("User #{$uid}: panel me chetavni lagi — naya token chahiye.");
                    }

                    continue;
                }

                Setting::putFor($uid, 'ig_access_token', $new);
                $days = (int) round(((int) $res->json('expires_in', 0)) / 86400);
                Setting::putFor($uid, 'ig_token_refreshed_at', now()->toIso8601String());
                IgTokenAlert::clear($uid);
                $this->info("User #{$uid}: token refresh ho gaya (~{$days} din valid).");
            } catch (\Throwable $e) {
                Log::warning('IG token refresh error', ['user' => $uid, 'error' => $e->getMessage()]);
                $this->warn("User #{$uid}: refresh error — {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    /** Har 6 ghante: token kaam karta hai? Nahi → chetavni; haan → chetavni hatao. Network ki galti par kuch nahi badalta. */
    private function healthCheck(int $uid): void
    {
        $last = Setting::getFor($uid, 'ig_token_checked_at');
        if (! $this->option('force') && $last && now()->diffInHours($last, true) < self::CHECK_HOURS) {
            return;
        }
        Setting::putFor($uid, 'ig_token_checked_at', now()->toIso8601String());

        try {
            $h = app(InstagramService::class)->forUser($uid)->checkTokenHealth();
        } catch (\Throwable $e) {
            return;
        }

        if (in_array($h['status'], ['active', 'expiring_soon'], true)) {
            IgTokenAlert::clear($uid);
            if ($h['status'] === 'expiring_soon') {
                $this->warn("User #{$uid}: token {$h['days_left']} din me expire hoga.");
            }

            return;
        }
        if ($h['status'] === 'expired' && IgTokenAlert::record($uid, $h['message'])) {
            $this->warn("User #{$uid}: token kaam nahi kar raha — {$h['message']}");
        }
    }
}
