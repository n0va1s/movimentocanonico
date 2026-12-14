<x-layouts.mobile :title="$situacao->exists ? 'Editar Tipo de Situação' : 'Cadastrar Tipo de Situação'">
    <section class="w-full max-w-2xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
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
                <li>
                    <a href="{{ route('situacao.index') }}" wire:navigate class="hover:text-primary">
                        Tipos de Situação
                    </a>
                </li>
                <li aria-current="page" class="font-semibold text-base-content">
                    {{ $situacao->exists ? 'Editar' : 'Cadastrar' }}
                </li>
            </ul>
        </nav>

        <header class="space-y-1">
            <h1 id="titulo-pagina" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                {{ $situacao->exists ? 'Editar Tipo de Situação' : 'Cadastrar Tipo de Situação' }}
            </h1>
        </header>

        <div class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-5 sm:p-6">
                <form
                    method="POST"
                    action="{{ $situacao->exists ? route('situacao.update', $situacao) : route('situacao.store') }}"
                    class="space-y-5"
                    novalidate
                >
                    @csrf
                    @if ($situacao->exists)
                        @method('PUT')
                    @endif

                    {{-- Nome da Situação --}}
                    <x-ui.input
                        id="des_situacao"
                        name="des_situacao"
                        label="Nome da Situação"
                        :value="$situacao->des_situacao"
                        placeholder="Ex: Ativo, Inativo"
                        hint="Máximo 10 caracteres."
                        maxlength="10"
                        required
                        aria-required="true"
                    />

                    {{-- Botões --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                        <a
                            href="{{ route('situacao.index') }}"
                            wire:navigate
                            class="btn btn-ghost min-h-12 border border-base-300 font-semibold gap-2"
                            aria-label="Voltar para a lista de tipos de situação"
                        >
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                            <span>Cancelar</span>
                        </a>

                        <button
                            type="submit"
                            class="btn btn-primary min-h-12 font-bold gap-2"
                            aria-label="Salvar tipo de situação"
                        >
                            <x-heroicon-o-arrow-right class="size-5" aria-hidden="true" />
                            <span>Salvar</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layouts.mobile>
