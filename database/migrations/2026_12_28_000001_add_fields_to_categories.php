<?php

use App\Support\DefaultCategoryFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** حقول كل قسم تصبح في قاعدة البيانات لتعديلها من لوحة الإدارة. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'subcategories'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                // null في القسم الفرعي = يرث من القسم الرئيسي
                if ($name === 'categories') {
                    $table->boolean('has_condition')->default(true);
                } else {
                    $table->boolean('has_condition')->nullable();
                }
                $table->json('fields')->nullable();
                $table->string('title_hint', 190)->nullable();
                $table->string('desc_hint', 255)->nullable();
            });
        }

        DefaultCategoryFields::apply();

        // الترتيب يبدأ من 0 بلا تكرار
        foreach (DB::table('categories')->orderBy('sort_order')->orderBy('id')->pluck('id') as $position => $id) {
            DB::table('categories')->where('id', $id)->update(['sort_order' => $position]);
        }
        foreach (DB::table('subcategories')->orderBy('sort_order')->orderBy('id')->get(['id', 'category_id'])->groupBy('category_id') as $subs) {
            foreach ($subs->values() as $position => $sub) {
                DB::table('subcategories')->where('id', $sub->id)->update(['sort_order' => $position]);
            }
        }

        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');
    }

    public function down(): void
    {
        foreach (['categories', 'subcategories'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['has_condition', 'fields', 'title_hint', 'desc_hint']));
        }
    }
};
