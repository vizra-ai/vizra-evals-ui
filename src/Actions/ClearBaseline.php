<?php

namespace Vizra\EvalsUi\Actions;

use Vizra\Evals\Models\EvalRun;

class ClearBaseline
{
    public static function handle(string $suite): void
    {
        EvalRun::where('suite', $suite)->where('is_baseline', true)->update(['is_baseline' => false]);
    }
}
