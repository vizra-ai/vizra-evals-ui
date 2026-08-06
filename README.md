# Vizra Evals UI

A Livewire dashboard for [vizra/evals](../vizra-evals): score trends per suite, run history, drill-down into every sample's assertions and judge reasoning, baseline comparison, and browser-triggered runs.

```
composer require vizra/evals-ui
```

Visit `/evals`. That's it — the stylesheet is served by the package (no publishing, no build step in your app), and all data comes from the tables `vizra/evals` already writes.

Requires PHP 8.3+, Laravel 12+, Livewire 3.7+ or 4.x, and `vizra/evals`.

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
