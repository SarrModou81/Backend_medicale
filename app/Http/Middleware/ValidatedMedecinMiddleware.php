<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidatedMedecinMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'medecin') {
            return response()->json([
                'success' => false,
                'message' => 'Accès réservé aux médecins',
            ], 403);
        }

        if (!$user->medecin) {
            return response()->json([
                'success' => false,
                'message' => 'Profil médecin non trouvé',
            ], 404);
        }

        // Vérifier que le médecin a configuré son profil minimum
        $medecin = $user->medecin;
        $profilComplet = !empty($medecin->specialite_id) &&
            !empty($medecin->numero_ordre) &&
            !empty($medecin->prix_consultation) &&
            $medecin->prix_consultation > 0;

        if (!$profilComplet) {
            return response()->json([
                'success' => false,
                'message' => 'Veuillez compléter votre profil médecin',
                'actions_requises' => [
                    'specialite' => empty($medecin->specialite_id),
                    'numero_ordre' => empty($medecin->numero_ordre),
                    'prix_consultation' => empty($medecin->prix_consultation) || $medecin->prix_consultation <= 0
                ]
            ], 422);
        }

        return $next($request);
    }
}
