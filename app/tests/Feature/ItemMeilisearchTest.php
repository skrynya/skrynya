<?php

use App\Authorization\PermissionSet;
use App\Jobs\RefreshItemSearchIndex;
use App\Models\Items\Brand;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Permission;
use App\Models\User;
use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\ItemSearchDocuments;
use App\Services\Items\Search\ItemSearchIndex;
use App\Services\Organizations\OrganizationWriter;
use App\Services\SystemInfo\SearchDiagnostics;
use App\Tasks\RebuildItemSearchIndex;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Scout\EngineManager;
use Meilisearch\Client;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskStatus;
use Skrynya\Laravel\BackgroundTasks\Jobs\RunBackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRegistry;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRunner;
use Skrynya\Laravel\BackgroundTasks\Services\TaskScheduleRegistrar;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

it('indexes private scoped items and only returns fresh, authorized fuzzy matches from real Meilisearch', function () {
    $host = getenv('MEILI_TEST_HOST');
    $key = getenv('MEILI_TEST_KEY');
    if (! is_string($host) || ! is_string($key)) {
        $this->markTestSkipped('Requires a dedicated isolated Meilisearch test service.');
    }
    $user = User::factory()->create();
    foreach (['items.view', 'custom_attributes.view', 'brands.view'] as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Search local']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['items.view', 'custom_attributes.view', 'brands.view'])->pluck('id'));
    $foreign = Organization::create(['name' => 'Search foreign']);
    $attribute = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'select', 'options' => ['Copper', 'Steel'], 'translations' => ['uk' => ['options' => ['Copper' => 'Мідь']]]]);
    // Active searchable fields may be absent in every indexed document.
    // A user with custom_attributes.view must still get name and brand fuzzy matches.
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Unused attribute', 'code' => 'unused_searchable', 'type' => 'text', 'is_active' => true, 'is_searchable' => true]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Confidential', 'code' => 'secret', 'type' => 'text', 'is_searchable' => false]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Reserved batch', 'code' => 'batch_number', 'type' => 'text']);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Apple', 'translations' => ['uk' => ['name' => 'Яблуко']]]);
    $foreignBrand = Brand::forceCreate(['organization_id' => $foreign->id, 'name' => 'Apple']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'brand_id' => $brand->id, 'extra' => ['material' => 'Copper', 'secret' => 'Confidential', 'batch_number' => 'HiddenReservedValue']]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Spare', 'extra' => ['material' => 'Steel']]);
    Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Cable', 'brand_id' => $foreignBrand->id]);
    config([
        'item_search.driver' => 'meilisearch',
        'item_search.index' => 'skrynya-item-test-'.bin2hex(random_bytes(4)),
        'scout.meilisearch.host' => $host,
        'scout.meilisearch.key' => $key,
    ]);
    app()->forgetInstance(Client::class);
    app(EngineManager::class)->forgetDrivers();
    $index = app(ItemSearchIndex::class);
    $docs = app(ItemSearchDocuments::class);
    $matches = fn (PermissionSet $rights, string $term) => (new ItemSearchCandidates($docs))->ids($org, $rights, $term);
    $public = new PermissionSet(['items.view']);
    $private = new PermissionSet(['items.view', 'custom_attributes.view', 'brands.view']);

    // Run the real rebuild through the installed Background Tasks lifecycle.
    config(['background_tasks.tasks' => [...config('background_tasks.tasks'), RebuildItemSearchIndex::class]]);
    app()->forgetInstance(TaskRegistry::class);
    $registry = app(TaskRegistry::class);
    $definition = $registry->get('items.search-reindex', TaskScope::global());
    $schedule = new Schedule;
    $registrar = app(TaskScheduleRegistrar::class);
    $registrar->register($schedule);
    $events = collect($schedule->events())->filter(fn ($event) => $event->description === 'background-tasks:items.search-reindex');
    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('30 3 * * *');

    Bus::fake([RunBackgroundTask::class, RefreshItemSearchIndex::class]);
    $registrar->dispatch($definition);
    $run = TaskRun::query()->where('task_key', 'items.search-reindex')->sole();
    expect($run->status)->toBe(TaskStatus::Queued)->and($run->trigger->value)->toBe('scheduled');
    Bus::assertDispatched(RunBackgroundTask::class);
    app(TaskRunner::class)->run($run->id);
    $run->refresh();
    expect($run->status)->toBe(TaskStatus::Completed)
        ->and($run->result)->toBe(['indexed' => 3])
        ->and($run->progress_current)->toBe(3)
        ->and($run->progress_total)->toBe(3);

    $this->actingAs($user)->postJson('/background-tasks/data/tasks/items.search-reindex/runs')->assertNotFound();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'settings.view', 'guard_name' => 'web']));
    $this->getJson('/background-tasks/data/tasks')->assertOk()->assertJsonFragment(['key' => 'items.search-reindex', 'can_run' => false]);
    $this->postJson('/background-tasks/data/tasks/items.search-reindex/runs')->assertNotFound();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'settings.edit', 'guard_name' => 'web']));
    $manual = $this->postJson('/background-tasks/data/tasks/items.search-reindex/runs')->assertAccepted()->json('id');
    $this->postJson('/background-tasks/data/tasks/items.search-reindex/runs')->assertConflict();
    app(TaskRunner::class)->run($manual);
    $this->getJson("/background-tasks/data/runs/{$manual}")->assertOk()->assertJsonPath('status', 'completed')->assertJsonPath('result.indexed', 3);

    expect($matches($public, 'cabel'))->toBe([$item->id])
        ->and($matches($private, 'coppr'))->toBe([$item->id])
        ->and($matches($public, 'coppr'))->toBe([])
        ->and($matches($private, 'Confidential'))->toBe([])
        ->and($matches($private, 'HiddenReservedValue'))->toBe([])
        ->and($matches($private, 'мідь'))->toBe([$item->id])
        ->and($matches($private, 'appel'))->toBe([$item->id])
        ->and($matches($private, 'aplle'))->toBe([$item->id])
        ->and($matches($private, 'bpple'))->toBe([$item->id])
        ->and($matches($private, 'яблуко'))->toBe([$item->id])
        ->and($matches($public, 'appel'))->toBe([]);

    $brandOnly = new PermissionSet(['items.view', 'brands.view']);
    expect($matches($brandOnly, 'appel'))->toBe([$item->id]);
    $this->actingAs($user)->get('/items/'.$org->id.'?search=appel')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $item->id));
    $this->get('/items/'.$org->id.'?'.http_build_query(['search' => 'фззду']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->get('/items/'.$org->id.'?search=bpple')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $brand->update(['name' => 'Samsung', 'translations' => []]);
    Bus::assertDispatched(RefreshItemSearchIndex::class, fn ($job) => $job->organizationId === $org->id && $job->brandId === $brand->id);
    expect($matches($brandOnly, 'appel'))->toBe([]);
    $this->get('/items/'.$org->id.'?search=samsung')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $index->sync($org->id, [$item->id]);
    expect($matches($brandOnly, 'samsng'))->toBe([$item->id])
        ->and($matches($public, 'samsng'))->toBe([]);
    $item->update(['brand_id' => null]);
    Bus::assertDispatched(RefreshItemSearchIndex::class, fn ($job) => $job->organizationId === $org->id && $job->itemIds === [$item->id]);
    expect($matches($brandOnly, 'samsng'))->toBe([]);
    $index->sync($org->id, [$item->id]);

    $this->actingAs($user)->get('/items/'.$org->id.'?search=cabel')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $item->id));
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken)
        ->getJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items?search=coppr')
        ->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.id', $item->id);

    // Revoking searchability is effective immediately even before indexing jobs run.
    $attribute->update(['is_searchable' => false]);
    expect($matches($private, 'coppr'))->toBe([]);
    $item->update(['name' => 'Different product']);
    expect($matches($public, 'cabel'))->toBe([]);
    $index->sync($org->id, [$item->id]);
    expect($matches($public, 'differnt'))->toBe([$item->id]);
    $item->delete();
    $index->sync($org->id, [$item->id]);
    expect($matches($public, 'differnt'))->toBe([]);

    // With no values for any custom definition, the wildcard must not break base search.
    Item::query()->forOrganization($org)->where('name', 'Spare')->delete();
    $newItem = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Headphone', 'brand_id' => $brand->id]);
    expect($index->rebuild())->toBe(2);
    expect($matches($private, 'samsng'))->toBe([$newItem->id]);
    $diagnostics = app(SearchDiagnostics::class)->snapshot('connected');
    expect($diagnostics['status'])->toBe('connected')
        ->and($diagnostics['indexStatus'])->toBe('ready')
        ->and($diagnostics['documents'])->toBe(2);
    $this->withoutToken()->actingAs($user, 'web')->get(rtrim(config('app.url'), '/').'/items/'.$org->id.'?search=samsng')
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $newItem->id));
});
