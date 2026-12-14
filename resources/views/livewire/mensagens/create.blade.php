<?php

use App\Models\Evento;
use App\Models\Mensagem;
use App\Models\MensagemEnvio;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('components.layouts.mobile')] #[Title('Nova Mensagem')] class extends Component {
    public ?int $eventoId = null;
    public string $nom_campanha = '';
    public string $txt_mensagem = '';
    public string $tip_destinatario = 'P'; // P - Participante, R - Responsável

    public int $previewSpinCounter = 0; // Utilizado para forçar atualização do spintax na prévia

    public function mount(): void
    {
        $primeiroEvento = Evento::orderBy('dat_inicio', 'desc')->first();
        if ($primeiroEvento) {
            $this->eventoId = $primeiroEvento->idt_evento;
        }
        $this->txt_mensagem = "{Olá|Oi|Tudo bem?}, {nome}! Confirmamos que seu evento {evento} está chegando.";
        $this->nom_campanha = "Informativo Geral - " . ($primeiroEvento ? $primeiroEvento->des_evento : '');
    }

    public function updatedEventoId($value): void
    {
        $evento = Evento::find($value);
        if ($evento) {
            $this->nom_campanha = "Informativo Geral - " . $evento->des_evento;
        }
    }

    public function girarPrevia(): void
    {
        $this->previewSpinCounter++;
    }

    #[Computed]
    public function eventos(): \Illuminate\Database\Eloquent\Collection
    {
        return Evento::with('movimento')->orderBy('dat_inicio', 'desc')->get();
    }

    #[Computed]
    public function destinatariosEstimados(): array
    {
        return $this->obterDestinatarios();
    }

    #[Computed]
    public function previewText(): string
    {
        // Linha adicionada para depender do contador reativo
        $spin = $this->previewSpinCounter;

        if (!$this->txt_mensagem) {
            return 'Digite uma mensagem para ver a prévia...';
        }

        $data = [
            'nome' => 'Maria Silva',
            'apelido' => 'Mari',
            'evento' => 'Evento Exemplo',
            'participante' => 'Joãozinho',
            'responsavel_nome' => 'Maria Silva',
        ];

        if ($this->eventoId) {
            $evento = Evento::find($this->eventoId);
            $data['evento'] = $evento->des_evento;

            $dest = $this->obterDestinatarios();
            if (!empty($dest)) {
                $primeiro = $dest[0];
                $data['nome'] = $primeiro['nom_destinatario'];
                $data['responsavel_nome'] = $primeiro['nom_destinatario'];
                if ($this->tip_destinatario === 'R') {
                    $data['participante'] = $primeiro['nom_responsavel']; // Nome do participante associado
                }
            }
        }

        return Mensagem::formatar($this->txt_mensagem, $data);
    }

    public function criarCampanha()
    {
        $this->validate([
            'eventoId' => 'required|exists:evento,idt_evento',
            'nom_campanha' => 'required|string|max:150',
            'txt_mensagem' => 'required|string',
            'tip_destinatario' => 'required|in:P,R,T',
        ]);

        $destinatarios = $this->obterDestinatarios();

        if (count($destinatarios) === 0) {
            $this->dispatch('notify', message: 'Nenhum destinatário com telefone válido foi encontrado para este evento/público-alvo.', variant: 'error');
            $this->dispatch('toast', message: 'Nenhum destinatário com telefone válido foi encontrado para este evento/público-alvo.', variant: 'error');
            return;
        }

        // Criar registro da mensagem auditoria
        $mensagem = Mensagem::create([
            'idt_evento' => $this->eventoId,
            'usu_inclusao' => auth()->id(),
            'nom_campanha' => $this->nom_campanha,
            'txt_mensagem' => $this->txt_mensagem,
            'tip_destinatario' => $this->tip_destinatario,
            'qtd_impactados' => count($destinatarios),
        ]);

        // Criar destinatários de envio
        foreach ($destinatarios as $dest) {
            MensagemEnvio::create([
                'idt_mensagem' => $mensagem->idt_mensagem,
                'nom_destinatario' => $dest['nom_destinatario'],
                'tel_destinatario' => $dest['tel_destinatario'],
                'nom_responsavel' => $dest['nom_responsavel'],
                'ind_enviado' => false,
                'dat_envio' => null,
            ]);
        }

        $this->dispatch('notify', message: 'Envio de Mensagens configurado com sucesso!');
        $this->dispatch('toast', message: 'Envio de Mensagens configurado com sucesso!', variant: 'success');

        return redirect()->route('mensagens.show', ['mensagem' => $mensagem->idt_mensagem]);
    }

    private function obterDestinatarios(): array
    {
        if (!$this->eventoId) {
            return [];
        }

        $destinatarios = [];

        if ($this->tip_destinatario === 'T') {
            $trabalhadores = \App\Models\Trabalhador::where('idt_evento', $this->eventoId)
                ->with('pessoa')
                ->get();

            foreach ($trabalhadores as $t) {
                $pessoa = $t->pessoa;
                if (!$pessoa) {
                    continue;
                }

                $telefone = $pessoa->tel_pessoa;
                if ($telefone) {
                    $destinatarios[] = [
                        'nom_destinatario' => $pessoa->nom_pessoa,
                        'tel_destinatario' => \App\Services\PhoneService::clean($telefone),
                        'nom_responsavel' => null,
                    ];
                }
            }

            return $destinatarios;
        }

        $participantes = \App\Models\Participante::where('idt_evento', $this->eventoId)
            ->with([
                'pessoa.fichas' => function ($query) {
                    $query->where('idt_evento', $this->eventoId)
                        ->with(['fichaVem', 'fichaSGM', 'fichaEcc']);
                }
            ])
            ->get();

        foreach ($participantes as $p) {
            $pessoa = $p->pessoa;
            if (!$pessoa) {
                continue;
            }

            if ($this->tip_destinatario === 'P') {
                $telefone = $pessoa->tel_pessoa;
                if ($telefone) {
                    $destinatarios[] = [
                        'nom_destinatario' => $pessoa->nom_pessoa,
                        'tel_destinatario' => \App\Services\PhoneService::clean($telefone),
                        'nom_responsavel' => null,
                    ];
                }
            } else {
                $ficha = $pessoa->fichas->first();
                $respName = null;
                $respPhone = null;

                if ($ficha) {
                    if ($ficha->fichaVem) {
                        $fv = $ficha->fichaVem;
                        if (!empty($fv->tel_responsavel)) {
                            $respPhone = $fv->tel_responsavel;
                            $respName = $fv->nom_responsavel;
                        } elseif (!empty($fv->tel_mae)) {
                            $respPhone = $fv->tel_mae;
                            $respName = $fv->nom_mae;
                        } elseif (!empty($fv->tel_pai)) {
                            $respPhone = $fv->tel_pai;
                            $respName = $fv->nom_pai;
                        }
                    } elseif ($ficha->fichaSGM) {
                        $fs = $ficha->fichaSGM;
                        if (!empty($fs->tel_falar_com)) {
                            $respPhone = $fs->tel_falar_com;
                            $respName = $fs->nom_falar_com;
                        } elseif (!empty($fs->tel_mae)) {
                            $respPhone = $fs->tel_mae;
                            $respName = $fs->nom_mae;
                        } elseif (!empty($fs->tel_pai)) {
                            $respPhone = $fs->tel_pai;
                            $respName = $fs->nom_pai;
                        }
                    } elseif ($ficha->fichaEcc) {
                        $fe = $ficha->fichaEcc;
                        if (!empty($fe->tel_conjuge)) {
                            $respPhone = $fe->tel_conjuge;
                            $respName = $fe->nom_conjuge;
                        }
                    }
                }

                if ($respPhone) {
                    $destinatarios[] = [
                        'nom_destinatario' => $respName ?: 'Responsável',
                        'tel_destinatario' => \App\Services\PhoneService::clean($respPhone),
                        'nom_responsavel' => $pessoa->nom_pessoa, // Vincula o participante como a relação
                    ];
                }
            }
        }

        return $destinatarios;
    }
}; ?>

<div class="w-full max-w-5xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">
    {{-- Breadcrumbs --}}
    <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
        <ul>
            <li>
                <a href="{{ route('mensagens.index') }}" wire:navigate class="hover:text-primary">
                    Mensagens
                </a>
            </li>
            <li aria-current="page" class="font-semibold text-base-content">
                Nova Mensagem
            </li>
        </ul>
    </nav>

    {{-- Header --}}
    <header>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight">
            Configurar Nova Mensagem
        </h1>
        <p class="text-sm text-base-content/70 mt-1">
            Escolha o evento, defina o público e elabore um modelo com mensagens rotativas (Spintax) anti-bloqueio.
        </p>
    </header>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        {{-- Formulário --}}
        <section class="card bg-base-100 border border-base-300 shadow-xs xl:col-span-2" aria-label="Configuração da campanha">
            <form wire:submit="criarCampanha" class="card-body p-5 sm:p-6 gap-5">
                {{-- Evento --}}
                <x-ui.select
                    wire:model.live="eventoId"
                    label="Evento Associado"
                    placeholder="Selecione um evento..."
                    required
                >
                    @foreach ($this->eventos as $e)
                        <option value="{{ $e->idt_evento }}">
                            {{ $e->des_evento }} ({{ $e->movimento->des_sigla }})
                        </option>
                    @endforeach
                </x-ui.select>

                {{-- Público-Alvo --}}
                <fieldset class="fieldset w-full p-0">
                    <legend class="fieldset-legend text-sm font-semibold text-base-content py-1">
                        Público-Alvo <span class="text-error" aria-hidden="true">*</span>
                    </legend>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label
                            class="flex items-start gap-3 p-3.5 min-h-12 rounded-xl border cursor-pointer transition-colors focus-within:outline-2 focus-within:outline-primary {{ $tip_destinatario === 'P' ? 'border-primary bg-primary/10 ring-1 ring-primary/30' : 'border-base-300 bg-base-100 hover:border-primary/40' }}"
                        >
                            <input
                                type="radio"
                                name="tip_destinatario"
                                wire:model.live="tip_destinatario"
                                value="P"
                                class="radio radio-primary radio-sm mt-0.5 shrink-0"
                            />
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-base-content">Participantes</span>
                                <span class="block text-xs text-base-content/65 mt-0.5 leading-snug">
                                    Envia diretamente aos contatos dos confirmados no evento.
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex items-start gap-3 p-3.5 min-h-12 rounded-xl border cursor-pointer transition-colors focus-within:outline-2 focus-within:outline-primary {{ $tip_destinatario === 'R' ? 'border-primary bg-primary/10 ring-1 ring-primary/30' : 'border-base-300 bg-base-100 hover:border-primary/40' }}"
                        >
                            <input
                                type="radio"
                                name="tip_destinatario"
                                wire:model.live="tip_destinatario"
                                value="R"
                                class="radio radio-primary radio-sm mt-0.5 shrink-0"
                            />
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-base-content">Responsáveis</span>
                                <span class="block text-xs text-base-content/65 mt-0.5 leading-snug">
                                    Envia para os pais, contatos de emergência ou cônjuges obtidos nas fichas.
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex items-start gap-3 p-3.5 min-h-12 rounded-xl border cursor-pointer transition-colors focus-within:outline-2 focus-within:outline-primary {{ $tip_destinatario === 'T' ? 'border-primary bg-primary/10 ring-1 ring-primary/30' : 'border-base-300 bg-base-100 hover:border-primary/40' }}"
                        >
                            <input
                                type="radio"
                                name="tip_destinatario"
                                wire:model.live="tip_destinatario"
                                value="T"
                                class="radio radio-primary radio-sm mt-0.5 shrink-0"
                            />
                            <span class="min-w-0">
                                <span class="block text-sm font-bold text-base-content">Trabalhadores</span>
                                <span class="block text-xs text-base-content/65 mt-0.5 leading-snug">
                                    Envia diretamente aos contatos dos trabalhadores do evento.
                                </span>
                            </span>
                        </label>
                    </div>
                    @error('tip_destinatario')
                        <p role="alert" class="text-xs font-medium text-error mt-1">{{ $message }}</p>
                    @enderror
                </fieldset>

                {{-- Título da Campanha --}}
                <x-ui.input
                    wire:model="nom_campanha"
                    label="Título da Campanha (Fins de auditoria)"
                    placeholder="Ex: Aviso Importante - Camisetas"
                    maxlength="150"
                    required
                />

                {{-- Template da Mensagem --}}
                <x-ui.textarea
                    wire:model.live="txt_mensagem"
                    label="Mensagem (Template)"
                    rows="6"
                    placeholder="Digite a mensagem..."
                    required
                />

                <div role="note" class="alert alert-info alert-soft items-start border border-info/25 text-xs">
                    <x-heroicon-o-information-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                    <div class="space-y-1.5 min-w-0">
                        <p class="font-bold">Placeholders &amp; Spintax Disponíveis:</p>
                        <ul class="list-disc pl-4 space-y-1">
                            <li><strong>{nome}</strong>: Nome do destinatário da mensagem.</li>
                            <li><strong>{apelido}</strong>: Apelido do participante.</li>
                            <li><strong>{evento}</strong>: Nome descritivo do evento.</li>
                            @if ($tip_destinatario === 'R')
                                <li><strong>{participante}</strong>: Nome do participante vinculado a este responsável.</li>
                            @endif
                            <li><strong>{Opção1|Opção2|Opção3}</strong>: Escolhe aleatoriamente uma das opções separadas por barras. Excelente para variar a saudação inicial (ex: <code class="bg-base-100/70 px-1 py-0.5 rounded font-mono">{Olá|Oi|Tudo bem?}</code>) e evitar bloqueios de spam.</li>
                        </ul>
                    </div>
                </div>

                {{-- Contador e Submit --}}
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 border-t border-base-300/80 pt-5">
                    <div class="text-sm" aria-live="polite">
                        <span class="text-base-content/65">Destinatários estimados:</span>
                        <span class="font-extrabold text-base-content tabular-nums ml-1">
                            {{ count($this->destinatariosEstimados) }} contatos válidos
                        </span>
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2"
                    >
                        <span wire:loading wire:target="criarCampanha" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                        <x-heroicon-o-paper-airplane wire:loading.remove wire:target="criarCampanha" class="size-5" aria-hidden="true" />
                        <span>Criar e Iniciar Envios</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Preview Panel --}}
        <aside class="space-y-3 xl:sticky xl:top-6" aria-labelledby="heading-previa">
            <div class="flex justify-between items-center gap-2">
                <h2 id="heading-previa" class="text-base font-extrabold text-base-content">
                    Prévia do Envio
                </h2>
                @if (str_contains($txt_mensagem, '|'))
                    <button
                        type="button"
                        wire:click="girarPrevia"
                        class="btn btn-ghost btn-sm min-h-11 text-primary font-bold gap-1.5"
                    >
                        <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                        <span>Girar Spintax</span>
                    </button>
                @endif
            </div>

            <div class="card bg-base-200 border border-base-300 shadow-xs overflow-hidden">
                {{-- Mockup Top Bar WhatsApp --}}
                <div class="bg-success text-success-content px-4 py-3 flex items-center gap-3">
                    <div class="avatar avatar-placeholder shrink-0">
                        <div class="bg-base-100/85 text-success w-8 rounded-full text-xs font-black">
                            <span>W</span>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-xs leading-tight">WhatsApp Preview</p>
                        <p class="text-[11px] opacity-80 leading-tight">online</p>
                    </div>
                </div>

                {{-- Chat Balloon Area --}}
                <div class="p-4 min-h-56 max-h-72 overflow-y-auto bg-base-200" aria-live="polite">
                    <div class="max-w-[90%] bg-base-100 text-base-content p-3.5 rounded-2xl rounded-tl-xs shadow-xs text-xs border border-base-300 leading-relaxed whitespace-pre-wrap break-words">
                        {{ $this->previewText }}
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
