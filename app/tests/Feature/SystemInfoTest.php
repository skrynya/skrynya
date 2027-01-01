<?php

use App\Models\Permission;
use App\Models\User;
use App\Services\SystemInfo\SystemInfoService;
use GuzzleHttp\Psr7\Response as HttpResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Inertia\Testing\AssertableInertia as Assert;
use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;
use Meilisearch\Exceptions\ApiException;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskScopeType;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskStatus;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskTrigger;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Permissions\Discovery\PermissionDiscovery;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

it('only exposes system diagnostics with its global permission and standalone footer navigation', function (): void {
    $path = '/system-info';
    $this->get($path)->assertRedirect(route('login'));
    $user = User::factory()->create();
    $org = Organization::factory()->create();
    $user->organizations()->attach($org);
    $permission = OrganizationPermission::create(['name' => 'system_info.view', 'guard_name' => 'web']);
    DB::table('organization_permission_user')->insert(['organization_id' => $org->id, 'user_id' => $user->id, 'permission_id' => $permission->id]);
    $this->actingAs($user)->get($path)->assertForbidden();
    $this->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->where('workspace.footerItems', fn ($items) => ! collect($items)->contains('key', 'system_info')));

    $user->globalPermissions()->attach(Permission::create(['name' => 'system_info.view', 'guard_name' => 'web']));
    config(['changelog.current_version' => '2026.12.1']);
    $this->get('/system-settings')->assertForbidden();
    $this->get('/system-settings/system-info')->assertRedirect($path);
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('system-info/Index')
        ->missing('tabs')->where('workspace.footerItems', fn ($items) => collect($items)->contains(fn ($item) => $item['key'] === 'system_info' && $item['href'] === $path))
        ->where('workspace.groups', fn ($groups) => ! collect($groups)->flatMap(fn ($group) => $group['items'])->contains('key', 'system_settings'))
        ->has('system.metrics', 4)->where('system.metrics.0.value', '2026.12.1')
        ->where('system.metrics.0.icon', 'logos:laravel')->where('system.metrics.1.icon', 'bxl:php')->where('system.metrics.2.icon', 'logos:postgresql')
        ->where('system.metrics.1.value', PHP_VERSION)
        ->where('system.metrics.2.status.value', __('system_info.connected'))
        ->has('system.sections', 7)->where('system.sections.6.key', 'search')->where('system.sections.6.fields.0.value', 'Scout / PostgreSQL')->missing('system.extensions')
        ->where('translations', fn ($translations) => $translations['system_info.title'] === __('system_info.title')));
    $this->patchJson($path.'/1', [])->assertNotFound();
    $this->deleteJson($path.'/1')->assertNotFound();

    $matches = collect(app(PermissionDiscovery::class)->discover())->filter(fn ($definition) => $definition->name === 'system_info.view');
    expect($matches)->toHaveCount(1)->and($matches->sole()->scope)->toBe(PermissionScope::Global);
});

it('reports unavailable optional services without leaking credentials or raw exceptions', function (): void {
    config([
        'cache.default' => 'redis',
        'item_search.driver' => 'meilisearch',
        'scout.meilisearch.key' => 'never-expose-the-meili-key',
        'database.redis.default.password' => 'never-expose-the-redis-password',
    ]);
    Redis::shouldReceive('connection')->once()->andThrow(new RuntimeException('private redis error'));
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('isHealthy')->once()->andThrow(new RuntimeException('private meili error'));
    $this->app->instance(Client::class, $client);
    $system = app(SystemInfoService::class)->snapshot(Request::create('/system-info'));
    $services = collect(collect($system['sections'])->firstWhere('key', 'services')['fields'])->keyBy('key');
    $search = collect(collect($system['sections'])->firstWhere('key', 'search')['fields'])->keyBy('key');
    expect($services['redis']['tone'])->toBe('error')
        ->and($search['connection']['tone'])->toBe('error')
        ->and($search['indexed_documents']['value'])->toBe(__('system_info.unknown'))
        ->and(json_encode($system))->not->toContain('never-expose', 'private redis error', 'private meili error');
});

it('shows real index stats and background rebuild state, not credentials or document fields', function (): void {
    config(['item_search.driver' => 'meilisearch', 'item_search.index' => 'test_items', 'scout.meilisearch.key' => 'private-key']);
    TaskRun::create([
        'task_key' => 'items.search-reindex', 'name' => 'Rebuild', 'icon' => 'search',
        'scope_type' => TaskScopeType::Global, 'scope_id' => '',
        'trigger' => TaskTrigger::Manual, 'status' => TaskStatus::Completed,
        'parameters' => [], 'result' => ['indexed' => 12], 'finished_at' => now(),
    ]);
    $client = Mockery::mock(Client::class);
    $index = Mockery::mock(Indexes::class);
    $client->shouldReceive('isHealthy')->once()->andReturn(true);
    $client->shouldReceive('version')->once()->andReturn(['pkgVersion' => '1.60.2']);
    $client->shouldReceive('index')->with('test_items')->once()->andReturn($index);
    $index->shouldReceive('stats')->once()->andReturn(['numberOfDocuments' => 12, 'isIndexing' => true, 'fieldDistribution' => ['private-data' => 12]]);
    $this->app->instance(Client::class, $client);

    $system = app(SystemInfoService::class)->snapshot(Request::create('/system-info'));
    $search = collect(collect($system['sections'])->firstWhere('key', 'search')['fields'])->keyBy('key');
    expect(collect($system['sections'])->firstWhere('key', 'search')['icon'])->toBe('selfhst:meilisearch-dark')
        ->and(collect($system['sections'])->firstWhere('key', 'search')['darkIcon'])->toBe('selfhst:meilisearch-light')
        ->and($search['connection']['tone'])->toBe('success')
        ->and($search['index_status']['tone'])->toBe('success')
        ->and($search['search_index']['value'])->toBe('test_items')
        ->and($search['meili_version']['value'])->toBe('1.60.2')
        ->and($search['indexed_documents']['value'])->toBe('12')
        ->and($search['index_activity']['value'])->toBe(__('system_info.indexing'))
        ->and($search['latest_rebuild']['tone'])->toBe('success')
        ->and($search['latest_rebuild_at']['value'])->not->toBe(__('system_info.unknown'))
        ->and(json_encode($system))->not->toContain('private-key', 'private-data');
});

it('distinguishes a reachable search engine with an uncreated index from an empty index', function (): void {
    config(['item_search.driver' => 'meilisearch', 'item_search.index' => 'missing_items', 'scout.meilisearch.key' => 'test-key']);
    $client = Mockery::mock(Client::class);
    $index = Mockery::mock(Indexes::class);
    $client->shouldReceive('isHealthy')->once()->andReturn(true);
    $client->shouldReceive('version')->once()->andReturn(['pkgVersion' => '1.60.2']);
    $client->shouldReceive('index')->with('missing_items')->once()->andReturn($index);
    $index->shouldReceive('stats')->once()->andThrow(new ApiException(new HttpResponse(404), ['code' => 'index_not_found', 'message' => 'private error']));
    $this->app->instance(Client::class, $client);
    $system = app(SystemInfoService::class)->snapshot(Request::create('/system-info'));
    $search = collect(collect($system['sections'])->firstWhere('key', 'search')['fields'])->keyBy('key');
    expect($search['connection']['tone'])->toBe('success')
        ->and($search['index_status']['value'])->toBe(__('system_info.index_missing'))
        ->and($search['indexed_documents']['value'])->toBe(__('system_info.unknown'))
        ->and(json_encode($system))->not->toContain('private error');
});
