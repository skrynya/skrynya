<?php

namespace App\Http\Controllers\Equipment;

use App\Authorization\PermissionNames;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentStructure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final readonly class EquipmentStructureController
{
    public function __construct(private EquipmentAccess $access, private EquipmentStructure $structure) {}

    public function storeSection(Request $request, int $organization, int $equipment): RedirectResponse
    {
        return $this->change($request, $organization, $equipment, fn ($row) => $this->structure->saveSection($row, $request->all(), null));
    }

    public function updateSection(Request $request, int $organization, int $equipment, int $section): RedirectResponse
    {
        return $this->change($request, $organization, $equipment, fn ($row) => $this->structure->saveSection($row, $request->all(), $section));
    }

    public function destroySection(Request $request, int $organization, int $equipment, int $section): RedirectResponse
    {
        return $this->change($request, $organization, $equipment, fn ($row) => $this->structure->deleteSection(EquipmentStructure::section($row, $section, true)));
    }

    public function storeShelf(Request $request, int $organization, int $equipment, int $section): RedirectResponse
    {
        return $this->change($request, $organization, $equipment, fn ($row) => $this->structure->saveShelf(EquipmentStructure::section($row, $section, true), $request->all(), null), PermissionNames::SHELFS_CREATE);
    }

    public function updateShelf(Request $request, int $organization, int $equipment, int $section, int $shelf): RedirectResponse
    {
        return $this->change($request, $organization, $equipment, fn ($row) => $this->structure->saveShelf(EquipmentStructure::section($row, $section, true), $request->all(), $shelf), PermissionNames::SHELFS_EDIT);
    }

    public function destroyShelf(Request $request, int $organization, int $equipment, int $section, int $shelf): RedirectResponse
    {
        return $this->change($request, $organization, $equipment, fn ($row) => $this->structure->deleteShelf(EquipmentStructure::shelf(EquipmentStructure::section($row, $section, true), $shelf, true)), PermissionNames::SHELFS_DELETE);
    }

    private function change(Request $request, int $organization, int $equipment, \Closure $callback, ?string $shelfAbility = null): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'edit');
        abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW) && ($shelfAbility === null || $permissions->allows($shelfAbility)), 403);
        DB::transaction(function () use ($org, $equipment, $callback): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $callback(EquipmentAccess::find($org, $equipment, true));
        });

        return to_route('equipments.show', ['organization' => $organization, 'equipment' => $equipment, 'section' => 'structure']);
    }
}
