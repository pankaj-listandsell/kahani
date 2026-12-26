<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\InstagramWebhookController;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\YoutubeService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 💬 YouTube comments par auto-reply (Instagram / Facebook jaisa) — har 10 min channel ke naye
 * top-level comments padhkar reply. Templates Instagram wale hi (rashi reply, quiz sahi/galat, general).
 *
 * Reply sirf us comment par jaata hai jis par abhi tak kisi ne jawab nahi diya (aapne khud de diya ho to nahi),
 * aur apne hi comment par nahi. YouTube par DM nahi hota, isliye "DM me bheja hai" wali line yahan nahi jaati.
 *
 * Kharch: ek reply = 50 quota units (roz ke 10,000 me se), isliye ek run aur ek din ki seema hai.
 * Channel me nayi permission (youtube.force-ssl) chahiye — na ho to YouTube page par likha aata hai.
 */
class YoutubeAutoReply extends Command
{
    protected $signature = 'youtube:auto-reply {--user= : Sirf is user id ke liye}';

    protected $description = 'YouTube ke naye comments par auto-reply (Instagram wale templates)';

    /** Ek run me ek user ke max itne reply — spam jaisa na lage. */
    private const PER_RUN = 10;

    /** Ek din (Google ka din) me itne reply — 80 × 50 = 4000 units. */
    private const PER_DAY = 80;

    /** Jab template ki har line me DM ka zikr ho (YouTube par DM nahi hota). */
    private const FALLBACK = '🙏 Dhanyavaad! Roz ka rashifal isi channel par milta hai — Subscribe zaroor karein 🔔';

    public function handle(YoutubeService $youtube, InstagramWebhookController $replies): int
    {
        $replies->skipDmLines = true; // YouTube par DM nahi hota — "DM me bheja hai" wali lines nahi

        $userIds = Setting::where('key', 'yt_auto_reply_enabled')->where('value', '1')->pluck('user_id')->unique();
        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        foreach ($userIds as $uid) {
            try {
                $this->runForUser($youtube->forUser((int) $uid), $replies, (int) $uid);
            } catch (\Throwable $e) {
                Log::error('YT auto-reply fail', ['user' => $uid, 'error' => $e->getMessage()]);
                $this->status((int) $uid, 0, $e->getMessage());
                $this->error("User #{$uid}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    private function runForUser(YoutubeService $yt, InstagramWebhookController $replies, int $uid): void
    {
        if (! $yt->isConfigured()) {
            return;
        }
        if (! $yt->canManage()) {
            $this->status($uid, 0, 'Channel me comments ki permission nahi — YouTube page par channel dobara connect karo.');

            return;
        }

        $dayKey = "yt_reply_count.{$uid}." . now('America/Los_Angeles')->toDateString();
        $budget = min(self::PER_RUN, self::PER_DAY - (int) Cache::get($dayKey, 0));
        if ($budget <= 0) {
            return; // aaj ki seema poori
        }

        // Auto-reply ON karne se pehle ke purane comments par nahi (warna ek saath dher saare reply)
        $since = Carbon::parse(Setting::getFor($uid, 'yt_auto_reply_since') ?: now()->toIso8601String())
            ->max(now()->subDays(3));
        $own = $yt->channelId();
        $sent = 0;
        $stats = ['comments' => 0, 'new' => 0];
        $error = null;

        foreach ($yt->recentComments(50) as $c) {
            $stats['comments']++;
            if ($c['at'] === '' || Carbon::parse($c['at'])->lt($since)) {
                break; // naye se purane — iske aage sab purane
            }
            $stats['new']++;

            if ($c['id'] === '' || $c['text'] === '' || $c['author'] === $own || $c['replies'] > 0 || ! $c['can_reply']
                || Cache::has("yt_reply.{$c['id']}")) {
                continue;
            }

            // Comment kis video par hai → us card ka jawab / type (quiz ka sahi option, rashifal…)
            $card = PartCard::with('part.story')
                ->whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
                ->where('yt_video_id', $c['video'])->orderBy('id')->first();
            $type = $card?->part?->story?->type;

            $message = $replies->replyTextFor($uid, $c['text'], trim((string) $card?->answer_text) ?: null, str_starts_with((string) $type, 'rashifal'), $type);
            if (! filled($message)) {
                continue;
            }
            if (preg_match(InstagramWebhookController::DM_PATTERN, $message)) {
                $message = self::FALLBACK; // template ki har line me DM ka zikr tha
            }

            try {
                $yt->replyToComment($c['id'], $message);
            } catch (\Throwable $e) {
                $error = $e->getMessage(); // permission / limit — is run me aur try mat karo
                Log::warning('YT auto-reply post fail', ['user' => $uid, 'comment' => $c['id'], 'error' => $error]);
                break;
            }

            Cache::put("yt_reply.{$c['id']}", true, now()->addDays(30));
            if (++$sent >= $budget) {
                break;
            }
        }

        if ($sent) {
            Cache::put($dayKey, (int) Cache::get($dayKey, 0) + $sent, now()->addDays(2));
        }
        $this->status($uid, $sent, $error, $stats + ['since' => $since->toIso8601String()]);
        $this->info("User #{$uid}: YT auto-reply {$sent} sent" . ($error ? " (error: {$error})" : ''));
    }

    /** YouTube page par dikhane ke liye — log khole bina pata chale. */
    private function status(int $uid, int $sent, ?string $error, array $extra = []): void
    {
        Cache::forever("yt_auto_reply_status.{$uid}", ['at' => now()->toIso8601String(), 'sent' => $sent, 'error' => $error] + $extra);
    }
}
