<?php

namespace App\Services\Persons;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Http\Responses\ApiPagination;
use App\Models\General\Person;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Models\Storage\Vehicle;
use App\Services\Containers\ContainerLink;
use App\Services\Directories\EntitySectionSource;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation;

final readonly class PersonRelated
{
    private const SECTIONS = [
        'owned_vehicles' => ['ownedVehicles', [PermissionNames::VEHICLES_VIEW]],
        'owned_containers' => ['ownedContainers', [PermissionNames::CONTAINERS_VIEW]],
        'owned_items' => ['ownedItems', [PermissionNames::ITEMS_VIEW]],
        'owned_serials' => ['ownedSerialNumbers', [PermissionNames::ITEMS_VIEW, PermissionNames::SERIAL_NUMBERS_VIEW]],
        'carried_items' => ['items', [PermissionNames::ITEMS_VIEW]],
    ];

    public function __construct(private InventoryMedia $media) {}

    /** @return array<string, EntitySectionSource> */
    public function sources(Person $person, PermissionSet $permissions): array
    {
        $sources = [];
        foreach (self::SECTIONS as $section => [$relation, $required]) {
            if ($permissions->allows(...$required)) {
                $sources[$section] = new EntitySectionSource(
                    fn () => $this->query($person, $relation),
                    fn (Model $row) => $this->present($row, $section),
                );
            }
        }

        return $sources;
    }

    /** @return array<string, mixed> */
    public function apiPage(Person $person, PermissionSet $permissions, string $section): array
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        [$relation, $required] = self::SECTIONS[$section];
        abort_unless($permissions->allows(...$required), 403);
        $page = $this->query($person, $relation, true)->paginate(ApiPagination::perPage())->withQueryString();

        return ApiPagination::format($page->through(fn (Model $row) => [
            'id' => $row->getKey(),
            'name' => match (true) {
                $row instanceof SerialNumber => $row->serial_number,
                $row instanceof Container => $row->translated_friendly_name ?: $row->code,
                default => $row->getAttribute('translated_name'),
            },
            ...($section === 'carried_items' ? ['placement_id' => $row->getRelation('pivot')->id, 'quantity' => (string) $row->getRelation('pivot')->quantity] : []),
            ...($section === 'owned_items' ? ['quantity_units' => (string) $row->getRelation('pivot')->quantity_units] : []),
            ...($row instanceof SerialNumber ? ['item_id' => $row->item_id] : []),
        ]));
    }

    /** @return Relation<Model, Person, mixed> */
    private function query(Person $person, string $relation, bool $api = false): Relation
    {
        $query = $person->{$relation}();
        $model = $query->getRelated();
        $query->where($model->qualifyColumn('organization_id'), $person->organization_id);
        if ($query instanceof BelongsToMany) {
            $query->wherePivot('organization_id', $person->organization_id);
        }
        if (! $api && $relation === 'ownedVehicles') {
            $query->with('directoryPhoto');
        }

        return $relation === 'items' ? $query->orderByPivot('id') : $query->orderBy($model->qualifyColumn('id'));
    }

    /** @return array<string, mixed> */
    private function present(Model $row, string $section): array
    {
        if ($row instanceof SerialNumber) {
            return ['id' => $row->id, 'name' => $row->serial_number, 'icon' => 'scan-line',
                'href' => route('items.show', [$row->organization_id, $row->item_id], absolute: false)];
        }
        if ($row instanceof Container) {
            return ['id' => $row->id, 'name' => $row->translated_friendly_name ?: $row->code, 'subtitle' => $row->code, 'icon' => 'box', 'image' => $this->media->url($row, 'image'), 'href' => ContainerLink::href($row)];
        }
        if ($row instanceof Vehicle) {
            return ['id' => $row->id, 'name' => $row->translated_name, 'icon' => $row->icon ?: 'car', 'image' => $this->media->url($row, 'image'),
                'href' => route('vehicles.show', [$row->organization_id, $row->id], absolute: false)];
        }
        if (! $row instanceof Item) {
            throw new \LogicException('Unsupported person relation.');
        }
        $pivot = $row->getRelation('pivot');

        return ['id' => $section === 'carried_items' ? $pivot->id : $row->id, 'name' => $row->translated_name, 'icon' => $row->icon ?: 'package',
            'image' => $this->media->url($row, 'image'), 'href' => route('items.show', [$row->organization_id, $row->id], absolute: false),
            'subtitle' => $section === 'carried_items' ? __('person.quantity').': '.$pivot->quantity : null];
    }
}
