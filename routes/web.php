<?php

use Illuminate\Support\Facades\Route;
use Vizra\EvalsUi\Http\Controllers\AssetController;
use Vizra\EvalsUi\Livewire\CompareRuns;
use Vizra\EvalsUi\Livewire\Dashboard;
use Vizra\EvalsUi\Livewire\RunDetail;
use Vizra\EvalsUi\Livewire\RunsIndex;
use Vizra\EvalsUi\Livewire\SuiteDetail;
use Vizra\EvalsUi\Livewire\SuitesIndex;

// The stylesheet is deliberately outside the auth group: it is static CSS,
// and auth'd asset requests would break on login-redirect responses.
Route::get(config('evals-ui.path', 'evals').'/assets/evals-ui.css', [AssetController::class, 'css'])
    ->name('evals-ui.assets.css');

Route::middleware(config('evals-ui.middleware', ['web']))
    ->prefix(config('evals-ui.path', 'evals'))
    ->as('evals-ui.')
    ->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        // Declared before the {suite} and {run} wildcards: a literal segment
        // and a wildcard both match "/suites/…", and whichever registers first
        // wins. The other way round the index is read as a suite named "".
        Route::get('/suites', SuitesIndex::class)->name('suites.index');
        Route::get('/runs', RunsIndex::class)->name('runs.index');

        Route::get('/suites/{suite}', SuiteDetail::class)->name('suites.show');
        Route::get('/runs/{run}', RunDetail::class)->name('runs.show');
        Route::get('/compare/{run}/{baseline?}', CompareRuns::class)->name('compare');
    });
