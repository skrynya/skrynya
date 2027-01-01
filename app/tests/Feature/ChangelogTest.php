<?php

use App\Common\AppVersion;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Changelog\Manifest\ReleaseCatalog;
use Skrynya\Laravel\Changelog\Models\Changelog;
use Tests\Support\ApiContractShape;

it('offers a clear release-history page in an unreleased build without writing release rows', function () {
    expect(config('changelog.current_version'))->toBe(AppVersion::VERSION);
    config(['changelog.current_version' => null]);
    $this->artisan('changelog:sync-configured')->assertSuccessful();
    $this->get('/changelog')->assertRedirect(route('login'));
    $user = User::factory()->create();
    $this->actingAs($user)->get('/changelog')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('changelog/Index')->where('currentVersion', null)->where('state', 'development')->where('releases.total', 0)
        ->has('workspace.footerItems', fn (Assert $items) => $items->where('0.key', 'changelog')->etc()));
    expect(Changelog::count())->toBe(0);
});

it('reads only synchronized verified releases, localizes categories and paginates the history', function () {
    config(['changelog.directory' => base_path('tests/Fixtures/changelog-history'), 'changelog.current_version' => '2026.12.2']);
    $user = User::factory()->create();
    $user->setExtraKey('locale', 'uk')->save();
    $this->actingAs($user)->get('/changelog')->assertOk()->assertInertia(fn (Assert $page) => $page->where('releases.total', 0));
    $this->artisan('changelog:sync-configured')->assertSuccessful();
    $this->get('/changelog?per_page=1')->assertOk()->assertInertia(fn (Assert $page) => $page->where('currentVersion', '2026.12.2')->where('releases.total', 2)->where('releases.data.0.version', '2026.12.2')->where('releases.data.0.categories.fixed.0', 'Виправлено тестову помилку.'));
    $this->get('/changelog?category=added')->assertOk()->assertInertia(fn (Assert $page) => $page->where('activeCategory', 'added')->where('releases.total', 1)->where('releases.data.0.version', '2026.12.1'));
    $this->getJson('/changelog?category=arbitrary')->assertUnprocessable();
    Changelog::query()->where('version', '2026.12.2')->update(['content' => json_encode(['untrusted note'])]);
    $this->get('/changelog?category=fixed')->assertOk()->assertInertia(fn (Assert $page) => $page->where('releases.data.0.categories.fixed.0', 'Виправлено тестову помилку.'));
});

it('returns a compact authenticated mobile contract, including development and unavailable states', function () {
    $base = 'http://api.skrynya.test/api/v1/changelog';
    $this->getJson($base)->assertUnauthorized();
    $user = User::factory()->create();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    config(['changelog.current_version' => null]);
    ApiContractShape::assert($this->getJson($base)->assertOk()->assertJsonPath('current_version', null)->assertJsonPath('pagination.total', 0), '/changelog');
    config(['changelog.directory' => base_path('tests/Fixtures/changelog-history'), 'changelog.current_version' => '2026.12.2']);
    $this->artisan('changelog:sync')->assertSuccessful();
    ApiContractShape::assert($this->getJson($base.'?category=fixed&locale=en')->assertOk()->assertJsonPath('data.0.categories.fixed.0', 'Fixed fixture issue.')->assertJsonPath('pagination.total', 1), '/changelog');
    $this->getJson($base.'?locale=invalid')->assertUnprocessable();
    config(['changelog.current_version' => '2026.12.3']);
    $this->getJson($base)->assertStatus(503)->assertJsonPath('code', 'unavailable');
});

it('validates the manifest files shipped with the application without publishing a release', function () {
    // Empty is intentional in pre-release builds; every added manifest must be valid.
    $catalog = app(ReleaseCatalog::class);
    expect(config('changelog.current_version') === null ? $catalog->all() : $catalog->validateCatalog())->toBeArray();
});
