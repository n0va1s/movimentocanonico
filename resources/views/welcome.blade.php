<x-layouts.public :title="'Movimento Canônico'">
    @php
        $slides = [
            [
                'src' => 'https://i.imgur.com/yXiQHE9.jpeg',
                'alt' => 'Jovens reunidos em oração',
            ],
            [
                'src' => 'https://i.imgur.com/FdbulA4.jpeg',
                'alt' => 'Grupo de jovens no retiro',
            ],
            [
                'src' => 'https://i.imgur.com/piduEFx.jpeg',
                'alt' => 'Celebração paroquial com jovens',
            ],
        ];
    @endphp

    <div class="w-full space-y-12 sm:space-y-16">

        {{-- ══════════════════════════════════════════════════════════════════
             HERO MOBILE-FIRST + CARROSSEL ALPINE.JS
             ══════════════════════════════════════════════════════════════════ --}}
        <section
            aria-labelledby="hero-title"
            class="w-full max-w-7xl mx-auto px-4 pt-6 sm:px-6 sm:pt-10"
        >
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                {{-- Texto e CTAs --}}
                <div class="lg:col-span-5 space-y-5">
                    <span class="badge badge-primary badge-soft font-bold gap-1.5 py-3 px-3.5 text-xs">
                        <x-heroicon-s-sparkles class="size-3.5" aria-hidden="true" />
                        Sua caminhada está aqui
                    </span>

                    <div class="space-y-3">
                        <h1 id="hero-title" class="text-3xl sm:text-4xl font-extrabold tracking-tight text-base-content leading-tight">
                            Movimente a sua Paróquia
                        </h1>
                        <p class="text-base text-base-content/75 leading-relaxed">
                            Bem-vindo! Estamos aqui para facilitar a organização de encontros paroquiais como
                            <strong class="text-base-content">VEM</strong>,
                            <strong class="text-base-content">ECC</strong> e
                            <strong class="text-base-content">Segue-Me</strong>.
                        </p>
                    </div>

                    <blockquote class="border-l-4 border-primary bg-base-100 rounded-r-2xl px-4 py-3 text-sm text-base-content/80 shadow-xs">
                        <p class="italic leading-relaxed">
                            "Não tenhais medo!", frase várias vezes repetida pelo Papa João Paulo II e
                            Francisco para encorajar os jovens de todo o mundo para que não tenham medo de buscar a Cristo.
                        </p>
                    </blockquote>

                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap gap-3 pt-1">
                        <a href="#movimentos" class="btn btn-primary min-h-12 px-6 font-bold gap-2 w-full sm:w-auto">
                            <x-heroicon-o-arrow-down-circle class="size-5" aria-hidden="true" />
                            <span>Ver Movimentos</span>
                        </a>

                        @auth
                            <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost min-h-12 px-6 border border-base-300 bg-base-100 font-bold gap-2 w-full sm:w-auto">
                                <x-heroicon-o-home class="size-5 text-primary" aria-hidden="true" />
                                <span>Ir para o Painel</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" wire:navigate class="btn btn-ghost min-h-12 px-6 border border-base-300 bg-base-100 font-bold gap-2 w-full sm:w-auto">
                                <x-heroicon-o-arrow-right-end-on-rectangle class="size-5 text-primary" aria-hidden="true" />
                                <span>Acessar Sistema</span>
                            </a>
                        @endauth
                    </div>
                </div>

                {{-- Carrossel responsivo com Alpine.js + suporte a swipe --}}
                <div class="lg:col-span-7">
                    <div
                        x-data="{
                            active: 0,
                            total: {{ count($slides) }},
                            paused: false,
                            timer: null,
                            touchStartX: 0,
                            init() {
                                this.start();
                            },
                            destroy() {
                                if (this.timer) clearInterval(this.timer);
                            },
                            start() {
                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                this.timer = setInterval(() => {
                                    if (!this.paused) this.next();
                                }, 7000);
                            },
                            goTo(i) {
                                this.active = (i + this.total) % this.total;
                            },
                            next() {
                                this.goTo(this.active + 1);
                            },
                            prev() {
                                this.goTo(this.active - 1);
                            },
                            onTouchStart(e) {
                                this.touchStartX = e.changedTouches[0].screenX;
                            },
                            onTouchEnd(e) {
                                const diff = e.changedTouches[0].screenX - this.touchStartX;
                                if (Math.abs(diff) > 40) {
                                    diff < 0 ? this.next() : this.prev();
                                }
                            }
                        }"
                        @mouseenter="paused = true"
                        @mouseleave="paused = false"
                        @focusin="paused = true"
                        @focusout="paused = false"
                        @keydown.arrow-left.prevent="prev()"
                        @keydown.arrow-right.prevent="next()"
                        @touchstart.passive="onTouchStart($event)"
                        @touchend.passive="onTouchEnd($event)"
                        role="region"
                        aria-roledescription="carousel"
                        aria-label="Carrossel de imagens do Movimento Canônico"
                        class="relative w-full overflow-hidden rounded-3xl border border-base-300 bg-base-100 shadow-sm"
                    >
                        <div
                            class="flex transition-transform duration-300 ease-out"
                            :style="`transform: translateX(-${active * 100}%)`"
                        >
                            @foreach ($slides as $i => $slide)
                                <figure class="w-full shrink-0 aspect-[16/10] sm:aspect-[16/9] bg-base-200">
                                    <img
                                        src="{{ $slide['src'] }}"
                                        alt="{{ $slide['alt'] }}"
                                        @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif
                                        class="w-full h-full object-cover"
                                    />
                                </figure>
                            @endforeach
                        </div>

                        {{-- Controles Anterior / Próxima (Touch Target >= 48px) --}}
                        <button
                            type="button"
                            @click="prev()"
                            class="btn btn-circle min-h-12 min-w-12 bg-base-100/80 hover:bg-base-100 text-base-content border-0 shadow-md backdrop-blur-xs absolute top-1/2 left-3 -translate-y-1/2 z-10"
                            aria-label="Imagem anterior"
                        >
                            <x-heroicon-o-chevron-left class="size-5" aria-hidden="true" />
                        </button>

                        <button
                            type="button"
                            @click="next()"
                            class="btn btn-circle min-h-12 min-w-12 bg-base-100/80 hover:bg-base-100 text-base-content border-0 shadow-md backdrop-blur-xs absolute top-1/2 right-3 -translate-y-1/2 z-10"
                            aria-label="Próxima imagem"
                        >
                            <x-heroicon-o-chevron-right class="size-5" aria-hidden="true" />
                        </button>

                        {{-- Indicadores --}}
                        <div
                            class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-2 px-3 py-1.5 rounded-full bg-neutral/60 backdrop-blur-xs z-10"
                            role="tablist"
                            aria-label="Selecionar imagem do carrossel"
                        >
                            @foreach ($slides as $i => $slide)
                                <button
                                    type="button"
                                    @click="goTo({{ $i }})"
                                    role="tab"
                                    :aria-selected="active === {{ $i }}"
                                    aria-label="Ir para a imagem {{ $i + 1 }}"
                                    class="h-2.5 rounded-full transition-all duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-white"
                                    :class="active === {{ $i }} ? 'w-7 bg-primary' : 'w-2.5 bg-white/60 hover:bg-white'"
                                ></button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══════════════════════════════════════════════════════════════════
             SEÇÃO: MOVIMENTOS (LIVEWIRE)
             ══════════════════════════════════════════════════════════════════ --}}
        <div id="movimentos" class="scroll-mt-20">
            <livewire:public.movimentos />
        </div>

        {{-- ══════════════════════════════════════════════════════════════════
             SEÇÃO: PERGUNTAS FREQUENTES (ABAS MOBILE-FIRST POR MOVIMENTO)
             ══════════════════════════════════════════════════════════════════ --}}
        <section
            id="faq"
            aria-labelledby="faq-title"
            class="w-full max-w-5xl mx-auto px-4 sm:px-6 space-y-6"
            x-data="{ faqTab: 'vem' }"
        >
            <div class="text-center space-y-2 max-w-2xl mx-auto">
                <span class="badge badge-accent badge-soft font-bold text-xs uppercase tracking-wider">
                    Tire suas dúvidas
                </span>
                <h2 id="faq-title" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                    Perguntas Frequentes
                </h2>
                <p class="text-sm text-base-content/70">
                    Selecione um movimento abaixo para conferir orientações sobre inscrições, datas e participação.
                </p>
            </div>

            {{-- Seletor de abas acessível (largura total no mobile) --}}
            <div
                role="tablist"
                aria-label="Filtrar perguntas frequentes por movimento"
                class="grid grid-cols-3 gap-1.5 p-1.5 rounded-2xl bg-base-100 border border-base-300 shadow-xs max-w-lg mx-auto"
            >
                <button
                    type="button"
                    role="tab"
                    id="tab-faq-vem"
                    aria-controls="panel-faq-vem"
                    :aria-selected="faqTab === 'vem'"
                    @click="faqTab = 'vem'"
                    class="min-h-12 rounded-xl text-sm font-extrabold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
                    :class="faqTab === 'vem' ? 'bg-info text-info-content shadow-xs' : 'text-base-content/75 hover:bg-base-200'"
                >
                    VEM
                </button>

                <button
                    type="button"
                    role="tab"
                    id="tab-faq-sgm"
                    aria-controls="panel-faq-sgm"
                    :aria-selected="faqTab === 'sgm'"
                    @click="faqTab = 'sgm'"
                    class="min-h-12 rounded-xl text-sm font-extrabold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
                    :class="faqTab === 'sgm' ? 'bg-warning text-warning-content shadow-xs' : 'text-base-content/75 hover:bg-base-200'"
                >
                    Segue-Me
                </button>

                <button
                    type="button"
                    role="tab"
                    id="tab-faq-ecc"
                    aria-controls="panel-faq-ecc"
                    :aria-selected="faqTab === 'ecc'"
                    @click="faqTab = 'ecc'"
                    class="min-h-12 rounded-xl text-sm font-extrabold transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-primary"
                    :class="faqTab === 'ecc' ? 'bg-success text-success-content shadow-xs' : 'text-base-content/75 hover:bg-base-200'"
                >
                    ECC
                </button>
            </div>

            {{-- Painel FAQ: VEM --}}
            <div
                id="panel-faq-vem"
                role="tabpanel"
                aria-labelledby="tab-faq-vem"
                x-show="faqTab === 'vem'"
                class="space-y-3"
            >
                <h3 class="sr-only">Perguntas Frequentes - VEM</h3>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Quem pode participar do VEM?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>Jovens entre 12 e 15 anos que desejam iniciar sua caminhada cristã.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Quantos encontros tem no ano?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>O VEM realiza 1 encontro por ano.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Como funciona o pós encontro?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>Após o VEM, realizamos encontros temáticos e momentos de espiritualização para continuar o crescimento na fé dos jovens.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Tem que pagar?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>Há uma taxa para ajudar nos custos com alimentação e materiais. Caso não consiga pagar, informe durante a confirmação — seu filho(a) não deixará de participar por esse motivo.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Precisa ser católico?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>O VEM é baseado nos valores e princípios católicos. Jovens de outras religiões são bem-vindos, desde que estejam abertos a participar e ouvir.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Precisa ter feito primeira comunhão ou crisma?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>Não é necessário ter feito a primeira comunhão ou crisma.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Se eu não puder ir no Pré-VEM, ainda posso participar do encontro?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>Infelizmente não. O Pré-VEM é um momento essencial para formação e integração dos grupos. Caso não possa participar, avise a equipe responsável pela sua confirmação.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Como peço reembolso?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <ul class="list-disc pl-5 space-y-1">
                            <li>Até 10 dias antes do encontro: reembolso de 100%;</li>
                            <li>Entre 9 e 5 dias antes do encontro: reembolso de 50%;</li>
                            <li>Entre 4 e 1 dia antes do encontro: reembolso de 25%;</li>
                            <li>Forma: PIX para a mesma conta que pagou a taxa (enviar comprovante).</li>
                        </ul>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Quais os critérios de seleção?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <ol class="list-decimal pl-5 space-y-1">
                            <li>Pais trabalhando no encontro;</li>
                            <li>Preferência pelos mais velhos;</li>
                            <li>Paroquianos do Lago Norte.</li>
                        </ol>
                    </div>
                </details>
            </div>

            {{-- Painel FAQ: Segue-Me --}}
            <div
                id="panel-faq-sgm"
                role="tabpanel"
                aria-labelledby="tab-faq-sgm"
                x-show="faqTab === 'sgm'"
                x-cloak
                class="space-y-3"
            >
                <h3 class="sr-only">Dúvidas Frequentes - Segue-Me 2026</h3>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        O que é o SEGUE-ME?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>O SEGUE-ME é um Encontro de Jovens com Cristo, um movimento nacional que proporciona momentos de espiritualidade, convivência e transformação pessoal.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Quem pode participar? (Idade e Localização)
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed space-y-2">
                        <p><strong class="text-base-content">Faixa etária:</strong> Jovens de 16 a 23 anos.</p>
                        <p><strong class="text-base-content">Localidade:</strong> Priorizamos jovens do <strong class="text-base-content">Lago Norte e Varjão</strong>. Inscritos de outros bairros próximos são avaliados caso a caso.</p>
                        <p><strong class="text-base-content">Não católicos:</strong> Podem participar! O encontro é aberto a todos que desejam viver uma experiência com Cristo.</p>
                        <p><strong class="text-base-content">Participar sozinho:</strong> Com certeza! Muitos jovens vêm sem conhecer ninguém e fazem grandes amizades durante o fim de semana.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Como faço minha inscrição e qual o valor?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed space-y-2">
                        <p><strong class="text-base-content">Prazo final:</strong> 30/06/2026.</p>
                        <p><strong class="text-base-content">Taxa:</strong> O valor é destinado aos custos de alimentação e materiais. Caso tenha dificuldade financeira, fale conosco — ninguém fica de fora por esse motivo.</p>
                        <p><strong class="text-base-content">Confirmação:</strong> Os selecionados serão contatados via telefone pela equipe organizadora.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Quais documentos são necessários?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <ul class="list-disc pl-5 space-y-1">
                            <li>Documento de identidade do participante;</li>
                            <li>Foto 3x4 (pode ser impressa em papel comum/ofício);</li>
                            <li>Ficha de inscrição com autorização dos pais (obrigatório para menores);</li>
                            <li>Comprovante de pagamento (salvo casos excepcionais).</li>
                        </ul>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Local, Data e Horários
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed space-y-2">
                        <p><strong class="text-base-content">Local:</strong> Paróquia Nossa Senhora do Lago</p>
                        <p><strong class="text-base-content">Data:</strong> 28, 29 e 30 de agosto de 2026</p>
                        <p class="font-semibold text-base-content pt-1">Horários de chegada:</p>
                        <ul class="space-y-1">
                            <li>Sexta: 19h10 às 22h00</li>
                            <li>Sábado: 07h30 às 22h00</li>
                            <li>Domingo: 07h30 às 20h00</li>
                        </ul>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        O que levar e Alimentação
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed space-y-2">
                        <p><strong class="text-base-content">Alimentação:</strong> Inclusa (Café, almoço, jantar e lanches). Existe campo na ficha para informar restrições alimentares.</p>
                        <p><strong class="text-base-content">Roupas:</strong> Confortáveis. Priorizar calças ou saias abaixo dos joelhos. Meninas devem evitar calça legging.</p>
                        <p><strong class="text-base-content">Outros:</strong> Remédios pessoais e caderno para anotações (opcional).</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Visitas, Segurança e Emergências
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed space-y-2">
                        <p><strong class="text-base-content">Visitas:</strong> Não é permitida a visita de pais ou amigos durante o encontro, salvo situações excepcionais.</p>
                        <p><strong class="text-base-content">Responsáveis:</strong> Sim, haverá adultos responsáveis e casais acompanhando os jovens durante todo o período do encontro.</p>
                        <p><strong class="text-base-content">Emergências:</strong> Em caso de necessidade, a família poderá entrar em contato com a organização através dos números fornecidos no ato da confirmação da inscrição.</p>
                    </div>
                </details>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs">
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Organização e como Servir
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed space-y-2">
                        <p><strong class="text-base-content">Posso servir em vez de participar?</strong> Para servir no Segue-Me, é necessário já ter feito o encontro (sido encontrista) anteriormente.</p>
                        <p><strong class="text-base-content">Quem organiza?</strong> A Equipe Dirigente e o Comando, com apoio dos diretores espirituais Padre André e Padre Lucas.</p>
                    </div>
                </details>
            </div>

            {{-- Painel FAQ: ECC --}}
            <div
                id="panel-faq-ecc"
                role="tabpanel"
                aria-labelledby="tab-faq-ecc"
                x-show="faqTab === 'ecc'"
                x-cloak
                class="space-y-3"
            >
                <h3 class="sr-only">Perguntas Frequentes - ECC</h3>

                <details class="collapse collapse-arrow bg-base-100 border border-base-300 shadow-xs" open>
                    <summary class="collapse-title font-bold text-sm sm:text-base text-base-content min-h-12 flex items-center">
                        Quem pode participar do ECC?
                    </summary>
                    <div class="collapse-content text-sm text-base-content/80 leading-relaxed">
                        <p>Casais de todas as idades.</p>
                    </div>
                </details>
            </div>
        </section>

        {{-- ══════════════════════════════════════════════════════════════════
             SEÇÃO: PRÓXIMOS EVENTOS + ENTRE EM CONTATO
             ══════════════════════════════════════════════════════════════════ --}}
        <section
            aria-label="Agenda e contato"
            class="w-full max-w-7xl mx-auto px-4 sm:px-6"
        >
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
                {{-- Próximos Eventos --}}
                <div class="lg:col-span-7">
                    <div class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
                        <header class="px-5 py-4 border-b border-base-300/80 flex items-center justify-between gap-3">
                            <h2 class="text-lg sm:text-xl font-extrabold text-base-content flex items-center gap-2.5">
                                <span class="flex items-center justify-center size-9 rounded-xl bg-info/15 text-info shrink-0">
                                    <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                                </span>
                                Próximos Eventos
                            </h2>
                            <span class="badge badge-ghost font-bold tabular-nums">
                                {{ $proximoseventos->count() }}
                            </span>
                        </header>

                        <div class="p-3 sm:p-5">
                            @if ($proximoseventos->isEmpty())
                                <div class="py-10 px-4 text-center">
                                    <div class="inline-flex items-center justify-center size-12 rounded-2xl bg-base-200 text-base-content/40 mb-3">
                                        <x-heroicon-o-calendar class="size-6" aria-hidden="true" />
                                    </div>
                                    <p class="text-sm font-medium text-base-content/60">
                                        Nenhum evento encontrado.
                                    </p>
                                </div>
                            @else
                                <ul class="list" role="list">
                                    @foreach ($proximoseventos as $evento)
                                        @php
                                            $dataInicio = \Carbon\Carbon::parse($evento->dat_inicio);
                                        @endphp
                                        <li class="list-row items-center px-2 py-3 hover:bg-base-200/60 rounded-xl transition-colors">
                                            <div class="shrink-0 w-12 h-12 bg-primary/10 text-primary rounded-xl flex flex-col items-center justify-center border border-primary/20">
                                                <span class="text-sm font-extrabold leading-none tabular-nums">
                                                    {{ $dataInicio->format('d') }}
                                                </span>
                                                <span class="text-[10px] uppercase font-black mt-0.5">
                                                    {{ $dataInicio->translatedFormat('M') }}
                                                </span>
                                            </div>

                                            <div class="min-w-0">
                                                <h3 class="text-sm sm:text-base font-bold text-base-content truncate">
                                                    {{ $evento->des_evento }}
                                                </h3>
                                                <p class="text-xs text-base-content/60 tabular-nums mt-0.5">
                                                    {{ $dataInicio->translatedFormat('d/m/Y') }}
                                                </p>
                                            </div>

                                            @if ($evento->movimento?->des_sigla)
                                                <x-badge-movimento :sigla="$evento->movimento->des_sigla" class="shrink-0" />
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Entre em Contato --}}
                <div id="contato" class="lg:col-span-5 scroll-mt-20">
                    <div class="card bg-base-100 border border-base-300 shadow-xs overflow-hidden">
                        <header class="px-5 py-4 border-b border-base-300/80">
                            <h2 class="text-lg sm:text-xl font-extrabold text-base-content flex items-center gap-2.5">
                                <span class="flex items-center justify-center size-9 rounded-xl bg-primary/15 text-primary shrink-0">
                                    <x-heroicon-o-envelope class="size-5" aria-hidden="true" />
                                </span>
                                Entre em Contato
                            </h2>
                        </header>

                        <div class="card-body p-5 gap-4">
                            <p class="text-sm text-base-content/70">
                                Tem alguma dúvida? Escolha o movimento e envie sua mensagem que retornaremos em breve.
                            </p>

                            <form action="{{ route('home.contato') }}" method="POST" class="space-y-3.5">
                                @csrf

                                <x-ui.input
                                    name="nom_contato"
                                    id="nom_contato"
                                    label="Nome"
                                    placeholder="Seu nome completo"
                                    autocomplete="name"
                                    required
                                />

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <x-ui.input
                                        name="tel_contato"
                                        id="tel_contato"
                                        label="Telefone"
                                        type="tel"
                                        placeholder="(00) 00000-0000"
                                        autocomplete="tel"
                                        required
                                    />

                                    <x-ui.input
                                        name="eml_contato"
                                        id="eml_contato"
                                        label="Email"
                                        type="email"
                                        placeholder="seu@email.com"
                                        autocomplete="email"
                                    />
                                </div>

                                <x-ui.select
                                    name="idt_movimento"
                                    id="idt_movimento"
                                    label="Movimento"
                                    placeholder="Selecione um movimento"
                                    required
                                >
                                    @foreach ($movimentos as $movimento)
                                        <option value="{{ $movimento->idt_movimento }}" @selected(old('idt_movimento') == $movimento->idt_movimento)>
                                            {{ $movimento->des_sigla }}
                                        </option>
                                    @endforeach
                                </x-ui.select>

                                <x-ui.textarea
                                    name="txt_mensagem"
                                    id="txt_mensagem"
                                    label="Mensagem"
                                    placeholder="Como podemos ajudar você?"
                                    rows="4"
                                    required
                                />

                                <button type="submit" class="btn btn-primary min-h-12 w-full font-bold gap-2 mt-1">
                                    <x-heroicon-o-paper-airplane class="size-5" aria-hidden="true" />
                                    <span>Enviar Mensagem</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══════════════════════════════════════════════════════════════════
             RODAPÉ — GRID 2×2 DE CARDS SOCIAIS + ASSINATURA
             ══════════════════════════════════════════════════════════════════ --}}
        @php
            $redesSociais = [
                [
                    'nome' => 'Paróquia',
                    'handle' => '@nossasenhoradolago',
                    'url' => 'https://www.instagram.com/nossasenhoradolago',
                    'rede' => 'instagram',
                    'aria' => 'Instagram da Paróquia Nossa Senhora do Lago',
                ],
                [
                    'nome' => 'VEM',
                    'handle' => '@vempnsl',
                    'url' => 'https://www.instagram.com/vempnsl',
                    'rede' => 'instagram',
                    'aria' => 'Instagram do movimento VEM',
                ],
                [
                    'nome' => 'Segue-Me',
                    'handle' => '@seguemepnsl',
                    'url' => 'https://www.instagram.com/seguemepnsl',
                    'rede' => 'instagram',
                    'aria' => 'Instagram do movimento Segue-Me',
                ],
                [
                    'nome' => 'ECC',
                    'handle' => '/lourdes.ecc',
                    'url' => 'https://www.facebook.com/lourdes.ecc/',
                    'rede' => 'facebook',
                    'aria' => 'Facebook do movimento ECC',
                ],
            ];
        @endphp

        <footer class="border-t border-base-300 bg-base-100 mt-10">
            <div class="w-full max-w-7xl mx-auto px-4 py-8 sm:px-6 sm:py-10 space-y-8">
                {{-- Bloco de Redes Sociais (2x2 no mobile, 4x1 no desktop) --}}
                <div class="space-y-4">
                    <div class="text-center sm:text-left">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-primary">
                            Acompanhe nas redes
                        </p>
                        <h2 class="text-lg sm:text-xl font-extrabold text-base-content mt-0.5">
                            Fale com a Paróquia e os Movimentos
                        </h2>
                    </div>

                    <nav aria-label="Redes sociais dos movimentos" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach ($redesSociais as $social)
                            <a
                                href="{{ $social['url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="{{ $social['aria'] }}"
                                class="group flex flex-col justify-between gap-3 rounded-2xl border border-base-300 bg-base-200/60 hover:bg-base-200 hover:border-primary/40 p-3.5 sm:p-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    @if ($social['rede'] === 'instagram')
                                        <span class="flex items-center justify-center size-10 rounded-xl bg-pink-500/12 text-pink-600 dark:text-pink-400 shrink-0">
                                            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M7.75 2A5.75 5.75 0 0 0 2 7.75v8.5A5.75 5.75 0 0 0 7.75 22h8.5A5.75 5.75 0 0 0 22 16.25v-8.5A5.75 5.75 0 0 0 16.25 2h-8.5ZM4.5 7.75a3.25 3.25 0 0 1 3.25-3.25h8.5a3.25 3.25 0 0 1 3.25 3.25v8.5a3.25 3.25 0 0 1-3.25 3.25h-8.5a3.25 3.25 0 0 1-3.25-3.25v-8.5Zm7.5 1.25a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm0 1.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM17.5 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="flex items-center justify-center size-10 rounded-xl bg-info/15 text-info shrink-0">
                                            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M22 12a10 10 0 1 0-11.5 9.9v-7h-2v-2.9h2v-2.2c0-2 1.2-3.1 3-3.1.9 0 1.8.1 1.8.1v2h-1c-1 0-1.3.6-1.3 1.2v1.9h2.2l-.4 2.9h-1.8v7A10 10 0 0 0 22 12Z" />
                                            </svg>
                                        </span>
                                    @endif

                                    <x-heroicon-o-arrow-up-right class="size-4 text-base-content/35 group-hover:text-primary transition-colors shrink-0" aria-hidden="true" />
                                </div>

                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-base-content truncate">
                                        {{ $social['nome'] }}
                                    </p>
                                    <p class="text-xs font-medium text-base-content/60 truncate mt-0.5">
                                        {{ $social['handle'] }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Assinatura + Atalhos Rápidos --}}
                <div class="pt-6 border-t border-base-300/80 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <x-app-logo-icon class="h-8 w-auto shrink-0" />
                        <div class="text-left leading-tight">
                            <p class="text-sm font-extrabold text-base-content">Movimento - Canônico</p>
                            <p class="text-xs text-base-content/60">Paróquia Nossa Senhora do Lago</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 text-xs font-bold text-base-content/70">
                        <a href="#movimentos" class="btn btn-ghost btn-sm min-h-11 rounded-xl">Movimentos</a>
                        <a href="#faq" class="btn btn-ghost btn-sm min-h-11 rounded-xl">Dúvidas</a>
                        <a href="#contato" class="btn btn-ghost btn-sm min-h-11 rounded-xl">Contato</a>
                    </div>
                </div>
            </div>
        </footer>

    </div>
</x-layouts.public>
