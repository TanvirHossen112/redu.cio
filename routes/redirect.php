<?php

use App\Http\Controllers\RedirectLinkController;
use Illuminate\Support\Facades\Route;

/*
| Short link redirects are registered outside the "web" middleware group so
| a click does not start a session or set cookies.
*/
Route::get('{link}', RedirectLinkController::class)
    ->where('link', '[A-Za-z0-9_-]{3,32}')
    ->name('links.redirect');
