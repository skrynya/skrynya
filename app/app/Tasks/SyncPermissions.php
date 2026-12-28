<?php

namespace App\Tasks;

use App\Authorization\PermissionNames;
use Skrynya\Laravel\BackgroundTasks\Attributes\BackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Contracts\Task;
use Skrynya\Laravel\BackgroundTasks\Data\TaskResult;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Services\TaskContext;
use Skrynya\Laravel\Permissions\Jobs\SyncPermissionsJob;
use Skrynya\Laravel\Permissions\Services\PermissionSynchronizer;

#[BackgroundTask(
    key: 'permissions.sync',
    name: 'background_tasks.sync_permissions.name',
    description: 'background_tasks.sync_permissions.description',
    icon: 'shield-check',
    category: 'system',
    schedule: '*/15 * * * *',
    cancellable: false,
    timeout: 60,
    permissions: [
        'view' => PermissionNames::PERMISSIONS_VIEW,
        'run' => PermissionNames::PERMISSIONS_CREATE,
        'retry' => PermissionNames::PERMISSIONS_CREATE,
    ],
)]
final readonly class SyncPermissions implements Task
{
    public function __construct(private PermissionSynchronizer $synchronizer) {}

    public function rules(TaskScope $scope): array
    {
        return [];
    }

    public function execute(TaskContext $context, array $parameters): TaskResult
    {
        $context->progress(0, 1);
        $count = (new SyncPermissionsJob)->handle($this->synchronizer);
        $context->progress(1, 1);

        return new TaskResult(['added' => $count]);
    }
}
