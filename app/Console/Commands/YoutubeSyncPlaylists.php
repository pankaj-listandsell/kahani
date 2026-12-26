<?php

namespace App\Console\Commands;

use App\Models\PartCard;
use App\Models\Setting;
use App\Services\YoutubeService;
use App\Support\YoutubePlaylists;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * 📚 Upload ho chuke YouTube videos ko unki playlist me jodo (har rashi ki alag — YoutubePlaylists).
 *
 * Upload ke raaste (Short, Long Rashifal, button se upload…) kai hain, isliye ye alag command hai:
 * har 30 min pichhle dino ke un videos ko dhoondhta hai jo abhi kisi playlist me nahi jude.
 * Purane videos bhi isi se dheere-dheere jud jaate hain.
 *
 * Kharch: ek video jodna = 50 quota units (roz ke 10,000 me se), isliye roz ki seema hai.
 * Channel me nayi permission (youtube.force-ssl) chahiye — na ho to kuch nahi karta, YouTube page par likha aata hai.
 */
class YoutubeSyncPlaylists extends Command
{
    protected $signature = 'youtube:sync-playlists {--user= : Sirf is user id ke liye} {--days=45 : Itne din purane videos tak}';

    protected $description = 'Upload ho chuke YouTube videos ko rashi / vishay ki playlist me jodo';

    /** Ek run me itne video. */
    private const PER_RUN = 15;

    /** Ek din (Google ka din) me itne video — 60 × 50 = 3000 units. */
    private const PER_DAY = 60;

    public function handle(YoutubeService $youtube): int
    {
        if (! Schema::hasColumn('part_cards', 'traits')) {
            $this->warn('part_cards.traits column nahi hai — pehle "php artisan migrate" chalao.');

            return self::SUCCESS;
        }

        $userIds = Setting::where('key', 'yt_refresh_token')->whereNotNull('value')->where('value', '!=', '')
            ->pluck('user_id')->unique();
        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        foreach ($userIds as $uid) {
            try {
                $this->runForUser($youtube->forUser((int) $uid), (int) $uid);
            } catch (\Throwable $e) {
                Log::error('YT playlist sync fail', ['user' => $uid, 'error' => $e->getMessage()]);
                $this->error("User #{$uid}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    private function runForUser(YoutubeService $yt, int $uid): void
    {
        if (Setting::getFor($uid, 'yt_playlists_enabled', '1') !== '1' || ! $yt->isConfigured()) {
            return;
        }
        if (! $yt->canManage()) {
            $this->status($uid, 0, 'Channel me playlist ki permission nahi — YouTube page par channel dobara connect karo.');

            return;
        }

        $dayKey = "yt_playlist_count.{$uid}." . now('America/Los_Angeles')->toDateString();
        $budget = min(self::PER_RUN, self::PER_DAY - (int) Cache::get($dayKey, 0));
        if ($budget <= 0) {
            return; // aaj ki seema poori — kal
        }

        // Jo video abhi kisi playlist me nahi (ek video kai cards par ho sakta hai — pehla card)
        $cards = PartCard::with('part.story')
            ->whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
            ->where('yt_status', 'posted')->whereNotNull('yt_video_id')
            ->where('yt_posted_at', '>=', now()->subDays(max(1, (int) $this->option('days'))))
            ->orderByDesc('yt_posted_at')->orderBy('id')
            ->get()
            ->filter(fn (PartCard $c) => empty($c->traits['yt_playlist']))
            ->unique('yt_video_id');

        $added = 0;
        $error = null;

        foreach ($cards as $card) {
            if ($added >= $budget) {
                break;
            }

            $def = YoutubePlaylists::for($card);
            if (! $def) {
                $this->mark($uid, $card, '-'); // is content ki koi playlist nahi — dobara mat dekho

                continue;
            }

            try {
                $playlist = $this->add($yt, $def, (string) $card->yt_video_id);
                $this->mark($uid, $card, $playlist);
                $added++;
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                if (preg_match('/videoNotFound|video.*not.*found/i', $msg)) {
                    $this->mark($uid, $card, '-'); // video channel se delete ho chuka

                    continue;
                }
                $error = $msg; // permission / quota — is run me aur nahi
                Log::warning('YT playlist add fail', ['user' => $uid, 'video' => $card->yt_video_id, 'error' => $msg]);
                break;
            }
        }

        if ($added) {
            Cache::put($dayKey, (int) Cache::get($dayKey, 0) + $added, now()->addDays(2));
        }
        $this->status($uid, $added, $error);
        $this->info("User #{$uid}: {$added} video playlist me jude" . ($error ? " (error: {$error})" : ''));
    }

    /** Playlist me jodo; saved playlist channel se delete ho chuki ho to nayi bana kar ek baar dobara. */
    private function add(YoutubeService $yt, array $def, string $videoId): string
    {
        $playlist = $yt->ensurePlaylist($def['key'], $def['title'], $def['description'], $def['language']);

        try {
            $yt->addToPlaylist($playlist, $videoId);
        } catch (\Throwable $e) {
            if (! preg_match('/playlistNotFound/i', $e->getMessage())) {
                throw $e;
            }
            $yt->forgetPlaylist($def['key']);
            $playlist = $yt->ensurePlaylist($def['key'], $def['title'], $def['description'], $def['language']);
            $yt->addToPlaylist($playlist, $videoId);
        }

        return $playlist;
    }

    /** Is video ke saare cards par nishaan (ek video = kai cards ho sakte hain). */
    private function mark(int $uid, PartCard $card, string $playlist): void
    {
        PartCard::whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
            ->where('yt_video_id', $card->yt_video_id)->get()
            ->each(fn (PartCard $c) => $c->mergeTraits(['yt_playlist' => $playlist]));
    }

    /** YouTube page par dikhane ke liye. */
    private function status(int $uid, int $added, ?string $error): void
    {
        $prev = (array) Cache::get("yt_playlist_status.{$uid}", []);
        Cache::forever("yt_playlist_status.{$uid}", [
            'at'    => now()->toIso8601String(),
            'added' => $added,
            'total' => (int) ($prev['total'] ?? 0) + $added,
            'error' => $error,
        ]);
    }
}
