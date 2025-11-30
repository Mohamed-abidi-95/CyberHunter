<?php

require __DIR__ . '/vendor/autoload.php';

use DataOPS\Services\VisualizationService;
use DataOPS\Core\Database;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Dotenv\Dotenv;

echo "🧪 TEST DIRECT DU SERVICE GÉOGRAPHIQUE\n";
echo "======================================\n\n";

try {
    // Charger les variables d'environnement
    if (file_exists(__DIR__ . '/.env')) {
        $dotenv = Dotenv::createImmutable(__DIR__);
        $dotenv->load();
    }

    // Initialiser les services
    $config = [
        'driver' => $_ENV['DB_CONNECTION'],
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'database' => $_ENV['DB_DATABASE']
    ];

    $database = new Database($config);
    $logger = new Logger('test');
    $logger->pushHandler(new StreamHandler(__DIR__ . '/logs/test.log', Logger::DEBUG));

    $visualizationService = new VisualizationService($database, $logger);

    echo "1. Test direct de getGeoData pour le fichier ID 1...\n";
    $geoData = $visualizationService->getGeoData(1);

    echo "   📊 Résultats:\n";
    echo "      - Marqueurs: " . count($geoData['markers'] ?? []) . "\n";
    echo "      - Pays: " . count($geoData['countries'] ?? []) . "\n";
    echo "      - Total événements: " . ($geoData['total_events'] ?? 0) . "\n";

    if (isset($geoData['center'])) {
        echo "      - Centre: [{$geoData['center']['lat']}, {$geoData['center']['lng']}, zoom: {$geoData['center']['zoom']}]\n";
    }

    echo "\n2. Détails des pays (Top 10):\n";
    if (isset($geoData['countries']) && count($geoData['countries']) > 0) {
        foreach (array_slice($geoData['countries'], 0, 10) as $index => $country) {
            $percentage = $country['percentage'] ?? 0;
            echo "   " . ($index + 1) . ". {$country['name']} ({$country['code']}) - {$country['events']} événements ({$percentage}%)\n";
        }
    } else {
        echo "   Aucune donnée pays trouvée\n";
    }

    echo "\n3. Détails des marqueurs (Top 10):\n";
    if (isset($geoData['markers']) && count($geoData['markers']) > 0) {
        foreach (array_slice($geoData['markers'], 0, 10) as $index => $marker) {
            echo "   " . ($index + 1) . ". {$marker['ip']} ({$marker['country']}) - {$marker['events']} événements, sévérité: {$marker['severity']}\n";
            echo "      Coordonnées: [{$marker['lat']}, {$marker['lng']}]\n";
        }
    } else {
        echo "   Aucun marqueur trouvé\n";
    }

    // Vérifier les données brutes dans la base
    echo "\n4. Vérification des données brutes dans la base...\n";
    $connection = $database->getConnection();

    $fileInfo = $connection->table('uploaded_files')->find(1);
    if ($fileInfo) {
        echo "   📄 Fichier: {$fileInfo->original_name}\n";
        echo "   📊 Status: {$fileInfo->status}\n";
        echo "   📈 Événements: {$fileInfo->parsed_lines}/{$fileInfo->total_lines}\n";
    }

    $eventsCount = $connection->table('parsed_logs')->where('file_id', 1)->count();
    echo "   🔢 Événements parsés: $eventsCount\n";

    $uniqueIPs = $connection->table('parsed_logs')
        ->where('file_id', 1)
        ->whereNotNull('src_ip')
        ->distinct('src_ip')
        ->count();
    echo "   🌐 IPs sources uniques: $uniqueIPs\n";

    $geoEnrichment = $connection->table('geoip_enrichment')->count();
    echo "   🗺️  Entrées d'enrichissement géographique: $geoEnrichment\n";

    if ($geoEnrichment === 0) {
        echo "\n   ⚠️  Pas d'enrichissement géographique détecté.\n";
        echo "   📝 Le service utilisera la simulation de données.\n";
    }

    // Sauvegarder les données pour inspection
    $outputFile = __DIR__ . '/logs/geo_data_test.json';
    file_put_contents($outputFile, json_encode($geoData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "\n📄 Données géographiques sauvegardées: $outputFile\n";

    // Test de l'enrichissement simulé
    if (count($geoData['markers'] ?? []) === 0 && $uniqueIPs > 0) {
        echo "\n5. Test de la simulation géographique...\n";
        $reflection = new ReflectionClass($visualizationService);
        $method = $reflection->getMethod('simulateGeoData');
        $method->setAccessible(true);

        $simulatedData = $method->invoke($visualizationService, 1);
        echo "   📊 Données simulées: " . count($simulatedData) . " entrées\n";

        if (count($simulatedData) > 0) {
            echo "   🎯 Exemple de données simulées:\n";
            foreach (array_slice($simulatedData, 0, 5) as $entry) {
                echo "      IP: {$entry->src_ip} → Pays: {$entry->country_name} ({$entry->country_code})\n";
                echo "         Coordonnées: [{$entry->latitude}, {$entry->longitude}], Événements: {$entry->event_count}\n";
            }
        }
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "📍 Fichier: " . $e->getFile() . "\n";
    echo "📏 Ligne: " . $e->getLine() . "\n";
}
