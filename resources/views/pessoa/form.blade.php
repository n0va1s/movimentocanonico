<x-layouts.mobile :title="$pessoa->exists ? 'Atualizar Seus Dados' : 'Se Cadastrar'">
    <div class="w-full max-w-4xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-base-content">
                {{ $pessoa->exists ? 'Atualizar Seus Dados' : 'Se Cadastrar' }}
            </h1>
            <p class="text-sm text-base-content/65 mt-1">
                Esses dados serão utilizados no próximo encontro
            </p>
            @if (!$pessoa->exists)
                <div role="note" class="alert alert-warning alert-soft text-xs font-semibold mt-3 py-2.5">
                    <x-heroicon-o-information-circle class="size-5 shrink-0" aria-hidden="true" />
                    <span>Não é possível cadastrar pessoas que estão com fichas em andamento.</span>
                </div>
            @endif
        </div>

        <div class="card bg-base-100 border border-base-300 shadow-xs">
            <div class="card-body p-5 sm:p-6">
                <form method="POST"
                    action="{{ $pessoa->exists ? route('pessoas.update', $pessoa) : route('pessoas.store') }}"
                    enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @if ($pessoa->exists)
                        @method('PUT')
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-error alert-soft flex-col items-start gap-2" role="alert">
                            <div class="flex items-center gap-2 font-bold text-sm">
                                <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" aria-hidden="true" />
                                <span>Por favor, verifique os seguintes erros no formulário:</span>
                            </div>
                            <ul class="list-disc list-inside text-xs space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Foto --}}
                    <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-base-200/70 border border-base-300/70"
                        x-data="{ photoPreview: '{{ $pessoa->foto?->med_foto ? asset('storage/' . $pessoa->foto->med_foto) : '' }}' }">
                        <div class="avatar shrink-0">
                            <div class="w-24 rounded-full bg-base-100 ring-2 ring-base-300 flex items-center justify-center overflow-hidden">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Foto do participante" class="w-full h-full object-cover" @@error="photoPreview = ''" />
                                </template>
                                <template x-if="!photoPreview">
                                    <div class="w-full h-full flex items-center justify-center text-base-content/40">
                                        <x-heroicon-o-user class="size-12" aria-hidden="true" />
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="w-full text-center sm:text-left space-y-2">
                            <label for="med_foto" class="block text-sm font-bold text-base-content">
                                Foto de perfil
                            </label>
                            <input
                                type="file"
                                name="med_foto"
                                id="med_foto"
                                accept="image/*"
                                @change="
                                    const file = $event.target.files[0];
                                    if (file) {
                                        photoPreview = URL.createObjectURL(file);
                                    } else {
                                        photoPreview = '{{ $pessoa->foto?->med_foto ? asset('storage/' . $pessoa->foto->med_foto) : '' }}';
                                    }
                                "
                                class="file-input file-input-bordered file-input-primary w-full max-w-xs"
                            />
                            @error('med_foto')
                                <p class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- CPF --}}
                        <x-ui.input
                            name="num_cpf_pessoa"
                            id="num_cpf_pessoa"
                            label="CPF"
                            required
                            maxlength="14"
                            autocomplete="off"
                            :value="$pessoa->num_cpf_pessoa"
                            placeholder="000.000.000-00"
                            @blur="buscarPorCpf()"
                        />

                        {{-- Nome --}}
                        <x-ui.input
                            name="nom_pessoa"
                            id="nom_pessoa"
                            label="Nome"
                            required
                            maxlength="255"
                            autocomplete="name"
                            :value="$pessoa->nom_pessoa"
                            placeholder="Digite o nome completo"
                        />

                        {{-- Apelido --}}
                        <x-ui.input
                            name="nom_apelido"
                            id="nom_apelido"
                            label="Apelido"
                            maxlength="255"
                            :value="$pessoa->nom_apelido"
                            placeholder="Como prefere ser chamado"
                        />

                        {{-- Telefone --}}
                        <x-ui.input
                            name="tel_pessoa"
                            id="tel_pessoa"
                            label="Telefone"
                            type="tel"
                            autocomplete="tel"
                            :value="$pessoa->tel_pessoa"
                            placeholder="(99) 99999-9999"
                        />

                        {{-- Data de Nascimento --}}
                        <x-ui.input
                            name="dat_nascimento"
                            id="dat_nascimento"
                            label="Data de Nascimento"
                            type="date"
                            required
                            :value="$pessoa->getDataNascimentoFormatada()"
                        />

                        {{-- Email --}}
                        <x-ui.input
                            name="eml_pessoa"
                            id="eml_pessoa"
                            label="Email"
                            type="email"
                            required
                            autocomplete="email"
                            :value="$pessoa->eml_pessoa"
                        />

                        {{-- Endereço --}}
                        <div class="sm:col-span-2">
                            <x-ui.input
                                name="des_endereco"
                                id="des_endereco"
                                label="Endereço"
                                autocomplete="street-address"
                                :value="$pessoa->des_endereco"
                            />
                        </div>

                        {{-- Tamanho da Camiseta --}}
                        <x-ui.select
                            name="tam_camiseta"
                            id="tam_camiseta"
                            label="Tamanho da Camiseta"
                            placeholder="Selecione o tamanho"
                            required
                        >
                            @foreach(\App\Enums\TamanhoCamiseta::cases() as $tamanho)
                                <option value="{{ $tamanho->value }}" @selected(old('tam_camiseta', $pessoa->tam_camiseta?->value) == $tamanho->value)>
                                    {{ $tamanho->value }}
                                </option>
                            @endforeach
                        </x-ui.select>

                        {{-- Sexo --}}
                        <x-ui.select
                            name="tip_genero"
                            id="tip_genero"
                            label="Sexo"
                            required
                        >
                            @foreach(\App\Enums\Genero::cases() as $genero)
                                <option value="{{ $genero->value }}" @selected(old('tip_genero', $pessoa->tip_genero) == $genero->value)>
                                    {{ $genero->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>

                        {{-- Estado Civil + Cônjuge --}}
                        <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4"
                            x-data="{ estadoCivil: '{{ old('tip_estado_civil', $pessoa->tip_estado_civil) }}' }">
                            <x-ui.select
                                name="tip_estado_civil"
                                id="tip_estado_civil"
                                label="Estado Civil"
                                placeholder="Selecione o estado civil"
                                x-model="estadoCivil"
                                required
                            >
                                @foreach(\App\Enums\EstadoCivil::cases() as $estadoCivil)
                                    <option value="{{ $estadoCivil->value }}" @selected(old('tip_estado_civil', $pessoa->tip_estado_civil) == $estadoCivil->value)>
                                        {{ $estadoCivil->label() }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            <div x-show="['C', 'E', 'U'].includes(estadoCivil)" x-cloak>
                                <x-ui.select
                                    name="idt_parceiro"
                                    id="idt_parceiro"
                                    label="Cônjuge"
                                    placeholder="Selecione o(a) cônjuge"
                                >
                                    @foreach ($pessoasDisponiveis as $id => $nome)
                                        <option value="{{ $id }}" @selected(old('idt_parceiro', $pessoa->idt_parceiro) == $id)>
                                            {{ $nome }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                        </div>

                        {{-- Habilidade Principal --}}
                        <x-ui.select
                            name="tip_habilidade"
                            id="tip_habilidade"
                            label="Habilidade Principal"
                            placeholder="Selecione uma habilidade"
                            hint="São habilidades que precisamos no momento"
                        >
                            @foreach(\App\Enums\HabilidadePrincipal::cases() as $habilidade)
                                <option value="{{ $habilidade->value }}" @selected(old('tip_habilidade', $pessoa->tip_habilidade instanceof \BackedEnum ? $pessoa->tip_habilidade->value : $pessoa->tip_habilidade) == $habilidade->value)>
                                    {{ $habilidade->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>

                        {{-- Profissão --}}
                        <x-ui.input
                            name="nom_profissao"
                            id="nom_profissao"
                            label="Profissão"
                            :value="$pessoa->nom_profissao"
                        />
                    </div>

                    {{-- Informações de Saúde --}}
                    <div
                        x-data="{
                            mostrarRestricoes: {{ old('ind_restricao', $pessoa->ind_restricao ?? false) ? 'true' : 'false' }},
                            temRestricaoSelecionada: true,
                            verificarRestricoes() {
                                if (!this.mostrarRestricoes) {
                                    this.temRestricaoSelecionada = true;
                                    return;
                                }
                                const container = this.$refs.restricoesContainer;
                                if (!container) return;
                                const checkboxes = container.querySelectorAll('input[type=\'checkbox\'][name^=\'restricoes\']:checked');
                                const inputs = Array.from(container.querySelectorAll('input[type=\'text\'][name^=\'complementos\']')).filter(i => i.value.trim() !== '');
                                this.temRestricaoSelecionada = checkboxes.length > 0 || inputs.length > 0;
                            }
                        }"
                        @change="verificarRestricoes"
                        @input="verificarRestricoes"
                        x-init="setTimeout(() => verificarRestricoes(), 100)"
                        class="space-y-3"
                    >
                        <label
                            class="flex items-start gap-3.5 p-4 rounded-2xl border-2 border-warning/40 bg-warning/10 hover:bg-warning/15 cursor-pointer transition-colors"
                            aria-describedby="saude-hint"
                        >
                            <div class="pt-0.5">
                                <input type="hidden" name="ind_restricao" value="0">
                                <input
                                    type="checkbox"
                                    name="ind_restricao"
                                    value="1"
                                    x-model="mostrarRestricoes"
                                    @checked(old('ind_restricao', $pessoa->ind_restricao))
                                    class="checkbox checkbox-warning"
                                />
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="block text-sm font-extrabold text-base-content">
                                    Informações de saúde
                                </span>
                                <span id="saude-hint" class="text-xs text-base-content/75">
                                    Há alguma informação sobre sua saúde que julga importante sabermos? (alergias, restrições alimentares, necessidades especiais)
                                </span>
                            </div>
                            <x-heroicon-o-heart class="size-6 text-warning shrink-0" aria-hidden="true" />
                        </label>

                        <div
                            x-show="mostrarRestricoes"
                            x-transition
                            x-ref="restricoesContainer"
                            class="rounded-2xl bg-base-200 border border-base-300 p-4 space-y-4"
                            role="region"
                            aria-label="Restrições e Alergias"
                        >
                            <h2 class="text-base font-extrabold text-base-content">Restrições e Alergias</h2>

                            <div
                                x-show="mostrarRestricoes && !temRestricaoSelecionada"
                                x-transition
                                class="alert alert-error alert-soft text-xs font-semibold"
                                role="alert"
                            >
                                <x-heroicon-o-exclamation-circle class="size-5 shrink-0" aria-hidden="true" />
                                <span>Nenhuma restrição ou alergia foi informada. Desmarque a opção Informações de Saúde por favor.</span>
                            </div>

                            <div class="space-y-4">
                                @php
                                    $relacaoSaude = $pessoa->restricoes ?? collect();
                                    $restricoesSelecionadas = $relacaoSaude->pluck('idt_restricao')->toArray();
                                    $complementos = $relacaoSaude->mapWithKeys(function ($item) {
                                        return [$item->idt_restricao => $item->pivot->txt_complemento ?? ''];
                                    })->toArray();
                                @endphp

                                @foreach ($restricoes as $restricao)
                                    @php
                                        $id = $restricao->idt_restricao;
                                        $complemento = old("complementos.{$id}", $complementos[$id] ?? '');
                                        if (old('_token')) {
                                            $hasOldCheck = is_array(old('restricoes')) && !empty(old("restricoes.{$id}"));
                                            $hasOldText = !empty(trim((string) old("complementos.{$id}")));
                                            $checked = $hasOldCheck || $hasOldText;
                                        } else {
                                            $checked = in_array($id, $restricoesSelecionadas) || !empty(trim((string) ($complementos[$id] ?? '')));
                                        }
                                    @endphp

                                    <div
                                        class="space-y-2 p-3 rounded-xl bg-base-100 border border-base-300/70"
                                        x-data="{
                                            selecionado: {{ $checked ? 'true' : 'false' }},
                                            texto: @js($complemento)
                                        }"
                                    >
                                        <label for="restricao_{{ $restricao->idt_restricao }}" class="flex items-center gap-2.5 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                name="restricoes[{{ $restricao->idt_restricao }}]"
                                                id="restricao_{{ $restricao->idt_restricao }}"
                                                value="1"
                                                x-model="selecionado"
                                                class="checkbox checkbox-primary checkbox-sm"
                                            />
                                            <span class="badge badge-ghost badge-sm font-bold">{{ $restricao->getTipo() }}</span>
                                            <span class="text-sm font-semibold text-base-content">{{ $restricao->des_restricao }}</span>
                                        </label>

                                        <input
                                            type="text"
                                            name="complementos[{{ $restricao->idt_restricao }}]"
                                            x-model="texto"
                                            @input="if(texto.trim().length > 0) selecionado = true"
                                            placeholder="Complemento ou detalhes adicionais"
                                            maxlength="255"
                                            class="input input-sm w-full min-h-11 bg-base-100 border-base-300"
                                        />
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn btn-primary min-h-12 w-full sm:w-auto px-8 font-bold gap-2">
                            <x-heroicon-o-check class="size-5" aria-hidden="true" />
                            Salvar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.mobile>
