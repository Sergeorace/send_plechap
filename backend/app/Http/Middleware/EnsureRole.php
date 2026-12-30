<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * restreint l'accès aux utilisateurs possédant l'un des rôles donnés.
 * Usage : ->middleware('role:admin') ou ->middleware('role:admin,merchant')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasAnyRole($roles)) {
            return response()->json([
                'error' => [
                    'code' => 'forbidden',
                    'message' => 'Vous n\'avez pas accès à cette ressource.',
                ],
            ], 403);
        }

        return $next($request);
    }
}
