<?php

use App\Http\Controllers\Api\V1\LinkController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('links', [LinkController::class, 'store'])
        ->middleware('throttle:link-creation')
        ->name('links.store');

    Route::get('links/{link}', [LinkController::class, 'show'])->name('links.show');

    Route::delete('links/{link}', [LinkController::class, 'destroy'])->name('links.destroy');
});
