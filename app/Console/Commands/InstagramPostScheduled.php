<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\VarshphalController;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\InstagramService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * ⏰ "Apni video" jo Varshphal studio se schedule ki gayi — samay aate hi Instagram Reel/Story.
 * Har minute chalta hai (routes/console.php). Item pehle queue se hatta hai, phir post —
 * taaki fail/timeout par bhi dobara (duplicate) post na ho.
 */
class InstagramPostScheduled extends Command
{
    protected $signature = 'instagram:post-scheduled';

    protected $description = 'Schedule ki hui apni videos ko samay par Instagram par post karo';

    public function handle(InstagramService $instagram): int
    {
        $userIds = Setting::where('key', VarshphalController::QUEUE_KEY)->pluck('user_id')->filter()->unique();

        foreach ($userIds as $uid) {
            $queue = VarshphalController::customQueue((int) $uid);
            $due = array_values(array_filter($queue, fn ($q) => Carbon::parse($q['at'])->lte(now())));
            if (! $due) {
                continue;
            }

            foreach ($due as $item) {
                // Pehle queue se hatao (har item ke liye taaza padh kar — beech me cancel bhi ho sakta hai)
                $fresh = VarshphalController::customQueue((int) $uid);
                $left = array_values(array_filter($fresh, fn ($q) => (int) $q['card'] !== (int) $item['card']));
                if (count($left) === count($fresh)) {
                    continue; // cancel ho chuka
                }
                Setting::putFor((int) $uid, VarshphalController::QUEUE_KEY, json_encode($left));

                $card = PartCard::find($item['card']);
                if (! $card) {
                    continue;
                }
                try {
                    [$ok, $msg] = $instagram->forUser((int) $uid)->postPrebuilt($card, (bool) $item['reel'], (bool) $item['story']);
                } catch (\Throwable $e) {
                    $ok = false;
                    $msg = 'Post nahi hua: ' . $e->getMessage();
                    Log::error('Scheduled custom post fail', ['card' => $card->id, 'error' => $e->getMessage()]);
                }
                Setting::putFor((int) $uid, 'custom_post_last', json_encode([
                    'card' => $card->id, 'at' => now()->toIso8601String(), 'ok' => $ok, 'msg' => mb_substr($msg, 0, 400),
                ]));
                $this->info("User #{$uid} card #{$card->id}: {$msg}");
            }
        }

        return self::SUCCESS;
    }
}
