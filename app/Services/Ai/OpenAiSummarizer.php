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
     * @return array{summary: ?string, verified_groups: array<int, array<string, mixed>>, model: ?string, error: ?string}
     */
    public function summarize(array $stats, array $config, array $samples): array
    {
        $prompt = $this->buildPrompt($stats, $config, $samples);
        $hasCandidates = ! empty($stats['near_duplicate_candidates']);
        $attempts = $this->maxRetries + 1;
        $lastError = 'AI request failed.';

        $systemPrompt = $hasCandidates
            ? 'Anda adalah asisten analis data yang memverifikasi kandidat duplikasi/kemiripan data tabular berdasarkan konteks pengguna dan menyusun ringkasan yang akurat. Jawab HANYA dalam JSON valid tanpa teks tambahan di luar JSON.'
            : 'Anda adalah asisten analis data yang membantu meringkas hasil deteksi duplikasi data tabular. Jawab dalam Bahasa Indonesia, ringkas, dan informatif.';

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
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user', 'content' => $prompt],
                        ],
                        'temperature' => 0.3,
                        'max_tokens' => 8192,
                    ],
                ]);

                $body = json_decode((string) $response->getBody(), true);
                $rawContent = $body['choices'][0]['message']['content'] ?? null;
                $model = $body['model'] ?? $this->model;
                $parsed = $this->parseAiResponse($rawContent);

                return [
                    'summary' => $parsed['summary'],
                    'verified_groups' => $parsed['verified_groups'],
                    'model' => $model,
                    'error' => null,
                ];
            } catch (RequestException $e) {
                $lastError = $e->getMessage();
                $statusCode = $e instanceof ResponseException ? $e->getResponse()->getStatusCode() : null;
                $isRetryable = $statusCode === null || $statusCode === 429 || $statusCode >= 500;

                if ($attempt < $attempts && $isRetryable) {
                    continue;
                }

                return ['summary' => null, 'verified_groups' => [], 'model' => null, 'error' => $lastError];
            } catch (\Throwable $e) {
                return ['summary' => null, 'verified_groups' => [], 'model' => null, 'error' => $e->getMessage()];
            }
        }

        return ['summary' => null, 'verified_groups' => [], 'model' => null, 'error' => $lastError];
    }

    /**
     * @return array{summary: ?string, verified_groups: array<int, array<string, mixed>>}
     */
    protected function parseAiResponse(?string $rawContent): array
    {
        if ($rawContent === null || trim($rawContent) === '') {
            return ['summary' => null, 'verified_groups' => []];
        }

        $cleaned = trim($rawContent);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $cleaned, $matches)) {
            $cleaned = trim($matches[1]);
        }

        $decoded = json_decode($cleaned, true);
        if (is_array($decoded) && isset($decoded['summary']) && is_string($decoded['summary'])) {
            $verifiedGroups = is_array($decoded['verified_groups'] ?? null) ? $decoded['verified_groups'] : [];

            return [
                'summary' => trim($decoded['summary']),
                'verified_groups' => $verifiedGroups,
            ];
        }

        if (str_starts_with($cleaned, '{') && preg_match('/"summary"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/s', $cleaned, $summaryMatch)) {
            $extractedSummary = json_decode('"'.$summaryMatch[1].'"');
            if (is_string($extractedSummary) && trim($extractedSummary) !== '') {
                return [
                    'summary' => trim($extractedSummary),
                    'verified_groups' => [],
                ];
            }
        }

        return [
            'summary' => trim($rawContent),
            'verified_groups' => [],
        ];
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
            '- Total baris data: '.($stats['total_rows'] ?? 0),
            '- Jumlah kelompok duplikat persis (exact): '.($stats['duplicate_group_count'] ?? 0),
            '- Jumlah baris terdampak exact: '.($stats['affected_row_count'] ?? 0),
            '- Kolom kunci: '.implode(', ', $config['key_columns'] ?? []),
            '- Normalisasi huruf kecil: '.($config['normalize_case'] ? 'ya' : 'tidak'),
            '- Normalisasi trim: '.($config['normalize_trim'] ? 'ya' : 'tidak'),
        ];

        $context = trim((string) ($stats['analysis_context'] ?? ''));
        if ($context !== '') {
            $lines[] = '';
            $lines[] = 'Konteks analisis pengguna: '.$context;
        }

        $topGroups = $stats['top_duplicate_groups'] ?? [];
        if (! empty($topGroups)) {
            $lines[] = '';
            $lines[] = 'Kelompok duplikat persis (exact) teratas:';
            foreach ($topGroups as $index => $group) {
                $rowNumbers = implode(', ', $group['row_numbers'] ?? []);
                $lines[] = ($index + 1).'. "'.($group['key_value'] ?? '').'" ('.($group['row_count'] ?? 0).' baris, nomor baris: '.$rowNumbers.')';
            }
        }

        $candidates = $stats['near_duplicate_candidates'] ?? [];
        if (! empty($candidates)) {
            $lines[] = '';
            $lines[] = 'Kandidat kemiripan awal (butuh verifikasi AI):';
            foreach ($candidates as $index => $candidate) {
                $rowNumbers = implode(', ', $candidate['row_numbers'] ?? []);
                $sharedTerms = implode(', ', $candidate['shared_terms'] ?? []);
                $score = $candidate['score'] ?? 0;
                $lines[] = ($index + 1).'. Baris ['.($rowNumbers).'] (skor: '.$score.', kata kunci sama: '.$sharedTerms.')';
            }
        }

        $lines[] = '';
        $lines[] = 'Sampel baris mentah (gunakan nomor baris #N persis seperti tertera):';

        foreach ($samples as $rowNum => $row) {
            $trimmedRow = array_map(function ($cell) {
                $text = (string) $cell;
                if (mb_strlen($text) > 260) {
                    return mb_substr($text, 0, 257).'...';
                }

                return $text;
            }, $row);

            if ((int) $rowNum === 0) {
                $lines[] = 'Header: '.json_encode($trimmedRow, JSON_UNESCAPED_UNICODE);
            } else {
                $lines[] = 'Baris #'.$rowNum.': '.json_encode($trimmedRow, JSON_UNESCAPED_UNICODE);
            }
        }

        $lines[] = '';
        if (! empty($candidates)) {
            $lines[] = 'Tugas Anda:';
            $lines[] = '1. Periksa kandidat kemiripan awal berdasarkan data mentah dan konteks analisis pengguna.';
            $lines[] = '2. Masukkan ke "verified_groups" HANYA kelompok baris yang benar-benar mirip secara makna/topik/tujuan (tolak false positive yang hanya berbagi kata umum/template).';
            $lines[] = '3. Gunakan HANYA nomor baris dari data mentah di atas (jangan mengarang nomor baris). Jangan ulangi kelompok yang sudah ada di duplikat persis (exact).';
            $lines[] = '4. Kembalikan HANYA JSON valid dengan format berikut:';
            $lines[] = '{';
            $lines[] = '  "summary": "Ringkasan Markdown 3-5 poin dalam Bahasa Indonesia yang menyebut temuan duplikat persis (jika ada), temuan kemiripan terverifikasi beserta nomor barisnya, kemungkinan penyebab, dan saran tindak lanjut sesuai konteks.",';
            $lines[] = '  "verified_groups": [';
            $lines[] = '    {';
            $lines[] = '      "label": "Tema/judul singkat kelompok mirip",';
            $lines[] = '      "row_numbers": [32, 75],';
            $lines[] = '      "reason": "Alasan singkat 1 kalimat kenapa baris-baris ini mirip sesuai konteks."';
            $lines[] = '    }';
            $lines[] = '  ]';
            $lines[] = '}';
        } else {
            $lines[] = 'Tuliskan ringkasan singkat dan padat (3-5 poin) dalam Bahasa Indonesia yang langsung menyebut temuan kelompok duplikat nyata (jika ada) beserta nomor barisnya, kemungkinan penyebab, dan saran tindak lanjut'.($context !== '' ? ' sesuai konteks analisis pengguna.' : '.').' Hindari pengulangan bertele-tele.';
        }

        return implode("\n", $lines);
    }
}
