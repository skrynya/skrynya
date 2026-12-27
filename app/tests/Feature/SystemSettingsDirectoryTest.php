<?php

use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Items\Item;
use App\Models\Permission;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\Organization;

function systemDirectoryViewer(string ...$permissions): User
{
    $user = User::factory()->create();
    foreach ($permissions as $permission) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    return $user;
}

it('redirects to the first permitted global directory and hides unauthorized tabs', function (): void {
    $user = systemDirectoryViewer('currencies.view');
    Currency::create(['code' => 'UAH', 'name' => 'Hryvnia', 'sign' => '₴']);

    $this->actingAs($user)->get('/system-settings')->assertRedirect('/system-settings/currencies');
    $this->get('/system-settings/currencies')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('system-settings/Catalog')
        ->where('section', 'currencies')
        ->has('tabs', 1)
        ->where('tabs.0.href', '/system-settings/currencies')
        ->where('tabs.0.count', 1)
        ->where('workspace.groups.0.items.1.key', 'system_settings')
        ->where('rows.data.0.name', 'Hryvnia')
        ->where('rows.data.0.code', 'UAH')
        ->where('rows.data.0.details.sign', '₴')
        ->missing('rows.data.0.extra'));
    $this->get('/system-settings/countries')->assertForbidden();
    $this->patchJson('/system-settings/accent', ['accent_color' => '#333333'])->assertForbidden();
});

it('exposes fractional quantity policy and prevents disabling it while fractional stock exists', function () {
    $user = systemDirectoryViewer('units_of_measurement.view', 'units_of_measurement.edit');
    $metre = UnitOfMeasurement::create(['name' => 'Metre', 'unit_type' => 'dimension']);
    $org = Organization::forceCreate(['name' => 'Inventory']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'total_quantity' => '0.3', 'unit_of_measurement_id' => $metre->id]);
    $this->actingAs($user)->get('/system-settings/units')->assertOk()->assertInertia(fn (Assert $page) => $page->where('rows.data.0.edit.values.allows_fractional_quantity', true));
    $url = '/system-settings/units/'.$metre->id;
    $this->patchJson($url, ['values' => ['allows_fractional_quantity' => false]])->assertUnprocessable()->assertJsonValidationErrors('values.allows_fractional_quantity');
    expect($metre->fresh()->allowsFractionalQuantity())->toBeTrue();
    $item->update(['total_quantity' => '1']);
    $this->patch($url, ['values' => ['allows_fractional_quantity' => false]])->assertRedirect();
    expect($metre->fresh()->allowsFractionalQuantity())->toBeFalse();
});

it('protects every reference directory with its own global permission', function (string $section, string $permission): void {
    $this->get('/system-settings/'.$section)->assertRedirect('/login');
    $user = systemDirectoryViewer('settings.view');
    $this->actingAs($user)->get('/system-settings/'.$section)->assertForbidden();
    $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    $this->get('/system-settings/'.$section)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('system-settings/Catalog')
        ->where('section', $section)
        ->has('tabs', 2));
})->with([
    ['countries', 'countries.view'],
    ['currencies', 'currencies.view'],
    ['unit-types', 'unit_of_measurement_types.view'],
    ['units', 'units_of_measurement.view'],
    ['icons', 'icons.view'],
]);

it('requires a verified account and rejects unknown directories', function (): void {
    $unverified = User::factory()->unverified()->create();
    $this->actingAs($unverified)->get('/system-settings/icons')->assertRedirect(route('verification.notice'));
    $this->actingAs(systemDirectoryViewer('settings.view'))->get('/system-settings/unknown')->assertNotFound();
});

it('searches localized countries by name and keeps metadata restricted to the directory projection', function (): void {
    $user = systemDirectoryViewer('countries.view');
    $user->setExtraKey('locale', 'uk')->save();
    Country::create(['code' => 'UA', 'name' => 'Ukraine', 'iso3' => 'UKR', 'capital' => 'Kyiv', 'translations' => ['uk' => ['name' => 'Україна', 'capital' => 'Київ']], 'extra' => ['hidden' => 'not for browser']]);
    Country::create(['code' => 'PL', 'name' => 'Poland', 'iso3' => 'POL']);

    $this->actingAs($user)->get('/system-settings/countries?'.http_build_query(['search' => 'країн']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rows.total', 1)
        ->where('rows.data.0.name', 'Україна')
        ->where('rows.data.0.flag', 'UA')
        ->where('rows.data.0.details.capital', 'Київ')
        ->missing('rows.data.0.extra')
        ->missing('rows.data.0.translations'));
    $this->getJson('/system-settings/countries?'.http_build_query(['search' => str_repeat('x', 101)]))->assertUnprocessable()->assertJsonValidationErrors('search');
});

it('shows measurement unit types and units with their translated names and identifiers', function (): void {
    $user = systemDirectoryViewer('unit_of_measurement_types.view', 'units_of_measurement.view');
    $type = UnitOfMeasurementType::create(['name' => 'Length', 'code' => 'length', 'icon' => 'ruler']);
    UnitOfMeasurement::create(['name' => 'Metre', 'short_name' => 'm', 'unit_type' => 'length', 'unit_of_measurement_type_id' => $type->id]);

    $this->actingAs($user)->get('/system-settings/unit-types')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.code', 'length')->where('rows.data.0.icon', 'ruler'));
    $this->get('/system-settings/units')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.name', 'Metre')->where('rows.data.0.code', 'm')->where('rows.data.0.details.unit_type', 'Length'));
});

it('paginates actual installed icons and searches literal names', function (): void {
    $user = systemDirectoryViewer('icons.view');
    foreach (range(1, 25) as $number) {
        Icon::create(['name' => sprintf('example-%02d', $number)]);
    }
    Icon::create(['name' => 'biskit:shield-key']);

    $this->actingAs($user)->get('/system-settings/icons')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rows.total', 26)->where('rows.last_page', 2)->has('rows.data', 24));
    $this->get('/system-settings/icons?page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('rows.data', 2)->where('rows.current_page', 2));
    $this->get('/system-settings/icons?search=shield-key')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rows.total', 1)->where('rows.data.0.icon', 'biskit:shield-key'));
    $this->get('/system-settings/icons?search=%25')->assertOk()->assertInertia(fn (Assert $page) => $page->where('rows.total', 0));
});

it('applies separate edit and delete permissions without exposing edit values to viewers', function (): void {
    $currency = Currency::create(['code' => 'USD', 'name' => 'Dollar']);
    $viewer = systemDirectoryViewer('currencies.view');
    $editor = systemDirectoryViewer('currencies.view', 'currencies.edit');
    $deleter = systemDirectoryViewer('currencies.view', 'currencies.delete');
    $withoutView = systemDirectoryViewer('currencies.edit', 'currencies.delete');
    $url = '/system-settings/currencies/'.$currency->id;

    $this->actingAs($viewer)->get('/system-settings/currencies')->assertInertia(fn (Assert $page) => $page
        ->where('canEdit', false)->where('canDelete', false)->where('deleteDialog', null)->missing('rows.data.0.edit')->where('editSchema', null));
    $this->patchJson($url, ['values' => ['name' => 'Other']])->assertForbidden();
    $this->deleteJson($url)->assertForbidden();
    $this->actingAs($withoutView)->patchJson($url, ['values' => ['name' => 'Other']])->assertForbidden();
    $this->deleteJson($url)->assertForbidden();
    $this->actingAs($editor)->get('/system-settings/currencies')->assertInertia(fn (Assert $page) => $page
        ->where('canEdit', true)->where('canDelete', false)->where('rows.data.0.edit.values.name', 'Dollar')
        ->where('editSchema.version', 1)->where('editSchema.mode', 'edit')
        ->where('editSchema.fields.3.component', 'icon-picker')
        ->where('editSchema.fields.3.props.fallback', 'coins')
        ->where('rows.data.0.edit.values.icon', null));
    $origin = route('system-settings.catalog', ['section' => 'currencies', 'search' => 'Dollar', 'sort' => 'name-asc']);
    $this->withHeader('Referer', $origin)->patch($url, ['values' => ['name' => 'US Dollar']])->assertRedirect($origin);
    $this->withoutHeader('Referer');
    expect($currency->fresh()->name)->toBe('US Dollar');
    $this->deleteJson($url)->assertForbidden();
    $this->actingAs($deleter)->patchJson($url, ['values' => ['name' => 'Other']])->assertForbidden();
    $this->delete($url)->assertRedirect();
    $this->assertModelMissing($currency);
});

it('validates updates and preserves the untranslated metadata and other translations', function (): void {
    $user = systemDirectoryViewer('countries.view', 'countries.edit');
    $country = Country::create([
        'code' => 'UA', 'name' => 'Ukraine', 'iso3' => 'UKR',
        'translations' => ['uk' => ['name' => 'Україна'], 'en' => ['name' => 'Ukraine']],
        'extra' => ['keep' => 'unchanged'],
    ]);
    Country::create(['code' => 'PL', 'name' => 'Poland']);
    $url = '/system-settings/countries/'.$country->id;
    $this->actingAs($user)->patchJson($url, ['values' => ['code' => 'PL']])->assertUnprocessable()->assertJsonValidationErrors('values.code');
    $this->patchJson($url, ['values' => ['id' => 1]])->assertUnprocessable()->assertJsonValidationErrors('values');
    $this->patchJson($url, ['values' => ['name' => 'Ukraine'], 'translations' => ['xx' => ['name' => 'Unknown']]])->assertUnprocessable()->assertJsonValidationErrors('translations');
    $this->patch($url, ['values' => ['capital' => 'Kyiv', 'is_active' => false], 'translations' => ['uk' => ['capital' => 'Київ']]])->assertRedirect();

    $country->refresh();
    expect($country->capital)->toBe('Kyiv')
        ->and($country->is_active)->toBeFalse()
        ->and($country->getTranslation('capital', 'uk'))->toBe('Київ')
        ->and($country->getTranslation('name', 'en'))->toBe('Ukraine')
        ->and($country->getExtraKey('keep'))->toBe('unchanged');
});

it('protects measurement types and units that are used by other records', function (): void {
    $user = systemDirectoryViewer('unit_of_measurement_types.view', 'unit_of_measurement_types.edit', 'unit_of_measurement_types.delete', 'units_of_measurement.view', 'units_of_measurement.edit', 'units_of_measurement.delete');
    $type = UnitOfMeasurementType::create(['name' => 'Mass', 'code' => 'mass']);
    $other = UnitOfMeasurementType::create(['name' => 'Length', 'code' => 'length']);
    $unit = UnitOfMeasurement::create(['name' => 'Kilogram', 'short_name' => 'kg', 'unit_type' => 'mass', 'unit_of_measurement_type_id' => $type->id]);

    $this->actingAs($user)->deleteJson('/system-settings/unit-types/'.$type->id)->assertUnprocessable()->assertJsonValidationErrors('record');
    $this->patchJson('/system-settings/unit-types/'.$type->id, ['values' => ['code' => 'changed']])->assertUnprocessable()->assertJsonValidationErrors('values.code');
    $this->patch('/system-settings/unit-types/'.$type->id, ['values' => ['is_active' => false]])->assertRedirect();
    expect($type->fresh()->is_active)->toBeFalse();
    $this->patch('/system-settings/units/'.$unit->id, ['values' => ['unit_of_measurement_type_id' => (string) $other->id]])->assertRedirect();
    expect($unit->fresh()->unit_of_measurement_type_id)->toBe($other->id)
        ->and($unit->fresh()->unit_type)->toBe('length');
    $this->delete('/system-settings/units/'.$unit->id)->assertRedirect();
    $this->assertModelMissing($unit);
    $this->delete('/system-settings/unit-types/'.$type->id)->assertRedirect();
    $this->assertModelMissing($type);
});

it('sorts translated names in both directions and rejects unsupported sorting', function (): void {
    $user = systemDirectoryViewer('countries.view');
    $user->setExtraKey('locale', 'uk')->save();
    Country::create(['code' => 'UA', 'name' => 'Ukraine', 'translations' => ['uk' => ['name' => 'Альфа']]]);
    Country::create(['code' => 'PL', 'name' => 'Poland', 'translations' => ['uk' => ['name' => 'Яблуко']]]);
    $this->actingAs($user)->get('/system-settings/countries?sort=name-asc')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.code', 'UA')->where('sort', 'name-asc'));
    $this->get('/system-settings/countries?sort=name-desc')->assertInertia(fn (Assert $page) => $page
        ->where('rows.data.0.code', 'PL')->where('sort', 'name-desc'));
    $this->getJson('/system-settings/countries?sort=invalid')->assertUnprocessable()->assertJsonValidationErrors('sort');
});

it('does not discard inventory relationships even when the global administrator may delete references', function (): void {
    $user = systemDirectoryViewer('countries.view', 'countries.delete', 'units_of_measurement.view', 'units_of_measurement.delete');
    $organization = Organization::factory()->create();
    $country = Country::create(['code' => 'UA', 'name' => 'Ukraine']);
    $unit = UnitOfMeasurement::create(['name' => 'Metre', 'unit_type' => 'length', 'short_name' => 'm']);
    $item = (new Item([
        'name' => 'Existing inventory', 'country_id' => $country->id, 'unit_of_measurement_id' => $unit->id,
    ]))->forceFill(['organization_id' => $organization->id]);
    $item->save();

    $this->actingAs($user)->deleteJson('/system-settings/countries/'.$country->id)->assertUnprocessable()->assertJsonValidationErrors('record');
    $this->deleteJson('/system-settings/units/'.$unit->id)->assertUnprocessable()->assertJsonValidationErrors('record');
    $this->assertModelExists($country);
    $this->assertModelExists($unit);
    expect($item->fresh()->country_id)->toBe($country->id)
        ->and($item->fresh()->unit_of_measurement_id)->toBe($unit->id);
});

it('edits the registered icon name only with the proper permission', function (): void {
    $user = systemDirectoryViewer('icons.view', 'icons.edit', 'icons.delete');
    $icon = Icon::create(['name' => 'warehouse']);
    $other = Icon::create(['name' => 'house']);
    $url = '/system-settings/icons/'.$icon->id;

    $this->actingAs($user)->patchJson($url, ['values' => ['name' => 'house']])->assertUnprocessable()->assertJsonValidationErrors('values.name');
    $this->patchJson($url, ['values' => ['name' => 'https://invalid.test']])->assertUnprocessable()->assertJsonValidationErrors('values.name');
    $this->patch($url, ['values' => ['name' => 'biskit:shield-key']])->assertRedirect();
    expect($icon->fresh()->name)->toBe('biskit:shield-key');
    $this->delete($url)->assertRedirect();
    $this->assertModelMissing($icon);
    $this->assertModelExists($other);
});

it('uses the model form schema and filters unit type options by view permission', function (): void {
    $type = UnitOfMeasurementType::create(['name' => 'Length', 'code' => 'length']);
    $unit = UnitOfMeasurement::create(['name' => 'Metre', 'unit_type' => 'length', 'unit_of_measurement_type_id' => $type->id]);
    $editor = systemDirectoryViewer('units_of_measurement.view', 'units_of_measurement.edit');
    $this->actingAs($editor)->get('/system-settings/units')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('editSchema.fields', 4)->missing('rows.data.0.edit.values.unit_of_measurement_type_id'));
    $this->patchJson('/system-settings/units/'.$unit->id, ['values' => ['unit_of_measurement_type_id' => $type->id]])->assertUnprocessable()->assertJsonValidationErrors('values');
    $editor->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'unit_of_measurement_types.view', 'guard_name' => 'web']));
    $this->get('/system-settings/units')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('editSchema.fields', 5)->where('editSchema.fields.3.component', 'select')
        ->where('editSchema.fields.3.options.0.value', (string) $type->id)
        ->where('rows.data.0.edit.values.unit_of_measurement_type_id', (string) $type->id));
    $editor->globalPermissions()->attach(Permission::firstOrCreate(['name' => 'unit_of_measurement_types.edit', 'guard_name' => 'web']));
    $this->get('/system-settings/unit-types')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('editSchema.fields.4.component', 'color')->where('editSchema.fields.5.component', 'switch'));
    $this->patchJson('/system-settings/unit-types/'.$type->id, ['values' => ['color' => 'red']])->assertUnprocessable()->assertJsonValidationErrors('values.color');
    $this->patch('/system-settings/unit-types/'.$type->id, ['values' => ['color' => '#112233']])->assertRedirect();
    expect($type->fresh()->color)->toBe('#112233');
});

it('creates icons only with view and create permissions, using the model schema', function (): void {
    $viewer = systemDirectoryViewer('icons.view');
    $creator = systemDirectoryViewer('icons.view', 'icons.create');
    $withoutView = systemDirectoryViewer('icons.create');
    $url = '/system-settings/icons';
    $this->actingAs($viewer)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('canCreate', false)->where('createSchema', null));
    $this->postJson($url, ['values' => ['name' => 'tag']])->assertForbidden();
    $this->actingAs($withoutView)->postJson($url, ['values' => ['name' => 'tag']])->assertForbidden();
    $this->actingAs($creator)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canCreate', true)->where('canEdit', false)->where('createSchema.mode', 'create')
        ->where('createSchema.fields.0.component', 'icon-picker')->has('iconCopy.hint')->has('iconCopy.sources'));
    $this->postJson($url, ['values' => ['name' => '']])->assertUnprocessable()->assertJsonValidationErrors('values.name');
    $this->postJson($url, ['values' => ['name' => 'https://invalid.test']])->assertUnprocessable()->assertJsonValidationErrors('values.name');
    $this->postJson($url, ['values' => ['name' => 'tag', 'extra' => 'unexpected']])->assertUnprocessable()->assertJsonValidationErrors('values');
    $this->post($url, ['values' => ['name' => 'biskit:shield-key']])->assertRedirect();
    $this->assertDatabaseHas('icons', ['name' => 'biskit:shield-key']);
    $this->postJson($url, ['values' => ['name' => 'biskit:shield-key']])->assertUnprocessable()->assertJsonValidationErrors('values.name');
});

it('exposes model-defined delete confirmation metadata only to users who can delete', function (string $section, string $permission, array $notices): void {
    $viewer = systemDirectoryViewer($permission.'.view');
    $deleter = systemDirectoryViewer($permission.'.view', $permission.'.delete');

    $this->actingAs($viewer)->get('/system-settings/'.$section)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canDelete', false)->where('deleteDialog', null));
    $this->actingAs($deleter)->get('/system-settings/'.$section)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canDelete', true)
        ->where('deleteDialog.titleKey', 'system_settings.dialogs.'.$section.'.delete')
        ->where('deleteDialog.descriptionKey', 'system_settings.delete_confirm')
        ->where('deleteDialog.noticeKeys', $notices)
        ->where('deleteDialog.icon', 'trash-2')
        ->where('deleteDialog.confirmLabelKey', 'access.delete')
        ->where('deleteDialog.cancelLabelKey', 'access.cancel'));
})->with([
    ['countries', 'countries', ['system_settings.delete_notice', 'system_settings.delete_reference_links']],
    ['currencies', 'currencies', ['system_settings.delete_notice', 'system_settings.delete_reference_links']],
    ['units', 'units_of_measurement', ['system_settings.delete_notice']],
    ['unit-types', 'unit_of_measurement_types', ['system_settings.delete_notice']],
    ['icons', 'icons', ['system_settings.delete_icon_notice']],
]);

it('provides only the database icon names for shared icon pickers independently of directory access', function (): void {
    $user = systemDirectoryViewer('currencies.view', 'currencies.edit');
    Icon::create(['name' => 'z-custom', 'extra' => ['secret' => 'not exposed']]);
    Icon::create(['name' => 'lucide:alarm-clock']);

    $this->actingAs($user)->get('/system-settings/currencies')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('iconChoices', ['lucide:alarm-clock', 'z-custom']));
    $this->get('/system-settings/icons')->assertForbidden();
    Icon::whereName('z-custom')->delete();
    $this->get('/system-settings/currencies')->assertInertia(fn (Assert $page) => $page
        ->where('iconChoices', ['lucide:alarm-clock']));
});
