<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// قسم المفقودات: يعتمد القسم الذي أنشأته الإدارة إن وُجد، ويثبّت معرّفه حتى يتعرف عليه الموقع والتطبيق
return new class extends Migration
{
    public function up(): void
    {
        $categories = DB::table('categories');
        $category = (clone $categories)->where('slug', 'lost-found')->first()
            ?? (clone $categories)->where('name_ar', 'like', '%مفقود%')->orderBy('id')->first();

        if ($category) {
            DB::table('categories')->where('id', $category->id)->update([
                'slug' => 'lost-found',
                'name_en' => $category->name_en ?: 'Lost & Found',
                'updated_at' => now(),
            ]);
            $id = $category->id;
        } elseif (!(clone $categories)->exists()) {
            return; // قاعدة فارغة (تنصيب جديد أو اختبارات): لا أقسام بعد
        } else {
            $id = DB::table('categories')->insertGetId([
                'name_ar' => 'مفقودات', 'name_en' => 'Lost & Found', 'slug' => 'lost-found',
                'icon' => 'fa-magnifying-glass', 'sort_order' => 90, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $kinds = [
            'lost-documents' => ['وثائق وأوراق ثبوتية', 'Documents & IDs'],
            'lost-devices' => ['هواتف وأجهزة', 'Phones & devices'],
            'lost-bags-keys' => ['محافظ وحقائب ومفاتيح', 'Wallets, bags & keys'],
            'lost-pets' => ['حيوانات أليفة', 'Pets'],
            'lost-other' => ['أغراض أخرى', 'Other items'],
        ];
        $order = 1;
        foreach ($kinds as $slug => [$ar, $en]) {
            DB::table('subcategories')->insertOrIgnore([
                'category_id' => $id, 'name_ar' => $ar, 'name_en' => $en, 'slug' => $slug,
                'sort_order' => $order++, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');
    }

    public function down(): void
    {
    }
};
