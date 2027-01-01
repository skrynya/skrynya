<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerDirectory;
use App\Services\Inventory\InventoryMedia;
use App\Services\Items\ItemCardData;
use App\Services\Items\ItemQuickPlacement;
use App\Services\Items\ItemStock;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ShelfContents
{
    public function __construct(private InventoryMedia $media, private ContainerDirectory $containers) {}

    /**
     * Permission-filtered direct placement counts, suitable for a single shelf or eager-loaded cabinet.
     *
     * @return array<array-key,mixed>
     */
    public static function countRelations(int $organization, PermissionSet $permissions): array
    {
        $counts = [];
        if ($permissions->allows(PermissionNames::ITEMS_VIEW)) {
            $counts['items'] = fn ($q) => $q->where('items.organization_id', $organization)->where('item_shelf.organization_id', $organization);
        }
        if ($permissions->allows(PermissionNames::CONTAINERS_VIEW)) {
            $counts['containers'] = fn ($q) => $q->where('containers.organization_id', $organization)->whereNull('parent_container_id');
        }

        return $counts;
    }

    /** @return array<array-key,mixed> */
    public function items(Organization $org, PermissionSet $permissions, Shelf $shelf): array
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW), 403);
        $canManage = EquipmentPlacement::allowed($permissions, 'shelf');
        $canSerials = $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW);
        $query = $shelf->items()->where('items.organization_id', $org->id)->wherePivot('organization_id', $org->id)->with(['unitOfMeasurement', 'itemType']);
        if ($permissions->allows(PermissionNames::BRANDS_VIEW)) {
            $query->with('brand:id,organization_id,name,translations,icon,color,image');
        }
        $page = $query->orderByPivot('id')->paginate(24, ['items.*'], 'items_page')->withQueryString()->appends('section', 'contents');
        $serialIds = $page->getCollection()->pluck('pivot.serial_number_id')->filter()->unique()->all();
        $serials = $canSerials && $serialIds !== [] ? SerialNumber::query()->forOrganization($org)->whereKey($serialIds)->pluck('serial_number', 'id') : collect();

        return $page->through(function (Item $item) use ($permissions, $canManage, $canSerials, $serials): array {
            $pivot = $item->getRelation('pivot');
            $serial = $pivot->serial_number_id;
            $instance = $pivot->bundle_instance_id;
            $ordinary = $serial === null && $instance === null;
            $canRemove = $canManage && ($ordinary || $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT));

            return [
                ...ItemCardData::present($item, $permissions, $this->media),
                'quantity' => (string) $pivot->quantity, 'placementId' => (int) $pivot->id, 'canRemove' => $canRemove,
                'canEditQuantity' => $canManage && $ordinary && ! $item->itemType?->requires_serial_number,
                'fractional' => ItemStock::allowsFractionalQuantity($item->itemType, $item->unitOfMeasurement),
                ...($canSerials ? ['serialNumberId' => $serial, 'serialNumber' => $serials->get($serial), 'bundleInstanceId' => $instance] : []),
            ];
        })->toArray();
    }

    /** @return array<array-key,mixed> */
    public function containers(Organization $org, PermissionSet $permissions, Shelf $shelf): array
    {
        abort_unless($permissions->allows(PermissionNames::CONTAINERS_VIEW), 403);

        return $shelf->containers()->where('containers.organization_id', $org->id)->whereNull('parent_container_id')
            ->when($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW), fn ($q) => $q->with('containerType'))
            ->when($permissions->allows(PermissionNames::ITEMS_VIEW), fn ($q) => $q->withCount('items'))
            ->withCount('children')->orderBy('order_number')->orderBy('id')
            ->paginate(12, ['containers.*'], 'containers_page')->withQueryString()->appends('section', 'containers')
            ->through(fn (Container $row) => $this->containers->row($row, $permissions))->toArray();
    }

    /**
     * Search only existing eligible stock, with a bounded response and batched allocations.
     *
     * @return array<array-key,mixed>
     */
    public function itemChoices(Organization $org, PermissionSet $permissions, string $search): array
    {
        abort_unless(EquipmentPlacement::allowed($permissions, 'shelf'), 403);
        $stock = ItemStock::withAllocated(Item::query()->forOrganization($org)->where('total_quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('bundle_mode')->orWhere('bundle_mode', 'physical'))
            ->when($search !== '', fn ($q) => $q->whereSearchLiteral($search))->withCount('availableSerialNumbers'));
        // These aliases are from the fixed ItemStock::PLACEMENTS list, never user input.
        // Eloquent quotes mixed-case aliases in the aggregate projection.
        $allocated = implode(' + ', array_map(fn ($relation) => 'coalesce("allocated_'.$relation.'", 0)', ItemStock::PLACEMENTS));

        return Item::query()->fromSub($stock->toBase(), 'items')->with(['itemType', 'unitOfMeasurement'])
            ->whereRaw('total_quantity > '.$allocated)->orderBy('name')->orderBy('id')->lazy(100)
            ->filter(fn (Item $item) => ItemQuickPlacement::hasAvailableStock($item, $permissions))->take(50)
            ->map(fn (Item $item) => ['value' => $item->id, 'label' => $item->translated_name, 'icon' => $item->icon, 'image' => $this->media->url($item, 'image'), 'disabled' => false])
            ->values()->all();
    }

    public static function canManageContainers(PermissionSet $permissions): bool
    {
        return $permissions->allows(PermissionNames::EQUIPMENTS_VIEW, PermissionNames::EQUIPMENTS_EDIT, PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_EDIT, PermissionNames::CONTAINERS_VIEW, PermissionNames::CONTAINERS_EDIT);
    }

    /** @return array<array-key,mixed> */
    public function containerChoices(Organization $org, PermissionSet $permissions, string $search): array
    {
        abort_unless(self::canManageContainers($permissions), 403);

        return Container::query()->forOrganization($org)->whereNull('parent_id')->whereNull('parent_container_id')->where('is_active', true)
            ->when($search !== '', fn ($q) => $q->whereSearchLiteral($search))->orderBy('friendly_name')->orderBy('id')->limit(50)->get()
            ->map(fn (Container $row) => ['value' => $row->id, 'label' => $row->translated_friendly_name.' · '.$row->code, 'icon' => 'box', 'image' => $this->media->url($row, 'image'), 'disabled' => false])->all();
    }
}
