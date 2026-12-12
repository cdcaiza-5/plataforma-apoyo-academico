<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if((bool) $request->user()?->estaBloqueado(), 403, 'Tu cuenta está bloqueada por moderación.');

        return $next($request);
    }
}
