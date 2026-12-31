<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Responses\ApiPagination;
use App\Services\BackgroundTasks\ApiTaskCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Skrynya\Laravel\BackgroundTasks\Http\TaskController;

/** Adapt the published package only at the application API boundary. */
final class BackgroundTaskController
{
    public function catalog(Request $request, ApiTaskCatalog $catalog): JsonResponse
    {
        return response()->json(['data' => $catalog->list($request)]);
    }

    public function runs(Request $request, TaskController $tasks): JsonResponse
    {
        $size = ApiPagination::perPage();
        $request->merge(['per_page' => $size]);
        $response = $tasks->runs($request);
        if ($response->isSuccessful()) {
            $history = $response->getData();
            $page = new LengthAwarePaginator(array_map(fn ($row) => $this->runData((array) $row), $history->data), $history->total, $history->per_page, $history->current_page, ['path' => $request->url()]);
            $page->appends($request->query());
            $response->setData(ApiPagination::format($page));
        }

        return $response;
    }

    public function taskDetail(Request $request, ApiTaskCatalog $catalog, string $key): JsonResponse
    {
        return response()->json(['data' => $catalog->detail($request, $key)]);
    }

    public function stats(Request $request, ApiTaskCatalog $catalog): JsonResponse
    {
        return response()->json(['data' => $catalog->stats($request)]);
    }

    public function show(Request $request, TaskController $tasks, string $run): JsonResponse
    {
        return $this->runResponse($tasks->show($request, $run));
    }

    public function launch(Request $request, TaskController $tasks, string $key): JsonResponse
    {
        return $this->runResponse($tasks->run($request, $key));
    }

    public function retry(Request $request, TaskController $tasks, string $run): JsonResponse
    {
        return $this->runResponse($tasks->retry($request, $run));
    }

    public function cancel(Request $request, TaskController $tasks, string $run): JsonResponse
    {
        return $this->runResponse($tasks->cancel($request, $run));
    }

    private function runResponse(JsonResponse $response): JsonResponse
    {
        if ($response->isSuccessful()) {
            $response->setData(['data' => $this->runData((array) $response->getData(), true)]);
        }

        return $response;
    }

    /**
     * @param  array<string,mixed>  $run
     * @return array<string,mixed>
     */
    private function runData(array $run, bool $detail = false): array
    {
        $run['capabilities'] = ['canRetry' => $run['can_retry'], 'canCancel' => $run['can_cancel']];
        unset($run['can_retry'], $run['can_cancel']);
        if (! $detail) {
            unset($run['result'], $run['message'], $run['error_message']);
        }

        return $run;
    }
}
