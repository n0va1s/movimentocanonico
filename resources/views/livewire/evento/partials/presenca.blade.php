<?php

/**
 * PRESENÇA
 * Campos necessários (migration):
 *   Schema::table('participante', fn($t) => $t->boolean('ind_presente')->default(false));
 *   Schema::table('trabalhador',  fn($t) => $t->boolean('ind_presente')->default(false));
 */

use App\Models\Evento;
use App\Models\Participante;
use App\Models\Trabalhador;
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;

new class extends Component {
    public Evento $evento;
    public string $search         = '';
    public string $filtroTipo     = 'todos';
    public string $equipeFiltroId = '';
    public string $grupoFiltro   = '';

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    public function togglePresenca(int $id, string $tipo): void
    {
        if ($tipo === 'participante') {
            $registro = Participante::findOrFail($id);
        } else {
            $registro = Trabalhador::findOrFail($id);
        }
        $registro->ind_presente = ! $registro->ind_presente;
        $registro->save();
        // Invalida o cache da propriedade computada
        unset($this->lista);
    }

    // Propriedade computada — não é serializada pelo Livewire,
    // resolve apenas na hora de renderizar a view.
    #[Computed]
    public function lista(): array
    {
        $search = $this->search;
        $items  = [];

        // 1. Carregar participantes se não houver filtro de equipe e se filtroTipo permitir
        if (!$this->equipeFiltroId && in_array($this->filtroTipo, ['todos', 'participantes'])) {
            $participantes = Participante::where('idt_evento', $this->evento->idt_evento)
                ->with('pessoa')
                ->when($this->grupoFiltro, fn($q) => $q->where('tip_cor_troca', $this->grupoFiltro))
                ->when($search, fn($q) => $q->whereHas('pessoa', fn($q2) =>
                    $q2->where('nom_pessoa', 'like', "%{$search}%")
                       ->orWhere('nom_apelido', 'like', "%{$search}%")
                ))
                ->get();

            foreach ($participantes as $p) {
                $corEnum = $p->tip_cor_troca ? \App\Enums\CorTroca::tryFrom(strtolower($p->tip_cor_troca)) : null;
                $grupo_cor_class = match ($corEnum) {
                    \App\Enums\CorTroca::VERMELHA => 'text-red-600 dark:text-red-400 font-semibold',
                    \App\Enums\CorTroca::AZUL => 'text-blue-600 dark:text-blue-400 font-semibold',
                    \App\Enums\CorTroca::VERDE => 'text-green-600 dark:text-green-400 font-semibold',
                    \App\Enums\CorTroca::AMARELA => 'text-amber-600 dark:text-amber-400 font-semibold',
                    \App\Enums\CorTroca::LARANJA => 'text-orange-600 dark:text-orange-400 font-semibold',
                    default => 'text-base-content/60 font-medium',
                };

                $items[] = [
                    'id'              => $p->idt_participante,
                    'tipo'            => 'participante',
                    'nome'            => $p->pessoa->nom_pessoa ?? '',
                    'apelido'         => $p->pessoa->nom_apelido ?? '',
                    'telefone'        => $p->pessoa->tel_pessoa ?? '',
                    'nascimento'      => $p->pessoa->dat_nascimento,
                    'ind_presente'    => (bool) $p->ind_presente,
                    'grupo'           => $p->tip_cor_troca ? ucfirst($p->tip_cor_troca) : 'Geral',
                    'grupo_cor_class' => $grupo_cor_class,
                    'ind_coordenador' => false,
                ];
            }
        }

        // 2. Carregar trabalhadores se não houver filtro de grupo e se filtroTipo permitir
        if (!$this->grupoFiltro && in_array($this->filtroTipo, ['todos', 'trabalhadores'])) {
            $trabalhadores = Trabalhador::where('idt_evento', $this->evento->idt_evento)
                ->whereHas('pessoa')
                ->with(['pessoa', 'equipe'])
                ->when($this->equipeFiltroId, fn($q) => $q->where('idt_equipe', $this->equipeFiltroId))
                ->when($search, fn($q) => $q->whereHas('pessoa', fn($q2) =>
                    $q2->where('nom_pessoa', 'like', "%{$search}%")
                       ->orWhere('nom_apelido', 'like', "%{$search}%")
                ))
                ->get();

            foreach ($trabalhadores as $t) {
                $items[] = [
                    'id'              => $t->idt_trabalhador,
                    'tipo'            => 'trabalhador',
                    'nome'            => $t->pessoa->nom_pessoa ?? '',
                    'apelido'         => $t->pessoa->nom_apelido ?? '',
                    'telefone'        => $t->pessoa->tel_pessoa ?? '',
                    'nascimento'      => $t->pessoa->dat_nascimento,
                    'ind_presente'    => (bool) $t->ind_presente,
                    'grupo'           => $t->equipe ? $t->equipe->des_grupo : 'Sem Equipe',
                    'grupo_cor_class' => 'text-base-content/60 font-medium',
                    'ind_coordenador' => (bool) $t->ind_coordenador,
                ];
            }
        }

        usort($items, fn($a, $b) => strcmp($a['nome'], $b['nome']));
        return $items;
    }

    public function with(): array
    {
        return [
            'equipes' => \App\Models\TipoEquipe::where('idt_movimento', $this->evento->movimento->idt_movimento)->get(),
        ];
    }
}; ?>

<div class="space-y-6">

    {{-- Cabeçalho --}}
    @php
        $lista      = $this->lista;
        $total      = count($lista);
        $presentes  = count(array_filter($lista, fn($i) => $i['ind_presente']));
    @endphp
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4">
        <div>
            <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Controle de Presença</h2>
            <p class="text-sm text-base-content/70 mt-0.5 tabular-nums">{{ $presentes }} presente(s) de {{ $total }} pessoa(s)</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 w-full lg:w-auto sm:items-end">
            <x-ui.select label="Equipe" wire:model.live="equipeFiltroId" class="w-full lg:w-44">
                <option value="">Todas as equipes</option>
                @foreach ($equipes as $eq)
                    <option value="{{ $eq->idt_equipe }}">{{ $eq->des_grupo }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Grupo" wire:model.live="grupoFiltro" class="w-full lg:w-44">
                <option value="">Todos os grupos</option>
                <option value="vermelha">Vermelha</option>
                <option value="azul">Azul</option>
                <option value="verde">Verde</option>
                <option value="amarela">Amarela</option>
                <option value="laranja">Laranja</option>
            </x-ui.select>

            <fieldset class="fieldset w-full lg:w-56 p-0">
                <label for="presenca-search" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                    <span>Busca</span>
                </label>
                <label class="input w-full min-h-12 bg-base-100 border-base-300 flex items-center gap-2 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40">
                    <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                    <input
                        id="presenca-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Nome ou apelido..."
                        class="grow text-base sm:text-sm"
                    />
                </label>
            </fieldset>
        </div>
    </div>

    {{-- Barra de progresso --}}
    @if($total > 0)
        @php $pct = round(($presentes / $total) * 100) @endphp
        <div aria-live="polite">
            <progress
                class="progress progress-success w-full h-2.5"
                value="{{ $pct }}"
                max="100"
                role="progressbar"
                aria-valuenow="{{ $pct }}"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-label="Percentual de presença confirmada"
            ></progress>
            <p class="text-xs font-medium text-base-content/60 mt-1 tabular-nums">{{ $pct }}% de presença confirmada</p>
        </div>
    @endif

    {{-- Lista Mobile (Cards) --}}
    <div class="space-y-2.5 md:hidden" aria-live="polite">
        @forelse ($lista as $item)
            @php
                $nasc  = $item['nascimento'] ? \Carbon\Carbon::parse($item['nascimento']) : null;
                $menor = $nasc && $nasc->age < 18;
                $iniciais = mb_strtoupper(mb_substr($item['nome'] ?: '?', 0, 2));
            @endphp
            <article
                wire:key="mobile-{{ $item['tipo'] }}-{{ $item['id'] }}"
                class="card bg-base-100 border border-base-300 shadow-xs"
            >
                <div class="card-body p-3.5 flex-row items-center gap-3">
                    <div class="avatar avatar-placeholder shrink-0">
                        <div class="w-10 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                            <span>{{ $iniciais }}</span>
                        </div>
                    </div>

                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="font-bold text-sm text-base-content flex items-center gap-1.5">
                            <span class="truncate">{{ $item['nome'] }}</span>
                            @if ($item['tipo'] === 'trabalhador' && $item['ind_coordenador'])
                                <x-heroicon-s-star class="size-4 text-warning shrink-0" title="Coordenador da Equipe" aria-hidden="true" />
                                <span class="sr-only">Coordenador da Equipe</span>
                            @endif
                        </div>

                        @if($item['apelido'] || $item['telefone'])
                            <p class="text-xs text-base-content/60 truncate">
                                {{ $item['apelido'] }}@if($item['apelido'] && $item['telefone']) • @endif{{ $item['telefone'] }}
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                            @if($item['tipo'] === 'trabalhador')
                                <span class="badge badge-primary badge-soft badge-xs font-semibold">Trabalhador</span>
                            @else
                                <span class="badge badge-info badge-soft badge-xs font-semibold">Participante</span>
                            @endif

                            @if($menor)
                                <span class="badge badge-warning badge-soft badge-xs font-semibold">Menor</span>
                            @endif

                            @if($item['grupo'])
                                <span class="text-xs {{ $item['grupo_cor_class'] }} leading-none">{{ $item['grupo'] }}</span>
                            @endif
                        </div>
                    </div>

                    <label class="min-h-12 min-w-12 flex items-center justify-center cursor-pointer shrink-0">
                        <input
                            type="checkbox"
                            class="toggle toggle-success"
                            @checked($item['ind_presente'])
                            wire:click="togglePresenca({{ $item['id'] }}, '{{ $item['tipo'] }}')"
                            aria-label="Marcar presença de {{ $item['nome'] }}"
                        />
                    </label>
                </div>
            </article>
        @empty
            <div class="card bg-base-100 border border-base-300 py-10 px-4 text-center text-sm text-base-content/60">
                Nenhuma pessoa encontrada.
            </div>
        @endforelse
    </div>

    {{-- Tabela Desktop --}}
    <div class="hidden md:block overflow-x-auto rounded-box border border-base-300 bg-base-100 shadow-xs" aria-live="polite">
        <table class="table w-full">
            <thead class="bg-base-200/70 text-base-content">
                <tr>
                    <th scope="col">Pessoa</th>
                    <th scope="col">Telefone</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Menor de Idade</th>
                    <th scope="col">Presente</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lista as $item)
                    @php
                        $nasc  = $item['nascimento'] ? \Carbon\Carbon::parse($item['nascimento']) : null;
                        $menor = $nasc && $nasc->age < 18;
                        $iniciais = mb_strtoupper(mb_substr($item['nome'] ?: '?', 0, 2));
                    @endphp
                    <tr wire:key="desktop-{{ $item['tipo'] }}-{{ $item['id'] }}" class="hover:bg-base-200/40">
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="avatar avatar-placeholder shrink-0">
                                    <div class="w-9 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                        <span>{{ $iniciais }}</span>
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-semibold text-base-content flex items-center gap-1.5">
                                        <span>{{ $item['nome'] }}</span>
                                        @if ($item['tipo'] === 'trabalhador' && $item['ind_coordenador'])
                                            <x-heroicon-s-star class="size-4 text-warning shrink-0" title="Coordenador da Equipe" aria-hidden="true" />
                                            <span class="sr-only">Coordenador da Equipe</span>
                                        @endif
                                    </div>
                                    @if($item['apelido'])
                                        <div class="text-xs text-base-content/60">{{ $item['apelido'] }}</div>
                                    @endif
                                    @if($item['grupo'])
                                        <div class="text-xs {{ $item['grupo_cor_class'] }} mt-0.5 leading-none">{{ $item['grupo'] }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td>
                            <span class="text-sm text-base-content/80 tabular-nums">{{ $item['telefone'] ?: '—' }}</span>
                        </td>

                        <td>
                            @if($item['tipo'] === 'trabalhador')
                                <span class="badge badge-primary badge-soft badge-sm font-semibold">Trabalhador</span>
                            @else
                                <span class="badge badge-info badge-soft badge-sm font-semibold">Participante</span>
                            @endif
                        </td>

                        <td>
                            @if($menor)
                                <span class="badge badge-warning badge-soft badge-sm font-semibold">Sim</span>
                            @else
                                <span class="badge badge-ghost badge-sm font-semibold">Não</span>
                            @endif
                        </td>

                        <td>
                            <label class="min-h-11 min-w-11 inline-flex items-center justify-center cursor-pointer">
                                <input
                                    type="checkbox"
                                    class="toggle toggle-success"
                                    @checked($item['ind_presente'])
                                    wire:click="togglePresenca({{ $item['id'] }}, '{{ $item['tipo'] }}')"
                                    aria-label="Marcar presença de {{ $item['nome'] }}"
                                />
                            </label>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-10 text-base-content/60">
                            Nenhuma pessoa encontrada.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
