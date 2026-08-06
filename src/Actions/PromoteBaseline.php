<?php

namespace Vizra\EvalsUi\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vizra\Evals\Models\EvalRun;

/**
 * Mirrors the core evals:baseline command: only completed runs can become
 * the baseline, and the swap is transactional.
 */
class PromoteBaseline
{
    public static function handle(EvalRun $run): void
    {
        if ($run->status !== EvalRun::STATUS_COMPLETED) {
            throw new InvalidArgumentException('Only completed runs can be promoted to baseline.');
        }

        DB::transaction(function () use ($run) {
            EvalRun::where('suite', $run->suite)->where('is_baseline', true)->update(['is_baseline' => false]);
            $run->update(['is_baseline' => true]);
        });
    }
}
