<?php

use App\Services\Backups\BackupMediaPaths;

it('returns only unique media paths owned by the row', function (): void {
    $prefix = 'inventory/items/100/200/';
    $primary = $prefix.'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp';
    $gallery = $prefix.'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb.webp';
    expect(BackupMediaPaths::fromRow('items', [
        'organization_id' => '100',
        'id' => 200,
        'image' => $primary,
        'image_header' => $primary,
        'images' => json_encode([
            $primary,
            $gallery,
            'inventory/items/101/200/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp',
            'inventory/items/100/201/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp',
            $prefix.'../aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp',
            $primary.'.zip',
            $primary."\n",
            null,
        ], JSON_THROW_ON_ERROR),
    ]))->toBe([$primary, $gallery]);
    expect(BackupMediaPaths::fromRow('items', ['image' => $primary]))->toBe([]);
    expect(BackupMediaPaths::fromRow('items', [
        'organization_id' => 100, 'id' => 200, 'image' => $primary, 'images' => '{invalid',
    ]))->toBe([$primary]);
});
