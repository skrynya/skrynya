<?php

use App\Enums\Location\LocationType;
use App\Models\Floor\Floor;
use App\Models\General\Person;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\Container;
use App\Models\Storage\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;

it('stores a location hierarchy and a vehicle with an owner, parking place and contents', function (): void {
    $org = Organization::factory()->create();
    $location = (new Location(['name' => 'Home', 'code' => 'home', 'type' => LocationType::INTERNAL, 'icon' => 'house']))->forceFill(['organization_id' => $org->id]);
    $location->save();
    $floor = (new Floor(['location_id' => $location->id, 'floor_number' => 1]))->forceFill(['organization_id' => $org->id]);
    $floor->save();
    $room = (new Room(['floor_id' => $floor->id, 'room_number' => 1, 'url' => 'garage', 'icon' => 'warehouse', 'friendly_name' => 'Garage', 'dimension' => ['width' => 4, 'length' => 6, 'unit' => 'm']]))->forceFill(['organization_id' => $org->id]);
    $room->save();
    $person = (new Person(['first_name' => 'Test', 'last_name' => 'Owner']))->forceFill(['organization_id' => $org->id]);
    $person->save();
    $vehicle = (new Vehicle(['name' => 'Car', 'icon' => 'car', 'room_id' => $room->id, 'owner_person_id' => $person->id, 'vin_number' => 'TESTVIN']))->forceFill(['organization_id' => $org->id]);
    $vehicle->directory_service = ['registration_plate' => 'TEST 1', 'odometer_km' => 100];
    $vehicle->save();
    $item = (new Item(['name' => 'Tool']))->forceFill(['organization_id' => $org->id]);
    $item->save();
    $container = (new Container(['code' => 'BOX', 'friendly_name' => 'Box', 'parent_type' => 'vehicle', 'parent_id' => $vehicle->id]))->forceFill(['organization_id' => $org->id]);
    $container->save();
    $serial = (new SerialNumber(['serial_number' => 'TOOL1', 'item_id' => $item->id, 'location_type' => 'container', 'location_id' => $container->id]))->forceFill(['organization_id' => $org->id]);
    $serial->save();
    $vehicle->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 1]);
    app()->setLocale('uk');
    expect($location->type)->toBe(LocationType::INTERNAL)
        ->and($location->floors()->sole()->is($floor))->toBeTrue()
        ->and($location->rooms()->sole()->is($room))->toBeTrue()
        ->and($floor->name)->toBe('Поверх №1')
        ->and($room->fresh()->dimension)->toBeInstanceOf(Dimension::class)
        ->and($room->floor->is($floor))->toBeTrue()
        ->and($room->vehicles()->sole()->is($vehicle))->toBeTrue()
        ->and($person->full_name)->toBe('Test Owner')
        ->and($person->ownedVehicles()->sole()->is($vehicle))->toBeTrue()
        ->and($vehicle->ownerPerson->is($person))->toBeTrue()
        ->and($vehicle->room->is($room))->toBeTrue()
        ->and($vehicle->fresh()->directory_service['odometer_km'])->toBe(100)
        ->and($vehicle->containers()->sole()->is($container))->toBeTrue()
        ->and($container->parent->is($vehicle))->toBeTrue()
        ->and(Container::with('parent')->findOrFail($container->id)->parent->is($vehicle))->toBeTrue()
        ->and($serial->location->is($container))->toBeTrue()
        ->and($container->serialNumbers()->sole()->is($serial))->toBeTrue()
        ->and($item->vehicles()->sole()->is($vehicle))->toBeTrue();
});

it('rejects cross-organization placement and hides even malformed polymorphic links on reads', function (): void {
    $one = Organization::factory()->create();
    $two = Organization::factory()->create();
    $vehicle = (new Vehicle(['name' => 'Car', 'icon' => 'car']))->forceFill(['organization_id' => $one->id]);
    $vehicle->save();
    $person = (new Person(['first_name' => 'Other', 'last_name' => 'Owner']))->forceFill(['organization_id' => $two->id]);
    $person->save();
    expect(fn () => DB::transaction(fn () => $vehicle->update(['owner_person_id' => $person->id])))->toThrow(QueryException::class);
    $values = ['code' => 'BAD', 'friendly_name' => 'Bad', 'parent_type' => 'vehicle', 'parent_id' => $vehicle->id];
    expect(fn () => (new Container($values))->forceFill(['organization_id' => $two->id])->save())->toThrow(ValidationException::class);
    expect(fn () => (new Container([...$values, 'parent_type' => Person::class]))->forceFill(['organization_id' => $two->id])->save())->toThrow(ValidationException::class);
    $id = app(Shortflake::class)->next();
    DB::table('containers')->insert(['id' => $id, 'organization_id' => $two->id, ...$values]);
    expect(Container::findOrFail($id)->parent)->toBeNull()
        ->and(Container::with('parent')->findOrFail($id)->parent)->toBeNull()
        ->and($vehicle->containers()->count())->toBe(0)
        ->and(Vehicle::with('containers')->findOrFail($vehicle->id)->containers)->toBeEmpty();
});

it('keeps print templates scoped to their organization and filters applicable entities', function (): void {
    $one = Organization::factory()->create();
    $two = Organization::factory()->create();
    $template = (new PrintTemplate(['name' => 'Box label', 'entity_types' => ['container']]))->forceFill(['organization_id' => $one->id, 'is_system' => true]);
    $template->printer_type = 'thermal';
    $template->items_config = [['size' => 'small', 'copies' => 2]];
    $template->save();
    expect($template->fresh()->printer_type)->toBe('thermal')
        ->and($template->fresh()->items_config[0]['copies'])->toBe(2)
        ->and(PrintTemplate::forOrganization($one)->forEntityType('container')->count())->toBe(1)
        ->and(PrintTemplate::forOrganization($one)->forEntityType('shelf')->count())->toBe(0)
        ->and(PrintTemplate::forOrganization($two)->forEntityType('container')->count())->toBe(0);
});
