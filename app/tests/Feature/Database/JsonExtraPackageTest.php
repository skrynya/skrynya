<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Fixtures\PackageExtraExample;

it('uses published JSON Extra together with organization ownership and translations on PostgreSQL', function (): void {
    $organization = Organization::factory()->create();
    $brand = PackageExtraExample::create([
        'id' => app(Shortflake::class)->next(),
        'organization_id' => $organization->id,
        'name' => 'Tool',
        'color' => '#112233',
        'display_mode' => 'compact',
        'priority' => 12,
    ]);
    $brand->setTranslation('name', 'uk', 'Інструмент')->save();
    $brand->refresh();

    expect($brand->color)->toBe('#112233')
        ->and($brand->display_mode)->toBe('compact')
        ->and($brand->priority)->toBe(12)
        ->and($brand->organization_id)->toBe($organization->id)
        ->and($brand->getTranslation('name', 'uk'))->toBe('Інструмент')
        ->and(PackageExtraExample::where('priority', '>', 2)->where('display_mode', 'compact')->first()->id)->toBe($brand->id);
});

it('stores user metadata through the extra trait while preserving existing mass-assignment rules', function (): void {
    $user = User::factory()->create();
    $user->setExtraKey('preferences.theme', 'dark')->save();

    expect($user->fresh()->getExtraKey('preferences.theme'))->toBe('dark')
        ->and($user->isFillable('extra'))->toBeFalse();

    $columns = DB::table('information_schema.columns')
        ->where('table_schema', 'public')->where('column_name', 'extra')
        ->whereIn('table_name', ['users', 'notifications', 'brands', 'organizations', 'organization_roles', 'organization_permissions'])
        ->get();

    expect($columns)->toHaveCount(6);
    foreach ($columns as $column) {
        expect($column->data_type)->toBe('json')
            ->and($column->is_nullable)->toBe('YES')
            ->and($column->column_default)->toBe("'{}'::json");
    }
});
