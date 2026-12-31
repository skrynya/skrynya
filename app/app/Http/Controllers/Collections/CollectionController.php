<?php

namespace App\Http\Controllers\Collections;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Models\Items\ItemCollection;
use App\Services\Collections\CollectionAccess;
use App\Services\Collections\CollectionContents;
use App\Services\Collections\CollectionDirectory;
use App\Services\Collections\CollectionFields;
use App\Services\Collections\CollectionWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('collections', 'disc', scope: PermissionScope::Organization)]
final readonly class CollectionController
{
    public function __construct(private CollectionAccess $access, private CollectionDirectory $directory, private CollectionWriter $writer, private CollectionContents $contents, private InventoryMedia $media) {}

    #[Permission(PermissionNames::COLLECTIONS_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('item-collections/Index', $this->directory->index($request, $org, $permissions));
    }

    public function show(Request $request, int $organization, int $collection): Response
    {
        [$org,$permissions] = $this->access->resolve($request, $organization);

        return Inertia::render('item-collections/Show', $this->directory->show($org, $permissions, $collection));
    }

    #[Permission(PermissionNames::COLLECTIONS_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'create');
        $row = $this->writer->save($org, CollectionFields::input($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('collection.created')]);

        return to_route('item-collections.show', [$org->id, $row->id]);
    }

    #[Permission(PermissionNames::COLLECTIONS_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $collection): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit');
        $this->writer->save($org, CollectionFields::input($request), $collection);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('collection.updated')]);
        $detail = route('item-collections.show', [$organization, $collection]);
        $index = route('item-collections.organization', $organization);

        return EditReturn::to($request, $detail, [$index, route('item-collections.index')]);
    }

    #[Permission(PermissionNames::COLLECTIONS_DELETE, scope: PermissionScope::Organization)]
    public function destroy(Request $request, int $organization, int $collection): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'delete');
        $this->writer->delete($org, $collection);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('collection.deleted')]);

        return to_route('item-collections.organization', $organization);
    }

    public function choices(Request $request, int $organization, int $collection): JsonResponse
    {
        [$org,$permissions] = $this->access->resolve($request, $organization, 'edit', items: true);
        $row = ItemCollection::query()->forOrganization($org)->findOrFail($collection);

        return response()->json($this->contents->choices($request, $org, $permissions, $row));
    }

    public function add(Request $request, int $organization, int $collection): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit', items: true);
        $this->contents->add($org, $collection, $request->only('item_ids'));

        return back();
    }

    public function move(Request $request, int $organization, int $collection, int $item): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit', items: true);
        $data = $request->validate(['direction' => ['required', 'in:up,down']]);
        $this->contents->move($org, $collection, $item, $data['direction']);

        return back();
    }

    public function remove(Request $request, int $organization, int $collection, int $item): RedirectResponse
    {
        [$org] = $this->access->resolve($request, $organization, 'edit', items: true);
        $this->contents->remove($org, $collection, $item);

        return back();
    }

    public function image(Request $request, int $organization, int $collection, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request, $organization);

        return $this->media->response(ItemCollection::query()->forOrganization($org)->findOrFail($collection), $field);
    }
}
