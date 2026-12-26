<?php

namespace App\Models;

use App\Support\Menu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;

/**
 * 🤖 Gemini ki requests ka roz ka hisaab (AI Quota page).
 *
 * Google "kitni limit bachi hai" API se nahi batata. Jo pata chalta hai:
 *  - humne aaj kitni requests ki (ye table),
 *  - limit lagne par (429) Google jo roz ki limit batata hai (`day_limit`).
 * "Bachi hui" limit inhi dono ka andaza hai.
 */
class AiUsage extends Model
{
    protected $fillable = [
        'day', 'user_id', 'key_hash', 'key_mask', 'model', 'feature',
        'requests', 'ok_count', 'limit_count', 'daily_limit_count', 'error_count', 'tokens', 'day_limit',
    ];

    /** Google ki free limit Pacific time ki aadhi-raat ko reset hoti hai. */
    public const QUOTA_TIMEZONE = 'America/Los_Angeles';

    /** Cron / background commands ke naam (menu me nahi hote). */
    private const COMMAND_LABELS = [
        'cmd:instagram:auto-post'     => '⏱ Instagram auto-post (cron)',
        'cmd:youtube:auto-post'       => '⏱ YouTube auto-post (cron)',
        'cmd:facebook:auto-post'      => '⏱ Facebook auto-post (cron)',
        'cmd:youtube:long-rashifal'   => '⏱ Long Rashifal upload (cron)',
        'cmd:instagram:rashifal-post' => '⏱ Rashifal Post (cron)',
        'cmd:instagram:post-scheduled' => '⏱ Schedule ki hui video (cron)',
        'cmd:queue:work'              => '⏱ Background jobs (bulk reels / posts)',
        'cmd:console'                 => '⏱ Server command',
        'cards'                       => '🃏 Card (reel / cover / caption)',
        'parts'                       => '🃏 Part / cards editor',
        'other'                       => 'Anya',
    ];

    /** Google ke hisaab se aaj ki tarikh (Y-m-d). */
    public static function today(): string
    {
        return now(self::QUOTA_TIMEZONE)->toDateString();
    }

    /** Roz ki limit agli baar kab reset hogi (app ke timezone me). */
    public static function nextReset(): \Illuminate\Support\Carbon
    {
        return now(self::QUOTA_TIMEZONE)->addDay()->startOfDay()->setTimezone(config('app.timezone'));
    }

    /**
     * Ek Gemini request darj karo. $res null = jawab aaya hi nahi (timeout).
     * Hisaab rakhna kabhi AI call ko fail na kare (jaise live par table abhi bana na ho) — isliye sab try/catch me.
     */
    public static function record(?int $userId, string $key, string $model, ?Response $res, ?string $feature = null): void
    {
        try {
            $ok = $res?->successful() ?? false;
            $limited = $res?->status() === 429;
            [$dayLimit, $dailyHit] = $limited ? self::quotaFrom($res) : [null, false];
            $tokens = $ok ? max(0, (int) $res->json('usageMetadata.totalTokenCount', 0)) : 0;
            $now = now();

            DB::table('ai_usages')->upsert([[
                'day'               => self::today(),
                'user_id'           => (int) $userId,
                'key_hash'          => sha1($key),
                'key_mask'          => Setting::mask($key),
                'model'             => mb_substr($model, 0, 80),
                'feature'           => self::feature($feature),
                'requests'          => 1,
                'ok_count'          => (int) $ok,
                'limit_count'       => (int) $limited,
                'daily_limit_count' => (int) $dailyHit,
                'error_count'       => (int) (! $ok && ! $limited),
                'tokens'            => $tokens,
                'day_limit'         => $dayLimit,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]], ['day', 'user_id', 'key_hash', 'model', 'feature'], [
                'requests'          => DB::raw('requests + 1'),
                'ok_count'          => DB::raw('ok_count + ' . (int) $ok),
                'limit_count'       => DB::raw('limit_count + ' . (int) $limited),
                'daily_limit_count' => DB::raw('daily_limit_count + ' . (int) $dailyHit),
                'error_count'       => DB::raw('error_count + ' . (int) (! $ok && ! $limited)),
                'tokens'            => DB::raw('tokens + ' . $tokens),
                'day_limit'         => DB::raw($dayLimit === null ? 'day_limit' : (string) $dayLimit),
                'updated_at'        => $now,
            ]);
        } catch (\Throwable $e) {
            // jaan-boojh kar chup — AI ka kaam chalta rahe
        }
    }

    /**
     * 429 ke jawab se: [roz ki request-limit (pata ho to), kya ROZ ki limit khatam hui].
     * Google `QuotaFailure.violations[]` me quotaId deta hai (…PerDay… / …PerMinute…) aur kabhi quotaValue.
     *
     * @return array{0: ?int, 1: bool}
     */
    public static function quotaFrom(Response $res): array
    {
        $dayLimit = null;
        $dailyHit = false;

        foreach ((array) $res->json('error.details', []) as $detail) {
            foreach ((array) ($detail['violations'] ?? []) as $v) {
                $id = (string) ($v['quotaId'] ?? '');
                if (! str_contains($id, 'PerDay') || ! str_contains($id, 'Requests')) {
                    continue; // per-minute ya token wali limit — thodi der me khud khul jaati hai
                }
                $dailyHit = true;
                if (is_numeric($v['quotaValue'] ?? null)) {
                    $dayLimit = (int) $v['quotaValue'];
                }
            }
        }

        // "limit: 0" = is key par ye model free me chalta hi nahi (quotaValue tab nahi aata)
        if ($dailyHit && $dayLimit === null && preg_match('/free_tier_requests, limit: 0\b/', (string) $res->json('error.message'))) {
            $dayLimit = 0;
        }

        return [$dayLimit, $dailyHit];
    }

    /**
     * Ye request kis studio / kaam ke liye hai: web request me us page ka menu (rashifal, pandit_studio…),
     * cron / queue me command ka naam ("cmd:youtube:auto-post").
     */
    public static function feature(?string $explicit = null): string
    {
        if (filled($explicit)) {
            return mb_substr((string) $explicit, 0, 60);
        }

        $route = (string) request()->route()?->getName();
        if ($route !== '') {
            if ($key = Menu::keyForRoute($route)) {
                return $key;
            }
            $parts = explode('.', $route);
            $segment = $parts[0] === 'admin' ? ($parts[1] ?? '') : $parts[0];

            return $segment !== '' ? mb_substr($segment, 0, 60) : 'other';
        }

        $command = (string) ($_SERVER['argv'][1] ?? '');

        return preg_match('/^[a-z][a-z0-9:_-]{1,50}$/', $command) ? 'cmd:' . $command : 'cmd:console';
    }

    /** Page par dikhne wala naam. */
    public static function featureLabel(string $feature): string
    {
        if ($menu = Menu::all()[$feature] ?? null) {
            return $menu['icon'] . ' ' . $menu['label'];
        }

        return self::COMMAND_LABELS[$feature]
            ?? (str_starts_with($feature, 'cmd:') ? '⏱ ' . substr($feature, 4) : ucfirst(str_replace('_', ' ', $feature)));
    }

    /** Model ka kaam: awaaz / tasveer / likhna. */
    public static function modelKind(string $model): string
    {
        return match (true) {
            str_contains($model, 'tts')   => '🎙 Awaaz',
            str_contains($model, 'image') => '🖼 Tasveer',
            default                       => '📝 Likhna',
        };
    }
}
