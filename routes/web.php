<?php

use App\Services\ChatIAService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
// Route de test OpenAI (à supprimer en production)
Route::get('/test-openai', function () {
    try {
        $chatService = new ChatIAService();
        $result = $chatService->testerConfiguration();

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'config_check' => [
                'api_key_configured' => !empty(config('services.openai.api_key')),
                'api_key_prefix' => substr(config('services.openai.api_key'), 0, 12) . '...'
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});
