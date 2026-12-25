<?php

use App\Http\Controllers\Api\V1\BackgroundTaskController as Tasks;
use Illuminate\Support\Facades\Route;

Route::prefix('background-tasks')->name('background-tasks.')->group(function (): void {
    Route::get('tasks', [Tasks::class, 'catalog'])->name('tasks.index');
    Route::get('tasks/{key}', [Tasks::class, 'taskDetail'])->where('key', '[a-z][a-z0-9._-]{0,119}')->name('tasks.show');
    Route::get('stats', [Tasks::class, 'stats'])->name('stats');
    Route::get('runs', [Tasks::class, 'runs'])->name('runs.index');
    Route::get('runs/{run}', [Tasks::class, 'show'])->whereNumber('run')->name('runs.show');
    Route::post('tasks/{key}/runs', [Tasks::class, 'launch'])->where('key', '[a-z][a-z0-9._-]{0,119}')->name('runs.store');
    Route::post('runs/{run}/retry', [Tasks::class, 'retry'])->whereNumber('run')->name('runs.retry');
    Route::post('runs/{run}/cancel', [Tasks::class, 'cancel'])->whereNumber('run')->name('runs.cancel');
});
