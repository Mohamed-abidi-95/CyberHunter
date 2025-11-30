<?php

echo "🔍 DIAGNOSTIC DASHBOARD LIVE + REALISTIC LOGS\n";
echo "==============================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;
use GuzzleHttp\Client;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];
    
    $database = new Database($config);
    $connection = $database->getConnection();
    $client = new Client(['base_uri' => 'http://localhost:3000']);
    
    echo "1. 📊 ÉTAT DES FICHIERS EN BASE\n";
    echo "===============================\n";
    
    $files = $connection->table('uploaded_files')->orderBy('created_at', 'desc')->get();
    
    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();
            
        echo "📄 ID {$file->id}: {$file->original_name}\n";
        echo "   Statut: {$file->status}\n";
        echo "   Événements: " . number_format($eventsCount) . "\n";
        echo "   Créé: {$file->created_at}\n\n";
    }
    
    // Trouver le fichier realistic_security_logs
    $realisticFile = $connection->table('uploaded_files')
        ->where('original_name', 'like', '%realistic_security_logs%')
        ->first();
    
    if ($realisticFile) {
        echo "2. 🎯 FICHIER REALISTIC_SECURITY_LOGS TROUVÉ\n";
        echo "============================================\n";
        echo "ID: {$realisticFile->id}\n";
        echo "Nom: {$realisticFile->original_name}\n";
        echo "Statut: {$realisticFile->status}\n";
        
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $realisticFile->id)
            ->count();
        echo "Événements: " . number_format($eventsCount) . "\n\n";
        
        if ($eventsCount > 0) {
            echo "3. ✅ TEST DASHBOARD LIVE AVEC REALISTIC LOGS\n";
            echo "==============================================\n";
            
            try {
                $response = $client->get("/dashboard/live/{$realisticFile->id}");
                echo "✅ Dashboard accessible: " . $response->getStatusCode() . "\n";
                
                // Test des APIs
                echo "\n4. 🔍 TEST DES APIs LIVE\n";
                echo "========================\n";
                
                $apis = [
                    "/api/v1/live/metrics/{$realisticFile->id}" => 'Métriques Live',
                    "/api/v1/live/activity/{$realisticFile->id}" => 'Feed d\'activité',
                    "/api/v1/live/events/{$realisticFile->id}" => 'Événements récents'
                ];
                
                foreach ($apis as $url => $name) {
                    try {
                        $apiResponse = $client->get($url);
                        $data = json_decode($apiResponse->getBody(), true);
                        echo "✅ $name: " . $apiResponse->getStatusCode();
                        if (is_array($data)) {
                            echo " - " . count($data) . " items\n";
                        } else {
                            echo " - OK\n";
                        }
                    } catch (Exception $e) {
                        echo "❌ $name: " . $e->getMessage() . "\n";
                    }
                }
                
                echo "\n🎉 DASHBOARD LIVE FONCTIONNE !\n";
                echo "==============================\n";
                echo "🌐 URL correcte: http://localhost:3000/dashboard/live/{$realisticFile->id}\n";
                echo "📊 Avec " . number_format($eventsCount) . " événements disponibles\n\n";
                
            } catch (Exception $e) {
                echo "❌ Erreur dashboard: " . $e->getMessage() . "\n";
                
                if (strpos($e->getMessage(), '404') !== false) {
                    echo "\n🔧 PROBLÈME: Route manquante ou fichier non trouvé\n";
                    echo "===================================================\n";
                } elseif (strpos($e->getMessage(), '500') !== false) {
                    echo "\n🔧 PROBLÈME: Erreur serveur interne\n";
                    echo "===================================\n";
                }
                
                echo "💡 Solutions à tester:\n";
                echo "1. Vérifier que le serveur est démarré\n";
                echo "2. Tester avec l'ID correct: {$realisticFile->id}\n";
                echo "3. Vérifier les routes dans config/routes.php\n\n";
            }
        } else {
            echo "⚠️  Aucun événement parsé pour ce fichier\n\n";
        }
        
    } else {
        echo "2. ❌ FICHIER REALISTIC_SECURITY_LOGS NON TROUVÉ\n";
        echo "================================================\n";
        echo "Le fichier realistic_security_logs n'est pas en base.\n\n";
        
        echo "💡 SOLUTION:\n";
        echo "=============\n";
        echo "1. Utilisez un fichier existant dans la liste ci-dessus\n";
        echo "2. Ou re-uploadez realistic_security_logs.log\n\n";
    }
    
    echo "5. 🔧 URLS À TESTER\n";
    echo "==================\n";
    echo "Testez ces URLs dans votre navigateur:\n\n";
    
    foreach ($files as $file) {
        $eventsCount = $connection->table('parsed_logs')
            ->where('file_id', $file->id)
            ->count();
            
        if ($eventsCount > 0) {
            echo "📊 Dashboard Live ID {$file->id} ({$file->original_name}):\n";
            echo "   🌐 http://localhost:3000/dashboard/live/{$file->id}\n";
            echo "   📈 {$eventsCount} événements disponibles\n\n";
        }
    }
    
    if ($files->count() == 0) {
        echo "⚠️  Aucun fichier en base. Uploadez d'abord un fichier de logs.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
