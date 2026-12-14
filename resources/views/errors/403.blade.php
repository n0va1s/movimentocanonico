<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="canonico-light">

<head>
    @include('partials.head', ['title' => 'Sem Autorização'])
</head>

<body class="min-h-dvh bg-base-200 text-base-content flex items-center justify-center p-6 antialiased font-sans">
    <main class="max-w-md w-full text-center space-y-6">
        <div class="inline-flex items-center justify-center size-20 rounded-3xl bg-error/15 text-error border border-error/25 shadow-sm">
            <x-heroicon-o-lock-closed class="size-10" aria-hidden="true" />
        </div>

        <div class="space-y-2">
            <h1 class="text-3xl font-extrabold text-base-content tracking-tight">
                Sem Autorização
            </h1>
            <p class="text-base-content/70 text-sm max-w-sm mx-auto leading-relaxed">
                {{ $exception->getMessage() ?: 'Você não tem permissão para acessar esta página ou recurso.' }}
            </p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
            <a href="javascript:history.back()" class="btn btn-ghost min-h-12 border border-base-300 font-semibold gap-2">
                <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
                Voltar
            </a>

            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="btn btn-primary min-h-12 font-bold gap-2">
                <x-heroicon-o-home class="size-4" aria-hidden="true" />
                Ir para o Painel
            </a>
        </div>
    </main>
</body>

</html>
