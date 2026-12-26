<?php

use App\Http\Controllers\Api\ApiDeviceController;
use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\ApiModerationController;
use App\Http\Controllers\Api\ApiSupportController;
use App\Http\Controllers\SavedSearchController;
use Illuminate\Support\Facades\Route;

// Public Endpoints
//الاعلانات
Route::get('/listings/resolve/{slug}', function (string $slug) {
    $listing = \App\Models\Listing::query()
        ->where('slug', $slug)
        ->visible()
        ->first();

    if (!$listing) {
        return response()->json([
            'success' => false,
            'message' => 'الإعلان غير موجود أو غير متاح',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'data' => [
            'id' => $listing->id,
        ],
    ]);
});

Route::get('/settings', [ApiController::class, 'settings']);
Route::get('/banners', [ApiController::class, 'banners']);
Route::middleware('throttle:auth')->group(function () {

    Route::post('/register', [ApiController::class, 'register']);

    Route::post('/login', [ApiController::class, 'login']);

    Route::post('/auth/google', [ApiController::class, 'googleLogin']);

    Route::post('/verify-email', [ApiController::class, 'verifyEmail']);

    Route::post('/resend-verification', [ApiController::class, 'resendVerification']);

    Route::post('/forgot-password', [ApiController::class, 'forgotPassword']);

    Route::post('/reset-password', [ApiController::class, 'resetPassword']);

});

Route::get('/categories', [ApiController::class, 'categories']);
Route::get('/locations', [ApiController::class, 'locations']);
Route::get('/listings', [ApiController::class, 'listings']);
Route::get('/listings/{idOrSlug}', [ApiController::class, 'showListing']);
Route::get('/sellers/{id}', [ApiController::class, 'sellerProfile']);
Route::get('/notifications/feed', [ApiController::class, 'notificationFeed']);
Route::post('/devices', [ApiDeviceController::class, 'store'])->middleware('throttle:30,1');

// Authenticated Endpoints (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Reports & blocking
    Route::post('/reports', [ApiModerationController::class, 'report'])->middleware('throttle:support');
    Route::get('/blocks', [ApiModerationController::class, 'blocked']);
    Route::post('/users/{id}/block', [ApiModerationController::class, 'block'])->whereNumber('id');
    Route::post('/users/{id}/unblock', [ApiModerationController::class, 'unblock'])->whereNumber('id');

    // Support tickets
    Route::get('/support', [ApiSupportController::class, 'index']);
    Route::post('/support', [ApiSupportController::class, 'store'])->middleware('throttle:support');
    Route::get('/support/{id}', [ApiSupportController::class, 'show'])->whereNumber('id');
    Route::post('/support/{id}/reply', [ApiSupportController::class, 'reply'])->whereNumber('id')->middleware('throttle:support');
    Route::post('/support/{id}/close', [ApiSupportController::class, 'close'])->whereNumber('id');

    Route::post('/logout', [ApiController::class, 'logout']);
    Route::get('/user', [ApiController::class, 'profile']);
    Route::put('/user/profile', [ApiController::class, 'updateProfile']);
    Route::delete('/user', [ApiController::class, 'deleteAccount']);
    Route::get('/user/dashboard', [ApiController::class, 'dashboard']);

    // Post, Edit, and Manage Listings
    Route::post('/listings', [ApiController::class, 'storeListing']);
    Route::put('/listings/{id}', [ApiController::class, 'updateListing']);
    Route::post('/listings/{id}', [ApiController::class, 'updateListing']);
    Route::delete('/listings/{id}', [ApiController::class, 'destroyListing']);
    Route::get('/my-listings', [ApiController::class, 'myListings']);
    Route::post('/listings/{id}/sold', [ApiController::class, 'toggleSold']);
    Route::post('/listings/{id}/renew', [ApiController::class, 'renewListing'])->whereNumber('id');

    // Favorites
    Route::get('/favorites', [ApiController::class, 'favorites']);
    Route::post('/listings/{id}/favorite', [ApiController::class, 'toggleFavorite']);

    // Comments & Follows
    Route::post('/listings/{id}/comments', [ApiController::class, 'addComment']);
    Route::post('/sellers/{id}/toggle-follow', [ApiController::class, 'toggleFollow']);

    // Saved search alerts
    Route::get('/saved-searches', [SavedSearchController::class, 'index']);
    Route::post('/saved-searches', [SavedSearchController::class, 'store'])->middleware('throttle:support');
    Route::post('/saved-searches/{id}/delete', [SavedSearchController::class, 'destroy'])->whereNumber('id');

    // Notifications
    Route::get('/notifications', [ApiController::class, 'notifications']);
});
