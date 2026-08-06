<?php

namespace Vizra\EvalsUi\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vizra\EvalsUi\EvalsUi;

class Authorize
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (! EvalsUi::check($request)) {
            throw new HttpException(403, 'Unauthorized. Define a viewEvalsDashboard gate to grant dashboard access.');
        }

        return $next($request);
    }
}
