@props([
    'name',
    'label',
    'model',
    'value' => null,
    'required' => false,
    'optional' => false,
    'hint' => null,
])

@php
    $isJalali = app(App\Support\Timezone\TimezoneContext::class)->get() === 'Asia/Tehran';
    $date = filled($value) ? Carbon\CarbonImmutable::parse($value) : null;
    $gregorianDate = $date?->format(STANDARD_DATE_FORMAT) ?? '';
    $time = $date?->format('H:i') ?? '';
    $jalaliDate = $isJalali && $gregorianDate !== ''
        ? Fooino\Core\Facades\Date::convert(
            date: $gregorianDate,
            format: 'Y/m/d',
            from: 'UTC',
            to: 'Asia/Tehran',
            fallback: '',
        )
        : '';
    $hasError = isset($errors) && $errors->has($name);
    $inputClass = 'h-10 w-full rounded-[4px] border bg-canvas px-3 text-sm text-ink placeholder:text-muted transition-colors duration-150 focus:outline-none focus:ring-1 '
        .($hasError ? 'border-negative/70 focus:border-negative focus:ring-negative/25' : 'border-line focus:border-brand/70 focus:ring-brand/30');
@endphp

@if ($isJalali)
    <div class="space-y-1.5" data-jalali-datetime-field>
        <label for="{{ $name }}" class="block text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">
            {{ $label }}@if ($required)<span class="ml-1 text-negative">*</span>@endif
        </label>

        <div class="flex gap-2">
            <input
                id="{{ $name }}"
                type="text"
                value="{{ $jalaliDate }}"
                placeholder="1404/01/01"
                autocomplete="off"
                dir="ltr"
                data-jalali-date
                data-gregorian="{{ $gregorianDate }}"
                wire:ignore
                class="min-w-0 flex-1 {{ $inputClass }} pardis-input"
            />
            <input
                type="time"
                value="{{ $time }}"
                data-jalali-time
                wire:ignore
                class="w-28 {{ $inputClass }}"
                aria-label="{{ $label }} time"
            />
        </div>

        <input type="hidden" name="{{ $name }}" value="{{ $value }}" wire:model="{{ $model }}" data-jalali-datetime-hidden />

        @if ($hint && ! $hasError)
            <p class="text-[12px] leading-4 text-muted">{{ $hint }}</p>
        @endif
        @if ($hasError)
            <p class="text-[12px] leading-4 text-negative">{{ $errors->first($name) }}</p>
        @endif
    </div>
@else
    <x-ui.input
        :name="$name"
        :label="$label"
        type="datetime-local"
        wire:model="{{ $model }}"
        :value="$value"
        :required="$required"
        :optional="$optional"
        :hint="$hint"
    />
@endif
