<?php

namespace App\Jobs;

use App\Models\Analysis;
use App\Models\Report;
use App\Services\AnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAnalysis implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 5000; // ms

    public function __construct(public int $analysisId) {}

    public function handle(AnalysisService $analysisService): void
    {
        $analysis = Analysis::find($this->analysisId);

        if (! $analysis) {
            return;
        }

        try {
            $analysisService->process($analysis);
        } catch (\Throwable $e) {
            Log::error('ProcessAnalysis failed', [
                'analysis_id' => $this->analysisId,
                'error' => $e->getMessage(),
            ]);

            $analysis->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }
}
