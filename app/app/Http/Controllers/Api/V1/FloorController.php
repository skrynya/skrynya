<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\EntityResource;
use App\Models\Floor\Floor;
use App\Services\Floors\FloorAccess;
use App\Services\Floors\FloorDirectory;
use App\Services\Floors\FloorWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class FloorController
{
    public function __construct(private FloorAccess $access, private FloorDirectory $directory, private FloorWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        return response()->json($this->directory->index($request, $this->access->resolve($request, $organization), api: true));
    }

    public function show(Request $request, int $organization, int $floor): JsonResponse
    {
        return response()->json($this->directory->show($request, $this->access->resolve($request, $organization), $floor, api: true));
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        $target = $this->access->resolve($request, $organization, 'create');
        $floor = $this->writer->save($target, $request->only(['location_id', 'floor_number', 'display_label', 'image', 'image_header', 'translations']));

        return response()->json(['data' => EntityResource::present($floor, detail: true), 'capabilities' => $this->directory->capabilities($request->user(), $target)], 201);
    }

    public function update(Request $request, int $organization, int $floor): JsonResponse
    {
        $target = $this->access->resolve($request, $organization, 'edit');
        $row = $this->writer->save($target, $request->only(['location_id', 'floor_number', 'display_label', 'image', 'image_header', 'translations']), $floor, partial: true);

        return response()->json(['data' => EntityResource::present($row, detail: true), 'capabilities' => $this->directory->capabilities($request->user(), $target)]);
    }

    public function destroy(Request $request, int $organization, int $floor): Response
    {
        $this->writer->delete($this->access->resolve($request, $organization, 'delete'), $floor);

        return response()->noContent();
    }

    public function image(Request $request, int $organization, int $floor, string $field): StreamedResponse
    {
        $target = $this->access->resolve($request, $organization);

        return $this->media->response(Floor::query()->forOrganization($target)->findOrFail($floor), $field);
    }
}
