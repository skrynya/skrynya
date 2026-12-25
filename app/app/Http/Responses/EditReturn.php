<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Return to the source page after an edit, without accepting arbitrary redirect URLs. */
final class EditReturn
{
    /** @param list<string> $allowed */
    public static function to(Request $request, string $fallback, array $allowed = []): RedirectResponse
    {
        $source = SameOriginReferer::read($request);
        $paths = array_map(fn (string $url) => parse_url($url, PHP_URL_PATH), [$fallback, ...$allowed]);
        if ($source === null || ! in_array($source['path'], $paths, true)) {
            return redirect()->to($fallback);
        }

        return redirect()->to($request->getSchemeAndHttpHost().$source['path'].(isset($source['query']) ? '?'.$source['query'] : ''));
    }
}
