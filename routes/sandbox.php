<?php

use App\Http\Controllers\Sandbox\GuineapigController;
use Illuminate\Support\Facades\Route;

// RBAC test subject. Included from routes/web.php inside the /api group, only in the
// local and testing environments, so `permissions:sync` never lists it in guineapigion.
Route::apiResource('guineapigs', GuineapigController::class)->middleware(['auth', 'rbac']);
