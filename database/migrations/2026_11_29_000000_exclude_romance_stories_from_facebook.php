<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adult Kahani ('romance') stories jinke platforms set nahi the (null = sab) — wo Facebook Page
 * (monetisation) par bhi auto-post ho rahi thi. Unhe sirf Instagram + YouTube par rakho.
 * Jinhone khud platforms chune hain, unhe nahi chheda jaata.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('stories')
            ->where('type', 'romance')
            ->whereNull('platforms')
            ->update(['platforms' => json_encode(['instagram', 'youtube'])]);
    }

    public function down(): void
    {
        DB::table('stories')
            ->where('type', 'romance')
            ->where('platforms', json_encode(['instagram', 'youtube']))
            ->update(['platforms' => null]);
    }
};
