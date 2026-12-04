<?php

use Illuminate\Support\Facades\Route;

// SPA: any non-API path is handled by the Vue router.
Route::view('/{any?}', 'app')->where('any', '^(?!api/|up$).*$');
