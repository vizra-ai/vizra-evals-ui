<?php

namespace Vizra\EvalsUi\Tests;

use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Vizra\Evals\EvalsServiceProvider;
use Vizra\EvalsUi\EvalsUi;
use Vizra\EvalsUi\EvalsUiServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        EvalsUi::$authUsing = null;
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            EvalsServiceProvider::class,
            EvalsUiServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $app['config']->set('evals.paths', [__DIR__.'/Fixtures']);

        // The Horizon-style gate defaults open only in "local".
        $app['env'] = 'local';
        $app['config']->set('app.env', 'local');
    }
}
