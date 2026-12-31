<?php

namespace App\Services\BackgroundTasks;

use App\Models\User;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskAction;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskStatus;
use Skrynya\Laravel\BackgroundTasks\Services\TaskAccess;
use Skrynya\Laravel\BackgroundTasks\Services\TaskDirectory;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRegistry;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class BackgroundTaskPage
{
    public function __construct(
        private OrganizationContext $organizations,
        private TaskRegistry $registry,
        private TaskAccess $access,
        private TaskDirectory $directory,
    ) {}

    public function visible(User $user, TaskScope $scope): bool
    {
        foreach ($this->registry->all() as $task) {
            if ($this->access->allows($user, TaskAction::View, $scope, $task)) {
                return true;
            }
        }

        return false;
    }

    public function canView(User $user, ?Organization $organization): bool
    {
        return $this->visible($user, TaskScope::global())
            || ($organization !== null && $this->visible($user, TaskScope::organization($organization->id)));
    }

    /** @return array<string,mixed> */
    public function props(Request $request, User $user): array
    {
        $organization = $this->organizations->current($request, $this->organizations->memberships($user));
        $scopes = [];
        if ($this->visible($user, TaskScope::global())) {
            $scopes['global'] = TaskScope::global();
        }
        if ($organization !== null && $this->visible($user, TaskScope::organization($organization->id))) {
            $scopes['organization'] = TaskScope::organization($organization->id);
        }
        abort_if($scopes === [], 403);

        $input = $request->validate([
            'scope' => ['nullable', 'in:global,organization'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'key' => ['nullable', 'string', 'max:120'],
        ]);
        $selected = $input['scope'] ?? array_key_first($scopes);
        abort_unless(isset($scopes[$selected]), 403);
        $scope = $scopes[$selected];
        $tasks = $this->directory->catalog($user, $scope);
        $key = $input['key'] ?? null;
        abort_if($key !== null && ! in_array($key, array_column($tasks, 'key'), true), 404);
        $status = isset($input['status']) ? TaskStatus::from($input['status']) : null;

        return [
            'scope' => $scope->toArray(),
            'availableScopes' => array_keys($scopes),
            'organizationName' => $organization?->name,
            'iconCopy' => __('onboarding_preview.icon_picker'),
            'tasks' => $tasks,
            'filters' => ['key' => $key, 'status' => $status?->value],
            'stats' => $this->directory->stats($user, $scope),
            'history' => $this->directory->history($user, $scope, $key, $status, 20),
        ];
    }
}
