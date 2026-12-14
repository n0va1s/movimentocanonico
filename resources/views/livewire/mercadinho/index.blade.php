<?php

use App\Models\Evento;
use App\Models\Pessoa;
use App\Models\Conta;
use App\Models\Transacao;
use App\Models\Produto;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

new #[Layout('components.layouts.mobile')] class extends Component {
    use WithPagination;

    public ?Evento $evento = null;
    public ?int $selectedEventoId = null;
    public string $activeSubTab = 'operacao'; // 'operacao', 'catalogo' ou 'relatorio'
    public string $status = 'ativos';

    // Filtros e Buscas
    public string $search = '';
    public string $filtroSaldo = 'todos'; // 'todos', 'devedores', 'credores'
    public string $filtroEquipe = '';
    public string $filtroCor = '';

    // Modais e Seleções
    public ?int $selectedPessoaId = null;
    public bool $showCompraModal = false;
    public bool $showCreditoModal = false;
    public bool $showExtratoModal = false;
    public bool $showUserModal = false;

    // Aportes de Crédito / Quitação
    public string $val_aporte = '';
    public string $des_aporte = '';
    public string $tip_transacao_credito = 'D'; // 'D' (Depósito) ou 'P' (Pagamento/Quitação)

    // Carrinho de Compras
    public array $cart = []; // [idt_produto => ['qtd' => X, 'nom' => Y, 'val' => Z]]

    // Venda Avulsa
    public bool $showVendaAvulsaModal = false;
    public ?int $vendaAvulsaProdutoId = null;
    public int $vendaAvulsaQuantidade = 1;

    // Performance (FCP/LCP fix)
    public bool $readyToLoad = false;

    public function loadData(): void
    {
        $this->readyToLoad = true;
    }

    public function mount(?Evento $evento = null): void
    {
        if ($evento && $evento->exists) {
            $this->evento = $evento;
            $this->selectedEventoId = $evento->idt_evento;
        } else {
            $this->evento = null;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroSaldo(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEquipe(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroCor(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function eventosAtivos()
    {
        $user = Auth::user();

        $query = Evento::query();

        if ($this->status === 'encerrados') {
            $query->onlyTrashed();
        }

        return $query
            ->when($user->idt_movimento, function ($q) use ($user) {
                return $q->where('idt_movimento', $user->idt_movimento);
            })
            ->orderBy('dat_inicio', 'desc')
            ->get();
    }

    public function selectEvento(int $eventoId): void
    {
        $evento = Evento::withTrashed()->find($eventoId);
        if ($evento) {
            $this->evento = $evento;
            $this->selectedEventoId = $evento->idt_evento;
            $this->resetPage();
            $this->cart = [];
            $this->selectedPessoaId = null;
        }
    }

    public function alterarEvento(): void
    {
        $this->evento = null;
        $this->selectedEventoId = null;
    }

    #[Computed]
    public function pessoas()
    {
        if (!$this->evento || !$this->evento->exists) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        }

        $eventoId = $this->evento->idt_evento;
        $filtro = $this->filtroSaldo;

        return Pessoa::where(function($query) use ($eventoId) {
            $query->whereHas('participantes', fn($q) => $q->where('idt_evento', $eventoId))
                  ->orWhereHas('trabalhadores', fn($q) => $q->where('idt_evento', $eventoId));
        })
        ->when($this->search, function($q) {
            $q->searchByName($this->search);
        })
        ->when($this->filtroCor, function($q) use ($eventoId) {
            $q->whereHas('participantes', fn($qp) => $qp->where('idt_evento', $eventoId)->where('tip_cor_troca', $this->filtroCor));
        })
        ->when($this->filtroEquipe, function($q) use ($eventoId) {
            $q->whereHas('trabalhadores', fn($qt) => $qt->where('idt_evento', $eventoId)->where('idt_equipe', $this->filtroEquipe));
        })
        ->when($filtro !== 'todos', function($q) use ($filtro, $eventoId) {
            $q->whereHas('contas', function($query) use ($eventoId, $filtro) {
                $query->where('idt_evento', $eventoId)
                      ->when($filtro === 'devedores', fn($query) => $query->where('val_saldo', '<', 0))
                      ->when($filtro === 'credores', fn($query) => $query->where('val_saldo', '>', 0));
            });
        })
        ->orderBy('nom_pessoa', 'asc')
        ->paginate(10);
    }

    #[Computed]
    public function produtosDisponiveis()
    {
        return Produto::query()
            ->orderBy('ind_favorito', 'desc')
            ->orderBy('nom_produto', 'asc')
            ->get();
    }

    #[Computed]
    public function equipes()
    {
        if (!$this->evento || !$this->evento->exists) {
            return collect();
        }

        return \App\Models\TipoEquipe::where('idt_movimento', $this->evento->idt_movimento)
            ->orderBy('des_grupo', 'asc')
            ->get();
    }

    #[Computed]
    public function resumoFinanceiro(): array
    {
        if (!$this->evento || !$this->evento->exists) {
            return [
                'faturamento' => 0.00,
                'recebido' => 0.00,
                'devedores' => 0.00,
                'credores' => 0.00,
            ];
        }

        $eventoId = $this->evento->idt_evento;

        $contas = Conta::where('idt_evento', $eventoId)->get();

        $faturamento = Transacao::whereHas('conta', fn($q) => $q->where('idt_evento', $eventoId))
            ->where('tip_transacao', 'C')
            ->sum('val_transacao');

        $recebido = Transacao::whereHas('conta', fn($q) => $q->where('idt_evento', $eventoId))
            ->whereIn('tip_transacao', ['D', 'P'])
            ->sum('val_transacao');

        $devedores = $contas->where('val_saldo', '<', 0)->sum('val_saldo');
        $credores = $contas->where('val_saldo', '>', 0)->sum('val_saldo');

        return [
            'faturamento' => (float) $faturamento,
            'recebido' => (float) $recebido,
            'devedores' => abs((float) $devedores),
            'credores' => (float) $credores,
        ];
    }

    #[Computed]
    public function relatorioVendas()
    {
        if (!$this->evento || !$this->evento->exists) {
            return collect();
        }

        $eventoId = $this->evento->idt_evento;

        return Transacao::whereHas('conta', fn($q) => $q->where('idt_evento', $eventoId))
            ->where('tip_transacao', 'C')
            ->select('idt_produto', 'nom_item', DB::raw('SUM(qtd_item) as total_qtd'), DB::raw('SUM(val_transacao) as total_valor'))
            ->groupBy('idt_produto', 'nom_item')
            ->orderBy('total_qtd', 'desc')
            ->get();
    }

    public function getConta(int $idt_pessoa): Conta
    {
        return Conta::firstOrCreate(
            ['idt_pessoa' => $idt_pessoa, 'idt_evento' => $this->evento->idt_evento],
            ['val_saldo' => 0.00, 'usu_inclusao' => Auth::id()]
        );
    }

    public function getContaAvulsa(): Conta
    {
        $pessoaAvulsa = Pessoa::firstOrCreate(
            ['eml_pessoa' => 'venda.avulsa@sistema.local'],
            [
                'nom_pessoa' => 'Venda Avulsa',
                'dat_nascimento' => '1900-01-01',
            ]
        );

        return Conta::firstOrCreate(
            ['idt_pessoa' => $pessoaAvulsa->idt_pessoa, 'idt_evento' => $this->evento->idt_evento],
            ['val_saldo' => 0.00, 'usu_inclusao' => Auth::id()]
        );
    }

    // Ações de Modal
    public function openCompra(int $idt_pessoa): void
    {
        $this->selectedPessoaId = $idt_pessoa;
        $this->cart = [];
        $this->showCompraModal = true;
    }

    public function openCredito(int $idt_pessoa): void
    {
        $this->selectedPessoaId = $idt_pessoa;
        $this->val_aporte = '';
        $this->des_aporte = '';
        $this->tip_transacao_credito = 'D';
        $this->showCreditoModal = true;
    }

    public function openExtrato(int $idt_pessoa): void
    {
        $this->selectedPessoaId = $idt_pessoa;
        $this->showExtratoModal = true;
    }

    public function openUserModal(int $idt_pessoa): void
    {
        $this->selectedPessoaId = $idt_pessoa;
        $this->showUserModal = true;
    }

    // Lógicas de Carrinho
    public function adicionarAoCarrinho(int $idt_produto): void
    {
        $produto = Produto::find($idt_produto);
        if (!$produto) return;

        $qtdNoCarrinho = $this->cart[$idt_produto]['qtd'] ?? 0;

        if ($produto->qtd_produto < ($qtdNoCarrinho + 1)) {
            $this->dispatch('toast', message: __('messages.alerts.error.insufficient_stock', ['product' => $produto->nom_produto, 'available' => $produto->qtd_produto]), variant: 'error');
            return;
        }

        if (isset($this->cart[$idt_produto])) {
            $this->cart[$idt_produto]['qtd']++;
        } else {
            $this->cart[$idt_produto] = [
                'nom' => $produto->nom_produto,
                'val' => (float) $produto->val_preco,
                'qtd' => 1
            ];
        }
    }

    public function removerDoCarrinho(int $idt_produto): void
    {
        if (isset($this->cart[$idt_produto])) {
            if ($this->cart[$idt_produto]['qtd'] > 1) {
                $this->cart[$idt_produto]['qtd']--;
            } else {
                unset($this->cart[$idt_produto]);
            }
        }
    }

    public function finalizarCompra(): void
    {
        if (!$this->selectedPessoaId) return;

        $conta = $this->getConta($this->selectedPessoaId);

        DB::transaction(function() use ($conta) {
            // Lançar itens do catálogo
            foreach ($this->cart as $idt_produto => $item) {
                $produto = Produto::lockForUpdate()->find($idt_produto);
                if (!$produto || $produto->qtd_produto < $item['qtd']) {
                    throw new \Exception("Estoque esgotado durante o processamento para: " . ($produto->nom_produto ?? 'Produto'));
                }

                Transacao::create([
                    'idt_conta' => $conta->idt_conta,
                    'idt_produto' => $idt_produto,
                    'tip_transacao' => 'C',
                    'nom_item' => $produto->nom_produto,
                    'qtd_item' => $item['qtd'],
                    'val_unitario' => $produto->val_preco,
                    'val_transacao' => $item['qtd'] * $produto->val_preco,
                    'dat_transacao' => now(),
                    'usu_inclusao' => Auth::id(),
                ]);
            }
        });

        $this->showCompraModal = false;
        $this->cart = [];
        $this->dispatch('toast', message: __('messages.alerts.success.purchase_registered'), variant: 'success');
    }

    public function openVendaAvulsa(): void
    {
        $this->vendaAvulsaProdutoId = null;
        $this->vendaAvulsaQuantidade = 1;
        $this->showVendaAvulsaModal = true;
    }

    public function registrarVendaAvulsa(): void
    {
        $this->validate([
            'vendaAvulsaProdutoId' => 'required',
            'vendaAvulsaQuantidade' => 'required|integer|min:1'
        ]);

        $produto = Produto::lockForUpdate()->find($this->vendaAvulsaProdutoId);

        if (!$produto) {
            $this->dispatch('toast', message: __('messages.alerts.error.product_not_found'), variant: 'error');
            return;
        }

        if ($produto->qtd_produto < $this->vendaAvulsaQuantidade) {
            $this->dispatch('toast', message: __('messages.alerts.error.insufficient_stock', ['product' => $produto->nom_produto, 'available' => $produto->qtd_produto]), variant: 'error');
            return;
        }

        $conta = $this->getContaAvulsa();

        DB::transaction(function() use ($conta, $produto) {
            $valorTotal = $this->vendaAvulsaQuantidade * $produto->val_preco;

            // 1. Compra
            Transacao::create([
                'idt_conta' => $conta->idt_conta,
                'idt_produto' => $produto->idt_produto,
                'tip_transacao' => 'C',
                'nom_item' => $produto->nom_produto,
                'qtd_item' => $this->vendaAvulsaQuantidade,
                'val_unitario' => $produto->val_preco,
                'val_transacao' => $valorTotal,
                'dat_transacao' => now(),
                'usu_inclusao' => Auth::id(),
            ]);

            // 2. Pagamento (Quitação imediata)
            Transacao::create([
                'idt_conta' => $conta->idt_conta,
                'idt_produto' => null,
                'tip_transacao' => 'P',
                'nom_item' => 'Pagamento Venda Avulsa',
                'val_transacao' => $valorTotal,
                'dat_transacao' => now(),
                'usu_inclusao' => Auth::id(),
            ]);
        });

        $this->showVendaAvulsaModal = false;
        $this->dispatch('toast', message: __('messages.alerts.success.avulsa_registered'), variant: 'success');
    }

    // Lançamento de Crédito/Aporte
    public function registrarCredito(): void
    {
        $this->validate([
            'val_aporte' => 'required|numeric|min:0.01',
            'des_aporte' => 'nullable|string|max:255',
            'tip_transacao_credito' => 'required|in:D,P'
        ]);

        $conta = $this->getConta($this->selectedPessoaId);
        $valor = (float) $this->val_aporte;

        $desc = $this->des_aporte;
        if (empty($desc)) {
            $desc = $this->tip_transacao_credito === 'D' ? 'Crédito Antecipado' : 'Pagamento de Conta';
        }

        Transacao::create([
            'idt_conta' => $conta->idt_conta,
            'idt_produto' => null,
            'tip_transacao' => $this->tip_transacao_credito,
            'nom_item' => $desc,
            'val_transacao' => $valor,
            'dat_transacao' => now(),
            'usu_inclusao' => Auth::id(),
        ]);

        $this->showCreditoModal = false;
        $this->dispatch('toast', message: __('messages.alerts.success.credit_registered'), variant: 'success');
    }

    // Estorno de transação
    public function estornarTransacao(int $idt_transacao): void
    {
        $transacao = Transacao::find($idt_transacao);
        if ($transacao) {
            $transacao->delete();
            $this->dispatch('toast', message: __('messages.alerts.success.transaction_reversed'), variant: 'success');
        }
    }
}; ?>

<div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">
    {{-- Cabeçalho --}}
    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Mercadinho
            </h1>
            <p class="text-sm text-base-content/70 mt-1">
                Gerencie produtos, estoque e as contas dos participantes e trabalhadores do evento.
            </p>
        </div>
    </header>

    <div wire:init="loadData" aria-live="polite">
        @if(!$readyToLoad)
            <div role="status" class="space-y-5">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="skeleton h-24 rounded-box"></div>
                    <div class="skeleton h-24 rounded-box"></div>
                    <div class="skeleton h-24 rounded-box"></div>
                    <div class="skeleton h-24 rounded-box"></div>
                </div>
                <div class="card bg-base-100 border border-base-300 p-6 flex flex-col items-center justify-center gap-3 min-h-[30vh]">
                    <span class="loading loading-spinner loading-lg text-primary" aria-hidden="true"></span>
                    <p class="text-sm font-semibold text-base-content/70">Carregando dados do Mercadinho...</p>
                </div>
            </div>
        @else

            @if($evento && $evento->exists)
                {{-- Cabeçalho do Evento Selecionado --}}
                <section
                    aria-label="Evento selecionado"
                    class="card bg-base-100 border border-base-300 shadow-xs"
                >
                    <div class="card-body p-4 sm:p-5 flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-lg sm:text-xl font-extrabold text-base-content truncate">
                                {{ $evento->des_evento }}
                            </h2>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="text-xs font-bold text-base-content/60 uppercase tracking-wider">Mercadinho</span>
                                <x-badge-movimento :sigla="$evento->movimento->des_sigla" />
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="alterarEvento"
                            class="btn btn-ghost min-h-12 gap-2 self-start sm:self-center font-semibold"
                        >
                            <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                            <span>Voltar</span>
                        </button>
                    </div>
                </section>

                {{-- Menu Local de Abas --}}
                <div class="overflow-x-auto border-b border-base-300" role="tablist" aria-label="Seções do Mercadinho">
                    <div class="tabs tabs-border flex-nowrap min-w-max">
                        <button
                            type="button"
                            wire:click="$set('activeSubTab', 'operacao')"
                            role="tab"
                            aria-selected="{{ $activeSubTab === 'operacao' ? 'true' : 'false' }}"
                            class="tab min-h-12 px-4 font-semibold whitespace-nowrap gap-2 {{ $activeSubTab === 'operacao' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                        >
                            <x-heroicon-o-shopping-cart class="size-4" aria-hidden="true" />
                            <span>Operar Mercadinho</span>
                        </button>
                        <button
                            type="button"
                            wire:click="$set('activeSubTab', 'catalogo')"
                            role="tab"
                            aria-selected="{{ $activeSubTab === 'catalogo' ? 'true' : 'false' }}"
                            class="tab min-h-12 px-4 font-semibold whitespace-nowrap gap-2 {{ $activeSubTab === 'catalogo' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                        >
                            <x-heroicon-o-cube class="size-4" aria-hidden="true" />
                            <span>Produtos e Estoque</span>
                        </button>
                        <button
                            type="button"
                            wire:click="$set('activeSubTab', 'relatorio')"
                            role="tab"
                            aria-selected="{{ $activeSubTab === 'relatorio' ? 'true' : 'false' }}"
                            class="tab min-h-12 px-4 font-semibold whitespace-nowrap gap-2 {{ $activeSubTab === 'relatorio' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                        >
                            <x-heroicon-o-chart-bar class="size-4" aria-hidden="true" />
                            <span>Relatório de Vendas</span>
                        </button>
                    </div>
                </div>

                @if($activeSubTab === 'catalogo')
                    {{-- Tela do Catálogo --}}
                    <livewire:mercadinho.produtos :evento="$evento" />
                @elseif($activeSubTab === 'relatorio')
                    {{-- Relatório de Vendas --}}
                    <section
                        aria-labelledby="heading-relatorio-vendas"
                        class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
                    >
                        <div class="card-body p-4 sm:p-6 space-y-4">
                            <div>
                                <h2 id="heading-relatorio-vendas" class="text-lg font-extrabold text-base-content">
                                    Relatório de Vendas
                                </h2>
                                <p class="text-sm text-base-content/70 mt-0.5">
                                    Produtos ordenados pela quantidade de vendas realizadas.
                                </p>
                            </div>

                            {{-- Tabela do Relatório (Desktop) --}}
                            <div class="hidden md:block border border-base-300 rounded-box overflow-x-auto bg-base-100">
                                @if($this->relatorioVendas->isEmpty())
                                    <div class="p-8 text-center text-sm text-base-content/60 italic">
                                        Nenhuma venda realizada neste evento.
                                    </div>
                                @else
                                    <table class="table table-zebra w-full">
                                        <thead>
                                            <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                                <th>Produto</th>
                                                <th class="text-center">Vendas</th>
                                                <th class="text-right">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($this->relatorioVendas as $item)
                                                <tr wire:key="rel-{{ $item->idt_produto ?? $loop->index }}">
                                                    <td class="font-semibold text-base-content">
                                                        {{ $item->nom_item }}
                                                    </td>
                                                    <td class="text-center font-bold tabular-nums text-base-content">
                                                        {{ $item->total_qtd }}
                                                    </td>
                                                    <td class="text-right font-bold tabular-nums text-base-content">
                                                        R$ {{ number_format($item->total_valor, 2, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @endif
                            </div>

                            {{-- Lista do Relatório (Mobile) --}}
                            <div class="md:hidden">
                                @if($this->relatorioVendas->isEmpty())
                                    <div class="p-8 text-center text-sm text-base-content/60 italic border border-base-300 rounded-box bg-base-200/40">
                                        Nenhuma venda realizada neste evento.
                                    </div>
                                @else
                                    <ul class="space-y-3" role="list">
                                        @foreach($this->relatorioVendas as $item)
                                            <li
                                                wire:key="rel-mob-{{ $item->idt_produto ?? $loop->index }}"
                                                class="card bg-base-100 border border-base-300 p-4 shadow-xs space-y-2"
                                            >
                                                <div class="font-bold text-base-content">
                                                    {{ $item->nom_item }}
                                                </div>
                                                <div class="flex justify-between items-center text-sm">
                                                    <span class="text-base-content/60">Vendas:</span>
                                                    <span class="font-bold tabular-nums text-base-content">{{ $item->total_qtd }}</span>
                                                </div>
                                                <div class="flex justify-between items-center text-sm">
                                                    <span class="text-base-content/60">Total:</span>
                                                    <span class="font-bold tabular-nums text-base-content">
                                                        R$ {{ number_format($item->total_valor, 2, ',', '.') }}
                                                    </span>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </section>
                @else
                    {{-- Tela Principal de Operação --}}
                    <div class="space-y-5 sm:space-y-6">
                        {{-- Cards Resumo Financeiro --}}
                        <section aria-label="Resumo financeiro" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                            <div class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5">
                                <div class="text-xs font-bold uppercase tracking-wider text-base-content/60">Consumido</div>
                                <div class="text-lg sm:text-2xl font-black tabular-nums mt-1 text-base-content truncate">
                                    R$ {{ number_format($this->resumoFinanceiro['faturamento'], 2, ',', '.') }}
                                </div>
                            </div>
                            <div class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5">
                                <div class="text-xs font-bold uppercase tracking-wider text-base-content/60">Recebido</div>
                                <div class="text-lg sm:text-2xl font-black tabular-nums mt-1 text-success truncate">
                                    R$ {{ number_format($this->resumoFinanceiro['recebido'], 2, ',', '.') }}
                                </div>
                            </div>
                            <div class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5">
                                <div class="text-xs font-bold uppercase tracking-wider text-base-content/60">Devido (a receber)</div>
                                <div class="text-lg sm:text-2xl font-black tabular-nums mt-1 text-error truncate">
                                    R$ {{ number_format($this->resumoFinanceiro['devedores'], 2, ',', '.') }}
                                </div>
                            </div>
                            <div class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5">
                                <div class="text-xs font-bold uppercase tracking-wider text-base-content/60">Positivo (créditos)</div>
                                <div class="text-lg sm:text-2xl font-black tabular-nums mt-1 text-info truncate">
                                    R$ {{ number_format($this->resumoFinanceiro['credores'], 2, ',', '.') }}
                                </div>
                            </div>
                        </section>

                        {{-- Filtros e Lista de Contas --}}
                        <section
                            aria-label="Contas do evento"
                            class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-6 space-y-4"
                        >
                            <div class="flex flex-col gap-3">
                                <div class="flex flex-col lg:flex-row gap-3 lg:items-center justify-between">
                                    <div class="flex flex-col sm:flex-row flex-wrap gap-3 w-full lg:w-auto items-stretch sm:items-center">
                                        <button
                                            type="button"
                                            wire:click="openVendaAvulsa"
                                            class="btn btn-primary min-h-12 gap-2 font-bold w-full sm:w-auto"
                                        >
                                            <x-heroicon-o-shopping-bag class="size-5" aria-hidden="true" />
                                            <span>Venda Avulsa</span>
                                        </button>

                                        <label class="input w-full sm:w-64 min-h-12 bg-base-100 border-base-300 focus-within:border-primary">
                                            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                                            <input
                                                type="search"
                                                wire:model.live.debounce.300ms="search"
                                                placeholder="Buscar pessoa..."
                                                aria-label="Buscar pessoa"
                                                class="grow text-base sm:text-sm"
                                            />
                                        </label>

                                        <select
                                            wire:model.live="filtroEquipe"
                                            aria-label="Filtrar por equipe"
                                            class="select w-full sm:w-44 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary"
                                        >
                                            <option value="">Todas as Equipes</option>
                                            @foreach($this->equipes as $eq)
                                                <option value="{{ $eq->idt_equipe }}">{{ $eq->des_grupo }}</option>
                                            @endforeach
                                        </select>

                                        <select
                                            wire:model.live="filtroCor"
                                            aria-label="Filtrar por cor"
                                            class="select w-full sm:w-44 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary"
                                        >
                                            <option value="">Todas as Cores</option>
                                            @foreach(\App\Enums\CorTroca::cases() as $cor)
                                                <option value="{{ $cor->value }}">{{ $cor->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="flex flex-wrap gap-2 w-full lg:w-auto justify-start lg:justify-end" role="group" aria-label="Filtrar por saldo">
                                        <button
                                            type="button"
                                            wire:click="$set('filtroSaldo', 'todos')"
                                            aria-pressed="{{ $filtroSaldo === 'todos' ? 'true' : 'false' }}"
                                            class="btn btn-sm min-h-12 sm:min-h-10 font-semibold {{ $filtroSaldo === 'todos' ? 'btn-primary' : 'btn-ghost border border-base-300' }}"
                                        >
                                            Todos
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="$set('filtroSaldo', 'devedores')"
                                            aria-pressed="{{ $filtroSaldo === 'devedores' ? 'true' : 'false' }}"
                                            class="btn btn-sm min-h-12 sm:min-h-10 font-semibold {{ $filtroSaldo === 'devedores' ? 'btn-primary' : 'btn-ghost border border-base-300' }}"
                                        >
                                            Saldo Devedor
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="$set('filtroSaldo', 'credores')"
                                            aria-pressed="{{ $filtroSaldo === 'credores' ? 'true' : 'false' }}"
                                            class="btn btn-sm min-h-12 sm:min-h-10 font-semibold {{ $filtroSaldo === 'credores' ? 'btn-primary' : 'btn-ghost border border-base-300' }}"
                                        >
                                            Com Crédito
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Tabela de Pessoas e Contas (Desktop) --}}
                            <div class="hidden md:block border border-base-300 rounded-box overflow-x-auto bg-base-100">
                                @if($this->pessoas->isEmpty())
                                    <div class="p-8 text-center text-sm text-base-content/60 italic">
                                        Nenhum participante ou trabalhador encontrado.
                                    </div>
                                @else
                                    <table class="table w-full">
                                        <thead>
                                            <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                                <th>Nome / Apelido</th>
                                                <th>Tipo</th>
                                                <th>Saldo Atual</th>
                                                <th class="text-right">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($this->pessoas as $pessoa)
                                                @php
                                                    $conta = $this->getConta($pessoa->idt_pessoa);
                                                    $saldo = (float) $conta->val_saldo;
                                                    $isTrabalhador = $pessoa->trabalhadores()->where('idt_evento', $evento->idt_evento)->exists();
                                                    $tipoLabel = $isTrabalhador ? 'Trabalhador' : 'Participante';
                                                @endphp
                                                <tr wire:key="pessoa-desk-{{ $pessoa->idt_pessoa }}" class="hover:bg-base-200/50">
                                                    <td>
                                                        <button
                                                            type="button"
                                                            wire:click="openUserModal({{ $pessoa->idt_pessoa }})"
                                                            class="text-left font-bold text-base-content hover:text-primary hover:underline cursor-pointer transition-colors"
                                                            title="Clique para ver os detalhes do usuário"
                                                        >
                                                            {{ $pessoa->nom_pessoa }}
                                                        </button>
                                                        @if($pessoa->nom_apelido)
                                                            <div class="text-xs text-base-content/60">
                                                                ({{ $pessoa->nom_apelido }})
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-sm badge-soft font-bold {{ $isTrabalhador ? 'badge-primary' : 'badge-success' }}">
                                                            {{ $tipoLabel }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="font-extrabold text-sm tabular-nums {{ $saldo < 0 ? 'text-error' : ($saldo > 0 ? 'text-info' : 'text-base-content/60') }}">
                                                            R$ {{ number_format($saldo, 2, ',', '.') }}
                                                        </span>
                                                    </td>
                                                    <td class="text-right">
                                                        <div class="inline-flex items-center justify-end gap-1.5">
                                                            <button
                                                                type="button"
                                                                wire:click="openCompra({{ $pessoa->idt_pessoa }})"
                                                                class="btn btn-primary btn-sm min-h-10 gap-1.5 font-semibold"
                                                            >
                                                                <x-heroicon-o-shopping-bag class="size-4" aria-hidden="true" />
                                                                <span>Lançar Compra</span>
                                                            </button>
                                                            <button
                                                                type="button"
                                                                wire:click="openCredito({{ $pessoa->idt_pessoa }})"
                                                                class="btn btn-success btn-soft btn-sm min-h-10 gap-1.5 font-semibold"
                                                            >
                                                                <x-heroicon-o-banknotes class="size-4" aria-hidden="true" />
                                                                <span>Crédito / Pgto</span>
                                                            </button>
                                                            <button
                                                                type="button"
                                                                wire:click="openExtrato({{ $pessoa->idt_pessoa }})"
                                                                class="btn btn-ghost btn-sm min-h-10 gap-1.5 font-semibold"
                                                            >
                                                                <x-heroicon-o-document-magnifying-glass class="size-4" aria-hidden="true" />
                                                                <span>Extrato</span>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @endif
                            </div>

                            {{-- Lista de Pessoas (Mobile - Acordeão) --}}
                            <div class="md:hidden">
                                @if($this->pessoas->isEmpty())
                                    <div class="p-8 text-center text-sm text-base-content/60 italic border border-base-300 rounded-box bg-base-200/40">
                                        Nenhum participante ou trabalhador encontrado.
                                    </div>
                                @else
                                    <div class="space-y-3">
                                        @foreach($this->pessoas as $pessoa)
                                            @php
                                                $conta = $this->getConta($pessoa->idt_pessoa);
                                                $saldo = (float) $conta->val_saldo;
                                                $isTrabalhador = $pessoa->trabalhadores()->where('idt_evento', $evento->idt_evento)->exists();
                                                $tipoLabel = $isTrabalhador ? 'Trabalhador' : 'Participante';
                                            @endphp
                                            <div
                                                wire:key="pessoa-mob-{{ $pessoa->idt_pessoa }}"
                                                x-data="{ expanded: false }"
                                                class="card bg-base-100 border border-base-300 overflow-hidden shadow-xs transition-all duration-200"
                                                :class="expanded ? 'border-primary/60 ring-1 ring-primary/30' : ''"
                                            >
                                                {{-- Cabeçalho do Accordion (Recolhido) --}}
                                                <div
                                                    @click="expanded = !expanded"
                                                    class="flex items-center justify-between gap-2 p-3.5 cursor-pointer"
                                                >
                                                    <div class="flex-1 min-w-0">
                                                        <button
                                                            type="button"
                                                            wire:click.stop="openUserModal({{ $pessoa->idt_pessoa }})"
                                                            @click.stop
                                                            class="block max-w-full text-left font-bold text-base-content truncate hover:text-primary hover:underline transition-colors"
                                                            title="Clique para ver os detalhes do usuário"
                                                        >
                                                            {{ $pessoa->nom_pessoa }}
                                                        </button>
                                                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                                                            @if($pessoa->nom_apelido)
                                                                <span class="text-xs text-base-content/60 truncate">
                                                                    ({{ $pessoa->nom_apelido }})
                                                                </span>
                                                            @endif
                                                            <span class="badge badge-xs badge-soft font-bold {{ $isTrabalhador ? 'badge-primary' : 'badge-success' }}">
                                                                {{ $tipoLabel }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div class="flex items-center gap-1 shrink-0">
                                                        <span class="text-sm font-extrabold tabular-nums {{ $saldo < 0 ? 'text-error' : ($saldo > 0 ? 'text-info' : 'text-base-content/60') }}">
                                                            R$ {{ number_format($saldo, 2, ',', '.') }}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            @click.stop="expanded = !expanded"
                                                            :aria-expanded="expanded"
                                                            aria-label="Expandir ações de {{ $pessoa->nom_pessoa }}"
                                                            class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 text-base-content/60"
                                                        >
                                                            <x-heroicon-o-chevron-down
                                                                class="size-5 transition-transform duration-200"
                                                                ::class="expanded ? 'rotate-180' : ''"
                                                                aria-hidden="true"
                                                            />
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- Conteúdo Expandido --}}
                                                <div
                                                    x-show="expanded"
                                                    x-collapse
                                                    x-cloak
                                                    class="border-t border-base-300 bg-base-200/50 p-4 space-y-3"
                                                >
                                                    <div class="flex justify-between items-center text-sm">
                                                        <span class="text-base-content/70 font-medium">Saldo Atual:</span>
                                                        <span class="font-black text-base tabular-nums {{ $saldo < 0 ? 'text-error' : ($saldo > 0 ? 'text-info' : 'text-base-content/60') }}">
                                                            R$ {{ number_format($saldo, 2, ',', '.') }}
                                                        </span>
                                                    </div>

                                                    <div class="space-y-2 pt-1">
                                                        <button
                                                            type="button"
                                                            wire:click="openCompra({{ $pessoa->idt_pessoa }})"
                                                            class="btn btn-primary w-full min-h-12 gap-2 font-bold"
                                                        >
                                                            <x-heroicon-o-shopping-bag class="size-5" aria-hidden="true" />
                                                            <span>Lançar Compra</span>
                                                        </button>

                                                        <div class="grid grid-cols-2 gap-2">
                                                            <button
                                                                type="button"
                                                                wire:click="openCredito({{ $pessoa->idt_pessoa }})"
                                                                class="btn btn-success btn-soft w-full min-h-12 gap-1.5 font-semibold"
                                                            >
                                                                <x-heroicon-o-banknotes class="size-4" aria-hidden="true" />
                                                                <span>Crédito / Pgto</span>
                                                            </button>

                                                            <button
                                                                type="button"
                                                                wire:click="openExtrato({{ $pessoa->idt_pessoa }})"
                                                                class="btn btn-outline border-base-300 bg-base-100 w-full min-h-12 gap-1.5 font-semibold"
                                                            >
                                                                <x-heroicon-o-document-magnifying-glass class="size-4" aria-hidden="true" />
                                                                <span>Extrato</span>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Paginação --}}
                            <div class="pt-2">
                                {{ $this->pessoas->links() }}
                            </div>
                        </section>
                    </div>
                @endif

                {{-- ══════════════════════════════════════════════════════════════════
                     MODAL DETALHES DO USUÁRIO
                     ══════════════════════════════════════════════════════════════════ --}}
                @if($showUserModal && $selectedPessoaId)
                    @php
                        $pessoaUserModal = Pessoa::find($selectedPessoaId);

                        $equipeUserModal = 'Sem Equipe';
                        if ($pessoaUserModal && $evento) {
                            $trab = $pessoaUserModal->trabalhadores()->where('idt_evento', $evento->idt_evento)->first();
                            if ($trab && $trab->equipe) {
                                $equipeUserModal = $trab->equipe->des_grupo;
                            } else {
                                $part = $pessoaUserModal->participantes()->where('idt_evento', $evento->idt_evento)->first();
                                if ($part && $part->tip_cor_troca) {
                                    $equipeUserModal = 'Grupo ' . ucfirst($part->tip_cor_troca);
                                } elseif ($part) {
                                    $equipeUserModal = 'Participante';
                                }
                            }
                        }

                        $rawTel = $pessoaUserModal?->tel_pessoa;
                        $cleanTel = \App\Services\PhoneService::clean($rawTel);
                        $formattedTel = \App\Services\PhoneService::format($rawTel) ?: ($rawTel ?: 'Não informado');
                        $waUrl = $cleanTel ? "https://wa.me/55{$cleanTel}" : null;
                    @endphp
                    <div
                        class="modal modal-open modal-bottom sm:modal-middle"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-user-title"
                        x-data
                        @keydown.escape.window="$wire.set('showUserModal', false)"
                    >
                        <div class="modal-box w-full sm:max-w-md bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 space-y-5">
                            <div class="sm:hidden flex justify-center -mt-2 mb-1">
                                <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 id="modal-user-title" class="text-lg font-extrabold text-base-content">
                                        Detalhes do Usuário
                                    </h3>
                                    <p class="text-sm text-base-content/65 mt-0.5">
                                        Informações de contato e equipe no evento.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="$set('showUserModal', false)"
                                    class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2"
                                    aria-label="Fechar detalhes do usuário"
                                >
                                    <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                                </button>
                            </div>

                            <div class="space-y-3">
                                {{-- Nome --}}
                                <div class="bg-base-200 p-4 rounded-xl border border-base-300 space-y-1">
                                    <div class="text-xs font-bold text-base-content/60 uppercase tracking-wider">Nome</div>
                                    <div class="font-bold text-base text-base-content">
                                        {{ $pessoaUserModal->nom_pessoa }}
                                    </div>
                                    @if($pessoaUserModal->nom_apelido)
                                        <div class="text-xs text-base-content/65">
                                            Apelido: {{ $pessoaUserModal->nom_apelido }}
                                        </div>
                                    @endif
                                </div>

                                {{-- Equipe --}}
                                <div class="bg-base-200 p-4 rounded-xl border border-base-300 space-y-1">
                                    <div class="text-xs font-bold text-base-content/60 uppercase tracking-wider">Equipe / Grupo</div>
                                    <div class="font-semibold text-sm text-base-content flex items-center gap-2">
                                        <x-heroicon-o-user-group class="size-4 text-primary shrink-0" aria-hidden="true" />
                                        <span>{{ $equipeUserModal }}</span>
                                    </div>
                                </div>

                                {{-- WhatsApp --}}
                                <div class="bg-base-200 p-4 rounded-xl border border-base-300 space-y-1">
                                    <div class="text-xs font-bold text-base-content/60 uppercase tracking-wider">WhatsApp</div>
                                    @if($waUrl)
                                        <a
                                            href="{{ $waUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 text-success font-bold text-base hover:underline transition-colors min-h-11"
                                        >
                                            <x-heroicon-o-phone class="size-4 shrink-0" aria-hidden="true" />
                                            <span>{{ $formattedTel }}</span>
                                            <x-heroicon-o-arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                                        </a>
                                    @else
                                        <div class="text-sm text-base-content/60 italic">
                                            {{ $formattedTel }}
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="modal-action mt-0 pt-3 border-t border-base-300">
                                <button
                                    type="button"
                                    wire:click="$set('showUserModal', false)"
                                    class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                                >
                                    Fechar
                                </button>
                            </div>
                        </div>
                        <div class="modal-backdrop" wire:click="$set('showUserModal', false)"></div>
                    </div>
                @endif

                {{-- ══════════════════════════════════════════════════════════════════
                     MODAL LANÇAR COMPRA
                     ══════════════════════════════════════════════════════════════════ --}}
                @if($showCompraModal && $selectedPessoaId)
                    @php
                        $pessoaSelected = Pessoa::find($selectedPessoaId);
                        $totalFinalCompra = collect($cart)->sum(fn($item) => $item['qtd'] * $item['val']);
                    @endphp
                    <div
                        class="modal modal-open modal-bottom sm:modal-middle"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-compra-title"
                        x-data
                        @keydown.escape.window="$wire.set('showCompraModal', false)"
                    >
                        <div class="modal-box w-full sm:max-w-4xl bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 flex flex-col max-h-[90vh] gap-4">
                            <div class="sm:hidden flex justify-center -mt-2">
                                <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                            </div>

                            <div class="flex items-start justify-between gap-3 shrink-0">
                                <div class="min-w-0">
                                    <h3 id="modal-compra-title" class="text-lg font-extrabold text-base-content truncate">
                                        Registrar Compra - {{ $pessoaSelected->nom_pessoa }}
                                    </h3>
                                    <p class="text-sm text-base-content/65 mt-0.5">
                                        Selecione os produtos do catálogo para registrar a compra.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="$set('showCompraModal', false)"
                                    class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2 shrink-0"
                                    aria-label="Fechar janela de compra"
                                >
                                    <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 overflow-y-auto md:overflow-hidden flex-1 min-h-0">
                                {{-- Lado Esquerdo: Catálogo de Produtos --}}
                                <div class="flex flex-col space-y-2.5 md:overflow-hidden min-h-0">
                                    <h4 class="font-bold text-base-content text-sm">Catálogo de Produtos</h4>
                                    <div class="overflow-y-auto flex-1 max-h-60 md:max-h-none border border-base-300 rounded-xl p-2.5 space-y-2 bg-base-200/60">
                                        @forelse($this->produtosDisponiveis as $prod)
                                            <div
                                                wire:key="cart-prod-{{ $prod->idt_produto }}"
                                                class="flex items-center justify-between gap-3 p-3 bg-base-100 rounded-xl shadow-xs border border-base-300"
                                            >
                                                <div class="min-w-0">
                                                    <div class="font-semibold text-sm text-base-content flex items-center gap-1.5">
                                                        @if($prod->ind_favorito)
                                                            <x-heroicon-s-star class="size-4 text-warning shrink-0" aria-hidden="true" />
                                                            <span class="sr-only">Favorito</span>
                                                        @endif
                                                        <span class="truncate">{{ $prod->nom_produto }}</span>
                                                    </div>
                                                    <div class="text-xs text-base-content/60 tabular-nums mt-0.5">
                                                        R$ {{ number_format($prod->val_preco, 2, ',', '.') }} | Estoque: {{ $prod->qtd_produto }}
                                                    </div>
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="adicionarAoCarrinho({{ $prod->idt_produto }})"
                                                    @disabled($prod->qtd_produto <= 0)
                                                    class="btn btn-primary btn-soft btn-sm min-h-11 gap-1 shrink-0 font-bold"
                                                    aria-label="Adicionar {{ $prod->nom_produto }} ao carrinho"
                                                >
                                                    <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                                                    <span>Add</span>
                                                </button>
                                            </div>
                                        @empty
                                            <div class="text-center text-xs text-base-content/60 py-8 italic">
                                                Nenhum produto encontrado.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Lado Direito: Carrinho de Compras --}}
                                <div class="flex flex-col border border-base-300 rounded-xl p-4 bg-base-100 justify-between md:overflow-hidden min-h-0">
                                    <div class="flex flex-col md:overflow-hidden flex-1 min-h-0">
                                        <h4 class="font-bold text-base-content text-sm mb-3">Resumo da Compra</h4>

                                        <div class="flex-1 overflow-y-auto max-h-48 md:max-h-none space-y-2 pr-1">
                                            @if(empty($cart))
                                                <div class="text-center text-base-content/60 py-10 italic text-sm">
                                                    Nenhum item selecionado.
                                                </div>
                                            @endif

                                            @foreach($cart as $id_prod => $item)
                                                <div
                                                    wire:key="cart-item-{{ $id_prod }}"
                                                    class="flex items-center justify-between gap-2 p-2.5 bg-base-200 rounded-xl"
                                                >
                                                    <div class="text-sm min-w-0">
                                                        <span class="font-semibold text-base-content">{{ $item['nom'] }}</span>
                                                        <span class="text-xs text-base-content/60 tabular-nums"> (x{{ $item['qtd'] }})</span>
                                                    </div>
                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <span class="text-sm font-bold tabular-nums text-base-content">
                                                            R$ {{ number_format($item['qtd'] * $item['val'], 2, ',', '.') }}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            wire:click="removerDoCarrinho({{ $id_prod }})"
                                                            class="btn btn-ghost btn-circle btn-sm min-h-10 min-w-10 text-error"
                                                            aria-label="Remover uma unidade de {{ $item['nom'] }}"
                                                        >
                                                            <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="border-t border-base-300 pt-4 mt-4 space-y-3 shrink-0">
                                        <div class="flex justify-between items-center font-black text-lg text-base-content tabular-nums">
                                            <span>Total:</span>
                                            <span>R$ {{ number_format($totalFinalCompra, 2, ',', '.') }}</span>
                                        </div>

                                        <div class="flex flex-col-reverse sm:flex-row gap-2 sm:justify-end">
                                            <button
                                                type="button"
                                                wire:click="$set('showCompraModal', false)"
                                                class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                                            >
                                                Fechar
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="finalizarCompra"
                                                @disabled($totalFinalCompra <= 0)
                                                class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                                            >
                                                Confirmar Compra
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-backdrop" wire:click="$set('showCompraModal', false)"></div>
                    </div>
                @endif

                {{-- ══════════════════════════════════════════════════════════════════
                     MODAL ADICIONAR CRÉDITO / PAGAMENTO
                     ══════════════════════════════════════════════════════════════════ --}}
                @if($showCreditoModal && $selectedPessoaId)
                    @php
                        $pessoaSelected = Pessoa::find($selectedPessoaId);
                        $contaSelected = $this->getConta($selectedPessoaId);
                    @endphp
                    <div
                        class="modal modal-open modal-bottom sm:modal-middle"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-credito-title"
                        x-data
                        @keydown.escape.window="$wire.set('showCreditoModal', false)"
                    >
                        <div class="modal-box w-full sm:max-w-md bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 space-y-5">
                            <div class="sm:hidden flex justify-center -mt-2 mb-1">
                                <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 id="modal-credito-title" class="text-lg font-extrabold text-base-content">
                                        Lançar Crédito / Pagamento - {{ $pessoaSelected->nom_pessoa }}
                                    </h3>
                                    <p class="text-sm text-base-content/65 mt-0.5">
                                        Adicione créditos antecipados ou quitação de saldo pendente.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="$set('showCreditoModal', false)"
                                    class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2 shrink-0"
                                    aria-label="Fechar janela de crédito"
                                >
                                    <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                                </button>
                            </div>

                            <div class="text-sm bg-base-200 border border-base-300 p-3.5 rounded-xl flex justify-between items-center">
                                <span class="text-base-content/70 font-medium">Saldo Atual:</span>
                                <span class="font-black text-base tabular-nums {{ $contaSelected->val_saldo < 0 ? 'text-error' : ($contaSelected->val_saldo > 0 ? 'text-info' : 'text-base-content/60') }}">
                                    R$ {{ number_format($contaSelected->val_saldo, 2, ',', '.') }}
                                </span>
                            </div>

                            <form wire:submit.prevent="registrarCredito" class="space-y-4">
                                <fieldset class="space-y-2">
                                    <legend class="text-sm font-semibold text-base-content">Tipo de Lançamento</legend>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <label class="flex items-center gap-2.5 p-3 min-h-12 rounded-xl border border-base-300 bg-base-200/40 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary/10 transition-colors">
                                            <input
                                                type="radio"
                                                wire:model="tip_transacao_credito"
                                                value="D"
                                                class="radio radio-primary radio-sm"
                                            />
                                            <span class="text-sm font-medium text-base-content">Crédito / Aporte Antecipado</span>
                                        </label>
                                        <label class="flex items-center gap-2.5 p-3 min-h-12 rounded-xl border border-base-300 bg-base-200/40 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary/10 transition-colors">
                                            <input
                                                type="radio"
                                                wire:model="tip_transacao_credito"
                                                value="P"
                                                class="radio radio-primary radio-sm"
                                            />
                                            <span class="text-sm font-medium text-base-content">Quitar Saldo Final</span>
                                        </label>
                                    </div>
                                </fieldset>

                                <x-ui.input
                                    wire:model="val_aporte"
                                    label="Valor (R$)"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="Ex: 50.00"
                                    required
                                />

                                <x-ui.input
                                    wire:model="des_aporte"
                                    label="Observação (Opcional)"
                                    placeholder="Ex: PIX recebido por Maria"
                                />

                                <div class="divider my-0"></div>

                                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                                    <button
                                        type="button"
                                        wire:click="$set('showCreditoModal', false)"
                                        class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="submit"
                                        class="btn btn-success min-h-12 w-full sm:w-auto font-bold"
                                    >
                                        Salvar Lançamento
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="modal-backdrop" wire:click="$set('showCreditoModal', false)"></div>
                    </div>
                @endif

                {{-- ══════════════════════════════════════════════════════════════════
                     MODAL EXTRATO DE TRANSAÇÕES
                     ══════════════════════════════════════════════════════════════════ --}}
                @if($showExtratoModal && $selectedPessoaId)
                    @php
                        $pessoaSelected = Pessoa::find($selectedPessoaId);
                        $contaSelected = $this->getConta($selectedPessoaId);
                        $transacoesList = $contaSelected->transacoes()->orderBy('dat_transacao', 'desc')->get();
                    @endphp
                    <div
                        class="modal modal-open modal-bottom sm:modal-middle"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-extrato-title"
                        x-data
                        @keydown.escape.window="$wire.set('showExtratoModal', false)"
                    >
                        <div class="modal-box w-full sm:max-w-2xl bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 flex flex-col max-h-[85vh] gap-4">
                            <div class="sm:hidden flex justify-center -mt-2">
                                <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                            </div>

                            <div class="flex items-start justify-between gap-3 shrink-0">
                                <div class="min-w-0">
                                    <h3 id="modal-extrato-title" class="text-lg font-extrabold text-base-content truncate">
                                        Extrato Financeiro - {{ $pessoaSelected->nom_pessoa }}
                                    </h3>
                                    <p class="text-sm text-base-content/65 mt-0.5">
                                        Extrato detalhado do consumo no Mercadinho durante o evento.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="$set('showExtratoModal', false)"
                                    class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2 shrink-0"
                                    aria-label="Fechar extrato financeiro"
                                >
                                    <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                                </button>
                            </div>

                            <div class="stats stats-vertical sm:stats-horizontal w-full bg-base-200 border border-base-300 shrink-0">
                                <div class="stat place-items-center py-3 px-4">
                                    <div class="stat-title text-xs font-bold uppercase tracking-wider text-base-content/60">Total Compras</div>
                                    <div class="stat-value text-lg font-black tabular-nums text-base-content">
                                        R$ {{ number_format($transacoesList->where('tip_transacao', 'C')->sum('val_transacao'), 2, ',', '.') }}
                                    </div>
                                </div>
                                <div class="stat place-items-center py-3 px-4">
                                    <div class="stat-title text-xs font-bold uppercase tracking-wider text-base-content/60">Total Aportado</div>
                                    <div class="stat-value text-lg font-black tabular-nums text-success">
                                        R$ {{ number_format($transacoesList->whereIn('tip_transacao', ['D', 'P'])->sum('val_transacao'), 2, ',', '.') }}
                                    </div>
                                </div>
                                <div class="stat place-items-center py-3 px-4">
                                    <div class="stat-title text-xs font-bold uppercase tracking-wider text-base-content/60">Saldo Atual</div>
                                    <div class="stat-value text-lg font-black tabular-nums {{ $contaSelected->val_saldo < 0 ? 'text-error' : ($contaSelected->val_saldo > 0 ? 'text-info' : 'text-base-content/60') }}">
                                        R$ {{ number_format($contaSelected->val_saldo, 2, ',', '.') }}
                                    </div>
                                </div>
                            </div>

                            <div class="overflow-y-auto flex-1 min-h-0 border border-base-300 rounded-xl bg-base-100">
                                @if($transacoesList->isEmpty())
                                    <div class="p-8 text-center text-base-content/60 italic text-sm">
                                        Nenhuma movimentação financeira registrada nesta conta.
                                    </div>
                                @else
                                    {{-- Tabela de Histórico (Desktop) --}}
                                    <div class="hidden md:block overflow-x-auto">
                                        <table class="table table-sm w-full">
                                            <thead>
                                                <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                                    <th>Data/Hora</th>
                                                    <th>Descrição</th>
                                                    <th>Operação</th>
                                                    <th>Valor</th>
                                                    <th class="text-right">Ação</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($transacoesList as $trans)
                                                    @php
                                                        $isDebito = $trans->tip_transacao === 'C';
                                                        $opLabel = $trans->tip_transacao === 'C' ? 'Compra' : ($trans->tip_transacao === 'D' ? 'Aporte' : 'Pagamento');
                                                        $opBadge = $trans->tip_transacao === 'C' ? 'badge-error' : ($trans->tip_transacao === 'D' ? 'badge-info' : 'badge-success');
                                                    @endphp
                                                    <tr wire:key="ext-desk-{{ $trans->idt_transacao }}">
                                                        <td class="text-xs tabular-nums whitespace-nowrap text-base-content/70">
                                                            {{ $trans->dat_transacao->format('d/m H:i') }}
                                                        </td>
                                                        <td class="font-medium text-xs text-base-content min-w-[120px]">
                                                            {{ $trans->nom_item ?? $trans->des_transacao }}
                                                            @if($trans->qtd_item)
                                                                <span class="text-base-content/60"> (x{{ $trans->qtd_item }})</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="badge {{ $opBadge }} badge-soft badge-xs font-bold uppercase">
                                                                {{ $opLabel }}
                                                            </span>
                                                        </td>
                                                        <td class="font-bold text-xs tabular-nums whitespace-nowrap">
                                                            <span class="{{ $isDebito ? 'text-base-content' : 'text-success' }}">
                                                                {{ $isDebito ? '-' : '+' }} R$ {{ number_format($trans->val_transacao, 2, ',', '.') }}
                                                            </span>
                                                        </td>
                                                        <td class="text-right">
                                                            <button
                                                                type="button"
                                                                wire:confirm="Deseja realmente estornar esta transação? Isso reverterá o saldo da conta e devolverá os itens ao estoque (se aplicável)."
                                                                wire:click="estornarTransacao({{ $trans->idt_transacao }})"
                                                                class="btn btn-ghost btn-xs min-h-9 text-error gap-1 font-semibold"
                                                            >
                                                                <x-heroicon-o-arrow-uturn-left class="size-3.5" aria-hidden="true" />
                                                                <span>Estornar</span>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    {{-- Feed de Histórico (Mobile) --}}
                                    <div class="md:hidden divide-y divide-base-300">
                                        @foreach($transacoesList as $trans)
                                            @php
                                                $isDebito = $trans->tip_transacao === 'C';
                                                $opLabel = $trans->tip_transacao === 'C' ? 'Compra' : ($trans->tip_transacao === 'D' ? 'Aporte' : 'Pagamento');
                                                $opBadge = $trans->tip_transacao === 'C' ? 'badge-error' : ($trans->tip_transacao === 'D' ? 'badge-info' : 'badge-success');
                                            @endphp
                                            <div wire:key="ext-mob-{{ $trans->idt_transacao }}" class="p-4 space-y-2.5">
                                                <div class="flex justify-between items-start gap-3">
                                                    <div class="min-w-0">
                                                        <p class="font-semibold text-sm text-base-content">
                                                            {{ $trans->nom_item ?? $trans->des_transacao }}
                                                            @if($trans->qtd_item)
                                                                <span class="text-base-content/60 font-normal"> (x{{ $trans->qtd_item }})</span>
                                                            @endif
                                                        </p>
                                                        <p class="text-xs text-base-content/60 tabular-nums mt-0.5">
                                                            {{ $trans->dat_transacao->format('d/m H:i') }}
                                                        </p>
                                                    </div>
                                                    <div class="font-bold text-sm tabular-nums whitespace-nowrap text-right shrink-0">
                                                        <span class="{{ $isDebito ? 'text-base-content' : 'text-success' }}">
                                                            {{ $isDebito ? '-' : '+' }} R$ {{ number_format($trans->val_transacao, 2, ',', '.') }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="flex justify-between items-center gap-3">
                                                    <span class="badge {{ $opBadge }} badge-soft badge-xs font-bold uppercase">
                                                        {{ $opLabel }}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        wire:confirm="Deseja realmente estornar esta transação? Isso reverterá o saldo da conta e devolverá os itens ao estoque (se aplicável)."
                                                        wire:click="estornarTransacao({{ $trans->idt_transacao }})"
                                                        class="btn btn-ghost btn-sm min-h-11 text-error gap-1 font-semibold"
                                                    >
                                                        <x-heroicon-o-arrow-uturn-left class="size-4" aria-hidden="true" />
                                                        <span>Estornar</span>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="modal-action mt-0 shrink-0">
                                <button
                                    type="button"
                                    wire:click="$set('showExtratoModal', false)"
                                    class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                                >
                                    Fechar
                                </button>
                            </div>
                        </div>
                        <div class="modal-backdrop" wire:click="$set('showExtratoModal', false)"></div>
                    </div>
                @endif

                {{-- ══════════════════════════════════════════════════════════════════
                     MODAL VENDA AVULSA
                     ══════════════════════════════════════════════════════════════════ --}}
                @if($showVendaAvulsaModal)
                    <div
                        class="modal modal-open modal-bottom sm:modal-middle"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="modal-avulsa-title"
                        x-data
                        @keydown.escape.window="$wire.set('showVendaAvulsaModal', false)"
                    >
                        <div class="modal-box w-full sm:max-w-md bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 space-y-5">
                            <div class="sm:hidden flex justify-center -mt-2 mb-1">
                                <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                            </div>

                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 id="modal-avulsa-title" class="text-lg font-extrabold text-base-content">
                                        Venda Avulsa (Instantânea)
                                    </h3>
                                    <p class="text-sm text-base-content/65 mt-0.5">
                                        Registre uma venda avulsa. O estoque é reduzido e o valor contabilizado no faturamento.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="$set('showVendaAvulsaModal', false)"
                                    class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2 shrink-0"
                                    aria-label="Fechar venda avulsa"
                                >
                                    <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                                </button>
                            </div>

                            <form wire:submit.prevent="registrarVendaAvulsa" class="space-y-4">
                                <x-ui.select
                                    wire:model="vendaAvulsaProdutoId"
                                    label="Produto"
                                    placeholder="Selecione um produto"
                                    required
                                >
                                    @foreach($this->produtosDisponiveis as $prod)
                                        <option value="{{ $prod->idt_produto }}">
                                            {{ $prod->nom_produto }} (R$ {{ number_format($prod->val_preco, 2, ',', '.') }})
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                <x-ui.input
                                    wire:model="vendaAvulsaQuantidade"
                                    label="Quantidade"
                                    type="number"
                                    min="1"
                                    required
                                />

                                <div class="divider my-0"></div>

                                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                                    <button
                                        type="button"
                                        wire:click="$set('showVendaAvulsaModal', false)"
                                        class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="submit"
                                        class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                                    >
                                        Confirmar Venda
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="modal-backdrop" wire:click="$set('showVendaAvulsaModal', false)"></div>
                    </div>
                @endif
            @else
                {{-- ══════════════════════════════════════════════════════════════════
                     TELA DE SELEÇÃO DO EVENTO
                     ══════════════════════════════════════════════════════════════════ --}}
                <div class="space-y-5">
                    <div class="overflow-x-auto border-b border-base-300" role="tablist" aria-label="Status dos eventos">
                        <div class="tabs tabs-border flex-nowrap min-w-max">
                            <button
                                type="button"
                                wire:click="$set('status', 'ativos')"
                                role="tab"
                                aria-selected="{{ $status === 'ativos' ? 'true' : 'false' }}"
                                class="tab min-h-12 px-4 font-semibold whitespace-nowrap gap-2 {{ $status === 'ativos' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                            >
                                <x-heroicon-o-calendar class="size-4" aria-hidden="true" />
                                <span>Eventos Ativos</span>
                            </button>
                            <button
                                type="button"
                                wire:click="$set('status', 'encerrados')"
                                role="tab"
                                aria-selected="{{ $status === 'encerrados' ? 'true' : 'false' }}"
                                class="tab min-h-12 px-4 font-semibold whitespace-nowrap gap-2 {{ $status === 'encerrados' ? 'tab-active text-primary' : 'text-base-content/70 hover:text-base-content' }}"
                            >
                                <x-heroicon-o-archive-box class="size-4" aria-hidden="true" />
                                <span>Eventos Encerrados</span>
                            </button>
                        </div>
                    </div>

                    @if($this->eventosAtivos->isEmpty())
                        <div class="card bg-base-100 border border-base-300 shadow-xs p-8 text-center text-sm italic text-base-content/60">
                            {{ $status === 'encerrados' ? 'Nenhum evento encerrado encontrado.' : 'Nenhum evento ativo cadastrado no momento.' }}
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                            @foreach($this->eventosAtivos as $evt)
                                <article
                                    wire:key="evt-{{ $evt->idt_evento }}"
                                    wire:click="selectEvento({{ $evt->idt_evento }})"
                                    class="group card bg-base-100 border border-base-300 shadow-xs overflow-hidden hover:shadow-md hover:border-primary/60 cursor-pointer transition-all duration-200"
                                >
                                    <div class="px-5 pt-5 flex justify-between items-start gap-2">
                                        <span class="badge badge-ghost badge-sm font-black uppercase">
                                            Nº {{ $evt->num_evento }}
                                        </span>
                                        <x-badge-movimento :sigla="$evt->movimento->des_sigla" />
                                    </div>

                                    <div class="card-body p-5 gap-3">
                                        <h2 class="text-lg font-extrabold text-base-content line-clamp-2 min-h-[3.25rem] group-hover:text-primary transition-colors">
                                            {{ $evt->des_evento }}
                                        </h2>

                                        <div class="space-y-2">
                                            <div class="flex items-center gap-2 text-base-content/75 text-sm">
                                                <x-heroicon-o-calendar class="size-4 text-primary shrink-0" aria-hidden="true" />
                                                <span>{{ $evt->getDataInicioFormatada() }} a {{ $evt->getDataTerminoFormatada() }}</span>
                                            </div>

                                            <div class="flex items-center gap-2 text-base-content/60 text-xs font-bold uppercase tracking-wider">
                                                <x-heroicon-o-tag class="size-4 shrink-0" aria-hidden="true" />
                                                <span class="flex-1 truncate">{{ $evt->tip_evento->label() }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <footer class="p-4 bg-base-200/60 border-t border-base-300 mt-auto">
                                        <button
                                            type="button"
                                            wire:click.stop="selectEvento({{ $evt->idt_evento }})"
                                            class="btn btn-primary w-full min-h-12 font-bold"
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
