<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('site_settings')) {
            return;
        }

        $replacements = [
            'مزاد سوريا (Mzad Syria)' => 'صفقه Safqah',
            'منصة مزاد سوريا' => 'منصة صفقه Safqah',
            'مزاد سوريا' => 'صفقه Safqah',
            'Mzad Syria' => 'Safqah',
        ];

        $settings = SiteSetting::all();
        foreach ($settings as $setting) {
            if (!is_string($setting->value) || $setting->value === '') {
                continue;
            }
            $updated = str_replace(array_keys($replacements), array_values($replacements), $setting->value);
            if ($updated !== $setting->value) {
                $setting->value = $updated;
                $setting->save();
            }
            Cache::forget("site_setting_{$setting->key}");
        }

        SiteSetting::updateOrCreate(
            ['key' => 'site_name'],
            ['value' => 'صفقه Safqah', 'group' => 'general', 'type' => 'text', 'label_ar' => 'اسم الموقع']
        );
        SiteSetting::updateOrCreate(
            ['key' => 'mobile_app_name'],
            ['value' => 'صفقه Safqah', 'group' => 'general', 'type' => 'text', 'label_ar' => 'اسم التطبيق']
        );

        Cache::forget('site_setting_site_name');
        Cache::forget('site_setting_mobile_app_name');
        Cache::forget('site_settings_all');
        Cache::forget('api_settings_v1');
    }

    public function down(): void
    {
        // Rebranding data migration intentionally kept non-destructive.
    }
};
