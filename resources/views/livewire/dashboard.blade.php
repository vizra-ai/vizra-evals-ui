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

    <div class="mb-8">
        <h1 class="text-title font-medium tracking-tight">Evals</h1>
        <p class="mt-1.5 text-body text-muted">
            @if ($suites->isEmpty())
                Write your first evaluation to start recording runs.
            @elseif ($recent->isEmpty())
                Waiting on your first run.
            @elseif ($attention->isEmpty() && $suites->every(fn ($s) => $s['baseline_id'] === null))
                {{-- "At or above baseline" is vacuously true when there is no
                     baseline, and it read as a pass — a first run scoring 37%
                     with a 12.5% pass rate was greeted with "Nothing needs
                     you", while the suite page one click away correctly said
                     "No baseline set". Nothing is being compared yet, and this
                     is the screen that should say so. --}}
                Nothing is being compared yet &mdash; promote a run to a baseline to start catching regressions.
            @elseif ($attention->isEmpty())
                {{ $suites->count() }} {{ \Illuminate\Support\Str::plural('suite', $suites->count()) }}
                {{ $suites->count() === 1 ? 'is' : 'are' }} at or above baseline. Nothing needs you.
            @else
                {{ $attention->count() }} of {{ $suites->count() }}
                {{ \Illuminate\Support\Str::plural('suite', $suites->count()) }} needs a look.
            @endif
        </p>
    </div>

    @if ($suites->isEmpty())
        <x-evals-ui::empty-state title="No evaluations yet">
            Create your first one with <code class="rounded bg-inset px-1.5 py-0.5 font-mono text-tiny">php artisan make:eval MyEvaluation</code>,
            then run it with <code class="rounded bg-inset px-1.5 py-0.5 font-mono text-tiny">php artisan evals:run</code>.
            {{-- The one moment a developer has the package installed and no
                 evals. Quiet, one line, same tone as the rest of the chrome. --}}
            <span class="mt-3 block text-muted">
                Or have the first one written for you by the person who wrote the package:
                <a href="https://vizra.ai/services?utm_source=evals-ui&amp;utm_medium=dashboard" target="_blank" rel="noopener"
                   class="text-accent transition-colors hover:text-ink">vizra.ai/services</a>.
            </span>
        </x-evals-ui::empty-state>
    @else
        {{--
            The reason anyone opens this page: a suite whose latest run is below
            its baseline, or that broke outright. Worst first, because the useful
            question is what to look at next.
        --}}
        @if ($attention->isNotEmpty())
            <h2 class="mb-3 text-body font-semibold tracking-tight">Needs a look</h2>
            <div class="mb-9 overflow-hidden rounded-card border border-hairline bg-surface">
                @foreach ($attention as $item)
                    @php
                        $run = $item['run'];
                        $broken = $run->status !== \Vizra\Evals\Models\EvalRun::STATUS_COMPLETED || $run->score === null;
                        $delta = ! $broken && $item['baseline_score'] !== null
                            ? (float) $run->score - $item['baseline_score']
                            : null;
                    @endphp
                    <a href="{{ route('evals-ui.suites.show', \Vizra\EvalsUi\Support\SuiteSlug::encode($item['suite'])) }}" wire:navigate
                       class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-hairline px-4 py-3 transition-colors last:border-b-0 hover:bg-inset">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-ui font-medium">{{ class_basename($item['suite']) }}</div>
                            <div class="truncate font-mono text-tiny text-faint">{{ $item['suite'] }}</div>
                        </div>

                        @if ($broken)
                            <span class="chip bg-fail-soft text-fail">{{ $run->status }}</span>
                        @else
                            <span class="num text-ui text-fail">{{ number_format($run->score * 100, 1) }}%</span>
                            @if ($delta !== null && abs($delta) >= 0.0005)
                                <span class="num text-small text-fail">&#9660; {{ number_format(abs($delta) * 100, 1) }}</span>
                            @endif
                        @endif

                        <span class="font-mono text-tiny text-faint">{{ $run->created_at->diffForHumans() }}</span>
                    </a>
                @endforeach
            </div>
        @elseif ($recent->isNotEmpty() && $suites->every(fn ($s) => $s['baseline_id'] === null))
            <div class="mb-9 rounded-card border border-hairline bg-surface px-5 py-4 text-ui text-muted">
                No baselines set yet. Open a run you are happy with and set it as the baseline &mdash;
                every run after it gets compared against it.
            </div>
        @elseif ($recent->isNotEmpty())
            <div class="mb-9 rounded-card border border-hairline bg-surface px-5 py-4 text-ui text-muted">
                <span class="mr-1.5 text-pass">&#10003;</span>
                Every suite is at or above its baseline.
            </div>
        @endif

        @if ($recent->isNotEmpty())
            <h2 class="mb-3 text-body font-semibold tracking-tight">Recent runs</h2>
            <div class="mb-9 overflow-hidden rounded-card border border-hairline bg-surface">
                @foreach ($recent as $run)
                    <a href="{{ route('evals-ui.runs.show', $run) }}" wire:navigate
                       class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-hairline px-4 py-3 transition-colors last:border-b-0 hover:bg-inset">
                        <span class="font-mono text-small text-ink">{{ \Illuminate\Support\Str::substr($run->id, -8) }}</span>
                        <div class="min-w-0 flex-1 truncate text-ui text-muted">
                            {{ class_basename($run->suite) }}
                            @if ($run->is_baseline)
                                <span class="ml-1 font-mono text-micro text-baseline">&#9733; baseline</span>
                            @endif
                        </div>
                        {{-- A run that never finished has no score to show, and a
                             dash would read as "scored nothing". Say what it did. --}}
                        @if ($run->status !== \Vizra\Evals\Models\EvalRun::STATUS_COMPLETED)
                            <span class="chip bg-inset text-muted">{{ $run->status }}</span>
                        @else
                            <span class="num text-ui {{ $band($run->score === null ? null : (float) $run->score) }}">
                                {{ $run->score === null ? '—' : number_format($run->score * 100, 1).'%' }}
                            </span>
                        @endif
                        <span class="w-20 shrink-0 text-right font-mono text-tiny text-faint">{{ $run->created_at->diffForHumans(short: true) }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- The local counterpart of the Projects grid in Vizra Cloud: the
             standing list of everything, with its trend, once triage is done. --}}
        <h2 class="mb-3 text-body font-semibold tracking-tight">Suites</h2>
        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Suite</th>
                        <th>Latest score</th>
                        <th>Pass rate</th>
                        <th>Trend</th>
                        <th class="text-right">Runs</th>
                        <th class="text-right">Last run</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($suites as $suite)
                        @php
                            $latestScore = $suite['latest']?->score === null ? null : (float) $suite['latest']->score;
                            $delta = $latestScore !== null && $suite['baseline_score'] !== null && $suite['baseline_id'] !== $suite['latest']?->id
                                ? $latestScore - $suite['baseline_score']
                                : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('evals-ui.suites.show', \Vizra\EvalsUi\Support\SuiteSlug::encode($suite['suite'])) }}" wire:navigate
                                       class="text-body font-semibold tracking-tight transition-colors hover:text-accent">{{ class_basename($suite['suite']) }}</a>
                                    @if ($suite['baseline_id'] !== null)
                                        <a href="{{ route('evals-ui.runs.show', $suite['baseline_id']) }}" wire:navigate
                                           class="tag tag-base transition-opacity hover:opacity-75"
                                           title="View baseline run">&#9733; baseline</a>
                                    @endif
                                    @unless ($suite['registered'])
                                        <span class="rounded-ctl bg-inset px-1.5 py-0.5 font-mono text-micro text-faint" title="Class no longer exists; historical runs only">unregistered</span>
                                    @endunless
                                </div>
                                <div class="mt-0.5 font-mono text-tiny text-faint">{{ $suite['suite'] }}</div>
                            </td>
                            <td>
                                @if ($latestScore !== null)
                                    <span class="inline-flex items-baseline gap-2">
                                        <span class="num text-stat font-medium tracking-tight {{ $band($latestScore) }}">{{ number_format($latestScore * 100, 1) }}%</span>
                                        @if ($delta !== null && abs($delta) >= 0.0005)
                                            <span class="num rounded-ctl px-1.5 py-0.5 text-tiny {{ $delta < 0 ? 'bg-fail-soft text-fail' : 'bg-pass-soft text-pass' }}">
                                                {{ $delta < 0 ? '▼' : '▲' }}{{ number_format(abs($delta) * 100, 1) }}
                                            </span>
                                        @endif
                                    </span>
                                @else
                                    <span class="num text-faint">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($suite['latest']?->pass_rate !== null)
                                    <span class="num text-ui {{ $suite['latest']->pass_rate >= 1 ? 'text-pass' : 'text-warn' }}">{{ number_format($suite['latest']->pass_rate * 100, 1) }}%</span>
                                @else
                                    <span class="num text-faint">&mdash;</span>
                                @endif
                            </td>
                            <td class="w-52">
                                <x-evals-ui::trend-chart :values="$suite['scores']" :baseline="$suite['baseline_score']"
                                                         :width="200" :height="44" compact
                                                         :label="class_basename($suite['suite']).' score trend'"/>
                            </td>
                            <td class="num text-right">{{ $suite['runs'] }}</td>
                            <td class="text-right text-small text-faint">
                                {{ $suite['last_run_at'] ? \Illuminate\Support\Carbon::parse($suite['last_run_at'])->diffForHumans() : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
