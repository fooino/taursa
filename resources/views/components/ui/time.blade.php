@if ($iso === null)
    <span {{ $attributes->merge(['class' => 'text-muted']) }}>—</span>
@else
    <time
        datetime="{{ $iso }}"
        title="{{ $utc }}"
        {{ $attributes->merge(['class' => 'tabular text-[12px] text-muted']) }}
    >{{ $label }}</time>
@endif
