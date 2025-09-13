<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Models\Justificatif;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProcessExistingCabinetPayments extends Command
{
    /**
     * Nom et signature de la commande
     */
    protected $signature = 'rdv:process-cabinet-payments
                            {--dry-run : Afficher ce qui serait fait sans exécuter}
                            {--force : Forcer l\'exécution sans confirmation}';

    /**
     * Description de la commande
     */
    protected $description = 'Traiter les rendez-vous au cabinet terminés sans paiement associé';

    /**
     * Exécuter la commande
     */
    public function handle()
    {
        $this->info('🔄 Traitement des rendez-vous au cabinet existants...');

        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        // Récupérer les RDV concernés
        $rendezVousACabinet = RendezVous::where('type_paiement', 'au_cabinet')
            ->where('statut', 'termine')
            ->whereDoesntHave('paiement')
            ->with(['patient.user', 'medecin.user'])
            ->get();

        $this->info("📊 {$rendezVousACabinet->count()} rendez-vous trouvés");

        if ($rendezVousACabinet->isEmpty()) {
            $this->info('✅ Aucun rendez-vous à traiter');
            return 0;
        }

        // Afficher les détails
        $this->table(
            ['ID', 'Référence', 'Patient', 'Médecin', 'Date', 'Montant'],
            $rendezVousACabinet->map(function ($rdv) {
                return [
                    $rdv->id,
                    $rdv->reference,
                    $rdv->patient->user->nom . ' ' . $rdv->patient->user->prenom,
                    'Dr. ' . $rdv->medecin->user->nom . ' ' . $rdv->medecin->user->prenom,
                    $rdv->date_heure->format('d/m/Y H:i'),
                    number_format($rdv->montant, 0, ',', ' ') . ' FCFA'
                ];
            })->toArray()
        );

        if ($dryRun) {
            $this->warn('🔍 Mode DRY-RUN activé - Aucune modification ne sera effectuée');
            $this->showWhatWouldBeDone($rendezVousACabinet);
            return 0;
        }

        // Demander confirmation
        if (!$force && !$this->confirm('Voulez-vous traiter ces rendez-vous ?')) {
            $this->info('❌ Opération annulée');
            return 0;
        }

        // Traitement
        $this->processRendezVous($rendezVousACabinet);

        return 0;
    }

    /**
     * Afficher ce qui serait fait en mode dry-run
     */
    private function showWhatWouldBeDone($rendezVous)
    {
        $this->info("\n📋 Actions qui seraient effectuées :");

        foreach ($rendezVous as $rdv) {
            $this->line("  • RDV {$rdv->reference}:");
            $this->line("    - Créer paiement : {$rdv->montant} FCFA (statut: réussi)");
            $this->line("    - Mettre à jour statut_paiement : 'paye'");

            if (!$rdv->justificatif) {
                $this->line("    - Générer justificatif automatique");
            }
        }
    }

    /**
     * Traiter les rendez-vous
     */
    private function processRendezVous($rendezVous)
    {
        $this->info("\n🚀 Début du traitement...");

        $bar = $this->output->createProgressBar($rendezVous->count());
        $bar->start();

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        foreach ($rendezVous as $rdv) {
            try {
                DB::beginTransaction();

                // Créer le paiement
                $paiement = $this->creerPaiementPourRdv($rdv);

                // Mettre à jour le statut de paiement
                $rdv->update(['statut_paiement' => 'paye']);

                // Générer le justificatif si nécessaire
                if (!$rdv->justificatif) {
                    $this->genererJustificatifPourRdv($rdv);
                }

                DB::commit();
                $successCount++;

            } catch (\Exception $e) {
                DB::rollBack();
                $errorCount++;
                $errors[] = "RDV {$rdv->reference}: " . $e->getMessage();

                Log::error('Erreur traitement RDV existant', [
                    'rdv_id' => $rdv->id,
                    'error' => $e->getMessage()
                ]);
            }

            $bar->advance();
        }

        $bar->finish();

        // Résumé
        $this->newLine(2);
        $this->info("✅ Traitement terminé !");
        $this->info("📊 Succès : {$successCount}");

        if ($errorCount > 0) {
            $this->error("❌ Erreurs : {$errorCount}");
            foreach ($errors as $error) {
                $this->error("  • {$error}");
            }
        }

        // Log global
        Log::info('Traitement RDV cabinet terminé', [
            'total' => $rendezVous->count(),
            'success' => $successCount,
            'errors' => $errorCount
        ]);
    }

    /**
     * Créer un paiement pour un RDV
     */
    private function creerPaiementPourRdv(RendezVous $rdv)
    {
        return Paiement::create([
            'rendez_vous_id' => $rdv->id,
            'patient_id' => $rdv->patient_id,
            'montant' => $rdv->montant,
            'methode' => 'especes',
            'statut' => 'reussi',
            'paye_at' => $rdv->updated_at, // Utiliser la date de mise à jour du RDV
            'notes' => 'Paiement au cabinet - Créé automatiquement pour RDV existant terminé'
        ]);
    }

    /**
     * Générer un justificatif pour un RDV
     */
    private function genererJustificatifPourRdv(RendezVous $rdv)
    {
        $numeroJustificatif = 'JUST-' . strtoupper(Str::random(10));

        return Justificatif::create([
            'rendez_vous_id' => $rdv->id,
            'numero_justificatif' => $numeroJustificatif,
            'chemin_fichier' => 'justificatifs/' . $numeroJustificatif . '.pdf',
            'nom_fichier' => 'Justificatif_' . $numeroJustificatif . '.pdf',
            'genere_at' => $rdv->updated_at // Utiliser la date de mise à jour du RDV
        ]);
    }
}

// Utilisation de la commande :
// php artisan rdv:process-cabinet-payments --dry-run (pour tester)
// php artisan rdv:process-cabinet-payments --force (pour exécuter sans confirmation)
// php artisan rdv:process-cabinet-payments (pour exécuter avec confirmation)
