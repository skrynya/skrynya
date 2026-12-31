<?php

namespace App\Services\Collections;

use App\Authorization\PermissionSet;
use App\Http\Responses\ApiPagination;
use App\Models\Items\Item;
use App\Models\Items\ItemCollection;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class CollectionContents
{
    public function __construct(private InventoryMedia $media) {}

    /**
     * @return array<string,mixed>
     */
    public function page(ItemCollection $collection, bool $api = false): array
    {
        $page = $collection->items()->wherePivot('organization_id', $collection->organization_id)->where('items.organization_id', $collection->organization_id)
            ->paginate($api ? ApiPagination::perPage() : 12)->withQueryString()
            ->through(fn (Item $item) => [...$this->present($item, $api), 'position' => (int) $item->getRelation('pivot')->position]);

        return $api ? ApiPagination::format($page) : $page->toArray();
    }

    /**
     * @return array<string,mixed>
     */
    public function choices(Request $request, Organization $org, PermissionSet $permissions, ItemCollection $collection, bool $api = false): array
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';
        $filters = ItemQuery::filters(Request::create('/', 'GET', ['search' => $search]), $org, $permissions);
        $query = ItemQuery::matching($org, $permissions, $filters)
            ->whereDoesntHave('collections', fn ($query) => $query->where('item_collections.organization_id', $org->id)->where('item_collections.id', $collection->id));
        $page = $query->orderByTranslation('name')->orderBy('id')->paginate(ApiPagination::perPage())->withQueryString()
            ->through(fn (Item $item) => $this->present($item, $api));

        return ApiPagination::format($page);
    }

    /**
     * @param  array<string,mixed>  $input
     */
    public function add(Organization $org, int $id, array $input): void
    {
        $data = Validator::make($input, ['item_ids' => ['required', 'array', 'min:1', 'max:100'], 'item_ids.*' => ['required', new ShortflakeId, 'distinct']])->validate();
        $ids = array_map('intval', $data['item_ids']);
        DB::transaction(function () use ($org, $id, $ids): void {
            $row = ItemCollection::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            if (Item::query()->forOrganization($org)->whereKey($ids)->count() !== count($ids)) {
                throw ValidationException::withMessages(['item_ids' => __('collection.invalid_items')]);
            }
            $existing = $row->items()->wherePivot('organization_id', $org->id)->whereIn('items.id', $ids)->pluck('items.id')->all();
            $position = max(0, (int) $row->items()->wherePivot('organization_id', $org->id)->reorder()->max('item_collection_pivot.position'));
            foreach (array_diff($ids, $existing) as $item) {
                $row->items()->attach($item, ['organization_id' => $org->id, 'position' => ++$position]);
            }
        });
    }

    public function remove(Organization $org, int $id, int $item): void
    {
        DB::transaction(function () use ($org, $id, $item): void {
            $row = ItemCollection::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            abort_unless($row->items()->wherePivot('organization_id', $org->id)->detach($item) > 0, 404);
        });
    }

    public function move(Organization $org, int $id, int $item, string $direction): void
    {
        DB::transaction(function () use ($org, $id, $item, $direction): void {
            $row = ItemCollection::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $members = $row->items()->wherePivot('organization_id', $org->id)->get(['items.id']);
            $ids = $members->pluck('id')->all();
            $from = array_search($item, $ids, true);
            abort_if($from === false, 404);
            $to = (int) $from + ($direction === 'up' ? -1 : 1);
            if (! isset($ids[$to])) {
                return;
            }
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            // Normalize old duplicate/gapped positions only on explicit reorder.
            $positions = $members->keyBy('id');
            foreach ($ids as $position => $member) {
                if ((int) $positions[$member]->getRelation('pivot')->position !== $position) {
                    $row->items()->wherePivot('organization_id', $org->id)->updateExistingPivot($member, ['position' => $position]);
                }
            }
        });
    }

    /**
     * @return array<string,mixed>
     */
    private function present(Item $item, bool $api): array
    {
        return ['id' => $item->id, 'name' => $item->translated_name, 'icon' => $item->icon ?: 'package', 'image' => $this->media->url($item, 'image', $api),
            ...(! $api ? ['href' => route('items.show', [$item->organization_id, $item->id], absolute: false)] : [])];
    }
}
