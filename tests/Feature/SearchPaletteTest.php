<?php

use Livewire\Livewire;
use Vizra\EvalsUi\Livewire\SearchPalette;
use Vizra\EvalsUi\Tests\Fixtures\Seed;

/*
 * ⌘K. Livewire rather than a JSON endpoint — the dashboard is already Livewire,
 * so this needs no new route and nothing extra to authorise.
 */

it('finds a suite by name', function () {
    Seed::completedRun();

    Livewire::test(SearchPalette::class)
        ->set('q', 'Support')
        ->assertSee('SupportQuality');
});

/** The id people can see is the last eight characters, so that must match. */
it('finds a run by its short id', function () {
    $run = Seed::completedRun();

    Livewire::test(SearchPalette::class)
        ->set('q', substr($run->id, -8))
        ->assertSee(substr($run->id, -8));
});

it('says nothing rather than everything for one character', function () {
    Seed::completedRun();

    Livewire::test(SearchPalette::class)
        ->set('q', 'S')
        ->assertSee('Type at least two characters')
        ->assertDontSee('SupportQuality');
});

/**
 * A term containing % must search for a percent sign rather than acting as a
 * wildcard. Escaping alone is not enough: MySQL treats backslash as LIKE's
 * escape by default and SQLite has none, so the clause is spelled out with `!`.
 */
it('treats wildcards as literal characters', function () {
    Seed::completedRun();

    Livewire::test(SearchPalette::class)
        ->set('q', '%%')
        ->assertSee('Nothing matches')
        ->assertDontSee('SupportQuality');
});

it('leaves calibration runs out, as every other list does', function () {
    Seed::completedRun(suite: 'calibration:App\\Evals\\JudgeAgent');

    Livewire::test(SearchPalette::class)
        ->set('q', 'calibration')
        ->assertDontSee('JudgeAgent');
});

it('is reachable from every screen', function () {
    $html = $this->get(route('evals-ui.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Search suites and runs');
});
