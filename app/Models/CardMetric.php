<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ek post (card × platform) ke asli numbers — `analytics:fetch` se aate hain.
 */
class CardMetric extends Model
{
    protected $fillable = [
        'part_card_id', 'platform', 'views', 'reach', 'likes', 'comments',
        'saves', 'shares', 'permalink', 'fetched_at',
        'avg_watch_seconds', 'avg_watch_percent', 'retention',
    ];

    protected $casts = [
        'fetched_at'        => 'datetime',
        'avg_watch_seconds' => 'float',
        'avg_watch_percent' => 'float',
        'retention'         => 'array', // YouTube: 100 point, video ke har 1% par kitne log bache (1.0 = sab)
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(PartCard::class, 'part_card_id');
    }

    /** Likes + comments + saves + shares (jo mile). */
    public function interactions(): int
    {
        return (int) $this->likes + (int) $this->comments + (int) $this->saves + (int) $this->shares;
    }

    /** Video ki lambai (second) — YouTube ke "average dekha" aur "% dekha" se nikali hui. */
    public function videoSeconds(): ?float
    {
        return $this->avg_watch_seconds && $this->avg_watch_percent
            ? round($this->avg_watch_seconds / ($this->avg_watch_percent / 100), 1)
            : null;
    }

    /**
     * Retention curve se teen kaam ki baatein (curve na ho to null):
     *  - hook      : shuru ke 3 second ke baad kitne % log bache (lambai pata na ho to video ke 10% par)
     *  - half_at   : video ke kitne % par aadhe log ja chuke the (null = aadhe se zyada ant tak rahe)
     *  - drop_at   : shuruaat ke baad sabse bada girav video ke kitne % par hai
     *  - drop_loss : us girav me kitne % log gaye
     *
     * @return array{hook:int, half_at:?int, drop_at:int, drop_loss:int}|null
     */
    public function retentionFacts(): ?array
    {
        $curve = array_values(array_map('floatval', (array) $this->retention));
        $n = count($curve);
        if ($n < 20) {
            return null;
        }

        $seconds = $this->videoSeconds();
        $hookIndex = $seconds ? (int) round(3 / $seconds * $n) - 1 : (int) round($n * 0.1) - 1;
        $hookIndex = max(0, min($n - 1, $hookIndex));

        $halfAt = null;
        foreach ($curve as $i => $ratio) {
            if ($ratio < 0.5) {
                $halfAt = (int) round(($i + 1) / $n * 100);
                break;
            }
        }

        // Sabse bada girav: 5 point ki khidki me, shuru ke hook wale hisse ke baad
        $window = max(1, (int) round($n * 0.05));
        $dropAt = 0;
        $dropLoss = 0.0;
        for ($i = max($hookIndex, $window); $i + $window < $n; $i++) {
            $loss = $curve[$i] - $curve[$i + $window];
            if ($loss > $dropLoss) {
                $dropLoss = $loss;
                $dropAt = $i;
            }
        }

        return [
            'hook'      => (int) round(min(1, $curve[$hookIndex]) * 100),
            'half_at'   => $halfAt,
            'drop_at'   => (int) round(($dropAt + 1) / $n * 100),
            'drop_loss' => (int) round($dropLoss * 100),
        ];
    }
}
