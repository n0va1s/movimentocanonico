<?php

use App\Models\Mensagem;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.mobile')] #[Title('Mensagens')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $tip_destinatario = '';
    public string $idt_movimento = '';
    public string $idt_paroquia = '';

    public bool $readyToLoad = false;

    public function loadData(): void
    {
        $this->readyToLoad = true;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTipDestinatario(): void
    {
        $this->resetPage();
    }

    public function updatedIdtMovimento(): void
    {
        $this->resetPage();
    }

    public function updatedIdtParoquia(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        if (!$this->readyToLoad) {
            return [
                'mensagens' => collect(),
                'movimentos' => collect(),
                'paroquias' => collect(),
            ];
        }

        return [
            'mensagens' => Mensagem::with(['evento.movimento', 'usuario'])
                ->withCount([
                    'envios',
                    'envios as envios_sucesso_count' => fn($q) => $q->where('ind_enviado', true)
                ])
                ->when($this->search, function ($query) {
                    $query->where('nom_campanha', 'like', '%' . $this->search . '%')
                        ->orWhereHas('evento', function ($q) {
                            $q->where('des_evento', 'like', '%' . $this->search . '%');
                        });
                })
                ->when($this->tip_destinatario, function ($query) {
                    $query->where('tip_destinatario', $this->tip_destinatario);
                })
                ->when($this->idt_movimento, function ($query) {
                    $query->whereHas('evento', function ($q) {
                        $q->where('idt_movimento', $this->idt_movimento);
                    });
                })
                ->when($this->idt_paroquia, function ($query) {
                    $query->whereHas('evento.movimento', function ($q) {
                        $q->where('idt_paroquia', $this->idt_paroquia);
                    });
                })
                ->orderBy('created_at', 'desc')
                ->paginate(10),
            'movimentos' => \App\Models\TipoMovimento::orderBy('nom_movimento')->get(),
            'paroquias' => \App\Models\TipoParoquia::orderBy('nom_paroquia')->get(),
        ];
    }
}; ?>

<div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">
    {{-- Cabeçalho --}}
    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight">
                Mensagens
            </h1>
            <p class="text-sm text-base-content/70 mt-1">
                Mensagens enviadas, taxas de impacto e histórico de disparos para pessoas dos eventos.
            </p>
        </div>

        <a
            href="{{ route('mensagens.create') }}"
            wire:navigate
            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2 shrink-0"
        >
            <x-heroicon-o-plus class="size-5" aria-hidden="true" />
            <span>Nova Mensagem / Campanha</span>
        </a>
    </header>

    {{-- Filtros --}}
    <nav
        x-data="{ isFiltersOpen: false }"
        aria-label="Filtros de mensagens"
        class="card bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5"
    >
        {{-- Botão Mobile --}}
        <button
            type="button"
            @click="isFiltersOpen = !isFiltersOpen"
            :aria-expanded="isFiltersOpen"
            aria-controls="mensagens-filtros"
            class="md:hidden w-full min-h-12 flex items-center justify-between text-base-content font-bold text-sm rounded-xl px-1 focus-visible:outline-2 focus-visible:outline-primary"
        >
            <span class="flex items-center gap-2">
                <x-heroicon-o-funnel class="size-5 text-base-content/60" aria-hidden="true" />
                <span>Filtrar Mensagens</span>
            </span>
            <x-heroicon-o-chevron-down
                class="size-5 text-base-content/60 transition-transform duration-200"
                x-bind:class="isFiltersOpen ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </button>

        {{-- Campos de Filtro --}}
        <div
            id="mensagens-filtros"
            x-bind:class="isFiltersOpen ? 'grid mt-3 md:mt-0' : 'hidden md:grid'"
            class="grid-cols-1 md:grid-cols-12 gap-3.5 items-center"
        >
            <div class="md:col-span-3">
                <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                    <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar por campanha ou evento..."
                        aria-label="Buscar por campanha ou evento"
                        class="grow text-base sm:text-sm min-w-0"
                    />
                </label>
            </div>

            <div class="md:col-span-3">
                <select
                    wire:model.live="idt_paroquia"
                    aria-label="Filtrar por paróquia"
                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                >
                    <option value="">Todas Paróquias</option>
                    @foreach ($paroquias ?? [] as $par)
                        <option value="{{ $par->idt_paroquia }}">{{ $par->nom_paroquia }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <select
                    wire:model.live="idt_movimento"
                    aria-label="Filtrar por movimento"
                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                >
                    <option value="">Todos Movimentos</option>
                    @foreach ($movimentos ?? [] as $mov)
                        <option value="{{ $mov->idt_movimento }}">{{ $mov->des_sigla }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <select
                    wire:model.live="tip_destinatario"
                    aria-label="Filtrar por destinatário"
                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                >
                    <option value="">Todos Destinatários</option>
                    <option value="P">Participantes</option>
                    <option value="R">Responsáveis</option>
                    <option value="T">Trabalhadores</option>
                </select>
            </div>
        </div>
    </nav>

    {{-- Lista de Campanhas --}}
    <div wire:init="loadData" aria-live="polite">
        @if (!$readyToLoad)
            <div class="space-y-4" role="status" aria-label="Carregando histórico de envios">
                <p class="text-sm font-medium text-base-content/60">
                    Carregando histórico de envios...
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="card bg-base-100 border border-base-300 p-5 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <div class="skeleton size-7 rounded-full"></div>
                                    <div class="skeleton h-3 w-24"></div>
                                </div>
                                <div class="skeleton h-5 w-14 rounded-full"></div>
                            </div>
                            <div class="skeleton h-5 w-3/4"></div>
                            <div class="skeleton h-4 w-1/2"></div>
                            <div class="skeleton h-2 w-full rounded-full"></div>
                            <div class="skeleton h-12 w-full rounded-xl"></div>
                        </div>
                    @endfor
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                @forelse ($mensagens as $msg)
                    @php
                        $percent = $msg->envios_count > 0 ? ($msg->envios_sucesso_count / $msg->envios_count) * 100 : 0;
                        $percentRounded = (int) round($percent);
                    @endphp
                    <article
                        wire:key="mensagem-{{ $msg->idt_mensagem }}"
                        class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden hover:shadow-md transition-shadow duration-200 flex flex-col"
                    >
                        <div class="px-5 pt-5 flex justify-between items-center gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="avatar avatar-placeholder shrink-0"
                                    title="{{ $msg->usuario->name }}"
                                >
                                    <span class="bg-base-200 text-base-content w-7 rounded-full text-[11px] font-extrabold border border-base-300">
                                        {{ $msg->usuario->initials() }}
                                    </span>
                                </span>
                                <span class="text-xs text-base-content/60 font-medium truncate tabular-nums">
                                    {{ $msg->created_at->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            <x-badge-movimento :sigla="$msg->evento->movimento->des_sigla" />
                        </div>

                        <div class="p-5 flex-1 flex flex-col gap-3">
                            <div>
                                <h2 class="text-lg font-extrabold text-base-content line-clamp-2">
                                    {{ $msg->nom_campanha }}
                                </h2>
                                <p class="text-sm font-semibold text-base-content/75 mt-1 truncate">
                                    {{ $msg->evento->des_evento }}
                                </p>
                            </div>

                            <div>
                                @if ($msg->tip_destinatario === 'P')
                                    <span class="badge badge-info badge-soft badge-sm font-semibold">Participantes</span>
                                @elseif ($msg->tip_destinatario === 'R')
                                    <span class="badge badge-primary badge-soft badge-sm font-semibold">Responsáveis</span>
                                @elseif ($msg->tip_destinatario === 'T')
                                    <span class="badge badge-warning badge-soft badge-sm font-semibold">Trabalhadores</span>
                                @endif
                            </div>

                            {{-- Progresso --}}
                            <div class="flex flex-col gap-1.5 w-full mt-auto">
                                <div class="flex justify-between text-xs font-semibold text-base-content/70 tabular-nums">
                                    <span>Progresso ({{ $msg->envios_sucesso_count }} / {{ $msg->envios_count }})</span>
                                    <span>{{ $percentRounded }}%</span>
                                </div>
                                <progress
                                    class="progress {{ $percentRounded === 100 ? 'progress-success' : 'progress-primary' }} w-full h-2"
                                    value="{{ $percentRounded }}"
                                    max="100"
                                    aria-label="Progresso dos envios: {{ $percentRounded }}%"
                                ></progress>
                            </div>

                            <p class="text-xs text-base-content/60 truncate" title="{{ $msg->txt_mensagem }}">
                                {{ Str::limit($msg->txt_mensagem, 80) }}
                            </p>
                        </div>

                        <footer class="p-4 bg-base-200/60 border-t border-base-300/80 mt-auto">
                            <a
                                href="{{ route('mensagens.show', ['mensagem' => $msg->idt_mensagem]) }}"
                                wire:navigate
                                class="btn btn-primary btn-soft min-h-12 w-full font-bold gap-2"
                            >
                                <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                                <span>Ver Detalhes / Retomar</span>
                            </a>
                        </footer>
                    </article>
                @empty
                    <div class="col-span-full">
                        <x-sem-registro icon="heroicon-o-chat-bubble-bottom-center-text" title="Nenhuma mensagem encontrada" />
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $mensagens instanceof \Illuminate\Pagination\LengthAwarePaginator ? $mensagens->links(data: ['scrollTo' => false]) : '' }}
            </div>
        @endif
    </div>
</div>
