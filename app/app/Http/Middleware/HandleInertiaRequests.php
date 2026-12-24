<?php

namespace App\Http\Middleware;

use App\Models\General\Icon;
use App\Services\FrontendTranslations;
use App\Services\LocaleService;
use App\Services\Workspace\WorkspaceData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'localization' => [
                'locale' => app(LocaleService::class)->resolve(app()->getLocale()),
                'available' => app(LocaleService::class)->available(),
            ],
            'translations' => app(FrontendTranslations::class)->forLocale(app(LocaleService::class)->resolve(app()->getLocale())),
            'auth' => [
                'user' => $request->user(),
            ],
            'workspace' => fn () => app(WorkspaceData::class)->forRequest($request),
            'iconChoices' => function () use ($request): array {
                if (! $request->user() && ! $request->routeIs('onboarding.show')) {
                    return [];
                }
                if ($request->routeIs('onboarding.show') && ! Schema::hasTable('icons')) {
                    return [];
                }

                return Icon::query()->orderBy('name')->pluck('name')->all();
            },
        ];
    }
}
