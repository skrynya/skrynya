<?php

use App\Models\Floor\Floor;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Items\Tag;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function dashboardOwner(array $names): array
{
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Dashboard org']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

it('reports authorized live counts, daily history, categories and recent changes without cross-organization leakage', function () {
    $this->travelTo(now()->startOfDay()->addHours(12));
    [$user, $org] = dashboardOwner(['items.view', 'categories.view', 'item_types.view', 'containers.view', 'locations.view', 'floors.view', 'rooms.view', 'equipments.view', 'shelfs.view', 'serial_numbers.view']);
    [, $foreign] = dashboardOwner([]);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Normal', 'code' => 'normal']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Visible', 'item_type_id' => $type->id, 'total_quantity' => 2]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Older', 'total_quantity' => 3, 'created_at' => now()->subDays(8), 'updated_at' => now()->subDays(8)]);
    Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Foreign secret', 'total_quantity' => 100]);
    $category = Category::forceCreate(['organization_id' => $org->id, 'name' => 'Tools']);
    $item->categories()->attach($category->id, ['organization_id' => $org->id]);
    $this->actingAs($user)->get('/dashboard?days=7')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')->where('report.days', 7)->where('report.kpis.0.key', 'items')
        ->where('report.kpis.0.count', 2)->where('report.kpis.0.created', 1)->where('report.kpis.0.previous_created', 1)
        ->has('report.kpis.0.series', 7)->has('report.kpis.0.previous_series', 7)->where('report.stock.0.quantity', '5.0000'));
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/dashboard';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->getJson($api.'?days=7')->assertOk()->assertJsonPath('data.kpis.0.count', 2);
    ApiContractShape::assert($response, '/organizations/{organization}/dashboard');
    $metric = $response->json('data.kpis.0');
    expect(collect($metric['series'])->sum('count'))->toBe(1)
        ->and(collect($metric['previous_series'])->sum('count'))->toBe(1)
        ->and(collect($metric['previous_series'])->firstWhere('date', now()->subDays(8)->toDateString())['count'])->toBe(1);
    expect(collect($response->json('data.distributions'))->firstWhere('key', 'categories')['rows'][0]['count'])->toBe(1);
    expect($response->getContent())->not->toContain('Foreign secret');
    $this->getJson(str_replace((string) $org->id, (string) $foreign->id, $api))->assertNotFound();
    $this->getJson($api.'?days=8')->assertUnprocessable();
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::whereIn('name', ['items.view', 'categories.view'])->pluck('id'));
    $restricted = $this->getJson($api)->assertOk()->json('data');
    expect(collect($restricted['counts'])->pluck('key')->all())->not->toContain('items', 'categories', 'serial_numbers');
    expect($restricted['recent_activity'])->toBe([])->and($restricted['stock'])->toBe([]);
});

it('scopes actual quantities and serial locations through rooms, equipment and nested containers', function () {
    [$user, $org] = dashboardOwner(['locations.view', 'floors.view', 'rooms.view', 'equipments.view', 'shelfs.view', 'containers.view', 'items.view', 'serial_numbers.view']);
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Main', 'code' => 'MAIN', 'type' => 'internal', 'icon' => 'map-pin']);
    $other = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Other', 'code' => 'OTHER', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 1, 'url' => 'room-one', 'friendly_name' => 'Office', 'icon' => 'house']);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive', 'color' => '#334455']);
    $eq = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'CAB', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'room', 'parent_id' => $room->id]);
    $root = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Root', 'code' => 'ROOT', 'parent_type' => 'equipment', 'parent_id' => $eq->id]);
    $child = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Child', 'code' => 'CHILD', 'parent_container_id' => $root->id]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Placed', 'total_quantity' => 10]);
    $item->storageContainers()->attach($child->id, ['organization_id' => $org->id, 'quantity' => 2]);
    $item->rooms()->attach($room->id, ['organization_id' => $org->id, 'quantity' => 1]);
    SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'PLACED', 'status' => 'attached', 'location_type' => 'container', 'location_id' => $child->id]);
    SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'UNPLACED']);
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id, 'workspace.location_id' => $location->id])
        ->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->where('report.location_id', $location->id)->where('report.stock.0.quantity', '3.0000'));
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/dashboard';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $report = $this->getJson($api.'?location_id='.$location->id)->assertOk()->json('data');
    $counts = collect($report['counts'])->pluck('count', 'key');
    expect($counts['items'])->toBe(1)->and($counts['containers'])->toBe(2)->and($counts['serial_numbers'])->toBe(1);
    expect($report['stock'][0]['quantity'])->toBe('3.0000');
    expect($report['locations'][0]['id'])->toBe($location->id);
    expect(collect($this->getJson($api.'?location_id='.$other->id)->assertOk()->json('data.counts'))->firstWhere('key', 'items')['count'])->toBe(0);
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::where('name', 'rooms.view')->value('id'));
    $hidden = $this->getJson($api.'?location_id='.$location->id)->assertOk()->json('data');
    expect(collect($hidden['counts'])->firstWhere('key', 'items')['count'])->toBe(0);
    expect($hidden['stock'])->toBe([]);
});

it('provides exact stock state and brand and tag breakdowns with independent permissions', function () {
    [$user, $org] = dashboardOwner(['items.view', 'brands.view', 'tags.view']);
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Visible brand']);
    $tag = Tag::forceCreate(['organization_id' => $org->id, 'name' => 'Visible tag']);
    $stocked = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Stocked', 'brand_id' => $brand->id, 'total_quantity' => 3]);
    $stocked->tags()->attach($tag->id, ['organization_id' => $org->id]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Empty', 'brand_id' => $brand->id, 'total_quantity' => 0]);
    Item::forceCreate(['organization_id' => $org->id, 'name' => 'Virtual', 'bundle_mode' => 'virtual', 'total_quantity' => 0]);
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/dashboard';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $report = $this->getJson($api)->assertOk()->json('data');
    $details = collect($report['kpis'][0]['details'])->pluck('count', 'key');
    expect($details['in_stock'])->toBe(1)->and($details['out_of_stock'])->toBe(1)
        ->and($details['virtual_bundles'])->toBe(1)->and($details['negative_stock'])->toBe(0);
    $distributions = collect($report['distributions'])->keyBy('key');
    expect($distributions['brands']['rows'][0]['count'])->toBe(2)
        ->and($distributions['tags']['rows'][0]['count'])->toBe(1);
    $org->roles()->firstOrFail()->permissions()->detach(OrganizationPermission::whereIn('name', ['brands.view', 'tags.view'])->pluck('id'));
    $restricted = $this->getJson($api)->assertOk()->json('data');
    expect(collect($restricted['distributions'])->pluck('key')->all())->not->toContain('brands', 'tags');
});

it('supports an inclusive custom period and compares its exact previous interval', function () {
    $this->travelTo(now()->startOfDay()->addHours(12));
    [$user, $org] = dashboardOwner(['items.view']);
    foreach ([0, 2, 3, 4, 5, 6, 7, 8] as $daysAgo) {
        Item::forceCreate(['organization_id' => $org->id, 'name' => 'Item '.$daysAgo, 'total_quantity' => 1,
            'created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays($daysAgo)]);
    }
    $start = now()->subDays(5)->toDateString();
    $end = now()->subDays(3)->toDateString();
    $query = '?start_date='.$start.'&end_date='.$end;
    $this->actingAs($user)->get('/dashboard'.$query)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('report.custom_period', true)->where('report.days', 3)->where('report.start_date', $start)->where('report.end_date', $end));
    $api = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/dashboard';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->getJson($api.$query)->assertOk()->assertJsonPath('data.kpis.0.created', 3)
        ->assertJsonPath('data.kpis.0.previous_created', 3)->assertJsonPath('data.kpis.0.count', 8);
    ApiContractShape::assert($response, '/organizations/{organization}/dashboard');
    expect($response->json('data.kpis.0.previous_series.0.date'))->toBe(now()->subDays(8)->toDateString());
    $this->getJson($api.'?start_date='.$end.'&end_date='.$end)->assertOk()->assertJsonPath('data.days', 1);
    foreach ([
        '?start_date='.$start,
        '?end_date='.$end,
        '?start_date='.$end.'&end_date='.$start,
        $query.'&days=7',
        '?start_date='.now()->subDays(366)->toDateString().'&end_date='.now()->toDateString(),
        '?start_date='.$start.'&end_date='.now()->addDay()->toDateString(),
    ] as $invalid) {
        $this->getJson($api.$invalid)->assertUnprocessable();
    }
    $this->getJson($api.'?days=7')->assertOk()->assertJsonPath('data.custom_period', false);
});
