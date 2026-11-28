<?php

use App\Services\AuditService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Audit Logs — Adoublee')] class extends Component {
    use WithPagination;

    public string $actionFilter = '';

    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function logs()
    {
        return app(AuditService::class)
            ->index(['action' => $this->actionFilter])
            ->paginate(20);
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Audit Logs</flux:heading>
            <flux:text class="mt-1">Catatan aktivitas pengguna dan percobaan login.</flux:text>
        </div>

        <div class="w-full sm:w-64">
            <flux:input wire:model.live.debounce.300ms="actionFilter" placeholder="Filter action (mis. login.failed)..." icon="magnifying-glass" />
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @if($this->logs->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada catatan audit.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Waktu</th>
                            <th class="px-5 py-3 font-medium">Aktor</th>
                            <th class="px-5 py-3 font-medium">Aksi</th>
                            <th class="px-5 py-3 font-medium">Target</th>
                            <th class="px-5 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->logs as $log)
                            <tr>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $log->actor?->email ?? 'Guest / System' }}</td>
                                <td class="px-5 py-3"><flux:badge size="sm" color="zinc">{{ $log->action }}</flux:badge></td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ class_basename($log->target_type) }} #{{ $log->target_id }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $log->ip ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->logs->links() }}
            </div>
        @endif
    </div>
</div>
