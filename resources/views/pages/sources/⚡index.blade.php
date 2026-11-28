<?php

use App\Models\Source;
use App\Services\SourceService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Sources — Adoublee')] class extends Component {
    use WithFileUploads, WithPagination;

    public string $search = '';
    public string $mode = 'file';
    public $file = null;
    public string $sourceUrl = '';

    public ?int $editingId = null;
    public string $editingName = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function sources()
    {
        return Source::where('user_id', Auth::id())
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->latest()
            ->paginate(10);
    }

    public function createSource(SourceService $sourceService): void
    {
        if ($this->mode === 'file') {
            $this->validate([
                'file' => ['required', 'file', 'max:'.(int) config('adoublee.max_upload_size_kb', 10240)],
            ]);
        } else {
            $this->validate([
                'sourceUrl' => ['required', 'url'],
            ]);
        }

        try {
            $sourceService->store(
                Auth::user(),
                ['source_url' => $this->mode === 'link' ? $this->sourceUrl : null],
                $this->mode === 'file' ? $this->file : null,
            );

            $this->reset(['file', 'sourceUrl']);
            unset($this->sources);
            Flux::toast(variant: 'success', text: 'Sumber data berhasil ditambahkan.');
        } catch (\Throwable $e) {
            $this->addError($this->mode === 'file' ? 'file' : 'sourceUrl', $e->getMessage());
        }
    }

    public function startRename(int $id): void
    {
        $source = Source::where('user_id', Auth::id())->findOrFail($id);
        $this->editingId = $source->id;
        $this->editingName = $source->name;
    }

    public function saveRename(SourceService $sourceService): void
    {
        $this->validate([
            'editingName' => ['required', 'string', 'max:255'],
        ]);

        $source = Source::where('user_id', Auth::id())->findOrFail($this->editingId);
        $sourceService->rename($source, $this->editingName);

        $this->reset(['editingId', 'editingName']);
        unset($this->sources);
        Flux::toast(variant: 'success', text: 'Nama sumber diperbarui.');
    }

    public function deleteSource(int $id, SourceService $sourceService): void
    {
        $source = Source::where('user_id', Auth::id())->findOrFail($id);

        try {
            $sourceService->destroy($source);
            unset($this->sources);
            Flux::toast(variant: 'success', text: 'Sumber berhasil dihapus.');
        } catch (\RuntimeException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());
        }
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Sources</flux:heading>
        <flux:text class="mt-1">Unggah berkas CSV/XLSX (maks. 10 MB, 10.000 baris) atau tautan HTTPS / Google Sheets publik.</flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 flex flex-wrap gap-2">
            <flux:button size="sm" :variant="$mode === 'file' ? 'primary' : 'filled'" wire:click="$set('mode', 'file')">
                Unggah Berkas
            </flux:button>
            <flux:button size="sm" :variant="$mode === 'link' ? 'primary' : 'filled'" wire:click="$set('mode', 'link')">
                Tautan HTTPS / Google Sheets
            </flux:button>
        </div>

        <form wire:submit="createSource" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            @if($mode === 'file')
                <div class="flex-1">
                    <flux:input type="file" wire:model="file" label="Pilih Berkas (.csv / .xlsx)" accept=".csv,.xlsx" />
                </div>
            @else
                <div class="flex-1">
                    <flux:input type="url" wire:model="sourceUrl" label="URL Sumber (HTTPS)" placeholder="https://docs.google.com/spreadsheets/d/..." />
                </div>
            @endif

            <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="createSource">Tambahkan Sumber</span>
                <span wire:loading wire:target="createSource">Memproses...</span>
            </flux:button>
        </form>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
            <flux:heading size="lg">Daftar Sumber</flux:heading>
            <div class="w-full sm:w-64">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari nama sumber..." icon="magnifying-glass" />
            </div>
        </div>

        @if($this->sources->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada sumber data.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Tipe</th>
                            <th class="px-5 py-3 font-medium">Baris</th>
                            <th class="px-5 py-3 font-medium">Kolom</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->sources as $source)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                                    @if($editingId === $source->id)
                                        <form wire:submit="saveRename" class="flex items-center gap-2">
                                            <flux:input size="sm" wire:model="editingName" />
                                            <flux:button size="xs" type="submit" variant="primary">Simpan</flux:button>
                                            <flux:button size="xs" type="button" variant="ghost" wire:click="$set('editingId', null)">Batal</flux:button>
                                        </form>
                                    @else
                                        {{ $source->name }}
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <flux:badge size="sm" color="zinc">{{ $source->type }}</flux:badge>
                                </td>
                                <td class="px-5 py-3 tabular-nums text-zinc-600 dark:text-zinc-300">
                                    {{ number_format($source->row_count) }}
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach(array_slice($source->columns ?? [], 0, 5) as $col)
                                            <flux:badge size="sm" color="zinc">{{ $col }}</flux:badge>
                                        @endforeach
                                        @if(count($source->columns ?? []) > 5)
                                            <flux:text class="text-xs">+{{ count($source->columns) - 5 }}</flux:text>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <flux:button size="xs" variant="ghost" wire:click="startRename({{ $source->id }})">Ubah Nama</flux:button>
                                        <flux:button size="xs" variant="danger" wire:click="deleteSource({{ $source->id }})" wire:confirm="Hapus sumber ini?">Hapus</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->sources->links() }}
            </div>
        @endif
    </div>
</div>
