@props([
    'id',
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'sm:max-w-lg',
])

<dialog
    id="{{ $id }}"
    {{ $attributes->merge(['class' => 'modal modal-bottom sm:modal-middle']) }}
    x-data
    x-on:open-sheet.window="if ($event.detail?.id === '{{ $id }}') $el.showModal()"
    x-on:close-sheet.window="if ($event.detail?.id === '{{ $id }}') $el.close()"
    aria-labelledby="{{ $title ? $id . '-title' : null }}"
>
    <div class="modal-box w-full {{ $maxWidth }} p-0 rounded-t-3xl sm:rounded-2xl bg-base-100 border border-base-300 shadow-2xl max-h-[88dvh] flex flex-col overflow-hidden">
        {{-- Indicador visual de bottom sheet (mobile) --}}
        <div class="flex justify-center pt-2.5 pb-1 sm:hidden" aria-hidden="true">
            <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
        </div>

        @if ($title)
            <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-base-300/80 shrink-0">
                <div class="min-w-0">
                    <h2 id="{{ $id }}-title" class="text-base font-bold text-base-content truncate">
                        {{ $title }}
                    </h2>
                    @if ($subtitle)
                        <p class="text-xs text-base-content/60 truncate mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
                <form method="dialog">
                    <button
                        type="submit"
                        class="btn btn-ghost btn-circle min-h-12 min-w-12 -mr-2 text-base-content/70 hover:text-base-content"
                        aria-label="Fechar"
                    >
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                    </button>
                </form>
            </div>
        @endif

        <div class="p-5 overflow-y-auto flex-1 pb-safe">
            {{ $slot }}
        </div>
    </div>

    <form method="dialog" class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]">
        <button type="submit">Fechar</button>
    </form>
</dialog>
