@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center space-y-1">
    <h1 class="text-2xl font-extrabold tracking-tight text-base-content">{{ $title }}</h1>
    <p class="text-sm text-base-content/65">{{ $description }}</p>
</div>
