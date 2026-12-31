<?php

namespace App\Services\Search;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Meilisearch\Client;
use Meilisearch\Exceptions\ApiException;
use RuntimeException;
use Throwable;

final readonly class EntitySearchIndex
{
    public function __construct(private Client $client) {}

    public function sync(SearchEntity $entity, int $id): void
    {
        $name = $entity->index();
        $this->ensure($name);
        $row = $entity->project($entity->query()->select(['id', ...($entity->global ? [] : ['organization_id'])]))->find($id);
        $index = $this->client->index($name);
        $this->wait($row ? $index->addDocuments([$this->document($entity, $row)], 'id') : $index->deleteDocument($id));
    }

    /** @return array<string,int> */
    public function rebuild(?callable $progress = null): array
    {
        $lock = Cache::lock(config('item_search.locks.entity'), 3600);
        if (! $lock->get()) {
            throw new RuntimeException('Entity search indexing is already in progress.');
        }
        $counts = [];
        try {
            foreach (SearchEntities::all() as $entity) {
                $counts[$entity->key] = $this->rebuildEntity($entity);
                if ($progress !== null) {
                    $progress(array_sum($counts));
                }
            }
        } finally {
            $lock->release();
        }

        return $counts;
    }

    private function rebuildEntity(SearchEntity $entity): int
    {
        $live = $entity->index();
        $temp = $live.'-build-'.Str::lower(Str::random(10));
        $count = 0;
        $this->ensure($live);
        $this->wait($this->client->createIndex($temp, ['primaryKey' => 'id']));
        try {
            $this->configure($temp);
            $entity->project($entity->query()->select(['id', ...($entity->global ? [] : ['organization_id'])]))
                ->chunkById(100, function (Collection $rows) use ($entity, $temp, &$count): void {
                    $this->wait($this->client->index($temp)->addDocuments($rows->map(fn ($row) => $this->document($entity, $row))->all(), 'id'));
                    $count += $rows->count();
                });
            $this->wait($this->client->swapIndexes([[$live, $temp]]));

            return $count;
        } finally {
            try {
                $this->wait($this->client->deleteIndex($temp));
            } catch (Throwable $error) {
                Log::warning('Could not clean temporary entity search index', ['exception' => $error::class]);
            }
        }
    }

    /** @return array<string,mixed> */
    private function document(SearchEntity $entity, Model $row): array
    {
        return [
            'id' => $row->getKey(),
            'organization_id' => $entity->global ? 0 : $row->getAttribute('organization_id'),
            'text' => array_values(array_filter(json_decode($row->getAttribute('search_text'), true, flags: JSON_THROW_ON_ERROR), 'is_string')),
            'revision' => $row->getAttribute('search_revision'),
        ];
    }

    private function ensure(string $name): void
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
        $this->wait($this->client->index($name)->updateSettings([
            'searchableAttributes' => ['text'],
            'displayedAttributes' => ['id', 'revision'],
            'filterableAttributes' => ['organization_id'],
            'typoTolerance' => ['minWordSizeForTypos' => ['oneTypo' => 5, 'twoTypos' => 5], 'disableOnNumbers' => true],
            'searchCutoffMs' => 500,
        ]));
    }

    /** @param array<string,mixed> $task */
    private function wait(array $task): void
    {
        $result = $this->client->waitForTask((int) $task['taskUid'], 30_000, 100);
        if (($result['status'] ?? null) !== 'succeeded') {
            throw new RuntimeException('Meilisearch entity indexing task did not succeed.');
        }
    }
}
