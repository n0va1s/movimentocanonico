<x-layouts.mobile :title="'Configurações do Sistema'">
    <section class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">
        <header class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Configurações
            </h1>
            <p class="text-sm text-base-content/70">
                Gerencie os tipos e classificações do sistema
            </p>
        </header>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @if (Auth::user()->isAdmin())
                {{-- Card: Organização --}}
                <a
                    href="{{ route('organizacao.index') }}"
                    wire:navigate
                    class="card bg-base-100 border border-base-300 shadow-xs hover:border-primary/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                        <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-primary/15 text-primary shrink-0">
                            <x-heroicon-o-building-library class="size-6 sm:size-7" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 sm:flex-none">
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">Organização</h2>
                            <p class="text-sm text-base-content/65 mt-1">
                                Gerencie paróquias, movimentos e equipes de forma unificada.
                            </p>
                        </div>
                        <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                    </div>
                </a>

                {{-- Card: Perfil de Usuário --}}
                <a
                    href="{{ route('role.index') }}"
                    wire:navigate
                    class="card bg-base-100 border border-base-300 shadow-xs hover:border-primary/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                        <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-info/15 text-info shrink-0">
                            <x-heroicon-o-user class="size-6 sm:size-7" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 sm:flex-none">
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">Perfil de Usuário</h2>
                            <p class="text-sm text-base-content/65 mt-1">
                                Defina as permissões de acesso do usuário.
                            </p>
                        </div>
                        <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                    </div>
                </a>

                {{-- Card: Limpar Cache --}}
                <a
                    href="/limpar-tudo"
                    class="card bg-base-100 border border-base-300 shadow-xs hover:border-warning/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                        <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-warning/15 text-warning shrink-0">
                            <x-heroicon-o-trash class="size-6 sm:size-7" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 sm:flex-none">
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">Limpar Cache</h2>
                            <p class="text-sm text-base-content/65 mt-1">
                                Limpa as configurações, views e otimizações em cache do sistema.
                            </p>
                        </div>
                        <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                    </div>
                </a>

                {{-- Card: Otimizar Tudo --}}
                <a
                    href="/otimizar-tudo"
                    class="card bg-base-100 border border-base-300 shadow-xs hover:border-warning/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                        <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-warning/15 text-warning shrink-0">
                            <x-heroicon-o-bolt class="size-6 sm:size-7" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 sm:flex-none">
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">Otimizar Tudo</h2>
                            <p class="text-sm text-base-content/65 mt-1">
                                Executa a otimização de cache de rotas e arquivos do Laravel.
                            </p>
                        </div>
                        <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                    </div>
                </a>

                {{-- Card: Criar Link Storage --}}
                <a
                    href="/storage-link"
                    class="card bg-base-100 border border-base-300 shadow-xs hover:border-info/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                        <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-info/15 text-info shrink-0">
                            <x-heroicon-o-link class="size-6 sm:size-7" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 sm:flex-none">
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">Storage Link</h2>
                            <p class="text-sm text-base-content/65 mt-1">
                                Recria o link simbólico da pasta storage pública para arquivos.
                            </p>
                        </div>
                        <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                    </div>
                </a>

                {{-- Card: Encerrar Eventos Finalizados --}}
                <a
                    href="/encerrar-eventos"
                    class="card bg-base-100 border border-base-300 shadow-xs hover:border-error/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
                >
                    <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                        <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-error/15 text-error shrink-0">
                            <x-heroicon-o-archive-box class="size-6 sm:size-7" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1 sm:flex-none">
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">Encerrar Eventos</h2>
                            <p class="text-sm text-base-content/65 mt-1">
                                Busca por eventos cuja data de término já passou e os encerra/arquiva.
                            </p>
                        </div>
                        <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                    </div>
                </a>
            @endif

            {{-- Card: Importar Planilhas --}}
            <a
                href="{{ route('eventos.importar') }}"
                wire:navigate
                class="card bg-base-100 border border-base-300 shadow-xs hover:border-secondary/40 hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-primary"
            >
                <div class="card-body p-5 sm:p-6 flex-row sm:flex-col items-center sm:text-center gap-4">
                    <span class="flex items-center justify-center size-12 sm:size-14 rounded-2xl bg-secondary/15 text-secondary shrink-0">
                        <x-heroicon-o-arrow-up-tray class="size-6 sm:size-7" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1 sm:flex-none">
                        <h2 class="text-base sm:text-lg font-extrabold text-base-content">Importar Planilhas</h2>
                        <p class="text-sm text-base-content/65 mt-1">
                            Importe participantes e trabalhadores em lote a partir de planilhas Excel/CSV.
                        </p>
                    </div>
                    <x-heroicon-o-chevron-right class="size-5 text-base-content/40 shrink-0 sm:hidden" aria-hidden="true" />
                </div>
            </a>
        </div>
    </section>
</x-layouts.mobile>
