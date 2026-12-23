<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\Organization;

beforeEach(function (): void {
    config(['onboarding.enabled' => true]);
});

it('redirects first access and blocks ordinary registration until setup succeeds', function (): void {
    $this->get('/')->assertRedirect('/onboarding');
    $this->get('/login')->assertRedirect('/onboarding');
    $this->get('/register')->assertRedirect('/onboarding');
    $this->postJson('/register', ['name' => 'Unauthorized'])->assertConflict()->assertJsonPath('code', 'onboarding_required');
    expect(User::count())->toBe(0);

    $this->get('/onboarding')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('onboarding/Index')
        ->has('setup.revision')
        ->has('setup.validateUrls.account')
        ->has('setup.validateUrls.organization')
        ->has('setup.validateUrls.localization'));
});

it('completes actual installation atomically with the owner and selected reference data', function (): void {
    $this->withSession(['fixture' => 'initial-installation']);
    $status = $this->getJson('/onboarding/status')->assertOk();
    $sessionCookie = config('session.cookie');
    $this->withCredentials()->withCookie($sessionCookie, $status->getCookie($sessionCookie)->getValue());

    $revision = $status->json('revision');
    $logo = ImageManager::usingDriver(Driver::class)
        ->createImage(4, 4)
        ->encode(new PngEncoder)
        ->toDataUri()
        ->toString();
    $payload = [
        'account' => ['name' => 'Test Administrator', 'email' => 'admin@example.test', 'password' => 'synthetic-test-password', 'password_confirmation' => 'synthetic-test-password'],
        'organization' => ['name' => 'Test Organization', 'locale' => 'uk', 'icon' => 'warehouse', 'logo' => $logo],
        'localization' => ['presets' => ['countries' => ['UA'], 'currencies' => ['EUR']]],
    ];
    $this->postJson('/onboarding/steps/account/validate', ['data' => $payload['account']])->assertOk();
    $preview = $this->postJson('/onboarding/preview', ['revision' => $revision, 'steps' => $payload])->assertOk()->assertDontSee('synthetic-test-password')->assertJsonPath('summary.organization.has_logo', true)->assertDontSee($logo);
    expect(User::count())->toBe(0)->and(Organization::count())->toBe(0)->and(Country::count())->toBe(0);
    $request = ['revision' => $revision, 'steps' => $payload, 'proof' => $preview->json('proof')];
    $this->postJson('/onboarding/complete', $request)->assertOk()->assertJsonPath('status', 'completed')->assertDontSee('synthetic-test-password');

    $user = User::firstOrFail();
    $organization = Organization::firstOrFail();
    expect($organization->getExtraKey('icon'))->toBe('warehouse')
        ->and($organization->getExtraKey('logo'))->toStartWith('data:image/png;base64,');
    $stored = base64_decode(explode(',', $organization->getExtraKey('logo'), 2)[1], true);
    expect(getimagesizefromstring($stored)[0])->toBe(4);
    $decoded = imagecreatefromstring($stored);
    expect(imagecolorsforindex($decoded, imagecolorat($decoded, 0, 0))['alpha'])->toBe(127);
    expect(Hash::check('synthetic-test-password', $user->password))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->getExtraKey('locale'))->toBe('uk')
        ->and($user->organizations()->whereKey($organization->id)->exists())->toBeTrue()
        ->and(Country::whereCode('UA')->exists())->toBeTrue()
        ->and(Currency::orderBy('code')->pluck('code')->all())->toBe(['EUR', 'UAH']);
    $this->assertDatabaseHas('model_has_roles', ['model_id' => $user->id, 'model_type' => $user->getMorphClass()]);
    $this->assertDatabaseHas('organization_role_user', ['organization_id' => $organization->id, 'user_id' => $user->id]);
    $this->getJson('/onboarding/status')->assertOk()->assertJsonPath('status', 'completed');
    $this->get('/onboarding')->assertRedirect('/login');
    $this->get('/login')->assertOk();
    $this->get('/')->assertRedirect('/login');
    $this->postJson('/onboarding/complete', $request)->assertConflict();
    expect(User::count())->toBe(1)->and(Organization::count())->toBe(1);
});

it('does not allow first-run setup to claim an installation that already has an account', function (): void {
    User::factory()->create();
    $this->getJson('/onboarding/status')->assertOk()->assertJsonPath('status', 'unavailable');
    $this->get('/onboarding')->assertRedirect('/login');
    $this->get('/login')->assertOk();
});

it('rejects untrusted organization icon and logo input without creating records', function (): void {
    $this->postJson('/onboarding/steps/organization/validate', [
        'data' => [
            'name' => 'Invalid branding',
            'locale' => 'en',
            'icon' => '<script>alert(1)</script>',
            'logo' => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg"/>'),
        ],
    ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    expect(Organization::count())->toBe(0);
});

it('rejects a mismatched raster MIME type and overlarge dimensions', function (): void {
    $encoded = ImageManager::usingDriver(Driver::class)
        ->createImage(513, 1)
        ->encode(new PngEncoder)
        ->toBase64();
    foreach (['data:image/png;base64,', 'data:image/jpeg;base64,'] as $prefix) {
        $this->postJson('/onboarding/steps/organization/validate', [
            'data' => ['name' => 'Invalid logo', 'locale' => 'en', 'logo' => $prefix.$encoded],
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    }
});
