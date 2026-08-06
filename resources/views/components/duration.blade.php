@props(['ms' => null])

@php
    $formatted = match (true) {
        $ms === null => null,
        $ms < 1000 => number_format($ms).'ms',
        $ms < 60_000 => number_format($ms / 1000, 1).'s',
        default => floor($ms / 60_000).'m '.number_format(fmod($ms / 1000, 60), 0).'s',
    };
@endphp

@if ($formatted === null)
    <span {{ $attributes->merge(['class' => 'num text-faint']) }}>&mdash;</span>
@else
    <span {{ $attributes->merge(['class' => 'num']) }}>{{ $formatted }}</span>
@endif
