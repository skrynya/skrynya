<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Services\Items\ItemBundleInstances;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class ContainerPlacementWriter
{
    public const LIMIT = 100;

    /** Called inside the container writer's organization lock and transaction.
     * @param  array<string|int, mixed>  $input
     */
    public function add(Organization $org, PermissionSet $permissions, Container $container, array $input): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT), 403);
        $data = Validator::make(['contents' => $input], [
            'contents' => ['array', 'list', 'max:'.self::LIMIT],
            'contents.*' => ['required', 'array:item_id,quantity,serial_ids,bundle_instance_ids'],
            'contents.*.item_id' => ['required', new ShortflakeId, 'distinct'],
            'contents.*.quantity' => ['required', 'numeric', 'between:0.0001,9999.9999', 'decimal:0,4'],
            'contents.*.serial_ids' => ['sometimes', 'array', 'list', 'max:1000'],
            'contents.*.serial_ids.*' => ['required', new ShortflakeId, 'distinct'],
            'contents.*.bundle_instance_ids' => ['sometimes', 'array', 'list', 'max:1000'],
            'contents.*.bundle_instance_ids.*' => ['required', new ShortflakeId, 'distinct'],
        ])->validate()['contents'];
        if (! $container->is_active) {
            throw ValidationException::withMessages(['contents' => __('container.inactive')]);
        }
        $items = ItemStock::withAllocated(Item::query()->forOrganization($org)->whereKey(array_column($data, 'item_id'))->orderBy('id')->lockForUpdate()->with(['itemType', 'unitOfMeasurement' => fn ($q) => $q->sharedLock()]))->get()->keyBy('id');
        foreach ($data as $index => $line) {
            $field = 'contents.'.$index;
            $item = $items->get((int) $line['item_id']);
            if (! $item) {
                throw ValidationException::withMessages([$field => __('container.unavailable_item')]);
            }
            $this->addLine($org, $permissions, $container, $item, $line, $field);
        }
    }

    /** @param array<string, mixed> $line */
    private function addLine(Organization $org, PermissionSet $permissions, Container $container, Item $item, array $line, string $field): void
    {
        if (($block = ContainerPlacementPolicy::blockReason($item)) !== null) {
            throw ValidationException::withMessages([$field => __($block)]);
        }
        $quantity = ItemStock::decimal($line['quantity']);
        if (! ItemStock::allowsFractionalQuantity($item->itemType, $item->unitOfMeasurement) && ItemStock::isFractional($quantity)) {
            throw ValidationException::withMessages([$field.'.quantity' => __('item.whole_quantity')]);
        }
        if (bccomp($quantity, ContainerPlacementPolicy::available($item), 4) > 0) {
            throw ValidationException::withMessages([$field.'.quantity' => __('item.allocated_quantity')]);
        }
        $serialIds = $line['serial_ids'] ?? [];
        $instanceIds = $line['bundle_instance_ids'] ?? [];
        $serialized = (bool) $item->itemType?->requires_serial_number;
        $tracked = ItemBundles::tracked($item);
        if ($serialized || $tracked || $serialIds || $instanceIds) {
            abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
        }

        if ($tracked) {
            $this->addTracked($org, $container, $item, $quantity, $serialIds, $instanceIds, $field);

            return;
        }
        if ($serialized) {
            $this->addSerialized($org, $container, $item, $quantity, $serialIds, $instanceIds, $field);

            return;
        }
        if ($serialIds || $instanceIds || $item->serialNumbers()->exists()) {
            throw ValidationException::withMessages([$field => __('item.invalid_serial')]);
        }

        $this->addQuantity($org, $container, $item, $quantity, $field);
    }

    /**
     * @param  numeric-string  $quantity
     * @param  list<int|string>  $serialIds
     * @param  list<int|string>  $instanceIds
     */
    private function addTracked(Organization $org, Container $container, Item $item, string $quantity, array $serialIds, array $instanceIds, string $field): void
    {
        if ($serialIds || bccomp($quantity, (string) count($instanceIds), 4) !== 0 || ! ContainerPlacementPolicy::hasValidBundleStock($item)) {
            throw ValidationException::withMessages([$field => __('item.bundle_instance_required')]);
        }
        $instances = $item->bundleInstances()->forOrganization($org)->whereKey($instanceIds)->unplaced()->lockForUpdate()->get();
        if ($instances->count() !== count($instanceIds)) {
            throw ValidationException::withMessages([$field => __('item.bundle_instance_invalid')]);
        }
        $relation = $item->storageContainers();
        foreach ($instances as $instance) {
            $relation->attach($container->id, ['organization_id' => $org->id, 'quantity' => '1', 'bundle_instance_id' => $instance->id]);
        }
    }

    /**
     * @param  numeric-string  $quantity
     * @param  list<int|string>  $serialIds
     * @param  list<int|string>  $instanceIds
     */
    private function addSerialized(Organization $org, Container $container, Item $item, string $quantity, array $serialIds, array $instanceIds, string $field): void
    {
        if ($instanceIds || bccomp($quantity, (string) count($serialIds), 4) !== 0) {
            throw ValidationException::withMessages([$field => __('item.invalid_serial')]);
        }
        $serials = ItemBundleInstances::available(SerialNumber::query())->forOrganization($org)->where('item_id', $item->id)->whereKey($serialIds)->lockForUpdate()->get();
        if ($serials->count() !== count($serialIds)) {
            throw ValidationException::withMessages([$field => __('item.invalid_serial')]);
        }
        $relation = $item->storageContainers();
        foreach ($serials as $serial) {
            $relation->attach($container->id, ['organization_id' => $org->id, 'quantity' => '1', 'serial_number_id' => $serial->id]);
            $serial->fill(['location_type' => 'container', 'location_id' => $container->id, 'status' => SerialNumberStatus::ATTACHED])->save();
        }
    }

    /** @param numeric-string $quantity */
    private function addQuantity(Organization $org, Container $container, Item $item, string $quantity, string $field): void
    {
        $relation = $item->storageContainers();
        $existing = $relation->newPivotQuery()->where('container_id', $container->id)->whereNull('serial_number_id')->whereNull('bundle_instance_id')->first();
        if (! $existing) {
            $relation->attach($container->id, ['organization_id' => $org->id, 'quantity' => $quantity]);

            return;
        }
        $sum = bcadd(ItemStock::decimal($existing->quantity), $quantity, 4);
        if (bccomp($sum, '9999.9999', 4) > 0) {
            throw ValidationException::withMessages([$field => __('container.invalid_quantity')]);
        }
        $relation->newPivotQuery()->where('id', $existing->id)->update(['quantity' => $sum, 'updated_at' => now()]);
    }

    public function remove(Organization $org, PermissionSet $permissions, int $containerId, int $placement): void
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT, PermissionNames::CONTAINERS_EDIT), 403);
        DB::transaction(function () use ($org, $permissions, $containerId, $placement) {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $container = Container::query()->forOrganization($org)->lockForUpdate()->findOrFail($containerId);
            $query = $container->items()->newPivotQuery()->where('organization_id', $org->id)->where('id', $placement);
            $row = $query->first();
            abort_unless($row !== null, 404);
            $item = Item::query()->forOrganization($org)->lockForUpdate()->findOrFail((int) $row->item_id);
            if ($row->serial_number_id !== null || $row->bundle_instance_id !== null) {
                abort_unless($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT), 403);
            }
            if ($row->serial_number_id !== null) {
                $serial = $item->serialNumbers()->lockForUpdate()->findOrFail((int) $row->serial_number_id);
                abort_unless($serial->location_type === 'container' && $serial->location_id === $container->id, 409);
                $serial->fill(['location_type' => null, 'location_id' => null, 'status' => SerialNumberStatus::AVAILABLE])->save();
            }
            $query->delete();
        });
    }
}
