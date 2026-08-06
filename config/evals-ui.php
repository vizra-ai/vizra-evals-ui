<?php

use Vizra\EvalsUi\Http\Middleware\Authorize;

return [

    /*
    |--------------------------------------------------------------------------
    | Dashboard Master Switch
    |--------------------------------------------------------------------------
    */

    'enabled' => env('EVALS_UI_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Route Path
    |--------------------------------------------------------------------------
    |
    | The URI prefix the dashboard is served from.
    |
    */

    'path' => env('EVALS_UI_PATH', 'evals'),

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | Access is controlled Horizon-style: the Authorize middleware checks the
    | "viewEvalsDashboard" gate, and allows local-environment access when no
    | gate is defined. Override via Gate::define('viewEvalsDashboard', ...)
    | or EvalsUi::auth(fn ($request) => ...).
    |
    */

    'middleware' => ['web', Authorize::class],

    /*
    |--------------------------------------------------------------------------
    | Run Triggering
    |--------------------------------------------------------------------------
    |
    | Runs triggered from the dashboard are dispatched as queued jobs. A
    | queue worker must be running; set EVALS_UI_QUEUE_CONNECTION=sync to
    | execute runs inline (local/dry-run use only).
    |
    */

    'queue' => [
        'connection' => env('EVALS_UI_QUEUE_CONNECTION'),
        'queue' => env('EVALS_UI_QUEUE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Score Badge Thresholds (0..1)
    |--------------------------------------------------------------------------
    */

    'thresholds' => [
        'good' => 0.9,
        'warn' => 0.7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Miscellaneous
    |--------------------------------------------------------------------------
    */

    'per_page' => 25,

    'poll_interval' => '2s',

    // Runs stuck in "running" longer than this are flagged as stale.
    'stale_after_minutes' => 60,

];
