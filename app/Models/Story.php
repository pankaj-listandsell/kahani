<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Story extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'source_url', // dusri website se import ki gayi kahani ka original URL
        'description',
        'cover_image',
        'status',
        'type',       // story | shayari | joke | quote
        'category',   // topic/mood (love, sad, funny...)
        'language',   // hindi | gujarati | hinglish
        'tts_mode',   // per-story audio override: voice | voice_music | music (null=global)
        'tts_voice',  // per-story voice (Kore, Puck...) — null=global
        'platforms',  // auto-post target platforms: ["instagram","youtube","facebook"] (null=sab)
    ];

    protected $casts = [
        'platforms' => 'array',
    ];

    /**
     * Collection types — inke cards auto-post me RANDOM order me jaate hain.
     * Baaki (kahani) cards sequence me. Naya studio type yahin add karo.
     */
    public const COLLECTION_TYPES = [
        'shayari', 'joke', 'quote', 'quiz', 'status', 'fact', 'yoga', 'ukhana',
        'puzzle', 'mind_reader', 'this_or_that', 'name_secret', 'salah', 'nuskha', 'prem_patra', 'romance', 'dharmik',
        'janm_mahina', 'varshphal', 'toon_katha', 'constable_guide', 'constable_motivation', 'growth_tips', 'rashi_yog', 'khaas_din', 'vector_video', 'vastu',
        'pandit_studio',
    ];

    /**
     * Studios jinki story hamesha "draft" banti hai (videos ek hi story me jamaa hoti hain),
     * phir bhi unke cards auto-post me jaane chahiye.
     */
    public const AUTOPOST_DRAFT_TYPES = ['pandit_studio'];

    /** Auto-post ke layak stories: published, ya upar wale studio types (draft hon to bhi). */
    public function scopeAutoPostable($query)
    {
        return $query->where(fn ($q) => $q->where('status', 'published')
            ->orWhereIn('type', self::AUTOPOST_DRAFT_TYPES));
    }

    /**
     * Studios jo menu se hata diye gaye — inka purana data Stories page par
     * "hataye gaye studios" box me dikhta hai (wahan se delete karo).
     */
    public const REMOVED_TYPES = ['mind_reader', 'yoga', 'name_secret', 'puzzle', 'this_or_that', 'vector_video'];

    /** 2-3 card ki kahani ka part (body "series:N") — auto-post isko kram me bhejta hai. */
    public static function isSeriesPart($part): bool
    {
        return str_starts_with((string) $part?->body, 'series:');
    }

    public function isCollection(): bool
    {
        return in_array($this->type, self::COLLECTION_TYPES, true);
    }

    /**
     * Rashifal sirf apne din (category = 'Y-m-d') par post ho, Mesh→Meen kram me,
     * aur us din baaki sab cards se pehle. Auto-post commands pehle ye poochhte hain.
     *
     * @param  string  $platform  instagram | youtube | facebook
     * @param  string  $statusCol  ig_status | yt_status | fb_status
     */
    /** Rashifal Short ke part ka kind (body = "short:<kind>") → admin me dikhne wala naam. */
    public const RASHI_SHORT_LABELS = [
        'savdhan' => '⚠️ Savdhan Rahe 3 Rashi',
        'prem'    => '💕 Prem me Lucky 3 Rashi',
        'dhan'    => '💰 Dhan Labh Top 3',
        'rang'    => '🎨 Shubh Rang 3 Rashi',
        'ank'     => '🔢 Lucky Number 3 Rashi',
        'upay'    => '🙏 Upay 3 Rashi',
        'galti'   => '🚫 Galti Mat Karna 3 Rashi',
        'shaadi'  => '💍 Rishta Pakka 3 Rashi',
        'naukri'  => '📈 Naukri-Business Tarakki 3 Rashi',
        'jodi'    => '🤝 Aaj ki Best Jodi',
        'week'    => '🗓️ Is Hafte ki Top 3',
        'chandra' => '🌕 Poonam / Amas 3 Rashi',
        'fest'    => '🪔 Tyohar Special 3 Rashi',
        'single'  => '♈ Aaj ka Rashifal — 1 Rashi', // roz 12 (har rashi ka apna Short), sirf YouTube
        'top3'    => '🍀 Top 3 Lucky Rashi', // purane saved
        'all'     => '🔯 12 Rashi',          // purane saved (ab nahi bante)
    ];

    /** Setting: is samay ("HH:MM") ke baad agle din ka rashifal aaj hi post ho (khaali = sirf usi din). */
    public const RASHI_ADVANCE_KEY = 'rashi_advance_from';

    /** Facebook + YouTube par ek din ke rashifal ki zyada se zyada itni rashi video (Instagram par saari 12). */
    public const RASHI_SOCIAL_LIMIT = 6;

    /**
     * Rashifal (cards + Shorts + Daily video + Panchang) kis din ka post ho: aaj ka. 'rashi_advance_from'
     * set ho aur wo samay ho chuka ho to SIRF kal ka — aaj ka jo bacha hai wo skip (kabhi upload nahi).
     * Jaise 18:00 set: 18 Dec 18:00 se 19 ka shuru, 18 ka bacha chhoda; 19 ko 00:00–18:00 me 19 ka bacha
     * (agar raat ko poora nahi gaya), phir 19 ko 18:00 se 20 ka.
     *
     * @return list<string> Y-m-d
     */
    public static function rashifalPostDays(int $userId): array
    {
        $from = trim((string) Setting::getFor($userId, self::RASHI_ADVANCE_KEY, ''));
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $from, $m)
            && now()->gte(now()->startOfDay()->setTime((int) $m[1], (int) $m[2]))) {
            return [now()->addDay()->toDateString()];
        }

        return [now()->toDateString()];
    }

    /**
     * 🎬 Is hafte ka Saptahik video (type 'rashifal_week', category = Somvar) jo upload nahi hua.
     * Sirf usi hafte (Somvar–Ravivar) — purane hafte ka kabhi nahi.
     */
    public static function nextRashifalWeekPart(int $userId, string $statusCol = 'yt_status'): ?Part
    {
        $monday = now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString();

        return static::nextPendingWidePart($userId, 'rashifal_week', [$monday], $statusCol);
    }

    /**
     * 🎬 Roz ka 12-Rashi Full 16:9 Video (type 'rashifal_daily_video', category = Y-m-d):
     * hamesha aaj ka, aur 'rashi_advance_from' (kal ka aaj) samay ke baad kal ki date ka bhi.
     */
    public static function nextRashifalDailyVideoPart(int $userId, string $statusCol = 'yt_status'): ?Part
    {
        return static::nextPendingWidePart($userId, 'rashifal_daily_video', static::rashifalPostDays($userId), $statusCol);
    }

    /**
     * YouTube / Facebook ke is slot ka agla rashifal: Part = Daily full video, PartCard = ek rashi (ya Panchang).
     * Pehle Daily full video, phir rashi cards. "Kal nu aaj" ka samay ho chuka ho to sirf kal ka (aaj ka bacha skip).
     *
     * @param  callable(Part): bool|null  $wideReady  false = full video abhi ruke, rashi cards jaane do
     */
    public static function nextRashifalForSlot(int $userId, string $platform, string $statusCol, ?callable $wideReady = null): Part|PartCard|null
    {
        foreach (static::rashifalPostDays($userId) as $day) {
            $wide = static::nextPendingWidePart($userId, 'rashifal_daily_video', [$day], $statusCol);
            if ($wide && (! $wideReady || $wideReady($wide))) {
                return $wide;
            }
            if ($card = static::nextRashifalCard($userId, $platform, $statusCol, [$day])) {
                return $card;
            }
        }

        return null;
    }

    private static function nextPendingWidePart(int $userId, string $type, array $categories, string $statusCol): ?Part
    {
        $stories = static::where('status', 'published')->where('user_id', $userId)
            ->where('type', $type)->whereIn('category', $categories)
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('category')->orderBy('id')->get();

        foreach ($stories as $story) {
            foreach ($story->parts as $part) {
                $first = $part->cards->first();
                // Lamba video banne + upload me der lagti hai — 60 min se zyada 'posting' = atka;
                // dobara upload nahi (duplicate ka khatra), 'failed' kar do
                $first?->failIfStuck($statusCol, max(60, PartCard::POSTING_STALE_MINUTES));
                if ($first && $first->{$statusCol} === null) {
                    return $part;
                }
            }
        }

        return null;
    }

    public static function rashiShortLabel(?string $body): string
    {
        if (str_starts_with(ltrim((string) $body), '{')) {
            $meta = json_decode((string) $body, true);

            return ($meta['kind'] ?? '') === 'daily' ? '🎬 Daily 12-Rashi Video (16:9)' : '🎬 Saptahik Video (16:9)';
        }
        $kind = str_starts_with((string) $body, 'short:') ? substr((string) $body, 6) : '';

        return self::RASHI_SHORT_LABELS[$kind] ?? '📺 Rashifal Short';
    }

    /**
     * Aaj ke Rashifal YouTube Shorts (type 'rashifal_short', category = din) me se agla part
     * jo upload nahi hua — har part = ek Short (roz 1 theme + 12 ek-rashi). Status pehle card par.
     */
    public static function nextRashifalShortPart(int $userId, string $statusCol = 'yt_status'): ?Part
    {
        $stories = static::where('status', 'published')->where('user_id', $userId)
            ->where('type', 'rashifal_short')->whereIn('category', static::rashifalPostDays($userId))
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('category')->orderBy('id')->get();

        foreach ($stories as $story) {
            foreach ($story->parts as $part) {
                if ((string) $part->body === 'short:all') {
                    continue; // 12 Rashi Short band — YouTube par sirf Top 3
                }
                // Ek-rashi Shorts sirf YouTube ke liye — Facebook par 12 rashi cards pehle se jaate hain
                if ($statusCol !== 'yt_status' && (string) $part->body === 'short:single') {
                    continue;
                }
                $first = $part->cards->first();
                $first?->failIfStuck($statusCol); // atka upload dobara nahi (duplicate ka khatra)
                if ($first && $first->{$statusCol} === null) {
                    return $part;
                }
            }
        }

        return null;
    }

    /** @param  list<string>|null  $days  sirf in dino ka (null = rashifalPostDays); Panchang sirf aaj ka */
    public static function nextRashifalCard(int $userId, string $platform, string $statusCol, ?array $days = null): ?PartCard
    {
        $days ??= static::rashifalPostDays($userId);
        $panchangDays = array_values(array_intersect($days, [now()->toDateString()]));
        $stories = static::where('status', 'published')
            ->where('user_id', $userId)
            // 📅 Panchang hamesha sirf usi din — rashifal se pehle. ⏰ Rashifal: aaj ka, ya
            // (rashi_advance_from ke baad) sirf kal ka — aaj ka bacha skip.
            ->where(fn ($q) => $q->where(fn ($p) => $p->where('type', 'panchang')->whereIn('category', $panchangDays))
                ->orWhere(fn ($r) => $r->where('type', 'rashifal')->whereIn('category', $days)))
            ->with(['parts' => fn ($q) => $q->orderBy('sort_order'), 'parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('category')
            ->orderByRaw("CASE WHEN type = 'panchang' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        foreach ($stories as $story) {
            $rashi = $story->type === 'rashifal';
            // Rashifal ab teeno platform par (purane saved — sirf IG + FB wale — bhi YouTube par jaate hain)
            if (! $rashi && ! $story->targetsPlatform($platform)) {
                continue;
            }
            $cards = $story->parts->flatMap->cards;
            // 🍀 FB + YouTube: ek din ke rashifal se max 6 (naye me baaki 6 pehle se 'skipped';
            // purane saved me jo pehle 6 gaye/try hue, bas wahi)
            if ($rashi && $platform !== 'instagram'
                && $cards->filter(fn ($c) => ! in_array($c->{$statusCol}, [null, PartCard::SKIPPED], true))->count() >= self::RASHI_SOCIAL_LIMIT) {
                continue;
            }
            foreach ($cards as $card) {
                if ($card->{$statusCol} === null) {
                    return $card;
                }
            }
        }

        return null;
    }

    /**
     * 🔮 Varshphal video — random nahi, Mesh → Meen kram me, roz ki limit ke saath.
     * Settings (har user): vp_per_day (default 1, 0 = band), vp_not_before ("HH:MM", khaali = koi bhi time).
     * Ek se zyada bhasha ho to pehle ek bhasha ka poora round (purani collection pehle), phir agli.
     *
     * @param  string  $statusCol  ig_status | yt_status | fb_status
     */
    public static function nextVarshphalCard(int $userId, string $platform, string $statusCol): ?PartCard
    {
        $perDay = max(0, (int) Setting::getFor($userId, 'vp_per_day', '1'));
        if ($perDay === 0) {
            return null;
        }
        $notBefore = trim((string) Setting::getFor($userId, 'vp_not_before', ''));
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $notBefore, $m)
            && now()->lt(now()->startOfDay()->setTime((int) $m[1], (int) $m[2]))) {
            return null;
        }

        $stories = static::where('status', 'published')
            ->where('user_id', $userId)
            ->where('type', 'varshphal')
            ->with('parts.cards')
            ->orderBy('id')
            ->get()
            ->filter(fn ($s) => $s->targetsPlatform($platform));
        if ($stories->isEmpty()) {
            return null;
        }

        $cards = $stories->flatMap(fn ($s) => $s->parts->flatMap->cards);
        $postedCol = str_replace('_status', '_posted_at', $statusCol);
        $today = $cards->filter(fn ($c) => $c->{$postedCol} && $c->{$postedCol}->isToday())->count();
        if ($today >= $perDay) {
            return null; // aaj ka kota poora
        }

        $order = array_map('strtolower', \App\Services\VarshphalService::RASHIS);
        foreach ($stories as $story) {
            $next = $story->parts->flatMap->cards
                ->filter(fn ($c) => $c->{$statusCol} === null)
                ->sortBy(function ($c) use ($order) {
                    preg_match('#^cards/vp-([a-z]+)-#', (string) $c->image_path, $rm);
                    $i = array_search($rm[1] ?? '', $order, true);

                    return sprintf('%02d-%010d', $i === false ? 99 : $i, $c->id);
                })
                ->first();
            if ($next) {
                return $next;
            }
        }

        return null;
    }

    /** TTS narration ka andaaz (GeminiTtsService::instructionFor ka style). */
    public function voiceStyle(): string
    {
        return match ($this->type) {
            'shayari', 'quote', 'joke', 'yoga', 'quiz', 'ukhana' => $this->type,
            // Love letter — shayari jaisa dheema, ehsaas bhara padhna
            'prem_patra' => 'shayari',
            // Interactive studios — quiz-master wala andaaz
            'puzzle', 'mind_reader', 'this_or_that', 'name_secret' => 'quiz',
            default => 'story',
        };
    }

    /**
     * Kya is story ko diye gaye platform par auto-post karna hai?
     * null = sab platforms (default); [] = kisi par nahi (sab untick); warna sirf list wale.
     */
    public function targetsPlatform(string $platform): bool
    {
        $list = $this->platforms;

        if ($list === null) {
            return true;
        }

        return is_array($list) && in_array($platform, $list, true);
    }

    /**
     * Is kahani ka malik (owner).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ek kahani ke bahut saare parts hote hain (order ke hisaab se).
     */
    public function parts(): HasMany
    {
        return $this->hasMany(Part::class)->orderBy('sort_order');
    }

    /** Saare parts ke saare cards (ginti/filter ke liye). */
    public function cards(): HasManyThrough
    {
        return $this->hasManyThrough(PartCard::class, Part::class);
    }

    /**
     * Title se apne aap slug bana do agar diya na gaya ho.
     */
    protected static function booted(): void
    {
        // Nayi story banate waqt owner apne aap logged-in user set ho jaaye
        static::creating(function (Story $story) {
            if (empty($story->user_id) && Auth::check()) {
                $story->user_id = Auth::id();
            }
        });

        static::saving(function (Story $story) {
            if (empty($story->slug)) {
                $base = Str::slug($story->title);
                if ($base === '') {
                    // Hindi title ka slug khaali aa sakta hai, toh fallback
                    $base = 'kahani-' . Str::random(6);
                }
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->where('id', '!=', $story->id)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $story->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
