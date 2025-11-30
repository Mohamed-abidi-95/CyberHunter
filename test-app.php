<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client(['base_uri' => 'http://localhost:3000']);

echo "🧪 Test de l'application DataOPS Log Analyzer\n";
echo "============================================\n\n";

try {
    // Test 1: Page d'accueil
    echo "1. Test de la page d'accueil...\n";
    $response = $client->get('/');
    echo "   ✅ Status: " . $response->getStatusCode() . "\n";

    // Test 2: Page d'upload
    echo "2. Test de la page d'upload...\n";
    $response = $client->get('/upload');
    echo "   ✅ Status: " . $response->getStatusCode() . "\n";

    // Test 3: Page d'analyse
    echo "3. Test de la page d'analyse...\n";
    $response = $client->get('/analysis');
    echo "   ✅ Status: " . $response->getStatusCode() . "\n";

    // Test 4: Page de visualisation
    echo "4. Test de la page de visualisation...\n";
    $response = $client->get('/visualization');
    echo "   ✅ Status: " . $response->getStatusCode() . "\n";

    echo "\n🎉 Tous les tests sont passés avec succès!\n\n";

    echo "📋 Prochaines étapes:\n";
    echo "1. Ouvrez http://localhost:3000 dans votre navigateur\n";
    echo "2. Allez sur la page d'upload\n";
    echo "3. Uploadez un des fichiers d'exemple:\n";
    echo "   - ./data/example_logs.json (format JSON)\n";
    echo "   - ./data/example_logs.csv (format CSV)\n";
    echo "   - ./data/example_suricata.log (format Suricata)\n";
    echo "4. Attendez le parsing automatique\n";
    echo "5. Lancez l'enrichissement des données\n";
    echo "6. Explorez les visualisations!\n\n";

    echo "💡 Pour configurer l'enrichissement avancé:\n";
    echo "1. Obtenez une clé API AbuseIPDB sur https://www.abuseipdb.com/api\n";
    echo "2. Obtenez une clé API VirusTotal sur https://www.virustotal.com/gui/my-apikey\n";
    echo "3. Téléchargez GeoLite2-City.mmdb depuis MaxMind\n";
    echo "4. Configurez ces clés dans le fichier .env\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "\nVérifiez que le serveur est démarré avec:\n";
    echo "php -S localhost:3000 -t public\n";
}
