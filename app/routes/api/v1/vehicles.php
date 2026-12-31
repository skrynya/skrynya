<?php

use App\Http\Controllers\Api\V1\VehicleController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/vehicles')->where(['organization' => '[0-9]+'])->name('vehicles.')->group(function (): void {
    Route::get('/', [VehicleController::class, 'index'])->name('index');
    Route::post('/', [VehicleController::class, 'store'])->name('store');
    Route::get('{vehicle}', [VehicleController::class, 'show'])->whereNumber('vehicle')->name('show');
    Route::patch('{vehicle}', [VehicleController::class, 'update'])->whereNumber('vehicle')->name('update');
    Route::get('{vehicle}/gallery/{image}', [VehicleController::class, 'galleryImage'])->whereNumber('vehicle')->where('image', '[a-f0-9-]{36}\.webp')->name('gallery-image');
    Route::get('{vehicle}/media/{field}', [VehicleController::class, 'image'])->whereNumber('vehicle')->whereIn('field', ['image', 'image_header'])->name('image');
    foreach (['items', 'containers'] as $key) {
        Route::get('{vehicle}/'.$key, [VehicleController::class, 'related'])->whereNumber('vehicle')->defaults('relation', $key)->name($key.'.index');
    }
});
