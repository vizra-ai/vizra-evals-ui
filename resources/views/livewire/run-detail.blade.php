<div @if ($running) wire:poll.{{ config('evals-ui.poll_interval', '2s') }} @endif>
    @php
        $goodThreshold = (float) config('evals-ui.thresholds.good', 0.9);
        $warnThreshold = (float) config('evals-ui.thresholds.warn', 0.7);

        $band = $run->score === null ? 'text-faint' : match (true) {
            $run->score >= $goodThreshold => 'text-pass',
            $run->score >= $warnThreshold => 'text-warn',
            default => 'text-fail',
        };

        $bandLabel = $run->score === null ? null : match (true) {
            $run->score >= $goodThreshold => 'good band, '.round($goodThreshold * 100).'+',
            $run->score >= $warnThreshold => 'warn band, '.round($warnThreshold * 100).'–'.round($goodThreshold * 100),
            default => 'fail band, below '.round($warnThreshold * 100),
        };
    @endphp

    <nav class="mb-5 flex items-center gap-2 text-small text-faint">
        <a href="{{ route('evals-ui.suites.index') }}" wire:navigate class="transition-colors hover:text-ink">Suites</a>
        <span>&rsaquo;</span>
        <a href="{{ route('evals-ui.suites.show', \Vizra\EvalsUi\Support\SuiteSlug::encode($run->suite)) }}" wire:navigate class="text-muted transition-colors hover:text-ink">{{ class_basename($run->suite) }}</a>
        <span>&rsaquo;</span>
        <span class="font-mono text-ink">{{ substr($run->id, -8) }}</span>
    </nav>

    <x-evals-ui::status-banner :message="$flash"/>
    <x-evals-ui::confirm-dialog :pending="$pending"/>

    @if ($run->status === 'failed')
        <div class="mb-5 rounded-card border border-fail-edge bg-fail-soft px-4 py-3 text-ui">
            <div class="eyebrow mb-1 !text-fail">Run failed</div>
            <span class="font-mono text-tiny">{{ $run->summary['failure'] ?? 'No failure detail recorded.' }}</span>
        </div>
    @endif

    {{--
        What the gate decided — the same thing the command's exit code said,
        which is what CI acted on. Only when it failed: a passing gate is the
        expected case and gets a word in the metadata strip lower down, because
        a banner shown on every successful run is one nobody reads.

        Null on runs recorded before the verdict was persisted, which reads as
        "nothing to say" rather than as a failure.
    --}}
    @if (($run->gate['passed'] ?? true) === false)
        <div class="mb-5 rounded-card border border-fail-edge bg-fail-soft px-4 py-3 text-ui">
            <div class="eyebrow mb-1 !text-fail">Gate failed</div>
            @foreach ($run->gate['failures'] ?? [] as $failure)
                <div class="font-mono text-tiny">{{ $failure }}</div>
            @endforeach
        </div>
    @endif

    @if ($running)
        {{-- Live progress while the run executes --}}
        <div class="card p-5">
            <div class="mb-2 flex items-baseline justify-between">
                <span class="eyebrow">Progress</span>
                <span class="num text-ui">
                    {{ $progress['done'] }}@if ($progress['planned']) / {{ $progress['planned'] }} @endif samples
                </span>
            </div>

            @if ($progress['planned'])
                <div class="progress">
                    <span style="width: {{ min(100, $progress['done'] / max(1, $progress['planned']) * 100) }}%"></span>
                </div>
            @endif

            @if ($liveTail !== null && $liveTail->isNotEmpty())
                <table class="data-table mt-4">
                    <thead><tr><th>Row</th><th>Sample</th><th>Model</th><th>Status</th><th>Score</th><th>Duration</th></tr></thead>
                    <tbody>
                        @foreach ($liveTail as $sample)
                            <tr wire:key="tail-{{ $sample->id }}">
                                <td class="num">{{ $sample->row_index }}</td>
                                <td class="num">{{ $sample->sample_index }}</td>
                                <td><x-evals-ui::combo-chip :combo="$sample->combo_key"/></td>
                                <td><x-evals-ui::status-pill :status="$sample->status"/></td>
                                <td><x-evals-ui::score-badge :score="$sample->score" :meter="false"/></td>
                                <td><x-evals-ui::duration :ms="$sample->duration_ms"/></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @else
        {{-- Hero: one honest headline, then depth on demand --}}
        <div class="card mb-5 flex flex-col gap-8 p-7 lg:flex-row lg:items-stretch">
            <div class="flex min-w-0 flex-1 flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-body font-semibold tracking-tight">Run <span class="num">{{ substr($run->id, -8) }}</span></span>
                    <x-evals-ui::status-pill :status="$run->status"/>
                    @if ($run->is_baseline)
                        <span class="chip bg-baseline-soft text-baseline">&#9733; baseline</span>
                    @endif
                    @if ($run->config['dry_run'] ?? false)
                        <span class="chip bg-inset text-faint">dry run</span>
                    @endif
                    <span class="font-mono text-tiny text-faint">
                        {{ $run->started_at?->format('j M, H:i') }}
                        @if ($run->summary['duration_ms'] ?? null)
                            &middot; <x-evals-ui::duration :ms="$run->summary['duration_ms']"/>
                        @endif
                    </span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-baseline gap-3">
                        @if ($run->score !== null)
                            <span class="num text-hero font-medium leading-none tracking-tighter {{ $band }}">{{ number_format($run->score * 100, 1) }}<span class="text-stat text-faint">%</span></span>
                        @else
                            <span class="num text-hero font-medium leading-none text-faint">&mdash;</span>
                        @endif
                        @if ($this->baseline !== null && $run->score !== null && $this->baseline->score !== null)
                            @php $delta = $run->score - $this->baseline->score; @endphp
                            @if (abs($delta) >= 0.0005)
                                <span class="num rounded-ctl px-2 py-0.5 text-tiny {{ $delta < 0 ? 'bg-fail-soft text-fail' : 'bg-pass-soft text-pass' }}">
                                    {{ $delta < 0 ? '▼' : '▲' }} {{ number_format(abs($delta) * 100, 1) }} vs baseline
                                </span>
                            @endif
                        @endif
                    </div>
                    <span class="num text-tiny text-faint">
                        @if (($run->summary['score_stddev'] ?? null) !== null)&plusmn;{{ number_format($run->summary['score_stddev'] * 100, 1) }} across @endif{{ $run->total_samples }} samples{{ $bandLabel ? ' · '.$bandLabel : '' }}
                    </span>
                </div>

                @php $counts = $this->rowCounts; @endphp
                <p class="m-0 max-w-[56ch] text-ui leading-relaxed text-muted">
                    @if ($counts['belowWarn'] > 0)
                        <span class="font-medium text-ink">{{ $counts['belowWarn'] }} of {{ $counts['all'] }} rows fell below {{ round($warnThreshold * 100) }}%.</span>
                    @elseif ($counts['all'] > 0)
                        <span class="font-medium text-ink">All {{ $counts['all'] }} rows scored {{ round($warnThreshold * 100) }}% or better.</span>
                    @endif
                    @if ($run->error_count > 0)
                        {{ $run->error_count }} {{ \Illuminate\Support\Str::plural('sample', $run->error_count) }} errored.
                    @endif
                    @if ($run->pass_rate !== null)
                        Pass rate <span class="num">{{ number_format($run->pass_rate * 100, 1) }}%</span>.
                    @endif
                </p>

                <div class="mt-auto flex flex-wrap gap-2 pt-1">
                    @if ($this->baseline !== null)
                        <a href="{{ route('evals-ui.compare', ['run' => $run, 'baseline' => 'baseline']) }}" wire:navigate class="pill pill-primary">
                            Compare with baseline
                        </a>
                    @endif
                    @if ($run->status === 'completed' && ! $run->is_baseline)
                        <button type="button" wire:click="confirm('promoteBaseline')"
                                class="pill pill-soft font-medium">
                            Set as baseline
                        </button>
                    @elseif ($run->is_baseline)
                        <button type="button" wire:click="confirm('clearBaseline')"
                                class="pill pill-soft hover:!text-fail">
                            Clear baseline
                        </button>
                    @endif

                    {{--
                        The failing rows, written as a prompt. Paste it into the
                        agent already open on this repository, get a suggested
                        change, then re-run to find out whether it helped —
                        that last step is what makes it more than a convenience.

                        Rendered into the page rather than fetched on click:
                        clipboard writes must happen in the same tick as the
                        gesture, and a Livewire round trip loses that.
                    --}}
                    @if ($briefing !== null)
                        <div x-data="{
                                 copied: false,
                                 copy() {
                                     navigator.clipboard.writeText($refs.briefing.value).then(() => {
                                         this.copied = true;
                                         setTimeout(() => this.copied = false, 2000);
                                     });
                                 },
                             }">
                            <textarea x-ref="briefing" class="sr-only" readonly tabindex="-1" aria-hidden="true">{{ $briefing }}</textarea>

                            <button type="button" @click="copy()" class="pill pill-soft font-medium">
                                <span x-show="! copied">Copy for AI</span>
                                <span x-show="copied" x-cloak class="text-pass">Copied &mdash; paste into your agent</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @if (count($this->trend) > 1)
                <div class="flex w-full flex-none flex-col gap-3 border-t border-hairline pt-5 lg:w-[330px] lg:border-l lg:border-t-0 lg:pl-7 lg:pt-0">
                    <div class="flex items-baseline gap-2">
                        <span class="text-small font-medium">Score trend</span>
                        <span class="ml-auto font-mono text-tiny text-faint">last {{ count($this->trend) }} runs</span>
                    </div>
                    {{-- Same component as the suite hero, so a trend looks like
                         a trend wherever it appears. Its own caption carries the
                         baseline legend, so no hand-built key is needed here. --}}
                    <x-evals-ui::trend-chart :values="$this->trend" :width="330" :height="90"
                                             :baseline="$this->baseline?->score ?? ($run->is_baseline ? $run->score : null)"
                                             :label="'Score across the last '.count($this->trend).' runs of this suite'"/>
                </div>
            @endif
        </div>

        {{-- Meta strip: config, tokens, cost and per-model splits live one keystroke away --}}
        <details class="group mb-6 rounded-card bg-inset">
            <summary class="flex cursor-pointer select-none flex-wrap items-center gap-x-5 gap-y-1 px-4 py-3 font-mono text-tiny tabular-nums text-muted [&::-webkit-details-marker]:hidden">
                <span class="text-faint transition-transform group-open:rotate-90">&#9656;</span>
                <span><span class="text-faint">rows</span> {{ $run->total_rows }} &times; {{ $run->total_rows > 0 ? round($run->total_samples / max(1, $run->total_rows)) : 0 }}</span>
                @if ($run->pass_rate !== null)<span><span class="text-faint">pass</span> {{ number_format($run->pass_rate * 100, 1) }}%</span>@endif
                @if ($run->total_cost !== null)<span><span class="text-faint">cost</span> ${{ number_format($run->total_cost, 4) }}</span>@endif
                @if ($run->judge_cost !== null && $run->judge_cost > 0)<span><span class="text-faint">judge</span> ${{ number_format($run->judge_cost, 4) }}</span>@endif
                @if ($run->error_count > 0)<span><span class="text-faint">errors</span> {{ $run->error_count }}</span>@endif
                @if (count($this->comboKeys) > 0 && $this->comboKeys !== ['-'])
                    <span class="hidden md:inline"><span class="text-faint">models</span> {{ implode(', ', array_slice($this->comboKeys, 0, 3)) }}@if (count($this->comboKeys) > 3)&hellip;@endif</span>
                @endif
                @if (($run->gate['passed'] ?? null) === true)
                    <span class="text-pass">gate passed</span>
                @endif
                @if ($run->git_sha !== null)
                    <span><span class="text-faint">git</span> {{ $run->git_branch ? $run->git_branch.'@' : '' }}{{ substr($run->git_sha, 0, 7) }}@if ($run->git_dirty)<span class="text-warn">*</span>@endif</span>
                    {{-- Hidden on narrow screens: the strip is one line, and a
                         commit subject is the longest thing that could join it. --}}
                    @if ($run->git_message)
                        <span class="hidden lg:inline">{{ \Illuminate\Support\Str::limit($run->git_message, 48) }}</span>
                    @endif
                @endif
                <span class="ml-auto text-faint">config{{ count($run->summary['per_combo'] ?? []) > 1 ? ', per-model split' : '' }}</span>
            </summary>
            <div class="flex flex-col gap-4 px-5 pb-5 pt-1">
                @if (count($run->summary['per_combo'] ?? []) > 1)
                    <div class="table-card !shadow-none">
                        <table class="data-table">
                            <thead><tr><th>Model</th><th class="text-right">Rows</th><th>Pass rate</th><th>Score</th></tr></thead>
                            <tbody>
                                @foreach ($run->summary['per_combo'] as $combo)
                                    <tr>
                                        <td><x-evals-ui::combo-chip :combo="$combo['combo_key']"/></td>
                                        <td class="num text-right">{{ $combo['rows'] }}</td>
                                        <td class="num">{{ $combo['pass_rate'] !== null ? number_format($combo['pass_rate'] * 100, 1).'%' : '—' }}</td>
                                        <td><x-evals-ui::score-badge :score="$combo['score_mean']" :stddev="$combo['score_stddev'] ?? null"/></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <div>
                    <div class="eyebrow mb-1.5">Run configuration</div>
                    <x-evals-ui::code-block :content="$run->config" :lines="20"/>
                </div>
            </div>
        </details>

        {{-- Row filters --}}
        @php $counts = $this->rowCounts; @endphp
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <h2 class="text-body font-semibold tracking-tight">Rows</h2>

            <div class="seg">
                <button type="button" wire:click="setStatus('failing')" class="seg-item {{ $status === 'failing' ? 'seg-item-active' : '' }}">
                    Failing <span class="num {{ $counts['failing'] > 0 ? 'text-fail' : '' }}">{{ $counts['failing'] }}</span>
                </button>
                <button type="button" wire:click="setStatus('')" class="seg-item {{ $status === '' ? 'seg-item-active' : '' }}">
                    All <span class="num">{{ $counts['all'] }}</span>
                </button>
                <button type="button" wire:click="setStatus('errors')" class="seg-item {{ $status === 'errors' ? 'seg-item-active' : '' }}">
                    Errors <span class="num {{ $counts['errors'] > 0 ? 'text-warn' : '' }}">{{ $counts['errors'] }}</span>
                </button>
            </div>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <span class="relative">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-faint" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <circle cx="7" cy="7" r="4.5" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M10.5 10.5L14 14" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search inputs&hellip;"
                           class="control w-52 border border-hairline bg-surface pl-9"/>
                </span>

                @if (count($this->comboKeys) > 1)
                    <x-evals-ui::select wire:model.live="combo">
                        <option value="">All models</option>
                        @foreach ($this->comboKeys as $key)
                            <option value="{{ $key }}">{{ $key }}</option>
                        @endforeach
                    </x-evals-ui::select>
                @endif

                <x-evals-ui::select wire:model.live="sort">
                    <option value="score">Worst first</option>
                    <option value="pass_rate">Lowest pass rate</option>
                    <option value="index">Dataset order</option>
                </x-evals-ui::select>
            </div>
        </div>

        @if ($rows->total() === 0)
            <x-evals-ui::empty-state title="No rows match">Adjust the filters above.</x-evals-ui::empty-state>
        @else
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="w-14">Row</th>
                            <th>Input</th>
                            <th class="w-28">Samples</th>
                            <th class="w-36">Score</th>
                            <th class="w-24 text-right">Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $isExpanded = in_array($row['key'], $this->expanded, true);
                                $rowFailing = ($row['pass_rate'] ?? 0) < 1.0;
                            @endphp
                            <tr wire:key="row-{{ md5($row['key']) }}" class="cursor-pointer {{ $isExpanded ? 'bg-inset' : '' }}" wire:click="toggleRow('{{ $row['key'] }}')">
                                <td class="num text-tiny text-faint">{{ str_pad($row['row_index'], 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="max-w-md">
                                    <span class="flex items-center gap-2.5">
                                        <span class="text-tiny {{ $rowFailing ? 'text-fail' : 'text-faint' }} inline-block transition-transform {{ $isExpanded ? 'rotate-90' : '' }}">&rsaquo;</span>
                                        <span class="truncate text-ui {{ $isExpanded ? 'font-medium' : '' }}" title="{{ $row['input_preview'] }}">{{ $row['input_preview'] }}</span>
                                        @if (($row['errors'] ?? 0) > 0)
                                            <span class="flex-none rounded-ctl bg-warn-soft px-1.5 py-0.5 font-mono text-micro text-warn">{{ $row['errors'] }} {{ \Illuminate\Support\Str::plural('error', $row['errors']) }}</span>
                                        @endif
                                        @if (count($this->comboKeys) > 1)
                                            <x-evals-ui::combo-chip :combo="$row['combo_key']" class="flex-none"/>
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <x-evals-ui::sample-dots :passed="$row['passed']" :samples="$row['samples']" :errors="$row['errors'] ?? 0"/>
                                </td>
                                <td><x-evals-ui::score-bar :score="$row['score_mean']" :stddev="$row['score_stddev']"/></td>
                                <td class="num text-right text-tiny text-faint">
                                    @if (($row['cost'] ?? null) !== null)${{ number_format($row['cost'], 4) }}@else &mdash;@endif
                                </td>
                            </tr>
                            @if ($isExpanded)
                                <tr wire:key="detail-{{ md5($row['key']) }}">
                                    <td colspan="5" class="!p-0">
                                        <livewire:evals-ui.sample-detail
                                            lazy
                                            :run-id="$run->id"
                                            :row-hash="$row['row_hash']"
                                            :combo-key="$row['combo_key']"
                                            :key="'sample-'.md5($row['key'])"/>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                @if ($rows->hasPages())
                    @include('evals-ui::partials.pagination', ['paginator' => $rows])
                @endif
            </div>
        @endif
    @endif
</div>
