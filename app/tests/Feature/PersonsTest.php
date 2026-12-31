<?php

use App\Models\General\Person;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function personsOwner(array $grants = ['persons.view', 'persons.create', 'persons.edit', 'vehicles.view', 'items.view']): array
{
    foreach ($grants as $grant) {
        OrganizationPermission::firstOrCreate(['name' => $grant, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'People tests']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $grants)->pluck('id'));

    return [$user, $org];
}

it('opens, creates, searches and edits people with optional middle name, localized names and scoped vehicle links', function () {
    [$user, $org] = personsOwner();
    $user->setExtraKey('locale', 'uk')->save();
    [$outside, $foreign] = personsOwner();
    Person::forceCreate(['organization_id' => $foreign->id, 'first_name' => 'Same', 'last_name' => 'Name']);
    $base = '/persons/'.$org->id;
    $this->actingAs($user)->post($base, ['first_name' => 'Same', 'last_name' => 'Name', 'translations' => ['uk' => ['first_name' => 'Ім’я']]])->assertSessionHasNoErrors();
    $p = Person::forOrganization($org)->sole();
    $this->get($base.'?search=Same')->assertInertia(fn (Assert $page) => $page->component('persons/Index')->where('records.total', 1)
        ->where('sorts', ['name-asc', 'name-desc', 'newest', 'oldest'])->where('records.data.0.name', 'Ім’я Name')->where('formSchemas.edit.fields.0.key', 'first_name'));
    $vehicle = Vehicle::forceCreate(['organization_id' => $org->id, 'name' => 'Test car', 'icon' => 'car', 'owner_person_id' => $p->id]);
    $this->get($base.'?has_vehicles=1')->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->get($base.'/'.$p->id.'?section=owned_vehicles')->assertInertia(fn (Assert $page) => $page->component('persons/Show')
        ->where('activeSection', 'owned_vehicles')->where('sections.owned_vehicles.data.0.href', '/vehicles/'.$org->id.'/'.$vehicle->id));
    $this->patch($base.'/'.$p->id, ['middle_name' => 'Middle'])->assertSessionHasNoErrors();
    expect($p->refresh()->full_name)->toBe('Same Middle Name');
    $this->get($base.'?search=Same%20Middle%20Name')->assertInertia(fn (Assert $page) => $page->where('records.total', 1));
    $this->postJson($base, ['last_name' => 'Missing'])->assertUnprocessable()->assertJsonValidationErrors('first_name');
    $this->patchJson($base.'/'.$p->id, ['last_name' => null])->assertUnprocessable()->assertJsonValidationErrors('last_name');
    $this->get($base.'/'.$p->id.'?section=owned_serials')->assertForbidden();
    $this->patchJson($base.'/'.$p->id, ['organization_id' => $foreign->id])->assertConflict();
    $this->actingAs($outside)->get($base.'/'.$p->id)->assertNotFound();
});

it('respects view-only people access, hiding writes and all unavailable relations and filters', function () {
    [$user, $org] = personsOwner(['persons.view']);
    $p = Person::forceCreate(['organization_id' => $org->id, 'first_name' => 'A', 'last_name' => 'B']);
    $base = '/persons/'.$org->id;
    $this->actingAs($user)->get($base.'/'.$p->id)->assertInertia(fn (Assert $page) => $page->where('formSchemas.create', null)
        ->where('formSchemas.edit', null)->missing('record.edit')->where('sectionNavigation', []));
    $this->postJson($base, ['first_name' => 'A', 'last_name' => 'B'])->assertForbidden();
    $this->patchJson($base.'/'.$p->id, ['first_name' => 'C'])->assertForbidden();
    $this->get($base.'?has_items=1')->assertForbidden();
    $this->get($base.'/'.$p->id.'?section=owned_vehicles')->assertForbidden();
});

it('returns compact mobile people records, merges partial writes, and protects photos and related pages', function () {
    Storage::fake('local');
    [$user, $org] = personsOwner();
    [$other, $foreign] = personsOwner();
    $foreignPerson = Person::forceCreate(['organization_id' => $foreign->id, 'first_name' => 'Else', 'last_name' => 'Where']);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/persons';
    $contract = '/organizations/{organization}/persons';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $bitmap = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($bitmap);
    $image = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    ApiContractShape::assert($this->postJson($base, ['first_name' => 'A', 'last_name' => 'B', 'image' => $image])->assertCreated(), $contract, 'post');
    $p = Person::forOrganization($org)->sole();
    $list = $this->getJson($base.'?per_page=1')->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonMissingPath('data.0.first_name');
    ApiContractShape::assert($list, $contract);
    ApiContractShape::assert($this->getJson($base.'/'.$p->id)->assertOk(), $contract.'/{person}');
    $this->get($base.'/'.$p->id.'/media/image')->assertOk()->assertHeader('Content-Type', 'image/webp');
    ApiContractShape::assert($this->patchJson($base.'/'.$p->id, ['middle_name' => 'C'])->assertOk()->assertJsonPath('data.name', 'A C B'), $contract.'/{person}', 'patch');
    $this->getJson($base.'/'.$p->id.'/related/owned_serials')->assertForbidden();
    ApiContractShape::assert($this->getJson($base.'/'.$p->id.'/related/owned_vehicles')->assertOk(), $contract.'/{person}/related/{section}');
    $this->patchJson($base.'/'.$p->id, ['image' => null])->assertOk()->assertJsonPath('data.image', null);
    $this->get($base.'/'.$p->id.'/media/image')->assertNotFound();
    $this->getJson($base.'/'.$foreignPerson->id)->assertNotFound();
    $this->patchJson($base.'/'.$foreignPerson->id, ['last_name' => 'Changed'])->assertNotFound();
    $this->getJson($base.'/'.$foreignPerson->id.'/media/image')->assertNotFound();
});
