<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // بيانات مرجعية لازمة لكل بيئة
        $this->call([
            LocationSeeder::class,
            CategorySeeder::class,
        ]);

        // حسابات وإعلانات تجريبية بكلمات مرور معروفة: للتطوير والاختبار فقط
        if (app()->environment(['local', 'testing'])) {
            $this->call(UserAndListingSeeder::class);
        } else {
            $this->command?->warn('تم تخطي البيانات التجريبية في هذه البيئة. أنشئ المدير بالأمر: php artisan admin:create you@example.com');
        }
    }
}
