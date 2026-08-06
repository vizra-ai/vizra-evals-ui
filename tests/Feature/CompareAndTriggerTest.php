<?php

use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Jobs\ExecuteEvalRun;
use Vizra\EvalsUi\Livewire\CompareRuns;
use Vizra\EvalsUi\Livewire\TriggerRun;
use Vizra\EvalsUi\Tests\Fixtures\FakeEvaluation;
use Vizra\EvalsUi\Tests\Fixtures\Seed;

describe('compare', function () {
    it('diffs a run against the baseline with regressed and improved tables', function () {
        $baseline = Seed::completedRun(rows: [
            ['input' => 'What is your refund policy?', 'pass_rate' => 1.0, 'score_mean' => 0.95],
            ['input' => 'Do you ship to France?', 'pass_rate' => 1.0, 'score_mean' => 0.6],
        ], attributes: ['is_baseline' => true, 'created_at' => now()->subHour()]);

        $current = Seed::completedRun(rows: [
            ['input' => 'What is your refund policy?', 'pass_rate' => 0.5, 'score_mean' => 0.5],
            ['input' => 'Do you ship to France?', 'pass_rate' => 1.0, 'score_mean' => 0.9],
        ]);

        Livewire::test(CompareRuns::class, ['run' => $current])
            ->assertSee('Regressed (1)')
            ->assertSee('Improved (1)')
            ->assertSee('newly failing')
            ->assertSee(substr($baseline->id, -8));
    });

    it('explains when there is no baseline', function () {
        $run = Seed::completedRun();

        Livewire::test(CompareRuns::class, ['run' => $run])
            ->assertSee('No reference run found')
            ->assertSee('no baseline yet');
    });

    it('supports comparing against the previous completed run', function () {
        Seed::completedRun(attributes: ['created_at' => now()->subHour()]);
        $current = Seed::completedRun();

        Livewire::test(CompareRuns::class, ['run' => $current, 'baseline' => 'latest'])
            ->assertSee('Score delta');
    });

    it('rejects comparing incomplete runs', function () {
        $run = Seed::runningRun();

        Livewire::test(CompareRuns::class, ['run' => $run])->assertStatus(422);
    });
});

describe('trigger run', function () {
    it('dispatches a unique queued job with the chosen options', function () {
        Queue::fake();

        Livewire::test(TriggerRun::class, ['suiteClass' => FakeEvaluation::class])
            ->set('samples', 3)
            ->set('dryRun', true)
            ->call('start');

        Queue::assertPushed(ExecuteEvalRun::class, function (ExecuteEvalRun $job) {
            return $job->evaluationClass === FakeEvaluation::class
                && $job->samples === 3
                && $job->dryRun === true
                && $job->uniqueId() === 'evals-ui:'.FakeEvaluation::class;
        });
    });

    it('refuses to dispatch while a fresh run is in progress', function () {
        Queue::fake();
        Seed::runningRun(FakeEvaluation::class);

        Livewire::test(TriggerRun::class, ['suiteClass' => FakeEvaluation::class])
            ->assertSee('already in progress')
            ->call('start');

        Queue::assertNothingPushed();
    });

    it('executes a real run when handled inline', function () {
        (new ExecuteEvalRun(FakeEvaluation::class, samples: 1, concurrency: 1))->handle();

        $run = EvalRun::where('suite', FakeEvaluation::class)->first();

        expect($run->status)->toBe(EvalRun::STATUS_COMPLETED)
            ->and($run->total_samples)->toBe(2)
            ->and($run->pass_rate)->toEqualWithDelta(1.0, 0.0001);
    });

    it('marks the latest running run failed when the job dies hard', function () {
        $run = Seed::runningRun(FakeEvaluation::class);

        (new ExecuteEvalRun(FakeEvaluation::class))->failed(new RuntimeException('worker OOM'));

        expect($run->fresh()->status)->toBe(EvalRun::STATUS_FAILED)
            ->and($run->fresh()->summary['failure'])->toContain('worker OOM');
    });

    it('redirects to the run once the watched run finishes', function () {
        $component = Livewire::test(TriggerRun::class, ['suiteClass' => FakeEvaluation::class])
            ->set('watchingSince', now()->subSecond()->toDateTimeString());

        $run = Seed::completedRun(FakeEvaluation::class);

        $component->call('poll')->assertRedirect(route('evals-ui.runs.show', $run));
    });
});
