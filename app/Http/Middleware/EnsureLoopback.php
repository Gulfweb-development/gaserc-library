<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the developer login: the Host header it checks can be forged, the socket address cannot.
 */
class EnsureLoopback
{
    public function handle(Request $request, Closure $next): Response
    {
        $forwarded = $request->headers->has('X-Forwarded-For')
            || $request->headers->has('X-Real-IP')
            || $request->headers->has('Forwarded');

        abort_if($forwarded || ! in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true), 403);

        return $next($request);
    }
}
