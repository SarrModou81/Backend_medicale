<?php

// routes/api.php - ROUTES PAIEMENT CORRIGÉES
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\PatientController;
use App\Http\Controllers\API\MedecinController;
use App\Http\Controllers\API\RendezVousController;
use App\Http\Controllers\API\PaiementController;
use App\Http\Controllers\API\JustificatifController;
use App\Http\Controllers\API\ChatIAController;
use App\Http\Controllers\API\AdminController;
use App\Models\Specialite;

/*
|--------------------------------------------------------------------------
| API Routes - SECTION PAIEMENTS CORRIGÉE
|--------------------------------------------------------------------------
*/

// Routes publiques
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Liste des spécialités (public)
Route::get('/specialites', function () {
    return response()->json([
        'success' => true,
        'data' => Specialite::where('active', true)->get()
    ]);
});
Route::post('/justificatifs/generer/{rendezVousId}', [JustificatifController::class, 'generer']);
Route::get('/justificatifs/{id}/telecharger', [JustificatifController::class, 'telecharger'])
    ->name('justificatif.telecharger');
// Liste des médecins (public)
Route::get('/medecins', [MedecinController::class, 'index']);
Route::get('/medecins/{id}', [MedecinController::class, 'show']);
Route::get('/medecins/{id}/creneaux', [RendezVousController::class, 'creneauxDisponibles']);

// Routes authentifiées
Route::middleware(['auth:sanctum'])->group(function () {
    // Authentification
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Chat IA
    Route::post('/chat-ia', [ChatIAController::class, 'discuter']);
    Route::get('/chat-ia/test', [ChatIAController::class, 'testerConfiguration']);
    Route::get('/chat-ia/historique', [ChatIAController::class, 'historique']);
    // Rendez-vous
    Route::apiResource('rendez-vous', RendezVousController::class);
    Route::post('/rendez-vous/{id}/confirmer', [RendezVousController::class, 'confirmer']);
    Route::post('/rendez-vous/{id}/annuler', [RendezVousController::class, 'annuler']);
    Route::post('/rendez-vous/{id}/terminer', [RendezVousController::class, 'terminer']);

    // ===== PAIEMENTS - ROUTES CORRIGÉES =====
    Route::post('/paiements', [PaiementController::class, 'creerPaiement']);
    Route::post('/paiements/{id}/confirmer', [PaiementController::class, 'confirmerPaiement']);
    Route::post('/paiements/marquer-paye-cabinet', [PaiementController::class, 'marquerPayeAuCabinet']); // ← NOUVELLE ROUTE
    Route::get('/paiements/historique', [PaiementController::class, 'historique']);
    Route::get('/paiements/test-stripe', [PaiementController::class, 'testerStripe']);


    Route::post('/justificatifs/track/{rendezVousId}', [JustificatifController::class, 'trackGeneration']);

    // Routes Patient
    Route::middleware(['role:patient'])->prefix('patient')->group(function () {
        Route::put('/profil', [PatientController::class, 'updateProfil']);
        Route::get('/rendez-vous', [PatientController::class, 'mesRendezVous']);
        Route::get('/historique-detaille', [PatientController::class, 'historiqueDetaille']);
        Route::get('/statistiques', [PatientController::class, 'statistiques']);
        Route::get('/notifications', [PatientController::class, 'notifications']);
    });

    // Routes Médecin
    Route::middleware(['role:medecin'])->prefix('medecin')->group(function () {
        // Profil et disponibilités
        Route::put('/profil', [MedecinController::class, 'updateProfil']);
        Route::put('/disponibilite', [MedecinController::class, 'updateDisponibilite']);
        Route::put('/disponibilites', [MedecinController::class, 'updateDisponibilites']);

        // Gestion des rendez-vous
        Route::get('/rendez-vous', [MedecinController::class, 'mesRendezVous']);
        Route::get('/plages-horaires', [MedecinController::class, 'gestionPlagesHoraires']);

        // Statistiques et tableau de bord
        Route::get('/statistiques', [MedecinController::class, 'statistiques']);
    });

    // Routes publiques pour les médecins (recherche par les patients)
    Route::get('/medecins', [MedecinController::class, 'index']);
    Route::get('/medecins/{id}', [MedecinController::class, 'show']);
    Route::get('/medecins/{id}/creneaux', [RendezVousController::class, 'creneauxDisponibles']);

    // Routes Admin
    Route::middleware(['role:admin'])->prefix('admin')->group(function () {
        // Dashboard et statistiques
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/statistiques', [AdminController::class, 'statistiquesGenerales']);

        // Gestion des utilisateurs
        Route::get('/utilisateurs', [AdminController::class, 'utilisateurs']);
        Route::post('/utilisateurs', [AdminController::class, 'creerUtilisateur']);
        Route::put('/utilisateurs/{id}', [AdminController::class, 'modifierUtilisateur']);
        Route::put('/utilisateurs/{id}/statut', [AdminController::class, 'changerStatutUtilisateur']);
        Route::delete('/utilisateurs/{id}', [AdminController::class, 'supprimerUtilisateur']);

        // Gestion des spécialités
        Route::get('/specialites', [AdminController::class, 'specialites']);
        Route::post('/specialites', [AdminController::class, 'creerSpecialite']);
        Route::put('/specialites/{id}', [AdminController::class, 'modifierSpecialite']);
        Route::delete('/specialites/{id}', [AdminController::class, 'supprimerSpecialite']);

        // Suivi des paiements
        Route::get('/paiements', [AdminController::class, 'suiviPaiements']);

        // Suivi des justificatifs générés
        Route::get('/justificatifs', [AdminController::class, 'suiviJustificatifs']);

        // Gestion des rendez-vous
        Route::get('/rendez-vous', [AdminController::class, 'gestionRendezVous']);
        Route::put('/rendez-vous/{id}/annuler', [AdminController::class, 'annulerRendezVousAdmin']);

        // Rapports et exports
        Route::post('/rapports', [AdminController::class, 'genererRapport']);
    });

//    Route::get('/test-stripe-config', function() {
//        try {
//            $stripeKey = env('STRIPE_SECRET_KEY');
//
//            if (!$stripeKey) {
//                return response()->json([
//                    'error' => 'STRIPE_SECRET_KEY manquante',
//                    'env_loaded' => env('APP_NAME')
//                ]);
//            }
//
//            \Stripe\Stripe::setApiKey($stripeKey);
//
//            // Test simple
//            $intent = \Stripe\PaymentIntent::create([
//                'amount' => 100,
//                'currency' => 'xof',
//                'description' => 'Test configuration'
//            ]);
//
//            // Annuler immédiatement
//            \Stripe\PaymentIntent::cancel($intent->id);
//
//            return response()->json([
//                'success' => true,
//                'message' => 'Configuration Stripe OK',
//                'key_prefix' => substr($stripeKey, 0, 12) . '...'
//            ]);
//
//        } catch (Exception $e) {
//            return response()->json([
//                'error' => $e->getMessage(),
//                'class' => get_class($e)
//            ]);
//        }
//    });
});

// Route pour le middleware de rôles
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});

/*
|--------------------------------------------------------------------------
| DOCUMENTATION DES ROUTES PAIEMENT
|--------------------------------------------------------------------------

ROUTES PAIEMENT DISPONIBLES :

1. POST /api/paiements
   - Créer un nouveau paiement (PaymentIntent Stripe)
   - Paramètres : { rendez_vous_id, methode }
   - Retourne : { client_secret, paiement_id }

2. POST /api/paiements/{id}/confirmer
   - Confirmer un paiement après succès côté Stripe
   - Vérifie le statut côté Stripe et met à jour la base
   - Met automatiquement le statut à "reussi" si succès

3. GET /api/paiements/historique
   - Historique des paiements pour le patient connecté
   - Pagination incluse

4. GET /api/paiements/test-stripe
   - Tester la configuration Stripe
   - Route de diagnostic pour vérifier la connexion

FLOW DE PAIEMENT CORRIGÉ :

1. Frontend appelle POST /api/paiements
   -> Statut paiement : "en_attente"
   -> Retourne client_secret + paiement_id

2. Frontend confirme avec Stripe côté client
   -> Si succès Stripe : Frontend appelle POST /api/paiements/{id}/confirmer
   -> Si échec Stripe : Afficher erreur, ne pas appeler /confirmer

3. Backend vérifie côté Stripe dans /confirmer
   -> Si succès Stripe : Statut paiement passe à "reussi"
   -> RDV passe automatiquement en "confirme" si était "en_attente"

CARTES DE TEST STRIPE :
- Succès : 4242 4242 4242 4242
- Échec générique : 4000 0000 0000 0002
- Fonds insuffisants : 4000 0000 0000 9995

*/
