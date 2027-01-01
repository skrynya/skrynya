<?php

namespace App\Services\Items;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerContents;
use App\Services\Containers\ContainerWriter;
use App\Services\Equipment\EquipmentPlacement;
use App\Services\Inventory\InventoryIcons;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ItemQuickPlacement
{
    public function __construct(private ContainerContents $contents, private ContainerWriter $containers, private ItemRoomPlacement $rooms, private EquipmentPlacement $equipment) {}

    /** @return array{room:bool,container:bool,equipment:bool,shelf:bool} */
    public static function capabilities(PermissionSet $permissions): array
    {
        return [
            'equipment' => EquipmentPlacement::allowed($permissions, 'equipment'),
            'shelf' => EquipmentPlacement::allowed($permissions, 'shelf'),
            'room' => $permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT, ...OrganizationAccessRequirements::for('rooms', 'edit')),
            'container' => $permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT, PermissionNames::CONTAINERS_VIEW, PermissionNames::CONTAINERS_EDIT),
        ];
    }

    /** The catalogue batches allocation sums and loads the type/unit before calling this. */
    public static function hasAvailableStock(Item $item, PermissionSet $permissions): bool
    {
        $type = $item->itemType;
        if ($item->bundle_mode === 'virtual' || ($type !== null && (! $type->is_physical || ! $type->can_attach_to_storage_locations))
            || ($type?->requires_serial_number && ! $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT))) {
            return false;
        }

        if ($type?->requires_serial_number && (int) $item->getAttribute('available_serial_numbers_count') === 0) {
            return false;
        }

        $available = bcsub($item->total_quantity, ItemStock::allocatedFromProjection($item), 4);
        $minimum = ItemStock::allowsFractionalQuantity($type, $item->unitOfMeasurement) ? '0.0001' : '1';

        return bccomp($available, $minimum, 4) >= 0;
    }

    /** @return array<string,mixed> */
    public function options(Organization $org, PermissionSet $permissions, int $item, string $destination, ?int $destinationId = null): array
    {
        abort_unless(self::capabilities($permissions)[$destination] ?? false, 403);
        // The existing placement projection already validates physical type, unused stock and serial/kit identities.
        $row = $this->contents->draftRows($org, $permissions, [$item])[0];
        abort_unless($row['card'] !== null, 404);
        if (in_array($destination, ['equipment', 'shelf'], true)) {
            $options = $destination === 'equipment'
                ? Equipment::query()->forOrganization($org)->when($destinationId !== null, fn ($q) => $q->whereKey($destinationId))->orderBy('friendly_name')->get()->map(fn ($row) => ['value' => $row->id, 'label' => $row->translated_friendly_name.' · '.$row->code, 'icon' => $row->icon, 'disabled' => false])->all()
                : Shelf::query()->forOrganization($org)->when($destinationId !== null, fn ($q) => $q->whereKey($destinationId))->with('equipmentSection.equipment')->orderBy('order_position')->get()->map(fn ($row) => ['value' => $row->id, 'label' => $row->equipmentSection?->equipment->translated_friendly_name.' · '.$row->translated_name, 'icon' => 'shelving-unit', 'disabled' => false])->all();

            return ['item' => Arr::except($row, ['card']), 'destinations' => $options];
        }
        $options = $destination === 'room'
            ? Room::query()->forOrganization($org)->when($destinationId !== null, fn ($q) => $q->whereKey($destinationId))->where('is_active', true)->with('floor.location')->orderByTranslation('friendly_name')->orderBy('id')->get()
                ->map(fn (Room $room) => ['value' => $room->id, 'label' => $room->floor->location->translated_name.' · '.$room->floor->name.' · '.$room->translated_friendly_name, 'icon' => $room->icon, 'disabled' => false])->all()
            : Container::query()->forOrganization($org)->when($destinationId !== null, fn ($q) => $q->whereKey($destinationId))->where('is_active', true)->orderByTranslation('friendly_name')->orderBy('id')->get(['id', 'friendly_name', 'code', 'translations'])
                ->map(fn (Container $container) => ['value' => $container->id, 'label' => $container->translated_friendly_name.' · '.$container->code, 'icon' => InventoryIcons::for('container'), 'disabled' => false])->all();

        return ['item' => Arr::except($row, ['card']), 'destinations' => $options];
    }

    /** @param array<string,mixed> $input */
    public function save(Organization $org, PermissionSet $permissions, int $item, array $input): void
    {
        $data = Validator::make($input, [
            'destination' => ['required', 'in:room,container,equipment,shelf'],
            'destination_id' => ['required', new ShortflakeId],
            'quantity' => ['required', 'numeric', 'between:0.0001,9999.9999', 'decimal:0,4'],
            'serial_number_id' => ['nullable', new ShortflakeId],
            'bundle_instance_id' => ['nullable', new ShortflakeId],
        ])->validate();
        abort_unless(self::capabilities($permissions)[$data['destination']], 403);
        abort_unless(Item::query()->forOrganization($org)->whereKey($item)->exists(), 404);
        $destinationId = (int) $data['destination_id'];
        try {
            if (in_array($data['destination'], ['equipment', 'shelf'], true)) {
                $this->equipment->add($org, $permissions, $data['destination'], $destinationId, $item, $data);

                return;
            }
            if ($data['destination'] === 'room') {
                $this->rooms->save($org, $permissions, $item, [
                    'room_id' => $destinationId, 'quantity' => $data['quantity'],
                    'serial_number_id' => $data['serial_number_id'] ?? null, 'bundle_instance_id' => $data['bundle_instance_id'] ?? null,
                ], increment: true);

                return;
            }
            $this->containers->save($org, $permissions, ['contents' => [[
                'item_id' => $item, 'quantity' => $data['quantity'],
                'serial_ids' => isset($data['serial_number_id']) ? [$data['serial_number_id']] : [],
                'bundle_instance_ids' => isset($data['bundle_instance_id']) ? [$data['bundle_instance_id']] : [],
            ]]], $destinationId);
        } catch (ValidationException $error) {
            // Translate nested container validation paths back to the single-item form.
            $errors = [];
            foreach ($error->errors() as $key => $messages) {
                $field = match (true) {
                    $key === 'room_id' => 'destination_id',
                    $key === 'contents.0.quantity' => 'quantity',
                    str_starts_with($key, 'contents.0.serial_ids') => 'serial_number_id',
                    str_starts_with($key, 'contents.0.bundle_instance_ids') => 'bundle_instance_id',
                    str_starts_with($key, 'contents') => 'placement',
                    default => $key,
                };
                $errors[$field] = [...($errors[$field] ?? []), ...$messages];
            }
            throw ValidationException::withMessages($errors);
        }
    }
}
