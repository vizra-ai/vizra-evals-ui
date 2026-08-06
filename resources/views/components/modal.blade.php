{{--
    A dialog. Alpine-only — no Livewire round trip to open or close, so it
    feels instant.

    Deliberately not using x-trap: the Focus plugin ships with Livewire 3 but
    not with a bare Alpine install, and this package supports both. The focus
    handling below is hand-rolled for that reason.

    Usage:

        <x-evals-ui::modal title="Run evaluation">
            <x-slot:trigger>
                <button type="button" class="pill pill-primary">Run evaluation</button>
            </x-slot:trigger>

            …body…

            <x-slot:footer>…</x-slot:footer>
        </x-evals-ui::modal>
--}}
@props(['title', 'description' => null, 'width' => 'max-w-md'])

<div
    x-data="{
        open: false,
        show() {
            this.open = true;
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.$refs.panel?.querySelector('input, select, textarea, button')?.focus());
        },
        hide() {
            this.open = false;
            document.body.style.overflow = '';
            this.$nextTick(() => this.$refs.trigger?.querySelector('button')?.focus());
        },
    }"
    x-on:keydown.escape.window="open && hide()"
    {{-- A Livewire redirect or navigation must not leave the page unscrollable. --}}
    x-on:livewire:navigating.window="document.body.style.overflow = ''"
    {{ $attributes }}
>
    <div x-ref="trigger" x-on:click="show()">
        {{ $trigger }}
    </div>

    <template x-teleport="body">
        {{--
            Alpine's built-in x-transition shorthands rather than six hand-written
            enter/leave class attributes. The long form leaves the panel stranded
            at its enter-start state if the toggle is interrupted mid-transition,
            which is easy to hit on a double-click.
        --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
            <div x-show="open" x-transition.opacity.duration.150ms
                 x-on:click="hide()"
                 class="absolute inset-0 bg-black/60 backdrop-blur-[2px]"
                 aria-hidden="true"></div>

            <div x-ref="panel" x-show="open" x-transition.duration.150ms
                 role="dialog" aria-modal="true" aria-labelledby="{{ $id = 'modal-'.Str::random(6) }}"
                 class="card relative w-full {{ $width }} bg-surface p-6 shadow-dialog inset-shadow-lift">

                <div class="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 id="{{ $id }}" class="text-body font-semibold tracking-tight">{{ $title }}</h2>
                        @if ($description)
                            <p class="mt-1 text-small leading-relaxed text-muted">{{ $description }}</p>
                        @endif
                    </div>

                    <button type="button" x-on:click="hide()" aria-label="Close"
                            class="-mr-1.5 -mt-1.5 rounded-ctl p-1.5 text-faint transition-colors hover:bg-inset hover:text-ink">
                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>

                {{ $slot }}

                @isset($footer)
                    <div class="mt-6 flex items-center justify-end gap-2">
                        {{ $footer }}
                    </div>
                @endisset
            </div>
        </div>
    </template>
</div>
