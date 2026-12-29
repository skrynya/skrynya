<?php

use App\Http\Controllers\Api\V1\SpatialLayoutController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}')->whereNumber('organization')->group(function (): void {
    Route::get('rooms/{room}/layout', [SpatialLayoutController::class, 'room'])->whereNumber('room')->name('rooms.layout');
    Route::patch('rooms/{room}/layout', [SpatialLayoutController::class, 'updateRoom'])->whereNumber('room')->name('rooms.layout.update');
    Route::get('containers/{container}/layout', [SpatialLayoutController::class, 'container'])->whereNumber('container')->name('containers.layout');
    Route::patch('containers/{container}/layout', [SpatialLayoutController::class, 'updateContainer'])->whereNumber('container')->name('containers.layout.update');
    Route::get('equipments/{equipment}/layout', [SpatialLayoutController::class, 'equipment'])->whereNumber('equipment')->name('equipments.layout');
    Route::patch('equipments/{equipment}/layout', [SpatialLayoutController::class, 'updateEquipment'])->whereNumber('equipment')->name('equipments.layout.update');
    Route::get('equipments/{equipment}/shelves/{shelf}/layout', [SpatialLayoutController::class, 'shelf'])->whereNumber(['equipment', 'shelf'])->name('equipments.shelves.layout');
    Route::patch('equipments/{equipment}/shelves/{shelf}/layout', [SpatialLayoutController::class, 'updateShelf'])->whereNumber(['equipment', 'shelf'])->name('equipments.shelves.layout.update');
    Route::get('equipments/{equipment}/media/{field}', [SpatialLayoutController::class, 'image'])->whereNumber('equipment')->whereIn('field', ['image', 'image_header'])->name('equipments.image');
});
