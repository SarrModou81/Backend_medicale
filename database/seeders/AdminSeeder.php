<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\RendezVous;
use App\Models\Paiement;
use App\Models\Justificatif;
use Carbon\Carbon;

class AdminSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('🔧 Création des données de test administratives...');

        // 1. Créer des admins supplémentaires
        $this->createAdmins();

        // 2. Créer des données de test récentes
        $this->createTestData();

        // 3. Créer des statistiques réalistes
        $this->createStatisticsData();

        $this->command->info('✅ Données admin sénégalaises créées avec succès !');
    }

    private function createAdmins()
    {
        // Admin principal déjà créé dans UserSeeder
        // Ajouter un super admin
        User::firstOrCreate([
            'email' => 'superadmin@sante.gouv.sn'
        ], [
            'nom' => 'Sy',
            'prenom' => 'Ousmane Sonko',
            'password' => Hash::make('superadmin123'),
            'telephone' => '+221 77 000 00 01',
            'adresse' => 'Ministère de la Santé, Building Administratif, Dakar',
            'role' => 'admin',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);

        // Admin de support technique
        User::firstOrCreate([
            'email' => 'support@medplatform.sn'
        ], [
            'nom' => 'Ndao',
            'prenom' => 'Fatou Kiné',
            'password' => Hash::make('support123'),
            'telephone' => '+221 77 000 00 02',
            'adresse' => 'Centre Technique, Plateau, Dakar',
            'role' => 'admin',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);

        // Admin de région (Thiès)
        User::firstOrCreate([
            'email' => 'admin.thies@sante.gouv.sn'
        ], [
            'nom' => 'Cissé',
            'prenom' => 'Abdoulaye Makhtar',
            'password' => Hash::make('admin123'),
            'telephone' => '+221 77 000 00 03',
            'adresse' => 'Direction Régionale de la Santé, Thiès',
            'role' => 'admin',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);

        // Admin de région (Saint-Louis)
        User::firstOrCreate([
            'email' => 'admin.stlouis@sante.gouv.sn'
        ], [
            'nom' => 'Samb',
            'prenom' => 'Rokhaya Diouma',
            'password' => Hash::make('admin123'),
            'telephone' => '+221 77 000 00 04',
            'adresse' => 'Direction Régionale de la Santé, Saint-Louis',
            'role' => 'admin',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);
    }

    private function createTestData()
    {
        // Créer des RDV étalés sur les derniers mois
        $medecins = \App\Models\Medecin::with('user')->get();
        $patients = \App\Models\Patient::with('user')->get();

        if ($medecins->isEmpty() || $patients->isEmpty()) {
            $this->command->warn('⚠️ Pas de médecins ou patients trouvés, création des RDV ignorée');
            return;
        }

        // RDV des 3 derniers mois avec des motifs sénégalais typiques
        for ($i = 0; $i < 60; $i++) {
            $medecin = $medecins->random();
            $patient = $patients->random();

            $dateRdv = Carbon::now()->subDays(rand(1, 90))->setHour(rand(8, 17))->setMinute(0);

            $rdv = RendezVous::create([
                'patient_id' => $patient->id,
                'medecin_id' => $medecin->id,
                'date_heure' => $dateRdv,
                'duree' => $medecin->duree_consultation,
                'motif' => $this->getRandomMotifSenegalais(),
                'statut' => $this->getRandomStatut(),
                'type_paiement' => rand(0, 1) ? 'en_ligne' : 'au_cabinet',
                'montant' => $medecin->prix_consultation,
                'reference' => 'RDV-' . strtoupper(\Str::random(8))
            ]);

            // Créer paiement si c'est en ligne
            if ($rdv->type_paiement === 'en_ligne') {
                $statutPaiement = $this->getRandomPaymentStatus();

                $paiement = Paiement::create([
                    'rendez_vous_id' => $rdv->id,
                    'patient_id' => $patient->id,
                    'montant' => $rdv->montant,
                    'methode' => 'stripe',
                    'statut' => $statutPaiement,
                    'transaction_id' => 'pi_' . strtoupper(\Str::random(16)),
                    'paye_at' => $statutPaiement === 'reussi' ? $dateRdv->subMinutes(30) : null
                ]);

                // Mettre à jour le statut du RDV
                if ($statutPaiement === 'reussi') {
                    $rdv->update(['statut_paiement' => 'paye']);
                }
            } else {
                // Paiement au cabinet : 80% payés
                if (rand(1, 10) <= 8) {
                    $rdv->update(['statut_paiement' => 'paye']);
                }
            }

            // Créer justificatif si RDV terminé
            if ($rdv->statut === 'termine' && rand(0, 1)) {
                Justificatif::create([
                    'rendez_vous_id' => $rdv->id,
                    'numero_justificatif' => 'JUST-' . strtoupper(\Str::random(10)),
                    'chemin_fichier' => 'justificatifs/test_' . $rdv->id . '.pdf',
                    'nom_fichier' => "justificatif_{$rdv->reference}.pdf",
                    'qr_code' => 'QR_CODE_DATA',
                    'envoye_email' => rand(0, 1),
                    'genere_at' => $dateRdv->addHours(1)
                ]);
            }
        }

        $this->command->info("📅 {$i} rendez-vous de test créés avec motifs sénégalais");
    }

    private function createStatisticsData()
    {
        // Créer des utilisateurs répartis sur plusieurs mois avec noms sénégalais
        $nomsSenegalais = ['Diop', 'Ndiaye', 'Fall', 'Sarr', 'Ba', 'Sy', 'Mbaye', 'Kane', 'Gueye', 'Cisse', 'Sow', 'Diallo', 'Wade', 'Faye', 'Diouf', 'Thiam', 'Ndour', 'Seck', 'Dione', 'Ndao'];
        $prenomsFeminins = ['Aminata', 'Fatou', 'Awa', 'Marieme', 'Aissatou', 'Khadija', 'Astou', 'Dieynaba', 'Coumba', 'Ndeye', 'Rokhaya', 'Bineta', 'Adama', 'Ramatoulaye', 'Maimouna'];
        $prenomsMasculins = ['Moussa', 'Mamadou', 'Ousmane', 'Amadou', 'Ibrahima', 'Cheikh', 'Omar', 'Abdou', 'Alioune', 'Modou', 'Papa', 'Tidiane', 'Lamine', 'Babacar', 'Khalifa'];
        $quartiersDakar = ['Plateau', 'Médina', 'Fann', 'Point E', 'Mermoz', 'Almadies', 'Sacré-Cœur', 'Liberté', 'HLM', 'Parcelles Assainies', 'Grand Yoff', 'Ouakam', 'Ngor', 'Yoff', 'Pikine'];

        for ($i = 0; $i < 40; $i++) {
            $dateCreation = Carbon::now()->subDays(rand(1, 120));
            $role = rand(1, 10) <= 8 ? 'patient' : 'medecin'; // 80% patients, 20% médecins
            $sexe = rand(0, 1) ? 'M' : 'F';

            $nom = $nomsSenegalais[array_rand($nomsSenegalais)];
            $prenom = $sexe === 'F' ? $prenomsFeminins[array_rand($prenomsFeminins)] : $prenomsMasculins[array_rand($prenomsMasculins)];
            $quartier = $quartiersDakar[array_rand($quartiersDakar)];

            $user = User::create([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => strtolower($prenom . '.' . $nom . rand(100, 999) . '@email.sn'),
                'password' => Hash::make('password123'),
                'telephone' => '+221 77 ' . rand(100, 999) . ' ' . rand(10, 99) . ' ' . rand(10, 99),
                'adresse' => $quartier . ', Dakar',
                'role' => $role,
                'statut' => rand(0, 9) > 1 ? 'actif' : 'inactif', // 80% actifs
                'email_verified_at' => $dateCreation,
                'created_at' => $dateCreation,
                'updated_at' => $dateCreation
            ]);

            // Créer profil selon rôle
            if ($role === 'patient') {
                $professions = ['Enseignant', 'Commerçant', 'Infirmier', 'Chauffeur', 'Secrétaire', 'Étudiant', 'Artisan', 'Fonctionnaire', 'Agriculteur', 'Mécanicien'];
                $mutuelles = ['IPRES', 'CSS', 'IPRESS', 'Aucune'];

                \App\Models\Patient::create([
                    'user_id' => $user->id,
                    'date_naissance' => Carbon::now()->subYears(rand(18, 70))->subDays(rand(1, 365)),
                    'sexe' => $sexe,
                    'profession' => $professions[array_rand($professions)],
                    'mutuelle' => $mutuelles[array_rand($mutuelles)],
                    'numero_securite_sociale' => $this->generateNSS($sexe, $dateCreation)
                ]);
            } elseif ($role === 'medecin') {
                $specialites = \App\Models\Specialite::pluck('id');
                if ($specialites->isNotEmpty()) {
                    \App\Models\Medecin::create([
                        'user_id' => $user->id,
                        'specialite_id' => $specialites->random(),
                        'numero_ordre' => 'SN' . date('Y') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT),
                        'experience_annees' => rand(2, 25),
                        'prix_consultation' => rand(4, 12) * 5000, // Entre 20k et 60k par tranches de 5k
                        'duree_consultation' => collect([20, 30, 45, 60])->random(),
                        'accepte_paiement_ligne' => rand(0, 1),
                        'disponible' => rand(0, 4) > 0, // 80% disponibles
                        'cabinet_adresse' => $quartier . ', Dakar',
                        'horaires_travail' => $this->generateRandomSchedule()
                    ]);
                }
            }
        }

        $this->command->info("👥 40 utilisateurs statistiques sénégalais créés");
    }

    private function getRandomMotifSenegalais()
    {
        $motifs = [
            'Consultation de routine',
            'Maux de tête et fatigue',
            'Douleurs abdominales',
            'Problème de tension artérielle',
            'Contrôle diabète',
            'Douleurs articulaires',
            'Toux et rhume',
            'Suivi médical',
            'Vaccination',
            'Bilan de santé annuel',
            'Problème de vision',
            'Douleur thoracique',
            'Consultation préventive',
            'Suivi grossesse',
            'Contrôle post-opératoire',
            'Troubles digestifs',
            'Allergie cutanée',
            'Consultation pédiatrique',
            'Dépistage paludisme',
            'Consultation cardiologique'
        ];

        return $motifs[array_rand($motifs)];
    }

    private function getRandomStatut()
    {
        $statuts = [
            'termine' => 45,    // 45% terminés
            'confirme' => 25,   // 25% confirmés
            'en_attente' => 20, // 20% en attente
            'annule' => 10      // 10% annulés
        ];

        $rand = rand(1, 100);
        $cumul = 0;

        foreach ($statuts as $statut => $pourcentage) {
            $cumul += $pourcentage;
            if ($rand <= $cumul) {
                return $statut;
            }
        }

        return 'en_attente';
    }

    private function getRandomPaymentStatus()
    {
        $statuts = [
            'reussi' => 85,     // 85% réussis
            'en_attente' => 10, // 10% en attente
            'echoue' => 5       // 5% échoués
        ];

        $rand = rand(1, 100);
        $cumul = 0;

        foreach ($statuts as $statut => $pourcentage) {
            $cumul += $pourcentage;
            if ($rand <= $cumul) {
                return $statut;
            }
        }

        return 'reussi';
    }

    private function generateNSS($sexe, $dateNaissance)
    {
        $annee = $dateNaissance->format('y');
        $mois = $dateNaissance->format('m');
        $jour = $dateNaissance->format('d');
        $sexeCode = $sexe === 'M' ? '1' : '2';
        $numero = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

        return $sexeCode . $annee . $mois . $jour . $numero;
    }

    private function generateRandomSchedule()
    {
        $jours = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi'];
        $horaires = [];

        foreach ($jours as $jour) {
            if (rand(0, 1)) { // 50% de chance de travailler ce jour
                $debut = rand(8, 9) . ':' . (rand(0, 1) ? '00' : '30');
                $fin = rand(16, 18) . ':' . (rand(0, 1) ? '00' : '30');
                $horaires[$jour] = ['debut' => $debut, 'fin' => $fin];
            }
        }

        // Au moins 3 jours de travail
        if (count($horaires) < 3) {
            $horaires['lundi'] = ['debut' => '09:00', 'fin' => '17:00'];
            $horaires['mercredi'] = ['debut' => '09:00', 'fin' => '17:00'];
            $horaires['vendredi'] = ['debut' => '09:00', 'fin' => '17:00'];
        }

        return $horaires;
    }
}
