<?php

use App\Http\Responses\EditReturn;
use Illuminate\Http\Request;

it('returns to the exact approved page and preserves all query parameters', function () {
    $request = Request::create('http://localhost/rooms/10/20', 'PATCH');
    $origin = 'http://localhost/rooms/10?search=office&sort=name-asc&page=3';
    $request->headers->set('referer', $origin);
    expect(EditReturn::to($request, 'http://localhost/rooms/10/20', ['http://localhost/rooms/10'])->getTargetUrl())->toBe($origin);
});

it('does not redirect to an external site or unrelated resource path', function (string $origin) {
    $request = Request::create('http://localhost/rooms/10/20', 'PATCH');
    $request->headers->set('referer', $origin);
    $fallback = 'http://localhost/rooms/10';
    expect(EditReturn::to($request, $fallback)->getTargetUrl())->toBe($fallback);
})->with([
    'https://example.invalid/rooms/10?search=office',
    'http://localhost:8080/rooms/10?search=office',
    'http://localhost/rooms/99?search=office',
    'http://localhost@evil.example/rooms/10',
    '//evil.example/rooms/10',
]);
