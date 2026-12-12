@props([
    'model',
    'label' => 'Date',
    'value' => null,
])

@php
    $isJalali = app(App\Support\Timezone\TimezoneContext::class)->get() === 'Asia/Tehran';
    $jalaliValue = $isJalali && $value
        ? Fooino\Core\Facades\Date::convert(
            date: $value,
            format: 'Y/m/d',
            from: 'UTC',
            to: 'Asia/Tehran',
            fallback: '',
        )
        : '';
    $class = 'h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[12px] text-muted focus:border-brand/60 focus:outline-none';
@endphp

<div data-jalali-field {{ $attributes->merge(['class' => 'min-w-0 flex-1']) }}>
    @if ($isJalali)
        <input
            type="text"
            value="{{ $jalaliValue }}"
            placeholder="1404/01/01"
            dir="rtl"
            autocomplete="off"
            data-jalali-date
            data-model="{{ $model }}"
            wire:ignore
            class="{{ $class }} pardis-input"
            aria-label="{{ $label }}"
        />
        <input
            type="hidden"
            value="{{ $value }}"
            wire:model.live="{{ $model }}"
            data-jalali-hidden
        />
    @else
        <input
            type="date"
            value="{{ $value }}"
            wire:model.live="{{ $model }}"
            class="{{ $class }}"
            aria-label="{{ $label }}"
        />
    @endif
</div>
