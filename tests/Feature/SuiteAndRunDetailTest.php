<?php

use Livewire\Livewire;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Livewire\RunDetail;
use Vizra\EvalsUi\Livewire\SampleDetail;
use Vizra\EvalsUi\Livewire\SuiteDetail;
use Vizra\EvalsUi\Support\RunBriefing;
use Vizra\EvalsUi\Support\SuiteSlug;
use Vizra\EvalsUi\Tests\Fixtures\Seed;

describe('suite detail', function () {
    it('renders the runs table with stats and baseline', function () {
        $baseline = Seed::completedRun(attributes: ['is_baseline' => true]);
        Seed::completedRun();

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($baseline->suite)])
            ->assertSee('SupportQuality')
            ->assertSee(substr($baseline->id, -8))
            ->assertSee('baseline')
            // The hero trend renders as a smoothed <path>, and the dashed rule
            // is the baseline drawn onto the chart rather than quoted beside it.
            ->assertSeeHtml('<path d="M')
            ->assertSeeHtml('stroke-dasharray');
    });

    it('omits the baseline rule from the trend when no baseline is set', function () {
        Seed::completedRun();

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode('App\\Evals\\SupportQuality')])
            ->assertSeeHtml('<path d="M')
            ->assertDontSeeHtml('stroke-dasharray');
    });

    it('filters runs by status', function () {
        Seed::completedRun();
        Seed::runningRun();

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode('App\\Evals\\SupportQuality')])
            ->assertSee('running')
            ->set('status', 'completed')
            ->assertDontSee('mark failed');
    });

    it('flags stale running runs and can mark them failed', function () {
        $stale = Seed::runningRun(attributes: ['started_at' => now()->subHours(2)]);

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($stale->suite)])
            ->assertSee('stale')
            ->call('markFailed', $stale->id);

        expect($stale->fresh()->status)->toBe(EvalRun::STATUS_FAILED)
            ->and($stale->fresh()->summary['failure'])->toContain('stale');
    });

    it('404s for unknown suites with no runs', function () {
        Livewire::test(SuiteDetail::class, ['suite' => 'App.Evals.Nope'])->assertStatus(404);
    });
});

describe('run detail', function () {
    it('renders per-row aggregates from the summary json', function () {
        $run = Seed::completedRun();

        Livewire::test(RunDetail::class, ['run' => $run])
            ->assertSee('What is your refund policy?')
            ->assertSee('Do you ship to France?')
            ->assertSee('1/2') // the partially failing row
            ->assertSee('Run configuration');
    });

    it('filters and searches rows in memory', function () {
        $run = Seed::completedRun();

        // Asserted against each row's wire:key rather than its input text: the
        // Copy-for-AI briefing is rendered into the page and deliberately
        // carries every failing row whatever the table filter says, so a
        // page-wide assertDontSee would be testing the briefing, not the filter.
        $keyFor = fn (string $input) => 'row-'.md5(hash('sha256', $input).'|-');

        $refunds = $keyFor('What is your refund policy?');
        $france = $keyFor('Do you ship to France?');

        Livewire::test(RunDetail::class, ['run' => $run])
            ->set('status', 'failing')
            ->assertSeeHtml($france)
            ->assertDontSeeHtml($refunds)
            ->set('status', '')
            ->set('search', 'refund')
            ->assertSeeHtml($refunds)
            ->assertDontSeeHtml($france);
    });

    it('offers the failing rows as a prompt, and only when there are some', function () {
        $failing = Seed::completedRun();

        Livewire::test(RunDetail::class, ['run' => $failing])
            ->assertSee('Copy for AI')
            ->assertSee('Do you ship to France?')
            ->assertSee('Do not rewrite the eval to make it pass');

        $passing = Seed::completedRun('App\\Evals\\AllGood', rows: [
            ['input' => 'q', 'pass_rate' => 1.0, 'score_mean' => 1.0],
        ], samples: 1);

        Livewire::test(RunDetail::class, ['run' => $passing])
            ->assertDontSee('Copy for AI');
    });

    /** A run still in flight has no complete picture to hand an agent. */
    it('does not offer the prompt while a run is still going', function () {
        Livewire::test(RunDetail::class, ['run' => Seed::runningRun()])
            ->assertDontSee('Copy for AI');
    });

    it('writes a multi-turn input as a transcript rather than raw json', function () {
        $conversation = json_encode([
            ['role' => 'user', 'content' => 'Hi, I bought a lamp last week'],
            ['role' => 'assistant', 'content' => 'How can I help with your lamp?'],
            ['role' => 'user', 'content' => 'Can I still return it?'],
        ]);

        $run = Seed::completedRun('App\\Evals\\MultiTurn', rows: [
            ['input' => $conversation, 'pass_rate' => 0.0, 'score_mean' => 0.3],
        ], samples: 1);

        $briefing = (new RunBriefing($run))->render();

        expect($briefing)
            ->toContain('A conversation, oldest turn first')
            ->toContain('user: Hi, I bought a lamp last week')
            ->toContain('assistant: How can I help with your lamp?')
            ->not->toContain('{"role"');
    });

    /** Anything that is not a {role, content} list is shown as it was stored. */
    it('leaves a json input that is not a transcript alone', function () {
        $run = Seed::completedRun('App\\Evals\\JsonInput', rows: [
            ['input' => '{"query":"refunds","locale":"en-GB"}', 'pass_rate' => 0.0, 'score_mean' => 0.3],
        ], samples: 1);

        expect((new RunBriefing($run))->render())
            ->toContain('{"query":"refunds","locale":"en-GB"}')
            ->not->toContain('A conversation');
    });

    it('expands a row into the lazy sample detail', function () {
        $run = Seed::completedRun();
        $key = array_key_first($run->summary['per_row']);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->call('toggleRow', $key)
            ->assertSeeHtml('evals-ui.sample-detail');
    });

    it('shows progress with the planned denominator while running', function () {
        $run = Seed::runningRun();
        $run->rowResults()->create([
            'row_hash' => str_repeat('b', 64), 'row_index' => 0, 'sample_index' => 0,
            'input' => 'q', 'status' => 'passed', 'score' => 1.0, 'created_at' => now(),
        ]);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->assertSee('1')
            ->assertSee('6')          // planned_samples from config
            ->assertSeeHtml('wire:poll');
    });

    it('shows the failure banner for failed runs', function () {
        $run = Seed::runningRun();
        $run->update([
            'status' => EvalRun::STATUS_FAILED,
            'summary' => ['failure' => 'RuntimeException: provider exploded'],
        ]);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->assertSee('Run failed')
            ->assertSee('provider exploded');
    });

    /*
     * The gate's verdict, which until recently existed only as the command's
     * exit code — so this dashboard could show what a run scored but never
     * whether that was good enough.
     */
    it('names the reasons a gate failed', function () {
        $run = Seed::completedRun();
        $run->update([
            'gate' => ['passed' => false, 'failures' => ['score 0.8300 is below the minimum 0.9000']],
        ]);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->assertSee('Gate failed')
            ->assertSee('below the minimum 0.9000');
    });

    it('states a passing gate quietly, and says nothing when there is none', function () {
        $run = Seed::completedRun();
        $run->update(['gate' => ['passed' => true, 'failures' => []]]);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->assertSee('gate passed')
            ->assertDontSee('Gate failed');

        // A run recorded before the verdict was persisted has nothing to say
        // about its gate, which must not read as a failure.
        $run->update(['gate' => null]);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->assertDontSee('Gate failed')
            ->assertDontSee('gate passed');
    });

    it('promotes and clears the baseline', function () {
        $run = Seed::completedRun();

        Livewire::test(RunDetail::class, ['run' => $run])->call('promoteBaseline');
        expect($run->fresh()->is_baseline)->toBeTrue();

        Livewire::test(RunDetail::class, ['run' => $run])->call('clearBaseline');
        expect($run->fresh()->is_baseline)->toBeFalse();
    });
});

describe('sample detail', function () {
    it('renders samples with assertions, expected vs actual, and judge reasoning', function () {
        $run = Seed::completedRun();
        $row = $run->summary['per_row'][array_key_first($run->summary['per_row'])];

        Livewire::test(SampleDetail::class, [
            'runId' => $run->id,
            'rowHash' => $row['row_hash'],
            'comboKey' => $row['combo_key'],
        ])
            ->assertSee('Sample 1')
            ->assertSee('Sample 2')
            ->assertSee('contains')
            ->assertSee('judge:quality')
            ->assertSee('>= 7/10')
            ->assertSee('judge reasoning')
            ->assertSee('Accurately states the documented 30-day policy.');
    });
});
