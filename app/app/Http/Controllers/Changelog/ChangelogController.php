<?php

namespace App\Http\Controllers\Changelog;

use App\Services\Changelog\ChangelogHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class ChangelogController
{
    public function __invoke(Request $request, ChangelogHistory $history): Response
    {
        return Inertia::render('changelog/Index', $history->read($request));
    }
}
