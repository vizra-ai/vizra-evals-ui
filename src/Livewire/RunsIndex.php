<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Support\SuiteStats;

/**
 * Every run, newest first.
 *
 * This is the gap the dashboard leaves: it shows the last eight runs, and the
 * suite page needs you to know which suite you want. A run from last week whose
 * suite you cannot remember was, until this screen existed, genuinely
 * unreachable without editing a URL.
 */
#[Layout('evals-ui::layouts.app')]
class RunsIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $suite = '';

    #[Url]
    public string $status = '';

    public function updatedSuite(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $runs = EvalRun::query()
            /*
             * Calibration runs are excluded here for the same reason
             * SuiteStats leaves them out: they measure the judge rather than an
             * agent, carry no score, and appear as a scoreless row named after
             * the judge class — which reads like a broken suite.
             */
            ->where('suite', 'not like', 'calibration:%')
            ->when($this->suite !== '', fn ($query) => $query->where('suite', $this->suite))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('evals-ui.per_page', 25));

        return view('evals-ui::livewire.runs-index', [
            'runs' => $runs,
            // Named suites for the filter, from the same source the rest of the
            // dashboard uses so a suite cannot appear here and nowhere else.
            'suites' => SuiteStats::overview()->pluck('suite')->sort()->values(),
        ]);
    }
}
