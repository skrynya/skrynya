<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Responses\ApiPagination;
use App\Models\Storage\Vehicle;
use App\Services\Inventory\InventoryMedia;
use App\Services\Vehicles\VehicleAccess;
use App\Services\Vehicles\VehicleContents;
use App\Services\Vehicles\VehicleDirectory;
use App\Services\Vehicles\VehicleFields;
use App\Services\Vehicles\VehicleGallery;
use App\Services\Vehicles\VehicleWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class VehicleController
{
    public function __construct(private VehicleAccess $access, private VehicleDirectory $directory, private VehicleWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return response()->json($this->directory->index($request, $org, $permissions, true));
    }

    public function show(Request $request, int $organization, int $vehicle): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return response()->json($this->directory->show($request, $org, $permissions, $vehicle, true));
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        return $this->save($request, $organization);
    }

    public function update(Request $request, int $organization, int $vehicle): JsonResponse
    {
        return $this->save($request, $organization, $vehicle);
    }

    private function save(Request $request, int $organization, ?int $id = null): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, $id === null ? 'create' : 'edit');
        $row = $this->writer->save($org, $permissions, VehicleFields::input($request), $id);

        return response()->json($this->directory->show($request, $org, $permissions, $row->id, true), $id === null ? 201 : 200);
    }

    public function related(Request $request, int $organization, int $vehicle, string $relation, VehicleContents $contents): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);
        $row = Vehicle::query()->forOrganization($org)->findOrFail($vehicle);
        $source = $contents->sources($row, VehicleAccess::capabilities($permissions), true)[$relation] ?? null;
        abort_unless($source !== null, 403);

        return response()->json(ApiPagination::format(($source->query)()->paginate(ApiPagination::perPage())->withQueryString()->through($source->present)));
    }

    public function galleryImage(Request $request, int $organization, int $vehicle, string $image, VehicleGallery $gallery): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $gallery->response(Vehicle::query()->forOrganization($org)->findOrFail($vehicle), $image);
    }

    public function image(Request $request, int $organization, int $vehicle, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $this->media->response(Vehicle::query()->forOrganization($org)->findOrFail($vehicle), $field);
    }
}
