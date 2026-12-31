<?php

use App\Http\Controllers\Vehicle\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('vehicles')->name('vehicles.')->group(function (): void {
    Route::get('/', [VehicleController::class, 'index'])->name('index');
    Route::get('{organization}', [VehicleController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [VehicleController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{vehicle}', [VehicleController::class, 'show'])->whereNumber(['organization', 'vehicle'])->name('show');
    Route::patch('{organization}/{vehicle}', [VehicleController::class, 'update'])->whereNumber(['organization', 'vehicle'])->name('update');
    Route::get('{organization}/{vehicle}/gallery/{image}', [VehicleController::class, 'galleryImage'])->whereNumber('vehicle')->where('image', '[a-f0-9-]{36}\.webp')->name('gallery-image');
    Route::get('{organization}/{vehicle}/media/{field}', [VehicleController::class, 'image'])->whereNumber(['organization', 'vehicle'])->whereIn('field', ['image', 'image_header'])->name('image');
});
