<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SavedFilterController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AppendPermissions;
use Illuminate\Support\Facades\Route;

// Session-based auth for the SPA (same domain: session cookie + CSRF via XSRF-TOKEN).
Route::prefix('api')->middleware(AppendPermissions::class)->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
    Route::middleware(['guest', 'throttle:5,1'])->group(function () {
        Route::post('/forgot-password', [PasswordResetController::class, 'sendLink']);
        Route::post('/reset-password', [PasswordResetController::class, 'reset']);
    });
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

    // Roles and the read-only permission list: admins only, never delegated through RBAC.
    Route::middleware(['auth', 'can:admin'])->group(function () {
        Route::get('/permissions', [PermissionController::class, 'index']);
        Route::apiResource('roles', RoleController::class)->except('show');
    });

    // The roles the current user may hand out (admins: all; others: their own).
    Route::get('/users/roles', [UserController::class, 'assignableRoles'])->middleware('auth');

    // Protected by RBAC: each route name below is a permission (see `permissions:sync`).
    Route::apiResource('users', UserController::class)
        ->except('show')
        ->middleware(['auth', 'rbac']);

    // RBAC test subject, never available outside local development and tests.
    if (app()->environment(['local', 'testing'])) {
        require __DIR__.'/sandbox.php';
    }
});

// SPA: any non-API path is handled by the Vue router.
Route::view('/{any?}', 'app')->where('any', '^(?!api/|up$).*$');
