<?php
// app/Observers/RendezVousObserver.php - CORRIGÉ POUR GÉNÉRATION PDF CÔTÉ ANGULAR

namespace App\Observers;

use App\Models\RendezVous;
use Illuminate\Support\Facades\Log;

class RendezVousObserver
{
    public function __construct()
    {
        // Plus besoin du PDFService car la génération se fait côté Angular
    }

    /**
     * Handle the RendezVous "created" event.
     */
    public function created(RendezVous $rendezVous): void
    {
        Log::info('Nouveau rendez-vous créé', [
            'rdv_id' => $rendezVous->id,
            'reference' => $rendezVous->reference,
            'patient_id' => $rendezVous->patient_id,
            'medecin_id' => $rendezVous->medecin_id,
        ]);

        // Envoyer une notification de confirmation par email (optionnel)
        // $this->envoyerNotificationCreation($rendezVous);
    }

    /**
     * Handle the RendezVous "updated" event.
     */
    public function updated(RendezVous $rendezVous): void
    {
        // Logging des changements de statut
        if ($rendezVous->wasChanged('statut')) {
            Log::info('Statut du rendez-vous changé', [
                'rdv_id' => $rendezVous->id,
                'reference' => $rendezVous->reference,
                'ancien_statut' => $rendezVous->getOriginal('statut'),
                'nouveau_statut' => $rendezVous->statut,
            ]);

            // Envoyer notifications selon le nouveau statut
            $this->envoyerNotificationChangementStatut($rendezVous);
        }

        // Logging des changements de statut de paiement
        if ($rendezVous->wasChanged('statut_paiement')) {
            Log::info('Statut de paiement du rendez-vous changé', [
                'rdv_id' => $rendezVous->id,
                'reference' => $rendezVous->reference,
                'ancien_statut_paiement' => $rendezVous->getOriginal('statut_paiement'),
                'nouveau_statut_paiement' => $rendezVous->statut_paiement,
            ]);
        }

        // PLUS DE GÉNÉRATION AUTOMATIQUE DE PDF ICI
        // La génération se fait maintenant côté Angular via JustificatifService
    }

    /**
     * Handle the RendezVous "deleted" event.
     */
    public function deleted(RendezVous $rendezVous): void
    {
        Log::info('Rendez-vous supprimé', [
            'rdv_id' => $rendezVous->id,
            'reference' => $rendezVous->reference,
        ]);
    }

    /**
     * Envoyer notification de création (à implémenter avec Laravel Notifications)
     */
    private function envoyerNotificationCreation(RendezVous $rendezVous): void
    {
        // Ici vous pouvez implémenter l'envoi de notifications
        // Exemple avec Laravel Notifications:

        // $rendezVous->patient->user->notify(new RendezVousConfirme($rendezVous));
        // $rendezVous->medecin->user->notify(new NouveauRendezVous($rendezVous));

        Log::info('Notification de création à envoyer', [
            'rdv_id' => $rendezVous->id,
            'patient_email' => $rendezVous->patient->user->email,
            'medecin_email' => $rendezVous->medecin->user->email,
        ]);
    }

    /**
     * Envoyer notification de changement de statut
     */
    private function envoyerNotificationChangementStatut(RendezVous $rendezVous): void
    {
        // Implémenter selon le nouveau statut
        switch ($rendezVous->statut) {
            case 'confirme':
                Log::info('RDV confirmé - Notification à envoyer au patient', [
                    'rdv_id' => $rendezVous->id,
                    'patient_email' => $rendezVous->patient->user->email
                ]);
                // Notifier le patient que son RDV est confirmé
                // $rendezVous->patient->user->notify(new RendezVousConfirme($rendezVous));
                break;

            case 'annule':
                Log::info('RDV annulé - Notification à envoyer aux deux parties', [
                    'rdv_id' => $rendezVous->id,
                    'patient_email' => $rendezVous->patient->user->email,
                    'medecin_email' => $rendezVous->medecin->user->email
                ]);
                // Notifier les deux parties de l'annulation
                // $rendezVous->patient->user->notify(new RendezVousAnnule($rendezVous));
                // $rendezVous->medecin->user->notify(new RendezVousAnnule($rendezVous));
                break;

            case 'termine':
                Log::info('RDV terminé - Justificatif disponible', [
                    'rdv_id' => $rendezVous->id,
                    'patient_email' => $rendezVous->patient->user->email
                ]);
                // Informer le patient que son justificatif est disponible
                // $rendezVous->patient->user->notify(new RendezVousTermine($rendezVous));
                break;
        }
    }
}
