<?php

namespace App\Services\Items;

use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use Illuminate\Database\Eloquent\Builder;

final class ItemStock
{
    public const PLACEMENTS = ['rooms', 'storageContainers', 'storageEquipments', 'storageShelfs', 'vehicles', 'persons'];

    public static function allowsFractionalQuantity(?ItemType $type, ?UnitOfMeasurement $unit): bool
    {
        if ($type?->requires_serial_number || $type?->supports_bundle_components) {
            return false;
        }

        return $unit?->allowsFractionalQuantity() ?? ($type === null || $type->allows_fractional_quantity);
    }

    /** @param numeric-string $quantity */
    public static function isFractional(string $quantity): bool
    {
        return bccomp($quantity, (string) (int) $quantity, 4) !== 0;
    }

    /** @param Builder<Item> $items */
    public static function hasFractionalInventory(Builder $items, bool $includeTotal = true): bool
    {
        return $items->where(function (Builder $query) use ($includeTotal): void {
            if ($includeTotal) {
                $query->whereRaw('total_quantity <> trunc(total_quantity)');
            }
            // An assembled kit can temporarily hold every fractional unit of the SKU.
            // A unit must stay fractional while a recipe still requires that precision.
            $query->orWhereHas('usedInBundles', fn (Builder $lines) => $lines->whereRaw('quantity <> trunc(quantity)'));
            foreach (self::PLACEMENTS as $relation) {
                // All six placement pivots own the quantity column.
                $query->orWhereHas($relation, fn (Builder $related) => $related->whereRaw('quantity <> trunc(quantity)'));
            }
        })->exists();
    }

    /** @return numeric-string */
    public static function decimal(mixed $value): string
    {
        $decimal = (string) $value;
        if (! is_numeric($decimal) || preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $decimal) !== 1) {
            throw new \LogicException('Invalid inventory decimal.');
        }

        return $decimal;
    }

    /** @return numeric-string */
    public static function allocated(Item $item): string
    {
        if (! $item->exists) {
            return '0.0000';
        }

        return self::allocatedFromProjection(self::withAllocated(Item::query()->whereKey($item->id)->select('id'))->firstOrFail());
    }

    /**
     * @param  Builder<Item>  $query
     * @return Builder<Item>
     */
    public static function withAllocated(Builder $query): Builder
    {
        $model = $query->getModel();
        foreach (self::PLACEMENTS as $relation) {
            $query->withSum($relation.' as allocated_'.$relation, $model->{$relation}()->getTable().'.quantity');
        }

        return $query;
    }

    /** @return numeric-string */
    public static function allocatedFromProjection(Item $totals): string
    {
        $sum = '0.0000';
        foreach (self::PLACEMENTS as $relation) {
            $sum = bcadd($sum, self::decimal($totals->getAttribute('allocated_'.$relation) ?? 0), 4);
        }

        return $sum;
    }

    public static function hasPlacements(Item $item): bool
    {
        if (! $item->exists) {
            return false;
        }

        return Item::query()->whereKey($item->id)->where('organization_id', $item->organization_id)
            ->where(function (Builder $query): void {
                foreach (self::PLACEMENTS as $relation) {
                    $query->orHas($relation);
                }
            })->exists();
    }
}
