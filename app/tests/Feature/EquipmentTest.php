<?php

use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\EquipmentType;
use App\Models\Storage\Shelf;
use App\Models\User;
use App\Services\Items\ItemBundleInstances;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemQuickPlacement;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Shortflake\Shortflake;

function equipmentOwner(): array
{
    $names = ['equipments.view', 'equipments.create', 'equipments.edit', 'equipments.delete', 'equipments.layout-edit', 'equipment_types.view', 'shelfs.view', 'shelfs.create', 'shelfs.edit', 'shelfs.delete', 'locations.view', 'floors.view', 'rooms.view', 'items.view', 'items.edit', 'containers.view', 'containers.edit', 'serial_numbers.view', 'serial_numbers.edit'];
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Equipment organization']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Storage', 'code' => 'storage', 'icon' => 'house', 'type' => 'internal']);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'name' => 'Cabinet', 'code' => 'cabinet', 'icon' => 'archive', 'color' => '#334455']);

    return [$user, $org, $location, $type];
}

it('reads legacy cabinet color and updates only that appearance value with layout permission', function () {
    [$user, $org, $location, $type] = equipmentOwner();
    $cabinet = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Painted cabinet', 'code' => 'painted', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id, 'extra' => ['cabinet_overview' => ['wall_color' => '#FFD478', 'other_setting' => 'preserve'], 'note' => 'keep']]);
    $url = '/equipments/'.$org->id.'/'.$cabinet->id;
    $this->actingAs($user)->get($url.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.wallColor', '#ffd478'));
    $this->patchJson($url.'/layout/color', ['wall_color' => 'url(https://example.com)'])->assertUnprocessable()->assertJsonValidationErrors('wall_color');
    $this->patchJson($url.'/layout/color', [])->assertUnprocessable()->assertJsonValidationErrors('wall_color');
    $this->patch($url.'/layout/color', ['wall_color' => '#AABBCC'])->assertSessionHasNoErrors()->assertRedirect($url.'?section=layout');
    expect($cabinet->fresh()->getExtraKey('cabinet_overview.wall_color'))->toBe('#aabbcc');
    expect($cabinet->fresh()->getExtraKey('cabinet_overview.other_setting'))->toBe('preserve');
    expect($cabinet->fresh()->getExtraKey('note'))->toBe('keep');
    $this->get($url.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.wallColor', '#aabbcc'));
    $this->patch($url.'/layout/color', ['wall_color' => null])->assertSessionHasNoErrors();
    expect($cabinet->fresh()->hasExtraKey('cabinet_overview.wall_color'))->toBeFalse();
    expect($cabinet->fresh()->getExtraKey('cabinet_overview.other_setting'))->toBe('preserve');
    $this->get($url.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.wallColor', null));
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['equipments.view', 'shelfs.view'])->pluck('id'));
    $this->patchJson($url.'/layout/color', ['wall_color' => '#123456'])->assertForbidden();
});

it('provides rear wall geometry only for closed cabinet equipment types', function () {
    [$user, $org, $location, $cabinetType] = equipmentOwner();
    $this->actingAs($user);
    foreach (['cabinet' => true, 'locker' => true, 'rack' => false, 'shelving_unit' => false] as $code => $hasBackWall) {
        $type = $code === 'cabinet' ? $cabinetType : EquipmentType::forceCreate(['organization_id' => $org->id, 'code' => $code, 'name' => $code, 'icon' => 'archive', 'color' => '#334455']);
        $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => $code, 'code' => $code, 'type' => $code, 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
        $this->get('/equipments/'.$org->id.'/'.$equipment->id.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.hasBackWall', $hasBackWall));
    }
});

it('creates a cabinet with independent sections and shelf dimensions and protects occupied structure', function () {
    [$user,$org,$location,$type] = equipmentOwner();
    $this->actingAs($user);
    $base = '/equipments/'.$org->id;
    $this->post($base, ['friendly_name' => 'Cabinet A', 'code' => 'cabinet-a', 'equipment_type_id' => $type->id, 'parent' => 'location:'.$location->id, 'order_type' => 'top_to_bottom', 'dimension' => ['width' => 150, 'height' => 200, 'length' => 45, 'unit' => 'cm'], 'thickness_mm' => 18, 'translations' => ['uk' => ['friendly_name' => 'Шафа А']]])->assertSessionHasNoErrors();
    $cabinet = Equipment::sole();
    $url = $base.'/'.$cabinet->id;
    $this->get($base.'?search=Шафа')->assertOk()->assertInertia(fn (Assert $page) => $page->component('equipments/Index')->where('equipments.total', 1));
    $this->post($url.'/sections', ['section' => 'left', 'dimension' => ['width' => 60, 'height' => 175, 'length' => 45, 'unit' => 'cm']])->assertSessionHasNoErrors();
    $left = EquipmentSection::sole();
    $this->post($url.'/sections', ['section' => 'right', 'dimension' => ['width' => 80, 'height' => 155, 'length' => 40, 'unit' => 'cm']])->assertSessionHasNoErrors();
    $right = EquipmentSection::where('section', 'right')->sole();
    $this->post($url.'/sections/'.$left->id.'/shelves', ['order_position' => 1, 'dimension' => ['width' => 60, 'height' => 40, 'length' => 45, 'unit' => 'cm'], 'wall_left' => true, 'wall_left_color' => '#112233'])->assertSessionHasNoErrors();
    $this->post($url.'/sections/'.$right->id.'/shelves', ['order_position' => 1, 'dimension' => ['width' => 80, 'height' => 65, 'length' => 40, 'unit' => 'cm']])->assertSessionHasNoErrors();
    $shelf = Shelf::where('equipment_section_id', $left->id)->sole();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Part', 'total_quantity' => 2, 'dimension' => ['width' => 20, 'height' => 10, 'length' => 15, 'unit' => 'cm']]);
    $shelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $this->get($url.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->component('equipments/Show')->where('scene.sections.0.dimension.width', 600)->where('scene.sections.1.dimension.width', 800)
        ->where('scene.sections.0.shelves.0.dimension.height', 400)->where('scene.sections.0.shelves.0.walls.left.enabled', true)->where('scene.sections.0.shelves.0.walls.left.color', '#112233')->where('scene.sections.1.shelves.0.walls.left.enabled', false)->where('scene.sections.1.shelves.0.dimension.height', 650)->where('scene.sections.0.shelves.0.objects.0.name', 'Part')->where('scene.sections.0.shelves.0.objects.0.included', false));
    $this->deleteJson($url.'/sections/'.$left->id.'/shelves/'.$shelf->id)->assertUnprocessable();
    $this->deleteJson($url.'/sections/'.$left->id)->assertUnprocessable();
    $this->deleteJson($url)->assertUnprocessable();
});

it('checks actual surface, permission and optimistic layout revision before saving a pose', function () {
    [$user,$org,$location,$type] = equipmentOwner();
    $cabinet = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'one', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = $cabinet->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Part', 'total_quantity' => 1]);
    $shelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $pivot = DB::table('item_shelf')->sole();
    $url = '/equipments/'.$org->id.'/'.$cabinet->id.'/layout';
    $pose = ['epoch' => SpatialPoseWriter::epoch(), 'key' => 'item_shelf:'.$pivot->id, 'section_id' => $section->id, 'shelf_id' => $shelf->id, 'x' => 2000, 'z' => 3000, 'yaw' => 90, 'pitch' => 270, 'yMm' => 12, 'revision' => null, 'generation' => null];
    $this->actingAs($user)->patch($url, $pose)->assertSessionHasNoErrors();
    $saved = DB::table('layout_positions')->sole();
    expect($saved->x)->toBe(2000)->and($saved->y_mm)->toBe(12)->and($saved->pitch)->toBe(270);
    $this->patchJson($url, $pose)->assertUnprocessable();
    $this->patchJson($url, [...$pose, 'shelf_id' => null, 'section_id' => null])->assertNotFound();
    $this->patch($url, [...$pose, 'revision' => $saved->revision, 'generation' => $saved->generation, 'x' => 9000])->assertSessionHasNoErrors();
    expect(DB::table('layout_positions')->sole()->x)->toBe(9000);
    $this->get('/equipments/'.$org->id.'/'.$cabinet->id.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.objects.0.included', true));
    $current = DB::table('layout_positions')->sole();
    $this->patch($url, [...$pose, 'selected' => false, 'generation' => $current->generation, 'revision' => $current->revision])->assertSessionHasNoErrors();
    expect(DB::table('layout_positions')->count())->toBe(0)->and($shelf->items()->count())->toBe(1);
    $this->patch($url, [...$pose, 'selected' => true])->assertSessionHasNoErrors();
    expect(DB::table('layout_positions')->sole()->x)->toBeNull();

    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['equipments.view', 'shelfs.view'])->pluck('id'));
    $this->get('/equipments/'.$org->id.'/'.$cabinet->id.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.objects', []));
    $this->patchJson($url, $pose)->assertForbidden();
});

it('does not allow foreign organization parent or cabinet access', function () {
    [$user,$org,$location,$type] = equipmentOwner();
    [$other,$foreign,$foreignLocation,$foreignType] = equipmentOwner();
    $this->actingAs($user)->postJson('/equipments/'.$org->id, ['friendly_name' => 'Bad', 'code' => 'bad', 'equipment_type_id' => $type->id, 'parent' => 'location:'.$foreignLocation->id, 'order_type' => 'top_to_bottom'])->assertUnprocessable();
    $cabinet = Equipment::forceCreate(['organization_id' => $foreign->id, 'friendly_name' => 'Other', 'code' => 'other', 'type' => 'cabinet', 'equipment_type_id' => $foreignType->id, 'parent_type' => 'location', 'parent_id' => $foreignLocation->id]);
    $this->get('/equipments/'.$org->id.'/'.$cabinet->id)->assertNotFound();
    $this->patchJson('/equipments/'.$org->id.'/'.$cabinet->id.'/layout/color', ['wall_color' => '#123456'])->assertNotFound();
});

it('places serial-numbered and decimal stock on shelves without overallocating, and removes an exact placement', function () {
    [$user,$org,$location,$type] = equipmentOwner();
    $cabinet = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'one', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = $cabinet->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Parts', 'total_quantity' => '2.5000']);
    $base = '/items/'.$org->id.'/'.$item->id;
    $this->actingAs($user);
    $placement = app(ItemQuickPlacement::class);
    $permissions = $user->organizationPermissionSet($org);
    expect($placement->options($org, $permissions, $item->id, 'shelf')['destinations'][0]['value'])->toBe($shelf->id);
    $placement->save($org, $permissions, $item->id, ['destination' => 'shelf', 'destination_id' => $shelf->id, 'quantity' => '1.25']);
    $placement->save($org, $permissions, $item->id, ['destination' => 'shelf', 'destination_id' => $shelf->id, 'quantity' => '1.25']);
    expect(DB::table('item_shelf')->sole()->quantity)->toBe('2.5000');
    $this->get('/items/'.$org->id.'/'.$item->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('equipmentPlacements.0.quantity', '2.5000')->where('equipmentPlacements.0.href', fn ($href) => str_contains($href, '/shelves/'.$shelf->id.'?section=contents')));
    expect(fn () => $placement->save($org, $permissions, $item->id, ['destination' => 'shelf', 'destination_id' => $shelf->id, 'quantity' => '0.1']))->toThrow(ValidationException::class);
    $pivot = DB::table('item_shelf')->sole();
    $this->delete('/equipments/'.$org->id.'/'.$cabinet->id.'/contents/'.$pivot->id, ['section_id' => $section->id, 'shelf_id' => $shelf->id])->assertSessionHasNoErrors();
    expect(DB::table('item_shelf')->count())->toBe(0);
    $serialType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serial', 'icon' => 'hash', 'color' => '#334455', 'requires_serial_number' => true, 'can_attach_to_storage_locations' => true, 'is_physical' => true]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serial item', 'item_type_id' => $serialType->id, 'total_quantity' => 1]);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'ABC', 'dimension' => ['width' => 12, 'unit' => 'cm']]);
    $placement->save($org, $permissions, $item->id, ['destination' => 'shelf', 'destination_id' => $shelf->id, 'quantity' => '1', 'serial_number_id' => $serial->id]);
    expect($serial->fresh()->location_id)->toBe($shelf->id);
    $this->get('/equipments/'.$org->id.'/'.$cabinet->id.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.objects.0.serial', 'ABC')->where('scene.sections.0.shelves.0.objects.0.dimension.width', 120));
    $pivot = DB::table('item_shelf')->sole();
    $this->delete('/equipments/'.$org->id.'/'.$cabinet->id.'/contents/'.$pivot->id, ['section_id' => $section->id, 'shelf_id' => $shelf->id])->assertSessionHasNoErrors();
    expect($serial->fresh()->location_id)->toBeNull();
});

it('tracks an assembled bundle instance across equipment, shelf, room and container with exclusive placement', function () {
    [$user,$org,$location,$equipmentType] = equipmentOwner();
    $all = ['equipments.view', 'equipments.edit', 'shelfs.view', 'shelfs.edit', 'items.view', 'items.edit', 'serial_numbers.view', 'serial_numbers.edit', 'locations.view', 'floors.view', 'rooms.view', 'rooms.edit', 'containers.view', 'containers.edit'];
    foreach ($all as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $all)->pluck('id'));
    $this->actingAs($user);
    $grants = $user->organizationPermissionSet($org);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'kit-cabinet', 'type' => 'cabinet', 'equipment_type_id' => $equipmentType->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1]);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Kit room', 'url' => 'kit-room', 'icon' => 'house']);
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Kit box', 'code' => 'kit-box', 'container_type' => 'box']);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serial-kit-part', 'icon' => 'hash', 'color' => '#334455', 'requires_serial_number' => true, 'can_attach_to_storage_locations' => true, 'is_physical' => true]);
    $part = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serial part', 'item_type_id' => $type->id, 'total_quantity' => 2]);
    $first = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $part->id, 'serial_number' => 'Kit A']);
    $second = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $part->id, 'serial_number' => 'Kit B']);
    $kitType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Kit type', 'code' => 'kit', 'supports_bundle_components' => true]);
    $kit = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Kit', 'item_type_id' => $kitType->id, 'total_quantity' => 0, 'bundle_mode' => 'physical']);
    $bundles = app(ItemBundles::class);
    $bundles->save($org, $grants, $kit->id, ['mode' => 'physical', 'components' => [['item_id' => $part->id, 'quantity' => 1]]]);
    foreach ([$first, $second] as $serial) {
        $bundles->assemble($org, $grants, $kit->id, ['quantity' => 1, 'serial_ids' => [$serial->id]]);
    }
    $firstId = $first->refresh()->bundle_instance_id;
    $secondId = $second->refresh()->bundle_instance_id;
    $quick = app(ItemQuickPlacement::class);
    $input = fn ($kind, $id, $instance) => ['destination' => $kind, 'destination_id' => $id, 'quantity' => 1, 'bundle_instance_id' => $instance];
    expect($quick->options($org, $grants, $kit->id, 'shelf')['item']['choices'])->toHaveCount(2);
    $quick->save($org, $grants, $kit->id, $input('shelf', $shelf->id, $firstId));
    expect(DB::table('item_shelf')->sole()->bundle_instance_id)->toBe($firstId);
    foreach ([['quantity' => 2, 'bundle_instance_id' => $secondId], ['quantity' => 1, 'bundle_instance_id' => $firstId], ['quantity' => 1, 'bundle_instance_id' => $secondId, 'item_id' => $part->id]] as $invalid) {
        expect(fn () => DB::transaction(fn () => DB::table('item_shelf')->insert([...['id' => app(Shortflake::class)->next(), 'organization_id' => $org->id, 'item_id' => $kit->id, 'shelf_id' => $shelf->id], ...$invalid])))->toThrow(QueryException::class);
    }
    expect($quick->options($org, $grants, $kit->id, 'container')['item']['choices'])->toBe([['id' => $secondId, 'label' => '#'.$secondId]]);
    foreach (['equipment' => $equipment->id, 'room' => $room->id, 'container' => $container->id] as $kind => $destination) {
        expect(fn () => $quick->save($org, $grants, $kit->id, $input($kind, $destination, $firstId)))->toThrow(ValidationException::class);
    }
    $quick->save($org, $grants, $kit->id, $input('equipment', $equipment->id, $secondId));
    expect(DB::table('item_equipment')->sole()->bundle_instance_id)->toBe($secondId);
    expect(ItemBundleInstances::legacyPlacement($kit))->toBeFalse();
    expect($bundles->detail($org, $kit->refresh(), true)['instances'])->each(fn ($instance) => $instance->placed->toBeTrue());
    expect(fn () => $bundles->disassemble($org, $grants, $kit->id, ['quantity' => 1, 'instance_id' => $firstId]))->toThrow(ValidationException::class);
    $url = '/equipments/'.$org->id.'/'.$equipment->id;
    $this->get($url.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.objects.0.bundleInstanceId', $firstId)->where('scene.objects.0.bundleInstanceId', $secondId));
    $shelfPivot = DB::table('item_shelf')->sole();
    $equipmentPivot = DB::table('item_equipment')->sole();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', array_diff($all, ['serial_numbers.view', 'serial_numbers.edit']))->pluck('id'));
    $this->get($url.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.objects.0.bundleInstanceId', null)->where('scene.sections.0.shelves.0.objects.0.removable', false));
    $this->deleteJson($url.'/contents/'.$shelfPivot->id, ['section_id' => $section->id, 'shelf_id' => $shelf->id])->assertForbidden();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $all)->pluck('id'));
    $this->delete($url.'/contents/'.$shelfPivot->id, ['section_id' => $section->id, 'shelf_id' => $shelf->id])->assertSessionHasNoErrors();
    $this->delete($url.'/contents/'.$equipmentPivot->id)->assertSessionHasNoErrors();
    expect($first->refresh()->bundle_instance_id)->toBe($firstId)->and($second->refresh()->bundle_instance_id)->toBe($secondId);
    $quick->save($org, $grants, $kit->id, $input('room', $room->id, $firstId));
    expect(fn () => $quick->save($org, $grants, $kit->id, $input('shelf', $shelf->id, $firstId)))->toThrow(ValidationException::class);
    $kit->rooms()->detach($room->id);
    $quick->save($org, $grants, $kit->id, $input('container', $container->id, $firstId));
    expect(fn () => $quick->save($org, $grants, $kit->id, $input('equipment', $equipment->id, $firstId)))->toThrow(ValidationException::class);
    $kit->storageContainers()->detach($container->id);
    $bundles->disassemble($org, $grants, $kit->id, ['quantity' => 1, 'instance_id' => $firstId]);
    expect($first->refresh()->bundle_instance_id)->toBeNull()->and($second->refresh()->bundle_instance_id)->toBe($secondId);
});

it('opens an independent shelf page with scoped contents and manages quantities, containers and explicit visualization', function () {
    [$user, $org, $location, $type] = equipmentOwner();
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'shelf-page', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id, 'dimension' => ['width' => 80, 'height' => 180, 'length' => 40, 'unit' => 'cm']]);
    $section = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1, 'dimension' => ['width' => 30, 'height' => 20, 'length' => 40, 'unit' => 'cm']]);
    $other = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 2]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Available shelf item', 'total_quantity' => '4.5000']);
    $empty = Item::forceCreate(['organization_id' => $org->id, 'name' => 'No stock', 'total_quantity' => 1]);
    $other->items()->attach($empty->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $shelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '1.2500']);
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Free box', 'code' => 'FREE']);
    $base = '/equipments/'.$org->id.'/'.$equipment->id.'/shelves/'.$shelf->id;
    $this->actingAs($user)->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->component('equipments/Shelf')
        ->where('shelf.id', $shelf->id)->where('activeSection', 'information')->where('scene', null)->where('contents', null)->where('itemsCount', 1));
    $this->get($base.'?section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page->where('activeSection', 'contents')->has('contents.data', 1)->where('contents.data.0.quantity', '1.2500')->where('contents.data.0.canEditQuantity', true));
    $this->getJson($base.'/choices?kind=item')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.value', $item->id);
    $this->getJson($base.'/choices?kind=item&search=available')->assertOk()->assertJsonPath('data.0.label', 'Available shelf item');
    $this->getJson('/items/'.$org->id.'/'.$item->id.'/placement-options?destination=shelf&destination_id='.$shelf->id)->assertOk()->assertJsonCount(1, 'data.destinations')->assertJsonPath('data.destinations.0.value', $shelf->id);
    $this->from(url($base.'?section=contents'))->post('/items/'.$org->id.'/'.$item->id.'/placement', ['destination' => 'shelf', 'destination_id' => $shelf->id, 'quantity' => '0.25'])->assertSessionHasNoErrors()->assertRedirect($base.'?section=contents');
    $pivot = DB::table('item_shelf')->where('shelf_id', $shelf->id)->sole();
    expect($pivot->quantity)->toBe('1.5000');
    $this->patchJson($base.'/contents/'.$pivot->id, ['quantity' => 5])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->patch($base.'/contents/'.$pivot->id, ['quantity' => '2.2500'])->assertSessionHasNoErrors()->assertRedirect($base.'?section=contents');
    expect(DB::table('item_shelf')->where('id', $pivot->id)->value('quantity'))->toBe('2.2500');
    $this->patch($base.'/layout', ['epoch' => SpatialPoseWriter::epoch(), 'key' => 'item_shelf:'.$pivot->id, 'selected' => true])->assertSessionHasNoErrors()->assertRedirect($base.'?section=layout');
    $this->get($base.'?section=layout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.objects.0.included', true)->where('scene.sections.0.shelves.1.objects', []));
    $this->getJson($base.'/choices?kind=container')->assertOk()->assertJsonPath('data.0.value', $box->id);
    $this->post($base.'/containers', ['container_id' => $box->id])->assertSessionHasNoErrors()->assertRedirect($base.'?section=containers');
    $this->get($base.'?section=containers')->assertOk()->assertInertia(fn (Assert $page) => $page->where('containers.data.0.id', $box->id));
    $box->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '0.2500']);
    $this->get('/equipments/'.$org->id.'/'.$equipment->id.'?section=structure')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('scene.sections.0.shelves.0.itemsCount', 1)->where('scene.sections.0.shelves.0.containersCount', 1)
        ->where('scene.sections.0.shelves.1.itemsCount', 1)->where('scene.sections.0.shelves.1.containersCount', 0)
        ->where('scene.sections.0.shelves.0.objects', []));

    $this->patch($base.'/layout', ['epoch' => SpatialPoseWriter::epoch(), 'key' => 'container:'.$box->id, 'selected' => true])->assertSessionHasNoErrors();
    $this->delete($base.'/containers/'.$box->id)->assertSessionHasNoErrors();
    expect($box->fresh()->parent_id)->toBeNull()->and(DB::table('layout_positions')->where('container_id', $box->id)->exists())->toBeFalse();
    $this->delete($base.'/contents/'.$pivot->id)->assertSessionHasNoErrors()->assertRedirect($base.'?section=contents');
    expect($shelf->items()->count())->toBe(0)->and($item->fresh()->total_quantity)->toBe('4.5000');
    $this->patch($base, ['order_position' => 3, 'dimension' => ['width' => 35, 'length' => 40, 'height' => 20, 'unit' => 'cm']])->assertSessionHasNoErrors()->assertRedirect($base);
    expect($shelf->fresh()->order_position)->toBe(3);
});

it('protects shelf pages and exact placements across cabinet boundaries and serial identities', function () {
    [$user, $org, $location, $type] = equipmentOwner();
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'shelf-security', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $otherEquipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Other', 'code' => 'other-security', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1]);
    $other = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 2]);
    $serialType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serial-page', 'icon' => 'hash', 'color' => '#334455', 'requires_serial_number' => true, 'can_attach_to_storage_locations' => true, 'is_physical' => true]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serial item', 'item_type_id' => $serialType->id, 'total_quantity' => 1]);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'PAGE-123']);
    app(ItemQuickPlacement::class)->save($org, $user->organizationPermissionSet($org), $item->id, ['destination' => 'shelf', 'destination_id' => $shelf->id, 'quantity' => '1', 'serial_number_id' => $serial->id]);
    $base = '/equipments/'.$org->id.'/'.$equipment->id.'/shelves/'.$shelf->id;
    $pivot = DB::table('item_shelf')->sole();
    $this->actingAs($user)->get($base.'?section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page->where('contents.data.0.serialNumber', 'PAGE-123')->where('contents.data.0.canEditQuantity', false)->where('contents.data.0.canRemove', true));
    $this->patchJson($base.'/contents/'.$pivot->id, ['quantity' => 2])->assertUnprocessable();
    $this->get('/equipments/'.$org->id.'/'.$otherEquipment->id.'/shelves/'.$shelf->id)->assertNotFound();
    $this->deleteJson('/equipments/'.$org->id.'/'.$equipment->id.'/shelves/'.$other->id.'/contents/'.$pivot->id)->assertNotFound();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['equipments.view', 'equipments.edit', 'shelfs.view', 'shelfs.edit', 'items.view', 'items.edit'])->pluck('id'));
    $this->get($base.'?section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page->missing('contents.data.0.serialNumber')->where('contents.data.0.canRemove', false));
    $this->deleteJson($base.'/contents/'.$pivot->id)->assertForbidden();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['equipments.view', 'shelfs.view'])->pluck('id'));
    $this->get($base.'?section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page->where('activeSection', 'information')->where('itemsCount', null)->where('contents', null));
    $this->get('/equipments/'.$org->id.'/'.$equipment->id.'?section=structure')->assertOk()->assertInertia(fn (Assert $page) => $page->where('scene.sections.0.shelves.0.itemsCount', null)->where('scene.sections.0.shelves.0.containersCount', null));

    $this->getJson($base.'/choices?kind=item')->assertForbidden();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'equipments.view')->pluck('id'));
    $this->get($base)->assertForbidden();
});
