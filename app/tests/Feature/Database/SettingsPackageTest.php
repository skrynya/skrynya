<?php

use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Exceptions\SettingEncryptionException;
use Skrynya\Laravel\Settings\Facades\Settings;
use Skrynya\Laravel\Settings\Scopes\Scope;
use Tests\Fixtures\PackageSettingsExample;

it('uses the package migration with Shortflake identifiers and distinct organization settings', function (): void {
    config(['settings.definitions' => [PackageSettingsExample::class]]);
    $first = Scope::named('organization', Organization::factory()->create()->id);
    $second = Scope::named('organization', Organization::factory()->create()->id);
    $column = DB::table('information_schema.columns')->where('table_schema', 'public')
        ->where('table_name', 'app_settings')->where('column_name', 'id')->first();
    expect($column->data_type)->toBe('bigint');
    expect($column->column_default)->toBeNull();
    expect($column->is_identity)->toBe('NO');

    Settings::set('page_size', 30);
    Settings::set('page_size', 40, $first);
    Settings::set('page_size', 50, $second);

    expect(Settings::get('page_size'))->toBe(30);
    expect(Settings::get('page_size', scope: $first))->toBe(40);
    expect(Settings::get('page_size', scope: $second))->toBe(50);

    $id = DB::table('app_settings')->where('scope', $first->key)->where('key', 'page_size')->value('id');
    expect($id)->toBeGreaterThan(0)->toBeLessThanOrEqual(9007199254740991);
    Settings::update('page_size', fn (int $size): int => $size + 1, $first);
    expect(Settings::get('page_size', scope: $first))->toBe(41);
    expect(DB::table('app_settings')->where('scope', $first->key)->where('key', 'page_size')->value('id'))->toBe($id);
    expect(DB::table('app_settings')->where('key', 'page_size')->count())->toBe(3);
});

it('persists encrypted integration values without plaintext and prevents copying between organizations', function (): void {
    config(['settings.definitions' => [PackageSettingsExample::class]]);
    $first = Scope::named('organization', Organization::factory()->create()->id);
    $second = Scope::named('organization', Organization::factory()->create()->id);

    Settings::set('integration.api_key', 'synthetic-test-value', $first);
    $value = DB::table('app_settings')->where('scope', $first->key)->where('key', 'integration.api_key')->value('value');

    expect($value)->not->toContain('synthetic-test-value');
    expect(Settings::get('integration.api_key', scope: $first))->toBe('synthetic-test-value');
    expect(Settings::get('integration.api_key', scope: $second))->toBeNull();

    Settings::set('integration.api_key', 'synthetic-second-value', $second);
    DB::table('app_settings')->where('scope', $second->key)->where('key', 'integration.api_key')->update(['value' => $value]);
    Settings::clearCache();
    expect(fn () => Settings::get('integration.api_key', scope: $second))->toThrow(SettingEncryptionException::class);
    expect(Settings::get('integration.api_key', scope: $first))->toBe('synthetic-test-value');
});
