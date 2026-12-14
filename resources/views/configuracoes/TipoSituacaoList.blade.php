<x-layouts.mobile :title="'Tipos de Situação'">
    <section class="w-full max-w-4xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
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
                <li aria-current="page" class="font-semibold text-base-content">Tipos de Situação</li>
            </ul>
        </nav>

        {{-- Cabeçalho + Botão cadastrar --}}
        <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h1 id="titulo-pagina" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Lista de Tipos de Situação
            </h1>

            <a
                href="{{ route('situacao.create') }}"
                wire:navigate
                class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2"
                aria-label="Cadastrar novo tipo de situação"
            >
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                <span>Novo</span>
            </a>
        </header>

        {{-- Tabela --}}
        <div class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table w-full text-sm" aria-describedby="descricao-tabela">
                    <caption id="descricao-tabela" class="sr-only">
                        Tabela com tipos de situação e ações disponíveis
                    </caption>
                    <thead class="bg-base-200/70 text-base-content/75">
                        <tr>
                            <th scope="col" class="font-bold">Nome Situação</th>
                            <th scope="col" class="font-bold text-right w-36">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($situacoes as $situacao)
                            <tr class="hover:bg-base-200/50 transition-colors">
                                <td class="font-semibold text-base-content">
                                    {{ $situacao->des_situacao }}
                                </td>
                                <td>
                                    <div class="flex justify-end items-center gap-1">
                                        <a
                                            href="{{ route('situacao.edit', $situacao) }}"
                                            wire:navigate
                                            class="btn btn-ghost btn-sm min-h-12 min-w-12 text-primary gap-1.5"
                                            aria-label="Editar {{ $situacao->des_situacao }}"
                                        >
                                            <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                            <span class="sr-only sm:not-sr-only">Editar</span>
                                        </a>

                                        <form
                                            action="{{ route('situacao.destroy', $situacao) }}"
                                            method="POST"
                                            class="inline"
                                            onsubmit="return confirm('Tem certeza que deseja excluir esta situação?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="btn btn-ghost btn-sm min-h-12 min-w-12 text-error gap-1.5"
                                                aria-label="Excluir {{ $situacao->des_situacao }}"
                                            >
                                                <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                                <span class="sr-only sm:not-sr-only">Excluir</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="py-10 text-center text-base-content/60">
                                    Nenhum tipo de situação cadastrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layouts.mobile>
