<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.mobile')] #[Title('Perfil')] class extends Component {
    public string $name = '';
    public string $email = '';

    /**
     * Inicializa o componente com os dados do usuário autenticado.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Atualiza as informações de perfil.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
        $this->dispatch('toast', message: 'Perfil atualizado com sucesso.', variant: 'success');
    }

    /**
     * Envia a notificação de verificação de e-mail.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Perfil')" :subheading="__('Atualize suas informações pessoais e endereço de e-mail.')">
        <form wire:submit="updateProfileInformation" class="w-full space-y-4">
            <x-ui.input
                wire:model="name"
                :label="__('Nome')"
                type="text"
                required
                autofocus
                autocomplete="name"
            />

            <div class="space-y-2">
                <x-ui.input
                    wire:model="email"
                    :label="__('E-mail')"
                    type="email"
                    required
                    autocomplete="username"
                />

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                    <div role="alert" class="alert alert-warning alert-soft text-sm">
                        <div>
                            <p>{{ __('Seu endereço de e-mail não está verificado.') }}</p>
                            <button type="button" wire:click.prevent="resendVerificationNotification" class="link font-bold mt-1">
                                {{ __('Reenviar link de verificação.') }}
                            </button>
                            @if (session('status') === 'verification-link-sent')
                                <p class="text-success font-medium mt-2">
                                    {{ __('Um novo link foi enviado para seu e-mail.') }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full sm:w-auto px-6 font-bold">
                    {{ __('Salvar Alterações') }}
                </button>

                <x-action-message on="profile-updated" class="text-sm font-semibold text-success">
                    {{ __('Salvo com sucesso.') }}
                </x-action-message>
            </div>
        </form>

        <div class="divider my-8"></div>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
