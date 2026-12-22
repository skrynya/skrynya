<?php

use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\Changelog\Configuration;
use Skrynya\Laravel\Changelog\Models\Changelog;
use Skrynya\Laravel\Changelog\Services\ChangelogReader;
use Skrynya\Laravel\Shortflake\Shortflake;
use Skrynya\Laravel\Versioning\Schemes\CalendarVersion;

it('synchronizes a calendar release using the host Shortflake generator', function (): void {
    config([
        'changelog.directory' => base_path('tests/Fixtures/changelog-releases'),
        'changelog.current_version' => '2026.12.1',
    ]);

    $this->artisan('changelog:sync')->assertSuccessful();

    $record = Changelog::firstOrFail();
    expect(Configuration::versionScheme())->toBeInstanceOf(CalendarVersion::class)
        ->and($record->getIncrementing())->toBeFalse()
        ->and($record->getKey())->toBeInt()->toBeGreaterThan(0)->toBeLessThanOrEqual(Shortflake::MAX)
        ->and(app(ChangelogReader::class)->paginate(locale: 'uk')->items()[0]['categories']['added'])->toBe(['Тестова примітка релізу.'])
        ->and(Route::has('changelog.index'))->toBeFalse();

    $this->assertDatabaseHas('changelogs', ['id' => $record->getKey(), 'version' => '2026.12.1']);
});
