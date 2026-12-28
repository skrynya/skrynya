<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\PermissionNames;
use App\Http\Responses\ApiPagination;
use App\Models\User;
use App\Services\Backups\BackupArchives;
use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupOperationLock;
use App\Services\Backups\BackupRequest;
use App\Services\Backups\BackupRestoreWorkflow;
use App\Services\Backups\BackupTasks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\BackgroundTasks\Models\TaskRun;
use Skrynya\Laravel\Organizations\Models\Organization;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class BackupController
{
    public function index(Request $request, BackupArchives $archives): JsonResponse
    {
        $user = BackupRequest::authorize($request);
        $size = ApiPagination::perPage();
        $page = max(1, (int) $request->input('page', 1));
        $rows = $archives->list();
        $paginator = new LengthAwarePaginator(array_slice($rows, ($page - 1) * $size, $size), count($rows), $size, $page, ['path' => $request->url()]);
        $paginator->withQueryString();

        return response()->json([
            ...ApiPagination::format($paginator),
            'has_encryption_key' => filled(config('backup_import.archive.encryption_key')),
            'capabilities' => [
                'canCreate' => $user->hasGlobalPermission(PermissionNames::BACKUPS_CREATE),
                'canRestore' => $user->hasGlobalPermission(PermissionNames::BACKUPS_RESTORE),
                'canDelete' => $user->hasGlobalPermission(PermissionNames::BACKUPS_DELETE),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, BackupTasks $tasks): JsonResponse
    {
        $user = BackupRequest::authorize($request, 'create');

        return $this->accepted($tasks->dispatch('backups.create', BackupRequest::create($request), $user));
    }

    public function inspect(Request $request, BackupRestoreWorkflow $workflow): JsonResponse
    {
        $user = BackupRequest::authorize($request, 'restore');
        $data = BackupRequest::inspect($request, api: true);
        $organization = $this->organization($user, $data['organization_id'] ?? null);
        $result = $workflow->inspect($user, fn () => $organization, $request->file('file'), $data['filename'] ?? null, $data['encryption_key'] ?? null);

        return response()->json(['data' => $result])->header('Cache-Control', 'no-store');
    }

    public function restore(Request $request, BackupRestoreWorkflow $workflow): JsonResponse
    {
        $user = BackupRequest::authorize($request, 'restore');
        $data = BackupRequest::restore($request, api: true);
        $organization = $this->organization($user, $data['organization_id'] ?? null);

        return $this->accepted($workflow->restore($user, fn () => $organization, $data));
    }

    public function download(Request $request, string $filename, BackupArchives $archives): StreamedResponse
    {
        BackupRequest::authorize($request);
        try {
            $archives->path($filename);

            return $archives->disk()->download($archives->key($filename), $filename, ['Cache-Control' => 'private, no-store']);
        } catch (BackupFailure) {
            abort(404);
        }
    }

    public function destroy(Request $request, string $filename, BackupArchives $archives, BackupOperationLock $lock): Response
    {
        BackupRequest::authorize($request, 'delete');
        try {
            $lock->run(function () use ($archives, $filename): void {
                $archives->path($filename);
                $archives->delete($filename);
            });
        } catch (BackupFailure $error) {
            if ($error->reason === 'archive_missing') {
                abort(404);
            }
            throw ValidationException::withMessages(['filename' => $error->localized()]);
        }

        return response()->noContent();
    }

    private function organization(User $user, int|string|null $id): ?Organization
    {
        return $id === null ? null : $user->organizations()->whereKey($id)->firstOrFail();
    }

    private function accepted(TaskRun $run): JsonResponse
    {
        return response()->json(['data' => [
            'id' => $run->id,
            'key' => $run->task_key,
            'status' => $run->status->value,
            'href' => route('api.v1.background-tasks.runs.show', ['run' => $run->id], absolute: false),
        ]], 202)->header('Cache-Control', 'no-store');
    }
}
