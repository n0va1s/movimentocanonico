<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="canonico-light">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-base-200 text-base-content font-sans antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-primary btn-sm">
            Pular para o conteúdo
        </a>

        <main id="main-content" class="flex min-h-dvh flex-col items-center justify-center px-4 py-8 sm:p-10 pb-safe">
            <div class="w-full max-w-sm space-y-6">
                <div class="flex flex-col items-center gap-2">
                    <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 rounded-2xl p-2 focus-visible:outline-2 focus-visible:outline-primary" wire:navigate>
                        <x-app-logo-icon class="h-14 w-auto" />
                        <span class="sr-only">{{ config('app.name', 'Movimento Canônico') }}</span>
                    </a>
                </div>

                <div class="card bg-base-100 border border-base-300 shadow-sm">
                    <div class="card-body p-6 sm:p-7 gap-5">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </main>
        @livewireScripts
    </body>
</html>
