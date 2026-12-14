<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="canonico-light">

<head>
    @include('partials.head')
</head>

<body class="min-h-dvh bg-base-200 text-base-content font-sans antialiased flex flex-col">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-primary btn-sm shadow-lg">
        Pular para o conteúdo
    </a>

    {{-- Top App Bar Pública (sem hambúrguer — mobile usa dock inferior) --}}
    <header class="navbar sticky top-0 z-30 bg-base-100/90 backdrop-blur-md border-b border-base-300/80 px-3 sm:px-6 min-h-14 lg:min-h-16">
        <div class="w-full max-w-7xl mx-auto flex items-center justify-between gap-3">
            <a
                href="{{ route('home') }}"
                wire:navigate
                class="flex items-center gap-2.5 min-h-12 px-1 rounded-xl focus-visible:outline-2 focus-visible:outline-primary"
                aria-label="Página inicial do Movimento - Canônico"
            >
                <x-app-logo-icon class="h-8 sm:h-9 w-auto shrink-0" />
                <span class="font-extrabold text-base tracking-tight text-base-content truncate">
                    Movimento - Canônico
                </span>
            </a>

            <nav aria-label="Navegação pública" class="flex items-center gap-1.5 shrink-0">
                <div class="hidden lg:flex items-center gap-1">
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        class="btn btn-ghost min-h-11 font-semibold gap-1.5 {{ request()->routeIs('home') ? 'text-primary bg-primary/10' : '' }}"
                        @if (request()->routeIs('home')) aria-current="page" @endif
                    >
                        <x-heroicon-o-home class="size-4" aria-hidden="true" />
                        {{ __('Início') }}
                    </a>

                    <a
                        href="{{ route('home') }}#movimentos"
                        class="btn btn-ghost min-h-11 font-semibold gap-1.5"
                    >
                        <x-heroicon-o-sparkles class="size-4" aria-hidden="true" />
                        {{ __('Movimentos') }}
                    </a>

                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            wire:navigate
                            class="btn btn-primary btn-sm min-h-11 px-4 font-bold gap-1.5"
                        >
                            <x-heroicon-o-squares-2x2 class="size-4" aria-hidden="true" />
                            {{ __('Painel') }}
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            wire:navigate
                            class="btn btn-ghost min-h-11 font-semibold gap-1.5 {{ request()->routeIs('login') ? 'text-primary bg-primary/10' : '' }}"
                        >
                            <x-heroicon-o-arrow-right-end-on-rectangle class="size-4" aria-hidden="true" />
                            {{ __('Acesse') }}
                        </a>

                        <a
                            href="{{ route('register') }}"
                            wire:navigate
                            class="btn btn-primary btn-sm min-h-11 px-4 font-bold gap-1.5"
                        >
                            <x-heroicon-o-user-plus class="size-4" aria-hidden="true" />
                            {{ __('Cadastre-se') }}
                        </a>
                    @endauth
                </div>

                {{-- Alternador de Tema --}}
                <button
                    type="button"
                    x-data="{ dark: window.canonicoTheme ? window.canonicoTheme.isDark() : false }"
                    x-on:canonico-theme-changed.window="dark = $event.detail.isDark"
                    @click="window.canonicoTheme.toggle()"
                    class="btn btn-ghost btn-circle min-h-12 min-w-12"
                    :aria-label="dark ? 'Mudar para tema claro' : 'Mudar para tema escuro'"
                    :aria-pressed="dark"
                >
                    <x-heroicon-o-sun x-show="dark" x-cloak class="size-5 text-warning" aria-hidden="true" />
                    <x-heroicon-o-moon x-show="!dark" class="size-5 text-base-content/70" aria-hidden="true" />
                </button>
            </nav>
        </div>
    </header>

    {{ $slot }}

    {{-- Bottom Navigation Bar Mobile (DaisyUI v5 Dock — mesmo padrão do App Shell) --}}
    <nav
        aria-label="Navegação principal mobile"
        class="dock dock-md lg:hidden bg-base-100/95 backdrop-blur-md border-t border-base-300 z-30 pb-safe"
    >
        <a
            href="{{ route('home') }}"
            wire:navigate
            class="{{ request()->routeIs('home') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
            @if (request()->routeIs('home')) aria-current="page" @endif
        >
            @if (request()->routeIs('home'))
                <x-heroicon-s-home class="size-5" aria-hidden="true" />
            @else
                <x-heroicon-o-home class="size-5" aria-hidden="true" />
            @endif
            <span class="dock-label">{{ __('Início') }}</span>
        </a>

        <a
            href="{{ route('home') }}#movimentos"
            class="text-base-content/70"
        >
            <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
            <span class="dock-label">{{ __('Movimentos') }}</span>
        </a>

        @auth
            <a
                href="{{ route('dashboard') }}"
                wire:navigate
                class="{{ request()->routeIs('dashboard') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
            >
                <x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" />
                <span class="dock-label">{{ __('Painel') }}</span>
            </a>

            <a
                href="{{ route('eventos.index') }}"
                wire:navigate
                class="{{ request()->routeIs('eventos.*') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
            >
                <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                <span class="dock-label">{{ __('Eventos') }}</span>
            </a>
        @else
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="{{ request()->routeIs('login') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
            >
                <x-heroicon-o-arrow-right-end-on-rectangle class="size-5" aria-hidden="true" />
                <span class="dock-label">{{ __('Acesse') }}</span>
            </a>

            <a
                href="{{ route('register') }}"
                wire:navigate
                class="{{ request()->routeIs('register') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
            >
                <x-heroicon-o-user-plus class="size-5" aria-hidden="true" />
                <span class="dock-label">{{ __('Cadastre-se') }}</span>
            </a>
        @endauth
    </nav>

    @livewireScripts
</body>

</html>
