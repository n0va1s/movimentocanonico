<x-layouts.mobile :title="'Perfil Usuario'">
    <section class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
        {{-- Breadcrumbs --}}
        <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
            <ul>
                <li>
                    <a href="/" wire:navigate class="inline-flex items-center gap-1 hover:text-primary min-h-8">
                        <x-heroicon-o-home class="size-4" aria-hidden="true" />
                        <span class="sr-only">Início</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('configuracoes.index') }}" wire:navigate class="hover:text-primary">
                        Configurações
                    </a>
                </li>
                <li aria-current="page" class="font-semibold text-base-content">Perfil de Usuário</li>
            </ul>
        </nav>

        {{-- Cabeçalho --}}
        <header class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Perfil
            </h1>
            <p class="text-sm text-base-content/70">
                Defina as permissões de acesso do usuário selecionando o perfil desejado para cada pessoa na lista abaixo.
            </p>
        </header>

        {{-- Filtros --}}
        <nav aria-label="Filtros de usuários" class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-4 sm:p-5">
                <form method="GET" action="{{ route('role.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                    <div class="md:col-span-4">
                        <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                            <input
                                type="search"
                                name="nome"
                                value="{{ request('nome') }}"
                                placeholder="Buscar por nome..."
                                aria-label="Buscar por nome"
                                class="grow text-base sm:text-sm"
                            />
                        </label>
                    </div>

                    <div class="md:col-span-3">
                        <x-ui.select name="perfil" aria-label="Filtrar por perfil">
                            <option value="all" @selected(request('perfil') == 'all' || !request('perfil'))>Todos os Perfis</option>
                            <option value="admin" @selected(request('perfil') == 'admin')>Admin</option>
                            <option value="coord" @selected(request('perfil') == 'coord')>Coordenador</option>
                            <option value="dirig" @selected(request('perfil') == 'dirig')>Dirigente</option>
                            <option value="user" @selected(request('perfil') == 'user')>Usuário</option>
                        </x-ui.select>
                    </div>

                    <div class="md:col-span-3">
                        <x-ui.select name="movimento" aria-label="Filtrar por movimento">
                            <option value="all" @selected(request('movimento') == 'all' || !request('movimento'))>Todos os Movimentos</option>
                            <option value="none" @selected(request('movimento') == 'none')>Sem Movimento</option>
                            @foreach ($movements as $mov)
                                <option value="{{ $mov->idt_movimento }}" @selected(request('movimento') == $mov->idt_movimento)>
                                    {{ $mov->des_sigla }} ({{ $mov->nom_movimento }})
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="md:col-span-2 flex gap-2">
                        <button type="submit" class="btn btn-primary min-h-12 flex-1 font-bold gap-2">
                            <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                            <span>Filtrar</span>
                        </button>
                        @if (request('nome') || (request('perfil') && request('perfil') !== 'all') || (request('movimento') && request('movimento') !== 'all'))
                            <a
                                href="{{ route('role.index') }}"
                                wire:navigate
                                class="btn btn-ghost min-h-12 min-w-12 border border-base-300"
                                aria-label="Limpar filtros"
                            >
                                <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </nav>

        {{-- Formulário de Perfis (Mobile: cards · Desktop: tabela em grid sem duplicação de inputs) --}}
        <form method="POST" action="{{ route('role.change') }}" class="space-y-4">
            @csrf

            <div class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
                {{-- Cabeçalho Desktop --}}
                <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-5 py-3.5 bg-base-200/70 border-b border-base-300 text-xs font-bold uppercase tracking-wider text-base-content/70">
                    <div class="lg:col-span-3">Nome</div>
                    <div class="lg:col-span-3">Email</div>
                    <div class="lg:col-span-3">Perfil</div>
                    <div class="lg:col-span-3">Movimento</div>
                </div>

                @php
                    $roleLabels = [
                        'user' => 'Usuário',
                        'admin' => 'Administrador',
                        'coord' => 'Coordenador',
                        'dirig' => 'Dirigente',
                    ];
                @endphp

                <div class="divide-y divide-base-300/70">
                    @forelse ($perfis as $pessoa)
                        <div class="p-4 lg:px-5 lg:py-3.5 grid grid-cols-1 lg:grid-cols-12 gap-3 lg:gap-4 lg:items-center hover:bg-base-200/40 transition-colors">
                            <div class="lg:col-span-3 min-w-0">
                                <p class="text-sm font-bold text-base-content truncate">
                                    {{ $pessoa->name ?? '-' }}
                                </p>
                                <p class="text-xs text-base-content/65 truncate lg:hidden mt-0.5">
                                    {{ $pessoa->email ?? '-' }}
                                </p>
                            </div>

                            <div class="hidden lg:block lg:col-span-3 min-w-0">
                                <p class="text-sm text-base-content/75 truncate">
                                    {{ $pessoa->email ?? '-' }}
                                </p>
                            </div>

                            <div class="lg:col-span-3">
                                <label for="role-{{ $pessoa->id }}" class="block text-xs font-semibold text-base-content/70 mb-1 lg:sr-only">
                                    Perfil de {{ $pessoa->name ?? 'usuário' }}
                                </label>
                                <select
                                    id="role-{{ $pessoa->id }}"
                                    name="role[{{ $pessoa->id ?? '' }}]"
                                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                >
                                    @foreach (['user', 'admin', 'coord', 'dirig'] as $role)
                                        <option value="{{ $role }}" @selected(strtolower($pessoa->role ?? '') == $role)>
                                            {{ $roleLabels[$role] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label for="movimento-{{ $pessoa->id }}" class="block text-xs font-semibold text-base-content/70 mb-1 lg:sr-only">
                                    Movimento de {{ $pessoa->name ?? 'usuário' }}
                                </label>
                                <select
                                    id="movimento-{{ $pessoa->id }}"
                                    name="movimento[{{ $pessoa->id ?? '' }}]"
                                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                >
                                    <option value="">Nenhum</option>
                                    @foreach ($movements as $mov)
                                        <option value="{{ $mov->idt_movimento }}" @selected(($pessoa->idt_movimento ?? '') == $mov->idt_movimento)>
                                            {{ $mov->des_sigla }} ({{ $mov->nom_movimento }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @empty
                        <div class="p-6">
                            <x-sem-registro icon="heroicon-o-users" title="Nenhum usuário encontrado" />
                        </div>
                    @endforelse
                </div>
            </div>

            @if ($perfis->isNotEmpty())
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2">
                        <x-heroicon-o-check class="size-5" aria-hidden="true" />
                        <span>Salvar</span>
                    </button>
                </div>
            @endif
        </form>

        <div class="pt-2">
            {{ $perfis->links() }}
        </div>
    </section>
</x-layouts.mobile>
