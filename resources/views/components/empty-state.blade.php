@props(['title'])

<div {{ $attributes->merge(['class' => 'rounded-card border border-dashed border-hairline bg-surface px-6 py-14 text-center']) }}>
    <p class="text-body font-semibold tracking-tight">{{ $title }}</p>
    <div class="mx-auto mt-1.5 max-w-md text-ui leading-relaxed text-muted">{{ $slot }}</div>
</div>
