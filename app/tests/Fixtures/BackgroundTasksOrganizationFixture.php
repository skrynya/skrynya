<?php

namespace Tests\Fixtures;

use Skrynya\Laravel\BackgroundTasks\Attributes\BackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Contracts\Task;
use Skrynya\Laravel\BackgroundTasks\Data\TaskResult;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskScopeType;
use Skrynya\Laravel\BackgroundTasks\Services\TaskContext;

#[BackgroundTask(key: 'test.organization', name: 'Organization task', scope: TaskScopeType::Organization, permission: 'items.view')]
final class BackgroundTasksOrganizationFixture implements Task
{
    public function rules(TaskScope $scope): array
    {
        return [];
    }

    public function execute(TaskContext $context, array $parameters): TaskResult
    {
        return new TaskResult;
    }
}
