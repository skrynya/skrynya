<?php

namespace App\Services\Items;

use App\Authorization\PermissionSet;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Values\ExtraDimension;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Throwable;

final readonly class ItemWriter
{
    public function __construct(private ItemFields $fields, private InventoryMedia $media, private ItemAttributeValues $attributes) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function save(Organization $org, PermissionSet $permissions, array $input, ?int $id = null): Item
    {
        $changes = new InventoryMediaChanges($this->media);
        try {
            $item = DB::transaction(function () use ($org, $permissions, $input, $id, $changes): Item {
                // Same organization lock used by the taxonomy and attribute-definition writers.
                $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
                $item = $id === null ? (new Item)->organization()->associate($org) : Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                $data = $this->fields->validate($item, $input);
                $relations = ItemReferences::prepare($org, $permissions, $data);
                $previousType = $item->item_type_id;
                $previousBundleMode = $item->bundle_mode;
                $previousQuantity = $item->total_quantity;
                $item->fill(Arr::only($data, array_diff($item->getFillable(), ['images', 'extra', 'translations', ...InventoryMedia::FIELDS])));
                $type = $item->item_type_id === null ? null : ItemType::query()->forOrganization($org)->findOrFail($item->item_type_id);
                if ($type && (! $type->is_active || $type->requires_parent) && (! $item->exists || $previousType !== $item->item_type_id)) {
                    throw ValidationException::withMessages(['item_type_id' => __('item.invalid_reference')]);
                }
                if (array_key_exists('variant_group_id', $data)) {
                    abort_unless($permissions->allows('custom_attributes.view'), 403);
                    $groupId = $data['variant_group_id'];
                    if ($groupId !== null && ! \App\Models\Items\ItemVariantGroup::query()->forOrganization($org)->whereKey($groupId)->exists()) {
                        throw ValidationException::withMessages(['variant_group_id' => __('item.invalid_reference')]);
                    }
                    $item->variant_group_id = $groupId === null ? null : (int) $groupId;
                }
                $isBundle = (bool) $type?->supports_bundle_components;
                if ($isBundle) {
                    if ($type->requires_serial_number || $type->requires_parent || $item->variant_group_id !== null || ($item->exists && $item->usedInBundles()->exists())) {
                        throw ValidationException::withMessages(['item_type_id' => __('item.invalid_bundle')]);
                    }
                    if ($item->exists && $previousBundleMode === null && (bccomp($previousQuantity, '0', 4) !== 0 || ItemStock::hasPlacements($item) || $item->serialNumbers()->exists())) {
                        throw ValidationException::withMessages(['item_type_id' => __('item.invalid_bundle')]);
                    }
                    if ($previousBundleMode !== null && ($item->bundle_mode !== $previousBundleMode || $previousType !== $item->item_type_id || $item->isDirty('unit_of_measurement_id'))) {
                        throw ValidationException::withMessages(['bundle_mode' => __('item.bundle_configuration_required')]);
                    }
                    $item->bundle_mode ??= 'virtual';
                    if (bccomp($item->total_quantity, $previousBundleMode === null ? '0' : $previousQuantity, 4) !== 0) {
                        throw ValidationException::withMessages(['total_quantity' => __('item.bundle_stock_managed')]);
                    }
                } elseif ($previousBundleMode !== null || $item->bundle_mode !== null) {
                    throw ValidationException::withMessages(['item_type_id' => __('item.invalid_bundle')]);
                }
                if ($item->exists && ($item->isDirty('item_type_id') || $item->isDirty('unit_of_measurement_id')) && $item->usedInBundles()->exists()) {
                    throw ValidationException::withMessages(['item_type_id' => __('item.bundle_component_in_use')]);
                }
                if ($type?->requires_expiration_date && empty(array_key_exists('expires_at', $data) ? $data['expires_at'] : $item->expires_at)) {
                    throw ValidationException::withMessages(['expires_at' => __('validation.required', ['attribute' => __('item.expires_at')])]);
                }
                $unit = $item->unit_of_measurement_id === null ? null : UnitOfMeasurement::query()->sharedLock()->findOrFail($item->unit_of_measurement_id);
                if ($isBundle && $unit?->allowsFractionalQuantity()) {
                    throw ValidationException::withMessages(['unit_of_measurement_id' => __('item.whole_quantity')]);
                }
                if (! ItemStock::allowsFractionalQuantity($type, $unit) && (ItemStock::isFractional($item->total_quantity)
                    || ($item->exists && ($item->isDirty('unit_of_measurement_id') || $item->isDirty('item_type_id')) && ItemStock::hasFractionalInventory(Item::query()->whereKey($item->id), includeTotal: false)))) {
                    throw ValidationException::withMessages(['total_quantity' => __('item.whole_quantity')]);
                }
                $serial = $data['serial_number'] ?? null;
                if ($serial !== null) {
                    abort_unless($permissions->allows('serial_numbers.create'), 403);
                    if ($item->exists || ! $type?->requires_serial_number) {
                        throw ValidationException::withMessages(['serial_number' => __('item.invalid_serial')]);
                    }
                    if (SerialNumber::query()->forOrganization($org)->where('serial_number', $serial)->exists()) {
                        throw ValidationException::withMessages(['serial_number' => __('validation.unique', ['attribute' => __('item.serial_number')])]);
                    }
                }
                if ($type?->requires_serial_number) {
                    $count = $item->exists ? $item->serialNumbers()->whereNull('bundle_instance_id')->count() : ($serial === null ? 0 : 1);
                    if ((! $item->exists && $count === 0) || ($item->exists && bccomp($item->total_quantity, (string) $count, 4) !== 0)) {
                        throw ValidationException::withMessages(['total_quantity' => __('item.serial_quantity')]);
                    }
                    $item->total_quantity = (string) $count;
                } elseif ($item->exists && $previousType !== $item->item_type_id && $item->serialNumbers()->exists()) {
                    throw ValidationException::withMessages(['item_type_id' => __('item.invalid_serial')]);
                }
                if ($item->exists && ($item->isDirty('total_quantity') || $item->isDirty('item_type_id')) && (bccomp($item->total_quantity, ItemStock::allocated($item), 4) < 0
                    || ($type && ! $type->can_attach_to_storage_locations && ItemStock::hasPlacements($item)))) {
                    throw ValidationException::withMessages(['total_quantity' => __('item.allocated_quantity')]);
                }
                if (array_key_exists('dimension', $data)) {
                    $dimension = ExtraDimension::fromValue($data['dimension']);
                    $item->dimension = $dimension;
                }
                foreach (['expires_at', 'batch_number'] as $key) {
                    if (array_key_exists($key, $data)) {
                        $item->setExtraKey($key, $data[$key]);
                    }
                }
                $item->mergeTranslations($data['translations'] ?? []);
                $definitions = $this->attributes->definitions($org);
                $categories = $relations['categories'] ?? ($item->exists ? $item->categories()->pluck('categories.id')->all() : []);
                $tags = $relations['tags'] ?? ($item->exists ? $item->tags()->pluck('tags.id')->all() : []);
                $this->attributes->write($item, $definitions, $permissions, $data, $categories, $tags, $type);
                app(ItemVariants::class)->syncSignature($item, $categories, $tags, $type);
                $item->save();
                $changes->apply($item, $data);
                if ($item->isDirty()) {
                    $item->save();
                }
                foreach ($relations as $relation => $ids) {
                    $item->{$relation}()->syncWithPivotValues($ids, ['organization_id' => $org->id]);
                }
                if ($serial !== null) {
                    $number = $item->serialNumbers()->make(['serial_number' => $serial]);
                    $number->organization()->associate($org);
                    $number->save();
                }

                return $item;
            });
        } catch (Throwable $error) {
            $changes->rollback();
            throw $error;
        }
        $changes->commit();

        return $item;
    }

    public function delete(Organization $org, int $id): void
    {
        $item = DB::transaction(function () use ($org, $id): Item {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            if ($item->usedInBundles()->exists() || ($item->bundle_mode === 'physical' && bccomp($item->total_quantity, '0', 4) > 0)) {
                throw ValidationException::withMessages(['item' => __('item.bundle_component_in_use')]);
            }
            if (ItemStock::hasPlacements($item) || $item->serialNumbers()->attached()->exists()) {
                throw ValidationException::withMessages(['item' => __('item.delete_notice')]);
            }
            $item->delete();

            return $item;
        });
        $this->media->removeAll($item);
        foreach (app(ItemGallery::class)->paths($item) as $path) {
            $this->media->remove($item, $path);
        }
    }
}
