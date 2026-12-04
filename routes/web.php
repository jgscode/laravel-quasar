<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Session-based auth for the SPA (same domain: session cookie + CSRF via XSRF-TOKEN).
Route::prefix('api')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
    Route::get('/user', [AuthController::class, 'user'])->middleware('auth');
});

// SPA: any non-API path is handled by the Vue router.
Route::view('/{any?}', 'app')->where('any', '^(?!api/|up$).*$');
