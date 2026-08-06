<?php

use Illuminate\Support\Facades\Gate;
use Vizra\EvalsUi\EvalsUi;

describe('authorization', function () {
    it('allows access in the local environment by default', function () {
        $this->get('/evals')->assertOk();
    });

    it('denies access outside local by default', function () {
        app()->detectEnvironment(fn () => 'production');

        $this->get('/evals')->assertForbidden();
    });

    it('honours a viewEvalsDashboard gate in production', function () {
        app()->detectEnvironment(fn () => 'production');
        Gate::define('viewEvalsDashboard', fn ($user = null) => true);

        $this->get('/evals')->assertOk();
    });

    it('gives the EvalsUi::auth callback the final say', function () {
        EvalsUi::auth(fn () => false);

        $this->get('/evals')->assertForbidden();
    });
});

describe('assets', function () {
    it('serves the compiled stylesheet without auth, immutably cached', function () {
        app()->detectEnvironment(fn () => 'production');

        $response = $this->get('/evals/assets/evals-ui.css')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/css; charset=utf-8');

        expect($response->headers->get('Cache-Control'))
            ->toContain('immutable')
            ->toContain('max-age=31536000')
            ->toContain('public');
    });

    it('builds a content-hashed css url', function () {
        expect(EvalsUi::cssUrl())->toContain('/evals/assets/evals-ui.css?v=')
            ->and(EvalsUi::version())->not->toBe('dev');
    });
});
