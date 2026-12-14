<?php

use App\Models\Evento;
use App\Models\Participante;
use App\Models\Trabalhador;
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;

new class extends Component {
    public Evento $evento;
    public string $search = '';
    public string $tipo = '';
    public string $tip_restricao = '';

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    #[Computed]
    public function restricoes(): array
    {
        $eventoSelecionadoId = $this->evento->idt_evento;
        $restricoes = [];

        $isAlimentar = fn ($tip) => in_array($tip, ['ALE', 'INT', 'VEG']);
        $matchFiltro = function ($tip) use ($isAlimentar) {
            if (! $this->tip_restricao) return true;
            if ($this->tip_restricao === 'alimentares') return $isAlimentar($tip);
            return $tip === $this->tip_restricao;
        };

        $fichasDoEvento = \App\Models\Ficha::where('idt_evento', $eventoSelecionadoId)
            ->with(['fichaSaude.restricao'])
            ->get();

        $fichasPorPessoa = $fichasDoEvento->whereNotNull('idt_pessoa')->keyBy('idt_pessoa');

        // 1. Participantes Aprovados com Restrição
        if ($this->tipo === '' || $this->tipo === 'Participante') {
            $participantes = Participante::where('idt_evento', $eventoSelecionadoId)
                ->whereHas('pessoa', function ($query) {
                    $query->when($this->search, function ($q) {
                        $q->where(function ($sub) {
                            $sub->where('nom_pessoa', 'like', '%' . $this->search . '%')
                                ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                        });
                    });
                })
                ->with(['pessoa.restricoes'])
                ->get();

            foreach ($participantes as $part) {
                $itens = [];
                $restricoesVistas = [];

                foreach ($part->pessoa->restricoes as $restricao) {
                    if (! $matchFiltro($restricao->tip_restricao)) continue;
                    $txt_complemento = $restricao->pivot?->txt_complemento;
                    $itens[] = (object) [
                        'tipo' => $restricao->getTipo(),
                        'cor' => $restricao->getCor(),
                        'descricao' => $restricao->des_restricao . ($txt_complemento ? " — " . $txt_complemento : ""),
                    ];
                    $restricoesVistas[$restricao->idt_restricao] = true;
                }

                $ficha = $fichasPorPessoa->get($part->idt_pessoa);
                if ($ficha && $ficha->fichaSaude) {
                    foreach ($ficha->fichaSaude as $fs) {
                        $r = $fs->restricao;
                        if ($r && ! isset($restricoesVistas[$r->idt_restricao]) && $matchFiltro($r->tip_restricao)) {
                            $txt_complemento = $fs->txt_complemento;
                            $itens[] = (object) [
                                'tipo' => $r->getTipo(),
                                'cor' => $r->getCor(),
                                'descricao' => $r->des_restricao . ($txt_complemento ? " — " . $txt_complemento : ""),
                            ];
                            $restricoesVistas[$r->idt_restricao] = true;
                        }
                    }
                }

                if (empty($itens)) {
                    continue;
                }

                $restricoes[] = (object) [
                    'nome' => $part->pessoa->nom_pessoa . ($part->pessoa->nom_apelido ? " ({$part->pessoa->nom_apelido})" : ""),
                    'tipo_cadastro' => 'Participante',
                    'troca' => $part->tip_cor_troca ? ucfirst($part->tip_cor_troca) : 'Não definido',
                    'troca_cor' => $part->tip_cor_troca ? (\App\Enums\CorTroca::tryFrom(strtolower($part->tip_cor_troca))?->badgeClass() ?? '') : '',
                    'equipe' => '-',
                    'itens' => $itens,
                ];
            }
        }

        // 2. Trabalhadores Aprovados com Restrição
        if ($this->tipo === '' || $this->tipo === 'Trabalhador') {
            $trabalhadores = Trabalhador::where('idt_evento', $eventoSelecionadoId)
                ->whereHas('pessoa', function ($query) {
                    $query->when($this->search, function ($q) {
                        $q->where(function ($sub) {
                            $sub->where('nom_pessoa', 'like', '%' . $this->search . '%')
                                ->orWhere('nom_apelido', 'like', '%' . $this->search . '%');
                        });
                    });
                })
                ->with(['pessoa.restricoes', 'equipe'])
                ->get();

            foreach ($trabalhadores as $trab) {
                $itens = [];
                $restricoesVistas = [];

                foreach ($trab->pessoa->restricoes as $restricao) {
                    if (! $matchFiltro($restricao->tip_restricao)) continue;
                    $txt_complemento = $restricao->pivot?->txt_complemento;
                    $itens[] = (object) [
                        'tipo' => $restricao->getTipo(),
                        'cor' => $restricao->getCor(),
                        'descricao' => $restricao->des_restricao . ($txt_complemento ? " — " . $txt_complemento : ""),
                    ];
                    $restricoesVistas[$restricao->idt_restricao] = true;
                }

                $ficha = $fichasPorPessoa->get($trab->idt_pessoa);
                if ($ficha && $ficha->fichaSaude) {
                    foreach ($ficha->fichaSaude as $fs) {
                        $r = $fs->restricao;
                        if ($r && ! isset($restricoesVistas[$r->idt_restricao]) && $matchFiltro($r->tip_restricao)) {
                            $txt_complemento = $fs->txt_complemento;
                            $itens[] = (object) [
                                'tipo' => $r->getTipo(),
                                'cor' => $r->getCor(),
                                'descricao' => $r->des_restricao . ($txt_complemento ? " — " . $txt_complemento : ""),
                            ];
                            $restricoesVistas[$r->idt_restricao] = true;
                        }
                    }
                }

                if (empty($itens)) {
                    continue;
                }

                $restricoes[] = (object) [
                    'nome' => $trab->pessoa->nom_pessoa . ($trab->pessoa->nom_apelido ? " ({$trab->pessoa->nom_apelido})" : ""),
                    'tipo_cadastro' => 'Trabalhador',
                    'troca' => '-',
                    'troca_cor' => '',
                    'equipe' => $trab->equipe ? $trab->equipe->des_grupo : 'Sem Equipe',
                    'itens' => $itens,
                ];
            }
        }

        // 3. Fichas de Candidatos Inscritos no Evento
        $participantesPessoasId = isset($participantes) ? $participantes->pluck('idt_pessoa')->filter() : collect();
        $fichasNaoVinculadas = $fichasDoEvento->filter(fn ($f) => ! $f->idt_pessoa || ! $participantesPessoasId->contains($f->idt_pessoa));

        if ($this->tipo === '' || $this->tipo === 'Participante') {
            foreach ($fichasNaoVinculadas as $ficha) {
                if (! $ficha->fichaSaude || $ficha->fichaSaude->isEmpty()) {
                    continue;
                }

                if ($this->search) {
                    $searchLower = mb_strtolower($this->search);
                    $nomeMatch = str_contains(mb_strtolower($ficha->nom_candidato), $searchLower);
                    $apelidoMatch = $ficha->nom_apelido && str_contains(mb_strtolower($ficha->nom_apelido), $searchLower);
                    if (! $nomeMatch && ! $apelidoMatch) {
                        continue;
                    }
                }

                $itens = [];
                foreach ($ficha->fichaSaude as $fs) {
                    $r = $fs->restricao;
                    if ($r && $matchFiltro($r->tip_restricao)) {
                        $txt_complemento = $fs->txt_complemento;
                        $itens[] = (object) [
                            'tipo' => $r->getTipo(),
                            'cor' => $r->getCor(),
                            'descricao' => $r->des_restricao . ($txt_complemento ? " — " . $txt_complemento : ""),
                        ];
                    }
                }

                if (empty($itens)) {
                    continue;
                }

                $restricoes[] = (object) [
                    'nome' => $ficha->nom_candidato . ($ficha->nom_apelido ? " ({$ficha->nom_apelido})" : ""),
                    'tipo_cadastro' => 'Participante (Inscrito)',
                    'troca' => 'Não definido',
                    'troca_cor' => '',
                    'equipe' => '-',
                    'itens' => $itens,
                ];
            }
        }

        return $restricoes;
    }
}; ?>

<div class="space-y-5">
    <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-lg sm:text-xl font-extrabold text-base-content">Restrições de Saúde</h2>
                <span class="badge badge-neutral badge-soft font-bold tabular-nums" title="Total de pessoas com restrição">
                    {{ count($this->restricoes) }}
                </span>
            </div>
            <p class="text-sm text-base-content/70 mt-0.5">Visualize as restrições alimentares e médicas dos participantes e trabalhadores deste evento.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap gap-2.5 w-full xl:w-auto print:hidden">
            <select
                wire:model.live="tipo"
                aria-label="Filtrar por tipo de cadastro"
                class="select w-full lg:w-44 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
            >
                <option value="">Todos os cadastros</option>
                <option value="Participante">Participante</option>
                <option value="Trabalhador">Trabalhador</option>
            </select>

            <select
                wire:model.live="tip_restricao"
                aria-label="Filtrar por tipo de restrição"
                class="select w-full lg:w-48 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
            >
                <option value="">Todas restrições</option>
                <option value="alimentares">Alimentares (Alergia/Intol./Veg.)</option>
                <option value="ALE">Alergia</option>
                <option value="INT">Intolerância</option>
                <option value="MED">Medicamento</option>
                <option value="CUT">Cutânea</option>
                <option value="PNE">Necessidade Especial</option>
                <option value="VEG">Vegetarianismo</option>
                <option value="RES">Respiratório</option>
            </select>

            <label class="input w-full lg:w-56 min-h-12 bg-base-100 border-base-300 flex items-center gap-2 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40">
                <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Nome ou apelido..."
                    aria-label="Buscar por nome ou apelido"
                    class="grow text-base sm:text-sm"
                />
            </label>

            <details class="dropdown dropdown-end w-full lg:w-auto">
                <summary class="btn btn-outline min-h-12 w-full lg:w-auto gap-2 font-semibold list-none">
                    <x-heroicon-o-printer class="size-5" aria-hidden="true" />
                    <span>Exportar</span>
                    <x-heroicon-o-chevron-down class="size-4 opacity-70" aria-hidden="true" />
                </summary>
                <ul class="dropdown-content menu bg-base-100 rounded-box z-20 w-56 p-2 shadow-lg border border-base-300 mt-1">
                    <li>
                        <a
                            target="_blank"
                            href="{{ route('eventos.print-restricoes', ['evento' => $this->evento->idt_evento, 'tipo' => $this->tipo, 'tip_restricao' => $this->tip_restricao]) }}"
                            data-navigate-track="false"
                            wire:navigate="false"
                            class="min-h-11 gap-2"
                        >
                            <x-heroicon-o-document-text class="size-5 text-base-content/70" aria-hidden="true" />
                            <span>Imprimir / PDF</span>
                        </a>
                    </li>
                    <li>
                        <a
                            target="_blank"
                            href="{{ route('eventos.export-restricoes-excel', ['evento' => $this->evento->idt_evento, 'tipo' => $this->tipo, 'tip_restricao' => $this->tip_restricao]) }}"
                            data-navigate-track="false"
                            wire:navigate="false"
                            class="min-h-11 gap-2"
                        >
                            <x-heroicon-o-table-cells class="size-5 text-base-content/70" aria-hidden="true" />
                            <span>Exportar Excel (.csv)</span>
                        </a>
                    </li>
                </ul>
            </details>
        </div>
    </div>

    @if (count($this->restricoes) > 0)
        {{-- Lista Mobile (Cards) --}}
        <div class="space-y-3 md:hidden print:hidden" aria-live="polite">
            @foreach ($this->restricoes as $r)
                <article class="card bg-base-100 border border-base-300 shadow-xs">
                    <div class="card-body p-4 gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-bold text-base-content">{{ $r->nome }}</h3>
                            <span class="badge badge-ghost badge-sm font-semibold shrink-0">{{ $r->tipo_cadastro }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs text-base-content/70">
                            @if ($r->troca_cor)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $r->troca_cor }}">
                                    {{ $r->troca }}
                                </span>
                            @elseif ($r->troca && $r->troca !== '-')
                                <span class="badge badge-outline badge-sm">{{ $r->troca }}</span>
                            @endif

                            @if ($r->equipe && $r->equipe !== '-')
                                <span class="badge badge-outline badge-sm">Equipe: {{ $r->equipe }}</span>
                            @endif
                        </div>

                        <div class="space-y-2 pt-2 border-t border-base-300/70">
                            @foreach ($r->itens as $item)
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $item->cor }}">
                                        {{ $item->tipo }}
                                    </span>
                                    <span class="text-sm text-base-content">{{ $item->descricao }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Tabela Desktop e Impressão --}}
        <div class="hidden md:block print:block border border-base-300 rounded-box overflow-hidden shadow-xs bg-base-100 print:border-none print:shadow-none" aria-live="polite">
            <div class="overflow-x-auto">
                <table class="table w-full text-left text-sm">
                    <thead class="bg-base-200/70 border-b border-base-300 text-base-content">
                        <tr>
                            <th scope="col" class="font-bold print:py-2">Nome</th>
                            <th scope="col" class="font-bold print:py-2">Tipo</th>
                            <th scope="col" class="font-bold print:py-2">Grupo</th>
                            <th scope="col" class="font-bold print:py-2">Equipe</th>
                            <th scope="col" class="font-bold print:py-2">Restrições / Detalhes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-base-300">
                        @foreach ($this->restricoes as $r)
                            <tr class="hover:bg-base-200/40 transition print:hover:bg-transparent">
                                <td class="font-semibold text-base-content print:py-2 align-top">
                                    {{ $r->nome }}
                                </td>
                                <td class="print:py-2 align-top">
                                    <span class="badge badge-ghost badge-sm font-semibold print:p-0 print:bg-transparent print:text-black">
                                        {{ $r->tipo_cadastro }}
                                    </span>
                                </td>
                                <td class="print:py-2 align-top">
                                    @if ($r->troca_cor)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $r->troca_cor }} print:p-0 print:bg-transparent print:text-black">
                                            {{ $r->troca }}
                                        </span>
                                    @else
                                        <span class="text-base-content/70 font-semibold">{{ $r->troca }}</span>
                                    @endif
                                </td>
                                <td class="text-base-content/75 print:py-2 align-top">
                                    {{ $r->equipe }}
                                </td>
                                <td class="text-base-content print:py-2 space-y-2">
                                    @foreach ($r->itens as $item)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $item->cor }} print:p-0 print:bg-transparent print:text-black">
                                                {{ $item->tipo }}
                                            </span>
                                            <span class="text-sm text-base-content/90">{{ $item->descricao }}</span>
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card bg-base-100 border border-base-300 shadow-xs flex flex-col items-center justify-center text-center p-10 sm:p-12">
            <x-heroicon-o-shield-check class="size-16 text-success mb-4" aria-hidden="true" />
            <p class="text-xl font-bold text-base-content">Nenhuma restrição identificada!</p>
            <p class="text-sm text-base-content/70 mt-2 max-w-md">
                Todos os participantes e trabalhadores analisados para este evento não possuem nenhuma restrição cadastrada.
            </p>
        </div>
    @endif

    <style>
        @media print {
            body {
                background: white !important;
                color: black !important;
            }
            .dark {
                background: white !important;
                color: black !important;
            }
            thead {
                background-color: #f4f4f5 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</div>
