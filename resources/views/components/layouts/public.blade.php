<x-layouts.public.header :title="$title ?? null">
    <main id="main-content" class="flex-1 w-full pb-24 lg:pb-0" tabindex="-1">
        <x-ui.toast />
        {{ $slot }}
    </main>
</x-layouts.public.header>
