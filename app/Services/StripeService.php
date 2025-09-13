<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class StripeService
{
    private $stripe;
    private $secret_key;

    public function __construct()
    {
        $this->secret_key = env('STRIPE_SECRET_KEY');

        if (!$this->secret_key) {
            throw new Exception('STRIPE_SECRET_KEY non configurée dans .env');
        }

        // Vérifier que la classe Stripe existe
        if (!class_exists('\Stripe\Stripe')) {
            throw new Exception('Stripe PHP SDK non installé. Exécutez: composer require stripe/stripe-php');
        }

        try {
            \Stripe\Stripe::setApiKey($this->secret_key);
            $this->stripe = new \Stripe\StripeClient($this->secret_key);
            Log::info('StripeService initialisé avec succès');
        } catch (Exception $e) {
            Log::error('Erreur initialisation StripeService: ' . $e->getMessage());
            throw $e;
        }
    }

    public function creerPaymentIntent($amount, $description = '', $metadata = [])
    {
        try {
            Log::info('Création PaymentIntent', [
                'amount' => $amount,
                'description' => $description
            ]);

            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount' => (int)$amount,
                'currency' => 'xof',
                'description' => $description,
                'metadata' => $metadata,
                'automatic_payment_methods' => [
                    'enabled' => true,
                ]
            ]);

            Log::info('PaymentIntent créé', ['id' => $paymentIntent->id]);

            return [
                'id' => $paymentIntent->id,
                'client_secret' => $paymentIntent->client_secret,
                'amount' => $paymentIntent->amount,
                'currency' => $paymentIntent->currency,
                'status' => $paymentIntent->status
            ];

        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Erreur Stripe API: ' . $e->getMessage());
            throw new Exception('Erreur Stripe: ' . $e->getMessage());
        } catch (Exception $e) {
            Log::error('Erreur générale PaymentIntent: ' . $e->getMessage());
            throw $e;
        }
    }

    public function verifierPaiement($paymentIntentId)
    {
        try {
            $paymentIntent = $this->stripe->paymentIntents->retrieve($paymentIntentId);

            $success = in_array($paymentIntent->status, ['succeeded', 'processing']);

            return [
                'success' => $success,
                'message' => $this->getStatusMessage($paymentIntent->status),
                'data' => [
                    'id' => $paymentIntent->id,
                    'status' => $paymentIntent->status,
                    'amount' => $paymentIntent->amount
                ]
            ];

        } catch (\Stripe\Exception\ApiErrorException $e) {
            Log::error('Erreur vérification paiement: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de la vérification: ' . $e->getMessage()
            ];
        }
    }

    private function getStatusMessage($status)
    {
        $messages = [
            'requires_payment_method' => 'Méthode de paiement requise',
            'requires_confirmation' => 'Confirmation requise',
            'requires_action' => 'Action requise',
            'processing' => 'En cours de traitement',
            'succeeded' => 'Paiement réussi',
            'canceled' => 'Paiement annulé'
        ];

        return $messages[$status] ?? "Statut: $status";
    }
}
