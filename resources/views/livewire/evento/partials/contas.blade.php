<?php

use App\Models\Evento;
use Livewire\Volt\Component;

new class extends Component {
    public Evento $evento;

    public string|float|null $valReceita  = null;
    public string|float|null $valDespesa  = null;
    public ?string $txtRelatorio = null;

    public function mount(Evento $evento): void
    {
        $this->evento       = $evento;
        $this->valReceita   = $evento->val_receita;
        $this->valDespesa   = $evento->val_despesa;
        $this->txtRelatorio = $evento->txt_relatorio;
    }

    public function saveFinanceiro(): void
    {
        $this->validate([
            'valReceita'   => 'nullable|numeric|min:0',
            'valDespesa'   => 'nullable|numeric|min:0',
            'txtRelatorio' => 'nullable|string|max:3000',
        ]);

        $this->evento->update([
            'val_receita'   => $this->valReceita,
            'val_despesa'   => $this->valDespesa,
            'txt_relatorio' => $this->txtRelatorio,
        ]);

        $this->dispatch('notify', message: 'Prestação de contas salva com sucesso!', type: 'sucesso');
    }
}; ?>

<form wire:submit="saveFinanceiro" class="space-y-6">
    <div>
        <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Financeiro e Prestação de Contas</h2>
        <p class="text-sm text-base-content/70 mt-0.5">Registre receita total, despesa total e observações relevantes para outras equipes no futuro.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-ui.input
            wire:model="valReceita"
            type="number"
            step="0.01"
            min="0"
            label="Receita (R$)"
            placeholder="0,00"
        />
        <x-ui.input
            wire:model="valDespesa"
            type="number"
            step="0.01"
            min="0"
            label="Despesa (R$)"
            placeholder="0,00"
        />
    </div>

    {{-- Saldo calculado em tempo real --}}
    @php
        $receita = (float) ($valReceita ?? 0);
        $despesa = (float) ($valDespesa ?? 0);
        $saldo   = $receita - $despesa;
    @endphp
    <div
        aria-live="polite"
        class="flex items-center gap-3.5 px-4 py-3.5 rounded-box border {{ $saldo >= 0 ? 'bg-success/10 border-success/30' : 'bg-error/10 border-error/30' }}"
    >
        <div class="flex items-center justify-center size-10 rounded-xl shrink-0 {{ $saldo >= 0 ? 'bg-success/15 text-success' : 'bg-error/15 text-error' }}">
            <x-heroicon-o-calculator class="size-5" aria-hidden="true" />
        </div>
        <div>
            <p class="font-bold uppercase text-xs text-base-content/60 tracking-wide">Saldo Previsto</p>
            <p class="text-lg font-extrabold tabular-nums {{ $saldo >= 0 ? 'text-success' : 'text-error' }}">
                R$ {{ number_format($saldo, 2, ',', '.') }}
            </p>
        </div>
    </div>

    <x-ui.textarea
        wire:model="txtRelatorio"
        label="Relatório sobre o evento"
        rows="5"
        placeholder="X pessoas participaram&#10;x kg de carne comprados - x kg de carne sobraram&#10;x livros em consignação - tema XXX não agradou"
    />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        <button type="submit" class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2">
            <x-heroicon-o-check class="size-5" aria-hidden="true" />
            <span>Salvar Prestação</span>
        </button>

        @if($evento->txt_relatorio)
            <span class="badge badge-success badge-soft gap-1.5 py-3 px-3 font-semibold self-start sm:self-auto">
                <x-heroicon-o-check-circle class="size-4" aria-hidden="true" />
                Já registrada
            </span>
        @else
            <span class="badge badge-warning badge-soft gap-1.5 py-3 px-3 font-semibold self-start sm:self-auto">
                <x-heroicon-o-clock class="size-4" aria-hidden="true" />
                Pendente
            </span>
        @endif
    </div>
</form>
