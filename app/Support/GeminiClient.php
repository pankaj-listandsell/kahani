<?php

namespace App\Support;

use App\Models\AiUsage;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gemini API multi-key rotation + cooldown helper.
 *
 * Key priority:
 *  1. User Settings (`gemini_api_key` — single ya comma/newline-separated)
 *  2. Agar user ne Settings me nahi daali to `.env` (`GEMINI_API_KEY` / `GEMINI_API_KEYS`)
 *
 * Jab ek key par 429 (rate/daily quota) ya 401/403 aata hai, use Cache me
 * cooldown par daal kar turant agli available key try ki jaati hai.
 */
class GeminiClient
{
    /** @var array<int, ?int> Scoped user IDs (background jobs / queue ke liye) */
    private static array $userStack = [];

    /**
     * Background jobs / cron me current user scope set karne ke liye.
     */
    public static function withUser(?int $userId, callable $callback): mixed
    {
        self::$userStack[] = $userId;

        try {
            return $callback();
        } finally {
            array_pop(self::$userStack);
        }
    }

    public static function currentUserId(): ?int
    {
        if (self::$userStack !== []) {
            $top = end(self::$userStack);

            return $top ?: null;
        }

        return Auth::id();
    }

    /** Comma, space, semicolon ya newline se alag ki gayi keys parse karo. */
    public static function parseKeys(?string $raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', trim($raw)) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts))));
    }

    /** User Settings me saved Gemini keys (khaali = [] ). */
    public static function userKeys(?int $userId = null): array
    {
        $uid = $userId ?? self::currentUserId();
        if (! $uid) {
            return [];
        }

        return self::parseKeys((string) Setting::getFor($uid, 'gemini_api_key', ''));
    }

    /** `.env` (`GEMINI_API_KEY` + `GEMINI_API_KEYS`) se keys. */
    public static function envKeys(): array
    {
        return array_values(array_unique(array_merge(
            self::parseKeys((string) config('services.gemini.key', '')),
            self::parseKeys((string) config('services.gemini.keys', '')),
        )));
    }

    /** Active keys: pehle user Settings, na ho to `.env`. */
    public static function keys(?int $userId = null): array
    {
        $user = self::userKeys($userId);

        return $user !== [] ? $user : self::envKeys();
    }

    /** Keys kahan se aa rahi hain: 'user' | 'env' | 'none'. */
    public static function source(?int $userId = null): string
    {
        if (self::userKeys($userId) !== []) {
            return 'user';
        }

        return self::envKeys() !== [] ? 'env' : 'none';
    }

    public static function hasKeys(?int $userId = null): bool
    {
        return self::keys($userId) !== [];
    }

    /** @return list<string> */
    public static function maskedList(array $keys): array
    {
        return array_map(fn (string $k) => Setting::mask($k) ?? '***', $keys);
    }

    /**
     * Gemini `generateContent` call karo — har model par pehle sabhi active keys
     * rotate karta hai, phir zaroorat padne par agle model par jaata hai.
     *
     * Options:
     *  - userId: ?int (explicit user scope)
     *  - retry503: bool (default true — 503 par 2s baad ek retry)
     *  - stripThinkingOnNon25: bool (default true — non-2.5 models se thinkingConfig hatao)
     *  - accept: callable(Response): bool (200 response usable hai ya nahi; false → agla model)
     *  - throw: bool (default true — false par last Response return kare)
     */
    public static function generateContent(
        array|string $models,
        array $payload,
        int $timeout = 60,
        array $options = [],
    ): Response {
        $models = array_values(array_filter((array) $models));
        $userId = $options['userId'] ?? null;
        $keys   = self::keys($userId);

        if ($keys === []) {
            throw new \RuntimeException('Gemini API key set nahi (Settings ya .env GEMINI_API_KEY me daalo).');
        }

        $stripThinking = $options['stripThinkingOnNon25'] ?? true;
        $retry503      = $options['retry503'] ?? true;
        $accept        = $options['accept'] ?? null;
        $throw         = $options['throw'] ?? true;

        $errors  = [];
        $lastRes = null;

        // 🤖 AI Quota page ke liye har request ka hisaab (kis user ki key, kis studio ke liye)
        $usageUser    = $userId ?? self::currentUserId();
        $usageFeature = $options['feature'] ?? null;

        // Band/404 model ko cache karke skip karo (agar aur live models list me baaki hon)
        $live = array_values(array_filter($models, fn (string $m) => ! Cache::get('gemini.dead.' . sha1($m))));
        if ($live !== []) {
            $models = $live;
        }

        foreach ($models as $model) {
            $body = $payload;
            if ($stripThinking && ! str_starts_with($model, 'gemini-2.5')) {
                unset($body['generationConfig']['thinkingConfig']);
            }

            $url         = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
            $attemptKeys = self::orderKeys($keys, $model);

            foreach ($attemptKeys as $key) {
                $res   = null;
                $waits = $retry503 ? [0, 2] : [0];

                foreach ($waits as $i => $wait) {
                    if ($wait > 0) {
                        sleep($wait);
                    }

                    try {
                        $res = Http::timeout($timeout)
                            ->withHeaders([
                                'x-goog-api-key' => $key,
                                'Content-Type'   => 'application/json',
                            ])
                            ->post($url, $body);
                    } catch (ConnectionException $e) {
                        // Model latak gaya (timeout) → poora kaam mat roko, agla model try karo
                        Log::warning('Gemini timeout', ['model' => $model, 'error' => $e->getMessage()]);
                        $errors[] = "{$model}: jawab nahi aaya (timeout)";
                        AiUsage::record($usageUser, $key, $model, null, $usageFeature);
                        break 2;
                    }

                    $lastRes = $res;
                    AiUsage::record($usageUser, $key, $model, $res, $usageFeature);

                    if ($res->successful()) {
                        if (! $accept || $accept($res)) {
                            return $res;
                        }

                        $errors[] = "{$model}: empty response";
                        break 2; // 200 par empty/blocked → is model ko chhod kar agla model
                    }

                    if ($res->status() === 503 && $i === 0 && count($waits) > 1) {
                        continue;
                    }

                    break;
                }

                if ($res && self::isKeyError($res)) {
                    self::markCooldown($key, $model, $res);
                    Log::warning('Gemini key rotated', [
                        'model'  => $model,
                        'status' => $res->status(),
                        'key'    => Setting::mask($key),
                    ]);
                    $errors[] = "{$model}: " . ($res->json('error.message') ?? ('HTTP ' . $res->status()));
                    continue;
                }

                if ($res && $res->status() === 404) {
                    Cache::put('gemini.dead.' . sha1($model), 1, 21600);
                }

                // Google purane model nayi keys ke liye band karta hai (404), purani key par wahi chalta hai → agli key
                if ($res && $res->status() === 404) {
                    Cache::put('gemini.cd.' . sha1($key . '|' . $model), time() + 86400, 86400);
                    Log::warning('Gemini model is key par band', ['model' => $model, 'key' => Setting::mask($key)]);
                    $errors[] = "{$model}: is API key par band hai (404)";
                    continue;
                }

                $errors[] = $model . ': ' . ($res?->status() === 503
                    ? 'busy (503) — 1-2 minute baad dobara try karo'
                    : ($res?->json('error.message') ?? ('HTTP ' . ($res?->status() ?? 0))));
                break; // non-key error (e.g. 503 ya 400 payload) → agla model
            }
        }

        if (! $throw && $lastRes !== null) {
            return $lastRes;
        }

        throw new \RuntimeException('Gemini AI API Error: ' . implode(' | ', array_unique($errors)));
    }

    /** Available keys pehle; agar sab cooldown me hon to sabse pehle expire hone wali 1 key try karo. */
    protected static function orderKeys(array $keys, string $model): array
    {
        $now       = time();
        $available = [];
        $cooled    = [];

        foreach ($keys as $key) {
            $until = self::cooldownUntil($key, $model);
            if ($until <= $now) {
                $available[] = $key;
            } else {
                $cooled[] = [$until, $key];
            }
        }

        if ($available !== []) {
            return $available;
        }

        usort($cooled, fn (array $a, array $b) => $a[0] <=> $b[0]);

        return $cooled !== [] ? [$cooled[0][1]] : [];
    }

    /**
     * AI Quota page ke liye: ye key is model par abhi kis haal me hai.
     *
     * @return array{state: 'ok'|'cooldown'|'invalid', until: ?int}  until = unix time jab tak ruki hai
     */
    public static function keyState(string $key, string $model): array
    {
        $now     = time();
        $invalid = (int) Cache::get('gemini.invalid.' . sha1($key), 0);
        if ($invalid > $now) {
            return ['state' => 'invalid', 'until' => $invalid];
        }

        $cooldown = (int) Cache::get('gemini.cd.' . sha1($key . '|' . $model), 0);

        return $cooldown > $now ? ['state' => 'cooldown', 'until' => $cooldown] : ['state' => 'ok', 'until' => null];
    }

    protected static function cooldownUntil(string $key, string $model): int
    {
        $invalid = (int) Cache::get('gemini.invalid.' . sha1($key), 0);
        $modelCd = (int) Cache::get('gemini.cd.' . sha1($key . '|' . $model), 0);

        return max($invalid, $modelCd);
    }

    protected static function isKeyError(Response $res): bool
    {
        $status = $res->status();
        if (in_array($status, [401, 403, 429], true)) {
            return true;
        }

        if ($status === 400) {
            $msg = (string) ($res->json('error.message') ?? '');

            return (bool) preg_match('/api[_ ]?key|API_KEY_INVALID|key.*expired|key.*not valid/i', $msg);
        }

        return false;
    }

    protected static function markCooldown(string $key, string $model, Response $res): void
    {
        $status = $res->status();
        $msg    = (string) ($res->json('error.message') ?? '');

        if ($status !== 429) {
            Cache::put('gemini.invalid.' . sha1($key), time() + 1800, 1800);

            return;
        }

        $seconds = self::retrySeconds($res, $msg);
        Cache::put('gemini.cd.' . sha1($key . '|' . $model), time() + $seconds, $seconds);
    }

    protected static function retrySeconds(Response $res, string $msg): int
    {
        $header = $res->header('Retry-After');
        if (is_numeric($header) && (int) $header > 0) {
            return max(30, min(43200, (int) $header));
        }

        foreach ((array) $res->json('error.details', []) as $detail) {
            if (is_array($detail) && isset($detail['retryDelay']) && preg_match('/(\d+)/', (string) $detail['retryDelay'], $m)) {
                return max(30, min(43200, (int) $m[1]));
            }
        }

        if (preg_match('/per\s*day|daily|PerDay|limit:\s*0|GenerateRequestsPerDay/i', $msg)) {
            return 21600; // 6 ghante cooldown
        }

        return 65; // RPM / TPM limit
    }
}
