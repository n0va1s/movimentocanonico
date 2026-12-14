@php
    $user = Auth::user();
    $meusDadosRoute = $user && $user->pessoa?->idt_pessoa
        ? route('pessoas.edit', ['pessoa' => $user->pessoa->idt_pessoa])
        : route('pessoas.create');
    $meusDadosActive = request()->routeIs('pessoas.edit', 'pessoas.create');

    // Ação central dinâmica do dock conforme perfil (perfis-acesso)
    $dockAction = null;
    if ($user && $user->hasRole('admin', 'sales')) {
        $dockAction = [
            'label' => 'Mercadinho',
            'href' => route('mercadinho.index'),
            'active' => request()->routeIs('mercadinho.*'),
            'icon' => 'shopping-bag',
        ];
    } elseif ($user && $user->autorizaVisit()) {
        $dockAction = [
            'label' => 'Fichas',
            'href' => route('minhas-fichas.index'),
            'active' => request()->routeIs('minhas-fichas.*'),
            'icon' => 'document-text',
        ];
    } else {
        $dockAction = [
            'label' => 'Perfil',
            'href' => $meusDadosRoute,
            'active' => $meusDadosActive,
            'icon' => 'user',
        ];
    }

    $hasOperacao = $user && (
        $user->autorizaVisit()
        || $user->hasRole('admin', 'sales')
        || $user->hasRole('admin', 'dirig', 'sales', 'coord_equipe')
        || $user->hasRole('admin', 'dirig', 'coord')
    );

    $hasAdmin = $user && $user->hasRole('admin', 'dirig');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="canonico-light">

<head>
    @include('partials.head')
</head>

<body class="min-h-dvh bg-base-200 text-base-content font-sans antialiased selection:bg-primary/20 selection:text-primary">
    {{-- Skip link obrigatório para navegação via teclado (WCAG 2.2 AA) --}}
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-primary btn-sm shadow-lg"
    >
        Pular para o conteúdo
    </a>

    <div
        class="drawer lg:drawer-open"
        x-data
        x-on:livewire:navigated.window="const d = document.getElementById('app-drawer'); if (d) d.checked = false;"
    >
        <input id="app-drawer" type="checkbox" class="drawer-toggle" />

        {{-- ══════════════════════════════════════════════════════════════════
             CONTEÚDO PRINCIPAL (Top Navbar Mobile + Main + Bottom Dock)
             ══════════════════════════════════════════════════════════════════ --}}
        <div class="drawer-content flex flex-col min-h-dvh min-w-0">

            {{-- Top App Bar Mobile --}}
            <header class="navbar sticky top-0 z-30 bg-base-100/90 backdrop-blur-md border-b border-base-300/80 px-3 min-h-14 lg:hidden">
                <div class="flex-1 flex items-center gap-2.5 min-w-0">
                    <a
                        href="{{ route('dashboard') }}"
                        wire:navigate
                        class="flex items-center gap-2 min-h-12 px-1 rounded-xl focus-visible:outline-2 focus-visible:outline-primary"
                        aria-label="Ir para o Painel"
                    >
                        <x-app-logo-icon class="h-8 w-auto shrink-0" />
                        <span class="font-extrabold text-base tracking-tight text-base-content truncate">
                            Movimento - Canônico
                        </span>
                    </a>
                </div>

                <div class="flex items-center gap-1 shrink-0">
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

                    {{-- Avatar abre Drawer / Menu da conta --}}
                    @if ($user)
                        <label
                            for="app-drawer"
                            role="button"
                            tabindex="0"
                            @keydown.enter.prevent="document.getElementById('app-drawer').click()"
                            @keydown.space.prevent="document.getElementById('app-drawer').click()"
                            class="btn btn-ghost btn-circle min-h-12 min-w-12"
                            aria-label="Abrir menu completo e opções da conta"
                        >
                            <span class="avatar avatar-placeholder">
                                <span class="bg-primary text-primary-content size-9 rounded-full text-xs font-extrabold flex items-center justify-center">
                                    {{ $user->initials() }}
                                </span>
                            </span>
                        </label>
                    @endif
                </div>
            </header>

            {{-- Toast Global (Livewire + Session Flash) --}}
            <x-ui.toast />

            {{-- Conteúdo da Página --}}
            <main id="main-content" class="flex-1 w-full pb-24 lg:pb-10" tabindex="-1">
                {{ $slot }}
            </main>

            {{-- Bottom Navigation Bar Mobile (DaisyUI v5 Dock) --}}
            <nav
                aria-label="Navegação principal"
                class="dock dock-md lg:hidden bg-base-100/95 backdrop-blur-md border-t border-base-300 z-30 pb-safe"
            >
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    class="{{ request()->routeIs('dashboard') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
                    @if (request()->routeIs('dashboard')) aria-current="page" @endif
                >
                    @if (request()->routeIs('dashboard'))
                        <x-heroicon-s-home class="size-5" aria-hidden="true" />
                    @else
                        <x-heroicon-o-home class="size-5" aria-hidden="true" />
                    @endif
                    <span class="dock-label">Painel</span>
                </a>

                <a
                    href="{{ route('eventos.index') }}"
                    wire:navigate
                    class="{{ request()->routeIs('eventos.*') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
                    @if (request()->routeIs('eventos.*')) aria-current="page" @endif
                >
                    @if (request()->routeIs('eventos.*'))
                        <x-heroicon-s-calendar-days class="size-5" aria-hidden="true" />
                    @else
                        <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                    @endif
                    <span class="dock-label">Eventos</span>
                </a>

                <a
                    href="{{ $dockAction['href'] }}"
                    wire:navigate
                    class="{{ $dockAction['active'] ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
                    @if ($dockAction['active']) aria-current="page" @endif
                >
                    @if ($dockAction['icon'] === 'shopping-bag')
                        <x-heroicon-o-shopping-bag class="size-5" aria-hidden="true" />
                    @elseif ($dockAction['icon'] === 'document-text')
                        <x-heroicon-o-document-text class="size-5" aria-hidden="true" />
                    @else
                        <x-heroicon-o-user class="size-5" aria-hidden="true" />
                    @endif
                    <span class="dock-label">{{ $dockAction['label'] }}</span>
                </a>

                <a
                    href="{{ route('timeline.index') }}"
                    wire:navigate
                    class="{{ request()->routeIs('timeline.index') ? 'dock-active text-primary font-bold' : 'text-base-content/70' }}"
                    @if (request()->routeIs('timeline.index')) aria-current="page" @endif
                >
                    @if (request()->routeIs('timeline.index'))
                        <x-heroicon-s-sparkles class="size-5" aria-hidden="true" />
                    @else
                        <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
                    @endif
                    <span class="dock-label">Aura</span>
                </a>

                <label
                    for="app-drawer"
                    role="button"
                    tabindex="0"
                    @keydown.enter.prevent="document.getElementById('app-drawer').click()"
                    @keydown.space.prevent="document.getElementById('app-drawer').click()"
                    class="text-base-content/70 cursor-pointer"
                    aria-label="Mais opções de navegação"
                >
                    <x-heroicon-o-bars-3 class="size-5" aria-hidden="true" />
                    <span class="dock-label">Mais</span>
                </label>
            </nav>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════
             DRAWER LATERAL (Mobile: gaveta completa · Desktop: sidebar fixa)
             ══════════════════════════════════════════════════════════════════ --}}
        <aside class="drawer-side z-40" aria-label="Menu completo">
            <label for="app-drawer" aria-label="Fechar menu" class="drawer-overlay bg-neutral/40 backdrop-blur-[1px]"></label>

            <div class="w-72 min-h-full bg-base-100 border-r border-base-300 flex flex-col">
                {{-- Cabeçalho do Drawer / Sidebar --}}
                <div class="flex items-center justify-between px-4 py-4 border-b border-base-300/70">
                    <a
                        href="{{ route('dashboard') }}"
                        wire:navigate
                        class="flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-primary rounded-xl"
                        aria-label="Página Inicial do Movimento Canônico"
                    >
                        <x-app-logo-icon class="h-10 w-auto" />
                        <div class="leading-tight">
                            <p class="font-extrabold text-sm text-base-content">Movimento - Canônico</p>
                            <p class="text-[11px] font-semibold text-base-content/50">Sua Comunidade</p>
                        </div>
                    </a>

                    <label
                        for="app-drawer"
                        role="button"
                        tabindex="0"
                        @keydown.enter.prevent="document.getElementById('app-drawer').click()"
                        class="btn btn-ghost btn-circle btn-sm min-h-11 min-w-11 lg:hidden"
                        aria-label="Fechar menu"
                    >
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                    </label>
                </div>

                {{-- Links de Navegação por Grupo e Perfil --}}
                <nav class="flex-1 overflow-y-auto px-3 py-3" aria-label="Menu lateral">
                    <ul class="menu w-full p-0 gap-0.5">
                        <li class="menu-title text-[11px] uppercase tracking-wider text-base-content/50 font-bold px-3 pt-1">
                            Principal
                        </li>
                        <li>
                            <a href="{{ route('home') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('home') ? 'menu-active font-bold' : '' }}">
                                <x-heroicon-o-globe-alt class="size-5" aria-hidden="true" />
                                {{ __('Início') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('dashboard') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('dashboard') ? 'menu-active font-bold' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                <x-heroicon-o-home class="size-5" aria-hidden="true" />
                                {{ __('Painel') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('eventos.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('eventos.*') ? 'menu-active font-bold' : '' }}">
                                <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                                {{ __('Eventos') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('timeline.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('timeline.index') ? 'menu-active font-bold' : '' }}">
                                <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
                                {{ __('Aura') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ $meusDadosRoute }}" wire:navigate class="min-h-11 rounded-xl {{ $meusDadosActive ? 'menu-active font-bold' : '' }}">
                                <x-heroicon-o-user class="size-5" aria-hidden="true" />
                                {{ __('Meus Dados') }}
                            </a>
                        </li>

                        @if ($hasOperacao)
                            <li class="menu-title text-[11px] uppercase tracking-wider text-base-content/50 font-bold px-3 pt-4">
                                Operação
                            </li>
                            @if ($user->autorizaVisit())
                                <li>
                                    <a href="{{ route('minhas-fichas.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('minhas-fichas.*') ? 'menu-active font-bold' : '' }}">
                                        <x-heroicon-o-document-text class="size-5" aria-hidden="true" />
                                        {{ __('Minhas Fichas') }}
                                    </a>
                                </li>
                            @endif
                            @if ($user->hasRole('admin', 'sales'))
                                <li>
                                    <a href="{{ route('mercadinho.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('mercadinho.*') ? 'menu-active font-bold' : '' }}">
                                        <x-heroicon-o-shopping-bag class="size-5" aria-hidden="true" />
                                        {{ __('Mercadinho') }}
                                    </a>
                                </li>
                            @endif
                            @if ($user->hasRole('admin', 'dirig', 'sales', 'coord_equipe'))
                                <li>
                                    <a href="{{ route('trabalhadores.minha-equipe') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('trabalhadores.minha-equipe') ? 'menu-active font-bold' : '' }}">
                                        <x-heroicon-o-user-group class="size-5" aria-hidden="true" />
                                        {{ __('Minha Equipe') }}
                                    </a>
                                </li>
                            @endif
                            @if ($user->hasRole('admin', 'dirig', 'coord'))
                                <li>
                                    <a href="{{ route('mensagens.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('mensagens.*') ? 'menu-active font-bold' : '' }}">
                                        <x-heroicon-o-chat-bubble-left-right class="size-5" aria-hidden="true" />
                                        {{ __('Mensagens') }}
                                    </a>
                                </li>
                            @endif
                        @endif

                        @if ($hasAdmin)
                            <li class="menu-title text-[11px] uppercase tracking-wider text-base-content/50 font-bold px-3 pt-4">
                                Administração
                            </li>
                            @if ($user->isAdmin())
                                <li>
                                    <a href="{{ route('contatos.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('contatos.*') ? 'menu-active font-bold' : '' }}">
                                        <x-heroicon-o-phone class="size-5" aria-hidden="true" />
                                        {{ __('Contatos') }}
                                    </a>
                                </li>
                            @endif
                            @if ($user->hasRole('admin', 'dirig'))
                                <li>
                                    <a href="{{ route('configuracoes.index') }}" wire:navigate class="min-h-11 rounded-xl {{ request()->routeIs('configuracoes.*') ? 'menu-active font-bold' : '' }}">
                                        <x-heroicon-o-cog-6-tooth class="size-5" aria-hidden="true" />
                                        {{ __('Configurações') }}
                                    </a>
                                </li>
                            @endif
                        @endif
                    </ul>
                </nav>

                {{-- Rodapé do Drawer: Tema + Usuário + Sair --}}
                <div class="p-3 border-t border-base-300/80 space-y-3 bg-base-200/40 pb-safe">
                    {{-- Alternador de Tema --}}
                    <div
                        x-data="{ dark: window.canonicoTheme ? window.canonicoTheme.isDark() : false }"
                        x-on:canonico-theme-changed.window="dark = $event.detail.isDark"
                        class="flex items-center justify-between px-3 py-2 rounded-xl bg-base-100 border border-base-300/70"
                    >
                        <span class="text-xs font-semibold text-base-content/70 flex items-center gap-2">
                            <x-heroicon-o-moon x-show="dark" x-cloak class="size-4 text-primary" aria-hidden="true" />
                            <x-heroicon-o-sun x-show="!dark" class="size-4 text-warning" aria-hidden="true" />
                            <span x-text="dark ? 'Tema Escuro' : 'Tema Claro'"></span>
                        </span>
                        <input
                            type="checkbox"
                            class="toggle toggle-primary toggle-sm"
                            :checked="dark"
                            @change="window.canonicoTheme.toggle()"
                            aria-label="Alternar modo noturno"
                        />
                    </div>

                    @if ($user)
                        <div class="flex items-center gap-3 px-2 py-1">
                            <div class="avatar avatar-placeholder shrink-0">
                                <div class="bg-primary text-primary-content size-10 rounded-full text-xs font-extrabold flex items-center justify-center">
                                    <span>{{ $user->initials() }}</span>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-base-content truncate">{{ $user->name }}</p>
                                <p class="text-xs text-base-content/60 truncate">{{ $user->email }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <a
                                href="{{ route('settings.profile') }}"
                                wire:navigate
                                class="btn btn-ghost btn-sm min-h-11 border border-base-300 font-semibold"
                            >
                                <x-heroicon-o-cog-6-tooth class="size-4" aria-hidden="true" />
                                Conta
                            </a>

                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <button
                                    type="submit"
                                    class="btn btn-ghost btn-sm min-h-11 w-full text-error hover:bg-error/10 border border-base-300 font-semibold"
                                >
                                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" aria-hidden="true" />
                                    Sair
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    @livewireScripts
</body>

</html>
