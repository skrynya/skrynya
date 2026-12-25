<?php

use App\Http\Controllers\Api\V1\AccessController;
use Illuminate\Support\Facades\Route;

Route::name('access.')->group(function (): void {
    Route::get('users', [AccessController::class, 'users'])->name('users.index');
    Route::get('users/{user}', [AccessController::class, 'showUser'])->whereNumber('user')->name('users.show');
    Route::post('users', [AccessController::class, 'storeUser'])->name('users.store');
    Route::patch('users/{user}/grants', [AccessController::class, 'updateGrants'])->whereNumber('user')->name('users.grants');
    Route::get('roles', [AccessController::class, 'roles'])->name('roles.index');
    Route::get('roles/{role}', [AccessController::class, 'showRole'])->whereNumber('role')->name('roles.show');
    Route::post('roles', [AccessController::class, 'storeRole'])->name('roles.store');
    Route::patch('roles/{role}', [AccessController::class, 'updateRole'])->whereNumber('role')->name('roles.update');
    Route::delete('roles/{role}', [AccessController::class, 'destroyRole'])->whereNumber('role')->name('roles.destroy');
    Route::get('permissions', [AccessController::class, 'permissions'])->name('permissions.index');
    Route::get('permissions/{permission}', [AccessController::class, 'showPermission'])->whereNumber('permission')->name('permissions.show');
});

Route::prefix('organizations/{organization}')->whereNumber('organization')->name('organization-access.')->group(function (): void {
    Route::get('members', [AccessController::class, 'users'])->name('members.index');
    Route::get('members/{user}', [AccessController::class, 'showUser'])->whereNumber('user')->name('members.show');
    Route::post('members', [AccessController::class, 'storeMember'])->name('members.store');
    Route::patch('members/{user}/grants', [AccessController::class, 'updateGrants'])->whereNumber('user')->name('members.grants');
    Route::get('roles', [AccessController::class, 'roles'])->name('roles.index');
    Route::get('roles/{role}', [AccessController::class, 'showRole'])->whereNumber('role')->name('roles.show');
    Route::post('roles', [AccessController::class, 'storeRole'])->name('roles.store');
    Route::patch('roles/{role}', [AccessController::class, 'updateRole'])->whereNumber('role')->name('roles.update');
    Route::delete('roles/{role}', [AccessController::class, 'destroyRole'])->whereNumber('role')->name('roles.destroy');
    Route::get('permissions', [AccessController::class, 'permissions'])->name('permissions.index');
    Route::get('permissions/{permission}', [AccessController::class, 'showPermission'])->whereNumber('permission')->name('permissions.show');
});
