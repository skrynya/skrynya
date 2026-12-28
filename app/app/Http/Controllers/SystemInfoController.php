<?php

namespace App\Http\Controllers;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Models\User;
use App\Services\SystemInfo\SystemInfoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('system_info', 'info', scope: PermissionScope::Global)]
final class SystemInfoController extends Controller
{
    #[Permission(PermissionNames::SYSTEM_INFO_VIEW, scope: PermissionScope::Global)]
    public function __invoke(Request $request, SystemInfoService $info): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission(PermissionNames::SYSTEM_INFO_VIEW), 403);

        return Inertia::render('system-info/Index', [
            'system' => fn () => $info->snapshot($request),
        ]);
    }
}
