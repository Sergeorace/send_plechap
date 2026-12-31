<?php

namespace App\Modules\Administration\Services;

use App\Modules\Users\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Journal d'audit (ADM-07) : trace les actions sensibles — qui a modifié
 * quoi et quand, avec anciennes/nouvelles valeurs et contexte requête.
 */
class AuditService
{
    /**
     * Enregistre une action sensible.
     *
     * @param  array<string,mixed>|null  $old
     * @param  array<string,mixed>|null  $new
     */
    public static function log(string $action, ?Model $auditable = null, ?array $old = null, ?array $new = null): AuditLog
    {
        $request = Request::instance();

        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_id' => $request?->header('X-Request-Id'),
        ]);
    }
}
