<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Title;
use Livewire\Component;
/* @chisel-passkeys */
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Locked;
/* @end-chisel-passkeys */
/* @chisel-2fa */
use Livewire\Attributes\On;
/* @end-chisel-2fa */

new #[Title('Security settings')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /* @chisel-2fa */
    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;
    /* @end-chisel-2fa */

    /* @chisel-passkeys */
    #[Locked]
    public bool $canManagePasskeys;

    #[Locked]
    public array $passkeys = [];

    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';
    /* @end-chisel-passkeys */

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        /* @chisel-2fa */
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }
        /* @end-chisel-2fa */

        /* @chisel-passkeys */
        $this->canManagePasskeys = Features::canManagePasskeys();

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
        /* @end-chisel-passkeys */
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }

    /* @chisel-passkeys */
    /**
     * Load the user's passkeys.
     */
    public function loadPasskeys(): void
    {
        $this->passkeys = auth()->user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Show the delete confirmation modal.
     */
    public function confirmDelete(int $passkeyId): void
    {
        $passkey = auth()->user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->showDeleteModal = true;
    }

    /**
     * Delete the passkey.
     */
    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        if (! $this->deletingPasskeyId) {
            return;
        }

        $passkey = auth()->user()->passkeys()->findOrFail($this->deletingPasskeyId);

        $deletePasskey(auth()->user(), $passkey);

        $this->closeDeleteModal();
        $this->loadPasskeys();
    }

    /**
     * Close the delete confirmation modal.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
    }
    /* @end-chisel-passkeys */

    /* @chisel-2fa */
    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
    /* @end-chisel-2fa */
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-pages::settings.layout heading="Keamanan Akun" subheading="Perbarui kata sandi, kelola autentikasi dua faktor, dan passkey perangkat Anda.">
        <!-- Card 1: Update password -->
        <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ __('Update password') }}</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Gunakan kata sandi panjang dan unik agar akun tetap terlindungi.</p>
            </div>

            <form method="POST" wire:submit="updatePassword" class="p-5 space-y-4">
                <flux:input
                    wire:model="current_password"
                    :label="__('Current password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input
                        wire:model="password"
                        :label="__('New password')"
                        type="password"
                        required
                        autocomplete="new-password"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        viewable
                    />
                    <flux:input
                        wire:model="password_confirmation"
                        :label="__('Confirm password')"
                        type="password"
                        required
                        autocomplete="new-password"
                        passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                        viewable
                    />
                </div>

                <div class="flex items-center justify-end pt-2 border-t border-[var(--border-subtle)]">
                    <button
                        type="submit"
                        data-test="update-password-button"
                        class="inline-flex items-center justify-center rounded-[var(--radius-sm)] bg-[var(--btn-primary-bg)] hover:bg-[var(--btn-primary-hover)] px-4 h-[var(--control-md)] text-[13px] font-medium text-white transition cursor-pointer"
                    >
                        Simpan Kata Sandi
                    </button>
                </div>
            </form>
        </div>

        {{-- @chisel-2fa --}}
        @if ($canManageTwoFactor)
            <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
                <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ __('Two-factor authentication') }}</h2>
                        <p class="text-[11.5px] text-[var(--text-muted)]">Lapisan keamanan tambahan menggunakan kode 6 digit dari aplikasi autentikator di ponsel Anda.</p>
                    </div>

                    @if ($twoFactorEnabled)
                        <span class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-2 py-0.5 text-[11px] font-medium text-[var(--text-secondary)]">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            Nonaktif
                        </span>
                    @endif
                </div>

                <div class="p-5 space-y-5 text-sm" wire:cloak>
                    @if ($twoFactorEnabled)
                        <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                            {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                        </p>

                        <div class="flex justify-start">
                            <flux:button variant="danger" wire:click="disable">
                                {{ __('Disable 2FA') }}
                            </flux:button>
                        </div>

                        <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />
                    @else
                        <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                            {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                        </p>

                        <flux:modal.trigger name="two-factor-setup-modal">
                            <button
                                type="button"
                                wire:click="$dispatch('start-two-factor-setup')"
                                class="inline-flex items-center justify-center rounded-[var(--radius-sm)] bg-[var(--btn-primary-bg)] hover:bg-[var(--btn-primary-hover)] px-4 h-[var(--control-md)] text-[13px] font-medium text-white transition cursor-pointer"
                            >
                                {{ __('Enable 2FA') }}
                            </button>
                        </flux:modal.trigger>

                        <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                    @endif
                </div>
            </section>
        @endif
        {{-- @end-chisel-2fa --}}

        {{-- @chisel-passkeys --}}
        @if ($canManagePasskeys)
            <section class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
                <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">{{ __('Passkeys') }}</h2>
                        <p class="text-[11.5px] text-[var(--text-muted)]">{{ __('Manage your passkeys for passwordless sign-in') }}</p>
                    </div>
                    <span class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-2 py-0.5 text-[11px] font-medium text-[var(--text-secondary)] tabular-nums">
                        {{ count($passkeys) }} perangkat
                    </span>
                </div>

                <div class="p-5 space-y-5 text-sm" wire:cloak>
                    <div class="border rounded-[var(--radius-md)] border-[var(--border-default)] bg-[var(--bg-canvas)] overflow-hidden">
                        @forelse ($passkeys as $passkey)
                            <div class="flex items-center justify-between gap-3 p-4 {{ ! $loop->last ? 'border-b border-[var(--border-default)]' : '' }}">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
                                        <flux:icon.key class="size-5 text-[var(--brand-accent)]" />
                                    </div>
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-medium text-[var(--text-primary)] truncate">{{ $passkey['name'] }}</p>
                                            @if ($passkey['authenticator'])
                                                <flux:badge size="sm">{{ $passkey['authenticator'] }}</flux:badge>
                                            @endif
                                        </div>
                                        <p class="text-[var(--text-muted)] text-[11.5px]">
                                            {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                            @if ($passkey['last_used_at_diff'])
                                                <span class="opacity-50 mx-1">&middot;</span>
                                                {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    icon="trash"
                                    icon:variant="outline"
                                    wire:click="confirmDelete({{ $passkey['id'] }})"
                                    class="text-rose-500 hover:text-rose-600 hover:bg-rose-500/10 shrink-0"
                                />
                            </div>
                        @empty
                            <div class="p-8 text-center">
                                <div class="mx-auto mb-3 flex size-12 items-center justify-center rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
                                    <flux:icon.key class="size-6 text-[var(--text-muted)]" />
                                </div>
                                <p class="font-semibold text-[var(--text-primary)]">{{ __('No passkeys yet') }}</p>
                                <p class="mt-1 text-[12px] text-[var(--text-secondary)]">{{ __('Add a passkey to sign in without a password') }}</p>
                            </div>
                        @endforelse
                    </div>

                    <x-passkey-registration />
                </div>
            </section>
        @endif
        {{-- @end-chisel-passkeys --}}
    </x-pages::settings.layout>

    {{-- @chisel-passkeys --}}
    <flux:modal
        name="delete-passkey-modal"
        class="max-w-md md:min-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <div class="space-y-5">
            <div class="space-y-1.5">
                <h3 class="text-[16px] font-semibold text-[var(--text-primary)]">{{ __('Remove passkey') }}</h3>
                <p class="text-[12.5px] leading-relaxed text-[var(--text-secondary)]">
                    {{ __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]) }}
                </p>
            </div>

            <div class="flex gap-2 justify-end pt-2 border-t border-[var(--border-subtle)]">
                <flux:button variant="outline" wire:click="closeDeleteModal">
                    Batal
                </flux:button>
                <flux:button variant="danger" wire:click="deletePasskey">
                    {{ __('Remove passkey') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
    {{-- @end-chisel-passkeys --}}
</section>
