<?php

use Livewire\Volt\Component;

new class extends Component {
    public ?int $idtEvento = null;
    public bool $openModal = false;

    public function mount(?int $idtEvento = null): void
    {
        if ($idtEvento) {
            $this->idtEvento = $idtEvento;
        }

        $user = auth()->user();
        if ($user && $user->autorizaVisit() && !$user->isAdmin() && !$user->isDirig()) {
            if (!$this->idtEvento) {
                $route = request()->route();
                $fichaId = $route?->parameter('vem') ?? $route?->parameter('ecc') ?? $route?->parameter('sgm') ?? $route?->parameter('ficha');
                $eventoParam = $route?->parameter('evento');

                if ($eventoParam) {
                    $this->idtEvento = is_numeric($eventoParam) ? (int) $eventoParam : $eventoParam->idt_evento;
                } elseif ($fichaId) {
                    $ficha = is_numeric($fichaId) ? \App\Models\Ficha::find($fichaId) : $fichaId;
                    $this->idtEvento = $ficha?->idt_evento;
                } else {
                    $this->idtEvento = \App\Models\Trabalhador::where('idt_pessoa', $user->pessoa?->idt_pessoa)
                        ->whereHas('equipe', function ($q) {
                            $q->whereRaw('LOWER(des_grupo) LIKE ?', ['%visita%']);
                        })->latest('idt_trabalhador')->value('idt_evento');
                }
            }

            if (!$user->hasAceitouTermoVisitacao($this->idtEvento)) {
                $this->openModal = true;
            }
        }
    }

    public function aceitar(): void
    {
        $user = auth()->user();
        if ($user) {
            $user->registrarAceiteTermoVisitacao($this->idtEvento, request()->ip());
            $this->openModal = false;
            $this->dispatch('notify', message: 'Termo de Confidencialidade aceito com sucesso.', type: 'sucesso');
            $this->dispatch('toast', message: 'Termo de Confidencialidade aceito com sucesso.', variant: 'success');
        }
    }

    public function recusar()
    {
        return redirect()->route('minhas-fichas.index');
    }
}; ?>

<div>
    @if ($openModal)
        {{-- Modal obrigatório LGPD (não dispensável pelo backdrop ou ESC) --}}
        <div
            class="modal modal-open modal-bottom sm:modal-middle z-[999] bg-neutral/70 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="termo-visitacao-title"
            aria-describedby="termo-visitacao-desc"
        >
            <div class="modal-box w-full sm:max-w-2xl bg-base-100 border border-base-300 shadow-2xl rounded-t-3xl sm:rounded-2xl p-6 sm:p-8 space-y-5 max-h-[90dvh] flex flex-col">
                {{-- Header --}}
                <header class="flex items-start sm:items-center gap-3.5 border-b border-base-300/80 pb-4 shrink-0">
                    <div class="flex items-center justify-center size-12 rounded-2xl bg-warning/15 text-warning shrink-0">
                        <x-heroicon-o-shield-check class="size-6" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <h2 id="termo-visitacao-title" class="text-lg sm:text-xl font-extrabold text-base-content leading-snug">
                            Termo de Confidencialidade e Proteção de Dados (LGPD)
                        </h2>
                        <p class="text-xs font-medium text-base-content/60 mt-0.5">
                            Acesso restrito à Equipe de Visitação
                        </p>
                    </div>
                </header>

                {{-- Corpo do Termo --}}
                <div
                    id="termo-visitacao-desc"
                    class="space-y-4 text-sm text-base-content/80 leading-relaxed bg-base-200/70 p-4 sm:p-5 rounded-xl border border-base-300 overflow-y-auto flex-1 max-h-72"
                >
                    <p class="font-medium text-base-content">
                        Declaro, para os devidos fins de conformidade com a <strong>Lei Geral de Proteção de Dados (Lei nº 13.709/2018)</strong>, que acessarei e utilizarei as informações pessoais, de contato e de saúde contidas nas fichas de inscrição <strong>ESTREITAMENTE PARA FINS DE CONSULTA, CONTATO E ACOMPANHAMENTO DA VISITAÇÃO</strong> dos candidatos do Encontro.
                    </p>
                    <p>
                        Comprometo-me a manter total sigilo e confidencialidade sobre todos os dados acessados, declarando que <strong>não irei copiar, armazenar externamente, compartilhar, divulgar ou utilizar estas informações para qualquer outra finalidade</strong> alheia ao serviço de visitação do movimento.
                    </p>
                    <p class="text-xs text-base-content/60 border-t border-base-300 pt-3">
                        • Este aceite será registrado especificamente para a equipe de visitação deste evento, contendo seu usuário, data/hora e IP para fins de auditoria e segurança jurídica.
                    </p>
                </div>

                {{-- Ações --}}
                <div class="flex flex-col-reverse sm:flex-row gap-3 justify-end pt-2 shrink-0">
                    <button
                        type="button"
                        wire:click="recusar"
                        class="btn btn-outline min-h-12 w-full sm:w-auto font-semibold"
                    >
                        Negar e Voltar
                    </button>
                    <button
                        type="button"
                        wire:click="aceitar"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2"
                    >
                        <x-heroicon-o-check class="size-5" aria-hidden="true" />
                        <span>Confirmar e Continuar</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
