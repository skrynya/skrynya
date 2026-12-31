<?php

namespace App\Tasks;

use App\Authorization\PermissionNames;
use App\Models\User;
use App\Services\Backups\BackupArchives;
use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupOperationLock;
use App\Services\Backups\BackupRestorer;
use App\Services\Items\Search\ItemSearchCandidates;
use Skrynya\Laravel\BackgroundTasks\Attributes\BackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Contracts\Task;
use Skrynya\Laravel\BackgroundTasks\Data\TaskResult;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\BackgroundTasks\Services\TaskContext;
use Skrynya\Laravel\BackgroundTasks\Services\TaskDispatcher;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

#[BackgroundTask(key: 'backups.restore', name: 'backup.restore', icon: 'database-zap', category: 'system', retryable: false, cancellable: false, timeout: 1800, permissions: ['view' => PermissionNames::BACKUPS_VIEW, 'run' => PermissionNames::BACKUPS_RESTORE])]
final readonly class RestoreBackup implements Task
{
    public function __construct(private BackupArchives $archives, private BackupRestorer $restorer, private BackupOperationLock $lock) {}

    public function rules(TaskScope $scope): array
    {
        return ['filename' => ['required', 'string', 'max:200'], 'upload' => ['required', 'boolean'], 'sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'], 'encryption_key' => ['nullable', 'string', 'max:1024'], 'restore_media' => ['required', 'boolean'], 'organization_id' => ['nullable', new ShortflakeId], 'remote_media_origin' => ['nullable', 'string', 'max:255']];
    }

    public function execute(TaskContext $context, #[\SensitiveParameter] array $parameters): TaskResult
    {
        $run = TaskRun::query()->findOrFail($context->runId);
        try {
            $actorId = $run->getAttribute('actor_id');
            $actor = is_numeric($actorId) ? User::query()->find((int) $actorId) : null;
            if (! $actor || ! $actor->globalPermissionSet()->allows(PermissionNames::BACKUPS_VIEW, PermissionNames::BACKUPS_RESTORE)) {
                throw new BackupFailure('permission_denied');
            }
            $context->progress(0);
            $result = $this->lock->run(function () use ($parameters, $actor) {
                if (! hash_equals($parameters['sha256'], $this->archives->hash($parameters['filename'], $parameters['upload']))) {
                    throw new BackupFailure('invalid_archive');
                }

                return $this->restorer->restore($this->archives->path($parameters['filename'], $parameters['upload']), $parameters['encryption_key'] ?? null, $actor->id, $parameters['restore_media'], isset($parameters['organization_id']) ? (int) $parameters['organization_id'] : null, $parameters['remote_media_origin'] ?? null);
            });
            if (ItemSearchCandidates::enabled()) {
                try {
                    app(TaskDispatcher::class)->dispatch('items.search-reindex', TaskScope::global(), actorId: (string) $actor->id);
                    app(TaskDispatcher::class)->dispatch('entities.search-reindex', TaskScope::global(), actorId: (string) $actor->id);
                    $result['reindex_queued'] = true;
                } catch (\Throwable) {
                    $result['reindex_queued'] = false;
                }
            }
            $context->progress(1, 1);

            return new TaskResult($result);
        } catch (BackupFailure $error) {
            $context->progress(0, null, $error->localized());
            throw $error;
        } finally {
            $run->forceFill(['parameters' => []])->saveQuietly();
            if ($parameters['upload']) {
                $this->archives->delete($parameters['filename'], true);
            }
        }
    }
}
