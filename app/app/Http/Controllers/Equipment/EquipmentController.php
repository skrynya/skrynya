<?php

namespace App\Http\Controllers\Equipment;

use App\Http\Responses\EditReturn;
use App\Services\BulkOperations\BulkEntity;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentDirectory;
use App\Services\Equipment\EquipmentWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class EquipmentController
{
    public function __construct(private EquipmentAccess $access, private EquipmentDirectory $directory, private EquipmentWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request, ?int $organization = null): Response
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('equipments/Index', [...$this->directory->index($request, $org, $permissions), 'bulkFields' => BulkEntity::Equipment->fields()]);
    }

    public function show(Request $request, int $organization, int $equipment): Response
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('equipments/Show', $this->directory->show($request, $org, $permissions, $equipment));
    }

    public function store(Request $request, int $organization): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'create');
        $row = $this->writer->save($org, $permissions, $request->all());

        return to_route('equipments.show', [$organization, $row->id]);
    }

    public function update(Request $request, int $organization, int $equipment): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->save($org, $permissions, $request->all(), $equipment);
        $detail = route('equipments.show', [$organization, $equipment]);
        $index = route('equipments.organization', $organization);

        return EditReturn::to($request, $detail, [$detail, $index, route('equipments.index')]);
    }

    public function destroy(Request $request, int $organization, int $equipment): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'delete');
        $this->writer->delete($org, $equipment);

        return to_route('equipments.organization', $organization);
    }

    public function image(Request $request, int $organization, int $equipment, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $this->media->response(EquipmentAccess::find($org, $equipment), $field);
    }
}
