<?php

namespace App\Services\Items;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Enums\Items\CustomAttributeType;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Services\Containers\ContainerAccess;
use App\Services\Containers\ContainerDraft;
use App\Services\Containers\ContainerLink;
use App\Services\Equipment\ItemEquipmentLocations;
use App\Services\Inventory\InventoryMedia;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ItemDirectory
{
    public function __construct(private ItemFields $fields, private ItemAttributeValues $attributes, private ItemFacets $facets, private InventoryMedia $media) {}

    /**
     * @return array<string, mixed>
     */
    public function capabilities(PermissionSet $permissions): array
    {
        return ['canCreate' => $permissions->allows(PermissionNames::ITEMS_CREATE), 'canEdit' => $permissions->allows(PermissionNames::ITEMS_EDIT), 'canDelete' => $permissions->allows(PermissionNames::ITEMS_DELETE), 'canViewSerialNumbers' => $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW), 'canViewRooms' => OrganizationAccessRequirements::allows($permissions, 'rooms')];
    }

    public function record(Organization $org, int $id): Item
    {
        return Item::query()->forOrganization($org)->findOrFail($id);
    }

    /**
     * @param  Builder<Item>  $query
     * @return Builder<Item>
     */
    private function readQuery(Builder $query, PermissionSet $permissions, bool $api, bool $detail = false): Builder
    {
        $relations = [];
        foreach (ItemReferences::visible($permissions) as [, $relation, , $many]) {
            if ($api && (! $detail || ! $many)) {
                continue;
            }
            if ($many && ! $detail && ! $permissions->allows(PermissionNames::ITEMS_EDIT)) {
                continue;
            }
            $relations[] = $relation.':id,name,translations'.($relation === 'country' ? ',code' : '').($relation === 'brand' ? ',organization_id,icon,color,image' : '').($relation === 'itemType' && $detail ? ',extra' : '').($relation === 'unitOfMeasurement' && $detail ? ',extra,unit_type' : '');
        }

        return $query->with($relations);
    }

    /**
     * @param  array<string, mixed>  $choices
     * @param  Collection<int, CustomAttribute>  $definitions
     * @return array<string, mixed>
     */
    private function context(Organization $org, PermissionSet $permissions, array $choices, Collection $definitions): array
    {
        $caps = $this->capabilities($permissions);
        $defaults = new Item;
        if ($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW)) {
            $choices['variant_group_id'] = array_map(fn ($group) => ['value' => $group['id'], 'label' => $group['name'], 'icon' => 'layers', 'disabled' => false], app(ItemVariants::class)->groups($org));
        }

        return [
            'organization' => ['id' => $org->id, 'name' => $org->translated_name],
            ...$caps, 'icon' => 'package',
            'formSchemas' => $this->fields->schemas($permissions, $choices, $this->attributes->fields($definitions, $choices)),
            'manualAttributeFields' => $caps['canEdit'] && $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? $this->attributes->fields($definitions, $choices, manual: true) : [],
            'initialValues' => [...$this->fields->values($defaults, $permissions), ...$this->attributes->values($defaults, $definitions, true)],
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->translationFields() : [],
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel(Item::class)?->toArray() : null,
            'iconCopy' => __('onboarding_preview.icon_picker'), 'logoCopy' => ['choose' => __('location.choose_image'), 'remove' => __('location.remove_image'), 'invalid' => __('location.invalid_image')],
        ];
    }

    /**
     * @param  Collection<int, CustomAttribute>  $definitions
     * @param  array<string,array{value:int,label:string,icon:string,flag:string,disabled:bool}>  $countries
     * @param  array<string,string>  $currencies
     * @return array<string, mixed>
     */
    private function row(Item $item, PermissionSet $permissions, Collection $definitions, array $countries = [], array $currencies = [], bool $quickPlacement = false): array
    {
        $values = [];
        $extra = $item->getExtraArray();
        $countryLabels = array_column($countries, 'label', 'flag');
        foreach ($definitions as $definition) {
            $value = $extra[$definition->code] ?? null;
            if ($value !== null) {
                $country = $definition->type === CustomAttributeType::COUNTRY && is_string($value) ? ($countries[$value] ?? null) : null;
                $label = ItemAttributeDisplay::label($definition, $value, $countryLabels, $currencies);
                $displayOptions = ItemAttributeDisplay::decoratedChoices($definition, $value);
                $values[] = ['code' => $definition->code, 'name' => $definition->translated_name, 'value' => $value, 'icon' => $definition->icon,
                    ...($label !== null ? ['displayValue' => $label] : []),
                    ...($displayOptions !== [] ? ['displayOptions' => $displayOptions] : []),
                    ...($country !== null ? ['flag' => $country['flag']] : []),
                ];
            }
        }

        return [
            ...ItemCardData::present($item, $permissions, $this->media),
            'canQuickPlace' => $quickPlacement && ItemQuickPlacement::hasAvailableStock($item, $permissions),
            'dimension' => DimensionFields::values($item->dimension),
            'country' => $item->relationLoaded('country') ? $item->country?->translated_name : null,
            'countryFlag' => $item->relationLoaded('country') ? $item->country?->code : null,
            'categoryNames' => $item->relationLoaded('categories') ? $item->categories->pluck('translated_name')->all() : [],
            'tagNames' => $item->relationLoaded('tags') ? $item->tags->pluck('translated_name')->all() : [],
            'attributes' => $values, 'expiresAt' => $item->expires_at, 'batchNumber' => $item->batch_number,
            ...($permissions->allows(PermissionNames::ITEMS_EDIT) ? ['manualAttributeIds' => $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? ItemAttributeValues::manualIds($item) : [], 'edit' => [...$this->fields->values($item, $permissions), ...$this->attributes->values($item, $definitions)], 'editTranslations' => $this->fields->translationValues($item)] : []),
        ];
    }

    /**
     * @param  Collection<int, CustomAttribute>  $definitions
     * @return array<string, mixed>
     */
    private function apiRow(Item $item, PermissionSet $permissions, bool $detail = false, ?Collection $definitions = null): array
    {
        $row = EntityResource::present($item, detail: $detail);
        $row = Arr::except($row, array_diff(array_keys(ItemReferences::FIELDS), array_keys(ItemReferences::visible($permissions))));
        if ($detail && $definitions !== null) {
            $row['attributes'] = (object) Arr::only($item->getExtraArray(), $definitions->pluck('code')->all());
            $row['manual_attribute_ids'] = array_values(array_intersect(ItemAttributeValues::manualIds($item), $definitions->modelKeys()));
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    public function index(Request $request, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $definitions = ! $api && $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? $this->attributes->definitions($org) : null;
        $filters = ItemQuery::filters($request, $org, $permissions, $definitions);
        $query = ItemQuery::order($this->readQuery(ItemQuery::matching($org, $permissions, $filters), $permissions, $api), $filters['sort']);
        $caps = $this->capabilities($permissions);
        if ($api) {
            $query->select(['id', 'organization_id', 'name', 'icon', 'ean', 'total_quantity', 'bundle_mode', 'variant_group_id', 'image', 'image_header', 'brand_id', 'item_type_id', 'country_id', 'unit_of_measurement_id', 'translations'])->selectRaw(ItemBundles::effectiveQuantitySql().' as effective_quantity');

            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (Item $item) => $this->apiRow($item, $permissions))), 'capabilities' => $caps];
        }
        $query->select('items.*')->selectRaw(ItemBundles::effectiveQuantitySql().' as effective_quantity');
        $quickPlacement = ItemQuickPlacement::capabilities($permissions);
        $canQuickPlace = in_array(true, $quickPlacement, true);
        if ($canQuickPlace) {
            ItemStock::withAllocated($query)->withCount('availableSerialNumbers')->with(['itemType:id,name,translations,extra', 'unitOfMeasurement:id,name,translations,unit_type,extra']);
        }
        $choices = ItemReferences::options($org, $permissions);
        $definitions ??= new Collection;
        $countries = array_column($choices['country_id'], null, 'flag');
        if ($definitions->contains(fn (CustomAttribute $attribute) => $attribute->type === CustomAttributeType::CURRENCY)) {
            $choices['attribute_currency'] = ItemReferences::currencyOptions();
        }
        $currencies = array_column($choices['attribute_currency'] ?? [], 'label', 'value');

        return [
            ...$this->context($org, $permissions, $choices, $definitions),
            'canPrepareContainer' => ContainerAccess::canDraft($permissions),
            'quickPlacement' => $quickPlacement,
            'containerDraftIds' => ContainerAccess::canDraft($permissions) ? ContainerDraft::ids($request, $org) : [],
            'records' => $query->paginate(12)->withQueryString()->through(fn (Item $item) => $this->row($item, $permissions, $definitions, $countries, $currencies, $canQuickPlace)),
            'filters' => $filters, 'sorts' => DirectorySort::values(ItemQuery::SORTS), 'filterGroups' => [...$this->facets->groups($org, $permissions, $filters, $choices), ...app(ItemAttributeFacets::class)->groups($org, $permissions, $definitions, $filters, $choices['country_id'], $choices['attribute_currency'] ?? [])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Request $request, Organization $org, PermissionSet $permissions, int $id, bool $api = false): array
    {
        $item = $this->readQuery(Item::query()->forOrganization($org), $permissions, $api, true)->select('items.*')->selectRaw(ItemBundles::effectiveQuantitySql().' as effective_quantity')->findOrFail($id);
        $caps = $this->capabilities($permissions);
        $definitions = $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? $this->attributes->definitions($org) : new Collection;
        if ($api) {
            return ['data' => $this->apiRow($item, $permissions, true, $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? $definitions : null), 'capabilities' => $caps];
        }
        $choices = $caps['canEdit'] ? ItemReferences::options($org, $permissions) : [];
        if ($definitions->contains(fn (CustomAttribute $attribute) => $attribute->type === CustomAttributeType::COUNTRY)) {
            $choices['country_id'] ??= ItemReferences::countryOptions();
        }
        $countries = array_column($choices['country_id'] ?? [], null, 'flag');
        if ($definitions->contains(fn (CustomAttribute $attribute) => $attribute->type === CustomAttributeType::CURRENCY)) {
            $choices['attribute_currency'] = ItemReferences::currencyOptions();
        }
        $currencies = array_column($choices['attribute_currency'] ?? [], 'label', 'value');
        $bundle = app(ItemBundles::class)->detail($org, $item, $caps['canViewSerialNumbers']);
        $tracked = $bundle['tracked'] ?? false;
        $rooms = $caps['canViewRooms'] ? $item->rooms()->with('floor.location')->get()->map(fn (Room $room) => [
            'id' => $room->id, 'name' => $room->translated_friendly_name, 'path' => $room->floor->location->translated_name.' · '.$room->floor->name,
            'placementId' => $room->getRelation('pivot')->getKey(), 'serialNumberId' => $caps['canViewSerialNumbers'] ? $room->getRelation('pivot')->getAttribute('serial_number_id') : null, 'bundleInstanceId' => $caps['canViewSerialNumbers'] ? $room->getRelation('pivot')->getAttribute('bundle_instance_id') : null, 'quantity' => (string) $room->getRelation('pivot')->getAttribute('quantity'), 'href' => route('rooms.show', ['organization' => $org->id, 'room' => $room->id], absolute: false),
        ])->all() : [];
        $containers = $permissions->allows(PermissionNames::CONTAINERS_VIEW) ? $item->storageContainers()->where('containers.organization_id', $org->id)->get()->map(fn (Container $container) => [
            'id' => $container->id, 'placementId' => (int) $container->getRelation('pivot')->getAttribute('id'),
            'name' => $container->translated_friendly_name, 'quantity' => (string) $container->getRelation('pivot')->getAttribute('quantity'),
            'href' => ContainerLink::href($container),
        ])->all() : [];
        $serials = $caps['canViewSerialNumbers'] ? $item->serialNumbers()->orderBy('serial_number')->orderBy('id')->with('bundleInstance:id,bundle_item_id')->paginate(24, ['id', 'serial_number', 'status', 'bundle_instance_id'], 'serial_page')->withQueryString()->through(fn ($serial) => ['id' => $serial->id, 'serial_number' => $serial->serial_number, 'status' => $serial->status->value, 'bundle_instance_id' => $serial->bundle_instance_id, 'bundle_item_id' => $serial->bundleInstance?->bundle_item_id]) : null;

        $type = $item->item_type_id === null ? null : ($item->relationLoaded('itemType') ? $item->itemType : $item->itemType()->first());
        $canPlace = $item->bundle_mode !== 'virtual' && $caps['canViewRooms'] && $caps['canEdit'] && $permissions->allows(PermissionNames::ROOMS_EDIT) && ($type->can_attach_to_storage_locations ?? true) && ($type->is_physical ?? true);
        $serialized = (bool) $type?->requires_serial_number;
        $canPlace = $canPlace && ((! $serialized && ! $tracked) || $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT));
        $roomOptions = $canPlace ? Room::query()->forOrganization($org)->where('is_active', true)->with('floor.location')->orderByTranslation('friendly_name', baseColumn: 'friendly_name')->orderBy('id')->get()->map(fn ($room) => ['value' => $room->id, 'label' => $room->floor->location->translated_name.' · '.$room->floor->name.' · '.$room->translated_friendly_name, 'disabled' => false])->all() : [];
        $serialOptions = $canPlace && $serialized ? $item->availableSerialNumbers()->orderBy('serial_number')->get(['id', 'serial_number'])->map(fn ($serial) => ['value' => $serial->id, 'label' => $serial->serial_number, 'disabled' => false])->all() : [];

        $variantGroup = $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) ? app(ItemVariants::class)->detail($org, $item) : null;
        if ($variantGroup !== null) {
            $byCode = $definitions->keyBy('code');
            $countryLabels = array_column($countries, 'label', 'flag');
            foreach ($variantGroup['variants'] as &$variant) {
                $labels = [];
                foreach ($variant['values'] as $code => $value) {
                    $definition = $byCode->get($code);
                    if ($definition !== null) {
                        $label = ItemAttributeDisplay::label($definition, $value, $countryLabels, $currencies);
                        if ($label !== null) {
                            $labels[$code] = $label;
                        }
                    }
                }
                $variant['displayValues'] = (object) $labels;
            }
            unset($variant);
        }

        return [...$this->context($org, $permissions, $choices, $definitions), 'record' => $this->row($item, $permissions, $definitions, $countries, $currencies), 'rooms' => $rooms, 'containers' => $containers, 'equipmentPlacements' => ItemEquipmentLocations::read($item, $permissions), 'serials' => $serials, 'canPlace' => $canPlace, 'serialized' => $serialized, 'allowsFractionalQuantity' => ItemStock::allowsFractionalQuantity($type, $item->unitOfMeasurement), 'roomOptions' => $roomOptions, 'serialOptions' => $serialOptions, 'canAddSerial' => $serialized && $caps['canEdit'] && $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_CREATE), 'canRemoveSerial' => $caps['canEdit'] && $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_DELETE), 'gallery' => app(ItemGallery::class)->urls($item), 'galleryLimit' => ItemGallery::MAX_IMAGES,
            'bundle' => $bundle,
            'canManageBundleSerials' => $caps['canEdit'] && $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW, PermissionNames::SERIAL_NUMBERS_EDIT),
            'bundleInstanceOptions' => $canPlace && $tracked ? array_values(array_map(fn ($instance) => ['value' => $instance['id'], 'label' => __('item.bundle_instance').' #'.$instance['id'], 'disabled' => false], array_filter($bundle['instances'], fn ($instance) => ! $instance['placed']))) : [],
            'variantGroup' => $variantGroup,
            'canManageVariants' => $caps['canEdit'] && $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) && $item->bundle_mode === null,
            'variantGroups' => $caps['canEdit'] && $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) && $item->bundle_mode === null ? app(ItemVariants::class)->groups($org) : [],
            'variantAxes' => $caps['canEdit'] && $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW) && $item->bundle_mode === null ? app(ItemVariants::class)->axes($org) : [],
        ];
    }
}
