<div class="w-full max-w-2xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
    {{-- Abas horizontais em largura total (evita segunda sidebar empurrando o cadastro para a direita) --}}
    <nav aria-label="Configurações da conta" class="w-full">
        <div class="grid grid-cols-3 gap-1.5 p-1.5 rounded-2xl bg-base-100 border border-base-300 shadow-xs">
            <a
                href="{{ route('settings.profile') }}"
                wire:navigate
                class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 min-h-12 px-2 py-2 rounded-xl text-xs sm:text-sm font-bold transition-colors focus-visible:outline-2 focus-visible:outline-primary {{ request()->routeIs('settings.profile') ? 'bg-primary text-primary-content shadow-xs' : 'text-base-content/75 hover:bg-base-200 hover:text-base-content' }}"
                @if (request()->routeIs('settings.profile')) aria-current="page" @endif
            >
                <x-heroicon-o-user class="size-5 sm:size-4 shrink-0" aria-hidden="true" />
                <span>{{ __('Perfil') }}</span>
            </a>

            <a
                href="{{ route('settings.password') }}"
                wire:navigate
                class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 min-h-12 px-2 py-2 rounded-xl text-xs sm:text-sm font-bold transition-colors focus-visible:outline-2 focus-visible:outline-primary {{ request()->routeIs('settings.password') ? 'bg-primary text-primary-content shadow-xs' : 'text-base-content/75 hover:bg-base-200 hover:text-base-content' }}"
                @if (request()->routeIs('settings.password')) aria-current="page" @endif
            >
                <x-heroicon-o-lock-closed class="size-5 sm:size-4 shrink-0" aria-hidden="true" />
                <span>{{ __('Senha') }}</span>
            </a>

            <a
                href="{{ route('settings.appearance') }}"
                wire:navigate
                class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 min-h-12 px-2 py-2 rounded-xl text-xs sm:text-sm font-bold transition-colors focus-visible:outline-2 focus-visible:outline-primary {{ request()->routeIs('settings.appearance') ? 'bg-primary text-primary-content shadow-xs' : 'text-base-content/75 hover:bg-base-200 hover:text-base-content' }}"
                @if (request()->routeIs('settings.appearance')) aria-current="page" @endif
            >
                <x-heroicon-o-swatch class="size-5 sm:size-4 shrink-0" aria-hidden="true" />
                <span>{{ __('Aparência') }}</span>
            </a>
        </div>
    </nav>

    {{-- Card principal ocupando 100% da largura logo abaixo das abas --}}
    <div class="card w-full bg-base-100 border border-base-300 shadow-xs">
        <div class="card-body p-5 sm:p-6 gap-5">
            <div class="border-b border-base-300/70 pb-4">
                <h2 class="text-lg font-extrabold text-base-content">{{ $heading ?? '' }}</h2>
                @if (!empty($subheading))
                    <p class="text-sm text-base-content/65 mt-0.5">{{ $subheading }}</p>
                @endif
            </div>

            <div class="w-full">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
