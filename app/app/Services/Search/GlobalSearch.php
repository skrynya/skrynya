<?php

namespace App\Services\Search;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Http\Resources\Api\V1\SearchResultResource;
use App\Models\General\Person;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Items\ItemQuery;
use App\Services\Items\Search\SearchKeyboardLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class GlobalSearch
{
    private const LIMIT = 6;

    public function __construct(private EntitySearchCandidates $candidates) {}

    /** @return list<array<string,mixed>> */
    public function search(User $user, ?Organization $org, string $term, bool $api = false, ?string $type = null, int $page = 1, int $perPage = 24): array
    {
        $limit = $type === null ? self::LIMIT : $perPage;
        $offset = $type === null ? 0 : ($page - 1) * $limit;
        $rights = $org === null ? new PermissionSet([]) : $user->organizationPermissionSet($org);
        $global = $user->globalPermissionSet();
        $entities = array_filter(SearchEntities::all(), fn (SearchEntity $entity) => $entity->global
            ? $global->allows(...$entity->permissions)
            : $org !== null && $rights->allows(...$entity->permissions));
        if ($type !== null) {
            $entities = array_intersect_key($entities, [$type => true]);
        }
        $terms = SearchKeyboardLayout::variants($term);
        $hits = $this->candidates->hits($entities, $org?->id, $terms, EntitySearchCandidates::COMPLETE_LIMIT, true);
        $groups = [];
        if (($type === null || $type === 'items') && $org !== null && $rights->allows(PermissionNames::ITEMS_VIEW)) {
            $entity = new SearchEntity('items', Item::class, [PermissionNames::ITEMS_VIEW], 'package', 'items.show', 'item');
            $filters = ItemQuery::filters(Request::create('/', 'GET', ['search' => $term]), $org, $rights);
            $matching = ItemQuery::matching($org, $rights, $filters);
            $total = (clone $matching)->count();
            if ($total > 0) {
                $items = $matching->orderBy('id')->offset($offset)->limit($limit)->get();
                $groups[] = $this->group($entity, $total, array_values($items->map(fn (Item $item) => $this->present($entity, $item, $api))->all()), $api);
            }
        }
        foreach ($entities as $entity) {
            $matches = $this->results($entity, $org?->id, $terms, $hits[$entity->key] ?? [], $api, $offset, $limit);
            if ($matches['total'] > 0) {
                $groups[] = $this->group($entity, $matches['total'], $matches['results'], $api);
            }
        }

        return $groups;
    }

    /**
     * @param  list<array<string,mixed>>  $results
     * @return array<string,mixed>
     */
    private function group(SearchEntity $entity, int $total, array $results, bool $api): array
    {
        if ($api) {
            return ['type' => $entity->key, 'total' => $total, 'results' => $results];
        }

        return ['key' => $entity->key, 'label' => __('global_search.groups.'.$entity->key), 'icon' => $entity->icon, 'total' => $total, 'results' => $results];
    }

    /**
     * @param  list<string>  $terms
     * @param  array<int,string>  $hits
     * @return array{total:int,results:list<array<string,mixed>>}
     */
    private function results(SearchEntity $entity, ?int $org, array $terms, array $hits, bool $api, int $offset, int $limit): array
    {
        // Never trust an external search result for authorization or presentation.
        $base = $entity->query($org);
        if (in_array($entity->model, [Person::class, Vehicle::class], true)) {
            $base->with('directoryPhoto');
        }
        if ($entity->model === Shelf::class) {
            $base->with('equipmentSection')->whereHas('equipmentSection', fn ($section) => $section->where('organization_id', $org)->whereHas('equipment', fn ($equipment) => $equipment->where('organization_id', $org)));
        }
        if ($entity->model === SerialNumber::class) {
            $base->whereHas('item', fn ($item) => $item->where('organization_id', $org));
        }
        $literal = function (Builder $query) use ($entity, $terms): void {
            foreach ($terms as $term) {
                $query->orWhere(fn (Builder $nested) => $entity->literal($nested, $term));
            }
        };
        $ids = $this->candidates->verifiedIds($entity, $base, $hits);
        $exact = (clone $base)->where($literal);
        $exactTotal = (clone $exact)->count();
        // Remove candidates which already match the literal query, regardless of the current page.
        $overlap = $ids === [] ? [] : (clone $exact)->whereKey($ids)->pluck('id')->all();
        $fuzzyIds = array_values(array_diff($ids, $overlap));
        $total = $exactTotal + count($fuzzyIds);
        if ($total === 0 || $offset >= $total) {
            return ['total' => $total, 'results' => []];
        }

        // Preserve literal-first ordering for every page; only the requested rows are loaded.
        $rows = $offset < $exactTotal
            ? $exact->orderBy('id')->offset($offset)->limit($limit)->get()->keyBy('id')
            : collect();
        if ($rows->count() < $limit && $fuzzyIds !== []) {
            $remaining = array_slice($fuzzyIds, max(0, $offset - $exactTotal), $limit - $rows->count());
            $fresh = (clone $base)->whereKey($remaining)->get()->keyBy('id');
            foreach ($remaining as $id) {
                if ($fresh->has($id)) {
                    $rows->put($id, $fresh[$id]);
                }
            }
        }

        return ['total' => $total, 'results' => array_values($rows->map(fn (Model $row) => $this->present($entity, $row, $api))->all())];
    }

    /** @return array<string,mixed> */
    private function present(SearchEntity $entity, Model $row, bool $api): array
    {
        return $api ? SearchResultResource::present($entity, $row) : $entity->result($row);
    }
}
