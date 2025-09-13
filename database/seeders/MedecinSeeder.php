<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Medecin;
use App\Models\Specialite;

class MedecinSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('⚕️ Création des profils médecins sénégalais...');

        $specialites = Specialite::all();

        if ($specialites->isEmpty()) {
            $this->command->error('❌ Aucune spécialité trouvée. Exécutez d\'abord SpecialiteSeeder.');
            return;
        }

        // IMPORTANT: Créer d'abord le profil médecin pour l'utilisateur existant
        $medecinUser = User::where('email', 'dr.ousmane.ba@medical.sn')->first();
        if ($medecinUser && !$medecinUser->medecin) {
            Medecin::create([
                'user_id' => $medecinUser->id,
                'specialite_id' => $specialites->where('nom', 'Médecine Générale')->first()->id,
                'numero_ordre' => 'SN2024001',
                'diplomes' => 'Doctorat en Médecine - UCAD, Dakar',
                'experience_annees' => 8,
                'prix_consultation' => 25000,
                'duree_consultation' => 30,
                'accepte_paiement_ligne' => true,
                'disponible' => true,
                'horaires_travail' => [
                    'lundi' => ['debut' => '09:00', 'fin' => '17:00'],
                    'mardi' => ['debut' => '09:00', 'fin' => '17:00'],
                    'mercredi' => ['debut' => '09:00', 'fin' => '17:00'],
                    'jeudi' => ['debut' => '09:00', 'fin' => '17:00'],
                    'vendredi' => ['debut' => '09:00', 'fin' => '17:00']
                ]
            ]);
        }

        $medecins = [
            [
                'user' => [
                    'nom' => 'Diop',
                    'prenom' => 'Dr. Mamadou Moustapha',
                    'email' => 'dr.mamadou.diop@hopital.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 101 01 01',
                    'adresse' => 'Plateau, Avenue Roume, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Cardiologie')->first()?->id,
                    'numero_ordre' => 'SN2019234',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Cardiologie - CHU Aristide Le Dantec, Formation complémentaire - Hôpital Henri Mondor, Paris',
                    'experience_annees' => 18,
                    'presentation' => 'Cardiologue Senior avec une expérience approfondie dans le traitement des maladies cardiovasculaires. Spécialisé dans l\'échocardiographie et l\'électrocardiographie.',
                    'cabinet_nom' => 'Centre Cardiologique de Dakar',
                    'cabinet_adresse' => 'Avenue Léopold Sédar Senghor, Plateau, Dakar',
                    'prix_consultation' => 50000,
                    'duree_consultation' => 45,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'mardi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'mercredi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'jeudi' => ['debut' => '08:00', 'fin' => '16:00'],
                        'vendredi' => ['debut' => '08:00', 'fin' => '16:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Ndiaye',
                    'prenom' => 'Dr. Awa Bineta',
                    'email' => 'dr.awa.ndiaye@clinique.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 202 02 02',
                    'adresse' => 'Mermoz, Sacré-Cœur, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Pédiatrie')->first()?->id,
                    'numero_ordre' => 'SN2020156',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Pédiatrie - Hôpital d\'Enfants Albert Royer, Formation en Néonatologie - CHU Robert Debré, Paris',
                    'experience_annees' => 12,
                    'presentation' => 'Pédiatre passionnée par la santé des enfants. Experte en néonatologie et vaccination. Approche bienveillante et rassurante pour les enfants et leurs parents.',
                    'cabinet_nom' => 'Clinique Pédiatrique Sénégal',
                    'cabinet_adresse' => 'Route de Mermoz, Sacré-Cœur 3, Dakar',
                    'prix_consultation' => 35000,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mercredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'samedi' => ['debut' => '09:00', 'fin' => '13:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Fall',
                    'prenom' => 'Dr. Cheikh Tidiane',
                    'email' => 'dr.cheikh.fall@medical.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 303 03 03',
                    'adresse' => 'Fann Résidence, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Médecine Générale')->first()?->id,
                    'numero_ordre' => 'SN2021098',
                    'diplomes' => 'Doctorat en Médecine Générale - UCAD, Formation en Médecine Familiale',
                    'experience_annees' => 7,
                    'presentation' => 'Médecin généraliste dévoué, spécialisé dans la médecine familiale. Prise en charge globale du patient dans un environnement chaleureux.',
                    'cabinet_nom' => 'Cabinet Médical Fann',
                    'cabinet_adresse' => 'Fann Résidence, Route de Fann, Dakar',
                    'prix_consultation' => 25000,
                    'duree_consultation' => 20,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '08:30', 'fin' => '18:00'],
                        'mardi' => ['debut' => '08:30', 'fin' => '18:00'],
                        'mercredi' => ['debut' => '08:30', 'fin' => '18:00'],
                        'jeudi' => ['debut' => '08:30', 'fin' => '18:00'],
                        'vendredi' => ['debut' => '08:30', 'fin' => '18:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Kane',
                    'prenom' => 'Dr. Mariama Binta',
                    'email' => 'dr.mariama.kane@gyneco.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 404 04 04',
                    'adresse' => 'Almadies, Route de Ngor, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Gynécologie')->first()?->id,
                    'numero_ordre' => 'SN2018147',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Gynécologie-Obstétrique - Hôpital Principal de Dakar, Formation en Échographie Obstétricale',
                    'experience_annees' => 15,
                    'presentation' => 'Gynécologue-obstétricienne expérimentée. Spécialisée dans le suivi de grossesse, accouchement et santé reproductive féminine. Approche empathique et professionnelle.',
                    'cabinet_nom' => 'Centre de Santé Féminine Almadies',
                    'cabinet_adresse' => 'Route des Almadies, VDN, Dakar',
                    'prix_consultation' => 45000,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mercredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'samedi' => ['debut' => '09:00', 'fin' => '14:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Sarr',
                    'prenom' => 'Dr. Alioune Badara',
                    'email' => 'dr.alioune.sarr@ophtalmologie.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 505 05 05',
                    'adresse' => 'Point E, Rue 6, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Ophtalmologie')->first()?->id,
                    'numero_ordre' => 'SN2020089',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Ophtalmologie - Hôpital Principal de Dakar, Formation en Chirurgie de la Cataracte',
                    'experience_annees' => 9,
                    'presentation' => 'Ophtalmologue spécialisé dans les troubles de la vision et la chirurgie oculaire. Expert en chirurgie de la cataracte et traitement du glaucome.',
                    'cabinet_nom' => 'Centre d\'Ophtalmologie Point E',
                    'cabinet_adresse' => 'Point E, Rue 6 x Rue A, Dakar',
                    'prix_consultation' => 40000,
                    'duree_consultation' => 25,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '08:00', 'fin' => '17:00'],
                        'mardi' => ['debut' => '08:00', 'fin' => '17:00'],
                        'mercredi' => ['debut' => '08:00', 'fin' => '17:00'],
                        'jeudi' => ['debut' => '08:00', 'fin' => '17:00'],
                        'vendredi' => ['debut' => '08:00', 'fin' => '17:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Mbaye',
                    'prenom' => 'Dr. Khadija Awa',
                    'email' => 'dr.khadija.mbaye@dermato.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 606 06 06',
                    'adresse' => 'Liberté 6, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Dermatologie')->first()?->id,
                    'numero_ordre' => 'SN2019203',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Dermatologie - CHU Aristide Le Dantec, Formation en Dermatologie Esthétique',
                    'experience_annees' => 11,
                    'presentation' => 'Dermatologue spécialisée dans les maladies de la peau, dermatologie esthétique et traitement des affections cutanées tropicales.',
                    'cabinet_nom' => 'Cabinet de Dermatologie Liberté',
                    'cabinet_adresse' => 'Liberté 6 Extension, Dakar',
                    'prix_consultation' => 38000,
                    'duree_consultation' => 20,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'mercredi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '17:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '17:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Sow',
                    'prenom' => 'Dr. Moussa Ahmadou',
                    'email' => 'dr.moussa.sow@orl.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 707 07 07',
                    'adresse' => 'Ouakam, Cité Keur Gorgui, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'ORL')->first()?->id,
                    'numero_ordre' => 'SN2022045',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation ORL - Hôpital Principal de Dakar',
                    'experience_annees' => 6,
                    'presentation' => 'Médecin ORL spécialisé dans les troubles de l\'oreille, du nez et de la gorge. Expert en audiométrie et chirurgie ORL.',
                    'cabinet_nom' => 'Cabinet ORL Ouakam',
                    'cabinet_adresse' => 'Ouakam, Route de l\'Aéroport, Dakar',
                    'prix_consultation' => 35000,
                    'duree_consultation' => 30,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '09:00', 'fin' => '16:00'],
                        'mardi' => ['debut' => '09:00', 'fin' => '16:00'],
                        'mercredi' => ['debut' => '09:00', 'fin' => '16:00'],
                        'jeudi' => ['debut' => '09:00', 'fin' => '16:00'],
                        'vendredi' => ['debut' => '09:00', 'fin' => '16:00']
                    ]
                ]
            ],
            [
                'user' => [
                    'nom' => 'Diouf',
                    'prenom' => 'Dr. Aminata Touré',
                    'email' => 'dr.aminata.diouf@neuro.sn',
                    'password' => bcrypt('medecin123'),
                    'telephone' => '+221 77 808 08 08',
                    'adresse' => 'Yoff, Cité Assemblée, Dakar',
                    'role' => 'medecin',
                    'email_verified_at' => now()
                ],
                'medecin' => [
                    'specialite_id' => $specialites->where('nom', 'Neurologie')->first()?->id,
                    'numero_ordre' => 'SN2017167',
                    'diplomes' => 'Doctorat en Médecine - UCAD, Spécialisation Neurologie - CHU Fann, Formation en Neurophysiologie - Hôpital de la Pitié-Salpêtrière, Paris',
                    'experience_annees' => 14,
                    'presentation' => 'Neurologue experte dans le diagnostic et traitement des maladies du système nerveux. Spécialisée en épilepsie et troubles du mouvement.',
                    'cabinet_nom' => 'Centre de Neurologie de Dakar',
                    'cabinet_adresse' => 'Yoff, Cité Assemblée, Dakar',
                    'prix_consultation' => 55000,
                    'duree_consultation' => 45,
                    'accepte_paiement_ligne' => true,
                    'horaires_travail' => [
                        'lundi' => ['debut' => '08:30', 'fin' => '16:30'],
                        'mardi' => ['debut' => '08:30', 'fin' => '16:30'],
                        'mercredi' => ['debut' => '08:30', 'fin' => '16:30'],
                        'jeudi' => ['debut' => '08:30', 'fin' => '16:30'],
                        'vendredi' => ['debut' => '08:30', 'fin' => '16:30']
                    ]
                ]
            ]
        ];

        foreach ($medecins as $data) {
            $user = User::create($data['user']);
            Medecin::create(array_merge($data['medecin'], ['user_id' => $user->id]));
        }

        $this->command->info('✅ Profils médecins sénégalais créés avec succès !');
    }
}
