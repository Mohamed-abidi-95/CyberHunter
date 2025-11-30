<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client(['base_uri' => 'http://localhost:3000']);

echo "🧪 Test minimal des routes\n";
echo "==========================\n\n";

$routes = [
    '/' => 'Page d\'accueil',
    '/analysis' => 'Page d\'analyse générale',
];

foreach ($routes as $route => $description) {
    try {
        echo "Test: $description ($route)...\n";
        $response = $client->get($route);
        echo "   ✅ Status: " . $response->getStatusCode() . "\n";
    } catch (Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
    }
}

// Test spécifique de la nouvelle route
try {
    echo "\nTest: Route d'analyse détaillée (/analysis/detailed)...\n";
    $response = $client->get('/analysis/detailed');
    echo "   ✅ Status: " . $response->getStatusCode() . "\n";
    echo "   📄 Contenu récupéré avec succès\n";
} catch (Exception $e) {
    echo "   ❌ Erreur: " . $e->getMessage() . "\n";
    if (method_exists($e, 'getResponse') && $e->getResponse()) {
        $errorResponse = $e->getResponse();
        echo "   🔍 Status HTTP: " . $errorResponse->getStatusCode() . "\n";

        // Essayer de récupérer le contenu pour voir l'erreur détaillée
        $body = $errorResponse->getBody()->getContents();
        if (preg_match('/<pre class=".*?">(.*?)<\/pre>/s', $body, $matches)) {
            echo "   📝 Erreur détaillée: " . strip_tags($matches[1]) . "\n";
        }
    }
}
