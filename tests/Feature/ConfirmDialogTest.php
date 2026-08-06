<?php

use Livewire\Livewire;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Livewire\RunDetail;
use Vizra\EvalsUi\Livewire\SuiteDetail;
use Vizra\EvalsUi\Support\SuiteSlug;
use Vizra\EvalsUi\Tests\Fixtures\Seed;

/*
 * The destructive actions ask before they act, and the asking carries the
 * numbers. These used to be `wire:confirm` — one line of unstyled browser text,
 * which can ask "are you sure?" and can never say what changes.
 */

describe('confirming a baseline change', function () {
    it('names the run being promoted and the one it replaces', function () {
        $old = Seed::completedRun(attributes: ['is_baseline' => true, 'score' => 0.90]);
        $new = Seed::completedRun(attributes: ['score' => 0.95]);

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($new->suite)])
            ->call('confirm', 'promoteBaseline', $new->id)
            ->assertSee('Set this run as the baseline?')
            ->assertSee(substr($new->id, -8))
            // The stake a browser confirm cannot carry: what is being displaced.
            ->assertSee(substr($old->id, -8))
            ->assertSee('+5.0');
    });

    it('does not act until the dialog is confirmed', function () {
        $run = Seed::completedRun();

        $component = Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($run->suite)])
            ->call('confirm', 'promoteBaseline', $run->id);

        expect($run->fresh()->is_baseline)->toBeFalse();

        $component->call('runPending');

        expect($run->fresh()->is_baseline)->toBeTrue();
    });

    it('says what happened afterwards', function () {
        $run = Seed::completedRun();

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($run->suite)])
            ->call('confirm', 'promoteBaseline', $run->id)
            ->call('runPending')
            ->assertSee(substr($run->id, -8))
            ->assertSee('is now the baseline');
    });

    it('cancels without acting', function () {
        $run = Seed::completedRun();

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($run->suite)])
            ->call('confirm', 'promoteBaseline', $run->id)
            ->call('cancelPending')
            ->assertDontSee('Set this run as the baseline?');

        expect($run->fresh()->is_baseline)->toBeFalse();
    });

    it('warns that clearing stops every delta being computed', function () {
        $baseline = Seed::completedRun(attributes: ['is_baseline' => true]);

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($baseline->suite)])
            ->call('confirm', 'clearBaseline')
            ->assertSee('Clear the baseline?')
            ->assertSee(substr($baseline->id, -8))
            ->assertSee('stops being computed');
    });

    /**
     * Standing on the baseline run and clearing it, the dialog claimed "No
     * baseline is currently set" — because the run page's `baseline` accessor
     * returns null when *this* run is the baseline, which is right for showing a
     * delta and wrong for naming what is about to be unset.
     */
    it('names the baseline even when you are standing on it', function () {
        $run = Seed::completedRun(attributes: ['is_baseline' => true]);

        Livewire::test(RunDetail::class, ['run' => $run])
            ->call('confirm', 'clearBaseline')
            ->assertSee(substr($run->id, -8))
            ->assertDontSee('No baseline is currently set');
    });

    it('offers the same dialog from the run page', function () {
        $run = Seed::completedRun();

        Livewire::test(RunDetail::class, ['run' => $run])
            ->call('confirm', 'promoteBaseline')
            ->assertSee('Set this run as the baseline?')
            ->call('runPending');

        expect($run->fresh()->is_baseline)->toBeTrue();
    });
});

describe('marking a stale run failed', function () {
    /**
     * The stake the old one-line confirm hid completely: nothing here can stop
     * the job, so a worker that is merely slow will carry on and record over it.
     */
    it('says the job is not stopped', function () {
        $stale = Seed::runningRun(attributes: ['started_at' => now()->subHours(3)]);

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($stale->suite)])
            ->call('confirm', 'markFailed', $stale->id)
            ->assertSee('does not stop the job')
            ->assertSee('recorded over this');
    });

    it('marks it failed and says so', function () {
        $stale = Seed::runningRun(attributes: ['started_at' => now()->subHours(3)]);

        Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($stale->suite)])
            ->call('confirm', 'markFailed', $stale->id)
            ->call('runPending')
            ->assertSee('is marked failed');

        expect($stale->fresh()->status)->toBe(EvalRun::STATUS_FAILED);
    });

    /**
     * A run can stop being stale between opening the dialog and confirming it,
     * because a worker finished it. That used to `?->update()` into nothing and
     * re-render identically — silence, right after a dialog promised something.
     */
    it('reports rather than silently doing nothing when the run finished first', function () {
        $stale = Seed::runningRun(attributes: ['started_at' => now()->subHours(3)]);

        $component = Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($stale->suite)])
            ->call('confirm', 'markFailed', $stale->id);

        // The worker gets there first.
        $stale->update(['status' => EvalRun::STATUS_COMPLETED, 'finished_at' => now()]);

        $component->call('runPending')
            ->assertSee('no longer a stale running run');

        expect($stale->fresh()->status)->toBe(EvalRun::STATUS_COMPLETED);
    });
});

/**
 * `$pending` is a public property, so it round-trips through the browser and can
 * be edited there. Without the allowlist the dialog would be a way to call any
 * public method on the component.
 */
it('refuses to run an action that was not offered', function () {
    $run = Seed::completedRun();

    Livewire::test(SuiteDetail::class, ['suite' => SuiteSlug::encode($run->suite)])
        ->set('pending', [
            'action' => 'mount',
            'arg' => 'App.Evals.Anything',
            'title' => 'x',
            'lines' => [],
            'confirm' => 'x',
        ])
        ->call('runPending')
        ->assertStatus(403);
});

it('has no browser confirm dialogs left anywhere', function () {
    $views = glob(__DIR__.'/../../resources/views/livewire/*.blade.php');

    foreach ($views as $view) {
        expect(file_get_contents($view))->not->toContain('wire:confirm');
    }
});
