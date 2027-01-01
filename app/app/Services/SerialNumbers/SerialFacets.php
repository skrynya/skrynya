<?php

namespace App\Services\SerialNumbers;

use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\DirectoryRelationFacets;
use App\Services\Inventory\InventoryIcons;
use App\Services\Inventory\InventoryMedia;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class SerialFacets
{
    public function __construct(private DirectoryFilterSchema $schema, private InventoryMedia $media) {}

    /** @param array<string,mixed> $filters
     * @return list<array<string,mixed>>
     */
    public function groups(Organization $org, PermissionSet $permissions, array $filters): array
    {
        $counts = $options = $caps = [];
        foreach (['status', 'item_id', 'location_type', 'has_image'] as $key) {
            $query = SerialQuery::matching($org, $filters, $key);
            $expression = match ($key) {
                'status', 'item_id' => $key,
                'location_type' => "CASE WHEN location_id IS NULL AND bundle_instance_id IS NULL THEN 'unassigned' ELSE location_type END",
                'has_image' => 'CASE WHEN '.SerialQuery::IMAGE." THEN 'yes' ELSE 'no' END",
            };
            $values = $query->selectRaw($expression.' as facet, count(*) as aggregate')->groupBy('facet')->toBase()->pluck('aggregate', 'facet')->map(fn ($value) => (int) $value)->all();
            $selected = $filters[$key];
            $choices = match ($key) {
                'status' => array_map(fn (SerialNumberStatus $status) => ['value' => $status->value, 'label' => __('item.serial_status.'.$status->value), 'icon' => SerialPresentation::icon($status)], SerialNumberStatus::cases()),
                'item_id' => Item::query()->forOrganization($org)->whereKey(array_values(array_unique([...array_keys($values), ...($selected === null ? [] : [$selected])])))->orderByTranslation('name')->orderBy('id')->get(['id', 'organization_id', 'name', 'translations', 'image'])->map(fn (Item $item) => ['value' => $item->id, 'label' => $item->translated_name, 'icon' => 'package', 'image' => $this->media->url($item, 'image')])->all(),
                'location_type' => array_map(fn ($type) => ['value' => $type, 'label' => __('serial_number.location_'.$type), 'icon' => InventoryIcons::for($type)], ['unassigned', ...SerialAccess::locations($permissions)]),
                'has_image' => [['value' => 'yes', 'label' => __('serial_number.with_image'), 'icon' => 'image'], ['value' => 'no', 'label' => __('serial_number.without_image'), 'icon' => 'image-off']],
            };
            $counts += DirectoryRelationFacets::prefixedCounts($values, $key, $selected);
            $options[$key] = DirectoryRelationFacets::options($choices, $values, $selected, $key);
            $caps[$key] = $options[$key] !== [];
        }

        return $this->schema->build('serial-numbers', $caps, $counts, $options);
    }
}
