<x-layouts.mobile :title="'Minha Equipe'">
    <div class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- CABEÇALHO --}}
        <header class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                    Minha Equipe
                </h1>
                @if ($evento && $equipe)
                    <p class="text-sm sm:text-base text-base-content/70 mt-1 break-words">
                        {{ $evento->des_evento }}
                        &mdash;
                        <strong class="font-bold text-base-content">{{ $equipe->des_grupo }}</strong>
                    </p>
                @endif
            </div>

            @if ($pessoa && $coordenacao && $membros->isNotEmpty())
                <div class="shrink-0">
                    <span class="badge badge-primary badge-soft badge-lg font-bold gap-1.5 tabular-nums">
                        <x-heroicon-o-user-group class="size-4" aria-hidden="true" />
                        {{ $membros->count() }} {{ $membros->count() === 1 ? 'membro' : 'membros' }}
                    </span>
                </div>
            @endif
        </header>

        @if (! $pessoa)
            {{-- Estado de cadastro incompleto --}}
            <section
                aria-labelledby="estado-cadastro-incompleto"
                class="card bg-base-100 border border-dashed border-base-300 shadow-xs"
            >
                <div class="card-body items-center text-center p-8 sm:p-12 gap-3">
                    <div class="inline-flex items-center justify-center size-16 rounded-2xl bg-base-200 text-base-content/45">
                        <x-heroicon-o-identification class="size-9" aria-hidden="true" />
                    </div>
                    <h2 id="estado-cadastro-incompleto" class="text-lg font-extrabold text-base-content">
                        Cadastro Incompleto
                    </h2>
                    <p class="text-sm text-base-content/70 max-w-md">
                        Precisamos dos seus dados completos para saber em que equipe você está.
                    </p>
                </div>
            </section>
        @elseif (! $coordenacao)
            {{-- Estado vazio: usuário não é coordenador em nenhum evento --}}
            <section
                aria-labelledby="estado-sem-coordenacao"
                class="card bg-base-100 border border-dashed border-base-300 shadow-xs"
            >
                <div class="card-body items-center text-center p-8 sm:p-12 gap-3">
                    <div class="inline-flex items-center justify-center size-16 rounded-2xl bg-base-200 text-base-content/45">
                        <x-heroicon-o-user-group class="size-9" aria-hidden="true" />
                    </div>
                    <h2 id="estado-sem-coordenacao" class="text-lg font-extrabold text-base-content">
                        Você não é coordenador(a) de nenhuma equipe
                    </h2>
                    <p class="text-sm text-base-content/70 max-w-md">
                        Quando você for confirmado(a) como coordenador(a) de uma equipe, os membros aparecerão aqui.
                    </p>
                </div>
            </section>
        @elseif ($membros->isEmpty())
            {{-- Coordenador confirmado, mas sem outros membros ainda --}}
            <section
                aria-labelledby="estado-sem-membros"
                class="card bg-base-100 border border-dashed border-base-300 shadow-xs"
            >
                <div class="card-body items-center text-center p-8 sm:p-12 gap-3">
                    <div class="inline-flex items-center justify-center size-16 rounded-2xl bg-base-200 text-base-content/45">
                        <x-heroicon-o-user-group class="size-9" aria-hidden="true" />
                    </div>
                    <h2 id="estado-sem-membros" class="text-lg font-extrabold text-base-content">
                        Nenhum membro na equipe ainda
                    </h2>
                    <p class="text-sm text-base-content/70 max-w-md">
                        Os membros confirmados na equipe <strong class="text-base-content">{{ $equipe->des_grupo }}</strong> aparecerão aqui.
                    </p>
                </div>
            </section>
        @else
            {{-- Grade de cards dos membros --}}
            <section aria-label="Membros da equipe">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    @foreach ($membros as $membro)
                        @php
                            $membroPessoa = $membro->pessoa;
                            $totalPontos = $membroPessoa->pontos->sum('qtd_pontos');
                            $iniciais = collect(explode(' ', trim($membroPessoa->nom_pessoa)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($w) => mb_substr($w, 0, 1))
                                ->implode('');
                        @endphp

                        <article class="card bg-base-100 border border-base-300 shadow-xs hover:border-primary/40 transition-colors">
                            <div class="card-body p-4 sm:p-5 gap-4">

                                {{-- Cabeçalho do card: foto + nome + pontos --}}
                                <div class="flex items-start gap-3">
                                    @if ($membroPessoa->foto && $membroPessoa->foto->url_foto)
                                        <div class="avatar shrink-0">
                                            <div class="w-12 rounded-full ring-2 ring-base-300">
                                                <img
                                                    src="{{ asset('storage/' . $membroPessoa->foto->url_foto) }}"
                                                    alt="Foto de {{ $membroPessoa->nom_pessoa }}"
                                                    loading="lazy"
                                                />
                                            </div>
                                        </div>
                                    @else
                                        <div class="avatar avatar-placeholder shrink-0" aria-hidden="true">
                                            <div class="w-12 rounded-full bg-primary/15 text-primary text-sm font-extrabold">
                                                @if ($iniciais)
                                                    <span>{{ $iniciais }}</span>
                                                @else
                                                    <x-heroicon-o-user class="size-6" />
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <h2 class="text-base font-extrabold text-base-content leading-snug truncate">
                                            {{ $membroPessoa->nom_pessoa }}
                                        </h2>

                                        @if ($membroPessoa->nom_apelido)
                                            <p class="text-xs font-medium text-base-content/65 truncate mt-0.5">
                                                {{ $membroPessoa->nom_apelido }}
                                            </p>
                                        @endif

                                        @if ($membro->ind_coordenador)
                                            <span class="badge badge-primary badge-soft badge-sm font-bold gap-1 mt-1.5">
                                                <x-heroicon-s-star class="size-3" aria-hidden="true" />
                                                Coordenador(a)
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Total de pontos Aura --}}
                                    <div
                                        class="shrink-0 flex flex-col items-center justify-center rounded-xl bg-warning/15 border border-warning/30 px-2.5 py-1.5 min-w-12"
                                        title="Pontos Aura"
                                        aria-label="{{ $totalPontos }} pontos Aura"
                                    >
                                        <span class="text-base font-black text-base-content tabular-nums leading-none">
                                            {{ $totalPontos }}
                                        </span>
                                        <span class="text-[10px] font-bold text-base-content/70 uppercase tracking-wide mt-0.5">
                                            pts
                                        </span>
                                    </div>
                                </div>

                                {{-- Dados de contato e nascimento --}}
                                @if ($membroPessoa->tel_pessoa || $membroPessoa->dat_nascimento)
                                    <dl class="space-y-1.5 text-sm text-base-content/80">
                                        @if ($membroPessoa->tel_pessoa)
                                            <div class="flex items-center gap-2 min-w-0">
                                                <dt class="sr-only">Telefone</dt>
                                                <x-heroicon-o-phone class="size-4 text-base-content/50 shrink-0" aria-hidden="true" />
                                                <dd class="truncate">{{ $membroPessoa->tel_pessoa }}</dd>
                                            </div>
                                        @endif
                                        @if ($membroPessoa->dat_nascimento)
                                            <div class="flex items-center gap-2">
                                                <dt class="sr-only">Data de nascimento</dt>
                                                <x-heroicon-o-cake class="size-4 text-base-content/50 shrink-0" aria-hidden="true" />
                                                <dd class="tabular-nums">{{ $membroPessoa->dat_nascimento->format('d/m/Y') }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                @endif

                                {{-- Restrições de saúde --}}
                                @if ($membroPessoa->restricoes->isNotEmpty())
                                    <div class="border-t border-base-300/80 pt-3">
                                        <p class="text-xs font-bold text-base-content/65 uppercase tracking-wider mb-2">
                                            Restrições de Saúde
                                        </p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($membroPessoa->restricoes as $restricao)
                                                <span
                                                    class="badge badge-sm border-0 font-semibold {{ $restricao->getCor() }}"
                                                    title="{{ $restricao->pivot->txt_complemento ?? '' }}"
                                                >
                                                    {{ $restricao->des_restricao }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Link para o cadastro completo --}}
                                <div class="mt-auto pt-3 border-t border-base-300/80">
                                    <a
                                        href="{{ route('pessoas.show', $membroPessoa->idt_pessoa) }}"
                                        wire:navigate
                                        class="btn btn-ghost btn-sm min-h-12 w-full justify-between px-3 text-primary hover:bg-primary/10 font-bold"
                                    >
                                        <span>Ver cadastro completo</span>
                                        <x-heroicon-o-arrow-top-right-on-square class="size-4 shrink-0" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.mobile>
