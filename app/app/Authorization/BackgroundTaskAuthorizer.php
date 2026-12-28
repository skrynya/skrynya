<?php

namespace App\Authorization;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Skrynya\Laravel\BackgroundTasks\Contracts\TaskAuthorizer;
use Skrynya\Laravel\BackgroundTasks\Data\TaskDefinition;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskAction;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskScopeType;
use Skrynya\Laravel\Shortflake\Shortflake;

final readonly class BackgroundTaskAuthorizer implements TaskAuthorizer
{
    public function __construct(private EffectivePermissions $permissions) {}

    public function allows(Authenticatable $user, TaskAction $action, TaskScope $scope, TaskDefinition $task): bool
    {
        if (! $user instanceof User || $task->metadata->scope !== $scope->type) {
            return false;
        }

        // Backup operations require the dedicated controller (including password confirmation).
        if (in_array($task->metadata->key, ['backups.create', 'backups.restore'], true) && $action !== TaskAction::View) {
            return false;
        }

        $permission = $task->permissionFor($action);

        if ($scope->type === TaskScopeType::Global) {
            return $user->globalPermissionSet()->allows($permission);
        }

        $id = filter_var($scope->id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => Shortflake::MAX]]);
        if ($id === false || (string) $id !== $scope->id) {
            return false;
        }

        // EffectivePermissions joins membership and the scoped role/direct grants.
        // Each authorization re-reads the database (including Run, Retry and Cancel).
        return in_array($permission, $this->permissions->organizations($user, [$id])[$id] ?? [], true);
    }
}
