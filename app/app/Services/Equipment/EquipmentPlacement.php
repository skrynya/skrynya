<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerPlacementPolicy;
use App\Services\Items\ItemBundleInstances;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class EquipmentPlacement
{
    public static function allowed(PermissionSet $permissions, string $kind): bool
    {
        return $permissions->allows(PermissionNames::EQUIPMENTS_VIEW, PermissionNames::EQUIPMENTS_EDIT, PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT)
            && ($kind === 'equipment' || ($kind === 'shelf' && $permissions->allows(PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_EDIT)));
    }

    /** @param array<string,mixed> $data */
    public function add(Organization $org, PermissionSet $permissions, string $kind, int $id, int $itemId, array $data): void
    {
        abort_unless(self::allowed($permissions, $kind), 403);
        DB::transaction(function () use ($org, $permissions, $kind, $id, $itemId, $data): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $target = $kind === 'equipment' ? EquipmentAccess::find($org, $id, true) : Shelf::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $item = ItemStock::withAllocated(Item::query()->forOrganization($org)->with(['itemType', 'unitOfMeasurement' => fn ($q) => $q->sharedLock()])->lockForUpdate())->findOrFail($itemId);
            if (($block = ContainerPlacementPolicy::blockReason($item)) !== null) {
                throw ValidationException::withMessages(['placement' => __($block)]);
            }
            $quantity = ItemStock::decimal($data['quantity']);
            if (! ItemStock::allowsFractionalQuantity($item->itemType, $item->unitOfMeasurement) && ItemStock::isFractional($quantity)) {
                throw ValidationException::withMessages(['quantity' => __('item.whole_quantity')]);
            }
            if (bccomp($quantity, ContainerPlacementPolicy::available($item), 4) > 0) {
                throw ValidationException::withMessages(['quantity' => __('item.allocated_quantity')]);
            }
            $relation = $kind === 'shelf' ? $item->storageShelfs() : $item->storageEquipments();
            $serialId = $data['serial_number_id'] ?? null;
            $instanceId = $data['bundle_instance_id'] ?? null;
            $tracked = ItemBundles::tracked($item);
            if ($tracked || $instanceId !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                if (! $tracked || $instanceId === null || $serialId !== null || bccomp($quantity, '1', 4) !== 0) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_instance_required')]);
                }
                if (! ContainerPlacementPolicy::hasValidBundleStock($item)) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_legacy_placement')]);
                }
                $instance = $item->bundleInstances()->forOrganization($org)->unplaced()->lockForUpdate()->find((int) $instanceId);
                if ($instance === null) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_instance_invalid')]);
                }
                $relation->attach($target->id, ['organization_id' => $org->id, 'quantity' => '1', 'bundle_instance_id' => $instance->id]);

                return;
            }
            if ($item->itemType?->requires_serial_number || $serialId !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                if (! $item->itemType?->requires_serial_number || $serialId === null || bccomp($quantity, '1', 4) !== 0) {
                    throw ValidationException::withMessages(['serial_number_id' => __('item.invalid_serial')]);
                }
                $serial = ItemBundleInstances::available(SerialNumber::query())->forOrganization($org)->where('item_id', $item->id)->lockForUpdate()->find((int) $serialId);
                if (! $serial) {
                    throw ValidationException::withMessages(['serial_number_id' => __('item.invalid_serial')]);
                }
                $relation->attach($target->id, ['organization_id' => $org->id, 'quantity' => '1', 'serial_number_id' => $serial->id]);
                $serial->fill(['location_type' => $kind, 'location_id' => $target->id, 'status' => SerialNumberStatus::ATTACHED])->save();

                return;
            }
            if ($item->serialNumbers()->exists()) {
                throw ValidationException::withMessages(['serial_number_id' => __('item.invalid_serial')]);
            }
            $existing = $relation->newPivotQuery()->where('organization_id', $org->id)->where($kind.'_id', $target->id)->whereNull('serial_number_id')->whereNull('bundle_instance_id')->first();
            if (! $existing) {
                $relation->attach($target->id, ['organization_id' => $org->id, 'quantity' => $quantity]);

                return;
            }
            $sum = bcadd(ItemStock::decimal($existing->quantity), $quantity, 4);
            if (bccomp($sum, '9999.9999', 4) > 0) {
                throw ValidationException::withMessages(['quantity' => __('container.invalid_quantity')]);
            }
            $relation->newPivotQuery()->where('id', $existing->id)->update(['quantity' => $sum, 'updated_at' => now()]);
        });
    }

    /** Caller holds the organization lock and verified target ancestry. */
    public function remove(Organization $org, PermissionSet $permissions, Equipment|Shelf $target, int $placement): void
    {
        $kind = $target instanceof Shelf ? 'shelf' : 'equipment';
        abort_unless(self::allowed($permissions, $kind), 403);
        $query = $target->items()->newPivotQuery()->where('organization_id', $org->id)->where('id', $placement);
        $row = $query->lockForUpdate()->first();
        abort_unless($row !== null, 404);
        $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail((int) $row->item_id);
        if ($row->bundle_instance_id !== null || $row->serial_number_id !== null) {
            abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
        }
        if ($row->serial_number_id !== null) {
            $serial = $item->serialNumbers()->lockForUpdate()->findOrFail((int) $row->serial_number_id);
            abort_unless($serial->location_type === $kind && $serial->location_id === $target->id, 409);
            $serial->fill(['location_type' => null, 'location_id' => null, 'status' => SerialNumberStatus::AVAILABLE])->save();
        }
        DB::table('layout_positions')->where('organization_id', $org->id)->where('item_'.$kind.'_id', $placement)->delete();
        $query->delete();
    }
}
