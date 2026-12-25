<?php

namespace App\Services;

use App\Models\PartCard;
use App\Models\Setting;
use App\Support\TrendingTags;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Instagram par card ko IMAGE (post) ya REEL (video) ki tarah upload karta hai.
 *
 * Image/video ko ek TEMPORARY public host (0x0.st / tmpfiles.org / litterbox)
 * par upload karke uska URL Instagram ko diya jaata hai — isliye koi tunnel
 * (ngrok/cloudflared) ki zaroorat NAHI.
 *
 * Settings (Settings > Instagram):
 *  - ig_user_id      : (sirf purane EAA token ke liye) numeric account id
 *  - ig_access_token : access token (IGAA... ya EAA...)
 */
class InstagramService
{
    /**
     * Kis user ki IG settings use karni hain. null = abhi ka logged-in user
     * (request context). Har user ka apna alag Instagram account hota hai.
     */
    protected ?int $settingsUserId = null;

    /**
     * Is service instance ko ek particular user ki settings par set karo.
     */
    public function forUser(?int $userId): static
    {
        $this->settingsUserId = $userId;

        return $this;
    }

    /**
     * Setting fetch — agar user set hai to uski, warna current logged-in user ki.
     */
    protected function setting(string $key, mixed $default = null): mixed
    {
        return $this->settingsUserId !== null
            ? Setting::getFor($this->settingsUserId, $key, $default)
            : Setting::get($key, $default);
    }

    public function userId(): ?string
    {
        return $this->setting('ig_user_id');
    }

    public function token(): ?string
    {
        return $this->setting('ig_access_token');
    }

    /**
     * Instagram Login API (IGAA token) hai ya purana Facebook Graph API (EAA).
     */
    public function isIgLogin(): bool
    {
        return str_starts_with((string) $this->token(), 'IG');
    }

    public function apiBase(): string
    {
        $host = $this->isIgLogin() ? 'https://graph.instagram.com' : 'https://graph.facebook.com';

        return $host . '/v21.0';
    }

    /**
     * API endpoint ka node: Instagram Login → "me", warna numeric id.
     */
    public function nodeId(): string
    {
        return $this->isIgLogin() ? 'me' : (string) $this->userId();
    }

    public function isConfigured(): bool
    {
        if (! $this->token()) {
            return false;
        }

        return $this->isIgLogin() || (bool) $this->userId();
    }

    /**
     * Instagram content-publishing rate limit (rolling 24-ghante).
     *  - used  = pichhle 24h me kitne post publish hue
     *  - total = account ka cap (aksar 50, kabhi 100)
     * Ye GET quota consume NAHI karta (sirf read).
     *
     * @return array{ok:bool, used:int, total:int, error?:string}
     */
    public function publishingLimit(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'used' => 0, 'total' => 50, 'error' => 'Instagram connected nahi.'];
        }

        try {
            $res = Http::timeout(15)->get(
                $this->apiBase() . '/' . $this->nodeId() . '/content_publishing_limit',
                ['fields' => 'quota_usage,config', 'access_token' => $this->token()],
            );

            $data = $res->json();

            if ($res->failed() || isset($data['error'])) {
                $err = $data['error']['message'] ?? 'Limit fetch fail.';
                Log::warning('IG publishing-limit fail', ['error' => $err]);

                return ['ok' => false, 'used' => 0, 'total' => 50, 'error' => $err];
            }

            $row   = $data['data'][0] ?? [];
            $used  = (int) ($row['quota_usage'] ?? 0);
            $total = (int) ($row['config']['quota_total'] ?? 50);

            return ['ok' => true, 'used' => $used, 'total' => $total > 0 ? $total : 50];
        } catch (\Throwable $e) {
            Log::warning('IG publishing-limit error', ['error' => $e->getMessage()]);

            return ['ok' => false, 'used' => 0, 'total' => 50, 'error' => $e->getMessage()];
        }
    }

    /**
     * Connection test — account ka username laao.
     *
     * @return array{ok:bool, message:string}
     */
    public function testConnection(): array
    {
        if (! $this->token()) {
            return ['ok' => false, 'message' => 'Access token missing.'];
        }

        $res = Http::get($this->apiBase() . '/' . $this->nodeId(), [
            'fields'       => 'username',
            'access_token' => $this->token(),
        ]);

        if ($res->successful() && $res->json('username')) {
            return ['ok' => true, 'message' => 'Connected as @' . $res->json('username')];
        }

        return ['ok' => false, 'message' => $res->json('error.message') ?? 'Connection failed.'];
    }

    /**
     * Check Token validity and estimate remaining days.
     *
     * @return array{status: 'active'|'expiring_soon'|'expired'|'missing', days_left: ?int, message: string, username: ?string}
     */
    public function checkTokenHealth(): array
    {
        $token = $this->token();
        if (! $token) {
            return [
                'status'    => 'missing',
                'days_left' => null,
                'message'   => 'Instagram not connected',
                'username'  => null,
            ];
        }

        try {
            $res = Http::get($this->apiBase() . '/' . $this->nodeId(), [
                'fields'       => 'username',
                'access_token' => $token,
            ]);

            if (! $res->successful()) {
                return [
                    'status'    => 'expired',
                    'days_left' => 0,
                    'message'   => $res->json('error.message') ?? 'Token expired or invalid',
                    'username'  => null,
                ];
            }

            $username = $res->json('username');

            $debugRes = Http::get('https://graph.facebook.com/debug_token', [
                'input_token'  => $token,
                'access_token' => $token,
            ]);

            $expiresAt = $debugRes->json('data.expires_at');
            $daysLeft  = null;

            if ($expiresAt && is_numeric($expiresAt) && $expiresAt > 0) {
                $daysLeft = max(0, (int) round(($expiresAt - time()) / 86400));
                $status   = $daysLeft <= 7 ? 'expiring_soon' : 'active';
            } else {
                $status = 'active';
            }

            return [
                'status'    => $status,
                'days_left' => $daysLeft,
                'message'   => 'Connected as @' . $username,
                'username'  => $username,
            ];
        } catch (\Throwable $e) {
            return [
                'status'    => 'expired',
                'days_left' => 0,
                'message'   => $e->getMessage(),
                'username'  => null,
            ];
        }
    }

    /* ===================================================================
     |  IMAGE POST
     * =================================================================== */

    /**
     * Card ko ek normal Instagram IMAGE post ki tarah publish karo.
     */
    public function postCard(PartCard $card, ?string $caption = null): string
    {
        // Card apne story-owner ke Instagram account par jaata hai
        $this->forUser($card->part?->story?->user_id);

        if (! $this->isConfigured()) {
            throw new \RuntimeException('Instagram is not configured. Fill the settings first.');
        }

        // Koi aur (button/cron) isi card ko abhi post kar raha ho to yahin ruk jao
        $card->claimFor('ig');

        try {
            $caption ??= $this->buildCaption($card);
            $caption = TrendingTags::add($caption, 'instagram', $card->part?->story); // IG ke apne viral tags

            // Instagram sirf JPEG leta hai → JPEG banao → public URL do
            // (pehle apna hosting URL, warna temp host).
            $jpeg = $this->jpegPathFor($card);
            $imageUrl = $this->publicMediaUrl($jpeg)
                ?? $this->uploadToTempHost(Storage::disk('public')->path($jpeg));

            if (! $imageUrl) {
                throw new \RuntimeException('Could not upload image to a public host.');
            }

            $params = [
                'image_url'    => $imageUrl,
                'caption'      => $caption,
                'access_token' => $this->token(),
            ];

            if ($collab = $this->setting('ig_collaborators')) {
                $usernames = array_values(array_filter(array_map('trim', explode(',', $collab))));
                if (! empty($usernames)) {
                    $params['collaborators'] = json_encode($usernames);
                }
            }

            $create = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media', $params);

            if (! $create->successful() || ! $create->json('id')) {
                Log::error('IG image container create failed', ['card' => $card->id, 'image_url' => $imageUrl, 'body' => $create->json()]);
                throw new \RuntimeException($create->json('error.message') ?? 'Media container create failed.');
            }

            $mediaId = $this->publishContainer($create->json('id'));
            $this->markPosted($card, $mediaId);

            // NOTE: upload ke baad media files JAAN-BUJHKAR delete NAHI karte —
            // same card doosre platform (YouTube/Instagram) par bhi post ho sake.

            return $mediaId;
        } catch (\Throwable $e) {
            Log::error('IG image post failed', ['card' => $card->id, 'error' => $e->getMessage()]);
            $this->markFailed($card, $e->getMessage());
            throw $e;
        }
    }

    /**
     * Multi-slide Saveable Dharma Carousel (2-10 JPEG slides) ko Instagram CAROUSEL post ke roop me publish karo.
     *
     * @param  list<string>  $slidePaths  Storage::disk('public') relative paths
     */
    public function postCarousel(PartCard $card, array $slidePaths, ?string $caption = null): string
    {
        $this->forUser($card->part?->story?->user_id);

        if (! $this->isConfigured()) {
            throw new \RuntimeException('Instagram is not configured. Fill the settings first.');
        }
        if (count($slidePaths) < 2 || count($slidePaths) > 10) {
            throw new \InvalidArgumentException('Instagram Carousel ke liye 2 se 10 slides zaroori hain.');
        }

        $card->claimFor('ig');

        try {
            $caption ??= $this->buildCaption($card);
            $caption = TrendingTags::add($caption, 'instagram', $card->part?->story); // IG ke apne viral tags
            $disk = Storage::disk('public');
            $childIds = [];

            foreach ($slidePaths as $relPath) {
                if (! $disk->exists($relPath)) {
                    throw new \RuntimeException("Carousel slide file nahi mili: {$relPath}");
                }
                $jpeg = $this->ensureCoverJpeg($relPath);
                $url = $this->publicMediaUrl($jpeg) ?? $this->uploadToTempHost($disk->path($jpeg));
                if (! $url) {
                    throw new \RuntimeException('Could not upload carousel slide to public host.');
                }

                $child = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media', [
                    'image_url'        => $url,
                    'is_carousel_item' => 'true',
                    'access_token'     => $this->token(),
                ]);
                if (! $child->successful() || ! $child->json('id')) {
                    throw new \RuntimeException($child->json('error.message') ?? 'Carousel slide container create failed.');
                }
                $childIds[] = $child->json('id');
            }

            $params = [
                'media_type'   => 'CAROUSEL',
                'children'     => implode(',', $childIds),
                'caption'      => $caption,
                'access_token' => $this->token(),
            ];
            if ($collab = $this->setting('ig_collaborators')) {
                $usernames = array_values(array_filter(array_map('trim', explode(',', $collab))));
                if (! empty($usernames)) {
                    $params['collaborators'] = json_encode($usernames);
                }
            }

            $parent = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media', $params);
            if (! $parent->successful() || ! $parent->json('id')) {
                throw new \RuntimeException($parent->json('error.message') ?? 'Carousel parent container create failed.');
            }

            $parentId = (string) $parent->json('id');
            $this->waitUntilFinished($parentId);
            $mediaId = $this->publishContainer($parentId);
            $this->markPosted($card, $mediaId);

            return $mediaId;
        } catch (\Throwable $e) {
            Log::error('IG carousel post failed', ['card' => $card->id, 'error' => $e->getMessage()]);
            $this->markFailed($card, $e->getMessage());
            throw $e;
        }
    }

    /* ===================================================================
     |  REEL (VIDEO) POST
     * =================================================================== */

    /**
     * Card image ko REEL (video) ki tarah publish karo.
     */
    /**
     * Bani-banayi video wala card → Reel aur/ya Story. Button aur schedule (cron) dono yahi use karte hain.
     *
     * @return array{0: bool, 1: string}  [sab theek?, message]
     */
    public function postPrebuilt(PartCard $card, bool $reel, bool $story): array
    {
        if ($reel) {
            $this->postReel($card, (string) $card->ig_caption, story: $story);
        } else {
            $this->postStoryVideo($card);
        }

        $msg = $reel ? 'Reel Instagram par post ho gayi ✅' : '';
        if ($story) {
            $msg .= ($msg ? ' · ' : '') . ($this->lastStoryId
                ? ($reel ? 'Story bhi lag gayi ✅' : 'Story lag gayi ✅')
                : 'Story nahi lagi ⚠ (log dekhiye)');
        }

        return [$this->lastStoryId !== null || ! $story, $msg];
    }

    /** Pichhli postReel/postStoryVideo me bani Story ka media id (null = story nahi gayi). */
    public ?string $lastStoryId = null;

    /**
     * @param  bool|null  $story  true/false = Story zaroor / bilkul nahi; null = ig_also_story setting
     */
    public function postReel(PartCard $card, ?string $caption = null, ?bool $story = null): string
    {
        $this->lastStoryId = null;
        // Card apne story-owner ke Instagram account par jaata hai
        $this->forUser($card->part?->story?->user_id);

        if (! $this->isConfigured()) {
            throw new \RuntimeException('Instagram is not configured. Fill the settings first.');
        }

        @set_time_limit(300);

        // Koi aur (button/cron) isi card ko abhi post kar raha ho to yahin ruk jao
        $card->claimFor('ig');

        try {
            $caption ??= $this->buildCaption($card);
            $caption = TrendingTags::add($caption, 'instagram', $card->part?->story); // IG ke apne viral tags

            // 1) Card image → MP4 video
            $mp4 = $this->mp4PathFor($card);

            // 2) Video ka public URL (pehle apna hosting URL, warna temp host)
            $videoUrl = $this->publicMediaUrl($mp4)
                ?? $this->uploadToTempHost(Storage::disk('public')->path($mp4));
            if (! $videoUrl) {
                throw new \RuntimeException('Could not upload video to a public host.');
            }

            // Diagnostics: exact video URL log karo (browser me khol kar test kar sakte hain)
            Log::info('IG reel video_url', ['card' => $card->id, 'url' => $videoUrl]);

            // 2b) Story ki AI cover image → reel ka cover (thumbnail)
            $params = [
                'media_type'    => 'REELS',
                'video_url'     => $videoUrl,
                'caption'       => $caption,
                'share_to_feed' => 'true',
                'access_token'  => $this->token(),
            ];

            if ($coverUrl = $this->coverUrlFor($card)) {
                $params['cover_url'] = $coverUrl;
            }

            if ($collab = $this->setting('ig_collaborators')) {
                $usernames = array_values(array_filter(array_map('trim', explode(',', $collab))));
                if (! empty($usernames)) {
                    $params['collaborators'] = json_encode($usernames);
                }
            }

            // 3-4) REELS container banao aur processing hone tak wait karo. Instagram ERROR de to
            //      wo container bekaar hai (kabhi publish nahi hota) — naya banakar ek baar aur,
            //      is baar bina cover ke (kharab cover bhi ERROR deta hai).
            try {
                $containerId = $this->processedReelContainer($params);
            } catch (\RuntimeException $e) {
                if ($e->getCode() !== self::CONTAINER_ERROR) {
                    throw $e;
                }
                Log::warning('IG reel: container ERROR, naye container se dobara', ['card' => $card->id, 'error' => $e->getMessage()]);
                sleep(5);
                unset($params['cover_url']);
                $containerId = $this->processedReelContainer($params);
            }

            // 5) Publish
            $mediaId = $this->publishContainer($containerId, retry: true);
            $this->markPosted($card, $mediaId);

            // 6) Setting ON ho to card ki IMAGE (text card) Instagram Story me bhi
            //    daal do (video nahi). Story fail ho to reel post fir bhi safe.
            //    Bani-banayi video (Varshphal / apni video) ho to Story me wahi VIDEO (≤60 sec).
            if ($story ?? $this->alsoStory()) {
                $this->lastStoryId = \App\Support\PrebuiltReel::is($card)
                    ? $this->postStoryVideo($card, $videoUrl)
                    : $this->postStoryImage($card);
            }

            // NOTE: upload ke baad media files JAAN-BUJHKAR delete NAHI karte —
            // same card doosre platform (YouTube/Instagram) par bhi post ho sake.

            return $mediaId;
        } catch (\Throwable $e) {
            Log::error('IG reel post failed', ['card' => $card->id, 'error' => $e->getMessage()]);
            $this->markFailed($card, $e->getMessage());
            throw $e;
        }
    }

    /** "Reel ke saath Story me bhi daalo" setting ON hai? */
    protected function alsoStory(): bool
    {
        return (string) $this->setting('ig_also_story', '0') === '1';
    }

    /**
     * Ek card ki IMAGE (text card) ko Instagram Story (24h) ki tarah publish karo
     * — reel video nahi, sirf card ki photo. Reel ke saath bonus — fail ho to
     * sirf log (reel post par asar nahi).
     *
     * @return string|null  story media id, ya null agar fail
     */
    public function postStoryImage(PartCard $card): ?string
    {
        try {
            $jpeg = $this->jpegPathFor($card);
            $imageUrl = $this->publicMediaUrl($jpeg)
                ?? $this->uploadToTempHost(Storage::disk('public')->path($jpeg));

            if (! $imageUrl) {
                throw new \RuntimeException('Story image ka public URL nahi bana.');
            }

            $create = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media', [
                'media_type'   => 'STORIES',
                'image_url'    => $imageUrl,
                'access_token' => $this->token(),
            ]);

            if (! $create->successful() || ! $create->json('id')) {
                throw new \RuntimeException($create->json('error.message') ?? 'Story container create fail.');
            }

            // Image container turant ready hota hai — seedha publish
            $storyId = $this->publishContainer($create->json('id'), retry: true);

            Log::info('IG Story (card image) post ho gayi', ['card' => $card->id, 'story_media' => $storyId]);

            return $storyId;
        } catch (\Throwable $e) {
            Log::warning('IG Story post skip (reel safe hai)', ['card' => $card->id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Bani-banayi reel ki VIDEO ko Instagram Story me daalo. Story video 60 sec tak hi —
     * lambi ho to cover image wali story. Fail ho to sirf log (reel par asar nahi).
     *
     * @param  string|null  $videoUrl  reel ke liye bana public URL (dobara upload na ho)
     */
    public function postStoryVideo(PartCard $card, ?string $videoUrl = null): ?string
    {
        $this->forUser($card->part?->story?->user_id);
        $mp4 = \App\Support\PrebuiltReel::path($card);
        if (! $mp4) {
            return $this->lastStoryId = $this->postStoryImage($card);
        }

        try {
            $abs = Storage::disk('public')->path($mp4);
            $res = \Illuminate\Support\Facades\Process::timeout(30)
                ->run([config('services.ffmpeg.path', 'ffmpeg'), '-hide_banner', '-i', $abs]);
            $secs = preg_match('/Duration: (\d+):(\d+):([\d.]+)/', $res->errorOutput() . $res->output(), $m)
                ? $m[1] * 3600 + $m[2] * 60 + (float) $m[3] : null;
            if ($secs === null || $secs > 60) {
                return $this->lastStoryId = $this->postStoryImage($card); // story video 60 sec se lambi nahi
            }

            $videoUrl ??= $this->publicMediaUrl($mp4) ?? $this->uploadToTempHost($abs);
            if (! $videoUrl) {
                throw new \RuntimeException('Story video ka public URL nahi bana.');
            }

            $create = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media', [
                'media_type'   => 'STORIES',
                'video_url'    => $videoUrl,
                'access_token' => $this->token(),
            ]);
            if (! $create->successful() || ! $create->json('id')) {
                throw new \RuntimeException($create->json('error.message') ?? 'Story container create fail.');
            }
            $this->waitUntilFinished($create->json('id'));
            $storyId = $this->publishContainer($create->json('id'), retry: true);

            Log::info('IG Story (video) post ho gayi', ['card' => $card->id, 'story_media' => $storyId]);

            return $this->lastStoryId = $storyId;
        } catch (\Throwable $e) {
            Log::warning('IG video Story post fail', ['card' => $card->id, 'error' => $e->getMessage()]);

            return $this->lastStoryId = null;
        }
    }

    /**
     * Ek card se juda saara local media delete karo:
     *  - asli card image (PNG/JPG)
     *  - Instagram ke liye bana JPEG version
     *  - reel ke liye bana MP4 (reels/ folder me)
     *
     * Story ki cover image yahan JAAN-BUJHKAR nahi hatti — wo poori story ki
     * hai aur baaki cards ke reel-cover me kaam aati hai.
     */
    public function deleteMediaFiles(PartCard $card): void
    {
        $path = $card->image_path;
        if (! $path) {
            return;
        }

        $disk = Storage::disk('public');

        // 1) Asli card image
        $disk->delete($path);

        // 2) Instagram JPEG version (agar alag file hai)
        $jpeg = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $path);
        if ($jpeg && $jpeg !== $path) {
            $disk->delete($jpeg);
        }

        // 3) Reel MP4 (cards/foo.png -> reels/foo.mp4)
        $mp4 = preg_replace('/\.[a-z0-9]+$/i', '.mp4', str_replace('cards/', 'reels/', $path));
        if ($mp4) {
            $disk->delete($mp4);
        }

        // 4) Quiz timer reel ka answer-image + uski cached MP4
        if ($card->answer_image_path) {
            $disk->delete($card->answer_image_path);
        }
        $disk->delete('reels/quiz-' . $card->id . '.mp4');
        $disk->delete('yt/card-' . $card->id . '.mp4');

        // 4b) 🎬 Pehle se bani video (cards/vp-….mp4)
        if ($prebuilt = \App\Support\PrebuiltReel::siblingMp4($path)) {
            $disk->delete($prebuilt);
        }

        // 5) 🔥 Level Quiz ka poora frames folder
        if ($dir = QuizReelService::levelDir($card)) {
            $disk->deleteDirectory($dir);
        }
    }

    /** waitUntilFinished ki exception ka code jab Instagram khud container ko ERROR bole (timeout nahi). */
    protected const CONTAINER_ERROR = 1;

    /** Reel container banao, FINISHED hone tak ruko, uski id do. */
    protected function processedReelContainer(array $params): string
    {
        $create = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media', $params);

        if (! $create->successful() || ! $create->json('id')) {
            throw new \RuntimeException($create->json('error.message') ?? 'Reel container create failed.');
        }

        $this->waitUntilFinished($create->json('id'));

        return $create->json('id');
    }

    /**
     * Container ko FINISHED hone tak poll karo (reels/video ke liye).
     */
    protected function waitUntilFinished(string $containerId, int $maxAttempts = 30): void
    {
        for ($i = 1; $i <= $maxAttempts; $i++) {
            sleep(3);

            $status = Http::get($this->apiBase() . '/' . $containerId, [
                'fields'       => 'status_code,status',
                'access_token' => $this->token(),
            ]);

            $code = $status->json('status_code');

            if ($code === 'FINISHED') {
                return;
            }
            if ($code === 'ERROR') {
                // Instagram ka poora jawab log karo taaki asli wajah (sub-code) pata chale
                Log::error('IG reel container ERROR', ['container' => $containerId, 'body' => $status->json()]);

                $detail = $status->json('status')
                    ?: ($status->json('error.message') ?: json_encode($status->json()));

                // Kabhi Instagram sirf "ERROR" likhta hai, wajah ka code nahi deta
                if ($detail === 'ERROR') {
                    $detail = 'ERROR (Instagram ne wajah nahi batayi)';
                }

                throw new \RuntimeException('Instagram ne video reject ki: ' . $detail, self::CONTAINER_ERROR);
            }
        }

        throw new \RuntimeException('Video processing timed out. Try again later.');
    }

    /**
     * media_publish — transient error par retry ke saath.
     */
    protected function publishContainer(string $containerId, bool $retry = false): string
    {
        $attempts = $retry ? 5 : 1;
        $lastError = 'Publish failed.';

        for ($p = 1; $p <= $attempts; $p++) {
            $publish = Http::asForm()->post($this->apiBase() . '/' . $this->nodeId() . '/media_publish', [
                'creation_id'  => $containerId,
                'access_token' => $this->token(),
            ]);

            if ($publish->successful() && $publish->json('id')) {
                return $publish->json('id');
            }

            $err = $publish->json('error');
            $lastError = $err['message'] ?? 'Publish failed.';
            $isTransient = ! empty($err['is_transient']) || (($err['code'] ?? null) === 2);

            if (! $isTransient || $p >= $attempts) {
                break;
            }
            sleep(5 * $p);
        }

        throw new \RuntimeException($lastError);
    }

    /* ===================================================================
     |  IMAGE → JPEG / MP4 helpers
     * =================================================================== */

    /**
     * Card ka JPEG version ka storage path (Instagram sirf JPEG leta hai).
     */
    public function jpegPathFor(PartCard $card): string
    {
        $path = $card->image_path;

        if (preg_match('/\.jpe?g$/i', $path)) {
            return $path;
        }

        $jpegPath = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $path);
        $disk = Storage::disk('public');

        if (! $disk->exists($jpegPath)) {
            $raw = $disk->get($path);
            $src = $raw ? @imagecreatefromstring($raw) : null;
            if (! $src) {
                throw new \RuntimeException('Could not read card image for JPEG conversion.');
            }
            $w = imagesx($src);
            $h = imagesy($src);
            $canvas = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $w, $h, $white);
            imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);
            imagejpeg($canvas, $disk->path($jpegPath), 90);
            imagedestroy($src);
            imagedestroy($canvas);
        }

        return $jpegPath;
    }

    /**
     * Is card ki story ki cover image ko ek public URL me badlo — reel ka
     * cover (thumbnail) banane ke liye. Cover na ho to null.
     */
    protected function coverUrlFor(PartCard $card): ?string
    {
        // Bani-banayi video (Varshphal) ka apna cover card image hi hai
        $cover = \App\Support\PrebuiltReel::is($card) ? $card->image_path : $card->part?->story?->cover_image;

        if (! $cover) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($cover)) {
            return null;
        }

        try {
            // Instagram reel cover sirf JPEG reliably leta hai — PNG/WebP ko convert karo
            $jpeg = $this->ensureCoverJpeg($cover);

            return $this->publicMediaUrl($jpeg) ?? $this->uploadToTempHost($disk->path($jpeg));
        } catch (\Throwable $e) {
            Log::warning('Reel cover upload failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Cover image ka JPEG version do. Agar pehle se .jpg/.jpeg hai to wahi,
     * warna GD se convert karke covers/ me cache kar do (ek hi baar banta hai).
     */
    protected function ensureCoverJpeg(string $path): string
    {
        if (preg_match('/\.jpe?g$/i', $path)) {
            return $path;
        }

        $disk = Storage::disk('public');
        $jpegPath = preg_replace('/\.[a-z0-9]+$/i', '.jpg', $path);

        if ($disk->exists($jpegPath)) {
            return $jpegPath;
        }

        // imagecreatefromstring PNG/WebP/GIF/BMP sab auto-detect kar leta hai
        $src = @imagecreatefromstring($disk->get($path));
        if (! $src) {
            throw new \RuntimeException('Could not read cover image for JPEG conversion.');
        }

        $w = imagesx($src);
        $h = imagesy($src);

        // Transparent PNG ko white background par flatten karo
        $canvas = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $w, $h, $white);
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);
        imagejpeg($canvas, $disk->path($jpegPath), 90);
        imagedestroy($src);
        imagedestroy($canvas);

        return $jpegPath;
    }

    /**
     * Saari cached reel MP4 files delete karo (music badalne par naya lag jaaye).
     */
    public function clearReelCache(): void
    {
        // Sirf ISI user ke cards ki cached reels — pehle 'reels/' ka poora folder (sab users ki,
        // aur abhi upload ho rahi reels bhi) delete ho jaata tha.
        $userId = $this->settingsUserId ?? auth()->id();
        if (! $userId) {
            return;
        }

        $disk = Storage::disk('public');

        PartCard::query()
            ->whereHas('part.story', fn ($q) => $q->where('user_id', $userId))
            ->select(['id', 'image_path', 'ig_status', 'fb_status', 'yt_status'])
            ->chunkById(500, function ($cards) use ($disk) {
                foreach ($cards as $card) {
                    // Abhi post ho rahi reel ko mat chhedo (upload beech me toot jaata)
                    if (in_array('posting', [$card->ig_status, $card->fb_status, $card->yt_status], true)) {
                        continue;
                    }
                    if ($card->image_path) {
                        $disk->delete(preg_replace('/\.[a-z0-9]+$/i', '.mp4', str_replace('cards/', 'reels/', $card->image_path)));
                    }
                    $disk->delete('reels/quiz-' . $card->id . '.mp4');
                }
            });
    }

    /**
     * Card image se ek 1080x1920 reel MP4 banao (ffmpeg). Cache ho jaata hai.
     */
    public function mp4PathFor(PartCard $card, ?int $seconds = null): string
    {
        // 🎬 Pehle se bani video (Varshphal kundli) — wahi bhejo, dobara mat banao
        if ($prebuilt = \App\Support\PrebuiltReel::path($card)) {
            return $prebuilt;
        }

        // Music/silent: padhne ke hisaab se 15–30 sec. Voice: voice jitni, par kam se kam 15.
        $seconds ??= $card->readingSeconds();
        // Quiz card jiske paas answer image hai → question + countdown + answer
        // wali ek hi reel (viral quiz format). Baaki sab pehle jaisa.
        $quiz = app(QuizReelService::class);
        if ($quiz->supports($card)) {
            return $quiz->mp4For($card);
        }

        // Story par audio mode/voice set ho to wahi (warna global) — har card par reset
        $this->withAudioMode($card->part?->story?->tts_mode);
        $this->withVoice($card->part?->story?->tts_voice);

        $jpeg = $this->jpegPathFor($card);
        $mp4Path = preg_replace('/\.[a-z0-9]+$/i', '.mp4', str_replace('cards/', 'reels/', $jpeg));
        $disk = Storage::disk('public');

        // Voice mode ON + card text ho to voice-over reel; warna music/silent.
        $voice = $this->voiceFor($card);

        // Hamesha nayi reel — music / mode / outro badalne par purani (jaise bina music wali) cached file na chale
        $disk->makeDirectory('reels');

        $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
        $in  = $disk->path($jpeg);
        $out = $disk->path($mp4Path);

        // Reel frame 720x1280 (9:16). Card ko fit karke black background par
        // center me pad karo. in_range=full:out_range=tv → JPEG ke full-range ko
        // TV/limited range me badlo, warna output yuvj420p ban jaata hai jise
        // Instagram reject karta hai. Motion ON ho to halka Ken Burns zoom bhi.
        $motion  = ReelMotion::enabled($card->part?->story?->user_id);
        $motDur  = $voice ? max((float) PartCard::REEL_MIN_SECONDS, $voice['seconds'] + 0.6) : (float) $seconds;
        $vfilter = '[0:v]' . ReelMotion::chain(720, 1280, $motDur, (int) $card->id, $motion) . '[v]';

        // Instagram Reels spec: H.264 High profile, closed GOP, yuv420p, AAC 44.1k stereo.
        // ultrafast + stillimage + single thread → sabse kam RAM/CPU (shared host safe).
        $enc = [
            '-c:v', 'libx264', '-preset', 'ultrafast', '-tune', 'stillimage', '-threads', '1',
            '-x264-params', 'ref=1:bframes=0:rc-lookahead=10:sync-lookahead=0',
            '-profile:v', 'high', '-level', '3.1',
            '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '25',
            '-g', '50', '-keyint_min', '50', '-sc_threshold', '0', '-flags', '+cgop',
            '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-ac', '2',
            '-movflags', '+faststart',
        ];

        if ($voice) {
            // Reel kam se kam 3 sec (IG chhote reels reject karta hai)
            $dur = $this->fnum($motDur);
            $cmd = [$ffmpeg, '-y', '-loop', '1', '-i', $in, '-i', $disk->path($voice['path'])];

            $music     = $this->ttsMode() === 'voice_music' ? ReelMusic::path($this->settingsUserId, 'ig_reel_music') : null;
            $withMusic = $music !== null;

            $filter = $vfilter . ';[1:a]aresample=44100,apad,atrim=duration=' . $dur . ','
                . 'aformat=sample_rates=44100:channel_layouts=stereo[sp]';

            if ($withMusic) {
                $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $music]);
                $filter .= ';[2:a]volume=0.15[mus];[sp][mus]amix=inputs=2:duration=first:normalize=0[a]';
            } else {
                $filter .= ';[sp]anull[a]';
            }

            $cmd = array_merge($cmd, [
                '-t', $dur,
                '-filter_complex', $filter,
                '-map', '[v]', '-map', '[a]',
                ...$enc,
                $out,
            ]);
        } else {
            // Music (loop) ya silent — pehle jaisa
            $cmd = [$ffmpeg, '-y', '-loop', '1', '-i', $in];
            $musicPath = ReelMusic::path($this->settingsUserId, 'ig_reel_music');
            if ($musicPath) {
                $cmd = array_merge($cmd, ['-stream_loop', '-1', '-i', $musicPath]);
            } else {
                $cmd = array_merge($cmd, ['-f', 'lavfi', '-i', 'anullsrc=channel_layout=stereo:sample_rate=44100']);
            }

            $cmd = array_merge($cmd, [
                '-t', (string) $seconds,
                '-filter_complex', $vfilter,
                '-map', '[v]', '-map', '1:a',
                ...$enc, '-shortest',
                $out,
            ]);
        }

        $result = Process::timeout(300)->run($cmd);

        if (! $result->successful() || ! $disk->exists($mp4Path)) {
            Log::error('ffmpeg reel conversion failed', ['err' => $result->errorOutput()]);
            throw new \RuntimeException('Video (reel) banane me dikkat — ffmpeg fail. Path sahi hai? ' . Str::limit($result->errorOutput(), 200));
        }

        // End me "Follow karo" outro (Settings me ON ho to)
        $story = $card->part?->story;

        return ReelOutro::append($mp4Path, $story?->user_id, $story?->language, $story?->tts_voice);
    }

    /* ===================================================================
     |  VOICE-OVER (Gemini TTS) helpers
     * =================================================================== */

    /** Per-call audio-mode override (story ka tts_mode) — null = global setting. */
    protected ?string $audioModeOverride = null;

    /** Per-call voice override (story ka tts_voice) — null = global setting. */
    protected ?string $voiceOverride = null;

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
                Log::warning('IG voice-over skip', ['card' => $card->id, 'error' => $e->getMessage()]);

                return null;
            }
        });
    }

    /** Float ko locale-safe ffmpeg string me. */
    protected function fnum(float $x): string
    {
        return rtrim(rtrim(sprintf('%.3f', $x), '0'), '.') ?: '0';
    }

    /* ===================================================================
     |  TEMP PUBLIC HOST (tunnel ki jagah)
     * =================================================================== */

    /**
     * Agar app ek asli public host par chal raha hai (APP_URL sahi set hai),
     * to media ko seedhe apne domain se serve karo — Instagram yahi se fetch
     * kar lega. Ye 0x0.st jaise flaky temp hosts se zyada reliable hai.
     *
     * localhost / http (dev) par null return hota hai → temp host fallback.
     *
     * Server par bhi verify karte hain ki URL asli media de raha hai — agar
     * `storage:link` missing hai to /storage/... par Laravel ka 404 HTML page
     * milta hai, jise Meta reject kar deta hai. Aise case me null → temp host.
     */
    public function publicMediaUrl(string $storageRelativePath): ?string
    {
        $url = $this->storageUrl($storageRelativePath);

        // Instagram sirf public HTTPS URL fetch kar sakta hai
        if (! Str::startsWith($url, 'https://') || Str::contains($url, ['localhost', '127.0.0.1'])) {
            return null;
        }

        if (! $this->servesMedia($url)) {
            Log::warning('Apna public URL media nahi de raha (storage:link missing?)', ['url' => $url]);

            return null;
        }

        return $url;
    }

    /**
     * Storage file ka URL. "Public Base URL" (Cloudflare tunnel / apna domain, https) set ho to
     * usi se — taaki media hamare server se hi jaaye, catbox / 0x0 jaise third-party hosts par nahi.
     * Warna APP_URL wala normal URL (localhost ho to publicMediaUrl null deta hai → temp host).
     */
    protected function storageUrl(string $storageRelativePath): string
    {
        $base = rtrim(trim((string) $this->setting('public_base_url')), '/');

        if (Str::startsWith($base, 'https://')) {
            $path = implode('/', array_map('rawurlencode', explode('/', ltrim($storageRelativePath, '/'))));

            return $base . '/storage/' . $path;
        }

        return Storage::disk('public')->url($storageRelativePath);
    }

    /**
     * Local file ko ek temporary public host par upload karke direct URL do.
     * Kai providers try karta hai jab tak koi chal na jaye.
     *
     * URL milne ke baad verify bhi karta hai ki wo asli media serve kar raha
     * hai — tmpfiles jaise hosts kabhi HTML viewer page de dete hain, jise
     * Meta reject karta hai ("Content type returned by URL: text/html … is
     * not supported"). Aisa URL skip karke next provider try hota hai.
     */
    public function uploadToTempHost(string $absolutePath): ?string
    {
        if (! is_file($absolutePath)) {
            return null;
        }

        $contents = file_get_contents($absolutePath);
        $name = basename($absolutePath);

        $providers = [
            'catbox'    => fn () => $this->uploadToCatbox($contents, $name),
            'litterbox' => fn () => $this->uploadToLitterbox($contents, $name),
            'tmpfiles'  => fn () => $this->uploadToTmpfiles($contents, $name),
            '0x0'       => fn () => $this->uploadTo0x0($contents, $name),
        ];

        foreach ($providers as $label => $fn) {
            try {
                $url = $fn();
                if (! $url) {
                    continue;
                }
                if (! $this->servesMedia($url)) {
                    Log::warning("Temp host {$label} ne media nahi diya (HTML page?)", ['url' => $url]);

                    continue;
                }

                return $url;
            } catch (\Throwable $e) {
                Log::warning("Temp host {$label} failed", ['error' => $e->getMessage()]);
            }
        }

        return null;
    }

    /**
     * URL asli image/video serve kar raha hai? (Content-Type check)
     */
    public function servesMedia(string $url): bool
    {
        try {
            $res = Http::timeout(30)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->head($url);

            if (! $res->successful()) {
                return false;
            }

            $type = Str::lower((string) $res->header('Content-Type'));

            return Str::startsWith($type, ['video/', 'image/', 'application/octet-stream']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * catbox.moe — direct file URL (files.catbox.moe/xxx.mp4), permanent.
     */
    protected function uploadToCatbox(string $contents, string $name): ?string
    {
        $res = Http::timeout(180)
            ->attach('fileToUpload', $contents, $name)
            ->post('https://catbox.moe/user/api.php', ['reqtype' => 'fileupload']);

        $url = trim($res->body());

        return ($res->successful() && str_starts_with($url, 'https://')) ? $url : null;
    }

    protected function uploadTo0x0(string $contents, string $name): ?string
    {
        $res = Http::timeout(120)
            ->withHeaders(['User-Agent' => 'KahaniApp/1.0'])
            ->attach('file', $contents, $name)
            ->post('https://0x0.st');

        $url = trim($res->body());

        return ($res->successful() && str_starts_with($url, 'https://')) ? $url : null;
    }

    protected function uploadToTmpfiles(string $contents, string $name): ?string
    {
        $res = Http::timeout(120)
            ->attach('file', $contents, $name)
            ->post('https://tmpfiles.org/api/v1/upload');

        $url = $res->json('data.url');
        if (! $url) {
            return null;
        }

        // page URL → direct download URL
        return str_replace('tmpfiles.org/', 'tmpfiles.org/dl/', $url);
    }

    protected function uploadToLitterbox(string $contents, string $name): ?string
    {
        $res = Http::timeout(120)
            ->attach('fileToUpload', $contents, $name)
            ->post('https://litterbox.catbox.moe/resources/internals/api.php', [
                'reqtype' => 'fileupload',
                'time'    => '1h',
            ]);

        $url = trim($res->body());

        return ($res->successful() && str_starts_with($url, 'https://')) ? $url : null;
    }

    /* ===================================================================
     |  Status helpers + caption
     * =================================================================== */

    /** Live post ka instagram.com link (ek baar mila to hamesha cache). */
    public function permalink(PartCard $card): string
    {
        $key = 'ig.permalink.' . $card->ig_media_id;
        if ($link = Cache::get($key)) {
            return $link;
        }

        $res = Http::timeout(15)->get($this->apiBase() . '/' . $card->ig_media_id, ['fields' => 'permalink', 'access_token' => $this->token()]);
        $link = (string) $res->json('permalink');
        if (! preg_match('~^https://(www\.)?instagram\.com/~', $link)) {
            throw new \RuntimeException($res->json('error.message') ?? 'Instagram ne post ka link nahi diya.');
        }
        Cache::forever($key, $link);

        return $link;
    }

    protected function markPosted(PartCard $card, string $mediaId): void
    {
        $card->update([
            'ig_status'    => 'posted',
            'ig_media_id'  => $mediaId,
            'ig_posted_at' => now(),
            'ig_error'     => null,
        ]);
    }

    protected function markFailed(PartCard $card, string $error): void
    {
        $card->update([
            'ig_status' => 'failed',
            'ig_error'  => Str::limit($error, 480),
        ]);
    }

    /**
     * Caption = card ki apni caption (saved/AI/fallback) + optional Default Suffix (hashtags).
     * Suffix sirf JODA jaata hai — pehle ye poori caption replace kar deta tha, jisse har post
     * ka text ek jaisa ho jaata tha (Meta ise repetitive/unoriginal maanta hai).
     */
    public function buildCaption(PartCard $card): string
    {
        return self::appendSuffix($this->baseCaption($card), (string) $this->setting('ig_caption_suffix'));
    }

    /** Caption ke neeche suffix jodo (agar pehle se usme na ho). */
    public static function appendSuffix(string $caption, string $suffix): string
    {
        $caption = trim($caption);
        $suffix  = trim($suffix);

        if ($suffix === '' || str_contains($caption, $suffix)) {
            return $caption;
        }

        return $caption === '' ? $suffix : $caption . "\n\n" . $suffix;
    }

    /**
     * Card ki apni caption, bina suffix ke: saved (manual/AI) → nayi AI caption → title + part info.
     * Facebook bhi yahi reuse karta hai (apna fb suffix jod kar).
     */
    public function baseCaption(PartCard $card): string
    {
        // 1. Card par manually saved ya already generated caption
        if (filled($card->ig_caption)) {
            return $card->ig_caption;
        }

        // 2. AI se nayi caption
        try {
            $caption = app(AiCaptionService::class)->forCard($card);
            if (filled($caption)) {
                $card->update(['ig_caption' => $caption]);
                return $caption;
            }
        } catch (\Throwable $e) {
            Log::warning('AI caption generation failed during Instagram post', ['error' => $e->getMessage()]);
        }

        // 3. Fallback agar AI fail ho jaye
        $part  = $card->part;
        $story = $part->story;
        $total = $part->cards()->count();

        $lines = [$story->title];
        $lines[] = 'Part ' . $part->sort_order . ' (' . $card->sort_order . '/' . $total . ')';

        return implode("\n", $lines);
    }
}
