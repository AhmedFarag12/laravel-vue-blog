<?php

use Illuminate\Support\Facades\Route;

// The Vue SPA owns client-side routing; serve its shell for every non-API path.
Route::get('/{any?}', fn () => view('app'))->where('any', '^(?!api).*$');
