<?php

use App\Models\Evento;
use Livewire\Volt\Component;

new class extends Component {
    public Evento $evento;

    public function mount(Evento $evento): void
    {
        $this->evento = $evento->loadCount([
            'fichas',
            'participantes',
            'trabalhadores',
            'voluntarios as voluntarios_count' => function ($query) {
                $query->whereNull('idt_trabalhador')
                    ->select(\Illuminate\Support\Facades\DB::raw('count(distinct(idt_pessoa))'));
            },
        ]);
    }
}; ?>

<div class="space-y-6 sm:space-y-8">
    <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Resumo</h2>

    {{-- Cards de contagem --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        @foreach ([
            [
                'label'     => 'Fichas',
                'count'     => $evento->fichas_count,
                'icon'      => 'document-text',
                'iconBg'    => 'bg-base-300/70 text-base-content/75',
                'valueText' => 'text-base-content',
            ],
            [
                'label'     => 'Participantes',
                'count'     => $evento->participantes_count,
                'icon'      => 'user-group',
                'iconBg'    => 'bg-info/15 text-info',
                'valueText' => 'text-info',
            ],
            [
                'label'     => 'Voluntários',
                'count'     => $evento->voluntarios_count,
                'icon'      => 'hand-raised',
                'iconBg'    => 'bg-warning/15 text-warning',
                'valueText' => 'text-warning',
            ],
            [
                'label'     => 'Trabalhadores',
                'count'     => $evento->trabalhadores_count,
                'icon'      => 'briefcase',
                'iconBg'    => 'bg-success/15 text-success',
                'valueText' => 'text-success',
            ],
        ] as $card)
            <article class="card bg-base-200/60 border border-base-300 shadow-xs">
                <div class="card-body p-4 sm:p-5 items-center text-center gap-2">
                    <span class="flex items-center justify-center size-10 rounded-xl {{ $card['iconBg'] }}">
                        <x-dynamic-component
                            :component="'heroicon-o-' . $card['icon']"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </span>
                    <p class="uppercase text-xs font-bold tracking-wider text-base-content/60">
                        {{ $card['label'] }}
                    </p>
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none {{ $card['valueText'] }}">
                        {{ $card['count'] }}
                    </p>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Prestação de Contas --}}
    @php
        $feita = $evento->txt_relatorio !== null;
    @endphp

    <section
        aria-labelledby="resumo-contas-heading"
        class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
    >
        {{-- Cabeçalho da seção --}}
        <header class="flex items-center justify-between gap-3 px-4 sm:px-5 py-4 bg-base-200/60 border-b border-base-300">
            <div class="flex items-center gap-2.5 min-w-0">
                <x-heroicon-o-banknotes class="size-5 text-primary shrink-0" aria-hidden="true" />
                <h3 id="resumo-contas-heading" class="text-sm sm:text-base font-bold text-base-content truncate">
                    Prestação de Contas
                </h3>
            </div>

            @if ($feita)
                <span class="badge badge-success badge-soft font-semibold gap-1 shrink-0">
                    <x-heroicon-s-check-circle class="size-3.5" aria-hidden="true" />
                    Realizada
                </span>
            @else
                <span class="badge badge-warning badge-soft font-semibold gap-1 shrink-0">
                    <x-heroicon-o-clock class="size-3.5" aria-hidden="true" />
                    Pendente
                </span>
            @endif
        </header>

        {{-- Corpo --}}
        <div class="p-4 sm:p-5">
            @if ($feita)
                @php
                    $saldo = ($evento->val_receita ?? 0) - ($evento->val_despesa ?? 0);
                @endphp

                <div class="stats stats-vertical sm:stats-horizontal w-full bg-base-200/50 border border-base-300 rounded-box">
                    {{-- Entradas --}}
                    <div class="stat">
                        <div class="stat-title uppercase text-xs font-bold tracking-wider text-base-content/60">
                            Total Entradas
                        </div>
                        <div class="stat-value text-xl sm:text-2xl font-extrabold tabular-nums text-success">
                            R$ {{ number_format($evento->val_receita ?? 0, 2, ',', '.') }}
                        </div>
                    </div>

                    {{-- Saídas --}}
                    <div class="stat">
                        <div class="stat-title uppercase text-xs font-bold tracking-wider text-base-content/60">
                            Total Saídas
                        </div>
                        <div class="stat-value text-xl sm:text-2xl font-extrabold tabular-nums text-error">
                            R$ {{ number_format($evento->val_despesa ?? 0, 2, ',', '.') }}
                        </div>
                    </div>

                    {{-- Saldo --}}
                    <div class="stat">
                        <div class="stat-title uppercase text-xs font-bold tracking-wider text-base-content/60">
                            Saldo
                        </div>
                        <div class="stat-value text-xl sm:text-2xl font-extrabold tabular-nums {{ $saldo >= 0 ? 'text-success' : 'text-error' }}">
                            R$ {{ number_format($saldo, 2, ',', '.') }}
                        </div>
                    </div>
                </div>

                @if (!empty($evento->txt_relatorio))
                    <div class="mt-4 pt-4 border-t border-base-300">
                        <p class="text-xs font-bold uppercase tracking-wider text-base-content/60 mb-1.5">
                            Relatório
                        </p>
                        <p class="text-sm text-base-content/85 whitespace-pre-line leading-relaxed">
                            {{ $evento->txt_relatorio }}
                        </p>
                    </div>
                @endif
            @else
                <div class="flex flex-col items-center justify-center py-6 px-3 text-center gap-2">
                    <div class="inline-flex items-center justify-center size-12 rounded-2xl bg-warning/15 text-warning mb-1">
                        <x-heroicon-o-exclamation-circle class="size-7" aria-hidden="true" />
                    </div>
                    <p class="text-sm font-medium text-base-content/75">
                        Prestação de contas ainda não registrada para este evento.
                    </p>
                    <p class="text-xs sm:text-sm text-base-content/60">
                        Acesse a aba <strong>Prestação de Contas</strong> para preenchê-la.
                    </p>
                </div>
            @endif
        </div>
    </section>

    {{-- Ações do Evento --}}
    <section aria-labelledby="resumo-acoes-heading" class="pt-1">
        <h3 id="resumo-acoes-heading" class="text-xs font-bold uppercase tracking-wider text-base-content/60 mb-3">
            Ações
        </h3>

        <div class="flex flex-col sm:flex-row flex-wrap gap-3">
            <a
                href="{{ route('eventos.edit', $evento) }}"
                wire:navigate
                class="btn btn-outline border-base-300 min-h-12 w-full sm:w-auto gap-2 font-semibold"
            >
                <x-heroicon-o-pencil-square class="size-5 shrink-0" aria-hidden="true" />
                <span>Editar Evento</span>
            </a>

            <form
                method="POST"
                action="{{ route('eventos.destroy', $evento) }}"
                onsubmit="return confirm('Tem certeza que deseja excluir este evento? Esta ação não pode ser desfeita.')"
                class="w-full sm:w-auto"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="btn btn-error min-h-12 w-full sm:w-auto gap-2 font-bold"
                >
                    <x-heroicon-o-trash class="size-5 shrink-0" aria-hidden="true" />
                    <span>Excluir Evento</span>
                </button>
            </form>
        </div>
    </section>
</div>
