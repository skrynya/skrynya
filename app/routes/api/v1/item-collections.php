<?php

use App\Http\Controllers\Api\V1\ItemCollectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/item-collections')->where(['organization' => '[0-9]+', 'collection' => '[0-9]+', 'item' => '[0-9]+'])->name('item-collections.')->group(function (): void {
    Route::get('/', [ItemCollectionController::class, 'index'])->name('index');
    Route::post('/', [ItemCollectionController::class, 'store'])->name('store');
    Route::get('{collection}', [ItemCollectionController::class, 'show'])->name('show');
    Route::patch('{collection}', [ItemCollectionController::class, 'update'])->name('update');
    Route::delete('{collection}', [ItemCollectionController::class, 'destroy'])->name('destroy');
    Route::get('{collection}/choices', [ItemCollectionController::class, 'choices'])->name('choices');
    Route::get('{collection}/items', [ItemCollectionController::class, 'items'])->name('items');
    Route::post('{collection}/items', [ItemCollectionController::class, 'add'])->name('add');
    Route::patch('{collection}/items/{item}', [ItemCollectionController::class, 'move'])->name('move');
    Route::delete('{collection}/items/{item}', [ItemCollectionController::class, 'remove'])->name('remove');
    Route::get('{collection}/media/{field}', [ItemCollectionController::class, 'image'])->whereIn('field', ['image', 'image_header'])->name('image');
});
