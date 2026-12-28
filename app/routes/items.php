<?php

use App\Http\Controllers\Items\ItemController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('items')->name('items.')->group(function (): void {
    Route::get('/', [ItemController::class, 'index'])->name('index');
    Route::get('{organization}', [ItemController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [ItemController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{item}', [ItemController::class, 'show'])->whereNumber(['organization', 'item'])->name('show');
    Route::patch('{organization}/{item}', [ItemController::class, 'update'])->whereNumber(['organization', 'item'])->name('update');
    Route::delete('{organization}/{item}', [ItemController::class, 'destroy'])->whereNumber(['organization', 'item'])->name('destroy');
    Route::patch('{organization}/{item}/variant-group', [ItemController::class, 'saveVariantGroup'])->whereNumber(['organization', 'item'])->name('save-variant-group');
    Route::get('{organization}/{item}/bundle/choices', [ItemController::class, 'bundleChoices'])->whereNumber(['organization', 'item'])->name('bundle-choices');
    Route::get('{organization}/{item}/bundle/serial-choices', [ItemController::class, 'bundleSerialChoices'])->whereNumber(['organization', 'item'])->name('bundle-serial-choices');
    Route::patch('{organization}/{item}/bundle', [ItemController::class, 'saveBundle'])->whereNumber(['organization', 'item'])->name('save-bundle');
    Route::post('{organization}/{item}/bundle/assemble', [ItemController::class, 'assembleBundle'])->whereNumber(['organization', 'item'])->name('assemble-bundle');
    Route::post('{organization}/{item}/bundle/disassemble', [ItemController::class, 'disassembleBundle'])->whereNumber(['organization', 'item'])->name('disassemble-bundle');
    Route::get('{organization}/{item}/placement-options', [ItemController::class, 'quickPlacementOptions'])->whereNumber(['organization', 'item'])->name('quick-placement-options');
    Route::post('{organization}/{item}/placement', [ItemController::class, 'quickPlace'])->whereNumber(['organization', 'item'])->name('quick-place');
    Route::post('{organization}/{item}/rooms', [ItemController::class, 'place'])->whereNumber(['organization', 'item'])->name('place');
    Route::delete('{organization}/{item}/rooms/{placement}', [ItemController::class, 'unplace'])->whereNumber(['organization', 'item', 'placement'])->name('unplace');
    Route::post('{organization}/{item}/serials', [ItemController::class, 'addSerial'])->whereNumber(['organization', 'item'])->name('add-serial');
    Route::delete('{organization}/{item}/serials/{serial}', [ItemController::class, 'removeSerial'])->whereNumber(['organization', 'item', 'serial'])->name('remove-serial');
    Route::post('{organization}/{item}/gallery', [ItemController::class, 'addGallery'])->whereNumber(['organization', 'item'])->name('add-gallery');
    Route::delete('{organization}/{item}/gallery/{image}', [ItemController::class, 'removeGallery'])->whereNumber(['organization', 'item'])->where('image', '[a-f0-9-]{36}\.webp')->name('remove-gallery');
    Route::get('{organization}/{item}/gallery/{image}', [ItemController::class, 'galleryImage'])->whereNumber(['organization', 'item'])->where('image', '[a-f0-9-]{36}\.webp')->name('gallery-image');
    Route::get('{organization}/{item}/images/{field}', [ItemController::class, 'image'])->whereNumber(['organization', 'item'])->whereIn('field', ['image', 'image_header'])->name('image');
});
