<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Storage\Container;
use App\Models\Storage\Shelf;
use App\Models\User;
use App\Services\Containers\ContainerParents;
use App\Services\Containers\ContainerPlacementPolicy;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemStock;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ShelfContentWriter
{
    public function __construct(private EquipmentPlacement $placement) {}

    public function quantity(Organization $org, User $actor, int $equipment, int $shelf, int $placement, string $quantity): void
    {
        $quantity = ItemStock::decimal($quantity);
        $this->transaction($org, $actor, $equipment, $shelf, false, function (Shelf $row) use ($org, $placement, $quantity): void {
            $query = $row->items()->newPivotQuery()->where('organization_id', $org->id)->where('id', $placement);
            $pivot = $query->lockForUpdate()->first();
            abort_unless($pivot !== null, 404);
            $item = ItemStock::withAllocated(Item::query()->forOrganization($org)->with(['itemType', 'unitOfMeasurement' => fn ($q) => $q->sharedLock()])->lockForUpdate())->findOrFail((int) $pivot->item_id);
            if ($pivot->serial_number_id !== null || $pivot->bundle_instance_id !== null || $item->itemType?->requires_serial_number || ItemBundles::tracked($item) || $item->serialNumbers()->exists()) {
                throw ValidationException::withMessages(['quantity' => __('item.invalid_serial')]);
            }
            if (! ItemStock::allowsFractionalQuantity($item->itemType, $item->unitOfMeasurement) && ItemStock::isFractional($quantity)) {
                throw ValidationException::withMessages(['quantity' => __('item.whole_quantity')]);
            }
            $current = ItemStock::decimal($pivot->quantity);
            if (bccomp($quantity, $current, 4) > 0) {
                if (($block = ContainerPlacementPolicy::blockReason($item)) !== null) {
                    throw ValidationException::withMessages(['quantity' => __($block)]);
                }
                if (bccomp(bcsub($quantity, $current, 4), ContainerPlacementPolicy::available($item), 4) > 0) {
                    throw ValidationException::withMessages(['quantity' => __('item.allocated_quantity')]);
                }
            }
            $query->update(['quantity' => $quantity, 'updated_at' => now()]);
        });
    }

    public function remove(Organization $org, User $actor, int $equipment, int $shelf, int $placement): void
    {
        $this->transaction($org, $actor, $equipment, $shelf, false, fn (Shelf $row, PermissionSet $permissions) => $this->placement->remove($org, $permissions, $row, $placement));
    }

    public function addContainer(Organization $org, User $actor, int $equipment, int $shelf, int $container): void
    {
        $this->transaction($org, $actor, $equipment, $shelf, true, function (Shelf $row, PermissionSet $permissions) use ($org, $container): void {
            $box = Container::query()->forOrganization($org)->lockForUpdate()->findOrFail($container);
            if (ContainerParents::current($box) !== null || ! $box->is_active) {
                throw ValidationException::withMessages(['container_id' => __('equipment.container_not_available')]);
            }
            ContainerParents::apply($box, $org, $permissions, 'shelf:'.$row->id);
            $box->save();
        });
    }

    public function removeContainer(Organization $org, User $actor, int $equipment, int $shelf, int $container): void
    {
        $this->transaction($org, $actor, $equipment, $shelf, true, function (Shelf $row, PermissionSet $permissions) use ($org, $container): void {
            $box = $row->containers()->where('containers.organization_id', $org->id)->whereNull('parent_container_id')->lockForUpdate()->findOrFail($container);
            DB::table('layout_positions')->where('organization_id', $org->id)->where('container_id', $box->id)->delete();
            ContainerParents::apply($box, $org, $permissions, null);
            $box->save();
        });
    }

    private function transaction(Organization $org, User $actor, int $equipment, int $shelf, bool $container, Closure $write): void
    {
        DB::transaction(function () use ($org, $actor, $equipment, $shelf, $container, $write): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->organizations()->whereKey($org->id)->exists(), 404);
            $permissions = $actor->organizationPermissionSet($org);
            abort_unless($container ? ShelfContents::canManageContainers($permissions) : EquipmentPlacement::allowed($permissions, 'shelf'), 403);
            $row = EquipmentStructure::shelfForEquipment(EquipmentAccess::find($org, $equipment, true), $shelf, lock: true);
            $write($row, $permissions);
        });
    }
}
