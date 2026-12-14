<x-layouts.mobile :title="'Contato'">
    <section class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
        {{-- Cabeçalho --}}
        <header class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Contatos
            </h1>
            <p class="text-sm text-base-content/70">
                Após responder exclua a mensagem
            </p>
        </header>

        {{-- Abas Pendentes / Resolvidos --}}
        @php $abaAtiva = $status ?? 'pendentes'; @endphp
        <nav aria-label="Status dos contatos" class="tabs tabs-box bg-base-100 border border-base-300 p-1.5 w-full sm:w-fit">
            <a
                href="{{ route('contatos.index', array_merge(request()->except('page'), ['status' => 'pendentes'])) }}"
                wire:navigate
                class="tab min-h-12 flex-1 sm:flex-none px-4 gap-2 font-bold {{ $abaAtiva === 'pendentes' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                @if ($abaAtiva === 'pendentes') aria-current="page" @endif
            >
                <x-heroicon-o-inbox class="size-5" aria-hidden="true" />
                <span>Pendentes</span>
            </a>
            <a
                href="{{ route('contatos.index', array_merge(request()->except('page'), ['status' => 'resolvidos'])) }}"
                wire:navigate
                class="tab min-h-12 flex-1 sm:flex-none px-4 gap-2 font-bold {{ $abaAtiva === 'resolvidos' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                @if ($abaAtiva === 'resolvidos') aria-current="page" @endif
            >
                <x-heroicon-o-archive-box class="size-5" aria-hidden="true" />
                <span>Resolvidos</span>
            </a>
        </nav>

        {{-- Filtros --}}
        <div class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-4 sm:p-5">
                <form method="GET" action="{{ route('contatos.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                    <input type="hidden" name="status" value="{{ $abaAtiva }}">

                    <div class="md:col-span-5">
                        <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                            <input
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                placeholder="Buscar por nome..."
                                aria-label="Buscar contato por nome"
                                class="grow text-base sm:text-sm"
                            />
                        </label>
                    </div>

                    <div class="md:col-span-4">
                        <x-ui.select name="idt_movimento" aria-label="Filtrar por movimento">
                            <option value="">Todos os Movimentos</option>
                            @foreach ($movimentos as $mov)
                                <option value="{{ $mov->idt_movimento }}" @selected($idt_movimento == $mov->idt_movimento)>
                                    {{ $mov->des_sigla }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="md:col-span-3 flex gap-2">
                        <button type="submit" class="btn btn-primary min-h-12 flex-1 font-bold gap-2">
                            <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                            <span>Filtrar</span>
                        </button>
                        @if ($search || $idt_movimento)
                            <a
                                href="{{ route('contatos.index', ['status' => $abaAtiva]) }}"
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
        </div>

        {{-- Lista de Contatos --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @forelse ($contatos as $contato)
                <article class="card bg-base-100 border border-base-300 shadow-xs hover:shadow-md transition-shadow overflow-hidden flex flex-col">
                    <div class="card-body p-5 flex-1 gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-base font-extrabold text-base-content leading-snug break-words min-w-0">
                                {{ $contato->nom_contato }}
                            </h2>
                            <x-badge-movimento :sigla="$contato->movimento->des_sigla" class="shrink-0" />
                        </div>

                        <div class="space-y-2 text-sm text-base-content/75">
                            @if ($contato->eml_contato)
                                <div class="flex items-center gap-2 min-w-0">
                                    <x-heroicon-o-envelope class="size-4 text-primary shrink-0" aria-hidden="true" />
                                    <span class="truncate" title="{{ $contato->eml_contato }}">{{ $contato->eml_contato }}</span>
                                </div>
                            @endif

                            <div class="flex items-center gap-2">
                                <x-heroicon-o-phone class="size-4 text-primary shrink-0" aria-hidden="true" />
                                <span>{{ $contato->tel_contato }}</span>
                            </div>
                        </div>

                        <div class="mt-1 text-sm text-base-content/85 bg-base-200/70 p-3.5 rounded-xl border border-base-300/80 max-h-28 overflow-y-auto break-words">
                            {{ $contato->txt_mensagem }}
                        </div>
                    </div>

                    <footer class="p-4 bg-base-200/40 border-t border-base-300/80 mt-auto">
                        @if ($abaAtiva === 'pendentes')
                            <form
                                method="POST"
                                action="{{ route('contatos.destroy', $contato->idt_contato) }}"
                                onsubmit="return confirm('Tem certeza que deseja concluir este contato?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-primary w-full min-h-12 font-bold gap-2">
                                    <x-heroicon-o-check class="size-5" aria-hidden="true" />
                                    <span>Concluir</span>
                                </button>
                            </form>
                        @else
                            <div class="badge badge-success badge-soft w-full min-h-11 py-2.5 gap-2 text-xs font-bold">
                                <x-heroicon-s-check-circle class="size-4 shrink-0" aria-hidden="true" />
                                <span>Resolvido em {{ $contato->deleted_at?->format('d/m/Y') }}</span>
                            </div>
                        @endif
                    </footer>
                </article>
            @empty
                <div class="col-span-full">
                    <x-sem-registro icon="heroicon-o-inbox" title="Nenhum contato encontrado" />
                </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $contatos->links() }}
        </div>
    </section>
</x-layouts.mobile>
