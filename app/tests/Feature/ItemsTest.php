<?php

use App\Models\Floor\Floor;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Items\Tag;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\User;
use App\Services\Items\ItemAttributeValues;
use App\Services\Items\ItemStock;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function itemOwner(): array
{
    $names = ['items.view', 'items.create', 'items.edit', 'items.delete', 'brands.view', 'categories.view', 'tags.view', 'item_types.view', 'custom_attributes.view', 'serial_numbers.view', 'serial_numbers.create', 'serial_numbers.delete', 'serial_numbers.edit'];
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Items organization']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

it('creates and edits inventory items with localized search, GTIN, dimensions and typed attributes', function () {
    [$user, $org] = itemOwner();
    $this->actingAs($user);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Acme']);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $brand->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Weight', 'code' => 'weight', 'type' => 'number', 'is_active' => true, 'is_searchable' => true]);
    $base = '/items/'.$org->id;
    $this->post($base, ['name' => 'Hammer', 'brand_id' => $brand->id, 'category_ids' => [$category->id], 'ean' => '4006381333931', 'total_quantity' => '2.5000', 'dimension' => ['width' => 10, 'unit' => 'cm'], 'attribute__weight' => '2.5', 'translations' => ['uk' => ['name' => 'Молоток']]])->assertSessionHasNoErrors();
    $item = Item::sole();
    expect((string) $item->ean)->toBe('4006381333931')->and($item->total_quantity)->toBe('2.5000')->and($item->getExtraArray()['weight'])->toEqual(2.5)->and($item->categories()->count())->toBe(1);
    $this->get($base.'?search=Молоток')->assertOk()->assertInertia(fn (Assert $page) => $page->component('items/Index')->where('records.total', 1)->where('records.data.0.id', $item->id));
    $this->get($base.'/'.$item->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('items/Show')->where('record.id', $item->id));
    $this->patchJson($base.'/'.$item->id, ['ean' => '4006381333932'])->assertUnprocessable();
    $this->patchJson($base.'/'.$item->id, ['dimension' => ['width' => -1, 'unit' => 'cm']])->assertUnprocessable();
    $origin = url($base.'?sort=newest');
    $this->from($origin)->patch($base.'/'.$item->id, ['name' => 'New hammer'])->assertSessionHasNoErrors()->assertRedirect($origin);
    expect($item->fresh()->getExtraArray()['weight'])->toEqual(2.5)->and($item->categories()->count())->toBe(1);
});

it('provides the authorized brand icon, color and private logo on item cards and details', function () {
    [$user, $org] = itemOwner();
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Acme', 'color' => '#445566', 'icon' => 'award']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool', 'brand_id' => $brand->id]);
    $base = '/items/'.$org->id.'/'.$item->id;
    $this->actingAs($user)->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('record.brand', 'Acme')->where('record.brandAvatar.icon', 'award')
        ->where('record.brandAvatar.color', '#445566')->where('record.brandAvatar.image', null));
    $this->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.brand', 'Acme')->where('records.data.0.brandAvatar.icon', 'award')
        ->where('records.data.0.brandAvatar.color', '#445566')->where('records.data.0.brandAvatar.image', null)
        ->where('filterGroups', fn ($groups) => collect($groups)->firstWhere('key', 'brand_id')['options'][1]['colorMode'] === 'icon'
            && collect($groups)->firstWhere('key', 'brand_id')['options'][1]['color'] === '#445566'
            && collect($groups)->firstWhere('key', 'brand_id')['options'][1]['image'] === null));
    $brand->update(['image' => 'inventory/brands/'.$org->id.'/'.$brand->id.'/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp']);
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('record.brandAvatar.image', fn ($image) => str_starts_with($image, '/brands/'.$org->id.'/'.$brand->id.'/images/image')));
    $this->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.brandAvatar.image', fn ($image) => str_starts_with($image, '/brands/'.$org->id.'/'.$brand->id.'/images/image'))
        ->where('filterGroups', fn ($groups) => str_starts_with(collect($groups)->firstWhere('key', 'brand_id')['options'][1]['image'], '/brands/'.$org->id.'/'.$brand->id.'/images/image')));
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'items.view')->pluck('id'));
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('record.brand', null)->where('record.brandAvatar', null));
    $this->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.data.0.brand', null)->where('records.data.0.brandAvatar', null)
        ->where('filterGroups', fn ($groups) => ! collect($groups)->contains('key', 'brand_id')));
});

it('passes country flag codes for item classification and country attributes', function () {
    [$user, $org] = itemOwner();
    $country = Country::create(['code' => 'UA', 'name' => 'Ukraine']);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Origin', 'code' => 'origin', 'type' => 'country', 'is_active' => true]);
    $this->actingAs($user)->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', function ($fields) use ($country) {
            $countryField = collect($fields)->firstWhere('key', 'country_id');
            $brandField = collect($fields)->firstWhere('key', 'brand_id');
            $originField = collect($fields)->firstWhere('key', 'attribute__origin');

            return $countryField['props']['optionAvatarFallback'] === 'globe'
                && $countryField['props']['searchable'] === true
                && $brandField['props']['searchable'] === true
                && $originField['props']['searchable'] === true
                && collect($countryField['props']['optionAvatars'])->firstWhere('value', $country->id)['flag'] === 'UA'
                && $originField['props']['optionAvatarFallback'] === 'globe'
                && collect($originField['props']['optionAvatars'])->firstWhere('value', 'UA')['flag'] === 'UA';
        }));
});

it('localizes country facets and item details while retaining country filter values', function () {
    [$user, $org] = itemOwner();
    $user->setExtraKey('locale', 'uk')->save();
    $country = Country::create(['code' => 'IL', 'name' => 'Israel', 'translations' => ['uk' => ['name' => 'Ізраїль']]]);
    Country::create(['code' => 'UA', 'name' => 'Ukraine', 'translations' => ['uk' => ['name' => 'Україна']]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Origin', 'code' => 'origin', 'type' => 'country', 'is_active' => true, 'is_filterable' => true]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Example', 'country_id' => $country->id, 'extra' => ['origin' => 'IL']]);
    $base = '/items/'.$org->id;
    $this->actingAs($user)->get($base.'?attribute__origin=IL')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 1)
        ->where('filterGroups', function ($groups) use ($country) {
            $standard = collect(collect($groups)->firstWhere('key', 'country_id')['options'])->firstWhere('value', $country->id);
            $custom = collect(collect($groups)->firstWhere('key', 'attribute__origin')['options'])->firstWhere('value', 'IL');

            return $standard['label'] === 'Ізраїль' && $standard['flag'] === 'IL' && $standard['count'] === 1
                && $custom['label'] === 'Ізраїль' && $custom['flag'] === 'IL' && $custom['count'] === 1;
        }));
    $this->get($base.'?attribute__origin=UA')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 0)->where('filterGroups', function ($groups) {
            $selected = collect(collect($groups)->firstWhere('key', 'attribute__origin')['options'])->firstWhere('value', 'UA');

            return $selected['label'] === 'Україна' && $selected['flag'] === 'UA' && $selected['count'] === 0;
        }));
    // The display is independent of edit permissions.
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['items.view', 'custom_attributes.view'])->pluck('id'));
    $this->get($base.'/'.$item->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canEdit', false)
        ->where('record.country', 'Ізраїль')->where('record.countryFlag', 'IL')
        ->where('record.attributes.0.value', 'IL')
        ->where('record.attributes.0.displayValue', 'Ізраїль')
        ->where('record.attributes.0.flag', 'IL'));
});

it('localizes saved choice values and permits explicit manual attributes without changing automatic scopes', function () {
    [$user, $org] = itemOwner();
    $user->setExtraKey('locale', 'uk')->save();
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Other category']);
    $colour = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Colour', 'code' => 'colour', 'type' => 'select', 'options' => ['Grey', 'Black'], 'translations' => ['uk' => ['name' => 'Колір', 'options' => ['Grey' => 'Сірий', 'Black' => 'Чорний']]], 'is_required' => true]);
    $colour->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    $materials = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Materials', 'code' => 'materials', 'type' => 'multi_select', 'options' => ['Steel', 'Cotton'], 'translations' => ['uk' => ['options' => ['Steel' => 'Сталь', 'Cotton' => 'Бавовна']]]]);
    $currency = Currency::create(['code' => 'UAH', 'name' => 'Hryvnia', 'translations' => ['uk' => ['name' => 'Гривня']]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Currency', 'code' => 'settlement', 'type' => 'currency']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool', 'total_quantity' => 2, 'extra' => ['materials' => ['Steel', 'Cotton'], 'settlement' => $currency->code]]);
    $base = '/items/'.$org->id.'/'.$item->id;
    $this->actingAs($user)->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('manualAttributeFields', fn ($fields) => collect($fields)->contains(fn ($field) => $field['key'] === 'attribute__colour' && $field['props']['attributeId'] === $colour->id))
        ->where('record.manualAttributeIds', [])
        ->where('record.attributes', function ($attributes) {
            $byCode = collect($attributes)->keyBy('code');

            return $byCode['materials']['displayValue'] === 'Сталь, Бавовна' && $byCode['materials']['value'] === ['Steel', 'Cotton']
                && $byCode['settlement']['displayValue'] === 'Гривня (UAH)';
        }));
    $this->patchJson($base, ['attribute__colour' => 'Grey'])->assertUnprocessable()->assertJsonValidationErrors('attribute__colour');
    $this->patchJson($base, ['manual_attribute_ids' => [$colour->id], 'attribute__colour' => 'Invalid'])->assertUnprocessable();
    $this->patchJson($base, ['manual_attribute_ids' => [$colour->id]])->assertUnprocessable();
    $this->patch($base, ['manual_attribute_ids' => [$colour->id], 'attribute__colour' => 'Grey'])->assertSessionHasNoErrors();
    expect($item->refresh()->getExtraKey('colour'))->toBe('Grey')
        ->and(ItemAttributeValues::manualIds($item))->toBe([$colour->id])
        ->and($item->categories()->count())->toBe(0);
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('record.manualAttributeIds', [$colour->id])
        ->where('record.attributes', function ($attributes) {
            $selected = collect($attributes)->firstWhere('code', 'colour');

            return $selected['displayValue'] === 'Сірий' && $selected['value'] === 'Grey';
        }));
    $this->patch($base, ['attribute__colour' => 'Black'])->assertSessionHasNoErrors();
    $this->patch($base, ['name' => 'Updated'])->assertSessionHasNoErrors();
    expect($item->refresh()->getExtraKey('colour'))->toBe('Black')->and($item->total_quantity)->toBe('2.0000');
    $foreignOrg = app(OrganizationWriter::class)->create(User::factory()->create(), ['name' => 'Other']);
    $foreign = CustomAttribute::forceCreate(['organization_id' => $foreignOrg->id, 'name' => 'Foreign', 'code' => 'foreign', 'type' => 'text']);
    $this->patchJson($base, ['manual_attribute_ids' => [$foreign->id], 'attribute__foreign' => 'value'])->assertUnprocessable();
    $this->patch($base, ['attribute__colour' => null])->assertSessionHasNoErrors();
    expect(ItemAttributeValues::manualIds($item->refresh()))->toBe([]);
    $this->patchJson($base, ['attribute__colour' => 'Grey'])->assertUnprocessable();

    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items/'.$item->id;
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $this->patchJson($api, ['manual_attribute_ids' => [$colour->id], 'attributes' => ['colour' => 'Grey']])->assertOk();
    $response = $this->getJson($api)->assertOk()->assertJsonPath('data.attributes.colour', 'Grey')->assertJsonPath('data.manual_attribute_ids.0', $colour->id);
    ApiContractShape::assert($response, '/organizations/{organization}/items/{item}');
});

it('searches translated selected attribute values on web and API without matching unselected options or private definitions', function () {
    [$user, $org] = itemOwner();
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $material = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'select', 'options' => ['Copper', 'Steel', 'Percent', 'Plain'], 'translations' => ['uk' => ['options' => ['Copper' => 'Мідь', 'Steel' => 'Сталь', 'Percent' => '100%', 'Plain' => '100X']]]]);
    $material->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Composition', 'code' => 'composition', 'type' => 'multi_select', 'options' => ['Copper', 'Steel'], 'translations' => ['options' => ['uk' => ['Copper' => 'Мідь', 'Steel' => 'Сталь']]]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Hidden', 'code' => 'hidden', 'type' => 'select', 'options' => ['Copper'], 'is_searchable' => false, 'translations' => ['uk' => ['options' => ['Copper' => 'Мідь']]]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Inactive', 'code' => 'inactive', 'type' => 'select', 'options' => ['Copper'], 'is_active' => false, 'translations' => ['uk' => ['options' => ['Copper' => 'Мідь']]]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Origin', 'code' => 'origin', 'type' => 'country']);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Currency', 'code' => 'money', 'type' => 'currency']);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Confirmed', 'code' => 'confirmed', 'type' => 'boolean']);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Legacy choice', 'code' => 'legacy_choice', 'type' => 'multi_select', 'options' => ['Amber', 'Jade'], 'translations' => ['options' => ['uk' => ['Amber' => 'Бурштин', 'Jade' => 'Нефрит']]]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Reserved batch', 'code' => 'batch_number', 'type' => 'text']);
    Country::create(['code' => 'IL', 'name' => 'Israel', 'capital' => 'Jerusalem', 'translations' => ['uk' => ['name' => 'Ізраїль']]]);
    Currency::create(['code' => 'UAH', 'name' => 'Hryvnia', 'translations' => ['uk' => ['name' => 'Гривня']]]);
    $item = fn (string $name, array $extra) => Item::forceCreate(['organization_id' => $org->id, 'name' => $name, 'extra' => $extra]);
    $copper = $item('Cable', []);
    $base = '/items/'.$org->id;
    $this->actingAs($user)->patch($base.'/'.$copper->id, ['manual_attribute_ids' => [$material->id], 'attribute__material' => 'Copper'])->assertSessionHasNoErrors();
    $alloy = $item('Compound', ['composition' => ['Copper', 'Steel']]);
    $item('Steel tool', ['material' => 'Steel']);
    $item('Not searchable', ['hidden' => 'Copper']);
    $item('Inactive attribute', ['inactive' => 'Copper']);
    $item('Malformed legacy', ['composition' => ['key' => 'Copper']]);
    $percent = $item('Percent item', ['material' => 'Percent']);
    $item('Plain item', ['material' => 'Plain']);
    $reference = $item('Reference item', ['origin' => 'IL', 'money' => 'UAH', 'confirmed' => true]);
    $legacy = $item('Legacy option', ['legacy_choice' => 'Amber']);
    $item('Reserved value', ['batch_number' => 'HiddenReservedValue']);
    $other = app(OrganizationWriter::class)->create(User::factory()->create(), ['name' => 'Foreign']);
    Item::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign item', 'extra' => ['material' => 'Copper']]);
    $search = function (string $term, array $ids) use ($base) {
        $this->get($base.'?'.http_build_query(['search' => $term]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('records.total', count($ids))
            ->where('records.data', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all() === collect($ids)->sort()->values()->all()));
    };
    $search('мідь', [$copper->id, $alloy->id]);
    $search('100%', [$percent->id]);
    $search('Ізраїль', [$reference->id]);
    $search('Гривня', [$reference->id]);
    $search('так', [$reference->id]);
    $search('Бурштин', [$legacy->id]);
    $search('Нефрит', []);
    $search('Jerusalem', []);
    $search('HiddenReservedValue', []);
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $this->getJson($api.'?'.http_build_query(['search' => 'мідь']))->assertOk()->assertJsonPath('pagination.total', 2);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'items.view')->pluck('id'));
    $this->getJson($api.'?'.http_build_query(['search' => 'мідь']))->assertOk()->assertJsonPath('pagination.total', 0);
});

it('uses the configured icon for each measurement unit in item forms and facets', function () {
    [$user, $org] = itemOwner();
    $mass = UnitOfMeasurement::create(['name' => 'Kilogram', 'short_name' => 'kg', 'unit_type' => 'mass', 'icon' => 'scale']);
    $volume = UnitOfMeasurement::create(['name' => 'Liter', 'short_name' => 'l', 'unit_type' => 'volume', 'icon' => 'droplet']);
    $fallback = UnitOfMeasurement::create(['name' => 'Custom', 'unit_type' => 'quantity']);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Flour', 'unit_of_measurement_id' => $mass->id]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Water', 'unit_of_measurement_id' => $volume->id]);
    $this->actingAs($user)->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', function ($fields) use ($mass, $volume, $fallback) {
            $avatars = collect(collect($fields)->firstWhere('key', 'unit_of_measurement_id')['props']['optionAvatars'])->pluck('icon', 'value');

            return $avatars[$mass->id] === 'scale' && $avatars[$volume->id] === 'droplet' && $avatars[$fallback->id] === 'ruler';
        })->where('filterGroups', function ($groups) use ($mass, $volume) {
            $icons = collect(collect($groups)->firstWhere('key', 'unit_of_measurement_id')['options'])->pluck('icon', 'value');

            return $icons[$mass->id] === 'scale' && $icons[$volume->id] === 'droplet';
        }));
});

it('excludes unsupported item types from creation but preserves existing types for editing', function () {
    [$user, $org] = itemOwner();
    $common = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Common', 'code' => 'common']);
    $bundle = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Bundle', 'code' => 'bundle', 'extra' => ['supports_bundle_components' => true]]);
    $inactive = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Inactive', 'code' => 'inactive', 'extra' => ['is_active' => false]]);
    $variant = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Variant', 'code' => 'variant', 'extra' => ['requires_parent' => true]]);
    $this->actingAs($user)->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', fn ($fields) => collect(collect($fields)->firstWhere('key', 'item_type_id')['options'])->pluck('value')->all() === [$bundle->id, $common->id])
        ->where('formSchemas.edit.fields', function ($fields) use ($bundle, $inactive, $variant) {
            $field = collect($fields)->firstWhere('key', 'item_type_id');

            return $field['props']['hideDisabledOptions'] === true && ! collect($field['options'])->firstWhere('value', $bundle->id)['disabled'] && collect($field['options'])->firstWhere('value', $inactive->id)['disabled'] && collect($field['options'])->firstWhere('value', $variant->id)['disabled'];
        }));
    $this->postJson('/items/'.$org->id, ['name' => 'New variant', 'item_type_id' => $variant->id])->assertUnprocessable()->assertJsonValidationErrors('item_type_id');
    expect(ItemType::query()->whereKey($bundle->id)->exists())->toBeTrue();
});

it('creates a variant family from the web and exposes its independent members through mobile API', function () {
    [$user, $org] = itemOwner();
    $axis = CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Color', 'code' => 'colour', 'type' => 'text', 'is_active' => true]);
    $this->actingAs($user);
    $base = '/items/'.$org->id;
    $this->post($base, ['name' => 'Red cable', 'total_quantity' => '2', 'attribute__colour' => 'red'])->assertSessionHasNoErrors();
    $red = Item::sole();
    $this->patch($base.'/'.$red->id.'/variant-group', ['name' => 'Cables', 'axis_ids' => [$axis->id]])->assertSessionHasNoErrors();
    $red->refresh();
    $this->get($base.'/'.$red->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('variantGroup.name', 'Cables')->where('variantGroup.variants.0.id', $red->id)->where('canManageVariants', true));
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    ApiContractShape::assert($this->getJson($api.'/'.$red->id.'/variant-options')->assertOk()->assertJsonPath('groups.0.id', $red->variant_group_id), '/organizations/{organization}/items/{item}/variant-options');
    $blue = $this->postJson($api, ['name' => 'Blue cable', 'total_quantity' => '3', 'variant_group_id' => $red->variant_group_id, 'attributes' => ['colour' => 'blue']])->assertCreated()->assertJsonPath('data.variant_group_id', $red->variant_group_id);
    ApiContractShape::assert($this->getJson($api.'/'.$red->id.'/variant-group')->assertOk()->assertJsonCount(2, 'data.variants'), '/organizations/{organization}/items/{item}/variant-group');
    $this->postJson($api, ['name' => 'Duplicate', 'variant_group_id' => $red->variant_group_id, 'attributes' => ['colour' => 'red']])->assertUnprocessable();
    expect(Item::query()->where('organization_id', $org->id)->count())->toBe(2)->and($red->fresh()->total_quantity)->toBe('2.0000');
    ApiContractShape::assert($this->patchJson($api.'/'.$blue->json('data.id').'/variant-group', ['group_id' => null])->assertOk()->assertJsonPath('data', null), '/organizations/{organization}/items/{item}/variant-group', 'patch');
});

it('returns effective bundle quantities through catalog filtering, ordering and mobile endpoints', function () {
    [$user, $org] = itemOwner();
    $bundleType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Bundle', 'code' => 'bundle', 'extra' => ['supports_bundle_components' => true]]);
    $part = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Battery', 'total_quantity' => '5']);
    $this->actingAs($user);
    $base = '/items/'.$org->id;
    $this->post($base, ['name' => 'Kit', 'item_type_id' => $bundleType->id])->assertSessionHasNoErrors();
    $bundle = Item::query()->where('name', 'Kit')->sole();
    expect($bundle->bundle_mode)->toBe('virtual')->and($bundle->total_quantity)->toBe('0.0000');
    $this->patch($base.'/'.$bundle->id.'/bundle', ['components' => [['item_id' => $part->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
    $this->get($base.'?stock=available&sort=quantity-asc')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 2)->where('records.data.0.id', $bundle->id)->where('records.data.0.quantity', '2.0000'));
    $this->get($base.'/'.$bundle->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('bundle.available', 2)->where('record.quantity', '2.0000')->where('canPlace', false));
    $this->patchJson($base.'/'.$bundle->id, ['total_quantity' => 9])->assertUnprocessable()->assertJsonValidationErrors('total_quantity');
    $token = $user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken;
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->withToken($token);
    ApiContractShape::assert($this->getJson($api.'/'.$bundle->id.'/bundle')->assertOk()->assertJsonPath('data.available', 2), '/organizations/{organization}/items/{item}/bundle');
    ApiContractShape::assert($this->getJson($api.'/'.$bundle->id.'/bundle/choices?search=Battery')->assertOk()->assertJsonPath('data.0.id', $part->id), '/organizations/{organization}/items/{item}/bundle/choices');
    ApiContractShape::assert($this->getJson($api.'?stock=available&sort=quantity-asc')->assertOk()->assertJsonPath('data.0.total_quantity', '2.0000'), '/organizations/{organization}/items');
    ApiContractShape::assert($this->getJson($api.'/'.$bundle->id)->assertOk()->assertJsonPath('data.bundle_mode', 'virtual')->assertJsonPath('data.total_quantity', '2.0000'), '/organizations/{organization}/items/{item}');
});

it('assembles, places and disassembles a physical bundle using exact serial identities through web and API', function () {
    [$user, $org] = itemOwner();
    foreach (['locations.view', 'floors.view', 'rooms.view', 'rooms.edit'] as $name) {
        $permission = OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $org->roles()->firstOrFail()->permissions()->syncWithoutDetaching([$permission->id]);
    }
    $bundleType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Bundle', 'code' => 'bundle', 'extra' => ['supports_bundle_components' => true]]);
    $serialType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Warehouse', 'code' => 'warehouse', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Room', 'url' => 'room-one', 'icon' => 'house']);
    $this->actingAs($user);
    $base = '/items/'.$org->id;
    $this->post($base, ['name' => 'Drill', 'item_type_id' => $serialType->id, 'serial_number' => 'SER-1'])->assertSessionHasNoErrors();
    $drill = Item::query()->where('name', 'Drill')->sole();
    $serial = $drill->serialNumbers()->sole();
    $this->post($base, ['name' => 'Kit', 'item_type_id' => $bundleType->id, 'bundle_mode' => 'physical'])->assertSessionHasNoErrors();
    $kit = Item::query()->where('name', 'Kit')->sole();
    $this->patch($base.'/'.$kit->id.'/bundle', ['components' => [['item_id' => $drill->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
    $this->get($base.'/'.$kit->id.'/bundle/serial-choices?component_id='.$drill->id)->assertOk()->assertJsonPath('data.0.id', $serial->id);
    $this->post($base.'/'.$kit->id.'/bundle/assemble', ['quantity' => 1, 'serial_ids' => [$serial->id]])->assertSessionHasNoErrors();
    $instance = $kit->bundleInstances()->sole();
    expect($drill->fresh()->total_quantity)->toBe('0.0000')->and($serial->fresh()->bundle_instance_id)->toBe($instance->id);
    $this->postJson($base.'/'.$kit->id.'/rooms', ['room_id' => $room->id, 'quantity' => 1])->assertUnprocessable()->assertJsonValidationErrors('bundle_instance_id');
    $this->post($base.'/'.$kit->id.'/rooms', ['room_id' => $room->id, 'quantity' => 1, 'bundle_instance_id' => $instance->id])->assertSessionHasNoErrors();
    $placement = $kit->rooms()->sole()->pivot->id;
    $this->postJson($base.'/'.$kit->id.'/bundle/disassemble', ['quantity' => 1, 'instance_id' => $instance->id])->assertUnprocessable();
    $this->get($base.'/'.$kit->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('bundle.instances.0.placed', true)->where('rooms.0.bundleInstanceId', $instance->id));
    $token = $user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken;
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->withToken($token);
    ApiContractShape::assert($this->getJson($api.'/'.$kit->id.'/bundle')->assertOk()->assertJsonPath('data.instances.0.serials.0.serial_number', 'SER-1'), '/organizations/{organization}/items/{item}/bundle');
    ApiContractShape::assert($this->getJson($api.'/'.$drill->id.'/serials')->assertOk()->assertJsonPath('data.0.status', 'bundled'), '/organizations/{organization}/items/{item}/serials');
    ApiContractShape::assert($this->getJson($api.'/'.$kit->id.'/rooms')->assertOk()->assertJsonPath('data.0.bundle_instance_id', $instance->id), '/organizations/{organization}/items/{item}/rooms');
    $this->deleteJson($api.'/'.$kit->id.'/rooms/'.$placement)->assertNoContent();
    $this->postJson($api.'/'.$kit->id.'/bundle/disassemble', ['quantity' => 1, 'instance_id' => $instance->id])->assertNoContent();
    expect($drill->fresh()->total_quantity)->toBe('1.0000')->and($serial->fresh()->bundle_instance_id)->toBeNull();
});

it('omits the tag selector from item forms until the organization has tags', function () {
    [$user, $org] = itemOwner();
    [, $other] = itemOwner();
    Tag::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign']);
    $this->actingAs($user);
    $base = '/items/'.$org->id;
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', fn ($fields) => ! collect($fields)->contains('key', 'tag_ids'))
        ->where('formSchemas.edit.fields', fn ($fields) => ! collect($fields)->contains('key', 'tag_ids')));
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Useful']);
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', fn ($fields) => collect(collect($fields)->firstWhere('key', 'tag_ids')['options'])->pluck('value')->all() === [$tag->id])
        ->where('formSchemas.edit.fields', fn ($fields) => collect(collect($fields)->firstWhere('key', 'tag_ids')['options'])->pluck('value')->all() === [$tag->id]));
    $this->post($base, ['name' => 'Tagged', 'tag_ids' => [$tag->id]])->assertSessionHasNoErrors();
    expect(Item::sole()->tags()->pluck('tags.id')->all())->toBe([$tag->id]);
});

it('rejects foreign references and supports mobile API CRUD without web props', function () {
    [$user,$org] = itemOwner();
    [, $foreign] = itemOwner();
    $brand = Brand::forceCreate(['organization_id' => $foreign->id, 'name' => 'Foreign']);
    $token = $user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken;
    $this->withToken($token);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->postJson($base, ['name' => 'Test', 'brand_id' => $brand->id])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    $response = $this->postJson($base, ['name' => 'Test', 'total_quantity' => '3'])->assertCreated()->assertJsonPath('data.total_quantity', '3.0000')->assertJsonMissingPath('formSchemas');
    $id = $response->json('data.id');
    ApiContractShape::assert($this->getJson($base)->assertOk()->assertJsonPath('pagination.total', 1), '/organizations/{organization}/items');
    ApiContractShape::assert($this->getJson($base.'/'.$id)->assertOk(), '/organizations/{organization}/items/{item}');
    $this->patchJson($base.'/'.$id, ['description' => 'Updated'])->assertOk()->assertJsonPath('data.description', 'Updated');
    $this->getJson('http://api.skrynya.test/api/v1/organizations/'.$foreign->id.'/items')->assertNotFound();
    $this->deleteJson($base.'/'.$id)->assertNoContent();
});

it('validates quantity using the chosen unit before the item type fallback', function () {
    [$user, $org] = itemOwner();
    $this->actingAs($user);
    $box = UnitOfMeasurement::create(['name' => 'Box', 'unit_type' => 'quantity']);
    $metre = UnitOfMeasurement::create(['name' => 'Metre', 'unit_type' => 'dimension']);
    $explicit = UnitOfMeasurement::create(['name' => 'Partial package', 'unit_type' => 'quantity', 'allows_fractional_quantity' => true]);
    $regular = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Regular', 'code' => 'regular', 'extra' => ['allows_fractional_quantity' => false]]);
    $base = '/items/'.$org->id;
    $this->postJson($base, ['name' => 'Partial box', 'unit_of_measurement_id' => $box->id, 'total_quantity' => '0.3'])->assertUnprocessable()->assertJsonValidationErrors('total_quantity');
    $this->post($base, ['name' => 'Cable', 'unit_of_measurement_id' => $metre->id, 'item_type_id' => $regular->id, 'total_quantity' => '0.3'])->assertSessionHasNoErrors();
    $item = Item::sole();
    expect($item->total_quantity)->toBe('0.3000');
    $this->patchJson($base.'/'.$item->id, ['unit_of_measurement_id' => $box->id])->assertUnprocessable()->assertJsonValidationErrors('total_quantity');
    expect($item->fresh()->unit_of_measurement_id)->toBe($metre->id);
    $this->patch($base.'/'.$item->id, ['unit_of_measurement_id' => $explicit->id])->assertSessionHasNoErrors();
    expect($item->fresh()->total_quantity)->toBe('0.3000');
});

it('creates serialized inventory with its initial serial and does not permit inconsistent quantity changes', function () {
    [$user,$org] = itemOwner();
    $this->actingAs($user);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serialized', 'extra' => ['requires_serial_number' => true]]);
    $base = '/items/'.$org->id;
    $this->post($base, ['name' => 'Device', 'item_type_id' => $type->id, 'serial_number' => 'ABC'])->assertSessionHasNoErrors();
    $item = Item::sole();
    expect($item->total_quantity)->toBe('1.0000')->and($item->serialNumbers()->sole()->serial_number)->toBe('ABC');
    $this->patchJson($base.'/'.$item->id, ['total_quantity' => 2])->assertUnprocessable();
    $this->post($base.'/'.$item->id.'/serials', ['serial_number' => 'DEF'])->assertSessionHasNoErrors();
    expect($item->fresh()->total_quantity)->toBe('2.0000');
    $serial = $item->serialNumbers()->where('serial_number', 'DEF')->sole();
    $this->delete($base.'/'.$item->id.'/serials/'.$serial->id)->assertSessionHasNoErrors();
    expect($item->fresh()->total_quantity)->toBe('1.0000');
});

it('places and removes inventory in rooms without overallocating stock', function () {
    [$user, $org] = itemOwner();
    foreach (['locations.view', 'floors.view', 'rooms.view', 'rooms.edit'] as $name) {
        $permission = OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $org->roles()->firstOrFail()->permissions()->syncWithoutDetaching([$permission->id]);
    }
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Warehouse', 'code' => 'warehouse', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Room', 'url' => 'room-1', 'icon' => 'house']);
    $box = UnitOfMeasurement::create(['name' => 'Box', 'unit_type' => 'quantity']);
    $metre = UnitOfMeasurement::create(['name' => 'Metre', 'unit_type' => 'dimension']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Widget', 'total_quantity' => '3', 'unit_of_measurement_id' => $box->id]);
    $this->actingAs($user);
    $base = '/items/'.$org->id.'/'.$item->id;
    $this->postJson($base.'/rooms', ['room_id' => $room->id, 'quantity' => '0.3'])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->post($base.'/rooms', ['room_id' => $room->id, 'quantity' => '2'])->assertSessionHasNoErrors();
    $this->postJson($base.'/rooms', ['room_id' => $room->id, 'quantity' => '4'])->assertUnprocessable();
    $this->patchJson($base, ['total_quantity' => '1'])->assertUnprocessable();
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->where('rooms.0.id', $room->id)->where('canPlace', true)->where('allowsFractionalQuantity', false));
    $this->patch($base, ['unit_of_measurement_id' => $metre->id])->assertSessionHasNoErrors();
    $this->post($base.'/rooms', ['room_id' => $room->id, 'quantity' => '0.3'])->assertSessionHasNoErrors();
    $this->patchJson($base, ['unit_of_measurement_id' => $box->id])->assertUnprocessable()->assertJsonValidationErrors('total_quantity');
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items/'.$item->id.'/rooms';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    ApiContractShape::assert($this->getJson($api)->assertOk()->assertJsonPath('data.0.room_id', $room->id), '/organizations/{organization}/items/{item}/rooms');
    $placement = $item->rooms()->firstOrFail()->pivot->id;
    $this->deleteJson($api.'/'.$placement)->assertNoContent();
    expect($item->rooms()->count())->toBe(0);
});

it('serves private gallery images only to organization members and removes files on delete', function () {
    Storage::fake('local');
    [$user,$org] = itemOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Camera']);
    $this->actingAs($user);
    $base = '/items/'.$org->id.'/'.$item->id.'/gallery';
    $image = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $source = url('/items/'.$org->id.'/'.$item->id.'?section=gallery');
    $this->from($source)->post($base, ['image' => $data])->assertSessionHasNoErrors()->assertRedirect($source);
    $path = $item->fresh()->images[0];
    Storage::disk('local')->assertExists($path);
    $this->get($base.'/'.basename($path))->assertOk()->assertHeader('Content-Type', 'image/webp');
    [$other] = itemOwner();
    $this->actingAs($other)->get($base.'/'.basename($path))->assertNotFound();
    $this->actingAs($user)->delete($base.'/'.basename($path))->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($path);
});

it('uploads multiple gallery images atomically, preserves legacy upload and enforces the total limit', function () {
    Storage::fake('local');
    [$user, $org] = itemOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Camera']);
    $image = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $base = '/items/'.$org->id.'/'.$item->id.'/gallery';
    $source = url('/items/'.$org->id.'/'.$item->id.'?section=gallery');
    $this->actingAs($user)->from($source)->post($base, ['images' => [$data, $data]])->assertSessionHasNoErrors()->assertRedirect($source);
    $initial = $item->refresh()->images;
    expect($initial)->toHaveCount(2)->and(array_unique($initial))->toHaveCount(2);
    foreach ($initial as $path) {
        Storage::disk('local')->assertExists($path);
    }
    $this->postJson($base, ['images' => [$data, 'broken']])->assertUnprocessable()->assertJsonValidationErrors('images.1');
    $this->postJson($base, ['image' => $data, 'images' => [$data]])->assertUnprocessable();
    $this->postJson($base, ['images' => array_fill(0, 11, $data)])->assertUnprocessable()->assertJsonValidationErrors('images');
    expect($item->refresh()->images)->toBe($initial)->and(Storage::disk('local')->allFiles())->toHaveCount(2);
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items/'.$item->id.'/gallery';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $this->postJson($api, ['images' => array_fill(0, 9, $data)])->assertNoContent();
    $this->postJson($api, ['image' => $data])->assertNoContent();
    ApiContractShape::assert($this->getJson($api)->assertOk()->assertJsonCount(12, 'data'), '/organizations/{organization}/items/{item}/gallery');
    $this->postJson($api, ['images' => [$data]])->assertUnprocessable();
    expect($item->refresh()->images)->toHaveCount(12)->and(Storage::disk('local')->allFiles())->toHaveCount(12);
});

it('only offers contextual custom attribute values that have results and preserves a selected zero-count value', function () {
    [$user,$org] = itemOwner();
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Material', 'code' => 'material', 'type' => 'select', 'options' => ['Steel', 'Cotton', 'Wood'], 'is_filterable' => true, 'extra' => ['option_icons' => ['Steel' => 'hammer'], 'option_colors' => ['Steel' => '#123456'], 'option_foreground_colors' => ['Steel' => '#abcdef']]]);
    CustomAttribute::forceCreate(['organization_id' => $org->id, 'name' => 'Features', 'code' => 'features', 'type' => 'multi_select', 'options' => ['Light', 'Strong'], 'is_filterable' => true]);
    $hammer = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Hammer', 'extra' => ['material' => 'Steel', 'features' => ['Strong']]]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Shirt', 'extra' => ['material' => 'Cotton', 'features' => ['Light']]]);
    $this->actingAs($user);
    $base = '/items/'.$org->id;
    $this->get($base.'?attribute__features=Strong')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('filterGroups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'attribute__material')['options'])->pluck('value')->filter()->values()->all() === ['Steel']));
    $this->get($base.'?attribute__material=Wood')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 0)->where('filterGroups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'attribute__material')['options'])->firstWhere('value', 'Wood')['count'] === 0));
    $this->getJson($base.'?attribute__unknown=test')->assertUnprocessable();
    $this->get($base.'/'.$hammer->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('record.attributes', fn ($attributes) => collect($attributes)->firstWhere('code', 'material')['displayOptions'][0] === [
            'value' => 'Steel', 'label' => 'Steel', 'icon' => 'hammer', 'color' => '#123456', 'foregroundColor' => '#abcdef',
        ])
        ->where('formSchemas.edit.fields', function ($fields) {
            $material = collect($fields)->firstWhere('key', 'attribute__material');

            return collect($material['props']['optionAvatars'])->firstWhere('value', 'Steel')['foregroundColor'] === '#abcdef';
        }));
});

it('searches the current localized brand only with brand viewing permission on web and API', function (): void {
    [$user, $org] = itemOwner();
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Apple', 'translations' => ['uk' => ['name' => 'Яблуко']]]);
    $other = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Other']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Phone', 'brand_id' => $brand->id]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Laptop', 'brand_id' => $other->id]);
    $foreign = app(OrganizationWriter::class)->create(User::factory()->create(), ['name' => 'Foreign']);
    $foreignBrand = Brand::forceCreate(['organization_id' => $foreign->id, 'name' => 'Apple']);
    Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Another phone', 'brand_id' => $foreignBrand->id]);

    $base = '/items/'.$org->id;
    $this->actingAs($user)->get($base.'?search=apple')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)
        ->where('records.data.0.id', $item->id));
    $this->get($base.'?'.http_build_query(['search' => 'фззду']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $item->id));
    $this->get($base.'?'.http_build_query(['search' => 'z,kerj']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->get($base.'?'.http_build_query(['search' => 'яблуко']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->get($base.'?'.http_build_query(['search' => 'app_e']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 0));
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $this->getJson($api.'?search=apple')->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.id', $item->id);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'items.view')->pluck('id'));
    $this->getJson($api.'?search=apple')->assertOk()->assertJsonPath('pagination.total', 0);
    $this->actingAs($user, 'web')->withoutToken()->get('http://localhost'.$base.'?search=apple')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 0));
});

it('limits selectable brands to selected categories and their ancestors without changing legacy records', function () {
    [$user, $org] = itemOwner();
    $this->actingAs($user);
    $root = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $child = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Power tools', 'parent_id' => $root->id]);
    $leaf = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Drills', 'parent_id' => $child->id]);
    $other = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Clothes']);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Root brand']);
    $childBrand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Child brand']);
    $otherBrand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Other brand']);
    $free = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Unlinked brand']);
    $brand->categories()->syncWithPivotValues([$root->id], ['organization_id' => $org->id]);
    $childBrand->categories()->syncWithPivotValues([$child->id], ['organization_id' => $org->id]);
    $otherBrand->categories()->syncWithPivotValues([$other->id], ['organization_id' => $org->id]);
    $base = '/items/'.$org->id;
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Tag']);
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', function ($fields) use ($root, $leaf, $brand, $childBrand, $other, $otherBrand) {
            $rule = collect($fields)->firstWhere('key', 'brand_id')['props']['optionAvailability'];
            $map = collect($rule['byValue']);

            return $rule['field'] === 'category_ids'
                && collect($map[$root->id])->sort()->values()->all() === [$brand->id]
                && collect($map[$leaf->id])->sort()->values()->all() === collect([$brand->id, $childBrand->id])->sort()->values()->all()
                && $map[$other->id] === [$otherBrand->id];
        })
        ->where('formSchemas.edit.fields', fn ($fields) => collect($fields)->firstWhere('key', 'brand_id')['props']['optionAvailability']['field'] === 'category_ids'));
    $this->postJson($base, ['name' => 'Missing category', 'brand_id' => $brand->id])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    $this->postJson($base, ['name' => 'Wrong brand', 'category_ids' => [$other->id], 'brand_id' => $brand->id, 'tag_ids' => [$tag->id]])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    $this->postJson($base, ['name' => 'Unlinked', 'category_ids' => [$leaf->id], 'brand_id' => $free->id])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    $this->postJson($base, ['name' => 'Child only brand', 'category_ids' => [$root->id], 'brand_id' => $childBrand->id])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    $this->post($base, ['name' => 'Drill', 'category_ids' => [$leaf->id], 'brand_id' => (string) $brand->id])->assertSessionHasNoErrors();
    $item = Item::query()->sole();
    $url = $base.'/'.$item->id;
    $this->patchJson($url, ['category_ids' => [$other->id]])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    expect($item->fresh()->brand_id)->toBe($brand->id)
        ->and($item->categories()->pluck('categories.id')->all())->toBe([$leaf->id]);
    $this->patch($url, ['category_ids' => [$leaf->id, $other->id], 'brand_id' => (string) $childBrand->id])->assertSessionHasNoErrors();
    $this->patch($url, ['category_ids' => [$other->id], 'brand_id' => $otherBrand->id])->assertSessionHasNoErrors();
    $this->patch($url, ['category_ids' => [], 'brand_id' => null])->assertSessionHasNoErrors();
    expect($item->fresh()->brand_id)->toBeNull();

    $legacy = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Old item', 'brand_id' => $free->id]);
    $this->patch($base.'/'.$legacy->id, ['name' => 'Renamed', 'category_ids' => [], 'brand_id' => (string) $free->id])->assertSessionHasNoErrors();
    expect($legacy->fresh()->brand_id)->toBe($free->id);
    $this->patchJson($base.'/'.$legacy->id, ['category_ids' => [$leaf->id]])->assertUnprocessable()->assertJsonValidationErrors('brand_id');

    $token = $user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken;
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/items';
    $this->withToken($token)->postJson($api, ['name' => 'Wrong API brand', 'category_ids' => [$other->id], 'brand_id' => $brand->id])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
    $created = $this->postJson($api, ['name' => 'Valid API brand', 'category_ids' => [$leaf->id], 'brand_id' => $brand->id])->assertCreated();
    $this->patchJson($api.'/'.$created->json('data.id'), ['category_ids' => [$other->id]])->assertUnprocessable()->assertJsonValidationErrors('brand_id');
});

it('does not disclose category-brand associations or allow brand changes without category access', function () {
    [$user, $org] = itemOwner();
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Brand']);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Private']);
    $brand->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Item']);
    $item->categories()->syncWithPivotValues([$category->id], ['organization_id' => $org->id]);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['items.view', 'items.edit', 'items.create', 'brands.view'])->pluck('id'));
    $base = '/items/'.$org->id;
    $this->actingAs($user)->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.edit.fields', function ($fields) {
            $brand = collect($fields)->firstWhere('key', 'brand_id');

            return $brand['readOnly'] && ! isset($brand['props']['optionAvailability']);
        }));
    $this->patchJson($base.'/'.$item->id, ['brand_id' => $brand->id])->assertForbidden();
});

it('places a single card item directly in a container or room without changing the persistent draft or total stock', function () {
    [$user, $org] = itemOwner();
    [, $foreign] = itemOwner();
    foreach (['locations.view', 'floors.view', 'rooms.view', 'rooms.edit', 'containers.view', 'containers.edit'] as $name) {
        $permission = OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $org->roles()->firstOrFail()->permissions()->syncWithoutDetaching([$permission->id]);
    }
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Warehouse', 'code' => 'warehouse', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Room', 'url' => 'quick-room', 'icon' => 'house']);
    Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Inactive', 'code' => 'INACTIVE', 'is_active' => false]);
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'BOX-1']);
    $other = Container::forceCreate(['organization_id' => $foreign->id, 'friendly_name' => 'Foreign', 'code' => 'FOREIGN']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool', 'total_quantity' => '5']);
    $this->actingAs($user);
    $base = '/items/'.$org->id;
    $url = $base.'/'.$item->id;
    $source = url($base.'?search=Tool');
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('quickPlacement.room', true)->where('quickPlacement.container', true)->where('canPrepareContainer', false)->where('records.data.0.canQuickPlace', true));
    $this->getJson($url.'/placement-options?destination=container')->assertOk()
        ->assertJsonPath('data.item.available', '5.0000')->assertJsonPath('data.item.eligible', true)
        ->assertJsonCount(1, 'data.destinations')->assertJsonPath('data.destinations.0.value', $box->id)->assertJsonMissingPath('data.item.card');
    $this->getJson($url.'/placement-options?destination=room')->assertOk()->assertJsonPath('data.destinations.0.value', $room->id);
    $this->from($source)->post($url.'/placement', ['destination' => 'container', 'destination_id' => $box->id, 'quantity' => '2'])->assertSessionHasNoErrors()->assertRedirect($source);
    $this->from($source)->post($url.'/placement', ['destination' => 'room', 'destination_id' => $room->id, 'quantity' => '1'])->assertSessionHasNoErrors()->assertRedirect($source);
    $this->post($url.'/placement', ['destination' => 'room', 'destination_id' => $room->id, 'quantity' => '1'])->assertSessionHasNoErrors();
    expect($item->rooms()->firstOrFail()->pivot->quantity)->toEqual('2.0000')
        ->and(ItemStock::allocated($item))->toBe('4.0000')->and($item->fresh()->total_quantity)->toBe('5.0000');
    $this->getJson($url.'/placement-options?destination=room')->assertOk()->assertJsonPath('data.item.available', '1.0000');
    $this->postJson($url.'/placement', ['destination' => 'room', 'destination_id' => $room->id, 'quantity' => '2'])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->postJson($url.'/placement', ['destination' => 'container', 'destination_id' => $other->id, 'quantity' => 1])->assertNotFound();
    expect(ItemStock::allocated($item))->toBe('4.0000');
    $this->get($source)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.data.0.canQuickPlace', true));
    $this->post($url.'/placement', ['destination' => 'container', 'destination_id' => $box->id, 'quantity' => 1])->assertSessionHasNoErrors();
    expect(ItemStock::allocated($item))->toBe('5.0000');
    $this->get($source)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.data.0.canQuickPlace', false));
    $this->getJson($url.'/placement-options?destination=container')->assertOk()->assertJsonPath('data.item.eligible', false);
    $digitalType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Digital', 'code' => 'digital', 'extra' => ['is_physical' => false]]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Digital item', 'item_type_id' => $digitalType->id, 'total_quantity' => 4]);
    $this->get($base.'?search=Digital')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.data.0.canQuickPlace', false));

    // A tracked identity must be explicit, and it must not be allocated twice.
    $serialType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $serialItem = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serial item', 'item_type_id' => $serialType->id, 'total_quantity' => '1']);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $serialItem->id, 'serial_number' => 'QUICK-1']);
    $serialUrl = $base.'/'.$serialItem->id;
    $this->getJson($serialUrl.'/placement-options?destination=container')->assertOk()->assertJsonPath('data.item.choices.0.id', $serial->id);
    $this->postJson($serialUrl.'/placement', ['destination' => 'container', 'destination_id' => $box->id, 'quantity' => 1])->assertUnprocessable();
    $this->post($serialUrl.'/placement', ['destination' => 'container', 'destination_id' => $box->id, 'quantity' => 1, 'serial_number_id' => $serial->id])->assertSessionHasNoErrors();
    expect($serial->fresh()->location_id)->toBe($box->id);
    $this->postJson($serialUrl.'/placement', ['destination' => 'room', 'destination_id' => $room->id, 'quantity' => 1, 'serial_number_id' => $serial->id])->assertUnprocessable()->assertJsonValidationErrors('serial_number_id');
    $this->getJson($serialUrl.'/placement-options?destination=room')->assertOk()->assertJsonPath('data.item.eligible', false);
    // Permission revocation applies to both the menu and direct requests.
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['items.view', 'items.edit', 'containers.view'])->pluck('id'));
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->where('quickPlacement.room', false)->where('quickPlacement.container', false));
    $this->getJson($url.'/placement-options?destination=container')->assertForbidden();
    $this->postJson($url.'/placement', ['destination' => 'container', 'destination_id' => $box->id, 'quantity' => 1])->assertForbidden();
    $this->postJson($url.'/placement', ['destination' => 'room', 'destination_id' => $room->id, 'quantity' => 1])->assertForbidden();
});
