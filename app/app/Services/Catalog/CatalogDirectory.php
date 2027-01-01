<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;

final readonly class CatalogDirectory
{
    public function __construct(private CatalogFields $fields, private InventoryMedia $media, private CatalogFacets $facets, private CatalogRelated $related) {}

    /** @return array{canCreate: bool, canEdit: bool, canDelete: bool} */
    public function capabilities(CatalogKind $kind, PermissionSet $permissions): array
    {
        return ['canCreate' => $permissions->allows(Permissions::name($kind->domain(), 'create', PermissionScope::Organization)), 'canEdit' => $permissions->allows(Permissions::name($kind->domain(), 'edit', PermissionScope::Organization)), 'canDelete' => $permissions->allows(Permissions::name($kind->domain(), 'delete', PermissionScope::Organization))];
    }

    public function record(CatalogKind $kind, Organization $org, int $id): Brand|Category|Tag|ItemType|ContainerType|EquipmentType
    {
        return CatalogQuery::scoped($kind, $org)->findOrFail($id);
    }

    /**
     * Configure a read-only model projection, keeping web-specific relations out of API lists.
     *
     * @param  Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType>  $query
     * @param  array{canCreate: bool, canEdit: bool, canDelete: bool}  $caps
     * @return Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType>
     */
    private function readQuery(Builder $query, CatalogKind $kind, PermissionSet $permissions, array $caps, bool $api, bool $detail = false): Builder
    {
        $model = $query->getModel();
        $query->select([$model->getKeyName(), 'organization_id', ...array_diff($model->getFillable(), $kind->isType() ? [] : ['extra'])]);

        if ($api) {
            return $query->when($detail, fn (Builder $q) => $q->with(CatalogAssociations::eagerLoads($kind, $permissions)));
        }

        return $query
            ->when($caps['canEdit'], fn (Builder $q) => $q->with(CatalogAssociations::eagerLoads($kind, $permissions, write: true)))
            ->when($kind === CatalogKind::Categories, fn (Builder $q) => $q->with('parent:id,name,translations'))
            ->withCount(array_keys($this->related->definitions($kind, $permissions)));
    }

    /**
     * @param  array{canCreate: bool, canEdit: bool, canDelete: bool}  $caps
     * @param  array<string, mixed>|null  $choices
     * @return array<string, mixed>
     */
    private function context(CatalogKind $kind, Organization $org, PermissionSet $permissions, array $caps, ?array $choices = null): array
    {
        $model = $kind->model();
        $defaults = new $model;
        $canWrite = $caps['canCreate'] || $caps['canEdit'];

        return [
            'kind' => $kind->value, 'entity' => $kind->singular(), 'icon' => $kind->icon(),
            'organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps,
            'formSchemas' => $canWrite ? $this->fields->schemas($kind, $permissions, $choices ?? $this->fields->choices($kind, $org, $permissions)) : ['create' => null, 'edit' => null],
            'initialValues' => $this->fields->values($kind, $defaults),
            'translationFields' => $canWrite ? $this->fields->translationFields($kind) : [],
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel($model)?->toArray() : null,
            'iconCopy' => __('onboarding_preview.icon_picker'), 'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')],
        ];
    }

    /** @return array<string, mixed> */
    private function row(CatalogKind $kind, Brand|Category|Tag|ItemType|ContainerType|EquipmentType $row, PermissionSet $permissions): array
    {
        return [
            'id' => $row->id, 'name' => $row->translated_name, 'icon' => $row->icon,
            'image' => $row instanceof InventoryMediaOwner ? $this->media->url($row, 'image') : null,
            'color' => $kind->hasColor() ? $row->getAttribute('color') : null,
            'colorMode' => $kind->avatarColorMode(),
            ...($kind->isType() ? ['code' => $row->getAttribute('code'), 'description' => $row->getAttribute('translated_description'), 'isActive' => $row->getAttribute('is_active')] : []),
            'parent' => $row instanceof Category && $row->parent ? ['id' => $row->parent->id, 'name' => $row->parent->translated_name] : null,
            'href' => route($kind->value.'.show', ['organization' => $row->organization_id, 'record' => $row->id], absolute: false),
            'stats' => collect($this->related->definitions($kind, $permissions))->map(fn ($definition, $relation) => [
                'key' => $relation, 'label' => __($definition['label']), 'icon' => $definition['icon'],
                'count' => (int) $row->getAttribute(Str::snake($relation).'_count'),
            ])->values()->all(),
            ...($permissions->allows(Permissions::name($kind->domain(), 'edit', PermissionScope::Organization)) ? ['edit' => $this->fields->values($kind, $row), 'editTranslations' => $this->fields->translationValues($row)] : []),
        ];
    }

    /** @return array<string, mixed> */
    public function index(Request $request, CatalogKind $kind, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $caps = $this->capabilities($kind, $permissions);
        $filters = CatalogQuery::filters($request, $kind, $org, $permissions);
        $query = $this->readQuery(CatalogQuery::matching($kind, $org, $filters), $kind, $permissions, $caps, $api);
        CatalogQuery::order($query, $filters['sort']);
        if ($api) {
            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn ($row) => EntityResource::present($row))), 'capabilities' => $caps];
        }

        $choices = $this->fields->choices($kind, $org, $permissions);

        return [
            ...$this->context($kind, $org, $permissions, $caps, $choices),
            'records' => $query->paginate(12)->withQueryString()->through(fn ($row) => $this->row($kind, $row, $permissions)),
            'filters' => $filters, 'sorts' => DirectorySort::values(CatalogQuery::SORTS),
            'filterGroups' => $this->facets->groups($kind, $org, $permissions, $filters, $choices),
        ];
    }

    /** @return array<string, mixed> */
    public function detail(Request $request, CatalogKind $kind, Organization $org, PermissionSet $permissions, int $id, bool $api = false): array
    {
        $caps = $this->capabilities($kind, $permissions);
        $row = $this->readQuery(CatalogQuery::scoped($kind, $org), $kind, $permissions, $caps, $api, detail: true)->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($row, detail: true), 'capabilities' => $caps];
        }

        return [...$this->context($kind, $org, $permissions, $caps), 'record' => $this->row($kind, $row, $permissions), ...$this->related->sections($request, $kind, $row, $permissions, $org)];
    }
}
