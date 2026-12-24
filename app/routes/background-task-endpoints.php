<?php

use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\BackgroundTasks\Http\TaskController;

Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
Route::get('runs', [TaskController::class, 'runs'])->name('runs.index');
Route::get('runs/{run}', [TaskController::class, 'show'])->whereNumber('run')->name('runs.show');
Route::post('tasks/{key}/runs', [TaskController::class, 'run'])->where('key', '[a-z][a-z0-9._-]{0,119}')->name('runs.store');
Route::post('runs/{run}/retry', [TaskController::class, 'retry'])->whereNumber('run')->name('runs.retry');
Route::post('runs/{run}/cancel', [TaskController::class, 'cancel'])->whereNumber('run')->name('runs.cancel');
