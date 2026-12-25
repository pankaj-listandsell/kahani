<?php

namespace App\Console\Commands;

use App\Exceptions\CardBusyException;
use App\Http\Controllers\Admin\RashifalLongController as Long;
use App\Models\Setting;
use App\Models\Story;
use App\Services\YoutubeService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * 🎬 Long Rashifal ke 2 video samay par YouTube bhejo: rashifal ki tarikh se ek din pehle 18:00 aur 20:00.
 * Har minute chalta hai; sirf un users ka jinhone page par Auto ON kiya hai. Purane rashifal ke slot alag hain.
 * YouTube ki roz ki limit poori ho to video line me rehta hai aur har ghante dobara try hota hai.
 * Baaki wajah se fail hua video apne aap dobara nahi jaata (duplicate ka dar) — page par button hai. Beeti tarikh ka kabhi nahi.
 */
class YoutubeLongRashifal extends Command
{
    protected $signature = 'youtube:long-rashifal';

    protected $description = 'Long Rashifal video (18:00 / 20:00, ek din pehle) YouTube par bhejo';

    public function handle(YoutubeService $youtube): int
    {
        $stories = Story::where('type', Long::TYPE)
            ->whereBetween('category', [now()->toDateString(), now()->addDay()->toDateString()])
            ->with('parts.cards')->orderBy('category')->get()
            ->sortBy(fn (Story $s) => Long::postAt($s)->timestamp);

        foreach ($stories as $story) {
            $card = $story->parts->first()?->cards->first();
            $card?->failIfStuck('yt_status', 60);
            if (! $card || $card->yt_status !== null || Long::postAt($story)->gt(now())
                || Setting::getFor($story->user_id, Long::AUTO_KEY, '0') !== '1') {
                continue;
            }
            $retryAt = Setting::getFor($story->user_id, Long::RETRY_KEY);
            if ($retryAt && Carbon::parse($retryAt)->gt(now())) {
                continue;
            }

            try {
                $this->info("Story #{$story->id} uploaded: " . Long::send($story, $youtube));
            } catch (CardBusyException) {
                // button se isi waqt ja raha hai
            } catch (\Throwable $e) {
                Log::error('Long Rashifal upload fail', ['story' => $story->id, 'error' => $e->getMessage()]);
                $this->error("Story #{$story->id}: " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
