<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\SavedFilterController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Session-based auth for the SPA (same domain: session cookie + CSRF via XSRF-TOKEN).
Route::prefix('api')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
    Route::prefix('passkeys/login')->middleware(['guest', 'throttle:5,1'])->group(function () {
        Route::post('/options', [PasskeyController::class, 'loginOptions']);
        Route::post('/', [PasskeyController::class, 'login']);
    });
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
    Route::get('/user', [AuthController::class, 'user'])->middleware('auth');

    Route::prefix('account')->middleware('auth')->group(function () {
        Route::put('/profile', [AccountController::class, 'updateProfile']);
        Route::delete('/', [AccountController::class, 'destroy'])->middleware('throttle:6,1');
        Route::put('/settings', [AccountController::class, 'updateSettings']);
        Route::put('/columns', [AccountController::class, 'updateColumns']);
        Route::put('/email', [AccountController::class, 'updateEmail'])->middleware('throttle:6,1');
        Route::put('/password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1');

        Route::get('/passkeys', [PasskeyController::class, 'index']);
        Route::middleware('throttle:6,1')->group(function () {
            Route::post('/passkeys/options', [PasskeyController::class, 'registerOptions']);
            Route::post('/passkeys', [PasskeyController::class, 'register']);
            Route::delete('/passkeys/{id}', [PasskeyController::class, 'destroy']);
        });

        Route::get('/sessions', [AccountController::class, 'sessions']);
        Route::delete('/sessions', [AccountController::class, 'revokeOtherSessions']);
        Route::delete('/sessions/{id}', [AccountController::class, 'revokeSession']);
    });

    Route::apiResource('filters', SavedFilterController::class)
        ->only(['index', 'store', 'destroy'])
        ->middleware('auth');

    // Admin-only user management.
    Route::apiResource('users', UserController::class)
        ->except('show')
        ->middleware(['auth', 'can:manage-users']);
});

// SPA: any non-API path is handled by the Vue router.
Route::view('/{any?}', 'app')->where('any', '^(?!api/|up$).*$');
