<?php

namespace App\Jobs;

use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Search\EntitySearchIndex;
use App\Services\Search\SearchEntities;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;

final class RefreshEntitySearchIndex implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 125;

    public int $maxExceptions = 5;

    public int $backoff = 30;

    public int $timeout = 55;

    public int $uniqueFor = 600;

    public function __construct(public string $entity, public int $id) {}

    public function uniqueId(): string
    {
        return $this->entity.':'.$this->id;
    }

    public function handle(EntitySearchIndex $index): void
    {
        if (! ItemSearchCandidates::enabled() || ! ($entity = SearchEntities::all()[$this->entity] ?? null)) {
            return;
        }
        $lock = Cache::lock(config('item_search.locks.entity'), 90);
        if (! $lock->get()) {
            $this->release(30);

            return;
        }
        try {
            $index->sync($entity, $this->id);
        } finally {
            $lock->release();
        }
    }
}
