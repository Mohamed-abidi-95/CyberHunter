<?php

echo "🔍 DIAGNOSTIC DES ERREURS DE PARSING\n";
echo "====================================\n\n";

require_once __DIR__ . '/vendor/autoload.php';

use DataOPS\Core\Database;

try {
    $config = [
        'driver' => 'sqlite',
        'database' => './database.sqlite'
    ];

    $database = new Database($config);
    $connection = $database->getConnection();

    // Trouver le fichier le plus récent
    $latestFile = $connection->table('uploaded_files')
        ->orderBy('created_at', 'desc')
        ->first();

    if ($latestFile) {
        echo "📄 FICHIER EN COURS D'ANALYSE\n";
        echo "==============================\n";
        echo "Nom: {$latestFile->original_name}\n";
        echo "ID: {$latestFile->id}\n";
        echo "Statut: {$latestFile->status}\n";
        echo "Lignes totales: " . number_format($latestFile->total_lines) . "\n";
        echo "Lignes parsées: " . number_format($latestFile->parsed_lines) . "\n";

        // Calculer le taux d'erreur
        if ($latestFile->total_lines > 0) {
            $errorRate = (($latestFile->total_lines - $latestFile->parsed_lines) / $latestFile->total_lines) * 100;
            echo "Taux d'erreur: " . round($errorRate, 1) . "%\n\n";
        }

        echo "❌ PROBLÈME IDENTIFIÉ: 100% d'erreurs de parsing\n";
        echo "===============================================\n";
        echo "Le parser n'arrive pas à interpréter le format du fichier.\n\n";
    }

    // Analyser le fichier source pour comprendre le problème
    echo "🔍 ANALYSE DU FICHIER SOURCE\n";
    echo "============================\n";

    $sourceFile = 'data/monthly_security_logs_2025_11_30.log';

    if (file_exists($sourceFile)) {
        echo "📁 Lecture des premières lignes du fichier...\n\n";

        $lines = file($sourceFile, FILE_IGNORE_NEW_LINES);

        for ($i = 0; $i < min(5, count($lines)); $i++) {
            echo "Ligne " . ($i + 1) . ":\n";
            echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
            echo substr($lines[$i], 0, 200) . (strlen($lines[$i]) > 200 ? "..." : "") . "\n\n";

            // Vérifier si c'est du JSON valide
            $decoded = json_decode($lines[$i], true);
            if ($decoded !== null) {
                echo "✅ Format: JSON valide\n";
                echo "🔍 Clés principales: " . implode(', ', array_keys($decoded)) . "\n";
            } else {
                echo "❌ Format: Pas du JSON valide\n";
                echo "🔍 Erreur JSON: " . json_last_error_msg() . "\n";
            }
            echo "\n";
        }

        echo "💡 DIAGNOSTIC\n";
        echo "=============\n";

        // Vérifier différents formats
        $firstLine = $lines[0] ?? '';

        if (strpos($firstLine, '{"timestamp"') === 0) {
            echo "✅ Format détecté: Suricata JSON\n";
            echo "❓ Le parser devrait fonctionner...\n";
        } elseif (strpos($firstLine, '[') === 0) {
            echo "❌ Format détecté: Array JSON\n";
            echo "🔧 Le parser attend du JSON ligne par ligne, pas un array\n";
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $firstLine)) {
            echo "❌ Format détecté: Log texte avec timestamp\n";
            echo "🔧 Le parser attend du format JSON Suricata\n";
        } else {
            echo "❌ Format non reconnu\n";
            echo "🔧 Le parser attend du format JSON Suricata\n";
        }

    } else {
        echo "❌ Fichier source introuvable: $sourceFile\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

echo "\n🔧 SOLUTIONS POSSIBLES\n";
echo "======================\n";
echo "1. 🔄 Régénérer le fichier avec le bon format\n";
echo "2. 🛠️  Ajuster le parser pour accepter ce format\n";
echo "3. 🧹 Convertir le fichier existant\n\n";

echo "💡 Je vais maintenant corriger le problème...\n";
