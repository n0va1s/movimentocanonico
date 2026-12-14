<?php

use App\Models\Evento;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Enums\CorTroca;

new class extends Component {
    use WithPagination;

    public Evento $evento;
    public string $search = '';
    public string $corTroca = '';
    public string $sortColumn = 'nom_pessoa';
    public string $sortDirection = 'asc';

    public bool $showModalParentesco = false;
    public ?int $parentescoParticipanteId = null;
    public string $desParentescoInput = '';

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCorTroca(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        $allowedColumns = ['nom_pessoa', 'dat_nascimento', 'des_endereco', 'tip_cor_troca', 'tam_camiseta', 'responsavel'];
        if (! in_array($column, $allowedColumns)) {
            return;
        }

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    protected function applySorting($query)
    {
        switch ($this->sortColumn) {
            case 'dat_nascimento':
                return $query->orderBy('pessoa.dat_nascimento', $this->sortDirection);
            case 'des_endereco':
                return $query->orderBy('pessoa.des_endereco', $this->sortDirection);
            case 'tip_cor_troca':
                return $query->orderBy('participante.tip_cor_troca', $this->sortDirection);
            case 'tam_camiseta':
                return $query->orderBy('pessoa.tam_camiseta', $this->sortDirection);
            case 'responsavel':
                $eventoId = $this->evento->idt_evento;
                return $query
                    ->leftJoin('ficha', function ($join) use ($eventoId) {
                        $join->on('ficha.idt_pessoa', '=', 'pessoa.idt_pessoa')
                            ->where('ficha.idt_evento', '=', $eventoId)
                            ->whereNull('ficha.deleted_at');
                    })
                    ->leftJoin('ficha_vem', 'ficha_vem.idt_ficha', '=', 'ficha.idt_ficha')
                    ->leftJoin('ficha_sgm', 'ficha_sgm.idt_ficha', '=', 'ficha.idt_ficha')
                    ->orderByRaw("
                        COALESCE(
                            NULLIF(ficha_vem.nom_responsavel, ''),
                            NULLIF(ficha_vem.nom_mae, ''),
                            NULLIF(ficha_vem.nom_pai, ''),
                            NULLIF(ficha_sgm.nom_falar_com, ''),
                            NULLIF(ficha_sgm.nom_mae, ''),
                            NULLIF(ficha_sgm.nom_pai, ''),
                            'ZZZZZZ'
                        ) {$this->sortDirection}
                    ");
            case 'nom_pessoa':
            default:
                return $query->orderBy('pessoa.nom_pessoa', $this->sortDirection);
        }
    }

    public function toggleCorTroca(string $cor): void
    {
        if (strtolower($this->corTroca) === strtolower($cor)) {
            $this->corTroca = '';
        } else {
            $this->corTroca = $cor;
        }
        $this->resetPage();
    }

    public function atualizarTroca(int $participanteId, string $novaCor): void
    {
        $participante = \App\Models\Participante::with('pessoa')->findOrFail($participanteId);
        $novaCorSalvar = empty($novaCor) ? null : strtolower(trim($novaCor));
        $participante->update(['tip_cor_troca' => $novaCorSalvar]);

        $corEnum = $novaCorSalvar ? CorTroca::tryFrom($novaCorSalvar) : null;
        $corLabel = $corEnum ? $corEnum->label() : 'Nenhuma';
        $msg = "A cor da troca de {$participante->pessoa->nom_apelido} agora é {$corLabel}!";

        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function abrirParentesco(int $participanteId): void
    {
        $participante = \App\Models\Participante::findOrFail($participanteId);
        $this->parentescoParticipanteId = $participante->idt_participante;
        $this->desParentescoInput = $participante->des_parentesco ?? '';
        $this->showModalParentesco = true;
    }

    public function fecharModalParentesco(): void
    {
        $this->showModalParentesco = false;
        $this->parentescoParticipanteId = null;
        $this->desParentescoInput = '';
    }

    public function salvarParentesco(): void
    {
        if (! $this->parentescoParticipanteId) {
            return;
        }

        $participante = \App\Models\Participante::with('pessoa')->findOrFail($this->parentescoParticipanteId);
        $novoParentesco = trim($this->desParentescoInput) ?: null;
        $participante->update(['des_parentesco' => $novoParentesco]);

        $this->showModalParentesco = false;
        $this->parentescoParticipanteId = null;
        $this->desParentescoInput = '';
        $msg = "Parentesco de {$participante->pessoa->nom_apelido} atualizado!";

        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function removerParentesco(): void
    {
        if (! $this->parentescoParticipanteId) {
            return;
        }

        $participante = \App\Models\Participante::with('pessoa')->findOrFail($this->parentescoParticipanteId);
        $participante->update(['des_parentesco' => null]);

        $this->showModalParentesco = false;
        $this->parentescoParticipanteId = null;
        $this->desParentescoInput = '';
        $msg = "Parentesco de {$participante->pessoa->nom_apelido} removido!";

        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'info');
    }

    public function excluirParticipante(int $participanteId): void
    {
        $participante = \App\Models\Participante::with('pessoa')->findOrFail($participanteId);
        $nome = $participante->pessoa->nom_pessoa;
        $participante->delete();
        $msg = "Participante {$nome} foi removido com sucesso!";

        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function exportar(): StreamedResponse
    {
        $eventoId = $this->evento->idt_evento;

        $participantesQuery = \App\Models\Participante::query()
            ->select('participante.*')
            ->join('pessoa', 'participante.idt_pessoa', '=', 'pessoa.idt_pessoa')
            ->where('participante.idt_evento', $eventoId)
            ->when($this->corTroca, function ($query) {
                $query->where('participante.tip_cor_troca', $this->corTroca);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('pessoa.nom_pessoa', 'like', '%' . $this->search . '%')
                        ->orWhere('pessoa.nom_apelido', 'like', '%' . $this->search . '%');
                });
            })
            ->with([
                'pessoa.restricoes',
                'pessoa.fichas' => function ($query) use ($eventoId) {
                    $query->where('idt_evento', $eventoId)
                        ->with(['fichaVem', 'fichaSGM']);
                }
            ]);

        $this->applySorting($participantesQuery);

        $participantes = $participantesQuery->get();

        $cabecalho = [
            'ID Participante',
            'Nome',
            'Apelido',
            'Parentesco',
            'Data de Nascimento',
            'Idade',
            'Endereço',
            'Gênero',
            'Telefone do Participante',
            'Cor da Troca',
            'Restrições',
            'Responsável',
            'Telefone do Responsável',
        ];

        $nomeArquivo = 'participantes_' . \Str::slug($this->evento->nom_evento ?? 'evento') . '_' . now()->format('Y-m-d') . '.csv';

        $response = new StreamedResponse(function () use ($participantes, $cabecalho) {
            $handle = fopen('php://output', 'w');

            // BOM para o Excel reconhecer UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, $cabecalho, ';');

            foreach ($participantes as $p) {
                // Obter restrições concatenadas
                $restricoesArr = [];
                foreach ($p->pessoa->restricoes as $r) {
                    $tipoEnum = \App\Enums\TipoRestricao::tryFrom($r->tip_restricao);
                    $tipoLabel = $tipoEnum ? $tipoEnum->label() : $r->tip_restricao;
                    $complemento = $r->pivot->txt_complemento ? " ({$r->pivot->txt_complemento})" : "";
                    $restricoesArr[] = "{$tipoLabel}: {$r->des_restricao}{$complemento}";
                }
                $restricoesStr = implode(' | ', $restricoesArr);

                // Obter responsável e telefone com a mesma prioridade da tabela
                $ficha = $p->pessoa->fichas->first();
                $respName = '';
                $respPhone = '';

                if ($ficha) {
                    if ($ficha->fichaVem) {
                        $fv = $ficha->fichaVem;
                        if (!empty($fv->tel_responsavel)) {
                            $respPhone = $fv->tel_responsavel;
                            $respName = $fv->nom_responsavel;
                        } elseif (!empty($fv->tel_mae)) {
                            $respPhone = $fv->tel_mae;
                            $respName = $fv->nom_mae;
                        } elseif (!empty($fv->tel_pai)) {
                            $respPhone = $fv->tel_pai;
                            $respName = $fv->nom_pai;
                        }
                    } elseif ($ficha->fichaSGM) {
                        $fs = $ficha->fichaSGM;
                        if (!empty($fs->tel_falar_com)) {
                            $respPhone = $fs->tel_falar_com;
                            $respName = $fs->nom_falar_com;
                        } elseif (!empty($fs->tel_mae)) {
                            $respPhone = $fs->tel_mae;
                            $respName = $fs->nom_mae;
                        } elseif (!empty($fs->tel_pai)) {
                            $respPhone = $fs->tel_pai;
                            $respName = $fs->nom_pai;
                        }
                    }
                }

                $datNascStr = $p->pessoa->dat_nascimento ? $p->pessoa->dat_nascimento->format('d/m/Y') : '';
                $idadeStr = $p->pessoa->dat_nascimento ? $p->pessoa->dat_nascimento->age . ' anos' : '';

                fputcsv($handle, [
                    $p->idt_participante,
                    $p->pessoa->nom_pessoa,
                    $p->pessoa->nom_apelido ?? '',
                    $p->des_parentesco ?? '',
                    $datNascStr,
                    $idadeStr,
                    $p->pessoa->des_endereco ?? '',
                    $p->pessoa->tip_genero instanceof \App\Enums\Genero ? $p->pessoa->tip_genero->value : ($p->pessoa->tip_genero ?? ''),
                    $p->pessoa->tel_pessoa ?? '',
                    $p->tip_cor_troca ?? '',
                    $restricoesStr,
                    $respName,
                    $respPhone,
                ], ';');
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nomeArquivo . '"');

        return $response;
    }

    /**
     * Retorna a contagem de participantes agrupada por cor da troca.
     */
    public function getQuantidadePorCor(): array
    {
        return \App\Models\Participante::where('idt_evento', $this->evento->idt_evento)
            ->select('tip_cor_troca', \DB::raw('count(*) as total'))
            ->groupBy('tip_cor_troca')
            ->pluck('total', 'tip_cor_troca')
            ->toArray();
    }

    #[Computed]
    public function participantes()
    {
        $query = \App\Models\Participante::query()
            ->select('participante.*')
            ->join('pessoa', 'participante.idt_pessoa', '=', 'pessoa.idt_pessoa')
            ->where('participante.idt_evento', $this->evento->idt_evento)
            ->with([
                'pessoa.foto',
                'pessoa.restricoes',
                'pessoa.fichas' => function ($query) {
                    $query->where('idt_evento', $this->evento->idt_evento)
                        ->with(['fichaVem', 'fichaSGM']);
                }
            ])
            ->when($this->corTroca, function ($query) {
                $query->where('participante.tip_cor_troca', $this->corTroca);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('pessoa.nom_pessoa', 'like', '%' . $this->search . '%')
                        ->orWhere('pessoa.nom_apelido', 'like', '%' . $this->search . '%');
                });
            });

        $this->applySorting($query);

        return $query->paginate(10);
    }

    public function with(): array
    {
        return [
            'participantes' => $this->participantes,
        ];
    }
}; ?>

<div class="space-y-5">
    @php
        $quantidades = $this->getQuantidadePorCor();
        $totalParticipantes = \App\Models\Participante::where('idt_evento', $this->evento->idt_evento)->count();

        $gruposCadastrados = array_filter(\App\Enums\CorTroca::cases(), function ($cor) use ($quantidades) {
            $val = $cor->value;
            $qtd = $quantidades[strtolower($val)] ?? $quantidades[ucfirst($val)] ?? $quantidades[$val] ?? 0;
            return $qtd > 0;
        });
    @endphp

    {{-- 1. Cabeçalho --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Participantes Confirmados</h2>
                <span class="badge badge-neutral badge-soft font-bold tabular-nums" title="Total filtrado">
                    {{ $participantes->total() }}
                </span>
                <button
                    type="button"
                    wire:click="exportar"
                    title="Exportar CSV"
                    class="btn btn-outline border-base-300 btn-sm min-h-11 gap-1.5 font-semibold"
                >
                    <x-heroicon-o-arrow-down-tray class="size-4 shrink-0" aria-hidden="true" />
                    <span>Exportar</span>
                </button>
            </div>
            <p class="text-sm text-base-content/70">Gerencie as cores das trocas e informações básicas.</p>
        </div>
    </div>

    {{-- 2. Filtros e Busca --}}
    <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 w-full border-t border-base-300 pt-4">
        <div class="w-full sm:w-64">
            <select
                wire:model.live="corTroca"
                aria-label="Filtrar por cor do grupo"
                class="select min-h-12 w-full bg-base-100 border-base-300 focus:border-primary text-base sm:text-sm"
            >
                <option value="">Todas as cores ({{ $totalParticipantes }})</option>
                @foreach (\App\Enums\CorTroca::cases() as $cor)
                    @php
                        $qtd = $quantidades[strtolower($cor->value)] ?? $quantidades[ucfirst($cor->value)] ?? $quantidades[$cor->value] ?? 0;
                    @endphp
                    <option value="{{ $cor->value }}">{{ $cor->label() }} ({{ $qtd }})</option>
                @endforeach
            </select>
        </div>

        <label class="input min-h-12 w-full sm:w-72 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Nome ou apelido..."
                aria-label="Buscar participante por nome ou apelido"
                class="grow text-base sm:text-sm"
            />
        </label>
    </div>

    {{-- 3. Dashboard de Grupos por Cor --}}
    @if (!empty($gruposCadastrados))
        @php
            $numGrupos = count($gruposCadastrados);
            $gridColsClass = match ($numGrupos) {
                1 => 'grid-cols-1 max-w-xs mx-auto',
                2 => 'grid-cols-2 max-w-lg mx-auto',
                3 => 'grid-cols-2 sm:grid-cols-3 max-w-3xl mx-auto',
                4 => 'grid-cols-2 sm:grid-cols-4 max-w-4xl mx-auto',
                default => 'grid-cols-2 sm:grid-cols-3 md:grid-cols-5 max-w-5xl mx-auto',
            };
        @endphp
        <div class="grid {{ $gridColsClass }} gap-3 w-full">
            @foreach ($gruposCadastrados as $cor)
                @php
                    $val = $cor->value;
                    $qtd = $quantidades[strtolower($val)] ?? $quantidades[ucfirst($val)] ?? $quantidades[$val] ?? 0;
                    $isActive = strtolower($this->corTroca) === strtolower($val);
                @endphp
                <button
                    type="button"
                    wire:click="toggleCorTroca('{{ $val }}')"
                    aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                    class="w-full min-h-20 text-left cursor-pointer transition-all duration-200 rounded-box p-3 flex flex-col justify-between border shadow-xs hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $isActive ? $cor->activeClass() : 'bg-base-100 border-base-300 hover:bg-base-200/60' }}"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="size-3 rounded-full shrink-0 {{ $cor->dotClass() }}" aria-hidden="true"></span>
                        <span class="text-xs font-semibold text-base-content/70 truncate">Grupo {{ $cor->label() }}</span>
                    </div>
                    <span class="text-xl font-black tabular-nums text-base-content mt-1.5">{{ $qtd }}</span>
                </button>
            @endforeach
        </div>
    @endif

    {{-- 4. Lista Mobile (Cards sem scroll horizontal) --}}
    <div class="space-y-3 md:hidden">
        @forelse ($participantes as $p)
            @php
                $ficha = $p->pessoa->fichas->first();
                $respName = null;
                $respPhone = null;

                if ($ficha) {
                    if ($ficha->fichaVem) {
                        $fv = $ficha->fichaVem;
                        if (!empty($fv->tel_responsavel)) {
                            $respPhone = $fv->tel_responsavel;
                            $respName = $fv->nom_responsavel;
                        } elseif (!empty($fv->tel_mae)) {
                            $respPhone = $fv->tel_mae;
                            $respName = $fv->nom_mae;
                        } elseif (!empty($fv->tel_pai)) {
                            $respPhone = $fv->tel_pai;
                            $respName = $fv->nom_pai;
                        }
                    } elseif ($ficha->fichaSGM) {
                        $fs = $ficha->fichaSGM;
                        if (!empty($fs->tel_falar_com)) {
                            $respPhone = $fs->tel_falar_com;
                            $respName = $fs->nom_falar_com;
                        } elseif (!empty($fs->tel_mae)) {
                            $respPhone = $fs->tel_mae;
                            $respName = $fs->nom_mae;
                        } elseif (!empty($fs->tel_pai)) {
                            $respPhone = $fs->tel_pai;
                            $respName = $fs->nom_pai;
                        }
                    }
                }
                $iniciais = mb_strtoupper(mb_substr($p->pessoa->nom_pessoa ?? '??', 0, 2));
            @endphp
            <article
                wire:key="mobile-participante-{{ $p->idt_participante }}"
                class="card bg-base-100 border border-base-300 shadow-xs"
            >
                <div class="card-body p-4 gap-3">
                    <div class="flex items-start gap-3">
                        @if ($p->pessoa->foto?->url_foto)
                            <div class="avatar shrink-0">
                                <div class="w-10 rounded-full ring-2 ring-base-300">
                                    <img
                                        src="{{ asset('storage/' . $p->pessoa->foto->url_foto) }}"
                                        alt="{{ $p->pessoa->nom_pessoa }}"
                                        loading="lazy"
                                    />
                                </div>
                            </div>
                        @else
                            <div class="avatar avatar-placeholder shrink-0">
                                <div class="w-10 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                    <span>{{ $iniciais }}</span>
                                </div>
                            </div>
                        @endif

                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="font-bold text-base-content leading-tight break-words">{{ $p->pessoa->nom_pessoa }}</p>
                            @if ($p->pessoa->nom_apelido)
                                <p class="text-xs text-base-content/60">{{ $p->pessoa->nom_apelido }}</p>
                            @endif
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($p->pessoa->tam_camiseta)
                                    <span class="badge badge-neutral badge-soft badge-sm font-bold">
                                        Camiseta {{ $p->pessoa->tam_camiseta->value }}
                                    </span>
                                @endif
                                @if ($p->des_parentesco)
                                    <button
                                        type="button"
                                        wire:click="abrirParentesco({{ $p->idt_participante }})"
                                        class="badge badge-primary badge-soft badge-sm gap-1 font-semibold cursor-pointer hover:opacity-80"
                                        title="Clique para editar parentesco"
                                    >
                                        <x-heroicon-o-user-group class="size-3" aria-hidden="true" />
                                        {{ $p->des_parentesco }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-xs bg-base-200/50 rounded-xl p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-base-content/60">Data Nasc:</span>
                            @if ($p->pessoa->dat_nascimento)
                                <span class="tabular-nums font-medium text-base-content">
                                    {{ $p->pessoa->dat_nascimento->format('d/m/Y') }}
                                    <span class="text-base-content/50">({{ $p->pessoa->dat_nascimento->age }} anos)</span>
                                </span>
                            @else
                                <span class="text-base-content/40">—</span>
                            @endif
                        </div>

                        <div class="flex items-start justify-between gap-2">
                            <span class="font-semibold text-base-content/60 shrink-0">Endereço:</span>
                            <span class="text-right text-base-content/85 break-words">{{ $p->pessoa->des_endereco ?: '—' }}</span>
                        </div>

                        <div class="flex items-start justify-between gap-2">
                            <span class="font-semibold text-base-content/60 shrink-0">Responsável:</span>
                            @if ($respPhone)
                                <span class="text-right text-base-content/85">
                                    {{ $respName ?: 'Responsável' }} · <strong class="tabular-nums">{{ $respPhone }}</strong>
                                </span>
                            @else
                                <span class="text-base-content/40">—</span>
                            @endif
                        </div>
                    </div>

                    <fieldset class="fieldset w-full p-0">
                        <label for="cor-mob-{{ $p->idt_participante }}" class="fieldset-legend text-xs font-semibold text-base-content/70 py-1">
                            Cor do Grupo
                        </label>
                        <select
                            id="cor-mob-{{ $p->idt_participante }}"
                            wire:key="mobile-select-cor-{{ $p->idt_participante }}-{{ $p->tip_cor_troca }}"
                            wire:change="atualizarTroca({{ $p->idt_participante }}, $event.target.value)"
                            class="select w-full min-h-12 bg-base-100 text-base-content text-sm font-semibold border border-base-300 border-l-[5px] focus:border-primary {{ \App\Enums\CorTroca::tryFrom(strtolower($p->tip_cor_troca ?? ''))?->borderLClass() ?? 'border-l-base-300' }}"
                        >
                            <option value="" @selected(empty($p->tip_cor_troca))>Selecionar...</option>
                            @foreach (\App\Enums\CorTroca::cases() as $cor)
                                <option value="{{ $cor->value }}" @selected(strtolower($p->tip_cor_troca ?? '') === $cor->value)>
                                    {{ $cor->label() }}
                                </option>
                            @endforeach
                        </select>
                    </fieldset>

                    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-base-200">
                        <button
                            type="button"
                            wire:click="abrirParentesco({{ $p->idt_participante }})"
                            class="btn btn-ghost btn-sm min-h-11 gap-1.5 font-semibold"
                        >
                            <x-heroicon-o-user-plus class="size-4" aria-hidden="true" />
                            <span>Parentesco</span>
                        </button>
                        <button
                            type="button"
                            wire:click="excluirParticipante({{ $p->idt_participante }})"
                            wire:confirm="Tem certeza que deseja excluir o participante {{ $p->pessoa->nom_pessoa }} deste evento?"
                            class="btn btn-ghost btn-sm min-h-11 gap-1.5 text-error hover:bg-error/10 font-semibold"
                        >
                            <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                            <span>Excluir</span>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="card bg-base-100 border border-dashed border-base-300 p-8 text-center text-sm text-base-content/60">
                Nenhum participante encontrado para este evento.
            </div>
        @endforelse
    </div>

    {{-- 5. Tabela Desktop --}}
    <div class="hidden md:block overflow-x-auto rounded-box border border-base-300 bg-base-100 shadow-xs">
        <table class="table table-zebra w-full min-w-[950px]">
            <thead class="bg-base-200/70 text-base-content select-none">
                <tr>
                    <th scope="col" aria-sort="{{ $sortColumn === 'nom_pessoa' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button
                            type="button"
                            wire:click="sortBy('nom_pessoa')"
                            class="group inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded transition-colors cursor-pointer"
                            title="Clique para ordenar por Nome"
                        >
                            <span>Nome</span>
                            @if ($sortColumn === 'nom_pessoa')
                                @if ($sortDirection === 'asc')
                                    <x-heroicon-o-chevron-up class="size-4 text-primary" aria-hidden="true" />
                                @else
                                    <x-heroicon-o-chevron-down class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            @else
                                <x-heroicon-o-arrows-up-down class="size-3.5 text-base-content/40 opacity-50 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="whitespace-nowrap" aria-sort="{{ $sortColumn === 'dat_nascimento' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button
                            type="button"
                            wire:click="sortBy('dat_nascimento')"
                            class="group inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded transition-colors cursor-pointer"
                            title="Clique para ordenar por Data de Nascimento / Idade"
                        >
                            <span>Data Nasc</span>
                            @if ($sortColumn === 'dat_nascimento')
                                @if ($sortDirection === 'asc')
                                    <x-heroicon-o-chevron-up class="size-4 text-primary" aria-hidden="true" />
                                @else
                                    <x-heroicon-o-chevron-down class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            @else
                                <x-heroicon-o-arrows-up-down class="size-3.5 text-base-content/40 opacity-50 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
                            @endif
                        </button>
                    </th>
                    <th scope="col" aria-sort="{{ $sortColumn === 'des_endereco' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button
                            type="button"
                            wire:click="sortBy('des_endereco')"
                            class="group inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded transition-colors cursor-pointer"
                            title="Clique para ordenar por Endereço"
                        >
                            <span>Endereço</span>
                            @if ($sortColumn === 'des_endereco')
                                @if ($sortDirection === 'asc')
                                    <x-heroicon-o-chevron-up class="size-4 text-primary" aria-hidden="true" />
                                @else
                                    <x-heroicon-o-chevron-down class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            @else
                                <x-heroicon-o-arrows-up-down class="size-3.5 text-base-content/40 opacity-50 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="whitespace-nowrap" aria-sort="{{ $sortColumn === 'tip_cor_troca' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button
                            type="button"
                            wire:click="sortBy('tip_cor_troca')"
                            class="group inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded transition-colors cursor-pointer"
                            title="Clique para ordenar por Cor do Grupo"
                        >
                            <span>Cor do Grupo</span>
                            @if ($sortColumn === 'tip_cor_troca')
                                @if ($sortDirection === 'asc')
                                    <x-heroicon-o-chevron-up class="size-4 text-primary" aria-hidden="true" />
                                @else
                                    <x-heroicon-o-chevron-down class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            @else
                                <x-heroicon-o-arrows-up-down class="size-3.5 text-base-content/40 opacity-50 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="whitespace-nowrap" aria-sort="{{ $sortColumn === 'tam_camiseta' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button
                            type="button"
                            wire:click="sortBy('tam_camiseta')"
                            class="group inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded transition-colors cursor-pointer"
                            title="Clique para ordenar por Tamanho de Camiseta"
                        >
                            <span>Camiseta</span>
                            @if ($sortColumn === 'tam_camiseta')
                                @if ($sortDirection === 'asc')
                                    <x-heroicon-o-chevron-up class="size-4 text-primary" aria-hidden="true" />
                                @else
                                    <x-heroicon-o-chevron-down class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            @else
                                <x-heroicon-o-arrows-up-down class="size-3.5 text-base-content/40 opacity-50 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="whitespace-nowrap" aria-sort="{{ $sortColumn === 'responsavel' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                        <button
                            type="button"
                            wire:click="sortBy('responsavel')"
                            class="group inline-flex items-center gap-1.5 hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded transition-colors cursor-pointer"
                            title="Clique para ordenar por Nome do Responsável"
                        >
                            <span>Responsável</span>
                            @if ($sortColumn === 'responsavel')
                                @if ($sortDirection === 'asc')
                                    <x-heroicon-o-chevron-up class="size-4 text-primary" aria-hidden="true" />
                                @else
                                    <x-heroicon-o-chevron-down class="size-4 text-primary" aria-hidden="true" />
                                @endif
                            @else
                                <x-heroicon-o-arrows-up-down class="size-3.5 text-base-content/40 opacity-50 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
                            @endif
                        </button>
                    </th>
                    <th scope="col" class="text-right whitespace-nowrap">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($participantes as $p)
                    @php
                        $iniciais = mb_strtoupper(mb_substr($p->pessoa->nom_pessoa ?? '??', 0, 2));
                    @endphp
                    <tr wire:key="participante-row-{{ $p->idt_participante }}" class="hover:bg-base-200/50 transition-colors">
                        {{-- Nome --}}
                        <td>
                            <div class="flex items-center gap-3">
                                @if ($p->pessoa->foto?->url_foto)
                                    <div class="avatar shrink-0">
                                        <div class="w-9 rounded-full ring-1 ring-base-300">
                                            <img
                                                src="{{ asset('storage/' . $p->pessoa->foto->url_foto) }}"
                                                alt="{{ $p->pessoa->nom_pessoa }}"
                                                loading="lazy"
                                            />
                                        </div>
                                    </div>
                                @else
                                    <div class="avatar avatar-placeholder shrink-0">
                                        <div class="w-9 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                            <span>{{ $iniciais }}</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="space-y-1">
                                    <div class="font-semibold text-base-content">{{ $p->pessoa->nom_pessoa }}</div>
                                    <div class="text-xs text-base-content/60">{{ $p->pessoa->nom_apelido }}</div>
                                    @if ($p->des_parentesco)
                                        <button
                                            type="button"
                                            wire:click="abrirParentesco({{ $p->idt_participante }})"
                                            class="badge badge-primary badge-soft badge-sm gap-1 font-semibold cursor-pointer hover:opacity-80 transition-opacity"
                                            title="Clique para editar parentesco"
                                        >
                                            <x-heroicon-o-user-group class="size-3" aria-hidden="true" />
                                            {{ $p->des_parentesco }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </td>

                        {{-- Data Nasc --}}
                        <td class="whitespace-nowrap">
                            @if ($p->pessoa->dat_nascimento)
                                <div class="text-sm tabular-nums">
                                    <span class="text-base-content font-medium">{{ $p->pessoa->dat_nascimento->format('d/m/Y') }}</span>
                                    <span class="text-xs text-base-content/50 ml-1.5">({{ $p->pessoa->dat_nascimento->age }} anos)</span>
                                </div>
                            @else
                                <span class="text-xs text-base-content/40">—</span>
                            @endif
                        </td>

                        {{-- Endereço --}}
                        <td>
                            @if ($p->pessoa->des_endereco)
                                <span class="text-xs text-base-content/80 max-w-[220px] truncate block" title="{{ $p->pessoa->des_endereco }}">
                                    {{ $p->pessoa->des_endereco }}
                                </span>
                            @else
                                <span class="text-xs text-base-content/40">—</span>
                            @endif
                        </td>

                        {{-- Cor da Troca --}}
                        <td class="whitespace-nowrap">
                            <select
                                wire:key="select-cor-{{ $p->idt_participante }}-{{ $p->tip_cor_troca }}"
                                wire:change="atualizarTroca({{ $p->idt_participante }}, $event.target.value)"
                                aria-label="Cor da troca de {{ $p->pessoa->nom_pessoa }}"
                                class="select select-sm w-32 min-h-10 bg-base-100 text-base-content text-xs font-semibold border border-base-300 border-l-[5px] focus:border-primary {{ \App\Enums\CorTroca::tryFrom(strtolower($p->tip_cor_troca ?? ''))?->borderLClass() ?? 'border-l-base-300' }}"
                            >
                                <option value="" @selected(empty($p->tip_cor_troca))>Selecionar...</option>
                                @foreach (\App\Enums\CorTroca::cases() as $cor)
                                    <option value="{{ $cor->value }}" @selected(strtolower($p->tip_cor_troca ?? '') === $cor->value)>
                                        {{ $cor->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </td>

                        {{-- Camiseta --}}
                        <td class="whitespace-nowrap">
                            @if ($p->pessoa->tam_camiseta)
                                <span class="badge badge-neutral badge-soft badge-sm font-bold">
                                    {{ $p->pessoa->tam_camiseta->value }}
                                </span>
                            @else
                                <span class="text-xs text-base-content/40">—</span>
                            @endif
                        </td>

                        {{-- Responsável --}}
                        <td class="whitespace-nowrap">
                            @php
                                $ficha = $p->pessoa->fichas->first();
                                $respName = null;
                                $respPhone = null;

                                if ($ficha) {
                                    if ($ficha->fichaVem) {
                                        $fv = $ficha->fichaVem;
                                        if (!empty($fv->tel_responsavel)) {
                                            $respPhone = $fv->tel_responsavel;
                                            $respName = $fv->nom_responsavel;
                                        } elseif (!empty($fv->tel_mae)) {
                                            $respPhone = $fv->tel_mae;
                                            $respName = $fv->nom_mae;
                                        } elseif (!empty($fv->tel_pai)) {
                                            $respPhone = $fv->tel_pai;
                                            $respName = $fv->nom_pai;
                                        }
                                    } elseif ($ficha->fichaSGM) {
                                        $fs = $ficha->fichaSGM;
                                        if (!empty($fs->tel_falar_com)) {
                                            $respPhone = $fs->tel_falar_com;
                                            $respName = $fs->nom_falar_com;
                                        } elseif (!empty($fs->tel_mae)) {
                                            $respPhone = $fs->tel_mae;
                                            $respName = $fs->nom_mae;
                                        } elseif (!empty($fs->tel_pai)) {
                                            $respPhone = $fs->tel_pai;
                                            $respName = $fs->nom_pai;
                                        }
                                    }
                                }
                            @endphp
                            @if ($respPhone)
                                <div class="flex flex-col">
                                    <span class="text-xs text-base-content/60 font-medium leading-none mb-1">{{ $respName ?: 'Responsável' }}</span>
                                    <span class="text-sm font-medium text-base-content tabular-nums">{{ $respPhone }}</span>
                                </div>
                            @else
                                <span class="text-xs text-base-content/40">—</span>
                            @endif
                        </td>

                        {{-- Ações --}}
                        <td class="text-right whitespace-nowrap">
                            <div class="flex justify-end gap-1">
                                <button
                                    type="button"
                                    wire:click="abrirParentesco({{ $p->idt_participante }})"
                                    title="Parentesco"
                                    aria-label="Gerenciar parentesco de {{ $p->pessoa->nom_pessoa }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-base-content/70 hover:text-primary"
                                >
                                    <x-heroicon-o-user-plus class="size-5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    wire:click="excluirParticipante({{ $p->idt_participante }})"
                                    wire:confirm="Tem certeza que deseja excluir o participante {{ $p->pessoa->nom_pessoa }} deste evento?"
                                    title="Excluir"
                                    aria-label="Excluir participante {{ $p->pessoa->nom_pessoa }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-error hover:bg-error/10"
                                >
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-10 text-base-content/60">
                            Nenhum participante encontrado para este evento.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $participantes->links(data: ['scrollTo' => false]) }}
    </div>

    {{-- Modal de Parentesco (Bottom Sheet mobile / Modal desktop) --}}
    @if ($showModalParentesco)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-parentesco-title"
            x-data
            @keydown.escape.window="$wire.fecharModalParentesco()"
        >
            <div class="modal-box w-full sm:max-w-lg bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl shadow-2xl">
                <div class="flex justify-center pb-2 sm:hidden" aria-hidden="true">
                    <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
                </div>

                <form wire:submit="salvarParentesco" class="space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="modal-parentesco-title" class="text-lg font-extrabold text-base-content">
                                Gerenciar Parentesco
                            </h3>
                            <p class="text-sm text-base-content/70 mt-1">
                                Informe a relação de parentesco com outro participante do evento.
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="fecharModalParentesco"
                            class="btn btn-ghost btn-circle btn-sm min-h-11 min-w-11 -mr-2 text-base-content/60"
                            aria-label="Fechar modal"
                        >
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    <x-ui.input
                        label="Parentesco"
                        wire:model="desParentescoInput"
                        placeholder="Ex: irmã da Ana, pai do Pedro"
                        autofocus
                    />

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2 pt-3 border-t border-base-300">
                        <div>
                            @if ($desParentescoInput)
                                <button
                                    type="button"
                                    wire:click="removerParentesco"
                                    class="btn btn-ghost min-h-12 w-full sm:w-auto text-error hover:bg-error/10 gap-2 font-semibold"
                                >
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                    <span>Desvincular</span>
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row gap-2">
                            <button
                                type="button"
                                wire:click="fecharModalParentesco"
                                class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                            >
                                Salvar Parentesco
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]" wire:click="fecharModalParentesco"></div>
        </div>
    @endif
</div>
