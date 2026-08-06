<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Jobs\ExecuteEvalRun;

/**
 * The "Run evaluation" affordance, embedded on suite pages. Dispatches the
 * queued job, then polls for the EvalRun row that the Runner creates (the
 * dispatch itself cannot know the run id) and redirects when it finishes.
 */
class TriggerRun extends Component
{
    public string $suiteClass;

    public ?int $samples = null;

    public ?int $concurrency = null;

    public bool $dryRun = false;

    public ?string $watchingSince = null;

    public function start(): void
    {
        $this->validate([
            'samples' => 'nullable|integer|min:1|max:100',
            'concurrency' => 'nullable|integer|min:1|max:32',
        ]);

        if ($this->runningRun() !== null) {
            return;
        }

        $this->watchingSince = now()->toDateTimeString();

        ExecuteEvalRun::dispatch($this->suiteClass, $this->samples, $this->concurrency, $this->dryRun)
            ->onConnection(config('evals-ui.queue.connection'))
            ->onQueue(config('evals-ui.queue.queue'));
    }

    public function poll(): void
    {
        if ($this->watchingSince === null) {
            return;
        }

        $run = $this->watchedRun();

        if ($run !== null && $run->status !== EvalRun::STATUS_RUNNING) {
            $this->watchingSince = null;
            $this->redirectRoute('evals-ui.runs.show', ['run' => $run]);
        }
    }

    public function runningRun(): ?EvalRun
    {
        return EvalRun::query()
            ->where('suite', $this->suiteClass)
            ->where('status', EvalRun::STATUS_RUNNING)
            ->where('started_at', '>', now()->subMinutes((int) config('evals-ui.stale_after_minutes', 60)))
            ->latest('created_at')
            ->first();
    }

    public function watchedRun(): ?EvalRun
    {
        if ($this->watchingSince === null) {
            return null;
        }

        return EvalRun::query()
            ->where('suite', $this->suiteClass)
            ->where('created_at', '>=', $this->watchingSince)
            ->latest('created_at')
            ->latest('id')
            ->first();
    }

    public function render(): View
    {
        $watched = $this->watchedRun();

        return view('evals-ui::livewire.trigger-run', [
            'running' => $this->runningRun(),
            'watched' => $watched,
            'progress' => $watched?->status === EvalRun::STATUS_RUNNING ? [
                'done' => $watched->rowResults()->count(),
                'planned' => $watched->config['planned_samples'] ?? null,
            ] : null,
            'waitedLong' => $this->watchingSince !== null
                && $watched === null
                && now()->parse($this->watchingSince)->addSeconds(30)->isPast(),
        ]);
    }
}
