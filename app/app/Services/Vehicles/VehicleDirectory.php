<?php

namespace App\Services\Vehicles;

use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Http\Responses\ApiPagination;
use App\Models\Storage\Vehicle;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\DirectoryRelationFacets;
use App\Services\Directories\EntitySectionDirectory;
use App\Services\Inventory\InventoryMedia;
use App\Services\Search\DirectorySearch;
use App\Services\Workspace\LocationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class VehicleDirectory
{
    public function __construct(private VehicleFields $fields, private InventoryMedia $media, private LocationContext $location, private DirectoryFilterSchema $filterSchema, private EntitySectionDirectory $sections, private VehicleContents $contents, private VehicleGallery $gallery) {}

    /**
     * @return array<string,mixed>
     */
    public function index(Request $request, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $caps = VehicleAccess::capabilities($permissions);
        $rules = ['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(DirectorySort::DATE_NAME)]];
        foreach (VehicleRelations::KEYS as $key => [,$cap]) {
            abort_if($request->filled($key) && ! $caps[$cap], 403);
            $rules[$key] = ['nullable', new ShortflakeId];
        }
        $data = $request->validate($rules);
        $filters = ['search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? DirectorySort::Newest->value];
        foreach (VehicleRelations::KEYS as $key => [,, $class]) {
            $filters[$key] = isset($data[$key]) ? (int) $data[$key] : null;
            if ($filters[$key] !== null) {
                $class::query()->forOrganization($org)->findOrFail($filters[$key], ['id']);
            }
        }

        $matching = Vehicle::query()->forOrganization($org);
        if (! $api && $caps['canViewRooms'] && $request->session()->get('workspace.organization_id') === $org->id && $location = $this->location->selected($request, $request->user(), $org)) {
            $matching->whereHas('room.floor', fn ($floor) => $floor->where('location_id', $location->id));
        }
        DirectorySearch::apply($matching, $filters['search'], $org->id);
        $query = $this->filtered(clone $matching, $filters)->with('directoryPhoto');
        if (! $api) {
            VehicleRelations::eager($query, $caps);
        }
        match ($filters['sort']) {
            DirectorySort::NameAsc->value, DirectorySort::NameDesc->value => $query->orderByTranslation('name', DirectorySort::from($filters['sort'])->direction()),
            DirectorySort::Oldest->value => $query->oldest(),
            default => $query->latest(),
        };
        $page = $query->orderBy('id')->paginate($api ? ApiPagination::perPage() : 12)->withQueryString()->through(fn (Vehicle $row) => $this->present($row, $caps, $api));
        if ($api) {
            return [...ApiPagination::format($page), 'capabilities' => $caps];
        }

        $choices = VehicleRelations::choices($org, $caps);
        $dynamic = $counts = [];
        foreach (array_keys($choices) as $key) {
            $values = $this->filtered(clone $matching, $filters, $key)->whereNotNull($key)->select($key)->selectRaw('count(*) as total')->groupBy($key)->pluck('total', $key)->map(fn ($count) => (int) $count)->all();
            $dynamic[$key] = DirectoryRelationFacets::options($choices[$key], $values, $filters[$key], $key);
            $counts += DirectoryRelationFacets::prefixedCounts($values, $key, $filters[$key]);
        }

        return [...$this->context($org, $caps, $choices), 'vehicles' => $page, 'filters' => $filters, 'sorts' => DirectorySort::values(DirectorySort::DATE_NAME), 'filterGroups' => $this->filterSchema->build('vehicles', $caps, $counts, $dynamic)];
    }

    /**
     * @return array<string,mixed>
     */
    public function show(Request $request, Organization $org, PermissionSet $permissions, int $id, bool $api = false): array
    {
        $caps = VehicleAccess::capabilities($permissions);
        $query = Vehicle::query()->forOrganization($org)->with('directoryPhoto');
        if (! $api) {
            VehicleRelations::eager($query, $caps);
        }
        $row = $query->findOrFail($id);
        if ($api) {
            return ['data' => $this->present($row, $caps, true, true), 'capabilities' => $caps];
        }
        $sources = $this->contents->sources($row, $caps);
        $sections = $this->sections->read($request, 'vehicles', $sources, $caps, fn ($key) => route('vehicles.show', ['organization' => $org->id, 'vehicle' => $row->id, 'section' => $key], absolute: false));

        return [...$this->context($org, $caps, $caps['canEdit'] ? VehicleRelations::choices($org, $caps) : []), 'vehicle' => $this->present($row, $caps, false, true), ...$sections];
    }

    /**
     * @param  Builder<Vehicle>  $query
     * @param  array<string,mixed>  $filters
     * @return Builder<Vehicle>
     */
    private function filtered(Builder $query, array $filters, ?string $except = null): Builder
    {
        foreach (array_keys(VehicleRelations::KEYS) as $key) {
            if ($key !== $except && $filters[$key] !== null) {
                $query->where($key, $filters[$key]);
            }
        }

        return $query;
    }

    /**
     * @param  array<string,bool>  $caps
     * @param  array<string,array<int,array{value:int,label:string,icon:string,image:?string}>>  $choices
     * @return array<string,mixed>
     */
    private function context(Organization $org, array $caps, array $choices): array
    {
        return ['organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps, 'formSchemas' => $this->fields->schemas($caps, $choices),
            'translationFields' => $caps['canEdit'] || $caps['canCreate'] ? $this->fields->translationFields() : [], 'iconCopy' => __('onboarding_preview.icon_picker')];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    private function present(Vehicle $row, array $caps, bool $api, bool $detail = false): array
    {
        $base = ['id' => $row->id, 'name' => $row->translated_name, 'icon' => $row->icon, 'vin_number' => $row->vin_number,
            'registration_plate' => $row->directory_service['registration_plate'] ?? null, 'image' => $this->media->url($row, 'image', $api), 'image_header' => $this->media->url($row, 'image_header', $api)];
        if ($detail) {
            $base['gallery'] = $this->gallery->urls($row, $api);
            $base['odometer_km'] = $row->directory_service['odometer_km'] ?? null;
        }
        foreach (VehicleRelations::KEYS as $key => [$name,$cap]) {
            if (! $caps[$cap]) {
                continue;
            }
            $base[$key] = $row->getAttribute($key);
            if (! $api) {
                $linked = $row->getRelation($name);
                $base[$name.'Name'] = match ($name) {
                    'brand' => $linked?->translated_name,
                    'room' => $linked?->translated_friendly_name,
                    'ownerPerson' => $linked?->display_name,
                };
            }
        }
        if ($api) {
            return $detail ? [...$base, 'base_name' => $row->name, 'translations' => (object) $this->fields->translations($row)] : $base;
        }

        return [...$base, ...($caps['canEdit'] ? ['edit' => $this->fields->edit($row, $caps), 'editTranslations' => $this->fields->translations($row)] : [])];
    }
}
