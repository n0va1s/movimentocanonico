<?php

use App\Models\Evento;
use App\Models\Pessoa;
use App\Models\Trabalhador;
use App\Enums\EstadoCivil;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.mobile')] class extends Component {
    use WithPagination;

    public Evento $evento;
    public string $search = '';

    // Edição de endereço
    public bool $showModalEndereco = false;
    public ?int $pessoaEnderecoId = null;
    public string $enderecoForm = '';

    // Vínculo de cônjuge
    public bool $showModalVincularConjuge = false;
    public ?int $pessoaConjugeId = null;
    public string $searchConjuge = '';
    public ?int $conjugeSelecionadoId = null;

    public function mount(Evento $evento): void
    {
        $this->evento = $evento;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function abrirEndereco(int $idPessoa): void
    {
        $pessoa = Pessoa::findOrFail($idPessoa);
        $this->pessoaEnderecoId = $pessoa->idt_pessoa;
        $this->enderecoForm = $pessoa->des_endereco ?? '';
        $this->showModalEndereco = true;
    }

    public function fecharModalEndereco(): void
    {
        $this->showModalEndereco = false;
        $this->pessoaEnderecoId = null;
        $this->enderecoForm = '';
    }

    public function salvarEndereco(): void
    {
        $pessoa = Pessoa::findOrFail($this->pessoaEnderecoId);
        $pessoa->update([
            'des_endereco' => $this->enderecoForm
        ]);

        if ($pessoa->parceiro) {
            $pessoa->parceiro->update([
                'des_endereco' => $this->enderecoForm
            ]);
        }

        $this->showModalEndereco = false;
        $this->pessoaEnderecoId = null;
        $this->enderecoForm = '';
        $msg = 'Endereço de ' . $pessoa->nom_pessoa . ' atualizado!';
        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function abrirVincularConjuge(int $idPessoa): void
    {
        $pessoa = Pessoa::findOrFail($idPessoa);
        $this->pessoaConjugeId = $pessoa->idt_pessoa;
        $this->searchConjuge = '';
        $this->conjugeSelecionadoId = null;
        $this->showModalVincularConjuge = true;
    }

    public function fecharModalVincularConjuge(): void
    {
        $this->showModalVincularConjuge = false;
        $this->pessoaConjugeId = null;
        $this->searchConjuge = '';
        $this->conjugeSelecionadoId = null;
    }

    public function selecionarConjuge(int $idConjuge): void
    {
        $pessoa1 = Pessoa::findOrFail($this->pessoaConjugeId);
        $pessoa2 = Pessoa::findOrFail($idConjuge);

        $pessoa1->setParceiro($pessoa2);

        $pessoa1->update(['tip_estado_civil' => EstadoCivil::CASADO]);
        $pessoa2->update(['tip_estado_civil' => EstadoCivil::CASADO]);

        // Inteligência: Copiar o endereço do cônjuge que possui cadastro, se houver
        if ($pessoa1->des_endereco && !$pessoa2->des_endereco) {
            $pessoa2->update(['des_endereco' => $pessoa1->des_endereco]);
        } elseif (!$pessoa1->des_endereco && $pessoa2->des_endereco) {
            $pessoa1->update(['des_endereco' => $pessoa2->des_endereco]);
        }

        $this->showModalVincularConjuge = false;
        $this->pessoaConjugeId = null;
        $this->searchConjuge = '';
        $this->dispatch('notify', message: 'Cônjuge vinculado com sucesso!');
        $this->dispatch('toast', message: 'Cônjuge vinculado com sucesso!', variant: 'success');
    }

    public function desvincularConjuge(int $idPessoa): void
    {
        $pessoa = Pessoa::findOrFail($idPessoa);
        $parceiro = $pessoa->parceiro;

        $pessoa->removeParceiro();

        $pessoa->update(['tip_estado_civil' => null]);
        if ($parceiro) {
            $parceiro->update(['tip_estado_civil' => null]);
        }

        $this->dispatch('notify', message: 'Vínculo do casal removido.');
        $this->dispatch('toast', message: 'Vínculo do casal removido.', variant: 'info');
    }

    public function alterarEstadoCivilDirect(int $idPessoa, string $estadoCivilVal): void
    {
        $pessoa = Pessoa::findOrFail($idPessoa);
        $novoEstadoCivil = EstadoCivil::tryFrom($estadoCivilVal);

        $pessoa->update(['tip_estado_civil' => $novoEstadoCivil]);

        if ($novoEstadoCivil && !$novoEstadoCivil->precisaDeConjuge() && $pessoa->idt_parceiro) {
            $pessoa->removeParceiro();
        }

        $msg = 'Estado civil de ' . $pessoa->nom_pessoa . ' atualizado!';
        $this->dispatch('notify', message: $msg);
        $this->dispatch('toast', message: $msg, variant: 'success');
    }

    public function with(): array
    {
        // Buscar pessoas da equipe de visitação
        $trabalhadores = Trabalhador::query()
            ->select('trabalhador.*')
            ->join('pessoa', 'trabalhador.idt_pessoa', '=', 'pessoa.idt_pessoa')
            ->where('trabalhador.idt_evento', $this->evento->idt_evento)
            ->whereHas('equipe', function ($q) {
                $q->whereRaw('LOWER(des_grupo) LIKE ?', ['%visita%']);
            })
            ->with(['pessoa.parceiro', 'equipe'])
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('pessoa.nom_pessoa', 'like', '%' . $this->search . '%')
                      ->orWhere('pessoa.nom_apelido', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('pessoa.nom_pessoa', 'asc')
            ->paginate(15);

        // Busca dinâmica de cônjuge disponível
        $pessoasDisponiveis = [];
        if (strlen($this->searchConjuge) >= 2) {
            $pessoasDisponiveis = Pessoa::query()
                ->whereNull('idt_parceiro')
                ->where('idt_pessoa', '!=', $this->pessoaConjugeId)
                ->where(function ($q) {
                    $q->where('nom_pessoa', 'like', '%' . $this->searchConjuge . '%')
                      ->orWhere('nom_apelido', 'like', '%' . $this->searchConjuge . '%');
                })
                ->orderBy('nom_pessoa')
                ->limit(10)
                ->get();
        }

        return [
            'trabalhadores' => $trabalhadores,
            'pessoasDisponiveis' => $pessoasDisponiveis,
            'estadosCivis' => EstadoCivil::cases(),
        ];
    }
}; ?>

<div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">
    {{-- Cabeçalho --}}
    <header class="space-y-3">
        <div>
            <a
                href="{{ route('eventos.gerenciamento', ['evento' => $evento->idt_evento]) }}"
                wire:navigate
                class="btn btn-ghost min-h-12 -ml-3 gap-2 text-base-content/70 hover:text-base-content font-semibold"
            >
                <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                <span>Voltar para Gerenciamento</span>
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight">
                Casais de Visitação
            </h1>
            <span class="badge badge-primary badge-soft font-bold uppercase tracking-wider">
                {{ $evento->des_evento }}
            </span>
        </div>

        <p class="text-sm text-base-content/70">
            Ajuste rápido de estado civil, cônjuges e endereços dos trabalhadores da equipe de visitação.
        </p>

        <div class="divider my-1"></div>
    </header>

    {{-- Filtros e Busca --}}
    <div class="flex justify-end">
        <label class="input w-full sm:w-80 min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
            <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar trabalhador..."
                aria-label="Buscar trabalhador"
                class="grow text-base sm:text-sm"
            />
        </label>
    </div>

    {{-- Lista Mobile (Cards) --}}
    <section class="md:hidden space-y-3" aria-label="Lista de trabalhadores da equipe de visitação">
        @forelse ($trabalhadores as $trabalhador)
            @php
                $pessoa = $trabalhador->pessoa;
                $iniciais = mb_strtoupper(mb_substr($pessoa->nom_pessoa ?? '??', 0, 2));
            @endphp
            <article
                wire:key="casal-card-{{ $trabalhador->idt_trabalhador }}"
                class="card bg-base-100 border border-base-300 shadow-xs"
            >
                <div class="card-body p-4 gap-3.5">
                    {{-- Identificação --}}
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="avatar avatar-placeholder shrink-0">
                            <div class="w-11 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                <span>{{ $iniciais }}</span>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-base font-bold text-base-content truncate">{{ $pessoa->nom_pessoa }}</h2>
                            <p class="text-xs text-base-content/60 truncate">
                                {{ $pessoa->nom_apelido ? '"' . $pessoa->nom_apelido . '"' : '' }} • {{ $pessoa->num_cpf_pessoa ?? 'CPF Não Informado' }}
                            </p>
                        </div>
                    </div>

                    {{-- Estado Civil --}}
                    <fieldset class="fieldset w-full p-0">
                        <label for="estado-civil-mob-{{ $pessoa->idt_pessoa }}" class="fieldset-legend text-xs font-semibold text-base-content/70 py-1">
                            Estado Civil
                        </label>
                        <select
                            id="estado-civil-mob-{{ $pessoa->idt_pessoa }}"
                            wire:change="alterarEstadoCivilDirect({{ $pessoa->idt_pessoa }}, $event.target.value)"
                            class="select w-full min-h-12 text-base bg-base-100 border-base-300 focus:border-primary"
                        >
                            <option value="">Não Informado</option>
                            @foreach ($estadosCivis as $estado)
                                <option value="{{ $estado->value }}" @selected(optional($pessoa->tip_estado_civil)->value === $estado->value)>
                                    {{ $estado->label() }}
                                </option>
                            @endforeach
                        </select>
                    </fieldset>

                    {{-- Cônjuge / Parceiro --}}
                    <div class="bg-base-200/60 border border-base-300/70 rounded-xl p-3 space-y-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-base-content/55 block">
                            Cônjuge / Parceiro
                        </span>
                        @if ($pessoa->parceiro)
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="avatar avatar-placeholder shrink-0">
                                        <div class="w-8 rounded-full bg-secondary/15 text-secondary text-[10px] font-extrabold">
                                            <span>{{ mb_strtoupper(mb_substr($pessoa->parceiro->nom_pessoa, 0, 2)) }}</span>
                                        </div>
                                    </div>
                                    <span class="text-sm font-semibold text-base-content truncate">
                                        {{ $pessoa->parceiro->nom_pessoa }}
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    wire:click="desvincularConjuge({{ $pessoa->idt_pessoa }})"
                                    class="btn btn-ghost btn-sm min-h-11 text-error hover:bg-error/10 font-semibold shrink-0"
                                >
                                    Desvincular
                                </button>
                            </div>
                        @else
                            <button
                                type="button"
                                wire:click="abrirVincularConjuge({{ $pessoa->idt_pessoa }})"
                                class="btn btn-soft btn-primary min-h-12 w-full gap-2 font-semibold"
                            >
                                <x-heroicon-o-user-plus class="size-5" aria-hidden="true" />
                                <span>Vincular Cônjuge</span>
                            </button>
                        @endif
                    </div>

                    {{-- Endereço + Ação --}}
                    <div class="flex items-center justify-between gap-3 pt-1 border-t border-base-200">
                        <div class="min-w-0 flex-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-base-content/55 block">
                                Endereço
                            </span>
                            @if ($pessoa->des_endereco)
                                <p class="text-sm text-base-content/85 line-clamp-2 mt-0.5">
                                    {{ $pessoa->des_endereco }}
                                </p>
                            @else
                                <p class="text-xs text-error italic font-medium mt-0.5">
                                    Endereço em branco
                                </p>
                            @endif
                        </div>
                        <button
                            type="button"
                            wire:click="abrirEndereco({{ $pessoa->idt_pessoa }})"
                            class="btn btn-ghost btn-square min-h-12 min-w-12 text-primary shrink-0"
                            aria-label="Cadastrar ou editar endereço de {{ $pessoa->nom_pessoa }}"
                            title="Cadastrar / Editar Endereço"
                        >
                            <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="card bg-base-100 border border-dashed border-base-300 shadow-xs p-8 text-center">
                <p class="text-sm text-base-content/60 italic">
                    Nenhum trabalhador da equipe de visitação localizado neste evento.
                </p>
            </div>
        @endforelse
    </section>

    {{-- Tabela Desktop --}}
    <section
        class="hidden md:block card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
        aria-label="Tabela de trabalhadores da equipe de visitação"
    >
        <div class="overflow-x-auto">
            <table class="table table-zebra w-full">
                <thead>
                    <tr class="bg-base-200/70 text-base-content/75 text-xs uppercase tracking-wider">
                        <th class="pl-6">Trabalhador</th>
                        <th>Estado Civil</th>
                        <th>Cônjuge / Parceiro</th>
                        <th>Endereço</th>
                        <th class="text-right pr-6">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($trabalhadores as $trabalhador)
                        @php
                            $pessoa = $trabalhador->pessoa;
                            $iniciais = mb_strtoupper(mb_substr($pessoa->nom_pessoa ?? '??', 0, 2));
                        @endphp
                        <tr wire:key="casal-row-{{ $trabalhador->idt_trabalhador }}">
                            {{-- Trabalhador --}}
                            <td class="pl-6">
                                <div class="flex items-center gap-3">
                                    <div class="avatar avatar-placeholder shrink-0">
                                        <div class="w-9 rounded-full bg-primary/15 text-primary text-xs font-extrabold">
                                            <span>{{ $iniciais }}</span>
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-base-content">{{ $pessoa->nom_pessoa }}</div>
                                        <div class="text-xs text-base-content/60">
                                            {{ $pessoa->nom_apelido ? '"' . $pessoa->nom_apelido . '"' : '' }} • {{ $pessoa->num_cpf_pessoa ?? 'CPF Não Informado' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Estado Civil --}}
                            <td>
                                <select
                                    wire:change="alterarEstadoCivilDirect({{ $pessoa->idt_pessoa }}, $event.target.value)"
                                    aria-label="Estado civil de {{ $pessoa->nom_pessoa }}"
                                    class="select select-sm min-h-10 w-48 bg-base-100 border-base-300 focus:border-primary"
                                >
                                    <option value="">Não Informado</option>
                                    @foreach ($estadosCivis as $estado)
                                        <option value="{{ $estado->value }}" @selected(optional($pessoa->tip_estado_civil)->value === $estado->value)>
                                            {{ $estado->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>

                            {{-- Cônjuge --}}
                            <td>
                                @if ($pessoa->parceiro)
                                    <div class="flex items-center gap-2.5">
                                        <div class="avatar avatar-placeholder shrink-0">
                                            <div class="w-7 rounded-full bg-secondary/15 text-secondary text-[10px] font-extrabold">
                                                <span>{{ mb_strtoupper(mb_substr($pessoa->parceiro->nom_pessoa, 0, 2)) }}</span>
                                            </div>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-base-content">{{ $pessoa->parceiro->nom_pessoa }}</div>
                                            <button
                                                type="button"
                                                wire:click="desvincularConjuge({{ $pessoa->idt_pessoa }})"
                                                class="text-xs text-error hover:underline font-semibold cursor-pointer"
                                            >
                                                Desvincular
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <button
                                        type="button"
                                        wire:click="abrirVincularConjuge({{ $pessoa->idt_pessoa }})"
                                        class="btn btn-soft btn-sm min-h-10 gap-1.5 font-semibold"
                                    >
                                        <x-heroicon-o-user-plus class="size-4" aria-hidden="true" />
                                        <span>Vincular Cônjuge</span>
                                    </button>
                                @endif
                            </td>

                            {{-- Endereço --}}
                            <td class="max-w-[20rem] truncate">
                                @if ($pessoa->des_endereco)
                                    <span class="text-sm text-base-content/85" title="{{ $pessoa->des_endereco }}">
                                        {{ $pessoa->des_endereco }}
                                    </span>
                                @else
                                    <span class="text-xs text-error italic font-medium">Endereço em branco</span>
                                @endif
                            </td>

                            {{-- Ações --}}
                            <td class="text-right pr-6">
                                <button
                                    type="button"
                                    wire:click="abrirEndereco({{ $pessoa->idt_pessoa }})"
                                    class="btn btn-ghost btn-square min-h-12 min-w-12 text-base-content/70 hover:text-primary"
                                    title="Cadastrar / Editar Endereço"
                                    aria-label="Cadastrar ou editar endereço de {{ $pessoa->nom_pessoa }}"
                                >
                                    <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 text-base-content/60 italic">
                                Nenhum trabalhador da equipe de visitação localizado neste evento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-4">
        {{ $trabalhadores->links(data: ['scrollTo' => false]) }}
    </div>

    {{-- Modal para Edição de Endereço --}}
    @if ($showModalEndereco)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-endereco-title"
            x-data
            @keydown.escape.window="$wire.fecharModalEndereco()"
        >
            <div class="modal-box w-full sm:max-w-lg bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl shadow-2xl">
                <div class="flex justify-center pb-2 sm:hidden" aria-hidden="true">
                    <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
                </div>

                <form wire:submit="salvarEndereco" class="space-y-5">
                    <div>
                        <h2 id="modal-endereco-title" class="text-lg font-extrabold text-base-content">
                            Gerenciar Endereço
                        </h2>
                        <p class="text-sm text-base-content/70 mt-1">
                            Insira ou atualize o endereço do trabalhador. Se houver cônjuge vinculado, o endereço dele será atualizado junto.
                        </p>
                    </div>

                    <x-ui.input
                        wire:model="enderecoForm"
                        label="Endereço Completo"
                        placeholder="Rua, Número, Bairro, Cidade - UF"
                        required
                        autofocus
                    />

                    <div class="flex flex-col-reverse sm:flex-row gap-2 justify-end pt-2">
                        <button
                            type="button"
                            wire:click="fecharModalEndereco"
                            class="btn btn-ghost min-h-12 w-full sm:w-auto"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold"
                        >
                            Salvar Endereço
                        </button>
                    </div>
                </form>
            </div>
            <div class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]" wire:click="fecharModalEndereco"></div>
        </div>
    @endif

    {{-- Modal para Vincular Cônjuge --}}
    @if ($showModalVincularConjuge)
        <div
            class="modal modal-open modal-bottom sm:modal-middle"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-vincular-conjuge-title"
            x-data
            @keydown.escape.window="$wire.fecharModalVincularConjuge()"
        >
            <div class="modal-box w-full sm:max-w-lg bg-base-100 border border-base-300 rounded-t-3xl sm:rounded-2xl shadow-2xl space-y-5">
                <div class="flex justify-center pb-1 sm:hidden" aria-hidden="true">
                    <span class="w-10 h-1.5 rounded-full bg-base-300"></span>
                </div>

                <div>
                    <h2 id="modal-vincular-conjuge-title" class="text-lg font-extrabold text-base-content">
                        Vincular Cônjuge
                    </h2>
                    <p class="text-sm text-base-content/70 mt-1">
                        Busque por um cônjuge cadastrado na base de dados para associar a esta pessoa.
                    </p>
                </div>

                <fieldset class="fieldset w-full p-0">
                    <label for="search-conjuge-input" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                        Buscar Cônjuge
                    </label>
                    <label class="input w-full min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                        <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                        <input
                            id="search-conjuge-input"
                            type="search"
                            wire:model.live.debounce.300ms="searchConjuge"
                            placeholder="Digite o nome ou apelido do cônjuge..."
                            autofocus
                            class="grow text-base sm:text-sm"
                        />
                    </label>
                </fieldset>

                @if (strlen($searchConjuge) >= 2)
                    <div class="space-y-2.5" aria-live="polite">
                        <p class="text-xs font-bold uppercase tracking-wider text-base-content/60">
                            Resultados Encontrados
                        </p>
                        <ul class="list max-h-60 overflow-y-auto border border-base-300 rounded-xl bg-base-100 divide-y divide-base-200" role="list">
                            @forelse ($pessoasDisponiveis as $disponivel)
                                <li class="list-row items-center px-3 py-2.5 hover:bg-base-200/60">
                                    <div class="list-col-grow min-w-0">
                                        <div class="font-semibold text-sm text-base-content truncate">{{ $disponivel->nom_pessoa }}</div>
                                        <div class="text-xs text-base-content/60 truncate">
                                            {{ $disponivel->nom_apelido ? '"' . $disponivel->nom_apelido . '"' : '' }} • {{ $disponivel->num_cpf_pessoa }}
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="selecionarConjuge({{ $disponivel->idt_pessoa }})"
                                        class="btn btn-primary btn-sm min-h-11 shrink-0 font-bold"
                                    >
                                        Vincular
                                    </button>
                                </li>
                            @empty
                                <li class="p-4 text-center text-base-content/60 text-sm italic">
                                    Nenhuma pessoa disponível localizada.
                                </li>
                            @endforelse
                        </ul>
                    </div>
                @endif

                <div class="flex justify-end pt-1">
                    <button
                        type="button"
                        wire:click="fecharModalVincularConjuge"
                        class="btn btn-ghost min-h-12 w-full sm:w-auto"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
            <div class="modal-backdrop bg-neutral/50 backdrop-blur-[2px]" wire:click="fecharModalVincularConjuge"></div>
        </div>
    @endif
</div>
