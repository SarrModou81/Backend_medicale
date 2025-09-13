<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('🌍 Création des utilisateurs avec des noms sénégalais...');

        // Créer un administrateur principal
        User::create([
            'nom' => 'Diop',
            'prenom' => 'Mamadou Lamine',
            'email' => 'admin@medical.sn',
            'password' => Hash::make('admin123'),
            'telephone' => '+221 77 123 45 67',
            'adresse' => 'Avenue Léopold Sédar Senghor, Plateau, Dakar',
            'role' => 'admin',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);

        // Créer un patient de test
        User::create([
            'nom' => 'Ndiaye',
            'prenom' => 'Aminata',
            'email' => 'aminata.ndiaye@email.sn',
            'password' => Hash::make('patient123'),
            'telephone' => '+221 77 234 56 78',
            'adresse' => 'Cité Keur Gorgui, Médina, Dakar',
            'role' => 'patient',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);

        // Créer un médecin de test
        User::create([
            'nom' => 'Ba',
            'prenom' => 'Dr. Ousmane',
            'email' => 'dr.ousmane.ba@medical.sn',
            'password' => Hash::make('medecin123'),
            'telephone' => '+221 77 345 67 89',
            'adresse' => 'Route de Fann, Fann Résidence, Dakar',
            'role' => 'medecin',
            'statut' => 'actif',
            'email_verified_at' => now()
        ]);

        // Utilisateurs supplémentaires pour tests
        $utilisateurs = [
            [
                'nom' => 'Fall',
                'prenom' => 'Fatou Bintou',
                'email' => 'fatou.fall@email.sn',
                'role' => 'patient',
                'telephone' => '+221 77 456 78 90',
                'adresse' => 'HLM Grand Yoff, Dakar'
            ],
            [
                'nom' => 'Sarr',
                'prenom' => 'Cheikh Ahmadou',
                'email' => 'cheikh.sarr@email.sn',
                'role' => 'patient',
                'telephone' => '+221 77 567 89 01',
                'adresse' => 'Parcelles Assainies Unité 10, Dakar'
            ],
            [
                'nom' => 'Mbaye',
                'prenom' => 'Aissatou',
                'email' => 'aissatou.mbaye@email.sn',
                'role' => 'patient',
                'telephone' => '+221 77 678 90 12',
                'adresse' => 'Liberté 6 Extension, Dakar'
            ],
            [
                'nom' => 'Kane',
                'prenom' => 'Ibrahima Khalil',
                'email' => 'ibrahima.kane@email.sn',
                'role' => 'patient',
                'telephone' => '+221 77 789 01 23',
                'adresse' => 'Point E, Rue 6, Dakar'
            ]
        ];

        foreach ($utilisateurs as $userData) {
            User::create([
                'nom' => $userData['nom'],
                'prenom' => $userData['prenom'],
                'email' => $userData['email'],
                'password' => Hash::make('password123'),
                'telephone' => $userData['telephone'],
                'adresse' => $userData['adresse'],
                'role' => $userData['role'],
                'statut' => 'actif',
                'email_verified_at' => now()
            ]);
        }

        $this->command->info('✅ Utilisateurs sénégalais créés avec succès !');
    }
}
