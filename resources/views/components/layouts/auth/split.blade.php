<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="canonico-light">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-base-200 text-base-content font-sans antialiased">
        <div class="relative grid min-h-dvh flex-col items-center justify-center px-6 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div class="relative hidden h-full flex-col p-10 text-primary-content bg-gradient-to-br from-primary to-violet-700 lg:flex">
                <a href="{{ route('home') }}" class="relative z-20 flex items-center gap-3 text-lg font-extrabold" wire:navigate>
                    <x-app-logo-icon class="h-10 w-auto" />
                    {{ config('app.name', 'Movimento Canônico') }}
                </a>

                @php
                    [$message, $author] = str(Illuminate\Foundation\Inspiring::quotes()->random())->explode('-');
                @endphp

                <div class="relative z-20 mt-auto">
                    <blockquote class="space-y-2">
                        <p class="text-lg font-bold leading-snug">&ldquo;{{ trim($message) }}&rdquo;</p>
                        <footer class="text-sm opacity-80">{{ trim($author) }}</footer>
                    </blockquote>
                </div>
            </div>
            <main id="main-content" class="w-full py-8 lg:p-8">
                <div class="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[360px]">
                    <a href="{{ route('home') }}" class="z-20 flex flex-col items-center gap-2 font-medium lg:hidden" wire:navigate>
                        <x-app-logo-icon class="h-12 w-auto" />
                        <span class="sr-only">{{ config('app.name', 'Movimento Canônico') }}</span>
                    </a>
                    {{ $slot }}
                </div>
            </main>
        </div>
        @livewireScripts
    </body>
</html>
