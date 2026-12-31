<?php

use App\Jobs\DetectDuplicates;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Source;
use App\Services\AnalysisService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Analyses — Adoublee')] class extends Component {
    use WithPagination;

    public ?int $sourceId = null;
    public ?int $configId = null;
    public string $label = '';
    public bool $aiConsent = false;
    public string $statusFilter = '';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function sources()
    {
        return Source::where('user_id', Auth::id())->latest()->get();
    }

    #[Computed]
    public function configs()
    {
        return Config::where('user_id', Auth::id())->latest()->get();
    }

    #[Computed]
    public function analyses()
    {
        return Analysis::where('user_id', Auth::id())
            ->visible()
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->with(['source', 'config', 'report'])
            ->latest()
            ->paginate(10);
    }

    #[Computed]
    public function hasActiveJobs(): bool
    {
        return Analysis::where('user_id', Auth::id())
            ->visible()
            ->queuedOrProcessing()
            ->exists();
    }

    public function runAnalysis(AnalysisService $analysisService): void
    {
        $this->validate([
            'sourceId' => ['required', 'integer'],
            'configId' => ['required', 'integer'],
            'aiConsent' => ['accepted'],
            'label' => ['nullable', 'string', 'max:255'],
        ], [
            'aiConsent.accepted' => 'Persetujuan pengiriman sampel ke AI harus dicentang.',
        ]);

        $analysis = $analysisService->store(Auth::user(), [
            'source_id' => $this->sourceId,
            'config_id' => $this->configId,
            'label' => $this->label ?: null,
        ]);

        DetectDuplicates::dispatch($analysis->id);

        $this->reset(['label', 'aiConsent']);
        unset($this->analyses, $this->hasActiveJobs);
        Flux::toast(variant: 'success', text: 'Analisis berhasil diantrekan.');
    }

    public function retryAnalysis(int $id, AnalysisService $analysisService): void
    {
        $analysis = Analysis::where('user_id', Auth::id())->findOrFail($id);

        try {
            $analysisService->retry(Auth::user(), $analysis);
            unset($this->analyses, $this->hasActiveJobs);
            Flux::toast(variant: 'success', text: 'Analisis diantrekan ulang.');
        } catch (\Throwable $e) {
            Flux::toast(variant: 'danger', text: 'Gagal mengulang analisis.');
        }
    }

    public function deleteAnalysis(int $id, AnalysisService $analysisService): void
    {
        $analysis = Analysis::where('user_id', Auth::id())->findOrFail($id);

        try {
            $analysisService->destroy(Auth::user(), $analysis);
            unset($this->analyses);
            Flux::toast(variant: 'success', text: 'Analisis dihapus.');
        } catch (\Throwable $e) {
            Flux::toast(variant: 'danger', text: 'Analisis sedang diproses dan tidak dapat dihapus.');
        }
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6" @if($this->hasActiveJobs) wire:poll.5s @endif>
    <div>
        <flux:heading size="xl">Analyses</flux:heading>
        <flux:text class="mt-1">Jalankan deteksi duplikasi dari kombinasi Source dan Config, lalu pantau status prosesnya.</flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:heading size="lg" class="mb-4">Analisis Baru</flux:heading>

        @if($this->sources->isEmpty() || $this->configs->isEmpty())
            <div class="flex flex-col gap-3 rounded-lg border border-zinc-200 bg-zinc-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-950">
                <flux:text>
                    @if($this->sources->isEmpty() && $this->configs->isEmpty())
                        Anda perlu mengunggah minimal satu Source dan membuat satu Config sebelum menjalankan analisis.
                    @elseif($this->sources->isEmpty())
                        Anda belum memiliki Source. Unggah berkas atau tautan terlebih dahulu.
                    @else
                        Anda belum memiliki Config. Buat konfigurasi kolom kunci terlebih dahulu.
                    @endif
                </flux:text>
                <div class="flex shrink-0 gap-2">
                    @if($this->sources->isEmpty())
                        <flux:button size="sm" variant="primary" :href="route('sources.index')" wire:navigate>Buat Source</flux:button>
                    @endif
                    @if($this->configs->isEmpty())
                        <flux:button size="sm" variant="primary" :href="route('configs.index')" wire:navigate>Buat Config</flux:button>
                    @endif
                </div>
            </div>
        @else
            <form wire:submit="runAnalysis" class="grid gap-4 md:grid-cols-3">
            <flux:select wire:model="sourceId" label="Source">
                <option value="">-- Pilih Sumber --</option>
                @foreach($this->sources as $source)
                    <option value="{{ $source->id }}">{{ $source->name }} ({{ number_format($source->row_count) }} baris)</option>
                @endforeach
            </flux:select>

            <flux:select wire:model="configId" label="Config">
                <option value="">-- Pilih Konfigurasi --</option>
                @foreach($this->configs as $config)
                    <option value="{{ $config->id }}">{{ $config->name }}</option>
                @endforeach
            </flux:select>

            <flux:input wire:model="label" label="Label (opsional)" placeholder="Otomatis mengikuti nama config" />

            <div class="md:col-span-3">
                <flux:checkbox wire:model="aiConsent" label="Saya menyetujui pengiriman maksimal 20 baris sampel ke Gemini AI untuk ringkasan." />
            </div>

            <div class="md:col-span-3">
                <flux:button type="submit" variant="primary" icon="play">Jalankan Analisis</flux:button>
            </div>
        </form>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
            <flux:heading size="lg">Riwayat Analisis</flux:heading>
            <div class="w-full sm:w-48">
                <flux:select wire:model.live="statusFilter">
                    <option value="">Semua Status</option>
                    <option value="queued">queued</option>
                    <option value="processing">processing</option>
                    <option value="done">done</option>
                    <option value="failed">failed</option>
                </flux:select>
            </div>
        </div>

        @if($this->analyses->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada analisis.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Label</th>
                            <th class="px-5 py-3 font-medium">Source</th>
                            <th class="px-5 py-3 font-medium">Config</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->analyses as $analysis)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $analysis->label }}</td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $analysis->source?->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $analysis->config?->name ?? '-' }}</td>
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
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if($analysis->report)
                                            <flux:button size="xs" variant="primary" :href="route('reports.show', $analysis->report)" wire:navigate>Laporan</flux:button>
                                        @endif
                                        @if($analysis->status === 'failed')
                                            <flux:button size="xs" variant="filled" wire:click="retryAnalysis({{ $analysis->id }})">Retry</flux:button>
                                        @endif
                                        <flux:button size="xs" variant="ghost" :href="route('analyses.show', $analysis)" wire:navigate>Detail</flux:button>
                                        @if($analysis->status !== 'processing')
                                            <flux:button size="xs" variant="danger" wire:click="deleteAnalysis({{ $analysis->id }})" wire:confirm="Hapus analisis ini?">Hapus</flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->analyses->links() }}
            </div>
        @endif
    </div>
</div>
