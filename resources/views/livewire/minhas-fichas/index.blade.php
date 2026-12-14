<?php

use App\Models\Ficha;
use App\Models\Pessoa;
use App\Models\User;
use App\Models\TipoMovimento;
use App\Models\Evento;
use App\Enums\TipoSituacao;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Layout('components.layouts.mobile')] class extends Component {
    use WithPagination;

    public ?Evento $evento = null;
    public ?int $eventoId = null;
    public string $situacao = '';
    public string $search = '';
    public string $visitadorSearch = '';
    public string $modalSearch = '';
    public bool $apenasSemDesignacao = false;
    public array $selectedFichas = [];
    public ?int $pessoaVisitacaoId = null;
    public bool $readyToLoad = false;
    public string $activeTab = 'gerenciar';
    public bool $showModalVisitacao = false;

    public function loadData(): void
    {
        $this->readyToLoad = true;
    }

    public function updatedActiveTab(): void
    {
        if ($this->activeTab === 'consulta' && !$this->podeDesignar()) {
            $this->activeTab = 'gerenciar';
        }
        $this->resetPage();
    }

    public function toggleSituacao(string $novaSituacao): void
    {
        if ($this->situacao === $novaSituacao) {
            $this->situacao = '';
        } else {
            $this->situacao = $novaSituacao;
        }
        $this->resetPage();
    }

    #[Computed]
    public function statusCounts(): array
    {
        if (!$this->eventoId || !$this->podeDesignar()) {
            return [];
        }

        $query = Ficha::query()->where('idt_evento', $this->eventoId);

        $counts = $query->select('tip_situacao', \DB::raw('count(*) as total'))
            ->whereIn('tip_situacao', [
                TipoSituacao::SELECIONADA->value,
                TipoSituacao::CONTATO->value,
                TipoSituacao::AGUARDANDO->value,
                TipoSituacao::VISITADA->value,
                TipoSituacao::APROVADA->value,
                TipoSituacao::DESISTENCIA->value
            ])
            ->groupBy('tip_situacao')
            ->pluck('total', 'tip_situacao')
            ->toArray();

        return [
            TipoSituacao::SELECIONADA->value => $counts[TipoSituacao::SELECIONADA->value] ?? 0,
            TipoSituacao::CONTATO->value => $counts[TipoSituacao::CONTATO->value] ?? 0,
            TipoSituacao::AGUARDANDO->value => $counts[TipoSituacao::AGUARDANDO->value] ?? 0,
            TipoSituacao::VISITADA->value => $counts[TipoSituacao::VISITADA->value] ?? 0,
            TipoSituacao::APROVADA->value => $counts[TipoSituacao::APROVADA->value] ?? 0,
            TipoSituacao::DESISTENCIA->value => $counts[TipoSituacao::DESISTENCIA->value] ?? 0,
        ];
    }

    public function mount(?Evento $evento = null): void
    {
        $user = auth()->user();
        if (!$user || !$user->autorizaVisit()) {
            abort(403, 'Acesso não autorizado.');
        }

        if ($evento && $evento->exists) {
            $this->evento = $evento;
            $this->eventoId = $evento->idt_evento;
        } else {
            $this->evento = null;
            $this->eventoId = null;
        }
    }

    public function selectEvento(int $eventoId): void
    {
        $evento = Evento::find($eventoId);
        if ($evento) {
            $this->evento = $evento;
            $this->eventoId = $evento->idt_evento;
            $this->resetPage();
            $this->selectedFichas = [];
        }
    }

    public function alterarEvento(): void
    {
        $this->evento = null;
        $this->eventoId = null;
    }

    public function updatedSituacao(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedVisitadorSearch(): void
    {
        $this->resetPage();
    }

    public function updatedApenasSemDesignacao(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedFichas($value): void
    {
        if (count($this->selectedFichas) > 3) {
            $this->selectedFichas = array_slice($this->selectedFichas, 0, 3);
            $this->addError('selectedFichas', 'Você pode selecionar no máximo 3 fichas para designação.');
            $this->dispatch('notify', message: 'Você pode selecionar no máximo 3 fichas para designação.', type: 'erro');
            $this->dispatch('toast', message: 'Você pode selecionar no máximo 3 fichas para designação.', variant: 'warning');
        }
    }

    public function alterarSituacao(int $fichaId, string $novaSituacao): void
    {
        try {
            $ficha = Ficha::findOrFail($fichaId);
            if ($ficha->tip_situacao === TipoSituacao::APROVADA) {
                $this->dispatch('notify', message: 'Não é possível alterar o status de uma ficha que já foi aprovada.', type: 'erro');
                $this->dispatch('toast', message: 'Não é possível alterar o status de uma ficha que já foi aprovada.', variant: 'warning');
                return;
            }

            $situacaoEnum = TipoSituacao::from($novaSituacao);
            \App\Services\FichaService::atualizarSituacaoFicha($fichaId, $situacaoEnum);
            $this->dispatch('toast', message: __('messages.alerts.success.ficha_updated'), variant: 'success');
        } catch (\Exception $e) {
            $this->dispatch('toast', message: __('messages.alerts.error.ficha_update_error', ['error' => $e->getMessage()]), variant: 'error');
        }
    }

    #[Computed]
    public function visitadores()
    {
        return $this->getVisitadores();
    }

    private function getVisitadores()
    {
        if (!$this->eventoId) {
            return collect();
        }

        $visitadoresRaw = \App\Models\Pessoa::where(function ($query) {
            $query->whereHas('trabalhadores', function ($q) {
                $q->where('idt_evento', $this->eventoId)
                  ->whereHas('equipe', function ($qe) {
                      $qe->where('des_grupo', 'like', '%Visitação%');
                  });
            })
            ->orWhereHas('parceiro.trabalhadores', function ($q) {
                $q->where('idt_evento', $this->eventoId)
                  ->whereHas('equipe', function ($qe) {
                      $qe->where('des_grupo', 'like', '%Visitação%');
                  });
            });
        })->with('parceiro')->orderBy('nom_pessoa', 'asc')->get();

        $processed = [];
        $visitadores = $visitadoresRaw->reject(function ($v) use (&$processed) {
            if (in_array($v->idt_pessoa, $processed)) {
                return true;
            }

            $partnerId = $v->idt_parceiro ?: \App\Models\Pessoa::where('idt_parceiro', $v->idt_pessoa)->value('idt_pessoa');

            // Calcular quantidade de fichas atribuídas ao casal/pessoa no evento selecionado
            $fichaCount = \App\Models\Ficha::where('idt_evento', $this->eventoId)
                ->where(function ($q) use ($v, $partnerId) {
                    $q->where('idt_pessoa_visitacao', $v->idt_pessoa)
                      ->when($partnerId, function ($q2) use ($partnerId) {
                          $q2->orWhere('idt_pessoa_visitacao', $partnerId);
                      });
                })
                ->count();

            $v->ficha_count = $fichaCount;

            if ($partnerId) {
                $processed[] = $partnerId;
            }
            return false;
        });

        // Filtrar no backend conforme busca digitada no modal
        $modalSearch = trim($this->modalSearch);
        if ($modalSearch !== '') {
            $visitadores = $visitadores->filter(function ($v) use ($modalSearch) {
                $label = $v->nom_pessoa . ($v->parceiro ? ' e ' . $v->parceiro->nom_pessoa : '');
                $address = $v->des_endereco ?: '';
                return str_contains(Str::lower($label), Str::lower($modalSearch))
                    || str_contains(Str::lower($address), Str::lower($modalSearch));
            });
        }

        return $visitadores;
    }

    public function abrirModalVisitacao(): void
    {
        if (count($this->selectedFichas) === 0) {
            $this->addError('selectedFichas', 'Selecione pelo menos uma ficha para designação.');
            $this->dispatch('notify', message: 'Selecione pelo menos uma ficha para designação.', type: 'erro');
            $this->dispatch('toast', message: 'Selecione pelo menos uma ficha para designação.', variant: 'warning');
            return;
        }

        if (count($this->selectedFichas) > 3) {
            $this->selectedFichas = array_slice($this->selectedFichas, 0, 3);
            $this->addError('selectedFichas', 'Você pode selecionar no máximo 3 fichas para designação.');
            $this->dispatch('notify', message: 'Você pode selecionar no máximo 3 fichas para designação.', type: 'erro');
            $this->dispatch('toast', message: 'Você pode selecionar no máximo 3 fichas para designação.', variant: 'warning');
        }

        // Only allow if user is admin or coordinator
        if (!$this->podeDesignar()) {
            $this->dispatch('notify', message: 'Você não tem permissão para designar visitadores.', type: 'erro');
            $this->dispatch('toast', message: 'Você não tem permissão para designar visitadores.', variant: 'error');
            return;
        }

        $this->pessoaVisitacaoId = null;
        $this->modalSearch = '';
        $this->showModalVisitacao = true;
    }

    public function fecharModalVisitacao(): void
    {
        $this->showModalVisitacao = false;
        $this->pessoaVisitacaoId = null;
        $this->modalSearch = '';
    }

    public function designarVisitacao(): void
    {
        abort_if(!$this->podeDesignar(), 403);

        $this->validate([
            'pessoaVisitacaoId' => 'required|exists:pessoa,idt_pessoa',
        ]);

        $v = \App\Models\Pessoa::with('parceiro')->findOrFail($this->pessoaVisitacaoId);

        $partnerId = $v->idt_parceiro ?: \App\Models\Pessoa::where('idt_parceiro', $v->idt_pessoa)->value('idt_pessoa');

        $currentCount = \App\Models\Ficha::where('idt_evento', $this->eventoId)
            ->where(function ($q) use ($v, $partnerId) {
                $q->where('idt_pessoa_visitacao', $v->idt_pessoa)
                  ->when($partnerId, function ($q2) use ($partnerId) {
                      $q2->orWhere('idt_pessoa_visitacao', $partnerId);
                  });
            })
            ->whereNotIn('idt_ficha', $this->selectedFichas)
            ->count();

        $selectedCount = count($this->selectedFichas);
        $totalCountAfterDesignation = $currentCount + $selectedCount;

        if ($totalCountAfterDesignation > 3) {
            $nomeCasal = $v->nom_pessoa . ($v->parceiro ? ' e ' . $v->parceiro->nom_pessoa : '');
            $restantes = 3 - $currentCount;

            if ($restantes <= 0) {
                $msg = "O visitador/casal {$nomeCasal} já possui o limite de 3 fichas designadas.";
            } else {
                $msg = "Não é possível designar as {$selectedCount} fichas para {$nomeCasal}. O limite é de 3 fichas por visitador/casal, e eles já possuem {$currentCount} ficha(s) designada(s) (máximo disponível: {$restantes}).";
            }

            $this->addError('pessoaVisitacaoId', $msg);
            return;
        }

        \App\Models\Ficha::whereIn('idt_ficha', $this->selectedFichas)
            ->update([
                'idt_pessoa_visitacao' => $this->pessoaVisitacaoId,
                'tip_situacao' => \App\Enums\TipoSituacao::SELECIONADA->value,
            ]);

        $this->showModalVisitacao = false;
        $this->selectedFichas = [];
        $this->pessoaVisitacaoId = null;
        $this->modalSearch = '';

        session()->flash('success', 'Visitação designada com sucesso e fichas marcadas como Selecionada.');
        $this->dispatch('toast', message: 'Visitação designada com sucesso e fichas marcadas como Selecionada.', variant: 'success');
    }

    public function limparDesignacao(int $fichaId): void
    {
        abort_if(!$this->podeDesignar(), 403);

        $ficha = \App\Models\Ficha::findOrFail($fichaId);
        $ficha->update([
            'idt_pessoa_visitacao' => null,
        ]);

        $this->dispatch('notify', message: 'Designação de visitador removida com sucesso.', type: 'sucesso');
        $this->dispatch('toast', message: 'Designação do visitador removida com sucesso.', variant: 'success');
    }


    public function podeDesignar(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($this->eventoId) {
            return \App\Models\Trabalhador::where('idt_evento', $this->eventoId)
                ->where('idt_pessoa', $user->pessoa?->idt_pessoa)
                ->where('ind_coordenador', true)
                ->whereHas('equipe', function ($q) {
                    $q->where('des_grupo', 'like', '%Visitação%');
                })
                ->exists();
        }

        return false;
    }

    public function with(): array
    {
        $user = auth()->user();
        $movimentoId = $user->idt_movimento;
        $pessoa = $user->pessoa;
        $pessoaId = $pessoa?->idt_pessoa;
        $parceiroId = $pessoa?->idt_parceiro;
        $hoje = now()->startOfDay();

        // Get all active events for the filter
        $eventosAtivos = Evento::where(function ($q) use ($hoje) {
                $q->where('dat_inicio', '>=', $hoje)
                    ->orWhere('dat_termino', '>=', $hoje)
                    ->orWhereNull('dat_termino');
            })
            ->when($movimentoId, function ($q) use ($movimentoId) {
                $q->where('idt_movimento', $movimentoId);
            })
            ->orderBy('dat_inicio', 'asc')
            ->get();

        $fichasQuery = Ficha::with(['fichaVem', 'fichaEcc', 'fichaSGM', 'evento', 'visitador', 'visitador.parceiro']);

        // A ficha só pode aparecer para a pessoa logada se for o visitador designado (ou seu parceiro/cônjuge),
        // exceto se for administrador (admin) ou se puder designar, caso em que vê todas as fichas de visitação do evento.
        if (!$this->podeDesignar()) {
            if (!$pessoaId) {
                $fichasQuery->whereRaw('1 = 0');
            } else {
                if ($parceiroId) {
                    $fichasQuery->whereIn('idt_pessoa_visitacao', [$pessoaId, $parceiroId]);
                } else {
                    $fichasQuery->where('idt_pessoa_visitacao', $pessoaId);
                }
            }
        }

        $fichasQuery
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nom_candidato', 'like', '%' . $this->search . '%')
                      ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->visitadorSearch, function ($query) {
                $query->whereHas('visitador', function ($q) {
                    $q->where(function ($inner) {
                        $inner->where('nom_pessoa', 'like', '%' . $this->visitadorSearch . '%')
                              ->orWhere('nom_apelido', 'like', '%' . $this->visitadorSearch . '%')
                              ->orWhereHas('parceiro', function ($sp) {
                                  $sp->where('nom_pessoa', 'like', '%' . $this->visitadorSearch . '%')
                                    ->orWhere('nom_apelido', 'like', '%' . $this->visitadorSearch . '%');
                              });
                    });
                });
            })
            ->when($this->apenasSemDesignacao, function ($query) {
                $query->whereNull('idt_pessoa_visitacao');
            })
            ->when($this->eventoId, function ($query) {
                $query->where('idt_evento', $this->eventoId);
            }, function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->when($this->situacao, function ($query) {
                $query->where('tip_situacao', $this->situacao);
            }, function ($query) {
                if ($this->activeTab === 'consulta') {
                    $query->whereIn('tip_situacao', [
                        TipoSituacao::SELECIONADA,
                        TipoSituacao::CONTATO,
                        TipoSituacao::AGUARDANDO,
                        TipoSituacao::VISITADA,
                        TipoSituacao::APROVADA,
                        TipoSituacao::DESISTENCIA
                    ]);
                } else {
                    $query->whereIn('tip_situacao', [
                        TipoSituacao::SELECIONADA,
                        TipoSituacao::CONTATO,
                        TipoSituacao::AGUARDANDO,
                        TipoSituacao::VISITADA,
                        TipoSituacao::APROVADA
                    ]);
                }
            });

        // Garantia de segurança backend
        if ($this->activeTab === 'consulta' && !$this->podeDesignar()) {
            $this->activeTab = 'gerenciar';
        }

        return [
            'fichas' => $fichasQuery->orderBy('created_at', 'desc')->paginate(12),
            'eventosAtivos' => $eventosAtivos,
            'visitadores' => $this->getVisitadores(),
        ];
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
        $user = auth()->user();
        $pessoa = $user->pessoa;
        $pessoaId = $pessoa?->idt_pessoa;
        $parceiroId = $pessoa?->idt_parceiro;

        $fichasQuery = Ficha::with(['fichaVem', 'fichaEcc', 'fichaSGM', 'evento', 'visitador', 'visitador.parceiro']);

        if (!$this->podeDesignar()) {
            if (!$pessoaId) {
                $fichasQuery->whereRaw('1 = 0');
            } else {
                if ($parceiroId) {
                    $fichasQuery->whereIn('idt_pessoa_visitacao', [$pessoaId, $parceiroId]);
                } else {
                    $fichasQuery->where('idt_pessoa_visitacao', $pessoaId);
                }
            }
        }

        $fichas = $fichasQuery
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nom_candidato', 'like', '%' . $this->search . '%')
                      ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->visitadorSearch, function ($query) {
                $query->whereHas('visitador', function ($q) {
                    $q->where(function ($inner) {
                        $inner->where('nom_pessoa', 'like', '%' . $this->visitadorSearch . '%')
                              ->orWhere('nom_apelido', 'like', '%' . $this->visitadorSearch . '%')
                              ->orWhereHas('parceiro', function ($sp) {
                                  $sp->where('nom_pessoa', 'like', '%' . $this->visitadorSearch . '%')
                                    ->orWhere('nom_apelido', 'like', '%' . $this->visitadorSearch . '%');
                              });
                    });
                });
            })
            ->when($this->apenasSemDesignacao, function ($query) {
                $query->whereNull('idt_pessoa_visitacao');
            })
            ->when($this->eventoId, function ($query) {
                $query->where('idt_evento', $this->eventoId);
            }, function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->when($this->situacao, function ($query) {
                $query->where('tip_situacao', $this->situacao);
            }, function ($query) {
                $query->whereIn('tip_situacao', [
                    TipoSituacao::SELECIONADA,
                    TipoSituacao::CONTATO,
                    TipoSituacao::AGUARDANDO,
                    TipoSituacao::VISITADA,
                    TipoSituacao::APROVADA
                ]);
            })
            ->orderBy('created_at', 'desc')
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
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, $cabecalho, ';');

            foreach ($fichas as $ficha) {
                $movimentoId = (int) $ficha->evento->idt_movimento;
                $nomParoquia = match ($movimentoId) {
                    \App\Models\TipoMovimento::VEM => $ficha->fichaVem?->nom_paroquia,
                    \App\Models\TipoMovimento::ECC => $ficha->fichaEcc?->nom_paroquia,
                    \App\Models\TipoMovimento::SGM => $ficha->fichaSGM?->nom_paroquia,
                    default => '',
                } ?? '';

                $isParoquiano = preg_match('/PNSL|Nossa Senhora do Lago/i', (string) $nomParoquia) ? 'Sim' : 'Não';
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
}; ?>

<div class="w-full max-w-7xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">
    {{-- Cabeçalho --}}
    <header class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight">Minhas Fichas</h1>
            <p class="text-sm text-base-content/70 mt-1">Gerencie suas visitas e contatos.</p>
        </div>
    </header>

    <div wire:init="loadData" aria-live="polite">
        @if (!$readyToLoad)
            <div class="space-y-5 py-4" role="status" aria-label="Carregando os dados das Fichas">
                <div class="flex items-center justify-center gap-3 py-4">
                    <span class="loading loading-spinner loading-md text-primary" aria-hidden="true"></span>
                    <p class="text-sm font-semibold text-primary">Carregando os dados das Fichas...</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="card bg-base-100 border border-base-300 p-5 space-y-4">
                            <div class="skeleton h-5 w-24 ml-auto"></div>
                            <div class="skeleton h-6 w-3/4"></div>
                            <div class="skeleton h-4 w-full"></div>
                            <div class="skeleton h-20 w-full rounded-xl"></div>
                            <div class="skeleton h-12 w-full rounded-xl"></div>
                        </div>
                    @endfor
                </div>
            </div>
        @else

        @if ($evento && $evento->exists)
            <div class="space-y-5 sm:space-y-6">
                {{-- Cabeçalho do Evento Selecionado --}}
                <section
                    aria-label="Evento selecionado"
                    class="card bg-base-100 border border-base-300 shadow-xs"
                >
                    <div class="card-body p-4 sm:p-5 flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <h2 class="text-lg sm:text-xl font-extrabold text-base-content leading-snug">
                                {{ $evento->des_evento }}
                            </h2>
                            <div class="flex flex-wrap gap-2 items-center">
                                <x-badge-movimento :sigla="$evento->movimento->des_sigla" />

                                {{-- Botões de Exportar --}}
                                <button
                                    type="button"
                                    wire:click="exportar"
                                    class="btn btn-outline btn-sm min-h-10 gap-1.5"
                                    title="Exportar CSV"
                                >
                                    <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                                    <span>Exportar</span>
                                </button>
                                @if (auth()->user()->isAdmin())
                                    <button
                                        type="button"
                                        wire:click="exportarAdmin"
                                        class="btn btn-outline btn-sm min-h-10 gap-1.5"
                                        title="Exportar CSV Admin"
                                    >
                                        <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                                        <span>Exportar Admin</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="alterarEvento"
                            class="btn btn-ghost min-h-12 shrink-0 gap-2 w-full md:w-auto font-semibold"
                        >
                            <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                            <span>Alterar Evento</span>
                        </button>
                    </div>
                </section>

                @if ($this->podeDesignar())
                    {{-- Menu Local de Abas --}}
                    <div
                        class="tabs tabs-border border-b border-base-300 overflow-x-auto flex-nowrap"
                        role="tablist"
                        aria-label="Seções de visitação"
                    >
                        <button
                            type="button"
                            wire:click="$set('activeTab', 'gerenciar')"
                            role="tab"
                            aria-selected="{{ $activeTab === 'gerenciar' ? 'true' : 'false' }}"
                            class="tab min-h-12 font-semibold whitespace-nowrap {{ $activeTab === 'gerenciar' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                        >
                            Minhas Visitas
                        </button>
                        <button
                            type="button"
                            wire:click="$set('activeTab', 'consulta')"
                            role="tab"
                            aria-selected="{{ $activeTab === 'consulta' ? 'true' : 'false' }}"
                            class="tab min-h-12 font-semibold whitespace-nowrap {{ $activeTab === 'consulta' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                        >
                            Consulta Geral
                        </button>
                    </div>
                @endif

                @if ($activeTab === 'gerenciar' || !$this->podeDesignar())
                    {{-- Barra de Filtros e Busca --}}
                    @if ($this->podeDesignar())
                        <section
                            aria-label="Filtros de fichas"
                            class="card bg-base-100 border border-base-300 shadow-xs"
                        >
                            <div class="card-body p-4 sm:p-5 gap-4">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 w-full">
                                    {{-- Busca --}}
                                    <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                                        <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                                        <input
                                            type="search"
                                            wire:model.live.debounce.300ms="search"
                                            placeholder="Buscar candidatos..."
                                            aria-label="Buscar candidatos"
                                            class="grow text-base sm:text-sm"
                                        />
                                    </label>

                                    {{-- Filtro de Casal Designado --}}
                                    <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2 {{ $apenasSemDesignacao ? 'opacity-50' : '' }}">
                                        <x-heroicon-o-users class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                                        <input
                                            type="search"
                                            wire:model.live.debounce.300ms="visitadorSearch"
                                            placeholder="Buscar por casal designado..."
                                            aria-label="Buscar por casal designado"
                                            @disabled($apenasSemDesignacao)
                                            class="grow text-base sm:text-sm"
                                        />
                                    </label>

                                    {{-- Situação --}}
                                    <select
                                        wire:model.live="situacao"
                                        aria-label="Filtrar por situação"
                                        class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                    >
                                        <option value="">Todas as Situações</option>
                                        @foreach ([
                                            App\Enums\TipoSituacao::SELECIONADA,
                                            App\Enums\TipoSituacao::CONTATO,
                                            App\Enums\TipoSituacao::AGUARDANDO,
                                            App\Enums\TipoSituacao::VISITADA,
                                            App\Enums\TipoSituacao::APROVADA,
                                            App\Enums\TipoSituacao::DESISTENCIA,
                                        ] as $sit)
                                            <option value="{{ $sit->value }}">{{ $sit === App\Enums\TipoSituacao::SELECIONADA ? 'Aguardando' : $sit->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Linha inferior com opções de visualização / toggles --}}
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-base-200 w-full">
                                    <label class="label cursor-pointer justify-start gap-3 min-h-12 py-1">
                                        <input
                                            type="checkbox"
                                            wire:model.live="apenasSemDesignacao"
                                            class="toggle toggle-primary"
                                        />
                                        <span class="text-sm font-medium text-base-content/80">
                                            Apenas fichas sem visitador designado
                                        </span>
                                    </label>

                                    {{-- Botão de Designar Visitação --}}
                                    @if (count($selectedFichas) > 0)
                                        <div class="w-full sm:w-auto shrink-0">
                                            <button
                                                type="button"
                                                wire:click="abrirModalVisitacao"
                                                class="btn btn-primary min-h-12 w-full sm:w-auto gap-2 font-bold"
                                            >
                                                <x-heroicon-o-user-group class="size-5" aria-hidden="true" />
                                                <span>Designar Visitação ({{ count($selectedFichas) }})</span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- Grid de Fichas --}}
                    @if ($fichas->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            @foreach ($fichas as $ficha)
                                @php
                                    $badgeConfig = $ficha->tip_situacao->cardConfig();
                                    $statusLabel = $ficha->tip_situacao === App\Enums\TipoSituacao::SELECIONADA ? 'Aguardando' : $badgeConfig['label'];
                                    $badgeClass = match ($ficha->tip_situacao) {
                                        App\Enums\TipoSituacao::SELECIONADA => 'badge-info badge-soft',
                                        App\Enums\TipoSituacao::CONTATO => 'badge-secondary badge-soft',
                                        App\Enums\TipoSituacao::AGUARDANDO => 'badge-warning badge-soft',
                                        App\Enums\TipoSituacao::VISITADA => 'badge-success badge-soft',
                                        App\Enums\TipoSituacao::APROVADA => 'badge-success',
                                        App\Enums\TipoSituacao::DESISTENCIA, App\Enums\TipoSituacao::CANCELADA => 'badge-error badge-soft',
                                        default => 'badge-neutral badge-soft',
                                    };
                                    $isDeMaior = $ficha->dat_nascimento && \Carbon\Carbon::parse($ficha->dat_nascimento)->age >= 18;
                                    $resp = $ficha->responsavel_info;
                                @endphp
                                <article
                                    wire:key="ficha-card-{{ $ficha->idt_ficha }}"
                                    class="card bg-base-100 border border-base-300 shadow-xs hover:shadow-md transition-shadow flex flex-col h-full justify-between relative"
                                >
                                    <div class="card-body p-5 gap-0 flex-1 flex flex-col justify-between">
                                        <div class="flex flex-col flex-1">
                                            {{-- Top row: Checkbox + Status Badge --}}
                                            <div class="flex items-center justify-between gap-2 mb-3">
                                                @if ($this->podeDesignar())
                                                    <label
                                                        class="flex items-center justify-center min-h-12 min-w-12 -ml-3 -my-2 cursor-pointer"
                                                        wire:click.stop
                                                        aria-label="Selecionar ficha de {{ $ficha->nom_candidato }}"
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            wire:model.live="selectedFichas"
                                                            value="{{ $ficha->idt_ficha }}"
                                                            wire:key="checkbox-minhas-fichas-{{ $ficha->idt_ficha }}"
                                                            class="checkbox checkbox-primary"
                                                        />
                                                    </label>
                                                @else
                                                    <span></span>
                                                @endif

                                                <span class="badge {{ $badgeClass }} badge-sm gap-1 font-bold shrink-0">
                                                    <x-dynamic-component :component="'heroicon-o-' . $badgeConfig['icon']" class="size-3.5" aria-hidden="true" />
                                                    {{ $statusLabel }}
                                                </span>
                                            </div>

                                            {{-- Nome --}}
                                            <div class="mt-1">
                                                <h3 class="text-lg font-extrabold text-base-content leading-snug">
                                                    <a
                                                        href="{{ $ficha->getShowRoute() }}"
                                                        wire:navigate
                                                        class="hover:text-primary transition-colors"
                                                    >
                                                        {{ $ficha->nom_candidato }}
                                                    </a>
                                                </h3>
                                                @if ($ficha->nom_apelido)
                                                    <p class="text-sm text-base-content/60 font-medium">({{ $ficha->nom_apelido }})</p>
                                                @endif
                                            </div>

                                            {{-- Telefone do Jovem (se de maior) --}}
                                            @if ($isDeMaior && $ficha->tel_candidato)
                                                <div class="flex items-start gap-2 text-base-content/75 text-sm mt-3.5">
                                                    <x-heroicon-o-phone class="size-4 shrink-0 text-base-content/50 mt-0.5" aria-hidden="true" />
                                                    <a
                                                        href="https://wa.me/55{{ \App\Services\PhoneService::clean($ficha->tel_candidato) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="hover:underline hover:text-primary leading-relaxed font-medium"
                                                    >
                                                        {{ $ficha->tel_candidato }}
                                                    </a>
                                                </div>
                                            @endif

                                            {{-- Endereço --}}
                                            <div class="flex items-start gap-2 text-base-content/75 text-sm {{ $isDeMaior && $ficha->tel_candidato ? 'mt-2' : 'mt-3.5' }}">
                                                <x-heroicon-o-map-pin class="size-4 shrink-0 text-base-content/50 mt-0.5" aria-hidden="true" />
                                                <span class="leading-relaxed">{{ $ficha->des_endereco ?? 'Endereço não informado' }}</span>
                                            </div>

                                            {{-- Informações extras para admin/coordenador --}}
                                            @if ($this->podeDesignar() && $ficha->visitador)
                                                @php
                                                    $v = $ficha->visitador;
                                                    $nomeLabel = $v->nom_pessoa;
                                                    if ($v->parceiro) {
                                                        $nomeLabel .= ' & ' . $v->parceiro->nom_pessoa;
                                                    }
                                                @endphp
                                                <div class="flex items-center justify-between gap-2 text-base-content/75 text-xs mt-3.5 bg-base-200/70 px-3 py-2 rounded-xl border border-base-300/80">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        <x-heroicon-o-user-circle class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                                        <span class="truncate">Designado: <strong class="text-base-content font-semibold">{{ $nomeLabel }}</strong></span>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="limparDesignacao({{ $ficha->idt_ficha }})"
                                                        wire:confirm="Tem certeza de que deseja remover a designação de visitador desta ficha?"
                                                        class="btn btn-ghost btn-xs btn-square min-h-9 min-w-9 text-base-content/50 hover:text-error shrink-0"
                                                        title="Limpar Designação"
                                                        aria-label="Limpar designação de {{ $ficha->nom_candidato }}"
                                                    >
                                                        <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                                                    </button>
                                                </div>
                                            @endif

                                            {{-- Contacts Box --}}
                                            <div class="bg-base-200/60 rounded-xl p-3.5 mt-4 border border-base-300/70">
                                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-base-content/55">
                                                    {{ strtoupper($resp['tipo']) }}
                                                </div>
                                                <div class="text-sm font-bold text-base-content mt-1">
                                                    {{ $resp['nome'] }}
                                                </div>
                                                <div class="text-sm text-base-content/75 flex items-center gap-1.5 mt-2">
                                                    <x-heroicon-o-phone class="size-4 text-base-content/50 shrink-0" aria-hidden="true" />
                                                    @if ($resp['telefone'] && $resp['telefone'] !== 'Não informado')
                                                        <a
                                                            href="https://wa.me/55{{ \App\Services\PhoneService::clean($resp['telefone']) }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="hover:underline hover:text-primary font-medium"
                                                        >
                                                            {{ $resp['telefone'] }}
                                                        </a>
                                                    @else
                                                        <span class="font-medium">{{ $resp['telefone'] }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- CTA: Visualizar Ficha Completa --}}
                                            <div class="mt-4">
                                                <a
                                                    href="{{ $ficha->getShowRoute() }}"
                                                    wire:navigate
                                                    class="btn btn-primary min-h-12 w-full font-bold gap-2"
                                                >
                                                    <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                                                    <span>Visualizar Ficha Completa</span>
                                                </a>
                                            </div>
                                        </div>

                                        {{-- Actions Footer --}}
                                        <div class="mt-5 pt-4 border-t border-base-200">
                                            @if ($ficha->tip_situacao === \App\Enums\TipoSituacao::APROVADA)
                                                <div class="alert alert-success alert-soft py-3 px-3.5 text-xs font-semibold justify-center">
                                                    <x-heroicon-s-check-circle class="size-4 shrink-0" aria-hidden="true" />
                                                    <span>Ficha Aprovada (Status Concluído)</span>
                                                </div>
                                            @else
                                                <div class="text-[11px] text-base-content/55 font-bold tracking-wider text-center uppercase mb-2.5">
                                                    ATUALIZAR STATUS
                                                </div>

                                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 w-full">
                                                    {{-- Contato Feito --}}
                                                    @php $isActive = $ficha->tip_situacao->value === 'F'; @endphp
                                                    <button
                                                        type="button"
                                                        wire:click="alterarSituacao({{ $ficha->idt_ficha }}, 'F')"
                                                        @disabled($isActive)
                                                        class="min-h-12 flex flex-col items-center justify-center gap-1 py-2 px-1.5 rounded-xl border text-center text-[11px] font-semibold leading-tight transition-colors
                                                        {{ $isActive
                                                            ? 'bg-secondary/15 border-secondary/30 text-secondary opacity-65 cursor-not-allowed'
                                                            : 'bg-base-100 border-base-300 text-base-content/75 hover:bg-secondary/10 hover:text-secondary hover:border-secondary/40 cursor-pointer' }}"
                                                    >
                                                        <x-heroicon-o-phone class="size-4 shrink-0" aria-hidden="true" />
                                                        <span>Contato Feito</span>
                                                    </button>

                                                    {{-- Agendado --}}
                                                    @php $isActive = $ficha->tip_situacao->value === 'W'; @endphp
                                                    <button
                                                        type="button"
                                                        wire:click="alterarSituacao({{ $ficha->idt_ficha }}, 'W')"
                                                        @disabled($isActive)
                                                        class="min-h-12 flex flex-col items-center justify-center gap-1 py-2 px-1.5 rounded-xl border text-center text-[11px] font-semibold leading-tight transition-colors
                                                        {{ $isActive
                                                            ? 'bg-warning/15 border-warning/30 text-warning opacity-65 cursor-not-allowed'
                                                            : 'bg-base-100 border-base-300 text-base-content/75 hover:bg-warning/10 hover:text-warning hover:border-warning/40 cursor-pointer' }}"
                                                    >
                                                        <x-heroicon-o-clock class="size-4 shrink-0" aria-hidden="true" />
                                                        <span>Agendado</span>
                                                    </button>

                                                    {{-- Visitado --}}
                                                    @php $isActive = $ficha->tip_situacao->value === 'V'; @endphp
                                                    <button
                                                        type="button"
                                                        wire:click="alterarSituacao({{ $ficha->idt_ficha }}, 'V')"
                                                        @disabled($isActive)
                                                        class="min-h-12 flex flex-col items-center justify-center gap-1 py-2 px-1.5 rounded-xl border text-center text-[11px] font-semibold leading-tight transition-colors
                                                        {{ $isActive
                                                            ? 'bg-success/15 border-success/30 text-success opacity-65 cursor-not-allowed'
                                                            : 'bg-base-100 border-base-300 text-base-content/75 hover:bg-success/10 hover:text-success hover:border-success/40 cursor-pointer' }}"
                                                    >
                                                        <x-heroicon-o-book-open class="size-4 shrink-0" aria-hidden="true" />
                                                        <span>Visitado</span>
                                                    </button>

                                                    {{-- Desistência --}}
                                                    @php $isActive = $ficha->tip_situacao->value === 'D'; @endphp
                                                    <button
                                                        type="button"
                                                        wire:click="alterarSituacao({{ $ficha->idt_ficha }}, 'D')"
                                                        @disabled($isActive)
                                                        wire:confirm="Tem certeza de que deseja marcar esta ficha como desistência?"
                                                        class="min-h-12 flex flex-col items-center justify-center gap-1 py-2 px-1.5 rounded-xl border text-center text-[11px] font-semibold leading-tight transition-colors
                                                        {{ $isActive
                                                            ? 'bg-error/15 border-error/30 text-error opacity-65 cursor-not-allowed'
                                                            : 'bg-base-100 border-base-300 text-base-content/75 hover:bg-error/10 hover:text-error hover:border-error/40 cursor-pointer' }}"
                                                    >
                                                        <x-heroicon-o-x-circle class="size-4 shrink-0" aria-hidden="true" />
                                                        <span>Desistência</span>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            {{ $fichas->links(data: ['scrollTo' => false]) }}
                        </div>
                    @else
                        <div class="card bg-base-100 border border-dashed border-base-300 shadow-xs">
                            <div class="card-body items-center text-center p-10 gap-3">
                                <div class="inline-flex items-center justify-center size-14 rounded-2xl bg-base-200 text-base-content/45">
                                    <x-heroicon-o-document-text class="size-8" aria-hidden="true" />
                                </div>
                                <h3 class="text-lg font-extrabold text-base-content">Nenhuma ficha encontrada</h3>
                                <p class="text-sm text-base-content/65 max-w-md">
                                    Não existem fichas designadas para a sua conta ou compatíveis com os filtros selecionados.
                                </p>
                            </div>
                        </div>
                    @endif
                @else
                    {{-- Dashboard de Status (Consulta Geral) --}}
                    <section aria-label="Resumo por situação" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        @foreach ([
                            ['status' => App\Enums\TipoSituacao::SELECIONADA, 'tone' => 'bg-info/15 text-info', 'icon' => 'check-circle', 'label' => 'Aguardando'],
                            ['status' => App\Enums\TipoSituacao::CONTATO, 'tone' => 'bg-secondary/15 text-secondary', 'icon' => 'phone', 'label' => 'Contato Feito'],
                            ['status' => App\Enums\TipoSituacao::AGUARDANDO, 'tone' => 'bg-warning/15 text-warning', 'icon' => 'clock', 'label' => 'Agendado'],
                            ['status' => App\Enums\TipoSituacao::VISITADA, 'tone' => 'bg-success/15 text-success', 'icon' => 'book-open', 'label' => 'Visitado'],
                            ['status' => App\Enums\TipoSituacao::APROVADA, 'tone' => 'bg-primary/15 text-primary', 'icon' => 'check-circle', 'label' => 'Aprovada'],
                            ['status' => App\Enums\TipoSituacao::DESISTENCIA, 'tone' => 'bg-error/15 text-error', 'icon' => 'x-circle', 'label' => 'Desistência'],
                        ] as $item)
                            @php
                                $sitEnum = $item['status'];
                                $val = $sitEnum->value;
                                $count = $this->statusCounts[$val] ?? 0;
                                $isActive = $situacao === $val;
                            @endphp
                            <button
                                type="button"
                                wire:click="toggleSituacao('{{ $val }}')"
                                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                                class="flex items-center gap-2.5 p-3 min-h-16 rounded-xl border text-left transition-all cursor-pointer w-full group
                                {{ $isActive
                                    ? 'bg-primary/10 border-primary text-primary ring-2 ring-primary/25 shadow-xs'
                                    : 'bg-base-100 border-base-300 text-base-content hover:border-primary/40 hover:shadow-xs' }}"
                            >
                                <div class="flex items-center justify-center size-9 rounded-lg {{ $item['tone'] }} shrink-0">
                                    <x-dynamic-component :component="'heroicon-o-' . $item['icon']" class="size-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xl font-black text-base-content leading-none tabular-nums">{{ $count }}</div>
                                    <div class="text-[11px] text-base-content/65 font-semibold truncate mt-1">{{ $item['label'] }}</div>
                                </div>
                            </button>
                        @endforeach
                    </section>

                    {{-- Barra de Filtros e Busca (Consulta Geral) --}}
                    <section
                        aria-label="Filtros da consulta geral"
                        class="card bg-base-100 border border-base-300 shadow-xs"
                    >
                        <div class="card-body p-4 sm:p-5">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 w-full">
                                {{-- Busca Jovem --}}
                                <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                                    <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="search"
                                        placeholder="Buscar candidatos..."
                                        aria-label="Buscar candidatos"
                                        class="grow text-base sm:text-sm"
                                    />
                                </label>

                                {{-- Busca Casal Designado --}}
                                <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                                    <x-heroicon-o-users class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="visitadorSearch"
                                        placeholder="Buscar por casal designado..."
                                        aria-label="Buscar por casal designado"
                                        class="grow text-base sm:text-sm"
                                    />
                                </label>

                                {{-- Situação --}}
                                <select
                                    wire:model.live="situacao"
                                    aria-label="Filtrar por situação"
                                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                >
                                    <option value="">Todas as Situações</option>
                                    @foreach ([
                                        App\Enums\TipoSituacao::SELECIONADA,
                                        App\Enums\TipoSituacao::CONTATO,
                                        App\Enums\TipoSituacao::AGUARDANDO,
                                        App\Enums\TipoSituacao::VISITADA,
                                        App\Enums\TipoSituacao::APROVADA,
                                        App\Enums\TipoSituacao::DESISTENCIA,
                                        App\Enums\TipoSituacao::CANCELADA
                                    ] as $sit)
                                        <option value="{{ $sit->value }}">{{ $sit === App\Enums\TipoSituacao::SELECIONADA ? 'Aguardando' : $sit->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </section>

                    {{-- Tabela / Lista de Fichas --}}
                    @if ($fichas->isNotEmpty())
                        {{-- Tabela para Desktop --}}
                        <div class="hidden md:block card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="table table-zebra w-full">
                                    <thead>
                                        <tr class="bg-base-200/70 text-base-content/75 text-xs uppercase tracking-wider">
                                            <th class="pl-6">Candidato</th>
                                            <th>Casal Designado</th>
                                            <th class="text-center w-40">Status</th>
                                            <th class="text-right pr-6 w-24">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($fichas as $ficha)
                                            @php
                                                $badgeConfig = $ficha->tip_situacao->cardConfig();
                                                $statusLabel = $ficha->tip_situacao === App\Enums\TipoSituacao::SELECIONADA ? 'Aguardando' : $badgeConfig['label'];
                                                $badgeClass = match ($ficha->tip_situacao) {
                                                    App\Enums\TipoSituacao::SELECIONADA => 'badge-info badge-soft',
                                                    App\Enums\TipoSituacao::CONTATO => 'badge-secondary badge-soft',
                                                    App\Enums\TipoSituacao::AGUARDANDO => 'badge-warning badge-soft',
                                                    App\Enums\TipoSituacao::VISITADA => 'badge-success badge-soft',
                                                    App\Enums\TipoSituacao::APROVADA => 'badge-success',
                                                    App\Enums\TipoSituacao::DESISTENCIA, App\Enums\TipoSituacao::CANCELADA => 'badge-error badge-soft',
                                                    default => 'badge-neutral badge-soft',
                                                };
                                                $v = $ficha->visitador;
                                            @endphp
                                            <tr wire:key="row-{{ $ficha->idt_ficha }}">
                                                <td class="pl-6">
                                                    <div class="flex flex-col">
                                                        <a
                                                            href="{{ $ficha->getShowRoute() }}"
                                                            wire:navigate
                                                            class="font-semibold text-base-content hover:text-primary transition-colors"
                                                        >
                                                            {{ $ficha->nom_candidato }}
                                                        </a>
                                                        @if ($ficha->nom_apelido)
                                                            <span class="text-xs text-base-content/55">({{ $ficha->nom_apelido }})</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-base-content/85 font-medium">
                                                    @if ($v)
                                                        <div class="flex flex-col max-w-[240px]">
                                                            <span class="truncate" title="{{ $v->nom_pessoa }}">
                                                                {{ $v->nom_pessoa }}
                                                            </span>
                                                            @if ($v->parceiro)
                                                                <span class="truncate mt-0.5" title="& {{ $v->parceiro->nom_pessoa }}">
                                                                    &amp; {{ $v->parceiro->nom_pessoa }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <span class="text-base-content/50 italic">Sem designação</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge {{ $badgeClass }} badge-sm gap-1 font-bold shrink-0">
                                                        <x-dynamic-component :component="'heroicon-o-' . $badgeConfig['icon']" class="size-3.5" aria-hidden="true" />
                                                        {{ $statusLabel }}
                                                    </span>
                                                </td>
                                                <td class="text-right pr-6">
                                                    <a
                                                        href="{{ $ficha->getShowRoute() }}"
                                                        wire:navigate
                                                        class="btn btn-ghost btn-square min-h-12 min-w-12 text-base-content/70 hover:text-primary"
                                                        title="Visualizar"
                                                        aria-label="Visualizar ficha de {{ $ficha->nom_candidato }}"
                                                    >
                                                        <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Cards para Mobile --}}
                        <div class="md:hidden space-y-3">
                            @foreach ($fichas as $ficha)
                                @php
                                    $badgeConfig = $ficha->tip_situacao->cardConfig();
                                    $statusLabel = $ficha->tip_situacao === App\Enums\TipoSituacao::SELECIONADA ? 'Aguardando' : $badgeConfig['label'];
                                    $badgeClass = match ($ficha->tip_situacao) {
                                        App\Enums\TipoSituacao::SELECIONADA => 'badge-info badge-soft',
                                        App\Enums\TipoSituacao::CONTATO => 'badge-secondary badge-soft',
                                        App\Enums\TipoSituacao::AGUARDANDO => 'badge-warning badge-soft',
                                        App\Enums\TipoSituacao::VISITADA => 'badge-success badge-soft',
                                        App\Enums\TipoSituacao::APROVADA => 'badge-success',
                                        App\Enums\TipoSituacao::DESISTENCIA, App\Enums\TipoSituacao::CANCELADA => 'badge-error badge-soft',
                                        default => 'badge-neutral badge-soft',
                                    };
                                    $nomeLabel = $ficha->visitador
                                        ? $ficha->visitador->nom_pessoa . ($ficha->visitador->parceiro ? ' & ' . $ficha->visitador->parceiro->nom_pessoa : '')
                                        : 'Sem designação';
                                @endphp
                                <article
                                    wire:key="consulta-card-{{ $ficha->idt_ficha }}"
                                    class="card bg-base-100 border border-base-300 shadow-xs"
                                >
                                    <div class="card-body p-4 gap-3">
                                        <div class="flex justify-between items-start gap-2">
                                            <div class="min-w-0">
                                                <h3 class="font-extrabold text-base text-base-content leading-snug">
                                                    <a
                                                        href="{{ $ficha->getShowRoute() }}"
                                                        wire:navigate
                                                        class="hover:text-primary transition-colors"
                                                    >
                                                        {{ $ficha->nom_candidato }}
                                                    </a>
                                                </h3>
                                                @if ($ficha->nom_apelido)
                                                    <p class="text-xs text-base-content/60">({{ $ficha->nom_apelido }})</p>
                                                @endif
                                            </div>
                                            <span class="badge {{ $badgeClass }} badge-sm gap-1 font-bold shrink-0">
                                                <x-dynamic-component :component="'heroicon-o-' . $badgeConfig['icon']" class="size-3.5" aria-hidden="true" />
                                                {{ $statusLabel }}
                                            </span>
                                        </div>

                                        <div class="text-sm text-base-content/75">
                                            <span class="font-semibold text-base-content">Casal Designado:</span> {{ $nomeLabel }}
                                        </div>

                                        <div class="pt-2 border-t border-base-200">
                                            <a
                                                href="{{ $ficha->getShowRoute() }}"
                                                wire:navigate
                                                class="btn btn-primary min-h-12 w-full gap-2 font-bold"
                                            >
                                                <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                                                <span>Visualizar Ficha Completa</span>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            {{ $fichas->links(data: ['scrollTo' => false]) }}
                        </div>
                    @else
                        <div class="card bg-base-100 border border-dashed border-base-300 shadow-xs">
                            <div class="card-body items-center text-center p-10 gap-3">
                                <div class="inline-flex items-center justify-center size-14 rounded-2xl bg-base-200 text-base-content/45">
                                    <x-heroicon-o-document-text class="size-8" aria-hidden="true" />
                                </div>
                                <h3 class="text-lg font-extrabold text-base-content">Nenhuma ficha encontrada</h3>
                                <p class="text-sm text-base-content/65 max-w-md">
                                    Não existem fichas compatíveis com os filtros selecionados.
                                </p>
                            </div>
                        </div>
                    @endif
                @endif

                {{-- Modal de Designação de Visitação --}}
                @if ($this->podeDesignar() && $showModalVisitacao && count($selectedFichas) > 0)
                    <div
                        class="modal modal-open modal-bottom sm:modal-middle"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-visitacao-title"
                        x-data
                        @keydown.escape.window="$wire.fecharModalVisitacao()"
                    >
                        <div class="modal-box w-full sm:max-w-lg bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl shadow-2xl max-h-[88dvh] overflow-y-auto">
                            <div class="flex justify-center pb-2 sm:hidden" aria-hidden="true">
                                <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
                            </div>

                            <form
                                wire:submit="designarVisitacao"
                                x-data="{
                                    open: false,
                                    selectedId: @entangle('pessoaVisitacaoId'),
                                    selectedLabel: 'Selecione um visitador...',
                                    selectedAddress: '',
                                    init() {
                                        this.$watch('selectedId', (val) => {
                                            if (!val) {
                                                this.selectedLabel = 'Selecione um visitador...';
                                                this.selectedAddress = '';
                                            }
                                        });
                                        this.$watch('open', (val) => {
                                            if (val) {
                                                this.$nextTick(() => {
                                                    this.$refs.searchInput?.focus();
                                                });
                                            }
                                        });
                                    }
                                }"
                                class="space-y-5 transition-all duration-200"
                                :class="open ? 'pb-52' : ''"
                            >
                                <div>
                                    <h2 id="modal-visitacao-title" class="text-lg font-extrabold text-base-content">
                                        Designar Visitação
                                    </h2>
                                    <p class="text-sm text-base-content/70 mt-1">
                                        Selecione o visitador (ou casal) para as {{ count($selectedFichas) }} ficha(s) selecionada(s).
                                    </p>
                                </div>

                                <div class="relative">
                                    <span id="label-visitadores" class="fieldset-legend text-sm font-semibold text-base-content py-1 block">
                                        Visitador(es)
                                    </span>

                                    {{-- Botão do Dropdown --}}
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        @click.away="open = false"
                                        aria-labelledby="label-visitadores"
                                        :aria-expanded="open"
                                        class="mt-1 w-full min-h-12 flex items-center justify-between rounded-xl border border-base-300 bg-base-100 text-base-content shadow-xs focus:outline-2 focus:outline-offset-2 focus:outline-primary/40 focus:border-primary text-left px-3.5 py-2.5 cursor-pointer"
                                    >
                                        <div class="flex-1 min-w-0 pr-3">
                                            <div class="font-semibold text-sm text-base-content truncate text-left" x-text="selectedLabel"></div>
                                            <div x-show="selectedAddress" class="text-xs text-base-content/60 truncate text-left mt-0.5" x-text="selectedAddress"></div>
                                        </div>
                                        <x-heroicon-o-chevron-down class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                                    </button>

                                    {{-- Lista de Opções --}}
                                    <div
                                        x-show="open"
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="opacity-0 scale-95"
                                        x-transition:enter-end="opacity-100 scale-100"
                                        x-transition:leave="transition ease-in duration-75"
                                        x-transition:leave-start="opacity-100 scale-100"
                                        x-transition:leave-end="opacity-0 scale-95"
                                        class="absolute z-[110] mt-1.5 w-full rounded-xl border border-base-300 bg-base-100 shadow-xl max-h-60 overflow-y-auto"
                                        style="display: none;"
                                    >
                                        {{-- Campo de busca Livewire --}}
                                        <div class="p-2 border-b border-base-200 sticky top-0 bg-base-100 z-[120]" @click.stop>
                                            <label class="input input-sm w-full min-h-10 bg-base-100 border-base-300 focus-within:border-primary flex items-center gap-2">
                                                <x-heroicon-o-magnifying-glass class="size-4 text-base-content/50 shrink-0" aria-hidden="true" />
                                                <input
                                                    type="search"
                                                    wire:model.live.debounce.250ms="modalSearch"
                                                    x-ref="searchInput"
                                                    placeholder="Buscar visitador ou casal..."
                                                    aria-label="Buscar visitador ou casal"
                                                    class="grow text-sm"
                                                />
                                            </label>
                                        </div>

                                        <ul class="p-1 divide-y divide-base-200" role="listbox">
                                            @foreach ($visitadores as $v)
                                                @php
                                                    $label = $v->nom_pessoa . ($v->parceiro ? ' e ' . $v->parceiro->nom_pessoa : '');
                                                    $address = $v->des_endereco ?: 'Endereço não cadastrado';
                                                    $isCompleto = ($v->ficha_count ?? 0) >= 3;
                                                @endphp
                                                <li>
                                                    <button
                                                        type="button"
                                                        @if ($isCompleto)
                                                            disabled
                                                            class="w-full text-left p-3 min-h-12 rounded-lg bg-base-200/40 opacity-45 cursor-not-allowed flex flex-col"
                                                        @else
                                                            @click="selectedId = {{ $v->idt_pessoa }}; selectedLabel = '{{ addslashes($label) }}'; selectedAddress = '{{ addslashes($address) }}'; open = false;"
                                                            class="w-full text-left p-3 min-h-12 rounded-lg hover:bg-base-200/70 transition-colors flex flex-col cursor-pointer"
                                                            :class="selectedId == {{ $v->idt_pessoa }} ? 'bg-primary/10' : ''"
                                                        @endif
                                                    >
                                                        <div class="flex items-center justify-between gap-2 w-full">
                                                            <span class="font-semibold text-sm text-base-content truncate">{{ $label }}</span>
                                                            @if ($isCompleto)
                                                                <span class="badge badge-neutral badge-xs font-bold shrink-0">
                                                                    Completo (3/3)
                                                                </span>
                                                            @else
                                                                <span class="badge badge-ghost badge-xs font-medium shrink-0">
                                                                    {{ $v->ficha_count ?? 0 }}/3 fichas
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <span class="text-xs text-base-content/60 mt-0.5 truncate w-full text-left">{{ $address }}</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                            @if ($visitadores->isEmpty())
                                                <li class="p-4 text-center text-sm text-base-content/60 italic">
                                                    Nenhum visitador encontrado para a busca
                                                </li>
                                            @endif
                                        </ul>
                                    </div>

                                    @error('pessoaVisitacaoId')
                                        <p role="alert" class="text-error text-xs font-medium mt-1.5">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex flex-col-reverse sm:flex-row gap-2 justify-end pt-2">
                                    <button
                                        type="button"
                                        wire:click="fecharModalVisitacao"
                                        class="btn btn-ghost min-h-12 w-full sm:w-auto"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="submit"
                                        class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                                    >
                                        Confirmar
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]" wire:click="fecharModalVisitacao"></div>
                    </div>
                @endif
            </div>
        @else
            {{-- TELA DE SELEÇÃO DO EVENTO --}}
            <div class="space-y-5 py-2">
                @if ($eventosAtivos->isEmpty())
                    <div class="card bg-base-100 border border-dashed border-base-300 shadow-xs p-8 text-center">
                        <p class="text-sm text-base-content/60 italic">
                            Nenhum evento ativo cadastrado no momento.
                        </p>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($eventosAtivos as $evt)
                            <article
                                wire:key="evt-card-{{ $evt->idt_evento }}"
                                class="card bg-base-100 border border-base-300 shadow-xs hover:shadow-md hover:border-primary/60 transition-all overflow-hidden flex flex-col"
                            >
                                <div class="px-5 pt-5 flex justify-between items-start gap-2">
                                    <span class="badge badge-ghost badge-sm font-black uppercase tracking-wider">
                                        Nº {{ $evt->num_evento }}
                                    </span>
                                    <x-badge-movimento :sigla="$evt->movimento->des_sigla" />
                                </div>

                                <div class="card-body p-5 gap-3 flex-1">
                                    <h2 class="text-lg font-extrabold text-base-content line-clamp-2 min-h-[3.25rem]">
                                        {{ $evt->des_evento }}
                                    </h2>

                                    <div class="space-y-2.5">
                                        <div class="flex items-center gap-2 text-base-content/75 text-sm">
                                            <x-heroicon-o-calendar class="size-4 text-primary shrink-0" aria-hidden="true" />
                                            <span>{{ $evt->getDataInicioFormatada() }} a {{ $evt->getDataTerminoFormatada() }}</span>
                                        </div>

                                        <div class="flex items-center gap-2 text-base-content/60 text-xs font-bold uppercase tracking-wider">
                                            <x-heroicon-o-tag class="size-4 shrink-0" aria-hidden="true" />
                                            <span class="flex-1">{{ $evt->tip_evento->label() }}</span>
                                        </div>
                                    </div>
                                </div>

                                <footer class="p-4 bg-base-200/50 border-t border-base-300/70 mt-auto">
                                    <button
                                        type="button"
                                        wire:click="selectEvento({{ $evt->idt_evento }})"
                                        class="btn btn-primary min-h-12 w-full font-bold"
                                    >
                                        Selecionar Evento
                                    </button>
                                </footer>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
        @endif
    </div>
</div>
