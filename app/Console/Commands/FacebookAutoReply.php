<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\InstagramWebhookController;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\FacebookService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 💬 Facebook Page comments par auto-reply (Instagram jaisa) — webhook ki jagah polling:
 * har 10 min pichhle 3 din ke posts ke NAYE top-level comments padhkar reply.
 * Templates Instagram wale hi (quiz sahi/galat, rashi reply, general reply).
 *
 * Token me `pages_manage_engagement` permission chahiye (reply ke liye) — na ho to error
 * Facebook page par dikhta hai (fb_auto_reply_status).
 */
class FacebookAutoReply extends Command
{
    protected $signature = 'facebook:auto-reply {--user= : Sirf is user id ke liye}';

    protected $description = 'Facebook Page ke naye comments par auto-reply (Instagram wale templates)';

    /** Ek run me ek user ke max itne reply — spam jaisa na lage. */
    private const MAX_REPLIES_PER_RUN = 25;

    public function handle(FacebookService $facebook, InstagramWebhookController $replies): int
    {
        $userIds = Setting::where('key', 'fb_auto_reply_enabled')->where('value', '1')->pluck('user_id')->unique();

        if ($only = $this->option('user')) {
            $userIds = $userIds->filter(fn ($id) => (int) $id === (int) $only);
        }

        foreach ($userIds as $uid) {
            try {
                $this->runForUser($facebook->forUser((int) $uid), $replies, (int) $uid);
            } catch (\Throwable $e) {
                Log::error('FB auto-reply fail', ['user' => $uid, 'error' => $e->getMessage()]);
                $this->error("User #{$uid}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    private function runForUser(FacebookService $fb, InstagramWebhookController $replies, int $uid): void
    {
        if (! $fb->isConfigured()) {
            return;
        }

        // Auto-reply ON karne se pehle ke purane comments par nahi (warna ek saath dher saare reply)
        $since = Carbon::parse(Setting::getFor($uid, 'fb_auto_reply_since') ?: now()->toIso8601String())
            ->max(now()->subDays(3));

        $cards = PartCard::with('part.story')
            ->whereHas('part.story', fn ($q) => $q->where('user_id', $uid))
            ->where('fb_status', 'posted')->whereNotNull('fb_post_id')
            ->where('fb_posted_at', '>=', now()->subDays(3))
            ->orderBy('id')->get()
            ->unique('fb_post_id'); // ek video kai cards par — ek hi baar

        $base = $fb->apiBase();
        $token = (string) $fb->token();
        $sent = 0;
        $lastError = null;
        // Status me dikhane ke liye — 0 reply ho to pata chale kyun
        $stats = ['posts' => $cards->count(), 'comments' => 0, 'new' => 0, 'no_text' => 0];

        foreach ($cards as $card) {
            if ($sent >= self::MAX_REPLIES_PER_RUN) {
                break;
            }

            $postId = (string) $card->fb_post_id;
            $res = Http::timeout(20)->get("{$base}/{$postId}/comments", [
                'fields'       => 'id,message,created_time',
                'filter'       => 'toplevel', // apne reply (nested) dobara na padhein
                'order'        => 'reverse_chronological',
                'limit'        => 50,
                'access_token' => $token,
            ]);
            if (! $res->successful()) {
                $lastError = $res->json('error.message') ?: 'HTTP ' . $res->status();
                continue;
            }

            $answer = trim((string) $card->answer_text) ?: null;
            $isRashifal = in_array($card->part?->story?->type, ['rashifal', 'rashifal_short'], true);

            foreach ($res->json('data', []) as $c) {
                $commentId = (string) ($c['id'] ?? '');
                $text = trim((string) ($c['message'] ?? ''));

                $stats['comments']++;
                if (Carbon::parse($c['created_time'] ?? 'now')->lt($since)) {
                    break; // naye se purane — iske aage sab purane
                }
                $stats['new']++;
                if (! preg_match('/^[0-9_]+$/', $commentId) || $text === '') {
                    $stats['no_text']++; // token me pages_read_user_content na ho to message khaali aata hai
                    continue;
                }
                if (Cache::has("fb_reply.{$commentId}")) {
                    continue; // is comment ko reply ho chuka
                }

                $message = $replies->replyTextFor($uid, $text, $answer, $isRashifal, $card->part?->story?->type);
                if (! filled($message)) {
                    continue;
                }

                $post = Http::asForm()->timeout(20)->post("{$base}/{$commentId}/comments", [
                    'message'      => $message,
                    'access_token' => $token,
                ]);

                if ($post->successful()) {
                    Cache::put("fb_reply.{$commentId}", true, now()->addDays(30));
                    $sent++;
                } else {
                    $lastError = $post->json('error.message') ?: 'HTTP ' . $post->status();
                    Log::warning('FB auto-reply post fail', ['user' => $uid, 'comment' => $commentId, 'error' => $lastError]);
                    break 2; // permission / limit jaisa error — is run me aur try mat karo
                }

                if ($sent >= self::MAX_REPLIES_PER_RUN) {
                    break 2;
                }
            }
        }

        // Facebook page par dikhane ke liye — log khole bina pata chale
        Cache::forever("fb_auto_reply_status.{$uid}", [
            'at'    => now()->toIso8601String(),
            'sent'  => $sent,
            'error' => $lastError,
            'since' => $since->toIso8601String(),
        ] + $stats);

        $this->info("User #{$uid}: FB auto-reply {$sent} sent" . ($lastError ? " (error: {$lastError})" : ''));
    }
}
