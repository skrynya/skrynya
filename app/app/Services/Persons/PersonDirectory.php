<?php

namespace App\Services\Persons;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\General\Person;
use App\Services\Directories\DirectoryFilterCounts;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\EntitySectionDirectory;
use App\Services\Inventory\InventoryMedia;
use App\Services\Search\DirectorySearch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class PersonDirectory
{
    public function __construct(private PersonFields $fields, private InventoryMedia $media, private FormSchemaBuilder $forms,
        private DirectoryFilterSchema $filters, private DirectoryFilterCounts $counts, private EntitySectionDirectory $sections, private PersonRelated $related) {}

    /** @return array<string, bool> */
    public function capabilities(PermissionSet $permissions): array
    {
        return ['canCreate' => $permissions->allows(PermissionNames::PERSONS_CREATE), 'canEdit' => $permissions->allows(PermissionNames::PERSONS_EDIT),
            'canViewVehicles' => $permissions->allows(PermissionNames::VEHICLES_VIEW), 'canViewItems' => $permissions->allows(PermissionNames::ITEMS_VIEW)];
    }

    /** @return array<string, mixed> */
    public function index(Request $request, Organization $org, bool $api = false): array
    {
        $caps = $this->capabilities($request->user()->organizationPermissionSet($org));
        $values = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(DirectorySort::NAME_DATE)],
            'has_vehicles' => ['nullable', Rule::in(['0', '1', 'true', 'false'])], 'has_items' => ['nullable', Rule::in(['0', '1', 'true', 'false'])]]);
        $filters = ['search' => trim($values['search'] ?? ''), 'sort' => $values['sort'] ?? DirectorySort::NameAsc->value, 'has_vehicles' => $request->boolean('has_vehicles'), 'has_items' => $request->boolean('has_items')];
        $base = Person::query()->forOrganization($org);
        DirectorySearch::apply($base, $filters['search'], $org->id);
        $query = (clone $base)->with('directoryPhoto');
        $conditions = [];
        foreach (['has_vehicles' => ['ownedVehicles', 'canViewVehicles'], 'has_items' => ['items', 'canViewItems']] as $key => [$relation, $cap]) {
            abort_if($filters[$key] && ! $caps[$cap], 403);
            if ($filters[$key]) {
                $query->has($relation);
            }
            if (! $api && $caps[$cap]) {
                $base->withExists($relation.' as '.$key);
                $conditions[$key] = ['sql' => $key, 'bindings' => []];
            }
        }
        $sort = DirectorySort::from($filters['sort']);
        if ($sort->isDate()) {
            $query->orderBy('created_at', $sort->direction());
        } else {
            $direction = $sort->direction();
            $query->orderByTranslation('last_name', $direction)->orderByTranslation('first_name', $direction);
        }
        $page = $query->orderBy('id')->paginate($api ? ApiPagination::perPage() : 12)->withQueryString();
        if ($api) {
            return [...ApiPagination::format($page->through(fn (Person $p) => EntityResource::present($p))), 'capabilities' => $caps];
        }

        return [...$this->common($org, $caps), 'records' => $page->through(fn (Person $p) => $this->row($p, $caps)), 'filters' => $filters, 'sorts' => DirectorySort::values(DirectorySort::NAME_DATE),
            'filterGroups' => $this->filters->build('persons', $caps, $this->counts->read($base, $conditions))];
    }

    /** @return array<string, mixed> */
    public function show(Request $request, Organization $org, int $id, bool $api = false): array
    {
        $permissions = $request->user()->organizationPermissionSet($org);
        $caps = $this->capabilities($permissions);
        $p = Person::query()->forOrganization($org)->with('directoryPhoto')->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($p, detail: true), 'capabilities' => $caps];
        }
        $sections = $this->sections->read($request, 'persons', $this->related->sources($p, $permissions), $caps,
            fn ($section) => route('persons.show', ['organization' => $org->id, 'person' => $p->id, 'section' => $section], absolute: false));

        return [...$this->common($org, $caps), 'record' => $this->row($p, $caps), ...$sections];
    }

    /**
     * @param  array<string, bool>  $caps
     * @return array<string, mixed>
     */
    private function row(Person $p, array $caps): array
    {
        $image = $this->media->url($p, 'image');

        return ['id' => $p->id, 'name' => $p->display_name, 'image' => $image, 'href' => route('persons.show', [$p->organization_id, $p->id], absolute: false),
            'names' => array_combine(Person::NAME_FIELDS, array_map(fn ($key) => $p->getTranslation($key), Person::NAME_FIELDS)),
            ...($caps['canEdit'] ? ['edit' => [...$p->only(Person::NAME_FIELDS), 'image' => $image === null ? null : 'keep'], 'editTranslations' => $this->fields->translationValues($p)] : [])];
    }

    /**
     * @param  array<string, bool>  $caps
     * @return array<string, mixed>
     */
    private function common(Organization $org, array $caps): array
    {
        return ['organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps,
            'formSchemas' => ['create' => $caps['canCreate'] ? $this->forms->build(Person::class, FormMode::Create)->toArray() : null,
                'edit' => $caps['canEdit'] ? $this->forms->build(Person::class, FormMode::Edit)->toArray() : null],
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->translations() : [],
            'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')]];
    }
}
