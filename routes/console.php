<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// فحص إعداد إشعارات الهواتف على السيرفر دون إظهار أي سر
Artisan::command('push:status', function (\App\Services\PushService $push) {
    $this->line('Credentials file: ' . ($push->isConfigured() ? 'OK' : 'MISSING or invalid'));
    $this->line('Registered devices: ' . \App\Models\DeviceToken::count());
    $this->line('Signed-in devices: ' . \App\Models\DeviceToken::query()->signedIn()->count());

    if ($push->isConfigured()) {
        try {
            \Illuminate\Support\Facades\Cache::forget('fcm_access_token');
            $push->accessToken();
            $this->info('Google login: OK');
        } catch (\Throwable $e) {
            $this->error('Google login failed: ' . $e->getMessage());
        }
    }
})->purpose('Check push notification setup');

// يُضاف إلى Cron الاستضافة مرة واحدة يومياً
Artisan::command('listings:renewal', function (\App\Services\ListingRenewalService $renewal) {
    $result = $renewal->run();
    $this->info("Reminded: {$result['reminded']} | Hidden: {$result['hidden']}");
    // نفس مهمة Cron اليومية تنظف الإشعارات المفتوحة القديمة
    $this->info('Old notifications removed: ' . \App\Models\InAppNotification::pruneRead());
})->purpose('Remind owners of old listings and hide unanswered ones');
