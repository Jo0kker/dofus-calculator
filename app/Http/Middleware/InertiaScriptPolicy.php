<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InertiaScriptPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Vite::isRunningHot()) {
            return $next($request);
        }

        $nonce = Vite::useCspNonce();
        $response = $next($request);

        // Les pages OAuth et la documentation API ont leurs propres scripts.
        $view = $response->original ?? null;
        if ($view instanceof View && $view->name() === 'app') {
            $response->headers->set('Content-Security-Policy', "script-src 'self' 'nonce-$nonce'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
        }

        return $response;
    }
}
