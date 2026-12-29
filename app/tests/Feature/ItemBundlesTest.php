<?php

use App\Authorization\PermissionSet;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Floor\Floor;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Item;
use App\Models\Items\ItemBundleInstance;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\User;
use App\Services\Items\ItemBundles;
use App\Services\Items\ItemStock;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->org = app(OrganizationWriter::class)->create(User::factory()->create(), ['name' => 'Kits']);
    $this->kitType = ItemType::forceCreate(['organization_id' => $this->org->id, 'name' => 'Kit', 'code' => 'bundle', 'extra' => ['supports_bundle_components' => true]]);
    $this->kit = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Starter kit', 'item_type_id' => $this->kitType->id, 'bundle_mode' => 'virtual']);
    $this->ribbon = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Ribbon', 'total_quantity' => '2.9999']);
    $this->boxes = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Boxes', 'total_quantity' => '10']);
    $this->svc = app(ItemBundles::class);
    $this->grants = new PermissionSet(['items.view', 'items.edit']);
    $this->parts = [['item_id' => $this->ribbon->id, 'quantity' => '0.5000'], ['item_id' => $this->boxes->id, 'quantity' => 2]];
});

it('computes complete virtual kits without duplicating component stock and searches eligible SKU choices', function () {
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => $this->parts]);
    $detail = $this->svc->detail($this->org, $this->kit->refresh());
    expect($detail['available'])->toBe(5)->and($detail['assemble_limit'])->toBe(0)
        ->and($detail['components'][0]['name'])->toBe('Ribbon')->and($this->kit->total_quantity)->toBe('0.0000')
        ->and($this->svc->choices($this->org, $this->kit, 'Ribb'))->toBe([['id' => $this->ribbon->id, 'label' => 'Ribbon']]);
    $this->boxes->update(['total_quantity' => '3']);
    $projected = Item::query()->selectRaw(ItemBundles::effectiveQuantitySql().' AS effective')->findOrFail($this->kit->id);
    expect((int) $projected->effective)->toBe(1)->and($this->svc->detail($this->org, $this->kit)['available'])->toBe(1);
    expect(fn () => $this->svc->assemble($this->org, $this->grants, $this->kit->id, ['quantity' => 1]))->toThrow(ValidationException::class);
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => []]);
    expect($this->svc->detail($this->org, $this->kit)['available'])->toBe(0);
});

it('atomically consumes and returns exact physical quantities without allowing overspending or recipe changes', function () {
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'physical', 'components' => $this->parts]);
    expect($this->svc->detail($this->org, $this->kit->refresh())['assemble_limit'])->toBe(5);
    $this->svc->assemble($this->org, $this->grants, $this->kit->id, ['quantity' => 3]);
    expect($this->kit->refresh()->total_quantity)->toBe('3.0000')->and($this->ribbon->refresh()->total_quantity)->toBe('1.4999')
        ->and($this->boxes->refresh()->total_quantity)->toBe('4.0000');
    foreach ([0, '1e1', true, '0.3', 3] as $invalid) {
        expect(fn () => $this->svc->assemble($this->org, $this->grants, $this->kit->id, ['quantity' => $invalid]))->toThrow(ValidationException::class);
    }
    expect(fn () => $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => []]))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'virtual', 'components' => $this->parts]))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->disassemble($this->org, $this->grants, $this->kit->id, ['quantity' => 4]))->toThrow(ValidationException::class);
    $this->svc->disassemble($this->org, $this->grants, $this->kit->id, ['quantity' => 3]);
    expect($this->kit->refresh()->total_quantity)->toBe('0.0000')->and($this->ribbon->refresh()->total_quantity)->toBe('2.9999')
        ->and($this->boxes->refresh()->total_quantity)->toBe('10.0000');
});

it('rejects self reference, nested and foreign components, duplicate IDs and forbidden decimals without replacing a good recipe', function () {
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => $this->parts]);
    $other = app(OrganizationWriter::class)->create(User::factory()->create(), ['name' => 'Other']);
    $foreign = Item::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign']);
    $nested = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Nested', 'bundle_mode' => 'physical', 'item_type_id' => $this->kitType->id]);
    $unit = UnitOfMeasurement::create(['name' => 'Piece', 'short_name' => 'pc', 'unit_type' => 'quantity']);
    $this->boxes->update(['unit_of_measurement_id' => $unit->id]);
    foreach ([$this->kit->id, $nested->id, $foreign->id] as $invalid) {
        expect(fn () => $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => [['item_id' => $invalid, 'quantity' => 1]]]))->toThrow(ValidationException::class);
    }
    foreach (['0.2500', '0.00001', '1e2', 0, true] as $invalid) {
        expect(fn () => $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => [['item_id' => $this->boxes->id, 'quantity' => $invalid]]]))->toThrow(ValidationException::class);
    }
    expect(fn () => $this->svc->save($this->org, $this->grants, $this->kit->id, ['components' => [$this->parts[0], $this->parts[0]]]))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->save($this->org, new PermissionSet(['items.view']), $this->kit->id, ['components' => []]))->toThrow(HttpException::class);
    expect(array_column($this->svc->detail($this->org, $this->kit)['components'], 'item_id'))->toBe([$this->ribbon->id, $this->boxes->id]);
});

it('never consumes allocated room stock or bypasses serial authorization', function () {
    $type = ItemType::forceCreate(['organization_id' => $this->org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $serialPart = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Serialized SKU', 'item_type_id' => $type->id, 'total_quantity' => 1]);
    expect($this->svc->choices($this->org, $this->kit, 'Serialized', 'virtual'))->toBe([['id' => $serialPart->id, 'label' => 'Serialized SKU']])
        ->and($this->svc->choices($this->org, $this->kit, 'Serialized', 'physical'))->toBe([]);
    expect(fn () => $this->svc->choices($this->org, $this->kit, null, 'invalid'))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'physical', 'components' => [['item_id' => $serialPart->id, 'quantity' => 1]]]))->toThrow(HttpException::class);

    $location = Location::forceCreate(['organization_id' => $this->org->id, 'name' => 'Home', 'code' => 'home', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $this->org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $this->org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Storage', 'url' => 'bundle-room', 'icon' => 'house']);
    $this->boxes->rooms()->attach($room->id, ['organization_id' => $this->org->id, 'quantity' => '8']);
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'physical', 'components' => $this->parts]);
    expect($this->svc->detail($this->org, $this->kit->refresh())['assemble_limit'])->toBe(1);
    expect(fn () => $this->svc->assemble($this->org, $this->grants, $this->kit->id, ['quantity' => 2]))->toThrow(ValidationException::class);
    $this->svc->assemble($this->org, $this->grants, $this->kit->id, ['quantity' => 1]);
    $this->kit->rooms()->attach($room->id, ['organization_id' => $this->org->id, 'quantity' => '1']);
    expect($this->svc->detail($this->org, $this->kit->refresh())['disassemble_limit'])->toBe(0);
    expect(fn () => $this->svc->disassemble($this->org, $this->grants, $this->kit->id, ['quantity' => 1]))->toThrow(ValidationException::class);
    expect($this->boxes->refresh()->total_quantity)->toBe('8.0000');
});

it('keeps a fractional recipe attached to its unit even after all fractional component stock is consumed', function () {
    $unit = UnitOfMeasurement::create(['name' => 'Meters', 'short_name' => 'm', 'unit_type' => 'length']);
    $this->ribbon->update(['unit_of_measurement_id' => $unit->id, 'total_quantity' => '1.0000']);
    $recipe = [['item_id' => $this->ribbon->id, 'quantity' => '0.5000']];
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'physical', 'components' => $recipe]);
    $this->svc->assemble($this->org, $this->grants, $this->kit->id, ['quantity' => 2]);
    expect($this->ribbon->refresh()->total_quantity)->toBe('0.0000')
        ->and(ItemStock::hasFractionalInventory(Item::query()->where('unit_of_measurement_id', $unit->id)))->toBeTrue();
});

it('installs the same bundle CHECKs on fresh and existing items tables and never discards configured recipes on rollback', function () {
    $migration = require database_path('migrations/0001_01_01_000049_create_item_bundle_components_table.php');
    $constraints = fn () => DB::table('pg_constraint')
        ->whereRaw("conrelid = 'items'::regclass")->whereIn('conname', ['items_bundle_mode_check', 'items_physical_bundle_stock_check', 'items_virtual_bundle_stock_check'])
        ->orderBy('conname')->selectRaw('pg_get_constraintdef(oid) AS predicate')->pluck('predicate')->all();
    $fresh = $constraints();
    expect($fresh)->toHaveCount(3);
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    expect(Schema::hasTable('item_bundle_components'))->toBeTrue();
    $this->kit->delete();
    $migration->down();
    expect(Schema::hasTable('item_bundle_components'))->toBeFalse()
        ->and($constraints())->toBe($fresh);
    Schema::table('items', fn (Blueprint $table) => $table->dropColumn('bundle_mode'));
    expect($constraints())->toBe([]);
    $migration->up();
    expect($constraints())->toBe($fresh)->and(Schema::hasTable('item_bundle_components'))->toBeTrue();
});

it('assembles exact mixed serialized identities and returns precisely the chosen unplaced instance', function () {
    $grants = new PermissionSet(['items.view', 'items.edit', 'serial_numbers.view', 'serial_numbers.edit']);
    $type = ItemType::forceCreate(['organization_id' => $this->org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $part = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Serial Part', 'item_type_id' => $type->id, 'total_quantity' => 3]);
    $serials = [];
    foreach (['A-001', 'A-002', 'A-003'] as $name) {
        $serials[] = SerialNumber::forceCreate(['organization_id' => $this->org->id, 'item_id' => $part->id, 'serial_number' => $name]);
    }
    [$one,$two,$three] = $serials;
    $recipe = [['item_id' => $part->id, 'quantity' => 1], ['item_id' => $this->boxes->id, 'quantity' => 2]];
    $this->svc->save($this->org, $grants, $this->kit->id, ['mode' => 'physical', 'components' => $recipe]);
    $kit = $this->kit->refresh();
    expect($this->svc->tracked($kit))->toBeTrue();
    expect($this->svc->choices($this->org, $kit, 'Serial', 'physical', true))->toBe([['id' => $part->id, 'label' => 'Serial Part']]);
    expect($this->svc->serialChoices($this->org, $kit, $part->id, 'A-00'))->toHaveCount(3);
    expect(fn () => $this->svc->assemble($this->org, $grants, $kit->id, ['quantity' => 1]))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->assemble($this->org, $grants, $kit->id, ['quantity' => 2, 'serial_ids' => [$one->id, $two->id]]))->toThrow(ValidationException::class);
    expect(fn () => $this->svc->assemble($this->org, $this->grants, $kit->id, ['quantity' => 1, 'serial_ids' => [$one->id]]))->toThrow(HttpException::class);
    $this->svc->assemble($this->org, $grants, $kit->id, ['quantity' => 1, 'serial_ids' => [$two->id]]);
    $this->svc->assemble($this->org, $grants, $kit->id, ['quantity' => 1, 'serial_ids' => [$one->id]]);
    expect($part->refresh()->total_quantity)->toBe('1.0000')->and($this->boxes->refresh()->total_quantity)->toBe('6.0000')
        ->and($kit->refresh()->total_quantity)->toBe('2.0000');
    expect($this->svc->serialChoices($this->org, $kit, $part->id))->toBe([['id' => $three->id, 'label' => 'A-003']]);
    $instanceOne = $one->refresh()->bundle_instance_id;
    $instanceTwo = $two->refresh()->bundle_instance_id;
    expect($instanceOne)->not->toBeNull()->not->toBe($instanceTwo);
    expect($one->status)->toBe(SerialNumberStatus::BUNDLED)->and($one->item_id)->toBe($part->id);
    expect(fn () => $this->svc->assemble($this->org, $grants, $kit->id, ['quantity' => 1, 'serial_ids' => [$one->id]]))->toThrow(ValidationException::class);
    $location = Location::forceCreate(['organization_id' => $this->org->id, 'name' => 'Workshop', 'code' => 'workshop', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $this->org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $this->org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Storage', 'url' => 'serialized-kit-room', 'icon' => 'house']);
    $kit->rooms()->attach($room->id, ['organization_id' => $this->org->id, 'quantity' => 1, 'bundle_instance_id' => $instanceOne]);
    $detail = $this->svc->detail($this->org, $kit, true);
    expect($detail['instances'][0]['id'])->toBe($instanceTwo)->and($detail['instances'][0]['placed'])->toBeFalse()
        ->and($detail['instances'][1]['id'])->toBe($instanceOne)->and($detail['instances'][1]['placed'])->toBeTrue()
        ->and($detail['instances'][1]['serials'][0]['serial_number'])->toBe('A-001')
        ->and($this->svc->detail($this->org, $kit)['instances'][0]['serials'])->toBe([]);
    expect(fn () => $this->svc->disassemble($this->org, $grants, $kit->id, ['quantity' => 1, 'instance_id' => $instanceOne]))->toThrow(ValidationException::class);
    $this->svc->disassemble($this->org, $grants, $kit->id, ['quantity' => 1, 'instance_id' => $instanceTwo]);
    expect($kit->refresh()->total_quantity)->toBe('1.0000')->and($part->refresh()->total_quantity)->toBe('2.0000')
        ->and($two->refresh()->status)->toBe(SerialNumberStatus::AVAILABLE)->and($two->bundle_instance_id)->toBeNull()
        ->and($one->refresh()->status)->toBe(SerialNumberStatus::BUNDLED)
        ->and(ItemBundleInstance::query()->find($instanceTwo))->toBeNull();
    $kit->rooms()->detach($room->id);
    $this->svc->disassemble($this->org, $grants, $kit->id, ['quantity' => 1, 'instance_id' => $instanceOne]);
    expect($kit->refresh()->total_quantity)->toBe('0.0000')->and($part->refresh()->total_quantity)->toBe('3.0000')
        ->and($this->boxes->refresh()->total_quantity)->toBe('10.0000')->and($one->refresh()->status)->toBe(SerialNumberStatus::AVAILABLE);
});

it('fails closed on incorrectly selected identities, legacy placements and instance rollback', function () {
    $grants = new PermissionSet(['items.view', 'items.edit', 'serial_numbers.view', 'serial_numbers.edit']);
    $type = ItemType::forceCreate(['organization_id' => $this->org->id, 'name' => 'Serial', 'code' => 'serial', 'extra' => ['requires_serial_number' => true]]);
    $first = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'First', 'item_type_id' => $type->id, 'total_quantity' => 2]);
    $second = Item::forceCreate(['organization_id' => $this->org->id, 'name' => 'Second', 'item_type_id' => $type->id, 'total_quantity' => 1]);
    $one = SerialNumber::forceCreate(['organization_id' => $this->org->id, 'item_id' => $first->id, 'serial_number' => 'First one']);
    $two = SerialNumber::forceCreate(['organization_id' => $this->org->id, 'item_id' => $first->id, 'serial_number' => 'First two']);
    $three = SerialNumber::forceCreate(['organization_id' => $this->org->id, 'item_id' => $second->id, 'serial_number' => 'Second one']);
    $recipe = [['item_id' => $first->id, 'quantity' => 1], ['item_id' => $second->id, 'quantity' => 1]];
    $this->svc->save($this->org, $grants, $this->kit->id, ['mode' => 'physical', 'components' => $recipe]);
    foreach ([[$one->id, $two->id], [$one->id, $one->id]] as $wrong) {
        expect(fn () => $this->svc->assemble($this->org, $grants, $this->kit->id, ['quantity' => 1, 'serial_ids' => $wrong]))->toThrow(ValidationException::class);
    }
    $location = Location::forceCreate(['organization_id' => $this->org->id, 'name' => 'Workshop', 'code' => 'workshop', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $this->org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $this->org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Storage', 'url' => 'serialized-legacy', 'icon' => 'house']);
    $second->rooms()->attach($room->id, ['organization_id' => $this->org->id, 'quantity' => 1, 'serial_number_id' => $three->id]);
    expect(fn () => $this->svc->assemble($this->org, $grants, $this->kit->id, ['quantity' => 1, 'serial_ids' => [$one->id, $three->id]]))->toThrow(ValidationException::class);
    expect($this->svc->serialChoices($this->org, $this->kit->refresh(), $second->id))->toBe([]);
    $second->rooms()->detach($room->id);
    $this->svc->assemble($this->org, $grants, $this->kit->id, ['quantity' => 1, 'serial_ids' => [$one->id, $three->id]]);
    $instance = $one->refresh()->bundle_instance_id;
    $migration = require database_path('migrations/0001_01_01_000050_create_item_bundle_instances_table.php');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    $this->kit->rooms()->attach($room->id, ['organization_id' => $this->org->id, 'quantity' => 1]);
    expect(fn () => $this->svc->disassemble($this->org, $grants, $this->kit->id, ['quantity' => 1, 'instance_id' => $instance]))->toThrow(ValidationException::class);
    $this->kit->rooms()->detach($room->id);
    $this->svc->disassemble($this->org, $grants, $this->kit->id, ['quantity' => 1, 'instance_id' => $instance]);
    $migration->down();
    expect(Schema::hasTable('item_bundle_instances'))->toBeFalse()
        ->and(Schema::hasColumn('item_container', 'bundle_instance_id'))->toBeTrue();
    foreach (['serial_numbers', 'item_room', 'item_container', 'item_equipment', 'item_shelf'] as $tableName) {
        Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn('bundle_instance_id'));
    }
    $migration->up();
    expect(Schema::hasTable('item_bundle_instances'))->toBeTrue()
        ->and(Schema::hasColumn('serial_numbers', 'bundle_instance_id'))->toBeTrue();
    foreach (['item_room', 'item_container', 'item_equipment', 'item_shelf'] as $placement) {
        expect(Schema::hasColumn($placement, 'bundle_instance_id'))->toBeTrue()
            ->and(Schema::hasIndex($placement, $placement.'_bundle_instance_unique', 'unique'))->toBeTrue();
        $foreign = collect(Schema::getForeignKeys($placement))->firstWhere('name', $placement.'_bundle_instance_fk');
        expect($foreign)->not->toBeNull()
            ->and($foreign['columns'])->toBe(['bundle_instance_id', 'item_id', 'organization_id'])
            ->and($foreign['foreign_table'])->toBe('item_bundle_instances')
            ->and($foreign['foreign_columns'])->toBe(['id', 'bundle_item_id', 'organization_id']);
    }

});

it('loads physical kit stock in a bounded query batch and omits allocation projections for virtual kits', function () {
    $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'physical', 'components' => $this->parts]);
    $kit = $this->kit->refresh();
    DB::enableQueryLog();
    try {
        $detail = $this->svc->detail($this->org, $kit);
        $physicalQueries = DB::getQueryLog();
        DB::flushQueryLog();
        expect(ItemStock::hasPlacements($kit))->toBeFalse()->and(count(DB::getQueryLog()))->toBe(1);
        expect($detail['assemble_limit'])->toBe(5)->and($detail['tracked'])->toBeFalse()
            ->and(count($physicalQueries))->toBeLessThanOrEqual(4);
        $this->svc->save($this->org, $this->grants, $this->kit->id, ['mode' => 'virtual', 'components' => $this->parts]);
        $kit->refresh();
        DB::flushQueryLog();
        $detail = $this->svc->detail($this->org, $kit);
        $virtualQueries = DB::getQueryLog();
        expect($detail['available'])->toBe(5)->and(count($virtualQueries))->toBeLessThanOrEqual(3);
        foreach ($virtualQueries as $query) {
            expect($query['query'])->not->toContain('item_person_allocations', 'available_serials', 'allocated_rooms', 'item_bundle_instances');
        }
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
});
