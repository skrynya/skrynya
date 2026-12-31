<?php

namespace App\Services\Collections;

use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Items\ItemCollection;
use App\Services\Directories\DirectoryFilterCounts;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Inventory\InventoryMedia;
use App\Services\Search\DirectorySearch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class CollectionDirectory
{
    public function __construct(private CollectionFields $fields, private InventoryMedia $media, private DirectoryFilterCounts $counts, private DirectoryFilterSchema $filters, private CollectionContents $contents) {}

    /**
     * @return array<string,mixed>
     */
    public function index(Request $request, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $caps = CollectionAccess::capabilities($permissions);
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(DirectorySort::NAME_DATE)], 'status' => ['nullable', 'in:active,inactive'], 'has_items' => ['nullable', 'in:0,1,true,false']]);
        $filters = ['search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? DirectorySort::Newest->value, 'status' => $data['status'] ?? null, 'has_items' => $request->boolean('has_items')];
        abort_if($filters['has_items'] && ! $caps['canViewItems'], 403);
        $base = ItemCollection::query()->forOrganization($org);
        DirectorySearch::apply($base, $filters['search'], $org->id);
        $query = clone $base;
        if ($filters['status'] !== null) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        if ($filters['has_items']) {
            $query->has('items');
        }
        if ($caps['canViewItems']) {
            $query->withCount('items');
        }
        match ($filters['sort']) {
            DirectorySort::NameAsc->value, DirectorySort::NameDesc->value => $query->orderByTranslation('name', DirectorySort::from($filters['sort'])->direction()),
            DirectorySort::Oldest->value => $query->oldest(),
            default => $query->latest(),
        };
        $page = $query->orderBy('id')->paginate($api ? ApiPagination::perPage() : 12)->withQueryString();
        if ($api) {
            return [...ApiPagination::format($page->through(fn (ItemCollection $row) => EntityResource::present($row))), 'capabilities' => $caps];
        }
        $counts = $this->counts->read($base, [
            'active' => ['sql' => 'is_active', 'bindings' => []],
            'inactive' => ['sql' => 'not is_active', 'bindings' => []],
        ], ['items' => $caps['canViewItems']]);

        return [...$this->context($org, $caps), 'records' => $page->through(fn (ItemCollection $row) => $this->row($row, $caps)), 'filters' => $filters, 'sorts' => DirectorySort::values(DirectorySort::DATE_NAME),
            'filterGroups' => $this->filters->build('item-collections', $caps, $counts)];
    }

    /**
     * @return array<string,mixed>
     */
    public function show(Organization $org, PermissionSet $permissions, int $id, bool $api = false): array
    {
        $caps = CollectionAccess::capabilities($permissions);
        $query = ItemCollection::query()->forOrganization($org);
        if ($caps['canViewItems']) {
            $query->withCount('items');
        }
        $row = $query->findOrFail($id);
        if ($api) {
            return ['data' => EntityResource::present($row, detail: true), 'capabilities' => $caps];
        }

        return [...$this->context($org, $caps), 'record' => $this->row($row, $caps),
            'items' => $caps['canViewItems'] ? $this->contents->page($row) : null];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    private function context(Organization $org, array $caps): array
    {
        return ['organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps, 'formSchemas' => $this->fields->schemas($caps),
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->translationFields() : [],
            'deleteConfirmation' => $caps['canDelete'] ? DeleteConfirmation::forModel(ItemCollection::class)?->toArray() : null,
            'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')]];
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,mixed>
     */
    private function row(ItemCollection $row, array $caps): array
    {
        return ['id' => $row->id, 'name' => $row->translated_name, 'code' => $row->code, 'description' => $row->translated_description, 'icon' => $row->icon, 'color' => $row->color,
            'image' => $this->media->url($row, 'image'), 'imageHeader' => $this->media->url($row, 'image_header'), 'isActive' => $row->is_active,
            'itemsCount' => $caps['canViewItems'] ? (int) $row->getAttribute('items_count') : null, 'href' => route('item-collections.show', [$row->organization_id, $row->id], absolute: false),
            ...($caps['canEdit'] ? ['edit' => $this->fields->edit($row), 'editTranslations' => $this->fields->translations($row)] : [])];
    }
}
