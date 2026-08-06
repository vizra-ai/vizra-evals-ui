@props(['pending'])

{{--
    The confirmation dialog.

    Presentational only: it renders whatever `$pending` holds and calls back into
    the component. That is deliberate — the open state is a Livewire property so
    it survives the `wire:poll` both screens run while a run is live, which an
    Alpine-held flag inside a polled subtree would not.

    Shaped like Vizra Cloud's `x-confirm-modal`: title, the stakes, quiet Cancel
    first, and the destructive action never the default.
--}}
@if ($pending)
    <div class="fixed inset-0 z-[100] flex items-start justify-center px-4 py-6"
         role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title"
         x-data
         x-on:keydown.escape.window="$wire.cancelPending()">

        <div class="absolute inset-0 bg-black/70" wire:click="cancelPending"></div>

        <div class="relative mt-[10vh] w-full max-w-lg overflow-hidden rounded-card border border-hairline bg-inset shadow-dialog inset-shadow-lift">
            <div class="px-6 pb-5 pt-6">
                <h2 id="confirm-dialog-title" class="text-body font-medium text-ink">
                    {{ $pending['title'] }}
                </h2>

                <div class="mt-2 space-y-2 text-ui leading-relaxed text-muted">
                    @foreach ($pending['lines'] as $line)
                        <p>{!! $line !!}</p>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-hairline bg-surface px-6 py-4">
                <button type="button" wire:click="cancelPending"
                        class="rounded-ctl px-3.5 py-2 text-ui text-muted transition-colors hover:bg-white/5 hover:text-ink">
                    Cancel
                </button>

                {{-- Autofocused so the keyboard lands somewhere useful, but it is
                     the *second* control in the tab order, not the default. --}}
                <button type="button" wire:click="runPending" x-init="$el.focus()"
                        class="rounded-ctl border border-fail-edge px-3.5 py-2 text-ui font-medium text-fail transition-colors hover:bg-fail-soft">
                    {{ $pending['confirm'] }}
                </button>
            </div>
        </div>
    </div>
@endif
