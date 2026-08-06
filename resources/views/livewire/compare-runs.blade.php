<div>
    <nav class="mb-5 flex items-center gap-2 text-small text-faint">
        <a href="{{ route('evals-ui.dashboard') }}" wire:navigate class="transition-colors hover:text-ink">Suites</a>
        <span>&rsaquo;</span>
        <a href="{{ route('evals-ui.suites.show', \Vizra\EvalsUi\Support\SuiteSlug::encode($run->suite)) }}" wire:navigate class="text-muted transition-colors hover:text-ink">{{ class_basename($run->suite) }}</a>
        <span>&rsaquo;</span>
        <span class="text-ink">compare</span>
    </nav>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-stat font-semibold tracking-tight">Compare runs</h1>

        <label class="flex items-center gap-2.5 text-tiny text-muted">
            Reference
            <x-evals-ui::select wire:model.live="reference">
                <option value="baseline">Baseline</option>
                <option value="latest">Previous completed</option>
                @foreach ($this->candidates as $candidate)
                    <option value="{{ $candidate->id }}">
                        {{ $candidate->created_at->format('M j, H:i') }} — {{ $candidate->score !== null ? number_format($candidate->score * 100, 1).'%' : '—' }}{{ $candidate->is_baseline ? ' ★' : '' }}
                    </option>
                @endforeach
            </x-evals-ui::select>
        </label>
    </div>

    @if ($this->referenceRun() === null)
        <x-evals-ui::empty-state title="No reference run found">
            @if ($reference === 'baseline')
                This suite has no baseline yet — promote a completed run first.
            @else
                Pick another reference run above.
            @endif
        </x-evals-ui::empty-state>
    @else
        @php $comparison = $this->comparison(); $ref = $this->referenceRun(); @endphp

        <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
            <x-evals-ui::stat-tile label="This run">
                <a href="{{ route('evals-ui.runs.show', $run) }}" wire:navigate class="num text-ui text-accent hover:underline">{{ substr($run->id, -8) }}</a>
                <x-slot:sub>{{ $run->created_at->format('M j, H:i') }} &middot; <x-evals-ui::score-badge :score="$run->score" :meter="false"/></x-slot:sub>
            </x-evals-ui::stat-tile>
            <x-evals-ui::stat-tile label="Reference">
                <a href="{{ route('evals-ui.runs.show', $ref) }}" wire:navigate class="num text-ui text-accent hover:underline">{{ substr($ref->id, -8) }}</a>
                <x-slot:sub>{{ $ref->created_at->format('M j, H:i') }} &middot; <x-evals-ui::score-badge :score="$ref->score" :meter="false"/>{{ $ref->is_baseline ? ' ★' : '' }}</x-slot:sub>
            </x-evals-ui::stat-tile>
            <x-evals-ui::stat-tile label="Score delta">
                <x-evals-ui::delta :value="$comparison->scoreDelta"/>
            </x-evals-ui::stat-tile>
            <x-evals-ui::stat-tile label="Pass rate delta">
                <x-evals-ui::delta :value="$comparison->passRateDelta"/>
            </x-evals-ui::stat-tile>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <span class="num rounded-ctl px-2 py-1 text-tiny {{ count($comparison->regressed) > 0 ? 'bg-fail-soft text-fail' : 'bg-inset text-faint' }}">{{ count($comparison->regressed) }} regressed</span>
            <span class="num rounded-ctl px-2 py-1 text-tiny {{ count($comparison->improved) > 0 ? 'bg-pass-soft text-pass' : 'bg-inset text-faint' }}">{{ count($comparison->improved) }} improved</span>
            <span class="num rounded-ctl px-2 py-1 text-tiny {{ count($comparison->newlyFailing) > 0 ? 'bg-fail-soft text-fail' : 'bg-inset text-faint' }}">{{ count($comparison->newlyFailing) }} newly failing</span>
            @if (count($comparison->newRows) > 0)
                <span class="num rounded-ctl bg-inset px-2 py-1 text-tiny text-muted">{{ count($comparison->newRows) }} new rows</span>
            @endif
            @if (count($comparison->removedRows) > 0)
                <span class="num rounded-ctl bg-inset px-2 py-1 text-tiny text-muted">{{ count($comparison->removedRows) }} removed rows</span>
            @endif
        </div>

        @if ($comparison->regressed === [] && $comparison->improved === [])
            <x-evals-ui::empty-state title="No meaningful changes">
                Every shared row's score is within the regression tolerance and no pass rates moved.
            </x-evals-ui::empty-state>
        @endif

        @foreach ([['Regressed', $comparison->regressed, 'text-fail', '↓'], ['Improved', $comparison->improved, 'text-pass', '↑']] as [$label, $rows, $tone, $arrow])
            @if ($rows !== [])
                @php $newlyFailingKeys = array_column($comparison->newlyFailing, 'key'); @endphp
                <div class="mb-6">
                    <h2 class="mb-3 text-body font-semibold tracking-tight {{ $tone }}">{{ $arrow }} {{ $label }} ({{ count($rows) }})</h2>
                    <div class="table-card">
                        <table class="data-table">
                            <thead>
                                <tr><th>Row</th><th>Model</th><th>Reference</th><th></th><th>This run</th><th>Score delta</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr wire:key="{{ $label }}-{{ md5($row['key']) }}">
                                        <td class="max-w-md">
                                            <a href="{{ route('evals-ui.runs.show', $run) }}?search={{ urlencode(mb_substr($row['input_preview'], 0, 30)) }}" wire:navigate
                                               class="block truncate hover:text-accent" title="{{ $row['input_preview'] }}">{{ $row['input_preview'] }}</a>
                                            @if (in_array($row['key'], $newlyFailingKeys, true))
                                                <span class="rounded bg-fail-soft px-1 py-0.5 font-mono text-micro text-fail">newly failing</span>
                                            @endif
                                        </td>
                                        <td><x-evals-ui::combo-chip :combo="$row['combo_key']"/></td>
                                        <td>
                                            <x-evals-ui::score-badge :score="$row['before']['score_mean']" :meter="false"/>
                                            <span class="num ml-1 text-tiny text-faint">{{ $row['before']['pass_rate'] !== null ? number_format($row['before']['pass_rate'] * 100).'% pass' : '' }}</span>
                                        </td>
                                        <td class="text-faint">&rarr;</td>
                                        <td>
                                            <x-evals-ui::score-badge :score="$row['after']['score_mean']" :meter="false"/>
                                            <span class="num ml-1 text-tiny text-faint">{{ $row['after']['pass_rate'] !== null ? number_format($row['after']['pass_rate'] * 100).'% pass' : '' }}</span>
                                        </td>
                                        <td>
                                            @if ($row['before']['score_mean'] !== null && $row['after']['score_mean'] !== null)
                                                <x-evals-ui::delta :value="$row['after']['score_mean'] - $row['before']['score_mean']"/>
                                            @else
                                                <span class="num text-faint">&mdash;</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach

        @if ($comparison->newRows !== [] || $comparison->removedRows !== [])
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ([['New rows', $comparison->newRows], ['Removed rows', $comparison->removedRows]] as [$label, $rows])
                    @if ($rows !== [])
                        <div>
                            <h2 class="mb-2 text-ui font-medium text-muted">{{ $label }} ({{ count($rows) }})</h2>
                            <ul class="card space-y-1 p-3 text-tiny text-muted">
                                @foreach (array_slice($rows, 0, 20) as $row)
                                    <li class="truncate">{{ $row['input_preview'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    @endif
</div>
