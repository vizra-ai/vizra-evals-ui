<?php

use Livewire\Livewire;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Livewire\Dashboard;
use Vizra\EvalsUi\Tests\Fixtures\FakeEvaluation;
use Vizra\EvalsUi\Tests\Fixtures\Seed;

it('lists suites with their latest stats and a trend', function () {
    Seed::completedRun('App\\Evals\\SupportQuality');
    Seed::completedRun('App\\Evals\\SupportQuality');
    Seed::completedRun('App\\Evals\\OtherSuite', rows: [['input' => 'q', 'pass_rate' => 1.0, 'score_mean' => 1.0]]);

    Livewire::test(Dashboard::class)
        ->assertSee('SupportQuality')
        ->assertSee('OtherSuite')
        ->assertSee('App\\Evals\\SupportQuality')
        ->assertSeeHtml('<path d="M');
});

it('shows registered-but-never-run suites and marks vanished classes unregistered', function () {
    Seed::completedRun('App\\Evals\\DeletedSuite');

    Livewire::test(Dashboard::class)
        ->assertSee('FakeEvaluation')     // discovered from the fixtures path, zero runs
        ->assertSee('DeletedSuite')
        ->assertSee('unregistered');
});

it('links the baseline run', function () {
    $run = Seed::completedRun(FakeEvaluation::class, attributes: ['is_baseline' => true]);

    Livewire::test(Dashboard::class)
        ->assertSeeHtml(route('evals-ui.runs.show', $run));
});

describe('triage', function () {
    it('surfaces a suite that fell below its baseline', function () {
        Seed::completedRun('App\\Evals\\SupportQuality', rows: [
            ['input' => 'q', 'pass_rate' => 1.0, 'score_mean' => 0.95],
        ], attributes: ['is_baseline' => true]);

        Seed::completedRun('App\\Evals\\SupportQuality', rows: [
            ['input' => 'q', 'pass_rate' => 0.5, 'score_mean' => 0.61],
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Needs a look')
            ->assertSee('61.0%');
    });

    it('leaves a healthy suite out of triage', function () {
        Seed::completedRun('App\\Evals\\SupportQuality', rows: [
            ['input' => 'q', 'pass_rate' => 1.0, 'score_mean' => 0.90],
        ], attributes: ['is_baseline' => true]);

        Seed::completedRun('App\\Evals\\SupportQuality', rows: [
            ['input' => 'q', 'pass_rate' => 1.0, 'score_mean' => 0.97],
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('at or above its baseline')
            ->assertDontSee('Needs a look');
    });

    /** Something broke and nobody has necessarily looked. */
    it('surfaces a failed run even with no baseline to compare against', function () {
        Seed::completedRun('App\\Evals\\SupportQuality', attributes: [
            'status' => EvalRun::STATUS_FAILED,
            'score' => null,
        ]);

        Livewire::test(Dashboard::class)->assertSee('Needs a look');
    });

    /** A run still in flight is not a problem, it is a run. */
    it('does not treat a running run as something to look at', function () {
        Seed::runningRun('App\\Evals\\SupportQuality');

        Livewire::test(Dashboard::class)->assertDontSee('Needs a look');
    });

    /** The first run of a new suite has nothing to be worse than. */
    it('does not flag a suite that has no baseline yet', function () {
        Seed::completedRun('App\\Evals\\SupportQuality', rows: [
            ['input' => 'q', 'pass_rate' => 0.2, 'score_mean' => 0.20],
        ]);

        Livewire::test(Dashboard::class)->assertDontSee('Needs a look');
    });

    it('puts the worst suite first', function () {
        Seed::completedRun('App\\Evals\\MildlyWorse', rows: [['input' => 'q', 'score_mean' => 0.90]], attributes: ['is_baseline' => true]);
        Seed::completedRun('App\\Evals\\MildlyWorse', rows: [['input' => 'q', 'score_mean' => 0.85]]);

        Seed::completedRun('App\\Evals\\BadlyBroken', rows: [['input' => 'q', 'score_mean' => 0.95]], attributes: ['is_baseline' => true]);
        Seed::completedRun('App\\Evals\\BadlyBroken', rows: [['input' => 'q', 'score_mean' => 0.20]]);

        $html = Livewire::test(Dashboard::class)->html();

        expect(strpos($html, 'BadlyBroken'))->toBeLessThan(strpos($html, 'MildlyWorse'));
    });

    it('lists recent runs across every suite', function () {
        Seed::completedRun('App\\Evals\\FirstSuite');
        Seed::completedRun('App\\Evals\\SecondSuite');

        Livewire::test(Dashboard::class)
            ->assertSee('Recent runs')
            ->assertSee('FirstSuite')
            ->assertSee('SecondSuite');
    });

    /** A dash there would read as "scored zero" rather than "never finished". */
    it('names the status of an unfinished run instead of showing a dash', function () {
        Seed::runningRun('App\\Evals\\SupportQuality');

        Livewire::test(Dashboard::class)
            ->assertSee('Recent runs')
            ->assertSee('running');
    });
});

it('never loads the summary column in list queries', function () {
    Seed::completedRun('App\\Evals\\SupportQuality');

    $selects = [];

    DB::listen(function ($query) use (&$selects) {
        if (str_starts_with(strtolower($query->sql), 'select')) {
            $selects[] = $query->sql;
        }
    });

    Livewire::test(Dashboard::class);

    $withSummary = array_filter(
        $selects,
        fn (string $sql) => str_contains($sql, 'summary') || preg_match('/select \* from "eval_runs"/', $sql)
    );

    expect($withSummary)->toBeEmpty();
});

/**
 * Calibration measures the judge, not an agent. overview() has always excluded
 * those suites; Recent runs was added later and did not, so a calibration run
 * showed up as a scoreless row named after the judge class.
 */
it('keeps calibration runs out of recent runs', function () {
    Seed::completedRun('App\\Evals\\SupportQuality');
    Seed::completedRun('calibration:Vizra\\Evals\\Judge\\JudgeAgent', attributes: ['score' => null]);

    Livewire::test(Dashboard::class)
        ->assertSee('SupportQuality')
        ->assertDontSee('JudgeAgent');
});
