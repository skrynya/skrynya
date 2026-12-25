<?php

use App\Models\Floor\Floor;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Location\Location;
use App\Models\Permission;
use App\Models\Room\Room;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

it('matches actual API JSON to each resource and pagination exception in the published specification', function (): void {
    $user = User::factory()->create();
    foreach (['organizations.view', 'countries.view', 'currencies.view', 'icons.view', 'units_of_measurement.view', 'unit_of_measurement_types.view', 'permissions.view', 'roles.view', 'users.view', 'settings.view'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    foreach (['roles.view', 'locations.view', 'floors.view', 'rooms.view'] as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Contract organization']);
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Main', 'code' => 'MAIN', 'type' => 'internal', 'icon' => 'map-pin']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 1, 'url' => 'room-one', 'friendly_name' => 'Office', 'icon' => 'house']);
    $records = [
        'countries' => Country::create(['code' => 'UA', 'name' => 'Ukraine', 'capital' => 'Kyiv']),
        'currencies' => Currency::create(['code' => 'UAH', 'name' => 'Hryvnia', 'sign' => '₴']),
        'icons' => Icon::create(['name' => 'tag']),
        'unit-of-measurement-types' => $type = UnitOfMeasurementType::create(['name' => 'Length', 'code' => 'length', 'icon' => 'ruler', 'color' => '#aaaaff']),
        'units-of-measurement' => UnitOfMeasurement::create(['name' => 'Metre', 'short_name' => 'm', 'unit_type' => 'length', 'unit_of_measurement_type_id' => $type->id]),
    ];
    $base = 'http://api.skrynya.test/api/v1';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    foreach (['/me', '/me/tokens', '/me/permissions', '/workspace', '/locales', '/organizations', '/organizations/memberships', '/users', '/roles', '/permissions', '/system-settings/accent', '/background-tasks/tasks', '/background-tasks/stats', '/background-tasks/runs', '/background-tasks/tasks/permissions.sync'] as $path) {
        $contract = $path === '/background-tasks/tasks/permissions.sync' ? '/background-tasks/tasks/{key}' : $path;
        ApiContractShape::assert($this->getJson($base.$path)->assertOk(), $contract);
    }
    foreach ($records as $path => $row) {
        ApiContractShape::assert($this->getJson($base.'/'.$path)->assertOk(), '/'.$path);
        ApiContractShape::assert($this->getJson($base.'/'.$path.'/'.$row->id)->assertOk(), '/'.$path.'/{record}');
    }
    foreach (['' => '', '/locations' => '/locations', '/locations/'.$location->id => '/locations/{location}', '/locations/'.$location->id.'/rooms' => '/locations/{location}/rooms', '/floors' => '/floors', '/floors/'.$floor->id => '/floors/{floor}', '/floors/'.$floor->id.'/rooms' => '/floors/{floor}/rooms', '/rooms' => '/rooms', '/rooms/'.$room->id => '/rooms/{room}', '/members' => '/members', '/roles' => '/roles', '/roles/'.$org->roles()->firstOrFail()->id => '/roles/{role}', '/permissions' => '/permissions'] as $actual => $contract) {
        ApiContractShape::assert($this->getJson($base.'/organizations/'.$org->id.$actual)->assertOk(), '/organizations/{organization}'.$contract);
    }
    ApiContractShape::assert($this->getJson($base.'/icons?per_page=101')->assertUnprocessable(), '/icons');
});
