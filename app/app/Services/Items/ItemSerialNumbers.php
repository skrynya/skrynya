<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemSerialNumbers
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function add(Organization $org, PermissionSet $permissions, int $itemId, array $input): SerialNumber
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_EDIT, PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_CREATE), 403);

        return DB::transaction(function () use ($org, $itemId, $input): SerialNumber {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($itemId);
            if (! $item->itemType?->requires_serial_number) {
                throw ValidationException::withMessages(['serial_number' => __('item.invalid_serial')]);
            }
            $data = Validator::make($input, ['serial_number' => ['required', 'string', 'max:255', Rule::unique(SerialNumber::class, 'serial_number')->where('organization_id', $org->id)]])->validate();
            $serial = $item->serialNumbers()->make($data);
            $serial->organization()->associate($org);
            $serial->save();
            $item->total_quantity = (string) $item->serialNumbers()->whereNull('bundle_instance_id')->count();
            $item->save();

            return $serial;
        });
    }

    public function delete(Organization $org, PermissionSet $permissions, int $itemId, int $serialId): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_EDIT, PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_DELETE), 403);
        $serial = DB::transaction(function () use ($org, $itemId, $serialId): SerialNumber {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($itemId);
            $serial = $item->serialNumbers()->lockForUpdate()->findOrFail($serialId);
            if ($serial->location_id !== null || $serial->bundle_instance_id !== null || $serial->status !== SerialNumberStatus::AVAILABLE) {
                throw ValidationException::withMessages(['serial_number' => __('item.invalid_serial')]);
            }
            foreach (ItemStock::PLACEMENTS as $relation) {
                if ($item->{$relation}()->wherePivot('serial_number_id', $serial->id)->exists()) {
                    throw ValidationException::withMessages(['serial_number' => __('item.invalid_serial')]);
                }
            }
            $count = $item->serialNumbers()->whereNull('bundle_instance_id')->count() - 1;
            if (bccomp((string) $count, ItemStock::allocated($item), 4) < 0) {
                throw ValidationException::withMessages(['serial_number' => __('item.allocated_quantity')]);
            }
            $serial->delete();
            if ($item->itemType?->requires_serial_number) {
                $item->total_quantity = (string) $count;
                $item->save();
            }

            return $serial;
        });
        DB::afterCommit(fn () => app(InventoryMedia::class)->removeAll($serial));
    }
}
