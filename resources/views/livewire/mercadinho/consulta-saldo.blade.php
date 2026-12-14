<?php

use App\Models\Pessoa;
use App\Models\Conta;
use App\Models\Evento;
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;

new class extends Component {
    public string $idt_evento = '';

    public ?array $resultado = null;
    public ?string $erro = null;

    protected $rules = [
        'idt_evento' => 'required|exists:evento,idt_evento',
    ];

    #[Computed]
    public function eventosAtivos()
    {
        return Evento::where('dat_termino', '>=', today())
            ->orderBy('dat_inicio', 'desc')
            ->get();
    }

    public function consultar(): void
    {
        $this->validate();
        $this->resultado = null;
        $this->erro = null;

        $user = auth()->user();
        if (!$user) {
            $this->erro = 'Usuário não autenticado.';
            return;
        }

        $pessoaLogada = $user->pessoa;
        if (!$pessoaLogada) {
            $this->erro = 'Nenhuma pessoa associada ao seu usuário.';
            return;
        }

        // Limpa formatação do CPF para buscar no banco
        $cpfLimpo = preg_replace('/\D/', '', $pessoaLogada->num_cpf_pessoa ?? '');

        if (empty($cpfLimpo)) {
            $this->erro = 'CPF não cadastrado para o seu usuário.';
            return;
        }

        // Busca a pessoa pelo CPF da pessoa logada
        $pessoa = Pessoa::where('num_cpf_pessoa', $cpfLimpo)
            ->first();

        if (!$pessoa) {
            $this->erro = 'Nenhuma pessoa encontrada com o CPF do usuário logado.';
            return;
        }

        // Busca a conta vinculada a essa pessoa para o evento selecionado
        $conta = Conta::with(['evento', 'transacoes' => fn($q) => $q->orderBy('dat_transacao', 'desc')])
            ->where('idt_pessoa', $pessoa->idt_pessoa)
            ->where('idt_evento', $this->idt_evento)
            ->first();

        if (!$conta) {
            $this->erro = 'Nenhuma conta do Mercadinho foi encontrada para esta pessoa no evento selecionado.';
            return;
        }

        $this->resultado = [
            'pessoa' => $pessoa,
            'conta' => $conta,
            'transacoes' => $conta->transacoes,
        ];
    }

    public function limpar(): void
    {
        $this->idt_evento = '';
        $this->resultado = null;
        $this->erro = null;
    }
}; ?>

<div class="space-y-5" aria-live="polite">
    @if (!$resultado)
        {{-- Formulário de Consulta --}}
        <form wire:submit.prevent="consultar" class="space-y-4">
            <fieldset class="fieldset w-full p-0">
                <label for="consulta-saldo-evento" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                    Evento <span class="text-error" aria-hidden="true">*</span>
                </label>
                <select
                    id="consulta-saldo-evento"
                    wire:model="idt_evento"
                    required
                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary @error('idt_evento') select-error @enderror"
                >
                    <option value="">Selecione o evento...</option>
                    @forelse ($this->eventosAtivos as $ev)
                        <option value="{{ $ev->idt_evento }}">{{ $ev->des_evento }}</option>
                    @empty
                        <option value="" disabled>Nenhum evento ativo no momento</option>
                    @endforelse
                </select>
                @error('idt_evento')
                    <p role="alert" class="text-xs font-medium text-error mt-1">{{ $message }}</p>
                @enderror
            </fieldset>

            @if ($erro)
                <div role="alert" class="alert alert-error alert-soft text-sm font-medium">
                    <x-heroicon-o-exclamation-circle class="size-5 shrink-0" aria-hidden="true" />
                    <span>{{ $erro }}</span>
                </div>
            @endif

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="btn btn-primary w-full min-h-12 font-bold gap-2"
            >
                <span wire:loading.remove wire:target="consultar" class="inline-flex items-center gap-2">
                    <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                    Consultar Consumo
                </span>
                <span wire:loading wire:target="consultar" class="inline-flex items-center gap-2">
                    <span class="loading loading-spinner loading-sm"></span>
                    Consultando...
                </span>
            </button>
        </form>
    @else
        {{-- Resultado da Consulta --}}
        <div class="space-y-4">
            <div class="flex justify-end">
                <button
                    type="button"
                    wire:click="limpar"
                    class="btn btn-ghost btn-sm min-h-11 text-primary font-bold gap-1.5"
                >
                    <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                    Nova Consulta
                </button>
            </div>

            {{-- Resumo da Conta (DaisyUI Stat) --}}
            <div class="stats w-full bg-base-200 border border-base-300">
                <div class="stat place-items-center py-4 px-4">
                    <div class="stat-title text-xs font-bold uppercase tracking-wider text-base-content/60">
                        {{ $resultado['conta']->evento->des_evento }}
                    </div>
                    <div class="text-sm font-bold text-base-content mt-0.5">
                        {{ $resultado['pessoa']->nom_pessoa }}
                    </div>
                    <div class="stat-value text-3xl font-black tabular-nums mt-1 {{ $resultado['conta']->val_saldo < 0 ? 'text-error' : ($resultado['conta']->val_saldo > 0 ? 'text-success' : 'text-base-content/70') }}">
                        R$ {{ number_format($resultado['conta']->val_saldo, 2, ',', '.') }}
                    </div>
                    <div class="stat-desc text-xs text-base-content/60 mt-1">
                        Saldo atualizado em tempo real
                    </div>
                </div>
            </div>

            {{-- Extrato (Lista mobile-friendly em vez de tabela larga) --}}
            <div class="space-y-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-base-content/60">
                    Histórico de Consumo
                </h3>

                @if ($resultado['transacoes']->isEmpty())
                    <div class="p-6 text-center rounded-2xl bg-base-200/70 border border-base-300 text-sm text-base-content/60">
                        Nenhuma compra registrada.
                    </div>
                @else
                    <ul class="list bg-base-100 rounded-2xl border border-base-300 max-h-64 overflow-y-auto" role="list">
                        @foreach ($resultado['transacoes'] as $trans)
                            @php
                                $isDebito = $trans->tip_transacao === 'C';
                            @endphp
                            <li class="list-row items-center py-3 px-4">
                                <div class="size-9 rounded-xl flex items-center justify-center shrink-0 {{ $isDebito ? 'bg-base-200 text-base-content/70' : 'bg-success/15 text-success' }}">
                                    @if ($isDebito)
                                        <x-heroicon-o-shopping-bag class="size-4" aria-hidden="true" />
                                    @else
                                        <x-heroicon-o-arrow-down-left class="size-4" aria-hidden="true" />
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-base-content truncate">
                                        {{ $trans->nom_item ?? $trans->des_transacao }}
                                        @if ($trans->qtd_item)
                                            <span class="text-xs font-normal text-base-content/60">(x{{ $trans->qtd_item }})</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-base-content/55 tabular-nums">
                                        {{ $trans->dat_transacao->format('d/m H:i') }}
                                    </p>
                                </div>

                                <span class="text-sm font-extrabold tabular-nums shrink-0 {{ $isDebito ? 'text-base-content' : 'text-success' }}">
                                    {{ $isDebito ? '-' : '+' }} R$ {{ number_format($trans->val_transacao, 2, ',', '.') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif
</div>
