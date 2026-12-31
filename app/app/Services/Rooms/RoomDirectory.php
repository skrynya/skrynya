<?php

namespace App\Services\Rooms;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\User;
use App\Services\Directories\DirectoryFilterCounts;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\EntitySectionDirectory;
use App\Services\Inventory\InventoryIcons;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryRelatedSections;
use App\Services\Measurements\DimensionFields;
use App\Services\Search\DirectorySearch;
use App\Services\Spatial\SpatialDimensions;
use App\Services\Spatial\SpatialEnclosureReader;
use App\Services\Workspace\LocationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class RoomDirectory
{
    private const RELATIONS = ['equipments' => 'canViewEquipments', 'containers' => 'canViewContainers', 'items' => 'canViewItems', 'vehicles' => 'canViewVehicles'];

    public const array SORTS = [DirectorySort::NumberAsc, DirectorySort::NumberDesc, ...DirectorySort::NAME_DATE, DirectorySort::EquipmentsCount, DirectorySort::ContainersCount, DirectorySort::ItemsCount];

    public function __construct(private RoomFields $fields, private InventoryMedia $media, private LocationContext $context, private DirectoryFilterSchema $filters, private DirectoryFilterCounts $counts, private EntitySectionDirectory $sections, private InventoryRelatedSections $related) {}

    /** @return array<string,bool> */
    public function capabilities(User $user, Organization $org): array
    {
        return $this->capabilitiesFor($user->organizationPermissionSet($org));
    }

    /** @return array<string,bool> */
    public function capabilitiesFor(PermissionSet $permissions): array
    {
        return [
            'canCreate' => $permissions->allows(PermissionNames::ROOMS_CREATE),
            'canEdit' => $permissions->allows(PermissionNames::ROOMS_EDIT),
            'canDelete' => $permissions->allows(PermissionNames::ROOMS_DELETE),
            'canViewEquipments' => $permissions->allows(PermissionNames::EQUIPMENTS_VIEW),
            'canViewContainers' => $permissions->allows(PermissionNames::CONTAINERS_VIEW),
            'canViewItems' => $permissions->allows(PermissionNames::ITEMS_VIEW),
            'canViewVehicles' => $permissions->allows(PermissionNames::VEHICLES_VIEW),
        ];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return Builder<Room>
     */
    private function base(Organization $org, array $caps, bool $api, ?string $sort = null): Builder
    {
        $query = Room::query()->forOrganization($org);
        if (! $api) {
            $query->with('floor:id,location_id,floor_number,display_label,translations', 'floor.location:id,name,translations');
        }
        foreach (self::RELATIONS as $relation => $capability) {
            if ($caps[$capability] && (! $api || DirectorySort::tryFrom($sort ?? '')?->countRelation() === $relation)) {
                $query->withCount($relation);
            }
        }

        return $query;
    }

    /** @return array<string,mixed> */
    public function index(Request $request, Organization $org, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $org);
        $idRules = ['nullable', new ShortflakeId];
        $rules = [
            'location_id' => $idRules, 'floor_id' => $idRules,
            'search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])], 'is_default' => ['nullable', 'boolean'],
        ];
        foreach (self::RELATIONS as $relation => $capability) {
            $rules['has_'.$relation] = ['nullable', 'boolean'];
        }
        if ($api) {
            foreach (['is_default', ...array_map(fn ($relation) => 'has_'.$relation, array_keys(self::RELATIONS))] as $key) {
                if (in_array($request->query($key), ['true', 'false'], true)) {
                    $request->query->set($key, $request->query($key) === 'true');
                }
            }
        }
        $data = $request->validate($rules);
        $selected = ! $api && $request->session()->get('workspace.organization_id') === $org->id ? $this->context->selected($request, $request->user(), $org) : null;
        $locationId = $selected->id ?? (isset($data['location_id']) ? (int) $data['location_id'] : null);
        if ($locationId !== null && $selected === null) {
            Location::query()->forOrganization($org)->findOrFail($locationId);
        }
        $floor = isset($data['floor_id']) ? Floor::query()->forOrganization($org)->findOrFail((int) $data['floor_id']) : null;
        if ($floor && $locationId !== null && $floor->location_id !== $locationId) {
            // An explicit API combination is invalid; workspace changes discard an old floor filter.
            abort_if($api, 404);
            $floor = null;
        }
        $filters = [
            'location_id' => $locationId, 'floor_id' => $floor?->id,
            'search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? DirectorySort::NumberAsc->value,
            'status' => $data['status'] ?? null, 'is_default' => $request->boolean('is_default'),
        ];
        $query = $this->parentScope($this->base($org, $caps, $api, $filters['sort']), $locationId, $floor);
        foreach (self::RELATIONS as $relation => $capability) {
            $key = 'has_'.$relation;
            $filters[$key] = $request->boolean($key);
            abort_if(($filters[$key] || DirectorySort::from($filters['sort'])->countRelation() === $relation) && ! $caps[$capability], 403);
            $query->when($filters[$key], fn ($q) => $q->has($relation));
        }
        $query->when($filters['status'], fn ($q) => $q->where('is_active', $filters['status'] === 'active'))
            ->when($filters['is_default'], fn ($q) => $q->where('is_default', true));
        if ($filters['search'] !== '') {
            // Keep the specialized numeric and parent-location search within the organization scope.
            $search = $filters['search'];
            $pattern = SearchPattern::containsLiteral($search);
            $query->where(fn (Builder $q) => DirectorySearch::apply($q, $search, $org->id)
                ->orWhereRaw('CAST(room_number AS text) ILIKE ?', [$pattern])
                ->orWhereHas('floor.location', fn ($parent) => $parent->where('name', 'ilike', $pattern)));
        }
        match ($filters['sort']) {
            DirectorySort::NumberDesc->value => $query->orderByRaw('room_number DESC NULLS LAST'),
            DirectorySort::NameAsc->value, DirectorySort::NameDesc->value => $query->orderByTranslation(['friendly_name', 'name'], DirectorySort::from($filters['sort'])->direction()),
            DirectorySort::Newest->value => $query->orderByDesc('created_at'),
            DirectorySort::Oldest->value => $query->orderBy('created_at'),
            DirectorySort::EquipmentsCount->value => $query->orderByDesc('equipments_count'),
            DirectorySort::ContainersCount->value => $query->orderByDesc('containers_count'),
            DirectorySort::ItemsCount->value => $query->orderByDesc('items_count'),
            default => $query->orderByRaw('room_number ASC NULLS LAST'),
        };
        $query->orderBy('id');
        if ($api) {
            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Room $room) => EntityResource::present($room))), 'capabilities' => $caps];
        }

        $counts = $this->counts->read($this->parentScope(Room::query()->forOrganization($org), $locationId, $floor)->select(['id', 'is_active', 'is_default']), [
            'active' => ['sql' => 'is_active', 'bindings' => []],
            'inactive' => ['sql' => 'not is_active', 'bindings' => []],
            'default' => ['sql' => 'is_default', 'bindings' => []],
        ], array_map(fn ($capability) => $caps[$capability], self::RELATIONS));
        $common = $this->common($org, $caps);
        $floorCounts = Room::query()->forOrganization($org)->select('floor_id')->selectRaw('count(*) as aggregate')->groupBy('floor_id')->pluck('aggregate', 'floor_id');
        $locationCounts = [];
        $dynamic = ['floors' => [], 'locations' => []];
        $counts['all_floors'] = 0;
        foreach ($common['floorOptions'] as $option) {
            $count = (int) ($floorCounts[$option['id']] ?? 0);
            $locationCounts[$option['locationId']] = ($locationCounts[$option['locationId']] ?? 0) + $count;
            if ($locationId === null || $option['locationId'] === $locationId) {
                $key = 'floor_'.$option['id'];
                $counts[$key] = $count;
                $counts['all_floors'] += $count;
                $dynamic['floors'][] = ['value' => $option['id'], 'labelText' => $option['label'], 'icon' => InventoryIcons::for('floor'), 'count' => $key];
            }
        }
        if ($selected === null) {
            $counts['all_locations'] = array_sum($locationCounts);
            foreach (Location::query()->forOrganization($org)->orderBy('name')->get(['id', 'name', 'icon', 'translations']) as $location) {
                $key = 'location_'.$location->id;
                $counts[$key] = $locationCounts[$location->id] ?? 0;
                $dynamic['locations'][] = ['value' => $location->id, 'labelText' => $location->translated_name, 'icon' => $location->icon, 'count' => $key];
            }
        }

        return [...$common, 'rooms' => $query->paginate(12)->withQueryString()->through(fn (Room $room) => $this->present($room, $caps)),
            'filters' => $filters, 'filterGroups' => $this->filters->build('rooms', [...$caps, 'canFilterLocations' => $selected === null], $counts, $dynamic)];
    }

    /**
     * @param  Builder<Room>  $query
     * @return Builder<Room>
     */
    private function parentScope(Builder $query, ?int $locationId, ?Floor $floor): Builder
    {
        return $query
            ->when($locationId, fn ($q) => $q->whereHas('floor', fn ($parent) => $parent->where('location_id', $locationId)))
            ->when($floor, fn ($q) => $q->whereBelongsTo($floor, 'floor'));
    }

    /** @return array<string,mixed> */
    public function show(Request $request, Organization $org, int $id, bool $api = false): array
    {
        $permissions = $request->user()->organizationPermissionSet($org);
        $caps = $this->capabilitiesFor($permissions);
        $room = $this->base($org, $caps, $api)->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($room, detail: true), 'capabilities' => $caps];
        }
        $canVisualize = SpatialDimensions::complete($room->dimension) !== null;
        $sections = $this->sections->read($request, 'rooms', $this->related->sources($room, $caps, false), $caps,
            fn ($key) => route('rooms.show', ['organization' => $org->id, 'room' => $room->id, 'section' => $key], absolute: false), customSections: $canVisualize ? ['layout'] : []);

        return [...$this->common($org, $caps, $caps['canEdit']), 'room' => $this->present($room, $caps), ...$sections,
            'visualization' => $sections['activeSection'] === 'layout' ? app(SpatialEnclosureReader::class)->read($room, $permissions) : null];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    public function common(Organization $org, array $caps, bool $includeFloorOptions = true): array
    {
        $floors = $includeFloorOptions ? Floor::query()->forOrganization($org)->with('location:id,name,translations')->orderBy('floor_number')->orderBy('id')->get(['id', 'organization_id', 'location_id', 'floor_number', 'display_label', 'translations', 'image'])->map(fn (Floor $floor) => [
            'id' => $floor->id, 'locationId' => $floor->location_id, 'name' => $floor->name,
            'label' => $floor->location->translated_name.' · '.$floor->name, 'image' => $this->media->url($floor, 'image'),
        ])->all() : [];

        return ['organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps, 'floorOptions' => $floors,
            'formSchemas' => [
                'create' => $caps['canCreate'] && $includeFloorOptions ? $this->fields->schema(FormMode::Create, $floors) : null,
                'edit' => $caps['canEdit'] ? $this->fields->schema(FormMode::Edit, $floors) : null,
            ],
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->translationFields() : [],
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel(Room::class)?->toArray() : null,
            'iconCopy' => __('onboarding_preview.icon_picker'),
        ];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    private function present(Room $room, array $caps): array
    {
        return [
            'id' => $room->id, 'organizationId' => $room->organization_id, 'floorId' => $room->floor_id,
            'floorName' => $room->floor->name, 'locationId' => $room->floor->location_id, 'locationName' => $room->floor->location->translated_name,
            'name' => $room->translated_friendly_name, 'number' => $room->room_number, 'icon' => $room->icon, 'url' => $room->url,
            'description' => $room->translated_description, 'dimension' => DimensionFields::values($room->dimension),
            'isActive' => $room->is_active, 'isDefault' => $room->is_default,
            'image' => $this->media->url($room, 'image'), 'imageHeader' => $this->media->url($room, 'image_header'),
            ...collect(self::RELATIONS)->mapWithKeys(fn ($capability, $relation) => [$relation.'Count' => $caps[$capability] ? (int) $room->getAttribute($relation.'_count') : null])->all(),
            ...($caps['canEdit'] ? ['edit' => $this->fields->editValues($room), 'editTranslations' => $this->fields->translationValues($room)] : []),
        ];
    }
}
