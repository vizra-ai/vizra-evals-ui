<div>
    @php
        $goodThreshold = (float) config('evals-ui.thresholds.good', 0.9);
        $warnThreshold = (float) config('evals-ui.thresholds.warn', 0.7);

        $band = fn (?float $score) => $score === null ? 'text-faint' : match (true) {
            $score >= $goodThreshold => 'text-pass',
            $score >= $warnThreshold => 'text-warn',
            default => 'text-fail',
        };
    @endphp

    {{-- Heading and controls on one line, controls to the right. They belong to
         the table, so they sit against its top edge rather than stacked under
         the sentence that describes it. --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
        <div>
            <h1 class="text-title font-medium tracking-tight">Runs</h1>
            <p class="mt-1.5 text-body text-muted">
            @if ($runs->total() === 0)
                @if ($suite !== '' || $status !== '')
                    No run matches these filters.
                @else
                    Nothing has run yet.
                @endif
            @else
                {{ number_format($runs->total()) }} {{ \Illuminate\Support\Str::plural('run', $runs->total()) }}, newest first.
            @endif
            </p>
        </div>

        @if ($suites->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                <x-evals-ui::select wire:model.live="suite">
                    <option value="">All suites</option>
                    @foreach ($suites as $option)
                        <option value="{{ $option }}">{{ class_basename($option) }}</option>
                    @endforeach
                </x-evals-ui::select>

                <x-evals-ui::select wire:model.live="status">
                    <option value="">Any status</option>
                    <option value="completed">Completed</option>
                    <option value="running">Running</option>
                    <option value="failed">Failed</option>
                </x-evals-ui::select>
            </div>
        @endif
    </div>

    @if ($runs->isEmpty())
        <x-evals-ui::empty-state title="No runs">
            @if ($suite !== '' || $status !== '')
                Nothing matches those filters yet.
            @else
                Run a suite with <code class="rounded bg-inset px-1.5 py-0.5 font-mono text-tiny">php artisan evals:run</code>
                and it will appear here.
            @endif
        </x-evals-ui::empty-state>
    @else
        <div class="overflow-hidden rounded-card border border-hairline bg-surface">
            @foreach ($runs as $run)
                <a href="{{ route('evals-ui.runs.show', $run->id) }}" wire:navigate wire:key="run-{{ $run->id }}"
                   class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-hairline px-4 py-3 transition-colors last:border-b-0 hover:bg-inset">
                    <span class="font-mono text-small text-muted">{{ substr($run->id, -8) }}</span>

                    <div class="min-w-0 flex-1 truncate text-ui">
                        {{ class_basename($run->suite) }}
                        @if ($run->is_baseline)
                            <span class="ml-1 font-mono text-micro text-baseline">&#9733; baseline</span>
                        @endif
                    </div>

                    {{-- Only when it is not the ordinary outcome. A column of
                         "completed" teaches nobody anything; a lone "failed" is
                         the row you came for. --}}
                    @if ($run->status !== \Vizra\Evals\Models\EvalRun::STATUS_COMPLETED)
                        <x-evals-ui::status-pill :status="$run->status"/>
                    @endif

                    <span class="num text-ui {{ $band($run->score === null ? null : (float) $run->score) }}">
                        {{ $run->score === null ? '—' : number_format($run->score * 100, 1).'%' }}
                    </span>

                    <span class="w-20 shrink-0 text-right font-mono text-tiny text-faint">
                        {{ $run->created_at?->diffForHumans(short: true) }}
                    </span>
                </a>
            @endforeach
        </div>

        @if ($runs->hasPages())
            <div class="mt-5">
                {{ $runs->links('evals-ui::partials.pagination') }}
            </div>
        @endif
    @endif
</div>
