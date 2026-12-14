<?php

use App\Models\Evento;
use App\Models\Participante;
use App\Models\Trabalhador;
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;

new class extends Component {
    public Evento $evento;

    public function mount(Evento $evento): void
    {
        $this->evento = $evento->load(['movimento', 'foto']); // ajuste 'foto' se o rel tiver outro nome
    }

    #[Computed]
    public function participantes()
    {
        return Participante::where('idt_evento', $this->evento->idt_evento)
            ->where('ind_presente', true)
            ->with('pessoa')
            ->orderBy('tip_cor_troca')
            ->get()
            ->groupBy('tip_cor_troca');
    }

    #[Computed]
    public function trabalhadores()
    {
        return Trabalhador::where('idt_evento', $this->evento->idt_evento)
            ->whereHas('pessoa')
            ->where('ind_presente', true)
            ->with(['pessoa', 'equipe'])
            ->orderBy('idt_equipe')
            ->get()
            ->groupBy(fn($t) => $t->equipe?->des_grupo ?? 'Sem Equipe');
    }

    #[Computed]
    public function totalParticipantes(): int
    {
        return Participante::where('idt_evento', $this->evento->idt_evento)
            ->where('ind_presente', true)
            ->count();
    }

    #[Computed]
    public function totalTrabalhadores(): int
    {
        return Trabalhador::where('idt_evento', $this->evento->idt_evento)
            ->whereHas('pessoa')
            ->where('ind_presente', true)
            ->count();
    }
}; ?>

{{-- Wrapper com id para impressão --}}
<div id="quadrante-print" class="space-y-6 sm:space-y-8">

    {{-- Botão imprimir (oculto na impressão) --}}
    <div class="flex justify-end print:hidden">
        <button
            type="button"
            onclick="window.print()"
            class="btn btn-outline min-h-12 w-full sm:w-auto gap-2 font-semibold"
        >
            <x-heroicon-o-printer class="size-5" aria-hidden="true" />
            <span>Imprimir Quadrante</span>
        </button>
    </div>

    {{-- Aviso quando nenhuma presença foi marcada --}}
    @if($this->totalParticipantes === 0 && $this->totalTrabalhadores === 0)
        <div role="alert" class="alert alert-warning alert-soft print:hidden items-start">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
            <div>
                <p class="font-bold">Nenhuma presença confirmada</p>
                <p class="text-sm opacity-90">
                    O quadrante exibe apenas pessoas marcadas como presentes. Acesse a aba <strong>Presença</strong> para registrar as presenças antes de imprimir.
                </p>
            </div>
        </div>
    @endif

    {{-- ============================================================
         CABEÇALHO DO QUADRANTE
    ============================================================ --}}
    <section
        aria-label="Informações do evento"
        class="flex flex-col md:flex-row gap-5 sm:gap-6 items-start border border-base-300 rounded-box p-5 sm:p-6 bg-base-200/60 print:border-black print:bg-white"
    >

        {{-- Foto oficial do evento --}}
        <div class="shrink-0">
            @if($evento->foto?->med_foto)
                <img
                    src="{{ asset('storage/' . $evento->foto->med_foto) }}"
                    alt="Foto oficial do evento"
                    loading="lazy"
                    class="w-28 h-28 sm:w-32 sm:h-32 object-cover rounded-box border border-base-300 shadow-xs print:w-24 print:h-24"
                />
            @else
                <div class="w-28 h-28 sm:w-32 sm:h-32 flex items-center justify-center rounded-box border-2 border-dashed border-base-300 text-base-content/40">
                    <x-heroicon-o-photo class="size-10" aria-hidden="true" />
                </div>
            @endif
        </div>

        {{-- Dados do evento --}}
        <div class="flex-1 min-w-0 w-full space-y-1.5">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-xl sm:text-2xl font-extrabold text-base-content tracking-tight">
                    {{ $evento->num_evento }} — {{ $evento->des_evento }}
                </h2>
                @php
                    $tipValor = $evento->tip_evento instanceof \BackedEnum
                        ? $evento->tip_evento->value
                        : ($evento->tip_evento ?? '');
                    $tipoLabel = match($tipValor) {
                        'E' => 'Encontro',
                        'R' => 'Retiro',
                        'C' => 'Convivência',
                        default => $tipValor ?: '—',
                    };
                @endphp
                <span class="badge badge-info badge-soft font-bold">{{ $tipoLabel }}</span>
            </div>

            <p class="text-sm font-semibold text-base-content/70">{{ $evento->movimento->des_sigla ?? '' }}</p>

            <div class="flex flex-wrap gap-x-4 gap-y-1.5 mt-3 text-sm text-base-content/75">
                <span class="inline-flex items-center gap-1.5">
                    <x-heroicon-o-calendar class="size-4 shrink-0 text-base-content/50" aria-hidden="true" />
                    Início: <strong class="text-base-content">{{ \Carbon\Carbon::parse($evento->dat_inicio)->format('d/m/Y') }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <x-heroicon-o-calendar class="size-4 shrink-0 text-base-content/50" aria-hidden="true" />
                    Término: <strong class="text-base-content">{{ \Carbon\Carbon::parse($evento->dat_termino)->format('d/m/Y') }}</strong>
                </span>
            </div>

            {{-- Totalizadores --}}
            <div class="grid grid-cols-3 gap-2 sm:gap-4 mt-4 pt-4 border-t border-base-300 print:border-zinc-300 max-w-md">
                <div class="text-center rounded-xl bg-base-100 border border-base-300/70 px-2 py-2.5">
                    <div class="text-xl sm:text-2xl font-extrabold text-info tabular-nums">{{ $this->totalParticipantes }}</div>
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-base-content/60 truncate">Participantes</div>
                </div>
                <div class="text-center rounded-xl bg-base-100 border border-base-300/70 px-2 py-2.5">
                    <div class="text-xl sm:text-2xl font-extrabold text-success tabular-nums">{{ $this->totalTrabalhadores }}</div>
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-base-content/60 truncate">Trabalhadores</div>
                </div>
                <div class="text-center rounded-xl bg-base-100 border border-base-300/70 px-2 py-2.5">
                    <div class="text-xl sm:text-2xl font-extrabold text-base-content tabular-nums">{{ $this->totalParticipantes + $this->totalTrabalhadores }}</div>
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-base-content/60 truncate">Total</div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================
         PARTICIPANTES — agrupados por cor de troca
    ============================================================ --}}
    <section aria-labelledby="quadrante-participantes-heading" class="space-y-4 print:break-before-page">
        <div class="flex items-center gap-3">
            <h3 id="quadrante-participantes-heading" class="text-lg font-extrabold text-base-content">Participantes</h3>
            <div class="flex-1 h-px bg-base-300"></div>
            <span class="badge badge-info badge-soft font-bold tabular-nums">{{ $this->totalParticipantes }}</span>
        </div>

        @forelse ($this->participantes as $cor => $grupo)
            @php
                $corBadgeClass = match(strtolower($cor ?? '')) {
                    'azul'     => 'badge-info',
                    'verde'    => 'badge-success',
                    'vermelha' => 'badge-error',
                    'amarela'  => 'badge-warning',
                    'laranja'  => 'bg-orange-500 text-white border-orange-500',
                    default    => 'badge-neutral',
                };
            @endphp

            <div class="border border-base-300 rounded-box bg-base-100 overflow-hidden print:border-zinc-300">
                {{-- Título da cor --}}
                <div class="flex items-center gap-2.5 px-4 py-2.5 bg-base-200/70 border-b border-base-300">
                    <span class="badge {{ $corBadgeClass }} font-bold">{{ ucfirst($cor ?: 'Sem cor') }}</span>
                    <span class="text-xs font-medium text-base-content/60 tabular-nums">{{ $grupo->count() }} pessoa(s)</span>
                </div>

                {{-- Grid de nomes --}}
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    @foreach ($grupo->sortBy('pessoa.nom_pessoa') as $p)
                        <div class="flex items-baseline gap-2 text-sm">
                            {{-- Destaque para coordenador (se participante tiver esse campo) --}}
                            @if(!empty($p->ind_coordenador))
                                <x-heroicon-s-star class="size-3.5 text-warning shrink-0" aria-hidden="true" />
                            @else
                                <span class="w-3.5 shrink-0" aria-hidden="true"></span>
                            @endif
                            <div class="min-w-0">
                                <span class="font-semibold text-base-content">
                                    {{ $p->pessoa->nom_pessoa }}
                                </span>
                                @if($p->pessoa->dat_nascimento)
                                    <span class="text-xs text-base-content/50 ml-1 tabular-nums">
                                        ({{ \Carbon\Carbon::parse($p->pessoa->dat_nascimento)->format('d/m/Y') }})
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card bg-base-100 border border-base-300 py-10 px-4 text-center text-sm text-base-content/60">
                Nenhum participante cadastrado.
            </div>
        @endforelse
    </section>

    {{-- ============================================================
         TRABALHADORES — agrupados por equipe
    ============================================================ --}}
    <section aria-labelledby="quadrante-trabalhadores-heading" class="space-y-4 print:break-before-page">
        <div class="flex items-center gap-3">
            <h3 id="quadrante-trabalhadores-heading" class="text-lg font-extrabold text-base-content">Trabalhadores</h3>
            <div class="flex-1 h-px bg-base-300"></div>
            <span class="badge badge-success badge-soft font-bold tabular-nums">{{ $this->totalTrabalhadores }}</span>
        </div>

        @forelse ($this->trabalhadores as $equipe => $grupo)
            <div class="border border-base-300 rounded-box bg-base-100 overflow-hidden print:border-zinc-300">
                {{-- Título da equipe --}}
                <div class="flex items-center gap-2.5 px-4 py-2.5 bg-base-200/70 border-b border-base-300">
                    <span class="badge badge-success font-bold">{{ $equipe }}</span>
                    <span class="text-xs font-medium text-base-content/60 tabular-nums">{{ $grupo->count() }} pessoa(s)</span>
                </div>

                {{-- Lista: coordenadores primeiro, depois demais --}}
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    @foreach ($grupo->sortByDesc('ind_coordenador')->sortBy('pessoa.nom_pessoa') as $t)
                        <div class="flex items-baseline gap-2 text-sm">
                            @if($t->ind_coordenador)
                                <x-heroicon-s-star class="size-3.5 text-warning shrink-0" title="Coordenador" aria-hidden="true" />
                            @else
                                <span class="w-3.5 shrink-0" aria-hidden="true"></span>
                            @endif
                            <div class="min-w-0">
                                <span class="{{ $t->ind_coordenador ? 'font-bold' : 'font-semibold' }} text-base-content">
                                    {{ $t->pessoa->nom_nome ?? $t->pessoa->nom_pessoa }}
                                </span>
                                @if($t->pessoa->dat_nascimento)
                                    <span class="text-xs text-base-content/50 ml-1 tabular-nums">
                                        ({{ \Carbon\Carbon::parse($t->pessoa->dat_nascimento)->format('d/m/Y') }})
                                    </span>
                                @endif
                                @if($t->ind_coordenador)
                                    <span class="text-xs font-bold text-primary ml-1">Coord.</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card bg-base-100 border border-base-300 py-10 px-4 text-center text-sm text-base-content/60">
                Nenhum trabalhador cadastrado.
            </div>
        @endforelse
    </section>

</div>

{{-- Estilos de impressão --}}
<style>
    @media print {
        /* Oculta toda a UI do sistema, mostra só o quadrante */
        body > *:not([data-livewire]) { display: none !important; }
        nav, aside, header, footer, .print\:hidden { display: none !important; }
        #quadrante-print { display: block !important; font-size: 11pt; }
        .print\:break-before-page { break-before: page; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
