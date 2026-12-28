<?php

namespace App\Tasks;

use App\Authorization\PermissionNames;
use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\ItemSearchIndex;
use RuntimeException;
use Skrynya\Laravel\BackgroundTasks\Attributes\BackgroundTask;
use Skrynya\Laravel\BackgroundTasks\Contracts\Task;
use Skrynya\Laravel\BackgroundTasks\Data\TaskResult;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Services\TaskContext;

#[BackgroundTask(
    key: 'items.search-reindex',
    name: 'background_tasks.rebuild_item_search.name',
    description: 'background_tasks.rebuild_item_search.description',
    icon: 'search',
    category: 'system',
    schedule: '30 3 * * *',
    cancellable: false,
    timeout: 1800,
    permissions: [
        'view' => PermissionNames::SETTINGS_VIEW,
        'run' => PermissionNames::SETTINGS_EDIT,
        'retry' => PermissionNames::SETTINGS_EDIT,
    ],
)]
final readonly class RebuildItemSearchIndex implements Task
{
    public function __construct(private ItemSearchIndex $index) {}

    public function rules(TaskScope $scope): array
    {
        return [];
    }

    public function execute(TaskContext $context, array $parameters): TaskResult
    {
        if (! ItemSearchCandidates::enabled()) {
            throw new RuntimeException('Meilisearch item search is disabled.');
        }

        $context->progress(0);
        $count = $this->index->rebuild(fn (int $indexed) => $context->progress($indexed));
        $context->progress(max(1, $count), max(1, $count));

        return new TaskResult(['indexed' => $count]);
    }
}
