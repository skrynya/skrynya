<?php

use App\Jobs\RefreshEntitySearchIndex;
use App\Jobs\RefreshItemSearchIndex;
use App\Services\Items\Search\ItemSearchIndex;
use App\Services\Search\EntitySearchIndex;
use Illuminate\Support\Facades\Cache;

it('uses the same configurable lock for rebuild and incremental indexing', function (string $kind, string $service, object $job) {
    config([
        'item_search.driver' => 'meilisearch',
        'scout.meilisearch.key' => 'test-key',
        'item_search.locks.'.$kind => 'test-custom-'.$kind.'-index',
    ]);
    $lock = Cache::lock('test-custom-'.$kind.'-index', 60);
    expect($lock->get())->toBeTrue();

    try {
        $index = app($service);
        expect(fn () => $index->rebuild())->toThrow(RuntimeException::class, 'search indexing is already in progress.');
        $job->withFakeQueueInteractions();
        $job->handle($index);
        $job->assertReleased(30);
    } finally {
        $lock->release();
    }
})->with([
    'items' => ['item', ItemSearchIndex::class, new RefreshItemSearchIndex(1, [2])],
    'entities' => ['entity', EntitySearchIndex::class, new RefreshEntitySearchIndex('brands', 2)],
]);
