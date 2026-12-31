<?php

use App\Models\General\Person;
use App\Models\Items\Item;
use App\Models\Storage\Container;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function vehicleWorkspace(array $grants): array
{
    $ids = collect($grants)->map(fn ($name) => OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])->id);
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Transport test']);
    $org->roles()->firstOrFail()->permissions()->sync($ids);

    return [$user, $org];
}

it('creates and edits a vehicle through the directory and shows authorized contents', function () {
    [$user,$org] = vehicleWorkspace(['vehicles.view', 'vehicles.create', 'vehicles.edit', 'persons.view', 'items.view', 'containers.view']);
    $owner = Person::forceCreate(['organization_id' => $org->id, 'first_name' => 'Test', 'last_name' => 'Driver']);
    $url = '/vehicles/'.$org->id;
    $this->actingAs($user)->post($url, ['name' => 'Van', 'vin_number' => 'VEHICLE-1', 'owner_person_id' => $owner->id, 'registration_plate' => 'AB 1234', 'odometer_km' => 0, 'translations' => ['uk' => ['name' => 'Фургон']]])->assertSessionHasNoErrors();
    $row = Vehicle::sole();
    expect($row->owner_person_id)->toBe($owner->id)->and($row->directory_service['registration_plate'])->toBe('AB 1234');
    $this->get($url.'?search=VEHICLE-1&owner_person_id='.$owner->id)->assertInertia(fn (Assert $p) => $p->component('vehicles/Index')->where('sorts', ['newest', 'oldest', 'name-asc', 'name-desc'])->where('vehicles.total', 1)->where('vehicles.data.0.ownerPersonName', 'Test Driver')->missing('vehicles.data.0.room_id'));
    $this->patch($url.'/'.$row->id, ['odometer_km' => 350])->assertSessionHasNoErrors();
    expect($row->fresh()->directory_service['registration_plate'])->toBe('AB 1234')->and($row->fresh()->directory_service['odometer_km'])->toBe(350)->and($row->fresh()->owner_person_id)->toBe($owner->id);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool']);
    $row->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => 2]);
    $container = Container::forceCreate(['organization_id' => $org->id, 'parent_type' => 'vehicle', 'parent_id' => $row->id, 'code' => 'KIT', 'friendly_name' => 'Tools']);
    $this->get($url.'/'.$row->id.'?section=containers')->assertInertia(fn (Assert $p) => $p->component('vehicles/Show')->where('sections.containers.data.0.id', $container->id)->missing('sections.items'));
    $this->get($url.'/'.$row->id.'?section=items')->assertInertia(fn (Assert $p) => $p->component('vehicles/Show')->where('sections.items.data.0.name', 'Tool'));
});

it('enforces vehicle permissions, scopes optional assignments and does not clear hidden links', function () {
    [$user,$org] = vehicleWorkspace(['vehicles.view', 'vehicles.edit']);
    [, $other] = vehicleWorkspace(['vehicles.view', 'vehicles.edit']);
    $owner = Person::forceCreate(['organization_id' => $org->id, 'first_name' => 'Alice', 'last_name' => 'Driver']);
    $foreign = Vehicle::forceCreate(['organization_id' => $other->id, 'name' => 'Other', 'icon' => 'car']);
    $row = Vehicle::forceCreate(['organization_id' => $org->id, 'name' => 'Owned', 'icon' => 'car', 'owner_person_id' => $owner->id]);
    $url = '/vehicles/'.$org->id;
    $this->actingAs($user)->get($url.'/'.$foreign->id)->assertNotFound();
    $this->get('/vehicles/'.$other->id)->assertNotFound();
    $this->post($url, ['name' => 'New'])->assertForbidden();
    $this->patch($url.'/'.$row->id, ['name' => 'Mine'])->assertSessionHasNoErrors();
    expect($row->fresh()->owner_person_id)->toBe($owner->id);
    $this->patch($url.'/'.$row->id, ['owner_person_id' => null])->assertForbidden();
    $this->get($url.'?owner_person_id='.$owner->id)->assertForbidden();
    $this->get($url.'/'.$row->id.'?section=items')->assertForbidden();
    $this->get($url.'/'.$row->id)->assertInertia(fn (Assert $p) => $p->component('vehicles/Show')->missing('vehicle.edit.owner_person_id')->missing('vehicle.ownerPersonName')->missing('vehicle.owner_person_id'));
    $this->patch($url.'/'.$row->id, ['organization_id' => $other->id, 'name' => 'Cross'])->assertConflict();
});

it('documents the scoped vehicle API and rejects duplicate VIN and foreign assignments', function () {
    [$user,$org] = vehicleWorkspace(['vehicles.view', 'vehicles.create', 'vehicles.edit', 'persons.view', 'items.view', 'containers.view']);
    [,$other] = vehicleWorkspace([]);
    $owner = Person::forceCreate(['organization_id' => $other->id, 'first_name' => 'Other', 'last_name' => 'Driver']);
    $url = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/vehicles';
    $contract = '/organizations/{organization}/vehicles';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $this->postJson($url, ['name' => 'Invalid', 'owner_person_id' => $owner->id])->assertUnprocessable();
    $response = $this->postJson($url, ['name' => 'Tourer', 'vin_number' => 'VIN-A'])->assertCreated();
    $id = $response->json('data.id');
    $this->postJson($url, ['name' => 'Duplicate', 'vin_number' => 'VIN-A'])->assertUnprocessable();
    ApiContractShape::assert($this->getJson($url.'?per_page=1')->assertOk(), $contract);
    ApiContractShape::assert($this->getJson($url.'/'.$id)->assertOk(), $contract.'/{vehicle}');
    $this->patchJson($url.'/'.$id, ['odometer_km' => 200])->assertOk()->assertJsonPath('data.base_name', 'Tourer')->assertJsonPath('data.odometer_km', 200);
    foreach (['items', 'containers'] as $key) {
        ApiContractShape::assert($this->getJson($url.'/'.$id.'/'.$key)->assertOk(), $contract.'/{vehicle}/'.$key);
    }
    $this->getJson($url.'?per_page=101')->assertUnprocessable();
});

it('only exposes explicitly listed vehicle gallery photos through scoped URLs', function () {
    Storage::fake('local');
    [$user, $org] = vehicleWorkspace(['vehicles.view']);
    [$outsider, $other] = vehicleWorkspace(['vehicles.view']);
    [$restricted, $restrictedOrg] = vehicleWorkspace([]);
    $row = Vehicle::forceCreate(['organization_id' => $org->id, 'name' => 'Van', 'icon' => 'car']);
    $key = Str::uuid().'.webp';
    $otherKey = Str::uuid().'.webp';
    $path = "inventory/vehicles/{$org->id}/{$row->id}/$key";
    $row->forceFill(['images' => [$path, "inventory/vehicles/{$other->id}/{$row->id}/$otherKey", 'https://example.test/private.webp']])->save();
    Storage::disk('local')->put($path, 'gallery bytes');
    $base = "/vehicles/{$org->id}/{$row->id}";
    $web = "$base/gallery/$key";
    $this->actingAs($user)->get($base)->assertInertia(fn (Assert $p) => $p->has('vehicle.gallery', 1)->where('vehicle.gallery.0.url', $web));
    $this->get($web)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get("$base/gallery/$otherKey")->assertNotFound();
    $this->actingAs($outsider, 'web')->get($web)->assertNotFound();
    $this->get("/vehicles/{$other->id}/{$row->id}/gallery/$key")->assertNotFound();
    $this->actingAs($restricted, 'web')->get("/vehicles/{$restrictedOrg->id}/{$row->id}/gallery/$key")->assertForbidden();
    $this->actingAs($user, 'web');
    $api = "http://api.skrynya.test/api/v1/organizations/{$org->id}/vehicles/{$row->id}";
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $this->getJson($api)->assertOk()->assertJsonCount(1, 'data.gallery')->assertJsonPath('data.gallery.0.url', parse_url($api, PHP_URL_PATH).'/gallery/'.$key);
    $this->get($api.'/gallery/'.$key)->assertOk();

});
