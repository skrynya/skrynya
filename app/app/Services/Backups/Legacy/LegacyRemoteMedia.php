<?php

namespace App\Services\Backups\Legacy;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** Explicitly selected HTTPS origin only; never forward credentials or follow redirects. */
class LegacyRemoteMedia
{
    public const MAX_BYTES = 8 * 1024 * 1024;

    /** @var array<string,string|null> */
    private array $addresses = [];

    private ?ClientInterface $http = null;

    public static function origin(string $url): ?string
    {
        if (strlen($url) > 2048 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (($parts['scheme'] ?? '') !== 'https' || ! preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.[a-z]{2,63}\z/D', $host)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || isset($parts['query'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            return null;
        }

        return 'https://'.$host;
    }

    public function fetch(string $url, string $origin): ?string
    {
        if (self::origin($url) !== $origin || ! function_exists('curl_init')) {
            return null;
        }
        $host = parse_url($origin, PHP_URL_HOST);
        if (! is_string($host)) {
            return null;
        }
        $address = $this->publicAddress($host);
        if ($address === null) {
            return null;
        }

        $buffer = Utils::streamFor('');
        $size = 0;
        $overflow = false;
        // Enforce the cap while receiving, not after Guzzle buffers the response.
        $sink = FnStream::decorate($buffer, ['write' => static function (string $chunk) use ($buffer, &$size, &$overflow): int {
            if ($overflow || strlen($chunk) > self::MAX_BYTES - $size) {
                $overflow = true;

                return 0;
            }
            $written = $buffer->write($chunk);
            $size += $written;

            return $written;
        }]);
        try {
            $response = $this->client()->request('GET', $url, [
                'allow_redirects' => false,
                'http_errors' => false,
                'protocols' => ['https'],
                'verify' => true,
                'proxy' => '',
                'connect_timeout' => 3,
                'timeout' => 8,
                'decode_content' => false,
                'sink' => $sink,
                'on_headers' => static function (ResponseInterface $response): void {
                    if ($response->getStatusCode() !== 200 || (float) $response->getHeaderLine('Content-Length') > self::MAX_BYTES) {
                        throw new RuntimeException('Unacceptable remote media response.');
                    }
                },
                // Guzzle's cURL transport is fixed, so the exact verified IP is pinned.
                'curl' => [
                    CURLOPT_RESOLVE => [sprintf('%s:443:%s', $host, str_contains($address, ':') ? '['.$address.']' : $address)],
                ],
            ]);

            return ! $overflow && $response->getStatusCode() === 200 ? (string) $buffer : null;
        } catch (GuzzleException|RuntimeException) {
            return null;
        } finally {
            $sink->close();
        }
    }

    private function publicAddress(string $host): ?string
    {
        if (! array_key_exists($host, $this->addresses)) {
            $addresses = $this->resolveAddresses($host);
            // A mixed public/private DNS response is not an approved source.
            $this->addresses[$host] = $addresses !== [] && collect($addresses)->every(fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false) ? reset($addresses) : null;
        }

        return $this->addresses[$host];
    }

    /** @return list<string> */
    protected function resolveAddresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return [...array_column($records, 'ip'), ...array_column($records, 'ipv6')];
    }

    protected function client(): ClientInterface
    {
        // Never fall back to the stream handler: it cannot enforce CURLOPT_RESOLVE.
        return $this->http ??= new Client(['handler' => HandlerStack::create(new CurlHandler)]);
    }
}
