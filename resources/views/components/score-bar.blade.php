{{--
    The compact score treatment used inside dense row tables: number, spread,
    and a meter with the warn threshold marked. Same visual language as
    score-badge, one step smaller.
--}}
@props(['score' => null, 'stddev' => null])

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
        <span class="num text-small text-{{ $band }}">{{ number_format($score * 100, 1) }}</span>
        @if ($stddev !== null && $stddev > 0)
            <span class="num text-micro text-faint" title="Standard deviation across samples">&plusmn;{{ number_format($stddev * 100, 1) }}</span>
        @endif
        <span class="relative block h-[5px] w-14 shrink-0 overflow-hidden rounded-full bg-inset" aria-hidden="true">
            <span class="absolute inset-y-0 left-0 rounded-full bg-{{ $band }}" style="width: {{ round(min(1, max(0, $score)) * 100) }}%"></span>
            <span class="absolute inset-y-0 w-px bg-faint/60" style="left: {{ round($warn * 100) }}%"></span>
        </span>
    </span>
@endif
