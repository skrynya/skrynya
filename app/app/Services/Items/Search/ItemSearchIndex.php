<?php

namespace App\Services\Items\Search;

use App\Models\Items\IndexedItem;
use App\Models\Items\Item;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Meilisearch\Client;
use Meilisearch\Exceptions\ApiException;
use RuntimeException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Throwable;

final readonly class ItemSearchIndex
{
    public const LOCK = 'skrynya-item-search-index';

    public const BATCH = 100;

    public function __construct(private Client $client, private ItemSearchDocuments $documents) {}

    /** @param list<int> $ids */
    public function sync(int $organizationId, array $ids): void
    {
        $index = $this->client->index(config('item_search.index'));
        $organization = Organization::query()->find($organizationId);
        if ($organization === null) {
            $this->deleteOrganization($organizationId);

            return;
        }
        $items = $this->documents->query($organization)->whereKey($ids)->get();
        $this->write($index->getUid(), $items, $organization);
        $missing = array_values(array_diff($ids, $items->modelKeys()));
        if ($missing !== []) {
            // Shortflake keys are globally unique, but deletion still uses the organization scope.
            $this->wait($index->deleteDocuments(['filter' => 'organization_id = '.$organizationId.' AND id IN ['.implode(',', $missing).']']));
        }
    }

    public function deleteOrganization(int $id): void
    {
        $index = $this->client->index(config('item_search.index'));
        try {
            $this->wait($index->deleteDocuments(['filter' => 'organization_id = '.$id]));
        } catch (ApiException $error) {
            if ($error->errorCode !== 'index_not_found') {
                throw $error;
            }
        }
    }

    /**
     * Rebuild in a temporary index, then atomically swap it into service.
     * Concurrent incremental jobs acquire the same lock and retry after this completes.
     *
     * @param  (callable(int): void)|null  $progress
     */
    public function rebuild(?callable $progress = null): int
    {
        $lock = Cache::lock(self::LOCK, 3600);
        if (! $lock->get()) {
            throw new RuntimeException('Item search indexing is already in progress.');
        }
        $live = config('item_search.index');
        $temporary = $live.'-build-'.Str::lower(Str::random(10));
        $created = false;
        $count = 0;
        try {
            $this->ensureIndex($live);
            $this->wait($this->client->createIndex($temporary, ['primaryKey' => 'id']));
            $created = true;
            $this->configure($temporary);
            Organization::query()->select('id')->chunkById(100, function (Collection $organizations) use ($temporary, &$count, $progress): void {
                foreach ($organizations as $org) {
                    $definitions = $this->documents->definitions($org);
                    $this->documents->query($org)->chunkById(self::BATCH, function (Collection $items) use ($temporary, $definitions, &$count, $progress): void {
                        $this->wait($this->client->index($temporary)->addDocuments($this->documents->batch($items, $definitions), 'id'));
                        $count += $items->count();
                        if ($progress !== null) {
                            $progress($count);
                        }
                    });
                }
            });
            $this->wait($this->client->swapIndexes([[$live, $temporary]]));

            return $count;
        } finally {
            if ($created) {
                try {
                    $this->wait($this->client->deleteIndex($temporary));
                } catch (Throwable $error) {
                    Log::warning('Could not clean temporary item search index', ['exception' => $error::class]);
                }
            }
            $lock->release();
        }
    }

    /** @param Collection<int,Item> $items */
    private function write(string $index, Collection $items, Organization $org): void
    {
        $this->ensureIndex($index);
        if ($items->isNotEmpty()) {
            $this->wait($this->client->index($index)->addDocuments($this->documents->batch($items, $this->documents->definitions($org)), 'id'));
        }
    }

    private function ensureIndex(string $name): void
    {
        try {
            $this->client->getIndex($name);
        } catch (ApiException $error) {
            if ($error->errorCode !== 'index_not_found') {
                throw $error;
            }
            $this->wait($this->client->createIndex($name, ['primaryKey' => 'id']));
            $this->configure($name);
        }
    }

    private function configure(string $name): void
    {
        $settings = config('scout.meilisearch.index-settings')[IndexedItem::class];
        $this->wait($this->client->index($name)->updateSettings($settings));
    }

    /** @param array<string,mixed> $task */
    private function wait(array $task): void
    {
        $result = $this->client->waitForTask((int) $task['taskUid'], 30_000, 100);
        if (($result['status'] ?? null) !== 'succeeded') {
            throw new RuntimeException('Meilisearch indexing task did not succeed.');
        }
    }
}
