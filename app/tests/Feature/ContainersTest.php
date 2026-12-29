<?php

use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Floor\Floor;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Brand;
use App\Models\Items\Item;
use App\Models\Items\ItemBundleInstance;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Containers\ContainerContents;
use App\Services\Containers\ContainerLink;
use App\Services\Containers\ContainerLocationScope;
use App\Services\Containers\ContainerParents;
use App\Services\Items\ItemBundleInstances;
use App\Services\Items\ItemStock;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function containerOwner(): array
{
    $names = ['containers.view', 'containers.create', 'containers.edit', 'containers.delete', 'container_types.view', 'items.view', 'items.edit', 'serial_numbers.view', 'serial_numbers.edit'];
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Containers organization']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

it('creates, searches, edits and safely deletes organization containers with dimensions and nested parents', function () {
    [$user, $org] = containerOwner();
    $type = ContainerType::forceCreate(['organization_id' => $org->id, 'code' => 'box', 'name' => 'Box']);
    $this->actingAs($user);
    $path = '/containers/'.$org->id;
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->component('containers/Index')->where('records.total', 0)->has('formSchemas.create.fields'));
    $this->post($path, ['friendly_name' => 'Tools', 'container_type_id' => $type->id, 'dimension' => ['width' => 20, 'unit' => 'cm'], 'translations' => ['uk' => ['friendly_name' => 'Інструменти']]])->assertSessionHasNoErrors();
    $parent = Container::sole();
    expect($parent->container_type_id)->toBe($type->id)->and($parent->code)->toStartWith('BOX-');
    $this->get($path.'?search=Інструменти')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->post($path, ['friendly_name' => 'Child', 'parent' => 'container:'.$parent->id])->assertSessionHasNoErrors();
    $child = Container::where('friendly_name', 'Child')->sole();
    $this->followingRedirects()->get($path.'/'.$parent->id.'?section=children')->assertOk()->assertInertia(fn (Assert $page) => $page->component('containers/Show')->where('children.total', 1)->where('activeSection', 'children'));
    $this->patchJson($path.'/'.$parent->id, ['friendly_name' => 'Tools', 'parent' => 'container:'.$child->id])->assertUnprocessable();
    $this->deleteJson($path.'/'.$parent->id)->assertUnprocessable();
    $this->delete($path.'/'.$child->id)->assertSessionHasNoErrors();
    $this->patch($path.'/'.$parent->id, ['friendly_name' => 'New Tools'])->assertSessionHasNoErrors();
    expect($parent->fresh()->friendly_name)->toBe('New Tools');
    $this->delete($path.'/'.$parent->id)->assertSessionHasNoErrors();
    expect(Container::count())->toBe(0);
});

it('persists a scoped selection across page requests and atomically creates a container with exact quantities', function () {
    [$user, $org] = containerOwner();
    $other = Organization::factory()->create();
    $a = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'total_quantity' => '3.5000']);
    $b = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tools', 'total_quantity' => '2']);
    $foreign = Item::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign', 'total_quantity' => '2']);
    $this->actingAs($user);
    $path = '/containers/'.$org->id;
    $items = '/items/'.$org->id;
    $this->postJson($path.'/draft/select', ['item_id' => $foreign->id, 'selected' => true])->assertNotFound();
    foreach ([$a, $b] as $item) {
        $this->from(url($items.'?search=Tools'))->post($path.'/draft/select', ['item_id' => $item->id, 'selected' => true])->assertRedirect(url($items.'?search=Tools'));
    }
    $this->get($items.'?search=Cable')->assertOk()->assertInertia(fn (Assert $page) => $page->where('containerDraftIds', [$a->id, $b->id]));
    $this->get($path.'/draft')->assertOk()->assertInertia(fn (Assert $page) => $page->component('containers/Draft')->has('draftRows', 2)->where('draftRows.0.available', '3.5000'));
    $this->postJson($path.'/draft', ['friendly_name' => 'Packed', 'contents' => [['item_id' => $a->id, 'quantity' => '0.5'], ['item_id' => $b->id, 'quantity' => 3]]])->assertUnprocessable();
    expect(Container::count())->toBe(0)->and(ItemStock::allocated($a))->toBe('0.0000');
    $this->get($path.'/draft')->assertOk()->assertInertia(fn (Assert $page) => $page->has('draftRows', 2));
    $this->post($path.'/draft', ['friendly_name' => 'Packed', 'contents' => [['item_id' => $a->id, 'quantity' => '0.5'], ['item_id' => $b->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
    $container = Container::sole();
    expect($container->items()->count())->toBe(2)->and(ItemStock::allocated($a))->toBe('0.5000')->and($a->fresh()->total_quantity)->toBe('3.5000');
    $this->get($items)->assertOk()->assertInertia(fn (Assert $page) => $page->where('containerDraftIds', []));
    $this->followingRedirects()->get($path.'/'.$container->id.'?section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page->where('contents.total', 2)->where('activeSection', 'contents')->where('contents.data.0.quantity', '0.5000'));
    $placement = DB::table('item_container')->where('item_id', $a->id)->value('id');
    $this->delete($path.'/'.$container->id.'/contents/'.$placement)->assertSessionHasNoErrors();
    expect(ItemStock::allocated($a))->toBe('0.0000');
});

it('rolls back new container media and keeps existing files when stock placement fails', function () {
    Storage::fake('local');
    [$user, $org] = containerOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'total_quantity' => 2]);
    $image = imagecreatetruecolor(8, 8);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $path = '/containers/'.$org->id;
    $this->actingAs($user);

    $invalid = [['item_id' => $item->id, 'quantity' => 99]];
    $this->postJson($path, ['friendly_name' => 'Failed', 'image' => $data, 'contents' => $invalid])->assertUnprocessable();
    expect(Container::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
    $this->post($path, ['friendly_name' => 'Box', 'image' => $data])->assertSessionHasNoErrors();
    $container = Container::sole();
    $old = $container->image;
    Storage::disk('local')->assertExists($old);
    $this->patchJson($path.'/'.$container->id, ['friendly_name' => 'Failed edit', 'image' => $data, 'contents' => $invalid])->assertUnprocessable();
    expect($container->fresh()->image)->toBe($old)->and($container->fresh()->friendly_name)->toBe('Box')
        ->and(Storage::disk('local')->allFiles())->toBe([$old])->and(ItemStock::allocated($item))->toBe('0.0000');
    $this->patch($path.'/'.$container->id, ['image' => $data, 'contents' => [['item_id' => $item->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
    $new = $container->fresh()->image;
    expect($new)->not->toBe($old)->and(ItemStock::allocated($item))->toBe('1.0000');
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($new);
});

it('preserves the current inactive container type but rejects newly assigned inactive or foreign types', function () {
    [$user, $org] = containerOwner();
    $foreignOrg = Organization::factory()->create();
    $type = ContainerType::forceCreate(['organization_id' => $org->id, 'name' => 'Box', 'code' => 'box']);
    $foreign = ContainerType::forceCreate(['organization_id' => $foreignOrg->id, 'name' => 'Foreign', 'code' => 'foreign']);
    $this->actingAs($user);
    $path = '/containers/'.$org->id;
    $this->post($path, ['friendly_name' => 'Box', 'container_type_id' => $type->id])->assertSessionHasNoErrors();
    $container = Container::sole();
    $type->setExtraKey('is_active', false);
    $type->save();
    expect($type->fresh()->is_active)->toBeFalse();
    $this->postJson($path, ['friendly_name' => 'Invalid', 'container_type_id' => $type->id])->assertUnprocessable()->assertJsonValidationErrors('container_type_id');
    $this->patchJson($path.'/'.$container->id, ['container_type_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('container_type_id');
    $this->patch($path.'/'.$container->id, ['container_type_id' => $type->id, 'friendly_name' => 'Renamed'])->assertSessionHasNoErrors();
    expect($container->fresh()->container_type_id)->toBe($type->id);
    $this->patch($path.'/'.$container->id, ['container_type_id' => null])->assertSessionHasNoErrors();
    expect($container->fresh()->container_type_id)->toBeNull()->and($container->fresh()->container_type)->toBe('box');
});

it('validates fractional units and serial identity and isolates the draft by user and permission', function () {
    [$user, $org] = containerOwner();
    $unit = UnitOfMeasurement::create(['name' => 'Box', 'short_name' => 'box', 'unit_type' => 'quantity']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Box', 'unit_of_measurement_id' => $unit->id, 'total_quantity' => 3]);
    $serialType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $serialized = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'item_type_id' => $serialType->id, 'total_quantity' => 1]);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $serialized->id, 'serial_number' => 'EXACT-1']);
    $this->actingAs($user);
    $path = '/containers/'.$org->id;
    $this->postJson($path, ['friendly_name' => 'Invalid', 'contents' => [['item_id' => $item->id, 'quantity' => '0.3']]])->assertUnprocessable();
    $this->postJson($path, ['friendly_name' => 'Invalid', 'contents' => [['item_id' => $serialized->id, 'quantity' => 1]]])->assertUnprocessable();
    $this->post($path, ['friendly_name' => 'Serial box', 'contents' => [['item_id' => $serialized->id, 'quantity' => 1, 'serial_ids' => [$serial->id]]]])->assertSessionHasNoErrors();
    $container = Container::sole();
    expect($serial->fresh()->location_type)->toBe('container')->and($serial->fresh()->location_id)->toBe($container->id);
    $this->postJson($path, ['friendly_name' => 'Double', 'contents' => [['item_id' => $serialized->id, 'quantity' => 1, 'serial_ids' => [$serial->id]]]])->assertUnprocessable();
    $this->post($path.'/draft/select', ['item_id' => $item->id, 'selected' => true])->assertSessionHasNoErrors();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['containers.view', 'items.view'])->pluck('id'));
    $this->get($path.'/draft')->assertForbidden();
    $this->get('/items/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('containerDraftIds', [])->where('canPrepareContainer', false));
});

it('counts contextual container filters, retains selected zero results and follows the active location through nesting', function () {
    [$user, $org] = containerOwner();
    $grant = OrganizationPermission::firstOrCreate(['name' => 'locations.view', 'guard_name' => 'web']);
    $org->roles()->firstOrFail()->permissions()->attach($grant);
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'home', 'icon' => 'house', 'type' => 'internal']);
    $type = ContainerType::forceCreate(['organization_id' => $org->id, 'name' => 'Box', 'code' => 'box']);
    ContainerType::forceCreate(['organization_id' => $org->id, 'name' => 'Unused', 'code' => 'unused']);
    $parent = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Parent', 'code' => 'P', 'container_type_id' => $type->id, 'parent_type' => 'location', 'parent_id' => $location->id]);
    $child = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Child', 'code' => 'C', 'parent_container_id' => $parent->id, 'is_active' => false]);
    Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Unassigned', 'code' => 'U']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'total_quantity' => 2]);
    $item->storageContainers()->attach($parent->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id, 'workspace.location_id' => $location->id]);
    $path = '/containers/'.$org->id;
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 2)->where('filterGroups', function ($groups) use ($type) {
        $groups = collect($groups)->keyBy('key');
        $options = collect($groups['container_type_id']['options']);

        return $options->count() === 2 && $options->firstWhere('value', $type->id)['count'] === 1
            && collect($groups['status']['options'])->firstWhere('value', 'inactive')['count'] === 1
            && collect($groups['contents_filter']['options'])->firstWhere('value', 'yes')['count'] === 1;
    }));
    $this->get($path.'?contents_filter=yes&nesting_filter=yes')->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $parent->id));
    $this->get($path.'?parent_filter=container:'.$parent->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.id', $child->id));
});

it('resolves every storage parent and deep container nesting for one location in a single scoped query', function () {
    [$user, $org] = containerOwner();
    $foreignOrg = Organization::factory()->create();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'scope-home', 'icon' => 'house', 'type' => 'internal']);
    $other = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Other', 'code' => 'scope-other', 'icon' => 'house', 'type' => 'internal']);
    $foreign = Location::forceCreate(['organization_id' => $foreignOrg->id, 'name' => 'Foreign', 'code' => 'scope-foreign', 'icon' => 'house', 'type' => 'internal']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Scope room', 'url' => 'scope-room', 'icon' => 'house']);
    $parents = ['location' => $location, 'floor' => $floor, 'room' => $room];
    $expected = [];
    foreach ($parents as $type => $parent) {
        $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'code' => 'scope-'.$type, 'type' => 'cabinet', 'friendly_name' => 'Cabinet '.$type, 'parent_type' => $type, 'parent_id' => $parent->id]);
        $section = EquipmentSection::forceCreate(['organization_id' => $org->id, 'equipment_id' => $equipment->id, 'section' => 'a']);
        $shelf = Shelf::forceCreate(['organization_id' => $org->id, 'equipment_section_id' => $section->id]);
        foreach (['equipment' => $equipment, 'shelf' => $shelf, $type => $parent] as $parentType => $storage) {
            $expected[] = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'scope-'.$parentType.'-'.$type, 'parent_type' => $parentType, 'parent_id' => $storage->id])->id;
        }
    }
    $vehicle = Vehicle::forceCreate(['organization_id' => $org->id, 'room_id' => $room->id, 'name' => 'Car', 'icon' => 'car']);
    $root = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Car box', 'code' => 'scope-car', 'parent_type' => 'vehicle', 'parent_id' => $vehicle->id]);
    $expected[] = $root->id;
    foreach ([[$org, $other], [$foreignOrg, $foreign]] as [$owner, $outside]) {
        Container::forceCreate(['organization_id' => $owner->id, 'friendly_name' => 'Outside', 'code' => 'scope-outside', 'parent_type' => 'location', 'parent_id' => $outside->id]);
    }
    Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Unassigned', 'code' => 'scope-unassigned']);

    $read = function () use ($org, $location): array {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $query = Container::query()->forOrganization($org);
            ContainerLocationScope::apply($query, $org, $location->id);
            $ids = $query->orderBy('containers.id')->pluck('containers.id')->all();

            expect(DB::getQueryLog())->toHaveCount(1);

            return $ids;
        } finally {
            DB::disableQueryLog();
        }
    };
    expect($read())->toBe(collect($expected)->sort()->values()->all());
    for ($depth = 1; $depth <= 40; $depth++) {
        $root = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Nested', 'code' => 'nested-'.$depth, 'parent_container_id' => $root->id, 'is_active' => $depth % 2 === 0]);
        $expected[] = $root->id;
    }
    expect($read())->toBe(collect($expected)->sort()->values()->all());
});

it('loads requested parent options in batches and skips unrelated or unauthorized parent types', function () {
    [, $org] = containerOwner();
    $foreignOrg = Organization::factory()->create();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'parents-home', 'icon' => 'house', 'type' => 'internal']);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'code' => 'parents-cabinet', 'type' => 'cabinet', 'friendly_name' => 'Cabinet', 'parent_type' => 'location', 'parent_id' => $location->id]);
    $section = EquipmentSection::forceCreate(['organization_id' => $org->id, 'equipment_id' => $equipment->id, 'section' => 'A', 'friendly_name' => 'Section A']);
    $shelves = collect(range(1, 12))->map(fn ($position) => Shelf::forceCreate(['organization_id' => $org->id, 'equipment_section_id' => $section->id, 'order_position' => $position]));
    $inactive = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Inactive', 'code' => 'parents-inactive', 'is_active' => false]);
    $foreign = Container::forceCreate(['organization_id' => $foreignOrg->id, 'friendly_name' => 'Foreign', 'code' => 'parents-foreign']);
    $permissions = new PermissionSet(['shelfs.view', 'containers.view', 'locations.view']);

    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $keys = $shelves->map(fn (Shelf $shelf) => 'shelf:'.$shelf->id)->all();
        $single = ContainerParents::options($org, $permissions, [$keys[0]]);
        expect($single)->toHaveCount(1)->and(DB::getQueryLog())->toHaveCount(2);
        DB::flushQueryLog();
        $all = ContainerParents::options($org, $permissions, $keys);
        expect($all)->toHaveCount(12)->and(DB::getQueryLog())->toHaveCount(2);
        DB::flushQueryLog();
        $options = ContainerParents::options($org, $permissions, ['container:'.$inactive->id, 'container:'.$foreign->id, 'equipment:'.$equipment->id, 'unassigned']);
        expect($options)->toHaveCount(1)->and($options[0]['value'])->toBe('container:'.$inactive->id)
            ->and($options[0]['disabled'])->toBeTrue()->and(DB::getQueryLog())->toHaveCount(1);
        DB::flushQueryLog();
        expect(ContainerParents::options($org, $permissions, []))->toBe([])->and(DB::getQueryLog())->toHaveCount(0);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
});

it('uses configurable inventory icons for authorized container parent options', function () {
    [, $org] = containerOwner();
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'icon-box']);
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Home', 'code' => 'icon-home', 'icon' => 'house', 'type' => 'internal']);
    config(['inventory.icons.container' => 'archive', 'inventory.parent_icons.location' => 'house']);
    $keys = ['location:'.$location->id, 'container:'.$container->id];

    $options = ContainerParents::options($org, new PermissionSet(['containers.view', 'locations.view']), $keys);
    expect(array_column($options, 'icon', 'value'))->toBe(['location:'.$location->id => 'house', 'container:'.$container->id => 'archive']);
    $restricted = ContainerParents::options($org, new PermissionSet(['containers.view']), $keys);
    expect(array_column($restricted, 'value'))->toBe(['container:'.$container->id]);
});

it('rejects deep descendant and legacy cyclic parents while preserving a hidden existing placement', function () {
    [$user, $org] = containerOwner();
    $foreignOrg = Organization::factory()->create();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Private', 'code' => 'parent-private', 'icon' => 'house', 'type' => 'internal']);
    $root = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Root', 'code' => 'parent-root', 'parent_type' => 'location', 'parent_id' => $location->id]);
    $leaf = $root;
    foreach (range(1, 40) as $depth) {
        $leaf = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Nested', 'code' => 'parent-nested-'.$depth, 'parent_container_id' => $leaf->id]);
    }
    $a = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cycle A', 'code' => 'parent-cycle-a']);
    $b = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cycle B', 'code' => 'parent-cycle-b', 'parent_container_id' => $a->id]);
    $a->parentContainer()->associate($b)->save();
    $foreign = Container::forceCreate(['organization_id' => $foreignOrg->id, 'friendly_name' => 'Foreign', 'code' => 'parent-foreign']);
    $this->actingAs($user);
    $path = '/containers/'.$org->id;

    $this->post($path, ['friendly_name' => 'Valid', 'parent' => 'container:'.$leaf->id])->assertSessionHasNoErrors();
    $this->postJson($path, ['friendly_name' => 'Invalid', 'parent' => 'container:'.$a->id])->assertUnprocessable()->assertJsonValidationErrors('parent');
    $this->postJson($path, ['friendly_name' => 'Invalid', 'parent' => 'container:'.$foreign->id])->assertUnprocessable()->assertJsonValidationErrors('parent');
    $this->patchJson($path.'/'.$leaf->id, ['parent' => 'container:'.$leaf->id])->assertUnprocessable()->assertJsonValidationErrors('parent');
    $this->patchJson($path.'/'.$root->id, ['parent' => 'container:'.$leaf->id])->assertForbidden();
    // A null submitted from a form without location permission must not clear the hidden parent.
    $this->patch($path.'/'.$root->id, ['friendly_name' => 'Renamed', 'parent' => null])->assertSessionHasNoErrors();
    expect($root->fresh()->parent_id)->toBe($location->id);

    $org->roles()->firstOrFail()->permissions()->attach(OrganizationPermission::firstOrCreate(['name' => 'locations.view', 'guard_name' => 'web']));
    $this->patchJson($path.'/'.$root->id, ['parent' => 'container:'.$leaf->id])->assertUnprocessable()->assertJsonValidationErrors('parent');
    expect($root->fresh()->parent_id)->toBe($location->id);
});

it('keeps container facets contextual and hides inaccessible type and content filters', function () {
    [$user, $org] = containerOwner();
    $type = ContainerType::forceCreate(['organization_id' => $org->id, 'name' => 'Empty type', 'code' => 'empty']);
    $other = Organization::factory()->create();
    Container::forceCreate(['organization_id' => $other->id, 'friendly_name' => 'Foreign', 'code' => 'F']);
    $parent = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Parent', 'code' => 'P']);
    Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Child', 'code' => 'C', 'parent_container_id' => $parent->id, 'is_active' => false]);
    $path = '/containers/'.$org->id;
    $this->actingAs($user);

    $this->get($path.'?status=active&container_type_id='.$type->id)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 0)
        ->where('filterGroups', function ($groups) use ($type) {
            $groups = collect($groups)->keyBy('key');
            $options = collect($groups['container_type_id']['options']);

            return $options->firstWhere('value', $type->id)['count'] === 0
                && $options->firstWhere('value', null)['count'] === 1
                && collect($groups['status']['options'])->firstWhere('value', 'inactive')['count'] === 0;
        }));
    $this->get($path.'?parent_filter=container:'.$parent->id.'&nesting_filter=no')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('records.total', 1)
            ->where('filterGroups', function ($groups) use ($parent) {
                $groups = collect($groups)->keyBy('key');
                $options = collect($groups['parent_filter']['options']);

                return $options->firstWhere('value', 'container:'.$parent->id)['count'] === 1
                    && $options->firstWhere('value', 'unassigned')['count'] === 0;
            }));
    $this->getJson($path.'?parent_filter=container:9007199254740992')->assertUnprocessable()->assertJsonValidationErrors('parent_filter');

    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['containers.view'])->pluck('id'));
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('records.total', 2)
        ->where('filterGroups', fn ($groups) => collect($groups)->pluck('key')->all() === ['status', 'parent_filter', 'nesting_filter']));
    $this->getJson($path.'?container_type_id='.$type->id)->assertForbidden();
    $this->getJson($path.'?contents_filter=yes')->assertForbidden();
    $this->getJson($path.'?parent_filter=location:1')->assertForbidden();
});

it('adds the selected stock to an existing container and protects tracked bundle identities from double placement', function () {
    [$user, $org] = containerOwner();
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Storage', 'code' => 'S']);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Kit', 'code' => 'bundle', 'extra' => ['supports_bundle_components' => true]]);
    $kit = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Kit', 'item_type_id' => $type->id, 'bundle_mode' => 'physical', 'total_quantity' => 1]);
    $instance = ItemBundleInstance::forceCreate(['organization_id' => $org->id, 'bundle_item_id' => $kit->id]);
    $this->actingAs($user);
    $path = '/containers/'.$org->id;
    $this->post($path.'/draft/select', ['item_id' => $kit->id, 'selected' => true])->assertSessionHasNoErrors();
    $this->post($path.'/draft/'.$container->id, ['contents' => [['item_id' => $kit->id, 'quantity' => 1, 'bundle_instance_ids' => [$instance->id]]]])->assertSessionHasNoErrors();
    expect($instance->containers()->count())->toBe(1)->and(ItemStock::allocated($kit))->toBe('1.0000');
    $this->postJson($path, ['friendly_name' => 'Double', 'contents' => [['item_id' => $kit->id, 'quantity' => 1, 'bundle_instance_ids' => [$instance->id]]]])->assertUnprocessable();
    expect(ItemBundleInstances::detail($org, $kit, false)['instances'][0]['placed'])->toBeTrue();
    $placement = DB::table('item_container')->where('bundle_instance_id', $instance->id)->value('id');
    $this->delete($path.'/'.$container->id.'/contents/'.$placement)->assertSessionHasNoErrors();
    expect($instance->containers()->count())->toBe(0)->and(ItemStock::allocated($kit))->toBe('0.0000');
});

it('exposes compact organization-scoped container API and paginates contents without web props', function () {
    [$user, $org] = containerOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'total_quantity' => 3]);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/containers';
    $contract = '/organizations/{organization}/containers';
    $this->withToken($user->createToken('phone', ['mobile'], now()->addHour())->plainTextToken);
    $create = $this->postJson($base, ['friendly_name' => 'API box', 'contents' => [['item_id' => $item->id, 'quantity' => '1.5']]])->assertCreated();
    ApiContractShape::assert($create, $contract, 'post');
    $id = $create->json('data.id');
    ApiContractShape::assert($this->getJson($base.'?contents_filter=yes')->assertOk()->assertJsonPath('pagination.total', 1), $contract);
    ApiContractShape::assert($this->getJson($base.'/'.$id)->assertOk(), $contract.'/{container}');
    $contents = $this->getJson($base.'/'.$id.'/contents')->assertOk()->assertJsonPath('data.0.quantity', '1.5000');
    ApiContractShape::assert($contents, $contract.'/{container}/contents');
    ApiContractShape::assert($this->getJson($base.'/'.$id.'/children')->assertOk(), $contract.'/{container}/children');
    $this->patchJson($base.'/'.$id, ['friendly_name' => 'Renamed'])->assertOk()->assertJsonPath('data.friendly_name', 'Renamed');
    $this->deleteJson($base.'/'.$id.'/contents/'.$contents->json('data.0.placement_id'))->assertNoContent();
    $this->deleteJson($base.'/'.$id)->assertNoContent();
});

it('selects multiple catalogue items in one request, keeps other pages selected and validates container placement separately', function () {
    [$user, $org] = containerOwner();
    $other = Organization::factory()->create();
    $digitalType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Digital', 'code' => 'digital', 'extra' => ['is_physical' => false]]);
    $digital = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Digital record', 'item_type_id' => $digitalType->id, 'total_quantity' => 1]);
    $physical = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool', 'total_quantity' => 2]);
    $hidden = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Other item', 'total_quantity' => 1]);
    $foreign = Item::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign']);
    $items = '/items/'.$org->id;
    $path = '/containers/'.$org->id.'/draft';
    $this->actingAs($user)->post($path.'/select', ['item_ids' => [$hidden->id], 'selected' => true])->assertSessionHasNoErrors();
    $this->from(url($items.'?search=Tool'))->post($path.'/select', ['item_ids' => [$digital->id, $physical->id], 'selected' => true])->assertRedirect(url($items.'?search=Tool'));
    $this->get($items.'?search=Tool')->assertOk()->assertInertia(fn (Assert $page) => $page->where('containerDraftIds', [$hidden->id, $digital->id, $physical->id]));
    $this->postJson($path.'/select', ['item_ids' => [$physical->id, $foreign->id], 'selected' => true])->assertNotFound();
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->has('draftRows', 3)->where('draftRows.1.eligible', false)->where('draftRows.1.blockedReason', 'container.unplaceable_nonphysical')->where('draftRows.1.card.href', '/items/'.$org->id.'/'.$digital->id));
    $this->postJson($path, ['friendly_name' => 'Invalid', 'contents' => [
        ['item_id' => $hidden->id, 'quantity' => 1],
        ['item_id' => $digital->id, 'quantity' => 1], ['item_id' => $physical->id, 'quantity' => 1],
    ]])->assertUnprocessable();
    expect(Container::count())->toBe(0);
    $this->post($path.'/select', ['item_ids' => [$digital->id, $physical->id], 'selected' => false])->assertSessionHasNoErrors();
    $this->get($items)->assertOk()->assertInertia(fn (Assert $page) => $page->where('containerDraftIds', [$hidden->id]));
    $this->from(url($items.'?search=Tool'))->delete($path)->assertRedirect(url($items.'?search=Tool'));
    $this->get($items)->assertOk()->assertInertia(fn (Assert $page) => $page->where('containerDraftIds', []));
});

it('shows the same authorized catalogue card in the draft and only offers exact free serial numbers', function () {
    [$user, $org] = containerOwner();
    foreach (['brands.view', 'item_types.view'] as $name) {
        $org->roles()->firstOrFail()->permissions()->attach(OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $brand = Brand::forceCreate(['organization_id' => $org->id, 'name' => 'Acme', 'icon' => 'award', 'color' => '#445566']);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Device', 'item_type_id' => $type->id, 'brand_id' => $brand->id, 'total_quantity' => 3]);
    $item->update(['image' => 'inventory/items/'.$org->id.'/'.$item->id.'/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp']);
    $serials = collect(['S-1', 'S-2', 'S-3'])->map(fn ($name) => SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => $name]));
    $this->actingAs($user);
    $base = '/containers/'.$org->id;
    $this->post($base, ['friendly_name' => 'Old', 'contents' => [['item_id' => $item->id, 'quantity' => 1, 'serial_ids' => [$serials[0]->id]]]])->assertSessionHasNoErrors();
    $this->post($base.'/draft/select', ['item_ids' => [$item->id], 'selected' => true])->assertSessionHasNoErrors();
    $this->get($base.'/draft')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('draftRows.0.card.name', 'Device')->where('draftRows.0.card.brand', 'Acme')
        ->where('draftRows.0.card.brandAvatar.color', '#445566')->where('draftRows.0.card.itemType', 'Serialized')
        ->where('draftRows.0.card.image', fn ($url) => str_starts_with($url, '/items/'.$org->id.'/'.$item->id.'/images/image'))
        ->where('draftRows.0.serialized', true)->where('draftRows.0.available', '2.0000')
        ->where('draftRows.0.choices', [['id' => $serials[1]->id, 'label' => 'S-2'], ['id' => $serials[2]->id, 'label' => 'S-3']]));
    $this->postJson($base.'/draft', ['friendly_name' => 'Invalid', 'contents' => [['item_id' => $item->id, 'quantity' => 1, 'serial_ids' => [$serials[0]->id]]]])->assertUnprocessable();
    $this->post($base.'/draft', ['friendly_name' => 'New', 'contents' => [['item_id' => $item->id, 'quantity' => 2, 'serial_ids' => [$serials[1]->id, $serials[2]->id]]]])->assertSessionHasNoErrors();
    $target = Container::where('friendly_name', 'New')->sole();
    expect($target->items()->count())->toBe(2)->and($serials[1]->fresh()->location_id)->toBe($target->id)->and($serials[2]->fresh()->location_id)->toBe($target->id)->and($item->fresh()->total_quantity)->toBe('3.0000');
});

it('paginates all physical placements across nested containers while retaining source, serial identity and local quantity', function () {
    [$user, $org] = containerOwner();
    $foreign = Organization::factory()->create();
    $this->actingAs($user);
    $base = '/containers/'.$org->id;
    $this->post($base, ['friendly_name' => 'Root'])->assertSessionHasNoErrors();
    $root = Container::where('friendly_name', 'Root')->sole();
    $this->post($base, ['friendly_name' => 'Child', 'parent' => 'container:'.$root->id])->assertSessionHasNoErrors();
    $child = Container::where('friendly_name', 'Child')->sole();
    $this->post($base, ['friendly_name' => 'Grandchild', 'parent' => 'container:'.$child->id])->assertSessionHasNoErrors();
    $leaf = Container::where('friendly_name', 'Grandchild')->sole();
    $other = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Unrelated', 'code' => 'OTHER']);
    $outside = Container::forceCreate(['organization_id' => $foreign->id, 'friendly_name' => 'Foreign', 'code' => 'FOREIGN']);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Repeat', 'total_quantity' => '12']);
    $item->storageContainers()->attach($root->id, ['organization_id' => $org->id, 'quantity' => '2.0000']);
    $item->storageContainers()->attach($leaf->id, ['organization_id' => $org->id, 'quantity' => '3.0000']);
    $item->storageContainers()->attach($other->id, ['organization_id' => $org->id, 'quantity' => '7.0000']);
    $foreignItem = Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Foreign item', 'total_quantity' => '1']);
    $foreignItem->storageContainers()->attach($outside->id, ['organization_id' => $foreign->id, 'quantity' => '1.0000']);
    $serialType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $serialized = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'item_type_id' => $serialType->id, 'total_quantity' => '1']);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $serialized->id, 'serial_number' => 'NESTED-1']);
    $this->patch($base.'/'.$child->id, ['contents' => [['item_id' => $serialized->id, 'quantity' => 1, 'serial_ids' => [$serial->id]]]])->assertSessionHasNoErrors();
    for ($i = 0; $i < 23; $i++) {
        $extra = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Nested '.$i, 'total_quantity' => '1']);
        $extra->storageContainers()->attach($leaf->id, ['organization_id' => $org->id, 'quantity' => '1.0000']);
    }
    $url = ContainerLink::href($root);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'overview')->where('record.itemsCount', 1)->where('record.childrenCount', 1)
        ->where('allItemsCount', 26)->where('contents', null)->where('children', null)->where('allContents', null));
    $this->get($url.'&section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('contents.total', 1)->where('contents.data.0.quantity', '2.0000')->where('contents.data.0.canRemove', true)->where('allContents', null));
    $this->get($url.'&section=all_contents')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'all_contents')->where('allContents.total', 26)->where('allContents.last_page', 2)
        ->has('allContents.data', 24)->where('contents', null)->where('children', null)
        ->where('allContents.next_page_url', fn ($href) => str_contains($href, 'section=all_contents') && str_contains($href, 'all_items_page=2'))
        ->where('allContents.data', function ($rows) use ($root, $leaf, $child, $item) {
            $repeat = collect($rows)->where('id', $item->id)->values();
            $serial = collect($rows)->firstWhere('name', 'Serialized');

            return $repeat->pluck('quantity')->all() === ['2.0000', '3.0000']
                && $repeat->pluck('sourceContainer.id')->all() === [$root->id, $leaf->id]
                && $serial['sourceContainer']['id'] === $child->id && $serial['serialNumber'] === 'NESTED-1'
                && collect($rows)->every(fn ($row) => ! $row['canRemove'] && ! in_array($row['name'], ['Foreign item', 'Unrelated'], true));
        }));
    $this->get($url.'&all_items_page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'all_contents')->where('allContents.current_page', 2)->has('allContents.data', 2));
    $this->get(ContainerLink::href($child).'&section=children')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('children.total', 1)->where('children.data.0.id', $leaf->id)->where('allContents', null));
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['containers.view', 'items.view', 'items.edit', 'containers.edit'])->pluck('id'));
    $this->get(ContainerLink::href($child).'&section=contents')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('contents.data.0.canRemove', false)->missing('contents.data.0.serialNumber')->missing('contents.data.0.serialNumberId'));
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'containers.view')->pluck('id'));
    $this->get($url.'&section=all_contents')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'overview')->where('record.itemsCount', null)->where('allItemsCount', null)->where('allContents', null)->where('contents', null));
    $this->get($base.'/'.$outside->id.'?section=all_contents')->assertNotFound();
});

it('uses the old type and code URL by default, redirects ID links, and scopes matching codes to the authorized organization', function () {
    [$user, $org] = containerOwner();
    $this->actingAs($user)->withSession(['workspace.organization_id' => $org->id]);
    $base = '/containers/'.$org->id;
    $this->post($base, ['friendly_name' => 'First container', 'code' => 'BOX-42'])->assertRedirect(url('/container/box/box-42?organization='.$org->id));
    $row = Container::where('organization_id', $org->id)->where('code', 'BOX-42')->firstOrFail();
    $oldUrl = '/container/box/box-42';
    $canonical = $oldUrl.'?organization='.$org->id;
    $this->get($oldUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->where('record.id', $row->id)->where('record.href', $canonical));
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->where('records.data.0.href', $canonical));
    $this->get($base.'/'.$row->id.'?section=contents')->assertRedirect(url($canonical.'&section=contents'));
    $this->get('/container/BOX/BOX-42?section=overview')->assertRedirect(url($canonical.'&section=overview'));
    $this->get('/container/package/box-42')->assertNotFound();
    $this->postJson($base, ['friendly_name' => 'Case duplicate', 'code' => 'box-42'])->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson($base, ['friendly_name' => 'Unsafe', 'code' => 'box/42'])->assertUnprocessable()->assertJsonValidationErrors('code');
    $second = app(OrganizationWriter::class)->create($user, ['name' => 'Second']);
    $second->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'containers.view')->pluck('id'));
    $same = Container::forceCreate(['organization_id' => $second->id, 'friendly_name' => 'Other container', 'code' => 'BOX-42']);
    $this->get($oldUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->where('record.id', $row->id));
    $this->get($oldUrl.'?organization='.$second->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('record.id', $same->id));
    $outside = Organization::factory()->create();
    $this->get($oldUrl.'?organization='.$outside->id)->assertNotFound();
    $this->from(url($canonical))->patch($base.'/'.$row->id, ['code' => 'BOX-43'])->assertRedirect(url('/container/box/box-43?organization='.$org->id));
    $this->get($oldUrl)->assertNotFound();
    $this->get('/container/box/box-43')->assertOk();
    $second->roles()->firstOrFail()->permissions()->detach();
    $this->get($oldUrl.'?organization='.$second->id)->assertForbidden();
});

it('preserves ordered draft rows, masks restricted identities, and rejects stale tracked stock', function (): void {
    [$user, $org] = containerOwner();
    $foreignOrg = Organization::factory()->create();
    $foreign = Item::forceCreate(['organization_id' => $foreignOrg->id, 'name' => 'Hidden stock', 'total_quantity' => 1]);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $serialItem = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Serialized', 'item_type_id' => $type->id, 'total_quantity' => 2]);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $serialItem->id, 'serial_number' => 'SERIAL-A']);
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Storage', 'code' => 'S']);
    $ordinary = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Cable', 'total_quantity' => '3.5000']);
    $ordinary->storageContainers()->attach($container->id, ['organization_id' => $org->id, 'quantity' => '1.2500']);
    $kitType = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Kit', 'code' => 'bundle', 'extra' => ['supports_bundle_components' => true]]);
    $kit = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Legacy kit', 'item_type_id' => $kitType->id, 'bundle_mode' => 'physical', 'total_quantity' => 2]);
    ItemBundleInstance::forceCreate(['organization_id' => $org->id, 'bundle_item_id' => $kit->id]);

    $contents = app(ContainerContents::class);
    $ids = [$foreign->id, $serialItem->id, $ordinary->id, $kit->id];
    $limited = $contents->draftRows($org, new PermissionSet(['items.view', 'items.edit']), $ids);
    expect(array_column($limited, 'id'))->toBe($ids)
        ->and($limited[0]['card'])->toBeNull()
        ->and($limited[0]['blockedReason'])->toBe('container.unavailable_item')
        ->and($limited[1]['choices'])->toBe([])
        ->and($limited[1]['blockedReason'])->toBe('container.unplaceable_serial_permission')
        ->and($limited[2]['available'])->toBe('2.2500')
        ->and($limited[2]['eligible'])->toBeTrue();
    $allowed = $contents->draftRows($org, new PermissionSet(['items.view', 'items.edit', 'serial_numbers.view', 'serial_numbers.edit']), $ids);
    expect($allowed[1]['available'])->toBe('1')
        ->and($allowed[1]['choices'])->toBe([['id' => $serial->id, 'label' => 'SERIAL-A']])
        ->and($allowed[3]['choices'])->toBe([])
        ->and($allowed[3]['blockedReason'])->toBe('item.bundle_legacy_placement');

    $this->actingAs($user);
    $path = '/containers/'.$org->id.'/'.$container->id;
    $this->patch($path, ['contents' => [['item_id' => $serialItem->id, 'quantity' => 1, 'serial_ids' => [$serial->id]]]])->assertSessionHasNoErrors();
    $placement = DB::table('item_container')->where('serial_number_id', $serial->id)->value('id');
    expect($serial->fresh()->status)->toBe(SerialNumberStatus::ATTACHED);
    $this->delete($path.'/contents/'.$placement)->assertSessionHasNoErrors();
    expect($serial->fresh()->status)->toBe(SerialNumberStatus::AVAILABLE)
        ->and($serial->fresh()->location_id)->toBeNull()
        ->and(ItemStock::allocated($serialItem))->toBe('0.0000');
});

it('exposes a visualization only for complete positive dimensions, with direct physical contents and nested container drill-down', function () {
    [$user, $org] = containerOwner();
    $other = Organization::factory()->create();
    $this->actingAs($user);
    $box = fn (string $name, ?array $dimension, ?Container $parent = null) => Container::forceCreate([
        'organization_id' => $org->id, 'friendly_name' => $name, 'code' => strtoupper($name),
        'dimension' => $dimension, 'parent_container_id' => $parent?->id,
    ]);
    $root = $box('Root', ['width' => 60, 'length' => 40, 'height' => 30, 'unit' => 'cm']);
    $child = $box('Child', ['width' => 20, 'length' => 15, 'height' => 10, 'unit' => 'cm'], $root);
    $leaf = $box('Leaf', null, $child);
    $unknown = $box('Unknown', ['width' => 10, 'unit' => 'cm'], $root);
    $empty = $box('Empty', ['width' => 3, 'length' => 2, 'height' => 1, 'unit' => 'cm']);
    $outside = Container::forceCreate(['organization_id' => $other->id, 'friendly_name' => 'Foreign', 'code' => 'FOREIGN', 'dimension' => ['width' => 30, 'length' => 30, 'height' => 30, 'unit' => 'cm']]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Direct item', 'total_quantity' => 4, 'dimension' => ['width' => 100, 'length' => 50, 'height' => 20, 'unit' => 'mm']]);
    $item->storageContainers()->attach($root->id, ['organization_id' => $org->id, 'quantity' => '2.0000']);
    $nestedItem = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Nested item', 'total_quantity' => 1]);
    $nestedItem->storageContainers()->attach($child->id, ['organization_id' => $org->id, 'quantity' => '1.0000']);
    $leafItem = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Leaf item', 'total_quantity' => 1]);
    $leafItem->storageContainers()->attach($leaf->id, ['organization_id' => $org->id, 'quantity' => '1.0000']);

    $url = fn (Container $row) => ContainerLink::href($row, query: ['section' => 'layout']);
    $this->get(ContainerLink::href($root))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canVisualize', true)->where('visualization', null));
    $this->get($url($root))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('containers/Show')->where('activeSection', 'layout')->where('canVisualize', true)
        ->where('visualization.width', 600)->where('visualization.height', 300)->where('visualization.depth', 400)
        ->has('visualization.objects', 3)->where('contents', null)->where('children', null)->where('allContents', null)
        ->where('visualization.objects', function ($objects) use ($child, $unknown, $url) {
            $rows = collect($objects)->keyBy('name');

            return $rows->keys()->all() === ['Direct item', $child->translated_friendly_name, $unknown->translated_friendly_name]
                && $rows['Direct item']['quantity'] === '2.0000'
                && $rows['Direct item']['dimension'] === ['width' => 100, 'height' => 20, 'depth' => 50]
                && $rows[$child->translated_friendly_name]['kind'] === 'container' && $rows[$child->translated_friendly_name]['href'] === $url($child)
                && $rows[$child->translated_friendly_name]['dimension'] === ['width' => 200, 'height' => 100, 'depth' => 150]
                && $rows[$unknown->translated_friendly_name]['href'] === ContainerLink::href($unknown)
                && $rows->every(fn ($row) => $row['editable'] === true && $row['included'] === false && $row['removable'] === false);
        }));
    $this->get($url($child))->assertOk()->assertInertia(fn (Assert $page) => $page->has('visualization.objects', 2)->where('visualization.objects.0.name', 'Nested item')->where('visualization.objects.1.name', $leaf->translated_friendly_name));
    $this->get($url($empty))->assertOk()->assertInertia(fn (Assert $page) => $page->where('activeSection', 'layout')->has('visualization.objects', 0));
    foreach ([$unknown, $leaf] as $incomplete) {
        $this->get($url($incomplete))->assertOk()->assertInertia(fn (Assert $page) => $page->where('activeSection', 'overview')->where('canVisualize', false)->where('visualization', null));
    }
    $this->get('/containers/'.$org->id.'/'.$outside->id.'?section=layout')->assertNotFound();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'containers.view')->pluck('id'));
    $this->get($url($root))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'layout')->where('record.itemsCount', null)->has('visualization.objects', 2)
        ->where('visualization.objects.0.name', $child->translated_friendly_name)->where('visualization.objects.1.name', $unknown->translated_friendly_name));
});

it('uses exact serial dimensions with per-axis item fallback and hides serial information without permission in container scenes', function () {
    [$user, $org] = containerOwner();
    $this->actingAs($user);
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Serial box', 'code' => 'SERIAL-BOX', 'dimension' => ['width' => 60, 'length' => 40, 'height' => 30, 'unit' => 'cm']]);
    $type = ItemType::forceCreate(['organization_id' => $org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Device', 'item_type_id' => $type->id, 'total_quantity' => 1, 'dimension' => ['width' => 50, 'length' => 20, 'height' => 30, 'unit' => 'mm']]);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'SECRET-1', 'extra' => ['dimension' => ['width' => 7, 'unit' => 'cm']]]);
    $this->patch('/containers/'.$org->id.'/'.$container->id, ['contents' => [['item_id' => $item->id, 'quantity' => 1, 'serial_ids' => [$serial->id]]]])->assertSessionHasNoErrors();
    $href = ContainerLink::href($container, query: ['section' => 'layout']);
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('visualization.objects.0.serial', 'SECRET-1')
        ->where('visualization.objects.0.dimension.width', 70)
        ->where('visualization.objects.0.dimension.depth', 20)
        ->where('visualization.objects.0.dimension.height', 30));
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['containers.view', 'items.view'])->pluck('id'));
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('visualization.objects.0.serial', null)
        ->where('visualization.objects.0.dimension.width', 50)
        ->where('visualization.objects.0.editable', false));
});

it('explicitly includes container placements and nested boxes, resets positions without removing membership, and removes only the scene object', function () {
    [$user, $org] = containerOwner();
    $this->actingAs($user);
    $size = ['width' => 60, 'height' => 30, 'length' => 40, 'unit' => 'cm'];
    $parent = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Parent', 'code' => 'PARENT', 'dimension' => $size]);
    $child = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Child', 'code' => 'CHILD', 'parent_container_id' => $parent->id]);
    $other = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Other', 'code' => 'OTHER', 'dimension' => $size]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Direct', 'total_quantity' => 2]);
    $item->storageContainers()->attach($parent->id, ['organization_id' => $org->id, 'quantity' => 1]);
    $pivot = DB::table('item_container')->sole();
    $url = '/containers/'.$org->id.'/'.$parent->id.'/layout';
    $href = ContainerLink::href($parent, query: ['section' => 'layout']);
    $payload = ['epoch' => SpatialPoseWriter::epoch(), 'key' => 'item_container:'.$pivot->id, 'selected' => true];
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization.objects.0.included', false)->where('visualization.objects.1.included', false));
    $this->patchJson('/containers/'.$org->id.'/'.$other->id.'/layout', $payload)->assertNotFound();
    $this->patch($url, $payload)->assertSessionHasNoErrors();
    $position = DB::table('layout_positions')->where('item_container_id', $pivot->id)->sole();
    expect($position->x)->toBeNull();
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization.objects.0.included', true)->where('visualization.objects.1.included', false));
    $tokens = ['generation' => $position->generation, 'revision' => $position->revision];
    $this->patchJson($url, $payload)->assertUnprocessable();
    $pose = ['epoch' => $payload['epoch'], 'key' => $payload['key'], ...$tokens, 'x' => 1200, 'z' => 3400, 'yaw' => 90, 'pitch' => 0, 'yMm' => 10];
    $this->patch($url, $pose)->assertSessionHasNoErrors();
    $position = DB::table('layout_positions')->where('item_container_id', $pivot->id)->sole();
    expect($position->x)->toBe(1200);
    $this->patch($url, [...$pose, 'clear' => true, 'revision' => $position->revision])->assertSessionHasNoErrors();
    $position = DB::table('layout_positions')->where('item_container_id', $pivot->id)->sole();
    expect($position->x)->toBeNull();
    $this->patch($url, [...$payload, 'selected' => false, 'generation' => $position->generation, 'revision' => $position->revision])->assertSessionHasNoErrors();
    expect(DB::table('layout_positions')->where('item_container_id', $pivot->id)->exists())->toBeFalse()
        ->and($parent->items()->count())->toBe(1)->and(ItemStock::allocated($item))->toBe('1.0000');
    $this->patch($url, [...$payload, 'key' => 'container:'.$child->id])->assertSessionHasNoErrors();
    $childPosition = DB::table('layout_positions')->where('container_id', $child->id)->sole();
    $this->get($href)->assertOk()->assertInertia(fn (Assert $page) => $page->where('visualization.objects.0.included', false)->where('visualization.objects.1.included', true));
    $this->patch($url, [...$payload, 'key' => 'container:'.$child->id, 'selected' => false, 'generation' => $childPosition->generation, 'revision' => $childPosition->revision])->assertSessionHasNoErrors();
    expect($child->fresh()->parent_container_id)->toBe($parent->id);
    $this->patch($url, $payload)->assertSessionHasNoErrors();
    $this->delete('/containers/'.$org->id.'/'.$parent->id.'/contents/'.$pivot->id)->assertSessionHasNoErrors();
    expect(DB::table('layout_positions')->count())->toBe(0);
});
