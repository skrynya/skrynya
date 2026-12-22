<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Shortflake;
use Skrynya\Laravel\Userstamps\Actors\ActorContext;
use Tests\Fixtures\PackageUserstampsExample;

it('retains inventory when its creator or last editor is deleted', function (): void {
    $owner = User::factory()->create();
    $organization = Organization::factory()->create();
    $organization->users()->attach($owner);
    $editor = User::factory()->create();
    $item = app(Shortflake::class)->next();

    DB::table('items')->insert([
        'id' => $item,
        'organization_id' => $organization->id,
        'name' => 'Shared item',
        'created_by_id' => $editor->id,
        'updated_by_id' => $editor->id,
    ]);

    $editor->delete();

    $record = DB::table('items')->where('id', $item)->first();
    expect($record)->not->toBeNull()
        ->and($record->organization_id)->toBe($organization->id)
        ->and($record->created_by_id)->toBeNull()
        ->and($record->updated_by_id)->toBeNull();

    $owner->delete();
    expect(DB::table('items')->where('id', $item)->exists())->toBeTrue();

    $organization->delete();
    expect(DB::table('items')->where('id', $item)->exists())->toBeFalse();
});

it('uses the installed package to attribute inventory changes without changing ownership', function (): void {
    $author = User::factory()->create();
    $editor = User::factory()->create();
    $organization = Organization::factory()->create();
    $organization->users()->attach([$author->id, $editor->id]);

    $this->actingAs($author);
    $item = PackageUserstampsExample::create([
        'id' => app(Shortflake::class)->next(),
        'organization_id' => $organization->id,
        'name' => 'New item',
    ])->fresh();

    expect($item->createdBy->is($author))->toBeTrue();
    expect($item->updatedBy->is($author))->toBeTrue();

    app(ActorContext::class)->runAs($editor->id, fn () => $item->update(['name' => 'Edited item']));
    $item->refresh();

    expect($item->createdBy->is($author))->toBeTrue();
    expect($item->updatedBy->is($editor))->toBeTrue();
    $this->assertDatabaseHas('items', [
        'id' => $item->id,
        'organization_id' => $organization->id,
        'name' => 'Edited item',
        'created_by_id' => $author->id,
        'updated_by_id' => $editor->id,
    ]);
    expect(app(ActorContext::class)->resolve())->toBe($author->id);
});
