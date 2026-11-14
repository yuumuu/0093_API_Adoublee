<?php

namespace App\Services\Ai;

use App\Contracts\AiSummarizer;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use RuntimeException;

class OpenAiSummarizer implements AiSummarizer
{
    protected Client $http;
    protected string $baseUrl;
    protected string $apiKey;
    protected string $model;
    protected int $timeout;

    public function __construct(
        Client $http,
        string $baseUrl,
        string $apiKey,
        string $model,
        int $timeout = 30,
    ) {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->timeout = $timeout;
    }

    public function summarize(array $stats, array $config, array $samples): array
    {
        $prompt = $this->buildPrompt($stats, $config, $samples);

        try {
            $response = $this->http->post($this->baseUrl.'/chat/completions', [
                'timeout' => $this->timeout,
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Anda adalah asisten analis data yang membantu meringkas hasil deteksi duplikasi data tabular. Jawab dalam Bahasa Indonesia, ringkas, dan informatif.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 500,
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);
            $summary = $body['choices'][0]['message']['content'] ?? null;
            $model = $body['model'] ?? $this->model;

            return ['summary' => $summary, 'model' => $model, 'error' => null];
        } catch (RequestException $e) {
            return ['summary' => null, 'model' => null, 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            return ['summary' => null, 'model' => null, 'error' => $e->getMessage()];
        }
    }

    protected function buildPrompt(array $stats, array $config, array $samples): string
    {
        $lines = [
            'Berikut adalah statistik deteksi duplikasi data:',
            '- Total baris: '.($stats['total_rows'] ?? 0),
            '- Jumlah kelompok duplikat: '.($stats['duplicate_group_count'] ?? 0),
            '- Jumlah baris terdampak: '.($stats['affected_row_count'] ?? 0),
            '- Kolom kunci: '.implode(', ', $config['key_columns'] ?? []),
            '- Normalisasi huruf kecil: '.($config['normalize_case'] ? 'ya' : 'tidak'),
            '- Normalisasi trim: '.($config['normalize_trim'] ? 'ya' : 'tidak'),
            '',
            'Sampel baris (maksimal 20):',
        ];

        foreach ($samples as $index => $row) {
            $lines[] = 'Baris '.($index + 1).': '.json_encode($row, JSON_UNESCAPED_UNICODE);
        }

        $lines[] = '';
        $lines[] = 'Tuliskan ringkasan singkat dalam Bahasa Indonesia tentang hasil deteksi duplikasi ini, termasuk pola duplikasi yang terlihat dari sampel.';

        return implode("\n", $lines);
    }
}
