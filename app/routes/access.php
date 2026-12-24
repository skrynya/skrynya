<?php

use App\Http\Controllers\Access\AccessController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::prefix('access')->group(function (): void {
        Route::get('/', [AccessController::class, 'landing'])->name('access.index');

        Route::prefix('roles')->name('roles.')->group(function (): void {
            Route::get('/', [AccessController::class, 'roles'])->name('index');
            Route::post('/', [AccessController::class, 'storeRole'])->name('store');
            Route::patch('/{role}', [AccessController::class, 'updateRole'])->whereNumber('role')->name('update');
            Route::delete('/{role}', [AccessController::class, 'destroyRole'])->whereNumber('role')->name('destroy');
        });

        Route::get('users', [AccessController::class, 'users'])->name('users.index');
        Route::post('users', [AccessController::class, 'storeUser'])->name('users.store');
        Route::patch('users/{user}/grants', [AccessController::class, 'updateGrants'])->whereNumber('user')->name('users.grants');
        Route::get('permissions', [AccessController::class, 'permissions'])->name('permissions.index');
    });

    Route::prefix('organizations/{organization}')->whereNumber('organization')->group(function (): void {
        Route::post('roles', [AccessController::class, 'storeRole'])->name('organization-roles.store');
        Route::patch('roles/{role}', [AccessController::class, 'updateRole'])->whereNumber('role')->name('organization-roles.update');
        Route::delete('roles/{role}', [AccessController::class, 'destroyRole'])->whereNumber('role')->name('organization-roles.destroy');
        Route::post('members', [AccessController::class, 'storeMember'])->name('organization-members.store');
        Route::patch('members/{user}/grants', [AccessController::class, 'updateGrants'])->whereNumber('user')->name('organization-members.grants');
    });
});
