<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\LocaleService;
use Illuminate\Http\JsonResponse;

final class LocaleController
{
    public function __invoke(LocaleService $locales): JsonResponse
    {
        return response()->json(['data' => $locales->available()]);
    }
}
