<?php

namespace App\Jobs;

use App\Models\Analysis;
use App\Services\AnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DetectDuplicates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $backoff = 5;

    public function __construct(public int $analysisId) {}

    public function handle(AnalysisService $analysisService): void
    {
        $analysis = Analysis::find($this->analysisId);

        if (! $analysis) {
            return;
        }

        try {
            $analysisService->detectDuplicates($analysis, dispatchSummary: true);
        } catch (\Throwable $e) {
            Log::error('DetectDuplicates failed', [
                'analysis_id' => $this->analysisId,
                'error' => $e->getMessage(),
            ]);

            $analysis->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            $isSync = ($this->job?->getConnectionName() === 'sync') || config('queue.default') === 'sync';

            if (! $isSync) {
                throw $e;
            }
        }
    }
}
