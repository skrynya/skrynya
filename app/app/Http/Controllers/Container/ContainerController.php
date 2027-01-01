<?php

namespace App\Http\Controllers\Container;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Models\Storage\Container;
use App\Services\BulkOperations\BulkEntity;
use App\Services\Containers\ContainerAccess;
use App\Services\Containers\ContainerContents;
use App\Services\Containers\ContainerDirectory;
use App\Services\Containers\ContainerDraft;
use App\Services\Containers\ContainerLink;
use App\Services\Containers\ContainerWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('containers', 'box', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINERS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINERS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINERS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINERS_DELETE, scope: PermissionScope::Organization)]
final readonly class ContainerController
{
    public function __construct(private ContainerAccess $access, private ContainerDirectory $directory, private ContainerWriter $writer, private ContainerContents $contents, private InventoryMedia $media) {}

    public function index(Request $request): Response
    {
        [$org, $permissions] = $this->access->resolve($request);

        return Inertia::render('containers/Index', [...$this->directory->index($request, $org, $permissions), 'bulkFields' => BulkEntity::Containers->fields()]);
    }

    public function show(Request $request, int $organization, int $container): Response|RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request);
        $row = Container::query()->forOrganization($org)->findOrFail($container);
        if (ContainerLink::supportsCode($row) && ContainerLink::find($org, $row->container_type, $row->code)?->id === $row->id) {
            return redirect()->to(ContainerLink::href($row, absolute: true, query: $request->only(['section', 'items_page', 'children_page', 'all_items_page'])));
        }

        return Inertia::render('containers/Show', $this->directory->show($request, $org, $permissions, $container));
    }

    public function showByCode(Request $request, string $containerType, string $code): Response|RedirectResponse
    {
        $organization = $request->validate(['organization' => ['nullable', new ShortflakeId]])['organization'] ?? null;
        [$org, $permissions] = $this->access->resolve($request, organizationId: $organization === null ? null : (int) $organization);
        $container = ContainerLink::resolve($org, $containerType, $code);
        if ($containerType !== strtolower($containerType) || $code !== strtolower($code)) {
            return redirect()->to(ContainerLink::href($container, absolute: true, query: $request->only(['section', 'items_page', 'children_page', 'all_items_page'])));
        }

        return Inertia::render('containers/Show', $this->directory->show($request, $org, $permissions, $container->id));
    }

    public function store(Request $request): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        $container = $this->writer->save($org, $permissions, $request->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('container.created')]);

        return redirect()->to(ContainerLink::href($container, absolute: true));
    }

    public function update(Request $request, int $organization, int $container): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $row = $this->writer->save($org, $permissions, $request->all(), $container);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('container.updated')]);

        return EditReturn::to($request, ContainerLink::href($row, absolute: true), [route('containers.index'), route('containers.organization', $org->id)]);
    }

    public function destroy(Request $request, int $organization, int $container): RedirectResponse
    {
        [$org] = $this->access->resolve($request, 'delete');
        $this->writer->delete($org, $container);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('container.deleted')]);

        return to_route('containers.organization', $org->id);
    }

    public function image(Request $request, int $organization, int $container, string $field): StreamedResponse
    {
        [$org] = $this->access->resolve($request);

        return $this->media->response(Container::query()->forOrganization($org)->findOrFail($container), $field);
    }

    public function remove(Request $request, int $organization, int $container, int $placement): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $this->contents->remove($org, $permissions, $container, $placement);

        return EditReturn::to($request, ContainerLink::href(Container::query()->forOrganization($org)->findOrFail($container), absolute: true));
    }

    public function draft(Request $request): Response
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        abort_unless(ContainerAccess::canDraft($permissions), 403);

        return Inertia::render('containers/Draft', [...$this->directory->context($org, $permissions, $request), 'draftRows' => $this->contents->draftRows($org, $permissions, ContainerDraft::ids($request, $org)), 'existingContainers' => $permissions->allows(PermissionNames::CONTAINERS_EDIT) ? Container::query()->forOrganization($org)->where('is_active', true)->orderByTranslation('friendly_name')->get(['id', 'friendly_name', 'translations'])->map(fn (Container $c) => ['value' => $c->id, 'label' => $c->translated_friendly_name, 'disabled' => false])->all() : []]);
    }

    public function select(Request $request): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        abort_unless(ContainerAccess::canDraft($permissions), 403);
        $values = $request->validate([
            'item_id' => ['required_without:item_ids', 'prohibits:item_ids', new ShortflakeId],
            'item_ids' => ['required_without:item_id', 'prohibits:item_id', 'array', 'list', 'min:1', 'max:'.ContainerContents::LIMIT],
            'item_ids.*' => ['required', new ShortflakeId, 'distinct'],
            'selected' => ['required', 'boolean'],
        ]);
        ContainerDraft::select($request, $org, array_values(array_map('intval', $values['item_ids'] ?? [$values['item_id']])), $values['selected']);

        return EditReturn::to($request, route('items.organization', $org->id), [route('items.index'), route('containers.draft', $org->id)]);
    }

    public function clear(Request $request): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        abort_unless(ContainerAccess::canDraft($permissions), 403);
        ContainerDraft::clear($request, $org);

        return EditReturn::to($request, route('containers.draft', $org->id), [route('items.index'), route('items.organization', $org->id), route('containers.index'), route('containers.organization', $org->id)]);
    }

    public function storeDraft(Request $request): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'create');
        abort_unless(ContainerAccess::canDraft($permissions), 403);
        ContainerDraft::validateSelection($request, $org);
        $container = $this->writer->save($org, $permissions, $request->all());
        ContainerDraft::clear($request, $org);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('container.created')]);

        return redirect()->to(ContainerLink::href($container, absolute: true));
    }

    public function attachDraft(Request $request, int $organization, int $container): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        abort_unless(ContainerAccess::canDraft($permissions), 403);
        ContainerDraft::validateSelection($request, $org);
        $row = $this->writer->save($org, $permissions, ['contents' => $request->input('contents')], $container);
        ContainerDraft::clear($request, $org);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('container.updated')]);

        return redirect()->to(ContainerLink::href($row, absolute: true));
    }
}
