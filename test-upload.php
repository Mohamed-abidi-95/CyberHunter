<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

echo "🧪 Test d'upload de fichier\n";
echo "==========================\n\n";

$client = new Client(['base_uri' => 'http://localhost:3000']);

try {
    // Test simple d'abord - vérifier que les pages fonctionnent
    echo "1. Test de connexion au serveur...\n";
    $response = $client->get('/');
    echo "   ✅ Page d'accueil: " . $response->getStatusCode() . "\n";
    
    $response = $client->get('/upload');
    echo "   ✅ Page d'upload: " . $response->getStatusCode() . "\n";
    
    echo "\n2. Test de l'upload (simulation)...\n";
    
    // Vérifier que le fichier de test existe
    $testFile = __DIR__ . '/data/comprehensive_security_events.json';
    if (!file_exists($testFile)) {
        echo "   ❌ Fichier de test non trouvé: $testFile\n";
        exit(1);
    }
    
    echo "   ✅ Fichier de test trouvé: " . basename($testFile) . " (" . filesize($testFile) . " bytes)\n";
    
    // Test d'upload avec multipart/form-data
    $response = $client->post('/upload', [
        'multipart' => [
            [
                'name' => 'logfile',
                'contents' => fopen($testFile, 'r'),
                'filename' => basename($testFile)
            ]
        ]
    ]);
    
    $result = json_decode($response->getBody(), true);
    
    if ($result['success'] ?? false) {
        echo "   ✅ Upload réussi! ID du fichier: " . ($result['fileId'] ?? 'N/A') . "\n";
        echo "   📄 Message: " . ($result['message'] ?? 'N/A') . "\n";
        
        if (isset($result['fileId'])) {
            // Vérifier le progrès du parsing
            echo "\n3. Vérification du parsing...\n";
            sleep(2); // Attendre un peu pour le parsing
            
            $progressResponse = $client->get("/upload/progress/{$result['fileId']}");
            $progress = json_decode($progressResponse->getBody(), true);
            
            echo "   📊 Statut: " . ($progress['status'] ?? 'N/A') . "\n";
            echo "   📈 Progrès: " . ($progress['progress'] ?? 0) . "%\n";
            echo "   📝 Lignes parsées: " . ($progress['parsed_lines'] ?? 0) . "/" . ($progress['total_lines'] ?? 0) . "\n";
        }
        
    } else {
        echo "   ❌ Échec de l'upload: " . ($result['error'] ?? 'Erreur inconnue') . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    
    // Afficher plus de détails sur l'erreur
    if (method_exists($e, 'getResponse') && $e->getResponse()) {
        $response = $e->getResponse();
        echo "   Status: " . $response->getStatusCode() . "\n";
        echo "   Body: " . substr($response->getBody(), 0, 500) . "...\n";
    }
}
