<?php

namespace App\Services\Search;

use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\SearchKeyboardLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fuzzy IDs augment literal SQL matching; never replace its authorization or filters. */
final class DirectorySearch
{
    /** @var array<string, list<int>> */
    private array $memo = [];

    public function __construct(private readonly EntitySearchCandidates $candidates) {}

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public static function apply(Builder $query, string $term, ?int $org = null): Builder
    {
        if ($term === '') {
            return $query;
        }
        $entity = SearchEntities::forModel($query->getModel()::class);
        if ($entity === null || (! $entity->global && $org === null)) {
            return $query->whereSearchLiteral($term);
        }

        return app(self::class)->filter($query, $entity, $term, $org);
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    private function filter(Builder $query, SearchEntity $entity, string $term, ?int $org): Builder
    {
        $terms = SearchKeyboardLayout::variants($term);
        $ids = $this->ids($entity, $terms, $org);

        return $query->where(function (Builder $nested) use ($entity, $terms, $ids): void {
            foreach ($terms as $variant) {
                $nested->orWhere(fn (Builder $part) => $entity->literal($part, $variant));
            }
            if ($ids !== []) {
                $nested->orWhereIn($nested->getModel()->getQualifiedKeyName(), $ids);
            }
        });
    }

    /** @param list<string> $terms
     * @return list<int>
     */
    private function ids(SearchEntity $entity, array $terms, ?int $org): array
    {
        if (! ItemSearchCandidates::enabled()) {
            return [];
        }
        $key = $entity->key.':'.$org.':'.json_encode($terms, JSON_THROW_ON_ERROR);
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }
        $hits = $this->candidates->hits([$entity->key => $entity], $org, $terms, EntitySearchCandidates::COMPLETE_LIMIT, true)[$entity->key] ?? [];

        return $this->memo[$key] = $this->candidates->verifiedIds($entity, $entity->query($org), $hits);
    }
}
