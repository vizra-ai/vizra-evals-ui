<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Vizra\Evals\Models\EvalRun;
use Vizra\Evals\Run\Comparator;
use Vizra\Evals\Run\Comparison;

#[Layout('evals-ui::layouts.app')]
class CompareRuns extends Component
{
    public EvalRun $run;

    public string $reference = 'baseline';

    public function mount(EvalRun $run, ?string $baseline = null): void
    {
        $this->run = $run;
        $this->reference = $baseline ?? 'baseline';

        abort_unless($run->status === EvalRun::STATUS_COMPLETED, 422, 'Only completed runs can be compared.');
    }

    #[Computed]
    public function referenceRun(): ?EvalRun
    {
        $reference = Comparator::resolveReference($this->reference, $this->run->suite, $this->run->id);

        if ($reference === null
            || $reference->suite !== $this->run->suite
            || $reference->status !== EvalRun::STATUS_COMPLETED
            || $reference->id === $this->run->id) {
            return null;
        }

        return $reference;
    }

    #[Computed]
    public function comparison(): ?Comparison
    {
        return $this->referenceRun() === null
            ? null
            : Comparator::compare($this->run, $this->referenceRun());
    }

    #[Computed]
    public function candidates(): array
    {
        return EvalRun::query()
            ->where('suite', $this->run->suite)
            ->where('status', EvalRun::STATUS_COMPLETED)
            ->where('id', '!=', $this->run->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'created_at', 'score', 'pass_rate', 'is_baseline'])
            ->all();
    }

    public function render(): View
    {
        return view('evals-ui::livewire.compare-runs')->title('Compare — Evals');
    }
}
