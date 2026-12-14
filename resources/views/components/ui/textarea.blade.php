@props([
    'name' => null,
    'label' => null,
    'id' => null,
    'rows' => 3,
    'hint' => null,
    'required' => false,
])

@php
    $wireModel = $attributes->wire('model')->value();
    $errorKey = $name ?? $wireModel;
    $textareaId = $id ?? 'field-' . str_replace(['[', ']', '.'], '-', $errorKey ?? uniqid());
    $errorId = $textareaId . '-error';
    $hasError = $errorKey && $errors->has($errorKey);
@endphp

<fieldset class="fieldset w-full p-0">
    @if ($label)
        <label for="{{ $textareaId }}" class="fieldset-legend text-sm font-semibold text-base-content py-1">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="text-error" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        @if ($name) name="{{ $name }}" @endif
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
        {{ $attributes->merge([
            'class' => 'textarea w-full min-h-24 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40 ' . ($hasError ? 'textarea-error' : ''),
        ]) }}
    >@if (!$wireModel){{ old($name ?? '', trim($slot)) }}@endif</textarea>

    @if ($hasError)
        <p id="{{ $errorId }}" role="alert" class="text-xs font-medium text-error mt-1">
            {{ $errors->first($errorKey) }}
        </p>
    @elseif ($hint)
        <p class="label text-xs text-base-content/60">{{ $hint }}</p>
    @endif
</fieldset>
