<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\RendezVous;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PatientController extends Controller
{
    public function updateProfil(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $patient = $user->patient;

            $validated = $request->validate([
                'date_naissance' => 'nullable|date|before:today',
                'sexe' => 'nullable|in:M,F',
                'profession' => 'nullable|string|max:255',
                'allergies' => 'nullable|string|max:1000',
                'antecedents_medicaux' => 'nullable|string|max:1000',
                'mutuelle' => 'nullable|string|max:255',
                'numero_securite_sociale' => 'nullable|string|max:15'
            ], [
                'date_naissance.before' => 'La date de naissance doit être antérieure à aujourd\'hui',
                'sexe.in' => 'Le sexe doit être M ou F',
                'numero_securite_sociale.max' => 'Le numéro de sécurité sociale ne doit pas dépasser 15 caractères'
            ]);

            $patient->update($validated);

            Log::info('Profil patient mis à jour', [
                'patient_id' => $patient->id,
                'user_id' => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Profil mis à jour avec succès',
                'data' => $patient->fresh(['user'])
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur mise à jour profil patient: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du profil'
            ], 500);
        }
    }

    public function mesRendezVous(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $query = $user->patient->rendezVous()
                ->with([
                    'medecin.user',
                    'medecin.specialite',
                    'paiement',
                    'justificatif',
                    'patient.user' // AJOUT : Charger explicitement le patient et son user
                ]);

            // Filtres selon les exigences du PDF
            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('date_debut') && !empty($request->date_debut)) {
                $query->whereDate('date_heure', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && !empty($request->date_fin)) {
                $query->whereDate('date_heure', '<=', $request->date_fin);
            }

            // Tri par défaut : plus récents d'abord
            $rendezVous = $query->orderBy('date_heure', 'desc')->paginate(10);

            return response()->json([
                'success' => true,
                'data' => $rendezVous
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur récupération RDV patient: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des rendez-vous'
            ], 500);
        }
    }
    public function statistiques(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $patient = $user->patient;

            // Statistiques conformes aux exigences du PDF
            $stats = [
                'total_rdv' => $patient->rendezVous()->count(),
                'rdv_confirmes' => $patient->rendezVous()->where('statut', 'confirme')->count(),
                'rdv_annules' => $patient->rendezVous()->where('statut', 'annule')->count(),
                'rdv_termines' => $patient->rendezVous()->where('statut', 'termine')->count(),
                'rdv_ce_mois' => $patient->rendezVous()
                    ->whereMonth('date_heure', now()->month)
                    ->whereYear('date_heure', now()->year)
                    ->count(),
                'montant_total_depense' => $patient->paiements()
                    ->where('statut', 'reussi')
                    ->sum('montant'),
                'paiements_en_ligne' => $patient->paiements()
                    ->where('methode', 'stripe')
                    ->where('statut', 'reussi')
                    ->count(),
                'paiements_au_cabinet' => $patient->rendezVous()
                    ->where('type_paiement', 'au_cabinet')
                    ->where('statut_paiement', 'paye')
                    ->count(),
                'specialites_consultees' => $patient->rendezVous()
                    ->join('medecins', 'rendez_vous.medecin_id', '=', 'medecins.id')
                    ->join('specialites', 'medecins.specialite_id', '=', 'specialites.id')
                    ->distinct('specialites.id')
                    ->count('specialites.id')
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur statistiques patient: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des statistiques'
            ], 500);
        }
    }

    /**
     * Nouvelle méthode : Historique des rendez-vous avec détails
     */
    public function historiqueDetaille(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $rendezVous = $user->patient->rendezVous()
                ->with([
                    'medecin.user',
                    'medecin.specialite',
                    'paiement',
                    'justificatif'
                ])
                ->orderBy('date_heure', 'desc')
                ->get()
                ->map(function ($rdv) {
                    return [
                        'id' => $rdv->id,
                        'reference' => $rdv->reference,
                        'date_heure' => $rdv->date_heure->format('d/m/Y H:i'),
                        'statut' => $rdv->statut,
                        'medecin' => [
                            'nom' => $rdv->medecin->user->nom_complet,
                            'specialite' => $rdv->medecin->specialite->nom
                        ],
                        'montant' => $rdv->montant,
                        'type_paiement' => $rdv->type_paiement,
                        'statut_paiement' => $rdv->statut_paiement,
                        'peut_annuler' => $rdv->date_heure > now()->addHours(24), // 24h à l'avance
                        'a_justificatif' => $rdv->justificatif ? true : false,
                        'justificatif_url' => $rdv->justificatif ?
                            route('justificatif.telecharger', $rdv->justificatif->id) : null
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $rendezVous
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur historique détaillé patient: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération de l\'historique'
            ], 500);
        }
    }

    /**
     * Nouvelle méthode : Notifications patient
     */
    public function notifications(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $patient = $user->patient;
            $notifications = [];

            // RDV confirmés dans les prochaines 24h
            $rdvProchains = $patient->rendezVous()
                ->where('statut', 'confirme')
                ->whereBetween('date_heure', [now(), now()->addHours(24)])
                ->with(['medecin.user'])
                ->get();

            foreach ($rdvProchains as $rdv) {
                $notifications[] = [
                    'type' => 'rdv_proche',
                    'message' => "Rendez-vous avec Dr. {$rdv->medecin->user->nom_complet} demain à {$rdv->date_heure->format('H:i')}",
                    'date' => $rdv->date_heure->format('d/m/Y H:i')
                ];
            }

            // Paiements en attente
            $paiementsEnAttente = $patient->paiements()
                ->where('statut', 'en_attente')
                ->count();

            if ($paiementsEnAttente > 0) {
                $notifications[] = [
                    'type' => 'paiement_attente',
                    'message' => "Vous avez {$paiementsEnAttente} paiement(s) en attente",
                    'count' => $paiementsEnAttente
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $notifications
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur notifications patient: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des notifications'
            ], 500);
        }
    }
}
