@props(['label' => null, 'content' => '', 'lines' => 8])

@php
    $text = is_string($content) ? $content : json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $clampable = substr_count($text, "\n") + 1 > $lines || strlen($text) > 600;
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0']) }} x-data="{ open: false }">
    @if ($label)
        <div class="eyebrow mb-1">{{ $label }}</div>
    @endif

    <div class="relative rounded-ctl border border-hairline bg-inset">
        <pre class="overflow-x-auto whitespace-pre-wrap break-words p-3 font-mono text-tiny leading-relaxed"
             :class="{ 'max-h-40 overflow-y-hidden': {{ $clampable ? 'true' : 'false' }} && ! open }">{{ $text }}</pre>

        @if ($clampable)
            <button type="button" x-on:click="open = ! open"
                    class="absolute bottom-1.5 right-1.5 rounded-full bg-surface px-2 py-0.5 font-mono text-micro text-muted shadow-card transition-colors hover:text-ink">
                <span x-show="! open">expand</span><span x-show="open" x-cloak>collapse</span>
            </button>
        @endif
    </div>
</div>
