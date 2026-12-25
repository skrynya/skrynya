<?php

namespace App\Services\Rooms;

use App\Authorization\PermissionSet;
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
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryRelatedSections;
use App\Services\Measurements\DimensionFields;
use App\Services\Workspace\LocationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class RoomDirectory
{
    private const RELATIONS = ['equipments' => 'canViewEquipments', 'containers' => 'canViewContainers', 'items' => 'canViewItems', 'vehicles' => 'canViewVehicles'];

    public const SORTS = ['number-asc', 'number-desc', 'name-asc', 'name-desc', 'newest', 'oldest', 'equipments-count', 'containers-count', 'items-count'];

    public function __construct(private RoomFields $fields, private InventoryMedia $media, private LocationContext $context, private DirectoryFilterSchema $filters, private DirectoryFilterCounts $counts, private EntitySectionDirectory $sections, private InventoryRelatedSections $related) {}

    public function capabilities(User $user, Organization $org): array
    {
        return $this->capabilitiesFor($user->organizationPermissionSet($org));
    }

    public function capabilitiesFor(PermissionSet $permissions): array
    {
        return [
            'canCreate' => $permissions->allows('rooms.create'),
            'canEdit' => $permissions->allows('rooms.edit'),
            'canDelete' => $permissions->allows('rooms.delete'),
            'canViewEquipments' => $permissions->allows('equipments.view'),
            'canViewContainers' => $permissions->allows('containers.view'),
            'canViewItems' => $permissions->allows('items.view'),
            'canViewVehicles' => $permissions->allows('vehicles.view'),
        ];
    }

    private function base(Organization $org, array $caps, bool $api, ?string $sort = null): Builder
    {
        $query = Room::query()->forOrganization($org);
        if (! $api) {
            $query->with('floor:id,location_id,floor_number,display_label,translations', 'floor.location:id,name,translations');
        }
        foreach (self::RELATIONS as $relation => $capability) {
            if ($caps[$capability] && (! $api || $sort === $relation.'-count')) {
                $query->withCount($relation);
            }
        }

        return $query;
    }

    public function index(Request $request, Organization $org, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $org);
        $idRules = ['nullable', 'integer', 'min:1', 'max:9007199254740991'];
        $rules = [
            'location_id' => $idRules, 'floor_id' => $idRules,
            'search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::in(self::SORTS)],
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
        $locationId = $selected?->id ?? (isset($data['location_id']) ? (int) $data['location_id'] : null);
        if ($locationId !== null && $selected === null) {
            Location::query()->forOrganization($org)->findOrFail($locationId);
        }
        $floor = isset($data['floor_id']) ? Floor::query()->forOrganization($org)->findOrFail($data['floor_id']) : null;
        if ($floor && $locationId !== null && $floor->location_id !== $locationId) {
            // An explicit API combination is invalid; workspace changes discard an old floor filter.
            abort_if($api, 404);
            $floor = null;
        }
        $filters = [
            'location_id' => $locationId, 'floor_id' => $floor?->id,
            'search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? 'number-asc',
            'status' => $data['status'] ?? null, 'is_default' => $request->boolean('is_default'),
        ];
        $scope = fn (Builder $query) => $query
            ->when($locationId, fn ($q) => $q->whereHas('floor', fn ($parent) => $parent->where('location_id', $locationId)))
            ->when($floor, fn ($q) => $q->whereBelongsTo($floor, 'floor'));
        $query = $scope($this->base($org, $caps, $api, $filters['sort']));
        foreach (self::RELATIONS as $relation => $capability) {
            $key = 'has_'.$relation;
            $filters[$key] = $request->boolean($key);
            abort_if(($filters[$key] || $filters['sort'] === $relation.'-count') && ! $caps[$capability], 403);
            $query->when($filters[$key], fn ($q) => $q->has($relation));
        }
        $query->when($filters['status'], fn ($q) => $q->where('is_active', $filters['status'] === 'active'))
            ->when($filters['is_default'], fn ($q) => $q->where('is_default', true));
        if ($filters['search'] !== '') {
            // Include numeric identifiers and the parent location, with literal wildcard escaping.
            $pattern = '%'.addcslashes($filters['search'], '\\%_').'%';
            $query->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw('CAST(room_number AS text) ILIKE ?', [$pattern])
                    ->orWhereHas('floor.location', fn ($parent) => $parent->where('name', 'ilike', $pattern));
                foreach (SearchSelectors::forModel(Room::class, config('database_search.locales')) as $selector) {
                    $q->orWhere($selector, 'ilike', $pattern);
                }
            });
        }
        match ($filters['sort']) {
            'number-desc' => $query->orderByRaw('room_number DESC NULLS LAST'),
            'name-asc', 'name-desc' => $this->sortName($query, $filters['sort'] === 'name-desc' ? 'desc' : 'asc'),
            'newest' => $query->orderByDesc('created_at'),
            'oldest' => $query->orderBy('created_at'),
            'equipments-count' => $query->orderByDesc('equipments_count'),
            'containers-count' => $query->orderByDesc('containers_count'),
            'items-count' => $query->orderByDesc('items_count'),
            default => $query->orderByRaw('room_number ASC NULLS LAST'),
        };
        $query->orderBy('id');
        if ($api) {
            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Room $room) => EntityResource::present($room))), 'capabilities' => $caps];
        }

        $counts = $this->counts->read($scope(Room::query()->forOrganization($org))->select(['id', 'is_active', 'is_default']), [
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
                $dynamic['floors'][] = ['value' => $option['id'], 'labelText' => $option['label'], 'icon' => 'layers', 'count' => $key];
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

    private function sortName(Builder $query, string $direction): void
    {
        $expressions = [];
        $bindings = [];
        foreach (array_unique([app()->getLocale(), config('app.fallback_locale')]) as $locale) {
            foreach (['friendly_name', 'name'] as $field) {
                $expressions[] = "NULLIF(translations->CAST(? AS text)->>CAST(? AS text), '')";
                $expressions[] = "NULLIF(translations->CAST(? AS text)->>CAST(? AS text), '')";
                array_push($bindings, $locale, $field, $field, $locale);
            }
        }
        $query->orderByRaw('COALESCE('.implode(', ', $expressions).', friendly_name) '.$direction, $bindings);
    }

    public function show(Request $request, Organization $org, int $id, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $org);
        $room = $this->base($org, $caps, $api)->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($room, detail: true), 'capabilities' => $caps];
        }
        $sections = $this->sections->read($request, 'rooms', $this->related->sources($room, $caps, false), $caps,
            fn ($key) => route('rooms.show', ['organization' => $org->id, 'room' => $room->id, 'section' => $key], absolute: false));

        return [...$this->common($org, $caps, $caps['canEdit']), 'room' => $this->present($room, $caps), ...$sections];
    }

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
