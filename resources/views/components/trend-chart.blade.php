{{--
    The hero trend. One of exactly two places the Vizra cyan→violet sweep
    appears on a screen (the other is the primary button) — it echoes the fine
    gradient linework the brand mark is drawn in.

    The baseline is drawn *on* the chart rather than quoted beside it, because
    "are we above or below the reference?" is the question the page exists to
    answer, and a dashed rule answers it without arithmetic.

    Note the absence of preserveAspectRatio="none". Stretching the viewBox to
    fill the card is the usual trick for a full-width chart, but it scales x
    and y independently — which turns every circular marker into an ellipse and
    makes the endpoint dot look like a smear. Scaling uniformly keeps the marks
    round; the card simply gets shorter as it gets narrower.
--}}
{{-- `compact` drops the caption row for the small in-table variant. --}}
@props(['values' => [], 'baseline' => null, 'width' => 1120, 'height' => 150, 'label' => null, 'compact' => false])

@php
    $chart = \Vizra\EvalsUi\Support\Trend::build(
        $values,
        $baseline,
        width: (float) $width,
        height: (float) $height,
        padTop: $compact ? 6.0 : 12.0,
        padBottom: $compact ? 6.0 : 18.0,
        padX: $compact ? 5.0 : 9.0,
    );

    $uid = 'trend-'.substr(md5(json_encode($values).$baseline.$width.$height), 0, 8);
@endphp

@if ($chart === null)
    <div {{ $attributes->merge(['class' => 'flex items-center justify-center rounded-row bg-inset/40 text-tiny text-faint']) }}
         style="min-height: {{ $height }}px">
        No completed runs yet
    </div>
@else
    <div {{ $attributes->merge(['class' => 'min-w-0']) }}>
        <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" class="block h-auto w-full"
             role="img" aria-label="{{ $label ?? 'Score across recent runs' }}">
            <defs>
                <linearGradient id="fill-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="var(--eui-c1)" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="var(--eui-c2)" stop-opacity="0"/>
                </linearGradient>
                <linearGradient id="stroke-{{ $uid }}" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%" stop-color="var(--eui-c1)"/>
                    <stop offset="100%" stop-color="var(--eui-c2)"/>
                </linearGradient>
            </defs>

            @if ($chart['baselineY'] !== null)
                <line x1="0" y1="{{ $chart['baselineY'] }}" x2="{{ $chart['width'] }}" y2="{{ $chart['baselineY'] }}"
                      stroke="var(--eui-baseline)" stroke-width="1" stroke-dasharray="4 5" opacity="0.7"/>
            @endif

            <path d="{{ $chart['area'] }}" fill="url(#fill-{{ $uid }})"/>

            <path d="{{ $chart['line'] }}" fill="none" stroke="url(#stroke-{{ $uid }})" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round"/>

            {{-- A mark per run, so the caption's run count is verifiable by eye. --}}
            @foreach (array_slice($chart['points'], 0, -1) as $point)
                <circle cx="{{ $point[0] }}" cy="{{ $point[1] }}" r="{{ $compact ? 1.8 : 2.4 }}"
                        fill="var(--eui-surface)" stroke="var(--eui-c1)" stroke-width="1.5" opacity="0.8"/>
            @endforeach

            <circle cx="{{ $chart['lastX'] }}" cy="{{ $chart['lastY'] }}" r="{{ $compact ? 5 : 7 }}" fill="var(--eui-c2)" opacity="0.18"/>
            <circle cx="{{ $chart['lastX'] }}" cy="{{ $chart['lastY'] }}" r="{{ $compact ? 2.6 : 3.2 }}" fill="var(--eui-c2)"/>
        </svg>

        @unless ($compact)
        <div class="mt-1.5 flex items-center justify-between px-0.5 font-mono text-micro text-faint">
            <span>{{ count($chart['points']) }} runs</span>
            @if ($baseline !== null)
                <span class="text-baseline">&#8213;&#8213; baseline {{ number_format($baseline * 100, 1) }}%</span>
            @endif
            <span>now</span>
        </div>
        @endunless
    </div>
@endif
