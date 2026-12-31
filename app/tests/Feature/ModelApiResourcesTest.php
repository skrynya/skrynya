<?php

use App\Models\Floor\Floor;
use App\Models\General;
use App\Models\Items;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\Container;
use Illuminate\Database\Eloquent\Collection;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\ResourceFields;

it('resolves the package resource and declares the same compact and detail fields on application models', function (string $model, string $compact, string $detail) {
    expect((new $model)->toResource())->toBeInstanceOf(AttributeResource::class);
    $fields = ResourceFields::forModel($model);
    expect(collect($fields)->reject(fn ($field) => $field->detail)->pluck('name')->all())->toBe(explode(' ', $compact))
        ->and(collect($fields)->filter(fn ($field) => $field->detail)->pluck('name')->all())->toBe($detail === '' ? [] : explode(' ', $detail));
})->with([
    [Location::class, 'id organization_id name translated_name code type icon location is_active image image_header', 'description translated_description translations created_at updated_at'],
    [Floor::class, 'id organization_id location_id floor_number display_label name image image_header', 'translations created_at updated_at'],
    [Room::class, 'id organization_id floor_id room_number friendly_name name icon is_active is_default image image_header', 'url description translated_description dimension translations created_at updated_at'],
    [Container::class, 'id organization_id name friendly_name code is_active order_number container_type_id image image_header', 'parent dimension translations created_at updated_at'],
    [General\Country::class, 'id name translated_name code iso3 numeric_code phone_code capital translated_capital is_active', 'translations'],
    [General\Currency::class, 'id name translated_name code sign icon', 'translations'],
    [General\Icon::class, 'id name', ''],
    [General\UnitOfMeasurement::class, 'id name translated_name short_name translated_short_name icon unit_of_measurement_type_id allows_fractional_quantity', 'translations'],
    [General\UnitOfMeasurementType::class, 'id name translated_name code description translated_description icon color is_active', 'translations'],
    [General\Person::class, 'id name image', 'first_name middle_name last_name translations'],
    [Items\ItemCollection::class, 'id name code icon color image is_active items_count', 'description image_header base_name translations'],
    [Items\Brand::class, 'id organization_id name icon color image', 'base_name translations category_ids'],
    [Items\Category::class, 'id organization_id name icon image parent_id', 'base_name translations brand_ids custom_attribute_ids'],
    [Items\Tag::class, 'id organization_id name icon color', 'base_name translations custom_attribute_ids'],
    [Items\Item::class, 'id organization_id name icon ean total_quantity bundle_mode variant_group_id image image_header brand_id item_type_id country_id unit_of_measurement_id', 'base_name description translated_description dimension expires_at batch_number translations category_ids tag_ids'],
    [Items\CustomAttribute::class, 'id organization_id name code type icon is_active is_required is_filterable is_searchable is_global sort_order', 'base_name description translated_description default_value unit_of_measurement_id min max step options translations category_ids tag_ids item_type_ids'],
    [PrintTemplate::class, 'id name description entity_types printer_type sheet_template thermal_roll_size color_schema barcode_type options items_config is_default is_system', ''],
]);

it('includes related IDs only if explicitly loaded and never resolves the relationship in compact resources', function () {
    $brand = new Items\Brand;
    $brand->forceFill(['id' => 11, 'organization_id' => 1, 'name' => 'Brand']);
    $category = new Items\Category;
    $category->forceFill(['id' => 12, 'organization_id' => 1, 'name' => 'Category']);
    expect($brand->toResource()->withDetails()->resolve())->not->toHaveKey('category_ids');
    $brand->setRelation('categories', new Collection([$category]));
    expect($brand->toResource()->resolve())->not->toHaveKey('category_ids')
        ->and($brand->toResource()->withDetails()->resolve()['category_ids'])->toBe([12]);
    $brand->setRelation('categories', new Collection);
    expect($brand->toResource()->withDetails()->resolve()['category_ids'])->toBe([]);
});
