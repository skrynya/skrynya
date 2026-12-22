<?php

use App\Database\Identifiers\LocalWorkerIdResolver;

return [
    'epoch' => env('SHORTFLAKE_EPOCH', '2019-04-01T00:00:00Z'),
    'datacenter_id' => env('SHORTFLAKE_DATACENTER_ID', 0),
    'worker_id' => env('SHORTFLAKE_WORKER_ID') === '' ? null : env('SHORTFLAKE_WORKER_ID'),
    'worker_id_resolver' => LocalWorkerIdResolver::class,
    'queue' => [
        'database' => true,
        'failed_jobs' => true,
    ],
];
