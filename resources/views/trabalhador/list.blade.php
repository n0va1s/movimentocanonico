<x-layouts.mobile :title="'Trabalhador'">
    <div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- NAVEGAÇÃO (Breadcrumbs) --}}
        <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
            <ul>
                <li>
                    <a
                        href="/"
                        wire:navigate
                        class="inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded-md"
                        aria-label="Início"
                    >
                        <x-heroicon-o-home class="size-4" aria-hidden="true" />
                        <span class="sr-only">Início</span>
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('eventos.index') }}"
                        wire:navigate
                        class="hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded-md"
                    >
                        Eventos
                    </a>
                </li>
                <li aria-current="page" class="font-semibold text-base-content">
                    Trabalhadores
                </li>
            </ul>
        </nav>

        {{-- CABEÇALHO --}}
        <header class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                    Lista de Trabalhadores
                </h1>
                @if ($evento?->exists)
                    <p class="text-sm sm:text-base text-base-content/70 mt-1 break-words">
                        Evento: <strong class="font-bold text-base-content">{{ $evento->des_evento }}</strong>
                    </p>
                @endif
            </div>

            <div class="shrink-0">
                <span class="badge badge-primary badge-soft badge-lg font-bold gap-1.5 tabular-nums">
                    <x-heroicon-o-users class="size-4" aria-hidden="true" />
                    {{ $trabalhadores->total() }} {{ $trabalhadores->total() === 1 ? 'trabalhador' : 'trabalhadores' }}
                </span>
            </div>
        </header>

        {{-- FILTROS DE BUSCA --}}
        <section aria-label="Filtros de busca" class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-4 sm:p-5">
                <form
                    method="GET"
                    action="{{ route('trabalhadores.index') }}"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end"
                >
                    <input type="hidden" name="evento" value="{{ $evento?->idt_evento }}">

                    <div class="lg:col-span-5">
                        <x-ui.input
                            name="search"
                            id="search"
                            label="Buscar"
                            :value="$search"
                            placeholder="Buscar por nome ou apelido"
                        />
                    </div>

                    <div class="lg:col-span-4">
                        <x-ui.select
                            name="equipe"
                            id="equipe"
                            label="Equipes"
                            placeholder="Equipe"
                        >
                            @foreach ($equipes as $equipe)
                                <option
                                    value="{{ $equipe->idt_equipe }}"
                                    @selected(old('idt_equipe', $idt_equipe) == $equipe->idt_equipe)
                                >
                                    {{ $equipe->des_grupo }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 flex flex-col sm:flex-row gap-2">
                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 flex-1 font-bold gap-2"
                        >
                            <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                            <span>Buscar</span>
                        </button>

                        @if ($search || $idt_equipe)
                            <a
                                href="{{ route('trabalhadores.index', ['evento' => $evento]) }}"
                                wire:navigate
                                class="btn btn-ghost min-h-12 border border-base-300 font-semibold gap-2"
                            >
                                <x-heroicon-o-x-circle class="size-5" aria-hidden="true" />
                                <span>Limpar</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        {{-- LISTAGEM DE TRABALHADORES --}}
        <section aria-label="Resultados de trabalhadores">
            @if ($trabalhadores->isNotEmpty())
                {{-- VISÃO MOBILE: Cards empilhados (zero scroll horizontal em 320–390px) --}}
                <div class="space-y-3 md:hidden">
                    @foreach ($trabalhadores as $trabalhador)
                        @php
                            $iniciais = collect(explode(' ', trim($trabalhador->pessoa->nom_pessoa)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($w) => mb_substr($w, 0, 1))
                                ->implode('');
                        @endphp

                        <article class="card bg-base-100 border border-base-300 shadow-xs">
                            <div class="card-body p-4 gap-3">
                                <div class="flex items-center gap-3">
                                    @if ($trabalhador->pessoa->foto && $trabalhador->pessoa->foto->url_foto)
                                        <div class="avatar shrink-0">
                                            <div class="w-11 rounded-full ring-2 ring-base-300">
                                                <img
                                                    src="{{ asset('storage/' . $trabalhador->pessoa->foto->url_foto) }}"
                                                    alt="Foto de {{ $trabalhador->pessoa->nom_pessoa }}"
                                                    loading="lazy"
                                                />
                                            </div>
                                        </div>
                                    @else
                                        <div class="avatar avatar-placeholder shrink-0" aria-hidden="true">
                                            <div class="w-11 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                                @if ($iniciais)
                                                    <span>{{ $iniciais }}</span>
                                                @else
                                                    <x-heroicon-o-user class="size-5" />
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <h2 class="text-sm font-extrabold text-base-content truncate">
                                            {{ $trabalhador->pessoa->nom_pessoa }}
                                        </h2>
                                        @if ($trabalhador->pessoa->nom_apelido)
                                            <p class="text-xs text-base-content/65 truncate">
                                                {{ $trabalhador->pessoa->nom_apelido }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-1.5 text-xs text-base-content/80 pt-2 border-t border-base-300/70">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-base-content/60">Equipe</span>
                                        <span class="badge badge-ghost badge-sm font-semibold">
                                            {{ $trabalhador->equipe->des_grupo }}
                                        </span>
                                    </div>

                                    @if ($trabalhador->pessoa->tel_pessoa)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-base-content/60">Telefone</span>
                                            <span class="font-medium tabular-nums">{{ $trabalhador->pessoa->tel_pessoa }}</span>
                                        </div>
                                    @endif

                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-base-content/60">Coordenador(a)</span>
                                        @if ($trabalhador->ind_coordenador)
                                            <span class="badge badge-primary badge-soft badge-sm font-bold gap-1">
                                                <x-heroicon-s-star class="size-3" aria-hidden="true" />
                                                Sim
                                            </span>
                                        @else
                                            <span class="text-base-content/60">Não</span>
                                        @endif
                                    </div>

                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-base-content/60">Primeira vez</span>
                                        @if ($trabalhador->ind_primeira_vez)
                                            <span class="badge badge-warning badge-soft badge-sm font-bold gap-1">
                                                <x-heroicon-s-sparkles class="size-3" aria-hidden="true" />
                                                Sim
                                            </span>
                                        @else
                                            <span class="text-base-content/60">Não</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- VISÃO DESKTOP: Tabela DaisyUI v5 --}}
                <div class="hidden md:block card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="table table-zebra">
                            <thead class="bg-base-200/80 text-base-content">
                                <tr>
                                    <th scope="col" class="font-bold">Foto</th>
                                    <th scope="col" class="font-bold">Nome</th>
                                    <th scope="col" class="font-bold">Apelido</th>
                                    <th scope="col" class="font-bold">Telefone</th>
                                    <th scope="col" class="font-bold">Equipe</th>
                                    <th scope="col" class="font-bold">Coordenador(a)</th>
                                    <th scope="col" class="font-bold">Primeira vez</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($trabalhadores as $trabalhador)
                                    @php
                                        $iniciais = collect(explode(' ', trim($trabalhador->pessoa->nom_pessoa)))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn ($w) => mb_substr($w, 0, 1))
                                            ->implode('');
                                    @endphp
                                    <tr class="hover:bg-base-200/50 transition-colors">
                                        <td>
                                            @if ($trabalhador->pessoa->foto && $trabalhador->pessoa->foto->url_foto)
                                                <div class="avatar">
                                                    <div class="w-10 rounded-full ring-1 ring-base-300">
                                                        <img
                                                            src="{{ asset('storage/' . $trabalhador->pessoa->foto->url_foto) }}"
                                                            alt="Foto de {{ $trabalhador->pessoa->nom_pessoa }}"
                                                            loading="lazy"
                                                        />
                                                    </div>
                                                </div>
                                            @else
                                                <div class="avatar avatar-placeholder" aria-hidden="true">
                                                    <div class="w-10 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                                        @if ($iniciais)
                                                            <span>{{ $iniciais }}</span>
                                                        @else
                                                            <x-heroicon-o-user class="size-5" />
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </td>

                                        <td class="font-bold text-base-content">
                                            {{ $trabalhador->pessoa->nom_pessoa }}
                                        </td>

                                        <td class="text-base-content/80">
                                            {{ $trabalhador->pessoa->nom_apelido ?: '—' }}
                                        </td>

                                        <td class="text-base-content/80 tabular-nums">
                                            {{ $trabalhador->pessoa->tel_pessoa ?: '—' }}
                                        </td>

                                        <td>
                                            <span class="badge badge-ghost badge-sm font-semibold">
                                                {{ $trabalhador->equipe->des_grupo }}
                                            </span>
                                        </td>

                                        <td>
                                            @if ($trabalhador->ind_coordenador)
                                                <span class="badge badge-primary badge-soft badge-sm font-bold gap-1">
                                                    <x-heroicon-s-star class="size-3" aria-hidden="true" />
                                                    Sim
                                                </span>
                                            @else
                                                <span class="text-base-content/60">Não</span>
                                            @endif
                                        </td>

                                        <td>
                                            @if ($trabalhador->ind_primeira_vez)
                                                <span class="badge badge-warning badge-soft badge-sm font-bold gap-1">
                                                    <x-heroicon-s-sparkles class="size-3" aria-hidden="true" />
                                                    Sim
                                                </span>
                                            @else
                                                <span class="text-base-content/60">Não</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="card bg-base-100 border border-dashed border-base-300 shadow-xs">
                    <div class="card-body items-center text-center p-8 sm:p-12 gap-3">
                        <div class="inline-flex items-center justify-center size-16 rounded-2xl bg-base-200 text-base-content/45">
                            <x-heroicon-o-briefcase class="size-9" aria-hidden="true" />
                        </div>
                        <h2 class="text-lg font-extrabold text-base-content">
                            {{ __('messages.empty.trabalhador.title') }}
                        </h2>
                        <p class="text-sm text-base-content/70 max-w-md">
                            {{ __('messages.empty.trabalhador.description') }}
                        </p>
                    </div>
                </div>
            @endif
        </section>

        {{-- PAGINAÇÃO --}}
        @if ($trabalhadores->hasPages())
            <div class="pt-1">
                {{ $trabalhadores->links() }}
            </div>
        @endif
    </div>
</x-layouts.mobile>
