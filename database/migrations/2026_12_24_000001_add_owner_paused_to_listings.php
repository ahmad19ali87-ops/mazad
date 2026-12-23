<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // يميّز الإعلان الذي أوقفه صاحبه مؤقتاً عن الإعلان الذي ينتظر مراجعة الإدارة (كلاهما pending)
        Schema::table('listings', function (Blueprint $table) {
            $table->boolean('owner_paused')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('owner_paused');
        });
    }
};
