<?php

use App\Models\Evento;
use App\Enums\TipoEvento;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.mobile')] class extends Component {
    public Evento $evento;
    public string $activeTab = 'resumo';

    public function mount(Evento $evento): void
    {
        \Illuminate\Support\Facades\Gate::authorize('acessar-gerenciamento-evento', $evento);

        $this->evento = $evento->load(['movimento'])->loadCount([
            'fichas',
            'participantes',
            'trabalhadores',
            'voluntarios as voluntarios_count' => fn($q) => $q->whereNull('idt_trabalhador')->distinct('idt_pessoa'),
        ]);

        $abas = array_keys($this->tabs());
        if (!in_array($this->activeTab, $abas) && !empty($abas)) {
            $this->activeTab = $abas[0];
        }
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, $this->tabs)) {
            $this->activeTab = $tab;
        }
    }

    #[Computed]
    public function tabs(): array
    {
        $isEncontro = ($this->evento->tip_evento?->value ?? $this->evento->tip_evento) === 'E';
        $evento     = $this->evento;

        $todasAbas = [
            'resumo'        => ['icon' => 'chart-bar',      'label' => 'Resumo'],
            'fichas'        => ['icon' => 'document-text',  'label' => 'Fichas',              'encontro_only' => true],
            'participantes' => ['icon' => 'user-group',     'label' => 'Participantes'],
            'restricoes'    => ['icon' => 'shield-check',   'label' => 'Restrições'],
            'voluntarios'   => ['icon' => 'hand-raised',    'label' => 'Voluntários',         'encontro_only' => true],
            'trabalhadores' => ['icon' => 'briefcase',      'label' => 'Trabalhadores',       'encontro_only' => true],
            'crachas'       => ['icon' => 'identification', 'label' => 'Crachás',             'encontro_only' => true],
            'presenca'      => ['icon' => 'finger-print',   'label' => 'Presença'],
            'quadrante'     => ['icon' => 'table-cells',    'label' => 'Quadrante',           'encontro_only' => true],
            'contas'        => ['icon' => 'banknotes',      'label' => 'Prestação de Contas'],
        ];

        return array_filter($todasAbas, function ($aba, $tab) use ($isEncontro, $evento) {
            $tipoPermitido = !($aba['encontro_only'] ?? false) || $isEncontro;
            $temPermissao  = \Illuminate\Support\Facades\Gate::allows("evento-tab-{$tab}", $evento);

            return $tipoPermitido && $temPermissao;
        }, ARRAY_FILTER_USE_BOTH);
    }
}; ?>

<div class="w-full max-w-7xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 min-w-0">
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    @php
        $tabs = $this->tabs;
        $movimentoBadgeClass = match ($evento->movimento?->cor_badge) {
            'blue'   => 'badge-info',
            'green'  => 'badge-success',
            'purple' => 'badge-primary',
            default  => 'badge-neutral',
        };
    @endphp

    {{-- Cabeçalho do Evento --}}
    <header class="card bg-base-100 border border-base-300 shadow-xs">
        <div class="card-body p-4 sm:p-6 gap-4">
            <div class="flex items-center justify-between gap-2">
                <a
                    href="{{ route('eventos.index') }}"
                    wire:navigate
                    class="btn btn-ghost btn-sm min-h-12 -ml-2 gap-2 text-base-content/70 hover:text-base-content font-semibold"
                >
                    <x-heroicon-o-arrow-left class="size-5 shrink-0" aria-hidden="true" />
                    <span>Voltar para Eventos</span>
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-base-content break-words">
                    {{ $evento->des_evento }}
                </h1>

                @if ($evento->movimento)
                    <span class="badge {{ $movimentoBadgeClass }} badge-soft uppercase font-bold tracking-wider">
                        {{ $evento->movimento->des_sigla }}
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-base-content/70">
                {{-- Tipo de Evento via Enum --}}
                <div class="inline-flex items-center gap-2">
                    <x-heroicon-o-tag class="size-4 text-primary shrink-0" aria-hidden="true" />
                    <span class="font-medium">{{ $evento->tip_evento?->label() ?? 'Evento' }}</span>
                </div>

                {{-- Datas do Evento --}}
                <div class="inline-flex items-center gap-2">
                    <x-heroicon-o-calendar class="size-4 text-primary shrink-0" aria-hidden="true" />
                    <span class="font-medium tabular-nums">
                        @if ($evento->dat_inicio->format('Y-m-d') === $evento->dat_termino->format('Y-m-d'))
                            {{ $evento->dat_inicio->format('d/m/Y') }}
                        @else
                            {{ $evento->dat_inicio->format('d/m') }} a {{ $evento->dat_termino->format('d/m/Y') }}
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </header>

    {{-- Navegação Horizontal de Abas (Mobile First com Scroll Suave) --}}
    @if (!empty($tabs))
        <nav aria-label="Abas de gerenciamento do evento" class="w-full overflow-x-auto no-scrollbar">
            <div
                role="tablist"
                class="tabs tabs-box bg-base-100 border border-base-300 p-1.5 inline-flex flex-nowrap min-w-full sm:min-w-0 gap-1 shadow-xs"
            >
                @foreach ($tabs as $tab => $meta)
                    @php
                        $isActiveTab = $activeTab === $tab;
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        wire:click="setTab('{{ $tab }}')"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        aria-label="Aba {{ $meta['label'] }}"
                        class="tab min-h-12 px-4 gap-2 whitespace-nowrap shrink-0 rounded-xl text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $isActiveTab ? 'tab-active bg-primary text-primary-content font-bold shadow-xs' : 'font-semibold text-base-content/70 hover:text-base-content hover:bg-base-200/70' }}"
                    >
                        <x-dynamic-component
                            :component="'heroicon-o-' . $meta['icon']"
                            class="size-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ $meta['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </nav>
    @endif

    {{-- Área de Conteúdo da Aba Ativa --}}
    <section
        aria-live="polite"
        class="card bg-base-100 border border-base-300 shadow-xs relative overflow-hidden"
    >
        {{-- Loading Overlay --}}
        <div
            wire:loading.flex
            wire:target="setTab"
            role="status"
            aria-label="Carregando seção"
            class="absolute inset-0 z-10 items-center justify-center bg-base-100/80 backdrop-blur-xs"
        >
            <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-base-100 border border-base-300 shadow-sm text-base-content/80">
                <span class="loading loading-spinner loading-md text-primary" aria-hidden="true"></span>
                <span class="text-sm font-semibold">Processando...</span>
            </div>
        </div>

        <div class="card-body p-4 sm:p-6">
            {{-- Renderização Dinâmica Segura --}}
            @if (array_key_exists($activeTab, $this->tabs))
                @switch ($activeTab)
                    @case('resumo') <livewire:evento.partials.resumo :evento="$evento" lazy /> @break
                    @case('fichas') <livewire:evento.partials.fichas :evento="$evento" lazy /> @break
                    @case('participantes') <livewire:evento.partials.participantes :evento="$evento" lazy /> @break
                    @case('voluntarios') <livewire:evento.partials.voluntarios :evento="$evento" lazy /> @break
                    @case('trabalhadores') <livewire:evento.partials.trabalhadores :evento="$evento" lazy /> @break
                    @case('presenca') <livewire:evento.partials.presenca :evento="$evento" lazy /> @break
                    @case('quadrante') <livewire:evento.partials.quadrante :evento="$evento" lazy /> @break
                    @case('crachas') <livewire:evento.partials.crachas :evento="$evento" lazy /> @break
                    @case('contas') <livewire:evento.partials.contas :evento="$evento" lazy /> @break
                    @case('restricoes') <livewire:evento.partials.restricoes :evento="$evento" lazy /> @break
                @endswitch
            @else
                <div class="alert alert-info alert-soft text-sm">
                    <x-heroicon-o-exclamation-circle class="size-5 shrink-0" aria-hidden="true" />
                    <span>Esta funcionalidade não está disponível para este tipo de evento.</span>
                </div>
            @endif
        </div>
    </section>
</div>
