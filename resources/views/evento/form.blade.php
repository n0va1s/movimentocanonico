<x-layouts.mobile :title="$evento->exists ? 'Editar Evento' : 'Novo Evento'">
    <section class="w-full max-w-5xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- Cabeçalho --}}
        <header class="space-y-2">
            <div>
                <a
                    href="{{ route('eventos.index') }}"
                    wire:navigate
                    class="btn btn-ghost min-h-12 -ml-3 gap-2 text-base-content/70 hover:text-base-content font-semibold"
                    aria-label="Voltar para a lista de eventos"
                >
                    <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                    <span>Eventos</span>
                </a>
            </div>

            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight">
                    {{ $evento->exists ? 'Editar Evento' : 'Novo Evento' }}
                </h1>
                <p class="text-sm text-base-content/70 mt-1">
                    Cadastre um novo evento ou atividade de pós-encontro
                </p>
            </div>
        </header>

        {{-- Formulário --}}
        <div class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-base-300/80 flex items-center gap-2.5">
                <span class="flex items-center justify-center size-9 rounded-xl bg-primary/15 text-primary shrink-0">
                    <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                </span>
                <h2 class="text-base sm:text-lg font-extrabold text-base-content">
                    Dados do Evento
                </h2>
            </div>

            <form
                method="POST"
                action="{{ $evento->exists ? route('eventos.update', $evento) : route('eventos.store') }}"
                class="card-body p-5 sm:p-6 gap-5"
                enctype="multipart/form-data"
            >
                @csrf
                @if ($evento->exists)
                    @method('PUT')
                @endif

                {{-- Fotos --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    {{-- Foto oficial --}}
                    <div x-data="{ preview: '{{ isset($evento) && $evento->foto?->med_foto ? asset('storage/' . $evento->foto->med_foto) : '' }}' }">
                        <span class="block text-sm font-semibold text-base-content mb-2">Foto oficial</span>
                        <label
                            for="med_foto"
                            class="cursor-pointer block rounded-xl focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary"
                        >
                            <div
                                class="w-full min-h-48 rounded-xl border-2 border-dashed relative overflow-hidden transition-colors
                                    @error('med_foto') border-error bg-error/5
                                    @else border-base-300 bg-base-200/60 hover:border-primary/50 @enderror"
                            >
                                <img
                                    :src="preview"
                                    x-show="preview"
                                    x-cloak
                                    alt="Prévia da foto oficial do evento"
                                    loading="lazy"
                                    class="absolute inset-0 w-full h-full object-cover"
                                />
                                <div
                                    x-show="!preview"
                                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-4 text-center"
                                >
                                    <x-heroicon-o-photo class="size-8 text-base-content/40" aria-hidden="true" />
                                    <span class="text-xs font-medium text-base-content/60">Clique para selecionar</span>
                                </div>
                            </div>
                        </label>
                        <input
                            type="file"
                            id="med_foto"
                            name="med_foto"
                            accept="image/*"
                            class="sr-only"
                            @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : '{{ isset($evento) && $evento->foto?->med_foto ? asset('storage/' . $evento->foto->med_foto) : '' }}'"
                        />
                        <span
                            class="mt-1.5 block text-xs text-base-content/60 truncate"
                            x-text="preview ? 'Imagem selecionada' : 'Nenhum arquivo'"
                        ></span>
                        @error('med_foto')
                            <p role="alert" class="text-xs font-medium text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Logo --}}
                    <div x-data="{ preview: '{{ isset($evento) && $evento->foto?->med_logo ? asset('storage/' . $evento->foto->med_logo) : '' }}' }">
                        <span class="block text-sm font-semibold text-base-content mb-2">Logo</span>
                        <label
                            for="med_logo"
                            class="cursor-pointer block rounded-xl focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary"
                        >
                            <div
                                class="w-full min-h-48 rounded-xl border-2 border-dashed relative overflow-hidden transition-colors
                                    @error('med_logo') border-error bg-error/5
                                    @else border-base-300 bg-base-200/60 hover:border-primary/50 @enderror"
                            >
                                <img
                                    :src="preview"
                                    x-show="preview"
                                    x-cloak
                                    alt="Prévia do logo do evento"
                                    loading="lazy"
                                    class="absolute inset-0 w-full h-full object-contain p-2"
                                />
                                <div
                                    x-show="!preview"
                                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-4 text-center"
                                >
                                    <x-heroicon-o-photo class="size-8 text-base-content/40" aria-hidden="true" />
                                    <span class="text-xs font-medium text-base-content/60">Clique para selecionar</span>
                                </div>
                            </div>
                        </label>
                        <input
                            type="file"
                            id="med_logo"
                            name="med_logo"
                            accept="image/*"
                            class="sr-only"
                            @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : '{{ isset($evento) && $evento->foto?->med_logo ? asset('storage/' . $evento->foto->med_logo) : '' }}'"
                        />
                        <span
                            class="mt-1.5 block text-xs text-base-content/60 truncate"
                            x-text="preview ? 'Logo selecionado' : 'Nenhum arquivo'"
                        ></span>
                        @error('med_logo')
                            <p role="alert" class="text-xs font-medium text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Movimento + Título --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
                    <x-ui.select
                        id="idt_movimento"
                        name="idt_movimento"
                        label="Movimento"
                        placeholder="Selecione um movimento"
                        hint="Escolha o movimento relacionado ao evento."
                        required
                    >
                        @foreach ($movimentos as $movimento)
                            <option
                                value="{{ $movimento->idt_movimento }}"
                                @selected(old('idt_movimento', $evento->idt_movimento ?? null) == $movimento->idt_movimento)
                            >
                                {{ $movimento->nom_movimento }} ({{ $movimento->des_sigla }})
                            </option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.input
                        id="des_evento"
                        name="des_evento"
                        label="Título do Evento"
                        maxlength="255"
                        :value="$evento->des_evento ?? ''"
                        placeholder="Ex: VEM 2025"
                        hint="Máximo de 255 caracteres"
                        required
                    />
                </div>

                {{-- Número, Faixa Etária, Vagas --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    <x-ui.input
                        id="num_evento"
                        name="num_evento"
                        label="Número do Evento"
                        maxlength="5"
                        :value="$evento->num_evento ?? ''"
                        placeholder="Ex: 001, 002"
                        hint="Código ou número identificador do evento (opcional)"
                    />

                    <x-ui.select
                        id="tip_faixa_etaria"
                        name="tip_faixa_etaria"
                        label="Faixa Etária"
                        placeholder="Selecione a faixa etária"
                        required
                    >
                        @foreach (\App\Enums\FaixaEtaria::cases() as $faixa)
                            <option
                                value="{{ $faixa->value }}"
                                @selected(old('tip_faixa_etaria', $evento->tip_faixa_etaria instanceof \BackedEnum ? $evento->tip_faixa_etaria->value : $evento->tip_faixa_etaria) == $faixa->value)
                            >
                                {{ $faixa->label() }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.input
                        id="qtd_vaga"
                        name="qtd_vaga"
                        type="number"
                        min="0"
                        step="1"
                        label="Quantidade de Vagas"
                        :value="$evento->qtd_vaga ?? ''"
                    />
                </div>

                {{-- Datas --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5" x-data>
                    <x-ui.input
                        id="dat_limite_inscricao"
                        name="dat_limite_inscricao"
                        type="date"
                        label="Data Limite para Inscrição"
                        :value="optional($evento->dat_limite_inscricao)->format('Y-m-d')"
                    />

                    <x-ui.input
                        id="dat_inicio"
                        name="dat_inicio"
                        type="date"
                        label="Data de Início"
                        :value="optional($evento->dat_inicio)->format('Y-m-d')"
                        x-on:change="const dt = document.getElementById('dat_termino'); if (dt) { if ($el.value && dt.value && dt.value < $el.value) { dt.value = $el.value; } dt.min = $el.value; }"
                    />

                    <x-ui.input
                        id="dat_termino"
                        name="dat_termino"
                        type="date"
                        label="Data de Término"
                        :value="optional($evento->dat_termino)->format('Y-m-d')"
                        hint="Deve ser igual ou posterior à data de início"
                    />
                </div>

                {{-- Tipo + Valores dinâmicos --}}
                <div
                    x-data="{ tipoEvento: '{{ old('tip_evento', $evento->tip_evento->value ?? $evento->tip_evento) }}' }"
                    class="space-y-5"
                >
                    <x-ui.select
                        id="tip_evento"
                        name="tip_evento"
                        label="Tipo"
                        placeholder="Selecione o tipo"
                        required
                        x-model="tipoEvento"
                    >
                        @foreach (\App\Enums\TipoEvento::cases() as $tipo)
                            <option
                                value="{{ $tipo->value }}"
                                @selected(old('tip_evento', $evento->tip_evento->value ?? $evento->tip_evento) == $tipo->value)
                            >
                                {{ $tipo->label() }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    {{-- Pós-encontro: só entrada --}}
                    <div
                        x-show="tipoEvento === 'P'"
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5"
                    >
                        <x-ui.input
                            id="val_entrada"
                            name="val_entrada"
                            label="R$ Entrada"
                            :value="$evento->val_entrada"
                            placeholder="Ex: 30.00"
                            inputmode="decimal"
                        />
                    </div>

                    {{-- Encontro/Desafio: trabalhador, participante, camiseta --}}
                    <div
                        x-show="tipoEvento !== 'P' && tipoEvento !== ''"
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5"
                    >
                        <x-ui.input
                            id="val_trabalhador"
                            name="val_trabalhador"
                            label="R$ Trabalhador"
                            :value="$evento->val_trabalhador"
                            placeholder="Ex: 50.00"
                            inputmode="decimal"
                        />

                        <x-ui.input
                            id="val_venista"
                            name="val_venista"
                            label="R$ Participante"
                            :value="$evento->val_venista"
                            placeholder="Ex: 80.00"
                            inputmode="decimal"
                        />

                        <x-ui.input
                            id="val_camiseta"
                            name="val_camiseta"
                            label="R$ Camiseta"
                            :value="$evento->val_camiseta"
                            placeholder="Ex: 30.00"
                            inputmode="decimal"
                        />
                    </div>
                </div>

                {{-- Outras informações --}}
                <x-ui.textarea
                    id="txt_informacao"
                    name="txt_informacao"
                    label="Outras Informações"
                    rows="4"
                    placeholder="Digite aqui outras informações relevantes..."
                >{{ $evento->txt_informacao ?? '' }}</x-ui.textarea>

                {{-- Ações --}}
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-base-300/80">
                    <a
                        href="{{ route('eventos.index') }}"
                        wire:navigate
                        class="btn btn-ghost min-h-12 w-full sm:w-auto border border-base-300 font-semibold gap-2"
                        aria-label="Cancelar a operação"
                    >
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        <span>Cancelar</span>
                    </a>
                    <button
                        type="submit"
                        class="btn btn-primary min-h-12 w-full sm:w-auto font-bold gap-2"
                        aria-label="Salvar o evento"
                    >
                        <x-heroicon-o-check class="size-5" aria-hidden="true" />
                        <span>Salvar</span>
                    </button>
                </div>
            </form>
        </div>
    </section>
</x-layouts.mobile>
