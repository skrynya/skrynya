<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Responses\ApiPagination;
use App\Models\Storage\Container;
use App\Services\Containers\ContainerAccess;
use App\Services\Containers\ContainerContents;
use App\Services\Containers\ContainerDirectory;
use App\Services\Containers\ContainerWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ContainerController
{
    public function __construct(private ContainerAccess $access, private ContainerDirectory $directory, private ContainerWriter $writer, private ContainerContents $contents, private InventoryMedia $media) {}

    public function index(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);

        return response()->json($this->directory->index($request, $org, $permissions, true));
    }

    public function show(Request $request, int $organization, int $container): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        $row = Container::query()->forOrganization($org)->findOrFail($container);

        return response()->json(['data' => $this->directory->apiRow($row, $permissions, true), 'capabilities' => $this->directory->capabilities($permissions)]);
    }

    public function store(Request $request): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        $row = $this->writer->save($org, $permissions, $request->all());

        return response()->json(['data' => $this->directory->apiRow($row, $permissions, true), 'capabilities' => $this->directory->capabilities($permissions)], 201);
    }

    public function update(Request $request, int $organization, int $container): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $row = $this->writer->save($org, $permissions, $request->all(), $container);

        return response()->json(['data' => $this->directory->apiRow($row, $permissions, true), 'capabilities' => $this->directory->capabilities($permissions)]);
    }

    public function destroy(Request $request, int $organization, int $container): Response
    {
        [$org] = $this->access->resolve($request, 'delete');
        $this->writer->delete($org, $container);

        return response()->noContent();
    }

    public function contents(Request $request, int $organization, int $container): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        $row = Container::query()->forOrganization($org)->findOrFail($container);

        return response()->json(ApiPagination::format($this->directory->contents($org, $permissions, $row, true)));
    }

    public function children(Request $request, int $organization, int $container): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        $row = Container::query()->forOrganization($org)->findOrFail($container);

        return response()->json(ApiPagination::format($row->children()->forOrganization($org)->orderBy('order_number')->orderBy('id')->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Container $c) => $this->directory->apiRow($c, $permissions))));
    }

    public function add(Request $request, int $organization, int $container): JsonResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $values = $request->validate(['contents' => ['required', 'array', 'list', 'min:1', 'max:'.ContainerContents::LIMIT]]);
        $row = $this->writer->save($org, $permissions, $values, $container);

        return response()->json(['data' => $this->directory->apiRow($row, $permissions, true), 'capabilities' => $this->directory->capabilities($permissions)]);
    }

    public function remove(Request $request, int $organization, int $container, int $placement): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $this->contents->remove($org, $permissions, $container, $placement);

        return response()->noContent();
    }

    public function image(Request $request, int $organization, int $container, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request);

        return $this->media->response(Container::query()->forOrganization($org)->findOrFail($container), $field);
    }
}
