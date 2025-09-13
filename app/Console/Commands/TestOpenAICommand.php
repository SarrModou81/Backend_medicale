<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ChatIAService;

class TestOpenAICommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'openai:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test la configuration OpenAI et le mode hors ligne';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Test du système de Chat IA...');

        try {
            // Vérifier la clé API
            $apiKey = config('services.openai.api_key');
            if (!$apiKey) {
                $this->warn('⚠️  OPENAI_API_KEY non configurée - Mode hors ligne activé');
            } else {
                $this->info('✅ Clé API configurée : ' . substr($apiKey, 0, 12) . '...');
            }

            // Tester le service
            $chatService = new ChatIAService();
            $result = $chatService->testerConfiguration();

            if ($result['success']) {
                if (isset($result['fallback']) && $result['fallback']) {
                    $this->warn('⚠️  ' . $result['message']);
                    $this->info('✅ Mode hors ligne fonctionnel');
                } else {
                    $this->info('✅ ' . $result['message']);
                }

                // Test avec un message réel
                $this->info('🧪 Test avec un message réel...');
                $testResult = $chatService->genererReponse(
                    'Bonjour, comment prendre un rendez-vous ?',
                    'patient',
                    ['prenom' => 'Test']
                );

                if ($testResult['success']) {
                    $this->info('✅ Réponse générée :');
                    $this->line('   ' . substr(str_replace("\n", ' ', $testResult['reponse']), 0, 100) . '...');

                    if (isset($testResult['fallback']) && $testResult['fallback']) {
                        $this->warn('📱 Réponse générée en mode hors ligne');
                    } else {
                        $this->info('🌐 Réponse générée via OpenAI');
                    }
                } else {
                    $this->error('❌ Erreur génération réponse');
                    return 1;
                }

            } else {
                $this->error('❌ ' . $result['message']);
                return 1;
            }

            $this->info('🎉 Système de Chat IA opérationnel !');

            // Informations de dépannage
            if (isset($result['fallback']) && $result['fallback']) {
                $this->newLine();
                $this->warn('💡 Pour activer OpenAI :');
                $this->line('   1. Vérifiez votre compte sur platform.openai.com');
                $this->line('   2. Ajoutez des crédits si nécessaire');
                $this->line('   3. Vérifiez que la clé API est valide');
                $this->line('   4. Le mode hors ligne continuera de fonctionner en attendant');
            }

            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Erreur : ' . $e->getMessage());
            return 1;
        }
    }
}
