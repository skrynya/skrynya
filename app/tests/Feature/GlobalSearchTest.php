<?php

use App\Models\Floor\Floor;
use App\Models\General\Icon;
use App\Models\General\Person;
use App\Models\Items\Brand;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Permission;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Search\SearchEntities;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Meilisearch\Client;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function searchWorkspace(): array
{
    $user = User::factory()->create();
    foreach (SearchEntities::all() as $entity) {
        foreach ($entity->permissions as $permission) {
            if ($entity->global) {
                $user->globalPermissions()->syncWithoutDetaching([Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web'])->id]);
            } else {
                OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            }
        }
    }
    OrganizationPermission::firstOrCreate(['name' => 'items.view', 'guard_name' => 'web']);
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Search workspace']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::query()->pluck('id'));

    return [$user, $org];
}

it('searches all authorized directory groups and scopes literal results to the active organization', function () {
    [$user, $org] = searchWorkspace();
    $other = Organization::create(['name' => 'Other organization']);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Apple', 'translations' => ['uk' => ['name' => 'Яблуко']]]);
    Brand::forceCreate(['organization_id' => $other->id, 'name' => 'Apple foreign']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Apple cable']);
    $this->getJson('/search?q=apple')->assertUnauthorized();
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id]);
    $response = $this->getJson('/search?q=apple')->assertOk();
    $groups = collect($response->json('groups'))->keyBy('key');
    expect($groups['brands']['results'])->toHaveCount(1)
        ->and($groups['brands']['results'][0]['id'])->toBe($brand->id)
        ->and($groups['items']['results'][0]['id'])->toBe($item->id);
    $this->getJson('/search?q='.urlencode('фззду'))->assertOk()->assertJsonFragment(['id' => $brand->id]);
    $this->getJson('/search?q='.urlencode('Яблуко'))->assertOk()->assertJsonFragment(['id' => $brand->id]);
    $this->getJson('/search?q=%25%25')->assertOk()->assertJsonPath('groups', []);
    $this->getJson('/search?q=a')->assertOk()->assertJsonPath('groups', []);
    $this->getJson('/search?q='.str_repeat('a', 101))->assertUnprocessable();
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::where('name', 'brands.view')->value('id'));
    $this->getJson('/search?q=apple')->assertOk()->assertJsonMissing(['id' => $brand->id]);
});

it('rechecks fuzzy matches using current tenant and searchable document revision', function () {
    [$user, $org] = searchWorkspace();
    $other = Organization::create(['name' => 'Other organization']);
    $stale = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Old brand']);
    $fresh = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Samsung']);
    $foreign = Brand::forceCreate(['organization_id' => $other->id, 'name' => 'Samsung foreign']);
    $entity = SearchEntities::all()['brands'];
    $project = fn ($row) => $entity->project($entity->query()->select('id'))->findOrFail($row->id)->search_revision;
    $hits = [
        ['id' => $stale->id, 'revision' => $project($stale)],
        ['id' => $fresh->id, 'revision' => $project($fresh)],
        ['id' => $foreign->id, 'revision' => $project($foreign)],
    ];
    $stale->update(['name' => 'Renamed']);
    config(['item_search.driver' => 'meilisearch', 'scout.meilisearch.key' => 'test-key']);
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('multiSearch')->andReturn(['results' => [['indexUid' => $entity->index(), 'hits' => $hits, 'estimatedTotalHits' => count($hits)]]]);
    app()->instance(Client::class, $client);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'brands.view')->pluck('id'));
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id])
        ->getJson('/search?q=samsng')->assertOk()->assertJsonFragment(['id' => $fresh->id])
        ->assertJsonMissing(['id' => $foreign->id])->assertJsonMissing(['id' => $stale->id]);
    $this->get('/brands/'.$org->id.'?search=samsng')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('records.total', 1)->where('records.data.0.id', $fresh->id));
});

it('finds generated shelf labels and invalidates the indexed revision after a section rename', function () {
    [$user, $org] = searchWorkspace();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'home', 'icon' => 'house', 'type' => 'internal']);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive', 'color' => '#334455']);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'test-cabinet', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left', 'friendly_name' => 'Books']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 3]);
    $entity = SearchEntities::all()['shelves'];
    $revision = fn () => $entity->project($entity->query($org->id)->select('id'))->findOrFail($shelf->id)->search_revision;
    $old = $revision();
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id])
        ->getJson('/search?q='.urlencode('Books #3'))->assertOk()->assertJsonFragment(['id' => $shelf->id, 'href' => route('equipments.shelves.show', ['organization' => $org->id, 'equipment' => $equipment->id, 'shelf' => $shelf->id], absolute: false)]);
    $section->update(['friendly_name' => 'Games']);
    expect($revision())->not->toBe($old);
    $this->getJson('/search?q='.urlencode('Books #3'))->assertOk()->assertJsonMissing(['id' => $shelf->id]);
    $this->getJson('/search?q='.urlencode('Games №3'))->assertOk()->assertJsonFragment(['id' => $shelf->id]);

    $labels = fn () => array_slice(json_decode($entity->project($entity->query($org->id)->select('id'))->findOrFail($shelf->id)->search_text, true, flags: JSON_THROW_ON_ERROR), -3);
    expect($labels())->toBe(['3', 'Games №3', 'Games #3']);

    // Legacy field-first and canonical locale-first JSON use the same priority.
    DB::table('equipment_sections')->where('id', $section->id)->update(['translations' => json_encode([
        'friendly_name' => ['uk' => 'Ігри'],
        'en' => ['friendly_name' => '', 'name' => "Collector's games"],
    ], JSON_THROW_ON_ERROR)]);
    expect($labels())->toBe(['3', 'Ігри №3', "Collector's games #3"]);
    $this->getJson('/search?q='.urlencode('Ігри №3').'&type=shelves')->assertOk()->assertJsonFragment(['id' => $shelf->id]);
    $this->getJson('/search?q='.urlencode("Collector's games #3").'&type=shelves')->assertOk()->assertJsonFragment(['id' => $shelf->id]);

    $section->update(['friendly_name' => null, 'translations' => []]);
    expect($labels())->toBe(['3', 'Ліва секція №3', 'Left section #3']);
});

it('projects and finds the same generated floor labels regardless of the active language', function () {
    [$user, $org] = searchWorkspace();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'home', 'icon' => 'house', 'type' => 'internal']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => -2]);
    $entity = SearchEntities::all()['floors'];
    $project = fn () => $entity->project($entity->query($org->id)->select('id'))->findOrFail($floor->id);
    $original = $project();
    expect(array_slice(json_decode($original->search_text, true, flags: JSON_THROW_ON_ERROR), -3))->toBe(['-2', 'Поверх №-2', 'Floor #-2']);
    app()->setLocale('en');
    expect($project()->search_revision)->toBe($original->search_revision);
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id]);
    foreach (['Поверх №-2', 'Floor #-2'] as $label) {
        $this->getJson('/search?q='.urlencode($label).'&type=floors')->assertOk()->assertJsonFragment(['id' => $floor->id]);
    }
});

it('exposes compact permission-scoped mobile search results with authorized API media', function () {
    [$user, $org] = searchWorkspace();
    $foreign = Organization::create(['name' => 'Other organization']);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Apple']);
    $brand->update(['image' => "inventory/brands/{$org->id}/{$brand->id}/12345678-1234-1234-1234-123456789abc.webp"]);
    $foreignBrand = Brand::forceCreate(['organization_id' => $foreign->id, 'name' => 'Apple foreign']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Apple cable']);
    $icon = Icon::create(['name' => 'lucide:apple']);
    $path = '/organizations/{organization}/search';
    $url = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/search';
    ApiContractShape::assert($this->getJson($url.'?q=apple')->assertUnauthorized(), $path);
    $this->withToken($user->createToken('incorrect', ['other'], now()->addHour())->plainTextToken)
        ->getJson($url.'?q=apple')->assertForbidden();
    app('auth')->forgetGuards();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->getJson($url.'?q=apple')->assertOk();
    ApiContractShape::assert($response, $path);
    $groups = collect($response->json('data'))->keyBy('type');
    expect($groups['brands']['results'])->toHaveCount(1)
        ->and($groups['brands']['results'][0]['id'])->toBe($brand->id)
        ->and($groups['brands']['results'][0]['image'])->toStartWith('/api/v1/organizations/'.$org->id.'/brands/'.$brand->id.'/images/image')
        ->and($groups['items']['results'][0]['id'])->toBe($item->id)
        ->and($groups['icons']['results'][0]['id'])->toBe($icon->id)
        ->and($groups['icons']['results'][0])->not->toHaveKey('organization_id')
        ->and($groups['items']['results'][0])->not->toHaveKey('organization_id');
    $response->assertJsonMissing(['id' => $foreignBrand->id])->assertJsonMissingPath('data.0.results.0.href');
    $this->getJson($url.'?q='.urlencode('фззду').'&type=brands')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.type', 'brands')->assertJsonPath('data.0.results.0.id', $brand->id);
    $this->getJson($url.'?q=a')->assertOk()->assertJsonPath('data', []);
    ApiContractShape::assert($this->getJson($url.'?q=apple&type=unknown')->assertUnprocessable(), $path);
    $this->getJson($url.'?q='.str_repeat('a', 101))->assertUnprocessable();
    $this->getJson('http://api.skrynya.test/api/v1/organizations/'.$foreign->id.'/search?q=apple')->assertNotFound();
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::where('name', 'brands.view')->value('id'));
    $user->globalPermissions()->detach(Permission::where('name', 'icons.view')->value('id'));
    $this->getJson($url.'?q=apple&type=brands')->assertOk()->assertJsonPath('data', []);
    $this->getJson($url.'?q=apple&type=icons')->assertOk()->assertJsonPath('data', []);
});

it('returns mobile parent identities for shelves and serials and requires their respective view rights', function () {
    [$user, $org] = searchWorkspace();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Phone']);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'STORAGE-12345']);
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'home', 'icon' => 'house', 'type' => 'internal']);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive', 'color' => '#334455']);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'test-cabinet', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left', 'friendly_name' => 'Storage']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 3]);
    $url = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/search?q=storage';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->getJson($url)->assertOk();
    ApiContractShape::assert($response, '/organizations/{organization}/search');
    $groups = collect($response->json('data'))->keyBy('type');
    expect($groups['serial_numbers']['results'][0])->toMatchArray(['id' => $serial->id, 'parent_type' => 'item', 'parent_id' => $item->id])
        ->and($groups['shelves']['results'][0])->toMatchArray(['id' => $shelf->id, 'parent_type' => 'equipment', 'parent_id' => $equipment->id]);
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::whereIn('name', ['items.view', 'equipments.view'])->pluck('id'));
    $this->getJson($url)->assertOk()->assertJsonPath('data', []);
});

it('counts all authorized records beyond the six-result preview in both search endpoints', function () {
    [$user, $org] = searchWorkspace();
    $other = Organization::create(['name' => 'Other organization']);
    for ($i = 1; $i <= 9; $i++) {
        Item::forceCreate(['organization_id' => $org->id, 'name' => 'Counting test item '.$i]);
    }
    for ($i = 1; $i <= 8; $i++) {
        Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Counting test brand '.$i]);
    }
    Item::forceCreate(['organization_id' => $other->id, 'name' => 'Counting test item foreign']);
    Brand::forceCreate(['organization_id' => $other->id, 'name' => 'Counting test brand foreign']);
    $url = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/search?q=counting';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->getJson($url)->assertOk()->assertJsonPath('total', 17)
        ->assertJsonPath('data.0.type', 'items')->assertJsonPath('data.0.total', 9)->assertJsonCount(6, 'data.0.results')
        ->assertJsonPath('data.1.type', 'brands')->assertJsonPath('data.1.total', 8)->assertJsonCount(6, 'data.1.results');
    ApiContractShape::assert($response, '/organizations/{organization}/search');
    $allBrands = $this->getJson($url.'&type=brands')->assertOk()->assertJsonPath('total', 8)
        ->assertJsonCount(8, 'data.0.results')->assertJsonPath('pagination.total', 8)->assertJsonPath('pagination.per_page', 24);
    ApiContractShape::assert($allBrands, '/organizations/{organization}/search');
    $page1 = $this->getJson($url.'&type=items&per_page=4&page=1')->assertOk()->assertJsonCount(4, 'data.0.results')->assertJsonPath('pagination.last_page', 3);
    $page2 = $this->getJson($url.'&type=items&per_page=4&page=2')->assertOk()->assertJsonCount(4, 'data.0.results');
    $page3 = $this->getJson($url.'&type=items&per_page=4&page=3')->assertOk()->assertJsonCount(1, 'data.0.results')->assertJsonPath('pagination.next_page_url', null);
    expect(collect([$page1, $page2, $page3])->flatMap(fn ($page) => array_column($page->json('data.0.results'), 'id'))->unique())->toHaveCount(9);
    $this->getJson($url.'&type=items&page=999')->assertOk()->assertJsonPath('total', 9)->assertJsonPath('data.0.results', []);
    $this->getJson($url.'&type=items&per_page=101')->assertUnprocessable();
    $this->getJson(str_replace('counting', 'xyznomatches', $url))->assertOk()->assertJsonPath('total', 0);
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::where('name', 'brands.view')->value('id'));
    $this->getJson($url)->assertOk()->assertJsonPath('total', 9);
    app('auth')->forgetGuards();
    $this->flushHeaders();
    $this->actingAs($user, 'web')->withSession(['workspace.organization_id' => $org->id])
        ->getJson('http://localhost/search?q=counting')->assertOk()->assertJsonPath('total', 9)->assertJsonPath('groups.0.total', 9)->assertJsonCount(6, 'groups.0.results');
    $this->getJson('http://localhost/search?q=counting&type=items')->assertOk()->assertJsonCount(9, 'groups.0.results')->assertJsonPath('pagination.total', 9);
});

it('counts distinct fresh fuzzy and literal matches without counting stale or foreign documents', function () {
    [$user, $org] = searchWorkspace();
    $other = Organization::create(['name' => 'Other organization']);
    $exact = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Counting']);
    $stale = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Old name']);
    $foreign = Brand::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign name']);
    $fresh = collect([$exact]);
    for ($i = 1; $i <= 9; $i++) {
        $fresh->push(Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Comting '.$i]));
    }
    $entity = SearchEntities::all()['brands'];
    $hits = $fresh->concat([$stale, $foreign])->map(fn ($row) => [
        'id' => $row->id,
        'revision' => $entity->project($entity->query()->select('id'))->findOrFail($row->id)->search_revision,
    ])->all();
    $stale->update(['name' => 'Renamed']);
    config(['item_search.driver' => 'meilisearch', 'scout.meilisearch.key' => 'test-key']);
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('multiSearch')->andReturn(['results' => [['indexUid' => $entity->index(), 'hits' => $hits, 'totalHits' => count($hits)]]]);
    app()->instance(Client::class, $client);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'brands.view')->pluck('id'));
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id])
        ->getJson('/search?q=counting')->assertOk()->assertJsonPath('total', 10)
        ->assertJsonPath('groups.0.total', 10)->assertJsonCount(6, 'groups.0.results')
        ->assertJsonPath('groups.0.results.0.id', $exact->id)
        ->assertJsonMissing(['id' => $stale->id])->assertJsonMissing(['id' => $foreign->id]);
    $first = $this->getJson('/search?q=counting&type=brands&per_page=4&page=1')->assertOk()->assertJsonCount(4, 'groups.0.results');
    $second = $this->getJson('/search?q=counting&type=brands&per_page=4&page=2')->assertOk()->assertJsonCount(4, 'groups.0.results');
    $third = $this->getJson('/search?q=counting&type=brands&per_page=4&page=3')->assertOk()->assertJsonCount(2, 'groups.0.results');
    $actual = collect([$first, $second, $third])->flatMap(fn ($response) => array_column($response->json('groups.0.results'), 'id'))->all();
    expect($actual)->toBe($fresh->pluck('id')->all());
});

it('searches people by full name and vehicles by VIN without leaking other organizations', function () {
    [$user, $org] = searchWorkspace();
    $other = Organization::create(['name' => 'Other']);
    $person = Person::forceCreate(['organization_id' => $org->id, 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'middle_name' => 'Augusta']);
    $foreignPerson = Person::forceCreate(['organization_id' => $other->id, 'first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $vehicle = Vehicle::forceCreate(['organization_id' => $org->id, 'name' => 'Toyota', 'vin_number' => 'VIN-123456', 'icon' => 'car']);
    $vehicle->directory_service = ['registration_plate' => 'AA 1234 BB'];
    $vehicle->save();
    $foreignVehicle = Vehicle::forceCreate(['organization_id' => $other->id, 'name' => 'Toyota', 'vin_number' => 'VIN-123456', 'icon' => 'car']);
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id]);
    $this->getJson('/search?q=Ada%20Lovelace&type=persons')->assertOk()->assertJsonFragment([
        'id' => $person->id, 'name' => 'Ada Augusta Lovelace', 'href' => route('persons.show', [$org->id, $person->id], absolute: false),
    ])->assertJsonMissing(['id' => $foreignPerson->id]);
    $this->getJson('/search?q=VIN-123456&type=vehicles')->assertOk()->assertJsonFragment([
        'id' => $vehicle->id, 'href' => route('vehicles.show', [$org->id, $vehicle->id], absolute: false),
    ])->assertJsonMissing(['id' => $foreignVehicle->id]);
    $this->getJson('/search?q=AA%201234%20BB&type=vehicles')->assertOk()->assertJsonFragment(['id' => $vehicle->id]);
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::query()->whereIn('name', ['persons.view', 'vehicles.view'])->pluck('id'));
    $this->getJson('/search?q=Ada&type=persons')->assertOk()->assertJsonPath('groups', []);
    $this->getJson('/search?q=Toyota&type=vehicles')->assertOk()->assertJsonPath('groups', []);
});
