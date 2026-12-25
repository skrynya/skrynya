<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\CustomAttributes\AttributeAccess;
use App\Services\CustomAttributes\AttributeDirectory;
use App\Services\CustomAttributes\AttributeWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class CustomAttributeController
{
    public function __construct(private AttributeAccess $access, private AttributeDirectory $directory, private AttributeWriter $writer) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return response()->json($this->directory->index($request, $org, $permissions, api: true));
    }

    public function show(Request $request, int $organization, int $attribute): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization);

        return response()->json($this->directory->detail($org, $permissions, $attribute));
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'create');
        $row = $this->writer->save($org, $permissions, $request->all());

        return response()->json($this->directory->detail($org, $permissions, $row->id), 201);
    }

    public function update(Request $request, int $organization, int $attribute): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->save($org, $permissions, $request->all(), $attribute);

        return response()->json($this->directory->detail($org, $permissions, $attribute));
    }

    public function destroy(Request $request, int $organization, int $attribute): Response
    {
        [$org] = $this->access->resolve($request, $organization, 'delete');
        $this->writer->delete($org, $attribute);

        return response()->noContent();
    }
}
