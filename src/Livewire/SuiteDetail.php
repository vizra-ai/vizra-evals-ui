<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Vizra\Evals\Evaluation;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Actions\ClearBaseline;
use Vizra\EvalsUi\Actions\PromoteBaseline;
use Vizra\EvalsUi\Livewire\Concerns\ConfirmsActions;
use Vizra\EvalsUi\Support\SuiteSlug;
use Vizra\EvalsUi\Support\SuiteStats;

#[Layout('evals-ui::layouts.app')]
class SuiteDetail extends Component
{
    use ConfirmsActions;
    use WithPagination;

    public string $suite = '';

    #[Url]
    public string $status = '';

    public function mount(string $suite): void
    {
        $this->suite = SuiteSlug::decode($suite);

        $known = is_subclass_of($this->suite, Evaluation::class)
            || EvalRun::where('suite', $this->suite)->exists();

        abort_unless($known, 404);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /** @return array<int, string> */
    protected function confirmable(): array
    {
        return ['promoteBaseline', 'clearBaseline', 'markFailed'];
    }

    /**
     * The stakes, per action.
     *
     * Each of these names something the reader cannot get from the row they
     * clicked — which run is being replaced, what it scored, whether the job is
     * still alive. That is the entire reason these are dialogs and not a line
     * of browser text.
     *
     * @return array{action: string, arg: ?string, title: string, lines: array<int, string>, confirm: string}
     */
    protected function pendingFor(string $action, ?string $arg): array
    {
        $short = fn (?EvalRun $run) => $run === null ? '—' : substr($run->id, -8);
        $score = fn (?EvalRun $run) => $run?->score === null ? '—' : number_format($run->score * 100, 1).'%';

        $baseline = EvalRun::where('suite', $this->suite)->where('is_baseline', true)->first();

        return match ($action) {
            'promoteBaseline' => (function () use ($arg, $baseline, $short, $score) {
                $run = EvalRun::where('suite', $this->suite)->findOrFail($arg);

                $lines = ["Runs of this suite will be compared against <span class=\"font-mono\">{$short($run)}</span> at <span class=\"font-mono\">{$score($run)}</span>."];

                if ($baseline !== null && ! $baseline->is($run)) {
                    $delta = $run->score !== null && $baseline->score !== null
                        ? sprintf('%+.1f', ($run->score - $baseline->score) * 100)
                        : null;

                    $lines[] = "It replaces <span class=\"font-mono\">{$short($baseline)}</span> at "
                        ."<span class=\"font-mono\">{$score($baseline)}</span>"
                        .($delta === null ? '.' : ", a change of <span class=\"font-mono\">{$delta}</span> points.");
                }

                return [
                    'action' => 'promoteBaseline',
                    'arg' => $arg,
                    'title' => 'Set this run as the baseline?',
                    'lines' => $lines,
                    'confirm' => 'Set as baseline',
                ];
            })(),

            'clearBaseline' => [
                'action' => 'clearBaseline',
                'arg' => null,
                'title' => 'Clear the baseline?',
                'lines' => [
                    $baseline === null
                        ? 'No baseline is currently set.'
                        : "Unsets <span class=\"font-mono\">{$short($baseline)}</span> at <span class=\"font-mono\">{$score($baseline)}</span>.",
                    'Every delta on this page stops being computed until another run is promoted. No runs are deleted.',
                ],
                'confirm' => 'Clear baseline',
            ],

            'markFailed' => (function () use ($arg, $short) {
                $run = EvalRun::where('suite', $this->suite)->findOrFail($arg);
                $age = $run->started_at?->diffForHumans(syntax: true) ?? 'some time ago';

                return [
                    'action' => 'markFailed',
                    'arg' => $arg,
                    'title' => 'Mark this run as failed?',
                    'lines' => [
                        "Run <span class=\"font-mono\">{$short($run)}</span> started {$age} and has not reported since.",
                        /*
                         * The stake the old one-line confirm hid entirely. This
                         * writes a failure into a job nothing here can stop, so
                         * a worker that is merely slow will carry on and record
                         * over it.
                         */
                        'This does not stop the job. If a worker is still processing it, its results will be recorded over this.',
                    ],
                    'confirm' => 'Mark failed',
                ];
            })(),

            default => abort(404),
        };
    }

    public function promoteBaseline(string $runId): string
    {
        $run = EvalRun::where('suite', $this->suite)->findOrFail($runId);

        PromoteBaseline::handle($run);

        return 'Run '.substr($run->id, -8).' is now the baseline for '.class_basename($this->suite).'.';
    }

    public function clearBaseline(): string
    {
        ClearBaseline::handle($this->suite);

        return 'Baseline cleared for '.class_basename($this->suite).'.';
    }

    public function markFailed(string $runId): string
    {
        $run = EvalRun::where('suite', $this->suite)
            ->where('status', EvalRun::STATUS_RUNNING)
            ->where('started_at', '<', now()->subMinutes((int) config('evals-ui.stale_after_minutes', 60)))
            ->where('id', $runId)
            ->first();

        /*
         * Report rather than no-op.
         *
         * This used to end in `?->update(...)`, so a run that stopped being
         * stale between render and click — because a worker finished it —
         * silently did nothing and re-rendered identically. That was tolerable
         * when the trigger was a browser confirm; after a dialog has promised
         * something, saying nothing is a bug you can watch happen.
         */
        if ($run === null) {
            return 'Nothing to mark: that run is no longer a stale running run. It may have finished on its own.';
        }

        $run->update([
            'status' => EvalRun::STATUS_FAILED,
            'summary' => ['failure' => 'Marked as failed from the dashboard (stale run).'],
            'finished_at' => now(),
        ]);

        return 'Run '.substr($run->id, -8).' is marked failed.';
    }

    /**
     * The one-sentence read on the suite, written the way you'd say it to a
     * colleague. It sits above the runs table so the page answers "is this
     * healthy?" before anyone parses a single row.
     *
     * Deliberately built from the run's own denormalised columns and a
     * baseline comparison — never by decoding `summary['per_row']`, which is
     * a multi-megabyte blob on a large suite and would be paid for on every
     * poll.
     *
     * @return array{tone: string, headline: string, facts: array<int, string>}|null
     */
    private function verdict(?EvalRun $latest, ?EvalRun $baseline): ?array
    {
        if ($latest === null || $latest->score === null) {
            return null;
        }

        $epsilon = (float) config('evals.compare.epsilon', 0.05);
        $delta = $baseline?->score === null ? null : (float) $latest->score - (float) $baseline->score;

        [$tone, $headline] = match (true) {
            $baseline === null => ['muted', 'No baseline set.'],
            $latest->id === $baseline->id => ['muted', 'This is the baseline.'],
            $delta > $epsilon => ['pass', 'Improving.'],
            $delta < -$epsilon => ['fail', 'Below baseline.'],
            default => ['pass', 'Holding steady.'],
        };

        $facts = [];

        if ($latest->pass_rate !== null) {
            $facts[] = number_format((float) $latest->pass_rate * 100, 1).'% pass rate';
        }

        if ($latest->error_count > 0) {
            $facts[] = $latest->error_count.' '.str('sample')->plural($latest->error_count).' errored';
        }

        if ($delta !== null && abs($delta) > 0.0001) {
            $facts[] = sprintf('%+.1f pts vs baseline', $delta * 100);
        }

        return ['tone' => $tone, 'headline' => $headline, 'facts' => $facts];
    }

    public function paginationView(): string
    {
        return 'evals-ui::partials.pagination';
    }

    public function paginationSimpleView(): string
    {
        return 'evals-ui::partials.pagination';
    }

    public function render(): View
    {
        $runs = EvalRun::query()
            ->where('suite', $this->suite)
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->select([
                'id', 'suite', 'name', 'status', 'git_sha', 'git_branch', 'git_dirty', 'config',
                'score', 'pass_rate', 'total_rows', 'total_samples', 'error_count',
                'total_cost', 'judge_cost', 'is_baseline', 'started_at', 'finished_at', 'created_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('evals-ui.per_page', 25));

        $baseline = EvalRun::baselineFor($this->suite);
        $latest = EvalRun::latestCompletedFor($this->suite);

        $description = is_subclass_of($this->suite, Evaluation::class)
            ? app($this->suite)->description()
            : '';

        return view('evals-ui::livewire.suite-detail', [
            'runs' => $runs,
            'latest' => $latest,
            'baseline' => $baseline,
            'verdict' => $this->verdict($latest, $baseline),
            'trend' => SuiteStats::scoreTrend($this->suite),
            'description' => $description,
            'registered' => is_subclass_of($this->suite, Evaluation::class),
            'staleBefore' => now()->subMinutes((int) config('evals-ui.stale_after_minutes', 60)),
            'hasRunning' => EvalRun::query()
                ->where('suite', $this->suite)
                ->where('status', EvalRun::STATUS_RUNNING)
                ->where('started_at', '>=', now()->subMinutes((int) config('evals-ui.stale_after_minutes', 60)))
                ->exists(),
        ])->title(class_basename($this->suite).' — Evals');
    }
}
