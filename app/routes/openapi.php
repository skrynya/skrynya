<?php

use App\Http\Controllers\OpenApi\SwaggerController;
use Illuminate\Support\Facades\Route;

if (app()->isLocal()) {
    Route::withoutMiddleware('web')->prefix('_openapi')->name('openapi.')->group(function (): void {
        Route::get('config.json', [SwaggerController::class, 'config'])->name('config');
        Route::get('modules/{module}.json', [SwaggerController::class, 'module'])->where('module', '[a-z0-9-]+')->name('module');
        Route::get('packages/{vendor}/{package}.json', [SwaggerController::class, 'package'])
            ->where(['vendor' => '[a-z0-9_.-]+', 'package' => '[a-z0-9_.-]+'])
            ->name('package');
    });
}
