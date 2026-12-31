<?php

namespace App\Tasks;

use App\Authorization\PermissionNames;
use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Search\EntitySearchIndex;
use RuntimeException;
use Skrynya\Laravel\BackgroundTasks\Attributes\BackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Contracts\Task;
use Skrynya\Laravel\BackgroundTasks\Data\TaskResult;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Services\TaskContext;

#[BackgroundTask(
    key: 'entities.search-reindex',
    name: 'global_search.rebuild',
    description: 'global_search.rebuild_description',
    icon: 'search',
    category: 'system',
    schedule: '45 3 * * *',
    cancellable: false,
    timeout: 1800,
    permissions: ['view' => PermissionNames::SETTINGS_VIEW, 'run' => PermissionNames::SETTINGS_EDIT, 'retry' => PermissionNames::SETTINGS_EDIT],
)]
final readonly class RebuildEntitySearchIndexes implements Task
{
    public function __construct(private EntitySearchIndex $index) {}

    public function rules(TaskScope $scope): array
    {
        return [];
    }

    public function execute(TaskContext $context, array $parameters): TaskResult
    {
        if (! ItemSearchCandidates::enabled()) {
            throw new RuntimeException('Meilisearch is disabled.');
        }
        $context->progress(0);
        $counts = $this->index->rebuild(fn (int $count) => $context->progress($count));
        $total = max(1, array_sum($counts));
        $context->progress($total, $total);

        return new TaskResult(['indexed' => array_sum($counts), 'indexes' => $counts]);
    }
}
