<?php

use App\Http\Controllers\Changelog\ChangelogController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Organizations\OrganizationController;
use App\Http\Controllers\SystemInfoController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('search', GlobalSearchController::class)->middleware('throttle:120,1')->name('search.index');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('changelog', ChangelogController::class)->name('changelog.index');
    Route::get('system-info', SystemInfoController::class)->name('system-info.index');
    // Preserve bookmarks to the original settings page.
    Route::get('system-settings/system-info', fn () => to_route('system-info.index'));
    Route::patch('organizations/{organization}/print-palette', [OrganizationController::class, 'updatePrintPalette'])->name('organizations.print-palette.update');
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

require __DIR__.'/items.php';

require __DIR__.'/containers.php';

require __DIR__.'/backups.php';

require __DIR__.'/openapi.php';

require __DIR__.'/equipments.php';

require __DIR__.'/stickers.php';

require __DIR__.'/persons.php';
require __DIR__.'/vehicles.php';

require __DIR__.'/item-collections.php';

require __DIR__.'/serial-numbers.php';

require __DIR__.'/bulk-operations.php';
