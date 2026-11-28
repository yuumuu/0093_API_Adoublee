<?php

use App\Models\Report;
use App\Models\Share;
use App\Services\ShareService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Shares — Adoublee')] class extends Component {
    use WithPagination;

    public ?int $reportId = null;
    public int $expiresInDays = 7;
    public ?string $createdShareUrl = null;

    #[Computed]
    public function reports()
    {
        return Report::where('user_id', Auth::id())->latest()->get();
    }

    #[Computed]
    public function shares()
    {
        return Share::where('user_id', Auth::id())
            ->with('report')
            ->latest()
            ->paginate(10);
    }

    public function createShare(ShareService $shareService): void
    {
        $this->validate([
            'reportId' => ['required', 'integer'],
            'expiresInDays' => ['required', 'integer', 'in:1,7,30'],
        ]);

        $result = $shareService->store(Auth::user(), [
            'report_id' => $this->reportId,
            'expires_in_days' => $this->expiresInDays,
        ]);

        $this->createdShareUrl = route('public.share', ['token' => $result['token']]);
        unset($this->shares);
        Flux::toast(variant: 'success', text: 'Tautan berbagi dibuat. Salin URL sebelum menutup.');
    }

    public function revokeShare(int $id, ShareService $shareService): void
    {
        $share = Share::where('user_id', Auth::id())->findOrFail($id);
        $shareService->revoke($share);
        unset($this->shares);
        Flux::toast(variant: 'success', text: 'Tautan berbagi dicabut.');
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Shares</flux:heading>
        <flux:text class="mt-1">Buat tautan publik baca-saja untuk laporan. Token asli hanya ditampilkan satu kali saat dibuat.</flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="createShare" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <flux:select wire:model="reportId" label="Pilih Laporan">
                    <option value="">-- Pilih Laporan --</option>
                    @foreach($this->reports as $report)
                        <option value="{{ $report->id }}">{{ $report->title }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="w-full sm:w-48">
                <flux:select wire:model="expiresInDays" label="Masa Berlaku">
                    <option value="1">1 Hari</option>
                    <option value="7">7 Hari</option>
                    <option value="30">30 Hari</option>
                </flux:select>
            </div>

            <flux:button type="submit" variant="primary">Buat Tautan</flux:button>
        </form>

        @if($createdShareUrl)
            <div x-data="{ copied: false }" class="mt-4 flex flex-col gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-900/50 dark:bg-emerald-950/30">
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-medium text-emerald-800 dark:text-emerald-300">Tautan Publik (salin sekarang, tidak ditampilkan lagi):</div>
                    <div class="mt-1 break-all font-mono text-sm text-zinc-900 dark:text-zinc-100">{{ $createdShareUrl }}</div>
                </div>
                <flux:button
                    type="button"
                    size="sm"
                    variant="filled"
                    x-on:click="navigator.clipboard.writeText('{{ $createdShareUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                >
                    <span x-show="!copied">Salin URL</span>
                    <span x-show="copied" x-cloak>Tersalin!</span>
                </flux:button>
            </div>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <flux:heading size="lg">Daftar Tautan Berbagi</flux:heading>
        </div>

        @if($this->shares->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada tautan berbagi.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Laporan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium">Kedaluwarsa</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->shares as $share)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $share->report?->title ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    @if($share->isRevoked())
                                        <flux:badge size="sm" color="red">revoked</flux:badge>
                                    @elseif($share->isExpired())
                                        <flux:badge size="sm" color="amber">expired</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="green">active</flux:badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $share->expires_at?->format('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if($share->isActive())
                                        <flux:button size="xs" variant="danger" wire:click="revokeShare({{ $share->id }})" wire:confirm="Cabut tautan berbagi ini?">
                                            Revoke
                                        </flux:button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->shares->links() }}
            </div>
        @endif
    </div>
</div>
