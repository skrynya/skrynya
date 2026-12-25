<?php

use App\Http\Controllers\Api\V1\FloorController;
use App\Http\Controllers\Api\V1\RelatedInventoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/floors')->where(['organization' => '[0-9]+'])->name('floors.')->group(function (): void {
    Route::get('/', [FloorController::class, 'index'])->name('index');
    Route::post('/', [FloorController::class, 'store'])->name('store');
    Route::get('{floor}', [FloorController::class, 'show'])->whereNumber('floor')->name('show');
    Route::patch('{floor}', [FloorController::class, 'update'])->whereNumber('floor')->name('update');
    Route::delete('{floor}', [FloorController::class, 'destroy'])->whereNumber('floor')->name('destroy');
    Route::get('{floor}/media/{field}', [FloorController::class, 'image'])->whereNumber('floor')->whereIn('field', ['image', 'image_header'])->name('image');
    foreach (['rooms' => 'rooms', 'equipment' => 'equipments', 'containers' => 'containers'] as $path => $relation) {
        Route::get('{floor}/'.$path, [RelatedInventoryController::class, 'floor'])->whereNumber('floor')->defaults('relation', $relation)->name($path.'.index');
    }
});
