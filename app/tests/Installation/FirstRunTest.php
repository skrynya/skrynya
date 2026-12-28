<?php

use App\Models\General\Icon;
use App\Models\General\IconCategory;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Items\Tag;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\EquipmentType;
use App\Models\Storage\Shelf;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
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
        ->where('copy.uk.organization_qr_logo', __('onboarding_preview.organization_qr_logo', [], 'uk'))
        ->where('copy.en.organization_qr_logo', __('onboarding_preview.organization_qr_logo', [], 'en'))
        ->missing('setup.validateUrls.localization')
        ->has('setup.validateUrls.catalog')
        ->has('setup.validateUrls.storage_catalog')
        ->has('setup.validateUrls.item_catalog')
        ->where('steps', ['account', 'catalog', 'organization', 'storage_catalog', 'item_catalog']));
});

it('completes actual installation atomically with the owner and selected reference data', function (): void {
    $this->withSession(['fixture' => 'initial-installation']);
    $status = $this->getJson('/onboarding/status')->assertOk();
    $sessionCookie = config('session.cookie');
    $originalSession = $status->getCookie($sessionCookie)->getValue();
    $this->withCredentials()->withCookie($sessionCookie, $originalSession);

    $revision = $status->json('revision');
    $logo = ImageManager::usingDriver(Driver::class)
        ->createImage(4, 4)
        ->encode(new PngEncoder)
        ->toDataUri()
        ->toString();
    $qrLogo = ImageManager::usingDriver(Driver::class)
        ->createImage(8, 4)
        ->fill('#123456')
        ->encode(new PngEncoder)
        ->toDataUri()
        ->toString();
    $payload = [
        'account' => ['name' => 'Test Administrator', 'email' => 'admin@example.test', 'password' => 'synthetic-test-password', 'password_confirmation' => 'synthetic-test-password'],
        'organization' => ['name' => 'Test Organization', 'locale' => 'uk', 'icon' => 'warehouse', 'logo' => $logo, 'qr_logo' => $qrLogo],
        'catalog' => [
            'reference' => ['countries' => ['UA'], 'currencies' => ['EUR']],
            'presets' => ['unit_types' => ['weight', 'quantity'], 'units' => ['kg', 'pcs'], 'icons' => ['warehouse', 'microchip']],
        ],
        'storage_catalog' => ['presets' => ['container_types' => ['box'], 'equipment_types' => ['cabinet', 'rack'], 'print_templates' => ['Комплект для контейнера (1 велика + 4 QR)']]],
        'item_catalog' => ['presets' => ['brands' => ['Bosch'], 'categories' => ['Power Tools', 'Tools'], 'item_types' => ['common', 'serialized', 'digital'], 'tags' => ['Electronics', 'Warranty'], 'custom_attributes' => ['voltage', 'battery_type', 'serial_number']]],
    ];
    $this->postJson('/onboarding/steps/account/validate', ['data' => $payload['account']])->assertOk();
    foreach (['catalog', 'organization', 'storage_catalog', 'item_catalog'] as $step) {
        $this->postJson('/onboarding/steps/'.$step.'/validate', ['data' => $payload[$step]])->assertOk();
    }
    $preview = $this->postJson('/onboarding/preview', ['revision' => $revision, 'steps' => $payload])->assertOk()->assertDontSee('synthetic-test-password')->assertJsonPath('summary.organization.has_logo', true)->assertJsonPath('summary.organization.has_qr_logo', true)->assertDontSee($logo)->assertDontSee($qrLogo)->assertJsonPath('summary.catalog.countries', 1)->assertJsonPath('summary.catalog.currencies', 2);
    expect(User::count())->toBe(0)->and(Organization::count())->toBe(0)->and(Country::count())->toBe(0)->and(Icon::count())->toBe(0);
    $request = ['revision' => $revision, 'steps' => $payload, 'proof' => $preview->json('proof')];
    $this->assertGuest();
    $this->postJson('/onboarding/complete', [...$request, 'proof' => str_repeat('0', 64)])->assertConflict();
    $this->assertGuest();
    expect(User::count())->toBe(0);

    $completed = $this->postJson('/onboarding/complete', $request)->assertOk()->assertJsonPath('status', 'completed')->assertDontSee('synthetic-test-password');

    $user = User::firstOrFail();
    $this->assertAuthenticatedAs($user, 'web');
    $authenticatedSession = $completed->getCookie($sessionCookie)->getValue();
    expect($authenticatedSession)->not->toBe($originalSession);

    // Simulate a new browser request carrying only the new session cookie.
    Auth::forgetGuards();
    session()->flush();
    $this->withCookie($sessionCookie, $authenticatedSession);
    $this->get('/dashboard')->assertOk();
    $this->assertAuthenticatedAs($user, 'web');
    $organization = Organization::firstOrFail();
    expect($organization->getExtraKey('icon'))->toBe('warehouse')
        ->and($organization->getExtraKey('logo'))->toStartWith('data:image/png;base64,')
        ->and($organization->getExtraKey('qr_logo'))->toStartWith('data:image/png;base64,')
        ->and($organization->getExtraKey('qr_logo'))->not->toBe($organization->getExtraKey('logo'));
    $qrStored = base64_decode(explode(',', $organization->getExtraKey('qr_logo'), 2)[1], true);
    expect(getimagesizefromstring($qrStored)[0])->toBe(8)
        ->and(getimagesizefromstring($qrStored)[1])->toBe(4);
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
    expect(UnitOfMeasurementType::count())->toBe(2)
        ->and(UnitOfMeasurement::count())->toBe(2)
        ->and(UnitOfMeasurement::where('short_name', 'kg')->firstOrFail()->unitType->code)->toBe('weight')
        ->and(UnitOfMeasurement::where('short_name', 'pcs')->firstOrFail()->unitType->code)->toBe('quantity');
    expect(Icon::orderBy('name')->pluck('name')->all())->toBe(['microchip', 'warehouse'])
        ->and(Icon::firstOrFail()->id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991)
        ->and(IconCategory::count())->toBe(0);
    $brand = Brand::firstOrFail();
    $category = Category::where('name', 'Power Tools')->firstOrFail();
    expect(Brand::count())->toBe(1)->and(Category::count())->toBe(2)
        ->and($brand->organization_id)->toBe($organization->id)
        ->and($brand->color)->toBe('#e11d48')
        ->and($category->organization_id)->toBe($organization->id)
        ->and($category->parent->name)->toBe('Tools')
        ->and($category->parent->organization_id)->toBe($organization->id)
        ->and($category->getTranslation('name', 'uk'))->toBe('Електроінструмент')
        ->and($category->image)->toBeNull();
    app()->setLocale('uk');
    $containerType = ContainerType::firstOrFail();
    expect(ContainerType::count())->toBe(1)
        ->and($containerType->organization_id)->toBe($organization->id)
        ->and($containerType->code)->toBe('box')
        ->and($containerType->toArray()['translated_name'])->toBe('Коробка')
        ->and($containerType->toArray()['badge_class'])->toBeString()->not->toBeEmpty()
        ->and($containerType->toArray()['is_active'])->toBeTrue()
        ->and(Container::count())->toBe(0);
    $equipmentType = EquipmentType::where('code', 'cabinet')->firstOrFail();
    expect(EquipmentType::orderBy('code')->pluck('code')->all())->toBe(['cabinet', 'rack'])
        ->and($equipmentType->organization_id)->toBe($organization->id)
        ->and($equipmentType->toArray()['translated_name'])->toBe('Шафа')
        ->and($equipmentType->badge_class)->toBeString()->not->toBeEmpty()
        ->and($equipmentType->is_active)->toBeTrue()
        ->and(Equipment::count())->toBe(0)
        ->and(EquipmentSection::count())->toBe(0);
    $serialized = ItemType::where('code', 'serialized')->firstOrFail();
    $digital = ItemType::where('code', 'digital')->firstOrFail();
    $voltage = CustomAttribute::where('code', 'voltage')->firstOrFail();
    $battery = CustomAttribute::where('code', 'battery_type')->firstOrFail();
    expect(ItemType::count())->toBe(3)->and(CustomAttribute::count())->toBe(3)
        ->and($serialized->organization_id)->toBe($organization->id)
        ->and($serialized->requires_serial_number)->toBeTrue()
        ->and($digital->is_physical)->toBeFalse()
        ->and($digital->can_attach_to_storage_locations)->toBeFalse()
        ->and($serialized->customAttributes()->orderBy('code')->pluck('code')->all())->toBe(['battery_type', 'serial_number', 'voltage'])
        ->and($voltage->applicableItemTypes()->orderBy('code')->pluck('code')->all())->toBe(['common', 'serialized'])
        ->and($voltage->categories()->pluck('name')->all())->toBe(['Power Tools'])
        ->and($voltage->tags()->pluck('name')->all())->toBe(['Electronics'])
        ->and(Tag::count())->toBe(2)
        ->and(Tag::where('name', 'Electronics')->firstOrFail()->organization_id)->toBe($organization->id)
        ->and($battery->translated_options)->not->toBeEmpty()
        ->and($battery->organization_id)->toBe($organization->id)
        ->and(Item::count())->toBe(0)->and(SerialNumber::count())->toBe(0)->and(Shelf::count())->toBe(0);
    $this->assertDatabaseHas('item_type_custom_attribute', ['organization_id' => $organization->id, 'item_type_id' => $serialized->id, 'custom_attribute_id' => $voltage->id]);
    $template = PrintTemplate::firstOrFail();
    expect(PrintTemplate::count())->toBe(1)
        ->and($template->organization_id)->toBe($organization->id)
        ->and($template->is_default)->toBeTrue()
        ->and($template->is_system)->toBeTrue()
        ->and($template->appliesTo('container'))->toBeTrue()
        ->and($template->items_config[1]['copies'])->toBe(4)
        ->and($template->getTranslation('name', 'en'))->toBe('Container set (1 large + 4 QR)');
    $weight = UnitOfMeasurementType::where('code', 'weight')->firstOrFail()->toArray();
    $kilogram = UnitOfMeasurement::where('short_name', 'kg')->firstOrFail()->toArray();
    expect($weight['translated_name'])->toBe('Вага')
        ->and($weight['translated_description'])->toBeString()->not->toBeEmpty()
        ->and($weight['badge_class'])->toBeString()->not->toBeEmpty()
        ->and($weight['is_active'])->toBeTrue()
        ->and($kilogram['translated_short_name'])->toBe('кг')
        ->and($kilogram['translated_name'])->toBeString()->not->toBeEmpty();
    expect($user->hasGlobalPermission('users.view'))->toBeTrue()
        ->and($user->hasOrganizationPermission($organization, 'items.view'))->toBeTrue()
        ->and($user->hasGlobalPermission('items.view'))->toBeFalse()
        ->and($user->hasOrganizationPermission($organization, 'users.view'))->toBeFalse()
        ->and(Role::where('name', 'administrator')->sole()->permissions()->count())->toBe(Permission::where('guard_name', 'web')->count());
    $this->assertDatabaseHas('model_has_roles', ['model_id' => $user->id, 'model_type' => $user->getMorphClass()]);
    $this->assertDatabaseHas('organization_role_user', ['organization_id' => $organization->id, 'user_id' => $user->id]);
    $this->getJson('/onboarding/status')->assertOk()->assertJsonPath('status', 'completed');
    $this->get('/onboarding')->assertRedirect('/dashboard');
    $this->get('/')->assertRedirect('/dashboard');

    // The pre-installation cookie must not grant access, even with the original proof.
    Auth::forgetGuards();
    session()->flush();
    $this->withCookie($sessionCookie, $originalSession);
    $this->postJson('/onboarding/complete', $request)->assertConflict();
    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/onboarding')->assertRedirect('/login');
    $this->get('/login')->assertOk();
    expect(User::count())->toBe(1)->and(Organization::count())->toBe(1);
});

it('does not authenticate when a later installation step rolls back', function (): void {
    $status = $this->getJson('/onboarding/status')->assertOk();
    $sessionCookie = config('session.cookie');
    $this->withCredentials()->withCookie($sessionCookie, $status->getCookie($sessionCookie)->getValue());
    $revision = $status->json('revision');
    $steps = [
        'account' => ['name' => 'Rollback admin', 'email' => 'rollback@example.test', 'password' => 'synthetic-test-password', 'password_confirmation' => 'synthetic-test-password'],
        'catalog' => ['presets' => []],
        'organization' => ['name' => 'Rollback organization', 'locale' => 'en'],
        'storage_catalog' => ['presets' => []],
        'item_catalog' => ['presets' => []],
    ];
    $preview = $this->postJson('/onboarding/preview', ['revision' => $revision, 'steps' => $steps])->assertOk()->assertJsonPath('summary.organization.has_qr_logo', false);
    Organization::creating(fn () => throw new RuntimeException('Synthetic installation failure'));

    $this->postJson('/onboarding/complete', ['revision' => $revision, 'steps' => $steps, 'proof' => $preview->json('proof')])->assertServiceUnavailable();
    $this->assertGuest();
    expect(User::count())->toBe(0)->and(Organization::count())->toBe(0);
    $this->getJson('/onboarding/status')->assertOk()->assertJsonPath('status', 'pending');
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

it('validates optional QR branding independently and accepts two bounded logos', function (): void {
    $data = ['name' => 'Branding', 'locale' => 'en'];
    $this->postJson('/onboarding/steps/organization/validate', ['data' => $data])->assertOk();
    $this->postJson('/onboarding/steps/organization/validate', ['data' => [...$data, 'qr_logo' => null]])->assertOk();
    $this->postJson('/onboarding/steps/organization/validate', [
        'data' => [...$data, 'qr_logo' => 'data:image/svg+xml;base64,'.base64_encode('<svg/>')],
    ])->assertUnprocessable()->assertJsonValidationErrors('organization.qr_logo');

    // A noisy 200 × 200 PNG is within each logo limit but exceeds the old
    // combined onboarding payload limit when both images are present.
    $image = imagecreatetruecolor(200, 200);
    $pixels = unpack('V*', random_bytes(200 * 200 * 4));
    foreach ($pixels as $index => $color) {
        imagesetpixel($image, ($index - 1) % 200, intdiv($index - 1, 200), $color & 0xFFFFFF);
    }
    ob_start();
    imagepng($image);
    $imageBytes = ob_get_clean();
    $logo = 'data:image/png;base64,'.base64_encode($imageBytes);
    expect(strlen($imageBytes))->toBeLessThanOrEqual(128 * 1024);
    $request = ['data' => [...$data, 'logo' => $logo, 'qr_logo' => $logo]];
    expect(strlen(json_encode($request)))->toBeGreaterThan(262144);
    $this->postJson('/onboarding/steps/organization/validate', $request)->assertOk();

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

it('rejects a measurement unit without its required type or an unknown unit', function (): void {
    foreach ([['unit_types' => [], 'units' => ['kg']], ['unit_types' => ['weight'], 'units' => ['not-shipped']]] as $selection) {
        $this->postJson('/onboarding/steps/catalog/validate', ['data' => ['presets' => $selection]])
            ->assertUnprocessable();
    }
    expect(UnitOfMeasurement::count())->toBe(0)->and(UnitOfMeasurementType::count())->toBe(0);
});

it('rejects invalid country and currency selections in the combined catalog step', function (): void {
    foreach ([['countries' => ['ZZ']], ['currencies' => ['XXX-INVALID']], ['unexpected' => true]] as $reference) {
        $this->postJson('/onboarding/steps/catalog/validate', ['data' => ['reference' => $reference, 'presets' => []]])
            ->assertUnprocessable();
    }
    expect(Country::count())->toBe(0)->and(Currency::count())->toBe(0);
});

it('rejects icon names outside the shipped onboarding presets', function (): void {
    $this->postJson('/onboarding/steps/catalog/validate', ['data' => ['presets' => ['icons' => ['not-in-catalog']]]])->assertUnprocessable();
    expect(Icon::count())->toBe(0);
});

it('rejects an orphaned category or an unknown brand', function (): void {
    foreach ([['categories' => ['Power Tools']], ['brands' => ['Not shipped']]] as $presets) {
        $this->postJson('/onboarding/steps/item_catalog/validate', ['data' => ['presets' => $presets]])->assertUnprocessable();
    }
    expect(Brand::count())->toBe(0)->and(Category::count())->toBe(0);
});

it('rejects unknown container types and does not invent physical containers', function (): void {
    foreach ([['container_types' => ['not-shipped']], ['containers' => ['invented']]] as $presets) {
        $this->postJson('/onboarding/steps/storage_catalog/validate', ['data' => ['presets' => $presets]])->assertUnprocessable();
    }
    expect(ContainerType::count())->toBe(0)->and(Container::count())->toBe(0);
});

it('rejects unknown equipment types and does not create physical equipment or sections from user presets', function (): void {
    foreach ([['equipment_types' => ['not-shipped']], ['equipments' => ['invented']], ['equipment_sections' => ['invented']]] as $presets) {
        $this->postJson('/onboarding/steps/storage_catalog/validate', ['data' => ['presets' => $presets]])->assertUnprocessable();
    }
    expect(EquipmentType::count())->toBe(0)->and(Equipment::count())->toBe(0)->and(EquipmentSection::count())->toBe(0);
});

it('rejects unknown item types and attributes and physical inventory presets', function (): void {
    foreach ([['item_types' => ['not-shipped']], ['custom_attributes' => ['not-shipped']], ['items' => ['invented']], ['serial_numbers' => ['invented']], ['shelfs' => ['invented']]] as $presets) {
        $this->postJson('/onboarding/steps/item_catalog/validate', ['data' => ['presets' => $presets]])->assertUnprocessable();
    }
    expect(ItemType::count())->toBe(0)->and(CustomAttribute::count())->toBe(0)->and(Item::count())->toBe(0);
});

it('rejects reference groups submitted outside their registered step', function (): void {
    foreach (['catalog' => ['equipment_types' => ['cabinet']], 'storage_catalog' => ['brands' => ['Bosch']], 'item_catalog' => ['units' => ['kg']]] as $step => $presets) {
        $this->postJson('/onboarding/steps/'.$step.'/validate', ['data' => ['presets' => $presets]])->assertUnprocessable();
    }
    expect(User::count())->toBe(0)->and(Organization::count())->toBe(0);
});

it('rejects an unknown print template without accepting arbitrary print configuration', function (): void {
    $this->postJson('/onboarding/steps/storage_catalog/validate', ['data' => ['presets' => ['print_templates' => ['not-shipped']]]])->assertUnprocessable();
    expect(PrintTemplate::count())->toBe(0);
});

it('rejects tag names outside the seeded catalog', function (): void {
    $this->postJson('/onboarding/steps/item_catalog/validate', ['data' => ['presets' => ['tags' => ['not-shipped']]]])->assertUnprocessable();
    expect(Tag::count())->toBe(0);
});

it('finishes installation even when the browser retains a deleted account session', function (): void {
    $staleId = 1000000000000001;
    $guard = Auth::guard('web');
    $this->withSession([$guard->getName() => $staleId]);
    expect($guard->user())->toBeNull()->and($guard->id())->toBe($staleId);

    $status = $this->getJson('/onboarding/status')->assertOk();
    $sessionCookie = config('session.cookie');
    $this->withCredentials()->withCookie($sessionCookie, $status->getCookie($sessionCookie)->getValue());
    $revision = $status->json('revision');
    $steps = [
        'account' => ['name' => 'Fresh Owner', 'email' => 'fresh@example.test', 'password' => 'synthetic-test-password', 'password_confirmation' => 'synthetic-test-password'],
        'catalog' => ['presets' => ['unit_types' => ['weight'], 'units' => ['kg']]],
        'organization' => ['name' => 'Fresh Organization', 'locale' => 'uk'],
        'storage_catalog' => ['presets' => ['container_types' => ['box']]],
        'item_catalog' => ['presets' => ['brands' => ['Bosch']]],
    ];
    $preview = $this->postJson('/onboarding/preview', ['revision' => $revision, 'steps' => $steps])->assertOk();
    $this->postJson('/onboarding/complete', ['revision' => $revision, 'steps' => $steps, 'proof' => $preview->json('proof')])
        ->assertOk()->assertJsonPath('status', 'completed');
    $owner = User::sole();
    $this->assertAuthenticatedAs($owner);
    foreach ([UnitOfMeasurementType::sole(), UnitOfMeasurement::sole(), ContainerType::sole(), Brand::sole()] as $record) {
        expect($record->getAttribute('created_by_id'))->toBe($owner->id)
            ->and($record->getAttribute('updated_by_id'))->toBe($owner->id);
    }
});
