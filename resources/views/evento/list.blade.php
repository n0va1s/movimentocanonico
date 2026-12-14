<x-layouts.mobile title="Eventos">
    <section class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- Cabeçalho --}}
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight">
                    Eventos
                </h1>
                <p class="text-sm text-base-content/70 mt-1">
                    Visualize os próximos encontros, pós-encontros e desafios.
                </p>
            </div>

            @if (Auth::user()->isAdmin())
                <a
                    href="{{ route('eventos.create') }}"
                    wire:navigate
                    class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2 shrink-0"
                >
                    <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                    <span>Novo Evento</span>
                </a>
            @endif
        </header>

        {{-- Aviso informativo --}}
        <div role="note" class="alert alert-warning alert-soft border border-warning/25 text-sm">
            <x-heroicon-o-information-circle class="size-5 shrink-0" aria-hidden="true" />
            <span>Os eventos só estarão disponíveis para pessoas que já fizeram os encontros.</span>
        </div>

        {{-- Abas Ativos / Encerrados para Admin e Dirigente --}}
        @if (Auth::user()?->isAdmin() || Auth::user()?->isDirig())
            <nav aria-label="Status dos eventos" class="tabs tabs-box bg-base-100 border border-base-300 p-1.5 grid grid-cols-2 sm:inline-grid sm:w-auto">
                <a
                    href="{{ route('eventos.index', array_merge(request()->except('page'), ['status' => 'ativos'])) }}"
                    wire:navigate
                    class="tab min-h-12 gap-2 font-bold {{ ($status ?? 'ativos') === 'ativos' ? 'tab-active bg-primary text-primary-content' : 'text-base-content/70 hover:text-base-content' }}"
                    @if (($status ?? 'ativos') === 'ativos') aria-current="page" @endif
                >
                    <x-heroicon-o-calendar class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">Eventos Ativos</span>
                </a>
                <a
                    href="{{ route('eventos.index', array_merge(request()->except('page'), ['status' => 'encerrados'])) }}"
                    wire:navigate
                    class="tab min-h-12 gap-2 font-bold {{ ($status ?? 'ativos') === 'encerrados' ? 'tab-active bg-primary text-primary-content' : 'text-base-content/70 hover:text-base-content' }}"
                    @if (($status ?? 'ativos') === 'encerrados') aria-current="page" @endif
                >
                    <x-heroicon-o-archive-box class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">Eventos Encerrados</span>
                </a>
            </nav>
        @endif

        {{-- Filtros --}}
        @php
            $hasActiveFilters = (bool) ($search || $idt_movimento || ($tip_evento ?? null));
        @endphp
        <nav
            x-data="{ isFiltersOpen: {{ $hasActiveFilters ? 'true' : 'false' }} }"
            aria-label="Filtros de eventos"
            class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5"
        >
            {{-- Botão Expansível Mobile --}}
            <button
                type="button"
                @click="isFiltersOpen = !isFiltersOpen"
                :aria-expanded="isFiltersOpen"
                aria-controls="eventos-filtros-form"
                class="md:hidden w-full min-h-12 flex items-center justify-between text-base-content font-bold text-sm rounded-xl px-1 focus-visible:outline-2 focus-visible:outline-primary"
            >
                <span class="flex items-center gap-2">
                    <x-heroicon-o-funnel class="size-5 text-base-content/60" aria-hidden="true" />
                    <span>Filtrar Eventos</span>
                    @if ($hasActiveFilters)
                        <span class="badge badge-primary badge-xs" aria-label="Filtros ativos"></span>
                    @endif
                </span>
                <x-heroicon-o-chevron-down
                    class="size-5 text-base-content/60 transition-transform duration-200"
                    x-bind:class="isFiltersOpen ? 'rotate-180' : ''"
                    aria-hidden="true"
                />
            </button>

            {{-- Formulário Responsivo --}}
            <div
                id="eventos-filtros-form"
                x-bind:class="isFiltersOpen ? 'block mt-3 md:mt-0' : 'hidden md:block'"
            >
                <form method="GET" action="{{ route('eventos.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-center">
                    <input type="hidden" name="status" value="{{ $status ?? 'ativos' }}">

                    <div class="md:col-span-4">
                        <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                            <input
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Buscar por descrição ou número..."
                                aria-label="Buscar por descrição ou número"
                                class="grow text-base sm:text-sm min-w-0"
                            />
                        </label>
                    </div>

                    <div class="md:col-span-3">
                        <select
                            name="idt_movimento"
                            aria-label="Filtrar por movimento"
                            class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                        >
                            <option value="">Todos os Movimentos</option>
                            @foreach ($movimentos as $mov)
                                <option value="{{ $mov->idt_movimento }}" @selected($idt_movimento == $mov->idt_movimento)>
                                    {{ $mov->des_sigla }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <select
                            name="tip_evento"
                            aria-label="Filtrar por tipo de evento"
                            class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                        >
                            <option value="" @selected(empty($tip_evento))>Todos os Tipos</option>
                            <option value="P" @selected(($tip_evento ?? null) === 'P')>Pós-encontro</option>
                            <option value="D" @selected(($tip_evento ?? null) === 'D')>Desafio</option>
                            <option value="E" @selected(($tip_evento ?? null) === 'E')>Encontro Anual</option>
                        </select>
                    </div>

                    <div class="md:col-span-2 flex items-center gap-2">
                        <button type="submit" class="btn btn-primary min-h-12 flex-1 font-bold">
                            Filtrar
                        </button>
                        @if ($hasActiveFilters)
                            <a
                                href="{{ route('eventos.index', ['status' => $status ?? 'ativos']) }}"
                                wire:navigate
                                class="btn btn-ghost min-h-12 min-w-12 border border-base-300"
                                aria-label="Limpar filtros"
                                title="Limpar filtros"
                            >
                                <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </nav>

        {{-- Grid de Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @forelse ($eventos as $evento)
                <article class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden hover:shadow-md transition-shadow duration-200 flex flex-col">

                    <div class="px-5 pt-5 flex justify-between items-center gap-2">
                        <span class="badge badge-ghost badge-sm font-black uppercase tracking-wider tabular-nums">
                            Nº {{ $evento->num_evento }}
                        </span>
                        <x-badge-movimento :sigla="$evento->movimento->des_sigla" />
                    </div>

                    <div class="p-5 flex-1 flex flex-col">
                        <h2 class="text-lg font-extrabold text-base-content mb-3 line-clamp-2 min-h-[3.5rem]">
                            {{ $evento->des_evento }}
                        </h2>

                        <div class="space-y-2.5 mt-auto">
                            <div class="flex items-center gap-2 text-base-content/80 text-sm">
                                <x-heroicon-o-calendar class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                <span>{{ $evento->getDataInicioFormatada() }} a {{ $evento->getDataTerminoFormatada() }}</span>
                            </div>

                            <div class="flex items-center justify-between gap-2 text-base-content/65 text-xs font-bold uppercase tracking-wider">
                                <div class="flex items-center gap-2 min-w-0">
                                    <x-heroicon-o-tag class="size-4 shrink-0" aria-hidden="true" />
                                    <span class="truncate">{{ $evento->tip_evento->label() }}</span>
                                </div>

                                @can('acessar-gerenciamento-evento', $evento)
                                    <a
                                        href="{{ route('eventos.gerenciamento', $evento) }}"
                                        wire:navigate
                                        title="Gerenciamento"
                                        aria-label="Gerenciamento do evento {{ $evento->des_evento }}"
                                        class="btn btn-ghost btn-circle min-h-12 min-w-12 -mr-2 text-base-content/60 hover:text-primary shrink-0"
                                    >
                                        <x-heroicon-o-cog-6-tooth class="size-6" aria-hidden="true" />
                                    </a>
                                @endcan
                            </div>
                        </div>
                    </div>

                    <footer class="p-4 bg-base-200/60 border-t border-base-300/80 mt-auto">
                        {{-- Botão de participação — visível para todos os perfis --}}
                        @if ($evento->ja_inscrito_participante || $evento->ja_inscrito_voluntario)
                            <div class="w-full min-h-12 px-4 rounded-xl bg-success/12 text-success border border-success/30 font-bold text-sm text-center flex items-center justify-center gap-2">
                                <x-heroicon-s-check-circle class="size-5 shrink-0" aria-hidden="true" />
                                <span>Inscrição Confirmada</span>
                            </div>
                        @else
                            @php
                                $tipoValue = $evento->tip_evento instanceof \UnitEnum ? $evento->tip_evento->value : $evento->tip_evento;
                            @endphp

                            @if ($tipoValue === 'E' && auth()->user()->pessoa)
                                <a
                                    href="{{ route('trabalhadores.create', ['evento' => $evento]) }}"
                                    wire:navigate
                                    class="btn btn-primary min-h-12 w-full font-bold"
                                >
                                    Quero Trabalhar
                                </a>
                            @elseif (Auth::user()->pessoa)
                                @php
                                    $textoBotao = ($tipoValue === 'P') ? 'Vou Participar' : 'Bora pro Desafio';
                                @endphp

                                <form
                                    method="POST"
                                    action="{{ route('participantes.confirm', ['evento' => $evento, 'pessoa' => Auth::user()->pessoa]) }}"
                                    x-data="{ submitting: false }"
                                    @submit="submitting = true"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        :disabled="submitting"
                                        class="btn btn-primary min-h-12 w-full font-bold gap-2"
                                    >
                                        <span x-show="submitting" x-cloak class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                                        <span>{{ $textoBotao }}</span>
                                    </button>
                                </form>
                            @else
                                <a
                                    href="{{ route('pessoas.create') }}"
                                    wire:navigate
                                    class="btn btn-primary min-h-12 w-full font-bold"
                                >
                                    Completar Cadastro
                                </a>
                            @endif
                        @endif
                    </footer>
                </article>
            @empty
                <div class="col-span-full">
                    <x-sem-registro icon="heroicon-o-calendar" title="Nenhum evento encontrado" />
                </div>
            @endforelse
        </div>

        @if ($eventos->hasPages())
            <div class="pt-2">
                {{ $eventos->links() }}
            </div>
        @endif
    </section>
</x-layouts.mobile>
