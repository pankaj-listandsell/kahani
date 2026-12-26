<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Card / video ki chhoti jaankari jo baad me seekhne ke kaam aati hai:
 *   seconds     — video ki lambai
 *   voice       — awaaz kis engine se bani (edge / gemini / free)
 *   theme       — design / presenter (jahan studio batata hai)
 *   yt_playlist — YouTube ki kis playlist me joda ja chuka ('-' = kisi me nahi)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('part_cards', function (Blueprint $table) {
            $table->json('traits')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('part_cards', function (Blueprint $table) {
            $table->dropColumn('traits');
        });
    }
};
