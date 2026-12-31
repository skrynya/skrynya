<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Items\ItemCollection;
use App\Services\Collections\CollectionAccess;
use App\Services\Collections\CollectionContents;
use App\Services\Collections\CollectionDirectory;
use App\Services\Collections\CollectionFields;
use App\Services\Collections\CollectionWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ItemCollectionController
{
    public function __construct(private CollectionAccess $access, private CollectionDirectory $directory, private CollectionWriter $writer, private CollectionContents $contents, private InventoryMedia $media) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return response()->json($this->directory->index($request, $org, $permissions, api: true));
    }

    public function show(Request $request, int $organization, int $collection): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return response()->json($this->directory->show($org, $permissions, $collection, api: true));
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        return $this->save($request, $organization);
    }

    public function update(Request $request, int $organization, int $collection): JsonResponse
    {
        return $this->save($request, $organization, $collection);
    }

    private function save(Request $request, int $organization, ?int $id = null): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, $id === null ? 'create' : 'edit');
        $row = $this->writer->save($org, CollectionFields::input($request), $id);

        return response()->json($this->directory->show($org, $permissions, $row->id, api: true), $id === null ? 201 : 200);
    }

    public function destroy(Request $request, int $organization, int $collection): Response
    {
        [$org] = $this->access->resolve($request, $organization, 'delete');
        $this->writer->delete($org, $collection);

        return response()->noContent();
    }

    public function items(Request $request, int $organization, int $collection): JsonResponse
    {
        [$org] = $this->access->resolve($request, $organization, items: true);

        return response()->json($this->contents->page(ItemCollection::query()->forOrganization($org)->findOrFail($collection), api: true));
    }

    public function choices(Request $request, int $organization, int $collection): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, 'edit', items: true);

        return response()->json($this->contents->choices($request, $org, $permissions, ItemCollection::query()->forOrganization($org)->findOrFail($collection), api: true));
    }

    public function add(Request $request, int $organization, int $collection): Response
    {
        [$org] = $this->access->resolve($request, $organization, 'edit', items: true);
        $this->contents->add($org, $collection, $request->only('item_ids'));

        return response()->noContent();
    }

    public function move(Request $request, int $organization, int $collection, int $item): Response
    {
        [$org] = $this->access->resolve($request, $organization, 'edit', items: true);
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $this->contents->move($org, $collection, $item, $data['direction']);

        return response()->noContent();
    }

    public function remove(Request $request, int $organization, int $collection, int $item): Response
    {
        [$org] = $this->access->resolve($request, $organization, 'edit', items: true);
        $this->contents->remove($org, $collection, $item);

        return response()->noContent();
    }

    public function image(Request $request, int $organization, int $collection, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $this->media->response(ItemCollection::query()->forOrganization($org)->findOrFail($collection), $field);
    }
}
