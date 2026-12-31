<?php

namespace App\Http\Controllers\Equipment;

use App\Authorization\PermissionNames;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentStructure;
use App\Services\Equipment\ShelfDirectory;
use App\Services\Spatial\SpatialLayoutWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final readonly class ShelfController
{
    public function __construct(private EquipmentAccess $access, private ShelfDirectory $directory, private EquipmentStructure $structure, private SpatialLayoutWriter $layouts) {}

    public function show(Request $request, int $organization, int $equipment, int $shelf): Response
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);
        abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW), 403);
        $row = EquipmentAccess::find($org, $equipment);

        return Inertia::render('equipments/Shelf', $this->directory->show($request, $org, $permissions, $row, EquipmentStructure::shelfForEquipment($row, $shelf)));
    }

    public function update(Request $request, int $organization, int $equipment, int $shelf): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'edit');
        abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_EDIT), 403);
        DB::transaction(function () use ($request, $org, $equipment, $shelf): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = EquipmentAccess::find($org, $equipment, true);
            $shelfRow = EquipmentStructure::shelfForEquipment($row, $shelf, lock: true);
            $section = EquipmentStructure::section($row, $shelfRow->equipment_section_id, true);
            $this->structure->saveShelf($section, $request->all(), $shelf);
        });

        return to_route('equipments.shelves.show', compact('organization', 'equipment', 'shelf'));
    }

    public function layout(Request $request, int $organization, int $equipment, int $shelf): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'layout-edit');
        $this->layouts->equipment($org, $request->user(), $equipment, $request->all(), shelfId: $shelf);

        return to_route('equipments.shelves.show', [...compact('organization', 'equipment', 'shelf'), 'section' => 'layout']);
    }
}
