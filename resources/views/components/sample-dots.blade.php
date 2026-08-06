{{--
    One dot per sample, so the shape of a row's outcome reads before the
    numbers do: eight solid greens is a different picture from four greens and
    four reds, even at identical pass rates.
--}}
@props(['passed' => 0, 'samples' => 0, 'errors' => 0])

@php
    $failed = max(0, $samples - $passed - $errors);

    $label = match (true) {
        $samples > 0 && $passed >= $samples => 'text-pass',
        $errors > 0 => 'text-warn',
        $passed > 0 => 'text-warn',
        default => 'text-fail',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-[5px] whitespace-nowrap']) }}>
    @for ($i = 0; $i < min($passed, 8); $i++)
        <span class="inline-block h-[7px] w-[7px] rounded-full bg-pass"></span>
    @endfor
    @for ($i = 0; $i < min($errors, 8); $i++)
        <span class="inline-block h-[7px] w-[7px] rounded-full bg-warn"></span>
    @endfor
    @for ($i = 0; $i < min($failed, 8); $i++)
        <span class="inline-block h-[7px] w-[7px] rounded-full bg-fail"></span>
    @endfor
    <span class="num ml-[3px] text-tiny {{ $label }}">{{ $passed }}/{{ $samples }}</span>
</span>
