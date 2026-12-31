<?php

namespace App\Services\Floors;

use App\Authorization\PermissionNames;
use App\Enums\Directories\DirectorySort;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\User;
use App\Services\Directories\DirectoryFilterCounts;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\EntitySectionDirectory;
use App\Services\Inventory\InventoryIcons;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryRelatedSections;
use App\Services\Rooms\RoomDirectory;
use App\Services\Search\DirectorySearch;
use App\Services\Workspace\LocationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class FloorDirectory
{
    private const SECTIONS = ['rooms' => 'canViewRooms', 'equipments' => 'canViewEquipments', 'containers' => 'canViewContainers'];

    public function __construct(private FormSchemaBuilder $builder, private DirectoryFilterSchema $filters, private InventoryMedia $media, private LocationContext $context, private FloorTranslations $translations, private EntitySectionDirectory $sectionDirectory, private InventoryRelatedSections $relatedSections, private DirectoryFilterCounts $filterCounts) {}

    /** @return array<string,bool> */
    public function capabilities(User $user, Organization $organization): array
    {
        $permissions = $user->organizationPermissionSet($organization);

        return [
            'canCreate' => $permissions->allows(PermissionNames::FLOORS_CREATE),
            'canEdit' => $permissions->allows(PermissionNames::FLOORS_EDIT),
            'canDelete' => $permissions->allows(PermissionNames::FLOORS_DELETE),
            'canViewRooms' => $permissions->allows(PermissionNames::ROOMS_VIEW),
            'canViewEquipments' => $permissions->allows(PermissionNames::EQUIPMENTS_VIEW),
            'canViewContainers' => $permissions->allows(PermissionNames::CONTAINERS_VIEW),
        ];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return Builder<Floor>
     */
    private function base(Organization $organization, array $caps, bool $api): Builder
    {
        $query = Floor::query()->forOrganization($organization);
        if ($api) {
            return $query;
        }
        $query->with('location:id,name,translations');
        foreach (self::SECTIONS as $relation => $capability) {
            if ($caps[$capability]) {
                $query->withCount($relation);
            }
        }

        return $query;
    }

    /** @return array<string,mixed> */
    public function index(Request $request, Organization $organization, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $organization);
        $rules = ['search' => ['nullable', 'string', 'max:100'], 'location_id' => ['nullable', new ShortflakeId], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(DirectorySort::NUMBER_DATE)]];
        foreach (self::SECTIONS as $relation => $capability) {
            $rules['has_'.$relation] = ['nullable', 'boolean'];
        }
        if ($request->routeIs('api.v1.*')) {
            foreach (array_map(fn ($relation) => 'has_'.$relation, array_keys(self::SECTIONS)) as $key) {
                $value = $request->query($key);
                if ($value === 'true' || $value === 'false') {
                    $request->query->set($key, $value === 'true');
                }
            }
        }
        $data = $request->validate($rules);
        $selectedLocation = null;
        if (! $api && $request->session()->get('workspace.organization_id') === $organization->id) {
            $selectedLocation = $this->context->selected($request, $request->user(), $organization);
        }
        $defaultLocation = $selectedLocation?->id;
        $locationId = $defaultLocation ?? (isset($data['location_id']) ? (int) $data['location_id'] : null);
        $parent = $selectedLocation ?? ($locationId !== null ? Location::query()->forOrganization($organization)->findOrFail($locationId) : null);
        $filters = ['search' => trim($data['search'] ?? ''), 'location_id' => $locationId, 'sort' => $data['sort'] ?? DirectorySort::NumberAsc->value];
        $query = $this->base($organization, $caps, $api)->when($parent, fn ($q) => $q->whereBelongsTo($parent, 'location'));
        $counts = $api ? [] : $this->filterCounts->read(
            Floor::query()->forOrganization($organization)->when($parent, fn ($q) => $q->whereBelongsTo($parent, 'location'))->select('id'),
            relations: array_map(fn ($capability) => $caps[$capability], self::SECTIONS),
        );
        foreach (self::SECTIONS as $relation => $capability) {
            $key = 'has_'.$relation;
            $filters[$key] = $request->boolean($key);
            abort_if($filters[$key] && ! $caps[$capability], 403);
            if ($filters[$key]) {
                $query->has($relation);
            }
        }
        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $pattern = SearchPattern::containsLiteral($search);
            $query->where(fn (Builder $q) => DirectorySearch::apply($q, $search, $organization->id)
                ->orWhereRaw('CAST(floor_number AS text) ILIKE ?', [$pattern])
                ->orWhereHas('location', fn ($location) => $location->where('name', 'ilike', $pattern)));
        }
        match ($filters['sort']) {
            DirectorySort::NumberDesc->value => $query->orderByDesc('floor_number'),
            DirectorySort::Newest->value => $query->orderByDesc('created_at'),
            DirectorySort::Oldest->value => $query->orderBy('created_at'),
            default => $query->orderBy('floor_number'),
        };
        $query->orderBy('id');

        if ($api) {
            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Floor $floor) => EntityResource::present($floor))), 'capabilities' => $caps];
        }

        $common = $this->common($organization, $caps);
        $dynamic = [];
        if ($defaultLocation === null) {
            $locationCounts = Floor::query()->forOrganization($organization)->select('location_id')->selectRaw('count(*) as aggregate')->groupBy('location_id')->pluck('aggregate', 'location_id');
            $counts['all_locations'] = $locationCounts->sum();
            $dynamic['locations'] = array_values(array_map(function ($location) use ($locationCounts, &$counts) {
                $key = 'location_'.$location['id'];
                $counts[$key] = (int) ($locationCounts[$location['id']] ?? 0);

                return ['value' => $location['id'], 'labelText' => $location['name'], 'icon' => $location['icon'] ?: InventoryIcons::for('location'), 'count' => $key];
            }, $common['locationOptions']));
        }

        return [...$common, 'floors' => $query->paginate(12)->withQueryString()->through(fn (Floor $floor) => $this->present($floor, $caps)),
            'filters' => $filters, 'filterGroups' => $this->filters->build('floors', [...$caps, 'canFilterLocations' => $defaultLocation === null], $counts, $dynamic)];

    }

    /** @return array<string,mixed> */
    public function show(Request $request, Organization $organization, int $id, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $organization);
        $floor = $this->base($organization, $caps, $api)->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($floor, detail: true), 'capabilities' => $caps];
        }
        $roomDirectory = app(RoomDirectory::class);
        $roomCaps = $roomDirectory->capabilities($request->user(), $organization);
        $caps['canCreateRoom'] = $caps['canViewRooms'] && $roomCaps['canCreate'];
        $sections = $this->sectionDirectory->read($request, 'floors', $this->relatedSections->sources($floor, $caps, false), $caps,
            fn (string $key) => route('floors.show', ['organization' => $organization->id, 'floor' => $floor->id, 'section' => $key], absolute: false));

        return [...$this->common($organization, $caps), 'floor' => $this->present($floor, $caps), 'roomContext' => $caps['canCreateRoom'] ? $roomDirectory->common($organization, $roomCaps) : null, ...$sections];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    private function present(Floor $floor, array $caps): array
    {
        return [
            'id' => $floor->id, 'organizationId' => $floor->organization_id, 'locationId' => $floor->location_id, 'locationName' => $floor->location->translated_name,
            'name' => $floor->name, 'number' => $floor->floor_number, 'image' => $this->media->url($floor, 'image'), 'imageHeader' => $this->media->url($floor, 'image_header'),
            'createdAt' => $floor->created_at?->toISOString(), 'updatedAt' => $floor->updated_at?->toISOString(),
            ...collect(self::SECTIONS)->mapWithKeys(fn ($capability, $relation) => [$relation.'Count' => $caps[$capability] ? ($floor->{$relation.'_count'} ?? $floor->{$relation}()->count()) : null])->all(),
            ...($caps['canEdit'] ? ['edit' => ['location_id' => $floor->location_id, 'floor_number' => $floor->floor_number, 'display_label' => $floor->display_label, 'image' => $floor->image ? 'keep' : null, 'image_header' => $floor->image_header ? 'keep' : null], 'editTranslations' => $this->translations->values($floor)] : []),
        ];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    private function common(Organization $organization, array $caps): array
    {
        $locations = Location::query()->forOrganization($organization)->orderBy('name')->orderBy('id')->get(['id', 'organization_id', 'name', 'icon', 'image', 'translations'])->map(fn (Location $location) => ['id' => $location->id, 'name' => $location->translated_name, 'icon' => $location->icon, 'image' => $this->media->url($location, 'image')])->all();

        return ['organization' => ['id' => $organization->id, 'name' => $organization->translated_name], ...$caps, 'locationOptions' => $locations,
            'formSchemas' => [
                'create' => $caps['canCreate'] ? $this->schema(FormMode::Create, $locations) : null,
                'edit' => $caps['canEdit'] ? $this->schema(FormMode::Edit, $locations) : null,
            ],
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->translations->fields() : [],
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel(Floor::class)?->toArray() : null,
        ];
    }

    /**
     * @param  array<array-key,array<string,mixed>>  $locations
     * @return array<string,mixed>
     */
    private function schema(FormMode $mode, array $locations): array
    {
        $schema = $this->builder->build(Floor::class, $mode, context: ['locations' => $locations])->toArray();
        foreach ($schema['fields'] as &$field) {
            if ($field['key'] === 'location_id') {
                $field['props']['optionAvatars'] = array_map(fn ($option) => [
                    'value' => $option['id'], 'icon' => $option['icon'], 'image' => $option['image'],
                ], $locations);
            }
        }
        unset($field);

        return $schema;
    }
}
