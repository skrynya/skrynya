<?php

use App\Http\Controllers\Api\V1\ReferenceController;
use App\Http\Controllers\Api\V1\SystemSettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('system-settings')->name('system-settings.')->group(function (): void {
    Route::get('/', [SystemSettingsController::class, 'index'])->name('index');
    Route::patch('accent', [SystemSettingsController::class, 'updateAccent'])->name('accent.update');
    Route::get('{section}', [ReferenceController::class, 'index'])->name('catalog.index');
    Route::post('icons', [ReferenceController::class, 'storeIcon'])->name('catalog.store-icon');
    Route::patch('{section}/{record}', [ReferenceController::class, 'update'])->whereNumber('record')->name('catalog.update');
    Route::delete('{section}/{record}', [ReferenceController::class, 'destroy'])->whereNumber('record')->name('catalog.destroy');
});
