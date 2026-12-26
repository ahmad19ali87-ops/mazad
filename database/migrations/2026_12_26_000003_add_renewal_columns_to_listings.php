<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // آخر مرة أكّد فيها صاحب الإعلان أنه ما زال متاحاً
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('renewal_reminded_at')->nullable();
            $table->index(['status', 'confirmed_at']);
        });

        // الإعلانات الحالية تبدأ مدتها من يوم التحديث، فلا يختفي شيء فجأة
        DB::table('listings')->update(['confirmed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex(['status', 'confirmed_at']);
            $table->dropColumn(['confirmed_at', 'renewal_reminded_at']);
        });
    }
};
