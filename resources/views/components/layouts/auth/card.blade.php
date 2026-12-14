<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="canonico-light">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-base-200 text-base-content font-sans antialiased">
        <main id="main-content" class="flex min-h-dvh flex-col items-center justify-center gap-6 px-4 py-8 sm:p-10 pb-safe">
            <div class="flex w-full max-w-md flex-col gap-6">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <x-app-logo-icon class="h-14 w-auto" />
                    <span class="sr-only">{{ config('app.name', 'Movimento Canônico') }}</span>
                </a>

                <div class="card bg-base-100 border border-base-300 shadow-sm">
                    <div class="card-body p-6 sm:p-8">{{ $slot }}</div>
                </div>
            </div>
        </main>
        @livewireScripts
    </body>
</html>
