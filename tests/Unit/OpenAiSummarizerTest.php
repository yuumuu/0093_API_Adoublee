<?php

use App\Services\Ai\OpenAiSummarizer;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

it('parses AI summary response successfully', function () {
    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'model' => 'gemini-2.5-flash',
            'choices' => [
                ['message' => ['content' => 'Ditemukan 1 grup duplikat pada kolom email.']],
            ],
        ])),
    ]);

    $summarizer = new OpenAiSummarizer(
        new Client(['handler' => HandlerStack::create($mock)]),
        'https://example.test/v1',
        'secret',
        'gemini-2.5-flash',
        10,
        1,
    );

    $result = $summarizer->summarize(
        ['total_rows' => 3, 'duplicate_group_count' => 1, 'affected_row_count' => 2],
        ['key_columns' => ['email'], 'normalize_case' => true, 'normalize_trim' => true],
        [['email', 'name'], ['a@b.com', 'A']],
    );

    expect($result['error'])->toBeNull()
        ->and($result['model'])->toBe('gemini-2.5-flash')
        ->and($result['summary'])->toBe('Ditemukan 1 grup duplikat pada kolom email.');
});

it('retries once after a 503 response and succeeds on the second attempt', function () {
    $mock = new MockHandler([
        new Response(503, [], 'Service Unavailable'),
        new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'model' => 'gpt-4o-mini',
            'choices' => [
                ['message' => ['content' => 'Ringkasan berhasil setelah retry.']],
            ],
        ])),
    ]);

    $summarizer = new OpenAiSummarizer(
        new Client(['handler' => HandlerStack::create($mock)]),
        'https://example.test/v1',
        'secret',
        'gpt-4o-mini',
        10,
        1,
    );

    $result = $summarizer->summarize(
        ['total_rows' => 2, 'duplicate_group_count' => 0, 'affected_row_count' => 0],
        ['key_columns' => ['email'], 'normalize_case' => true, 'normalize_trim' => true],
        [],
    );

    expect($result['error'])->toBeNull()
        ->and($result['summary'])->toBe('Ringkasan berhasil setelah retry.');
});

it('returns clean error payload when all retry attempts fail', function () {
    $mock = new MockHandler([
        new Response(500, [], 'Internal Server Error'),
        new Response(502, [], 'Bad Gateway'),
    ]);

    $summarizer = new OpenAiSummarizer(
        new Client(['handler' => HandlerStack::create($mock)]),
        'https://example.test/v1',
        'secret',
        'gpt-4o-mini',
        10,
        1,
    );

    $result = $summarizer->summarize(
        ['total_rows' => 2, 'duplicate_group_count' => 1, 'affected_row_count' => 2],
        ['key_columns' => ['email'], 'normalize_case' => true, 'normalize_trim' => true],
        [],
    );

    expect($result['summary'])->toBeNull()
        ->and($result['model'])->toBeNull()
        ->and($result['error'])->toContain('502');
});
