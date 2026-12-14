<?php

use App\Models\Evento;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public Evento $evento;
    public string $search = '';
    public string $equipeFiltroId = '';

    // Armazena apenas o ID, não o Model inteiro,
    // evitando o erro "Undefined array key" causado pela
    // (de)serialização Livewire de objetos Eloquent como arrays.
    public bool $showModalAvaliacao = false;
    public ?int $trabalhadorSelecionadoId = null;

    public array $formAvaliacao = [
        'ind_recomendado'    => false,
        'ind_lideranca'      => false,
        'ind_destaque'       => false,
        'ind_camiseta_pediu' => false,
        'ind_camiseta_pagou' => false,
        'ind_taxa_pagou'     => false,
    ];

    public bool $showModalAlterarEquipe = false;
    public ?int $alterarEquipeTrabalhadorId = null;
    public ?int $alterarEquipeId = null;
    public bool $alterarIndCoordenador = false;
    public bool $alterarIndPrimeiraVez = false;

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    public function abrirAvaliacao(int $idtTrabalhador): void
    {
        $trabalhador = \App\Models\Trabalhador::findOrFail($idtTrabalhador);

        // Guarda apenas o ID — seguro para serialização Livewire
        $this->trabalhadorSelecionadoId = $trabalhador->idt_trabalhador;

        $this->formAvaliacao = [
            'ind_recomendado'    => (bool) $trabalhador->ind_recomendado,
            'ind_lideranca'      => (bool) $trabalhador->ind_lideranca,
            'ind_destaque'       => (bool) $trabalhador->ind_destaque,
            'ind_camiseta_pediu' => (bool) $trabalhador->ind_camiseta_pediu,
            'ind_camiseta_pagou' => (bool) $trabalhador->ind_camiseta_pagou,
            'ind_taxa_pagou'     => (bool) $trabalhador->ind_taxa_pagou,
        ];

        $this->showModalAvaliacao = true;
    }

    public function fecharModalAvaliacao(): void
    {
        $this->showModalAvaliacao = false;
        $this->trabalhadorSelecionadoId = null;
    }

    public function salvarAvaliacao(): void
    {
        // Usa o ID salvo — não depende mais de array key no objeto serializado
        $trabalhador = \App\Models\Trabalhador::findOrFail($this->trabalhadorSelecionadoId);

        $trabalhador->update(array_merge($this->formAvaliacao, [
            'ind_avaliacao' => true,
        ]));

        $this->showModalAvaliacao = false;
        $this->trabalhadorSelecionadoId = null;
        $msg = 'Avaliação de ' . $trabalhador->pessoa->nom_pessoa . ' atualizada!';

        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function abrirAlterarEquipe(int $idtTrabalhador): void
    {
        $trabalhador = \App\Models\Trabalhador::findOrFail($idtTrabalhador);
        $this->alterarEquipeTrabalhadorId = $trabalhador->idt_trabalhador;
        $this->alterarEquipeId = $trabalhador->idt_equipe;
        $this->alterarIndCoordenador = (bool) $trabalhador->ind_coordenador;
        $this->alterarIndPrimeiraVez = (bool) $trabalhador->ind_primeira_vez;

        $this->showModalAlterarEquipe = true;
    }

    public function fecharModalAlterarEquipe(): void
    {
        $this->showModalAlterarEquipe = false;
        $this->alterarEquipeTrabalhadorId = null;
        $this->alterarEquipeId = null;
        $this->alterarIndCoordenador = false;
        $this->alterarIndPrimeiraVez = false;
    }

    public function salvarAlterarEquipe(): void
    {
        $trabalhador = \App\Models\Trabalhador::findOrFail($this->alterarEquipeTrabalhadorId);

        $trabalhador->update([
            'idt_equipe'       => $this->alterarEquipeId,
            'ind_coordenador'  => $this->alterarIndCoordenador,
            'ind_primeira_vez' => $this->alterarIndPrimeiraVez,
        ]);

        $this->showModalAlterarEquipe = false;
        $this->alterarEquipeTrabalhadorId = null;
        $this->alterarEquipeId = null;
        $this->alterarIndCoordenador = false;
        $this->alterarIndPrimeiraVez = false;
        $msg = 'Alocação de ' . $trabalhador->pessoa->nom_pessoa . ' atualizada!';

        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function removerTrabalhador(int $idtTrabalhador): void
    {
        $trabalhador = \App\Models\Trabalhador::findOrFail($idtTrabalhador);

        \Illuminate\Support\Facades\DB::transaction(function () use ($trabalhador) {
            \App\Models\Voluntario::where('idt_trabalhador', $trabalhador->idt_trabalhador)
                ->update(['idt_trabalhador' => null]);

            $trabalhador->delete();
        });

        $msg = 'Trabalhador removido e retornado para triagem.';
        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'info');
    }

    public function with(): array
    {
        return [
            // Apenas trabalhadores PENDENTES de avaliação aparecem aqui.
            // Os já avaliados (ind_avaliacao = true) vão para a aba Quadrante.
            'trabalhadores' => \App\Models\Trabalhador::query()
                ->select('trabalhador.*')
                ->join('pessoa', 'trabalhador.idt_pessoa', '=', 'pessoa.idt_pessoa')
                ->where('trabalhador.idt_evento', $this->evento->idt_evento)
                ->where('trabalhador.ind_avaliacao', false)
                ->with(['pessoa', 'equipe'])
                ->when($this->equipeFiltroId, function ($query) {
                    $query->where('trabalhador.idt_equipe', $this->equipeFiltroId);
                })
                ->when($this->search, function ($query) {
                    $query->where(function ($q) {
                        $q->where('pessoa.nom_pessoa', 'like', '%' . $this->search . '%')
                            ->orWhere('pessoa.nom_apelido', 'like', '%' . $this->search . '%');
                    });
                })
                ->orderBy('pessoa.nom_pessoa', 'asc')
                ->paginate(10),
            'equipes' => \App\Models\TipoEquipe::where('idt_movimento', $this->evento->movimento->idt_movimento)->get(),
        ];
    }
}; ?>

<div class="space-y-5">
    {{-- Cabeçalho e Ação Rápida --}}
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4">
        <div class="space-y-1">
            <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Equipe de Trabalho</h2>
            <p class="text-sm text-base-content/70">
                Trabalhadores pendentes de avaliação. Os já avaliados aparecem no Quadrante.
            </p>
        </div>

        <a
            href="{{ route('eventos.casais-visitacao', $evento) }}"
            wire:navigate
            class="btn btn-primary min-h-12 w-full sm:w-auto gap-2 font-bold shrink-0"
        >
            <x-heroicon-o-user-group class="size-5 shrink-0" aria-hidden="true" />
            <span>Casais de Visitação</span>
        </a>
    </div>

    {{-- Filtros --}}
    <div class="flex flex-col sm:flex-row gap-3 w-full border-t border-base-300 pt-4 sm:items-end">
        <fieldset class="fieldset w-full sm:w-56 p-0">
            <label for="trabalhadores-equipe-filtro" class="fieldset-legend text-xs font-semibold text-base-content/75 py-1">
                Equipe
            </label>
            <select
                id="trabalhadores-equipe-filtro"
                wire:model.live="equipeFiltroId"
                class="select min-h-12 w-full bg-base-100 border-base-300 focus:border-primary text-base sm:text-sm"
            >
                <option value="">Todas as equipes</option>
                @foreach ($equipes as $equipe)
                    <option value="{{ $equipe->idt_equipe }}">{{ $equipe->des_grupo }}</option>
                @endforeach
            </select>
        </fieldset>

        <fieldset class="fieldset w-full sm:w-72 p-0 sm:ml-auto">
            <label for="trabalhadores-search" class="fieldset-legend text-xs font-semibold text-base-content/75 py-1">
                Busca
            </label>
            <label class="input min-h-12 w-full bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                <input
                    id="trabalhadores-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Buscar trabalhador..."
                    class="grow text-base sm:text-sm"
                />
            </label>
        </fieldset>
    </div>

    {{-- Lista Mobile (Cards sem scroll horizontal) --}}
    <div class="space-y-3 md:hidden">
        @forelse ($trabalhadores as $trabalhador)
            @php
                $pessoa = $trabalhador->pessoa;
                $menor  = $pessoa->dat_nascimento && \Carbon\Carbon::parse($pessoa->dat_nascimento)->age < 18;
                $iniciais = mb_strtoupper(mb_substr($pessoa->nom_pessoa ?? '??', 0, 2));
            @endphp
            <article
                wire:key="mobile-trabalhador-{{ $trabalhador->idt_trabalhador }}"
                class="card bg-base-100 border border-base-300 shadow-xs"
            >
                <div class="card-body p-4 gap-3">
                    <div class="flex items-center gap-3">
                        <div class="avatar avatar-placeholder shrink-0">
                            <div class="w-10 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                <span>{{ $iniciais }}</span>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-base-content flex items-center gap-1.5 flex-wrap">
                                <span class="break-words">{{ $pessoa->nom_pessoa }}</span>
                                @if ($trabalhador->ind_coordenador)
                                    <x-heroicon-s-star
                                        class="size-4 text-warning shrink-0"
                                        title="Coordenador da Equipe"
                                        aria-label="Coordenador da Equipe"
                                    />
                                @endif
                            </div>
                            @if ($pessoa->nom_apelido)
                                <p class="text-xs text-base-content/60">{{ $pessoa->nom_apelido }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="badge badge-info badge-soft font-semibold">
                            {{ $trabalhador->equipe->des_grupo }}
                        </span>
                        @if ($menor)
                            <span class="badge badge-warning badge-soft font-semibold">Menor de Idade: Sim</span>
                        @else
                            <span class="badge badge-ghost font-medium">Menor de Idade: Não</span>
                        @endif
                    </div>

                    <div class="text-xs text-base-content/75 flex items-center gap-2 bg-base-200/50 rounded-xl px-3 py-2">
                        <x-heroicon-o-phone class="size-4 text-primary shrink-0" aria-hidden="true" />
                        <span class="tabular-nums font-medium">{{ $pessoa->tel_pessoa ?? '—' }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-1 border-t border-base-200">
                        <button
                            type="button"
                            wire:click="abrirAlterarEquipe({{ $trabalhador->idt_trabalhador }})"
                            class="btn btn-ghost btn-sm min-h-11 gap-1 font-semibold"
                        >
                            <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                            <span>Alocação</span>
                        </button>
                        <button
                            type="button"
                            wire:click="abrirAvaliacao({{ $trabalhador->idt_trabalhador }})"
                            class="btn btn-ghost btn-sm min-h-11 gap-1 text-primary font-semibold"
                        >
                            <x-heroicon-o-clipboard-document-check class="size-4" aria-hidden="true" />
                            <span>Avaliar</span>
                        </button>
                        <button
                            type="button"
                            wire:click="removerTrabalhador({{ $trabalhador->idt_trabalhador }})"
                            class="btn btn-ghost btn-sm min-h-11 gap-1 text-error hover:bg-error/10 font-semibold"
                        >
                            <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                            <span>Remover</span>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="card bg-base-100 border border-dashed border-base-300 p-8 text-center text-sm text-base-content/60">
                Nenhum trabalhador pendente de avaliação.
            </div>
        @endforelse
    </div>

    {{-- Tabela Desktop --}}
    <div class="hidden md:block overflow-x-auto rounded-box border border-base-300 bg-base-100 shadow-xs">
        <table class="table table-zebra w-full">
            <thead class="bg-base-200/70 text-base-content">
                <tr>
                    <th scope="col">Pessoa</th>
                    <th scope="col">Telefone</th>
                    <th scope="col">Equipe</th>
                    <th scope="col">Menor de Idade</th>
                    <th scope="col" class="text-right">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($trabalhadores as $trabalhador)
                    @php
                        $pessoa = $trabalhador->pessoa;
                        $menor  = $pessoa->dat_nascimento && \Carbon\Carbon::parse($pessoa->dat_nascimento)->age < 18;
                        $iniciais = mb_strtoupper(mb_substr($pessoa->nom_pessoa ?? '??', 0, 2));
                    @endphp
                    <tr wire:key="trabalhador-{{ $trabalhador->idt_trabalhador }}" class="hover:bg-base-200/50 transition-colors">
                        {{-- Pessoa --}}
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="avatar avatar-placeholder shrink-0">
                                    <div class="w-9 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                        <span>{{ $iniciais }}</span>
                                    </div>
                                </div>
                                <div>
                                    <div class="font-semibold text-base-content flex items-center gap-2">
                                        <span>{{ $pessoa->nom_pessoa }}</span>
                                        @if ($trabalhador->ind_coordenador)
                                            <x-heroicon-s-star
                                                class="size-4 text-warning shrink-0 cursor-default"
                                                title="Coordenador da Equipe"
                                                aria-label="Coordenador da Equipe"
                                            />
                                        @endif
                                    </div>
                                    <div class="text-xs text-base-content/60">{{ $pessoa->nom_apelido }}</div>
                                </div>
                            </div>
                        </td>

                        {{-- Telefone --}}
                        <td class="whitespace-nowrap">
                            <span class="text-sm text-base-content/80 tabular-nums">{{ $pessoa->tel_pessoa ?? '—' }}</span>
                        </td>

                        {{-- Equipe --}}
                        <td>
                            <span class="badge badge-info badge-soft badge-sm font-semibold">
                                {{ $trabalhador->equipe->des_grupo }}
                            </span>
                        </td>

                        {{-- Menor de Idade --}}
                        <td>
                            @if ($menor)
                                <span class="badge badge-warning badge-soft badge-sm font-semibold">Sim</span>
                            @else
                                <span class="badge badge-ghost badge-sm font-medium">Não</span>
                            @endif
                        </td>

                        {{-- Ações --}}
                        <td class="text-right whitespace-nowrap">
                            <div class="flex justify-end gap-1">
                                <button
                                    type="button"
                                    wire:click="abrirAlterarEquipe({{ $trabalhador->idt_trabalhador }})"
                                    title="Alterar Alocação"
                                    aria-label="Alterar alocação de {{ $pessoa->nom_pessoa }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-base-content/70 hover:text-primary"
                                >
                                    <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    wire:click="abrirAvaliacao({{ $trabalhador->idt_trabalhador }})"
                                    title="Avaliar"
                                    aria-label="Avaliar {{ $pessoa->nom_pessoa }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-base-content/70 hover:text-primary"
                                >
                                    <x-heroicon-o-clipboard-document-check class="size-5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    wire:click="removerTrabalhador({{ $trabalhador->idt_trabalhador }})"
                                    title="Remover"
                                    aria-label="Remover {{ $pessoa->nom_pessoa }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-error hover:bg-error/10"
                                >
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-10 text-base-content/60">
                            Nenhum trabalhador pendente de avaliação.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $trabalhadores->links(data: ['scrollTo' => false]) }}
    </div>

    {{-- Modal de Avaliação --}}
    @if ($showModalAvaliacao)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-avaliacao-title"
            x-data
            @keydown.escape.window="$wire.fecharModalAvaliacao()"
        >
            <div class="modal-box w-full sm:max-w-xl bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl shadow-2xl">
                <div class="flex justify-center pb-2 sm:hidden" aria-hidden="true">
                    <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
                </div>

                <form wire:submit="salvarAvaliacao" class="space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="modal-avaliacao-title" class="text-lg font-extrabold text-base-content">
                                Avaliação de Desempenho
                            </h3>
                            <p class="text-sm text-base-content/70 mt-1">
                                Gestão de indicadores e pagamentos para este evento.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="fecharModalAvaliacao"
                            class="btn btn-ghost btn-circle btn-sm min-h-11 min-w-11 -mr-2 text-base-content/60"
                            aria-label="Fechar modal"
                        >
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2 rounded-xl bg-base-200/50 border border-base-300 p-3.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-base-content/65 mb-2">
                                Perfil e Liderança
                            </p>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="formAvaliacao.ind_recomendado" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm text-base-content">Recomenda trabalhar novamente?</span>
                            </label>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="formAvaliacao.ind_lideranca" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm text-base-content">Potencial para liderança futura?</span>
                            </label>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="formAvaliacao.ind_destaque" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm text-base-content">Indicar para Coordenação Geral?</span>
                            </label>
                        </div>

                        <div class="space-y-2 rounded-xl bg-base-200/50 border border-base-300 p-3.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-base-content/65 mb-2">
                                Financeiro / Logística
                            </p>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="formAvaliacao.ind_camiseta_pediu" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm text-base-content">Pediu Camiseta</span>
                            </label>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="formAvaliacao.ind_camiseta_pagou" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm text-base-content">Pagou Camiseta</span>
                            </label>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="formAvaliacao.ind_taxa_pagou" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm text-base-content">Pagou Taxa de Inscrição</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-2 justify-end pt-3 border-t border-base-300">
                        <button
                            type="button"
                            wire:click="fecharModalAvaliacao"
                            class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                        >
                            Salvar Avaliação
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]" wire:click="fecharModalAvaliacao"></div>
        </div>
    @endif

    {{-- Modal de Alteração de Equipe e Função --}}
    @if ($showModalAlterarEquipe)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-alterar-equipe-title"
            x-data
            @keydown.escape.window="$wire.fecharModalAlterarEquipe()"
        >
            <div class="modal-box w-full sm:max-w-md bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl shadow-2xl">
                <div class="flex justify-center pb-2 sm:hidden" aria-hidden="true">
                    <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
                </div>

                <form wire:submit="salvarAlterarEquipe" class="space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="modal-alterar-equipe-title" class="text-lg font-extrabold text-base-content">
                                Alterar Equipe / Função
                            </h3>
                            <p class="text-sm text-base-content/70 mt-1">
                                Selecione a nova equipe e atualize as funções do trabalhador.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="fecharModalAlterarEquipe"
                            class="btn btn-ghost btn-circle btn-sm min-h-11 min-w-11 -mr-2 text-base-content/60"
                            aria-label="Fechar modal"
                        >
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="space-y-4">
                        <x-ui.select
                            label="Nova Equipe"
                            wire:model="alterarEquipeId"
                            placeholder="Selecione a equipe..."
                            required
                        >
                            @foreach ($equipes as $equipe)
                                <option value="{{ $equipe->idt_equipe }}">{{ $equipe->des_grupo }}</option>
                            @endforeach
                        </x-ui.select>

                        <div class="space-y-1">
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="alterarIndCoordenador" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm font-medium text-base-content">Coordenador da Equipe</span>
                            </label>
                            <label class="flex items-center gap-3 min-h-11 cursor-pointer select-none">
                                <input type="checkbox" wire:model="alterarIndPrimeiraVez" class="checkbox checkbox-primary checkbox-sm" />
                                <span class="text-sm font-medium text-base-content">Primeira vez trabalhando no evento</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-2 justify-end pt-3 border-t border-base-300">
                        <button
                            type="button"
                            wire:click="fecharModalAlterarEquipe"
                            class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                        >
                            Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]" wire:click="fecharModalAlterarEquipe"></div>
        </div>
    @endif
</div>
