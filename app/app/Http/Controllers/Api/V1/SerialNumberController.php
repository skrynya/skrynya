<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Inventory\InventoryMedia;
use App\Services\SerialNumbers\SerialAccess;
use App\Services\SerialNumbers\SerialDirectory;
use App\Services\SerialNumbers\SerialWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class SerialNumberController
{
    public function __construct(private SerialAccess $access, private SerialDirectory $directory, private SerialWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);

        return response()->json($this->directory->index($request, $org, $permissions, true));
    }

    public function show(Request $request, int $organization, int $serial): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);

        return response()->json($this->directory->detail($org, $permissions, $serial, true));
    }

    public function store(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        $row = $this->writer->save($org, $permissions, $request->all());

        return response()->json($this->directory->detail($org, $permissions, $row->id, true), 201);
    }

    public function update(Request $request, int $organization, int $serial): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $this->writer->save($org, $permissions, $request->all(), $serial);

        return response()->json($this->directory->detail($org, $permissions, $serial, true));
    }

    public function destroy(Request $request, int $organization, int $serial): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'delete');
        $this->writer->delete($org, $permissions, $serial);

        return response()->noContent();
    }

    public function image(Request $request, int $organization, int $serial, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request);

        return $this->media->response($this->directory->record($org, $serial), $field);
    }
}
