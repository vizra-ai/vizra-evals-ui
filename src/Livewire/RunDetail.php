<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Actions\ClearBaseline;
use Vizra\EvalsUi\Actions\PromoteBaseline;
use Vizra\EvalsUi\Livewire\Concerns\ConfirmsActions;
use Vizra\EvalsUi\Support\RunBriefing;
use Vizra\EvalsUi\Support\SuiteStats;

#[Layout('evals-ui::layouts.app')]
class RunDetail extends Component
{
    use ConfirmsActions;

    public EvalRun $run;

    #[Url]
    public string $status = '';

    #[Url]
    public string $combo = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $sort = 'score';

    #[Url]
    public int $page = 1;

    /** @var array<int, string> keys of expanded rows */
    public array $expanded = [];

    public function toggleRow(string $key): void
    {
        if (in_array($key, $this->expanded, true)) {
            $this->expanded = array_values(array_diff($this->expanded, [$key]));
        } else {
            $this->expanded[] = $key;
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'combo', 'search', 'sort'], true)) {
            $this->page = 1;
        }
    }

    public function setPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    /** @return array<int, string> */
    protected function confirmable(): array
    {
        return ['promoteBaseline', 'clearBaseline'];
    }

    /**
     * The stakes, per action. Same reasoning as the suite screen: a baseline
     * change silently replaces whatever was there, and the run being replaced is
     * not on screen.
     *
     * @return array{action: string, arg: ?string, title: string, lines: array<int, string>, confirm: string}
     */
    protected function pendingFor(string $action, ?string $arg): array
    {
        $short = fn (?EvalRun $run) => $run === null ? '—' : substr($run->id, -8);
        $score = fn (?EvalRun $run) => $run?->score === null ? '—' : number_format($run->score * 100, 1).'%';

        /*
         * The suite's actual baseline, not `$this->baseline`.
         *
         * That accessor returns null when *this* run is the baseline, because
         * a run cannot show a delta against itself. Correct there, wrong here:
         * asked to clear the baseline while standing on it, the dialog said
         * "No baseline is currently set" about the very run it was clearing.
         */
        $baseline = EvalRun::baselineFor($this->run->suite);

        return match ($action) {
            'promoteBaseline' => [
                'action' => 'promoteBaseline',
                'arg' => null,
                'title' => 'Set this run as the baseline?',
                'lines' => array_values(array_filter([
                    "Runs of this suite will be compared against <span class=\"font-mono\">{$short($this->run)}</span> at <span class=\"font-mono\">{$score($this->run)}</span>.",
                    $baseline !== null && ! $baseline->is($this->run)
                        ? "It replaces <span class=\"font-mono\">{$short($baseline)}</span> at <span class=\"font-mono\">{$score($baseline)}</span>."
                        : null,
                ])),
                'confirm' => 'Set as baseline',
            ],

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

            default => abort(404),
        };
    }

    public function promoteBaseline(): string
    {
        PromoteBaseline::handle($this->run);
        $this->run->refresh();

        return 'Run '.substr($this->run->id, -8).' is now the baseline for '.class_basename($this->run->suite).'.';
    }

    public function clearBaseline(): string
    {
        ClearBaseline::handle($this->run->suite);
        $this->run->refresh();

        return 'Baseline cleared for '.class_basename($this->run->suite).'.';
    }

    /**
     * The per-row table reads the run's pre-aggregated summary, filtered and
     * paginated in memory — no re-aggregation of row_results.
     *
     * @return array<string, array<string, mixed>>
     */
    #[Computed]
    public function perRow(): array
    {
        return $this->run->summary['per_row'] ?? [];
    }

    #[Computed]
    public function comboKeys(): array
    {
        return array_values(array_unique(array_column($this->perRow(), 'combo_key')));
    }

    #[Computed]
    public function baseline(): ?EvalRun
    {
        $baseline = EvalRun::baselineFor($this->run->suite);

        return $baseline?->id === $this->run->id ? null : $baseline;
    }

    /**
     * Recent completed scores for this suite, for the header trend chart.
     *
     * @return array<int, float|null>
     */
    #[Computed]
    public function trend(): array
    {
        return SuiteStats::scoreTrend($this->run->suite);
    }

    /**
     * Row counts behind the segmented Failing / All / Errors filter.
     *
     * @return array{all: int, failing: int, errors: int, belowWarn: int}
     */
    #[Computed]
    public function rowCounts(): array
    {
        $rows = collect($this->perRow());
        $warn = (float) config('evals-ui.thresholds.warn', 0.7);

        return [
            'all' => $rows->count(),
            'failing' => $rows->filter(fn ($row) => ($row['pass_rate'] ?? 0) < 1.0)->count(),
            'errors' => $rows->filter(fn ($row) => ($row['errors'] ?? 0) > 0)->count(),
            'belowWarn' => $rows->filter(fn ($row) => $row['score_mean'] !== null && $row['score_mean'] < $warn)->count(),
        ];
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->page = 1;
    }

    public function filteredRows(): LengthAwarePaginator
    {
        $rows = collect($this->perRow())
            ->map(fn (array $row, string $key) => [...$row, 'key' => $key])
            ->values()
            ->when($this->status === 'failing', fn ($rows) => $rows->filter(fn ($row) => ($row['pass_rate'] ?? 0) < 1.0))
            ->when($this->status === 'passing', fn ($rows) => $rows->filter(fn ($row) => ($row['pass_rate'] ?? 0) >= 1.0))
            ->when($this->status === 'errors', fn ($rows) => $rows->filter(fn ($row) => ($row['errors'] ?? 0) > 0))
            ->when($this->combo !== '', fn ($rows) => $rows->where('combo_key', $this->combo))
            ->when($this->search !== '', fn ($rows) => $rows->filter(
                fn ($row) => str_contains(mb_strtolower($row['input_preview'] ?? ''), mb_strtolower($this->search))
            ));

        $rows = match ($this->sort) {
            'pass_rate' => $rows->sortBy([['pass_rate', 'asc'], ['row_index', 'asc']]),
            'index' => $rows->sortBy('row_index'),
            default => $rows->sortBy([['score_mean', 'asc'], ['row_index', 'asc']]),
        };

        $perPage = (int) config('evals-ui.per_page', 25);
        $page = min($this->page, max(1, (int) ceil($rows->count() / $perPage)));

        return new LengthAwarePaginator(
            $rows->slice(($page - 1) * $perPage, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
        );
    }

    public function render(): View
    {
        $this->run->refresh();

        $running = $this->run->status === EvalRun::STATUS_RUNNING;

        return view('evals-ui::livewire.run-detail', [
            'running' => $running,
            'progress' => $running ? [
                'done' => $this->run->rowResults()->count(),
                'planned' => $this->run->config['planned_samples'] ?? null,
            ] : null,
            'liveTail' => $running
                ? $this->run->rowResults()
                    ->latest('created_at')->latest('id')
                    ->limit(15)
                    ->get(['id', 'row_index', 'sample_index', 'combo_key', 'status', 'score', 'duration_ms', 'created_at'])
                : null,
            'rows' => $running ? null : $this->filteredRows(),
            // Only once there is something to brief on. A run still in flight
            // has no complete picture to hand an agent, and one that passed
            // has nothing to fix.
            'briefing' => $running || $this->rowCounts()['failing'] === 0
                ? null
                : (new RunBriefing($this->run))->render(),
        ])->title('Run '.$this->run->id.' — Evals');
    }
}
