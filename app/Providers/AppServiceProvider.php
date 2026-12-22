<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request) {
    $limits = [Limit::perMinute(5)->by('ip:' . $request->ip())];

    // حد لكل حساب أيضاً حتى لا يُخمَّن رمز التحقق من عناوين IP متعددة
    $email = strtolower(trim((string) $request->input('email')));
    if ($email !== '') {
        $limits[] = Limit::perMinutes(15, 10)->by('email:' . $email);
    }

    return $limits;
});
        RateLimiter::for('support', function (Request $request) {
            return Limit::perMinute(6)->by('support:' . ($request->user()?->id ?? $request->ip()));
        });

        // 1. MySQL 5.7 / MariaDB utf8mb4 index length fix for Hostinger
        Schema::defaultStringLength(191);

        // 2. Hostinger Self-Healing Directory Auto-Creation
        // Hostinger shared hosting and Git deployments frequently lose empty storage subfolders.
        // We guarantee their existence and permissions on runtime to prevent 500 fatal errors.
        $this->ensureStorageDirectoriesExist();
    }

    /**
     * Ensure all required storage and cache directories exist with proper permissions.
     */
    protected function ensureStorageDirectoriesExist(): void
    {
        $directories = [
            storage_path('framework/views'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/testing'),
            storage_path('app/public/listings'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
        ];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                @mkdir($directory, 0775, true);
            }
        }
    }
}
