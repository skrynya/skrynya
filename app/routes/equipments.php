<?php

use App\Http\Controllers\Equipment\EquipmentController;
use App\Http\Controllers\Equipment\EquipmentLayoutController;
use App\Http\Controllers\Equipment\EquipmentPlacementController;
use App\Http\Controllers\Equipment\EquipmentStructureController;
use App\Http\Controllers\Equipment\ShelfContentController;
use App\Http\Controllers\Equipment\ShelfController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('equipments')->name('equipments.')->group(function (): void {
    Route::get('/', [EquipmentController::class, 'index'])->name('index');
    Route::prefix('{organization}')->whereNumber('organization')->group(function (): void {
        Route::get('/', [EquipmentController::class, 'index'])->name('organization');
        Route::post('/', [EquipmentController::class, 'store'])->name('store');
        Route::prefix('{equipment}')->whereNumber('equipment')->group(function (): void {
            Route::get('/', [EquipmentController::class, 'show'])->name('show');
            Route::patch('/', [EquipmentController::class, 'update'])->name('update');
            Route::delete('/', [EquipmentController::class, 'destroy'])->name('destroy');
            Route::get('media/{field}', [EquipmentController::class, 'image'])->whereIn('field', ['image', 'image_header'])->name('image');
            Route::post('sections', [EquipmentStructureController::class, 'storeSection'])->name('sections.store');
            Route::patch('sections/{section}', [EquipmentStructureController::class, 'updateSection'])->whereNumber('section')->name('sections.update');
            Route::delete('sections/{section}', [EquipmentStructureController::class, 'destroySection'])->whereNumber('section')->name('sections.destroy');
            Route::post('sections/{section}/shelves', [EquipmentStructureController::class, 'storeShelf'])->whereNumber('section')->name('shelves.store');
            Route::patch('sections/{section}/shelves/{shelf}', [EquipmentStructureController::class, 'updateShelf'])->whereNumber(['section', 'shelf'])->name('shelves.update');
            Route::delete('sections/{section}/shelves/{shelf}', [EquipmentStructureController::class, 'destroyShelf'])->whereNumber(['section', 'shelf'])->name('shelves.destroy');
            Route::delete('contents/{placement}', [EquipmentPlacementController::class, 'destroy'])->whereNumber('placement')->name('contents.destroy');
            Route::patch('layout', [EquipmentLayoutController::class, 'update'])->name('layout.update');
            Route::patch('layout/color', [EquipmentLayoutController::class, 'color'])->name('layout.color');
            Route::prefix('shelves/{shelf}')->whereNumber('shelf')->name('shelves.')->group(function (): void {
                Route::get('/', [ShelfController::class, 'show'])->name('show');
                Route::patch('/', [ShelfController::class, 'update'])->name('update-details');
                Route::patch('layout', [ShelfController::class, 'layout'])->name('layout');
                Route::get('choices', [ShelfContentController::class, 'choices'])->name('choices');
                Route::patch('contents/{placement}', [ShelfContentController::class, 'quantity'])->whereNumber('placement')->name('quantity');
                Route::delete('contents/{placement}', [ShelfContentController::class, 'destroy'])->whereNumber('placement')->name('remove-content');
                Route::post('containers', [ShelfContentController::class, 'addContainer'])->name('add-container');
                Route::delete('containers/{container}', [ShelfContentController::class, 'removeContainer'])->whereNumber('container')->name('remove-container');
            });

        });
    });
});
