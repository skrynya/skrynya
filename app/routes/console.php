<?php

use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\ItemSearchIndex;
use App\Services\Search\EntitySearchIndex;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sanctum:prune-expired --hours=24')->daily();

Artisan::command('items:search-reindex', function (ItemSearchIndex $index) {
    if (! ItemSearchCandidates::enabled()) {
        $this->error('Meilisearch item search is disabled or missing a key.');

        return 1;
    }
    $this->info('Rebuilding the private item search index...');
    $count = $index->rebuild();
    $this->info("Indexed {$count} items.");

    return 0;
})->purpose('Atomically rebuild the derived Meilisearch item index from PostgreSQL');

Artisan::command('search:reindex', function (ItemSearchIndex $items, EntitySearchIndex $entities) {
    if (! ItemSearchCandidates::enabled()) {
        $this->error('Meilisearch is disabled or missing a key.');

        return 1;
    }
    $this->info('Items: '.$items->rebuild());
    foreach ($entities->rebuild() as $key => $count) {
        $this->info($key.': '.$count);
    }

    return 0;
})->purpose('Rebuild every private Meilisearch index from PostgreSQL');
