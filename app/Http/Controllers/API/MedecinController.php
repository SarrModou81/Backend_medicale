<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Medecin;
use App\Models\Specialite;
use App\Models\RendezVous;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MedecinController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Medecin::with(['user', 'specialite'])
                ->where('disponible', true);

            // Filtres selon les exigences du PDF
            if ($request->has('specialite_id') && !empty($request->specialite_id)) {
                $query->where('specialite_id', $request->specialite_id);
            }

            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('nom', 'LIKE', "%{$search}%")
                        ->orWhere('prenom', 'LIKE', "%{$search}%");
                });
            }

            if ($request->has('ville') && !empty($request->ville)) {
                $ville = $request->ville;
                $query->where(function($q) use ($ville) {
                    $q->whereHas('user', function ($subQ) use ($ville) {
                        $subQ->where('adresse', 'LIKE', "%{$ville}%");
                    })->orWhere('cabinet_adresse', 'LIKE', "%{$ville}%");
                });
            }

            // Tri par prix si demandé
            if ($request->has('tri_prix') && !empty($request->tri_prix)) {
                $query->orderBy('prix_consultation', $request->tri_prix === 'asc' ? 'asc' : 'desc');
            } else {
                // Tri par défaut : expérience puis join pour nom
                $query->leftJoin('users', 'medecins.user_id', '=', 'users.id')
                    ->orderBy('medecins.experience_annees', 'desc')
                    ->orderBy('users.nom', 'asc')
                    ->select('medecins.*'); // Important : sélectionner seulement les colonnes medecins
            }

            $medecins = $query->paginate(12);

            // Enrichir les données
            $medecins->getCollection()->transform(function ($medecin) {
                // S'assurer que les relations sont chargées
                if (!$medecin->relationLoaded('user')) {
                    $medecin->load('user');
                }
                if (!$medecin->relationLoaded('specialite')) {
                    $medecin->load('specialite');
                }

                return [
                    'id' => $medecin->id,
                    'user' => $medecin->user,
                    'specialite' => $medecin->specialite,
                    'numero_ordre' => $medecin->numero_ordre,
                    'experience_annees' => $medecin->experience_annees ?? 0,
                    'presentation' => $medecin->presentation,
                    'cabinet_nom' => $medecin->cabinet_nom,
                    'cabinet_adresse' => $medecin->cabinet_adresse,
                    'prix_consultation' => $medecin->prix_consultation ?? 0,
                    'duree_consultation' => $medecin->duree_consultation ?? 30,
                    'accepte_paiement_ligne' => $medecin->accepte_paiement_ligne ?? false,
                    'disponible' => $medecin->disponible ?? false,
                    'horaires_travail' => $medecin->horaires_travail ?? [],
                    'prochaine_disponibilite' => $this->getProchainCreneauDisponible($medecin)
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $medecins
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur liste médecins: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des médecins',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $medecin = Medecin::with([
                'user',
                'specialite'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $medecin->id,
                    'user' => $medecin->user,
                    'specialite' => $medecin->specialite,
                    'numero_ordre' => $medecin->numero_ordre,
                    'experience_annees' => $medecin->experience_annees ?? 0,
                    'presentation' => $medecin->presentation,
                    'cabinet_nom' => $medecin->cabinet_nom,
                    'cabinet_adresse' => $medecin->cabinet_adresse,
                    'prix_consultation' => $medecin->prix_consultation ?? 0,
                    'duree_consultation' => $medecin->duree_consultation ?? 30,
                    'accepte_paiement_ligne' => $medecin->accepte_paiement_ligne ?? false,
                    'disponible' => $medecin->disponible ?? false,
                    'horaires_travail' => $medecin->horaires_travail ?? []
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur détail médecin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Médecin non trouvé'
            ], 404);
        }
    }

    public function updateProfil(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isMedecin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $medecin = $user->medecin;

            $validated = $request->validate([
                'presentation' => 'nullable|string|max:1000',
                'cabinet_nom' => 'nullable|string|max:255',
                'cabinet_adresse' => 'nullable|string|max:500',
                'prix_consultation' => 'nullable|numeric|min:0|max:1000000',
                'duree_consultation' => 'nullable|integer|min:15|max:120',
                'accepte_paiement_ligne' => 'boolean',
                'experience_annees' => 'nullable|integer|min:0|max:50',
                'diplomes' => 'nullable|string|max:1000'
            ], [
                'prix_consultation.min' => 'Le prix de consultation doit être positif',
                'duree_consultation.min' => 'La durée minimum est de 15 minutes',
                'duree_consultation.max' => 'La durée maximum est de 120 minutes'
            ]);

            $medecin->update($validated);

            Log::info('Profil médecin mis à jour', [
                'medecin_id' => $medecin->id,
                'user_id' => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Profil mis à jour avec succès',
                'data' => $medecin->fresh(['user', 'specialite'])
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur mise à jour profil médecin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour'
            ], 500);
        }
    }

    public function updateDisponibilite(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isMedecin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $medecin = $user->medecin;

            $validated = $request->validate([
                'disponible' => 'required|boolean'
            ]);

            $medecin->update($validated);

            Log::info('Disponibilité médecin mise à jour', [
                'medecin_id' => $medecin->id,
                'disponible' => $validated['disponible']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Disponibilité mise à jour avec succès',
                'data' => [
                    'disponible' => $medecin->disponible
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur mise à jour disponibilité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour'
            ], 500);
        }
    }

    public function updateDisponibilites(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isMedecin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $medecin = $user->medecin;

            $validated = $request->validate([
                'duree_consultation' => 'required|integer|min:15|max:120',
                'horaires_travail' => 'required|array'
            ]);

            // Nettoyer les horaires - supprimer les jours sans horaires
            $horairesCleanes = [];
            foreach ($validated['horaires_travail'] as $jour => $horaires) {
                if (!empty($horaires['debut']) && !empty($horaires['fin'])) {
                    $horairesCleanes[$jour] = $horaires;
                }
            }

            $medecin->update([
                'duree_consultation' => $validated['duree_consultation'],
                'horaires_travail' => $horairesCleanes
            ]);

            Log::info('Horaires médecin mis à jour', [
                'medecin_id' => $medecin->id,
                'horaires' => $horairesCleanes
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Horaires mis à jour avec succès',
                'data' => [
                    'duree_consultation' => $medecin->duree_consultation,
                    'horaires_travail' => $medecin->horaires_travail
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur mise à jour horaires: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour des horaires'
            ], 500);
        }
    }

    public function statistiques(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isMedecin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $medecin = $user->medecin;

            // Calculer les statistiques
            $stats = [
                'total_rdv' => $medecin->rendezVous()->count(),
                'rdv_confirmes' => $medecin->rendezVous()->where('statut', 'confirme')->count(),
                'rdv_en_attente' => $medecin->rendezVous()->where('statut', 'en_attente')->count(),
                'rdv_termines' => $medecin->rendezVous()->where('statut', 'termine')->count(),
                'rdv_ce_mois' => $medecin->rendezVous()
                    ->whereMonth('date_heure', now()->month)
                    ->whereYear('date_heure', now()->year)
                    ->count(),
                'rdv_semaine' => $medecin->rendezVous()
                    ->whereBetween('date_heure', [
                        now()->startOfWeek(),
                        now()->endOfWeek()
                    ])
                    ->count(),
                'rdv_aujourd_hui' => $medecin->rendezVous()
                    ->whereDate('date_heure', today())
                    ->count(),
                'revenus_mois' => $medecin->rendezVous()
                    ->whereMonth('date_heure', now()->month)
                    ->whereYear('date_heure', now()->year)
                    ->where('statut_paiement', 'paye')
                    ->sum('montant'),
                'revenus_total' => $medecin->rendezVous()
                    ->where('statut_paiement', 'paye')
                    ->sum('montant'),
                'taux_confirmation' => $this->getTauxConfirmation($medecin),
                'temps_moyen_consultation' => $medecin->duree_consultation ?? 30
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur statistiques médecin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des statistiques'
            ], 500);
        }
    }

    /**
     * Mes rendez-vous (pour le médecin)
     */
    public function mesRendezVous(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isMedecin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $query = $user->medecin->rendezVous()
                ->with(['patient.user', 'paiement', 'justificatif']);

            // Filtres
            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('date') && !empty($request->date)) {
                $query->whereDate('date_heure', $request->date);
            }

            // Tri par défaut : prochains RDV d'abord
            $rendezVous = $query->orderBy('date_heure', 'asc')->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $rendezVous
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur RDV médecin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des rendez-vous'
            ], 500);
        }
    }

    /**
     * Méthodes privées d'assistance
     */
    private function getProchainCreneauDisponible(Medecin $medecin)
    {
        try {
            // Vérifier si le médecin a des horaires définis
            if (!$medecin->horaires_travail || empty($medecin->horaires_travail)) {
                return null;
            }

            $date = today();
            $maxJours = 14; // Chercher sur 2 semaines

            for ($i = 0; $i < $maxJours; $i++) {
                $dayName = strtolower($date->locale('en')->dayName);

                // Vérifier si le médecin travaille ce jour
                if (isset($medecin->horaires_travail[$dayName])) {
                    $horaires = $medecin->horaires_travail[$dayName];
                    if (!empty($horaires['debut']) && !empty($horaires['fin'])) {
                        // Simplification : retourner l'heure de début comme prochaine dispo
                        return [
                            'date' => $date->format('d/m/Y'),
                            'heure' => $horaires['debut']
                        ];
                    }
                }
                $date->addDay();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Erreur getProchainCreneauDisponible: ' . $e->getMessage());
            return null;
        }
    }

    private function getTauxConfirmation(Medecin $medecin)
    {
        try {
            $totalRdv = $medecin->rendezVous()->count();
            if ($totalRdv === 0) {
                return 0;
            }

            $rdvConfirmes = $medecin->rendezVous()->whereIn('statut', ['confirme', 'termine'])->count();
            return round(($rdvConfirmes / $totalRdv) * 100, 2);
        } catch (\Exception $e) {
            Log::error('Erreur getTauxConfirmation: ' . $e->getMessage());
            return 0;
        }
    }
}
