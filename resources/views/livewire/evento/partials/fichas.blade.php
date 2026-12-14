<?php

use App\Models\Evento;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

new class extends Component {
    use WithPagination;

    public Evento $evento;
    public string $search = '';
    public string $generoFiltro = '';
    public bool $vinculoFiltroParoquiano = false;
    public bool $vinculoFiltroRegiao = false;
    public array $selectedFichas = [];
    public ?int $pessoaVisitacaoId = null;
    public bool $selectAll = false;
    public ?string $filtroSituacao = null;

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    // Reseta a paginação quando a busca muda
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    // Reseta a paginação quando o gênero muda
    public function updatedGeneroFiltro(): void
    {
        $this->resetPage();
    }

    // Reseta a paginação quando o filtro de paroquiano muda
    public function updatedVinculoFiltroParoquiano(): void
    {
        $this->resetPage();
    }

    // Reseta a paginação quando o filtro de região muda
    public function updatedVinculoFiltroRegiao(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedFichas($value): void
    {
        if (count($this->selectedFichas) > 3) {
            $this->selectedFichas = array_slice($this->selectedFichas, 0, 3);
            $msg = "Você pode selecionar no máximo 3 fichas para designação.";
            $this->dispatch('notify', message: $msg, type: 'erro');
            $this->dispatch('toast', message: $msg, variant: 'error');
        }
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $query = \App\Models\Ficha::where('idt_evento', $this->evento->idt_evento)
                ->when($this->filtroSituacao, function ($query) {
                    $query->where('tip_situacao', $this->filtroSituacao);
                })
                ->when($this->search, function ($query) {
                    $query->where(function ($q) {
                        $q->where('nom_candidato', 'like', '%' . $this->search . '%')
                            ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                    });
                });

            $total = $query->count();

            $this->selectedFichas = $query->limit(3)
                ->pluck('idt_ficha')
                ->map(fn($id) => (string)$id)
                ->toArray();

            if ($total > 3) {
                $this->selectAll = false;
                $msg = "Apenas as 3 primeiras fichas foram selecionadas devido ao limite máximo.";
                $this->dispatch('notify', message: $msg, type: 'info');
                $this->dispatch('toast', message: $msg, variant: 'info');
            }
        } else {
            $this->selectedFichas = [];
        }
    }

    public function toggleFiltroSituacao(?string $status): void
    {
        if ($this->filtroSituacao === $status) {
            $this->filtroSituacao = null;
        } else {
            $this->filtroSituacao = $status;
        }
        $this->resetPage();
    }

    public function atualizarSituacao(int $fichaId, string $situacaoValor): void
    {
        try {
            $situacao = \App\Enums\TipoSituacao::from($situacaoValor);
            $ficha = \App\Services\FichaService::atualizarSituacaoFicha($fichaId, $situacao);
            $msg = "A situação da ficha de {$ficha->nom_apelido} foi alterada para {$situacao->label()}.";

            $this->dispatch('notify', message: $msg, type: 'sucesso');
            $this->dispatch('toast', message: $msg, variant: 'success');
        } catch (\RuntimeException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'erro');
            $this->dispatch('toast', message: $e->getMessage(), variant: 'error');
        }
    }

    public function excluirFicha(int $fichaId): void
    {
        $ficha = \App\Models\Ficha::findOrFail($fichaId);
        $nome  = $ficha->nom_candidato;

        $ficha->delete();
        $msg = "A ficha de {$nome} foi excluída.";

        $this->dispatch('notify', message: $msg, type: 'info');
        $this->dispatch('toast', message: $msg, variant: 'info');
    }

    /**
     * Resolve as rotas de show, edit de acordo com o movimento do evento.
     */
    private function rotasPorMovimento(\App\Models\Ficha $ficha): array
    {
        return match ((int) $ficha->evento->idt_movimento) {
            \App\Models\TipoMovimento::VEM => ['show' => 'vem.show', 'edit' => 'vem.edit', 'destroy' => 'vem.destroy'],
            \App\Models\TipoMovimento::SGM => ['show' => 'sgm.show', 'edit' => 'sgm.edit', 'destroy' => 'sgm.destroy'],
            \App\Models\TipoMovimento::ECC => ['show' => 'ecc.show', 'edit' => 'ecc.edit', 'destroy' => 'ecc.destroy'],
            default                        => ['show' => 'vem.show', 'edit' => 'vem.edit', 'destroy' => 'vem.destroy'],
        };
    }

    public function exportar(): StreamedResponse
    {
        return $this->gerarExportacao(false);
    }

    public function exportarAdmin(): StreamedResponse
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Acesso não autorizado.');
        }
        return $this->gerarExportacao(true);
    }

    private function gerarExportacao(bool $isAdmin): StreamedResponse
    {
        $fichas = \App\Models\Ficha::with(['visitador.parceiro', 'fichaVem', 'fichaEcc', 'fichaSGM'])
            ->where('idt_evento', $this->evento->idt_evento)
            ->when($this->filtroSituacao, function ($query) {
                $query->where('tip_situacao', $this->filtroSituacao);
            })
            ->when($this->generoFiltro, function ($query) {
                $query->where('tip_genero', $this->generoFiltro);
            })
            ->when($this->vinculoFiltroParoquiano, function ($query) {
                $movimentoId = (int) $this->evento->idt_movimento;
                $query->where(function ($q) use ($movimentoId) {
                    if ($movimentoId === \App\Models\TipoMovimento::VEM) {
                        $q->whereHas('fichaVem', function ($q2) {
                            $q2->where('nom_paroquia', 'like', '%PNSL%')
                               ->orWhere('nom_paroquia', 'like', '%Nossa Senhora do Lago%');
                        });
                    } elseif ($movimentoId === \App\Models\TipoMovimento::ECC) {
                        $q->whereHas('fichaEcc', function ($q2) {
                            $q2->where('nom_paroquia', 'like', '%PNSL%')
                               ->orWhere('nom_paroquia', 'like', '%Nossa Senhora do Lago%');
                        });
                    } elseif ($movimentoId === \App\Models\TipoMovimento::SGM) {
                        $q->whereHas('fichaSGM', function ($q2) {
                            $q2->where('nom_paroquia', 'like', '%PNSL%')
                               ->orWhere('nom_paroquia', 'like', '%Nossa Senhora do Lago%');
                        });
                    }
                });
            })
            ->when($this->vinculoFiltroRegiao, function ($query) {
                $query->where(function ($q) {
                    $q->where('des_endereco', 'like', '%Lago Norte%')
                      ->orWhere('des_endereco', 'like', '%SHIN%')
                      ->orWhere('des_endereco', 'like', '%Setor de Mansões%')
                      ->orWhere('des_endereco', 'like', '%Taquari%')
                      ->orWhere('des_endereco', 'like', '%Varjão%');
                });
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nom_candidato', 'like', '%' . $this->search . '%')
                        ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                });
            })
            ->get();

        $cabecalho = [
            'Nome',
            'Sexo',
            'Data de Nascimento',
            'Endereço',
            'Casal Visitação',
            'Situação',
            'Tamanho Camiseta',
            'Restrição de Saúde',
            'Paroquiano',
            'Região',
        ];

        if ($isAdmin) {
            $cabecalho = array_merge($cabecalho, [
                'Telefone do Candidato',
                'Nome do Pai',
                'Telefone do Pai',
                'Nome da Mãe',
                'Telefone da Mãe',
                'Falar com (Nome)',
                'Falar com (Telefone)',
            ]);
        }

        $nomeArquivo = 'fichas_' . ($isAdmin ? 'admin_' : '') . \Str::slug($this->evento->des_evento ?? 'evento') . '_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($fichas, $cabecalho, $isAdmin) {
            $handle = fopen('php://output', 'w');

            // BOM para o Excel reconhecer UTF-8 corretamente
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, $cabecalho, ';');

            foreach ($fichas as $ficha) {
                // Recuperar nome da paróquia dependendo estritamente do movimento do evento
                $movimentoId = (int) $ficha->evento->idt_movimento;
                $nomParoquia = match ($movimentoId) {
                    \App\Models\TipoMovimento::VEM => $ficha->fichaVem?->nom_paroquia,
                    \App\Models\TipoMovimento::ECC => $ficha->fichaEcc?->nom_paroquia,
                    \App\Models\TipoMovimento::SGM => $ficha->fichaSGM?->nom_paroquia,
                    default => '',
                } ?? '';

                // Paroquiano: PNSL ou Nossa Senhora do Lago
                $isParoquiano = preg_match('/PNSL|Nossa Senhora do Lago/i', (string) $nomParoquia) ? 'Sim' : 'Não';

                // Região: Lago Norte, SHIN, Setor de Mansões, Taquari, Varjão
                $isRegiao = preg_match('/Lago Norte|SHIN|Setor de Mans.es|Taquari|Varj.o/iu', (string) $ficha->des_endereco) ? 'Sim' : 'Não';

                $visitadorNome = '';
                if ($ficha->visitador) {
                    $visitadorNome = $ficha->visitador->nom_pessoa;
                    if ($ficha->visitador->parceiro) {
                        $visitadorNome .= ' & ' . $ficha->visitador->parceiro->nom_pessoa;
                    }
                }

                $row = [
                    $ficha->nom_candidato,
                    $ficha->tip_genero ? $ficha->tip_genero->value : '',
                    $ficha->dat_nascimento ? $ficha->dat_nascimento->format('d/m/Y') : '',
                    $ficha->des_endereco,
                    $visitadorNome,
                    $ficha->tip_situacao ? $ficha->tip_situacao->label() : '',
                    $ficha->tam_camiseta ? $ficha->tam_camiseta->value : '',
                    $ficha->ind_restricao ? 'Sim' : 'Não',
                    $isParoquiano,
                    $isRegiao,
                ];

                if ($isAdmin) {
                    $nomPai = $ficha->fichaVem?->nom_pai ?? $ficha->fichaSGM?->nom_pai ?? '';
                    $telPai = $ficha->fichaVem?->tel_pai ?? $ficha->fichaSGM?->tel_pai ?? '';
                    $nomMae = $ficha->fichaVem?->nom_mae ?? $ficha->fichaSGM?->nom_mae ?? '';
                    $telMae = $ficha->fichaVem?->tel_mae ?? $ficha->fichaSGM?->tel_mae ?? '';

                    $resp = $ficha->responsavel_info;
                    $nomFalarCom = (isset($resp['nome']) && $resp['nome'] !== 'Não informado') ? $resp['nome'] : '';
                    $telFalarCom = (isset($resp['telefone']) && $resp['telefone'] !== 'Não informado') ? $resp['telefone'] : '';

                    $row = array_merge($row, [
                        $ficha->tel_candidato,
                        $nomPai,
                        $telPai,
                        $nomMae,
                        $telMae,
                        $nomFalarCom,
                        $telFalarCom,
                    ]);
                }

                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        }, $nomeArquivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    #[Computed]
    public function contadores(): array
    {
        $counts = \App\Models\Ficha::where('idt_evento', $this->evento->idt_evento)
            ->select('tip_situacao', DB::raw('count(*) as total'))
            ->groupBy('tip_situacao')
            ->pluck('total', 'tip_situacao')
            ->toArray();

        return [
            \App\Enums\TipoSituacao::NOVA->value        => $counts[\App\Enums\TipoSituacao::NOVA->value] ?? 0,
            \App\Enums\TipoSituacao::RESERVA->value     => $counts[\App\Enums\TipoSituacao::RESERVA->value] ?? 0,
            \App\Enums\TipoSituacao::AGUARDANDO->value  => $counts[\App\Enums\TipoSituacao::AGUARDANDO->value] ?? 0,
            \App\Enums\TipoSituacao::VISITADA->value    => $counts[\App\Enums\TipoSituacao::VISITADA->value] ?? 0,
            \App\Enums\TipoSituacao::SELECIONADA->value => $counts[\App\Enums\TipoSituacao::SELECIONADA->value] ?? 0,
            \App\Enums\TipoSituacao::APROVADA->value    => $counts[\App\Enums\TipoSituacao::APROVADA->value] ?? 0,
            \App\Enums\TipoSituacao::CANCELADA->value   => $counts[\App\Enums\TipoSituacao::CANCELADA->value] ?? 0,
            \App\Enums\TipoSituacao::DESISTENCIA->value => $counts[\App\Enums\TipoSituacao::DESISTENCIA->value] ?? 0,
        ];
    }

    public function with(): array
    {
        return [
            'fichas' => \App\Models\Ficha::where('idt_evento', $this->evento->idt_evento)
                ->with(['evento', 'fichaVem', 'fichaEcc', 'fichaSGM', 'visitador'])
                ->when($this->filtroSituacao, function ($query) {
                    $query->where('tip_situacao', $this->filtroSituacao);
                })
                ->when($this->generoFiltro, function ($query) {
                    $query->where('tip_genero', $this->generoFiltro);
                })
                ->when($this->vinculoFiltroParoquiano, function ($query) {
                    $movimentoId = (int) $this->evento->idt_movimento;
                    $query->where(function ($q) use ($movimentoId) {
                        if ($movimentoId === \App\Models\TipoMovimento::VEM) {
                            $q->whereHas('fichaVem', function ($q2) {
                                $q2->where('nom_paroquia', 'like', '%PNSL%')
                                   ->orWhere('nom_paroquia', 'like', '%Nossa Senhora do Lago%');
                            });
                        } elseif ($movimentoId === \App\Models\TipoMovimento::ECC) {
                            $q->whereHas('fichaEcc', function ($q2) {
                                $q2->where('nom_paroquia', 'like', '%PNSL%')
                                   ->orWhere('nom_paroquia', 'like', '%Nossa Senhora do Lago%');
                            });
                        } elseif ($movimentoId === \App\Models\TipoMovimento::SGM) {
                            $q->whereHas('fichaSGM', function ($q2) {
                                $q2->where('nom_paroquia', 'like', '%PNSL%')
                                   ->orWhere('nom_paroquia', 'like', '%Nossa Senhora do Lago%');
                            });
                        }
                    });
                })
                ->when($this->vinculoFiltroRegiao, function ($query) {
                    $query->where(function ($q) {
                        $q->where('des_endereco', 'like', '%Lago Norte%')
                          ->orWhere('des_endereco', 'like', '%SHIN%')
                          ->orWhere('des_endereco', 'like', '%Setor de Mansões%')
                          ->orWhere('des_endereco', 'like', '%Taquari%')
                          ->orWhere('des_endereco', 'like', '%Varjão%');
                    });
                })
                ->when($this->search, function ($query) {
                    $query->where(function ($q) {
                        $q->where('nom_candidato', 'like', '%' . $this->search . '%')
                            ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                    });
                })
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-5">
    {{-- Cabeçalho --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Fichas de Inscrição</h2>
                <span class="badge badge-neutral badge-soft font-bold tabular-nums" title="Total filtrado">
                    {{ $fichas->total() }}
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

                @if (auth()->user()->isAdmin())
                    <button
                        type="button"
                        wire:click="exportarAdmin"
                        title="Exportar CSV Completo para Admin"
                        class="btn btn-outline border-base-300 btn-sm min-h-11 gap-1.5 font-semibold"
                    >
                        <x-heroicon-o-arrow-down-tray class="size-4 shrink-0" aria-hidden="true" />
                        <span>Exportar Admin</span>
                    </button>
                @endif
            </div>
            <p class="text-sm text-base-content/70">Analise e aprove os candidatos para este evento.</p>
        </div>

        @if (count($selectedFichas) > 0)
            <button
                type="button"
                wire:click="abrirModalVisitacao"
                class="btn btn-primary min-h-12 w-full md:w-auto shrink-0 gap-2 font-bold"
            >
                <x-heroicon-o-user-group class="size-5 shrink-0" aria-hidden="true" />
                <span>Designar Visitação ({{ count($selectedFichas) }})</span>
            </button>
        @endif
    </div>

    {{-- Filtros e Busca --}}
    <div class="flex flex-col md:flex-row justify-between gap-3 w-full border-t border-base-300 pt-4">
        <div class="flex flex-col sm:flex-row gap-2.5 w-full md:w-auto">
            <select
                wire:model.live="generoFiltro"
                aria-label="Filtrar por sexo"
                class="select min-h-12 bg-base-100 border-base-300 focus:border-primary w-full sm:w-44 text-base sm:text-sm"
            >
                <option value="">Todos os sexos</option>
                <option value="M">Masculino</option>
                <option value="F">Feminino</option>
            </select>

            @php
                $vinculoCount = ($vinculoFiltroParoquiano ? 1 : 0) + ($vinculoFiltroRegiao ? 1 : 0);
            @endphp
            <div class="dropdown w-full sm:w-auto">
                <div
                    tabindex="0"
                    role="button"
                    class="btn btn-outline border-base-300 min-h-12 w-full sm:w-44 justify-between font-semibold bg-base-100"
                    aria-label="Filtrar por vínculos"
                >
                    <span class="inline-flex items-center gap-2">
                        <x-heroicon-o-link class="size-4 text-base-content/70 shrink-0" aria-hidden="true" />
                        <span>Vínculos</span>
                    </span>
                    @if ($vinculoCount > 0)
                        <span class="badge badge-primary badge-sm font-bold shrink-0">{{ $vinculoCount }}</span>
                    @else
                        <x-heroicon-o-chevron-down class="size-4 text-base-content/50 shrink-0" aria-hidden="true" />
                    @endif
                </div>
                <div
                    tabindex="0"
                    class="dropdown-content bg-base-100 border border-base-300 rounded-box z-20 w-56 p-3 shadow-lg mt-1 space-y-1"
                >
                    <label class="flex items-center gap-3 min-h-11 px-2 rounded-lg hover:bg-base-200 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model.live="vinculoFiltroParoquiano"
                            class="checkbox checkbox-primary checkbox-sm"
                        />
                        <span class="text-sm font-medium text-base-content">Paroquialidade</span>
                    </label>
                    <label class="flex items-center gap-3 min-h-11 px-2 rounded-lg hover:bg-base-200 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model.live="vinculoFiltroRegiao"
                            class="checkbox checkbox-primary checkbox-sm"
                        />
                        <span class="text-sm font-medium text-base-content">Região</span>
                    </label>
                </div>
            </div>
        </div>

        <label class="input min-h-12 w-full md:w-72 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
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

    {{-- Dashboard de Status --}}
    @php
        $statusCards = [
            [
                'status'      => \App\Enums\TipoSituacao::NOVA->value,
                'label'       => 'Novas',
                'icon'        => 'document-text',
                'textClass'   => 'text-info',
                'activeClass' => 'ring-2 ring-info bg-info/10 border-info',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::RESERVA->value,
                'label'       => 'Reservas',
                'icon'        => 'bookmark',
                'textClass'   => 'text-accent',
                'activeClass' => 'ring-2 ring-accent bg-accent/10 border-accent',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::AGUARDANDO->value,
                'label'       => 'Agendados',
                'icon'        => 'clock',
                'textClass'   => 'text-warning',
                'activeClass' => 'ring-2 ring-warning bg-warning/10 border-warning',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::VISITADA->value,
                'label'       => 'Visitadas',
                'icon'        => 'map-pin',
                'textClass'   => 'text-primary',
                'activeClass' => 'ring-2 ring-primary bg-primary/10 border-primary',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::SELECIONADA->value,
                'label'       => 'Selecionadas',
                'icon'        => 'check-badge',
                'textClass'   => 'text-secondary',
                'activeClass' => 'ring-2 ring-secondary bg-secondary/10 border-secondary',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::APROVADA->value,
                'label'       => 'Aprovadas',
                'icon'        => 'check-circle',
                'textClass'   => 'text-success',
                'activeClass' => 'ring-2 ring-success bg-success/10 border-success',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::CANCELADA->value,
                'label'       => 'Canceladas',
                'icon'        => 'x-circle',
                'textClass'   => 'text-error',
                'activeClass' => 'ring-2 ring-error bg-error/10 border-error',
            ],
            [
                'status'      => \App\Enums\TipoSituacao::DESISTENCIA->value,
                'label'       => 'Desistências',
                'icon'        => 'x-circle',
                'textClass'   => 'text-error',
                'activeClass' => 'ring-2 ring-error bg-error/10 border-error',
            ],
        ];
    @endphp

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5 sm:gap-3">
        @foreach ($statusCards as $card)
            @php
                $isActive = $filtroSituacao === $card['status'];
                $count = $this->contadores[$card['status']] ?? 0;
            @endphp
            <button
                type="button"
                wire:click="toggleFiltroSituacao('{{ $card['status'] }}')"
                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                class="w-full min-h-20 text-left cursor-pointer transition-all duration-200 rounded-box p-3 flex flex-col justify-between border shadow-xs hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $isActive ? $card['activeClass'] : 'bg-base-100 border-base-300 hover:bg-base-200/60' }}"
            >
                <div class="flex items-center gap-1.5 min-w-0">
                    <x-dynamic-component
                        :component="'heroicon-o-' . $card['icon']"
                        class="size-4 {{ $card['textClass'] }} shrink-0"
                        aria-hidden="true"
                    />
                    <span class="text-xs font-semibold text-base-content/70 truncate">{{ $card['label'] }}</span>
                </div>
                <span class="text-xl font-black tabular-nums text-base-content mt-1.5">{{ $count }}</span>
            </button>
        @endforeach
    </div>

    {{-- Lista Mobile (Cards empilhados sem scroll horizontal) --}}
    <div class="space-y-3 md:hidden">
        @forelse ($fichas as $ficha)
            @php
                $movimentoId = (int) $ficha->evento->idt_movimento;
                $nomParoquia = match ($movimentoId) {
                    \App\Models\TipoMovimento::VEM => $ficha->fichaVem?->nom_paroquia,
                    \App\Models\TipoMovimento::ECC => $ficha->fichaEcc?->nom_paroquia,
                    \App\Models\TipoMovimento::SGM => $ficha->fichaSGM?->nom_paroquia,
                    default => '',
                } ?? '';
                $isParoquiano = preg_match('/PNSL|Nossa Senhora do Lago/i', (string) $nomParoquia);
                $isRegiao = preg_match('/Lago Norte|SHIN|Setor de Mans.es|Taquari|Varj.o/iu', (string) $ficha->des_endereco);
                $rotas = $this->rotasPorMovimento($ficha);
            @endphp
            <article
                wire:key="mobile-ficha-{{ $ficha->idt_ficha }}"
                class="card bg-base-100 border border-base-300 shadow-xs"
            >
                <div class="card-body p-4 gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-base-content flex items-center gap-1.5 flex-wrap">
                                <span class="break-words">{{ $ficha->nom_candidato }}</span>
                                @if ($ficha->tip_genero === \App\Enums\Genero::MASCULINO)
                                    <svg class="size-3 text-info shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" aria-label="Masculino">
                                        <circle cx="10" cy="14" r="6" />
                                        <path d="M16 8L21 3" />
                                        <path d="M15 3H21V9" />
                                    </svg>
                                @elseif ($ficha->tip_genero === \App\Enums\Genero::FEMININO)
                                    <svg class="size-3 text-accent shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" aria-label="Feminino">
                                        <circle cx="12" cy="9" r="6" />
                                        <path d="M12 15V22" />
                                        <path d="M8 18H16" />
                                    </svg>
                                @endif
                            </div>
                            @if ($ficha->nom_apelido)
                                <p class="text-xs text-base-content/60">{{ $ficha->nom_apelido }}</p>
                            @endif
                            @if (!$ficha->num_cpf_candidato)
                                <div class="inline-flex items-center gap-1 mt-1 text-warning">
                                    <x-heroicon-o-exclamation-triangle class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span class="text-[11px] font-semibold">CPF não informado</span>
                                </div>
                            @endif
                            @if ($ficha->visitador)
                                <div class="flex items-center gap-1 mt-1 text-base-content/65">
                                    <x-heroicon-o-user-group class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span class="text-xs font-medium">
                                        Visitação: {{ $ficha->visitador->nom_pessoa }}
                                        @if ($ficha->visitador->parceiro)
                                            e {{ $ficha->visitador->parceiro->nom_pessoa }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>

                        <a
                            href="{{ route($rotas['show'], $ficha) }}"
                            class="btn btn-ghost btn-square min-h-12 min-w-12 text-primary shrink-0"
                            aria-label="Ver detalhes de {{ $ficha->nom_candidato }}"
                            title="Ver Detalhes"
                        >
                            <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                        </a>
                    </div>

                    <div class="grid grid-cols-1 gap-1.5 text-xs text-base-content/75 bg-base-200/50 rounded-xl p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-base-content/60">Data Nasc:</span>
                            <span class="tabular-nums font-medium">
                                {{ \Carbon\Carbon::parse($ficha->dat_nascimento)->format('d/m/Y') }}
                                <span class="text-base-content/50">({{ \Carbon\Carbon::parse($ficha->dat_nascimento)->age }} anos)</span>
                            </span>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-semibold text-base-content/60 shrink-0">Endereço:</span>
                            <span class="text-right break-words">{{ $ficha->des_endereco ?: '—' }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if ($isParoquiano)
                                <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold" title="Paróquia: {{ $nomParoquia ?: 'Não informada' }}">
                                    <x-heroicon-o-check class="size-3" aria-hidden="true" />
                                    Paroquiano
                                </span>
                            @else
                                <span class="badge badge-error badge-soft badge-sm gap-1 font-semibold" title="Paróquia: {{ $nomParoquia ?: 'Não informada' }}">
                                    <x-heroicon-o-x-mark class="size-3" aria-hidden="true" />
                                    Não Paroquiano
                                </span>
                            @endif

                            @if ($isRegiao)
                                <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold">
                                    <x-heroicon-o-check class="size-3" aria-hidden="true" />
                                    Região
                                </span>
                            @else
                                <span class="badge badge-error badge-soft badge-sm gap-1 font-semibold">
                                    <x-heroicon-o-x-mark class="size-3" aria-hidden="true" />
                                    Região
                                </span>
                            @endif
                        </div>
                    </div>

                    <fieldset class="fieldset w-full p-0">
                        <label for="situacao-mob-{{ $ficha->idt_ficha }}" class="fieldset-legend text-xs font-semibold text-base-content/70 py-1">
                            Situação
                        </label>
                        <select
                            id="situacao-mob-{{ $ficha->idt_ficha }}"
                            wire:change="atualizarSituacao({{ $ficha->idt_ficha }}, $event.target.value)"
                            class="select w-full min-h-12 bg-base-100 text-base-content text-sm font-semibold border-t border-r border-b border-l-[5px] border-t-base-300 border-r-base-300 border-b-base-300 focus:border-primary {{ $ficha->tip_situacao?->badge()['border-l'] ?? 'border-l-base-300' }}"
                        >
                            @foreach (\App\Enums\TipoSituacao::cases() as $situacao)
                                <option value="{{ $situacao->value }}" @selected($ficha->tip_situacao === $situacao)>
                                    {{ $situacao->label() }}
                                </option>
                            @endforeach
                        </select>
                    </fieldset>

                    <div class="grid grid-cols-3 gap-2 pt-1 border-t border-base-200">
                        <a
                            href="{{ route($rotas['edit'], $ficha) }}"
                            class="btn btn-ghost btn-sm min-h-11 gap-1.5 font-semibold"
                        >
                            <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                            <span>Alterar</span>
                        </a>
                        <a
                            href="{{ route($rotas['show'], $ficha) }}?print=1"
                            target="_blank"
                            class="btn btn-ghost btn-sm min-h-11 gap-1.5 font-semibold"
                        >
                            <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                            <span>Imprimir</span>
                        </a>
                        <button
                            type="button"
                            wire:click="excluirFicha({{ $ficha->idt_ficha }})"
                            wire:confirm="Tem certeza que deseja excluir a ficha de {{ $ficha->nom_candidato }}? Esta ação não pode ser desfeita."
                            class="btn btn-ghost btn-sm min-h-11 gap-1.5 text-error hover:bg-error/10 font-semibold"
                        >
                            <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                            <span>Excluir</span>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="card bg-base-100 border border-dashed border-base-300 p-8 text-center">
                <div class="flex flex-col items-center">
                    <x-heroicon-o-document-magnifying-glass class="size-12 text-base-content/30 mb-2" aria-hidden="true" />
                    <p class="text-sm text-base-content/60">Nenhuma ficha encontrada para este critério.</p>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Tabela Desktop --}}
    <div class="hidden md:block overflow-x-auto rounded-box border border-base-300 bg-base-100 shadow-xs">
        <table class="table table-zebra w-full">
            <thead class="bg-base-200/70 text-base-content">
                <tr>
                    <th scope="col">Candidato</th>
                    <th scope="col" class="whitespace-nowrap">Data Nasc</th>
                    <th scope="col">Endereço</th>
                    <th scope="col">Situação</th>
                    <th scope="col">Vínculo</th>
                    <th scope="col" class="text-right">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($fichas as $ficha)
                    @php
                        $movimentoId = (int) $ficha->evento->idt_movimento;
                        $nomParoquia = match ($movimentoId) {
                            \App\Models\TipoMovimento::VEM => $ficha->fichaVem?->nom_paroquia,
                            \App\Models\TipoMovimento::ECC => $ficha->fichaEcc?->nom_paroquia,
                            \App\Models\TipoMovimento::SGM => $ficha->fichaSGM?->nom_paroquia,
                            default => '',
                        } ?? '';
                        $isParoquiano = preg_match('/PNSL|Nossa Senhora do Lago/i', (string) $nomParoquia);
                        $isRegiao = preg_match('/Lago Norte|SHIN|Setor de Mans.es|Taquari|Varj.o/iu', (string) $ficha->des_endereco);
                        $rotas = $this->rotasPorMovimento($ficha);
                    @endphp
                    <tr wire:key="ficha-{{ $ficha->idt_ficha }}" class="hover:bg-base-200/50 transition-colors">
                        <td>
                            <div class="font-semibold text-base-content flex items-center gap-1.5">
                                <span>{{ $ficha->nom_candidato }}</span>
                                @if ($ficha->tip_genero === \App\Enums\Genero::MASCULINO)
                                    <svg class="size-2.5 text-info shrink-0 cursor-default" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" title="Masculino" aria-label="Masculino">
                                        <circle cx="10" cy="14" r="6" />
                                        <path d="M16 8L21 3" />
                                        <path d="M15 3H21V9" />
                                    </svg>
                                @elseif ($ficha->tip_genero === \App\Enums\Genero::FEMININO)
                                    <svg class="size-2.5 text-accent shrink-0 cursor-default" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" title="Feminino" aria-label="Feminino">
                                        <circle cx="12" cy="9" r="6" />
                                        <path d="M12 15V22" />
                                        <path d="M8 18H16" />
                                    </svg>
                                @endif
                            </div>
                            <div class="text-xs text-base-content/60">{{ $ficha->nom_apelido }}</div>
                            @if (!$ficha->num_cpf_candidato)
                                <div class="flex items-center gap-1 mt-1 text-warning">
                                    <x-heroicon-o-exclamation-triangle class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span class="text-[11px] font-semibold">CPF não informado</span>
                                </div>
                            @endif
                            @if ($ficha->visitador)
                                <div class="flex items-center gap-1 mt-1 text-base-content/60">
                                    <x-heroicon-o-user-group class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span class="text-[11px] font-medium">
                                        Visitação: {{ $ficha->visitador->nom_pessoa }}
                                        @if ($ficha->visitador->parceiro)
                                            e {{ $ficha->visitador->parceiro->nom_pessoa }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </td>

                        <td class="whitespace-nowrap">
                            <div class="text-sm tabular-nums text-base-content">
                                {{ \Carbon\Carbon::parse($ficha->dat_nascimento)->format('d/m/Y') }}
                                <span class="text-base-content/50 text-xs ml-1">
                                    ({{ \Carbon\Carbon::parse($ficha->dat_nascimento)->age }} anos)
                                </span>
                            </div>
                        </td>

                        <td class="max-w-xs" title="{{ $ficha->des_endereco }}">
                            <span class="text-sm text-base-content/80 truncate block max-w-xs">
                                {{ $ficha->des_endereco ?: '—' }}
                            </span>
                        </td>

                        <td>
                            <select
                                wire:change="atualizarSituacao({{ $ficha->idt_ficha }}, $event.target.value)"
                                aria-label="Situação da ficha de {{ $ficha->nom_candidato }}"
                                class="select select-sm w-40 min-h-10 bg-base-100 text-base-content text-xs font-semibold border-t border-r border-b border-l-[5px] border-t-base-300 border-r-base-300 border-b-base-300 focus:border-primary {{ $ficha->tip_situacao?->badge()['border-l'] ?? 'border-l-base-300' }}"
                            >
                                @foreach (\App\Enums\TipoSituacao::cases() as $situacao)
                                    <option value="{{ $situacao->value }}" @selected($ficha->tip_situacao === $situacao)>
                                        {{ $situacao->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </td>

                        <td>
                            <div class="space-y-1 text-xs">
                                <div class="flex items-center gap-1" title="Paróquia: {{ $nomParoquia ?: 'Não informada' }}">
                                    @if ($isParoquiano)
                                        <span class="text-success font-medium">Paroquiano</span>
                                        <x-heroicon-o-check class="size-3.5 text-success shrink-0" aria-hidden="true" />
                                    @else
                                        <span class="text-error font-medium">Não Paroquiano</span>
                                        <x-heroicon-o-x-mark class="size-3.5 text-error shrink-0" aria-hidden="true" />
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    @if ($isRegiao)
                                        <span class="text-success font-medium">Região</span>
                                        <x-heroicon-o-check class="size-3.5 text-success shrink-0" aria-hidden="true" />
                                    @else
                                        <span class="text-error font-medium">Região</span>
                                        <x-heroicon-o-x-mark class="size-3.5 text-error shrink-0" aria-hidden="true" />
                                    @endif
                                </div>
                            </div>
                        </td>

                        <td class="text-right whitespace-nowrap">
                            <div class="flex justify-end items-center gap-1">
                                <a
                                    href="{{ route($rotas['show'], $ficha) }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-base-content/70 hover:text-primary"
                                    title="Ver Detalhes"
                                    aria-label="Ver detalhes de {{ $ficha->nom_candidato }}"
                                >
                                    <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                                </a>

                                <div class="dropdown dropdown-end">
                                    <div
                                        tabindex="0"
                                        role="button"
                                        class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-base-content/70 hover:text-base-content"
                                        aria-label="Mais ações para {{ $ficha->nom_candidato }}"
                                    >
                                        <x-heroicon-o-ellipsis-vertical class="size-5" aria-hidden="true" />
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 border border-base-300 rounded-box z-20 w-44 p-1.5 shadow-lg">
                                        <li>
                                            <a href="{{ route($rotas['edit'], $ficha) }}" class="min-h-10 font-medium">
                                                <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                                                Alterar
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route($rotas['show'], $ficha) }}?print=1" target="_blank" class="min-h-10 font-medium">
                                                <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                                                Imprimir
                                            </a>
                                        </li>
                                        <li class="my-1 border-t border-base-300"></li>
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="excluirFicha({{ $ficha->idt_ficha }})"
                                                wire:confirm="Tem certeza que deseja excluir a ficha de {{ $ficha->nom_candidato }}? Esta ação não pode ser desfeita."
                                                class="min-h-10 text-error hover:bg-error/10 font-medium"
                                            >
                                                <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                                                Excluir
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-12">
                            <div class="flex flex-col items-center">
                                <x-heroicon-o-document-magnifying-glass class="size-12 text-base-content/30 mb-2" aria-hidden="true" />
                                <p class="text-sm text-base-content/60">Nenhuma ficha encontrada para este critério.</p>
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
