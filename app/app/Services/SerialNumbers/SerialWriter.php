<?php

namespace App\Services\SerialNumbers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use App\Services\Items\ItemAttributeValues;
use App\Services\Items\ItemSerialNumbers;
use App\Services\Items\ItemStock;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class SerialWriter
{
    public function __construct(private SerialFields $fields, private ItemAttributeValues $attributes, private ItemSerialNumbers $stock, private InventoryMedia $media) {}

    /** @param array<string,mixed> $input */
    public function save(Organization $org, PermissionSet $permissions, array $input, ?int $id = null): SerialNumber
    {
        $changes = new InventoryMediaChanges($this->media);

        return $changes->transaction(function () use ($org, $permissions, $input, $id, $changes): SerialNumber {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $serial = $id === null ? (new SerialNumber)->organization()->associate($org)
                : SerialNumber::query()->forOrganization($org)->findOrFail($id);
            $data = $this->fields->validate($org, $serial, $input);
            if ($serial->exists && isset($data['item_id']) && (int) $data['item_id'] !== $serial->item_id) {
                throw ValidationException::withMessages(['item_id' => __('serial_number.item_locked')]);
            }
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($serial->exists ? $serial->item_id : (int) $data['item_id']);
            if ($id === null) {
                $serial = $this->stock->add($org, $permissions, $item->id, $data);
            } else {
                $serial = SerialNumber::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            }
            if (array_key_exists('serial_number', $data)) {
                $serial->serial_number = $data['serial_number'];
            }
            if (isset($data['status'])) {
                $status = SerialNumberStatus::from($data['status']);
                if ($status !== $serial->status && ($serial->is_attached || ! in_array($status, SerialFields::EDITABLE_STATUSES, true))) {
                    throw ValidationException::withMessages(['status' => __('serial_number.status_locked')]);
                }
                // A legacy orphaned placement pivot also prevents manual status changes.
                if ($status !== $serial->status) {
                    foreach (ItemStock::PLACEMENTS as $relation) {
                        if ($item->{$relation}()->wherePivot('serial_number_id', $serial->id)->exists()) {
                            throw ValidationException::withMessages(['status' => __('serial_number.status_locked')]);
                        }
                    }
                }
                $serial->status = $status;
            }
            if (array_key_exists('dimension', $data)) {
                $serial->setAttribute('dimension', Dimension::fromValue($data['dimension'])?->toStorageArray());
            }
            if (! empty($data['attributes'])) {
                abort_unless($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW), 403);
                $item->load(['categories:id', 'tags:id', 'itemType']);
                $this->attributes->write($serial, $this->fields->definitions($org, $permissions), $permissions, $data, array_values(array_map('intval', $item->categories->modelKeys())), array_values(array_map('intval', $item->tags->modelKeys())), $item->itemType);
            }
            $changes->apply($serial, $data);
            $serial->save();

            return $serial;
        });
    }

    public function delete(Organization $org, PermissionSet $permissions, int $id): void
    {
        $serial = SerialNumber::query()->forOrganization($org)->findOrFail($id);
        $this->stock->delete($org, $permissions, $serial->item_id, $id);
    }
}
