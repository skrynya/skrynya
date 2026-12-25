<?php

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Http\Controllers\Api\V1\ReferenceController;
use App\Http\Controllers\Api\V1\SystemSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('system-settings/theme', [SystemSettingsController::class, 'theme'])->name('system-settings.theme.show');
Route::patch('system-settings/theme', [SystemSettingsController::class, 'updateTheme'])->name('system-settings.theme.update');

Route::get('system-settings/accent', [SystemSettingsController::class, 'accent'])->name('system-settings.accent.show');
Route::patch('system-settings/accent', [SystemSettingsController::class, 'updateAccent'])->name('system-settings.accent.update');

foreach ([
    'countries' => SystemSettingsSection::Countries,
    'currencies' => SystemSettingsSection::Currencies,
    'icons' => SystemSettingsSection::Icons,
    'units-of-measurement' => SystemSettingsSection::Units,
    'unit-of-measurement-types' => SystemSettingsSection::UnitTypes,
] as $resource => $section) {
    Route::prefix($resource)->name($resource.'.')->group(function () use ($section): void {
        Route::get('/', [ReferenceController::class, 'index'])->defaults('section', $section->value)->name('index');
        Route::get('{record}', [ReferenceController::class, 'show'])->whereNumber('record')->defaults('section', $section->value)->name('show');
        Route::patch('{record}', [ReferenceController::class, 'update'])->whereNumber('record')->defaults('section', $section->value)->name('update');
        Route::delete('{record}', [ReferenceController::class, 'destroy'])->whereNumber('record')->defaults('section', $section->value)->name('destroy');
        if ($section === SystemSettingsSection::Icons) {
            Route::post('/', [ReferenceController::class, 'storeIcon'])->name('store');
        }
    });
}
