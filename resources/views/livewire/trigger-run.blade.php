<div @if ($watchingSince !== null) wire:poll.{{ config('evals-ui.poll_interval', '2s') }}="poll" @endif>

    @if ($watched !== null && $watched->status === \Vizra\Evals\Models\EvalRun::STATUS_RUNNING)
        <div class="flex flex-col items-end gap-2">
            <div class="flex items-center gap-3">
                <span class="meta">
                    {{ $progress['done'] ?? 0 }}@if ($progress['planned'] ?? null) / {{ $progress['planned'] }} @endif samples
                </span>
                <a href="{{ route('evals-ui.runs.show', $watched) }}" wire:navigate class="text-tiny font-medium text-accent hover:underline">
                    Watch run &rarr;
                </a>
            </div>
            @if ($progress['planned'] ?? null)
                <div class="progress w-56">
                    <span style="width: {{ min(100, ($progress['done'] ?? 0) / max(1, $progress['planned']) * 100) }}%"></span>
                </div>
            @else
                <span class="text-tiny text-muted">Preparing&hellip;</span>
            @endif
        </div>
    @elseif ($watchingSince !== null)
        <div class="flex flex-col items-end gap-1.5">
            <span class="inline-flex items-center gap-2 rounded-full bg-inset px-3.5 py-2 text-tiny text-muted">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-pass"></span>
                Queued &mdash; waiting for a worker&hellip;
            </span>
            @if ($waitedLong)
                <p class="max-w-60 text-right text-tiny leading-snug text-warn">
                    Still waiting. Is a queue worker running? Start one with
                    <code class="font-mono">php artisan queue:work</code>.
                </p>
            @endif
        </div>
    @elseif ($running !== null)
        <span class="inline-flex items-center gap-2 rounded-full bg-inset px-3.5 py-2 text-tiny text-muted">
            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-pass"></span>
            A run is already in progress.
            <a href="{{ route('evals-ui.runs.show', $running) }}" wire:navigate class="font-medium text-accent hover:underline">Watch &rarr;</a>
        </span>
    @else
        {{--
            One button, options behind it. The settings used to sit permanently
            in the page header, which spent the most prominent row on a screen
            on two controls most people never change — and left nowhere to put
            the next one.
        --}}
        <x-evals-ui::modal title="Run evaluation" wire:key="trigger-modal"
                           description="Runs the suite against the real model unless you choose a dry run.">
            <x-slot:trigger>
                <button type="button" class="pill pill-primary">Run evaluation</button>
            </x-slot:trigger>

            <form wire:submit="start" id="run-eval-form" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="run-samples" class="text-small font-medium">Samples per row</label>
                    <input id="run-samples" type="number" min="1" max="100" wire:model="samples"
                           placeholder="auto — use the suite's own setting"
                           class="control w-full font-mono tabular-nums"/>
                    <p class="text-tiny leading-relaxed text-muted">
                        Agents are nondeterministic, so each row runs more than once. Higher is more
                        reliable and more expensive.
                    </p>
                    @error('samples')
                        <span class="text-tiny text-fail">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="run-concurrency" class="text-small font-medium">Concurrency</label>
                    <input id="run-concurrency" type="number" min="1" max="32" wire:model="concurrency"
                           placeholder="auto — use the configured default"
                           class="control w-full font-mono tabular-nums"/>
                    <p class="text-tiny leading-relaxed text-muted">
                        How many prompts run at once. Drop to 1 if you are hitting provider rate limits.
                    </p>
                    @error('concurrency')
                        <span class="text-tiny text-fail">{{ $message }}</span>
                    @enderror
                </div>

                <label class="flex cursor-pointer select-none items-start gap-3 rounded-ctl bg-inset p-3">
                    <input type="checkbox" wire:model="dryRun" class="checkbox mt-0.5"/>
                    <span class="flex flex-col gap-0.5">
                        <span class="text-small font-medium">Dry run</span>
                        <span class="text-tiny leading-relaxed text-muted">
                            Runs the whole pipeline against fakes. No tokens, no cost &mdash; use it to
                            check the wiring before spending money.
                        </span>
                    </span>
                </label>
            </form>

            <x-slot:footer>
                <button type="button" x-on:click="hide()" class="pill pill-soft">Cancel</button>
                <button type="submit" form="run-eval-form" class="pill pill-primary">
                    <span wire:loading.remove wire:target="start">Run evaluation</span>
                    <span wire:loading wire:target="start">Starting&hellip;</span>
                </button>
            </x-slot:footer>
        </x-evals-ui::modal>
    @endif
</div>
