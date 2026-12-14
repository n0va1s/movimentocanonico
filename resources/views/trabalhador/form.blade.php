<x-layouts.mobile :title="'Trabalhador'">
    <div class="w-full max-w-5xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- NAVEGAÇÃO (Breadcrumbs) --}}
        <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
            <ul>
                <li>
                    <a
                        href="/"
                        wire:navigate
                        class="hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded-md"
                    >
                        Início
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('eventos.index') }}"
                        wire:navigate
                        class="hover:text-primary focus-visible:outline-2 focus-visible:outline-primary rounded-md"
                    >
                        Eventos
                    </a>
                </li>
                <li aria-current="page" class="font-semibold text-base-content">
                    Quero trabalhar
                </li>
            </ul>
        </nav>

        {{-- CABEÇALHO --}}
        <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                    Inscrição de Voluntários
                </h1>
                @if ($evento?->exists)
                    <p class="text-sm sm:text-base text-base-content/70 mt-1 break-words">
                        Evento: <strong class="font-bold text-base-content">{{ $evento->des_evento }}</strong>
                    </p>
                @endif
            </div>

            <div class="shrink-0">
                <a
                    href="{{ route('eventos.index') }}"
                    wire:navigate
                    class="btn btn-ghost min-h-12 w-full sm:w-auto border border-base-300 font-semibold gap-2"
                >
                    <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                    <span>Voltar</span>
                </a>
            </div>
        </header>

        {{-- ALERTAS DE ERRO DE VALIDAÇÃO --}}
        @if ($errors->any())
            <div role="alert" class="alert alert-error alert-soft border border-error/30">
                <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" aria-hidden="true" />
                <div class="text-sm">
                    <p class="font-bold">Verifique os campos antes de continuar:</p>
                    <ul class="list-disc list-inside mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- FORMULÁRIO DE CANDIDATURA --}}
        <section class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-4 sm:p-6">
                <form
                    method="POST"
                    action="{{ route('trabalhadores.store', $evento) }}"
                    enctype="multipart/form-data"
                    x-data="{ submitting: false }"
                    @submit="submitting = true"
                    class="space-y-6 sm:space-y-8"
                >
                    @csrf
                    <input type="hidden" name="idt_evento" value="{{ $evento->idt_evento }}">

                    <fieldset class="space-y-4">
                        <legend class="text-lg font-extrabold text-base-content">
                            Escolha das Equipes
                        </legend>
                        <p class="text-sm text-base-content/70 !mt-1">
                            Marque até 3 equipes. Descreva como você pode ajudar a equipe.
                        </p>

                        @if ($equipes->isEmpty())
                            <div class="rounded-box border border-dashed border-base-300 bg-base-200/50 p-6 text-center">
                                <p class="text-sm font-medium text-base-content/70">
                                    Nenhuma equipe disponível para candidatura neste momento.
                                </p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-1">
                                @foreach ($equipes as $equipe)
                                    @php
                                        $oldSelecionado = (bool) old("equipes.{$equipe->idt_equipe}.selecionado", false);
                                        $oldHabilidade = old("equipes.{$equipe->idt_equipe}.habilidade", '');
                                        $habilidadeError = $errors->first("equipes.{$equipe->idt_equipe}.habilidade");
                                    @endphp

                                    <div
                                        x-data="{
                                            selecionado: @js($oldSelecionado),
                                            habilidade: @js($oldHabilidade),
                                        }"
                                        :class="selecionado
                                            ? 'border-primary bg-primary/5 ring-1 ring-primary/25'
                                            : 'border-base-300 bg-base-100 hover:border-base-content/25'"
                                        class="card border shadow-xs transition-colors"
                                    >
                                        <div class="card-body p-4 justify-between gap-3">
                                            <label
                                                for="equipe_{{ $equipe->idt_equipe }}"
                                                class="flex items-center justify-between gap-3 min-h-12 cursor-pointer select-none rounded-lg -m-1 p-1 focus-within:outline-2 focus-within:outline-primary"
                                            >
                                                <span class="flex items-center gap-3 min-w-0">
                                                    <input
                                                        type="checkbox"
                                                        name="equipes[{{ $equipe->idt_equipe }}][selecionado]"
                                                        value="1"
                                                        id="equipe_{{ $equipe->idt_equipe }}"
                                                        x-model="selecionado"
                                                        class="checkbox checkbox-primary shrink-0"
                                                    />
                                                    <span class="text-sm font-extrabold text-base-content leading-snug break-words">
                                                        {{ $equipe->des_grupo }}
                                                    </span>
                                                </span>

                                                <span
                                                    x-show="selecionado"
                                                    x-cloak
                                                    class="badge badge-primary badge-soft badge-xs font-bold shrink-0 gap-1"
                                                >
                                                    <x-heroicon-s-check-circle class="size-3" aria-hidden="true" />
                                                    Selecionada
                                                </span>
                                            </label>

                                            <div>
                                                <x-ui.textarea
                                                    name="equipes[{{ $equipe->idt_equipe }}][habilidade]"
                                                    id="habilidade_{{ $equipe->idt_equipe }}"
                                                    placeholder="Como você pode ajudar esta equipe?"
                                                    aria-label="Como você pode ajudar a equipe {{ $equipe->des_grupo }}?"
                                                    rows="2"
                                                    x-model="habilidade"
                                                    x-on:input="if (habilidade.trim().length > 0) selecionado = true"
                                                />
                                                @if ($habilidadeError)
                                                    <p role="alert" class="text-xs font-medium text-error mt-1">
                                                        {{ $habilidadeError }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </fieldset>

                    {{-- AÇÕES --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-5 border-t border-base-300">
                        <a
                            href="{{ route('eventos.index') }}"
                            wire:navigate
                            class="btn btn-ghost min-h-12 w-full sm:w-auto border border-base-300 font-semibold"
                        >
                            Cancelar
                        </a>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2"
                        >
                            <span
                                x-show="submitting"
                                x-cloak
                                class="loading loading-spinner loading-sm"
                                aria-hidden="true"
                            ></span>
                            <x-heroicon-o-check x-show="!submitting" class="size-5" aria-hidden="true" />
                            <span>Salvar Inscrição</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</x-layouts.mobile>
