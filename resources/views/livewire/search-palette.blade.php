{{--
    ⌘K.

    Alpine owns "is it open" and "which row is highlighted"; Livewire owns the
    query and the results. That split is deliberate — opening a dialog should
    not need a round trip, and searching should not need a JSON endpoint.

    Rendered once from the layout, outside the header, so the overlay is not
    trapped inside a sticky, backdrop-blurred stacking context. A dialog that
    cannot escape its parent's paint order is one that renders behind the page
    on some screen you did not test.
--}}
<div x-data="{
        open: false,
        cursor: 0,

        show() {
            this.open = true;
            this.cursor = 0;
            $nextTick(() => $refs.field?.focus());
        },

        hide() {
            this.open = false;
            $wire.set('q', '');
        },

        move(delta) {
            const count = $refs.list?.querySelectorAll('[data-result]').length ?? 0;
            if (count === 0) return;
            this.cursor = (this.cursor + delta + count) % count;
        },

        go() {
            const rows = $refs.list?.querySelectorAll('[data-result]') ?? [];
            rows[this.cursor]?.click();
        },
     }"
     x-on:keydown.window.meta.k.prevent="show()"
     x-on:keydown.window.ctrl.k.prevent="show()"
     x-on:open-search.window="show()"
     {{-- Livewire navigation leaves the overlay behind otherwise, and its body
          scroll lock with it. --}}
     x-on:livewire:navigating.window="open = false">

    <div x-show="open" x-cloak
         class="fixed inset-0 z-[100] flex items-start justify-center px-4 pt-[12vh]"
         role="dialog" aria-modal="true" aria-label="Search suites and runs"
         x-on:keydown.escape.window="hide()">

        <div class="absolute inset-0 bg-black/70" x-on:click="hide()"></div>

        <div class="relative w-full max-w-xl overflow-hidden rounded-card border border-hairline bg-inset shadow-dialog inset-shadow-lift">
            <div class="flex items-center gap-3 border-b border-hairline px-4">
                <svg class="h-4 w-4 shrink-0 text-faint" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <circle cx="7" cy="7" r="4.25" stroke="currentColor" stroke-width="1.4"/>
                    <path d="M10.5 10.5L14 14" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                </svg>

                <input x-ref="field" type="text" autocomplete="off" spellcheck="false"
                       wire:model.live.debounce.200ms="q"
                       x-on:keydown.arrow-down.prevent="move(1)"
                       x-on:keydown.arrow-up.prevent="move(-1)"
                       x-on:keydown.enter.prevent="go()"
                       placeholder="Search suites and runs"
                       class="w-full border-0 bg-transparent py-3.5 text-body text-ink placeholder:text-faint focus:outline-none focus:ring-0">

                <kbd class="font-mono text-tiny text-faint">esc</kbd>
            </div>

            <div x-ref="list" class="max-h-[52vh] overflow-y-auto py-1">
                @forelse ($results as $index => $result)
                    <a href="{{ $result['url'] }}" wire:navigate data-result wire:key="hit-{{ $result['url'] }}"
                       x-on:mouseenter="cursor = {{ $index }}"
                       :class="cursor === {{ $index }} ? 'bg-surface' : ''"
                       class="flex items-center gap-3 px-4 py-2.5 transition-colors">
                        <span class="w-10 shrink-0 font-mono text-micro uppercase text-faint">{{ $result['kind'] }}</span>
                        <span class="min-w-0 flex-1 truncate text-ui">{{ $result['title'] }}</span>
                        <span class="shrink-0 truncate font-mono text-tiny text-faint">{{ $result['detail'] }}</span>
                    </a>
                @empty
                    {{-- Two states, said apart. "Nothing matches" is different
                         news from "keep typing". --}}
                    <p class="px-4 py-3 text-ui text-faint">
                        @if (mb_strlen(trim($q)) < 2)
                            Type at least two characters.
                        @else
                            Nothing matches <span class="font-mono">{{ $q }}</span>.
                        @endif
                    </p>
                @endforelse
            </div>
        </div>
    </div>
</div>
