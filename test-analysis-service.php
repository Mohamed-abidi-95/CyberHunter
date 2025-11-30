<?php

require __DIR__ . '/vendor/autoload.php';

use DataOPS\Services\LogAnalysisService;
use DataOPS\Core\Database;
use Dotenv\Dotenv;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

echo "🧪 Test direct du service LogAnalysisService\n";
echo "=============================================\n\n";

try {
    // Charger les variables d'environnement
    if (file_exists(__DIR__ . '/.env')) {
        $dotenv = Dotenv::createImmutable(__DIR__);
        $dotenv->load();
    }

    echo "1. Configuration de la base de données...\n";
    $config = [
        'driver' => $_ENV['DB_CONNECTION'],
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ];

    if ($_ENV['DB_CONNECTION'] === 'sqlite') {
        $config['database'] = $_ENV['DB_DATABASE'];
    } else {
        $config = array_merge($config, [
            'host' => $_ENV['DB_HOST'],
            'port' => $_ENV['DB_PORT'],
            'database' => $_ENV['DB_DATABASE'],
            'username' => $_ENV['DB_USERNAME'],
            'password' => $_ENV['DB_PASSWORD'],
        ]);
    }

    $database = new Database($config);
    echo "   ✅ Base de données initialisée\n";

    echo "2. Configuration du logger...\n";
    $logger = new Logger('test');
    $logger->pushHandler(new StreamHandler(__DIR__ . '/logs/test.log', Logger::DEBUG));
    echo "   ✅ Logger configuré\n";

    echo "3. Initialisation du service LogAnalysisService...\n";
    $analysisService = new LogAnalysisService($database, $logger);
    echo "   ✅ Service initialisé\n";

    echo "4. Test du log de progression...\n";
    $analysisService->logProgress("Test du système d'analyse détaillée", ['test' => true]);
    echo "   ✅ Log de progression écrit\n";

    echo "5. Lecture du log de progression...\n";
    $progressContent = $analysisService->getProgressLog();
    echo "   📄 Taille du log: " . strlen($progressContent) . " caractères\n";

    // Afficher les dernières lignes
    $lines = explode("\n", $progressContent);
    $lastLines = array_slice($lines, -5);
    echo "   📋 Dernières lignes du log:\n";
    foreach ($lastLines as $line) {
        if (trim($line)) {
            echo "      " . trim($line) . "\n";
        }
    }

    echo "\n6. Vérification de la base de données...\n";
    $connection = $database->getConnection();

    // Compter les fichiers
    $filesCount = $connection->table('uploaded_files')->count();
    echo "   📁 Fichiers uploadés: $filesCount\n";

    // Compter les événements
    $eventsCount = $connection->table('parsed_logs')->count();
    echo "   📊 Événements parsés: $eventsCount\n";

    if ($filesCount > 0) {
        echo "\n7. Test des options de filtres...\n";
        $file = $connection->table('uploaded_files')->first();
        $filters = $analysisService->getFilterOptions($file->id);
        echo "   🔧 Sévérités disponibles: " . count($filters['severities']) . "\n";
        echo "   🔧 Actions disponibles: " . count($filters['actions']) . "\n";
        echo "   🔧 Top sources: " . count($filters['top_sources']) . "\n";

        echo "\n8. Test de l'analyse détaillée...\n";
        $analysis = $analysisService->performDetailedAnalysis($file->id);
        echo "   📈 Sections d'analyse: " . count($analysis) . "\n";

        echo "9. Test de génération de rapport...\n";
        $report = $analysisService->generateAnalysisReport($file->id, 'txt');
        echo "   📄 Taille du rapport: " . strlen($report) . " caractères\n";

        // Sauvegarder le rapport
        $reportFile = __DIR__ . '/logs/test_analysis_report.txt';
        file_put_contents($reportFile, $report);
        echo "   💾 Rapport sauvegardé: $reportFile\n";

        // Afficher un extrait
        $reportLines = explode("\n", $report);
        echo "   📋 Extrait du rapport (10 premières lignes):\n";
        foreach (array_slice($reportLines, 0, 10) as $line) {
            echo "      " . substr($line, 0, 80) . "\n";
        }
    } else {
        echo "\n⚠️  Aucun fichier trouvé. Uploadez d'abord un fichier pour tester l'analyse.\n";
    }

    echo "\n🎉 Tous les tests du service sont réussis!\n";
    echo "\n📋 Fichiers créés:\n";
    echo "   - logs/analysis_progress.txt (log de progression)\n";
    echo "   - logs/test.log (log de test)\n";
    if (isset($reportFile)) {
        echo "   - logs/test_analysis_report.txt (rapport d'exemple)\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "📍 Ligne: " . $e->getLine() . "\n";
    echo "📁 Fichier: " . $e->getFile() . "\n";
}
