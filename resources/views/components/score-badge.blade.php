{{--
    A score, its spread, and a meter.

    The meter used to be a 40px SVG gauge with two threshold ticks 8px apart,
    encoding a number that was already printed immediately to its left — at
    that size the ticks were sub-pixel and the whole mark was decoration. It's
    now a real bar wide enough to read: fill for the score, a hairline at the
    warn threshold so "how close to failing?" is answerable at a glance.
--}}
@props(['score' => null, 'stddev' => null, 'meter' => true])

@php
    $good = (float) config('evals-ui.thresholds.good', 0.9);
    $warn = (float) config('evals-ui.thresholds.warn', 0.7);

    $band = $score === null ? null : match (true) {
        $score >= $good => 'pass',
        $score >= $warn => 'warn',
        default => 'fail',
    };
@endphp

@if ($score === null)
    <span {{ $attributes->merge(['class' => 'num text-faint']) }}>&mdash;</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 whitespace-nowrap']) }}>
        <span class="num text-{{ $band }}">{{ number_format($score * 100, 1) }}%</span>

        @if ($stddev !== null && $stddev > 0)
            <span class="num text-tiny text-faint" title="Standard deviation across samples">&plusmn;{{ number_format($stddev * 100, 1) }}</span>
        @endif

        @if ($meter)
            <span class="relative block h-[5px] w-14 shrink-0 overflow-hidden rounded-full bg-inset" aria-hidden="true">
                <span class="absolute inset-y-0 left-0 rounded-full bg-{{ $band }}" style="width: {{ round(min(1, max(0, $score)) * 100) }}%"></span>
                <span class="absolute inset-y-0 w-px bg-faint/60" style="left: {{ round($warn * 100) }}%"></span>
            </span>
        @endif
    </span>
@endif
