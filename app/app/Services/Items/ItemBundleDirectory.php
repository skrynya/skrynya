<?php

namespace App\Services\Items;

use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemBundleDirectory
{
    /** @return list<array{id:int,label:string}> */
    public function choices(Organization $org, Item $item, ?string $search = null, ?string $mode = null, bool $allowSerialized = false): array
    {
        abort_unless($item->organization_id === $org->id, 404);
        if ($item->bundle_mode === null) {
            return [];
        }

        $mode ??= $item->bundle_mode;
        if (! in_array($mode, ['virtual', 'physical'], true)) {
            throw ValidationException::withMessages(['mode' => __('validation.in', ['attribute' => __('item.bundle_mode')])]);
        }

        return array_values(Item::query()->forOrganization($org)->whereKeyNot($item->id)->whereNull('bundle_mode')
            ->whereDoesntHave('itemType', fn (Builder $type) => $type->where('extra->supports_bundle_components', true))
            ->when($mode === 'physical', fn ($q) => $q->where(function (Builder $eligible) use ($allowSerialized) {
                $eligible->where(fn ($ordinary) => $ordinary->doesntHave('serialNumbers')
                    ->whereDoesntHave('itemType', fn (Builder $type) => $type->where('extra->requires_serial_number', true)));
                if ($allowSerialized) {
                    $eligible->orWhereHas('itemType', fn (Builder $type) => $type->where('extra->requires_serial_number', true));
                }
            }))
            ->when(trim((string) $search) !== '', fn ($q) => $q->whereSearchLiteral(trim((string) $search)))
            ->orderByTranslation('name')->orderBy('id')->limit(50)->get(['id', 'name', 'translations'])
            ->map(fn (Item $part) => ['id' => $part->id, 'label' => $part->translated_name])->all());
    }

    /** @return list<array{id:int,label:string}> */
    public function serialChoices(Organization $org, Item $bundle, int $componentId, ?string $search = null): array
    {
        abort_unless($bundle->organization_id === $org->id && $bundle->bundle_mode === 'physical', 404);
        abort_unless($bundle->bundleComponents()->where('organization_id', $org->id)->where('component_item_id', $componentId)
            ->whereHas('component.itemType', fn (Builder $type) => $type->where('extra->requires_serial_number', true))->exists(), 404);

        $query = ItemBundleInstances::available(SerialNumber::query())->forOrganization($org)->where('item_id', $componentId);
        if (trim((string) $search) !== '') {
            $query->where('serial_number', 'ilike', SearchPattern::containsLiteral(trim((string) $search)));
        }

        return array_values($query->orderBy('serial_number')->orderBy('id')->limit(50)->get(['id', 'serial_number'])
            ->map(fn (SerialNumber $serial) => ['id' => $serial->id, 'label' => $serial->serial_number])->all());
    }

    /** @return array{mode:string,components:list<array{item_id:int,name:string,quantity:string,href:string,stock:string,serialized:bool}>,available:int,assemble_limit:int,disassemble_limit:int,tracked:bool,instances:list<array{id:int,placed:bool,serials:list<array{id:int,item_id:int,serial_number:string}>}>,has_more_instances:bool}|null */
    public function detail(Organization $org, Item $item, bool $canViewSerials = false): ?array
    {
        abort_unless($item->organization_id === $org->id, 404);
        if ($item->bundle_mode === null) {
            return null;
        }
        $lines = ItemBundleInventory::recipe($org, $item);
        $physical = $item->bundle_mode === 'physical';
        $ids = ItemBundleInventory::componentIds($lines);
        if ($physical) {
            $ids[] = $item->id;
        }
        $parts = ItemBundleInventory::parts($org, $ids, locks: false, withStock: $physical)->keyBy('id');
        $available = $unallocated = $restoreCapacity = null;
        $tracked = false;
        $components = [];
        foreach ($lines as $line) {
            $part = $parts->get($line->component_item_id) ?? throw (new ModelNotFoundException)->setModel(Item::class, [$line->component_item_id]);
            $serialized = (bool) $part->itemType?->requires_serial_number;
            $tracked = $tracked || $serialized;
            $components[] = [
                'item_id' => $part->id, 'name' => $part->translated_name,
                'quantity' => $line->quantity, 'stock' => $part->total_quantity, 'serialized' => $serialized,
                'href' => route('items.show', ['organization' => $org->id, 'item' => $part->id], absolute: false),
            ];
            $full = (int) bcdiv($part->total_quantity, $line->quantity, 0);
            $available = min($available ?? $full, $full);
            if (! $physical) {
                continue;
            }
            $free = (int) bcdiv(ItemBundleInventory::freeStock($part), $line->quantity, 0);
            if ($serialized) {
                $free = min($free, (int) bcdiv((string) $part->getAttribute('available_serials'), $line->quantity, 0));
            }
            $capacity = (int) bcdiv(bcsub(ItemBundleInventory::MAX_STOCK, $part->total_quantity, 4), $line->quantity, 0);
            $restoreCapacity = min($restoreCapacity ?? $capacity, $capacity);
            $unallocated = min($unallocated ?? $free, $free);
        }
        $instances = $physical ? ItemBundleInstances::query($org, $item)->count() : 0;
        $tracked = $physical && ($tracked || $instances > 0);
        $freeBundles = $physical ? ItemBundleInventory::freeStock($parts->get($item->id) ?? throw (new ModelNotFoundException)->setModel(Item::class, [$item->id])) : '0';
        $blocked = $tracked && (ItemBundleInstances::legacyPlacement($item) || $instances !== (int) $item->total_quantity);

        return [
            'mode' => $item->bundle_mode, 'components' => $components,
            'available' => $physical ? (int) $item->total_quantity : max(0, $available ?? 0),
            'assemble_limit' => $physical && ! $blocked ? max(0, min($unallocated ?? 0, (int) ItemBundleInventory::MAX_STOCK - (int) $item->total_quantity)) : 0,
            'disassemble_limit' => $physical && ! $blocked ? min((int) $freeBundles, $restoreCapacity ?? 0) : 0,
            'tracked' => $tracked,
            ...($tracked ? ItemBundleInstances::detail($org, $item, $canViewSerials) : ['instances' => [], 'has_more_instances' => false]),
        ];
    }
}
