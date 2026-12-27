<?php

use App\Models\Permission;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Jobs\RunBackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRegistry;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRunner;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Fixtures\BackgroundTasksOrganizationFixture;

it('shows the catalog only to authorized viewers and requires create permission to execute', function (): void {
    $viewer = User::factory()->create();
    $this->actingAs($viewer)->get('/background-tasks')->assertForbidden();
    $this->getJson('/background-tasks/data/tasks')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/background-tasks/data/tasks/permissions.sync/runs')->assertNotFound();

    $viewer->globalPermissions()->attach(Permission::create(['name' => 'permissions.view', 'guard_name' => 'web']));
    $this->get('/background-tasks')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('background-tasks/Index')->where('scope.type', 'global')
        ->where('tasks.0.key', 'permissions.sync')->where('tasks.0.can_run', false)
        ->where('tasks.0.schedule_type', 'cron')->has('history.data', 0));
    $this->postJson('/background-tasks/data/tasks/permissions.sync/runs')->assertNotFound();

    $viewer->globalPermissions()->attach(Permission::create(['name' => 'permissions.create', 'guard_name' => 'web']));
    Bus::fake([RunBackgroundTask::class]);
    $this->postJson('/background-tasks/data/tasks/permissions.sync/runs', ['parameters' => ['unexpected' => true]])->assertUnprocessable();
    $response = $this->postJson('/background-tasks/data/tasks/permissions.sync/runs')->assertAccepted()->assertJsonPath('status', 'queued');
    $id = $response->json('id');
    expect($id)->toBeInt()->toBeGreaterThan(1000)->toBeLessThan(9007199254740992);
    Bus::assertDispatched(RunBackgroundTask::class);
    $this->postJson('/background-tasks/data/tasks/permissions.sync/runs')->assertConflict();
    $this->postJson("/background-tasks/data/runs/$id/cancel")->assertNotFound();
    app(TaskRunner::class)->run($id);
    $this->getJson("/background-tasks/data/runs/$id")->assertOk()->assertJsonPath('status', 'completed')
        ->assertJsonPath('progress_percent', 100)->assertJsonMissingPath('parameters');
    expect(TaskRun::findOrFail($id)->result['added'])->toBeGreaterThan(0);
    expect($viewer->globalPermissions()->count())->toBe(2);
    $this->get('/background-tasks')->assertInertia(fn (Assert $page) => $page->has('history.data', 1)->where('history.data.0.status', 'completed'));
    $this->get('/background-tasks?status=failed')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.status', 'failed')->has('history.data', 0)->where('stats.completed', 1));
    $this->get('/background-tasks?status=completed&key=permissions.sync')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.key', 'permissions.sync')->has('history.data', 1));
    $this->get('/background-tasks?key=private.task')->assertNotFound();

});

it('isolates organization operations and does not treat global grants as organizational grants', function (): void {
    config(['background_tasks.tasks' => [BackgroundTasksOrganizationFixture::class], 'background_tasks.schedule.overrides' => []]);
    app()->forgetInstance(TaskRegistry::class);
    $user = User::factory()->create();
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $user->organizations()->attach($first);
    $permission = OrganizationPermission::create(['name' => 'items.view', 'guard_name' => 'web']);
    DB::table('organization_permission_user')->insert(['organization_id' => $first->id, 'user_id' => $user->id, 'permission_id' => $permission->id]);
    $user->globalPermissions()->attach(Permission::create(['name' => 'items.view', 'guard_name' => 'web']));
    $this->actingAs($user);
    $this->get('/background-tasks')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scope.id', (string) $first->id));
    $this->getJson('/background-tasks/data/tasks?scope=organization&scope_id='.$second->id)->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/background-tasks/data/tasks/test.organization/runs', ['scope' => 'organization', 'scope_id' => (string) $second->id])->assertNotFound();
    Bus::fake([RunBackgroundTask::class]);
    $run = $this->postJson('/background-tasks/data/tasks/test.organization/runs', ['scope' => 'organization', 'scope_id' => (string) $first->id])->assertAccepted()->json('id');
    $this->getJson("/background-tasks/data/runs/$run?scope=organization&scope_id=".$second->id)->assertNotFound();
    $this->getJson("/background-tasks/data/runs/$run")->assertNotFound();
    $user->organizations()->detach($first);
    $this->getJson("/background-tasks/data/runs/$run?scope=organization&scope_id=".$first->id)->assertNotFound();
});

it('uses the existing mobile host, bearer token and task authorization boundary', function (): void {
    $user = User::factory()->create();
    $user->globalPermissions()->attach(Permission::create(['name' => 'permissions.view', 'guard_name' => 'web']));
    $path = '/api/v1/background-tasks/tasks';
    $this->getJson('http://localhost'.$path)->assertNotFound();
    $this->getJson('http://api.skrynya.test'.$path)->assertUnauthorized();
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $this->withToken($token)->getJson('http://api.skrynya.test'.$path)->assertOk()->assertJsonPath('data.0.key', 'permissions.sync')->assertJsonMissingPath('pagination')->assertJsonMissingPath('stats')->assertJsonMissingPath('data.0.form')->assertJsonMissingPath('data.0.latest_run');
    $this->getJson('http://api.skrynya.test'.$path.'/permissions.sync')->assertOk()->assertJsonPath('data.key', 'permissions.sync')->assertJsonStructure(['data' => ['form']]);
    $this->getJson('http://api.skrynya.test/api/v1/background-tasks/stats')->assertOk()->assertJsonStructure(['data' => ['tasks']]);
    $this->getJson('http://api.skrynya.test/api/v1/background-tasks/runs')->assertOk()
        ->assertJsonPath('pagination.total', 0)->assertJsonPath('pagination.current_page', 1)
        ->assertJsonPath('pagination.next_page_url', null)->assertJsonMissingPath('current_page');
    $this->postJson('http://api.skrynya.test/api/v1/background-tasks/tasks/permissions.sync/runs')->assertNotFound();
});

it('registers only one scheduled permission synchronization and accepts a calendar RRULE', function (): void {
    $schedule = app(Schedule::class);
    $events = collect($schedule->events())->filter(fn ($event) => str_contains($event->description ?? '', 'permissions'));
    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('*/15 * * * *');
    config(['background_tasks.schedule.overrides' => ['permissions.sync' => "DTSTART:20270101T090000Z\nRRULE:FREQ=DAILY"]]);
    app()->forgetInstance(TaskRegistry::class);
    $task = app(TaskRegistry::class)->get('permissions.sync', TaskScope::global());
    expect($task->scheduleExpression->type()->value)->toBe('rrule');
});

it('does not register or schedule item index reconciliation in PostgreSQL-only mode', function (): void {
    expect(app(TaskRegistry::class)->all())->not->toHaveKey('items.search-reindex');
    $events = collect(app(Schedule::class)->events());
    expect($events->contains(fn ($event) => str_contains($event->description ?? '', 'items.search-reindex') || str_contains($event->command ?? '', 'items:search-reindex')))->toBeFalse();
    expect(config('queue.connections.background-tasks.retry_after'))->toBeGreaterThan(1800);
});
