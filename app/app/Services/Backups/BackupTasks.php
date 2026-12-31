<?php

namespace App\Services\Backups;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Exceptions\TaskConflictException;
use Skrynya\Laravel\BackgroundTasks\Exceptions\TaskUnavailableException;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskDispatcher;

final readonly class BackupTasks
{
    public function __construct(private TaskDispatcher $dispatcher) {}

    /** @return Collection<int, array{id: int, key: string, status: string, message: ?string, created_at: mixed, result: array<string, mixed>|null}> */
    public function recent(): Collection
    {
        return TaskRun::query()
            ->forScope(TaskScope::global())
            ->whereIn('task_key', ['backups.create', 'backups.restore'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (TaskRun $run) => [
                'id' => $run->id,
                'key' => $run->task_key,
                'status' => $run->status->value,
                'message' => $run->message,
                'created_at' => $run->getAttribute('created_at')?->toISOString(),
                'result' => $run->result,
            ]);
    }

    /** @param array<string,mixed> $data */
    public function dispatch(string $key, #[\SensitiveParameter] array $data, User $user): TaskRun
    {
        try {
            return $this->dispatcher->dispatch($key, TaskScope::global(), $data, (string) $user->id);
        } catch (TaskConflictException) {
            throw ValidationException::withMessages(['operation' => __('backup.errors.busy')]);
        } catch (TaskUnavailableException) {
            throw ValidationException::withMessages(['operation' => __('backup.errors.unavailable')]);
        }
    }
}
