<?php

namespace App\Http\Middleware;

use App\Modules\Users\Models\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vérifie que l'utilisateur possède au moins une des permissions données
 * via ses rôles. Usage : ->middleware('permission:orders.refund,admin.users')
 * Un employé de boutique est aussi vérifié via ses permissions d'employé
 * (gérées au niveau module, pas ici).
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'error' => ['code' => 'unauthenticated', 'message' => 'Authentification requise.'],
            ], 401);
        }

        $userPermissions = $user->roles()
            ->with('permissions')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->pluck('key')
            ->unique();

        $granted = collect($permissions)->contains(fn ($p) => $userPermissions->contains($p));

        if (! $granted) {
            return response()->json([
                'error' => [
                    'code' => 'forbidden',
                    'message' => 'Permission insuffisante.',
                ],
            ], 403);
        }

        return $next($request);
    }
}
