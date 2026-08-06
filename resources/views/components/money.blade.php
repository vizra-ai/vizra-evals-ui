@props(['value' => null, 'decimals' => 4])

@if ($value === null)
    <span {{ $attributes->merge(['class' => 'num text-faint']) }}>&mdash;</span>
@else
    <span {{ $attributes->merge(['class' => 'num']) }}>${{ number_format($value, $decimals) }}</span>
@endif
