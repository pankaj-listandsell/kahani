<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Instagram Login (IGAA…) long-lived token 60 din me expire hota hai. Use refresh na karo to
 * auto-post chup-chaap har ghante "token expired" cooldown me atka rehta hai.
 * Ye command har user ka IG Login token refresh karta hai (naya 60 din).
 * Facebook Graph (EAA…) Page tokens par lagu nahi — wo alag tareeke se long-lived hote hain.
 */
class RefreshInstagramTokens extends Command
{
    protected $signature = 'instagram:refresh-tokens {--user= : Sirf is user id ke liye} {--force : 2 din wala gap ignore karo}';

    /** Itne ghante me ek baar refresh kaafi hai (token 60 din chalta hai). */
    private const MIN_HOURS_BETWEEN = 48;

    protected $description = 'Instagram Login (IGAA) access tokens refresh karo — 60 din ka expiry aage badhao';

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

            if (! str_starts_with($token, 'IG')) {
                continue; // Facebook Graph token — refresh ka ye tareeka nahi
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

                    continue;
                }

                Setting::putFor($uid, 'ig_access_token', $new);
                $days = (int) round(((int) $res->json('expires_in', 0)) / 86400);
                Setting::putFor($uid, 'ig_token_refreshed_at', now()->toIso8601String());
                $this->info("User #{$uid}: token refresh ho gaya (~{$days} din valid).");
            } catch (\Throwable $e) {
                Log::warning('IG token refresh error', ['user' => $uid, 'error' => $e->getMessage()]);
                $this->warn("User #{$uid}: refresh error — {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
