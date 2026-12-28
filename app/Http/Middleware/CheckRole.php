<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $user = $request->user();
        abort_if(!$user || !in_array($user->role, $roles, true), 403, 'Accès refusé');

        return $next($request);
    }
}
