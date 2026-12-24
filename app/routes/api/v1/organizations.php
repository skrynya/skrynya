<?php

use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('workspace', WorkspaceController::class)->name('workspace');
Route::get('organizations/memberships', [OrganizationController::class, 'memberships'])->name('organizations.memberships');
Route::apiResource('organizations', OrganizationController::class)->only(['index', 'show', 'store', 'update']);
