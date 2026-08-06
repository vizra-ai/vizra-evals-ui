<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Vizra\Evals\Models\EvalRowResult;

/**
 * The expanded drill-down for one logical row of a run: every sample with
 * its response, usage, and assertions (incl. judge reasoning). Embedded
 * with the `lazy` attribute (declared at the embed site, so direct
 * component tests stay eager), so queries only run once a row is
 * actually expanded and scrolled into view.
 */
class SampleDetail extends Component
{
    public string $runId;

    public string $rowHash;

    public string $comboKey;

    public function placeholder(): View
    {
        return view('evals-ui::livewire.sample-detail-placeholder');
    }

    public function render(): View
    {
        $samples = EvalRowResult::query()
            ->with('assertionResults')
            ->where('run_id', $this->runId)
            ->where('row_hash', $this->rowHash)
            ->where('combo_key', $this->comboKey)
            ->orderBy('sample_index')
            ->get();

        return view('evals-ui::livewire.sample-detail', [
            'samples' => $samples,
        ]);
    }
}
