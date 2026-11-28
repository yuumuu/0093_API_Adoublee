<?php

use App\Services\ShareService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::public')] #[Title('Laporan Publik — Adoublee')] class extends Component {
    public array $payload = [];

    public function mount(string $token, ShareService $shareService): void
    {
        $this->payload = $shareService->publicShow($token);
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-800">
        <flux:text class="text-xs font-medium">Laporan Publik Adoublee</flux:text>
        <flux:heading size="xl">{{ $payload['report']['title'] ?? 'Laporan Duplikasi' }}</flux:heading>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:text class="text-xs">Grup Duplikat</flux:text>
            <div class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($payload['report']['duplicate_group_count'] ?? 0) }}</div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:text class="text-xs">Baris Terdampak</flux:text>
            <div class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($payload['report']['affected_row_count'] ?? 0) }}</div>
        </div>
    </div>

    @if(! empty($payload['report']['summary']))
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">Ringkasan AI</flux:heading>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $payload['report']['summary'] }}</p>
        </div>
    @endif

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
            <flux:heading size="lg">Grup Duplikat</flux:heading>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-800 dark:text-zinc-300">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nilai Kunci</th>
                        <th class="px-5 py-3 font-medium">Jumlah</th>
                        <th class="px-5 py-3 font-medium">Nomor Baris</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse($payload['groups'] ?? [] as $group)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $group['key_value'] }}</td>
                            <td class="px-5 py-3 tabular-nums">{{ $group['row_count'] }}</td>
                            <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ implode(', ', $group['row_numbers'] ?? []) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-zinc-500">Tidak ada grup duplikat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
