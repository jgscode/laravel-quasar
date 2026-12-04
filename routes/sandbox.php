<?php

use App\Http\Controllers\Sandbox\ProductController;
use Illuminate\Support\Facades\Route;

// RBAC test subject. Included from routes/web.php inside the /api group, only in the
// local and testing environments, so `permissions:sync` never lists it in production.
Route::apiResource('products', ProductController::class)->middleware(['auth', 'rbac']);
