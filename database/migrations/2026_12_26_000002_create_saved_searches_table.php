<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('q', 100)->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('governorate_id')->nullable();
            $table->string('listing_type', 20)->nullable();
            $table->timestamps();
            $table->index(['category_id', 'governorate_id']);
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('search_alerted_at')->nullable();
        });

        // الإعلانات الموجودة قبل الميزة لا تُرسل عنها تنبيهات
        DB::table('listings')->update(['search_alerted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('listings', fn (Blueprint $table) => $table->dropColumn('search_alerted_at'));
        Schema::dropIfExists('saved_searches');
    }
};
