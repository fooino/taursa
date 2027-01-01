@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'neutral',
    'icon' => null,
    'title' => null,
    'formula' => null,
])

@php
    $tones = [
        'neutral' => 'text-ink',
        'positive' => 'text-positive',
        'negative' => 'text-negative',
        'brand' => 'text-brand',
    ];
@endphp

<div class="relative border border-line bg-surface p-5">
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-center gap-1.5">
            <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-muted">{{ $label }}</p>
            @if ($title)
                <x-ui.popover :title="$title" :formula="$formula" />
            @endif
        </div>
        <div class="flex items-center gap-2">
            @isset($badge)
                {{ $badge }}
            @endisset

            @if ($icon)
                <x-ui.icon :name="$icon" class="size-4 text-muted" />
            @endif
        </div>
    </div>

    <p {{ $attributes->merge(['class' => 'tabular mt-4 text-2xl font-semibold tracking-[-0.03em] '.($tones[$tone] ?? $tones['neutral'])]) }}>
        {{ $value }}
    </p>

    @if ($hint)
        <p class="mt-1 text-[12px] leading-4 text-muted">{{ $hint }}</p>
    @endif
</div>
