<?php

use Livewire\Livewire;
use Vizra\EvalsUi\Livewire\RunsIndex;
use Vizra\EvalsUi\Livewire\SuitesIndex;
use Vizra\EvalsUi\Tests\Fixtures\Seed;

/*
 * The two list screens behind the Suites and Runs tabs.
 *
 * The dashboard is triage — the last eight runs, worst suites first. Neither
 * question it answers is "show me all of them", which is why a run from last
 * week whose suite you could not remember used to be unreachable.
 */

describe('suites index', function () {
    it('lists every suite with its latest score', function () {
        Seed::completedRun(attributes: ['is_baseline' => true, 'score' => 0.91]);

        Livewire::test(SuitesIndex::class)
            ->assertSee('SupportQuality')
            ->assertSee('91.0%');
    });

    it('sorts by name', function () {
        Seed::completedRun(suite: 'App\\Evals\\Zebra');
        Seed::completedRun(suite: 'App\\Evals\\Aardvark');

        $html = Livewire::test(SuitesIndex::class)->set('sort', 'name')->html();

        expect(strpos($html, 'Aardvark'))->toBeLessThan(strpos($html, 'Zebra'));
    });

    /**
     * "Worst" means furthest below its own baseline, not lowest absolute score.
     * A suite that scores 60% and always has is working as intended; one that
     * scored 95% yesterday and 80% today is the one to open.
     */
    it('puts the biggest regression first, not the lowest score', function () {
        // Steady and low: no baseline gap.
        $steady = Seed::completedRun(suite: 'App\\Evals\\SteadyButLow', attributes: ['is_baseline' => true, 'score' => 0.60]);
        Seed::completedRun(suite: 'App\\Evals\\SteadyButLow', attributes: ['score' => 0.60]);

        // Higher absolute score, but well below where it was.
        Seed::completedRun(suite: 'App\\Evals\\Regressed', attributes: ['is_baseline' => true, 'score' => 0.95]);
        Seed::completedRun(suite: 'App\\Evals\\Regressed', attributes: ['score' => 0.80]);

        $html = Livewire::test(SuitesIndex::class)->html();

        expect(strpos($html, 'Regressed'))->toBeLessThan(strpos($html, 'SteadyButLow'));
    });
});

describe('runs index', function () {
    it('lists runs newest first across every suite', function () {
        $older = Seed::completedRun(attributes: ['created_at' => now()->subDays(2)]);
        $newer = Seed::completedRun(attributes: ['created_at' => now()]);

        $html = Livewire::test(RunsIndex::class)
            ->assertSee(substr($older->id, -8))
            ->assertSee(substr($newer->id, -8))
            ->html();

        expect(strpos($html, substr($newer->id, -8)))->toBeLessThan(strpos($html, substr($older->id, -8)));
    });

    it('filters by status', function () {
        Seed::completedRun();
        $running = Seed::runningRun();

        Livewire::test(RunsIndex::class)
            ->set('status', 'running')
            ->assertSee(substr($running->id, -8));
    });

    /**
     * Calibration runs measure the judge rather than an agent and carry no
     * score. Left in they read as a broken suite named after the judge class —
     * the same reason SuiteStats excludes them.
     */
    it('leaves calibration runs out', function () {
        Seed::completedRun(suite: 'calibration:App\\Evals\\JudgeAgent');
        $real = Seed::completedRun();

        Livewire::test(RunsIndex::class)
            ->assertSee(substr($real->id, -8))
            ->assertDontSee('calibration:');
    });
});

/**
 * A tab that leads nowhere is worse than no tab, so the routes behind them have
 * to resolve — including past the `{suite}` and `{run}` wildcards, which match
 * the same shape and would swallow an index registered after them.
 */
it('serves both index routes rather than reading them as wildcards', function () {
    $this->get(route('evals-ui.suites.index'))->assertOk()->assertSee('Suites');
    $this->get(route('evals-ui.runs.index'))->assertOk()->assertSee('Runs');
});

it('offers every section in the nav', function () {
    $html = $this->get(route('evals-ui.dashboard'))->assertOk()->getContent();

    foreach ([route('evals-ui.suites.index'), route('evals-ui.runs.index')] as $url) {
        expect($html)->toContain($url);
    }
});
