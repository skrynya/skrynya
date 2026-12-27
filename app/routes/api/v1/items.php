<?php

use App\Http\Controllers\Api\V1\ItemController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/items')->whereNumber('organization')->name('items.')->group(function (): void {
    Route::get('/', [ItemController::class, 'index'])->name('index');
    Route::post('/', [ItemController::class, 'store'])->name('store');
    Route::get('{item}', [ItemController::class, 'show'])->whereNumber('item')->name('show');
    Route::patch('{item}', [ItemController::class, 'update'])->whereNumber('item')->name('update');
    Route::delete('{item}', [ItemController::class, 'destroy'])->whereNumber('item')->name('destroy');
    Route::get('{item}/variant-group', [ItemController::class, 'variantGroup'])->whereNumber('item')->name('variant-group');
    Route::patch('{item}/variant-group', [ItemController::class, 'saveVariantGroup'])->whereNumber('item')->name('save-variant-group');
    Route::get('{item}/variant-options', [ItemController::class, 'variantOptions'])->whereNumber('item')->name('variant-options');
    Route::get('{item}/bundle', [ItemController::class, 'bundle'])->whereNumber('item')->name('bundle');
    Route::get('{item}/bundle/choices', [ItemController::class, 'bundleChoices'])->whereNumber('item')->name('bundle-choices');
    Route::get('{item}/bundle/serial-choices', [ItemController::class, 'bundleSerialChoices'])->whereNumber('item')->name('bundle-serial-choices');
    Route::patch('{item}/bundle', [ItemController::class, 'saveBundle'])->whereNumber('item')->name('save-bundle');
    Route::post('{item}/bundle/assemble', [ItemController::class, 'assembleBundle'])->whereNumber('item')->name('assemble-bundle');
    Route::post('{item}/bundle/disassemble', [ItemController::class, 'disassembleBundle'])->whereNumber('item')->name('disassemble-bundle');
    Route::get('{item}/rooms', [ItemController::class, 'rooms'])->whereNumber('item')->name('rooms');
    Route::post('{item}/rooms', [ItemController::class, 'place'])->whereNumber('item')->name('place');
    Route::delete('{item}/rooms/{placement}', [ItemController::class, 'unplace'])->whereNumber(['item', 'placement'])->name('unplace');
    Route::get('{item}/serials', [ItemController::class, 'serials'])->whereNumber('item')->name('serials');
    Route::post('{item}/serials', [ItemController::class, 'addSerial'])->whereNumber('item')->name('add-serial');
    Route::delete('{item}/serials/{serial}', [ItemController::class, 'removeSerial'])->whereNumber(['item', 'serial'])->name('remove-serial');
    Route::get('{item}/gallery', [ItemController::class, 'gallery'])->whereNumber(['item'])->name('gallery');
    Route::post('{item}/gallery', [ItemController::class, 'addGallery'])->whereNumber(['item'])->name('add-gallery');
    Route::delete('{item}/gallery/{image}', [ItemController::class, 'removeGallery'])->whereNumber(['item'])->where('image', '[a-f0-9-]{36}\.webp')->name('remove-gallery');
    Route::get('{item}/gallery/{image}', [ItemController::class, 'galleryImage'])->whereNumber(['item'])->where('image', '[a-f0-9-]{36}\.webp')->name('gallery-image');
    Route::get('{item}/images/{field}', [ItemController::class, 'image'])->whereNumber('item')->whereIn('field', ['image', 'image_header'])->name('image');
});
