<?php

namespace App\Http\Controllers\Equipment;

use App\Authorization\PermissionNames;
use App\Services\Equipment\CabinetAppearance;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentStructure;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class EquipmentLayoutController
{
    public function __construct(private EquipmentAccess $access, private SpatialPoseWriter $writer) {}

    public function color(Request $request, int $organization, int $equipment): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'layout-edit');
        $data = $request->validate(CabinetAppearance::rules());
        DB::transaction(function () use ($org, $equipment, $data): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            CabinetAppearance::saveWallColor(EquipmentAccess::find($org, $equipment, true), $data['wall_color']);
        });

        return to_route('equipments.show', ['organization' => $organization, 'equipment' => $equipment, 'section' => 'layout']);
    }

    public function update(Request $request, int $organization, int $equipment): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'layout-edit');
        $data = $request->validate(['section_id' => ['required_with:shelf_id', 'nullable', new ShortflakeId], 'shelf_id' => ['required_with:section_id', 'nullable', new ShortflakeId]]);
        DB::transaction(function () use ($request, $org, $permissions, $equipment, $data): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $surface = EquipmentAccess::find($org, $equipment, true);
            if (isset($data['shelf_id'])) {
                abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW), 403);
                $surface = EquipmentStructure::shelf(EquipmentStructure::section($surface, (int) $data['section_id'], true), (int) $data['shelf_id'], true);
            }
            $this->writer->save($org, $permissions, $surface, $request->all());
        });

        return to_route('equipments.show', ['organization' => $organization, 'equipment' => $equipment, 'section' => 'layout']);
    }
}
