<?php

use App\Models\Analysis;
use App\Models\Report;
use App\Models\Share;
use App\Models\Source;
use App\Models\User;
use App\Services\AnalysisService;
use App\Services\ReportService;
use App\Services\ShareService;
use App\Services\SourceService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Admin Resources — Adoublee')] class extends Component {
    use WithPagination;

    public string $tab = 'sources';
    public string $userIdFilter = '';

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function updatedUserIdFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function usersList()
    {
        return User::orderBy('name')->get(['id', 'name', 'email']);
    }

    #[Computed]
    public function items()
    {
        $uid = $this->userIdFilter !== '' ? (int) $this->userIdFilter : null;

        return match ($this->tab) {
            'analyses' => Analysis::with(['user', 'source'])->when($uid, fn ($q) => $q->where('user_id', $uid))->latest()->paginate(12),
            'reports' => Report::with('user')->when($uid, fn ($q) => $q->where('user_id', $uid))->latest()->paginate(12),
            'shares' => Share::with(['user', 'report'])->when($uid, fn ($q) => $q->where('user_id', $uid))->latest()->paginate(12),
            default => Source::with('user')->when($uid, fn ($q) => $q->where('user_id', $uid))->latest()->paginate(12),
        };
    }

    public function deleteItem(int $id, SourceService $sourceService, AnalysisService $analysisService, ReportService $reportService): void
    {
        try {
            match ($this->tab) {
                'analyses' => $analysisService->destroy(Auth::user(), Analysis::findOrFail($id)),
                'reports' => $reportService->destroy(Report::findOrFail($id)),
                'shares' => Share::findOrFail($id)->delete(),
                default => $sourceService->destroy(Source::findOrFail($id)),
            };

            unset($this->items);
            Flux::toast(variant: 'success', text: 'Item berhasil dihapus.');
        } catch (\Throwable $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage() ?: 'Gagal menghapus item.');
        }
    }

    public function revokeShare(int $id, ShareService $shareService): void
    {
        $share = Share::findOrFail($id);
        $shareService->revoke($share);
        unset($this->items);
        Flux::toast(variant: 'success', text: 'Share dicabut.');
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Monitoring Resources (Admin)</flux:heading>
            <flux:text class="mt-1">Pantau dan kelola Sources, Analyses, Reports, serta Shares lintas pengguna.</flux:text>
        </div>

        <div class="w-full sm:w-64">
            <flux:select wire:model.live="userIdFilter">
                <option value="">Semua Pengguna</option>
                @foreach($this->usersList as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach(['sources' => 'Sources', 'analyses' => 'Analyses', 'reports' => 'Reports', 'shares' => 'Shares'] as $key => $label)
            <flux:button size="sm" :variant="$tab === $key ? 'primary' : 'filled'" wire:click="$set('tab', '{{ $key }}')">
                {{ $label }}
            </flux:button>
        @endforeach
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        @if($this->items->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Tidak ada data pada tab ini.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">ID</th>
                            <th class="px-5 py-3 font-medium">Pemilik</th>
                            <th class="px-5 py-3 font-medium">Ringkasan</th>
                            <th class="px-5 py-3 font-medium">Dibuat</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->items as $item)
                            <tr>
                                <td class="px-5 py-3 tabular-nums text-zinc-600 dark:text-zinc-300">#{{ $item->id }}</td>
                                <td class="px-5 py-3 text-zinc-900 dark:text-zinc-100">{{ $item->user?->email ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    @if($tab === 'sources')
                                        <span class="font-medium">{{ $item->name }}</span>
                                        <flux:badge size="sm" color="zinc" class="ml-1">{{ $item->type }}</flux:badge>
                                    @elseif($tab === 'analyses')
                                        <span class="font-medium">{{ $item->label }}</span>
                                        <flux:badge size="sm" color="zinc" class="ml-1">{{ $item->status }}</flux:badge>
                                    @elseif($tab === 'reports')
                                        <span class="font-medium">{{ $item->title }}</span>
                                        <span class="text-xs text-zinc-500">({{ $item->duplicate_group_count }} grup)</span>
                                    @else
                                        <span class="font-medium">{{ $item->report?->title ?? 'Report #'.$item->report_id }}</span>
                                        <flux:badge size="sm" :color="$item->isActive() ? 'green' : 'red'" class="ml-1">
                                            {{ $item->isActive() ? 'active' : 'inactive' }}
                                        </flux:badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $item->created_at?->format('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if($tab === 'shares' && $item->isActive())
                                            <flux:button size="xs" variant="filled" wire:click="revokeShare({{ $item->id }})">Revoke</flux:button>
                                        @endif
                                        <flux:button size="xs" variant="danger" wire:click="deleteItem({{ $item->id }})" wire:confirm="Hapus item ini?">Hapus</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->items->links() }}
            </div>
        @endif
    </div>
</div>
