<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\ChatIAService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatIAController extends Controller
{
    protected $chatIAService;

    public function __construct(ChatIAService $chatIAService)
    {
        $this->chatIAService = $chatIAService;
    }

    /**
     * Discuter avec l'IA
     */
    public function discuter(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000'
        ]);

        try {
            $user = $request->user();
            $message = $request->input('message');

            // Construire le contexte utilisateur
            $userContext = $this->buildUserContext($user);

            Log::info('ChatIA - Nouvelle conversation', [
                'user_id' => $user->id,
                'user_role' => $user->role,
                'message_length' => strlen($message)
            ]);

            // Générer la réponse avec OpenAI
            $result = $this->chatIAService->genererReponse(
                $message,
                $user->role,
                $userContext
            );

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'reponse' => $result['reponse'],
                    'fallback' => $result['fallback'] ?? false,
                    'timestamp' => now()->toISOString()
                ]);
            } else {
                throw new \Exception('Erreur génération réponse IA');
            }

        } catch (\Exception $e) {
            Log::error('ChatIA - Erreur controller', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id ?? null
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Désolé, je rencontre un problème technique. Réessayez dans quelques instants.',
                'error' => 'Service temporairement indisponible'
            ], 500);
        }
    }

    /**
     * Tester la configuration OpenAI
     */
    public function testerConfiguration()
    {
        try {
            $result = $this->chatIAService->testerConfiguration();

            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'details' => [
                    'api_configured' => !empty(config('services.openai.api_key')),
                    'timestamp' => now()->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur test configuration : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir l'historique des conversations (optionnel)
     */
    public function historique(Request $request)
    {
        // Pour l'instant, on retourne un historique vide
        // Vous pouvez implémenter un système de sauvegarde des conversations
        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Historique des conversations (à implémenter si souhaité)'
        ]);
    }

    /**
     * Construire le contexte utilisateur pour l'IA
     */
    private function buildUserContext($user)
    {
        $context = [
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'role' => $user->role
        ];

        // Contexte spécifique pour les patients
        if ($user->role === 'patient' && $user->patient) {
            // Compter les rendez-vous récents
            $rdvRecents = $user->patient->rendezVous()
                ->where('created_at', '>=', now()->subMonths(3))
                ->with('medecin.specialite')
                ->get();

            if ($rdvRecents->count() > 0) {
                $context['derniers_rdv'] = $rdvRecents->count();

                // Spécialités consultées
                $specialites = $rdvRecents->pluck('medecin.specialite.nom')
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();

                if (!empty($specialites)) {
                    $context['specialites_consultees'] = $specialites;
                }

                // Statut du dernier RDV
                $dernierRdv = $rdvRecents->sortByDesc('date_heure')->first();
                if ($dernierRdv) {
                    $context['dernier_rdv_statut'] = $dernierRdv->statut;
                    $context['dernier_rdv_date'] = $dernierRdv->date_heure->format('Y-m-d');
                }
            }

            // Informations profil patient
            if ($user->patient->date_naissance) {
                $age = now()->diffInYears($user->patient->date_naissance);
                $context['age'] = $age;
            }

            if ($user->patient->specialite_preference) {
                $context['specialite_preference'] = $user->patient->specialite_preference;
            }
        }

        // Contexte spécifique pour les médecins
        if ($user->role === 'medecin' && $user->medecin) {
            $context['specialite'] = $user->medecin->specialite->nom ?? null;
            $context['experience'] = $user->medecin->experience_annees ?? 0;

            // Nombre de patients récents
            $patientsRecents = $user->medecin->rendezVous()
                ->where('created_at', '>=', now()->subMonths(1))
                ->distinct('patient_id')
                ->count();

            $context['patients_mois'] = $patientsRecents;
        }

        return $context;
    }
}
