{{--
    A signed change. `invert` marks the metrics where a drop is the good
    outcome — cost and duration.
--}}
@props(['value' => null, 'invert' => false, 'suffix' => ''])

@php
    $direction = $value <=> 0;
    $good = $invert ? $direction < 0 : $direction > 0;

    $class = match (true) {
        $value === null || abs($value) < 0.00005 => 'text-faint',
        $good => 'text-pass',
        default => 'text-fail',
    };
@endphp

@if ($value === null)
    <span {{ $attributes->merge(['class' => 'num text-faint']) }}>&mdash;</span>
@else
    <span {{ $attributes->merge(['class' => "num {$class}"]) }}>{{ sprintf('%+.1f', $value * 100) }}{{ $suffix !== '' ? $suffix : '%' }}</span>
@endif
