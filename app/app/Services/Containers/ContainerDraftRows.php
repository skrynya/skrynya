<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemBundleInstances;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemCardData;
use App\Services\Items\ItemStock;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ContainerDraftRows
{
    public function __construct(private InventoryMedia $media) {}

    /** @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function rows(Organization $org, PermissionSet $permissions, array $ids): array
    {
        $query = Item::query()->forOrganization($org)->whereKey($ids)
            ->select('items.*')->selectRaw(ItemBundles::effectiveQuantitySql().' as effective_quantity')
            ->with(['itemType', 'unitOfMeasurement']);
        if ($permissions->allows(PermissionNames::BRANDS_VIEW)) {
            $query->with('brand:id,organization_id,name,translations,icon,color,image');
        }
        $items = ItemStock::withAllocated($query)->get()->keyBy('id');

        return array_map(fn ($id) => $this->row($org, $permissions, $items->get($id), $id), $ids);
    }

    /** @return array<string, mixed> */
    private function row(Organization $org, PermissionSet $permissions, ?Item $item, int $id): array
    {
        if ($item === null) {
            return $this->unavailable($id);
        }
        $serialized = (bool) $item->itemType?->requires_serial_number;
        $tracked = ItemBundles::tracked($item);
        $block = $this->blockedReason($item, $permissions, $serialized, $tracked);
        $available = ContainerPlacementPolicy::available($item);
        $choices = $block === null ? $this->choices($org, $item, $serialized, $tracked) : [];
        if ($block === null && ($serialized || $tracked)) {
            // Never advertise more selectable stock than the identities available.
            if (bccomp($available, (string) count($choices), 4) > 0) {
                $available = (string) count($choices);
            }
            if ($choices === []) {
                $block = $tracked ? 'container.no_available_instances' : 'container.no_available_serials';
            }
        }
        if ($block === null && bccomp($available, '0', 4) <= 0) {
            $block = 'container.no_stock';
        }

        return [
            'id' => $item->id,
            'name' => $item->translated_name,
            'available' => bccomp($available, '0', 4) > 0 ? $available : '0',
            'fractional' => ItemStock::allowsFractionalQuantity($item->itemType, $item->unitOfMeasurement),
            'serialized' => $serialized,
            'tracked' => $tracked,
            'eligible' => $block === null,
            'choices' => $choices,
            'unit' => $item->unitOfMeasurement?->translated_name,
            'card' => ItemCardData::present($item, $permissions, $this->media),
            'blockedReason' => $block,
        ];
    }

    private function blockedReason(Item $item, PermissionSet $permissions, bool $serialized, bool $tracked): ?string
    {
        $block = ContainerPlacementPolicy::blockReason($item);
        if ($block !== null) {
            return $block;
        }
        if (($serialized || $tracked) && ! $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT)) {
            return 'container.unplaceable_serial_permission';
        }
        if ($tracked && ! ContainerPlacementPolicy::hasValidBundleStock($item)) {
            return 'item.bundle_legacy_placement';
        }

        return null;
    }

    /** @return list<array{id:int,label:string}> */
    private function choices(Organization $org, Item $item, bool $serialized, bool $tracked): array
    {
        if ($tracked) {
            return array_values($item->bundleInstances()->forOrganization($org)->unplaced()
                ->orderBy('id')->limit(1000)->pluck('id')->map(fn ($id) => ['id' => (int) $id, 'label' => '#'.$id])->values()->all());
        }
        if ($serialized) {
            return array_values(ItemBundleInstances::available(SerialNumber::query())->forOrganization($org)->where('item_id', $item->id)
                ->orderBy('serial_number')->limit(1000)->get(['id', 'serial_number'])
                ->map(fn (SerialNumber $serial) => ['id' => $serial->id, 'label' => $serial->serial_number])->values()->all());
        }

        return [];
    }

    /** @return array<string, mixed> */
    private function unavailable(int $id): array
    {
        return [
            'id' => $id,
            'name' => __('container.unavailable_item'),
            'available' => '0',
            'fractional' => false,
            'serialized' => false,
            'tracked' => false,
            'eligible' => false,
            'choices' => [],
            'unit' => null,
            'card' => null,
            'blockedReason' => 'container.unavailable_item',
        ];
    }
}
