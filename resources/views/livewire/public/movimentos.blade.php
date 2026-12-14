<?php

use App\Models\TipoParoquia;
use App\Models\TipoMovimento;
use Livewire\Volt\Component;

new class extends Component {
    public $paroquias;
    public $paroquiaId;

    public function mount()
    {
        $this->paroquias = TipoParoquia::orderBy('nom_paroquia')->get();
        if ($this->paroquias->isNotEmpty()) {
            $this->paroquiaId = $this->paroquias->first()->idt_paroquia;
        }
    }

    public function with(): array
    {
        $movimentos = collect();

        if ($this->paroquiaId) {
            $movimentos = TipoMovimento::where('idt_paroquia', $this->paroquiaId)
                ->orderBy('idt_movimento')
                ->get();
        }

        return [
            'movimentos' => $movimentos,
        ];
    }
}; ?>

<section aria-labelledby="movimentos-title" class="w-full max-w-7xl mx-auto px-4 sm:px-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h2 id="movimentos-title" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-base-content">
                Nossos Movimentos
            </h2>
            <p class="text-sm text-base-content/70 mt-1">
                Escolha um movimento com inscrições abertas para preencher sua ficha.
            </p>
        </div>

        {{-- Seleção de Paróquia --}}
        @if ($paroquias->isNotEmpty())
            <div class="w-full sm:w-72 shrink-0">
                <label for="paroquiaId" class="sr-only">Selecione a Paróquia</label>
                <select
                    wire:model.live="paroquiaId"
                    id="paroquiaId"
                    class="select w-full min-h-12 text-base sm:text-sm bg-base-100 border-base-300 focus:border-primary"
                >
                    @foreach ($paroquias as $paroquia)
                        <option value="{{ $paroquia->idt_paroquia }}">{{ $paroquia->nom_paroquia }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    {{-- Grid de Movimentos --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6" wire:loading.class="opacity-60 transition-opacity">
        @forelse ($movimentos as $movimento)
            @php
                $imagem = null;
                if ($movimento->med_logo) {
                    $imagem = str_starts_with($movimento->med_logo, 'http')
                        ? $movimento->med_logo
                        : \Illuminate\Support\Facades\Storage::url($movimento->med_logo);
                }

                $siglaUpper = strtoupper($movimento->des_sigla);
                $corTitulo = match ($siglaUpper) {
                    'VEM' => 'text-info',
                    'SEGUE-ME' => 'text-warning',
                    'ECC' => 'text-success',
                    default => 'text-primary',
                };

                $siglaRoute = match ($siglaUpper) {
                    'SEGUE-ME' => 'sgm',
                    default => strtolower($movimento->des_sigla),
                };

                $rotaInscricao = \Illuminate\Support\Facades\Route::has("home.ficha.{$siglaRoute}")
                    ? route("home.ficha.{$siglaRoute}")
                    : null;
            @endphp

            <article class="card bg-base-100 border border-base-300 hover:border-primary/40 shadow-xs transition-colors overflow-hidden">
                <div class="card-body p-5 sm:p-6 justify-between gap-5">
                    <div class="space-y-4 text-center">
                        @if ($imagem)
                            <div class="w-full h-44 sm:h-40 rounded-2xl bg-base-200 border border-base-300/60 p-3 flex items-center justify-center overflow-hidden">
                                <img
                                    src="{{ $imagem }}"
                                    class="max-h-full max-w-full object-contain"
                                    alt="Logo {{ $movimento->nom_movimento }}"
                                    loading="lazy"
                                />
                            </div>
                        @else
                            <div class="w-full h-44 sm:h-40 rounded-2xl bg-base-200 border border-base-300/60 flex items-center justify-center text-base-content/30">
                                <x-heroicon-o-photo class="size-14" aria-hidden="true" />
                            </div>
                        @endif

                        <div>
                            <h3 class="text-xl font-extrabold {{ $corTitulo }}">
                                {{ $movimento->des_sigla }}
                            </h3>
                            <p class="text-sm text-base-content/75 mt-1">
                                {{ $movimento->nom_movimento }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-1">
                        @if ($movimento->ind_inscricao_aberta && $rotaInscricao)
                            <a href="{{ $rotaInscricao }}" class="btn btn-primary min-h-12 w-full font-bold gap-2">
                                <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                <span>Preencher Ficha</span>
                            </a>
                        @else
                            <div class="flex items-center justify-center gap-2.5 min-h-12 px-4 py-2 rounded-xl bg-error/10 border border-error/25 text-error">
                                <x-heroicon-s-lock-closed class="size-4 shrink-0" aria-hidden="true" />
                                <div class="text-left leading-tight">
                                    <p class="text-xs font-extrabold uppercase tracking-wider">Encerrado</p>
                                    <p class="text-[11px] opacity-80">Aguarde o próximo</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="md:col-span-3">
                <x-sem-registro
                    icon="sparkles"
                    title="Nenhum movimento disponível"
                    description="Nenhum movimento cadastrado para esta paróquia."
                />
            </div>
        @endforelse
    </div>
</section>
