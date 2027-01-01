<?php

namespace App\Services\SerialNumbers;

use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Enums\Items\SerialNumberStatus;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Items\CustomAttribute;
use App\Models\Items\SerialNumber;
use App\Services\Inventory\InventoryMedia;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class SerialDirectory
{
    public function __construct(private SerialFields $fields, private SerialFacets $facets, private InventoryMedia $media) {}

    public function record(Organization $org, int $id): SerialNumber
    {
        return SerialNumber::query()->forOrganization($org)->findOrFail($id);
    }

    /** @return array<string,mixed> */
    public function index(Request $request, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $caps = SerialAccess::capabilities($permissions);
        $filters = SerialQuery::filters($request, $org, $permissions);
        $query = SerialQuery::matching($org, $filters);
        SerialQuery::order($query, $filters['sort']);
        if (! $api) {
            $query->with(['item:id,organization_id,name,translations,image', 'bundleInstance:id,bundle_item_id']);
        }
        $page = $query->paginate($api ? ApiPagination::perPage() : 12)->withQueryString();
        if ($api) {
            $allowed = SerialAccess::locations($permissions);

            return [...ApiPagination::format($page->through(fn (SerialNumber $row) => $this->apiRow($row, $allowed))), 'capabilities' => $caps];
        }
        $locations = SerialPresentation::locations($org, $permissions, new Collection($page->items()));
        $items = $caps['canCreate'] ? $this->fields->items($org, $caps['canViewAttributes']) : new Collection;
        $definitions = $caps['canCreate'] ? $this->fields->definitions($org, $permissions) : new Collection;

        return [...$this->context($org, $caps),
            'canCreate' => $caps['canCreate'] && $items->isNotEmpty(),
            'formSchema' => $caps['canCreate'] ? $this->fields->schema(FormMode::Create, $items, $definitions) : null,
            'bulkSchema' => $caps['canEdit'] ? $this->fields->schema(FormMode::Edit, $caps['canCreate'] ? $items : $this->fields->items($org), new Collection) : null,
            'initialValues' => ['item_id' => null, 'serial_number' => '', 'status' => SerialNumberStatus::AVAILABLE->value, 'image' => null, 'dimension' => null],
            'records' => $page->through(fn (SerialNumber $row) => $this->row($row, $locations)),
            'filters' => array_diff_key($filters, ['item_ids' => true]), 'sorts' => DirectorySort::values(SerialQuery::SORTS), 'filterGroups' => $this->facets->groups($org, $permissions, $filters)];
    }

    /** @return array<string,mixed> */
    public function detail(Organization $org, PermissionSet $permissions, int $id, bool $api = false): array
    {
        $caps = SerialAccess::capabilities($permissions);
        $row = SerialNumber::query()->forOrganization($org)->with(['item', 'bundleInstance:id,bundle_item_id'])->findOrFail($id);
        $definitions = $this->fields->definitions($org, $permissions);
        $extra = $row->getExtraArray();
        $attributes = $definitions->filter(fn (CustomAttribute $attribute) => array_key_exists($attribute->code, $extra));
        if ($api) {
            return ['data' => [...$this->apiRow($row, SerialAccess::locations($permissions), true), ...($caps['canViewAttributes'] ? ['attributes' => (object) array_intersect_key($extra, array_flip($attributes->pluck('code')->all()))] : [])], 'capabilities' => $caps];
        }
        $locations = SerialPresentation::locations($org, $permissions, new Collection([$row]));
        if ($caps['canEdit'] && $definitions->isNotEmpty()) {
            $row->item->load(['categories:id', 'tags:id', 'itemType']);
        }
        $applicable = $caps['canEdit'] ? $this->fields->applicable($row->item, $definitions) : new Collection;

        return [...$this->context($org, $caps), 'record' => $this->row($row, $locations),
            'formSchema' => $caps['canEdit'] ? $this->fields->schema(FormMode::Edit, new Collection([$row->item]), $applicable, $row) : null,
            'initialValues' => $caps['canEdit'] ? $this->fields->edit($row, $applicable) : [],
            'attributes' => SerialPresentation::attributes($attributes, $extra)];
    }

    /** @param list<string> $allowed
     * @return array<string,mixed>
     */
    private function apiRow(SerialNumber $row, array $allowed, bool $detail = false): array
    {
        return [...EntityResource::present($row, detail: $detail),
            ...($row->location_type === null || in_array($row->location_type, $allowed, true) ? ['location_type' => $row->location_type, 'location_id' => $row->location_id] : []),
            'bundle_instance_id' => $row->bundle_instance_id];
    }

    /** @param array<string,bool> $caps
     * @return array<string,mixed>
     */
    private function context(Organization $org, array $caps): array
    {
        return ['organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps,
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel(SerialNumber::class)?->toArray() : null,
            'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')]];
    }

    /** @param array<string,array{label:string,icon:string}> $locations
     * @return array<string,mixed>
     */
    private function row(SerialNumber $row, array $locations): array
    {
        return ['id' => $row->id, 'serial_number' => $row->serial_number, 'status' => $row->status->value, 'statusIcon' => SerialPresentation::icon($row->status),
            'image' => $this->media->url($row, 'image'), 'dimension' => DimensionFields::values($row->dimension), 'isAttached' => $row->is_attached,
            'canRemove' => ! $row->is_attached && $row->status === SerialNumberStatus::AVAILABLE,
            'location' => $locations[$row->location_type.':'.$row->location_id] ?? null,
            'bundleItemId' => $row->bundleInstance?->bundle_item_id, 'bundleInstanceId' => $row->bundle_instance_id,
            'item' => ['id' => $row->item_id, 'name' => $row->item->translated_name, 'image' => $this->media->url($row->item, 'image')],
            'href' => route('serial-numbers.show', ['organization' => $row->organization_id, 'serial' => $row->id], absolute: false)];
    }
}
