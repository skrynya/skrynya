<?php

use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Rooms\RoomFootprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Support\ApiContractShape;

function spatialApiFixture(): array
{
    $grants = ['locations.view', 'floors.view', 'rooms.view', 'containers.view', 'equipments.view', 'shelfs.view', 'items.view', 'serial_numbers.view'];
    foreach ($grants as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Layout API']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $grants)->pluck('id'));
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Storage', 'code' => 'storage', 'type' => 'internal', 'icon' => 'house']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Office', 'url' => 'office-layout', 'icon' => 'house', 'dimension' => ['width' => 6, 'length' => 5, 'height' => 3, 'unit' => 'm']]);
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'BOX', 'parent_type' => 'room', 'parent_id' => $room->id, 'dimension' => ['width' => 60, 'length' => 40, 'height' => 30, 'unit' => 'cm']]);
    $child = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Nested box', 'code' => 'NESTED', 'parent_container_id' => $box->id, 'dimension' => ['width' => 20, 'length' => 10, 'height' => 5, 'unit' => 'cm']]);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive']);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'CAB', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'room', 'parent_id' => $room->id, 'dimension' => ['width' => 80, 'length' => 40, 'height' => 180, 'unit' => 'cm'], 'extra' => ['cabinet_overview' => ['wall_color' => '#112233']]]);
    $left = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $right = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'right']);
    $shelf = $left->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1, 'dimension' => ['width' => 30, 'length' => 40, 'height' => 20, 'unit' => 'cm']]);
    $otherShelf = $right->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1, 'dimension' => ['width' => 50, 'length' => 40, 'height' => 30, 'unit' => 'cm']]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Part', 'total_quantity' => 10, 'dimension' => ['width' => 10, 'length' => 8, 'height' => 5, 'unit' => 'cm']]);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'PRIVATE-SERIAL', 'dimension' => ['width' => 12, 'unit' => 'cm']]);
    $shelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1, 'serial_number_id' => $serial->id]);
    $room->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $box->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '1.2500']);
    $otherShelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $unselected = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Not in visualization', 'total_quantity' => 4]);
    foreach ([$shelf, $room, $box] as $surface) {
        $surface->items()->attach($unselected->id, ['organization_id' => $org->id, 'quantity' => 1]);
    }
    $equipment->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $position = ['x' => 2500, 'z' => 7500, 'y_mm' => 12, 'yaw' => 90, 'pitch' => 270];
    foreach (['item_room', 'item_container', 'item_equipment', 'item_shelf'] as $table) {
        $pivot = DB::table($table)->where('item_id', $item->id)->orderBy('id')->first();
        DB::table('layout_positions')->insert(['id' => app(Shortflake::class)->next(), 'organization_id' => $org->id, $table.'_id' => $pivot->id, ...$position]);
    }
    foreach (['container_id' => $box->id, 'equipment_id' => $equipment->id] as $column => $id) {
        DB::table('layout_positions')->insert(['id' => app(Shortflake::class)->next(), 'organization_id' => $org->id, $column => $id, ...$position]);
    }
    DB::table('layout_positions')->insert(['id' => app(Shortflake::class)->next(), 'organization_id' => $org->id, 'container_id' => $child->id]);
    $footprint = [['x' => 0, 'z' => 0], ['x' => 10000, 'z' => 0], ['x' => 10000, 'z' => 4000], ['x' => 4000, 'z' => 4000], ['x' => 4000, 'z' => 10000], ['x' => 0, 'z' => 10000]];
    RoomFootprint::save($room, $footprint);

    return compact('user', 'org', 'room', 'floor', 'box', 'child', 'equipment', 'type', 'location', 'shelf', 'otherShelf', 'item', 'serial', 'position', 'footprint');
}

it('returns complete explicit layouts with normalized saved positions, exact identities, nested links and irregular rooms', function (): void {
    ['user' => $user, 'org' => $org, 'room' => $room, 'box' => $box, 'child' => $child, 'equipment' => $equipment, 'shelf' => $shelf, 'item' => $item, 'serial' => $serial, 'position' => $position, 'footprint' => $footprint] = spatialApiFixture();
    Storage::fake('local');
    $image = 'inventory/equipments/'.$org->id.'/'.$equipment->id.'/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp';
    Storage::disk('local')->put($image, 'test-image');
    $equipment->update(['image' => $image]);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id;
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $before = DB::table('layout_positions')->orderBy('id')->get()->toArray();
    $roomResponse = $this->getJson($base.'/rooms/'.$room->id.'/layout')->assertOk()
        ->assertJsonPath('data.dimension_mm.width', 6000)->assertJsonPath('data.footprint', $footprint)->assertJsonCount(3, 'data.objects')
        ->assertJsonPath('data.objects.0.id', $item->id)->assertJsonPath('data.objects.0.position', $position)
        ->assertJsonPath('data.objects.1.id', $box->id)->assertJsonPath('data.objects.2.id', $equipment->id);
    ApiContractShape::assert($roomResponse, '/organizations/{organization}/rooms/{room}/layout');
    $media = $roomResponse->json('data.objects.2.image');
    expect($media)->toStartWith('/api/v1/organizations/'.$org->id.'/equipments/'.$equipment->id.'/media/image');
    $this->get('http://api.skrynya.test'.$media)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $containerResponse = $this->getJson($base.'/containers/'.$box->id.'/layout')->assertOk()
        ->assertJsonCount(2, 'data.objects')->assertJsonPath('data.objects.0.quantity', '1.2500')
        ->assertJsonPath('data.objects.1.id', $child->id)->assertJsonPath('data.objects.1.position.x', null)->assertJsonPath('data.objects.1.position.yaw', null);
    ApiContractShape::assert($containerResponse, '/organizations/{organization}/containers/{container}/layout');
    $equipmentResponse = $this->getJson($base.'/equipments/'.$equipment->id.'/layout')->assertOk()
        ->assertJsonCount(1, 'data.objects')->assertJsonPath('data.wall_color', '#112233')->assertJsonPath('data.has_back_wall', true)
        ->assertJsonPath('data.sections.0.shelves.0.dimension_mm.width', 300)->assertJsonPath('data.sections.1.shelves.0.dimension_mm.width', 500)
        ->assertJsonPath('data.sections.1.shelves.0.objects', []);
    ApiContractShape::assert($equipmentResponse, '/organizations/{organization}/equipments/{equipment}/layout');
    $shelfResponse = $this->getJson($base.'/equipments/'.$equipment->id.'/shelves/'.$shelf->id.'/layout')->assertOk()
        ->assertJsonCount(1, 'data.objects')->assertJsonPath('data.objects.0.serial_number', 'PRIVATE-SERIAL')->assertJsonPath('data.objects.0.serial_number_id', $serial->id)
        ->assertJsonPath('data.objects.0.dimension_mm.width', 120)->assertJsonPath('data.objects.0.dimension_mm.depth', 80)
        ->assertJsonPath('data.objects.0.position', $position)->assertJsonPath('data.objects.0.placement_id', DB::table('item_shelf')->where('serial_number_id', $serial->id)->value('id'));
    ApiContractShape::assert($shelfResponse, '/organizations/{organization}/equipments/{equipment}/shelves/{shelf}/layout');
    expect($shelfResponse->json('data'))->toBe($equipmentResponse->json('data.sections.0.shelves.0'));
    expect(DB::table('layout_positions')->orderBy('id')->get()->toArray())->toEqual($before);
});

it('requires dimensions for enclosures and restricts reads, shelf ownership, serials and media to authorized callers', function (): void {
    ['user' => $user, 'org' => $org, 'room' => $room, 'box' => $box, 'equipment' => $equipment, 'shelf' => $shelf, 'location' => $location, 'type' => $type] = spatialApiFixture();
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id;
    $roomUrl = $base.'/rooms/'.$room->id.'/layout';
    $boxUrl = $base.'/containers/'.$box->id.'/layout';
    $cabinetUrl = $base.'/equipments/'.$equipment->id.'/layout';
    $shelfUrl = $base.'/equipments/'.$equipment->id.'/shelves/'.$shelf->id.'/layout';
    $this->getJson($roomUrl)->assertUnauthorized();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $foreign = Organization::factory()->create();
    $foreignBox = Container::forceCreate(['organization_id' => $foreign->id, 'friendly_name' => 'Foreign', 'code' => 'FOREIGN']);
    $this->getJson($base.'/containers/'.$foreignBox->id.'/layout')->assertNotFound();
    $other = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Other cabinet', 'code' => 'OTHER', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $this->getJson($base.'/equipments/'.$other->id.'/shelves/'.$shelf->id.'/layout')->assertNotFound();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['locations.view', 'floors.view', 'rooms.view', 'containers.view', 'equipments.view', 'shelfs.view', 'items.view'])->pluck('id'));
    $this->getJson($shelfUrl)->assertOk()->assertJsonPath('data.objects.0.serial_number', null)->assertJsonPath('data.objects.0.serial_number_id', null)->assertJsonPath('data.objects.0.dimension_mm.width', 100);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['locations.view', 'floors.view', 'rooms.view', 'containers.view', 'equipments.view'])->pluck('id'));
    $this->getJson($shelfUrl)->assertForbidden();
    $this->getJson($cabinetUrl)->assertOk()->assertJsonPath('data.sections', [])->assertJsonPath('data.objects', []);
    $this->getJson($roomUrl)->assertOk()->assertJsonCount(2, 'data.objects');
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['locations.view', 'floors.view', 'rooms.view', 'containers.view'])->pluck('id'));
    $this->getJson($cabinetUrl)->assertForbidden();
    $this->getJson($base.'/equipments/'.$equipment->id.'/media/image')->assertForbidden();
    $this->getJson($roomUrl)->assertOk()->assertJsonCount(1, 'data.objects');
    $room->update(['dimension' => null]);
    $box->update(['dimension' => null]);
    ApiContractShape::assert($this->getJson($roomUrl)->assertUnprocessable()->assertJsonValidationErrors('layout'), '/organizations/{organization}/rooms/{room}/layout');
    ApiContractShape::assert($this->getJson($boxUrl)->assertUnprocessable()->assertJsonValidationErrors('layout'), '/organizations/{organization}/containers/{container}/layout');
    $org->roles()->firstOrFail()->permissions()->sync([]);
    $this->getJson($roomUrl)->assertForbidden();
    $this->getJson($boxUrl)->assertForbidden();
});

it('saves and resets coordinates using all four mobile routes and rejects stale tokens without changing stock', function (): void {
    ['user' => $user, 'org' => $org, 'room' => $room, 'box' => $box, 'equipment' => $equipment, 'shelf' => $shelf, 'item' => $item] = spatialApiFixture();
    $grants = ['rooms.edit', 'containers.edit', 'equipments.layout-edit', 'items.edit', 'equipments.edit'];
    foreach ($grants as $name) {
        $org->roles()->firstOrFail()->permissions()->syncWithoutDetaching([OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])->id]);
    }
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id;
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $routes = [
        '/rooms/'.$room->id.'/layout' => '/rooms/{room}/layout',
        '/containers/'.$box->id.'/layout' => '/containers/{container}/layout',
        '/equipments/'.$equipment->id.'/layout' => '/equipments/{equipment}/layout',
        '/equipments/'.$equipment->id.'/shelves/'.$shelf->id.'/layout' => '/equipments/{equipment}/shelves/{shelf}/layout',
    ];
    $position = ['x' => 1200, 'z' => 3400, 'y_mm' => 50, 'yaw' => 180, 'pitch' => 90];
    foreach ($routes as $actual => $contract) {
        $url = $base.$actual;
        $read = $this->getJson($url)->assertOk()->assertJsonPath('capabilities.canEditLayout', true)->assertJsonPath('data.objects.0.capabilities.canEditPosition', true);
        $object = $read->json('data.objects.0');
        $payload = ['key' => $object['key'], 'epoch' => $read->json('epoch'), 'generation' => $object['generation'], 'revision' => $object['revision'], 'position' => $position];
        $patch = $this->patchJson($url, $payload)->assertOk()->assertJsonPath('data.objects.0.position', $position)->assertJsonPath('data.objects.0.generation', $object['generation']);
        ApiContractShape::assert($patch, '/organizations/{organization}'.$contract, 'patch');
        expect($patch->json('data.objects.0.revision'))->not->toBe($object['revision']);
        $this->patchJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('layout');
        $payload['revision'] = $patch->json('data.objects.0.revision');
        $this->patchJson($url, [...$payload, 'epoch' => 'old-restore-epoch'])->assertUnprocessable()->assertJsonValidationErrors('layout');
        $this->patchJson($url, [...$payload, 'position' => ['x' => 100]])->assertUnprocessable()->assertJsonValidationErrors('position');
        $this->patchJson($url, [...$payload, 'position' => []])->assertUnprocessable();
        $this->patchJson($url, [...$payload, 'position' => [...$position, 'x' => 10001]])->assertUnprocessable()->assertJsonValidationErrors('position.x');
        $this->getJson($url)->assertOk()->assertJsonPath('data.objects.0.position', $position);
        $this->patchJson($url, [...$payload, 'position' => null])->assertOk()->assertJsonPath('data.objects.0.position.x', null)->assertJsonPath('data.objects.0.position.z', null);
    }
    expect(DB::table('layout_positions')->count())->toBe(7)
        ->and($item->fresh()->total_quantity)->toEqual('10.0000')
        ->and(DB::table('item_room')->count())->toBe(2)
        ->and(DB::table('item_shelf')->count())->toBe(3);
    // Explicitly setting a new pose includes exactly that placement, not every candidate.
    $pivot = DB::table('item_room')->where('item_id', '!=', $item->id)->sole();
    $roomUrl = $base.'/rooms/'.$room->id.'/layout';
    $epoch = $this->getJson($roomUrl)->assertOk()->json('epoch');
    $this->patchJson($roomUrl, ['key' => 'item_room:'.$pivot->id, 'epoch' => $epoch, 'generation' => null, 'revision' => null, 'position' => $position])
        ->assertOk()->assertJsonCount(4, 'data.objects')->assertJsonPath('data.objects.1.placement_id', $pivot->id);
});

it('refuses coordinate writes outside the actual surface or without object, surface and serial permissions', function (): void {
    ['user' => $user, 'org' => $org, 'room' => $room, 'box' => $box, 'equipment' => $equipment, 'shelf' => $shelf, 'otherShelf' => $otherShelf] = spatialApiFixture();
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id;
    $roomUrl = $base.'/rooms/'.$room->id.'/layout';
    $boxUrl = $base.'/containers/'.$box->id.'/layout';
    $shelfUrl = $base.'/equipments/'.$equipment->id.'/shelves/'.$shelf->id.'/layout';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $read = $this->getJson($roomUrl)->assertOk()->assertJsonPath('capabilities.canEditLayout', false);
    $object = $read->json('data.objects.0');
    $position = ['x' => 100, 'z' => 110, 'y_mm' => 0, 'yaw' => 0, 'pitch' => 0];
    $payload = ['key' => $object['key'], 'epoch' => $read->json('epoch'), 'generation' => $object['generation'], 'revision' => $object['revision'], 'position' => $position];
    $this->patchJson($roomUrl, $payload)->assertForbidden();
    $role = $org->roles()->firstOrFail();
    foreach (['rooms.edit', 'containers.edit', 'equipments.layout-edit'] as $grant) {
        $role->permissions()->syncWithoutDetaching([OrganizationPermission::firstOrCreate(['name' => $grant, 'guard_name' => 'web'])->id]);
    }
    $this->patchJson($roomUrl, $payload)->assertForbidden(); // No item edit.
    $role->permissions()->syncWithoutDetaching([OrganizationPermission::firstOrCreate(['name' => 'items.edit', 'guard_name' => 'web'])->id]);
    $this->patchJson($boxUrl, $payload)->assertNotFound(); // Room pivot cannot be written on a container.
    $shelfRead = $this->getJson($shelfUrl)->assertOk();
    $shelfObject = $shelfRead->json('data.objects.0');
    $shelfPayload = ['key' => $shelfObject['key'], 'epoch' => $shelfRead->json('epoch'), 'generation' => $shelfObject['generation'], 'revision' => $shelfObject['revision'], 'position' => $position];
    $this->patchJson($base.'/equipments/'.$equipment->id.'/shelves/'.$otherShelf->id.'/layout', $shelfPayload)->assertNotFound();
    $role->permissions()->detach(OrganizationPermission::where('name', 'serial_numbers.view')->value('id'));
    $this->getJson($shelfUrl)->assertOk()->assertJsonPath('data.objects.0.capabilities.canEditPosition', false);
    $this->patchJson($shelfUrl, $shelfPayload)->assertForbidden();
    $role->permissions()->detach(OrganizationPermission::where('name', 'shelfs.view')->value('id'));
    $this->patchJson($shelfUrl, $shelfPayload)->assertForbidden();
    $this->getJson($roomUrl)->assertOk()->assertJsonPath('data.objects.0.position', $object['position']);
});
