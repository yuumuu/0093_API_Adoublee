<?php

use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\Share;
use App\Models\Source;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard — Adoublee')] class extends Component {
    #[Computed]
    public function stats(): array
    {
        $userId = Auth::id();

        return [
            'sources' => Source::where('user_id', $userId)->count(),
            'configs' => Config::where('user_id', $userId)->count(),
            'analyses' => Analysis::where('user_id', $userId)->visible()->count(),
            'reports' => Report::where('user_id', $userId)->count(),
            'shares' => Share::where('user_id', $userId)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->count(),
        ];
    }

    #[Computed]
    public function recentAnalyses()
    {
        return Analysis::where('user_id', Auth::id())
            ->visible()
            ->with(['source', 'config', 'report'])
            ->latest()
            ->limit(6)
            ->get();
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Dashboard</flux:heading>
            <flux:text class="mt-1">Ringkasan sumber data, konfigurasi, dan analisis duplikasi terbaru.</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button :href="route('sources.index')" variant="filled" icon="document-arrow-up" wire:navigate>
                Unggah Sumber
            </flux:button>
            <flux:button :href="route('analyses.index')" variant="primary" icon="play" wire:navigate>
                Jalankan Analisis
            </flux:button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <a href="{{ route('sources.index') }}" wire:navigate class="rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
            <flux:text class="text-xs font-medium">Sources</flux:text>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $this->stats['sources'] }}</div>
        </a>

        <a href="{{ route('configs.index') }}" wire:navigate class="rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
            <flux:text class="text-xs font-medium">Configs</flux:text>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $this->stats['configs'] }}</div>
        </a>

        <a href="{{ route('analyses.index') }}" wire:navigate class="rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
            <flux:text class="text-xs font-medium">Analyses</flux:text>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $this->stats['analyses'] }}</div>
        </a>

        <a href="{{ route('reports.index') }}" wire:navigate class="rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
            <flux:text class="text-xs font-medium">Reports</flux:text>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $this->stats['reports'] }}</div>
        </a>

        <a href="{{ route('shares.index') }}" wire:navigate class="col-span-2 rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-400 lg:col-span-1 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
            <flux:text class="text-xs font-medium">Active Shares</flux:text>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $this->stats['shares'] }}</div>
        </a>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <flux:heading size="lg">Analisis Terbaru</flux:heading>
            <flux:link :href="route('analyses.index')" class="text-sm" wire:navigate>Lihat semua</flux:link>
        </div>

        @if($this->recentAnalyses->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada analisis. Mulai dengan mengunggah berkas CSV/XLSX dan membuat konfigurasi.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Label</th>
                            <th class="px-5 py-3 font-medium">Sumber</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium">Dibuat</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->recentAnalyses as $analysis)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $analysis->label }}
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">
                                    {{ $analysis->source?->name ?? '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    @php
                                        $badgeColor = match($analysis->status) {
                                            'done' => 'green',
                                            'failed' => 'red',
                                            'processing' => 'amber',
                                            default => 'zinc',
                                        };
                                    @endphp
                                    <flux:badge :color="$badgeColor" size="sm">{{ $analysis->status }}</flux:badge>
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">
                                    {{ $analysis->created_at?->diffForHumans() }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if($analysis->report)
                                            <flux:button size="xs" variant="filled" :href="route('reports.show', $analysis->report)" wire:navigate>
                                                Laporan
                                            </flux:button>
                                        @endif
                                        <flux:button size="xs" variant="ghost" :href="route('analyses.show', $analysis)" wire:navigate>
                                            Detail
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
