<?php

use App\Http\Controllers\Api\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandingController;
use App\Http\Controllers\Api\BroadcastController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\GatewayWebhookController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NumberController;
use App\Http\Controllers\Api\SendController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public auth
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public site branding (name, logo, favicon) for the SPA shell + auth pages.
Route::get('/branding', [BrandingController::class, 'show']);

/*
|--------------------------------------------------------------------------
| Fonnte-style API (auth via device token, NOT the dashboard session)
|   Header:  Authorization: <device_token>   (or form field `token`)
|   (subscription/active is enforced inside the controllers)
|--------------------------------------------------------------------------
*/
Route::post('/send', [SendController::class, 'send']);            // text, media, bulk, schedule
Route::post('/check-number', [NumberController::class, 'check']); // is a number on WhatsApp?

/*
|--------------------------------------------------------------------------
| Internal — events pushed from the Node.js gateway (shared-secret auth)
|--------------------------------------------------------------------------
*/
Route::post('/internal/gateway-event', [GatewayWebhookController::class, 'handle'])
    ->middleware('gateway.secret');

/*
|--------------------------------------------------------------------------
| Authenticated dashboard API (Sanctum bearer token)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ---- Super admin -------------------------------------------------------
    Route::middleware('superadmin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/users/{user}', [AdminUserController::class, 'show']);
        Route::put('/users/{user}', [AdminUserController::class, 'update']);
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
        Route::post('/users/{user}/subscription', [AdminUserController::class, 'subscription']);

        Route::get('/settings', [AdminSettingController::class, 'index']);
        Route::put('/settings', [AdminSettingController::class, 'update']);
        Route::post('/settings/logo', [AdminSettingController::class, 'uploadLogo']);
        Route::delete('/settings/logo', [AdminSettingController::class, 'deleteLogo']);
        Route::post('/settings/favicon', [AdminSettingController::class, 'uploadFavicon']);
        Route::delete('/settings/favicon', [AdminSettingController::class, 'deleteFavicon']);
    });

    // ---- Active accounts only ---------------------------------------------
    Route::middleware('active')->group(function () {
        Route::get('/stats', [StatsController::class, 'index']);

        Route::get('/devices', [DeviceController::class, 'index']);
        Route::post('/devices', [DeviceController::class, 'store']);
        Route::get('/devices/{device}', [DeviceController::class, 'show']);
        Route::put('/devices/{device}', [DeviceController::class, 'update']);
        Route::delete('/devices/{device}', [DeviceController::class, 'destroy']);

        Route::post('/devices/{device}/connect', [DeviceController::class, 'connect']);
        Route::get('/devices/{device}/qr', [DeviceController::class, 'qr']);
        Route::post('/devices/{device}/disconnect', [DeviceController::class, 'disconnect']);
        Route::post('/devices/{device}/regenerate-token', [DeviceController::class, 'regenerateToken']);
        Route::get('/devices/{device}/profile', [DeviceController::class, 'profile']);
        Route::post('/devices/{device}/check-number', [DeviceController::class, 'checkNumber']);

        // Sending is gated behind subscription rules.
        Route::post('/devices/{device}/send', [DeviceController::class, 'send'])->middleware('cansend');
        Route::post('/broadcasts', [BroadcastController::class, 'store'])->middleware('cansend');

        Route::get('/broadcasts', [BroadcastController::class, 'index']);
        Route::get('/broadcasts/{broadcast}', [BroadcastController::class, 'show']);
        Route::delete('/broadcasts/{broadcast}', [BroadcastController::class, 'destroy']);

        Route::get('/messages', [MessageController::class, 'index']);
    });
});
