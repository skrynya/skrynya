<?php

use App\Http\Controllers\Api\V1\StickerController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}')->whereNumber('organization')->group(function (): void {
    Route::get('print-templates', [StickerController::class, 'templates'])->name('print-templates.index');
    Route::get('print-templates/{template}', [StickerController::class, 'template'])->whereNumber('template')->name('print-templates.show');
    Route::prefix('stickers')->name('stickers.')->group(function (): void {
        Route::get('/', [StickerController::class, 'index'])->name('index');
        Route::get('entities', [StickerController::class, 'search'])->name('entities');
        Route::post('prepare', [StickerController::class, 'prepare'])->middleware('throttle:api-stickers-prepare')->name('prepare');
        Route::post('pdf', [StickerController::class, 'pdf'])->middleware('throttle:api-stickers-pdf')->name('pdf');
    });
});
