<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class SuperAdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'admin') {
            Log::warning('Tentative d\'accès admin non autorisée', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'user_id' => $user?->id,
                'route' => $request->route()?->getName()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Accès réservé aux administrateurs',
            ], 403);
        }

        if ($user->statut !== 'actif') {
            return response()->json([
                'success' => false,
                'message' => 'Compte administrateur inactif',
            ], 403);
        }

        // Log des actions admin sensibles
        $actionsSensibles = ['DELETE', 'PUT'];
        if (in_array($request->method(), $actionsSensibles)) {
            Log::info('Action admin sensible', [
                'admin_id' => $user->id,
                'admin_email' => $user->email,
                'method' => $request->method(),
                'url' => $request->url(),
                'ip' => $request->ip()
            ]);
        }

        return $next($request);
    }
}
