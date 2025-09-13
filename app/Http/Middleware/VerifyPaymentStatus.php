<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Paiement;
use App\Services\StripeService;
use Illuminate\Support\Facades\Log;

class VerifyPaymentStatus
{
    protected $stripeService;

    public function __construct()
    {
        $this->stripeService = new StripeService();
    }

    /**
     * Vérifier le statut des paiements en attente
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            // Vérifier les paiements en attente qui ont plus de 5 minutes
            $paiementsAVerifier = Paiement::where('statut', 'en_attente')
                ->where('methode', 'stripe')
                ->where('created_at', '<', now()->subMinutes(5))
                ->limit(10) // Limiter pour éviter la surcharge
                ->get();

            foreach ($paiementsAVerifier as $paiement) {
                $this->verifierEtMettreAJour($paiement);
            }

        } catch (\Exception $e) {
            Log::error('Erreur dans VerifyPaymentStatus middleware: ' . $e->getMessage());
            // Ne pas bloquer la requête en cas d'erreur
        }

        return $next($request);
    }

    /**
     * Vérifier un paiement spécifique auprès de Stripe
     */
    private function verifierEtMettreAJour(Paiement $paiement)
    {
        try {
            $statusStripe = $this->stripeService->verifierPaiement($paiement->transaction_id);

            if ($statusStripe['succeeded']) {
                // Paiement réussi - mettre à jour
                \DB::transaction(function () use ($paiement) {
                    $paiement->update([
                        'statut' => 'reussi',
                        'paye_at' => now()
                    ]);

                    $paiement->rendezVous->update([
                        'statut_paiement' => 'paye',
                        'statut' => 'confirme'
                    ]);
                });

                Log::info('Paiement confirmé automatiquement', [
                    'paiement_id' => $paiement->id,
                    'transaction_id' => $paiement->transaction_id
                ]);

            } else if (in_array($statusStripe['status'], ['requires_payment_method', 'canceled'])) {
                // Paiement échoué
                $paiement->update(['statut' => 'echoue']);

                Log::info('Paiement marqué comme échoué', [
                    'paiement_id' => $paiement->id,
                    'stripe_status' => $statusStripe['status']
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Erreur vérification paiement automatique', [
                'paiement_id' => $paiement->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}
