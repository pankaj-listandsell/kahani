<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // null = saare menu (purane users ka behaviour same rahe); array = sirf ye menu keys.
        Schema::table('users', function (Blueprint $table) {
            $table->json('menus')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('menus');
        });
    }
};
