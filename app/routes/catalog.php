<?php

use App\Http\Controllers\Catalog\BrandController;
use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\TagController;
use Illuminate\Support\Facades\Route;

foreach (['brands' => BrandController::class, 'categories' => CategoryController::class, 'tags' => TagController::class] as $directory => $controller) {
    Route::middleware(['auth', 'verified'])->prefix($directory)->name($directory.'.')->group(function () use ($directory, $controller): void {
        Route::get('/', [$controller, 'index'])->name('index');
        Route::get('{organization}', [$controller, 'index'])->whereNumber('organization')->name('organization');
        Route::post('{organization}', [$controller, 'store'])->whereNumber('organization')->name('store');
        Route::get('{organization}/{record}', [$controller, 'show'])->whereNumber(['organization', 'record'])->name('show');
        Route::patch('{organization}/{record}', [$controller, 'update'])->whereNumber(['organization', 'record'])->name('update');
        Route::delete('{organization}/{record}', [$controller, 'destroy'])->whereNumber(['organization', 'record'])->name('destroy');
        if ($directory !== 'tags') {
            Route::get('{organization}/{record}/images/{field}', [$controller, 'image'])->whereNumber(['organization', 'record'])->where('field', 'image')->name('image');
        }
    });
}
