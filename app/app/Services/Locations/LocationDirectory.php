<?php

namespace App\Services\Locations;

use App\Enums\Location\LocationType;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\User;
use App\Services\Directories\DirectoryFilterCounts;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\EntitySectionDirectory;
use App\Services\Floors\FloorTranslations;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryRelatedSections;
use App\Services\LocaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class LocationDirectory
{
    public const SORTS = ['newest', 'oldest', 'name-asc', 'name-desc', 'code-asc', 'code-desc', 'floors-count', 'rooms-count'];

    public function __construct(private LocationFields $fields, private LocaleService $locales, private InventoryMedia $media, private FormSchemaBuilder $builder, private DirectoryFilterSchema $filterSchema, private FloorTranslations $floorTranslations, private EntitySectionDirectory $sectionDirectory, private InventoryRelatedSections $relatedSections, private DirectoryFilterCounts $filterCounts) {}

    public function capabilities(User $user, Organization $organization): array
    {
        $permissions = $user->organizationPermissionSet($organization);

        return [
            'canCreate' => $permissions->allows('locations.create'),
            'canEdit' => $permissions->allows('locations.edit'),
            'canDelete' => $permissions->allows('locations.delete'),
            'canViewFloors' => $permissions->allows('floors.view'),
            'canViewRooms' => $permissions->allows('rooms.view'),
            'canViewEquipments' => $permissions->allows('equipments.view'),
            'canViewContainers' => $permissions->allows('containers.view'),
            'canCreateFloor' => $permissions->allows('floors.view', 'floors.create'),
        ];
    }

    public function filters(Request $request, array $caps): array
    {
        if ($request->routeIs('api.v1.*')) {
            foreach (['has_floors', 'has_rooms'] as $key) {
                $value = $request->query($key);
                if ($value === 'true' || $value === 'false') {
                    $request->query->set($key, $value === 'true');
                }
            }
        }
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(LocationType::class)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'has_floors' => ['nullable', 'boolean'],
            'has_rooms' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ]);
        $sort = $data['sort'] ?? 'newest';
        abort_if((($request->boolean('has_floors') || $sort === 'floors-count') && ! $caps['canViewFloors'])
            || (($request->boolean('has_rooms') || $sort === 'rooms-count') && ! $caps['canViewRooms']), 403);

        return [
            'search' => trim($data['search'] ?? ''),
            'type' => $data['type'] ?? null,
            'status' => $data['status'] ?? null,
            'has_floors' => $request->boolean('has_floors'),
            'has_rooms' => $request->boolean('has_rooms'),
            'sort' => $sort,
        ];
    }

    public function index(Request $request, Organization $organization, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $organization);
        $filters = $this->filters($request, $caps);
        $search = $filters['search'];
        $configure = function (Builder $query) use ($organization, $caps, $api, $filters): Builder {
            $this->configureBase($query, $organization, $caps, $api, $filters['sort']);
            $query->when($filters['type'], fn ($q, $value) => $q->where('type', $value))
                ->when($filters['status'], fn ($q, $value) => $q->active($value === 'active'))
                ->when($filters['has_floors'], fn ($q) => $q->has('floors'))
                ->when($filters['has_rooms'], fn ($q) => $q->has('rooms'));
            $this->sort($query, $filters['sort']);

            return $query;
        };
        $query = $search === '' ? $configure(Location::query()) : Location::searchLiteral($search)->query($configure);

        if ($api) {
            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Location $row) => EntityResource::present($row))), 'capabilities' => $caps];
        }

        $counts = $this->filterCounts->read(Location::query()->forOrganization($organization)->select(['id', 'is_active', 'type']), [
            'active' => ['sql' => 'is_active', 'bindings' => []],
            'inactive' => ['sql' => 'not is_active', 'bindings' => []],
            'internal' => ['sql' => 'type = ?', 'bindings' => ['internal']],
            'external' => ['sql' => 'type = ?', 'bindings' => ['external']],
        ], ['floors' => $caps['canViewFloors'], 'rooms' => $caps['canViewRooms']]);

        return [
            ...$this->common($organization, $caps),
            'locations' => $query->paginate(12)->withQueryString()->through(fn (Location $row) => $this->present($row, $caps)),
            'filters' => $filters, 'counts' => $counts,
            'filterGroups' => $this->filterSchema->build('locations', $caps, $counts),
        ];
    }

    public function show(Request $request, Organization $organization, int $id, bool $api = false): array
    {
        $caps = $this->capabilities($request->user(), $organization);
        $location = $this->configureBase(Location::query(), $organization, $caps, $api)->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($location, detail: true), 'capabilities' => $caps];
        }
        $sections = $this->sectionDirectory->read($request, 'locations', $this->relatedSections->sources($location, $caps, false), $caps,
            fn (string $key) => route('locations.show', ['organization' => $organization->id, 'location' => $location->id, 'section' => $key], absolute: false));

        return [...$this->common($organization, $caps), 'location' => $this->present($location, $caps), 'floors' => $sections['sections']->floors ?? null, ...$sections];
    }

    private function present(Location $location, array $caps): array
    {
        return [
            'id' => $location->id, 'organizationId' => $location->organization_id, 'name' => $location->translated_name,
            'code' => $location->code, 'type' => $location->type->value, 'icon' => $location->icon,
            'address' => $location->location, 'description' => $location->translated_description,
            'isActive' => $location->is_active, 'image' => $this->media->url($location, 'image'), 'imageHeader' => $this->media->url($location, 'image_header'),
            'floorsCount' => $caps['canViewFloors'] ? $location->floors_count ?? $location->floors()->count() : null,
            'roomsCount' => $caps['canViewRooms'] ? $location->rooms_count ?? $location->rooms()->count() : null,
            'createdAt' => $location->created_at?->toISOString(), 'updatedAt' => $location->updated_at?->toISOString(),
            ...($caps['canEdit'] ? ['edit' => $this->fields->values($location)] : []),
        ];
    }

    private function configureBase(Builder $query, Organization $organization, array $caps, bool $api, ?string $sort = null): Builder
    {
        return $query->forOrganization($organization)
            ->when($caps['canViewFloors'] && (! $api || $sort === 'floors-count'), fn ($q) => $q->withCount('floors'))
            ->when($caps['canViewRooms'] && (! $api || $sort === 'rooms-count'), fn ($q) => $q->withCount('rooms'));
    }

    private function sort(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('created_at'),
            'name-asc', 'name-desc' => $this->sortName($query, $sort === 'name-desc' ? 'desc' : 'asc'),
            'code-asc' => $query->orderBy('code'),
            'code-desc' => $query->orderByDesc('code'),
            'floors-count' => $query->orderByDesc('floors_count'),
            'rooms-count' => $query->orderByDesc('rooms_count'),
            default => $query->orderByDesc('created_at'),
        };
        $query->orderBy('id');
    }

    private function sortName(Builder $query, string $direction): void
    {
        $expressions = [];
        $bindings = [];
        foreach (array_unique([$this->locales->resolve(app()->getLocale()), $this->locales->resolve(config('app.fallback_locale'))]) as $locale) {
            $expressions[] = "NULLIF(translations->CAST(? AS text)->>'name', '')";
            $expressions[] = "NULLIF(translations->'name'->>CAST(? AS text), '')";
            array_push($bindings, $locale, $locale);
        }
        $query->orderByRaw('COALESCE('.implode(', ', $expressions).', name) '.$direction, $bindings);
    }

    private function common(Organization $organization, array $caps): array
    {
        return [
            'organization' => ['id' => $organization->id, 'name' => $organization->translated_name],
            ...$caps,
            'formSchemas' => [
                'create' => $caps['canCreate'] ? $this->fields->schema(FormMode::Create) : null,
                'edit' => $caps['canEdit'] ? $this->fields->schema(FormMode::Edit) : null,
            ],
            'floorSchema' => $caps['canCreateFloor'] ? $this->builder->build(Floor::class, FormMode::Create, allowedFields: ['floor_number', 'display_label', 'image', 'image_header'])->toArray() : null,
            'floorTranslationFields' => $caps['canCreateFloor'] ? $this->floorTranslations->fields() : [],
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->translationFields() : [],
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel(Location::class)?->toArray() : null,
            'iconCopy' => __('onboarding_preview.icon_picker'),
        ];
    }
}
