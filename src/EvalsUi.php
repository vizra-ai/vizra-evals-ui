<?php

namespace Vizra\EvalsUi;

use Closure;
use Illuminate\Http\Request;

class EvalsUi
{
    /**
     * The custom authorization callback, set via EvalsUi::auth().
     */
    public static ?Closure $authUsing = null;

    private static ?string $version = null;

    /**
     * Register an authorization callback: fn (Request $request): bool.
     * Takes precedence over the viewEvalsDashboard gate.
     */
    public static function auth(Closure $callback): void
    {
        static::$authUsing = $callback;
    }

    public static function check(Request $request): bool
    {
        if (static::$authUsing !== null) {
            return (bool) call_user_func(static::$authUsing, $request);
        }

        if (app()->make('Illuminate\Contracts\Auth\Access\Gate')->has('viewEvalsDashboard')) {
            return app()->make('Illuminate\Contracts\Auth\Access\Gate')->check('viewEvalsDashboard');
        }

        return app()->environment('local');
    }

    /**
     * URL of the dashboard stylesheet: the published copy if the host app
     * has one, otherwise the package asset route (content-hash busted).
     */
    public static function cssUrl(): string
    {
        if (is_file(public_path('vendor/evals-ui/evals-ui.css'))) {
            return asset('vendor/evals-ui/evals-ui.css').'?v='.static::version();
        }

        return route('evals-ui.assets.css', ['v' => static::version()]);
    }

    public static function version(): string
    {
        if (static::$version === null) {
            $path = static::distPath();

            static::$version = is_file($path) ? substr(md5_file($path), 0, 12) : 'dev';
        }

        return static::$version;
    }

    public static function distPath(): string
    {
        return __DIR__.'/../resources/dist/evals-ui.css';
    }
}
