<?php

use App\Services\OpenApi\PackageOpenApi;
use Illuminate\Routing\Router;
use Skrynya\Laravel\Onboarding\Http\Controllers\OnboardingController;

it('discovers installed package specs only for their registered controller routes', function (): void {
    $documents = app(PackageOpenApi::class)->documents();
    expect($documents)->toHaveKeys(['skrynya/laravel-background-tasks', 'skrynya/laravel-onboarding'])
        ->not->toHaveKey('skrynya/laravel-changelog');
    $tasks = $documents['skrynya/laravel-background-tasks'];
    expect(array_keys((array) $tasks->paths))->toBe([
        '/background-tasks/data/tasks',
        '/background-tasks/data/runs',
        '/background-tasks/data/runs/{run}',
        '/background-tasks/data/tasks/{key}/runs',
        '/background-tasks/data/runs/{run}/retry',
        '/background-tasks/data/runs/{run}/cancel',
    ]);
    $run = $tasks->paths->{'/background-tasks/data/tasks/{key}/runs'}->post;
    expect((array) $run->security[0])->toBe(['sessionAuth' => []])
        ->and($tasks->components->securitySchemes->sessionAuth->name)->toBe(config('session.cookie'))
        ->and($run->servers[0]->url)->toBe(rtrim(config('app.url'), '/'));

    $onboarding = $documents['skrynya/laravel-onboarding'];
    expect(array_keys((array) $onboarding->paths))->toContain('/onboarding/status', '/onboarding/complete')
        ->and($onboarding->security)->toBe([]);
    $routes = collect(app('router')->getRoutes()->getRoutes());
    foreach ($documents as $document) {
        $ids = [];
        foreach ((array) $document->paths as $path => $item) {
            foreach ((array) $item as $method => $operation) {
                if (! in_array($method, ['get', 'post', 'patch', 'put', 'delete'], true)) {
                    continue;
                }
                $ids[] = $operation->operationId;
                expect($routes->contains(fn ($route) => '/'.$route->uri() === $path && in_array(strtoupper($method), $route->methods(), true)))->toBeTrue();
            }
        }
        expect($ids)->toBe(array_values(array_unique($ids)));
    }
});

it('serves the Swagger selector and package documents only in local development', function (): void {
    expect(app('router')->getRoutes()->getByName('openapi.config'))->toBeNull();
    app()->instance('env', 'local');
    require base_path('routes/openapi.php');
    app('router')->getRoutes()->refreshNameLookups();
    try {
        $base = rtrim(config('app.url'), '/');
        $config = $this->getJson($base.'/_openapi/config.json')->assertOk()
            ->assertJsonPath('urls.0.name', 'Skrynya · Authentication')
            ->assertJsonPath('urls.0.url', $base.'/_openapi/modules/auth.json')
            ->json('urls');
        expect(collect($config)->pluck('url')->all())->toContain(
            $base.'/_openapi/packages/skrynya/laravel-onboarding.json',
            $base.'/_openapi/modules/backups.json',
            '/openapi/openapi.json',
        );
        $this->getJson($base.'/_openapi/modules/auth.json')->assertOk()
            ->assertJsonPath('info.title', 'Skrynya · Authentication');
        $this->getJson($base.'/_openapi/modules/unknown.json')->assertNotFound();
        $this->getJson($base.'/_openapi/packages/skrynya/laravel-background-tasks.json')
            ->assertOk()->assertJsonPath('paths./background-tasks/data/tasks.get.operationId', 'listBackgroundTasks');
        $this->getJson($base.'/_openapi/packages/skrynya/laravel-changelog.json')->assertNotFound();
        $this->getJson($base.'/_openapi/packages/laravel/framework.json')->assertNotFound();
        app()->instance('env', 'production');
        $this->getJson($base.'/_openapi/config.json')->assertNotFound();
        $this->getJson($base.'/_openapi/modules/auth.json')->assertNotFound();
    } finally {
        app()->instance('env', 'testing');
    }
});

it('resolves a package mounted under a different common prefix using its registered controller', function (): void {
    $router = new Router(app('events'), app());
    $router->get('installation/status', [OnboardingController::class, 'status']);
    $router->post('installation/complete', [OnboardingController::class, 'complete']);
    $documents = (new PackageOpenApi($router))->documents();
    expect(array_keys((array) $documents['skrynya/laravel-onboarding']->paths))->toBe(['/installation/status', '/installation/complete'])
        ->and($documents)->not->toHaveKey('skrynya/laravel-background-tasks');
});
