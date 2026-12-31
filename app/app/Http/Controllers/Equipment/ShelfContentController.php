<?php

namespace App\Http\Controllers\Equipment;

use App\Authorization\PermissionNames;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentStructure;
use App\Services\Equipment\ShelfContents;
use App\Services\Equipment\ShelfContentWriter;
use App\Services\Items\ItemStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class ShelfContentController
{
    public function __construct(private EquipmentAccess $access, private ShelfContents $contents, private ShelfContentWriter $writer) {}

    public function choices(Request $request, int $organization, int $equipment, int $shelf): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'edit');
        abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_EDIT), 403);
        EquipmentStructure::shelfForEquipment(EquipmentAccess::find($org, $equipment), $shelf);
        $data = $request->validate(['kind' => ['required', 'in:item,container'], 'search' => ['nullable', 'string', 'max:100']]);
        $search = trim($data['search'] ?? '');

        return response()->json(['data' => $data['kind'] === 'container' ? $this->contents->containerChoices($org, $permissions, $search) : $this->contents->itemChoices($org, $permissions, $search)]);
    }

    public function quantity(Request $request, int $organization, int $equipment, int $shelf, int $placement): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit');
        $data = $request->validate(['quantity' => ['required', 'numeric', 'between:0.0001,9999.9999', 'decimal:0,4']]);
        $this->writer->quantity($org, $request->user(), $equipment, $shelf, $placement, ItemStock::decimal($data['quantity']));

        return to_route('equipments.shelves.show', [...compact('organization', 'equipment', 'shelf'), 'section' => 'contents']);
    }

    public function destroy(Request $request, int $organization, int $equipment, int $shelf, int $placement): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->remove($org, $request->user(), $equipment, $shelf, $placement);

        return to_route('equipments.shelves.show', [...compact('organization', 'equipment', 'shelf'), 'section' => $request->input('section') === 'layout' ? 'layout' : 'contents']);
    }

    public function addContainer(Request $request, int $organization, int $equipment, int $shelf): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit');
        $data = $request->validate(['container_id' => ['required', new ShortflakeId]]);
        $this->writer->addContainer($org, $request->user(), $equipment, $shelf, (int) $data['container_id']);

        return to_route('equipments.shelves.show', [...compact('organization', 'equipment', 'shelf'), 'section' => 'containers']);
    }

    public function removeContainer(Request $request, int $organization, int $equipment, int $shelf, int $container): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->removeContainer($org, $request->user(), $equipment, $shelf, $container);

        return to_route('equipments.shelves.show', [...compact('organization', 'equipment', 'shelf'), 'section' => 'containers']);
    }
}
