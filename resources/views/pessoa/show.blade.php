<x-layouts.mobile :title="$pessoa->nom_pessoa">
    @php $totalPontos = $pessoa->pontos->sum('qtd_pontos'); @endphp

    <div class="w-full max-w-3xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
        {{-- Breadcrumbs --}}
        <div class="breadcrumbs text-xs text-base-content/65">
            <ul>
                <li><a href="{{ route('dashboard') }}" wire:navigate>Início</a></li>
                @if (Auth::user()->isAdmin() && Route::has('pessoas.index'))
                    <li><a href="{{ route('pessoas.index') }}" wire:navigate>Pessoas</a></li>
                @elseif (Auth::user()->hasRole('coord_equipe'))
                    <li><a href="{{ route('trabalhadores.minha-equipe') }}" wire:navigate>Minha Equipe</a></li>
                @endif
                <li class="font-semibold text-base-content">{{ $pessoa->nom_apelido ?? $pessoa->nom_pessoa }}</li>
            </ul>
        </div>

        {{-- Cabeçalho --}}
        <section class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-5 flex-row items-center gap-4">
                @if ($pessoa->foto && $pessoa->foto->med_foto)
                    <div class="avatar shrink-0">
                        <div class="w-18 sm:w-20 rounded-full ring-2 ring-base-300">
                            <img src="{{ Storage::url($pessoa->foto->med_foto) }}" alt="Foto de {{ $pessoa->nom_pessoa }}" loading="lazy">
                        </div>
                    </div>
                @else
                    <div class="avatar avatar-placeholder shrink-0">
                        <div class="w-18 sm:w-20 rounded-full bg-base-200 text-base-content/45">
                            <x-heroicon-o-user class="size-9" aria-hidden="true" />
                        </div>
                    </div>
                @endif

                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h1 class="text-xl sm:text-2xl font-extrabold text-base-content tracking-tight truncate">
                                {{ $pessoa->nom_pessoa }}
                            </h1>
                            @if ($pessoa->nom_apelido)
                                <p class="text-sm text-base-content/65">{{ $pessoa->nom_apelido }}</p>
                            @endif
                        </div>

                        <div class="shrink-0 flex flex-col items-center justify-center bg-warning/15 border border-warning/30 rounded-xl px-3 py-1.5 min-w-[56px]" title="Pontos Aura">
                            <span class="text-lg font-black text-warning leading-none tabular-nums">{{ $totalPontos }}</span>
                            <span class="text-[10px] font-bold text-base-content/60 uppercase mt-0.5">pts</span>
                        </div>
                    </div>

                    @if (Auth::user()->isAdmin())
                        <div class="mt-2">
                            <a href="{{ route('pessoas.edit', $pessoa->idt_pessoa) }}" wire:navigate class="btn btn-primary btn-soft btn-xs min-h-9 gap-1.5 font-bold">
                                <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                                Editar
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Dados Pessoais --}}
        <section class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-5 gap-4">
                <h2 class="text-base font-extrabold text-base-content flex items-center gap-2">
                    <x-heroicon-o-identification class="size-5 text-primary" aria-hidden="true" />
                    Dados Pessoais
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-base-content/55">Telefone</dt>
                        <dd class="text-base-content font-semibold mt-0.5">{{ $pessoa->tel_pessoa ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-base-content/55">Data de Nascimento</dt>
                        <dd class="text-base-content font-semibold mt-0.5">{{ $pessoa->dat_nascimento ? $pessoa->dat_nascimento->format('d/m/Y') : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-base-content/55">E-mail</dt>
                        <dd class="text-base-content font-semibold mt-0.5 break-all">{{ $pessoa->eml_pessoa ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-base-content/55">Endereço</dt>
                        <dd class="text-base-content font-semibold mt-0.5">{{ $pessoa->des_endereco ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-base-content/55">Tamanho de Camiseta</dt>
                        <dd class="text-base-content font-semibold mt-0.5">{{ $pessoa->tam_camiseta?->value ?? $pessoa->tam_camiseta ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-base-content/55">Toca Violão</dt>
                        <dd class="text-base-content font-semibold mt-0.5">{{ $pessoa->ind_toca_violao ? 'Sim' : 'Não' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- Restrições de Saúde --}}
        @if ($pessoa->restricoes->isNotEmpty())
            <section class="card bg-base-100 border border-base-300 shadow-xs">
                <div class="card-body p-5 gap-3">
                    <h2 class="text-base font-extrabold text-base-content flex items-center gap-2">
                        <x-heroicon-o-heart class="size-5 text-error" aria-hidden="true" />
                        Restrições de Saúde
                    </h2>
                    <ul class="list" role="list">
                        @foreach ($pessoa->restricoes as $restricao)
                            <li class="list-row items-start px-0 py-2.5">
                                <span class="badge badge-sm font-semibold {{ $restricao->getCor() }} shrink-0 mt-0.5">
                                    {{ $restricao->getTipo() }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-base-content">{{ $restricao->des_restricao }}</p>
                                    @if ($restricao->pivot->txt_complemento)
                                        <p class="text-xs text-base-content/65 mt-0.5">{{ $restricao->pivot->txt_complemento }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- Histórico de Trabalho --}}
        @if ($pessoa->trabalhadores->isNotEmpty())
            <section class="card bg-base-100 border border-base-300 shadow-xs">
                <div class="card-body p-5 gap-3">
                    <h2 class="text-base font-extrabold text-base-content flex items-center gap-2">
                        <x-heroicon-o-briefcase class="size-5 text-success" aria-hidden="true" />
                        Histórico de Trabalho
                    </h2>
                    <ul class="list" role="list">
                        @foreach ($pessoa->trabalhadores->sortByDesc(fn($t) => $t->evento?->dat_inicio) as $trab)
                            <li class="list-row items-center px-0 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-base-content truncate">{{ $trab->evento?->des_evento ?? '—' }}</p>
                                    <p class="text-xs text-base-content/65">{{ $trab->equipe?->des_grupo ?? '—' }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($trab->ind_coordenador)
                                        <span class="badge badge-primary badge-soft badge-sm font-bold">Coord.</span>
                                    @endif
                                    @if ($trab->evento?->dat_inicio)
                                        <span class="text-xs text-base-content/55 tabular-nums">
                                            {{ $trab->evento->dat_inicio->format('d/m/Y') }}
                                        </span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </div>
</x-layouts.mobile>
