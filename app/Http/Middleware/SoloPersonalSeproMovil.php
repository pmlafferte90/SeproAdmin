<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SoloPersonalSeproMovil
{
    public const ROLES = ['Admin', 'Revisor'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !$user->hasAnyRole(self::ROLES)) {
            return response()->json([
                'message' => 'Solo técnicos y revisores de Sepro pueden usar la app.'
            ], 403);
        }

        return $next($request);
    }
}
