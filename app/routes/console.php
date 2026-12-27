<?php

use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\ItemSearchIndex;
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
