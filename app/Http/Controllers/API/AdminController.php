<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Patient;
use App\Models\Medecin;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Models\Specialite;
use App\Models\Justificatif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!$request->user() || !$request->user()->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Accès réservé aux administrateurs'
                ], 403);
            }
            return $next($request);
        });
    }

    // ==================== DASHBOARD ====================

    public function dashboard()
    {
        try {
            $stats = [
                'utilisateurs' => [
                    'total' => User::count(),
                    'patients' => User::where('role', 'patient')->count(),
                    'medecins' => User::where('role', 'medecin')->count(),
                    'admins' => User::where('role', 'admin')->count(),
                    'nouveaux_ce_mois' => User::whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year)->count(),
                    'actifs' => User::where('statut', 'actif')->count(),
                    'inactifs' => User::where('statut', 'inactif')->count()
                ],
                'rendez_vous' => [
                    'total' => RendezVous::count(),
                    'ce_mois' => RendezVous::whereMonth('date_heure', now()->month)
                        ->whereYear('date_heure', now()->year)->count(),
                    'confirmes' => RendezVous::where('statut', 'confirme')->count(),
                    'en_attente' => RendezVous::where('statut', 'en_attente')->count(),
                    'annules' => RendezVous::where('statut', 'annule')->count(),
                    'termines' => RendezVous::where('statut', 'termine')->count(),
                    'aujourd_hui' => RendezVous::whereDate('date_heure', today())->count()
                ],
                'paiements' => [
                    'total_revenus' => Paiement::where('statut', 'reussi')->sum('montant') ?? 0,
                    'revenus_ce_mois' => Paiement::where('statut', 'reussi')
                            ->whereMonth('created_at', now()->month)
                            ->whereYear('created_at', now()->year)->sum('montant') ?? 0,
                    'paiements_en_ligne' => Paiement::where('methode', 'stripe')
                        ->where('statut', 'reussi')->count(),
                    'paiements_cabinet' => RendezVous::where('type_paiement', 'au_cabinet')
                        ->where('statut_paiement', 'paye')->count(),
                    'en_attente' => Paiement::where('statut', 'en_attente')->count(),
                    'echoues' => Paiement::where('statut', 'echoue')->count()
                ],
                'justificatifs' => [
                    'total_generes' => Justificatif::count(),
                    'ce_mois' => Justificatif::whereMonth('genere_at', now()->month)
                        ->whereYear('genere_at', now()->year)->count(),
                    'envoyes_email' => Justificatif::where('envoye_email', true)->count()
                ],
                'specialites_populaires' => Specialite::withCount(['medecins'])
                    ->orderBy('medecins_count', 'desc')
                    ->limit(5)
                    ->get(),
                'medecins_actifs' => Medecin::where('disponible', true)->count(),
                'evolution_mensuelle' => $this->getEvolutionMensuelle()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur dashboard admin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement du dashboard'
            ], 500);
        }
    }

    // ==================== GESTION UTILISATEURS ====================

    public function utilisateurs(Request $request)
    {
        try {
            $query = User::with(['patient', 'medecin.specialite']);

            // Filtres
            if ($request->has('role') && !empty($request->role)) {
                $query->where('role', $request->role);
            }

            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('nom', 'ILIKE', "%{$search}%")
                        ->orWhere('prenom', 'ILIKE', "%{$search}%")
                        ->orWhere('email', 'ILIKE', "%{$search}%");
                });
            }

            if ($request->has('specialite_id') && !empty($request->specialite_id)) {
                $query->whereHas('medecin', function($q) use ($request) {
                    $q->where('specialite_id', $request->specialite_id);
                });
            }

            // Tri
            $sortBy = $request->get('sort_by', 'created_at');
            $sortDirection = $request->get('sort_direction', 'desc');
            $query->orderBy($sortBy, $sortDirection);

            $utilisateurs = $query->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'data' => $utilisateurs
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur chargement utilisateurs: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des utilisateurs'
            ], 500);
        }
    }

    public function creerUtilisateur(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:6',
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string',
                'role' => 'required|in:patient,medecin,admin',

                // Champs spécifiques patient
                'date_naissance' => 'nullable|date|required_if:role,patient',
                'sexe' => 'nullable|in:M,F|required_if:role,patient',
                'profession' => 'nullable|string|max:255',
                'mutuelle' => 'nullable|string|max:255',

                // Champs spécifiques médecin
                'specialite_id' => 'nullable|exists:specialites,id|required_if:role,medecin',
                'numero_ordre' => 'nullable|string|max:50|required_if:role,medecin|unique:medecins',
                'experience_annees' => 'nullable|integer|min:0',
                'prix_consultation' => 'nullable|numeric|min:0',
                'cabinet_nom' => 'nullable|string|max:255',
                'cabinet_adresse' => 'nullable|string',
            ]);

            DB::beginTransaction();

            // Créer l'utilisateur
            $user = User::create([
                'nom' => $validated['nom'],
                'prenom' => $validated['prenom'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'telephone' => $validated['telephone'] ?? null,
                'adresse' => $validated['adresse'] ?? null,
                'role' => $validated['role'],
                'statut' => 'actif',
                'email_verified_at' => now()
            ]);

            // Créer le profil spécifique selon le rôle
            if ($validated['role'] === 'patient') {
                Patient::create([
                    'user_id' => $user->id,
                    'date_naissance' => $validated['date_naissance'] ?? null,
                    'sexe' => $validated['sexe'] ?? null,
                    'profession' => $validated['profession'] ?? null,
                    'mutuelle' => $validated['mutuelle'] ?? null,
                ]);
            } elseif ($validated['role'] === 'medecin') {
                Medecin::create([
                    'user_id' => $user->id,
                    'specialite_id' => $validated['specialite_id'],
                    'numero_ordre' => $validated['numero_ordre'],
                    'experience_annees' => $validated['experience_annees'] ?? 0,
                    'prix_consultation' => $validated['prix_consultation'] ?? 25000,
                    'cabinet_nom' => $validated['cabinet_nom'] ?? null,
                    'cabinet_adresse' => $validated['cabinet_adresse'] ?? null,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'disponible' => true,
                ]);
            }

            DB::commit();

            // Recharger avec les relations
            $user->load(['patient', 'medecin.specialite']);

            Log::info('Utilisateur créé par admin', [
                'admin_id' => $request->user()->id,
                'user_id' => $user->id,
                'role' => $user->role
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur créé avec succès',
                'data' => $user
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur création utilisateur: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'utilisateur'
            ], 500);
        }
    }

    public function modifierUtilisateur(Request $request, $id)
    {
        try {
            $user = User::with(['patient', 'medecin'])->findOrFail($id);

            $validated = $request->validate([
                'nom' => 'sometimes|string|max:255',
                'prenom' => 'sometimes|string|max:255',
                'email' => [
                    'sometimes',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users')->ignore($user->id)
                ],
                'telephone' => 'nullable|string|max:20',
                'adresse' => 'nullable|string',
                'statut' => 'sometimes|in:actif,inactif,suspendu',
                'password' => 'nullable|string|min:6',

                // Champs spécifiques selon le rôle
                'date_naissance' => 'nullable|date',
                'sexe' => 'nullable|in:M,F',
                'profession' => 'nullable|string|max:255',
                'mutuelle' => 'nullable|string|max:255',
                'specialite_id' => 'nullable|exists:specialites,id',
                'numero_ordre' => [
                    'nullable',
                    'string',
                    'max:50',
                    Rule::unique('medecins')->ignore($user->medecin?->id)
                ],
                'experience_annees' => 'nullable|integer|min:0',
                'prix_consultation' => 'nullable|numeric|min:0',
                'cabinet_nom' => 'nullable|string|max:255',
                'cabinet_adresse' => 'nullable|string',
                'disponible' => 'nullable|boolean',
            ]);

            DB::beginTransaction();

            // Mettre à jour l'utilisateur
            $userFields = collect($validated)->only([
                'nom', 'prenom', 'email', 'telephone', 'adresse', 'statut'
            ])->filter()->toArray();

            if (isset($validated['password'])) {
                $userFields['password'] = Hash::make($validated['password']);
            }

            $user->update($userFields);

            // Mettre à jour le profil spécifique
            if ($user->role === 'patient' && $user->patient) {
                $patientFields = collect($validated)->only([
                    'date_naissance', 'sexe', 'profession', 'mutuelle'
                ])->filter()->toArray();

                if (!empty($patientFields)) {
                    $user->patient->update($patientFields);
                }
            } elseif ($user->role === 'medecin' && $user->medecin) {
                $medecinFields = collect($validated)->only([
                    'specialite_id', 'numero_ordre', 'experience_annees',
                    'prix_consultation', 'cabinet_nom', 'cabinet_adresse', 'disponible'
                ])->filter()->toArray();

                if (!empty($medecinFields)) {
                    $user->medecin->update($medecinFields);
                }
            }

            DB::commit();

            $user->refresh();
            $user->load(['patient', 'medecin.specialite']);

            Log::info('Utilisateur modifié par admin', [
                'admin_id' => $request->user()->id,
                'user_id' => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur mis à jour avec succès',
                'data' => $user
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur modification utilisateur: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification'
            ], 500);
        }
    }

    public function supprimerUtilisateur($id)
    {
        try {
            $user = User::findOrFail($id);

            // Vérifier s'il a des RDV futurs
            $rdvFuturs = RendezVous::where(function($query) use ($user) {
                if ($user->role === 'patient') {
                    $query->where('patient_id', $user->patient?->id);
                } elseif ($user->role === 'medecin') {
                    $query->where('medecin_id', $user->medecin?->id);
                }
            })
                ->where('date_heure', '>', now())
                ->where('statut', '!=', 'annule')
                ->count();

            if ($rdvFuturs > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Impossible de supprimer : l'utilisateur a {$rdvFuturs} rendez-vous futur(s)"
                ], 400);
            }

            $user->delete();

            Log::info('Utilisateur supprimé par admin', [
                'admin_id' => request()->user()->id,
                'user_supprime_id' => $id,
                'user_supprime_email' => $user->email
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Utilisateur supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur suppression utilisateur: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression'
            ], 500);
        }
    }

    public function changerStatutUtilisateur(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            $validated = $request->validate([
                'statut' => 'required|in:actif,inactif,suspendu',
                'raison' => 'nullable|string|max:500'
            ]);

            $ancienStatut = $user->statut;
            $user->update(['statut' => $validated['statut']]);

            Log::info('Statut utilisateur changé par admin', [
                'admin_id' => $request->user()->id,
                'user_id' => $user->id,
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $validated['statut'],
                'raison' => $validated['raison'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => "Statut utilisateur mis à jour : {$validated['statut']}",
                'data' => $user
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur changement statut: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du changement de statut'
            ], 500);
        }
    }

    // ==================== GESTION SPÉCIALITÉS ====================

    public function specialites(Request $request)
    {
        try {
            $query = Specialite::withCount('medecins');

            if ($request->has('search') && !empty($request->search)) {
                $query->where('nom', 'ILIKE', '%' . $request->search . '%');
            }

            if ($request->has('active') && $request->active !== '') {
                $query->where('active', $request->active === '1');
            }

            $specialites = $query->orderBy('nom')->paginate($request->get('per_page', 20));

            return response()->json([
                'success' => true,
                'data' => $specialites
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur chargement spécialités: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement'
            ], 500);
        }
    }

    public function creerSpecialite(Request $request)
    {
        try {
            $validated = $request->validate([
                'nom' => 'required|string|max:255|unique:specialites',
                'description' => 'nullable|string',
                'icone' => 'nullable|string|max:100',
                'prix_consultation' => 'required|numeric|min:0',
                'active' => 'boolean'
            ]);

            $specialite = Specialite::create($validated);

            Log::info('Spécialité créée par admin', [
                'admin_id' => $request->user()->id,
                'specialite_id' => $specialite->id,
                'nom' => $specialite->nom
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Spécialité créée avec succès',
                'data' => $specialite
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur création spécialité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création'
            ], 500);
        }
    }

    public function modifierSpecialite(Request $request, $id)
    {
        try {
            $specialite = Specialite::findOrFail($id);

            $validated = $request->validate([
                'nom' => [
                    'sometimes',
                    'string',
                    'max:255',
                    Rule::unique('specialites')->ignore($specialite->id)
                ],
                'description' => 'nullable|string',
                'icone' => 'nullable|string|max:100',
                'prix_consultation' => 'sometimes|numeric|min:0',
                'active' => 'sometimes|boolean'
            ]);

            $specialite->update($validated);

            Log::info('Spécialité modifiée par admin', [
                'admin_id' => $request->user()->id,
                'specialite_id' => $specialite->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Spécialité mise à jour avec succès',
                'data' => $specialite->fresh()
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur modification spécialité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification'
            ], 500);
        }
    }

    public function supprimerSpecialite($id)
    {
        try {
            $specialite = Specialite::findOrFail($id);

            // Vérifier s'il y a des médecins avec cette spécialité
            $medecinCount = $specialite->medecins()->count();

            if ($medecinCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Impossible de supprimer : {$medecinCount} médecin(s) utilise(nt) cette spécialité"
                ], 400);
            }

            $specialite->delete();

            Log::info('Spécialité supprimée par admin', [
                'admin_id' => request()->user()->id,
                'specialite_supprimee' => $specialite->nom
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Spécialité supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur suppression spécialité: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression'
            ], 500);
        }
    }

    // ==================== SUIVI DES PAIEMENTS ====================

    public function suiviPaiements(Request $request)
    {
        try {
            $query = Paiement::with(['rendezVous.patient.user', 'rendezVous.medecin.user']);

            // Filtres
            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('methode') && !empty($request->methode)) {
                $query->where('methode', $request->methode);
            }

            if ($request->has('date_debut') && !empty($request->date_debut)) {
                $query->whereDate('created_at', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && !empty($request->date_fin)) {
                $query->whereDate('created_at', '<=', $request->date_fin);
            }

            $paiements = $query->orderBy('created_at', 'desc')->paginate(20);

            // Statistiques des paiements
            $stats = [
                'total_revenus' => Paiement::where('statut', 'reussi')->sum('montant'),
                'paiements_ce_mois' => Paiement::whereMonth('created_at', now()->month)
                    ->where('statut', 'reussi')->sum('montant'),
                'nombre_paiements_en_ligne' => Paiement::where('methode', 'stripe')
                    ->where('statut', 'reussi')->count(),
                'taux_reussite' => $this->getTauxReussitePaiements()
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'paiements' => $paiements,
                    'statistiques' => $stats
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur suivi paiements: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du suivi des paiements'
            ], 500);
        }
    }

    // ==================== SUIVI DES JUSTIFICATIFS ====================

    public function suiviJustificatifs(Request $request)
    {
        try {
            $query = Justificatif::with(['rendezVous.patient.user', 'rendezVous.medecin.user']);

            if ($request->has('date_debut') && !empty($request->date_debut)) {
                $query->whereDate('genere_at', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && !empty($request->date_fin)) {
                $query->whereDate('genere_at', '<=', $request->date_fin);
            }

            $justificatifs = $query->orderBy('genere_at', 'desc')->paginate(20);

            $stats = [
                'total_generes' => Justificatif::count(),
                'generes_ce_mois' => Justificatif::whereMonth('genere_at', now()->month)
                    ->whereYear('genere_at', now()->year)->count(),
                'envoyes_par_email' => Justificatif::where('envoye_email', true)->count()
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'justificatifs' => $justificatifs,
                    'statistiques' => $stats
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur suivi justificatifs: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du suivi des justificatifs'
            ], 500);
        }
    }

    // ==================== STATISTIQUES GÉNÉRALES ====================

    public function statistiquesGenerales(Request $request)
    {
        try {
            $periode = $request->get('periode', 'mois'); // jour, semaine, mois, annee

            $stats = [
                'overview' => $this->getOverviewStats(),
                'evolution' => $this->getEvolutionStats($periode),
                'top_specialites' => $this->getTopSpecialites(),
                'top_medecins' => $this->getTopMedecins(),
                'repartition_paiements' => $this->getRepartitionPaiements(),
                'activite_recente' => $this->getActiviteRecente()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur statistiques générales: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des statistiques'
            ], 500);
        }
    }

    // ==================== MÉTHODES PRIVÉES D'ASSISTANCE ====================

    private function getEvolutionMensuelle()
    {
        $moisDernier = now()->subMonths(12);
        $evolution = [];

        for ($i = 0; $i < 12; $i++) {
            $mois = $moisDernier->copy()->addMonths($i);
            $evolution[] = [
                'mois' => $mois->format('Y-m'),
                'label' => $mois->locale('fr')->monthName . ' ' . $mois->year,
                'rdv' => RendezVous::whereMonth('date_heure', $mois->month)
                    ->whereYear('date_heure', $mois->year)->count(),
                'revenus' => Paiement::whereMonth('created_at', $mois->month)
                    ->whereYear('created_at', $mois->year)
                    ->where('statut', 'reussi')->sum('montant'),
                'nouveaux_utilisateurs' => User::whereMonth('created_at', $mois->month)
                    ->whereYear('created_at', $mois->year)->count()
            ];
        }

        return $evolution;
    }

    private function getTauxReussitePaiements()
    {
        $totalPaiements = Paiement::count();
        if ($totalPaiements == 0) return 0;

        $paiementsReussis = Paiement::where('statut', 'reussi')->count();
        return round(($paiementsReussis / $totalPaiements) * 100, 2);
    }

    private function getOverviewStats()
    {
        return [
            'total_users' => User::count(),
            'total_rdv' => RendezVous::count(),
            'total_revenus' => Paiement::where('statut', 'reussi')->sum('montant'),
            'croissance_mensuelle' => $this->getCroissanceMensuelle()
        ];
    }

    private function getEvolutionStats($periode)
    {
        switch ($periode) {
            case 'jour':
                return $this->getEvolutionJournaliere();
            case 'semaine':
                return $this->getEvolutionHebdomadaire();
            case 'annee':
                return $this->getEvolutionAnnuelle();
            default:
                return $this->getEvolutionMensuelle();
        }
    }

    private function getEvolutionJournaliere()
    {
        $evolution = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $evolution[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $date->locale('fr')->dayName,
                'rdv' => RendezVous::whereDate('date_heure', $date)->count(),
                'revenus' => Paiement::whereDate('created_at', $date)
                    ->where('statut', 'reussi')->sum('montant')
            ];
        }
        return $evolution;
    }

    private function getEvolutionHebdomadaire()
    {
        $evolution = [];
        for ($i = 7; $i >= 0; $i--) {
            $semaine = now()->subWeeks($i);
            $debutSemaine = $semaine->copy()->startOfWeek();
            $finSemaine = $semaine->copy()->endOfWeek();

            $evolution[] = [
                'semaine' => $semaine->format('Y-W'),
                'label' => 'Semaine ' . $semaine->weekOfYear . ' - ' . $semaine->year,
                'rdv' => RendezVous::whereBetween('date_heure', [$debutSemaine, $finSemaine])->count(),
                'revenus' => Paiement::whereBetween('created_at', [$debutSemaine, $finSemaine])
                    ->where('statut', 'reussi')->sum('montant')
            ];
        }
        return $evolution;
    }

    private function getEvolutionAnnuelle()
    {
        $evolution = [];
        for ($i = 2; $i >= 0; $i--) {
            $annee = now()->subYears($i);
            $evolution[] = [
                'annee' => $annee->year,
                'label' => $annee->year,
                'rdv' => RendezVous::whereYear('date_heure', $annee->year)->count(),
                'revenus' => Paiement::whereYear('created_at', $annee->year)
                    ->where('statut', 'reussi')->sum('montant')
            ];
        }
        return $evolution;
    }

    private function getTopSpecialites()
    {
        return Specialite::withCount(['medecins' => function($query) {
            $query->join('rendez_vous', 'medecins.id', '=', 'rendez_vous.medecin_id')
                ->where('rendez_vous.statut', 'termine');
        }])
            ->orderBy('medecins_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function($specialite) {
                return [
                    'nom' => $specialite->nom,
                    'nombre_consultations' => $specialite->medecins_count,
                    'revenus' => DB::table('rendez_vous')
                        ->join('medecins', 'rendez_vous.medecin_id', '=', 'medecins.id')
                        ->where('medecins.specialite_id', $specialite->id)
                        ->where('rendez_vous.statut_paiement', 'paye')
                        ->sum('rendez_vous.montant')
                ];
            });
    }

    private function getTopMedecins()
    {
        return Medecin::withCount(['rendezVous' => function($query) {
            $query->where('statut', 'termine');
        }])
            ->with('user', 'specialite')
            ->orderBy('rendez_vous_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function($medecin) {
                return [
                    'nom' => $medecin->user->nom_complet,
                    'specialite' => $medecin->specialite->nom,
                    'nombre_consultations' => $medecin->rendez_vous_count,
                    'revenus' => $medecin->rendezVous()
                        ->where('statut_paiement', 'paye')
                        ->sum('montant')
                ];
            });
    }

    private function getRepartitionPaiements()
    {
        return [
            'en_ligne' => Paiement::where('methode', 'stripe')->where('statut', 'reussi')->count(),
            'au_cabinet' => RendezVous::where('type_paiement', 'au_cabinet')
                ->where('statut_paiement', 'paye')->count(),
            'en_attente' => Paiement::where('statut', 'en_attente')->count(),
            'echoues' => Paiement::where('statut', 'echoue')->count()
        ];
    }

    private function getActiviteRecente()
    {
        $activites = collect();

        // Derniers utilisateurs inscrits
        $nouveauxUsers = User::with(['patient', 'medecin.specialite'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function($user) {
                return [
                    'type' => 'inscription',
                    'description' => "Nouvel utilisateur : {$user->nom_complet} ({$user->role})",
                    'date' => $user->created_at,
                    'user' => $user
                ];
            });

        // Derniers paiements
        $derniersPaiements = Paiement::with(['rendezVous.patient.user'])
            ->where('statut', 'reussi')
            ->latest()
            ->limit(5)
            ->get()
            ->map(function($paiement) {
                return [
                    'type' => 'paiement',
                    'description' => "Paiement de {$paiement->montant} FCFA par {$paiement->rendezVous->patient->user->nom_complet}",
                    'date' => $paiement->paye_at,
                    'montant' => $paiement->montant
                ];
            });

        // Derniers RDV confirmés
        $derniersRdv = RendezVous::with(['patient.user', 'medecin.user'])
            ->where('statut', 'confirme')
            ->latest('confirme_at')
            ->limit(5)
            ->get()
            ->map(function($rdv) {
                return [
                    'type' => 'rdv_confirme',
                    'description' => "RDV confirmé : {$rdv->patient->user->nom_complet} avec Dr. {$rdv->medecin->user->nom_complet}",
                    'date' => $rdv->confirme_at,
                    'rdv' => $rdv
                ];
            });

        return $activites
            ->concat($nouveauxUsers)
            ->concat($derniersPaiements)
            ->concat($derniersRdv)
            ->sortByDesc('date')
            ->take(15)
            ->values();
    }

    private function getCroissanceMensuelle()
    {
        $ceMois = now()->month;
        $moisDernier = now()->subMonth()->month;

        $rdvCeMois = RendezVous::whereMonth('date_heure', $ceMois)->count();
        $rdvMoisDernier = RendezVous::whereMonth('date_heure', $moisDernier)->count();

        if ($rdvMoisDernier == 0) return 100;

        return round((($rdvCeMois - $rdvMoisDernier) / $rdvMoisDernier) * 100, 2);
    }

    // ==================== GESTION DES RENDEZ-VOUS ====================

    public function gestionRendezVous(Request $request)
    {
        try {
            $query = RendezVous::with([
                'patient.user',
                'medecin.user',
                'medecin.specialite',
                'paiement',
                'justificatif'
            ]);

            // Filtres
            if ($request->has('statut') && !empty($request->statut)) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('specialite_id') && !empty($request->specialite_id)) {
                $query->whereHas('medecin', function($q) use ($request) {
                    $q->where('specialite_id', $request->specialite_id);
                });
            }

            if ($request->has('date_debut') && !empty($request->date_debut)) {
                $query->whereDate('date_heure', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && !empty($request->date_fin)) {
                $query->whereDate('date_heure', '<=', $request->date_fin);
            }

            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('reference', 'ILIKE', "%{$search}%")
                        ->orWhereHas('patient.user', function($sq) use ($search) {
                            $sq->where('nom', 'ILIKE', "%{$search}%")
                                ->orWhere('prenom', 'ILIKE', "%{$search}%");
                        })
                        ->orWhereHas('medecin.user', function($sq) use ($search) {
                            $sq->where('nom', 'ILIKE', "%{$search}%")
                                ->orWhere('prenom', 'ILIKE', "%{$search}%");
                        });
                });
            }

            $rendezVous = $query->orderBy('date_heure', 'desc')->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $rendezVous
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur gestion RDV admin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du chargement des rendez-vous'
            ], 500);
        }
    }

    public function annulerRendezVousAdmin(Request $request, $id)
    {
        try {
            $rendezVous = RendezVous::findOrFail($id);

            $validated = $request->validate([
                'raison' => 'required|string|max:500'
            ]);

            if (!in_array($rendezVous->statut, ['en_attente', 'confirme'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce rendez-vous ne peut pas être annulé'
                ], 400);
            }

            $rendezVous->update([
                'statut' => 'annule',
                'annule_at' => now(),
                'notes_medecin' => 'Annulé par admin: ' . $validated['raison']
            ]);

            Log::info('RDV annulé par admin', [
                'admin_id' => $request->user()->id,
                'rdv_id' => $rendezVous->id,
                'raison' => $validated['raison']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Rendez-vous annulé avec succès'
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur annulation RDV admin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'annulation'
            ], 500);
        }
    }

    // ==================== RAPPORTS ET EXPORTS ====================

    public function genererRapport(Request $request)
    {
        try {
            $validated = $request->validate([
                'type' => 'required|in:utilisateurs,rdv,paiements,specialites',
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after_or_equal:date_debut',
                'format' => 'nullable|in:json,csv'
            ]);

            $dateDebut = Carbon::parse($validated['date_debut']);
            $dateFin = Carbon::parse($validated['date_fin']);

            $rapport = match($validated['type']) {
                'utilisateurs' => $this->rapportUtilisateurs($dateDebut, $dateFin),
                'rdv' => $this->rapportRendezVous($dateDebut, $dateFin),
                'paiements' => $this->rapportPaiements($dateDebut, $dateFin),
                'specialites' => $this->rapportSpecialites($dateDebut, $dateFin)
            };

            return response()->json([
                'success' => true,
                'data' => $rapport,
                'periode' => [
                    'debut' => $dateDebut->format('d/m/Y'),
                    'fin' => $dateFin->format('d/m/Y')
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur génération rapport: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du rapport'
            ], 500);
        }
    }

    private function rapportUtilisateurs($dateDebut, $dateFin)
    {
        return [
            'nouveaux_utilisateurs' => User::whereBetween('created_at', [$dateDebut, $dateFin])
                ->selectRaw('role, COUNT(*) as count')
                ->groupBy('role')
                ->get(),
            'utilisateurs_actifs' => User::where('statut', 'actif')->count(),
            'total_periode' => User::whereBetween('created_at', [$dateDebut, $dateFin])->count()
        ];
    }

    private function rapportRendezVous($dateDebut, $dateFin)
    {
        return [
            'rdv_par_statut' => RendezVous::whereBetween('date_heure', [$dateDebut, $dateFin])
                ->selectRaw('statut, COUNT(*) as count')
                ->groupBy('statut')
                ->get(),
            'rdv_par_specialite' => DB::table('rendez_vous')
                ->join('medecins', 'rendez_vous.medecin_id', '=', 'medecins.id')
                ->join('specialites', 'medecins.specialite_id', '=', 'specialites.id')
                ->whereBetween('rendez_vous.date_heure', [$dateDebut, $dateFin])
                ->selectRaw('specialites.nom, COUNT(*) as count')
                ->groupBy('specialites.nom')
                ->get(),
            'total_rdv' => RendezVous::whereBetween('date_heure', [$dateDebut, $dateFin])->count()
        ];
    }

    private function rapportPaiements($dateDebut, $dateFin)
    {
        return [
            'revenus_totaux' => Paiement::whereBetween('created_at', [$dateDebut, $dateFin])
                ->where('statut', 'reussi')->sum('montant'),
            'paiements_par_methode' => Paiement::whereBetween('created_at', [$dateDebut, $dateFin])
                ->selectRaw('methode, COUNT(*) as count, SUM(montant) as total')
                ->groupBy('methode')
                ->get(),
            'taux_reussite' => $this->getTauxReussitePaiements()
        ];
    }

    private function rapportSpecialites($dateDebut, $dateFin)
    {
        return Specialite::withCount(['medecins' => function($query) use ($dateDebut, $dateFin) {
            $query->join('rendez_vous', 'medecins.id', '=', 'rendez_vous.medecin_id')
                ->whereBetween('rendez_vous.date_heure', [$dateDebut, $dateFin]);
        }])
            ->get()
            ->map(function($specialite) use ($dateDebut, $dateFin) {
                return [
                    'specialite' => $specialite->nom,
                    'nombre_consultations' => $specialite->medecins_count,
                    'revenus' => DB::table('rendez_vous')
                        ->join('medecins', 'rendez_vous.medecin_id', '=', 'medecins.id')
                        ->where('medecins.specialite_id', $specialite->id)
                        ->whereBetween('rendez_vous.date_heure', [$dateDebut, $dateFin])
                        ->where('rendez_vous.statut_paiement', 'paye')
                        ->sum('rendez_vous.montant')
                ];
            });
    }
}
