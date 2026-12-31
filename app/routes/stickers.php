<?php

use App\Http\Controllers\Stickers\PrintTemplateController;
use App\Http\Controllers\Stickers\StickerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::prefix('print-templates')->name('print-templates.')->group(function (): void {
        Route::get('/', [PrintTemplateController::class, 'index'])->name('index');
        Route::prefix('{organization}')->whereNumber('organization')->group(function (): void {
            Route::get('/', [PrintTemplateController::class, 'index'])->name('organization');
            Route::post('/', [PrintTemplateController::class, 'store'])->name('store');
            Route::patch('{template}', [PrintTemplateController::class, 'update'])->whereNumber('template')->name('update');
            Route::patch('{template}/palette', [PrintTemplateController::class, 'updatePalette'])->whereNumber('template')->name('palette.update');
            Route::delete('{template}', [PrintTemplateController::class, 'destroy'])->whereNumber('template')->name('destroy');
            Route::post('{template}/duplicate', [PrintTemplateController::class, 'duplicate'])->whereNumber('template')->name('duplicate');
            Route::post('{template}/default', [PrintTemplateController::class, 'makeDefault'])->whereNumber('template')->name('default');
        });
    });
    Route::prefix('stickers')->name('stickers.')->group(function (): void {
        Route::get('/', [StickerController::class, 'index'])->name('index');
        Route::prefix('{organization}')->whereNumber('organization')->group(function (): void {
            Route::get('/', [StickerController::class, 'index'])->name('organization');
            Route::get('entities', [StickerController::class, 'search'])->name('entities');
            Route::post('prepare', [StickerController::class, 'prepare'])->middleware('throttle:30,1')->name('prepare');
            Route::get('serial/{serial}', [StickerController::class, 'serial'])->whereNumber('serial')->name('serial');
        });
    });
});
