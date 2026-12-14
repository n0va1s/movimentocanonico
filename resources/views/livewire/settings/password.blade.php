<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.mobile')] #[Title('Senha')] class extends Component {
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
        $this->dispatch('toast', message: 'Senha atualizada com sucesso.', variant: 'success');
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Atualizar senha')" subheading="Garanta que sua conta esteja usando uma senha longa e aleatória para manter a segurança">
        <form wire:submit="updatePassword" class="space-y-4">
            <x-ui.input
                wire:model="current_password"
                :label="__('Senha atual')"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />
            <x-ui.input
                wire:model="password"
                :label="__('Nova senha')"
                type="password"
                required
                autocomplete="new-password"
                viewable
            />
            <x-ui.input
                wire:model="password_confirmation"
                :label="__('Confirmar senha')"
                type="password"
                required
                autocomplete="new-password"
                viewable
            />

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full sm:w-auto px-6 font-bold">
                    {{ __('Salvar') }}
                </button>

                <x-action-message class="text-sm font-semibold text-success" on="password-updated">
                    {{ __('Salvo.') }}
                </x-action-message>
            </div>
        </form>
    </x-settings.layout>
</section>
