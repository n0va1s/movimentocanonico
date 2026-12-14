<x-layouts.mobile :title="__('Painel')">
    <div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- ══════════════════════════════════════════════════════════════════
             HERO MOBILE-FIRST: Saudação + KPI de Comunidade + Ações Rápidas
             ══════════════════════════════════════════════════════════════════ --}}
        <section
            aria-label="Resumo da comunidade"
            class="card bg-gradient-to-br from-primary to-violet-600 text-primary-content shadow-sm overflow-hidden"
        >
            <div class="card-body p-5 sm:p-6 gap-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-widest opacity-80">
                            Sua Comunidade
                        </p>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-0.5 truncate">
                            Olá, {{ Auth::user()->name }}!
                        </h1>
                        <p class="text-sm opacity-90 mt-1">
                            Essa é a força da sua comunidade
                        </p>
                    </div>

                    {{-- Destaque Pessoas Evangelizadas --}}
                    <div class="flex items-center gap-3.5 px-4 py-3 rounded-2xl bg-base-100/15 backdrop-blur-xs border border-white/15 shrink-0">
                        <div class="flex items-center justify-center size-11 rounded-xl bg-white/20 shrink-0">
                            <x-heroicon-s-users class="size-6" aria-hidden="true" />
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider opacity-85">
                                Pessoas Evangelizadas
                            </p>
                            <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none mt-1">
                                {{ number_format($qtdParticipantesCadastrados, 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Barra de Ações Rápidas (Touch Targets >= 48px) --}}
                <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5">
                    <button
                        type="button"
                        onclick="document.getElementById('sheet-mercadinho').showModal()"
                        class="btn min-h-12 bg-base-100 text-primary hover:bg-base-200 border-0 shadow-xs font-bold gap-2 w-full sm:w-auto"
                    >
                        <x-heroicon-o-banknotes class="size-5 text-success" aria-hidden="true" />
                        <span>Consultar Saldo</span>
                    </button>

                    <div class="grid grid-cols-2 sm:flex gap-2.5">
                        <a
                            href="{{ route('eventos.index') }}"
                            wire:navigate
                            class="btn min-h-12 bg-white/15 hover:bg-white/25 text-current border border-white/20 font-semibold gap-2"
                        >
                            <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                            <span>Eventos</span>
                        </a>

                        <a
                            href="{{ route('timeline.index') }}"
                            wire:navigate
                            class="btn min-h-12 bg-white/15 hover:bg-white/25 text-current border border-white/20 font-semibold gap-2"
                        >
                            <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
                            <span>Minha Aura</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══════════════════════════════════════════════════════════════════
             GRID PRINCIPAL (Aniversariantes + Líderes de Aura)
             ══════════════════════════════════════════════════════════════════ --}}
        <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">

            {{-- 🎂 ANIVERSARIANTES DA SEMANA --}}
            <section
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
                aria-labelledby="heading-aniversariantes"
            >
                <header class="px-5 py-4 border-b border-base-300/80 flex items-center justify-between gap-3">
                    <h2 id="heading-aniversariantes" class="text-base font-extrabold text-base-content flex items-center gap-2.5">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-accent/15 text-pink-600 dark:text-accent shrink-0">
                            <x-heroicon-o-cake class="size-5" aria-hidden="true" />
                        </span>
                        Aniversariantes da Semana
                    </h2>
                    <span class="badge badge-accent badge-soft font-bold tabular-nums">
                        {{ $aniversariantes->count() }}
                    </span>
                </header>

                <div class="p-3 sm:p-4">
                    @if ($aniversariantes->isEmpty())
                        <div class="py-10 px-4 text-center">
                            <div class="inline-flex items-center justify-center size-12 rounded-2xl bg-base-200 text-base-content/40 mb-3">
                                <x-heroicon-o-cake class="size-6" aria-hidden="true" />
                            </div>
                            <p class="text-sm font-medium text-base-content/60">
                                Nenhum aniversariante nesta semana.
                            </p>
                        </div>
                    @else
                        <ul class="list max-h-[42vh] overflow-y-auto pr-1" role="list">
                            @foreach ($aniversariantes as $pessoa)
                                @php
                                    $isHoje = $pessoa->dat_nascimento->day === now()->day && $pessoa->dat_nascimento->month === now()->month;
                                    $dia = $pessoa->dat_nascimento->format('d');
                                    $mesAbrev = $pessoa->dat_nascimento->translatedFormat('M');
                                    $iniciais = collect(explode(' ', $pessoa->nom_pessoa))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->implode('');
                                @endphp
                                <li class="list-row items-center px-3 py-3 rounded-xl {{ $isHoje ? 'bg-accent/12 border border-accent/30' : '' }}">
                                    {{-- Avatar --}}
                                    @if ($pessoa->foto && $pessoa->foto->med_foto)
                                        <div class="avatar">
                                            <div class="w-11 rounded-full ring-2 {{ $isHoje ? 'ring-accent ring-offset-2 ring-offset-base-100' : 'ring-base-300' }}">
                                                <img
                                                    src="{{ asset('storage/' . $pessoa->foto->med_foto) }}"
                                                    alt="{{ $pessoa->nom_pessoa }}"
                                                    loading="lazy"
                                                />
                                            </div>
                                        </div>
                                    @else
                                        <div class="avatar avatar-placeholder">
                                            <div class="w-11 rounded-full text-xs font-extrabold {{ $isHoje ? 'bg-accent text-accent-content ring-2 ring-accent/50 ring-offset-2 ring-offset-base-100' : 'bg-primary/15 text-primary' }}">
                                                <span>{{ $iniciais }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Info --}}
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-base-content truncate">
                                            {{ $pessoa->nom_apelido ?? $pessoa->nom_pessoa }}
                                        </p>
                                        <p class="text-xs text-base-content/60">
                                            {{ $dia }} de {{ $pessoa->dat_nascimento->translatedFormat('F') }}
                                        </p>
                                    </div>

                                    {{-- Data / Badge Hoje --}}
                                    @if ($isHoje)
                                        <span class="badge badge-accent badge-sm font-bold gap-1 shrink-0">
                                            <x-heroicon-s-sparkles class="size-3.5" aria-hidden="true" />
                                            Hoje
                                        </span>
                                    @else
                                        <span class="badge badge-ghost badge-sm font-mono tabular-nums shrink-0">
                                            {{ $dia }}/{{ $mesAbrev }}
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            {{-- 🏆 LÍDERES DE AURA (TOP 10) --}}
            <section
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
                aria-labelledby="heading-lideres"
            >
                <header class="px-5 py-4 border-b border-base-300/80 flex items-center justify-between gap-3">
                    <h2 id="heading-lideres" class="text-base font-extrabold text-base-content flex items-center gap-2.5">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-warning/15 text-warning shrink-0">
                            <x-heroicon-o-trophy class="size-5" aria-hidden="true" />
                        </span>
                        Líderes de Aura
                    </h2>
                    <span class="badge badge-warning badge-soft font-bold tabular-nums">
                        Top {{ $lideresAura->count() }}
                    </span>
                </header>

                <div class="p-3 sm:p-4">
                    @if ($lideresAura->isEmpty())
                        <div class="py-10 px-4 text-center">
                            <div class="inline-flex items-center justify-center size-12 rounded-2xl bg-base-200 text-base-content/40 mb-3">
                                <x-heroicon-o-trophy class="size-6" aria-hidden="true" />
                            </div>
                            <p class="text-sm font-medium text-base-content/60">
                                Nenhum líder com pontuação registrada.
                            </p>
                        </div>
                    @else
                        <ol class="space-y-1.5 max-h-[42vh] overflow-y-auto pr-1" role="list">
                            @foreach ($lideresAura as $index => $lider)
                                @php
                                    $posicao = $index + 1;
                                    $medalhas = [1 => '🥇', 2 => '🥈', 3 => '🥉'];
                                    $medalha = $medalhas[$posicao] ?? null;
                                    $isPodio = $posicao <= 3;
                                    $iniciais = collect(explode(' ', $lider->nom_pessoa))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->implode('');
                                @endphp
                                <li class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-colors {{ $isPodio ? 'bg-warning/10 border border-warning/25' : 'hover:bg-base-200/70' }}">
                                    {{-- Posição --}}
                                    <div class="size-8 shrink-0 flex items-center justify-center rounded-lg text-sm font-black {{ $isPodio ? 'bg-warning text-warning-content' : 'bg-base-200 text-base-content/60' }}">
                                        @if ($medalha)
                                            <span class="text-base" aria-label="Posição {{ $posicao }}">{{ $medalha }}</span>
                                        @else
                                            {{ $posicao }}
                                        @endif
                                    </div>

                                    {{-- Avatar --}}
                                    @if ($lider->foto && $lider->foto->med_foto)
                                        <div class="avatar shrink-0">
                                            <div class="w-9 rounded-full ring-2 {{ $isPodio ? 'ring-warning/60' : 'ring-base-300' }}">
                                                <img
                                                    src="{{ asset('storage/' . $lider->foto->med_foto) }}"
                                                    alt="{{ $lider->nom_pessoa }}"
                                                    loading="lazy"
                                                />
                                            </div>
                                        </div>
                                    @else
                                        <div class="avatar avatar-placeholder shrink-0">
                                            <div class="w-9 rounded-full text-xs font-extrabold {{ $isPodio ? 'bg-warning/20 text-warning-content dark:text-warning' : 'bg-primary/15 text-primary' }}">
                                                <span>{{ $iniciais }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Nome --}}
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-bold text-base-content truncate">
                                            {{ $lider->nom_apelido ?? $lider->nom_pessoa }}
                                        </p>
                                    </div>

                                    {{-- Pontuação --}}
                                    <div class="flex items-center gap-1 shrink-0">
                                        <x-heroicon-s-star class="size-4 {{ $isPodio ? 'text-warning' : 'text-base-content/40' }}" aria-hidden="true" />
                                        <span class="text-sm font-black tabular-nums {{ $isPodio ? 'text-base-content' : 'text-base-content/80' }}">
                                            {{ number_format($lider->qtd_pontos_total, 0, '', '.') }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-base-content/50">pts</span>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </section>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════
             SEGUNDA FILEIRA (Próximos Eventos + Entre em Contato)
             ══════════════════════════════════════════════════════════════════ --}}
        <div class="grid gap-5 sm:gap-6 lg:grid-cols-2">

            {{-- 📅 PRÓXIMOS EVENTOS --}}
            <section
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
                aria-labelledby="heading-eventos"
            >
                <header class="px-5 py-4 border-b border-base-300/80 flex items-center justify-between gap-3">
                    <h2 id="heading-eventos" class="text-base font-extrabold text-base-content flex items-center gap-2.5">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-info/15 text-info shrink-0">
                            <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                        </span>
                        Próximos Eventos
                    </h2>
                    <a
                        href="{{ route('eventos.index') }}"
                        wire:navigate
                        class="btn btn-ghost btn-sm min-h-11 text-primary font-bold"
                        aria-label="Ver todos os eventos"
                    >
                        Ver todos
                    </a>
                </header>

                <div class="p-3 sm:p-4">
                    @if ($proximoseventos->isEmpty())
                        <div class="py-10 px-4 text-center">
                            <div class="inline-flex items-center justify-center size-12 rounded-2xl bg-base-200 text-base-content/40 mb-3">
                                <x-heroicon-o-calendar class="size-6" aria-hidden="true" />
                            </div>
                            <p class="text-sm font-medium text-base-content/60">
                                Nenhum evento agendado.
                            </p>
                        </div>
                    @else
                        <ul class="list" role="list">
                            @foreach ($proximoseventos as $evento)
                                <li class="list-row items-center px-2 py-3 hover:bg-base-200/60 rounded-xl transition-colors">
                                    {{-- Bloco de data --}}
                                    <div class="shrink-0 w-12 h-12 bg-primary/10 text-primary rounded-xl flex flex-col items-center justify-center border border-primary/20">
                                        <span class="text-sm font-extrabold leading-none tabular-nums">
                                            {{ $evento->dat_inicio->format('d') }}
                                        </span>
                                        <span class="text-[10px] uppercase font-black mt-0.5">
                                            {{ $evento->dat_inicio->translatedFormat('M') }}
                                        </span>
                                    </div>

                                    {{-- Título + Movimento --}}
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-base-content truncate">
                                            {{ $evento->des_evento }}
                                        </h3>
                                        <div class="mt-1 flex items-center gap-2">
                                            <x-badge-movimento :sigla="$evento->movimento?->des_sigla" size="xs" />
                                        </div>
                                    </div>

                                    {{-- Ação (Touch Target >= 48px) --}}
                                    <a
                                        href="{{ route('eventos.index') }}"
                                        wire:navigate
                                        class="btn btn-ghost btn-circle min-h-12 min-w-12 text-base-content/50 hover:text-primary"
                                        aria-label="Ver evento {{ $evento->des_evento }}"
                                    >
                                        <x-heroicon-o-chevron-right class="size-5" aria-hidden="true" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            {{-- ✉️ ENTRE EM CONTATO --}}
            <section
                class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden"
                aria-labelledby="heading-contato"
            >
                <header class="px-5 py-4 border-b border-base-300/80 flex items-center justify-between gap-3">
                    <h2 id="heading-contato" class="text-base font-extrabold text-base-content flex items-center gap-2.5">
                        <span class="flex items-center justify-center size-9 rounded-xl bg-primary/15 text-primary shrink-0">
                            <x-heroicon-o-envelope class="size-5" aria-hidden="true" />
                        </span>
                        Entre em Contato
                    </h2>
                </header>

                <div class="card-body p-5 gap-4">
                    <p class="text-sm text-base-content/70">
                        Escolha o movimento com o qual deseja se comunicar, preencha seus dados e envie sua mensagem.
                    </p>

                    <form action="{{ route('home.contato') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <x-ui.input
                            name="nom_contato"
                            label="Nome"
                            placeholder="Seu nome completo"
                            autocomplete="name"
                            required
                        />

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <x-ui.input
                                name="tel_contato"
                                label="Telefone"
                                type="tel"
                                placeholder="(00) 00000-0000"
                                autocomplete="tel"
                                required
                            />
                            <x-ui.input
                                name="eml_contato"
                                label="Email"
                                type="email"
                                placeholder="seu@email.com"
                                autocomplete="email"
                            />
                        </div>

                        <x-ui.select
                            name="idt_movimento"
                            label="Movimento"
                            placeholder="Selecione..."
                            required
                        >
                            @foreach ($movimentos as $movimento)
                                <option value="{{ $movimento->idt_movimento }}" @selected(old('idt_movimento') == $movimento->idt_movimento)>
                                    {{ $movimento->des_sigla }}
                                </option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.textarea
                            name="txt_mensagem"
                            label="Mensagem"
                            placeholder="Como podemos ajudar você?"
                            rows="3"
                            required
                        />

                        <div class="pt-1 flex justify-end">
                            <button
                                type="submit"
                                class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2"
                            >
                                <x-heroicon-o-paper-airplane class="size-5" aria-hidden="true" />
                                <span>Enviar Mensagem</span>
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

    </div>

    {{-- ════════════════════════════════════════════════════════════════════════
         BOTTOM SHEET (Mobile) / MODAL (Desktop) — MERCADINHO (Consulta de Saldo)
         ════════════════════════════════════════════════════════════════════════ --}}
    <x-ui.sheet
        id="sheet-mercadinho"
        title="Consulta de Saldo"
        subtitle="Acompanhe seu saldo e extrato do Mercadinho em tempo real"
    >
        <livewire:mercadinho.consulta-saldo />
    </x-ui.sheet>
</x-layouts.mobile>
