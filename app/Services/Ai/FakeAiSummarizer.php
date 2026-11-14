<?php

namespace App\Services\Ai;

use App\Contracts\AiSummarizer;

class FakeAiSummarizer implements AiSummarizer
{
    /**
     * @var array<string,mixed>|null Fixed result to return (for tests).
     */
    public ?array $result = null;

    /**
     * @var bool Should the call throw an exception?
     */
    public bool $shouldThrow = false;

    /**
     * @var string|null Exception message when shouldThrow is true.
     */
    public ?string $throwMessage = 'AI service unavailable';

    public function summarize(array $stats, array $config, array $samples): array
    {
        if ($this->shouldThrow) {
            throw new \RuntimeException($this->throwMessage ?? 'AI service unavailable');
        }

        $duplicateGroupCount = (int) ($stats['duplicate_group_count'] ?? 0);
        $affectedRowCount = (int) ($stats['affected_row_count'] ?? 0);

        if ($this->result !== null) {
            return $this->result;
        }

        return [
            'summary' => "Ditemukan {$duplicateGroupCount} kelompok duplikasi yang melibatkan {$affectedRowCount} baris. (ringkasan tiruan)",
            'model' => 'fake-ai-model',
            'error' => null,
        ];
    }
}
