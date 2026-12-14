<?php

use App\Models\Evento;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public Evento $evento;
    public string $search = '';
    public string $visitadorFiltro = '';

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedVisitadorFiltro(): void
    {
        $this->resetPage();
    }

    /**
     * Resolve as rotas de show, edit de acordo com o movimento do evento.
     */
    private function rotasPorMovimento(\App\Models\Ficha $ficha): array
    {
        return match ((int) $ficha->evento->idt_movimento) {
            \App\Models\TipoMovimento::VEM => ['show' => 'vem.show', 'edit' => 'vem.edit'],
            \App\Models\TipoMovimento::SGM => ['show' => 'sgm.show', 'edit' => 'sgm.edit'],
            \App\Models\TipoMovimento::ECC => ['show' => 'ecc.show', 'edit' => 'ecc.edit'],
            default => ['show' => 'vem.show', 'edit' => 'vem.edit'],
        };
    }

    public function atualizarVisitador(int $fichaId, ?string $visitadorId): void
    {
        try {
            $ficha = \App\Models\Ficha::findOrFail($fichaId);
            $visitadorIdVal = empty($visitadorId) ? null : (int) $visitadorId;

            $ficha->update([
                'idt_pessoa_visitacao' => $visitadorIdVal,
            ]);

            if ($visitadorIdVal) {
                $visitador = \App\Models\Pessoa::with('parceiro')->find($visitadorIdVal);
                $nomeLabel = $visitador->nom_pessoa;
                if ($visitador->parceiro) {
                    $nomeLabel .= ' & ' . $visitador->parceiro->nom_pessoa;
                }
                $msg = "A visitação de {$ficha->nom_apelido} foi atribuída a {$nomeLabel}.";
            } else {
                $msg = "A visitação de {$ficha->nom_apelido} está sem responsável designado.";
            }

            $this->dispatch('notify',
                message: $msg,
                type: 'sucesso'
            );
        } catch (\Exception $e) {
            $this->dispatch('notify',
                message: 'Erro ao designar visitador: ' . $e->getMessage(),
                type: 'erro'
            );
        }
    }

    public function with(): array
    {
        $eventoId = $this->evento->idt_evento;
        $visitadoresRaw = \App\Models\Pessoa::where(function ($query) use ($eventoId) {
            $query->whereHas('trabalhadores', function ($q) use ($eventoId) {
                $q->where('idt_evento', $eventoId)
                  ->whereHas('equipe', function ($qe) {
                      $qe->where('des_grupo', 'like', '%Visitação%');
                  });
            })
            ->orWhereHas('parceiro.trabalhadores', function ($q) use ($eventoId) {
                $q->where('idt_evento', $eventoId)
                  ->whereHas('equipe', function ($qe) {
                      $qe->where('des_grupo', 'like', '%Visitação%');
                  });
            });
        })
        ->with('parceiro')
        ->orderBy('nom_pessoa', 'asc')
        ->get();

        // De-duplicar casais
        $processed = [];
        $visitadores = $visitadoresRaw->reject(function ($v) use (&$processed) {
            if (in_array($v->idt_pessoa, $processed)) {
                return true;
            }
            if ($v->idt_parceiro) {
                $processed[] = $v->idt_parceiro;
            }
            return false;
        });

        $fichasQuery = \App\Models\Ficha::where('idt_evento', $this->evento->idt_evento)
            ->whereIn('tip_situacao', [
                \App\Enums\TipoSituacao::SELECIONADA,
                \App\Enums\TipoSituacao::CONTATO,
                \App\Enums\TipoSituacao::AGUARDANDO,
                \App\Enums\TipoSituacao::VISITADA,
                \App\Enums\TipoSituacao::CANCELADA,
                \App\Enums\TipoSituacao::DESISTENCIA,
            ])
            ->with(['evento'])
            ->when($this->visitadorFiltro, function ($query) {
                if ($this->visitadorFiltro === 'sem') {
                    return $query->whereNull('idt_pessoa_visitacao');
                }

                $visitadorId = (int) $this->visitadorFiltro;
                $v = \App\Models\Pessoa::find($visitadorId);
                if ($v && $v->idt_parceiro) {
                    return $query->whereIn('idt_pessoa_visitacao', [$visitadorId, $v->idt_parceiro]);
                }

                return $query->where('idt_pessoa_visitacao', $visitadorId);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nom_candidato', 'like', '%' . $this->search . '%')
                        ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                });
            });

        return [
            'fichas' => $fichasQuery->paginate(10),
            'visitadores' => $visitadores,
        ];
    }
}; ?>

<div class="space-y-5">
    {{-- Cabeçalho --}}
    <div>
        <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Designação e Acompanhamento de Visitas</h2>
        <p class="text-sm text-base-content/70 mt-0.5">Atribua os visitadores e acompanhe a situação do contato das fichas selecionadas para o evento.</p>
    </div>

    {{-- Filtros e Busca --}}
    <div class="flex flex-col sm:flex-row gap-3 bg-base-200/70 p-4 rounded-box border border-base-300 items-stretch sm:items-center justify-between">
        <div class="w-full sm:w-72">
            <select
                wire:model.live="visitadorFiltro"
                aria-label="Filtrar por Visitador"
                class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
            >
                <option value="">Todos os Visitadores</option>
                <option value="sem">Sem responsável designado</option>
                @foreach ($visitadores as $v)
                    @php
                        $nomeLabel = $v->nom_pessoa;
                        if ($v->parceiro) {
                            $nomeLabel .= ' & ' . $v->parceiro->nom_pessoa;
                        }
                    @endphp
                    <option value="{{ $v->idt_pessoa }}">{{ $nomeLabel }}</option>
                @endforeach
            </select>
        </div>

        <label class="input w-full sm:w-72 min-h-12 bg-base-100 border-base-300 flex items-center gap-2 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40">
            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar candidato..."
                aria-label="Buscar candidato"
                class="grow text-base sm:text-sm"
            />
        </label>
    </div>

    {{-- Lista Mobile (Cards) --}}
    <div class="space-y-3 lg:hidden" aria-live="polite">
        @forelse ($fichas as $ficha)
            @php
                $style = $ficha->tip_situacao->badge();
                $rotas = $this->rotasPorMovimento($ficha);
            @endphp
            <article
                wire:key="designar-ficha-mobile-{{ $ficha->idt_ficha }}"
                class="card bg-base-100 border border-base-300 shadow-xs"
            >
                <div class="card-body p-4 gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-bold text-base-content truncate">{{ $ficha->nom_candidato }}</h3>
                            <p class="text-xs text-base-content/60 mt-0.5">
                                {{ $ficha->nom_apelido ?: 'Sem apelido' }}
                                @if($ficha->dat_nascimento)
                                    <span> • {{ \Carbon\Carbon::parse($ficha->dat_nascimento)->age }} anos</span>
                                @endif
                            </p>
                        </div>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold shrink-0 {{ $style['light'] }} border">
                            {{ $ficha->tip_situacao->label() }}
                        </span>
                    </div>

                    <div class="flex items-start gap-2 text-sm text-base-content/75">
                        <x-heroicon-o-map-pin class="size-4 text-base-content/50 shrink-0 mt-0.5" aria-hidden="true" />
                        <span class="break-words">{{ $ficha->des_endereco ?: 'Endereço não informado' }}</span>
                    </div>

                    <div class="space-y-1.5">
                        <label for="visitador-mobile-{{ $ficha->idt_ficha }}" class="text-xs font-semibold text-base-content/70 block">
                            Responsável pela Visitação (Casal / Visitador)
                        </label>
                        <select
                            id="visitador-mobile-{{ $ficha->idt_ficha }}"
                            wire:change="atualizarVisitador({{ $ficha->idt_ficha }}, $event.target.value)"
                            class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                        >
                            <option value="">Sem responsável designado</option>
                            @foreach ($visitadores as $v)
                                @php
                                    $nomeLabel = $v->nom_pessoa;
                                    if ($v->parceiro) {
                                        $nomeLabel .= ' & ' . $v->parceiro->nom_pessoa;
                                    }
                                    if ($v->des_endereco) {
                                        $nomeLabel .= ' — ' . $v->des_endereco;
                                    }
                                @endphp
                                <option value="{{ $v->idt_pessoa }}" @selected($ficha->idt_pessoa_visitacao == $v->idt_pessoa || ($v->idt_parceiro && $ficha->idt_pessoa_visitacao == $v->idt_parceiro))>
                                    {{ $nomeLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-base-300/70">
                        <a
                            href="{{ route($rotas['show'], $ficha) }}"
                            class="btn btn-ghost min-h-12 gap-2 text-base-content"
                            title="Ver Detalhes"
                        >
                            <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                            <span>Detalhes</span>
                        </a>
                        <a
                            href="{{ route($rotas['edit'], $ficha) }}"
                            class="btn btn-ghost min-h-12 gap-2 text-base-content"
                            title="Editar Ficha"
                        >
                            <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                            <span>Editar</span>
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="card bg-base-100 border border-base-300 py-12 px-4 text-center items-center">
                <x-heroicon-o-document-magnifying-glass class="size-12 text-base-content/30 mb-2" aria-hidden="true" />
                <p class="text-sm font-medium text-base-content/60">Nenhuma ficha de visitação encontrada.</p>
            </div>
        @endforelse
    </div>

    {{-- Tabela Desktop --}}
    <div class="hidden lg:block overflow-x-auto rounded-box border border-base-300 bg-base-100 shadow-xs" aria-live="polite">
        <table class="table w-full">
            <thead class="bg-base-200/70 text-base-content">
                <tr>
                    <th scope="col">Candidato</th>
                    <th scope="col">Endereço do Candidato</th>
                    <th scope="col">Responsável pela Visitação (Casal / Visitador)</th>
                    <th scope="col">Situação</th>
                    <th scope="col" class="text-right">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($fichas as $ficha)
                    @php
                        $style = $ficha->tip_situacao->badge();
                        $rotas = $this->rotasPorMovimento($ficha);
                    @endphp
                    <tr wire:key="designar-ficha-{{ $ficha->idt_ficha }}" class="hover:bg-base-200/40">
                        {{-- Candidato --}}
                        <td>
                            <div class="font-semibold text-base-content">{{ $ficha->nom_candidato }}</div>
                            <div class="text-xs text-base-content/60">
                                {{ $ficha->nom_apelido ?: 'Sem apelido' }}
                                @if($ficha->dat_nascimento)
                                    <span class="text-base-content/50"> • {{ \Carbon\Carbon::parse($ficha->dat_nascimento)->age }} anos</span>
                                @endif
                            </div>
                        </td>

                        {{-- Endereço do Candidato --}}
                        <td>
                            <div class="text-sm text-base-content/80 max-w-xs truncate" title="{{ $ficha->des_endereco }}">
                                {{ $ficha->des_endereco ?: 'Endereço não informado' }}
                            </div>
                        </td>

                        {{-- Visitador Dropdown --}}
                        <td>
                            <div class="w-full max-w-md">
                                <select
                                    wire:change="atualizarVisitador({{ $ficha->idt_ficha }}, $event.target.value)"
                                    aria-label="Responsável pela visitação de {{ $ficha->nom_candidato }}"
                                    class="select select-sm w-full min-h-10 bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                >
                                    <option value="">Sem responsável designado</option>
                                    @foreach ($visitadores as $v)
                                        @php
                                            $nomeLabel = $v->nom_pessoa;
                                            if ($v->parceiro) {
                                                $nomeLabel .= ' & ' . $v->parceiro->nom_pessoa;
                                            }
                                            if ($v->des_endereco) {
                                                $nomeLabel .= ' — ' . $v->des_endereco;
                                            }
                                        @endphp
                                        <option value="{{ $v->idt_pessoa }}" @selected($ficha->idt_pessoa_visitacao == $v->idt_pessoa || ($v->idt_parceiro && $ficha->idt_pessoa_visitacao == $v->idt_parceiro))>
                                            {{ $nomeLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </td>

                        {{-- Situação --}}
                        <td>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $style['light'] }} border">
                                {{ $ficha->tip_situacao->label() }}
                            </span>
                        </td>

                        {{-- Ações --}}
                        <td class="text-right">
                            <div class="flex justify-end gap-1">
                                <a
                                    href="{{ route($rotas['show'], $ficha) }}"
                                    class="btn btn-ghost btn-square min-h-11 min-w-11 text-base-content/70 hover:text-primary"
                                    title="Ver Detalhes"
                                    aria-label="Ver detalhes de {{ $ficha->nom_candidato }}"
                                >
                                    <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                                </a>
                                <a
                                    href="{{ route($rotas['edit'], $ficha) }}"
                                    class="btn btn-ghost btn-square min-h-11 min-w-11 text-base-content/70 hover:text-primary"
                                    title="Editar Ficha"
                                    aria-label="Editar ficha de {{ $ficha->nom_candidato }}"
                                >
                                    <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-12">
                            <div class="flex flex-col items-center">
                                <x-heroicon-o-document-magnifying-glass class="size-12 text-base-content/30 mb-2" aria-hidden="true" />
                                <p class="text-sm font-medium text-base-content/60">Nenhuma ficha de visitação encontrada.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $fichas->links(data: ['scrollTo' => false]) }}
    </div>
</div>
