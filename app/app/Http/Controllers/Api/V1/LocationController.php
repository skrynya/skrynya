<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\EntityResource;
use App\Services\Inventory\InventoryMedia;
use App\Services\Locations\LocationAccess;
use App\Services\Locations\LocationDirectory;
use App\Services\Locations\LocationWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class LocationController
{
    public function __construct(private LocationAccess $access, private LocationDirectory $directory, private LocationWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        return response()->json($this->directory->index($request, $this->access->resolve($request, $organization), api: true));
    }

    public function show(Request $request, int $organization, int $location): JsonResponse
    {
        return response()->json($this->directory->show($request, $this->access->resolve($request, $organization), $location, api: true));
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        $target = $this->access->resolve($request, $organization, 'create');
        $location = $this->writer->save($target, ['values' => $request->except('translations'), ...$request->only('translations')]);

        return response()->json(['data' => EntityResource::present($location, detail: true), 'capabilities' => $this->directory->capabilities($request->user(), $target)], 201);
    }

    public function update(Request $request, int $organization, int $location): JsonResponse
    {
        $target = $this->access->resolve($request, $organization, 'edit');
        $row = $this->writer->save($target, ['values' => $request->except('translations'), ...$request->only('translations')], $location, partial: true);

        return response()->json(['data' => EntityResource::present($row, detail: true), 'capabilities' => $this->directory->capabilities($request->user(), $target)]);
    }

    public function destroy(Request $request, int $organization, int $location): Response
    {
        $this->writer->delete($this->access->resolve($request, $organization, 'delete'), $location);

        return response()->noContent();
    }

    public function image(Request $request, int $organization, int $location, string $field): StreamedResponse
    {
        $target = $this->access->resolve($request, $organization);

        return $this->media->response($this->access->find($target, $location), $field);
    }
}
