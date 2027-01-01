<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Forms\Attributes\DeleteConfirmation;
use App\Models\Floor\Floor;
use App\Models\Relations\InventoryMorphs;
use App\Models\Room\Room;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\EquipmentType;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerParentOptions;
use App\Services\Containers\ContainerParents;
use App\Services\Inventory\InventoryMedia;
use App\Services\Measurements\DimensionFields;
use App\Services\Search\DirectorySearch;
use App\Services\Workspace\LocationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class EquipmentDirectory
{
    private const array SORTS = DirectorySort::DATE_NAME;

    public function __construct(private EquipmentFields $fields, private InventoryMedia $media, private LocationContext $locations, private EquipmentScene $scene) {}

    /** @return array<array-key,mixed> */
    public function context(Organization $org, PermissionSet $permissions): array
    {
        $create = $permissions->allows(PermissionNames::EQUIPMENTS_CREATE, PermissionNames::EQUIPMENT_TYPES_VIEW, PermissionNames::LOCATIONS_VIEW);
        $edit = $permissions->allows(PermissionNames::EQUIPMENTS_EDIT);
        $delete = $permissions->allows(PermissionNames::EQUIPMENTS_DELETE);

        return [
            'organization' => ['id' => $org->id, 'name' => $org->translated_name],
            'canCreate' => $create, 'canEdit' => $edit, 'canDelete' => $delete,
            'canViewShelves' => $permissions->allows(PermissionNames::SHELFS_VIEW),
            'canCreateShelf' => $edit && $permissions->allows(PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_CREATE),
            'canEditShelf' => $edit && $permissions->allows(PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_EDIT),
            'canDeleteShelf' => $edit && $permissions->allows(PermissionNames::SHELFS_VIEW, PermissionNames::SHELFS_DELETE),
            'canEditLayout' => $permissions->allows(PermissionNames::EQUIPMENTS_LAYOUT_EDIT),
            'formSchemas' => $create || $edit ? $this->fields->schemas($org, $permissions) : ['create' => null, 'edit' => null],
            'initialValues' => $this->fields->values(new Equipment, $permissions),
            'translationFields' => $create || $edit ? $this->fields->translations() : [],
            'deleteDialog' => $delete ? DeleteConfirmation::forModel(Equipment::class)?->toArray() : null,
            'iconCopy' => __('onboarding_preview.icon_picker'),
            'structureSchemas' => $edit && $permissions->allows(PermissionNames::SHELFS_VIEW) ? $this->structureSchemas() : null,
            'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')],
        ];
    }

    /** @return array<array-key,mixed> */
    private function structureSchemas(): array
    {
        $builder = app(FormSchemaBuilder::class);
        $result = [];
        foreach (['section' => EquipmentSection::class, 'shelf' => Shelf::class] as $key => $model) {
            foreach (FormMode::cases() as $mode) {
                $result[$key][$mode->value] = $builder->build($model, $mode)->toArray();
            }
        }

        return $result;
    }

    /** @return Builder<Equipment> */
    private function base(Organization $org, PermissionSet $permissions): Builder
    {
        return Equipment::query()->forOrganization($org)
            ->when($permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW), fn ($q) => $q->with('equipmentType'))
            ->when($permissions->allows(PermissionNames::SHELFS_VIEW), fn ($q) => $q->withCount('equipmentSections'));
    }

    /** @return array<string,mixed> */
    public function row(Equipment $row, PermissionSet $permissions): array
    {
        $type = $row->relationLoaded('equipmentType') ? $row->equipmentType : null;

        return [
            'id' => $row->id, 'organizationId' => $row->organization_id, 'name' => $row->translated_friendly_name, 'code' => $row->code, 'type' => $type?->translated_name,
            'icon' => $row->icon ?: 'archive', 'color' => $type?->color,
            'image' => $this->media->url($row, 'image'), 'imageHeader' => $this->media->url($row, 'image_header'),
            'dimension' => DimensionFields::values($row->dimension), 'sectionsCount' => $permissions->allows(PermissionNames::SHELFS_VIEW) ? (int) $row->equipment_sections_count : null,
            'href' => route('equipments.show', ['organization' => $row->organization_id, 'equipment' => $row->id], absolute: false),
            ...($permissions->allows(PermissionNames::EQUIPMENTS_EDIT) ? ['edit' => $this->fields->values($row, $permissions), 'editTranslations' => $this->fields->translationValues($row)] : []),
        ];
    }

    /** @return array<string,mixed> */
    public function index(Request $request, Organization $org, PermissionSet $permissions): array
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)], 'equipment_type_id' => ['nullable', new ShortflakeId], 'parent_filter' => ['nullable', 'regex:/^(location|floor|room):[0-9]+$/D']]);
        $typeId = isset($data['equipment_type_id']) ? (int) $data['equipment_type_id'] : null;
        abort_if($typeId && ! $permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW), 403);
        $parentFilter = $data['parent_filter'] ?? null;
        $parentType = $parentId = null;
        if ($parentFilter !== null) {
            [$parentType,$parentId] = explode(':', $parentFilter, 2);
            Validator::make(['parent_filter' => $parentId], ['parent_filter' => [new ShortflakeId]])->validate();
            abort_unless(ContainerParents::canViewType($parentType, $permissions), 403);
        }
        $filters = ['parent_filter' => $parentFilter, 'search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? DirectorySort::Newest->value, 'equipment_type_id' => $typeId];
        $query = $this->base($org, $permissions);
        if ($request->session()->get('workspace.organization_id') === $org->id && ($location = $this->locations->selected($request, $request->user(), $org))) {
            $floors = Floor::query()->forOrganization($org)->where('location_id', $location->id)->select('id');
            $rooms = Room::query()->forOrganization($org)->whereIn('floor_id', $floors)->select('id');
            $query->where(fn ($q) => $q->where(fn ($p) => $p->where('parent_type', 'location')->where('parent_id', $location->id))
                ->orWhere(fn ($p) => $p->where('parent_type', 'floor')->whereIn('parent_id', $floors))
                ->orWhere(fn ($p) => $p->where('parent_type', 'room')->whereIn('parent_id', $rooms)));
        }
        if ($filters['search'] !== '') {
            DirectorySearch::apply($query, $filters['search'], $org->id);
        }
        $groups = [];
        if ($permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW)) {
            $counts = (clone $query)->reorder()->select('equipment_type_id')->selectRaw('count(*) as aggregate')->groupBy('equipment_type_id')->toBase()->pluck('aggregate', 'equipment_type_id');
            $options = EquipmentType::query()->forOrganization($org)->whereKey($counts->keys()->push($typeId)->filter()->unique()->values()->all())->orderBy('name')->get()->map(fn ($type) => ['value' => $type->id, 'label' => $type->translated_name, 'icon' => $type->icon, 'color' => $type->color, 'count' => (int) ($counts[$type->id] ?? 0)])->all();
            $groups[] = ['key' => 'equipment_type_id', 'label' => __('equipment.type'), 'icon' => 'archive', 'kind' => 'choice', 'options' => [['value' => null, 'label' => __('location.all'), 'icon' => 'layers', 'count' => (int) $counts->sum()], ...$options]];
        }
        $query->when($typeId, fn ($q) => $q->where('equipment_type_id', $typeId));
        $parentCounts = (clone $query)->reorder()->select('parent_type', 'parent_id')->selectRaw('count(*) as aggregate')->groupBy('parent_type', 'parent_id')->toBase()->get()
            ->filter(fn ($row) => ContainerParents::canViewType($row->parent_type, $permissions))
            ->mapWithKeys(fn ($row) => [$row->parent_type.':'.$row->parent_id => (int) $row->aggregate]);
        $options = ContainerParentOptions::read($org, $permissions, array_values($parentCounts->keys()->push($parentFilter)->filter()->unique()->all()), InventoryMorphs::EQUIPMENT_PARENTS);
        if ($options !== []) {
            $groups[] = ['key' => 'parent_filter', 'label' => __('container.parent'), 'icon' => 'map-pin', 'kind' => 'choice', 'options' => [
                ['value' => null, 'label' => __('location.all'), 'icon' => 'layers', 'count' => null],
                ...array_map(fn ($option) => ['value' => $option['value'], 'label' => $option['label'], 'icon' => $option['icon'], 'count' => (int) ($parentCounts[$option['value']] ?? 0)], $options),
            ]];
        }
        $query->when($parentFilter, fn ($q) => $q->where('parent_type', $parentType)->where('parent_id', $parentId));
        match ($filters['sort']) {
            DirectorySort::NameAsc->value => $query->orderByTranslation('friendly_name'),
            DirectorySort::NameDesc->value => $query->orderByTranslation('friendly_name', 'desc'),
            DirectorySort::Oldest->value => $query->orderBy('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        return [...$this->context($org, $permissions), 'filters' => $filters, 'sorts' => DirectorySort::values(self::SORTS), 'filterGroups' => $groups,
            'equipments' => $query->orderBy('id')->paginate(12)->withQueryString()->through(fn (Equipment $row) => $this->row($row, $permissions))];
    }

    /** @return array<string,mixed> */
    public function show(Request $request, Organization $org, PermissionSet $permissions, int $id): array
    {
        $row = $this->base($org, $permissions)->findOrFail($id);
        $active = $request->query('section');
        if (! in_array($active, ['information', 'structure', 'layout'], true)) {
            $active = 'information';
        }
        if ($active === 'structure' && ! $permissions->allows(PermissionNames::SHELFS_VIEW)) {
            $active = 'information';
        }
        $context = $this->context($org, $permissions);

        return [...$context, 'equipment' => $this->row($row, $permissions), 'activeSection' => $active, 'activeSurface' => is_string($request->query('surface')) ? $request->query('surface') : null,
            'scene' => $active === 'information' ? null : $this->scene->read($row, $permissions, $active === 'layout'),
            'orderType' => $row->order_type->value, 'parentLabel' => ContainerParents::canViewType($row->parent_type, $permissions) ? ($row->parent?->getAttribute('translated_friendly_name') ?: $row->parent?->getAttribute('translated_name') ?: $row->parent?->getAttribute('name')) : null];
    }
}
