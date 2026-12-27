<?php

return [
    'driver' => env('ITEM_SEARCH_DRIVER', 'database'),
    'index' => env('MEILISEARCH_ITEM_INDEX', 'skrynya_items_v1'),
    'candidate_limit' => 2000,
];
