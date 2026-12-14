<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="flex flex-col gap-5">
    <p class="text-center text-sm text-base-content/80">
        {{ __('Por favor, verifique seu e-mail clicando no link que acabamos de enviar para você.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <div role="status" class="alert alert-success alert-soft text-sm font-medium text-center">
            <span>{{ __('Um novo link de verificação foi enviado para o e-mail que você forneceu durante o registro.') }}</span>
        </div>
    @endif

    <div class="flex flex-col items-center gap-3">
        <button type="button" wire:click="sendVerification" class="btn btn-primary min-h-12 w-full font-bold">
            {{ __('Resend verification email') }}
        </button>

        <button type="button" wire:click="logout" class="btn btn-ghost btn-sm min-h-11 text-base-content/70">
            {{ __('Sair') }}
        </button>
    </div>
</div>
