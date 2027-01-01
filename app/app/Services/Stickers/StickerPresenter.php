<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerLink;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Model;

final readonly class StickerPresenter
{
    /**
     * @param  array<array-key,mixed>  $contents
     * @return array<string,mixed>
     */
    public function present(Model $row, string $type, PermissionSet $permissions, StickerMedia $images, array $contents = []): array
    {
        $org = (int) $row->getAttribute('organization_id');
        $id = (int) $row->getKey();
        $image = $row instanceof InventoryMediaOwner ? $images->image($row) : null;
        $entity = ['id' => $id];
        $parent = null;
        $title = match (true) {
            $row instanceof Item, $row instanceof Location => $row->translated_name,
            $row instanceof Shelf => $row->translated_name,
            $row instanceof Floor => $row->name,
            $row instanceof SerialNumber => $row->item->translated_name,
            default => (string) $row->getAttribute('translated_friendly_name'),
        };
        $code = match (true) {
            $row instanceof SerialNumber => $row->serial_number,
            $row instanceof Item => $row->ean?->__toString() ?? '#'.$id,
            $row instanceof Floor => (string) $row->floor_number,
            $row instanceof Room => $row->room_number !== null ? (string) $row->room_number : $row->url,
            $row instanceof Shelf => (string) $row->order_position,
            default => (string) $row->getAttribute('code'),
        };
        $path = match (true) {
            $row instanceof Container => ContainerLink::href($row),
            $row instanceof Shelf => route('equipments.shelves.show', ['organization' => $org, 'equipment' => $row->equipmentSection->equipment_id, 'shelf' => $id], absolute: false),
            $row instanceof SerialNumber => route('stickers.serial', ['organization' => $org, 'serial' => $id], absolute: false),
            $row instanceof Item => route('items.show', ['organization' => $org, 'item' => $id], absolute: false),
            $row instanceof Equipment => route('equipments.show', ['organization' => $org, 'equipment' => $id], absolute: false),
            $row instanceof Floor => route('floors.show', ['organization' => $org, 'floor' => $id], absolute: false),
            $row instanceof Room => route('rooms.show', ['organization' => $org, 'room' => $id], absolute: false),
            default => route('locations.show', ['organization' => $org, 'location' => $id], absolute: false),
        };
        $url = $images->api ? rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/') : url($path);
        if ($row instanceof Item) {
            $entity += ['translated_name' => $title, 'ean' => $row->ean?->__toString(), 'total_quantity' => $row->displayedQuantity(), 'unit_of_measurement' => $row->unitOfMeasurement?->translated_short_name, 'batch_number' => $row->batch_number];
        } elseif ($row instanceof SerialNumber) {
            $itemImage = $images->image($row->item);
            $image = $image ?? $itemImage;
            $entity += ['serial_number' => $row->serial_number, 'status' => $row->status->value, 'item' => ['id' => $row->item_id, 'translated_name' => $title, 'image' => $itemImage]];
        } elseif ($row instanceof Container) {
            $entity += ['code' => $row->code, 'translated_name' => $title, 'container_type_name' => $permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW) ? $row->containerType?->translated_name : null];
        } elseif ($row instanceof Room) {
            $entity += ['room_number' => $row->room_number, 'translated_friendly_name' => $title, 'url' => $row->url];
            $parent = $row->floor->name;
        } elseif ($row instanceof Floor) {
            $parent = $row->location->translated_name;
        } elseif ($row instanceof Shelf) {
            $parent = $row->equipmentSection->equipment->translated_friendly_name.' · '.$row->equipmentSection->translated_friendly_name;
        }
        if ($row instanceof Room || $row instanceof Shelf || $row instanceof Equipment || $row instanceof Container || $row instanceof Item) {
            $entity['dimension'] = DimensionFields::values($row->dimension);
        }

        return ['id' => $id, 'type' => $type, 'title' => $title, 'code' => $code, 'url' => $url, 'parentInfo' => $parent, 'image' => $image, 'entity' => [...$entity, ...$contents]];
    }
}
