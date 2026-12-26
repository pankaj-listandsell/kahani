<?php

namespace App\Models;

use App\Exceptions\CardBusyException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartCard extends Model
{
    protected $fillable = [
        'part_id',
        'sort_order',
        'image_path',
        'answer_image_path',
        'text',
        'answer_text',
        'ig_caption',
        'ig_status',
        'ig_media_id',
        'ig_posted_at',
        'ig_error',
        'yt_status',
        'yt_video_id',
        'yt_posted_at',
        'yt_error',
        'yt_caption',
        'fb_status',
        'fb_post_id',
        'fb_posted_at',
        'fb_error',
        'traits',
    ];

    protected $casts = [
        'ig_posted_at' => 'datetime',
        'yt_posted_at' => 'datetime',
        'fb_posted_at' => 'datetime',
        'traits'       => 'array',
    ];

    /**
     * Card / video ki chhoti jaankari jodo (seconds, voice, theme, yt_playlist…) — baad me "kya chal raha hai"
     * seekhne aur playlist ke kaam aati hai. `updated_at` nahi chhedta (uspar 'posting' atakne ki jaanch chalti hai).
     * Live par column abhi na bana ho (migrate baaki) to chup-chaap kuch nahi karta.
     */
    public function mergeTraits(array $traits): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('part_cards', 'traits')) {
            return;
        }

        $merged = array_filter(array_merge((array) $this->traits, $traits), fn ($v) => $v !== null && $v !== '');
        \Illuminate\Support\Facades\DB::table('part_cards')->where('id', $this->id)
            ->update(['traits' => $merged ? json_encode($merged, JSON_UNESCAPED_UNICODE) : null]);
        $this->setAttribute('traits', $merged ?: null);
        $this->syncOriginalAttribute('traits');
    }

    /**
     * 🎬 Studio ne video save kiya (request me video ki lambai / awaaz ki file hoti hai) → card par yaad rakho,
     * taaki baad me pata chale kitni lambi video aur kaunsi awaaz zyada chalti hai (VideoTraits, ContentInsights).
     */
    protected static function booted(): void
    {
        static::saved(function (PartCard $card) {
            if ($traits = \App\Support\VideoTraits::fromRequest()) {
                $card->mergeTraits($traits);
            }
        });
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    /** Is platform par jaan-boojh kar nahi bhejna (jaise rashifal: FB + YouTube par sirf din ki best 6). */
    public const SKIPPED = 'skipped';

    /** Ek card wali reel / Short me card kitni der dikhe (seconds) — chhota ho ya bada, 15–30. */
    public const REEL_MIN_SECONDS = 15;

    public const REEL_MAX_SECONDS = 30;

    /** Salah + Adult Kahani ke CARD ki reel: hamesha 6 sec, bina AI awaaz (animated video par asar nahi). */
    public const SILENT_REEL_TYPES = ['salah', 'romance'];

    public const SILENT_REEL_SECONDS = 6;

    public function hasSilentReel(): bool
    {
        return in_array($this->part?->story?->type, self::SILENT_REEL_TYPES, true);
    }

    /** Padhne ka time: ~3 shabd/second, 15 se 30 ke beech (Salah / Adult Kahani: seedha 6). */
    public function readingSeconds(): int
    {
        if ($this->hasSilentReel()) {
            return self::SILENT_REEL_SECONDS;
        }

        $words = count(preg_split('/\s+/u', trim((string) $this->text), -1, PREG_SPLIT_NO_EMPTY));

        return (int) min(self::REEL_MAX_SECONDS, max(self::REEL_MIN_SECONDS, ceil($words / 3)));
    }

    public function isPosted(): bool
    {
        return $this->ig_status === 'posted';
    }

    public function isYtPosted(): bool
    {
        return $this->yt_status === 'posted';
    }

    public function isFbPosted(): bool
    {
        return $this->fb_status === 'posted';
    }

    /** Itne minute se zyada 'posting' me atka card = crash hua process, dobara claim ho sakta hai. */
    public const POSTING_STALE_MINUTES = 30;

    /**
     * Auto-post ke liye: card 'posting' me $minutes se zyada atka ho (process crash / PC sleep) to
     * use DOBARA upload mat karo — ho sakta hai upload poora ho chuka ho aur sirf status save na hua ho
     * (dobara bhejne se duplicate video). 'failed' + samjhane wala error, user khud check karke bheje.
     *
     * @return bool true = card atka tha aur ab 'failed' kar diya
     */
    public function failIfStuck(string $statusCol, int $minutes = self::POSTING_STALE_MINUTES): bool
    {
        if ($this->{$statusCol} !== 'posting' || ! $this->updated_at?->lt(now()->subMinutes($minutes))) {
            return false;
        }

        $errorCol = str_replace('_status', '_error', $statusCol);
        $this->update([
            $statusCol => 'failed',
            $errorCol  => 'Upload beech me ruk gaya (process band / PC sleep). Pehle channel/page par check karein — post nahi hua ho to dobara bhejein.',
        ]);

        return true;
    }

    /**
     * Card ko kisi platform (ig/yt/fb) par post karne ke liye atomically "claim" karo:
     * status → 'posting'. Agar koi aur (button ya cron) abhi isi card ko post kar
     * raha hai to CardBusyException — isse double-post nahi hota.
     *
     * @return string|null claim se pehle ka status (releaseClaim ke liye)
     */
    public function claimFor(string $platform): ?string
    {
        $col = $platform . '_status';

        $fresh = static::query()->whereKey($this->id)->first([$col, 'updated_at']);
        if (! $fresh) {
            throw new CardBusyException('Card nahi mila.');
        }

        $previous = $fresh->{$col};
        $stale = $fresh->updated_at?->lt(now()->subMinutes(self::POSTING_STALE_MINUTES)) ?? true;

        if ($previous === 'posting' && ! $stale) {
            throw new CardBusyException("Card #{$this->id} abhi post ho raha hai — dobara mat dabao.");
        }

        // Compare-and-swap: sirf tab update jab status abhi bhi wahi hai jo humne padha
        $query = static::query()->whereKey($this->id);
        $previous === null ? $query->whereNull($col) : $query->where($col, $previous);

        if ($query->update([$col => 'posting', 'updated_at' => now()]) === 0) {
            throw new CardBusyException("Card #{$this->id} abhi post ho raha hai — dobara mat dabao.");
        }

        $this->{$col} = 'posting';
        $this->syncOriginalAttribute($col);

        return $previous === 'posting' ? null : $previous;
    }

    /** Post na hua aur card ko 'failed' bhi nahi karna (jaise rate-limit) — purana status wapas. */
    public function releaseClaim(string $platform, ?string $previous): void
    {
        $col = $platform . '_status';

        static::query()->whereKey($this->id)->where($col, 'posting')->update([$col => $previous]);
        $this->{$col} = $previous;
        $this->syncOriginalAttribute($col);
    }
}
