@props([
    'title' => 'Nenhum registro encontrado',
    'description' => 'Não encontramos resultados para a sua busca ou filtro atual.',
    'icon' => 'document-magnifying-glass',
    'buttonText' => null,
    'buttonHref' => null,
    'buttonIcon' => 'plus',
])

@php
    $iconName = str_replace(['heroicon-o-', 'heroicon-s-', 'heroicon-c-'], '', $icon);
    $btnIconName = str_replace(['heroicon-o-', 'heroicon-s-', 'heroicon-c-'], '', $buttonIcon);
@endphp

<div
    {{ $attributes->merge(['class' => 'card bg-base-100 border border-dashed border-base-300 shadow-xs']) }}
>
    <div class="card-body items-center text-center p-8 sm:p-10 gap-3">
        <div class="inline-flex items-center justify-center size-16 rounded-2xl bg-base-200 text-base-content/45">
            <x-dynamic-component :component="'heroicon-o-' . $iconName" class="size-9" aria-hidden="true" />
        </div>

        <h3 class="text-lg font-extrabold text-base-content leading-tight">
            {{ $title }}
        </h3>
        <p class="text-sm text-base-content/65 max-w-xs mx-auto">
            {{ $description }}
        </p>

        @if ($buttonText && $buttonHref)
            <div class="pt-2">
                <a href="{{ $buttonHref }}" wire:navigate class="btn btn-primary min-h-12 font-bold gap-2">
                    <x-dynamic-component :component="'heroicon-o-' . $btnIconName" class="size-5" aria-hidden="true" />
                    {{ $buttonText }}
                </a>
            </div>
        @endif
    </div>
</div>
