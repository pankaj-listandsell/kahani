<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ⏱ Watch time: log video average kitne second / kitna % dekhte hain, aur (YouTube) kahan chhodte hain.
 *  - avg_watch_seconds : Instagram Reels, Facebook Reels, YouTube
 *  - avg_watch_percent : sirf YouTube (video ka kitna % dekha)
 *  - retention         : sirf YouTube — 100 point, video ke har 1% par kitne log bache (1.0 = sab)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_metrics', function (Blueprint $table) {
            $table->decimal('avg_watch_seconds', 8, 2)->nullable()->after('shares');
            $table->decimal('avg_watch_percent', 6, 2)->nullable()->after('avg_watch_seconds');
            $table->json('retention')->nullable()->after('avg_watch_percent');
        });
    }

    public function down(): void
    {
        Schema::table('card_metrics', function (Blueprint $table) {
            $table->dropColumn(['avg_watch_seconds', 'avg_watch_percent', 'retention']);
        });
    }
};
