<?php

use App\Models\Mensagem;
use App\Models\MensagemEnvio;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.mobile')] #[Title('Detalhes do Envio')] class extends Component {
    use WithPagination;

    public Mensagem $mensagem;
    public string $filter = 'all'; // all, pending, sent
    public string $search = '';

    public function mount(Mensagem $mensagem): void
    {
        $this->mensagem = $mensagem->load(['evento.movimento', 'usuario']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function marcarComoEnviado(int $envioId): void
    {
        $envio = MensagemEnvio::findOrFail($envioId);
        $envio->update([
            'ind_enviado' => true,
            'dat_envio' => now(),
        ]);

        $this->dispatch('notify', message: "Status de {$envio->nom_destinatario} atualizado!");
        $this->dispatch('toast', message: "Status de {$envio->nom_destinatario} atualizado!", variant: 'success');
    }

    public function resetarEnvio(int $envioId): void
    {
        $envio = MensagemEnvio::findOrFail($envioId);
        $envio->update([
            'ind_enviado' => false,
            'dat_envio' => null,
        ]);

        $this->dispatch('notify', message: "Envio de {$envio->nom_destinatario} resetado para pendente.");
        $this->dispatch('toast', message: "Envio de {$envio->nom_destinatario} resetado para pendente.", variant: 'info');
    }

    public function dispararProximoPendente(): void
    {
        $proximo = $this->mensagem->envios()
            ->where('ind_enviado', false)
            ->first();

        if (!$proximo) {
            $this->dispatch('notify', message: 'Parabéns! Todos os contatos desta campanha já foram enviados.', variant: 'success');
            $this->dispatch('toast', message: 'Parabéns! Todos os contatos desta campanha já foram enviados.', variant: 'success');
            return;
        }

        // Gera a URL do WhatsApp Web
        $url = $this->gerarUrlWhatsapp($proximo);

        // Marca como enviado
        $proximo->update([
            'ind_enviado' => true,
            'dat_envio' => now(),
        ]);

        // Dispara o evento de abertura no navegador
        $this->dispatch('abrir-whatsapp', url: $url);
        $this->dispatch('notify', message: "Abrindo chat de {$proximo->nom_destinatario}...");
        $this->dispatch('toast', message: "Abrindo chat de {$proximo->nom_destinatario}...", variant: 'info');
    }

    public function gerarUrlWhatsapp(MensagemEnvio $envio): string
    {
        $data = [
            'nome' => $envio->nom_destinatario,
            'apelido' => $envio->nom_destinatario,
            'evento' => $this->mensagem->evento->des_evento,
            'participante' => $envio->nom_responsavel ?: '',
            'responsavel_nome' => $envio->nom_responsavel ? $envio->nom_destinatario : '',
        ];

        // Formata dinamicamente aplicando placeholders e Spintax
        $textoFormatado = Mensagem::formatar($this->mensagem->txt_mensagem, $data);

        // Limpa e prepara o número do telefone com DDI 55
        $phone = \App\Services\PhoneService::clean($envio->tel_destinatario);
        if ($phone && !str_starts_with($phone, '55')) {
            $phone = '55' . $phone;
        }

        return "https://wa.me/{$phone}?text=" . rawurlencode($textoFormatado);
    }

    public function with(): array
    {
        $envios = $this->mensagem->envios()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nom_destinatario', 'like', '%' . $this->search . '%')
                        ->orWhere('nom_responsavel', 'like', '%' . $this->search . '%')
                        ->orWhere('tel_destinatario', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filter === 'pending', function ($query) {
                $query->where('ind_enviado', false);
            })
            ->when($this->filter === 'sent', function ($query) {
                $query->where('ind_enviado', true);
            })
            ->orderBy('nom_destinatario', 'asc')
            ->paginate(15);

        $totais = $this->mensagem->envios()
            ->selectRaw('count(*) as total, sum(case when ind_enviado = 1 then 1 else 0 end) as enviados')
            ->first();

        return [
            'envios' => $envios,
            'sucesso_count' => $totais->enviados ?? 0,
            'total_count' => $totais->total ?? 0,
        ];
    }
}; ?>

<div
    class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6"
    x-data="{
        init() {
            $wire.on('abrir-whatsapp', (event) => {
                window.open(event.url, '_blank');
            });
        }
    }"
>
    {{-- Breadcrumbs --}}
    <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
        <ul>
            <li>
                <a href="{{ route('mensagens.index') }}" wire:navigate class="hover:text-primary">
                    Mensagens
                </a>
            </li>
            <li aria-current="page" class="font-semibold text-base-content">
                Detalhes do Envio
            </li>
        </ul>
    </nav>

    {{-- Resumo da Campanha --}}
    @php
        $percent = $total_count > 0 ? ($sucesso_count / $total_count) * 100 : 0;
        $percentRounded = (int) round($percent);
    @endphp
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
        <section class="card bg-base-100 border border-base-300 shadow-xs xl:col-span-2" aria-labelledby="heading-campanha">
            <div class="card-body p-5 sm:p-6 gap-4">
                <div>
                    <h1 id="heading-campanha" class="text-xl sm:text-2xl font-extrabold text-base-content tracking-tight">
                        {{ $mensagem->nom_campanha }}
                    </h1>
                    <p class="text-sm text-base-content/70 mt-1">
                        Evento: <strong class="text-base-content">{{ $mensagem->evento->des_evento }}</strong>
                    </p>
                </div>

                <div class="divider my-0"></div>

                <div>
                    <span class="text-[11px] font-bold text-base-content/60 uppercase tracking-wider">
                        Mensagem Base (Template)
                    </span>
                    <div class="mt-1.5 bg-base-200 border border-base-300 p-3.5 rounded-xl text-xs leading-relaxed text-base-content whitespace-pre-wrap break-words">{{ $mensagem->txt_mensagem }}</div>
                </div>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-base-content/70">
                    <div class="flex items-center gap-1.5">
                        <span>Público-alvo:</span>
                        @if ($mensagem->tip_destinatario === 'P')
                            <span class="badge badge-info badge-soft badge-sm font-bold">Participantes</span>
                        @elseif ($mensagem->tip_destinatario === 'R')
                            <span class="badge badge-primary badge-soft badge-sm font-bold">Responsáveis</span>
                        @elseif ($mensagem->tip_destinatario === 'T')
                            <span class="badge badge-warning badge-soft badge-sm font-bold">Trabalhadores</span>
                        @endif
                    </div>
                    <div>
                        Criado por: <strong class="text-base-content">{{ $mensagem->usuario->name }}</strong>
                    </div>
                    <div>
                        Criado em: <strong class="text-base-content tabular-nums">{{ $mensagem->created_at->format('d/m/Y H:i') }}</strong>
                    </div>
                </div>
            </div>
        </section>

        {{-- Progresso & Ação Rápida --}}
        <section class="card bg-base-100 border border-base-300 shadow-xs" aria-labelledby="heading-progresso">
            <div class="card-body p-5 sm:p-6 justify-between gap-5">
                <div class="space-y-4">
                    <h2 id="heading-progresso" class="text-base font-extrabold text-base-content">
                        Progresso dos Disparos
                    </h2>

                    <div class="flex items-baseline justify-between gap-2" aria-live="polite">
                        <span class="text-3xl font-black text-base-content tabular-nums">
                            {{ $sucesso_count }} <span class="text-sm font-normal text-base-content/65">/ {{ $total_count }} enviados</span>
                        </span>
                        <span class="text-sm font-bold text-base-content/70 tabular-nums">
                            {{ $percentRounded }}%
                        </span>
                    </div>

                    <progress
                        class="progress {{ $percentRounded === 100 ? 'progress-success' : 'progress-primary' }} w-full h-2.5"
                        value="{{ $percentRounded }}"
                        max="100"
                        aria-label="Progresso dos disparos: {{ $percentRounded }}%"
                    ></progress>
                </div>

                @if ($sucesso_count < $total_count)
                    <button
                        type="button"
                        wire:click="dispararProximoPendente"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 w-full font-bold gap-2"
                    >
                        <span wire:loading wire:target="dispararProximoPendente" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                        <x-heroicon-o-paper-airplane wire:loading.remove wire:target="dispararProximoPendente" class="size-5" aria-hidden="true" />
                        <span>Enviar Próximo Pendente</span>
                    </button>
                @else
                    <div role="status" class="alert alert-success alert-soft border border-success/30 text-xs font-bold justify-center">
                        <x-heroicon-s-check-circle class="size-4 shrink-0" aria-hidden="true" />
                        <span>Todos os envios foram finalizados!</span>
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- Lista de Envios (Destinatários) --}}
    <section class="space-y-4" aria-labelledby="heading-destinatarios">
        <div class="flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3.5">
            <h2 id="heading-destinatarios" class="text-lg sm:text-xl font-extrabold text-base-content">
                Destinatários
            </h2>

            <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto items-stretch sm:items-center">
                {{-- Filtro de Status --}}
                <select
                    wire:model.live="filter"
                    aria-label="Filtrar destinatários por status"
                    class="select w-full sm:w-44 min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                >
                    <option value="all">Todos</option>
                    <option value="pending">Pendentes</option>
                    <option value="sent">Enviados</option>
                </select>

                {{-- Busca --}}
                <label class="input w-full sm:w-64 min-h-12 bg-base-100 border-base-300 focus-within:border-primary focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary/40 flex items-center gap-2">
                    <x-heroicon-o-magnifying-glass class="size-5 text-base-content/50 shrink-0" aria-hidden="true" />
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar contato..."
                        aria-label="Buscar contato"
                        class="grow text-base sm:text-sm min-w-0"
                    />
                </label>
            </div>
        </div>

        {{-- Lista Mobile (Cards — zero scroll horizontal) --}}
        <div class="md:hidden space-y-3" aria-live="polite">
            @forelse ($envios as $envio)
                <article
                    wire:key="envio-mobile-{{ $envio->idt_mensagem_envio }}"
                    class="card bg-base-100 border border-base-300 shadow-xs p-4 space-y-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-base-content truncate">
                                {{ $envio->nom_destinatario }}
                            </p>
                            <p class="text-xs text-base-content/70 font-mono tabular-nums mt-0.5">
                                {{ \App\Services\PhoneService::format($envio->tel_destinatario) }}
                            </p>
                        </div>

                        @if ($envio->ind_enviado)
                            <span class="badge badge-success badge-soft badge-sm font-bold gap-1 shrink-0">
                                <x-heroicon-s-check-circle class="size-3.5" aria-hidden="true" />
                                Enviado
                            </span>
                        @else
                            <span class="badge badge-warning badge-soft badge-sm font-bold gap-1 shrink-0">
                                <x-heroicon-s-clock class="size-3.5" aria-hidden="true" />
                                Pendente
                            </span>
                        @endif
                    </div>

                    @if ($mensagem->tip_destinatario === 'R')
                        <p class="text-xs text-base-content/70">
                            Participante: <strong class="text-base-content">{{ $envio->nom_responsavel ?: '—' }}</strong>
                        </p>
                    @endif

                    @if ($envio->dat_envio)
                        <p class="text-[11px] text-base-content/60 tabular-nums">
                            Último clique: {{ $envio->dat_envio->format('d/m/Y H:i:s') }}
                        </p>
                    @endif

                    <div class="flex items-center gap-2 pt-2 border-t border-base-300/70">
                        <a
                            href="{{ $this->gerarUrlWhatsapp($envio) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            wire:click="marcarComoEnviado({{ $envio->idt_mensagem_envio }})"
                            class="btn btn-success btn-soft min-h-12 flex-1 font-bold gap-2"
                        >
                            <x-heroicon-o-chat-bubble-left class="size-5" aria-hidden="true" />
                            <span>WhatsApp</span>
                        </a>

                        @if ($envio->ind_enviado)
                            <button
                                type="button"
                                wire:click="resetarEnvio({{ $envio->idt_mensagem_envio }})"
                                class="btn btn-ghost min-h-12 min-w-12 border border-base-300"
                                title="Marcar como Pendente"
                                aria-label="Marcar {{ $envio->nom_destinatario }} como pendente"
                            >
                                <x-heroicon-o-arrow-path class="size-5" aria-hidden="true" />
                            </button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="card bg-base-100 border border-dashed border-base-300 p-8 text-center text-sm text-base-content/60">
                    Nenhum destinatário encontrado com os filtros atuais.
                </div>
            @endforelse
        </div>

        {{-- Tabela Desktop (>= md) --}}
        <div class="hidden md:block card bg-base-100 border border-base-300 shadow-xs overflow-hidden" aria-live="polite">
            <div class="overflow-x-auto">
                <table class="table table-zebra">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-base-content/60">
                            <th>Destinatário</th>
                            <th>Telefone</th>
                            @if ($mensagem->tip_destinatario === 'R')
                                <th>Participante Associado</th>
                            @endif
                            <th>Status</th>
                            <th>Último Clique</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($envios as $envio)
                            <tr wire:key="envio-{{ $envio->idt_mensagem_envio }}">
                                {{-- Nome --}}
                                <td class="font-bold text-base-content">
                                    {{ $envio->nom_destinatario }}
                                </td>

                                {{-- Telefone --}}
                                <td class="text-base-content/75 font-mono text-sm tabular-nums">
                                    {{ \App\Services\PhoneService::format($envio->tel_destinatario) }}
                                </td>

                                {{-- Vínculo (Participante) --}}
                                @if ($mensagem->tip_destinatario === 'R')
                                    <td class="text-sm text-base-content/85">
                                        {{ $envio->nom_responsavel ?: '—' }}
                                    </td>
                                @endif

                                {{-- Status --}}
                                <td>
                                    @if ($envio->ind_enviado)
                                        <span class="badge badge-success badge-soft badge-sm font-bold gap-1">
                                            <x-heroicon-s-check-circle class="size-3.5" aria-hidden="true" />
                                            Enviado
                                        </span>
                                    @else
                                        <span class="badge badge-warning badge-soft badge-sm font-bold gap-1">
                                            <x-heroicon-s-clock class="size-3.5" aria-hidden="true" />
                                            Pendente
                                        </span>
                                    @endif
                                </td>

                                {{-- Data de Envio --}}
                                <td class="text-base-content/65 text-sm tabular-nums">
                                    {{ $envio->dat_envio ? $envio->dat_envio->format('d/m/Y H:i:s') : '—' }}
                                </td>

                                {{-- Ações --}}
                                <td>
                                    <div class="flex justify-end items-center gap-2">
                                        <a
                                            href="{{ $this->gerarUrlWhatsapp($envio) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            wire:click="marcarComoEnviado({{ $envio->idt_mensagem_envio }})"
                                            class="btn btn-success btn-soft btn-square min-h-12 min-w-12"
                                            title="Disparar no WhatsApp"
                                            aria-label="Disparar no WhatsApp para {{ $envio->nom_destinatario }}"
                                        >
                                            <x-heroicon-o-chat-bubble-left class="size-5" aria-hidden="true" />
                                        </a>

                                        @if ($envio->ind_enviado)
                                            <button
                                                type="button"
                                                wire:click="resetarEnvio({{ $envio->idt_mensagem_envio }})"
                                                class="btn btn-ghost btn-square min-h-12 min-w-12"
                                                title="Marcar como Pendente"
                                                aria-label="Marcar {{ $envio->nom_destinatario }} como pendente"
                                            >
                                                <x-heroicon-o-arrow-path class="size-5" aria-hidden="true" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $mensagem->tip_destinatario === 'R' ? 6 : 5 }}" class="text-center py-10 text-base-content/60">
                                    Nenhum destinatário encontrado com os filtros atuais.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $envios->links(data: ['scrollTo' => false]) }}
        </div>
    </section>
</div>
