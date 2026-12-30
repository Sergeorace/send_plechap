<?php

namespace App\Http\Middleware;

use App\Modules\Administration\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotence des requêtes mutantes (MOB) : un en-tête `Idempotency-Key`
 * garantit qu'une même opération (checkout, paiement…) n'est exécutée
 * qu'une fois — la réponse est rejouée à l'identique en cas de doublon.
 *
 * Portée : POST/PUT/PATCH authentifiés ou non, réponses JSON uniquement.
 */
class EnsureIdempotent
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! $key || ! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $key = substr($key, 0, 64);
        $userId = $request->user()?->id;
        $routeKey = $request->method().' '.$request->path();

        $existing = IdempotencyKey::where('key', $key)
            ->where('route', $routeKey)
            ->where('user_id', $userId)
            ->first();

        if ($existing?->response_body !== null) {
            return response()->json(
                $existing->response_body,
                $existing->status_code ?? 200
            )->header('Idempotent-Replay', 'true');
        }

        $response = $next($request);

        if ($response instanceof JsonResponse) {
            IdempotencyKey::updateOrCreate(
                ['key' => $key, 'user_id' => $userId, 'route' => $routeKey],
                [
                    'status_code' => $response->getStatusCode(),
                    'response_body' => $response->getData(true),
                ]
            );
        }

        return $response;
    }
}
