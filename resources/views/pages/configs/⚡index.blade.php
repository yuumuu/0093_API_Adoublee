<?php

use App\Models\Config;
use App\Models\Source;
use App\Services\ConfigService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Configs — Adoublee')] class extends Component {
    use WithPagination;

    public string $name = '';
    public string $keyColumnsInput = '';
    public ?int $previewSourceId = null;
    public bool $normalizeCase = true;
    public bool $normalizeTrim = true;
    public ?int $editingId = null;

    #[Computed]
    public function sources()
    {
        return Source::where('user_id', Auth::id())->latest()->get();
    }

    #[Computed]
    public function previewColumns(): array
    {
        if (! $this->previewSourceId) {
            return [];
        }

        $source = Source::where('user_id', Auth::id())->find($this->previewSourceId);

        return $source?->columns ?? [];
    }

    public function addColumn(string $column): void
    {
        $existing = array_values(array_filter(array_map('trim', explode(',', $this->keyColumnsInput))));
        if (! in_array($column, $existing, true)) {
            $existing[] = $column;
            $this->keyColumnsInput = implode(', ', $existing);
        }
    }

    #[Computed]
    public function configs()
    {
        return Config::where('user_id', Auth::id())
            ->latest()
            ->paginate(10);
    }

    public function saveConfig(ConfigService $configService): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'keyColumnsInput' => ['required', 'string'],
        ]);

        $columns = array_values(array_filter(array_map('trim', explode(',', $this->keyColumnsInput))));
        if (count($columns) === 0) {
            $this->addError('keyColumnsInput', 'Minimal satu kolom kunci harus diisi.');
            return;
        }

        $payload = [
            'name' => $this->name,
            'key_columns' => $columns,
            'normalize_case' => $this->normalizeCase,
            'normalize_trim' => $this->normalizeTrim,
        ];

        if ($this->editingId) {
            $config = Config::where('user_id', Auth::id())->findOrFail($this->editingId);
            $configService->update($config, $payload);
            Flux::toast(variant: 'success', text: 'Konfigurasi diperbarui.');
        } else {
            $configService->store(Auth::user(), $payload);
            Flux::toast(variant: 'success', text: 'Konfigurasi dibuat.');
        }

        $this->resetForm();
        unset($this->configs);
    }

    public function editConfig(int $id): void
    {
        $config = Config::where('user_id', Auth::id())->findOrFail($id);
        $this->editingId = $config->id;
        $this->name = $config->name;
        $this->keyColumnsInput = implode(', ', $config->key_columns ?? []);
        $this->normalizeCase = (bool) $config->normalize_case;
        $this->normalizeTrim = (bool) $config->normalize_trim;
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'keyColumnsInput']);
        $this->normalizeCase = true;
        $this->normalizeTrim = true;
    }

    public function deleteConfig(int $id, ConfigService $configService): void
    {
        $config = Config::where('user_id', Auth::id())->findOrFail($id);
        $configService->destroy($config);
        unset($this->configs);
        Flux::toast(variant: 'success', text: 'Konfigurasi dihapus.');
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Configs</flux:heading>
        <flux:text class="mt-1">Tentukan kolom kunci dan aturan normalisasi untuk mendeteksi baris duplikat.</flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:heading size="lg" class="mb-4">{{ $editingId ? 'Edit Konfigurasi' : 'Konfigurasi Baru' }}</flux:heading>

        <form wire:submit="saveConfig" class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="name" label="Nama Konfigurasi" placeholder="Misal: Cek Duplikat Email" />
            <flux:input wire:model="keyColumnsInput" label="Kolom Kunci (pisahkan dengan koma)" placeholder="email, phone" />

            @if($this->sources->isNotEmpty())
                <div class="md:col-span-2">
                    <flux:select wire:model.live="previewSourceId" label="Pilih Kolom Cepat dari Source (opsional)">
                        <option value="">-- Pilih Source untuk lihat kolom --</option>
                        @foreach($this->sources as $source)
                            <option value="{{ $source->id }}">{{ $source->name }}</option>
                        @endforeach
                    </flux:select>

                    @if(! empty($this->previewColumns))
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach($this->previewColumns as $col)
                                <flux:button type="button" size="xs" variant="filled" wire:click="addColumn({{ \Illuminate\Support\Js::from($col) }})">
                                    + {{ $col }}
                                </flux:button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-6 md:col-span-2">
                <flux:checkbox wire:model="normalizeCase" label="Abaikan huruf besar/kecil (lowercase)" />
                <flux:checkbox wire:model="normalizeTrim" label="Pangkas spasi di awal/akhir (trim)" />
            </div>

            <div class="flex items-center gap-2 md:col-span-2">
                <flux:button type="submit" variant="primary">
                    {{ $editingId ? 'Simpan Perubahan' : 'Buat Konfigurasi' }}
                </flux:button>
                @if($editingId)
                    <flux:button type="button" variant="ghost" wire:click="resetForm">Batal</flux:button>
                @endif
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <flux:heading size="lg">Daftar Konfigurasi</flux:heading>
        </div>

        @if($this->configs->isEmpty())
            <div class="px-5 py-10 text-center">
                <flux:text>Belum ada konfigurasi.</flux:text>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Kolom Kunci</th>
                            <th class="px-5 py-3 font-medium">Normalisasi</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->configs as $config)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $config->name }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($config->key_columns ?? [] as $col)
                                            <flux:badge size="sm" color="zinc">{{ $col }}</flux:badge>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">
                                    {{ $config->normalize_case ? 'lowercase' : 'case-sensitive' }},
                                    {{ $config->normalize_trim ? 'trim' : 'no-trim' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <flux:button size="xs" variant="ghost" wire:click="editConfig({{ $config->id }})">Edit</flux:button>
                                        <flux:button size="xs" variant="danger" wire:click="deleteConfig({{ $config->id }})" wire:confirm="Hapus konfigurasi ini?">Hapus</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                {{ $this->configs->links() }}
            </div>
        @endif
    </div>
</div>
