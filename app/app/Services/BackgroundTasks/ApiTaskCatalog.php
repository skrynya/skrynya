<?php

namespace App\Services\BackgroundTasks;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Skrynya\Laravel\BackgroundTasks\Data\TaskDefinition;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskAction;
use Skrynya\Laravel\BackgroundTasks\Enums\TaskScopeType;
use Skrynya\Laravel\BackgroundTasks\Exceptions\TaskNotFoundException;
use Skrynya\Laravel\BackgroundTasks\Services\TaskAccess;
use Skrynya\Laravel\BackgroundTasks\Services\TaskDirectory;
use Skrynya\Laravel\BackgroundTasks\Services\TaskInput;
use Skrynya\Laravel\BackgroundTasks\Services\TaskRegistry;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ApiTaskCatalog
{
    public function __construct(private TaskRegistry $registry, private TaskAccess $access, private TaskInput $input, private TaskDirectory $directory) {}

    /** @return array<array-key,mixed> */
    public function list(Request $request): array
    {
        $scope = $this->scope($request);
        $user = $request->user();
        $tasks = [];
        foreach ($this->registry->all() as $task) {
            if ($this->access->allows($user, TaskAction::View, $scope, $task)) {
                $tasks[] = $this->present($user, $scope, $task);
            }
        }

        return $tasks;
    }

    /** @return array<array-key,mixed> */
    public function detail(Request $request, string $key): array
    {
        $scope = $this->scope($request);
        $user = $request->user();
        try {
            $task = $this->registry->get($key, $scope);
            $this->access->require($user, TaskAction::View, $scope, $task);
        } catch (TaskNotFoundException) {
            abort(404);
        }

        return $this->present($user, $scope, $task, detail: true);
    }

    /** @return array<string,mixed> */
    public function stats(Request $request): array
    {
        return $this->directory->stats($request->user(), $this->scope($request));
    }

    private function scope(Request $request): TaskScope
    {
        $data = $request->validate(['scope' => ['nullable', Rule::enum(TaskScopeType::class)], 'scope_id' => ['nullable', 'string', new ShortflakeId]]);
        try {
            return new TaskScope(TaskScopeType::from($data['scope'] ?? 'global'), $data['scope_id'] ?? null);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['scope' => __('api.validation_failed')]);
        }
    }

    /** @return array<string,mixed> */
    private function present(Authenticatable $user, TaskScope $scope, TaskDefinition $task, bool $detail = false): array
    {
        $canRun = $task->metadata->manual && $this->access->allows($user, TaskAction::Run, $scope, $task);
        $nextRun = $task->schedule !== null && config('background_tasks.schedule.enabled')
            && ($scope->type === TaskScopeType::Global || config('background_tasks.schedule.scopes') !== null)
            ? $task->scheduleExpression?->nextAfter(now())?->format(DATE_ATOM) : null;
        $data = [...$task->description(), 'next_run_at' => $nextRun, 'capabilities' => ['canRun' => $canRun]];
        if ($detail) {
            $data['form'] = $canRun ? $this->input->form($task, $scope, $user) : null;
        } else {
            unset($data['description']);
        }

        return $data;
    }
}
