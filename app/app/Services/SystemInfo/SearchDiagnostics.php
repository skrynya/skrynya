<?php

namespace App\Services\SystemInfo;

use App\Services\Items\Search\ItemSearchCandidates;
use DateTimeInterface;
use Skrynya\Laravel\BackgroundTasks\Data\TaskScope;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe;
use Throwable;

/** Read only the configured item index, never documents, keys, or connection URLs. */
final class SearchDiagnostics
{
    /** @return array{driver:string,status:string,version:?string,index:?string,indexStatus:?string,documents:?int,indexing:?bool,rebuildStatus:?string,rebuildAt:?string} */
    public function snapshot(string $databaseStatus): array
    {
        $usesMeili = config('item_search.driver') === 'meilisearch';
        $result = [
            'driver' => $usesMeili ? 'Meilisearch' : 'PostgreSQL',
            'status' => $usesMeili ? 'unavailable' : $databaseStatus,
            'version' => null,
            'index' => $usesMeili ? (string) config('item_search.index') : null,
            'indexStatus' => $usesMeili ? 'unknown' : null,
            'documents' => null,
            'indexing' => null,
            'rebuildStatus' => null,
            'rebuildAt' => null,
        ];
        if (! $usesMeili) {
            return $result;
        }

        try {
            $run = TaskRun::query()->forScope(TaskScope::global())->where('task_key', 'items.search-reindex')
                ->latest('id')->first(['status', 'created_at', 'finished_at']);
            if ($run !== null) {
                $result['rebuildStatus'] = $run->status->value;
                $date = $run->finished_at ?? $run->getAttribute('created_at');
                $result['rebuildAt'] = $date instanceof DateTimeInterface ? $date->format('Y-m-d H:i:s T') : null;
            }
        } catch (Throwable) {
            // History is advisory; it cannot block live diagnostics.
        }

        if (! ItemSearchCandidates::enabled()) {
            return $result;
        }
        try {
            $info = app(MeilisearchProbe::class)->inspect($result['index']);
            $result['status'] = $info->service->status->value;
            $result['version'] = $info->service->version;
            $result['indexStatus'] = $info->index?->status->value ?? 'unknown';
            $result['documents'] = $info->index?->documents;
            $result['indexing'] = $info->index?->indexing;
        } catch (Throwable) {
            // Invalid configuration or an unavailable probe must not break the page.
        }

        return $result;
    }
}
