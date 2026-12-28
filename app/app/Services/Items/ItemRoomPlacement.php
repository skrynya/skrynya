<?php

namespace App\Services\Items;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Item;
use App\Models\Room\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class ItemRoomPlacement
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function save(Organization $org, PermissionSet $permissions, int $id, array $input, bool $increment = false): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_EDIT, ...OrganizationAccessRequirements::for('rooms', 'edit')), 403);
        $data = Validator::make($input, [
            'room_id' => ['required', new ShortflakeId],
            'quantity' => ['required', 'numeric', 'between:0.0001,9999.9999', 'decimal:0,4'],
            'serial_number_id' => ['nullable', new ShortflakeId],
            'bundle_instance_id' => ['nullable', new ShortflakeId],
        ])->validate();
        DB::transaction(function () use ($org, $permissions, $id, $data, $increment): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $room = Room::query()->forOrganization($org)->where('is_active', true)->lockForUpdate()->findOrFail((int) $data['room_id']);
            $type = $item->itemType;
            if ($item->bundle_mode === 'virtual' || ($increment && ItemBundleInventory::personOwned($item))) {
                throw ValidationException::withMessages(['room_id' => __('item.invalid_placement')]);
            }
            if ($type && (! $type->can_attach_to_storage_locations || ! $type->is_physical)) {
                throw ValidationException::withMessages(['room_id' => __('item.invalid_placement')]);
            }
            $quantity = ItemStock::decimal($data['quantity']);
            $unit = $item->unit_of_measurement_id === null ? null : UnitOfMeasurement::query()->sharedLock()->findOrFail($item->unit_of_measurement_id);
            if (! ItemStock::allowsFractionalQuantity($type, $unit) && ItemStock::isFractional($quantity)) {
                throw ValidationException::withMessages(['quantity' => __('item.whole_quantity')]);
            }
            $instanceId = $data['bundle_instance_id'] ?? null;
            $tracked = ItemBundles::tracked($item);
            if ($tracked || $instanceId !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                if (! $tracked || $instanceId === null || bccomp($quantity, '1', 4) !== 0 || ! empty($data['serial_number_id'])) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_instance_required')]);
                }
                if (ItemBundleInstances::legacyPlacement($item) || $item->bundleInstances()->count() !== (int) $item->total_quantity) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_legacy_placement')]);
                }
                $instance = $item->bundleInstances()->forOrganization($org)->lockForUpdate()->find((int) $instanceId);
                if ($instance === null && $increment) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_instance_invalid')]);
                }
                abort_unless($instance !== null, 404);
                if ($instance->rooms()->exists() || $instance->containers()->exists()) {
                    throw ValidationException::withMessages(['bundle_instance_id' => __('item.bundle_instance_invalid')]);
                }
                if (bccomp(bcsub($item->total_quantity, ItemStock::allocated($item), 4), '1', 4) < 0) {
                    throw ValidationException::withMessages(['quantity' => __('item.allocated_quantity')]);
                }
                $item->rooms()->attach($room->id, ['organization_id' => $org->id, 'quantity' => '1', 'bundle_instance_id' => $instance->id]);

                return;
            }
            $serialId = $data['serial_number_id'] ?? null;
            $number = null;
            if ($serialId !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                $number = $item->serialNumbers()->available()->lockForUpdate()->find((int) $serialId);
                if ($number === null && $increment) {
                    throw ValidationException::withMessages(['serial_number_id' => __('item.invalid_serial')]);
                }
                abort_unless($number !== null, 404);
            }
            if (($type?->requires_serial_number && $number === null) || ($number !== null && (! $type?->requires_serial_number || bccomp($quantity, '1', 4) !== 0)) || ($increment && ! $type?->requires_serial_number && $item->serialNumbers()->exists())) {
                throw ValidationException::withMessages(['serial_number_id' => __('item.invalid_serial')]);
            }
            $relation = $item->rooms();
            $existing = $number === null ? $relation->newPivotQuery()->where('room_id', $room->id)->whereNull('serial_number_id')->whereNull('bundle_instance_id')->first() : null;
            $available = bcsub($item->total_quantity, ItemStock::allocated($item), 4);
            if ($existing && ! $increment) {
                $available = bcadd($available, ItemStock::decimal($existing->quantity), 4);
            }
            if (bccomp($quantity, $available, 4) > 0) {
                throw ValidationException::withMessages(['quantity' => __('item.allocated_quantity')]);
            }
            if ($existing) {
                $placedQuantity = $increment ? bcadd(ItemStock::decimal($existing->quantity), $quantity, 4) : $quantity;
                if (bccomp($placedQuantity, '9999.9999', 4) > 0) {
                    throw ValidationException::withMessages(['quantity' => __('container.invalid_quantity')]);
                }
                $relation->newPivotQuery()->where('id', $existing->id)->update(['quantity' => $placedQuantity, 'updated_at' => now()]);
            } else {
                $relation->attach($room->id, ['organization_id' => $org->id, 'quantity' => $quantity, 'serial_number_id' => $number?->id]);
            }
            if ($number) {
                $number->fill(['location_type' => 'room', 'location_id' => $room->id, 'status' => SerialNumberStatus::ATTACHED])->save();
            }
        });
    }

    public function delete(Organization $org, PermissionSet $permissions, int $id, int $placement): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_EDIT, ...OrganizationAccessRequirements::for('rooms', 'edit')), 403);
        DB::transaction(function () use ($org, $permissions, $id, $placement): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $relation = $item->rooms();
            $row = $relation->newPivotQuery()->where('organization_id', $org->id)->where('id', $placement)->first();
            abort_unless($row !== null, 404);
            if ($row->bundle_instance_id !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
            }
            if ($row->serial_number_id !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
                $serial = $item->serialNumbers()->lockForUpdate()->findOrFail((int) $row->serial_number_id);
                abort_unless($serial->location_type === 'room' && $serial->location_id === $row->room_id, 409);
                $serial->fill(['location_type' => null, 'location_id' => null, 'status' => SerialNumberStatus::AVAILABLE])->save();
            }
            $relation->newPivotQuery()->where('id', $placement)->delete();
        });
    }
}
