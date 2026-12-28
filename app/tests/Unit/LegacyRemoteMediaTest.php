<?php

use App\Services\Backups\Legacy\LegacyRemoteMedia;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

function legacyRemoteClient(MockHandler $handler, array $addresses): LegacyRemoteMedia
{
    return new class(new Client(['handler' => HandlerStack::create($handler)]), $addresses) extends LegacyRemoteMedia
    {
        public int $dnsQueries = 0;

        public function __construct(private readonly ClientInterface $fake, private readonly array $resolved) {}

        protected function resolveAddresses(string $host): array
        {
            $this->dnsQueries++;

            return $this->resolved;
        }

        protected function client(): ClientInterface
        {
            return $this->fake;
        }
    };
}

it('pins the validated public IP, keeps TLS verification and disallows proxy, redirects and implicit decoding', function (): void {
    $mock = new MockHandler([new Response(200, [], 'image'), new Response(200, [], 'second')]);
    $remote = legacyRemoteClient($mock, ['2606:4700:4700::1111']);
    expect($remote->fetch('https://garage.example.com/items/a.png', 'https://garage.example.com'))->toBe('image')
        ->and($remote->fetch('https://garage.example.com/items/b.png', 'https://garage.example.com'))->toBe('second')
        ->and($remote->dnsQueries)->toBe(1);
    $options = $mock->getLastOptions();
    expect($options['curl'][CURLOPT_RESOLVE])->toBe(['garage.example.com:443:[2606:4700:4700::1111]'])
        ->and($options['allow_redirects'])->toBeFalse()
        ->and($options['verify'])->toBeTrue()
        ->and($options['proxy'])->toBe('')
        ->and($options['protocols'])->toBe(['https'])
        ->and($options['decode_content'])->toBeFalse()
        ->and($options['timeout'])->toBe(8)
        ->and($options['connect_timeout'])->toBe(3);
});

it('rejects mixed or private DNS answers and unapproved origins without issuing a request', function (): void {
    foreach ([['127.0.0.1'], ['1.1.1.1', '192.168.2.1'], ['::1'], []] as $addresses) {
        $mock = new MockHandler([new Response(200, [], 'never')]);
        $remote = legacyRemoteClient($mock, $addresses);
        expect($remote->fetch('https://garage.example.com/a.png', 'https://garage.example.com'))->toBeNull()
            ->and($mock->getLastRequest())->toBeNull();
    }
    $mock = new MockHandler([new Response(200, [], 'never')]);
    $remote = legacyRemoteClient($mock, ['1.1.1.1']);
    expect($remote->fetch('https://other.example.com/a.png', 'https://garage.example.com'))->toBeNull()
        ->and($remote->dnsQueries)->toBe(0);
});

it('rejects redirects, advertised oversized responses and bodies exceeding the streaming limit', function (): void {
    $mock = new MockHandler([
        new Response(302, ['Location' => 'https://localhost/private']),
        new Response(200, ['Content-Length' => (string) (LegacyRemoteMedia::MAX_BYTES + 1)], 'tiny'),
        new Response(200, [], str_repeat('a', LegacyRemoteMedia::MAX_BYTES + 1)),
        new Response(200, [], str_repeat('b', LegacyRemoteMedia::MAX_BYTES)),
    ]);
    $remote = legacyRemoteClient($mock, ['1.1.1.1']);
    for ($i = 0; $i < 3; $i++) {
        expect($remote->fetch('https://garage.example.com/a.png', 'https://garage.example.com'))->toBeNull();
    }
    expect(strlen($remote->fetch('https://garage.example.com/a.png', 'https://garage.example.com') ?? ''))->toBe(LegacyRemoteMedia::MAX_BYTES);
});
