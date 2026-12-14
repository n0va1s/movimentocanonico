<?php

use App\Models\Evento;
use App\Models\Voluntario;
use App\Models\TipoEquipe;
use App\Models\Trabalhador;
use App\Models\Pessoa;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public Evento $evento;
    public string $search = '';
    public string $equipeFiltroId = '';
    public array $selectedEquipes = [];
    public array $indCoordenador = [];
    public array $indPrimeiraVez = [];

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    public function confirmarTrabalhador(int $idtPessoa): void
    {
        $idtEquipe   = $this->selectedEquipes[$idtPessoa] ?? null;
        $coordenador = (bool) ($this->indCoordenador[$idtPessoa] ?? false);
        $primeiraVez = (bool) ($this->indPrimeiraVez[$idtPessoa] ?? false);

        if (!$idtEquipe) {
            $msg = 'Selecione uma equipe antes de aprovar.';
            $this->dispatch('notify', message: $msg, type: 'info');
            $this->dispatch('toast', message: $msg, variant: 'warning');
            return;
        }

        // Evita duplicidade: verifica se já existe trabalhador para esta pessoa neste evento
        $jaExiste = Trabalhador::where('idt_evento', $this->evento->idt_evento)
            ->where('idt_pessoa', $idtPessoa)
            ->exists();

        if ($jaExiste) {
            $msg = 'Este voluntário já foi confirmado como trabalhador.';
            $this->dispatch('notify', message: $msg, type: 'info');
            $this->dispatch('toast', message: $msg, variant: 'info');
            return;
        }

        DB::transaction(function () use ($idtPessoa, $idtEquipe, $coordenador, $primeiraVez) {
            // Usa firstOrCreate para garantir idempotência mesmo em cliques rápidos
            $trabalhador = Trabalhador::firstOrCreate(
                [
                    'idt_evento' => $this->evento->idt_evento,
                    'idt_pessoa' => $idtPessoa,
                ],
                [
                    'idt_equipe'       => $idtEquipe,
                    'ind_coordenador'  => $coordenador,
                    'ind_primeira_vez' => $primeiraVez,
                ]
            );

            // Vincula todos os voluntários pendentes desta pessoa neste evento ao trabalhador criado
            Voluntario::where('idt_evento', $this->evento->idt_evento)
                ->where('idt_pessoa', $idtPessoa)
                ->whereNull('idt_trabalhador')
                ->update(['idt_trabalhador' => $trabalhador->idt_trabalhador]);
        });

        // Limpa a seleção para este voluntário
        unset($this->selectedEquipes[$idtPessoa]);
        unset($this->indCoordenador[$idtPessoa]);
        unset($this->indPrimeiraVez[$idtPessoa]);

        $msg = 'Voluntário confirmado como trabalhador!';
        $this->dispatch('notify', message: $msg, type: 'sucesso');
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function recusarTrabalhador(int $idtPessoa): void
    {
        Voluntario::where('idt_evento', $this->evento->idt_evento)
            ->where('idt_pessoa', $idtPessoa)
            ->whereNull('idt_trabalhador')
            ->delete();

        // Limpa a seleção para este voluntário (por precaução)
        unset($this->selectedEquipes[$idtPessoa]);
        unset($this->indCoordenador[$idtPessoa]);
        unset($this->indPrimeiraVez[$idtPessoa]);

        $msg = 'Voluntário recusado e removido da lista.';
        $this->dispatch('notify', message: $msg, type: 'sucesso');
        $this->dispatch('toast', message: $msg, variant: 'info');
    }

    public function with(): array
    {
        return [
            'voluntarios' => \App\Models\Pessoa::query()
                ->whereHas('voluntarios', function ($query) {
                    $query->where('idt_evento', $this->evento->idt_evento)
                        ->whereNull('idt_trabalhador')
                        ->when($this->equipeFiltroId, function ($q) {
                            $q->where('idt_equipe', $this->equipeFiltroId);
                        });
                })
                ->whereDoesntHave('voluntarios', function ($query) {
                    $query->where('idt_evento', $this->evento->idt_evento)
                        ->whereNotNull('idt_trabalhador');
                })
                ->with(['voluntarios' => function ($query) {
                    $query->where('idt_evento', $this->evento->idt_evento)
                        ->whereNull('idt_trabalhador')
                        ->with('equipe');
                }])
                ->when($this->search, function ($query) {
                    $query->where(function ($q) {
                        $q->where('nom_pessoa', 'like', '%' . $this->search . '%')
                            ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                    });
                })
                ->orderBy('nom_pessoa')
                ->paginate(12),
            'equipes' => TipoEquipe::where('idt_movimento', $this->evento->movimento->idt_movimento)->get(),
        ];
    }
}; ?>

<div class="space-y-5">
    {{-- Cabeçalho e Filtros --}}
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4">
        <div class="space-y-1">
            <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Triagem de Voluntários</h2>
            <p class="text-sm text-base-content/70">
                Analise os candidatos e aloque-os nas equipes correspondentes.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto sm:items-end">
            <fieldset class="fieldset w-full sm:w-52 p-0">
                <label for="voluntarios-equipe-filtro" class="fieldset-legend text-xs font-semibold text-base-content/75 py-1">
                    Equipe de interesse
                </label>
                <select
                    id="voluntarios-equipe-filtro"
                    wire:model.live="equipeFiltroId"
                    class="select min-h-12 w-full bg-base-100 border-base-300 focus:border-primary text-base sm:text-sm"
                >
                    <option value="">Todas as equipes</option>
                    @foreach ($equipes as $equipe)
                        <option value="{{ $equipe->idt_equipe }}">{{ $equipe->des_grupo }}</option>
                    @endforeach
                </select>
            </fieldset>

            <label class="input min-h-12 w-full sm:w-64 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Nome ou apelido..."
                    aria-label="Buscar voluntário por nome ou apelido"
                    class="grow text-base sm:text-sm"
                />
            </label>
        </div>
    </div>

    {{-- Grid de Cards de Voluntários --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse ($voluntarios as $pessoa)
            @php
                $iniciais = mb_strtoupper(mb_substr($pessoa->nom_pessoa ?? '??', 0, 2));
            @endphp
            <article
                wire:key="voluntario-{{ $pessoa->idt_pessoa }}"
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden flex flex-col"
            >
                {{-- Identidade --}}
                <div class="p-5 flex flex-col items-center text-center border-b border-base-300/70">
                    @if ($pessoa->foto?->url_foto)
                        <div class="avatar">
                            <div class="w-12 rounded-full ring-2 ring-base-300">
                                <img
                                    src="{{ asset('storage/' . $pessoa->foto->url_foto) }}"
                                    alt="{{ $pessoa->nom_pessoa }}"
                                    loading="lazy"
                                />
                            </div>
                        </div>
                    @else
                        <div class="avatar avatar-placeholder">
                            <div class="w-12 rounded-full bg-primary/15 text-primary text-sm font-extrabold">
                                <span>{{ $iniciais }}</span>
                            </div>
                        </div>
                    @endif

                    <h3 class="font-bold text-base-content leading-tight mt-2.5 break-words w-full">
                        {{ $pessoa->nom_pessoa }}
                    </h3>
                    @if ($pessoa->nom_apelido)
                        <p class="text-sm text-base-content/60 italic mt-0.5">"{{ $pessoa->nom_apelido }}"</p>
                    @endif
                </div>

                {{-- Contato e Idade --}}
                <div class="p-4 space-y-2.5 bg-base-200/40">
                    <div class="flex items-center gap-2.5 text-sm text-base-content/80">
                        <x-heroicon-o-phone class="size-4 text-primary shrink-0" aria-hidden="true" />
                        <span class="tabular-nums truncate">{{ $pessoa->tel_pessoa ?? 'Não informado' }}</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-sm text-base-content/80">
                        <x-heroicon-o-calendar class="size-4 text-primary shrink-0" aria-hidden="true" />
                        <span>{{ $pessoa->dat_nascimento ? $pessoa->dat_nascimento->age . ' anos' : 'Idade não informada' }}</span>
                    </div>
                </div>

                {{-- Equipes candidatadas --}}
                <div class="p-4 border-t border-base-300/70 flex-grow">
                    <p class="text-[11px] font-bold uppercase text-base-content/55 mb-2 tracking-wider">
                        Equipes que se candidatou:
                    </p>
                    <div class="space-y-2.5">
                        @forelse ($pessoa->voluntarios as $inscricao)
                            <div class="bg-base-200/50 p-2.5 rounded-xl border border-base-300/80">
                                <span class="badge badge-info badge-soft badge-sm font-bold uppercase">
                                    {{ $inscricao->equipe->des_grupo }}
                                </span>
                                @if ($inscricao->txt_habilidade)
                                    <p class="text-xs text-base-content/70 leading-relaxed italic border-t border-base-300/70 mt-2 pt-1.5">
                                        "{{ $inscricao->txt_habilidade }}"
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-base-content/50">Nenhuma inscrição registrada para este evento.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Aprovação --}}
                <div class="p-4 border-t border-base-300 bg-base-200/60 flex flex-col gap-2.5">
                    <p class="text-[11px] font-bold uppercase text-base-content/60 tracking-wider">
                        Aprovar candidato:
                    </p>

                    {{-- Coordenador --}}
                    <label class="flex items-center gap-2.5 min-h-10 text-xs font-medium text-base-content cursor-pointer select-none">
                        <input type="hidden" wire:model="indCoordenador.{{ $pessoa->idt_pessoa }}" value="0">
                        <input
                            type="checkbox"
                            wire:model="indCoordenador.{{ $pessoa->idt_pessoa }}"
                            value="1"
                            id="ind_coordenador_{{ $pessoa->idt_pessoa }}"
                            class="checkbox checkbox-primary checkbox-sm"
                        >
                        <span>Coordenador(a)</span>
                    </label>

                    {{-- Primeira vez --}}
                    <label class="flex items-center gap-2.5 min-h-10 text-xs font-medium text-base-content cursor-pointer select-none">
                        <input type="hidden" wire:model="indPrimeiraVez.{{ $pessoa->idt_pessoa }}" value="0">
                        <input
                            type="checkbox"
                            wire:model="indPrimeiraVez.{{ $pessoa->idt_pessoa }}"
                            value="1"
                            id="ind_primeira_vez_{{ $pessoa->idt_pessoa }}"
                            class="checkbox checkbox-primary checkbox-sm"
                        >
                        <span>Primeira vez</span>
                    </label>

                    <select
                        wire:model="selectedEquipes.{{ $pessoa->idt_pessoa }}"
                        aria-label="Selecionar equipe para {{ $pessoa->nom_pessoa }}"
                        class="select select-sm min-h-12 w-full bg-base-100 border-base-300 focus:border-primary text-sm"
                    >
                        <option value="">Selecione a equipe...</option>
                        @foreach ($equipes as $equipe)
                            <option value="{{ $equipe->idt_equipe }}">{{ $equipe->des_grupo }}</option>
                        @endforeach
                    </select>

                    <button
                        type="button"
                        wire:click="confirmarTrabalhador({{ $pessoa->idt_pessoa }})"
                        class="btn btn-primary min-h-12 w-full gap-2 font-bold"
                    >
                        <x-heroicon-o-check class="size-5 shrink-0" aria-hidden="true" />
                        <span>Aprovar</span>
                    </button>
                </div>

                {{-- Recusar --}}
                <div class="p-3 bg-base-200/40 border-t border-base-300">
                    <button
                        type="button"
                        wire:click="recusarTrabalhador({{ $pessoa->idt_pessoa }})"
                        wire:confirm="Tem certeza que deseja recusar e excluir este voluntário da lista?"
                        class="btn btn-ghost min-h-12 w-full text-error hover:bg-error/10 gap-2 font-semibold"
                    >
                        <x-heroicon-o-trash class="size-4 shrink-0" aria-hidden="true" />
                        <span>Recusar</span>
                    </button>
                </div>
            </article>
        @empty
            <div class="col-span-full py-12 px-4 flex flex-col items-center justify-center border-2 border-dashed border-base-300 rounded-box text-center">
                <x-heroicon-o-users class="size-12 text-base-content/30 mb-3" aria-hidden="true" />
                <p class="text-sm text-base-content/60">Nenhum voluntário pendente de triagem.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $voluntarios->links(data: ['scrollTo' => false]) }}
    </div>
</div>
