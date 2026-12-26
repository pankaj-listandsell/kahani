<?php

namespace App\Support;

use App\Models\CardMetric;
use App\Models\PartCard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * 🧠 Apne hi posts se seekhna: kaunsa hook, kitni lambi video, kaunsi awaaz / design zyada chalti hai.
 *
 * Teen jagah kaam aata hai:
 *  1. Analytics page — "kya chal raha hai" (report)
 *  2. Smart Pick — auto-post pool me se card chunte waqt achhe andaaz wale card ko zyada mauka (cardWeight)
 *  3. AI — caption / script likhte waqt is account ke sabse achhe hook namoone ke taur par (promptBlock)
 *
 * Tulna hamesha APNE TYPE aur platform ke average se hoti hai ("rel": 1.0 = barabar, 1.5 = dedh guna) —
 * warna rashifal ke zyada views har cheez ko achha dikha dete. Score = views + 20 × interactions (Smart Pick wala hi).
 * 24 ghante se naye posts nahi gine jaate (views abhi badh rahe hote hain); 90 din se purane bhi nahi.
 */
class ContentInsights
{
    /** Kam data wale group ko 1.0 (barabar) ki taraf itna kheencho. */
    private const PRIOR_WEIGHT = 3;

    public const STYLE_LABELS = [
        'chetavni' => '⚠️ Chetavni ("savdhan", "ye galti mat karna")',
        'sawaal'   => '❓ Sawaal ("kya aapki rashi…?")',
        'ginti'    => '🔢 Ginti / list ("3 rashi", "5 upay")',
        'raaz'     => '🤫 Raaz / jaaniye ("rahasya", "sach")',
        'seedha'   => '➡️ Seedhi baat',
    ];

    public const WORD_LABELS = ['chhota' => 'Chhota (5 shabd tak)', 'beech' => 'Beech ka (6–10 shabd)', 'lamba' => 'Lamba (11+ shabd)'];

    public const LENGTH_LABELS = ['s15' => '15 sec tak', 's30' => '16–30 sec', 's60' => '31–60 sec', 's60+' => '1 minute se lambi'];

    public const VOICE_LABELS = ['edge' => 'Edge Neural (natural)', 'gemini' => 'Gemini', 'free' => 'Google free (robotic)', 'none' => 'Bina awaaz'];

    /** Post ka hook = caption / title ki pehli asli line (hashtag wali nahi). */
    public static function hookOf(PartCard $card): string
    {
        foreach ([$card->ig_caption, $card->yt_caption, $card->text] as $source) {
            foreach (preg_split('/\R/u', (string) $source) ?: [] as $line) {
                $line = trim($line);
                if ($line !== '' && ! str_starts_with($line, '#')) {
                    return mb_substr($line, 0, 140);
                }
            }
        }

        return '';
    }

    /** Hook ka andaaz — Hindi, Gujarati aur Roman teeno me pehchaan. */
    public static function hookStyle(string $hook): string
    {
        $h = mb_strtolower($hook);

        return match (true) {
            (bool) preg_match('/⚠|🚫|सावधान|खबरदार|गलती|भूल|मत\s|न करें|कभी न|સાવધાન|ચેતવણી|ભૂલ|ન કરો|ક્યારેય ન|ના કરશો|savdhan|saavdhan|khabardar|galti|mat karna|mat karo|kabhi na|bhool/u', $h) => 'chetavni',
            (bool) preg_match('/\?|क्या|क्यों|कैसे|कौन|कब\s|શું|કેમ|કોણ|ક્યારે|કેવી|\bkya\b|\bkyu|\bkyon\b|\bkaise\b|\bkaun\b/u', $h)                                                                 => 'sawaal',
            (bool) preg_match('/[0-9०-९૦-૯]/u', $h)                                                                                                                                             => 'ginti',
            (bool) preg_match('/राज़|राज\s|रहस्य|जानिए|जानें|सच\s|રહસ્ય|જાણો|રાઝ|સત્ય|\braaz\b|rahasya|janiye|\bjano\b|secret|\bsach\b/u', $h)                                                  => 'raaz',
            default                                                                                                                                                                             => 'seedha',
        };
    }

    public static function wordBucket(string $hook): ?string
    {
        $words = count(preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\p{M}\p{N}\s]/u', ' ', $hook)), -1, PREG_SPLIT_NO_EMPTY));

        return match (true) {
            $words === 0 => null,
            $words <= 5  => 'chhota',
            $words <= 10 => 'beech',
            default      => 'lamba',
        };
    }

    public static function lengthBucket(?float $seconds): ?string
    {
        return match (true) {
            ! $seconds      => null,
            $seconds <= 15  => 's15',
            $seconds <= 30  => 's30',
            $seconds <= 60  => 's60',
            default         => 's60+',
        };
    }

    /**
     * Is user ke gine jaane layak posts (har platform ka alag row), sab kuch nikal kar.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(int $uid): Collection
    {
        return collect(Cache::remember("insights.rows.{$uid}", now()->addHour(), function () use ($uid) {
            $from = now()->subDays(90);
            $to = now()->subDay();

            $rows = CardMetric::with('card.part.story')
                ->whereHas('card.part.story', fn ($q) => $q->where('user_id', $uid))
                ->where('created_at', '>=', now()->subDays(120)) // purane posts ke rows load hi mat karo
                ->get()
                ->map(function (CardMetric $m) use ($from, $to) {
                    $card = $m->card;
                    $story = $card?->part?->story;
                    $posted = $card?->{"{$m->platform}_posted_at"};
                    if (! $story || ! $posted || $posted->lt($from) || $posted->gt($to)) {
                        return null;
                    }
                    $hook = self::hookOf($card);
                    $traits = (array) $card->traits;
                    // Lambai: studio ki batayi → YouTube ke watch time se → null
                    $seconds = isset($traits['seconds']) ? (float) $traits['seconds'] : $m->videoSeconds();

                    return [
                        'platform'  => $m->platform,
                        'type'      => $story->type ?: 'story',
                        'language'  => $story->language ?: 'hindi',
                        'hook'      => $hook,
                        'style'     => $hook !== '' ? self::hookStyle($hook) : null,
                        'words'     => self::wordBucket($hook),
                        'length'    => self::lengthBucket($seconds),
                        'voice'     => $traits['voice'] ?? null,
                        'theme'     => $traits['theme'] ?? null,
                        'views'     => (int) $m->views,
                        'score'     => (int) $m->views + 20 * $m->interactions(),
                        'permalink' => $m->permalink,
                    ];
                })
                ->filter()->values();

            // Apne (platform, type) ke average se tulna; us group me 3 se kam post hon to platform ke average se
            $byGroup = $rows->groupBy(fn (array $r) => $r['platform'] . '|' . $r['type'])
                ->filter(fn (Collection $g) => $g->count() >= 3)->map(fn (Collection $g) => max(1.0, (float) $g->avg('score')));
            $byPlatform = $rows->groupBy('platform')->map(fn (Collection $g) => max(1.0, (float) $g->avg('score')));

            return $rows->map(fn (array $r) => $r + [
                'rel' => round($r['score'] / ($byGroup[$r['platform'] . '|' . $r['type']] ?? $byPlatform[$r['platform']]), 3),
            ])->all();
        }));
    }

    /**
     * Analytics page: har pehlu (hook ka andaaz, lambai, awaaz…) ke group, sabse achha upar.
     * Sirf wo group jisme 3+ posts hon; pehlu tabhi dikhta hai jab tulna ke liye 2+ group hon.
     *
     * @return array{posts:int, dimensions: array<string, array{title:string, buckets:list<array>}>, top: list<array>}
     */
    public static function report(int $uid): array
    {
        $rows = self::rows($uid);

        $dimensions = array_filter([
            'style'  => ['title' => '🎣 Hook ka andaaz', 'buckets' => self::buckets($rows, 'style', self::STYLE_LABELS)],
            'words'  => ['title' => '📏 Hook kitna lamba', 'buckets' => self::buckets($rows, 'words', self::WORD_LABELS)],
            'length' => ['title' => '⏱ Video ki lambai', 'buckets' => self::buckets($rows, 'length', self::LENGTH_LABELS)],
            'voice'  => ['title' => '🎙 Awaaz', 'buckets' => self::buckets($rows, 'voice', self::VOICE_LABELS)],
            'theme'  => ['title' => '🎨 Design / presenter', 'buckets' => self::buckets($rows, 'theme', [])],
        ], fn (array $d) => count($d['buckets']) >= 2);

        return [
            'posts'      => $rows->count(),
            'dimensions' => $dimensions,
            // Sabse achhe hook (ek hi hook kai platform par gaya ho to ek baar)
            'top'        => $rows->filter(fn (array $r) => $r['hook'] !== '')->sortByDesc('rel')->unique('hook')->take(5)->values()->all(),
        ];
    }

    /** @return list<array{key:string, label:string, posts:int, rel:float, views:int}> */
    private static function buckets(Collection $rows, string $key, array $labels): array
    {
        return $rows->filter(fn (array $r) => $r[$key] !== null)->groupBy($key)
            ->filter(fn (Collection $g) => $g->count() >= 3)
            ->map(fn (Collection $g, string $bucket) => [
                'key'   => $bucket,
                'label' => $labels[$bucket] ?? ucfirst(str_replace('_', ' ', $bucket)),
                'posts' => $g->count(),
                'rel'   => self::shrunk($g),
                'views' => (int) round((float) $g->avg('views')),
            ])
            ->sortByDesc('rel')->values()->all();
    }

    /** Group ka average "rel", kam posts ho to 1.0 ki taraf jhuka hua. */
    private static function shrunk(Collection $group): float
    {
        return round(($group->sum('rel') + self::PRIOR_WEIGHT) / ($group->count() + self::PRIOR_WEIGHT), 2);
    }

    /**
     * Smart Pick: is platform par is card ko kitna zyada / kam mauka (0.5 – 2.0; 1.0 = aam).
     * Uske hook ke andaaz, hook ki lambai aur video ki lambai ke hisaab se — jo is platform par chala hai use zyada.
     */
    public static function cardWeight(int $uid, string $prefix, PartCard $card): float
    {
        return self::weightWith(self::multipliers($uid, $prefix), $card);
    }

    /**
     * Kai cards ke weight ek saath (seekhe hue guna ek hi baar padhe jaate hain — pool me sau-pachaas cards hote hain).
     *
     * @param  list<PartCard>  $cards
     * @return list<float>
     */
    public static function cardWeights(int $uid, string $prefix, array $cards): array
    {
        $m = self::multipliers($uid, $prefix);

        return array_map(fn (PartCard $card) => self::weightWith($m, $card), $cards);
    }

    private static function weightWith(array $m, PartCard $card): float
    {
        if (! $m) {
            return 1.0;
        }

        $hook = self::hookOf($card);
        $seconds = isset($card->traits['seconds']) ? (float) $card->traits['seconds'] : null;

        $weight = ($m['style'][$hook !== '' ? self::hookStyle($hook) : ''] ?? 1.0)
            * ($m['words'][self::wordBucket($hook) ?? ''] ?? 1.0)
            * ($m['length'][self::lengthBucket($seconds) ?? ''] ?? 1.0);

        return round(max(0.5, min(2.0, $weight)), 3);
    }

    /**
     * @return array<string, array<string, float>>  pehlu => group => guna (0.6 – 1.6). Data kam ho to [].
     */
    private static function multipliers(int $uid, string $prefix): array
    {
        return Cache::remember("insights.mult.{$uid}.{$prefix}", now()->addHour(), function () use ($uid, $prefix) {
            $rows = self::rows($uid)->where('platform', $prefix);
            if ($rows->count() < 10) {
                return []; // itne kam posts se andaaz ka fark nikalna thik nahi
            }

            $out = [];
            foreach (['style', 'words', 'length'] as $key) {
                $buckets = self::buckets($rows, $key, []);
                if (count($buckets) >= 2) {
                    $out[$key] = array_map(fn (array $b) => max(0.6, min(1.6, $b['rel'])), array_column($buckets, null, 'key'));
                }
            }

            return $out;
        });
    }

    /**
     * AI ke prompt me jodne ke liye: is account ke isi type + bhasha ke sabse achhe hook (asli views se),
     * taaki naya content unke andaaz me likha jaaye. Kaafi data na ho (3 se kam achhe namoone) to khaali string.
     * Seekhna kabhi AI ka asli kaam na roke — koi bhi gadbad ho to khaali.
     *
     * @param  string|list<string>  $types  story type(s)
     */
    public static function promptBlock(?int $uid, string|array $types, ?string $language): string
    {
        if (! $uid) {
            return '';
        }

        try {
            $rows = self::rows($uid)
                ->whereIn('type', (array) $types)
                ->where('language', $language ?: 'hindi')
                ->filter(fn (array $r) => $r['hook'] !== '');

            $top = $rows->sortByDesc('rel')->unique('hook')->filter(fn (array $r) => $r['rel'] >= 1.2)->take(5)->values();
            if ($top->count() < 3) {
                return '';
            }

            $lines = $top->map(fn (array $r, int $i) => ($i + 1) . '. "' . $r['hook'] . '"')->implode("\n");
            $best = collect(self::buckets($rows, 'style', self::STYLE_LABELS))->first(fn (array $b) => $b['rel'] >= 1.15);
            $styleLine = $best ? "\nOpening style that works best on this account: {$best['label']}." : '';

            return <<<TXT


            LEARN FROM THIS ACCOUNT'S BEST PERFORMERS (real view counts):
            These opening lines got far more views than this account's average. Study their style, length and emotional angle,
            and write the new opening line / title in the same spirit. Do NOT copy or reuse them.
            {$lines}{$styleLine}
            TXT;
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function forget(int $uid): void
    {
        Cache::forget("insights.rows.{$uid}");
        foreach (['ig', 'yt', 'fb'] as $prefix) {
            Cache::forget("insights.mult.{$uid}.{$prefix}");
        }
    }
}
