<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="space-y-4">
    <div>
        <h3 class="text-base font-extrabold text-error">{{ __('Excluir sua conta') }}</h3>
        <p class="text-sm text-base-content/65 mt-0.5">{{ __('Excluir sua conta e todos os seus recursos') }}</p>
    </div>

    <button
        type="button"
        onclick="document.getElementById('sheet-confirm-user-deletion').showModal()"
        class="btn btn-error btn-outline min-h-12 w-full sm:w-auto font-bold"
    >
        <x-heroicon-o-trash class="size-5" aria-hidden="true" />
        {{ __('Excluir sua conta') }}
    </button>

    <x-ui.sheet
        id="sheet-confirm-user-deletion"
        :title="__('Tem certeza que deseja deletar sua conta?')"
    >
        <form wire:submit="deleteUser" class="space-y-4">
            <p class="text-sm text-base-content/75">
                {{ __('Uma vez que sua conta for excluída, todos os seus recursos e dados serão permanentemente deletados. Por favor, insira sua senha para confirmar que deseja deletar sua conta permanentemente.') }}
            </p>

            <x-ui.input
                wire:model="password"
                :label="__('Senha')"
                type="password"
                autocomplete="current-password"
                viewable
            />

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick="document.getElementById('sheet-confirm-user-deletion').close()"
                    class="btn btn-ghost min-h-12 border border-base-300"
                >
                    {{ __('Cancelar') }}
                </button>

                <button type="submit" wire:loading.attr="disabled" class="btn btn-error min-h-12 font-bold">
                    {{ __('Excluir conta') }}
                </button>
            </div>
        </form>
    </x-ui.sheet>
</section>
