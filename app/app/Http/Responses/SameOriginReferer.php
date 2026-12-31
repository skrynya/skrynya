<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;

final class SameOriginReferer
{
    /** @return array{path: string, query?: string}|null */
    public static function read(Request $request): ?array
    {
        $referer = $request->headers->get('referer');
        if ($referer === null || preg_match('/[\x00-\x20\x7f\\\\]/', $referer)) {
            return null;
        }
        $source = parse_url($referer);
        $origin = parse_url($request->getSchemeAndHttpHost());
        if (! is_array($source) || ! is_array($origin)
            || isset($source['user']) || isset($source['pass'])
            || self::origin($source) !== self::origin($origin)
            || ! str_starts_with($source['path'] ?? '', '/')
            || str_starts_with($source['path'], '//')) {
            return null;
        }

        return ['path' => $source['path'], ...isset($source['query']) ? ['query' => $source['query']] : []];
    }

    /**
     * @param  array<string,mixed>  $url
     * @return array<array-key,mixed>
     */
    private static function origin(array $url): array
    {
        $scheme = strtolower($url['scheme'] ?? '');

        return [$scheme, strtolower($url['host'] ?? ''), $url['port'] ?? ($scheme === 'https' ? 443 : 80)];
    }
}
