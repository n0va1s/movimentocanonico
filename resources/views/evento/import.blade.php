<x-layouts.mobile title="Importar Planilhas de Eventos">
    <section class="w-full max-w-6xl mx-auto px-4 py-4 sm:px-6 sm:py-6 space-y-5 sm:space-y-6">

        {{-- Breadcrumbs --}}
        <nav aria-label="Navegação estrutural" class="breadcrumbs text-sm text-base-content/70 py-0">
            <ul>
                <li>
                    <a href="/" wire:navigate class="inline-flex items-center gap-1 hover:text-primary" aria-label="Início">
                        <x-heroicon-o-home class="size-4" aria-hidden="true" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('configuracoes.index') }}" wire:navigate class="hover:text-primary">
                        Configurações
                    </a>
                </li>
                <li aria-current="page" class="font-semibold text-base-content">
                    Importar Planilhas
                </li>
            </ul>
        </nav>

        {{-- Cabeçalho Principal --}}
        <header class="border-b border-base-300/80 pb-5">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-base-content tracking-tight flex items-center gap-3">
                <span class="flex items-center justify-center size-10 rounded-xl bg-primary/15 text-primary shrink-0">
                    <x-heroicon-o-arrow-up-tray class="size-6" aria-hidden="true" />
                </span>
                <span>Importar Planilhas de Eventos</span>
            </h1>
            <p class="text-sm sm:text-base text-base-content/70 mt-2">
                Cadastre e atualize participantes e trabalhadores em lote (lotes de 50) vinculados a um evento ativo. O sistema verifica automaticamente duplicidades por CPF ou e-mail, vincula usuários e pessoas, e gera logs detalhados do processamento.
            </p>
        </header>

        {{-- Alerta de Informações Gerais --}}
        <div role="region" aria-label="Regras de processamento importantes" class="alert alert-info alert-soft items-start border border-info/25 text-sm">
            <x-heroicon-o-information-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
            <div class="space-y-1.5 min-w-0">
                <p class="font-bold">Regras de Processamento Importantes:</p>
                <ul class="list-disc ml-5 space-y-1">
                    <li><strong>Verificação de Cadastro:</strong> Se a pessoa já estiver cadastrada (mesmo CPF ou e-mail), seus dados cadastrais básicos serão atualizados. Caso contrário, um novo registro de Pessoa será criado.</li>
                    <li><strong>Vínculo de Usuário:</strong> Para toda Pessoa (nova ou existente) vinculada à importação, o sistema garante que haverá um Usuário (<code class="bg-base-100/70 px-1 py-0.5 rounded font-mono text-xs">User</code>) criado e devidamente associado.</li>
                    <li><strong>Senha Temporária:</strong> Novos usuários gerados terão uma senha provisória correspondente à sua data de nascimento (formato: <code class="bg-base-100/70 px-1 py-0.5 rounded font-mono text-xs">AAAAMMDD</code>).</li>
                    <li><strong>Relatórios de Log:</strong> O resultado completo do processamento de cada linha fica disponível em tempo real na pasta <code class="bg-base-100/70 px-1 py-0.5 rounded font-mono text-xs">storage/logs</code> (arquivos <code class="bg-base-100/70 px-1 py-0.5 rounded font-mono text-xs">import_participantes.log</code> e <code class="bg-base-100/70 px-1 py-0.5 rounded font-mono text-xs">import_trabalhadores.log</code>).</li>
                </ul>
            </div>
        </div>

        {{-- Alertas de Sucesso / Erro --}}
        @if (session('success'))
            <div role="status" class="alert alert-success alert-soft items-start border border-success/30 text-sm whitespace-pre-line">
                <x-heroicon-o-check-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                <div class="min-w-0">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="alert alert-error alert-soft items-start border border-error/30 text-sm whitespace-pre-line">
                <x-heroicon-o-x-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                <div class="min-w-0">{{ session('error') }}</div>
            </div>
        @endif

        {{-- Grid de Uploads --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">

            {{-- Painel 1: Importar Participantes --}}
            <article class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-base-300/80 flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base sm:text-lg font-extrabold text-base-content flex items-center gap-2">
                            <x-heroicon-o-users class="size-5 text-primary shrink-0" aria-hidden="true" />
                            <span>1. Importar Participantes</span>
                        </h2>
                        <p class="text-xs text-base-content/65 mt-1">
                            Inscreva participantes em massa em um evento ativo.
                        </p>
                    </div>
                    <a
                        href="{{ route('eventos.importar.modelo-participantes') }}"
                        class="btn btn-ghost btn-sm min-h-11 text-primary font-bold gap-1.5 shrink-0"
                        title="Baixar Planilha Modelo"
                    >
                        <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                        <span>Modelo CSV</span>
                    </a>
                </div>

                <form
                    method="POST"
                    action="{{ route('eventos.importar.participantes') }}"
                    enctype="multipart/form-data"
                    x-data="{ fileName: '', submitting: false }"
                    @submit="submitting = true"
                    class="card-body p-5 sm:p-6 flex-1 flex flex-col justify-between gap-5"
                >
                    @csrf

                    <div class="space-y-4">
                        {{-- Seleção de Evento --}}
                        <x-ui.select
                            id="evento_participantes"
                            name="evento_id"
                            label="Selecione o Evento Ativo"
                            placeholder="Selecione o evento de destino..."
                            hint="Apenas eventos futuros ou em andamento são listados aqui."
                            required
                        >
                            @forelse ($eventosAtivos as $ev)
                                <option value="{{ $ev->idt_evento }}" @selected(old('evento_id') == $ev->idt_evento)>
                                    {{ $ev->des_evento }} ({{ $ev->movimento->des_sigla }} - {{ $ev->getDataInicioFormatada() }})
                                </option>
                            @empty
                                <option value="" disabled>{{ __('messages.empty.evento.no_active') }}</option>
                            @endforelse
                        </x-ui.select>

                        {{-- Arquivo --}}
                        <div>
                            <label
                                for="arquivo_participantes"
                                class="cursor-pointer block p-5 rounded-xl border-2 border-dashed text-center transition-colors focus-within:outline-2 focus-within:outline-primary
                                    @error('arquivo_participantes') border-error bg-error/5
                                    @else border-base-300 bg-base-200/60 hover:bg-base-200 hover:border-primary/50 @enderror"
                            >
                                <x-heroicon-o-document-text class="size-8 mx-auto text-base-content/45 mb-2" aria-hidden="true" />
                                <span class="text-sm font-bold text-base-content block mb-1">Escolher planilha CSV</span>
                                <span class="text-xs text-base-content/60 block">Arquivos do tipo .csv separados por ; ou ,</span>
                                <span
                                    x-show="fileName"
                                    x-cloak
                                    x-text="fileName"
                                    class="text-xs text-primary mt-2 block font-bold break-all"
                                ></span>
                            </label>
                            <input
                                type="file"
                                id="arquivo_participantes"
                                name="arquivo_participantes"
                                accept=".csv,text/csv"
                                class="sr-only"
                                @change="fileName = $event.target.files[0]?.name || ''"
                            />
                            @error('arquivo_participantes')
                                <p role="alert" class="text-xs font-medium text-error mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-4 border-t border-base-300/80">
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="btn btn-primary min-h-12 w-full font-bold gap-2"
                        >
                            <span x-show="submitting" x-cloak class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                            <x-heroicon-o-arrow-up-on-square x-show="!submitting" class="size-5" aria-hidden="true" />
                            <span>Iniciar Importação de Participantes</span>
                        </button>
                    </div>
                </form>
            </article>

            {{-- Painel 2: Importar Trabalhadores --}}
            <article class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-base-300/80 flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base sm:text-lg font-extrabold text-base-content flex items-center gap-2">
                            <x-heroicon-o-briefcase class="size-5 text-success shrink-0" aria-hidden="true" />
                            <span>2. Importar Trabalhadores</span>
                        </h2>
                        <p class="text-xs text-base-content/65 mt-1">
                            Aloque equipes e trabalhadores em massa em um evento ativo.
                        </p>
                    </div>
                    <a
                        href="{{ route('eventos.importar.modelo-trabalhadores') }}"
                        class="btn btn-ghost btn-sm min-h-11 text-success font-bold gap-1.5 shrink-0"
                        title="Baixar Planilha Modelo"
                    >
                        <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                        <span>Modelo CSV</span>
                    </a>
                </div>

                <form
                    method="POST"
                    action="{{ route('eventos.importar.trabalhadores') }}"
                    enctype="multipart/form-data"
                    x-data="{ fileName: '', submitting: false }"
                    @submit="submitting = true"
                    class="card-body p-5 sm:p-6 flex-1 flex flex-col justify-between gap-5"
                >
                    @csrf

                    <div class="space-y-4">
                        {{-- Seleção de Evento --}}
                        <x-ui.select
                            id="evento_trabalhadores"
                            name="evento_id"
                            label="Selecione o Evento Ativo"
                            placeholder="Selecione o evento de destino..."
                            hint="Apenas eventos futuros ou em andamento são listados aqui."
                            required
                        >
                            @forelse ($eventosAtivos as $ev)
                                <option value="{{ $ev->idt_evento }}" @selected(old('evento_id') == $ev->idt_evento)>
                                    {{ $ev->des_evento }} ({{ $ev->movimento->des_sigla }} - {{ $ev->getDataInicioFormatada() }})
                                </option>
                            @empty
                                <option value="" disabled>{{ __('messages.empty.evento.no_active') }}</option>
                            @endforelse
                        </x-ui.select>

                        {{-- Arquivo --}}
                        <div>
                            <label
                                for="arquivo_trabalhadores"
                                class="cursor-pointer block p-5 rounded-xl border-2 border-dashed text-center transition-colors focus-within:outline-2 focus-within:outline-primary
                                    @error('arquivo_trabalhadores') border-error bg-error/5
                                    @else border-base-300 bg-base-200/60 hover:bg-base-200 hover:border-success/50 @enderror"
                            >
                                <x-heroicon-o-document-text class="size-8 mx-auto text-base-content/45 mb-2" aria-hidden="true" />
                                <span class="text-sm font-bold text-base-content block mb-1">Escolher planilha CSV</span>
                                <span class="text-xs text-base-content/60 block">Arquivos do tipo .csv separados por ; ou ,</span>
                                <span
                                    x-show="fileName"
                                    x-cloak
                                    x-text="fileName"
                                    class="text-xs text-success mt-2 block font-bold break-all"
                                ></span>
                            </label>
                            <input
                                type="file"
                                id="arquivo_trabalhadores"
                                name="arquivo_trabalhadores"
                                accept=".csv,text/csv"
                                class="sr-only"
                                @change="fileName = $event.target.files[0]?.name || ''"
                            />
                            @error('arquivo_trabalhadores')
                                <p role="alert" class="text-xs font-medium text-error mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-4 border-t border-base-300/80">
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="btn btn-primary min-h-12 w-full font-bold gap-2"
                        >
                            <span x-show="submitting" x-cloak class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                            <x-heroicon-o-arrow-up-on-square x-show="!submitting" class="size-5" aria-hidden="true" />
                            <span>Iniciar Importação de Trabalhadores</span>
                        </button>
                    </div>
                </form>
            </article>

        </div>

        {{-- Explicação dos Campos --}}
        @php
            $colunasCsv = [
                [
                    'coluna' => 'CPF',
                    'obrigatorio' => 'Não (Recomendável)',
                    'required' => false,
                    'formato' => 'Apenas números ou formato padrão: xxx.xxx.xxx-xx. É usado para verificar duplicidades.',
                    'destino' => 'pessoa.num_cpf_pessoa',
                ],
                [
                    'coluna' => 'Nome',
                    'obrigatorio' => 'Sim',
                    'required' => true,
                    'formato' => 'Nome completo da pessoa. Ex: Maria da Silva.',
                    'destino' => 'pessoa.nom_pessoa',
                ],
                [
                    'coluna' => 'Email',
                    'obrigatorio' => 'Sim',
                    'required' => true,
                    'formato' => 'Endereço de e-mail válido. Ex: maria@gmail.com. Usado para criar o Usuário e login.',
                    'destino' => 'pessoa.eml_pessoa, users.email',
                ],
                [
                    'coluna' => 'Data Nascimento',
                    'obrigatorio' => 'Sim',
                    'required' => true,
                    'formato' => 'Formatos válidos: DD/MM/AAAA ou AAAA-MM-DD. Usado para gerar a senha padrão de acesso.',
                    'destino' => 'pessoa.dat_nascimento',
                ],
                [
                    'coluna' => 'Genero',
                    'obrigatorio' => 'Não',
                    'required' => false,
                    'formato' => 'M (Masculino) ou F (Feminino).',
                    'destino' => 'pessoa.tip_genero',
                ],
                [
                    'coluna' => 'Tamanho Camiseta',
                    'obrigatorio' => 'Não',
                    'required' => false,
                    'formato' => 'Tamanhos padrão: PP, P, M, G, GG, EG.',
                    'destino' => 'pessoa.tam_camiseta',
                ],
                [
                    'coluna' => 'Cor Troca',
                    'obrigatorio' => 'Não (Apenas Partic.)',
                    'required' => false,
                    'formato' => 'Cores de troca aceitas: vermelha, azul, verde, amarela, laranja.',
                    'destino' => 'participante.tip_cor_troca',
                ],
                [
                    'coluna' => 'Equipe',
                    'obrigatorio' => 'Sim (Apenas Trab.)',
                    'required' => true,
                    'formato' => 'Nome exato ou termo parcial do grupo da equipe (deve existir no movimento). Ex: Bandinha. Ou o ID numérico.',
                    'destino' => 'trabalhador.idt_equipe',
                ],
                [
                    'coluna' => 'Taxa Pagou / Presente / Coordenador...',
                    'obrigatorio' => 'Não',
                    'required' => false,
                    'formato' => 'Campos lógicos e booleanos de controle. Aceita: Sim, Não, 1, 0, S, N.',
                    'destino' => 'Relacionamentos específicos',
                ],
            ];
        @endphp

        <section class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden" aria-labelledby="heading-guia-csv">
            <div class="px-5 py-4 border-b border-base-300/80">
                <h2 id="heading-guia-csv" class="text-base sm:text-lg font-extrabold text-base-content flex items-center gap-2">
                    <x-heroicon-o-table-cells class="size-5 text-info shrink-0" aria-hidden="true" />
                    <span>Guia de Colunas do CSV e Formatações</span>
                </h2>
                <p class="text-xs sm:text-sm text-base-content/70 mt-1">
                    Para que o importador funcione corretamente, certifique-se de que os cabeçalhos do seu arquivo correspondam a um dos termos reconhecidos abaixo. Cabeçalhos com acentos ou variações de maiúsculas/minúsculas são resolvidos de forma inteligente pelo sistema.
                </p>
            </div>

            {{-- Lista Mobile (< md) --}}
            <ul class="md:hidden divide-y divide-base-300/80" role="list">
                @foreach ($colunasCsv as $col)
                    <li class="p-4 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-sm text-base-content">{{ $col['coluna'] }}</span>
                            <span class="badge badge-sm shrink-0 {{ $col['required'] ? 'badge-error badge-soft font-bold' : 'badge-ghost' }}">
                                {{ $col['obrigatorio'] }}
                            </span>
                        </div>
                        <p class="text-xs text-base-content/80 leading-relaxed">{{ $col['formato'] }}</p>
                        <p class="font-mono text-[11px] text-base-content/60 break-all">{{ $col['destino'] }}</p>
                    </li>
                @endforeach
            </ul>

            {{-- Tabela Desktop (>= md) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="table table-zebra text-sm">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-base-content/60">
                            <th>Coluna na Planilha</th>
                            <th>Obrigatório</th>
                            <th>Valores Aceitos e Formatos</th>
                            <th>Onde é salvo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($colunasCsv as $col)
                            <tr>
                                <td class="font-mono font-bold text-base-content">{{ $col['coluna'] }}</td>
                                <td>
                                    <span class="badge badge-sm {{ $col['required'] ? 'badge-error badge-soft font-bold' : 'badge-ghost' }}">
                                        {{ $col['obrigatorio'] }}
                                    </span>
                                </td>
                                <td class="text-base-content/80">{{ $col['formato'] }}</td>
                                <td class="font-mono text-xs text-base-content/65">{{ $col['destino'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</x-layouts.mobile>
