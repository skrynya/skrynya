<?php

use App\Http\Controllers\Api\V1\CatalogController;
use App\Services\Catalog\CatalogKind;
use Illuminate\Support\Facades\Route;

foreach (CatalogKind::cases() as $kind) {
    Route::prefix('organizations/{organization}/'.$kind->value)->whereNumber('organization')->name($kind->value.'.')->group(function () use ($kind): void {
        Route::get('/', [CatalogController::class, 'index'])->defaults('catalog', $kind->value)->name('index');
        Route::post('/', [CatalogController::class, 'store'])->defaults('catalog', $kind->value)->name('store');
        Route::get('{record}', [CatalogController::class, 'show'])->whereNumber('record')->defaults('catalog', $kind->value)->name('show');
        Route::patch('{record}', [CatalogController::class, 'update'])->whereNumber('record')->defaults('catalog', $kind->value)->name('update');
        Route::delete('{record}', [CatalogController::class, 'destroy'])->whereNumber('record')->defaults('catalog', $kind->value)->name('destroy');
        if ($kind->hasImage()) {
            Route::get('{record}/images/{field}', [CatalogController::class, 'image'])->whereNumber('record')->where('field', 'image')->defaults('catalog', $kind->value)->name('image');
        }
    });
}
