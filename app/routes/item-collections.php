<?php

use App\Http\Controllers\Collections\CollectionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('item-collections')->name('item-collections.')->group(function (): void {
    Route::get('/', [CollectionController::class, 'index'])->name('index');
    Route::get('{organization}', [CollectionController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [CollectionController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{collection}', [CollectionController::class, 'show'])->whereNumber(['organization', 'collection'])->name('show');
    Route::patch('{organization}/{collection}', [CollectionController::class, 'update'])->whereNumber(['organization', 'collection'])->name('update');
    Route::delete('{organization}/{collection}', [CollectionController::class, 'destroy'])->whereNumber(['organization', 'collection'])->name('destroy');
    Route::get('{organization}/{collection}/choices', [CollectionController::class, 'choices'])->whereNumber(['organization', 'collection'])->name('choices');
    Route::post('{organization}/{collection}/items', [CollectionController::class, 'add'])->whereNumber(['organization', 'collection'])->name('add');
    Route::patch('{organization}/{collection}/items/{item}', [CollectionController::class, 'move'])->whereNumber(['organization', 'collection', 'item'])->name('move');
    Route::delete('{organization}/{collection}/items/{item}', [CollectionController::class, 'remove'])->whereNumber(['organization', 'collection', 'item'])->name('remove');
    Route::get('{organization}/{collection}/media/{field}', [CollectionController::class, 'image'])->whereNumber(['organization', 'collection'])->whereIn('field', ['image', 'image_header'])->name('image');
});
