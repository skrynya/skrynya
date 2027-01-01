<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Items\Item;
use App\Models\Storage\Container;
use App\Models\User;
use App\Services\Inventory\InventoryIcons;
use App\Services\Inventory\InventoryMedia;
use App\Services\Measurements\DimensionFields;
use App\Services\Search\DirectorySearch;
use App\Services\Spatial\SpatialDimensions;
use App\Services\Spatial\SpatialEnclosureReader;
use App\Services\Workspace\LocationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ContainerDirectory
{
    public const SORTS = ContainerFilters::SORTS;

    public function __construct(private ContainerFields $fields, private InventoryMedia $media, private ContainerFilters $filters, private ContainerFacets $facets, private LocationContext $locations) {}

    /** @return array<string, bool> */
    public function capabilities(PermissionSet $permissions): array
    {
        return ['canCreate' => $permissions->allows(PermissionNames::CONTAINERS_CREATE), 'canEdit' => $permissions->allows(PermissionNames::CONTAINERS_EDIT),
            'canDelete' => $permissions->allows(PermissionNames::CONTAINERS_DELETE), 'canViewItems' => $permissions->allows(PermissionNames::ITEMS_VIEW),
            'canManageContents' => $permissions->allows(PermissionNames::CONTAINERS_EDIT, PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT)];
    }

    /** @return array<string, mixed> */
    public function context(Organization $org, PermissionSet $permissions, ?Request $request = null): array
    {
        $canCreate = $permissions->allows(PermissionNames::CONTAINERS_CREATE);
        $canEdit = $permissions->allows(PermissionNames::CONTAINERS_EDIT);
        $canDelete = $permissions->allows(PermissionNames::CONTAINERS_DELETE);
        $initial = $this->fields->values(new Container, $permissions);
        if ($request?->user() instanceof User && $request->session()->get('workspace.organization_id') === $org->id) {
            $location = $this->locations->selected($request, $request->user(), $org);
            if ($location !== null) {
                $initial['parent'] = 'location:'.$location->id;
            }
        }

        return [
            'organization' => ['id' => $org->id, 'name' => $org->translated_name],
            ...$this->capabilities($permissions),
            'formSchemas' => $canEdit || $canCreate ? $this->fields->schemas($org, $permissions) : ['create' => null, 'edit' => null],
            'initialValues' => $initial,
            'translationFields' => $canCreate || $canEdit ? $this->fields->translationFields() : [],
            'deleteDialog' => $canDelete ? DeleteConfirmation::forModel(Container::class)?->toArray() : null,
            'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')],
        ];
    }

    /** @return Builder<Container> */
    private function base(Organization $org, PermissionSet $permissions): Builder
    {
        return Container::query()->forOrganization($org)
            ->when($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW), fn ($q) => $q->with('containerType'))
            ->when($permissions->allows(PermissionNames::ITEMS_VIEW), fn ($q) => $q->withCount('items'))
            ->withCount('children');
    }

    /** @return array<string, mixed> */
    public function row(Container $container, PermissionSet $permissions): array
    {
        $type = $container->relationLoaded('containerType') ? $container->containerType : null;

        return [
            'id' => $container->id, 'organizationId' => $container->organization_id, 'name' => $container->translated_friendly_name, 'code' => $container->code,
            'type' => $type?->translated_name, 'icon' => $type->icon ?? InventoryIcons::for('container'), 'color' => $type?->color,
            'image' => $this->media->url($container, 'image'), 'imageHeader' => $this->media->url($container, 'image_header'),
            'dimension' => DimensionFields::values($container->dimension), 'isActive' => $container->is_active,
            'itemsCount' => $permissions->allows(PermissionNames::ITEMS_VIEW) ? (int) $container->getAttribute('items_count') : null,
            'childrenCount' => (int) $container->getAttribute('children_count'),
            'href' => ContainerLink::href($container),
            ...($permissions->allows(PermissionNames::CONTAINERS_EDIT) ? ['edit' => $this->fields->values($container, $permissions), 'editTranslations' => $this->fields->translationValues($container)] : []),
        ];
    }

    /** @return array<string, mixed> */
    public function index(Request $request, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $filters = $this->filters->read($request, $permissions);
        $base = Container::query()->forOrganization($org)->when($filters['search'] !== '', fn ($q) => DirectorySearch::apply($q, $filters['search'], $org->id));
        $selected = ! $api && $request->user() instanceof User && $request->session()->get('workspace.organization_id') === $org->id ? $this->locations->selected($request, $request->user(), $org) : null;
        if ($selected !== null) {
            ContainerLocationScope::apply($base, $org, $selected->id);
        }
        $query = $this->filters->apply(clone $base, $filters);
        if (! $api && $permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW)) {
            $query->with('containerType');
        }
        if (! $api && $permissions->allows(PermissionNames::ITEMS_VIEW)) {
            $query->withCount('items');
        }
        if (! $api) {
            $query->withCount('children');
        }
        match ($filters['sort']) {
            DirectorySort::Oldest->value => $query->orderBy('created_at'),
            DirectorySort::NameAsc->value => $query->orderByTranslation('friendly_name'),
            DirectorySort::NameDesc->value => $query->orderByTranslation('friendly_name', 'desc'),
            DirectorySort::CustomOrder->value => $query->orderBy('order_number'),
            default => $query->orderByDesc('created_at'),
        };
        if ($api) {
            return [...ApiPagination::format($query->orderBy('id')->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Container $c) => $this->apiRow($c, $permissions))), 'capabilities' => $this->capabilities($permissions)];
        }
        $groups = $this->facets->groups($base, $org, $permissions, $filters);
        $context = $this->context($org, $permissions);
        if ($selected !== null) {
            $context['initialValues']['parent'] = 'location:'.$selected->id;
        }

        return [...$context, 'canPrepareContainer' => ContainerAccess::canDraft($permissions), 'containerDraftCount' => ContainerAccess::canDraft($permissions) ? count(ContainerDraft::ids($request, $org)) : 0, 'records' => $query->orderBy('id')->paginate(12)->withQueryString()->through(fn (Container $container) => $this->row($container, $permissions)), 'filters' => $filters, 'sorts' => DirectorySort::values(self::SORTS), 'filterGroups' => $groups];
    }

    /** @return array<string, mixed> */
    public function apiRow(Container $container, PermissionSet $permissions, bool $detail = false): array
    {
        $row = EntityResource::present($container, detail: $detail);
        if (! $permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW)) {
            unset($row['container_type_id']);
        }
        if ($detail) {
            $row['parent'] = ContainerParents::visibleCurrent($container, $permissions);
        }

        return $row;
    }

    /** @return LengthAwarePaginator<int, covariant array<string, mixed>> */
    public function contents(Organization $org, PermissionSet $permissions, Container $container, bool $api = false): LengthAwarePaginator
    {
        abort_unless($permissions->allows(PermissionNames::ITEMS_VIEW), 403);

        return $container->items()->where('items.organization_id', $org->id)->with('unitOfMeasurement')->orderByPivot('id')
            ->paginate($api ? ApiPagination::perPage() : 24, ['items.*'], $api ? 'page' : 'items_page')->withQueryString()->through(function (Item $item) use ($org, $permissions, $api): array {
                $pivot = $item->getRelation('pivot');
                $serialView = $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW);
                $canRemove = $permissions->allows(PermissionNames::CONTAINERS_EDIT, PermissionNames::ITEMS_EDIT) && (($pivot->getAttribute('serial_number_id') === null && $pivot->getAttribute('bundle_instance_id') === null) || $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT));
                $row = ['id' => $item->id, 'name' => $item->translated_name, 'quantity' => (string) $pivot->getAttribute('quantity'), 'unit' => $item->unitOfMeasurement?->translated_name];

                return [...$row, ...($api ? [
                    'placement_id' => (int) $pivot->getAttribute('id'),
                    ...($serialView ? ['serial_number_id' => $pivot->getAttribute('serial_number_id'), 'bundle_instance_id' => $pivot->getAttribute('bundle_instance_id')] : []),
                ] : ['placementId' => (int) $pivot->getAttribute('id'), 'canRemove' => $canRemove,
                    ...($serialView ? ['serialNumberId' => $pivot->getAttribute('serial_number_id'), 'bundleInstanceId' => $pivot->getAttribute('bundle_instance_id')] : []),
                    'href' => route('items.show', ['organization' => $org->id, 'item' => $item->id], absolute: false),
                ])];
            });
    }

    public function record(Organization $org, PermissionSet $permissions, int $id): Container
    {
        return $this->base($org, $permissions)->findOrFail($id);
    }

    /** @return array<string, mixed> */
    public function show(Request $request, Organization $org, PermissionSet $permissions, int $id): array
    {
        $container = $this->record($org, $permissions, $id);
        $canViewItems = $permissions->allows(PermissionNames::ITEMS_VIEW);
        $canVisualize = SpatialDimensions::complete($container->dimension) !== null;
        $canAddContents = $container->is_active && ContainerAccess::canDraft($permissions) && $permissions->allows(PermissionNames::CONTAINERS_EDIT);
        $directCount = $canViewItems ? (int) $container->getAttribute('items_count') : null;
        $childCount = (int) $container->getAttribute('children_count');
        $contentDirectory = app(ContainerContentDirectory::class);
        $allCount = $canViewItems && $childCount > 0 ? $contentDirectory->count($org, $permissions, $container) : $directCount;
        $requested = $request->query('section', $request->has('all_items_page') ? 'all_contents' : ($request->has('items_page') ? 'contents' : ($request->has('children_page') ? 'children' : 'overview')));
        $active = match ($requested) {
            'contents' => $canViewItems && ($directCount > 0 || $canAddContents) ? 'contents' : 'overview',
            'children' => $childCount > 0 ? 'children' : 'overview',
            'layout' => $canVisualize ? 'layout' : 'overview',
            'all_contents' => $canViewItems && $childCount > 0 && $allCount > 0 ? 'all_contents' : 'overview',
            default => 'overview',
        };
        $items = $active === 'contents' ? $contentDirectory->page($org, $permissions, $container, false, $directCount ?? 0) : null;
        $allItems = $active === 'all_contents' ? $contentDirectory->page($org, $permissions, $container, true, $allCount ?? 0) : null;
        $children = $active === 'children' ? $this->base($org, $permissions)->where('parent_container_id', $id)->orderBy('order_number')->orderBy('id')->paginate(12, ['*'], 'children_page', total: $childCount)->withQueryString()->appends('section', 'children')->through(fn (Container $child) => $this->row($child, $permissions)) : null;

        $parent = ContainerParents::visibleCurrent($container, $permissions);
        $parentLabel = $parent !== null ? (ContainerParents::options($org, $permissions, [$parent])[0]['label'] ?? null) : null;

        return [...$this->context($org, $permissions), 'record' => [...$this->row($container, $permissions), 'parentLabel' => $parentLabel], 'contents' => $items, 'children' => $children,
            'allContents' => $allItems, 'allItemsCount' => $allCount, 'activeSection' => $active, 'canAddContents' => $canAddContents,
            'canVisualize' => $canVisualize, 'visualization' => $active === 'layout' ? app(SpatialEnclosureReader::class)->read($container, $permissions) : null];
    }
}
