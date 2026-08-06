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

    {{-- Heading and controls on one line, controls to the right — the same
         arrangement as the runs list, so the two read as one product. --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
        <div>
            <h1 class="text-title font-medium tracking-tight">Suites</h1>
            <p class="mt-1.5 text-body text-muted">
            @if ($total === 0)
                Nothing has reported yet.
            @else
                {{ $total }} {{ \Illuminate\Support\Str::plural('suite', $total) }}, furthest below baseline first.
            @endif
            </p>
        </div>

        @if ($total > 0)
            {{-- Sort only. Finding a suite by name is ⌘K's job now, and two
                 fields for one job leaves people wondering which to use. --}}
            <div class="flex flex-wrap items-center gap-2">
                <x-evals-ui::select wire:model.live="sort">
                    <option value="attention">Furthest below baseline</option>
                    <option value="recent">Most recently run</option>
                    <option value="runs">Most runs</option>
                    <option value="name">Name</option>
                </x-evals-ui::select>
            </div>
        @endif
    </div>

    @if ($total === 0)
        <x-evals-ui::empty-state title="No evaluations yet">
            Create one with <code class="rounded bg-inset px-1.5 py-0.5 font-mono text-tiny">php artisan make:eval MyEvaluation</code>,
            then run it with <code class="rounded bg-inset px-1.5 py-0.5 font-mono text-tiny">php artisan evals:run</code>.
        </x-evals-ui::empty-state>
    @else
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Suite</th>
                            <th class="text-right">Latest</th>
                            <th class="text-right">Baseline</th>
                            <th>Trend</th>
                            <th class="text-right">Runs</th>
                            <th class="text-right">Last run</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suites as $item)
                            @php
                                $latest = $item['latest'];
                                $score = $latest?->score === null ? null : (float) $latest->score;
                                $delta = $score !== null && $item['baseline_score'] !== null
                                    ? $score - $item['baseline_score']
                                    : null;
                            @endphp
                            <tr wire:key="suite-{{ $item['suite'] }}">
                                <td>
                                    <a href="{{ route('evals-ui.suites.show', \Vizra\EvalsUi\Support\SuiteSlug::encode($item['suite'])) }}" wire:navigate class="block">
                                        <div class="flex items-center gap-2">
                                            <span class="font-medium">{{ class_basename($item['suite']) }}</span>
                                            @if ($item['baseline_id'])
                                                <span class="chip bg-baseline-soft text-baseline">&#9733; baseline</span>
                                            @endif
                                            @unless ($item['registered'])
                                                {{-- The class is gone but its runs remain. Said plainly so
                                                     a missing suite is not mistaken for a broken one. --}}
                                                <span class="rounded-ctl bg-inset px-1.5 py-0.5 font-mono text-micro text-faint"
                                                      title="Class no longer exists; historical runs only">unregistered</span>
                                            @endunless
                                        </div>
                                        <div class="truncate font-mono text-tiny text-faint">{{ $item['suite'] }}</div>
                                    </a>
                                </td>

                                <td class="text-right">
                                    <span class="num {{ $band($score) }}">{{ $score === null ? '—' : number_format($score * 100, 1).'%' }}</span>
                                    @if ($delta !== null && abs($delta) >= 0.0005)
                                        <span class="num ml-1.5 rounded-ctl px-1.5 py-0.5 text-tiny {{ $delta < 0 ? 'bg-fail-soft text-fail' : 'bg-pass-soft text-pass' }}">
                                            {{ $delta < 0 ? '▼' : '▲' }}{{ number_format(abs($delta) * 100, 1) }}
                                        </span>
                                    @endif
                                </td>

                                <td class="num text-right text-muted">
                                    {{ $item['baseline_score'] === null ? '—' : number_format($item['baseline_score'] * 100, 1).'%' }}
                                </td>

                                <td class="w-40">
                                    @if (count(array_filter($item['scores'], fn ($s) => $s !== null)) > 1)
                                        <x-evals-ui::trend-chart :values="$item['scores']" :width="140" :height="28" compact
                                                                 :baseline="$item['baseline_score']"/>
                                    @else
                                        <span class="text-tiny text-faint">—</span>
                                    @endif
                                </td>

                                <td class="num text-right">{{ $item['runs'] }}</td>

                                <td class="text-right text-small text-faint">
                                    {{ $item['last_run_at'] ? \Illuminate\Support\Carbon::parse($item['last_run_at'])->diffForHumans(short: true) : 'never' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
    @endif
</div>
