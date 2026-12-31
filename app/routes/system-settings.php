<?php

use App\Http\Controllers\SystemSettings\ReferenceController;
use App\Http\Controllers\SystemSettings\SystemSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('system-settings')->name('system-settings.')->group(function () {
    Route::get('/', [SystemSettingsController::class, 'index'])->name('index');
    Route::get('{section}', [ReferenceController::class, 'index'])->name('catalog');
    Route::post('icons', [ReferenceController::class, 'storeIcon'])->name('catalog.store-icon');
    Route::patch('{section}/{record}', [ReferenceController::class, 'update'])->whereNumber('record')->name('catalog.update');
    Route::delete('{section}/{record}', [ReferenceController::class, 'destroy'])->whereNumber('record')->name('catalog.destroy');
    Route::patch('print-palette', [SystemSettingsController::class, 'updatePrintPalette'])->name('print-palette.update');
    Route::patch('theme', [SystemSettingsController::class, 'updateTheme'])->name('theme.update');
    Route::patch('accent', [SystemSettingsController::class, 'updateAccent'])->name('accent.update');
});
