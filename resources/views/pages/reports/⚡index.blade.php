<?php

use App\Models\Report;
use App\Services\ReportService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Reports — Adoublee')] class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function reports()
    {
        return Report::where('user_id', Auth::id())
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->latest()
            ->paginate(10);
    }

    public function deleteReport(int $id, ReportService $reportService): void
    {
        $report = Report::where('user_id', Auth::id())->findOrFail($id);
        $reportService->destroy($report);
        unset($this->reports);
        Flux::toast(variant: 'success', text: 'Laporan dihapus.');
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Reports</flux:heading>
            <flux:text class="mt-1">Daftar laporan hasil deteksi duplikasi beserta ringkasan AI.</flux:text>
        </div>
        <div class="w-full sm:w-64">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari judul laporan..." icon="magnifying-glass" />
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @if($this->reports->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada laporan. Jalankan analisis terlebih dahulu.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Judul</th>
                            <th class="px-5 py-3 font-medium">Grup Duplikat</th>
                            <th class="px-5 py-3 font-medium">Baris Terdampak</th>
                            <th class="px-5 py-3 font-medium">Model AI</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->reports as $report)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $report->title }}</td>
                                <td class="px-5 py-3 tabular-nums">{{ number_format($report->duplicate_group_count) }}</td>
                                <td class="px-5 py-3 tabular-nums">{{ number_format($report->affected_row_count) }}</td>
                                <td class="px-5 py-3">
                                    <flux:badge size="sm" color="zinc">{{ $report->ai_model ?? 'tanpa AI' }}</flux:badge>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <flux:button size="xs" variant="primary" :href="route('reports.show', $report)" wire:navigate>Buka</flux:button>
                                        <flux:button size="xs" variant="danger" wire:click="deleteReport({{ $report->id }})" wire:confirm="Hapus laporan ini?">Hapus</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->reports->links() }}
            </div>
        @endif
    </div>
</div>
