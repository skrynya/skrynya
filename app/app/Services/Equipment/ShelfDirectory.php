<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Measurements\DimensionFields;
use Illuminate\Http\Request;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ShelfDirectory
{
    public function __construct(private EquipmentScene $scene, private ShelfContents $contents) {}

    /** @return array<string,mixed> */
    public function show(Request $request, Organization $org, PermissionSet $permissions, Equipment $equipment, Shelf $shelf): array
    {
        abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW), 403);
        $canEdit = $permissions->allows(PermissionNames::EQUIPMENTS_EDIT, PermissionNames::SHELFS_EDIT);
        $canManage = EquipmentPlacement::allowed($permissions, 'shelf');
        $canManageContainers = ShelfContents::canManageContainers($permissions);
        $shelf->loadCount(ShelfContents::countRelations($org->id, $permissions));
        $items = $shelf->getAttribute('items_count') === null ? null : (int) $shelf->getAttribute('items_count');
        $containers = $shelf->getAttribute('containers_count') === null ? null : (int) $shelf->getAttribute('containers_count');
        $sections = ['information', ...($items !== null && ($items > 0 || $canManage) ? ['contents'] : []), ...($containers !== null && ($containers > 0 || $canManageContainers) ? ['containers'] : []), 'layout'];
        $active = $request->query('section', 'information');
        if (! in_array($active, $sections, true)) {
            $active = 'information';
        }

        return [
            'organization' => ['id' => $org->id, 'name' => $org->translated_name],
            'equipment' => ['id' => $equipment->id, 'name' => $equipment->translated_friendly_name, 'href' => route('equipments.show', ['organization' => $org->id, 'equipment' => $equipment->id, 'section' => 'structure'], absolute: false)],
            'shelf' => [
                ...$this->scene->readShelf($shelf, $permissions, withContents: false),
                'sectionName' => $shelf->equipmentSection->translated_friendly_name, 'sectionId' => $shelf->equipment_section_id,
                'dimensions' => DimensionFields::values($shelf->dimension),
            ],
            'canEditShelf' => $canEdit, 'canManageContents' => $canManage, 'canManageContainers' => $canManageContainers,
            'canEditLayout' => $permissions->allows(PermissionNames::EQUIPMENTS_LAYOUT_EDIT),
            'schema' => $canEdit ? app(FormSchemaBuilder::class)->build(Shelf::class, FormMode::Edit)->toArray() : null,
            'activeSection' => $active, 'sections' => $sections, 'itemsCount' => $items, 'containersCount' => $containers,
            'contents' => $active === 'contents' ? $this->contents->items($org, $permissions, $shelf) : null,
            'containers' => $active === 'containers' ? $this->contents->containers($org, $permissions, $shelf) : null,
            // Keep cabinet geometry (independent rows/tiers) but load contents only for this shelf.
            'scene' => $active === 'layout' ? $this->scene->read($equipment, $permissions, withContents: true, focusShelf: $shelf->id) : null,
        ];
    }
}
