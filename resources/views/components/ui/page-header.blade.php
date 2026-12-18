@props([
    'title',
    'description' => null,
])

<div class="flex w-full flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <h1 class="text-[26px] font-semibold leading-tight tracking-[-0.04em] text-ink sm:text-[32px]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-4xl text-sm leading-6 text-muted">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
