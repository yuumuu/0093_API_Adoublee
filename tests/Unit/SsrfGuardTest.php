<?php

use App\Services\SourceService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

it('rejects non-HTTPS and private/loopback/link-local IPs in SSRF guard', function (string $url) {
    $service = new SourceService(new Client);

    expect(fn () => $service->ensureSsrfSafe($url))
        ->toThrow(RuntimeException::class);
})->with([
    'http scheme' => 'http://example.com/file.csv',
    'loopback' => 'https://127.0.0.1/secret.csv',
    'private 10.x' => 'https://10.0.0.1/internal.csv',
    'metadata 169.254' => 'https://169.254.169.254/latest/meta-data/',
    'private 192.168' => 'https://192.168.1.1/file.csv',
    'ipv6 loopback' => 'https://[::1]/a.csv',
    'ipv6 link-local' => 'https://[fe80::1]/a.csv',
    'ipv6 ula fc00' => 'https://[fc00::1]/a.csv',
    'ipv6 ula fd12' => 'https://[fd12::1]/a.csv',
    'ipv4-mapped loopback' => 'https://[::ffff:127.0.0.1]/a.csv',
    'ipv4-mapped private' => 'https://[::ffff:10.0.0.1]/a.csv',
]);

it('rejects redirects to private IPs', function () {
    $mock = new MockHandler([
        new Response(302, ['Location' => 'https://127.0.0.1/secret.csv']),
    ]);
    $service = new SourceService(new Client(['handler' => HandlerStack::create($mock)]));

    expect(fn () => $service->fetchWithSsrfGuard('https://example.com/start.csv'))
        ->toThrow(RuntimeException::class);
});

it('rejects more than 3 redirects', function () {
    $mock = new MockHandler([
        new Response(302, ['Location' => 'https://example.com/1']),
        new Response(302, ['Location' => 'https://example.com/2']),
        new Response(302, ['Location' => 'https://example.com/3']),
        new Response(302, ['Location' => 'https://example.com/4']),
        new Response(200, [], 'ok'),
    ]);
    $service = new SourceService(new Client(['handler' => HandlerStack::create($mock)]));

    expect(fn () => $service->fetchWithSsrfGuard('https://example.com/start'))
        ->toThrow(RuntimeException::class);
});

it('accepts public HTTPS URL and follows up to 3 redirects', function () {
    $mock = new MockHandler([
        new Response(302, ['Location' => 'https://example.com/final.csv']),
        new Response(200, [], "a,b\n1,2\n"),
    ]);
    $service = new SourceService(new Client(['handler' => HandlerStack::create($mock)]));

    $body = $service->fetchWithSsrfGuard('https://example.com/start.csv');
    expect($body)->toBe("a,b\n1,2\n");
});
