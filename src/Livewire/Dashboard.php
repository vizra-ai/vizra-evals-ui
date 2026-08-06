<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Support\SuiteStats;

/**
 * The first screen.
 *
 * It used to be a table of every suite, sorted by nothing in particular,
 * leaving you to scan the score column for the red one. It now leads with what
 * is below its baseline or outright broken — the same shape as the Vizra Cloud
 * overview, because moving between the local dashboard and the hosted one
 * should not feel like moving between two products.
 */
#[Layout('evals-ui::layouts.app')]
class Dashboard extends Component
{
    public function render(): View
    {
        $suites = SuiteStats::overview();
        $latest = SuiteStats::latestRunPerSuite($suites->pluck('suite'));

        $attention = $suites
            ->map(fn (array $suite) => [...$suite, 'run' => $latest->get($suite['suite'])])
            ->filter(fn (array $suite) => $this->needsAttention($suite['run'], $suite['baseline_score']))
            // Worst first: the point of the screen is what to look at next.
            ->sortBy(fn (array $suite) => $this->severity($suite['run'], $suite['baseline_score']))
            ->values();

        return view('evals-ui::livewire.dashboard', [
            'suites' => $suites,
            'attention' => $attention,
            'recent' => SuiteStats::recentRuns(),
        ])->title('Evals');
    }

    /**
     * Whether a suite is worth surfacing.
     *
     * A failed or errored run counts even without a baseline: something went
     * wrong and nobody has necessarily looked. A score below baseline counts
     * only once a baseline exists to be below — otherwise every suite would be
     * flagged on its first run.
     */
    private function needsAttention(?EvalRun $run, ?float $baselineScore): bool
    {
        if ($run === null || $run->is_baseline) {
            return false;
        }

        // A run still in flight is not a problem, it is a run.
        if ($run->status === EvalRun::STATUS_RUNNING) {
            return false;
        }

        if ($run->status !== EvalRun::STATUS_COMPLETED || $run->score === null) {
            return true;
        }

        return $baselineScore !== null && (float) $run->score < $baselineScore;
    }

    /** Sorts worst first; a broken run outranks any regression. */
    private function severity(?EvalRun $run, ?float $baselineScore): float
    {
        if ($run === null || $run->status !== EvalRun::STATUS_COMPLETED || $run->score === null) {
            return -100.0;
        }

        return (float) $run->score - ($baselineScore ?? (float) $run->score);
    }
}
