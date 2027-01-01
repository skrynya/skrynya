<?php

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('workspace', WorkspaceController::class)->name('workspace');
Route::get('me/permissions', [WorkspaceController::class, 'permissions'])->name('me.permissions');
Route::get('organizations/memberships', [OrganizationController::class, 'memberships'])->name('organizations.memberships');
Route::get('organizations/{organization}/media/{field}', [OrganizationController::class, 'media'])->whereNumber('organization')->whereIn('field', ['logo', 'qr_logo'])->name('organizations.media');
Route::apiResource('organizations', OrganizationController::class)->only(['index', 'show', 'store']);
Route::patch('organizations/{organization}', [OrganizationController::class, 'update'])->whereNumber('organization')->name('organizations.update');

Route::get('organizations/{organization}/dashboard', DashboardController::class)->whereNumber('organization')->name('organizations.dashboard');
