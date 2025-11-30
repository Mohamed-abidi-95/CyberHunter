<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;

echo "🧪 Test d'upload du fichier realistic_security_logs.log\n";
echo "===================================================\n\n";

$client = new Client(['base_uri' => 'http://localhost:3000']);

try {
    $testFile = __DIR__ . '/data/realistic_security_logs.log';

    if (!file_exists($testFile)) {
        echo "❌ Fichier non trouvé: $testFile\n";
        exit(1);
    }

    echo "📁 Fichier: " . basename($testFile) . "\n";
    echo "📊 Taille: " . filesize($testFile) . " bytes\n";
    echo "📝 Lignes: " . count(file($testFile)) . "\n\n";

    echo "🚀 Démarrage de l'upload...\n";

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
        echo "✅ Upload réussi!\n";
        echo "🆔 ID du fichier: " . ($result['fileId'] ?? 'N/A') . "\n";
        echo "📄 Message: " . ($result['message'] ?? 'N/A') . "\n\n";

        $fileId = $result['fileId'];

        echo "⏳ Suivi du parsing...\n";

        // Surveiller le progrès du parsing
        $maxAttempts = 20;
        $attempt = 0;

        do {
            sleep(1);
            $attempt++;

            $progressResponse = $client->get("/upload/progress/$fileId");
            $progress = json_decode($progressResponse->getBody(), true);

            $status = $progress['status'] ?? 'unknown';
            $progressPercent = $progress['progress'] ?? 0;
            $parsedLines = $progress['parsed_lines'] ?? 0;
            $totalLines = $progress['total_lines'] ?? 0;
            $errorLines = $progress['error_lines'] ?? 0;

            echo "📊 Statut: $status | Progrès: " . round($progressPercent, 1) . "% | Lignes: $parsedLines/$totalLines";
            if ($errorLines > 0) {
                echo " | Erreurs: $errorLines";
            }
            echo "\n";

            if ($status === 'parsed' || $status === 'enriched' || $status === 'error') {
                break;
            }

        } while ($attempt < $maxAttempts);

        echo "\n🎯 Résultat final:\n";
        echo "   Status: $status\n";
        echo "   Lignes parsées: $parsedLines\n";
        echo "   Erreurs: $errorLines\n";

        if ($status === 'parsed') {
            echo "\n🎉 Fichier parsé avec succès! Vous pouvez maintenant:\n";
            echo "   1. Aller sur http://localhost:3000/analysis\n";
            echo "   2. Voir les détails de votre fichier\n";
            echo "   3. Lancer l'enrichissement\n";
            echo "   4. Explorer les visualisations\n";
        }

    } else {
        echo "❌ Échec de l'upload: " . ($result['error'] ?? 'Erreur inconnue') . "\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";

    if (method_exists($e, 'getResponse') && $e->getResponse()) {
        $response = $e->getResponse();
        echo "Status HTTP: " . $response->getStatusCode() . "\n";
        $body = $response->getBody()->getContents();
        if (json_decode($body)) {
            $error = json_decode($body, true);
            echo "Erreur détaillée: " . ($error['error'] ?? $body) . "\n";
        } else {
            echo "Réponse brute: " . substr($body, 0, 500) . "...\n";
        }
    }
}
