<?php

namespace App\Services\Items;

use App\Models\Items\Item;
use App\Models\Items\ItemBundleComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemBundleInventory
{
    public const MAX_STOCK = '99999999.9999';

    /**
     * @param  Collection<int, ItemBundleComponent>  $recipe
     * @return list<int>
     */
    public static function componentIds(Collection $recipe): array
    {
        return array_values($recipe->pluck('component_item_id')->all());
    }

    public static function lockedBundle(Organization $org, int $id): Item
    {
        $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
        $bundle = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
        if ($bundle->bundle_mode === null || ! $bundle->itemType?->supports_bundle_components || $bundle->itemType->requires_serial_number) {
            self::invalid('mode', 'bundle_invalid_component');
        }

        return $bundle;
    }

    /** @return Collection<int, ItemBundleComponent> */
    public static function recipe(Organization $org, Item $bundle): Collection
    {
        return $bundle->bundleComponents()->where('organization_id', $org->id)->orderBy('position')->orderBy('id')->get();
    }

    /** @param list<int> $ids
     * @return Collection<int,Item>
     */
    public static function parts(Organization $org, array $ids, bool $locks, bool $withStock = true): Collection
    {
        $query = Item::query()->forOrganization($org)->whereKey($ids)->select($locks ? ['items.*'] : ['id', 'organization_id', 'name', 'translations', 'total_quantity', 'item_type_id'])->with('itemType');
        if ($locks) {
            $query->with(['unitOfMeasurement' => fn ($unit) => $unit->orderBy('id')->sharedLock()])
                ->withExists('serialNumbers as has_serials');
        }
        if ($withStock) {
            $query->withCount([
                'serialNumbers as available_serials' => fn (Builder $numbers) => ItemBundleInstances::available($numbers),
                'serialNumbers as standalone_serials' => fn (Builder $numbers) => $numbers->whereNull('bundle_instance_id'),
            ])->addSelect(['has_person_ownership' => DB::table('item_person_allocations')->selectRaw('1')
                ->whereColumn('item_id', 'items.id')->whereColumn('organization_id', 'items.organization_id')->limit(1)]);
            ItemStock::withAllocated($query);
        }

        return $query->when($locks, fn ($q) => $q->lockForUpdate())->orderBy('items.id')->get();
    }

    public static function personOwned(Item $part): bool
    {
        return DB::table('item_person_allocations')->where('organization_id', $part->organization_id)->where('item_id', $part->id)->exists();
    }

    /** @return numeric-string */
    public static function freeStock(Item $part): string
    {
        if ($part->getAttribute('has_person_ownership')) {
            return '0';
        }
        $free = bcsub($part->total_quantity, ItemStock::allocatedFromProjection($part), 4);

        return bccomp($free, '0', 4) < 0 ? '0' : $free;
    }

    /** @param numeric-string $quantity */
    public static function checkQuantity(Item $part, string $quantity, bool $physical): void
    {
        if ($physical && ! $part->itemType?->requires_serial_number && $part->getAttribute('has_serials')) {
            self::invalid('components', 'bundle_serial_component');
        }
        if (! ItemStock::allowsFractionalQuantity($part->itemType, $part->unitOfMeasurement) && ItemStock::isFractional($quantity)) {
            self::invalid('components', 'whole_quantity');
        }
    }

    private static function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('item.'.$message)]);
    }
}
