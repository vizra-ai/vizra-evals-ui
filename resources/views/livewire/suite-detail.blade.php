<div @if ($hasRunning) wire:poll.{{ config('evals-ui.poll_interval', '2s') }} @endif>
    <nav class="mb-5 flex items-center gap-2 text-small text-faint">
        <a href="{{ route('evals-ui.suites.index') }}" wire:navigate class="transition-colors hover:text-ink">Suites</a>
        <span>&rsaquo;</span>
        <span class="text-muted">{{ class_basename($suite) }}</span>
    </nav>

    <x-evals-ui::status-banner :message="$flash"/>
    <x-evals-ui::confirm-dialog :pending="$pending"/>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-5">
        <div>
            <h1 class="flex items-center gap-3 text-title font-medium tracking-tight">
                {{ class_basename($suite) }}
                @if ($hasRunning)
                    <x-evals-ui::status-pill status="running"/>
                @endif
            </h1>
            <div class="mt-1.5 font-mono text-tiny text-faint">{{ $suite }}</div>
            @if ($description !== '')
                <p class="mt-2.5 max-w-xl text-body leading-relaxed text-muted">{{ $description }}</p>
            @endif
        </div>

        @if ($registered)
            <livewire:evals-ui.trigger-run :suite-class="$suite" :key="'trigger-'.$suite"/>
        @endif
    </div>

    {{--
        The trend is the hero. It used to be a 152px thumbnail in the fifth
        stat tile while a ten-column table owned the page — which put the
        suite's actual story in the smallest element on screen.
    --}}
    <div class="mb-5 grid gap-4 lg:grid-cols-[1fr_260px]">
        <div class="card px-6 pb-4 pt-5">
            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-2">
                @if ($latest?->score !== null)
                    <span class="num text-hero font-medium leading-none tracking-tight text-{{ $latest->score >= config('evals-ui.thresholds.good', 0.9) ? 'pass' : ($latest->score >= config('evals-ui.thresholds.warn', 0.7) ? 'warn' : 'fail') }}">
                        {{ number_format($latest->score * 100, 1) }}%
                    </span>
                @else
                    <span class="num text-hero font-medium leading-none tracking-tight text-faint">&mdash;</span>
                @endif

                @if ($baseline?->score !== null && $latest !== null && $latest->id !== $baseline->id)
                    <span class="chip {{ $latest->score >= $baseline->score ? 'bg-pass-soft text-pass' : 'bg-fail-soft text-fail' }}">
                        {{ $latest->score >= $baseline->score ? '▲' : '▼' }}
                        {{ number_format(abs(($latest->score - $baseline->score) * 100), 1) }} vs baseline
                    </span>
                @endif
            </div>

            <div class="mt-2 text-small text-faint">
                Latest score
                @if ($latest !== null)
                    &middot; {{ $latest->total_samples }} {{ str('sample')->plural($latest->total_samples) }}
                    across {{ $latest->total_rows }} {{ str('row')->plural($latest->total_rows) }}
                    &middot; {{ $latest->created_at->diffForHumans() }}
                @endif
            </div>

            <x-evals-ui::trend-chart class="mt-4" :values="$trend" :baseline="$baseline?->score"
                                     :label="'Score across the last '.count($trend).' runs of '.class_basename($suite)"/>
        </div>

        <div class="card flex flex-col justify-between gap-4 px-5 py-4">
            <div>
                <div class="eyebrow mb-1.5">Pass rate</div>
                <span class="num text-lead {{ $latest?->pass_rate !== null ? ($latest->pass_rate >= 1 ? 'text-pass' : 'text-warn') : 'text-faint' }}">
                    {{ $latest?->pass_rate !== null ? number_format($latest->pass_rate * 100, 1).'%' : '—' }}
                </span>
            </div>

            <div class="h-px bg-hairline"></div>

            <div>
                <div class="eyebrow mb-1.5">Cost, last run</div>
                <x-evals-ui::money :value="$latest?->total_cost" class="text-lead"/>
                @if ($latest?->judge_cost !== null && $latest->judge_cost > 0)
                    <div class="meta mt-0.5">{{ number_format($latest->judge_cost, 4) }} judge</div>
                @endif
            </div>

            <div class="h-px bg-hairline"></div>

            <div>
                <div class="eyebrow mb-1.5">Baseline</div>
                @if ($baseline)
                    <div class="flex items-center gap-2">
                        <a href="{{ route('evals-ui.runs.show', $baseline) }}" wire:navigate
                           class="num text-baseline transition-opacity hover:opacity-75">{{ substr($baseline->id, -8) }}</a>
                        <button type="button" wire:click="confirm('clearBaseline')"
                                class="text-tiny text-faint transition-colors hover:text-fail">clear</button>
                    </div>
                    <div class="meta mt-0.5">{{ $baseline->created_at->format('M j') }}</div>
                @else
                    <span class="text-small text-faint">none set</span>
                @endif
            </div>
        </div>
    </div>

    {{-- The verdict, in words, before any table. --}}
    @if ($verdict !== null)
        <p class="mb-7 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-body text-muted">
            <span class="font-semibold text-{{ $verdict['tone'] }}">{{ $verdict['headline'] }}</span>
            @foreach ($verdict['facts'] as $fact)
                @if (! $loop->first)<span class="inline-block h-[3px] w-[3px] rounded-full bg-faint"></span>@endif
                <span>{{ $fact }}</span>
            @endforeach
        </p>
    @endif

    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-body font-semibold tracking-tight">Runs</h2>
        <x-evals-ui::select wire:model.live="status">
            <option value="">All statuses</option>
            <option value="completed">Completed</option>
            <option value="running">Running</option>
            <option value="failed">Failed</option>
        </x-evals-ui::select>
    </div>

    @if ($runs->isEmpty())
        <x-evals-ui::empty-state title="No runs yet">
            Run this suite with
            <code class="rounded-tag bg-inset px-1.5 py-0.5 font-mono text-tiny">php artisan evals:run {{ class_basename($suite) }}</code>
            or the Run button above.
        </x-evals-ui::empty-state>
    @else
        {{--
            Six columns, not ten. Pass rate and sample count fold into the
            score cell; errors and git render only on the rows that have them,
            because a column of em-dashes is noise pretending to be data.
        --}}
        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Run</th>
                        <th>Status</th>
                        <th>Score</th>
                        <th>vs baseline</th>
                        <th class="text-right">Cost</th>
                        <th class="text-right">Duration</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($runs as $run)
                        @php
                            $stale = $run->status === 'running' && $run->started_at !== null && $run->started_at->lt($staleBefore);
                            $isBaseline = $baseline !== null && $run->id === $baseline->id;
                            $delta = ($baseline?->score !== null && $run->score !== null && ! $isBaseline)
                                ? (float) $run->score - (float) $baseline->score
                                : null;
                        @endphp
                        <tr wire:key="run-{{ $run->id }}">
                            <td>
                                <a href="{{ route('evals-ui.runs.show', $run) }}" wire:navigate
                                   class="num text-small transition-colors hover:text-accent">{{ substr($run->id, -8) }}</a>
                                @if ($run->is_baseline)
                                    <span class="tag tag-base ml-1.5" title="Baseline run">&#9733; baseline</span>
                                @endif
                                @if (($run->config['dry_run'] ?? false))
                                    <span class="tag ml-1.5" title="Ran against fakes — no tokens spent">dry run</span>
                                @endif
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="meta font-sans">{{ $run->created_at->format('M j, H:i') }}</span>
                                    {{-- Only rendered when there is actually a commit. --}}
                                    @if ($run->git_sha !== null)
                                        <x-evals-ui::git-ref :run="$run"/>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <x-evals-ui::status-pill :status="$run->status" :stale="$stale"/>
                                    @if ($stale)
                                        <button type="button" wire:click="confirm('markFailed', '{{ $run->id }}')"
                                                class="row-action">Mark failed</button>
                                    @endif
                                </div>
                                {{-- Errors surface only on the runs that had them. --}}
                                @if ($run->error_count > 0)
                                    <div class="num mt-1 text-tiny text-warn">{{ $run->error_count }} errored</div>
                                @endif
                            </td>
                            <td>
                                <x-evals-ui::score-badge :score="$run->score"/>
                                @if ($run->total_samples > 0)
                                    <div class="meta mt-1">
                                        {{ $run->total_samples }} {{ str('sample')->plural($run->total_samples) }}@if ($run->pass_rate !== null), {{ number_format($run->pass_rate * 100, 0) }}% pass @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($isBaseline)
                                    <span class="text-tiny text-baseline">reference</span>
                                @elseif ($delta !== null)
                                    <x-evals-ui::delta :value="$delta" class="text-small"/>
                                @else
                                    <span class="num text-faint">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <x-evals-ui::money :value="$run->total_cost" class="text-small text-muted"/>
                            </td>
                            <td class="text-right">
                                <x-evals-ui::duration :ms="$run->started_at !== null && $run->finished_at !== null ? $run->started_at->diffInMilliseconds($run->finished_at) : null" class="text-small text-muted"/>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                {{-- Always visible. These used to be bare muted text that only
                                     gained a background on hover, so nobody found them. --}}
                                @if ($run->status === 'completed' && $baseline !== null && ! $isBaseline)
                                    <a href="{{ route('evals-ui.compare', ['run' => $run, 'baseline' => 'baseline']) }}"
                                       wire:navigate class="row-action">Compare</a>
                                @endif
                                @if ($run->status === 'completed' && ! $run->is_baseline)
                                    <button type="button" wire:click="confirm('promoteBaseline', '{{ $run->id }}')"
                                            class="row-action ml-1.5">Set baseline</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $runs->links() }}
        </div>
    @endif
</div>
