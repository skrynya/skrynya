<?php

use App\Http\Middleware\EnsureOnboardingCompleted;
use App\Http\Middleware\ResolveLocale;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

$domain = config('api.domain');
if (! is_string($domain) || $domain === '') {
    return;
}
if (filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false || ! str_contains($domain, '.') || strcasecmp($domain, (string) parse_url(config('app.url'), PHP_URL_HOST)) === 0) {
    throw new LogicException('API_DOMAIN must be a hostname distinct from APP_URL, without scheme or port.');
}

Route::domain($domain)->name('api.v1.')->middleware([EnsureOnboardingCompleted::class, 'throttle:120,1'])->group(function (): void {
    require __DIR__.'/api/v1/auth.php';
    require __DIR__.'/api/v1/locales.php';
    Route::middleware(['auth:sanctum', CheckAbilities::class.':mobile', ResolveLocale::class])->group(function (): void {
        require __DIR__.'/api/v1/profile.php';
        Route::middleware('verified')->group(function (): void {
            require __DIR__.'/api/v1/organizations.php';
            require __DIR__.'/api/v1/changelog.php';
            require __DIR__.'/api/v1/locations.php';
            require __DIR__.'/api/v1/floors.php';
            require __DIR__.'/api/v1/rooms.php';
            require __DIR__.'/api/v1/custom-attributes.php';
            require __DIR__.'/api/v1/catalog.php';
            require __DIR__.'/api/v1/items.php';
            require __DIR__.'/api/v1/bulk-operations.php';
            require __DIR__.'/api/v1/serial-numbers.php';
            require __DIR__.'/api/v1/containers.php';
            require __DIR__.'/api/v1/spatial.php';
            require __DIR__.'/api/v1/access.php';
            require __DIR__.'/api/v1/system-settings.php';
            require __DIR__.'/api/v1/background-tasks.php';
            require __DIR__.'/api/v1/backups.php';
            require __DIR__.'/api/v1/stickers.php';
            require __DIR__.'/api/v1/search.php';
            require __DIR__.'/api/v1/persons.php';
            require __DIR__.'/api/v1/vehicles.php';
            require __DIR__.'/api/v1/item-collections.php';
        });
    });
});
