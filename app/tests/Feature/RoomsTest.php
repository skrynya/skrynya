<?php

use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Rooms\RoomFields;
use App\Services\Rooms\RoomFootprint;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function roomOwner(array $permissions = ['locations.view', 'floors.view', 'rooms.view', 'rooms.create', 'rooms.edit', 'rooms.delete', 'equipments.view', 'containers.view', 'items.view', 'vehicles.view']): array
{
    foreach ($permissions as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Room test']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $permissions)->pluck('id'));
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Main', 'code' => 'MAIN', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);

    return [$user, $org, $location, $floor];
}

it('creates and edits rooms with schema forms, dimensions, translations and default per floor', function () {
    [$user, $org, $location, $floor] = roomOwner();
    $user->setExtraKey('locale', 'uk')->save();
    $base = '/rooms/'.$org->id;
    $payload = ['floor_id' => $floor->id, 'friendly_name' => 'Office', 'room_number' => 1, 'icon' => 'house', 'is_active' => true, 'is_default' => true,
        'dimension' => ['width' => '4.5', 'length' => '6', 'height' => '3', 'unit' => 'm'],
        'translations' => ['uk' => ['friendly_name' => 'Кабінет']]];
    $this->actingAs($user)->post($base, $payload)->assertSessionHasNoErrors();
    $room = Room::query()->sole();
    expect($room->dimension->width)->toBe('4.5')->and($room->dimension->getUnitValue())->toBe('m')->and($room->is_default)->toBeTrue();
    $this->get($base.'?search='.urlencode('Кабінет'))->assertInertia(fn (Assert $page) => $page
        ->component('rooms/Index')->where('rooms.total', 1)->where('rooms.data.0.name', 'Кабінет')
        ->where('formSchemas.create.fields.0.key', 'floor_id')->where('formSchemas.create.fields.0.props.optionAvatars.0.value', $floor->id)
        ->where('filterGroups.0.key', 'location_id')->where('filterGroups.1.key', 'floor_id'));
    $this->get($base.'/'.$room->id)->assertInertia(fn (Assert $page) => $page->component('rooms/Show')
        ->where('room.edit.dimension.width', '4.5')->where('room.editTranslations.uk.friendly_name', 'Кабінет')
        ->where('activeSection', 'equipments')->where('room.floorId', $floor->id));
    $this->postJson($base, $payload)->assertUnprocessable()->assertJsonValidationErrors('room_number');
    $this->post($base, [...$payload, 'room_number' => 2, 'friendly_name' => 'Second'])->assertSessionHasNoErrors();
    expect($room->fresh()->is_default)->toBeFalse();
    $this->get('/floors/'.$org->id.'/'.$floor->id)->assertInertia(fn (Assert $page) => $page
        ->where('sections.rooms.total', 2)->where('sections.rooms.data.0.href', '/rooms/'.$org->id.'/'.$room->id)
        ->where('sectionNavigation.0.action.key', 'add-room')->has('roomContext.formSchemas.create'));
    $list = route('rooms.organization', ['organization' => $org->id, 'floor_id' => $floor->id, 'sort' => 'name-asc', 'page' => 2]);
    $detail = route('rooms.show', ['organization' => $org->id, 'room' => $room->id, 'section' => 'containers']);
    $update = $base.'/'.$room->id;
    $values = [...$payload, 'friendly_name' => 'Edited', 'is_default' => false];
    $this->withHeader('Referer', $list)->patch($update, $values)->assertSessionHasNoErrors()->assertRedirect($list);
    $this->withHeader('Referer', $detail)->patch($update, $values)->assertRedirect($detail);
    $this->withHeader('Referer', 'https://example.invalid/rooms/'.$org->id)->patch($update, $values)->assertRedirect($base);
    $this->withoutHeader('Referer')->patch($update.'?detail=1', $values)->assertRedirect($update);
    $vehicle = Vehicle::forceCreate(['organization_id' => $org->id, 'room_id' => $room->id, 'name' => 'Car', 'icon' => 'car']);
    $this->get($base.'/'.$room->id.'?section=vehicles')->assertInertia(fn (Assert $page) => $page->where('sections.vehicles.total', 1)->where('sections.vehicles.data.0.name', 'Car'));
    $this->deleteJson($base.'/'.$room->id)->assertUnprocessable()->assertJsonValidationErrors('room');
    $destination = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 2]);
    $this->patchJson($base.'/'.$room->id, [...$payload, 'floor_id' => $destination->id])->assertUnprocessable()->assertJsonValidationErrors('floor_id');
    $vehicle->update(['room_id' => null]);
    $this->delete($base.'/'.$room->id)->assertRedirect($base);
    $this->assertModelMissing($room);
});

it('filters by active location, floor, status and permissions without cross-tenant leakage', function () {
    [$user, $org, $location, $floor] = roomOwner(['locations.view', 'floors.view', 'rooms.view', 'rooms.create', 'rooms.edit', 'rooms.delete']);
    [$other, $foreignOrg, $foreignLocation, $foreignFloor] = roomOwner();
    $anotherLocation = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Other', 'code' => 'OTHER', 'type' => 'internal', 'icon' => 'map-pin']);
    $anotherFloor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $anotherLocation->id, 'floor_number' => 1]);
    $base = '/rooms/'.$org->id;
    $payload = ['friendly_name' => 'Room', 'floor_id' => $floor->id, 'room_number' => 1];
    $this->actingAs($user)->post($base, $payload)->assertSessionHasNoErrors();
    $room = Room::query()->sole();
    $this->post($base, [...$payload, 'floor_id' => $anotherFloor->id, 'is_active' => false])->assertSessionHasNoErrors();
    $this->get($base.'?floor_id='.$anotherFloor->id.'&status=inactive')->assertInertia(fn (Assert $page) => $page->where('rooms.total', 1)->where('rooms.data.0.isActive', false));
    $this->post(route('location.select'), ['organization_id' => $org->id, 'location_id' => $location->id])->assertRedirect();
    $this->get('/rooms')->assertInertia(fn (Assert $page) => $page->where('rooms.total', 1)->where('rooms.data.0.id', $room->id)->where('filterGroups.0.key', 'floor_id'));
    $this->get($base.'?has_items=1')->assertForbidden();
    $this->get($base.'?sort=items-count')->assertForbidden();
    $this->get($base.'/'.$room->id.'?section=items')->assertForbidden();
    $this->postJson($base, [...$payload, 'organization_id' => $foreignOrg->id])->assertConflict();
    $this->postJson($base, [...$payload, 'floor_id' => $foreignFloor->id])->assertNotFound();
    $this->get($base.'?floor_id='.$foreignFloor->id)->assertNotFound();
    $this->actingAs($other)->get($base.'/'.$room->id)->assertNotFound();
});

it('supports compact API, partial writes, private room media and related lists', function () {
    Storage::fake('local');
    [$user, $org, $location, $floor] = roomOwner();
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/rooms';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $image = imagecreatetruecolor(8, 4);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $this->postJson($base, ['floor_id' => $floor->id, 'friendly_name' => 'Storage', 'image' => $data, 'image_header' => $data, 'dimension' => ['width' => '5', 'unit' => 'm']])->assertCreated()->assertJsonPath('data.dimension.width', '5');
    $room = Room::sole();
    expect($room->icon)->toBe(Room::DEFAULT_ICON);
    $contract = '/organizations/{organization}/rooms';
    ApiContractShape::assert($this->getJson($base)->assertOk()->assertJsonMissingPath('data.0.dimension'), $contract);
    ApiContractShape::assert($this->getJson($base.'/'.$room->id)->assertOk(), $contract.'/{room}');
    foreach (['equipment', 'containers', 'items', 'vehicles'] as $relation) {
        ApiContractShape::assert($this->getJson($base.'/'.$room->id.'/'.$relation)->assertOk()->assertJsonPath('pagination.total', 0), $contract.'/{room}/'.$relation);
    }
    Storage::disk('local')->assertExists($room->image);
    $this->get($base.'/'.$room->id.'/media/image')->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->patchJson($base.'/'.$room->id, ['image' => null, 'friendly_name' => 'Storage 2'])->assertOk()->assertJsonPath('data.image', null)->assertJsonPath('data.dimension.width', '5');
    Storage::disk('local')->assertMissing($room->image);
    $this->deleteJson($base.'/'.$room->id)->assertNoContent();
    Storage::disk('local')->assertMissing($room->image_header);
});

it('resolves a room by its unique URL independently of the active organization', function () {
    [$user, $org, $location, $floor] = roomOwner();
    [$other, $foreignOrg, $foreignLocation, $foreignFloor] = roomOwner();
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'url' => 'main-storage', 'friendly_name' => 'Main storage', 'icon' => Room::DEFAULT_ICON]);
    $foreign = Room::forceCreate(['organization_id' => $foreignOrg->id, 'floor_id' => $foreignFloor->id, 'url' => 'foreign-room', 'friendly_name' => 'Foreign room', 'icon' => Room::DEFAULT_ICON]);
    $base = 'http://api.skrynya.test/api/v1';
    $this->getJson($base.'/rooms/'.$room->url)->assertUnauthorized();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);

    $detail = $this->getJson($base.'/organizations/'.$org->id.'/rooms/'.$room->id)->assertOk();
    $lookup = $this->withSession(['workspace.organization_id' => $foreignOrg->id])->getJson($base.'/rooms/'.$room->url)->assertOk()
        ->assertJsonPath('data.organization_id', $org->id)->assertJsonPath('data.id', $room->id)
        ->assertJsonPath('capabilities.canEdit', true);
    expect($lookup->json())->toBe($detail->json());
    ApiContractShape::assert($lookup, '/rooms/{url}');
    $this->getJson($base.'/rooms/'.$foreign->url)->assertNotFound();
    $this->getJson($base.'/rooms/not-found')->assertNotFound();
    $this->getJson($base.'/rooms/'.str_repeat('a', 256))->assertNotFound();

    // Membership in another organization does not inherit permissions from the active one.
    $user->organizations()->attach($foreignOrg->id);
    $this->getJson($base.'/rooms/'.$foreign->url)->assertForbidden();
    $role = $foreignOrg->roles()->firstOrFail();
    $foreignOrg->getConnection()->table('organization_role_user')->insert([
        'organization_id' => $foreignOrg->id, 'organization_role_id' => $role->id, 'user_id' => $user->id,
    ]);
    $this->getJson($base.'/rooms/'.$foreign->url)->assertOk()->assertJsonPath('data.organization_id', $foreignOrg->id);
    // Revocation takes effect on the next request, even with the same token.
    $user->organizations()->detach($foreignOrg->id);
    $this->getJson($base.'/rooms/'.$foreign->url)->assertNotFound();
});

it('uses the model field schema and the package dimension contract for both web and API', function () {
    [$user, $org, $location, $floor] = roomOwner();
    $base = '/rooms/'.$org->id;
    $fields = app(RoomFields::class)->schema(
        FormMode::Create, []
    )['fields'];
    $dimension = collect($fields)->firstWhere('key', 'dimension');
    expect($dimension['component'])->toBe('dimension')
        ->and($dimension['props']['defaultUnit'])->toBe('m')
        ->and(array_column($dimension['options'], 'value'))->toBe(DimensionUnit::values())
        ->and(collect($fields)->where('group', 'dimensions')->count())->toBe(1);
    $payload = ['floor_id' => $floor->id, 'friendly_name' => 'Measured room', 'dimension' => ['width' => '12.3456', 'height' => '2', 'unit' => 'cm']];
    $this->actingAs($user)->post($base, [...$payload, 'extra' => ['is_admin' => true], 'organization_id' => $org->id])->assertSessionHasNoErrors();
    $room = Room::query()->sole();
    expect($room->dimension->width)->toBe('12.3456')->and($room->dimension->getUnitValue())->toBe('cm');
    expect($room->getExtraKey('is_admin'))->toBeNull();
    $this->from(route('rooms.show', [$org->id, $room->id]))->patch($base.'/'.$room->id, [...$payload, 'dimension' => ['width' => '1.23456', 'unit' => 'm']])
        ->assertSessionHasErrors('dimension.width');
    $this->patch($base.'/'.$room->id, [...$payload, 'dimension' => ['width' => '1']])->assertSessionHasErrors('dimension.unit');
    foreach (['wrong', '-1', '0', '1e2', '1000000001', '0.00001', '1.2.3', '1,5'] as $invalid) {
        $this->patch($base.'/'.$room->id, [...$payload, 'dimension' => ['width' => $invalid, 'unit' => 'cm']])
            ->assertSessionHasErrors('dimension.width');
        expect($room->fresh()->dimension->width)->toBe('12.3456')
            ->and($room->fresh()->dimension->height)->toBe('2')
            ->and($room->fresh()->dimension->getUnitValue())->toBe('cm');
    }
    $this->patch($base.'/'.$room->id, [...$payload, 'dimension' => null])->assertSessionHasNoErrors();
    expect($room->fresh()->dimension)->toBeNull();
});

it('localizes room identifier validation on web and mobile according to the user locale', function () {
    [$user, $org, $location, $floor] = roomOwner();
    $user->setExtraKey('locale', 'uk')->save();
    $message = 'Ідентифікатор може містити лише латинські літери, цифри, дефіси та символи підкреслення.';
    $payload = ['floor_id' => $floor->id, 'friendly_name' => 'Test', 'url' => 'невірний url'];
    $this->actingAs($user)->post('/rooms/'.$org->id, $payload)->assertSessionHasErrors(['url' => $message]);
    $this->withToken($user->createToken('Phone', ['mobile'], now()->addHour())->plainTextToken)
        ->postJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/rooms', $payload)
        ->assertUnprocessable()->assertJsonPath('errors.url.0', $message)
        ->assertJsonPath('message', 'Надано некоректні дані.');
    $user->setExtraKey('locale', 'en')->save();
    // A new HTTP request resolves the authenticated user again.
    $this->app['auth']->forgetGuards();
    $this->withToken($user->createToken('Second phone', ['mobile'], now()->addHour())->plainTextToken)->postJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/rooms', $payload)
        ->assertUnprocessable()->assertJsonPath('errors.url.0', 'The identifier may contain only Latin letters, digits, hyphens, and underscores.');
    expect(Room::query()->count())->toBe(0);
});

it('composes literal search with floor and room numbers, parent names and tenant scope', function () {
    [$user, $org, $location, $floor] = roomOwner();
    [, $foreignOrg, $foreignLocation, $foreignFloor] = roomOwner();
    $location->update(['name' => 'Main%_']);
    $foreignLocation->update(['name' => 'Main%_']);
    $floor->update(['floor_number' => 23, 'translations' => ['uk' => ['display_label' => 'Поверх%_']]]);
    $foreignFloor->update(['floor_number' => 23, 'translations' => ['uk' => ['display_label' => 'Поверх%_']]]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 234,
        'url' => 'literal-room', 'friendly_name' => 'Local', 'icon' => 'house', 'translations' => ['uk' => ['friendly_name' => 'Кімната%_']]]);
    Room::forceCreate(['organization_id' => $foreignOrg->id, 'floor_id' => $foreignFloor->id, 'room_number' => 234,
        'url' => 'foreign-room', 'friendly_name' => 'Foreign', 'icon' => 'house', 'translations' => ['uk' => ['friendly_name' => 'Кімната%_']]]);
    $otherLocation = Location::forceCreate(['organization_id' => $org->id, 'name' => 'MainXX', 'code' => 'OTHER', 'type' => 'internal', 'icon' => 'map-pin']);
    $otherFloor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $otherLocation->id, 'floor_number' => 9, 'display_label' => 'ПоверхXX']);
    Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $otherFloor->id, 'room_number' => 9, 'url' => 'wildcard-room', 'friendly_name' => 'КімнатаXX', 'icon' => 'house']);

    $this->actingAs($user);
    foreach (['Main%_', 'Поверх%_', '23'] as $term) {
        $this->get('/floors/'.$org->id.'?search='.urlencode($term))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('floors.total', 1)->where('floors.data.0.id', $floor->id));
    }
    foreach (['Main%_', 'Кімната%_', '234'] as $term) {
        $this->get('/rooms/'.$org->id.'?search='.urlencode($term))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('rooms.total', 1)->where('rooms.data.0.id', $room->id));
    }
});

it('sorts rooms by translated friendly names, fallback locales and base values', function () {
    [$user, $org, , $floor] = roomOwner();
    $user->setExtraKey('locale', 'uk')->save();
    config(['translations.locale' => 'uk', 'translations.fallback_locale' => 'en']);
    $alpha = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 1,
        'url' => 'sort-alpha', 'friendly_name' => 'Zulu', 'icon' => 'house', 'translations' => ['friendly_name' => ['en' => 'Alpha']]]);
    $beta = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 2,
        'url' => 'sort-beta', 'friendly_name' => 'Zulu', 'icon' => 'house', 'translations' => ['uk' => ['name' => 'Beta'], 'en' => ['friendly_name' => 'Aardvark']]]);
    $gamma = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 3,
        'url' => 'sort-gamma', 'friendly_name' => 'Gamma', 'icon' => 'house']);
    $base = '/rooms/'.$org->id;
    $this->actingAs($user)->get($base.'?sort=name-asc')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rooms.data.0.id', $alpha->id)->where('rooms.data.0.name', 'Alpha')
        ->where('rooms.data.1.id', $beta->id)->where('rooms.data.1.name', 'Beta')->where('rooms.data.2.id', $gamma->id));
    $this->get($base.'?sort=name-desc')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rooms.data.0.id', $gamma->id)->where('rooms.data.2.id', $alpha->id));
});

it('shows a dimensioned room scene with only direct inventory candidates and explicit membership, and allows an irregular footprint', function () {
    [$user, $org, $location, $floor] = roomOwner(['locations.view', 'floors.view', 'rooms.view', 'rooms.create', 'rooms.edit', 'equipments.view', 'equipments.edit', 'containers.view', 'containers.edit', 'items.view', 'items.edit']);
    $this->actingAs($user);
    $size = ['width' => 6, 'length' => 5, 'height' => 3, 'unit' => 'm'];
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Room', 'url' => 'layout-room', 'icon' => 'house', 'dimension' => $size]);
    $room->setExtraKey('note', 'retain')->save();
    $incomplete = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Incomplete', 'url' => 'layout-incomplete', 'icon' => 'house', 'dimension' => ['width' => 2, 'unit' => 'm']]);
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'BOX', 'parent_type' => 'room', 'parent_id' => $room->id, 'dimension' => ['width' => 40, 'length' => 30, 'height' => 20, 'unit' => 'cm']]);
    $nested = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Nested', 'code' => 'NESTED', 'parent_container_id' => $container->id]);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive']);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'CAB', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'room', 'parent_id' => $room->id, 'dimension' => ['width' => 80, 'length' => 40, 'height' => 180, 'unit' => 'cm']]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Direct', 'total_quantity' => 2]);
    $room->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $container->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $pivot = DB::table('item_room')->sole();
    $base = '/rooms/'.$org->id.'/'.$room->id;
    $url = $base.'/layout';
    $href = $base.'?section=layout';
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization', null)->where('sectionNavigation.3.key', 'layout')->where('sectionNavigation.3.count', null));
    $this->get('/rooms/'.$org->id.'/'.$incomplete->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization', null)->where('sectionNavigation', fn ($entries) => ! collect($entries)->contains('key', 'layout')));
    $this->get('/rooms/'.$org->id.'/'.$incomplete->id.'?section=layout')->assertForbidden();
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('activeSection', 'layout')->where('visualization.width', 6000)->where('visualization.depth', 5000)->where('visualization.height', 3000)
        ->has('visualization.objects', 3)->where('visualization.objects.0.key', 'item_room:'.$pivot->id)->where('visualization.objects.1.key', 'container:'.$container->id)->where('visualization.objects.2.key', 'equipment:'.$equipment->id)
        ->where('visualization.objects.0.included', false)->where('visualization.objects.1.included', false)->where('visualization.objects.2.included', false)
        ->where('visualization.footprint', null));
    $epoch = SpatialPoseWriter::epoch();
    foreach (['item_room:'.$pivot->id, 'container:'.$container->id, 'equipment:'.$equipment->id] as $key) {
        $this->patch($url, ['epoch' => $epoch, 'key' => $key, 'selected' => true])->assertSessionHasNoErrors();
    }
    $this->patchJson($url, ['epoch' => $epoch, 'key' => 'container:'.$nested->id, 'selected' => true])->assertNotFound();
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization.objects.0.included', true)->where('visualization.objects.1.included', true)->where('visualization.objects.2.included', true));
    $revision = RoomFootprint::revision($room);
    $lShape = [['x' => 0, 'z' => 0], ['x' => 10000, 'z' => 0], ['x' => 10000, 'z' => 4000], ['x' => 4000, 'z' => 4000], ['x' => 4000, 'z' => 10000], ['x' => 0, 'z' => 10000]];
    $crossing = [['x' => 0, 'z' => 0], ['x' => 10000, 'z' => 10000], ['x' => 0, 'z' => 10000], ['x' => 10000, 'z' => 0]];
    $this->patchJson($url.'/shape', ['epoch' => $epoch, 'revision' => $revision, 'footprint' => $crossing])->assertUnprocessable()->assertJsonValidationErrors('footprint');
    $this->patch($url.'/shape', ['epoch' => $epoch, 'revision' => $revision, 'footprint' => $lShape])->assertSessionHasNoErrors();
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization.footprint', $lShape));
    expect($room->fresh()->getExtraKey('note'))->toBe('retain');
    $this->patchJson($url.'/shape', ['epoch' => $epoch, 'revision' => $revision, 'footprint' => null])->assertUnprocessable();
    $newRevision = RoomFootprint::revision($room->fresh());
    $this->patch($url.'/shape', ['epoch' => $epoch, 'revision' => $newRevision, 'footprint' => null])->assertSessionHasNoErrors();
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization.footprint', null));
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['locations.view', 'floors.view', 'rooms.view'])->pluck('id'));
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->has('visualization.objects', 0));
    $this->patchJson($url.'/shape', ['epoch' => $epoch, 'revision' => $revision, 'footprint' => $lShape])->assertForbidden();
});
