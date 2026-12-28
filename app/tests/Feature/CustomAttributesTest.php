<?php

use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function attributeOwner(array $permissions = ['custom_attributes.view', 'custom_attributes.create', 'custom_attributes.edit', 'custom_attributes.delete', 'categories.view', 'tags.view', 'item_types.view']): array
{
    foreach ($permissions as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Attribute organization']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $permissions)->pluck('id'));
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools', 'icon' => 'wrench']);
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Test', 'icon' => 'tag', 'color' => '#ffffff']);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Common', 'code' => 'common', 'icon' => 'package', 'color' => '#ffffff']);

    return [$user, $org, $category, $tag, $type];
}

it('uses each configured measurement unit icon in the numeric attribute form', function () {
    [$user, $org] = attributeOwner();
    $unit = UnitOfMeasurement::create(['name' => 'Hour', 'short_name' => 'h', 'unit_type' => 'time', 'icon' => 'clock']);
    $this->actingAs($user)->get('/custom-attributes/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('formSchemas.create.fields', fn ($fields) => collect(collect($fields)->firstWhere('key', 'unit_of_measurement_id')['props']['optionAvatars'])->firstWhere('value', $unit->id)['icon'] === 'clock'));
});

it('creates and edits translated custom attribute choices and scoped associations', function () {
    [$user, $org, $category, $tag, $type] = attributeOwner();
    $user->setExtraKey('locale', 'uk')->save();
    $base = '/custom-attributes/'.$org->id;
    $payload = [
        'name' => 'Color', 'code' => 'color', 'type' => 'select', 'default_value' => 'Red',
        'options' => [
            ['value' => 'Red', 'icon' => 'palette', 'color' => '#ff0000', 'foreground_color' => '#ddeeff', 'translations' => ['uk' => 'Червоний', 'en' => 'Red']],
            ['value' => 'Blue', 'translations' => ['uk' => 'Синій']],
        ],
        'category_ids' => [$category->id], 'tag_ids' => [$tag->id], 'item_type_ids' => [$type->id],
        'translations' => ['uk' => ['name' => 'Колір']],
    ];
    $this->actingAs($user)->post($base, $payload)->assertSessionHasNoErrors();
    $row = CustomAttribute::query()->sole();
    expect($row->options)->toBe(['Red', 'Blue'])
        ->and($row->option_icons['Red'])->toBe('palette')
        ->and($row->option_colors['Red'])->toBe('#ff0000')
        ->and($row->option_foreground_colors['Red'])->toBe('#ddeeff')
        ->and($row->getTranslation('options', 'uk')['Red'])->toBe('Червоний')
        ->and($row->item_types)->toBe(['common'])
        ->and($row->categories()->count())->toBe(1)
        ->and($row->tags()->count())->toBe(1)
        ->and($row->applicableItemTypes()->count())->toBe(1);
    $this->get($base.'?search='.urlencode('Колір').'&category_id='.$category->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('custom-attributes/Index')->where('attributes.total', 1)
        ->where('attributes.data.0.name', 'Колір')->where('attributes.data.0.isGlobal', false)
        ->where('attributes.data.0.edit.options.0.translations.uk', 'Червоний')
        ->where('attributes.data.0.edit.options.0.foreground_color', '#ddeeff')
        ->where('attributes.data.0.edit.category_ids.0', $category->id)
        ->where('attributes.data.0.editTranslations.uk.name', 'Колір')
        ->where('formSchemas.create.fields.0.key', 'name')
        ->where('formSchemas.create.fields', fn ($fields) => collect($fields)->firstWhere('key', 'category_ids')['props']['optionAvatars'][0] === ['value' => $category->id, 'icon' => 'wrench'])
        ->where('filterGroups.4.options.1.icon', 'wrench')
        ->where('filterGroups.4.key', 'category_id')
        ->where('filterGroups.4.options.1.value', $category->id)
        ->where('workspace.groups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'customisation')['items'])->firstWhere('key', 'custom_attributes')['children'] === []));
    $origin = url($base.'?type=select');
    $this->from($origin)->patch($base.'/'.$row->id, ['category_ids' => [], 'tag_ids' => [], 'item_type_ids' => [], 'options' => [['value' => 'Red', 'translations' => ['uk' => 'Червона']]], 'default_value' => 'Red'])
        ->assertSessionHasNoErrors()->assertRedirect($origin);
    $row->refresh();
    expect($row->getTranslation('options', 'en')['Red'])->toBe('Red')
        ->and($row->getTranslation('options', 'uk'))->toBe(['Red' => 'Червона'])
        ->and($row->isGlobal())->toBeTrue()
        ->and($row->option_foreground_colors['Red'])->toBe('#ddeeff');
    $this->patchJson($base.'/'.$row->id, ['options' => [['value' => 'Red', 'foreground_color' => 'white']]])->assertUnprocessable()->assertJsonValidationErrors('options.0.foreground_color');
    $this->patch($base.'/'.$row->id, ['options' => [['value' => 'Red', 'foreground_color' => null]]])->assertSessionHasNoErrors();
    expect($row->fresh()->option_foreground_colors)->toBeNull();
    $this->get($base.'?scope=global')->assertInertia(fn (Assert $page) => $page->where('attributes.total', 1)->where('attributes.data.0.isGlobal', true));
    $this->delete($base.'/'.$row->id)->assertSessionHasNoErrors();
    $this->assertModelMissing($row);
});

it('validates choice, numeric and scope values and preserves inventory data', function () {
    [$user, $org, $category, $tag, $type] = attributeOwner();
    [$other, $outside, $foreign] = attributeOwner();
    $base = '/custom-attributes/'.$org->id;
    $this->actingAs($user);
    $this->postJson($base, ['name' => 'Choice', 'type' => 'select'])->assertUnprocessable()->assertJsonValidationErrors('options');
    $this->postJson($base, ['name' => 'Number', 'type' => 'number', 'min' => 10, 'max' => 1])->assertUnprocessable()->assertJsonValidationErrors('max');
    $this->postJson($base, ['name' => 'Number', 'type' => 'number', 'default_value' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('default_value');
    $this->postJson($base, ['name' => 'Scoped', 'type' => 'text', 'category_ids' => [$foreign->id]])->assertUnprocessable()->assertJsonValidationErrors('category_ids');
    $this->post($base, ['name' => 'Voltage', 'type' => 'number', 'min' => 1, 'max' => 100, 'step' => 0.5, 'default_value' => '12'])->assertSessionHasNoErrors();
    $row = CustomAttribute::query()->sole();
    expect($row->min)->toBe(1.0)->and($row->max)->toBe(100.0)->and($row->step)->toBe(0.5);
    Item::forceCreate(['organization_id' => $org->id, 'item_type_id' => $type->id, 'name' => 'Meter', 'icon' => 'package', 'extra' => ['voltage' => 12]]);
    $this->patchJson($base.'/'.$row->id, ['code' => 'renamed'])->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->deleteJson($base.'/'.$row->id)->assertUnprocessable()->assertJsonValidationErrors('attribute');
    $this->get('/custom-attributes/'.$outside->id)->assertNotFound();
    $this->actingAs($other)->patchJson($base.'/'.$row->id, ['name' => 'Foreign'])->assertNotFound();
    expect($row->fresh()->code)->toBe('voltage');
});

it('exposes compact paginated API, a separate detail, and protects scope permissions', function () {
    [$user,$org,$category] = attributeOwner();
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/custom-attributes';
    $path = '/organizations/{organization}/custom-attributes';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $created = $this->postJson($base, ['name' => 'Size', 'type' => 'select', 'options' => [['value' => 'Small', 'color' => '#abcdef', 'foreground_color' => '#123456', 'translations' => ['uk' => 'Малий']]], 'category_ids' => [$category->id]])->assertCreated();
    ApiContractShape::assert($created, $path, 'post');
    $id = $created->json('data.id');
    $list = $this->getJson($base.'?category_id='.$category->id)->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonMissingPath('data.0.options');
    ApiContractShape::assert($list, $path);
    ApiContractShape::assert($this->getJson($base.'/'.$id)->assertOk()->assertJsonPath('data.options.0.value', 'Small')->assertJsonPath('data.options.0.foreground_color', '#123456'), $path.'/{attribute}');
    $update = $this->patchJson($base.'/'.$id, ['is_active' => false])->assertOk()->assertJsonPath('data.options.0.value', 'Small')->assertJsonPath('data.is_active', false);
    ApiContractShape::assert($update, $path.'/{attribute}', 'patch');
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['custom_attributes.view', 'custom_attributes.edit'])->pluck('id'));
    $this->app['auth']->forgetGuards();
    $this->getJson($base.'/'.$id)->assertOk()->assertJsonMissingPath('data.category_ids');
    $this->patchJson($base.'/'.$id, ['category_ids' => []])->assertForbidden();
    $this->getJson($base.'?category_id='.$category->id)->assertForbidden();
});

it('persists the definition and legacy item type codes in a single model write', function () {
    [$user, $org, $category, $tag, $type] = attributeOwner();
    $base = '/custom-attributes/'.$org->id;
    $this->actingAs($user);
    DB::enableQueryLog();
    try {
        $this->post($base, ['name' => 'Pressure', 'type' => 'number', 'min' => 0, 'max' => 100, 'item_type_ids' => [$type->id]])->assertSessionHasNoErrors();
        $queries = collect(DB::getQueryLog())->pluck('query');
        expect($queries->filter(fn ($sql) => str_starts_with($sql, 'insert into "custom_attributes"')))->toHaveCount(1)
            ->and($queries->filter(fn ($sql) => str_starts_with($sql, 'update "custom_attributes"')))->toHaveCount(0);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
    $attribute = CustomAttribute::query()->sole();
    expect($attribute->item_types)->toBe(['common'])
        ->and($attribute->applicableItemTypes()->count())->toBe(1)
        ->and($attribute->min)->toBe(0.0)
        ->and($attribute->icon)->toBe('sliders-horizontal');
    $attribute->setExtraKey('unrelated', ['keep' => true])->save();

    DB::enableQueryLog();
    try {
        $this->patch($base.'/'.$attribute->id, ['name' => 'Updated pressure', 'item_type_ids' => [], 'max' => null])->assertSessionHasNoErrors();
        expect(collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => str_starts_with($sql, 'update "custom_attributes"')))->toHaveCount(1);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
    $attribute->refresh();
    expect($attribute->item_types)->toBeNull()
        ->and($attribute->applicableItemTypes()->count())->toBe(0)
        ->and($attribute->min)->toBe(0.0)
        ->and($attribute->hasExtraKey('max'))->toBeFalse()
        ->and($attribute->getExtraKey('unrelated'))->toBe(['keep' => true]);
});

it('supports color and currency attributes with validated, normalized typed defaults in web and mobile API', function () {
    [$user, $org] = attributeOwner();
    Currency::firstOrCreate(['code' => 'UAH'], ['name' => 'Hryvnia', 'sign' => '₴']);
    $this->actingAs($user);
    $base = '/custom-attributes/'.$org->id;
    $this->post($base, ['name' => 'Finish color', 'type' => 'color', 'default_value' => '#FFCC00'])->assertSessionHasNoErrors();
    $color = CustomAttribute::where('type', 'color')->sole();
    expect($color->default_value)->toBe('#ffcc00')->and($color->options)->toBeNull();
    $this->patchJson($base.'/'.$color->id, ['default_value' => 'blue'])->assertUnprocessable()->assertJsonValidationErrors('default_value');
    expect($color->fresh()->default_value)->toBe('#ffcc00');
    $this->patch($base.'/'.$color->id, ['default_value' => null])->assertSessionHasNoErrors();
    expect($color->fresh()->default_value)->toBeNull();
    $this->post($base, ['name' => 'Currency', 'type' => 'currency', 'default_value' => 'uah'])->assertSessionHasNoErrors();
    $currency = CustomAttribute::where('type', 'currency')->sole();
    expect($currency->default_value)->toBe('UAH');
    $this->patchJson($base.'/'.$currency->id, ['default_value' => 'ZZZ'])->assertUnprocessable()->assertJsonValidationErrors('default_value');
    $this->get($base.'?type=currency')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('attributes.total', 1)
        ->where('attributes.data.0.typeIcon', 'banknote')
        ->where('formSchemas.create.fields', fn ($fields) => collect(collect($fields)->firstWhere('key', 'type')['options'])->pluck('value')->contains('color')
            && collect(collect($fields)->firstWhere('key', 'default_value')['props']['currencyOptions'])->pluck('value')->contains('UAH')));
    $this->withToken($user->createToken('color-currency', ['mobile'], now()->addHour())->plainTextToken);
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/custom-attributes';
    foreach (['color' => '#aabbcc', 'currency' => 'UAH'] as $type => $value) {
        $response = $this->postJson($api, ['name' => 'API '.$type, 'type' => $type, 'default_value' => $value])->assertCreated()->assertJsonPath('data.default_value', $value);
        ApiContractShape::assert($response, '/organizations/{organization}/custom-attributes', 'post');
        ApiContractShape::assert($this->getJson($api.'?type='.$type)->assertOk(), '/organizations/{organization}/custom-attributes');
    }
});
