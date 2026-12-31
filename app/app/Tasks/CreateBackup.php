<?php

namespace App\Tasks;

use App\Authorization\PermissionNames;
use App\Models\User;
use App\Services\Backups\BackupExporter;
use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupOperationLock;
use Skrynya\Laravel\BackgroundTasks\Attributes\BackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Contracts\Task;
use Skrynya\Laravel\BackgroundTasks\Data\TaskResult;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskContext;

#[BackgroundTask(key: 'backups.create', name: 'backup.create', icon: 'database-backup', category: 'system', retryable: false, cancellable: false, timeout: 1800, permissions: ['view' => PermissionNames::BACKUPS_VIEW, 'run' => PermissionNames::BACKUPS_CREATE])]
final readonly class CreateBackup implements Task
{
    public function __construct(private BackupExporter $exporter, private BackupOperationLock $lock) {}

    public function rules(TaskScope $scope): array
    {
        return ['name' => ['nullable', 'string', 'max:80'], 'note' => ['nullable', 'string', 'max:1000'], 'include_media' => ['required', 'boolean'], 'encryption_key' => ['nullable', 'string', 'max:1024']];
    }

    public function execute(TaskContext $context, #[\SensitiveParameter] array $parameters): TaskResult
    {
        $run = TaskRun::query()->findOrFail($context->runId);
        try {
            $actorId = $run->getAttribute('actor_id');
            $actor = is_numeric($actorId) ? User::query()->find((int) $actorId) : null;
            if (! $actor || ! $actor->globalPermissionSet()->allows(PermissionNames::BACKUPS_VIEW, PermissionNames::BACKUPS_CREATE)) {
                throw new BackupFailure('permission_denied');
            }
            $context->progress(0);
            $result = $this->lock->run(fn () => $this->exporter->create($parameters['name'] ?? null, $parameters['note'] ?? null, $parameters['include_media'], $parameters['encryption_key'] ?? null, $actor->id));
            $context->progress(1, 1);

            return new TaskResult($result);
        } catch (BackupFailure $error) {
            $context->progress(0, null, $error->localized());
            throw $error;
        } finally {
            $run->forceFill(['parameters' => []])->saveQuietly();
        }
    }
}
