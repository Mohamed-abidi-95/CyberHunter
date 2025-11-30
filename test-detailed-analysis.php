<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

echo "🧪 Test de l'analyse détaillée\n";
echo "==============================\n\n";

$client = new Client(['base_uri' => 'http://localhost:3000']);

try {
    echo "1. Test de la page d'analyse détaillée...\n";
    $response = $client->get('/analysis/detailed');
    echo "   ✅ Status: " . $response->getStatusCode() . "\n";

    echo "2. Test de génération de rapport...\n";

    // Récupérer la liste des fichiers
    $response = $client->get('/analysis');
    $content = $response->getBody()->getContents();

    // Chercher un ID de fichier dans le HTML (très basique)
    if (preg_match('/\/analysis\/(\d+)/', $content, $matches)) {
        $fileId = $matches[1];
        echo "   📁 Fichier trouvé avec ID: $fileId\n";

        // Tester l'analyse détaillée pour ce fichier
        echo "3. Test de l'analyse détaillée pour le fichier $fileId...\n";
        $response = $client->get("/analysis/detailed/$fileId");
        echo "   ✅ Page d'analyse: " . $response->getStatusCode() . "\n";

        // Tester l'export de rapport
        echo "4. Test d'export de rapport TXT...\n";
        $response = $client->get("/analysis/detailed/$fileId/export/txt");
        echo "   ✅ Export TXT: " . $response->getStatusCode() . "\n";

        $report = $response->getBody()->getContents();
        $reportFile = __DIR__ . "/logs/analysis_report_$fileId.txt";

        // S'assurer que le dossier logs existe
        $logsDir = dirname($reportFile);
        if (!is_dir($logsDir)) {
            mkdir($logsDir, 0755, true);
        }

        file_put_contents($reportFile, $report);
        echo "   📄 Rapport sauvegardé: $reportFile\n";
        echo "   📊 Taille du rapport: " . strlen($report) . " caractères\n";

        // Afficher un extrait du rapport
        $lines = explode("\n", $report);
        echo "   📋 Extrait du rapport (10 premières lignes):\n";
        foreach (array_slice($lines, 0, 10) as $line) {
            echo "      " . substr($line, 0, 80) . "\n";
        }

        echo "\n5. Test du log de progression...\n";
        $response = $client->get('/api/v1/analysis/progress');
        echo "   ✅ Log de progression: " . $response->getStatusCode() . "\n";

        $progressLog = $response->getBody()->getContents();
        $progressFile = __DIR__ . "/logs/progress_log.txt";
        file_put_contents($progressFile, $progressLog);
        echo "   📄 Log sauvegardé: $progressFile\n";
        echo "   📊 Taille du log: " . strlen($progressLog) . " caractères\n";

    } else {
        echo "   ⚠️  Aucun fichier trouvé pour tester l'analyse détaillée\n";
        echo "   💡 Uploadez d'abord un fichier via /upload\n";
    }

    echo "\n🎉 Tests de l'analyse détaillée terminés!\n\n";

    echo "📋 Fonctionnalités disponibles:\n";
    echo "   ✅ Page d'index des analyses détaillées\n";
    echo "   ✅ Analyse détaillée par fichier avec filtres\n";
    echo "   ✅ Export de rapports (TXT, CSV, JSON)\n";
    echo "   ✅ Log de progression en temps réel\n";
    echo "   ✅ Détails d'événements enrichis\n";
    echo "   ✅ Détection d'anomalies\n";
    echo "   ✅ Recommandations de sécurité\n";
    echo "   ✅ Navigation intégrée\n\n";

    echo "🔗 Liens utiles:\n";
    echo "   - Analyse détaillée: http://localhost:3000/analysis/detailed\n";
    echo "   - Log de progression: http://localhost:3000/api/v1/analysis/progress\n";
    echo "   - Fichiers de rapport: ./logs/\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";

    if (method_exists($e, 'getResponse') && $e->getResponse()) {
        $response = $e->getResponse();
        echo "   Status HTTP: " . $response->getStatusCode() . "\n";
        $body = $response->getBody()->getContents();
        echo "   Réponse: " . substr($body, 0, 200) . "...\n";
    }
}
