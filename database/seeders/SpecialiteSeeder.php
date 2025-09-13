<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Specialite;

class SpecialiteSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('🏥 Création des spécialités médicales...');

        $specialites = [
            [
                'nom' => 'Médecine Générale',
                'description' => 'Prise en charge globale des patients de tous âges. Première ligne de soins, prévention, dépistage et orientation vers les spécialistes. Traitement des pathologies courantes au Sénégal.',
                'prix_consultation' => 25000,
                'icone' => 'fa-user-md',
                'active' => true
            ],
            [
                'nom' => 'Cardiologie',
                'description' => 'Spécialité médicale dédiée au cœur et aux vaisseaux sanguins. Prise en charge de l\'hypertension artérielle, des cardiopathies et de l\'insuffisance cardiaque, fréquentes au Sénégal.',
                'prix_consultation' => 50000,
                'icone' => 'fa-heartbeat',
                'active' => true
            ],
            [
                'nom' => 'Dermatologie',
                'description' => 'Spécialité traitant les maladies de la peau adaptée au climat tropical. Prise en charge des dermatoses tropicales, mycoses, et problèmes cutanés liés au soleil.',
                'prix_consultation' => 38000,
                'icone' => 'fa-hand-paper',
                'active' => true
            ],
            [
                'nom' => 'Pédiatrie',
                'description' => 'Spécialité consacrée à la santé des enfants et adolescents. Vaccination, suivi de croissance, traitement de la malnutrition et des pathologies pédiatriques courantes.',
                'prix_consultation' => 30000,
                'icone' => 'fa-child',
                'active' => true
            ],
            [
                'nom' => 'Gynécologie',
                'description' => 'Spécialité dédiée à la santé reproductive féminine. Suivi de grossesse, planning familial, accouchement et traitement des pathologies gynécologiques.',
                'prix_consultation' => 45000,
                'icone' => 'fa-venus',
                'active' => true
            ],
            [
                'nom' => 'Ophtalmologie',
                'description' => 'Spécialité traitant les troubles et maladies de l\'œil. Prévention et traitement de la cécité, correction des troubles visuels et chirurgie oculaire.',
                'prix_consultation' => 40000,
                'icone' => 'fa-eye',
                'active' => true
            ],
            [
                'nom' => 'ORL',
                'description' => 'Oto-Rhino-Laryngologie. Spécialité chirurgicale de la tête et du cou. Traitement des infections ORL, troubles de l\'audition et pathologies des voies respiratoires supérieures.',
                'prix_consultation' => 35000,
                'icone' => 'fa-deaf',
                'active' => true
            ],
            [
                'nom' => 'Neurologie',
                'description' => 'Spécialité médicale étudiant les troubles du système nerveux. Prise en charge de l\'épilepsie, AVC, maux de tête chroniques et maladies neurodégénératives.',
                'prix_consultation' => 55000,
                'icone' => 'fa-brain',
                'active' => true
            ],
            [
                'nom' => 'Psychiatrie',
                'description' => 'Spécialité médicale dédiée aux troubles mentaux et du comportement. Approche culturellement adaptée des troubles psychiques dans le contexte sénégalais.',
                'prix_consultation' => 45000,
                'icone' => 'fa-head-side-virus',
                'active' => true
            ],
            [
                'nom' => 'Dentaire',
                'description' => 'Soins dentaires et chirurgie buccale. Prévention des caries, détartrage, extractions et prothèses dentaires. Sensibilisation à l\'hygiène bucco-dentaire.',
                'prix_consultation' => 20000,
                'icone' => 'fa-tooth',
                'active' => true
            ],
            [
                'nom' => 'Médecine Interne',
                'description' => 'Spécialité traitant les maladies des organes internes chez l\'adulte. Prise en charge du diabète, de l\'hypertension et des maladies infectieuses tropicales.',
                'prix_consultation' => 40000,
                'icone' => 'fa-stethoscope',
                'active' => true
            ],
            [
                'nom' => 'Orthopédie',
                'description' => 'Spécialité chirurgicale de l\'appareil locomoteur. Traitement des fractures, luxations, entorses et pathologies ostéo-articulaires courantes au Sénégal.',
                'prix_consultation' => 45000,
                'icone' => 'fa-bone',
                'active' => true
            ],
            [
                'nom' => 'Pneumologie',
                'description' => 'Spécialité des maladies respiratoires. Prise en charge de la tuberculose, asthme, BPCO et infections respiratoires dans le contexte tropical.',
                'prix_consultation' => 42000,
                'icone' => 'fa-lungs',
                'active' => true
            ],
            [
                'nom' => 'Gastro-entérologie',
                'description' => 'Spécialité des maladies digestives. Traitement des diarrhées, parasitoses intestinales, hépatites et troubles gastro-intestinaux fréquents au Sénégal.',
                'prix_consultation' => 48000,
                'icone' => 'fa-prescription-bottle',
                'active' => true
            ],
            [
                'nom' => 'Urologie',
                'description' => 'Spécialité chirurgicale de l\'appareil urinaire et génital masculin. Traitement des infections urinaires, calculs rénaux et pathologies prostatiques.',
                'prix_consultation' => 50000,
                'icone' => 'fa-kidneys',
                'active' => true
            ]
        ];

        foreach ($specialites as $specialite) {
            Specialite::updateOrCreate(
                ['nom' => $specialite['nom']],
                $specialite
            );
        }

        $this->command->info('✅ ' . count($specialites) . ' spécialités médicales créées/mises à jour !');
    }
}
