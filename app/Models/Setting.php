<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['user_id', 'key', 'value'];

    /**
     * Ye settings DB (aur cache) me ENCRYPTED rehti hain — DB dump / backup leak hone par bhi
     * kisi ka Page / channel / IG account na khule. getFor/putFor khud encrypt/decrypt karte hain.
     * Dhyan: APP_KEY badla to ye tokens padhe nahi jaayenge (dobara connect karna padega).
     */
    public const ENCRYPTED_KEYS = ['ig_access_token', 'fb_page_token', 'yt_access_token', 'yt_refresh_token', 'gemini_api_key', 'cf_api_token'];

    public static function isEncryptedKey(string $key): bool
    {
        return in_array($key, self::ENCRYPTED_KEYS, true);
    }

    /** Encrypted value kholo; purani plaintext value (encryption se pehle ki) jaisi hai waisi. */
    public static function decryptValue(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    /** Token page par dikhane ke liye: "IGAAxx…(saved)…a1b2". */
    public static function mask(?string $secret): ?string
    {
        if (! filled($secret)) {
            return null;
        }

        return mb_substr($secret, 0, 6) . '…' . mb_substr($secret, -4);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* ===================================================================
     |  Per-user (explicit user id) — services & console commands isse use karein
     * =================================================================== */

    public static function getFor(?int $userId, string $key, mixed $default = null): mixed
    {
        if (! $userId) {
            return $default;
        }

        // Sirf DB ki asli value cache karo ([] = row nahi hai). Default cache me
        // nahi jaata, warna pehle caller ka default baaki sab callers ko milta.
        $cached = Cache::rememberForever(static::cacheKey($userId, $key), function () use ($userId, $key) {
            $row = static::where('user_id', $userId)->where('key', $key)->first();

            return $row ? [$row->value] : [];
        });

        if (! $cached) {
            return $default;
        }

        // Cache me bhi encrypted hi rehta hai — sirf yahan kholte hain
        return static::isEncryptedKey($key) ? static::decryptValue($cached[0]) : $cached[0];
    }

    protected static function cacheKey(int $userId, string $key): string
    {
        return "setting.v2.{$userId}.{$key}";
    }

    public static function putFor(int $userId, string $key, ?string $value): void
    {
        if (static::isEncryptedKey($key) && filled($value)) {
            $value = Crypt::encryptString($value);
        }

        static::updateOrCreate(
            ['user_id' => $userId, 'key' => $key],
            ['value' => $value],
        );
        Cache::forget(static::cacheKey($userId, $key));
    }

    public static function removeFor(int $userId, string $key): void
    {
        static::where('user_id', $userId)->where('key', $key)->delete();
        Cache::forget(static::cacheKey($userId, $key));
    }

    /* ===================================================================
     |  Current logged-in user ke liye convenience wrappers (request context)
     * =================================================================== */

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::getFor(Auth::id(), $key, $default);
    }

    public static function put(string $key, ?string $value): void
    {
        if ($userId = Auth::id()) {
            static::putFor($userId, $key, $value);
        }
    }
}
