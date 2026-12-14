<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', __('Você receberá um link caso o email exista'));
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-auth-header :title="__('Esqueceu sua senha?')" :description="__('Digite seu e-mail para receber um link de redefinição de senha')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="flex flex-col gap-4">
        <x-ui.input
            wire:model="email"
            :label="__('E-mail')"
            type="email"
            required
            autofocus
            autocomplete="email"
            placeholder="email@exemplo.com"
        />

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full font-bold">
            {{ __('Enviar link de redefinição de senha') }}
        </button>
    </form>

    <div class="text-center text-sm text-base-content/70">
        {{ __('Ou, retornar para') }}
        <a class="link link-primary link-hover font-bold" href="{{ route('login') }}" wire:navigate>
            {{ __('Entrar') }}
        </a>
    </div>
</div>
