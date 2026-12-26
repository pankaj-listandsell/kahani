<?php

namespace App\Services;

use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Support\TrendingTags;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ek card ko YouTube Short (vertical video) ki tarah upload karta hai —
 * har card = ek alag Short.
 *
 * Auth: Google OAuth (per-user refresh token). Instagram jaisa "token paste"
 * nahi — user apna channel connect karta hai, refresh token settings me save
 * hota hai, aur access token zaroorat par refresh ho jaata hai.
 *
 * Settings (per-user, Settings::putFor):
 *  - yt_refresh_token / yt_access_token / yt_token_expires  (OAuth)
 *  - yt_channel_title   : connected channel ka naam (display)
 *  - yt_privacy         : public | unlisted | private
 *  - yt_music           : (path) background music (optional)
 *  - yt_title_suffix    : description me hashtags (e.g. "#Shorts #hindi")
 *  - yt_auto_enabled / yt_auto_windows : auto-post scheduling
 */
class YoutubeService
{
    protected ?int $settingsUserId = null;

    /** Per-call audio-mode override (story ka tts_mode) — null = global setting. */
    protected ?string $audioModeOverride = null;

    /** Per-call voice override (story ka tts_voice) — null = global setting. */
    protected ?string $voiceOverride = null;

    public function forUser(?int $userId): static
    {
        $this->settingsUserId = $userId;

        return $this;
    }

    public function withAudioMode(?string $mode): static
    {
        $this->audioModeOverride = in_array($mode, ['music', 'voice', 'voice_music'], true) ? $mode : null;

        return $this;
    }

    public function withVoice(?string $voice): static
    {
        $this->voiceOverride = filled($voice) ? $voice : null;

        return $this;
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return $this->settingsUserId !== null
            ? Setting::getFor($this->settingsUserId, $key, $default)
            : Setting::get($key, $default);
    }

    protected function putSetting(string $key, ?string $value): void
    {
        if ($this->settingsUserId !== null) {
            Setting::putFor($this->settingsUserId, $key, $value);
        } else {
            Setting::put($key, $value);
        }
    }

    /* ===================================================================
     |  CONFIG / STATUS
     * =================================================================== */

    /** App-level Google credentials set hain? (.env) */
    public function appConfigured(): bool
    {
        return filled($this->clientId()) && filled($this->clientSecret());
    }

    /** Is user ka apna Google project set hai? (warna server ka .env wala) */
    public function usesOwnApp(): bool
    {
        return filled($this->setting('yt_client_id')) && filled($this->ownSecret());
    }

    /** Google OAuth Client ID — user ka apna (Settings) ho to wahi, warna .env. Har channel ka alag project = alag quota. */
    public function clientId(): ?string
    {
        return $this->usesOwnApp() ? trim((string) $this->setting('yt_client_id')) : config('services.youtube.client_id');
    }

    public function clientSecret(): ?string
    {
        return $this->usesOwnApp() ? $this->ownSecret() : config('services.youtube.client_secret');
    }

    /** Secret DB me encrypt hokar rehta hai. */
    protected function ownSecret(): ?string
    {
        $enc = $this->setting('yt_client_secret');
        if (blank($enc)) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($enc);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** User ka apna Google project save karo (dono khaali = server ka default). Project badla to purana connection hatao. */
    public function saveOwnApp(?string $clientId, ?string $secret): bool
    {
        $oldId = $this->clientId();
        $clientId = trim((string) $clientId);
        $secret = trim((string) $secret);
        if ($clientId === '') {
            $this->putSetting('yt_client_id', null);
            $this->putSetting('yt_client_secret', null);
        } else {
            $this->putSetting('yt_client_id', $clientId);
            if ($secret !== '') { // khaali = purana secret rehne do
                $this->putSetting('yt_client_secret', \Illuminate\Support\Facades\Crypt::encryptString($secret));
            }
        }
        $changed = $oldId !== $this->clientId();
        if ($changed) {
            $this->disconnect(); // purane project ka token naye project par nahi chalta
        }

        return $changed;
    }

    /** Is user ka channel connect hai (refresh token maujood)? */
    public function isConfigured(): bool
    {
        return $this->appConfigured() && filled($this->setting('yt_refresh_token'));
    }

    public function channelTitle(): ?string
    {
        return $this->setting('yt_channel_title');
    }

    protected function redirectUri(): string
    {
        return config('services.youtube.redirect') ?: route('admin.youtube.callback');
    }

    /* ===================================================================
     |  OAUTH
     * =================================================================== */

    /**
     * Connect karte waqt maangi jaane wali permissions.
     *  - youtube.upload / youtube.readonly : video upload + views (pehle se)
     *  - youtube.force-ssl                 : playlist banana / video jodna, comments padhna + reply
     *  - yt-analytics.readonly             : watch time aur retention (log video kahan chhodte hain)
     * Purane connection me aakhri do nahi hain — channel dobara connect karne par milti hain.
     */
    public const SCOPES = [
        'https://www.googleapis.com/auth/youtube.upload',
        'https://www.googleapis.com/auth/youtube.readonly',
        'https://www.googleapis.com/auth/youtube.force-ssl',
        'https://www.googleapis.com/auth/yt-analytics.readonly',
    ];

    /** Is connection ko ye permission mili hai? (jaise 'youtube.force-ssl') */
    public function hasScope(string $name): bool
    {
        return in_array('https://www.googleapis.com/auth/' . $name, preg_split('/\s+/', trim((string) $this->setting('yt_scopes'))) ?: [], true);
    }

    /** Watch time / retention padh sakte hain? */
    public function canAnalytics(): bool
    {
        return $this->hasScope('yt-analytics.readonly');
    }

    /** Playlist aur comments sambhal sakte hain? */
    public function canManage(): bool
    {
        return $this->hasScope('youtube.force-ssl') || $this->hasScope('youtube');
    }

    /** Google consent screen ka URL (Connect button). */
    public function authUrl(string $state): string
    {
        $params = http_build_query([
            'client_id'              => $this->clientId(),
            'redirect_uri'           => $this->redirectUri(),
            'response_type'          => 'code',
            'scope'                  => implode(' ', self::SCOPES),
            'access_type'            => 'offline',
            'include_granted_scopes' => 'true',
            'prompt'                 => 'consent', // hamesha refresh token milta rahe
            'state'                  => $state,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;
    }

    /**
     * Callback ka `code` → tokens. Refresh token + access token save karo,
     * phir channel ka naam laakर save karo.
     */
    public function exchangeCode(string $code): void
    {
        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'code'          => $code,
            'grant_type'    => 'authorization_code',
            'redirect_uri'  => $this->redirectUri(),
        ]);

        if (! $res->successful() || ! $res->json('access_token')) {
            Log::error('YT token exchange failed', ['body' => $res->json()]);
            throw new \RuntimeException($res->json('error_description') ?? 'Google se token nahi mila.');
        }

        // Refresh token sirf pehli baar (ya prompt=consent par) aata hai
        if ($refresh = $res->json('refresh_token')) {
            $this->putSetting('yt_refresh_token', $refresh);
        }

        $this->putSetting('yt_access_token', $res->json('access_token'));
        $this->putSetting('yt_token_expires', (string) (time() + (int) $res->json('expires_in', 3600)));
        // User ne jo permissions sach me di (consent screen par koi untick bhi kar sakta hai)
        $this->putSetting('yt_scopes', (string) $res->json('scope', ''));

        // Channel naam save karo (dashboard par dikhane ke liye)
        try {
            if ($channel = $this->fetchChannel()) {
                $this->putSetting('yt_channel_title', $channel['title']);
                $this->putSetting('yt_channel_id', $channel['id']);
            }
        } catch (\Throwable $e) {
            Log::warning('YT channel fetch failed', ['error' => $e->getMessage()]);
        }
    }

    public function disconnect(): void
    {
        foreach (['yt_refresh_token', 'yt_access_token', 'yt_token_expires', 'yt_channel_title', 'yt_channel_id', 'yt_scopes'] as $k) {
            $this->putSetting($k, null);
        }
    }

    /** Valid access token — expire hone par refresh kar leta hai. */
    protected function accessToken(): string
    {
        $token   = $this->setting('yt_access_token');
        $expires = (int) $this->setting('yt_token_expires', 0);

        if ($token && time() < ($expires - 60)) {
            return $token;
        }

        return $this->refreshAccessToken();
    }

    protected function refreshAccessToken(): string
    {
        $refresh = $this->setting('yt_refresh_token');
        if (! $refresh) {
            throw new \RuntimeException('YouTube connected nahi. Pehle apna channel connect karo.');
        }

        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'refresh_token' => $refresh,
            'grant_type'    => 'refresh_token',
        ]);

        if (! $res->successful() || ! $res->json('access_token')) {
            Log::error('YT token refresh failed', ['body' => $res->json()]);
            // Google ne token revoke/expire kar diya (e.g. testing app 7-din baad)
            // "token refresh" shabd zaroori — auto-post ise account error maanta hai (card 'failed' nahi hota)
            throw new \RuntimeException('YouTube token refresh fail (' . ($res->json('error') ?? 'error') . ': '
                . ($res->json('error_description') ?? '?') . '). Channel dobara connect karo.');
        }

        $token = $res->json('access_token');
        $this->putSetting('yt_access_token', $token);
        $this->putSetting('yt_token_expires', (string) (time() + (int) $res->json('expires_in', 3600)));

        return $token;
    }

    /** @return array{id:string,title:string}|null */
    public function fetchChannel(): ?array
    {
        $res = Http::withToken($this->accessToken())
            ->get('https://www.googleapis.com/youtube/v3/channels', [
                'part' => 'snippet',
                'mine' => 'true',
            ]);

        $item = $res->json('items.0');
        if (! $item) {
            return null;
        }

        return ['id' => $item['id'], 'title' => $item['snippet']['title'] ?? 'YouTube'];
    }

    /**
     * Channel ke subscribers. YouTube 1000+ par ginti round karke deta hai (jaise 12,345 → 12,300),
     * aur "subscribers chhupao" ON ho to null.
     */
    public function subscriberCount(): ?int
    {
        $res = Http::withToken($this->accessToken())->timeout(20)
            ->get('https://www.googleapis.com/youtube/v3/channels', [
                'part' => 'statistics',
                'mine' => 'true',
            ]);

        $s = $res->json('items.0.statistics');
        if (! $s || ! empty($s['hiddenSubscriberCount'])) {
            return null;
        }

        return (int) ($s['subscriberCount'] ?? 0);
    }

    /**
     * Videos ke views/likes/comments (YouTube Data API, 50 id ek call me).
     *
     * @param  list<string>  $videoIds
     * @return array<string, array{views:int,likes:?int,comments:?int}>
     */
    public function videoStats(array $videoIds): array
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique($videoIds)), 50) as $chunk) {
            $res = Http::withToken($this->accessToken())->timeout(20)
                ->get('https://www.googleapis.com/youtube/v3/videos', [
                    'part' => 'statistics',
                    'id'   => implode(',', $chunk),
                ]);

            foreach ($res->json('items', []) as $item) {
                $s = $item['statistics'] ?? [];
                $out[$item['id']] = [
                    'views'    => (int) ($s['viewCount'] ?? 0),
                    'likes'    => isset($s['likeCount']) ? (int) $s['likeCount'] : null,
                    'comments' => isset($s['commentCount']) ? (int) $s['commentCount'] : null,
                ];
            }
        }

        return $out;
    }

    /* ===================================================================
     |  WATCH TIME + RETENTION (YouTube Analytics API — yt-analytics.readonly)
     * =================================================================== */

    /** Pehla set na chale (koi metric is report me na ho) to chhota set. */
    private const WATCH_METRICS = [
        'views,estimatedMinutesWatched,averageViewDuration,averageViewPercentage',
        'views,estimatedMinutesWatched,averageViewDuration',
    ];

    /** YouTube Analytics ka ek report. Google ka error message jaisa hai waisa (API band / permission nahi…). */
    protected function analyticsReport(array $query): \Illuminate\Http\Client\Response
    {
        return Http::withToken($this->accessToken())->timeout(30)
            ->get('https://youtubeanalytics.googleapis.com/v2/reports', ['ids' => 'channel==MINE'] + $query);
    }

    /**
     * Videos ka watch time: log average kitne second aur kitna % dekhte hain.
     *
     * @param  list<string>  $videoIds
     * @return array<string, array{avg_seconds: float, avg_percent: ?float}>
     */
    public function videoWatchStats(array $videoIds, \DateTimeInterface $since): array
    {
        $out = [];
        // Ek report me zyada se zyada 200 video (sort + maxResults is report ki shart hai)
        foreach (array_chunk(array_values(array_unique($videoIds)), 200) as $chunk) {
            foreach (self::WATCH_METRICS as $metrics) {
                $res = $this->analyticsReport([
                    'startDate'  => $since->format('Y-m-d'),
                    'endDate'    => now()->toDateString(),
                    'metrics'    => $metrics,
                    'dimensions' => 'video',
                    'filters'    => 'video==' . implode(',', $chunk),
                    'sort'       => '-views',
                    'maxResults' => 200,
                ]);
                if ($res->status() === 400) {
                    continue; // is metric ke saath report nahi banti — chhota set
                }
                if (! $res->successful()) {
                    throw new \RuntimeException($res->json('error.message') ?? ('YouTube Analytics HTTP ' . $res->status()));
                }

                $col = array_flip(array_column($res->json('columnHeaders', []), 'name'));
                foreach ($res->json('rows', []) as $row) {
                    $out[(string) $row[$col['video']]] = [
                        'avg_seconds' => (float) ($row[$col['averageViewDuration']] ?? 0),
                        'avg_percent' => isset($col['averageViewPercentage']) ? (float) $row[$col['averageViewPercentage']] : null,
                    ];
                }
                break;
            }
        }

        return $out;
    }

    /**
     * Ek video ka retention: video ke har 1% hisse par kitne log dekh rahe the (1.0 = sab, 0.4 = 40%).
     * 100 point, shuru se ant tak. Video naya ho / views kam hon to khaali.
     *
     * @return list<float>
     */
    public function videoRetention(string $videoId, \DateTimeInterface $since): array
    {
        $res = $this->analyticsReport([
            'startDate'  => $since->format('Y-m-d'),
            'endDate'    => now()->toDateString(),
            'metrics'    => 'audienceWatchRatio',
            'dimensions' => 'elapsedVideoTimeRatio',
            'filters'    => 'video==' . $videoId,
            'sort'       => 'elapsedVideoTimeRatio',
        ]);
        if (! $res->successful()) {
            throw new \RuntimeException($res->json('error.message') ?? ('YouTube Analytics HTTP ' . $res->status()));
        }

        return array_map(fn (array $row) => round((float) $row[1], 3), $res->json('rows', []));
    }

    /* ===================================================================
     |  PLAYLISTS (youtube.force-ssl)
     * =================================================================== */

    /** Connected channel ki id (pehli baar API se, phir saved). */
    public function channelId(): ?string
    {
        if ($id = $this->setting('yt_channel_id')) {
            return $id;
        }
        if ($id = $this->fetchChannel()['id'] ?? null) {
            $this->putSetting('yt_channel_id', $id);
        }

        return $id;
    }

    /**
     * Is naam ki playlist ki id — saved ho to wahi, channel par pehle se ho to wahi, warna nayi banao.
     * $key = hamari apni pehchaan (jaise "rashi-0-gujarati"); id `yt_playlists` setting me yaad rehti hai.
     */
    public function ensurePlaylist(string $key, string $title, string $description = '', ?string $language = null): string
    {
        $saved = json_decode((string) $this->setting('yt_playlists', '{}'), true) ?: [];
        if (! empty($saved[$key])) {
            return $saved[$key];
        }

        $id = $this->findPlaylist($title) ?? $this->createPlaylist($title, $description, $language);
        $this->putSetting('yt_playlists', json_encode([$key => $id] + $saved));

        return $id;
    }

    /** Saved playlist id bhool jao (channel par se delete ho gayi ho). */
    public function forgetPlaylist(string $key): void
    {
        $saved = json_decode((string) $this->setting('yt_playlists', '{}'), true) ?: [];
        unset($saved[$key]);
        $this->putSetting('yt_playlists', json_encode($saved));
    }

    /** Channel par isi naam ki playlist pehle se ho (pehli 200 me) to uski id. */
    protected function findPlaylist(string $title): ?string
    {
        $page = null;
        for ($i = 0; $i < 4; $i++) {
            $res = Http::withToken($this->accessToken())->timeout(20)
                ->get('https://www.googleapis.com/youtube/v3/playlists', array_filter([
                    'part' => 'snippet', 'mine' => 'true', 'maxResults' => 50, 'pageToken' => $page,
                ]));
            if (! $res->successful()) {
                throw new \RuntimeException($res->json('error.message') ?? ('HTTP ' . $res->status()));
            }
            foreach ($res->json('items', []) as $item) {
                if (trim((string) ($item['snippet']['title'] ?? '')) === $title) {
                    return $item['id'];
                }
            }
            if (! $page = $res->json('nextPageToken')) {
                break;
            }
        }

        return null;
    }

    protected function createPlaylist(string $title, string $description, ?string $language): string
    {
        $snippet = ['title' => Str::limit($title, 145, ''), 'description' => Str::limit($description, 4900, '')];
        if ($lang = self::LANGUAGE_CODES[(string) $language] ?? null) {
            $snippet['defaultLanguage'] = $lang;
        }

        $res = Http::withToken($this->accessToken())->timeout(20)
            ->post('https://www.googleapis.com/youtube/v3/playlists?part=snippet,status', [
                'snippet' => $snippet,
                'status'  => ['privacyStatus' => 'public'],
            ]);
        if (! $res->successful() || ! $res->json('id')) {
            throw new \RuntimeException($res->json('error.message') ?? ('Playlist nahi bani (HTTP ' . $res->status() . ')'));
        }

        return $res->json('id');
    }

    /** Video ko playlist me sabse upar jodo (naya video pehle dikhe). */
    public function addToPlaylist(string $playlistId, string $videoId): void
    {
        $res = Http::withToken($this->accessToken())->timeout(20)
            ->post('https://www.googleapis.com/youtube/v3/playlistItems?part=snippet', [
                'snippet' => [
                    'playlistId' => $playlistId,
                    'position'   => 0,
                    'resourceId' => ['kind' => 'youtube#video', 'videoId' => $videoId],
                ],
            ]);
        if (! $res->successful()) {
            throw new \RuntimeException(($res->json('error.errors.0.reason') ?? 'error') . ': ' . ($res->json('error.message') ?? ('HTTP ' . $res->status())));
        }
    }

    /* ===================================================================
     |  COMMENTS (youtube.force-ssl)
     * =================================================================== */

    /**
     * Channel ke saare videos ke sabse naye comments (naye pehle), ek hi call me.
     *
     * @return list<array{id:string, video:string, text:string, author:?string, at:string, replies:int, can_reply:bool}>
     */
    public function recentComments(int $max = 50): array
    {
        $res = Http::withToken($this->accessToken())->timeout(20)
            ->get('https://www.googleapis.com/youtube/v3/commentThreads', [
                'part'                         => 'snippet',
                'allThreadsRelatedToChannelId' => (string) $this->channelId(),
                'order'                        => 'time',
                'textFormat'                   => 'plainText',
                'maxResults'                   => max(1, min(100, $max)),
            ]);
        if (! $res->successful()) {
            throw new \RuntimeException($res->json('error.message') ?? ('HTTP ' . $res->status()));
        }

        return array_map(function (array $thread) {
            $top = $thread['snippet']['topLevelComment'] ?? [];
            $s = $top['snippet'] ?? [];

            return [
                'id'        => (string) ($top['id'] ?? $thread['id'] ?? ''),   // reply isi id par jaata hai
                'video'     => (string) ($thread['snippet']['videoId'] ?? ''),
                'text'      => trim((string) ($s['textOriginal'] ?? $s['textDisplay'] ?? '')),
                'author'    => $s['authorChannelId']['value'] ?? null,
                'at'        => (string) ($s['publishedAt'] ?? ''),
                'replies'   => (int) ($thread['snippet']['totalReplyCount'] ?? 0),
                'can_reply' => (bool) ($thread['snippet']['canReply'] ?? true),
            ];
        }, $res->json('items', []));
    }

    /** Comment ka jawab do. */
    public function replyToComment(string $commentId, string $text): void
    {
        $res = Http::withToken($this->accessToken())->timeout(20)
            ->post('https://www.googleapis.com/youtube/v3/comments?part=snippet', [
                'snippet' => ['parentId' => $commentId, 'textOriginal' => Str::limit($text, 9000, '')],
            ]);
        if (! $res->successful()) {
            throw new \RuntimeException($res->json('error.message') ?? ('HTTP ' . $res->status()));
        }
    }

    /** Connection test — channel naam laao. @return array{ok:bool,message:string} */
    public function testConnection(): array
    {
        if (! $this->appConfigured()) {
            return ['ok' => false, 'message' => 'Google client ID/secret .env me set nahi (setup guide dekho).'];
        }
        if (! $this->setting('yt_refresh_token')) {
            return ['ok' => false, 'message' => 'Channel connect nahi. "Connect YouTube" dabao.'];
        }

        try {
            $channel = $this->fetchChannel();

            return $channel
                ? ['ok' => true, 'message' => 'Connected: ' . $channel['title']]
                : ['ok' => false, 'message' => 'Channel nahi mila.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Check YouTube token health for dashboard badges.
     *
     * @return array{status: 'active'|'expired'|'missing', message: string, channel: ?string}
     */
    public function checkTokenHealth(): array
    {
        if (! $this->setting('yt_refresh_token')) {
            return [
                'status'  => 'missing',
                'message' => 'YouTube not connected',
                'channel' => null,
            ];
        }

        try {
            $channel = $this->fetchChannel();

            return $channel
                ? ['status' => 'active', 'message' => 'Connected: ' . $channel['title'], 'channel' => $channel['title']]
                : ['status' => 'expired', 'message' => 'Channel access expired. Reconnect YouTube.', 'channel' => null];
        } catch (\Throwable $e) {
            return ['status' => 'expired', 'message' => $e->getMessage(), 'channel' => null];
        }
    }

    /* ===================================================================
     |  VIDEO GENERATION (ffmpeg)
     * =================================================================== */

    /** Ek card → 1080x1920 Short mp4. Storage-relative path return karta hai. */
    public function mp4ForCard(PartCard $card, ?int $seconds = null): string
    {
        // 🎬 Pehle se bani video (Varshphal kundli) — wahi Short
        if ($prebuilt = \App\Support\PrebuiltReel::path($card)) {
            return $prebuilt;
        }

        // Quiz card jiske paas answer image hai → question + countdown + answer
        // wali ek hi reel (viral quiz format). Baaki sab pehle jaisa.
        $quiz = app(QuizReelService::class);
        if ($quiz->supports($card)) {
            return $quiz->mp4For($card);
        }

        // Story par audio mode/voice set ho to wahi (warna global) — har card par reset
        $this->withAudioMode($card->part?->story?->tts_mode);
        $this->withVoice($card->part?->story?->tts_voice);

        // Ek card wala Short: padhne ke hisaab se 15–30 sec (voice ho to voice jitna, par kam se kam 15)
        $seconds = $seconds ?: $card->readingSeconds();

        $disk = Storage::disk('public');
        $src  = $card->image_path;
        if (! $src || ! $disk->exists($src)) {
            throw new \RuntimeException('Card image nahi mili — pehle card banao.');
        }

        $disk->makeDirectory('yt');
        $mp4 = 'yt/card-' . $card->id . '.mp4';

        // Cover intro (agar on hai) + card (voice-aware)
        $cardSeg = $this->cardSegment($card, $seconds);
        if (! $card->hasSilentReel()) {
            $cardSeg['dur'] = max($cardSeg['dur'], (float) PartCard::REEL_MIN_SECONDS);
        }
        $segments = array_merge(
            $this->coverSegments($card->part),
            [$cardSeg],
            $this->outroSegments($card),
        );

        $this->encodeSegments($segments, $mp4);

        return $mp4;
    }

    /**
     * Kai cards ko ek hi reel me jodo (jaise Quiz: Question card + Answer card).
     * $extraDur[i] = us card par extra pause (seconds) — jaise question ke baad
     * viewer ke sochne ka time. Voice-over per-card lagta hai (agar mode ON).
     *
     * @param  list<PartCard>  $cards
     */
    public function mp4ForCards(array $cards, string $key, array $extraDur = []): string
    {
        $first = $cards[0] ?? null;
        // Story ka audio mode/voice override (har call par reset)
        $this->withAudioMode($first?->part?->story?->tts_mode);
        $this->withVoice($first?->part?->story?->tts_voice);

        $seconds = max(2, (int) $this->setting('yt_card_seconds', 6));
        $disk = Storage::disk('public');
        $disk->makeDirectory('yt');
        $mp4 = 'yt/' . $key . '.mp4';

        $segments = [];
        foreach ($cards as $i => $card) {
            if (! $card->image_path || ! $disk->exists($card->image_path)) {
                continue;
            }
            $seg = $this->cardSegment($card, $seconds);
            if (! empty($extraDur[$i])) {
                $seg['dur'] += (float) $extraDur[$i]; // extra pause
            }
            $segments[] = $seg;
        }

        if (empty($segments)) {
            throw new \RuntimeException('In cards ki koi image nahi mili.');
        }

        $segments = array_merge($segments, $this->outroSegments($first));

        $this->encodeSegments($segments, $mp4);

        return $mp4;
    }

    /**
     * Story ki cover image ko ek intro-segment ki tarah do (agar cover on hai
     * aur file maujood hai). Warna khaali array.
     *
     * @return list<array{path:string,dur:int}>
     */
    protected function coverSegments(?Part $part): array
    {
        if ($this->setting('yt_cover_enabled', '1') !== '1') {
            return [];
        }

        $cover = $part?->story?->cover_image;
        $disk  = Storage::disk('public');

        if (! $cover || ! $disk->exists($cover)) {
            return [];
        }

        $dur = max(1, (int) $this->setting('yt_cover_seconds', 2));

        return [['path' => $disk->path($cover), 'dur' => $dur]];
    }

    /**
     * End me "Follow karo" outro segment (Settings me ON ho to), warna khaali.
     *
     * @return list<array{path:string,dur:float,voice?:string}>
     */
    protected function outroSegments(?PartCard $card): array
    {
        $story = $card?->part?->story;
        $seg   = ReelOutro::segment($story?->user_id, $story?->language, $story?->tts_voice);

        // Music mode: voice wala segment poori video ko voice-path par le jaata (music hat jaati)
        if ($seg && $this->ttsMode() === 'music') {
            unset($seg['voice']);
            $seg['dur'] = (float) max(ReelOutro::MIN_SECONDS, (float) $this->setting('reel_outro_seconds', 3));
        }

        return $seg ? [$seg] : [];
    }

    /**
     * Ek card ke liye video segment. Voice mode ON + card ka text ho to voice
     * attach hoti hai aur duration = voice-length + gap; warna fixed seconds.
     *
     * @return array{path:string,dur:float,voice?:string}
     */
    protected function cardSegment(PartCard $card, int $fallbackSeconds): array
    {
        $disk = Storage::disk('public');
        $seg  = ['path' => $disk->path($card->image_path), 'dur' => (float) $fallbackSeconds];

        if ($voice = $this->voiceFor($card)) {
            $seg['voice'] = $disk->path($voice['path']);
            $seg['dur']   = $voice['seconds'] + 0.6; // narration + chhota tail
        }

        return $seg;
    }

    /**
     * Card text → voice audio (agar voice mode ON aur TTS configured). Warna null.
     *
     * @return array{path:string,seconds:float}|null
     */
    protected function voiceFor(PartCard $card): ?array
    {
        if ($this->ttsMode() === 'music' || blank($card->text) || $card->hasSilentReel()) {
            return null;
        }

        $uid = $this->settingsUserId ?? $card->part?->story?->user_id;

        return \App\Support\GeminiClient::withUser($uid, function () use ($card) {
            $tts = new GeminiTtsService();
            if (! $tts->isConfigured()) {
                return null;
            }

            try {
                $voice = $this->voiceOverride ?: ($this->setting('tts_voice') ?: null);
                $lang  = $card->part?->story?->language ?: 'hindi';

                return $tts->speak($card->text, $voice, $this->voiceStyle($card), $lang);
            } catch (\Throwable $e) {
                Log::warning('YT voice-over skip', ['card' => $card->id, 'error' => $e->getMessage()]);

                return null; // voice fail → chup-chaap music/silent par gir jao
            }
        });
    }

    protected function ttsMode(): string
    {
        // Story ka per-collection override pehle, warna user ka global setting
        $m = $this->audioModeOverride ?? (string) $this->setting('tts_audio_mode', 'music');

        return in_array($m, ['music', 'voice', 'voice_music'], true) ? $m : 'music';
    }

    /** Narration ka andaaz — shayari/quote/joke expressive, yoga shaant, warna kahani. */
    protected function voiceStyle(PartCard $card): string
    {
        return $card->part?->story?->voiceStyle() ?? 'story';
    }

    /**
     * Segments (har ek {path, dur, voice?}) → ek 1080x1920 video command.
     *
     * Agar kisi segment me voice hai → audio track per-segment banti hai (voice
     * segment = us card ki narration, warna silence), phir mode voice_music me
     * music dheemi (15%) mix hoti hai. Voice na ho to pehle jaisa music/silent.
     *
     * @param  list<array{path:string,dur:float,voice?:string}>  $segments
     */
    protected function videoCommand(array $segments, string $outAbs, int $w = 720, int $h = 1280): array
    {
        $ffmpeg   = config('services.ffmpeg.path', 'ffmpeg');
        $disk     = Storage::disk('public');
        $n        = count($segments);
        $hasVoice = collect($segments)->contains(fn ($s) => ! empty($s['voice']));

        // Shared hosting par 1080p ffmpeg ko OOM/CPU-limit signal-9 se kill kar deta
        // hai. 720x1280 (9:16) + ultrafast + single-thread + kam ref/lookahead =
        // sabse halka aur reliable (YouTube 720p Shorts accept karta hai). OOM
        // (signal 9) par encodeSegments() chhoti res (540/480) par retry karta hai.
        $enc = [
            '-c:v', 'libx264', '-preset', 'ultrafast', '-tune', 'stillimage', '-threads', '1',
            '-x264-params', 'ref=1:bframes=0:rc-lookahead=10:sync-lookahead=0',
            '-profile:v', 'high', '-level', '3.1',
            '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '25',
            '-g', '50', '-keyint_min', '50', '-sc_threshold', '0', '-flags', '+cgop',
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
            '-movflags', '+faststart',
        ];

        // Image inputs
        $cmd = [$ffmpeg, '-y'];
        foreach ($segments as $seg) {
            $cmd = array_merge($cmd, ['-loop', '1', '-t', $this->fnum((float) $seg['dur']), '-i', $seg['path']]);
        }

        // Video chain (dono cases me same). Motion ON ho to har slide par halka
        // Ken Burns zoom — baari-baari andar/bahar, taaki sab slides ek jaisi na lagein.
        $motion  = ReelMotion::enabled($this->settingsUserId);
        $chain   = '';
        $vlabels = '';
        foreach ($segments as $i => $seg) {
            $chain .= "[{$i}:v]" . ReelMotion::chain($w, $h, (float) $seg['dur'], $i, $motion) . "[v{$i}];";
            $vlabels .= "[v{$i}]";
        }
        $chain .= $vlabels . "concat=n={$n}:v=1:a=0[v]";

        // ---- No voice: pehle jaisa (music loop ya silent, -shortest) ----
        if (! $hasVoice) {
            $musicPath = ReelMusic::path($this->settingsUserId, 'yt_music');
            if ($musicPath) {
                $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $musicPath]);
            } else {
                $cmd = array_merge($cmd, ['-f', 'lavfi', '-i', 'anullsrc=channel_layout=stereo:sample_rate=44100']);
            }

            return array_merge($cmd, [
                '-filter_complex', $chain,
                '-map', '[v]', '-map', $n . ':a',
                ...$enc, '-shortest', $outAbs,
            ]);
        }

        // ---- Voice path ----
        // Voice inputs (sirf voice-wale segments), input index track karo
        $vInput = [];
        $k = 0;
        foreach ($segments as $i => $seg) {
            if (! empty($seg['voice'])) {
                $cmd = array_merge($cmd, ['-i', $seg['voice']]);
                $vInput[$i] = $n + $k;
                $k++;
            }
        }

        // Music (optional, sirf voice_music mode)
        $music     = $this->ttsMode() === 'voice_music' ? ReelMusic::path($this->settingsUserId, 'yt_music') : null;
        $withMusic = $music !== null;
        $musicIdx  = null;
        if ($withMusic) {
            $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $music]);
            $musicIdx = $n + $k;
        }

        // Per-segment audio: voice (padded to dur) ya silence (dur tak)
        $chain .= ';';
        $alabels = '';
        foreach ($segments as $i => $seg) {
            $dur = $this->fnum((float) $seg['dur']);
            if (isset($vInput[$i])) {
                $vi = $vInput[$i];
                $chain .= "[{$vi}:a]aresample=44100,apad,atrim=duration={$dur},"
                    . "aformat=sample_rates=44100:channel_layouts=stereo,asetpts=N/SR/TB[a{$i}];";
            } else {
                $chain .= "anullsrc=r=44100:cl=stereo,atrim=duration={$dur},asetpts=N/SR/TB[a{$i}];";
            }
            $alabels .= "[a{$i}]";
        }
        $chain .= $alabels . "concat=n={$n}:v=0:a=1[speech]";

        if ($withMusic) {
            $chain .= ";[{$musicIdx}:a]volume=0.15[mus];[speech][mus]amix=inputs=2:duration=first:normalize=0[a]";
            $audioOut = '[a]';
        } else {
            $audioOut = '[speech]';
        }

        return array_merge($cmd, [
            '-filter_complex', $chain,
            '-map', '[v]', '-map', $audioOut,
            ...$enc, $outAbs,
        ]);
    }

    /** Float ko locale-safe ffmpeg string me. */
    /** ffmpeg ka asli error aakhri lines me hota hai (shuru me sirf version-banner) — wahi dikhao. */
    protected function ffTail(?string $out, int $max = 300): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $out)), fn ($l) => $l !== ''
            && ! preg_match('/^(ffmpeg version|built with|configuration:|lib\w+\s+\d|Copyright|Press \[q\])/i', $l)));

        return Str::limit(implode(' | ', array_slice($lines, -4)), $max);
    }

    protected function fnum(float $x): string
    {
        return rtrim(rtrim(sprintf('%.3f', $x), '0'), '.') ?: '0';
    }

    /**
     * Segments ko video me encode karo. Shared hosting par ffmpeg ko OOM par
     * signal 9 (SIGKILL) se kill kar diya jaata hai — Laravel Process tab
     * ProcessSignaledException throw karta hai. Is case me (aur kisi bhi ffmpeg
     * fail par) progressively chhoti resolution par retry karta hai taaki memory
     * kam lage aur video ban jaaye.
     */
    protected function encodeSegments(array $segments, string $mp4): void
    {
        $disk   = Storage::disk('public');
        $absOut = $disk->path($mp4);

        // Resolution tiers: pehle 720p, OOM/fail par halki res par retry.
        $tiers   = [[720, 1280], [540, 960], [480, 854]];
        $lastErr = '';

        foreach ($tiers as [$w, $h]) {
            $cmd = $this->videoCommand($segments, $absOut, $w, $h);

            try {
                $result = Process::timeout(600)->run($cmd);
            } catch (\Throwable $e) {
                // Signal 9 (OOM kill) / timeout / process crash — agli chhoti res try karo
                $lastErr = $e->getMessage();
                Log::warning('YT ffmpeg process crash, lower-res retry', ['res' => "{$w}x{$h}", 'error' => $lastErr]);
                continue;
            }

            if ($result->successful() && $disk->exists($mp4)) {
                return;
            }

            $lastErr = $result->errorOutput() ?: $result->output();
            Log::warning('YT ffmpeg failed, lower-res retry', ['res' => "{$w}x{$h}", 'err' => Str::limit($lastErr, 300)]);
        }

        Log::error('YT ffmpeg failed (all resolutions)', ['err' => $lastErr]);
        throw new \RuntimeException(
            'Video nahi ban paayi — server ne memory/CPU limit cross ki (ffmpeg signal 9 / OOM). '
            . 'Slideshow me kam cards rakho ya slide-seconds ghatao. ' . Str::limit($lastErr, 150)
        );
    }

    /** yt/ folder ke saare cached videos delete karo (music badalne par). */
    public function clearVideoCache(): void
    {
        $disk = Storage::disk('public');
        // Long Rashifal browser me banta hai — server ise dobara nahi bana sakta, isliye baaki wale mat hatao
        $keep = Part::whereHas('story', fn ($q) => $q->where('type', 'rashifal_long')->where('category', '>=', now()->toDateString()))
            ->pluck('id')->flatMap(fn ($id) => ["yt/week-{$id}.mp4", "yt/week-{$id}.json"])->flip();
        foreach ($disk->files('yt') as $file) {
            if (! $keep->has($file)) {
                $disk->delete($file);
            }
        }
    }

    /* ===================================================================
     |  UPLOAD (YouTube Data API v3 — resumable)
     * =================================================================== */

    /** story.language => YouTube ka bhasha code (hinglish = Hindi awaaz). */
    private const LANGUAGE_CODES = ['gujarati' => 'gu', 'hindi' => 'hi', 'hinglish' => 'hi', 'english' => 'en'];

    /**
     * mp4 file ko YouTube par upload karo, video id return karo.
     */
    public function uploadShort(string $absPath, string $title, string $description, string $privacy = 'public', string $categoryId = '24', ?string $language = null): string
    {
        if (! is_file($absPath)) {
            throw new \RuntimeException('Video file nahi mili: ' . $absPath);
        }

        $token   = $this->accessToken();
        $size    = filesize($absPath);
        $privacy = in_array($privacy, ['public', 'unlisted', 'private'], true) ? $privacy : 'public';

        $meta = [
            'snippet' => [
                'title'       => Str::limit($title, 95, ''),
                'description' => Str::limit($description, 4900, ''),
                'categoryId'  => $categoryId, // 24 = Entertainment, 22 = People & Blogs
            ],
            'status' => [
                'privacyStatus'           => $privacy,
                'selfDeclaredMadeForKids' => false,
            ],
        ];

        // Title + awaaz ki bhasha: YouTube sahi darshakon ko dikhaye aur captions sahi bhasha me banaye
        if ($lang = self::LANGUAGE_CODES[(string) $language] ?? null) {
            $meta['snippet'] += ['defaultLanguage' => $lang, 'defaultAudioLanguage' => $lang];
        }

        // 1) Resumable session shuru karo → Location header me upload URL
        $init = Http::withToken($token)
            ->withHeaders([
                'X-Upload-Content-Length' => (string) $size,
                'X-Upload-Content-Type'   => 'video/mp4',
            ])
            ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', $meta);

        if (! $init->successful()) {
            Log::error('YT upload init failed', ['body' => $init->json() ?: $init->body()]);
            throw new \RuntimeException($init->json('error.message') ?? 'YouTube upload shuru nahi hua (quota/permission?).');
        }

        $location = $init->header('Location');
        if (! $location) {
            throw new \RuntimeException('YouTube ne upload URL nahi diya.');
        }

        // 2) Video bytes bhejo
        $put = Http::withToken($token)
            ->timeout(900)
            ->withBody(file_get_contents($absPath), 'video/mp4')
            ->put($location);

        if (! $put->successful() || ! $put->json('id')) {
            Log::error('YT upload put failed', ['body' => $put->json() ?: $put->body()]);
            throw new \RuntimeException($put->json('error.message') ?? 'Video upload complete nahi hua.');
        }

        return $put->json('id');
    }

    /* ===================================================================
     |  HIGH-LEVEL POST
     * =================================================================== */

    /** Ek card ko single-card Short ki tarah upload karo. */
    public function postCard(PartCard $card): string
    {
        $this->forUser($card->part?->story?->user_id);

        if (! $this->isConfigured()) {
            throw new \RuntimeException('YouTube configured nahi. Pehle channel connect karo.');
        }

        @set_time_limit(900);
        // Token pehle hi check — expire/revoke ho to minute bhar video banane (aur Gemini voice quota
        // kharch karne) ke baad upload par fail hone se pehle yahin ruk jao
        $this->accessToken();

        // Koi aur (button/cron) isi card ko abhi upload kar raha ho to yahin ruk jao
        $card->claimFor('yt');

        try {
            $mp4 = $this->mp4ForCard($card);
            $id  = $this->uploadShort(
                Storage::disk('public')->path($mp4),
                $this->buildTitle($card),
                TrendingTags::add($this->buildDescription($card), 'youtube', $card->part?->story),
                (string) $this->setting('yt_privacy', 'public'),
                language: $card->part?->story?->language,
            );

            $this->markCardPosted($card, $id);
            // Video file rakhi jaati hai (delete nahi) — same card/part doosre
            // platform par bhi post ho sake, aur dobara upload ho sake.

            return $id;
        } catch (\Throwable $e) {
            Log::error('YT card post failed', ['card' => $card->id, 'error' => $e->getMessage()]);
            $this->markCardFailed($card, $e->getMessage());
            throw $e;
        }
    }

    /* ===================================================================
     |  Title / description + status
     * =================================================================== */

    /**
     * Card ki YouTube caption — par wo collection se alag bhasha me ho (pehle AI button hamesha Hindi likhta tha)
     * aur card ki apni caption sahi bhasha me ho, to null (apni wali use hogi).
     */
    protected function ytCaptionFor(?PartCard $card, ?string $language): ?string
    {
        $yt = $card?->yt_caption;
        if (filled($yt) && filled($card->ig_caption)
            && AiCaptionService::wrongScript($yt, $language) && ! AiCaptionService::wrongScript($card->ig_caption, $language)) {
            return null;
        }

        return $yt;
    }

    public function buildTitle(?PartCard $card, ?Part $part = null): string
    {
        $part ??= $card?->part;
        $story = $part?->story;

        // Priority: YouTube caption ki pehli line → IG caption ki pehli line → story title.
        // Title me hashtag line nahi chahiye, isliye pehli non-hashtag line lo.
        $source = filled($ytCaption = $this->ytCaptionFor($card, $story?->language)) ? $ytCaption
            : (filled($card?->ig_caption) ? $card->ig_caption : ($story?->title ?? 'Kahani'));

        $firstLine = Str::of($source)->explode("\n")
            ->map(fn ($l) => trim($l))
            ->first(fn ($l) => $l !== '' && ! Str::startsWith($l, '#'), $story?->title ?? 'Kahani');

        return Str::limit(trim((string) $firstLine), 90, '');
    }

    public function buildDescription(?PartCard $card, ?Part $part = null): string
    {
        $part ??= $card?->part;
        $story = $part?->story;

        // 1. YouTube caption set hai to wahi as-is
        if (filled($ytCaption = $this->ytCaptionFor($card, $story?->language))) {
            return $this->ensureShorts($this->withSubscribeCta(trim($ytCaption), $story?->language));
        }

        // 2. Agar YouTube Default Caption Suffix (yt_title_suffix) set hai, to wahi jana chahiye
        $suffix = $this->setting('yt_title_suffix');
        if (filled($suffix)) {
            return $this->ensureShorts($this->withSubscribeCta(trim($suffix), $story?->language));
        }

        // 3. Agar nahi dala hai, to AI se create kar ke jaye
        if ($card) {
            if (blank($card->ig_caption)) {
                try {
                    $caption = app(AiCaptionService::class)->forCard($card);
                    if (filled($caption)) {
                        $card->update(['ig_caption' => $caption]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('AI caption generation failed during YouTube post', ['error' => $e->getMessage()]);
                }
            }

            if (filled($card->ig_caption)) {
                return $this->ensureShorts($this->withSubscribeCta(trim($card->ig_caption), $story?->language));
            }
        }

        // Fallback description
        $lines = [];
        $lines[] = $story?->title;
        if ($part) {
            $lines[] = 'Part ' . $part->sort_order;
        }

        return $this->ensureShorts($this->withSubscribeCta(trim(implode("\n", array_filter($lines))), $story?->language));
    }

    /** Subscribe ki WAJAH ke saath CTA (sirf "subscribe karo" se kam log karte hain). */
    public const SUBSCRIBE_CTA = [
        'gujarati' => '🔔 રોજ સવારે તમારું રાશિફળ અને નવી વાતો — ચેનલ Subscribe કરો, જેથી કાલનું ચૂકી ન જાઓ 🙏',
        'hindi'    => '🔔 रोज़ सुबह आपका राशिफल और नई बातें — चैनल Subscribe करें, ताकि कल का मिस न हो 🙏',
        'hinglish' => '🔔 Roz subah aapka rashifal aur nayi baatein — channel Subscribe karein, taaki kal ka miss na ho 🙏',
    ];

    /**
     * Description me subscribe CTA (agar pehle se "subscribe" na likha ho). Setting `yt_subscribe_cta`:
     * khaali = language ka default, "off" = band, kuch aur = wahi line.
     */
    protected function withSubscribeCta(string $description, ?string $language): string
    {
        $custom = trim((string) $this->setting('yt_subscribe_cta'));
        if (strtolower($custom) === 'off' || preg_match('/subscribe|સબ્સ્ક્રાઇબ|सब्सक्राइब/iu', $description)) {
            return $description;
        }

        $cta = $custom !== '' ? $custom : (self::SUBSCRIBE_CTA[$language ?? ''] ?? self::SUBSCRIBE_CTA['gujarati']);

        // Hashtag wali aakhri line(s) se pehle — taaki hashtags neeche hi rahein
        $lines = preg_split('/\R/u', rtrim($description));
        $tail = [];
        while ($lines && preg_match('/^\s*#/u', (string) end($lines))) {
            array_unshift($tail, array_pop($lines));
        }

        return trim(implode("\n", $lines) . "\n\n" . $cta . ($tail ? "\n\n" . implode("\n", $tail) : ''));
    }

    /** #Shorts na ho to add kar do (YouTube ise Short maane iske liye zaroori). */
    protected function ensureShorts(string $description): string
    {
        if (! Str::contains(Str::lower($description), '#shorts')) {
            $description = rtrim($description) . "\n#Shorts";
        }

        return $description;
    }

    /* ===================================================================
     |  POORA PART = EK SHORT (Rashifal YouTube Shorts: 12 rashi / Top 3)
     * =================================================================== */

    /**
     * Part ke saare cards (frames) ko ek Short bana ke upload karo. Lock/status pehle card par
     * (auto-post ka failure handling usi par chalta hai); safal hone par saare cards 'posted'.
     */
    public function postPart(Part $part): string
    {
        $part->loadMissing(['story', 'cards' => fn ($q) => $q->orderBy('sort_order')]);
        $cards = $part->cards->values();
        $first = $cards->first();
        if (! $first) {
            throw new \RuntimeException('Is Short me koi frame nahi hai.');
        }

        $this->forUser($part->story?->user_id);
        if (! $this->isConfigured()) {
            throw new \RuntimeException('YouTube configured nahi. Pehle channel connect karo.');
        }

        @set_time_limit(900);
        // Token pehle hi check — expire/revoke ho to minute bhar video banane (aur Gemini voice quota
        // kharch karne) ke baad upload par fail hone se pehle yahin ruk jao
        $this->accessToken();

        $first->claimFor('yt');

        try {
            $mp4 = $this->mp4ForPart($part);
            $id  = $this->uploadShort(
                Storage::disk('public')->path($mp4),
                $this->buildTitle($first, $part),
                TrendingTags::add($this->buildDescription($first, $part), 'youtube', $part->story),
                (string) $this->setting('yt_privacy', 'public'),
                language: $part->story?->language,
            );

            foreach ($cards as $card) {
                $this->markCardPosted($card, $id);
            }

            $this->trySetCover($id, $first);

            return $id;
        } catch (\Throwable $e) {
            Log::error('YT part (Short) post failed', ['part' => $part->id, 'error' => $e->getMessage()]);
            $this->markCardFailed($first, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Frames → ek Short. Shared host par 13+ tasveeron wala ek bada ffmpeg graph OOM (signal 9)
     * se kill hota hai, isliye: har frame ka chhota clip alag → concat (copy, bina re-encode)
     * → music → "Follow karo" outro. Ek waqt me sirf ek tasveer memory me rehti hai.
     */
    public function mp4ForPart(Part $part): string
    {
        $story = $part->story;
        $this->withAudioMode($story?->tts_mode);
        $this->withVoice($story?->tts_voice);

        $cards = $part->cards->sortBy('sort_order')->values();
        $disk  = Storage::disk('public');
        $disk->makeDirectory('yt');
        $tmpDir = 'yt/part-' . $part->id . '-tmp';
        $disk->deleteDirectory($tmpDir);
        $disk->makeDirectory($tmpDir);
        $mp4 = 'yt/part-' . $part->id . '.mp4';

        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        $enc = [
            '-c:v', 'libx264', '-preset', 'ultrafast', '-tune', 'stillimage', '-threads', '1',
            '-x264-params', 'ref=1:bframes=0:rc-lookahead=10:sync-lookahead=0',
            '-profile:v', 'high', '-level', '3.1',
            '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '25',
            '-g', '50', '-keyint_min', '50', '-sc_threshold', '0', '-flags', '+cgop',
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
        ];

        try {
            $lastErr = '';
            foreach ([[720, 1280], [540, 960], [480, 854]] as [$w, $h]) {
                $list = [];
                $ok = true;

                foreach ($cards as $i => $card) {
                    if (! $card->image_path || ! $disk->exists($card->image_path)) {
                        continue;
                    }
                    // Frame ka time: pehla (intro) / aakhri (Like-Share-Subscribe) 3 sec, rashi frame 4.5
                    // (3-rashi Shorts me 5.5 — kam frames, aaram se padhe). Voice ho to us jitna.
                    $edge = $i === 0 || $i === $cards->count() - 1;
                    $seg = ['path' => $disk->path($card->image_path),
                        'dur' => $edge ? 3.0 : ((string) $part->body === 'short:all' ? 4.5 : 5.5)];
                    if ($voice = $this->voiceFor($card)) {
                        $seg['voice'] = $disk->path($voice['path']);
                        $seg['dur'] = max($seg['dur'], $voice['seconds'] + 0.5);
                    }

                    $clip = $disk->path("{$tmpDir}/c{$i}.mp4");
                    $dur  = $this->fnum($seg['dur']);
                    $cmd  = [$ffmpeg, '-y', '-loop', '1', '-t', $dur, '-i', $seg['path']];
                    $cmd  = ! empty($seg['voice'])
                        ? array_merge($cmd, ['-i', $seg['voice']])
                        : array_merge($cmd, ['-f', 'lavfi', '-t', $dur, '-i', 'anullsrc=channel_layout=stereo:sample_rate=44100']);
                    $cmd = array_merge($cmd, [
                        '-filter_complex', '[0:v]' . ReelMotion::chain($w, $h, $seg['dur'], $i, false) . '[v];'
                            . "[1:a]aresample=44100,apad,atrim=duration={$dur},aformat=sample_rates=44100:channel_layouts=stereo[a]",
                        '-map', '[v]', '-map', '[a]', '-t', $dur, ...$enc, $clip,
                    ]);

                    try {
                        $res = Process::timeout(180)->run($cmd);
                    } catch (\Throwable $e) {
                        $res = null;
                        $lastErr = $e->getMessage();
                    }
                    if (! $res || ! $res->successful() || ! is_file($clip)) {
                        $lastErr = $res ? ($res->errorOutput() ?: $res->output()) : $lastErr;
                        $ok = false;
                        break;
                    }
                    $list[] = "file '" . str_replace("'", "'\\''", str_replace('\\', '/', $clip)) . "'";
                }

                if ($ok && $list) {
                    break;
                }
                Log::warning('YT part clip fail, lower-res retry', ['part' => $part->id, 'res' => "{$w}x{$h}", 'err' => Str::limit($lastErr, 300)]);
                $list = [];
            }

            if (! $list) {
                throw new \RuntimeException('Short nahi ban paaya (ffmpeg). ' . $this->ffTail($lastErr));
            }

            // Clips jodo (sab same settings ke — re-encode ki zaroorat nahi)
            $listFile = $disk->path("{$tmpDir}/list.txt");
            file_put_contents($listFile, implode("\n", $list) . "\n");
            $joined = $disk->path("{$tmpDir}/joined.mp4");
            $res = Process::timeout(180)->run([$ffmpeg, '-y', '-f', 'concat', '-safe', '0', '-i', $listFile, '-c', 'copy', $joined]);
            if (! $res->successful() || ! is_file($joined)) {
                throw new \RuntimeException('Short ke clips jud nahi paaye. ' . $this->ffTail($res->errorOutput()));
            }

            // Music: music-mode me poori awaaz, voice_music me voice ke peeche halka; sirf voice → bina music
            $out = $disk->path($mp4);
            $mode = $this->ttsMode();
            $music = $mode === 'voice' ? null : ReelMusic::path($this->settingsUserId, 'yt_music');
            if ($music) {
                $vol = $mode === 'music' ? '1.0' : '0.15';
                $res = Process::timeout(300)->run([
                    $ffmpeg, '-y', '-i', $joined, '-stream_loop', '-1', '-i', $music,
                    '-filter_complex', "[1:a]volume={$vol},aformat=sample_rates=44100:channel_layouts=stereo[m];[0:a][m]amix=inputs=2:duration=first:normalize=0[a]",
                    '-map', '0:v', '-map', '[a]', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
                    '-movflags', '+faststart', '-shortest', $out,
                ]);
                if (! $res->successful() || ! is_file($out)) {
                    throw new \RuntimeException('Short me music nahi jud paaya. ' . $this->ffTail($res->errorOutput()));
                }
            } else {
                $res = Process::timeout(120)->run([$ffmpeg, '-y', '-i', $joined, '-c', 'copy', '-movflags', '+faststart', $out]);
                if (! $res->successful() || ! is_file($out)) {
                    throw new \RuntimeException('Short save nahi hua. ' . $this->ffTail($res->errorOutput()));
                }
            }
        } finally {
            $disk->deleteDirectory($tmpDir);
        }

        return ReelOutro::append($mp4, $story?->user_id, $story?->language, $story?->tts_voice);
    }

    /* ===================================================================
     |  🎬 SAPTAHIK RASHIFAL — lamba 16:9 video (Short nahi)
     * =================================================================== */

    /** Frame ka samay (bina voice): intro 10.5s (YouTube chapter kam se kam 10s), rashi 16s, aakhri 8s. */
    protected const WEEK_BASE = ['intro' => 10.5, 'rashi' => 16.0, 'end' => 8.0];

    /** Bina phone-verify channel par YouTube 15 min se lamba video "Processing abandoned" kar deta hai (5s margin). */
    protected const LONG_UPLOAD_SECONDS = 895;

    /** 15 min+ video aur channel verified nahi → upload se pehle hi saaf error (YouTube baad me chupchaap reject karta hai). */
    protected function assertLengthAllowed(float $seconds): void
    {
        if ($seconds <= self::LONG_UPLOAD_SECONDS) {
            return;
        }

        $status = null;
        try {
            $status = Http::withToken($this->accessToken())->timeout(20)
                ->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'status', 'mine' => 'true'])
                ->json('items.0.status.longUploadsStatus');
        } catch (\Throwable $e) {
            Log::warning('YT longUploadsStatus check nahi hua', ['error' => $e->getMessage()]);
        }

        // Pata na chale to mat roko — sirf pakka "allowed nahi" par
        if (in_array($status, ['eligible', 'disallowed'], true)) {
            throw new \RuntimeException(sprintf(
                'Video %d:%02d lamba hai — channel phone se verify nahi hai, isliye YouTube 15 min tak hi leta hai. youtube.com/verify par verify karke dobara upload karo, ya video dobara (chhota) banao.',
                intdiv((int) $seconds, 60), (int) $seconds % 60
            ));
        }
    }

    /**
     * "Posted" lamba video YouTube ne baad me reject kar diya (jaise "Video is too long") ya Studio se delete
     * ho gaya → status saaf karo taaki dobara upload / dobara banana ho sake. Video theek ho to false.
     */
    public function clearIfRejected(Part $part): bool
    {
        $part->loadMissing('story');
        $this->forUser($part->story?->user_id);
        $videoId = $part->cards()->orderBy('sort_order')->value('yt_video_id');
        if (! $videoId) {
            return false;
        }

        $res = Http::withToken($this->accessToken())->timeout(20)
            ->get('https://www.googleapis.com/youtube/v3/videos', ['part' => 'status', 'id' => $videoId]);
        if (! $res->successful() || ! is_array($res->json('items'))) {
            throw new \RuntimeException('YouTube se video ka status nahi mila: ' . ($res->json('error.message') ?? 'HTTP ' . $res->status()));
        }

        $status = $res->json('items.0.status.uploadStatus');
        if ($res->json('items') !== [] && ! in_array($status, ['rejected', 'failed', 'deleted'], true)) {
            return false;
        }

        $part->cards()->where('yt_status', 'posted')
            ->update(['yt_status' => null, 'yt_video_id' => null, 'yt_posted_at' => null, 'yt_error' => null]);
        $part->unsetRelation('cards');

        return true;
    }

    /**
     * Saptahik video ke liye voice-over + har frame ka duration / start time tayyar karo.
     * Intro aur Special alag, phir 3-3 rashi, phir outro (max 7 TTS calls, outro cache se — quota safe).
     *
     * @param  array<int, string>  $texts
     * @return array{durations: array<int, float>, starts: array<int, float>, total: float, voices: array<int, array{path: string, first: int, seconds: float}>, with_voice: bool}
     */
    public function buildWeekVoicePlan(array $texts, string $lang = 'gujarati', string $audioMode = 'voice_music', ?int $userId = null): array
    {
        $n = count($texts);
        $kindOf = fn (int $i) => $i === 0 ? 'intro' : ($i === $n - 1 ? 'end' : 'rashi');
        $durs = [];
        for ($i = 0; $i < $n; $i++) {
            $durs[$i] = self::WEEK_BASE[$kindOf($i)];
        }

        $voices = [];
        $voiceError = null;
        $disk = Storage::disk('public');
        $uid = $userId ?? $this->settingsUserId;

        if ($audioMode !== 'music') {
            \App\Support\GeminiClient::withUser($uid, function () use (&$voices, &$durs, &$voiceError, $n, $texts, $lang) {
                $tts = new GeminiTtsService();
                if (! $tts->isConfigured()) {
                    $voiceError = $tts->provider() === 'edge'
                        ? 'Edge Neural TTS ready nahi hai (' . app(\App\Services\EdgeTtsService::class)->unavailableReason() . ').'
                        : 'AI Voice configured nahi hai (Settings me TTS provider ya API Key check karo).';
                    return;
                }

                $groups = $this->weekVoiceGroups($n);
                $newDurs = $durs;

                try {
                    foreach ($groups as $g) {
                        $gTexts = array_map(fn ($i) => trim((string) ($texts[$i] ?? '')), $g);
                        $res = $this->speakWeekTexts($tts, $gTexts, $lang);
                        $wavSec = (float) $res['seconds'];
                        $total = $wavSec + 1.0;

                        if (count($g) === 1) {
                            $idx = $g[0];
                            $min = $idx === 0 ? 10.5 : ($idx === $n - 1 ? self::WEEK_BASE['end'] : 11.0);
                            $newDurs[$idx] = max($min, round($total, 2));
                        } else {
                            $splits = $this->splitWeekGroupByPause(Storage::disk('public')->path($res['path']), $gTexts, $wavSec);
                            foreach ($g as $k => $idx) {
                                $segLen = ($k + 1 < count($g) ? $splits[$k + 1] : $total) - ($k === 0 ? 0.0 : $splits[$k]);
                                $newDurs[$idx] = max(12.0, round($segLen, 2));
                            }
                        }

                        $voices[] = [
                            'path'    => $res['path'],
                            'first'   => $g[0],
                            'seconds' => round($wavSec, 3),
                        ];
                    }
                    $durs = $newDurs;
                } catch (\Throwable $e) {
                    $voiceError = $e->getMessage();
                    Log::warning('Weekly video voice fail — sirf music', ['error' => $voiceError]);
                    $voices = [];
                }
            });
        }

        $starts = [];
        $t = 0.0;
        foreach ($durs as $i => $d) {
            $starts[$i] = round($t, 3);
            $t += $d;
        }

        return [
            'durations'   => array_values($durs),
            'starts'      => array_values($starts),
            'total'       => round($t, 3),
            'voices'      => $voices,
            'with_voice'  => $voices !== [],
            'voice_error' => $voiceError,
        ];
    }

    /** @return list<list<int>> [0] (Intro), [1] (Special, agar 15 frames), baaki 3-3 rashi, phir outro — har tukda ek TTS call */
    protected function weekVoiceGroups(int $n): array
    {
        $middle = range(1, $n - 2);
        $groups = [[0]];
        if (count($middle) % 3 === 1) {
            $groups[] = [array_shift($middle)];
        }
        foreach (array_chunk($middle, 3) as $g) {
            $groups[] = $g;
        }
        $groups[] = [$n - 1]; // outro (like/share) — text hamesha wahi, isliye voice cache se aati hai

        return $groups;
    }

    /** @param  list<string>  $texts  ek tukde ke (trim kiye hue) */
    protected function speakWeekTexts(GeminiTtsService $tts, array $texts, string $lang): array
    {
        return $tts->speak(implode("\n\n", $texts), $this->voiceOverride ?: ($this->setting('tts_voice') ?: null), 'rashifal', $lang);
    }

    /**
     * Lambi video ki awaaz ka sirf ek tukda bana kar cache me rakho (buildWeekVoicePlan baad me wahi uthata hai) —
     * browser tukde saath-saath mangwa sakta hai aur fail hua tukda akela dobara.
     *
     * @return array{groups: int, parallel: int}
     */
    public function prepareWeekVoiceGroup(array $texts, int $group, string $lang, ?int $userId = null): array
    {
        $groups = $this->weekVoiceGroups(count($texts));
        $tts = app(GeminiTtsService::class);

        return \App\Support\GeminiClient::withUser($userId ?? $this->settingsUserId, function () use ($tts, $groups, $group, $texts, $lang) {
            $this->speakWeekTexts($tts, array_map(fn ($i) => trim((string) $texts[$i]), $groups[$group] ?? throw new \RuntimeException('Awaaz ka tukda galat hai.')), $lang);

            return ['groups' => count($groups), 'parallel' => $tts->provider() === 'edge' ? 2 : 1];
        });
    }

    /**
     * 🎬 Long Rashifal: ek section (kai beat) = ek TTS call; beat ke beech ke pause se har beat ka samay.
     * Aakhri beat ke baad 0.9 sec saans. Awaaz cache hoti hai — dobara banane par quota nahi lagta.
     *
     * @param  list<string>  $beats
     * engine = 'gemini' | 'edge' | 'free'. Page poore video me ek hi rakhta hai: Gemini beech me ruke to $edgeOnly se sab dobara.
     *
     * @return array{path: string, seconds: float, duration: float, beats: list<float>, engine: string}  beats = har beat ka shuru (section ke andar)
     */
    public function longSectionVoice(array $beats, string $lang, ?int $userId = null, bool $edgeOnly = false): array
    {
        return \App\Support\GeminiClient::withUser($userId ?? $this->settingsUserId, function () use ($beats, $lang, $edgeOnly) {
            $tts = app(GeminiTtsService::class)->edgeOnly($edgeOnly);
            $res = $this->speakWeekTexts($tts, $beats, $lang);
            $sec = (float) $res['seconds'];
            // Awaaz video me 0.25 sec baad shuru hoti hai (muxWeekAudio)
            $starts = array_map(fn ($s) => $s > 0 ? round($s + 0.25, 2) : 0.0,
                $this->splitWeekGroupByPause(Storage::disk('public')->path($res['path']), $beats, $sec, 2.0));   // hook ke beat chhote (4–6 sec) hote hain

            return ['path' => $res['path'], 'seconds' => round($sec, 3), 'duration' => round($sec + 1.15, 2), 'beats' => $starts, 'engine' => $tts->engineOf($res['path'])];
        });
    }

    /** Group WAV ke andar 3 rashiyon ke beech ke pause (silencedetect) par split points dhoondho. */
    protected function splitWeekGroupByPause(string $wavAbs, array $texts, float $wavSec, float $minGap = 5.0): array
    {
        $weights = array_map(fn ($t) => max(1, mb_strlen($t)) + 6, $texts);
        $sum = array_sum($weights);
        $splits = [0.0];
        $acc = 0;

        $silences = [];
        try {
            $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
            $res = Process::timeout(60)->run([$ffmpeg, '-hide_banner', '-i', $wavAbs, '-af', 'silencedetect=noise=-35dB:d=0.18', '-f', 'null', '-']);
            $log = $res->errorOutput() . $res->output();
            preg_match_all('/silence_start: ([\d.]+)/', $log, $s);
            preg_match_all('/silence_end: ([\d.]+)/', $log, $e);
            foreach ($s[1] as $i => $st) {
                if (isset($e[1][$i])) {
                    $silences[] = ((float) $st + (float) $e[1][$i]) / 2;
                }
            }
        } catch (\Throwable) {
        }

        $n = count($texts);
        for ($i = 1; $i < $n; $i++) {
            $acc += $weights[$i - 1];
            $guess = $wavSec * $acc / $sum;
            $best = $guess;
            $bestDist = 2.6;
            foreach ($silences as $mid) {
                $d = abs($mid - $guess);
                if ($d < $bestDist && $mid > ($splits[$i - 1] + $minGap)) {
                    $bestDist = $d;
                    $best = $mid;
                }
            }
            $splits[] = round($best, 2);
        }

        return $splits;
    }

    /**
     * Single 16:9 MP4 video + voice WAVs + subtle transition SFX (+ optional yt_music with ducking) → final MP4.
     * `-c:v copy` use hota hai isliye kuch seconds me complete!
     *
     * @param  array<int, array{path: string, first: int}>  $voices
     * @param  array<int, float>  $starts
     * @param  array<int, float>  $sfxTimes
     */
    public function muxWeekAudio(
        string $videoAbs,
        string $outAbs,
        float $total,
        array $voices,
        array $starts,
        ?string $music,
        bool $withVoice,
        array $sfxTimes = [],
        bool $withSfx = true
    ): void {
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        $disk = Storage::disk('public');
        $cmd = [$ffmpeg, '-y', '-i', $videoAbs];
        $filters = [];
        $voiceMix = [];
        $fxMix = [];
        $idx = 1;
        $fmt = 'aresample=44100,aformat=sample_rates=44100:channel_layouts=stereo';

        foreach ($voices as $k => $v) {
            // Path browser se wapas aata hai — sirf apni TTS file (tts/*.wav), koi aur file nahi
            $wavRel = is_string($v['path'] ?? null) ? $v['path'] : '';
            $first = (int) ($v['first'] ?? 0);
            if (! preg_match('~\Atts/[A-Za-z0-9_-]+\.wav\z~', $wavRel) || ! $disk->exists($wavRel)) {
                throw new \RuntimeException('Voice-over audio file disk par nahi mili — dobara voice generate karke save karo.');
            }
            $wavAbs = $disk->path($wavRel);
            $cmd[] = '-i';
            $cmd[] = $wavAbs;
            $ms = (int) round(($starts[$first] ?? 0.0) * 1000) + 250;
            $filters[] = "[{$idx}:a]{$fmt},adelay={$ms}|{$ms}[v{$k}]";
            $voiceMix[] = "[v{$k}]";
            $idx++;
        }

        if ($withVoice && $voiceMix === []) {
            throw new \RuntimeException('Voice-over audio files disk par nahi mili — dobara voice generate karke save karo.');
        }

        if ($withSfx) {
            $ding = public_path('audio/sfx/ding.wav');
            if (is_file($ding)) {
                $cmd[] = '-i';
                $cmd[] = $ding;
                $filters[] = "[{$idx}:a]{$fmt},volume=0.45,adelay=150|150[ding0]";
                $fxMix[] = '[ding0]';
                $idx++;
            }
            foreach (array_values($sfxTimes) as $k => $tSec) {
                $ms = max(0, (int) round(((float) $tSec - 0.15) * 1000));
                $filters[] = "anoisesrc=d=0.45:c=white:a=0.35,bandpass=f=1300:width_type=o:w=2.0,afade=t=in:st=0:d=0.22,afade=t=out:st=0.22:d=0.23,volume=0.55,{$fmt},adelay={$ms}|{$ms}[sw{$k}]";
                $fxMix[] = "[sw{$k}]";
            }
        }

        $tot = $this->fnum(max(1.0, $total));
        $silence = "anullsrc=channel_layout=stereo:sample_rate=44100,atrim=duration={$tot}";
        $filters[] = "{$silence}[base]";
        $finalMix = ['[base]', ...$fxMix];

        if ($music && is_file($music)) {
            $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $music]);
            $vol = $withVoice ? '0.18' : '0.85';
            $filters[] = "[{$idx}:a]{$fmt},volume={$vol},atrim=duration={$tot}[mus0]";
            $idx++;

            if ($voiceMix) {
                $filters[] = "{$silence}[vbase]";
                $filters[] = '[vbase]' . implode('', $voiceMix) . 'amix=inputs=' . (count($voiceMix) + 1) . ':duration=longest:normalize=0,asplit=2[vox][voxsc]';
                $filters[] = '[mus0][voxsc]sidechaincompress=threshold=0.02:ratio=8:attack=20:release=400[mus]';
                $finalMix[] = '[vox]';
                $finalMix[] = '[mus]';
            } else {
                $finalMix[] = '[mus0]';
            }
        } else {
            $finalMix = array_merge($finalMix, $voiceMix);
        }

        $filters[] = implode('', $finalMix) . 'amix=inputs=' . count($finalMix) . ":duration=longest:normalize=0,apad,atrim=duration={$tot},alimiter=limit=0.95[a]";

        $res = Process::timeout(600)->run(array_merge($cmd, [
            '-filter_complex', implode(';', $filters),
            '-map', '0:v', '-map', '[a]', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '160k', '-ar', '44100', '-ac', '2',
            '-t', $tot, '-movflags', '+faststart', $outAbs,
        ]));

        if (! $res->successful() || ! is_file($outAbs) || filesize($outAbs) < 10000) {
            throw new \RuntimeException('Video me awaaz nahi jud paayi. ' . $this->ffTail($res->errorOutput()));
        }
    }

    /**
     * Frames (1920×1080) → 720p video. Agar browser ne pehle hi poora single MP4 bana kar save kar diya hai
     * (prebuilt: true) to turant wahi return karta hai — bina 5 minute wait kiye.
     * Return: ['mp4' => rel path, 'durations' => [sec, …]] (durations chapters ke liye json me bhi).
     */
    public function mp4ForWeekVideo(Part $part, bool $forceRebuild = false): array
    {
        // Ek video ek waqt me ek hi jagah bane ("▶ Video dekho" + "⬆ Upload" / cron ek saath dabe to)
        $lock = \Illuminate\Support\Facades\Cache::lock('yt-week-build-' . $part->id, 1800);
        if (! $lock->get()) {
            throw new \App\Exceptions\CardBusyException('Ye video abhi kahin aur ban raha hai (preview / upload / auto-post) — 5-10 minute baad dobara try karo.');
        }

        try {
            return $this->buildWeekVideo($part, $forceRebuild);
        } finally {
            $lock->release();
        }
    }

    protected function buildWeekVideo(Part $part, bool $forceRebuild = false): array
    {
        $disk = Storage::disk('public');
        $mp4 = 'yt/week-' . $part->id . '.mp4';
        $metaFile = 'yt/week-' . $part->id . '.json';

        if ($disk->exists($mp4) && $disk->exists($metaFile)) {
            $meta = json_decode((string) $disk->get($metaFile), true) ?: [];
            if ($forceRebuild && ($meta['source'] ?? '') === 'browser') {
                throw new \RuntimeException('Ye animated video browser me bana hai — server ise sirf still photos se bana sakta hai. Rashifal page se dobara banao.');
            }
            if (! $forceRebuild && ! empty($meta['prebuilt']) && ! empty($meta['durations'])) {
                return ['mp4' => $mp4, 'durations' => $meta['durations']];
            }
        }

        $story = $part->story;
        $this->withAudioMode($story?->tts_mode);
        $this->withVoice($story?->tts_voice);

        $cards = $part->cards->sortBy('sort_order')->values();
        $n = $cards->count();
        if ($n < 3) {
            throw new \RuntimeException('Video ke liye frames kam hain.');
        }

        $disk->makeDirectory('yt');
        $tmpDir = 'yt/week-' . $part->id . '-tmp-' . Str::lower(Str::random(8));
        $disk->makeDirectory($tmpDir);
        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');

        $texts = $cards->map(fn ($c) => (string) $c->text)->all();
        $plan = $this->buildWeekVoicePlan($texts, $story?->language ?: 'gujarati', $this->ttsMode(), $this->settingsUserId ?? $story?->user_id);
        $durs = $plan['durations'];
        $starts = $plan['starts'];
        $total = $plan['total'];
        $voices = $plan['voices'];
        $withVoice = $plan['with_voice'];

        // Haath se dobara banate waqt awaaz fail ho to purana (awaaz wala) video mat badlo
        if ($forceRebuild && ! $withVoice && $this->ttsMode() !== 'music') {
            throw new \RuntimeException('AI Voice tayyar nahi hui' . ($plan['voice_error'] ? ': ' . $plan['voice_error'] : '') . ' — purana video waisa hi rakha hai.');
        }

        $vencStill = [
            '-c:v', 'libx264', '-preset', 'ultrafast', '-tune', 'stillimage', '-threads', '1',
            '-profile:v', 'high', '-level', '4.0', '-pix_fmt', 'yuv420p', '-r', '25',
            '-g', '250', '-keyint_min', '25', '-an',
        ];
        $vencAnim = [
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-threads', '2',
            '-profile:v', 'high', '-level', '4.0', '-pix_fmt', 'yuv420p', '-r', '25',
            '-g', '50', '-keyint_min', '25', '-an',
        ];

        try {
            $list = [];
            $lastErr = '';
            foreach ([[1280, 720], [854, 480]] as [$w, $h]) {
                $list = [];
                foreach ($cards as $i => $card) {
                    $animRel = \App\Support\PrebuiltReel::path($card);
                    $anim = $animRel ? $disk->path($animRel) : null;
                    if (! $anim && (! $card->image_path || ! $disk->exists($card->image_path))) {
                        throw new \RuntimeException('Frame ' . ($i + 1) . ' ki image nahi mili.');
                    }
                    $clip = $disk->path("{$tmpDir}/c{$i}.mp4");
                    $dur  = $this->fnum($durs[$i]);
                    try {
                        $cmdClip = $anim
                            ? [
                                $ffmpeg, '-y', '-stream_loop', '-1', '-i', $anim,
                                '-t', $dur, '-vf', "scale={$w}:{$h}:flags=lanczos,setsar=1,fps=25,format=yuv420p", ...$vencAnim, $clip,
                            ]
                            : [
                                $ffmpeg, '-y', '-loop', '1', '-framerate', '25', '-t', $dur, '-i', $disk->path($card->image_path),
                                '-vf', "scale={$w}:{$h}:flags=lanczos,setsar=1,format=yuv420p", '-t', $dur, ...$vencStill, $clip,
                            ];
                        $res = Process::timeout(300)->run($cmdClip);
                    } catch (\Throwable $e) {
                        $res = null;
                        $lastErr = $e->getMessage();
                    }
                    if (! $res || ! $res->successful() || ! is_file($clip)) {
                        $lastErr = $res ? ($res->errorOutput() ?: $res->output()) : $lastErr;
                        $list = [];
                        break;
                    }
                    $list[] = "file '" . str_replace("'", "'\\''", str_replace('\\', '/', $clip)) . "'";
                }
                if ($list) {
                    break;
                }
                Log::warning('Weekly video clip fail, lower-res retry', ['part' => $part->id, 'res' => "{$w}x{$h}", 'err' => Str::limit($lastErr, 300)]);
            }
            if (! $list) {
                throw new \RuntimeException('Video nahi ban paaya (ffmpeg). ' . $this->ffTail($lastErr));
            }

            $listFile = $disk->path("{$tmpDir}/list.txt");
            file_put_contents($listFile, implode("\n", $list) . "\n");
            $joined = $disk->path("{$tmpDir}/joined.mp4");
            $res = Process::timeout(300)->run([$ffmpeg, '-y', '-f', 'concat', '-safe', '0', '-i', $listFile, '-c', 'copy', $joined]);
            if (! $res->successful() || ! is_file($joined)) {
                throw new \RuntimeException('Video ke clips jud nahi paaye. ' . $this->ffTail($res->errorOutput()));
            }

            $uid = $this->settingsUserId ?? $story?->user_id;
            $music = ReelMusic::path($uid, 'yt_music');
            $withSfx = (string) Setting::getFor($uid, 'quiz_sfx_enabled', '1') !== '0';
            $out = $disk->path("{$tmpDir}/final.mp4");
            $this->muxWeekAudio($joined, $out, $total, $voices, $starts, $music, $withVoice, array_slice($starts, 1), $withSfx);

            $disk->delete($mp4);
            if (! @rename($out, $disk->path($mp4))) {
                throw new \RuntimeException('Bana hua video save nahi hua (file rename).');
            }
        } finally {
            $disk->deleteDirectory($tmpDir);
        }

        $disk->put($metaFile, json_encode(['durations' => $durs, 'voice' => $withVoice, 'prebuilt' => true]));

        return ['mp4' => $mp4, 'durations' => $durs];
    }

    /** "0:00 Shuruaat\n0:12 Mesh …" — YouTube chapters (pehla 0:00, har ek 10s+, kam se kam 3). */
    public function weekChapters(Part $part, array $durations): string
    {
        $meta = json_decode((string) $part->body, true) ?: [];
        $labels = $meta['chapters'] ?? [];
        $rows = [];
        $t = 0.0;
        foreach ($durations as $i => $d) {
            $label = $labels[$i] ?? null;
            if (filled($label) && $d >= 10) {
                $s = (int) floor($t);
                $stamp = $s >= 3600
                    ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60)
                    : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
                $rows[] = ($rows ? $stamp : '0:00') . ' ' . $label;
            }
            $t += $d;
        }
        if (count($rows) < 3) {
            return '';
        }

        return trim(($meta['head'] ?? '') . "\n" . implode("\n", $rows));
    }

    /** Lamba video upload: bina #Shorts, chapters description me, phir custom thumbnail. */
    public function postWeekVideo(Part $part): string
    {
        $part->loadMissing(['story', 'cards' => fn ($q) => $q->orderBy('sort_order')]);
        $cards = $part->cards->sortBy('sort_order')->values();
        $first = $cards->first();
        if (! $first) {
            throw new \RuntimeException('Is video me koi frame nahi hai.');
        }

        $this->forUser($part->story?->user_id);
        if (! $this->isConfigured()) {
            throw new \RuntimeException('YouTube configured nahi. Pehle channel connect karo.');
        }

        @set_time_limit(1800);
        // Token pehle hi check — expire/revoke ho to minute bhar video banane (aur Gemini voice quota
        // kharch karne) ke baad upload par fail hone se pehle yahin ruk jao
        $this->accessToken();

        // Preview / doosra upload abhi bana raha ho to card ko 'failed' kiye bina ruk jao
        $lock = \Illuminate\Support\Facades\Cache::lock('yt-week-build-' . $part->id, 1800);
        if (! $lock->get()) {
            throw new \App\Exceptions\CardBusyException('Ye video abhi kahin aur ban raha hai (preview / upload) — 5-10 minute baad dobara try karo.');
        }

        try {
            $first->claimFor('yt');
        } catch (\Throwable $e) {
            $lock->release();
            throw $e;
        }

        try {
            $built = $this->buildWeekVideo($part);
            $this->assertLengthAllowed((float) array_sum($built['durations']));
            $caption = trim((string) $first->yt_caption);
            $chapters = $this->weekChapters($part, $built['durations']);
            $description = str_contains($caption, '[CHAPTERS]')
                ? str_replace('[CHAPTERS]', $chapters, $caption)
                : $caption . ($chapters !== '' ? "\n\n" . $chapters : '');
            // Lamba video: #shorts nahi, apne viral tags
            $description = TrendingTags::add(preg_replace("/\n{3,}/", "\n\n", $description), 'youtube_long', $part->story);

            $id = $this->uploadShort(
                Storage::disk('public')->path($built['mp4']),
                $this->buildTitle($first, $part),
                $description,
                (string) $this->setting('yt_privacy', 'public'),
                '22', // People & Blogs
                $part->story?->language,
            );

            foreach ($cards as $card) {
                $this->markCardPosted($card, $id);
            }

            // Thumbnail na lage (channel verified nahi / limit) to bhi video upload ho chuka — sirf log
            if ($part->image_path && Storage::disk('public')->exists($part->image_path)) {
                try {
                    $this->setThumbnail($id, Storage::disk('public')->path($part->image_path));
                } catch (\Throwable $e) {
                    Log::warning('YT thumbnail set nahi hua', ['video' => $id, 'error' => $e->getMessage()]);
                }
            }

            return $id;
        } catch (\Throwable $e) {
            Log::error('YT weekly video post failed', ['part' => $part->id, 'error' => $e->getMessage()]);
            $this->markCardFailed($first, $e->getMessage());
            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * Short ka cover = pehla (intro / title) card. Bina iske YouTube beech ka koi frame cover bana
     * deta hai (jaise "#3 મેષ" wala card) — title wala intro dikhe to click zyada aate hain.
     * Upload ho chuka hai, isliye fail hone par (channel verified nahi / Shorts par API ignore) sirf log.
     */
    protected function trySetCover(string $videoId, PartCard $coverCard): void
    {
        if (! $coverCard->image_path || ! Storage::disk('public')->exists($coverCard->image_path)) {
            return;
        }

        try {
            // Thumbnail sirf JPG/PNG leta hai — card webp ho sakta hai
            $jpeg = app(InstagramService::class)->jpegPathFor($coverCard);
            $this->setThumbnail($videoId, Storage::disk('public')->path($jpeg));
        } catch (\Throwable $e) {
            Log::warning('YT Short cover set nahi hua', ['video' => $videoId, 'error' => $e->getMessage()]);
        }
    }

    /** Custom thumbnail (JPG/PNG, 2MB tak). Channel phone-verified hona chahiye. */
    public function setThumbnail(string $videoId, string $absImagePath): void
    {
        $ext  = strtolower(pathinfo($absImagePath, PATHINFO_EXTENSION));
        $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
        $res = Http::withToken($this->accessToken())
            ->timeout(120)
            ->withBody(file_get_contents($absImagePath), $mime)
            ->post('https://www.googleapis.com/upload/youtube/v3/thumbnails/set?uploadType=media&videoId=' . urlencode($videoId));

        if (! $res->successful()) {
            throw new \RuntimeException($res->json('error.message') ?? ('HTTP ' . $res->status()));
        }
    }

    /** Channel ki roz ki upload limit ya API quota poora — video ki galti nahi, baad me wahi video chala jayega. */
    public static function isDailyLimit(string $error): bool
    {
        return (bool) preg_match(
            '/exceeded the number of videos|uploadLimitExceeded|quotaExceeded|exceeded your quota|dailyLimitExceeded/i',
            $error
        );
    }

    protected function markCardPosted(PartCard $card, string $videoId): void
    {
        $card->update([
            'yt_status'    => 'posted',
            'yt_video_id'  => $videoId,
            'yt_posted_at' => now(),
            'yt_error'     => null,
        ]);
    }

    protected function markCardFailed(PartCard $card, string $error): void
    {
        $card->update([
            'yt_status' => 'failed',
            'yt_error'  => Str::limit($error, 480),
        ]);
    }
}
