<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.mobile')] #[Title('Aparência')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Aparência')" subheading="Atualize as configurações de aparência para sua conta">
        <div
            x-data="{ mode: window.canonicoTheme ? window.canonicoTheme.get() : 'system' }"
            x-on:canonico-theme-changed.window="mode = $event.detail.mode"
            class="grid grid-cols-3 gap-2.5"
            role="radiogroup"
            aria-label="Selecionar tema da aplicação"
        >
            <button
                type="button"
                role="radio"
                :aria-checked="mode === 'light'"
                @click="window.canonicoTheme.set('light')"
                class="btn min-h-14 flex-col gap-1 border"
                :class="mode === 'light' ? 'btn-primary border-primary' : 'btn-ghost bg-base-200 border-base-300'"
            >
                <x-heroicon-o-sun class="size-5" aria-hidden="true" />
                <span class="text-xs font-bold">{{ __('Claro') }}</span>
            </button>

            <button
                type="button"
                role="radio"
                :aria-checked="mode === 'dark'"
                @click="window.canonicoTheme.set('dark')"
                class="btn min-h-14 flex-col gap-1 border"
                :class="mode === 'dark' ? 'btn-primary border-primary' : 'btn-ghost bg-base-200 border-base-300'"
            >
                <x-heroicon-o-moon class="size-5" aria-hidden="true" />
                <span class="text-xs font-bold">{{ __('Escuro') }}</span>
            </button>

            <button
                type="button"
                role="radio"
                :aria-checked="mode === 'system'"
                @click="window.canonicoTheme.set('system')"
                class="btn min-h-14 flex-col gap-1 border"
                :class="mode === 'system' ? 'btn-primary border-primary' : 'btn-ghost bg-base-200 border-base-300'"
            >
                <x-heroicon-o-computer-desktop class="size-5" aria-hidden="true" />
                <span class="text-xs font-bold">{{ __('Sistema') }}</span>
            </button>
        </div>
    </x-settings.layout>
</section>
