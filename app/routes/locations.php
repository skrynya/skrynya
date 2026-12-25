<?php

use App\Http\Controllers\Location\LocationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('locations')->name('locations.')->group(function (): void {
    Route::get('/', [LocationController::class, 'index'])->name('index');
    Route::get('{organization}', [LocationController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [LocationController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{location}', [LocationController::class, 'show'])->whereNumber(['organization', 'location'])->name('show');
    Route::patch('{organization}/{location}', [LocationController::class, 'update'])->whereNumber(['organization', 'location'])->name('update');
    Route::delete('{organization}/{location}', [LocationController::class, 'destroy'])->whereNumber(['organization', 'location'])->name('destroy');
    Route::post('{organization}/{location}/floors', [LocationController::class, 'storeFloor'])->whereNumber(['organization', 'location'])->name('floors.store');
    Route::get('{organization}/{location}/media/{field}', [LocationController::class, 'image'])->whereNumber(['organization', 'location'])->whereIn('field', ['image', 'image_header'])->name('image');
});
