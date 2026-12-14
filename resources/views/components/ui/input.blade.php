@props([
    'name' => null,
    'label' => null,
    'id' => null,
    'type' => 'text',
    'hint' => null,
    'required' => false,
    'viewable' => false,
])

@php
    $wireModel = $attributes->wire('model')->value();
    $errorKey = $name ?? $wireModel;
    $inputId = $id ?? 'field-' . str_replace(['[', ']', '.'], '-', $errorKey ?? uniqid());
    $errorId = $inputId . '-error';
    $hasError = $errorKey && $errors->has($errorKey);
    $isPasswordToggle = $viewable && $type === 'password';
@endphp

<fieldset class="fieldset w-full p-0" @if ($isPasswordToggle) x-data="{ show: false }" @endif>
    @if ($label)
        <label for="{{ $inputId }}" class="fieldset-legend text-sm font-semibold text-base-content py-1">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="text-error" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($isPasswordToggle)
        <div class="relative w-full">
            <input
                id="{{ $inputId }}"
                @if ($name) name="{{ $name }}" @endif
                :type="show ? 'text' : 'password'"
                @if (!$wireModel && $name) value="{{ old($name, $attributes->get('value')) }}" @endif
                @if ($required) required @endif
                @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                {{ $attributes->except('value')->merge([
                    'class' => 'input w-full min-h-12 pr-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40 ' . ($hasError ? 'input-error' : ''),
                ]) }}
            />
            <button
                type="button"
                @click="show = !show"
                class="btn btn-ghost btn-sm btn-circle absolute right-1.5 top-1/2 -translate-y-1/2 min-h-9 min-w-9 text-base-content/60 hover:text-base-content"
                :aria-label="show ? 'Ocultar senha' : 'Mostrar senha'"
                :aria-pressed="show"
            >
                <x-heroicon-o-eye x-show="!show" class="size-5" aria-hidden="true" />
                <x-heroicon-o-eye-slash x-show="show" x-cloak class="size-5" aria-hidden="true" />
            </button>
        </div>
    @else
        <input
            id="{{ $inputId }}"
            @if ($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            @if (!$wireModel && $name) value="{{ old($name, $attributes->get('value')) }}" @endif
            @if ($required) required @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->except('value')->merge([
                'class' => 'input w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40 ' . ($hasError ? 'input-error' : ''),
            ]) }}
        />
    @endif

    @if ($hasError)
        <p id="{{ $errorId }}" role="alert" class="text-xs font-medium text-error mt-1">
            {{ $errors->first($errorKey) }}
        </p>
    @elseif ($hint)
        <p class="label text-xs text-base-content/60">{{ $hint }}</p>
    @endif
</fieldset>
