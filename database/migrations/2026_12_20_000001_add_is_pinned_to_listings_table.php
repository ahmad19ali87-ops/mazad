<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('listings') && !Schema::hasColumn('listings', 'is_pinned')) {
            Schema::table('listings', function (Blueprint $table) {
                $table->boolean('is_pinned')->default(false)->after('is_featured')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('listings') && Schema::hasColumn('listings', 'is_pinned')) {
            Schema::table('listings', function (Blueprint $table) {
                $table->dropIndex(['is_pinned']);
                $table->dropColumn('is_pinned');
            });
        }
    }
};
