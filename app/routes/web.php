<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Organizations\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::resource('organizations', OrganizationController::class)->only(['index', 'show', 'store', 'update']);
});

require __DIR__.'/onboarding.php';
require __DIR__.'/settings.php';

require __DIR__.'/access.php';

require __DIR__.'/system-settings.php';

require __DIR__.'/background-tasks.php';

require __DIR__.'/locations.php';

require __DIR__.'/floors.php';
require __DIR__.'/rooms.php';
require __DIR__.'/custom-attributes.php';

require __DIR__.'/catalog.php';
