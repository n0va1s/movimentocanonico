<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-auth-header
        :title="__('Confirmar senha')"
        :description="__('Esta é uma área segura da aplicação. Por favor, confirme sua senha antes de continuar.')"
    />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="confirmPassword" class="flex flex-col gap-4">
        <x-ui.input
            wire:model="password"
            :label="__('Senha')"
            type="password"
            required
            autocomplete="current-password"
            :placeholder="__('Senha')"
            viewable
        />

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full font-bold">
            {{ __('Confirmar') }}
        </button>
    </form>
</div>
