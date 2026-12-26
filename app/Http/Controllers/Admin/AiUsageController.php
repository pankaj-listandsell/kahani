<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\Setting;
use App\Support\GeminiClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 🤖 AI Quota — Gemini ki kaunsi key aaj kitni chali, kahan limit lagi, aur kaunsa studio sabse zyada kha raha hai.
 * Admin ko sabka hisaab dikhta hai, baaki users ko sirf apna.
 */
class AiUsageController extends Controller
{
    /** Itne din ka itihaas (studio table + roz ka chart). */
    private const DAYS = 7;

    public function index()
    {
        // Nayi files daalne ke baad database update na hua ho to error page ki jagah saaf baat
        if (! \Illuminate\Support\Facades\Schema::hasTable('ai_usages')) {
            return redirect()->route('admin.settings.index')
                ->with('error', 'AI Quota ke liye database update baaki hai — server par ek baar "php artisan migrate" chalao.');
        }

        $user  = auth()->user();
        $today = AiUsage::today();
        $from  = Carbon::parse($today)->subDays(self::DAYS - 1)->toDateString();

        $rows = AiUsage::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->where('day', '>=', Carbon::parse($today)->subDays(13)->toDateString()) // limit seekhne ke liye 14 din
            ->orderBy('day')
            ->get()
            ->each(fn (AiUsage $r) => $r->day = substr((string) $r->day, 0, 10));

        $todayRows = $rows->where('day', $today);
        $weekRows  = $rows->where('day', '>=', $from);

        // Key ki limit Google ke project par lagti hai, user par nahi — isliye key ka hisaab SAB users ka jod hai
        // (server ki shared key ko kai users chalate hain). Studio-wise hisaab upar wala hi: sirf apna.
        $activeKeys = GeminiClient::keys($user->id);
        $keyRows = $user->isAdmin() ? $rows : AiUsage::query()
            ->whereIn('key_hash', array_map('sha1', $activeKeys))
            ->where('day', '>=', Carbon::parse($today)->subDays(13)->toDateString())
            ->orderBy('day')
            ->get()
            ->each(fn (AiUsage $r) => $r->day = substr((string) $r->day, 0, 10));
        // Server (.env) ki key ka hissa sirf admin ko dikhe
        $showMask = $user->isAdmin() || GeminiClient::source($user->id) === 'user';

        return view('admin.ai_usage.index', [
            'today'     => $today,
            'resetAt'   => AiUsage::nextReset(),
            'totals'    => $this->sum($todayRows),
            'keys'      => $this->keys($keyRows, $keyRows->where('day', $today), $activeKeys, $showMask),
            'features'  => $this->features($todayRows, $weekRows),
            'days'      => $this->days($weekRows, $from),
            'keySource' => GeminiClient::source($user->id),
        ]);
    }

    /** @return array{requests:int, ok:int, limited:int, errors:int, tokens:int} */
    private function sum(Collection $rows): array
    {
        return [
            'requests' => (int) $rows->sum('requests'),
            'ok'       => (int) $rows->sum('ok_count'),
            'limited'  => (int) $rows->sum('limit_count'),
            'errors'   => (int) $rows->sum('error_count'),
            'tokens'   => (int) $rows->sum('tokens'),
        ];
    }

    /**
     * Har key → har model: aaj kitni chali, roz ki limit (Google ne jo batayi), andazan kitni bachi, abhi ka haal.
     *
     * @param  list<string>  $activeKeys  is user ki abhi lagi hui keys (kram me)
     * @param  bool  $showMask  key ke shuru / aakhir ke akshar dikhane hain (server ki key doosre users ko nahi)
     */
    private function keys(Collection $rows, Collection $todayRows, array $activeKeys, bool $showMask = true): Collection
    {
        // Google ki batayi roz ki limit — sabse taaza wali (rows din ke kram me hain)
        $limits = [];
        foreach ($rows as $r) {
            if ($r->day_limit !== null) {
                $limits[$r->key_hash . '|' . $r->model] = (int) $r->day_limit;
            }
        }

        $active = [];
        foreach ($activeKeys as $i => $key) {
            $active[sha1($key)] = ['no' => $i + 1, 'key' => $key];
        }

        $byKey = $todayRows->groupBy('key_hash');
        $hashes = collect(array_keys($active))->merge($byKey->keys())->unique()->values();

        return $hashes->map(function (string $hash) use ($byKey, $active, $limits, $showMask) {
            $group = $byKey->get($hash, collect());
            $key = $active[$hash]['key'] ?? null;

            $models = $group->groupBy('model')->map(function (Collection $m, string $model) use ($hash, $key, $limits) {
                $ok = (int) $m->sum('ok_count');
                $limit = $limits[$hash . '|' . $model] ?? null;
                $dayOver = (int) $m->sum('daily_limit_count') > 0; // aaj Google ne "roz ki limit khatam" keh diya

                return [
                    'model'    => $model,
                    'kind'     => AiUsage::modelKind($model),
                    'ok'       => $ok,
                    'limited'  => (int) $m->sum('limit_count'),
                    'errors'   => (int) $m->sum('error_count'),
                    'tokens'   => (int) $m->sum('tokens'),
                    'limit'    => $limit,
                    'left'     => $dayOver ? 0 : ($limit !== null ? max(0, $limit - $ok) : null),
                    'day_over' => $dayOver,
                    'state'    => $key !== null ? GeminiClient::keyState($key, $model) : null,
                ];
            })->sortByDesc('ok')->values();

            return [
                'no'       => $active[$hash]['no'] ?? null, // null = ye key ab Settings me nahi hai
                'mask'     => ! $showMask ? 'server ki key' : ($key !== null ? Setting::mask($key) : ($group->first()?->key_mask ?: '—')),
                'requests' => (int) $group->sum('requests'),
                'models'   => $models,
            ];
        })->sortBy(fn (array $k) => $k['no'] ?? PHP_INT_MAX)->values();
    }

    /** Studio-wise: aaj aur pichhle 7 din — sabse zyada kharch wala upar. */
    private function features(Collection $todayRows, Collection $weekRows): Collection
    {
        $todayBy = $todayRows->groupBy('feature')->map(fn (Collection $g) => $this->sum($g));

        return $weekRows->groupBy('feature')->map(fn (Collection $g, string $feature) => [
            'label' => AiUsage::featureLabel($feature),
            'week'  => $this->sum($g),
            'today' => $todayBy->get($feature, ['requests' => 0, 'ok' => 0, 'limited' => 0, 'errors' => 0, 'tokens' => 0]),
        ])->sortByDesc(fn (array $f) => $f['week']['requests'])->values();
    }

    /** Pichhle 7 din (Google ke din), har din ka jod (jis din kuch na chala wo bhi 0 ke saath). */
    private function days(Collection $weekRows, string $from): Collection
    {
        $by = $weekRows->groupBy('day');

        return collect(range(0, self::DAYS - 1))->map(function (int $i) use ($by, $from) {
            $day = Carbon::parse($from)->addDays($i)->toDateString();

            // Google ka din Pacific time par badalta hai — yahan apne time me dikhao ki ye din kab khatam hota hai
            $ends = Carbon::parse($day, AiUsage::QUOTA_TIMEZONE)->addDay()->startOfDay()->setTimezone(config('app.timezone'));

            return ['day' => $day, 'ends' => $ends] + $this->sum($by->get($day, collect()));
        });
    }
}
