<?php

namespace App\Http\Controllers\BackgroundTasks;

use App\Models\User;
use App\Services\BackgroundTasks\BackgroundTaskPage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class BackgroundTaskController
{
    public function __invoke(Request $request, BackgroundTaskPage $page): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('background-tasks/Index', $page->props($request, $user));
    }
}
