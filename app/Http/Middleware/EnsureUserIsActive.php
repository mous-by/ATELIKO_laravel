<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Coupe immédiatement l'accès d'un compte désactivé, même s'il est déjà connecté. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || $user->actif) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json(['message' => 'Compte désactivé'], 401);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['telephone' => 'Compte désactivé. Contactez votre administrateur.']);
    }
}
