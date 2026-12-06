<?php

namespace App\Support;

use App\Models\Setting;

/**
 * 🔴 Instagram token kaam karna band kare to panel me saaf chetavni.
 *
 * Pehle token cancel / expire hone par galti sirf log file me jaati thi — auto-post chup-chaap har
 * ghante ruk jaata tha aur pata hi nahi chalta tha. Ab teen jagah se yahan likha jaata hai:
 *   - instagram:refresh-tokens (har 6 ghante token ki jaanch + refresh fail),
 *   - auto-post (post karte waqt token ki galti),
 * aur naya token save hone / refresh ya post safal hone par hat jaata hai.
 * Layout har page ke upar lal patti dikhata hai (sirf us user ko jiska token kharab hai).
 */
class IgTokenAlert
{
    public const KEY = 'ig_token_error';
    public const KEY_AT = 'ig_token_error_at';

    /** Meta / Instagram ki wo galtiyan jinka matlab hai: token ab kaam nahi karega (naya chahiye). */
    public static function isAuthError(?string $message): bool
    {
        return (bool) preg_match(
            '/error validating access token|session has been invalidated|session has expired|has expired on|'
            . 'log in to www\.instagram\.com|cannot access the app|invalid oauth|oauthexception|'
            . 'access token.{0,40}(expired|invalid|revoked)|user has not authorized|code"?\s*:?\s*190\b/i',
            (string) $message
        );
    }

    /** Galti token wali ho to user ke liye yaad rakho (dusri galtiyan — network, video — nahi). */
    public static function record(int $userId, ?string $message): bool
    {
        if (! self::isAuthError($message)) {
            return false;
        }
        $message = mb_substr(trim((string) $message), 0, 400);
        if ((string) Setting::getFor($userId, self::KEY) !== $message) {
            Setting::putFor($userId, self::KEY, $message);
            Setting::putFor($userId, self::KEY_AT, now()->toIso8601String());
        }

        return true;
    }

    public static function clear(int $userId): void
    {
        if (filled(Setting::getFor($userId, self::KEY))) {
            Setting::putFor($userId, self::KEY, null);
            Setting::putFor($userId, self::KEY_AT, null);
        }
    }

    /** @return array{message: string, reason: string, at: ?string}|null */
    public static function get(?int $userId): ?array
    {
        if (! $userId) {
            return null;
        }
        $message = (string) Setting::getFor($userId, self::KEY);
        if ($message === '') {
            return null;
        }

        return ['message' => $message, 'reason' => self::reason($message), 'at' => Setting::getFor($userId, self::KEY_AT)];
    }

    /** Meta ki angrezi galti → seedhi Hinglish wajah + kya karna hai. */
    public static function reason(string $message): string
    {
        return match (true) {
            (bool) preg_match('/invalidated|changed their password/i', $message)
                => 'Meta ne token cancel kar diya (password badla, "sab jagah se logout" hua, ya security check). Refresh se wapas nahi aata — naya token banana padega.',
            (bool) preg_match('/log in to www\.instagram\.com|cannot access the app/i', $message)
                => 'Instagram ne security check lagaya hai. instagram.com par login karke jo kahe wo poora karein, phir naya token daalein.',
            (bool) preg_match('/expired/i', $message)
                => 'Token ki muddat khatam ho gayi. Naya token banakar daalein (Facebook Page wala EAA… token apne aap expire nahi hota).',
            default => 'Token ab kaam nahi kar raha. Naya token banakar daalein.',
        };
    }
}
