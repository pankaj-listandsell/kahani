<?php

namespace App\Console\Commands;

use App\Exceptions\CardBusyException;
use App\Http\Controllers\Admin\CarouselController;
use App\Http\Controllers\Admin\RashifalPostController;
use App\Models\PartCard;
use App\Models\Story;
use App\Services\InstagramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * 📸 Rashifal Post ke carousel samay par bhejo: agle din ka Mesh–Kanya 18:00, Tula–Meen 20:00
 * (RashifalPostController::TIMES). Har minute chalta hai. Sirf wahi card jo abhi tak kabhi bheja
 * nahi gaya (ig_status null) — fail hua card apne aap dobara nahi jaata (duplicate post ka dar);
 * page par "Dobara bhejo" button hai. Beeti tarikh ka post kabhi nahi jaata.
 */
class InstagramRashifalPost extends Command
{
    protected $signature = 'instagram:rashifal-post';

    protected $description = 'Rashifal Post ke carousel (18:00 / 20:00) samay par Instagram par bhejo';

    public function handle(InstagramService $instagram): int
    {
        $stories = Story::where('type', RashifalPostController::TYPE)
            ->where('category', '>=', now()->toDateString())
            ->where('category', '<=', now()->addDay()->toDateString())
            ->with(['parts.cards' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('category')
            ->get();

        foreach ($stories as $story) {
            foreach ($story->parts->flatMap->cards as $card) {
                /** @var PartCard $card */
                $card->failIfStuck('ig_status');
                if ($card->ig_status !== null || RashifalPostController::postAt($story, $card)->gt(now())) {
                    continue;
                }
                $card->setRelation('part', $story->parts->firstWhere('id', $card->part_id)->setRelation('story', $story));

                try {
                    $id = $instagram->forUser($story->user_id)
                        ->postCarousel($card, CarouselController::decodeSlides($card), (string) $card->ig_caption);
                    $this->info("Story #{$story->id} card #{$card->id} ({$card->text}) posted: {$id}");
                } catch (CardBusyException) {
                    // koi aur (button) isi waqt bhej raha hai
                } catch (\Throwable $e) {
                    // postCarousel card ko 'failed' + error kar chuka hai
                    Log::error('Rashifal post carousel fail', ['card' => $card->id, 'error' => $e->getMessage()]);
                    $this->error("Card #{$card->id}: " . $e->getMessage());
                }
            }
        }

        return self::SUCCESS;
    }
}
