<?php

namespace App\Http\Controllers\Backups;

use App\Authorization\PermissionNames;
use App\Http\Controllers\Controller;
use App\Services\Backups\BackupArchives;
use App\Services\Backups\BackupFailure;
use App\Services\Backups\BackupOperationLock;
use App\Services\Backups\BackupRequest;
use App\Services\Backups\BackupRestoreWorkflow;
use App\Services\Backups\BackupTasks;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BackupController extends Controller
{
    public function index(Request $request, BackupArchives $archives, BackupTasks $tasks): Response
    {
        $user = BackupRequest::authorize($request);

        return Inertia::render('backups/Index', [
            'archives' => fn () => $archives->list(),
            'hasEncryptionKey' => filled(config('backup_import.archive.encryption_key')),
            'canCreate' => $user->hasGlobalPermission(PermissionNames::BACKUPS_CREATE),
            'canRestore' => $user->hasGlobalPermission(PermissionNames::BACKUPS_RESTORE),
            'canDelete' => $user->hasGlobalPermission(PermissionNames::BACKUPS_DELETE),
            'runs' => fn () => $tasks->recent(),
        ]);
    }

    public function create(Request $request, BackupTasks $tasks): RedirectResponse
    {
        $user = BackupRequest::authorize($request, 'create');
        $data = BackupRequest::create($request);
        $tasks->dispatch('backups.create', $data, $user);

        return to_route('backups.index');
    }

    public function inspect(Request $request, BackupRestoreWorkflow $workflow, OrganizationContext $organizations): JsonResponse
    {
        $user = BackupRequest::authorize($request, 'restore');
        $data = BackupRequest::inspect($request);
        $result = $workflow->inspect(
            $user,
            fn () => $organizations->current($request, $organizations->memberships($user)),
            $request->file('file'),
            $data['filename'] ?? null,
            $data['encryption_key'] ?? null,
        );

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function restore(Request $request, BackupRestoreWorkflow $workflow, OrganizationContext $organizations): RedirectResponse
    {
        $user = BackupRequest::authorize($request, 'restore');
        $data = BackupRequest::restore($request);
        $workflow->restore(
            $user,
            fn () => $organizations->current($request, $organizations->memberships($user)),
            $data,
        );

        return to_route('backups.index');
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

    public function delete(Request $request, string $filename, BackupArchives $archives, BackupOperationLock $lock): RedirectResponse
    {
        BackupRequest::authorize($request, 'delete');
        try {
            $lock->run(fn () => $archives->delete($filename));
        } catch (BackupFailure $error) {
            throw ValidationException::withMessages(['filename' => $error->localized()]);
        }

        return to_route('backups.index');
    }
}
