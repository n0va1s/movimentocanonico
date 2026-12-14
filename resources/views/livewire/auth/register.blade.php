<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $this->phone = preg_replace('/\D/', '', $this->phone);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\d{10,11}$/'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered(($user = User::create($validated))));

        Auth::login($user);

        $this->redirectIntended(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-auth-header :title="__('Crie uma conta')" :description="__('Digite seus dados abaixo para criar sua conta')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="register" class="flex flex-col gap-4">
        <x-ui.input
            wire:model="name"
            :label="__('Nome')"
            type="text"
            required
            autofocus
            autocomplete="name"
            :placeholder="__('Nome completo')"
        />

        <x-ui.input
            wire:model="phone"
            :label="__('Celular')"
            type="tel"
            required
            autocomplete="tel"
            placeholder="61988887777"
        />

        <x-ui.input
            wire:model="email"
            :label="__('E-mail')"
            type="email"
            required
            autocomplete="email"
            placeholder="email@exemplo.com"
        />

        <x-ui.input
            wire:model="password"
            :label="__('Senha')"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="__('Senha')"
            viewable
        />

        <x-ui.input
            wire:model="password_confirmation"
            :label="__('Confirmar senha')"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="__('Confirmar senha')"
            viewable
        />

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full font-bold mt-1">
            <span wire:loading.remove wire:target="register">{{ __('Criar conta') }}</span>
            <span wire:loading wire:target="register" class="inline-flex items-center gap-2">
                <span class="loading loading-spinner loading-sm"></span>
                Criando conta...
            </span>
        </button>
    </form>

    <div class="text-center text-sm text-base-content/70 pt-1">
        {{ __('Já tem uma conta?') }}
        <a class="link link-primary link-hover font-bold" href="{{ route('login') }}" wire:navigate>
            {{ __('Entrar') }}
        </a>
    </div>
</div>
