<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->string('platform', 20)->default('android');
            // فارغان للزائر؛ يرتبط الجهاز بالمستخدم ما دامت جلسة دخوله (رمز Sanctum) قائمة
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('access_token_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
