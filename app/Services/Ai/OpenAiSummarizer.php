<?php

namespace App\Services\Ai;

use App\Contracts\AiSummarizer;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ResponseException;

class OpenAiSummarizer implements AiSummarizer
{
    protected Client $http;

    protected string $baseUrl;

    protected string $apiKey;

    protected string $model;

    protected int $timeout;

    protected int $maxRetries;

    public function __construct(
        Client $http,
        string $baseUrl,
        string $apiKey,
        string $model,
        int $timeout = 30,
        int $maxRetries = 1,
    ) {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->timeout = $timeout;
        $this->maxRetries = max(0, $maxRetries);
    }

    /**
     * @param  array<string, mixed>  $stats
     * @param  array<string, mixed>  $config
     * @param  array<int, array<int, string>>  $samples
     * @return array{summary: ?string, model: ?string, error: ?string}
     */
    public function summarize(array $stats, array $config, array $samples): array
    {
        $prompt = $this->buildPrompt($stats, $config, $samples);
        $attempts = $this->maxRetries + 1;
        $lastError = 'AI request failed.';

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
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
                        'max_tokens' => 2048,
                    ],
                ]);

                $body = json_decode((string) $response->getBody(), true);
                $summary = $body['choices'][0]['message']['content'] ?? null;
                $model = $body['model'] ?? $this->model;

                return ['summary' => $summary, 'model' => $model, 'error' => null];
            } catch (RequestException $e) {
                $lastError = $e->getMessage();
                $statusCode = $e instanceof ResponseException ? $e->getResponse()->getStatusCode() : null;
                $isRetryable = $statusCode === null || $statusCode === 429 || $statusCode >= 500;

                if ($attempt < $attempts && $isRetryable) {
                    continue;
                }

                return ['summary' => null, 'model' => null, 'error' => $lastError];
            } catch (\Throwable $e) {
                return ['summary' => null, 'model' => null, 'error' => $e->getMessage()];
            }
        }

        return ['summary' => null, 'model' => null, 'error' => $lastError];
    }

    /**
     * @param  array<string, mixed>  $stats
     * @param  array<string, mixed>  $config
     * @param  array<int, array<int, string>>  $samples
     */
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
        ];

        $topGroups = $stats['top_duplicate_groups'] ?? [];
        if (! empty($topGroups)) {
            $lines[] = '';
            $lines[] = 'Kelompok duplikat teratas:';
            foreach ($topGroups as $index => $group) {
                $rowNumbers = implode(', ', $group['row_numbers'] ?? []);
                $lines[] = ($index + 1).'. "'.($group['key_value'] ?? '').'" ('.($group['row_count'] ?? 0).' baris, nomor baris: '.$rowNumbers.')';
            }
        }

        $lines[] = '';
        $lines[] = 'Sampel baris (maksimal 20):';

        foreach ($samples as $index => $row) {
            $lines[] = 'Baris '.($index + 1).': '.json_encode($row, JSON_UNESCAPED_UNICODE);
        }

        $lines[] = '';
        $lines[] = 'Tuliskan ringkasan singkat dan padat (3-5 poin) dalam Bahasa Indonesia yang langsung menyebut temuan kelompok duplikat nyata (jika ada) beserta nomor barisnya, kemungkinan penyebab, dan saran tindak lanjut. Hindari pengulangan bertele-tele.';

        return implode("\n", $lines);
    }
}
