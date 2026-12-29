<?php

namespace App\Http\Controllers\Equipment;

use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentPlacement;
use App\Services\Equipment\EquipmentStructure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class EquipmentPlacementController
{
    public function __construct(private EquipmentAccess $access, private EquipmentPlacement $placement) {}

    public function destroy(Request $request, int $organization, int $equipment, int $placement): RedirectResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, 'edit');
        $data = $request->validate(['section_id' => ['required_with:shelf_id', 'nullable', new ShortflakeId], 'shelf_id' => ['required_with:section_id', 'nullable', new ShortflakeId]]);
        DB::transaction(function () use ($org, $permissions, $equipment, $placement, $data): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $target = EquipmentAccess::find($org, $equipment, true);
            if (isset($data['shelf_id'])) {
                abort_unless(EquipmentPlacement::allowed($permissions, 'shelf'), 403);
                $target = EquipmentStructure::shelf(EquipmentStructure::section($target, (int) $data['section_id'], true), (int) $data['shelf_id'], true);
            }
            $this->placement->remove($org, $permissions, $target, $placement);
        });

        return to_route('equipments.show', ['organization' => $organization, 'equipment' => $equipment, 'section' => 'layout']);
    }
}
