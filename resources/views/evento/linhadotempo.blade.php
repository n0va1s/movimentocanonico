<x-layouts.mobile :title="'Aura — Sua Jornada'">
    @php
        $pontosTotal = $pessoa->qtd_pontos_total ?? 0;
        $nivel = floor($pontosTotal / 1000) + 1;
        $progressoNivel = ($pontosTotal % 1000) / 10;
        $totalEventos = count($timeline) > 0 ? collect($timeline)->pluck('events')->flatten(1)->count() : 0;
    @endphp

    <div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-6">

        {{-- Hero Gamificado Mobile-First --}}
        <section
            aria-label="Perfil da sua Aura"
            class="card relative overflow-hidden bg-gradient-to-br from-primary via-violet-600 to-indigo-900 text-white shadow-md"
        >
            <div class="pointer-events-none absolute -top-10 -right-10 opacity-10 rotate-12" aria-hidden="true">
                <x-heroicon-o-sparkles class="size-72" />
            </div>

            <div class="card-body relative z-10 p-5 sm:p-8 gap-6">
                <div class="flex flex-col lg:flex-row items-center justify-between gap-6">
                    <div class="flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left">
                        <div class="relative shrink-0">
                            <div class="size-24 sm:size-28 rounded-3xl p-1 bg-gradient-to-tr from-amber-400 to-orange-500 shadow-lg">
                                <img
                                    src="{{ $pessoa->foto ? asset('storage/' . $pessoa->foto->med_foto) : asset('images/default-avatar.png') }}"
                                    class="w-full h-full rounded-[1.35rem] object-cover border-4 border-indigo-700"
                                    alt="Avatar de {{ $pessoa->nom_apelido ?? $pessoa->nom_pessoa }}"
                                    fetchpriority="high"
                                    decoding="sync"
                                >
                            </div>
                            <span class="badge badge-warning font-black text-[11px] uppercase absolute -bottom-2 -right-2 shadow-md">
                                Lv. {{ $nivel }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-center sm:justify-start gap-2">
                                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">
                                    {{ $pessoa->nom_apelido ?? $pessoa->nom_pessoa }}
                                </h1>
                                <x-heroicon-s-check-badge class="size-6 text-sky-300 shrink-0" aria-label="Conta verificada" />
                            </div>
                            <p class="text-sm text-indigo-100 opacity-90 max-w-sm">
                                Sua Aura reflete sua dedicação. Participe de eventos para desbloquear novas conquistas!
                            </p>
                            <div class="flex flex-wrap justify-center sm:justify-start gap-2 pt-1">
                                @if ($pessoa->tip_habilidade)
                                    <span class="badge bg-white/20 text-white border-white/15 font-bold text-[11px] uppercase">
                                        Classe: {{ $pessoa->tip_habilidade }}
                                    </span>
                                @endif
                                <span class="badge bg-white/15 text-white border-white/15 font-bold text-[11px] uppercase">
                                    {{ $pessoa->tip_estado_civil == 'S' ? 'Desbravador' : 'Comunidade' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- XP e Ranking --}}
                    <div class="grid grid-cols-2 gap-3 w-full lg:w-auto">
                        <div class="bg-white/12 backdrop-blur-md border border-white/20 rounded-2xl p-4 flex items-center gap-3 min-w-0 sm:min-w-[180px]">
                            <div class="bg-amber-400 text-indigo-950 p-2.5 rounded-xl shrink-0">
                                <x-heroicon-s-bolt class="size-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-black uppercase text-indigo-200 tracking-wider">Total XP</p>
                                <p class="text-2xl sm:text-3xl font-black tabular-nums leading-tight truncate">
                                    {{ number_format($pontosTotal, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        <div class="bg-indigo-950/40 backdrop-blur-md border border-white/15 rounded-2xl p-4 flex items-center gap-3 min-w-0 sm:min-w-[180px]">
                            <div class="bg-sky-500 text-white p-2.5 rounded-xl shrink-0">
                                <x-heroicon-s-trophy class="size-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-black uppercase text-sky-200 tracking-wider">Ranking</p>
                                <p class="text-2xl sm:text-3xl font-black tabular-nums leading-tight">
                                    #{{ $posicaoNoRanking ?? '--' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Resumo + Linha do Tempo --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <aside class="lg:col-span-4 xl:col-span-3 space-y-4 lg:sticky lg:top-6">
                <div class="card bg-base-100 border border-base-300 shadow-xs">
                    <div class="card-body p-5 gap-4">
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-base-content/60 flex items-center gap-2">
                            <x-heroicon-o-chart-bar class="size-4 text-primary" aria-hidden="true" />
                            Resumo de Atividades
                        </h2>

                        <div class="flex justify-between items-baseline">
                            <span class="text-sm font-semibold text-base-content/75">Total de Eventos</span>
                            <span class="text-2xl font-black text-primary tabular-nums">{{ $totalEventos }}</span>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs font-bold text-base-content/60">
                                <span>Progresso Nível {{ $nivel }}</span>
                                <span class="tabular-nums">{{ $progressoNivel }}%</span>
                            </div>
                            <progress
                                class="progress progress-primary w-full h-2.5"
                                value="{{ $progressoNivel }}"
                                max="100"
                                role="progressbar"
                                aria-valuenow="{{ $progressoNivel }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-label="Progresso para o próximo nível"
                            ></progress>
                        </div>
                    </div>
                </div>

                <div class="card bg-primary/10 border border-primary/20">
                    <div class="card-body p-5 gap-3">
                        <h2 class="text-sm font-extrabold text-primary">Próximo Desafio?</h2>
                        <p class="text-xs text-base-content/75 italic">"Onde dois ou três estiverem reunidos..."</p>
                        <a href="{{ route('eventos.index') }}" wire:navigate class="btn btn-primary btn-sm min-h-11 w-full font-bold">
                            Ver Eventos
                        </a>
                    </div>
                </div>
            </aside>

            <section class="lg:col-span-8 xl:col-span-9 space-y-6" aria-labelledby="heading-timeline">
                <div class="divider">
                    <h2 id="heading-timeline" class="text-xs font-extrabold uppercase tracking-[0.2em] text-base-content/55">
                        Sua Linha do Tempo
                    </h2>
                </div>

                @forelse ($timeline as $yearData)
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="badge badge-neutral badge-lg font-black tabular-nums px-4">
                                {{ $yearData['year'] }}
                            </span>
                            <div class="h-px flex-1 bg-base-300"></div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($yearData['events'] as $eventEntry)
                                <article class="card bg-base-100 border border-base-300 hover:border-primary/40 shadow-xs transition-colors">
                                    <div class="card-body p-4 sm:p-5 gap-3">
                                        <div class="flex justify-between items-start gap-3">
                                            <div class="text-center bg-primary/10 text-primary rounded-xl px-3 py-2 border border-primary/20 shrink-0">
                                                <span class="block text-lg font-black leading-none tabular-nums">
                                                    {{ \Carbon\Carbon::parse($eventEntry['date'])->format('d') }}
                                                </span>
                                                <span class="text-[10px] font-bold uppercase tracking-tight">
                                                    {{ \Carbon\Carbon::parse($eventEntry['date'])->translatedFormat('M') }}
                                                </span>
                                            </div>

                                            @if ($eventEntry['event']->movimento)
                                                <x-badge-movimento :sigla="$eventEntry['event']->movimento->des_sigla" />
                                            @endif
                                        </div>

                                        <div>
                                            <h3 class="text-base font-extrabold text-base-content leading-snug mb-2">
                                                {{ $eventEntry['event']->des_evento }}
                                            </h3>

                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="badge badge-ghost badge-sm font-bold uppercase text-[10px]">
                                                        {{ $eventEntry['type'] }}
                                                    </span>
                                                    @if ($eventEntry['details']['coordenador'] ?? false)
                                                        <span class="badge badge-warning badge-soft badge-sm font-bold gap-1 text-[10px] uppercase">
                                                            <x-heroicon-s-star class="size-3" aria-hidden="true" />
                                                            Liderança
                                                        </span>
                                                    @endif
                                                </div>

                                                <span class="badge badge-warning badge-soft font-black text-[11px] gap-1 tabular-nums">
                                                    <x-heroicon-s-bolt class="size-3.5" aria-hidden="true" />
                                                    +{{ $eventEntry['pontos'] }} XP
                                                </span>
                                            </div>
                                        </div>

                                        @if ($eventEntry['type'] === 'Trabalhador')
                                            <div class="pt-3 mt-1 border-t border-dashed border-base-300 flex items-center justify-between text-xs text-base-content/70">
                                                <span class="flex items-center gap-1.5 font-bold">
                                                    <x-heroicon-o-users class="size-4 text-primary" aria-hidden="true" />
                                                    {{ $eventEntry['details']['equipe'] }}
                                                </span>
                                                <x-heroicon-o-chevron-right class="size-4 text-base-content/40" aria-hidden="true" />
                                            </div>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="py-12">
                        <x-sem-registro
                            icon="heroicon-o-sparkles"
                            title="Sua aura ainda está crescendo"
                            description="Participe do seu primeiro evento e veja sua história ganhar vida aqui!"
                        />
                    </div>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.mobile>
