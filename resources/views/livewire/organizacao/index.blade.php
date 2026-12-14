<?php

use App\Models\TipoParoquia;
use App\Models\TipoMovimento;
use App\Models\TipoEquipe;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.mobile')] #[Title('Organização')] class extends Component {
    use WithFileUploads;

    // ── Seleção ativo (drill-down) ────────────────────────────────────────────
    public ?int $paroquiaSelecionada = null;
    public ?int $movimentoSelecionado = null;

    // ── Form: Paróquia ────────────────────────────────────────────────────────
    public ?int $editandoParoquia = null;
    public string $nom_paroquia = '';
    public string $nom_paroco = '';
    public string $eml_paroquia = '';
    public string $tel_paroquia = '';
    public string $des_chave_pix = '';

    // ── Form: Movimento ───────────────────────────────────────────────────────
    public ?int $editandoMovimento = null;
    public string $nom_movimento = '';
    public string $des_sigla = '';
    public string $dat_inicio = '';
    public bool $ind_inscricao_aberta = false;
    public $med_logo = null;
    public ?string $logo_atual = null;

    // ── Form: Equipe ──────────────────────────────────────────────────────────
    public ?int $editandoEquipe = null;
    public string $des_grupo = '';
    public bool $ind_disponivel_candidatura = false;

    // ── Boot ──────────────────────────────────────────────────────────────────
    public function mount(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // PARÓQUIA
    // ═══════════════════════════════════════════════════════════════════════════

    public function selecionarParoquia(int $id): void
    {
        $this->paroquiaSelecionada = ($this->paroquiaSelecionada === $id) ? null : $id;
        $this->movimentoSelecionado = null;
    }

    public function abrirModalParoquia(?int $id = null): void
    {
        $this->resetParoquiaForm();
        if ($id) {
            $p = TipoParoquia::findOrFail($id);
            $this->editandoParoquia    = $id;
            $this->nom_paroquia        = $p->nom_paroquia;
            $this->nom_paroco          = $p->nom_paroco  ?? '';
            $this->eml_paroquia        = $p->eml_paroquia ?? '';
            $this->tel_paroquia        = $p->tel_paroquia ?? '';
            $this->des_chave_pix       = $p->des_chave_pix ?? '';
        }
        $this->dispatch('open-sheet', id: 'modal-paroquia');
    }

    public function salvarParoquia(): void
    {
        $dados = $this->validate([
            'nom_paroquia'  => 'required|string|max:255',
            'nom_paroco'    => 'nullable|string|max:255',
            'eml_paroquia'  => 'nullable|email|max:255',
            'tel_paroquia'  => 'nullable|string|max:20',
            'des_chave_pix' => 'nullable|string|max:100',
        ]);

        TipoParoquia::updateOrCreate(
            ['idt_paroquia' => $this->editandoParoquia],
            array_map(fn($v) => $v ?: null, $dados)
        );

        $this->dispatch('close-sheet', id: 'modal-paroquia');
        $this->dispatch('toast', message: 'Paróquia salva com sucesso!', variant: 'success');
        $this->resetParoquiaForm();
    }

    public function excluirParoquia(int $id): void
    {
        TipoParoquia::findOrFail($id)->delete();
        if ($this->paroquiaSelecionada === $id) {
            $this->paroquiaSelecionada = null;
            $this->movimentoSelecionado = null;
        }
        $this->dispatch('toast', message: 'Paróquia excluída com sucesso!', variant: 'success');
    }

    private function resetParoquiaForm(): void
    {
        $this->resetValidation();
        $this->editandoParoquia = null;
        $this->nom_paroquia = $this->nom_paroco = $this->eml_paroquia
            = $this->tel_paroquia = $this->des_chave_pix = '';
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // MOVIMENTO
    // ═══════════════════════════════════════════════════════════════════════════

    public function selecionarMovimento(int $id): void
    {
        $this->movimentoSelecionado = ($this->movimentoSelecionado === $id) ? null : $id;
    }

    public function abrirModalMovimento(?int $id = null): void
    {
        $this->resetMovimentoForm();
        if ($id) {
            $m = TipoMovimento::findOrFail($id);
            $this->editandoMovimento      = $id;
            $this->nom_movimento          = $m->nom_movimento;
            $this->des_sigla              = $m->des_sigla;
            $this->dat_inicio             = $m->dat_inicio ? $m->dat_inicio->format('Y-m-d') : '';
            $this->ind_inscricao_aberta   = (bool) $m->ind_inscricao_aberta;
            $this->logo_atual             = $m->med_logo;
        }
        $this->dispatch('open-sheet', id: 'modal-movimento');
    }

    public function salvarMovimento(): void
    {
        $this->validate([
            'nom_movimento'        => 'required|string|max:255',
            'des_sigla'            => 'required|string|max:10',
            'dat_inicio'           => 'nullable|date',
            'ind_inscricao_aberta' => 'boolean',
            'med_logo'             => 'nullable|image|max:2048',
        ]);

        $movimento = TipoMovimento::updateOrCreate(
            ['idt_movimento' => $this->editandoMovimento],
            [
                'idt_paroquia'         => $this->paroquiaSelecionada,
                'nom_movimento'        => $this->nom_movimento,
                'des_sigla'            => strtoupper($this->des_sigla),
                'dat_inicio'           => $this->dat_inicio ?: null,
                'ind_inscricao_aberta' => $this->ind_inscricao_aberta,
            ]
        );

        if ($this->med_logo) {
            $servico = new \App\Services\ArquivoService();
            $servico->uploadDirectly($movimento, $this->med_logo, 'med_logo', 'movimentos');
        }

        $this->dispatch('close-sheet', id: 'modal-movimento');
        $this->dispatch('toast', message: 'Movimento salvo com sucesso!', variant: 'success');
        $this->resetMovimentoForm();
    }

    public function excluirMovimento(int $id): void
    {
        TipoMovimento::findOrFail($id)->delete();
        if ($this->movimentoSelecionado === $id) {
            $this->movimentoSelecionado = null;
        }
        $this->dispatch('toast', message: 'Movimento excluído com sucesso!', variant: 'success');
    }

    private function resetMovimentoForm(): void
    {
        $this->resetValidation();
        $this->editandoMovimento    = null;
        $this->nom_movimento        = $this->des_sigla = $this->dat_inicio = '';
        $this->ind_inscricao_aberta = false;
        $this->med_logo             = null;
        $this->logo_atual           = null;
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // EQUIPE
    // ═══════════════════════════════════════════════════════════════════════════

    public function abrirModalEquipe(?int $id = null): void
    {
        $this->resetEquipeForm();
        if ($id) {
            $e = TipoEquipe::findOrFail($id);
            $this->editandoEquipe             = $id;
            $this->des_grupo                  = $e->des_grupo;
            $this->ind_disponivel_candidatura = (bool) $e->ind_disponivel_candidatura;
        }
        $this->dispatch('open-sheet', id: 'modal-equipe');
    }

    public function salvarEquipe(): void
    {
        $this->validate([
            'des_grupo'                  => 'required|string|max:255',
            'ind_disponivel_candidatura' => 'boolean',
        ]);

        TipoEquipe::updateOrCreate(
            ['idt_equipe' => $this->editandoEquipe],
            [
                'idt_movimento'              => $this->movimentoSelecionado,
                'des_grupo'                  => $this->des_grupo,
                'ind_disponivel_candidatura' => $this->ind_disponivel_candidatura,
            ]
        );

        $this->dispatch('close-sheet', id: 'modal-equipe');
        $this->dispatch('toast', message: 'Equipe salva com sucesso!', variant: 'success');
        $this->resetEquipeForm();
    }

    public function excluirEquipe(int $id): void
    {
        TipoEquipe::findOrFail($id)->delete();
        $this->dispatch('toast', message: 'Equipe excluída com sucesso!', variant: 'success');
    }

    private function resetEquipeForm(): void
    {
        $this->resetValidation();
        $this->editandoEquipe             = null;
        $this->des_grupo                  = '';
        $this->ind_disponivel_candidatura = false;
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // DATA
    // ═══════════════════════════════════════════════════════════════════════════

    public function with(): array
    {
        return [
            'paroquias' => TipoParoquia::orderBy('nom_paroquia')->get(),
            'movimentos' => $this->paroquiaSelecionada
                ? TipoMovimento::where('idt_paroquia', $this->paroquiaSelecionada)
                    ->orderBy('idt_movimento')->get()
                : collect(),
            'equipes' => $this->movimentoSelecionado
                ? TipoEquipe::where('idt_movimento', $this->movimentoSelecionado)
                    ->orderBy('des_grupo')->get()
                : collect(),
        ];
    }
};

?>

<div>
    <section class="w-full max-w-7xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
        {{-- Breadcrumbs --}}
        <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
            <ul>
                <li>
                    <a href="/" wire:navigate class="inline-flex items-center gap-1 hover:text-primary min-h-8">
                        <x-heroicon-o-home class="size-4" aria-hidden="true" />
                        <span class="sr-only">Início</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('configuracoes.index') }}" wire:navigate class="hover:text-primary">
                        Configurações
                    </a>
                </li>
                <li aria-current="page" class="font-semibold text-base-content">Organização</li>
            </ul>
        </nav>

        {{-- ── Cabeçalho ────────────────────────────────────────────────────── --}}
        <header class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Organização
            </h1>
            <p class="text-sm text-base-content/70">
                Gerencie paróquias, seus movimentos e equipes vinculadas.
            </p>
        </header>

        {{-- ── Grid de três colunas (drill-down) ──────────────────────────── --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">

            {{-- ╔══════════════════════════════╗
                 ║  COLUNA 1 — PARÓQUIAS        ║
                 ╚══════════════════════════════╝ --}}
            <section
                aria-labelledby="heading-paroquias"
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden flex flex-col"
            >
                <header class="flex items-center justify-between gap-2 px-4 py-3 border-b border-base-300/80">
                    <h2 id="heading-paroquias" class="text-base font-extrabold text-base-content flex items-center gap-2.5 min-w-0">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-primary/15 text-primary shrink-0">
                            <x-heroicon-o-building-library class="size-5" aria-hidden="true" />
                        </span>
                        <span class="truncate">Paróquias</span>
                    </h2>
                    <button
                        type="button"
                        wire:click="abrirModalParoquia()"
                        class="btn btn-primary btn-sm min-h-12 px-4 font-bold gap-1.5 shrink-0"
                        aria-label="Nova paróquia"
                    >
                        <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                        <span>Nova</span>
                    </button>
                </header>

                <ul
                    class="divide-y divide-base-300/70 flex-1 overflow-y-auto max-h-[60vh]"
                    role="list"
                    aria-label="Lista de paróquias"
                    aria-live="polite"
                >
                    @forelse ($paroquias as $p)
                        @php $selecionada = $paroquiaSelecionada === $p->idt_paroquia; @endphp
                        <li
                            wire:key="paroquia-{{ $p->idt_paroquia }}"
                            class="flex items-center justify-between transition-colors {{ $selecionada ? 'bg-primary/10 border-l-4 border-primary' : 'hover:bg-base-200/70' }}"
                        >
                            <button
                                type="button"
                                wire:click="selecionarParoquia({{ $p->idt_paroquia }})"
                                aria-pressed="{{ $selecionada ? 'true' : 'false' }}"
                                aria-label="Selecionar {{ $p->nom_paroquia }}"
                                class="flex-1 min-w-0 text-left px-4 py-3 min-h-12 cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
                            >
                                <p class="text-sm font-bold text-base-content truncate">
                                    {{ $p->nom_paroquia }}
                                </p>
                                @if ($p->nom_paroco)
                                    <p class="text-xs text-base-content/65 truncate mt-0.5">
                                        {{ $p->nom_paroco }}
                                    </p>
                                @endif
                            </button>
                            <div class="flex items-center gap-0.5 pr-1.5 shrink-0">
                                <button
                                    type="button"
                                    wire:click="abrirModalParoquia({{ $p->idt_paroquia }})"
                                    class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/70 hover:text-primary"
                                    aria-label="Editar {{ $p->nom_paroquia }}"
                                >
                                    <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    wire:click="excluirParoquia({{ $p->idt_paroquia }})"
                                    wire:confirm="Excluir a paróquia '{{ $p->nom_paroquia }}' e todos seus movimentos?"
                                    class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/70 hover:text-error"
                                    aria-label="Excluir {{ $p->nom_paroquia }}"
                                >
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-10 text-center text-sm text-base-content/60">
                            Nenhuma paróquia cadastrada.
                        </li>
                    @endforelse
                </ul>
            </section>

            {{-- ╔══════════════════════════════╗
                 ║  COLUNA 2 — MOVIMENTOS       ║
                 ╚══════════════════════════════╝ --}}
            <section
                aria-labelledby="heading-movimentos"
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden flex flex-col transition-opacity {{ is_null($paroquiaSelecionada) ? 'opacity-60' : '' }}"
            >
                <header class="flex items-center justify-between gap-2 px-4 py-3 border-b border-base-300/80">
                    <h2 id="heading-movimentos" class="text-base font-extrabold text-base-content flex items-center gap-2.5 min-w-0">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-info/15 text-info shrink-0">
                            <x-heroicon-o-flag class="size-5" aria-hidden="true" />
                        </span>
                        <span class="truncate">Movimentos</span>
                    </h2>
                    @if ($paroquiaSelecionada)
                        <button
                            type="button"
                            wire:click="abrirModalMovimento()"
                            class="btn btn-primary btn-sm min-h-12 px-4 font-bold gap-1.5 shrink-0"
                            aria-label="Novo movimento"
                        >
                            <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                            <span>Novo</span>
                        </button>
                    @endif
                </header>

                <ul
                    class="divide-y divide-base-300/70 flex-1 overflow-y-auto max-h-[60vh]"
                    role="list"
                    aria-label="Lista de movimentos"
                    aria-live="polite"
                >
                    @if (is_null($paroquiaSelecionada))
                        <li class="px-4 py-10 text-center text-sm text-base-content/60">
                            Selecione uma paróquia.
                        </li>
                    @else
                        @forelse ($movimentos as $m)
                            @php $selecionado = $movimentoSelecionado === $m->idt_movimento; @endphp
                            <li
                                wire:key="movimento-{{ $m->idt_movimento }}"
                                class="flex items-center justify-between transition-colors {{ $selecionado ? 'bg-info/10 border-l-4 border-info' : 'hover:bg-base-200/70' }}"
                            >
                                <button
                                    type="button"
                                    wire:click="selecionarMovimento({{ $m->idt_movimento }})"
                                    aria-pressed="{{ $selecionado ? 'true' : 'false' }}"
                                    aria-label="Selecionar {{ $m->nom_movimento }}"
                                    class="flex-1 min-w-0 text-left px-4 py-3 min-h-12 cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-sm font-bold text-base-content truncate">
                                            {{ $m->nom_movimento }}
                                        </span>
                                        <span class="badge badge-ghost badge-sm font-mono font-bold shrink-0">
                                            {{ $m->des_sigla }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5">
                                        @if ($m->ind_inscricao_aberta)
                                            <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold">
                                                <x-heroicon-s-check-circle class="size-3.5" aria-hidden="true" />
                                                Inscrições abertas
                                            </span>
                                        @else
                                            <span class="badge badge-error badge-soft badge-sm gap-1 font-semibold">
                                                <x-heroicon-s-x-circle class="size-3.5" aria-hidden="true" />
                                                Fechadas
                                            </span>
                                        @endif
                                    </div>
                                </button>
                                <div class="flex items-center gap-0.5 pr-1.5 shrink-0">
                                    <button
                                        type="button"
                                        wire:click="abrirModalMovimento({{ $m->idt_movimento }})"
                                        class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/70 hover:text-primary"
                                        aria-label="Editar {{ $m->nom_movimento }}"
                                    >
                                        <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="excluirMovimento({{ $m->idt_movimento }})"
                                        wire:confirm="Excluir o movimento '{{ $m->nom_movimento }}'?"
                                        class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/70 hover:text-error"
                                        aria-label="Excluir {{ $m->nom_movimento }}"
                                    >
                                        <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                    </button>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-10 text-center text-sm text-base-content/60">
                                Nenhum movimento nesta paróquia.
                            </li>
                        @endforelse
                    @endif
                </ul>
            </section>

            {{-- ╔══════════════════════════════╗
                 ║  COLUNA 3 — EQUIPES          ║
                 ╚══════════════════════════════╝ --}}
            <section
                aria-labelledby="heading-equipes"
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden flex flex-col transition-opacity {{ is_null($movimentoSelecionado) ? 'opacity-60' : '' }}"
            >
                <header class="flex items-center justify-between gap-2 px-4 py-3 border-b border-base-300/80">
                    <h2 id="heading-equipes" class="text-base font-extrabold text-base-content flex items-center gap-2.5 min-w-0">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-success/15 text-success shrink-0">
                            <x-heroicon-o-user-group class="size-5" aria-hidden="true" />
                        </span>
                        <span class="truncate">Equipes</span>
                    </h2>
                    @if ($movimentoSelecionado)
                        <button
                            type="button"
                            wire:click="abrirModalEquipe()"
                            class="btn btn-primary btn-sm min-h-12 px-4 font-bold gap-1.5 shrink-0"
                            aria-label="Nova equipe"
                        >
                            <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                            <span>Nova</span>
                        </button>
                    @endif
                </header>

                <ul
                    class="divide-y divide-base-300/70 flex-1 overflow-y-auto max-h-[60vh]"
                    role="list"
                    aria-label="Lista de equipes"
                    aria-live="polite"
                >
                    @if (is_null($movimentoSelecionado))
                        <li class="px-4 py-10 text-center text-sm text-base-content/60">
                            Selecione um movimento.
                        </li>
                    @else
                        @forelse ($equipes as $e)
                            <li
                                wire:key="equipe-{{ $e->idt_equipe }}"
                                class="flex items-center justify-between px-4 py-3 hover:bg-base-200/70 transition-colors gap-2"
                            >
                                <div class="min-w-0 flex flex-col">
                                    <span class="text-sm font-bold text-base-content truncate">{{ $e->des_grupo }}</span>
                                    @if ($e->ind_disponivel_candidatura)
                                        <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold mt-1 self-start">
                                            <x-heroicon-s-check-circle class="size-3.5" aria-hidden="true" />
                                            Disponível para candidatura
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-0.5 shrink-0">
                                    <button
                                        type="button"
                                        wire:click="abrirModalEquipe({{ $e->idt_equipe }})"
                                        class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/70 hover:text-primary"
                                        aria-label="Editar {{ $e->des_grupo }}"
                                    >
                                        <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="excluirEquipe({{ $e->idt_equipe }})"
                                        wire:confirm="Excluir a equipe '{{ $e->des_grupo }}'?"
                                        class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/70 hover:text-error"
                                        aria-label="Excluir {{ $e->des_grupo }}"
                                    >
                                        <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                    </button>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-10 text-center text-sm text-base-content/60">
                                Nenhuma equipe neste movimento.
                            </li>
                        @endforelse
                    @endif
                </ul>
            </section>

        </div>{{-- /grid --}}

        {{-- ════════════════════════════════════════════════════════════════════════
             MODAL — PARÓQUIA (Bottom Sheet Mobile / Modal Desktop)
             ════════════════════════════════════════════════════════════════════════ --}}
        <x-ui.sheet
            id="modal-paroquia"
            wire:ignore.self
            :title="$editandoParoquia ? 'Editar Paróquia' : 'Nova Paróquia'"
            maxWidth="sm:max-w-lg"
        >
            <form wire:submit="salvarParoquia" class="space-y-4">
                <x-ui.input
                    wire:model="nom_paroquia"
                    id="nom_paroquia"
                    label="Nome da Paróquia"
                    placeholder="Ex: Paróquia São José"
                    required
                    aria-required="true"
                />

                <x-ui.input
                    wire:model="nom_paroco"
                    id="nom_paroco"
                    label="Pároco"
                    placeholder="Ex: Pe. João da Silva"
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        wire:model="eml_paroquia"
                        id="eml_paroquia"
                        label="E-mail"
                        type="email"
                        placeholder="paroquia@diocese.org"
                    />
                    <x-ui.input
                        wire:model="tel_paroquia"
                        id="tel_paroquia"
                        label="Telefone"
                        type="tel"
                        placeholder="(00) 00000-0000"
                    />
                </div>

                <x-ui.input
                    wire:model="des_chave_pix"
                    id="des_chave_pix"
                    label="Chave PIX"
                    placeholder="CPF, CNPJ, e-mail ou telefone"
                />

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        onclick="document.getElementById('modal-paroquia').close()"
                        class="btn btn-ghost min-h-12 border border-base-300 font-semibold"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 font-bold"
                    >
                        Salvar
                    </button>
                </div>
            </form>
        </x-ui.sheet>

        {{-- ════════════════════════════════════════════════════════════════════════
             MODAL — MOVIMENTO (Bottom Sheet Mobile / Modal Desktop)
             ════════════════════════════════════════════════════════════════════════ --}}
        <x-ui.sheet
            id="modal-movimento"
            wire:ignore.self
            :title="$editandoMovimento ? 'Editar Movimento' : 'Novo Movimento'"
            maxWidth="sm:max-w-lg"
        >
            <form wire:submit="salvarMovimento" class="space-y-4">
                <x-ui.input
                    wire:model="nom_movimento"
                    id="nom_movimento"
                    label="Nome do Movimento"
                    placeholder="Ex: Encontro de Casais com Cristo"
                    required
                    aria-required="true"
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input
                        wire:model="des_sigla"
                        id="des_sigla"
                        label="Sigla"
                        placeholder="Ex: ECC"
                        maxlength="10"
                        class="uppercase"
                        required
                        aria-required="true"
                    />
                    <x-ui.input
                        wire:model="dat_inicio"
                        id="dat_inicio"
                        label="Data de Início"
                        type="date"
                    />
                </div>

                <fieldset class="fieldset w-full p-0">
                    <label for="med_logo" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                        Logo do Movimento
                    </label>
                    <input
                        type="file"
                        wire:model="med_logo"
                        id="med_logo"
                        accept="image/*"
                        class="file-input w-full min-h-12 bg-base-100 border-base-300 focus:border-primary"
                    />
                    <div wire:loading wire:target="med_logo" class="flex items-center gap-2 text-xs font-medium text-primary mt-1.5" role="status" aria-live="polite">
                        <span class="loading loading-spinner loading-xs" aria-hidden="true"></span>
                        <span>Fazendo upload...</span>
                    </div>
                    @error('med_logo')
                        <p class="text-xs font-medium text-error mt-1" role="alert">{{ $message }}</p>
                    @enderror

                    @if ($logo_atual)
                        <div class="mt-2 text-xs text-base-content/70 flex items-center gap-2">
                            <x-heroicon-s-check-circle class="size-4 text-success shrink-0" aria-hidden="true" />
                            <span>Uma imagem já está cadastrada. Enviar uma nova irá substituí-la.</span>
                        </div>
                    @endif
                </fieldset>

                {{-- Toggle: Inscrições abertas --}}
                <label
                    for="ind_inscricao_aberta"
                    class="flex items-center gap-3 p-3.5 rounded-xl bg-base-200/70 border border-base-300 cursor-pointer min-h-12"
                >
                    <input
                        type="checkbox"
                        wire:model.live="ind_inscricao_aberta"
                        id="ind_inscricao_aberta"
                        aria-describedby="desc-inscricao-modal"
                        class="toggle toggle-success shrink-0"
                    />
                    <div class="flex-1 min-w-0">
                        <span class="block text-sm font-semibold text-base-content">
                            Inscrições abertas
                        </span>
                        <p id="desc-inscricao-modal" class="text-xs text-base-content/65">
                            Exibe o botão de inscrição na Welcome page quando marcado.
                        </p>
                    </div>
                    @if ($ind_inscricao_aberta)
                        <span class="badge badge-success badge-soft badge-sm font-semibold shrink-0">Abertas</span>
                    @else
                        <span class="badge badge-error badge-soft badge-sm font-semibold shrink-0">Fechadas</span>
                    @endif
                </label>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        onclick="document.getElementById('modal-movimento').close()"
                        class="btn btn-ghost min-h-12 border border-base-300 font-semibold"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 font-bold"
                    >
                        Salvar
                    </button>
                </div>
            </form>
        </x-ui.sheet>

        {{-- ════════════════════════════════════════════════════════════════════════
             MODAL — EQUIPE (Bottom Sheet Mobile / Modal Desktop)
             ════════════════════════════════════════════════════════════════════════ --}}
        <x-ui.sheet
            id="modal-equipe"
            wire:ignore.self
            :title="$editandoEquipe ? 'Editar Equipe' : 'Nova Equipe'"
            maxWidth="sm:max-w-md"
        >
            <form wire:submit="salvarEquipe" class="space-y-4">
                <x-ui.input
                    wire:model="des_grupo"
                    id="des_grupo"
                    label="Nome da Equipe"
                    placeholder="Ex: Oração, Bandinha, Reportagem..."
                    required
                    aria-required="true"
                />

                <label
                    for="ind_disponivel_candidatura"
                    class="flex items-center gap-3 p-3.5 rounded-xl bg-base-200/70 border border-base-300 cursor-pointer min-h-12"
                >
                    <input
                        type="checkbox"
                        wire:model="ind_disponivel_candidatura"
                        id="ind_disponivel_candidatura"
                        aria-describedby="desc-candidatura-equipe"
                        class="checkbox checkbox-primary shrink-0"
                    />
                    <div class="flex-1 min-w-0">
                        <span class="block text-sm font-semibold text-base-content">
                            Disponível para Candidatura
                        </span>
                        <p id="desc-candidatura-equipe" class="text-xs text-base-content/65">
                            Marque se esta equipe aceita candidaturas de trabalhadores.
                        </p>
                    </div>
                </label>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        onclick="document.getElementById('modal-equipe').close()"
                        class="btn btn-ghost min-h-12 border border-base-300 font-semibold"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 font-bold"
                    >
                        Salvar
                    </button>
                </div>
            </form>
        </x-ui.sheet>
    </section>
</div>
