<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Changelog\ChangelogHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class ChangelogController
{
    public function __invoke(Request $request, ChangelogHistory $history): JsonResponse
    {
        return response()->json($history->read($request, api: true));
    }
}
