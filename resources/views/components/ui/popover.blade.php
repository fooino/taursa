@props([
    'title',
    'formula' => null,
    'width' => 'w-72',
])

<span
    class="relative inline-flex"
    x-data="{ open: false }"
    @mouseenter="open = true"
    @mouseleave="open = false"
>
    <button
        type="button"
        class="inline-flex size-4 cursor-pointer items-center justify-center rounded-full border border-line text-[10px] font-semibold text-muted transition-colors hover:border-brand/50 hover:text-brand"
        @focus="open = true"
        @blur="open = false"
        @click="open = ! open"
        aria-label="{{ $title }}"
    >
        ?
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.150ms
        class="absolute left-0 top-full z-30 mt-2 {{ $width }} border border-line bg-canvas p-3 text-left text-[12px] font-normal normal-case leading-5 tracking-normal text-muted shadow-2xl"
    >
        <p class="font-medium text-ink">{{ $title }}</p>
        @if ($formula)
            <p class="mt-2 border-t border-line pt-2 text-[11px] text-muted">{{ $formula }}</p>
        @endif
    </div>
</span>
