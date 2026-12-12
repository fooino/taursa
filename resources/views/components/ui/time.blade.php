@if ($iso === null)
    <span {{ $attributes->merge(['class' => 'text-[14px] text-muted']) }}>—</span>
@else
    <time
        datetime="{{ $iso }}"
        title="{{ $utc }}"
        {{ $attributes->merge(['class' => 'tabular text-[14px] text-muted']) }}
    >{{ $label }}</time>
@endif
