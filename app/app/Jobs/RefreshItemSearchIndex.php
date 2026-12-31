<?php

namespace App\Jobs;

use App\Models\Items\Item;
use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\ItemSearchIndex;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Skrynya\Laravel\Organizations\Models\Organization;

final class RefreshItemSearchIndex implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 125;

    public int $maxExceptions = 5;

    public int $backoff = 30;

    public int $timeout = 55;

    public int $uniqueFor = 600;

    public ?int $brandId = null;

    /** @param list<int>|null $itemIds */
    public function __construct(public ?int $organizationId, public ?array $itemIds = null, ?int $brandId = null)
    {
        $this->brandId = $brandId;
    }

    public function uniqueId(): string
    {
        return ($this->organizationId ?? 'all').':'.($this->brandId !== null ? 'brand:'.$this->brandId : ($this->itemIds === null ? 'all' : implode(',', $this->itemIds)));
    }

    public function handle(ItemSearchIndex $index): void
    {
        if (! ItemSearchCandidates::enabled()) {
            return;
        }
        if ($this->organizationId === null) {
            Organization::query()->select('id')->chunkById(100, function (Collection $orgs): void {
                foreach ($orgs as $org) {
                    self::dispatch($org->id);
                }
            });

            return;
        }

        if ($this->itemIds === null && Organization::query()->whereKey($this->organizationId)->exists()) {
            Item::query()->where('organization_id', $this->organizationId)
                ->when($this->brandId !== null, fn ($query) => $query->where('brand_id', $this->brandId))
                ->select('id')->chunkById(ItemSearchIndex::BATCH, function (Collection $items): void {
                    self::dispatch($this->organizationId, array_values($items->modelKeys()));
                });

            return;
        }

        $lock = Cache::lock(config('item_search.locks.item'), 90);
        if (! $lock->get()) {
            $this->release(30);

            return;
        }
        try {
            if ($this->itemIds === null) {
                $index->deleteOrganization($this->organizationId);
            } else {
                $index->sync($this->organizationId, $this->itemIds);
            }
        } finally {
            $lock->release();
        }
    }
}
