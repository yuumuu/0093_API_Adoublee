<?php

use App\Models\Analysis;
use App\Services\AnalysisService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Analisis — Adoublee')] class extends Component {
    public Analysis $analysis;

    public function mount(Analysis $analysis): void
    {
        $user = Auth::user();
        if ($analysis->user_id !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }

        $this->analysis = $analysis->load(['source', 'config', 'report']);
    }

    public function retry(AnalysisService $analysisService): void
    {
        $this->analysis = $analysisService->retry(Auth::user(), $this->analysis)->load(['source', 'config', 'report']);
        Flux::toast(variant: 'success', text: 'Analisis diantrekan ulang.');
    }

    public function refreshStatus(): void
    {
        $this->analysis->refresh()->load(['source', 'config', 'report']);
    }
}; ?>

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6" @if(in_array($analysis->status, ['queued', 'processing'], true)) wire:poll.3s="refreshStatus" @endif>
    <div class="flex items-center justify-between">
        <div>
            <flux:link :href="route('analyses.index')" class="text-sm" wire:navigate>&larr; Kembali ke Analyses</flux:link>
            <flux:heading size="xl" class="mt-2">{{ $analysis->label }}</flux:heading>
        </div>

        <div class="flex items-center gap-2">
            @if($analysis->status === 'failed')
                <flux:button variant="primary" wire:click="retry">Retry Analisis</flux:button>
            @endif
            @if($analysis->report)
                <flux:button variant="primary" :href="route('reports.show', $analysis->report)" wire:navigate>Buka Laporan</flux:button>
            @endif
        </div>
    </div>

    <div class="grid gap-4 rounded-xl border border-zinc-200 bg-white p-5 sm:grid-cols-2 dark:border-zinc-700 dark:bg-zinc-900">
        <div>
            <flux:text class="text-xs">Status</flux:text>
            <div class="mt-1">
                <flux:badge size="sm" :color="match($analysis->status) { 'done' => 'green', 'failed' => 'red', 'processing' => 'amber', default => 'zinc' }">
                    {{ $analysis->status }}
                </flux:badge>
            </div>
        </div>
        <div>
            <flux:text class="text-xs">Source</flux:text>
            <div class="mt-1 font-medium text-zinc-900 dark:text-zinc-100">{{ $analysis->source?->name ?? '-' }}</div>
        </div>
        <div>
            <flux:text class="text-xs">Config</flux:text>
            <div class="mt-1 font-medium text-zinc-900 dark:text-zinc-100">{{ $analysis->config?->name ?? '-' }}</div>
        </div>
        <div>
            <flux:text class="text-xs">Waktu Selesai</flux:text>
            <div class="mt-1 text-sm text-zinc-700 dark:text-zinc-300">{{ $analysis->finished_at?->format('d M Y H:i:s') ?? '-' }}</div>
        </div>

        @if($analysis->error_message)
            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 sm:col-span-2 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300">
                <strong>Catatan / Error:</strong> {{ $analysis->error_message }}
            </div>
        @endif
    </div>
</div>
