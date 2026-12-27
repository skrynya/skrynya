<?php

use App\Models\Items\IndexedItem;

return [
    // All ordinary directories retain the package's PostgreSQL database engine.
    'driver' => 'database',
    'queue' => false,
    'after_commit' => true,
    'prefix' => '',
    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index-settings' => [
            IndexedItem::class => [
                'searchableAttributes' => ['name', 'description', 'brand', 'ean', 'attributes'],
                'displayedAttributes' => ['id', 'organization_id', 'revision', 'brand_revision'],
                'filterableAttributes' => ['organization_id', 'catalog_revision', 'id'],
                'typoTolerance' => [
                    // Meilisearch counts a first-character typo as two edits.
                    'minWordSizeForTypos' => ['oneTypo' => 5, 'twoTypos' => 5],
                    'disableOnAttributes' => ['ean'],
                    'disableOnNumbers' => true,
                ],
                'pagination' => ['maxTotalHits' => 2000],
                'searchCutoffMs' => 500,
            ],
        ],
    ],
];
