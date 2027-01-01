<?php

use App\Http\Controllers\Catalog\BrandController;
use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\ContainerTypeController;
use App\Http\Controllers\Catalog\EquipmentTypeController;
use App\Http\Controllers\Catalog\ItemTypeController;
use App\Http\Controllers\Catalog\TagController;
use Illuminate\Support\Facades\Route;

foreach (['brands' => BrandController::class, 'categories' => CategoryController::class, 'item-types' => ItemTypeController::class, 'container-types' => ContainerTypeController::class, 'equipment-types' => EquipmentTypeController::class, 'tags' => TagController::class] as $directory => $controller) {
    Route::middleware(['auth', 'verified'])->prefix($directory)->name($directory.'.')->group(function () use ($directory, $controller): void {
        Route::get('/', [$controller, 'index'])->name('index');
        Route::get('{organization}', [$controller, 'index'])->whereNumber('organization')->name('organization');
        Route::post('{organization}', [$controller, 'store'])->whereNumber('organization')->name('store');
        Route::get('{organization}/{record}', [$controller, 'show'])->whereNumber(['organization', 'record'])->name('show');
        Route::patch('{organization}/{record}', [$controller, 'update'])->whereNumber(['organization', 'record'])->name('update');
        Route::delete('{organization}/{record}', [$controller, 'destroy'])->whereNumber(['organization', 'record'])->name('destroy');
        if (in_array($directory, ['brands', 'categories'], true)) {
            Route::get('{organization}/{record}/images/{field}', [$controller, 'image'])->whereNumber(['organization', 'record'])->where('field', 'image')->name('image');
        }
    });
}
