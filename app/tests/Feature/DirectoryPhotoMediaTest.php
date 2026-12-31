<?php

use App\Models\General\Person;
use App\Models\Storage\Vehicle;
use App\Models\User;
use App\Services\Inventory\InventoryMedia;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Persons\PersonWriter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Shortflake\Shortflake;

function encryptedDirectoryPhoto($entity, string $kind, string $jpeg, ?int $payloadId = null): void
{
    DB::table('directory_photos')->insert([
        'id' => app(Shortflake::class)->next(), 'organization_id' => $entity->organization_id,
        'person_id' => $kind === 'person' ? $entity->id : null,
        'vehicle_id' => $kind === 'vehicle' ? $entity->id : null,
        'revision' => (string) Str::uuid(),
        'ciphertext' => Crypt::encryptString("skrynya-directory-photo-v1\0".$kind."\0".($payloadId ?? $entity->id)."\0".$jpeg),
        'width' => 2, 'height' => 2, 'raster_bytes' => strlen($jpeg),
    ]);
}

it('serves legacy encrypted directory photos only to authorized viewers and rejects swapped encrypted identities', function () {
    foreach (['persons.view', 'persons.edit', 'vehicles.view'] as $permission) {
        OrganizationPermission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Photos']);
    $person = Person::forceCreate(['organization_id' => $org->id, 'first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $vehicle = Vehicle::forceCreate(['organization_id' => $org->id, 'name' => 'Sedan', 'icon' => 'car', 'owner_person_id' => $person->id]);
    $raster = imagecreatetruecolor(2, 2);
    ob_start();
    imagejpeg($raster);
    $jpeg = ob_get_clean();
    encryptedDirectoryPhoto($person, 'person', $jpeg);
    encryptedDirectoryPhoto($vehicle, 'vehicle', $jpeg, $person->id);
    $personUrl = app(InventoryMedia::class)->url($person, 'image');
    $vehicleUrl = app(InventoryMedia::class)->url($vehicle, 'image');
    expect($personUrl)->not->toBeNull()->and($vehicleUrl)->not->toBeNull();
    $this->get($personUrl)->assertRedirect(route('login'));
    $this->actingAs($user)->get($personUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent($jpeg);
    $this->get($vehicleUrl)->assertNotFound();
    $this->get('/vehicles/'.$org->id)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('filterGroups', fn ($groups) => collect(collect($groups)->firstWhere('key', 'owner_person_id')['options'])->firstWhere('value', $person->id)['image'] === $personUrl));

    $this->actingAs(User::factory()->create())->get($personUrl)->assertNotFound();
    $this->actingAs($user);
    // A partial metadata update does not remove the photo.
    app(PersonWriter::class)->save($org, ['first_name' => 'Augusta'], $person->id);
    expect(app(InventoryMedia::class)->url($person->fresh(), 'image'))->toBe($personUrl);
    // An explicit clear retires the encrypted slot without dropping its revision history.
    app(PersonWriter::class)->save($org, ['image' => null], $person->id);
    expect(app(InventoryMedia::class)->url($person->fresh(), 'image'))->toBeNull();
    $this->get($personUrl)->assertNotFound();
    $slot = DB::table('directory_photos')->where('person_id', $person->id)->sole();
    expect($slot->ciphertext)->toBeNull()->and($slot->raster_bytes)->toBeNull();
});
