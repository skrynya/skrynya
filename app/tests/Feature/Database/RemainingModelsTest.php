<?php

use App\Enums\Notifications\NotificationType;
use App\Models\General\Notification;
use App\Models\Items\Item;
use App\Models\Items\ItemCollection;
use App\Models\Items\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;

it('stores organization tags and ordered item collections with shared pivots', function (): void {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $tag = (new Tag(['name' => 'Electronics', 'color' => '#8b5cf6', 'icon' => 'cpu']))->forceFill(['organization_id' => $first->id]);
    $tag->save();
    $collection = (new ItemCollection(['name' => 'Games']))->forceFill(['organization_id' => $first->id]);
    $collection->save();
    $item = (new Item(['name' => 'One']))->forceFill(['organization_id' => $first->id]);
    $item->save();
    $other = (new Item(['name' => 'Two']))->forceFill(['organization_id' => $first->id]);
    $other->save();
    $foreign = (new Item(['name' => 'Foreign']))->forceFill(['organization_id' => $second->id]);
    $foreign->save();
    $item->tags()->attach($tag->id, ['organization_id' => $first->id]);
    $collection->items()->attach([$item->id => ['organization_id' => $first->id, 'position' => 2], $other->id => ['organization_id' => $first->id, 'position' => 1]]);
    expect($tag->items()->sole()->is($item))->toBeTrue()
        ->and($collection->items()->pluck('items.name')->all())->toBe(['Two', 'One'])
        ->and($item->collections()->sole()->is($collection))->toBeTrue();
    expect(fn () => DB::transaction(fn () => $collection->items()->attach($foreign->id, ['organization_id' => $first->id])))->toThrow(QueryException::class);
});

it('owns notifications by user and marks them read using a typed enum', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $notification = $owner->inventoryNotifications()->create(['type' => NotificationType::INFO, 'icon' => 'info', 'title' => 'Test', 'body' => 'Test message']);
    expect($notification->user->is($owner))->toBeTrue()
        ->and($notification->type)->toBe(NotificationType::INFO)
        ->and($owner->inventoryNotifications()->unread()->count())->toBe(1)
        ->and($other->inventoryNotifications()->count())->toBe(0);
    $notification->markAsRead();
    expect($owner->inventoryNotifications()->unread()->count())->toBe(0);
    $notification->markAsUnread();
    expect(Notification::findOrFail($notification->id)->is_read)->toBeFalse();
});
