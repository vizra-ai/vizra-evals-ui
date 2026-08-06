<?php

namespace Vizra\EvalsUi;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Vizra\EvalsUi\Livewire\CompareRuns;
use Vizra\EvalsUi\Livewire\Dashboard;
use Vizra\EvalsUi\Livewire\RunDetail;
use Vizra\EvalsUi\Livewire\RunsIndex;
use Vizra\EvalsUi\Livewire\SampleDetail;
use Vizra\EvalsUi\Livewire\SearchPalette;
use Vizra\EvalsUi\Livewire\SuiteDetail;
use Vizra\EvalsUi\Livewire\SuitesIndex;
use Vizra\EvalsUi\Livewire\TriggerRun;

class EvalsUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/evals-ui.php', 'evals-ui');
    }

    public function boot(): void
    {
        if (! class_exists(Livewire::class) || ! config('evals-ui.enabled', true)) {
            return;
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'evals-ui');

        Livewire::component('evals-ui.dashboard', Dashboard::class);
        Livewire::component('evals-ui.suite-detail', SuiteDetail::class);
        Livewire::component('evals-ui.run-detail', RunDetail::class);
        Livewire::component('evals-ui.sample-detail', SampleDetail::class);
        Livewire::component('evals-ui.compare-runs', CompareRuns::class);
        Livewire::component('evals-ui.suites-index', SuitesIndex::class);
        Livewire::component('evals-ui.runs-index', RunsIndex::class);
        Livewire::component('evals-ui.search-palette', SearchPalette::class);
        Livewire::component('evals-ui.trigger-run', TriggerRun::class);

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/evals-ui.php' => config_path('evals-ui.php'),
            ], 'evals-ui-config');

            $this->publishes([
                __DIR__.'/../resources/dist/evals-ui.css' => public_path('vendor/evals-ui/evals-ui.css'),
            ], 'evals-ui-assets');
        }
    }
}
