<?php

use App\Concerns\ProfileValidationRules;
/* @chisel-email-verification */
use Illuminate\Contracts\Auth\MustVerifyEmail;
/* @end-chisel-email-verification */
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /* @chisel-email-verification */
    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
    /* @end-chisel-email-verification */
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout heading="Profil Akun" subheading="Kelola nama tampilan, alamat email, dan status akun workspace Adoublee Anda.">
        @php $user = auth()->user(); @endphp

        <!-- Kartu Ringkasan Pengguna -->
        <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-full bg-[var(--brand-accent-soft)] border border-[var(--brand-accent-border)] text-[var(--link-fg)] font-semibold text-[16px] grid place-items-center shrink-0">
                    {{ $user?->initials() }}
                </div>
                <div class="min-w-0">
                    <div class="text-[15px] font-semibold text-[var(--text-primary)] truncate">{{ $user?->name }}</div>
                    <div class="text-[12.5px] text-[var(--text-secondary)] truncate">{{ $user?->email }}</div>
                </div>
            </div>
            <div class="text-[11.5px] text-[var(--text-muted)] tabular-nums">
                Bergabung {{ $user?->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}
            </div>
        </div>

        <!-- Form Informasi Profil -->
        <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Informasi Pribadi</h2>
                <p class="text-[11.5px] text-[var(--text-muted)]">Perubahan alamat email akan meminta verifikasi ulang.</p>
            </div>

            <form wire:submit="updateProfileInformation" class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:input wire:model="name" label="Nama Lengkap" type="text" required autofocus autocomplete="name" />
                    <flux:input wire:model="email" label="Alamat Email" type="email" required autocomplete="email" />
                </div>

                {{-- @chisel-email-verification --}}
                @if ($this->hasUnverifiedEmail)
                    <div class="rounded-[var(--radius-md)] border border-[var(--amber-border)] bg-[var(--amber-soft)] p-3.5 space-y-1.5 text-[12px] text-[var(--amber-fg)]">
                        <div class="font-semibold">Alamat email Anda belum terverifikasi.</div>
                        <p class="opacity-90">
                            Periksa kotak masuk Anda atau
                            <button type="button" class="font-semibold underline cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                kirim ulang tautan verifikasi
                            </button>.
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="font-semibold text-emerald-700 dark:text-emerald-400">
                                Tautan verifikasi baru telah dikirim ke alamat email Anda.
                            </p>
                        @endif
                    </div>
                @endif
                {{-- @end-chisel-email-verification --}}

                <div class="flex items-center justify-end pt-1 border-t border-[var(--border-subtle)]">
                    <button
                        type="submit"
                        data-test="update-profile-button"
                        class="mt-3 inline-flex items-center justify-center rounded-[var(--radius-sm)] bg-[var(--btn-primary-bg)] hover:bg-[var(--btn-primary-hover)] px-4 h-[var(--control-md)] text-[13px] font-medium text-white transition cursor-pointer"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        {{-- @chisel-email-verification --}}
        @if ($this->showDeleteUser)
        {{-- @end-chisel-email-verification --}}
            <livewire:pages::settings.delete-user-form />
        {{-- @chisel-email-verification --}}
        @endif
        {{-- @end-chisel-email-verification --}}
    </x-pages::settings.layout>
</section>
