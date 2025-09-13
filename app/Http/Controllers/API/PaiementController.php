<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB; // ← AJOUT DE CETTE LIGNE
use Illuminate\Support\Facades\Cache;

class PaiementController extends Controller
{
    protected $stripeService;

    public function __construct()
    {
        try {
            $this->stripeService = new StripeService();
            Log::info('✅ StripeService initialisé');
        } catch (\Exception $e) {
            Log::error('❌ Erreur StripeService: ' . $e->getMessage());
            $this->stripeService = null;
        }
    }

    /**
     * Créer un paiement - VERSION OPTIMISÉE
     */
    public function creerPaiement(Request $request)
    {
        // Validation rapide
        $request->validate([
            'rendez_vous_id' => 'required|integer|exists:rendez_vous,id',
            'methode' => 'required|string|in:stripe'
        ]);

        try {
            Log::info('💳 Création paiement optimisée', ['rdv_id' => $request->rendez_vous_id]);

            // Vérifier Stripe
            if (!$this->stripeService) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service de paiement indisponible'
                ], 500);
            }

            // Récupérer le RDV
            $rendezVous = RendezVous::with(['patient.user', 'medecin.user'])->findOrFail($request->rendez_vous_id);

            // Vérifications de sécurité
            $user = $request->user();
            if (!$user->isPatient() || $rendezVous->patient_id !== $user->patient->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            if ($rendezVous->statut_paiement === 'paye') {
                return response()->json([
                    'success' => false,
                    'message' => 'Déjà payé'
                ], 400);
            }

            // Vérifier s'il y a déjà un paiement en cours
            $paiementExistant = Paiement::where('rendez_vous_id', $rendezVous->id)
                ->where('statut', 'en_attente')
                ->first();

            if ($paiementExistant) {
                Log::info('Paiement existant réutilisé', ['paiement_id' => $paiementExistant->id]);
                return response()->json([
                    'success' => true,
                    'client_secret' => $paiementExistant->donnees_paiement['client_secret'] ?? null,
                    'paiement_id' => $paiementExistant->id
                ]);
            }

            // Créer le PaymentIntent Stripe
            $description = "RDV {$rendezVous->reference}";
            $metadata = [
                'rendez_vous_id' => $rendezVous->id,
                'patient_id' => $user->patient->id
            ];

            $paymentIntent = $this->stripeService->creerPaymentIntent(
                $rendezVous->montant,
                $description,
                $metadata
            );

            // Enregistrer en base
            $paiement = Paiement::create([
                'rendez_vous_id' => $rendezVous->id,
                'patient_id' => $user->patient->id,
                'montant' => $rendezVous->montant,
                'methode' => 'stripe',
                'statut' => 'en_attente',
                'transaction_id' => $paymentIntent['id'],
                'donnees_paiement' => $paymentIntent
            ]);

            Log::info('✅ Paiement créé', ['paiement_id' => $paiement->id]);

            return response()->json([
                'success' => true,
                'client_secret' => $paymentIntent['client_secret'],
                'paiement_id' => $paiement->id,
                'message' => 'Paiement initialisé'
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur création paiement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Confirmer un paiement - VERSION OPTIMISÉE
     */
    public function confirmerPaiement(Request $request, $paiementId)
    {
        try {
            Log::info('🔍 Confirmation paiement', ['paiement_id' => $paiementId]);

            $paiement = Paiement::with(['rendezVous'])->findOrFail($paiementId);

            // Vérifier les permissions
            $user = $request->user();
            if (!$user->isPatient() || $paiement->patient_id !== $user->patient->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            // Si déjà confirmé
            if ($paiement->statut === 'reussi') {
                return response()->json([
                    'success' => true,
                    'message' => 'Déjà confirmé'
                ]);
            }

            // Vérifier avec Stripe
            $stripeStatus = $this->stripeService->verifierPaiement($paiement->transaction_id);

            if ($stripeStatus['success']) {
                // Transaction réussie
                DB::transaction(function () use ($paiement) {
                    $paiement->update([
                        'statut' => 'reussi',
                        'paye_at' => now()
                    ]);

                    $paiement->rendezVous->update([
                        'statut_paiement' => 'paye',
                        'statut' => 'confirme',
                        'confirme_at' => now()
                    ]);
                });

                Log::info('✅ Paiement confirmé');

                return response()->json([
                    'success' => true,
                    'message' => 'Paiement confirmé avec succès'
                ]);
            } else {
                // Échec
                $paiement->update(['statut' => 'echoue']);

                return response()->json([
                    'success' => false,
                    'message' => 'Paiement échoué: ' . $stripeStatus['message']
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('❌ Erreur confirmation: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la confirmation'
            ], 500);
        }
    }

    /**
     * Historique des paiements
     */
    public function historique(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user->isPatient()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Non autorisé'
                ], 403);
            }

            $paiements = Paiement::with(['rendezVous.medecin.user', 'rendezVous.medecin.specialite'])
                ->where('patient_id', $user->patient->id)
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $paiements
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur historique: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération'
            ], 500);
        }
    }

    /**
     * Test de configuration Stripe
     */
    public function testerStripe()
    {
        try {
            if (!$this->stripeService) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service Stripe non initialisé',
                    'config' => [
                        'stripe_key_exists' => !empty(env('STRIPE_SECRET_KEY')),
                        'stripe_key_prefix' => env('STRIPE_SECRET_KEY') ? substr(env('STRIPE_SECRET_KEY'), 0, 7) : null,
                    ]
                ], 500);
            }

            // Test simple
            $testPayment = $this->stripeService->creerPaymentIntent(
                100, // 1 FCFA
                'Test configuration',
                ['test' => true]
            );

            return response()->json([
                'success' => true,
                'message' => 'Configuration Stripe OK !',
                'test_data' => [
                    'payment_intent_id' => $testPayment['id'],
                    'amount' => $testPayment['amount']
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Test Stripe échoué: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Test échoué: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Webhook Stripe (optionnel pour la synchronisation)
     */
    public function webhook(Request $request)
    {
        try {
            $payload = $request->getContent();
            $sig_header = $request->header('Stripe-Signature');
            $endpoint_secret = env('STRIPE_WEBHOOK_SECRET');

            if (!$endpoint_secret) {
                Log::warning('Webhook secret manquant');
                return response('OK', 200);
            }

            $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $endpoint_secret);

            Log::info('Webhook Stripe reçu', ['type' => $event->type]);

            // Traiter selon le type d'événement
            switch ($event->type) {
                case 'payment_intent.succeeded':
                    $paymentIntent = $event->data->object;
                    $this->handlePaymentSuccess($paymentIntent);
                    break;

                case 'payment_intent.payment_failed':
                    $paymentIntent = $event->data->object;
                    $this->handlePaymentFailure($paymentIntent);
                    break;

                default:
                    Log::info('Événement Stripe ignoré', ['type' => $event->type]);
            }

            return response('OK', 200);

        } catch (\Exception $e) {
            Log::error('Erreur webhook Stripe: ' . $e->getMessage());
            return response('Error', 400);
        }
    }

    /**
     * Gérer le succès de paiement via webhook
     */
    private function handlePaymentSuccess($paymentIntent)
    {
        $paiement = Paiement::where('transaction_id', $paymentIntent->id)->first();

        if ($paiement && $paiement->statut !== 'reussi') {
            DB::transaction(function () use ($paiement) {
                $paiement->update([
                    'statut' => 'reussi',
                    'paye_at' => now()
                ]);

                $paiement->rendezVous->update([
                    'statut_paiement' => 'paye',
                    'statut' => 'confirme',
                    'confirme_at' => now()
                ]);
            });

            Log::info('Paiement confirmé via webhook', ['paiement_id' => $paiement->id]);
        }
    }

    /**
     * Gérer l'échec de paiement via webhook
     */
    private function handlePaymentFailure($paymentIntent)
    {
        $paiement = Paiement::where('transaction_id', $paymentIntent->id)->first();

        if ($paiement && $paiement->statut === 'en_attente') {
            $paiement->update(['statut' => 'echoue']);
            Log::info('Paiement marqué comme échoué via webhook', ['paiement_id' => $paiement->id]);
        }
    }
}
