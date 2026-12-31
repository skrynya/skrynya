<?php

namespace App\Http\Controllers;

use App\Http\Requests\Search\GlobalSearchRequest;
use App\Http\Responses\GlobalSearchResponse;
use App\Models\User;
use App\Services\Search\GlobalSearch;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\JsonResponse;

final readonly class GlobalSearchController
{
    public function __invoke(GlobalSearchRequest $request, OrganizationContext $context, GlobalSearch $search): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $term = $request->term();
        $org = $context->current($request, $context->memberships($user));
        $groups = mb_strlen($term) < 2 ? [] : $search->search($user, $org, $term, type: $request->entityType(), page: $request->page(), perPage: $request->perPage());

        return GlobalSearchResponse::make($request, $groups);
    }
}
