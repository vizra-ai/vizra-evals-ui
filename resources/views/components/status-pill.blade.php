{{--
    Status, encoded in colour AND form.

    Two deliberate choices:

    - `running` carries no hue. The accent means "interactive" and nothing
      else, so liveness is signalled by the pulsing dot instead. Motion is a
      stronger signal than colour anyway, and it saves a sixth semantic hue.
    - `stale` and `error` are different conditions and no longer share one
      treatment. Both sit in the warn family, but stale is outlined and
      unfilled — it's a run we've lost track of, not a run that broke.
--}}
@props(['status', 'stale' => false])

@php
    [$classes, $label, $pulse] = match (true) {
        $stale => ['border border-dashed border-warn-edge text-warn', 'stale', false],
        $status === 'running' => ['bg-inset text-ink', 'running', true],
        $status === 'completed' => ['bg-pass-soft text-pass', 'completed', false],
        $status === 'passed' => ['bg-pass-soft text-pass', 'passed', false],
        $status === 'failed' => ['bg-fail-soft text-fail', 'failed', false],
        $status === 'error' => ['bg-warn-soft text-warn', 'error', false],
        $status === 'skipped' => ['bg-inset text-faint', 'skipped', false],
        default => ['bg-inset text-muted', $status, false],
    };
@endphp

<span {{ $attributes->merge(['class' => "chip {$classes}"]) }}>
    @if ($pulse)
        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-pass"></span>
    @endif
    {{ $label }}
</span>
