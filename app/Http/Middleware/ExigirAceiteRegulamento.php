<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigirAceiteRegulamento
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->precisaAceitarRegulamento()
            && ! $request->routeIs('regulamento.show', 'regulamento.aceitar', 'logout')) {
            return redirect()->route('regulamento.show', status: 303);
        }

        return $next($request);
    }
}
