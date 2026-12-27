<?php

use App\Http\Controllers\ModerationController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminAppearanceController;
use App\Http\Controllers\Admin\AdminBannerController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCommentController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminListingController;
use App\Http\Controllers\Admin\AdminSecurityController;
use App\Http\Controllers\Admin\AdminSupportController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Home & SEO Sitemap
Route::get('/', [HomeController::class, 'index'])->name('home');

// تبديل لغة الواجهة
Route::get('/lang/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true), 404);
    $request->session()->put('locale', $locale);
    cookie()->queue('locale', $locale, 60 * 24 * 365);
    $previous = url()->previous();

    return redirect(str_starts_with($previous, url('/') . '/') ? $previous : route('home'));
})->name('language.switch');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Locations AJAX
Route::get('/locations/regions/{governorateId}', [LocationController::class, 'getRegions'])->name('locations.regions');
Route::get('/locations/districts/{regionId}', [LocationController::class, 'getDistricts'])->name('locations.districts');

// Dedicated Quick Shortcut Routes (Direct execution without redirect)
Route::get('/jobs', function (Request $request, ListingController $controller) {
    $request->merge(['category' => 'jobs-employment']);
    return $controller->index($request);
})->name('jobs.index');

Route::get('/services', function (Request $request, ListingController $controller) {
    $request->merge(['category' => 'services-jobs']);
    return $controller->index($request);
})->name('services.index');

Route::get('/wanted', function (Request $request, ListingController $controller) {
    $request->merge(['listing_type' => 'wanted']);
    return $controller->index($request);
})->name('wanted.index');

Route::get('/rent', function (Request $request, ListingController $controller) {
    $request->merge(['listing_type' => 'rent']);
    return $controller->index($request);
})->name('rent.index');

Route::get('/featured', function (Request $request, ListingController $controller) {
    $request->merge(['featured' => 1]);
    return $controller->index($request);
})->name('featured.index');

// Public Listings & Direct Category Routes
Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
Route::get('/listings/{slug}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/listings/{id}/edit', [ListingController::class, 'edit'])->name('listings.edit');
Route::put('/listings/{id}', [ListingController::class, 'update'])->name('listings.update');
Route::delete('/listings/{id}', [ListingController::class, 'destroy'])->name('listings.destroy');
Route::post('/listings/{id}/favorite', [ListingController::class, 'toggleFavorite'])->name('listings.favorite');
Route::post('/listings/{id}/sold', [ListingController::class, 'toggleSold'])->name('listings.sold');
Route::post('/listings/{id}/renew', [ListingController::class, 'renew'])->name('listings.renew')->middleware('auth')->whereNumber('id');

// Explicit Category Routes
Route::get('/category/{slug}', [ListingController::class, 'category'])->name('categories.show');
Route::get('/categories/{slug}', [ListingController::class, 'category']);
Route::get('/categories/{category}/{subcategory}', [ListingController::class, 'subcategory'])->name('categories.subcategory');

// Comments on listings
Route::post('/listings/{id}/comments', [CommentController::class, 'store'])->name('comments.store');
Route::delete('/comments/{id}', [CommentController::class, 'destroy'])->name('comments.destroy');

// Sellers & Follows
Route::get('/sellers/{id}', [SellerController::class, 'show'])->name('sellers.show');
Route::post('/sellers/{id}/follow', [SellerController::class, 'toggleFollow'])->name('sellers.follow');

// Authentication & Google Sign-In
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Google OAuth (Socialite redirect and callback)
Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::match(['get', 'post'], '/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');

// Email 6-Digit Verification
Route::get('/verify-email', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->name('verification.verify')->middleware('throttle:auth');
Route::post('/resend-verification', [AuthController::class, 'resendVerificationCode'])->name('verification.resend')->middleware('throttle:auth');

// Forgot & Reset Password (6-Digit Code & Link)
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetCodeEmail'])->name('password.email')->middleware('throttle:auth');
Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:auth');

// User Dashboard & Profile
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/my-listings', [AuthController::class, 'dashboard'])->name('my-listings');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::delete('/profile', [AuthController::class, 'deleteAccount'])->name('profile.destroy');
    Route::get('/notifications', [AuthController::class, 'notifications'])->name('notifications');
    Route::get('/saved-searches', [\App\Http\Controllers\SavedSearchController::class, 'index'])->name('saved-searches.index');
    Route::post('/saved-searches', [\App\Http\Controllers\SavedSearchController::class, 'store'])->name('saved-searches.store')->middleware('throttle:support');
    Route::delete('/saved-searches/{id}', [\App\Http\Controllers\SavedSearchController::class, 'destroy'])->name('saved-searches.destroy')->whereNumber('id');
});


// Reports & blocking
Route::middleware('auth')->group(function () {
    Route::post('/reports', [ModerationController::class, 'report'])->middleware('throttle:support')->name('reports.store');
    Route::get('/blocked-users', [ModerationController::class, 'blocked'])->name('blocks.index');
    Route::post('/users/{id}/block', [ModerationController::class, 'block'])->whereNumber('id')->name('blocks.store');
    Route::delete('/users/{id}/block', [ModerationController::class, 'unblock'])->whereNumber('id')->name('blocks.destroy');
});

// Contact page & support tickets
Route::view('/contact', 'support.contact')->name('contact');
Route::middleware('auth')->prefix('support')->name('support.')->group(function () {
    Route::get('/', [SupportTicketController::class, 'index'])->name('index');
    Route::post('/', [SupportTicketController::class, 'store'])->middleware('throttle:support')->name('store');
    Route::get('/{id}', [SupportTicketController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/{id}/reply', [SupportTicketController::class, 'reply'])->whereNumber('id')->middleware('throttle:support')->name('reply');
    Route::post('/{id}/close', [SupportTicketController::class, 'close'])->whereNumber('id')->name('close');
});

// صفحات تعريفية ثابتة: من نحن، الأمان، الممنوعات، الأسئلة الشائعة، حذف الحساب
foreach (['about' => 'about', 'safety' => 'safety', 'prohibited-ads' => 'prohibited', 'faq' => 'faq', 'delete-account' => 'delete-account'] as $path => $page) {
    Route::get('/' . $path, [\App\Http\Controllers\InfoPageController::class, 'show'])->defaults('page', $page)->name('info.' . $page);
}

// Privacy Policy & Terms Public Page
Route::get('/privacy-policy', function () {
    $privacyText = \App\Models\SiteSetting::get('privacy_policy_text') ?: \App\Models\SiteSetting::defaultPrivacyPolicy();
    $termsText = \App\Models\SiteSetting::get('terms_of_use_text') ?: \App\Models\SiteSetting::defaultTermsOfUse();
    $developerName = \App\Models\SiteSetting::get('developer_name') ?: \App\Models\SiteSetting::defaultDeveloperName();
    $developerUrl = \App\Models\SiteSetting::get('developer_url') ?: \App\Models\SiteSetting::defaultDeveloperUrl();
    return view('pages.privacy', compact('privacyText', 'termsText', 'developerName', 'developerUrl'));
})->name('privacy');

// Admin Panel Routes
Route::prefix('admin')->middleware(['auth', 'admin'])->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Appearance & Theme Management (إدارة الواجهة والمظهر للموقع والتطبيق)
    Route::get('/appearance', [AdminAppearanceController::class, 'index'])->name('appearance.index');
    Route::post('/appearance', [AdminAppearanceController::class, 'update'])->name('appearance.update');

    // Banners & Sponsored Ads (إدارة البنرات الإعلانية والممولة)
    Route::get('/banners', [AdminBannerController::class, 'index'])->name('banners.index');
    Route::post('/banners', [AdminBannerController::class, 'store'])->name('banners.store');
    Route::put('/banners/{id}', [AdminBannerController::class, 'update'])->name('banners.update');
    Route::post('/banners/{id}/toggle', [AdminBannerController::class, 'toggleActive'])->name('banners.toggle');
    Route::delete('/banners/{id}', [AdminBannerController::class, 'destroy'])->name('banners.destroy');

    // Security & WAF Defense (لوحة مراقبة النظام من الهجمات وصد هجمات تلقائي وحظر IP)
    Route::get('/security', [AdminSecurityController::class, 'index'])->name('security.index');
    Route::post('/security/block', [AdminSecurityController::class, 'blockIp'])->name('security.block');
    Route::post('/security/unblock/{ip}', [AdminSecurityController::class, 'unblockIp'])->name('security.unblock');
    Route::post('/security/clear-logs', [AdminSecurityController::class, 'clearOldLogs'])->name('security.clear-logs');

    // Support tickets
    Route::get('/support', [AdminSupportController::class, 'index'])->name('support.index');
    Route::get('/support/{id}', [AdminSupportController::class, 'show'])->whereNumber('id')->name('support.show');
    Route::post('/support/{id}/reply', [AdminSupportController::class, 'reply'])->whereNumber('id')->name('support.reply');
    Route::post('/support/{id}/status', [AdminSupportController::class, 'status'])->whereNumber('id')->name('support.status');

    // Info pages
    Route::get('/pages', [\App\Http\Controllers\Admin\AdminInfoPageController::class, 'index'])->name('pages.index');
    Route::get('/pages/{key}', [\App\Http\Controllers\Admin\AdminInfoPageController::class, 'edit'])->name('pages.edit');
    Route::post('/pages/{key}', [\App\Http\Controllers\Admin\AdminInfoPageController::class, 'update'])->name('pages.update');
    Route::post('/pages/{key}/reset', [\App\Http\Controllers\Admin\AdminInfoPageController::class, 'reset'])->name('pages.reset');

    // Reports & bans
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/{id}/resolve', [AdminReportController::class, 'resolve'])->whereNumber('id')->name('reports.resolve');
    Route::post('/users/{id}/ban', [AdminUserController::class, 'toggleBan'])->whereNumber('id')->name('users.ban');

    // Categories
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/{id}/image', [AdminCategoryController::class, 'updateImage'])->name('categories.image');
    Route::post('/subcategories', [AdminCategoryController::class, 'storeSubcategory'])->name('subcategories.store');
    Route::get('/categories/{id}/edit', [AdminCategoryController::class, 'edit'])->whereNumber('id')->name('categories.edit');
    Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
    Route::get('/subcategories/{id}/edit', [AdminCategoryController::class, 'editSubcategory'])->whereNumber('id')->name('subcategories.edit');
    Route::put('/subcategories/{id}', [AdminCategoryController::class, 'updateSubcategory'])->whereNumber('id')->name('subcategories.update');
    Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::delete('/subcategories/{id}', [AdminCategoryController::class, 'destroySubcategory'])->name('subcategories.destroy');

    // Broadcast Notifications (App + Email)
    Route::get('/broadcasts', [\App\Http\Controllers\Admin\AdminBroadcastController::class, 'index'])->name('broadcasts.index');
    Route::post('/broadcasts', [\App\Http\Controllers\Admin\AdminBroadcastController::class, 'store'])->name('broadcasts.store');
    Route::delete('/broadcasts/{id}', [\App\Http\Controllers\Admin\AdminBroadcastController::class, 'destroy'])->name('broadcasts.destroy');

    // Listings
    Route::get('/listings', [AdminListingController::class, 'index'])->name('listings.index');
    Route::post('/listings/toggle-moderation', [AdminListingController::class, 'toggleModeration'])->name('listings.toggle-moderation');
    Route::post('/listings/{id}/featured', [AdminListingController::class, 'toggleFeatured'])->name('listings.featured');
    Route::post('/listings/{id}/pinned', [AdminListingController::class, 'togglePinned'])->name('listings.pinned');
    Route::post('/listings/{id}/status', [AdminListingController::class, 'updateStatus'])->name('listings.status');
    Route::delete('/listings/{id}', [AdminListingController::class, 'destroy'])->name('listings.destroy');

    // Users
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/{id}/verify', [AdminUserController::class, 'toggleVerification'])->name('users.verify');
    Route::post('/users/{id}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
    Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Comments
    Route::get('/comments', [AdminCommentController::class, 'index'])->name('comments.index');
    Route::post('/comments/{id}/approve', [AdminCommentController::class, 'toggleApproval'])->name('comments.approve');
    Route::delete('/comments/{id}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');
});

// Mobile App Download Route (تحميل تطبيق الأندرويد المحدث APK)
Route::get('/download/android', function () {
    $apkPath = public_path('downloads/mazad-syria.apk');
    if (!file_exists($apkPath)) {
        // Check if there is an APK in build directory to copy over
        $buildApk = base_path('apps/mazad_app/build/app/outputs/flutter-apk/app-release.apk');
        $buildDebugApk = base_path('apps/mazad_app/build/app/outputs/flutter-apk/app-debug.apk');
        if (file_exists($buildApk)) {
            @mkdir(dirname($apkPath), 0755, true);
            copy($buildApk, $apkPath);
        } elseif (file_exists($buildDebugApk)) {
            @mkdir(dirname($apkPath), 0755, true);
            copy($buildDebugApk, $apkPath);
        } else {
            return back()->with('info', 'جاري تجهيز وتحديث ملف التطبيق الجديد للتحميل، يرجى المحاولة بعد قليل.');
        }
    }
    return response()->download($apkPath, 'Safqah.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('download.android');

// Hostinger Storage Symlink Fallback: Safely serves images if symlink() is disabled on shared hosting
Route::get('/storage/{path}', [MediaController::class, 'servePublicStorage'])->where('path', '.*')->name('media.fallback');
