<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_broadcasts')) {
            Schema::create('admin_broadcasts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->text('message');
                $table->string('target_audience', 30)->default('all'); // all, sellers, buyers, verified
                $table->boolean('send_app')->default(true);
                $table->boolean('send_email')->default(false);
                $table->unsignedInteger('recipients_count')->default(0);
                $table->unsignedInteger('emails_sent')->default(0);
                $table->string('action_url')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('listings') && !Schema::hasColumn('listings', 'terms_accepted')) {
            Schema::table('listings', function (Blueprint $table) {
                $table->boolean('terms_accepted')->default(true)->after('allow_comments');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_broadcasts');

        if (Schema::hasTable('listings') && Schema::hasColumn('listings', 'terms_accepted')) {
            Schema::table('listings', function (Blueprint $table) {
                $table->dropColumn('terms_accepted');
            });
        }
    }
};
