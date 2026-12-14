@props(['label', 'count', 'href' => null, 'icon', 'color' => 'blue'])

@php
    $styles = [
        'blue' => [
            'card' => 'bg-info/10 border-info/25',
            'icon' => 'text-info',
        ],
        'green' => [
            'card' => 'bg-success/10 border-success/25',
            'icon' => 'text-success',
        ],
        'orange' => [
            'card' => 'bg-warning/10 border-warning/25',
            'icon' => 'text-warning',
        ],
        'zinc' => [
            'card' => 'bg-base-200 border-base-300',
            'icon' => 'text-base-content/70',
        ],
    ];

    $theme = $styles[$color] ?? $styles['blue'];

    // Define se o elemento deve se comportar como um link ou uma div estática
    $tag = $href ? 'a' : 'div';
    $interactiveClasses = $href
        ? 'hover:shadow-sm hover:border-primary/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-all group cursor-pointer'
        : 'cursor-default';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => "flex flex-wrap items-center min-h-12 p-3 rounded-xl border text-base-content {$theme['card']} {$interactiveClasses} min-w-0 shadow-xs relative",
    ]) }}
>
    <div class="flex items-center w-full mb-1.5 gap-2">
        <x-dynamic-component :component="$icon" class="size-4 shrink-0 {{ $theme['icon'] }}" aria-hidden="true" />

        <p class="text-[11px] font-bold uppercase tracking-wider text-base-content/75 truncate">
            {{ $label }}
        </p>
    </div>

    <div class="w-full text-center">
        <p class="text-xl font-black leading-none tabular-nums text-base-content">
            {{ $count }}
        </p>
    </div>

    {{-- A setinha só aparece se houver um link --}}
    @if ($href)
        <div class="absolute right-2 top-2 opacity-60 group-hover:opacity-100 transition-opacity">
            <x-heroicon-o-chevron-right class="size-3.5 text-base-content/60" aria-hidden="true" />
        </div>
    @endif
</{{ $tag }}>
