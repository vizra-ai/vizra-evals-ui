<?php

namespace Vizra\EvalsUi\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;
use Vizra\Evals\Models\EvalRun;
use Vizra\Evals\Run\Runner;

/**
 * Executes an evaluation run from the dashboard. Unique per suite, so two
 * "Run" clicks (or two dashboards) can't start concurrent runs of the
 * same evaluation.
 */
class ExecuteEvalRun implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Never retry an eval run automatically — reruns cost real tokens. */
    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(
        public readonly string $evaluationClass,
        public readonly ?int $samples = null,
        public readonly ?int $concurrency = null,
        public readonly bool $dryRun = false,
    ) {}

    public function uniqueId(): string
    {
        return 'evals-ui:'.$this->evaluationClass;
    }

    public function uniqueFor(): int
    {
        return $this->timeout;
    }

    public function handle(): void
    {
        $evaluation = app($this->evaluationClass);

        // Runner marks the run failed (with summary.failure) and rethrows on
        // error; RunResult marks it completed. Nothing else to do here.
        (new Runner(
            samplesOverride: $this->samples,
            concurrencyOverride: $this->concurrency,
            dryRun: $this->dryRun,
        ))->run($evaluation);
    }

    /**
     * Safety net for hard kills (timeout, OOM) where the Runner's own catch
     * never got the chance to run.
     */
    public function failed(?Throwable $exception): void
    {
        EvalRun::query()
            ->where('suite', $this->evaluationClass)
            ->where('status', EvalRun::STATUS_RUNNING)
            ->latest('created_at')
            ->first()
            ?->update([
                'status' => EvalRun::STATUS_FAILED,
                'summary' => ['failure' => $exception === null ? 'Job failed.' : $exception::class.': '.$exception->getMessage()],
                'finished_at' => now(),
            ]);
    }
}
