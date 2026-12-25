<?php

use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Equipment;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

function floorOwner(array $permissions = ['locations.view', 'floors.view', 'floors.create', 'floors.edit', 'floors.delete', 'rooms.view', 'equipments.view', 'containers.view']): array
{
    foreach ($permissions as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $organization = app(OrganizationWriter::class)->create($user, ['name' => 'Warehouse']);
    $organization->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $permissions)->pluck('id'));
    $location = Location::query()->forceCreate(['organization_id' => $organization->id, 'name' => 'Main', 'code' => 'MAIN', 'type' => 'internal', 'icon' => 'map-pin']);

    return [$user, $organization, $location];
}

it('allows CRUD, scoped location filters and avatar metadata for floors', function () {
    [$user, $org, $location] = floorOwner();
    $second = Location::query()->forceCreate(['organization_id' => $org->id, 'name' => 'Second', 'code' => 'SECOND', 'type' => 'internal', 'icon' => 'building']);
    $base = '/floors/'.$org->id;
    $payload = ['location_id' => $location->id, 'floor_number' => -1, 'display_label' => 'Basement'];
    $this->actingAs($user)->post($base, $payload)->assertSessionHasNoErrors();
    $floor = Floor::where('location_id', $location->id)->sole();
    $this->post($base, [...$payload, 'location_id' => $second->id])->assertSessionHasNoErrors();
    $this->postJson($base, $payload)->assertUnprocessable()->assertJsonValidationErrors('floor_number');
    $this->get('/floors')->assertInertia(fn (Assert $page) => $page->component('floors/Index')
        ->where('floors.total', 2)->where('filterGroups.0.key', 'location_id')
        ->has('filterGroups.0.options', 3)->where('filterGroups.0.options.0.count', 2)
        ->where('formSchemas.create.fields.0.key', 'location_id')
        ->where('formSchemas.create.fields.0.group', 'general')
        ->where('formSchemas.create.fields.3.group', 'appearance')
        ->where('formSchemas.edit.fields.4.group', 'appearance')
        ->where('formSchemas.create.fields.0.props.optionAvatars.0.icon', 'map-pin'));
    $this->get($base.'?location_id='.$second->id)->assertInertia(fn (Assert $page) => $page->where('floors.total', 1)->where('floors.data.0.locationId', $second->id));
    $this->post(route('location.select'), ['organization_id' => $org->id, 'location_id' => $location->id])->assertRedirect();
    $this->get('/floors')->assertInertia(fn (Assert $page) => $page->where('floors.total', 1)
        ->where('floors.data.0.id', $floor->id)->where('filterGroups.0.key', 'structure')->has('filterGroups', 1));
    $this->get($base.'?location_id='.$second->id)->assertInertia(fn (Assert $page) => $page->where('floors.data.0.id', $floor->id));
    $this->post(route('location.select'), ['organization_id' => $org->id, 'location_id' => null])->assertRedirect();
    $this->get($base.'/'.$floor->id)->assertInertia(fn (Assert $page) => $page->component('floors/Show')->where('floor.name', 'Basement')->where('sections.rooms.total', 0));
    $origin = route('floors.organization', ['organization' => $org->id, 'location_id' => $location->id, 'sort' => 'newest', 'page' => 2]);
    $this->withHeader('Referer', $origin)->patch($base.'/'.$floor->id, [...$payload, 'location_id' => $second->id, 'floor_number' => 2])->assertSessionHasNoErrors()->assertRedirect($origin);
    $this->withoutHeader('Referer');
    expect($floor->fresh()->location_id)->toBe($second->id);
    $this->delete($base.'/'.$floor->id)->assertRedirect($base);
    $this->assertModelMissing($floor);
});

it('protects nonempty floors and rejects cross-organization access, writes and forbidden filters', function () {
    [$owner, $org, $location] = floorOwner();
    [$other, $outside, $foreign] = floorOwner(['locations.view', 'floors.view']);
    $floor = Floor::query()->forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::query()->forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => 1, 'url' => 'room-one', 'friendly_name' => 'Office', 'icon' => 'house']);
    $second = Location::query()->forceCreate(['organization_id' => $org->id, 'name' => 'Second', 'code' => 'SECOND', 'type' => 'internal', 'icon' => 'map-pin']);
    $base = '/floors/'.$org->id;
    $this->actingAs($owner)->get($base.'/'.$floor->id)->assertInertia(fn (Assert $page) => $page->where('sections.rooms.total', 1)->where('sections.rooms.data.0.name', 'Office')->where('sections.rooms.data.0.isActive', true));
    $this->deleteJson($base.'/'.$floor->id)->assertUnprocessable()->assertJsonValidationErrors('floor');
    $this->patchJson($base.'/'.$floor->id, ['location_id' => $second->id, 'floor_number' => 1])->assertUnprocessable()->assertJsonValidationErrors('location_id');
    $this->postJson($base, ['location_id' => $foreign->id, 'floor_number' => 1])->assertNotFound();
    $this->get($base.'?location_id='.$foreign->id)->assertNotFound();
    $this->actingAs($other)->get($base.'/'.$floor->id)->assertNotFound();
    $this->get('/floors/'.$outside->id.'?has_rooms=1')->assertForbidden();
    $this->postJson('/floors/'.$outside->id, ['location_id' => $foreign->id, 'floor_number' => 1])->assertForbidden();
    $this->assertModelExists($room);
    $this->assertModelExists($floor);
});

it('stores floor images privately and exposes them through the bearer API', function () {
    Storage::fake('local');
    [$owner, $org, $location] = floorOwner();
    [$other] = floorOwner(['locations.view', 'floors.view']);
    $image = imagecreatetruecolor(8, 4);
    ob_start();
    imagepng($image);
    $data = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/floors';
    $token = $owner->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken;
    $payload = ['location_id' => $location->id, 'floor_number' => 2, 'image' => $data, 'image_header' => $data];
    $this->withToken($token)->postJson($base, $payload)->assertCreated()->assertJsonPath('data.floor_number', 2);
    $floor = Floor::query()->where('location_id', $location->id)->sole();
    Storage::disk('local')->assertExists($floor->image);
    Storage::disk('local')->assertExists($floor->image_header);
    $this->getJson($base)->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('capabilities.canCreate', true)->assertJsonMissingPath('canCreate')->assertJsonMissingPath('floors');
    $this->getJson($base.'/'.$floor->id)->assertOk()->assertJsonPath('data.id', $floor->id)->assertJsonMissingPath('sections')->assertJsonMissingPath('locationOptions')->assertJsonPath('capabilities.canViewRooms', true);
    $this->getJson($base.'/'.$floor->id.'/rooms')->assertOk()->assertJsonPath('pagination.total', 0);
    $this->get($base.'/'.$floor->id.'/media/image')->assertOk()->assertHeader('Content-Type', 'image/webp');
    $path = $floor->image;
    $this->patchJson($base.'/'.$floor->id, ['image' => null])->assertOk()->assertJsonPath('data.image', null)->assertJsonPath('data.floor_number', 2);
    Storage::disk('local')->assertMissing($path);
    $this->deleteJson($base.'/'.$floor->id)->assertNoContent();
    Storage::disk('local')->assertMissing($floor->image_header);
    $this->app['auth']->forgetGuards();
    $this->withToken($other->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken)->getJson($base)->assertNotFound();
});

it('translates floor display labels in both creation flows and searches localized names', function () {
    [$user, $org, $location] = floorOwner();
    $user->setExtraKey('locale', 'uk')->save();
    $base = '/floors/'.$org->id;
    $payload = ['location_id' => $location->id, 'floor_number' => 4, 'display_label' => 'Fourth level', 'translations' => ['uk' => ['display_label' => 'Четвертий рівень'], 'en' => ['display_label' => 'Level four']]];
    $this->actingAs($user)->post($base, $payload)->assertSessionHasNoErrors();
    $floor = Floor::where('location_id', $location->id)->sole();
    expect($floor->getTranslation('display_label', 'uk'))->toBe('Четвертий рівень');

    $this->get($base.'/'.$floor->id)->assertInertia(fn (Assert $page) => $page
        ->where('floor.name', 'Четвертий рівень')
        ->where('floor.edit.display_label', 'Fourth level')
        ->where('floor.editTranslations.uk.display_label', 'Четвертий рівень')
        ->has('translationFields', 2)
        ->where('formSchemas.edit.fields.2.translatable', true));
    $this->get($base.'?search='.urlencode('Четвертий'))->assertInertia(fn (Assert $page) => $page->where('floors.total', 1));

    $locationUrl = '/locations/'.$org->id.'/'.$location->id;
    $this->get($locationUrl)->assertInertia(fn (Assert $page) => $page->where('floors.data.0.name', 'Четвертий рівень')->has('floorTranslationFields', 2));
    $this->post($locationUrl.'/floors', ['floor_number' => 5, 'translations' => ['uk' => ['display_label' => 'П’ятий']]])->assertSessionHasNoErrors();
    expect(Floor::where('location_id', $location->id)->where('floor_number', 5)->sole()->getTranslation('display_label', 'uk'))->toBe('П’ятий');
    $this->patchJson($base.'/'.$floor->id, [...$payload, 'translations' => ['uk' => ['display_label' => null]]])->assertRedirect();
    expect($floor->fresh()->getTranslation('display_label', 'uk', useFallback: false))->toBeNull();
    $this->get($base.'/'.$floor->id)->assertInertia(fn (Assert $page) => $page->where('floor.name', 'Level four'));
    $this->patchJson($base.'/'.$floor->id, [...$payload, 'translations' => ['fr' => ['display_label' => 'wrong locale']]])->assertUnprocessable()->assertJsonValidationErrors('translations');
});

it('loads only the active web section with configured navigation, counts and permission boundaries', function () {
    [$user, $org, $location] = floorOwner();
    $floor = Floor::query()->forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    for ($i = 1; $i <= 13; $i++) {
        Room::query()->forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'room_number' => $i, 'url' => 'section-room-'.$i, 'friendly_name' => 'Room '.$i, 'icon' => 'house']);
    }
    $equipment = Equipment::query()->forceCreate(['organization_id' => $org->id, 'parent_type' => 'floor', 'parent_id' => $floor->id, 'code' => 'E1', 'type' => 'cabinet', 'friendly_name' => 'Floor cabinet', 'icon' => 'archive']);
    $locationEquipment = Equipment::query()->forceCreate(['organization_id' => $org->id, 'parent_type' => 'location', 'parent_id' => $location->id, 'code' => 'E2', 'type' => 'cabinet', 'friendly_name' => 'Location cabinet', 'icon' => 'archive']);
    $floorUrl = '/floors/'.$org->id.'/'.$floor->id;
    $locationUrl = '/locations/'.$org->id.'/'.$location->id;

    $this->actingAs($user)->get($floorUrl)->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'rooms')
        ->where('sectionNavigation.0.count', 13)->where('sectionNavigation.1.count', 1)
        ->where('sections.rooms.total', 13)->missing('sections.equipments')
        ->where('sections.rooms.next_page_url', fn ($url) => is_string($url) && str_contains($url, 'section=rooms')));
    $this->get($floorUrl.'?section=rooms&rooms_page=2')->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'rooms')->has('sections.rooms.data', 1));
    $this->get($floorUrl.'?section=equipments')->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'equipments')->where('sections.equipments.data.0.id', $equipment->id)->missing('sections.rooms'));
    $this->get($locationUrl)->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'floors')->has('sectionNavigation', 4)
        ->where('sectionNavigation.0.action.key', 'add-floor')
        ->where('sectionNavigation.1.count', 13)->where('sectionNavigation.2.count', 1)
        ->where('sections.floors.data.0.href', route('floors.show', [$org->id, $floor->id], absolute: false))
        ->where('sections.floors.data.0.stats.0.key', 'rooms')->where('sections.floors.data.0.stats.0.count', 13)
        ->where('sections.floors.data.0.stats.1.key', 'equipments')->where('sections.floors.data.0.stats.1.count', 1));
    $this->get($locationUrl.'?section=equipments')->assertInertia(fn (Assert $page) => $page
        ->where('sections.equipments.data.0.id', $locationEquipment->id)->missing('sections.floors'));
    $this->get($locationUrl.'?section=rooms')->assertInertia(fn (Assert $page) => $page->where('sections.rooms.total', 13));
    $this->get($floorUrl.'?section=unknown')->assertNotFound();

    $configured = config('entity_sections.floors');
    config(['entity_sections.floors' => ['equipments' => [...$configured['equipments'], 'icon' => 'warehouse'], 'rooms' => $configured['rooms']]]);
    $this->get($floorUrl)->assertInertia(fn (Assert $page) => $page
        ->where('activeSection', 'equipments')->where('sectionNavigation.0.icon', 'warehouse')->has('sectionNavigation', 2));
    config(['entity_sections.floors' => $configured]);

    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['locations.view', 'floors.view'])->pluck('id'));
    $this->get($floorUrl)->assertInertia(fn (Assert $page) => $page->where('activeSection', null)->has('sectionNavigation', 0));
    $this->get($floorUrl.'?section=rooms')->assertForbidden();
    $this->get($locationUrl)->assertInertia(fn (Assert $page) => $page->has('sectionNavigation', 1)->where('sectionNavigation.0.action', null));
    $this->get($locationUrl.'?section=equipments')->assertForbidden();
});
