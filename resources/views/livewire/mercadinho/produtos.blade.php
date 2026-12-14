<?php

use App\Models\Produto;
use App\Models\Evento;
use App\Models\Transacao;
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

new class extends Component {
    public ?Evento $evento = null;

    public string $nom_produto = '';
    public string $des_produto = '';
    public string $val_preco = '';
    public string $qtd_produto = '0';
    public bool $ind_favorito = false;
    public bool $ind_consignado = false;
    public string $nom_loja = '';
    public string $cod_produto_loja = '';

    public ?Produto $editingProduct = null;
    public bool $showModal = false;
    public bool $showImportModal = false;
    public ?int $eventoOrigemId = null;

    public string $search = '';
    public string $tipoFilter = '';
    public string $lojaFilter = '';

    protected $rules = [
        'nom_produto' => 'required|string|max:100',
        'des_produto' => 'nullable|string|max:255',
        'val_preco' => 'required|numeric|min:0',
        'qtd_produto' => 'required|integer|min:0',
        'ind_favorito' => 'boolean',
        'ind_consignado' => 'boolean',
        'nom_loja' => 'nullable|string|max:100',
        'cod_produto_loja' => 'nullable|string|max:50',
    ];

    #[Computed]
    public function produtos()
    {
        if (!$this->evento) return collect();

        return Produto::query()
            ->where('idt_evento', $this->evento->idt_evento)
            ->when($this->search, function($query) {
                $query->where(function($q) {
                    $q->where('nom_produto', 'like', '%' . $this->search . '%')
                      ->orWhere('des_produto', 'like', '%' . $this->search . '%')
                      ->orWhere('nom_loja', 'like', '%' . $this->search . '%')
                      ->orWhere('cod_produto_loja', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->lojaFilter, function($query) {
                $query->where('nom_loja', $this->lojaFilter);
            })
            ->when($this->tipoFilter === 'consignado', function($query) {
                $query->where('ind_consignado', true);
            })
            ->when($this->tipoFilter === 'proprio', function($query) {
                $query->where('ind_consignado', false);
            })
            ->orderBy('ind_favorito', 'desc')
            ->orderBy('nom_produto', 'asc')
            ->get();
    }

    #[Computed]
    public function lojasDisponiveis()
    {
        if (!$this->evento) return collect();

        return Produto::where('idt_evento', $this->evento->idt_evento)
            ->whereNotNull('nom_loja')
            ->where('nom_loja', '!=', '')
            ->distinct()
            ->orderBy('nom_loja', 'asc')
            ->pluck('nom_loja');
    }

    #[Computed]
    public function eventosAnteriores()
    {
        if (!$this->evento) return collect();

        return Evento::where('idt_movimento', $this->evento->idt_movimento)
            ->where('idt_evento', '!=', $this->evento->idt_evento)
            ->orderBy('dat_inicio', 'desc')
            ->get();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingProduct = null;
        $this->nom_produto = '';
        $this->des_produto = '';
        $this->val_preco = '';
        $this->qtd_produto = '0';
        $this->ind_favorito = false;
        $this->ind_consignado = false;
        $this->nom_loja = '';
        $this->cod_produto_loja = '';
        $this->showModal = true;
    }

    public function edit(Produto $produto): void
    {
        $this->resetValidation();
        $this->editingProduct = $produto;
        $this->nom_produto = $produto->nom_produto;
        $this->des_produto = $produto->des_produto ?? '';
        $this->val_preco = (string) $produto->val_preco;
        $this->qtd_produto = (string) $produto->qtd_produto;
        $this->ind_favorito = (bool) $produto->ind_favorito;
        $this->ind_consignado = (bool) $produto->ind_consignado;
        $this->nom_loja = $produto->nom_loja ?? '';
        $this->cod_produto_loja = $produto->cod_produto_loja ?? '';
        $this->showModal = true;
    }

    public function salvar(): void
    {
        $validated = $this->validate();

        if ($this->editingProduct) {
            $this->editingProduct->update(array_merge($validated, [
                'usu_alteracao' => Auth::id(),
            ]));
            $this->dispatch('toast', message: __('messages.alerts.success.product_updated'), variant: 'success');
        } else {
            Produto::create(array_merge($validated, [
                'idt_evento' => $this->evento?->idt_evento,
                'usu_inclusao' => Auth::id(),
            ]));
            $this->dispatch('toast', message: __('messages.alerts.success.product_created'), variant: 'success');
        }

        $this->showModal = false;
    }

    public function importarMaisVendidos(): void
    {
        $this->validate([
            'eventoOrigemId' => 'required|exists:evento,idt_evento'
        ]);

        $produtosMaisVendidos = Transacao::whereHas('conta', function($q) {
                $q->where('idt_evento', $this->eventoOrigemId);
            })
            ->where('tip_transacao', 'C')
            ->select('idt_produto', 'nom_item', DB::raw('SUM(qtd_item) as total_qtd'))
            ->groupBy('idt_produto', 'nom_item')
            ->orderBy('total_qtd', 'desc')
            ->limit(15)
            ->get();

        if ($produtosMaisVendidos->isEmpty()) {
            $this->dispatch('toast', message: 'Nenhuma venda encontrada no evento selecionado.', variant: 'warning');
            return;
        }

        DB::transaction(function() use ($produtosMaisVendidos) {
            foreach ($produtosMaisVendidos as $venda) {
                // Verificar se já existe um produto com o mesmo nome neste evento
                $existe = Produto::where('idt_evento', $this->evento->idt_evento)
                    ->where('nom_produto', $venda->nom_item)
                    ->exists();

                if (!$existe) {
                    $produtoOrigem = $venda->idt_produto ? Produto::find($venda->idt_produto) : null;

                    Produto::create([
                        'idt_evento' => $this->evento->idt_evento,
                        'nom_produto' => $venda->nom_item,
                        'des_produto' => $produtoOrigem ? $produtoOrigem->des_produto : null,
                        'val_preco' => $produtoOrigem ? $produtoOrigem->val_preco : 0,
                        'qtd_produto' => 0,
                        'ind_favorito' => false,
                        'ind_consignado' => $produtoOrigem ? (bool) $produtoOrigem->ind_consignado : false,
                        'nom_loja' => $produtoOrigem ? $produtoOrigem->nom_loja : null,
                        'usu_inclusao' => Auth::id(),
                    ]);
                }
            }
        });

        $this->showImportModal = false;
        $this->dispatch('toast', message: 'Produtos importados com sucesso! Verifique e ajuste os estoques.', variant: 'success');
    }

    public function excluir(Produto $produto): void
    {
        $produto->update([
            'usu_alteracao' => Auth::id(),
        ]);
        $produto->delete();
        $this->dispatch('toast', message: __('messages.alerts.success.product_deleted'), variant: 'success');
    }
}; ?>

<section aria-labelledby="heading-catalogo-produtos" class="space-y-5">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h2 id="heading-catalogo-produtos" class="text-lg font-extrabold text-base-content">
                Catálogo de Produtos
            </h2>
            <p class="text-sm text-base-content/70 mt-0.5">
                Gerencie os produtos disponíveis para venda, itens consignados e estoques.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2.5 w-full md:w-auto">
            <button
                type="button"
                wire:click="$set('showImportModal', true)"
                class="btn btn-outline border-base-300 bg-base-100 min-h-12 w-full sm:w-auto gap-2 font-semibold"
            >
                <x-heroicon-o-arrow-down-tray class="size-5" aria-hidden="true" />
                <span>Importar Mais Vendidos</span>
            </button>
            <button
                type="button"
                wire:click="openCreateModal"
                class="btn btn-primary min-h-12 w-full sm:w-auto gap-2 font-bold"
            >
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                <span>Cadastrar Produto</span>
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div role="status" class="alert alert-success alert-soft text-sm font-medium">
            <x-heroicon-o-check-circle class="size-5 shrink-0" aria-hidden="true" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Barra de Filtros --}}
    <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
        <label class="input w-full sm:w-72 min-h-12 bg-base-100 border-base-300 focus-within:border-primary">
            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar produto ou loja..."
                aria-label="Buscar produto ou loja"
                class="grow text-base sm:text-sm"
            />
        </label>

        <select
            wire:model.live="tipoFilter"
            aria-label="Filtrar por tipo de produto"
            class="select w-full sm:w-44 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary"
        >
            <option value="">Todos os Tipos</option>
            <option value="proprio">Próprios</option>
            <option value="consignado">Consignados</option>
        </select>

        @if($this->lojasDisponiveis->isNotEmpty())
            <select
                wire:model.live="lojaFilter"
                aria-label="Filtrar por loja"
                class="select w-full sm:w-56 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary"
            >
                <option value="">Todas as Lojas</option>
                @foreach($this->lojasDisponiveis as $loja)
                    <option value="{{ $loja }}">{{ $loja }}</option>
                @endforeach
            </select>
        @endif
    </div>

    {{-- Tabela de Produtos (Desktop) --}}
    <div class="hidden md:block card bg-base-100 border border-base-300 shadow-xs overflow-x-auto">
        @if($this->produtos->isEmpty())
            <div class="p-8 text-center text-sm text-base-content/60 italic">
                Nenhum produto cadastrado no catálogo.
            </div>
        @else
            <table class="table w-full">
                <thead>
                    <tr class="text-xs uppercase tracking-wider text-base-content/60">
                        <th>Nome</th>
                        <th>Descrição</th>
                        <th>Origem / Loja</th>
                        <th>Preço Unitário</th>
                        <th class="text-center">Estoque</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($this->produtos as $prod)
                        <tr wire:key="prod-desk-{{ $prod->idt_produto }}" class="hover:bg-base-200/50">
                            <td class="font-semibold text-base-content">
                                <div class="flex items-center gap-1.5">
                                    @if($prod->ind_favorito)
                                        <x-heroicon-s-star class="size-4 text-warning shrink-0" aria-hidden="true" />
                                        <span class="sr-only">Favorito</span>
                                    @endif
                                    <span>{{ $prod->nom_produto }}</span>
                                </div>
                            </td>
                            <td class="text-base-content/70 max-w-xs truncate">
                                {{ $prod->des_produto ?? '-' }}
                            </td>
                            <td>
                                @if($prod->ind_consignado)
                                    <div class="flex flex-col gap-0.5">
                                        <span class="badge badge-warning badge-soft badge-sm font-bold w-fit">Consignado</span>
                                        @if($prod->nom_loja)
                                            <span class="text-xs text-base-content/70 font-medium">{{ $prod->nom_loja }}</span>
                                        @endif
                                        @if($prod->cod_produto_loja)
                                            <span class="text-xs text-base-content/55 font-mono">Cód: {{ $prod->cod_produto_loja }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="badge badge-ghost badge-sm font-semibold w-fit">Próprio</span>
                                @endif
                            </td>
                            <td class="font-semibold tabular-nums text-base-content whitespace-nowrap">
                                R$ {{ number_format($prod->val_preco, 2, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <span class="badge badge-sm badge-soft font-bold tabular-nums {{ $prod->qtd_produto > 0 ? 'badge-info' : 'badge-error' }}">
                                    {{ $prod->qtd_produto }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        wire:click="edit({{ $prod->idt_produto }})"
                                        class="btn btn-ghost btn-sm btn-circle min-h-10 min-w-10"
                                        aria-label="Editar {{ $prod->nom_produto }}"
                                    >
                                        <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        wire:confirm="Deseja realmente remover este produto do catálogo?"
                                        wire:click="excluir({{ $prod->idt_produto }})"
                                        class="btn btn-ghost btn-sm btn-circle min-h-10 min-w-10 text-error"
                                        aria-label="Excluir {{ $prod->nom_produto }}"
                                    >
                                        <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Lista de Produtos (Mobile - Cards) --}}
    <div class="flex flex-col gap-3 md:hidden">
        @if($this->produtos->isEmpty())
            <div class="card bg-base-100 border border-base-300 p-8 text-center text-sm text-base-content/60 italic">
                Nenhum produto cadastrado no catálogo.
            </div>
        @else
            @foreach($this->produtos as $prod)
                <article
                    wire:key="prod-mob-{{ $prod->idt_produto }}"
                    class="card bg-base-100 border border-base-300 shadow-xs p-4 space-y-3"
                >
                    <div class="flex justify-between items-start gap-2">
                        <div class="font-bold text-base-content text-base flex items-center gap-1.5 min-w-0 pt-1">
                            @if($prod->ind_favorito)
                                <x-heroicon-s-star class="size-4 text-warning shrink-0" aria-hidden="true" />
                                <span class="sr-only">Favorito</span>
                            @endif
                            <span class="truncate">{{ $prod->nom_produto }}</span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0 -mt-1 -mr-1">
                            <button
                                type="button"
                                wire:click="edit({{ $prod->idt_produto }})"
                                class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12"
                                aria-label="Editar {{ $prod->nom_produto }}"
                            >
                                <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                wire:confirm="Deseja realmente remover este produto do catálogo?"
                                wire:click="excluir({{ $prod->idt_produto }})"
                                class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 text-error"
                                aria-label="Excluir {{ $prod->nom_produto }}"
                            >
                                <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    <p class="text-base-content/70 text-sm">
                        {{ $prod->des_produto ?? '-' }}
                    </p>

                    @if($prod->ind_consignado)
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="badge badge-warning badge-soft badge-sm font-bold">Consignado</span>
                            @if($prod->nom_loja)
                                <span class="text-base-content/75 font-medium">Loja: {{ $prod->nom_loja }}</span>
                            @endif
                            @if($prod->cod_produto_loja)
                                <span class="text-base-content/60 font-mono">(Cód: {{ $prod->cod_produto_loja }})</span>
                            @endif
                        </div>
                    @else
                        <div>
                            <span class="badge badge-ghost badge-sm font-semibold">Próprio</span>
                        </div>
                    @endif

                    <div class="flex justify-between items-center pt-3 border-t border-base-300">
                        <div class="font-bold text-sm tabular-nums text-base-content">
                            R$ {{ number_format($prod->val_preco, 2, ',', '.') }}
                        </div>
                        <span class="badge badge-sm badge-soft font-bold tabular-nums {{ $prod->qtd_produto > 0 ? 'badge-info' : 'badge-error' }}">
                            Estoque: {{ $prod->qtd_produto }}
                        </span>
                    </div>
                </article>
            @endforeach
        @endif
    </div>

    {{-- ══════════════════════════════════════════════════════════════════
         MODAL CADASTRO / EDIÇÃO DE PRODUTO
         ══════════════════════════════════════════════════════════════════ --}}
    @if($showModal)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-produto-title"
            x-data
            @keydown.escape.window="$wire.set('showModal', false)"
        >
            <div class="modal-box w-full sm:max-w-lg bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto space-y-5">
                <div class="sm:hidden flex justify-center -mt-2 mb-1">
                    <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                </div>

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modal-produto-title" class="text-lg font-extrabold text-base-content">
                            {{ $editingProduct ? 'Editar Produto' : 'Cadastrar Novo Produto' }}
                        </h3>
                        <p class="text-sm text-base-content/65 mt-0.5">
                            Insira as informações do item do Mercadinho.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showModal', false)"
                        class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2 shrink-0"
                        aria-label="Fechar formulário de produto"
                    >
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                    </button>
                </div>

                <form wire:submit.prevent="salvar" class="space-y-4">
                    <x-ui.input
                        wire:model="nom_produto"
                        label="Nome do Produto"
                        placeholder="Ex: Pão de Queijo"
                        required
                    />

                    <x-ui.input
                        wire:model="des_produto"
                        label="Descrição (Opcional)"
                        placeholder="Ex: Assado na hora"
                    />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input
                            wire:model="val_preco"
                            label="Preço de Venda (R$)"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                        />
                        <x-ui.input
                            wire:model="qtd_produto"
                            label="Quantidade em Estoque"
                            type="number"
                            min="0"
                            required
                        />
                    </div>

                    <label class="flex items-center justify-between gap-3 p-3 min-h-12 rounded-xl border border-base-300 bg-base-200/40 cursor-pointer">
                        <span class="text-sm font-semibold text-base-content">Favorito (Exibir no topo)</span>
                        <input
                            type="checkbox"
                            wire:model="ind_favorito"
                            class="toggle toggle-primary"
                        />
                    </label>

                    <div class="p-4 bg-base-200/60 rounded-xl border border-base-300 space-y-3">
                        <label class="flex items-start justify-between gap-3 cursor-pointer">
                            <div>
                                <span class="block text-sm font-semibold text-base-content">Item Consignado</span>
                                <span class="block text-xs text-base-content/65 mt-0.5">
                                    Marque se este produto foi fornecido por consignação.
                                </span>
                            </div>
                            <input
                                type="checkbox"
                                wire:model.live="ind_consignado"
                                class="toggle toggle-primary shrink-0 mt-0.5"
                            />
                        </label>

                        <div x-show="$wire.ind_consignado" x-collapse x-cloak class="space-y-3 pt-1">
                            <x-ui.input
                                wire:model="nom_loja"
                                label="Nome da Loja / Fornecedor"
                                placeholder="Ex: Loja Paroquial São José"
                            />
                            <x-ui.input
                                wire:model="cod_produto_loja"
                                label="Código do Produto na Loja (Opcional)"
                                placeholder="Ex: COD-10293 ou 789123456789"
                            />
                        </div>
                    </div>

                    <div class="divider my-0"></div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="$set('showModal', false)"
                            class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                        >
                            Salvar
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-backdrop" wire:click="$set('showModal', false)"></div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════
         MODAL IMPORTAÇÃO DE MAIS VENDIDOS
         ══════════════════════════════════════════════════════════════════ --}}
    @if($showImportModal)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-importar-title"
            x-data
            @keydown.escape.window="$wire.set('showImportModal', false)"
        >
            <div class="modal-box w-full sm:max-w-lg bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl p-5 sm:p-6 space-y-5">
                <div class="sm:hidden flex justify-center -mt-2 mb-1">
                    <span class="w-10 h-1 rounded-full bg-base-300" aria-hidden="true"></span>
                </div>

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modal-importar-title" class="text-lg font-extrabold text-base-content">
                            Importar Mais Vendidos
                        </h3>
                        <p class="text-sm text-base-content/65 mt-0.5">
                            Copie os produtos mais vendidos de eventos anteriores para o catálogo deste evento. Os produtos entrarão com estoque zero.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showImportModal', false)"
                        class="btn btn-ghost btn-circle btn-sm min-h-12 min-w-12 -mt-1 -mr-2 shrink-0"
                        aria-label="Fechar importação de produtos"
                    >
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                    </button>
                </div>

                <form wire:submit.prevent="importarMaisVendidos" class="space-y-4">
                    <x-ui.select
                        wire:model="eventoOrigemId"
                        label="Selecionar Evento"
                        placeholder="Escolha um evento..."
                        required
                    >
                        @foreach($this->eventosAnteriores as $ev)
                            <option value="{{ $ev->idt_evento }}">
                                {{ $ev->des_evento }} ({{ $ev->getDataInicioFormatada() }})
                            </option>
                        @endforeach
                    </x-ui.select>

                    <div class="divider my-0"></div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                        <button
                            type="button"
                            wire:click="$set('showImportModal', false)"
                            class="btn btn-ghost min-h-12 w-full sm:w-auto font-semibold"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                        >
                            Importar
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-backdrop" wire:click="$set('showImportModal', false)"></div>
        </div>
    @endif
</section>
