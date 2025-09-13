<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Models\Justificatif;
use App\Models\Medecin;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Support\Str;

class RendezVousSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('📅 Création de rendez-vous avec des motifs sénégalais...');

        $medecins = Medecin::with('user', 'specialite')->get();
        $patients = Patient::with('user')->get();

        if ($medecins->isEmpty() || $patients->isEmpty()) {
            $this->command->error('❌ Veuillez d\'abord exécuter les seeders des médecins et patients.');
            return;
        }

        // Créer des RDV sur les 6 derniers mois
        $nombreRdv = 80;
        $rdvCrees = 0;

        for ($i = 0; $i < $nombreRdv; $i++) {
            $medecin = $medecins->random();
            $patient = $patients->random();

            // Date aléatoire dans les 6 derniers mois
            $dateRdv = Carbon::now()->subDays(rand(1, 180));

            // Ajuster l'heure selon les horaires du médecin
            $heureDebut = 9; // Par défaut 9h
            $heureFin = 17;  // Par défaut 17h

            if ($medecin->horaires_travail) {
                $jourSemaine = strtolower($dateRdv->locale('en')->dayName);
                if (isset($medecin->horaires_travail[$jourSemaine])) {
                    $horaires = $medecin->horaires_travail[$jourSemaine];
                    $heureDebut = (int) substr($horaires['debut'] ?? '09:00', 0, 2);
                    $heureFin = (int) substr($horaires['fin'] ?? '17:00', 0, 2);
                }
            }

            $dateRdv->setHour(rand($heureDebut, min($heureFin - 1, 17)))->setMinute(rand(0, 1) ? 0 : 30);

            // Éviter les doublons de créneaux pour le même médecin
            $existant = RendezVous::where('medecin_id', $medecin->id)
                ->where('date_heure', $dateRdv)
                ->exists();

            if ($existant) {
                continue; // Passer à l'itération suivante
            }

            $motif = $this->getMotifParSpecialite($medecin->specialite->nom);
            $statut = $this->getStatutSelonDate($dateRdv);
            $typePaiement = $this->getTypePaiementSelonSpecialite($medecin->specialite->nom);

            $rdv = RendezVous::create([
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_heure' => $dateRdv,
                'duree' => $medecin->duree_consultation ?? 30,
                'motif' => $motif,
                'statut' => $statut,
                'type_paiement' => $typePaiement,
                'montant' => $medecin->prix_consultation,
                'reference' => 'RDV-' . strtoupper(Str::random(8)),
                'confirme_at' => in_array($statut, ['confirme', 'termine']) ? $dateRdv->subHours(rand(1, 48)) : null,
                'annule_at' => $statut === 'annule' ? $dateRdv->subHours(rand(1, 24)) : null,
                'notes_medecin' => $statut === 'termine' ? $this->getNoteMedecin($motif) : null
            ]);

            // Gérer les paiements
            $this->creerPaiement($rdv, $dateRdv, $patient);

            // Créer justificatif pour RDV terminés
            if ($statut === 'termine' && rand(1, 100) <= 70) { // 70% des RDV terminés ont un justificatif
                $this->creerJustificatif($rdv, $dateRdv);
            }

            $rdvCrees++;
        }

        $this->command->info("✅ {$rdvCrees} rendez-vous créés avec succès !");
        $this->afficherStatistiques();
    }

    private function getMotifParSpecialite($specialite)
    {
        $motifs = [
            'Médecine Générale' => [
                'Consultation de routine',
                'Fièvre et maux de tête',
                'Douleurs abdominales',
                'Fatigue générale',
                'Contrôle tension artérielle',
                'Toux et rhume',
                'Bilan de santé annuel',
                'Douleurs articulaires',
                'Troubles digestifs',
                'Consultation préventive'
            ],
            'Cardiologie' => [
                'Contrôle hypertension artérielle',
                'Douleurs thoraciques',
                'Palpitations cardiaques',
                'Essoufflement à l\'effort',
                'Suivi post-infarctus',
                'Bilan cardiovasculaire',
                'Consultation préventive cardiaque',
                'Arythmie cardiaque',
                'Insuffisance cardiaque',
                'Contrôle pacemaker'
            ],
            'Pédiatrie' => [
                'Vaccination enfant',
                'Consultation nourrisson',
                'Fièvre chez l\'enfant',
                'Troubles de croissance',
                'Diarrhée infantile',
                'Toux persistante enfant',
                'Contrôle développement',
                'Éruption cutanée enfant',
                'Troubles du sommeil enfant',
                'Malnutrition infantile'
            ],
            'Gynécologie' => [
                'Suivi de grossesse',
                'Consultation post-natale',
                'Troubles menstruels',
                'Planning familial',
                'Infection génitale',
                'Contrôle gynécologique',
                'Consultation prénatale',
                'Douleurs pelviennes',
                'Ménopause',
                'Contraception'
            ],
            'Dermatologie' => [
                'Éruption cutanée',
                'Mycose cutanée',
                'Acné juvénile',
                'Taches pigmentaires',
                'Démangeaisons',
                'Infection cutanée',
                'Consultation esthétique',
                'Psoriasis',
                'Eczéma tropical',
                'Brûlure solaire'
            ],
            'Ophtalmologie' => [
                'Contrôle de vue',
                'Troubles de vision',
                'Prescription lunettes',
                'Infection oculaire',
                'Glaucome suivi',
                'Cataracte consultation',
                'Douleurs oculaires',
                'Sécheresse oculaire',
                'Consultation préventive vue',
                'Correction myopie'
            ],
            'ORL' => [
                'Otite chronique',
                'Troubles auditifs',
                'Sinusite aigüe',
                'Angine récidivante',
                'Troubles de l\'équilibre',
                'Consultation auditive',
                'Pharyngite chronique',
                'Acouphènes',
                'Polypes nasaux',
                'Ronflements'
            ]
        ];

        $motifSpecialite = $motifs[$specialite] ?? $motifs['Médecine Générale'];
        return $motifSpecialite[array_rand($motifSpecialite)];
    }

    private function getStatutSelonDate($dateRdv)
    {
        $maintenant = Carbon::now();

        if ($dateRdv->isFuture()) {
            // RDV futurs : 70% confirmés, 30% en attente
            return rand(1, 100) <= 70 ? 'confirme' : 'en_attente';
        } elseif ($dateRdv->diffInDays($maintenant) <= 7) {
            // RDV de la semaine passée : 80% terminés, 15% confirmés, 5% annulés
            $rand = rand(1, 100);
            if ($rand <= 80) return 'termine';
            if ($rand <= 95) return 'confirme';
            return 'annule';
        } else {
            // RDV plus anciens : 85% terminés, 10% annulés, 5% confirmés
            $rand = rand(1, 100);
            if ($rand <= 85) return 'termine';
            if ($rand <= 95) return 'annule';
            return 'confirme';
        }
    }

    private function getTypePaiementSelonSpecialite($specialite)
    {
        // Spécialités chères : plus de paiements en ligne
        $specialitesCheres = ['Cardiologie', 'Neurologie', 'Ophtalmologie', 'Gynécologie'];

        if (in_array($specialite, $specialitesCheres)) {
            return rand(1, 100) <= 60 ? 'en_ligne' : 'au_cabinet'; // 60% en ligne
        } else {
            return rand(1, 100) <= 40 ? 'en_ligne' : 'au_cabinet'; // 40% en ligne
        }
    }

    private function getNoteMedecin($motif)
    {
        $notes = [
            'Patient en bonne santé générale. Contrôle recommandé dans 6 mois.',
            'Traitement prescrit. Amélioration attendue sous 7 jours.',
            'Examens complémentaires recommandés. Revoir dans 15 jours.',
            'Évolution favorable. Continuer le traitement en cours.',
            'Patient coopératif. Éducation thérapeutique effectuée.',
            'Consultation satisfaisante. Suivi selon protocole.',
            'Recommandations diététiques données. Revoir dans 1 mois.',
            'Prescription médicamenteuse adaptée. Surveillance nécessaire.',
            'Bonne observance du traitement. Encourager le patient.',
            'Orientation vers spécialiste si pas d\'amélioration.'
        ];

        return $notes[array_rand($notes)];
    }

    private function creerPaiement($rdv, $dateRdv, $patient)
    {
        if ($rdv->type_paiement === 'en_ligne') {
            // Paiements en ligne
            $statutPaiement = $this->getStatutPaiementEnLigne($rdv->statut);

            $paiement = Paiement::create([
                'rendez_vous_id' => $rdv->id,
                'patient_id' => $patient->id,
                'montant' => $rdv->montant,
                'methode' => 'stripe',
                'statut' => $statutPaiement,
                'transaction_id' => 'pi_' . strtoupper(Str::random(16)),
                'paye_at' => $statutPaiement === 'reussi' ? $dateRdv->subMinutes(rand(15, 120)) : null,
                'donnees_paiement' => [
                    'currency' => 'xof',
                    'description' => "Consultation {$rdv->reference}",
                    'metadata' => [
                        'rdv_id' => $rdv->id,
                        'patient_nom' => $patient->user->nom_complet
                    ]
                ]
            ]);

            // Mettre à jour le statut de paiement du RDV
            if ($statutPaiement === 'reussi') {
                $rdv->update(['statut_paiement' => 'paye']);
            }
        } else {
            // Paiements au cabinet
            if (in_array($rdv->statut, ['termine', 'confirme'])) {
                // 90% des RDV terminés/confirmés sont payés au cabinet
                if (rand(1, 100) <= 90) {
                    $rdv->update(['statut_paiement' => 'paye']);
                }
            }
        }
    }

    private function getStatutPaiementEnLigne($statutRdv)
    {
        switch ($statutRdv) {
            case 'termine':
            case 'confirme':
                return rand(1, 100) <= 95 ? 'reussi' : 'echoue'; // 95% de réussite
            case 'en_attente':
                return rand(1, 100) <= 60 ? 'reussi' : 'en_attente'; // 60% payés en avance
            case 'annule':
                return rand(1, 100) <= 30 ? 'reussi' : 'echoue'; // Certains avaient payé avant annulation
            default:
                return 'en_attente';
        }
    }

    private function creerJustificatif($rdv, $dateRdv)
    {
        Justificatif::create([
            'rendez_vous_id' => $rdv->id,
            'numero_justificatif' => 'JUST-' . strtoupper(Str::random(10)),
            'chemin_fichier' => "justificatifs/just_{$rdv->id}_{$rdv->reference}.pdf",
            'nom_fichier' => "justificatif_{$rdv->reference}.pdf",
            'qr_code' => base64_encode(json_encode([
                'rdv_reference' => $rdv->reference,
                'patient' => $rdv->patient->user->nom_complet,
                'medecin' => $rdv->medecin->user->nom_complet,
                'date' => $dateRdv->format('d/m/Y H:i')
            ])),
            'envoye_email' => rand(1, 100) <= 60, // 60% envoyés par email
            'genere_at' => $dateRdv->addHours(rand(1, 24))
        ]);
    }

    private function afficherStatistiques()
    {
        $totalRdv = RendezVous::count();
        $parStatut = RendezVous::selectRaw('statut, COUNT(*) as count')
            ->groupBy('statut')
            ->pluck('count', 'statut')
            ->toArray();

        $totalPaiements = Paiement::count();
        $revenus = Paiement::where('statut', 'reussi')->sum('montant');

        $this->command->info("\n📊 Statistiques des rendez-vous :");
        $this->command->line("   • Total RDV : {$totalRdv}");
        foreach ($parStatut as $statut => $count) {
            $this->command->line("   • {$statut} : {$count}");
        }
        $this->command->line("   • Paiements créés : {$totalPaiements}");
        $this->command->line("   • Revenus générés : " . number_format($revenus, 0, ',', ' ') . " FCFA");
    }
}
