<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\Analysis;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        if (Analysis::where('user_id', Auth::id())->queuedOrProcessing()->exists()) {
            $this->addError('password', 'Akun tidak dapat dihapus saat masih ada analisis yang sedang antre atau diproses.');

            return;
        }

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-5">
        <div class="space-y-1.5">
            <h3 class="text-[16px] font-semibold text-[var(--text-primary)]">Yakin ingin menghapus akun ini?</h3>
            <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                Setelah akun dihapus, seluruh sumber data, analisis, laporan, dan tautan berbagi akan dihapus permanen. Masukkan kata sandi Anda untuk konfirmasi.
            </p>
        </div>

        <flux:input wire:model="password" label="Kata Sandi" type="password" viewable />

        <div class="flex justify-end gap-2 pt-2 border-t border-[var(--border-subtle)]">
            <flux:modal.close>
                <flux:button variant="filled">Batal</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                Hapus Akun Permanen
            </flux:button>
        </div>
    </form>
</flux:modal>
