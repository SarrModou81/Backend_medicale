<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\RendezVousRequest;
use App\Models\Justificatif;
use App\Models\Paiement;
use App\Models\RendezVous;
use App\Models\Medecin;
use App\Models\Patient;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RendezVousController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = RendezVous::with([
            'patient.user',
            'medecin.user',
            'medecin.specialite',
            'paiement',
            'justificatif'
        ]);

        if ($user->isPatient()) {
            $patient = $user->patient;
            $query->where('patient_id', $patient->id);
        } elseif ($user->isMedecin()) {
            $medecin = $user->medecin;
            $query->where('medecin_id', $medecin->id);
        }

        $rendezVous = $query->orderBy('date_heure', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $rendezVous
        ]);
    }

    public function show($id, Request $request)
    {
        $user = $request->user();
        $rendezVous = RendezVous::with(['patient.user', 'medecin.user', 'medecin.specialite', 'paiement'])
            ->findOrFail($id);

        // Vérifier les permissions
        if ($user->isPatient() && $rendezVous->patient_id !== $user->patient->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        if ($user->isMedecin() && $rendezVous->medecin_id !== $user->medecin->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $rendezVous
        ]);
    }

    public function confirmer($id, Request $request)
    {
        $user = $request->user();
        if (!$user->isMedecin()) {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les médecins peuvent confirmer les rendez-vous'
            ], 403);
        }

        $rendezVous = RendezVous::where('medecin_id', $user->medecin->id)
            ->findOrFail($id);

        $rendezVous->confirmer();

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous confirmé',
            'data' => $rendezVous->fresh()
        ]);
    }

    public function annuler($id, Request $request)
    {
        $user = $request->user();
        $rendezVous = RendezVous::findOrFail($id);

        // Vérifier les permissions
        if ($user->isPatient() && $rendezVous->patient_id !== $user->patient->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        if ($user->isMedecin() && $rendezVous->medecin_id !== $user->medecin->id) {
            return response()->json(['success' => false, 'message' => 'Non autorisé'], 403);
        }

        $rendezVous->annuler();

        return response()->json([
            'success' => true,
            'message' => 'Rendez-vous annulé',
            'data' => $rendezVous->fresh()
        ]);
    }

// À REMPLACER la méthode creneauxDisponibles dans app/Http/Controllers/API/RendezVousController.php

    public function creneauxDisponibles($medecinId, Request $request)
    {
        try {
            $date = $request->get('date', now()->format('Y-m-d'));

            \Log::info("Recherche créneaux pour médecin {$medecinId} à la date {$date}");

            $medecin = Medecin::with(['user', 'specialite'])->findOrFail($medecinId);

            // Validation de la date
            $dateCarbon = Carbon::parse($date);
            if ($dateCarbon->isPast() && !$dateCarbon->isToday()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de prendre rendez-vous dans le passé'
                ], 400);
            }

            // Vérifier que la date n'est pas trop loin dans le futur (par exemple 60 jours)
            if ($dateCarbon->gt(now()->addDays(60))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de prendre rendez-vous si loin dans le futur'
                ], 400);
            }

            // Vérifier que le médecin est disponible
            if (!$medecin->disponible) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce médecin n\'est actuellement pas disponible'
                ], 400);
            }

            // Utiliser la méthode du modèle pour obtenir les créneaux
            $creneaux = $medecin->getCreneauxDisponibles($date);

            \Log::info("Créneaux trouvés: " . count($creneaux));

            // Debug : afficher les horaires de travail
            \Log::info("Horaires de travail du médecin: " . json_encode($medecin->horaires_travail));

            return response()->json([
                'success' => true,
                'data' => $creneaux,
                'debug' => [
                    'date' => $date,
                    'jour_semaine' => $dateCarbon->locale('fr')->dayName,
                    'horaires_travail' => $medecin->horaires_travail,
                    'duree_consultation' => $medecin->duree_consultation,
                    'nombre_creneaux' => count($creneaux)
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur créneaux disponibles: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des créneaux',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }

    public function store(RendezVousRequest $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les patients peuvent prendre rendez-vous'
                ], 403);
            }

            $patient = $user->patient;
            $medecin = Medecin::findOrFail($request->medecin_id);

            // Vérifier la disponibilité
            $dateHeure = Carbon::parse($request->date_heure);
            $conflit = RendezVous::where('medecin_id', $medecin->id)
                ->where('date_heure', $dateHeure)
                ->where('statut', '!=', 'annule')
                ->exists();

            if ($conflit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce créneau n\'est pas disponible'
                ], 400);
            }

            DB::beginTransaction();

            // Créer le rendez-vous
            $rendezVous = RendezVous::create([
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_heure' => $dateHeure,
                'duree' => $medecin->duree_consultation,
                'motif' => $request->motif,
                'type_paiement' => $request->type_paiement,
                'montant' => $medecin->prix_consultation
            ]);

            // Si paiement au cabinet, créer le paiement en attente
            if ($request->type_paiement === 'au_cabinet') {
                $this->creerPaiementAuCabinet($rendezVous, $patient);
            }

            DB::commit();

            Log::info('Rendez-vous créé avec succès', [
                'rdv_id' => $rendezVous->id,
                'type_paiement' => $request->type_paiement,
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous créé avec succès',
                'data' => $rendezVous->load(['medecin.user', 'medecin.specialite'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création rendez-vous: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du rendez-vous',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function terminer(Request $request, $id)
    {
        $user = $request->user();

        try {
            $rendezVous = RendezVous::with(['paiement', 'patient.user', 'medecin.user'])->findOrFail($id);

            // Vérifier les autorisations
            if ($user->isMedecin()) {
                if ($rendezVous->medecin_id !== $user->medecin->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Non autorisé à modifier ce rendez-vous'
                    ], 403);
                }
            } elseif ($user->isPatient()) {
                if ($rendezVous->patient_id !== $user->patient->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Non autorisé à modifier ce rendez-vous'
                    ], 403);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            // Vérifier que le RDV peut être terminé
            if (!in_array($rendezVous->statut, ['confirme'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les rendez-vous confirmés peuvent être marqués comme terminés'
                ], 422);
            }

            DB::beginTransaction();

            // Mettre à jour le statut du rendez-vous
            $rendezVous->update([
                'statut' => 'termine',
                'statut_paiement' => 'paye'
            ]);

            // Gérer le paiement selon le type
            $this->gererPaiementTermine($rendezVous);

            // Générer automatiquement le justificatif
            $this->genererJustificatifAutomatique($rendezVous);

            DB::commit();

            Log::info('Rendez-vous marqué comme terminé', [
                'rdv_id' => $rendezVous->id,
                'type_paiement' => $rendezVous->type_paiement,
                'user_id' => $user->id,
                'user_role' => $user->role
            ]);

            // Charger les relations pour la réponse
            $rendezVous->load(['patient.user', 'medecin.user', 'medecin.specialite', 'paiement', 'justificatif']);

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous marqué comme terminé avec succès',
                'data' => $rendezVous
            ]);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Rendez-vous non trouvé'
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la finalisation du RDV', [
                'rdv_id' => $id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la finalisation du rendez-vous'
            ], 500);
        }
    }

    /**
     * Créer un paiement au cabinet en attente
     */
    private function creerPaiementAuCabinet(RendezVous $rendezVous, Patient $patient)
    {
        try {
            $paiement = Paiement::create([
                'rendez_vous_id' => $rendezVous->id,
                'patient_id' => $patient->id,
                'montant' => $rendezVous->montant,
                'methode' => 'especes', // Par défaut espèces pour au cabinet
                'statut' => 'en_attente',
                'notes' => 'Paiement au cabinet - En attente de la consultation'
            ]);

            Log::info('Paiement au cabinet créé', [
                'paiement_id' => $paiement->id,
                'rdv_id' => $rendezVous->id,
                'montant' => $rendezVous->montant
            ]);

            return $paiement;
        } catch (\Exception $e) {
            Log::error('Erreur création paiement au cabinet: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Gérer le paiement lors de la finalisation du RDV
     */
    private function gererPaiementTermine(RendezVous $rendezVous)
    {
        try {
            if ($rendezVous->type_paiement === 'au_cabinet') {
                // Chercher le paiement existant ou le créer
                $paiement = $rendezVous->paiement;

                if (!$paiement) {
                    // Créer le paiement s'il n'existe pas (pour les anciens RDV)
                    $paiement = Paiement::create([
                        'rendez_vous_id' => $rendezVous->id,
                        'patient_id' => $rendezVous->patient_id,
                        'montant' => $rendezVous->montant,
                        'methode' => 'especes',
                        'statut' => 'reussi',
                        'paye_at' => now(),
                        'notes' => 'Paiement au cabinet - Créé automatiquement lors de la finalisation'
                    ]);
                } else {
                    // Mettre à jour le paiement existant
                    $paiement->update([
                        'statut' => 'reussi',
                        'paye_at' => now(),
                        'notes' => ($paiement->notes ?? '') . ' - Confirmé lors de la consultation'
                    ]);
                }

                Log::info('Paiement au cabinet confirmé', [
                    'paiement_id' => $paiement->id,
                    'rdv_id' => $rendezVous->id,
                    'nouveau_paiement' => !$rendezVous->paiement
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Erreur gestion paiement terminé: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Créer automatiquement l'enregistrement du justificatif
     * (Le PDF sera généré côté Angular)
     */
    private function genererJustificatifAutomatique(RendezVous $rendezVous)
    {
        try {
            // Vérifier si un justificatif existe déjà
            if ($rendezVous->justificatif) {
                return $rendezVous->justificatif;
            }

            $numeroJustificatif = 'JUST-' . strtoupper(Str::random(10));

            // Créer SEULEMENT l'enregistrement du justificatif
            // Le PDF sera généré côté Angular
            $justificatif = Justificatif::create([
                'rendez_vous_id' => $rendezVous->id,
                'numero_justificatif' => $numeroJustificatif,
                'chemin_fichier' => 'generated_client_side', // Indicateur génération côté client
                'nom_fichier' => 'justificatif_client.pdf',
                'genere_at' => now()
            ]);

            Log::info('Enregistrement justificatif créé (génération côté Angular)', [
                'justificatif_id' => $justificatif->id,
                'rdv_id' => $rendezVous->id,
                'numero' => $numeroJustificatif
            ]);

            return $justificatif;
        } catch (\Exception $e) {
            Log::error('Erreur création enregistrement justificatif: ' . $e->getMessage());
            // Ne pas faire échouer la transaction pour le justificatif
        }
    }
}
