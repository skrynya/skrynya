<?php

use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\RelatedInventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/locations')->where(['organization' => '[0-9]+'])->name('locations.')->group(function (): void {
    Route::get('/', [LocationController::class, 'index'])->name('index');
    Route::post('/', [LocationController::class, 'store'])->name('store');
    Route::get('{location}', [LocationController::class, 'show'])->whereNumber('location')->name('show');
    Route::patch('{location}', [LocationController::class, 'update'])->whereNumber('location')->name('update');
    Route::delete('{location}', [LocationController::class, 'destroy'])->whereNumber('location')->name('destroy');
    Route::get('{location}/media/{field}', [LocationController::class, 'image'])->whereNumber('location')->whereIn('field', ['image', 'image_header'])->name('image');
    foreach (['rooms' => 'rooms', 'equipment' => 'equipments', 'containers' => 'containers'] as $path => $relation) {
        Route::get('{location}/'.$path, [RelatedInventoryController::class, 'location'])->whereNumber('location')->defaults('relation', $relation)->name($path.'.index');
    }
});
