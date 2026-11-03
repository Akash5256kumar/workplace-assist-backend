<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OfficeAssistantController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RequestMessageController;
use App\Http\Controllers\Api\ServiceRequestController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
 * Mobile API v1 (BRD §21). Prefix `api/v1` is set in bootstrap/app.php.
 * Paths must stay in sync with the app's `ApiEndpoints`.
 */

Route::middleware('throttle:otp')->group(function () {
    Route::post('auth/login', [AuthController::class, 'sendOtp'])->name('auth.login');
    Route::post('auth/verify-otp', [AuthController::class, 'verifyOtp'])->name('auth.verify-otp');
});

Route::middleware(['auth:sanctum', EnsureRole::class.':employee,office_assistant'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    Route::get('user/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('user/language', [ProfileController::class, 'updateLanguage'])->name('profile.language');
    Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');

    Route::get('categories', [CatalogController::class, 'categories'])->name('categories.index');
    Route::get('quick-replies', [CatalogController::class, 'quickReplies'])->name('quick-replies.index');

    Route::get('office-assistant/status', [OfficeAssistantController::class, 'status'])->name('assistant.status');
    Route::patch('office-assistant/availability', [OfficeAssistantController::class, 'updateAvailability'])
        ->middleware(EnsureRole::class.':office_assistant')
        ->name('assistant.availability');

    Route::get('requests', [ServiceRequestController::class, 'index'])->name('requests.index');
    Route::post('requests', [ServiceRequestController::class, 'store'])->name('requests.store');
    Route::post('requests/call', [ServiceRequestController::class, 'call'])->name('requests.call');
    Route::prefix('requests/{serviceRequest}')->name('requests.')->group(function () {
        Route::get('/', [ServiceRequestController::class, 'show'])->name('show');
        Route::post('accept', [ServiceRequestController::class, 'accept'])->name('accept');
        Route::post('decline', [ServiceRequestController::class, 'decline'])->name('decline');
        Route::post('complete', [ServiceRequestController::class, 'complete'])->name('complete');
        Route::post('cancel', [ServiceRequestController::class, 'cancel'])->name('cancel');
        Route::post('acknowledge', [ServiceRequestController::class, 'acknowledge'])->name('acknowledge');
        Route::get('audio', [ServiceRequestController::class, 'audio'])->name('audio');
        Route::post('audio/retry', [ServiceRequestController::class, 'retryAudio'])->name('audio.retry');
        Route::get('messages', [RequestMessageController::class, 'index'])->name('messages.index');
        Route::post('messages', [RequestMessageController::class, 'store'])->name('messages.store');
        Route::post('audio-messages', [RequestMessageController::class, 'storeAudio'])->name('audio-messages.store');
        Route::post('messages/{message}/retry', [RequestMessageController::class, 'retry'])->name('messages.retry');
    });

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});
