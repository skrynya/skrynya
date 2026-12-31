<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Search\GlobalSearchRequest;
use App\Http\Responses\GlobalSearchResponse;
use App\Models\User;
use App\Services\Locations\LocationAccess;
use App\Services\Search\GlobalSearch;
use Illuminate\Http\JsonResponse;

final readonly class GlobalSearchController
{
    public function __invoke(GlobalSearchRequest $request, int $organization, LocationAccess $access, GlobalSearch $search): JsonResponse
    {
        $org = $access->resolveOrganization($request, $organization);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $term = $request->term();
        $groups = mb_strlen($term) < 2 ? [] : $search->search($user, $org, $term, api: true, type: $request->entityType(), page: $request->page(), perPage: $request->perPage());

        return GlobalSearchResponse::make($request, $groups, api: true);
    }
}
