<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Vizra\EvalsUi\Support\SuiteStats;

/**
 * Every suite, in one list you can sort.
 *
 * The dashboard answers "did anything get worse" — a triage screen, worst
 * first, deliberately without controls. This answers "show me all of them",
 * which is the other half and the half a summary cannot do.
 *
 * Reads `SuiteStats::overview()` rather than querying again: the dashboard
 * already needed exactly this shape, including the scores behind each
 * sparkline, and a second implementation would be a second thing to keep true.
 */
#[Layout('evals-ui::layouts.app')]
class SuitesIndex extends Component
{
    #[Url]
    public string $sort = 'attention';

    public function render(): View
    {
        // No search here: ⌘K finds a suite by name across the whole dashboard,
        // and a box on this screen would be the same job in a narrower scope.
        $suites = SuiteStats::overview();

        $suites = match ($this->sort) {
            'name' => $suites->sortBy(fn (array $row) => class_basename($row['suite'])),
            'runs' => $suites->sortByDesc('runs'),
            'recent' => $suites->sortByDesc(fn (array $row) => $row['last_run_at'] ?? ''),
            /*
             * Worst first by default, and "worst" means furthest below its own
             * baseline rather than lowest absolute score. A suite that scores
             * 60% and always has is working as intended; one that scored 95%
             * yesterday and 80% today is the one to open.
             *
             * Suites that have never run sort last: there is nothing wrong with
             * them, there is just nothing to say.
             */
            default => $suites->sortBy(function (array $row) {
                $latest = $row['latest']?->score;

                if ($latest === null) {
                    return 2;
                }

                return $row['baseline_score'] === null
                    ? 1 - (float) $latest
                    : -1 + ((float) $latest - $row['baseline_score']);
            }),
        };

        return view('evals-ui::livewire.suites-index', [
            'suites' => $suites->values(),
            'total' => $suites->count(),
        ]);
    }
}
