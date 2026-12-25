<?php

use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

function locationOwner(array $permissions = ['locations.view', 'locations.create', 'locations.edit', 'locations.delete', 'floors.view', 'floors.create', 'rooms.view']): array
{
    foreach ($permissions as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Warehouse']);

    return [$user, $org];
}

function locationPayload(string $name = 'Main location', string $code = 'MAIN'): array
{
    return ['values' => ['name' => $name, 'code' => $code, 'type' => 'internal', 'icon' => 'map-pin', 'location' => 'Address', 'description' => 'Description', 'is_active' => true]];
}

it('creates, lists, filters, edits and removes an empty location within an explicit organization', function (): void {
    [$user, $org] = locationOwner();
    $base = '/locations/'.$org->id;
    $payload = [...locationPayload(), 'translations' => ['uk' => ['name' => 'Склад']]];
    $this->actingAs($user)->post($base, $payload)->assertSessionHasNoErrors()->assertRedirect($base);
    $location = Location::query()->forOrganization($org)->sole();
    expect($location->organization_id)->toBe($org->id)->and($location->getTranslation('name', 'uk'))->toBe('Склад');
    $this->get('/locations')->assertInertia(fn (Assert $page) => $page->component('locations/Index')
        ->where('organization.id', $org->id)->where('locations.total', 1)
        ->where('counts.internal', 1)->has('filterGroups', 3)->where('formSchemas.create.mode', 'create')
        ->where('formSchemas.create.fields.0.group', 'general')
        ->where('formSchemas.create.fields.3.group', 'appearance')
        ->where('formSchemas.create.fields.7.group', 'appearance')
        ->where('formSchemas.edit.fields.8.group', 'appearance')
        ->where('deleteDialog.titleKey', 'location.delete_title'));
    $this->get($base.'?search=Склад')->assertInertia(fn (Assert $page) => $page->where('locations.total', 1));
    $this->get($base.'?status=inactive')->assertInertia(fn (Assert $page) => $page->where('locations.total', 0));
    $this->postJson($base, $payload)->assertUnprocessable()->assertJsonValidationErrors(['values.name', 'values.code']);
    $origin = route('locations.organization', ['organization' => $org->id, 'search' => 'Склад', 'sort' => 'name-asc', 'page' => 2]);
    $this->withHeader('Referer', $origin)->patch($base.'/'.$location->id, [...locationPayload('New name'), 'values' => [...locationPayload('New name')['values'], 'is_active' => false]])->assertSessionHasNoErrors()->assertRedirect($origin);
    $this->withoutHeader('Referer');
    $this->get($base.'/'.$location->id)->assertInertia(fn (Assert $page) => $page->component('locations/Show')->where('location.isActive', false)->where('floors.total', 0));
    $this->delete($base.'/'.$location->id)->assertRedirect($base);
    $this->assertModelMissing($location);
});

it('does not leak locations, filters or edits outside membership and enforces view and action separately', function (): void {
    [$viewer, $org] = locationOwner(['locations.view']);
    [$other, $foreign] = locationOwner();
    $own = (new Location(locationPayload()['values']))->forceFill(['organization_id' => $org->id]);
    $own->save();
    $otherLocation = (new Location(locationPayload()['values']))->forceFill(['organization_id' => $foreign->id]);
    $otherLocation->save();
    $base = '/locations/'.$org->id;
    $this->actingAs($viewer)->get($base)->assertInertia(fn (Assert $page) => $page->where('locations.total', 1)
        ->where('locations.data.0.id', $own->id)->where('locations.data.0.floorsCount', null)
        ->missing('locations.data.0.edit')->where('formSchemas.edit', null)->has('filterGroups', 2));
    $this->get($base.'?has_floors=1')->assertForbidden();
    $this->get('/locations/'.$foreign->id)->assertNotFound();
    $this->get($base.'/'.$otherLocation->id)->assertNotFound();
    $this->postJson($base, locationPayload('Unauthorized'))->assertForbidden();
    $this->patchJson($base.'/'.$own->id, locationPayload('Unauthorized'))->assertForbidden();
    $this->deleteJson($base.'/'.$own->id)->assertForbidden();
    $this->assertModelExists($own);
});

it('adds floors from the location screen and refuses to delete a nonempty location', function (): void {
    [$user, $org] = locationOwner();
    $location = (new Location(locationPayload()['values']))->forceFill(['organization_id' => $org->id]);
    $location->save();
    $url = '/locations/'.$org->id.'/'.$location->id;
    $this->actingAs($user)->post($url.'/floors', ['floor_number' => -1, 'display_label' => 'Basement'])->assertSessionHasNoErrors()->assertRedirect($url);
    $floor = Floor::where('location_id', $location->id)->sole();
    expect($floor->organization_id)->toBe($org->id);
    $this->postJson($url.'/floors', ['floor_number' => -1])->assertUnprocessable()->assertJsonValidationErrors('floor_number');
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('floors.data.0.name', 'Basement')->where('location.floorsCount', 1)->where('floorSchema.mode', 'create'));
    $this->get('/locations/'.$org->id.'?has_floors=1')->assertInertia(fn (Assert $page) => $page->where('locations.total', 1));
    $this->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors('location');
    $this->assertModelExists($floor);
    $this->assertModelExists($location);
});

it('normalizes images into private storage and protects reads and removal', function (): void {
    Storage::fake('local');
    [$user, $org] = locationOwner();
    [$other] = locationOwner();
    $base = '/locations/'.$org->id;
    $image = imagecreatetruecolor(8, 4);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $this->actingAs($user)->post($base, ['values' => [...locationPayload()['values'], 'image' => $data, 'image_header' => $data]])->assertSessionHasNoErrors();
    $location = Location::query()->forOrganization($org)->sole();
    Storage::disk('local')->assertExists($location->image);
    Storage::disk('local')->assertExists($location->image_header);
    $url = $base.'/'.$location->id;
    $imageUrl = route('locations.image', ['organization' => $org->id, 'location' => $location->id, 'field' => 'image', 'v' => substr(hash('sha256', $location->image), 0, 12)], absolute: false);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.locations.0.image', $imageUrl));
    $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->actingAs($other)->get($url.'/media/image')->assertNotFound();
    $this->actingAs($user)->patchJson($url, ['values' => [...locationPayload()['values'], 'image' => 'https://example.test/private']])->assertUnprocessable();
    $path = $location->image;
    $this->patch($url, ['values' => [...locationPayload()['values'], 'image' => null, 'image_header' => 'keep']])->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($path);
    expect($location->fresh()->image)->toBeNull();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('workspace.locations.0.image', null));
    Storage::disk('local')->assertExists($location->image_header);
});

it('supports bearer API locations without browser session scope', function (): void {
    [$user, $org] = locationOwner();
    [, $foreign] = locationOwner();
    $token = $user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/locations';
    $this->withToken($token)->postJson($base, locationPayload()['values'])->assertCreated()->assertJsonPath('data.organization_id', $org->id);
    $location = Location::query()->forOrganization($org)->sole();
    $this->getJson($base)->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('capabilities.canCreate', true)->assertJsonMissingPath('canCreate')->assertJsonMissingPath('locations')->assertJsonMissingPath('formSchemas')->assertJsonMissingPath('filterGroups')->assertJsonMissingPath('data.0.translations');
    $this->getJson($base.'/'.$location->id)->assertOk()->assertJsonPath('data.id', $location->id)->assertJsonMissingPath('sections')->assertJsonMissingPath('formSchemas')->assertJsonMissingPath('floors');
    $this->getJson($base.'/'.$location->id.'/rooms')->assertOk()->assertJsonPath('pagination.total', 0);
    $this->getJson($base.'/'.$location->id.'/equipment')->assertForbidden();
    $this->getJson($base.'?has_floors=false')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('http://api.skrynya.test/api/v1/organizations/'.$foreign->id.'/locations')->assertNotFound();
    $this->patchJson($base.'/'.$location->id, ['name' => 'API location'])->assertOk()->assertJsonPath('data.name', 'API location')->assertJsonPath('data.code', 'MAIN');
    $this->patchJson($base.'/'.$location->id, ['translations' => ['uk' => ['name' => 'Склад', 'description' => 'Опис'], 'en' => ['name' => 'Warehouse']]])->assertOk();
    $this->patchJson($base.'/'.$location->id, ['translations' => ['uk' => ['description' => null]]])->assertOk()
        ->assertJsonPath('data.translations.uk.name', 'Склад')
        ->assertJsonPath('data.translations.uk.description', null)
        ->assertJsonPath('data.translations.en.name', 'Warehouse');
    expect($location->fresh()->getTranslation('description', 'uk', false))->toBeNull();
    $this->deleteJson($base.'/'.$location->id)->assertNoContent();
});

it('builds filter choices from config and hides options without their capabilities', function (): void {
    [$user, $org] = locationOwner(['locations.view', 'floors.view']);
    config(['directory_filters.locations.type.options' => [
        ['value' => 'external', 'label' => 'location.external', 'icon' => 'globe', 'count' => 'external'],
    ]]);
    $this->actingAs($user)->get('/locations/'.$org->id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('filterGroups.0.options', 1)
            ->where('filterGroups.0.options.0.value', 'external')
            ->has('filterGroups.2.options', 1)
            ->where('filterGroups.2.options.0.key', 'has_floors'));
    $this->get('/locations/'.$org->id.'?has_rooms=1')->assertForbidden();
});

it('keeps Scout search scoped and treats wildcard characters literally', function () {
    [$user, $organization] = locationOwner();
    [, $foreign] = locationOwner();
    $own = (new Location(locationPayload('Local', 'LOCAL')['values']))->forceFill(['organization_id' => $organization->id]);
    $own->setTranslation('name', 'uk', 'Склад 100%');
    $own->save();
    (new Location(locationPayload('Склад 100X', 'OTHER')['values']))->forceFill(['organization_id' => $organization->id])->save();
    (new Location(locationPayload('Склад 100%', 'FOREIGN')['values']))->forceFill(['organization_id' => $foreign->id])->save();

    $base = '/locations/'.$organization->id;
    $this->actingAs($user)->get($base.'?'.http_build_query(['search' => '100%', 'sort' => 'name-asc', 'status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page->where('locations.total', 1)->where('locations.data.0.id', $own->id));
    $this->get($base.'?'.http_build_query(['search' => '100%', 'status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page->where('locations.total', 0));
});
