<?php

namespace App\Providers;

use App\Database\Schema\CheckConstraints;
use App\Database\Schema\InventoryColumns;
use App\Models\PersonalAccessToken;
use App\Models\Relations\InventoryMorphs;
use App\Policies\OrganizationPolicy;
use App\Services\Backups\BackupRestoreEpoch;
use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\ItemSearchEvents;
use App\Services\Search\DirectorySearch;
use App\Services\Search\EntitySearchEvents;
use App\Services\Stickers\ChromiumStickerPdfRenderer;
use App\Services\Stickers\StickerPdfRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;
use Meilisearch\Client;
use Skrynya\Laravel\Organizations\Models\Organization;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StickerPdfRenderer::class, ChromiumStickerPdfRenderer::class);
        // Laravel merges built-in database connections into application configuration.
        $config = $this->app->make(Repository::class);
        $config->set('database.connections', ['pgsql' => $config->get('database.connections.pgsql')]);

        $this->app->scoped(ItemSearchCandidates::class);
        $this->app->scoped(DirectorySearch::class);
        $this->app->singleton(Client::class, fn () => new Client(
            config('scout.meilisearch.host'), config('scout.meilisearch.key'),
            new \GuzzleHttp\Client(['connect_timeout' => 1.0, 'timeout' => 5.0]),
        ));
        CheckConstraints::register();
        InventoryColumns::register();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        ItemSearchEvents::register();
        EntitySearchEvents::register();
        Event::listen(Login::class, [BackupRestoreEpoch::class, 'recordLogin']);
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        RateLimiter::for('api-login', fn (Request $request) => [
            Limit::perMinute(20)->by('api-ip:'.$request->ip()),
            Limit::perMinute(5)->by('api-email:'.hash('sha256', is_string($request->input('email')) ? strtolower($request->input('email')) : 'invalid')),
        ]);
        // Keep expensive backup and print submissions independently throttled from normal API reads.
        foreach (['api-backup-create' => 10, 'api-backup-inspect' => 10, 'api-backup-restore' => 5, 'api-stickers-prepare' => 30, 'api-stickers-pdf' => 5] as $name => $limit) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($limit)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        }
        Gate::policy(Organization::class, OrganizationPolicy::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        Relation::morphMap(InventoryMorphs::MAP);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
