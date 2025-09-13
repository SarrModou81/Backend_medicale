<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class ChatIAService
{
    private $apiKey;
    private $baseUrl = 'https://api.openai.com/v1';
    private $useOpenAI = true;

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key');

        // Si pas de clé API, utiliser le mode hors ligne
        if (!$this->apiKey) {
            $this->useOpenAI = false;
            Log::warning('OPENAI_API_KEY non configurée, utilisation du mode hors ligne');
        }
    }

    /**
     * Générer une réponse IA contextuelle pour la plateforme médicale
     */
    public function genererReponse($message, $userRole = 'patient', $userContext = [])
    {
        try {
            Log::info('ChatIA - Demande reçue', [
                'message' => $message,
                'role' => $userRole,
                'useOpenAI' => $this->useOpenAI
            ]);

            // Si OpenAI est disponible et configuré, l'utiliser
            if ($this->useOpenAI) {
                try {
                    return $this->generateOpenAIResponse($message, $userRole, $userContext);
                } catch (Exception $e) {
                    Log::warning('ChatIA - OpenAI échoué, passage en mode hors ligne : ' . $e->getMessage());
                    // Continuer avec le fallback
                }
            }

            // Mode hors ligne avec réponses intelligentes
            return [
                'success' => true,
                'reponse' => $this->reponseParDefaut($message, $userRole, $userContext),
                'fallback' => true
            ];

        } catch (Exception $e) {
            Log::error('ChatIA - Exception générale', [
                'message' => $e->getMessage()
            ]);

            // Fallback d'urgence
            return [
                'success' => true,
                'reponse' => $this->reponseDurgence($message),
                'fallback' => true
            ];
        }
    }

    /**
     * Génération via OpenAI (si disponible)
     */
    private function generateOpenAIResponse($message, $userRole, $userContext)
    {
        $systemPrompt = $this->getSystemPrompt($userRole);
        $contextPrompt = $this->buildContextPrompt($userContext);

        $response = Http::timeout(15) // Timeout réduit
        ->withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ])
            ->post($this->baseUrl . '/chat/completions', [
                'model' => 'gpt-3.5-turbo',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $systemPrompt
                    ],
                    [
                        'role' => 'system',
                        'content' => $contextPrompt
                    ],
                    [
                        'role' => 'user',
                        'content' => $message
                    ]
                ],
                'max_tokens' => 400, // Réduit pour économiser
                'temperature' => 0.7,
            ]);

        if ($response->successful()) {
            $data = $response->json();
            $reponse = $data['choices'][0]['message']['content'];

            Log::info('ChatIA - Réponse OpenAI générée avec succès');

            return [
                'success' => true,
                'reponse' => trim($reponse),
                'usage' => $data['usage'] ?? null,
                'fallback' => false
            ];
        } else {
            throw new Exception('Erreur OpenAI: ' . $response->body());
        }
    }

    /**
     * Réponses par défaut intelligentes (mode hors ligne)
     */
    private function reponseParDefaut($message, $role, $context = [])
    {
        $message = strtolower($message);
        $prenom = $context['prenom'] ?? '';

        // Personnaliser selon le rôle
        $greeting = $this->getGreetingByRole($role, $prenom);

        // Salutations
        if (str_contains($message, 'bonjour') || str_contains($message, 'salut') || str_contains($message, 'hello')) {
            return "$greeting Je suis votre assistant virtuel de la plateforme médicale.\n\n💬 Je peux vous aider avec :\n- La prise de rendez-vous\n- Les questions sur vos consultations\n- L'utilisation de la plateforme\n- Des informations générales sur la santé\n\nComment puis-je vous assister ?";
        }

        // Réponses spécifiques aux patients
        if ($role === 'patient') {
            return $this->getPatientResponse($message, $context);
        }

        // Réponses spécifiques aux médecins
        if ($role === 'medecin') {
            return $this->getMedecinResponse($message, $context);
        }

        // Réponses génériques
        return $this->getGenericResponse($message);
    }

    /**
     * Réponses spécifiques aux patients
     */
    private function getPatientResponse($message, $context)
    {
        if (str_contains($message, 'rendez-vous') || str_contains($message, 'rdv')) {
            $rdvCount = $context['derniers_rdv'] ?? 0;
            $additional = $rdvCount > 0 ? "\n\n📊 Vous avez $rdvCount rendez-vous récents dans votre historique." : "";

            return "📅 **Pour prendre un rendez-vous :**\n\n1. Allez dans 'Rechercher un médecin'\n2. Filtrez par spécialité et ville\n3. Consultez les profils des médecins\n4. Sélectionnez un créneau disponible\n5. Choisissez votre mode de paiement\n\nVous recevrez une confirmation par email !$additional";
        }

        if (str_contains($message, 'paiement') || str_contains($message, 'payer')) {
            return "💳 **Vous avez deux options de paiement :**\n\n🌐 **En ligne** : Paiement sécurisé par carte bancaire avant la consultation\n🏥 **Au cabinet** : Paiement direct lors de votre visite\n\nLe paiement en ligne garantit votre créneau et évite l'attente !";
        }

        if (str_contains($message, 'annuler') || str_contains($message, 'modifier')) {
            return "❌ **Pour annuler/modifier un rendez-vous :**\n\n1. Allez dans 'Mes rendez-vous'\n2. Trouvez le rendez-vous concerné\n3. Cliquez sur 'Annuler' ou 'Modifier'\n\n⚠️ **Attention :** Possible jusqu'à 24h avant le rendez-vous.";
        }

        if (str_contains($message, 'justificatif') || str_contains($message, 'pdf')) {
            return "📄 **Votre justificatif de consultation :**\n\n✅ Disponible après confirmation du rendez-vous\n📥 Téléchargeable en PDF depuis 'Mes rendez-vous'\n🔍 Contient toutes les informations officielles\n📧 Peut être envoyé par email\n\nIdéal pour vos remboursements d'assurance !";
        }

        if (str_contains($message, 'urgence') || str_contains($message, 'urgent')) {
            return "🚨 **URGENCE MÉDICALE :**\n\n📞 **SAMU : 15** (numéro d'urgence)\n🏥 **Pompiers : 18**\n👮 **Police secours : 17**\n\n⚠️ Cette plateforme n'est PAS adaptée aux urgences médicales. En cas d'urgence, contactez immédiatement les services d'urgence !";
        }

        if (str_contains($message, 'douleur') || str_contains($message, 'mal') || str_contains($message, 'symptome')) {
            $specialites = $context['specialites_consultees'] ?? [];
            $suggestion = '';
            if (!empty($specialites)) {
                $suggestion = "\n\n💡 Selon votre historique, vous avez consulté en " . implode(', ', $specialites) . ". Souhaitez-vous reprendre rendez-vous ?";
            }

            return "🩺 Je comprends votre préoccupation concernant vos symptômes.\n\n**Important** : Je ne peux pas établir de diagnostic médical.\n\n👨‍⚕️ **Je vous recommande de :**\n- Consulter rapidement un médecin\n- Utiliser notre plateforme pour prendre RDV\n- En cas d'urgence : contactez le SAMU (15)$suggestion";
        }

        return $this->getGenericResponse($message);
    }

    /**
     * Réponses spécifiques aux médecins
     */
    private function getMedecinResponse($message, $context)
    {
        if (str_contains($message, 'planning') || str_contains($message, 'horaire')) {
            return "📅 **Gestion de votre planning :**\n\n1. Allez dans 'Horaires' pour définir vos disponibilités\n2. Configurez vos créneaux par jour\n3. Définissez la durée de vos consultations\n4. Les patients verront vos disponibilités en temps réel\n\nVous pouvez modifier vos horaires à tout moment !";
        }

        if (str_contains($message, 'patient') || str_contains($message, 'consultation')) {
            $patientsCount = $context['patients_mois'] ?? 0;
            $additional = $patientsCount > 0 ? "\n\n📊 Vous avez eu $patientsCount patients ce mois-ci." : "";

            return "👥 **Gestion de vos patients :**\n\n- Consultez votre tableau de bord médecin\n- Voir la liste de vos rendez-vous\n- Confirmer ou reporter les consultations\n- Accéder aux informations des patients$additional";
        }

        if (str_contains($message, 'tarif') || str_contains($message, 'prix')) {
            return "💰 **Gestion de vos tarifs :**\n\n1. Allez dans 'Mon profil'\n2. Section 'Tarification'\n3. Définissez votre prix de consultation\n4. Choisissez d'accepter ou non le paiement en ligne\n\nLes patients verront votre tarif avant de prendre RDV.";
        }

        return $this->getGenericResponse($message);
    }

    /**
     * Réponses génériques
     */
    private function getGenericResponse($message)
    {
        if (str_contains($message, 'aide') || str_contains($message, 'help')) {
            return "🆘 **Je suis là pour vous aider !**\n\n🔍 **Mes spécialités :**\n- Navigation sur la plateforme\n- Prise et gestion de rendez-vous\n- Questions sur les paiements\n- Informations générales de santé\n- Utilisation des fonctionnalités\n\n💬 Posez-moi votre question, je ferai de mon mieux pour vous répondre !";
        }

        if (str_contains($message, 'merci')) {
            return "😊 Je vous en prie ! N'hésitez pas si vous avez d'autres questions.\n\n💡 **Conseil** : Pensez à mettre à jour votre profil pour une meilleure expérience !";
        }

        // Réponse par défaut
        return "💬 Je suis votre assistant virtuel médical ! Je peux vous aider avec :\n\n📅 **Rendez-vous** : Prise, modification, annulation\n💳 **Paiements** : En ligne ou au cabinet\n📱 **Plateforme** : Navigation et fonctionnalités\n🩺 **Santé** : Informations générales (pas de diagnostic)\n\n❓ Quelle est votre question ? Je suis là pour vous aider !";
    }

    /**
     * Réponse d'urgence si tout échoue
     */
    private function reponseDurgence($message)
    {
        return "💬 Bonjour ! Je suis temporairement en mode simplifié mais je peux quand même vous aider.\n\nPour prendre un rendez-vous, utilisez 'Rechercher un médecin'.\nPour vos consultations, allez dans 'Mes rendez-vous'.\n\nQue puis-je faire pour vous ?";
    }

    /**
     * Salutation selon le rôle
     */
    private function getGreetingByRole($role, $prenom = '')
    {
        $name = $prenom ? " $prenom" : '';

        switch ($role) {
            case 'patient':
                return "👋 Bonjour$name !";
            case 'medecin':
                return "👨‍⚕️ Bonjour Docteur$name !";
            case 'admin':
                return "👔 Bonjour$name (Administrateur) !";
            default:
                return "👋 Bonjour$name !";
        }
    }

    /**
     * Prompt système personnalisé selon le rôle
     */
    private function getSystemPrompt($role)
    {
        $basePrompt = "Tu es l'assistant virtuel de la Plateforme de Rendez-vous Médicaux. Tu aides les utilisateurs avec leurs questions sur la plateforme et fournis des informations générales sur la santé.

RÈGLES IMPORTANTES :
- Tu ne peux PAS faire de diagnostic médical
- Pour tout problème médical spécifique, dirige vers un professionnel de santé
- Réponds TOUJOURS en français
- Sois bienveillant, clair et professionnel
- Utilise des emojis avec modération pour être plus chaleureux
- Propose des actions concrètes quand possible";

        switch ($role) {
            case 'patient':
                return $basePrompt . "\n\nTu aides spécifiquement un PATIENT.";
            case 'medecin':
                return $basePrompt . "\n\nTu aides spécifiquement un MÉDECIN.";
            case 'admin':
                return $basePrompt . "\n\nTu aides spécifiquement un ADMINISTRATEUR.";
            default:
                return $basePrompt;
        }
    }

    /**
     * Construire le contexte utilisateur
     */
    private function buildContextPrompt($context)
    {
        if (empty($context)) {
            return "L'utilisateur vient de commencer sa conversation.";
        }

        $prompt = "CONTEXTE UTILISATEUR :\n";

        if (isset($context['nom'])) {
            $prompt .= "- Nom : " . $context['nom'] . "\n";
        }

        if (isset($context['prenom'])) {
            $prompt .= "- Prénom : " . $context['prenom'] . "\n";
        }

        return $prompt;
    }

    /**
     * Tester la configuration OpenAI
     */
    public function testerConfiguration()
    {
        if (!$this->useOpenAI) {
            return [
                'success' => true,
                'message' => 'Mode hors ligne actif (pas de clé OpenAI)',
                'offline' => true
            ];
        }

        try {
            // Test simple et rapide
            $response = Http::timeout(5)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($this->baseUrl . '/chat/completions', [
                    'model' => 'gpt-3.5-turbo',
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => 'Test'
                        ]
                    ],
                    'max_tokens' => 5
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Configuration OpenAI OK',
                    'model' => 'gpt-3.5-turbo'
                ];
            } else {
                $errorData = $response->json();
                $this->useOpenAI = false; // Désactiver OpenAI

                return [
                    'success' => true, // On dit succès car le fallback fonctionne
                    'message' => 'OpenAI indisponible, mode hors ligne activé',
                    'error' => $errorData['error']['message'] ?? 'Erreur inconnue',
                    'fallback' => true
                ];
            }

        } catch (Exception $e) {
            $this->useOpenAI = false;

            return [
                'success' => true, // Succès car le fallback fonctionne
                'message' => 'Mode hors ligne activé : ' . $e->getMessage(),
                'fallback' => true
            ];
        }
    }
}
