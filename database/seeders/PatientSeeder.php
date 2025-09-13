<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Patient;
use Carbon\Carbon;

class PatientSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('🏥 Création des profils patients sénégalais...');

        // IMPORTANT: Créer d'abord le profil patient pour l'utilisateur existant
        $patientUser = User::where('email', 'aminata.ndiaye@email.sn')->first();
        if ($patientUser && !$patientUser->patient) {
            Patient::create([
                'user_id' => $patientUser->id,
                'date_naissance' => Carbon::parse('1992-08-15'),
                'sexe' => 'F',
                'profession' => 'Enseignante',
                'mutuelle' => 'IPRES',
                'numero_securite_sociale' => '2921508150001'
            ]);
        }

        // Patients supplémentaires avec noms sénégalais
        $patients = [
            [
                'user' => [
                    'nom' => 'Gueye',
                    'prenom' => 'Marieme Soda',
                    'email' => 'marieme.gueye@gmail.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 111 22 33',
                    'adresse' => 'Sacré-Cœur 3, VDN, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1988-04-12'),
                    'sexe' => 'F',
                    'profession' => 'Infirmière',
                    'mutuelle' => 'CSS',
                    'numero_securite_sociale' => '2881204120002'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Diouf',
                    'prenom' => 'Amadou Tidiane',
                    'email' => 'amadou.diouf@hotmail.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 222 33 44',
                    'adresse' => 'Mermoz Pyrotechnie, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1985-11-28'),
                    'sexe' => 'M',
                    'profession' => 'Ingénieur Informatique',
                    'mutuelle' => 'IPRESS',
                    'antecedents_medicaux' => 'Hypertension artérielle',
                    'numero_securite_sociale' => '1851128280003'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Thiam',
                    'prenom' => 'Coumba Ndoffène',
                    'email' => 'coumba.thiam@yahoo.fr',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 333 44 55',
                    'adresse' => 'Almadies, Route de Ngor, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1995-06-18'),
                    'sexe' => 'F',
                    'profession' => 'Journaliste',
                    'allergies' => 'Arachides, Pénicilline',
                    'mutuelle' => 'IPRES',
                    'numero_securite_sociale' => '2951806180004'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Sow',
                    'prenom' => 'Modou Lamine',
                    'email' => 'modou.sow@orange.sn',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 444 55 66',
                    'adresse' => 'Ouakam, Cité Assemblée, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1990-01-05'),
                    'sexe' => 'M',
                    'profession' => 'Banquier',
                    'mutuelle' => 'CSS',
                    'numero_securite_sociale' => '1900105050005'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Ndour',
                    'prenom' => 'Astou Samb',
                    'email' => 'astou.ndour@gmail.com',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 555 66 77',
                    'adresse' => 'Yoff Layenne, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1987-09-14'),
                    'sexe' => 'F',
                    'profession' => 'Sage-femme',
                    'mutuelle' => 'IPRESS',
                    'antecedents_medicaux' => 'Diabète gestationnel',
                    'numero_securite_sociale' => '2870914140006'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Cissé',
                    'prenom' => 'Papa Alioune',
                    'email' => 'papa.cisse@free.sn',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 666 77 88',
                    'adresse' => 'Grand Yoff, Arafat, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1993-12-03'),
                    'sexe' => 'M',
                    'profession' => 'Commerçant',
                    'mutuelle' => 'CSS',
                    'numero_securite_sociale' => '1931203030007'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Wade',
                    'prenom' => 'Dieynaba Mbodj',
                    'email' => 'dieynaba.wade@sonatel.sn',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 777 88 99',
                    'adresse' => 'Pikine Icotaf, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1989-07-22'),
                    'sexe' => 'F',
                    'profession' => 'Secrétaire de Direction',
                    'mutuelle' => 'IPRES',
                    'allergies' => 'Fruits de mer',
                    'numero_securite_sociale' => '2890722220008'
                ]
            ],
            [
                'user' => [
                    'nom' => 'Faye',
                    'prenom' => 'Abdou Karim',
                    'email' => 'abdou.faye@ucad.edu.sn',
                    'password' => bcrypt('password123'),
                    'telephone' => '+221 77 888 99 00',
                    'adresse' => 'Sicap Liberté, Dakar',
                    'role' => 'patient',
                    'email_verified_at' => now()
                ],
                'patient' => [
                    'date_naissance' => Carbon::parse('1991-03-16'),
                    'sexe' => 'M',
                    'profession' => 'Enseignant-Chercheur',
                    'mutuelle' => 'IPRESS',
                    'antecedents_medicaux' => 'Asthme léger',
                    'numero_securite_sociale' => '1910316160009'
                ]
            ]
        ];

        foreach ($patients as $data) {
            $user = User::create($data['user']);
            Patient::create(array_merge($data['patient'], ['user_id' => $user->id]));
        }

        $this->command->info('✅ Profils patients sénégalais créés avec succès !');
    }
}
