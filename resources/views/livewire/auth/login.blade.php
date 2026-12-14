<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        if (!Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email) . '|' . request()->ip());
    }
}; ?>

<div class="flex flex-col gap-5">
    <x-auth-header :title="__('Faça login na sua conta')" :description="__('Digite seu e-mail e senha abaixo para entrar')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="login" class="flex flex-col gap-4">
        <x-ui.input
            wire:model="email"
            :label="__('E-mail')"
            type="email"
            required
            autofocus
            autocomplete="email"
            placeholder="email@exemplo.com"
        />

        <div class="space-y-1.5">
            <x-ui.input
                wire:model="password"
                :label="__('Senha')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Senha')"
                viewable
            />

            @if (Route::has('password.request'))
                <div class="flex justify-end">
                    <a class="link link-primary link-hover text-xs font-semibold py-1" href="{{ route('password.request') }}" wire:navigate>
                        {{ __('Esqueceu sua senha?') }}
                    </a>
                </div>
            @endif
        </div>

        <label class="label cursor-pointer justify-start gap-3 py-1">
            <input type="checkbox" wire:model="remember" class="checkbox checkbox-primary checkbox-sm" />
            <span class="text-sm font-medium text-base-content">{{ __('Lembrar-me') }}</span>
        </label>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full font-bold">
            <span wire:loading.remove wire:target="login">{{ __('Entrar') }}</span>
            <span wire:loading wire:target="login" class="inline-flex items-center gap-2">
                <span class="loading loading-spinner loading-sm"></span>
                Entrando...
            </span>
        </button>
    </form>

    @if (Route::has('register'))
        <div class="text-center text-sm text-base-content/70 pt-1">
            {{ __('Não tem uma conta?') }}
            <a class="link link-primary link-hover font-bold" href="{{ route('register') }}" wire:navigate>
                {{ __('Crie uma conta') }}
            </a>
        </div>
    @endif
</div>
