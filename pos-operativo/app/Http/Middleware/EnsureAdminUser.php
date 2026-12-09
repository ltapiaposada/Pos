<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasAnyRole(['admin', 'supervisor', 'cashier', 'barbero'])) {
            return $next($request);
        }

        abort(403, 'Esta cuenta no tiene acceso operativo al POS.');
    }
}
