<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Contracts\InventoryMediaOwner;
use App\Services\Catalog\CatalogAccess;
use App\Services\Catalog\CatalogDirectory;
use App\Services\Catalog\CatalogKind;
use App\Services\Catalog\CatalogWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class CatalogController
{
    public function __construct(private CatalogAccess $access, private CatalogDirectory $directory, private CatalogWriter $writer, private InventoryMedia $media) {}

    private function kind(Request $request): CatalogKind
    {
        return CatalogKind::from($request->route('catalog'));
    }

    public function index(Request $request): JsonResponse
    {
        $kind = $this->kind($request);
        [$org, $permissions] = $this->access->resolve($request, $kind);

        return response()->json($this->directory->index($request, $kind, $org, $permissions, true));
    }

    public function show(Request $request): JsonResponse
    {
        $kind = $this->kind($request);
        [$org, $permissions] = $this->access->resolve($request, $kind);

        return response()->json($this->directory->detail($request, $kind, $org, $permissions, (int) $request->route('record'), true));
    }

    public function store(Request $request): JsonResponse
    {
        $kind = $this->kind($request);
        [$org, $permissions] = $this->access->resolve($request, $kind, 'create');
        $row = $this->writer->save($kind, $org, $permissions, $request->all());

        return response()->json($this->directory->detail($request, $kind, $org, $permissions, (int) $row->getKey(), true), 201);
    }

    public function update(Request $request): JsonResponse
    {
        $kind = $this->kind($request);
        [$org, $permissions] = $this->access->resolve($request, $kind, 'edit');
        $row = $this->writer->save($kind, $org, $permissions, $request->all(), (int) $request->route('record'));

        return response()->json($this->directory->detail($request, $kind, $org, $permissions, (int) $row->getKey(), true));
    }

    public function destroy(Request $request): Response
    {
        $kind = $this->kind($request);
        [$org] = $this->access->resolve($request, $kind, 'delete');
        $this->writer->delete($kind, $org, (int) $request->route('record'));

        return response()->noContent();
    }

    public function image(Request $request): StreamedResponse
    {
        $kind = $this->kind($request);
        [$org] = $this->access->resolve($request, $kind);
        abort_unless($kind->hasImage(), 404);

        $row = $this->directory->record($kind, $org, (int) $request->route('record'));
        abort_unless($row instanceof InventoryMediaOwner, 404);

        return $this->media->response($row, $request->route('field'));
    }
}
