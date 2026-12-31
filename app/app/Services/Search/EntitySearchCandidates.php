<?php

namespace App\Services\Search;

use App\Services\Items\Search\ItemSearchCandidates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Meilisearch\Client;
use Meilisearch\Contracts\SearchQuery;
use Throwable;

final readonly class EntitySearchCandidates
{
    // Meilisearch's default maxTotalHits is 1000. Do not mistake capped matches for complete counts.
    public const COMPLETE_LIMIT = 1000;

    public function __construct(private Client $client) {}

    /**
     * @param  array<string,SearchEntity>  $entities
     * @param  list<string>  $terms
     * @return array<string,array<int,string>>
     */
    public function hits(array $entities, ?int $org, array $terms, int $limit = 24, bool $requireComplete = false): array
    {
        if (! ItemSearchCandidates::enabled()) {
            return [];
        }
        $queries = [];
        $keys = [];
        foreach ($entities as $entity) {
            $keys[$entity->index()] = $entity->key;
            foreach ($terms as $term) {
                if (! preg_match('/\p{L}/u', $term) || strpbrk($term, '%_\\') !== false) {
                    continue;
                }
                $query = (new SearchQuery)->setIndexUid($entity->index())->setQuery($term)
                    ->setFilter(['organization_id = '.($entity->global ? 0 : $org)])
                    ->setAttributesToRetrieve(['id', 'revision'])->setMatchingStrategy('all');
                $queries[] = $requireComplete
                    ? $query->setPage(1)->setHitsPerPage(max(1, min($limit, self::COMPLETE_LIMIT)))
                    : $query->setLimit(max(1, $limit));
            }
        }
        if ($queries === []) {
            return [];
        }
        try {
            $hits = [];
            $truncated = [];
            foreach ($this->client->multiSearch($queries)['results'] ?? [] as $result) {
                $key = $keys[$result['indexUid']] ?? null;
                if ($key === null) {
                    continue;
                }
                $total = (int) ($result['totalHits'] ?? $result['estimatedTotalHits'] ?? $limit);
                if ($requireComplete && ($total >= min($limit, self::COMPLETE_LIMIT) || count($result['hits'] ?? []) < $total)) {
                    $truncated[$key] = true;

                    continue;
                }
                foreach ($result['hits'] ?? [] as $hit) {
                    if (is_numeric($hit['id'] ?? null) && is_string($hit['revision'] ?? null)) {
                        $hits[$key][(int) $hit['id']] = $hit['revision'];
                    }
                }
            }

            return array_diff_key($hits, $truncated);
        } catch (Throwable $error) {
            Log::warning('Entity search index unavailable; using PostgreSQL', ['exception' => $error::class]);

            return [];
        }
    }

    /**
     * Preserve search ranking while rejecting stale or foreign records in a scoped query.
     *
     * @param  Builder<Model>  $base
     * @param  array<int,string>  $hits
     * @return list<int>
     */
    public function verifiedIds(SearchEntity $entity, Builder $base, array $hits): array
    {
        if ($hits === []) {
            return [];
        }
        $fresh = $entity->project((clone $base)->withoutEagerLoads()->select('id'))->whereKey(array_keys($hits))->get()->keyBy('id');

        return array_keys(array_filter($hits, fn (string $revision, int $id) => $fresh->has($id) && $fresh[$id]->getAttribute('search_revision') === $revision, ARRAY_FILTER_USE_BOTH));
    }
}
