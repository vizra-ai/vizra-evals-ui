<p align="center">
  <img src="https://vizra.ai/img/vizra-logo.svg" alt="Vizra" width="180">
</p>

<h1 align="center">Vizra Evals UI</h1>

<p align="center">
  <strong>The self-hosted dashboard for your agent evals.</strong>
</p>

<p align="center">
  <a href="https://docs.vizra.ai/evals/dashboard">Documentation</a> &middot;
  <a href="https://github.com/vizra-ai/vizra-evals">vizra/evals</a> &middot;
  <a href="https://vizra.ai/cloud?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=vizra-evals-ui">Vizra Cloud</a> &middot;
  <a href="https://vizra.ai?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=vizra-evals-ui">vizra.ai</a>
</p>

<!--
  Badges go live once vizra/evals-ui is published to Packagist. Until then the
  version and downloads shields render as a grey "not found", which reads worse
  than no badge at all. Uncomment this block after the first tag is pushed.

<p align="center">
  <a href="https://packagist.org/packages/vizra/evals-ui"><img src="https://img.shields.io/packagist/v/vizra/evals-ui" alt="Latest Version"></a>
  <a href="https://packagist.org/packages/vizra/evals-ui"><img src="https://img.shields.io/packagist/dt/vizra/evals-ui" alt="Total Downloads"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/license-MIT-blue.svg" alt="MIT License"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.4%2B-777BB4.svg" alt="PHP"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-12.0%2B-FF2D20.svg" alt="Laravel"></a>
  <a href="https://livewire.laravel.com"><img src="https://img.shields.io/badge/Livewire-3.7%2B-4E56A6.svg" alt="Livewire"></a>
</p>
-->

A Livewire dashboard for [vizra/evals](https://github.com/vizra-ai/vizra-evals): score trends per suite, run history, drill-down into every sample's assertions and judge reasoning, baseline comparison, and browser-triggered runs.

```
composer require vizra/evals-ui
```

Visit `/evals`. That's it — the stylesheet is served by the package (no publishing, no build step in your app), and all data comes from the tables `vizra/evals` already writes.

Requires PHP 8.4+, Laravel 12+, Livewire 3.7+ or 4.x, and [`vizra/evals`](https://github.com/vizra-ai/vizra-evals).

Prefer not to self-host? [Vizra Cloud](https://vizra.ai/cloud?utm_source=github&utm_medium=readme&utm_campaign=vizra-evals-ui) runs the same dashboard as a hosted service, with shared team history and CI checks — free for one project.

## Access control

Like Horizon, the dashboard is open in the `local` environment and denied everywhere else until you grant access:

```php
// e.g. in AppServiceProvider::boot()
Gate::define('viewEvalsDashboard', fn ($user) => $user->isAdmin());

// or take full control:
\Vizra\EvalsUi\EvalsUi::auth(fn ($request) => ...);
```

## Triggering runs from the browser

The Run button dispatches a queued `ExecuteEvalRun` job (unique per suite — duplicate clicks can't start concurrent runs). **A queue worker must be running:**

```
php artisan queue:work
```

Make sure your queue's `retry_after`/`timeout` exceed your longest eval run (the job's own timeout is 3600s). For local tinkering you can run jobs inline instead:

```
EVALS_UI_QUEUE_CONNECTION=sync
```

…but note the run then executes inside the HTTP request — keep it to dry runs or small suites.

## Configuration

```
php artisan vendor:publish --tag=evals-ui-config
```

Key options: `path` (default `evals`), `middleware`, `queue.connection`/`queue.queue`, score-badge `thresholds`, `per_page`, `poll_interval`, and `stale_after_minutes` (runs stuck in "running" longer than this are flagged stale and can be marked failed from the UI).

If you prefer webserver-served CSS over the package asset route:

```
php artisan vendor:publish --tag=evals-ui-assets
```

## Development

The dashboard ships precompiled Tailwind v4 CSS (`resources/dist/evals-ui.css`, committed). After editing views or the design tokens in `resources/css/evals-ui.css`:

```
npm install && npm run build
```

## License

MIT. See [LICENSE.md](LICENSE.md).

---

<p align="center">
  <strong>Watch agent quality trend instead of guessing.</strong><br>
  <a href="https://docs.vizra.ai/evals/dashboard">Dashboard docs →</a> &middot;
  <a href="https://docs.vizra.ai/evals/quickstart">Start with vizra/evals →</a> &middot;
  <a href="https://vizra.ai/cloud?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=vizra-evals-ui">Try Vizra Cloud →</a>
</p>
