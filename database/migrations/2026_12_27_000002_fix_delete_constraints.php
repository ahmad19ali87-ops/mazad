<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// علاقات كانت ترفض الحذف (خطأ 500): حذف إعلان محفوظ، أو مستخدم له متابعون، أو قسم فرعي مستخدم
return new class extends Migration
{
    // [الجدول، العمود، الجدول المرجعي، حذف التابع (true) أو تفريغ العمود (false)]
    private const KEYS = [
        ['saved_listings', 'listing_id', 'listings', true],
        ['follows', 'seller_id', 'users', true],
        ['comments', 'user_id', 'users', true],
        ['security_logs', 'user_id', 'users', false],
        ['listings', 'subcategory_id', 'subcategories', false],
        ['listings', 'region_id', 'regions', false],
        ['listings', 'district_id', 'districts', false],
    ];

    public function up(): void
    {
        foreach (self::KEYS as [$name, $column, $on, $cascade]) {
            $exists = collect(Schema::getForeignKeys($name))->contains(fn ($key) => $key['columns'] === [$column]);

            Schema::table($name, function (Blueprint $table) use ($column, $on, $cascade, $exists) {
                if ($exists) {
                    $table->dropForeign([$column]);
                }
                $key = $table->foreign($column)->references('id')->on($on);
                $cascade ? $key->cascadeOnDelete() : $key->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::KEYS as [$name, $column, $on]) {
            Schema::table($name, function (Blueprint $table) use ($column, $on) {
                $table->dropForeign([$column]);
                $table->foreign($column)->references('id')->on($on)->noActionOnDelete();
            });
        }
    }
};
