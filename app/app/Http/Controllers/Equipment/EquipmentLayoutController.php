<?php

namespace App\Http\Controllers\Equipment;

use App\Services\Equipment\CabinetAppearance;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Spatial\SpatialLayoutWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class EquipmentLayoutController
{
    public function __construct(private EquipmentAccess $access, private SpatialLayoutWriter $writer) {}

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
        [$org] = $this->access->resolve($request, $organization, 'layout-edit');
        $data = $request->validate(['section_id' => ['required_with:shelf_id', 'nullable', new ShortflakeId], 'shelf_id' => ['required_with:section_id', 'nullable', new ShortflakeId]]);
        $this->writer->equipment($org, $request->user(), $equipment, $request->all(),
            isset($data['shelf_id']) ? (int) $data['shelf_id'] : null,
            isset($data['section_id']) ? (int) $data['section_id'] : null,
        );

        return to_route('equipments.show', ['organization' => $organization, 'equipment' => $equipment, 'section' => 'layout']);
    }
}
