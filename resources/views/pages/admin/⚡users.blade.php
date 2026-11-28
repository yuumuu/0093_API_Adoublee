<?php

use App\Models\User;
use App\Services\UserService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Admin Users — Adoublee')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $roleFilter = '';

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = 'user';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users()
    {
        return app(UserService::class)->index([
            'search' => $this->search,
            'role' => $this->roleFilter,
        ])->paginate(10);
    }

    public function createUser(UserService $userService): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:user,admin'],
        ]);

        $userService->store($validated);
        $this->reset(['name', 'email', 'password']);
        $this->role = 'user';
        unset($this->users);
        Flux::toast(variant: 'success', text: 'Pengguna berhasil dibuat.');
    }

    public function toggleActive(int $id, UserService $userService): void
    {
        if ($id === Auth::id()) {
            Flux::toast(variant: 'danger', text: 'Tidak dapat menonaktifkan akun sendiri.');
            return;
        }

        $user = User::findOrFail($id);
        $userService->toggleActive($user);
        unset($this->users);
        Flux::toast(variant: 'success', text: 'Status pengguna diperbarui.');
    }

    public function deleteUser(int $id, UserService $userService): void
    {
        if ($id === Auth::id()) {
            Flux::toast(variant: 'danger', text: 'Tidak dapat menghapus akun sendiri.');
            return;
        }

        $user = User::findOrFail($id);
        $userService->destroy($user);
        unset($this->users);
        Flux::toast(variant: 'success', text: 'Pengguna dihapus.');
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Kelola Pengguna (Admin)</flux:heading>
        <flux:text class="mt-1">Buat pengguna baru, ubah status aktif, atau hapus akun pengguna.</flux:text>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:heading size="lg" class="mb-4">Tambah Pengguna</flux:heading>

        <form wire:submit="createUser" class="grid gap-4 md:grid-cols-4">
            <flux:input wire:model="name" label="Nama" />
            <flux:input wire:model="email" type="email" label="Email" />
            <flux:input wire:model="password" type="password" label="Password" />
            <flux:select wire:model="role" label="Peran">
                <option value="user">user</option>
                <option value="admin">admin</option>
            </flux:select>

            <div class="md:col-span-4">
                <flux:button type="submit" variant="primary">Buat Pengguna</flux:button>
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
            <flux:heading size="lg">Daftar Pengguna</flux:heading>
            <div class="flex flex-wrap gap-2">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari nama/email..." icon="magnifying-glass" />
                <flux:select wire:model.live="roleFilter">
                    <option value="">Semua Peran</option>
                    <option value="user">user</option>
                    <option value="admin">admin</option>
                </flux:select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 text-xs text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Peran</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach($this->users as $u)
                        <tr>
                            <td class="px-5 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $u->name }}</td>
                            <td class="px-5 py-3 text-zinc-600 dark:text-zinc-300">{{ $u->email }}</td>
                            <td class="px-5 py-3"><flux:badge size="sm" color="zinc">{{ $u->role }}</flux:badge></td>
                            <td class="px-5 py-3">
                                <flux:badge size="sm" :color="$u->is_active ? 'green' : 'red'">
                                    {{ $u->is_active ? 'aktif' : 'nonaktif' }}
                                </flux:badge>
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if($u->id !== auth()->id())
                                    <div class="inline-flex items-center gap-2">
                                        <flux:button size="xs" variant="filled" wire:click="toggleActive({{ $u->id }})">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </flux:button>
                                        <flux:button size="xs" variant="danger" wire:click="deleteUser({{ $u->id }})" wire:confirm="Hapus pengguna ini?">
                                            Hapus
                                        </flux:button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
            {{ $this->users->links() }}
        </div>
    </div>
</div>
