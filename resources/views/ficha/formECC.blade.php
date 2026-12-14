<x-layouts.public :title="'Ficha do ECC'">
    @auth
        <livewire:termo-visitacao-modal :idt-evento="$ficha->idt_evento" />
    @endauth

    <section class="w-full max-w-4xl mx-auto px-4 py-4 sm:px-6 sm:py-6 pb-16" aria-labelledby="page-title">
        @php
            $eventosJson = json_encode((object) $eventos->mapWithKeys(fn($e) => [
                (string)$e->idt_evento => [
                    'faixa' => $e->tip_faixa_etaria?->label() ?? 'Livre',
                    'data_limite' => $e->dat_limite_inscricao?->format('d/m/Y') ?? '--/--/----',
                    'vaga' => $e->qtd_vaga,
                    'valor' => number_format($e->val_venista, 2, ',', '.'),
                    'dat_inicio'  => $e->dat_inicio?->format('d/m/Y') ?? '--/--/----',
                    'dat_termino' => $e->dat_termino?->format('d/m/Y') ?? '--/--/----'
                ]
            ])->all());
        @endphp

        <div class="space-y-6" x-data="{
            bloqueado: {{ ($ficha->ind_aprovado ?? false) ? 'true' : 'false' }},
            enviando: false,
            selectedEventoId: '{{ old('idt_evento', $ficha->idt_evento ?? '') }}',
            eventosData: {{ $eventosJson }},
            get info() {
                return this.eventosData[String(this.selectedEventoId)] || { faixa: '---', data_limite: '---', vaga: '---', valor: '0,00', dat_inicio: '--/--/----', dat_termino: '--/--/----' };
            },
            qtdFilhos: {{ old('qtd_filhos', $ficha->fichaEcc?->qtd_filhos ?? 0) }},
            filhos: {{ Js::from(old('filhos', $ficha->fichaEcc?->filhos?->map(fn($f) => [
                'num_cpf_filho'        => $f->num_cpf_filho,
                'nom_filho'            => $f->nom_filho,
                'tel_filho'            => $f->tel_filho,
                'eml_filho'            => $f->eml_filho,
                'dat_nascimento_filho' => $f->dat_nascimento_filho?->format('Y-m-d'),
            ])->toArray() ?? [])) }},
            serverErrors: {{ Js::from($errors->messages()) }},
        }">

            {{-- ===== BREADCRUMBS & BOTÃO VOLTAR ===== --}}
            @php
                $previousUrl = url()->previous();
                $isMinhasFichas = str_contains($previousUrl, 'minhas-fichas');
                $isGerenciamento = str_contains($previousUrl, 'gerenciamento');

                // Fallback baseado no perfil se a origem for desconhecida ou houver refresh (F5)
                if (!$isMinhasFichas && !$isGerenciamento && Auth::user()) {
                    if (Auth::user()->hasRole('admin', 'espec', 'coord')) {
                        $isGerenciamento = true;
                    } else {
                        $isMinhasFichas = true;
                    }
                }

                $backUrl = route('minhas-fichas.index');
                if ($isGerenciamento) {
                    $backUrl = $ficha->idt_evento ? route('eventos.gerenciamento', $ficha->idt_evento) : route('eventos.index');
                }
            @endphp

            <div class="flex flex-wrap items-center justify-between gap-3">
                @if (Auth::user())
                    <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm p-0 text-base-content/70">
                        <ul>
                            <li>
                                <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Início</a>
                            </li>
                            @if ($isGerenciamento)
                                @if ($ficha->idt_evento)
                                    <li>
                                        <a href="{{ route('eventos.gerenciamento', $ficha->idt_evento) }}" class="hover:text-primary transition-colors">Gerenciamento</a>
                                    </li>
                                @else
                                    <li>
                                        <a href="{{ route('eventos.index') }}" class="hover:text-primary transition-colors">Eventos</a>
                                    </li>
                                @endif
                            @else
                                <li>
                                    <a href="{{ route('minhas-fichas.index') }}" class="hover:text-primary transition-colors">Minhas Fichas</a>
                                </li>
                            @endif
                            <li aria-current="page" class="font-semibold text-base-content">Ficha do ECC</li>
                        </ul>
                    </nav>
                @else
                    <div></div>
                @endif

                <a href="{{ $backUrl }}" class="btn btn-ghost min-h-12 gap-2 shrink-0 font-semibold">
                    <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                    <span>Voltar</span>
                </a>
            </div>

            {{-- ===== CABEÇALHO ===== --}}
            <header class="space-y-4">
                <div>
                    <h1 id="page-title" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                        Ficha do ECC
                    </h1>
                    <p class="text-sm sm:text-base text-base-content/65 mt-1">
                        Paróquia Nossa Senhora do Lago
                    </p>
                </div>

                {{-- Etapas --}}
                <div class="card bg-base-100 border border-base-300 shadow-xs">
                    <div class="card-body p-4 sm:p-5">
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-base-content/65 mb-2">
                            Como funciona
                        </h2>
                        <ol class="flex flex-col sm:flex-row gap-4" aria-label="Etapas do processo de inscrição">
                            <li class="flex-1 flex items-start gap-3">
                                <span
                                    class="size-7 rounded-full bg-primary/15 text-primary text-xs font-extrabold flex items-center justify-center shrink-0"
                                    aria-hidden="true">1</span>
                                <div>
                                    <p class="text-sm font-bold text-base-content">Pré-inscrição</p>
                                    <p class="text-xs text-base-content/65 mt-0.5">
                                        Preencha esta ficha e fique atento às informações enviadas por email
                                    </p>
                                </div>
                            </li>
                            <li class="hidden sm:flex items-center text-base-content/30" aria-hidden="true">
                                <x-heroicon-o-chevron-right class="size-5" aria-hidden="true" />
                            </li>
                            <li class="flex-1 flex items-start gap-3">
                                <span
                                    class="size-7 rounded-full bg-warning/15 text-warning text-xs font-extrabold flex items-center justify-center shrink-0"
                                    aria-hidden="true">2</span>
                                <div>
                                    <p class="text-sm font-bold text-base-content">Seleção de fichas</p>
                                    <ul class="text-xs text-base-content/65 mt-0.5 space-y-0.5" aria-label="Critérios de seleção">
                                        <li>• Casais comprometidos com a paróquia</li>
                                        <li>• Preferência por casamentos mais recentes</li>
                                        <li>• Paroquianos do Lago Norte</li>
                                    </ul>
                                </div>
                            </li>
                            <li class="hidden sm:flex items-center text-base-content/30" aria-hidden="true">
                                <x-heroicon-o-chevron-right class="size-5" aria-hidden="true" />
                            </li>
                            <li class="flex-1 flex items-start gap-3">
                                <span
                                    class="size-7 rounded-full bg-success/15 text-success text-xs font-extrabold flex items-center justify-center shrink-0"
                                    aria-hidden="true">3</span>
                                <div>
                                    <p class="text-sm font-bold text-base-content">Confirmação</p>
                                    <p class="text-xs text-base-content/65 mt-0.5">Contato por email ou WhatsApp</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </header>

            @php
                $currentUser = Auth::user();
                $isVisitadorOnly = $currentUser && $currentUser->isVisitacao() && !$currentUser->isAdmin() && !$currentUser->isDirig();
                $pessoaId = $currentUser?->pessoa?->idt_pessoa;

                $isCoordVisitacao = false;
                if ($currentUser) {
                    if ($currentUser->isAdmin() || $currentUser->isDirig()) {
                        $isCoordVisitacao = true;
                    } elseif ($pessoaId && $ficha->idt_evento) {
                        $isCoordVisitacao = \App\Models\Trabalhador::where('idt_evento', $ficha->idt_evento)
                            ->where('idt_pessoa', $pessoaId)
                            ->where('ind_coordenador', true)
                            ->whereHas('equipe', function ($q) {
                                $q->whereRaw('LOWER(des_grupo) LIKE ?', ['%visita%']);
                            })->exists();
                    }
                }

                $canChangeStatus = $currentUser && ($currentUser->hasRole('admin', 'dirig', 'coord') || $currentUser->autorizaVisit());
            @endphp

            @if ($canChangeStatus && $ficha->exists)
                <div class="card bg-base-100 border border-base-300 shadow-xs">
                    <div class="card-body p-4 sm:p-5 space-y-4">
                        <div>
                            <p class="text-xs font-bold text-base-content/60 uppercase tracking-wider mb-3">
                                Mudar Situação para:
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @php
                                    $situacoes = \App\Enums\TipoSituacao::cases();
                                    if ($isVisitadorOnly) {
                                        $allowedEnums = [
                                            \App\Enums\TipoSituacao::CONTATO,
                                            \App\Enums\TipoSituacao::AGUARDANDO,
                                            \App\Enums\TipoSituacao::DESISTENCIA,
                                            \App\Enums\TipoSituacao::VISITADA,
                                        ];
                                        $situacoes = array_filter($situacoes, fn($s) => in_array($s, $allowedEnums));
                                    }
                                @endphp
                                @foreach($situacoes as $situacao)
                                    @php
                                        $isCurrent = $ficha->tip_situacao === $situacao;
                                        $style = $situacao->badge();
                                    @endphp

                                    @if($isCurrent)
                                        <span class="inline-flex items-center gap-1.5 min-h-11 px-3.5 py-2 rounded-xl text-xs font-extrabold border {{ $style['light'] }} shadow-xs ring-2 ring-primary/30">
                                            <x-heroicon-s-check class="size-4 shrink-0" aria-hidden="true" />
                                            <span>{{ $situacao->label() }}</span>
                                            @if($situacao->mail()[0] === 'Sim')
                                                <x-heroicon-o-envelope class="size-4 shrink-0" title="Envia e-mail ao ser alterado para esta situação" aria-label="Envia e-mail ao ser alterado para esta situação" />
                                            @endif
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('ecc.situacao', $ficha->idt_ficha) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="tip_situacao" value="{{ $situacao->value }}">
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 min-h-11 px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $style['light'] }} {{ $style['hover'] }}">
                                                @if($situacao->value === 'N')
                                                    <x-heroicon-o-document-text class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'X')
                                                    <x-heroicon-o-bookmark class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'S')
                                                    <x-heroicon-o-check-circle class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'E')
                                                    <x-heroicon-o-paper-airplane class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'R')
                                                    <x-heroicon-o-document-check class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'P')
                                                    <x-heroicon-o-credit-card class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'C')
                                                    <x-heroicon-o-x-circle class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'A')
                                                    <x-heroicon-o-sparkles class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'F')
                                                    <x-heroicon-o-phone class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'W')
                                                    <x-heroicon-o-clock class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'V')
                                                    <x-heroicon-o-check-circle class="size-4 shrink-0" aria-hidden="true" />
                                                @elseif($situacao->value === 'D')
                                                    <x-heroicon-o-x-circle class="size-4 shrink-0" aria-hidden="true" />
                                                @endif
                                                <span>{{ $situacao->label() }}</span>
                                                @if($situacao->mail()[0] === 'Sim')
                                                    <x-heroicon-o-envelope class="size-4 shrink-0" title="Envia e-mail ao ser alterado para esta situação" aria-label="Envia e-mail ao ser alterado para esta situação" />
                                                @endif
                                            </button>
                                        </form>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        @if($isCoordVisitacao)
                            <div class="pt-4 border-t border-base-300">
                                <form method="POST" action="{{ route('fichas.designar-visitador', $ficha->idt_ficha) }}">
                                    @csrf
                                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                        <label for="idt_pessoa_visitacao" class="text-xs font-bold text-base-content/65 uppercase tracking-wider shrink-0">
                                            Responsável pela Visitação:
                                        </label>
                                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
                                            <select name="idt_pessoa_visitacao" id="idt_pessoa_visitacao"
                                                class="select w-full sm:max-w-md min-h-12 text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40">
                                                <option value="">Sem responsável designado</option>
                                                @if(isset($visitadores))
                                                    @foreach($visitadores as $v)
                                                        @php
                                                            $nomeLabel = $v->nom_pessoa;
                                                            if ($v->parceiro) {
                                                                $nomeLabel .= ' & ' . $v->parceiro->nom_pessoa;
                                                            }
                                                            if ($v->des_endereco) {
                                                                $nomeLabel .= ' — ' . $v->des_endereco;
                                                            }
                                                        @endphp
                                                        <option value="{{ $v->idt_pessoa }}" @selected($ficha->idt_pessoa_visitacao == $v->idt_pessoa || ($v->idt_parceiro && $ficha->idt_pessoa_visitacao == $v->idt_parceiro))>
                                                            {{ $nomeLabel }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                            <button type="submit" class="btn btn-primary min-h-12 px-5 font-bold shrink-0">
                                                Designar
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if ($eventos->count() > 0)

                <form method="POST" enctype="multipart/form-data"
                    @submit="setTimeout(() => enviando = true, 50)"
                    action="{{ $ficha->exists ? route('ecc.update', $ficha) : route('ecc.store') }}"
                    class="space-y-6" novalidate>
                    @csrf
                    @if ($ficha->exists)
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

                    {{-- ===== DADOS DO(A) PARTICIPANTE ===== --}}
                    <section aria-labelledby="sec-participante" class="card bg-base-100 border border-base-300 shadow-xs">
                        <div class="card-body p-5 sm:p-6 space-y-5">
                            <h2 id="sec-participante" class="text-lg sm:text-xl font-extrabold text-base-content">
                                Dados do(a) Participante
                            </h2>

                            {{-- Foto do(a) Participante --}}
                            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-base-200/70 border border-base-300/70"
                                x-data="{ photoPreview: '{{ $ficha->foto?->med_foto ? Storage::url($ficha->foto->med_foto) : '' }}' }">
                                <div class="avatar shrink-0">
                                    <div class="w-24 rounded-full bg-base-100 ring-2 ring-base-300 flex items-center justify-center overflow-hidden">
                                        <template x-if="photoPreview">
                                            <img :src="photoPreview" alt="Foto do participante" loading="lazy"
                                                class="w-full h-full object-cover" @@error="photoPreview = ''" />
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
                                        Foto
                                    </label>
                                    <input
                                        type="file"
                                        name="med_foto"
                                        id="med_foto"
                                        accept="image/*"
                                        x-bind:disabled="bloqueado"
                                        @change="
                                            const file = $event.target.files[0];
                                            if (file) {
                                                photoPreview = URL.createObjectURL(file);
                                            } else {
                                                photoPreview = '{{ $ficha->foto?->med_foto ? Storage::url($ficha->foto->med_foto) : '' }}';
                                            }
                                        "
                                        class="file-input file-input-bordered file-input-primary w-full max-w-xs min-h-12"
                                    />
                                    @error('med_foto')
                                        <p class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- CPF --}}
                                <x-ui.input
                                    name="num_cpf_candidato"
                                    id="num_cpf_candidato"
                                    label="CPF"
                                    required
                                    aria-required="true"
                                    maxlength="14"
                                    autocomplete="off"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->num_cpf_candidato"
                                    @blur="buscarPorCpf()"
                                    placeholder="000.000.000-00"
                                />

                                {{-- Nome completo --}}
                                <x-ui.input
                                    name="nom_candidato"
                                    id="nom_candidato"
                                    label="Nome completo"
                                    required
                                    aria-required="true"
                                    maxlength="255"
                                    autocomplete="name"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->nom_candidato"
                                    placeholder="Digite o nome completo"
                                />

                                {{-- Apelido --}}
                                <x-ui.input
                                    name="nom_apelido"
                                    id="nom_apelido"
                                    label="Apelido"
                                    maxlength="100"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->nom_apelido"
                                    placeholder="Como gosta de ser chamado(a)"
                                />

                                {{-- Sexo --}}
                                <x-ui.select
                                    name="tip_genero"
                                    id="tip_genero"
                                    label="Sexo"
                                    placeholder="Selecione o sexo"
                                    required
                                    aria-required="true"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\Genero::cases() as $genero)
                                        <option value="{{ $genero->value }}" @selected(old('tip_genero', $ficha->tip_genero?->value) == $genero->value)>
                                            {{ $genero->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Data de Nascimento --}}
                                <x-ui.input
                                    name="dat_nascimento"
                                    id="dat_nascimento"
                                    label="Data de Nascimento"
                                    type="date"
                                    required
                                    aria-required="true"
                                    autocomplete="bday"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->dat_nascimento?->format('Y-m-d')"
                                />

                                {{-- Celular --}}
                                <x-ui.input
                                    name="tel_candidato"
                                    id="tel_candidato"
                                    label="Celular"
                                    type="tel"
                                    maxlength="20"
                                    autocomplete="tel"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->tel_candidato"
                                    placeholder="(61) 90000-0000"
                                />

                                {{-- Email --}}
                                <x-ui.input
                                    name="eml_candidato"
                                    id="eml_candidato"
                                    label="Email"
                                    type="email"
                                    required
                                    aria-required="true"
                                    maxlength="255"
                                    autocomplete="email"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->eml_candidato"
                                    placeholder="exemplo@email.com"
                                />

                                {{-- Profissão --}}
                                <x-ui.input
                                    name="nom_profissao"
                                    id="nom_profissao"
                                    label="Profissão"
                                    maxlength="150"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->nom_profissao"
                                    placeholder="Sua profissão"
                                />

                                {{-- É católico? --}}
                                <div class="flex flex-col justify-center">
                                    <label class="flex items-center gap-3 min-h-12 px-3 py-2 rounded-xl border border-base-300 bg-base-200/40 hover:bg-base-200/70 cursor-pointer transition-colors">
                                        <input type="hidden" name="ind_catolico" value="0">
                                        <input
                                            type="checkbox"
                                            name="ind_catolico"
                                            value="1"
                                            x-bind:disabled="bloqueado"
                                            @checked(old('ind_catolico', $ficha->ind_catolico))
                                            class="checkbox checkbox-primary @error('ind_catolico') checkbox-error @enderror"
                                        />
                                        <span class="text-sm font-semibold text-base-content">É católico(a)?</span>
                                    </label>
                                    @error('ind_catolico')
                                        <p class="mt-1 text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Habilidade Principal --}}
                                <x-ui.select
                                    name="tip_habilidade"
                                    id="tip_habilidade"
                                    label="Habilidade principal"
                                    placeholder="Selecione uma habilidade"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\HabilidadePrincipal::cases() as $habilidade)
                                        <option value="{{ $habilidade->value }}" @selected(old('tip_habilidade', $ficha->tip_habilidade?->value) == $habilidade->value)>
                                            {{ $habilidade->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Tamanho da Camiseta --}}
                                <x-ui.select
                                    name="tam_camiseta"
                                    id="tam_camiseta"
                                    label="Tamanho da Camiseta"
                                    placeholder="Selecione o tamanho"
                                    required
                                    aria-required="true"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\TamanhoCamiseta::cases() as $tamanho)
                                        <option value="{{ $tamanho->value }}" @selected(old('tam_camiseta', $ficha->tam_camiseta?->value) == $tamanho->value)>
                                            {{ $tamanho->value }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                        </div>
                    </section>

                    {{-- ===== DADOS DO(A) CÔNJUGE ===== --}}
                    <section aria-labelledby="sec-conjuge" class="card bg-base-100 border border-base-300 shadow-xs">
                        <div class="card-body p-5 sm:p-6 space-y-5">
                            <h2 id="sec-conjuge" class="text-lg sm:text-xl font-extrabold text-base-content">
                                Dados do(a) Cônjuge
                            </h2>

                            {{-- Foto do(a) Cônjuge --}}
                            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-base-200/70 border border-base-300/70"
                                x-data="{ photoPreview: '{{ $ficha->foto?->med_conjuge ? Storage::url($ficha->foto->med_conjuge) : '' }}' }">
                                <div class="avatar shrink-0">
                                    <div class="w-24 rounded-full bg-base-100 ring-2 ring-base-300 flex items-center justify-center overflow-hidden">
                                        <template x-if="photoPreview">
                                            <img :src="photoPreview" alt="Foto do cônjuge" loading="lazy"
                                                class="w-full h-full object-cover" @@error="photoPreview = ''" />
                                        </template>
                                        <template x-if="!photoPreview">
                                            <div class="w-full h-full flex items-center justify-center text-base-content/40">
                                                <x-heroicon-o-user class="size-12" aria-hidden="true" />
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <div class="w-full text-center sm:text-left space-y-2">
                                    <label for="med_conjuge" class="block text-sm font-bold text-base-content">
                                        Foto
                                    </label>
                                    <input
                                        type="file"
                                        name="med_conjuge"
                                        id="med_conjuge"
                                        accept="image/*"
                                        x-bind:disabled="bloqueado"
                                        @change="
                                            const file = $event.target.files[0];
                                            if (file) {
                                                photoPreview = URL.createObjectURL(file);
                                            } else {
                                                photoPreview = '{{ $ficha->foto?->med_conjuge ? Storage::url($ficha->foto->med_conjuge) : '' }}';
                                            }
                                        "
                                        class="file-input file-input-bordered file-input-primary w-full max-w-xs min-h-12"
                                    />
                                    @error('med_conjuge')
                                        <p class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- CPF cônjuge --}}
                                <x-ui.input
                                    name="num_cpf_conjuge"
                                    id="num_cpf_conjuge"
                                    label="CPF"
                                    required
                                    aria-required="true"
                                    maxlength="14"
                                    autocomplete="off"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->num_cpf_conjuge ?? $ficha->num_cpf_conjuge"
                                    @blur="buscarPorCpf()"
                                    placeholder="000.000.000-00"
                                />

                                {{-- Nome cônjuge --}}
                                <x-ui.input
                                    name="nom_conjuge"
                                    id="nom_conjuge"
                                    label="Nome completo"
                                    required
                                    aria-required="true"
                                    maxlength="255"
                                    autocomplete="off"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->nom_conjuge"
                                    placeholder="Digite o nome completo"
                                />

                                {{-- Apelido cônjuge --}}
                                <x-ui.input
                                    name="nom_apelido_conjuge"
                                    id="nom_apelido_conjuge"
                                    label="Apelido"
                                    maxlength="100"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->nom_apelido_conjuge"
                                    placeholder="Como gosta de ser chamado(a)"
                                />

                                {{-- Sexo cônjuge --}}
                                <x-ui.select
                                    name="tip_genero_conjuge"
                                    id="tip_genero_conjuge"
                                    label="Sexo"
                                    placeholder="Selecione o sexo"
                                    required
                                    aria-required="true"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\Genero::cases() as $genero)
                                        <option value="{{ $genero->value }}" @selected(old('tip_genero_conjuge', $ficha->fichaEcc?->tip_genero_conjuge?->value) == $genero->value)>
                                            {{ $genero->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Data de Nascimento cônjuge --}}
                                <x-ui.input
                                    name="dat_nascimento_conjuge"
                                    id="dat_nascimento_conjuge"
                                    label="Data de Nascimento"
                                    type="date"
                                    required
                                    aria-required="true"
                                    autocomplete="off"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->dat_nascimento_conjuge?->format('Y-m-d')"
                                />

                                {{-- Celular cônjuge --}}
                                <x-ui.input
                                    name="tel_conjuge"
                                    id="tel_conjuge"
                                    label="Celular"
                                    type="tel"
                                    maxlength="20"
                                    autocomplete="off"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->tel_conjuge"
                                    placeholder="(61) 90000-0000"
                                />

                                {{-- Email cônjuge --}}
                                <x-ui.input
                                    name="eml_conjuge"
                                    id="eml_conjuge"
                                    label="Email"
                                    type="email"
                                    maxlength="255"
                                    autocomplete="off"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->eml_conjuge"
                                    placeholder="exemplo@email.com"
                                />

                                {{-- Profissão cônjuge --}}
                                <x-ui.input
                                    name="nom_profissao_conjuge"
                                    id="nom_profissao_conjuge"
                                    label="Profissão"
                                    maxlength="150"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->nom_profissao_conjuge"
                                    placeholder="Profissão do cônjuge"
                                />

                                {{-- É católico? cônjuge --}}
                                <div class="flex flex-col justify-center">
                                    <label class="flex items-center gap-3 min-h-12 px-3 py-2 rounded-xl border border-base-300 bg-base-200/40 hover:bg-base-200/70 cursor-pointer transition-colors">
                                        <input type="hidden" name="ind_catolico_conjuge" value="0">
                                        <input
                                            type="checkbox"
                                            name="ind_catolico_conjuge"
                                            value="1"
                                            x-bind:disabled="bloqueado"
                                            @checked(old('ind_catolico_conjuge', $ficha->fichaEcc?->ind_catolico_conjuge))
                                            class="checkbox checkbox-primary @error('ind_catolico_conjuge') checkbox-error @enderror"
                                        />
                                        <span class="text-sm font-semibold text-base-content">É católico(a)?</span>
                                    </label>
                                    @error('ind_catolico_conjuge')
                                        <p class="mt-1 text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Habilidade Principal cônjuge --}}
                                <x-ui.select
                                    name="tip_habilidade_conjuge"
                                    id="tip_habilidade_conjuge"
                                    label="Habilidade principal"
                                    placeholder="Selecione uma habilidade"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\HabilidadePrincipal::cases() as $habilidade)
                                        <option value="{{ $habilidade->value }}" @selected(old('tip_habilidade_conjuge', $ficha->fichaEcc?->tip_habilidade_conjuge?->value) == $habilidade->value)>
                                            {{ $habilidade->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Tamanho da Camiseta cônjuge --}}
                                <x-ui.select
                                    name="tam_camiseta_conjuge"
                                    id="tam_camiseta_conjuge"
                                    label="Tamanho da Camiseta"
                                    placeholder="Selecione o tamanho"
                                    required
                                    aria-required="true"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\TamanhoCamiseta::cases() as $tamanho)
                                        <option value="{{ $tamanho->value }}" @selected(old('tam_camiseta_conjuge', $ficha->fichaEcc?->tam_camiseta_conjuge?->value) == $tamanho->value)>
                                            {{ $tamanho->value }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                        </div>
                    </section>

                    {{-- ===== OUTRAS INFORMAÇÕES ===== --}}
                    <section aria-labelledby="sec-outras-info" class="card bg-base-100 border border-base-300 shadow-xs">
                        <div class="card-body p-5 sm:p-6 space-y-5">
                            <h2 id="sec-outras-info" class="text-lg sm:text-xl font-extrabold text-base-content">
                                Outras informações
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Movimento --}}
                                <x-ui.select
                                    name="idt_movimento"
                                    id="idt_movimento"
                                    label="Movimento"
                                    placeholder="Selecione um movimento"
                                    hint="Filtra as opções de evento disponíveis."
                                    disabled
                                >
                                    @foreach ($movimentos as $movimento)
                                        <option value="{{ $movimento->idt_movimento }}" @selected(old('idt_movimento', $movimentopadrao) == $movimento->idt_movimento)>
                                            {{ $movimento->nom_movimento }} ({{ $movimento->des_sigla }})
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Evento --}}
                                <x-ui.select
                                    name="idt_evento"
                                    id="idt_evento"
                                    label="Evento"
                                    placeholder="Selecione um evento"
                                    required
                                    aria-required="true"
                                    x-model="selectedEventoId"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach ($eventos as $evento)
                                        <option value="{{ $evento->idt_evento }}" @selected(old('idt_evento', $ficha->idt_evento) == $evento->idt_evento)>
                                            {{ $evento->des_evento }} - {{ $evento->dat_inicio->format('d/m/Y') }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Como soube do evento --}}
                                <x-ui.select
                                    name="tip_como_soube"
                                    id="tip_como_soube"
                                    label="Como souberam do evento"
                                    placeholder="Selecione uma opção"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\ComoSoube::cases() as $comoSoube)
                                        <option value="{{ $comoSoube->value }}" @selected(old('tip_como_soube', $ficha->tip_como_soube?->value) == $comoSoube->value)>
                                            {{ $comoSoube->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Paróquia que frequentam --}}
                                <x-ui.input
                                    name="nom_paroquia"
                                    id="nom_paroquia"
                                    label="Paróquia que frequentam"
                                    maxlength="150"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->nom_paroquia"
                                    placeholder="Nome da paróquia"
                                />

                                {{-- Endereço --}}
                                <x-ui.input
                                    name="des_endereco"
                                    id="des_endereco"
                                    label="Endereço"
                                    required
                                    aria-required="true"
                                    maxlength="255"
                                    autocomplete="street-address"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->des_endereco"
                                    placeholder="Rua, número, bairro, cidade"
                                />

                                {{-- Estado Civil --}}
                                <x-ui.select
                                    name="tip_estado_civil"
                                    id="tip_estado_civil"
                                    label="Estado Civil"
                                    placeholder="Selecione o regime"
                                    required
                                    aria-required="true"
                                    x-bind:disabled="bloqueado"
                                >
                                    @foreach(\App\Enums\EstadoCivil::cases() as $estado)
                                        <option value="{{ $estado->value }}" @selected(old('tip_estado_civil', $ficha->fichaEcc?->tip_estado_civil?->value) == $estado->value)>
                                            {{ $estado->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                {{-- Data de casamento religioso --}}
                                <x-ui.input
                                    name="dat_casamento"
                                    id="dat_casamento"
                                    label="Data de casamento religioso"
                                    type="date"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->dat_casamento?->format('Y-m-d')"
                                />

                                {{-- Nº de filhos --}}
                                <x-ui.input
                                    name="qtd_filhos"
                                    id="qtd_filhos"
                                    label="Nº de filhos"
                                    type="number"
                                    min="0"
                                    max="20"
                                    x-model.number="qtdFilhos"
                                    x-bind:disabled="bloqueado"
                                    :value="$ficha->fichaEcc?->qtd_filhos ?? 0"
                                />

                                {{-- Falem um pouco sobre vocês --}}
                                <div class="sm:col-span-2">
                                    <fieldset class="fieldset w-full p-0">
                                        <label for="txt_observacao_sobre" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                            Falem um pouco sobre vocês
                                        </label>
                                        <textarea
                                            name="txt_observacao"
                                            id="txt_observacao_sobre"
                                            rows="4"
                                            maxlength="1000"
                                            x-bind:disabled="bloqueado"
                                            placeholder="Participam de outros movimentos? Quais habilidades vocês podem contribuir com a paróquia? Moram há quanto tempo na região?"
                                            class="textarea w-full min-h-28 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40 @error('txt_observacao') textarea-error @enderror"
                                        >{{ old('txt_observacao', $ficha->txt_observacao) }}</textarea>
                                        @error('txt_observacao')
                                            <p class="mt-1 text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                        @enderror
                                        <p class="label text-xs text-base-content/60">Máximo de 1000 caracteres</p>
                                    </fieldset>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- ===== DADOS DOS FILHOS ===== --}}
                    <div x-show="qtdFilhos > 0" x-cloak x-transition>
                        <section aria-labelledby="sec-filhos" class="card bg-base-100 border border-base-300 shadow-xs">
                            <div class="card-body p-5 sm:p-6 space-y-5">
                                <h2 id="sec-filhos" class="text-lg sm:text-xl font-extrabold text-base-content">
                                    Dados dos Filhos
                                </h2>

                                <div class="space-y-4">
                                    <template x-for="(filho, index) in Array.from({ length: qtdFilhos })" :key="index">
                                        <div class="rounded-2xl bg-base-200/60 border border-base-300 p-4 space-y-3">
                                            <h3 class="text-sm font-extrabold text-base-content" x-text="`${index + 1}º filho(a)`"></h3>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                                {{-- CPF filho --}}
                                                <fieldset class="fieldset w-full p-0">
                                                    <label :for="`num_cpf_filho_${index}`" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                                        CPF
                                                    </label>
                                                    <input
                                                        type="text"
                                                        :name="`filhos[${index}][num_cpf_filho]`"
                                                        :id="`num_cpf_filho_${index}`"
                                                        x-bind:disabled="bloqueado"
                                                        maxlength="14"
                                                        autocomplete="off"
                                                        :value="filhos[index]?.num_cpf_filho ?? ''"
                                                        placeholder="000.000.000-00"
                                                        :class="serverErrors['filhos.' + index + '.num_cpf_filho'] ? 'input-error' : ''"
                                                        class="input w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                                    />
                                                    <p x-show="serverErrors['filhos.' + index + '.num_cpf_filho']"
                                                        x-text="serverErrors['filhos.' + index + '.num_cpf_filho']?.[0]"
                                                        class="mt-1 text-xs font-medium text-error" role="alert"></p>
                                                </fieldset>

                                                {{-- Nome filho --}}
                                                <fieldset class="fieldset w-full p-0">
                                                    <label :for="`nom_filho_${index}`" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                                        Nome
                                                    </label>
                                                    <input
                                                        type="text"
                                                        :name="`filhos[${index}][nom_filho]`"
                                                        :id="`nom_filho_${index}`"
                                                        x-bind:disabled="bloqueado"
                                                        maxlength="255"
                                                        autocomplete="off"
                                                        :value="filhos[index]?.nom_filho ?? ''"
                                                        placeholder="Nome completo"
                                                        :class="serverErrors['filhos.' + index + '.nom_filho'] ? 'input-error' : ''"
                                                        class="input w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                                    />
                                                    <p x-show="serverErrors['filhos.' + index + '.nom_filho']"
                                                        x-text="serverErrors['filhos.' + index + '.nom_filho']?.[0]"
                                                        class="mt-1 text-xs font-medium text-error" role="alert"></p>
                                                </fieldset>

                                                {{-- Telefone filho --}}
                                                <fieldset class="fieldset w-full p-0">
                                                    <label :for="`tel_filho_${index}`" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                                        Telefone
                                                    </label>
                                                    <input
                                                        type="tel"
                                                        :name="`filhos[${index}][tel_filho]`"
                                                        :id="`tel_filho_${index}`"
                                                        x-bind:disabled="bloqueado"
                                                        maxlength="20"
                                                        autocomplete="off"
                                                        :value="filhos[index]?.tel_filho ?? ''"
                                                        placeholder="(61) 90000-0000"
                                                        :class="serverErrors['filhos.' + index + '.tel_filho'] ? 'input-error' : ''"
                                                        class="input w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                                    />
                                                    <p x-show="serverErrors['filhos.' + index + '.tel_filho']"
                                                        x-text="serverErrors['filhos.' + index + '.tel_filho']?.[0]"
                                                        class="mt-1 text-xs font-medium text-error" role="alert"></p>
                                                </fieldset>

                                                {{-- Email filho --}}
                                                <fieldset class="fieldset w-full p-0">
                                                    <label :for="`eml_filho_${index}`" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                                        Email
                                                    </label>
                                                    <input
                                                        type="email"
                                                        :name="`filhos[${index}][eml_filho]`"
                                                        :id="`eml_filho_${index}`"
                                                        x-bind:disabled="bloqueado"
                                                        maxlength="255"
                                                        autocomplete="off"
                                                        :value="filhos[index]?.eml_filho ?? ''"
                                                        placeholder="exemplo@email.com"
                                                        :class="serverErrors['filhos.' + index + '.eml_filho'] ? 'input-error' : ''"
                                                        class="input w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                                    />
                                                    <p x-show="serverErrors['filhos.' + index + '.eml_filho']"
                                                        x-text="serverErrors['filhos.' + index + '.eml_filho']?.[0]"
                                                        class="mt-1 text-xs font-medium text-error" role="alert"></p>
                                                </fieldset>

                                                {{-- Data de nascimento filho --}}
                                                <fieldset class="fieldset w-full p-0">
                                                    <label :for="`dat_nascimento_filho_${index}`" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                                        Data de nascimento
                                                    </label>
                                                    <input
                                                        type="date"
                                                        :name="`filhos[${index}][dat_nascimento_filho]`"
                                                        :id="`dat_nascimento_filho_${index}`"
                                                        x-bind:disabled="bloqueado"
                                                        autocomplete="off"
                                                        :value="filhos[index]?.dat_nascimento_filho ?? ''"
                                                        :class="serverErrors['filhos.' + index + '.dat_nascimento_filho'] ? 'input-error' : ''"
                                                        class="input w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                                    />
                                                    <p x-show="serverErrors['filhos.' + index + '.dat_nascimento_filho']"
                                                        x-text="serverErrors['filhos.' + index + '.dat_nascimento_filho']?.[0]"
                                                        class="mt-1 text-xs font-medium text-error" role="alert"></p>
                                                </fieldset>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </section>
                    </div>

                    {{-- ===== SAÚDE E RESTRIÇÕES ===== --}}
                    <div x-data="{
                            mostrarRestricoes: {{ old('ind_restricao', $ficha->ind_restricao ?? false) ? 'true' : 'false' }},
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
                                    x-bind:disabled="bloqueado"
                                    @checked(old('ind_restricao', $ficha->ind_restricao))
                                    class="checkbox checkbox-warning"
                                />
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="block text-sm font-extrabold text-base-content">
                                    Informações de saúde
                                </span>
                                <span id="saude-hint" class="text-xs sm:text-sm text-base-content/75">
                                    Há alguma informação sobre saúde que julgam importante sabermos? (alergias,
                                    restrições alimentares, necessidades especiais)
                                </span>
                            </div>
                            <x-heroicon-o-heart class="size-6 text-warning shrink-0" aria-hidden="true" />
                        </label>
                        @error('ind_restricao')
                            <p class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                        @enderror

                        <div
                            x-show="mostrarRestricoes"
                            x-cloak
                            x-transition
                            x-ref="restricoesContainer"
                            class="rounded-2xl bg-base-100 border border-base-300 shadow-xs p-4 sm:p-5 space-y-4"
                            role="region"
                            aria-label="Restrições e Alergias"
                        >
                            <h2 class="text-base sm:text-lg font-extrabold text-base-content">
                                Restrições e Alergias
                            </h2>

                            <div
                                x-show="mostrarRestricoes && !temRestricaoSelecionada"
                                x-transition
                                class="alert alert-error alert-soft text-xs font-semibold"
                                role="alert"
                            >
                                <x-heroicon-o-exclamation-circle class="size-5 shrink-0" aria-hidden="true" />
                                <span>Nenhuma restrição ou alergia foi informada. Desmarque a opção Informações de Saúde por favor.</span>
                            </div>

                            <div class="space-y-3">
                                @php
                                    $restricoesSelecionadas = $ficha->fichaSaude->pluck('idt_restricao')->toArray();
                                    $complementos = $ficha->fichaSaude
                                        ->pluck('txt_complemento', 'idt_restricao')
                                        ->toArray();
                                @endphp

                                @foreach ($restricoes as $restricao)
                                    @php
                                        $id = $restricao->idt_restricao;
                                        $complemento = old(
                                            "complementos.{$id}",
                                            $complementos[$id] ?? '',
                                        );
                                        if (old('_token')) {
                                            $hasOldCheck = is_array(old('restricoes')) && !empty(old("restricoes.{$id}"));
                                            $hasOldText = !empty(trim((string) old("complementos.{$id}")));
                                            $checked = $hasOldCheck || $hasOldText;
                                        } else {
                                            $checked = in_array($id, $restricoesSelecionadas) || !empty(trim((string) ($complementos[$id] ?? '')));
                                        }
                                    @endphp

                                    <div
                                        class="space-y-2 p-3 rounded-xl bg-base-200/50 border border-base-300/70"
                                        x-data="{
                                            selecionado: {{ $checked ? 'true' : 'false' }},
                                            texto: @js($complemento)
                                        }"
                                    >
                                        <label for="restricao_{{ $restricao->idt_restricao }}" class="flex items-center gap-2.5 min-h-9 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                name="restricoes[{{ $restricao->idt_restricao }}]"
                                                id="restricao_{{ $restricao->idt_restricao }}"
                                                value="1"
                                                x-model="selecionado"
                                                x-bind:disabled="bloqueado"
                                                class="checkbox checkbox-primary checkbox-sm"
                                            />
                                            <span class="badge badge-ghost badge-sm font-bold">{{ $restricao->getTipo() }}</span>
                                            <span class="text-sm font-semibold text-base-content">{{ $restricao->des_restricao }}</span>
                                        </label>

                                        <input
                                            type="text"
                                            name="complementos[{{ $restricao->idt_restricao }}]"
                                            x-model="texto"
                                            x-bind:disabled="bloqueado"
                                            @input="if(texto.trim().length > 0) selecionado = true"
                                            placeholder="Complemento ou detalhes adicionais"
                                            maxlength="255"
                                            aria-label="Complemento para {{ $restricao->des_restricao }}"
                                            class="input input-sm w-full min-h-11 bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40"
                                        />
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- ===== CONSENTIMENTO ===== --}}
                    <section aria-labelledby="sec-consentimento" class="card bg-base-100 border border-base-300 shadow-xs">
                        <div class="card-body p-5 sm:p-6 space-y-5">
                            <h2 id="sec-consentimento" class="text-lg sm:text-xl font-extrabold text-base-content">
                                Consentimento
                            </h2>

                            <div class="space-y-2">
                                <label class="flex items-start gap-3 p-3 rounded-xl border border-base-300 bg-base-200/40 hover:bg-base-200/70 cursor-pointer transition-colors">
                                    <div class="pt-0.5 shrink-0">
                                        <input type="hidden" name="ind_consentimento" value="0">
                                        <input
                                            type="checkbox"
                                            name="ind_consentimento"
                                            value="1"
                                            required
                                            aria-required="true"
                                            x-bind:disabled="bloqueado"
                                            @checked(old('ind_consentimento', $ficha->ind_consentimento))
                                            class="checkbox checkbox-primary @error('ind_consentimento') checkbox-error @enderror"
                                        />
                                    </div>
                                    <span class="text-sm sm:text-base text-base-content">
                                        Estamos cientes de que <strong>NÃO É PERMITIDO</strong> sair durante o encontro nem
                                        levar o celular para o ECC.
                                        <span class="text-error" aria-hidden="true">*</span><span class="sr-only">(obrigatório)</span>
                                    </span>
                                </label>
                                @error('ind_consentimento')
                                    <p class="text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <fieldset class="fieldset w-full p-0">
                                <label for="txt_observacao" class="fieldset-legend text-sm font-semibold text-base-content py-1">
                                    Com sinceridade na resposta (confidencial): quais os maiores problemas / dificuldades e por
                                    que vocês querem participar do ECC?
                                </label>
                                <textarea
                                    name="txt_observacao"
                                    id="txt_observacao"
                                    rows="4"
                                    maxlength="1000"
                                    x-bind:disabled="bloqueado"
                                    aria-describedby="txt_observacao_hint"
                                    placeholder="Escrevam com sinceridade. Essa resposta é confidencial."
                                    class="textarea w-full min-h-28 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary focus:outline-2 focus:outline-offset-2 focus:outline-primary/40 @error('txt_observacao') textarea-error @enderror"
                                >{{ old('txt_observacao', $ficha->txt_observacao) }}</textarea>
                                @error('txt_observacao')
                                    <p class="mt-1 text-xs font-medium text-error" role="alert">{{ $message }}</p>
                                @enderror
                                <p id="txt_observacao_hint" class="label text-xs text-base-content/60">
                                    Máximo de 1000 caracteres
                                </p>
                            </fieldset>
                        </div>
                    </section>

                    {{-- ===== AÇÕES ===== --}}
                    <div class="flex flex-col-reverse sm:flex-row gap-3 sm:justify-end pt-2">
                        <button
                            type="submit"
                            x-bind:disabled="bloqueado || enviando"
                            class="btn btn-primary min-h-12 w-full sm:w-auto px-8 font-bold gap-2"
                        >
                            <x-heroicon-o-check class="size-5" aria-hidden="true" />
                            <span x-text="enviando ? 'Salvando...' : 'Salvar'">Salvar</span>
                        </button>
                    </div>
                </form>

                {{-- ===== RESUMINDO ===== --}}
                <section aria-labelledby="sec-resumo" class="card bg-base-100 border border-base-300 shadow-xs">
                    <div class="card-body p-5 sm:p-6 space-y-4">
                        <h2 id="sec-resumo" class="text-lg sm:text-xl font-extrabold text-base-content">
                            Resumindo
                        </h2>

                        {{-- Cards de informações rápidas --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" role="list" aria-label="Informações do evento">
                            <div role="listitem" class="flex items-center gap-2.5 rounded-xl bg-base-200/60 border border-base-300 p-3">
                                <x-heroicon-o-users class="size-5 text-primary shrink-0" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="text-xs text-base-content/60">Público</p>
                                    <p class="text-xs sm:text-sm font-bold text-base-content truncate" x-text="info.faixa"></p>
                                </div>
                            </div>

                            <div role="listitem" class="flex items-center gap-2.5 rounded-xl bg-base-200/60 border border-base-300 p-3">
                                <x-heroicon-o-calendar class="size-5 text-error shrink-0" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="text-xs text-base-content/60">Inscrições até</p>
                                    <p class="text-xs sm:text-sm font-bold text-base-content truncate" x-text="info.data_limite"></p>
                                </div>
                            </div>

                            <div role="listitem" class="flex items-center gap-2.5 rounded-xl bg-base-200/60 border border-base-300 p-3">
                                <x-heroicon-o-ticket class="size-5 text-success shrink-0" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="text-xs text-base-content/60">Vagas</p>
                                    <p class="text-xs sm:text-sm font-bold text-base-content"><span x-text="info.vaga"></span> vagas</p>
                                </div>
                            </div>

                            <div role="listitem" class="flex items-center gap-2.5 rounded-xl bg-base-200/60 border border-base-300 p-3">
                                <x-heroicon-o-currency-dollar class="size-5 text-warning shrink-0" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="text-xs text-base-content/60">Taxa</p>
                                    <p class="text-xs sm:text-sm font-bold text-base-content">R$ <span x-text="info.valor"></span></p>
                                </div>
                            </div>
                        </div>

                        {{-- Datas, local, roupas, garrafinha --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="flex items-start gap-3 rounded-xl bg-base-200/60 border border-base-300 p-3.5">
                                <x-heroicon-o-calendar-days class="size-5 text-primary shrink-0 mt-0.5" aria-hidden="true" />
                                <div>
                                    <p class="text-xs text-base-content/60 mb-0.5">Datas</p>
                                    <p class="text-sm font-medium text-base-content">
                                        De <span class="font-bold" x-text="info.dat_inicio"></span> a <span class="font-bold" x-text="info.dat_termino"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 rounded-xl bg-base-200/60 border border-base-300 p-3.5">
                                <x-heroicon-o-map-pin class="size-5 text-accent shrink-0 mt-0.5" aria-hidden="true" />
                                <div>
                                    <p class="text-xs text-base-content/60 mb-0.5">Local</p>
                                    <p class="text-sm font-semibold text-base-content">Paróquia Nossa Senhora do Lago</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 rounded-xl bg-base-200/60 border border-base-300 p-3.5">
                                <x-heroicon-o-sparkles class="size-5 text-primary shrink-0 mt-0.5" aria-hidden="true" />
                                <div>
                                    <p class="text-xs text-base-content/60 mb-0.5">Roupas</p>
                                    <p class="text-sm font-semibold text-base-content">Leves e adequadas para a capela</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3 rounded-xl bg-base-200/60 border border-base-300 p-3.5">
                                <x-heroicon-o-beaker class="size-5 text-secondary shrink-0 mt-0.5" aria-hidden="true" />
                                <div>
                                    <p class="text-xs text-base-content/60 mb-0.5">Lembrete</p>
                                    <p class="text-sm font-semibold text-base-content">Leve sua garrafinha</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @else
                <div role="status" aria-live="polite" class="card bg-base-100 border-2 border-dashed border-base-300 shadow-xs">
                    <div class="card-body items-center text-center p-8 sm:p-10">
                        <x-heroicon-o-user-group class="size-12 text-base-content/35 mb-2" aria-hidden="true" />
                        <p class="text-base sm:text-lg font-bold text-base-content/80">
                            Nenhum evento disponível no momento
                        </p>
                        <p class="text-sm text-base-content/60">
                            Em breve abriremos novas inscrições
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-layouts.public>
