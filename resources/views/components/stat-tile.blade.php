{{--
    A labelled figure. The value size lives here rather than at the call site —
    every consumer used to override the tile's own `text-lead` with its own
    arbitrary size, which is how a type scale rots.
--}}
@props(['label'])

<div {{ $attributes->merge(['class' => 'card px-5 py-4']) }}>
    <div class="eyebrow mb-2">{{ $label }}</div>
    <div class="flex items-baseline gap-2 text-lead">
        {{ $slot }}
    </div>
    @isset($sub)
        <div class="mt-1 text-tiny text-muted">{{ $sub }}</div>
    @endisset
</div>
