<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🤖 AI Quota page: Gemini ki har request ka roz ka hisaab —
 * kis key ne, kis model par, kis studio ke liye kitni requests ki aur kitni baar limit lagi.
 * `day` Google ke din (Pacific time) ke hisaab se — free limit usi par reset hoti hai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usages', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->unsignedBigInteger('user_id')->default(0);   // 0 = server ki .env wali key (koi user nahi)
            $table->string('key_hash', 40);                      // sha1 — asli key yahan kabhi nahi
            $table->string('key_mask', 24)->nullable();          // "AIzaSy…a1b2" (dikhane ke liye)
            $table->string('model', 80);
            $table->string('feature', 60);                       // studio ka menu key, ya "cmd:youtube:auto-post"
            $table->unsignedInteger('requests')->default(0);
            $table->unsignedInteger('ok_count')->default(0);
            $table->unsignedInteger('limit_count')->default(0);        // 429 (limit lagi)
            $table->unsignedInteger('daily_limit_count')->default(0);  // unme se "roz ki limit khatam" wale
            $table->unsignedInteger('error_count')->default(0);
            $table->unsignedBigInteger('tokens')->default(0);
            $table->unsignedInteger('day_limit')->nullable();    // Google ne 429 me jo roz ki limit batayi
            $table->timestamps();

            $table->unique(['day', 'user_id', 'key_hash', 'model', 'feature'], 'ai_usages_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usages');
    }
};
