<?php

use App\Models\Report;
use App\Services\ReportService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Detail Laporan — Adoublee')] class extends Component {
    use WithPagination;

    public Report $report;
    public string $titleInput = '';

    public function mount(Report $report): void
    {
        $user = Auth::user();
        if ($report->user_id !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }

        $this->report = $report;
        $this->titleInput = $report->title;
    }

    #[Computed]
    public function groups()
    {
        return $this->report->groups()->orderBy('id')->paginate(15);
    }

    public function updateTitle(ReportService $reportService): void
    {
        $this->validate([
            'titleInput' => ['required', 'string', 'max:255'],
        ]);

        $this->report = $reportService->update($this->report, ['title' => $this->titleInput]);
        Flux::toast(variant: 'success', text: 'Judul laporan diperbarui.');
    }

    public function exportCsv(ReportService $reportService): StreamedResponse
    {
        $csv = $reportService->export($this->report, 'csv');
        $fileName = 'laporan_'.$this->report->id.'.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:link :href="route('reports.index')" class="text-sm" wire:navigate>&larr; Kembali ke Reports</flux:link>
            <flux:heading size="xl" class="mt-2">{{ $report->title }}</flux:heading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button variant="filled" icon="arrow-down-tray" wire:click="exportCsv">
                Ekspor CSV
            </flux:button>
            <flux:button variant="primary" icon="share" :href="route('shares.index')" wire:navigate>
                Bagikan
            </flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs">Grup Duplikat</flux:text>
            <div class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($report->duplicate_group_count) }}</div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs">Baris Terdampak</flux:text>
            <div class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($report->affected_row_count) }}</div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:text class="text-xs">Model AI</flux:text>
            <div class="mt-1 text-base font-medium">{{ $report->ai_model ?? 'Tidak digunakan' }}</div>
        </div>
    </div>

    @if($report->summary)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg">Ringkasan AI</flux:heading>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $report->summary }}</p>
        </div>
    @endif

    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="updateTitle" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <flux:input wire:model="titleInput" label="Ubah Judul Laporan" />
            </div>
            <flux:button type="submit" variant="filled">Simpan Judul</flux:button>
        </form>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <flux:heading size="lg">Grup Duplikat</flux:heading>
        </div>

        @if($this->groups->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Tidak ada grup duplikat yang ditemukan.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nilai Kunci</th>
                            <th class="px-5 py-3 font-medium">Jumlah Baris</th>
                            <th class="px-5 py-3 font-medium">Nomor Baris (1-based)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->groups as $group)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $group->key_value }}</td>
                                <td class="px-5 py-3 tabular-nums">{{ $group->row_count }}</td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ implode(', ', $group->row_numbers ?? []) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->groups->links() }}
            </div>
        @endif
    </div>
</div>
